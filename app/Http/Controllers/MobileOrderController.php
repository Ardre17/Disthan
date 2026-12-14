@extends('layouts.app')

@section('content')
<style>
.ms-wrap{max-width:1500px;margin:0 auto;padding:18px clamp(10px,1.5vw,22px) 42px;color:#172554;background:#f4f7fb;min-height:100vh}
.ms-crumb{font-size:11px;color:#8292a8;margin:0 0 12px}.ms-crumb b{color:#315477}
.ms-head{display:flex;justify-content:space-between;align-items:center;gap:14px;flex-wrap:wrap;background:#fff;border:1px solid #e1eaf5;border-radius:14px;padding:16px 18px;margin-bottom:14px;box-shadow:0 4px 14px rgba(15,45,80,.04);position:relative}
.ms-head:before{content:"";position:absolute;left:0;top:0;bottom:0;width:4px;border-radius:14px 0 0 14px;background:#2563eb}
.ms-head-left{display:flex;align-items:center;gap:12px}.ms-logo{width:43px;height:43px;border-radius:12px;background:linear-gradient(135deg,#2563eb,#123c78);display:grid;place-items:center;color:white;font-size:21px}
.ms-title{font-size:19px;font-weight:800;color:#102e5b;margin:0}.ms-sub{font-size:12px;color:#64748b;margin-top:3px}
.ms-actions{display:flex;gap:8px;flex-wrap:wrap}.ms-btn{border:1px solid #d9e4f0;border-radius:9px;padding:8px 12px;font-size:11px;font-weight:750;display:inline-flex;align-items:center;justify-content:center;gap:6px;text-decoration:none;background:#fff;color:#315477;cursor:pointer}.ms-btn:hover{filter:brightness(.97);color:#1d4ed8}.ms-btn-primary{background:#1f6fb5;border-color:#1f6fb5;color:#fff}.ms-btn-primary:hover{color:#fff;background:#195d99}.ms-btn-save{background:#eaf3ff;color:#1765a8;border-color:#d2e5fa}
.ms-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:9px;margin-bottom:12px}
.ms-kpi{background:#fff;border:1px solid #e1eaf5;border-radius:12px;padding:12px 14px;display:flex;align-items:center;gap:11px;min-width:0}
.ms-kpi-icon{width:35px;height:35px;border-radius:10px;background:#eaf2ff;color:#2563eb;display:grid;place-items:center;font-size:16px;flex-shrink:0}
.ms-kpi small{display:block;color:#718096;font-size:9px;text-transform:uppercase;letter-spacing:.06em;font-weight:800}.ms-kpi strong{display:block;color:#17365f;font-size:19px;font-weight:850;margin-top:2px}
.ms-band{display:flex;justify-content:space-between;align-items:center;gap:14px;flex-wrap:wrap;background:#fff;border:1px solid #e1eaf5;border-radius:12px;padding:13px 16px;margin-bottom:12px}
.ms-person{display:flex;align-items:center;gap:10px;min-width:0}.ms-person-icon{width:36px;height:36px;border-radius:50%;background:#eaf2ff;color:#1d5b9e;display:grid;place-items:center;font-size:17px}
.ms-person small{display:block;color:#718096;font-size:10px;text-transform:uppercase;letter-spacing:.06em;font-weight:800}.ms-person b{display:block;color:#17365f;font-size:13px}.ms-person .names{font-size:11px;color:#64748b;margin-top:2px}
.ms-progress{min-width:220px;flex:1;max-width:430px}.ms-progress-top{display:flex;justify-content:space-between;font-size:11px;color:#526780;font-weight:700;margin-bottom:6px}.ms-bar{height:7px;background:#e7edf5;border-radius:99px;overflow:hidden}.ms-bar i{display:block;height:100%;background:#20a36b;border-radius:99px}
.ms-card{background:#fff;border:1px solid #e1eaf5;border-radius:13px;box-shadow:0 4px 14px rgba(15,45,80,.035);margin-bottom:12px;overflow:hidden}
.ms-card-head{padding:13px 17px;border-bottom:1px solid #edf1f6;display:flex;justify-content:space-between;align-items:center;gap:12px;background:#fff}
.ms-card-head h5{font-size:12px;font-weight:850;margin:0;color:#17365f;text-transform:uppercase;letter-spacing:.045em}
.ms-card-body{padding:17px}
.ms-label{display:block;font-size:10px;font-weight:800;letter-spacing:.045em;text-transform:uppercase;color:#718096;margin-bottom:6px}
.ms-control{border:1px solid #d8e1ec;border-radius:8px;padding:9px 11px;min-height:39px;width:100%;font-size:12px;color:#263b55;background:#fff}
.ms-control:focus{outline:none;border-color:#3684c7;box-shadow:0 0 0 3px rgba(54,132,199,.12)}
.ms-table{width:100%;border-collapse:collapse}
.ms-table thead th{background:#f3f6fa;color:#64748b;font-size:9px;text-transform:uppercase;letter-spacing:.055em;font-weight:850;padding:11px 12px;border-bottom:1px solid #e4ebf3;white-space:nowrap;text-align:left}
.ms-table tbody td{padding:12px;border-bottom:1px solid #edf1f6;font-size:12px;vertical-align:middle;color:#334155}
.ms-table tbody tr:last-child td{border-bottom:0}.ms-table tbody tr:hover td{background:#fbfdff}
.ms-product{font-weight:800;color:#203b5c}.ms-sku{font-size:10px;color:#8493a5;margin-top:3px}
.ms-stock{font-weight:800;color:#287c58}.ms-qty{max-width:125px;border:1px solid #d8e1ec;border-radius:8px;padding:7px 9px;font-weight:800;text-align:right;width:100%;font-size:12px}
.ms-status{display:inline-flex;border-radius:30px;padding:5px 9px;font-size:9px;font-weight:850;background:#eef2f7;color:#64748b;white-space:nowrap}.ms-status.ok{background:#e5f7ed;color:#16804b}.ms-status.partial{background:#fff4d8;color:#a66a00}
.ms-label-btn{width:30px;height:30px;border:1px solid #d5e3f2;border-radius:8px;display:inline-grid;place-items:center;color:#1d66a5;background:#f8fbff;text-decoration:none;font-size:15px}.ms-label-btn:hover{background:#eaf3ff;color:#164f83}
.ms-note{border-radius:9px;background:#f7f9fc;border:1px solid #e6edf4;padding:11px 13px;color:#50647c;font-size:12px;white-space:pre-wrap;min-height:39px}
@media(max-width:900px){.ms-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:600px){.ms-wrap{padding:12px 8px 30px}.ms-kpis{grid-template-columns:repeat(2,minmax(0,1fr));gap:7px}.ms-kpi{padding:10px}.ms-kpi strong{font-size:17px}.ms-card-body{padding:12px}.ms-table{min-width:850px}.ms-progress{min-width:100%;max-width:none}}
</style>

@php
    $isAdmin = strtolower(trim((string) (auth()->user()->role ?? ''))) === 'admin';
    $requested = (float) $order->details->sum('cantidad_solicitada');
    $delivered = (float) $order->details->sum('cantidad_despachada');
    $completedLines = $order->details->where('estado_item', 'COMPLETO')->count();

    // Lee el mismo registro compartido que alimenta la vista LOCAL y la vista móvil.
    // mobile_order_preparation_logs guarda cada avance (cantidad + user_id).
    $msArmadoPorDetalle = [];
    $msPersonas = [];
    $msDetailIds = $order->details->pluck('id')->filter()->values();

    if ($msDetailIds->isNotEmpty() && \Illuminate\Support\Facades\Schema::hasTable('mobile_order_preparation_logs')) {
        $msLogs = \Illuminate\Support\Facades\DB::table('mobile_order_preparation_logs as logs')
            ->leftJoin('users', 'users.id', '=', 'logs.user_id')
            ->whereIn('logs.order_detail_id', $msDetailIds)
            ->orderBy('logs.created_at')
            ->select('logs.order_detail_id', 'logs.quantity', 'logs.created_at', 'logs.user_id', 'users.name as user_name')
            ->get();

        foreach ($msLogs as $log) {
            $name = trim((string) ($log->user_name ?? ''));
            if ($name === '') $name = 'Usuario #' . ($log->user_id ?? '—');
            $detailId = (int) $log->order_detail_id;
            $msArmadoPorDetalle[$detailId][] = [
                'name' => $name,
                'quantity' => (float) ($log->quantity ?? 0),
                'created_at' => $log->created_at,
            ];
            $msPersonas[$name] = ($msPersonas[$name] ?? 0) + (float) ($log->quantity ?? 0);
        }
    }

    // Respaldo para cantidades antiguas guardadas en order_details sin historial detallado.
    $msMissingUserIds = $order->details
        ->filter(fn ($line) => empty($msArmadoPorDetalle[$line->id]) && is_numeric($line->preparado_por ?? null))
        ->pluck('preparado_por')->unique()->values();
    if ($msMissingUserIds->isNotEmpty()) {
        $msFallbackUsers = \Illuminate\Support\Facades\DB::table('users')->whereIn('id', $msMissingUserIds)->pluck('name', 'id');
        foreach ($order->details as $line) {
            if (!empty($msArmadoPorDetalle[$line->id]) || empty($line->preparado_por)) continue;
            $name = trim((string) ($msFallbackUsers[$line->preparado_por] ?? ''));
            if ($name === '') continue;
            $quantity = (float) ($line->cantidad_preparada ?? 0);
            $msArmadoPorDetalle[$line->id][] = ['name' => $name, 'quantity' => $quantity, 'created_at' => $line->fecha_preparacion ?? null];
            $msPersonas[$name] = ($msPersonas[$name] ?? 0) + $quantity;
        }
    }
    ksort($msPersonas);
    $msArmo = function ($item) use (&$msArmadoPorDetalle) {
        return $msArmadoPorDetalle[$item->id] ?? [];
    };
    $msPersonasN = count($msPersonas);
    $msPercent = $requested > 0 ? min(100, round(($delivered / $requested) * 100)) : 0;
@endphp

<div class="ms-wrap">
    <div class="ms-crumb">Operaciones &nbsp;/&nbsp; Pedidos &nbsp;/&nbsp; <b>Control de muestra</b></div>

    <div class="ms-head">
        <div class="ms-head-left">
            <div class="ms-logo">▣</div>
            <div>
                <h1 class="ms-title">Control de muestra</h1>
                <div class="ms-sub">Seguimiento de productos, cantidades entregadas y personal que armó la orden.</div>
            </div>
        </div>
        <div class="ms-actions">
            <a href="{{ route('orders.index') }}" class="ms-btn">← Volver a pedidos</a>
            <a href="{{ route('orders.pdf', $order) }}" target="_blank" class="ms-btn ms-btn-primary">▤ PDF del pedido</a>
        </div>
    </div>

    @if(session('success')) <div class="alert alert-success border-0 shadow-sm">{{ session('success') }}</div> @endif
    @if(session('error')) <div class="alert alert-danger border-0 shadow-sm">{{ session('error') }}</div> @endif
    @if($errors->any()) <div class="alert alert-danger border-0 shadow-sm">{{ $errors->first() }}</div> @endif

    <div class="ms-kpis">
        <div class="ms-kpi"><div class="ms-kpi-icon">▦</div><div><small>Productos</small><strong>{{ $order->details->count() }}</strong></div></div>
        <div class="ms-kpi"><div class="ms-kpi-icon">▤</div><div><small>Unidades solicitadas</small><strong>{{ number_format($requested,2) }}</strong></div></div>
        <div class="ms-kpi"><div class="ms-kpi-icon">✓</div><div><small>Unidades entregadas</small><strong>{{ number_format($delivered,2) }}</strong></div></div>
        <div class="ms-kpi"><div class="ms-kpi-icon">◎</div><div><small>Líneas completas</small><strong>{{ $completedLines }} / {{ $order->details->count() }}</strong></div></div>
    </div>

    <div class="ms-band">
        <div class="ms-person">
            <div class="ms-person-icon">♙</div>
            <div>
                <small>Personal que armó la orden</small>
                <b>{{ $msPersonasN > 0 ? $msPersonasN . ($msPersonasN === 1 ? ' persona' : ' personas') : 'Sin registrar' }}</b>
                <div class="names">
                    @if($msPersonasN > 0)
                        @foreach($msPersonas as $personName => $units){{ $personName }} ({{ number_format($units,2) }} un.)@if(!$loop->last) · @endif @endforeach
                    @else
                        El nombre aparecerá cuando se registre el armado de los productos.
                    @endif
                </div>
            </div>
        </div>
        <div class="ms-progress">
            <div class="ms-progress-top"><span>Progreso de entrega</span><b>{{ $msPercent }}%</b></div>
            <div class="ms-bar"><i style="width:{{ $msPercent }}%"></i></div>
        </div>
        <div><span class="ms-status {{ $order->estado === 'COMPLETO' ? 'ok' : 'partial' }}">{{ $order->estado }}</span></div>
    </div>

    <section class="ms-card mb-4">
        <div class="ms-card-head">
            <h5>Datos de la orden · {{ $order->numero_orden }}</h5>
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
                <thead><tr><th>Producto</th><th>Armó</th><th class="text-end">Solicitado</th><th class="text-end">Stock actual</th><th>Cantidad que sale</th><th>Estado</th><th class="text-center">Etiqueta</th></tr></thead>
                <tbody>
                @forelse($order->details as $detail)
                    <tr>
                        <td><div class="ms-product">{{ $detail->product->nombre ?? 'Producto no disponible' }}</div><div class="ms-sku">{{ $detail->product->sku ?? '' }}</div></td>
                        <td>
                            @php($armadoresLinea = $msArmo($detail))
                            @if(count($armadoresLinea))
                                <div style="display:grid;gap:5px;min-width:145px">
                                    @foreach($armadoresLinea as $armado)
                                        <span class="ms-status ok" title="{{ $armado['created_at'] ? \Carbon\Carbon::parse($armado['created_at'])->format('d/m/Y H:i') : '' }}">♙ {{ $armado['name'] }} · {{ number_format($armado['quantity'],2) }} un.</span>
                                    @endforeach
                                </div>
                            @else
                                <span class="text-muted" style="font-size:11px">Sin registrar</span>
                            @endif
                        </td>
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
                        <td class="text-center">
                            <a href="{{ route('orders.etiqueta.local', $detail) }}" target="_blank" rel="noopener" class="ms-label-btn" title="Imprimir etiqueta" aria-label="Imprimir etiqueta">▤</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-5">Esta muestra todavía no tiene productos.</td></tr>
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
