<?php

namespace App\Http\Controllers;

use App\Models\WarehouseLocation;
use App\Models\WarehouseStock;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WarehouseController extends Controller
{
    public function index()
    {
        // Una única ubicación especial para almacenamiento libre de picking.
        WarehouseLocation::firstOrCreate(
            ['tipo' => 'PICKING'],
            [
                'nivel' => 1,
                'fila' => 'P',
                'espacio' => 1,
                'slot' => 1,
                'product_id' => null,
                'cantidad' => 0,
                'observaciones' => 'Ubicación especial de almacenamiento libre.',
            ]
        );

        // Crear A5 únicamente en el Nivel 1, con dos espacios administrables.
        // firstOrCreate evita duplicar ubicaciones si ya existen.
        foreach ([1, 2] as $slotA5) {
            WarehouseLocation::firstOrCreate(
                [
                    'tipo' => 'RACK',
                    'nivel' => 1,
                    'fila' => 'A',
                    'espacio' => 5,
                    'slot' => $slotA5,
                ],
                [
                    'product_id' => null,
                    'cantidad' => 0,
                    'observaciones' => null,
                ]
            );
        }

        $locations = WarehouseLocation::with([
            'existencias.product'
        ])->get();

        $picking = $locations->firstWhere('tipo', 'PICKING');
        $mapLocations = $locations->where('tipo', '!=', 'PICKING');

        $racks = $locations->where('tipo', 'RACK')
            ->keyBy(fn ($l) => "{$l->nivel}-{$l->fila}-{$l->espacio}-{$l->slot}");

        $rotacion = $locations->where('tipo', 'ROTACION')
            ->keyBy(fn ($l) => "{$l->nivel}-{$l->espacio}");

        $products = Product::where('activo', true)
            ->orderBy('nombre')
            ->get([
                'id', 'nombre', 'sku', 'stock', 'stock_minimo',
                'lote', 'fecha_vencimiento', 'marca'
            ]);

        $totalSlots = $mapLocations->count();

        $ocupados = $mapLocations->filter(
            fn ($location) => $location->existencias->contains(
                fn ($item) => (float) $item->cantidad > 0
            )
        )->count();

        $libres = $totalSlots - $ocupados;

        $productosDistintos = $mapLocations
            ->flatMap(fn ($location) => $location->existencias->pluck('product_id'))
            ->unique()
            ->count();

        $totalUbicado = $mapLocations
            ->flatMap(fn ($location) => $location->existencias)
            ->sum(fn ($item) => (float) $item->cantidad);

        return view('warehouse.index', compact(
            'racks',
            'rotacion',
            'picking',
            'products',
            'totalSlots',
            'ocupados',
            'libres',
            'productosDistintos',
            'totalUbicado'
        ));
    }

    /**
     * Guarda las partidas de una ubicación sin romper la trazabilidad FEFO.
     * Las partidas con historial se conservan; su saldo libre se traslada a PICKING.
     * El stock global de products no se modifica.
     */
    public function assign(Request $request, WarehouseLocation $location)
    {
        $validated = $request->validate([
            // 'present' permite enviar [] cuando se quitan todas las partidas.
            'partidas' => ['present', 'array'],
            'partidas.*.warehouse_stock_id' => ['nullable', 'integer'],
            'partidas.*.product_id' => ['required', 'integer', 'distinct', 'exists:products,id'],
            'partidas.*.cantidad' => ['required', 'numeric', 'gt:0'],
            'partidas.*.lote' => ['nullable', 'string', 'max:100'],
            'partidas.*.fecha_vencimiento' => ['nullable', 'date'],
            'partidas.*.observaciones' => ['nullable', 'string', 'max:500'],
            'observaciones' => ['nullable', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($location, $validated) {
            $location = WarehouseLocation::whereKey($location->id)->lockForUpdate()->firstOrFail();
            $picking = WarehouseLocation::query()
                ->where('tipo', 'PICKING')
                ->lockForUpdate()
                ->first();

            if (!$picking) {
                throw ValidationException::withMessages([
                    'partidas' => 'No existe la Zona de picking. Actualiza el plano antes de mover partidas con historial.',
                ]);
            }

            $existingRows = WarehouseStock::where('ubicacion_id', $location->id)
                ->orderBy('id')->lockForUpdate()->get();

            $hasReservations = DB::getSchemaBuilder()->hasTable('order_stock_reservations');
            $hasPickings = DB::getSchemaBuilder()->hasTable('order_reservation_pickings');
            $hasRetiredColumn = $hasReservations
                && DB::getSchemaBuilder()->hasColumn('order_stock_reservations', 'cantidad_retirada');

            $reservationStats = [];
            foreach ($existingRows as $row) {
                $activeReserved = 0.0;
                $hasHistory = false;

                if ($hasReservations) {
                    $reservations = DB::table('order_stock_reservations')
                        ->where('almacen_existencia_id', $row->id)->get();
                    $hasHistory = $reservations->isNotEmpty();
                    foreach ($reservations as $reservation) {
                        if (strtoupper((string) $reservation->estado) === 'ACTIVA') {
                            $assigned = (float) $reservation->cantidad;
                            $retired = $hasRetiredColumn ? (float) ($reservation->cantidad_retirada ?? 0) : 0.0;
                            $activeReserved += max(0.0, $assigned - $retired);
                        }
                    }
                }

                if ($hasPickings && DB::table('order_reservation_pickings')->where('almacen_existencia_id', $row->id)->exists()) {
                    $hasHistory = true;
                }

                if ($activeReserved > (float) $row->cantidad + 0.000001) {
                    throw ValidationException::withMessages([
                        'partidas' => "La partida #{$row->id} tiene más unidades reservadas que saldo físico. Revisa sus reservas antes de moverla.",
                    ]);
                }

                $reservationStats[$row->id] = [
                    'has_history' => $hasHistory,
                    'active_reserved' => $activeReserved,
                ];
            }

            // Relacionar cada línea con su registro original mediante warehouse_stock_id.
            // Esto permite corregir lote/fecha sin tratar la partida editada como stock nuevo.
            // Se conserva una búsqueda exacta de respaldo para clientes anteriores que aún
            // no envíen warehouse_stock_id.
            $remainingExisting = $existingRows->keyBy('id');
            $incoming = collect($validated['partidas'] ?? []);
            $matched = [];
            $usedExistingIds = [];

            foreach ($incoming as $index => $partida) {
                $requestedStockId = (int) ($partida['warehouse_stock_id'] ?? 0);
                $match = null;

                if ($requestedStockId > 0) {
                    if (isset($usedExistingIds[$requestedStockId])) {
                        throw ValidationException::withMessages([
                            'partidas' => 'Una misma partida de inventario no puede enviarse dos veces.',
                        ]);
                    }

                    // La colección contiene exclusivamente registros de esta ubicación.
                    $match = $remainingExisting->get($requestedStockId);
                    if (!$match) {
                        throw ValidationException::withMessages([
                            'partidas' => "La partida de inventario #{$requestedStockId} ya no pertenece a esta ubicación. Recarga el plano e inténtalo nuevamente.",
                        ]);
                    }

                    // No permitir cambiar de producto una partida que ya tiene referencias FEFO.
                    if ((int) $match->product_id !== (int) $partida['product_id']
                        && ($reservationStats[$match->id]['has_history'] ?? false)) {
                        throw ValidationException::withMessages([
                            'partidas' => 'No se puede cambiar el producto de una partida con historial de reservas o retiros. Corrige únicamente lote, vencimiento o cantidad.',
                        ]);
                    }

                    $usedExistingIds[$requestedStockId] = true;
                } else {
                    // Compatibilidad: si el navegador no envía ID, emparejar por la clave exacta.
                    $lote = trim((string) ($partida['lote'] ?? ''));
                    $fecha = !empty($partida['fecha_vencimiento'])
                        ? \Carbon\Carbon::parse($partida['fecha_vencimiento'])->format('Y-m-d')
                        : null;

                    $match = $remainingExisting->first(function ($row) use ($partida, $lote, $fecha) {
                        $fechaExistente = $row->fecha_vencimiento
                            ? \Carbon\Carbon::parse($row->fecha_vencimiento)->format('Y-m-d')
                            : null;

                        return (int) $row->product_id === (int) $partida['product_id']
                            && trim((string) ($row->lote ?? '')) === $lote
                            && $fechaExistente === $fecha;
                    });
                }

                if ($match) {
                    $matched[$match->id] = $index;
                    $remainingExisting->forget($match->id);
                    $incoming->put($index, array_merge($partida, ['_existing_id' => $match->id]));
                }
            }

            // Detectar saldo que ya fue trasladado a PICKING desde esta u otra ubicación.
            // Si el usuario vuelve a asignar ese mismo lote, se debe mover ese saldo,
            // no contabilizarlo como una entrada nueva ni duplicarlo.
            $pickingTransfers = [];
            $pickingCreditsByProduct = [];
            // Si la ubicación editada ES la Zona de picking, no hay traslados
            // que realizar desde PICKING hacia sí misma. Evita descontar/eliminar
            // una partida que luego se intenta actualizar por su mismo ID.
            $isPickingLocation = (int) $location->id === (int) $picking->id;

            $pickingRows = $isPickingLocation
                ? collect()
                : WarehouseStock::where('ubicacion_id', $picking->id)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

            $pickingAvailable = $pickingRows->mapWithKeys(fn ($row) => [$row->id => (float) $row->cantidad])->all();
            foreach ($incoming as $index => $partida) {
                $remainingToRestore = (float) $partida['cantidad'];
                $targetLot = trim((string) ($partida['lote'] ?? ''));
                $targetDate = !empty($partida['fecha_vencimiento'])
                    ? \Carbon\Carbon::parse($partida['fecha_vencimiento'])->format('Y-m-d')
                    : null;

                foreach ($pickingRows as $pickingRow) {
                    if ($remainingToRestore <= 0.000001) break;
                    if ((int) $pickingRow->product_id !== (int) $partida['product_id']) continue;
                    if (trim((string) ($pickingRow->lote ?? '')) !== $targetLot) continue;
                    $pickingDate = $pickingRow->fecha_vencimiento
                        ? \Carbon\Carbon::parse($pickingRow->fecha_vencimiento)->format('Y-m-d')
                        : null;
                    if ($pickingDate !== $targetDate) continue;

                    // Solo mover partidas de PICKING sin referencias históricas propias.
                    $hasPickingReservation = $hasReservations && DB::table('order_stock_reservations')
                        ->where('almacen_existencia_id', $pickingRow->id)->exists();
                    $hasPickingRetirement = $hasPickings && DB::table('order_reservation_pickings')
                        ->where('almacen_existencia_id', $pickingRow->id)->exists();
                    if ($hasPickingReservation || $hasPickingRetirement) continue;

                    $availableHere = (float) ($pickingAvailable[$pickingRow->id] ?? 0.0);
                    $take = min($remainingToRestore, $availableHere);
                    if ($take <= 0.000001) continue;
                    $pickingTransfers[$index][] = ['id' => $pickingRow->id, 'quantity' => $take];
                    $pickingCreditsByProduct[$partida['product_id']] =
                        ($pickingCreditsByProduct[$partida['product_id']] ?? 0.0) + $take;
                    $pickingAvailable[$pickingRow->id] = $availableHere - $take;
                    $remainingToRestore -= $take;
                }
            }

            // Validar stock global considerando partidas históricas que se trasladarán a PICKING.
            $proposedByProduct = [];
            foreach ($remainingExisting as $row) {
                if ($reservationStats[$row->id]['has_history']) {
                    $proposedByProduct[$row->product_id] = ($proposedByProduct[$row->product_id] ?? 0.0) + (float) $row->cantidad;
                }
            }
            foreach ($incoming as $partida) {
                $proposedByProduct[$partida['product_id']] = ($proposedByProduct[$partida['product_id']] ?? 0.0) + (float) $partida['cantidad'];
            }
            foreach ($proposedByProduct as $productId => $quantity) {
                $product = Product::whereKey($productId)->lockForUpdate()->firstOrFail();
                $outside = (float) WarehouseStock::where('product_id', $productId)
                    ->where('ubicacion_id', '!=', $location->id)->sum('cantidad');
                // Restar del cálculo el saldo de PICKING que se está trasladando a esta ubicación.
                $outside -= (float) ($pickingCreditsByProduct[$productId] ?? 0.0);
                $outside = max(0.0, $outside);
                if ($outside + $quantity > (float) $product->stock + 0.000001) {
                    throw ValidationException::withMessages([
                        'partidas' => "El producto {$product->nombre} supera su stock global disponible al guardar esta ubicación.",
                    ]);
                }
            }

            // Aplicar los traslados desde PICKING después de validar el stock global.
            foreach ($pickingTransfers as $transfers) {
                foreach ($transfers as $transfer) {
                    $source = WarehouseStock::whereKey($transfer['id'])->lockForUpdate()->first();
                    if (!$source) continue;
                    $source->cantidad = max(0.0, (float) $source->cantidad - (float) $transfer['quantity']);
                    if ((float) $source->cantidad <= 0.000001) {
                        $source->delete();
                    } else {
                        $source->save();
                    }
                }
            }

            // Las partidas quitadas con historial no se borran: saldo libre a PICKING,
            // y el registro original queda con el saldo que aún está reservado.
            foreach ($remainingExisting as $row) {
                $stats = $reservationStats[$row->id];
                if (!$stats['has_history']) {
                    $row->delete();
                    continue;
                }

                $reserved = min((float) $row->cantidad, (float) $stats['active_reserved']);
                $free = max(0.0, (float) $row->cantidad - $reserved);

                // En PICKING no se puede trasladar el saldo libre a la misma ubicación.
                // Si una partida con historial fue quitada del formulario, se conserva
                // completa para no perder stock ni romper referencias históricas.
                if ($isPickingLocation) {
                    continue;
                }

                if ($free > 0.000001) {
                    WarehouseStock::create([
                        'ubicacion_id' => $picking->id,
                        'product_id' => $row->product_id,
                        'lote' => $row->lote,
                        'fecha_vencimiento' => $row->fecha_vencimiento,
                        'cantidad' => $free,
                        'observaciones' => trim('Traslado automático desde ubicación ' . $location->id . '. ' . (string) $row->observaciones),
                    ]);
                }
                $row->cantidad = $reserved;
                $row->save();
            }

            // Actualizar las partidas coincidentes y crear las nuevas.
            foreach ($incoming as $partida) {
                $product = Product::findOrFail($partida['product_id']);
                $attributes = [
                    'product_id' => $product->id,
                    'lote' => $partida['lote'] ?? $product->lote,
                    'fecha_vencimiento' => $partida['fecha_vencimiento'] ?? $product->fecha_vencimiento,
                    'cantidad' => $partida['cantidad'],
                    'observaciones' => $partida['observaciones'] ?? null,
                ];

                if (!empty($partida['_existing_id'])) {
                    $row = WarehouseStock::whereKey($partida['_existing_id'])->lockForUpdate()->firstOrFail();
                    $reserved = $reservationStats[$row->id]['active_reserved'] ?? 0.0;
                    if ((float) $partida['cantidad'] + 0.000001 < $reserved) {
                        throw ValidationException::withMessages([
                            'partidas' => "La cantidad de {$product->nombre} no puede ser menor a las unidades que siguen reservadas.",
                        ]);
                    }
                    $row->update($attributes);
                } else {
                    WarehouseStock::create(array_merge($attributes, ['ubicacion_id' => $location->id]));
                }
            }

            $location->update([
                'product_id' => null,
                'cantidad' => 0,
                'observaciones' => $validated['observaciones'] ?? null,
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Partidas guardadas. Las partidas con historial se conservaron y su saldo libre se trasladó a la Zona de picking.',
        ]);
    }

    /**
     * Vacía una ubicación preservando reservas y trazabilidad histórica.
     * El saldo no reservado de partidas con historial se mueve a PICKING.
     * No modifica el stock global de products.
     */
    public function clear(WarehouseLocation $location)
    {
        DB::transaction(function () use ($location) {
            $location = WarehouseLocation::whereKey($location->id)->lockForUpdate()->firstOrFail();
            $picking = WarehouseLocation::query()->where('tipo', 'PICKING')->lockForUpdate()->first();

            $hasReservations = DB::getSchemaBuilder()->hasTable('order_stock_reservations');
            $hasPickings = DB::getSchemaBuilder()->hasTable('order_reservation_pickings');
            $hasRetiredColumn = $hasReservations
                && DB::getSchemaBuilder()->hasColumn('order_stock_reservations', 'cantidad_retirada');

            $rows = WarehouseStock::where('ubicacion_id', $location->id)->orderBy('id')->lockForUpdate()->get();
            foreach ($rows as $row) {
                $activeReserved = 0.0;
                $hasHistory = false;
                if ($hasReservations) {
                    $reservations = DB::table('order_stock_reservations')->where('almacen_existencia_id', $row->id)->get();
                    $hasHistory = $reservations->isNotEmpty();
                    foreach ($reservations as $reservation) {
                        if (strtoupper((string) $reservation->estado) === 'ACTIVA') {
                            $assigned = (float) $reservation->cantidad;
                            $retired = $hasRetiredColumn ? (float) ($reservation->cantidad_retirada ?? 0) : 0.0;
                            $activeReserved += max(0.0, $assigned - $retired);
                        }
                    }
                }
                if ($hasPickings && DB::table('order_reservation_pickings')->where('almacen_existencia_id', $row->id)->exists()) {
                    $hasHistory = true;
                }

                if ($activeReserved > (float) $row->cantidad + 0.000001) {
                    throw ValidationException::withMessages([
                        'ubicacion' => "La partida #{$row->id} tiene más unidades reservadas que saldo físico. No se puede vaciar hasta revisar esas reservas.",
                    ]);
                }

                if (!$hasHistory) {
                    $row->delete();
                    continue;
                }

                $reserved = min((float) $row->cantidad, $activeReserved);
                $free = max(0.0, (float) $row->cantidad - $reserved);
                if ($free > 0.000001) {
                    if (!$picking) {
                        throw ValidationException::withMessages([
                            'ubicacion' => 'No existe la Zona de picking para trasladar el saldo libre sin perder trazabilidad.',
                        ]);
                    }
                    WarehouseStock::create([
                        'ubicacion_id' => $picking->id,
                        'product_id' => $row->product_id,
                        'lote' => $row->lote,
                        'fecha_vencimiento' => $row->fecha_vencimiento,
                        'cantidad' => $free,
                        'observaciones' => trim('Traslado automático desde ubicación ' . $location->id . '. ' . (string) $row->observaciones),
                    ]);
                }
                $row->cantidad = $reserved;
                $row->save();
            }

            $location->update([
                'product_id' => null,
                'cantidad' => 0,
                'observaciones' => null,
            ]);
        });

        return redirect()->route('warehouse.index')->with('success',
            'Ubicación vaciada. Las partidas con historial se conservaron y el saldo libre pasó a la Zona de picking.');
    }

}
