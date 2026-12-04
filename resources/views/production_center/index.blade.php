@extends('layouts.app')
@section('content')
<style>
.pc{--navy:#14243b;--blue:#2563eb;--cyan:#0ea5e9;--green:#15803d;--muted:#64748b;color:#172338;background:#f4f7fb;min-height:calc(100vh - 65px);padding:22px;font-family:inherit}.pc-wrap{max-width:1420px;margin:auto}.pc-head{display:flex;justify-content:space-between;align-items:center;gap:14px;flex-wrap:wrap;margin-bottom:20px}.pc-eyebrow{font-size:10px;font-weight:800;letter-spacing:.13em;color:#64809f;text-transform:uppercase}.pc-title{font-size:25px;font-weight:800;letter-spacing:-.04em;margin:4px 0;color:#14243b}.pc-sub{font-size:12px;color:#718096}.pc-card{background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:18px;box-shadow:0 5px 18px #102b4c08;margin-bottom:14px}.pc-card h3{font-size:14px;font-weight:800;margin:0 0 12px;color:#1e3048}.pc-grid{display:grid;grid-template-columns:minmax(0,1.6fr) minmax(290px,.8fr);gap:16px}.pc-kpis{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;margin-bottom:15px}.pc-kpi{background:#fff;border:1px solid #e2e8f0;border-radius:13px;padding:16px}.pc-kpi small{font-size:10px;color:#718096;font-weight:700}.pc-kpi strong{display:block;font-size:25px;color:#14243b;margin-top:5px}.pc-muted{color:#718096}.pc-btn{display:inline-flex;align-items:center;justify-content:center;gap:7px;padding:10px 14px;border-radius:9px;border:1px solid #dbe3ed;background:#fff;color:#26364d;text-decoration:none;font-size:11px;font-weight:800;cursor:pointer}.pc-primary{background:#2563eb;color:#fff;border-color:#2563eb}.pc-green{background:#15803d;color:#fff;border-color:#15803d}.pc-amber{background:#fff7e6;color:#a16207;border-color:#f5d69b}.pc-table{width:100%;border-collapse:collapse;min-width:720px}.pc-table th,.pc-table td{text-align:left;padding:12px;border-bottom:1px solid #edf1f6;font-size:11px}.pc-table th{color:#718096;background:#f8fafc;font-size:9px;letter-spacing:.08em;text-transform:uppercase}.pc-badge{display:inline-flex;padding:5px 9px;border-radius:30px;background:#eaf2ff;color:#1d4ed8;font-size:9px;font-weight:800}.pc-field{width:100%;border:1px solid #dbe3ed;border-radius:9px;padding:10px 12px;background:#fff;font-size:12px;color:#172338}.pc-label{display:block;font-size:10px;font-weight:800;color:#52627a;margin:0 0 6px}.pc-formrow{margin-bottom:13px}.pc-clock{background:linear-gradient(135deg,#14243b,#203d62);color:#fff;text-align:center;padding:22px;border-radius:13px}.pc-clock strong{font:800 38px ui-monospace,monospace;display:block;margin:8px 0}.pc-metric{background:#f8fafc;border:1px solid #e8eef5;border-radius:11px;padding:13px}.pc-metric small{display:block;color:#718096;font-size:9px;font-weight:800;text-transform:uppercase}.pc-metric strong{display:block;font-size:24px;margin-top:5px}.pc-worker{display:inline-flex;padding:6px 10px;background:#edf4ff;color:#1d4ed8;border-radius:30px;font-size:10px;font-weight:800;margin:2px}.pc-alert{padding:11px 13px;border-radius:9px;background:#ecfdf3;color:#166534;font-size:11px;margin-bottom:12px}.pc-error{padding:11px 13px;border-radius:9px;background:#fff1f2;color:#be123c;font-size:11px;margin-bottom:12px}.pc-actions{display:flex;gap:8px;flex-wrap:wrap}.pc-progress{height:9px;background:#e8eef5;border-radius:20px;overflow:hidden}.pc-progress span{display:block;height:100%;background:#16a34a;border-radius:20px}
@media(max-width:850px){.pc{padding:12px}.pc-grid{grid-template-columns:1fr}.pc-kpis{grid-template-columns:1fr 1fr}.pc-title{font-size:21px}.pc-clock strong{font-size:31px}}@media(max-width:480px){.pc-kpis{grid-template-columns:1fr 1fr}.pc-card{padding:13px}}

.pc-pagination{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:14px;padding:15px 18px;border-top:1px solid #edf1f6}
.pc-page-size{display:flex;align-items:center;gap:8px;color:#718096;font-size:11px}
.pc-page-size select{border:1px solid #dbe3ed;border-radius:8px;padding:7px 10px;background:#fff;color:#34445c;font-size:11px}
.pc-page-links nav{display:flex;justify-content:flex-end}
.pc-page-links svg{width:16px;height:16px}
.pc-page-links a,.pc-page-links span{font-size:12px}

</style>
<div class="pc"><div class="pc-wrap">
 <header class="pc-head"><div><div class="pc-eyebrow">DISTAN ERP · Operaciones</div><h1 class="pc-title">Centro de producción</h1><div class="pc-sub">Seguimiento de órdenes, jornadas y rendimiento de fabricación</div></div><div class="pc-actions">
 <a class="pc-btn" href="{{ route('production-center.standards') }}">◷ Tiempos estándar</a>
 <a class="pc-btn" href="{{ route('production-orders.index') }}">↗ Producción directa</a>
 <a class="pc-btn pc-amber" href="{{ route('production-supply-guides.index') }}">▤ Guías de salida</a>
 <a class="pc-btn pc-primary" href="{{ route('production-center.create') }}">＋ Nueva orden</a>
</div></header>
 <div class="pc-kpis"><div class="pc-kpi"><small>ÓRDENES EN CURSO</small><strong>{{ number_format($openOrders) }}</strong></div><div class="pc-kpi"><small>ÓRDENES FINALIZADAS</small><strong>{{ number_format($finishedOrders) }}</strong></div><div class="pc-kpi"><small>UNIDADES FABRICADAS</small><strong>{{ number_format((float) $unitsProduced,0) }}</strong></div></div>
 @if(session('success'))<div class="pc-alert">{{ session('success') }}</div>@endif
 <section class="pc-card" style="padding:0;overflow:hidden"><div style="padding:17px 18px;border-bottom:1px solid #edf1f6"><h3 style="margin:0">Órdenes de producción</h3><div class="pc-sub">Consulta el avance real y teórico de cada orden</div></div><div style="overflow:auto"><table class="pc-table"><thead><tr><th>Orden</th><th>Producto</th><th>Objetivo</th><th>Fabricado</th><th>Jornadas</th><th>Estado</th><th></th></tr></thead><tbody>
 @forelse($orders as $order) @php $done=(float)$order->shifts->where('status','FINALIZADA')->sum('produced_quantity');$active=$order->shifts->firstWhere('status','EN_CURSO');$actual=$done+(float)($active->current_produced_quantity??0); @endphp
 <tr><td><strong>{{ $order->number }}</strong><div class="pc-muted">{{ $order->created_at?->format('d/m/Y') }}</div></td><td><strong>{{ $order->product->nombre??'Producto' }}</strong><div class="pc-muted">{{ $order->product->sku??'' }}</div></td><td>{{ number_format((float)$order->target_quantity,0) }}</td><td><strong>{{ number_format($actual,0) }}</strong></td><td>{{ $order->shifts->count() }}</td><td><span class="pc-badge" style="{{ $order->status==='FINALIZADA'?'background:#eaf8ef;color:#15803d':'' }}">{{ str_replace('_',' ',$order->status) }}</span></td><td><a class="pc-btn" href="{{ route('production-center.show',$order) }}">Ver detalle →</a></td></tr>
 @empty<tr><td colspan="7" class="pc-muted" style="text-align:center;padding:35px">Todavía no hay órdenes. Crea la primera para comenzar el seguimiento.</td></tr>@endforelse
 </tbody></table></div>
 <div class="pc-pagination">
  <div class="pc-page-size">
   <span>Mostrar</span>
   <form method="GET" action="{{ route('production-center.index') }}">
    <select name="per_page" onchange="this.form.submit()" aria-label="Registros por página">
     @foreach([10, 15, 25, 50] as $size)
      <option value="{{ $size }}" {{ (int) $perPage === $size ? 'selected' : '' }}>{{ $size }}</option>
     @endforeach
    </select>
   </form>
   <span>registros por página</span>
  </div>
  <div class="pc-page-links">{{ $orders->links() }}</div>
 </div>
</section>
</div></div>
@endsection
