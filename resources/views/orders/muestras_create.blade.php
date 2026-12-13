@extends('layouts.app')

@section('content')
<div class="container-fluid py-4" style="max-width:1100px">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-1">Nueva muestra</h2>
            <div class="text-muted">Registra los productos solicitados y las cantidades que se entregarán.</div>
        </div>
        <a href="{{ route('orders.index') }}" class="btn btn-outline-secondary">Volver a pedidos</a>
    </div>

    @if($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('muestras.store') }}" class="card border-0 shadow-sm">
        @csrf
        <div class="card-body p-4">
            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Cliente (opcional)</label>
                    <select name="client_id" class="form-select">
                        <option value="">MUESTRA (sin cliente)</option>
                        @foreach($clients as $client)
                            <option value="{{ $client->id }}" @selected(old('client_id') == $client->id)>{{ $client->razon_social }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Fecha</label>
                    <input type="date" name="fecha_pedido" class="form-control" value="{{ old('fecha_pedido', now()->toDateString()) }}" required>
                </div>
            </div>

            <div class="d-flex justify-content-between align-items-center mb-2">
                <h5 class="fw-bold mb-0">Productos</h5>
                <button type="button" class="btn btn-sm btn-outline-primary" id="add-line">+ Agregar producto</button>
            </div>

            <div id="product-lines">
                <div class="row g-2 align-items-end product-line mb-2">
                    <div class="col-md-9">
                        <label class="form-label">Producto</label>
                        <select name="productos[0][product_id]" class="form-select" required>
                            <option value="">Seleccionar producto...</option>
                            @foreach($products as $product)
                                <option value="{{ $product->id }}">{{ $product->sku }} — {{ $product->nombre }} (Stock: {{ number_format((float)$product->stock, 2) }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Cantidad solicitada</label>
                        <input type="number" name="productos[0][cantidad_solicitada]" class="form-control" min="0.01" step="0.01" required>
                    </div>
                    <div class="col-md-1">
                        <button type="button" class="btn btn-outline-danger remove-line" disabled>×</button>
                    </div>
                </div>
            </div>

            <div class="mt-4">
                <label class="form-label fw-semibold">Observaciones / detalles</label>
                <textarea name="observaciones" class="form-control" rows="3" placeholder="Indica cualquier necesidad o detalle de la muestra...">{{ old('observaciones') }}</textarea>
            </div>
        </div>
        <div class="card-footer bg-white p-3 d-flex justify-content-end gap-2">
            <a href="{{ route('orders.index') }}" class="btn btn-light">Cancelar</a>
            <button class="btn btn-primary px-4" type="submit">Crear muestra</button>
        </div>
    </form>
</div>

<script>
(function () {
    const wrap = document.getElementById('product-lines');
    const add = document.getElementById('add-line');
    let index = 1;
    const options = @json($products->map(fn($p) => ['id'=>$p->id, 'sku'=>$p->sku, 'nombre'=>$p->nombre, 'stock'=>$p->stock])->values());

    function makeLine(i) {
        const row = document.createElement('div');
        row.className = 'row g-2 align-items-end product-line mb-2';
        const select = document.createElement('select');
        select.className = 'form-select';
        select.name = `productos[${i}][product_id]`;
        select.required = true;
        select.innerHTML = '<option value="">Seleccionar producto...</option>';
        options.forEach(p => {
            const option = document.createElement('option');
            option.value = p.id;
            option.textContent = `${p.sku || ''} — ${p.nombre} (Stock: ${Number(p.stock || 0).toLocaleString('es-PE')})`;
            select.appendChild(option);
        });
        const productCol = document.createElement('div');
        productCol.className = 'col-md-9';
        const label = document.createElement('label');
        label.className = 'form-label';
        label.textContent = 'Producto';
        productCol.append(label, select);

        const qtyCol = document.createElement('div');
        qtyCol.className = 'col-md-2';
        qtyCol.innerHTML = `<label class="form-label">Cantidad solicitada</label><input type="number" name="productos[${i}][cantidad_solicitada]" class="form-control" min="0.01" step="0.01" required>`;

        const buttonCol = document.createElement('div');
        buttonCol.className = 'col-md-1';
        buttonCol.innerHTML = '<button type="button" class="btn btn-outline-danger remove-line">×</button>';
        row.append(productCol, qtyCol, buttonCol);
        return row;
    }

    add.addEventListener('click', () => {
        wrap.appendChild(makeLine(index++));
    });
    wrap.addEventListener('click', e => {
        const btn = e.target.closest('.remove-line');
        if (!btn || btn.disabled) return;
        btn.closest('.product-line').remove();
    });
})();
</script>
@endsection
