@extends('layouts.app')

@section('content')
@php
    $porTipo = $porTipo ?? collect();
    $promedioT = ($totalCount ?? 0) > 0 ? ($facturado ?? 0) / $totalCount : 0;
    $tipoLabels = $porTipo->pluck('tipo_orden')->map(fn($v) => $v ?: 'SIN TIPO')->values();
    $tipoData = $porTipo->pluck('monto')->map(fn($v) => (float) $v)->values();
    $sortKey = $sortKey ?? 'fecha_pedido';
$direction = $direction ?? 'desc';

$sortLink = function ($key) use ($sortKey, $direction) {
    $currentKey = $sortKey;
    $currentDirection = $direction;
        $nextDirection = ($currentKey === $key && $currentDirection === 'asc') ? 'desc' : 'asc';
        $params = request()->except(['page', 'orden']);
        $params['orden'] = $key . '_' . $nextDirection;
        return url()->current() . '?' . http_build_query($params);
    };
    $sortMark = function ($key) use ($sortKey, $direction) {
        return ($sortKey ?? 'fecha_pedido') === $key ? (($direction ?? 'desc') === 'asc' ? ' ↑' : ' ↓') : ' ↕';
    };
    $meses = $meses ?? [];
    $montos = $montos ?? [];
    $cantOrd = $cantOrd ?? [];
    $perfilUsuario = strtolower(trim((string) (auth()->user()->role ?? '')));
    $esAdmin = $perfilUsuario === 'admin';
    $puedeEditar = in_array($perfilUsuario, ['admin', 'operario'], true);
@endphp

<style>
.hist-page{padding:18px 20px 30px;background:#f4f6f8;min-height:100vh;color:#1f2937}
.hist-head{display:flex;align-items:center;justify-content:space-between;gap:16px;margin-bottom:18px;padding:12px 16px;background:#fff;border:1px solid #e5e7eb;border-radius:10px}
.hist-brand{display:flex;align-items:center;gap:14px;min-width:0}.hist-brand img{width:58px;height:48px;object-fit:contain}.hist-title{font-size:20px;font-weight:750;color:#172b3a;line-height:1.2}.hist-sub{font-size:12px;color:#718096;margin-top:4px}.hist-date{font-size:12px;color:#64748b;white-space:nowrap}
.hist-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px;margin-bottom:14px}.hist-kpi{background:#fff;border:1px solid #e5e7eb;border-radius:9px;padding:13px 15px;min-width:0}.hist-kpi-label{font-size:10px;text-transform:uppercase;letter-spacing:.06em;font-weight:700;color:#738091}.hist-kpi-value{font-size:21px;font-weight:750;color:#183247;margin-top:5px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.hist-kpi-note{font-size:11px;color:#9aa4af;margin-top:3px}
.hist-charts{display:grid;grid-template-columns:1.7fr 1fr;gap:12px;margin-bottom:14px}.hist-panel{background:#fff;border:1px solid #e5e7eb;border-radius:9px;padding:14px 16px;min-width:0}.hist-panel-title{font-size:12px;font-weight:750;color:#34495e;margin-bottom:10px;text-transform:uppercase;letter-spacing:.04em}.hist-chart-wrap{height:180px;position:relative}
.hist-filter{background:#fff;border:1px solid #e5e7eb;border-radius:9px;padding:14px 16px;margin-bottom:14px}.hist-filter-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr)) auto;gap:10px;align-items:end}.hist-field label{display:block;font-size:10px;font-weight:700;color:#657487;text-transform:uppercase;letter-spacing:.04em;margin-bottom:5px}.hist-input{width:100%;height:36px;border:1px solid #dce2e8;border-radius:6px;padding:7px 9px;font-size:12px;color:#263746;background:#fff}.hist-actions{display:flex;gap:7px}.hist-btn{height:36px;border:0;border-radius:6px;padding:0 14px;font-size:12px;font-weight:700;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;justify-content:center;gap:6px}.hist-btn-primary{background:#197344;color:#fff}.hist-btn-light{background:#eef2f5;color:#475569}.hist-type-row{display:flex;align-items:center;gap:7px;flex-wrap:wrap;margin-top:12px;padding-top:11px;border-top:1px solid #edf0f2}.hist-type-label{font-size:11px;font-weight:700;color:#64748b;margin-right:3px}.hist-chip{font-size:11px;text-decoration:none;padding:6px 11px;border:1px solid #dce3e8;border-radius:5px;color:#526170;background:#fff}.hist-chip.active{background:#e8f4ed;border-color:#9bc9ac;color:#17663b;font-weight:700}
.hist-table-panel{background:#fff;border:1px solid #e5e7eb;border-radius:9px;overflow:hidden}.hist-table-head{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:13px 16px;border-bottom:1px solid #e8edf0}.hist-table-title{font-size:14px;font-weight:750;color:#243b4d}.hist-count{font-size:11px;color:#64748b;background:#f1f5f7;padding:5px 9px;border-radius:5px}.hist-table-scroll{max-height:68vh;overflow:auto;position:relative;overscroll-behavior:contain}.hist-table{width:100%;min-width:1650px;border-collapse:separate;border-spacing:0;font-size:11px}.hist-table th{position:sticky;top:0;z-index:5;background:#eaf0f4;color:#5b6b79;text-align:left;font-size:10px;text-transform:uppercase;letter-spacing:.035em;padding:10px 9px;border-bottom:1px solid #e3e8ec;white-space:nowrap}.hist-table th a{color:inherit;text-decoration:none}.hist-table th a:hover{color:#167143}.hist-table td{padding:10px 9px;border-bottom:1px solid #edf0f2;color:#3d4b57;vertical-align:top}.hist-table tbody tr:hover{background:#fbfdfc}.hist-main{font-weight:750;color:#183247}.hist-muted{font-size:10px;color:#8b98a4;margin-top:3px}.hist-badge{display:inline-block;padding:4px 7px;border-radius:4px;background:#e9f5ed;color:#17683d;font-size:10px;font-weight:750;white-space:nowrap}.hist-money{font-weight:750;color:#17683d;white-space:nowrap}.hist-observation{max-width:190px;white-space:normal;line-height:1.4}.hist-row-actions{display:flex;gap:6px;flex-wrap:wrap;min-width:210px}.hist-small-btn{display:inline-flex;align-items:center;gap:5px;border:1px solid transparent;border-radius:6px;padding:6px 9px;font-size:10px;font-weight:700;text-decoration:none;cursor:pointer;white-space:nowrap;transition:filter .15s,transform .15s}.hist-small-btn:hover{filter:brightness(.95);transform:translateY(-1px)}.hist-small-btn .hist-ico{font-size:12px;line-height:1}.hist-btn-edit{background:#e8f1ff;border-color:#c8dcff;color:#245ca8}.hist-btn-operario{background:#e8f7ef;border-color:#c4e8d2;color:#187044}.hist-btn-pdf{background:#fff0ef;border-color:#ffd2ce;color:#b93830}.hist-btn-docs{background:#fff6df;border-color:#f3dfaa;color:#8b6410}.hist-empty{text-align:center;padding:38px 15px;color:#7b8792;font-size:13px}.hist-pagination{padding:12px 15px}.hist-modal{display:none;position:fixed;inset:0;background:rgba(15,23,42,.58);z-index:9999;align-items:center;justify-content:center;padding:18px}.hist-modal-card{background:#fff;width:100%;max-width:440px;border-radius:10px;padding:20px;box-shadow:0 20px 60px #0003}.hist-modal-title{font-size:16px;font-weight:750;color:#1f3547}.hist-modal-sub{font-size:11px;color:#718096;margin:4px 0 16px}.hist-modal-field{margin-bottom:13px}.hist-modal-field label{display:block;font-size:11px;font-weight:700;margin-bottom:5px;color:#4b5b68}
@media(max-width:900px){.hist-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}.hist-charts{grid-template-columns:1fr}.hist-filter-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.hist-head{align-items:flex-start}}
@media(max-width:520px){.hist-page{padding:10px}.hist-head{padding:10px}.hist-brand img{width:44px}.hist-title{font-size:16px}.hist-kpis{gap:7px}.hist-kpi{padding:10px}.hist-kpi-value{font-size:17px}.hist-filter-grid{grid-template-columns:1fr 1fr}.hist-actions{grid-column:1/-1}.hist-actions .hist-btn{flex:1}}
</style>

<div class="hist-page">
    <div class="hist-head">
        <div class="hist-brand">
            <img src="{{ asset('icons/valle-fertil-logo-transparente.png') }}" alt="Valle Fértil">
            <div><div class="hist-title">Historial de órdenes completadas</div><div class="hist-sub">Consulta, auditoría y trazabilidad de órdenes cerradas</div></div>
        </div>
        <div class="hist-date">Actualizado: {{ now()->format('d/m/Y H:i') }}</div>
    </div>

    <div class="hist-kpis">
        <div class="hist-kpi"><div class="hist-kpi-label">Órdenes encontradas</div><div class="hist-kpi-value">{{ number_format($totalCount ?? $orders->total()) }}</div><div class="hist-kpi-note">Según los filtros aplicados</div></div>
        <div class="hist-kpi"><div class="hist-kpi-label">Total facturado</div><div class="hist-kpi-value">S/ {{ number_format($facturado ?? 0,2) }}</div><div class="hist-kpi-note">Suma de las órdenes filtradas</div></div>
        <div class="hist-kpi"><div class="hist-kpi-label">Ticket promedio</div><div class="hist-kpi-value">S/ {{ number_format($promedioT,2) }}</div><div class="hist-kpi-note">Importe promedio por orden</div></div>
        <div class="hist-kpi"><div class="hist-kpi-label">Subtotal / IGV</div><div class="hist-kpi-value">S/ {{ number_format($subtotalGeneral ?? 0,2) }}</div><div class="hist-kpi-note">IGV: S/ {{ number_format($igvGeneral ?? 0,2) }}</div></div>
    </div>

    <div class="hist-charts">
        <div class="hist-panel"><div class="hist-panel-title">Facturación mensual · últimos seis meses</div><div class="hist-chart-wrap"><canvas id="chartMes"></canvas></div></div>
        <div class="hist-panel"><div class="hist-panel-title">Distribución por tipo de orden</div><div class="hist-chart-wrap"><canvas id="chartTipo"></canvas></div></div>
    </div>

    <div class="hist-filter">
        <form method="GET" id="filterForm">
            <div class="hist-filter-grid">
                <div class="hist-field"><label for="fecha_inicio">Fecha de pedido desde</label><input id="fecha_inicio" class="hist-input" type="date" name="fecha_inicio" value="{{ request('fecha_inicio') }}"></div>
                <div class="hist-field"><label for="fecha_fin">Fecha de pedido hasta</label><input id="fecha_fin" class="hist-input" type="date" name="fecha_fin" value="{{ request('fecha_fin') }}"></div>
                <div class="hist-field"><label for="cliente">Cliente / orden / usuario</label><input id="cliente" class="hist-input" type="text" name="cliente" placeholder="Buscar..." value="{{ request('cliente') }}"></div>
                <div class="hist-field"><label for="tipo_orden">Tipo de orden</label><select id="tipo_orden" class="hist-input" name="tipo_orden"><option value="">Todos los tipos</option>@foreach(($tiposOrden ?? collect()) as $tipo)<option value="{{ $tipo }}" @selected(request('tipo_orden') === $tipo)>{{ $tipo }}</option>@endforeach</select></div>
                <div class="hist-actions"><button class="hist-btn hist-btn-primary" type="submit">⌕ Filtrar</button><a class="hist-btn hist-btn-light" href="{{ url()->current() }}">Limpiar</a></div>
            </div>
        </form>
    </div>

    <div class="hist-table-panel">
        <div class="hist-table-head"><div class="hist-table-title">Registro detallado de órdenes</div><div class="hist-count">{{ $orders->total() }} registros · {{ $orders->count() }} visibles</div></div>
        @if($orders->isEmpty())
            <div class="hist-empty">No se encontraron órdenes con los filtros seleccionados.</div>
        @else
        <div class="hist-table-scroll">
            <table class="hist-table">
                <thead><tr>
                    <th><a href="{{ $sortLink('numero_orden') }}">N.º orden{{ $sortMark('numero_orden') }}</a></th>
                    <th><a href="{{ $sortLink('order_interna') }}">N.º interno{{ $sortMark('order_interna') }}</a></th>
                    <th><a href="{{ $sortLink('cliente') }}">Cliente{{ $sortMark('cliente') }}</a></th>
                    <th><a href="{{ $sortLink('tipo_orden') }}">Tipo{{ $sortMark('tipo_orden') }}</a></th>
                    <th><a href="{{ $sortLink('fecha_pedido') }}">Fecha pedido{{ $sortMark('fecha_pedido') }}</a></th>
                    <th><a href="{{ $sortLink('fecha_entrega') }}">Fecha entrega{{ $sortMark('fecha_entrega') }}</a></th>
                    <th><a href="{{ $sortLink('fecha_cierre') }}">Fecha cierre{{ $sortMark('fecha_cierre') }}</a></th>
                    <th><a href="{{ $sortLink('creador') }}">Creado por{{ $sortMark('creador') }}</a></th>
                    <th>Estado</th><th>Factura</th><th>Guía</th><th>Observaciones</th>
                    <th>Ítems</th><th><a href="{{ $sortLink('subtotal') }}">Subtotal{{ $sortMark('subtotal') }}</a></th>
                    <th><a href="{{ $sortLink('igv') }}">IGV{{ $sortMark('igv') }}</a></th><th><a href="{{ $sortLink('total') }}">Total{{ $sortMark('total') }}</a></th>
                    <th><a href="{{ $sortLink('created_at') }}">Creación{{ $sortMark('created_at') }}</a></th><th>Última actualización</th>@if($puedeEditar)<th>Acciones</th>@endif
                </tr></thead>
                <tbody>
                @foreach($orders as $order)
                    <tr>
                        <td><div class="hist-main">{{ $order->numero_orden ?: '—' }}</div><div class="hist-muted">ID: {{ $order->id }}</div></td>
                        <td>{{ $order->order_interna ?: '—' }}</td>
                        <td><div class="hist-main">{{ $order->client->razon_social ?? 'Sin cliente' }}</div><div class="hist-muted">Cliente ID: {{ $order->client_id ?? '—' }}</div></td>
                        <td>{{ $order->tipo_orden ?: '—' }}</td>
                        <td>{{ $order->fecha_pedido ? \Carbon\Carbon::parse($order->fecha_pedido)->format('d/m/Y') : '—' }}</td>
                        <td>{{ $order->fecha_entrega ? \Carbon\Carbon::parse($order->fecha_entrega)->format('d/m/Y') : '—' }}</td>
                        <td>{{ $order->fecha_cierre ? \Carbon\Carbon::parse($order->fecha_cierre)->format('d/m/Y') : '—' }}</td>
                        <td>{{ $order->creator->name ?? ('Usuario ID: '.($order->created_by ?? '—')) }}</td>
                        <td><span class="hist-badge">{{ $order->estado }}</span></td>
                        <td>{{ $order->factura_asociada ?: '—' }}</td><td>{{ $order->guia_asociada ?: '—' }}</td>
                        <td class="hist-observation" title="{{ $order->observaciones }}">{{ $order->observaciones ?: '—' }}</td>
                        <td>{{ $order->details->count() }}</td>
                        <td>S/ {{ number_format((float)$order->subtotal,2) }}</td><td>S/ {{ number_format((float)$order->igv,2) }}</td><td class="hist-money">S/ {{ number_format((float)$order->total,2) }}</td>
                        <td>{{ $order->created_at ? $order->created_at->format('d/m/Y H:i') : '—' }}</td><td>{{ $order->updated_at ? $order->updated_at->format('d/m/Y H:i') : '—' }}</td>
                        @if($puedeEditar)
                        <td><div class="hist-row-actions">
                            <a class="hist-small-btn hist-btn-edit" href="{{ route('orders.edit', $order) }}"><span class="hist-ico">✎</span>Editar</a>
                            @if($esAdmin)
                            <a class="hist-small-btn hist-btn-operario" href="{{ route('orders.operario', $order) }}"><span class="hist-ico">♙</span>Operario</a>
                            <a class="hist-small-btn hist-btn-pdf" href="{{ route('orders.pdf', $order) }}" target="_blank" rel="noopener"><span class="hist-ico">▤</span>PDF</a>
                            <button type="button" class="hist-small-btn hist-btn-docs btn-asociar-documentos" data-id="{{ $order->id }}" data-numero="{{ $order->numero_orden }}" data-factura="{{ $order->factura_asociada }}" data-guia="{{ $order->guia_asociada }}"><span class="hist-ico">▣</span>Factura / guía</button>
                            @endif
                        </div></td>
                        @endif
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div class="hist-pagination">{{ $orders->links() }}</div>
        @endif
    </div>
</div>

@if($esAdmin)
<div class="hist-modal" id="modalDocumentos">
    <div class="hist-modal-card">
        <div class="hist-modal-title">Asociar factura y guía</div><div class="hist-modal-sub" id="modalNumeroOrden"></div>
        <form id="formDocumentos" method="POST">@csrf @method('PUT')
            <div class="hist-modal-field"><label for="inputFactura">Factura asociada</label><input class="hist-input" type="text" name="factura_asociada" id="inputFactura" placeholder="Ej.: F001-00012345"></div>
            <div class="hist-modal-field"><label for="inputGuia">Guía asociada</label><input class="hist-input" type="text" name="guia_asociada" id="inputGuia" placeholder="Ej.: T001-00012345"></div>
            <div class="hist-actions" style="justify-content:flex-end;margin-top:17px"><button type="button" class="hist-btn hist-btn-light" id="cerrarModalDocumentos">Cancelar</button><button type="submit" class="hist-btn hist-btn-primary">Guardar</button></div>
        </form>
    </div>
</div>
@endif

<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.js"></script>
<script>
(function(){
    const modal=document.getElementById('modalDocumentos');
    const form=document.getElementById('formDocumentos');
    if(modal && form){
        const factura=document.getElementById('inputFactura');
        const guia=document.getElementById('inputGuia');
        document.querySelectorAll('.btn-asociar-documentos').forEach(btn=>btn.addEventListener('click',function(){
            factura.value=this.dataset.factura||''; guia.value=this.dataset.guia||'';
            document.getElementById('modalNumeroOrden').textContent='Orden: '+(this.dataset.numero||'');
            form.action='/orders/'+this.dataset.id+'/documentos'; modal.style.display='flex';
        }));
        function closeModal(){modal.style.display='none';}
        document.getElementById('cerrarModalDocumentos').addEventListener('click',closeModal);
        modal.addEventListener('click',e=>{if(e.target===modal)closeModal();});
    }
})();
const chartMeses=@json($meses); const chartMontos=@json($montos); const chartCantOrd=@json($cantOrd);
const tipoLabels=@json($tipoLabels); const tipoData=@json($tipoData);
if(window.Chart){
    new Chart(document.getElementById('chartMes'),{type:'bar',data:{labels:chartMeses,datasets:[
        {label:'Facturación S/',data:chartMontos,backgroundColor:'#278653',borderRadius:5,yAxisID:'y'},
        {label:'Órdenes',data:chartCantOrd,type:'line',borderColor:'#e0a43b',backgroundColor:'#e0a43b',pointRadius:3,tension:.3,yAxisID:'y1'}
    ]},options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{position:'bottom',labels:{boxWidth:9,font:{size:10}}}},scales:{x:{grid:{display:false},ticks:{font:{size:10}}},y:{beginAtZero:true,ticks:{font:{size:10},callback:v=>'S/ '+Number(v).toLocaleString('es-PE')}},y1:{beginAtZero:true,position:'right',grid:{display:false},ticks:{precision:0,font:{size:10}}}}}});
    new Chart(document.getElementById('chartTipo'),{type:'doughnut',data:{labels:tipoLabels,datasets:[{data:tipoData,backgroundColor:['#278653','#3978a8','#d69a36','#8b6db0','#5e9c9a','#9b7770'],borderColor:'#fff',borderWidth:2}]},options:{responsive:true,maintainAspectRatio:false,cutout:'62%',plugins:{legend:{position:'bottom',labels:{boxWidth:9,font:{size:10}}}}}});
}
</script>
@endsection
