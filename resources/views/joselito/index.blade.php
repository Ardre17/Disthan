@extends('layouts.app')
@section('content')

<style>
:root{
    --erp-bg:#eef1f5;--erp-surface:#fff;--erp-border:#dde2ea;
    --erp-ink:#1c2733;--erp-ink-muted:#5b6b7d;
    --erp-accent:#0b5ed7;--erp-accent-dark:#0a4eb3;
    --erp-danger:#c0312b;--erp-danger-bg:#fbe9e8;
    --erp-warn:#b9690e;--erp-warn-bg:#fdf1e2;
    --erp-ok:#1c7c4d;--erp-ok-bg:#e8f5ee;
    --font-ui:'Segoe UI',sans-serif;--font-mono:'Consolas',monospace;
}
*{box-sizing:border-box;}
.page{background:var(--erp-bg);font-family:var(--font-ui);color:var(--erp-ink);padding:0;min-height:100vh;font-size:13px;}
.erp-bar{background:#1e3a5f;height:38px;display:flex;align-items:center;justify-content:space-between;padding:0 1.25rem;margin:-20px -20px 0;}
.erp-bar-left{display:flex;align-items:center;gap:10px;}
.erp-logo{color:#fff;font-size:13px;font-weight:700;}
.erp-sep{width:1px;height:18px;background:#334155;}
.erp-module{color:#7eb8f7;font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:.06em;}
.body{padding:1.1rem;}
.page-hdr{display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:1rem;flex-wrap:wrap;gap:8px;}
.page-title{font-size:17px;font-weight:700;color:#0f172a;display:flex;align-items:center;gap:8px;}
.page-title:before{content:"";width:4px;height:20px;background:var(--erp-accent);border-radius:2px;display:inline-block;}
.page-sub{font-size:11px;color:#64748b;margin-top:2px;}
.btn-new{background:var(--erp-accent);color:#fff;padding:8px 16px;border-radius:3px;font-size:12px;font-weight:600;text-decoration:none;display:inline-flex;align-items:center;gap:5px;transition:background .15s;}
.btn-new:hover{background:var(--erp-accent-dark);color:#fff;}
/* KPIs */
.kpis{display:grid;grid-template-columns:repeat(4,1fr);gap:8px;margin-bottom:1rem;}
@media(max-width:700px){.kpis{grid-template-columns:repeat(2,1fr);}}
.kpi{background:var(--erp-surface);border:1px solid var(--erp-border);border-radius:4px;padding:.75rem 1rem;border-left:4px solid;position:relative;overflow:hidden;}
.kpi-icon{position:absolute;right:10px;top:50%;transform:translateY(-50%);font-size:24px;opacity:.1;}
.kpi-label{font-size:10px;color:var(--erp-ink-muted);text-transform:uppercase;letter-spacing:.06em;font-weight:600;margin-bottom:3px;}
.kpi-val{font-size:20px;font-weight:800;color:var(--erp-ink);line-height:1;}
.kpi-sub{font-size:10px;color:#94a3b8;margin-top:1px;}
/* Info strip */
.info-strip{background:#eff6ff;border:1px solid #bfdbfe;border-left:4px solid var(--erp-accent);border-radius:4px;padding:.75rem 1rem;margin-bottom:1rem;font-size:12px;color:#1e40af;display:flex;align-items:center;gap:8px;}
/* Filtros */
.filter-bar{background:var(--erp-surface);border:1px solid var(--erp-border);border-radius:4px;padding:.75rem 1rem;margin-bottom:1rem;display:flex;gap:8px;align-items:center;flex-wrap:wrap;}
.finput,.fselect{padding:7px 9px;border:1px solid var(--erp-border);border-radius:3px;font-size:12px;color:var(--erp-ink);background:#fbfcfe;outline:none;font-family:var(--font-ui);transition:border-color .15s;}
.finput{flex:1;min-width:160px;}
.finput:focus,.fselect:focus{border-color:var(--erp-accent);box-shadow:0 0 0 2px rgba(11,94,215,.1);}
.btn-search{padding:7px 16px;background:var(--erp-ink);color:#fff;border:none;border-radius:3px;font-size:12px;font-weight:600;cursor:pointer;}
/* Cards */
.catalog{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:10px;margin-bottom:1.25rem;}
.item-card{background:var(--erp-surface);border:1px solid var(--erp-border);border-radius:4px;overflow:hidden;display:flex;flex-direction:column;transition:box-shadow .15s,transform .15s;border-top:3px solid;}
.item-card:hover{box-shadow:0 4px 14px rgba(20,30,45,.09);transform:translateY(-1px);}
.item-hdr{padding:.7rem .9rem .5rem;border-bottom:1px solid var(--erp-border);display:flex;justify-content:space-between;align-items:flex-start;gap:6px;}
.item-nombre{font-size:13px;font-weight:700;color:var(--erp-ink);line-height:1.3;}
.item-proveedor{font-size:10px;color:#94a3b8;margin-top:1px;}
.status-badge{display:inline-flex;align-items:center;gap:3px;font-size:10px;font-weight:700;padding:2px 7px;border-radius:3px;white-space:nowrap;flex-shrink:0;}
.sb-ok  {background:var(--erp-ok-bg);color:var(--erp-ok);border:1px solid #b7dfca;}
.sb-warn{background:var(--erp-warn-bg);color:var(--erp-warn);border:1px solid #f9d5a3;}
.item-body{padding:.75rem .9rem;flex:1;}
.item-stock{font-size:28px;font-weight:900;font-family:var(--font-mono);line-height:1;}
.item-stock-sub{font-size:10px;color:var(--erp-ink-muted);margin-top:1px;margin-bottom:8px;}
.mini-bar{width:100%;height:4px;background:#f1f5f9;border-radius:99px;overflow:hidden;margin-bottom:8px;}
.mini-fill{height:100%;border-radius:99px;}
.meta-tags{display:flex;gap:4px;flex-wrap:wrap;}
.meta-tag{display:inline-flex;align-items:center;gap:3px;font-size:10px;font-weight:600;padding:2px 7px;border-radius:3px;}
.tag-origen{background:#eff6ff;color:#1d4ed8;border:1px solid #bfdbfe;}
.tag-fecha{background:#f1f5f9;color:#475569;border:1px solid #e2e8f0;}
.item-footer{padding:.6rem .9rem;background:#f9fafb;border-top:1px solid var(--erp-border);display:flex;gap:5px;}
.btn-sm{flex:1;text-align:center;padding:6px;border-radius:3px;font-size:11px;font-weight:600;text-decoration:none;cursor:pointer;border:none;transition:background .15s;}
.btn-kardex{background:#fff;color:var(--erp-ok);border:1px solid var(--erp-ok);}
.btn-kardex:hover{background:var(--erp-ok-bg);}
/* Historial */
.ht-card{background:var(--erp-surface);border:1px solid var(--erp-border);border-radius:4px;overflow:hidden;}
.ht-hdr{padding:.85rem 1.1rem;border-bottom:1px solid var(--erp-border);display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;}
.ht table{width:100%;border-collapse:collapse;font-size:12px;}
.ht th{background:#f8fafc;color:#64748b;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.05em;padding:7px 10px;border-bottom:2px solid var(--erp-border);text-align:left;white-space:nowrap;}
.ht td{padding:7px 10px;border-bottom:1px solid #f8fafc;vertical-align:middle;color:#374151;}
.ht tbody tr:hover td{background:#f8fafc;}
.tipo-e{background:var(--erp-ok-bg);color:var(--erp-ok);font-size:10px;padding:2px 7px;border-radius:3px;font-weight:700;}
.tipo-s{background:var(--erp-danger-bg);color:var(--erp-danger);font-size:10px;padding:2px 7px;border-radius:3px;font-weight:700;}
.alert-ok{background:var(--erp-ok-bg);color:var(--erp-ok);border:1px solid #b7dfca;border-radius:4px;padding:8px 14px;font-size:12px;margin-bottom:.75rem;display:flex;align-items:center;gap:7px;}
.empty-state{grid-column:1/-1;background:var(--erp-surface);border:1px dashed var(--erp-border);border-radius:4px;padding:3rem;text-align:center;color:var(--erp-ink-muted);}
</style>


<style>
:root{--j-bg:#f3f6fb;--j-card:#fff;--j-line:#dfe7f1;--j-ink:#17243a;--j-muted:#687991;--j-blue:#2563eb;--j-green:#16834d;--j-green-bg:#e9f7ef;--j-amber:#b96b0e;--j-amber-bg:#fff5e6;--j-red:#c93636;--j-shadow:0 4px 16px rgba(26,48,78,.055)}
.j-page{background:var(--j-bg);color:var(--j-ink);font:13px 'Segoe UI',Arial,sans-serif;min-height:calc(100vh - 55px);padding:24px 22px 34px;margin:-20px -20px 0}
.j-wrap{max-width:1500px;margin:0 auto}
.j-head{display:flex;justify-content:space-between;align-items:flex-start;gap:14px;flex-wrap:wrap;margin-bottom:19px}
.j-title{font-size:23px;font-weight:850;letter-spacing:-.03em;margin:0;display:flex;align-items:center;gap:10px}
.j-title:before{content:"";width:5px;height:29px;border-radius:5px;background:var(--j-blue)}
.j-sub{margin:5px 0 0 15px;color:var(--j-muted);font-size:12px}
.j-btn{display:inline-flex;align-items:center;justify-content:center;gap:7px;padding:10px 15px;min-height:40px;border-radius:9px;border:1px solid var(--j-line);background:#fff;color:#465873;text-decoration:none;font-weight:750;font-size:12px;cursor:pointer}
.j-btn-primary{background:var(--j-blue);border-color:var(--j-blue);color:#fff}.j-btn-primary:hover{background:#1d4ed8;color:#fff}
.j-card{background:var(--j-card);border:1px solid var(--j-line);border-radius:14px;box-shadow:var(--j-shadow);overflow:hidden}
.j-card-h{padding:14px 17px;border-bottom:1px solid #eaf0f6;background:#fbfcfe;font-size:12px;font-weight:850;letter-spacing:.045em;text-transform:uppercase;color:#34445c}
.j-card-b{padding:16px 18px}
.j-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;margin-bottom:14px}
.j-kpi{background:#fff;border:1px solid var(--j-line);border-radius:13px;padding:15px;box-shadow:var(--j-shadow);position:relative;overflow:hidden}
.j-kpi:after{content:"";position:absolute;right:-20px;bottom:-28px;width:90px;height:90px;border-radius:50%;background:var(--kpi-tint,#eff6ff)}
.j-kpi-label{font-size:10px;text-transform:uppercase;letter-spacing:.06em;font-weight:850;color:var(--j-muted)}
.j-kpi-value{font-size:27px;font-weight:900;line-height:1.2;margin-top:5px;color:var(--j-ink);font-family:Consolas,monospace}
.j-kpi-note{font-size:10px;color:#8794a6;margin-top:3px}
.j-info{display:flex;gap:11px;align-items:flex-start;padding:14px 16px;border:1px solid #cfe0fb;border-radius:12px;background:#eff6ff;color:#244b83;margin-bottom:14px;line-height:1.55}
.j-info strong{display:block;color:#1d4075;margin-bottom:2px}
.j-principles{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:11px;margin-bottom:15px}
.j-principle{background:#fff;border:1px solid var(--j-line);border-radius:12px;padding:13px 14px;display:flex;gap:10px;align-items:flex-start}
.j-principle-icon{width:34px;height:34px;flex:0 0 34px;border-radius:10px;background:#eef4ff;display:grid;place-items:center;font-size:17px}
.j-principle b{display:block;font-size:11px;margin:1px 0 4px}.j-principle span{font-size:10px;color:var(--j-muted);line-height:1.45}
.j-filter{display:flex;gap:9px;align-items:center;flex-wrap:wrap;padding:12px;background:#fff;border:1px solid var(--j-line);border-radius:12px;margin-bottom:14px}
.j-input,.j-select,.j-textarea{border:1px solid #d5dfeb;border-radius:9px;padding:10px 12px;background:#fff;color:var(--j-ink);font:13px 'Segoe UI',Arial,sans-serif;outline:0;width:100%;min-height:41px}
.j-input:focus,.j-select:focus,.j-textarea:focus{border-color:#79aaf4;box-shadow:0 0 0 3px #dbeafe}
.j-filter .j-input{flex:1;min-width:190px;width:auto}.j-filter .j-select{width:auto;min-width:180px}
.j-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(270px,1fr));gap:12px;margin-bottom:16px}
.j-item{background:#fff;border:1px solid var(--j-line);border-radius:13px;overflow:hidden;box-shadow:var(--j-shadow);display:flex;flex-direction:column;transition:.15s}
.j-item:hover{transform:translateY(-2px);box-shadow:0 8px 22px rgba(26,48,78,.09)}
.j-item-top{padding:14px 15px 11px;border-bottom:1px solid #edf1f6;display:flex;justify-content:space-between;gap:9px}
.j-item-name{font-size:13px;font-weight:850;line-height:1.4}.j-item-provider{font-size:10px;color:var(--j-muted);margin-top:4px}
.j-item-body{padding:14px 15px;flex:1}.j-item-stock{font:900 30px/1.1 Consolas,monospace;color:var(--j-green)}
.j-item-stock-sub{font-size:10px;color:var(--j-muted);margin:3px 0 12px}
.j-tags{display:flex;gap:6px;flex-wrap:wrap}.j-tag{display:inline-flex;padding:5px 8px;border-radius:7px;background:#eff6ff;color:#28559a;border:1px solid #d8e7ff;font-size:10px;font-weight:700}
.j-tag-muted{background:#f5f7fa;border-color:#e7edf4;color:#61718a}
.j-item-foot{padding:11px 14px;background:#fbfcfe;border-top:1px solid #edf1f6}
.j-badge{display:inline-flex;padding:5px 8px;border-radius:7px;font-size:10px;font-weight:850;white-space:nowrap}
.j-ok{background:var(--j-green-bg);color:var(--j-green)}.j-warn{background:var(--j-amber-bg);color:var(--j-amber)}.j-done{background:#f1f5f9;color:#64748b}
.j-table-wrap{overflow-x:auto}.j-table{width:100%;border-collapse:collapse;min-width:780px;font-size:12px}
.j-table th{background:#f8fafc;padding:11px 12px;text-align:left;color:#64748b;font-size:10px;text-transform:uppercase;letter-spacing:.05em;white-space:nowrap;border-bottom:1px solid var(--j-line)}
.j-table td{padding:11px 12px;border-bottom:1px solid #edf1f6;vertical-align:middle}.j-table tbody tr:hover{background:#f8fbff}
.j-empty{text-align:center;padding:35px 14px;color:#8794a6}
.j-alert{padding:11px 14px;border-radius:10px;margin-bottom:13px;background:#effaf3;border:1px solid #b9e4cb;color:#187347}
.j-alert-error{background:#fff5f5;border-color:#f2c5c5;color:#a52b2b}
.j-layout{display:grid;grid-template-columns:minmax(0,1fr) 300px;gap:14px;align-items:start}
.j-form-card{background:#fff;border:1px solid var(--j-line);border-radius:13px;box-shadow:var(--j-shadow);overflow:hidden;margin-bottom:13px}
.j-section-head{padding:14px 17px;background:#fbfcfe;border-bottom:1px solid #eaf0f6;display:flex;align-items:center;gap:10px}
.j-num{width:27px;height:27px;border-radius:9px;background:#eaf1ff;color:#2457a6;display:grid;place-items:center;font-weight:900}
.j-section-title{font-size:12px;font-weight:850;letter-spacing:.04em;text-transform:uppercase}
.j-fields{padding:17px;display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
.j-field{display:flex;flex-direction:column;gap:6px;min-width:0}.j-label{font-size:11px;font-weight:800;color:#52647c}
.j-help{font-size:10px;color:#8794a6;line-height:1.45}
.j-side{padding:15px 16px}.j-side-step{display:flex;gap:10px;padding:9px 0;border-bottom:1px solid #edf1f6;font-size:11px;line-height:1.5;color:#52647c}.j-side-step:last-child{border:0}
.j-step-no{width:22px;height:22px;flex:0 0 22px;border-radius:7px;background:#edf4ff;color:#2457a6;display:grid;place-items:center;font-weight:850}
.j-actions{display:flex;gap:9px;flex-wrap:wrap;padding:0 17px 17px}
@media(max-width:900px){.j-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}.j-layout{grid-template-columns:1fr}}
@media(max-width:620px){.j-page{padding:21px 12px 28px;margin:-20px -12px 0}.j-title{font-size:20px}.j-principles{grid-template-columns:1fr}.j-fields{grid-template-columns:1fr}.j-kpis{gap:8px}.j-kpi{padding:12px}.j-kpi-value{font-size:23px}}

</style>

<div class="j-page"><div class="j-wrap">
<div class="j-body">

@if(session('success'))
<div class="alert-ok">✅ {{ session('success') }}</div>
@endif

<div class="j-head">
    <div>
        <h1 class="j-title">Almacén Joselito</h1>
        <p class="j-sub">Control de mercadería temporal · Recepción desde provincias · Valle Fértil</p>
    </div>
    <a href="{{ route('joselito.create') }}" class="j-btn j-btn-primary">
        📦 Registrar llegada
    </a>
</div>


<div class="j-principles">
    <div class="j-principle"><div class="j-principle-icon">🧭</div><div><b>Trazabilidad de origen a destino</b><span>Registra procedencia, proveedor, fecha de llegada y cada movimiento para reconstruir el recorrido de la mercadería.</span></div></div>
    <div class="j-principle"><div class="j-principle-icon">🔄</div><div><b>Información siempre actualizada</b><span>Registra entradas y salidas cuando ocurren. El saldo del sistema debe reflejar las existencias reales.</span></div></div>
    <div class="j-principle"><div class="j-principle-icon">📋</div><div><b>Movimientos con sustento</b><span>Indica el motivo y destino de cada salida para evitar diferencias y pérdidas de seguimiento.</span></div></div>
</div>

{{-- KPIs --}}
<div class="j-kpis">
    <div class="j-kpi" style="border-left-color:var(--erp-accent);">
        <div class="j-kpi-icon">📦</div>
        <div class="j-kpi-label">Ítems en almacén</div>
        <div class="j-kpi-value">{{ $totalItems }}</div>
        <div class="j-kpi-note">mercadería con stock</div>
    </div>
    <div class="j-kpi" style="border-left-color:var(--erp-ok);background:var(--erp-ok-bg);">
        <div class="j-kpi-icon">📫</div>
        <div class="j-kpi-label">Total cajas</div>
        <div class="j-kpi-value" style="color:var(--erp-ok);">{{ number_format($totalCajas,0) }}</div>
        <div class="j-kpi-note">cajas disponibles</div>
    </div>
    <div class="j-kpi" style="border-left-color:#f59e0b;">
        <div class="j-kpi-icon">⚠️</div>
        <div class="j-kpi-label">Stock bajo</div>
        <div class="j-kpi-value" style="color:var(--erp-warn);">{{ $poco }}</div>
        <div class="j-kpi-note">≤ 10 cajas</div>
    </div>
    <div class="j-kpi" style="border-left-color:#7c3aed;">
        <div class="j-kpi-icon">🗺️</div>
        <div class="j-kpi-label">Provincias activas</div>
        <div class="j-kpi-value" style="color:#7c3aed;">{{ $provincias->count() }}</div>
        <div class="j-kpi-note">orígenes distintos</div>
    </div>
</div>

{{-- Info strip --}}
<div class="j-info">
    ℹ️ Solo se muestran ítems con stock mayor a 0.
    Cuando una mercadería es despachada completamente desaparece de esta vista,
    pero su historial sigue disponible en el kardex individual.
</div>

{{-- Filtros --}}
<div class="j-filter">
    🔍
    <input type="text" class="j-input" id="filtQ"
           placeholder="Buscar por nombre, proveedor u origen..."
           oninput="filtrarCards(this.value)">
    <select class="j-select" id="filtOrigen" onchange="filtrarCards()">
        <option value="">Todas las provincias</option>
        @foreach($provincias as $p)
            <option value="{{ strtolower($p) }}">{{ $p }}</option>
        @endforeach
    </select>
</div>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.65rem;flex-wrap:wrap;gap:6px;">
    <span style="font-size:12px;color:var(--erp-ink-muted);">
        <strong id="countVisible" style="color:var(--erp-ink);">{{ $totalItems }}</strong>
        ítem(s) en almacén
    </span>
    <span style="font-size:11px;color:#94a3b8;">Ordenado por fecha de llegada</span>
</div>

{{-- Cards --}}
<div class="j-grid" id="catalogGrid">
@forelse($items as $item)
@php
    $est   = $item->estado;
    $topC  = $est === 'EN_ALMACEN' ? '#22c55e' : '#f59e0b';
    $stkC  = $est === 'EN_ALMACEN' ? 'var(--erp-ok)' : 'var(--erp-warn)';
    $sbCls = $est === 'EN_ALMACEN' ? 'sb-ok' : 'sb-warn';
    $sbLbl = $est === 'EN_ALMACEN' ? '✅ En almacén' : '⚠ Pocas cajas';
    $pct   = min(100, round($item->cantidad_actual / max($items->max('cantidad_actual'), 1) * 100));
    $diasAlmacenado = $item->fecha_llegada
        ? \Carbon\Carbon::parse($item->fecha_llegada)->startOfDay()->diffInDays(now()->startOfDay())
        : null;
@endphp
<div class="j-item"
     style="border-top-color:{{ $topC }};"
     data-q="{{ strtolower($item->nombre.' '.$item->proveedor.' '.$item->origen) }}"
     data-origen="{{ strtolower($item->origen) }}">

    <div class="j-item-top">
        <div>
            <div class="j-item-name">{{ $item->nombre }}</div>
            <div class="j-item-provider">{{ $item->proveedor }}</div>
        </div>
        <span class="status-badge {{ $sbCls }}">{{ $sbLbl }}</span>
    </div>

    <div class="j-item-body">
        <div class="j-item-stock" style="color:{{ $stkC }};">
            {{ number_format($item->cantidad_actual, 0) }}
        </div>
        <div class="j-item-stock-sub">cajas en almacén</div>
        <div class="mini-bar">
            <div class="mini-fill" style="width:{{ $pct }}%;background:{{ $topC }};"></div>
        </div>
        <div class="j-tags">
            <span class="j-tag">
                🗺️ {{ $item->origen }}
            </span>
            <span class="j-tag j-tag-muted">
                📅 {{ \Carbon\Carbon::parse($item->fecha_llegada)->format('d M Y') }}
            </span>
            @if($diasAlmacenado !== null)
            <span class="j-tag" style="background:#eef4ff;color:#315b9b;border-color:#d9e6ff;">
                ⏱️ Tiempo almacenado: <strong>{{ $diasAlmacenado === 0 ? 'Hoy' : $diasAlmacenado.' '.($diasAlmacenado === 1 ? 'día' : 'días') }}</strong>
            </span>
            @endif
        </div>
        @if($item->observaciones)
        <div style="font-size:11px;color:#94a3b8;margin-top:6px;font-style:italic;">
            "{{ $item->observaciones }}"
        </div>
        @endif
    </div>

    <div class="j-item-foot">
        <a href="{{ route('joselito.show', $item) }}" class="btn-sm btn-kardex">
            📋 Kardex / Movimientos
        </a>
    </div>
</div>
@empty
<div class="empty-state">
    <div style="font-size:40px;margin-bottom:8px;">📭</div>
    <div style="font-size:14px;font-weight:600;color:var(--erp-ink);">
        No hay mercadería en almacén
    </div>
    <div style="font-size:12px;margin:.5rem 0 1rem;">
        Toda la mercadería ha sido despachada o aún no ha llegado.
    </div>
    <a href="{{ route('joselito.create') }}" class="btn-new">
        📦 Registrar llegada
    </a>
</div>
@endforelse
</div>

{{-- Historial global --}}
<div class="j-card">
    <div class="j-card-h">
        <div style="font-size:13px;font-weight:700;color:var(--erp-ink);">
            📋 Historial de movimientos
        </div>
        <div style="display:flex;gap:7px;flex-wrap:wrap;">
            <select class="j-select" onchange="filtrarHist(this.value,'tipo')">
                <option value="">Todos</option>
                <option value="ENTRADA">⬆ Entradas</option>
                <option value="SALIDA">⬇ Salidas</option>
            </select>
            <input class="j-input" style="width:180px;"
                   placeholder="Buscar mercadería..."
                   oninput="filtrarHist(this.value,'nombre')">
        </div>
    </div>
    <div class="j-table-wrap">
        <table class="j-table">
            <thead>
                <tr>
                    <th>Fecha</th>
                    <th>Mercadería</th>
                    <th>Proveedor</th>
                    <th>Origen</th>
                    <th>Tipo</th>
                    <th>Cajas</th>
                    <th>Saldo</th>
                    <th>Motivo</th>
                    <th>Destino</th>
                </tr>
            </thead>
            <tbody id="histTbody">
            @forelse($movimientos as $mov)
            <tr data-tipo="{{ $mov->tipo }}"
                data-nombre="{{ strtolower($mov->item->nombre ?? '') }}">
                <td style="color:#94a3b8;white-space:nowrap;font-size:11px;">
                    {{ \Carbon\Carbon::parse($mov->created_at)->format('d M Y H:i') }}
                </td>
                <td style="font-weight:600;color:var(--erp-ink);">
                    {{ $mov->item->nombre ?? '—' }}
                </td>
                <td style="color:#64748b;font-size:11px;">
                    {{ $mov->item->proveedor ?? '—' }}
                </td>
                <td>
                    <span class="j-tag" style="font-size:10px;">
                        🗺️ {{ $mov->item->origen ?? '—' }}
                    </span>
                </td>
                <td>
                    <span class="{{ $mov->tipo === 'ENTRADA' ? 'tipo-e' : 'tipo-s' }}">
                        {{ $mov->tipo === 'ENTRADA' ? '⬆ ENTRADA' : '⬇ SALIDA' }}
                    </span>
                </td>
                <td style="font-weight:700;font-family:var(--font-mono);
                    color:{{ $mov->tipo === 'ENTRADA' ? 'var(--erp-ok)' : 'var(--erp-danger)' }};">
                    {{ $mov->tipo === 'ENTRADA' ? '+' : '−' }}{{ number_format($mov->cantidad,0) }}
                </td>
                <td style="font-family:var(--font-mono);color:var(--erp-ink-muted);">
                    {{ number_format($mov->saldo_post,0) }}
                </td>
                <td style="color:#475569;">{{ $mov->motivo ?? '—' }}</td>
                <td style="color:#94a3b8;font-size:11px;">
                    {{ $mov->destino ?? '—' }}
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="9" style="text-align:center;color:#94a3b8;padding:2rem;">
                    Sin movimientos registrados
                </td>
            </tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

</div>
</div>
</div>

<script>
var hFiltTipo='', hFiltNombre='';

function filtrarCards(q) {
    var texto  = typeof q === 'string' ? q.toLowerCase() : document.getElementById('filtQ').value.toLowerCase();
    var origen = document.getElementById('filtOrigen').value.toLowerCase();
    var cards  = document.querySelectorAll('#catalogGrid .item-card');
    var visible = 0;
    cards.forEach(function(c){
        var mQ = !texto  || c.dataset.q.includes(texto);
        var mO = !origen || c.dataset.origen === origen;
        c.style.display = (mQ && mO) ? '' : 'none';
        if (mQ && mO) visible++;
    });
    var cnt = document.getElementById('countVisible');
    if(cnt) cnt.textContent = visible;
}

function filtrarHist(val, campo) {
    if(campo === 'tipo')   hFiltTipo   = val;
    if(campo === 'nombre') hFiltNombre = val.toLowerCase();
    document.querySelectorAll('#histTbody tr[data-tipo]').forEach(function(tr){
        var mT = !hFiltTipo   || tr.dataset.tipo   === hFiltTipo;
        var mN = !hFiltNombre || tr.dataset.nombre.includes(hFiltNombre);
        tr.style.display = (mT && mN) ? '' : 'none';
    });
}
</script>

@endsection