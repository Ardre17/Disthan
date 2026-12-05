<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Guía de salida {{ $guide->productionOrder->number }}</title>
<style>
    @page { margin: 14mm 12mm 16mm 12mm; }
    body { font-family: 'DejaVu Sans', sans-serif; font-size: 8.5pt; color: #1b2a3d; }
    .mono { font-family: 'DejaVu Sans Mono', monospace; }
    .head { background: #1e3a5f; color: #fff; padding: 5mm 6mm; }
    .head table { width: 100%; border-collapse: collapse; }
    .head .t { font-size: 14pt; font-weight: bold; }
    .head .s { font-size: 8pt; color: #c5d3e6; }
    .r { text-align: right; }
    .sec { margin-top: 5mm; background: #eef2f8; border-left: 1.2mm solid #1e3a5f; padding: 1.8mm 3mm; font-weight: bold; font-size: 8pt; text-transform: uppercase; color: #1e3a5f; }
    table.kv { width: 100%; border-collapse: collapse; margin-top: 1.5mm; }
    table.kv td { border: 0.2mm solid #d5dce8; padding: 1.8mm 3mm; width: 25%; }
    table.kv td.l { background: #f7f9fc; color: #5b6b82; font-size: 7.5pt; text-transform: uppercase; }
    table.grid { width: 100%; border-collapse: collapse; margin-top: 1.5mm; }
    table.grid th { background: #1e3a5f; color: #fff; font-size: 7.5pt; text-transform: uppercase; padding: 2mm 2mm; text-align: left; }
    table.grid td { border-bottom: 0.2mm solid #d5dce8; padding: 2mm 2mm; }
    table.grid tr.alt td { background: #f7f9fc; }
    .badge { padding: 0.8mm 2.5mm; font-size: 7pt; font-weight: bold; }
    .b-borr { background: #fff3d6; color: #9a6700; }
    .b-conf { background: #dff5e8; color: #157a44; }
    .neg { color: #b3261e; font-weight: bold; }
    .tot td { border-top: 0.5mm solid #1e3a5f; font-weight: bold; background: #eef2f8; }
    .obs { border: 0.2mm solid #d5dce8; padding: 3mm; min-height: 12mm; margin-top: 1.5mm; }
    .firmas { margin-top: 18mm; width: 100%; border-collapse: collapse; }
    .firmas td { width: 33%; text-align: center; padding: 0 4mm; }
    .firmas .line { border-top: 0.3mm solid #1e3a5f; padding-top: 1.5mm; font-size: 7.5pt; color: #5b6b82; }
    .foot { margin-top: 6mm; font-size: 7pt; color: #7a8799; text-align: right; }
</style>
</head>
<body>
@php
    $sgBorr = $guide->estado === 'BORRADOR';
    $sgStockMap = $stockByItem ?? [];
    $sgTotal = $guide->items->sum(fn($i) => (float) $i->cantidad_final);
@endphp

<div class="head">
    <table><tr>
        <td>
            <div class="t">GUÍA DE SALIDA DE SUMINISTROS</div>
            <div class="s">Orden de producción {{ $guide->productionOrder->number }}</div>
        </td>
        <td class="r">
            <span class="badge {{ $sgBorr ? 'b-borr' : 'b-conf' }}">{{ $guide->estado }}</span>
        </td>
    </tr></table>
</div>

<div class="sec">1. Datos de la producción</div>
<table class="kv">
    <tr>
        <td class="l">N° de OP</td><td class="mono">{{ $guide->productionOrder->number }}</td>
        <td class="l">Producto</td><td>{{ $guide->productionOrder->product?->nombre ?? '—' }}</td>
    </tr>
    <tr>
        <td class="l">Cantidad real finalizada</td><td class="mono">{{ number_format((float)$guide->cantidad_producida, 2) }}</td>
        <td class="l">Suministros</td><td class="mono">{{ $guide->items->count() }}</td>
    </tr>
    <tr>
        <td class="l">Finalizada</td>
        <td class="mono">{{ optional($guide->productionOrder->finished_at)->format('d/m/Y H:i') ?? optional($guide->productionOrder->fecha_produccion)->format('d/m/Y H:i') ?? '—' }}</td>
        <td class="l">Confirmada</td><td class="mono">{{ optional($guide->confirmed_at)->format('d/m/Y H:i') ?? '—' }}</td>
    </tr>
</table>

<div class="sec">2. Detalle de suministros</div>
<table class="grid">
    <thead>
        <tr>
            <th>#</th><th>Tipo</th><th>Suministro</th>
            <th class="r">Consumo/und</th><th class="r">Calculado</th><th class="r">Retirado</th>
            @if(!empty($sgStockMap))<th class="r">Stock actual</th><th class="r">Saldo</th>@endif
        </tr>
    </thead>
    <tbody>
    @forelse($guide->items as $item)
        @php
            $s = $sgStockMap[$item->id] ?? null;
            $saldo = $s === null ? null : $s - (float)$item->cantidad_final;
        @endphp
        <tr class="{{ $loop->even ? 'alt' : '' }}">
            <td class="mono">{{ $loop->iteration }}</td>
            <td>{{ $item->tipo }}</td>
            <td>{{ $item->material_nombre }}</td>
            <td class="r mono">{{ number_format((float)$item->consumo_por_unidad, 4) }}</td>
            <td class="r mono">{{ number_format((float)$item->cantidad_calculada, 2) }}</td>
            <td class="r mono">{{ number_format((float)$item->cantidad_final, 2) }}</td>
            @if(!empty($sgStockMap))
                <td class="r mono">{{ $s === null ? '—' : number_format($s, 2) }}</td>
                <td class="r mono {{ $saldo !== null && $saldo < 0 ? 'neg' : '' }}">{{ $saldo === null ? '—' : number_format($saldo, 2) }}</td>
            @endif
        </tr>
    @empty
        <tr><td colspan="8" style="text-align:center;padding:6mm;">La guía no tiene suministros configurados.</td></tr>
    @endforelse
        <tr class="tot">
            <td colspan="5" class="r">TOTAL RETIRADO</td>
            <td class="r mono">{{ number_format($sgTotal, 2) }}</td>
            @if(!empty($sgStockMap))<td colspan="2"></td>@endif
        </tr>
    </tbody>
</table>

<div class="sec">3. Observación</div>
<div class="obs">{{ $guide->observacion ?: '—' }}</div>

<table class="firmas"><tr>
    <td><div class="line">Almacén</div></td>
    <td><div class="line">Producción</div></td>
    <td><div class="line">Recibido por</div></td>
</tr></table>

<div class="foot">Generado el {{ now()->timezone('America/Lima')->format('d/m/Y H:i') }} · DISTHAN</div>
</body>
</html>