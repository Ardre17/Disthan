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

}
