<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Simulación de pallets</title>
<style>
    @page { margin: 28px 32px 42px 32px; }
    body { font-family: DejaVu Sans, sans-serif; color: #172b4d; font-size: 9px; }
    .top { border-bottom: 3px solid #0d9488; padding-bottom: 12px; margin-bottom: 16px; }
    .brand { font-size: 19px; font-weight: bold; color: #12345a; }
    .sub { color: #64748b; font-size: 8px; letter-spacing: 1px; }
    h1 { font-size: 18px; margin: 14px 0 4px; color: #102a4c; }
    h2 { font-size: 12px; margin: 18px 0 8px; color: #12345a; border-bottom: 1px solid #dbe4ef; padding-bottom: 5px; }
    .meta { width: 100%; border-collapse: collapse; margin-top: 10px; }
    .meta td { background: #f1f6fb; padding: 8px; border: 1px solid #dbe4ef; }
    .label { color: #64748b; font-size: 7px; text-transform: uppercase; }
    .value { font-size: 11px; font-weight: bold; margin-top: 3px; }
    .kpis { width: 100%; border-collapse: separate; border-spacing: 6px 0; margin: 14px -6px 16px; }
    .kpis td { background: #eef5fc; border: 1px solid #d8e5f2; padding: 9px; width: 25%; }
    .kpi-num { font-size: 17px; font-weight: bold; color: #12345a; }
    .kpi-label { color: #64748b; font-size: 7px; }
    .pallet { border: 1px solid #cbd8e6; margin: 10px 0 13px; page-break-inside: avoid; }
    .pallet-head { background: #123d68; color: #fff; padding: 8px 10px; font-size: 11px; font-weight: bold; }
    .pallet-head span { float: right; font-size: 9px; }
    table.items { width: 100%; border-collapse: collapse; }
    .items th { text-align: left; background: #edf3f8; color: #334155; font-size: 8px; padding: 6px; }
    .items td { border-top: 1px solid #e2e8f0; padding: 6px; }
    .num { text-align: right; }
    .total { background: #f1f7fb; font-weight: bold; padding: 7px 9px; text-align: right; }
    .notice { background: #fff7e6; border: 1px solid #f4d58d; padding: 9px; margin: 12px 0; color: #7c4a03; }
    .muted { color: #64748b; }
    .small { font-size: 7px; }
    .footer { position: fixed; bottom: -25px; left: 0; right: 0; border-top: 1px solid #dbe4ef; padding-top: 6px; color: #64748b; font-size: 7px; }
    .footer .right { float: right; }
</style>
</head>
<body>
<div class="top">
    <div class="brand">DISTAN <span style="color:#0d9488">ERP</span></div>
    <div class="sub">PLANIFICACIÓN LOGÍSTICA · REPORTE DE SIMULACIÓN</div>
</div>

<h1>Simulación de pallets</h1>
<div class="muted">Reporte generado el {{ $resultado['fecha_simulacion']->format('d/m/Y H:i') }}</div>

<table class="meta">
<tr>
    <td width="38%"><div class="label">Orden</div><div class="value">{{ $orden->numero_orden ?? ('#'.$orden->id) }}</div></td>
    <td width="37%"><div class="label">Cliente</div><div class="value">{{ $orden->client?->nombre_comercial ?? $orden->client?->razon_social ?? 'No especificado' }}</div></td>
    <td width="25%"><div class="label">Estado</div><div class="value">{{ $orden->estado ?? '—' }}</div></td>
</tr>
</table>

<table class="kpis">
<tr>
    <td><div class="kpi-num">{{ !empty($resultado['prediccion']) ? $resultado['prediccion']['pallets_estimados'] : $resultado['total_pallets'] }}</div><div class="kpi-label">PALLETS {{ !empty($resultado['prediccion']) ? 'ESTIMADOS' : 'HISTÓRICOS' }}</div></td>
    <td><div class="kpi-num">{{ number_format($resultado['total_cajas'], 2) }}</div><div class="kpi-label">CAJAS PREPARABLES</div></td>
    <td><div class="kpi-num">{{ number_format($resultado['total_unidades_preparables'], 0) }}</div><div class="kpi-label">UNIDADES A PREPARAR</div></td>
    <td><div class="kpi-num">{{ number_format($resultado['total_peso_kg'], 2) }} kg</div><div class="kpi-label">PESO ESTIMADO</div></td>
</tr>
</table>

@if(!empty($resultado['prediccion']))
    <div class="notice">
        <strong>Estimación estadística:</strong> {{ $resultado['prediccion']['pallets_estimados'] }} pallets.
        Rango orientativo: {{ $resultado['prediccion']['minimo'] }}–{{ $resultado['prediccion']['maximo'] }}.
        Base: {{ $resultado['prediccion']['pallets_historicos_analizados'] }} pallets históricos analizados;
        mediana {{ number_format($resultado['prediccion']['cajas_mediana_historica'], 1) }} cajas por pallet.
        No representa una distribución física confirmada.
    </div>
@endif

@if(count($resultado['pallets']))
<h2>Distribución por pallet histórico</h2>
@foreach($resultado['pallets'] as $pallet)
<div class="pallet">
    <div class="pallet-head">{{ $pallet['codigo'] }} <span>{{ number_format($pallet['total_cajas'], 2) }} cajas · {{ number_format($pallet['peso_kg'], 2) }} kg · {{ count($pallet['productos']) }} SKU</span></div>
    <table class="items">
        <thead><tr><th width="16%">SKU</th><th>Producto</th><th class="num" width="16%">Unidades</th><th class="num" width="13%">Cajas</th><th class="num" width="16%">Pendiente</th></tr></thead>
        <tbody>
        @foreach($pallet['productos'] as $producto)
        <tr>
            <td>{{ $producto['sku'] ?? '—' }}</td>
            <td>{{ $producto['nombre'] }}</td>
            <td class="num">{{ number_format($producto['preparables'], 0) }}</td>
            <td class="num">{{ number_format($producto['cajas'], 2) }}</td>
            <td class="num">{{ number_format($producto['pendientes'], 0) }}</td>
        </tr>
        @endforeach
        </tbody>
    </table>
</div>
@endforeach
@endif

@if(count($resultado['sin_asignacion']))
<h2>Productos preparables sin pallet histórico asignado</h2>
<table class="items">
<thead><tr><th width="16%">SKU</th><th>Producto</th><th class="num">Unidades</th><th class="num">Cajas</th><th class="num">Pendiente</th></tr></thead>
<tbody>
@foreach($resultado['sin_asignacion'] as $producto)
<tr>
    <td>{{ $producto['sku'] ?? '—' }}</td><td>{{ $producto['nombre'] }}</td>
    <td class="num">{{ number_format($producto['preparables'], 0) }}</td>
    <td class="num">{{ number_format($producto['cajas'], 2) }}</td>
    <td class="num">{{ number_format($producto['pendientes'], 0) }}</td>
</tr>
@endforeach
</tbody></table>
@endif


@if(!empty($analisisFano))
<h2>Análisis y distribución propuesta por Fano · IA logística</h2>
<div class="notice">
    <strong>Confianza declarada:</strong> {{ ucfirst($analisisFano['nivel_confianza'] ?? 'baja') }}
    @if(!empty($analisisFano['generado_en'])) · <strong>Analizado:</strong> {{ $analisisFano['generado_en'] }} @endif
    <br><strong>Resumen:</strong> {{ $analisisFano['resumen'] ?? 'Propuesta orientativa de distribución.' }}
</div>
@if(!empty($analisisFano['pallets']))
@foreach($analisisFano['pallets'] as $pallet)
<div class="pallet">
    <div class="pallet-head">{{ $pallet['codigo'] ?? 'Pallet' }} <span>{{ number_format($pallet['total_cajas'] ?? 0, 2) }} cajas · {{ number_format($pallet['peso_kg'] ?? 0, 2) }} kg · {{ count($pallet['productos'] ?? []) }} SKU</span></div>
    <table class="items">
        <thead><tr><th width="18%">SKU</th><th>Producto</th><th class="num" width="18%">Cajas asignadas</th><th class="num" width="18%">Peso estimado</th></tr></thead>
        <tbody>
        @foreach(($pallet['productos'] ?? []) as $producto)
        <tr>
            <td>{{ $producto['sku'] ?? '—' }}</td>
            <td>{{ $producto['nombre'] ?? '—' }}</td>
            <td class="num">{{ number_format($producto['cajas'] ?? 0, 2) }}</td>
            <td class="num">{{ number_format($producto['peso_kg'] ?? 0, 2) }} kg</td>
        </tr>
        @endforeach
        </tbody>
    </table>
    @if(!empty($pallet['justificacion']))<div style="padding:7px 9px;background:#f0f7f2"><strong>Criterio de agrupación:</strong> {{ $pallet['justificacion'] }}</div>@endif
    @if(!empty($pallet['advertencias']))<div style="padding:7px 9px;background:#fff7e6">@foreach($pallet['advertencias'] as $aviso)• {{ $aviso }}<br>@endforeach</div>@endif
</div>
@endforeach
@else
<div class="notice">Fano no devolvió pallets válidos para esta orden.</div>
@endif
@if(!empty($analisisFano['skus_sin_asignar']))
<h2>SKU que Fano no pudo asignar</h2>
<table class="items"><thead><tr><th>SKU</th><th>Producto</th></tr></thead><tbody>
@foreach($analisisFano['skus_sin_asignar'] as $sku)
<tr><td>{{ $sku }}</td><td>{{ collect($resultado['productos'])->firstWhere('sku', $sku)['nombre'] ?? 'No identificado' }}</td></tr>
@endforeach
</tbody></table>
@endif
@if(!empty($analisisFano['advertencias_generales']))
<h2>Observaciones generales de Fano</h2>
@foreach($analisisFano['advertencias_generales'] as $advertencia)<div style="margin:4px 0">• {{ $advertencia }}</div>@endforeach
@endif
<div class="notice">{{ $analisisFano['nota_validacion'] ?? 'Propuesta referencial no validada físicamente.' }} La propuesta no reserva stock, no descuenta inventario ni crea pallets reales.</div>
@else
<div class="notice"><strong>Análisis de Fano no incluido:</strong> no existe una propuesta IA guardada para esta orden en esta sesión. Ejecuta primero «Analizar y distribuir con Fano» y luego descarga el PDF.</div>
@endif

<h2>Resumen de stock por producto</h2>
<table class="items">
<thead><tr><th>SKU / Producto</th><th class="num">Solicitado</th><th class="num">Stock inicial</th><th class="num">A preparar</th><th class="num">Pendiente</th><th class="num">Cajas</th><th>Pallet</th></tr></thead>
<tbody>
@foreach($resultado['productos'] as $producto)
<tr>
    <td><strong>{{ $producto['sku'] ?? '—' }}</strong><br><span class="muted">{{ $producto['nombre'] }}</span></td>
    <td class="num">{{ number_format($producto['solicitadas'], 0) }}</td>
    <td class="num">{{ number_format($producto['stock_inicial'], 0) }}</td>
    <td class="num">{{ number_format($producto['preparables'], 0) }}</td>
    <td class="num">{{ number_format($producto['pendientes'], 0) }}</td>
    <td class="num">{{ number_format($producto['cajas'], 2) }}</td>
    <td>{{ $producto['pallet_historico'] ?: 'Sin asignación' }}</td>
</tr>
@endforeach
</tbody></table>

@if(count($resultado['advertencias']))
<h2>Observaciones</h2>
@foreach($resultado['advertencias'] as $advertencia)
<div style="margin:4px 0;">• {{ $advertencia }}</div>
@endforeach
@endif

<div class="notice">
    Documento referencial. La simulación utiliza el stock disponible al momento de generar el reporte.
    No reserva stock, no descuenta inventario ni crea pallets reales.
</div>

<div class="footer">
    DISTAN ERP · Reporte de planificación logística
    <span class="right">{{ $orden->numero_orden ?? ('Orden #'.$orden->id) }}</span>
</div>
</body>
</html>
