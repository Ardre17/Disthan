
@extends('layouts.app')

@section('content')
@php
    $role = auth()->user()->role;

    $niveles  = [1, 2];
    $filas    = ['A', 'B'];
    $espacios = [1, 2, 3, 4];
    $slots    = [1, 2, 3, 4];

    $rotacionPorNivel = [1 => 10, 2 => 5];

    $dotColor = [
        'ok'    => '#52c41a',
        'warn'  => '#faad14',
        'crit'  => '#ff4d4f',
        'empty' => '#d0d0d0',
    ];
@endphp

<style>
    .wh-page {
        background:#f4f6f9;
        min-height:100vh;
        padding:16px;
        width:100%;
        box-sizing:border-box;
    }

    .wh-card {
        background:white;
        border-radius:10px;
        box-shadow:0 1px 4px rgba(0,0,0,.07);
        width:100%;
        box-sizing:border-box;
    }

    .wh-kpi-grid {
        display:grid;
        grid-template-columns:repeat(4,1fr);
        gap:14px;
        margin-bottom:18px;
    }

    .wh-kpi {
        padding:14px 18px;
        border-radius:10px;
        background:white;
        box-shadow:0 1px 4px rgba(0,0,0,.07);
        border-top:3px solid transparent;
        transition:transform .15s;
    }

    .wh-kpi:hover {
        transform:translateY(-2px);
    }

    .wh-kpi-label {
        font-size:11px;
        text-transform:uppercase;
        letter-spacing:.06em;
        color:#8c8c8c;
        margin:0;
    }

    .wh-kpi-value {
        font-size:22px;
        font-weight:700;
        margin:4px 0 0;
    }

    .wh-tab-bar {
        display:flex;
        gap:2px;
        border-bottom:2px solid #f0f0f0;
        margin-bottom:20px;
    }

    .wh-tab {
        padding:8px 20px;
        font-size:13px;
        font-weight:500;
        color:#8c8c8c;
        cursor:pointer;
        border-bottom:2px solid transparent;
        margin-bottom:-2px;
        transition:color .15s;
    }

    .wh-tab.active {
        color:#1890ff;
        border-bottom-color:#1890ff;
    }

    .wh-nivel {
        display:none;
    }

    .wh-nivel.active {
        display:block;
    }

    .wh-fila-label {
        font-size:11px;
        font-weight:700;
        color:#8c8c8c;
        text-transform:uppercase;
        letter-spacing:.06em;
        margin-bottom:6px;
    }

    .wh-fila-scroll {
        overflow-x:auto;
        padding-bottom:4px;
        margin-bottom:10px;
        width:100%;
    }

    .wh-fila-row {
        display:flex;
        gap:12px;
        align-items:flex-start;
        flex-wrap:nowrap;
        min-width:max-content;
        width:100%;
    }

    .rack-block {
        border:1px solid #d7e0ec;
        border-radius:9px;
        background:#f8fafd;
        overflow:hidden;
        flex-shrink:0;
        min-width:130px;
        flex:1;
    }

    .rack-header {
        background:#263f60;
        color:white;
        font-size:10px;
        font-weight:700;
        text-align:center;
        padding:4px 0;
        letter-spacing:.04em;
    }

    .rack-slots {
        display:flex;
        flex-direction:column;
        gap:3px;
        padding:5px;
    }

    .wh-slot {
        border-radius:5px;
        border:1.5px solid transparent;
        padding:5px 7px;
        font-size:10px;
        font-weight:500;
        cursor:pointer;
        transition:transform .1s, box-shadow .1s;
        display:flex;
        align-items:center;
        gap:5px;
        min-height:28px;
    }

    .wh-slot:hover {
        transform:scale(1.04);
        box-shadow:0 2px 8px rgba(0,0,0,.15);
        z-index:2;
        position:relative;
    }

    .wh-slot.empty {
        background:#f5f5f5;
        border-color:#d0d0d0;
        color:#bbb;
        font-style:italic;
    }

    .wh-slot.ok {
        background:#edf8f1;
        border-color:#8ac9a0;
        color:#246b43;
    }

    .wh-slot.warn {
        background:#FFFBE6;
        border-color:#faad14;
        color:#ad6800;
    }

    .wh-slot.crit {
        background:#FFF1F0;
        border-color:#ff4d4f;
        color:#a8071a;
    }

    .slot-dot {
        width:7px;
        height:7px;
        border-radius:50%;
        flex-shrink:0;
    }

    .wh-pasillo {
        display:flex;
        align-items:center;
        justify-content:center;
        height:26px;
        margin:4px 0 10px;
        background:repeating-linear-gradient(
            90deg,
            #e8e8e8 0,
            #e8e8e8 8px,
            #f5f5f5 8px,
            #f5f5f5 16px
        );
        border-radius:3px;
        font-size:10px;
        color:#8c8c8c;
        font-weight:600;
        letter-spacing:.08em;
        width:100%;
    }

    .zona-rot {
        border:1px dashed #d9a44b;
        border-radius:9px;
        background:#fffaf1;
        padding:8px 10px;
        flex-shrink:0;
        width:220px;
        min-width:220px;
    }

    .zona-rot-title {
        font-size:10px;
        color:#E65100;
        font-weight:700;
        text-align:center;
        margin-bottom:6px;
        white-space:nowrap;
    }

    .zona-rot-grid {
        display:flex;
        flex-wrap:wrap;
        gap:4px;
        width:204px;
    }

    .zona-slot {
        border-radius:5px;
        border:1.5px solid #FF9800;
        background:#FFF3E0;
        color:#E65100;
        font-size:10px;
        font-weight:500;
        cursor:pointer;
        display:flex;
        align-items:center;
        justify-content:center;
        padding:4px 6px;
        min-height:28px;
        width:96px;
        flex-shrink:0;
        transition:transform .1s;
        white-space:nowrap;
        overflow:hidden;
    }

    .zona-slot:hover {
        transform:scale(1.05);
    }

    .zona-slot.empty {
        background:#f5f5f5;
        border-color:#d0d0d0;
        color:#bbb;
        font-style:italic;
    }

    .wh-legend {
        display:flex;
        gap:14px;
        flex-wrap:wrap;
        margin-top:16px;
        padding:10px 14px;
        background:#fafafa;
        border-radius:8px;
        border:0.5px solid #f0f0f0;
    }

    .leg-item {
        display:flex;
        align-items:center;
        gap:5px;
        font-size:11px;
        color:#595959;
    }

    .leg-dot {
        width:12px;
        height:12px;
        border-radius:3px;
        flex-shrink:0;
    }

    /* Modal */

    .wh-overlay {
        display:none;
        position:fixed;
        inset:0;
        background:rgba(15,23,42,.48);
        backdrop-filter:blur(2px);
        -webkit-backdrop-filter:blur(2px);
        z-index:99999 !important;
        align-items:stretch;
        justify-content:flex-end;
        padding:0;
    }

    .wh-overlay.open {
        display:flex;
    }

    .wh-modal {
        background:#fff;
        border-radius:18px 0 0 18px;
        width:560px;
        max-width:min(94vw, 560px);
        height:100vh;
        max-height:100vh;
        overflow-y:auto;
        box-shadow:-18px 0 55px rgba(15,23,42,.20);
        border-left:1px solid rgba(255,255,255,.7);
        animation:whDrawerIn .22s cubic-bezier(.2,.75,.25,1);
        position:relative;
    }

    @keyframes whDrawerIn {
        from { transform:translateX(35px); opacity:.65; }
        to { transform:translateX(0); opacity:1; }
    }

    .wh-modal-hd {
        padding:20px 22px;
        border-bottom:1px solid #e8edf3;
        display:flex;
        align-items:center;
        justify-content:space-between;
        position:sticky;
        top:0;
        background:linear-gradient(135deg,#ffffff 0%,#f7f9fc 100%);
        z-index:5;
    }

    .wh-modal-bd {
        padding:20px 22px 26px;
    }

    .wh-modal-ft {
        padding:14px 22px;
        border-top:1px solid #e8edf3;
        display:flex;
        gap:8px;
        justify-content:flex-end;
        position:sticky;
        bottom:0;
        background:rgba(255,255,255,.97);
        z-index:5;
        box-shadow:0 -8px 24px rgba(15,23,42,.04);
    }

    .wh-info-panel {
        background:#f5f8fc;
        border:1px solid #e7edf5;
        border-radius:11px;
        padding:14px;
        margin-bottom:16px;
    }

    .wh-info-row {
        display:flex;
        justify-content:space-between;
        gap:10px;
        font-size:12px;
        padding:5px 0;
        border-bottom:1px solid #f0f0f0;
    }

    .wh-info-row:last-child {
        border:none;
    }

    .wh-info-label {
        color:#8c8c8c;
    }

    .wh-info-val {
        font-weight:600;
        color:#1a1a2e;
        text-align:right;
    }

    .m-label {
        font-size:11px;
        font-weight:600;
        color:#595959;
        display:block;
        margin:12px 0 4px;
    }

    .m-label:first-child {
        margin-top:0;
    }

    .m-select,
    .m-input {
        width:100%;
        padding:9px 11px;
        border:1px solid #e2e8f0;
        border-radius:7px;
        font-size:13px;
        outline:none;
        background:white;
        box-sizing:border-box;
    }

    .m-select:focus,
    .m-input:focus {
        border-color:#1890ff;
    }

    .m-textarea {
        width:100%;
        padding:9px 11px;
        border:1px solid #e2e8f0;
        border-radius:7px;
        font-size:13px;
        outline:none;
        resize:vertical;
        box-sizing:border-box;
    }

    .wh-btn {
        padding:9px 16px;
        border:none;
        border-radius:7px;
        font-size:13px;
        font-weight:600;
        cursor:pointer;
        transition:opacity .15s;
    }

    .wh-btn:hover {
        opacity:.85;
    }

    .wh-btn:disabled {
        opacity:.5;
        cursor:not-allowed;
    }

    .wh-btn-primary {
        background:#1890ff;
        color:white;
    }

    .wh-btn-danger {
        background:#ff4d4f;
        color:white;
    }

    .wh-btn-ghost {
        background:#f0f0f0;
        color:#595959;
    }

    .wh-btn-add {
        background:#f0f7ff;
        color:#1677ff;
        border:1px solid #91caff;
    }

    .wh-partida {
        border:1px solid #e5eaf1;
        border-radius:11px;
        padding:14px;
        margin-top:10px;
        background:#fff;
        box-shadow:0 2px 8px rgba(20,40,70,.035);
    }

    .wh-partida-header {
        display:flex;
        justify-content:space-between;
        align-items:center;
        margin-bottom:8px;
    }

    .wh-partida-title {
        font-size:12px;
        font-weight:700;
        color:#1a1a2e;
    }

    .wh-partida-remove {
        border:none;
        background:#fff1f0;
        color:#cf1322;
        border-radius:5px;
        padding:5px 9px;
        cursor:pointer;
        font-size:11px;
        font-weight:600;
    }

    .wh-partida-grid {
        display:grid;
        grid-template-columns:2fr 1fr;
        gap:10px;
    }

    .wh-partida-grid-3 {
        display:grid;
        grid-template-columns:1fr 1fr;
        gap:10px;
    }

    .wh-stock-note {
        font-size:10px;
        color:#8c8c8c;
        margin-top:4px;
    }

    .wh-empty-list {
        background:#fafafa;
        border:1px dashed #d9d9d9;
        border-radius:8px;
        padding:15px;
        text-align:center;
        color:#8c8c8c;
        font-size:12px;
    }

    .wh-total-box {
        display:flex;
        justify-content:space-between;
        align-items:center;
        background:#f0f8f2;
        border:1px solid #b8dcc3;
        padding:10px 13px;
        border-radius:8px;
        margin-top:12px;
        font-size:12px;
    }

    .wh-toast {
        position:fixed;
        bottom:24px;
        right:24px;
        background:#1a1a2e;
        color:white;
        padding:12px 20px;
        border-radius:8px;
        font-size:13px;
        z-index:100000 !important;
        opacity:0;
        transform:translateY(10px);
        transition:all .25s;
        pointer-events:none;
        max-width:90vw;
    }

    .wh-toast.show {
        opacity:1;
        transform:translateY(0);
    }

    @media (max-width:900px) {
        .wh-kpi-grid {
            grid-template-columns:repeat(2,1fr) !important;
        }
    }

    @media (max-width:550px) {
        .wh-partida-grid,
        .wh-partida-grid-3 {
            grid-template-columns:1fr;
        }

        .wh-modal {
            width:100%;
            max-width:100%;
            border-radius:0;
        }

        .wh-modal-bd {
            padding:16px;
        }

        .wh-modal-ft {
            flex-wrap:wrap;
            padding:12px 16px;
        }

        .wh-modal-ft .wh-btn {
            flex:1 1 auto;
        }
    }
</style>

<div class="wh-page">

    {{-- HEADER --}}

    <div class="wh-card" style="padding:16px 22px;margin-bottom:18px;display:flex;align-items:center;justify-content:space-between;border-left:5px solid #1890ff;flex-wrap:wrap;gap:10px;">
        <div style="display:flex;align-items:center;gap:14px;">
            <div style="width:48px;height:48px;border-radius:12px;background:#e6f0ff;display:flex;align-items:center;justify-content:center;font-size:24px;flex-shrink:0;">
                🏭
            </div>

            <div>
                <h1 style="font-size:20px;font-weight:700;margin:0;color:#1a1a2e;">
                    Plano del Almacén
                </h1>

                <p style="font-size:12px;color:#8c8c8c;margin:2px 0 0;">
                    Vista interactiva · Haz clic en cualquier ubicación para consultar o asignar partidas
                </p>
            </div>
        </div>

        <span style="font-size:12px;color:#8c8c8c;">
            🕒 {{ now()->format('d/m/Y H:i') }}
        </span>
    </div>

    {{-- MENSAJES --}}

    @if(session('success'))
        <div style="background:#f6ffed;border:1px solid #b7eb8f;border-radius:8px;padding:12px 18px;margin-bottom:16px;color:#237804;font-size:13px;font-weight:500;">
            ✅ {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div style="background:#fff2f0;border:1px solid #ffccc7;border-radius:8px;padding:12px 18px;margin-bottom:16px;color:#cf1322;font-size:13px;">
            ❌ {{ session('error') }}
        </div>
    @endif

    {{-- KPIs --}}

    <div class="wh-kpi-grid">
        <div class="wh-kpi" style="border-top-color:#1890ff;">
            <p class="wh-kpi-label">Total slots</p>
            <p class="wh-kpi-value" style="color:#1890ff;">{{ $totalSlots }}</p>
        </div>

        <div class="wh-kpi" style="border-top-color:#52c41a;">
            <p class="wh-kpi-label">Ocupados</p>
            <p class="wh-kpi-value" style="color:#52c41a;">{{ $ocupados }}</p>
        </div>

        <div class="wh-kpi" style="border-top-color:#bfbfbf;">
            <p class="wh-kpi-label">Libres</p>
            <p class="wh-kpi-value" style="color:#bfbfbf;">{{ $libres }}</p>
        </div>

        <div class="wh-kpi" style="border-top-color:#722ed1;">
            <p class="wh-kpi-label">Productos distintos</p>
            <p class="wh-kpi-value" style="color:#722ed1;">{{ $productosDistintos }}</p>
        </div>
    </div>

    {{-- PLANO --}}

    <div class="wh-card" style="padding:20px;">

        <div class="wh-tab-bar">
            @foreach($niveles as $n)
                <div
                    class="wh-tab {{ $n === 1 ? 'active' : '' }}"
                    onclick="showNivel({{ $n }}, this)"
                >
                    Nivel {{ $n }}
                </div>
            @endforeach
        </div>

        @foreach($niveles as $nivel)

            <div class="wh-nivel {{ $nivel === 1 ? 'active' : '' }}" id="nivel{{ $nivel }}">

                @foreach($filas as $fila)

                    <div class="wh-fila-label">
                        Fila {{ $fila }}
                    </div>

                    <div class="wh-fila-scroll">
                        <div class="wh-fila-row">

                            {{-- RACKS --}}

                            @foreach($espacios as $espacio)

                                @php
                                    $eLabel = $fila . $espacio;
                                @endphp

                                <div class="rack-block">

                                    <div class="rack-header">
                                        Espacio {{ $eLabel }}
                                    </div>

                                    <div class="rack-slots">

                                        @foreach($slots as $slot)

                                            @php
                                                $cell = $racks->get("{$nivel}-{$fila}-{$espacio}-{$slot}");

                                                $partidas = $cell
                                                    ? $cell->existencias
                                                    : collect();

                                                $ocupada = $partidas->isNotEmpty();

                                                $estado = $ocupada ? 'ok' : 'empty';

                                                $cantidadTotal = $partidas->sum('cantidad');

                                                $etiq = $ocupada
                                                    ? $partidas->count() . ' partidas · ' . number_format((float)$cantidadTotal, 2) . ' u.'
                                                    : '— libre';

                                                $cid = $cell ? $cell->id : '';

                                                $dot = $dotColor[$estado] ?? '#d0d0d0';
                                            @endphp

                                            <div
                                                class="wh-slot {{ $estado }}"
                                                id="slot-{{ $cid }}"
                                                data-id="{{ $cid }}"
                                                data-label="Nivel {{ $nivel }} · Esp. {{ $eLabel }} · Slot {{ $slot }}"
                                                data-partidas="{{ $partidas->map(function($item) {
                                                    return [
                                                        'product_id' => $item->product_id,
                                                        'product_nombre' => optional($item->product)->nombre,
                                                        'product_sku' => optional($item->product)->sku,
                                                        'product_stock' => optional($item->product)->stock,
                                                        'cantidad' => $item->cantidad,
                                                        'lote' => $item->lote,
                                                        'fecha_vencimiento' => $item->fecha_vencimiento
                                                            ? \Carbon\Carbon::parse($item->fecha_vencimiento)->format('Y-m-d')
                                                            : '',
                                                        'observaciones' => $item->observaciones,
                                                    ];
                                                })->toJson() }}"
                                                onclick="openModal(this)"
                                            >
                                                <div class="slot-dot" style="background:{{ $dot }};"></div>

                                                <span style="overflow:hidden;white-space:nowrap;text-overflow:ellipsis;max-width:115px;">
                                                    {{ $etiq }}
                                                </span>
                                            </div>

                                        @endforeach

                                    </div>
                                </div>

                            @endforeach

                            {{-- ZONA DE POCA ROTACIÓN --}}

                            @if($fila === 'A')

                                @php
                                    $totalRot = $rotacionPorNivel[$nivel];
                                @endphp

                                <div class="zona-rot">

                                    <div class="zona-rot-title">
                                        🟠 Poca rotación · N{{ $nivel }} ({{ $totalRot }})
                                    </div>

                                    <div class="zona-rot-grid">

                                        @for($rSlot = 1; $rSlot <= $totalRot; $rSlot++)

                                            @php
                                                $rCell = $rotacion->get("{$nivel}-{$rSlot}");

                                                $rPartidas = $rCell
                                                    ? $rCell->existencias
                                                    : collect();

                                                $rOcupada = $rPartidas->isNotEmpty();

                                                $rCantidad = $rPartidas->sum('cantidad');

                                                $rEtiqueta = $rOcupada
                                                    ? 'ZR' . $rSlot . ' · ' . number_format((float)$rCantidad, 0) . ' u.'
                                                    : 'ZR' . $rSlot . ' · libre';
                                            @endphp

                                            <div
                                                class="zona-slot {{ $rOcupada ? '' : 'empty' }}"
                                                data-id="{{ $rCell ? $rCell->id : '' }}"
                                                data-label="Rotación N{{ $nivel }} · Espacio {{ $rSlot }}"
                                                data-partidas="{{ $rPartidas->map(function($item) {
                                                    return [
                                                        'product_id' => $item->product_id,
                                                        'product_nombre' => optional($item->product)->nombre,
                                                        'product_sku' => optional($item->product)->sku,
                                                        'product_stock' => optional($item->product)->stock,
                                                        'cantidad' => $item->cantidad,
                                                        'lote' => $item->lote,
                                                        'fecha_vencimiento' => $item->fecha_vencimiento
                                                            ? \Carbon\Carbon::parse($item->fecha_vencimiento)->format('Y-m-d')
                                                            : '',
                                                        'observaciones' => $item->observaciones,
                                                    ];
                                                })->toJson() }}"
                                                onclick="openModal(this)"
                                            >
                                                {{ $rEtiqueta }}
                                            </div>

                                        @endfor

                                    </div>
                                </div>

                            @endif

                        </div>
                    </div>

                    @if(!$loop->last)
                        <div class="wh-pasillo">
                            ← &nbsp; PASILLO CENTRAL &nbsp; →
                        </div>
                    @endif

                @endforeach

            </div>

        @endforeach

        {{-- LEYENDA --}}

        <div class="wh-legend">

            <div class="leg-item">
                <div class="leg-dot" style="background:#EAFBEA;border:1.5px solid #52c41a;"></div>
                Ubicación ocupada
            </div>

            <div class="leg-item">
                <div class="leg-dot" style="background:#FFF3E0;border:1.5px solid #FF9800;"></div>
                Poca rotación
            </div>

            <div class="leg-item">
                <div class="leg-dot" style="background:#f5f5f5;border:1.5px solid #d0d0d0;"></div>
                Libre
            </div>

        </div>

    </div>
</div>

{{-- MODAL DE UBICACIÓN --}}

<div class="wh-overlay" id="whOverlay" onclick="closeOnOverlay(event)">

    <div class="wh-modal">

        <div class="wh-modal-hd">

            <div>
                <p
                    style="font-weight:700;font-size:15px;margin:0;color:#1a1a2e;"
                    id="mTitle"
                ></p>

                <p
                    style="font-size:12px;color:#8c8c8c;margin:2px 0 0;"
                    id="mSub"
                ></p>
            </div>

            <button
                onclick="closeModal()"
                style="background:none;border:none;font-size:20px;cursor:pointer;color:#8c8c8c;padding:2px 6px;"
            >
                ✕
            </button>

        </div>

        <div class="wh-modal-bd">

            {{-- RESUMEN DE UBICACIÓN --}}

            <div class="wh-info-panel">

                <div class="wh-info-row">
                    <span class="wh-info-label">📦 Partidas registradas</span>
                    <span class="wh-info-val" id="iPartidas">0</span>
                </div>

                <div class="wh-info-row">
                    <span class="wh-info-label">📍 Cantidad ubicada</span>
                    <span class="wh-info-val" id="iCantidad">0 u.</span>
                </div>

                <div class="wh-info-row">
                    <span class="wh-info-label">ℹ️ Stock global</span>
                    <span class="wh-info-val">No se modifica al asignar ubicaciones</span>
                </div>

            </div>

            {{-- LISTADO DE PARTIDAS EXISTENTES --}}

            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px;gap:10px;">

                <div style="font-size:13px;font-weight:700;color:#1a1a2e;">
                    Partidas en esta ubicación
                </div>

                <span style="font-size:10px;color:#8c8c8c;">
                    Producto · Lote · Vencimiento · Cantidad
                </span>

            </div>

            <div id="mPartidasContainer"></div>

            <div class="wh-total-box">
                <span>Total de unidades en la ubicación</span>
                <strong id="mTotalCantidad">0.00 u.</strong>
            </div>

            {{-- NUEVAS PARTIDAS --}}

            @if($role == 'admin')

                <div style="display:flex;align-items:center;justify-content:space-between;margin-top:22px;gap:10px;">

                    <div>
                        <div style="font-size:13px;font-weight:700;color:#1a1a2e;">
                            Administrar partidas
                        </div>

                        <div style="font-size:11px;color:#8c8c8c;margin-top:3px;">
                            Puedes agregar varios productos y lotes en una misma ubicación.
                        </div>
                    </div>

                    <button
                        type="button"
                        class="wh-btn wh-btn-add"
                        onclick="addPartida()"
                    >
                        ＋ Agregar partida
                    </button>

                </div>

                <div id="mFormPartidas"></div>

                <div class="wh-stock-note" style="margin-top:10px;">
                    La cantidad asignada no puede superar el stock global disponible del producto.
                    Asignar o trasladar partidas no incrementa ni descuenta el stock global.
                </div>

            @endif

        </div>

        <div class="wh-modal-ft">

            <button
                class="wh-btn wh-btn-ghost"
                onclick="closeModal()"
            >
                Cerrar
            </button>

            <button
                class="wh-btn wh-btn-danger"
                id="mBtnClear"
                onclick="clearSlot()"
                style="display:none;"
            >
                🗑 Vaciar ubicación
            </button>

            @if($role == 'admin')
                <button
                    class="wh-btn wh-btn-primary"
                    id="mBtnSave"
                    onclick="saveSlot()"
                >
                    💾 Guardar partidas
                </button>
            @endif

        </div>

    </div>
</div>

<div class="wh-toast" id="whToast"></div>

{{-- PLANTILLA DE OPCIONES DE PRODUCTOS --}}

<script type="text/template" id="productOptionsTemplate">
    <option value="">— Seleccionar producto —</option>
    @foreach($products as $p)
        <option
            value="{{ $p->id }}"
            data-stock="{{ $p->stock }}"
            data-sku="{{ $p->sku }}"
        >
            {{ $p->nombre }}@if($p->sku) ({{ $p->sku }})@endif · Stock: {{ $p->stock }}
        </option>
    @endforeach
</script>

<script>
// El modal se mueve directamente al body para evitar que los contenedores
// del layout creen un contexto de apilamiento por debajo del menú principal.
const whOverlayElement = document.getElementById('whOverlay');
if (whOverlayElement && whOverlayElement.parentElement !== document.body) {
    document.body.appendChild(whOverlayElement);
}

const CSRF = document.querySelector('meta[name="csrf-token"]')?.content ?? '';

let currentEl = null;
let partidaCounter = 0;

const IS_ADMIN = @json($role == 'admin');

function showNivel(n, el) {
    document.querySelectorAll('.wh-nivel').forEach(d => {
        d.classList.remove('active');
    });

    document.querySelectorAll('.wh-tab').forEach(t => {
        t.classList.remove('active');
    });

    document.getElementById('nivel' + n).classList.add('active');

    el.classList.add('active');
}

function getPartidasActuales() {
    if (!currentEl) return [];

    try {
        return JSON.parse(currentEl.dataset.partidas || '[]');
    } catch (e) {
        console.error('No se pudieron leer las partidas:', e);
        return [];
    }
}

function openModal(el) {
    currentEl = el;
    partidaCounter = 0;

    const partidas = getPartidasActuales();

    document.getElementById('mTitle').textContent =
        el.dataset.label || 'Ubicación';

    document.getElementById('mSub').textContent =
        partidas.length > 0
            ? '📦 ' + partidas.length + ' partida(s) registrada(s)'
            : 'Ubicación vacía';

    document.getElementById('iPartidas').textContent = partidas.length;

    const cantidadTotal = partidas.reduce((total, p) => {
        return total + Number(p.cantidad || 0);
    }, 0);

    document.getElementById('iCantidad').textContent =
        cantidadTotal.toFixed(2) + ' u.';

    document.getElementById('mTotalCantidad').textContent =
        cantidadTotal.toFixed(2) + ' u.';

    renderPartidasExistentes(partidas);

    if (IS_ADMIN) {
        document.getElementById('mFormPartidas').innerHTML = '';

        partidas.forEach(partida => {
            addPartida(partida);
        });

        document.getElementById('mBtnClear').style.display =
            partidas.length > 0 ? 'inline-block' : 'none';
    } else {
        document.getElementById('mBtnClear').style.display = 'none';
    }

    document.getElementById('whOverlay').classList.add('open');
}

function renderPartidasExistentes(partidas) {
    const container = document.getElementById('mPartidasContainer');

    if (!partidas.length) {
        container.innerHTML = `
            <div class="wh-empty-list">
                📭 Esta ubicación todavía no tiene partidas asignadas.
            </div>
        `;
        return;
    }

    container.innerHTML = partidas.map((p, index) => {
        const cantidad = Number(p.cantidad || 0).toFixed(2);

        return `
            <div class="wh-partida" style="background:#fafafa;">
                <div class="wh-partida-header">
                    <span class="wh-partida-title">
                        Partida ${index + 1}
                    </span>
                    <span style="font-size:11px;font-weight:700;color:#237804;">
                        ${cantidad} u.
                    </span>
                </div>

                <div style="font-size:12px;font-weight:600;color:#1a1a2e;">
                    ${escapeHtml(p.product_nombre || 'Producto no disponible')}
                </div>

                <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin-top:8px;">

                    <div>
                        <div style="font-size:10px;color:#8c8c8c;">SKU</div>
                        <div style="font-size:11px;font-weight:600;">
                            ${escapeHtml(p.product_sku || '—')}
                        </div>
                    </div>

                    <div>
                        <div style="font-size:10px;color:#8c8c8c;">Lote</div>
                        <div style="font-size:11px;font-weight:600;">
                            ${escapeHtml(p.lote || '—')}
                        </div>
                    </div>

                    <div>
                        <div style="font-size:10px;color:#8c8c8c;">Vencimiento</div>
                        <div style="font-size:11px;font-weight:600;">
                            ${escapeHtml(formatDate(p.fecha_vencimiento))}
                        </div>
                    </div>

                </div>
            </div>
        `;
    }).join('');
}

function addPartida(data = null) {
    if (!IS_ADMIN) return;

    const container = document.getElementById('mFormPartidas');

    const id = ++partidaCounter;

    const options = document.getElementById('productOptionsTemplate').innerHTML;

    const html = `
        <div class="wh-partida" id="partida-${id}">

            <div class="wh-partida-header">
                <span class="wh-partida-title">
                    Partida nueva
                </span>

                <button
                    type="button"
                    class="wh-partida-remove"
                    onclick="removePartida(${id})"
                >
                    ✕ Quitar
                </button>
            </div>

            <label class="m-label">Producto</label>

            <select
                class="m-select partida-product"
                onchange="updateProductStock(${id})"
            >
                ${options}
            </select>

            <div class="wh-stock-note" id="stock-note-${id}">
                Selecciona un producto.
            </div>

            <div class="wh-partida-grid" style="margin-top:10px;">

                <div>
                    <label class="m-label">Lote</label>

                    <input
                        type="text"
                        class="m-input partida-lote"
                        placeholder="Número de lote"
                        maxlength="100"
                    >
                </div>

                <div>
                    <label class="m-label">Cantidad</label>

                    <input
                        type="number"
                        class="m-input partida-cantidad"
                        min="0.01"
                        step="0.01"
                        placeholder="0.00"
                    >
                </div>

            </div>

            <div class="wh-partida-grid-3">

                <div>
                    <label class="m-label">Fecha de vencimiento</label>

                    <input
                        type="date"
                        class="m-input partida-vencimiento"
                    >
                </div>

                <div>
                    <label class="m-label">Observaciones</label>

                    <input
                        type="text"
                        class="m-input partida-observaciones"
                        placeholder="Opcional"
                    >
                </div>

            </div>

        </div>
    `;

    container.insertAdjacentHTML('beforeend', html);

    const card = document.getElementById(`partida-${id}`);

    if (data) {
        card.querySelector('.partida-product').value =
            data.product_id || '';

        card.querySelector('.partida-lote').value =
            data.lote || '';

        card.querySelector('.partida-cantidad').value =
            data.cantidad || '';

        card.querySelector('.partida-vencimiento').value =
            data.fecha_vencimiento || '';

        card.querySelector('.partida-observaciones').value =
            data.observaciones || '';

        updateProductStock(id);
    }
}

function removePartida(id) {
    const card = document.getElementById(`partida-${id}`);

    if (card) {
        card.remove();
    }
}

function updateProductStock(id) {
    const card = document.getElementById(`partida-${id}`);

    if (!card) return;

    const select = card.querySelector('.partida-product');
    const option = select.selectedOptions[0];

    const note = document.getElementById(`stock-note-${id}`);

    if (!option || !option.value) {
        note.textContent = 'Selecciona un producto.';
        return;
    }

    const stock = Number(option.dataset.stock || 0);

    note.textContent =
        `Stock global registrado: ${stock.toFixed(2)} unidades.`;
}

async function saveSlot() {
    if (!IS_ADMIN) return;

    const id = currentEl?.dataset?.id;

    if (!id) {
        showToast('❌ Esta ubicación no tiene un ID válido.');
        return;
    }

    const cards = document.querySelectorAll('#mFormPartidas .wh-partida');

    const partidas = [];
    const productosSeleccionados = new Set();

    for (const card of cards) {
        const productId = card.querySelector('.partida-product').value;
        const cantidad = card.querySelector('.partida-cantidad').value;
        const lote = card.querySelector('.partida-lote').value.trim();
        const fecha = card.querySelector('.partida-vencimiento').value;
        const observaciones = card.querySelector('.partida-observaciones').value.trim();

        if (!productId) {
            showToast('❌ Selecciona un producto en cada partida.');
            return;
        }

        if (!cantidad || Number(cantidad) <= 0) {
            showToast('❌ Ingresa una cantidad mayor que cero.');
            return;
        }

        if (!lote) {
            showToast('❌ Ingresa el lote de cada partida.');
            return;
        }

        if (productosSeleccionados.has(productId)) {
            showToast('❌ No repitas el mismo producto en varias líneas. Agrupa sus unidades en una partida.');
            return;
        }

        productosSeleccionados.add(productId);

        partidas.push({
            product_id: Number(productId),
            cantidad: Number(cantidad),
            lote: lote,
            fecha_vencimiento: fecha || null,
            observaciones: observaciones || null
        });
    }

    const button = document.getElementById('mBtnSave');

    button.disabled = true;
    button.textContent = 'Guardando...';

    try {
        const response = await fetch(`/warehouse/${id}/assign`, {
            method: 'POST',

            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': CSRF
            },

            body: JSON.stringify({
                partidas: partidas
            })
        });

        const data = await response.json();

        if (!response.ok || !data.success) {
            const message = data.message ||
                (data.errors ? Object.values(data.errors).flat().join(' ') : 'No se pudieron guardar las partidas.');

            showToast('❌ ' + message);
            return;
        }

        showToast('✅ ' + (data.message || 'Partidas guardadas correctamente.'));

        closeModal();

        setTimeout(() => {
            location.reload();
        }, 700);

    } catch (error) {
        console.error(error);
        showToast('❌ Error de conexión al guardar.');
    } finally {
        button.disabled = false;
        button.textContent = '💾 Guardar partidas';
    }
}

function clearSlot() {
    if (!IS_ADMIN) return;

    const id = currentEl?.dataset?.id;

    if (!id) {
        showToast('❌ Ubicación sin ID.');
        return;
    }

    if (!confirm('¿Deseas eliminar todas las partidas de esta ubicación?')) {
        return;
    }

    const button = document.getElementById('mBtnClear');

    button.disabled = true;

    fetch(`/warehouse/${id}/clear`, {
        method: 'DELETE',

        headers: {
            'Accept': 'application/json',
            'X-CSRF-TOKEN': CSRF
        }
    })
    .then(async response => {
        const data = await response.json();

        if (!response.ok || !data.success) {
            throw new Error(data.message || 'No se pudo vaciar la ubicación.');
        }

        showToast('✅ ' + (data.message || 'Ubicación vaciada.'));

        closeModal();

        setTimeout(() => {
            location.reload();
        }, 700);
    })
    .catch(error => {
        console.error(error);
        showToast('❌ ' + error.message);
    })
    .finally(() => {
        button.disabled = false;
    });
}

function closeModal() {
    document.getElementById('whOverlay').classList.remove('open');
}

function closeOnOverlay(event) {
    if (event.target.id === 'whOverlay') {
        closeModal();
    }
}

function showToast(message) {
    const toast = document.getElementById('whToast');

    toast.textContent = message;
    toast.classList.add('show');

    setTimeout(() => {
        toast.classList.remove('show');
    }, 3500);
}

function escapeHtml(value) {
    return String(value ?? '').replace(/[&<>"']/g, char => {
        const entities = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        };

        return entities[char];
    });
}

function formatDate(value) {
    if (!value) return '—';

    const parts = String(value).split('-');

    if (parts.length !== 3) return value;

    return `${parts[2]}/${parts[1]}/${parts[0]}`;
}
</script>

@endsection
