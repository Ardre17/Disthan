<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderDetail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;

class PreparationMonitorController extends Controller
{
    public function index(Request $request)
    {
        $tipos = $this->tiposMonitor();

        // Pedidos activos: incluye estado NULL, excluye COMPLETO y EXPORTACION.
        $detalles = OrderDetail::with(['order.client', 'product'])
            ->whereHas('order', function ($q) use ($request) {
                $q->where(function ($estado) {
                    $estado->whereNull('estado')
                        ->orWhere('estado', '!=', 'COMPLETO');
                })
                ->where('tipo_orden', '!=', 'EXPORTACION');

                if ($request->filled('tipo_orden') &&
                    in_array($request->tipo_orden, $this->tiposMonitor(), true)) {
                    $q->where('tipo_orden', $request->tipo_orden);
                }

                if ($request->filled('desde')) {
                    $q->whereDate('fecha_pedido', '>=', $request->desde);
                }

                if ($request->filled('hasta')) {
                    $q->whereDate('fecha_pedido', '<=', $request->hasta);
                }
            })
            ->orderByDesc('inicio_preparacion')
            ->orderByDesc('id')
            ->limit(1000)
            ->get();

        // Mantener todos los estados para indicadores y promedios.
        $todosLosItems = $this->mapDetalles($detalles);
        $finalizados = $todosLosItems->where('estado', 'FINALIZADO');

        $resumen = [
            'pedidos' => $todosLosItems->pluck('pedido_id')->unique()->count(),
            'en_proceso' => $todosLosItems->where('estado', 'EN PROCESO')->count(),
            'finalizados' => $finalizados->count(),
            'colaboradores' => $todosLosItems
                ->where('estado', '!=', 'FINALIZADO')
                ->pluck('colaborador')
                ->reject(fn ($v) => $v === 'Sin colaborador registrado')
                ->unique()->count(),
        ];

        $promedios = $finalizados->whereNotNull('segundos')
            ->groupBy('tipo')
            ->map(fn ($grupo) => (int) round($grupo->avg('segundos')));

        // La tabla activa solo presenta líneas pendientes o en proceso.
        $items = $todosLosItems
            ->reject(fn ($item) => $item['estado'] === 'FINALIZADO')
            ->values();

        // Sesiones activas de cronómetro, con tiempo efectivo y tiempo pausado.
        $pausas = DB::table('preparation_session_pauses')
            ->select('preparation_session_id')
            ->selectRaw("SUM(EXTRACT(EPOCH FROM (COALESCE(ended_at, NOW()) - started_at))) AS paused_seconds")
            ->groupBy('preparation_session_id');

        $pausaActual = DB::table('preparation_session_pauses')
            ->select('preparation_session_id', 'reason')
            ->whereNull('ended_at');

        $sesionesQuery = DB::table('preparation_sessions as ps')
            ->join('order_details as od', 'od.id', '=', 'ps.order_detail_id')
            ->join('orders as o', 'o.id', '=', 'od.order_id')
            ->leftJoin('products as p', 'p.id', '=', 'od.product_id')
            ->leftJoin('users as u', 'u.id', '=', 'ps.user_id')
            ->leftJoinSub($pausas, 'pt', function ($join) {
                $join->on('pt.preparation_session_id', '=', 'ps.id');
            })
            ->leftJoinSub($pausaActual, 'pa', function ($join) {
                $join->on('pa.preparation_session_id', '=', 'ps.id');
            })
            ->whereNull('ps.finished_at')
            ->where('o.tipo_orden', '!=', 'EXPORTACION')
            ->where(function ($q) {
                $q->whereNull('o.estado')
                    ->orWhere('o.estado', '!=', 'COMPLETO');
            });

        if ($request->filled('tipo_orden') &&
            in_array($request->tipo_orden, $tipos, true)) {
            $sesionesQuery->where('o.tipo_orden', $request->tipo_orden);
        }

        if ($request->filled('desde')) {
            $sesionesQuery->whereDate('o.fecha_pedido', '>=', $request->desde);
        }

        if ($request->filled('hasta')) {
            $sesionesQuery->whereDate('o.fecha_pedido', '<=', $request->hasta);
        }

        $sesiones = $sesionesQuery
            ->select([
                'ps.id',
                'o.id as order_id',
                'o.numero_orden',
                'o.tipo_orden',
                'p.nombre as producto',
                'p.sku',
                'u.name as colaborador',
                'ps.started_at',
                'ps.paused_at',
                'pa.reason as motivo_pausa',
            ])
            ->selectRaw("COALESCE(pt.paused_seconds, 0)::bigint AS paused_seconds")
            ->selectRaw("
                GREATEST(
                    0,
                    EXTRACT(EPOCH FROM (COALESCE(ps.finished_at, NOW()) - ps.started_at))
                    - COALESCE(pt.paused_seconds, 0)
                )::bigint AS effective_seconds
            ")
            ->selectRaw("
                CASE
                    WHEN ps.paused_at IS NOT NULL THEN 'PAUSADO'
                    ELSE 'TRABAJANDO'
                END AS estado
            ")
            ->orderByDesc('ps.started_at')
            ->get();

        return view('orders.preparation.monitor', compact(
            'items',
            'resumen',
            'promedios',
            'tipos',
            'sesiones'
        ));
    }

    public function history(Request $request)
    {
        $tipos = $this->tiposMonitor();

        $query = Order::with('client')
            ->where('estado', 'COMPLETO')
            ->where('tipo_orden', '!=', 'EXPORTACION');

        if ($request->filled('tipo_orden') && in_array($request->tipo_orden, $tipos, true)) {
            $query->where('tipo_orden', $request->tipo_orden);
        }
        if ($request->filled('desde')) $query->whereDate('fecha_pedido', '>=', $request->desde);
        if ($request->filled('hasta')) $query->whereDate('fecha_pedido', '<=', $request->hasta);
        if ($request->filled('buscar')) {
            $buscar = trim($request->buscar);
            $query->where(function ($q) use ($buscar) {
                $q->where('numero_orden', 'ilike', "%{$buscar}%")
                  ->orWhereHas('client', function ($cliente) use ($buscar) {
                      $cliente->where('razon_social', 'ilike', "%{$buscar}%")
                              ->orWhere('nombre', 'ilike', "%{$buscar}%");
                  });
            });
        }

        $pedidos = $query->orderByDesc('fecha_pedido')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('orders.preparation.history', compact('pedidos', 'tipos'));
    }

    public function historyShow($order)
    {
        $pedido = Order::with('client')
            ->where('estado', 'COMPLETO')
            ->where('tipo_orden', '!=', 'EXPORTACION')
            ->findOrFail($order);

        $detalles = OrderDetail::with(['order.client', 'product'])
            ->where('order_id', $pedido->id)
            ->orderBy('id')
            ->get();

        $items = $this->mapDetalles($detalles);
        $detailIds = $detalles->pluck('id');

        // El historial usa las sesiones individuales como fuente principal.
        $sessions = DB::table('preparation_sessions as ps')
            ->leftJoin('users as u', 'u.id', '=', 'ps.user_id')
            ->whereIn('ps.order_detail_id', $detailIds)
            ->orderBy('ps.started_at')
            ->select([
                'ps.id', 'ps.order_detail_id', 'ps.user_id',
                'ps.started_at', 'ps.finished_at', 'u.name as user_name',
            ])->get();

        $sessionIds = $sessions->pluck('id');
        $pausesBySession = $sessionIds->isEmpty()
            ? collect()
            : DB::table('preparation_session_pauses')
                ->whereIn('preparation_session_id', $sessionIds)
                ->orderBy('started_at')
                ->get()
                ->groupBy('preparation_session_id');

        $secondsByDetail = [];
        $collaboratorsByDetail = [];

        foreach ($sessions as $session) {
            $start = Carbon::parse($session->started_at)->utc();
            $end = $session->finished_at
                ? Carbon::parse($session->finished_at)->utc()
                : now('UTC');

            $gross = max(0, $end->getTimestamp() - $start->getTimestamp());
            $paused = 0;

            foreach (($pausesBySession[$session->id] ?? collect()) as $pause) {
                $pauseStart = Carbon::parse($pause->started_at)->utc();
                $pauseEnd = $pause->ended_at
                    ? Carbon::parse($pause->ended_at)->utc()
                    : $end;
                $paused += max(0, $pauseEnd->getTimestamp() - $pauseStart->getTimestamp());
            }

            $secondsByDetail[$session->order_detail_id] =
                ($secondsByDetail[$session->order_detail_id] ?? 0) + max(0, $gross - $paused);

            $name = trim((string) ($session->user_name ?? ''));
            if ($name !== '') {
                $collaboratorsByDetail[$session->order_detail_id][$name] = $name;
            }
        }

        $items = $items->map(function ($item) use ($secondsByDetail, $collaboratorsByDetail) {
            $detailId = $item['detalle_id'] ?? null;
            if ($detailId && array_key_exists($detailId, $secondsByDetail)) {
                $item['segundos'] = (int) $secondsByDetail[$detailId];
            }
            if ($detailId && !empty($collaboratorsByDetail[$detailId])) {
                $item['colaborador'] = implode(', ', array_values($collaboratorsByDetail[$detailId]));
            }
            return $item;
        });

        $totalSegundos = (int) $items->sum(fn ($item) => (int) ($item['segundos'] ?? 0));

        return view('orders.preparation.history-show', compact('pedido', 'items', 'totalSegundos'));
    }

    private function mapDetalles($detalles)
    {
        $ids = $detalles->pluck('preparado_por')->filter()->unique();
        $usuarios = $ids->isEmpty()
            ? collect()
            : DB::table('users')->whereIn('id', $ids)->pluck('name', 'id');

        return $detalles->map(function ($d) use ($usuarios) {
            $inicio = $d->inicio_preparacion ? Carbon::parse($d->inicio_preparacion) : null;
            $fin = $d->fin_preparacion ? Carbon::parse($d->fin_preparacion) : null;
            $segundos = $inicio ? max(0, ($fin ?: now('UTC'))->utc()->getTimestamp() - $inicio->utc()->getTimestamp()) : null;
            $solicitada = (float) ($d->cantidad_solicitada ?? 0);
            $preparada = (float) ($d->cantidad_preparada ?? 0);

            $estado = ($d->preparado || ($solicitada > 0 && $preparada >= $solicitada))
                ? 'FINALIZADO'
                : (($preparada > 0 || $inicio) ? 'EN PROCESO' : 'PENDIENTE');

            return [
                'detalle_id' => $d->id,
                'pedido_id' => $d->order_id,
                'pedido' => $d->order?->numero_orden ?? ('PED-' . $d->order_id),
                'tipo' => strtoupper((string) ($d->order?->tipo_orden ?? 'SIN TIPO')),
                'cliente' => $d->order?->client?->razon_social ?? $d->order?->client?->nombre ?? '—',
                'producto' => $d->product?->nombre ?? 'Producto no disponible',
                'sku' => $d->product?->sku ?? '—',
                'solicitada' => $solicitada,
                'preparada' => $preparada,
                'colaborador' => $usuarios[$d->preparado_por] ?? 'Sin colaborador registrado',
                'inicio' => $inicio,
                'fin' => $fin,
                'segundos' => $segundos,
                'estado' => $estado,
                'estado_preparacion' => $estado,
            ];
        });
    }

    private function tiposMonitor(): array
    {
        return ['LOCAL', 'ENCOMIENDA', 'SUPERMERCADO', 'MUESTRA'];
    }
}
