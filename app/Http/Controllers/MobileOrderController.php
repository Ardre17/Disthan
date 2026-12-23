<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderDetail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class MobileOrderController extends Controller
{
    public function home()
    {
        $pendingOrders = Order::whereNotIn(DB::raw("UPPER(COALESCE(estado, ''))"), ['COMPLETO', 'CANCELADO'])->count();
        return view('mobile.home', compact('pendingOrders'));
    }

    public function index(Request $request)
    {
        $query = Order::query()->with('client')->withCount('details');

        if ($request->filled('tipo') && $request->tipo !== 'TODOS') {
            $query->whereRaw('UPPER(TRIM(tipo_orden)) = ?', [strtoupper(trim($request->tipo))]);
        }

        if ($request->filled('estado') && $request->estado !== 'TODOS') {
            $query->whereRaw('UPPER(TRIM(estado)) = ?', [strtoupper(trim($request->estado))]);
        } elseif (!$request->boolean('incluir_completos')) {
            $query->whereNotIn(DB::raw("UPPER(COALESCE(estado, ''))"), ['COMPLETO', 'CANCELADO']);
        }

        if ($request->filled('q')) {
            $term = trim($request->q);
            $query->where(function ($q) use ($term) {
                $q->where('numero_orden', 'like', "%{$term}%")
                    ->orWhere('order_interna', 'like', "%{$term}%")
                    ->orWhereHas('client', fn ($client) => $client->where('razon_social', 'like', "%{$term}%"));
            });
        }

        $orders = $query->orderByDesc('fecha_pedido')->orderByDesc('id')->paginate(20)->withQueryString();
        $counts = Order::query()
            ->selectRaw("UPPER(TRIM(COALESCE(estado, 'SIN ESTADO'))) as estado_normalizado, COUNT(*) as total")
            ->groupBy('estado_normalizado')->pluck('total', 'estado_normalizado');

        return view('mobile.orders.index', compact('orders', 'counts'));
    }

    /**
     * La fuente compartida del avance de armado es order_details.cantidad_preparada.
     * mobile_order_preparations solo se consulta temporalmente para no perder avances
     * registrados antes de esta sincronización.
     */
    public function show(Order $order)
    {
        $order->load(['client', 'details.product', 'bultos.detalles.product', 'pallets.detalles.product']);

        $detailIds = $order->details->pluck('id');
        $prepared = [];
        $preparationMeta = [];
        $preparationLogs = collect();
        $timerSessions = collect();

        foreach ($order->details as $detail) {
            $cantidadPreparada = Schema::hasColumn('order_details', 'cantidad_preparada')
                ? (float) ($detail->cantidad_preparada ?? 0)
                : 0;

            $prepared[$detail->id] = $cantidadPreparada;
            $preparationMeta[$detail->id] = (object) [
                'updated_by' => $detail->preparado_por ?? null,
                'updated_at' => $detail->fecha_preparacion ?? null,
            ];
        }

        // Compatibilidad temporal con avances móviles anteriores.
        if (Schema::hasTable('mobile_order_preparations') && $detailIds->isNotEmpty()) {
            $legacyRows = DB::table('mobile_order_preparations')
                ->whereIn('order_detail_id', $detailIds)
                ->get()
                ->keyBy('order_detail_id');

            foreach ($legacyRows as $detailId => $legacy) {
                $prepared[$detailId] = max(
                    (float) ($prepared[$detailId] ?? 0),
                    (float) ($legacy->prepared_quantity ?? 0)
                );

                if (empty($preparationMeta[$detailId]->updated_by) && !empty($legacy->updated_by)) {
                    $preparationMeta[$detailId] = (object) [
                        'updated_by' => $legacy->updated_by,
                        'updated_at' => $legacy->updated_at ?? null,
                    ];
                }
            }
        }

        if (Schema::hasTable('mobile_order_preparation_logs') && $detailIds->isNotEmpty()) {
            $preparationLogs = DB::table('mobile_order_preparation_logs as logs')
                ->leftJoin('users', 'users.id', '=', 'logs.user_id')
                ->whereIn('logs.order_detail_id', $detailIds)
                ->orderByDesc('logs.created_at')
                ->select('logs.*', 'users.name as user_name')
                ->get()
                ->groupBy('order_detail_id');
        }

        if (Schema::hasTable('preparation_sessions') && $detailIds->isNotEmpty()) {
            $timerSessions = DB::table('preparation_sessions as s')
                ->leftJoin('users', 'users.id', '=', 's.user_id')
                ->leftJoin('preparation_session_pauses as p', function ($join) {
                    $join->on('p.preparation_session_id', '=', 's.id')
                        ->whereNull('p.ended_at');
                })
                ->whereIn('s.order_detail_id', $detailIds)
                ->orderByDesc('s.started_at')
                ->select(
                    's.*',
                    'users.name as user_name',
                    'p.id as active_pause_id',
                    'p.reason as active_pause_reason',
                    'p.started_at as active_pause_started_at'
                )
                ->get()
                ->groupBy('order_detail_id')
                ->map(function ($rows) {
                    return $rows->map(function ($row) {
                        $row->effective_seconds = $this->sessionEffectiveSeconds(
                            (int) $row->id,
                            $row->started_at,
                            $row->finished_at
                        );
                        $row->paused_seconds = $this->sessionPausedSeconds((int) $row->id);
                        return $row;
                    });
                });
        }

        // Existencias físicas de ambos almacenes. La clave incluye origen para evitar colisiones de ID.
        $physicalStockLocations = collect();
        $productIds = $order->details->pluck('product_id')->filter()->unique()->values();
        if ($productIds->isNotEmpty()) {
            $principal = DB::table('almacen_existencias as ae')
                ->leftJoin('almacen_ubicaciones as au', 'au.id', '=', 'ae.ubicacion_id')
                ->leftJoin('products as pr', 'pr.id', '=', 'ae.product_id')
                ->whereIn('ae.product_id', $productIds)->where('ae.cantidad', '>', 0)
                ->select('ae.id as existencia_id', 'ae.product_id', 'ae.lote', 'ae.fecha_vencimiento',
                    'ae.cantidad as cantidad_existencia', 'ae.ubicacion_id', 'au.nivel', 'au.tipo as tipo_ubicacion',
                    'au.fila', 'au.espacio', 'au.slot', 'pr.sku', 'pr.nombre as producto_nombre')
                ->get()->map(function ($r) { $r->almacen_origen = 'PRINCIPAL'; return $r; });
            $physicalStockLocations = $physicalStockLocations->concat($principal);

            if (Schema::hasTable('almacen_exterior_existencias')) {
                $exterior = DB::table('almacen_exterior_existencias as ae')
                    ->leftJoin('almacen_exterior_ubicaciones as au', 'au.id', '=', 'ae.ubicacion_id')
                    ->leftJoin('products as pr', 'pr.id', '=', 'ae.product_id')
                    ->where('ae.tipo_item', 'PRODUCTO')->whereIn('ae.product_id', $productIds)
                    ->where('ae.cantidad', '>', 0)
                    ->select('ae.id as existencia_id', 'ae.product_id', 'ae.lote', 'ae.fecha_vencimiento',
                        'ae.cantidad as cantidad_existencia', 'ae.ubicacion_id', 'au.nivel', 'au.tipo as tipo_ubicacion',
                        'au.fila', 'au.espacio', 'au.slot', 'pr.sku', 'pr.nombre as producto_nombre')
                    ->get()->map(function ($r) { $r->almacen_origen = 'EXTERIOR'; return $r; });
                $physicalStockLocations = $physicalStockLocations->concat($exterior);
            }

            $reservedRows = DB::table('order_stock_reservations')->where('estado', 'ACTIVA')->get();
            $reservedMap = $reservedRows->groupBy(function ($r) {
                $origin = strtoupper($r->almacen_origen ?? 'PRINCIPAL');
                $id = $origin === 'EXTERIOR' ? $r->almacen_exterior_existencia_id : $r->almacen_existencia_id;
                return $origin . ':' . $id;
            })->map(fn ($rows) => (float) $rows->sum('cantidad'));

            $physicalStockLocations = $physicalStockLocations->map(function ($r) use ($reservedMap) {
                $key = $r->almacen_origen . ':' . $r->existencia_id;
                $reserved = (float) ($reservedMap[$key] ?? 0);
                $r->cantidad_reservada = $reserved;
                $r->cantidad_disponible = max(0, (float) $r->cantidad_existencia - $reserved);
                return $r;
            })->groupBy('product_id');
        }

        // Asignaciones de reserva de ambos almacenes, con origen explícito.
        $pickingAssignments = collect();
        if (Schema::hasTable('order_stock_reservations')) {
            $rows = DB::table('order_stock_reservations as r')
                ->leftJoin('almacen_existencias as ap', function ($join) {
                    $join->on('ap.id', '=', 'r.almacen_existencia_id')->whereRaw("COALESCE(r.almacen_origen, 'PRINCIPAL') = 'PRINCIPAL'");
                })
                ->leftJoin('almacen_ubicaciones as up', 'up.id', '=', 'ap.ubicacion_id')
                ->leftJoin('almacen_exterior_existencias as ae', function ($join) {
                    $join->on('ae.id', '=', 'r.almacen_exterior_existencia_id')->where('r.almacen_origen', '=', 'EXTERIOR');
                })
                ->leftJoin('almacen_exterior_ubicaciones as ue', 'ue.id', '=', 'ae.ubicacion_id')
                ->where('r.order_id', $order->id)->whereIn('r.estado', ['ACTIVA', 'CONSUMIDA'])
                ->orderBy('r.id')
                ->select('r.id as reservation_id', 'r.order_detail_id', 'r.cantidad as cantidad_asignada',
                    'r.cantidad_retirada', 'r.estado as estado_reserva', 'r.almacen_origen',
                    DB::raw("CASE WHEN r.almacen_origen = 'EXTERIOR' THEN ae.id ELSE ap.id END as existencia_id"),
                    DB::raw("CASE WHEN r.almacen_origen = 'EXTERIOR' THEN ae.lote ELSE ap.lote END as lote"),
                    DB::raw("CASE WHEN r.almacen_origen = 'EXTERIOR' THEN ae.fecha_vencimiento ELSE ap.fecha_vencimiento END as fecha_vencimiento"),
                    DB::raw("CASE WHEN r.almacen_origen = 'EXTERIOR' THEN ae.cantidad ELSE ap.cantidad END as cantidad_existencia"),
                    DB::raw("CASE WHEN r.almacen_origen = 'EXTERIOR' THEN ue.nivel ELSE up.nivel END as nivel"),
                    DB::raw("CASE WHEN r.almacen_origen = 'EXTERIOR' THEN ue.tipo ELSE up.tipo END as tipo_ubicacion"),
                    DB::raw("CASE WHEN r.almacen_origen = 'EXTERIOR' THEN ue.fila ELSE up.fila END as fila"),
                    DB::raw("CASE WHEN r.almacen_origen = 'EXTERIOR' THEN ue.espacio ELSE up.espacio END as espacio"),
                    DB::raw("CASE WHEN r.almacen_origen = 'EXTERIOR' THEN ue.slot ELSE up.slot END as slot"))
                ->get();
            $productNames = $order->details->keyBy('id');
            $pickingAssignments = $rows->map(function ($r) use ($productNames) {
                $detail = $productNames->get($r->order_detail_id);
                $r->sku = $detail?->product?->sku;
                $r->producto_nombre = $detail?->product?->nombre;
                return $r;
            })->groupBy('order_detail_id');
        }

        $userIds = collect($preparationMeta)
            ->pluck('updated_by')
            ->filter(fn ($id) => is_numeric($id))
            ->unique()
            ->values();

        if ($preparationLogs->isNotEmpty()) {
            $userIds = $userIds->merge(
                $preparationLogs->flatten(1)->pluck('user_id')->filter()->unique()
            )->unique()->values();
        }

        if ($timerSessions->isNotEmpty()) {
            $userIds = $userIds->merge(
                $timerSessions->flatten(1)->pluck('user_id')->filter()->unique()
            )->unique()->values();
        }

        $userNames = $userIds->isNotEmpty() && Schema::hasTable('users')
            ? DB::table('users')->whereIn('id', $userIds)->pluck('name', 'id')->all()
            : [];

        return view('mobile.orders.show', compact(
            'order', 'prepared', 'preparationMeta', 'preparationLogs', 'userNames', 'timerSessions', 'pickingAssignments', 'physicalStockLocations'
        ));
    }

    /**
     * Registra retiros reales por reserva/lote.
     * Mobile descuenta la existencia física; el stock global se descuenta al
     * formalizar el despacho. En SUPERMERCADO la reserva queda ACTIVA hasta
     * esa confirmación administrativa.
     */
    public function savePreparation(Request $request, Order $order, OrderDetail $detail)
    {
        abort_unless((int) $detail->order_id === (int) $order->id, 404);

        $tipoOrden = strtoupper(trim((string) ($order->tipo_orden ?? '')));
        abort_unless(in_array($tipoOrden, ['LOCAL', 'ENCOMIENDA', 'SUPERMERCADO'], true), 422,
            'El retiro por reservas móviles solo está habilitado para pedidos LOCAL, ENCOMIENDA y SUPERMERCADO.');

        if (!Schema::hasColumn('order_details', 'cantidad_preparada')
            || !Schema::hasTable('order_stock_reservations')
            || !Schema::hasTable('order_reservation_pickings')
            || (!Schema::hasTable('almacen_existencias') && !Schema::hasTable('almacen_exterior_existencias'))) {
            return back()->withErrors([
                'preparacion' => 'Falta una tabla o columna requerida para registrar retiros por lote. Verifica la estructura de la base de datos.',
            ]);
        }

        $data = $request->validate([
            'retiros' => ['required', 'array', 'min:1'],
            'retiros.*' => ['nullable', 'numeric', 'gte:0'],
            'idempotency_key' => ['required', 'string', 'max:100'],
        ]);

        $retirosSolicitados = collect($data['retiros'])
            ->mapWithKeys(fn ($cantidad, $id) => [(int) $id => (float) ($cantidad ?? 0)])
            ->filter(fn ($cantidad) => $cantidad > 0.000001);

        if ($retirosSolicitados->isEmpty()) {
            throw ValidationException::withMessages([
                'retiros' => 'Ingresa al menos una cantidad retirada mayor que cero.',
            ]);
        }

        $resultado = DB::transaction(function () use ($detail, $order, $data, $retirosSolicitados) {
            $lockedOrder = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            $lockedDetail = OrderDetail::query()->whereKey($detail->id)->lockForUpdate()->firstOrFail();

            if (strtoupper(trim((string) $lockedOrder->estado)) === 'COMPLETO') {
                throw ValidationException::withMessages([
                    'retiros' => 'La orden ya está cerrada. No se pueden registrar nuevos retiros Mobile.',
                ]);
            }

            $tipoOrdenLocked = strtoupper(trim((string) ($lockedOrder->tipo_orden ?? '')));

            // Idempotencia: cada reserva usa una clave derivada de la clave del formulario.
            $expectedKeys = $retirosSolicitados->keys()
                ->map(fn ($reservationId) => $data['idempotency_key'] . '-' . $reservationId);
            $existing = DB::table('order_reservation_pickings')
                ->whereIn('idempotency_key', $expectedKeys)
                ->get();
            if ($existing->isNotEmpty()) {
                $sameOperation = $existing->every(fn ($row) =>
                    (int) $row->order_id === (int) $lockedOrder->id
                    && (int) $row->order_detail_id === (int) $lockedDetail->id
                );
                if (!$sameOperation || $existing->count() !== $expectedKeys->count()) {
                    throw ValidationException::withMessages([
                        'idempotency_key' => 'La clave de operación ya fue utilizada o quedó asociada a otra solicitud.',
                    ]);
                }
                return ['duplicate' => true, 'quantity' => 0.0];
            }

            $requested = (float) ($lockedDetail->cantidad_solicitada ?? 0);
            $preparedBefore = (float) ($lockedDetail->cantidad_preparada ?? 0);
            $totalToPick = (float) $retirosSolicitados->sum();
            if ($preparedBefore + $totalToPick > $requested + 0.000001) {
                throw ValidationException::withMessages([
                    'retiros' => 'La cantidad retirada acumulada no puede superar lo solicitado.',
                ]);
            }

            // Bloquear reservas en orden estable y comprobar que pertenecen a esta línea.
            $reservationIds = $retirosSolicitados->keys()->sort()->values();
            $reservations = DB::table('order_stock_reservations')
                ->whereIn('id', $reservationIds)
                ->where('order_id', $lockedOrder->id)
                ->where('order_detail_id', $lockedDetail->id)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($reservations->count() !== $reservationIds->count()) {
                throw ValidationException::withMessages([
                    'retiros' => 'Una o más asignaciones ya no pertenecen a este producto o pedido.',
                ]);
            }

            // Capturar sesión activa del operario, si existe.
            $ahora = now('UTC');
            $sessionId = null;
            if (Schema::hasTable('preparation_sessions')) {
                $activeSession = DB::table('preparation_sessions')
                    ->where('order_detail_id', $lockedDetail->id)
                    ->where('user_id', auth()->id())
                    ->whereNull('finished_at')
                    ->whereNull('paused_at')
                    ->lockForUpdate()
                    ->first();
                $sessionId = $activeSession->id ?? null;
            }

            // El retiro móvil descuenta solo la existencia física del almacén de origen.
            // products.stock se descuenta posteriormente al confirmar el despacho.
            $dispatchLines = [];

            foreach ($retirosSolicitados as $reservationId => $quantity) {
                $reservation = $reservations->get($reservationId);
                if (!$reservation || strtoupper((string) $reservation->estado) !== 'ACTIVA') {
                    throw ValidationException::withMessages([
                        'retiros' => "La asignación {$reservationId} ya no está activa. Actualiza el pedido.",
                    ]);
                }

                $assigned = (float) $reservation->cantidad;
                $alreadyPicked = (float) ($reservation->cantidad_retirada ?? 0);
                $remaining = max(0, $assigned - $alreadyPicked);
                if ($quantity > $remaining + 0.000001) {
                    throw ValidationException::withMessages([
                        'retiros' => "La cantidad retirada de la asignación {$reservationId} supera el saldo asignado ({$remaining}).",
                    ]);
                }

                $origin = strtoupper((string) ($reservation->almacen_origen ?? 'PRINCIPAL'));
                $stockTable = $origin === 'EXTERIOR' ? 'almacen_exterior_existencias' : 'almacen_existencias';
                $stockId = $origin === 'EXTERIOR'
                    ? ($reservation->almacen_exterior_existencia_id ?? null)
                    : ($reservation->almacen_existencia_id ?? null);
                if (!$stockId || !Schema::hasTable($stockTable)) {
                    throw ValidationException::withMessages([
                        'retiros' => "No se encontró la existencia {$origin} de la asignación {$reservationId}.",
                    ]);
                }
                $stockRow = DB::table($stockTable)->where('id', $stockId)->lockForUpdate()->first();
                if (!$stockRow || (float) $stockRow->cantidad + 0.000001 < $quantity) {
                    throw ValidationException::withMessages([
                        'retiros' => "La existencia de la asignación {$reservationId} ya no tiene saldo físico suficiente.",
                    ]);
                }

                $physicalBefore = (float) $stockRow->cantidad;
                $physicalAfter = $physicalBefore - $quantity;
                DB::table($stockTable)->where('id', $stockRow->id)->update([
                    'cantidad' => $physicalAfter,
                    'updated_at' => $ahora,
                ]);

                if ($origin === 'EXTERIOR' && Schema::hasTable('almacen_exterior_movimientos')) {
                    DB::table('almacen_exterior_movimientos')->insert([
                        'existencia_id' => $stockRow->id,
                        'tipo_item' => $stockRow->tipo_item ?? 'PRODUCTO',
                        'product_id' => $lockedDetail->product_id,
                        'raw_material_id' => null,
                        'ubicacion_origen_id' => $stockRow->ubicacion_id,
                        'ubicacion_destino_id' => null,
                        'tipo_movimiento' => 'RETIRO_PREPARACION_PEDIDO',
                        'cantidad' => $quantity,
                        'stock_anterior' => $physicalBefore,
                        'stock_posterior' => $physicalAfter,
                        'documento' => $lockedOrder->numero_orden,
                        'observaciones' => 'Retiro Mobile. Detalle #' . $lockedDetail->id,
                        'user_id' => auth()->id(),
                        'created_at' => $ahora,
                        'updated_at' => $ahora,
                        'descripcion' => $stockRow->descripcion ?? null,
                        'unidad' => $stockRow->unidad ?? null,
                        'lote' => $stockRow->lote ?? null,
                    ]);
                }

                $newPicked = $alreadyPicked + $quantity;
                $fullyPicked = $newPicked + 0.000001 >= $assigned;

                // SUPERMERCADO conserva la reserva ACTIVA hasta la confirmación
                // administrativa del despacho. El retiro Mobile ya descontó la
                // existencia física, pero todavía no debe consumir la reserva ni
                // descontar el stock global. LOCAL/ENCOMIENDA mantienen su flujo.
                $reservationState = $tipoOrdenLocked === 'SUPERMERCADO'
                    ? 'ACTIVA'
                    : ($fullyPicked ? 'CONSUMIDA' : 'ACTIVA');

                DB::table('order_stock_reservations')->where('id', $reservationId)->update([
                    'cantidad_retirada' => $newPicked,
                    'estado' => $reservationState,
                    'consumed_at' => ($tipoOrdenLocked !== 'SUPERMERCADO' && $fullyPicked) ? $ahora : null,
                    'updated_at' => $ahora,
                ]);

                DB::table('order_reservation_pickings')->insert([
                    'reservation_id' => $reservationId,
                    'order_id' => $lockedOrder->id,
                    'order_detail_id' => $lockedDetail->id,
                    'almacen_existencia_id' => $origin === 'PRINCIPAL' ? $stockRow->id : null,
                    'almacen_exterior_existencia_id' => $origin === 'EXTERIOR' ? $stockRow->id : null,
                    'almacen_origen' => $origin,
                    'product_id' => $lockedDetail->product_id,
                    'ubicacion_id' => $stockRow->ubicacion_id,
                    'lote' => $stockRow->lote,
                    'fecha_vencimiento' => $stockRow->fecha_vencimiento,
                    'cantidad' => $quantity,
                    'user_id' => auth()->id(),
                    'preparation_session_id' => $sessionId,
                    'idempotency_key' => $data['idempotency_key'] . '-' . $reservationId,
                    'created_at' => $ahora,
                    'updated_at' => $ahora,
                ]);

                $dispatchLines[] = [
                    'reservation_id' => $reservationId,
                    'stock_id' => $stockRow->id,
                    'quantity' => $quantity,
                    'stock_before' => $physicalBefore,
                    'stock_after' => $physicalAfter,
                ];
            }

            $preparedAfter = $preparedBefore + $totalToPick;
            $complete = $requested > 0 && $preparedAfter + 0.000001 >= $requested;
            $update = ['cantidad_preparada' => $preparedAfter];
            if (Schema::hasColumn('order_details', 'preparado')) {
                $update['preparado'] = $complete;
            }
            if (Schema::hasColumn('order_details', 'preparado_por')) {
                $update['preparado_por'] = auth()->id();
            }
            if (Schema::hasColumn('order_details', 'fecha_preparacion')) {
                $update['fecha_preparacion'] = $ahora;
            }
            if (Schema::hasColumn('order_details', 'inicio_preparacion') && empty($lockedDetail->inicio_preparacion)) {
                $update['inicio_preparacion'] = $ahora;
            }
            if (Schema::hasColumn('order_details', 'fin_preparacion')) {
                $update['fin_preparacion'] = $complete ? $ahora : null;
            }
            $lockedDetail->forceFill($update)->save();

            if (Schema::hasTable('mobile_order_preparation_logs')) {
                $log = [
                    'order_detail_id' => $lockedDetail->id,
                    'quantity' => $totalToPick,
                    'user_id' => auth()->id(),
                    'created_at' => $ahora,
                    'updated_at' => $ahora,
                ];
                if (Schema::hasColumn('mobile_order_preparation_logs', 'preparation_session_id')) {
                    $log['preparation_session_id'] = $sessionId;
                }
                DB::table('mobile_order_preparation_logs')->insert($log);
            }

            if (Schema::hasTable('mobile_order_preparations')) {
                DB::table('mobile_order_preparations')->updateOrInsert(
                    ['order_detail_id' => $lockedDetail->id],
                    [
                        'prepared_quantity' => $preparedAfter,
                        'updated_by' => auth()->id(),
                        'updated_at' => $ahora,
                        'created_at' => $ahora,
                    ]
                );
            }

            if ($complete && Schema::hasTable('preparation_sessions')) {
                $activeSessions = DB::table('preparation_sessions')
                    ->where('order_detail_id', $lockedDetail->id)
                    ->whereNull('finished_at')
                    ->lockForUpdate()
                    ->get();
                foreach ($activeSessions as $session) {
                    DB::table('preparation_session_pauses')
                        ->where('preparation_session_id', $session->id)
                        ->whereNull('ended_at')
                        ->update(['ended_at' => $ahora, 'updated_at' => $ahora]);
                    DB::table('preparation_sessions')->where('id', $session->id)->update([
                        'paused_at' => null,
                        'finished_at' => $ahora,
                        'updated_at' => $ahora,
                    ]);
                }
            }

            return ['duplicate' => false, 'quantity' => $totalToPick];
        }, 3);

        if ($resultado['duplicate']) {
            return redirect()->route('mobile.orders.show', $order)
                ->with('success', 'Este retiro ya había sido guardado. No se volvió a descontar inventario.');
        }

        return redirect()->route('mobile.orders.show', $order)
            ->with('success', 'Retiro de ' . $resultado['quantity'] . ' unidades registrado en el almacén de origen. El stock global se actualizará al confirmar el despacho.');
    }

    private const PAUSE_REASONS = [
        'Apoyo al descargar',
        'Me fui a los servicios',
        'Fui a tomar agua',
        'Hora del desayuno',
        'Hora del almuerzo',
        'Solicitaron mi apoyo en otra área',
    ];

    public function startTimer(Order $order, OrderDetail $detail)
    {
        $this->assertDetailBelongsToOrder($order, $detail);

        DB::transaction(function () use ($detail) {
            OrderDetail::query()->whereKey($detail->id)->lockForUpdate()->firstOrFail();

            $alreadyRunning = DB::table('preparation_sessions')
                ->where('order_detail_id', $detail->id)
                ->where('user_id', auth()->id())
                ->whereNull('finished_at')
                ->exists();

            if ($alreadyRunning) {
                throw ValidationException::withMessages([
                    'timer' => 'Ya tienes una sesión activa para este producto.',
                ]);
            }

            $now = now('UTC');
            DB::table('preparation_sessions')->insert([
                'order_detail_id' => $detail->id,
                'user_id' => auth()->id(),
                'started_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        });

        return back()->with('success', 'Cronómetro iniciado para este producto.');
    }

    public function pauseTimer(Request $request, Order $order, OrderDetail $detail)
    {
        $this->assertDetailBelongsToOrder($order, $detail);
        $data = $request->validate([
            'reason' => ['required', 'string', 'in:' . implode(',', self::PAUSE_REASONS)],
        ]);

        DB::transaction(function () use ($detail, $data) {
            $session = DB::table('preparation_sessions')
                ->where('order_detail_id', $detail->id)
                ->where('user_id', auth()->id())
                ->whereNull('finished_at')
                ->lockForUpdate()
                ->first();

            abort_unless($session, 404, 'No tienes una sesión activa para este producto.');
            if ($session->paused_at) {
                throw ValidationException::withMessages([
                    'timer' => 'Tu cronómetro ya está pausado.',
                ]);
            }

            $now = now('UTC');
            DB::table('preparation_session_pauses')->insert([
                'preparation_session_id' => $session->id,
                'reason' => $data['reason'],
                'started_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('preparation_sessions')->where('id', $session->id)->update([
                'paused_at' => $now,
                'updated_at' => $now,
            ]);
        });

        return back()->with('success', 'Cronómetro pausado.');
    }

    public function resumeTimer(Order $order, OrderDetail $detail)
    {
        $this->assertDetailBelongsToOrder($order, $detail);

        DB::transaction(function () use ($detail) {
            $session = DB::table('preparation_sessions')
                ->where('order_detail_id', $detail->id)
                ->where('user_id', auth()->id())
                ->whereNull('finished_at')
                ->lockForUpdate()
                ->first();

            abort_unless($session, 404, 'No tienes una sesión activa para este producto.');
            abort_unless($session->paused_at, 422, 'Tu cronómetro no está pausado.');

            $now = now('UTC');
            DB::table('preparation_session_pauses')
                ->where('preparation_session_id', $session->id)
                ->whereNull('ended_at')
                ->update(['ended_at' => $now, 'updated_at' => $now]);

            DB::table('preparation_sessions')->where('id', $session->id)->update([
                'paused_at' => null,
                'updated_at' => $now,
            ]);
        });

        return back()->with('success', 'Cronómetro reanudado.');
    }

    public function finishTimer(Order $order, OrderDetail $detail)
    {
        $this->assertDetailBelongsToOrder($order, $detail);

        DB::transaction(function () use ($detail) {
            $session = DB::table('preparation_sessions')
                ->where('order_detail_id', $detail->id)
                ->where('user_id', auth()->id())
                ->whereNull('finished_at')
                ->lockForUpdate()
                ->first();

            abort_unless($session, 404, 'No tienes una sesión activa para este producto.');

            $now = now('UTC');
            DB::table('preparation_session_pauses')
                ->where('preparation_session_id', $session->id)
                ->whereNull('ended_at')
                ->update(['ended_at' => $now, 'updated_at' => $now]);

            DB::table('preparation_sessions')->where('id', $session->id)->update([
                'paused_at' => null,
                'finished_at' => $now,
                'updated_at' => $now,
            ]);
        });

        return back()->with('success', 'Tu sesión de trabajo quedó finalizada.');
    }

    private function assertDetailBelongsToOrder(Order $order, OrderDetail $detail): void
    {
        abort_unless((int) $detail->order_id === (int) $order->id, 404);
        abort_unless(
            Schema::hasTable('preparation_sessions')
                && Schema::hasTable('preparation_session_pauses'),
            500,
            'Ejecuta primero el SQL de cronómetros.'
        );
    }

    private function sessionEffectiveSeconds(int $sessionId, $startedAt, $finishedAt): int
    {
        $end = $finishedAt
            ? \Illuminate\Support\Carbon::parse($finishedAt, 'UTC')
            : now('UTC');
        $start = \Illuminate\Support\Carbon::parse($startedAt, 'UTC');
        $total = max(0, $start->diffInSeconds($end));

        $paused = DB::table('preparation_session_pauses')
            ->where('preparation_session_id', $sessionId)
            ->get()
            ->sum(function ($pause) use ($end) {
                $from = \Illuminate\Support\Carbon::parse($pause->started_at, 'UTC');
                $to = $pause->ended_at
                    ? \Illuminate\Support\Carbon::parse($pause->ended_at, 'UTC')
                    : $end;
                return max(0, $from->diffInSeconds($to));
            });

        return max(0, (int) $total - (int) $paused);
    }

    private function sessionPausedSeconds(int $sessionId): int
    {
        return (int) DB::table('preparation_session_pauses')
            ->where('preparation_session_id', $sessionId)
            ->get()
            ->sum(function ($pause) {
                $from = \Illuminate\Support\Carbon::parse($pause->started_at, 'UTC');
                $to = $pause->ended_at
                    ? \Illuminate\Support\Carbon::parse($pause->ended_at, 'UTC')
                    : now('UTC');
                return max(0, $from->diffInSeconds($to));
            });
    }

}
