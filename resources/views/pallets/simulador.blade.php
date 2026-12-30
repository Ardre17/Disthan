@extends('layouts.app')

@section('content')
<div class="container-fluid py-3">
    <style>
        .sim-card{border:0;border-radius:14px;box-shadow:0 3px 16px rgba(15,23,42,.07)}
        .sim-kpi{min-height:104px}.sim-kpi .value{font-size:1.65rem;font-weight:700;line-height:1.2}
        .sim-muted{color:#64748b}.sim-table th{white-space:nowrap;font-size:.82rem;color:#475569}
        .sim-table td{vertical-align:middle}.print-only{display:none}
        @media print{@page{size:A4 landscape;margin:12mm}body{background:#fff!important;font-size:10px}body *{visibility:hidden!important}#reporte-simulacion,#reporte-simulacion *{visibility:visible!important}#reporte-simulacion{position:absolute;left:0;top:0;width:100%}.no-print{display:none!important}.print-only{display:block!important}.sim-card{box-shadow:none!important;border:1px solid #ddd!important}.table{font-size:9px}.table th,.table td{padding:4px 6px!important}}
    </style>

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2 no-print">
        <div><h2 class="mb-1">Simulador de Pallets</h2><div class="sim-muted">Simulación según stock disponible y distribución histórica de la orden.</div></div>
        <span class="badge bg-info text-dark px-3 py-2">Versión 1 · Simulación</span>
    </div>

    @if(session('error'))<div class="alert alert-danger no-print">{{ session('error') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger no-print">{{ $errors->first() }}</div>@endif

    <div class="card sim-card mb-4 no-print"><div class="card-body p-4">
        <form method="POST" action="{{ route('pallets.simulador.calcular') }}" class="row align-items-end g-3">@csrf
            <div class="col-lg-8"><label for="order_id" class="form-label fw-semibold">Seleccionar orden activa de supermercado</label>
                <select name="order_id" id="order_id" class="form-select" required><option value="">Seleccione una orden...</option>
                    @foreach($ordenes as $orden)
                        <option value="{{ $orden->id }}" {{ old('order_id', $ordenSeleccionada?->id) == $orden->id ? 'selected' : '' }}>{{ $orden->numero_orden ?? ('Orden #' . $orden->id) }} — {{ $orden->client?->nombre_comercial ?? $orden->client?->razon_social ?? 'Cliente' }} — Entrega: {{ $orden->fecha_entrega ? \Illuminate\Support\Carbon::parse($orden->fecha_entrega)->format('d/m/Y') : 'Sin fecha' }} — {{ $orden->estado }}</option>
                    @endforeach
                </select>
                @if($ordenes->isEmpty())<small class="text-warning d-block mt-2">No se encontraron órdenes activas de supermercado.</small>@endif
            </div>
            <div class="col-lg-4 d-flex gap-2"><button type="submit" class="btn btn-primary flex-grow-1" {{ $ordenes->isEmpty() ? 'disabled' : '' }}><i class="fas fa-calculator me-1"></i> Simular pallets</button><a href="{{ route('pallets.simulador') }}" class="btn btn-outline-secondary">Limpiar</a></div>
        </form>
    </div></div>

    @if($resultado && $ordenSeleccionada)
    <div id="reporte-simulacion">
        <div class="print-only mb-3"><h2>Reporte de simulación de pallets</h2>
            <p class="mb-1"><strong>Orden:</strong> {{ $ordenSeleccionada->numero_orden ?? ('#'.$ordenSeleccionada->id) }}</p>
            <p class="mb-1"><strong>Cliente:</strong> {{ $ordenSeleccionada->client?->nombre_comercial ?? $ordenSeleccionada->client?->razon_social ?? 'No especificado' }}</p>
            <p><strong>Fecha:</strong> {{ $resultado['fecha_simulacion']->format('d/m/Y H:i') }}</p>
        </div>
        <div class="d-flex flex-wrap justify-content-between align-items-start mb-3 gap-2">
            <div><h4 class="mb-1">Resultado de la simulación</h4><div class="sim-muted">Orden {{ $ordenSeleccionada->numero_orden ?? ('#'.$ordenSeleccionada->id) }} · {{ $ordenSeleccionada->client?->nombre_comercial ?? $ordenSeleccionada->client?->razon_social ?? 'Cliente' }}</div></div>
            <button type="button" class="btn btn-outline-dark no-print" onclick="window.print()"><i class="fas fa-file-pdf me-1"></i> Imprimir / Guardar PDF</button>
        </div>

        @if($resultado['total_pallets'] > 0)
            @if($resultado['supera_limite'])<div class="alert alert-warning">La orden tiene {{ $resultado['total_pallets'] }} grupos históricos, {{ $resultado['total_pallets'] - 16 }} por encima de la referencia de 16.</div>
            @else<div class="alert alert-success">Se identificaron {{ $resultado['total_pallets'] }} pallets a partir de las asignaciones históricas de esta orden. Las cantidades se recalcularon con el stock actual.</div>@endif
        @elseif(!empty($resultado['prediccion']))
            @if($resultado['supera_limite'])<div class="alert alert-warning">La estimación es de {{ $resultado['prediccion']['pallets_estimados'] }} pallets, por encima de la referencia de 16. Es una proyección estadística, no una distribución física confirmada.</div>
            @else<div class="alert alert-info">Orden sin pallets asignados: se calculó una estimación a partir del historial del mismo cliente y las cajas disponibles según el stock actual.</div>@endif
        @else<div class="alert alert-warning">No hay una distribución histórica ni suficientes datos comparables para estimar los pallets.</div>@endif

        @if(!empty($resultado['prediccion']))
            <div class="card sim-card mb-4"><div class="card-body">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
                    <div><div class="sim-muted small fw-semibold text-uppercase">Predicción de pallets · basada en historial</div>
                        <div class="display-5 fw-bold">{{ $resultado['prediccion']['pallets_estimados'] }} <span class="fs-5 fw-normal">pallets estimados</span></div>
                        <div class="text-muted">Rango orientativo: {{ $resultado['prediccion']['minimo'] }} a {{ $resultado['prediccion']['maximo'] }} pallets</div>
                    </div>
                    <div class="text-md-end"><div class="small sim-muted">Base de cálculo</div><strong>{{ $resultado['prediccion']['pallets_historicos_analizados'] }} pallets históricos</strong><div class="small sim-muted">Mediana: {{ number_format($resultado['prediccion']['cajas_mediana_historica'], 1) }} cajas por pallet</div></div>
                </div>
                <hr><p class="small mb-0">La predicción estima solamente la cantidad total. No asigna todavía los SKU a posiciones P01, P02, etc. La distribución física requiere validar dimensiones, peso, altura y compatibilidad de mezcla.</p>
            </div></div>
        @endif

        <div class="row g-3 mb-4">
            <div class="col-md-3"><div class="card sim-card sim-kpi"><div class="card-body"><div class="sim-muted small">{{ !empty($resultado['prediccion']) ? 'Pallets estimados' : 'Pallets históricos identificados' }}</div><div class="value">{{ !empty($resultado['prediccion']) ? $resultado['prediccion']['pallets_estimados'] : $resultado['total_pallets'] }}</div></div></div></div>
            <div class="col-md-3"><div class="card sim-card sim-kpi"><div class="card-body"><div class="sim-muted small">Unidades preparables</div><div class="value">{{ number_format($resultado['total_unidades_preparables'],0) }}</div></div></div></div>
            <div class="col-md-3"><div class="card sim-card sim-kpi"><div class="card-body"><div class="sim-muted small">Unidades pendientes por stock</div><div class="value">{{ number_format($resultado['total_unidades_pendientes'],0) }}</div></div></div></div>
            <div class="col-md-3"><div class="card sim-card sim-kpi"><div class="card-body"><div class="sim-muted small">Peso estimado de producto</div><div class="value">{{ number_format($resultado['total_peso_kg'],2) }} <small class="fs-6">kg</small></div></div></div></div>
        </div>

        <div class="card sim-card mb-4"><div class="card-header bg-white fw-semibold">Distribución por pallet histórico</div><div class="card-body">
            @forelse($resultado['pallets'] as $pallet)
                <div class="border rounded-3 p-3 mb-3">
                    <div class="d-flex flex-wrap justify-content-between align-items-center mb-2"><h5 class="mb-0">{{ $pallet['codigo'] }}</h5><div class="small sim-muted">{{ number_format($pallet['total_cajas'],2) }} cajas disponibles · {{ number_format($pallet['peso_kg'],2) }} kg estimados · {{ count($pallet['productos']) }} SKU</div></div>
                    <div class="table-responsive"><table class="table table-sm sim-table mb-0"><thead class="table-light"><tr><th>Producto</th><th>SKU</th><th class="text-end">Unidades a preparar</th><th class="text-end">Cajas</th><th class="text-end">Pendiente (unid.)</th></tr></thead><tbody>
                        @foreach($pallet['productos'] as $producto)<tr><td>{{ $producto['nombre'] }}</td><td>{{ $producto['sku'] ?? '—' }}</td><td class="text-end">{{ number_format($producto['preparables'],0) }}</td><td class="text-end">{{ number_format($producto['cajas'],2) }}</td><td class="text-end">{{ number_format($producto['pendientes'],0) }}</td></tr>@endforeach
                    </tbody></table></div>
                </div>
            @empty<p class="text-muted mb-0">No hay grupos de pallets históricos asignados.</p>@endforelse
        </div></div>

        @if(count($resultado['sin_asignacion']))
            <div class="card sim-card mb-4"><div class="card-header bg-white fw-semibold">Productos disponibles sin pallet histórico asignado</div><div class="table-responsive"><table class="table table-sm sim-table mb-0"><thead class="table-light"><tr><th>Producto</th><th>SKU</th><th class="text-end">Unidades a preparar</th><th class="text-end">Cajas</th></tr></thead><tbody>
                @foreach($resultado['sin_asignacion'] as $producto)<tr><td>{{ $producto['nombre'] }}</td><td>{{ $producto['sku'] ?? '—' }}</td><td class="text-end">{{ number_format($producto['preparables'],0) }}</td><td class="text-end">{{ number_format($producto['cajas'],2) }}</td></tr>@endforeach
            </tbody></table></div></div>
        @endif

        <div class="card sim-card mb-4"><div class="card-header bg-white fw-semibold">Detalle de stock por producto</div><div class="table-responsive"><table class="table table-hover sim-table mb-0"><thead class="table-light"><tr><th>Producto / SKU</th><th class="text-end">Solicitado (unid.)</th><th class="text-end">Stock inicial (unid.)</th><th class="text-end">A preparar (unid.)</th><th class="text-end">Pendiente (unid.)</th><th class="text-end">Cajas</th><th>Pallet histórico</th></tr></thead><tbody>
            @forelse($resultado['productos'] as $producto)<tr><td><strong>{{ $producto['nombre'] }}</strong><br><small class="sim-muted">{{ $producto['sku'] ?? 'Sin SKU' }}</small></td><td class="text-end">{{ number_format($producto['solicitadas'],0) }}</td><td class="text-end">{{ number_format($producto['stock_inicial'],0) }}</td><td class="text-end fw-semibold">{{ number_format($producto['preparables'],0) }}</td><td class="text-end">{{ number_format($producto['pendientes'],0) }}</td><td class="text-end">{{ number_format($producto['cajas'],2) }}</td><td>{{ $producto['pallet_historico'] ?: 'Sin asignación' }}</td></tr>
            @empty<tr><td colspan="7" class="text-center py-4">La orden no tiene productos.</td></tr>@endforelse
        </tbody><tfoot class="table-light fw-semibold"><tr><td>TOTALES</td><td></td><td></td><td class="text-end">{{ number_format($resultado['total_unidades_preparables'],0) }}</td><td class="text-end">{{ number_format($resultado['total_unidades_pendientes'],0) }}</td><td class="text-end">{{ number_format($resultado['total_cajas'],2) }}</td><td></td></tr></tfoot></table></div></div>

        @if(count($resultado['advertencias']))<div class="card sim-card mb-4"><div class="card-header bg-white fw-semibold">Observaciones</div><div class="card-body"><ul class="mb-0">@foreach($resultado['advertencias'] as $advertencia)<li>{{ $advertencia }}</li>@endforeach</ul></div></div>@endif
        <p class="small sim-muted print-only">Documento referencial. Se conserva la agrupación histórica de order_details.paleta y se recalculan cantidades con el stock actual. No reserva stock, no descuenta inventario ni crea pallets reales.</p>
        <p class="small sim-muted no-print">Si la orden ya tiene pallets asignados, se conserva esa agrupación. Si no tiene asignaciones, se estima solo el total mediante históricos comparables; no se inventa la composición física de cada pallet.</p>
    </div>
    @endif
</div>
@endsection
