@extends('layouts.app')

@section('content')
<div class="container-fluid py-3">
    <style>
        .sim-card { border: 0; border-radius: 14px; box-shadow: 0 3px 16px rgba(15, 23, 42, .07); }
        .sim-kpi { min-height: 104px; }
        .sim-kpi .value { font-size: 1.65rem; font-weight: 700; line-height: 1.2; }
        .sim-muted { color: #64748b; }
        .sim-table th { white-space: nowrap; font-size: .82rem; color: #475569; }
        .sim-table td { vertical-align: middle; }
        .print-only { display: none; }
        @media print {
            @page { size: A4 landscape; margin: 12mm; }
            body { background: #fff !important; font-size: 10px; }
            body * { visibility: hidden !important; }
            #reporte-simulacion, #reporte-simulacion * { visibility: visible !important; }
            #reporte-simulacion { position: absolute; left: 0; top: 0; width: 100%; }
            .no-print { display: none !important; }
            .print-only { display: block !important; }
            .sim-card { box-shadow: none !important; border: 1px solid #ddd !important; }
            .table { font-size: 9px; }
            .table th, .table td { padding: 4px 6px !important; }
        }
    </style>

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2 no-print">
        <div>
            <h2 class="mb-1">Simulador de Pallets</h2>
            <div class="sim-muted">Planificación referencial según el stock disponible del almacén.</div>
        </div>
        <span class="badge bg-info text-dark px-3 py-2">Versión 1 · Simulación</span>
    </div>

    @if(session('error'))
        <div class="alert alert-danger no-print">{{ session('error') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger no-print">{{ $errors->first() }}</div>
    @endif

    <div class="card sim-card mb-4 no-print">
        <div class="card-body p-4">
            <form method="POST" action="{{ route('pallets.simulador.calcular') }}" class="row align-items-end g-3">
                @csrf
                <div class="col-lg-8">
                    <label for="order_id" class="form-label fw-semibold">Seleccionar orden activa de supermercado</label>
                    <select name="order_id" id="order_id" class="form-select" required>
                        <option value="">Seleccione una orden...</option>
                        @foreach($ordenes as $orden)
                            <option value="{{ $orden->id }}" {{ old('order_id', $ordenSeleccionada?->id) == $orden->id ? 'selected' : '' }}>
                                {{ $orden->numero_orden ?? ('Orden #' . $orden->id) }}
                                — {{ $orden->client?->nombre_comercial ?? $orden->client?->razon_social ?? 'Cliente' }}
                                — Entrega: {{ $orden->fecha_entrega ? \Illuminate\Support\Carbon::parse($orden->fecha_entrega)->format('d/m/Y') : 'Sin fecha' }}
                                — {{ $orden->estado }}
                            </option>
                        @endforeach
                    </select>
                    @if($ordenes->isEmpty())
                        <small class="text-warning d-block mt-2">No se encontraron órdenes activas de supermercado.</small>
                    @endif
                </div>
                <div class="col-lg-4 d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-grow-1" {{ $ordenes->isEmpty() ? 'disabled' : '' }}>
                        <i class="fas fa-calculator me-1"></i> Simular pallets
                    </button>
                    <a href="{{ route('pallets.simulador') }}" class="btn btn-outline-secondary">Limpiar</a>
                </div>
            </form>
        </div>
    </div>

    @if($resultado && $ordenSeleccionada)
        <div id="reporte-simulacion">
            <div class="print-only mb-3">
                <h2>Reporte de simulación de pallets</h2>
                <p class="mb-1"><strong>Orden:</strong> {{ $ordenSeleccionada->numero_orden ?? ('#' . $ordenSeleccionada->id) }}</p>
                <p class="mb-1"><strong>Cliente:</strong> {{ $ordenSeleccionada->client?->nombre_comercial ?? $ordenSeleccionada->client?->razon_social ?? 'No especificado' }}</p>
                <p><strong>Fecha de simulación:</strong> {{ $resultado['fecha_simulacion']->format('d/m/Y H:i') }}</p>
            </div>

            <div class="d-flex flex-wrap justify-content-between align-items-start mb-3 gap-2">
                <div>
                    <h4 class="mb-1">Resultado de la simulación</h4>
                    <div class="sim-muted">
                        Orden {{ $ordenSeleccionada->numero_orden ?? ('#' . $ordenSeleccionada->id) }} ·
                        {{ $ordenSeleccionada->client?->nombre_comercial ?? $ordenSeleccionada->client?->razon_social ?? 'Cliente' }}
                    </div>
                </div>
                <button type="button" class="btn btn-outline-dark no-print" onclick="window.print()">
                    <i class="fas fa-file-pdf me-1"></i> Imprimir / Guardar PDF
                </button>
            </div>

            @if($resultado['supera_limite'])
                <div class="alert alert-warning">
                    <strong>Atención:</strong> la simulación estima {{ $resultado['total_pallets'] }} pallets,
                    es decir, {{ $resultado['total_pallets'] - 16 }} por encima de la referencia de 16 pallets.
                </div>
            @else
                <div class="alert alert-success">La simulación estima {{ $resultado['total_pallets'] }} pallets; no supera la referencia de 16.</div>
            @endif

            <div class="row g-3 mb-4">
                <div class="col-md-3"><div class="card sim-card sim-kpi"><div class="card-body"><div class="sim-muted small">Pallets estimados</div><div class="value">{{ $resultado['total_pallets'] }}</div></div></div></div>
                <div class="col-md-3"><div class="card sim-card sim-kpi"><div class="card-body"><div class="sim-muted small">Unidades preparables</div><div class="value">{{ number_format($resultado['total_unidades_preparables'], 0) }}</div></div></div></div>
                <div class="col-md-3"><div class="card sim-card sim-kpi"><div class="card-body"><div class="sim-muted small">Unidades pendientes por stock</div><div class="value">{{ number_format($resultado['total_unidades_pendientes'], 0) }}</div></div></div></div>
                <div class="col-md-3"><div class="card sim-card sim-kpi"><div class="card-body"><div class="sim-muted small">Peso estimado de producto</div><div class="value">{{ number_format($resultado['total_peso_kg'], 2) }} <small class="fs-6">kg</small></div></div></div></div>
            </div>

            <div class="card sim-card mb-4">
                <div class="card-header bg-white fw-semibold">Detalle por producto</div>
                <div class="table-responsive">
                    <table class="table table-hover sim-table mb-0">
                        <thead class="table-light"><tr>
                            <th>Producto / SKU</th><th class="text-end">Solicitado (unid.)</th><th class="text-end">Stock inicial (unid.)</th><th class="text-end">A preparar (unid.)</th><th class="text-end">Pendiente (unid.)</th><th class="text-end">Cajas estimadas</th><th class="text-end">Pallets</th><th>Base del cálculo</th>
                        </tr></thead>
                        <tbody>
                        @forelse($resultado['productos'] as $producto)
                            <tr>
                                <td><strong>{{ $producto['nombre'] }}</strong><br><small class="sim-muted">{{ $producto['sku'] ?? 'Sin SKU' }}</small></td>
                                <td class="text-end">{{ number_format($producto['solicitadas'], 0) }}</td>
                                <td class="text-end">{{ number_format($producto['stock_inicial'], 0) }}</td>
                                <td class="text-end fw-semibold">{{ number_format($producto['preparables'], 0) }}</td>
                                <td class="text-end">{{ number_format($producto['pendientes'], 0) }}</td>
                                <td class="text-end">{{ number_format($producto['cajas'], 2) }}</td>
                                <td class="text-end">{{ $producto['pallets'] }}</td>
                                <td><small>{{ $producto['metodo'] }}</small></td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center py-4">La orden no tiene productos para simular.</td></tr>
                        @endforelse
                        </tbody>
                        <tfoot class="table-light fw-semibold"><tr>
                            <td>TOTALES</td><td></td><td></td><td class="text-end">{{ number_format($resultado['total_unidades_preparables'], 0) }}</td><td class="text-end">{{ number_format($resultado['total_unidades_pendientes'], 0) }}</td><td class="text-end">{{ number_format($resultado['total_cajas'], 2) }}</td><td class="text-end">{{ $resultado['total_pallets'] }}</td><td></td>
                        </tr></tfoot>
                    </table>
                </div>
            </div>

            <div class="card sim-card mb-4">
                <div class="card-header bg-white fw-semibold">Distribución estimada de pallets</div>
                <div class="table-responsive">
                    <table class="table sim-table mb-0">
                        <thead class="table-light"><tr><th>Pallet</th><th>Producto</th><th>SKU</th><th class="text-end">Cajas estimadas</th><th>Referencia</th></tr></thead>
                        <tbody>
                        @forelse($resultado['pallets'] as $pallet)
                            <tr><td><strong>P{{ str_pad($pallet['numero'], 2, '0', STR_PAD_LEFT) }}</strong></td><td>{{ $pallet['producto'] }}</td><td>{{ $pallet['sku'] ?? '—' }}</td><td class="text-end">{{ number_format($pallet['cajas'], 2) }}</td><td>{{ $pallet['capacidad'] ? number_format($pallet['capacidad'], 2) . ' cajas/pallet' : 'Capacidad no registrada' }}</td></tr>
                        @empty
                            <tr><td colspan="5" class="text-center py-3">No hay unidades disponibles para preparar.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            @if(count($resultado['advertencias']))
                <div class="card sim-card mb-4">
                    <div class="card-header bg-white fw-semibold">Observaciones de la simulación</div>
                    <div class="card-body">
                        <ul class="mb-0">@foreach($resultado['advertencias'] as $advertencia)<li>{{ $advertencia }}</li>@endforeach</ul>
                    </div>
                </div>
            @endif

            <p class="small sim-muted print-only">Documento referencial. La simulación no reserva stock, no descuenta inventario y no crea pallets reales. Los productos sin capacidad logística activa requieren validación operativa.</p>
            <p class="small sim-muted no-print">La simulación es informativa: no reserva stock, no descuenta inventario ni crea pallets reales. Los productos sin capacidad logística activa se estiman provisionalmente por separado.</p>
        </div>
    @endif
</div>
@endsection
