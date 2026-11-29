<!doctype html>
<html lang="es"><head><meta charset="utf-8"><style>
@page{margin:28px 30px 35px}body{font-family:DejaVu Sans,sans-serif;font-size:9px;color:#1f2937}
h1{font-size:19px;color:#1e3a5f;margin:0 0 5px}h2{font-size:12px;color:#1e3a5f;margin:18px 0 8px}
.meta{color:#64748b;font-size:8px;margin-bottom:14px}.method{background:#f1f5f9;border:1px solid #cbd5e1;padding:10px;margin-top:18px;line-height:1.5;page-break-inside:avoid}
.method h2{margin:0 0 7px}.method p{margin:4px 0}table{width:100%;border-collapse:collapse;margin-top:8px}
th{background:#eaf0f7;color:#334155;text-align:left;font-size:7px;padding:6px 5px;border:1px solid #d7e0ea}
td{font-size:7px;padding:5px;border:1px solid #e2e8f0}.num{text-align:right;white-space:nowrap}
</style></head><body>
<h1>Inteligencia Comercial · DISTAN ERP</h1>
<div class="meta"><strong>Reporte:</strong> {{ $titulo }} &nbsp; | &nbsp; <strong>Segmento:</strong> {{ $tituloSegmento }}<br>
<strong>Período:</strong> {{ $desde ?: 'Sin fecha inicial' }} al {{ $hasta ?: 'Sin fecha final' }}
@if(!empty($productoBuscado)) &nbsp; | &nbsp; <strong>Producto:</strong> {{ $productoBuscado }} @endif</div>

@if($tipoReporte === 'matriz_detalle' || $tipoReporte === 'cliente_detalle')
<h2>{{ $cliente->nombre ?? 'Cliente' }} · Productos</h2>
<table><thead><tr><th>Producto</th><th>SKU</th><th class="num">Pedidos</th><th class="num">Solicitado</th><th class="num">Despachado</th><th class="num">Faltante</th><th class="num">Precio prom.</th><th class="num">Venta solicitada</th><th class="num">Venta despachada</th><th class="num">Valor no despachado</th><th class="num">% Cumplimiento de despacho</th></tr></thead><tbody>
@foreach($rows as $r)<tr><td>{{ $r->producto }}</td><td>{{ $r->sku }}</td><td class="num">{{ number_format($r->pedidos) }}</td><td class="num">{{ number_format($r->solicitadas,0) }}</td><td class="num">{{ number_format($r->despachadas,0) }}</td><td class="num">{{ number_format($r->faltantes,0) }}</td><td class="num">S/ {{ number_format($r->precio_unitario_promedio,2) }}</td><td class="num">S/ {{ number_format($r->venta_solicitada,2) }}</td><td class="num">S/ {{ number_format($r->venta_despachada,2) }}</td><td class="num">S/ {{ number_format($r->valor_no_despachado,2) }}</td><td class="num">{{ number_format($r->atencion ?? ((float)$r->solicitadas > 0 ? ((float)$r->despachadas / (float)$r->solicitadas) * 100 : 0),2) }}%</td></tr>@endforeach
</tbody></table>
@elseif($tipoReporte === 'matriz')
<h2>Matriz de prioridad por cliente</h2>
<table><thead><tr><th>Cliente</th><th class="num">Productos</th><th class="num">Pedidos</th><th class="num">Solicitado</th><th class="num">Despachado</th><th class="num">Faltante</th><th class="num">Venta solicitada</th><th class="num">Venta despachada</th><th class="num">Valor no despachado</th><th class="num">% Cumplimiento de despacho</th><th>Prioridad</th><th class="num">Índice</th></tr></thead><tbody>
@foreach($rows as $r)<tr><td>{{ $r->cliente }}</td><td class="num">{{ number_format($r->productos) }}</td><td class="num">{{ number_format($r->pedidos ?? 0) }}</td><td class="num">{{ number_format($r->solicitadas,0) }}</td><td class="num">{{ number_format($r->despachadas,0) }}</td><td class="num">{{ number_format($r->faltantes,0) }}</td><td class="num">S/ {{ number_format($r->venta_solicitada,2) }}</td><td class="num">S/ {{ number_format($r->venta_despachada,2) }}</td><td class="num">S/ {{ number_format($r->valor_no_despachado,2) }}</td><td class="num">{{ number_format($r->atencion,2) }}%</td><td>{{ $r->prioridad }}</td><td class="num">{{ number_format($r->indice,2) }}</td></tr>@endforeach
</tbody></table>
@else
<h2>Resumen por cliente</h2>
<table><thead><tr><th>Cliente</th><th class="num">Pedidos</th><th class="num">Solicitado</th><th class="num">Despachado</th><th class="num">Faltante</th><th class="num">Venta despachada</th><th class="num">Valor no despachado</th><th class="num">% Cumplimiento de despacho</th></tr></thead><tbody>
@foreach($rows as $r)<tr><td>{{ $r->cliente }}</td><td class="num">{{ number_format($r->pedidos) }}</td><td class="num">{{ number_format($r->solicitadas,0) }}</td><td class="num">{{ number_format($r->despachadas,0) }}</td><td class="num">{{ number_format($r->faltantes,0) }}</td><td class="num">S/ {{ number_format($r->venta_despachada,2) }}</td><td class="num">S/ {{ number_format($r->valor_no_despachado,2) }}</td><td class="num">{{ number_format($r->atencion,2) }}%</td></tr>@endforeach
</tbody></table>
@endif

<div class="method"><h2>Metodología y fórmulas aplicadas</h2>
<p><strong>Alcance:</strong> se consideran pedidos con estado COMPLETO, INCOMPLETO o PARCIAL. Se excluyen órdenes de tipo EXPORTACION y clientes cuyo nombre comercial o razón social contiene “export”. Las fechas se filtran por fecha_pedido; el segmento por tipo_cliente.</p>
<p><strong>Unidades faltantes:</strong> suma por línea de MAX(cantidad solicitada − cantidad despachada, 0). No se compensan excedentes entre productos/SKU.</p>
<p><strong>Venta solicitada:</strong> suma de cantidad solicitada × precio unitario por línea. <strong>Venta despachada:</strong> suma de cantidad despachada × precio unitario por línea.</p>
<p><strong>Valor no despachado:</strong> suma de MAX(cantidad solicitada − cantidad despachada, 0) × precio unitario por línea.</p>
<p><strong>Precio unitario promedio ponderado:</strong> venta solicitada / unidades solicitadas.</p>
<p><strong>% Cumplimiento de despacho:</strong> unidades despachadas / unidades solicitadas × 100. Si no hay unidades solicitadas, el resultado es 0%.</p>
<p><strong>Matriz de prioridad:</strong> V = faltante del producto para el cliente / máximo faltante de sus productos × 100. B = MAX(100 − cumplimiento, 0). F = pedidos del producto para el cliente / máximo de pedidos de sus productos × 100. Índice = 0.40 × V + 0.35 × B + 0.25 × F.</p>
<p><strong>Clasificación:</strong> ATENDIDO si no hay faltantes; ALTA si el índice es ≥ 70; MEDIA si es ≥ 45 y menor de 70; SEGUIMIENTO si es menor de 45.</p>
<p><strong>Top productos con faltantes:</strong> se ordena por unidades faltantes, de mayor a menor. Es independiente de un ranking por valor de venta solicitada.</p>
</div></body></html>