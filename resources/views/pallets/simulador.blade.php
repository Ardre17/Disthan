@extends('layouts.app')

@section('content')
<div class="container-fluid py-3 sim">
    <style>
        /* Estilos propios: la vista no depende de Bootstrap ni de Font Awesome */
        .sim{padding:16px 20px;font-size:14px;line-height:1.45}
        .sim *,.sim *::before,.sim *::after{box-sizing:border-box}
        .sim h2{font-size:26px;margin:0;line-height:1.2}.sim h3{font-size:20px;margin:0;font-weight:700}.sim h5{font-size:18px}
        .sim p{margin:0}.sim strong,.sim b,.sim .fw-bold{font-weight:700}
        .sim .d-flex{display:flex}.sim .d-block{display:block}.sim .flex-wrap{flex-wrap:wrap}.sim .flex-grow-1{flex:1 1 0}
        .sim .justify-content-between{justify-content:space-between}.sim .justify-content-end{justify-content:flex-end}
        .sim .align-items-center{align-items:center}
        .sim .gap-2{gap:8px}.sim .gap-3{gap:16px}
        .sim .mb-0{margin-bottom:0}.sim .mb-2{margin-bottom:8px}.sim .mb-3{margin-bottom:14px}.sim .mb-4{margin-bottom:22px}
        .sim .mt-2{margin-top:8px}.sim .me-1{margin-right:5px}.sim .me-2{margin-right:8px}
        .sim .p-3{padding:14px 16px}.sim .px-4{padding-left:22px;padding-right:22px}.sim .py-4{padding-top:22px;padding-bottom:22px}
        .sim .h-100{height:100%}.sim .fw-semibold{font-weight:600}.sim .fw-normal{font-weight:400}
        .sim .small,.sim small{font-size:12px}.sim .fs-3{font-size:26px}.sim .fs-5{font-size:17px}.sim .fs-6{font-size:12px}
        .sim .text-end{text-align:right}.sim .text-center{text-align:center}
        .sim .text-danger{color:#c62828}.sim .text-warning{color:#b45309}.sim .text-primary{color:#1d4ed8}.sim .text-dark{color:#1f2937}
        .sim .bg-primary-subtle{background:#dbeafe}.sim .bg-warning{background:#fcd34d}
        .sim .badge{display:inline-block;padding:3px 10px;border-radius:6px;font-weight:700;white-space:nowrap}
        .sim .rounded-pill{border-radius:20px}
        .sim .row{display:grid;grid-template-columns:repeat(12,minmax(0,1fr));gap:14px}
        .sim .row>*{grid-column:1/-1}
        @media (min-width:992px){.sim .row>.col-lg-7{grid-column:span 7}.sim .row>.col-lg-5{grid-column:span 5}.sim .text-md-end{text-align:right}}
        .sim .alert{border:1px solid;border-radius:10px;padding:12px 16px;margin-bottom:14px}
        .sim .alert-danger{background:#fdecec;border-color:#f5b5b5;color:#8a1c1c}
        .sim .alert-warning{background:#fff7e6;border-color:#fde3a7;color:#7a4b00}
        .sim .alert-info{background:#e8f4fd;border-color:#b6dbf7;color:#0b4a75}
        .sim .form-select{height:40px;border:1px solid #cbd5e1;border-radius:8px;background-color:#fff;padding:0 36px 0 12px;font-size:14px}
        .sim .btn{display:inline-flex;align-items:center;justify-content:center;gap:4px;min-height:40px;padding:8px 18px;border:1px solid transparent;border-radius:8px;font-weight:600;cursor:pointer;text-decoration:none;white-space:nowrap}
        .sim .btn:disabled{opacity:.5;cursor:not-allowed}
        .sim .btn:focus-visible,.sim .form-select:focus-visible{outline:3px solid #60a5fa;outline-offset:2px}
        .sim .btn-outline-secondary{background:#fff;border-color:#94a3b8;color:#1f2937}
        .sim .btn-outline-secondary:hover{background:#f1f5f9}
        .sim .sim-btn-go{background:#1f8a3b;color:#fff;padding-left:26px;padding-right:26px}
        .sim .sim-btn-go:hover{background:#176d2e}
        .sim .sim-btn-new{background:#0b3b82;color:#fff}
        .sim .sim-btn-new:hover{background:#082c63}
        .sim .table-responsive{overflow-x:auto}
        .sim .table{width:100%;border-collapse:collapse}
        .sim .table th,.sim .table td{padding:6px 10px;border-bottom:1px solid #e5e9f2;text-align:left;font-weight:400}
        .sim .table th{font-weight:700}.sim .table td.fw-bold{font-weight:700}.sim .table td.fw-semibold,.sim .table tfoot td{font-weight:600}
        .sim .table .text-end{text-align:right}.sim .table .text-center{text-align:center}
        .sim .table-light,.sim .table-light th{background:#f4f6fb}
        .sim-ico{display:inline-block;width:1.15em;height:1.15em;vertical-align:-.2em;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round;flex:none}
        .sim{color:#0f1f4b}
        .sim-box{background:#fff;border:1px solid #e3e8f2;border-radius:12px;box-shadow:0 2px 10px rgba(15,31,75,.05)}
        .sim-muted{color:#64748b}
        .sim-logo{height:58px;max-width:170px;object-fit:contain}
        .sim-head-icon{width:52px;height:52px;border-radius:12px;background:#e8f7ee;color:#15803d;display:flex;align-items:center;justify-content:center;font-size:28px}
        .sim-strip{display:flex;flex-wrap:wrap;background:#f4f8ff}
        .sim-stat{display:flex;align-items:center;gap:12px;padding:14px 22px;border-left:1px solid #dbe4f3}
        .sim-stat:first-child{border-left:0;flex:1 1 280px}
        .sim-stat>.sim-ico{width:30px;height:30px;color:#1d4ed8}
        .sim-stat b{display:block;font-size:1.3rem;line-height:1.1}
        .sim-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(310px,1fr));gap:14px}
        .sim-pallet{--c:#1f7a34;--soft:#eaf7ee;border:1px solid var(--c);border-radius:12px;overflow:hidden;background:#fff;display:flex;flex-direction:column}
        .sim-pallet.c1{--c:#1554b5;--soft:#eaf2fd}.sim-pallet.c2{--c:#0f7c86;--soft:#e6f6f7}
        .sim-pallet.c3{--c:#6d3fb8;--soft:#f2ecfb}.sim-pallet.c4{--c:#b45309;--soft:#fdf3e7}
        .sim-pallet-head{background:var(--c);color:#fff;padding:11px 14px;display:flex;justify-content:space-between;align-items:center}
        .sim-pallet-head h5{margin:0;color:#fff;font-weight:700}
        .sim-pill{background:#fff;color:var(--c);border-radius:20px;padding:3px 12px;font-size:.8rem;font-weight:700}
        .sim-pallet table{margin:0;font-size:.8rem}
        .sim-pallet th{color:var(--c);white-space:nowrap}
        .sim-pallet td{vertical-align:middle}
        .sim-pallet-foot{margin-top:auto;background:var(--soft);color:var(--c);padding:10px 14px;display:flex;justify-content:space-between;align-items:center;font-weight:700}
        .sim-summary{background:#f1effd;border-radius:12px;display:flex;flex-wrap:wrap;align-items:center;gap:26px;padding:14px 20px}
        .sim-summary b{display:block;font-size:1.25rem;text-align:center}
        .sim-warn{background:#fff7e6;border:1px solid #fde3a7;border-radius:12px;padding:14px 18px}
        .sim-table th{white-space:nowrap;font-size:.82rem;color:#475569}
        .sim-table td{vertical-align:middle}
        .print-only{display:none}

        /* Pantalla de carga de Fano: reutiliza el recurso gráfico institucional */
        .fano-loading{position:fixed;inset:0;z-index:99999;display:none;align-items:center;justify-content:center;padding:22px;background:rgba(8,20,48,.58);backdrop-filter:blur(5px)}
        .fano-loading.is-active{display:flex}
        .fano-loading-card{width:min(440px,100%);background:#fff;border:1px solid #e8e5fb;border-radius:22px;padding:28px 26px 24px;text-align:center;box-shadow:0 24px 80px rgba(8,20,48,.28);animation:fanoIn .25s ease-out}
        .fano-loading-avatar{width:164px;height:164px;object-fit:contain;display:block;margin:0 auto 12px;animation:fanoFloat 2.4s ease-in-out infinite}
        .fano-loading-kicker{display:inline-flex;align-items:center;gap:7px;padding:5px 11px;border-radius:20px;background:#f1edff;color:#7042b5;font-size:11px;font-weight:800;letter-spacing:.08em;text-transform:uppercase}
        .fano-loading-title{margin:13px 0 6px;color:#172554;font-size:22px;font-weight:800}
        .fano-loading-copy{color:#64748b;font-size:13px;line-height:1.55;margin:0 auto;max-width:330px}
        .fano-loading-track{height:7px;background:#eeeaf8;border-radius:20px;overflow:hidden;margin:20px 0 9px}
        .fano-loading-track span{display:block;width:38%;height:100%;border-radius:20px;background:linear-gradient(90deg,#7651c8,#24a6a1);animation:fanoProgress 1.45s ease-in-out infinite}
        .fano-loading-status{font-size:11px;color:#7c6aa6;font-weight:600;min-height:17px}
        @keyframes fanoFloat{0%,100%{transform:translateY(0)}50%{transform:translateY(-7px)}}
        @keyframes fanoProgress{0%{transform:translateX(-110%)}100%{transform:translateX(290%)}}
        @keyframes fanoIn{from{opacity:0;transform:translateY(8px) scale(.98)}to{opacity:1;transform:translateY(0) scale(1)}}
        @media(prefers-reduced-motion:reduce){.fano-loading-avatar,.fano-loading-track span{animation:none}}
        @media print{
            @page{size:A4 landscape;margin:10mm}
            body{background:#fff!important;font-size:10px}
            body *{visibility:hidden!important}
            #reporte-simulacion,#reporte-simulacion *{visibility:visible!important}
            #reporte-simulacion{position:absolute;left:0;top:0;width:100%;-webkit-print-color-adjust:exact;print-color-adjust:exact}
            .sim .no-print{display:none!important}
            .sim .print-only{display:flex!important}
            .sim-grid{grid-template-columns:repeat(3,1fr);gap:8px}
            .sim-pallet{break-inside:avoid}
            .sim-box{box-shadow:none}
            .sim .table th,.sim .table td{padding:3px 5px!important;font-size:9px}
        }
    </style>

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-3 no-print">
        <div class="d-flex align-items-center gap-3">
            <div class="sim-head-icon"><svg class="sim-ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 4h6v8H5zM13 7h6v5h-6zM3 15h18M3 19h18M5 15v4M12 15v4M19 15v4"/></svg></div>
            <div><h2 class="mb-0 fw-bold">Simulador de Pallets</h2><div class="sim-muted">Planificación y distribución de productos por pallet</div></div>
        </div>
        <img src="{{ asset('icons/valle-fertil-logo-transparente.png') }}" alt="Valle Fértil" class="sim-logo">
    </div>

    <div id="fanoLoading" class="fano-loading" role="status" aria-live="polite" aria-hidden="true">
        <div class="fano-loading-card">
            <span class="fano-loading-kicker">✦ Fano · IA logística</span>
            <img src="{{ asset('images/fano-analizando.png') }}" alt="Fano analizando la orden" class="fano-loading-avatar">
            <h3 class="fano-loading-title">Analizando tu orden...</h3>
            <p class="fano-loading-copy">Estamos calculando las cantidades disponibles y preparando la distribución de pallets con la información de DISTAN.</p>
            <div class="fano-loading-track" aria-hidden="true"><span></span></div>
            <div class="fano-loading-status" id="fanoLoadingStatus">Consultando productos y stock disponible</div>
        </div>
    </div>

    @if(session('error'))<div class="alert alert-danger no-print">{{ session('error') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger no-print">{{ $errors->first() }}</div>@endif

    <div class="sim-box p-3 mb-3 no-print">
        <form method="POST" action="{{ route('pallets.simulador.calcular') }}" class="d-flex flex-wrap align-items-center gap-2">
            @csrf
            <label for="order_id" class="fw-semibold mb-0">Orden:</label>
            <select name="order_id" id="order_id" class="form-select flex-grow-1" style="max-width:640px;min-width:220px" required>
                <option value="">Seleccione una orden...</option>
                @foreach($ordenes as $orden)
                    <option value="{{ $orden->id }}" {{ old('order_id', $ordenSeleccionada?->id) == $orden->id ? 'selected' : '' }}>{{ $orden->numero_orden ?? ('Orden #' . $orden->id) }} — {{ $orden->client?->nombre_comercial ?? $orden->client?->razon_social ?? 'Cliente' }} — Entrega: {{ $orden->fecha_entrega ? \Illuminate\Support\Carbon::parse($orden->fecha_entrega)->format('d/m/Y') : 'Sin fecha' }} — {{ $orden->estado }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn sim-btn-go px-4" {{ $ordenes->isEmpty() ? 'disabled' : '' }}><svg class="sim-ico me-1" viewBox="0 0 24 24" aria-hidden="true"><path d="M7 5l12 7-12 7z"/></svg> Simular Pallets</button>
        </form>
        @if($ordenes->isEmpty())<small class="text-warning d-block mt-2">No se encontraron órdenes activas de supermercado.</small>@endif
    </div>

    @if($resultado && $ordenSeleccionada)
    @php
        $numeroOrden = $ordenSeleccionada->numero_orden ?? ('#' . $ordenSeleccionada->id);
        $nombreCliente = $ordenSeleccionada->client?->nombre_comercial ?? $ordenSeleccionada->client?->razon_social ?? 'No especificado';
        $hayPrediccion = !empty($resultado['prediccion']);
        $totalPallets = $hayPrediccion ? $resultado['prediccion']['pallets_estimados'] : $resultado['total_pallets'];
        $totalSku = count($resultado['productos']);
        $sinAsignar = count($resultado['sin_asignacion']);
        $filasExcel = collect($resultado['productos'])->map(fn ($p) => [
            $p['sku'] ?? '', $p['nombre'], $p['solicitadas'], $p['stock_inicial'], $p['preparables'],
            $p['pendientes'], round($p['cajas'], 2), $p['pallet_historico'] ?: 'Sin asignación',
        ])->values();
    @endphp
    <div id="reporte-simulacion">
        <div class="print-only justify-content-between align-items-center mb-2">
            <div><h3 class="mb-0">Reporte de simulación de pallets</h3><div>Fecha: {{ $resultado['fecha_simulacion']->format('d/m/Y H:i') }}</div></div>
            <img src="{{ asset('icons/valle-fertil-logo-transparente.png') }}" alt="Valle Fértil" class="sim-logo">
        </div>

        <div class="sim-box sim-strip mb-3">
            <div class="sim-stat">
                <svg class="sim-ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 4H5v17h14V4h-3M9 2h6v4H9zM9 11h6M9 15h6"/></svg>
                <div>
                    <b>{{ $numeroOrden }} <span class="badge rounded-pill bg-primary-subtle text-primary fs-6">SUPERMERCADO</span></b>
                    <div class="small">Cliente: <strong>{{ $nombreCliente }}</strong></div>
                    <div class="small">Estado: <strong>{{ $ordenSeleccionada->estado }}</strong></div>
                </div>
            </div>
            <div class="sim-stat"><svg class="sim-ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5h16v16H4zM4 10h16M8 3v4M16 3v4"/></svg><div><div class="small">Fecha de entrega</div><strong>{{ $ordenSeleccionada->fecha_entrega ? \Illuminate\Support\Carbon::parse($ordenSeleccionada->fecha_entrega)->format('d/m/Y') : '—' }}</strong></div></div>
            <div class="sim-stat"><svg class="sim-ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3l8 4v10l-8 4-8-4V7zM4 7l8 4 8-4M12 11v10"/></svg><div><b>{{ $totalSku }}</b><span class="small">SKU</span></div></div>
            <div class="sim-stat"><svg class="sim-ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 3h8v8H8zM3 13h8v8H3zM13 13h8v8h-8z"/></svg><div><b>{{ number_format($resultado['total_cajas'], 2) }}</b><span class="small">Cajas totales</span></div></div>
            <div class="sim-stat"><svg class="sim-ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 4h6v8H5zM13 7h6v5h-6zM3 15h18M3 19h18M5 15v4M12 15v4M19 15v4"/></svg><div><b>{{ $totalPallets }}</b><span class="small">{{ $hayPrediccion ? 'Pallets estimados' : 'Pallets' }}</span></div></div>
        </div>

        @if($resultado['total_pallets'] > 0)
            @if($resultado['supera_limite'])<div class="alert alert-warning">La orden tiene {{ $resultado['total_pallets'] }} grupos históricos, {{ $resultado['total_pallets'] - 16 }} por encima de la referencia de 16.</div>@endif
        @elseif($hayPrediccion)
            @if($resultado['supera_limite'])<div class="alert alert-warning">La estimación es de {{ $resultado['prediccion']['pallets_estimados'] }} pallets, por encima de la referencia de 16. Es una proyección estadística, no una distribución física confirmada.</div>
            @else<div class="alert alert-info">Orden sin pallets asignados: se calculó una estimación a partir del historial del mismo cliente y las cajas disponibles según el stock actual.</div>@endif
        @else
            <div class="alert alert-warning">No hay una distribución histórica ni suficientes datos comparables para estimar los pallets.</div>
        @endif

        @if($hayPrediccion)
            <div class="sim-box p-3 mb-3">
                <div class="d-flex flex-wrap justify-content-between gap-3">
                    <div>
                        <div class="sim-muted small">Predicción basada en historial</div>
                        <div class="fs-3 fw-bold">{{ $resultado['prediccion']['pallets_estimados'] }} pallets estimados</div>
                        <div class="sim-muted">Rango orientativo: {{ $resultado['prediccion']['minimo'] }} a {{ $resultado['prediccion']['maximo'] }} pallets</div>
                    </div>
                    <div class="text-md-end">
                        <div class="small sim-muted">Base de cálculo</div>
                        <strong>{{ $resultado['prediccion']['pallets_historicos_analizados'] }} pallets históricos</strong>
                        <div class="small sim-muted">Mediana: {{ number_format($resultado['prediccion']['cajas_mediana_historica'], 1) }} cajas por pallet</div>
                    </div>
                </div>
                <p class="small mb-0 mt-2">La predicción estima solamente la cantidad total. No asigna todavía los SKU a posiciones P01, P02, etc. La distribución física requiere validar dimensiones, peso, altura y compatibilidad de mezcla.</p>
            </div>
        @endif

        <div class="sim-grid mb-3">
            @forelse($resultado['pallets'] as $pallet)
                <div class="sim-pallet c{{ $loop->index % 5 }}">
                    <div class="sim-pallet-head">
                        <h5><svg class="sim-ico me-2" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 4h6v8H5zM13 7h6v5h-6zM3 15h18M3 19h18M5 15v4M12 15v4M19 15v4"/></svg>{{ $pallet['codigo'] }}</h5>
                        <span class="sim-pill">{{ count($pallet['productos']) }} SKU | {{ number_format($pallet['total_cajas'], 2) }} Cajas</span>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead><tr><th>SKU</th><th>Producto</th><th class="text-end">Cajas</th><th class="text-end">Unid.</th></tr></thead>
                            <tbody>
                                @foreach($pallet['productos'] as $producto)
                                    <tr>
                                        <td class="fw-bold">{{ $producto['sku'] ?? '—' }}</td>
                                        <td>{{ $producto['nombre'] }}@if($producto['pendientes'] > 0)<div class="text-danger">Pendiente: {{ number_format($producto['pendientes'], 0) }} unid.</div>@endif</td>
                                        <td class="text-end fw-semibold">{{ number_format($producto['cajas'], 2) }}</td>
                                        <td class="text-end">{{ number_format($producto['preparables'], 0) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="sim-pallet-foot">
                        <span><svg class="sim-ico me-1" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3l8 4v10l-8 4-8-4V7zM4 7l8 4 8-4M12 11v10"/></svg> Total {{ $pallet['codigo'] }}<small class="d-block fw-normal">{{ number_format($pallet['peso_kg'], 2) }} kg estimados</small></span>
                        <span class="fs-5">{{ number_format($pallet['total_cajas'], 2) }} Cajas</span>
                    </div>
                </div>
            @empty
                <p class="sim-muted mb-0">No hay grupos de pallets históricos asignados.</p>
            @endforelse
        </div>

        <div class="row g-3 mb-3">
            <div class="{{ $sinAsignar ? 'col-lg-7' : 'col-12' }}">
                <div class="sim-summary h-100">
                    <strong><svg class="sim-ico me-2" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3l8 4v10l-8 4-8-4V7zM4 7l8 4 8-4M12 11v10"/></svg>Resumen de la orden</strong>
                    <div><b>{{ $totalPallets }}</b><span class="small">Pallets</span></div>
                    <div><b>{{ $totalSku }}</b><span class="small">SKU</span></div>
                    <div><b>{{ number_format($resultado['total_cajas'], 2) }}</b><span class="small">Cajas</span></div>
                    <div><b>{{ number_format($resultado['total_unidades_preparables'], 0) }}</b><span class="small">Unidades</span></div>
                    <div><b>{{ number_format($resultado['total_unidades_pendientes'], 0) }}</b><span class="small">Pendientes</span></div>
                    <div><b>{{ number_format($resultado['total_peso_kg'], 2) }}</b><span class="small">Peso (kg)</span></div>
                </div>
            </div>
            @if($sinAsignar)
                <div class="col-lg-5">
                    <div class="sim-warn h-100 d-flex justify-content-between align-items-center gap-3">
                        <div><strong><svg class="sim-ico me-1" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 11v6M12 7h.01"/></svg> Productos sin asignación de pallet</strong><div class="small">Productos disponibles que no cuentan con pallet asignado.</div></div>
                        <span class="badge bg-warning text-dark fs-6">{{ $sinAsignar }} SKU</span>
                    </div>
                </div>
            @endif
        </div>

        @if(empty($resultado['pallets']))
            <section class="sim-box p-3 mb-4 no-print" id="fano-analysis-panel" style="border:1px solid #d9c9f4;background:linear-gradient(135deg,#fff 0%,#faf7ff 100%)">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                    <div class="d-flex align-items-center gap-3" style="min-width:240px;flex:1">
                        <img src="{{ asset('images/fano-avatar.png') }}" alt="Fano" style="width:68px;height:68px;object-fit:contain">
                        <div>
                            <div class="fw-bold" style="font-size:17px;color:#6337a4">Fano · Asistente de logística</div>
                            <p class="small sim-muted mt-2">Analiza los productos disponibles, el peso, las cajas y el historial de paletizado para proponer cómo agrupar los SKU por pallet.</p>
                        </div>
                    </div>
                    <button type="button" id="btn-fano-analysis" class="btn" style="background:#7042b5;color:#fff">✦ Analizar y distribuir con Fano</button>
                </div>
                <div id="fano-analysis-error" class="alert alert-danger mt-3" style="display:none" role="alert"></div>
                <div id="fano-analysis-result" class="mt-3" aria-live="polite"></div>
                <div class="small sim-muted mt-2">La propuesta es referencial. No crea pallets reales, no reserva stock ni modifica inventario.</div>
            </section>
        @else
            <div class="alert alert-info no-print">Esta orden ya cuenta con una distribución histórica de pallets. Fano no la reemplazará automáticamente.</div>
        @endif

        <div class="d-flex flex-wrap justify-content-end gap-2 mb-4 no-print">
            <button type="button" id="btn-excel" class="btn btn-outline-secondary"><svg class="sim-ico me-1" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v12M7 10l5 5 5-5M4 20h16"/></svg> Exportar Excel</button>
            <a href="{{ route('pallets.simulador.pdf', $ordenSeleccionada->id) }}" class="btn btn-outline-secondary"><svg class="sim-ico me-1" viewBox="0 0 24 24" aria-hidden="true"><path d="M7 8V3h10v5M7 17H4V8h16v9h-3M7 14h10v7H7z"/></svg> Imprimir PDF</a>
            <a href="{{ route('pallets.simulador') }}" class="btn sim-btn-new"><svg class="sim-ico me-1" viewBox="0 0 24 24" aria-hidden="true"><path d="M20 11a8 8 0 0 0-14-4L4 9M4 4v5h5M4 13a8 8 0 0 0 14 4l2-2M20 20v-5h-5"/></svg> Nueva Simulación</a>
        </div>

        @if($sinAsignar)
            <div class="sim-box mb-3">
                <div class="p-3 fw-semibold">Productos disponibles sin pallet histórico asignado</div>
                <div class="table-responsive"><table class="table table-sm sim-table mb-0">
                    <thead class="table-light"><tr><th>Producto</th><th>SKU</th><th class="text-end">Unidades a preparar</th><th class="text-end">Cajas</th></tr></thead>
                    <tbody>
                        @foreach($resultado['sin_asignacion'] as $producto)
                            <tr><td>{{ $producto['nombre'] }}</td><td>{{ $producto['sku'] ?? '—' }}</td><td class="text-end">{{ number_format($producto['preparables'], 0) }}</td><td class="text-end">{{ number_format($producto['cajas'], 2) }}</td></tr>
                        @endforeach
                    </tbody>
                </table></div>
            </div>
        @endif

        <div class="sim-box mb-3">
            <div class="p-3 fw-semibold">Detalle de stock por producto</div>
            <div class="table-responsive"><table class="table table-hover sim-table mb-0">
                <thead class="table-light"><tr><th>Producto / SKU</th><th class="text-end">Solicitado (unid.)</th><th class="text-end">Stock inicial (unid.)</th><th class="text-end">A preparar (unid.)</th><th class="text-end">Pendiente (unid.)</th><th class="text-end">Cajas</th><th>Pallet histórico</th></tr></thead>
                <tbody>
                    @forelse($resultado['productos'] as $producto)
                        <tr><td><strong>{{ $producto['nombre'] }}</strong><br><small class="sim-muted">{{ $producto['sku'] ?? 'Sin SKU' }}</small></td><td class="text-end">{{ number_format($producto['solicitadas'], 0) }}</td><td class="text-end">{{ number_format($producto['stock_inicial'], 0) }}</td><td class="text-end fw-semibold">{{ number_format($producto['preparables'], 0) }}</td><td class="text-end">{{ number_format($producto['pendientes'], 0) }}</td><td class="text-end">{{ number_format($producto['cajas'], 2) }}</td><td>{{ $producto['pallet_historico'] ?: 'Sin asignación' }}</td></tr>
                    @empty
                        <tr><td colspan="7" class="text-center py-4">La orden no tiene productos.</td></tr>
                    @endforelse
                </tbody>
                <tfoot class="table-light fw-semibold"><tr><td>TOTALES</td><td></td><td></td><td class="text-end">{{ number_format($resultado['total_unidades_preparables'], 0) }}</td><td class="text-end">{{ number_format($resultado['total_unidades_pendientes'], 0) }}</td><td class="text-end">{{ number_format($resultado['total_cajas'], 2) }}</td><td></td></tr></tfoot>
            </table></div>
        </div>

        @if(count($resultado['advertencias']))
            <div class="sim-box p-3 mb-3"><div class="fw-semibold mb-2">Observaciones</div><ul class="mb-0">@foreach($resultado['advertencias'] as $advertencia)<li>{{ $advertencia }}</li>@endforeach</ul></div>
        @endif

        <p class="small sim-muted">Documento referencial. Si la orden ya tiene pallets asignados, se conserva la agrupación histórica de order_details.paleta y se recalculan cantidades con el stock actual; si no, solo se estima el total. No reserva stock, no descuenta inventario ni crea pallets reales.</p>
    </div>

    <script>
        const fanoAnalysisButton = document.getElementById('btn-fano-analysis');
        if (fanoAnalysisButton) {
            fanoAnalysisButton.addEventListener('click', async function () {
                const button = this;
                const errorBox = document.getElementById('fano-analysis-error');
                const resultBox = document.getElementById('fano-analysis-result');
                if (!errorBox || !resultBox) {
                    window.alert('No se encontró el panel de resultados de Fano. Actualiza la vista del simulador.');
                    return;
                }
                const orderId = @json($ordenSeleccionada->id);
                const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || @json(csrf_token());
                const overlay = document.getElementById('fanoLoading');
                const status = document.getElementById('fanoLoadingStatus');
                errorBox.style.display = 'none';
                resultBox.innerHTML = '';
                button.disabled = true;
                button.textContent = 'Fano está analizando...';
                if (overlay) { overlay.classList.add('is-active'); overlay.setAttribute('aria-hidden', 'false'); }
                if (status) status.textContent = 'Comparando agrupaciones históricas y productos disponibles';

                try {
                    const response = await fetch(@json(route('pallets.simulador.ia')), {
                        method: 'POST',
                        headers: {'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':token},
                        body: JSON.stringify({order_id: orderId})
                    });
                    let data;
                    try { data = await response.json(); }
                    catch (_) { throw new Error('El servidor devolvió una respuesta no válida. Revisa la ruta y los logs de Laravel.'); }
                    if (!response.ok) throw new Error(data.message || `Fano respondió con error HTTP ${response.status}.`);
                    const esc = value => String(value ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
                    const pallets = (data.pallets || []).map(p => `
                        <div class="sim-pallet mb-3">
                            <div class="sim-pallet-head"><h5>${esc(p.codigo)}</h5><span class="sim-pill">${p.productos.length} SKU · ${Number(p.total_cajas).toFixed(2)} cajas</span></div>
                            <div class="table-responsive"><table class="table table-sm"><thead><tr><th>SKU</th><th>Producto</th><th class="text-end">Cajas</th></tr></thead><tbody>
                            ${p.productos.map(x => `<tr><td><strong>${esc(x.sku)}</strong></td><td>${esc(x.nombre)}</td><td class="text-end">${Number(x.cajas).toFixed(2)}</td></tr>`).join('')}
                            </tbody></table></div>
                            <div class="sim-pallet-foot"><span>${Number(p.peso_kg).toFixed(2)} kg estimados</span><span>${esc(p.justificacion)}</span></div>
                            ${(p.advertencias || []).map(a => `<div class="alert alert-warning m-2">${esc(a)}</div>`).join('')}
                        </div>`).join('');
                    const general = (data.advertencias_generales || []).map(a => `<li>${esc(a)}</li>`).join('');
                    const missing = (data.skus_sin_asignar || []).length ? `<div class="alert alert-warning mt-2">SKU sin asignación en la propuesta: ${data.skus_sin_asignar.map(esc).join(', ')}</div>` : '';
                    resultBox.innerHTML = `
                        <div class="sim-box p-3">
                            <div class="d-flex align-items-center gap-3 mb-3"><img src="${@json(asset('images/fano-avatar.png'))}" alt="Fano" style="width:54px;height:54px;object-fit:contain"><div><strong style="color:#6337a4">Propuesta de Fano</strong><div class="small sim-muted">Confianza declarada: ${esc(data.nivel_confianza)}</div></div></div>
                            <p class="mb-3">${esc(data.resumen)}</p>
                            <div class="sim-grid">${pallets || '<p>No se generaron grupos válidos.</p>'}</div>
                            ${general ? `<div class="alert alert-warning mt-2"><strong>Observaciones de Fano</strong><ul class="mb-0">${general}</ul></div>` : ''}
                            ${missing}
                            <div class="small sim-muted mt-2">${esc(data.nota_validacion)}</div>
                        </div>`;
                } catch (error) {
                    errorBox.textContent = error.message;
                    errorBox.style.display = 'block';
                } finally {
                    if (overlay) { overlay.classList.remove('is-active'); overlay.setAttribute('aria-hidden', 'true'); }
                    button.disabled = false;
                    button.textContent = '✦ Analizar y distribuir con Fano';
                }
            });
        }

        const fanoForm = document.querySelector('form[action="{{ route('pallets.simulador.calcular') }}"]');
        if (fanoForm) {
            fanoForm.addEventListener('submit', function () {
                const overlay = document.getElementById('fanoLoading');
                const status = document.getElementById('fanoLoadingStatus');
                const submit = fanoForm.querySelector('button[type="submit"]');
                if (overlay) {
                    overlay.classList.add('is-active');
                    overlay.setAttribute('aria-hidden', 'false');
                }
                if (submit) {
                    submit.disabled = true;
                    submit.innerHTML = 'Fano está analizando...';
                }
                if (status) {
                    const messages = [
                        'Consultando productos y stock disponible',
                        'Revisando la información de la orden',
                        'Preparando el resultado de la simulación'
                    ];
                    let index = 0;
                    window.setInterval(() => {
                        index = (index + 1) % messages.length;
                        status.textContent = messages[index];
                    }, 1800);
                }
            });
        }

        document.getElementById('btn-excel').addEventListener('click', function () {
            const cabecera = ['SKU', 'Producto', 'Solicitado', 'Stock inicial', 'A preparar', 'Pendiente', 'Cajas', 'Pallet histórico'];
            const filas = @json($filasExcel);
            const csv = [cabecera, ...filas]
                .map(f => f.map(v => '"' + String(v ?? '').replace(/"/g, '""') + '"').join(','))
                .join('\r\n');
            const url = URL.createObjectURL(new Blob(['\ufeff' + csv], { type: 'text/csv;charset=utf-8' }));
            const a = document.createElement('a');
            a.href = url;
            a.download = 'simulacion-' + @json($numeroOrden) + '.csv';
            a.click();
            URL.revokeObjectURL(url);
        });
    </script>
    @endif
</div>
@endsection
