@extends('layouts.app')

@section('content')

<style>
:root{--erp-navy:#123d72;--erp-blue:#2563eb;--erp-ink:#172b4d;--erp-muted:#64748b;--erp-line:#e2e8f0;--erp-bg:#f3f6fb}
*{box-sizing:border-box}
html,body{background:var(--erp-bg)!important}
.pg{max-width:1220px;margin:0 auto;padding:26px 22px 48px;min-height:100vh;font-family:'Segoe UI',-apple-system,BlinkMacSystemFont,sans-serif;color:var(--erp-ink)}
.erp-bar{height:42px;display:flex;align-items:center;justify-content:space-between;padding:0 22px;margin:-26px -22px 22px;background:linear-gradient(110deg,#123d72,#1769aa);border-radius:0 0 12px 12px;box-shadow:0 5px 15px rgba(18,61,114,.12)}
.erp-module{color:#dbeafe;font-size:11px;font-weight:800;text-transform:uppercase;letter-spacing:.08em}
.erp-breadcrumb{font-size:11px;color:#dbeafe;opacity:.9}
.erp-sep{width:7px;height:7px;border-radius:50%;background:#60a5fa}
.doc-header{position:relative;display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap;margin-bottom:18px;padding:22px 25px 22px 82px;border:1px solid #dbeafe;border-radius:17px;background:linear-gradient(120deg,#fff,#f4f8ff);box-shadow:0 8px 24px rgba(15,42,75,.055)}
.doc-header:before{content:"📦";position:absolute;left:24px;top:50%;transform:translateY(-50%);width:42px;height:42px;display:flex;align-items:center;justify-content:center;border-radius:13px;background:linear-gradient(145deg,#dbeafe,#bfdbfe);font-size:22px}
.doc-title{font-size:20px;font-weight:850;letter-spacing:-.35px;color:#123d72}
.doc-sub{font-size:12px;color:#64748b;margin-top:5px;line-height:1.5}
.product-chip{display:inline-flex;align-items:center;gap:7px;background:#eaf2ff;border:1px solid #c9ddff;color:#1d4ed8;padding:9px 14px;border-radius:11px;font-size:12px;font-weight:750;max-width:100%}
.warn-box{display:flex;align-items:flex-start;gap:11px;padding:14px 16px;margin-bottom:17px;border:1px solid #fde68a;border-left:4px solid #f59e0b;border-radius:12px;background:linear-gradient(100deg,#fffbeb,#fffdf5);font-size:12px;line-height:1.55;color:#854d0e}
.warn-box>span{font-size:19px;flex-shrink:0}
.sec{overflow:hidden;margin-bottom:16px;border:1px solid #e2e8f0;border-radius:16px;background:#fff;box-shadow:0 7px 22px rgba(15,42,75,.045)}
.sec-hdr{display:flex;align-items:center;gap:10px;padding:14px 18px;border-bottom:1px solid #e8eef6;background:linear-gradient(100deg,#f8fbff,#f1f6fd)}
.sec-num{width:30px;height:30px;display:flex;align-items:center;justify-content:center;flex-shrink:0;border-radius:10px;color:#fff;font-size:12px;font-weight:850;box-shadow:0 3px 8px rgba(15,42,75,.14)}
.sec-title{font-size:12px;font-weight:850;color:#173f70;text-transform:uppercase;letter-spacing:.045em}
.sec-body{padding:19px 20px 21px}
.field-grid{display:grid;gap:16px 18px}
.g2{grid-template-columns:repeat(2,minmax(0,1fr))}
.g3{grid-template-columns:repeat(3,minmax(0,1fr))}
.g4{grid-template-columns:repeat(4,minmax(0,1fr))}
.field{display:flex;flex-direction:column;gap:6px;min-width:0}
.flabel{display:flex;align-items:center;gap:6px;color:#334155;font-size:11px;font-weight:800;text-transform:uppercase;letter-spacing:.035em}
.finput,.fselect{width:100%;min-height:43px;padding:10px 12px;border:1px solid #d7e0ec;border-radius:10px;background:#fbfdff;color:#1e293b;font:500 13px 'Segoe UI',sans-serif;outline:none;transition:border-color .18s,box-shadow .18s,background .18s}
.finput:focus,.fselect:focus,.finput-measure:focus{border-color:#3b82f6;background:#fff;box-shadow:0 0 0 3px rgba(59,130,246,.12)}
.finput-measure{width:100%;min-height:48px;padding:10px 12px;border:1px solid #bfdbfe;border-radius:11px;background:#f2f7ff;color:#123d72;font:800 17px Consolas,monospace;text-align:center;outline:none;transition:.18s}
.field-hint{font-size:10px;color:#94a3b8;line-height:1.4}
.info-chip{display:inline-flex;align-items:center;gap:5px;padding:6px 10px;border-radius:8px;font-size:10px;font-weight:750;white-space:nowrap}
.chip-warn{background:#fff7df;color:#a16207;border:1px solid #fde68a}
.chip-info{background:#eaf2ff;color:#1d4ed8;border:1px solid #c9ddff}
.chip-ok{background:#ecfdf5;color:#15803d;border:1px solid #bbf7d0}
.dim-preview{display:flex;align-items:center;gap:16px;flex-wrap:wrap;padding:15px 17px;border:1px solid #dbeafe;border-radius:13px;background:linear-gradient(110deg,#f7fbff,#eef6ff)}
.dim-block{min-width:65px;text-align:center}
.dim-val{font-size:19px;font-weight:850;font-family:Consolas,monospace;color:#123d72;line-height:1.15}
.dim-lbl{margin-top:4px;color:#8293a8;font-size:9px;font-weight:800;text-transform:uppercase;letter-spacing:.06em}
.btn-row{display:flex;justify-content:space-between;align-items:center;gap:14px;flex-wrap:wrap;padding:17px 20px;border-top:1px solid #e8eef6;background:#f8fbff}
.btn-back,.btn-save{display:inline-flex;align-items:center;justify-content:center;gap:8px;min-height:43px;padding:10px 17px;border-radius:10px;font-size:12px;font-weight:800;text-decoration:none;transition:.18s}
.btn-back{border:1px solid #d8e1ec;background:#fff;color:#475569}
.btn-back:hover{background:#f1f5f9;transform:translateY(-1px)}
.btn-save{border:0;background:linear-gradient(110deg,#2563eb,#1476c9);color:#fff;cursor:pointer;box-shadow:0 5px 12px rgba(37,99,235,.2)}
.btn-save:hover{filter:brightness(.96);transform:translateY(-1px)}
@media(max-width:760px){.pg{padding:18px 13px 32px}.erp-bar{margin:-18px -13px 18px;padding:0 14px}.erp-breadcrumb{max-width:48%;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.doc-header{padding:18px 16px 18px 68px}.doc-header:before{left:15px}.doc-title{font-size:17px}.g3,.g4{grid-template-columns:repeat(2,minmax(0,1fr))}.sec-body{padding:16px}}
@media(max-width:520px){.g2,.g3,.g4{grid-template-columns:1fr}.btn-row>div{width:100%;flex-wrap:wrap}.btn-save,.btn-back{flex:1}.dim-preview{gap:10px}.product-chip{width:100%;justify-content:center}}
</style>

<div class="erp-bar">
    <div style="display:flex;align-items:center;gap:10px;">
        <div class="erp-sep"></div>
        <div class="erp-module">Logística · Configuración</div>
    </div>
    <span class="erp-breadcrumb">Productos › {{ $product->nombre }} › Configuración Logística</span>
</div>

<div class="pg">

{{-- Header --}}
<div class="doc-header">
    <div>
        <div class="doc-title">Configuración logística del producto</div>
        <div class="doc-sub">Define las reglas de paletizado, dimensiones y restricciones de apilado</div>
    </div>
    <span class="product-chip">📦 {{ $product->nombre }}</span>
</div>

{{-- Advertencia --}}
<div class="warn-box">
    <span style="font-size:16px;flex-shrink:0;">⚠️</span>
    <div>
        <strong>Importante:</strong> Estos datos son usados por el simulador de pallets.
        Verifica que las dimensiones y restricciones sean precisas antes de guardar.
        Un error en estos campos puede afectar la distribución de carga.
    </div>
</div>

<form method="POST" action="{{ route('products.logistic.update', $product) }}">
@csrf

{{-- ═══ SECCIÓN 1: Dimensiones físicas ═══ --}}
<div class="sec">
    <div class="sec-hdr">
        <div class="sec-num" style="background:#1e3a5f;">1</div>
        <div class="sec-title">📐 Dimensiones físicas de la caja</div>
        <span class="info-chip chip-info" style="margin-left:auto;">Medidas en centímetros</span>
    </div>
    <div class="sec-body">
        <div class="field-grid g3" style="margin-bottom:12px;">
            <div class="field">
                <label class="flabel">📏 Largo (cm)</label>
                <input type="number" step="0.01" name="largo_cm" class="finput-measure"
                       placeholder="0.00"
                       value="{{ old('largo_cm', $logistic->largo_cm) }}">
                <span class="field-hint">Dimensión longitudinal</span>
            </div>
            <div class="field">
                <label class="flabel">📐 Ancho (cm)</label>
                <input type="number" step="0.01" name="ancho_cm" class="finput-measure"
                       placeholder="0.00"
                       value="{{ old('ancho_cm', $logistic->ancho_cm) }}">
                <span class="field-hint">Dimensión transversal</span>
            </div>
            <div class="field">
                <label class="flabel">📦 Alto (cm)</label>
                <input type="number" step="0.01" name="alto_cm" class="finput-measure"
                       placeholder="0.00"
                       value="{{ old('alto_cm', $logistic->alto_cm) }}">
                <span class="field-hint">Dimensión vertical</span>
            </div>
        </div>

        {{-- Preview visual --}}
        @if($logistic->largo_cm || $logistic->ancho_cm || $logistic->alto_cm)
        <div class="dim-preview">
            <span style="font-size:10px;color:#94a3b8;font-weight:600;text-transform:uppercase;letter-spacing:.05em;">Vista actual:</span>
            @if($logistic->largo_cm)
            <div class="dim-block">
                <div class="dim-val">{{ $logistic->largo_cm }}</div>
                <div class="dim-lbl">Largo cm</div>
            </div>
            <span style="color:#94a3b8;font-weight:700;">×</span>
            @endif
            @if($logistic->ancho_cm)
            <div class="dim-block">
                <div class="dim-val">{{ $logistic->ancho_cm }}</div>
                <div class="dim-lbl">Ancho cm</div>
            </div>
            <span style="color:#94a3b8;font-weight:700;">×</span>
            @endif
            @if($logistic->alto_cm)
            <div class="dim-block">
                <div class="dim-val">{{ $logistic->alto_cm }}</div>
                <div class="dim-lbl">Alto cm</div>
            </div>
            @endif
            @if($logistic->largo_cm && $logistic->ancho_cm && $logistic->alto_cm)
            <div style="margin-left:auto;">
                <span class="info-chip chip-info">
                    Vol. ≈ {{ number_format(($logistic->largo_cm * $logistic->ancho_cm * $logistic->alto_cm) / 1000000, 4) }} m³
                </span>
            </div>
            @endif
        </div>
        @endif
    </div>
</div>

{{-- ═══ SECCIÓN 2: Peso ═══ --}}
<div class="sec">
    <div class="sec-hdr">
        <div class="sec-num" style="background:#0369a1;">2</div>
        <div class="sec-title">⚖️ Peso y restricciones de carga</div>
    </div>
    <div class="sec-body">
        <div class="field-grid g2">
            <div class="field">
                <label class="flabel">⚖️ Peso por caja (kg)</label>
                <input type="number" step="0.01" name="peso_caja" class="finput"
                       placeholder="0.00"
                       value="{{ old('peso_caja', $logistic->peso_caja) }}">
                <span class="field-hint">Peso bruto de la caja lista para despacho</span>
            </div>
            <div class="field">
                <label class="flabel">🏋️ Peso máximo encima (kg)</label>
                <input type="number" step="0.01" name="peso_maximo_encima" class="finput"
                       placeholder="0.00"
                       value="{{ old('peso_maximo_encima', $logistic->peso_maximo_encima) }}">
                <span class="field-hint">Carga máxima que puede soportar encima</span>
            </div>
        </div>
    </div>
</div>

{{-- ═══ SECCIÓN 3: Configuración de pallet ═══ --}}
<div class="sec">
    <div class="sec-hdr">
        <div class="sec-num" style="background:#7c3aed;">3</div>
        <div class="sec-title">🪵 Configuración del pallet</div>
        <span class="info-chip chip-warn" style="margin-left:auto;">Usado por el simulador</span>
    </div>
    <div class="sec-body">
        <div class="field-grid g3">
            <div class="field">
                <label class="flabel">📦 Máx. cajas por pallet</label>
                <input type="number" name="max_cajas_pallet" class="finput"
                       placeholder="0"
                       value="{{ old('max_cajas_pallet', $logistic->max_cajas_pallet) }}">
                <span class="field-hint">Total de cajas que caben en un pallet</span>
            </div>
            <div class="field">
                <label class="flabel">📊 Máx. niveles de apilado</label>
                <input type="number" name="max_niveles" class="finput"
                       placeholder="0"
                       value="{{ old('max_niveles', $logistic->max_niveles) }}">
                <span class="field-hint">Cantidad de pisos permitidos</span>
            </div>
            <div class="field">
                <label class="flabel">📏 Altura máx. pallet (cm)</label>
                <input type="number" step="0.01" name="altura_maxima_pallet" class="finput"
                       placeholder="0.00"
                       value="{{ old('altura_maxima_pallet', $logistic->altura_maxima_pallet) }}">
                <span class="field-hint">Altura total permitida del pallet cargado</span>
            </div>
        </div>
    </div>
</div>

{{-- ═══ SECCIÓN 4: Reglas logísticas ═══ --}}
<div class="sec">
    <div class="sec-hdr">
        <div class="sec-num" style="background:#b45309;">4</div>
        <div class="sec-title">📋 Reglas y restricciones logísticas</div>
    </div>
    <div class="sec-body">
        <div class="field-grid g3">
            <div class="field">
                <label class="flabel">🔄 Orientación de carga</label>
                <select name="orientacion" class="fselect">
                    <option value="NORMAL"   {{ $logistic->orientacion=='NORMAL'   ? 'selected' : '' }}>↕ NORMAL</option>
                    <option value="ACOSTADO" {{ $logistic->orientacion=='ACOSTADO' ? 'selected' : '' }}>↔ ACOSTADO</option>
                    <option value="VERTICAL" {{ $logistic->orientacion=='VERTICAL' ? 'selected' : '' }}>⬆ VERTICAL</option>
                </select>
                <span class="field-hint">Posición permitida durante el transporte</span>
            </div>
            <div class="field">
                <label class="flabel">🔀 Permite mezcla en pallet</label>
                <select name="permite_mezcla" class="fselect">
                    <option value="1" {{ $logistic->permite_mezcla  ? 'selected' : '' }}>✅ Sí — puede mezclarse</option>
                    <option value="0" {{ !$logistic->permite_mezcla ? 'selected' : '' }}>❌ No — pallet exclusivo</option>
                </select>
                <span class="field-hint">¿Puede compartir pallet con otros productos?</span>
            </div>
            <div class="field">
                <label class="flabel">📚 ¿Se puede apilar?</label>
                <select name="apilable" class="fselect">
                    <option value="1" {{ $logistic->apilable  ? 'selected' : '' }}>✅ Sí — apilable</option>
                    <option value="0" {{ !$logistic->apilable ? 'selected' : '' }}>❌ No — no apilar</option>
                </select>
                <span class="field-hint">¿Se pueden colocar cajas encima?</span>
            </div>
            <div class="field">
                <label class="flabel">🏷️ Grupo logístico</label>
                <select name="grupo_logistico" class="fselect">
                    <option value="GENERAL"   {{ $logistic->grupo_logistico=='GENERAL'   ? 'selected' : '' }}>📦 General</option>
                    <option value="LIQUIDOS"  {{ $logistic->grupo_logistico=='LIQUIDOS'  ? 'selected' : '' }}>💧 Líquidos</option>
                    <option value="CONSERVAS" {{ $logistic->grupo_logistico=='CONSERVAS' ? 'selected' : '' }}>🥫 Conservas</option>
                    <option value="VIDRIO"    {{ $logistic->grupo_logistico=='VIDRIO'    ? 'selected' : '' }}>🫙 Vidrio</option>
                    <option value="FRAGIL"    {{ $logistic->grupo_logistico=='FRAGIL'    ? 'selected' : '' }}>⚠️ Frágil</option>
                </select>
                <span class="field-hint">Categoría para agrupar en el simulador</span>
            </div>
            <div class="field">
                <label class="flabel">🔢 Prioridad de apilado</label>
                <input type="number" name="prioridad_apilado" class="finput"
                       placeholder="1"
                       value="{{ old('prioridad_apilado', $logistic->prioridad_apilado) }}">
                <span class="field-hint">Menor número = se carga primero (base)</span>
            </div>
            <div class="field">
                <label class="flabel">🔘 Estado de la configuración</label>
                <select name="activo" class="fselect">
                    <option value="1" {{ $logistic->activo  ? 'selected' : '' }}>✅ Activo</option>
                    <option value="0" {{ !$logistic->activo ? 'selected' : '' }}>⏸ Inactivo</option>
                </select>
                <span class="field-hint">Solo las activas son usadas en el simulador</span>
            </div>
        </div>
    </div>
</div>

{{-- ═══ Botones ═══ --}}
<div style="background:#fff;border:1px solid #dde2ea;border-radius:4px;">
    <div class="btn-row">
        <a href="{{ route('products.index') }}" class="btn-back">← Volver al listado</a>
        <div style="display:flex;align-items:center;gap:10px;">
            <span style="font-size:11px;color:#94a3b8;">Los cambios se aplican inmediatamente al simulador</span>
            <button type="submit" class="btn-save">💾 Guardar configuración</button>
        </div>
    </div>
</div>

</form>
</div>

@endsection