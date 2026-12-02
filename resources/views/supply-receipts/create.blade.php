@extends('layouts.app')
@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between mb-3"><h1 class="h3">Crear guía de ingreso</h1><a href="{{ route('supply-receipts.index') }}" class="btn btn-outline-secondary">Volver</a></div>
    @if($errors->any()) <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div> @endif
    <form method="POST" action="{{ route('supply-receipts.store') }}">@csrf
    <div class="card mb-3"><div class="card-body row g-3">
        <div class="col-md-3"><label class="form-label">Tipo de guía</label><select name="tipo" id="tipo" class="form-select" required><option value="COMPRA">Compra</option><option value="AJUSTE">Ajuste de stock</option><option value="DEVOLUCION">Devolución de planta</option></select></div>
        <div class="col-md-3"><label class="form-label">Fecha</label><input type="date" name="fecha" class="form-control" value="{{ old('fecha',date('Y-m-d')) }}" required></div>
        <div class="col-md-3" id="supplier-wrap"><label class="form-label">Proveedor (obligatorio en compra)</label><select name="supplier_id" class="form-select"><option value="">Seleccionar proveedor</option>@foreach($suppliers as $supplier)<option value="{{ $supplier->id }}">{{ $supplier->razon_social }}{{ $supplier->ruc ? ' · '.$supplier->ruc : '' }}</option>@endforeach</select></div>
        <div class="col-md-3"><label class="form-label">Tipo documento</label><select name="tipo_documento" class="form-select"><option value="">—</option><option>FACTURA</option><option>BOLETA</option><option>GUIA</option><option>OTRO</option></select></div>
        <div class="col-md-3"><label class="form-label">N.º documento</label><input name="numero_documento" class="form-control"></div>
        <div class="col-md-9"><label class="form-label">Motivo / observación</label><input name="motivo" class="form-control" placeholder="Motivo del ajuste o devolución, si corresponde"></div>
    </div></div>
    <div class="card"><div class="card-header d-flex justify-content-between align-items-center"><strong>Detalle de suministros</strong><button type="button" class="btn btn-sm btn-outline-primary" id="add-item">Agregar línea</button></div>
    <div class="card-body" id="items">
        <div class="row g-2 align-items-end item-row mb-3">
            <div class="col-md-2"><label class="form-label">Tipo</label><select name="items[0][tipo_material]" class="form-select material-type"><option value="LABEL">Etiqueta</option><option value="STICKER">Sticker</option><option value="CAJA">Caja</option><option value="PRECINTO">Precinto</option></select></div>
            <div class="col-md-3"><label class="form-label">Suministro</label><select name="items[0][material_id]" class="form-select material-id" required><option value="">Seleccionar</option>@foreach($materials as $type=>$list)@foreach($list as $m)<option data-type="{{ $type }}" value="{{ $m->id }}">{{ $type }} · {{ $m->nombre }}</option>@endforeach @endforeach</select></div>
            <div class="col-md-1"><label class="form-label">Cantidad</label><input name="items[0][cantidad]" type="number" min="0.01" step="0.01" class="form-control" required></div>
            <div class="col-md-2 movement-wrap d-none"><label class="form-label">Movimiento</label><select name="items[0][tipo_movimiento]" class="form-select"><option value="ENTRADA">Entrada</option><option value="SALIDA">Salida</option></select></div>
            <div class="col-md-2 cost-wrap"><label class="form-label">Costo unitario (S/)</label><input name="items[0][costo_unitario]" type="number" min="0" step="0.0001" class="form-control"></div>
            <div class="col-md-2 dispatch-wrap d-none"><label class="form-label">Detalle despacho</label><select name="items[0][supply_dispatch_item_id]" class="form-select"><option value="">Elegir despacho</option>@foreach($dispatchItems as $di)<option value="{{ $di->id }}">{{ $di->supplyDispatch->numero_salida ?? 'Salida' }} · {{ $di->supplyOrderItem->tipo_material ?? '' }} #{{ $di->supplyOrderItem->material_id ?? '' }} · {{ $di->cantidad }}</option>@endforeach</select></div>
            <div class="col-1"><button type="button" class="btn btn-outline-danger remove-item">×</button></div>
        </div>
    </div>
    <div class="card-footer d-flex justify-content-between"><small class="text-muted">La guía se guardará como borrador. El stock cambia recién al confirmarla.</small><button class="btn btn-primary">Guardar borrador</button></div></div>
    </form>
</div>
<script>
(function(){
 let idx=1;
 const types=document.getElementById('tipo'), container=document.getElementById('items');
 function updateRow(row){
   const type=types.value, movement=row.querySelector('.movement-wrap'), cost=row.querySelector('.cost-wrap'), dispatch=row.querySelector('.dispatch-wrap');
   movement.classList.toggle('d-none',type!=='AJUSTE'); cost.classList.toggle('d-none',type!=='COMPRA'); dispatch.classList.toggle('d-none',type!=='DEVOLUCION');
   const select=row.querySelector('.material-id'), chosen=select.value;
   [...select.options].forEach(o=>{if(o.dataset.type)o.hidden=o.dataset.type!==row.querySelector('.material-type').value;});
   if(chosen && select.selectedOptions[0]?.hidden) select.value='';
 }
 function bind(row){
   row.querySelector('.material-type').addEventListener('change',()=>{row.querySelector('.material-id').value='';updateRow(row);});
   row.querySelector('.remove-item').addEventListener('click',()=>{if(container.querySelectorAll('.item-row').length>1)row.remove();});
   updateRow(row);
 }
 bind(container.querySelector('.item-row'));
 types.addEventListener('change',()=>container.querySelectorAll('.item-row').forEach(updateRow));
 document.getElementById('add-item').addEventListener('click',()=>{
   const original=container.querySelector('.item-row'), clone=original.cloneNode(true);
   clone.querySelectorAll('input').forEach(x=>x.value=''); clone.querySelectorAll('select').forEach(x=>x.selectedIndex=0);
   clone.querySelectorAll('[name]').forEach(x=>x.name=x.name.replace(/items\\[0\\]/,'items['+idx+']'));
   idx++; container.appendChild(clone); bind(clone);
 });
})();
</script>
@endsection
