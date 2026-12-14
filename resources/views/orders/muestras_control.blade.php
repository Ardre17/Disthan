@extends('layouts.app')

@section('content')
<style>
/* Estilos simples y aislados de la navegación global */
.ms-wrap,.ms-wrap *{box-sizing:border-box}
.ms-wrap{padding:18px;background:#f5f6f8;min-height:100vh;color:#263445}
.ms-head{display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap;background:#fff;border:1px solid #e1e5ea;border-radius:8px;padding:14px 18px;margin-bottom:14px}
.ms-head-left{display:flex;align-items:center;gap:12px}.ms-logo{display:flex;align-items:center;justify-content:center;width:48px;height:42px}.ms-logo img{max-width:100%;max-height:100%;object-fit:contain}
.ms-title{font-size:18px;font-weight:700;color:#243b53;margin:0}.ms-sub{font-size:12px;color:#718096;margin-top:3px}
.ms-actions{display:flex;gap:8px;flex-wrap:wrap}.ms-btn{border:1px solid #d5dce4;border-radius:5px;padding:8px 12px;font-size:12px;font-weight:600;display:inline-flex;align-items:center;justify-content:center;gap:6px;text-decoration:none;background:#fff;color:#334e68;cursor:pointer}.ms-btn-primary{background:#24476b;border-color:#24476b;color:#fff}.ms-btn-save{background:#edf5ff;color:#245b91;border-color:#cbdcf0}
.ms-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px;margin-bottom:14px}.ms-kpi{background:#fff;border:1px solid #e1e5ea;border-radius:7px;padding:12px}.ms-kpi small{display:block;color:#718096;font-size:10px;text-transform:uppercase;font-weight:700}.ms-kpi strong{display:block;color:#243b53;font-size:19px;margin-top:4px}
.ms-band{display:flex;justify-content:space-between;align-items:center;gap:14px;flex-wrap:wrap;background:#fff;border:1px solid #e1e5ea;border-radius:7px;padding:12px 14px;margin-bottom:14px}.ms-person small{display:block;color:#718096;font-size:10px;text-transform:uppercase;font-weight:700}.ms-person b{display:block;color:#334e68;font-size:13px}.ms-person .names{font-size:11px;color:#718096;margin-top:3px}.ms-progress{min-width:200px;flex:1;max-width:420px}.ms-progress-top{display:flex;justify-content:space-between;font-size:11px;color:#526780;margin-bottom:5px}.ms-bar{height:7px;background:#e9edf2;border-radius:8px;overflow:hidden}.ms-bar i{display:block;height:100%;background:#299764}
.ms-card{background:#fff;border:1px solid #e1e5ea;border-radius:7px;margin-bottom:14px;overflow:hidden}.ms-card-head{padding:11px 14px;border-bottom:1px solid #e8edf2;display:flex;justify-content:space-between;align-items:center;gap:12px;background:#fafbfc}.ms-card-head h5{font-size:12px;font-weight:700;margin:0;color:#334e68}.ms-card-body{padding:14px}
.ms-label{display:block;font-size:10px;font-weight:700;text-transform:uppercase;color:#526780;margin-bottom:5px}.ms-control{border:1px solid #d5dce4;border-radius:5px;padding:8px 10px;min-height:35px;width:100%;font-size:12px;color:#263445;background:#fff}.ms-table{width:100%;border-collapse:collapse;font-size:12px}.ms-table thead th{background:#f6f8fa;color:#526780;font-size:10px;text-transform:uppercase;font-weight:700;padding:9px 10px;border-bottom:1px solid #e1e5ea;white-space:nowrap;text-align:left}.ms-table tbody td{padding:9px 10px;border-bottom:1px solid #edf0f3;vertical-align:middle;color:#263445}.ms-product{font-weight:700;color:#334e68}.ms-sku{font-size:10px;color:#8795a5;margin-top:3px}.ms-stock{display:inline-flex;align-items:center;justify-content:flex-end;min-width:74px;padding:6px 9px;border-radius:6px;font-weight:800;font-variant-numeric:tabular-nums;border:1px solid transparent}
.ms-stock.good{background:#e7f6ed;color:#187443;border-color:#c8ead5}
.ms-stock.near{background:#fff5d9;color:#946200;border-color:#f4df9c}
.ms-stock.low{background:#fde9e8;color:#b42318;border-color:#f5c5c2}
.ms-table tbody tr:hover{background:#fafcff}
.ms-table tbody tr:last-child td{border-bottom:0}
.ms-armado-list{display:grid;gap:5px;min-width:145px}
.ms-armado-chip{display:inline-flex;align-items:center;gap:5px;padding:5px 8px;border-radius:6px;background:#eef7f1;color:#246b45;border:1px solid #d7ecdf;font-size:10px;font-weight:700}
.ms-empty{font-size:11px;color:#8a96a3;background:#f5f7f9;border-radius:5px;padding:5px 8px;display:inline-block}.ms-qty{max-width:115px;border:1px solid #d5dce4;border-radius:5px;padding:7px;text-align:right;width:100%;font-size:12px}.ms-status{display:inline-block;border-radius:4px;padding:4px 7px;font-size:10px;font-weight:700;background:#f0f2f5;color:#64748b;white-space:nowrap}.ms-status.ok{background:#e6f5ec;color:#237a4b}.ms-status.partial{background:#fff4db;color:#9a6700}.ms-label-btn{width:32px;height:32px;border:1px solid #d5dce4;border-radius:5px;display:inline-flex;align-items:center;justify-content:center;color:#245477;background:#fff;text-decoration:none;font-size:16px}.ms-note{background:#f8fafc;border:1px solid #e1e5ea;border-radius:5px;padding:10px;font-size:12px;white-space:pre-wrap}
@media(max-width:850px){.ms-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}.ms-table{min-width:850px}}
@media(max-width:600px){.ms-wrap{padding:10px}.ms-kpis{gap:7px}.ms-kpi{padding:9px}.ms-kpi strong{font-size:16px}.ms-card-body{padding:10px}}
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
            <div class="ms-logo"><img src="{{ asset('icons/valle-fertil-logo-transparente.png') }}" alt="Valle Fértil"></div>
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
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <span class="ms-status">{{ $order->details->count() }} productos</span>
                <span class="ms-stock good" style="min-width:auto;padding:4px 7px;font-size:10px">Suficiente</span>
                <span class="ms-stock near" style="min-width:auto;padding:4px 7px;font-size:10px">Cerca</span>
                <span class="ms-stock low" style="min-width:auto;padding:4px 7px;font-size:10px">Bajo</span>
            </div>
        </div>
        <div class="table-responsive">
            <table class="ms-table">
                <thead><tr><th>Producto</th><th>Armó</th><th class="text-end">Solicitado</th><th class="text-end">Stock actual</th><th>Cantidad que sale</th><th>Estado</th><th class="text-center">Etiqueta</th></tr></thead>
                <tbody>
                @forelse($order->details as $detail)
                    <tr>
                        <td><div class="ms-product">{{ $detail->product->nombre ?? 'Producto no disponible' }}</div><div class="ms-sku">{{ $detail->product->sku ?? '' }}</div></td>
                        <td>
                            @php
                                $armadoresLinea = $msArmo($detail);
                            @endphp
                            @if(count($armadoresLinea))
                                <div class="ms-armado-list">
                                    @foreach($armadoresLinea as $armado)
                                        <span class="ms-armado-chip" title="{{ $armado['created_at'] ? \Carbon\Carbon::parse($armado['created_at'])->format('d/m/Y H:i') : '' }}">♙ {{ $armado['name'] }} · {{ number_format($armado['quantity'],2) }} un.</span>
                                    @endforeach
                                </div>
                            @else
                                <span class="ms-empty">Sin registrar</span>
                            @endif
                        </td>
                        <td class="text-end fw-bold">{{ number_format((float)$detail->cantidad_solicitada,2) }}</td>
                        @php
                            $stockActual = (float) ($detail->product->stock ?? 0);
                            $solicitadoLinea = (float) ($detail->cantidad_solicitada ?? 0);
                            $stockClass = $stockActual >= $solicitadoLinea
                                ? 'good'
                                : ($solicitadoLinea > 0 && $stockActual >= ($solicitadoLinea * 0.80) ? 'near' : 'low');
                        @endphp
                        <td class="text-end"><span class="ms-stock {{ $stockClass }}" title="Stock disponible frente a la cantidad solicitada">{{ number_format($stockActual,2) }}</span></td>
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
