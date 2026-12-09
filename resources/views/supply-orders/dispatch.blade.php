@extends('layouts.app')

@section('content')




        <div class="vf-brand"><div class="vf-brand-left"><img class="vf-logo" src="{{ asset('icons/valle-fertil-logo-transparente.png') }}" alt="Valle Fértil"><span class="vf-brand-sep"></span><span class="vf-brand-name">Operaciones · Registrar salida</span></div><span class="vf-brand-crumb">Operaciones / Abastecimiento / Salidas</span></div>
<div class="dispatch-top-actions"><a href="{{ route('supply-orders.show', $supplyOrder) }}"
               class="btn-back-detail">
                <span aria-hidden="true">←</span> Volver al detalle
            </a></div>



    {{-- CONTENIDO --}}
    <div style="
        width:100%;
        max-width:1400px;
        margin:0 auto;
        padding:24px;
        box-sizing:border-box;
    ">

        {{-- ERRORES --}}
        @if($errors->any())
            <div style="
                background:#fff1f2;
                border:1px solid #fecdd3;
                color:#9f1239;
                padding:15px 18px;
                border-radius:4px;
                margin-bottom:20px;
            ">
                <strong>⚠ No se pudo registrar la salida</strong>

                <ul style="margin:8px 0 0 18px;">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif


        {{-- INFORMACIÓN DE LA ORDEN --}}
        <div style="
            display:grid;
            grid-template-columns:repeat(4, minmax(0,1fr));
            gap:14px;
            margin-bottom:22px;
        ">

            <div class="supply-info-card">
                <span>ORDEN DE ABASTECIMIENTO</span>
                <strong>
                    {{ $supplyOrder->numero_orden }}
                </strong>
            </div>

            <div class="supply-info-card">
                <span>PLANTA</span>
                <strong>
                    {{ $supplyOrder->planta }}
                </strong>
            </div>

            <div class="supply-info-card">
                <span>FECHA REQUERIDA</span>
                <strong>
                    {{ $supplyOrder->fecha_requerida
                        ? $supplyOrder->fecha_requerida->format('d/m/Y')
                        : '—'
                    }}
                </strong>
            </div>

            <div class="supply-info-card">
                <span>ESTADO</span>
                <strong class="estado-text">
                    {{ $supplyOrder->estado }}
                </strong>
            </div>

        </div>


        {{-- CALCULAR TOTALES --}}
        @php
            $totalSolicitado = 0;
            $totalEntregado = 0;
            $totalPendiente = 0;

            foreach ($supplyOrder->items as $item) {
                $totalSolicitado += (float) $item->cantidad_solicitada;
                $totalEntregado += (float) $item->cantidad_entregada;
                $totalPendiente += (float) $item->cantidad_pendiente;
            }

            $porcentaje = $totalSolicitado > 0
                ? round(($totalEntregado / $totalSolicitado) * 100, 1)
                : 0;
        @endphp


        {{-- RESUMEN --}}
        <div style="
            background:#ffffff;
            border:1px solid #c9d4e0;
            border-radius:16px;
            padding:20px;
            margin-bottom:22px;
        ">

            <div style="
                display:flex;
                justify-content:space-between;
                align-items:center;
                margin-bottom:12px;
            ">
                <div>
                    <div style="
                        color:#64748b;
                        font-size:0.75rem;
                        font-weight:700;
                        text-transform:uppercase;
                    ">
                        Progreso de entrega
                    </div>

                    <div style="
                        color:#e8f5fb;
                        font-size:1.6rem;
                        font-weight:800;
                        margin-top:4px;
                    ">
                        {{ $porcentaje }}%
                    </div>
                </div>

                <div style="text-align:right;">
                    <div style="color:#64748b; font-size:0.8rem;">
                        Entregado
                    </div>

                    <strong style="color:#2563eb;">
                        {{ number_format($totalEntregado, 2) }}
                    </strong>

                    <span style="color:#64748b;">
                        /
                    </span>

                    <strong style="color:#334155;">
                        {{ number_format($totalSolicitado, 2) }}
                    </strong>
                </div>
            </div>


            <div style="
                height:9px;
                background:#f8fafc;
                border-radius:20px;
                overflow:hidden;
            ">
                <div style="
                    width:{{ min(100, $porcentaje) }}%;
                    height:100%;
                    background:linear-gradient(90deg,#1e3a5f,#2563eb);
                    border-radius:20px;
                "></div>
            </div>

            <div style="
                margin-top:9px;
                color:#64748b;
                font-size:0.8rem;
            ">
                Pendiente:
                <strong class="pending-number">
                    {{ number_format($totalPendiente, 2) }}
                </strong>
            </div>

        </div>


        {{-- FORMULARIO --}}
        <form method="POST"
              action="{{ route('supply-orders.dispatch.store', $supplyOrder) }}">

            @csrf

            <div style="
                background:#ffffff;
                border:1px solid #c9d4e0;
                border-radius:16px;
                overflow:hidden;
            ">

                {{-- CABECERA --}}
                <div style="
                    padding:20px 22px;
                    border-bottom:1px solid #c9d4e0;
                ">

                    <h3 style="
                        margin:0;
                        color:#1e3a5f;
                        font-size:1.05rem;
                        font-weight:800;
                    ">
                        📦 Suministros a enviar
                    </h3>

                    <p style="
                        margin:5px 0 0;
                        color:#64748b;
                        font-size:0.8rem;
                    ">
                        Ingresa solamente las cantidades que saldrán en esta entrega.
                        Puedes realizar entregas parciales.
                    </p>

                </div>


                {{-- TABLA --}}
                <div style="overflow-x:auto;">

                    <table style="
                        width:100%;
                        border-collapse:collapse;
                        min-width:900px;
                    ">

                        <thead>
                            <tr style="background:#f8fafc;">

                                <th class="supply-th">
                                    SUMINISTRO
                                </th>

                                <th class="supply-th">
                                    SOLICITADO
                                </th>

                                <th class="supply-th">
                                    ENTREGADO
                                </th>

                                <th class="supply-th">
                                    PENDIENTE
                                </th>

                                <th class="supply-th">
                                    STOCK ACTUAL
                                </th>

                                <th class="supply-th">
                                    CANTIDAD A ENVIAR
                                </th>

                            </tr>
                        </thead>


                        <tbody>

                            @forelse($supplyOrder->items as $item)

                                @php
                                    $materialService = app(\App\Services\SupplyMaterialService::class);

                                    $material = $materialService->find(
                                        $item->tipo_material,
                                        $item->material_id
                                    );

                                    $solicitado = (float) $item->cantidad_solicitada;
                                    $entregado = (float) $item->cantidad_entregada;
                                    $pendiente = (float) $item->cantidad_pendiente;

                                    $stock = $material
                                        ? (float) ($material['stock'] ?? 0)
                                        : 0;

                                    $stockMinimo = $material
                                        ? (float) ($material['stock_minimo'] ?? 0)
                                        : 0;

                                    $stockBajo = $stock <= $stockMinimo;
                                @endphp

                                <tr style="border-top:1px solid #c9d4e0;">

                                    {{-- MATERIAL --}}
                                    <td style="padding:17px 18px;">

                                        <div style="
                                            color:#334155;
                                            font-weight:800;
                                        ">
                                            {{ $material['nombre'] ?? 'Material no encontrado' }}
                                        </div>

                                        <div style="
                                            margin-top:4px;
                                            color:#64748b;
                                            font-size:0.75rem;
                                        ">
                                            {{ $item->tipo_material }}
                                            · ID {{ $item->material_id }}
                                        </div>

                                    </td>


                                    {{-- SOLICITADO --}}
                                    <td class="supply-number">
                                        {{ number_format($solicitado, 2) }}
                                    </td>


                                    {{-- ENTREGADO --}}
                                    <td class="supply-number">
                                        {{ number_format($entregado, 2) }}
                                    </td>


                                    {{-- PENDIENTE --}}
                                    <td>
                                        <span style="
                                            display:inline-block;
                                            padding:5px 9px;
                                            border-radius:0;
                                            background:transparent;
                                            color:#c58a13;
                                            font-weight:800;
                                            font-size:0.8rem;
                                            padding:0;
                                            box-shadow:none;
                                        ">
                                            {{ number_format($pendiente, 2) }}
                                        </span>
                                    </td>


                                    {{-- STOCK --}}
                                    <td>

                                        <span style="
                                            color:{{ $stockBajo ? '#fb7185' : '#2563eb' }};
                                            font-weight:800;
                                        ">
                                            {{ number_format($stock, 2) }}
                                        </span>

                                        @if($stockBajo)
                                            <div style="
                                                color:#fb7185;
                                                font-size:0.7rem;
                                                margin-top:3px;
                                            ">
                                                ⚠ Stock bajo
                                            </div>
                                        @endif

                                    </td>


                                    {{-- CANTIDAD --}}
                                    <td style="padding:14px 18px;">

                                        @if($pendiente > 0)

                                            <input
                                                type="number"
                                                name="cantidades[{{ $item->id }}]"
                                                min="0"
                                                max="{{ $pendiente }}"
                                                step="0.01"
                                                value="0"
                                                class="cantidad-salida"
                                                data-pendiente="{{ $pendiente }}"
                                                style="
                                                    width:150px;
                                                    background:#0d2233;
                                                    color:#e8f7fc;
                                                    border:1px solid #24445a;
                                                    border-radius:3px;
                                                    padding:10px 12px;
                                                    font-size:0.95rem;
                                                    font-weight:700;
                                                    outline:none;
                                                "
                                            >

                                            <div style="
                                                margin-top:5px;
                                                color:#627c90;
                                                font-size:0.7rem;
                                            ">
                                                Máximo:
                                                {{ number_format($pendiente, 2) }}
                                            </div>

                                        @else

                                            <span style="
                                                color:#4ade80;
                                                font-weight:800;
                                                font-size:0.8rem;
                                            ">
                                                ✓ Completo
                                            </span>

                                            <input
                                                type="hidden"
                                                name="cantidades[{{ $item->id }}]"
                                                value="0"
                                            >

                                        @endif

                                    </td>

                                </tr>

                            @empty

                                <tr>
                                    <td colspan="6"
                                        style="
                                            padding:50px;
                                            text-align:center;
                                            color:#64748b;
                                        ">
                                        No hay suministros registrados en esta orden.
                                    </td>
                                </tr>

                            @endforelse

                        </tbody>

                    </table>

                </div>


                {{-- OBSERVACIONES --}}
                <div style="
                    padding:20px 22px;
                    border-top:1px solid #c9d4e0;
                ">

                    <label style="
                        display:block;
                        color:#b8ceda;
                        font-weight:700;
                        font-size:0.8rem;
                        margin-bottom:8px;
                    ">
                        Observaciones de la salida
                    </label>

                    <textarea
                        name="observaciones"
                        rows="3"
                        placeholder="Ej: Entrega parcial para producción..."
                        style="
                            width:100%;
                            box-sizing:border-box;
                            resize:vertical;
                            background:#0a1d2c;
                            color:#1e3a5f;
                            border:1px solid #203b4f;
                            border-radius:3px;
                            padding:12px;
                            outline:none;
                        "
                    >{{ old('observaciones') }}</textarea>

                </div>


                {{-- FOOTER --}}
                <div style="
                    display:flex;
                    justify-content:space-between;
                    align-items:center;
                    gap:15px;
                    padding:18px 22px;
                    background:#f1f5f9;
                    border-top:1px solid #dbe3ec;
                ">

                    <div style="
                        color:#334155;
                        font-size:0.8rem;
                    ">
                        Los stocks se descontarán solamente al confirmar la salida.
                    </div>

                    <div style="display:flex; gap:10px;">

                        <a href="{{ route('supply-orders.show', $supplyOrder) }}"
                           style="
                                text-decoration:none;
                                padding:11px 18px;
                                border-radius:999px;
                                background:#dc4545;
                                color:#ffffff;
                                border:1px solid #dc4545;
                                font-weight:700;
                                font-size:0.85rem;
                           ">
                            Cancelar
                        </a>

                        <button type="submit"
                                style="
                                    border:none;
                                    cursor:pointer;
                                    padding:11px 20px;
                                    border-radius:999px;
                                    background:#168653;
                                    color:white;
                                    font-weight:800;
                                    font-size:0.85rem;
                                ">
                            ✓ Confirmar salida
                        </button>

                    </div>

                </div>

            </div>

        </form>

    </div>


    <style>

        .supply-info-card {
            background:#ffffff;
            border:1px solid #c9d4e0;
            border-radius:4px;
            padding:17px 18px;
            min-width:0;
        }

        .supply-info-card span {
            display:block;
            color:#64748b;
            font-size:0.68rem;
            font-weight:800;
            letter-spacing:.04em;
            margin-bottom:7px;
        }

        .supply-info-card strong {
            color:#dcecf4;
            font-size:0.95rem;
        }

        .supply-info-card .estado-text {
            color:#2563eb;
        }

        .supply-th {
            padding:13px 18px;
            text-align:left;
            color:#64748b;
            font-size:0.68rem;
            font-weight:800;
            letter-spacing:.04em;
        }

        .supply-number {
            padding:14px 18px;
            color:#334155;
            font-weight:700;
        }

        @media (max-width:900px) {

            .supply-info-card {
                grid-column:span 2;
            }

        }

        @media (max-width:600px) {

            .supply-info-card {
                grid-column:span 4;
            }

        }

    
/* DISTAN · Identidad visual Valle Fértil */
:root{--vf-bg:#f3f6fa;--vf-card:#fff;--vf-border:#e3e9f1;--vf-ink:#1e293b;--vf-muted:#64748b;--vf-blue:#2563eb;--vf-navy:#203b5b;--vf-green:#168653;--vf-red:#dc4545;--vf-amber:#b9690e;}
.pg,.supply-page,.dispatch-page{background:var(--vf-bg)!important;color:var(--vf-ink)!important;min-height:100vh;padding:18px!important;}
.erp-bar{display:none!important;}
.vf-brand{max-width:1600px;margin:0 auto 16px;background:#fff;border:1px solid var(--vf-border);border-radius:15px;padding:11px 17px;display:flex;align-items:center;justify-content:space-between;gap:14px;box-shadow:0 2px 9px rgba(15,23,42,.035)}
.vf-brand-left{display:flex;align-items:center;gap:14px;min-width:0}
.vf-logo{width:auto;height:42px;max-width:158px;object-fit:contain;display:block}
.vf-brand-sep{height:30px;width:1px;background:#e2e8f0}
.vf-brand-name{font-size:11px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:#64748b}
.vf-brand-crumb{font-size:11px;color:#94a3b8}
.page-header,.order-header{border:1px solid var(--vf-border)!important;border-top:0!important;border-radius:14px!important;box-shadow:0 2px 9px rgba(15,23,42,.035);padding:16px 19px!important;background:#fff!important}
.page-title,.order-id{color:var(--vf-ink)!important;font-size:19px!important;font-weight:800!important}
.page-subtitle,.order-sub{color:var(--vf-muted)!important;font-size:12px!important}
.panel,.kpi,.supply-info-card,.sec-card,.table-wrap{border:1px solid var(--vf-border)!important;border-radius:14px!important;box-shadow:0 2px 9px rgba(15,23,42,.025);background:#fff!important;overflow:hidden}
.panel-header{background:#f8fafc!important;border-bottom:1px solid var(--vf-border)!important}
.panel-title{color:#334155!important}
.filter-input,.finput,.fselect,input[type=text],input[type=number],input[type=date],select,textarea{border:1px solid #dbe3ed!important;border-radius:9px!important;background:#fff!important;color:#334155!important}
.filter-input:focus,.finput:focus,.fselect:focus,input:focus,select:focus,textarea:focus{outline:0;border-color:#93b4f5!important;box-shadow:0 0 0 3px rgba(37,99,235,.10)!important}
.btn-primary,.btn-filter,.btn-view,.btn-save,.btn-green,.btn-submit,.btn-back,.btn-cancel,.btn-search,.btn-new,.btn-ok,.btn-accent,.btn-ghost{border-radius:999px!important;display:inline-flex;align-items:center;justify-content:center;gap:8px;font-weight:700!important;transition:all .16s ease;text-decoration:none}
.btn-primary,.btn-filter,.btn-accent{background:var(--vf-blue)!important;color:#fff!important;border:1px solid var(--vf-blue)!important;padding:9px 16px!important}
.btn-green,.btn-ok,.btn-save,.btn-submit.entrada{background:var(--vf-green)!important;color:#fff!important;border:1px solid var(--vf-green)!important;padding:9px 16px!important}
.btn-submit.salida{background:var(--vf-red)!important;color:#fff!important;border:1px solid var(--vf-red)!important}
.btn-cancel,.btn-back,.btn-ghost{background:#fff!important;color:#475569!important;border:1px solid #dbe3ed!important;padding:8px 15px!important}
.btn-view{background:#eff6ff!important;color:#1d4ed8!important;border:1px solid #bfdbfe!important;padding:7px 13px!important}
.btn-remove{border-radius:999px!important}
button:hover,a.btn-primary:hover,a.btn-filter:hover,a.btn-view:hover{filter:brightness(.96);transform:translateY(-1px)}
.kpi-value,.order-number{color:#203b5b!important}
.supply-info-card strong{color:#203b5b!important}
.supply-info-card .estado-text{color:#2563eb!important}
.erp-table th{background:#f8fafc!important;color:#64748b!important;border-bottom:1px solid var(--vf-border)!important}
.erp-table td{border-bottom:1px solid #edf1f6!important}
.status{border-radius:999px!important;padding:4px 10px!important}
.pagination a,.pagination span{border-radius:999px!important}
@media(max-width:700px){.pg,.supply-page,.dispatch-page{padding:10px!important}.vf-brand{padding:10px 12px}.vf-logo{height:35px;max-width:125px}.vf-brand-crumb{display:none}}

        .dispatch-top-actions{
            display:flex;
            justify-content:flex-end;
            align-items:center;
            margin:0 0 12px;
        }
        .btn-back-detail{
            display:inline-flex;
            align-items:center;
            justify-content:center;
            gap:8px;
            text-decoration:none;
            color:#fff!important;
            background:#2563eb;
            border:1px solid #2563eb;
            padding:10px 17px;
            border-radius:999px;
            font-size:.85rem;
            font-weight:700;
            box-shadow:0 3px 8px rgba(37,99,235,.16);
            transition:background .16s ease,transform .16s ease;
        }
        .btn-back-detail:hover{background:#1d4ed8;transform:translateY(-1px);}
        .pending-number{
            display:inline;
            padding:0;
            margin:0;
            color:#c58a13!important;
            background:transparent!important;
            border:0!important;
            border-radius:0!important;
            box-shadow:none!important;
            font-weight:800;
        }
        @media(max-width:640px){.dispatch-top-actions{justify-content:stretch}.btn-back-detail{width:100%;}}
</style>


    <script>

        document.querySelectorAll('.cantidad-salida').forEach(function(input) {

            input.addEventListener('input', function() {

                let max = parseFloat(this.dataset.pendiente || 0);
                let value = parseFloat(this.value || 0);

                if (value < 0) {
                    this.value = 0;
                }

                if (value > max) {
                    this.value = max;
                }

            });

        });

    </script>



@endsection