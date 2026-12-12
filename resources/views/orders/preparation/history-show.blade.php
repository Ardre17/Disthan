@extends('layouts.app')
@section('title', 'Detalle histórico de preparación | DISTAN')
@section('content')
<style>
.pd{min-height:calc(100vh - 40px);margin:-20px;padding:24px;background:#080f1e;color:#e5edf8;font-family:Inter,system-ui,sans-serif}
.pd-card{background:#111d31;border:1px solid #1d2d47;border-radius:16px}.pd-muted{color:#8291aa}
.pd-btn{background:#172840;border:1px solid #2b405e;color:#dce7f7;border-radius:9px;padding:9px 13px;font-size:12px;text-decoration:none;display:inline-block}
.pd-table{width:100%;border-collapse:collapse;min-width:850px}.pd-table th{font-size:10px;letter-spacing:.09em;color:#8291aa;text-align:left;padding:13px;background:#0c1729}.pd-table td{padding:13px;border-top:1px solid #1d2d47;font-size:12px}
@media(max-width:700px){.pd{padding:15px}}
</style>
<div class="pd">
 <a class="pd-btn" href="{{ route('preparation.monitor.history') }}">← Volver al histórico</a>
 <header style="margin:18px 0"><div style="font-size:10px;letter-spacing:.22em;color:#60a5fa;font-weight:900">HISTÓRICO / DETALLE DEL PEDIDO</div><h1 style="font-size:25px;font-weight:900;margin:5px 0;color:#f8fafc">{{ $pedido->numero_orden ?? ('PED-'.$pedido->id) }}</h1><div class="pd-muted" style="font-size:12px">{{ $pedido->tipo_orden }} · {{ $pedido->client?->razon_social ?? $pedido->client?->nombre ?? '—' }}</div></header>
 <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;margin-bottom:16px">
  <div class="pd-card" style="padding:17px"><div class="pd-muted" style="font-size:10px">FECHA DEL PEDIDO</div><strong>{{ $pedido->fecha_pedido ? \Illuminate\Support\Carbon::parse($pedido->fecha_pedido)->format('d/m/Y') : '—' }}</strong></div>
  <div class="pd-card" style="padding:17px"><div class="pd-muted" style="font-size:10px">LÍNEAS DE PRODUCTO</div><strong>{{ $items->count() }}</strong></div>
  <div class="pd-card" style="padding:17px"><div class="pd-muted" style="font-size:10px">SUMA DE TIEMPOS REGISTRADOS</div><strong style="color:#67e8f9;font-variant-numeric:tabular-nums">{{ gmdate('H:i:s', $totalSegundos) }}</strong><div class="pd-muted" style="font-size:10px">Suma de duraciones por línea; no equivale al tiempo de reloj del pedido si hubo preparación simultánea.</div></div>
 </div>
 <section class="pd-card" style="overflow:hidden"><div style="padding:16px 18px"><strong>Detalle por producto</strong></div><div style="overflow:auto"><table class="pd-table"><thead><tr><th>PRODUCTO</th><th>CANTIDAD</th><th>COLABORADOR</th><th>INICIO</th><th>FIN</th><th>TIEMPO</th><th>ESTADO</th></tr></thead><tbody>
 @forelse($items as $item)
  <tr><td><strong>{{ $item['producto'] }}</strong><div class="pd-muted" style="font-size:10px;margin-top:4px">SKU: {{ $item['sku'] }}</div></td><td>{{ $item['preparada'] }} / {{ $item['solicitada'] }}</td><td>{{ $item['colaborador'] }}</td><td>{{ $item['inicio']?->format('d/m/Y H:i:s') ?? 'Sin registro' }}</td><td>{{ $item['fin']?->format('d/m/Y H:i:s') ?? 'Sin registro' }}</td><td style="color:#67e8f9;font-weight:800">{{ is_null($item['segundos']) ? 'Sin tiempo' : gmdate('H:i:s', $item['segundos']) }}</td><td>{{ $item['estado_preparacion'] }}</td></tr>
 @empty<tr><td colspan="7" style="text-align:center;padding:35px;color:#8291aa">Este pedido no tiene líneas de detalle.</td></tr>@endforelse
 </tbody></table></div><div class="pd-muted" style="padding:12px 18px;font-size:10px">Los tiempos se calculan únicamente cuando existe inicio_preparacion. Los datos históricos se muestran sin modificarlos.</div></section>
</div>
@endsection
