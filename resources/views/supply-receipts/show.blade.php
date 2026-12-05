@extends('layouts.app')
@section('content')

<style>
.sr-page{background:#f3f6fb;min-height:calc(100vh - 65px);padding:24px;color:#172338}
.sr-wrap{max-width:1450px;margin:0 auto}
.sr-page h1{font-size:26px;font-weight:850;letter-spacing:-.04em;color:#14243b;margin:4px 0}
.sr-page .text-muted{color:#718096!important;font-size:12px}
.sr-page .card{border:1px solid #e2e8f0;border-radius:16px;box-shadow:0 5px 20px #14243b08;overflow:hidden;margin-bottom:16px}
.sr-page .card-body{padding:20px}.sr-page .table{margin:0;min-width:850px}
.sr-page .table thead th{padding:13px 15px;background:#f8fafc;color:#718096;font-size:9px;font-weight:850;letter-spacing:.08em;text-transform:uppercase;white-space:nowrap;border-bottom:1px solid #edf1f6}
.sr-page .table td{padding:14px 15px;border-color:#edf1f6;font-size:11px;color:#334155;vertical-align:middle}
.sr-page .table tbody tr:hover{background:#fbfdff}
.sr-page .btn{border-radius:10px;padding:10px 15px;font-size:12px;font-weight:800}
.sr-page .btn-success{background:#15803d;border-color:#15803d}.sr-page .btn-outline-secondary{border-color:#d8e1ed;color:#334155}
.sr-page .btn-outline-danger{border-color:#fecaca;background:#fff1f2;color:#be123c}
.sr-page .alert{border-radius:11px;font-size:12px;padding:13px 16px}
.sr-page .sr-meta{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}
.sr-page .sr-stat{background:#fff;border:1px solid #e2e8f0;border-radius:13px;padding:15px}
.sr-page .sr-stat small{display:block;color:#718096;font-size:9px;font-weight:850;letter-spacing:.08em;text-transform:uppercase}
.sr-page .sr-stat strong{display:block;color:#1e3048;font-size:14px;margin-top:7px;overflow-wrap:anywhere}
.sr-page .sr-total{background:linear-gradient(135deg,#14243b,#203d62)}.sr-page .sr-total small,.sr-page .sr-total strong{color:#fff}
.sr-page .sr-confirm{padding:17px 19px;background:#eff6ff;border:1px solid #bfdbfe;border-radius:14px;margin-top:16px}
.sr-page .sr-confirm strong{color:#1e3a8a;font-size:12px}.sr-page .sr-confirm p{font-size:11px;color:#1e40af;margin:5px 0 12px}
@media(max-width:800px){.sr-page .sr-meta{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:560px){.sr-page{padding:12px}.sr-page .card-body{padding:14px}.sr-page h1{font-size:22px}.sr-page .sr-meta{grid-template-columns:1fr 1fr}}
</style>

<div class="sr-page"><div class="sr-wrap">
    @if(session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
    @if($errors->any()) <div class="alert alert-danger">{{ $errors->first() }}</div> @endif
    <div class="d-flex justify-content-between align-items-center mb-3"><div><h1 class="h3 mb-1">{{ $receipt->numero }}</h1><div class="text-muted">{{ $receipt->tipo }} · {{ optional($receipt->fecha)->format('d/m/Y') }} · {{ $receipt->estado }}</div></div><a href="{{ route('supply-receipts.index') }}" class="btn btn-outline-secondary">Volver</a></div>
    <div class="sr-meta"><div class="sr-stat"><small>Proveedor</small><strong>{{ $receipt->supplier->razon_social ?? '—' }}</strong></div><div class="sr-stat"><small>Documento</small><strong>{{ $receipt->tipo_documento }} {{ $receipt->numero_documento }}</strong></div><div class="sr-stat"><small>Motivo</small><strong>{{ $receipt->motivo ?? '—' }}</strong></div><div class="sr-stat sr-total"><small>Total</small><strong>S/ {{ number_format((float)$receipt->total,2) }}</strong></div></div>
    @php
    // Resolver los nombres por tipo e ID en consultas agrupadas para evitar una consulta por fila.
    $materialNames = [];
    $materialModels = [
        'LABEL' => \App\Models\Label::class,
        'STICKER' => \App\Models\Sticker::class,
        'CAJA' => \App\Models\Caja::class,
        'PRECINTO' => \App\Models\Precinto::class,
    ];

    foreach ($receipt->items->groupBy('tipo_material') as $materialType => $groupItems) {
        $modelClass = $materialModels[strtoupper($materialType)] ?? null;
        if (!$modelClass) continue;

        $names = $modelClass::query()
            ->whereIn('id', $groupItems->pluck('material_id')->unique())
            ->pluck('nombre', 'id');

        foreach ($names as $materialId => $materialName) {
            $materialNames[strtoupper($materialType) . ':' . $materialId] = $materialName;
        }
    }
@endphp

<div class="card"><div class="table-responsive"><table class="table mb-0"><thead><tr><th>Tipo</th><th>Suministro</th><th>ID</th><th>Cantidad</th><th>Movimiento</th><th>Costo unit.</th><th>Subtotal</th><th>Despacho vinculado</th></tr></thead><tbody>
    @foreach($receipt->items as $item)
        @php $materialKey = strtoupper($item->tipo_material) . ':' . $item->material_id; @endphp
        <tr>
            <td>{{ $item->tipo_material }}</td>
            <td><strong>{{ $materialNames[$materialKey] ?? 'Suministro no encontrado' }}</strong></td>
            <td><span class="badge bg-light text-dark border">{{ $item->material_id }}</span></td>
            <td>{{ number_format((float)$item->cantidad,2) }}</td>
            <td>{{ $item->tipo_movimiento }}</td>
            <td>{{ $item->costo_unitario !== null ? number_format((float)$item->costo_unitario,4) : '—' }}</td>
            <td>{{ $item->subtotal !== null ? 'S/ '.number_format((float)$item->subtotal,2) : '—' }}</td>
            <td>{{ $item->dispatchItem->dispatch->numero_salida ?? '—' }}</td>
        </tr>
    @endforeach
    </tbody></table></div></div>
    @if($receipt->estado === 'BORRADOR')
    <div class="sr-confirm"><strong>La guía todavía no afecta el inventario</strong><p>Al confirmar, se registrarán los movimientos y se actualizará el stock. Revisa las cantidades y los costos antes de continuar.</p><div class="d-flex gap-2 flex-wrap mt-3">
        <form method="POST" action="{{ route('supply-receipts.confirm',$receipt) }}" onsubmit="return confirm('¿Confirmar la guía y actualizar el stock?')">@csrf<button class="btn btn-success">Confirmar guía y actualizar stock</button></form>
        <form method="POST" action="{{ route('supply-receipts.cancel',$receipt) }}" onsubmit="return confirm('¿Anular este borrador?')">@csrf<button class="btn btn-outline-danger">Anular borrador</button></form>
    </div>
    </div>
    @endif
</div></div>
@endsection
