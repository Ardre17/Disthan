@php
    $filterTipo = $filterTipo ?? request('tipo', 'TODOS');
    $filterEstado = $filterEstado ?? request('estado', 'TODOS');
    $search = $search ?? request('search', '');
@endphp
@extends('layouts.app')

@section('title', 'Centro de Control de Suministros | DISTAN ERP')

@section('content')
<style>
:root{--sc-ink:#172b4d;--sc-muted:#718096;--sc-line:#e5ebf3;--sc-blue:#2563eb;--sc-bg:#f5f8fc;--sc-green:#059669;--sc-orange:#d97706;--sc-red:#dc2626}
.sc-wrap{font-family:Inter,system-ui,-apple-system,"Segoe UI",sans-serif;color:var(--sc-ink);max-width:1600px;margin:0 auto}
.sc-crumb{font-size:12px;color:#8492a6;margin:2px 0 14px}.sc-crumb a{color:#5274a6;text-decoration:none}
.sc-head{display:flex;justify-content:space-between;align-items:center;gap:16px;margin-bottom:22px;flex-wrap:wrap}
.sc-brand{display:flex;align-items:center;gap:13px}.sc-mark{width:48px;height:48px;border-radius:14px;background:linear-gradient(135deg,#2478ed,#123d82);display:grid;place-items:center;color:#fff;font-weight:900;font-size:27px;box-shadow:0 8px 20px #2563eb35}
.sc-title{font-size:25px;font-weight:800;margin:0;letter-spacing:-.5px}.sc-sub{font-size:13px;color:var(--sc-muted);margin-top:4px}
.sc-actions{display:flex;gap:9px;flex-wrap:wrap}.sc-btn{border:1px solid var(--sc-line);border-radius:10px;padding:10px 14px;background:white;color:#344761;font-size:13px;font-weight:700;text-decoration:none;cursor:pointer;display:inline-flex;align-items:center;gap:7px}
.sc-btn.primary{background:var(--sc-blue);border-color:var(--sc-blue);color:white;box-shadow:0 5px 12px #2563eb25}.sc-btn:hover{filter:brightness(.97)}
.sc-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:13px;margin-bottom:18px}.sc-kpi{background:#fff;border:1px solid var(--sc-line);border-radius:14px;padding:16px;display:flex;gap:13px;align-items:center;box-shadow:0 3px 12px #1e3a5f08}
.sc-kpi-icon{width:40px;height:40px;border-radius:12px;display:grid;place-items:center;font-size:19px;background:#eaf2ff}.sc-kpi:nth-child(2) .sc-kpi-icon{background:#e7f8f1}.sc-kpi:nth-child(3) .sc-kpi-icon{background:#fff5e5}.sc-kpi:nth-child(4) .sc-kpi-icon{background:#fff0f0}
.sc-kpi small{display:block;color:var(--sc-muted);font-size:11px;font-weight:650}.sc-kpi strong{display:block;font-size:24px;line-height:1.3;margin-top:2px}
.sc-card{background:#fff;border:1px solid var(--sc-line);border-radius:15px;box-shadow:0 3px 14px #1e3a5f08;margin-bottom:18px;overflow:hidden}.sc-card-head{padding:15px 18px;border-bottom:1px solid var(--sc-line);display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap}.sc-card-head h2{font-size:15px;margin:0;font-weight:800}.sc-card-head p{margin:4px 0 0;color:var(--sc-muted);font-size:12px}
.sc-filter{padding:13px 18px;display:flex;gap:9px;align-items:center;flex-wrap:wrap;border-bottom:1px solid var(--sc-line)}.sc-filter input,.sc-filter select,.sc-modal input,.sc-modal select,.sc-modal textarea{border:1px solid #dce4ef;border-radius:9px;padding:9px 11px;font:inherit;font-size:13px;background:#fff;color:var(--sc-ink)}.sc-filter input{min-width:240px;flex:1}
.sc-tabs{display:flex;gap:6px;flex-wrap:wrap}.sc-tab{border:1px solid var(--sc-line);background:#fff;border-radius:8px;padding:8px 11px;font-size:12px;font-weight:700;color:#5c6d84;cursor:pointer}.sc-tab.active{background:#eaf2ff;border-color:#b9d1ff;color:#1d58b7}
.sc-table-wrap{overflow:auto}table.sc-table{width:100%;border-collapse:collapse;min-width:720px} .sc-table th{text-align:left;padding:11px 15px;background:#f8fafd;color:#77869b;font-size:10px;letter-spacing:.55px;text-transform:uppercase;font-weight:800;white-space:nowrap}.sc-table td{padding:12px 15px;border-top:1px solid #edf1f6;font-size:12.5px;vertical-align:middle}.sc-table tbody tr:hover{background:#fafcff}
.sc-type{font-size:10px;font-weight:800;letter-spacing:.35px;padding:5px 8px;border-radius:7px;background:#edf3ff;color:#2459a8}.sc-stock{font-weight:800;font-variant-numeric:tabular-nums}.sc-state{font-size:10px;font-weight:800;padding:5px 8px;border-radius:99px;white-space:nowrap}.sc-state.ok{background:#e8f7ef;color:#087a4e}.sc-state.low{background:#fff4df;color:#a65d00}.sc-state.out{background:#ffeded;color:#b42318}.sc-link{color:#2563eb;text-decoration:none;font-weight:700}
.sc-two{display:grid;grid-template-columns:1.25fr 1fr;gap:18px}.sc-empty{text-align:center;color:#8492a6;padding:26px!important}
.sc-modal{display:none;position:fixed;inset:0;background:#0b1c33a8;z-index:5000;padding:24px;overflow:auto;align-items:flex-start;justify-content:center}.sc-modal.open{display:flex}.sc-modal-box{background:#fff;border-radius:16px;width:min(900px,100%);margin:auto;box-shadow:0 25px 70px #07162b55;overflow:hidden}.sc-modal-head{padding:18px 22px;border-bottom:1px solid var(--sc-line);display:flex;justify-content:space-between;align-items:center}.sc-modal-head h3{margin:0;font-size:18px}.sc-modal-body{padding:20px 22px}.sc-form-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px}.sc-field{display:flex;flex-direction:column;gap:6px}.sc-field label{font-size:11px;font-weight:800;color:#596b83}.sc-field input,.sc-field select,.sc-field textarea{width:100%}.sc-item{border:1px solid var(--sc-line);border-radius:11px;padding:12px;margin-top:12px}.sc-item-head{display:flex;justify-content:space-between;align-items:center;font-weight:800;font-size:12px;margin-bottom:10px}.sc-item-grid{display:grid;grid-template-columns:1.2fr 1.5fr .8fr .8fr;gap:9px}.sc-modal-foot{padding:15px 22px;background:#f8fafd;border-top:1px solid var(--sc-line);display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap}
.sc-alert{padding:11px 14px;border-radius:10px;margin-bottom:14px;font-size:13px;background:#e9f8ef;color:#12643e}.sc-errors{background:#fff0f0;color:#a52222}
@media(max-width:900px){.sc-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}.sc-two{grid-template-columns:1fr}}
@media(max-width:600px){#mainContent{padding:12px!important}.sc-kpis{gap:8px}.sc-kpi{padding:11px;gap:8px}.sc-kpi strong{font-size:20px}.sc-title{font-size:20px}.sc-form-grid,.sc-item-grid{grid-template-columns:1fr 1fr}.sc-modal{padding:10px}.sc-modal-body{padding:14px}}
</style>

<div class="sc-wrap">
    <div class="sc-crumb"><a href="{{ route('dashboard') }}">Operaciones</a> / <strong>Centro de Control de Suministros</strong></div>
    <header class="sc-head">
        <div class="sc-brand">
            <div class="sc-mark">D</div>
            <div><h1 class="sc-title">Centro de Control de Suministros</h1><div class="sc-sub">Inventario consolidado de etiquetas, stickers, cajas y precintos.</div></div>
        </div>
        <div class="sc-actions">
            <a class="sc-btn" href="{{ route('supply-suppliers.index') }}">▤ Proveedores</a>
            <button class="sc-btn" type="button" onclick="scOpenModal()">＋ Crear guía de ingreso</button>
            <a class="sc-btn primary" href="{{ route('supply-orders.index') }}">↗ Abastecimiento a plantas</a>
        </div>
    </header>

    @if(session('success'))<div class="sc-alert">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="sc-alert sc-errors">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif

    <section class="sc-kpis">
        <div class="sc-kpi"><div class="sc-kpi-icon">▦</div><div><small>Tipos de suministros</small><strong>{{ number_format($total) }}</strong></div></div>
        <div class="sc-kpi"><div class="sc-kpi-icon">▣</div><div><small>Stock total</small><strong>{{ number_format($totalStock, 0) }}</strong></div></div>
        <div class="sc-kpi"><div class="sc-kpi-icon">⚠</div><div><small>Stock bajo</small><strong>{{ number_format($stockBajo) }}</strong></div></div>
        <div class="sc-kpi"><div class="sc-kpi-icon">○</div><div><small>Sin stock</small><strong>{{ number_format($agotadas) }}</strong></div></div>
    </section>

    <section class="sc-card">
        <div class="sc-card-head"><div><h2>Inventario de suministros</h2><p>{{ $disponibles }} tipos disponibles · {{ $total }} registrados activos</p></div><span class="sc-state ok">Stock actualizado</span></div>
        <form class="sc-filter" method="GET" action="{{ route('supply-receipts.index') }}">
            <div class="sc-tabs">
                @foreach(['TODOS'=>'Todos','LABEL'=>'Etiquetas','STICKER'=>'Stickers','CAJA'=>'Cajas','PRECINTO'=>'Precintos'] as $key=>$label)
                    <button class="sc-tab {{ $filterTipo === $key ? 'active' : '' }}" type="submit" name="tipo" value="{{ $key }}">{{ $label }}</button>
                @endforeach
            </div>
            <input type="search" name="search" value="{{ $search }}" placeholder="Buscar suministro...">
            <select name="estado" onchange="this.form.submit()">
                <option value="TODOS" {{ $filterEstado==='TODOS'?'selected':'' }}>Todos los estados</option>
                <option value="DISPONIBLE" {{ $filterEstado==='DISPONIBLE'?'selected':'' }}>Disponible</option>
                <option value="STOCK BAJO" {{ $filterEstado==='STOCK BAJO'?'selected':'' }}>Stock bajo</option>
                <option value="AGOTADO" {{ $filterEstado==='AGOTADO'?'selected':'' }}>Agotado</option>
            </select>
            <button class="sc-btn" type="submit">Filtrar</button>
            <a class="sc-btn" href="{{ route('supply-receipts.index') }}">Limpiar</a>
        </form>
        <div class="sc-table-wrap"><table class="sc-table">
            <thead><tr><th>Suministro</th><th>Tipo</th><th>Detalle</th><th>Stock actual</th><th>Stock mínimo</th><th>Estado</th><th></th></tr></thead>
            <tbody>
            @forelse($materials as $material)
                <tr>
                    <td><strong>{{ $material['nombre'] }}</strong></td>
                    <td><span class="sc-type">{{ $material['tipo'] }}</span></td>
                    <td>{{ $material['detalle'] ?: '—' }}</td>
                    <td class="sc-stock">{{ number_format($material['stock'], 2) }}</td>
                    <td>{{ number_format($material['minimo'], 2) }}</td>
                    <td><span class="sc-state {{ $material['estado']==='AGOTADO'?'out':($material['estado']==='STOCK BAJO'?'low':'ok') }}">{{ $material['estado'] }}</span></td>
                    <td><a class="sc-link" href="{{ $material['show_url'] }}">Ver detalle →</a></td>
                </tr>
            @empty
                <tr><td colspan="7" class="sc-empty">No se encontraron suministros con esos filtros.</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </section>

    <div class="sc-two">
        <section class="sc-card" id="sc-history">
            <div class="sc-card-head"><div><h2>Movimientos recientes</h2><p>Historial consolidado de las cuatro familias de suministros</p></div></div>
            <div class="sc-table-wrap"><table class="sc-table">
                <thead><tr><th>Fecha</th><th>Suministro</th><th>Movimiento</th><th>Cantidad</th><th>Saldo</th></tr></thead>
                <tbody>
                @forelse($movimientos as $mov)
                    <tr><td>{{ optional($mov->created_at)->format('d/m/Y H:i') }}</td><td><strong>{{ $mov->material_nombre }}</strong><br><span class="sc-type">{{ $mov->tipo_material }}</span></td><td>{{ $mov->tipo }}<br><small>{{ $mov->motivo }}</small></td><td class="sc-stock">{{ number_format((float)$mov->cantidad,2) }}</td><td>{{ number_format((float)$mov->saldo_post,2) }}</td></tr>
                @empty<tr><td colspan="5" class="sc-empty">Aún no hay movimientos registrados.</td></tr>@endforelse
                </tbody>
            </table></div>
        </section>

        <section class="sc-card">
            <div class="sc-card-head"><div><h2>Guías de ingreso recientes</h2><p>Compras, ajustes y devoluciones</p></div><a class="sc-link" href="{{ route('supply-receipts.create') }}">Ver módulo →</a></div>
            <div class="sc-table-wrap"><table class="sc-table">
                <thead><tr><th>Guía</th><th>Tipo</th><th>Fecha</th><th>Estado</th></tr></thead>
                <tbody>
                @forelse($receipts as $receipt)
                    <tr><td><a class="sc-link" href="{{ route('supply-receipts.show',$receipt) }}">{{ $receipt->numero }}</a></td><td>{{ $receipt->tipo }}</td><td>{{ optional($receipt->fecha)->format('d/m/Y') }}</td><td><span class="sc-state {{ $receipt->estado==='CONFIRMADA'?'ok':($receipt->estado==='ANULADA'?'out':'low') }}">{{ $receipt->estado }}</span></td></tr>
                @empty<tr><td colspan="4" class="sc-empty">Todavía no hay guías.</td></tr>@endforelse
                </tbody>
            </table></div>
        </section>
    </div>
</div>

{{-- Modal de creación rápida de guía: guarda borrador; la confirmación actualiza stock. --}}
<div class="sc-modal" id="scReceiptModal" role="dialog" aria-modal="true" aria-labelledby="scModalTitle">
    <div class="sc-modal-box">
        <form method="POST" action="{{ route('supply-receipts.store') }}" id="scReceiptForm">
            @csrf
            <div class="sc-modal-head"><h3 id="scModalTitle">Crear guía de ingreso</h3><button type="button" class="sc-btn" onclick="scCloseModal()">✕</button></div>
            <div class="sc-modal-body">
                <div class="sc-form-grid">
                    <div class="sc-field"><label>Tipo de guía *</label><select name="tipo" id="scTipo" required onchange="scTypeChange()"><option value="COMPRA">Compra</option><option value="AJUSTE">Ajuste de inventario</option><option value="DEVOLUCION">Devolución de planta</option></select></div>
                    <div class="sc-field"><label>Fecha *</label><input type="date" name="fecha" value="{{ now()->format('Y-m-d') }}" required></div>
                    <div class="sc-field" id="scSupplierField"><label>Proveedor *</label><select name="supplier_id" id="scSupplier"><option value="">Seleccionar proveedor</option>@foreach($suppliers as $supplier)<option value="{{ $supplier->id }}">{{ $supplier->razon_social }}{{ $supplier->ruc ? ' · '.$supplier->ruc : '' }}</option>@endforeach</select></div>
                    <div class="sc-field"><label>Tipo de documento</label><input name="tipo_documento" placeholder="Factura, boleta, guía..."></div>
                    <div class="sc-field"><label>N.º documento</label><input name="numero_documento" maxlength="100"></div>
                    <div class="sc-field"><label>Motivo</label><input name="motivo" maxlength="500" placeholder="Motivo del ajuste o devolución"></div>
                </div>
                <div class="sc-item-head" style="margin-top:18px"><span>Detalle de suministros</span><button type="button" class="sc-btn" onclick="scAddItem()">＋ Agregar línea</button></div>
                <div id="scItems">
                    <div class="sc-item" data-item>
                        <div class="sc-item-head"><span>Ítem 1</span><button type="button" class="sc-btn" onclick="scRemoveItem(this)" style="padding:5px 8px">Quitar</button></div>
                        <div class="sc-item-grid">
                            <div class="sc-field"><label>Tipo *</label><select name="items[0][tipo_material]" required onchange="scMaterialType(this)"><option value="LABEL">Etiqueta</option><option value="STICKER">Sticker</option><option value="CAJA">Caja</option><option value="PRECINTO">Precinto</option></select></div>
                            <div class="sc-field"><label>Suministro *</label><select name="items[0][material_id]" required>@foreach($allMaterials as $m)<option value="{{ $m['id'] }}" data-type="{{ $m['tipo'] }}">{{ $m['nombre'] }} · {{ $m['tipo'] }}</option>@endforeach</select></div>
                            <div class="sc-field"><label>Cantidad *</label><input type="number" name="items[0][cantidad]" min="0.01" step="0.01" required></div>
                            <div class="sc-field sc-cost"><label>Costo unitario</label><input type="number" name="items[0][costo_unitario]" min="0" step="0.0001"></div>
                            <div class="sc-field sc-movement" style="display:none"><label>Movimiento *</label><select name="items[0][tipo_movimiento]"><option value="ENTRADA">Entrada</option><option value="SALIDA">Salida</option></select></div>
                            <div class="sc-field sc-dispatch" style="display:none;grid-column:span 2"><label>Detalle del despacho de planta *</label><select name="items[0][supply_dispatch_item_id]"><option value="">Seleccionar despacho</option>@foreach($dispatchItems as $di)<option value="{{ $di->id }}">Despacho #{{ $di->dispatch_id ?? $di->id }} · detalle #{{ $di->id }} · {{ $di->cantidad }} und.</option>@endforeach</select></div>
                        </div>
                    </div>
                </div>
                <div class="sc-field" style="margin-top:12px"><label>Observaciones</label><textarea name="observacion" rows="2" maxlength="2000"></textarea></div>
                <p style="font-size:11px;color:#718096;margin:12px 0 0">La guía se guardará como borrador. El stock solo cambiará cuando confirmes la guía.</p>
            </div>
            <div class="sc-modal-foot"><a class="sc-link" href="{{ route('supply-suppliers.index') }}">Administrar proveedores</a><div style="display:flex;gap:8px"><button type="button" class="sc-btn" onclick="scCloseModal()">Cancelar</button><button type="submit" class="sc-btn primary">Guardar borrador</button></div></div>
        </form>
    </div>
</div>

<script>
const scMaterials = @json($allMaterials);
let scItemCount = 1;
function scOpenModal(){document.getElementById('scReceiptModal').classList.add('open');document.body.style.overflow='hidden';scTypeChange();}
function scCloseModal(){document.getElementById('scReceiptModal').classList.remove('open');document.body.style.overflow='';}
document.getElementById('scReceiptModal').addEventListener('click',e=>{if(e.target.id==='scReceiptModal')scCloseModal();});
function scTypeChange(){
 const type=document.getElementById('scTipo').value;
 document.getElementById('scSupplierField').style.display=type==='COMPRA'?'flex':'none';
 document.getElementById('scSupplier').required=type==='COMPRA';
 document.querySelectorAll('[data-item]').forEach(row=>{
  row.querySelector('.sc-cost').style.display=type==='COMPRA'?'flex':'none';
  const cost=row.querySelector('[name$="[costo_unitario]"]');cost.required=type==='COMPRA';
  row.querySelector('.sc-movement').style.display=type==='AJUSTE'?'flex':'none';
  const movement=row.querySelector('[name$="[tipo_movimiento]"]');movement.required=type==='AJUSTE';
  row.querySelector('.sc-dispatch').style.display=type==='DEVOLUCION'?'flex':'none';
  const dispatch=row.querySelector('[name$="[supply_dispatch_item_id]"]');dispatch.required=type==='DEVOLUCION';
 });
}
function scMaterialType(select){
 const row=select.closest('[data-item]'), type=select.value;
 const material=row.querySelector('select[name$="[material_id]"]');
 [...material.options].forEach(o=>o.hidden=o.dataset.type!==type);
 const first=[...material.options].find(o=>o.dataset.type===type);if(first)material.value=first.value;
}
function scAddItem(){
 const i=scItemCount++, first=document.querySelector('[data-item]');
 const clone=first.cloneNode(true);
 clone.querySelector('.sc-item-head span').textContent='Ítem '+(i+1);
 clone.querySelectorAll('[name]').forEach(el=>el.name=el.name.replace(/items\[\d+\]/,'items['+i+']'));
 clone.querySelectorAll('input').forEach(el=>el.value='');
 clone.querySelectorAll('select').forEach(el=>{el.selectedIndex=0;});
 document.getElementById('scItems').appendChild(clone);
 clone.querySelectorAll('select[name$="[material_id]"] option').forEach(o=>o.hidden=o.dataset.type!=='LABEL');
 scTypeChange();
}
function scRemoveItem(button){
 const rows=document.querySelectorAll('[data-item]');
 if(rows.length===1){alert('La guía debe tener al menos un suministro.');return;}
 button.closest('[data-item]').remove();
}
document.querySelectorAll('[data-item] select[name$="[material_id]"]').forEach(s=>scMaterialType(s.closest('[data-item]').querySelector('select[name$="[tipo_material]"]')));
scTypeChange();
</script>
@endsection
