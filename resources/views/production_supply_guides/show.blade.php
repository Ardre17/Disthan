@extends('layouts.app')
@section('content')
<style>
    .sg-page{--navy:#1e3a5f;--navy-2:#2b4c7a;--line:#dde3ec;--bg:#f4f6fa;--muted:#6b7a90}
    .sg-bar{background:var(--navy);color:#fff;border-radius:10px 10px 0 0;padding:14px 20px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px}
    .sg-bar h2{font-size:1.15rem;margin:0;letter-spacing:.3px;color:#fff}
    .sg-bar .sub{color:#b9c8dd;font-size:.85rem;font-family:ui-monospace,Consolas,monospace}
    .sg-bar .acts{display:flex;gap:8px}
    .sg-bar a{font-size:.8rem;border-radius:6px;padding:6px 14px;text-decoration:none;border:1px solid #8fa7c7;color:#fff}
    .sg-bar a:hover{background:rgba(255,255,255,.12);color:#fff}
    .sg-kpis{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;margin:16px 0}
    .sg-kpi{background:#fff;border:1px solid var(--line);border-left:4px solid var(--navy);border-radius:8px;padding:12px 16px}
    .sg-kpi .lbl{font-size:.72rem;text-transform:uppercase;letter-spacing:.6px;color:var(--muted)}
    .sg-kpi .val{font-family:ui-monospace,Consolas,monospace;font-size:1.6rem;color:var(--navy);line-height:1.2}
    .sg-kpi.warn{border-left-color:#d98a00}.sg-kpi.ok{border-left-color:#1f9d55}.sg-kpi.bad{border-left-color:#b3261e}
    .sg-kpi.bad .val{color:#b3261e}
    .sg-card{background:#fff;border:1px solid var(--line);border-radius:10px;overflow:hidden;box-shadow:0 1px 3px rgba(20,40,80,.06);margin-bottom:16px}
    .sg-sec{background:var(--bg);border-bottom:1px solid var(--line);padding:9px 20px;font-size:.78rem;font-weight:700;text-transform:uppercase;letter-spacing:.7px;color:var(--navy)}
    .sg-body{padding:16px 20px}
    .sg-table{margin:0}
    .sg-table thead th{background:var(--navy);color:#fff;font-size:.72rem;text-transform:uppercase;letter-spacing:.6px;font-weight:600;border:0;padding:11px 14px;white-space:nowrap}
    .sg-table tbody td{padding:10px 14px;border-color:var(--line);vertical-align:middle;font-size:.9rem}
    .sg-table tbody tr:hover{background:#f0f5fc}
    .sg-table tr.sg-low{background:#fff4f3}
    .sg-mono{font-family:ui-monospace,Consolas,monospace}
    .sg-badge{display:inline-block;padding:3px 10px;border-radius:20px;font-size:.7rem;font-weight:700;letter-spacing:.5px;text-transform:uppercase}
    .sg-badge.borr{background:#fff3d6;color:#9a6700}
    .sg-badge.conf{background:#dff5e8;color:#157a44}
    .sg-tipo{background:#e8eef8;color:var(--navy);border-radius:4px;padding:2px 8px;font-size:.72rem;font-weight:700;text-transform:uppercase}
    .sg-neg{color:#b3261e;font-weight:700}
    .sg-qty{max-width:150px;font-family:ui-monospace,Consolas,monospace;text-align:right}
    .sg-info{background:#eaf2fc;border:1px solid #c9dcf3;border-left:4px solid var(--navy);color:#23415f;border-radius:8px;padding:11px 16px;font-size:.88rem;margin-top:16px}
    .sg-actions{display:flex;gap:10px;flex-wrap:wrap;align-items:center;padding:14px 20px;background:var(--bg);border-top:1px solid var(--line)}
    .sg-btn{background:var(--navy);border:0;color:#fff;border-radius:6px;font-size:.85rem;padding:8px 18px}
    .sg-btn:hover{background:var(--navy-2);color:#fff}
    .sg-btn-o{background:#fff;border:1px solid var(--navy);color:var(--navy);border-radius:6px;font-size:.85rem;padding:8px 18px}
    .sg-btn-o:hover{background:#eef3fb;color:var(--navy)}
    .sg-btn-d{background:#b3261e;border:0;color:#fff;border-radius:6px;font-size:.85rem;padding:8px 18px}
    .sg-btn-d:hover{background:#8f1e18;color:#fff}
    .sg-done{background:#dff5e8;border:1px solid #b6e3c9;color:#157a44;border-radius:8px;padding:12px 16px;margin:0}
</style>

@php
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
            <h2>Guía de salida por OP</h2>
            <div class="sub">{{ $guide->productionOrder->number }} · {{ $guide->productionOrder->product?->nombre }}</div>
        </div>
        <div class="acts">
            <a href="{{ route('production-supply-guides.pdf', $guide) }}" target="_blank">Descargar PDF</a>
            <a href="{{ route('production-supply-guides.index') }}">Volver</a>
        </div>
    </div>

    <div class="sg-kpis">
        <div class="sg-kpi"><div class="lbl">Cantidad real finalizada</div><div class="val">{{ number_format((float)$guide->cantidad_producida, 2) }}</div></div>
        <div class="sg-kpi"><div class="lbl">Suministros</div><div class="val">{{ $guide->items->count() }}</div></div>
        <div class="sg-kpi {{ $sgBorrador ? 'warn' : 'ok' }}">
            <div class="lbl">Estado</div>
            <div class="mt-1"><span class="sg-badge {{ $sgBorrador ? 'borr' : 'conf' }}">{{ $guide->estado }}</span></div>
        </div>
        <div class="sg-kpi {{ $sgInsuf > 0 ? 'bad' : 'ok' }}"><div class="lbl">Con stock insuficiente</div><div class="val">{{ $sgInsuf }}</div></div>
    </div>

    <div class="sg-card">
        <div class="sg-sec">1. Detalle de suministros</div>

        @if($sgBorrador)
        <form id="guideForm" method="POST" action="{{ route('production-supply-guides.update', $guide) }}">@csrf @method('PUT')
        @endif
            <div class="table-responsive">
                <table class="table sg-table align-middle">
                    <thead>
                        <tr><th>Tipo</th><th>Suministro</th><th class="text-end">Consumo/unidad</th><th class="text-end">Calculado</th><th class="text-end">Stock actual</th><th class="text-end">Cantidad a retirar</th><th class="text-end">Saldo estimado</th></tr>
                    </thead>
                    <tbody>
                    @forelse($guide->items as $item)
                        @php
                            $sgStock = $stockByItem[$item->id] ?? null;
                            $sgSaldo = $sgStock === null ? null : $sgStock - (float)$item->cantidad_final;
                        @endphp
                        <tr class="{{ $sgSaldo !== null && $sgSaldo < 0 ? 'sg-low' : '' }}">
                            <td><span class="sg-tipo">{{ $item->tipo }}</span></td>
                            <td>{{ $item->material_nombre }}</td>
                            <td class="text-end sg-mono">{{ number_format((float)$item->consumo_por_unidad, 4) }}</td>
                            <td class="text-end sg-mono">{{ number_format((float)$item->cantidad_calculada, 2) }}</td>
                            <td class="text-end sg-mono">{{ $sgStock === null ? 'No disponible' : number_format($sgStock, 2) }}</td>
                            <td class="text-end">
                                @if($sgBorrador)
                                    <input class="form-control sg-qty ms-auto" type="number" name="cantidades[{{ $item->id }}]" min="0.01" step="0.01" required value="{{ old('cantidades.'.$item->id, $item->cantidad_final) }}">
                                @else
                                    <span class="sg-mono">{{ number_format((float)$item->cantidad_final, 2) }}</span>
                                @endif
                            </td>
                            <td class="text-end sg-mono {{ $sgSaldo !== null && $sgSaldo < 0 ? 'sg-neg' : '' }}">{{ $sgSaldo === null ? '—' : number_format($sgSaldo, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">La guía no tiene suministros configurados.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>

            <div class="sg-sec" style="border-top:1px solid var(--line)">2. Observación</div>
            <div class="sg-body">
                @if($sgBorrador)
                    <textarea class="form-control" name="observacion" rows="2" placeholder="Observaciones de la salida de suministros...">{{ old('observacion', $guide->observacion) }}</textarea>
                @else
                    <div>{{ $guide->observacion ?: '—' }}</div>
                @endif
            </div>
        @if($sgBorrador)
        </form>
        @endif

        @if($sgBorrador)
            <div class="sg-actions">
                <button type="submit" form="guideForm" class="btn sg-btn-o">Guardar borrador</button>
                <form method="POST" action="{{ route('production-supply-guides.confirm', $guide) }}" class="m-0" onsubmit="return confirm('¿Confirmas la guía? Esta acción descontará stock y no podrá repetirse.');">@csrf<button class="btn sg-btn-d">Confirmar y descontar stock</button></form>
            </div>
        @else
            <div class="sg-body"><div class="sg-done">Confirmada el {{ optional($guide->confirmed_at)->format('d/m/Y H:i') }}. Los movimientos ya fueron registrados.</div></div>
        @endif
    </div>

    <div class="sg-info">Las cantidades sugeridas se calculan con el consumo configurado por unidad. Guardar el borrador <strong>no descuenta stock</strong>; solo al confirmar se registran los movimientos.</div>
</div>
@endsection