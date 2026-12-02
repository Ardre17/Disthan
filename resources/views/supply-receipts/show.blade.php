@extends('layouts.app')
@section('content')
<div class="container-fluid">
    @if(session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
    @if($errors->any()) <div class="alert alert-danger">{{ $errors->first() }}</div> @endif
    <div class="d-flex justify-content-between align-items-center mb-3"><div><h1 class="h3 mb-1">{{ $receipt->numero }}</h1><div class="text-muted">{{ $receipt->tipo }} · {{ optional($receipt->fecha)->format('d/m/Y') }} · {{ $receipt->estado }}</div></div><a href="{{ route('supply-receipts.index') }}" class="btn btn-outline-secondary">Volver</a></div>
    <div class="card mb-3"><div class="card-body row"><div class="col-md-3"><strong>Proveedor</strong><br>{{ $receipt->supplier->razon_social ?? '—' }}</div><div class="col-md-3"><strong>Documento</strong><br>{{ $receipt->tipo_documento }} {{ $receipt->numero_documento }}</div><div class="col-md-3"><strong>Motivo</strong><br>{{ $receipt->motivo ?? '—' }}</div><div class="col-md-3"><strong>Total</strong><br>S/ {{ number_format((float)$receipt->total,2) }}</div></div></div>
    <div class="card"><div class="table-responsive"><table class="table mb-0"><thead><tr><th>Tipo</th><th>Material ID</th><th>Cantidad</th><th>Movimiento</th><th>Costo unit.</th><th>Subtotal</th><th>Despacho vinculado</th></tr></thead><tbody>
    @foreach($receipt->items as $item)<tr><td>{{ $item->tipo_material }}</td><td>{{ $item->material_id }}</td><td>{{ number_format((float)$item->cantidad,2) }}</td><td>{{ $item->tipo_movimiento }}</td><td>{{ $item->costo_unitario !== null ? number_format((float)$item->costo_unitario,4) : '—' }}</td><td>{{ $item->subtotal !== null ? 'S/ '.number_format((float)$item->subtotal,2) : '—' }}</td><td>{{ $item->dispatchItem->dispatch->numero_salida ?? '—' }}</td></tr>@endforeach
    </tbody></table></div></div>
    @if($receipt->estado === 'BORRADOR')
    <div class="d-flex gap-2 mt-3">
        <form method="POST" action="{{ route('supply-receipts.confirm',$receipt) }}" onsubmit="return confirm('¿Confirmar la guía y actualizar el stock?')">@csrf<button class="btn btn-success">Confirmar guía y actualizar stock</button></form>
        <form method="POST" action="{{ route('supply-receipts.cancel',$receipt) }}" onsubmit="return confirm('¿Anular este borrador?')">@csrf<button class="btn btn-outline-danger">Anular borrador</button></form>
    </div>
    @endif
</div>
@endsection
