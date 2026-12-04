@extends('layouts.app')
@section('content')

<style>
.sr-page{background:#f3f6fb;min-height:calc(100vh - 65px);padding:24px;color:#172338}
.sr-wrap{max-width:1450px;margin:0 auto}
.sr-page h1{font-size:26px;font-weight:850;letter-spacing:-.04em;color:#14243b;margin:4px 0 18px}
.sr-page .card{border:1px solid #e2e8f0;border-radius:16px;box-shadow:0 5px 20px #14243b08;overflow:hidden;margin-bottom:16px}
.sr-page .card-body{padding:20px}.sr-page .card-header{background:#fff;border-bottom:1px solid #edf1f6;padding:17px 20px}
.sr-page .card-footer{background:#fbfcfe;border-top:1px solid #edf1f6;padding:16px 20px}
.sr-page .form-label{font-size:10px;font-weight:800;color:#52627a;margin-bottom:7px}
.sr-page .form-control,.sr-page .form-select{min-height:42px;border:1px solid #d8e1ed;border-radius:10px;padding:9px 12px;font-size:12px;color:#172338;box-shadow:none}
.sr-page .form-control:focus,.sr-page .form-select:focus{border-color:#60a5fa;box-shadow:0 0 0 3px #dbeafe}
.sr-page .btn{border-radius:10px;padding:10px 15px;font-size:12px;font-weight:800}
.sr-page .btn-primary{background:#2563eb;border-color:#2563eb}.sr-page .btn-outline-secondary{border-color:#d8e1ed;color:#334155}
.sr-page .alert{border-radius:11px;font-size:12px;padding:13px 16px}
.sr-page .item-row{background:#f8fafc;border:1px solid #e6edf5;border-radius:13px;padding:14px;margin:0 0 12px}
.sr-page .remove-item{height:40px;min-width:40px;padding:5px;font-size:20px}
.sr-page .text-muted{color:#718096!important}
@media(max-width:767px){.sr-page{padding:12px}.sr-page .card-body{padding:14px}.sr-page .item-row{padding:12px}.sr-page h1{font-size:22px}.sr-page .card-footer{gap:12px;align-items:flex-start!important;flex-direction:column}}
</style>

<div class="sr-page"><div class="sr-wrap">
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
</div></div>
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
