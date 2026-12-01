<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CommercialIntelligenceController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(in_array(auth()->user()->role ?? '', ['admin', 'gerencia'], true), 403);

        $validated = $request->validate([
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date', 'after_or_equal:desde'],
            'tipo_cliente' => ['nullable', 'in:MAYORISTA,MINORISTA,SUPERMERCADOS'],
            'cliente' => ['nullable', 'integer'],
            'producto' => ['nullable', 'string', 'max:160'],
            'prioridad' => ['nullable', 'in:ALTA,MEDIA,SEGUIMIENTO,ATENDIDO'],
            'vista' => ['nullable', 'in:matriz,clientes,detalle,productos,graficos'],
            'cliente_detalle' => ['nullable', 'integer'],
            'categoria' => ['nullable', 'string', 'max:120'],
        ]);

        $desde = $validated['desde'] ?? null;
        $hasta = $validated['hasta'] ?? null;
        $tipoCliente = $validated['tipo_cliente'] ?? '';
        $vista = $validated['vista'] ?? 'matriz';

        // Base histórica doméstica. Se excluyen exportaciones y estados fuera del alcance acordado.
        $base = DB::table('orders as o')
            ->join('clients as c', 'c.id', '=', 'o.client_id')
            ->join('order_details as od', 'od.order_id', '=', 'o.id')
            ->join('products as p', 'p.id', '=', 'od.product_id')
            ->whereIn(DB::raw("UPPER(COALESCE(o.estado, ''))"), ['COMPLETO', 'INCOMPLETO', 'PARCIAL'])
            ->whereRaw("UPPER(COALESCE(o.tipo_orden, '')) <> 'EXPORTACION'")
            ->whereRaw("COALESCE(c.razon_social, '') NOT ILIKE '%export%'")
            ->whereRaw("COALESCE(c.nombre_comercial, '') NOT ILIKE '%export%'")
            ->when($desde, fn ($q) => $q->whereDate('o.fecha_pedido', '>=', $desde))
            ->when($hasta, fn ($q) => $q->whereDate('o.fecha_pedido', '<=', $hasta))
            ->when($tipoCliente, fn ($q) => $q->whereRaw('UPPER(COALESCE(c.tipo_cliente, \'\')) = ?', [$tipoCliente]));

        $totales = (clone $base)->selectRaw('COUNT(DISTINCT o.id) AS pedidos')
            ->selectRaw('COALESCE(SUM(od.cantidad_solicitada), 0) AS solicitadas')
            ->selectRaw('COALESCE(SUM(od.cantidad_despachada), 0) AS despachadas')
            ->selectRaw('COALESCE(SUM(GREATEST(COALESCE(od.cantidad_solicitada,0) - COALESCE(od.cantidad_despachada,0),0)), 0) AS faltantes')
            ->selectRaw('COALESCE(SUM(COALESCE(od.cantidad_solicitada,0) * COALESCE(od.precio_unitario,0)), 0) AS venta_solicitada')
            ->selectRaw('COALESCE(SUM(COALESCE(od.cantidad_despachada,0) * COALESCE(od.precio_unitario,0)), 0) AS venta_despachada')
            ->selectRaw('COALESCE(SUM(GREATEST(COALESCE(od.cantidad_solicitada,0) - COALESCE(od.cantidad_despachada,0),0) * COALESCE(od.precio_unitario,0)), 0) AS valor_no_despachado')
            ->first();

        $solicitadas = (float) ($totales->solicitadas ?? 0);
        $despachadas = (float) ($totales->despachadas ?? 0);
        $faltantes = (float) ($totales->faltantes ?? 0);
        $atencion = $solicitadas > 0 ? ($despachadas / $solicitadas) * 100 : 0;

        $porTipo = (clone $base)->selectRaw("COALESCE(NULLIF(UPPER(c.tipo_cliente), ''), 'SIN CLASIFICAR') AS tipo")
            ->selectRaw('COUNT(DISTINCT o.id) AS pedidos')
            ->selectRaw('SUM(od.cantidad_solicitada) AS solicitadas')
            ->selectRaw('SUM(od.cantidad_despachada) AS despachadas')
            ->selectRaw('SUM(GREATEST(COALESCE(od.cantidad_solicitada,0) - COALESCE(od.cantidad_despachada,0),0)) AS faltantes')
            ->selectRaw('CASE WHEN SUM(COALESCE(od.cantidad_solicitada,0)) > 0 THEN SUM(COALESCE(od.cantidad_solicitada,0) * COALESCE(od.precio_unitario,0)) / SUM(COALESCE(od.cantidad_solicitada,0)) ELSE 0 END AS precio_unitario_promedio')
            ->selectRaw('SUM(COALESCE(od.cantidad_solicitada,0) * COALESCE(od.precio_unitario,0)) AS venta_solicitada')
            ->selectRaw('SUM(COALESCE(od.cantidad_despachada,0) * COALESCE(od.precio_unitario,0)) AS venta_despachada')
            ->selectRaw('SUM(GREATEST(COALESCE(od.cantidad_solicitada,0)-COALESCE(od.cantidad_despachada,0),0) * COALESCE(od.precio_unitario,0)) AS valor_no_despachado')
            ->groupBy('tipo')->orderByDesc('faltantes')->get();

        $topProductos = (clone $base)->select('p.sku', 'p.nombre')
            ->selectRaw('SUM(od.cantidad_solicitada) AS solicitadas')
            ->selectRaw('SUM(od.cantidad_despachada) AS despachadas')
            ->selectRaw('SUM(GREATEST(COALESCE(od.cantidad_solicitada,0) - COALESCE(od.cantidad_despachada,0),0)) AS faltantes')
            ->selectRaw('SUM(COALESCE(od.cantidad_despachada,0) * COALESCE(od.precio_unitario,0)) AS venta_despachada')
            ->selectRaw('SUM(GREATEST(COALESCE(od.cantidad_solicitada,0)-COALESCE(od.cantidad_despachada,0),0) * COALESCE(od.precio_unitario,0)) AS valor_no_despachado')
            ->groupBy('p.id', 'p.sku', 'p.nombre')->orderByDesc('faltantes')->limit(10)->get();

        // Opciones para los filtros, respetando período y tipo de cliente.
        $clientes = (clone $base)->select('c.id')
            ->selectRaw("COALESCE(NULLIF(c.nombre_comercial, ''), c.razon_social, 'Cliente sin nombre') AS nombre")
            ->groupBy('c.id', 'c.nombre_comercial', 'c.razon_social')->orderBy('nombre')->get();

        $productosFiltro = (clone $base)->select('p.sku', 'p.nombre')
            ->groupBy('p.id', 'p.sku', 'p.nombre')->orderBy('p.nombre')->get();

        // Matriz de prioridad para el tipo seleccionado (o todos los tipos si no se eligió uno).
        $matrix = (clone $base)->select('c.id as client_id')
            ->selectRaw("COALESCE(NULLIF(c.nombre_comercial, ''), c.razon_social, 'Cliente sin nombre') AS cliente")
            ->addSelect('p.sku', 'p.nombre as producto')
            ->selectRaw('COUNT(DISTINCT o.id) AS pedidos')
            ->selectRaw('SUM(od.cantidad_solicitada) AS solicitadas')
            ->selectRaw('SUM(od.cantidad_despachada) AS despachadas')
            ->selectRaw('SUM(GREATEST(COALESCE(od.cantidad_solicitada,0) - COALESCE(od.cantidad_despachada,0),0)) AS faltantes')
            ->selectRaw('SUM(COALESCE(od.cantidad_solicitada,0) * COALESCE(od.precio_unitario,0)) AS venta_solicitada')
            ->selectRaw('SUM(COALESCE(od.cantidad_despachada,0) * COALESCE(od.precio_unitario,0)) AS venta_despachada')
            ->selectRaw('SUM(GREATEST(COALESCE(od.cantidad_solicitada,0)-COALESCE(od.cantidad_despachada,0),0) * COALESCE(od.precio_unitario,0)) AS valor_no_despachado')
            ->selectRaw('CASE WHEN SUM(COALESCE(od.cantidad_solicitada,0)) > 0 THEN SUM(COALESCE(od.cantidad_solicitada,0) * COALESCE(od.precio_unitario,0)) / SUM(COALESCE(od.cantidad_solicitada,0)) ELSE 0 END AS precio_unitario_promedio')
            ->groupBy('c.id', 'c.nombre_comercial', 'c.razon_social', 'p.id', 'p.sku', 'p.nombre')->get();

        $maximos = $matrix->groupBy('client_id')->map(fn ($rows) => [
            'faltantes' => max(1, (float) $rows->max('faltantes')),
            'pedidos' => max(1, (float) $rows->max('pedidos')),
        ]);

        $matrix = $matrix->map(function ($row) use ($maximos) {
            $max = $maximos->get($row->client_id, ['faltantes' => 1, 'pedidos' => 1]);
            $sol = (float) $row->solicitadas;
            $des = (float) $row->despachadas;
            $fal = (float) $row->faltantes;
            $row->atencion = $sol > 0 ? ($des / $sol) * 100 : 0;
            $row->unidades_no_despachadas_pct = $sol > 0 ? ($fal / $sol) * 100 : 0;
            $row->perdida_comercial_pct = (float) $row->venta_solicitada > 0
                ? ((float) $row->valor_no_despachado / (float) $row->venta_solicitada) * 100 : 0;
            $row->valor_faltante = $fal > 0 ? ($fal / $max['faltantes']) * 100 : 0;
            $row->brecha_atencion = max(0, 100 - $row->atencion);
            $row->frecuencia = ((float) $row->pedidos / $max['pedidos']) * 100;
            $row->indice = (0.40 * $row->valor_faltante) + (0.35 * $row->brecha_atencion) + (0.25 * $row->frecuencia);
            $row->prioridad = $fal <= 0 ? 'ATENDIDO' : ($row->indice >= 70 ? 'ALTA' : ($row->indice >= 45 ? 'MEDIA' : 'SEGUIMIENTO'));
            return $row;
        });

        // Filtros de producto/prioridad se aplican antes de agrupar por cliente.
        // Si no se elige un cliente, la vista muestra una fila por cliente;
        // al elegirlo, se presenta el detalle de sus productos.
        $matrixBaseFiltrada = $matrix
            ->when(!empty($validated['producto']), function ($rows) use ($validated) {
                $term = mb_strtolower(trim($validated['producto']));
                return $rows->filter(fn ($r) => str_contains(mb_strtolower((string) $r->producto), $term)
                    || str_contains(mb_strtolower((string) $r->sku), $term));
            })
            ->when(!empty($validated['prioridad']), fn ($rows) => $rows->where('prioridad', $validated['prioridad']))
            ->sortByDesc('indice')->values();

        $matrixClientes = $matrixBaseFiltrada->groupBy('client_id')->map(function ($rows) {
            $first = $rows->first();
            $faltantes = (float) $rows->sum('faltantes');
            $solicitadas = (float) $rows->sum('solicitadas');
            $despachadas = (float) $rows->sum('despachadas');
            $prioridades = ['ATENDIDO' => 0, 'SEGUIMIENTO' => 1, 'MEDIA' => 2, 'ALTA' => 3];
            $prioridad = $rows->pluck('prioridad')->sortByDesc(fn ($p) => $prioridades[$p] ?? 0)->first() ?? 'ATENDIDO';
            return (object) [
                'client_id' => $first->client_id,
                'cliente' => $first->cliente,
                'productos' => $rows->count(),
                'solicitadas' => $solicitadas,
                'despachadas' => $despachadas,
                'faltantes' => $faltantes,
                'venta_solicitada' => (float) $rows->sum('venta_solicitada'),
                'venta_despachada' => (float) $rows->sum('venta_despachada'),
                'valor_no_despachado' => (float) $rows->sum('valor_no_despachado'),
                'precio_unitario_promedio' => $solicitadas > 0 ? ((float) $rows->sum('venta_solicitada') / $solicitadas) : 0,
                'atencion' => $solicitadas > 0 ? ($despachadas / $solicitadas) * 100 : 0,
                'unidades_no_despachadas_pct' => $solicitadas > 0 ? ($faltantes / $solicitadas) * 100 : 0,
                'perdida_comercial_pct' => (float) $rows->sum('venta_solicitada') > 0
                    ? ((float) $rows->sum('valor_no_despachado') / (float) $rows->sum('venta_solicitada')) * 100 : 0,
                'prioridad' => $prioridad,
                'indice' => (float) $rows->max('indice'),
            ];
        })->sortByDesc('faltantes')->values();

        $matrix = $matrixBaseFiltrada
            ->when(!empty($validated['cliente']), fn ($rows) => $rows->where('client_id', (int) $validated['cliente']))
            ->values();

        $conteoPrioridad = $matrixBaseFiltrada->countBy('prioridad');
        $matrixTotales = [
            'filas' => $matrix->count(),
            'alta' => $conteoPrioridad->get('ALTA', 0),
            'media' => $conteoPrioridad->get('MEDIA', 0),
            'seguimiento' => $conteoPrioridad->get('SEGUIMIENTO', 0),
            'atendido' => $conteoPrioridad->get('ATENDIDO', 0),
        ];

        // Pestaña de análisis: resumen de todos los clientes del segmento seleccionado.
        $resumenClientes = (clone $base)->select('c.id as client_id')
            ->selectRaw("COALESCE(NULLIF(c.nombre_comercial, ''), c.razon_social, 'Cliente sin nombre') AS cliente")
            ->selectRaw('COUNT(DISTINCT o.id) AS pedidos')
            ->selectRaw('SUM(od.cantidad_solicitada) AS solicitadas')
            ->selectRaw('SUM(od.cantidad_despachada) AS despachadas')
            ->selectRaw('SUM(GREATEST(COALESCE(od.cantidad_solicitada,0) - COALESCE(od.cantidad_despachada,0),0)) AS faltantes')
            ->selectRaw('SUM(COALESCE(od.cantidad_solicitada,0) * COALESCE(od.precio_unitario,0)) AS venta_solicitada')
            ->selectRaw('SUM(COALESCE(od.cantidad_despachada,0) * COALESCE(od.precio_unitario,0)) AS venta_despachada')
            ->selectRaw('SUM(GREATEST(COALESCE(od.cantidad_solicitada,0)-COALESCE(od.cantidad_despachada,0),0) * COALESCE(od.precio_unitario,0)) AS valor_no_despachado')
            ->selectRaw('CASE WHEN SUM(COALESCE(od.cantidad_solicitada,0)) > 0 THEN SUM(COALESCE(od.cantidad_solicitada,0) * COALESCE(od.precio_unitario,0)) / SUM(COALESCE(od.cantidad_solicitada,0)) ELSE 0 END AS precio_unitario_promedio')
            ->groupBy('c.id', 'c.nombre_comercial', 'c.razon_social')->orderBy('cliente')->get()
            ->map(function ($r) {
                $sol = (float) $r->solicitadas;
                $des = (float) $r->despachadas;
                $r->atencion = $sol > 0 ? ($des / $sol) * 100 : 0;
                $r->unidades_no_despachadas_pct = $sol > 0 ? ((float) $r->faltantes / $sol) * 100 : 0;
                $ventaSol = (float) $r->venta_solicitada;
                $r->perdida_comercial_pct = $ventaSol > 0 ? ((float) $r->valor_no_despachado / $ventaSol) * 100 : 0;
                return $r;
            });

        $clienteDetalle = null;
        $productosCliente = collect();
        if ($vista === 'detalle' && !empty($validated['cliente_detalle'])) {
            $clienteDetalle = $clientes->firstWhere('id', (int) $validated['cliente_detalle']);
            if ($clienteDetalle) {
                $productosCliente = (clone $base)->where('c.id', (int) $validated['cliente_detalle'])
                    ->select('p.sku', 'p.nombre as producto')
                    ->selectRaw('COUNT(DISTINCT o.id) AS pedidos')
                    ->selectRaw('SUM(od.cantidad_solicitada) AS solicitadas')
                    ->selectRaw('SUM(od.cantidad_despachada) AS despachadas')
                    ->selectRaw('SUM(GREATEST(COALESCE(od.cantidad_solicitada,0) - COALESCE(od.cantidad_despachada,0),0)) AS faltantes')
                    ->selectRaw('SUM(COALESCE(od.cantidad_solicitada,0) * COALESCE(od.precio_unitario,0)) AS venta_solicitada')
                    ->selectRaw('SUM(COALESCE(od.cantidad_despachada,0) * COALESCE(od.precio_unitario,0)) AS venta_despachada')
                    ->selectRaw('SUM(GREATEST(COALESCE(od.cantidad_solicitada,0)-COALESCE(od.cantidad_despachada,0),0) * COALESCE(od.precio_unitario,0)) AS valor_no_despachado')
                    ->selectRaw('CASE WHEN SUM(COALESCE(od.cantidad_solicitada,0)) > 0 THEN SUM(COALESCE(od.cantidad_solicitada,0) * COALESCE(od.precio_unitario,0)) / SUM(COALESCE(od.cantidad_solicitada,0)) ELSE 0 END AS precio_unitario_promedio')
                    ->groupBy('p.id', 'p.sku', 'p.nombre')->orderByDesc('solicitadas')->orderBy('p.nombre')->get()
                    ->map(function ($r) {
                        $sol = (float) $r->solicitadas;
                        $ventaSol = (float) $r->venta_solicitada;
                        $r->atencion = $sol > 0 ? ((float) $r->despachadas / $sol) * 100 : 0;
                        $r->unidades_no_despachadas_pct = $sol > 0 ? ((float) $r->faltantes / $sol) * 100 : 0;
                        $r->perdida_comercial_pct = $ventaSol > 0 ? ((float) $r->valor_no_despachado / $ventaSol) * 100 : 0;
                        return $r;
                    });
            }
        }


        // Ranking comercial por producto: ordenado por valor total de venta solicitada.
        $categoriasProducto = (clone $base)->whereNotNull('p.categoria')
            ->whereRaw("TRIM(COALESCE(p.categoria, '')) <> ''")
            ->select('p.categoria')->distinct()->orderBy('p.categoria')->pluck('p.categoria');

        $productosRanking = (clone $base)
            ->when(!empty($validated['categoria']), fn ($q) => $q->where('p.categoria', $validated['categoria']))
            ->when(!empty($validated['producto']), function ($q) use ($validated) {
                $term = trim($validated['producto']);
                $q->where(function ($w) use ($term) {
                    $w->where('p.nombre', 'ILIKE', '%'.$term.'%')
                      ->orWhere('p.sku', 'ILIKE', '%'.$term.'%');
                });
            })
            ->select('p.id as product_id', 'p.sku', 'p.nombre as producto', 'p.categoria')
            ->selectRaw('COUNT(DISTINCT o.id) AS pedidos')
            ->selectRaw('SUM(COALESCE(od.cantidad_solicitada,0)) AS solicitadas')
            ->selectRaw('SUM(COALESCE(od.cantidad_despachada,0)) AS despachadas')
            ->selectRaw('SUM(GREATEST(COALESCE(od.cantidad_solicitada,0)-COALESCE(od.cantidad_despachada,0),0)) AS faltantes')
            ->selectRaw('SUM(COALESCE(od.cantidad_solicitada,0)*COALESCE(od.precio_unitario,0)) AS venta_solicitada')
            ->selectRaw('SUM(COALESCE(od.cantidad_despachada,0)*COALESCE(od.precio_unitario,0)) AS venta_despachada')
            ->selectRaw('SUM(GREATEST(COALESCE(od.cantidad_solicitada,0)-COALESCE(od.cantidad_despachada,0),0)*COALESCE(od.precio_unitario,0)) AS valor_no_despachado')
            ->groupBy('p.id','p.sku','p.nombre','p.categoria')
            ->orderByDesc('venta_solicitada')->orderBy('p.nombre')->get()
            ->map(function ($r) {
                $sol = (float) $r->solicitadas;
                $des = (float) $r->despachadas;
                $ventaSol = (float) $r->venta_solicitada;
                $r->precio_unitario_promedio = $sol > 0 ? $ventaSol / $sol : 0;
                $r->atencion = $sol > 0 ? ($des / $sol) * 100 : 0;
                $r->unidades_no_despachadas_pct = $sol > 0 ? ((float) $r->faltantes / $sol) * 100 : 0;
                $r->perdida_comercial_pct = $ventaSol > 0 ? ((float) $r->valor_no_despachado / $ventaSol) * 100 : 0;
                return $r;
            })->values();

        // Filtros opcionales de producto/categoría para el análisis visual.
        $chartBase = (clone $base)
            ->when(!empty($validated['categoria']), fn($q) => $q->where('p.categoria', $validated['categoria']))
            ->when(!empty($validated['producto']), function($q) use ($validated) {
                $term = trim($validated['producto']);
                $q->where(function($w) use ($term) {
                    $w->where('p.nombre', 'ILIKE', '%'.$term.'%')->orWhere('p.sku', 'ILIKE', '%'.$term.'%');
                });
            });

        $totalesGraficos = (clone $chartBase)
            ->selectRaw('COALESCE(SUM(COALESCE(od.cantidad_solicitada,0)*COALESCE(od.precio_unitario,0)),0) AS venta_solicitada')
            ->selectRaw('COALESCE(SUM(COALESCE(od.cantidad_despachada,0)*COALESCE(od.precio_unitario,0)),0) AS venta_despachada')
            ->selectRaw('COALESCE(SUM(GREATEST(COALESCE(od.cantidad_solicitada,0)-COALESCE(od.cantidad_despachada,0),0)*COALESCE(od.precio_unitario,0)),0) AS valor_no_despachado')
            ->first();

        // Datos analíticos para la pestaña Gráficos.
        $evolucionSemanal = (clone $chartBase)
            ->selectRaw("DATE_TRUNC('week', o.fecha_pedido)::date AS semana")
            ->selectRaw('SUM(COALESCE(od.cantidad_solicitada,0)*COALESCE(od.precio_unitario,0)) AS venta_solicitada')
            ->selectRaw('SUM(COALESCE(od.cantidad_despachada,0)*COALESCE(od.precio_unitario,0)) AS venta_despachada')
            ->selectRaw('SUM(GREATEST(COALESCE(od.cantidad_solicitada,0)-COALESCE(od.cantidad_despachada,0),0)*COALESCE(od.precio_unitario,0)) AS valor_no_despachado')
            ->groupByRaw("DATE_TRUNC('week', o.fecha_pedido)")
            ->orderByRaw("DATE_TRUNC('week', o.fecha_pedido)")->get();

        $ventasPorTipo = (clone $chartBase)
            ->selectRaw("COALESCE(NULLIF(UPPER(c.tipo_cliente), ''), 'SIN CLASIFICAR') AS tipo")
            ->selectRaw('SUM(COALESCE(od.cantidad_solicitada,0)*COALESCE(od.precio_unitario,0)) AS venta_solicitada')
            ->selectRaw('SUM(COALESCE(od.cantidad_despachada,0)*COALESCE(od.precio_unitario,0)) AS venta_despachada')
            ->selectRaw('SUM(GREATEST(COALESCE(od.cantidad_solicitada,0)-COALESCE(od.cantidad_despachada,0),0)*COALESCE(od.precio_unitario,0)) AS valor_no_despachado')
            ->groupBy('tipo')->orderByDesc('venta_solicitada')->get();

        $ventasPorCategoria = (clone $chartBase)
            ->selectRaw("COALESCE(NULLIF(TRIM(p.categoria), ''), 'SIN CATEGORÍA') AS categoria")
            ->selectRaw('SUM(COALESCE(od.cantidad_solicitada,0)*COALESCE(od.precio_unitario,0)) AS venta_solicitada')
            ->groupBy('categoria')->orderByDesc('venta_solicitada')->get();

        $productosScatter = (clone $chartBase)
            ->select('p.id','p.nombre as producto','p.sku')
            ->selectRaw('SUM(COALESCE(od.cantidad_solicitada,0)) AS solicitadas')
            ->selectRaw('SUM(COALESCE(od.cantidad_despachada,0)) AS despachadas')
            ->selectRaw('SUM(COALESCE(od.cantidad_solicitada,0)*COALESCE(od.precio_unitario,0)) AS venta_solicitada')
            ->selectRaw('SUM(GREATEST(COALESCE(od.cantidad_solicitada,0)-COALESCE(od.cantidad_despachada,0),0)*COALESCE(od.precio_unitario,0)) AS valor_no_despachado')
            ->groupBy('p.id','p.nombre','p.sku')
            ->orderByDesc('venta_solicitada')->get()
            ->map(function ($r) {
                $r->cumplimiento = (float)$r->solicitadas > 0
                    ? ((float)$r->despachadas / (float)$r->solicitadas) * 100 : 0;
                return $r;
            });

        $topProductosVenta = (clone $chartBase)
            ->select('p.id','p.nombre as producto','p.sku')
            ->selectRaw('SUM(COALESCE(od.cantidad_solicitada,0)*COALESCE(od.precio_unitario,0)) AS venta_solicitada')
            ->groupBy('p.id','p.nombre','p.sku')->orderByDesc('venta_solicitada')->limit(15)->get();

        $topProductosPerdida = (clone $chartBase)
            ->select('p.id','p.nombre as producto','p.sku')
            ->selectRaw('SUM(GREATEST(COALESCE(od.cantidad_solicitada,0)-COALESCE(od.cantidad_despachada,0),0)*COALESCE(od.precio_unitario,0)) AS valor_no_despachado')
            ->groupBy('p.id','p.nombre','p.sku')->orderByDesc('valor_no_despachado')->limit(10)->get();

        // Pareto de productos: top 15 por valor solicitado y porcentaje acumulado.
        $totalVentaProductos = (float) (clone $chartBase)
            ->selectRaw('COALESCE(SUM(COALESCE(od.cantidad_solicitada,0)*COALESCE(od.precio_unitario,0)),0) AS total')
            ->value('total');
        $acumuladoPareto = 0.0;
        $paretoProductos = $topProductosVenta->map(function ($r) use (&$acumuladoPareto, $totalVentaProductos) {
            $acumuladoPareto += (float)$r->venta_solicitada;
            $r->porcentaje_acumulado = $totalVentaProductos > 0 ? ($acumuladoPareto / $totalVentaProductos) * 100 : 0;
            return $r;
        });

        // Completar semanas sin pedidos con cero para no distorsionar la escala temporal.
        if ($evolucionSemanal->isNotEmpty()) {
            $semanasIndexadas = $evolucionSemanal->keyBy(fn($r) => \Carbon\Carbon::parse($r->semana)->toDateString());
            $inicioSemana = \Carbon\Carbon::parse($evolucionSemanal->first()->semana)->startOfWeek();
            $finSemana = \Carbon\Carbon::parse($evolucionSemanal->last()->semana)->startOfWeek();
            $semanasCompletas = collect();
            for ($fechaSemana = $inicioSemana->copy(); $fechaSemana->lte($finSemana); $fechaSemana->addWeek()) {
                $claveSemana = $fechaSemana->toDateString();
                $semanasCompletas->push($semanasIndexadas->get($claveSemana, (object)[
                    'semana' => $claveSemana,
                    'venta_solicitada' => 0,
                    'venta_despachada' => 0,
                    'valor_no_despachado' => 0,
                ]));
            }
            $evolucionSemanal = $semanasCompletas;
        }

        // Proyección lineal simple a cuatro semanas. Se omite si hay menos de cuatro semanas históricas.
        $proyeccionSemanal = collect();
        $historialSuficiente = $evolucionSemanal->count() >= 4;
        if ($historialSuficiente) {
            $ys = $evolucionSemanal->pluck('venta_solicitada')->map(fn($n)=>(float)$n)->values();
            $n = $ys->count();
            $sumX = ($n - 1) * $n / 2;
            $sumY = $ys->sum();
            $sumXY = 0.0;
            $sumX2 = 0.0;
            foreach ($ys as $i => $y) {
                $sumXY += $i * $y;
                $sumX2 += $i * $i;
            }
            $den = ($n * $sumX2) - ($sumX * $sumX);
            $slope = abs($den) > 0.000001 ? (($n * $sumXY) - ($sumX * $sumY)) / $den : 0;
            $intercept = ($sumY - ($slope * $sumX)) / $n;
            $lastWeek = \Carbon\Carbon::parse($evolucionSemanal->last()->semana);
            for ($step = 1; $step <= 4; $step++) {
                $x = ($n - 1) + $step;
                $proyeccionSemanal->push((object)[
                    'semana' => $lastWeek->copy()->addWeeks($step)->toDateString(),
                    'venta_proyectada' => max(0, $intercept + ($slope * $x)),
                ]);
            }
        }

        return view('commercial-intelligence.index', compact(
            'desde', 'hasta', 'validated', 'tipoCliente', 'vista', 'totales', 'solicitadas', 'despachadas', 'faltantes', 'atencion',
            'porTipo', 'topProductos', 'matrix', 'matrixClientes', 'clientes', 'productosFiltro', 'matrixTotales',
            'resumenClientes', 'clienteDetalle', 'productosCliente', 'productosRanking', 'categoriasProducto',
            'evolucionSemanal', 'ventasPorTipo', 'ventasPorCategoria', 'productosScatter',
            'topProductosVenta', 'topProductosPerdida', 'paretoProductos', 'totalVentaProductos',
            'proyeccionSemanal', 'historialSuficiente', 'totalesGraficos'
        ));
    }

    /** Genera un PDF real a partir de los filtros aplicados (no captura la pantalla). */
    public function exportPdf(Request $request)
    {
        abort_unless(in_array(auth()->user()->role ?? '', ['admin', 'gerencia'], true), 403);

        $validated = $request->validate([
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date', 'after_or_equal:desde'],
            'tipo_cliente' => ['nullable', 'in:MAYORISTA,MINORISTA,SUPERMERCADOS'],
            'cliente' => ['nullable', 'integer'],
            'cliente_detalle' => ['nullable', 'integer'],
            'producto' => ['nullable', 'string', 'max:160'],
            'prioridad' => ['nullable', 'in:ALTA,MEDIA,SEGUIMIENTO,ATENDIDO'],
            'vista' => ['nullable', 'in:matriz,clientes,detalle,productos,graficos'],
        ]);

        $desde = $validated['desde'] ?? null;
        $hasta = $validated['hasta'] ?? null;
        $tipoCliente = $validated['tipo_cliente'] ?? '';
        $vista = $validated['vista'] ?? 'matriz';

        $base = DB::table('orders as o')
            ->join('clients as c', 'c.id', '=', 'o.client_id')
            ->join('order_details as od', 'od.order_id', '=', 'o.id')
            ->join('products as p', 'p.id', '=', 'od.product_id')
            ->whereIn(DB::raw("UPPER(COALESCE(o.estado, ''))"), ['COMPLETO', 'INCOMPLETO', 'PARCIAL'])
            ->whereRaw("UPPER(COALESCE(o.tipo_orden, '')) <> 'EXPORTACION'")
            ->whereRaw("COALESCE(c.razon_social, '') NOT ILIKE '%export%'")
            ->whereRaw("COALESCE(c.nombre_comercial, '') NOT ILIKE '%export%'")
            ->when($desde, fn ($q) => $q->whereDate('o.fecha_pedido', '>=', $desde))
            ->when($hasta, fn ($q) => $q->whereDate('o.fecha_pedido', '<=', $hasta))
            ->when($tipoCliente, fn ($q) => $q->whereRaw("UPPER(COALESCE(c.tipo_cliente, '')) = ?", [$tipoCliente]));

        $nombreCliente = fn ($query) => $query->selectRaw("COALESCE(NULLIF(c.nombre_comercial, ''), c.razon_social, 'Cliente sin nombre') AS cliente");
        $tituloSegmento = $tipoCliente ? str_replace('_', ' ', $tipoCliente) : 'Todos los tipos de cliente';
        $productoBuscado = trim($validated['producto'] ?? '');
        $titulo = $vista === 'matriz'
            ? ($productoBuscado !== '' ? 'Producto: '.$productoBuscado : 'Matriz de prioridad por cliente')
            : ($vista === 'detalle' ? 'Detalle de productos por cliente' : 'Análisis por cliente');

        if ($vista === 'matriz') {
            if (!empty($validated['cliente'])) {
                $cliente = (clone $base)->where('c.id', (int) $validated['cliente'])
                    ->select('c.id')->selectRaw("COALESCE(NULLIF(c.nombre_comercial, ''), c.razon_social, 'Cliente sin nombre') AS nombre")
                    ->groupBy('c.id', 'c.nombre_comercial', 'c.razon_social')->first();
                $rows = (clone $base)->where('c.id', (int) $validated['cliente'])
                    ->when($productoBuscado !== '', fn ($q) => $q->where(function ($w) use ($productoBuscado) { $w->where('p.nombre', 'ILIKE', '%'.$productoBuscado.'%')->orWhere('p.sku', 'ILIKE', '%'.$productoBuscado.'%'); }))
                    ->select('p.sku', 'p.nombre as producto')
                    ->selectRaw('COUNT(DISTINCT o.id) AS pedidos')
                    ->selectRaw('SUM(od.cantidad_solicitada) AS solicitadas')
                    ->selectRaw('SUM(od.cantidad_despachada) AS despachadas')
                    ->selectRaw('SUM(GREATEST(COALESCE(od.cantidad_solicitada,0)-COALESCE(od.cantidad_despachada,0),0)) AS faltantes')
                    ->selectRaw('SUM(COALESCE(od.cantidad_solicitada,0) * COALESCE(od.precio_unitario,0)) AS venta_solicitada')
                    ->selectRaw('SUM(COALESCE(od.cantidad_despachada,0) * COALESCE(od.precio_unitario,0)) AS venta_despachada')
                    ->selectRaw('SUM(GREATEST(COALESCE(od.cantidad_solicitada,0)-COALESCE(od.cantidad_despachada,0),0) * COALESCE(od.precio_unitario,0)) AS valor_no_despachado')
                    ->selectRaw('CASE WHEN SUM(COALESCE(od.cantidad_solicitada,0)) > 0 THEN SUM(COALESCE(od.cantidad_solicitada,0) * COALESCE(od.precio_unitario,0)) / SUM(COALESCE(od.cantidad_solicitada,0)) ELSE 0 END AS precio_unitario_promedio')
                    ->groupBy('p.id', 'p.sku', 'p.nombre')->orderByDesc('faltantes')->get();
                $tipoReporte = 'matriz_detalle';
            } else {
                $raw = (clone $base)->when($productoBuscado !== '', fn ($q) => $q->where(function ($w) use ($productoBuscado) { $w->where('p.nombre', 'ILIKE', '%'.$productoBuscado.'%')->orWhere('p.sku', 'ILIKE', '%'.$productoBuscado.'%'); }))
                    ->select('c.id as client_id', 'p.id as product_id', 'p.sku', 'p.nombre as producto')
                    ->selectRaw("COALESCE(NULLIF(c.nombre_comercial, ''), c.razon_social, 'Cliente sin nombre') AS cliente")
                    ->selectRaw('COUNT(DISTINCT o.id) AS pedidos')
                    ->selectRaw('SUM(od.cantidad_solicitada) AS solicitadas')
                    ->selectRaw('SUM(od.cantidad_despachada) AS despachadas')
                    ->selectRaw('SUM(GREATEST(COALESCE(od.cantidad_solicitada,0)-COALESCE(od.cantidad_despachada,0),0)) AS faltantes')
                    ->selectRaw('SUM(COALESCE(od.cantidad_solicitada,0) * COALESCE(od.precio_unitario,0)) AS venta_solicitada')
                    ->selectRaw('SUM(COALESCE(od.cantidad_despachada,0) * COALESCE(od.precio_unitario,0)) AS venta_despachada')
                    ->selectRaw('SUM(GREATEST(COALESCE(od.cantidad_solicitada,0)-COALESCE(od.cantidad_despachada,0),0) * COALESCE(od.precio_unitario,0)) AS valor_no_despachado')
                    ->groupBy('c.id', 'c.nombre_comercial', 'c.razon_social', 'p.id', 'p.sku', 'p.nombre')->get();
                $maximos = $raw->groupBy('client_id')->map(fn ($g) => ['faltantes'=>max(1,(float)$g->max('faltantes')), 'pedidos'=>max(1,(float)$g->max('pedidos'))]);
                $raw = $raw->map(function ($r) use ($maximos) {
                    $m = $maximos->get($r->client_id, ['faltantes'=>1,'pedidos'=>1]);
                    $r->atencion = (float)$r->solicitadas > 0 ? ((float)$r->despachadas/(float)$r->solicitadas)*100 : 0;
                    $v = (float)$r->faltantes > 0 ? ((float)$r->faltantes/$m['faltantes'])*100 : 0;
                    $b = max(0,100-$r->atencion); $f = ((float)$r->pedidos/$m['pedidos'])*100;
                    $r->indice = .40*$v + .35*$b + .25*$f;
                    $r->prioridad = (float)$r->faltantes <= 0 ? 'ATENDIDO' : ($r->indice >= 70 ? 'ALTA' : ($r->indice >= 45 ? 'MEDIA' : 'SEGUIMIENTO'));
                    return $r;
                });
                if (!empty($validated['prioridad'])) $raw = $raw->where('prioridad', $validated['prioridad']);
                $rows = $raw->groupBy('client_id')->map(function ($g) {
                    $first=$g->first(); $sol=(float)$g->sum('solicitadas'); $des=(float)$g->sum('despachadas');
                    $rank=['ATENDIDO'=>0,'SEGUIMIENTO'=>1,'MEDIA'=>2,'ALTA'=>3];
                    return (object)['cliente'=>$first->cliente,'productos'=>$g->count(),'pedidos'=>$g->sum('pedidos'),'solicitadas'=>$sol,'despachadas'=>$des,'faltantes'=>$g->sum('faltantes'),'venta_solicitada'=>$g->sum('venta_solicitada'),'venta_despachada'=>$g->sum('venta_despachada'),'valor_no_despachado'=>$g->sum('valor_no_despachado'),'precio_unitario_promedio'=>$sol>0?($g->sum('venta_solicitada')/$sol):0,'atencion'=>$sol>0?($des/$sol)*100:0,'prioridad'=>$g->pluck('prioridad')->sortByDesc(fn($x)=>$rank[$x]??0)->first(),'indice'=>$g->max('indice')];
                })->sortByDesc('faltantes')->values();
                $cliente = null;
                $tipoReporte = 'matriz';
            }
        } elseif ($vista === 'detalle' && !empty($validated['cliente_detalle'])) {
            $cliente = (clone $base)->where('c.id', (int)$validated['cliente_detalle'])
                ->select('c.id')->selectRaw("COALESCE(NULLIF(c.nombre_comercial, ''), c.razon_social, 'Cliente sin nombre') AS nombre")
                ->groupBy('c.id','c.nombre_comercial','c.razon_social')->first();
            $rows = (clone $base)->where('c.id', (int)$validated['cliente_detalle'])
                ->select('p.sku','p.nombre as producto')->selectRaw('COUNT(DISTINCT o.id) AS pedidos')
                ->selectRaw('SUM(od.cantidad_solicitada) AS solicitadas')->selectRaw('SUM(od.cantidad_despachada) AS despachadas')
                ->selectRaw('SUM(GREATEST(COALESCE(od.cantidad_solicitada,0)-COALESCE(od.cantidad_despachada,0),0)) AS faltantes')
                ->selectRaw('SUM(COALESCE(od.cantidad_solicitada,0) * COALESCE(od.precio_unitario,0)) AS venta_solicitada')
                ->selectRaw('SUM(COALESCE(od.cantidad_despachada,0) * COALESCE(od.precio_unitario,0)) AS venta_despachada')
                ->selectRaw('SUM(GREATEST(COALESCE(od.cantidad_solicitada,0)-COALESCE(od.cantidad_despachada,0),0) * COALESCE(od.precio_unitario,0)) AS valor_no_despachado')
                ->selectRaw('CASE WHEN SUM(COALESCE(od.cantidad_solicitada,0)) > 0 THEN SUM(COALESCE(od.cantidad_solicitada,0) * COALESCE(od.precio_unitario,0)) / SUM(COALESCE(od.cantidad_solicitada,0)) ELSE 0 END AS precio_unitario_promedio')
                ->groupBy('p.id','p.sku','p.nombre')->orderByDesc('solicitadas')->orderBy('p.nombre')->get()
                ->map(function($r){$r->atencion=(float)$r->solicitadas>0?((float)$r->despachadas/(float)$r->solicitadas)*100:0;return $r;});
            $tipoReporte = 'cliente_detalle';
        } else {
            $cliente = null;
            $rows = (clone $base)->select('c.id as client_id')
                ->selectRaw("COALESCE(NULLIF(c.nombre_comercial, ''), c.razon_social, 'Cliente sin nombre') AS cliente")
                ->selectRaw('COUNT(DISTINCT o.id) AS pedidos')->selectRaw('SUM(od.cantidad_solicitada) AS solicitadas')
                ->selectRaw('SUM(od.cantidad_despachada) AS despachadas')
                ->selectRaw('SUM(GREATEST(COALESCE(od.cantidad_solicitada,0)-COALESCE(od.cantidad_despachada,0),0)) AS faltantes')
                ->selectRaw('SUM(COALESCE(od.cantidad_despachada,0) * COALESCE(od.precio_unitario,0)) AS venta_despachada')
                ->selectRaw('SUM(GREATEST(COALESCE(od.cantidad_solicitada,0)-COALESCE(od.cantidad_despachada,0),0) * COALESCE(od.precio_unitario,0)) AS valor_no_despachado')
                ->groupBy('c.id','c.nombre_comercial','c.razon_social')->orderBy('cliente')->get()
                ->map(function($r){$r->atencion=(float)$r->solicitadas>0?((float)$r->despachadas/(float)$r->solicitadas)*100:0;return $r;});
            $tipoReporte = 'clientes';
        }

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('commercial-intelligence.pdf', compact(
            'rows','desde','hasta','titulo','tituloSegmento','tipoReporte','cliente','productoBuscado','tipoCliente'
        ))->setPaper('a4', 'landscape');

        $file = 'inteligencia-comercial-'.now()->format('Ymd-His').'.pdf';
        return $pdf->download($file);
    }



    /**
     * Exporta los resultados de Inteligencia Comercial a un libro Excel real (.xlsx),
     * sin dependencias externas. Respeta los filtros aplicados en pantalla.
     * scope=current exporta la pestaña solicitada; scope=all genera un informe con varias hojas.
     */
    public function exportExcel(Request $request)
    {
        abort_unless(in_array(auth()->user()->role ?? '', ['admin', 'gerencia'], true), 403);

        $scope = $request->query('scope', 'current');
        abort_unless(in_array($scope, ['current', 'all'], true), 422);

        $baseParams = $request->only([
            'desde', 'hasta', 'tipo_cliente', 'cliente', 'cliente_detalle',
            'producto', 'prioridad', 'categoria'
        ]);
        $vistaActual = $request->query('vista', 'matriz');
        abort_unless(in_array($vistaActual, ['matriz', 'clientes', 'detalle', 'productos', 'graficos'], true), 422);

        $obtenerDatos = function (string $vista) use ($baseParams) {
            $subRequest = Request::create(route('commercial-intelligence.index'), 'GET', array_merge($baseParams, ['vista' => $vista]));
            $response = $this->index($subRequest);
            return (object) $response->getData();
        };

        $aFilas = function ($collection, array $columns) {
            return collect($collection ?? [])->map(function ($row) use ($columns) {
                $out = [];
                foreach ($columns as $key => $label) {
                    $out[] = data_get($row, $key);
                }
                return $out;
            })->values()->all();
        };

        $hojas = [];

        if ($scope === 'current') {
            $data = $obtenerDatos($vistaActual);
            if ($vistaActual === 'graficos') { $hojas = array_merge($hojas, $this->excelGraphicSheets($data, $aFilas)); }
            else { $hojas[] = $this->excelSheetForView($vistaActual, $data, $aFilas); }
        } else {
            $dataMatriz = $obtenerDatos('matriz');
            $dataClientes = $obtenerDatos('clientes');
            $dataProductos = $obtenerDatos('productos');
            $dataGraficos = $obtenerDatos('graficos');

            $hojas[] = $this->excelSummarySheet($dataMatriz);
            $hojas[] = $this->excelSheetForView('matriz', $dataMatriz, $aFilas);
            $hojas[] = $this->excelSheetForView('clientes', $dataClientes, $aFilas);
            $hojas[] = $this->excelSheetForView('productos', $dataProductos, $aFilas);
            $hojas = array_merge($hojas, $this->excelGraphicSheets($dataGraficos, $aFilas));

            if (!empty($baseParams['cliente_detalle'])) {
                $dataDetalle = $obtenerDatos('detalle');
                $hojas[] = $this->excelSheetForView('detalle', $dataDetalle, $aFilas);
            }
        }

        // Cada hoja lleva en su encabezado los filtros con los que se generó.
        $filtros = $this->excelFiltersLabel($baseParams);
        foreach ($hojas as $i => $hoja) {
            $hojas[$i]['filtros'] = $filtros;
        }

        $contenido = $this->buildXlsx($hojas);
        $filename = 'inteligencia-comercial-' . ($scope === 'all' ? 'informe-completo-' : 'vista-' . $vistaActual . '-') . now()->format('Ymd-His') . '.xlsx';

        return response($contenido, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Content-Length' => (string) strlen($contenido),
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    /** Texto legible con los filtros aplicados, para el encabezado de cada hoja. */
    private function excelFiltersLabel(array $p): string
    {
        $fecha = function ($d) {
            try { return \Carbon\Carbon::parse($d)->format('d/m/Y'); } catch (\Throwable $e) { return (string) $d; }
        };
        $nombreCliente = function ($id) {
            return DB::table('clients')->where('id', (int) $id)
                ->selectRaw("COALESCE(NULLIF(nombre_comercial, ''), razon_social, 'Cliente sin nombre') AS n")->value('n');
        };

        $partes = [];
        $desde = $p['desde'] ?? null;
        $hasta = $p['hasta'] ?? null;
        $partes[] = ($desde || $hasta)
            ? 'Período: ' . ($desde ? $fecha($desde) : 'inicio') . ' al ' . ($hasta ? $fecha($hasta) : 'hoy')
            : 'Período: todo el histórico';
        $partes[] = 'Tipo de cliente: ' . (!empty($p['tipo_cliente']) ? $p['tipo_cliente'] : 'todos');
        if (!empty($p['cliente'])) { $partes[] = 'Cliente: ' . ($nombreCliente($p['cliente']) ?? $p['cliente']); }
        if (!empty($p['cliente_detalle'])) { $partes[] = 'Cliente (detalle): ' . ($nombreCliente($p['cliente_detalle']) ?? $p['cliente_detalle']); }
        if (!empty($p['producto'])) { $partes[] = 'Producto: ' . $p['producto']; }
        if (!empty($p['categoria'])) { $partes[] = 'Categoría: ' . $p['categoria']; }
        if (!empty($p['prioridad'])) { $partes[] = 'Prioridad: ' . $p['prioridad']; }

        return implode('  ·  ', $partes);
    }

    /** Hoja de resumen con los indicadores generales (solo en el informe completo). */
    private function excelSummarySheet($data): array
    {
        $t = $data->totales ?? null;
        $sol = (float) ($t->solicitadas ?? 0);
        $des = (float) ($t->despachadas ?? 0);
        $vs = (float) ($t->venta_solicitada ?? 0);
        $nd = (float) ($t->valor_no_despachado ?? 0);

        $fila = fn ($label, $valor, $estilo) => [$label, ['v' => $valor, 's' => $estilo]];

        return [
            'name' => 'Resumen',
            'title' => 'Inteligencia Comercial · Resumen general',
            'keys' => ['indicador', 'valor'],
            'headers' => ['Indicador', 'Valor'],
            'rows' => [
                $fila('Pedidos', (float) ($t->pedidos ?? 0), 'int'),
                $fila('Unidades solicitadas', $sol, 'int'),
                $fila('Unidades despachadas', $des, 'int'),
                $fila('Unidades no despachadas', (float) ($t->faltantes ?? 0), 'int'),
                $fila('Precio unitario promedio (S/)', $sol > 0 ? $vs / $sol : 0, 'money'),
                $fila('Venta solicitada (S/)', $vs, 'money'),
                $fila('Venta despachada (S/)', (float) ($t->venta_despachada ?? 0), 'money'),
                $fila('Valor no despachado (S/)', $nd, 'money'),
                $fila('Cumplimiento de despacho (%)', $sol > 0 ? ($des / $sol) * 100 : 0, 'pct'),
                $fila('Pérdida comercial (%)', $vs > 0 ? ($nd / $vs) * 100 : 0, 'pct'),
            ],
            'totals' => false,
            'filter' => false,
        ];
    }

    private function excelGraphicSheets($data, callable $aFilas): array
    {
        $sets = [
            ['Ventas por tipo', $data->ventasPorTipo, [
                'tipo'=>'Tipo de cliente', 'venta_solicitada'=>'Venta solicitada (S/)',
                'venta_despachada'=>'Venta despachada (S/)', 'valor_no_despachado'=>'Valor no despachado (S/)'], true],
            ['Ventas por categoria', $data->ventasPorCategoria, [
                'categoria'=>'Categoría', 'venta_solicitada'=>'Venta solicitada (S/)'], true],
            ['Evolucion semanal', $data->evolucionSemanal, [
                'semana'=>'Semana', 'venta_solicitada'=>'Venta solicitada (S/)',
                'venta_despachada'=>'Venta despachada (S/)', 'valor_no_despachado'=>'Valor no despachado (S/)'], true],
            ['Productos dispersion', $data->productosScatter, [
                'sku'=>'SKU', 'producto'=>'Producto', 'solicitadas'=>'Unidades solicitadas',
                'despachadas'=>'Unidades despachadas', 'venta_solicitada'=>'Venta solicitada (S/)',
                'cumplimiento'=>'Cumplimiento (%)', 'valor_no_despachado'=>'Valor no despachado (S/)'], true],
            ['Pareto productos', $data->paretoProductos, [
                'sku'=>'SKU', 'producto'=>'Producto', 'venta_solicitada'=>'Venta solicitada (S/)',
                'porcentaje_acumulado'=>'Porcentaje acumulado (%)'], false],
            ['Productos mayor perdida', $data->topProductosPerdida, [
                'sku'=>'SKU', 'producto'=>'Producto', 'valor_no_despachado'=>'Valor no despachado (S/)'], true],
        ];

        $out = [];
        foreach ($sets as [$name, $collection, $columns, $totals]) {
            $out[] = [
                'name' => $name,
                'title' => 'Inteligencia Comercial · Gráficos · ' . $name,
                'keys' => array_keys($columns),
                'headers' => array_values($columns),
                'rows' => $aFilas($collection, $columns),
                'totals' => $totals,
            ];
        }
        return $out;
    }

    private function excelSheetForView(string $vista, $data, callable $aFilas): array
    {
        $title = null;
        $sumPedidos = false;

        switch ($vista) {
            case 'matriz':
                if (!empty($data->validated['cliente'])) {
                    $cols = [
                        'sku' => 'SKU', 'producto' => 'Producto', 'pedidos' => 'Pedidos',
                        'solicitadas' => 'Unidades solicitadas', 'despachadas' => 'Unidades despachadas',
                        'faltantes' => 'Unidades no despachadas', 'precio_unitario_promedio' => 'Precio unitario promedio',
                        'venta_solicitada' => 'Venta solicitada (S/)', 'venta_despachada' => 'Venta despachada (S/)',
                        'valor_no_despachado' => 'Valor no despachado (S/)', 'atencion' => 'Cumplimiento (%)',
                        'unidades_no_despachadas_pct' => '% unidades no despachadas', 'perdida_comercial_pct' => '% pérdida comercial',
                        'prioridad' => 'Prioridad', 'indice' => 'Índice de prioridad',
                    ];
                    $rows = $aFilas($data->matrix, $cols);
                    $name = 'Matriz detalle';
                    $nombre = DB::table('clients')->where('id', (int) $data->validated['cliente'])
                        ->selectRaw("COALESCE(NULLIF(nombre_comercial, ''), razon_social, 'Cliente sin nombre') AS n")->value('n');
                    $title = 'Matriz de prioridad · Productos de ' . ($nombre ?? 'cliente seleccionado');
                } else {
                    $cols = [
                        'cliente' => 'Cliente', 'productos' => 'Productos', 'solicitadas' => 'Unidades solicitadas',
                        'despachadas' => 'Unidades despachadas', 'faltantes' => 'Unidades no despachadas',
                        'precio_unitario_promedio' => 'Precio unitario promedio (S/)',
                        'venta_solicitada' => 'Venta solicitada (S/)', 'venta_despachada' => 'Venta despachada (S/)',
                        'valor_no_despachado' => 'Valor no despachado (S/)', 'atencion' => 'Cumplimiento (%)',
                        'unidades_no_despachadas_pct' => '% unidades no despachadas', 'perdida_comercial_pct' => '% pérdida comercial',
                        'prioridad' => 'Prioridad', 'indice' => 'Índice de prioridad',
                    ];
                    $rows = $aFilas($data->matrixClientes, $cols);
                    $name = 'Matriz prioridad';
                    $title = 'Matriz de prioridad por cliente';
                }
                break;

            case 'clientes':
                $cols = [
                    'cliente' => 'Cliente', 'pedidos' => 'Pedidos', 'solicitadas' => 'Unidades solicitadas',
                    'despachadas' => 'Unidades despachadas', 'faltantes' => 'Unidades no despachadas',
                    'precio_unitario_promedio' => 'Precio unitario promedio (S/)',
                    'venta_solicitada' => 'Venta solicitada (S/)', 'venta_despachada' => 'Venta despachada (S/)',
                    'valor_no_despachado' => 'Valor no despachado (S/)', 'atencion' => 'Cumplimiento (%)',
                    'unidades_no_despachadas_pct' => '% unidades no despachadas', 'perdida_comercial_pct' => '% pérdida comercial',
                ];
                $rows = $aFilas($data->resumenClientes, $cols);
                $name = 'Analisis clientes';
                $title = 'Análisis por cliente';
                $sumPedidos = true;
                break;

            case 'detalle':
                $cols = [
                    'sku' => 'SKU', 'producto' => 'Producto', 'pedidos' => 'Pedidos',
                    'solicitadas' => 'Unidades solicitadas', 'despachadas' => 'Unidades despachadas',
                    'faltantes' => 'Unidades no despachadas', 'precio_unitario_promedio' => 'Precio unitario promedio',
                    'venta_solicitada' => 'Venta solicitada (S/)', 'venta_despachada' => 'Venta despachada (S/)',
                    'valor_no_despachado' => 'Valor no despachado (S/)', 'atencion' => 'Cumplimiento (%)',
                    'unidades_no_despachadas_pct' => '% unidades no despachadas', 'perdida_comercial_pct' => '% pérdida comercial',
                ];
                $rows = $aFilas($data->productosCliente, $cols);
                $name = 'Detalle cliente';
                $nombre = data_get($data, 'clienteDetalle.nombre');
                $title = 'Análisis por cliente · Detalle de productos' . ($nombre ? ' de ' . $nombre : '');
                break;

            case 'productos':
                $cols = [
                    'sku' => 'SKU', 'producto' => 'Producto', 'categoria' => 'Categoría', 'pedidos' => 'Pedidos',
                    'solicitadas' => 'Unidades solicitadas', 'despachadas' => 'Unidades despachadas',
                    'faltantes' => 'Unidades no despachadas', 'precio_unitario_promedio' => 'Precio unitario promedio',
                    'venta_solicitada' => 'Venta solicitada (S/)', 'venta_despachada' => 'Venta despachada (S/)',
                    'valor_no_despachado' => 'Valor no despachado (S/)', 'atencion' => 'Cumplimiento (%)',
                    'unidades_no_despachadas_pct' => '% unidades no despachadas', 'perdida_comercial_pct' => '% pérdida comercial',
                ];
                $rows = $aFilas($data->productosRanking, $cols);
                $name = 'Analisis productos';
                $title = 'Análisis por producto';
                break;

            case 'graficos':
                $cols = [
                    'producto' => 'Producto', 'sku' => 'SKU', 'solicitadas' => 'Unidades solicitadas',
                    'despachadas' => 'Unidades despachadas', 'venta_solicitada' => 'Venta solicitada (S/)',
                    'cumplimiento' => 'Cumplimiento (%)', 'valor_no_despachado' => 'Valor no despachado (S/)',
                ];
                $rows = $aFilas($data->productosScatter, $cols);
                $name = 'Datos graficos';
                $title = 'Gráficos · Datos de productos';
                break;

            default:
                $cols = ['informacion' => 'Información'];
                $rows = [];
                $name = 'Datos';
        }

        return [
            'name' => $name,
            'title' => 'Inteligencia Comercial · ' . ($title ?? $name),
            'keys' => array_keys($cols),
            'headers' => array_values($cols),
            'rows' => $rows,
            'totals' => true,
            'sum_pedidos' => $sumPedidos,
        ];
    }

    /* ------------------------------------------------------------------ */
    /*  Generador XLSX (sin librerías): XML de hoja de cálculo + ZIP         */
    /* ------------------------------------------------------------------ */

    private function xmlSafe($value): string
    {
        $s = (string) ($value ?? '');
        $s = preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}]/u', '', $s) ?? '';
        return htmlspecialchars($s, ENT_XML1 | ENT_COMPAT, 'UTF-8');
    }

    private function xlsxCol(int $n): string
    {
        $s = '';
        while ($n > 0) { $m = ($n - 1) % 26; $s = chr(65 + $m) . $s; $n = intdiv($n - 1, 26); }
        return $s;
    }

    private function xlsxNum($v): string
    {
        $s = rtrim(rtrim(sprintf('%.6F', (float) $v), '0'), '.');
        return ($s === '' || $s === '-') ? '0' : $s;
    }

    /** Estilo de celda según la columna (por nombre de campo). */
    private function xlsxColumnKind(string $key): string
    {
        if (in_array($key, ['sku', 'producto', 'cliente', 'categoria', 'tipo', 'indicador', 'informacion'], true)) return 'text';
        if ($key === 'prioridad') return 'prioridad';
        if ($key === 'semana') return 'date';
        if (str_contains($key, 'venta') || str_contains($key, 'valor') || str_contains($key, 'precio')) return 'money';
        if (str_contains($key, 'pct') || in_array($key, ['atencion', 'cumplimiento', 'porcentaje_acumulado'], true)) return 'pct';
        if ($key === 'indice') return 'dec';
        return 'int';
    }

    private function buildXlsx(array $sheets): string
    {
        // Índices de estilo (cellXfs) definidos en styles.xml más abajo.
        $S = ['default'=>0,'title'=>1,'sub'=>2,'header'=>3,'text'=>4,'int'=>5,'money'=>6,'pct'=>7,'dec'=>8,'date'=>9,
              'tot_label'=>10,'tot_int'=>11,'tot_money'=>12,'tot_blank'=>13,'tot_pct'=>14,'kpi_label'=>15,'prioridad'=>4];

        $sheetXmls = []; $names = []; $definedNames = '';
        $usados = [];

        foreach (array_values($sheets) as $idx => $sheet) {
            $keys = $sheet['keys'];
            $headers = $sheet['headers'];
            $rows = $sheet['rows'];
            $nCols = max(1, count($keys));
            $lastCol = $this->xlsxCol($nCols);
            $hdrRow = 5; $first = 6;
            $nRows = count($rows);
            $last = $nRows > 0 ? $first + $nRows - 1 : $first;
            $kinds = array_map(fn ($k) => $this->xlsxColumnKind($k), $keys);

            // Nombre de hoja válido (máx. 31, sin caracteres prohibidos y sin duplicados).
            $base = mb_substr(preg_replace('/[\\\\\/\?\*\[\]:]/u', ' ', $sheet['name']), 0, 31);
            $nombre = $base; $c = 2;
            while (in_array(mb_strtolower($nombre), $usados, true)) { $suf = ' ' . $c++; $nombre = mb_substr($base, 0, 31 - mb_strlen($suf)) . $suf; }
            $usados[] = mb_strtolower($nombre);
            $names[] = $nombre;

            // Anchos de columna.
            $widths = [];
            foreach ($keys as $i => $k) {
                $maxLen = 0;
                foreach ($rows as $r) {
                    $v = is_array($r[$i] ?? null) ? ($r[$i]['v'] ?? '') : ($r[$i] ?? '');
                    $maxLen = max($maxLen, mb_strlen((string) $v));
                }
                $palabra = 0;
                foreach (preg_split('/\s+/u', (string) ($headers[$i] ?? '')) as $w) { $palabra = max($palabra, mb_strlen($w)); }
                $w = match ($kinds[$i]) {
                    'money' => 17, 'int' => 14, 'pct' => 15, 'dec' => 13, 'date' => 13,
                    'prioridad' => 15,
                    default => min(46, max(14, $maxLen + 3)),
                };
                $widths[$i] = max($w, $palabra + 3);
            }

            $x = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
            $x .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">';
            $x .= '<sheetPr><pageSetUpPr fitToPage="1"/></sheetPr>';
            $x .= '<dimension ref="A1:' . $lastCol . ($last + 1) . '"/>';
            $x .= '<sheetViews><sheetView workbookViewId="0"' . ($idx === 0 ? ' tabSelected="1"' : '') . ' showGridLines="0">';
            $x .= '<pane ySplit="' . $hdrRow . '" topLeftCell="A' . $first . '" activePane="bottomLeft" state="frozen"/><selection pane="bottomLeft" activeCell="A' . $first . '" sqref="A' . $first . '"/>';
            $x .= '</sheetView></sheetViews>';
            $x .= '<sheetFormatPr defaultRowHeight="15"/>';
            $x .= '<cols>';
            foreach ($widths as $i => $w) { $x .= '<col min="' . ($i + 1) . '" max="' . ($i + 1) . '" width="' . $w . '" customWidth="1"/>'; }
            $x .= '</cols><sheetData>';

            // Encabezado del informe.
            $x .= '<row r="1" ht="24" customHeight="1"><c r="A1" s="' . $S['title'] . '" t="inlineStr"><is><t xml:space="preserve">' . $this->xmlSafe($sheet['title'] ?? $sheet['name']) . '</t></is></c></row>';
            $x .= '<row r="2"><c r="A2" s="' . $S['sub'] . '" t="inlineStr"><is><t xml:space="preserve">' . $this->xmlSafe('Filtros aplicados:  ' . ($sheet['filtros'] ?? '')) . '</t></is></c></row>';
            $x .= '<row r="3"><c r="A3" s="' . $S['sub'] . '" t="inlineStr"><is><t xml:space="preserve">' . $this->xmlSafe('Generado el ' . now()->format('d/m/Y H:i') . '  ·  Montos en soles (S/)') . '</t></is></c></row>';

            // Cabecera de la tabla.
            $x .= '<row r="' . $hdrRow . '" ht="34" customHeight="1">';
            foreach ($headers as $i => $h) {
                $x .= '<c r="' . $this->xlsxCol($i + 1) . $hdrRow . '" s="' . $S['header'] . '" t="inlineStr"><is><t xml:space="preserve">' . $this->xmlSafe($h) . '</t></is></c>';
            }
            $x .= '</row>';

            // Datos.
            $sumas = array_fill(0, $nCols, 0.0);
            if ($nRows === 0) {
                $x .= '<row r="' . $first . '"><c r="A' . $first . '" s="' . $S['sub'] . '" t="inlineStr"><is><t>Sin datos para los filtros aplicados.</t></is></c></row>';
            }
            foreach ($rows as $ri => $r) {
                $rn = $first + $ri;
                $x .= '<row r="' . $rn . '">';
                for ($i = 0; $i < $nCols; $i++) {
                    $ref = $this->xlsxCol($i + 1) . $rn;
                    $cell = $r[$i] ?? null;
                    $kind = $kinds[$i];
                    if (is_array($cell) && array_key_exists('v', $cell)) { $kind = $cell['s'] ?? $kind; $cell = $cell['v']; }
                    $style = $S[$kind] ?? $S['text'];

                    if ($cell === null || $cell === '') {
                        $x .= '<c r="' . $ref . '" s="' . $style . '"/>';
                    } elseif ($kind === 'date') {
                        try {
                            $ts = \Carbon\Carbon::parse($cell)->startOfDay();
                            $serial = (int) floor(($ts->getTimestamp() + $ts->getOffset()) / 86400) + 25569;
                            $x .= '<c r="' . $ref . '" s="' . $style . '"><v>' . $serial . '</v></c>';
                        } catch (\Throwable $e) {
                            $x .= '<c r="' . $ref . '" s="' . $S['text'] . '" t="inlineStr"><is><t xml:space="preserve">' . $this->xmlSafe($cell) . '</t></is></c>';
                        }
                    } elseif (in_array($kind, ['text', 'prioridad'], true) || !is_numeric($cell)) {
                        $x .= '<c r="' . $ref . '" s="' . ($kind === 'text' || $kind === 'prioridad' ? $style : $S['text']) . '" t="inlineStr"><is><t xml:space="preserve">' . $this->xmlSafe($cell) . '</t></is></c>';
                    } else {
                        $x .= '<c r="' . $ref . '" s="' . $style . '"><v>' . $this->xlsxNum($cell) . '</v></c>';
                        $sumas[$i] += (float) $cell;
                    }
                }
                $x .= '</row>';
            }

            // Fila de totales con SUBTOTAL (respeta los filtros de Excel).
            $totalRow = null;
            $idxDe = fn ($k) => array_search($k, $keys, true);
            if (($sheet['totals'] ?? false) && $nRows > 0) {
                $totalRow = $last + 1;
                $sumKeys = ['solicitadas','despachadas','faltantes','venta_solicitada','venta_despachada','valor_no_despachado'];
                if (!empty($sheet['sum_pedidos'])) $sumKeys[] = 'pedidos';
                $ratio = [ // columna % => [numerador, denominador]
                    'atencion' => ['despachadas', 'solicitadas'],
                    'cumplimiento' => ['despachadas', 'solicitadas'],
                    'unidades_no_despachadas_pct' => ['faltantes', 'solicitadas'],
                    'perdida_comercial_pct' => ['valor_no_despachado', 'venta_solicitada'],
                ];
                $x .= '<row r="' . $totalRow . '">';
                for ($i = 0; $i < $nCols; $i++) {
                    $k = $keys[$i]; $col = $this->xlsxCol($i + 1); $ref = $col . $totalRow;
                    if ($i === 0) {
                        $x .= '<c r="' . $ref . '" s="' . $S['tot_label'] . '" t="inlineStr"><is><t>TOTAL</t></is></c>';
                    } elseif (in_array($k, $sumKeys, true)) {
                        $st = $kinds[$i] === 'money' ? $S['tot_money'] : $S['tot_int'];
                        $x .= '<c r="' . $ref . '" s="' . $st . '"><f>SUBTOTAL(109,' . $col . $first . ':' . $col . $last . ')</f><v>' . $this->xlsxNum($sumas[$i]) . '</v></c>';
                    } elseif (isset($ratio[$k]) && ($n = $idxDe($ratio[$k][0])) !== false && ($d = $idxDe($ratio[$k][1])) !== false) {
                        $nc = $this->xlsxCol($n + 1) . $totalRow; $dc = $this->xlsxCol($d + 1) . $totalRow;
                        $val = $sumas[$d] > 0 ? ($sumas[$n] / $sumas[$d]) * 100 : 0;
                        $x .= '<c r="' . $ref . '" s="' . $S['tot_pct'] . '"><f>IF(' . $dc . '=0,0,' . $nc . '/' . $dc . '*100)</f><v>' . $this->xlsxNum($val) . '</v></c>';
                    } else {
                        $x .= '<c r="' . $ref . '" s="' . $S['tot_blank'] . '"/>';
                    }
                }
                $x .= '</row>';
            }
            $x .= '</sheetData>';

            // Filtro automático sobre la tabla.
            $usaFiltro = ($sheet['filter'] ?? true) && $nRows > 0;
            if ($usaFiltro) {
                $x .= '<autoFilter ref="A' . $hdrRow . ':' . $lastCol . $last . '"/>';
                $definedNames .= '<definedName name="_xlnm._FilterDatabase" localSheetId="' . $idx . '" hidden="1">\'' . str_replace("'", "''", $nombre) . '\'!$A$' . $hdrRow . ':$' . $lastCol . '$' . $last . '</definedName>';
            }
            $definedNames .= '<definedName name="_xlnm.Print_Titles" localSheetId="' . $idx . '">\'' . str_replace("'", "''", $nombre) . '\'!$' . $hdrRow . ':$' . $hdrRow . '</definedName>';

            // Colores condicionales: prioridad y cumplimiento (mismos umbrales que la pantalla).
            $prio = 1;
            if ($nRows > 0) {
                foreach ($keys as $i => $k) {
                    $rng = $this->xlsxCol($i + 1) . $first . ':' . $this->xlsxCol($i + 1) . $last;
                    if ($k === 'prioridad') {
                        $x .= '<conditionalFormatting sqref="' . $rng . '">';
                        foreach (['ALTA' => 0, 'MEDIA' => 1, 'SEGUIMIENTO' => 2, 'ATENDIDO' => 3] as $txt => $dxf) {
                            $x .= '<cfRule type="cellIs" dxfId="' . $dxf . '" priority="' . $prio++ . '" operator="equal"><formula>"' . $txt . '"</formula></cfRule>';
                        }
                        $x .= '</conditionalFormatting>';
                    } elseif (in_array($k, ['atencion', 'cumplimiento'], true)) {
                        $x .= '<conditionalFormatting sqref="' . $rng . '">';
                        $x .= '<cfRule type="cellIs" dxfId="0" priority="' . $prio++ . '" stopIfTrue="1" operator="lessThan"><formula>80</formula></cfRule>';
                        $x .= '<cfRule type="cellIs" dxfId="1" priority="' . $prio++ . '" stopIfTrue="1" operator="lessThan"><formula>95</formula></cfRule>';
                        $x .= '<cfRule type="cellIs" dxfId="3" priority="' . $prio++ . '" operator="greaterThanOrEqual"><formula>95</formula></cfRule>';
                        $x .= '</conditionalFormatting>';
                    }
                }
            }

            $x .= '<pageMargins left="0.4" right="0.4" top="0.6" bottom="0.6" header="0.3" footer="0.3"/>';
            $x .= '<pageSetup paperSize="9" orientation="landscape" fitToWidth="1" fitToHeight="0"/>';
            $x .= '<headerFooter><oddFooter>&amp;LInteligencia Comercial&amp;CPágina &amp;P de &amp;N&amp;R&amp;D</oddFooter></headerFooter>';
            $x .= '</worksheet>';
            $sheetXmls[] = $x;
        }

        // ---------------- styles.xml ----------------
        $bd = '<left style="thin"><color rgb="FFDFE6EF"/></left><right style="thin"><color rgb="FFDFE6EF"/></right><top style="thin"><color rgb="FFDFE6EF"/></top><bottom style="thin"><color rgb="FFDFE6EF"/></bottom><diagonal/>';
        $bdTot = '<left style="thin"><color rgb="FFDFE6EF"/></left><right style="thin"><color rgb="FFDFE6EF"/></right><top style="medium"><color rgb="FF1E3A5F"/></top><bottom style="thin"><color rgb="FFDFE6EF"/></bottom><diagonal/>';
        $xf = fn ($numFmt, $font, $fill, $border, $align = '') => '<xf numFmtId="' . $numFmt . '" fontId="' . $font . '" fillId="' . $fill . '" borderId="' . $border . '" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1"' . ($align ? ' applyAlignment="1">' . $align . '</xf>' : '/>');
        $vc = '<alignment vertical="center"/>';
        $styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $styles .= '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">';
        $styles .= '<numFmts count="2"><numFmt numFmtId="164" formatCode="0.00&quot;%&quot;"/><numFmt numFmtId="165" formatCode="dd/mm/yyyy"/></numFmts>';
        $styles .= '<fonts count="5">'
            . '<font><sz val="10"/><color rgb="FF172033"/><name val="Calibri"/><family val="2"/></font>'
            . '<font><b/><sz val="14"/><color rgb="FF1E3A5F"/><name val="Calibri"/><family val="2"/></font>'
            . '<font><sz val="9"/><color rgb="FF64748B"/><name val="Calibri"/><family val="2"/></font>'
            . '<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/><family val="2"/></font>'
            . '<font><b/><sz val="10"/><color rgb="FF1E3A5F"/><name val="Calibri"/><family val="2"/></font>'
            . '</fonts>';
        $styles .= '<fills count="4"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF1E3A5F"/><bgColor indexed="64"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFF1F5F9"/><bgColor indexed="64"/></patternFill></fill></fills>';
        $styles .= '<borders count="3"><border><left/><right/><top/><bottom/><diagonal/></border><border>' . $bd . '</border><border>' . $bdTot . '</border></borders>';
        $styles .= '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>';
        $styles .= '<cellXfs count="16">'
            . $xf(0, 0, 0, 0)                                                                   // 0 default
            . $xf(0, 1, 0, 0, '<alignment vertical="center"/>')                                  // 1 title
            . $xf(0, 2, 0, 0)                                                                   // 2 sub
            . $xf(0, 3, 2, 1, '<alignment horizontal="center" vertical="center" wrapText="1"/>') // 3 header
            . $xf(0, 0, 0, 1, $vc)                                                              // 4 text
            . $xf(3, 0, 0, 1, $vc)                                                              // 5 int  #,##0
            . $xf(4, 0, 0, 1, $vc)                                                              // 6 money #,##0.00
            . $xf(164, 0, 0, 1, $vc)                                                            // 7 pct  0.00"%"
            . $xf(2, 0, 0, 1, $vc)                                                              // 8 dec  0.00
            . $xf(165, 0, 0, 1, '<alignment horizontal="left" vertical="center"/>')             // 9 date
            . $xf(0, 4, 3, 2, $vc)                                                              // 10 total label
            . $xf(3, 4, 3, 2, $vc)                                                              // 11 total int
            . $xf(4, 4, 3, 2, $vc)                                                              // 12 total money
            . $xf(0, 4, 3, 2, $vc)                                                              // 13 total blank
            . $xf(164, 4, 3, 2, $vc)                                                            // 14 total pct
            . $xf(0, 4, 3, 1, $vc)                                                              // 15 kpi label
            . '</cellXfs>';
        $styles .= '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>';
        $dxf = fn ($font, $bg) => '<dxf><font><color rgb="FF' . $font . '"/></font><fill><patternFill><bgColor rgb="FF' . $bg . '"/></patternFill></fill></dxf>';
        $styles .= '<dxfs count="4">' . $dxf('B91C1C', 'FEE2E2') . $dxf('92400E', 'FEF3C7') . $dxf('1D4ED8', 'DBEAFE') . $dxf('15803D', 'DCFCE7') . '</dxfs>';
        $styles .= '</styleSheet>';

        // ---------------- workbook / rels / content types ----------------
        $n = count($sheetXmls);
        $wb = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $wb .= '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">';
        $wb .= '<bookViews><workbookView xWindow="0" yWindow="0" windowWidth="24000" windowHeight="12000" activeTab="0"/></bookViews><sheets>';
        foreach ($names as $i => $nm) { $wb .= '<sheet name="' . $this->xmlSafe($nm) . '" sheetId="' . ($i + 1) . '" r:id="rId' . ($i + 1) . '"/>'; }
        $wb .= '</sheets>';
        if ($definedNames !== '') $wb .= '<definedNames>' . $definedNames . '</definedNames>';
        $wb .= '<calcPr calcId="191029" fullCalcOnLoad="1"/></workbook>';

        $wbRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n" . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
        for ($i = 1; $i <= $n; $i++) { $wbRels .= '<Relationship Id="rId' . $i . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $i . '.xml"/>'; }
        $wbRels .= '<Relationship Id="rId' . ($n + 1) . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>';

        $ct = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n" . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>';
        for ($i = 1; $i <= $n; $i++) { $ct .= '<Override PartName="/xl/worksheets/sheet' . $i . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'; }
        $ct .= '</Types>';

        $rootRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n" . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>';

        $files = ['[Content_Types].xml' => $ct, '_rels/.rels' => $rootRels, 'xl/workbook.xml' => $wb, 'xl/_rels/workbook.xml.rels' => $wbRels, 'xl/styles.xml' => $styles];
        foreach ($sheetXmls as $i => $sx) { $files['xl/worksheets/sheet' . ($i + 1) . '.xml'] = $sx; }

        return $this->zipStore($files);
    }

    /** Empaqueta archivos en un ZIP sin compresión (método "store"); suficiente para un .xlsx. */
    private function zipStore(array $files): string
    {
        $now = now();
        $time = ($now->hour << 11) | ($now->minute << 5) | intdiv($now->second, 2);
        $date = (($now->year - 1980) << 9) | ($now->month << 5) | $now->day;
        $data = ''; $central = ''; $offset = 0; $count = 0;

        foreach ($files as $name => $content) {
            $crc = crc32($content);
            $size = strlen($content);
            $nameLen = strlen($name);
            $local = pack('VvvvvvVVVvv', 0x04034b50, 20, 0x0800, 0, $time, $date, $crc, $size, $size, $nameLen, 0) . $name;
            $data .= $local . $content;
            $central .= pack('VvvvvvvVVVvvvvvVV', 0x02014b50, 20, 20, 0x0800, 0, $time, $date, $crc, $size, $size, $nameLen, 0, 0, 0, 0, 0, $offset) . $name;
            $offset += strlen($local) + $size;
            $count++;
        }

        return $data . $central . pack('VvvvvVVv', 0x06054b50, 0, 0, $count, $count, strlen($central), $offset, 0);
    }

}
