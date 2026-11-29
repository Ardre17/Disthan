@extends('layouts.app')

@section('content')
<style>
.ci{--navy:#1e3a5f;--blue:#1d7ff2;--line:#dfe6ef;--muted:#64748b;--text:#172033;background:#f1f4f8;padding:20px;color:var(--text);font-family:'Segoe UI',Arial,sans-serif;min-height:100vh}
.ci *{box-sizing:border-box}.ci-head{background:var(--navy);color:#fff;border-radius:12px;padding:18px 22px;display:flex;align-items:center;justify-content:space-between;gap:14px;margin-bottom:14px}.ci-head h1{font-size:21px;margin:0 0 4px;font-weight:800}.ci-head p{margin:0;color:#d5e2f0;font-size:12px}.ci-tag{font-size:10px;background:#294d75;padding:7px 10px;border-radius:7px;white-space:nowrap}
.ci-filters{background:#fff;border:1px solid var(--line);border-radius:12px;padding:13px;margin-bottom:12px;display:flex;gap:10px;align-items:end;flex-wrap:wrap}.ci-field{display:flex;flex-direction:column;gap:5px;min-width:145px}.ci-field label{font-size:10px;text-transform:uppercase;letter-spacing:.05em;font-weight:800;color:var(--muted)}.ci-field input,.ci-field select{height:36px;border:1px solid #cbd5e1;border-radius:7px;padding:0 9px;font:inherit;font-size:12px;min-width:145px;background:#fff;color:#172033}.ci-field.product-field{min-width:230px;flex:1}.ci-field.product-field input{width:100%}.ci-btn{height:36px;padding:0 14px;border:0;border-radius:7px;background:var(--blue);color:#fff;font-weight:700;font-size:12px;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;justify-content:center}.ci-btn.light{background:#f1f5f9;color:#1e40af;border:1px solid #cbd5e1}
.ci-tabs{display:flex;gap:7px;margin:0 0 14px;border-bottom:1px solid #d8e0ea}.ci-tab{padding:10px 16px;background:#e7edf5;color:#52647a;text-decoration:none;font-size:12px;font-weight:800;border-radius:8px 8px 0 0;border:1px solid transparent}.ci-tab.active{background:#fff;color:#1d4ed8;border-color:var(--line);border-bottom-color:#fff;margin-bottom:-1px}
.ci-kpis{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:11px;margin-bottom:14px}.ci-kpi{background:#fff;border:1px solid var(--line);border-radius:12px;padding:14px 15px;min-width:0}.ci-kpi small{display:block;color:var(--muted);font-size:10px;font-weight:800;text-transform:uppercase}.ci-kpi strong{display:block;font-size:24px;line-height:1.25;margin:5px 0 2px;font-weight:800;font-variant-numeric:tabular-nums}.ci-kpi span{font-size:10px;color:#94a3b8}
.ci-grid{display:grid;grid-template-columns:minmax(0,1.25fr) minmax(300px,.75fr);gap:14px;margin-bottom:14px}.ci-card{background:#fff;border:1px solid var(--line);border-radius:12px;padding:15px;min-width:0;margin-bottom:14px}.ci-card h2{font-size:14px;margin:0 0 12px;color:var(--navy);font-weight:800}.ci-sub{font-size:11px;color:var(--muted);font-weight:500;margin-left:5px}.ci-table-wrap{width:100%;overflow-x:auto}.ci-table{border-collapse:collapse;width:100%;font-size:11.5px;white-space:nowrap;table-layout:auto}.ci-table th{text-align:left;padding:10px 9px;background:#f8fafc;color:#475569;font-size:10px;text-transform:uppercase;letter-spacing:.025em;border-bottom:1px solid var(--line);vertical-align:middle}.ci-table td{padding:10px 9px;border-bottom:1px solid #eef2f7;vertical-align:middle}.ci-table th.ci-num{text-align:right}.ci-table td.ci-num{text-align:right;font-variant-numeric:tabular-nums;font-family:Consolas,monospace}.ci-table tbody tr:hover{background:#f8fbff}.ci-table tr:last-child td{border-bottom:0}.ci-table--summary{min-width:1450px}.ci-table--detail{min-width:1350px}.ci-table--summary th:first-child,.ci-table--summary td:first-child{min-width:220px;white-space:normal}.ci-table--detail th:nth-child(2),.ci-table--detail td:nth-child(2){min-width:230px;white-space:normal}.ci-table .ci-action-cell{text-align:center;white-space:nowrap}.ci-money{font-weight:700;color:#0f766e}.ci-money-loss{font-weight:700;color:#b45309}.ci-table tfoot th,.ci-table tfoot td{background:#f1f5f9;border-top:2px solid #cbd5e1;font-weight:900}
.ci-pill{display:inline-flex;padding:4px 8px;border-radius:6px;font-size:9px;font-weight:900;white-space:nowrap}.p-alta{background:#fee2e2;color:#b91c1c}.p-media{background:#fef3c7;color:#92400e}.p-seguimiento{background:#dbeafe;color:#1d4ed8}.p-atendido{background:#dcfce7;color:#15803d}
.ci-bars{display:flex;flex-direction:column;gap:12px}.ci-bar-row{display:grid;grid-template-columns:minmax(120px,145px) minmax(60px,1fr) 65px;gap:9px;align-items:center;font-size:11px}.ci-bar-track{height:9px;border-radius:99px;background:#edf2f7;overflow:hidden}.ci-bar-fill{height:100%;border-radius:99px;background:#1d7ff2}.ci-legend{display:flex;gap:12px;flex-wrap:wrap;margin:5px 0 8px;font-size:10px;color:var(--muted)}.ci-dot{display:inline-block;width:8px;height:8px;border-radius:3px;margin-right:4px}.ci-empty{text-align:center;color:#94a3b8;padding:22px;font-size:12px}.ci-foot{font-size:10px;color:#64748b;line-height:1.5;margin-top:12px}.ci-link{color:#1d4ed8;text-decoration:none;font-weight:800}.ci-link:hover{text-decoration:underline}.ci-back{display:inline-flex;margin-bottom:10px;color:#1d4ed8;text-decoration:none;font-size:12px;font-weight:800}.ci-detail-head{display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap}
@media(max-width:1100px){.ci-kpis{grid-template-columns:repeat(3,minmax(0,1fr))}.ci-grid{grid-template-columns:1fr}}@media(max-width:650px){.ci{padding:10px}.ci-head{align-items:flex-start;flex-direction:column}.ci-kpis{grid-template-columns:1fr 1fr}.ci-kpi strong{font-size:20px}.ci-field{flex:1;min-width:calc(50% - 8px)}.ci-field input,.ci-field select{width:100%;min-width:0}.ci-field.product-field{min-width:100%}.ci-btn{flex:1}.ci-tab{flex:1;text-align:center;padding:9px 5px}.ci-bar-row{grid-template-columns:110px 1fr 55px}}

.ci-info-wrap{display:inline-flex;position:relative;vertical-align:middle;margin-left:7px}
.ci-info-btn{width:19px;height:19px;border:1px solid #93c5fd;border-radius:50%;background:#eff6ff;color:#1d4ed8;font-size:12px;font-weight:900;line-height:17px;padding:0;cursor:pointer;display:inline-flex;align-items:center;justify-content:center}
.ci-info-btn:hover,.ci-info-btn[aria-expanded=true]{background:#1d4ed8;color:#fff}
.ci-info-panel{position:absolute;z-index:50;top:27px;left:0;width:min(340px,calc(100vw - 48px));white-space:normal;background:#fff;border:1px solid #cbd5e1;border-radius:10px;padding:12px 14px;box-shadow:0 12px 28px rgba(15,23,42,.18);color:#334155;font-size:11px;font-weight:400;line-height:1.55;text-transform:none;letter-spacing:normal}
.ci-info-panel ul{padding-left:17px;margin:6px 0}.ci-info-panel li{margin:3px 0}

.ci-chart-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px;margin-bottom:14px}
.ci-chart-card{background:#fff;border:1px solid var(--line);border-radius:12px;padding:16px;min-width:0}
.ci-chart-card h2{font-size:14px;color:var(--navy);margin:0 0 5px}
.ci-chart-note{font-size:10px;color:var(--muted);line-height:1.45;margin:0 0 12px}
.ci-chart-svg{width:100%;height:auto;display:block;overflow:visible}
.ci-chart-legend{display:flex;gap:12px;flex-wrap:wrap;font-size:10px;color:#475569;margin-top:8px}
.ci-chart-legend span{display:inline-flex;align-items:center;gap:5px}
.ci-chart-swatch{width:9px;height:9px;border-radius:3px;display:inline-block}
.ci-chart-tooltip{font-size:10px;color:#475569}
.ci-chart-full{grid-column:1/-1}
.ci-chart-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px;margin-bottom:14px}
.ci-chart-kpi{border:1px solid var(--line);border-radius:10px;padding:12px;background:#fff}
.ci-chart-kpi small{display:block;color:var(--muted);font-size:9px;text-transform:uppercase;font-weight:800}
.ci-chart-kpi strong{font-size:19px;color:var(--navy);display:block;margin-top:4px}
@media(max-width:850px){.ci-chart-grid{grid-template-columns:1fr}.ci-chart-full{grid-column:auto}.ci-chart-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}}

</style>

@php
    $filterParams = array_filter([
        'desde' => $desde,
        'hasta' => $hasta,
        'tipo_cliente' => $tipoCliente,
        'producto' => $validated['producto'] ?? '',
        'prioridad' => $validated['prioridad'] ?? '',
        'categoria' => $validated['categoria'] ?? '',
    ], fn($v) => $v !== null && $v !== '');
    $matrixParams = array_merge($filterParams, ['vista' => 'matriz']);
    $clientParams = array_merge($filterParams, ['vista' => 'clientes']);
    $productParams = array_merge($filterParams, ['vista' => 'productos']);
    $chartParams = array_merge($filterParams, ['vista' => 'graficos']);
    $pdfParams = array_merge($filterParams, ['vista' => $vista]);
    if (!empty($validated['cliente'])) $pdfParams['cliente'] = $validated['cliente'];
    if (!empty($validated['cliente_detalle'])) $pdfParams['cliente_detalle'] = $validated['cliente_detalle'];
    $priorityClass = ['ALTA'=>'p-alta','MEDIA'=>'p-media','SEGUIMIENTO'=>'p-seguimiento','ATENDIDO'=>'p-atendido'];
@endphp

<div class="ci">
    <header class="ci-head">
        <div><h1>Inteligencia Comercial</h1><p>Análisis de demanda, nivel de atención y comportamiento de compra por cliente</p></div>
        <span class="ci-tag">DISTAN ERP · SOLO LECTURA</span>
    </header>

    <form method="GET" action="{{ route('commercial-intelligence.index') }}" class="ci-filters">
        <input type="hidden" name="vista" value="{{ $vista }}">
        <div class="ci-field"><label for="ci-desde">Desde</label><input id="ci-desde" type="date" name="desde" value="{{ $desde }}"></div>
        <div class="ci-field"><label for="ci-hasta">Hasta</label><input id="ci-hasta" type="date" name="hasta" value="{{ $hasta }}"></div>
        <div class="ci-field"><label for="ci-tipo">Tipo de cliente</label>
            <select id="ci-tipo" name="tipo_cliente">
                <option value="">Todos los tipos</option>
                @foreach(['MAYORISTA'=>'Mayorista','MINORISTA'=>'Minorista','SUPERMERCADOS'=>'Supermercados'] as $valor=>$texto)
                    <option value="{{ $valor }}" @selected($tipoCliente === $valor)>{{ $texto }}</option>
                @endforeach
            </select>
        </div>
        @if(in_array($vista, ['matriz','productos','graficos'], true))
            <div class="ci-field product-field"><label for="ci-producto">Producto o SKU</label>
                <input id="ci-producto" type="search" name="producto" list="ci-productos" placeholder="Escriba el nombre del producto..." value="{{ $validated['producto'] ?? '' }}" autocomplete="off">
                <datalist id="ci-productos">
                    @foreach($productosFiltro as $pf)
                        <option value="{{ $pf->nombre }}">{{ $pf->sku }}</option>
                    @endforeach
                </datalist>
            </div>
            @if(in_array($vista, ['productos','graficos'], true))
                <div class="ci-field"><label for="ci-categoria">Categoría</label>
                    <select id="ci-categoria" name="categoria">
                        <option value="">Todas las categorías</option>
                        @foreach($categoriasProducto as $categoria)
                            <option value="{{ $categoria }}" @selected(($validated['categoria'] ?? '') === $categoria)>{{ $categoria }}</option>
                        @endforeach
                    </select>
                </div>
            @elseif($vista === 'matriz')
                <div class="ci-field"><label for="ci-prioridad">Prioridad</label>
                    <select id="ci-prioridad" name="prioridad">
                        <option value="">Todas</option>
                        @foreach(['ALTA'=>'Alta','MEDIA'=>'Media','SEGUIMIENTO'=>'Seguimiento','ATENDIDO'=>'Atendido'] as $valor=>$texto)
                            <option value="{{ $valor }}" @selected(($validated['prioridad'] ?? '') === $valor)>{{ $texto }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
        @endif
        <button type="submit" class="ci-btn">Aplicar filtros</button>
        <a class="ci-btn light" href="{{ route('commercial-intelligence.index', ['vista'=>$vista]) }}">Limpiar</a>
        @if(!in_array($vista, ['productos','graficos'], true))
            <a class="ci-btn" style="background:#0f766e" href="{{ route('commercial-intelligence.pdf', $pdfParams) }}" target="_blank" rel="noopener">Descargar PDF</a>
        @endif
    </form>

    <nav class="ci-tabs" aria-label="Secciones de Inteligencia Comercial">
        <a class="ci-tab {{ $vista === 'matriz' ? 'active' : '' }}" href="{{ route('commercial-intelligence.index', $matrixParams) }}">Matriz de prioridad</a>
        <a class="ci-tab {{ in_array($vista, ['clientes','detalle'], true) ? 'active' : '' }}" href="{{ route('commercial-intelligence.index', $clientParams) }}">Análisis por cliente</a>
        <a class="ci-tab {{ $vista === 'productos' ? 'active' : '' }}" href="{{ route('commercial-intelligence.index', $productParams) }}">Análisis por producto</a>
        <a class="ci-tab {{ $vista === 'graficos' ? 'active' : '' }}" href="{{ route('commercial-intelligence.index', $chartParams) }}">Gráficos</a>
    </nav>


    @if($vista === 'productos')
        <article class="ci-card">
            <h2>Ranking de productos por valor de venta solicitada <span class="ci-sub">{{ number_format($productosRanking->count()) }} productos · orden descendente</span></h2>
            <p class="ci-foot" style="margin:0 0 10px">Identifica qué productos generan mayor valor de venta en DISTAN, sin ordenar por faltantes.</p>
            <div class="ci-table-wrap"><table class="ci-table ci-table--detail">
                <thead><tr><th>Posición</th><th>Producto</th><th>SKU</th><th>Categoría</th><th class="ci-num">Pedidos</th><th class="ci-num">Unidades solicitadas</th><th class="ci-num">Unidades despachadas</th><th class="ci-num">Valor de venta solicitada (S/)</th><th class="ci-num">Valor de venta despachada (S/)</th><th class="ci-num">Valor comercial no despachado (S/)</th><th class="ci-num">% Cumplimiento de despacho</th><th class="ci-num">% Unidades no despachadas</th><th class="ci-num">% Pérdida comercial</th></tr></thead>
                <tbody>
                @forelse($productosRanking as $i=>$p)
                    <tr><td><strong>{{ $i+1 }}</strong></td><td>{{ $p->producto }}</td><td><strong>{{ $p->sku }}</strong></td><td>{{ $p->categoria ?: 'Sin categoría' }}</td><td class="ci-num">{{ number_format($p->pedidos) }}</td><td class="ci-num">{{ number_format($p->solicitadas,0) }}</td><td class="ci-num">{{ number_format($p->despachadas,0) }}</td><td class="ci-num ci-money"><strong>S/ {{ number_format($p->venta_solicitada,2) }}</strong></td><td class="ci-num ci-money">S/ {{ number_format($p->venta_despachada,2) }}</td><td class="ci-num ci-money-loss">S/ {{ number_format($p->valor_no_despachado,2) }}</td><td class="ci-num">{{ number_format($p->atencion,2) }}%</td><td class="ci-num">{{ number_format($p->unidades_no_despachadas_pct,2) }}%</td><td class="ci-num">{{ number_format($p->perdida_comercial_pct,2) }}%</td></tr>
                @empty<tr><td colspan="13" class="ci-empty">No hay productos para los filtros seleccionados.</td></tr>@endforelse
                </tbody>
            </table></div>
            <p class="ci-foot"><strong>Fórmulas:</strong> venta solicitada = unidades solicitadas × precio unitario; venta despachada = unidades despachadas × precio unitario; valor no despachado = faltante por línea × precio unitario; cumplimiento = unidades despachadas / solicitadas × 100; unidades no despachadas = faltantes / solicitadas × 100; pérdida comercial = valor no despachado / venta solicitada × 100.</p>
        </article>

    @elseif($vista === 'graficos')
        @php
            $ventaSolicitadaGraf = (float)($totalesGraficos->venta_solicitada ?? 0);
            $ventaDespachadaGraf = (float)($totalesGraficos->venta_despachada ?? 0);
            $valorNoDespGraf = (float)($totalesGraficos->valor_no_despachado ?? 0);
            $cumplimientoGraf = $solicitadas > 0 ? ($despachadas / $solicitadas) * 100 : 0;
            $perdidaGraf = $ventaSolicitadaGraf > 0 ? ($valorNoDespGraf / $ventaSolicitadaGraf) * 100 : 0;
            $donutTotal = max(0.0001, (float)$ventasPorTipo->sum('venta_solicitada'));
            $donutCategoriaTotal = max(0.0001, (float)$ventasPorCategoria->sum('venta_solicitada'));
            $donutOffset = 0;
            $donutColors = ['#2563eb','#0f766e','#f59e0b','#8b5cf6','#64748b'];
            $scatterMaxX = max(1, (float)($productosScatter->max('venta_solicitada') ?? 0));
            $scatterMaxUnits = max(1, (float)($productosScatter->max('solicitadas') ?? 0));
            $paretoMax = max(1, (float)($paretoProductos->max('venta_solicitada') ?? 0));
            $history = $evolucionSemanal->values();
            $chartValues = $history->pluck('venta_solicitada')->map(fn($x)=>(float)$x);
            $chartMax = max(1, (float)$chartValues->max(), (float)$proyeccionSemanal->max('venta_proyectada'));
            $chartCount = max(1, $history->count() + $proyeccionSemanal->count());
            $chartPoints = []; $dispatchedPoints = [];
            foreach ($history as $i=>$r) {
                $chartPoints[] = ['x'=>40 + ($i * (680 / max(1,$chartCount-1))), 'y'=>170 - (((float)$r->venta_solicitada / $chartMax) * 135)];
                $dispatchedPoints[] = ['x'=>40 + ($i * (680 / max(1,$chartCount-1))), 'y'=>170 - (((float)$r->venta_despachada / $chartMax) * 135)];
            }
            $forecastPoints = [];
            foreach ($proyeccionSemanal as $i=>$r) {
                $idx = $history->count() + $i;
                $forecastPoints[] = ['x'=>40 + ($idx * (680 / max(1,$chartCount-1))), 'y'=>170 - (((float)$r->venta_proyectada / $chartMax) * 135)];
            }
            if (count($forecastPoints) && count($chartPoints)) array_unshift($forecastPoints, end($chartPoints));
            $dispatchedPolyline = collect($dispatchedPoints)->map(fn($p)=>round($p['x'],1).','.round($p['y'],1))->implode(' ');
            $historyPolyline = collect($chartPoints)->map(fn($p)=>round($p['x'],1).','.round($p['y'],1))->implode(' ');
            $forecastPolyline = collect($forecastPoints)->map(fn($p)=>round($p['x'],1).','.round($p['y'],1))->implode(' ');
            $paretoCount = max(1,$paretoProductos->count());
        @endphp

        <section class="ci-chart-kpis">
            <div class="ci-chart-kpi"><small>Valor de venta solicitada</small><strong>S/ {{ number_format($ventaSolicitadaGraf,2) }}</strong></div>
            <div class="ci-chart-kpi"><small>Valor de venta despachada</small><strong>S/ {{ number_format($ventaDespachadaGraf,2) }}</strong></div>
            <div class="ci-chart-kpi"><small>Cumplimiento de despacho</small><strong>{{ number_format($cumplimientoGraf,2) }}%</strong></div>
            <div class="ci-chart-kpi"><small>Pérdida comercial</small><strong>{{ number_format($perdidaGraf,2) }}%</strong></div>
        </section>

        <section class="ci-chart-grid">
            <article class="ci-chart-card">
                <h2>Participación de ventas por tipo de cliente</h2>
                <p class="ci-chart-note">Distribución del valor de venta solicitada. Cada segmento representa su participación en el total.</p>
                @if($ventasPorTipo->isNotEmpty())
                    <svg class="ci-chart-svg" viewBox="0 0 440 230" role="img" aria-label="Gráfico de dona de participación por tipo de cliente">
                        <circle cx="135" cy="112" r="72" fill="none" stroke="#e8eef5" stroke-width="27"/>
                        @foreach($ventasPorTipo as $i=>$r)
                            @php $portion = ((float)$r->venta_solicitada / $donutTotal) * 100; $dash = ($portion/100) * 452.39; @endphp
                            <circle cx="135" cy="112" r="72" fill="none" stroke="{{ $donutColors[$i % count($donutColors)] }}" stroke-width="27" stroke-dasharray="{{ $dash }} 452.39" stroke-dashoffset="{{ -$donutOffset }}" transform="rotate(-90 135 112)"/>
                            @php $donutOffset += $dash; @endphp
                        @endforeach
                        <text x="135" y="106" text-anchor="middle" font-size="11" fill="#64748b">Venta solicitada</text>
                        <text x="135" y="126" text-anchor="middle" font-size="15" font-weight="700" fill="#1e3a5f">S/ {{ number_format($ventaSolicitadaGraf,0) }}</text>
                        @foreach($ventasPorTipo as $i=>$r)
                            <rect x="250" y="{{ 48 + ($i*31) }}" width="11" height="11" rx="2" fill="{{ $donutColors[$i % count($donutColors)] }}"/>
                            <text x="268" y="{{ 58 + ($i*31) }}" font-size="10" fill="#334155">{{ $r->tipo }}</text>
                            <text x="425" y="{{ 58 + ($i*31) }}" text-anchor="end" font-size="10" font-weight="700" fill="#334155">{{ number_format(((float)$r->venta_solicitada/$donutTotal)*100,1) }}%</text>
                        @endforeach
                    </svg>
                @else <div class="ci-empty">No hay datos para distribuir.</div> @endif
            </article>

            <article class="ci-chart-card">
                <h2>Participación de ventas por categoría</h2>
                <p class="ci-chart-note">Composición del valor de venta solicitada según categoría del producto.</p>
                @if($ventasPorCategoria->isNotEmpty())
                    @php $catOffset=0; $catColors=['#0f766e','#7c3aed','#d97706','#2563eb','#db2777','#64748b']; @endphp
                    <svg class="ci-chart-svg" viewBox="0 0 440 230" role="img" aria-label="Gráfico de dona de participación por categoría">
                        <circle cx="135" cy="112" r="72" fill="none" stroke="#e8eef5" stroke-width="27"/>
                        @foreach($ventasPorCategoria as $i=>$r)
                            @php $portion=((float)$r->venta_solicitada/$donutCategoriaTotal)*100; $dash=($portion/100)*452.39; @endphp
                            <circle cx="135" cy="112" r="72" fill="none" stroke="{{ $catColors[$i % count($catColors)] }}" stroke-width="27" stroke-dasharray="{{ $dash }} 452.39" stroke-dashoffset="{{ -$catOffset }}" transform="rotate(-90 135 112)"/>
                            @php $catOffset += $dash; @endphp
                        @endforeach
                        <text x="135" y="106" text-anchor="middle" font-size="11" fill="#64748b">Categorías</text>
                        <text x="135" y="126" text-anchor="middle" font-size="15" font-weight="700" fill="#1e3a5f">{{ $ventasPorCategoria->count() }}</text>
                        @foreach($ventasPorCategoria->take(5) as $i=>$r)
                            <rect x="250" y="{{ 48 + ($i*31) }}" width="11" height="11" rx="2" fill="{{ $catColors[$i % count($catColors)] }}"/>
                            <text x="268" y="{{ 58 + ($i*31) }}" font-size="10" fill="#334155">{{ \Illuminate\Support\Str::limit($r->categoria,20) }}</text>
                            <text x="425" y="{{ 58 + ($i*31) }}" text-anchor="end" font-size="10" font-weight="700" fill="#334155">{{ number_format(((float)$r->venta_solicitada/$donutCategoriaTotal)*100,1) }}%</text>
                        @endforeach
                    </svg>
                @else <div class="ci-empty">No hay categorías para distribuir.</div> @endif
            </article>

            <article class="ci-chart-card">
                <h2>Cascada de cumplimiento comercial</h2>
                <p class="ci-chart-note">Parte del valor solicitado, resta el valor comercial no despachado y llega al valor efectivamente despachado.</p>
                <svg class="ci-chart-svg" viewBox="0 0 500 245" role="img" aria-label="Gráfico de cascada de valor solicitado, no despachado y despachado">
                    @php
                        $wfMax=max(1,$ventaSolicitadaGraf);
                        $wfBase=190; $wfHeight=145;
                        $wfSolicitada=($ventaSolicitadaGraf/$wfMax)*$wfHeight;
                        $wfPerdida=($valorNoDespGraf/$wfMax)*$wfHeight;
                        $wfDespachada=($ventaDespachadaGraf/$wfMax)*$wfHeight;
                    @endphp
                    <line x1="28" y1="190" x2="475" y2="190" stroke="#cbd5e1"/>
                    <rect x="55" y="{{ $wfBase-$wfSolicitada }}" width="82" height="{{ $wfSolicitada }}" rx="4" fill="#2563eb"/>
                    <rect x="205" y="{{ $wfBase-$wfSolicitada }}" width="82" height="{{ $wfPerdida }}" rx="4" fill="#f59e0b"/>
                    <rect x="355" y="{{ $wfBase-$wfDespachada }}" width="82" height="{{ $wfDespachada }}" rx="4" fill="#0f766e"/>
                    <line x1="137" y1="{{ $wfBase-$wfSolicitada }}" x2="205" y2="{{ $wfBase-$wfSolicitada }}" stroke="#94a3b8" stroke-dasharray="4 3"/>
                    <line x1="287" y1="{{ $wfBase-$wfDespachada }}" x2="355" y2="{{ $wfBase-$wfDespachada }}" stroke="#94a3b8" stroke-dasharray="4 3"/>
                    <text x="96" y="207" text-anchor="middle" font-size="10" fill="#334155">Solicitado</text>
                    <text x="246" y="207" text-anchor="middle" font-size="10" fill="#334155">No despachado</text>
                    <text x="396" y="207" text-anchor="middle" font-size="10" fill="#334155">Despachado</text>
                    <text x="96" y="{{ max(15,$wfBase-$wfSolicitada-8) }}" text-anchor="middle" font-size="10" font-weight="700" fill="#1e3a5f">S/ {{ number_format($ventaSolicitadaGraf,0) }}</text>
                    <text x="246" y="{{ max(15,$wfBase-$wfSolicitada+$wfPerdida/2) }}" text-anchor="middle" font-size="10" font-weight="700" fill="#92400e">− S/ {{ number_format($valorNoDespGraf,0) }}</text>
                    <text x="396" y="{{ max(15,$wfBase-$wfDespachada-8) }}" text-anchor="middle" font-size="10" font-weight="700" fill="#0f766e">S/ {{ number_format($ventaDespachadaGraf,0) }}</text>
                </svg>
                <div class="ci-chart-legend"><span><i class="ci-chart-swatch" style="background:#2563eb"></i>Valor solicitado</span><span><i class="ci-chart-swatch" style="background:#f59e0b"></i>Valor no despachado</span><span><i class="ci-chart-swatch" style="background:#0f766e"></i>Valor despachado</span></div>
                <p class="ci-chart-note">Los valores se calculan por línea de pedido. Si existen excedentes de despacho, la suma despachada puede no coincidir exactamente con solicitado menos no despachado.</p>
            </article>

            <article class="ci-chart-card ci-chart-full">
                <h2>Comportamiento de productos: venta y cumplimiento</h2>
                <p class="ci-chart-note">Cada punto representa un producto. Eje horizontal: valor solicitado. Eje vertical: cumplimiento de despacho. El tamaño del punto representa las unidades solicitadas. Los puntos superiores tienen mayor cumplimiento.</p>
                @if($productosScatter->isNotEmpty())
                    <svg class="ci-chart-svg" viewBox="0 0 760 300" role="img" aria-label="Dispersión de productos por venta y cumplimiento">
                        <line x1="55" y1="245" x2="730" y2="245" stroke="#94a3b8"/>
                        <line x1="55" y1="25" x2="55" y2="245" stroke="#94a3b8"/>
                        @foreach([0,25,50,75,100] as $pct)
                            <line x1="55" y1="{{ 245-($pct*2.1) }}" x2="730" y2="{{ 245-($pct*2.1) }}" stroke="#e8eef5" stroke-dasharray="3 4"/>
                            <text x="45" y="{{ 249-($pct*2.1) }}" text-anchor="end" font-size="9" fill="#64748b">{{ $pct }}%</text>
                        @endforeach
                        @foreach($productosScatter as $p)
                            @php
                                $sx=55+(((float)$p->venta_solicitada/$scatterMaxX)*650);
                                $sy=245-(((float)$p->cumplimiento/100)*210);
                                $sr=4+sqrt((float)$p->solicitadas/$scatterMaxUnits)*9;
                            @endphp
                            <circle cx="{{ $sx }}" cy="{{ $sy }}" r="{{ $sr }}" fill="#2563eb" fill-opacity=".55" stroke="#1d4ed8" stroke-width="1">
                                <title>{{ $p->producto }} ({{ $p->sku }}) · Venta solicitada: S/ {{ number_format($p->venta_solicitada,2) }} · Cumplimiento: {{ number_format($p->cumplimiento,2) }}% · Unidades: {{ number_format($p->solicitadas,0) }}</title>
                            </circle>
                        @endforeach
                        <text x="392" y="282" text-anchor="middle" font-size="10" fill="#475569">Valor de venta solicitada (S/)</text>
                        <text x="13" y="140" transform="rotate(-90 13 140)" text-anchor="middle" font-size="10" fill="#475569">Cumplimiento de despacho</text>
                    </svg>
                @else <div class="ci-empty">No hay productos para comparar.</div> @endif
            </article>

            <article class="ci-chart-card ci-chart-full">
                <h2>Evolución semanal y proyección de ventas</h2>
                <p class="ci-chart-note">La línea continua representa ventas solicitadas históricas; la línea discontinua es una extrapolación lineal de cuatro semanas. No constituye una venta confirmada.</p>
                @if($history->isNotEmpty())
                    <svg class="ci-chart-svg" viewBox="0 0 760 235" role="img" aria-label="Evolución semanal y proyección lineal">
                        @foreach([0,1,2,3,4] as $i)
                            <line x1="40" y1="{{ 35+($i*35) }}" x2="720" y2="{{ 35+($i*35) }}" stroke="#e8eef5"/>
                        @endforeach
                        @if(count($chartPoints)>1)<polyline points="{{ $historyPolyline }}" fill="none" stroke="#2563eb" stroke-width="3" stroke-linejoin="round" stroke-linecap="round"/>@endif
                        @if(count($forecastPoints)>1)<polyline points="{{ $forecastPolyline }}" fill="none" stroke="#f59e0b" stroke-width="3" stroke-dasharray="7 5" stroke-linejoin="round" stroke-linecap="round"/>@endif
                        @foreach($chartPoints as $i=>$p)<circle cx="{{ $p['x'] }}" cy="{{ $p['y'] }}" r="4" fill="#2563eb"><title>Semana {{ $history[$i]->semana }} · S/ {{ number_format($history[$i]->venta_solicitada,2) }}</title></circle>@endforeach
                        @foreach($forecastPoints as $i=>$p)
                            @if($i>0)<circle cx="{{ $p['x'] }}" cy="{{ $p['y'] }}" r="4" fill="#f59e0b"><title>Proyección · S/ {{ number_format($proyeccionSemanal[$i-1]->venta_proyectada,2) }}</title></circle>@endif
                        @endforeach
                        <text x="40" y="220" font-size="9" fill="#64748b">{{ \Carbon\Carbon::parse($history->first()->semana)->format('d/m/y') }}</text>
                        <text x="720" y="220" text-anchor="end" font-size="9" fill="#64748b">{{ \Carbon\Carbon::parse($proyeccionSemanal->isNotEmpty() ? $proyeccionSemanal->last()->semana : $history->last()->semana)->format('d/m/y') }}</text>
                    </svg>
                    <div class="ci-chart-legend"><span><i class="ci-chart-swatch" style="background:#2563eb"></i>Venta solicitada real</span><span><i class="ci-chart-swatch" style="background:#0f766e"></i>Venta despachada real</span><span><i class="ci-chart-swatch" style="background:#f59e0b"></i>Proyección de venta solicitada</span></div>
                    @if(!$historialSuficiente)<p class="ci-foot">Hay menos de cuatro semanas con registros; se muestra el histórico, pero no se genera proyección para evitar una estimación poco fiable.</p>@endif
                @else <div class="ci-empty">No hay historial semanal en el período seleccionado.</div> @endif
            </article>

            <article class="ci-chart-card ci-chart-full">
                <h2>Pareto: concentración del valor de venta por producto</h2>
                <p class="ci-chart-note">Columnas: valor de venta solicitado de los 15 productos principales. Línea: porcentaje acumulado sobre el valor solicitado de todos los productos del período.</p>
                @if($paretoProductos->isNotEmpty())
                    <svg class="ci-chart-svg" viewBox="0 0 760 290" role="img" aria-label="Pareto de ventas por producto">
                        <line x1="45" y1="225" x2="730" y2="225" stroke="#94a3b8"/>
                        @foreach([0,20,40,60,80,100] as $pct)
                            <line x1="45" y1="{{ 225-($pct*1.8) }}" x2="730" y2="{{ 225-($pct*1.8) }}" stroke="#e8eef5"/>
                            <text x="38" y="{{ 229-($pct*1.8) }}" text-anchor="end" font-size="8" fill="#64748b">{{ $pct }}%</text>
                        @endforeach
                        @php $paretoCoords=[]; @endphp
                        @foreach($paretoProductos as $i=>$p)
                            @php $barW= min(35, 620/$paretoCount-4); $x=55+($i*(650/$paretoCount)); $h=((float)$p->venta_solicitada/$paretoMax)*155; $paretoCoords[]=['x'=>$x+($barW/2),'y'=>225-((float)$p->porcentaje_acumulado*1.8)]; @endphp
                            <rect x="{{ $x }}" y="{{ 225-$h }}" width="{{ $barW }}" height="{{ $h }}" rx="2" fill="#2563eb"><title>{{ $p->producto }} · S/ {{ number_format($p->venta_solicitada,2) }}</title></rect>
                            <text x="{{ $x+($barW/2) }}" y="240" text-anchor="middle" font-size="8" fill="#64748b">{{ $i+1 }}</text>
                        @endforeach
                        <polyline points="{{ collect($paretoCoords)->map(fn($p)=>$p['x'].','.$p['y'])->implode(' ') }}" fill="none" stroke="#f59e0b" stroke-width="2.5"/>
                        @foreach($paretoCoords as $i=>$p)<circle cx="{{ $p['x'] }}" cy="{{ $p['y'] }}" r="3" fill="#f59e0b"><title>{{ number_format($paretoProductos[$i]->porcentaje_acumulado,1) }}% acumulado</title></circle>@endforeach
                        <text x="385" y="270" text-anchor="middle" font-size="10" fill="#475569">Productos ordenados por valor solicitado (1 = mayor venta)</text>
                    </svg>
                    <div class="ci-chart-legend"><span><i class="ci-chart-swatch" style="background:#2563eb"></i>Valor de venta solicitada</span><span><i class="ci-chart-swatch" style="background:#f59e0b"></i>Porcentaje acumulado</span></div>
                @else <div class="ci-empty">No hay productos para el Pareto.</div> @endif
            </article>
        </section>
@elseif($vista === 'matriz')
        @if(empty($validated['cliente']))
            <article class="ci-card">
                <h2>Clientes · Matriz de prioridad <span class="ci-info-wrap"><button type="button" class="ci-info-btn" aria-label="Información sobre matriz de prioridad" aria-expanded="false" aria-controls="ci-info-matrix" data-ci-info>i</button><span class="ci-info-panel" id="ci-info-matrix" role="note" hidden><b>Índice:</b> 0.40 × V + 0.35 × B + 0.25 × F. V compara el faltante del producto con el máximo faltante del cliente; B es 100 menos el cumplimiento de despacho; F compara los pedidos del producto con el máximo del cliente. Faltantes calculados por línea con MAX(solicitado − despachado, 0). % Unidades no despachadas = unidades faltantes / solicitadas × 100. % Pérdida comercial = valor no despachado / valor de venta solicitada × 100.</span></span> <span class="ci-sub">{{ number_format($matrixClientes->count()) }} clientes · {{ number_format($matrixTotales['filas']) }} combinaciones producto/cliente</span></h2>
                <div class="ci-legend"><span><i class="ci-dot" style="background:#ef4444"></i>ALTA: ≥ 70</span><span><i class="ci-dot" style="background:#f59e0b"></i>MEDIA: 45–69.99</span><span><i class="ci-dot" style="background:#3b82f6"></i>SEGUIMIENTO: menor de 45</span><span><i class="ci-dot" style="background:#16a34a"></i>ATENDIDO: sin faltante</span></div>
                <p class="ci-foot" style="margin:8px 0 10px">Se muestra un solo registro por cliente. Seleccione «Ver productos» para consultar sus productos y prioridades.</p>
                <div class="ci-table-wrap"><table class="ci-table ci-table--summary">
                    <thead><tr>
                        <th>Cliente</th><th class="ci-num">Productos</th>
                        <th class="ci-num">Unidades solicitadas</th><th class="ci-num">Unidades despachadas</th><th class="ci-num">Unidades faltantes</th>
                        <th class="ci-num">Valor de venta solicitada (S/)</th><th class="ci-num">Valor de venta despachada (S/)</th><th class="ci-num">Valor comercial no despachado (S/)</th>
                        <th class="ci-num">% Cumplimiento de despacho</th><th class="ci-num">% Unidades no despachadas</th><th class="ci-num">% Pérdida comercial</th>
                        <th>Prioridad</th><th class="ci-num">Índice máximo de prioridad</th><th class="ci-action-cell">Detalle</th>
                    </tr></thead>
                    <tbody>
                    @forelse($matrixClientes as $r)
                        @php $cls = $priorityClass[$r->prioridad] ?? 'p-atendido'; @endphp
                        <tr>
                            <td><strong>{{ $r->cliente }}</strong></td>
                            <td class="ci-num">{{ number_format($r->productos) }}</td>
                            <td class="ci-num">{{ number_format($r->solicitadas,0) }}</td>
                            <td class="ci-num">{{ number_format($r->despachadas,0) }}</td>
                            <td class="ci-num"><strong>{{ number_format($r->faltantes,0) }}</strong></td>
                            <td class="ci-num ci-money"><strong>S/ {{ number_format($r->venta_solicitada,2) }}</strong></td>
                            <td class="ci-num ci-money">S/ {{ number_format($r->venta_despachada,2) }}</td>
                            <td class="ci-num ci-money-loss">S/ {{ number_format($r->valor_no_despachado,2) }}</td>
                            <td class="ci-num"><strong>{{ number_format($r->atencion,2) }}%</strong></td>
                            <td class="ci-num">{{ number_format($r->unidades_no_despachadas_pct,2) }}%</td>
                            <td class="ci-num ci-money-loss"><strong>{{ number_format($r->perdida_comercial_pct,2) }}%</strong></td>
                            <td><span class="ci-pill {{ $cls }}">{{ $r->prioridad }}</span></td>
                            <td class="ci-num">{{ number_format($r->indice,2) }}</td>
                            <td class="ci-action-cell"><a class="ci-link" href="{{ route('commercial-intelligence.index', array_merge($filterParams, ['vista'=>'matriz','cliente'=>$r->client_id])) }}">Ver productos →</a></td>
                        </tr>
                    @empty<tr><td colspan="14" class="ci-empty">No hay clientes que coincidan con los filtros.</td></tr>@endforelse
                    </tbody>
                    @if($matrixClientes->isNotEmpty())
                        @php
                            $sumSol = (float)$matrixClientes->sum('solicitadas');
                            $sumDes = (float)$matrixClientes->sum('despachadas');
                            $sumFal = (float)$matrixClientes->sum('faltantes');
                            $sumVentaSol = (float)$matrixClientes->sum('venta_solicitada');
                            $sumVentaDes = (float)$matrixClientes->sum('venta_despachada');
                            $sumNoDesp = (float)$matrixClientes->sum('valor_no_despachado');
                        @endphp
                        <tfoot><tr>
                            <th>TOTAL</th><th class="ci-num">{{ number_format($matrixClientes->sum('productos')) }}</th>
                            <th class="ci-num">{{ number_format($sumSol,0) }}</th>
                            <th class="ci-num">{{ number_format($sumDes,0) }}</th>
                            <th class="ci-num">{{ number_format($sumFal,0) }}</th>
                            <th class="ci-num ci-money">S/ {{ number_format($sumVentaSol,2) }}</th>
                            <th class="ci-num ci-money">S/ {{ number_format($sumVentaDes,2) }}</th>
                            <th class="ci-num ci-money-loss">S/ {{ number_format($sumNoDesp,2) }}</th>
                            <th class="ci-num">{{ number_format($sumSol>0?($sumDes/$sumSol)*100:0,2) }}%</th>
                            <th class="ci-num">{{ number_format($sumSol>0?($sumFal/$sumSol)*100:0,2) }}%</th>
                            <th class="ci-num ci-money-loss">{{ number_format($sumVentaSol>0?($sumNoDesp/$sumVentaSol)*100:0,2) }}%</th>
                            <th colspan="3"></th>
                        </tr></tfoot>
                    @endif
                </table></div>
                <p class="ci-foot">Metodología: V = faltante de la combinación / máximo faltante del cliente × 100; B = 100 − nivel de atención; F = pedidos de la combinación / máximo de pedidos del cliente × 100. Índice = 0.40V + 0.35B + 0.25F. Faltante = suma de GREATEST(solicitado − despachado, 0) por línea. No se compensan excedentes entre SKU.</p>
            </article>
        @else
            @php $clienteSeleccionado = $clientes->firstWhere('id', (int)$validated['cliente']); @endphp
            <article class="ci-card">
                <a class="ci-back" href="{{ route('commercial-intelligence.index', $matrixParams) }}">← Volver a todos los clientes</a>
                <div class="ci-detail-head"><h2>Productos y prioridad · {{ $clienteSeleccionado->nombre ?? 'Cliente seleccionado' }} <span class="ci-sub">{{ number_format($matrix->count()) }} productos</span></h2></div>
                <div class="ci-legend"><span><i class="ci-dot" style="background:#ef4444"></i>ALTA: ≥ 70</span><span><i class="ci-dot" style="background:#f59e0b"></i>MEDIA: 45–69.99</span><span><i class="ci-dot" style="background:#3b82f6"></i>SEGUIMIENTO: menor de 45</span><span><i class="ci-dot" style="background:#16a34a"></i>ATENDIDO: sin faltante</span></div>
                <div class="ci-table-wrap"><table class="ci-table ci-table--detail"><thead><tr><th>Prioridad</th><th>Producto</th><th>SKU</th><th class="ci-num">Pedidos</th><th class="ci-num">Unidades solicitadas</th><th class="ci-num">Unidades despachadas</th><th class="ci-num">Unidades faltantes</th><th class="ci-num">Valor de venta solicitada (S/)</th><th class="ci-num">Valor de venta despachada (S/)</th><th class="ci-num">Valor comercial no despachado (S/)</th><th class="ci-num">% Cumplimiento de despacho</th><th class="ci-num">% Unidades no despachadas</th><th class="ci-num">% Pérdida comercial</th><th class="ci-num">Índice de prioridad</th></tr></thead><tbody>
                    @forelse($matrix as $r)
                        @php $cls = $priorityClass[$r->prioridad] ?? 'p-atendido'; @endphp
                        <tr><td><span class="ci-pill {{ $cls }}">{{ $r->prioridad }}</span></td><td>{{ $r->producto }}</td><td><strong>{{ $r->sku }}</strong></td><td class="ci-num">{{ number_format($r->pedidos) }}</td><td class="ci-num">{{ number_format($r->solicitadas,0) }}</td><td class="ci-num">{{ number_format($r->despachadas,0) }}</td><td class="ci-num"><strong>{{ number_format($r->faltantes,0) }}</strong></td><td class="ci-num ci-money">S/ {{ number_format($r->venta_solicitada,2) }}</td><td class="ci-num ci-money">S/ {{ number_format($r->venta_despachada,2) }}</td><td class="ci-num ci-money-loss">S/ {{ number_format($r->valor_no_despachado,2) }}</td><td class="ci-num">{{ number_format($r->atencion,2) }}%</td><td class="ci-num">{{ number_format($r->unidades_no_despachadas_pct,2) }}%</td><td class="ci-num ci-money-loss">{{ number_format($r->perdida_comercial_pct,2) }}%</td><td class="ci-num">{{ number_format($r->indice,2) }}</td></tr>
                    @empty<tr><td colspan="14" class="ci-empty">No hay productos que coincidan con los filtros.</td></tr>@endforelse
                </tbody>
                @if($matrix->isNotEmpty())
                    @php $sumSolDet=(float)$matrix->sum('solicitadas'); $sumVentaSolDet=(float)$matrix->sum('venta_solicitada'); @endphp
                    <tfoot><tr>
                        <th colspan="4">TOTAL</th><th class="ci-num">{{ number_format($sumSolDet,0) }}</th>
                        <th class="ci-num">{{ number_format($matrix->sum('despachadas'),0) }}</th><th class="ci-num">{{ number_format($matrix->sum('faltantes'),0) }}</th>
                        <th class="ci-num ci-money">S/ {{ number_format($sumVentaSolDet,2) }}</th>
                        <th class="ci-num ci-money">S/ {{ number_format($matrix->sum('venta_despachada'),2) }}</th>
                        <th class="ci-num ci-money-loss">S/ {{ number_format($matrix->sum('valor_no_despachado'),2) }}</th>
                        <th class="ci-num">{{ number_format($sumSolDet>0?($matrix->sum('despachadas')/$sumSolDet)*100:0,2) }}%</th>
                        <th class="ci-num">{{ number_format($sumSolDet>0?($matrix->sum('faltantes')/$sumSolDet)*100:0,2) }}%</th>
                        <th class="ci-num">{{ number_format($sumVentaSolDet>0?($matrix->sum('valor_no_despachado')/$sumVentaSolDet)*100:0,2) }}%</th><th></th>
                    </tr></tfoot>
                @endif
                </table></div>
            </article>
        @endif

        <section class="ci-grid">
            <article class="ci-card"><h2>Demanda y atención por segmento <span class="ci-info-wrap"><button type="button" class="ci-info-btn" aria-label="Información sobre demanda por segmento" aria-expanded="false" aria-controls="ci-info-segment" data-ci-info>i</button><span class="ci-info-panel" id="ci-info-segment" role="note" hidden>Pedidos distintos y sumas de unidades por tipo de cliente. Venta despachada = despachado × precio unitario. Valor no despachado = MAX(solicitado − despachado, 0) × precio unitario por línea. Cumplimiento = unidades despachadas / solicitadas × 100.</span></span></h2>
                <div class="ci-table-wrap"><table class="ci-table"><thead><tr><th>Segmento</th><th class="ci-num">Pedidos</th><th class="ci-num">Unidades solicitadas</th><th class="ci-num">Unidades despachadas</th><th class="ci-num">Unidades faltantes</th><th class="ci-num">Valor de venta solicitada (S/)</th><th class="ci-num">Valor de venta despachada (S/)</th><th class="ci-num">Valor comercial no despachado (S/)</th><th class="ci-num">% Cumplimiento de despacho</th></tr></thead><tbody>
                @forelse($porTipo as $r) @php $pct = (float)$r->solicitadas > 0 ? ((float)$r->despachadas/(float)$r->solicitadas)*100 : 0; @endphp
                    <tr><td><strong>{{ $r->tipo }}</strong></td><td class="ci-num">{{ number_format($r->pedidos) }}</td><td class="ci-num">{{ number_format($r->solicitadas,0) }}</td><td class="ci-num">{{ number_format($r->despachadas,0) }}</td><td class="ci-num">{{ number_format($r->faltantes,0) }}</td><td class="ci-num ci-money">S/ {{ number_format($r->venta_solicitada,2) }}</td><td class="ci-num ci-money">S/ {{ number_format($r->venta_despachada,2) }}</td><td class="ci-num ci-money-loss">S/ {{ number_format($r->valor_no_despachado,2) }}</td><td class="ci-num">{{ number_format($pct,2) }}%</td></tr>
                @empty<tr><td colspan="8" class="ci-empty">No hay información para el período seleccionado.</td></tr>@endforelse
                </tbody></table></div>
            </article>
            <article class="ci-card"><h2>Top productos con faltantes <span class="ci-info-wrap"><button type="button" class="ci-info-btn" aria-label="Información sobre productos con faltantes" aria-expanded="false" aria-controls="ci-info-missing" data-ci-info>i</button><span class="ci-info-panel" id="ci-info-missing" role="note" hidden>Ordenado por unidades faltantes, de mayor a menor. El importe es el valor comercial no despachado, calculado por línea. Este análisis no es el ranking por venta solicitada.</span></span> <span class="ci-sub">Por unidades</span></h2>
                <div class="ci-bars">@php $maxF = max(1, (float)($topProductos->max('faltantes') ?? 0)); @endphp
                    @forelse($topProductos as $p)
                        <div class="ci-bar-row"><div title="{{ $p->nombre }}"><strong>{{ $p->nombre }}</strong><br><span class="ci-muted">SKU: {{ $p->sku }}</span></div><div class="ci-bar-track"><div class="ci-bar-fill" style="width:{{ min(100,((float)$p->faltantes/$maxF)*100) }}%"></div></div><strong class="ci-num">{{ number_format($p->faltantes,0) }}<br><small class="ci-money-loss">S/ {{ number_format($p->valor_no_despachado,2) }}</small></strong></div>
                    @empty<div class="ci-empty">Sin faltantes registrados.</div>@endforelse
                </div>
            </article>
        </section>

    @elseif($vista === 'clientes')
        <article class="ci-card">
            <h2>Clientes · {{ $tipoCliente ? str_replace('_',' ', $tipoCliente) : 'Todos los tipos' }} <span class="ci-info-wrap"><button type="button" class="ci-info-btn" aria-label="Información sobre resumen de clientes" aria-expanded="false" aria-controls="ci-info-clients" data-ci-info>i</button><span class="ci-info-panel" id="ci-info-clients" role="note" hidden>Pedidos distintos y totales de unidades por cliente. Cumplimiento = unidades despachadas / unidades solicitadas × 100. Valor comercial no despachado = suma del faltante por línea × precio unitario.</span></span> <span class="ci-sub">{{ number_format($resumenClientes->count()) }} clientes con pedidos en el período</span></h2>
            <p class="ci-foot" style="margin:0 0 10px">Seleccione un cliente para consultar su detalle de productos.</p>
            <div class="ci-table-wrap"><table class="ci-table ci-table--summary">
                <thead><tr><th>Cliente</th><th class="ci-num">Pedidos</th><th class="ci-num">Unidades solicitadas</th><th class="ci-num">Unidades despachadas</th><th class="ci-num">Unidades faltantes</th><th class="ci-num">Valor de venta solicitada (S/)</th><th class="ci-num">Valor de venta despachada (S/)</th><th class="ci-num">Valor comercial no despachado (S/)</th><th class="ci-num">% Cumplimiento de despacho</th><th class="ci-num">% Unidades no despachadas</th><th class="ci-num">% Pérdida comercial</th><th class="ci-action-cell">Detalle</th></tr></thead><tbody>
                @forelse($resumenClientes as $r)
                    <tr><td><strong>{{ $r->cliente }}</strong></td><td class="ci-num">{{ number_format($r->pedidos) }}</td><td class="ci-num">{{ number_format($r->solicitadas,0) }}</td><td class="ci-num">{{ number_format($r->despachadas,0) }}</td><td class="ci-num">{{ number_format($r->faltantes,0) }}</td><td class="ci-num ci-money">S/ {{ number_format($r->venta_solicitada,2) }}</td><td class="ci-num ci-money">S/ {{ number_format($r->venta_despachada,2) }}</td><td class="ci-num ci-money-loss">S/ {{ number_format($r->valor_no_despachado,2) }}</td><td class="ci-num">{{ number_format($r->atencion,2) }}%</td><td class="ci-num">{{ number_format($r->unidades_no_despachadas_pct,2) }}%</td><td class="ci-num ci-money-loss">{{ number_format($r->perdida_comercial_pct,2) }}%</td><td class="ci-action-cell"><a class="ci-link" href="{{ route('commercial-intelligence.index', array_merge($clientParams, ['vista'=>'detalle','cliente_detalle'=>$r->client_id])) }}">Ver productos →</a></td></tr>
                @empty<tr><td colspan="12" class="ci-empty">No hay clientes para los filtros seleccionados.</td></tr>@endforelse
                </tbody></table></div>
        </article>

    @else
        <article class="ci-card">
            <a class="ci-back" href="{{ route('commercial-intelligence.index', $clientParams) }}">← Volver a todos los clientes</a>
            @if($clienteDetalle)
                <div class="ci-detail-head"><h2>Productos solicitados por {{ $clienteDetalle->nombre }} <span class="ci-info-wrap"><button type="button" class="ci-info-btn" aria-label="Información sobre detalle de productos del cliente" aria-expanded="false" aria-controls="ci-info-client-detail" data-ci-info>i</button><span class="ci-info-panel" id="ci-info-client-detail" role="note" hidden>Los importes se calculan por línea: solicitado × precio, despachado × precio y MAX(solicitado − despachado, 0) × precio. Cumplimiento = despachado / solicitado × 100.</span></span></h2><span class="ci-sub">Ordenados de mayor a menor por unidades solicitadas</span></div>
                <div class="ci-table-wrap"><table class="ci-table ci-table--detail"><thead><tr><th>#</th><th>Producto</th><th>SKU</th><th class="ci-num">Pedidos</th><th class="ci-num">Unidades solicitadas</th><th class="ci-num">Unidades despachadas</th><th class="ci-num">Unidades faltantes</th><th class="ci-num">Valor de venta solicitada (S/)</th><th class="ci-num">Valor de venta despachada (S/)</th><th class="ci-num">Valor comercial no despachado (S/)</th><th class="ci-num">% Cumplimiento de despacho</th><th class="ci-num">% Unidades no despachadas</th><th class="ci-num">% Pérdida comercial</th></tr></thead><tbody>
                @forelse($productosCliente as $i=>$p)
                    <tr><td>{{ $i+1 }}</td><td><strong>{{ $p->producto }}</strong></td><td>{{ $p->sku }}</td><td class="ci-num">{{ number_format($p->pedidos) }}</td><td class="ci-num"><strong>{{ number_format($p->solicitadas,0) }}</strong></td><td class="ci-num">{{ number_format($p->despachadas,0) }}</td><td class="ci-num">{{ number_format($p->faltantes,0) }}</td><td class="ci-num ci-money">S/ {{ number_format($p->venta_solicitada,2) }}</td><td class="ci-num ci-money">S/ {{ number_format($p->venta_despachada,2) }}</td><td class="ci-num ci-money-loss">S/ {{ number_format($p->valor_no_despachado,2) }}</td><td class="ci-num">{{ number_format($p->atencion,2) }}%</td><td class="ci-num">{{ number_format($p->unidades_no_despachadas_pct,2) }}%</td><td class="ci-num ci-money-loss">{{ number_format($p->perdida_comercial_pct,2) }}%</td></tr>
                @empty<tr><td colspan="13" class="ci-empty">No hay productos registrados para este cliente en el período.</td></tr>@endforelse
                </tbody>
                @if($productosCliente->isNotEmpty())
                    @php $sumSolCli=(float)$productosCliente->sum('solicitadas'); $sumVentaSolCli=(float)$productosCliente->sum('venta_solicitada'); @endphp
                    <tfoot><tr><th colspan="4">TOTAL</th><th class="ci-num">{{ number_format($sumSolCli,0) }}</th>
                        <th class="ci-num">{{ number_format($productosCliente->sum('despachadas'),0) }}</th><th class="ci-num">{{ number_format($productosCliente->sum('faltantes'),0) }}</th>
                        <th class="ci-num ci-money">S/ {{ number_format($sumVentaSolCli,2) }}</th>
                        <th class="ci-num ci-money">S/ {{ number_format($productosCliente->sum('venta_despachada'),2) }}</th>
                        <th class="ci-num ci-money-loss">S/ {{ number_format($productosCliente->sum('valor_no_despachado'),2) }}</th>
                        <th class="ci-num">{{ number_format($sumSolCli>0?($productosCliente->sum('despachadas')/$sumSolCli)*100:0,2) }}%</th>
                        <th class="ci-num">{{ number_format($sumSolCli>0?($productosCliente->sum('faltantes')/$sumSolCli)*100:0,2) }}%</th>
                        <th class="ci-num">{{ number_format($sumVentaSolCli>0?($productosCliente->sum('valor_no_despachado')/$sumVentaSolCli)*100:0,2) }}%</th>
                    </tr></tfoot>
                @endif
                </table></div>
            @else
                <div class="ci-empty">No se encontró el cliente solicitado dentro del tipo y período seleccionados. Vuelva al listado y selecciónelo nuevamente.</div>
            @endif
        </article>
    @endif
</div>

<script>
document.addEventListener('click',function(e){
 const b=e.target.closest('[data-ci-info]');
 document.querySelectorAll('.ci-info-wrap').forEach(w=>{
  const x=w.querySelector('[data-ci-info]'),p=w.querySelector('.ci-info-panel');
  if(!x||!p)return;
  if(b&&w.contains(b)){const open=p.hidden;document.querySelectorAll('.ci-info-panel').forEach(y=>y.hidden=true);document.querySelectorAll('[data-ci-info]').forEach(y=>y.setAttribute('aria-expanded','false'));p.hidden=!open;x.setAttribute('aria-expanded',open?'true':'false');}
  else if(!w.contains(e.target)){p.hidden=true;x.setAttribute('aria-expanded','false');}
 });
});
document.addEventListener('keydown',e=>{if(e.key==='Escape'){document.querySelectorAll('.ci-info-panel').forEach(p=>p.hidden=true);document.querySelectorAll('[data-ci-info]').forEach(b=>b.setAttribute('aria-expanded','false'));}});
</script>

@endsection
