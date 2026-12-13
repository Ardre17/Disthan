@extends('layouts.app')
@section('title', 'Tiempos por producto | DISTAN')
@section('content')
<style>
.pt{min-height:calc(100vh - 40px);margin:-20px;padding:24px;background:#080f1e;color:#e5edf8;font-family:Inter,system-ui,sans-serif}
.pt-muted{color:#8291aa}.pt-card{background:#111d31;border:1px solid #1d2d47;border-radius:15px}.pt-btn{display:inline-flex;align-items:center;gap:6px;background:#172840;border:1px solid #2b405e;color:#dce7f7;border-radius:9px;padding:9px 13px;font-size:12px;text-decoration:none;cursor:pointer}.pt-filter,.pt-input{background:#0c1729;border:1px solid #263752;color:#dce7f7;border-radius:8px;padding:9px 11px;width:100%}
.pt-table{width:100%;border-collapse:collapse;min-width:1120px}.pt-table th{font-size:10px;letter-spacing:.08em;color:#8291aa;text-align:left;padding:14px;background:#0c1729;position:sticky;top:0}.pt-table td{padding:13px 14px;border-top:1px solid #1d2d47;font-size:12px;vertical-align:middle}.pt-time{font-size:15px;font-weight:850;font-variant-numeric:tabular-nums;white-space:nowrap}.pt-up{color:#4ade80}.pt-down{color:#f87171}.pt-neutral{color:#94a3b8}.pt-scroll{overflow:auto;max-height:68vh}.pt-tag{display:inline-block;border-radius:99px;padding:5px 9px;font-size:10px;font-weight:800;white-space:nowrap}.pt-edit{display:flex;gap:5px;align-items:center;min-width:170px}.pt-edit input{width:75px}.pt-kpi{padding:16px}.pt-kpi small{display:block;color:#8291aa;font-size:10px;font-weight:800;letter-spacing:.1em}.pt-kpi strong{display:block;font-size:27px;margin-top:6px}
@media(max-width:700px){.pt{padding:14px}}
</style>
<div class="pt">
 <header style="display:flex;justify-content:space-between;align-items:center;gap:14px;flex-wrap:wrap;margin-bottom:20px">
  <div><div style="font-size:10px;letter-spacing:.22em;color:#60a5fa;font-weight:900">DISTAN / CENTRO DE CONTROL</div><h1 style="font-size:25px;font-weight:900;margin:5px 0;color:#f8fafc">Tiempos por producto</h1><div class="pt-muted" style="font-size:12px">Comparativo de estándar contra el último armado finalizado · Datos de cronómetros</div></div>
  <div style="display:flex;gap:8px;flex-wrap:wrap"><a class="pt-btn" href="{{ route('preparation.monitor') }}">← Monitoreo</a><a class="pt-btn" href="{{ route('preparation.monitor.history') }}">◷ Historial</a></div>
 </header>
 @if(session('success'))<div class="pt-card" style="padding:12px 15px;margin-bottom:14px;color:#86efac">{{ session('success') }}</div>@endif
 <form method="GET" action="{{ route('preparation.monitor.product-times') }}" class="pt-card" style="padding:14px;margin-bottom:14px;display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:10px">
  <label style="font-size:10px;color:#91a2bc">TIPO DE PEDIDO<select class="pt-filter" name="tipo_orden"><option value="">Todos los tipos</option>@foreach($tipos as $tipo)<option value="{{ $tipo }}" @selected(request('tipo_orden')===$tipo)>{{ $tipo }}</option>@endforeach</select></label>
  <label style="font-size:10px;color:#91a2bc">DESDE<input class="pt-filter" type="date" name="desde" value="{{ request('desde') }}"></label>
  <label style="font-size:10px;color:#91a2bc">HASTA<input class="pt-filter" type="date" name="hasta" value="{{ request('hasta') }}"></label>
  <div style="display:flex;align-items:end;gap:8px"><button class="pt-btn" type="submit">Aplicar filtros</button><a class="pt-btn" href="{{ route('preparation.monitor.product-times') }}">Limpiar</a></div>
 </form>
 <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:11px;margin-bottom:14px">
  <div class="pt-card pt-kpi"><small>PRODUCTOS CON REGISTROS</small><strong>{{ $summary['products'] }}</strong></div>
  <div class="pt-card pt-kpi"><small>REVISAR ARMADO</small><strong style="color:#4ade80">{{ $summary['review'] }}</strong></div>
  <div class="pt-card pt-kpi"><small>VALIDAR REGISTRO</small><strong style="color:#f87171">{{ $summary['validate'] }}</strong></div>
  <div class="pt-card pt-kpi"><small>DENTRO DEL RANGO</small><strong style="color:#38bdf8">{{ $summary['normal'] }}</strong></div>
 </div>
 <section class="pt-card" style="overflow:hidden">
  <div style="padding:16px 18px;display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap"><div><strong>Panel de variación</strong><div class="pt-muted" style="font-size:11px;margin-top:4px">↑ Más tiempo = revisar armado · ↓ Menos tiempo = validar el registro cuando la mejora es grande</div></div><span class="pt-muted" style="font-size:11px">{{ $rows->count() }} productos</span></div>
  <div class="pt-scroll"><table class="pt-table"><thead><tr><th>PRODUCTO</th><th>TIEMPO ESTÁNDAR</th><th>ÚLTIMO TIEMPO</th><th>VARIACIÓN</th><th>CAMBIO %</th><th>PROMEDIO HISTÓRICO</th><th>REGISTROS</th><th>INDICACIÓN</th><th>AJUSTAR ESTÁNDAR</th></tr></thead><tbody>
  @forelse($rows as $row)
   @php($up = $row->variation !== null && $row->variation > 0)
   @php($large = $row->variation !== null && abs($row->variation) >= 10)
   <tr>
    <td><strong>{{ $row->producto }}</strong><div class="pt-muted" style="font-size:10px;margin-top:4px">SKU: {{ $row->sku }}</div></td>
    <td><span class="pt-time">{{ $row->standard_seconds ? gmdate('H:i:s', $row->standard_seconds) : '—' }}</span><div class="pt-muted" style="font-size:10px">{{ $row->source === 'MANUAL' ? 'Estándar manual' : ($row->source === 'AUTO' ? 'Calculado del histórico' : 'Sin referencia') }}</div></td>
    <td><span class="pt-time">{{ gmdate('H:i:s', $row->latest_seconds) }}</span><div class="pt-muted" style="font-size:10px">Último armado</div></td>
    <td>@if($row->variation === null)<span class="pt-neutral">—</span>@elseif($up)<span class="pt-up" style="font-size:20px;font-weight:900">↑</span><span class="pt-up"> +{{ gmdate('H:i:s', abs($row->latest_seconds - ($row->standard_seconds ?? 0))) }}</span>@else<span class="pt-down" style="font-size:20px;font-weight:900">↓</span><span class="pt-down"> -{{ gmdate('H:i:s', abs($row->latest_seconds - ($row->standard_seconds ?? 0))) }}</span>@endif</td>
    <td>@if($row->variation === null)<span class="pt-neutral">Sin estándar</span>@else<span class="pt-time {{ $up ? 'pt-up' : 'pt-down' }}">{{ $up ? '+' : '' }}{{ number_format($row->variation, 1) }}%</span>@endif</td>
    <td><span class="pt-time">{{ gmdate('H:i:s', $row->average_seconds) }}</span></td>
    <td><strong>{{ $row->records }}</strong></td>
    <td><span class="pt-tag" style="background:{{ $row->signal === 'REVISAR ARMADO' ? '#14532d' : ($row->signal === 'VALIDAR REGISTRO' ? '#7f1d1d' : '#263752') }};color:{{ $row->signal === 'REVISAR ARMADO' ? '#86efac' : ($row->signal === 'VALIDAR REGISTRO' ? '#fecaca' : '#cbd5e1') }}">{{ $row->signal }}</span><div class="pt-muted" style="font-size:10px;margin-top:5px;max-width:230px">{{ $row->message }}</div></td>
    <td>@if($row->standard_seconds)<form class="pt-edit" method="POST" action="{{ route('preparation.monitor.product-times.standard', $row->product_id) }}">@csrf @method('PUT')<input class="pt-input" type="number" name="standard_minutes" min="0.01" step="0.01" value="{{ number_format($row->standard_seconds / 60, 2, '.', '') }}" aria-label="Minutos estándar"><button class="pt-btn" type="submit">Guardar</button></form>@else<span class="pt-muted">Aún sin histórico</span>@endif</td>
   </tr>
  @empty<tr><td colspan="9" style="text-align:center;padding:40px;color:#8291aa">No hay armados finalizados con sesiones de cronómetro válidas para estos filtros.</td></tr>@endforelse
  </tbody></table></div>
  <div style="padding:13px 18px;border-top:1px solid #1d2d47;color:#8291aa;font-size:10px;line-height:1.6">Criterio: cada línea finalizada se mide con el promedio de sus sesiones individuales, descontando pausas. El estándar automático se fija una sola vez con el promedio histórico disponible; los cambios manuales quedan como referencia prioritaria. Una variación absoluta de 10% o más genera una indicación de revisión.</div>
 </section>
</div>
@endsection
