@extends('layouts.app')
@section('content')

<style>
:root{--erp-bg:#eef1f5;--erp-surface:#fff;--erp-border:#dde2ea;--erp-ink:#1c2733;--erp-ink-muted:#5b6b7d;--erp-accent:#0b5ed7;--erp-danger:#c0312b;--erp-danger-bg:#fbe9e8;--erp-warn:#b9690e;--erp-warn-bg:#fdf1e2;--erp-ok:#1c7c4d;--erp-ok-bg:#e8f5ee;--font-ui:'Segoe UI',sans-serif;--font-mono:'Consolas',monospace;}
*{box-sizing:border-box;}
.page{background:var(--erp-bg);font-family:var(--font-ui);color:var(--erp-ink);padding:0;min-height:100vh;font-size:13px;}
100%{width:100%;}}
.erp-bar{background:#1e3a5f;height:38px;display:flex;align-items:center;justify-content:space-between;padding:0 1.25rem;margin:-20px -20px 0;}
.erp-bar-left{display:flex;align-items:center;gap:10px;}
.erp-logo{color:#fff;font-size:13px;font-weight:700;}
.erp-sep{width:1px;height:18px;background:#334155;}
.erp-module{color:#7eb8f7;font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:.06em;}
.body{padding:1.1rem;}
.page-hdr{display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:1rem;flex-wrap:wrap;gap:8px;}
.page-title{font-size:17px;font-weight:700;color:#0f172a;display:flex;align-items:center;gap:8px;}
.page-title:before{content:"";width:4px;height:20px;background:var(--erp-accent);border-radius:2px;display:inline-block;}
.layout{display:grid;grid-template-columns:1fr 280px;gap:14px;}
@media(max-width:900px){.layout{grid-template-columns:1fr;}}
.card{background:var(--erp-surface);border:1px solid var(--erp-border);border-radius:4px;margin-bottom:10px;}
.card-hdr{background:#f4f6f9;border-bottom:1px solid var(--erp-border);padding:.65rem 1rem;font-size:11px;font-weight:700;color:var(--erp-ink);text-transform:uppercase;letter-spacing:.06em;}
.card-body{padding:1rem;}
.stock-hero{text-align:center;padding:1.5rem;border-radius:4px;margin-bottom:1rem;}
.stock-big{font-size:52px;font-weight:900;line-height:1;font-family:var(--font-mono);}
.info-row{display:flex;justify-content:space-between;align-items:center;font-size:12px;padding:6px 0;border-bottom:1px solid #f4f6f9;color:var(--erp-ink-muted);}
.info-row:last-child{border:none;}
.info-val{font-weight:600;color:var(--erp-ink);}
.status-badge{display:inline-flex;align-items:center;gap:3px;font-size:10px;font-weight:700;padding:3px 8px;border-radius:3px;}
.sb-ok{background:var(--erp-ok-bg);color:var(--erp-ok);border:1px solid #b7dfca;}
.sb-warn{background:var(--erp-warn-bg);color:var(--erp-warn);border:1px solid #f9d5a3;}
.sb-low{background:var(--erp-danger-bg);color:var(--erp-danger);border:1px solid #f3c7c4;}
.tipo-tag{display:inline-flex;align-items:center;gap:4px;font-size:10px;font-weight:700;padding:2px 8px;border-radius:3px;}
.tag-logo{background:#f5f3ff;color:#7c3aed;border:1px solid #ddd6fe;}
.tag-sin {background:#f0f9ff;color:#0369a1;border:1px solid #bae6fd;}
.flabel{font-size:10px;font-weight:700;color:var(--erp-ink-muted);text-transform:uppercase;letter-spacing:.06em;display:block;margin-bottom:3px;}
.finput,.fselect{padding:7px 9px;border:1px solid var(--erp-border);border-radius:3px;font-size:12px;color:var(--erp-ink);background:#fbfcfe;outline:none;width:100%;font-family:var(--font-ui);}
.finput:focus,.fselect:focus{border-color:var(--erp-accent);box-shadow:0 0 0 2px rgba(11,94,215,.1);}
.field{display:flex;flex-direction:column;gap:3px;margin-bottom:8px;}
.tipo-btns{display:grid;grid-template-columns:1fr 1fr;gap:6px;margin-bottom:10px;}
.tipo-btn{padding:8px;border:2px solid var(--erp-border);border-radius:3px;font-size:12px;font-weight:700;cursor:pointer;text-align:center;background:#fff;color:var(--erp-ink-muted);transition:.15s;}
.tipo-btn.active-e{border-color:var(--erp-ok);background:var(--erp-ok-bg);color:var(--erp-ok);}
.tipo-btn.active-s{border-color:var(--erp-danger);background:var(--erp-danger-bg);color:var(--erp-danger);}
.btn-submit{width:100%;padding:9px;border:none;border-radius:3px;font-size:13px;font-weight:700;cursor:pointer;}
.btn-submit.entrada{background:var(--erp-ok);color:#fff;}
.btn-submit.salida{background:var(--erp-danger);color:#fff;}
.kardex-table{width:100%;border-collapse:collapse;font-size:12px;}
.kardex-table th{background:#f8fafc;color:#64748b;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.05em;padding:7px 10px;border-bottom:2px solid var(--erp-border);text-align:left;white-space:nowrap;}
.kardex-table td{padding:7px 10px;border-bottom:1px solid #f8fafc;vertical-align:middle;}
.kardex-table tbody tr:hover td{background:#f8fafc;}
.tipo-e{background:var(--erp-ok-bg);color:var(--erp-ok);font-size:10px;padding:2px 7px;border-radius:3px;font-weight:700;}
.tipo-s{background:var(--erp-danger-bg);color:var(--erp-danger);font-size:10px;padding:2px 7px;border-radius:3px;font-weight:700;}
.alert-ok{background:var(--erp-ok-bg);color:var(--erp-ok);border:1px solid #b7dfca;border-radius:4px;padding:8px 14px;font-size:12px;margin-bottom:.75rem;display:flex;align-items:center;gap:7px;}
.alert-err{background:var(--erp-danger-bg);color:var(--erp-danger);border:1px solid #f3c7c4;border-radius:4px;padding:8px 14px;font-size:12px;margin-bottom:.75rem;}
.btn-back{background:#fff;color:#5b6b7d;border:1px solid #dde2ea;padding:7px 14px;border-radius:3px;font-size:12px;font-weight:600;text-decoration:none;display:inline-flex;align-items:center;gap:5px;}
.btn-edit-top{background:#fdf1e2;color:#b9690e;border:1px solid #b9690e;padding:7px 14px;border-radius:3px;font-size:12px;font-weight:600;text-decoration:none;display:inline-flex;align-items:center;gap:5px;}

/* Ajustes visuales DISTAN: continuidad con las vistas modernas de suministros */
.page{background:#f2f5fb!important;padding:24px 24px 36px!important;min-height:calc(100vh - 42px)!important;font-family:'Segoe UI',Arial,sans-serif!important;}
.body{max-width:1540px;margin:0 auto;padding:0!important;}
.page-hdr{margin-bottom:20px!important;align-items:center!important;}
.page-title{font-size:22px!important;font-weight:800!important;color:#17243a!important;letter-spacing:-.02em;}
.sec-card,.side-card,.card{border:1px solid #dce5f0!important;border-radius:14px!important;overflow:hidden;background:#fff!important;box-shadow:0 3px 12px rgba(22,42,70,.045)!important;margin-bottom:16px!important;}
.sec-hdr,.side-hdr,.card-hdr{background:#fbfcfe!important;border-bottom:1px solid #e7edf5!important;padding:14px 18px!important;border-radius:0!important;}
.sec-hdr-title,.side-hdr,.card-hdr{color:#1d2b43!important;font-size:11px!important;font-weight:850!important;letter-spacing:.055em!important;}
.sec-body,.side-body,.card-body{padding:18px!important;}
.finput,.fselect{height:42px!important;padding:9px 12px!important;border:1px solid #d5dfeb!important;border-radius:9px!important;background:#fff!important;font-size:13px!important;transition:.15s!important;}
.finput:focus,.fselect:focus{border-color:#6ba5f5!important;box-shadow:0 0 0 3px #dbeafe!important;}
.flabel{font-size:11px!important;color:#52647c!important;font-weight:800!important;}
.tipo-option{border-radius:11px!important;border:1px solid #dce5f0!important;padding:14px!important;transition:.15s!important;}
.btn-save,.btn-cancel,.btn-kardex,.btn-back,.btn-edit-top{min-height:40px!important;padding:9px 15px!important;border-radius:9px!important;font-weight:750!important;font-size:12px!important;}
.btn-save{background:#2563eb!important;border:1px solid #2563eb!important;}
.btn-cancel,.btn-back{background:#fff!important;border:1px solid #dce5f0!important;color:#52647c!important;}
.btn-kardex{background:#e8f7ef!important;border:1px solid #b9e4cb!important;color:#176b40!important;}
.btn-edit-top{background:#fff8eb!important;border:1px solid #f2bd70!important;color:#a85d00!important;}
.stock-hero{border-radius:12px!important;padding:22px!important;}
.card-body .stock-big{font-size:48px!important;}
.info-row{padding:10px 4px!important;border-bottom:1px solid #edf1f6!important;}
.kardex-table th{background:#f1f5fb!important;padding:11px 12px!important;border-bottom:1px solid #dce5f0!important;}
.kardex-table td{padding:11px 12px!important;border-bottom:1px solid #edf1f6!important;}
.grid-main,.layout{gap:18px!important;}
.btn-row{display:flex;gap:9px;flex-wrap:wrap;margin-top:18px!important;}
@media(max-width:700px){.page{padding:18px 12px 28px!important}.sec-body,.side-body,.card-body{padding:14px!important}.page-title{font-size:20px!important}.grid-main,.layout{grid-template-columns:1fr!important}}
/* Modal de ajuste */
.cx-modal[hidden]{display:none!important}.cx-modal{position:fixed;inset:0;z-index:9998;display:flex;align-items:center;justify-content:center;padding:18px;background:rgba(12,27,48,.58);backdrop-filter:blur(3px)}
.cx-dialog{width:min(100%,560px);max-height:92vh;overflow:auto;border:1px solid #dce5f0;border-radius:16px;background:#fff;box-shadow:0 24px 70px rgba(8,24,48,.28)}
.cx-modal-head{display:flex;justify-content:space-between;align-items:center;padding:17px 20px;border-bottom:1px solid #e8edf4;background:#fff}
.cx-modal-head h3{margin:0;font-size:16px;color:#192943;font-weight:850}.cx-modal-head p{margin:4px 0 0;color:#78879a;font-size:11px}
.cx-close{width:35px;height:35px;border:1px solid #dce4ee;border-radius:9px;background:#fff;font-size:21px;color:#53647c;cursor:pointer}
.cx-modal-body{padding:20px}.cx-modal-foot{display:flex;justify-content:flex-end;gap:9px;padding:14px 20px;border-top:1px solid #e8edf4;background:#fbfcfe}
.cx-open{width:100%;min-height:42px;border:1px solid #2563eb;border-radius:9px;background:#2563eb;color:#fff;font-size:12px;font-weight:800;cursor:pointer}
.cx-cancel{min-height:42px;padding:9px 15px;border:1px solid #dce4ee;border-radius:9px;background:#fff;color:#52647c;font-size:12px;font-weight:750;cursor:pointer}
body.cx-modal-open{overflow:hidden}
@media(max-width:600px){.cx-modal{padding:9px;align-items:flex-end}.cx-dialog{max-height:94vh;border-radius:16px 16px 9px 9px}.cx-modal-body{padding:15px}.cx-modal-foot{padding:12px 15px}}

</style>

<div class="page">
<div class="body">

@if(session('success'))<div class="alert-ok">✅ {{ session('success') }}</div>@endif
@if($errors->any())<div class="alert-err"><strong>⚠️</strong> @foreach($errors->all() as $e){{ $e }} @endforeach</div>@endif

@php
    $est   = $caja->estado;
    $stkC  = match($est){ 'DISPONIBLE'=>'var(--erp-ok)','STOCK_BAJO'=>'var(--erp-warn)',default=>'var(--erp-danger)' };
    $stBg  = match($est){ 'DISPONIBLE'=>'var(--erp-ok-bg)','STOCK_BAJO'=>'var(--erp-warn-bg)',default=>'var(--erp-danger-bg)' };
    $sbCls = match($est){ 'DISPONIBLE'=>'sb-ok','STOCK_BAJO'=>'sb-warn',default=>'sb-low' };
    $sbLbl = match($est){ 'DISPONIBLE'=>'✅ Disponible','STOCK_BAJO'=>'⚠ Stock bajo',default=>'🔴 Agotado' };
    $esLogo = $caja->tipo === 'CON_LOGO';
    $totalEntradas = $caja->movements->where('tipo','ENTRADA')->sum('cantidad');
    $totalSalidas  = $caja->movements->where('tipo','SALIDA')->sum('cantidad');
@endphp

<div class="page-hdr">
    <div>
        <div class="page-title">{{ $caja->nombre }}</div>
        <div style="font-size:11px;color:#64748b;margin-top:2px;">Kardex · historial completo de movimientos</div>
    </div>
    <div style="display:flex;gap:7px;flex-wrap:wrap;">
        <a href="{{ route('cajas.edit', $caja) }}" class="btn-edit-top">✏️ Editar</a>
        <a href="{{ route('supply-receipts.index') }}" class="btn-back">← Volver</a>
    </div>
</div>

<div class="layout">
<div>
    <div class="card">
        <div class="card-hdr">Información de la caja</div>
        <div class="card-body">
            <div class="stock-hero" style="background:{{ $stBg }};">
                <div style="font-size:36px;margin-bottom:4px;">{{ $esLogo ? '🏷️📦' : '📦' }}</div>
                <div class="stock-big" style="color:{{ $stkC }};">{{ number_format($caja->stock_actual,0) }}</div>
                <div style="font-size:12px;color:var(--erp-ink-muted);margin-top:4px;">cajas en stock</div>
                <div style="margin-top:8px;"><span class="status-badge {{ $sbCls }}">{{ $sbLbl }}</span></div>
            </div>
            <div class="info-row">
                <span>Tipo</span>
                <span><span class="tipo-tag {{ $esLogo ? 'tag-logo' : 'tag-sin' }}">{{ $esLogo ? '🏷️ Con logo' : '📫 Sin logo' }}</span></span>
            </div>
            <div class="info-row"><span>Stock mínimo</span><span class="info-val" style="color:var(--erp-warn);">{{ number_format($caja->stock_minimo,0) }}</span></div>
            <div class="info-row"><span>Total entradas</span><span class="info-val" style="color:var(--erp-ok);">+{{ number_format($totalEntradas,0) }}</span></div>
            <div class="info-row"><span>Total salidas</span><span class="info-val" style="color:var(--erp-danger);">−{{ number_format($totalSalidas,0) }}</span></div>
            <div class="info-row"><span>Última actualización</span><span class="info-val" style="font-size:11px;">{{ $caja->updated_at->format('d M Y H:i') }}</span></div>
        </div>
    </div>

    <div class="card">
        <div class="card-hdr">Historial de movimientos</div>
        <div style="overflow-x:auto;">
            <table class="kardex-table">
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Tipo</th>
                        <th style="text-align:right;">Cantidad</th>
                        <th style="text-align:right;">Saldo</th>
                        <th>Motivo</th>
                        <th>Referencia</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($movements as $mov)
                <tr>
                    <td style="color:#94a3b8;white-space:nowrap;font-size:11px;">
                        {{ \Carbon\Carbon::parse($mov->created_at)->format('d M Y H:i') }}
                    </td>
                    <td><span class="{{ $mov->tipo === 'ENTRADA' ? 'tipo-e' : 'tipo-s' }}">
                        {{ $mov->tipo === 'ENTRADA' ? '⬆ ENTRADA' : '⬇ SALIDA' }}
                    </span></td>
                    <td style="text-align:right;font-weight:700;font-family:var(--font-mono);
                        color:{{ $mov->tipo === 'ENTRADA' ? 'var(--erp-ok)' : 'var(--erp-danger)' }};">
                        {{ $mov->tipo === 'ENTRADA' ? '+' : '−' }}{{ number_format($mov->cantidad,0) }}
                    </td>
                    <td style="text-align:right;font-family:var(--font-mono);color:var(--erp-ink-muted);">
                        {{ number_format($mov->saldo_post,0) }}
                    </td>
                    <td style="color:#475569;">{{ $mov->motivo ?? '—' }}</td>
                    <td style="color:#94a3b8;font-size:11px;">{{ $mov->referencia ?? '—' }}</td>
                </tr>
                @empty
                <tr><td colspan="6" style="text-align:center;color:#94a3b8;padding:2rem;">Sin movimientos aún</td></tr>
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

{{-- Acciones de inventario: el formulario se abre solo bajo solicitud --}}
<div>
    <div class="card">
        <div class="card-hdr">Ajuste de inventario</div>
        <div class="card-body">
            <p style="margin:0 0 14px;color:#667891;font-size:12px;line-height:1.55;">Registra una entrada o salida manual únicamente cuando necesites corregir o actualizar el stock.</p>
            <button type="button" class="cx-open" id="cxOpenModal">＋ Registrar ajuste</button>
        </div>
    </div>
    <div class="card">
        <div class="card-hdr">Stock actual</div>
        <div class="card-body">
            <div style="background:linear-gradient(145deg,#f0f6ff,#e7f0ff);border:1px solid #dce8fa;border-radius:12px;padding:18px;text-align:center;">
                <div style="font-size:10px;color:#52647d;font-weight:850;letter-spacing:.06em;text-transform:uppercase;">Unidades disponibles</div>
                <div style="font-size:36px;font-weight:900;color:{{ $stkC }};margin:5px 0;font-family:var(--font-mono);">{{ number_format($caja->stock_actual,0) }}</div>
                <div style="font-size:11px;color:#667891;">Stock mínimo: {{ number_format($caja->stock_minimo,0) }} cajas</div>
            </div>
        </div>
    </div>
</div>
</div>

</div>
</div>
</div>

<script>
function setTipo(tipo){
    document.getElementById('inputTipo').value=tipo;
    var e=document.getElementById('btnEntrada');
    var s=document.getElementById('btnSalida');
    var b=document.getElementById('btnSubmit');
    if(tipo==='ENTRADA'){
        e.className='tipo-btn active-e'; s.className='tipo-btn';
        b.className='btn-submit entrada'; b.textContent='⬆ Registrar entrada';
    }else{
        e.className='tipo-btn'; s.className='tipo-btn active-s';
        b.className='btn-submit salida'; b.textContent='⬇ Registrar salida';
    }
}
</script>

<div class="cx-modal" id="cxMovementModal" role="dialog" aria-modal="true" aria-labelledby="cxModalTitle" hidden>
    <div class="cx-dialog">
        <form method="POST" action="{{ route('cajas.movimiento', $caja) }}">
            @csrf
            <div class="cx-modal-head">
                <div><h3 id="cxModalTitle">Registrar ajuste de inventario</h3><p>{{ $caja->nombre }}</p></div>
                <button type="button" class="cx-close" id="cxCloseModal" aria-label="Cerrar">×</button>
            </div>
            <div class="cx-modal-body">
                <div class="tipo-btns">
                    <button type="button" class="tipo-btn active-e" id="btnEntrada" onclick="setTipo('ENTRADA')">⬆ ENTRADA</button>
                    <button type="button" class="tipo-btn" id="btnSalida" onclick="setTipo('SALIDA')">⬇ SALIDA</button>
                </div>
                <input type="hidden" name="tipo" id="inputTipo" value="{{ old('tipo','ENTRADA') }}">
                <div class="field"><label class="flabel" for="cxCantidad">Cantidad *</label><input id="cxCantidad" type="number" name="cantidad" class="finput" value="{{ old('cantidad') }}" placeholder="0" min="1" step="1" required style="font-size:20px;font-weight:800;text-align:center;font-family:var(--font-mono);"></div>
                <div class="field"><label class="flabel" for="cxMotivo">Motivo *</label><select id="cxMotivo" name="motivo" class="fselect" required><option value="">Seleccionar motivo</option>@foreach(['Producción','Despacho cliente','Exportación','Merma','Ajuste inventario','Stock inicial','Otro'] as $m)<option value="{{ $m }}" @selected(old('motivo')===$m)>{{ $m }}</option>@endforeach</select></div>
                <div class="field"><label class="flabel" for="cxReferencia">Referencia</label><input id="cxReferencia" type="text" name="referencia" class="finput" value="{{ old('referencia') }}" placeholder="Ej: ORD-2025-045, Lote #12"><span style="font-size:10px;color:#94a3b8;">Opcional — número de orden, lote o documento</span></div>
            </div>
            <div class="cx-modal-foot"><button type="button" class="cx-cancel" id="cxCancelModal">Cancelar</button><button type="submit" class="btn-submit entrada" id="btnSubmit" style="width:auto;min-width:180px;">⬆ Registrar entrada</button></div>
        </form>
    </div>
</div>
<script>
(function(){
 const modal=document.getElementById('cxMovementModal');
 const open=document.getElementById('cxOpenModal');
 const close=document.getElementById('cxCloseModal');
 const cancel=document.getElementById('cxCancelModal');
 function show(){modal.hidden=false;document.body.classList.add('cx-modal-open');setTimeout(()=>document.getElementById('cxCantidad').focus(),40)}
 function hide(){modal.hidden=true;document.body.classList.remove('cx-modal-open')}
 open.addEventListener('click',show);close.addEventListener('click',hide);cancel.addEventListener('click',hide);
 modal.addEventListener('click',e=>{if(e.target===modal)hide()});
 document.addEventListener('keydown',e=>{if(e.key==='Escape'&&!modal.hidden)hide()});
 window.setTipo('ENTRADA');
 if(@json($errors->any())) show();
})();
</script>

@endsection