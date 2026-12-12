@extends('layouts.app')
@section('title', 'Histórico de preparación | DISTAN')
@section('content')
<style>
.ph{min-height:calc(100vh - 40px);margin:-20px;padding:24px;background:#080f1e;color:#e5edf8;font-family:Inter,system-ui,sans-serif}
.ph-card{background:#111d31;border:1px solid #1d2d47;border-radius:16px}.ph-muted{color:#8291aa}
.ph-input{background:#0c1729;border:1px solid #263752;color:#dce7f7;border-radius:9px;padding:9px 11px;width:100%}
.ph-btn{background:#172840;border:1px solid #2b405e;color:#dce7f7;border-radius:9px;padding:9px 13px;font-size:12px;text-decoration:none;display:inline-block}
.ph-tab{padding:10px 16px;border-radius:10px 10px 0 0;text-decoration:none;color:#9aabc3;font-size:12px;font-weight:800}.ph-tab.active{background:#164e38;color:#86efac;border:1px solid #276749;border-bottom:0}
.ph-table{width:100%;border-collapse:collapse;min-width:760px}.ph-table th{font-size:10px;letter-spacing:.09em;color:#8291aa;text-align:left;padding:13px;background:#0c1729}.ph-table td{padding:14px;border-top:1px solid #1d2d47;font-size:12px}
@media(max-width:700px){.ph{padding:15px}}
</style>
<div class="ph">
 <header style="margin-bottom:18px"><div style="font-size:10px;letter-spacing:.22em;color:#60a5fa;font-weight:900">DISTAN / CENTRO DE CONTROL</div><h1 style="font-size:25px;font-weight:900;margin:5px 0;color:#f8fafc">Histórico de preparación</h1><div class="ph-muted" style="font-size:12px">Consulta de pedidos cerrados y sus tiempos registrados</div></header>
 <div style="display:flex;gap:5px;border-bottom:1px solid #1d2d47;margin-bottom:16px"><a class="ph-tab" href="{{ route('preparation.monitor') }}">Activos</a><a class="ph-tab active" href="{{ route('preparation.monitor.history') }}">Histórico</a></div>
 <form method="GET" action="{{ route('preparation.monitor.history') }}" class="ph-card" style="padding:14px;margin-bottom:16px;display:grid;grid-template-columns:repeat(auto-fit,minmax(145px,1fr));gap:10px">
  <label style="font-size:10px;color:#91a2bc">BUSCAR PEDIDO / CLIENTE<input class="ph-input" name="buscar" value="{{ request('buscar') }}" placeholder="Número o cliente"></label>
  <label style="font-size:10px;color:#91a2bc">TIPO<select class="ph-input" name="tipo_orden"><option value="">Todos</option>@foreach($tipos as $tipo)<option value="{{ $tipo }}" @selected(request('tipo_orden')===$tipo)>{{ $tipo }}</option>@endforeach</select></label>
  <label style="font-size:10px;color:#91a2bc">DESDE<input class="ph-input" type="date" name="desde" value="{{ request('desde') }}"></label>
  <label style="font-size:10px;color:#91a2bc">HASTA<input class="ph-input" type="date" name="hasta" value="{{ request('hasta') }}"></label>
  <div style="display:flex;align-items:end;gap:8px"><button class="ph-btn">Buscar</button><a class="ph-btn" href="{{ route('preparation.monitor.history') }}">Limpiar</a></div>
 </form>
 <section class="ph-card" style="overflow:hidden">
  <div style="padding:16px 18px;display:flex;justify-content:space-between"><strong>Pedidos cerrados</strong><span class="ph-muted" style="font-size:11px">{{ $pedidos->total() }} pedidos</span></div>
  <div style="overflow:auto"><table class="ph-table"><thead><tr><th>PEDIDO</th><th>TIPO</th><th>CLIENTE</th><th>FECHA</th><th>CONSULTA</th></tr></thead><tbody>
  @forelse($pedidos as $pedido)
   <tr><td><strong>{{ $pedido->numero_orden ?? ('PED-'.$pedido->id) }}</strong></td><td>{{ $pedido->tipo_orden }}</td><td>{{ $pedido->client?->razon_social ?? $pedido->client?->nombre ?? '—' }}</td><td>{{ $pedido->fecha_pedido ? \Illuminate\Support\Carbon::parse($pedido->fecha_pedido)->format('d/m/Y') : '—' }}</td><td><a class="ph-btn" href="{{ route('preparation.monitor.history.show', $pedido->id) }}">Ver tiempos y productos →</a></td></tr>
  @empty<tr><td colspan="5" style="text-align:center;padding:35px;color:#8291aa">No se encontraron pedidos cerrados.</td></tr>@endforelse
  </tbody></table></div>
  <div style="padding:14px">{{ $pedidos->links() }}</div>
 </section>
</div>
@endsection
