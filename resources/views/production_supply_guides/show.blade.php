@extends('layouts.app')
@section('content')
<style>
.sg-page{--blue:#2563eb;--blue-dark:#1746a2;--line:#e5eaf1;--muted:#718096;color:#172033}
.sg-i{flex:0 0 auto;vertical-align:-3px}
.sg-bar{background:transparent;color:#172033;border-radius:0;padding:5px 0 16px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;border-bottom:1px solid var(--line)}
.sg-bar h2{font-size:1.35rem;margin:0;font-weight:750;color:#172033;display:flex;align-items:center;gap:10px}.sg-bar h2 svg{color:var(--blue)}
.sg-bar .sub{color:#718096;font-size:.84rem;margin-top:4px}.sg-bar .acts{display:flex;gap:8px;flex-wrap:wrap}
.sg-bar a{display:inline-flex;align-items:center;gap:7px;font-size:.8rem;border-radius:9px;padding:9px 14px;text-decoration:none;border:1px solid #dce4ef;color:#2459b3;background:#fff;font-weight:650}
.sg-bar a:first-child{order:2;background:var(--blue);border-color:var(--blue);color:#fff}.sg-bar a:hover{filter:brightness(.97)}
.sg-kpis{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:10px;margin:14px 0}
.sg-kpi{background:#fff;border:1px solid var(--line);border-radius:12px;padding:12px 14px;display:flex;align-items:center;gap:12px}
.sg-kpi .ic{width:40px;height:40px;border-radius:50%;background:#eaf1ff;color:#2563eb;display:flex;align-items:center;justify-content:center}
.sg-kpi .lbl{font-size:.68rem;text-transform:uppercase;letter-spacing:.45px;color:var(--muted);font-weight:700}.sg-kpi .val{font-size:1.35rem;color:#172033;line-height:1.2;font-weight:750}
.sg-kpi.warn .ic{background:#fff3dc;color:#c2830b}.sg-kpi.ok .ic{background:#e3f7eb;color:#159451}.sg-kpi.bad .ic{background:#ffeded;color:#dc3545}.sg-kpi.bad .val{color:#dc3545}
.sg-card{background:#fff;border:1px solid var(--line);border-radius:13px;overflow:hidden;box-shadow:0 2px 7px rgba(28,49,79,.035);margin-bottom:14px}
.sg-sec{background:#fff;border-bottom:1px solid var(--line);padding:13px 17px;font-size:.91rem;font-weight:750;color:#1d355b;display:flex;align-items:center;gap:9px}.sg-sec svg{color:var(--blue)}
.sg-body{padding:14px 17px}
.sg-table{width:100% !important;min-width:760px;margin:0;border-collapse:collapse}
.sg-table thead th{background:#f7f9fc;color:#657286;font-size:.68rem;text-transform:uppercase;letter-spacing:.4px;font-weight:750;border:0;border-bottom:1px solid var(--line);padding:11px 10px;text-align:center;vertical-align:middle}
.sg-table thead th .th-in{display:inline-flex;align-items:center;gap:6px;justify-content:center}.sg-table tbody td{padding:11px 10px;border-color:#edf0f5;vertical-align:middle;font-size:.82rem;text-align:center}
.sg-table tbody td.left,.sg-table thead th.left{text-align:left;padding-left:16px}.sg-table tbody tr:hover{background:#f9fbff}.sg-table tr.sg-low{background:#fff5f4}.sg-mono{font-family:ui-monospace,Consolas,monospace}
.sg-badge{display:inline-flex;align-items:center;gap:6px;padding:5px 10px;border-radius:20px;font-size:.68rem;font-weight:750;text-transform:uppercase}.sg-badge::before{content:"";width:7px;height:7px;border-radius:50%;background:currentColor}.sg-badge.borr{background:#fff3d6;color:#9a6700}.sg-badge.conf{background:#e3f7eb;color:#16834b}
.sg-tipo{display:inline-block;background:#eaf1ff;color:#2459b3;border-radius:6px;padding:4px 9px;font-size:.68rem;font-weight:750;text-transform:uppercase}.sg-neg{color:#dc3545;font-weight:750}
.sg-qty-wrap{display:flex;justify-content:center}.sg-qty-wrap .input-group{max-width:150px;flex-wrap:nowrap}.sg-qty-wrap .input-group-text{background:#f5f8fc;border-color:#e1e6ee;color:#526174;padding:0 9px}.sg-qty-wrap .form-control{font-family:ui-monospace,Consolas,monospace;text-align:center;border-color:#e1e6ee;min-width:0;border-radius:0 8px 8px 0}.sg-qty-wrap .form-control:focus{border-color:#8bb2ff;box-shadow:0 0 0 .16rem rgba(37,99,235,.1)}
.sg-obs .input-group-text{background:#f5f8fc;border-color:#e1e6ee;color:#526174;align-items:flex-start;padding-top:10px}.sg-obs .form-control{border-color:#e1e6ee;border-radius:0 8px 8px 0}.sg-obs .form-control:focus{border-color:#8bb2ff;box-shadow:0 0 0 .16rem rgba(37,99,235,.1)}
.sg-done{display:flex;align-items:center;gap:10px;background:#e7f7ed;border:1px solid #c9ecd6;color:#16834b;border-radius:9px;padding:12px 15px;font-weight:650}
.sg-info{background:#f0f6ff;border:1px solid #d9e7ff;border-left:3px solid var(--blue);color:#365477;border-radius:10px;padding:12px 15px;font-size:.83rem;display:flex;align-items:center;gap:10px;margin-top:12px}
.sg-actions{display:flex;gap:9px;flex-wrap:wrap;align-items:center;justify-content:flex-end;padding:13px 17px;background:#fafbfd;border-top:1px solid var(--line)}
.sg-btn,.sg-btn-o,.sg-btn-d{display:inline-flex;align-items:center;gap:7px;white-space:nowrap;border-radius:9px;font-size:.8rem;padding:9px 14px;cursor:pointer;line-height:1.2;font-weight:650}
.sg-btn-o{background:#fff;border:1px solid #dce4ef;color:#2459b3}.sg-btn-o:hover{background:#f5f8ff;color:#1746a2}.sg-btn-d{background:var(--blue);border:1px solid var(--blue);color:#fff}.sg-btn-d:hover{background:#1d4ed8;color:#fff}
.sg-actions form{display:flex;align-items:center;margin:0!important}
.sg-actions .btn.sg-btn-o,.sg-actions .btn.sg-btn-d,.sg-actions .btn.sg-btn-danger{appearance:none!important;-webkit-appearance:none!important;display:inline-flex!important;align-items:center!important;justify-content:center!important;gap:8px!important;min-height:40px!important;padding:9px 14px!important;border-radius:9px!important;font-family:inherit!important;font-size:.8rem!important;font-weight:700!important;line-height:1.2!important;text-decoration:none!important;white-space:nowrap!important;box-shadow:none!important;transition:background .15s ease,border-color .15s ease,transform .15s ease!important}
.sg-actions .btn.sg-btn-o{background:#fff!important;border:1px solid #dce4ef!important;color:#2459b3!important}
.sg-actions .btn.sg-btn-o:hover{background:#f3f7ff!important;border-color:#b9ccef!important;color:#1746a2!important}
.sg-actions .btn.sg-btn-danger{background:#fff!important;border:1px solid #f1b8bd!important;color:#b42332!important}
.sg-actions .btn.sg-btn-danger:hover{background:#fff1f2!important;border-color:#e99aa2!important;color:#8f1724!important}
.sg-actions .btn.sg-btn-d{background:var(--blue)!important;border:1px solid var(--blue)!important;color:#fff!important;box-shadow:0 2px 5px rgba(37,99,235,.16)!important}
.sg-actions .btn.sg-btn-d:hover{background:#1d4ed8!important;border-color:#1d4ed8!important;transform:translateY(-1px)!important}
.sg-actions .btn svg{width:15px;height:15px;flex:0 0 auto}
.sg-prod-table{min-width:900px}.sg-prod-table td:first-child{font-weight:750;color:#1756b7;font-family:ui-monospace,Consolas,monospace}
@media(max-width:768px){.sg-bar{align-items:flex-start}.sg-bar .acts{width:100%}.sg-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}.sg-body{padding:12px}.sg-actions{justify-content:flex-start}.sg-prod-table{min-width:900px}}
</style>

@php
    $ico = function (string $n, int $s = 15) {
        $p = [
            'clipboard' => '<path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><rect x="8" y="2" width="8" height="4" rx="1"/>',
            'layers'    => '<polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/>',
            'box'       => '<path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/>',
            'chart'     => '<line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/>',
            'db'        => '<ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"/><path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"/>',
            'down'      => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>',
            'calc'      => '<rect x="4" y="2" width="16" height="20" rx="2"/><line x1="8" y1="6" x2="16" y2="6"/><line x1="8" y1="10" x2="8.01" y2="10"/><line x1="12" y1="10" x2="12.01" y2="10"/><line x1="16" y1="10" x2="16.01" y2="10"/><line x1="8" y1="14" x2="8.01" y2="14"/><line x1="12" y1="14" x2="12.01" y2="14"/><line x1="16" y1="14" x2="16.01" y2="14"/><line x1="8" y1="18" x2="16" y2="18"/>',
            'scale'     => '<line x1="12" y1="3" x2="12" y2="21"/><polyline points="5 8 12 3 19 8"/><path d="M5 8l-3 7a4 4 0 0 0 6 0z"/><path d="M19 8l-3 7a4 4 0 0 0 6 0z"/>',
            'activity'  => '<polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>',
            'alert'     => '<path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>',
            'pdf'       => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/>',
            'back'      => '<line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/>',
            'save'      => '<path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/>',
            'check'     => '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>',
            'edit'      => '<path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/>',
            'list'      => '<line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/>',
            'info'      => '<circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/>',
            'calendar'  => '<rect x="3" y="4" width="18" height="17" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>',
        ][$n] ?? '';
        return new \Illuminate\Support\HtmlString('<svg class="sg-i" width="'.$s.'" height="'.$s.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">'.$p.'</svg>');
    };

    $sgBorrador = $guide->estado === 'BORRADOR';
    $sgInsuf = $guide->items->filter(function ($i) use ($stockByItem) {
        $s = $stockByItem[$i->id] ?? null;
        return $s !== null && $s < (float) $i->cantidad_final;
    })->count();
@endphp

<div class="container py-4 sg-page">
    @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif

    <div class="small mb-2"><a href="{{ route('production-supply-guides.index') }}" class="text-decoration-none" style="color:#2563eb">Guías de salida</a><span class="text-muted mx-2">/</span><span class="text-muted">{{ $guide->productionOrder->number }}</span></div>
    <div class="sg-bar">
        <div>
            <h2>{{ $ico('clipboard', 22) }} Detalle de guía de salida <span class="sg-badge {{ $sgBorrador ? 'borr' : 'conf' }}">{{ $guide->estado }}</span></h2>
            <div class="sub">Orden de Producción: {{ $guide->productionOrder->number }} · {{ $guide->productionOrder->product?->nombre }}</div>
        </div>
        <div class="acts">
            <a href="{{ route('production-supply-guides.index') }}">{{ $ico('back', 14) }} Volver</a>
            <a href="{{ route('production-supply-guides.pdf', $guide) }}" target="_blank">{{ $ico('pdf', 14) }} Descargar PDF</a>
        </div>
    </div>

    <div class="sg-card mt-3">
        <div class="sg-sec">{{ $ico('list', 16) }} Información de producción</div>
        <div class="table-responsive">
            <table class="table sg-table sg-prod-table align-middle mb-0">
                <thead><tr><th class="left">OP</th><th class="left">Producto</th><th>Producción real</th><th>Estado OP</th><th>Fecha finalización</th><th>Guía N.º</th><th>Fecha confirmación</th></tr></thead>
                <tbody><tr>
                    <td class="left">{{ $guide->productionOrder->number }}</td>
                    <td class="left">{{ $guide->productionOrder->product?->nombre ?? '—' }}</td>
                    <td>{{ number_format((float)$guide->cantidad_producida,2) }}</td>
                    <td><span class="sg-badge conf">FINALIZADA</span></td>
                    <td>{{ $guide->productionOrder->supplies_eligible_at ? \Carbon\Carbon::parse($guide->productionOrder->supplies_eligible_at)->format('d/m/Y H:i') : '—' }}</td>
                    <td>GS-{{ str_pad((string)$guide->id,6,'0',STR_PAD_LEFT) }}</td>
                    <td>{{ $guide->confirmed_at ? $guide->confirmed_at->format('d/m/Y H:i') : 'Pendiente' }}</td>
                </tr></tbody>
            </table>
        </div>
    </div>

    <div class="sg-kpis">
        <div class="sg-kpi"><div class="ic">{{ $ico('chart', 20) }}</div><div><div class="lbl">Cantidad real finalizada</div><div class="val">{{ number_format((float)$guide->cantidad_producida, 2) }}</div></div></div>
        <div class="sg-kpi"><div class="ic">{{ $ico('box', 20) }}</div><div><div class="lbl">Suministros</div><div class="val">{{ $guide->items->count() }}</div></div></div>
        <div class="sg-kpi {{ $sgBorrador ? 'warn' : 'ok' }}">
            <div class="ic">{{ $ico($sgBorrador ? 'edit' : 'check', 20) }}</div>
            <div><div class="lbl">Estado</div><div class="mt-1"><span class="sg-badge {{ $sgBorrador ? 'borr' : 'conf' }}">{{ $guide->estado }}</span></div></div>
        </div>
        <div class="sg-kpi {{ $sgInsuf > 0 ? 'bad' : 'ok' }}"><div class="ic">{{ $ico($sgInsuf > 0 ? 'alert' : 'check', 20) }}</div><div><div class="lbl">Con stock insuficiente</div><div class="val">{{ $sgInsuf }}</div></div></div>
    </div>

    <div class="sg-card">
        <div class="sg-sec">{{ $ico('box', 16) }} Detalle de suministros</div>

        @if($sgBorrador)
        <form id="guideForm" method="POST" action="{{ route('production-supply-guides.update', $guide) }}">@csrf @method('PUT')
        @endif
            <div class="table-responsive">
                <table class="table sg-table align-middle">
                    <colgroup>
                        <col style="width:9%"><col style="width:23%"><col style="width:12%"><col style="width:11%"><col style="width:13%"><col style="width:17%"><col style="width:15%">
                    </colgroup>
                    <thead>
                        <tr>
                            <th><span class="th-in">{{ $ico('layers', 13) }} Tipo</span></th>
                            <th class="left"><span class="th-in">{{ $ico('box', 13) }} Suministro</span></th>
                            <th><span class="th-in">{{ $ico('scale', 13) }} Consumo/unidad</span></th>
                            <th><span class="th-in">{{ $ico('calc', 13) }} Calculado</span></th>
                            <th><span class="th-in">{{ $ico('db', 13) }} Stock actual</span></th>
                            <th><span class="th-in">{{ $ico('down', 13) }} Cantidad a retirar</span></th>
                            <th><span class="th-in">{{ $ico('activity', 13) }} Saldo estimado</span></th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($guide->items as $item)
                        @php
                            $sgStock = $stockByItem[$item->id] ?? null;
                            $sgSaldo = $sgStock === null ? null : $sgStock - (float)$item->cantidad_final;
                        @endphp
                        <tr class="{{ $sgSaldo !== null && $sgSaldo < 0 ? 'sg-low' : '' }}">
                            <td><span class="sg-tipo">{{ $item->tipo }}</span></td>
                            <td class="left">{{ $item->material_nombre }}</td>
                            <td class="sg-mono">{{ number_format((float)$item->consumo_por_unidad, 4) }}</td>
                            <td class="sg-mono">{{ number_format((float)$item->cantidad_calculada, 2) }}</td>
                            <td class="sg-mono">{{ $sgStock === null ? 'No disponible' : number_format($sgStock, 2) }}</td>
                            <td>
                                @if($sgBorrador)
                                    <div class="sg-qty-wrap">
                                        <div class="input-group">
                                            <span class="input-group-text">{{ $ico('down', 14) }}</span>
                                            <input class="form-control" type="number" name="cantidades[{{ $item->id }}]" min="0.01" step="0.01" required value="{{ old('cantidades.'.$item->id, $item->cantidad_final) }}">
                                        </div>
                                    </div>
                                @else
                                    <span class="sg-mono">{{ number_format((float)$item->cantidad_final, 2) }}</span>
                                @endif
                            </td>
                            <td class="sg-mono {{ $sgSaldo !== null && $sgSaldo < 0 ? 'sg-neg' : '' }}">{{ $sgSaldo === null ? '—' : number_format($sgSaldo, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">La guía no tiene suministros configurados.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>

            <div class="sg-sec" style="border-top:1px solid var(--line)">{{ $ico('edit', 15) }} Observación</div>
            <div class="sg-body">
                @if($sgBorrador)
                    <div class="input-group sg-obs">
                        <span class="input-group-text">{{ $ico('edit', 15) }}</span>
                        <textarea class="form-control" name="observacion" rows="2" placeholder="Observaciones de la salida de suministros...">{{ old('observacion', $guide->observacion) }}</textarea>
                    </div>
                @else
                    <div>{{ $guide->observacion ?: '—' }}</div>
                @endif
            </div>
        @if($sgBorrador)
        </form>
        @endif

        @if($sgBorrador)
            <div class="sg-actions">
                <button type="submit" form="guideForm" class="btn sg-btn-o">{{ $ico('save', 15) }} Guardar borrador</button>
                <form method="POST" action="{{ route('production-supply-guides.destroy', $guide) }}" class="m-0" onsubmit="return confirm('¿Eliminar este borrador? Se borrarán sus detalles, no se modificará el stock y podrás generar otra guía para esta OP.');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn sg-btn-danger">{{ $ico('alert', 15) }} Eliminar borrador</button>
                </form>
                <form method="POST" action="{{ route('production-supply-guides.confirm', $guide) }}" class="m-0" onsubmit="return confirm('¿Confirmas la guía? Esta acción descontará stock y no podrá repetirse.');">@csrf<button class="btn sg-btn-d">{{ $ico('check', 15) }} Confirmar y descontar stock</button></form>
            </div>
        @else
            <div class="sg-body"><div class="sg-done">{{ $ico('check', 18) }} <span>Confirmada el {{ optional($guide->confirmed_at)->format('d/m/Y H:i') ?? '—' }}. Los movimientos ya fueron registrados.</span></div></div>
        @endif
    </div>


    @if(!$sgBorrador)
        <div class="sg-card">
            <div class="sg-sec">{{ $ico('activity', 16) }} Historial de movimientos</div>
            <div class="sg-body">
                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <div class="sg-kpi ok">
                            <div class="ic">{{ $ico('calendar', 18) }}</div>
                            <div>
                                <div class="lbl">Fecha de confirmación</div>
                                <div class="val" style="font-size:1.05rem">{{ optional($guide->confirmed_at)->format('d/m/Y') ?? '—' }}</div>
                                <small class="text-muted">{{ optional($guide->confirmed_at)->format('H:i') ?? '' }}</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-8">
                        <div class="sg-info h-100">
                            {{ $ico('check', 18) }}
                            <span>La confirmación registró las salidas de inventario. Los saldos siguientes corresponden al momento en que se confirmó esta guía.</span>
                        </div>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table sg-table align-middle">
                        <thead>
                            <tr>
                                <th class="left">Suministro</th>
                                <th>Movimiento</th>
                                <th>Cantidad salida</th>
                                <th>Stock anterior</th>
                                <th>Saldo posterior</th>
                                <th>Fecha</th>
                            </tr>
                        </thead>
                        <tbody>
                        @forelse($guide->items as $item)
                            <tr>
                                <td class="left">
                                    <strong>{{ $item->material_nombre }}</strong><br>
                                    <span class="sg-tipo">{{ $item->tipo }}</span>
                                </td>
                                <td><span class="badge bg-danger-subtle text-danger">SALIDA</span></td>
                                <td class="sg-mono">{{ number_format((float)$item->cantidad_final, 2) }}</td>
                                <td class="sg-mono">{{ $item->stock_before === null ? '—' : number_format((float)$item->stock_before, 2) }}</td>
                                <td class="sg-mono fw-bold">{{ $item->saldo_post === null ? '—' : number_format((float)$item->saldo_post, 2) }}</td>
                                <td class="sg-mono">{{ optional($guide->confirmed_at)->format('d/m/Y H:i') ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted">No hay detalles de movimiento para mostrar.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    <div class="sg-info">{{ $ico('info', 18) }} <span>Las cantidades sugeridas se calculan con el consumo configurado por unidad. Guardar el borrador <strong>no descuenta stock</strong>; solo al confirmar se registran los movimientos.</span></div>
</div>
@endsection