@extends('layouts.app')
@section('content')

<style>
/* DISTAN · Crear guía de ingreso */
.sr-page{
    --sr-ink:#172338;--sr-muted:#64748b;--sr-line:#e2e8f0;
    --sr-blue:#2563eb;--sr-blue-soft:#eff6ff;
    min-height:calc(100vh - 65px);padding:28px 24px 40px;
    color:var(--sr-ink);background:#f4f7fb;
}
.sr-wrap{width:100%;max-width:1380px;margin:0 auto}
.sr-topbar{display:flex;align-items:flex-start;justify-content:space-between;gap:18px;margin:0 0 22px}
.sr-eyebrow{display:flex;align-items:center;gap:8px;margin-bottom:7px;color:#64748b;font-size:11px;font-weight:800;letter-spacing:.08em;text-transform:uppercase}
.sr-eyebrow-dot{width:7px;height:7px;border-radius:50%;background:#3b82f6}
.sr-title{margin:0;color:#14243b;font-size:27px;line-height:1.2;font-weight:800;letter-spacing:-.035em}
.sr-subtitle{margin:7px 0 0;color:#718096;font-size:13px}
.sr-back{display:inline-flex;align-items:center;justify-content:center;gap:8px;min-height:40px;padding:9px 14px;border:1px solid #dbe3ed;border-radius:10px;background:#fff;color:#334155;text-decoration:none;font-size:12px;font-weight:750;white-space:nowrap;transition:.18s}
.sr-back:hover{background:#f8fafc;border-color:#b9c8da;color:#1e40af}
.sr-alert{padding:13px 16px;margin-bottom:17px;border:1px solid #fecaca;border-radius:12px;background:#fff7f7;color:#991b1b;font-size:12px}
.sr-alert ul{padding-left:19px;margin:0}
.sr-card{margin-bottom:18px;overflow:hidden;border:1px solid #e1e8f0;border-radius:16px;background:#fff;box-shadow:0 4px 16px rgba(15,23,42,.035)}
.sr-card-head{display:flex;align-items:center;justify-content:space-between;gap:14px;padding:17px 21px;border-bottom:1px solid #edf1f6;background:#fff}
.sr-card-heading{display:flex;align-items:center;gap:11px}
.sr-card-icon{display:flex;align-items:center;justify-content:center;width:34px;height:34px;border-radius:10px;background:#eff6ff;color:#2563eb;font-size:16px;font-weight:800}
.sr-card-title{margin:0;color:#1e293b;font-size:14px;font-weight:800}
.sr-card-caption{margin:3px 0 0;color:#8491a3;font-size:11px}
.sr-card-body{padding:21px}
.sr-fields{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:18px 20px}
.sr-field{min-width:0}
.sr-field label{display:block;margin:0 0 7px;color:#52627a;font-size:11px;font-weight:750}
.sr-required{color:#dc2626}
.sr-control{display:block;width:100%;height:43px;padding:9px 12px;border:1px solid #d8e1ed;border-radius:10px;outline:0;background:#fff;color:#172338;font-family:inherit;font-size:12px;line-height:1.4;box-shadow:0 1px 2px rgba(15,23,42,.025);transition:border-color .16s,box-shadow .16s}
.sr-control:focus{border-color:#60a5fa;box-shadow:0 0 0 3px rgba(219,234,254,.9)}
.sr-control::placeholder{color:#9aa6b5}
.sr-hint{display:block;margin-top:6px;color:#8995a5;font-size:10px}
.sr-add{display:inline-flex;align-items:center;justify-content:center;gap:7px;min-height:37px;padding:8px 13px;border:1px solid #bfdbfe;border-radius:9px;background:#eff6ff;color:#1d4ed8;font-size:11px;font-weight:800;cursor:pointer;transition:.18s}
.sr-add:hover{background:#dbeafe;border-color:#93c5fd}
.sr-items{padding:19px 21px 8px}
.sr-item{position:relative;margin:0 0 14px;padding:17px;border:1px solid #e3eaf2;border-radius:13px;background:#f9fbfd}
.sr-item-top{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:14px}
.sr-item-name{display:flex;align-items:center;gap:9px;color:#26364b;font-size:12px;font-weight:800}
.sr-item-number{display:inline-flex;align-items:center;justify-content:center;width:25px;height:25px;border-radius:8px;background:#eaf2ff;color:#2563eb;font-size:11px}
.sr-item-grid{display:grid;grid-template-columns:1.05fr 1.8fr .8fr 1.15fr 1.5fr 40px;gap:12px;align-items:end}
.sr-item-grid .sr-field{min-width:0}
.sr-remove{display:inline-flex;align-items:center;justify-content:center;width:40px;height:43px;border:1px solid #fecaca;border-radius:9px;background:#fff;color:#dc2626;font-size:19px;line-height:1;cursor:pointer}
.sr-remove:hover{background:#fef2f2;border-color:#fca5a5}
.sr-card-foot{display:flex;align-items:center;justify-content:space-between;gap:16px;padding:16px 21px;border-top:1px solid #edf1f6;background:#fbfcfe}
.sr-foot-note{display:flex;align-items:flex-start;gap:9px;max-width:720px;color:#718096;font-size:11px;line-height:1.55}
.sr-foot-note strong{color:#475569}
.sr-save{display:inline-flex;align-items:center;justify-content:center;gap:8px;min-height:42px;padding:10px 18px;border:1px solid #2563eb;border-radius:10px;background:#2563eb;color:#fff;font-size:12px;font-weight:800;cursor:pointer;box-shadow:0 3px 8px rgba(37,99,235,.16);transition:.18s}
.sr-save:hover{background:#1d4ed8;border-color:#1d4ed8;transform:translateY(-1px)}
.sr-page .d-none{display:none!important}
@media(max-width:1050px){.sr-item-grid{grid-template-columns:repeat(3,minmax(0,1fr))}.sr-remove{width:100%}.sr-fields{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:700px){
    .sr-page{padding:18px 12px 28px}.sr-topbar{align-items:flex-start;margin-bottom:17px}
    .sr-title{font-size:22px}.sr-subtitle{font-size:12px}
    .sr-card-head,.sr-card-body,.sr-items{padding:15px}
    .sr-fields{grid-template-columns:1fr;gap:14px}
    .sr-item-grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
    .sr-item-grid .sr-field:nth-child(2){grid-column:span 2}
    .sr-remove{height:40px}
    .sr-card-foot{align-items:stretch;flex-direction:column;padding:15px}
    .sr-save{width:100%}
}
@media(max-width:390px){.sr-back{padding:8px 10px}.sr-title{font-size:20px}.sr-item-grid{grid-template-columns:1fr}.sr-item-grid .sr-field:nth-child(2){grid-column:auto}}
</style>

<div class="sr-page">
    <div class="sr-wrap">
        <header class="sr-topbar">
            <div>
                <div class="sr-eyebrow"><span class="sr-eyebrow-dot"></span> Centro de suministros</div>
                <h1 class="sr-title">Crear guía de ingreso</h1>
                <p class="sr-subtitle">Registra compras, ajustes de stock o devoluciones de suministros.</p>
            </div>
            <a href="{{ route('supply-receipts.index') }}" class="sr-back">
                <span aria-hidden="true">←</span> Volver a suministros
            </a>
        </header>

        @if($errors->any())
            <div class="sr-alert" role="alert">
                <strong>Revisa la información ingresada:</strong>
                <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <form method="POST" action="{{ route('supply-receipts.store') }}">
            @csrf

            <section class="sr-card">
                <div class="sr-card-head">
                    <div class="sr-card-heading">
                        <span class="sr-card-icon" aria-hidden="true">▤</span>
                        <div>
                            <h2 class="sr-card-title">Información de la guía</h2>
                            <p class="sr-card-caption">Completa los datos generales del movimiento.</p>
                        </div>
                    </div>
                </div>
                <div class="sr-card-body">
                    <div class="sr-fields">
                        <div class="sr-field">
                            <label for="tipo">Tipo de guía <span class="sr-required">*</span></label>
                            <select name="tipo" id="tipo" class="sr-control" required>
                                <option value="COMPRA" @selected(old('tipo', 'COMPRA') === 'COMPRA')>Compra</option>
                                <option value="AJUSTE" @selected(old('tipo') === 'AJUSTE')>Ajuste de stock</option>
                                <option value="DEVOLUCION" @selected(old('tipo') === 'DEVOLUCION')>Devolución de planta</option>
                            </select>
                        </div>
                        <div class="sr-field">
                            <label for="fecha">Fecha <span class="sr-required">*</span></label>
                            <input type="date" id="fecha" name="fecha" class="sr-control" value="{{ old('fecha', date('Y-m-d')) }}" required>
                        </div>
                        <div class="sr-field" id="supplier-wrap">
                            <label for="supplier_id">Proveedor <span class="sr-required">*</span> <span class="sr-hint" style="display:inline">obligatorio en compras</span></label>
                            <select name="supplier_id" id="supplier_id" class="sr-control">
                                <option value="">Seleccionar proveedor</option>
                                @foreach($suppliers as $supplier)
                                    <option value="{{ $supplier->id }}" @selected((string)old('supplier_id') === (string)$supplier->id)>{{ $supplier->razon_social }}{{ $supplier->ruc ? ' · '.$supplier->ruc : '' }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="sr-field">
                            <label for="tipo_documento">Tipo de documento</label>
                            <select name="tipo_documento" id="tipo_documento" class="sr-control">
                                <option value="">Seleccionar</option>
                                @foreach(['FACTURA','BOLETA','GUIA','OTRO'] as $doc)
                                    <option value="{{ $doc }}" @selected(old('tipo_documento') === $doc)>{{ $doc }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="sr-field">
                            <label for="numero_documento">N.º de documento</label>
                            <input name="numero_documento" id="numero_documento" class="sr-control" value="{{ old('numero_documento') }}" placeholder="Ej. F001-0000123">
                        </div>
                        <div class="sr-field">
                            <label for="motivo">Motivo / observación</label>
                            <input name="motivo" id="motivo" class="sr-control" value="{{ old('motivo') }}" placeholder="Motivo del ajuste o devolución, si corresponde">
                        </div>
                    </div>
                </div>
            </section>

            <section class="sr-card">
                <div class="sr-card-head">
                    <div class="sr-card-heading">
                        <span class="sr-card-icon" aria-hidden="true">▦</span>
                        <div>
                            <h2 class="sr-card-title">Detalle de suministros</h2>
                            <p class="sr-card-caption">Agrega cada suministro que formará parte de esta guía.</p>
                        </div>
                    </div>
                    <button type="button" class="sr-add" id="add-item"><span aria-hidden="true">＋</span> Agregar línea</button>
                </div>

                <div class="sr-items" id="items">
                    <div class="sr-item item-row">
                        <div class="sr-item-top">
                            <div class="sr-item-name"><span class="sr-item-number">1</span> Ítem de suministro</div>
                            <button type="button" class="sr-remove remove-item" aria-label="Quitar línea" title="Quitar línea">×</button>
                        </div>
                        <div class="sr-item-grid">
                            <div class="sr-field">
                                <label>Tipo <span class="sr-required">*</span></label>
                                <select name="items[0][tipo_material]" class="sr-control material-type">
                                    <option value="LABEL">Etiqueta</option><option value="STICKER">Sticker</option><option value="CAJA">Caja</option><option value="PRECINTO">Precinto</option>
                                </select>
                            </div>
                            <div class="sr-field">
                                <label>Suministro <span class="sr-required">*</span></label>
                                <select name="items[0][material_id]" class="sr-control material-id" required>
                                    <option value="">Seleccionar suministro</option>
                                    @foreach($materials as $type=>$list)
                                        @foreach($list as $m)
                                            <option data-type="{{ $type }}" value="{{ $m->id }}">{{ $type }} · {{ $m->nombre }}</option>
                                        @endforeach
                                    @endforeach
                                </select>
                            </div>
                            <div class="sr-field">
                                <label>Cantidad <span class="sr-required">*</span></label>
                                <input name="items[0][cantidad]" type="number" min="0.01" step="0.01" class="sr-control" placeholder="0.00" required>
                            </div>
                            <div class="sr-field movement-wrap d-none">
                                <label>Movimiento</label>
                                <select name="items[0][tipo_movimiento]" class="sr-control"><option value="ENTRADA">Entrada</option><option value="SALIDA">Salida</option></select>
                            </div>
                            <div class="sr-field cost-wrap">
                                <label>Costo unitario (S/)</label>
                                <input name="items[0][costo_unitario]" type="number" min="0" step="0.0001" class="sr-control" placeholder="0.0000">
                            </div>
                            <div class="sr-field dispatch-wrap d-none">
                                <label>Detalle despacho</label>
                                <select name="items[0][supply_dispatch_item_id]" class="sr-control">
                                    <option value="">Elegir despacho</option>
                                    @foreach($dispatchItems as $di)
                                        <option value="{{ $di->id }}">{{ $di->supplyDispatch->numero_salida ?? 'Salida' }} · {{ $di->supplyOrderItem->tipo_material ?? '' }} #{{ $di->supplyOrderItem->material_id ?? '' }} · {{ $di->cantidad }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="sr-card-foot">
                    <div class="sr-foot-note"><span aria-hidden="true">ⓘ</span><span>La guía se guardará como <strong>borrador</strong>. El stock solo cambiará cuando confirmes la guía.</span></div>
                    <button type="submit" class="sr-save"><span aria-hidden="true">✓</span> Guardar borrador</button>
                </div>
            </section>
        </form>
    </div>
</div>

<script>
(function () {
    let idx = 1;
    const types = document.getElementById('tipo');
    const container = document.getElementById('items');
    const addButton = document.getElementById('add-item');

    function updateRow(row) {
        const guideType = types.value;
        const movement = row.querySelector('.movement-wrap');
        const cost = row.querySelector('.cost-wrap');
        const dispatch = row.querySelector('.dispatch-wrap');

        movement.classList.toggle('d-none', guideType !== 'AJUSTE');
        cost.classList.toggle('d-none', guideType !== 'COMPRA');
        dispatch.classList.toggle('d-none', guideType !== 'DEVOLUCION');

        const materialSelect = row.querySelector('.material-id');
        const selected = materialSelect.value;
        [...materialSelect.options].forEach(option => {
            if (option.dataset.type) {
                option.hidden = option.dataset.type !== row.querySelector('.material-type').value;
            }
        });
        if (selected && materialSelect.selectedOptions[0]?.hidden) {
            materialSelect.value = '';
        }
    }

    function refreshItemNumbers() {
        container.querySelectorAll('.item-row').forEach((row, index) => {
            const number = row.querySelector('.sr-item-number');
            if (number) number.textContent = index + 1;
        });
    }

    function bindRow(row) {
        row.querySelector('.material-type').addEventListener('change', function () {
            row.querySelector('.material-id').value = '';
            updateRow(row);
        });
        row.querySelector('.remove-item').addEventListener('click', function () {
            if (container.querySelectorAll('.item-row').length > 1) {
                row.remove();
                refreshItemNumbers();
            }
        });
        updateRow(row);
    }

    bindRow(container.querySelector('.item-row'));
    types.addEventListener('change', function () {
        container.querySelectorAll('.item-row').forEach(updateRow);
    });

    addButton.addEventListener('click', function () {
        const original = container.querySelector('.item-row');
        const clone = original.cloneNode(true);

        clone.querySelectorAll('input').forEach(input => input.value = '');
        clone.querySelectorAll('select').forEach(select => select.selectedIndex = 0);
        clone.querySelectorAll('[name]').forEach(element => {
            element.name = element.name.replaceAll('items[0]', 'items[' + idx + ']');
        });

        idx++;
        container.appendChild(clone);
        bindRow(clone);
        refreshItemNumbers();
    });
})();
</script>
@endsection
