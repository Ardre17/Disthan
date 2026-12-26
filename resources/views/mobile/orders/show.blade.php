<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
    <meta name="theme-color" content="#123d72">
    <title>Armado del pedido | DISTAN</title>
    <style>
        :root{--blue:#1f6bff;--navy:#123d72;--ink:#172b4d;--muted:#718096;--line:#e5ebf3;--bg:#f3f6fb;--green:#168653;--green-bg:#e8f7ef;--amber:#b77909;--amber-bg:#fff5df;--red:#c93636;--red-bg:#fff0f0;--white:#fff}
        *{box-sizing:border-box}html,body{margin:0;max-width:100%;overflow-x:hidden;background:var(--bg);color:var(--ink);font:14px/1.45 Inter,system-ui,-apple-system,"Segoe UI",sans-serif}
        button,input{font:inherit}.nav{max-width:1180px;margin:auto;padding:10px 16px;display:flex;gap:8px}.nav a{flex:1;text-align:center;text-decoration:none;background:#fff;border:1px solid var(--line);border-radius:10px;padding:10px 6px;color:var(--navy);font-weight:750;font-size:12px}.nav a.active{background:var(--navy);color:#fff;border-color:var(--navy)}
        .hero{background:linear-gradient(125deg,#123d72,#1769aa);color:#fff;padding:18px max(16px,calc((100% - 1148px)/2)) 25px}.back{color:#dcecff;text-decoration:none;font-weight:700;font-size:13px}.hero h1{font-size:25px;line-height:1.15;margin:15px 0 5px}.hero-sub{color:#d9e9fb;font-size:13px}.wrap{max-width:1180px;margin:0 auto;padding:16px}.panel{background:#fff;border:1px solid var(--line);border-radius:15px;padding:16px;margin-bottom:14px;box-shadow:0 2px 8px #18324d08}.section-head{display:flex;align-items:center;justify-content:space-between;gap:10px;margin:0 0 13px}.section-head h2{font-size:16px;margin:0}.muted{color:var(--muted)}.small{font-size:12px}.meta-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}.label{display:block;font-size:10px;letter-spacing:.07em;text-transform:uppercase;color:var(--muted);font-weight:800}.value{font-weight:750;margin-top:4px}.badge{display:inline-flex;align-items:center;gap:5px;border-radius:99px;padding:5px 9px;font-size:11px;font-weight:800;background:#eaf1fb;color:#245b91}.badge.green{background:var(--green-bg);color:var(--green)}.badge.amber{background:var(--amber-bg);color:var(--amber)}.badge.red{background:var(--red-bg);color:var(--red)}
        .kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px}.kpi{border:1px solid var(--line);border-radius:12px;padding:12px;background:#fff}.kpi strong{display:block;font-size:23px;line-height:1.1}.kpi span{display:block;color:var(--muted);font-size:11px;margin-top:5px}.overall{margin-top:14px}.progress{height:9px;background:#e9eef5;border-radius:99px;overflow:hidden}.progress>i{display:block;height:100%;background:var(--blue);border-radius:99px}.progress-label{display:flex;justify-content:space-between;font-size:12px;font-weight:750;margin-bottom:6px}
        .scan-row{display:flex;gap:9px}.scan-input{flex:1;min-width:0;border:1.5px solid #8db4ff;border-radius:10px;padding:12px 13px;background:#fff;font-size:15px;outline:none}.scan-input:focus{border-color:var(--blue);box-shadow:0 0 0 3px #1f6bff1c}.btn{border:0;border-radius:10px;padding:11px 14px;background:var(--blue);color:#fff;font-weight:800;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;justify-content:center;gap:7px}.btn.secondary{background:#edf3ff;color:#245b91;border:1px solid #d9e6ff}.btn.ghost{background:#fff;color:var(--ink);border:1px solid var(--line)}.btn:disabled{opacity:.5;cursor:not-allowed}.hint{font-size:11px;color:var(--muted);margin-top:7px}.search{width:100%;margin-top:10px;border:1px solid var(--line);border-radius:9px;padding:10px 12px}
        .product-list{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}.product{border:1px solid var(--line);border-radius:13px;background:#fff;padding:14px;min-width:0;scroll-margin-top:10px}.product.complete{border-color:#bce5ce;background:linear-gradient(0deg,#f5fcf8,#fff 55%)}.product.partial{border-color:#f0d48f}.product.pending{border-color:#efc1c1}.product.selected{outline:2px solid var(--blue);outline-offset:1px}.product-top{display:flex;justify-content:space-between;gap:8px;align-items:flex-start}.product h3{font-size:14px;margin:0 0 4px;line-height:1.3}.code{font:11px ui-monospace,monospace;color:var(--muted)}.stats{display:grid;grid-template-columns:repeat(3,1fr);gap:7px;margin:12px 0}.stat{background:#f4f7fb;border-radius:9px;padding:8px;text-align:center}.stat b{display:block;font-size:17px}.stat span{font-size:10px;color:var(--muted)}.stat.done b{color:var(--green)}.stat.left b{color:var(--amber)}.product .progress{margin:8px 0 12px}.data-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;margin:10px 0}.data-cell{font-size:11px;min-width:0}.data-cell b{display:block;font-size:12px;overflow-wrap:anywhere;margin-top:2px}.actions{display:flex;gap:7px;flex-wrap:wrap;margin-top:10px}.actions .btn{flex:1}.entry{display:flex;gap:8px;align-items:end;margin-top:12px;padding-top:12px;border-top:1px solid var(--line)}.entry label{flex:1;font-size:11px;color:var(--muted);font-weight:750}.entry input{display:block;width:100%;margin-top:5px;border:1px solid #d7e0ec;border-radius:9px;padding:11px;font-size:16px;font-weight:750;color:var(--ink)}.responsible{font-size:11px;color:var(--muted);margin-top:8px}.warning{border-radius:9px;padding:9px 10px;font-size:11px;line-height:1.4;margin-top:10px}.warning.amber{background:var(--amber-bg);color:#805809}.warning.red{background:var(--red-bg);color:#9e2929}.warning.green{background:var(--green-bg);color:#17663f}.history{margin-top:10px;border-top:1px dashed var(--line);padding-top:9px}.history summary{font-size:11px;font-weight:800;color:#315d8b;cursor:pointer}.history-list{margin-top:7px;display:grid;gap:6px}.history-row{display:flex;justify-content:space-between;gap:8px;font-size:11px;background:#f7f9fc;padding:7px 9px;border-radius:8px}.empty{padding:24px;text-align:center;color:var(--muted);border:1px dashed var(--line);border-radius:10px}.flash{padding:12px 14px;border-radius:11px;margin-bottom:12px;font-weight:650}.flash.ok{background:var(--green-bg);color:var(--green)}.flash.error{background:var(--red-bg);color:var(--red)}
        .alert-modal{display:none;position:fixed;inset:0;z-index:1300;background:#0b1d35c9;align-items:center;justify-content:center;padding:16px}
        .alert-modal.show{display:flex}.alert-dialog{width:min(100%,440px);background:#fff;border-radius:16px;padding:22px;text-align:center;box-shadow:0 20px 55px #0005}
        .alert-dialog h3{margin:0 0 9px;font-size:20px;color:#9e2929}.alert-dialog p{font-size:13px;line-height:1.5;color:#334155;margin:8px 0}
        .alert-dialog .alert-detail{background:#fff5df;border:1px solid #f0d48f;border-radius:10px;padding:11px;color:#805809;font-weight:750}
        .oct-images{display:flex;justify-content:center;align-items:center;gap:10px;flex-wrap:wrap;margin:18px 0}
        .oct-images img{height:105px;max-width:105px;object-fit:contain}.oct-label{background:#111;color:#fff;padding:12px;border-radius:6px;font-size:11px;font-weight:900}
        .modal{display:none;position:fixed;inset:0;z-index:1000;background:#0b1d35b8;align-items:center;justify-content:center;padding:16px}.modal.show{display:flex}.dialog{background:#fff;border-radius:16px;padding:16px;width:min(100%,440px);max-height:90vh;overflow:auto}.dialog-head{display:flex;justify-content:space-between;align-items:center;margin-bottom:12px}.dialog-head h3{margin:0;font-size:16px}.close{border:0;background:#edf2f8;border-radius:9px;width:34px;height:34px;font-size:19px;cursor:pointer}.dialog label{display:block;font-size:12px;font-weight:750;margin:10px 0 5px}.dialog input{width:100%;border:1px solid var(--line);border-radius:9px;padding:11px}.camera-view{width:100%;min-height:240px;border-radius:12px;overflow:hidden;background:#101827}.toast{position:fixed;left:50%;bottom:18px;transform:translate(-50%,20px);opacity:0;pointer-events:none;background:#172b4d;color:#fff;padding:11px 15px;border-radius:99px;font-size:12px;z-index:1200;transition:.2s}.toast.show{opacity:1;transform:translate(-50%,0)}
        @media(max-width:760px){.wrap{padding:11px}.hero{padding:16px 16px 22px}.meta-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.kpis{grid-template-columns:repeat(2,minmax(0,1fr))}.product-list{grid-template-columns:1fr}.panel{padding:13px}.hero h1{font-size:22px}.scan-row{flex-wrap:wrap}.scan-row .scan-input{flex-basis:100%}.scan-row .btn{flex:1}.nav{padding:8px}.nav a{font-size:11px}.entry{align-items:stretch}.entry .btn{min-width:104px}}
        @media(min-width:761px) and (max-width:980px){.product-list{grid-template-columns:1fr}.meta-grid{grid-template-columns:repeat(2,1fr)}}
    
        .product-title-row{display:flex;align-items:center;gap:8px;flex-wrap:wrap;min-width:0}
        .product-title-row h3{margin:0}
        .mobile-octs{display:flex;align-items:center;gap:4px;flex-wrap:wrap}
        .mobile-octw{display:inline-flex;width:34px;height:34px;align-items:center;justify-content:center;flex:0 0 34px}
        .mobile-octimg{width:34px;height:34px;object-fit:contain;display:block}
        .mobile-oct{width:34px;height:34px;background:#111;color:#fff;clip-path:polygon(30% 0,70% 0,100% 30%,100% 70%,70% 100%,30% 100%,0 70%,0 30%);display:inline-flex;flex-direction:column;align-items:center;justify-content:center;font-size:5.5px;font-weight:900;line-height:1.1;text-align:center;padding:2px}
        .mobile-oct span{display:block}
.product-heading{display:flex;align-items:center;gap:11px;min-width:0}.product-photo{width:66px;height:66px;flex:0 0 66px;object-fit:contain;border:1px solid var(--line);border-radius:11px;background:#fff;padding:4px}.product-photo-placeholder{width:66px;height:66px;flex:0 0 66px;display:flex;align-items:center;justify-content:center;border:1px dashed #cbd5e1;border-radius:11px;background:#f8fafc;color:#94a3b8;font-size:10px;text-align:center}.products-modal-dialog{width:min(100%,620px);max-height:88vh;display:flex;flex-direction:column}.products-modal-list{overflow:auto;display:grid;gap:8px;margin-top:10px}.products-modal-item{display:flex;align-items:center;gap:10px;padding:9px;border:1px solid var(--line);border-radius:11px;background:#fff}.products-modal-item img{width:48px;height:48px;flex:0 0 48px;object-fit:contain;border:1px solid var(--line);border-radius:8px;background:#fff}.products-modal-item .pm-info{min-width:0;flex:1}.products-modal-item .pm-name{font-weight:800;font-size:12px;line-height:1.3}.products-modal-item .pm-meta{font-size:10px;color:var(--muted);margin-top:4px}.products-modal-item .pm-state{font-size:10px;font-weight:800;white-space:nowrap;padding:5px 7px;border-radius:99px}.pm-state.complete{background:var(--green-bg);color:var(--green)}.pm-state.partial{background:var(--amber-bg);color:var(--amber)}.pm-state.pending{background:var(--red-bg);color:var(--red)}.products-modal-search{width:100%;border:1px solid var(--line);border-radius:10px;padding:11px;margin:8px 0 2px}.distan-confirm-box{display:block;width:100%;margin:10px 0 12px;padding:12px 14px;border:1px solid #dbe5f0;border-radius:10px;background:#f8fbff;font-size:12px;line-height:1.55}.dcb-ok{color:#166534;font-weight:800}.dcb-wait{color:#92400e;font-weight:750}.dcb-actions{display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin-top:8px}.dcb-actions .btn{flex:0 0 auto}

        .picking-panel{margin:12px 0;padding:12px;border:1px solid #cfe0f4;border-radius:12px;background:#f7faff}
        /* El formulario FEFO debe apilar sus elementos; no heredar las columnas de .entry */
        .entry.picking-entry{display:flex;flex-direction:column;align-items:stretch;width:100%;min-width:0;gap:10px}
        .entry.picking-entry>.picking-list,
        .entry.picking-entry>.hint,
        .entry.picking-entry>.btn{width:100%;min-width:0;max-width:100%}
        .entry.picking-entry>.picking-list{display:grid;grid-template-columns:minmax(0,1fr)}
        .entry.picking-entry .picking-row{grid-template-columns:minmax(0,1fr) minmax(105px,130px);width:100%;min-width:0}
        .entry.picking-entry .picking-row>div{min-width:0}
        .entry.picking-entry .picking-row label{display:block;min-width:0;overflow-wrap:anywhere}
        .entry.picking-entry .picking-row input{max-width:100%;min-width:0}
        .entry.picking-entry>.hint{line-height:1.5}
        .entry.picking-entry>.btn{min-height:48px;white-space:normal;text-align:center}
        @media(max-width:480px){
            .entry.picking-entry .picking-row{grid-template-columns:minmax(0,1fr) minmax(100px,112px);gap:8px;padding:10px}
            .entry.picking-entry .picking-row label{font-size:10px!important}
        }
        .picking-title{display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:9px}
        .picking-title strong{font-size:12px;color:#123d72}
        .picking-list{display:grid;gap:7px}
        .picking-row{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:8px;align-items:center;padding:9px;background:#fff;border:1px solid #e1eaf5;border-radius:9px}
        .picking-location{font-size:11px;font-weight:850;color:#234b77}
        .picking-meta{font-size:10px;color:#64748b;margin-top:3px;overflow-wrap:anywhere}
        .picking-qty{text-align:right;font-size:13px;font-weight:900;color:#166534;white-space:nowrap}
        .picking-state{display:inline-block;margin-top:4px;font-size:9px;font-weight:850;border-radius:99px;padding:3px 7px;background:#dcfce7;color:#166534}
        .picking-state.consumed{background:#e2e8f0;color:#475569}.physical-panel{background:#f5fbf7;border-color:#cce8d7}.physical-panel .picking-title strong{color:#166534}.physical-state{background:#e2f5e9;color:#166534}
        .timer-panel{margin-top:12px;padding:12px;border:1px solid #cfe0f4;border-radius:12px;background:#f5f9ff;display:grid;gap:9px}
        .timer-head{display:flex;justify-content:space-between;align-items:center;gap:8px;font-size:12px}
        .timer-state{font-size:9px;font-weight:900;padding:5px 8px;border-radius:99px}
        .timer-state.running{background:#dcfce7;color:#166534}.timer-state.paused{background:#fef3c7;color:#92400e}.timer-state.idle{background:#e2e8f0;color:#475569}
        .timer-main{display:flex;align-items:baseline;gap:10px;flex-wrap:wrap}
        .timer-clock{font:900 25px ui-monospace,monospace;color:#123d72;font-variant-numeric:tabular-nums}
        .timer-caption{font-size:10px;color:#64748b}
        .timer-pause-form{display:grid;grid-template-columns:minmax(0,1fr) auto;align-items:end;gap:8px}
        .timer-pause-form label{font-size:10px;color:#64748b;font-weight:800}
        .timer-pause-form select{display:block;width:100%;margin-top:5px;border:1px solid #cbd5e1;border-radius:9px;background:#fff;padding:10px;font-size:12px}
        .timer-start{background:#168653}.timer-resume{background:#168653}.timer-pause{background:#b77909}.timer-stop{background:#475569}
        .timer-history{margin-top:2px}
        @media(max-width:480px){.timer-pause-form{grid-template-columns:1fr}.timer-clock{font-size:22px}}


/* ══ Diseño DISTAN móvil ══ */
:root{--blue:#0d47a1;--navy:#0b2d63;--ink:#0b2349;--bg:#f4f8fd;--line:#dce6f4}
body{padding-bottom:calc(86px + env(safe-area-inset-bottom))}
.wrap,.m-shell{max-width:760px;margin:auto;padding:0 12px}
.m-bar{display:flex;align-items:center;gap:12px;padding:10px 2px}.m-back{font-size:30px;line-height:1;text-decoration:none;color:var(--navy);padding:0 6px}
.m-logo{font-weight:900;font-size:21px;color:var(--blue)}.m-brand{border-left:1px solid var(--line);padding-left:12px;display:flex;align-items:center;font-weight:800;color:#2e7d32}.m-brand img{height:38px;max-width:130px;object-fit:contain}
.m-tabs{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin-bottom:10px}.m-tabs a{text-align:center;text-decoration:none;background:#fff;border:1px solid var(--line);border-radius:11px;padding:11px 4px;color:var(--ink);font-weight:750;font-size:13px}.m-tabs a.on{background:var(--navy);border-color:var(--navy);color:#fff}
.m-hero{background:linear-gradient(120deg,#0b2d63,#1565c0);color:#fff;border-radius:16px;padding:16px;margin-bottom:12px}.m-hero-top{display:flex;justify-content:space-between;gap:10px;align-items:flex-start}.m-hero h1{margin:0;font-size:23px}.m-hero p{margin:2px 0 0;font-size:12px;opacity:.9}.m-pill{background:#fff5dc;color:#8a5a00;border-radius:20px;padding:4px 11px;font-size:11px;font-weight:850;white-space:nowrap}
.m-meta{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin-top:13px;border-top:1px solid #ffffff30;padding-top:11px}.m-meta span{display:block;font-size:10px;opacity:.75}.m-meta b{font-size:12px;overflow-wrap:anywhere}
.panel{border-radius:14px;padding:13px}.section-head h2{font-size:15px}
.m-kpis{display:grid;grid-template-columns:repeat(4,1fr);text-align:center;margin-top:12px}.m-kpis>div+div{border-left:1px solid var(--line)}.m-kpis i{font-style:normal;color:var(--blue);font-size:17px;display:block}.m-kpis b{display:block;font-size:17px}.m-kpis span{font-size:10px;color:var(--muted)}
.btn{background:var(--blue)}.btn.secondary{background:#fff;color:var(--blue);border:1px solid #b8cdf0}.btn.ghost{background:#fff;color:var(--blue)}.btn.timer-start,.btn.timer-resume{background:#168653}.btn.timer-pause{background:#b77909}.btn.timer-stop{background:#475569}
.product-list{grid-template-columns:minmax(0,1fr)!important}
.product.complete{border-color:#9fd8b6}.product.partial{border-color:#f0cf7a}.product.pending{border-color:#dce6f4}
.stats .stat{background:#eef4fd;border:1px solid var(--line)}.stats .stat b{color:var(--blue)}.stats .stat.done{background:#eaf7ef}.stats .stat.done b{color:#168653}.stats .stat.left{background:#fff5e8}.stats .stat.left b{color:#c25b00}
.physical-panel{background:#f5fbf7}.picking-panel:not(.physical-panel){background:#fff9ec;border-color:#f3ddaa}
.timer-panel .btn,.actions .btn{width:100%}
.m-toggle{border:0;background:transparent;font-size:22px;line-height:1;color:var(--muted);padding:6px;cursor:pointer;transition:transform .2s}.product:not(.collapsed) .m-toggle{transform:rotate(180deg)}
.product.collapsed>:not(.product-top){display:none!important}
.m-foot{position:fixed;left:0;right:0;bottom:0;background:#fff;border-top:1px solid var(--line);padding:10px 14px max(10px,env(safe-area-inset-bottom));z-index:900}.m-foot>div{max-width:740px;margin:auto;display:flex;align-items:center;justify-content:space-between;gap:10px}.m-foot b{display:block;font-size:13px}.m-foot small{color:var(--muted)}
.toast{bottom:92px}
@media(max-width:420px){.m-meta{grid-template-columns:1fr 1fr}.product-photo,.product-photo-placeholder{width:54px;height:54px;flex-basis:54px}}
</style>
</head>
<body>
<div class="m-shell">
    <div class="m-bar">
        <a class="m-back" href="{{ route('mobile.orders.index') }}" aria-label="Volver a pedidos">‹</a>
        <span class="m-logo">DISTAN</span>
        <span class="m-brand"><img src="{{ asset('icons/valle-fertil-logo-transparente.png') }}" alt="Valle Fértil" onerror="this.replaceWith('Valle Fértil')"></span>
    </div>
    <nav class="m-tabs">
        <a href="{{ route('mobile.home') }}">⌂ Inicio</a>
        <a href="{{ route('mobile.products.index') }}">▤ Productos</a>
        <a class="on" href="{{ route('mobile.orders.index') }}">▦ Pedidos</a>
    </nav>
    <header class="m-hero">
        <div class="m-hero-top">
            <div><h1>{{ $order->numero_orden ?: 'Pedido #'.$order->id }}</h1><p>{{ $order->client->razon_social ?? 'Cliente no disponible' }} · Armado de pedido</p></div>
            <span class="m-pill">{{ str_replace('_',' ', $order->estado ?? 'SIN ESTADO') }}</span>
        </div>
        <div class="m-meta">
            <div><span>Fecha de pedido</span><b>{{ $order->fecha_pedido ? \Carbon\Carbon::parse($order->fecha_pedido)->format('d/m/Y') : '—' }}</b></div>
            <div><span>Entrega</span><b>{{ $order->fecha_entrega ? \Carbon\Carbon::parse($order->fecha_entrega)->format('d/m/Y') : '—' }}</b></div>
            <div><span>Tipo</span><b>{{ str_replace('_',' ', $order->tipo_orden ?? '—') }}</b></div>
            @if($order->order_interna)<div><span>Referencia interna</span><b>{{ $order->order_interna }}</b></div>@endif
        </div>
    </header>
</div>
<main class="wrap">
    @if(session('success'))<div class="flash ok">✓ {{ session('success') }}</div>@endif
    @if($errors->any())<div class="flash error">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif

    @php
        $usaRetiroPorReserva = in_array(strtoupper(trim((string) ($order->tipo_orden ?? ''))), ['LOCAL', 'ENCOMIENDA', 'SUPERMERCADO'], true);
        $totalProductos = $order->details->count();
        $totalSolicitado = (float) $order->details->sum('cantidad_solicitada');
        $totalArmado = 0; $completos = 0; $parciales = 0; $pendientes = 0;
        foreach ($order->details as $d) {
            $a = (float) ($prepared[$d->id] ?? 0); $s = (float) ($d->cantidad_solicitada ?? 0); $totalArmado += $a;
            if ($s > 0 && $a >= $s) $completos++; elseif ($a > 0) $parciales++; else $pendientes++;
        }
        $porcentaje = $totalSolicitado > 0 ? min(100, ($totalArmado / $totalSolicitado) * 100) : 0;
    @endphp

    <section class="warning red" style="margin:0 0 14px;padding:13px 15px;border:1px solid #f1b7b7;border-left:5px solid #c93636;background:#fff1f1;color:#8f2525;font-size:12px;line-height:1.5">
        <strong style="display:block;font-size:12px;margin-bottom:4px">⚠ IMPORTANTE: REGISTRO Y RESPONSABILIDAD</strong>
        Todas las órdenes y los productos son auditados y cada movimiento queda registrado en DISTAN. Verifica cuidadosamente el producto, código, lote, fechas y cantidades antes de confirmar. Cualquier error u omisión puede afectar la trazabilidad y tu ficha de progreso de pedidos.
    </section>

    @if($order->observaciones)<div class="warning amber" style="margin-bottom:14px"><b>Observaciones:</b> {{ $order->observaciones }}</div>@endif

    <section class="panel">
        <div class="section-head"><h2>Progreso del armado</h2><span class="badge {{ $porcentaje >= 100 ? 'green' : ($porcentaje > 0 ? 'amber' : 'red') }}">{{ number_format($porcentaje,1) }} %</span></div>
        <div class="progress"><i style="width:{{ $porcentaje }}%"></i></div>
        <div class="m-kpis">
            <div><i>⬡</i><b>{{ $totalProductos }}</b><span>Productos</span></div>
            <div><i>✓</i><b>{{ $completos }}</b><span>Completos</span></div>
            <div><i>◷</i><b>{{ $pendientes + $parciales }}</b><span>Por completar</span></div>
            <div><i>≋</i><b>{{ rtrim(rtrim(number_format($totalArmado,3,'.',''), '0'), '.') }} / {{ rtrim(rtrim(number_format($totalSolicitado,3,'.',''), '0'), '.') }}</b><span>Unidades armadas</span></div>
        </div>
    </section>

    <section class="panel" id="panelEscaner">
        <div class="section-head"><h2>Buscar producto</h2><span class="badge">Escáner / manual</span></div>
        <div class="scan-row">
            <input id="scannerInput" class="scan-input" type="text" autocomplete="off" placeholder="Escanea SKU, código de barras o código de caja…">
            <button type="button" class="btn" id="btnBuscar">Buscar</button>
            <button type="button" class="btn secondary" id="btnCamara">▣ Cámara</button>
        </div>
        <div class="hint">El lector USB/Bluetooth funciona como teclado: escanea el código y presiona Enter. También puedes buscar por nombre.</div>
        <input id="filtroProducto" class="search" type="search" placeholder="Filtrar productos por nombre o código…">
        <div id="scanFeedback" class="hint" aria-live="polite"></div>
    </section>

    <section class="panel">
        <div class="section-head"><div><h2>Productos del pedido</h2><span class="small muted">{{ $totalProductos }} registros</span></div><button type="button" class="btn secondary" id="btnVerProductos">☷ Ver todos los productos</button></div>
        <div class="product-list" id="productList">
            @forelse($order->details as $detail)
                @php
                    $armado = (float) ($prepared[$detail->id] ?? 0);
                    $solicitado = (float) ($detail->cantidad_solicitada ?? 0);
                    $faltante = max(0, $solicitado - $armado);
                    $stockActual = (float) ($detail->product?->stock ?? 0);
                    $stockRestanteParaArmar = max(0, $stockActual - $armado);
                    $sinStock = $faltante > 0 && $stockRestanteParaArmar <= 0;
                    $stockInsuficiente = $faltante > 0 && $stockRestanteParaArmar > 0 && $stockRestanteParaArmar < $faltante;
                    $maximoArmable = min($faltante, $stockRestanteParaArmar);
                    $pct = $solicitado > 0 ? min(100, ($armado / $solicitado) * 100) : 0;
                    $imagenProducto = $detail->product?->imagen ?? null;
                    $imagenProductoUrl = $imagenProducto
                        ? (\Illuminate\Support\Str::startsWith($imagenProducto, ['http://', 'https://'])
                            ? $imagenProducto
                            : \Illuminate\Support\Facades\Storage::disk('public')->url($imagenProducto))
                        : null;
                    $estadoArmado = $solicitado > 0 && $armado >= $solicitado ? 'complete' : ($armado > 0 ? 'partial' : 'pending');
                    $meta = $preparationMeta[$detail->id] ?? null;
                    $lote = $detail->lote ?: ($detail->product->lote ?? '');
                    $vence = $detail->fecha_vencimiento ?: ($detail->product->fecha_vencimiento ?? null);
                    $produccion = $detail->fecha_produccion ?: ($detail->product->fecha_produccion ?? null);
                    $ultimoUsuario = 'Sin registros';
                    if ($meta && !empty($meta->updated_by)) {
                        $ultimoUsuario = is_numeric($meta->updated_by)
                            ? ($userNames[$meta->updated_by] ?? ('Usuario #' . $meta->updated_by))
                            : $meta->updated_by;
                    }
                    // Octógonos del producto: usa la misma fuente y normalización que edit_local.
                    $octRaw = $detail->product?->octogonos ?? [];
                    $octValues = [];
                    if (is_string($octRaw)) {
                        $decoded = json_decode($octRaw, true);
                        $octValues = is_array($decoded) ? $decoded : preg_split('/[,;]+/', $octRaw);
                    } elseif (is_array($octRaw)) {
                        $octValues = $octRaw;
                    }
                    foreach ([
                        'azucar' => 'alto_azucar',
                        'sodio' => 'alto_sodio',
                        'grasas saturadas' => 'alto_grasas_saturadas',
                        'grasas trans' => 'alto_grasas_trans',
                    ] as $octName => $octColumn) {
                        if (!empty($detail->product->{$octColumn})) $octValues[] = $octName;
                    }
                    $octKeys = [];
                    foreach ($octValues as $octValue) {
                        if (!is_string($octValue) && !is_numeric($octValue)) continue;
                        $octNorm = mb_strtolower(trim((string) $octValue));
                        $octNorm = strtr($octNorm, ['á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u','ü'=>'u']);
                        if ($octNorm === '') continue;
                        if (str_contains($octNorm, 'azuc')) $octKeys['azucar'] = ['ALTO EN', 'AZÚCAR'];
                        elseif (str_contains($octNorm, 'sod')) $octKeys['sodio'] = ['ALTO EN', 'SODIO'];
                        elseif (str_contains($octNorm, 'satur')) $octKeys['grasas_saturadas'] = ['ALTO EN', 'GRAS.SAT.'];
                        elseif (str_contains($octNorm, 'trans')) $octKeys['grasas_trans'] = ['ALTO EN', 'GRAS.TRANS'];
                        elseif (str_contains($octNorm, 'grasa')) $octKeys['grasas'] = ['ALTO EN', 'GRASAS'];
                    }
                    $octImages = [
                        'azucar' => 'https://pbs.twimg.com/media/F-6D6zQWEAMPN7d.png',
                        'sodio' => 'https://blogs.ucontinental.edu.pe/wp-content/uploads/2019/06/Octogono-sodio.png',
                        'grasas_saturadas' => 'https://dolcezzaperu.pe/wp-content/uploads/2023/06/MicrosoftTeams-image-2.png',
                        'grasas_trans' => 'https://dolcezzaperu.pe/wp-content/uploads/2023/06/MicrosoftTeams-image-2.png',
                        'grasas' => 'https://dolcezzaperu.pe/wp-content/uploads/2023/06/MicrosoftTeams-image-2.png',
                    ];
                @endphp
                <article class="product {{ $estadoArmado }}" id="detail-{{ $detail->id }}"
                    data-detail-id="{{ $detail->id }}"
                    data-name="{{ mb_strtolower($detail->product->nombre ?? '') }}"
                    data-sku="{{ $detail->product->sku ?? '' }}"
                    data-barcode="{{ $detail->product->barcode ?? '' }}"
                    data-box-barcode="{{ $detail->product->box_barcode ?? '' }}"
                    data-stock="{{ $stockActual }}"
                    data-pending="{{ $faltante }}"
                    data-warnings="{{ $detail->product->advertencias ?? '' }}">
                    <div class="product-top">
                        <div class="product-heading">
                            @if($imagenProductoUrl)
                                <img class="product-photo" src="{{ $imagenProductoUrl }}" alt="{{ $detail->product->nombre ?? 'Producto' }}" loading="lazy" onerror="this.style.display='none'">
                            @else
                                <div class="product-photo-placeholder">Sin imagen</div>
                            @endif
                            <div style="min-width:0;flex:1">
                            <div class="product-title-row">
                                <h3>{{ $detail->product->nombre ?? 'Producto no disponible' }}</h3>
                                @if(!empty($octKeys))
                                    <div class="mobile-octs" aria-label="Advertencias nutricionales">
                                        @foreach($octKeys as $octKey => $octLabel)
                                            <span class="mobile-octw" title="{{ implode(' ', $octLabel) }}">
                                                @if(!empty($octImages[$octKey]))
                                                    <img class="mobile-octimg" src="{{ $octImages[$octKey] }}" alt="{{ implode(' ', $octLabel) }}" loading="lazy"
                                                         onerror="this.style.display='none';this.nextElementSibling.style.display='inline-flex';">
                                                @endif
                                                <span class="mobile-oct" @if(!empty($octImages[$octKey])) style="display:none" @endif><span>{{ $octLabel[0] }}</span><span>{{ $octLabel[1] }}</span></span>
                                            </span>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                            <div class="code">SKU: {{ $detail->product->sku ?? '—' }} · ID detalle: {{ $detail->id }}</div>
                            </div>
                        </div>
                        @if($estadoArmado==='complete')<span class="badge green">Completo</span>@elseif($estadoArmado==='partial')<span class="badge amber">Parcial</span>@else<span class="badge red">Pendiente</span>@endif
                    </div>
                    <div class="stats">
                        <div class="stat"><b>{{ rtrim(rtrim(number_format($solicitado,3,'.',''), '0'), '.') }}</b><span>Solicitado</span></div>
                        <div class="stat done"><b>{{ rtrim(rtrim(number_format($armado,3,'.',''), '0'), '.') }}</b><span>Armado</span></div>
                        <div class="stat left"><b>{{ rtrim(rtrim(number_format($faltante,3,'.',''), '0'), '.') }}</b><span>Falta</span></div>
                    </div>
                    <div class="progress"><i style="width:{{ $pct }}%;background:{{ $pct>=100 ? 'var(--green)' : ($pct>0 ? '#d69a25' : '#d04b4b') }}"></i></div>
                    @unless($usaRetiroPorReserva)
                    <div class="distan-confirm-box" data-confirm-url="{{ route('preparation.confirmInformation', $detail) }}" data-migrate-url="{{ route('preparation.migrateConfirmedInformation', $detail) }}" data-csrf="{{ csrf_token() }}" data-requested="{{ $solicitado }}" data-prepared="{{ $armado }}">
                        @if($detail->informacion_confirmada_at)
                            <div><span class="dcb-ok">✓ Información verificada</span> · {{ \Carbon\Carbon::parse($detail->informacion_confirmada_at)->format('d/m/Y H:i') }} · Armado por: {{ $ultimoUsuario }}</div>
                            @if($detail->informacion_migrada_at && (float)($detail->cantidad_despachada ?? 0) + 0.000001 >= (float)($detail->cantidad_preparada ?? 0))
                                <div class="dcb-ok" style="margin-top:6px">✓ Datos migrados a los campos del pedido</div>
                            @else
                                <div class="dcb-actions"><button type="button" class="btn migrate-information">Migrar confirmación</button><span class="hint">Copiar lote y fechas, registrar la cantidad preparada como despachada y actualizar el stock.</span></div>
                            @endif
                        @elseif($estadoArmado==='complete')
                            <button type="button" class="btn confirm-information">Confirmar lote y fechas</button>
                            <div class="hint">Verifica el lote, la fecha de producción y el vencimiento.</div>
                        @else
                            <span class="dcb-wait">Pendiente: disponible al completar el 100 % del armado.</span>
                        @endif
                    </div>
                    @endunless
                    @php
                        $ubicacionesFisicas = $physicalStockLocations[$detail->product_id] ?? collect();
                        $retirosFefo = $pickingAssignments[$detail->id] ?? collect();
                    @endphp
                    <section class="picking-panel physical-panel" aria-label="Ubicaciones físicas del producto">
                        <div class="picking-title">
                            <strong>▦ Ubicaciones físicas en almacén</strong>
                            <span class="badge {{ $ubicacionesFisicas->isNotEmpty() ? 'green' : 'amber' }}">{{ $ubicacionesFisicas->count() }} {{ $ubicacionesFisicas->count() === 1 ? 'ubicación' : 'ubicaciones' }}</span>
                        </div>
                        @if($ubicacionesFisicas->isNotEmpty())
                            <div class="picking-list">
                                @foreach($ubicacionesFisicas as $ubicacionFisica)
                                    <div class="picking-row">
                                        <div>
                                            <div class="picking-location">{{ $ubicacionFisica->nivel ?: 'Sin nivel' }} · {{ $ubicacionFisica->fila ?: 'Sin fila' }} · {{ $ubicacionFisica->espacio ?: ($ubicacionFisica->slot ?: 'Sin espacio') }}</div>
                                            <div class="picking-meta">Lote: <b>{{ $ubicacionFisica->lote ?: 'SIN LOTE' }}</b> · Vence: <b>{{ $ubicacionFisica->fecha_vencimiento ? \Carbon\Carbon::parse($ubicacionFisica->fecha_vencimiento)->format('d/m/Y') : 'Sin fecha' }}</b></div>
                                            <div class="picking-meta">En ubicación: <b>{{ rtrim(rtrim(number_format((float)$ubicacionFisica->cantidad_existencia,3,'.',''), '0'), '.') }}</b> · Reservado: <b>{{ rtrim(rtrim(number_format((float)$ubicacionFisica->cantidad_reservada,3,'.',''), '0'), '.') }}</b> · Disponible: <b>{{ rtrim(rtrim(number_format((float)$ubicacionFisica->cantidad_disponible,3,'.',''), '0'), '.') }}</b></div>
                                            <span class="picking-state physical-state">UBICADO EN ALMACÉN · NO ES RESERVA DE RETIRO</span>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                            <div class="hint">Estas son las ubicaciones reales del producto. El retiro solo se realiza cuando el encargado genera la asignación FEFO que aparece abajo.</div>
                        @else
                            <div class="warning amber" style="margin:0">No se encontraron existencias registradas en ubicaciones para este producto. Puede existir stock global pendiente de ubicación.</div>
                        @endif
                    </section>
                    <section class="picking-panel" aria-label="Asignación FEFO de retiro">
                        <div class="picking-title">
                            <strong>▤ Lotes asignados para retiro (FEFO)</strong>
                            <span class="badge {{ $retirosFefo->isNotEmpty() ? 'green' : 'amber' }}">{{ $retirosFefo->count() }} {{ $retirosFefo->count() === 1 ? 'partida' : 'partidas' }}</span>
                        </div>
                        @if($retirosFefo->isNotEmpty())
                            @if($usaRetiroPorReserva && $faltante > 0)
                                <form class="entry picking-entry" method="POST" action="{{ route('mobile.orders.prepare', [$order,$detail]) }}">
                                    @csrf
                                    <input type="hidden" name="idempotency_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                                    <div class="picking-list" style="width:100%">
                                        @foreach($retirosFefo as $retiro)
                                            @php
                                                $cantidadAsignada = (float) ($retiro->cantidad_asignada ?? 0);
                                                $cantidadRetirada = (float) ($retiro->cantidad_retirada ?? 0);
                                                $saldoAsignado = max(0, $cantidadAsignada - $cantidadRetirada);
                                            @endphp
                                            <div class="picking-row" style="grid-template-columns:minmax(0,1fr) minmax(95px,120px)">
                                                <div>
                                                    <div class="picking-location">
                                                        {{ $retiro->nivel ?: 'Sin nivel' }} · {{ $retiro->fila ?: 'Sin fila' }} ·
                                                        {{ $retiro->espacio ?: ($retiro->slot ?: 'Sin espacio') }}
                                                    </div>
                                                    <div class="picking-meta">
                                                        Lote: <b>{{ $retiro->lote ?: 'SIN LOTE' }}</b>
                                                        · Vence:
                                                        <b>{{ $retiro->fecha_vencimiento ? \Carbon\Carbon::parse($retiro->fecha_vencimiento)->format('d/m/Y') : 'Sin fecha' }}</b>
                                                    </div>
                                                    <div class="picking-meta">
                                                        Asignado: <b>{{ rtrim(rtrim(number_format($cantidadAsignada,3,'.',''), '0'), '.') }}</b>
                                                        · Ya retirado: <b>{{ rtrim(rtrim(number_format($cantidadRetirada,3,'.',''), '0'), '.') }}</b>
                                                        · Pendiente: <b>{{ rtrim(rtrim(number_format($saldoAsignado,3,'.',''), '0'), '.') }}</b>
                                                    </div>
                                                    <span class="picking-state {{ $saldoAsignado <= 0.000001 ? 'consumed' : '' }}">
                                                        {{ $saldoAsignado <= 0.000001 ? 'RETIRO COMPLETO' : 'ASIGNADO PARA RETIRO' }}
                                                    </span>
                                                </div>
                                                <label style="font-size:10px;color:var(--muted);font-weight:800">
                                                    Retirar ahora
                                                    <input type="number"
                                                           name="retiros[{{ $retiro->reservation_id }}]"
                                                           min="0"
                                                           max="{{ $saldoAsignado }}"
                                                           step="0.001"
                                                           inputmode="decimal"
                                                           value="0"
                                                           data-reservation-qty
                                                           style="display:block;width:100%;margin-top:5px;border:1px solid #d7e0ec;border-radius:9px;padding:10px;font-size:15px;font-weight:800;color:var(--ink)"
                                                           {{ $saldoAsignado <= 0.000001 ? 'disabled' : '' }}>
                                                </label>
                                            </div>
                                        @endforeach
                                    </div>
                                    <div class="hint">Registra únicamente lo que retiraste físicamente de cada lote. Puedes guardar cantidades parciales; el saldo pendiente seguirá asignado y no se descontará hasta retirarlo.</div>
                                    <button class="btn" type="submit" style="width:100%" {{ $retirosFefo->sum(fn($r) => max(0, (float)($r->cantidad_asignada ?? 0) - (float)($r->cantidad_retirada ?? 0))) <= 0.000001 ? 'disabled' : '' }}>Guardar retiros y actualizar inventario</button>
                                </form>
                            @else
                                <div class="picking-list">
                                    @foreach($retirosFefo as $retiro)
                                        <div class="picking-row">
                                            <div>
                                                <div class="picking-location">
                                                    {{ $retiro->nivel ?: 'Sin nivel' }} · {{ $retiro->fila ?: 'Sin fila' }} ·
                                                    {{ $retiro->espacio ?: ($retiro->slot ?: 'Sin espacio') }}
                                                </div>
                                                <div class="picking-meta">
                                                    Lote: <b>{{ $retiro->lote ?: 'SIN LOTE' }}</b>
                                                    · Vence:
                                                    <b>{{ $retiro->fecha_vencimiento ? \Carbon\Carbon::parse($retiro->fecha_vencimiento)->format('d/m/Y') : 'Sin fecha' }}</b>
                                                </div>
                                                <span class="picking-state {{ strtoupper($retiro->estado_reserva) === 'CONSUMIDA' ? 'consumed' : '' }}">
                                                    {{ strtoupper($retiro->estado_reserva) === 'CONSUMIDA' ? 'RETIRADO / DESPACHADO' : 'ASIGNADO PARA RETIRO' }}
                                                </span>
                                            </div>
                                            <div class="picking-qty">
                                                {{ rtrim(rtrim(number_format((float)$retiro->cantidad_asignada,3,'.',''), '0'), '.') }}
                                                <div class="picking-meta">unidades</div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                                <div class="hint">Retira únicamente las partidas y cantidades indicadas. Respeta el orden FEFO: primero el lote con vencimiento más próximo.</div>
                            @endif
                        @else
                            <div class="warning amber" style="margin:0">Todavía no hay partidas FEFO reservadas para este producto. No selecciones lotes por cuenta propia; solicita la asignación al encargado.</div>
                        @endif
                    </section>
                    <div class="data-grid">
                        <div class="data-cell"><span class="label">Stock actual</span><b>{{ rtrim(rtrim(number_format($stockActual,3,'.',''), '0'), '.') }}</b></div>
                        <div class="data-cell"><span class="label">Lote</span><b>{{ $lote ?: '—' }}</b></div>
                        <div class="data-cell"><span class="label">Fecha de producción</span><b>{{ $produccion ? \Carbon\Carbon::parse($produccion)->format('d/m/Y') : '—' }}</b></div>
                        <div class="data-cell"><span class="label">Fecha de vencimiento</span><b>{{ $vence ? \Carbon\Carbon::parse($vence)->format('d/m/Y') : '—' }}</b></div>
                        <div class="data-cell"><span class="label">Último responsable</span><b>{{ $ultimoUsuario }}</b></div>
                    </div>
                    @if($faltante > 0)
                        @if($sinStock)
                            <div class="warning red">⛔ No queda stock disponible para continuar el armado. Consulta con el encargado si existe producto disponible o si corresponde producir.</div>
                        @elseif($stockInsuficiente)
                            <div class="warning amber">⚠ Stock insuficiente: faltan {{ rtrim(rtrim(number_format($faltante,3,'.',''), '0'), '.') }} unidades por armar, pero el stock disponible para continuar es {{ rtrim(rtrim(number_format($stockRestanteParaArmar,3,'.',''), '0'), '.') }}. Puedes registrar un avance parcial hasta el stock disponible.</div>
                        @elseif($armado > 0)
                            <div class="warning amber">Armado parcial: faltan {{ rtrim(rtrim(number_format($faltante,3,'.',''), '0'), '.') }} unidades. Puedes continuar registrando el avance.</div>
                        @else
                            <div class="warning red">Pendiente de armado. Aún no se han registrado unidades.</div>
                        @endif
                        @if(!$sinStock && !$usaRetiroPorReserva)
                            <form class="entry" method="POST" action="{{ route('mobile.orders.prepare', [$order,$detail]) }}">
                                @csrf
                                <label>Cantidad armada ahora<input type="number" name="cantidad_armada" min="0.001" max="{{ $maximoArmable }}" step="0.001" required inputmode="decimal" {{ $stockActual <= 0 ? "disabled" : "" }} placeholder="Máximo {{ $maximoArmable }}"></label>
                                <button class="btn" type="submit">Guardar avance</button>
                            </form>
                        @elseif($usaRetiroPorReserva && $faltante > 0 && $retirosFefo->isEmpty())
                            <div class="warning amber">El producto no tiene asignaciones activas. Solicita al administrador que asigne el lote y la cantidad antes de retirar.</div>
                        @endif
                    @else
                        <div class="warning green">✓ Cantidad solicitada completamente armada.</div>
                    @endif
                    @php
                        $timerRows = $timerSessions[$detail->id] ?? collect();
                        $myTimer = $timerRows->first(fn($session) => (int)$session->user_id === (int)auth()->id() && empty($session->finished_at));
                    @endphp
                    <div class="timer-panel" data-detail-timer="{{ $detail->id }}">
                        <div class="timer-head">
                            <strong>⏱ Tiempo de preparación</strong>
                            @if($myTimer)
                                <span class="timer-state {{ $myTimer->paused_at ? 'paused' : 'running' }}">{{ $myTimer->paused_at ? 'PAUSADO' : 'EN CURSO' }} · {{ $myTimer->user_name ?: auth()->user()->name }}</span>
                            @elseif($timerRows->whereNull('finished_at')->isNotEmpty())
                                <span class="timer-state idle">EN SESIÓN: {{ $timerRows->whereNull('finished_at')->pluck('user_name')->filter()->unique()->implode(', ') }}</span>
                            @else
                                <span class="timer-state idle">SIN SESIÓN ACTIVA</span>
                            @endif
                        </div>
                        @if($myTimer)
                            <div class="timer-main">
                                <span class="timer-clock" data-seconds="{{ $myTimer->effective_seconds }}" data-running="{{ $myTimer->paused_at ? '0' : '1' }}">{{ gmdate('H:i:s', $myTimer->effective_seconds) }}</span>
                                <span class="timer-caption">Responsable: <strong>{{ $myTimer->user_name ?: auth()->user()->name }}</strong> · tiempo efectivo · pausa acumulada {{ gmdate('H:i:s', $myTimer->paused_seconds) }}</span>
                            </div>
                            @if($myTimer->paused_at)
                                <form method="POST" action="{{ route('mobile.orders.timer.resume', [$order, $detail]) }}">
                                    @csrf
                                    <button class="btn timer-resume" type="submit">▶ Reanudar</button>
                                </form>
                            @else
                                <form method="POST" action="{{ route('mobile.orders.timer.pause', [$order, $detail]) }}" class="timer-pause-form">
                                    @csrf
                                    <label>Motivo de pausa (obligatorio)
                                        <select name="reason" required>
                                            <option value="">Selecciona un motivo</option>
                                            <option>Apoyo al descargar</option>
                                            <option>Me fui a los servicios</option>
                                            <option>Fui a tomar agua</option>
                                            <option>Hora del desayuno</option>
                                            <option>Hora del almuerzo</option>
                                            <option>Solicitaron mi apoyo en otra área</option>
                                        </select>
                                    </label>
                                    <button class="btn timer-pause" type="submit">Ⅱ Pausar</button>
                                </form>
                            @endif
                            <form method="POST" action="{{ route('mobile.orders.timer.finish', [$order, $detail]) }}" onsubmit="return confirm('¿Finalizar tu sesión de trabajo para este producto?')">
                                @csrf
                                <button class="btn timer-stop" type="submit">■ Finalizar mi sesión</button>
                            </form>
                        @else
                            @if($faltante > 0)
                                <form method="POST" action="{{ route('mobile.orders.timer.start', [$order, $detail]) }}">
                                    @csrf
                                    <button class="btn timer-start" type="submit">▶ Iniciar mi tiempo</button>
                                </form>
                            @else
                                <div class="small muted">Producto completamente armado.</div>
                            @endif
                        @endif
                        @if($timerRows->isNotEmpty())
                            <details class="history timer-history">
                                <summary>Sesiones de colaboradores ({{ $timerRows->count() }})</summary>
                                <div class="history-list">
                                    @foreach($timerRows as $timerRow)
                                        <div class="history-row">
                                            <span><b>{{ $timerRow->user_name ?: 'Colaborador' }}</b> ·
                                                @if($timerRow->finished_at) Finalizado
                                                @elseif($timerRow->paused_at) Pausado: {{ $timerRow->active_pause_reason ?: 'Motivo registrado' }}
                                                @else En curso @endif
                                                <small> · efectivo {{ gmdate('H:i:s', $timerRow->effective_seconds) }} · pausa {{ gmdate('H:i:s', $timerRow->paused_seconds) }}</small>
                                            </span>
                                            <span>{{ \Carbon\Carbon::parse($timerRow->started_at)->format('d/m H:i') }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            </details>
                        @endif
                    </div>
                    @unless($usaRetiroPorReserva)
                    <div class="actions"><button class="btn ghost" type="button" onclick="abrirLote({{ $detail->id }}, @js($lote), @js($vence ? \Carbon\Carbon::parse($vence)->format('Y-m-d') : ''), @js($produccion ? \Carbon\Carbon::parse($produccion)->format('Y-m-d') : ''))">Editar lote / vencimiento</button></div>
                    @endunless
                    @php
                        $logs = $preparationLogs[$detail->id] ?? collect();
                    @endphp
                    @if($logs->isNotEmpty())
                        <details class="history"><summary>Historial de armado ({{ $logs->count() }} registros)</summary>
                            <div class="history-list">
                                @foreach($logs as $log)
                                    <div class="history-row"><span><b>+{{ rtrim(rtrim(number_format((float)$log->quantity,3,'.',''), '0'), '.') }}</b> unidades · {{ $log->user_name ?: 'Usuario no disponible' }}</span><span>{{ \Carbon\Carbon::parse($log->created_at)->format('d/m/Y H:i') }}</span></div>
                                @endforeach
                            </div>
                        </details>
                    @elseif($meta)
                        <div class="responsible">Acumulado existente antes de activar el historial · actualizado {{ $meta->updated_at ? \Carbon\Carbon::parse($meta->updated_at)->format('d/m/Y H:i') : '—' }}</div>
                    @endif
                </article>
            @empty
                <div class="empty">Este pedido todavía no tiene productos registrados.</div>
            @endforelse
        </div>
    </section>

    @if(strtoupper(trim($order->tipo_orden ?? ''))==='ENCOMIENDA')
        <section class="panel"><div class="section-head"><h2>Bultos</h2><span class="badge">Encomienda</span></div>
            @forelse($order->bultos as $bulto)<div class="product"><h3>{{ $bulto->nombre ?? 'Bulto' }}</h3><div class="small muted">Peso total: {{ $bulto->peso_total ?? '—' }} · Productos incluidos: {{ $bulto->detalles->count() }}</div></div>@empty<div class="empty">No hay bultos registrados.</div>@endforelse
        </section>
    @endif
    @if(strtoupper(trim($order->tipo_orden ?? ''))==='EXPORTACION')
        <section class="panel"><div class="section-head"><h2>Paletas</h2><span class="badge">Exportación</span></div>
            @forelse($order->pallets as $pallet)<div class="product"><h3>{{ $pallet->nombre ?? ('Paleta #'.$pallet->id) }}</h3><div class="small muted">Detalles registrados: {{ $pallet->detalles->count() }}</div></div>@empty<div class="empty">No hay paletas registradas.</div>@endforelse
        </section>
    @endif
    <div class="small muted" style="text-align:center;padding:5px 0 18px">
        @if($usaRetiroPorReserva)
            Los retiros guardados descuentan inventario por lote y ubicación. Las cantidades no retiradas permanecen pendientes.
        @else
            El armado se registra por separado. No modifica cantidades despachadas ni descuenta stock.
        @endif
    </div>
</main>

<div class="m-foot"><div>
    <div><b>Armado del pedido</b><small>{{ rtrim(rtrim(number_format($totalArmado,3,'.',''), '0'), '.') }} de {{ rtrim(rtrim(number_format($totalSolicitado,3,'.',''), '0'), '.') }} unidades</small></div>
    <button type="button" class="btn" onclick="document.getElementById('panelEscaner').scrollIntoView({behavior:'smooth'});document.getElementById('scannerInput').focus({preventScroll:true})">Buscar producto</button>
</div></div>

<div class="modal" id="modalProductos">
    <div class="dialog products-modal-dialog">
        <div class="dialog-head"><div><h3>Productos de esta orden</h3><div class="small muted">Consulta nombres, imágenes y avance sin desplazarte por toda la pantalla.</div></div><button class="close" type="button" onclick="cerrarModal('modalProductos')" aria-label="Cerrar">×</button></div>
        <input id="buscarProductoModal" class="products-modal-search" type="search" placeholder="Buscar producto por nombre o SKU…">
        <div class="products-modal-list" id="listaProductosModal">
            @foreach($order->details as $modalDetail)
                @php
                    $modalArmado = (float) ($prepared[$modalDetail->id] ?? 0);
                    $modalSolicitado = (float) ($modalDetail->cantidad_solicitada ?? 0);
                    $modalFalta = max(0, $modalSolicitado - $modalArmado);
                    $modalEstado = $modalSolicitado > 0 && $modalArmado >= $modalSolicitado ? 'complete' : ($modalArmado > 0 ? 'partial' : 'pending');
                    $modalImagen = $modalDetail->product?->imagen ?? null;
                    $modalImagenUrl = $modalImagen ? (\Illuminate\Support\Str::startsWith($modalImagen, ['http://','https://']) ? $modalImagen : \Illuminate\Support\Facades\Storage::disk('public')->url($modalImagen)) : null;
                @endphp
                <div class="products-modal-item" data-modal-name="{{ mb_strtolower($modalDetail->product->nombre ?? '') }}" data-modal-sku="{{ mb_strtolower($modalDetail->product->sku ?? '') }}">
                    @if($modalImagenUrl)<img src="{{ $modalImagenUrl }}" alt="" loading="lazy" onerror="this.style.display='none'">@else<div class="product-photo-placeholder" style="width:48px;height:48px;flex-basis:48px">Sin imagen</div>@endif
                    <div class="pm-info"><div class="pm-name">{{ $modalDetail->product->nombre ?? 'Producto no disponible' }}</div><div class="pm-meta">SKU: {{ $modalDetail->product->sku ?? '—' }} · Solicitado: {{ rtrim(rtrim(number_format($modalSolicitado,3,'.',''), '0'), '.') }} · Armado: {{ rtrim(rtrim(number_format($modalArmado,3,'.',''), '0'), '.') }} · Falta: {{ rtrim(rtrim(number_format($modalFalta,3,'.',''), '0'), '.') }}</div></div>
                    <span class="pm-state {{ $modalEstado }}">{{ $modalEstado === 'complete' ? 'Completo' : ($modalEstado === 'partial' ? 'Parcial' : 'Pendiente') }}</span>
                </div>
            @endforeach
        </div>
    </div>
</div>

<div class="modal" id="modalLote"><div class="dialog"><div class="dialog-head"><h3>Editar lote y vencimiento</h3><button class="close" type="button" onclick="cerrarModal('modalLote')">×</button></div>
    <form method="POST" id="formLote">@csrf @method('PUT')
        <label for="loteInput">Número de lote</label><input id="loteInput" name="lote" maxlength="100" placeholder="Ej. L-2026-045">
        <label for="produccionInput">Fecha de producción</label><input id="produccionInput" type="date" name="fecha_produccion">
        <label for="venceInput">Fecha de vencimiento</label><input id="venceInput" type="date" name="fecha_vencimiento">
        <p class="hint">La fecha de producción se muestra desde la ficha del producto. Esta acción actualiza el lote y vencimiento del detalle del pedido.</p>
        <button class="btn" style="width:100%;margin-top:12px" type="submit">Guardar cambios</button>
    </form>
</div></div>
<div class="modal" id="modalCamara"><div class="dialog"><div class="dialog-head"><h3>Escáner de cámara</h3><button class="close" type="button" onclick="cerrarCamara()">×</button></div><div id="cameraReader" class="camera-view"></div><div class="hint">Centra el código de barras dentro del recuadro. Requiere permiso de cámara y conexión HTTPS.</div></div></div>
<div class="alert-modal" id="modalProduccion" role="alertdialog" aria-modal="true">
    <div class="alert-dialog">
        <h3>⚠ STOCK INSUFICIENTE</h3>
        <p id="produccionProducto" style="font-weight:850;color:#172b4d"></p>
        <p id="produccionDetalle"></p>
        <p class="alert-detail">Consultar con el encargado si existe materia prima disponible para solicitar producción y completar el pedido.</p>
        <button class="btn" type="button" onclick="cerrarAlerta('modalProduccion')">Entendido</button>
    </div>
</div>
<div class="alert-modal" id="modalOctogonos" role="alertdialog" aria-modal="true">
    <div class="alert-dialog">
        <h3>⚠ Verificar etiqueta</h3>
        <p id="octProducto" style="font-weight:850;color:#172b4d"></p>
        <div class="oct-images" id="octImagenes"></div>
        <p>Verifique que el producto tenga correctamente los octógonos nutricionales antes de continuar.</p>
        <button class="btn" type="button" onclick="cerrarAlerta('modalOctogonos')">✔ Entendido</button>
    </div>
</div>
<div id="toast" class="toast"></div>
<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script>
    document.querySelectorAll('.timer-clock[data-running="1"]').forEach(clock => {
        let seconds = Number(clock.dataset.seconds || 0);
        const render = () => {
            const h = String(Math.floor(seconds / 3600)).padStart(2, '0');
            const m = String(Math.floor((seconds % 3600) / 60)).padStart(2, '0');
            const s = String(seconds % 60).padStart(2, '0');
            clock.textContent = `${h}:${m}:${s}`;
        };
        render();
        setInterval(() => { seconds++; render(); }, 1000);
    });
    const cards = [...document.querySelectorAll('.product[data-detail-id]')];
    const scannerInput = document.getElementById('scannerInput');
    const feedback = document.getElementById('scanFeedback');
    let cameraScanner = null;
    function toast(msg){const t=document.getElementById('toast');t.textContent=msg;t.classList.add('show');clearTimeout(t._timer);t._timer=setTimeout(()=>t.classList.remove('show'),2600)}
    function findCard(code){const v=String(code||'').trim().toLowerCase();return cards.find(c=>[c.dataset.sku,c.dataset.barcode,c.dataset.boxBarcode].some(x=>String(x||'').trim().toLowerCase()===v))}
    async function focusCard(card){
        if(!card)return false;
        cards.forEach(c=>c.classList.remove('selected'));
        card.classList.add('selected');
        card.classList.remove('collapsed');
        card.scrollIntoView({behavior:'smooth',block:'center'});
        const nombre=card.querySelector('h3')?.textContent || 'Producto';
        const stock=Math.max(0,parseFloat(card.dataset.stock)||0);
        const pendiente=Math.max(0,parseFloat(card.dataset.pending)||0);
        const faltante=Math.max(0,pendiente-stock);
        if(pendiente>0 && stock<pendiente){
            document.getElementById('produccionProducto').textContent=nombre;
            document.getElementById('produccionDetalle').textContent='Pendiente por armar: '+pendiente+' · Stock disponible: '+stock+' · Faltante: '+faltante;
            await mostrarAlerta('modalProduccion');
        }
        const tokens=String(card.dataset.warnings||'').normalize('NFD').replace(/[\u0300-\u036f]/g,'').toUpperCase().split(',').map(x=>x.trim()).filter(Boolean);
        const catalogo={
            AZUCAR:['Alto en azúcar','https://pbs.twimg.com/media/F-6D6zQWEAMPN7d.png'],
            SODIO:['Alto en sodio','https://blogs.ucontinental.edu.pe/wp-content/uploads/2019/06/Octogono-sodio.png'],
            GRASAS:['Alto en grasas','https://dolcezzaperu.pe/wp-content/uploads/2023/06/MicrosoftTeams-image-2.png']
        };
        const box=document.getElementById('octImagenes');
        box.innerHTML='';
        tokens.forEach(token=>{
            const info=catalogo[token];
            if(!info)return;
            const img=document.createElement('img');img.src=info[1];img.alt=info[0];img.onerror=()=>{img.replaceWith(Object.assign(document.createElement('span'),{className:'oct-label',textContent:info[0].toUpperCase()}))};box.appendChild(img);
        });
        if(box.children.length){
            document.getElementById('octProducto').textContent=nombre;
            await mostrarAlerta('modalOctogonos');
        }
        const qty=card.querySelector('input[data-reservation-qty]:not(:disabled)') || card.querySelector('input[name="cantidad_armada"]');
        if(qty && !qty.disabled){setTimeout(()=>{qty.focus();qty.select()},150);}
        else if(pendiente<=0){toast('Este producto ya tiene el armado completo.');}
        else if(stock<=0){toast('⛔ Sin stock: casilla de armado bloqueada.');}
        return true;
    }
    const alertResolvers={};
    function mostrarAlerta(id){return new Promise(resolve=>{const modal=document.getElementById(id);alertResolvers[id]=resolve;modal.classList.add('show');const btn=modal.querySelector('button');btn.onclick=()=>cerrarAlerta(id);});}
    function cerrarAlerta(id){const modal=document.getElementById(id);if(modal)modal.classList.remove('show');if(alertResolvers[id]){const done=alertResolvers[id];delete alertResolvers[id];done();}}

    function buscarCodigo(){const code=scannerInput.value.trim();if(!code)return;const card=findCard(code);if(card){feedback.textContent='Producto encontrado: '+card.querySelector('h3').textContent;focusCard(card);scannerInput.value='';}else{feedback.textContent='No se encontró un producto con el código '+code;toast('Código no encontrado en este pedido.')}}
    document.getElementById('btnBuscar').addEventListener('click',buscarCodigo);
    document.getElementById('btnVerProductos').addEventListener('click',()=>{document.getElementById('modalProductos').classList.add('show');document.getElementById('buscarProductoModal').value='';filtrarListaModal('');});
    function filtrarListaModal(valor){const q=String(valor||'').trim().toLowerCase();document.querySelectorAll('.products-modal-item').forEach(item=>{item.style.display=(!q||item.dataset.modalName.includes(q)||item.dataset.modalSku.includes(q))?'':'none'});}
    document.getElementById('buscarProductoModal').addEventListener('input',function(){filtrarListaModal(this.value);});
    cards.forEach(card=>card.addEventListener('click',e=>{if(e.target.closest('button,a,input,form,summary'))return;focusCard(card)}));
    scannerInput.addEventListener('keydown',e=>{if(e.key==='Enter'){e.preventDefault();buscarCodigo()}});
    document.getElementById('filtroProducto').addEventListener('input',function(){const q=this.value.trim().toLowerCase();cards.forEach(c=>{c.style.display=(!q||c.dataset.name.includes(q)||[c.dataset.sku,c.dataset.barcode,c.dataset.boxBarcode].some(x=>String(x||'').toLowerCase().includes(q)))?'':'none'})});
    function abrirLote(id,lote,vence,produccion){document.getElementById('formLote').action='/order-details/'+id+'/lote';document.getElementById('loteInput').value=lote||'';document.getElementById('venceInput').value=vence||'';document.getElementById('produccionInput').value=produccion||'';document.getElementById('modalLote').classList.add('show')}
    function cerrarModal(id){document.getElementById(id).classList.remove('show')}
    async function abrirCamara(){if(typeof Html5Qrcode==='undefined'){toast('No se pudo cargar el módulo de cámara.');return}document.getElementById('modalCamara').classList.add('show');try{cameraScanner=new Html5Qrcode('cameraReader');await cameraScanner.start({facingMode:'environment'},{fps:10,qrbox:{width:260,height:130}},decoded=>{const card=findCard(decoded);if(card){focusCard(card);feedback.textContent='Código leído: '+decoded;cerrarCamara();toast('Producto identificado');}else{feedback.textContent='Código leído, pero no pertenece a este pedido: '+decoded;}},()=>{});}catch(e){toast('No se pudo iniciar la cámara. Verifica permisos y HTTPS.');cerrarCamara();}}
    async function cerrarCamara(){if(cameraScanner){try{await cameraScanner.stop();await cameraScanner.clear()}catch(e){}cameraScanner=null}cerrarModal('modalCamara')}
    document.getElementById('btnCamara').addEventListener('click',abrirCamara);
    document.querySelectorAll('.modal').forEach(m=>m.addEventListener('click',e=>{if(e.target===m){if(m.id==='modalCamara')cerrarCamara();else m.classList.remove('show')}}));
    document.addEventListener('keydown',e=>{if(e.key==='Escape'){cerrarModal('modalProductos');cerrarModal('modalLote');cerrarAlerta('modalProduccion');cerrarAlerta('modalOctogonos');cerrarCamara()}});
    document.querySelectorAll('.distan-confirm-box .confirm-information').forEach(btn=>btn.addEventListener('click',async()=>{
        const box=btn.closest('.distan-confirm-box');btn.disabled=true;btn.textContent='Confirmando…';
        try{const res=await fetch(box.dataset.confirmUrl,{method:'POST',headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest','X-CSRF-TOKEN':box.dataset.csrf}});const data=await res.json();if(!res.ok)throw new Error(data.message||Object.values(data.errors||{}).flat().join(' '));box.innerHTML='<div><span class="dcb-ok">✓ Información verificada</span> · '+new Date(data.confirmed_at).toLocaleString('es-PE')+'</div><div class="dcb-actions"><button type="button" class="btn migrate-information">Migrar confirmación</button><span class="hint">Copiar lote y fechas, registrar la cantidad preparada como despachada y actualizar el stock.</span></div>';toast('Información del producto confirmada.');}
        catch(err){toast(err.message||'No se pudo confirmar.');btn.disabled=false;btn.textContent='Confirmar lote y fechas';}
    }));
    document.addEventListener('click',async e=>{
        const btn=e.target.closest('.distan-confirm-box .migrate-information');if(!btn)return;
        const box=btn.closest('.distan-confirm-box');btn.disabled=true;btn.textContent='Migrando…';
        try{const res=await fetch(box.dataset.migrateUrl,{method:'POST',headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest','X-CSRF-TOKEN':box.dataset.csrf}});const data=await res.json();if(!res.ok)throw new Error(data.message||Object.values(data.errors||{}).flat().join(' '));toast('Lote y fechas migrados al pedido.');window.location.reload();}
        catch(err){toast(err.message||'No se pudo migrar la información.');btn.disabled=false;btn.textContent='Migrar confirmación';}
    });
    document.querySelectorAll('.entry').forEach(form=>form.addEventListener('submit',e=>{const btn=form.querySelector('button');btn.disabled=true;btn.textContent='Guardando…'}));

    // Tarjetas plegables: se recuerda la abierta para que siga así después de guardar.
    (function(){
        const clave='armadoAbierto:'+location.pathname;
        let previo=null;try{previo=sessionStorage.getItem(clave)}catch(e){}
        const inicial=cards.find(c=>c.id===previo)||cards[0];
        cards.forEach(card=>{
            const btn=document.createElement('button');
            btn.type='button';btn.className='m-toggle';btn.textContent='⌄';btn.setAttribute('aria-label','Mostrar u ocultar detalle');
            card.querySelector('.product-top').appendChild(btn);
            card.classList.toggle('collapsed',card!==inicial);
            btn.setAttribute('aria-expanded',card===inicial);
            btn.addEventListener('click',()=>{const cerrada=card.classList.toggle('collapsed');btn.setAttribute('aria-expanded',!cerrada);if(!cerrada){try{sessionStorage.setItem(clave,card.id)}catch(e){}}});
            card.addEventListener('submit',()=>{try{sessionStorage.setItem(clave,card.id)}catch(e){}});
        });
    })();
</script>
</body>
</html>
