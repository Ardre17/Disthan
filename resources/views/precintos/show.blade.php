@extends('layouts.app')
@section('content')
<style>
.prec-kardex{--line:#dce5f0;--ink:#17243a;--muted:#687991;--blue:#2563eb;--green:#16834d;--red:#c93636;--amber:#b96b0e;min-height:calc(100vh - 60px);margin:-20px -20px 0;padding:25px 24px 36px;background:#f3f6fb;color:var(--ink);font:13px 'Segoe UI',Arial,sans-serif}
.prec-wrap{max-width:1500px;margin:0 auto}
.prec-head{display:flex;justify-content:space-between;align-items:flex-start;gap:16px;flex-wrap:wrap;margin-bottom:20px}
.prec-title{display:flex;align-items:center;gap:10px;margin:0;font-size:22px;font-weight:800;letter-spacing:-.025em}
.prec-title:before{content:"";width:5px;height:29px;border-radius:5px;background:var(--blue)}
.prec-sub{margin:5px 0 0 15px;color:var(--muted);font-size:12px}
.prec-actions{display:flex;gap:9px;flex-wrap:wrap}
.prec-btn{display:inline-flex;align-items:center;justify-content:center;gap:7px;min-height:40px;padding:9px 15px;border:1px solid var(--line);border-radius:9px;background:#fff;color:#465873;text-decoration:none;font-size:12px;font-weight:750;cursor:pointer}
.prec-btn:hover{background:#f8fafc}
.prec-btn-edit{border-color:#f1d39a;background:#fff8e9;color:#a16207}
.prec-btn-blue{border-color:var(--blue);background:var(--blue);color:#fff}
.prec-btn-blue:hover{background:#1d4ed8;color:#fff}
.prec-layout{display:grid;grid-template-columns:minmax(0,1fr) 280px;gap:17px;align-items:start}
.prec-card{overflow:hidden;margin-bottom:15px;border:1px solid var(--line);border-radius:14px;background:#fff;box-shadow:0 3px 12px rgba(22,42,70,.045)}
.prec-card-head{display:flex;justify-content:space-between;align-items:center;gap:10px;padding:15px 18px;border-bottom:1px solid #e8edf4;background:#fbfcfe}
.prec-card-title{margin:0;font-size:12px;font-weight:850;letter-spacing:.045em;text-transform:uppercase;color:#26364e}
.prec-card-body{padding:17px 18px}
.prec-stock-hero{text-align:center;padding:20px 14px;border-radius:11px;margin-bottom:13px}
.prec-stock-number{font:900 42px/1 'Consolas',monospace;letter-spacing:-.04em}
.prec-status{display:inline-flex;align-items:center;gap:5px;margin-top:9px;padding:4px 9px;border:1px solid;border-radius:7px;font-size:10px;font-weight:800}
.prec-info-row{display:flex;justify-content:space-between;align-items:center;gap:12px;padding:9px 0;border-bottom:1px solid #edf1f6;color:var(--muted);font-size:12px}
.prec-info-row:last-child{border-bottom:0}
.prec-info-val{color:var(--ink);font-weight:750;text-align:right}
.prec-color-tag{display:inline-flex;align-items:center;gap:7px;padding:4px 9px;border-radius:7px;background:#f1f5f9;color:#26364e;font-weight:750}
.prec-color-dot{width:12px;height:12px;border:1px solid #cbd5e1;border-radius:50%;display:inline-block}
.prec-table-wrap{overflow-x:auto}
.prec-table{width:100%;border-collapse:collapse;min-width:760px;font-size:12px}
.prec-table th{padding:11px 12px;background:#f8fafc;border-bottom:1px solid var(--line);color:#64748b;font-size:10px;font-weight:850;letter-spacing:.05em;text-transform:uppercase;text-align:left;white-space:nowrap}
.prec-table td{padding:11px 12px;border-bottom:1px solid #edf1f6;vertical-align:middle}
.prec-table tbody tr:hover{background:#f8fbff}
.prec-move{display:inline-flex;padding:4px 8px;border-radius:7px;font-size:10px;font-weight:850;white-space:nowrap}
.prec-in{background:#e8f7ef;color:#16834d}
.prec-out{background:#fff0f0;color:#c93636}
.prec-empty{text-align:center!important;padding:34px 12px!important;color:#94a3b8}
.prec-alert{padding:11px 14px;margin-bottom:14px;border:1px solid #b9e4cb;border-radius:10px;background:#effaf3;color:#187347}
.prec-alert-error{border-color:#f2c5c5;background:#fff5f5;color:#a52b2b}
.prec-side-copy{margin:0 0 12px;color:var(--muted);font-size:11px;line-height:1.55}
.prec-stock-mini{text-align:center;padding:17px 12px;border-radius:11px;background:#eef4ff;border:1px solid #dce8fb}
.prec-stock-mini-label{font-size:10px;font-weight:850;letter-spacing:.05em;color:#64748b;text-transform:uppercase}
.prec-stock-mini-number{margin:7px 0 3px;font:900 30px/1 'Consolas',monospace}
.prec-warning{border-color:#f4df9a}
.prec-warning .prec-card-head{background:#fff8d8;border-color:#f4df9a}
.prec-warning .prec-card-title{color:#a16207}
.prec-warning-copy{font-size:11px;line-height:1.55;color:#8a641e}
.prec-warning-copy strong{display:block;margin-bottom:5px}
.prec-modal-backdrop{position:fixed;inset:0;z-index:9999;display:none;align-items:center;justify-content:center;padding:18px;background:rgba(15,29,48,.58)}
.prec-modal-backdrop.open{display:flex}
.prec-modal{width:min(100%,690px);max-height:92vh;overflow:auto;border:1px solid #dce5f0;border-radius:16px;background:#fff;box-shadow:0 25px 80px rgba(15,23,42,.25)}
.prec-modal-head{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:17px 20px;border-bottom:1px solid #e8edf4}
.prec-modal-title{margin:0;font-size:17px;font-weight:850;color:#17243a}
.prec-modal-close{width:35px;height:35px;border:1px solid var(--line);border-radius:9px;background:#fff;color:#475569;font-size:20px;cursor:pointer}
.prec-modal-body{padding:18px 20px}
.prec-type-grid{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:17px}
.prec-type-btn{min-height:43px;border:1.5px solid var(--line);border-radius:9px;background:#fff;color:#64748b;font-size:12px;font-weight:850;cursor:pointer}
.prec-type-btn.active-in{border-color:#16834d;background:#e8f7ef;color:#16834d}
.prec-type-btn.active-out{border-color:#c93636;background:#fff0f0;color:#c93636}
.prec-fields{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
.prec-field{display:flex;flex-direction:column;gap:7px;min-width:0}
.prec-label{font-size:11px;font-weight:800;color:#52647c}
.prec-input,.prec-select{width:100%;min-height:43px;padding:10px 12px;border:1px solid #d5dfeb;border-radius:9px;background:#fff;color:#1d2b43;font:13px 'Segoe UI',Arial,sans-serif;outline:0}
.prec-input:focus,.prec-select:focus{border-color:#6ba5f5;box-shadow:0 0 0 3px #dbeafe}
.prec-hint{font-size:10px;color:#8794a6}
.prec-modal-foot{display:flex;justify-content:flex-end;gap:9px;flex-wrap:wrap;padding:14px 20px;border-top:1px solid #e8edf4;background:#fbfcfe}
.prec-modal-alert{margin-bottom:13px;padding:10px 12px;border:1px solid #f2c5c5;border-radius:9px;background:#fff5f5;color:#a52b2b;font-size:12px}
@media(max-width:900px){.prec-layout{grid-template-columns:1fr}.prec-side{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}.prec-side .prec-card{margin-bottom:0}}
@media(max-width:600px){.prec-kardex{margin:-20px -12px 0;padding:22px 12px 28px}.prec-title{font-size:20px}.prec-side{grid-template-columns:1fr}.prec-card-body{padding:14px}.prec-modal-backdrop{padding:8px}.prec-modal-body{padding:15px}.prec-fields{grid-template-columns:1fr}.prec-modal-foot .prec-btn{flex:1}}
</style>

@php
    $est = $precinto->estado;
    $stkC = match($est){ 'DISPONIBLE'=>'#16834d','STOCK_BAJO'=>'#b96b0e',default=>'#c93636' };
    $stBg = match($est){ 'DISPONIBLE'=>'#e8f7ef','STOCK_BAJO'=>'#fff4e3',default=>'#fff0f0' };
    $sbBg = match($est){ 'DISPONIBLE'=>'#e8f7ef','STOCK_BAJO'=>'#fff4e3',default=>'#fff0f0' };
    $sbBorder = match($est){ 'DISPONIBLE'=>'#b9e4cb','STOCK_BAJO'=>'#f4d49d',default=>'#f2c5c5' };
    $sbLbl = match($est){ 'DISPONIBLE'=>'✓ Disponible','STOCK_BAJO'=>'⚠ Stock bajo',default=>'● Agotado' };
    $colorDot = match($precinto->color){ 'VERDE'=>'#22c55e','BLANCO'=>'#e2e8f0','NEGRO'=>'#1e293b',default=>'#94a3b8' };
    $colorLbl = match($precinto->color){ 'VERDE'=>'🟢 Verde','BLANCO'=>'⚪ Blanco','NEGRO'=>'⚫ Negro',default=>$precinto->color };
    $totalEntradas = $precinto->movements->where('tipo','ENTRADA')->sum('cantidad');
    $totalSalidas = $precinto->movements->where('tipo','SALIDA')->sum('cantidad');
@endphp

<div class="prec-kardex">
<div class="prec-wrap">
    @if(session('success'))
        <div class="prec-alert">✓ {{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="prec-alert prec-alert-error">
            <strong>Revisa los datos del movimiento:</strong>
            <ul style="margin:6px 0 0;padding-left:18px;">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <header class="prec-head">
        <div>
            <h1 class="prec-title">{{ $precinto->nombre }}</h1>
            <p class="prec-sub">Kardex individual · historial completo de movimientos</p>
        </div>
        <div class="prec-actions">
            <a href="{{ route('precintos.edit',$precinto) }}" class="prec-btn prec-btn-edit">✎ Editar precinto</a>
            <a href="{{ route('supply-receipts.index') }}" class="prec-btn">← Volver a suministros</a>
        </div>
    </header>

    <div class="prec-layout">
        <main>
            <section class="prec-card">
                <div class="prec-card-head"><h2 class="prec-card-title">Información del precinto</h2></div>
                <div class="prec-card-body">
                    <div class="prec-stock-hero" style="background:{{ $stBg }};">
                        <div class="prec-stock-number" style="color:{{ $stkC }};">{{ number_format($precinto->stock_actual,0) }}</div>
                        <div style="font-size:12px;color:#687991;margin-top:6px;">precintos en stock</div>
                        <span class="prec-status" style="background:{{ $sbBg }};border-color:{{ $sbBorder }};color:{{ $stkC }};">{{ $sbLbl }}</span>
                    </div>
                    <div class="prec-info-row">
                        <span>Color</span>
                        <span class="prec-info-val"><span class="prec-color-tag"><span class="prec-color-dot" style="background:{{ $colorDot }};"></span>{{ $colorLbl }}</span></span>
                    </div>
                    <div class="prec-info-row"><span>Stock mínimo</span><span class="prec-info-val" style="color:#b96b0e;">{{ number_format($precinto->stock_minimo,0) }} unidades</span></div>
                    <div class="prec-info-row"><span>Total entradas</span><span class="prec-info-val" style="color:#16834d;">+{{ number_format($totalEntradas,0) }}</span></div>
                    <div class="prec-info-row"><span>Total salidas</span><span class="prec-info-val" style="color:#c93636;">−{{ number_format($totalSalidas,0) }}</span></div>
                    <div class="prec-info-row"><span>Última actualización</span><span class="prec-info-val">{{ $precinto->updated_at->format('d M Y H:i') }}</span></div>
                </div>
            </section>

            <section class="prec-card">
                <div class="prec-card-head">
                    <h2 class="prec-card-title">Historial de movimientos</h2>
                    <span style="font-size:11px;color:#8794a6;">{{ $movements->total() }} registros</span>
                </div>
                <div class="prec-table-wrap">
                    <table class="prec-table">
                        <thead><tr><th>Fecha</th><th>Tipo</th><th style="text-align:right;">Cantidad</th><th style="text-align:right;">Saldo post</th><th>Motivo</th><th>Referencia</th></tr></thead>
                        <tbody>
                        @forelse($movements as $mov)
                            <tr>
                                <td style="color:#8794a6;white-space:nowrap;">{{ \Carbon\Carbon::parse($mov->created_at)->format('d M Y H:i') }}</td>
                                <td><span class="prec-move {{ $mov->tipo==='ENTRADA'?'prec-in':'prec-out' }}">{{ $mov->tipo==='ENTRADA'?'↑ ENTRADA':'↓ SALIDA' }}</span></td>
                                <td style="text-align:right;font-weight:850;font-family:Consolas,monospace;color:{{ $mov->tipo==='ENTRADA'?'#16834d':'#c93636' }};">{{ $mov->tipo==='ENTRADA'?'+':'−' }}{{ number_format($mov->cantidad,0) }}</td>
                                <td style="text-align:right;font-family:Consolas,monospace;color:#52647c;">{{ number_format($mov->saldo_post,0) }}</td>
                                <td>{{ $mov->motivo??'—' }}</td>
                                <td style="color:#8794a6;">{{ $mov->referencia??'—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="prec-empty">Aún no hay movimientos registrados para este precinto.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
                @if($movements->hasPages())
                    <div style="padding:13px 17px;border-top:1px solid #edf1f6;">{{ $movements->links() }}</div>
                @endif
            </section>
        </main>

        <aside class="prec-side">
            <section class="prec-card">
                <div class="prec-card-head"><h2 class="prec-card-title">Ajuste de inventario</h2></div>
                <div class="prec-card-body">
                    <p class="prec-side-copy">Registra una entrada o salida manual únicamente cuando necesites corregir o actualizar el stock.</p>
                    <button type="button" class="prec-btn prec-btn-blue" style="width:100%;" onclick="openPrecModal()">＋ Registrar ajuste</button>
                </div>
            </section>
            <section class="prec-card">
                <div class="prec-card-head"><h2 class="prec-card-title">Stock actual</h2></div>
                <div class="prec-card-body">
                    <div class="prec-stock-mini">
                        <div class="prec-stock-mini-label">Unidades disponibles</div>
                        <div class="prec-stock-mini-number" style="color:{{ $stkC }};">{{ number_format($precinto->stock_actual,0) }}</div>
                        <div style="font-size:10px;color:#8794a6;">Stock mínimo: {{ number_format($precinto->stock_minimo,0) }}</div>
                    </div>
                    @if($est==='STOCK_BAJO'||$est==='AGOTADO')
                        <div style="margin-top:11px;padding:10px;border-radius:9px;background:{{ $est==='AGOTADO'?'#fff0f0':'#fff4e3' }};color:{{ $est==='AGOTADO'?'#c93636':'#a16207' }};font-size:11px;font-weight:750;">
                            {{ $est==='AGOTADO'?'● Sin stock: requiere reposición':'⚠ Stock bajo: considerar reposición' }}
                        </div>
                    @endif
                </div>
            </section>
        </aside>
    </div>
</div>
</div>

<div class="prec-modal-backdrop" id="precModal" role="dialog" aria-modal="true" aria-labelledby="precModalTitle">
    <div class="prec-modal">
        <div class="prec-modal-head">
            <h2 class="prec-modal-title" id="precModalTitle">Registrar ajuste de inventario</h2>
            <button type="button" class="prec-modal-close" aria-label="Cerrar" onclick="closePrecModal()">×</button>
        </div>
        <form method="POST" action="{{ route('precintos.movimiento',$precinto) }}" id="formMov">
            @csrf
            <div class="prec-modal-body">
                @if($errors->any())
                    <div class="prec-modal-alert">Corrige los datos indicados y vuelve a guardar el movimiento.</div>
                @endif
                <div class="prec-type-grid">
                    <button type="button" class="prec-type-btn active-in" id="btnEntrada" onclick="setPrecTipo('ENTRADA')">↑ Entrada</button>
                    <button type="button" class="prec-type-btn" id="btnSalida" onclick="setPrecTipo('SALIDA')">↓ Salida</button>
                </div>
                <input type="hidden" name="tipo" id="inputTipo" value="{{ old('tipo','ENTRADA') }}">
                <div class="prec-fields">
                    <div class="prec-field">
                        <label class="prec-label" for="precCantidad">Cantidad <span style="color:#c93636;">*</span></label>
                        <input id="precCantidad" type="number" name="cantidad" class="prec-input" value="{{ old('cantidad') }}" placeholder="0" min="0.01" step="0.01" required>
                    </div>
                    <div class="prec-field">
                        <label class="prec-label" for="precMotivo">Motivo <span style="color:#c93636;">*</span></label>
                        <select id="precMotivo" name="motivo" class="prec-select" required>
                            <option value="">Seleccionar motivo</option>
                            @foreach(['Producción','Despacho cliente','Exportación','Merma','Ajuste inventario','Stock inicial','Otro'] as $m)
                                <option value="{{ $m }}" @selected(old('motivo')===$m)>{{ $m }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="prec-field" style="grid-column:1/-1;">
                        <label class="prec-label" for="precReferencia">Referencia</label>
                        <input id="precReferencia" type="text" name="referencia" class="prec-input" value="{{ old('referencia') }}" placeholder="Ej: ORD-2025-045, Lote #12">
                        <span class="prec-hint">Opcional — número de orden, lote o documento.</span>
                    </div>
                </div>
            </div>
            <div class="prec-modal-foot">
                <button type="button" class="prec-btn" onclick="closePrecModal()">Cancelar</button>
                <button type="submit" class="prec-btn prec-btn-blue" id="btnPrecSubmit">↑ Registrar entrada</button>
            </div>
        </form>
    </div>
</div>

<script>
function openPrecModal(){
    document.getElementById('precModal').classList.add('open');
    document.body.style.overflow='hidden';
    setPrecTipo(document.getElementById('inputTipo').value || 'ENTRADA');
    setTimeout(function(){document.getElementById('precCantidad').focus();},50);
}
function closePrecModal(){
    document.getElementById('precModal').classList.remove('open');
    document.body.style.overflow='';
}
function setPrecTipo(tipo){
    document.getElementById('inputTipo').value=tipo;
    var e=document.getElementById('btnEntrada'),s=document.getElementById('btnSalida'),sub=document.getElementById('btnPrecSubmit');
    if(tipo==='ENTRADA'){
        e.className='prec-type-btn active-in';s.className='prec-type-btn';sub.textContent='↑ Registrar entrada';
    }else{
        e.className='prec-type-btn';s.className='prec-type-btn active-out';sub.textContent='↓ Registrar salida';
    }
}
document.getElementById('precModal').addEventListener('click',function(e){if(e.target===this)closePrecModal();});
document.addEventListener('keydown',function(e){if(e.key==='Escape')closePrecModal();});
@if($errors->any())
    openPrecModal();
    setPrecTipo(@json(old('tipo','ENTRADA')));
@endif
</script>
@endsection
