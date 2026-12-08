@extends('layouts.app')
@section('content')
<style>
:root{--erp-bg:#eef1f5;--erp-surface:#fff;--erp-border:#dde2ea;--erp-ink:#1c2733;--erp-ink-muted:#5b6b7d;--erp-accent:#0b5ed7;--erp-accent-dark:#0a4eb3;--erp-ok:#1c7c4d;--erp-ok-bg:#e8f5ee;--erp-warn:#b9690e;--font-ui:'Segoe UI',sans-serif;}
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
.grid-main{display:grid;grid-template-columns:1fr 240px;gap:14px;}
@media(max-width:800px){.grid-main{grid-template-columns:1fr;}}
.sec-card{background:var(--erp-surface);border:1px solid var(--erp-border);border-radius:4px;margin-bottom:10px;}
.sec-hdr{padding:.65rem 1rem;display:flex;align-items:center;gap:7px;border-bottom:1px solid var(--erp-border);background:#f4f6f9;}
.sec-hdr-num{width:20px;height:20px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:10px;font-weight:700;color:#fff;flex-shrink:0;}
.sec-hdr-title{font-size:11px;font-weight:700;color:var(--erp-ink);text-transform:uppercase;letter-spacing:.06em;}
.sec-body{padding:1rem;}
.field-grid{display:grid;gap:10px;}
.g-2{grid-template-columns:1fr 1fr;}
@media(max-width:600px){.g-2{grid-template-columns:1fr;}}
.field{display:flex;flex-direction:column;gap:3px;}
.flabel{font-size:10px;font-weight:700;color:var(--erp-ink-muted);text-transform:uppercase;letter-spacing:.06em;}
.required-star{color:#c0312b;}
.finput,.fselect{padding:7px 9px;border:1px solid var(--erp-border);border-radius:3px;font-size:12px;color:var(--erp-ink);background:#fbfcfe;outline:none;width:100%;font-family:var(--font-ui);transition:border-color .15s;}
.finput:focus,.fselect:focus{border-color:var(--erp-accent);box-shadow:0 0 0 2px rgba(11,94,215,.1);}
.field-hint{font-size:10px;color:#94a3b8;margin-top:1px;}
.btn-row{display:flex;gap:8px;padding-top:.85rem;border-top:1px solid #f1f5f9;margin-top:.5rem;}
.btn-save{padding:8px 20px;background:var(--erp-accent);color:#fff;border:none;border-radius:3px;font-size:12px;font-weight:600;cursor:pointer;display:inline-flex;align-items:center;gap:5px;transition:background .15s;}
.btn-save:hover{background:var(--erp-accent-dark);}
.btn-cancel{padding:8px 16px;background:#fff;color:var(--erp-ink-muted);border:1px solid var(--erp-border);border-radius:3px;font-size:12px;font-weight:600;text-decoration:none;display:inline-flex;align-items:center;gap:5px;}
.btn-cancel:hover{background:#f4f6f9;}
.side-card{background:var(--erp-surface);border:1px solid var(--erp-border);border-radius:4px;margin-bottom:10px;}
.side-hdr{background:#f4f6f9;border-bottom:1px solid var(--erp-border);padding:.6rem 1rem;font-size:11px;font-weight:700;color:var(--erp-ink);text-transform:uppercase;letter-spacing:.06em;}
.side-body{padding:.85rem 1rem;}
.info-item{display:flex;align-items:flex-start;gap:7px;padding:6px 0;border-bottom:1px solid #f4f6f9;font-size:11px;color:var(--erp-ink-muted);line-height:1.5;}
.info-item:last-child{border:none;}
.lang-preview{display:flex;gap:8px;margin-top:4px;}
.lp{flex:1;padding:10px;border-radius:3px;text-align:center;font-size:12px;font-weight:700;cursor:pointer;border:2px solid transparent;transition:.15s;}
.lp-en{background:#dbeafe;color:#1d4ed8;}
.lp-pt{background:#dcfce7;color:#15803d;}

/* DISTAN modern UI overrides */
.page{background:#f3f6fb;color:#17243a;font-size:13px;}
.erp-bar{background:#17365d;height:44px;border-radius:0 0 12px 12px;margin-bottom:0;padding:0 26px;box-shadow:0 3px 12px rgba(15,35,65,.12)}
.erp-logo{color:#fff;font-size:13px;font-weight:850}.erp-module{color:#b9d5fa;font-weight:800;letter-spacing:.07em}.body{max-width:1440px;margin:0 auto;padding:26px 24px 38px}
.page-hdr{margin-bottom:20px}.page-title{font-size:24px;font-weight:850;letter-spacing:-.03em;color:#17243a}.page-title:before{width:5px;height:29px;border-radius:5px;background:#2563eb}.page-sub{font-size:12px;color:#718096;margin:6px 0 0 14px}
.grid-main{grid-template-columns:minmax(0,1fr) 290px;gap:18px}.sec-card,.side-card{border:1px solid #dce5f0;border-radius:14px;overflow:hidden;margin-bottom:16px;box-shadow:0 3px 12px rgba(22,42,70,.04)}
.sec-hdr,.side-hdr{background:#fbfcfe;border-bottom:1px solid #e7edf5;padding:14px 18px}.sec-hdr-title,.side-hdr{font-size:11px;color:#33445d;letter-spacing:.07em}.sec-hdr-num{width:27px;height:27px;border-radius:9px!important}.sec-body{padding:19px}.field-grid{gap:16px}.field{gap:6px}.flabel{font-size:11px;color:#52647c}.finput,.fselect{min-height:42px;padding:9px 12px;border:1px solid #d5dfeb;border-radius:9px;background:#fff;font-size:12px}.finput:focus,.fselect:focus{border-color:#60a5fa;box-shadow:0 0 0 3px #dbeafe}.side-body{padding:16px}.lp{border-radius:9px;padding:13px 8px}.btn-row{gap:10px;padding-top:16px;margin-top:4px}.btn-save,.btn-cancel{min-height:41px;border-radius:9px;padding:10px 17px;font-weight:800}.btn-save{background:#2563eb}.btn-save:hover{background:#1d4ed8}.btn-cancel{border-radius:9px}.info-item{padding:9px 0;font-size:11px}
@media(max-width:850px){.grid-main{grid-template-columns:1fr}.body{padding:20px 14px 30px}}
@media(max-width:600px){.body{padding:17px 12px 26px}.page-title{font-size:21px}.sec-body{padding:15px}.erp-bar{padding:0 14px}.btn-row{flex-wrap:wrap}.btn-row>*{flex:1;justify-content:center}}

</style>

<div class="page">
<div class="erp-bar">
    <div class="erp-bar-left">
        <div class="erp-logo">JOYBER PERÚ</div><div class="erp-sep"></div>
        <div class="erp-module">Nuevo sticker de tapa</div>
    </div>
    <span style="font-size:11px;color:#5a8abf;">Inventario › Stickers › Nuevo</span>
</div>

<div class="body">
<div class="page-hdr">
    <div>
        <div class="page-title">Nuevo sticker de tapa</div>
        <div class="page-sub">Registra un nuevo sticker en el inventario</div>
    </div>
</div>

@if($errors->any())
<div style="background:#fbe9e8;border:1px solid #f3c7c4;border-radius:4px;padding:9px 14px;margin-bottom:.85rem;font-size:12px;color:#c0312b;">
    <strong>⚠️ Errores:</strong>
    <ul style="margin:.4rem 0 0 1rem;padding:0;">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
</div>
@endif

<form method="POST" action="{{ route('stickers.store') }}">
@csrf
<div class="grid-main">
<div>
    <div class="sec-card">
        <div class="sec-hdr">
            <div class="sec-hdr-num" style="background:var(--erp-accent);">1</div>
            <div class="sec-hdr-title">Identificación</div>
        </div>
        <div class="sec-body">
            <div class="field-grid g-2">
                <div class="field">
                    <label class="flabel">Nombre <span class="required-star">*</span></label>
                    <input type="text" name="nombre" class="finput"
                           value="{{ old('nombre') }}"
                           placeholder="Ej: Sticker Tapa 50mm" required>
                </div>
                <div class="field">
                    <label class="flabel">Idioma <span class="required-star">*</span></label>
                    <select name="idioma" class="fselect" required>
                        <option value="">Seleccionar</option>
                        <option value="EN" @selected(old('idioma')==='EN')>🇺🇸 Inglés</option>
                        <option value="PT" @selected(old('idioma')==='PT')>🇧🇷 Portugués</option>
                    </select>
                </div>
            </div>
        </div>
    </div>
    <div class="sec-card">
        <div class="sec-hdr">
            <div class="sec-hdr-num" style="background:var(--erp-ok);">2</div>
            <div class="sec-hdr-title">Inventario</div>
        </div>
        <div class="sec-body">
            <div class="field-grid g-2">
                <div class="field">
                    <label class="flabel">Stock inicial</label>
                    <input type="number" name="stock_inicial" class="finput"
                           value="{{ old('stock_inicial',0) }}" min="0" step="0.01"
                           style="font-size:16px;font-weight:700;text-align:center;font-family:'Consolas',monospace;color:var(--erp-ok);background:var(--erp-ok-bg);">
                    <span class="field-hint">Se registra como primera entrada</span>
                </div>
                <div class="field">
                    <label class="flabel">Stock mínimo <span class="required-star">*</span></label>
                    <input type="number" name="stock_minimo" class="finput"
                           value="{{ old('stock_minimo',0) }}" min="0" step="0.01"
                           style="font-size:16px;font-weight:700;text-align:center;font-family:'Consolas',monospace;color:var(--erp-warn);background:#fdf1e2;"
                           required>
                    <span class="field-hint">Umbral de alerta</span>
                </div>
            </div>
        </div>
    </div>
    <div class="btn-row">
        <button type="submit" class="btn-save">💾 Guardar sticker</button>
        <a href="{{ route('stickers.index') }}" class="btn-cancel">✕ Cancelar</a>
    </div>
</div>
<div>
    <div class="side-card">
        <div class="side-hdr">Idiomas disponibles</div>
        <div class="side-body">
            <div class="lang-preview">
                <div class="lp lp-en">🇺🇸<br>Inglés<br>EN</div>
                <div class="lp lp-pt">🇧🇷<br>Portugués<br>PT</div>
            </div>
            <div style="font-size:11px;color:var(--erp-ink-muted);margin-top:10px;line-height:1.6;">
                Los stickers de tapa se manejan en dos idiomas. Selecciona el idioma que corresponde al mercado de destino.
            </div>
        </div>
    </div>
    <div class="side-card" style="border-color:#fde68a;background:#fffbeb;">
        <div class="side-hdr" style="background:#fef9c3;border-color:#fde68a;color:#b45309;">⚠️ Advertencias</div>
        <div class="side-body">
            <div class="info-item" style="color:#7c4b00;"><span>📋</span><div>El stock se actualiza automáticamente desde los movimientos. <strong>No editar manualmente.</strong></div></div>
            <div class="info-item" style="color:#7c4b00;"><span>🎯</span><div>Verifica el idioma antes de guardar. Un sticker mal clasificado afecta el inventario por mercado.</div></div>
        </div>
    </div>
</div>
</div>
</form>
</div>
</div>
@endsection