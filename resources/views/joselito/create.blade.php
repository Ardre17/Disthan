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
.grid-main{display:grid;grid-template-columns:1fr 260px;gap:14px;}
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
.finput,.fselect,.ftarea{padding:7px 9px;border:1px solid var(--erp-border);border-radius:3px;font-size:12px;color:var(--erp-ink);background:#fbfcfe;outline:none;width:100%;font-family:var(--font-ui);transition:border-color .15s;}
.finput:focus,.fselect:focus,.ftarea:focus{border-color:var(--erp-accent);box-shadow:0 0 0 2px rgba(11,94,215,.1);}
.ftarea{resize:vertical;min-height:80px;}
.field-hint{font-size:10px;color:#94a3b8;margin-top:1px;}
.finput-cajas{padding:10px;border:1px solid var(--erp-border);border-radius:3px;font-size:20px;font-weight:800;text-align:center;font-family:'Consolas',monospace;color:var(--erp-ok);background:var(--erp-ok-bg);outline:none;width:100%;transition:border-color .15s;}
.finput-cajas:focus{border-color:var(--erp-ok);box-shadow:0 0 0 2px rgba(28,124,77,.1);}
.btn-row{display:flex;gap:8px;padding-top:.85rem;border-top:1px solid #f1f5f9;margin-top:.5rem;}
.btn-save{padding:9px 20px;background:var(--erp-accent);color:#fff;border:none;border-radius:3px;font-size:12px;font-weight:600;cursor:pointer;display:inline-flex;align-items:center;gap:5px;transition:background .15s;}
.btn-save:hover{background:var(--erp-accent-dark);}
.btn-cancel{padding:9px 16px;background:#fff;color:var(--erp-ink-muted);border:1px solid var(--erp-border);border-radius:3px;font-size:12px;font-weight:600;text-decoration:none;display:inline-flex;align-items:center;gap:5px;}
.btn-cancel:hover{background:#f4f6f9;}
.side-card{background:var(--erp-surface);border:1px solid var(--erp-border);border-radius:4px;margin-bottom:10px;}
.side-hdr{background:#f4f6f9;border-bottom:1px solid var(--erp-border);padding:.6rem 1rem;font-size:11px;font-weight:700;color:var(--erp-ink);text-transform:uppercase;letter-spacing:.06em;}
.side-body{padding:.85rem 1rem;}
.flow-item{display:flex;align-items:flex-start;gap:8px;padding:6px 0;border-bottom:1px solid #f4f6f9;font-size:11px;color:var(--erp-ink-muted);line-height:1.5;}
.flow-item:last-child{border:none;}
.flow-num{width:18px;height:18px;border-radius:50%;background:var(--erp-accent);color:#fff;font-size:10px;font-weight:700;display:flex;align-items:center;justify-content:center;flex-shrink:0;margin-top:1px;}
.warn-item{display:flex;align-items:flex-start;gap:8px;padding:6px 0;border-bottom:1px solid #fef9c3;font-size:11px;color:#7c4b00;line-height:1.5;}
.warn-item:last-child{border:none;}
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
<div class="j-head">
    <div>
        <h1 class="j-title">Registrar llegada de mercadería</h1>
        <p class="j-sub">Nueva recepción de mercadería · Almacén temporal de Valle Fértil</p>
    </div>
    <span style="font-size:11px;color:#94a3b8;">📦 Joselito › Nueva llegada</span>
</div>

@if($errors->any())
<div style="background:#fbe9e8;border:1px solid #f3c7c4;border-radius:4px;padding:9px 14px;margin-bottom:.85rem;font-size:12px;color:#c0312b;">
    <strong>⚠️ Errores:</strong>
    <ul style="margin:.4rem 0 0 1rem;">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
</div>
@endif

<div class="j-info"><span style="font-size:20px;">🛡️</span><div><strong>La trazabilidad comienza en la recepción</strong>Verifica la guía de remisión, el origen y el conteo físico. Estos datos permitirán identificar la procedencia de la mercadería y seguir sus movimientos posteriores.</div></div>
<form method="POST" action="{{ route('joselito.store') }}">
@csrf

<div class="j-layout">
<div>

    {{-- Sección 1: Identificación --}}
    <div class="j-form-card">
        <div class="j-section-head">
            <div class="j-num" style="background:var(--erp-accent);">1</div>
            <div class="j-section-title">Datos de la mercadería</div>
        </div>
        <div class="j-fields">
            <div class="j-fields" style="margin-bottom:10px;">
                <div class="j-field">
                    <label class="j-label">
                        Nombre / Descripción <span class="required-star">*</span>
                    </label>
                    <input type="text" name="nombre" class="j-input"
                           value="{{ old('nombre') }}"
                           placeholder="Ej: Conservas atún 170g x 48" required>
                    <span class="j-help">Descripción del producto o lote</span>
                </div>
                <div class="j-field">
                    <label class="j-label">
                        Proveedor <span class="required-star">*</span>
                    </label>
                    <input type="text" name="proveedor" class="j-input"
                           value="{{ old('proveedor') }}"
                           placeholder="Ej: Distribuidora del Sur SAC" required>
                </div>
            </div>
            <div class="j-fields">
                <div class="j-field">
                    <label class="j-label">
                        Origen (ciudad/provincia) <span class="required-star">*</span>
                    </label>
                    <select name="origen" class="j-select" required>
                        <option value="">Seleccionar ciudad</option>
                        @foreach($ciudades as $c)
                            <option value="{{ $c }}" @selected(old('origen')===$c)>
                                🗺️ {{ $c }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="j-field">
                    <label class="j-label">
                        Fecha de llegada <span class="required-star">*</span>
                    </label>
                    <input type="date" name="fecha_llegada" class="j-input"
                           value="{{ old('fecha_llegada', date('Y-m-d')) }}" required>
                </div>
            </div>
        </div>
    </div>

    {{-- Sección 2: Cantidad --}}
    <div class="j-form-card">
        <div class="j-section-head">
            <div class="j-num" style="background:var(--erp-ok);">2</div>
            <div class="j-section-title">Cantidad recibida</div>
        </div>
        <div class="j-fields">
            <div class="j-field">
                <label class="j-label">
                    Número de cajas <span class="required-star">*</span>
                </label>
                <input type="number" name="cantidad" class="j-input"
                       value="{{ old('cantidad') }}"
                       placeholder="0" min="1" step="1" required>
                <span class="j-help">
                    Cantidad exacta de cajas que llegan al almacén
                </span>
            </div>
        </div>
    </div>

    {{-- Sección 3: Observaciones --}}
    <div class="j-form-card">
        <div class="j-section-head">
            <div class="j-num" style="background:#64748b;">3</div>
            <div class="j-section-title">Observaciones</div>
        </div>
        <div class="j-fields">
            <div class="j-field">
                <label class="j-label">Notas internas</label>
                <textarea name="observaciones" class="j-textarea"
                          placeholder="Condición de la mercadería, incidencias en el transporte, instrucciones especiales...">{{ old('observaciones') }}</textarea>
            </div>
        </div>
    </div>

    <div class="j-actions">
        <button type="submit" class="j-btn j-btn-primary">
            📦 Registrar llegada
        </button>
        <a href="{{ route('joselito.index') }}" class="j-btn">
            ✕ Cancelar
        </a>
    </div>

</div>

{{-- Panel lateral --}}
<div>
    <div class="j-form-card">
        <div class="j-card-h">¿Qué pasa al registrar?</div>
        <div class="j-side">
            <div class="j-side-step">
                <div class="j-step-no">1</div>
                <div>Se crea la mercadería en el almacén Joselito con el stock inicial ingresado.</div>
            </div>
            <div class="j-side-step">
                <div class="j-step-no">2</div>
                <div>Se registra automáticamente una <strong>ENTRADA</strong> en el kardex con motivo "Llegada de provincia".</div>
            </div>
            <div class="j-side-step">
                <div class="j-step-no">3</div>
                <div>La mercadería aparece en la vista principal mientras tenga cajas disponibles.</div>
            </div>
            <div class="j-side-step">
                <div class="j-step-no">4</div>
                <div>Al despacharse completamente <strong>desaparece</strong> del listado principal automáticamente.</div>
            </div>
        </div>
    </div>

    <div class="j-form-card" style="border-color:#fde68a;background:#fffbeb;">
        <div class="j-card-h" style="background:#fef9c3;border-color:#fde68a;color:#b45309;">
            ⚠️ Advertencias
        </div>
        <div class="j-side">
            <div class="j-side-step">
                <span>🎯</span>
                <div>Verifica la <strong>cantidad exacta</strong> de cajas antes de guardar. Afecta el inventario del almacén.</div>
            </div>
            <div class="j-side-step">
                <span>📋</span>
                <div>Si la mercadería ya existe, usa el <strong>kardex</strong> para agregar más stock, no registres una nueva entrada.</div>
            </div>
            <div class="j-side-step">
                <span>🗺️</span>
                <div>Confirma el <strong>origen</strong> con la guía de remisión antes de seleccionarlo.</div>
            </div>
        </div>
    </div>
</div>

</div>
</form>
</div>
</div>
</div>

@endsection