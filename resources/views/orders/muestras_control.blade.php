@extends('layouts.app')

@section('content')
<div class="container-fluid py-4" style="max-width:1250px">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <div class="d-flex align-items-center gap-2">
                <h2 class="fw-bold mb-0">{{ $order->numero_orden }}</h2>
                <span class="badge bg-info text-dark">MUESTRA</span>
                <span class="badge {{ $order->estado === 'COMPLETO' ? 'bg-success' : ($order->estado === 'PARCIAL' ? 'bg-warning text-dark' : 'bg-secondary') }}">{{ $order->estado }}</span>
            </div>
            <div class="text-muted mt-1">Control de muestra · {{ \Carbon\Carbon::parse($order->fecha_pedido)->format('d/m/Y') }}</div>
        </div>
        <a href="{{ route('orders.index') }}" class="btn btn-outline-secondary">Volver a pedidos</a>
    </div>

    @if(session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
    @if(session('error')) <div class="alert alert-danger">{{ session('error') }}</div> @endif
    @if($errors->any()) <div class="alert alert-danger">{{ $errors->first() }}</div> @endif

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white fw-bold">Información de la muestra</div>
        <div class="card-body">
            <form method="POST" action="{{ route('muestras.datos', $order) }}">
                @csrf @method('PUT')
                <div class="row g-3">
                    <div class="col-md-5">
                        <label class="form-label">Cliente (opcional)</label>
                        <select name="client_id" class="form-select">
                            <option value="">MUESTRA (sin cliente)</option>
                            @foreach($clients as $client)
                                <option value="{{ $client->id }}" @selected($order->client_id == $client->id)>{{ $client->razon_social }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-7">
                        <label class="form-label">Observaciones / detalles</label>
                        <input type="text" name="observaciones" class="form-control" value="{{ $order->observaciones }}" placeholder="Necesidades o detalles de esta muestra...">
                    </div>
                </div>
                <div class="text-end mt-3"><button class="btn btn-outline-primary">Guardar información</button></div>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <strong>Productos de la muestra</strong>
            <span class="text-muted small">{{ $order->details->count() }} productos</span>
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr><th>Producto</th><th class="text-end">Solicitado</th><th class="text-end">Stock actual</th><th style="width:230px">Cantidad que sale</th><th>Estado</th><th></th></tr>
                </thead>
                <tbody>
                @forelse($order->details as $detail)
                    <tr>
                        <td><div class="fw-semibold">{{ $detail->product->nombre ?? 'Producto no disponible' }}</div><small class="text-muted">{{ $detail->product->sku ?? '' }}</small></td>
                        <td class="text-end fw-semibold">{{ number_format((float)$detail->cantidad_solicitada, 2) }}</td>
                        <td class="text-end">{{ number_format((float)($detail->product->stock ?? 0), 2) }}</td>
                        <td>
                            <form method="POST" action="{{ route('muestras.salida', $detail) }}" class="d-flex gap-2">
                                @csrf @method('PUT')
                                <input type="number" name="cantidad_despachada" class="form-control form-control-sm" min="0" max="{{ $detail->cantidad_solicitada }}" step="0.01" value="{{ $detail->cantidad_despachada }}" required>
                                <button class="btn btn-sm btn-primary">Guardar</button>
                            </form>
                        </td>
                        <td>
                            @php($st = $detail->estado_item)
                            <span class="badge {{ $st === 'COMPLETO' ? 'bg-success' : ($st === 'PARCIAL' ? 'bg-warning text-dark' : 'bg-secondary') }}">{{ $st }}</span>
                        </td>
                        <td></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">Todavía no hay productos en esta muestra.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($order->estado !== 'COMPLETO')
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white fw-bold">Agregar otro producto</div>
        <div class="card-body">
            <form method="POST" action="{{ route('muestras.producto', $order) }}" class="row g-3 align-items-end">
                @csrf
                <div class="col-md-8">
                    <label class="form-label">Producto</label>
                    <select name="product_id" class="form-select" required>
                        <option value="">Seleccionar producto...</option>
                        @foreach($products as $product)
                            @if(!$order->details->contains('product_id', $product->id))
                                <option value="{{ $product->id }}">{{ $product->sku }} — {{ $product->nombre }} (Stock: {{ number_format((float)$product->stock, 2) }})</option>
                            @endif
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Solicitado</label>
                    <input type="number" name="cantidad_solicitada" class="form-control" min="0.01" step="0.01" required>
                </div>
                <div class="col-md-2"><button class="btn btn-outline-primary w-100">Agregar</button></div>
            </form>
        </div>
    </div>
    @endif
</div>
@endsection
