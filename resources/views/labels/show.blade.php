@extends('layouts.app')
@section('content')

<style>
:root{
    --kx-bg:#f3f6fb;--kx-card:#fff;--kx-line:#dce5f0;--kx-ink:#17243a;
    --kx-muted:#64748b;--kx-blue:#2563eb;--kx-blue-soft:#eff6ff;
    --kx-green:#16834d;--kx-green-soft:#e8f7ef;--kx-red:#c93636;--kx-red-soft:#fff0f0;
    --kx-amber:#b96b0b;--kx-amber-soft:#fff4e3;
}
.kx-page{min-height:calc(100vh - 60px);margin:-20px -20px 0;padding:0 24px 34px;background:var(--kx-bg);color:var(--kx-ink);font-family:'Segoe UI',Arial,sans-serif;font-size:13px}
.kx-topbar{height:42px;margin:0 -24px 24px;padding:0 26px;background:#17365d;display:flex;align-items:center;justify-content:space-between;gap:16px;color:#fff}
.kx-brand{display:flex;align-items:center;gap:16px;min-width:0}
.kx-brand-name{font-size:13px;font-weight:850;letter-spacing:.03em;white-space:nowrap}
.kx-brand-sep{height:19px;width:1px;background:#456184}
.kx-module{overflow:hidden;text-overflow:ellipsis;white-space:nowrap;color:#a9ceff;font-size:11px;font-weight:750;letter-spacing:.06em;text-transform:uppercase}
.kx-crumb{color:#c5d5e9;font-size:11px;white-space:nowrap}
.kx-wrap{max-width:1600px;margin:0 auto}
.kx-heading{display:flex;justify-content:space-between;align-items:center;gap:16px;margin-bottom:20px}
.kx-title{display:flex;align-items:center;gap:11px;margin:0;color:#14243d;font-size:23px;font-weight:800;letter-spacing:-.025em}
.kx-title:before{content:"";width:6px;height:30px;border-radius:5px;background:var(--kx-blue)}
.kx-subtitle{margin:5px 0 0 17px;color:#718096;font-size:13px}
.kx-actions{display:flex;align-items:center;gap:9px;flex-wrap:wrap}
.kx-btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;min-height:40px;padding:9px 15px;border:1px solid var(--kx-line);border-radius:10px;background:#fff;color:#40516a;text-decoration:none;font-size:12px;font-weight:750;cursor:pointer;transition:.16s}
.kx-btn:hover{background:#f8fafc;border-color:#b8c8dc}
.kx-btn-edit{border-color:#f2bd70;background:#fff8eb;color:#a85d00}
.kx-btn-primary{border-color:#2563eb;background:#2563eb;color:#fff;box-shadow:0 3px 8px #2563eb20}
.kx-btn-primary:hover{background:#1d4ed8;color:#fff}
.kx-alert{margin-bottom:14px;padding:12px 15px;border:1px solid #f2c5c5;border-radius:11px;background:#fff5f5;color:#a52b2b;font-size:12px}
.kx-alert-success{border-color:#b9e4cb;background:#effaf3;color:#176b40}
.kx-layout{display:grid;grid-template-columns:minmax(0,1fr) 320px;gap:18px;align-items:start}
.kx-card{overflow:hidden;margin-bottom:18px;border:1px solid var(--kx-line);border-radius:14px;background:var(--kx-card);box-shadow:0 3px 12px rgba(22,42,70,.045)}
.kx-card-head{display:flex;align-items:center;gap:10px;padding:15px 19px;border-bottom:1px solid #e7edf5;background:#fbfcfe}
.kx-card-icon{display:inline-flex;align-items:center;justify-content:center;width:30px;height:30px;border-radius:9px;background:#eaf2ff;color:#2563eb;font-size:15px;font-weight:800}
.kx-card-title{margin:0;color:#1d2b43;font-size:13px;font-weight:850;letter-spacing:.015em}
.kx-card-body{padding:17px 19px}
.kx-stock-hero{display:flex;flex-direction:column;align-items:center;justify-content:center;min-height:135px;margin-bottom:14px;padding:18px;border-radius:11px;text-align:center}
.kx-stock-number{font-size:48px;line-height:1.05;font-weight:900;letter-spacing:-.04em;font-variant-numeric:tabular-nums}
.kx-stock-label{margin-top:4px;color:#52647d;font-size:13px;font-weight:650}
.kx-status{display:inline-flex;align-items:center;gap:5px;margin-top:9px;padding:5px 10px;border:1px solid transparent;border-radius:8px;font-size:11px;font-weight:800}
.kx-info-row{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:9px 5px;border-bottom:1px solid #edf1f6;color:#53647c;font-size:12px}
.kx-info-row:last-child{border-bottom:0}
.kx-info-value{color:#17243a;font-weight:800;text-align:right}
.kx-tag{display:inline-flex;align-items:center;gap:4px;padding:4px 8px;border-radius:7px;font-size:11px;font-weight:750}
.kx-tag-es{background:#fff0f0;color:#b4232e}.kx-tag-pt{background:#eaf8ef;color:#187347}.kx-tag-en{background:#edf4ff;color:#2456a6}
.kx-tag-country{background:#eff5ff;color:#315b91;border:1px solid #d9e7fa}
.kx-tag-zone{background:#fff5e8;color:#a65e08;border:1px solid #f6dfbd}
.kx-history-wrap{overflow-x:auto}
.kx-table{width:100%;border-collapse:collapse;font-size:12px;min-width:760px}
.kx-table th{padding:11px 12px;background:#f1f5fb;color:#53647c;border-bottom:1px solid #dce5f0;text-align:left;font-size:10px;font-weight:850;letter-spacing:.055em;text-transform:uppercase;white-space:nowrap}
.kx-table td{padding:11px 12px;border-bottom:1px solid #edf1f6;color:#33445d;vertical-align:middle}
.kx-table tbody tr:hover td{background:#f8fbff}
.kx-table tbody tr:last-child td{border-bottom:0}
.kx-movement{display:inline-flex;align-items:center;gap:4px;padding:4px 8px;border-radius:7px;font-size:10px;font-weight:850;white-space:nowrap}
.kx-in{background:#e6f7ee;color:#147a45}.kx-out{background:#fff0f0;color:#bf2929}
.kx-qty{font-weight:850;font-variant-numeric:tabular-nums;text-align:right;white-space:nowrap}
.kx-muted{color:#8492a6}
.kx-stock-panel{padding:18px;border:1px solid #dce8fa;border-radius:13px;background:linear-gradient(145deg,#f0f6ff,#e7f0ff);text-align:center}
.kx-stock-panel-label{color:#52647d;font-size:11px;font-weight:850;letter-spacing:.06em;text-transform:uppercase}
.kx-stock-panel-number{margin:5px 0 2px;color:#bd6908;font-size:35px;line-height:1.1;font-weight:900;font-variant-numeric:tabular-nums}
.kx-stock-panel-note{color:#667891;font-size:11px}
.kx-adjust-card .kx-card-body{padding:17px}
.kx-adjust-description{margin:0 0 13px;color:#667891;font-size:12px;line-height:1.55}
.kx-empty{padding:32px 15px!important;text-align:center!important;color:#8492a6!important}
.kx-pagination{padding:13px 18px;border-top:1px solid #edf1f6}
.kx-modal[hidden]{display:none!important}
.kx-modal{position:fixed;inset:0;z-index:9999;display:flex;align-items:center;justify-content:center;padding:20px;background:rgba(12,27,48,.58);backdrop-filter:blur(3px)}
.kx-modal-dialog{width:min(100%,570px);max-height:min(90vh,760px);overflow:auto;border:1px solid #dce5f0;border-radius:17px;background:#fff;box-shadow:0 24px 70px rgba(8,24,48,.28);animation:kxModalIn .18s ease-out}
@keyframes kxModalIn{from{opacity:0;transform:translateY(8px) scale(.985)}to{opacity:1;transform:translateY(0) scale(1)}}
.kx-modal-head{position:sticky;top:0;z-index:2;display:flex;align-items:center;justify-content:space-between;gap:12px;padding:17px 21px;border-bottom:1px solid #e8edf4;background:#fff}
.kx-modal-title{margin:0;color:#192943;font-size:16px;font-weight:850}
.kx-modal-subtitle{margin:4px 0 0;color:#78879a;font-size:11px}
.kx-modal-close{display:inline-flex;align-items:center;justify-content:center;width:35px;height:35px;border:1px solid #dce4ee;border-radius:9px;background:#fff;color:#53647c;font-size:20px;cursor:pointer}
.kx-modal-body{padding:20px 21px}
.kx-type-switch{display:grid;grid-template-columns:1fr 1fr;gap:9px;margin-bottom:18px}
.kx-type-btn{min-height:43px;border:1px solid #dce4ee;border-radius:9px;background:#fff;color:#52647c;font-size:12px;font-weight:850;cursor:pointer}
.kx-type-btn.active-entry{border-color:#24a365;background:#e9f8ef;color:#147a45}
.kx-type-btn.active-exit{border-color:#e05a5a;background:#fff0f0;color:#bd2929}
.kx-field{margin-bottom:15px}
.kx-field label{display:block;margin-bottom:7px;color:#52647c;font-size:11px;font-weight:800}
.kx-input{display:block;width:100%;height:44px;padding:10px 12px;border:1px solid #d5dfeb;border-radius:9px;background:#fff;color:#1d2b43;font:13px 'Segoe UI',Arial,sans-serif;outline:0}
.kx-input:focus{border-color:#6ba5f5;box-shadow:0 0 0 3px #dbeafe}
.kx-input-qty{text-align:center;font-size:20px;font-weight:850;font-variant-numeric:tabular-nums}
.kx-field-hint{display:block;margin-top:6px;color:#8794a6;font-size:10px}
.kx-modal-foot{display:flex;justify-content:flex-end;gap:9px;padding:15px 21px;border-top:1px solid #e8edf4;background:#fbfcfe}
.kx-submit{min-width:190px;min-height:42px;border:0;border-radius:9px;color:#fff;font-size:12px;font-weight:850;cursor:pointer}
.kx-submit.entry{background:#16834d}.kx-submit.entry:hover{background:#116b3e}
.kx-submit.exit{background:#c93636}.kx-submit.exit:hover{background:#a92727}
.kx-cancel{min-height:42px;padding:9px 15px;border:1px solid #dce4ee;border-radius:9px;background:#fff;color:#52647c;font-size:12px;font-weight:750;cursor:pointer}
body.kx-modal-open{overflow:hidden}
@media(max-width:1000px){.kx-layout{grid-template-columns:1fr}.kx-layout-side{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}.kx-layout-side .kx-card{margin-bottom:0}}
@media(max-width:650px){
 .kx-page{margin:-20px -12px 0;padding:0 12px 25px}
 .kx-topbar{margin:0 -12px 18px;padding:0 14px}.kx-crumb{display:none}
 .kx-heading{align-items:flex-start;flex-direction:column}.kx-title{font-size:20px}
 .kx-actions{width:100%}.kx-actions .kx-btn{flex:1}
 .kx-card-head{padding:13px 14px}.kx-card-body{padding:14px}
 .kx-stock-number{font-size:39px}.kx-layout-side{grid-template-columns:1fr}
 .kx-modal{padding:10px;align-items:flex-end}.kx-modal-dialog{max-height:94vh;border-radius:16px 16px 10px 10px}
 .kx-modal-head,.kx-modal-body{padding:16px}.kx-modal-foot{padding:13px 16px}
 .kx-submit{flex:1;min-width:0}
}
</style>

<div class="kx-page">
    <div class="kx-topbar">
        <div class="kx-brand">
            <span class="kx-brand-name">JOYBER PERÚ</span>
            <span class="kx-brand-sep"></span>
            <span class="kx-module">Kardex — {{ $label->nombre }}</span>
        </div>
        <span class="kx-crumb">Inventario › Etiquetas › Kardex</span>
    </div>

    <div class="kx-wrap">
        @if(session('success'))
            <div class="kx-alert kx-alert-success">✓ {{ session('success') }}</div>
        @endif
        @if($errors->any())
            <div class="kx-alert">
                <strong>Revisa el movimiento:</strong>
                <ul style="margin:7px 0 0;padding-left:19px">
                    @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
                </ul>
            </div>
        @endif

        <header class="kx-heading">
            <div>
                <h1 class="kx-title">{{ $label->nombre }}</h1>
                <p class="kx-subtitle">Kardex individual · historial completo de movimientos</p>
            </div>
            <div class="kx-actions">
                <a href="{{ route('labels.edit', $label) }}" class="kx-btn kx-btn-edit">✎ Editar etiqueta</a>
                <a href="{{ route('labels.index') }}" class="kx-btn">← Volver</a>
            </div>
        </header>

        @php
            $est = $label->estado;
            $stkC = match($est) { 'DISPONIBLE'=>'#16834d', 'STOCK_BAJO'=>'#b96b0b', default=>'#c93636' };
            $stBg = match($est) { 'DISPONIBLE'=>'#e8f7ef', 'STOCK_BAJO'=>'#fff4e3', default=>'#fff0f0' };
            $sbCls = match($est) { 'DISPONIBLE'=>'#d4f0df;color:#147a45', 'STOCK_BAJO'=>'#ffe8c7;color:#a65e08', default=>'#ffe0e0;color:#b4232e' };
            $sbLbl = match($est) { 'DISPONIBLE'=>'✓ Disponible', 'STOCK_BAJO'=>'⚠ Stock bajo', default=>'● Agotado' };
            $langCls = match($label->idioma) { 'ES'=>'kx-tag-es', 'PT'=>'kx-tag-pt', default=>'kx-tag-en' };
            $langLbl = match($label->idioma) { 'ES'=>'🇪🇸 Español', 'PT'=>'🇧🇷 Portugués', default=>'🇺🇸 Inglés' };
            $paisLabel = match($label->pais ?? '') {
                'PERU'=>'🇵🇪 Perú','PANAMA'=>'🇵🇦 Panamá','COSTA_RICA'=>'🇨🇷 Costa Rica',
                'BRASIL'=>'🇧🇷 Brasil','USA'=>'🇺🇸 EE.UU.',default=>''
            };
            $zonaLabel = match($label->zona ?? '') { 'ZONA_SUL'=>'Zona Sul','SANTA_LUZIA'=>'Santa Luzia',default=>'' };
            $totalEntradas = $label->movements->where('tipo','ENTRADA')->sum('cantidad');
            $totalSalidas = $label->movements->where('tipo','SALIDA')->sum('cantidad');
        @endphp

        <div class="kx-layout">
            <main>
                <section class="kx-card">
                    <div class="kx-card-head">
                        <span class="kx-card-icon">◇</span>
                        <h2 class="kx-card-title">Información de la etiqueta</h2>
                    </div>
                    <div class="kx-card-body">
                        <div class="kx-stock-hero" style="background:{{ $stBg }};">
                            <div class="kx-stock-number" style="color:{{ $stkC }}">{{ number_format($label->stock_actual, 0) }}</div>
                            <div class="kx-stock-label">unidades en stock</div>
                            <span class="kx-status" style="background:{{ $stBg }};border-color:{{ $stkC }}40;color:{{ $stkC }}">{{ $sbLbl }}</span>
                        </div>
                        <div class="kx-info-row"><span>Formato</span><strong class="kx-info-value">{{ $label->formato ?? '—' }}</strong></div>
                        <div class="kx-info-row"><span>Idioma</span><span class="kx-tag {{ $langCls }}">{{ $langLbl }}</span></div>
                        @if($paisLabel)
                            <div class="kx-info-row"><span>País</span><span class="kx-tag kx-tag-country">{{ $paisLabel }}</span></div>
                        @endif
                        @if($zonaLabel)
                            <div class="kx-info-row"><span>Zona</span><span class="kx-tag kx-tag-zone">{{ $zonaLabel }}</span></div>
                        @endif
                        <div class="kx-info-row"><span>Stock mínimo</span><strong class="kx-info-value" style="color:#b96b0b">{{ number_format($label->stock_minimo,0) }}</strong></div>
                        <div class="kx-info-row"><span>Total entradas</span><strong class="kx-info-value" style="color:#16834d">+{{ number_format($totalEntradas,0) }}</strong></div>
                        <div class="kx-info-row"><span>Total salidas</span><strong class="kx-info-value" style="color:#c93636">−{{ number_format($totalSalidas,0) }}</strong></div>
                    </div>
                </section>

                <section class="kx-card">
                    <div class="kx-card-head">
                        <span class="kx-card-icon">▤</span>
                        <h2 class="kx-card-title">Historial de movimientos</h2>
                    </div>
                    <div class="kx-history-wrap">
                        <table class="kx-table">
                            <thead>
                                <tr>
                                    <th>Fecha</th><th>Tipo</th>
                                    <th style="text-align:right">Cantidad</th><th style="text-align:right">Saldo</th>
                                    <th>Motivo</th><th>Referencia</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($movements as $mov)
                                    <tr>
                                        <td class="kx-muted" style="white-space:nowrap">{{ \Carbon\Carbon::parse($mov->created_at)->format('d M Y H:i') }}</td>
                                        <td><span class="kx-movement {{ $mov->tipo === 'ENTRADA' ? 'kx-in' : 'kx-out' }}">{{ $mov->tipo === 'ENTRADA' ? '↑ ENTRADA' : '↓ SALIDA' }}</span></td>
                                        <td class="kx-qty" style="color:{{ $mov->tipo === 'ENTRADA' ? '#16834d' : '#c93636' }}">{{ $mov->tipo === 'ENTRADA' ? '+' : '−' }}{{ number_format($mov->cantidad,0) }}</td>
                                        <td class="kx-qty" style="color:#52647c">{{ number_format($mov->saldo_post,0) }}</td>
                                        <td>{{ $mov->motivo ?? '—' }}</td>
                                        <td class="kx-muted">{{ $mov->referencia ?? '—' }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="kx-empty">Todavía no hay movimientos registrados para esta etiqueta.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if($movements->hasPages())
                        <div class="kx-pagination">{{ $movements->links() }}</div>
                    @endif
                </section>
            </main>

            <aside class="kx-layout-side">
                <section class="kx-card kx-adjust-card">
                    <div class="kx-card-head">
                        <span class="kx-card-icon">↕</span>
                        <h2 class="kx-card-title">Ajuste de inventario</h2>
                    </div>
                    <div class="kx-card-body">
                        <p class="kx-adjust-description">Registra una entrada o salida manual únicamente cuando necesites corregir o actualizar el stock.</p>
                        <button type="button" class="kx-btn kx-btn-primary" style="width:100%" id="kxOpenModal">＋ Registrar ajuste</button>
                    </div>
                </section>

                <section class="kx-card">
                    <div class="kx-card-head">
                        <span class="kx-card-icon">▣</span>
                        <h2 class="kx-card-title">Stock actual</h2>
                    </div>
                    <div class="kx-card-body">
                        <div class="kx-stock-panel">
                            <div class="kx-stock-panel-label">Unidades disponibles</div>
                            <div class="kx-stock-panel-number">{{ number_format($label->stock_actual,0) }}</div>
                            <div class="kx-stock-panel-note">Stock mínimo: {{ number_format($label->stock_minimo,0) }}</div>
                        </div>
                    </div>
                </section>
            </aside>
        </div>
    </div>
</div>

<div class="kx-modal" id="kxMovementModal" role="dialog" aria-modal="true" aria-labelledby="kxModalTitle" @if(!$errors->any()) hidden @endif>
    <div class="kx-modal-dialog">
        <form method="POST" action="{{ route('labels.movimiento', $label) }}" id="formMov">
            @csrf
            <div class="kx-modal-head">
                <div>
                    <h2 class="kx-modal-title" id="kxModalTitle">Registrar ajuste de inventario</h2>
                    <p class="kx-modal-subtitle">{{ $label->nombre }}</p>
                </div>
                <button type="button" class="kx-modal-close" id="kxCloseModal" aria-label="Cerrar">×</button>
            </div>
            <div class="kx-modal-body">
                <div class="kx-type-switch">
                    <button type="button" class="kx-type-btn active-entry" id="btnEntrada" onclick="setTipo('ENTRADA')">↑ Entrada</button>
                    <button type="button" class="kx-type-btn" id="btnSalida" onclick="setTipo('SALIDA')">↓ Salida</button>
                </div>
                <input type="hidden" name="tipo" id="inputTipo" value="{{ old('tipo','ENTRADA') }}">

                <div class="kx-field">
                    <label for="kxCantidad">Cantidad <span style="color:#dc2626">*</span></label>
                    <input id="kxCantidad" type="number" name="cantidad" class="kx-input kx-input-qty" value="{{ old('cantidad') }}" placeholder="0" min="0.01" step="0.01" required>
                </div>
                <div class="kx-field">
                    <label for="kxMotivo">Motivo <span style="color:#dc2626">*</span></label>
                    <select id="kxMotivo" name="motivo" class="kx-input" required>
                        <option value="">Seleccionar motivo</option>
                        @foreach(['Producción','Despacho cliente','Exportación','Merma','Ajuste inventario','Stock inicial','Otro'] as $m)
                            <option value="{{ $m }}" @selected(old('motivo') === $m)>{{ $m }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="kx-field" style="margin-bottom:0">
                    <label for="kxReferencia">Referencia</label>
                    <input id="kxReferencia" type="text" name="referencia" class="kx-input" value="{{ old('referencia') }}" placeholder="Ej. ORD-2025-045, Lote #12">
                    <span class="kx-field-hint">Opcional — número de orden, lote o documento</span>
                </div>
            </div>
            <div class="kx-modal-foot">
                <button type="button" class="kx-cancel" id="kxCancelModal">Cancelar</button>
                <button type="submit" class="kx-submit entry" id="btnSubmit">↑ Registrar entrada</button>
            </div>
        </form>
    </div>
</div>

<script>
(function () {
    const modal = document.getElementById('kxMovementModal');
    const openButton = document.getElementById('kxOpenModal');
    const closeButton = document.getElementById('kxCloseModal');
    const cancelButton = document.getElementById('kxCancelModal');
    const inputTipo = document.getElementById('inputTipo');
    const btnEntrada = document.getElementById('btnEntrada');
    const btnSalida = document.getElementById('btnSalida');
    const submit = document.getElementById('btnSubmit');

    function openModal() {
        modal.hidden = false;
        document.body.classList.add('kx-modal-open');
        window.setTimeout(() => document.getElementById('kxCantidad').focus(), 50);
    }
    function closeModal() {
        modal.hidden = true;
        document.body.classList.remove('kx-modal-open');
    }
    window.setTipo = function (tipo) {
        inputTipo.value = tipo;
        const isEntry = tipo === 'ENTRADA';
        btnEntrada.className = 'kx-type-btn' + (isEntry ? ' active-entry' : '');
        btnSalida.className = 'kx-type-btn' + (!isEntry ? ' active-exit' : '');
        submit.className = 'kx-submit ' + (isEntry ? 'entry' : 'exit');
        submit.textContent = isEntry ? '↑ Registrar entrada' : '↓ Registrar salida';
    };

    openButton.addEventListener('click', openModal);
    closeButton.addEventListener('click', closeModal);
    cancelButton.addEventListener('click', closeModal);
    modal.addEventListener('click', function (event) {
        if (event.target === modal) closeModal();
    });
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && !modal.hidden) closeModal();
    });

    setTipo(inputTipo.value || 'ENTRADA');
    if (!modal.hidden) document.body.classList.add('kx-modal-open');
})();
</script>
@endsection
