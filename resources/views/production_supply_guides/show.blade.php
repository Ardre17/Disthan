@extends('layouts.app')
@section('content')
<style>
    .sg-page{--navy:#1e3a5f;--navy-2:#2b4c7a;--line:#dde3ec;--bg:#f4f6fa;--muted:#6b7a90}
    .sg-i{flex:0 0 auto;vertical-align:-3px}
    .sg-bar{background:var(--navy);color:#fff;border-radius:10px 10px 0 0;padding:14px 20px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px}
    .sg-bar h2{font-size:1.15rem;margin:0;letter-spacing:.3px;color:#fff;display:flex;align-items:center;gap:10px}
    .sg-bar .sub{color:#b9c8dd;font-size:.85rem;font-family:ui-monospace,Consolas,monospace;margin-top:2px}
    .sg-bar .acts{display:flex;gap:8px}
    .sg-bar a{display:inline-flex;align-items:center;gap:6px;font-size:.8rem;border-radius:6px;padding:6px 14px;text-decoration:none;border:1px solid #8fa7c7;color:#fff}
    .sg-bar a:hover{background:rgba(255,255,255,.12);color:#fff}

    .sg-kpis{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:12px;margin:16px 0}
    .sg-kpi{background:#fff;border:1px solid var(--line);border-left:4px solid var(--navy);border-radius:8px;padding:12px 16px;display:flex;align-items:center;gap:14px}
    .sg-kpi .ic{width:40px;height:40px;border-radius:50%;background:#e8eef8;color:var(--navy);display:flex;align-items:center;justify-content:center}
    .sg-kpi .lbl{font-size:.72rem;text-transform:uppercase;letter-spacing:.6px;color:var(--muted)}
    .sg-kpi .val{font-family:ui-monospace,Consolas,monospace;font-size:1.6rem;color:var(--navy);line-height:1.2}
    .sg-kpi.warn{border-left-color:#d98a00}.sg-kpi.warn .ic{background:#fff3d6;color:#9a6700}
    .sg-kpi.ok{border-left-color:#1f9d55}.sg-kpi.ok .ic{background:#dff5e8;color:#157a44}
    .sg-kpi.bad{border-left-color:#b3261e}.sg-kpi.bad .ic{background:#fdecea;color:#b3261e}.sg-kpi.bad .val{color:#b3261e}

    .sg-card{background:#fff;border:1px solid var(--line);border-radius:10px;overflow:hidden;box-shadow:0 1px 3px rgba(20,40,80,.06);margin-bottom:16px}
    .sg-sec{background:var(--bg);border-bottom:1px solid var(--line);padding:9px 20px;font-size:.78rem;font-weight:700;text-transform:uppercase;letter-spacing:.7px;color:var(--navy);display:flex;align-items:center;gap:8px}
    .sg-body{padding:16px 20px}

    .sg-table{width:100% !important;table-layout:fixed;margin:0;border-collapse:collapse}
    .sg-table thead th{background:var(--navy);color:#fff;font-size:.72rem;text-transform:uppercase;letter-spacing:.6px;font-weight:600;border:0;padding:12px 8px;text-align:center;vertical-align:middle}
    .sg-table thead th .th-in{display:inline-flex;align-items:center;gap:6px;justify-content:center}
    .sg-table tbody td{padding:10px 8px;border-color:var(--line);vertical-align:middle;font-size:.9rem;text-align:center}
    .sg-table tbody td.left,.sg-table thead th.left{text-align:left;padding-left:18px}
    .sg-table tbody tr:hover{background:#f0f5fc}
    .sg-table tr.sg-low{background:#fff4f3}
    .sg-mono{font-family:ui-monospace,Consolas,monospace}

    .sg-badge{display:inline-flex;align-items:center;gap:6px;padding:3px 11px;border-radius:20px;font-size:.7rem;font-weight:700;letter-spacing:.5px;text-transform:uppercase}
    .sg-badge::before{content:"";width:6px;height:6px;border-radius:50%;background:currentColor}
    .sg-badge.borr{background:#fff3d6;color:#9a6700}
    .sg-badge.conf{background:#dff5e8;color:#157a44}
    .sg-tipo{display:inline-block;background:#e8eef8;color:var(--navy);border-radius:4px;padding:2px 8px;font-size:.7rem;font-weight:700;text-transform:uppercase}
    .sg-neg{color:#b3261e;font-weight:700}

    .sg-qty-wrap{display:flex;justify-content:center}
    .sg-qty-wrap .input-group{max-width:150px;flex-wrap:nowrap}
    .sg-qty-wrap .input-group-text{background:#eef2f8;border-color:#ced6e3;color:var(--navy);padding:0 9px}
    .sg-qty-wrap .form-control{font-family:ui-monospace,Consolas,monospace;text-align:center;border-color:#ced6e3;min-width:0}
    .sg-qty-wrap .form-control:focus{border-color:var(--navy);box-shadow:0 0 0 .15rem rgba(30,58,95,.15)}

    .sg-obs .input-group-text{background:#eef2f8;border-color:#ced6e3;color:var(--navy);align-items:flex-start;padding-top:10px}
    .sg-obs .form-control{border-color:#ced6e3}
    .sg-obs .form-control:focus{border-color:var(--navy);box-shadow:0 0 0 .15rem rgba(30,58,95,.15)}

    .sg-info{background:#eaf2fc;border:1px solid #c9dcf3;border-left:4px solid var(--navy);color:#23415f;border-radius:8px;padding:11px 16px;font-size:.88rem;display:flex;align-items:center;gap:10px}
    .sg-actions{display:flex;gap:10px;flex-wrap:wrap;align-items:center;justify-content:center;padding:14px 20px;background:var(--bg);border-top:1px solid var(--line)}
    .sg-btn,.sg-btn-o,.sg-btn-d{display:inline-flex;align-items:center;gap:7px;white-space:nowrap;border-radius:6px;font-size:.85rem;padding:8px 18px;cursor:pointer;line-height:1.2}
    .sg-btn-o{background:#fff;border:1px solid var(--navy);color:var(--navy)}
    .sg-btn-o:hover{background:#eef3fb;color:var(--navy)}
    .sg-btn-d{background:#b3261e;border:1px solid #b3261e;color:#fff}
    .sg-btn-d:hover{background:#8f1e18;color:#fff}
    .sg-done{background:#dff5e8;border:1px solid #b6e3c9;color:#157a44;border-radius:8px;padding:12px 16px;margin:0;display:flex;align-items:center;gap:10px}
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

    <div class="sg-bar">
        <div>
            <h2>{{ $ico('clipboard', 20) }} Guía de salida por OP</h2>
            <div class="sub">{{ $guide->productionOrder->number }} · {{ $guide->productionOrder->product?->nombre }}</div>
        </div>
        <div class="acts">
            <a href="{{ route('production-supply-guides.pdf', $guide) }}" target="_blank">{{ $ico('pdf', 14) }} Descargar PDF</a>
            <a href="{{ route('production-supply-guides.index') }}">{{ $ico('back', 14) }} Volver</a>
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
        <div class="sg-sec">{{ $ico('list', 15) }} 1. Detalle de suministros</div>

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

            <div class="sg-sec" style="border-top:1px solid var(--line)">{{ $ico('edit', 15) }} 2. Observación</div>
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
                    <button type="submit" class="btn btn-outline-danger">{{ $ico('alert', 15) }} Eliminar borrador</button>
                </form>
                <form method="POST" action="{{ route('production-supply-guides.confirm', $guide) }}" class="m-0" onsubmit="return confirm('¿Confirmas la guía? Esta acción descontará stock y no podrá repetirse.');">@csrf<button class="btn sg-btn-d">{{ $ico('check', 15) }} Confirmar y descontar stock</button></form>
            </div>
        @else
            <div class="sg-body"><div class="sg-done">{{ $ico('check', 18) }} <span>Confirmada el {{ optional($guide->confirmed_at)->format('d/m/Y H:i') ?? '—' }}. Los movimientos ya fueron registrados.</span></div></div>
        @endif
    </div>

    <div class="sg-info">{{ $ico('info', 18) }} <span>Las cantidades sugeridas se calculan con el consumo configurado por unidad. Guardar el borrador <strong>no descuenta stock</strong>; solo al confirmar se registran los movimientos.</span></div>
</div>
@endsection