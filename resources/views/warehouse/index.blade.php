@extends('layouts.app')

@section('title', 'Almacén de Producto Terminado | DISTAN')
@section('content')
@php
    $role = auth()->user()->role;

    $niveles  = [1, 2];
    $filas    = ['A', 'B'];
    $espacios = [1, 2, 3, 4];
    $espaciosPorFila = ['A' => [1, 2, 3, 4, 5], 'B' => [1, 2, 3, 4]];
    $slotsPorEspacio = ['A5' => [1, 2]];
    $slots    = [1, 2, 3, 4];

    // El color de las pallets A/B se determina por el estado real de sus partidas.

    $rotacionPorNivel = [1 => 10, 2 => 5];

    // Días de anticipación para marcar una partida como "por vencer"
    $diasAlerta = 30;

    $hoy          = now()->startOfDay();
    $limiteAlerta = $hoy->copy()->addDays($diasAlerta);

    // Estado visual de una ubicación según sus partidas: empty | ok | warn | crit
    $estadoDe = function ($partidas) use ($hoy, $limiteAlerta) {
        $partidasConStock = $partidas->filter(fn ($item) => (float) $item->cantidad > 0);
        if ($partidasConStock->isEmpty()) {
            return 'empty';
        }

        $estado = 'ok';

        foreach ($partidasConStock as $item) {
            if (!$item->fecha_vencimiento) {
                continue;
            }

            $fecha = \Carbon\Carbon::parse($item->fecha_vencimiento)->startOfDay();

            if ($fecha->lt($hoy)) {
                return 'crit';
            }

            if ($fecha->lte($limiteAlerta)) {
                $estado = 'warn';
            }
        }

        return $estado;
    };

    // Partidas serializadas para el modal y el panel lateral
    $mapPartidas = function ($partidas) {
        // Mostrar y administrar únicamente existencias con saldo físico positivo.
        // Las filas en cero se conservan en BD para trazabilidad, pero no deben
        // aparecer como mercancía presente en el plano ni en el panel lateral.
        return $partidas
            ->filter(fn ($item) => (float) $item->cantidad > 0.000001)
            ->values()
            ->map(function ($item) {
            return [
                // ID interno para actualizar la misma partida aunque cambie su lote o vencimiento.
                'warehouse_stock_id' => $item->id,
                'product_id'        => $item->product_id,
                'product_nombre'    => optional($item->product)->nombre,
                'product_sku'       => optional($item->product)->sku,
                'product_stock'     => optional($item->product)->stock,
                'cantidad'          => $item->cantidad,
                'lote'              => $item->lote,
                'fecha_vencimiento' => $item->fecha_vencimiento
                    ? \Carbon\Carbon::parse($item->fecha_vencimiento)->format('Y-m-d')
                    : '',
                'observaciones'     => $item->observaciones,
            ];
        })->values()->toJson();
    };

    // A/B se cuentan como pallet física; Sector C y racks ajenos a A/B
    // conservan sus alertas individuales.
    $abRackLocationsForAlerts = $racks->filter(
        fn ($c) => in_array(strtoupper((string) $c->fila), ['A', 'B'], true)
    );
    $otherRackLocationsForAlerts = $racks->reject(
        fn ($c) => in_array(strtoupper((string) $c->fila), ['A', 'B'], true)
    );
    $rackGroupsForAlerts = $abRackLocationsForAlerts->groupBy(
        fn ($c) => "{$c->nivel}-{$c->fila}-{$c->espacio}"
    );
    $alertas = $rackGroupsForAlerts->filter(function ($group) use ($estadoDe) {
            $partidas = $group->flatMap(fn ($location) => $location->existencias);
            return in_array($estadoDe($partidas), ['warn', 'crit']);
        })->count()
        + $otherRackLocationsForAlerts->filter(function ($c) use ($estadoDe) {
            return in_array($estadoDe($c->existencias), ['warn', 'crit']);
        })->count()
        + $rotacion->filter(function ($c) use ($estadoDe) {
            return in_array($estadoDe($c->existencias), ['warn', 'crit']);
        })->count();

    $pctOcupados = $totalSlots > 0 ? round(($ocupados / $totalSlots) * 100, 1) : 0;
    $pctLibres   = $totalSlots > 0 ? round(($libres / $totalSlots) * 100, 1) : 0;
@endphp

<style>
    :root {
        --wh-navy:#1e3a5f;
        --wh-blue:#2563eb;
        --wh-blue-soft:#eff6ff;
        --wh-ink:#0f172a;
        --wh-text:#334155;
        --wh-muted:#64748b;
        --wh-line:#e2e8f0;
        --wh-line-strong:#cbd5e1;
        --wh-bg:#f4f6fa;
    }

    .wh-page {
        background:var(--wh-bg);
        min-height:100vh;
        padding:18px;
        width:100%;
        box-sizing:border-box;
        color:var(--wh-text);
    }

    .wh-card {
        background:#fff;
        border:1px solid var(--wh-line);
        border-radius:12px;
        box-shadow:0 1px 2px rgba(15,23,42,.04);
        width:100%;
        box-sizing:border-box;
    }

    /* ---------- Cabecera ---------- */

    .wh-head {
        display:flex;
        align-items:center;
        justify-content:space-between;
        gap:14px;
        flex-wrap:wrap;
        margin-bottom:14px;
    }

    .wh-head h1 {
        font-size:22px;
        font-weight:700;
        margin:0;
        color:var(--wh-navy);
        letter-spacing:-.01em;
    }

    .wh-head p {
        font-size:12px;
        color:var(--wh-muted);
        margin:3px 0 0;
    }

    .wh-map-switch {
        display:inline-flex;
        gap:3px;
        padding:3px;
        margin-top:9px;
        background:#fff;
        border:1px solid var(--wh-line);
        border-radius:9px;
    }

    .wh-map-switch a {
        display:inline-flex;
        align-items:center;
        gap:7px;
        padding:7px 13px;
        border-radius:7px;
        color:var(--wh-text);
        text-decoration:none;
        font-size:12px;
        font-weight:700;
        white-space:nowrap;
    }

    .wh-map-switch a.active {
        background:var(--wh-blue);
        color:#fff;
    }

    .wh-map-switch a:not(.active):hover {
        background:var(--wh-blue-soft);
        color:var(--wh-blue);
    }

    .wh-head-tools {
        display:flex;
        align-items:center;
        gap:10px;
        flex-wrap:wrap;
    }

    .wh-tab-bar {
        display:inline-flex;
        padding:3px;
        gap:2px;
        background:#fff;
        border:1px solid var(--wh-line);
        border-radius:9px;
    }

    .wh-tab {
        padding:6px 16px;
        font-size:12.5px;
        font-weight:600;
        color:var(--wh-muted);
        cursor:pointer;
        border-radius:7px;
        transition:background .15s, color .15s;
        user-select:none;
    }

    .wh-tab:hover {
        color:var(--wh-navy);
    }

    .wh-tab.active {
        background:var(--wh-blue);
        color:#fff;
    }

    .wh-select-sector {
        padding:8px 30px 8px 12px;
        border:1px solid var(--wh-line);
        border-radius:9px;
        background:#fff;
        font-size:12.5px;
        color:var(--wh-text);
        outline:none;
        cursor:pointer;
    }

    .wh-select-sector:focus {
        border-color:var(--wh-blue);
    }

    .wh-clock {
        font-size:12px;
        color:var(--wh-muted);
        font-variant-numeric:tabular-nums;
    }

    /* ---------- KPIs ---------- */

    .wh-kpi-grid {
        display:grid;
        grid-template-columns:repeat(5,minmax(0,1fr));
        gap:12px;
        margin-bottom:14px;
    }

    .wh-kpi {
        display:flex;
        align-items:center;
        gap:12px;
        padding:12px 14px;
        border-radius:12px;
        background:#fff;
        border:1px solid var(--wh-line);
    }

    .wh-kpi-ico {
        width:38px;
        height:38px;
        border-radius:10px;
        display:flex;
        align-items:center;
        justify-content:center;
        flex-shrink:0;
    }

    .wh-kpi-ico svg {
        width:19px;
        height:19px;
        fill:none;
        stroke:currentColor;
        stroke-width:1.6;
        stroke-linecap:round;
        stroke-linejoin:round;
    }

    .wh-kpi-label {
        font-size:11.5px;
        color:var(--wh-muted);
        margin:0;
    }

    .wh-kpi-value {
        font-size:20px;
        font-weight:700;
        margin:1px 0 0;
        color:var(--wh-ink);
        line-height:1.15;
        font-variant-numeric:tabular-nums;
    }

    .wh-kpi-sub {
        font-size:10.5px;
        color:var(--wh-muted);
        margin:1px 0 0;
    }

    /* ---------- Layout mapa + panel ---------- */

    .wh-layout {
        display:grid;
        grid-template-columns:minmax(0,1fr) 330px;
        gap:14px;
        align-items:start;
    }

    .wh-map-card {
        padding:14px;
    }

    .wh-nivel {
        display:none;
    }

    .wh-nivel.active {
        display:block;
    }

    .wh-floor-scroll {
        overflow-x:auto;
        padding-bottom:2px;
    }

    .wh-floor {
        display:grid;
        grid-template-columns:minmax(0,1fr) 190px;
        gap:12px;
        min-width:1000px;
        background:#f8fafc;
        border:1px solid var(--wh-line-strong);
        border-radius:14px;
        padding:14px;
    }

    .wh-main {
        display:flex;
        flex-direction:column;
        gap:10px;
        min-width:0;
    }

    .wh-sector,
    .zona-rot {
        transition:opacity .2s, filter .2s;
    }

    .wh-sector.dim,
    .zona-rot.dim {
        opacity:.25;
        filter:grayscale(.6);
        pointer-events:none;
    }

    .wh-fila-label {
        font-size:11px;
        font-weight:600;
        color:var(--wh-muted);
        text-align:center;
        margin-bottom:6px;
        letter-spacing:.02em;
    }

    .wh-racks {
        display:grid;
        gap:10px;
    }

    .rack-block {
        background:#fff;
        border:1px solid var(--wh-line-strong);
        border-radius:10px;
        padding:6px;
        min-width:0;
    }

    .rack-header {
        font-size:11px;
        font-weight:700;
        color:var(--wh-navy);
        text-align:center;
        padding:1px 0 5px;
    }

    .rack-block {
        display:flex;
        flex-direction:column;
    }

    .rack-mini .rack-slots {
        flex:1;
        grid-template-columns:1fr;
        grid-template-rows:1fr 1fr;
    }

    .rack-mini .wh-slot {
        aspect-ratio:auto;
    }

    .rack-slots {
        display:grid;
        grid-template-columns:1fr 1fr;
        gap:4px;
    }

    /* A/B: una sola tarjeta representa la pallet completa, sin subdivisiones visibles. */
    .rack-block.pallet-single .rack-slots {
        display:block;
        min-height:100%;
    }

    .rack-block.pallet-single .wh-slot {
        width:100%;
        min-height:112px;
        aspect-ratio:1.3;
        padding:12px 8px 8px;
        gap:4px;
    }

    .rack-block.rack-mini.pallet-single .wh-slot {
        min-height:78px;
        aspect-ratio:.72;
        padding:10px 4px 6px;
    }

    .rack-block.pallet-single .wh-slot .ssku {
        white-space:normal;
        overflow-wrap:anywhere;
        line-height:1.25;
    }

    /* ---------- Ubicaciones (slots) ---------- */

    .wh-slot {
        position:relative;
        display:flex;
        flex-direction:column;
        align-items:center;
        justify-content:center;
        min-height:38px;
        aspect-ratio:1.3;
        border-radius:6px;
        border:1px solid transparent;
        font-size:11px;
        cursor:pointer;
        transition:transform .12s, box-shadow .12s;
    }

    .wh-slot:hover {
        transform:translateY(-1px);
        box-shadow:0 3px 8px rgba(15,23,42,.12);
        z-index:2;
    }

    .wh-slot.selected {
        outline:2px solid var(--wh-blue);
        outline-offset:1px;
        z-index:3;
    }

    .wh-slot .sn {
        position:absolute;
        top:2px;
        left:5px;
        font-size:9px;
        font-weight:600;
        opacity:.55;
    }

    .wh-slot .sq {
        font-weight:700;
        font-variant-numeric:tabular-nums;
    }

    .wh-slot.empty {
        background:#f8fafc;
        border:1px dashed var(--wh-line-strong);
        color:#94a3b8;
    }

    .wh-slot.ok {
        background:#dcfce7;
        border-color:#86efac;
        color:#166534;
    }

    .wh-slot.warn {
        background:#fef3c7;
        border-color:#fcd34d;
        color:#92400e;
    }

    .wh-slot.crit {
        background:#fee2e2;
        border-color:#fca5a5;
        color:#991b1b;
    }

    /* ---------- Pallet física ilustrada · Opción 3 ----------
       Un solo bloque por ubicación A/B. La superficie translúcida y la tarima
       frontal usan el color del estado real (disponible, por vencer, vencida o libre). */
    .rack-block.pallet-single {
        background:transparent;
        border:1px solid #dbe4ed;
        border-radius:12px;
        padding:5px;
        box-shadow:0 3px 10px rgba(15,23,42,.055);
        overflow:visible;
    }

    .rack-block.pallet-single .rack-header {
        background:#fff;
        color:var(--wh-navy);
        border:1px solid #e6edf4;
        border-radius:7px;
        padding:4px 3px;
        margin:1px 1px 7px;
        letter-spacing:.04em;
    }

    .rack-block.pallet-single .rack-slots {
        display:block;
        min-height:100%;
    }

    .rack-block.pallet-single .wh-slot {
        --pallet-edge:#16a34a;
        --pallet-ink:#14532d;
        --pallet-glow:rgba(34,197,94,.15);
        --pallet-face:rgba(34,197,94,.34);
        width:100%;
        min-height:118px;
        aspect-ratio:1.28;
        position:relative;
        isolation:isolate;
        overflow:hidden;
        border:1.5px solid var(--pallet-edge);
        border-bottom:5px solid var(--pallet-edge);
        border-radius:9px 9px 11px 11px;
        padding:34px 9px 27px;
        gap:4px;
        color:var(--pallet-ink);
        background:linear-gradient(155deg,
            color-mix(in srgb, var(--pallet-edge) 13%, white),
            color-mix(in srgb, var(--pallet-edge) 5%, white) 62%,
            rgba(255,255,255,.86));
        box-shadow:
            inset 0 1px 0 rgba(255,255,255,.92),
            inset 0 -8px 15px var(--pallet-glow),
            0 5px 0 color-mix(in srgb, var(--pallet-edge) 25%, white),
            0 8px 13px rgba(15,23,42,.10);
        transition:transform .16s ease, box-shadow .16s ease, filter .16s ease;
    }

    /* Superficie superior: tres tablillas traslúcidas. */
    .rack-block.pallet-single .wh-slot::before {
        content:"";
        position:absolute;
        z-index:0;
        top:8px;
        left:8px;
        right:8px;
        height:19px;
        border:1px solid color-mix(in srgb, var(--pallet-edge) 55%, white);
        border-radius:5px;
        background:repeating-linear-gradient(
            to bottom,
            color-mix(in srgb, var(--pallet-edge) 24%, transparent) 0 4px,
            rgba(255,255,255,.48) 4px 6px
        );
        box-shadow:inset 0 1px 0 rgba(255,255,255,.9);
        pointer-events:none;
    }

    /* Frente de la tarima y sus tres apoyos. */
    .rack-block.pallet-single .wh-slot::after {
        content:"";
        position:absolute;
        z-index:0;
        left:8%;
        right:8%;
        bottom:3px;
        height:13px;
        border:1px solid var(--pallet-edge);
        border-radius:2px 2px 4px 4px;
        background:
            linear-gradient(color-mix(in srgb, var(--pallet-edge) 28%, white), color-mix(in srgb, var(--pallet-edge) 28%, white)) 0 0 / 100% 4px no-repeat,
            linear-gradient(var(--pallet-edge), var(--pallet-edge)) 5% 4px / 19% 8px no-repeat,
            linear-gradient(var(--pallet-edge), var(--pallet-edge)) 40.5% 4px / 19% 8px no-repeat,
            linear-gradient(var(--pallet-edge), var(--pallet-edge)) 76% 4px / 19% 8px no-repeat,
            color-mix(in srgb, var(--pallet-edge) 15%, white);
        box-shadow:0 2px 0 color-mix(in srgb, var(--pallet-edge) 55%, #64748b);
        pointer-events:none;
    }

    .rack-block.pallet-single .wh-slot.ok {
        --pallet-edge:#22a45a;
        --pallet-ink:#14532d;
        --pallet-glow:rgba(34,197,94,.17);
    }

    .rack-block.pallet-single .wh-slot.warn {
        --pallet-edge:#e6a008;
        --pallet-ink:#854d0e;
        --pallet-glow:rgba(245,158,11,.18);
    }

    .rack-block.pallet-single .wh-slot.crit {
        --pallet-edge:#dc4545;
        --pallet-ink:#991b1b;
        --pallet-glow:rgba(239,68,68,.18);
    }

    .rack-block.pallet-single .wh-slot.empty {
        --pallet-edge:#8795a5;
        --pallet-ink:#475569;
        --pallet-glow:rgba(148,163,184,.16);
        background:linear-gradient(155deg, rgba(226,232,240,.75), rgba(248,250,252,.92));
        border-style:dashed;
    }

    .rack-block.pallet-single .wh-slot.reserved {
        --pallet-edge:#6485d8;
        --pallet-ink:#1e40af;
        --pallet-glow:rgba(99,102,241,.18);
    }

    .rack-block.pallet-single .wh-slot:hover {
        transform:translateY(-2px);
        filter:saturate(1.04);
        box-shadow:
            inset 0 1px 0 rgba(255,255,255,.92),
            inset 0 -8px 15px var(--pallet-glow),
            0 7px 0 color-mix(in srgb, var(--pallet-edge) 25%, white),
            0 12px 18px rgba(15,23,42,.15);
    }

    .rack-block.pallet-single .wh-slot.selected {
        outline:3px solid color-mix(in srgb, var(--pallet-edge) 38%, #2563eb);
        outline-offset:3px;
        z-index:4;
    }

    .rack-block.pallet-single .wh-slot > span {
        position:relative;
        z-index:1;
        pointer-events:none;
    }

    .rack-block.pallet-single .wh-slot .sn {
        top:30px;
        left:8px;
        color:var(--pallet-ink);
        background:rgba(255,255,255,.68);
        border:1px solid color-mix(in srgb, var(--pallet-edge) 22%, white);
        border-radius:20px;
        padding:2px 6px;
        font-size:8px;
        font-weight:800;
        letter-spacing:.08em;
        opacity:1;
    }

    .rack-block.pallet-single .wh-slot .ssku {
        max-width:100%;
        color:var(--pallet-ink);
        font-size:9px;
        font-weight:800;
        white-space:normal;
        overflow-wrap:anywhere;
        line-height:1.2;
        text-align:center;
    }

    .rack-block.pallet-single .wh-slot .sq {
        color:var(--pallet-ink);
        font-size:16px;
        font-weight:850;
        line-height:1.05;
        text-shadow:0 1px 0 rgba(255,255,255,.65);
    }

    .rack-block.rack-mini.pallet-single .wh-slot {
        min-height:94px;
        aspect-ratio:.78;
        padding:33px 4px 26px;
    }

    .rack-block.rack-mini.pallet-single .wh-slot .sn {
        top:29px;
        left:4px;
        font-size:7px;
        padding:1px 4px;
    }

    .rack-block.rack-mini.pallet-single .wh-slot .sq {
        font-size:13px;
    }

    /* ---------- Pasillo ---------- */

    .wh-pasillo {
        display:flex;
        align-items:center;
        justify-content:center;
        gap:14px;
        height:40px;
        background:repeating-linear-gradient(90deg,#eef2f7 0,#eef2f7 10px,#f6f8fb 10px,#f6f8fb 20px);
        border:1px dashed var(--wh-line-strong);
        border-radius:8px;
        font-size:11px;
        font-weight:600;
        color:var(--wh-muted);
        letter-spacing:.04em;
    }

    .wh-pasillo span.arrow {
        font-size:15px;
        color:#94a3b8;
    }

    /* ---------- Zona de poca rotación ---------- */

    .zona-rot {
        background:#fff8ef;
        border:1px solid #fdba74;
        border-radius:12px;
        padding:10px;
        align-self:stretch;
        min-width:0;
    }

    .zona-rot-title {
        font-size:11px;
        font-weight:700;
        color:#c2410c;
        text-align:center;
        line-height:1.35;
        margin-bottom:8px;
    }

    .zona-rot-title small {
        display:block;
        font-weight:500;
        color:#9a3412;
        opacity:.8;
    }

    .zona-rot-grid {
        display:grid;
        grid-template-columns:1fr 1fr;
        gap:5px;
    }

    .zona-slot {
        aspect-ratio:auto;
        min-height:42px;
        font-size:11px;
    }

    .zona-slot .sn {
        position:static;
        font-size:9.5px;
        opacity:.7;
    }

    /* ---------- Zonas de apoyo ---------- */

    .wh-row {
        display:flex;
        gap:10px;
        align-items:stretch;
    }

    .wh-row .wh-racks {
        flex:1;
        min-width:0;
    }

    .wh-aux-col {
        flex:0 0 118px;
        display:flex;
        flex-direction:column;
        gap:8px;
    }

    .wh-aux {
        flex:1;
        display:flex;
        flex-direction:column;
        align-items:center;
        justify-content:center;
        text-align:center;
        gap:3px;
        padding:8px;
        border:1px dashed var(--wh-line-strong);
        border-radius:10px;
        background:#f8fafc;
        color:var(--wh-muted);
        font-size:10.5px;
        line-height:1.3;
    }

    .wh-aux strong {
        font-size:11.5px;
        color:var(--wh-navy);
    }

    .wh-aux svg {
        width:22px;
        height:22px;
        fill:none;
        stroke:currentColor;
        stroke-width:1.5;
        stroke-linecap:round;
        stroke-linejoin:round;
        margin-bottom:2px;
    }

    .wh-aux.armado {
        background:var(--wh-blue-soft);
        border-color:#93c5fd;
        color:#2563eb;
    }

    .wh-side {
        display:flex;
        flex-direction:column;
        gap:10px;
        min-width:0;
    }

    .zona-c {
        flex:1;
        background:#f1f5f9;
        border:1px solid var(--wh-line-strong);
    }

    .zona-c .zona-rot-title {
        color:var(--wh-navy);
    }

    .zona-c .zona-rot-title small {
        color:var(--wh-muted);
        opacity:1;
    }

    .zona-picking {
        flex:0 0 26%;
        min-height:110px;
        display:flex;
        flex-direction:column;
        align-items:center;
        justify-content:center;
        text-align:center;
        gap:3px;
        padding:10px;
        background:#fff8ef;
        border:1px solid #fdba74;
        border-radius:12px;
        color:#c2410c;
        font-size:10.5px;
        transition:opacity .2s, filter .2s;
    }

    .zona-picking strong {
        font-size:12px;
    }

    .wh-slot .ssku {
        display:block;
        max-width:100%;
        overflow:hidden;
        text-overflow:ellipsis;
        white-space:nowrap;
        font-size:8px;
        line-height:1.15;
        font-weight:800;
        color:#334155;
        margin:2px 1px 1px;
    }

    .zona-picking.wh-slot {
        cursor:pointer;
        justify-content:center;
        gap:5px;
        outline:none;
    }

    .zona-picking.wh-slot:hover,
    .zona-picking.wh-slot:focus-visible {
        border-color:#f59e0b;
        box-shadow:0 0 0 3px rgba(245,158,11,.18);
        filter:brightness(.99);
    }

    .zona-picking .picking-qty {
        font-size:13px;
        font-weight:800;
        color:#9a3412;
    }

    .zona-picking small {
        font-size:9px;
        color:#9a3412;
    }

    .zona-picking svg {
        width:22px;
        height:22px;
        fill:none;
        stroke:currentColor;
        stroke-width:1.5;
        stroke-linecap:round;
        stroke-linejoin:round;
    }

    .zona-picking.dim {
        opacity:.25;
        filter:grayscale(.6);
        pointer-events:none;
    }

    .wh-panel-cta:disabled {
        background:#cbd5e1;
        cursor:not-allowed;
    }

    /* ---------- Leyenda ---------- */

    .wh-legend {
        display:flex;
        gap:16px;
        flex-wrap:wrap;
        margin-top:12px;
        padding:9px 12px;
        background:#fafbfd;
        border-radius:9px;
        border:1px solid var(--wh-line);
    }

    .leg-item {
        display:flex;
        align-items:center;
        gap:6px;
        font-size:11px;
        color:var(--wh-text);
    }

    .leg-dot {
        width:12px;
        height:12px;
        border-radius:3px;
        flex-shrink:0;
    }

    /* ---------- Panel lateral ---------- */

    .wh-panel {
        position:sticky;
        top:14px;
        padding:16px;
    }

    .wh-panel-brand {
        display:flex;
        align-items:center;
        gap:10px;
        padding:2px 2px 12px;
        margin-bottom:12px;
        border-bottom:1px solid var(--wh-line);
    }

    .wh-panel-brand img {
        display:block;
        width:64px;
        height:38px;
        object-fit:contain;
        flex:0 0 auto;
    }

    .wh-panel-brand strong {
        display:block;
        color:#173451;
        font-size:11px;
        font-weight:850;
        letter-spacing:.08em;
        line-height:1.2;
    }

    .wh-panel-brand small {
        display:block;
        margin-top:3px;
        color:#718096;
        font-size:9px;
        font-weight:700;
        letter-spacing:.06em;
    }

    .wh-panel-empty {
        text-align:center;
        padding:34px 12px;
        color:var(--wh-muted);
        font-size:12.5px;
        line-height:1.6;
    }

    .wh-panel-empty .ico {
        width:44px;
        height:44px;
        margin:0 auto 10px;
        border-radius:12px;
        background:var(--wh-blue-soft);
        color:var(--wh-blue);
        display:flex;
        align-items:center;
        justify-content:center;
    }

    .wh-panel-empty .ico svg {
        width:22px;
        height:22px;
        fill:none;
        stroke:currentColor;
        stroke-width:1.6;
        stroke-linecap:round;
        stroke-linejoin:round;
    }

    .wh-panel-head {
        display:flex;
        align-items:flex-start;
        justify-content:space-between;
        gap:8px;
    }

    .wh-panel-title {
        font-size:15px;
        font-weight:700;
        color:var(--wh-ink);
        margin:0;
        line-height:1.3;
    }

    .wh-badge {
        display:inline-block;
        margin-top:6px;
        padding:2px 9px;
        border-radius:20px;
        font-size:10.5px;
        font-weight:600;
    }

    .wh-badge.ok    { background:#dcfce7; color:#166534; }
    .wh-badge.warn  { background:#fef3c7; color:#92400e; }
    .wh-badge.crit  { background:#fee2e2; color:#991b1b; }
    .wh-badge.empty { background:#f1f5f9; color:#64748b; }

    .wh-x {
        background:none;
        border:none;
        font-size:17px;
        line-height:1;
        cursor:pointer;
        color:var(--wh-muted);
        padding:2px 6px;
        border-radius:6px;
    }

    .wh-x:hover {
        background:#f1f5f9;
        color:var(--wh-ink);
    }

    .wh-meta {
        display:grid;
        grid-template-columns:1fr 1fr;
        gap:8px 12px;
        margin:14px 0;
        padding:11px 12px;
        background:#f8fafc;
        border:1px solid var(--wh-line);
        border-radius:10px;
    }

    .wh-meta div span {
        display:block;
        font-size:10.5px;
        color:var(--wh-muted);
    }

    .wh-meta div strong {
        font-size:12.5px;
        color:var(--wh-ink);
        font-variant-numeric:tabular-nums;
    }

    .wh-panel-sec {
        display:flex;
        align-items:center;
        justify-content:space-between;
        font-size:12.5px;
        font-weight:700;
        color:var(--wh-ink);
        margin-bottom:8px;
    }

    .wh-prod-list {
        display:flex;
        flex-direction:column;
        gap:7px;
        max-height:290px;
        overflow-y:auto;
        padding-right:2px;
    }

    .wh-prod {
        display:flex;
        gap:9px;
        padding:9px 10px;
        border:1px solid var(--wh-line);
        border-radius:9px;
        background:#fff;
    }

    .wh-prod .d {
        width:8px;
        height:8px;
        border-radius:50%;
        margin-top:5px;
        flex-shrink:0;
    }

    .wh-prod .d.ok   { background:#22c55e; }
    .wh-prod .d.warn { background:#f59e0b; }
    .wh-prod .d.crit { background:#ef4444; }

    .wh-prod .n {
        font-size:12.5px;
        font-weight:600;
        color:var(--wh-ink);
        line-height:1.3;
    }

    .wh-prod .l {
        font-size:10.8px;
        color:var(--wh-muted);
        margin-top:2px;
    }

    .wh-prod .l b {
        font-weight:600;
        color:var(--wh-text);
    }

    .wh-prod .l .vc-warn { color:#b45309; font-weight:600; }
    .wh-prod .l .vc-crit { color:#dc2626; font-weight:600; }

    .wh-panel-total {
        display:flex;
        justify-content:space-between;
        align-items:center;
        margin-top:10px;
        padding:9px 12px;
        background:#f0fdf4;
        border:1px solid #bbf7d0;
        border-radius:9px;
        font-size:12px;
    }

    .wh-panel-cta {
        width:100%;
        margin-top:12px;
        padding:11px 14px;
        border:none;
        border-radius:9px;
        background:var(--wh-blue);
        color:#fff;
        font-size:13px;
        font-weight:600;
        cursor:pointer;
        transition:background .15s;
    }

    .wh-panel-cta:hover {
        background:#1d4ed8;
    }

    /* ---------- Modal ---------- */

    .wh-overlay {
        display:none;
        position:fixed;
        inset:0;
        background:rgba(15,23,42,.45);
        z-index:20000 !important; /* Por encima del menú lateral y sus submenús */
        isolation:isolate;
        align-items:center;
        justify-content:center;
        padding:12px;
    }

    .wh-overlay.open {
        display:flex;
    }

    /* El formulario de registro debe quedar por encima del menú principal.
       Se eleva el contenedor completo, sin alterar rutas ni lógica de guardado. */
    #whOverlay,
    #whOverlay.open {
        z-index:20000 !important;
    }

    #whOverlay .wh-modal,
    #whOverlay .wh-modal select,
    #whOverlay .wh-modal button {
        position:relative;
    }

    .wh-modal {
        position:relative;
        z-index:20001;
        background:#fff;
        border-radius:14px;
        width:650px;
        max-width:96vw;
        max-height:92vh;
        overflow-y:auto;
        box-shadow:0 20px 50px rgba(15,23,42,.22);
        animation:mIn .16s ease;
    }

    @keyframes mIn {
        from { transform:scale(.96); opacity:0; }
        to   { transform:scale(1);   opacity:1; }
    }

    .wh-modal-hd {
        padding:15px 20px;
        border-bottom:1px solid var(--wh-line);
        display:flex;
        align-items:center;
        justify-content:space-between;
        position:sticky;
        top:0;
        background:#fff;
        z-index:10;
    }

    .wh-modal-bd {
        padding:20px;
    }

    .wh-modal-ft {
        padding:13px 20px;
        border-top:1px solid var(--wh-line);
        display:flex;
        gap:8px;
        justify-content:flex-end;
        position:sticky;
        bottom:0;
        background:#fff;
        z-index:10;
    }

    .wh-info-panel {
        background:#f8fafc;
        border:1px solid var(--wh-line);
        border-radius:10px;
        padding:6px 12px;
        margin-bottom:16px;
    }

    .wh-info-row {
        display:flex;
        justify-content:space-between;
        gap:10px;
        font-size:12px;
        padding:7px 0;
        border-bottom:1px solid var(--wh-line);
    }

    .wh-info-row:last-child {
        border:none;
    }

    .wh-info-label {
        color:var(--wh-muted);
    }

    .wh-info-val {
        font-weight:600;
        color:var(--wh-ink);
        text-align:right;
    }

    .m-label {
        font-size:11px;
        font-weight:600;
        color:var(--wh-text);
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
        border:1px solid var(--wh-line);
        border-radius:8px;
        font-size:13px;
        outline:none;
        background:#fff;
        box-sizing:border-box;
    }

    .m-select:focus,
    .m-input:focus {
        border-color:var(--wh-blue);
    }

    .m-textarea {
        width:100%;
        padding:9px 11px;
        border:1px solid var(--wh-line);
        border-radius:8px;
        font-size:13px;
        outline:none;
        resize:vertical;
        box-sizing:border-box;
    }

    .wh-btn {
        padding:9px 16px;
        border:none;
        border-radius:8px;
        font-size:13px;
        font-weight:600;
        cursor:pointer;
        transition:opacity .15s;
    }

    .wh-btn:hover {
        opacity:.88;
    }

    .wh-btn:disabled {
        opacity:.5;
        cursor:not-allowed;
    }

    .wh-btn-primary {
        background:linear-gradient(135deg,#1d4ed8,#2563eb);
        color:#fff;
        box-shadow:0 4px 10px rgba(37,99,235,.18);
    }
    .wh-btn-danger {
        background:linear-gradient(135deg,#dc2626,#ef4444);
        color:#fff;
        box-shadow:0 4px 10px rgba(239,68,68,.14);
    }
    .wh-btn-ghost {
        background:#f8fafc;
        color:#334155;
        border:1px solid #dbe4ee;
    }

    .wh-btn-add {
        background:linear-gradient(135deg,#eff6ff,#dbeafe);
        color:#1d4ed8;
        border:1px solid #bfdbfe;
    }

    .wh-btn-primary:hover,
    .wh-btn-danger:hover,
    .wh-btn-ghost:hover,
    .wh-btn-add:hover,
    .wh-panel-cta:hover {
        transform:translateY(-1px);
        filter:brightness(.98);
        box-shadow:0 7px 16px rgba(15,23,42,.12);
    }

    .wh-partida {
        border:1px solid var(--wh-line);
        border-radius:10px;
        padding:13px;
        margin-top:10px;
        background:#fff;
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
        color:var(--wh-ink);
    }

    .wh-partida-remove {
        border:none;
        background:#fef2f2;
        color:#b91c1c;
        border-radius:6px;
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
        color:var(--wh-muted);
        margin-top:4px;
    }

    .wh-empty-list {
        background:#f8fafc;
        border:1px dashed var(--wh-line-strong);
        border-radius:9px;
        padding:15px;
        text-align:center;
        color:var(--wh-muted);
        font-size:12px;
    }

    .wh-total-box {
        display:flex;
        justify-content:space-between;
        align-items:center;
        background:#f0fdf4;
        border:1px solid #bbf7d0;
        padding:10px 13px;
        border-radius:9px;
        margin-top:12px;
        font-size:12px;
    }

    .wh-toast {
        position:fixed;
        bottom:24px;
        right:24px;
        background:var(--wh-ink);
        color:#fff;
        padding:12px 20px;
        border-radius:9px;
        font-size:13px;
        z-index:2000;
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

    /* ---------- Responsive ---------- */

    @media (max-width:1200px) {
        .wh-layout {
            grid-template-columns:minmax(0,1fr);
        }

        .wh-panel {
            position:static;
        }

        .wh-kpi-grid {
            grid-template-columns:repeat(3,minmax(0,1fr));
        }
    }

    @media (max-width:700px) {
        .wh-kpi-grid {
            grid-template-columns:repeat(2,minmax(0,1fr));
        }
    }

    @media (max-width:550px) {
        .wh-partida-grid,
        .wh-partida-grid-3 {
            grid-template-columns:1fr;
        }

        .wh-modal-bd {
            padding:14px;
        }

        .wh-modal-ft {
            flex-wrap:wrap;
        }
    }


    /* ---------- Opción A · Ventana visual para Producto Terminado ---------- */
    .wh-panel-pallet-art {
        display:flex;
        align-items:center;
        justify-content:center;
        height:106px;
        margin:-3px 0 8px;
        border-radius:13px;
        background:radial-gradient(circle at 50% 35%, #eff6ff 0, #f8fafc 58%, rgba(255,255,255,0) 100%);
        overflow:hidden;
    }
    .wh-panel-pallet-art svg { width:190px; max-width:100%; height:104px; }
    .wh-prod-body { min-width:0; flex:1; }
    .sku-chip {
        display:inline-flex;
        align-items:center;
        margin-top:5px;
        padding:3px 8px;
        border:1px solid #bfdbfe;
        border-radius:6px;
        background:#eff6ff;
        color:#174ea6;
        font-size:12px;
        font-weight:800;
        letter-spacing:.035em;
        line-height:1.25;
    }
    .wh-prod .l { font-size:10.8px; }

    #whOverlay .wh-modal-option-a {
        display:flex;
        flex-direction:column;
        width:min(1120px, 97vw);
        max-width:97vw;
        max-height:94vh;
        overflow:hidden;
        border:1px solid #dbe5f0;
        border-radius:18px;
        box-shadow:0 28px 80px rgba(10,28,52,.30);
        background:#f8fafc;
    }
    .wh-modal-option-a .wh-modal-hd {
        flex:0 0 auto;
        padding:13px 20px;
        min-height:72px;
        background:linear-gradient(110deg,#fff 0%,#f7faff 100%);
        border-bottom:1px solid #dce6f1;
    }
    .wh-modal-brandline { display:flex; align-items:center; gap:12px; min-width:0; }
    .wh-modal-brandline img { width:62px; height:44px; object-fit:contain; padding-right:10px; border-right:1px solid #dce5ef; }
    .wh-modal-brandcopy { display:flex; flex-direction:column; gap:3px; min-width:122px; }
    .wh-modal-brandcopy strong { color:#173451; font-size:12px; letter-spacing:.065em; }
    .wh-modal-brandcopy small { color:#718096; font-size:9px; letter-spacing:.04em; }
    .wh-modal-heading { border-left:1px solid #e1e8f0; padding-left:14px; min-width:0; }
    .wh-modal-heading #mTitle { margin:0; color:#102b47; font-size:18px; font-weight:800; line-height:1.25; }
    .wh-modal-heading #mSub { margin:4px 0 0; color:#64748b; font-size:11px; }
    .wh-modal-close { border:0; background:#f1f5f9; color:#52657a; border-radius:8px; width:34px; height:34px; cursor:pointer; font-size:18px; flex:0 0 auto; }
    .wh-modal-close:hover { background:#e2e8f0; color:#173451; }
    .wh-modal-option-a .wh-modal-bd {
        display:grid;
        grid-template-columns:225px minmax(0,1fr);
        gap:16px;
        padding:17px;
        overflow:auto;
        min-height:0;
        align-items:start;
    }
    .wh-modal-visual {
        position:sticky;
        top:0;
        display:flex;
        flex-direction:column;
        align-items:center;
        padding:14px 13px 12px;
        border:1px solid #dce7f2;
        border-radius:14px;
        background:linear-gradient(180deg,#edf5ff 0%,#fff 72%);
        box-shadow:0 4px 14px rgba(28,67,111,.06);
    }
    .wh-modal-box-art { width:100%; height:178px; display:flex; align-items:center; justify-content:center; border-radius:12px; background:radial-gradient(circle at 50% 55%,rgba(255,255,255,.95),rgba(219,234,254,.32) 70%,transparent 100%); }
    .wh-modal-box-art svg { width:100%; max-width:220px; height:175px; }
    .wh-modal-location-code { color:#102b47; font-size:32px; font-weight:900; letter-spacing:.04em; line-height:1.1; margin-top:7px; }
    .wh-modal-status { display:inline-flex; align-items:center; justify-content:center; margin-top:8px; padding:5px 13px; border-radius:30px; font-size:11px; font-weight:800; background:#dcfce7; color:#166534; }
    .wh-modal-status.warn { background:#fef3c7; color:#92400e; }
    .wh-modal-status.crit { background:#fee2e2; color:#991b1b; }
    .wh-modal-status.empty { background:#e2e8f0; color:#475569; }
    .wh-modal-visual-stats { width:100%; display:grid; grid-template-columns:1fr 1fr; gap:8px; margin-top:16px; }
    .wh-modal-visual-stats div { min-width:0; padding:8px; background:rgba(255,255,255,.82); border:1px solid #e2eaf3; border-radius:8px; }
    .wh-modal-visual-stats span { display:block; color:#718096; font-size:9px; text-transform:uppercase; font-weight:700; letter-spacing:.04em; }
    .wh-modal-visual-stats strong { display:block; margin-top:3px; color:#193a5b; font-size:12px; overflow-wrap:anywhere; }
    .wh-modal-visual-foot { margin-top:13px; color:#8493a5; text-align:center; font-size:9px; }
    .wh-modal-content { min-width:0; }
    .wh-modal-summary { display:grid; grid-template-columns:1fr 1fr; gap:8px; margin-bottom:13px; }
    .wh-summary-stat { padding:9px 12px; border:1px solid #dce7f2; border-radius:9px; background:#fff; }
    .wh-summary-stat span,.wh-summary-note span { display:block; color:#718096; font-size:10px; }
    .wh-summary-stat strong { display:block; color:#173451; font-size:15px; font-weight:850; margin-top:2px; }
    .wh-summary-note { grid-column:1/-1; display:flex; justify-content:space-between; align-items:center; gap:12px; padding:9px 12px; border-radius:9px; background:#eff6ff; border:1px solid #dbeafe; }
    .wh-summary-note strong { color:#24527e; font-size:10px; font-weight:700; text-align:right; }
    .wh-modal-section { padding:13px; border:1px solid #e0e8f1; border-radius:12px; background:#fff; box-shadow:0 3px 12px rgba(15,35,58,.035); margin-bottom:12px; }
    .wh-modal-section-head { display:flex; align-items:center; justify-content:space-between; gap:12px; margin-bottom:10px; }
    .wh-modal-section-head h3 { margin:0; color:#173451; font-size:13px; font-weight:850; }
    .wh-modal-section-head p { margin:3px 0 0; color:#8290a0; font-size:10px; }
    .wh-section-count { flex:0 0 auto; padding:4px 8px; border-radius:20px; background:#eff6ff; color:#245e98; font-size:10px; font-weight:750; }
    .wh-existing-product { padding:11px 12px; margin-top:8px; border:1px solid #e0e8f1; border-radius:10px; background:linear-gradient(115deg,#fff 0%,#fbfdff 100%); }
    .wh-existing-head { display:flex; justify-content:space-between; align-items:flex-start; gap:10px; }
    .wh-existing-title-wrap { display:flex; align-items:flex-start; gap:8px; min-width:0; }
    .wh-existing-index { display:inline-flex; flex:0 0 auto; align-items:center; justify-content:center; width:23px; height:23px; border-radius:7px; background:#eff6ff; color:#245e98; font-size:10px; font-weight:850; }
    .wh-existing-name { color:#172f49; font-size:13px; font-weight:800; line-height:1.35; }
    .wh-existing-qty { flex:0 0 auto; padding:5px 9px; border-radius:7px; background:#dcfce7; color:#166534; font-size:12px; font-weight:850; white-space:nowrap; }
    .wh-existing-data { display:grid; grid-template-columns:1.1fr 1fr 1fr; gap:8px; align-items:end; margin:9px 0 0 31px; }
    .wh-existing-data small { display:block; color:#8693a3; font-size:9px; text-transform:uppercase; font-weight:750; letter-spacing:.04em; }
    .wh-existing-data strong { display:block; margin-top:3px; color:#3c5066; font-size:11px; font-weight:700; overflow-wrap:anywhere; }
    .wh-existing-sku strong { display:inline-block; padding:4px 8px; border:1px solid #bfdbfe; border-radius:6px; background:#eaf3ff; color:#174ea6; font-size:15px; letter-spacing:.04em; }
    .wh-modal-option-a .wh-total-box { margin-top:10px; background:#effbf3; border-color:#b7ebc7; }
    .wh-admin-section { border-color:#d5e3f2; }
    .wh-admin-head { margin-bottom:9px; }
    .wh-edit-card { margin-top:10px; padding:13px; border-color:#d8e4f1; background:#fbfdff; box-shadow:inset 3px 0 0 #3b82f6; }
    .wh-edit-card .wh-partida-title { font-size:12px; }
    .wh-edit-card .m-label { font-size:10px; color:#52657a; font-weight:750; }
    .wh-edit-card .m-input,.wh-edit-card .m-select { min-height:39px; border-color:#d4dfeb; border-radius:8px; background:#fff; }
    .wh-edit-card .m-input:focus,.wh-edit-card .m-select:focus { border-color:#3b82f6; box-shadow:0 0 0 3px rgba(59,130,246,.12); }
    .wh-edit-card .wh-stock-note { padding:6px 8px; border-radius:6px; background:#f1f6fc; color:#62758a; font-size:10px; line-height:1.4; }
    .wh-modal-help { padding:8px 10px; border-radius:8px; background:#f8fafc; border:1px solid #e6edf4; }
    .wh-modal-option-a .wh-modal-ft { flex:0 0 auto; padding:12px 17px; background:#fff; border-top:1px solid #dce6f0; }
    .wh-modal-option-a .wh-btn { min-height:39px; padding:9px 15px; }
    .wh-modal-option-a .wh-btn-primary { box-shadow:0 5px 13px rgba(37,99,235,.2); }
    .wh-modal-option-a .wh-btn-danger { box-shadow:0 5px 13px rgba(239,68,68,.13); }

    @media(max-width:760px) {
        #whOverlay .wh-modal-option-a { width:98vw; max-height:96vh; border-radius:13px; }
        .wh-modal-option-a .wh-modal-bd { grid-template-columns:1fr; padding:11px; gap:10px; }
        .wh-modal-visual { position:relative; display:grid; grid-template-columns:112px 1fr; grid-template-rows:auto auto 1fr; column-gap:12px; padding:10px; }
        .wh-modal-box-art { grid-row:1/4; height:120px; }
        .wh-modal-box-art svg { height:120px; }
        .wh-modal-location-code { align-self:end; font-size:25px; margin:0; }
        .wh-modal-status { justify-self:start; margin-top:4px; }
        .wh-modal-visual-stats { grid-column:2; margin-top:7px; gap:5px; }
        .wh-modal-visual-stats div { padding:6px; }
        .wh-modal-visual-foot { display:none; }
        .wh-existing-data { grid-template-columns:1fr 1fr; margin-left:0; }
        .wh-existing-sku { grid-column:1/-1; }
        .wh-modal-option-a .wh-modal-ft { flex-wrap:wrap; justify-content:stretch; }
        .wh-modal-option-a .wh-modal-ft .wh-btn { flex:1 1 auto; }
    }
    @media(max-width:480px) {
        .wh-modal-option-a .wh-modal-hd { padding:10px 12px; }
        .wh-modal-brandline img { width:42px; padding-right:6px; }
        .wh-modal-brandcopy { display:none; }
        .wh-modal-heading { padding-left:8px; }
        .wh-modal-heading #mTitle { font-size:14px; }
        .wh-modal-summary { gap:6px; }
        .wh-modal-section { padding:9px; }
        .wh-modal-section-head { align-items:flex-start; }
    }


    /* ---------- Producto Terminado · refinamiento del formulario de ubicación ---------- */
    #whOverlay .wh-modal-option-a {
        width: min(1180px, 97vw);
        border-radius: 20px;
        background: #f5f8fc;
    }
    #whOverlay .wh-modal-option-a .wh-modal-hd {
        min-height: 78px;
        padding: 14px 22px;
        background:
            radial-gradient(circle at 8% 0%, rgba(219,234,254,.72), transparent 34%),
            linear-gradient(115deg, #ffffff 0%, #f4f8fd 100%);
    }
    #whOverlay .wh-modal-brandline {
        width: 100%;
        gap: 14px;
    }
    #whOverlay .wh-modal-brandline img {
        width: 68px;
        height: 48px;
        padding-right: 13px;
    }
    #whOverlay .wh-modal-brandcopy strong {
        font-size: 12px;
        letter-spacing: .09em;
    }
    #whOverlay .wh-modal-brandcopy small {
        font-size: 9px;
    }
    #whOverlay .wh-modal-heading {
        flex: 1;
    }
    #whOverlay .wh-modal-heading #mTitle {
        font-size: 19px;
        letter-spacing: -.02em;
    }
    #whOverlay .wh-modal-heading #mSub {
        font-size: 11px;
    }
    #whOverlay .wh-modal-option-a .wh-modal-bd {
        grid-template-columns: 235px minmax(0, 1fr);
        gap: 18px;
        padding: 19px;
        background: #f5f8fc;
    }
    #whOverlay .wh-modal-visual {
        top: 4px;
        padding: 16px 14px;
        border-radius: 16px;
        background:
            radial-gradient(circle at 50% 22%, rgba(255,255,255,.98), transparent 47%),
            linear-gradient(180deg, #eaf3fd 0%, #ffffff 78%);
        border-color: #d7e4f2;
        box-shadow: 0 8px 22px rgba(23,52,81,.07);
    }
    #whOverlay .wh-modal-box-art {
        height: 182px;
        background: radial-gradient(circle at 50% 55%, #fff 0, rgba(219,234,254,.35) 68%, transparent 100%);
    }
    #whOverlay .wh-modal-box-art svg {
        max-width: 225px;
        height: 180px;
        filter: drop-shadow(0 9px 9px rgba(70,86,105,.12));
    }
    #whOverlay .wh-modal-empty-art {
        display: none;
        width: 100%;
        height: 182px;
        align-items: center;
        justify-content: center;
        border-radius: 13px;
        background: linear-gradient(145deg, rgba(255,255,255,.82), rgba(226,232,240,.42));
    }
    #whOverlay .wh-modal-empty-art svg {
        width: 100%;
        max-width: 220px;
        height: 170px;
    }
    #whOverlay .wh-modal-option-a.is-empty .wh-modal-box-art {
        display: none;
    }
    #whOverlay .wh-modal-option-a.is-empty .wh-modal-empty-art {
        display: flex;
    }
    #whOverlay .wh-modal-location-code {
        font-size: 34px;
        margin-top: 9px;
    }
    #whOverlay .wh-modal-status {
        padding: 6px 15px;
        font-size: 11px;
        letter-spacing: .02em;
    }
    #whOverlay .wh-modal-visual-stats {
        margin-top: 14px;
        gap: 7px;
    }
    #whOverlay .wh-modal-visual-stats div {
        padding: 9px 8px;
        border-radius: 9px;
        background: rgba(255,255,255,.9);
        box-shadow: 0 2px 6px rgba(23,52,81,.035);
    }
    #whOverlay .wh-modal-visual-stats span {
        font-size: 9px;
    }
    #whOverlay .wh-modal-visual-stats strong {
        font-size: 12px;
    }
    #whOverlay .wh-modal-content {
        display: flex;
        flex-direction: column;
        gap: 2px;
    }
    #whOverlay .wh-modal-summary {
        grid-template-columns: 1fr 1fr;
        gap: 9px;
        margin-bottom: 11px;
    }
    #whOverlay .wh-summary-stat {
        padding: 12px 14px;
        border-radius: 11px;
        box-shadow: 0 3px 10px rgba(23,52,81,.035);
    }
    #whOverlay .wh-summary-stat span {
        font-size: 10px;
        font-weight: 650;
    }
    #whOverlay .wh-summary-stat strong {
        font-size: 18px;
    }
    #whOverlay .wh-summary-note {
        padding: 10px 13px;
        border-radius: 10px;
        background: linear-gradient(100deg,#edf5ff,#f5f9ff);
    }
    #whOverlay .wh-modal-section {
        padding: 15px;
        border-radius: 14px;
        border-color: #dbe6f1;
        box-shadow: 0 4px 14px rgba(23,52,81,.045);
        margin-bottom: 11px;
    }
    #whOverlay .wh-modal-section-head {
        align-items: center;
        margin-bottom: 12px;
    }
    #whOverlay .wh-modal-section-head h3 {
        font-size: 13px;
        letter-spacing: -.01em;
    }
    #whOverlay .wh-modal-section-head p {
        font-size: 10px;
        line-height: 1.45;
    }
    #whOverlay .wh-section-count {
        padding: 5px 10px;
        border: 1px solid #d7e8fb;
        background: #f0f7ff;
    }
    #whOverlay .wh-empty-state {
        min-height: 118px;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 6px;
        padding: 19px;
        border: 1px dashed #c4d2e1;
        border-radius: 12px;
        background: linear-gradient(135deg,#fbfdff,#f4f8fc);
        color: #64748b;
    }
    #whOverlay .wh-empty-icon {
        display: grid;
        place-items: center;
        width: 36px;
        height: 36px;
        margin-bottom: 2px;
        border-radius: 10px;
        background: #e8f1fb;
        color: #47739f;
    }
    #whOverlay .wh-empty-icon svg {
        width: 21px;
        height: 21px;
        fill: none;
        stroke: currentColor;
        stroke-width: 1.6;
        stroke-linecap: round;
        stroke-linejoin: round;
    }
    #whOverlay .wh-empty-state strong {
        color: #27425e;
        font-size: 12px;
    }
    #whOverlay .wh-empty-state span:last-child {
        font-size: 10px;
        text-align: center;
    }
    #whOverlay .wh-modal-option-a .wh-total-box {
        padding: 12px 14px;
        border-radius: 10px;
        font-size: 12px;
    }
    #whOverlay .wh-admin-section {
        background: linear-gradient(180deg,#fff 0%,#fbfdff 100%);
    }
    #whOverlay .wh-admin-head {
        align-items: center;
        padding-bottom: 11px;
        border-bottom: 1px solid #edf2f7;
        margin-bottom: 11px;
    }
    #whOverlay .wh-admin-head .wh-btn-add {
        white-space: nowrap;
        min-height: 38px;
        border-radius: 9px;
        padding: 8px 13px;
        font-size: 11px;
        box-shadow: 0 3px 9px rgba(37,99,235,.08);
    }
    #whOverlay .wh-edit-card {
        position: relative;
        overflow: hidden;
        margin-top: 11px;
        padding: 15px;
        border: 1px solid #d7e3f0;
        border-radius: 12px;
        background:
            linear-gradient(110deg,rgba(239,246,255,.55),transparent 44%),
            #fff;
        box-shadow: 0 5px 15px rgba(23,52,81,.055), inset 3px 0 0 #3779bd;
    }
    #whOverlay .wh-edit-card::before {
        content: "DATOS DE MERCADERÍA";
        display: block;
        margin: -1px 0 12px;
        color: #68809a;
        font-size: 9px;
        font-weight: 850;
        letter-spacing: .11em;
    }
    #whOverlay .wh-edit-card .wh-partida-header {
        display: flex;
        align-items: center;
        margin-bottom: 12px;
    }
    #whOverlay .wh-edit-card .wh-partida-title {
        color: #173451;
        font-size: 12px;
        font-weight: 850;
    }
    #whOverlay .wh-edit-card .wh-partida-remove {
        border: 1px solid #fee2e2;
        border-radius: 8px;
        padding: 6px 10px;
        font-size: 10px;
        background: #fff7f7;
    }
    #whOverlay .wh-edit-card .m-label {
        margin: 11px 0 5px;
        color: #52657a;
        font-size: 10px;
        font-weight: 800;
    }
    #whOverlay .wh-edit-card .m-select,
    #whOverlay .wh-edit-card .m-input {
        min-height: 41px;
        padding: 10px 12px;
        border: 1px solid #cfdae6;
        border-radius: 9px;
        color: #1f344b;
        font-size: 12px;
        box-shadow: inset 0 1px 2px rgba(15,35,58,.025);
        transition: border-color .15s, box-shadow .15s, background .15s;
    }
    #whOverlay .wh-edit-card .m-select:hover,
    #whOverlay .wh-edit-card .m-input:hover {
        border-color: #9fb6ce;
    }
    #whOverlay .wh-edit-card .m-select:focus,
    #whOverlay .wh-edit-card .m-input:focus {
        outline: none;
        border-color: #3979b9;
        background: #fff;
        box-shadow: 0 0 0 3px rgba(57,121,185,.13);
    }
    #whOverlay .wh-edit-card .wh-stock-note {
        margin-top: 6px;
        padding: 8px 10px;
        border: 1px solid #e1eaf3;
        border-radius: 8px;
        background: #f5f8fc;
        color: #657b91;
        font-size: 10px;
        line-height: 1.45;
    }
    #whOverlay .wh-modal-help {
        margin-top: 10px;
        padding: 10px 12px;
        border-radius: 9px;
        border-color: #dbe7f2;
        background: #f5f9fd;
        font-size: 10px;
        line-height: 1.5;
    }
    #whOverlay .wh-modal-option-a .wh-modal-ft {
        gap: 9px;
        padding: 13px 19px;
        background: rgba(255,255,255,.97);
        box-shadow: 0 -5px 15px rgba(23,52,81,.035);
    }
    #whOverlay .wh-modal-option-a .wh-btn {
        min-height: 41px;
        padding: 9px 16px;
        border-radius: 9px;
        font-size: 11px;
        font-weight: 800;
    }
    #whOverlay .wh-modal-option-a .wh-btn-primary {
        min-width: 150px;
        box-shadow: 0 6px 14px rgba(37,99,235,.18);
    }
    #whOverlay .wh-modal-option-a .wh-btn-danger {
        box-shadow: 0 6px 14px rgba(239,68,68,.12);
    }
    @media(max-width:760px) {
        #whOverlay .wh-modal-option-a .wh-modal-bd {
            grid-template-columns: minmax(0,1fr);
            gap: 11px;
            padding: 12px;
        }
        #whOverlay .wh-modal-visual {
            position: relative;
            display: grid;
            grid-template-columns: 112px minmax(0,1fr);
        }
        #whOverlay .wh-modal-empty-art,
        #whOverlay .wh-modal-box-art {
            grid-row: 1 / 4;
            height: 120px;
        }
        #whOverlay .wh-modal-heading {
            border-left: 0;
            padding-left: 0;
        }
        #whOverlay .wh-modal-brandline {
            gap: 8px;
        }
        #whOverlay .wh-modal-brandcopy {
            min-width: 92px;
        }
        #whOverlay .wh-modal-brandcopy small {
            font-size: 8px;
        }
        #whOverlay .wh-modal-option-a .wh-modal-ft {
            flex-wrap: wrap;
        }
    }
    @media(max-width:520px) {
        #whOverlay .wh-modal-brandline img {
            width: 39px;
            height: 36px;
            padding-right: 6px;
        }
        #whOverlay .wh-modal-brandcopy {
            display: none;
        }
        #whOverlay .wh-modal-heading #mTitle {
            font-size: 14px;
        }
        #whOverlay .wh-modal-summary {
            grid-template-columns: 1fr 1fr;
        }
        #whOverlay .wh-edit-card .wh-partida-grid,
        #whOverlay .wh-edit-card .wh-partida-grid-3 {
            grid-template-columns: 1fr;
            gap: 4px;
        }
    }

</style>

<div class="wh-page">

    {{-- CABECERA --}}

    <div class="wh-head">
        <div>
            <h1>Almacén de Producto Terminado</h1>
            <p>Haz clic en una ubicación para ver su contenido y asignar partidas</p>
            <nav class="wh-map-switch" aria-label="Mapas de almacén">
                <a href="{{ url('/warehouse') }}" class="active" aria-current="page">▣ Almacén de producto terminado</a>
                <a href="{{ url('/warehouse/exterior') }}">▤ Almacén exterior</a>
            </nav>
        </div>

        <div class="wh-head-tools">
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

            <select class="wh-select-sector" id="whSectorFilter" onchange="filterSector(this.value)">
                <option value="all">Todos los sectores</option>
                @foreach($filas as $fila)
                    <option value="{{ $fila }}">Sector {{ $fila }}</option>
                @endforeach
                <option value="R">Sector C (poca rotación)</option>
                <option value="P">Zona de picking</option>
            </select>

            <span class="wh-clock">{{ now()->format('d/m/Y H:i') }}</span>
        </div>
    </div>

    {{-- MENSAJES --}}

    @if(session('success'))
        <div style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:9px;padding:11px 16px;margin-bottom:14px;color:#166534;font-size:13px;font-weight:500;">
            ✅ {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div style="background:#fef2f2;border:1px solid #fecaca;border-radius:9px;padding:11px 16px;margin-bottom:14px;color:#b91c1c;font-size:13px;">
            ❌ {{ session('error') }}
        </div>
    @endif

    {{-- KPIs --}}

    <div class="wh-kpi-grid">

        <div class="wh-kpi">
            <div class="wh-kpi-ico" style="background:#eff6ff;color:#2563eb;">
                <svg viewBox="0 0 24 24"><path d="M21 8l-9-5-9 5v8l9 5 9-5V8z"/><path d="M3 8l9 5 9-5M12 13v8"/></svg>
            </div>
            <div>
                <p class="wh-kpi-label">Ubicaciones</p>
                <p class="wh-kpi-value">{{ $totalSlots }}</p>
            </div>
        </div>

        <div class="wh-kpi">
            <div class="wh-kpi-ico" style="background:#f0fdf4;color:#16a34a;">
                <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M8 12l3 3 5-6"/></svg>
            </div>
            <div>
                <p class="wh-kpi-label">Ocupados</p>
                <p class="wh-kpi-value">{{ $ocupados }}</p>
                <p class="wh-kpi-sub">{{ $pctOcupados }} %</p>
            </div>
        </div>

        <div class="wh-kpi">
            <div class="wh-kpi-ico" style="background:#f1f5f9;color:#64748b;">
                <svg viewBox="0 0 24 24"><rect x="4" y="4" width="7" height="7" rx="1"/><rect x="13" y="4" width="7" height="7" rx="1"/><rect x="4" y="13" width="7" height="7" rx="1"/><rect x="13" y="13" width="7" height="7" rx="1"/></svg>
            </div>
            <div>
                <p class="wh-kpi-label">Libres</p>
                <p class="wh-kpi-value">{{ $libres }}</p>
                <p class="wh-kpi-sub">{{ $pctLibres }} %</p>
            </div>
        </div>

        <div class="wh-kpi">
            <div class="wh-kpi-ico" style="background:#f5f3ff;color:#7c3aed;">
                <svg viewBox="0 0 24 24"><path d="M3 12V4h8l10 10-8 8L3 12z"/><circle cx="7.5" cy="8.5" r="1"/></svg>
            </div>
            <div>
                <p class="wh-kpi-label">Productos distintos</p>
                <p class="wh-kpi-value">{{ $productosDistintos }}</p>
            </div>
        </div>

        <div class="wh-kpi">
            <div class="wh-kpi-ico" style="background:#fef2f2;color:#dc2626;">
                <svg viewBox="0 0 24 24"><path d="M12 3l10 18H2L12 3z"/><path d="M12 10v5M12 18v.01"/></svg>
            </div>
            <div>
                <p class="wh-kpi-label">Alertas</p>
                <p class="wh-kpi-value">{{ $alertas }}</p>
                <p class="wh-kpi-sub">Vencidas o por vencer</p>
            </div>
        </div>

    </div>

    {{-- MAPA + PANEL --}}

    <div class="wh-layout">

        <div class="wh-card wh-map-card">

            @foreach($niveles as $nivel)

                <div class="wh-nivel {{ $nivel === 1 ? 'active' : '' }}" id="nivel{{ $nivel }}">

                    <div class="wh-floor-scroll">
                        <div class="wh-floor">

                            {{-- SECTORES / RACKS --}}

                            <div class="wh-main">

                                @foreach($filas as $fila)

                                    @php
                                        $espaciosFila = $espaciosPorFila[$fila] ?? $espacios;

                                        // A5 existe únicamente en el Nivel 1.
                                        if ($nivel !== 1 && $fila === 'A') {
                                            $espaciosFila = array_values(array_filter(
                                                $espaciosFila,
                                                fn ($espacio) => $espacio !== 5
                                            ));
                                        }
                                    @endphp

                                    <div class="wh-sector" data-sector-key="{{ $fila }}">

                                        <div class="wh-fila-label">
                                            Sector {{ $fila }} · Racks
                                        </div>

                                        <div class="wh-row">

                                        <div class="wh-aux-col">

                                            @if($fila === 'A')
                                                <div class="wh-aux armado">
                                                    <svg viewBox="0 0 24 24"><path d="M21 8l-9-5-9 5v8l9 5 9-5V8z"/><path d="M3 8l9 5 9-5M12 13v8"/></svg>
                                                    <strong>Zona de armado</strong>
                                                    de pedidos<br>Uso temporal
                                                </div>
                                            @else
                                                <div class="wh-aux">
                                                    <svg viewBox="0 0 24 24"><rect x="3" y="9" width="18" height="4" rx="1"/><path d="M6 13v6M18 13v6"/></svg>
                                                    <strong>Mesa de empaque</strong>
                                                    (Encomiendas)
                                                </div>

                                                <div class="wh-aux">
                                                    <svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="12" rx="1.5"/><path d="M8 20h8M12 16v4"/></svg>
                                                    <strong>Oficina</strong>
                                                </div>
                                            @endif

                                        </div>

                                        <div class="wh-racks" style="grid-template-columns:{{ ($fila === 'A' && $nivel === 1) ? 'repeat(' . (count($espaciosFila) - 1) . ',minmax(0,1fr)) minmax(0,.5fr)' : 'repeat(' . count($espaciosFila) . ',minmax(0,1fr))' }};">

                                            @foreach($espaciosFila as $espacio)

                                                @php
                                                    $eLabel = $fila . $espacio;
                                                    $slotsEspacio = $slotsPorEspacio[$eLabel] ?? $slots;
                                                @endphp

                                                @if(in_array($fila, ['A', 'B'], true))
                                                    {{-- Una pallet física por rack: se agrupan visualmente sus antiguas subdivisiones.
                                                         No se borran ubicaciones ni existencias; se leen todas sus partidas juntas. --}}
                                                    @php
                                                        $palletCells = collect($slotsEspacio)
                                                            ->map(fn ($slot) => $racks->get("{$nivel}-{$fila}-{$espacio}-{$slot}"))
                                                            ->filter()
                                                            ->values();

                                                        $cell = $palletCells->first(fn ($location) => (int) $location->slot === 1)
                                                            ?? $palletCells->first();

                                                        $partidas = $palletCells
                                                            ->flatMap(fn ($location) => $location->existencias)
                                                            ->values();

                                                        $partidasVisibles = $partidas->filter(fn ($item) => (float) $item->cantidad > 0.000001);
                                                        $ocupada = $partidasVisibles->isNotEmpty();
                                                        $estado = $estadoDe($partidas);
                                                        $cantidadTotal = $partidasVisibles->sum('cantidad');
                                                        $etiq = $ocupada
                                                            ? $partidasVisibles->count() . ' partidas · ' . number_format((float) $cantidadTotal, 2) . ' u.'
                                                            : '— libre';
                                                        $cid = $cell ? $cell->id : '';
                                                        $skus = $partidasVisibles->pluck('product.sku')->filter()->unique()->values();
                                                    @endphp

                                                    <div
                                                        class="rack-block pallet-single {{ count($slotsEspacio) < count($slots) ? 'rack-mini' : '' }}"
                                                    >
                                                        <div class="rack-header">{{ $eLabel }}</div>
                                                        <div class="rack-slots">
                                                            <div
                                                                class="wh-slot {{ $estado }}"
                                                                id="pallet-{{ $nivel }}-{{ $fila }}-{{ $espacio }}"
                                                                data-id="{{ $cid }}"
                                                                data-label="Nivel {{ $nivel }} · {{ $eLabel }}"
                                                                data-sector="Sector {{ $fila }}"
                                                                data-nivel="{{ $nivel }}"
                                                                data-estado="{{ $estado }}"
                                                                data-partidas="{{ $mapPartidas($partidas) }}"
                                                                title="{{ $eLabel }} · Ubicación — {{ $etiq }}"
                                                                aria-label="{{ $eLabel }} · {{ $estado }} · {{ $etiq }}"
                                                                onclick="selectSlot(this)"
                                                            >
                                                                @if($ocupada)
                                                                    <span class="ssku">{{ $skus->take(2)->implode(' · ') }}@if($skus->count() > 2) · +{{ $skus->count() - 2 }}@endif</span>
                                                                    <span class="sq">{{ number_format((float) $cantidadTotal, 0) }} u.</span>
                                                                    <span style="font-size:9px;font-weight:600;opacity:.78;">{{ $partidasVisibles->count() }} partidas</span>
                                                                @else
                                                                    <span class="sq">Libre</span>
                                                                    <span style="font-size:9px;opacity:.7;">Asignar mercadería</span>
                                                                @endif
                                                            </div>
                                                        </div>
                                                    </div>
                                                @else
                                                    {{-- Sector C y cualquier otro tipo de ubicación mantienen sus subdivisiones originales. --}}
                                                    <div class="rack-block {{ count($slotsEspacio) < count($slots) ? 'rack-mini' : '' }}">
                                                        <div class="rack-header">{{ $eLabel }}</div>
                                                        <div class="rack-slots">
                                                            @foreach($slotsEspacio as $slot)
                                                                @php
                                                                    $cell = $racks->get("{$nivel}-{$fila}-{$espacio}-{$slot}");
                                                                    $partidas = $cell ? $cell->existencias : collect();
                                                                    $ocupada = $partidas->contains(fn ($item) => (float) $item->cantidad > 0);
                                                                    $estado = $estadoDe($partidas);
                                                                    $cantidadTotal = $partidas->sum('cantidad');
                                                                    $etiq = $ocupada
                                                                        ? $partidas->filter(fn ($item) => (float) $item->cantidad > 0.000001)->count() . ' partidas · ' . number_format((float) $cantidadTotal, 2) . ' u.'
                                                                        : '— libre';
                                                                    $cid = $cell ? $cell->id : '';
                                                                @endphp
                                                                <div
                                                                    class="wh-slot {{ $estado }}"
                                                                    id="slot-{{ $cid }}"
                                                                    data-id="{{ $cid }}"
                                                                    data-label="Nivel {{ $nivel }} · Esp. {{ $eLabel }} · Slot {{ $slot }}"
                                                                    data-sector="Sector {{ $fila }}"
                                                                    data-nivel="{{ $nivel }}"
                                                                    data-estado="{{ $estado }}"
                                                                    data-partidas="{{ $mapPartidas($partidas) }}"
                                                                    title="{{ $eLabel }} · Slot {{ $slot }} — {{ $etiq }}"
                                                                    onclick="selectSlot(this)"
                                                                >
                                                                    <span class="sn">{{ $slot }}</span>
                                                                    @if($ocupada)
                                                                        <span class="ssku">{{ $partidas->pluck('product.sku')->filter()->unique()->implode(' · ') }}</span>
                                                                    @endif
                                                                    <span class="sq">{{ $ocupada ? number_format((float) $cantidadTotal, 0) : '' }}</span>
                                                                </div>
                                                            @endforeach
                                                        </div>
                                                    </div>
                                                @endif

                                            @endforeach

                                        </div>

                                        </div>{{-- /wh-row --}}
                                    </div>

                                    @if(!$loop->last)
                                        <div class="wh-pasillo">
                                            <span class="arrow">←</span>
                                            Pasillo principal
                                            <span class="arrow">→</span>
                                        </div>
                                    @endif

                                @endforeach

                            </div>

                            {{-- COLUMNA DERECHA: SECTOR C (POCA ROTACIÓN) + ZONA DE PICKING --}}

                            @php
                                $totalRot = $rotacionPorNivel[$nivel];
                            @endphp

                            <div class="wh-side">

                                <div class="zona-rot zona-c" data-sector-key="R">

                                    <div class="zona-rot-title">
                                        Sector C
                                        <small>Poca rotación · Nivel {{ $nivel }} · {{ $totalRot }} espacios</small>
                                    </div>

                                    <div class="zona-rot-grid">

                                        @for($rSlot = 1; $rSlot <= $totalRot; $rSlot++)

                                            @php
                                                $rCell = $rotacion->get("{$nivel}-{$rSlot}");

                                                $rPartidas = $rCell
                                                    ? $rCell->existencias
                                                    : collect();

                                                $rOcupada = $rPartidas->contains(fn ($item) => (float) $item->cantidad > 0);

                                                $rEstado = $estadoDe($rPartidas);

                                                $rCantidad = $rPartidas->sum('cantidad');
                                            @endphp

                                            <div
                                                class="wh-slot zona-slot {{ $rEstado }}"
                                                data-id="{{ $rCell ? $rCell->id : '' }}"
                                                data-label="Rotación N{{ $nivel }} · Espacio {{ $rSlot }}"
                                                data-sector="Sector C · Poca rotación"
                                                data-nivel="{{ $nivel }}"
                                                data-estado="{{ $rEstado }}"
                                                data-partidas="{{ $mapPartidas($rPartidas) }}"
                                                title="ZR{{ $rSlot }} — {{ $rOcupada ? number_format((float)$rCantidad, 0) . ' u.' : 'libre' }}"
                                                onclick="selectSlot(this)"
                                            >
                                                <span class="sn">ZR{{ $rSlot }}</span>
                                                @if($rOcupada)
                                                    <span class="ssku">{{ $rPartidas->pluck('product.sku')->filter()->unique()->implode(' · ') }}</span>
                                                @endif
                                                <span class="sq">{{ $rOcupada ? number_format((float)$rCantidad, 0) : '' }}</span>
                                            </div>

                                        @endfor

                                    </div>
                                </div>

                                @if($nivel === 1)
                                    @php
                                        $pickingPartidas = $picking ? $picking->existencias : collect();
                                        $pickingOcupada = $pickingPartidas->contains(fn ($item) => (float) $item->cantidad > 0);
                                        $pickingEstado = $estadoDe($pickingPartidas);
                                        $pickingCantidad = $pickingPartidas->sum('cantidad');
                                    @endphp

                                    <div
                                        class="zona-picking wh-slot {{ $pickingEstado }}"
                                        id="slot-picking-{{ $picking?->id }}"
                                        data-id="{{ $picking?->id ?? '' }}"
                                        data-label="Zona de picking · Almacenamiento libre"
                                        data-sector="Zona de picking"
                                        data-nivel="General"
                                        data-estado="{{ $pickingEstado }}"
                                        data-partidas="{{ $mapPartidas($pickingPartidas) }}"
                                        title="Zona de picking — {{ $pickingOcupada ? number_format((float)$pickingCantidad, 2) . ' u.' : 'libre' }}"
                                        role="button"
                                        tabindex="0"
                                        onclick="selectSlot(this)"
                                        onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();selectSlot(this);}"
                                    >
                                        <svg viewBox="0 0 24 24"><path d="M21 8l-9-5-9 5v8l9 5 9-5V8z"/><path d="M3 8l9 5 9-5M12 13v8"/></svg>
                                        <strong>Zona de picking</strong>
                                        <span class="picking-qty">{{ $pickingOcupada ? number_format((float)$pickingCantidad, 2) . ' u.' : 'Libre para almacenar' }}</span>
                                        <small>Almacenamiento libre · Clic para administrar</small>
                                    </div>
                                @endif

                            </div>

                        </div>
                    </div>

                </div>

            @endforeach

            {{-- LEYENDA --}}

            <div class="wh-legend">

                <div class="leg-item">
                    <div class="leg-dot" style="background:#dcfce7;border:1px solid #86efac;"></div>
                    Ocupada
                </div>

                <div class="leg-item">
                    <div class="leg-dot" style="background:#fef3c7;border:1px solid #fcd34d;"></div>
                    Por vencer (≤ {{ $diasAlerta }} días)
                </div>

                <div class="leg-item">
                    <div class="leg-dot" style="background:#fee2e2;border:1px solid #fca5a5;"></div>
                    Vencida
                </div>

                <div class="leg-item">
                    <div class="leg-dot" style="background:#f8fafc;border:1px dashed #cbd5e1;"></div>
                    Libre
                </div>

                <div class="leg-item">
                    <div class="leg-dot" style="background:#fff8ef;border:1px solid #fdba74;"></div>
                    Zona de picking
                </div>

            </div>

        </div>

        {{-- PANEL LATERAL --}}

        <aside class="wh-card wh-panel" id="whPanel">

            <div class="wh-panel-brand">
                <img
                    src="{{ asset('icons/valle-fertil-logo-transparente.png') }}"
                    alt="Valle Fértil"
                    onerror="this.style.display='none'"
                >
                <div>
                    <strong>VALLE FÉRTIL</strong>
                    <small>DISTAN · PRODUCTO TERMINADO</small>
                </div>
            </div>

            <div class="wh-panel-empty" id="pEmpty">
                <div class="ico">
                    <svg viewBox="0 0 24 24"><path d="M12 21s-7-6.2-7-11a7 7 0 0114 0c0 4.8-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/></svg>
                </div>
                Selecciona una ubicación del mapa<br>para ver los productos que contiene.
            </div>

            <div id="pBody" style="display:none;">

                <div class="wh-panel-pallet-art" aria-hidden="true">
                    <svg viewBox="0 0 220 126" role="img">
                        <defs>
                            <linearGradient id="panelBoxTop" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#f6d7a7"/><stop offset="1" stop-color="#d8a86c"/></linearGradient>
                            <linearGradient id="panelBoxSide" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#c58b50"/><stop offset="1" stop-color="#a96e36"/></linearGradient>
                            <linearGradient id="panelPallet" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#d7a15d"/><stop offset="1" stop-color="#9b642f"/></linearGradient>
                        </defs>
                        <ellipse cx="110" cy="111" rx="88" ry="9" fill="#1e3a5f" opacity=".09"/>
                        <g stroke="#94612f" stroke-width="1.2" stroke-linejoin="round">
                            <path d="M29 91 110 110 191 91 110 72Z" fill="#edc17e"/>
                            <path d="M29 91v10l81 19v-10Z" fill="url(#panelPallet)"/>
                            <path d="M110 110v10l81-19V91Z" fill="#a66d36"/>
                            <path d="M48 100 63 103v10l-15-4Z" fill="#e7b66f"/>
                            <path d="M91 110 106 114v10l-15-4Z" fill="#e7b66f"/>
                            <path d="M137 108 152 104v10l-15 4Z" fill="#e7b66f"/>
                            <path d="M29 91 110 72 191 91" fill="none" stroke="#f5d9ad" stroke-width="3" opacity=".8"/>
                            <path d="M52 77 110 91 168 77 110 63Z" fill="url(#panelBoxTop)"/>
                            <path d="M52 77v28l58 14V91Z" fill="#d7a36a"/>
                            <path d="M110 91v28l58-14V77Z" fill="url(#panelBoxSide)"/>
                            <path d="M83 50 110 57 137 50 110 43Z" fill="#f6dfb8"/>
                            <path d="M83 50v27l27 7V57Z" fill="#dfb47e"/>
                            <path d="M110 57v27l27-7V50Z" fill="#bd854e"/>
                            <path d="M96 45 110 49 124 45 110 41Z" fill="#fff0d4" opacity=".9"/>
                        </g>
                        <g fill="#fff7e8" opacity=".82"><path d="M105 67h10v13h-10z"/><path d="M102 96h16v9h-16z"/></g>
                    </svg>
                </div>

                <div class="wh-panel-head">
                    <div>
                        <p class="wh-panel-title" id="pTitle"></p>
                        <span class="wh-badge" id="pBadge"></span>
                    </div>

                    <button type="button" class="wh-x" onclick="closePanel()" aria-label="Cerrar panel">✕</button>
                </div>

                <div class="wh-meta">
                    <div><span>Sector</span><strong id="pSector">—</strong></div>
                    <div><span>Nivel</span><strong id="pNivel">—</strong></div>
                    <div><span>Partidas</span><strong id="pCount">0</strong></div>
                    <div><span>Cantidad</span><strong id="pQty">0 u.</strong></div>
                </div>

                <div class="wh-panel-sec">
                    <span>Productos</span>
                    <span style="font-size:11px;font-weight:500;color:var(--wh-muted);" id="pProdCount"></span>
                </div>

                <div class="wh-prod-list" id="pList"></div>

                <div class="wh-panel-total">
                    <span>Total en la ubicación</span>
                    <strong id="pTotal">0.00 u.</strong>
                </div>

                <button type="button" class="wh-panel-cta" id="pCta" onclick="openSelected()">
                    Ver detalle
                </button>

            </div>

        </aside>

    </div>
</div>

{{-- MODAL DE UBICACIÓN --}}

<div class="wh-overlay" id="whOverlay" onclick="closeOnOverlay(event)">

    <div class="wh-modal wh-modal-option-a">

        <div class="wh-modal-hd">
            <div class="wh-modal-brandline">
                <img src="{{ asset('icons/valle-fertil-logo-transparente.png') }}" alt="Valle Fértil" onerror="this.style.display='none'">
                <div class="wh-modal-brandcopy">
                    <strong>VALLE FÉRTIL</strong>
                    <small>DISTAN · PRODUCTO TERMINADO</small>
                </div>
                <div class="wh-modal-heading">
                    <p id="mTitle"></p>
                    <p id="mSub"></p>
                </div>
            </div>
            <button type="button" class="wh-modal-close" onclick="closeModal()" aria-label="Cerrar ventana">✕</button>
        </div>

        <div class="wh-modal-bd wh-modal-layout">
            <aside class="wh-modal-visual">
                <div class="wh-modal-box-art" aria-hidden="true">
                    <svg viewBox="0 0 250 220">
                        <defs>
                            <linearGradient id="modalBoxTopA" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#f9e2bd"/><stop offset="1" stop-color="#d8a66c"/></linearGradient>
                            <linearGradient id="modalBoxLeftA" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#e0b57d"/><stop offset="1" stop-color="#c28c53"/></linearGradient>
                            <linearGradient id="modalBoxRightA" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#c89159"/><stop offset="1" stop-color="#9f6a3d"/></linearGradient>
                            <linearGradient id="modalPalletA" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#d8a361"/><stop offset="1" stop-color="#98612f"/></linearGradient>
                        </defs>
                        <ellipse cx="125" cy="201" rx="102" ry="12" fill="#193a60" opacity=".10"/>
                        <g stroke="#94612f" stroke-width="1.4" stroke-linejoin="round">
                            <path d="M28 162 125 190 222 162 125 134Z" fill="#efc785"/>
                            <path d="M28 162v15l97 29v-16Z" fill="url(#modalPalletA)"/>
                            <path d="M125 190v16l97-29v-15Z" fill="#9b6534"/>
                            <path d="M52 181 70 186v13l-18-5Z" fill="#edbd7c"/>
                            <path d="M111 198 129 203v13l-18-5Z" fill="#edbd7c"/>
                            <path d="M181 183 199 178v13l-18 5Z" fill="#edbd7c"/>
                            <path d="M56 130 125 150 194 130 125 110Z" fill="url(#modalBoxTopA)"/>
                            <path d="M56 130v35l69 20v-35Z" fill="url(#modalBoxLeftA)"/>
                            <path d="M125 150v35l69-20v-35Z" fill="url(#modalBoxRightA)"/>
                            <path d="M84 93 125 105 166 93 125 81Z" fill="#f5d9ad"/>
                            <path d="M84 93v34l41 12v-34Z" fill="#dcb07a"/>
                            <path d="M125 105v34l41-12V93Z" fill="#b77d49"/>
                            <path d="M104 56 125 62 146 56 125 50Z" fill="#fff0d5"/>
                            <path d="M104 56v27l21 6V62Z" fill="#e4bd8d"/>
                            <path d="M125 62v27l21-6V56Z" fill="#bc8652"/>
                        </g>
                        <g fill="#fff6e8" opacity=".78"><path d="M118 98h14v13h-14z"/><path d="M117 144h16v17h-16z"/></g>
                        <g fill="#fff" opacity=".45"><path d="m67 132 53 15v5l-53-15z"/><path d="m132 151 53-15v5l-53 15z"/></g>
                    </svg>
                </div>
                <div class="wh-modal-empty-art" aria-hidden="true">
                    <svg viewBox="0 0 250 180">
                        <defs>
                            <linearGradient id="emptyPalletTopA" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0" stop-color="#eef3f8"/>
                                <stop offset="1" stop-color="#d9e2ec"/>
                            </linearGradient>
                            <linearGradient id="emptyPalletSideA" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0" stop-color="#9aaabd"/>
                                <stop offset="1" stop-color="#71849a"/>
                            </linearGradient>
                        </defs>
                        <ellipse cx="125" cy="150" rx="94" ry="12" fill="#1e3a5f" opacity=".08"/>
                        <g stroke="#71849a" stroke-width="2" stroke-linejoin="round">
                            <path d="M28 112 125 140 222 112 125 84Z" fill="url(#emptyPalletTopA)"/>
                            <path d="M28 112v17l97 28v-17Z" fill="url(#emptyPalletSideA)"/>
                            <path d="M125 140v17l97-28v-17Z" fill="#667b91"/>
                            <path d="M51 132 70 137v15l-19-5Z" fill="#dce5ee"/>
                            <path d="M114 150 133 155v15l-19-5Z" fill="#dce5ee"/>
                            <path d="M181 136 200 131v15l-19 5Z" fill="#dce5ee"/>
                            <path d="M48 102 125 124 202 102" fill="none" stroke="#fff" stroke-width="3" opacity=".9"/>
                        </g>
                        <g fill="none" stroke="#9aabba" stroke-width="2" stroke-dasharray="5 5" opacity=".7">
                            <path d="M66 72h118"/>
                            <path d="M84 58h82"/>
                        </g>
                        <text x="125" y="42" text-anchor="middle" fill="#8091a4" font-size="12" font-weight="700" letter-spacing="1">UBICACIÓN LIBRE</text>
                    </svg>
                </div>
                <div class="wh-modal-location-code" id="mVisualTitle">B4</div>
                <span class="wh-modal-status" id="mVisualStatus">Ocupada</span>
                <div class="wh-modal-visual-stats">
                    <div><span>Sector</span><strong id="mVisualSector">—</strong></div>
                    <div><span>Nivel</span><strong id="mVisualLevel">—</strong></div>
                    <div><span>Partidas</span><strong id="mVisualCount">0</strong></div>
                    <div><span>Cantidad total</span><strong id="mVisualQty">0.00 u.</strong></div>
                </div>
                <div class="wh-modal-visual-foot">Ubicación física · Inventario por lote</div>
            </aside>

            <div class="wh-modal-content">
                <div class="wh-modal-summary">
                    <div class="wh-summary-stat"><span>Partidas registradas</span><strong id="iPartidas">0</strong></div>
                    <div class="wh-summary-stat"><span>Cantidad ubicada</span><strong id="iCantidad">0.00 u.</strong></div>
                    <div class="wh-summary-note"><span>Stock global</span><strong>No se modifica al asignar ubicaciones</strong></div>
                </div>

                <section class="wh-modal-section">
                    <div class="wh-modal-section-head">
                        <div>
                            <h3>Productos en esta ubicación</h3>
                            <p>Producto, SKU, lote, vencimiento y cantidad</p>
                        </div>
                        <span class="wh-section-count" id="mSectionCount">0 partidas</span>
                    </div>
                    <div id="mPartidasContainer"></div>
                    <div class="wh-total-box">
                        <span>Total de unidades en la ubicación</span>
                        <strong id="mTotalCantidad">0.00 u.</strong>
                    </div>
                </section>

                @if($role == 'admin')
                    <section class="wh-modal-section wh-admin-section">
                        <div class="wh-modal-section-head wh-admin-head">
                            <div>
                                <h3>Mercadería de la ubicación</h3>
                                <p>Registra productos terminados, cantidades, lotes y fechas de vencimiento.</p>
                            </div>
                            <button type="button" class="wh-btn wh-btn-add" onclick="addPartida()">＋ Agregar mercadería</button>
                        </div>
                        <div id="mFormPartidas"></div>
                        <div class="wh-stock-note wh-modal-help">
                            La cantidad asignada no puede superar el stock global disponible del producto. Asignar o trasladar partidas no incrementa ni descuenta el stock global.
                        </div>
                    </section>
                @endif
            </div>
        </div>

        <div class="wh-modal-ft">
            <button type="button" class="wh-btn wh-btn-ghost" onclick="closeModal()">Cerrar</button>
            <button type="button" class="wh-btn wh-btn-danger" id="mBtnClear" onclick="clearSlot()" style="display:none;">🗑 Vaciar ubicación</button>
            @if($role == 'admin')
                <button type="button" class="wh-btn wh-btn-primary" id="mBtnSave" onclick="saveSlot(event)">💾 Guardar cambios</button>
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
function getCsrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
}

let currentEl = null;
let selectedEl = null;
let partidaCounter = 0;

const IS_ADMIN = @json($role == 'admin');
const DIAS_ALERTA = @json($diasAlerta);

/* ---------- Niveles y filtro de sector ---------- */

function showNivel(n, el) {
    document.querySelectorAll('.wh-nivel').forEach(d => {
        d.classList.remove('active');
    });

    document.querySelectorAll('.wh-tab').forEach(t => {
        t.classList.remove('active');
    });

    document.getElementById('nivel' + n).classList.add('active');

    el.classList.add('active');

    closePanel();
}

function filterSector(value) {
    document.querySelectorAll('[data-sector-key]').forEach(node => {
        const oculto = value !== 'all' && node.dataset.sectorKey !== value;
        node.classList.toggle('dim', oculto);
    });
}

/* ---------- Panel lateral ---------- */

function venceInfo(fecha) {
    if (!fecha) return { estado: 'ok', texto: 'Sin vencimiento' };

    const f = new Date(fecha + 'T00:00:00');
    const hoy = new Date();
    hoy.setHours(0, 0, 0, 0);

    const dias = Math.round((f - hoy) / 86400000);

    if (dias < 0) return { estado: 'crit', texto: formatDate(fecha) };
    if (dias <= DIAS_ALERTA) return { estado: 'warn', texto: formatDate(fecha) };

    return { estado: 'ok', texto: formatDate(fecha) };
}

function selectSlot(el) {
    if (selectedEl) {
        selectedEl.classList.remove('selected');
    }

    selectedEl = el;
    el.classList.add('selected');

    renderPanel(el);
}

function renderPanel(el) {
    let partidas = [];

    try {
        partidas = JSON.parse(el.dataset.partidas || '[]');
    } catch (e) {
        console.error('No se pudieron leer las partidas:', e);
    }

    const estado = el.dataset.estado || 'empty';

    const badges = {
        ok: 'Ocupada',
        warn: 'Por vencer',
        crit: 'Vencida',
        empty: 'Libre'
    };

    const cantidadTotal = partidas.reduce((total, p) => total + Number(p.cantidad || 0), 0);

    document.getElementById('pTitle').textContent = el.dataset.label || 'Ubicación';

    const badge = document.getElementById('pBadge');
    badge.className = 'wh-badge ' + estado;
    badge.textContent = badges[estado] || 'Libre';

    document.getElementById('pSector').textContent = el.dataset.sector || '—';
    document.getElementById('pNivel').textContent = el.dataset.nivel || '—';
    document.getElementById('pCount').textContent = partidas.length;
    document.getElementById('pQty').textContent = cantidadTotal.toFixed(2) + ' u.';
    document.getElementById('pTotal').textContent = cantidadTotal.toFixed(2) + ' u.';
    document.getElementById('pProdCount').textContent = partidas.length ? '(' + partidas.length + ')' : '';

    const list = document.getElementById('pList');

    if (!partidas.length) {
        list.innerHTML = `
            <div class="wh-empty-list">
                Esta ubicación está libre.
            </div>
        `;
    } else {
        list.innerHTML = partidas.map(p => {
            const v = venceInfo(p.fecha_vencimiento);
            const cls = v.estado === 'ok' ? '' : 'vc-' + v.estado;

            return `
                <div class="wh-prod">
                    <span class="d ${v.estado}"></span>
                    <div class="wh-prod-body">
                        <div class="n">${escapeHtml(p.product_nombre || 'Producto no disponible')}</div>
                        <div class="sku-chip">SKU&nbsp; ${escapeHtml(p.product_sku || '—')}</div>
                        <div class="l">Lote: <b>${escapeHtml(p.lote || '—')}</b></div>
                        <div class="l">
                            Cant.: <b>${Number(p.cantidad || 0).toFixed(2)} u.</b> &nbsp;·&nbsp;
                            Vence: <span class="${cls}">${escapeHtml(v.texto)}</span>
                        </div>
                    </div>
                </div>
            `;
        }).join('');
    }

    const cta = document.getElementById('pCta');
    const sinId = !el.dataset.id;

    cta.disabled = sinId;
    cta.textContent = sinId
        ? 'Ubicación no registrada'
        : (IS_ADMIN ? 'Asignar mercadería' : 'Ver detalle');

    document.getElementById('pEmpty').style.display = 'none';
    document.getElementById('pBody').style.display = 'block';
}

function closePanel() {
    if (selectedEl) {
        selectedEl.classList.remove('selected');
        selectedEl = null;
    }

    document.getElementById('pBody').style.display = 'none';
    document.getElementById('pEmpty').style.display = 'block';
}

function openSelected() {
    if (selectedEl) {
        openModal(selectedEl);
    }
}

/* ---------- Modal de ubicación ---------- */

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

    const locationLabel = el.dataset.label || 'Ubicación';
    const locationCode = (el.querySelector('.rack-header')?.textContent || locationLabel.split('·').pop() || locationLabel).trim();
    const locationState = el.dataset.estado || 'empty';
    const locationStateLabels = { ok: 'Ocupada', warn: 'Por vencer', crit: 'Vencida', empty: 'Libre' };
    const modalWindow = document.querySelector('#whOverlay .wh-modal-option-a');
    if (modalWindow) modalWindow.classList.toggle('is-empty', partidas.length === 0);

    document.getElementById('mTitle').textContent = locationLabel;
    document.getElementById('mVisualTitle').textContent = locationCode;
    document.getElementById('mVisualStatus').textContent = locationStateLabels[locationState] || 'Libre';
    document.getElementById('mVisualStatus').className = 'wh-modal-status ' + locationState;
    document.getElementById('mVisualSector').textContent = (el.dataset.sector || '—').replace('Sector ', '');
    document.getElementById('mVisualLevel').textContent = el.dataset.nivel || '—';
    document.getElementById('mVisualCount').textContent = partidas.length;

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
    document.getElementById('mVisualQty').textContent = cantidadTotal.toFixed(2) + ' u.';
    document.getElementById('mSectionCount').textContent = partidas.length + (partidas.length === 1 ? ' partida' : ' partidas');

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
            <div class="wh-empty-list wh-empty-state">
                <span class="wh-empty-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="M3 8.5 12 4l9 4.5-9 4.5-9-4.5Z"/><path d="M3 8.5V17l9 4 9-4V8.5M12 13v8"/></svg>
                </span>
                <strong>Esta ubicación está disponible</strong>
                <span>Agrega mercadería para registrar productos, lotes y vencimientos.</span>
            </div>
        `;
        return;
    }

    container.innerHTML = partidas.map((p, index) => {
        const cantidad = Number(p.cantidad || 0).toFixed(2);

        return `
            <article class="wh-existing-product">
                <div class="wh-existing-head">
                    <div class="wh-existing-title-wrap">
                        <span class="wh-existing-index">${String(index + 1).padStart(2, '0')}</span>
                        <div class="wh-existing-name">${escapeHtml(p.product_nombre || 'Producto no disponible')}</div>
                    </div>
                    <span class="wh-existing-qty">${cantidad} u.</span>
                </div>
                <div class="wh-existing-data">
                    <div class="wh-existing-sku"><small>SKU</small><strong>${escapeHtml(p.product_sku || '—')}</strong></div>
                    <div class="wh-existing-meta"><small>Lote</small><strong>${escapeHtml(p.lote || '—')}</strong></div>
                    <div class="wh-existing-meta"><small>Vencimiento</small><strong>${escapeHtml(formatDate(p.fecha_vencimiento))}</strong></div>
                </div>
            </article>
        `;
    }).join('');
}

function addPartida(data = null) {
    if (!IS_ADMIN) return;

    const container = document.getElementById('mFormPartidas');

    const id = ++partidaCounter;

    const options = document.getElementById('productOptionsTemplate').innerHTML;

    const html = `
        <div class="wh-partida wh-edit-card" id="partida-${id}">

            <input type="hidden" class="partida-stock-id" value="${data?.warehouse_stock_id ?? ''}">

            <div class="wh-partida-header">
                <span class="wh-partida-title">
                    Nueva asignación
                </span>

                <button
                    type="button"
                    class="wh-partida-remove"
                    onclick="removePartida(${id})"
                >
                    ✕ Quitar de esta ubicación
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
        card.querySelector('.partida-stock-id').value =
            data.warehouse_stock_id || '';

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

        // Una partida ya guardada conserva su producto original por trazabilidad.
        // Para moverla a otra ubicación, se quita aquí, se guarda PICKING y luego
        // se agrega como una partida nueva desde la ubicación de destino.
        const stockId = card.querySelector('.partida-stock-id').value;
        if (stockId) {
            const productSelect = card.querySelector('.partida-product');
            productSelect.disabled = true;
            const note = card.querySelector('.wh-stock-note');
            note.textContent = 'Partida histórica protegida. Para moverla: pulsa Quitar, guarda esta ubicación y luego asígnala desde la ubicación de destino.';
        }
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

async function saveSlot(event) {
    event?.preventDefault();
    event?.stopPropagation();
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
            warehouse_stock_id: Number(card.querySelector('.partida-stock-id').value || 0) || null,
            product_id: Number(productId),
            cantidad: Number(cantidad),
            lote: lote,
            fecha_vencimiento: fecha || null,
            observaciones: observaciones || null
        });
    }

    // Una lista vacía es válida: el servidor quitará las partidas libres y
    // trasladará a PICKING los saldos que deban conservarse por trazabilidad.
    const button = document.getElementById('mBtnSave');
    if (!partidas.length && !confirm('No queda ninguna partida en el formulario. Las unidades libres se liberarán de esta ubicación; las reservas activas se conservarán. ¿Deseas continuar?')) {
        return;
    }

    button.disabled = true;
    button.textContent = 'Guardando...';

    try {
        const response = await fetch(`/warehouse/${id}/assign`, {
            method: 'POST',

            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': getCsrfToken(),
                'X-Requested-With': 'XMLHttpRequest'
            },

            body: JSON.stringify({
                partidas: partidas
            })
        });

        const contentType = response.headers.get('content-type') || '';
        const data = contentType.includes('application/json')
            ? await response.json()
            : {};

        if (response.status === 419) {
            showToast('❌ La sesión o el token de seguridad venció. Recarga el mapa, inicia sesión si te lo solicita y vuelve a guardar.');
            return;
        }

        if (response.status === 405) {
            showToast('❌ El guardado debe enviarse mediante POST. No abras /warehouse/' + id + '/assign directamente.');
            return;
        }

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

async function clearSlot() {
    if (!IS_ADMIN) return;

    const id = currentEl?.dataset?.id;

    if (!id) {
        showToast('❌ Ubicación sin ID.');
        return;
    }

    const partidas = getPartidasActuales();
    if (!partidas.length) {
        showToast('Esta ubicación no tiene partidas registradas para eliminar.');
        return;
    }

    if (!confirm('¿Deseas vaciar esta pallet/ubicación? Las partidas libres pasarán a PICKING y se conservarán los registros con historial.')) {
        return;
    }

    const button = document.getElementById('mBtnClear');
    button.disabled = true;
    const textoOriginal = button.textContent;
    button.textContent = 'Vaciando...';

    try {
        const response = await fetch(`/warehouse/${id}/clear`, {
            method: 'DELETE',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': CSRF
            }
        });

        if (!response.ok) {
            let message = 'No se pudo vaciar la ubicación.';
            try {
                const data = await response.json();
                message = data.message || message;
            } catch (_) {}
            throw new Error(message);
        }

        // El controlador clear() actual devuelve redirect()->route(),
        // por lo que la respuesta final normalmente es HTML y no JSON.
        showToast('✅ Ubicación vaciada correctamente.');
        closeModal();
        setTimeout(() => location.reload(), 500);
    } catch (error) {
        console.error(error);
        showToast('❌ ' + error.message);
    } finally {
        button.disabled = false;
        button.textContent = textoOriginal;
    }
}

function closeModal() {
    document.getElementById('whOverlay').classList.remove('open');
}

function closeOnOverlay(event) {
    if (event.target.id === 'whOverlay') {
        closeModal();
    }
}

document.addEventListener('keydown', event => {
    if (event.key === 'Escape') {
        closeModal();
    }
});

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
