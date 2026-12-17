<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Guía {{ $guide->numero }}</title>
<style>
*{box-sizing:border-box}body{font-family:Arial,Helvetica,sans-serif;margin:28px;color:#1d2938;font-size:12px}.sheet{max-width:1100px;margin:auto}.head{display:flex;justify-content:space-between;align-items:center;gap:20px;border-bottom:3px solid #17633e;padding-bottom:16px}.eyebrow{font-size:10px;letter-spacing:.1em;color:#17633e;font-weight:bold}.head h1{font-size:23px;margin:6px 0}.logo{max-width:185px;max-height:65px;object-fit:contain}.meta{display:flex;gap:22px;flex-wrap:wrap;margin:18px 0;padding:13px 15px;background:#f4f7f9;border:1px solid #e0e7ed;border-radius:8px}.meta b,.details b{color:#526276}.info{display:grid;grid-template-columns:repeat(3,1fr);gap:10px;margin-bottom:20px}.info div{border:1px solid #e0e7ed;border-radius:8px;padding:11px}.info small{display:block;color:#718096;text-transform:uppercase;font-weight:bold;font-size:9px;margin-bottom:6px}.info strong{font-size:11px;overflow-wrap:anywhere}.section-title{font-size:13px;margin:22px 0 8px}table{width:100%;border-collapse:collapse}th,td{border:1px solid #dce4eb;padding:10px 9px;text-align:left}th{background:#f1f5f8;color:#526276;text-transform:uppercase;font-size:9px;letter-spacing:.04em}td{font-size:11px}.num{text-align:right;font-variant-numeric:tabular-nums}.sign{display:flex;justify-content:space-around;gap:30px;margin-top:85px}.sign div{border-top:1px solid #667085;width:230px;text-align:center;padding-top:8px;font-size:10px}.actions{margin:20px 0;text-align:right}.actions button{background:#17633e;color:white;border:0;border-radius:6px;padding:9px 15px;cursor:pointer}@media print{body{margin:12mm}.actions{display:none}.sheet{max-width:none}}@media(max-width:650px){.info{grid-template-columns:1fr}.head{align-items:flex-start}.logo{max-width:120px}}
</style>
</head>
<body><main class="sheet">
<header class="head"><div><div class="eyebrow">VALLE FÉRTIL · LOGÍSTICA Y ALMACENES</div><h1>GUÍA DE {{ $guide->tipo }}</h1><div>Almacén DALSA</div></div><img class="logo" src="{{ asset('icons/valle-fertil-logo-transparente.png') }}" alt="Valle Fértil"></header>
<section class="meta"><span><b>Número:</b> {{ $guide->numero }}</span><span><b>Fecha:</b> {{ $guide->fecha->format('d/m/Y') }}</span><span><b>Estado:</b> {{ $guide->estado }}</span></section>
<section class="info"><div><small>Destino</small><strong>{{ $guide->destino ?: '—' }}</strong></div><div><small>Descripción / referencia</small><strong>{{ $guide->descripcion ?: '—' }}</strong></div><div><small>Observaciones</small><strong>{{ $guide->observaciones ?: '—' }}</strong></div></section>
<h2 class="section-title">Detalle de productos y lotes</h2>
<table><thead><tr><th>SKU</th><th>Producto</th><th>Tipo</th><th>Lote</th><th>Vencimiento</th><th class="num">Cajas</th></tr></thead><tbody>
@foreach($guide->details as $d)
<tr><td>{{ $d->product->sku }}</td><td>{{ $d->product->nombre }}</td><td>{{ str_replace('_',' ',$d->tipo_mercaderia) }}</td><td>{{ $d->lote ?: '—' }}</td><td>{{ $d->fecha_vencimiento ? $d->fecha_vencimiento->format('d/m/Y') : '—' }}</td><td class="num">{{ number_format((float)$d->cantidad,2) }}</td></tr>
@endforeach
</tbody></table>
<div class="sign"><div>Entrega / responsable</div><div>Recibe / almacén central</div></div>
<div class="actions"><button onclick="window.print()">Imprimir guía</button></div>
</main></body></html>
