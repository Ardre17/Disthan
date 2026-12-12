<?php

namespace App\Http\Controllers;

use App\Models\OrderDetail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;

class PreparationMonitorController extends Controller
{
    public function index(Request $request)
    {
        $tipos = ['LOCAL', 'ENCOMIENDA', 'SUPERMERCADO', 'EXPORTACION', 'MUESTRA'];

        $query = OrderDetail::with(['order.client', 'product'])
            ->whereHas('order', function ($q) use ($request) {
                if ($request->filled('tipo_orden')) $q->where('tipo_orden', $request->tipo_orden);
                if ($request->filled('desde')) $q->whereDate('fecha_pedido', '>=', $request->desde);
                if ($request->filled('hasta')) $q->whereDate('fecha_pedido', '<=', $request->hasta);
            })
            ->where(function ($q) {
                $q->whereNotNull('inicio_preparacion')
                  ->orWhereRaw('COALESCE(cantidad_preparada, 0) > 0')
                  ->orWhere('preparado', true);
            });

        $detalles = $query->orderByDesc('inicio_preparacion')
            ->orderByDesc('fecha_preparacion')->limit(500)->get();

        $ids = $detalles->pluck('preparado_por')->filter()->unique();
        $usuarios = $ids->isEmpty() ? collect() : DB::table('users')->whereIn('id', $ids)->pluck('name', 'id');

        $items = $detalles->map(function ($d) use ($usuarios) {
            $inicio = $d->inicio_preparacion ? Carbon::parse($d->inicio_preparacion) : null;
            $fin = $d->fin_preparacion ? Carbon::parse($d->fin_preparacion) : null;
            $segundos = $inicio ? max(0, $inicio->diffInSeconds($fin ?: now())) : null;
            $solicitada = (float) ($d->cantidad_solicitada ?? 0);
            $preparada = (float) ($d->cantidad_preparada ?? 0);

            $estado = ($d->preparado || ($solicitada > 0 && $preparada >= $solicitada))
                ? 'FINALIZADO'
                : (($preparada > 0 || $inicio) ? 'EN PROCESO' : 'PENDIENTE');

            return [
                'pedido' => $d->order?->numero_orden ?? ('PED-' . $d->order_id),
                'tipo' => strtoupper((string) ($d->order?->tipo_orden ?? 'SIN TIPO')),
                'cliente' => $d->order?->client?->razon_social ?? $d->order?->client?->nombre ?? '—',
                'producto' => $d->product?->nombre ?? 'Producto no disponible',
                'sku' => $d->product?->sku ?? '—',
                'solicitada' => $solicitada,
                'preparada' => $preparada,
                'colaborador' => $usuarios[$d->preparado_por] ?? 'Sin colaborador registrado',
                'segundos' => $segundos,
                'estado' => $estado,
            ];
        });

        $resumen = [
            'pedidos' => $items->pluck('pedido')->unique()->count(),
            'en_proceso' => $items->where('estado', 'EN PROCESO')->count(),
            'finalizados' => $items->where('estado', 'FINALIZADO')->count(),
            'colaboradores' => $items->pluck('colaborador')->reject(fn($v) => $v === 'Sin colaborador registrado')->unique()->count(),
        ];

        $promedios = $items->where('estado', 'FINALIZADO')->whereNotNull('segundos')
            ->groupBy('tipo')->map(fn($grupo) => (int) round($grupo->avg('segundos')));

        return view('orders.preparation.monitor', compact('items', 'resumen', 'promedios', 'tipos'));
    }
}
