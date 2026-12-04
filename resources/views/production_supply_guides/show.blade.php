@extends('layouts.app')
@section('content')
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3"><div><h2>Guía de salida por OP</h2><div class="text-muted">{{ $guide->productionOrder->number }} · {{ $guide->productionOrder->product?->nombre }}</div></div><a href="{{ route('production-supply-guides.index') }}" class="btn btn-outline-secondary">Volver</a></div>
    @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    <div class="alert alert-info">Cantidad real finalizada: <strong>{{ number_format((float)$guide->cantidad_producida, 2) }}</strong>. Las cantidades sugeridas se calculan con el consumo configurado por unidad. Guardar el borrador no descuenta stock.</div>
    <div class="card"><div class="card-body">
        @if($guide->estado === 'BORRADOR')
        <form method="POST" action="{{ route('production-supply-guides.update', $guide) }}">@csrf @method('PUT')
        @endif
        <div class="table-responsive"><table class="table align-middle"><thead><tr><th>Tipo</th><th>Suministro</th><th>Consumo/unidad</th><th>Calculado</th><th>Stock actual</th><th>Cantidad a retirar</th><th>Saldo estimado</th></tr></thead><tbody>
        @forelse($guide->items as $item)
            <tr><td>{{ $item->tipo }}</td><td>{{ $item->material_nombre }}</td><td>{{ number_format((float)$item->consumo_por_unidad, 4) }}</td><td>{{ number_format((float)$item->cantidad_calculada, 2) }}</td><td>{{ $stockByItem[$item->id] === null ? 'No disponible' : number_format($stockByItem[$item->id], 2) }}</td><td>
                @if($guide->estado === 'BORRADOR')<input class="form-control" type="number" name="cantidades[{{ $item->id }}]" min="0.01" step="0.01" required value="{{ old('cantidades.'.$item->id, $item->cantidad_final) }}" style="max-width:150px">@else{{ number_format((float)$item->cantidad_final, 2) }}@endif
            </td><td>{{ $stockByItem[$item->id] === null ? '—' : number_format($stockByItem[$item->id] - (float)$item->cantidad_final, 2) }}</td></tr>
        @empty<tr><td colspan="7" class="text-center">La guía no tiene suministros configurados.</td></tr>@endforelse
        </tbody></table></div>
        @if($guide->estado === 'BORRADOR')
            <label class="form-label">Observación</label><textarea class="form-control mb-3" name="observacion" rows="2">{{ old('observacion', $guide->observacion) }}</textarea>
            <div class="d-flex gap-2"><button class="btn btn-outline-primary">Guardar borrador</button></form>
            <form method="POST" action="{{ route('production-supply-guides.confirm', $guide) }}" onsubmit="return confirm('¿Confirmas la guía? Esta acción descontará stock y no podrá repetirse.');">@csrf<button class="btn btn-danger">Confirmar y descontar stock</button></form></div>
        @else
            <div class="alert alert-success mb-0">Confirmada el {{ optional($guide->confirmed_at)->format('d/m/Y H:i') }}. Los movimientos ya fueron registrados.</div>
        @endif
    </div></div>
</div>
@endsection
