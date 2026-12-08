{{-- resources/views/labels/_form.blade.php --}}
<style>
/* DISTAN ERP · Formulario de etiquetas */
.le-page{--le-bg:#f3f6fb;--le-card:#fff;--le-line:#dce5f0;--le-ink:#17243a;--le-muted:#64748b;--le-blue:#2563eb;--le-blue-soft:#eff6ff;--le-green:#16834d;--le-amber:#b96b0b;box-sizing:border-box;min-height:calc(100vh - 60px);margin:-20px -20px 0;padding:0 24px 36px;background:var(--le-bg);color:var(--le-ink);font:13px 'Segoe UI',Arial,sans-serif}
.le-page *{box-sizing:border-box}
.le-page .erp-bar{height:43px;margin:0 -24px 23px;padding:0 26px;background:#17365d;display:flex;align-items:center;justify-content:space-between;gap:14px;color:#fff}
.le-page .erp-bar-left{display:flex;align-items:center;gap:14px;min-width:0}
.le-page .erp-logo{color:#fff;font-size:13px;font-weight:850;letter-spacing:.03em}
.le-page .erp-sep{width:1px;height:19px;background:#456184}
.le-page .erp-module{overflow:hidden;text-overflow:ellipsis;white-space:nowrap;color:#a9ceff;font-size:11px;font-weight:750;text-transform:uppercase;letter-spacing:.06em}
.le-page .erp-bar>span{color:#c5d5e9!important;font-size:11px!important;white-space:nowrap}
.le-page .body{max-width:1440px;margin:0 auto;padding:0}
.le-page .page-hdr{display:flex;justify-content:space-between;align-items:center;gap:16px;margin:0 0 20px;flex-wrap:wrap}
.le-page .page-title{display:flex;align-items:center;gap:11px;color:#14243d;font-size:23px;font-weight:850;letter-spacing:-.025em}
.le-page .page-title:before{content:"";display:inline-block;width:6px;height:30px;border-radius:5px;background:var(--le-blue)}
.le-page .page-sub{margin:5px 0 0 17px;color:#718096;font-size:12px}
.le-page .page-hdr>span{color:#8492a6!important;font-size:11px!important}
.le-page .grid-main{display:grid;grid-template-columns:minmax(0,1fr) 310px;gap:18px;align-items:start}
.le-page .sec-card,.le-page .side-card{overflow:hidden;margin-bottom:17px;border:1px solid var(--le-line);border-radius:14px;background:var(--le-card);box-shadow:0 3px 12px rgba(22,42,70,.045)}
.le-page .sec-hdr{display:flex;align-items:center;gap:11px;padding:15px 19px;border-bottom:1px solid #e7edf5;background:#fbfcfe}
.le-page .sec-hdr-num{display:flex;align-items:center;justify-content:center;width:30px;height:30px;border-radius:9px;color:#fff;font-size:12px;font-weight:850;flex-shrink:0}
.le-page .sec-hdr-title{color:#1d2b43;font-size:13px;font-weight:850;letter-spacing:.015em;text-transform:uppercase}
.le-page .sec-body{padding:20px}
.le-page .field-grid{display:grid;gap:17px 18px}
.le-page .g-2{grid-template-columns:repeat(2,minmax(0,1fr))}
.le-page .g-3{grid-template-columns:repeat(3,minmax(0,1fr))}
.le-page .field{display:flex;min-width:0;flex-direction:column;gap:6px}
.le-page .flabel{color:#52647c;font-size:11px;font-weight:800;letter-spacing:.025em;text-transform:uppercase}
.le-page .required-star{color:#dc2626}
.le-page .finput,.le-page .fselect{display:block;width:100%;min-height:43px;padding:10px 12px;border:1px solid #d5dfeb;border-radius:9px;outline:0;background:#fff;color:#17243a;font:13px 'Segoe UI',Arial,sans-serif;transition:border-color .16s,box-shadow .16s}
.le-page .finput:focus,.le-page .fselect:focus{border-color:#6ba5f5;box-shadow:0 0 0 3px #dbeafe}
.le-page .finput::placeholder{color:#9aa6b5}
.le-page .field-hint{margin-top:0;color:#8794a6;font-size:10px;line-height:1.45}
.le-page .btn-row{display:flex;gap:9px;flex-wrap:wrap;margin-top:2px;padding:17px 0 0;border-top:1px solid #e8edf4}
.le-page .btn-save,.le-page .btn-cancel{display:inline-flex;align-items:center;justify-content:center;gap:8px;min-height:42px;padding:10px 18px;border-radius:9px;font-size:12px;font-weight:800;text-decoration:none;cursor:pointer;transition:.16s}
.le-page .btn-save{border:1px solid #2563eb;background:#2563eb;color:#fff;box-shadow:0 3px 8px #2563eb20}
.le-page .btn-save:hover{border-color:#1d4ed8;background:#1d4ed8}
.le-page .btn-cancel{border:1px solid var(--le-line);background:#fff;color:#52647c}
.le-page .btn-cancel:hover{background:#f8fafc;border-color:#b8c8dc}
.le-page .side-col{display:flex;flex-direction:column;gap:0}
.le-page .side-hdr{padding:14px 17px;border-bottom:1px solid #e7edf5;background:#fbfcfe;color:#1d2b43;font-size:12px;font-weight:850;letter-spacing:.04em;text-transform:uppercase}
.le-page .side-body{padding:16px 17px}
.le-page .info-item{display:flex;align-items:flex-start;gap:9px;padding:11px 0;border-bottom:1px solid #edf1f6;color:#5b6b80;font-size:11px;line-height:1.55}
.le-page .info-item:first-child{padding-top:0}
.le-page .info-item:last-child{padding-bottom:0;border-bottom:0}
.le-page .lang-flag{flex-shrink:0;font-size:16px}
.le-page .badge-lang{display:inline-block;margin-right:4px;padding:3px 8px;border-radius:7px;font-size:10px;font-weight:850}
.le-page .bl-es{background:#fff0f0;color:#b4232e}.le-page .bl-pt{background:#e8f7ef;color:#187347}.le-page .bl-en{background:#edf4ff;color:#2456a6}
.le-page form>div[style*="background:#fbe9e8"]{padding:13px 16px!important;margin:0 0 17px!important;border:1px solid #fecaca!important;border-radius:11px!important;background:#fff5f5!important;color:#991b1b!important}
.le-page .side-card[style*="background:#fffbeb"]{border-color:#f3dfb8!important;background:#fffaf0!important}
.le-page .side-card[style*="background:#fffbeb"] .side-hdr{border-color:#f3dfb8!important;background:#fff4df!important;color:#9a5b0a!important}
@media(max-width:950px){.le-page .grid-main{grid-template-columns:1fr}.le-page .side-col{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}.le-page .side-card{margin-bottom:0}}
@media(max-width:650px){.le-page{margin:-20px -12px 0;padding:0 12px 26px}.le-page .erp-bar{margin:0 -12px 18px;padding:0 14px}.le-page .erp-bar>span{display:none}.le-page .page-hdr{align-items:flex-start}.le-page .page-title{font-size:20px}.le-page .sec-hdr{padding:13px 14px}.le-page .sec-body,.le-page .side-body{padding:15px}.le-page .g-2,.le-page .g-3{grid-template-columns:1fr}.le-page .side-col{grid-template-columns:1fr}.le-page .btn-row{flex-direction:column}.le-page .btn-save,.le-page .btn-cancel{width:100%}}
</style>

<div class="le-page">
<div class="erp-bar">
    <div class="erp-bar-left">
        <div class="erp-logo">JOYBER PERÚ</div>
        <div class="erp-sep"></div>
        <div class="erp-module">{{ isset($label) ? 'Editar etiqueta' : 'Nueva etiqueta' }}</div>
    </div>
    <span style="font-size:11px;color:#5a8abf;">Inventario › Etiquetas › {{ isset($label) ? 'Editar' : 'Nueva' }}</span>
</div>

<div class="body">
<div class="page-hdr">
    <div>
        <div class="page-title">{{ isset($label) ? 'Editar etiqueta' : 'Nueva etiqueta' }}</div>
        <div class="page-sub">{{ isset($label) ? 'Actualiza los datos de '.$label->nombre : 'Registra una nueva etiqueta en el inventario' }}</div>
    </div>
</div>

@if($errors->any())
<div style="background:#fbe9e8;border:1px solid #f3c7c4;border-radius:4px;padding:9px 14px;margin-bottom:.85rem;font-size:12px;color:#c0312b;">
    <strong>⚠️ Errores:</strong>
    <ul style="margin:.4rem 0 0 1rem;padding:0;">
        @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
    </ul>
</div>
@endif

<form method="POST"
      action="{{ isset($label) ? route('labels.update',$label) : route('labels.store') }}">
@csrf
@isset($label) @method('PUT') @endisset

<div class="grid-main">
<div>

{{-- Sección 1: Identificación --}}
<div class="sec-card">
    <div class="sec-hdr">
        <div class="sec-hdr-num" style="background:var(--erp-accent);">1</div>
        <div class="sec-hdr-title">Identificación</div>
    </div>
    <div class="sec-body">
        <div class="field-grid g-2" style="margin-bottom:10px;">
            <div class="field">
                <label class="flabel" for="label-nombre">Nombre <span class="required-star">*</span></label>
                <input id="label-nombre" type="text" name="nombre" class="finput"
                       value="{{ old('nombre', $label->nombre ?? '') }}"
                       placeholder="Ej: Etiqueta Frontal 100x50" required>
            </div>
            <div class="field">
                <label class="flabel" for="label-formato">Formato / Tamaño</label>
                <input id="label-formato" type="text" name="formato" class="finput"
                       value="{{ old('formato', $label->formato ?? '') }}"
                       placeholder="Ej: A4, 100x50mm, Roll">
                <span class="field-hint">Dimensión o tipo de impresión</span>
            </div>
        </div>
        <div class="field-grid g-3">
            <div class="field">
                <label class="flabel" for="selIdioma">Idioma <span class="required-star">*</span></label>
                <select name="idioma" class="fselect" id="selIdioma"
                        onchange="toggleCampos()" required>
                    @foreach($idiomas as $id)
                        <option value="{{ $id }}"
                            @selected(old('idioma', $label->idioma ?? '') === $id)>
                            {{ match($id){ 'ES'=>'🇪🇸 Español','PT'=>'🇧🇷 Portugués','EN'=>'🇺🇸 Inglés',default=>$id } }}
                        </option>
                    @endforeach
                </select>
            </div>
            {{-- País (solo ES) --}}
            <div class="field" id="campoPais">
                <label class="flabel">País</label>
                <select name="pais" class="fselect">
                    <option value="">Seleccionar país</option>
                    @foreach($paises as $p)
                        <option value="{{ $p }}"
                            @selected(old('pais', $label->pais ?? '') === $p)>
                            {{ match($p){
                                'PERU'       =>'🇵🇪 Perú',
                                'PANAMA'     =>'🇵🇦 Panamá',
                                'COSTA_RICA' =>'🇨🇷 Costa Rica',
                                'BRASIL'     =>'🇧🇷 Brasil',
                                'USA'        =>'🇺🇸 EE.UU.',
                                default=>$p
                            } }}
                        </option>
                    @endforeach
                </select>
                <span class="field-hint">Solo para etiquetas en español</span>
            </div>
            {{-- Zona (solo PT) --}}
            <div class="field" id="campoZona" style="display:none;">
                <label class="flabel">Zona</label>
                <select name="zona" class="fselect">
                    <option value="">Seleccionar zona</option>
                    @foreach($zonas as $z)
                        <option value="{{ $z }}"
                            @selected(old('zona', $label->zona ?? '') === $z)>
                            {{ match($z){
                                'ZONA_SUL'    =>'Zona Sul',
                                'SANTA_LUZIA' =>'Santa Luzia',
                                default=>$z
                            } }}
                        </option>
                    @endforeach
                </select>
                <span class="field-hint">Solo para etiquetas en portugués</span>
            </div>
        </div>
    </div>
</div>

{{-- Sección 2: Inventario --}}
<div class="sec-card">
    <div class="sec-hdr">
        <div class="sec-hdr-num" style="background:var(--erp-ok);">2</div>
        <div class="sec-hdr-title">Inventario</div>
    </div>
    <div class="sec-body">
        <div class="field-grid g-2">
            @if(!isset($label))
            <div class="field">
                <label class="flabel" for="label-stock-inicial">Stock inicial</label>
                <input id="label-stock-inicial" type="number" name="stock_inicial" class="finput"
                       value="{{ old('stock_inicial', 0) }}" min="0" step="0.01"
                       style="font-size:16px;font-weight:700;text-align:center;font-family:'Consolas',monospace;color:var(--erp-ok);background:#e8f5ee;">
                <span class="field-hint">Se registrará como primera entrada</span>
            </div>
            @endif
            <div class="field">
                <label class="flabel" for="label-stock-minimo">Stock mínimo <span class="required-star">*</span></label>
                <input id="label-stock-minimo" type="number" name="stock_minimo" class="finput"
                       value="{{ old('stock_minimo', $label->stock_minimo ?? 0) }}" min="0" step="0.01"
                       style="font-size:16px;font-weight:700;text-align:center;font-family:'Consolas',monospace;color:var(--erp-warn);background:#fdf1e2;"
                       required>
                <span class="field-hint">Umbral para alerta de reposición</span>
            </div>
        </div>
    </div>
</div>

{{-- Botones --}}
<div class="btn-row">
    <button type="submit" class="btn-save">💾 Guardar etiqueta</button>
    <a href="{{ route('labels.index') }}" class="btn-cancel">✕ Cancelar</a>
</div>

</div>

{{-- Panel lateral --}}
<div class="side-col">
    <div class="side-card">
        <div class="side-hdr">Idiomas y alcance</div>
        <div class="side-body">
            <div class="info-item">
                <span class="lang-flag">🇪🇸</span>
                <div><span class="badge-lang bl-es">ES</span> Español — elige el <strong>país</strong>: Perú, Panamá, Costa Rica, Brasil, EE.UU.</div>
            </div>
            <div class="info-item">
                <span class="lang-flag">🇧🇷</span>
                <div><span class="badge-lang bl-pt">PT</span> Portugués — elige la <strong>zona</strong>: Zona Sul o Santa Luzia.</div>
            </div>
            <div class="info-item">
                <span class="lang-flag">🇺🇸</span>
                <div><span class="badge-lang bl-en">EN</span> Inglés — sin país ni zona adicional.</div>
            </div>
        </div>
    </div>
    <div class="side-card" style="border-color:#fde68a;background:#fffbeb;">
        <div class="side-hdr" style="background:#fef9c3;border-color:#fde68a;color:#b45309;">⚠️ Advertencias</div>
        <div class="side-body">
            <div class="info-item" style="color:#7c4b00;">
                <span>🎯</span>
                <div>El idioma determina si aparece país o zona. <strong>No se puede cambiar</strong> después si ya tiene movimientos.</div>
            </div>
            <div class="info-item" style="color:#7c4b00;">
                <span>📋</span>
                <div>El stock se calcula automáticamente desde los movimientos. <strong>No lo edites manualmente.</strong></div>
            </div>
        </div>
    </div>
</div>

</div>
</form>
</div>
</div>

<script>
function toggleCampos() {
    var idioma    = document.getElementById('selIdioma').value;
    var campoPais = document.getElementById('campoPais');
    var campoZona = document.getElementById('campoZona');

    campoPais.style.display = idioma === 'ES' ? '' : 'none';
    campoZona.style.display = idioma === 'PT' ? '' : 'none';
}
// Ejecutar al cargar para respetar el valor actual
document.addEventListener('DOMContentLoaded', toggleCampos);
</script>