@extends('layouts.app')

@section('content')

<style>

.page{
    padding:30px;
}

.card{
    background:white;
    max-width:1000px;
    margin:auto;
    padding:25px;
    border-radius:15px;
    box-shadow:0 4px 15px rgba(0,0,0,.10);
}

.row{
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:15px;
}

.form-group{
    margin-bottom:15px;
}

label{
    display:block;
    font-weight:bold;
    margin-bottom:5px;
}

input,
select,
textarea{
    width:100%;
    padding:10px;
    border:1px solid #d1d5db;
    border-radius:8px;
    box-sizing:border-box;
}

textarea{
    min-height:100px;
}

.image-preview{
    margin-bottom:20px;
}

.image-preview img{
    width:200px;
    height:200px;
    object-fit:cover;
    border-radius:10px;
    border:1px solid #ddd;
}

.buttons{
    display:flex;
    gap:10px;
    margin-top:20px;
}

.btn-back{
    background:#6b7280;
    color:white;
    text-decoration:none;
    padding:12px 20px;
    border-radius:8px;
}

.btn-update{
    background:#2563eb;
    color:white;
    border:none;
    padding:12px 20px;
    border-radius:8px;
    cursor:pointer;
    font-weight:bold;
}


.image-panel{margin:22px 0;padding:18px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:13px}
.image-panel-head{display:flex;justify-content:space-between;gap:12px;align-items:flex-start;margin-bottom:14px}
.image-panel-head h3{margin:0 0 4px;font-size:15px;color:#0f172a}
.image-panel-head p{margin:0;color:#64748b;font-size:12px}
.image-format{font-size:10px;font-weight:700;color:#475569;background:#e2e8f0;padding:5px 8px;border-radius:6px;white-space:nowrap}
.image-upload-layout{display:grid;grid-template-columns:190px minmax(0,1fr);gap:18px;align-items:center}
.image-preview{width:190px;height:190px;border:1px solid #e2e8f0;border-radius:12px;background:#fff;overflow:hidden;display:flex;align-items:center;justify-content:center}
.image-preview img{width:100%;height:100%;object-fit:contain}
.image-empty{width:100%;height:100%;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:8px;color:#94a3b8}
.image-empty span{font-size:42px}.image-empty small{font-size:11px}
.image-upload-actions{min-width:0}
.image-dropzone{min-height:125px;border:2px dashed #93c5fd;border-radius:11px;background:#eff6ff;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:5px;color:#1d4ed8;cursor:pointer;text-align:center;padding:14px;transition:.15s}
.image-dropzone:hover,.image-dropzone.dragover{background:#dbeafe;border-color:#2563eb}
.image-dropzone strong{font-size:13px}.image-dropzone span:not(.upload-icon){font-size:11px;color:#475569}.image-dropzone small{font-size:10px;color:#64748b}
.upload-icon{width:28px;height:28px;border-radius:8px;background:#dbeafe;display:flex;align-items:center;justify-content:center;font-size:20px;font-weight:800}
.image-file-info{font-size:11px;color:#64748b;margin-top:8px;overflow-wrap:anywhere}
.remove-image-option{display:flex;align-items:center;gap:7px;margin-top:10px;font-size:11px;color:#b91c1c;font-weight:600}
.remove-image-option input{width:auto}
.image-error{margin-top:8px;color:#b91c1c;font-size:12px;font-weight:600}
@media(max-width:600px){.image-upload-layout{grid-template-columns:1fr}.image-preview{width:100%;max-width:220px;margin:auto}.image-panel-head{flex-direction:column}}


/* DISTAN ERP - estilo renovado */
:root{--erp-navy:#123d72;--erp-blue:#2563eb;--erp-ink:#172b4d;--erp-muted:#64748b;--erp-line:#e2e8f0;--erp-bg:#f3f6fb}
html,body{background:var(--erp-bg)!important}
.page{max-width:1220px;margin:0 auto;padding:30px 22px 48px}
.card{max-width:1080px;padding:0;margin:0 auto;overflow:hidden;border:1px solid #e4eaf2;border-radius:20px;background:#fff;box-shadow:0 12px 36px rgba(15,42,75,.08)}
.card h2{position:relative;margin:0;padding:26px 30px 24px 76px;color:#fff;font-size:23px;font-weight:800;letter-spacing:-.35px;background:linear-gradient(120deg,#123d72,#1769aa 65%,#2585c7)}
.card h2:before{content:"▦";position:absolute;left:29px;top:50%;transform:translateY(-50%);width:34px;height:34px;display:flex;align-items:center;justify-content:center;border:1px solid #ffffff55;border-radius:10px;background:#ffffff20;font-size:20px}
.card form{padding:25px 30px 30px}
.row{column-gap:20px;row-gap:2px}
.form-group{margin-bottom:17px;min-width:0}
label{color:#334155;font-size:12px;font-weight:750;letter-spacing:.01em}
input:not([type=checkbox]):not([type=file]),select,textarea{display:block;width:100%;min-height:43px;padding:10px 12px;color:var(--erp-ink);background:#fff;border:1px solid #cfd9e6;border-radius:9px;font-size:13px;outline:none;transition:border-color .15s,box-shadow .15s}
input:not([type=checkbox]):not([type=file]):focus,select:focus,textarea:focus{border-color:#5792f5;box-shadow:0 0 0 3px #2563eb18;background:#fcfdff}
textarea{resize:vertical;min-height:105px}
.image-panel{margin:0 0 25px;padding:20px;border:1px solid #dce7f4;border-radius:15px;background:linear-gradient(145deg,#f8fbff,#f1f6fc)}
.image-panel-head h3{font-size:16px;color:var(--erp-ink)}
.image-panel-head p{font-size:12px;color:var(--erp-muted);line-height:1.5}
.image-format{background:#e5efff;color:#245b91;border:1px solid #d5e5ff}
.image-upload-layout{grid-template-columns:210px minmax(0,1fr);gap:22px}
.image-preview{width:210px;height:210px;border:1px solid #dbe4ef;border-radius:13px;box-shadow:0 3px 12px #18324d0b}
.image-dropzone{min-height:132px;border-color:#8bb7f7;background:#f0f6ff;border-radius:12px}
.image-dropzone strong{font-size:14px}
.image-dropzone:hover,.image-dropzone.dragover{background:#e3efff}
.image-file-info{font-size:11px;line-height:1.5}
.external-image-field{padding:13px;background:#fff;border:1px solid #e2e8f0;border-radius:11px}
.remove-image-option{padding:9px 11px;background:#fff7f7;border:1px solid #fee2e2;border-radius:9px;width:max-content;max-width:100%}
.remove-image-option input{accent-color:#dc2626}
.buttons{justify-content:flex-end;align-items:center;gap:10px;padding-top:19px;margin-top:24px;border-top:1px solid #edf1f6}
.btn-back,.btn-update{min-height:43px;display:inline-flex;align-items:center;justify-content:center;padding:11px 19px;border-radius:9px;font-size:13px;font-weight:800;transition:transform .15s,filter .15s,box-shadow .15s}
.btn-back{background:#eef2f7;color:#334155;border:1px solid #dce3ec}
.btn-update{background:linear-gradient(120deg,#2563eb,#1d4ed8);box-shadow:0 4px 10px #2563eb26}
.btn-back:hover,.btn-update:hover{filter:brightness(.98);transform:translateY(-1px)}
.form-group>div[style*="display:grid"]{grid-template-columns:repeat(3,minmax(0,1fr))!important;gap:12px!important;padding:15px!important;background:#f8fafc!important;border:1px solid var(--erp-line)!important;border-radius:11px!important}
.form-group>div[style*="display:grid"] label{display:flex;align-items:center;gap:8px;margin:0;padding:9px 10px;background:#fff;border:1px solid #e5eaf1;border-radius:8px;font-size:11px;line-height:1.35}
.form-group>div[style*="display:grid"] input[type=checkbox]{width:16px;height:16px;flex:0 0 16px;accent-color:var(--erp-blue)}
@media(max-width:700px){#product-supply-config{grid-template-columns:1fr!important}.page{padding:12px 10px 28px}.card{border-radius:14px}.card h2{font-size:19px;padding:21px 18px 21px 62px}.card h2:before{left:17px}.card form{padding:17px 15px 20px}.row{grid-template-columns:1fr;gap:0}.image-panel{padding:14px}.image-upload-layout{grid-template-columns:1fr}.image-preview{width:100%;max-width:230px;height:210px;margin:0 auto}.form-group>div[style*="display:grid"]{grid-template-columns:1fr!important}.buttons{flex-direction:column-reverse;align-items:stretch}.btn-back,.btn-update{width:100%}}

</style>

<div class="page">

<div class="card">

<h2>Editar producto</h2>

<form action="{{ route('products.update',$product) }}"
      method="POST"
      enctype="multipart/form-data">

@csrf
@method('PUT')

<div class="image-panel">
    <div class="image-panel-head">
        <div>
            <h3>Imagen del producto</h3>
            <p>Sube una fotografía para identificar el producto en el inventario.</p>
        </div>
        <span class="image-format">JPG · PNG · WEBP</span>
    </div>

    <div class="image-upload-layout">
        <div class="image-preview" id="imagePreviewBox">
            @if($product->imagen)
                <img id="imagePreview"
                     src="{{ \Illuminate\Support\Str::startsWith($product->imagen, ['http://', 'https://']) ? $product->imagen : \Illuminate\Support\Facades\Storage::disk('public')->url($product->imagen) }}"
                     alt="{{ $product->nombre }}"
                     onerror="this.style.display='none'; document.getElementById('imagePreviewEmpty').style.display='flex';">
                <div id="imagePreviewEmpty" class="image-empty" style="display:none;">
                    <span>📦</span><small>Vista previa no disponible</small>
                </div>
            @else
                <img id="imagePreview" src="" alt="Vista previa" style="display:none;">
                <div id="imagePreviewEmpty" class="image-empty">
                    <span>📦</span><small>Sin imagen registrada</small>
                </div>
            @endif
        </div>

        <div class="image-upload-actions">
            <label for="imagen" class="image-dropzone" id="imageDropzone">
                <span class="upload-icon">↑</span>
                <strong>Seleccionar imagen</strong>
                <span>Haz clic o arrastra un archivo aquí</span>
                <small>Máximo 5 MB</small>
            </label>
            <input type="file" id="imagen" name="imagen" accept="image/jpeg,image/png,image/webp" hidden>

            <div class="image-file-info" id="imageFileInfo">Se conservará la imagen actual si no seleccionas otra.</div>

            <div class="external-image-field" style="margin-top:14px;">
                <label for="imagen_url" style="font-size:12px;color:#334155;font-weight:700;">
                    O utilizar imagen desde una URL externa
                </label>
                <input
                    type="url"
                    id="imagen_url"
                    name="imagen_url"
                    placeholder="https://sitio-web.com/imagen-producto.jpg"
                    value="{{ old('imagen_url') }}"
                    autocomplete="url"
                    style="width:100%;margin-top:6px;padding:11px 12px;border:1px solid #cbd5e1;border-radius:9px;box-sizing:border-box;">
                <small style="display:block;margin-top:6px;color:#64748b;font-size:11px;">
                    Pega la dirección directa de una imagen JPG, PNG o WEBP. La imagen seguirá alojada en el servidor externo.
                </small>
            </div>

            @if($product->imagen)
            <label class="remove-image-option">
                <input type="checkbox" name="eliminar_imagen" value="1" id="eliminarImagen">
                Eliminar imagen actual
            </label>
            @endif
        </div>
    </div>
    <div class="image-error" id="imageError" role="alert" style="display:none;"></div>
</div>

<div class="row">

<div class="form-group">
<label>SKU</label>
<input type="text"
       name="sku"
       value="{{ $product->sku }}">
</div>

<div class="form-group">
<label>Código de Barras</label>
<input type="text"
       name="barcode"
       value="{{ $product->barcode }}">
</div>

<div class="form-group">
    <label class="form-label">Código de Caja</label>
    <input
        type="text"
        class="form-control"
        name="box_barcode"
        value="{{ old('box_barcode', $product->box_barcode ?? '') }}">
</div>

<div class="form-group">
<label>Nombre</label>
<input type="text"
       name="nombre"
       value="{{ $product->nombre }}">
</div>

<div class="form-group">
<label>Marca</label>
<input type="text"
       name="marca"
       value="{{ $product->marca }}">
</div>

<div class="form-group">

    <label>Categoría</label>

    <select name="category_id" required>

        <option value="">
            Seleccionar Categoría
        </option>

        @foreach($categories as $category)

            <option
                value="{{ $category->id }}"
                {{ $product->category_id == $category->id ? 'selected' : '' }}>

                {{ $category->nombre }}

            </option>

        @endforeach

    </select>

</div>

<div class="form-group">
<label>Cantidad por Caja</label>
<input type="number"
       name="cantidad_por_caja"
       value="{{ $product->cantidad_por_caja }}">
</div>

<div style="margin-bottom:15px;">

    <label>Peso (gramos)</label>

    <input
        type="number"
        name="peso"
        value="{{ old('peso', $product->peso ?? '') }}"
        placeholder="Ej: 425"
        style="
            width:100%;
            padding:10px;
            border:1px solid #ddd;
            border-radius:8px;
        ">

</div>

<div class="form-group">
<label>Lote</label>
<input type="text"
       name="lote"
       value="{{ $product->lote }}">
</div>

<div class="form-group">
<label>Rotación</label>

<select name="rotacion">

<option value="MUY_ALTA"
{{ $product->rotacion=='MUY_ALTA' ? 'selected' : '' }}>
MUY ALTA
</option>

<option value="ALTA"
{{ $product->rotacion=='ALTA' ? 'selected' : '' }}>
ALTA
</option>

<option value="MEDIA"
{{ $product->rotacion=='MEDIA' ? 'selected' : '' }}>
MEDIA
</option>

<option value="BAJA"
{{ $product->rotacion=='BAJA' ? 'selected' : '' }}>
BAJA
</option>

</select>

</div>

<div class="form-group">
<label>Fecha Producción</label>
<input type="date"
       name="fecha_produccion"
       value="{{ $product->fecha_produccion }}">
</div>

<div class="form-group">
<label>Fecha Vencimiento</label>
<input type="date"
       name="fecha_vencimiento"
       value="{{ $product->fecha_vencimiento }}">
</div>

<div class="form-group">
<label>Stock</label>
<input type="number"
       step="0.01"
       name="stock"
       value="{{ $product->stock }}">
</div>

<div class="form-group">
<label>Stock Mínimo</label>
<input type="number"
       step="0.01"
       name="stock_minimo"
       value="{{ $product->stock_minimo }}">
</div>

</div>

<div class="form-group" style="margin:8px 0 22px; padding:18px; background:#f8fafc; border:1px solid #dbe5f0; border-radius:12px;">
    <h3 style="margin:0 0 5px; color:#173b65; font-size:16px;">Tarifas comerciales</h3>
    <p style="margin:0 0 14px; color:#64748b; font-size:12px;">Precios unitarios sin IGV. El impuesto se calculará posteriormente en la orden.</p>
    <div class="row">
        <div class="form-group">
            <label for="precio_mayorista">Precio mayorista (S/)</label>
            <input type="number" id="precio_mayorista" name="precio_mayorista" min="0" step="0.01" value="{{ old('precio_mayorista', $product->precio_mayorista) }}" placeholder="0.00">
            @error('precio_mayorista')<small style="color:#b91c1c">{{ $message }}</small>@enderror
        </div>
        <div class="form-group">
            <label for="precio_minorista">Precio minorista (S/)</label>
            <input type="number" id="precio_minorista" name="precio_minorista" min="0" step="0.01" value="{{ old('precio_minorista', $product->precio_minorista) }}" placeholder="0.00">
            @error('precio_minorista')<small style="color:#b91c1c">{{ $message }}</small>@enderror
        </div>
        <div class="form-group">
            <label for="precio_supermercado">Precio supermercado (S/)</label>
            <input type="number" id="precio_supermercado" name="precio_supermercado" min="0" step="0.01" value="{{ old('precio_supermercado', $product->precio_supermercado) }}" placeholder="0.00">
            @error('precio_supermercado')<small style="color:#b91c1c">{{ $message }}</small>@enderror
        </div>
    </div>
</div>

<div class="form-group" style="grid-column:1 / -1; margin:8px 0 20px; padding:18px; background:#f0f7ff; border:1px solid #cfe1f5; border-radius:12px;">
    <h3 style="margin:0 0 5px; color:#173b65; font-size:16px;">Tiempos estándar de armado</h3>
    <p style="margin:0 0 14px; color:#64748b; font-size:12px;">Registra el tiempo real medido para preparar una caja completa. Ingresa segundos; deja vacío si aún está pendiente de medición.</p>
    <div class="row">
        <div class="form-group">
            <label for="tiempo_armado_caja_local">Pedido local (segundos por caja)</label>
            <input type="number" id="tiempo_armado_caja_local" name="tiempo_armado_caja_local" min="1" step="1" value="{{ old('tiempo_armado_caja_local', $product->tiempo_armado_caja_local ?? '') }}" placeholder="Pendiente de medición">
            @error('tiempo_armado_caja_local')<small style="color:#b91c1c">{{ $message }}</small>@enderror
        </div>
        <div class="form-group">
            <label for="tiempo_armado_caja_supermercado">Supermercado (segundos por caja)</label>
            <input type="number" id="tiempo_armado_caja_supermercado" name="tiempo_armado_caja_supermercado" min="1" step="1" value="{{ old('tiempo_armado_caja_supermercado', $product->tiempo_armado_caja_supermercado ?? '') }}" placeholder="Pendiente de medición">
            @error('tiempo_armado_caja_supermercado')<small style="color:#b91c1c">{{ $message }}</small>@enderror
        </div>
    </div>
</div>


{{-- CONFIGURACIÓN DE SUMINISTROS PARA GUÍAS DE SALIDA POR OP --}}
@php
    $singleTypes = [
        'STICKER' => ['title' => 'Sticker', 'description' => 'Sticker utilizado por cada unidad, si corresponde.'],
        'PRECINTO' => ['title' => 'Precinto', 'description' => 'Precinto utilizado por cada unidad, si corresponde.'],
        'CAJA' => ['title' => 'Caja', 'description' => 'La caja solo se considerará cuando actives esta opción.'],
    ];
    $boxConfiguration = $singleSupplyConfigurations['CAJA'] ?? null;
    $useBoxes = old('usar_cajas', $boxConfiguration !== null);
    $oldLabels = old('suministros.LABEL');
    $labelRows = is_array($oldLabels) ? $oldLabels : $labelConfigurations->map(fn($c) => [
        'material_id' => $c->material_id,
        'consumo_por_unidad' => $c->consumo_por_unidad,
        '_configuration_id' => $c->id,
    ])->all();
    if (empty($labelRows)) $labelRows = [['material_id' => '', 'consumo_por_unidad' => '']];
@endphp

<div class="form-group" id="product-supply-config" data-search-url="{{ route('supply-orders.materials') }}" style="grid-column:1 / -1; margin:8px 0 22px; padding:20px; background:#f8fafc; border:1px solid #dbe5f0; border-radius:12px;">
    <h3 style="margin:0 0 6px; color:#173b65; font-size:16px;">Suministros por unidad de producto</h3>
    <p style="margin:0 0 16px; color:#64748b; font-size:12px; line-height:1.5;">Puedes configurar varias etiquetas. Cada una conserva su propio material, consumo y stock. Esta configuración no descuenta existencias.</p>

    <div style="padding:15px;background:#fff;border:1px solid #bfdbfe;border-radius:12px;margin-bottom:14px;">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:12px;">
            <div><h4 style="margin:0;color:#1e3a5f;font-size:15px;">Etiquetas</h4><small style="color:#64748b;">Agrega todas las etiquetas que utiliza este producto.</small></div>
            <button type="button" id="add-product-label" class="btn-update" style="border:0;cursor:pointer;padding:9px 15px;border-radius:999px;background:#2563eb;color:#fff;font-weight:700;">＋ Agregar etiqueta</button>
        </div>
        <div id="product-label-rows" style="display:grid;gap:12px;">
            @foreach($labelRows as $index => $row)
                @php
                    $savedLabel = isset($row['_configuration_id']) ? ($selectedSupplyMaterials['LABEL'][$row['_configuration_id']] ?? null) : null;
                    $oldLabelId = $row['material_id'] ?? '';
                @endphp
                <div class="product-label-row" style="display:grid;grid-template-columns:minmax(0,2fr) minmax(150px,1fr) auto;gap:10px;align-items:end;padding:12px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;">
                    <div>
                        <label style="display:block;margin-bottom:5px;font-size:12px;font-weight:700;color:#334155;">Etiqueta / material</label>
                        <input type="search" class="supply-search" data-type="LABEL" placeholder="Buscar etiqueta..." autocomplete="off" style="width:100%;box-sizing:border-box;padding:10px;border:1px solid #cbd5e1;border-radius:8px;margin-bottom:6px;">
                        <select name="suministros[LABEL][{{ $index }}][material_id]" class="supply-select" data-type="LABEL" style="width:100%;box-sizing:border-box;padding:10px;border:1px solid #cbd5e1;border-radius:8px;">
                            <option value="">Selecciona una etiqueta</option>
                            @if($savedLabel && (string)$savedLabel['id'] === (string)$oldLabelId)
                                <option value="{{ $savedLabel['id'] }}" selected>{{ $savedLabel['nombre'] }}{{ !empty($savedLabel['detalle']) ? ' · '.$savedLabel['detalle'] : '' }}</option>
                            @elseif($oldLabelId)
                                <option value="{{ $oldLabelId }}" selected>Etiqueta seleccionada (#{{ $oldLabelId }})</option>
                            @endif
                        </select>
                    </div>
                    <div>
                        <label style="display:block;margin-bottom:5px;font-size:12px;font-weight:700;color:#334155;">Consumo por unidad</label>
                        <input type="number" name="suministros[LABEL][{{ $index }}][consumo_por_unidad]" min="0.0001" step="0.0001" value="{{ $row['consumo_por_unidad'] ?? '' }}" placeholder="Ej. 1" style="width:100%;box-sizing:border-box;padding:10px;border:1px solid #cbd5e1;border-radius:8px;">
                    </div>
                    <button type="button" class="remove-product-label" title="Quitar etiqueta" style="border:0;border-radius:999px;background:#fee2e2;color:#b91c1c;padding:10px 13px;font-weight:700;cursor:pointer;">✕</button>
                </div>
            @endforeach
        </div>
    </div>

    <div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px;" id="product-single-supplies">
        @foreach($singleTypes as $tipo => $meta)
            @if($tipo !== 'CAJA' || $useBoxes)
                <div class="supply-config-card" data-supply-type="{{ $tipo }}" style="padding:15px;background:#fff;border:1px solid #e2e8f0;border-radius:10px;min-width:0;">
            @else
                <div class="supply-config-card" data-supply-type="{{ $tipo }}" style="padding:15px;background:#fff;border:1px solid #e2e8f0;border-radius:10px;min-width:0;display:none;">
            @endif
                @php $configuration = $singleSupplyConfigurations[$tipo] ?? null; $savedMaterial = $selectedSupplyMaterials[$tipo] ?? null; @endphp
                <h4 style="margin:0 0 5px;color:#1e3a5f;font-size:14px;">{{ $meta['title'] }}</h4>
                <p style="margin:0 0 12px;color:#64748b;font-size:11px;">{{ $meta['description'] }}</p>
                <label style="display:block;margin-bottom:5px;font-size:12px;font-weight:700;color:#334155;">Buscar suministro</label>
                <input type="search" class="supply-search" data-type="{{ $tipo }}" placeholder="Escribe para buscar..." autocomplete="off" style="width:100%;box-sizing:border-box;padding:10px;border:1px solid #cbd5e1;border-radius:8px;">
                <label style="display:block;margin:10px 0 5px;font-size:12px;font-weight:700;color:#334155;">Suministro seleccionado</label>
                <select name="suministros[{{ $tipo }}][material_id]" class="supply-select" data-type="{{ $tipo }}" style="width:100%;box-sizing:border-box;padding:10px;border:1px solid #cbd5e1;border-radius:8px;">
                    <option value="">Sin configurar</option>
                    @if($savedMaterial)<option value="{{ $savedMaterial['id'] }}" selected>{{ $savedMaterial['nombre'] }}{{ !empty($savedMaterial['detalle']) ? ' · '.$savedMaterial['detalle'] : '' }}</option>@endif
                </select>
                <label style="display:block;margin:10px 0 5px;font-size:12px;font-weight:700;color:#334155;">Consumo por unidad terminada</label>
                <input type="number" name="suministros[{{ $tipo }}][consumo_por_unidad]" min="0.0001" step="0.0001" value="{{ old("suministros.{$tipo}.consumo_por_unidad", $configuration->consumo_por_unidad ?? '') }}" placeholder="Ej. 1" style="width:100%;box-sizing:border-box;padding:10px;border:1px solid #cbd5e1;border-radius:8px;">
            </div>
        @endforeach
    </div>

    <div style="margin-top:15px;padding:13px;background:#eff6ff;border:1px solid #bfdbfe;border-radius:9px;">
        <label for="usar_cajas" style="display:flex;align-items:center;gap:9px;color:#1e3a5f;font-weight:700;font-size:13px;cursor:pointer;">
            <input type="checkbox" id="usar_cajas" name="usar_cajas" value="1" {{ $useBoxes ? 'checked' : '' }} style="width:17px;height:17px;accent-color:#2563eb;"> Usar cajas para este producto
        </label>
        <small style="display:block;margin:6px 0 0 26px;color:#64748b;font-size:11px;">Si no se activa, no se calculará ni descontará caja en la guía.</small>
    </div>
</div>

<div class="form-group">
<label>Descripción</label>

<textarea name="descripcion">{{ $product->descripcion }}</textarea>
</div>

@php
$advertencias = explode(',', $product->advertencias ?? '');
@endphp

<div class="form-group">

<label>⚠ Advertencias Nutricionales</label>

<div style="
display:grid;
grid-template-columns:repeat(3,1fr);
gap:10px;
padding:12px;
background:#f8fafc;
border:1px solid #ddd;
border-radius:8px;
">

<label>

<input type="checkbox"
name="advertencias[]"
value="AZUCAR"
{{ in_array('AZUCAR',$advertencias) ? 'checked' : '' }}>

Alto en Azúcar

</label>

<label>

<input type="checkbox"
name="advertencias[]"
value="SODIO"
{{ in_array('SODIO',$advertencias) ? 'checked' : '' }}>

Alto en Sodio

</label>

<label>

<input type="checkbox"
name="advertencias[]"
value="GRASAS"
{{ in_array('GRASAS',$advertencias) ? 'checked' : '' }}>

Alto en Grasas Saturadas

</label>

</div>

</div>
    


<div class="buttons">

<a href="{{ route('products.index') }}"
   class="btn-back">
   Volver
</a>

<button type="submit"
        class="btn-update">
    Actualizar Producto
</button>

</div>

</form>

</div>

</div>


<script>
document.addEventListener('DOMContentLoaded', function () {
    const input = document.getElementById('imagen');
    const preview = document.getElementById('imagePreview');
    const empty = document.getElementById('imagePreviewEmpty');
    const info = document.getElementById('imageFileInfo');
    const error = document.getElementById('imageError');
    const dropzone = document.getElementById('imageDropzone');
    const remove = document.getElementById('eliminarImagen');
    if (!input || !preview || !empty) return;

    let currentObjectUrl = null;
    function showFile(file) {
        error.style.display = 'none';
        if (!file) return;
        const allowed = ['image/jpeg', 'image/png', 'image/webp'];
        if (!allowed.includes(file.type)) {
            input.value = '';
            error.textContent = 'Formato no válido. Usa JPG, PNG o WEBP.';
            error.style.display = 'block';
            return;
        }
        if (file.size > 5 * 1024 * 1024) {
            input.value = '';
            error.textContent = 'La imagen supera el límite de 5 MB.';
            error.style.display = 'block';
            return;
        }
        if (currentObjectUrl) URL.revokeObjectURL(currentObjectUrl);
        currentObjectUrl = URL.createObjectURL(file);
        preview.src = currentObjectUrl;
        preview.style.display = 'block';
        empty.style.display = 'none';
        info.textContent = file.name + ' · ' + (file.size / 1024 / 1024).toFixed(2) + ' MB';
        if (remove) remove.checked = false;
    }
    const urlInput = document.getElementById('imagen_url');

    input.addEventListener('change', () => {
        if (input.files.length && urlInput) urlInput.value = '';
        showFile(input.files[0]);
    });

    if (urlInput) {
        let urlPreviewTimer = null;
        urlInput.addEventListener('input', function () {
            if (input.files.length) input.value = '';
            if (currentObjectUrl) {
                URL.revokeObjectURL(currentObjectUrl);
                currentObjectUrl = null;
            }

            const url = this.value.trim();
            if (!url) return;
            if (remove) remove.checked = false;

            try {
                const parsed = new URL(url);
                if (!['http:', 'https:'].includes(parsed.protocol)) throw new Error('invalid');
            } catch (_) {
                error.textContent = 'Introduce una URL válida que comience con https:// o http://.';
                error.style.display = 'block';
                return;
            }

            error.style.display = 'none';
            preview.onload = () => {
                preview.style.display = 'block';
                empty.style.display = 'none';
                info.textContent = 'Imagen externa: ' + url;
            };
            preview.onerror = () => {
                preview.style.display = 'none';
                empty.style.display = 'flex';
                error.textContent = 'No se pudo cargar la imagen. Comprueba la URL o si el sitio permite mostrar imágenes externas.';
                error.style.display = 'block';
            };
            preview.src = url;
        });
    }

    if (remove) {
        remove.addEventListener('change', function () {
            if (this.checked && !input.files.length) {
                preview.style.display = 'none';
                empty.style.display = 'flex';
                info.textContent = 'La imagen se eliminará al guardar los cambios.';
            } else if (!this.checked && !input.files.length) {
                preview.style.display = preview.src ? 'block' : 'none';
                empty.style.display = preview.src ? 'none' : 'flex';
                info.textContent = 'Se conservará la imagen actual si no seleccionas otra.';
            }
        });
    }
    if (dropzone) {
        ['dragenter','dragover'].forEach(evt => dropzone.addEventListener(evt, e => {
            e.preventDefault(); dropzone.classList.add('dragover');
        }));
        ['dragleave','drop'].forEach(evt => dropzone.addEventListener(evt, e => {
            e.preventDefault(); dropzone.classList.remove('dragover');
        }));
        dropzone.addEventListener('drop', e => {
            const file = e.dataTransfer.files && e.dataTransfer.files[0];
            if (!file) return;
            const transfer = new DataTransfer();
            transfer.items.add(file);
            input.files = transfer.files;
            showFile(file);
        });
    }
});
</script>


<script>
document.addEventListener('DOMContentLoaded', function () {
    const root = document.getElementById('product-supply-config');
    const searchUrl = root ? root.dataset.searchUrl : null;
    const rows = document.getElementById('product-label-rows');
    const addButton = document.getElementById('add-product-label');
    const boxToggle = document.getElementById('usar_cajas');
    const boxCard = root?.querySelector('[data-supply-type="CAJA"]');
    let labelIndex = rows ? rows.querySelectorAll('.product-label-row').length : 0;

    const searchMaterials = async (input) => {
        if (!root || !input) return;
        const card = input.closest('.product-label-row') || input.closest('.supply-config-card');
        const select = card?.querySelector('.supply-select');
        if (!select) return;
        const type = input.dataset.type;
        const url = new URL(searchUrl, window.location.origin);
        if (input.value.trim()) url.searchParams.set('search', input.value.trim());
        try {
            const response = await fetch(url.toString(), {headers:{'Accept':'application/json'},credentials:'same-origin'});
            if (!response.ok) throw new Error('No se pudo consultar el catálogo.');
            const payload = await response.json();
            const materials = (payload.data || []).filter(item => item.tipo === type);
            const currentValue = select.value;
            const currentText = select.selectedOptions[0]?.textContent || '';
            select.innerHTML = '<option value="">' + (type === 'LABEL' ? 'Selecciona una etiqueta' : 'Sin configurar') + '</option>';
            materials.forEach(item => {
                const option = document.createElement('option');
                option.value = item.id;
                option.textContent = item.nombre + (item.detalle ? ' · ' + item.detalle : '') + ' · Stock: ' + item.stock;
                select.appendChild(option);
            });
            if (currentValue && !materials.some(item => String(item.id) === currentValue)) {
                const preserved = document.createElement('option');
                preserved.value = currentValue; preserved.textContent = currentText || ('Material #' + currentValue);
                select.appendChild(preserved);
            }
            select.value = currentValue;
        } catch (error) { console.error(error); }
    };

    root?.addEventListener('input', e => {
        if (e.target.matches('.supply-search')) {
            clearTimeout(e.target._supplyTimer);
            e.target._supplyTimer = setTimeout(() => searchMaterials(e.target), 250);
        }
    });

    const bindRemove = row => row.querySelector('.remove-product-label')?.addEventListener('click', () => {
        if (rows.querySelectorAll('.product-label-row').length > 1) row.remove();
        else {
            row.querySelector('select').value = '';
            row.querySelector('input[type="number"]').value = '';
        }
    });
    rows?.querySelectorAll('.product-label-row').forEach(bindRemove);

    addButton?.addEventListener('click', () => {
        const index = labelIndex++;
        const row = document.createElement('div');
        row.className = 'product-label-row';
        row.style.cssText = 'display:grid;grid-template-columns:minmax(0,2fr) minmax(150px,1fr) auto;gap:10px;align-items:end;padding:12px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;';
        row.innerHTML = `<div><label style="display:block;margin-bottom:5px;font-size:12px;font-weight:700;color:#334155;">Etiqueta / material</label><input type="search" class="supply-search" data-type="LABEL" placeholder="Buscar etiqueta..." autocomplete="off" style="width:100%;box-sizing:border-box;padding:10px;border:1px solid #cbd5e1;border-radius:8px;margin-bottom:6px;"><select name="suministros[LABEL][${index}][material_id]" class="supply-select" data-type="LABEL" style="width:100%;box-sizing:border-box;padding:10px;border:1px solid #cbd5e1;border-radius:8px;"><option value="">Selecciona una etiqueta</option></select></div><div><label style="display:block;margin-bottom:5px;font-size:12px;font-weight:700;color:#334155;">Consumo por unidad</label><input type="number" name="suministros[LABEL][${index}][consumo_por_unidad]" min="0.0001" step="0.0001" placeholder="Ej. 1" style="width:100%;box-sizing:border-box;padding:10px;border:1px solid #cbd5e1;border-radius:8px;"></div><button type="button" class="remove-product-label" style="border:0;border-radius:999px;background:#fee2e2;color:#b91c1c;padding:10px 13px;font-weight:700;cursor:pointer;">✕</button>`;
        rows.appendChild(row); bindRemove(row);
    });

    if (boxToggle && boxCard) {
        const toggleBox = () => boxCard.style.display = boxToggle.checked ? 'block' : 'none';
        boxToggle.addEventListener('change', toggleBox); toggleBox();
    }
});
</script>

@endsection
