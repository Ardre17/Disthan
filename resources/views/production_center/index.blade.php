
@extends('layouts.app')
@section('content')
<style>
.pc{--pc-navy:#14243b;--pc-blue:#155eef;--pc-text:#172338;--pc-muted:#718096;--pc-line:#e5eaf1;--pc-bg:#f4f7fb;min-height:calc(100vh - 65px);padding:24px;background:var(--pc-bg);color:var(--pc-text);font-family:inherit}
.pc *{box-sizing:border-box}
.pc-wrap{max-width:1540px;margin:0 auto}
.pc-head{display:flex;justify-content:space-between;align-items:center;gap:18px;flex-wrap:wrap;margin-bottom:22px}
.pc-heading{display:flex;align-items:center;gap:15px}
.pc-heading-icon{width:58px;height:58px;border-radius:16px;background:#e5efff;color:var(--pc-blue);display:grid;place-items:center;flex:0 0 auto}
.pc-heading-icon svg{width:29px;height:29px}
.pc-eyebrow{font-size:10px;font-weight:800;letter-spacing:.12em;color:#7186a1;text-transform:uppercase}
.pc-title{font-size:27px;line-height:1.2;font-weight:800;letter-spacing:-.035em;margin:4px 0;color:var(--pc-navy)}
.pc-sub{font-size:13px;color:var(--pc-muted);margin-top:4px}
.pc-actions{display:flex;gap:10px;align-items:center;flex-wrap:wrap}
.pc-btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;min-height:43px;padding:10px 16px;border-radius:10px;border:1px solid #d8e0eb;background:#fff;color:#34445c;text-decoration:none!important;font-size:12px;font-weight:800;cursor:pointer;transition:.18s ease}
.pc-btn:hover{transform:translateY(-1px);box-shadow:0 5px 14px #14243b12}
.pc-btn svg{width:16px;height:16px}
.pc-btn-direct{border:1px solid #8eb4ff;color:#155eef;background:#fff}
.pc-btn-primary{background:#155eef;color:#fff;border-color:#155eef;box-shadow:0 5px 12px #155eef25}
.pc-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;margin-bottom:18px}
.pc-kpi{display:flex;align-items:center;gap:14px;min-height:112px;padding:18px;background:#fff;border:1px solid var(--pc-line);border-radius:14px;box-shadow:0 3px 10px #102b4c08}
.pc-kpi-icon{width:48px;height:48px;flex:0 0 auto;border-radius:13px;display:grid;place-items:center}
.pc-kpi-icon svg{width:23px;height:23px}
.pc-kpi-icon.blue{background:#eaf1ff;color:#155eef}
.pc-kpi-icon.green{background:#e5f8ee;color:#079455}
.pc-kpi-icon.amber{background:#fff4e3;color:#c27803}
.pc-kpi-icon.slate{background:#eef2f7;color:#52647d}
.pc-kpi small{display:block;color:#687991;font-size:11px;font-weight:700}
.pc-kpi strong{display:block;color:var(--pc-navy);font-size:25px;line-height:1.2;margin-top:6px;font-weight:800;letter-spacing:-.03em}
.pc-kpi-note{font-size:10px;color:#94a0b1;margin-top:3px}
.pc-alert{padding:12px 15px;border-radius:10px;background:#eaf8ef;border:1px solid #c9efd7;color:#166534;font-size:12px;font-weight:600;margin-bottom:15px}
.pc-panel{background:#fff;border:1px solid var(--pc-line);border-radius:15px;box-shadow:0 4px 14px #102b4c08;overflow:hidden}
.pc-panel-head{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:19px 20px 15px;border-bottom:1px solid #edf1f6}
.pc-panel-title{font-size:15px;font-weight:800;color:#1e3048;margin:0}
.pc-panel-desc{font-size:11px;color:#8290a3;margin-top:4px}
.pc-count{display:inline-flex;align-items:center;padding:6px 10px;border-radius:30px;background:#eef4ff;color:#155eef;font-size:10px;font-weight:800}
.pc-toolbar{display:flex;align-items:center;gap:10px;flex-wrap:wrap;padding:15px 19px;border-bottom:1px solid #edf1f6}
.pc-search{position:relative;flex:1 1 270px;max-width:390px}
.pc-search svg{position:absolute;left:12px;top:50%;transform:translateY(-50%);width:16px;height:16px;color:#8190a5}
.pc-search input,.pc-select{height:40px;border:1px solid #dce3ed;border-radius:9px;background:#fff;color:#34445c;font-size:12px;outline:none}
.pc-search input{width:100%;padding:0 12px 0 37px}
.pc-select{min-width:155px;padding:0 32px 0 12px}
.pc-search input:focus,.pc-select:focus{border-color:#8eb4ff;box-shadow:0 0 0 3px #155eef12}
.pc-refresh{margin-left:auto;width:40px;height:40px;padding:0}
.pc-table-wrap{overflow:auto}
.pc-table{width:100%;border-collapse:collapse;min-width:850px}
.pc-table th{padding:13px 15px;background:#f7f9fc;color:#64748b;text-align:left;font-size:10px;font-weight:800;letter-spacing:.045em;text-transform:uppercase;white-space:nowrap}
.pc-table td{padding:14px 15px;border-top:1px solid #edf1f6;font-size:12px;color:#34445c;vertical-align:middle}
.pc-table tbody tr{transition:background .15s}
.pc-table tbody tr:hover{background:#f9fbff}
.pc-op{font-size:12px;color:#155eef;font-weight:800;text-decoration:none}
.pc-op:hover{text-decoration:underline}
.pc-cell-main{font-weight:700;color:#26364d}
.pc-cell-sub{font-size:10px;color:#8a97a8;margin-top:3px}
.pc-number{font-variant-numeric:tabular-nums;font-weight:700;color:#24364e}
.pc-status{display:inline-flex;align-items:center;gap:6px;padding:6px 9px;border-radius:30px;background:#fff4df;color:#a16207;font-size:9px;font-weight:800;white-space:nowrap}
.pc-status:before{content:'';width:6px;height:6px;border-radius:50%;background:currentColor}
.pc-status.done{background:#e7f8ee;color:#13834b}
.pc-status.other{background:#eef2f7;color:#64748b}
.pc-progress{display:flex;align-items:center;gap:8px;min-width:100px}
.pc-progress-track{height:6px;flex:1;background:#e9eef5;border-radius:20px;overflow:hidden;min-width:42px}
.pc-progress-fill{height:100%;border-radius:20px;background:#16a36a}
.pc-progress-label{font-size:10px;font-weight:800;color:#34445c;min-width:30px}
.pc-view{width:34px;height:34px;min-height:34px;padding:0;border-radius:8px;color:#52647d}
.pc-empty{text-align:center!important;padding:48px 20px!important;color:#8190a5!important}
.pc-empty strong{display:block;color:#34445c;font-size:13px;margin-bottom:5px}
.pc-footer{display:flex;justify-content:space-between;align-items:center;gap:10px;padding:13px 19px;color:#8290a3;font-size:11px}
.pc-hidden{display:none!important}
@media(max-width:1100px){.pc-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:700px){.pc{padding:14px}.pc-heading{align-items:flex-start}.pc-heading-icon{width:46px;height:46px;border-radius:12px}.pc-title{font-size:22px}.pc-head{align-items:flex-start}.pc-actions{width:100%}.pc-actions .pc-btn{flex:1}.pc-panel-head{padding:15px}.pc-toolbar{padding:12px}.pc-search{max-width:none;flex-basis:100%}.pc-select{flex:1;min-width:0}.pc-refresh{margin-left:0}.pc-footer{padding:12px;flex-wrap:wrap}}
@media(max-width:420px){.pc-kpis{gap:8px}.pc-kpi{padding:12px;gap:9px;min-height:92px}.pc-kpi-icon{width:37px;height:37px}.pc-kpi strong{font-size:21px}.pc-kpi small{font-size:9px}.pc-actions{flex-direction:column;align-items:stretch}.pc-actions .pc-btn{width:100%}}
</style>

<div class="pc">
 <div class="pc-wrap">
  <header class="pc-head">
   <div class="pc-heading">
    <div class="pc-heading-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21V8l6 3V7l6 3V4l6 3v14H3Z"/><path d="M7 15h2m3 0h2m3 0h2M7 18h2m3 0h2m3 0h2"/></svg></div>
    <div><div class="pc-eyebrow">DISTAN ERP · Operaciones</div><h1 class="pc-title">Centro de Producción</h1><div class="pc-sub">Gestiona y da seguimiento a la producción con control de tiempos, jornadas y avances.</div></div>
   </div>
   <div class="pc-actions">
    <a class="pc-btn" href="{{ route('production-center.standards') }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>Tiempos estándar</a>
    <a class="pc-btn pc-btn-direct" href="{{ route('production-orders.index') }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m13 2-3 9h7l-6 11 2-9H6l7-11Z"/></svg>Producción Directa</a>
    <a class="pc-btn pc-btn-primary" href="{{ route('production-center.create') }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>Nueva Orden</a>
   </div>
  </header>

  @php
   $open = $orders->where('status', 'EN_PRODUCCION');
   $finished = $orders->where('status', 'FINALIZADA');
   $units = $finished->sum('produced_quantity');
   $totalOrders = $orders->count();
  @endphp

  <section class="pc-kpis" aria-label="Resumen de producción">
   <article class="pc-kpi"><div class="pc-kpi-icon amber"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m8 5 11 7-11 7V5Z"/></svg></div><div><small>Órdenes en producción</small><strong>{{ $open->count() }}</strong><div class="pc-kpi-note">En proceso</div></div></article>
   <article class="pc-kpi"><div class="pc-kpi-icon green"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="m8 12 2.5 2.5L16 9"/></svg></div><div><small>Órdenes finalizadas</small><strong>{{ $finished->count() }}</strong><div class="pc-kpi-note">Completadas</div></div></article>
   <article class="pc-kpi"><div class="pc-kpi-icon blue"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="7" width="7" height="7" rx="1"/><rect x="14" y="7" width="7" height="7" rx="1"/><path d="M6.5 14v4h11v-4M12 3v4"/></svg></div><div><small>Unidades fabricadas</small><strong>{{ number_format((float) $units, 0) }}</strong><div class="pc-kpi-note">En órdenes finalizadas</div></div></article>
   <article class="pc-kpi"><div class="pc-kpi-icon slate"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M8 4v4m8-4v4M3 10h18"/></svg></div><div><small>Total de órdenes</small><strong>{{ $totalOrders }}</strong><div class="pc-kpi-note">Órdenes registradas en esta vista</div></div></article>
  </section>

  @if(session('success'))<div class="pc-alert">{{ session('success') }}</div>@endif

  <section class="pc-panel">
   <div class="pc-panel-head"><div><h2 class="pc-panel-title">Órdenes de Producción</h2><div class="pc-panel-desc">Consulta el avance real y teórico de cada orden de fabricación.</div></div><span class="pc-count">{{ $totalOrders }} órdenes</span></div>
   <div class="pc-toolbar">
    <div class="pc-search"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg><input type="search" id="pcSearch" placeholder="Buscar por N° OP o producto..." aria-label="Buscar órdenes"></div>
    <select class="pc-select" id="pcStatus" aria-label="Filtrar por estado"><option value="">Estado: Todos</option><option value="EN PRODUCCION">En producción</option><option value="FINALIZADA">Finalizada</option></select>
    <button class="pc-btn pc-refresh" type="button" id="pcReset" title="Limpiar filtros" aria-label="Limpiar filtros"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 7v5h-5M4 17v-5h5"/><path d="M5.5 9a7 7 0 0 1 11.8-2L20 12M4 12l2.7 5a7 7 0 0 0 11.8-2"/></svg></button>
   </div>
   <div class="pc-table-wrap">
    <table class="pc-table"><thead><tr><th>N° OP</th><th>Producto</th><th>Materia prima</th><th>Cantidad objetivo</th><th>Producido</th><th>Avance</th><th>Estado</th><th>Inicio</th><th>Acción</th></tr></thead><tbody id="pcRows">
     @forelse($orders as $order)
      @php
       $done = (float) $order->shifts->where('status', 'FINALIZADA')->sum('produced_quantity');
       $active = $order->shifts->firstWhere('status', 'EN_CURSO');
       $actual = $done + (float) ($active->current_produced_quantity ?? 0);
       $target = (float) $order->target_quantity;
       $progress = $target > 0 ? min(100, ($actual / $target) * 100) : 0;
       $statusText = str_replace('_', ' ', (string) $order->status);
       $searchText = mb_strtolower(($order->number ?? '') . ' ' . ($order->product->nombre ?? 'Producto') . ' ' . ($order->product->sku ?? ''));
      @endphp
      <tr data-search="{{ $searchText }}" data-status="{{ $statusText }}">
       <td><a class="pc-op" href="{{ route('production-center.show', $order) }}">{{ $order->number }}</a><div class="pc-cell-sub">{{ $order->created_at?->format('d/m/Y') }}</div></td>
       <td><div class="pc-cell-main">{{ $order->product->nombre ?? 'Producto' }}</div><div class="pc-cell-sub">{{ $order->product->sku ?? '' }}</div></td>
       <td>{{ $order->rawMaterial->nombre ?? '—' }}</td>
       <td class="pc-number">{{ number_format($target, 2) }}</td>
       <td class="pc-number">{{ number_format($actual, 2) }}</td>
       <td><div class="pc-progress"><span class="pc-progress-label">{{ number_format($progress, 0) }}%</span><div class="pc-progress-track"><div class="pc-progress-fill" style="width:{{ $progress }}%"></div></div></div></td>
       <td><span class="pc-status {{ $order->status === 'FINALIZADA' ? 'done' : ($order->status === 'EN_PRODUCCION' ? '' : 'other') }}">{{ $statusText }}</span></td>
       <td>{{ $order->created_at?->format('d/m/Y H:i') ?? '—' }}</td>
       <td><a class="pc-btn pc-view" href="{{ route('production-center.show', $order) }}" title="Ver detalle" aria-label="Ver detalle de {{ $order->number }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg></a></td>
      </tr>
     @empty
      <tr><td colspan="9" class="pc-empty"><strong>Todavía no hay órdenes de producción</strong>Crea una nueva orden para comenzar el seguimiento.</td></tr>
     @endforelse
     <tr id="pcNoResults" class="pc-hidden"><td colspan="9" class="pc-empty"><strong>No se encontraron órdenes</strong>Prueba con otro texto o cambia los filtros.</td></tr>
    </tbody></table>
   </div>
   <div class="pc-footer"><span id="pcVisibleCount">Mostrando {{ $totalOrders }} de {{ $totalOrders }} órdenes</span><span>Información de producción</span></div>
  </section>
 </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const search = document.getElementById('pcSearch');
    const status = document.getElementById('pcStatus');
    const reset = document.getElementById('pcReset');
    const rows = Array.from(document.querySelectorAll('#pcRows tr[data-search]'));
    const noResults = document.getElementById('pcNoResults');
    const counter = document.getElementById('pcVisibleCount');
    if (!search || !status || !reset) return;
    function filterRows() {
        const term = search.value.trim().toLocaleLowerCase();
        const selected = status.value;
        let visible = 0;
        rows.forEach(function (row) {
            const matchesText = (row.dataset.search || '').includes(term);
            const matchesStatus = !selected || (row.dataset.status || '').toUpperCase() === selected;
            const show = matchesText && matchesStatus;
            row.classList.toggle('pc-hidden', !show);
            if (show) visible++;
        });
        if (noResults) noResults.classList.toggle('pc-hidden', visible !== 0 || rows.length === 0);
        if (counter) counter.textContent = 'Mostrando ' + visible + ' de ' + rows.length + ' órdenes';
    }
    search.addEventListener('input', filterRows);
    status.addEventListener('change', filterRows);
    reset.addEventListener('click', function () { search.value = ''; status.value = ''; filterRows(); });
});
</script>
@endsection
