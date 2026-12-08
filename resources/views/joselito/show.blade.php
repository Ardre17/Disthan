@extends('layouts.app')
@section('content')

<style>
:root{--erp-bg:#eef1f5;--erp-surface:#fff;--erp-border:#dde2ea;--erp-ink:#1c2733;--erp-ink-muted:#5b6b7d;--erp-accent:#0b5ed7;--erp-danger:#c0312b;--erp-danger-bg:#fbe9e8;--erp-warn:#b9690e;--erp-warn-bg:#fdf1e2;--erp-ok:#1c7c4d;--erp-ok-bg:#e8f5ee;--font-ui:'Segoe UI',sans-serif;--font-mono:'Consolas',monospace;}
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
.layout{display:grid;grid-template-columns:1fr 300px;gap:14px;}
@media(max-width:900px){.layout{grid-template-columns:1fr;}}
.card{background:var(--erp-surface);border:1px solid var(--erp-border);border-radius:4px;margin-bottom:10px;}
.card-hdr{background:#f4f6f9;border-bottom:1px solid var(--erp-border);padding:.65rem 1rem;font-size:11px;font-weight:700;color:var(--erp-ink);text-transform:uppercase;letter-spacing:.06em;display:flex;justify-content:space-between;align-items:center;}
.card-body{padding:1rem;}
.stock-hero{text-align:center;padding:1.5rem;border-radius:4px;margin-bottom:1rem;}
.stock-big{font-size:52px;font-weight:900;line-height:1;font-family:var(--font-mono);}
.info-row{display:flex;justify-content:space-between;align-items:center;font-size:12px;padding:6px 0;border-bottom:1px solid #f4f6f9;color:var(--erp-ink-muted);}
.info-row:last-child{border:none;}
.info-val{font-weight:600;color:var(--erp-ink);}
.status-badge{display:inline-flex;align-items:center;gap:3px;font-size:10px;font-weight:700;padding:3px 8px;border-radius:3px;}
.sb-ok  {background:var(--erp-ok-bg);color:var(--erp-ok);border:1px solid #b7dfca;}
.sb-warn{background:var(--erp-warn-bg);color:var(--erp-warn);border:1px solid #f9d5a3;}
.sb-done{background:#f1f5f9;color:#64748b;border:1px solid #e2e8f0;}
.flabel{font-size:10px;font-weight:700;color:var(--erp-ink-muted);text-transform:uppercase;letter-spacing:.06em;display:block;margin-bottom:3px;}
.finput,.fselect{padding:7px 9px;border:1px solid var(--erp-border);border-radius:3px;font-size:12px;color:var(--erp-ink);background:#fbfcfe;outline:none;width:100%;font-family:var(--font-ui);transition:border-color .15s;}
.finput:focus,.fselect:focus{border-color:var(--erp-accent);box-shadow:0 0 0 2px rgba(11,94,215,.1);}
.field{display:flex;flex-direction:column;gap:3px;margin-bottom:8px;}
.tipo-btns{display:grid;grid-template-columns:1fr 1fr;gap:6px;margin-bottom:10px;}
.tipo-btn{padding:10px;border:2px solid var(--erp-border);border-radius:3px;font-size:12px;font-weight:700;cursor:pointer;text-align:center;background:#fff;color:var(--erp-ink-muted);transition:.15s;}
.tipo-btn.active-e{border-color:var(--erp-ok);background:var(--erp-ok-bg);color:var(--erp-ok);}
.tipo-btn.active-s{border-color:var(--erp-danger);background:var(--erp-danger-bg);color:var(--erp-danger);}
.btn-submit{width:100%;padding:10px;border:none;border-radius:3px;font-size:13px;font-weight:700;cursor:pointer;transition:background .15s;margin-top:4px;}
.btn-submit.entrada{background:var(--erp-ok);color:#fff;}
.btn-submit.entrada:hover{background:#166534;}
.btn-submit.salida{background:var(--erp-danger);color:#fff;}
.btn-submit.salida:hover{background:#991b1b;}
.kardex-table{width:100%;border-collapse:collapse;font-size:12px;}
.kardex-table th{background:#f8fafc;color:#64748b;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.05em;padding:7px 10px;border-bottom:2px solid var(--erp-border);text-align:left;white-space:nowrap;}
.kardex-table td{padding:7px 10px;border-bottom:1px solid #f8fafc;vertical-align:middle;}
.kardex-table tbody tr:hover td{background:#f8fafc;}
.tipo-e{background:var(--erp-ok-bg);color:var(--erp-ok);font-size:10px;padding:2px 7px;border-radius:3px;font-weight:700;white-space:nowrap;}
.tipo-s{background:var(--erp-danger-bg);color:var(--erp-danger);font-size:10px;padding:2px 7px;border-radius:3px;font-weight:700;white-space:nowrap;}
.alert-ok{background:var(--erp-ok-bg);color:var(--erp-ok);border:1px solid #b7dfca;border-radius:4px;padding:8px 14px;font-size:12px;margin-bottom:.75rem;display:flex;align-items:center;gap:7px;}
.alert-err{background:var(--erp-danger-bg);color:var(--erp-danger);border:1px solid #f3c7c4;border-radius:4px;padding:8px 14px;font-size:12px;margin-bottom:.75rem;}
.btn-back{background:#fff;color:#5b6b7d;border:1px solid #dde2ea;padding:7px 14px;border-radius:3px;font-size:12px;font-weight:600;text-decoration:none;display:inline-flex;align-items:center;gap:5px;}
.meta-tag{display:inline-flex;align-items:center;gap:3px;font-size:10px;font-weight:600;padding:2px 7px;border-radius:3px;}
.tag-origen{background:#eff6ff;color:#1d4ed8;border:1px solid #bfdbfe;}
.despachado-banner{background:#1e293b;border-radius:4px;padding:1rem;text-align:center;color:#94a3b8;font-size:13px;margin-bottom:10px;}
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

@if(session('success'))<div class="j-alert">✅ {{ session('success') }}</div>@endif
@if($errors->any())
<div class="j-alert j-alert-error">
    <strong>⚠️</strong>
    @foreach($errors->all() as $e){{ $e }} @endforeach
</div>
@endif

@php
    $est   = $joselito->estado;
    $stkC  = match($est){ 'EN_ALMACEN'=>'var(--erp-ok)','POCO'=>'var(--erp-warn)',default=>'#64748b' };
    $stBg  = match($est){ 'EN_ALMACEN'=>'var(--erp-ok-bg)','POCO'=>'var(--erp-warn-bg)',default=>'#f1f5f9' };
    $sbCls = match($est){ 'EN_ALMACEN'=>'sb-ok','POCO'=>'sb-warn',default=>'sb-done' };
    $sbLbl = match($est){ 'EN_ALMACEN'=>'✅ En almacén','POCO'=>'⚠ Pocas cajas',default=>'📭 Despachado' };
    $totalEntradas = $joselito->movements->where('tipo','ENTRADA')->sum('cantidad');
    $totalSalidas  = $joselito->movements->where('tipo','SALIDA')->sum('cantidad');
    $despachado    = $joselito->cantidad_actual <= 0;
@endphp

<div class="j-head">
    <div>
        <h1 class="j-title">{{ $joselito->nombre }}</h1>
        <div style="font-size:11px;color:#64748b;margin-top:2px;">
            Proveedor: <strong>{{ $joselito->proveedor }}</strong>
            · Kardex individual · historial de movimientos
        </div>
    </div>
    <a href="{{ route('joselito.index') }}" class="j-btn">← Volver al almacén</a>
</div>

@if($despachado)
<div class="despachado-banner">
    📭 Esta mercadería fue completamente despachada.
    Puedes ver su historial abajo pero ya no aparece en el almacén principal.
</div>
@endif

<div class="j-layout">
<div>

    {{-- Info --}}
    <div class="j-form-card">
        <div class="j-card-h">Información de la mercadería</div>
        <div class="j-card-b">
            <div class="stock-hero" style="background:{{ $stBg }};">
                <div style="font-size:28px;margin-bottom:6px;">📦</div>
                <div class="stock-big" style="color:{{ $stkC }};">
                    {{ number_format($joselito->cantidad_actual, 0) }}
                </div>
                <div style="font-size:12px;color:var(--erp-ink-muted);margin-top:4px;">
                    cajas en almacén
                </div>
                <div style="margin-top:8px;">
                    <span class="status-badge {{ $sbCls }}">{{ $sbLbl }}</span>
                </div>
            </div>
            <div class="info-row">
                <span>Proveedor</span>
                <span class="info-val">{{ $joselito->proveedor }}</span>
            </div>
            <div class="info-row">
                <span>Origen</span>
                <span>
                    <span class="j-tag">🗺️ {{ $joselito->origen }}</span>
                </span>
            </div>
            <div class="info-row">
                <span>Fecha de llegada</span>
                <span class="info-val">
                    {{ \Carbon\Carbon::parse($joselito->fecha_llegada)->format('d M Y') }}
                </span>
            </div>
            <div class="info-row">
                <span>Total entradas</span>
                <span class="info-val" style="color:var(--erp-ok);">
                    +{{ number_format($totalEntradas, 0) }} cajas
                </span>
            </div>
            <div class="info-row">
                <span>Total salidas</span>
                <span class="info-val" style="color:var(--erp-danger);">
                    −{{ number_format($totalSalidas, 0) }} cajas
                </span>
            </div>
            @if($joselito->observaciones)
            <div class="info-row">
                <span>Observaciones</span>
                <span class="info-val" style="font-size:11px;max-width:60%;text-align:right;">
                    {{ $joselito->observaciones }}
                </span>
            </div>
            @endif
        </div>
    </div>

    {{-- Tabla kardex --}}
    <div class="j-form-card">
        <div class="j-card-h">
            <span>Historial de movimientos</span>
            <span style="font-size:11px;color:#94a3b8;font-weight:400;text-transform:none;letter-spacing:0;">
                {{ $movements->total() }} registros
            </span>
        </div>
        <div style="overflow-x:auto;">
            <table class="j-table">
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Tipo</th>
                        <th style="text-align:right;">Cajas</th>
                        <th style="text-align:right;">Saldo</th>
                        <th>Motivo</th>
                        <th>Destino</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($movements as $mov)
                <tr>
                    <td style="color:#94a3b8;white-space:nowrap;font-size:11px;">
                        {{ \Carbon\Carbon::parse($mov->created_at)->format('d M Y H:i') }}
                    </td>
                    <td>
                        <span class="{{ $mov->tipo === 'ENTRADA' ? 'tipo-e' : 'tipo-s' }}">
                            {{ $mov->tipo === 'ENTRADA' ? '⬆ ENTRADA' : '⬇ SALIDA' }}
                        </span>
                    </td>
                    <td style="text-align:right;font-weight:700;font-family:var(--font-mono);
                        color:{{ $mov->tipo === 'ENTRADA' ? 'var(--erp-ok)' : 'var(--erp-danger)' }};">
                        {{ $mov->tipo === 'ENTRADA' ? '+' : '−' }}{{ number_format($mov->cantidad,0) }}
                    </td>
                    <td style="text-align:right;font-family:var(--font-mono);color:var(--erp-ink-muted);">
                        {{ number_format($mov->saldo_post,0) }}
                    </td>
                    <td style="color:#475569;">{{ $mov->motivo ?? '—' }}</td>
                    <td style="color:#94a3b8;font-size:11px;">{{ $mov->destino ?? '—' }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" style="text-align:center;color:#94a3b8;padding:2rem;">
                        Sin movimientos registrados
                    </td>
                </tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if($movements->hasPages())
        <div style="padding:.75rem 1rem;border-top:1px solid var(--erp-border);">
            {{ $movements->links() }}
        </div>
        @endif
    </div>

</div>

{{-- Panel movimiento --}}
<div>
    <div class="j-form-card" style="position:sticky;top:10px;">
        <div class="j-card-h">Registrar movimiento</div>
        <div class="j-card-b">

            @if($despachado)
            <div style="text-align:center;padding:1rem;color:#94a3b8;font-size:12px;">
                📭 Esta mercadería ya fue despachada completamente.<br>
                Si llegó más stock, registra una nueva entrada.
            </div>
            @endif

            <div class="j-card-b">
            <p style="font-size:11px;color:#687991;line-height:1.55;margin:0 0 13px;">Registra una entrada o salida cuando la mercadería se mueva físicamente. Cada movimiento actualiza el saldo y conserva el historial.</p>
            <button type="button" class="j-btn j-btn-primary" style="width:100%;" onclick="openJoselitoModal()">＋ Registrar movimiento</button>
            <div style="margin-top:13px;padding:14px;border-radius:11px;background:#eef4ff;text-align:center;">
                <div style="font-size:10px;font-weight:850;color:#64748b;text-transform:uppercase;">Cajas actuales</div>
                <div style="font:900 30px Consolas,monospace;color:{{ $stkC }};margin:6px 0;">{{ number_format($joselito->cantidad_actual, 0) }}</div>
                <div style="font-size:10px;color:#8794a6;">Disponibles en almacén Joselito</div>
            </div>
        </div>

            <hr style="border:none;border-top:1px solid #f1f5f9;margin:1rem 0;">

            {{-- Stock actual --}}
            <div style="background:#f4f6f9;border-radius:3px;padding:12px;text-align:center;">
                <div style="font-size:28px;margin-bottom:4px;">📦</div>
                <div style="font-size:10px;color:var(--erp-ink-muted);text-transform:uppercase;letter-spacing:.06em;margin-bottom:3px;">
                    Cajas actuales
                </div>
                <div style="font-size:28px;font-weight:900;font-family:var(--font-mono);color:{{ $stkC }};">
                    {{ number_format($joselito->cantidad_actual, 0) }}
                </div>
                <div style="font-size:10px;color:#94a3b8;margin-top:2px;">
                    cajas en almacén Joselito
                </div>
            </div>

        </div>
    </div>
</div>

</div>
</div>
</div>


<div class="j-modal-backdrop" id="joselitoModal" style="display:none;position:fixed;inset:0;z-index:9999;background:rgba(15,29,48,.58);align-items:center;justify-content:center;padding:16px;">
 <div style="width:min(100%,620px);max-height:92vh;overflow:auto;background:#fff;border-radius:16px;box-shadow:0 25px 80px rgba(15,23,42,.25);">
  <div style="display:flex;justify-content:space-between;align-items:center;padding:17px 20px;border-bottom:1px solid #e8edf4;"><strong style="font-size:17px;">Registrar movimiento</strong><button type="button" onclick="closeJoselitoModal()" style="border:1px solid #dfe7f1;border-radius:9px;background:#fff;padding:6px 12px;font-size:18px;">×</button></div>
  <div style="padding:18px 20px;"><form method="POST"
                  action="{{ route('joselito.movimiento', $joselito) }}">
            @csrf

            <div class="tipo-btns">
                <button type="button" class="tipo-btn active-e"
                        id="btnEntrada" onclick="setTipo('ENTRADA')">
                    ⬆ ENTRADA
                </button>
                <button type="button" class="tipo-btn"
                        id="btnSalida" onclick="setTipo('SALIDA')">
                    ⬇ SALIDA
                </button>
            </div>
            <input type="hidden" name="tipo" id="inputTipo" value="ENTRADA">

            <div class="field">
                <label class="flabel">
                    Cajas <span style="color:#c0312b;">*</span>
                </label>
                <input type="number" name="cantidad" class="finput"
                       placeholder="0" min="1" step="1" required
                       style="font-size:20px;font-weight:800;text-align:center;font-family:var(--font-mono);">
            </div>

            <div class="field" id="campoMotivo">
                <label class="flabel">
                    Motivo <span style="color:#c0312b;">*</span>
                </label>
                <select name="motivo" class="fselect" id="selectMotivo" required>
                    <option value="">Seleccionar motivo</option>
                    @foreach(['Llegada de provincia','Reingreso de mercadería','Ajuste de inventario','Otro'] as $m)
                        <option value="{{ $m }}">{{ $m }}</option>
                    @endforeach
                </select>
            </div>

            <div class="field" id="campoDestino" style="display:none;">
                <label class="flabel">Destino de salida</label>
                <input type="text" name="destino" class="finput"
                       placeholder="Ej: Almacén central, Cliente X">
                <span style="font-size:10px;color:#94a3b8;margin-top:1px;">
                    ¿A dónde va esta mercadería?
                </span>
            </div>

            <button type="submit" class="btn-submit entrada" id="btnSubmit">
                ⬆ Registrar entrada
            </button>

            </form></div>
 </div>
</div>
<style>
.j-modal-backdrop.open{display:flex!important}
.j-modal-backdrop .finput,.j-modal-backdrop .fselect{border:1px solid #d5dfeb;border-radius:9px;padding:10px 12px;min-height:42px;width:100%}
.j-modal-backdrop .tipo-btn{border-radius:9px;padding:11px}
.j-modal-backdrop .btn-submit{border-radius:9px;padding:12px}
.j-modal-backdrop .field{margin-bottom:13px}
</style>
<script>
function openJoselitoModal(){document.getElementById('joselitoModal').classList.add('open');document.body.style.overflow='hidden';}
function closeJoselitoModal(){document.getElementById('joselitoModal').classList.remove('open');document.body.style.overflow='';}
document.getElementById('joselitoModal').addEventListener('click',function(e){if(e.target===this)closeJoselitoModal();});
document.addEventListener('keydown',function(e){if(e.key==='Escape')closeJoselitoModal();});
@if($errors->any()) openJoselitoModal(); @endif
</script>

<script>
var motivosEntrada = [
    'Llegada de provincia',
    'Reingreso de mercadería',
    'Ajuste de inventario',
    'Otro'
];
var motivosSalida = [
    'Traslado al almacén central',
    'Entrega a cliente',
    'Traslado a otro destino',
    'Devolución a proveedor',
    'Merma',
    'Ajuste de inventario',
    'Otro'
];

function setTipo(tipo) {
    document.getElementById('inputTipo').value = tipo;
    var btnE    = document.getElementById('btnEntrada');
    var btnS    = document.getElementById('btnSalida');
    var sub     = document.getElementById('btnSubmit');
    var select  = document.getElementById('selectMotivo');
    var destino = document.getElementById('campoDestino');

    // Actualizar estilos de botones
    if (tipo === 'ENTRADA') {
        btnE.className = 'tipo-btn active-e';
        btnS.className = 'tipo-btn';
        sub.className  = 'btn-submit entrada';
        sub.textContent = '⬆ Registrar entrada';
        destino.style.display = 'none';
    } else {
        btnE.className = 'tipo-btn';
        btnS.className = 'tipo-btn active-s';
        sub.className  = 'btn-submit salida';
        sub.textContent = '⬇ Registrar salida';
        destino.style.display = '';
    }

    // Actualizar opciones de motivo
    var motivos = tipo === 'ENTRADA' ? motivosEntrada : motivosSalida;
    select.innerHTML = '<option value="">Seleccionar motivo</option>';
    motivos.forEach(function(m){
        var opt = document.createElement('option');
        opt.value = m;
        opt.textContent = m;
        select.appendChild(opt);
    });
}
</script>

@endsection