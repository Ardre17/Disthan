<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class OrderPreparationController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Bandeja de preparación
    |--------------------------------------------------------------------------
    */

    public function index()
    {
        $orders = Order::with('client')
            ->where('estado', '!=', 'COMPLETO')
            ->latest()
            ->get();

        return view('orders.preparation.index', compact('orders'));
    }

    /*
    |--------------------------------------------------------------------------
    | Asistente de preparación
    |--------------------------------------------------------------------------
    */

    public function show(Order $order)
    {
        $order->load(['client', 'details.product']);
        $total = (float) $order->details->sum('cantidad_solicitada');
        $preparados = (float) $order->details->sum('cantidad_preparada');
        $progreso = $total > 0 ? round(($preparados / $total) * 100) : 0;

        $productoActual = $order->details()
            ->where('preparado', false)
            ->whereRaw('COALESCE(cantidad_preparada, 0) < COALESCE(cantidad_solicitada, 0)')
            ->with('product')->orderBy('orden_preparacion')->first();

        $numeroProducto = 0;
        if ($productoActual) {
            $numeroProducto = $order->details()
                ->where('orden_preparacion', '<=', $productoActual->orden_preparacion)->count();
        }

        return view('orders.preparation.show', compact(
            'order', 'productoActual', 'numeroProducto', 'total', 'preparados', 'progreso'
        ));
    }

    /** Avance de armado para polling desde las tres vistas de escritorio. */
    public function progress(Order $order)
    {
        $details = $order->details()->with('product')->get();
        $requested = (float) $details->sum('cantidad_solicitada');
        $prepared = (float) $details->sum('cantidad_preparada');

        return response()->json([
            'order_id' => $order->id,
            'order_type' => strtoupper(trim((string) $order->tipo_orden)),
            'requested' => $requested,
            'prepared' => $prepared,
            'pending' => max(0, $requested - $prepared),
            'percent' => $requested > 0 ? min(100, round(($prepared / $requested) * 100, 1)) : 0,
            'details' => $details->map(function ($d) {
                // Retiros físicos ya registrados desde Mobile: fuente real del detalle FEFO.
                $pickings = DB::table('order_reservation_pickings as p')
                    ->leftJoin('users as u', 'u.id', '=', 'p.user_id')
                    ->leftJoin('almacen_ubicaciones as a', 'a.id', '=', 'p.ubicacion_id')
                    ->where('p.order_detail_id', $d->id)
                    ->orderBy('p.created_at')
                    ->orderBy('p.id')
                    ->get([
                        'p.id', 'p.ubicacion_id', 'p.lote', 'p.fecha_vencimiento',
                        'p.cantidad', 'p.created_at', 'u.name as user_name',
                        DB::raw("CONCAT_WS('-', a.nivel, a.fila, COALESCE(a.espacio::text, a.slot::text)) as ubicacion_nombre"),
                    ]);

                return [
                    'id' => $d->id,
                    'requested' => (float) $d->cantidad_solicitada,
                    'prepared' => (float) ($d->cantidad_preparada ?? 0),
                    'dispatched' => (float) ($d->cantidad_despachada ?? 0),
                    'pending' => max(0, (float) $d->cantidad_solicitada - (float) ($d->cantidad_despachada ?? 0)),
                    'lot' => $d->lote,
                    'expiry' => $d->fecha_vencimiento,
                    'dispatch_confirmed' => (bool) ($d->despacho_confirmado ?? false),
                    'unit_price' => (float) ($d->precio_unitario ?? 0),
                    'pickings' => $pickings->map(fn ($p) => [
                        'id' => $p->id,
                        'location' => $p->ubicacion_nombre ?: ('Ubicación #' . $p->ubicacion_id),
                        'lot' => $p->lote ?: 'SIN-LOTE',
                        'expiry' => $p->fecha_vencimiento,
                        'quantity' => (float) $p->cantidad,
                        'user' => $p->user_name,
                        'created_at' => $p->created_at,
                    ])->values(),
                    'confirmed_at' => $d->informacion_confirmada_at,
                    'confirmed_by' => $d->informacion_confirmada_por,
                    'confirmed_lote' => $d->informacion_confirmada_lote,
                    'confirmed_produccion' => $d->informacion_confirmada_produccion,
                    'confirmed_vencimiento' => $d->informacion_confirmada_vencimiento,
                    'migrated_at' => $d->informacion_migrada_at ?? null,
                    'confirmed_user' => $d->informacion_confirmada_por ? DB::table('users')->where('id', $d->informacion_confirmada_por)->value('name') : null,
                    'prepared_by' => $d->preparado_por,
                    'prepared_user' => $d->preparado_por ? DB::table('users')->where('id', $d->preparado_por)->value('name') : null,
                    'prepared_at' => $d->fecha_preparacion,
                ];
            })->values(),
        ]);
    }

    /** Confirma que lote y fechas del detalle fueron revisados tras completar el armado. */
    public function confirmInformation(OrderDetail $detail)
    {
        $result = DB::transaction(function () use ($detail) {
            $locked = OrderDetail::query()->with('product')->whereKey($detail->id)->lockForUpdate()->firstOrFail();
            $requested = (float) ($locked->cantidad_solicitada ?? 0);
            $prepared = (float) ($locked->cantidad_preparada ?? 0);

            if ($requested <= 0 || $prepared <= 0) {
                throw ValidationException::withMessages([
                    'confirmacion' => 'No se puede confirmar: todavía no hay unidades preparadas.',
                ]);
            }

            // La confirmación parcial se permite solo al administrador y cuando
            // existe al menos un retiro real registrado desde Mobile.
            if ($prepared + 0.000001 < $requested) {
                $this->ensureAdmin();
                $retiradoMobile = (float) DB::table('order_reservation_pickings')
                    ->where('order_detail_id', $locked->id)
                    ->sum('cantidad');
                if ($retiradoMobile <= 0 || $retiradoMobile > $prepared + 0.000001) {
                    throw ValidationException::withMessages([
                        'confirmacion' => 'Para confirmar un armado parcial debe existir un retiro Mobile válido y no mayor a la cantidad preparada.',
                    ]);
                }
            }

            $lote = $locked->lote ?: ($locked->product?->lote ?? null);
            $produccion = $locked->fecha_produccion ?: ($locked->product?->fecha_produccion ?? null);
            $vencimiento = $locked->fecha_vencimiento ?: ($locked->product?->fecha_vencimiento ?? null);

            // Compatibilidad con armados antiguos: recuperar al último operario
            // desde la tabla móvil o, como respaldo, desde el último log.
            $preparedBy = $locked->preparado_por;
            if (!$preparedBy && Schema::hasTable('mobile_order_preparations')) {
                $preparedBy = DB::table('mobile_order_preparations')
                    ->where('order_detail_id', $locked->id)
                    ->value('updated_by');
            }
            if (!$preparedBy && Schema::hasTable('mobile_order_preparation_logs')) {
                $preparedBy = DB::table('mobile_order_preparation_logs')
                    ->where('order_detail_id', $locked->id)
                    ->orderByDesc('created_at')
                    ->orderByDesc('id')
                    ->value('user_id');
            }

            $now = now();

            $locked->forceFill([
                'preparado_por' => $preparedBy,
                'informacion_confirmada_at' => $now,
                'informacion_confirmada_por' => Auth::id(),
                'informacion_confirmada_lote' => $lote,
                'informacion_confirmada_produccion' => $produccion,
                'informacion_confirmada_vencimiento' => $vencimiento,
                'informacion_confirmada_preparado_por' => $preparedBy,
            ])->save();

            return [
                'success' => true,
                'confirmed_at' => $now->toIso8601String(),
                'confirmed_by' => Auth::id(),
                'confirmed_user' => Auth::user()?->name,
                'prepared_by' => $preparedBy,
                'prepared_user' => $preparedBy ? DB::table('users')->where('id', $preparedBy)->value('name') : null,
                'prepared_at' => $locked->fecha_preparacion,
                'lote' => $lote,
                'fecha_produccion' => $produccion,
                'fecha_vencimiento' => $vencimiento,
            ];
        }, 3);

        return response()->json($result);
    }

    /**
     * Validación administrativa de cantidades parciales.
     * Solo registra la autorización; no reserva ni descuenta inventario.
     */
    public function validatePartial(Request $request, OrderDetail $detail)
    {
        $this->ensureAdmin();

        $data = $request->validate([
            'cantidad_validada' => ['required', 'numeric', 'gt:0'],
            'motivo' => ['required', 'string', 'max:2000'],
        ]);

        $result = DB::transaction(function () use ($detail, $data) {
            $locked = OrderDetail::query()
                ->with(['order', 'product'])
                ->whereKey($detail->id)
                ->lockForUpdate()
                ->firstOrFail();

            $requested = (float) ($locked->cantidad_solicitada ?? 0);
            $prepared = (float) ($locked->cantidad_preparada ?? 0);
            $dispatched = (float) ($locked->cantidad_despachada ?? 0);
            $validated = (float) $data['cantidad_validada'];

            if ($locked->order && $locked->order->estado === 'COMPLETO') {
                throw ValidationException::withMessages([
                    'validacion' => 'No se puede validar un producto de un pedido ya cerrado.',
                ]);
            }

            if ($prepared <= 0 || $prepared >= $requested - 0.000001) {
                throw ValidationException::withMessages([
                    'validacion' => 'Esta acción es únicamente para productos con armado parcial.',
                ]);
            }

            if ($validated <= $dispatched + 0.000001 || $validated >= $requested - 0.000001) {
                throw ValidationException::withMessages([
                    'cantidad_validada' => 'La cantidad validada debe ser mayor a lo ya despachado y menor a lo solicitado.',
                ]);
            }

            DB::table('order_partial_validations')
                ->where('order_detail_id', $locked->id)
                ->where('estado', 'VALIDADA')
                ->update([
                    'estado' => 'REVOCADA',
                    'updated_at' => now(),
                ]);

            // La validación administrativa también deja confirmados los datos
            // de lote/fechas necesarios para la reserva FEFO del parcial.
            $preparedBy = $locked->preparado_por;
            $locked->forceFill([
                'informacion_confirmada_at' => now(),
                'informacion_confirmada_por' => Auth::id(),
                'informacion_confirmada_lote' => $locked->lote ?: ($locked->product?->lote ?? null),
                'informacion_confirmada_produccion' => $locked->fecha_produccion ?: ($locked->product?->fecha_produccion ?? null),
                'informacion_confirmada_vencimiento' => $locked->fecha_vencimiento ?: ($locked->product?->fecha_vencimiento ?? null),
                'informacion_confirmada_preparado_por' => $preparedBy,
            ])->save();

            $validationId = DB::table('order_partial_validations')->insertGetId([
                'order_detail_id' => $locked->id,
                'cantidad_reportada' => $prepared,
                'cantidad_validada' => $validated,
                'motivo' => trim($data['motivo']),
                'estado' => 'VALIDADA',
                'validated_by' => Auth::id(),
                'validated_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return [
                'success' => true,
                'validation_id' => $validationId,
                'cantidad_reportada' => $prepared,
                'cantidad_validada' => $validated,
                'motivo' => trim($data['motivo']),
                'message' => 'Cantidad parcial validada. El inventario permanece intacto.',
            ];
        }, 3);

        return response()->json($result);
    }

    /**
     * Conserva la migración histórica de lote/fechas, pero NO registra despacho
     * ni modifica existencias. La salida física se realiza exclusivamente en
     * confirmDispatch().
     */
    public function migrateConfirmedInformation(OrderDetail $detail)
    {
        $result = DB::transaction(function () use ($detail) {
            $locked = OrderDetail::query()->whereKey($detail->id)->lockForUpdate()->firstOrFail();

            $requested = (float) ($locked->cantidad_solicitada ?? 0);
            $prepared = (float) ($locked->cantidad_preparada ?? 0);
            if ($requested > 0 && $prepared + 0.000001 < $requested) {
                $this->ensureAdmin();
            }

            if (!$locked->informacion_confirmada_at) {
                throw ValidationException::withMessages([
                    'confirmacion' => 'Primero debes confirmar el lote y las fechas del producto.',
                ]);
            }

            $preparedBy = $locked->informacion_confirmada_preparado_por
                ?? $locked->preparado_por;

            if (!$preparedBy && Schema::hasTable('mobile_order_preparations')) {
                $preparedBy = DB::table('mobile_order_preparations')
                    ->where('order_detail_id', $locked->id)
                    ->value('updated_by');
            }

            if (!$preparedBy && Schema::hasTable('mobile_order_preparation_logs')) {
                $preparedBy = DB::table('mobile_order_preparation_logs')
                    ->where('order_detail_id', $locked->id)
                    ->orderByDesc('created_at')
                    ->orderByDesc('id')
                    ->value('user_id');
            }

            // La migración de lote/fechas no es una confirmación de despacho.
            // En SUPERMERCADO las cantidades de Mobile solo se consideran
            // despachadas después de crear order_dispatches y sus detalles.
            $tipoOrden = strtoupper(trim((string) DB::table('orders')
                ->where('id', $locked->order_id)
                ->value('tipo_orden')));

            $retiradoMobile = (float) DB::table('order_reservation_pickings')
                ->where('order_detail_id', $locked->id)
                ->sum('cantidad');

            if ($retiradoMobile > (float) $locked->cantidad_solicitada + 0.000001) {
                throw ValidationException::withMessages([
                    'confirmacion' => 'La cantidad retirada desde Mobile supera la cantidad solicitada. Revisa los retiros antes de migrar.',
                ]);
            }

            $cantidadDespachada = (float) ($locked->cantidad_despachada ?? 0);
            if (in_array($tipoOrden, ['LOCAL', 'ENCOMIENDA'], true) && $retiradoMobile > 0) {
                $cantidadDespachada = $retiradoMobile;
            }

            $migratedAt = now();
            $changes = [
                'lote' => $locked->informacion_confirmada_lote,
                'fecha_produccion' => $locked->informacion_confirmada_produccion,
                'fecha_vencimiento' => $locked->informacion_confirmada_vencimiento,
                'preparado_por' => $preparedBy,
                'informacion_migrada_at' => $migratedAt,
                'informacion_migrada_por' => Auth::id(),
            ];

            // LOCAL/ENCOMIENDA formalizan retiros Mobile históricos aquí.
            // SUPERMERCADO jamás modifica cantidad_despachada desde esta acción.
            if (in_array($tipoOrden, ['LOCAL', 'ENCOMIENDA'], true)) {
                $changes['cantidad_despachada'] = $cantidadDespachada;
                $changes['subtotal'] = round($cantidadDespachada * (float) $locked->precio_unitario, 2);
            }

            $locked->forceFill($changes)->save();

            $mensajeMigracion = in_array($tipoOrden, ['LOCAL', 'ENCOMIENDA'], true)
                ? 'Información migrada. Se formalizaron los retiros Mobile sin volver a descontar inventario.'
                : 'Información de lote y fechas migrada. El despacho y el descuento de stock se registran al confirmar la salida.';

            return [
                'success' => true,
                'message' => $mensajeMigracion,
                'cantidad_despachada' => $cantidadDespachada,
                'cantidad_pendiente' => max(0, (float) $locked->cantidad_solicitada - $cantidadDespachada),
                'subtotal' => (float) $locked->subtotal,
                'despacho_confirmado' => (bool) $locked->despacho_confirmado,
                'lote' => $locked->lote,
                'fecha_produccion' => $locked->fecha_produccion,
                'fecha_vencimiento' => $locked->fecha_vencimiento,
                'migrated_at' => $migratedAt->toIso8601String(),
            ];
        }, 3);

        return response()->json($result);
    }

    /**
     * Reserva automáticamente las cantidades preparadas usando FEFO.
     * No descuenta almacen_existencias ni products.stock.
     */
    public function reserveOrder(Order $order)
    {
        // La generación de reservas FEFO es una acción exclusiva del administrador.
        $this->ensureAdmin();

        $result = DB::transaction(function () use ($order) {
            $lockedOrder = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            $details = OrderDetail::query()
                ->where('order_id', $lockedOrder->id)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($details->isEmpty()) {
                throw ValidationException::withMessages([
                    'pedido' => 'El pedido no tiene productos para reservar.',
                ]);
            }

            if (strtoupper(trim((string) $lockedOrder->tipo_orden)) === 'SUPERMERCADO') {
                if (!Schema::hasColumn('order_dispatch_details', 'picking_id')) {
                    throw ValidationException::withMessages([
                        'reserva' => 'Falta la columna picking_id en order_dispatch_details. Actualiza la estructura de trazabilidad antes de continuar.',
                    ]);
                }

                $pendingMobilePickings = DB::table('order_reservation_pickings as p')
                    ->where('p.order_id', $lockedOrder->id)
                    ->whereNotExists(function ($query) {
                        $query->select(DB::raw(1))
                            ->from('order_dispatch_details as odd')
                            ->whereColumn('odd.picking_id', 'p.id');
                    })
                    ->exists();

                if ($pendingMobilePickings) {
                    throw ValidationException::withMessages([
                        'reserva' => 'Hay retiros Mobile pendientes de formalizar. Confirma primero el despacho o reasigna las cantidades pendientes desde la reserva manual.',
                    ]);
                }
            }

            // Recalcular reservas desde cero para este pedido, sin tocar reservas de otros pedidos.
            DB::table('order_stock_reservations')
                ->where('order_id', $lockedOrder->id)
                ->where('estado', 'ACTIVA')
                ->update([
                    'estado' => 'LIBERADA',
                    'released_at' => now(),
                    'updated_at' => now(),
                ]);

            $reservedSummary = [];

            foreach ($details as $detail) {
                $requested = (float) ($detail->cantidad_solicitada ?? 0);
                $prepared = (float) ($detail->cantidad_preparada ?? 0);
                $dispatched = (float) ($detail->cantidad_despachada ?? 0);
                $isPartial = $requested > 0 && $prepared + 0.000001 < $requested;
                $validatedPartial = null;

                if ($isPartial) {
                    // Los operarios solo reservan líneas completas; las parciales
                    // quedan para la intervención explícita del administrador.
                    if (!$this->isAdmin()) {
                        continue;
                    }

                    $validatedPartial = DB::table('order_partial_validations')
                        ->where('order_detail_id', $detail->id)
                        ->where('estado', 'VALIDADA')
                        ->orderByDesc('validated_at')
                        ->orderByDesc('id')
                        ->first();

                    // El armado parcial sin autorización queda pendiente y no se reserva.
                    if (!$validatedPartial) {
                        continue;
                    }

                    $authorizedQuantity = (float) $validatedPartial->cantidad_validada;
                    $toReserve = max(0, $authorizedQuantity - $dispatched);
                } else {
                    $toReserve = max(0, $prepared - $dispatched);
                }

                if ($toReserve <= 0) {
                    continue;
                }

                // La reserva FEFO utiliza lote, vencimiento y ubicación de cada
                // existencia física. La confirmación administrativa de información
                // histórica no es requisito para líneas armadas al 100 %.
                // Las líneas parciales siguen protegidas por la validación admin
                // comprobada arriba.

                if ($prepared > $requested + 0.000001) {
                    throw ValidationException::withMessages([
                        'reserva' => "La cantidad preparada del detalle {$detail->id} supera la cantidad solicitada.",
                    ]);
                }

                // Serializa las reservas del mismo producto para evitar sobreasignación concurrente.
                Product::query()->whereKey($detail->product_id)->lockForUpdate()->firstOrFail();

                $stocks = collect();
                $principalStocks = DB::table('almacen_existencias')
                    ->where('product_id', $detail->product_id)->where('cantidad', '>', 0)
                    ->get()->map(function ($row) { $row->almacen_origen = 'PRINCIPAL'; return $row; });
                $stocks = $stocks->concat($principalStocks);
                if (Schema::hasTable('almacen_exterior_existencias')) {
                    $exteriorStocks = DB::table('almacen_exterior_existencias')
                        ->where('tipo_item', 'PRODUCTO')->where('product_id', $detail->product_id)
                        ->where('cantidad', '>', 0)
                        ->get()->map(function ($row) { $row->almacen_origen = 'EXTERIOR'; return $row; });
                    $stocks = $stocks->concat($exteriorStocks);
                }
                $stocks = $stocks->sortBy(fn ($row) => [
                    $row->fecha_vencimiento ? 0 : 1,
                    $row->fecha_vencimiento ?? '9999-12-31',
                    $row->almacen_origen,
                    $row->id,
                ])->values();

                $remaining = $toReserve;
                foreach ($stocks as $stockRow) {
                    $origin = $stockRow->almacen_origen;
                    $reservedQuery = DB::table('order_stock_reservations')
                        ->where('estado', 'ACTIVA')->where('almacen_origen', $origin);
                    $reservedQuery = $origin === 'EXTERIOR'
                        ? $reservedQuery->where('almacen_exterior_existencia_id', $stockRow->id)
                        : $reservedQuery->where('almacen_existencia_id', $stockRow->id);
                    $alreadyReserved = (float) $reservedQuery->sum('cantidad');
                    $available = max(0, (float) $stockRow->cantidad - $alreadyReserved);
                    if ($available <= 0) continue;

                    $take = min($remaining, $available);
                    DB::table('order_stock_reservations')->insert([
                        'order_id' => $lockedOrder->id,
                        'order_detail_id' => $detail->id,
                        'almacen_existencia_id' => $origin === 'PRINCIPAL' ? $stockRow->id : null,
                        'almacen_exterior_existencia_id' => $origin === 'EXTERIOR' ? $stockRow->id : null,
                        'almacen_origen' => $origin,
                        'cantidad' => $take,
                        'cantidad_retirada' => 0,
                        'estado' => 'ACTIVA',
                        'reserved_by' => Auth::id(),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                    $reservedSummary[] = [
                        'order_detail_id' => $detail->id,
                        'existencia_id' => $stockRow->id,
                        'almacen_origen' => $origin,
                        'lote' => $stockRow->lote,
                        'fecha_vencimiento' => $stockRow->fecha_vencimiento,
                        'ubicacion_id' => $stockRow->ubicacion_id,
                        'cantidad' => $take,
                    ];
                    $remaining -= $take;
                    if ($remaining <= 0.000001) break;
                }

                if ($remaining > 0.000001) {
                    throw ValidationException::withMessages([
                        'reserva' => "Stock ubicado insuficiente para el producto del detalle {$detail->id}. Faltan {$remaining} unidades para reservar.",
                    ]);
                }
            }

            return [
                'success' => true,
                'order_id' => $lockedOrder->id,
                'reservations' => $reservedSummary,
                'reserved_total' => array_sum(array_column($reservedSummary, 'cantidad')),
                'message' => 'Reserva FEFO generada. El stock físico y global permanece intacto.',
            ];
        }, 3);

        if (request()->expectsJson()) {
            return response()->json($result);
        }

        return redirect()->back()->with('success', $result['message']);
    }

    /**
     * Confirma la salida física de las reservas activas del pedido.
     * La clave debe ser generada una sola vez por intento lógico y reutilizada
     * si el cliente reintenta la misma petición.
     */
    public function confirmDispatch(Request $request, Order $order)
    {
        $data = $request->validate([
            'confirmation_key' => ['required', 'string', 'max:100'],
            'observation' => ['nullable', 'string', 'max:2000'],
            'quantities' => ['nullable', 'array'],
            'quantities.*' => ['numeric', 'gt:0'],
        ]);

        $result = DB::transaction(function () use ($order, $data) {
            $lockedOrder = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            $existingDispatch = DB::table('order_dispatches')
                ->where('confirmation_key', $data['confirmation_key'])
                ->first();

            if ($existingDispatch) {
                if ((int) $existingDispatch->order_id !== (int) $lockedOrder->id) {
                    throw ValidationException::withMessages([
                        'confirmation_key' => 'La clave de confirmación ya fue utilizada en otro pedido.',
                    ]);
                }

                return [
                    'success' => true,
                    'duplicate' => true,
                    'dispatch_id' => $existingDispatch->id,
                    'message' => 'Este despacho ya había sido confirmado. No se volvió a descontar inventario.',
                ];
            }

            // LOCAL y ENCOMIENDA: Mobile ya descontó físicamente cada retiro.
            // Aquí solo se formaliza el despacho y se vinculan los pickings para
            // impedir que una misma retirada vuelva a contabilizarse.
            $tipoOrden = strtoupper(trim((string) ($lockedOrder->tipo_orden ?? '')));
            if (in_array($tipoOrden, ['LOCAL', 'ENCOMIENDA'], true)) {
                if (!Schema::hasTable('order_reservation_pickings')
                    || !Schema::hasColumn('order_dispatch_details', 'picking_id')) {
                    throw ValidationException::withMessages([
                        'despacho' => 'Falta la estructura de trazabilidad de retiros Mobile. Verifica la actualización SQL antes de confirmar.',
                    ]);
                }

                $pickings = DB::table('order_reservation_pickings')
                    ->where('order_id', $lockedOrder->id)
                    ->whereNotExists(function ($query) {
                        $query->select(DB::raw(1))
                            ->from('order_dispatch_details as odd')
                            ->whereColumn('odd.picking_id', 'order_reservation_pickings.id');
                    })
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                if ($pickings->isEmpty()) {
                    throw ValidationException::withMessages([
                        'despacho' => 'No hay retiros Mobile pendientes de confirmar. Registra primero las cantidades retiradas desde el móvil.',
                    ]);
                }

                $dispatchId = DB::table('order_dispatches')->insertGetId([
                    'order_id' => $lockedOrder->id,
                    'confirmation_key' => $data['confirmation_key'],
                    'confirmed_by' => Auth::id(),
                    'confirmed_at' => now(),
                    'observation' => $data['observation'] ?? null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $detailTotals = [];
                $productTotals = [];
                $dispatchLines = [];
                foreach ($pickings as $picking) {
                    $origin = strtoupper((string) ($picking->almacen_origen ?? 'PRINCIPAL'));
                    $stockId = $origin === 'EXTERIOR' ? $picking->almacen_exterior_existencia_id : $picking->almacen_existencia_id;
                    $stockTable = $origin === 'EXTERIOR' ? 'almacen_exterior_existencias' : 'almacen_existencias';
                    $stockRow = $stockId ? DB::table($stockTable)->where('id', $stockId)->first() : null;
                    $currentPhysical = (float) ($stockRow->cantidad ?? 0);

                    DB::table('order_dispatch_details')->insert([
                        'order_dispatch_id' => $dispatchId,
                        'picking_id' => $picking->id,
                        'order_detail_id' => $picking->order_detail_id,
                        'almacen_existencia_id' => $origin === 'PRINCIPAL' ? $stockId : null,
                        'almacen_exterior_existencia_id' => $origin === 'EXTERIOR' ? $stockId : null,
                        'almacen_origen' => $origin,
                        'product_id' => $picking->product_id,
                        // La ubicación depende del almacén de origen.
                        'ubicacion_id' => $origin === 'PRINCIPAL'
                            ? $picking->ubicacion_id
                            : null,
                        'almacen_exterior_ubicacion_id' => $origin === 'EXTERIOR'
                            ? $picking->ubicacion_id
                            : null,
                        'lote' => $picking->lote,
                        'fecha_vencimiento' => $picking->fecha_vencimiento,
                        'cantidad' => $picking->cantidad,
                        // El movimiento físico ya quedó registrado al guardar Mobile.
                        // Se conserva el saldo observado al confirmar, sin otro descuento.
                        'stock_before' => $currentPhysical,
                        'stock_after' => $currentPhysical,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);

                    $detailId = (int) $picking->order_detail_id;
                    $detailTotals[$detailId] = ($detailTotals[$detailId] ?? 0) + (float) $picking->cantidad;
                    $productId = (int) $picking->product_id;
                    $productTotals[$productId] = ($productTotals[$productId] ?? 0) + (float) $picking->cantidad;
                    $dispatchLines[] = [
                        'picking_id' => $picking->id,
                        'detail_id' => $detailId,
                        'product_id' => (int) $picking->product_id,
                        'quantity' => (float) $picking->cantidad,
                        'lot' => $picking->lote,
                        'expiration' => $picking->fecha_vencimiento,
                        'location_id' => (int) $picking->ubicacion_id,
                        'almacen_origen' => $origin,
                    ];
                }

                // El stock global se descuenta aquí, al confirmar el despacho, una sola vez por producto.
                foreach ($productTotals as $productId => $quantity) {
                    $product = Product::query()->whereKey($productId)->lockForUpdate()->firstOrFail();
                    $before = (float) ($product->stock ?? 0);
                    if ($before + 0.000001 < $quantity) throw ValidationException::withMessages(['despacho' => "Stock global insuficiente para el producto {$productId}."]);
                    $after = $before - $quantity;
                    $product->stock = $after;
                    $product->save();
                    DB::table('inventory_movements')->insert([
                        'product_id' => $productId, 'raw_material_id' => null, 'client_id' => $lockedOrder->client_id,
                        'user_id' => Auth::id(), 'movement_type' => 'SALIDA_PEDIDO', 'entry' => 0, 'exit' => $quantity,
                        'stock_before' => $before, 'stock_after' => $after, 'document_number' => $lockedOrder->numero_orden,
                        'observation' => 'Despacho DISTAN #' . $dispatchId, 'created_at' => now(), 'updated_at' => now(),
                    ]);
                }

                $details = OrderDetail::query()
                    ->where('order_id', $lockedOrder->id)
                    ->lockForUpdate()
                    ->get();
                foreach ($details as $detail) {
                    $sentNow = (float) ($detailTotals[$detail->id] ?? 0);
                    if ($sentNow <= 0) continue;

                    $currentDispatched = (float) ($detail->cantidad_despachada ?? 0);
                    $requested = (float) ($detail->cantidad_solicitada ?? 0);

                    // Compatibilidad con retiros Mobile migrados previamente:
                    // cantidad_despachada puede incluir ya el total de los pickings,
                    // aunque todavía no exista order_dispatch_details. En ese caso
                    // no se vuelve a sumar el mismo retiro. Si ya hubo despachos
                    // formales, se suma el nuevo retiro al acumulado formal.
                    $formallyDispatchedBefore = (float) DB::table('order_dispatch_details')
                        ->where('order_detail_id', $detail->id)
                        ->where('order_dispatch_id', '<>', $dispatchId)
                        ->sum('cantidad');
                    $newDispatched = max($currentDispatched, $formallyDispatchedBefore + $sentNow);

                    if ($newDispatched > $requested + 0.000001) {
                        throw ValidationException::withMessages([
                            'despacho' => "Los retiros registrados superan la cantidad solicitada del detalle {$detail->id}.",
                        ]);
                    }
                    $detail->forceFill([
                        'cantidad_despachada' => $newDispatched,
                        'despacho_confirmado' => true,
                        'subtotal' => round($newDispatched * (float) ($detail->precio_unitario ?? 0), 2),
                        'estado_item' => $newDispatched + 0.000001 >= $requested ? 'COMPLETO' : 'PARCIAL',
                    ])->save();
                }

                $lockedOrder->refresh();
                $orderDetails = OrderDetail::query()->where('order_id', $lockedOrder->id)->get();
                $lockedOrder->subtotal = (float) $orderDetails->sum('subtotal');
                $lockedOrder->igv = round($lockedOrder->subtotal * 0.18, 2);
                $lockedOrder->total = $lockedOrder->subtotal + $lockedOrder->igv;
                $totalRequested = (float) $orderDetails->sum('cantidad_solicitada');
                $totalDispatched = (float) $orderDetails->sum('cantidad_despachada');
                if ($totalDispatched <= 0) {
                    $lockedOrder->estado = 'INCOMPLETO';
                } elseif ($totalDispatched + 0.000001 >= $totalRequested) {
                    $lockedOrder->estado = 'COMPLETO';
                    $lockedOrder->fecha_cierre = now();
                } else {
                    $lockedOrder->estado = 'PARCIAL';
                    if ($lockedOrder->getOriginal('estado') === 'COMPLETO') $lockedOrder->fecha_cierre = null;
                }
                $lockedOrder->save();

                return [
                    'success' => true,
                    'duplicate' => false,
                    'dispatch_id' => $dispatchId,
                    'order_id' => $lockedOrder->id,
                    'dispatched' => $dispatchLines,
                    'message' => 'Despacho confirmado a partir de los retiros Mobile. No se volvió a descontar inventario.',
                ];
            }

            // SUPERMERCADO: Mobile ya descontó la existencia física y registró
            // cada retiro en order_reservation_pickings. Aquí solo se formaliza
            // la salida, se descuenta el stock global una vez y se enlaza cada
            // picking al despacho. Nunca se vuelve a descontar el stock físico.
            if ($tipoOrden === 'SUPERMERCADO') {
                if (!Schema::hasTable('order_reservation_pickings')
                    || !Schema::hasColumn('order_dispatch_details', 'picking_id')) {
                    throw ValidationException::withMessages([
                        'despacho' => 'Falta la estructura para formalizar los retiros Mobile de SUPERMERCADO. Verifica order_reservation_pickings y order_dispatch_details.picking_id.',
                    ]);
                }

                $pickings = DB::table('order_reservation_pickings as p')
                    ->join('order_stock_reservations as r', 'r.id', '=', 'p.reservation_id')
                    ->join('order_details as od', 'od.id', '=', 'p.order_detail_id')
                    ->where('p.order_id', $lockedOrder->id)
                    ->whereIn('r.estado', ['ACTIVA', 'CONSUMIDA'])
                    ->whereNotExists(function ($query) {
                        $query->select(DB::raw(1))
                            ->from('order_dispatch_details as odd')
                            ->whereColumn('odd.picking_id', 'p.id');
                    })
                    ->orderBy('p.id')
                    ->select(
                        'p.*',
                        'r.cantidad as cantidad_asignada',
                        'r.cantidad_retirada as cantidad_retirada_reserva',
                        'r.estado as estado_reserva',
                        'od.cantidad_solicitada',
                        'od.cantidad_preparada',
                        'od.cantidad_despachada',
                        'od.precio_unitario'
                    )
                    ->lockForUpdate()
                    ->get();

                if ($pickings->isEmpty()) {
                    throw ValidationException::withMessages([
                        'despacho' => 'No hay retiros Mobile pendientes de formalizar para este pedido. No se descontó inventario.',
                    ]);
                }

                $reservationPickTotals = $pickings->groupBy('reservation_id')->map(
                    fn ($rows) => (float) $rows->sum('cantidad')
                );
                $reservationsById = DB::table('order_stock_reservations')
                    ->whereIn('id', $reservationPickTotals->keys())
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                foreach ($reservationPickTotals as $reservationId => $pickedQuantity) {
                    $reservation = $reservationsById->get($reservationId);
                    if (!$reservation || !in_array(strtoupper((string) $reservation->estado), ['ACTIVA', 'CONSUMIDA'], true)) {
                        throw ValidationException::withMessages([
                            'despacho' => "La reserva {$reservationId} no está disponible para formalizar el retiro Mobile.",
                        ]);
                    }
                    if ($pickedQuantity > (float) $reservation->cantidad + 0.000001) {
                        throw ValidationException::withMessages([
                            'despacho' => "Los retiros de la reserva {$reservationId} superan la cantidad asignada.",
                        ]);
                    }
                    if ((float) ($reservation->cantidad_retirada ?? 0) + 0.000001 < $pickedQuantity) {
                        throw ValidationException::withMessages([
                            'despacho' => "La reserva {$reservationId} no coincide con la cantidad retirada registrada. Revisa el picking antes de confirmar.",
                        ]);
                    }
                }

                // Las líneas parciales requieren validación administrativa, igual que el flujo anterior.
                $detailIds = $pickings->pluck('order_detail_id')->unique()->values();
                $detailsToValidate = OrderDetail::query()
                    ->whereIn('id', $detailIds)
                    ->lockForUpdate()
                    ->get();
                foreach ($detailsToValidate as $detailToValidate) {
                    $requested = (float) ($detailToValidate->cantidad_solicitada ?? 0);
                    $prepared = (float) ($detailToValidate->cantidad_preparada ?? 0);
                    if ($requested > 0 && $prepared + 0.000001 < $requested) {
                        $this->ensureAdmin();
                        $partialValidation = DB::table('order_partial_validations')
                            ->where('order_detail_id', $detailToValidate->id)
                            ->where('estado', 'VALIDADA')
                            ->orderByDesc('validated_at')
                            ->orderByDesc('id')
                            ->first();
                        if (!$partialValidation) {
                            throw ValidationException::withMessages([
                                'despacho' => "El producto parcial del detalle {$detailToValidate->id} requiere validación del administrador antes del despacho.",
                            ]);
                        }
                        $alreadyFormallyDispatched = (float) DB::table('order_dispatch_details')
                            ->where('order_detail_id', $detailToValidate->id)
                            ->sum('cantidad');
                        $authorizedRemaining = max(0, (float) $partialValidation->cantidad_validada - $alreadyFormallyDispatched);
                        if ((float) $pickings->where('order_detail_id', $detailToValidate->id)->sum('cantidad') > $authorizedRemaining + 0.000001) {
                            throw ValidationException::withMessages([
                                'despacho' => "Los retiros del detalle {$detailToValidate->id} superan la cantidad autorizada por el administrador.",
                            ]);
                        }
                    }
                }

                $productIdsToLock = $pickings->pluck('product_id')->unique()->sort()->values();
                foreach ($productIdsToLock as $productIdToLock) {
                    Product::query()->whereKey($productIdToLock)->lockForUpdate()->firstOrFail();
                }

                $dispatchId = DB::table('order_dispatches')->insertGetId([
                    'order_id' => $lockedOrder->id,
                    'confirmation_key' => $data['confirmation_key'],
                    'confirmed_by' => Auth::id(),
                    'confirmed_at' => now(),
                    'observation' => $data['observation'] ?? null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $productTotals = [];
                $detailTotals = [];
                $dispatchLines = [];

                foreach ($pickings as $picking) {
                    $origin = strtoupper((string) ($picking->almacen_origen ?? 'PRINCIPAL'));
                    $stockId = $origin === 'EXTERIOR'
                        ? ($picking->almacen_exterior_existencia_id ?? null)
                        : ($picking->almacen_existencia_id ?? null);
                    $stockTable = $origin === 'EXTERIOR'
                        ? 'almacen_exterior_existencias'
                        : 'almacen_existencias';
                    $stockRow = $stockId
                        ? DB::table($stockTable)->where('id', $stockId)->lockForUpdate()->first()
                        : null;

                    if (!$stockRow) {
                        throw ValidationException::withMessages([
                            'despacho' => "No se encontró la existencia {$origin} del picking {$picking->id}.",
                        ]);
                    }

                    $quantity = (float) $picking->cantidad;
                    if ($quantity <= 0) {
                        throw ValidationException::withMessages([
                            'despacho' => "El picking {$picking->id} tiene una cantidad no válida.",
                        ]);
                    }

                    // La existencia ya fue descontada al guardar Mobile. Se registra
                    // el saldo actual como referencia, sin modificarlo nuevamente.
                    $currentPhysical = (float) $stockRow->cantidad;
                    DB::table('order_dispatch_details')->insert([
                        'order_dispatch_id' => $dispatchId,
                        'picking_id' => $picking->id,
                        'order_detail_id' => $picking->order_detail_id,
                        'almacen_existencia_id' => $origin === 'PRINCIPAL' ? $stockId : null,
                        'almacen_exterior_existencia_id' => $origin === 'EXTERIOR' ? $stockId : null,
                        'almacen_origen' => $origin,
                        'product_id' => $picking->product_id,
                        'ubicacion_id' => $origin === 'PRINCIPAL' ? $picking->ubicacion_id : null,
                        'almacen_exterior_ubicacion_id' => $origin === 'EXTERIOR' ? $picking->ubicacion_id : null,
                        'lote' => $picking->lote,
                        'fecha_vencimiento' => $picking->fecha_vencimiento,
                        'cantidad' => $quantity,
                        'stock_before' => $currentPhysical,
                        'stock_after' => $currentPhysical,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);

                    $productId = (int) $picking->product_id;
                    $detailId = (int) $picking->order_detail_id;
                    $productTotals[$productId] = ($productTotals[$productId] ?? 0) + $quantity;
                    $detailTotals[$detailId] = ($detailTotals[$detailId] ?? 0) + $quantity;
                    $dispatchLines[] = [
                        'picking_id' => (int) $picking->id,
                        'reservation_id' => (int) $picking->reservation_id,
                        'detail_id' => $detailId,
                        'product_id' => $productId,
                        'quantity' => $quantity,
                        'lot' => $picking->lote,
                        'expiration' => $picking->fecha_vencimiento,
                        'location_id' => (int) $picking->ubicacion_id,
                        'almacen_origen' => $origin,
                    ];
                }

                // El stock global se descuenta una sola vez por producto al formalizar.
                foreach ($productTotals as $productId => $quantity) {
                    $product = Product::query()->whereKey($productId)->lockForUpdate()->firstOrFail();
                    $globalBefore = (float) ($product->stock ?? 0);
                    if ($globalBefore + 0.000001 < $quantity) {
                        throw ValidationException::withMessages([
                            'despacho' => "Stock global insuficiente para el producto {$productId}.",
                        ]);
                    }
                    $globalAfter = $globalBefore - $quantity;
                    $product->stock = $globalAfter;
                    $product->save();

                    DB::table('inventory_movements')->insert([
                        'product_id' => $productId,
                        'raw_material_id' => null,
                        'client_id' => $lockedOrder->client_id,
                        'user_id' => Auth::id(),
                        'movement_type' => 'SALIDA_PEDIDO',
                        'entry' => 0,
                        'exit' => $quantity,
                        'stock_before' => $globalBefore,
                        'stock_after' => $globalAfter,
                        'document_number' => $lockedOrder->numero_orden,
                        'observation' => 'Despacho SUPERMERCADO DISTAN #' . $dispatchId,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                // Marcar cada picking como formalizado y separar el tramo consumido
                // del saldo que aún puede asignarse a otro lote.
                foreach ($reservationPickTotals as $reservationId => $pickedQuantity) {
                    $reservation = $reservationsById->get($reservationId);
                    $assigned = (float) $reservation->cantidad;
                    $remainingAssigned = max(0, $assigned - $pickedQuantity);

                    if ($remainingAssigned <= 0.000001) {
                        DB::table('order_stock_reservations')->where('id', $reservationId)->update([
                            'estado' => 'CONSUMIDA',
                            'cantidad_retirada' => $assigned,
                            'consumed_at' => now(),
                            'updated_at' => now(),
                        ]);
                    } else {
                        // Conservar el ID original como tramo consumido para que
                        // los pickings históricos sigan apuntando a su reserva.
                        // El saldo no retirado recibe un nuevo ID y puede continuar
                        // en Mobile sin mezclarlo con los retiros ya formalizados.
                        DB::table('order_stock_reservations')->where('id', $reservationId)->update([
                            'cantidad' => $pickedQuantity,
                            'cantidad_retirada' => $pickedQuantity,
                            'estado' => 'CONSUMIDA',
                            'consumed_at' => now(),
                            'updated_at' => now(),
                        ]);
                        DB::table('order_stock_reservations')->insert([
                            'order_id' => $reservation->order_id,
                            'order_detail_id' => $reservation->order_detail_id,
                            'almacen_existencia_id' => $reservation->almacen_existencia_id,
                            'almacen_exterior_existencia_id' => $reservation->almacen_exterior_existencia_id,
                            'almacen_origen' => $reservation->almacen_origen,
                            'cantidad' => $remainingAssigned,
                            'cantidad_retirada' => 0,
                            'estado' => 'ACTIVA',
                            'reserved_by' => $reservation->reserved_by,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }
                }

                $details = OrderDetail::query()
                    ->where('order_id', $lockedOrder->id)
                    ->lockForUpdate()
                    ->get();

                foreach ($details as $detail) {
                    $sentNow = (float) ($detailTotals[$detail->id] ?? 0);
                    if ($sentNow <= 0) {
                        continue;
                    }
                    $currentDispatched = (float) ($detail->cantidad_despachada ?? 0);
                    $formallyDispatchedBefore = (float) DB::table('order_dispatch_details')
                        ->where('order_detail_id', $detail->id)
                        ->where('order_dispatch_id', '<>', $dispatchId)
                        ->sum('cantidad');
                    // Compatibilidad con registros migrados previamente: nunca sumar dos veces.
                    $newDispatched = max($currentDispatched, $formallyDispatchedBefore + $sentNow);
                    $requested = (float) ($detail->cantidad_solicitada ?? 0);
                    if ($newDispatched > $requested + 0.000001) {
                        throw ValidationException::withMessages([
                            'despacho' => "Los retiros del detalle {$detail->id} superan la cantidad solicitada.",
                        ]);
                    }
                    $detail->forceFill([
                        'cantidad_despachada' => $newDispatched,
                        'despacho_confirmado' => true,
                        'subtotal' => round($newDispatched * (float) ($detail->precio_unitario ?? 0), 2),
                        'estado_item' => $newDispatched + 0.000001 >= $requested ? 'COMPLETO' : 'PARCIAL',
                    ])->save();
                }

                $lockedOrder->refresh();
                $orderDetails = OrderDetail::query()->where('order_id', $lockedOrder->id)->get();
                $lockedOrder->subtotal = (float) $orderDetails->sum('subtotal');
                $lockedOrder->igv = round($lockedOrder->subtotal * 0.18, 2);
                $lockedOrder->total = $lockedOrder->subtotal + $lockedOrder->igv;
                $totalRequested = (float) $orderDetails->sum('cantidad_solicitada');
                $totalDispatched = (float) $orderDetails->sum('cantidad_despachada');
                $previousStatus = $lockedOrder->estado;

                if ($totalDispatched <= 0) {
                    $lockedOrder->estado = 'INCOMPLETO';
                } elseif ($totalDispatched + 0.000001 >= $totalRequested) {
                    $lockedOrder->estado = 'COMPLETO';
                    $lockedOrder->fecha_cierre = now();
                } else {
                    $lockedOrder->estado = 'PARCIAL';
                    if ($previousStatus === 'COMPLETO') {
                        $lockedOrder->fecha_cierre = null;
                    }
                }
                $lockedOrder->save();

                return [
                    'success' => true,
                    'duplicate' => false,
                    'dispatch_id' => $dispatchId,
                    'order_id' => $lockedOrder->id,
                    'dispatched' => $dispatchLines,
                    'message' => 'Despacho SUPERMERCADO formalizado desde los retiros Mobile. La existencia física no se descontó nuevamente; el stock global se actualizó una sola vez.',
                ];
            }

            // EXPORTACIÓN conserva su flujo de reservas y descuento físico/global.
            $requestedQuantities = $data['quantities'] ?? [];

            $reservations = DB::table('order_stock_reservations as r')
                ->join('order_details as od', 'od.id', '=', 'r.order_detail_id')
                ->where('r.order_id', $lockedOrder->id)
                ->where('r.estado', 'ACTIVA')
                ->orderBy('r.id')
                ->select('r.*', 'od.product_id', 'od.precio_unitario', 'od.cantidad_solicitada', 'od.cantidad_preparada', 'od.cantidad_despachada')
                ->lockForUpdate()
                ->get();

            if ($reservations->isEmpty()) {
                throw ValidationException::withMessages([
                    'despacho' => 'El pedido no tiene reservas activas. Primero debes generar la reserva FEFO.',
                ]);
            }

            foreach ($reservations as $reservation) {
                $requested = (float) ($reservation->cantidad_solicitada ?? 0);
                $prepared = (float) ($reservation->cantidad_preparada ?? 0);
                if ($requested > 0 && $prepared + 0.000001 < $requested) {
                    $this->ensureAdmin();

                    $partialValidation = DB::table('order_partial_validations')
                        ->where('order_detail_id', $reservation->order_detail_id)
                        ->where('estado', 'VALIDADA')
                        ->orderByDesc('validated_at')
                        ->orderByDesc('id')
                        ->first();

                    if (!$partialValidation) {
                        throw ValidationException::withMessages([
                            'despacho' => 'El producto parcial requiere validación del administrador antes del despacho.',
                        ]);
                    }

                    $alreadyDispatched = (float) ($reservation->cantidad_despachada ?? 0);
                    $authorizedRemaining = max(0, (float) $partialValidation->cantidad_validada - $alreadyDispatched);
                    $activeReservedForDetail = (float) DB::table('order_stock_reservations')
                        ->where('order_detail_id', $reservation->order_detail_id)
                        ->where('estado', 'ACTIVA')
                        ->sum('cantidad');

                    if ($activeReservedForDetail - $authorizedRemaining > 0.000001) {
                        throw ValidationException::withMessages([
                            'despacho' => 'La reserva del producto parcial supera la cantidad autorizada por el administrador.',
                        ]);
                    }
                }
            }

            // Mantener el mismo orden de bloqueo que reserveOrder(): producto y luego partida.
            $productIdsToLock = $reservations->pluck('product_id')->unique()->sort()->values();
            foreach ($productIdsToLock as $productIdToLock) {
                Product::query()->whereKey($productIdToLock)->lockForUpdate()->firstOrFail();
            }

            $dispatchId = DB::table('order_dispatches')->insertGetId([
                'order_id' => $lockedOrder->id,
                'confirmation_key' => $data['confirmation_key'],
                'confirmed_by' => Auth::id(),
                'confirmed_at' => now(),
                'observation' => $data['observation'] ?? null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $productTotals = [];
            $detailTotals = [];
            $dispatchLines = [];

            foreach ($reservations as $reservation) {
                $origin = strtoupper((string) ($reservation->almacen_origen ?? 'PRINCIPAL'));
                $stockId = $origin === 'EXTERIOR' ? $reservation->almacen_exterior_existencia_id : $reservation->almacen_existencia_id;
                $stockTable = $origin === 'EXTERIOR' ? 'almacen_exterior_existencias' : 'almacen_existencias';
                $stockRow = $stockId ? DB::table($stockTable)->where('id', $stockId)->lockForUpdate()->first() : null;
                if (!$stockRow) {
                    throw ValidationException::withMessages([
                        'despacho' => "No se encontró la existencia {$origin} reservada {$stockId}.",
                    ]);
                }

                $reservedQuantity = (float) $reservation->cantidad;
                $quantity = array_key_exists((string) $reservation->id, $requestedQuantities)
                    ? (float) $requestedQuantities[(string) $reservation->id]
                    : $reservedQuantity;

                if ($quantity <= 0 || $quantity > $reservedQuantity + 0.000001) {
                    throw ValidationException::withMessages([
                        'quantities' => "La cantidad solicitada para la reserva {$reservation->id} supera lo reservado o no es válida.",
                    ]);
                }

                $physicalBefore = (float) $stockRow->cantidad;
                if ($quantity <= 0 || $physicalBefore + 0.000001 < $quantity) {
                    throw ValidationException::withMessages([
                        'despacho' => "La existencia {$stockRow->id} ya no tiene cantidad suficiente para completar el despacho.",
                    ]);
                }

                $physicalAfter = $physicalBefore - $quantity;
                DB::table($stockTable)->where('id', $stockRow->id)->update([
                    'cantidad' => $physicalAfter,
                    'updated_at' => now(),
                ]);
                if ($origin === 'EXTERIOR' && Schema::hasTable('almacen_exterior_movimientos')) {
                    DB::table('almacen_exterior_movimientos')->insert([
                        'existencia_id' => $stockRow->id, 'tipo_item' => $stockRow->tipo_item ?? 'PRODUCTO',
                        'product_id' => $reservation->product_id, 'raw_material_id' => null,
                        'ubicacion_origen_id' => $stockRow->ubicacion_id, 'ubicacion_destino_id' => null,
                        'tipo_movimiento' => 'SALIDA_PEDIDO', 'cantidad' => $quantity,
                        'stock_anterior' => $physicalBefore, 'stock_posterior' => $physicalAfter,
                        'documento' => $lockedOrder->numero_orden,
                        'observaciones' => 'Despacho confirmado DISTAN #' . $dispatchId,
                        'user_id' => Auth::id(), 'created_at' => now(), 'updated_at' => now(),
                        'descripcion' => $stockRow->descripcion ?? null, 'unidad' => $stockRow->unidad ?? null,
                        'lote' => $stockRow->lote ?? null,
                    ]);
                }

                DB::table('order_dispatch_details')->insert([
                    'order_dispatch_id' => $dispatchId,
                    'order_detail_id' => $reservation->order_detail_id,
                    'almacen_existencia_id' => $origin === 'PRINCIPAL' ? $stockRow->id : null,
                    'almacen_exterior_existencia_id' => $origin === 'EXTERIOR' ? $stockRow->id : null,
                    'almacen_origen' => $origin,
                    'product_id' => $reservation->product_id,
                    // La ubicación depende del almacén de origen.
                    'ubicacion_id' => $origin === 'PRINCIPAL'
                        ? $stockRow->ubicacion_id
                        : null,
                    'almacen_exterior_ubicacion_id' => $origin === 'EXTERIOR'
                        ? $stockRow->ubicacion_id
                        : null,
                    'lote' => $stockRow->lote,
                    'fecha_vencimiento' => $stockRow->fecha_vencimiento,
                    'cantidad' => $quantity,
                    'stock_before' => $physicalBefore,
                    'stock_after' => $physicalAfter,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $reservationRemainder = $reservedQuantity - $quantity;
                if ($reservationRemainder <= 0.000001) {
                    DB::table('order_stock_reservations')->where('id', $reservation->id)->update([
                        'estado' => 'CONSUMIDA',
                        'consumed_at' => now(),
                        'updated_at' => now(),
                    ]);
                } else {
                    // Se conserva el saldo como reserva activa y se crea el tramo consumido para auditoría.
                    DB::table('order_stock_reservations')->insert([
                        'order_id' => $reservation->order_id,
                        'order_detail_id' => $reservation->order_detail_id,
                        'almacen_existencia_id' => $reservation->almacen_existencia_id,
                        'cantidad' => $quantity,
                        'estado' => 'CONSUMIDA',
                        'reserved_by' => $reservation->reserved_by,
                        'consumed_at' => now(),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                    DB::table('order_stock_reservations')->where('id', $reservation->id)->update([
                        'cantidad' => $reservationRemainder,
                        'updated_at' => now(),
                    ]);
                }

                $productId = (int) $reservation->product_id;
                $detailId = (int) $reservation->order_detail_id;
                $productTotals[$productId] = ($productTotals[$productId] ?? 0) + $quantity;
                $detailTotals[$detailId] = ($detailTotals[$detailId] ?? 0) + $quantity;
                $dispatchLines[] = [
                    'detail_id' => $detailId,
                    'product_id' => $productId,
                    'quantity' => $quantity,
                    'lot' => $stockRow->lote,
                    'expiration' => $stockRow->fecha_vencimiento,
                    'location_id' => $stockRow->ubicacion_id,
                ];
            }

            // Ajustar el stock global una sola vez por producto y registrar el movimiento general.
            foreach ($productTotals as $productId => $quantity) {
                $product = Product::query()->whereKey($productId)->lockForUpdate()->firstOrFail();
                $globalBefore = (float) ($product->stock ?? 0);
                if ($globalBefore + 0.000001 < $quantity) {
                    throw ValidationException::withMessages([
                        'despacho' => "Stock global insuficiente para el producto {$productId}.",
                    ]);
                }

                $globalAfter = $globalBefore - $quantity;
                $product->stock = $globalAfter;
                $product->save();

                DB::table('inventory_movements')->insert([
                    'product_id' => $productId,
                    'raw_material_id' => null,
                    'client_id' => $lockedOrder->client_id,
                    'user_id' => Auth::id(),
                    'movement_type' => 'SALIDA_PEDIDO',
                    'entry' => 0,
                    'exit' => $quantity,
                    'stock_before' => $globalBefore,
                    'stock_after' => $globalAfter,
                    'document_number' => $lockedOrder->numero_orden,
                    'observation' => 'Despacho DISTAN #' . $dispatchId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $details = OrderDetail::query()
                ->where('order_id', $lockedOrder->id)
                ->lockForUpdate()
                ->get();

            foreach ($details as $detail) {
                $sentNow = (float) ($detailTotals[$detail->id] ?? 0);
                if ($sentNow <= 0) {
                    continue;
                }

                $newDispatched = (float) ($detail->cantidad_despachada ?? 0) + $sentNow;
                $requested = (float) ($detail->cantidad_solicitada ?? 0);
                if ($newDispatched > $requested + 0.000001) {
                    throw ValidationException::withMessages([
                        'despacho' => "El despacho supera la cantidad solicitada del detalle {$detail->id}.",
                    ]);
                }

                $detail->forceFill([
                    'cantidad_despachada' => $newDispatched,
                    'despacho_confirmado' => true,
                    'subtotal' => round($newDispatched * (float) ($detail->precio_unitario ?? 0), 2),
                    'estado_item' => $newDispatched + 0.000001 >= $requested ? 'COMPLETO' : 'PARCIAL',
                    'lote' => $detail->informacion_confirmada_lote ?: $detail->lote,
                    'fecha_produccion' => $detail->informacion_confirmada_produccion ?: $detail->fecha_produccion,
                    'fecha_vencimiento' => $detail->informacion_confirmada_vencimiento ?: $detail->fecha_vencimiento,
                ])->save();
            }

            $lockedOrder->refresh();
            $orderDetails = OrderDetail::query()->where('order_id', $lockedOrder->id)->get();
            $lockedOrder->subtotal = (float) $orderDetails->sum('subtotal');
            $lockedOrder->igv = round($lockedOrder->subtotal * 0.18, 2);
            $lockedOrder->total = $lockedOrder->subtotal + $lockedOrder->igv;

            $totalRequested = (float) $orderDetails->sum('cantidad_solicitada');
            $totalDispatched = (float) $orderDetails->sum('cantidad_despachada');
            $previousStatus = $lockedOrder->estado;

            if ($totalDispatched <= 0) {
                $lockedOrder->estado = 'INCOMPLETO';
            } elseif ($totalDispatched + 0.000001 >= $totalRequested) {
                $lockedOrder->estado = 'COMPLETO';
                $lockedOrder->fecha_cierre = now();
            } else {
                $lockedOrder->estado = 'PARCIAL';
                if ($previousStatus === 'COMPLETO') {
                    $lockedOrder->fecha_cierre = null;
                }
            }
            $lockedOrder->save();

            return [
                'success' => true,
                'duplicate' => false,
                'dispatch_id' => $dispatchId,
                'order_id' => $lockedOrder->id,
                'dispatched' => $dispatchLines,
                'message' => 'Despacho confirmado. Se actualizaron las existencias físicas y el stock global.',
            ];
        }, 3);

        return response()->json($result);
    }

    /**
     * Cierre desde la pantalla general de pedidos.
     * Para LOCAL/ENCOMIENDA primero formaliza los retiros Mobile y descuenta
     * el stock global mediante confirmDispatch(); después ejecuta el cierre
     * comercial existente para conservar sus reglas y redirección.
     */
    public function closeFromOrders(Request $request, Order $order)
    {
        $tipoOrden = strtoupper(trim((string) $order->tipo_orden));

        // LOCAL/ENCOMIENDA conservan exactamente su flujo de retiros Mobile.
        if (in_array($tipoOrden, ['LOCAL', 'ENCOMIENDA'], true)) {
            $pendingPickings = DB::table('order_reservation_pickings as p')
                ->where('p.order_id', $order->id)
                ->whereNotExists(function ($query) {
                    $query->select(DB::raw(1))
                        ->from('order_dispatch_details as odd')
                        ->whereColumn('odd.picking_id', 'p.id');
                })
                ->count();

            $hasDispatch = DB::table('order_dispatches')
                ->where('order_id', $order->id)
                ->exists();

            if ($pendingPickings > 0) {
                $request->merge([
                    'confirmation_key' => 'ORD-' . $order->id . '-' . bin2hex(random_bytes(16)),
                    'observation' => 'Cierre desde la pantalla general de pedidos.',
                ]);

                $this->confirmDispatch($request, $order);
            } elseif (!$hasDispatch) {
                throw ValidationException::withMessages([
                    'order' => 'No se puede cerrar: no hay retiros Mobile pendientes ni un despacho registrado.',
                ]);
            }

            return app(OrderController::class)->cerrar($order->fresh());
        }

        // SUPERMERCADO: formalizar únicamente retiros Mobile pendientes.
        // Las reservas pueden estar ACTIVA o CONSUMIDA; su estado no sustituye
        // al picking ni al despacho formal. El cierre requiere un despacho real.
        if ($tipoOrden === 'SUPERMERCADO') {
            if (strtoupper(trim((string) $order->estado)) === 'COMPLETO') {
                throw ValidationException::withMessages([
                    'order' => 'La orden ya está cerrada. No se repetirá el despacho ni se modificarán sus existencias.',
                ]);
            }

            if (!Schema::hasColumn('order_dispatch_details', 'picking_id')) {
                throw ValidationException::withMessages([
                    'order' => 'Falta order_dispatch_details.picking_id. Actualiza la trazabilidad antes de cerrar SUPERMERCADO.',
                ]);
            }

            $pendingPickings = DB::table('order_reservation_pickings as p')
                ->where('p.order_id', $order->id)
                ->whereNotExists(function ($query) {
                    $query->select(DB::raw(1))
                        ->from('order_dispatch_details as odd')
                        ->whereColumn('odd.picking_id', 'p.id');
                })
                ->count();

            if ($pendingPickings > 0) {
                $request->merge([
                    'confirmation_key' => 'ORD-' . $order->id . '-' . bin2hex(random_bytes(16)),
                    'observation' => 'Formalización de retiros Mobile al cerrar pedido SUPERMERCADO.',
                ]);

                $this->confirmDispatch($request, $order);
            }

            $hasFormalDispatch = DB::table('order_dispatches as d')
                ->where('d.order_id', $order->id)
                ->whereExists(function ($query) {
                    $query->select(DB::raw(1))
                        ->from('order_dispatch_details as odd')
                        ->whereColumn('odd.order_dispatch_id', 'd.id');
                })
                ->exists();

            if (!$hasFormalDispatch) {
                throw ValidationException::withMessages([
                    'order' => 'No se puede cerrar SUPERMERCADO: registra y formaliza primero al menos un retiro real desde Mobile.',
                ]);
            }

            return app(OrderController::class)->cerrar($order->fresh());
        }

        // EXPORTACIÓN y los demás tipos mantienen el comportamiento anterior.
        return app(OrderController::class)->cerrar($order);
    }

    /** Guarda el total preparado indicado por el asistente de escritorio. */
    public function save(Request $request, OrderDetail $detail)
    {
        $data = $request->validate([
            'cantidad_preparada' => ['required', 'numeric', 'gte:0'],
            'observacion' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($detail, $data) {
            $locked = OrderDetail::query()->whereKey($detail->id)->lockForUpdate()->firstOrFail();
            $requested = (float) ($locked->cantidad_solicitada ?? 0);
            $before = (float) ($locked->cantidad_preparada ?? 0);
            $target = (float) $data['cantidad_preparada'];

            if ($target < $before - 0.000001 || $target > $requested + 0.000001) {
                throw ValidationException::withMessages([
                    'cantidad_preparada' => 'La cantidad preparada debe estar entre lo ya registrado y lo solicitado. No se permite reducir el acumulado desde esta pantalla.',
                ]);
            }

            $delta = max(0, $target - $before);
            $now = now();
            $complete = $requested > 0 && $target >= $requested - 0.000001;
            $changes = [
                'cantidad_preparada' => $target,
                'preparado' => $complete,
                'preparado_por' => Auth::id(),
                'fecha_preparacion' => $now,
                'observacion_preparacion' => $data['observacion'] ?? null,
            ];
            if (Schema::hasColumn('order_details', 'inicio_preparacion') && empty($locked->inicio_preparacion) && $delta > 0) {
                $changes['inicio_preparacion'] = $now;
            }
            if (Schema::hasColumn('order_details', 'fin_preparacion')) {
                $changes['fin_preparacion'] = $complete ? $now : null;
            }
            if (abs($target - $before) > 0.000001) {
                DB::table('order_partial_validations')
                    ->where('order_detail_id', $locked->id)
                    ->where('estado', 'VALIDADA')
                    ->update([
                        'estado' => 'REVOCADA',
                        'updated_at' => $now,
                    ]);
            }

            $locked->forceFill($changes)->save();

            if ($delta > 0 && Schema::hasTable('mobile_order_preparation_logs')) {
                DB::table('mobile_order_preparation_logs')->insert([
                    'order_detail_id' => $locked->id,
                    'quantity' => $delta,
                    'user_id' => Auth::id(),
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
            if (Schema::hasTable('mobile_order_preparations')) {
                DB::table('mobile_order_preparations')->updateOrInsert(
                    ['order_detail_id' => $locked->id],
                    ['prepared_quantity' => $target, 'updated_by' => Auth::id(), 'updated_at' => $now, 'created_at' => $now]
                );
            }
        }, 3);

        return response()->json($this->obtenerSiguienteProducto($detail->order));
    }

    /*
    |--------------------------------------------------------------------------
    | Saltar producto
    |--------------------------------------------------------------------------
    */

    public function skip(OrderDetail $detail)
{
    $detail->update([
        'preparado' => true,
        'observacion_preparacion' => 'SALTADO'
    ]);

    return response()->json(
        $this->obtenerSiguienteProducto($detail->order)
    );
}

    /*
    |--------------------------------------------------------------------------
    | Producto no encontrado
    |--------------------------------------------------------------------------
    */

    public function notFound(OrderDetail $detail)
{
    $detail->update([
        'preparado' => true,
        'observacion_preparacion' => 'PRODUCTO NO ENCONTRADO'
    ]);

    return response()->json(
        $this->obtenerSiguienteProducto($detail->order)
    );
}

    /*
    |--------------------------------------------------------------------------
    | Finalizar pedido
    |--------------------------------------------------------------------------
    */

    public function finish(Order $order)
    {
        $order->estado_preparacion = 'ARMADO';

        $order->save();

        return response()->json([
            'success' => true
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Obtener siguiente producto
    |--------------------------------------------------------------------------
    */

    private function isAdmin(): bool
    {
        return strtolower(trim((string) (Auth::user()?->role ?? ''))) === 'admin';
    }

    private function ensureAdmin(): void
    {
        if (!$this->isAdmin()) {
            abort(403, 'Esta acción está reservada para el administrador.');
        }
    }

    private function obtenerSiguienteProducto(Order $order)
    {
        $siguiente = $order->details()
            ->where('preparado', false)
            ->with('product')
            ->orderBy('orden_preparacion')
            ->first();

        if (!$siguiente) {

            $order->estado_preparacion = 'ARMADO';
            $order->save();

            return [
                'finished' => true
            ];
        }

        return [

            'finished' => false,

            'next' => [

                'id' => $siguiente->id,

                'cantidad_solicitada' => $siguiente->cantidad_solicitada,

                'cantidad_preparada' => $siguiente->cantidad_preparada,

                'precio_unitario' => $siguiente->precio_unitario,

                'sku' => $siguiente->product->sku,

                'barcode' => $siguiente->product->barcode,

                'nombre' => $siguiente->product->nombre,

                'advertencias' => $siguiente->product->advertencias,

            ]

        ];
    }
}
