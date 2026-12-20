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

        // Existencias físicas ubicadas por producto. Esto es independiente
        // de las reservas FEFO del pedido: mostrar una ubicación no autoriza
        // por sí solo el retiro ni modifica el inventario.
        $physicalStockLocations = collect();
        if ($detailIds->isNotEmpty()
            && Schema::hasTable('almacen_existencias')
            && Schema::hasTable('almacen_ubicaciones')) {
            $reservedByStock = Schema::hasTable('order_stock_reservations')
                ? DB::table('order_stock_reservations')
                    ->select('almacen_existencia_id')
                    ->selectRaw('SUM(cantidad) as cantidad_reservada')
                    ->where('estado', 'ACTIVA')
                    ->groupBy('almacen_existencia_id')
                : DB::table('almacen_existencias')
                    ->selectRaw('NULL as almacen_existencia_id, 0 as cantidad_reservada')
                    ->whereRaw('1 = 0');

            $physicalStockLocations = DB::table('almacen_existencias as ae')
                ->join('almacen_ubicaciones as au', 'au.id', '=', 'ae.ubicacion_id')
                ->leftJoin('products as pr', 'pr.id', '=', 'ae.product_id')
                ->leftJoinSub($reservedByStock, 'rs', function ($join) {
                    $join->on('rs.almacen_existencia_id', '=', 'ae.id');
                })
                ->whereIn('ae.product_id', $order->details->pluck('product_id')->filter()->unique())
                ->where('ae.cantidad', '>', 0)
                ->orderByRaw('CASE WHEN ae.fecha_vencimiento IS NULL THEN 1 ELSE 0 END')
                ->orderBy('ae.fecha_vencimiento')
                ->orderBy('au.nivel')
                ->orderBy('au.fila')
                ->orderBy('au.espacio')
                ->select(
                    'ae.id as existencia_id',
                    'ae.product_id',
                    'ae.lote',
                    'ae.fecha_vencimiento',
                    'ae.cantidad as cantidad_existencia',
                    DB::raw('COALESCE(rs.cantidad_reservada, 0) as cantidad_reservada'),
                    DB::raw('GREATEST(ae.cantidad - COALESCE(rs.cantidad_reservada, 0), 0) as cantidad_disponible'),
                    'au.nivel',
                    'au.tipo as tipo_ubicacion',
                    'au.fila',
                    'au.espacio',
                    'au.slot',
                    'pr.sku',
                    'pr.nombre as producto_nombre'
                )
                ->get()
                ->groupBy('product_id');
        }

        // Partidas FEFO reservadas para este pedido. Solo lectura: esta consulta
        // no crea reservas ni descuenta existencias.
        $pickingAssignments = collect();
        if (Schema::hasTable('order_stock_reservations')
            && Schema::hasTable('almacen_existencias')
            && Schema::hasTable('almacen_ubicaciones')) {
            $pickingAssignments = DB::table('order_stock_reservations as r')
                ->join('almacen_existencias as ae', 'ae.id', '=', 'r.almacen_existencia_id')
                ->join('almacen_ubicaciones as au', 'au.id', '=', 'ae.ubicacion_id')
                ->leftJoin('products as pr', 'pr.id', '=', 'ae.product_id')
                ->where('r.order_id', $order->id)
                ->whereIn('r.estado', ['ACTIVA', 'CONSUMIDA'])
                ->orderByRaw('CASE WHEN ae.fecha_vencimiento IS NULL THEN 1 ELSE 0 END')
                ->orderBy('ae.fecha_vencimiento')
                ->orderBy('au.nivel')
                ->orderBy('au.fila')
                ->orderBy('au.espacio')
                ->orderBy('r.id')
                ->select(
                    'r.id as reservation_id',
                    'r.order_detail_id',
                    'r.cantidad as cantidad_asignada',
                    'r.estado as estado_reserva',
                    'ae.id as existencia_id',
                    'ae.lote',
                    'ae.fecha_vencimiento',
                    'ae.cantidad as cantidad_existencia',
                    'au.nivel',
                    'au.tipo as tipo_ubicacion',
                    'au.fila',
                    'au.espacio',
                    'au.slot',
                    'pr.sku',
                    'pr.nombre as producto_nombre'
                )
                ->get()
                ->groupBy('order_detail_id');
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
     * Registra el armado en order_details.cantidad_preparada, que es el campo
     * compartido con la preparación de escritorio. No modifica despacho ni stock.
     */
    public function savePreparation(Request $request, Order $order, OrderDetail $detail)
    {
        abort_unless((int) $detail->order_id === (int) $order->id, 404);

        if (!Schema::hasColumn('order_details', 'cantidad_preparada')) {
            return back()->withErrors([
                'preparacion' => 'La columna order_details.cantidad_preparada no existe. Verifica la estructura de la tabla antes de continuar.',
            ]);
        }

        $data = $request->validate([
            'cantidad_armada' => ['required', 'numeric', 'gt:0'],
        ]);

        DB::transaction(function () use ($detail, $data) {
            /** @var OrderDetail $lockedDetail */
            $lockedDetail = OrderDetail::query()
                ->whereKey($detail->id)
                ->lockForUpdate()
                ->firstOrFail();

            $solicitado = (float) ($lockedDetail->cantidad_solicitada ?? 0);
            $actual = (float) ($lockedDetail->cantidad_preparada ?? 0);
            $cantidadNueva = (float) $data['cantidad_armada'];
            $nuevo = $actual + $cantidadNueva;

            if ($nuevo > $solicitado + 0.000001) {
                throw ValidationException::withMessages([
                    'cantidad_armada' => 'La cantidad armada acumulada no puede superar lo solicitado (' . $solicitado . '). Ya registrado: ' . $actual . '.',
                ]);
            }

            // Solo se asocia la cantidad a una sesión del mismo operario y producto
            // cuando su cronómetro está corriendo. Nunca se atribuye a otros operarios.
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

                if ($activeSession) {
                    $sessionId = $activeSession->id;
                }
            }

            $completo = $solicitado > 0 && $nuevo >= $solicitado;
            $update = ['cantidad_preparada' => $nuevo];

            if (Schema::hasColumn('order_details', 'preparado')) {
                $tipoPreparado = Schema::getColumnType('order_details', 'preparado');
                if (in_array($tipoPreparado, ['boolean', 'integer', 'bigint', 'smallint'], true)) {
                    $update['preparado'] = $completo;
                }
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
                $update['fin_preparacion'] = $completo ? $ahora : null;
            }

            // No modifica cantidad_despachada ni stock.
            $lockedDetail->forceFill($update)->save();

            if (Schema::hasTable('mobile_order_preparation_logs')) {
                $log = [
                    'order_detail_id' => $lockedDetail->id,
                    'quantity' => $cantidadNueva,
                    'user_id' => auth()->id(),
                    'created_at' => $ahora,
                    'updated_at' => $ahora,
                ];

                if (Schema::hasColumn('mobile_order_preparation_logs', 'preparation_session_id')) {
                    $log['preparation_session_id'] = $sessionId;
                }

                DB::table('mobile_order_preparation_logs')->insert($log);
            }

            // Mantener el acumulado legado como espejo de compatibilidad.
            if (Schema::hasTable('mobile_order_preparations')) {
                DB::table('mobile_order_preparations')->updateOrInsert(
                    ['order_detail_id' => $lockedDetail->id],
                    [
                        'prepared_quantity' => $nuevo,
                        'updated_by' => auth()->id(),
                        'updated_at' => $ahora,
                        'created_at' => $ahora,
                    ]
                );
            }

            // Al completar la línea, cerrar las sesiones que sigan abiertas.
            // La cantidad recién guardada ya quedó asociada a la sesión del usuario actual.
            if ($completo && Schema::hasTable('preparation_sessions')) {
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

                    DB::table('preparation_sessions')
                        ->where('id', $session->id)
                        ->update([
                            'paused_at' => null,
                            'finished_at' => $ahora,
                            'updated_at' => $ahora,
                        ]);
                }
            }
        });

        return redirect()->route('mobile.orders.show', $order)
            ->with('success', 'Armado sincronizado con la vista de escritorio. El despacho y el stock no fueron modificados.');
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
