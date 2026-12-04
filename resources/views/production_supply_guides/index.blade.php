@extends('layouts.app')
@section('content')
<div class="container py-4">
    <h2 class="mb-3">Guías de salida de suministros por OP</h2>
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
    <div class="card"><div class="card-body table-responsive">
        <table class="table table-hover align-middle">
            <thead><tr><th>OP</th><th>Producto</th><th>Producción real</th><th>Finalizada</th><th>Estado guía</th><th></th></tr></thead>
            <tbody>
            @forelse($orders as $order)
                <tr>
                    <td>{{ $order->number }}</td><td>{{ $order->product?->nombre ?? '—' }}</td>
                    <td>{{ number_format((float)$order->produced_quantity, 2) }}</td>
                    <td>{{ optional($order->finished_at)->format('d/m/Y H:i') ?? optional($order->fecha_produccion)->format('d/m/Y H:i') ?? '—' }}</td>
                    <td>{{ $order->supplyGuide?->estado ?? 'Pendiente' }}</td>
                    <td>
                        @if($order->supplyGuide)
                            <a class="btn btn-sm btn-primary" href="{{ route('production-supply-guides.show', $order->supplyGuide) }}">Abrir borrador</a>
                        @else
                            <form method="POST" action="{{ route('production-supply-guides.create', $order) }}">@csrf<button class="btn btn-sm btn-primary">Preparar guía</button></form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-4">No hay OP nuevas elegibles pendientes de guía.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div></div>
</div>
@endsection
