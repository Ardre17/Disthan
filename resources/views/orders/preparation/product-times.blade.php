@extends('layouts.app')
@section('title', 'Tiempos por producto | DISTAN')
@section('content')
<style>
/* Tiempos por producto: tema oscuro consistente con el monitor de preparación. */
body:has(.pt){background:#080f1e!important}
.pt{min-height:calc(100vh - 110px);margin:-20px;padding:24px;background:#080f1e;color:#e5edf8;font-family:Inter,system-ui,sans-serif}
.pt-muted,.pt-subtitle{color:#8291aa!important}
.pt-card{background:#111d31!important;border:1px solid #1d2d47!important;border-radius:15px;box-shadow:0 1px 2px rgba(0,0,0,.16);color:#e5edf8}
.pt-btn{display:inline-flex;align-items:center;gap:6px;background:#172840;border:1px solid #2b405e;color:#dce7f7;border-radius:9px;padding:9px 13px;font-size:12px;text-decoration:none;cursor:pointer}
.pt-btn:hover{background:#223a5b;color:#fff}
.pt-filter,.pt-input{background:#0c1729!important;border:1px solid #263752!important;color:#dce7f7!important;border-radius:8px;padding:9px 11px;width:100%}
.pt-filter option{background:#0c1729;color:#dce7f7}
.pt-table,.pt-detail-table{width:100%;border-collapse:collapse;min-width:1120px}
.pt-table th,.pt-detail-table th{font-size:10px;letter-spacing:.08em;color:#a8b6ca!important;text-align:left;padding:14px;background:#0c1729!important;position:sticky;top:0}
.pt-table td,.pt-detail-table td{padding:13px 14px;border-top:1px solid #1d2d47!important;font-size:12px;vertical-align:middle;color:#e5edf8}
.pt-time{font-size:15px;font-weight:850;font-variant-numeric:tabular-nums;white-space:nowrap;color:#67e8f9}
.pt-up{color:#f87171!important}.pt-down{color:#4ade80!important}.pt-neutral{color:#a8b6ca!important}
.pt-scroll{overflow:auto;max-height:68vh}.pt-tag{display:inline-block;border-radius:99px;padding:5px 9px;font-size:10px;font-weight:800;white-space:nowrap}
.pt-edit{display:flex;gap:5px;align-items:center;min-width:170px}.pt-edit input{width:85px}
.pt-good{color:#4ade80!important}.pt-warn{color:#fbbf24!important}
.pt-kpi{padding:16px}.pt-kpi small{display:block;color:#a8b6ca!important;font-size:10px;font-weight:800;letter-spacing:.1em}.pt-kpi strong{display:block;font-size:27px;margin-top:6px;color:#f8fafc!important}
.pt h1{color:#f8fafc!important}
.pt label{color:#a8b6ca!important}
.pt [style*="color:#64748b"],.pt [style*="color: #64748b"]{color:#8291aa!important}
.pt [style*="color:#0f172a"],.pt [style*="color: #0f172a"]{color:#f8fafc!important}
.pt [style*="background:#f8fafc"],.pt [style*="background: #f8fafc"]{background:#0c1729!important;border-color:#263752!important}
.pt [style*="border-top:1px solid #e2e8f0"]{border-top-color:#1d2d47!important}
@media(max-width:700px){.pt{padding:14px}}
</style>
<div class="pt">
 <header style="display:flex;justify-content:space-between;align-items:center;gap:14px;flex-wrap:wrap;margin-bottom:20px">
  <div><div style="font-size:10px;letter-spacing:.22em;color:#2563eb;font-weight:900">DISTAN / CENTRO DE CONTROL</div><h1 style="font-size:25px;font-weight:900;margin:5px 0;color:#0f172a">Tiempos por producto</h1><div class="pt-muted" style="font-size:12px">Rendimiento individual por producto · segundos efectivos por unidad</div></div>
  <div style="display:flex;gap:8px;flex-wrap:wrap"><a class="pt-btn" href="{{ route('preparation.monitor') }}">← Monitoreo</a><a class="pt-btn" href="{{ route('preparation.monitor.history') }}">◷ Historial</a></div>
 </header>
 @if(session('success'))<div class="pt-card" style="padding:12px 15px;margin-bottom:14px;color:#15803d">{{ session('success') }}</div>@endif
 <form method="GET" action="{{ route('preparation.monitor.product-times') }}" class="pt-card" style="padding:14px;margin-bottom:14px;display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:10px">
  <label style="font-size:10px;color:#64748b">TIPO DE PEDIDO<select class="pt-filter" name="tipo_orden"><option value="">Todos los tipos</option>@foreach($tipos as $tipo)<option value="{{ $tipo }}" @selected(request('tipo_orden')===$tipo)>{{ $tipo }}</option>@endforeach</select></label>
  <label style="font-size:10px;color:#64748b">DESDE<input class="pt-filter" type="date" name="desde" value="{{ request('desde') }}"></label>
  <label style="font-size:10px;color:#64748b">HASTA<input class="pt-filter" type="date" name="hasta" value="{{ request('hasta') }}"></label>
  <label style="font-size:10px;color:#64748b">OPERARIO<select class="pt-filter" name="operario"><option value="">Todos los operarios</option>@foreach($operators as $operator)<option value="{{ $operator->user_id }}" @selected((string)request('operario')===(string)$operator->user_id)>{{ $operator->operario }}</option>@endforeach</select></label>
  <label style="font-size:10px;color:#64748b">PRODUCTO / SKU<input class="pt-filter" type="search" name="producto" value="{{ request('producto') }}" placeholder="Buscar producto o SKU"></label>
  <div style="display:flex;align-items:end;gap:8px"><button class="pt-btn" type="submit">Aplicar filtros</button><a class="pt-btn" href="{{ route('preparation.monitor.product-times') }}">Limpiar</a></div>
 </form>
 <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:11px;margin-bottom:14px">
  <div class="pt-card pt-kpi"><small>PRODUCTOS CON REGISTROS</small><strong>{{ $summary['products'] }}</strong></div>
  <div class="pt-card pt-kpi"><small>OPERARIOS EN EL FILTRO</small><strong>{{ $summary['operators'] }}</strong></div>
  <div class="pt-card pt-kpi"><small>UNIDADES ATRIBUIDAS</small><strong>{{ number_format($summary['units'], 0) }}</strong></div>
  <div class="pt-card pt-kpi"><small>REVISAR ARMADO</small><strong style="color:#15803d">{{ $summary['review'] }}</strong></div>
  <div class="pt-card pt-kpi"><small>VALIDAR REGISTRO</small><strong style="color:#dc2626">{{ $summary['validate'] }}</strong></div>
  <div class="pt-card pt-kpi"><small>DENTRO DEL RANGO</small><strong style="color:#0284c7">{{ $summary['normal'] }}</strong></div>
 </div>
 <section class="pt-card" style="overflow:hidden">
  <div style="padding:16px 18px;display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap"><div><strong>Panel de variación</strong><div class="pt-muted" style="font-size:11px;margin-top:4px">El panel superior resume todos los operarios; los filtros de operario y producto se aplican al detalle individual.</div></div><span class="pt-muted" style="font-size:11px">{{ $rows->count() }} productos</span></div>
  <div class="pt-scroll"><table class="pt-table"><thead><tr><th>PRODUCTO</th><th>ESTÁNDAR / UNIDAD</th><th>ÚLTIMA MEDICIÓN / UNIDAD</th><th>VARIACIÓN</th><th>CAMBIO %</th><th>PROMEDIO PONDERADO / UNIDAD</th><th>SESIONES / UNIDADES</th><th>INDICACIÓN</th><th>AJUSTAR ESTÁNDAR</th></tr></thead><tbody>
  @forelse($rows as $row)
   @php($up = $row->variation !== null && $row->variation > 0)
   @php($large = $row->variation !== null && abs($row->variation) >= 10)
   <tr>
    <td><strong>{{ $row->producto }}</strong><div class="pt-muted" style="font-size:10px;margin-top:4px">SKU: {{ $row->sku }}</div></td>
    <td><span class="pt-time">{{ $row->standard_seconds_per_unit !== null ? number_format($row->standard_seconds_per_unit, 3) . ' s' : '—' }}</span><div class="pt-muted" style="font-size:10px">{{ $row->source === 'MANUAL' ? 'Estándar manual' : ($row->source === 'AUTO' ? 'Calculado del histórico' : 'Sin referencia') }}</div></td>
    <td><span class="pt-time">{{ number_format($row->latest_seconds_per_unit, 3) }} s</span><div class="pt-muted" style="font-size:10px">Último armado</div></td>
    <td>@if($row->variation === null)<span class="pt-neutral">—</span>@elseif($up)<span class="pt-up" style="font-size:20px;font-weight:900">↑</span><span class="pt-up"> +{{ number_format(abs($row->latest_seconds_per_unit - ($row->standard_seconds_per_unit ?? 0)), 3) }} s</span>@else<span class="pt-down" style="font-size:20px;font-weight:900">↓</span><span class="pt-down"> -{{ number_format(abs($row->latest_seconds_per_unit - ($row->standard_seconds_per_unit ?? 0)), 3) }} s</span>@endif</td>
    <td>@if($row->variation === null)<span class="pt-neutral">Sin estándar</span>@else<span class="pt-time {{ $up ? 'pt-up' : 'pt-down' }}">{{ $up ? '+' : '' }}{{ number_format($row->variation, 1) }}%</span>@endif</td>
    <td><span class="pt-time">{{ number_format($row->average_seconds_per_unit, 3) }} s</span></td>
    <td><strong>{{ $row->sessions }}</strong><div class="pt-muted" style="font-size:10px">{{ number_format($row->units, 0) }} unidades</div></td>
    <td><span class="pt-tag" style="background:{{ $row->signal === 'REVISAR ARMADO' ? '#dcfce7' : ($row->signal === 'VALIDAR REGISTRO' ? '#fee2e2' : '#e2e8f0') }};color:{{ $row->signal === 'REVISAR ARMADO' ? '#15803d' : ($row->signal === 'VALIDAR REGISTRO' ? '#991b1b' : '#334155') }}">{{ $row->signal }}</span><div class="pt-muted" style="font-size:10px;margin-top:5px;max-width:230px">{{ $row->message }}</div></td>
    <td><form class="pt-edit" method="POST" action="{{ route('preparation.monitor.product-times.standard', $row->product_id) }}">@csrf @method('PUT')<input type="hidden" name="tipo_orden" value="{{ request('tipo_orden') }}"><input type="hidden" name="desde" value="{{ request('desde') }}"><input type="hidden" name="hasta" value="{{ request('hasta') }}"><input type="hidden" name="operario" value="{{ request('operario') }}"><input type="hidden" name="producto" value="{{ request('producto') }}"><input class="pt-input" type="number" name="standard_seconds_per_unit" min="0.001" step="0.001" value="{{ $row->standard_seconds_per_unit !== null ? number_format($row->standard_seconds_per_unit, 3, '.', '') : '' }}" placeholder="s / unidad" aria-label="Segundos estándar por unidad"><button class="pt-btn" type="submit">Guardar</button></form></td>
   </tr>
  @empty<tr><td colspan="9" style="text-align:center;padding:40px;color:#64748b">No hay armados finalizados con sesiones de cronómetro válidas para estos filtros.</td></tr>@endforelse
  </tbody></table></div>
  <div style="padding:13px 18px;border-top:1px solid #e2e8f0;color:#64748b;font-size:10px;line-height:1.6">Criterio: segundos efectivos de las sesiones vinculadas divididos entre las unidades registradas por ese mismo operario. El estándar automático se recalcula con el histórico válido y respeta siempre los estándares manuales. Una variación absoluta de 10% o más genera una indicación de revisión.</div>
 </section>

 <section class="pt-card" style="overflow:hidden;margin-top:14px">
  <div style="padding:16px 18px;display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap;align-items:center">
   <div><strong>Detalle por operario</strong><div class="pt-subtitle" style="margin-top:4px">Cada fila representa el rendimiento individual de una persona en un producto.</div></div>
   <span class="pt-muted" style="font-size:11px">{{ $operatorDetails->count() }} combinaciones operario / producto</span>
  </div>
  <div class="pt-scroll"><table class="pt-detail-table"><thead><tr><th>OPERARIO</th><th>PRODUCTO</th><th>UNIDADES</th><th>TIEMPO EFECTIVO</th><th>SEG / UNIDAD</th><th>LÍNEAS</th><th>PEDIDOS</th><th>SESIONES</th><th>ÚLTIMO REGISTRO</th></tr></thead><tbody>
   @forelse($operatorDetails->sortBy('seconds_per_unit') as $detail)
    <tr><td><strong>{{ $detail->operario }}</strong><div style="margin-top:6px"><a class="pt-btn" style="padding:5px 8px;font-size:10px" target="_blank" href="{{ route('preparation.monitor.product-times.operator-report', array_merge(['user' => $detail->user_id], request()->only('tipo_orden','desde','hasta','producto'))) }}">Imprimir reporte</a></div></td><td><strong>{{ $detail->producto }}</strong><div class="pt-muted" style="font-size:10px">SKU: {{ $detail->sku }}</div></td><td><strong>{{ number_format($detail->units, 0) }}</strong></td><td>{{ gmdate('H:i:s', (int) round($detail->effective_seconds)) }}</td><td><strong class="pt-time">{{ number_format($detail->seconds_per_unit, 3) }} s</strong></td><td>{{ $detail->lines }}</td><td>{{ $detail->orders }}</td><td>{{ $detail->sessions }}</td><td>{{ \Illuminate\Support\Carbon::parse($detail->last_finished_at)->timezone('America/Lima')->format('d/m/Y H:i') }}</td></tr>
   @empty<tr><td colspan="9" style="text-align:center;padding:34px;color:#64748b">No hay cantidades vinculadas a sesiones finalizadas para los filtros seleccionados. Los registros antiguos sin asociación no se atribuyen a ningún operario.</td></tr>@endforelse
  </tbody></table></div>
  @if($fastest || $slowest)
   <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:10px;padding:14px;border-top:1px solid #e2e8f0">
    @if($fastest)<div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:12px"><div class="pt-good" style="font-size:10px;font-weight:800">MENOR TIEMPO POR UNIDAD</div><strong style="display:block;margin-top:5px">{{ $fastest->operario }}</strong><div class="pt-muted" style="font-size:11px">{{ $fastest->producto }}</div><div class="pt-time pt-good" style="margin-top:7px">{{ number_format($fastest->seconds_per_unit, 3) }} s / unidad</div></div>@endif
    @if($slowest)<div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:12px"><div class="pt-warn" style="font-size:10px;font-weight:800">MAYOR TIEMPO POR UNIDAD</div><strong style="display:block;margin-top:5px">{{ $slowest->operario }}</strong><div class="pt-muted" style="font-size:11px">{{ $slowest->producto }}</div><div class="pt-time pt-warn" style="margin-top:7px">{{ number_format($slowest->seconds_per_unit, 3) }} s / unidad</div></div>@endif
   </div>
  @endif
 </section>
</div>
@endsection
