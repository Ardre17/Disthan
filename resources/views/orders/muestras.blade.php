@extends('layouts.app')

@section('content')
<style>
    .muestras-wrap{max-width:1500px;margin:0 auto;padding:22px;color:#183451}
    .muestras-head{display:flex;justify-content:space-between;align-items:center;gap:14px;margin-bottom:20px}
    .muestras-head h1{font-size:25px;font-weight:800;margin:0;color:#173b68}
    .muestras-sub{color:#718096;margin-top:4px;font-size:13px}
    .muestras-card{background:#fff;border:1px solid #e1e9f2;border-radius:14px;padding:20px;margin-bottom:20px;box-shadow:0 5px 18px rgba(20,50,85,.05)}
    .muestras-grid{display:grid;grid-template-columns:repeat(12,minmax(0,1fr));gap:14px}
    .muestras-field{grid-column:span 3;min-width:0}
    .muestras-field.wide{grid-column:span 6}
    .muestras-field.full{grid-column:1/-1}
    .muestras-field label{display:block;font-size:12px;font-weight:750;color:#425b78;margin-bottom:7px}
    .muestras-field input,.muestras-field select,.muestras-field textarea{width:100%;border:1px solid #d6e0eb;border-radius:9px;padding:11px 12px;background:#fbfdff;color:#20364f;outline:none}
    .muestras-field input:focus,.muestras-field select:focus,.muestras-field textarea:focus{border-color:#3983c7;box-shadow:0 0 0 3px rgba(57,131,199,.12)}
    .muestras-help{font-size:11px;color:#8291a4;margin-top:5px}
    .muestras-btn{border:0;border-radius:9px;padding:11px 18px;background:#1769aa;color:#fff;font-weight:800;cursor:pointer}
    .muestras-btn:hover{background:#12568d}
    .muestras-table-wrap{overflow-x:auto}
    .muestras-table{width:100%;border-collapse:collapse;min-width:850px}
    .muestras-table th{background:#173b68;color:#fff;font-size:11px;text-align:left;padding:12px 13px;white-space:nowrap}
    .muestras-table td{padding:13px;border-bottom:1px solid #e8eef5;font-size:13px;vertical-align:top}
    .muestras-table tr:hover td{background:#f8fbff}
    .muestras-pill{display:inline-block;padding:5px 9px;border-radius:20px;background:#e9f2fc;color:#245a8b;font-size:11px;font-weight:800}
    .muestras-alert{padding:12px 14px;border-radius:9px;margin-bottom:15px;font-size:13px}
    .muestras-success{background:#e8f7ee;color:#187245}
    .muestras-error{background:#fff0f0;color:#b42318}
    .muestras-stock{font-size:11px;color:#718096;margin-top:5px}
    .muestras-empty{text-align:center;color:#8291a4;padding:30px!important}
    @media(max-width:850px){.muestras-wrap{padding:14px}.muestras-field{grid-column:span 6}.muestras-field.wide{grid-column:span 12}}
    @media(max-width:520px){.muestras-head{align-items:flex-start;flex-direction:column}.muestras-field{grid-column:1/-1}}
</style>

<div class="muestras-wrap">
    <div class="muestras-head">
        <div>
            <h1>Muestras</h1>
            <div class="muestras-sub">Registro sencillo de muestras solicitadas y entregadas.</div>
        </div>
        <span class="muestras-pill">{{ $muestras->total() }} registros</span>
    </div>

    @if(session('success'))
        <div class="muestras-alert muestras-success">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="muestras-alert muestras-error">
            <strong>No se pudo registrar la muestra:</strong>
            <ul style="margin:6px 0 0 18px">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <div class="muestras-card">
        <h2 style="font-size:17px;font-weight:800;margin:0 0 17px;color:#173b68">Registrar muestra</h2>
        <form method="POST" action="{{ route('muestras.store') }}">
            @csrf
            <div class="muestras-grid">
                <div class="muestras-field wide">
                    <label for="client_id">Cliente <span style="font-weight:400;color:#8795a6">(opcional)</span></label>
                    <select name="client_id" id="client_id">
                        <option value="">MUESTRA (sin cliente específico)</option>
                        @foreach($clients as $client)
                            <option value="{{ $client->id }}" @selected(old('client_id') == $client->id)>{{ $client->razon_social }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="muestras-field wide">
                    <label for="product_id">Producto</label>
                    <select name="product_id" id="product_id" required>
                        <option value="">Seleccionar producto...</option>
                        @foreach($products as $product)
                            <option value="{{ $product->id }}" data-stock="{{ $product->stock ?? 0 }}" @selected(old('product_id') == $product->id)>
                                {{ $product->sku }} · {{ $product->nombre }}
                            </option>
                        @endforeach
                    </select>
                    <div class="muestras-stock" id="muestra-stock">Selecciona un producto para consultar su stock.</div>
                </div>
                <div class="muestras-field">
                    <label for="cantidad_solicitada">Cantidad solicitada</label>
                    <input type="number" name="cantidad_solicitada" id="cantidad_solicitada" min="0.01" step="0.01" value="{{ old('cantidad_solicitada') }}" required>
                </div>
                <div class="muestras-field">
                    <label for="cantidad_despachada">Cantidad que sale</label>
                    <input type="number" name="cantidad_despachada" id="cantidad_despachada" min="0.01" step="0.01" value="{{ old('cantidad_despachada') }}" required>
                    <div class="muestras-help">Esta cantidad se descontará del stock.</div>
                </div>
                <div class="muestras-field full">
                    <label for="observaciones">Observaciones / detalles</label>
                    <textarea name="observaciones" id="observaciones" rows="3" placeholder="Escribe cualquier necesidad, indicación o detalle de la muestra...">{{ old('observaciones') }}</textarea>
                </div>
                <div class="muestras-field full" style="display:flex;justify-content:flex-end">
                    <button class="muestras-btn" type="submit" onclick="return confirm('¿Registrar la muestra y descontar del inventario la cantidad que sale?')">Registrar muestra</button>
                </div>
            </div>
        </form>
    </div>

    <div class="muestras-card">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;margin-bottom:15px">
            <h2 style="font-size:17px;font-weight:800;margin:0;color:#173b68">Historial de muestras</h2>
            <span class="muestras-sub">Más recientes primero</span>
        </div>
        <div class="muestras-table-wrap">
            <table class="muestras-table">
                <thead><tr>
                    <th>Registro</th><th>Fecha</th><th>Cliente</th><th>Producto</th>
                    <th>Solicitado</th><th>Sale</th><th>Observaciones</th><th>Registrado por</th>
                </tr></thead>
                <tbody>
                @forelse($muestras as $muestra)
                    @foreach($muestra->details as $detail)
                        <tr>
                            <td><strong>{{ $muestra->numero_orden }}</strong></td>
                            <td>{{ \Carbon\Carbon::parse($muestra->fecha_pedido)->format('d/m/Y') }}</td>
                            <td>{{ $muestra->client->razon_social ?? 'MUESTRA' }}</td>
                            <td><strong>{{ $detail->product->nombre ?? 'Producto no disponible' }}</strong><div class="muestras-help">{{ $detail->product->sku ?? '' }}</div></td>
                            <td>{{ number_format((float)$detail->cantidad_solicitada, 2) }}</td>
                            <td><strong style="color:#187245">{{ number_format((float)$detail->cantidad_despachada, 2) }}</strong></td>
                            <td style="max-width:260px;white-space:pre-wrap">{{ $muestra->observaciones ?: '—' }}</td>
                            <td>{{ $creators[$muestra->created_by] ?? '—' }}</td>
                        </tr>
                    @endforeach
                @empty
                    <tr><td colspan="8" class="muestras-empty">Todavía no hay muestras registradas.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div style="margin-top:16px">{{ $muestras->links() }}</div>
    </div>
</div>

<script>
(function () {
    const product = document.getElementById('product_id');
    const stockLabel = document.getElementById('muestra-stock');
    const salida = document.getElementById('cantidad_despachada');
    const solicitada = document.getElementById('cantidad_solicitada');

    function updateStock() {
        const option = product.options[product.selectedIndex];
        if (!option || !option.value) {
            stockLabel.textContent = 'Selecciona un producto para consultar su stock.';
            salida.removeAttribute('max');
            return;
        }
        const stock = Number(option.dataset.stock || 0);
        stockLabel.textContent = 'Stock disponible: ' + stock.toLocaleString('es-PE');
        salida.max = stock;
    }
    product.addEventListener('change', updateStock);
    solicitada.addEventListener('input', function () {
        salida.max = solicitada.value || '';
    });
    updateStock();
})();
</script>
@endsection
