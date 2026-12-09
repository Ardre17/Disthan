@extends('layouts.app')
@section('content')

<style>
 :root{
--erp-bg:#f3f6fa;--erp-surface:#fff;--erp-border:#e2e8f0;
--erp-ink:#172334;--erp-ink-muted:#64748b;--erp-accent:#2563eb;
--erp-accent-dark:#1d4ed8;--erp-danger:#dc4545;--erp-danger-bg:#fff0f0;
--erp-warn:#b9690e;--erp-warn-bg:#fff7e8;--erp-ok:#168653;--erp-ok-bg:#eaf8f0;
--font-ui:'Segoe UI',sans-serif;--font-mono:'Consolas',monospace;
}
*{box-sizing:border-box;}
.page{background:var(--erp-bg);font-family:var(--font-ui);color:var(--erp-ink);padding:0;min-height:100vh;font-size:13px;}





.body{padding:1.1rem;}
.page-hdr{display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:1rem;flex-wrap:wrap;gap:8px;}
.page-title{font-size:17px;font-weight:700;color:#0f172a;display:flex;align-items:center;gap:8px;}
.page-title:before{content:"";width:4px;height:20px;background:var(--erp-danger);border-radius:2px;display:inline-block;}
.page-sub{font-size:11px;color:#64748b;margin-top:2px;}
.btn-new{background:var(--erp-danger);color:#fff;padding:8px 16px;border-radius:3px;font-size:12px;font-weight:600;text-decoration:none;display:inline-flex;align-items:center;gap:5px;transition:background .15s;}
.btn-new:hover{background:#9b1e1a;color:#fff;}
.kpis{display:grid;grid-template-columns:repeat(4,1fr);gap:8px;margin-bottom:1rem;}
@media(max-width:700px){.kpis{grid-template-columns:repeat(2,1fr);}}
.kpi{background:var(--erp-surface);border:1px solid var(--erp-border);border-radius:4px;padding:.75rem 1rem;border-left:4px solid;position:relative;overflow:hidden;}
.kpi-icon{position:absolute;right:10px;top:50%;transform:translateY(-50%);font-size:24px;opacity:.1;}
.kpi-label{font-size:10px;color:var(--erp-ink-muted);text-transform:uppercase;letter-spacing:.06em;font-weight:600;margin-bottom:3px;}
.kpi-val{font-size:20px;font-weight:800;color:var(--erp-ink);line-height:1;font-family:var(--font-mono);}
.kpi-sub{font-size:10px;color:#94a3b8;margin-top:1px;}
.filter-bar{background:var(--erp-surface);border:1px solid var(--erp-border);border-radius:4px;padding:.75rem 1rem;margin-bottom:1rem;display:flex;gap:8px;align-items:center;flex-wrap:wrap;}
.finput,.fselect{padding:7px 9px;border:1px solid var(--erp-border);border-radius:3px;font-size:12px;color:var(--erp-ink);background:#fbfcfe;outline:none;font-family:var(--font-ui);transition:border-color .15s;}
.finput{flex:1;min-width:160px;}
.finput:focus,.fselect:focus{border-color:var(--erp-accent);box-shadow:0 0 0 2px rgba(11,94,215,.1);}
.btn-search{padding:7px 16px;background:var(--erp-ink);color:#fff;border:none;border-radius:3px;font-size:12px;font-weight:600;cursor:pointer;}
.table-wrap{background:var(--erp-surface);border:1px solid var(--erp-border);border-radius:4px;overflow:hidden;}
.result-bar{display:flex;justify-content:space-between;align-items:center;padding:.65rem 1rem;border-bottom:1px solid var(--erp-border);font-size:12px;color:var(--erp-ink-muted);}
.result-bar strong{color:var(--erp-ink);}
table{width:100%;border-collapse:collapse;font-size:12.5px;}
thead th{background:#f4f6f9;color:var(--erp-ink-muted);font-size:10.5px;font-weight:700;text-transform:uppercase;letter-spacing:.05em;padding:9px 12px;border-bottom:2px solid var(--erp-border);text-align:left;white-space:nowrap;}
tbody tr{border-bottom:1px solid #f0f3f7;transition:background .1s;}
tbody tr:last-child{border-bottom:none;}
tbody tr:hover{background:#f7f9fc;}
tbody td{padding:9px 12px;vertical-align:middle;}
.badge{display:inline-flex;align-items:center;gap:3px;padding:3px 8px;border-radius:3px;font-size:10.5px;font-weight:700;white-space:nowrap;}
.badge-danger{background:var(--erp-danger-bg);color:var(--erp-danger);border:1px solid #f3c7c4;}
.badge-warn{background:var(--erp-warn-bg);color:var(--erp-warn);border:1px solid #f9d5a3;}
.td-mono{font-family:var(--font-mono);font-weight:700;}
.alert-ok{background:var(--erp-ok-bg);color:var(--erp-ok);border:1px solid #b7dfca;border-radius:4px;padding:8px 14px;font-size:12px;margin-bottom:.75rem;display:flex;align-items:center;gap:7px;}
.empty-row td{padding:3rem;text-align:center;color:var(--erp-ink-muted);}

.page{background:var(--erp-bg);color:var(--erp-ink);min-height:100vh;font-family:var(--font-ui);font-size:13px}
.body{padding:1.25rem;max-width:1800px;margin:0 auto}
.brand-header{display:flex;align-items:center;justify-content:space-between;gap:16px;background:#fff;border:1px solid var(--erp-border);border-radius:14px;padding:12px 18px;margin-bottom:18px;box-shadow:0 2px 8px rgba(15,23,42,.035)}
.brand-left{display:flex;align-items:center;gap:14px;min-width:0}
.brand-logo{display:block;width:auto;max-width:156px;height:42px;object-fit:contain}
.brand-divider{width:1px;height:30px;background:#e2e8f0}
.brand-module{font-size:11px;font-weight:700;color:#64748b;text-transform:uppercase;letter-spacing:.09em}
.brand-crumb{font-size:11px;color:#94a3b8;white-space:nowrap}
.page-title{font-size:20px;font-weight:750;letter-spacing:-.02em}
.sec-card,.side-card,.table-wrap,.kpi,.filter-bar{border-radius:13px!important}
.finput,.fselect,.ftarea{border-radius:9px!important}
.btn-new,.btn-save,.btn-cancel,.btn-search{border-radius:999px!important;display:inline-flex;align-items:center;justify-content:center;gap:8px;font-weight:700}
.btn-new,.btn-save{box-shadow:0 3px 8px rgba(220,69,69,.16)}
.btn-new{padding:9px 17px}
.btn-save{padding:10px 19px}
.btn-cancel{padding:9px 16px}
.btn-row{align-items:center;flex-wrap:wrap}
@media(max-width:700px){.body{padding:.75rem}.brand-header{padding:10px 12px}.brand-logo{max-width:126px;height:36px}.brand-crumb{display:none}}
</style>

<div class="page">
<div class="body">
<div class="brand-header">
  <div class="brand-left">
    <img
    src="{{ asset('icons/valle-fertil-logo-transparente.png') }}"
    alt="Valle Fértil"
    class="brand-logo"
>
    <span class="brand-divider"></span>
    <span class="brand-module">Ventas · Control de rechazos</span>
  </div>
  <span class="brand-crumb">Ventas / Rechazos</span>
</div>

@if(session('success'))
<div class="alert-ok">✅ {{ session('success') }}</div>
@endif

<div class="page-hdr">
    <div>
        <div class="page-title">Registro de rechazos</div>
        <div class="page-sub">Productos devueltos por clientes · Stock restituido automáticamente</div>
    </div>
    <a href="{{ route('rechazos.create') }}" class="btn-new">
        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 1 0 3-6.7"/><path d="M3 4v5h5"/><path d="M12 7v5l3 2"/></svg>
        Registrar rechazo
    </a>
</div>

{{-- KPIs --}}
@php
    $totalRechazos   = \App\Models\Rechazo::count();
    $totalUnidades   = \App\Models\Rechazo::sum('cantidad_rechazada');
    $ordenesAfectadas= \App\Models\Rechazo::distinct('order_id')->count('order_id');
    $hoy             = \App\Models\Rechazo::whereDate('fecha_rechazo', today())->count();
@endphp

<div class="kpis">
    <div class="kpi" style="border-left-color:var(--erp-danger);">
        <div class="kpi-icon">↩</div>
        <div class="kpi-label">Total rechazos</div>
        <div class="kpi-val" style="color:var(--erp-danger);">{{ $totalRechazos }}</div>
        <div class="kpi-sub">registros históricos</div>
    </div>
    <div class="kpi" style="border-left-color:var(--erp-warn);">
        <div class="kpi-icon">📦</div>
        <div class="kpi-label">Unidades devueltas</div>
        <div class="kpi-val" style="color:var(--erp-warn);">{{ number_format($totalUnidades,0) }}</div>
        <div class="kpi-sub">restituidas al stock</div>
    </div>
    <div class="kpi" style="border-left-color:var(--erp-accent);">
        <div class="kpi-icon">📋</div>
        <div class="kpi-label">Órdenes afectadas</div>
        <div class="kpi-val" style="color:var(--erp-accent);">{{ $ordenesAfectadas }}</div>
        <div class="kpi-sub">con al menos 1 rechazo</div>
    </div>
    <div class="kpi" style="border-left-color:#7c3aed;">
        <div class="kpi-icon">📅</div>
        <div class="kpi-label">Hoy</div>
        <div class="kpi-val" style="color:#7c3aed;">{{ $hoy }}</div>
        <div class="kpi-sub">rechazos registrados hoy</div>
    </div>
</div>

{{-- Filtros --}}
<div class="filter-bar">
    <form method="GET" style="display:flex;gap:8px;flex:1;flex-wrap:wrap;">
        🔍
        <input type="text" name="search" class="finput"
               value="{{ request('search') }}"
               placeholder="Buscar por N° orden o cliente...">
        <select name="motivo" class="fselect" onchange="this.form.submit()">
            <option value="">Todos los motivos</option>
            @foreach($motivos as $m)
                <option value="{{ $m }}" @selected(request('motivo')===$m)>{{ $m }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn-search"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg> Buscar</button>
        @if(request()->hasAny(['search','motivo']))
            <a href="{{ route('rechazos.index') }}"
               style="font-size:11px;color:#94a3b8;text-decoration:none;display:flex;align-items:center;">
                ✕ Limpiar
            </a>
        @endif
    </form>
</div>

{{-- Tabla --}}
<div class="table-wrap">
    <div class="result-bar">
        <span>Mostrando <strong>{{ $rechazos->count() }}</strong> de <strong>{{ $rechazos->total() }}</strong> rechazos</span>
        <span style="font-size:11px;color:#94a3b8;">Más recientes primero</span>
    </div>
    <div style="overflow-x:auto;">
    <table>
        <thead>
            <tr>
                <th>Fecha</th>
                <th>N° Orden</th>
                <th>Cliente</th>
                <th>Producto</th>
                <th style="text-align:center;">Cant. rechazada</th>
                <th>Motivo</th>
                <th>Observaciones</th>
            </tr>
        </thead>
        <tbody>
        @forelse($rechazos as $r)
        <tr>
            <td style="color:#94a3b8;white-space:nowrap;font-size:11px;">
                {{ \Carbon\Carbon::parse($r->fecha_rechazo)->format('d M Y') }}
            </td>
            <td>
                <span class="td-mono" style="color:var(--erp-accent);font-size:12px;">
                    {{ $r->order->numero_orden ?? '—' }}
                </span>
            </td>
            <td style="font-size:12px;color:var(--erp-ink);">
                {{ $r->order->client->razon_social ?? '—' }}
            </td>
            <td style="font-weight:600;color:var(--erp-ink);">
                {{ $r->detail->product->nombre ?? '—' }}
            </td>
            <td style="text-align:center;">
                <span class="badge badge-danger">
                    −{{ number_format($r->cantidad_rechazada,0) }} u.
                </span>
            </td>
            <td>
                <span class="badge badge-warn">{{ $r->motivo }}</span>
            </td>
            <td style="color:#64748b;font-size:11px;max-width:200px;">
                {{ $r->observaciones ?? '—' }}
            </td>
        </tr>
        @empty
        <tr class="empty-row">
            <td colspan="7">
                <div style="font-size:28px;margin-bottom:8px;">✅</div>
                <div style="font-weight:600;color:var(--erp-ink);margin-bottom:4px;">Sin rechazos registrados</div>
                <div style="font-size:12px;">Todos los pedidos fueron aceptados correctamente.</div>
            </td>
        </tr>
        @endforelse
        </tbody>
    </table>
    </div>
</div>

@if($rechazos->hasPages())
<div style="margin-top:1rem;">{{ $rechazos->links() }}</div>
@endif

</div>
</div>
@endsection