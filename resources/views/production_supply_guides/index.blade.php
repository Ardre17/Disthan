@extends('layouts.app')
@section('content')
<style>
    .sg-page{--navy:#1e3a5f;--navy-2:#2b4c7a;--line:#dde3ec;--bg:#f4f6fa;--muted:#6b7a90}
    .sg-bar{background:var(--navy);color:#fff;border-radius:10px 10px 0 0;padding:14px 20px;display:flex;justify-content:space-between;align-items:center}
    .sg-bar h2{font-size:1.15rem;margin:0;letter-spacing:.3px;color:#fff}
    .sg-bar small{color:#b9c8dd}
    .sg-kpis{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;margin:16px 0}
    .sg-kpi{background:#fff;border:1px solid var(--line);border-left:4px solid var(--navy);border-radius:8px;padding:12px 16px}
    .sg-kpi .lbl{font-size:.72rem;text-transform:uppercase;letter-spacing:.6px;color:var(--muted)}
    .sg-kpi .val{font-family:ui-monospace,Consolas,monospace;font-size:1.6rem;color:var(--navy);line-height:1.2}
    .sg-kpi.warn{border-left-color:#d98a00}.sg-kpi.ok{border-left-color:#1f9d55}
    .sg-card{background:#fff;border:1px solid var(--line);border-radius:10px;overflow:hidden;box-shadow:0 1px 3px rgba(20,40,80,.06)}
    .sg-sec{background:var(--bg);border-bottom:1px solid var(--line);padding:9px 20px;font-size:.78rem;font-weight:700;text-transform:uppercase;letter-spacing:.7px;color:var(--navy)}
    .sg-table{margin:0}
    .sg-table thead th{background:var(--navy);color:#fff;font-size:.72rem;text-transform:uppercase;letter-spacing:.6px;font-weight:600;border:0;padding:11px 14px;white-space:nowrap}
    .sg-table tbody td{padding:11px 14px;border-color:var(--line);vertical-align:middle;font-size:.9rem}
    .sg-table tbody tr:hover{background:#f0f5fc}
    .sg-mono{font-family:ui-monospace,Consolas,monospace}
    .sg-op{font-family:ui-monospace,Consolas,monospace;font-weight:700;color:var(--navy)}
    .sg-badge{display:inline-block;padding:3px 10px;border-radius:20px;font-size:.7rem;font-weight:700;letter-spacing:.5px;text-transform:uppercase}
    .sg-badge.pend{background:#fdecea;color:#b3261e}
    .sg-badge.borr{background:#fff3d6;color:#9a6700}
    .sg-badge.conf{background:#dff5e8;color:#157a44}
    .sg-btn{background:var(--navy);border:0;color:#fff;border-radius:6px;font-size:.8rem;padding:6px 14px}
    .sg-btn:hover{background:var(--navy-2);color:#fff}
    .sg-btn-o{background:#fff;border:1px solid var(--navy);color:var(--navy);border-radius:6px;font-size:.8rem;padding:6px 12px;text-decoration:none}
    .sg-btn-o:hover{background:#eef3fb;color:var(--navy)}
</style>

@php
    $sgTotal = $orders->count();
    $sgPend  = $orders->filter(fn($o) => !$o->supplyGuide)->count();
    $sgBorr  = $orders->filter(fn($o) => $o->supplyGuide && $o->supplyGuide->estado === 'BORRADOR')->count();
    $sgConf  = $sgTotal - $sgPend - $sgBorr;
@endphp

<div class="container py-4 sg-page">
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif

    <div class="sg-bar">
        <div>
            <h2>Guías de salida de suministros por OP</h2>
            <small>Producción · Control de consumo de suministros</small>
        </div>
        <small>{{ now()->timezone('America/Lima')->format('d/m/Y H:i') }}</small>
    </div>

    <div class="sg-kpis">
        <div class="sg-kpi"><div class="lbl">OP listadas</div><div class="val">{{ $sgTotal }}</div></div>
        <div class="sg-kpi warn"><div class="lbl">Sin guía</div><div class="val">{{ $sgPend }}</div></div>
        <div class="sg-kpi warn"><div class="lbl">En borrador</div><div class="val">{{ $sgBorr }}</div></div>
        <div class="sg-kpi ok"><div class="lbl">Confirmadas</div><div class="val">{{ $sgConf }}</div></div>
    </div>

    <div class="sg-card">
        <div class="sg-sec">1. Órdenes de producción pendientes de guía</div>
        <div class="table-responsive">
            <table class="table sg-table align-middle">
                <thead>
                    <tr><th>OP</th><th>Producto</th><th class="text-end">Producción real</th><th>Finalizada</th><th>Estado guía</th><th class="text-end">Acciones</th></tr>
                </thead>
                <tbody>
                @forelse($orders as $order)
                    @php $estado = $order->supplyGuide?->estado; @endphp
                    <tr>
                        <td class="sg-op">{{ $order->number }}</td>
                        <td>{{ $order->product?->nombre ?? '—' }}</td>
                        <td class="text-end sg-mono">{{ number_format((float)$order->produced_quantity, 2) }}</td>
                        <td class="sg-mono">{{ optional($order->finished_at)->format('d/m/Y H:i') ?? optional($order->fecha_produccion)->format('d/m/Y H:i') ?? '—' }}</td>
                        <td>
                            @if(!$order->supplyGuide)
                                <span class="sg-badge pend">Pendiente</span>
                            @elseif($estado === 'BORRADOR')
                                <span class="sg-badge borr">{{ $estado }}</span>
                            @else
                                <span class="sg-badge conf">{{ $estado }}</span>
                            @endif
                        </td>
                        <td class="text-end">
                            @if($order->supplyGuide)
                                <div class="d-inline-flex gap-2">
                                    <a class="sg-btn-o" href="{{ route('production-supply-guides.pdf', $order->supplyGuide) }}" target="_blank">PDF</a>
                                    <a class="btn sg-btn" href="{{ route('production-supply-guides.show', $order->supplyGuide) }}">Abrir borrador</a>
                                </div>
                            @else
                                <form method="POST" action="{{ route('production-supply-guides.create', $order) }}" class="d-inline">@csrf<button class="btn sg-btn">Preparar guía</button></form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-5">No hay OP nuevas elegibles pendientes de guía.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection