@extends('layouts.app')

@section('content')

<style>

.page{
    padding:30px;
}

.card{
    background:white;
    max-width:900px;
    margin:auto;
    padding:25px;
    border-radius:12px;
    box-shadow:0 3px 15px rgba(0,0,0,.1);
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

input,select,textarea{
    width:100%;
    padding:10px;
    border:1px solid #ccc;
    border-radius:6px;
    box-sizing:border-box;
}

.btn-save{
    background:#16a34a;
    color:white;
    border:none;
    padding:12px 20px;
    border-radius:6px;
    cursor:pointer;
}

</style>

<div class="page">

<div class="card">

<h2>📦 Nuevo Producto</h2>

<form action="{{ route('products.store') }}"
      method="POST"
      enctype="multipart/form-data">

@csrf

<div class="row">

<div class="form-group">
<label>SKU</label>
<input type="text" name="sku">
</div>

<div class="form-group">
<label>Código de Barras</label>
<input type="text" name="barcode">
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
<input type="text" name="nombre">
</div>

<div class="form-group">
<label>Marca</label>
<input type="text" name="marca">
</div>

<div class="form-group">

    <label>Categoría</label>

    <select name="category_id" required>

        <option value="">
            Seleccionar Categoría
        </option>

        @foreach($categories as $category)

            <option value="{{ $category->id }}">

                {{ $category->nombre }}

            </option>

        @endforeach

    </select>

</div>

<div class="form-group">
<label>Cantidad por Caja</label>
<input type="number" name="cantidad_por_caja">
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
<input type="text" name="lote">
</div>

<div class="form-group">
<label>Rotación</label>
<select name="rotacion">
<option>MUY_ALTA</option>
<option>ALTA</option>
<option>MEDIA</option>
<option>BAJA</option>
</select>
</div>

<div class="form-group">
<label>Fecha Producción</label>
<input type="date" name="fecha_produccion">
</div>

<div class="form-group">
<label>Fecha Vencimiento</label>
<input type="date" name="fecha_vencimiento">
</div>

<div class="form-group">
<label>Stock</label>
<input type="number" step="0.01" name="stock">
</div>

<div class="form-group">
<label>Stock Mínimo</label>
<input type="number" step="0.01" name="stock_minimo">
</div>

</div>

<div class="form-group" style="grid-column:1 / -1; margin:8px 0 18px; padding:18px; background:#f8fafc; border:1px solid #dbe5f0; border-radius:12px;">
    <h3 style="margin:0 0 5px; color:#173b65; font-size:16px;">Tarifas comerciales</h3>
    <p style="margin:0 0 14px; color:#64748b; font-size:12px;">Ingresa los precios unitarios del producto sin IGV. El impuesto se calculará posteriormente en la orden.</p>
    <div class="row">
        <div class="form-group">
            <label for="precio_mayorista">Precio mayorista (S/)</label>
            <input type="number" id="precio_mayorista" name="precio_mayorista" min="0" step="0.01" value="{{ old('precio_mayorista') }}" placeholder="0.00">
            @error('precio_mayorista')<small style="color:#b91c1c">{{ $message }}</small>@enderror
        </div>
        <div class="form-group">
            <label for="precio_minorista">Precio minorista (S/)</label>
            <input type="number" id="precio_minorista" name="precio_minorista" min="0" step="0.01" value="{{ old('precio_minorista') }}" placeholder="0.00">
            @error('precio_minorista')<small style="color:#b91c1c">{{ $message }}</small>@enderror
        </div>
        <div class="form-group">
            <label for="precio_supermercado">Precio supermercado (S/)</label>
            <input type="number" id="precio_supermercado" name="precio_supermercado" min="0" step="0.01" value="{{ old('precio_supermercado') }}" placeholder="0.00">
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

<div class="form-group">
<label>Descripción</label>
<textarea name="descripcion"></textarea>
</div>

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
       value="AZUCAR">
 Alto en Azúcar
</label>

<label>
<input type="checkbox"
       name="advertencias[]"
       value="SODIO">
 Alto en Sodio
</label>

<label>
<input type="checkbox"
       name="advertencias[]"
       value="GRASAS">
 Alto en Grasas Saturadas
</label>

</div>

</div>
    
<div class="form-group">
<label>Imagen</label>
<input type="file" name="imagen">
</div>

<button type="submit" class="btn-save">
Guardar Producto
</button>

</form>

</div>

</div>

@endsection
