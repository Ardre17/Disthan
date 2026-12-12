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

        $detalles = OrderDetail::with(['order.client', 'product'])
            ->whereHas('order', function ($q) use ($request) {
                $q->where(function ($estado) {
                    $estado->whereNull('estado')->orWhere('estado', '!=', 'COMPLETO');
                })->where('tipo_orden', '!=', 'EXPORTACION');

                if ($request->filled('tipo_orden') && in_array($request->tipo_orden, $this->tiposMonitor(), true)) {
                    $q->where('tipo_orden', $request->tipo_orden);
                }
                if ($request->filled('desde')) $q->whereDate('fecha_pedido', '>=', $request->desde);
                if ($request->filled('hasta')) $q->whereDate('fecha_pedido', '<=', $request->hasta);
            })
            ->orderByDesc('inicio_preparacion')
            ->orderByDesc('id')
            ->limit(1000)
            ->get();

        $items = $this->mapDetalles($detalles);

        $resumen = [
            'pedidos' => $items->pluck('pedido_id')->unique()->count(),
            'en_proceso' => $items->where('estado_preparacion', 'EN PROCESO')->count(),
            'pendientes' => $items->where('estado_preparacion', 'PENDIENTE')->count(),
            'colaboradores' => $items->pluck('colaborador')
                ->reject(fn ($v) => $v === 'Sin colaborador registrado')
                ->unique()->count(),
        ];

        $promedios = $items->where('estado_preparacion', 'FINALIZADO')
            ->whereNotNull('segundos')
            ->groupBy('tipo')
            ->map(fn ($grupo) => (int) round($grupo->avg('segundos')));

        return view('orders.preparation.monitor', compact('items', 'resumen', 'promedios', 'tipos'));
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
        $ids = $detalles->pluck('preparado_por')->filter()->unique();
        $usuarios = $ids->isEmpty()
            ? collect()
            : DB::table('users')->whereIn('id', $ids)->pluck('name', 'id');

        // Reaplicar nombres desde la colección para conservar compatibilidad con líneas históricas.
        $items = $items->map(function ($item, $index) use ($detalles, $usuarios) {
            $idUsuario = $detalles[$index]->preparado_por ?? null;
            $item['colaborador'] = $usuarios[$idUsuario] ?? 'Sin colaborador registrado';
            return $item;
        });

        $totalSegundos = $items->sum(fn ($item) => (int) ($item['segundos'] ?? 0));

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
            $segundos = $inicio ? max(0, $inicio->diffInSeconds($fin ?: now())) : null;
            $solicitada = (float) ($d->cantidad_solicitada ?? 0);
            $preparada = (float) ($d->cantidad_preparada ?? 0);

            $estado = ($d->preparado || ($solicitada > 0 && $preparada >= $solicitada))
                ? 'FINALIZADO'
                : (($preparada > 0 || $inicio) ? 'EN PROCESO' : 'PENDIENTE');

            return [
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
                'estado_preparacion' => $estado,
            ];
        });
    }

    private function tiposMonitor(): array
    {
        return ['LOCAL', 'ENCOMIENDA', 'SUPERMERCADO', 'MUESTRA'];
    }
}
