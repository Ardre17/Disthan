@extends('layouts.app')
@section('title', 'Monitoreo de preparación | DISTAN')
@section('content')
<style>
.pm{min-height:calc(100vh - 40px);margin:-20px;padding:24px;background:#080f1e;color:#e5edf8;font-family:Inter,system-ui,sans-serif}
.pm-muted{color:#8291aa}.pm-card{background:#111d31;border:1px solid #1d2d47;border-radius:16px}
.pm-kpi{padding:17px}.pm-kpi small{display:block;color:#8291aa;font-size:10px;font-weight:800;letter-spacing:.11em}.pm-kpi strong{display:block;font-size:29px;margin-top:7px;color:#f8fafc}
.pm-filter{background:#0c1729;border:1px solid #263752;color:#dce7f7;border-radius:9px;padding:9px 11px;width:100%}
.pm-table{width:100%;border-collapse:collapse;min-width:900px}.pm-table th{font-size:10px;letter-spacing:.09em;color:#8291aa;text-align:left;padding:13px 14px;background:#0c1729;position:sticky;top:0}
.pm-table td{padding:13px 14px;border-top:1px solid #1d2d47;font-size:12px}.pm-pill{border-radius:99px;padding:5px 9px;font-size:10px;font-weight:800;white-space:nowrap}
.pm-time{color:#67e8f9;font-variant-numeric:tabular-nums;font-weight:800;font-size:15px}.pm-bar{height:6px;border-radius:99px;background:#263752;overflow:hidden}.pm-bar span{display:block;height:100%;background:#22c55e}
.pm-scroll{overflow:auto;max-height:58vh}.pm-btn{background:#172840;border:1px solid #2b405e;color:#dce7f7;border-radius:9px;padding:9px 13px;font-size:12px;text-decoration:none;display:inline-block}
.pm-tab{padding:10px 16px;border-radius:10px 10px 0 0;text-decoration:none;color:#9aabc3;font-size:12px;font-weight:800}
.pm-tab.active{background:#164e38;color:#86efac;border:1px solid #276749;border-bottom:0}
@media(max-width:700px){.pm{padding:15px}.pm-kpi strong{font-size:23px}}
</style>
<div class="pm">
 <header style="display:flex;justify-content:space-between;gap:16px;align-items:center;flex-wrap:wrap;margin-bottom:18px">
  <div><div style="font-size:10px;letter-spacing:.22em;color:#60a5fa;font-weight:900">DISTAN / CENTRO DE CONTROL</div>
   <h1 style="font-size:25px;font-weight:900;margin:5px 0 2px;color:#f8fafc">Monitoreo de preparación</h1>
   <div class="pm-muted" style="font-size:12px">Seguimiento de pedidos activos, tiempos y colaboradores</div></div>
  <div style="display:flex;align-items:center;gap:8px"><span style="width:8px;height:8px;border-radius:50%;background:#34d399"></span><span style="font-size:11px;color:#86efac;font-weight:800">PANEL ACTUALIZADO</span><button class="pm-btn" onclick="location.reload()">↻ Actualizar</button></div>
 </header>
 <div style="display:flex;gap:5px;border-bottom:1px solid #1d2d47;margin-bottom:16px">
  <a class="pm-tab active" href="{{ route('preparation.monitor') }}">Activos</a>
  <a class="pm-tab" href="{{ route('preparation.monitor.history') }}">Histórico</a>
 </div>
 <form method="GET" action="{{ route('preparation.monitor') }}" class="pm-card" style="padding:14px;margin-bottom:16px;display:grid;grid-template-columns:repeat(auto-fit,minmax(145px,1fr));gap:10px">
  <label style="font-size:10px;color:#91a2bc">TIPO DE PEDIDO<select class="pm-filter" name="tipo_orden"><option value="">Todos los tipos</option>@foreach($tipos as $tipo)<option value="{{ $tipo }}" @selected(request('tipo_orden')===$tipo)>{{ $tipo }}</option>@endforeach</select></label>
  <label style="font-size:10px;color:#91a2bc">DESDE<input class="pm-filter" type="date" name="desde" value="{{ request('desde') }}"></label>
  <label style="font-size:10px;color:#91a2bc">HASTA<input class="pm-filter" type="date" name="hasta" value="{{ request('hasta') }}"></label>
  <div style="display:flex;align-items:end;gap:8px"><button class="pm-btn" type="submit">Aplicar filtros</button><a class="pm-btn" href="{{ route('preparation.monitor') }}">Limpiar</a></div>
 </form>
 <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px;margin-bottom:16px">
  <div class="pm-card pm-kpi"><small>PEDIDOS ACTIVOS</small><strong>{{ $resumen['pedidos'] }}</strong></div>
  <div class="pm-card pm-kpi"><small>PRODUCTOS EN PROCESO</small><strong style="color:#38bdf8">{{ $resumen['en_proceso'] }}</strong></div>
  <div class="pm-card pm-kpi"><small>PRODUCTOS PENDIENTES</small><strong style="color:#fbbf24">{{ $resumen['pendientes'] }}</strong></div>
  <div class="pm-card pm-kpi"><small>COLABORADORES IDENTIFICADOS</small><strong style="color:#c4b5fd">{{ $resumen['colaboradores'] }}</strong></div>
 </div>
 <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px;margin-bottom:16px">
 @forelse($promedios as $tipo=>$segundos)<div class="pm-card pm-kpi"><small>PROMEDIO DE PRODUCTOS FINALIZADOS · {{ $tipo }}</small><strong style="color:#fbbf24;font-variant-numeric:tabular-nums">{{ gmdate('H:i:s',$segundos) }}</strong><div class="pm-muted" style="font-size:10px;margin-top:5px">Por línea de producto · pedidos aún activos</div></div>
 @empty<div class="pm-card pm-kpi"><small>PROMEDIOS</small><div class="pm-muted" style="font-size:12px;margin-top:8px">Todavía no hay tiempos finalizados disponibles.</div></div>@endforelse
 </div>
 <section class="pm-card" style="overflow:hidden">
  <div style="padding:16px 18px;display:flex;justify-content:space-between;align-items:center"><div><strong>Productos de pedidos activos</strong><div class="pm-muted" style="font-size:11px;margin-top:3px">Los pedidos cerrados pasan automáticamente al Histórico</div></div><span class="pm-muted" style="font-size:11px">{{ $items->count() }} registros</span></div>
  <div class="pm-scroll"><table class="pm-table"><thead><tr><th>PEDIDO / TIPO</th><th>PRODUCTO</th><th>CANTIDAD</th><th>COLABORADOR</th><th>TIEMPO</th><th>ESTADO</th></tr></thead><tbody>
  @forelse($items as $item)
   @php($color=$item['estado_preparacion']==='FINALIZADO'?'#34d399':($item['estado_preparacion']==='EN PROCESO'?'#38bdf8':'#fbbf24'))
   <tr><td><strong>{{ $item['pedido'] }}</strong><div class="pm-muted" style="font-size:10px;margin-top:4px">{{ $item['tipo'] }} · {{ $item['cliente'] }}</div></td>
   <td><strong>{{ $item['producto'] }}</strong><div class="pm-muted" style="font-size:10px;margin-top:4px">SKU: {{ $item['sku'] }}</div></td>
   <td><strong>{{ $item['preparada'] }} / {{ $item['solicitada'] }}</strong><div class="pm-bar" style="margin-top:7px;width:100px"><span style="width:{{ $item['solicitada']>0?min(100,($item['preparada']/$item['solicitada'])*100):0 }}%"></span></div></td>
   <td>{{ $item['colaborador'] }}</td><td><span class="pm-time">{{ is_null($item['segundos'])?'Sin tiempo':gmdate('H:i:s',$item['segundos']) }}</span></td>
   <td><span class="pm-pill" style="background:{{ $color }}20;color:{{ $color }}">{{ $item['estado_preparacion'] }}</span></td></tr>
  @empty<tr><td colspan="6" style="text-align:center;padding:38px;color:#8291aa">No hay pedidos activos para los filtros seleccionados.</td></tr>@endforelse
  </tbody></table></div>
  <div style="padding:12px 18px;border-top:1px solid #1d2d47;color:#64748b;font-size:10px">Los tiempos usan inicio_preparacion y fin_preparacion existentes. Sin hora de inicio no se calcula duración.</div>
 </section>
</div>
<script>setTimeout(()=>location.reload(),30000);</script>
@endsection
