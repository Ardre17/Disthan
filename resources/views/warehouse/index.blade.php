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
                <p class="wh-kpi-label">Pallets / ubicaciones</p>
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
                                                                data-label="Nivel {{ $nivel }} · Pallet {{ $eLabel }}"
                                                                data-sector="Sector {{ $fila }}"
                                                                data-nivel="{{ $nivel }}"
                                                                data-estado="{{ $estado }}"
                                                                data-partidas="{{ $mapPartidas($partidas) }}"
                                                                title="{{ $eLabel }} · Pallet completa — {{ $etiq }}"
                                                                aria-label="{{ $eLabel }} · {{ $estado }} · {{ $etiq }}"
                                                                onclick="selectSlot(this)"
                                                            >
                                                                <span class="sn">PALLET</span>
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

    <div class="wh-modal">

        <div class="wh-modal-hd">

            <div>
                <p
                    style="font-weight:700;font-size:15px;margin:0;color:#0f172a;"
                    id="mTitle"
                ></p>

                <p
                    style="font-size:12px;color:#64748b;margin:2px 0 0;"
                    id="mSub"
                ></p>
            </div>

            <button
                onclick="closeModal()"
                style="background:none;border:none;font-size:20px;cursor:pointer;color:#64748b;padding:2px 6px;"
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

                <div style="font-size:13px;font-weight:700;color:#0f172a;">
                    Partidas en esta ubicación
                </div>

                <span style="font-size:10px;color:#64748b;">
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
                        <div style="font-size:13px;font-weight:700;color:#0f172a;">
                            Administrar partidas
                        </div>

                        <div style="font-size:11px;color:#64748b;margin-top:3px;">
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
                type="button"
                class="wh-btn wh-btn-ghost"
                onclick="closeModal()"
            >
                Cerrar
            </button>

            <button
                type="button"
                class="wh-btn wh-btn-danger"
                id="mBtnClear"
                onclick="clearSlot()"
                style="display:none;"
            >
                🗑 Vaciar ubicación
            </button>

            @if($role == 'admin')
                <button
                    type="button"
                    class="wh-btn wh-btn-primary"
                    id="mBtnSave"
                    onclick="saveSlot(event)"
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
                    <div>
                        <div class="n">${escapeHtml(p.product_nombre || 'Producto no disponible')}</div>
                        <div class="l">
                            SKU: <b>${escapeHtml(p.product_sku || '—')}</b> &nbsp;·&nbsp; Lote: <b>${escapeHtml(p.lote || '—')}</b>
                        </div>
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
            <div class="wh-partida" style="background:#f8fafc;">
                <div class="wh-partida-header">
                    <span class="wh-partida-title">
                        Partida ${index + 1}
                    </span>
                    <span style="font-size:11px;font-weight:700;color:#166534;">
                        ${cantidad} u.
                    </span>
                </div>

                <div style="font-size:12px;font-weight:600;color:#0f172a;">
                    ${escapeHtml(p.product_nombre || 'Producto no disponible')}
                </div>

                <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin-top:8px;">

                    <div>
                        <div style="font-size:10px;color:#64748b;">SKU</div>
                        <div style="font-size:11px;font-weight:600;">
                            ${escapeHtml(p.product_sku || '—')}
                        </div>
                    </div>

                    <div>
                        <div style="font-size:10px;color:#64748b;">Lote</div>
                        <div style="font-size:11px;font-weight:600;">
                            ${escapeHtml(p.lote || '—')}
                        </div>
                    </div>

                    <div>
                        <div style="font-size:10px;color:#64748b;">Vencimiento</div>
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

            <input type="hidden" class="partida-stock-id" value="${data?.warehouse_stock_id ?? ''}">

            <div class="wh-partida-header">
                <span class="wh-partida-title">
                    Partida nueva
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
