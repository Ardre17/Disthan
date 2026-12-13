@extends('layouts.app')

@section('content')
<style>
    .ms-wrap{max-width:1440px;margin:0 auto;padding:28px 24px 48px;color:#172b4d}
    .ms-hero{position:relative;overflow:hidden;border-radius:20px;padding:26px 30px;background:linear-gradient(120deg,#12376b 0%,#1d5b9e 58%,#2677b7 100%);color:#fff;box-shadow:0 12px 30px rgba(22,65,115,.18)}
    .ms-hero:after{content:"";position:absolute;width:280px;height:280px;border:1px solid rgba(255,255,255,.12);border-radius:50%;right:-70px;top:-145px;box-shadow:0 0 0 28px rgba(255,255,255,.04),0 0 0 58px rgba(255,255,255,.03)}
    .ms-kicker{font-size:11px;letter-spacing:.12em;text-transform:uppercase;color:#c8def6;font-weight:800}
    .ms-title{font-size:25px;font-weight:800;margin:5px 0 3px;letter-spacing:-.02em}
    .ms-sub{font-size:13px;color:#d9e9f8}
    .ms-pill{display:inline-flex;align-items:center;gap:7px;border:1px solid rgba(255,255,255,.25);background:rgba(255,255,255,.12);padding:7px 12px;border-radius:30px;font-size:12px;font-weight:700}
    .ms-card{background:#fff;border:1px solid #e3eaf2;border-radius:16px;box-shadow:0 5px 18px rgba(25,55,90,.055)}
    .ms-card-head{padding:18px 22px;border-bottom:1px solid #edf1f6;display:flex;justify-content:space-between;align-items:center;gap:12px}
    .ms-card-head h5{font-size:15px;font-weight:800;margin:0;color:#17365f}
    .ms-card-body{padding:22px}
    .ms-label{display:block;font-size:11px;font-weight:800;letter-spacing:.045em;text-transform:uppercase;color:#718096;margin-bottom:7px}
    .ms-control{border:1px solid #d8e1ec;border-radius:10px;padding:10px 12px;min-height:42px;width:100%;font-size:13px;color:#263b55;background:#fff}
    .ms-control:focus{outline:none;border-color:#3684c7;box-shadow:0 0 0 3px rgba(54,132,199,.12)}
    .ms-stat{padding:14px 17px;border-radius:13px;background:#f4f8fd;border:1px solid #e4edf7}
    .ms-stat small{display:block;color:#718096;font-size:10px;text-transform:uppercase;font-weight:800;letter-spacing:.06em}
    .ms-stat strong{display:block;color:#17365f;font-size:22px;font-weight:800;margin-top:3px}
    .ms-table{width:100%;border-collapse:separate;border-spacing:0}
    .ms-table thead th{background:#f3f7fc;color:#58708c;font-size:10px;text-transform:uppercase;letter-spacing:.05em;font-weight:800;padding:13px 15px;border-bottom:1px solid #e6edf5;white-space:nowrap}
    .ms-table tbody td{padding:15px;border-bottom:1px solid #edf1f6;font-size:13px;vertical-align:middle}
    .ms-table tbody tr:last-child td{border-bottom:0}
    .ms-product{font-weight:800;color:#203b5c}
    .ms-sku{font-size:11px;color:#8493a5;margin-top:3px}
    .ms-stock{font-weight:800;color:#287c58}
    .ms-qty{max-width:150px;border:1px solid #d8e1ec;border-radius:9px;padding:8px 10px;font-weight:800;text-align:right;width:100%}
    .ms-status{display:inline-flex;border-radius:30px;padding:6px 10px;font-size:10px;font-weight:800;background:#eef2f7;color:#64748b}
    .ms-status.ok{background:#e5f7ed;color:#16804b}
    .ms-status.partial{background:#fff4d8;color:#a66a00}
    .ms-btn{border:0;border-radius:10px;padding:9px 14px;font-size:12px;font-weight:800;display:inline-flex;align-items:center;justify-content:center;gap:7px;text-decoration:none}
    .ms-btn-primary{background:#1f6fb5;color:#fff}
    .ms-btn-primary:hover{background:#195d99;color:#fff}
    .ms-btn-light{background:#fff;color:#34516f;border:1px solid #d8e2ed}
    .ms-btn-save{background:#eaf3ff;color:#1765a8;border:1px solid #d2e5fa}
    .ms-note{border-radius:12px;background:#f7f9fc;border:1px solid #e6edf4;padding:13px 15px;color:#50647c;font-size:13px;white-space:pre-wrap}
    @media(max-width:768px){.ms-wrap{padding:16px 10px}.ms-hero{padding:21px}.ms-card-body{padding:15px}.ms-table{min-width:850px}}
</style>

@php
    $isAdmin = strtolower(trim(auth()->user()->role ?? '')) === 'admin';
    $requested = (float) $order->details->sum('cantidad_solicitada');
    $delivered = (float) $order->details->sum('cantidad_despachada');
    $completedLines = $order->details->where('estado_item', 'COMPLETO')->count();
@endphp

<div class="ms-wrap">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <div class="text-uppercase fw-bold" style="font-size:11px;letter-spacing:.1em;color:#7890aa">DISTAN ERP · Pedidos especiales</div>
            <h1 class="mb-1 mt-1" style="font-size:24px;font-weight:850;color:#17365f">Control de muestra</h1>
            <div class="text-muted" style="font-size:13px">Registro y seguimiento de productos entregados como muestra.</div>
        </div>
        <a href="{{ route('orders.index') }}" class="ms-btn ms-btn-light">← Volver a pedidos</a>
    </div>

    @if(session('success')) <div class="alert alert-success border-0 shadow-sm">{{ session('success') }}</div> @endif
    @if(session('error')) <div class="alert alert-danger border-0 shadow-sm">{{ session('error') }}</div> @endif
    @if($errors->any()) <div class="alert alert-danger border-0 shadow-sm">{{ $errors->first() }}</div> @endif

    <section class="ms-hero mb-4">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-3" style="position:relative;z-index:1">
            <div>
                <div class="ms-kicker">Orden de muestra</div>
                <div class="d-flex align-items-center flex-wrap gap-2 mt-1">
                    <h2 class="ms-title">{{ $order->numero_orden }}</h2>
                    <span class="ms-pill">MUESTRA</span>
                    <span class="ms-pill">{{ $order->estado }}</span>
                </div>
                <div class="ms-sub mt-1">{{ \Carbon\Carbon::parse($order->fecha_pedido)->format('d/m/Y') }} · {{ $order->client->razon_social ?? 'MUESTRA (sin cliente)' }}</div>
            </div>
            <div class="text-end">
                <div class="ms-kicker">Avance de entrega</div>
                <div style="font-size:30px;font-weight:850">{{ $requested > 0 ? number_format(($delivered/$requested)*100,0) : 0 }}%</div>
            </div>
        </div>
        <div class="mt-4" style="height:8px;border-radius:20px;background:rgba(255,255,255,.2);overflow:hidden;position:relative;z-index:1">
            <div style="height:100%;width:{{ $requested > 0 ? min(100,($delivered/$requested)*100) : 0 }}%;background:#7ce0b0;border-radius:20px"></div>
        </div>
    </section>

    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3"><div class="ms-stat"><small>Productos</small><strong>{{ $order->details->count() }}</strong></div></div>
        <div class="col-6 col-lg-3"><div class="ms-stat"><small>Unidades solicitadas</small><strong>{{ number_format($requested,2) }}</strong></div></div>
        <div class="col-6 col-lg-3"><div class="ms-stat"><small>Unidades entregadas</small><strong>{{ number_format($delivered,2) }}</strong></div></div>
        <div class="col-6 col-lg-3"><div class="ms-stat"><small>Líneas completas</small><strong>{{ $completedLines }} / {{ $order->details->count() }}</strong></div></div>
    </div>

    <section class="ms-card mb-4">
        <div class="ms-card-head">
            <h5>Información de la muestra</h5>
            @if($isAdmin)<span class="ms-status ok">Edición administrador</span>@else<span class="ms-status">Solo consulta</span>@endif
        </div>
        <div class="ms-card-body">
            @if($isAdmin)
                <form method="POST" action="{{ route('muestras.datos', $order) }}">
                    @csrf @method('PUT')
                    <div class="row g-3">
                        <div class="col-md-5">
                            <label class="ms-label">Cliente (opcional)</label>
                            <select name="client_id" class="ms-control">
                                <option value="">MUESTRA (sin cliente)</option>
                                @foreach($clients as $client)
                                    <option value="{{ $client->id }}" @selected($order->client_id == $client->id)>{{ $client->razon_social }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-7">
                            <label class="ms-label">Observaciones / detalles</label>
                            <input type="text" name="observaciones" class="ms-control" value="{{ $order->observaciones }}" placeholder="Necesidades o detalles de esta muestra...">
                        </div>
                    </div>
                    <div class="text-end mt-3"><button class="ms-btn ms-btn-primary">Guardar información</button></div>
                </form>
            @else
                <div class="row g-3">
                    <div class="col-md-5"><label class="ms-label">Cliente</label><div class="fw-bold">{{ $order->client->razon_social ?? 'MUESTRA (sin cliente)' }}</div></div>
                    <div class="col-md-7"><label class="ms-label">Observaciones / detalles</label><div class="ms-note">{{ $order->observaciones ?: 'Sin observaciones registradas.' }}</div></div>
                </div>
            @endif
        </div>
    </section>

    <section class="ms-card mb-4">
        <div class="ms-card-head">
            <div><h5>Detalle de productos</h5><div class="text-muted mt-1" style="font-size:12px">Cantidades solicitadas, stock disponible y salida real.</div></div>
            <span class="ms-status">{{ $order->details->count() }} productos</span>
        </div>
        <div class="table-responsive">
            <table class="ms-table">
                <thead><tr><th>Producto</th><th class="text-end">Solicitado</th><th class="text-end">Stock actual</th><th>Cantidad que sale</th><th>Estado</th>@if($isAdmin)<th></th>@endif</tr></thead>
                <tbody>
                @forelse($order->details as $detail)
                    <tr>
                        <td><div class="ms-product">{{ $detail->product->nombre ?? 'Producto no disponible' }}</div><div class="ms-sku">{{ $detail->product->sku ?? '' }}</div></td>
                        <td class="text-end fw-bold">{{ number_format((float)$detail->cantidad_solicitada,2) }}</td>
                        <td class="text-end ms-stock">{{ number_format((float)($detail->product->stock ?? 0),2) }}</td>
                        <td>
                            @if($isAdmin)
                                <form method="POST" action="{{ route('muestras.salida', $detail) }}" class="d-flex align-items-center gap-2">
                                    @csrf @method('PUT')
                                    <input type="number" name="cantidad_despachada" class="ms-qty" min="0" max="{{ $detail->cantidad_solicitada }}" step="0.01" value="{{ $detail->cantidad_despachada }}" required>
                                    <button class="ms-btn ms-btn-save">Guardar</button>
                                </form>
                            @else
                                <strong>{{ number_format((float)$detail->cantidad_despachada,2) }}</strong>
                            @endif
                        </td>
                        <td>
                            @php($st = $detail->estado_item)
                            <span class="ms-status {{ $st === 'COMPLETO' ? 'ok' : ($st === 'PARCIAL' ? 'partial' : '') }}">{{ $st }}</span>
                        </td>
                        @if($isAdmin)<td></td>@endif
                    </tr>
                @empty
                    <tr><td colspan="{{ $isAdmin ? 6 : 5 }}" class="text-center text-muted py-5">Esta muestra todavía no tiene productos.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>

    @if($isAdmin && $order->estado !== 'COMPLETO')
    <section class="ms-card">
        <div class="ms-card-head"><h5>Agregar producto a la muestra</h5></div>
        <div class="ms-card-body">
            <form method="POST" action="{{ route('muestras.producto', $order) }}" class="row g-3 align-items-end">
                @csrf
                <div class="col-md-8">
                    <label class="ms-label">Producto</label>
                    <select name="product_id" class="ms-control" required>
                        <option value="">Seleccionar producto...</option>
                        @foreach($products as $product)
                            @if(!$order->details->contains('product_id', $product->id))
                                <option value="{{ $product->id }}">{{ $product->sku }} — {{ $product->nombre }} (Stock: {{ number_format((float)$product->stock,2) }})</option>
                            @endif
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2"><label class="ms-label">Cantidad solicitada</label><input type="number" name="cantidad_solicitada" class="ms-control" min="0.01" step="0.01" required></div>
                <div class="col-md-2"><button class="ms-btn ms-btn-primary w-100">+ Agregar</button></div>
            </form>
        </div>
    </section>
    @endif
</div>
@endsection
