@extends('layouts.app')
@section('content')
<style>
    .sg-page{--navy:#1e3a5f;--navy-2:#2b4c7a;--line:#dde3ec;--bg:#f4f6fa;--muted:#6b7a90}
    .sg-i{flex:0 0 auto;vertical-align:-3px}
    .sg-bar{background:var(--navy);color:#fff;border-radius:10px 10px 0 0;padding:14px 20px;display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap}
    .sg-bar h2{font-size:1.15rem;margin:0;letter-spacing:.3px;color:#fff;display:flex;align-items:center;gap:10px}
    .sg-bar small{color:#b9c8dd;display:inline-flex;align-items:center;gap:6px}
    .sg-kpis{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;margin:16px 0}
    .sg-kpi{background:#fff;border:1px solid var(--line);border-left:4px solid var(--navy);border-radius:8px;padding:12px 16px;display:flex;align-items:center;gap:14px}
    .sg-kpi .ic{width:40px;height:40px;border-radius:50%;background:#e8eef8;color:var(--navy);display:flex;align-items:center;justify-content:center}
    .sg-kpi .lbl{font-size:.72rem;text-transform:uppercase;letter-spacing:.6px;color:var(--muted)}
    .sg-kpi .val{font-family:ui-monospace,Consolas,monospace;font-size:1.6rem;color:var(--navy);line-height:1.2}
    .sg-kpi.warn{border-left-color:#d98a00}.sg-kpi.warn .ic{background:#fff3d6;color:#9a6700}
    .sg-kpi.ok{border-left-color:#1f9d55}.sg-kpi.ok .ic{background:#dff5e8;color:#157a44}
    .sg-card{background:#fff;border:1px solid var(--line);border-radius:10px;overflow:hidden;box-shadow:0 1px 3px rgba(20,40,80,.06)}
    .sg-sec{background:var(--bg);border-bottom:1px solid var(--line);padding:9px 20px;font-size:.78rem;font-weight:700;text-transform:uppercase;letter-spacing:.7px;color:var(--navy);display:flex;align-items:center;gap:8px}

    .sg-table{width:100% !important;table-layout:fixed;margin:0;border-collapse:collapse}
    .sg-table thead th{background:var(--navy);color:#fff;font-size:.72rem;text-transform:uppercase;letter-spacing:.6px;font-weight:600;border:0;padding:12px 10px;text-align:center;vertical-align:middle}
    .sg-table thead th .th-in{display:inline-flex;align-items:center;gap:6px;justify-content:center}
    .sg-table tbody td{padding:12px 10px;border-color:var(--line);vertical-align:middle;font-size:.9rem;text-align:center}
    .sg-table tbody td.left,.sg-table thead th.left{text-align:left;padding-left:18px}
    .sg-table tbody tr:hover{background:#f0f5fc}
    .sg-mono{font-family:ui-monospace,Consolas,monospace}
    .sg-op{font-family:ui-monospace,Consolas,monospace;font-weight:700;color:var(--navy)}

    .sg-badge{display:inline-flex;align-items:center;gap:6px;padding:3px 11px;border-radius:20px;font-size:.7rem;font-weight:700;letter-spacing:.5px;text-transform:uppercase}
    .sg-badge::before{content:"";width:6px;height:6px;border-radius:50%;background:currentColor}
    .sg-badge.pend{background:#fdecea;color:#b3261e}
    .sg-badge.borr{background:#fff3d6;color:#9a6700}
    .sg-badge.conf{background:#dff5e8;color:#157a44}

    .sg-acts{display:flex;justify-content:center;align-items:center;gap:8px;flex-wrap:nowrap}
    .sg-btn,.sg-btn-o{display:inline-flex;align-items:center;gap:6px;white-space:nowrap;border-radius:6px;font-size:.8rem;padding:6px 12px;line-height:1.2;text-decoration:none;cursor:pointer}
    .sg-btn{background:var(--navy);border:1px solid var(--navy);color:#fff}
    .sg-btn:hover{background:var(--navy-2);color:#fff}
    .sg-btn-o{background:#fff;border:1px solid var(--navy);color:var(--navy)}
    .sg-btn-o:hover{background:#eef3fb;color:var(--navy)}
</style>

@php
    $ico = function (string $n, int $s = 15) {
        $p = [
            'clipboard' => '<path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><rect x="8" y="2" width="8" height="4" rx="1"/>',
            'tag'       => '<path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/>',
            'chart'     => '<line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/>',
            'calendar'  => '<rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>',
            'activity'  => '<polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>',
            'settings'  => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09a1.65 1.65 0 0 0-1-1.51 1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09a1.65 1.65 0 0 0 1.51-1 1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33h0a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51h0a1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82v0a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/>',
            'pdf'       => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/>',
            'eye'       => '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>',
            'plus'      => '<circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="16"/><line x1="8" y1="12" x2="16" y2="12"/>',
            'clock'     => '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>',
            'edit'      => '<path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/>',
            'check'     => '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>',
            'list'      => '<line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/>',
        ][$n] ?? '';
        return new \Illuminate\Support\HtmlString('<svg class="sg-i" width="'.$s.'" height="'.$s.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">'.$p.'</svg>');
    };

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
            <h2>{{ $ico('clipboard', 20) }} Guías de salida de suministros por OP</h2>
            <small>Producción · Control de consumo de suministros</small>
        </div>
        <small>{{ $ico('clock', 14) }} {{ now()->timezone('America/Lima')->format('d/m/Y H:i') }}</small>
    </div>

    <div class="sg-kpis">
        <div class="sg-kpi"><div class="ic">{{ $ico('list', 20) }}</div><div><div class="lbl">OP listadas</div><div class="val">{{ $sgTotal }}</div></div></div>
        <div class="sg-kpi warn"><div class="ic">{{ $ico('clock', 20) }}</div><div><div class="lbl">Sin guía</div><div class="val">{{ $sgPend }}</div></div></div>
        <div class="sg-kpi warn"><div class="ic">{{ $ico('edit', 20) }}</div><div><div class="lbl">En borrador</div><div class="val">{{ $sgBorr }}</div></div></div>
        <div class="sg-kpi ok"><div class="ic">{{ $ico('check', 20) }}</div><div><div class="lbl">Confirmadas</div><div class="val">{{ $sgConf }}</div></div></div>
    </div>

    <div class="sg-card">
        <div class="sg-sec">{{ $ico('list', 15) }} 1. Órdenes de producción pendientes de guía</div>
        <div class="table-responsive">
            <table class="table sg-table align-middle">
                <colgroup>
                    <col style="width:12%"><col style="width:26%"><col style="width:14%"><col style="width:17%"><col style="width:14%"><col style="width:17%">
                </colgroup>
                <thead>
                    <tr>
                        <th><span class="th-in">{{ $ico('clipboard', 13) }} OP</span></th>
                        <th class="left"><span class="th-in">{{ $ico('tag', 13) }} Producto</span></th>
                        <th><span class="th-in">{{ $ico('chart', 13) }} Producción real</span></th>
                        <th><span class="th-in">{{ $ico('calendar', 13) }} Finalizada</span></th>
                        <th><span class="th-in">{{ $ico('activity', 13) }} Estado guía</span></th>
                        <th><span class="th-in">{{ $ico('settings', 13) }} Acciones</span></th>
                    </tr>
                </thead>
                <tbody>
                @forelse($orders as $order)
                    @php $estado = $order->supplyGuide?->estado; @endphp
                    <tr>
                        <td class="sg-op">{{ $order->number }}</td>
                        <td class="left">{{ $order->product?->nombre ?? '—' }}</td>
                        <td class="sg-mono">{{ number_format((float)$order->produced_quantity, 2) }}</td>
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
                        <td>
                            <div class="sg-acts">
                                @if($order->supplyGuide)
                                    <a class="sg-btn-o" href="{{ route('production-supply-guides.pdf', $order->supplyGuide) }}" target="_blank">{{ $ico('pdf', 14) }} PDF</a>
                                    <a class="sg-btn" href="{{ route('production-supply-guides.show', $order->supplyGuide) }}">{{ $ico('eye', 14) }} Abrir borrador</a>
                                @else
                                    <form method="POST" action="{{ route('production-supply-guides.create', $order) }}" class="m-0">@csrf<button class="sg-btn">{{ $ico('plus', 14) }} Preparar guía</button></form>
                                @endif
                            </div>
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