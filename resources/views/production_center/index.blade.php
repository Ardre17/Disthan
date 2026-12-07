@extends('layouts.app')
@section('content')
<style>
.pc{--blue:#1f6fff;--blue-d:#1558d6;--ink:#1b2437;--muted:#6b7689;--line:#e6eaf1;--bg:#f3f6fb;--green:#16a34a;--orange:#f59e0b;--red:#ef4444;
 color:var(--ink);background:var(--bg);min-height:calc(100vh - 65px);padding:20px 24px 32px;font-family:'Inter','Segoe UI',-apple-system,BlinkMacSystemFont,Roboto,Arial,sans-serif;font-size:13px}
.pc *{box-sizing:border-box}
.pc-wrap{max-width:1420px;margin:auto}
.pc-i{width:16px;height:16px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round;flex-shrink:0}

/* Cabecera */
.pc-head{display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap;margin-bottom:34px}
.pc-title-wrap{display:flex;gap:12px;align-items:center}
.pc-logo{width:46px;height:46px;border-radius:12px;background:linear-gradient(135deg,#2f7bff,#1558d6);display:grid;place-items:center;color:#fff;flex-shrink:0}
.pc-logo .pc-i{width:24px;height:24px}
.pc-eyebrow{font-size:10px;font-weight:800;letter-spacing:.13em;color:#64809f;text-transform:uppercase}
.pc-title{font-size:26px;font-weight:700;letter-spacing:-.02em;margin:2px 0;line-height:1.1;color:var(--ink)}
.pc-sub{font-size:13px;color:var(--muted)}
.pc-head-right{display:flex;flex-direction:column;align-items:flex-end;gap:10px}
.pc-brand{height:42px;width:auto;max-width:170px;object-fit:contain;display:block}
.pc-actions{display:flex;gap:8px;flex-wrap:wrap;align-items:center;justify-content:flex-end}

/* Botones */
.pc-btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;padding:11px 15px;border-radius:12px;border:1px solid #cfe0ff;background:#fff;color:var(--blue-d);text-decoration:none;font-size:12px;font-weight:700;cursor:pointer;font-family:inherit;white-space:nowrap;transition:background .15s}
.pc-btn:hover{background:#eef4ff}
.pc-primary{background:var(--blue);color:#fff;border-color:var(--blue);font-weight:600}
.pc-primary:hover{background:var(--blue-d);color:#fff}
.pc-green{background:#15803d;color:#fff;border-color:#15803d}
.pc-amber{background:#fff7e6;color:#a16207;border-color:#f5d69b}
.pc-amber:hover{background:#ffefcc}

/* KPIs + Fano */
.pc-kpis{display:grid;grid-template-columns:repeat(3,minmax(0,1fr)) minmax(150px,210px);gap:12px;margin-bottom:16px;align-items:center}
.pc-kpi{display:flex;align-items:center;gap:12px;border-radius:14px;padding:12px 14px;border:1px solid transparent;min-width:0}
.pc-kpi .ic{width:42px;height:42px;border-radius:50%;display:grid;place-items:center;flex-shrink:0}
.pc-kpi .ic .pc-i{width:20px;height:20px}
.pc-kpi strong{display:block;font-size:22px;line-height:1.1;color:var(--ink);margin:0}
.pc-kpi small{display:block;font-size:12px;color:var(--muted);font-weight:500;text-transform:none;letter-spacing:0}
.k-blue{background:#eaf2ff;border-color:#d5e5ff}.k-blue .ic{background:#d3e4ff;color:var(--blue)}
.k-green{background:#eaf8ef;border-color:#d1f0dc}.k-green .ic{background:#cdeedb;color:var(--green)}
.k-orange{background:#fff3e3;border-color:#ffe2bb}.k-orange .ic{background:#ffe0b3;color:#d97706}
.pc-fano{display:flex;justify-content:flex-end;align-self:end}
.pc-fano img{height:96px;width:auto;max-width:100%;object-fit:contain;margin-top:-30px;filter:drop-shadow(0 6px 10px rgba(20,40,90,.16))}

/* Tarjetas y tabla */
.pc-card{background:#fff;border:1px solid var(--line);border-radius:16px;padding:18px;box-shadow:none;margin-bottom:14px}
.pc-card h3{font-size:15px;font-weight:700;margin:0 0 12px;color:var(--ink)}
.pc-muted{color:var(--muted)}
.pc-table{width:100%;border-collapse:collapse;min-width:720px}
.pc-table th{font-size:10.5px;text-transform:uppercase;letter-spacing:.5px;color:#7a8497;text-align:left;padding:10px 12px;border-top:1px solid var(--line);border-bottom:1px solid var(--line);background:#fafbfd;white-space:nowrap;font-weight:700}
.pc-table td{text-align:left;padding:11px 12px;border-bottom:1px solid #eef1f6;font-size:12px;vertical-align:middle}
.pc-table tbody tr:hover{background:#f8fbff}
.pc-badge{display:inline-flex;align-items:center;padding:5px 10px;border-radius:30px;background:#eaf2ff;color:#1d4ed8;font-size:10px;font-weight:800;letter-spacing:.2px}

/* Resto de componentes de la vista (sin cambios de comportamiento) */
.pc-grid{display:grid;grid-template-columns:minmax(0,1.6fr) minmax(290px,.8fr);gap:16px}
.pc-field{width:100%;border:1px solid #dbe3ed;border-radius:10px;padding:10px 12px;background:#fff;font-size:12px;color:var(--ink)}
.pc-label{display:block;font-size:10px;font-weight:800;color:#52627a;margin:0 0 6px}
.pc-formrow{margin-bottom:13px}
.pc-clock{background:linear-gradient(135deg,#14243b,#203d62);color:#fff;text-align:center;padding:22px;border-radius:14px}
.pc-clock strong{font:800 38px ui-monospace,monospace;display:block;margin:8px 0}
.pc-metric{background:#f8fafc;border:1px solid #e8eef5;border-radius:12px;padding:13px}
.pc-metric small{display:block;color:var(--muted);font-size:9px;font-weight:800;text-transform:uppercase}
.pc-metric strong{display:block;font-size:24px;margin-top:5px}
.pc-worker{display:inline-flex;padding:6px 10px;background:#edf4ff;color:#1d4ed8;border-radius:30px;font-size:10px;font-weight:800;margin:2px}
.pc-alert{padding:11px 13px;border-radius:12px;background:#ecfdf3;color:#166534;font-size:12px;margin-bottom:12px;border:1px solid #d1f0dc}
.pc-error{padding:11px 13px;border-radius:12px;background:#fff1f2;color:#be123c;font-size:12px;margin-bottom:12px;border:1px solid #ffd3d3}
.pc-progress{height:9px;background:#e8eef5;border-radius:20px;overflow:hidden}
.pc-progress span{display:block;height:100%;background:#16a34a;border-radius:20px}

@media(max-width:1100px){.pc-kpis{grid-template-columns:repeat(3,minmax(0,1fr))}.pc-fano{display:none}.pc-head{margin-bottom:20px}}
@media(max-width:850px){.pc{padding:12px}.pc-grid{grid-template-columns:1fr}.pc-kpis{grid-template-columns:1fr 1fr}.pc-title{font-size:21px}.pc-clock strong{font-size:31px}.pc-head-right{align-items:flex-start;width:100%}.pc-actions{justify-content:flex-start}.pc-brand{height:34px}}
@media(max-width:480px){.pc-kpis{grid-template-columns:1fr}.pc-card{padding:13px}}

.pc-pagination{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:14px;padding:15px 18px;border-top:1px solid #edf1f6}
.pc-page-size{display:flex;align-items:center;gap:8px;color:#718096;font-size:11px}
.pc-page-size select{border:1px solid #dbe3ed;border-radius:8px;padding:7px 10px;background:#fff;color:#34445c;font-size:11px}
.pc-page-links nav{display:flex;justify-content:flex-end}
.pc-page-links svg{width:16px;height:16px}
.pc-page-links a,.pc-page-links span{font-size:12px}

</style>
<div class="pc"><div class="pc-wrap">
 <header class="pc-head">
  <div class="pc-title-wrap">
   <div class="pc-logo"><svg class="pc-i" viewBox="0 0 24 24"><path d="M3 21V10l6 4v-4l6 4V6h3v15z"/><path d="M3 21h18"/></svg></div>
   <div><div class="pc-eyebrow">DISTAN ERP · Operaciones</div><h1 class="pc-title">Centro de producción</h1><div class="pc-sub">Seguimiento de órdenes, jornadas y rendimiento de fabricación</div></div>
  </div>
  <div class="pc-head-right">
   <img class="pc-brand" src="{{ asset('icons/valle-fertil-logo-transparente.png') }}" alt="Valle Fértil">
   <div class="pc-actions">
    <a class="pc-btn" href="{{ route('production-center.standards') }}">◷ Tiempos estándar</a>
    <a class="pc-btn" href="{{ route('production-orders.index') }}">↗ Producción directa</a>
    <a class="pc-btn pc-amber" href="{{ route('production-supply-guides.index') }}">▤ Guías de salida</a>
    <a class="pc-btn pc-primary" href="{{ route('production-center.create') }}">＋ Nueva orden</a>
   </div>
  </div>
 </header>
 <div class="pc-kpis">
  <div class="pc-kpi k-blue"><div class="ic"><svg class="pc-i" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></div><div><strong>{{ number_format($openOrders ?? 0) }}</strong><small>Órdenes en curso</small></div></div>
  <div class="pc-kpi k-green"><div class="ic"><svg class="pc-i" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/></svg></div><div><strong>{{ number_format($finishedOrders ?? 0) }}</strong><small>Órdenes finalizadas</small></div></div>
  <div class="pc-kpi k-orange"><div class="ic"><svg class="pc-i" viewBox="0 0 24 24"><path d="M21 8 12 3 3 8v8l9 5 9-5z"/><path d="m3 8 9 5 9-5M12 13v8"/></svg></div><div><strong>{{ number_format((float) ($unitsProduced ?? 0), 0) }}</strong><small>Unidades fabricadas</small></div></div>
  <div class="pc-fano"><img src="{{ asset('images/fano_senala.png') }}" alt="Fano, asistente de DISTAN" loading="lazy"></div>
 </div>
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
      <option value="{{ $size }}" {{ (int) ($perPage ?? 10) === $size ? 'selected' : '' }}>{{ $size }}</option>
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
