@extends('layouts.app')
@section('content')
<style>
.prec-page{--p-bg:#f3f6fb;--p-line:#dce5f0;--p-ink:#17243a;--p-muted:#687991;--p-blue:#2563eb;--p-green:#16834d;--p-warn:#b96b0b;min-height:calc(100vh - 60px);margin:-20px -20px 0;padding:25px 24px 36px;background:var(--p-bg);color:var(--p-ink);font:13px 'Segoe UI',Arial,sans-serif}
.prec-wrap{max-width:1400px;margin:0 auto}
.prec-head{display:flex;justify-content:space-between;align-items:flex-start;gap:16px;margin-bottom:20px;flex-wrap:wrap}
.prec-title{display:flex;align-items:center;gap:10px;margin:0;font-size:22px;font-weight:800;letter-spacing:-.025em;color:#17243a}
.prec-title:before{content:"";width:5px;height:29px;border-radius:5px;background:var(--p-blue)}
.prec-sub{margin:5px 0 0 15px;color:var(--p-muted);font-size:12px}
.prec-btn{display:inline-flex;align-items:center;justify-content:center;gap:7px;min-height:40px;padding:9px 15px;border:1px solid var(--p-line);border-radius:9px;background:#fff;color:#465873;text-decoration:none;font-size:12px;font-weight:750;cursor:pointer}
.prec-btn:hover{background:#f8fafc}
.prec-btn-primary{border-color:#2563eb;background:#2563eb;color:#fff}
.prec-btn-primary:hover{background:#1d4ed8;color:#fff}
.prec-grid{display:grid;grid-template-columns:minmax(0,1fr) 280px;gap:17px;align-items:start}
.prec-card{overflow:hidden;margin-bottom:15px;border:1px solid var(--p-line);border-radius:14px;background:#fff;box-shadow:0 3px 12px rgba(22,42,70,.045)}
.prec-card-head{display:flex;align-items:center;gap:10px;padding:15px 18px;border-bottom:1px solid #e8edf4;background:#fbfcfe}
.prec-number{display:flex;align-items:center;justify-content:center;width:27px;height:27px;border-radius:9px;background:#eaf2ff;color:#2563eb;font-weight:850}
.prec-number.green{background:#e8f7ef;color:#16834d}
.prec-card-title{margin:0;font-size:12px;font-weight:850;letter-spacing:.045em;text-transform:uppercase;color:#26364e}
.prec-card-body{padding:18px}
.prec-fields{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}
.prec-field{display:flex;flex-direction:column;gap:7px;min-width:0}
.prec-label{font-size:11px;font-weight:800;color:#52647c}
.prec-input,.prec-select{width:100%;min-height:43px;padding:10px 12px;border:1px solid #d5dfeb;border-radius:9px;background:#fff;color:#1d2b43;font:13px 'Segoe UI',Arial,sans-serif;outline:0}
.prec-input:focus,.prec-select:focus{border-color:#6ba5f5;box-shadow:0 0 0 3px #dbeafe}
.prec-hint{color:#8794a6;font-size:10px}
.prec-color-options{display:flex;gap:9px;margin-top:3px}
.prec-color-option{flex:1;padding:11px 6px;border:1.5px solid #dce5f0;border-radius:10px;background:#fff;text-align:center;cursor:pointer;font-size:12px;font-weight:750;transition:.15s}
.prec-color-option.selected-verde{border-color:#22a35a;background:#eaf8ef;color:#147a45}
.prec-color-option.selected-blanco{border-color:#94a3b8;background:#f1f5f9;color:#475569}
.prec-color-option.selected-negro{border-color:#1e293b;background:#1e293b;color:#fff}
.prec-side-item{display:flex;align-items:flex-start;gap:9px;padding:10px 0;border-bottom:1px solid #edf1f6;color:#64748b;font-size:11px;line-height:1.5}
.prec-side-item:last-child{border-bottom:0}
.prec-warning{border-color:#f4df9a;background:#fffbeb}
.prec-warning .prec-card-head{background:#fff8d8;border-color:#f4df9a}
.prec-warning .prec-card-title{color:#a16207}
.prec-alert{margin-bottom:14px;padding:12px 15px;border:1px solid #f2c5c5;border-radius:10px;background:#fff5f5;color:#a52b2b}
.prec-error-list{margin:6px 0 0;padding-left:19px}
.prec-form-actions{display:flex;gap:9px;flex-wrap:wrap;padding-top:7px}
@media(max-width:850px){.prec-grid{grid-template-columns:1fr}.prec-side{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}.prec-side .prec-card{margin-bottom:0}}
@media(max-width:600px){.prec-page{margin:-20px -12px 0;padding:22px 12px 28px}.prec-title{font-size:20px}.prec-fields{grid-template-columns:1fr}.prec-side{grid-template-columns:1fr}.prec-card-body{padding:14px}.prec-form-actions .prec-btn{flex:1}}
</style>

<div class="prec-page">
<div class="prec-wrap">
    @if($errors->any())
        <div class="prec-alert">
            <strong>Revisa los siguientes errores:</strong>
            <ul class="prec-error-list">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <header class="prec-head">
        <div>
            <h1 class="prec-title">Nuevo precinto</h1>
            <p class="prec-sub">Registra un nuevo precinto en el inventario.</p>
        </div>
        <a class="prec-btn" href="{{ route('supply-receipts.index') }}">← Volver a suministros</a>
    </header>

    <form method="POST" action="{{ route('precintos.store') }}">
        @csrf
        <div class="prec-grid">
            <main>
                <section class="prec-card">
                    <div class="prec-card-head"><span class="prec-number">1</span><h2 class="prec-card-title">Identificación</h2></div>
                    <div class="prec-card-body">
                        <div class="prec-fields">
                            <div class="prec-field">
                                <label class="prec-label" for="precNombre">Nombre <span style="color:#dc2626">*</span></label>
                                <input id="precNombre" type="text" name="nombre" class="prec-input" value="{{ old('nombre') }}" placeholder="Ej: Precinto Seguridad 30cm" required>
                            </div>
                            <div class="prec-field">
                                <label class="prec-label" for="colorSelect">Color <span style="color:#dc2626">*</span></label>
                                <select name="color" class="prec-select" required id="colorSelect" onchange="updateColorPreview()">
                                    <option value="">Seleccionar color</option>
                                    @foreach($colores as $c)
                                        <option value="{{ $c }}" @selected(old('color')===$c)>{{ match($c){'VERDE'=>'🟢 Verde','BLANCO'=>'⚪ Blanco','NEGRO'=>'⚫ Negro',default=>$c} }}</option>
                                    @endforeach
                                </select>
                                <div class="prec-color-options" id="colorPreview">
                                    <button type="button" class="prec-color-option" id="prev-verde" onclick="selectColor('VERDE')">🟢<br>Verde</button>
                                    <button type="button" class="prec-color-option" id="prev-blanco" onclick="selectColor('BLANCO')">⚪<br>Blanco</button>
                                    <button type="button" class="prec-color-option" id="prev-negro" onclick="selectColor('NEGRO')">⚫<br>Negro</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                <section class="prec-card">
                    <div class="prec-card-head"><span class="prec-number green">2</span><h2 class="prec-card-title">Inventario</h2></div>
                    <div class="prec-card-body">
                        <div class="prec-fields">
                            <div class="prec-field">
                                <label class="prec-label" for="stockInicial">Stock inicial</label>
                                <input id="stockInicial" type="number" name="stock_inicial" class="prec-input" value="{{ old('stock_inicial',0) }}" min="0" step="0.01" style="font-size:18px;font-weight:850;text-align:center;color:#16834d;background:#eaf8ef">
                                <span class="prec-hint">Se registra como primera entrada.</span>
                            </div>
                            <div class="prec-field">
                                <label class="prec-label" for="stockMinimo">Stock mínimo <span style="color:#dc2626">*</span></label>
                                <input id="stockMinimo" type="number" name="stock_minimo" class="prec-input" value="{{ old('stock_minimo',0) }}" min="0" step="0.01" style="font-size:18px;font-weight:850;text-align:center;color:#a65e08;background:#fff4e3" required>
                                <span class="prec-hint">Umbral para alertas de reposición.</span>
                            </div>
                        </div>
                    </div>
                </section>
                <div class="prec-form-actions">
                    <button type="submit" class="prec-btn prec-btn-primary">💾 Guardar precinto</button>
                    <a href="{{ route('supply-receipts.index') }}" class="prec-btn">✕ Cancelar</a>
                </div>
            </main>

            <aside class="prec-side">
                <section class="prec-card">
                    <div class="prec-card-head"><h2 class="prec-card-title">Colores disponibles</h2></div>
                    <div class="prec-card-body">
                        <div class="prec-side-item"><span style="font-size:17px">🟢</span><div><strong>Verde</strong> — para mercados estándar o exportación general.</div></div>
                        <div class="prec-side-item"><span style="font-size:17px">⚪</span><div><strong>Blanco</strong> — para líneas especiales o mercado local.</div></div>
                        <div class="prec-side-item"><span style="font-size:17px">⚫</span><div><strong>Negro</strong> — para productos premium o mercados específicos.</div></div>
                    </div>
                </section>
                <section class="prec-card prec-warning">
                    <div class="prec-card-head"><h2 class="prec-card-title">⚠ Advertencias</h2></div>
                    <div class="prec-card-body">
                        <div class="prec-side-item">🎯 Verifica el color antes de guardar. Afecta la clasificación del inventario.</div>
                        <div class="prec-side-item">📋 El stock se registra y actualiza desde los movimientos del Kardex.</div>
                    </div>
                </section>
            </aside>
        </div>
    </form>
</div>
</div>

<script>
function selectColor(color) {
    document.getElementById('colorSelect').value = color;
    updateColorPreview();
}
function updateColorPreview() {
    var c = document.getElementById('colorSelect').value;
    document.getElementById('prev-verde').className = 'prec-color-option' + (c==='VERDE' ? ' selected-verde' : '');
    document.getElementById('prev-blanco').className = 'prec-color-option' + (c==='BLANCO' ? ' selected-blanco' : '');
    document.getElementById('prev-negro').className = 'prec-color-option' + (c==='NEGRO' ? ' selected-negro' : '');
}
document.addEventListener('DOMContentLoaded', updateColorPreview);
</script>
@endsection
