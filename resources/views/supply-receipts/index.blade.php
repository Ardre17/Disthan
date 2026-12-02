@extends('layouts.app')
@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div><h1 class="h3 mb-1">Centro de Suministros</h1><p class="text-muted mb-0">Guías de ingreso, ajustes y devoluciones</p></div>
        <a href="{{ route('supply-receipts.create') }}" class="btn btn-primary">＋ Crear guía de ingreso</a>
    </div>
    @if(session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
    <div class="card"><div class="table-responsive"><table class="table table-hover mb-0">
        <thead><tr><th>N.º guía</th><th>Tipo</th><th>Fecha</th><th>Proveedor</th><th>Documento</th><th>Estado</th><th>Total</th><th></th></tr></thead>
        <tbody>
        @forelse($receipts as $receipt)
            <tr>
                <td class="fw-semibold">{{ $receipt->numero }}</td><td>{{ $receipt->tipo }}</td>
                <td>{{ optional($receipt->fecha)->format('d/m/Y') }}</td>
                <td>{{ $receipt->supplier->razon_social ?? '—' }}</td>
                <td>{{ trim(($receipt->tipo_documento ?? '').' '.($receipt->numero_documento ?? '')) ?: '—' }}</td>
                <td><span class="badge bg-{{ $receipt->estado === 'CONFIRMADA' ? 'success' : ($receipt->estado === 'ANULADA' ? 'secondary' : 'warning') }}">{{ $receipt->estado }}</span></td>
                <td>S/ {{ number_format((float)$receipt->total, 2) }}</td>
                <td><a class="btn btn-sm btn-outline-primary" href="{{ route('supply-receipts.show',$receipt) }}">Ver</a></td>
            </tr>
        @empty <tr><td colspan="8" class="text-center text-muted py-4">Todavía no hay guías registradas.</td></tr> @endforelse
        </tbody>
    </table></div><div class="card-body">{{ $receipts->links() }}</div></div>
</div>
@endsection
