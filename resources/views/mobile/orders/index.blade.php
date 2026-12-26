<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="theme-color" content="#0d3b78"><title>Pedidos | DISTAN Móvil</title>
<style>
:root{--blue:#0d47a1;--navy:#0b2d63;--bg:#f4f8fd;--ink:#0b2349;--muted:#5d6f8c;--line:#dce6f4}
*{box-sizing:border-box}body{margin:0;background:var(--bg);font:15px/1.4 system-ui,-apple-system,Segoe UI,Roboto,sans-serif;color:var(--ink);padding-bottom:calc(84px + env(safe-area-inset-bottom))}
a{color:inherit;text-decoration:none}svg.i{width:20px;height:20px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round;flex:none}
.shell{max-width:760px;margin:auto;padding:0 12px}
.bar{display:flex;align-items:center;gap:12px;padding:12px 2px;position:relative}.bar summary{list-style:none;cursor:pointer;display:flex}.bar summary::-webkit-details-marker{display:none}
.menu{position:absolute;top:100%;left:0;z-index:30;background:#fff;border:1px solid var(--line);border-radius:12px;box-shadow:0 12px 28px #0b2d6326;min-width:180px;padding:6px}.menu a{display:flex;gap:10px;padding:11px;border-radius:8px;font-weight:700}
.logo{font-weight:900;font-size:21px;color:var(--blue);letter-spacing:.5px}.sub{border-left:1px solid var(--line);padding-left:12px;font-weight:800;color:#2e7d32;font-size:15px}
.tabs{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin-bottom:10px}.tabs a{display:flex;align-items:center;justify-content:center;gap:7px;padding:11px 4px;background:#fff;border:1px solid var(--line);border-radius:11px;font-weight:750;font-size:13px}.tabs a.on{background:var(--navy);border-color:var(--navy);color:#fff}
.hero{display:flex;justify-content:space-between;align-items:center;overflow:hidden;background:linear-gradient(120deg,#0b2d63,#1565c0);color:#fff;border-radius:16px;padding:18px}.hero small{font-size:11px;font-weight:800;letter-spacing:1px;opacity:.8}.hero h1{margin:2px 0;font-size:30px;line-height:1.15}.hero p{margin:0;font-size:13px;opacity:.9}.hero svg{width:92px;height:82px;flex:none}
.search{display:flex;gap:8px;margin-top:12px}.field{flex:1;display:flex;align-items:center;gap:9px;background:#fff;border:1px solid var(--line);border-radius:12px;padding:0 12px;min-width:0;color:var(--muted)}.field:focus-within{border-color:var(--blue);box-shadow:0 0 0 2px #0d47a133}.field input{flex:1;min-width:0;border:0;outline:0;padding:13px 0;font-size:14px;background:transparent;color:var(--ink)}
.scan{border:0;border-radius:12px;background:var(--navy);color:#fff;width:48px;display:grid;place-items:center;cursor:pointer}.scan[hidden]{display:none}
.filters{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-top:8px}.filters label{display:flex;align-items:center;gap:8px;background:#fff;border:1px solid var(--line);border-radius:12px;padding:7px 9px;color:var(--blue);min-width:0}.filters span{flex:1;min-width:0;font-size:11px;font-weight:700;color:var(--muted)}.filters select{display:block;width:100%;border:0;background:transparent;font-weight:750;font-size:13px;color:var(--ink);padding:1px 0}
.stats{display:grid;grid-template-columns:repeat(4,1fr);gap:8px;margin-top:10px}.stat{text-align:center;border-radius:12px;padding:10px 2px 8px;border:1px solid var(--line);border-bottom:3px solid var(--c);background:var(--f);color:var(--c)}.stat svg.i{margin:auto;display:block}.stat b{display:block;font-size:22px;color:var(--ink)}.stat span{font-size:11px;font-weight:700}.stat.on{box-shadow:0 0 0 2px var(--c)}
.section{display:flex;align-items:center;gap:9px;margin:16px 2px 9px;color:var(--blue)}.section h2{font-size:16px;margin:0;flex:1;color:var(--ink)}.section small{color:var(--muted)}
.list{display:grid;gap:9px}
.card{--c:#1565c0;--f:#e8f1fd;display:flex;align-items:center;gap:11px;background:#fff;border:1px solid var(--line);border-left:5px solid var(--c);border-radius:13px;padding:11px 10px}
.card.INCOMPLETO{--c:#e53935;--f:#fdeaea}.card.PARCIAL{--c:#f2a600;--f:#fff5dc;background:#fffcf3}.card.COMPLETO{--c:#2e9e4f;--f:#e6f6ea}
.ic{width:42px;height:42px;border-radius:11px;background:var(--f);color:var(--c);display:grid;place-items:center;flex:none}
.body{flex:1;min-width:0}.head{display:flex;justify-content:space-between;align-items:center;gap:8px}.number{font-size:15px;font-weight:850}.pill{background:var(--f);color:var(--c);border-radius:20px;padding:3px 10px;font-size:11px;font-weight:800;white-space:nowrap}.card.PARCIAL .pill{color:#a86b00}
.client{font-weight:750;font-size:12.5px;overflow-wrap:anywhere}.meta,.foot{display:flex;flex-wrap:wrap;gap:4px 14px;font-size:11.5px;color:var(--muted);margin-top:4px}.meta span,.foot span{display:flex;align-items:center;gap:5px}.meta svg.i,.foot svg.i{width:13px;height:13px}.foot{background:#f4f7fc;border-radius:8px;padding:6px 9px;margin-top:7px;justify-content:space-between}
.chev{color:var(--muted)}
.empty{text-align:center;background:#fff;padding:28px;border-radius:14px;color:var(--muted)}
.pager{display:flex;justify-content:space-between;align-items:center;gap:8px;margin-top:12px;font-size:13px;color:var(--muted)}.pager a,.pager em{font-style:normal;font-weight:750;padding:9px 14px;border:1px solid var(--line);border-radius:10px;background:#fff;color:var(--blue)}.pager em{opacity:.4}
.fab{position:fixed;right:max(14px,calc(50% - 366px));bottom:calc(82px + env(safe-area-inset-bottom));width:64px;height:64px;border-radius:50%;background:var(--blue);color:#fff;display:flex;flex-direction:column;align-items:center;justify-content:center;font-size:9px;font-weight:800;line-height:1.1;text-align:center;box-shadow:0 8px 20px #0d47a166;z-index:20}
.bottom{position:fixed;left:0;right:0;bottom:0;background:#fff;border-top:1px solid var(--line);display:grid;grid-template-columns:repeat(3,1fr);gap:8px;padding:8px 12px max(8px,env(safe-area-inset-bottom));z-index:20}.bottom a{display:flex;flex-direction:column;align-items:center;font-size:11px;font-weight:750;color:var(--muted);padding:5px;border-radius:11px}.bottom a.on{background:var(--navy);color:#fff}
.camera{position:fixed;inset:0;z-index:50;background:#000d;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:14px;padding:16px;color:#fff}.camera[hidden]{display:none}.camera video{width:100%;max-width:420px;border-radius:14px}.camera button{border:0;border-radius:10px;padding:12px 22px;font-weight:800}
@media(max-width:360px){.sub{display:none}.filters{grid-template-columns:1fr}.tabs svg.i{display:none}}
</style></head><body>
@php
    $completos = (int) ($counts['COMPLETO'] ?? 0);
    $parciales = (int) ($counts['PARCIAL'] ?? 0);
    $incompletos = (int) ($counts['INCOMPLETO'] ?? 0);
    $stats = [
        ['COMPLETO', 'Completos', $completos, '#1565c0', '#eaf3ff', 'box'],
        ['PARCIAL', 'Parciales', $parciales, '#c88400', '#fff6df', 'clock'],
        ['INCOMPLETO', 'Incompletos', $incompletos, '#e53935', '#fdecec', 'x'],
        ['TODOS', 'Total', $completos + $parciales + $incompletos, '#1e4fb8', '#eaf0ff', 'truck'],
    ];
@endphp
<svg xmlns="http://www.w3.org/2000/svg" style="display:none">
<symbol id="home" viewBox="0 0 24 24"><path d="M3 11l9-8 9 8M5 10v10h14V10"/></symbol>
<symbol id="grid" viewBox="0 0 24 24"><path d="M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h6v6h-6z"/></symbol>
<symbol id="box" viewBox="0 0 24 24"><path d="M21 8l-9-5-9 5 9 5 9-5zM3 8v8l9 5 9-5V8M12 13v8"/></symbol>
<symbol id="clock" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></symbol>
<symbol id="x" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M9 9l6 6M15 9l-6 6"/></symbol>
<symbol id="truck" viewBox="0 0 24 24"><path d="M2 6h12v10H2zM14 10h4l4 3v3h-8"/><circle cx="6" cy="18" r="2"/><circle cx="17" cy="18" r="2"/></symbol>
<symbol id="search" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/></symbol>
<symbol id="code" viewBox="0 0 24 24"><path d="M3 7V4h3M18 4h3v3M21 17v3h-3M6 20H3v-3M7 8v8M11 8v8M14 8v8M17 8v8"/></symbol>
<symbol id="layers" viewBox="0 0 24 24"><path d="M12 3l9 5-9 5-9-5 9-5zM3 12l9 5 9-5M3 16l9 5 9-5"/></symbol>
<symbol id="filter" viewBox="0 0 24 24"><path d="M3 4h18l-7 9v6l-4 2v-8L3 4z"/></symbol>
<symbol id="list" viewBox="0 0 24 24"><path d="M9 6h12M9 12h12M9 18h12M3 6h2M3 12h2M3 18h2"/></symbol>
<symbol id="file" viewBox="0 0 24 24"><path d="M6 3h8l5 5v13H6zM14 3v5h5"/></symbol>
<symbol id="cal" viewBox="0 0 24 24"><path d="M4 5h16v16H4zM4 10h16M8 3v4M16 3v4"/></symbol>
<symbol id="pin" viewBox="0 0 24 24"><path d="M12 21s7-6 7-11a7 7 0 10-14 0c0 5 7 11 7 11z"/><circle cx="12" cy="10" r="2"/></symbol>
<symbol id="chev" viewBox="0 0 24 24"><path d="M9 6l6 6-6 6"/></symbol>
<symbol id="burger" viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h16"/></symbol>
</svg>

<div class="shell">
<div class="bar">
    <details>
        <summary aria-label="Abrir menú"><svg class="i"><use href="#burger"/></svg></summary>
        <div class="menu">
            <a href="{{ route('mobile.home') }}"><svg class="i"><use href="#home"/></svg>Inicio</a>
            <a href="{{ route('mobile.products.index') }}"><svg class="i"><use href="#grid"/></svg>Productos</a>
            <a href="{{ route('mobile.orders.index') }}"><svg class="i"><use href="#box"/></svg>Pedidos</a>
        </div>
    </details>
    <span class="logo">DISTAN</span><span class="sub"><img src="{{ asset('icons/valle-fertil-logo-transparente.png') }}" alt="Valle Fértil" style="height:36px;max-width:130px;object-fit:contain;display:block" onerror="this.replaceWith('Valle Fértil')"></span>
</div>
<nav class="tabs">
    <a href="{{ route('mobile.home') }}"><svg class="i"><use href="#home"/></svg>Inicio</a>
    <a href="{{ route('mobile.products.index') }}"><svg class="i"><use href="#grid"/></svg>Productos</a>
    <a href="{{ route('mobile.orders.index') }}" class="on"><svg class="i"><use href="#box"/></svg>Pedidos</a>
</nav>
<header class="hero">
    <div><small>DISTAN · OPERACIONES</small><h1>Pedidos</h1><p>Consulta y seguimiento desde el almacén</p></div>
    <svg viewBox="0 0 92 82" aria-hidden="true"><g fill="#90caf9" stroke="#e3f2fd" stroke-width="2"><path d="M30 8h32v30H30z"/><path d="M10 42h34v32H10z"/><path d="M48 42h34v32H48z"/></g><path d="M42 8v11h8V8M23 42v11h8V42M61 42v11h8V42" fill="#1565c0"/></svg>
</header>

<main>
<form method="GET" action="{{ route('mobile.orders.index') }}" id="filtros">
    <div class="search">
        <div class="field"><svg class="i"><use href="#search"/></svg><input type="search" name="q" id="q" value="{{ request('q') }}" placeholder="N.º de pedido, cliente o referencia" aria-label="Buscar pedido" enterkeyhint="search"></div>
        <button type="button" class="scan" id="scanBtn" aria-label="Escanear código" hidden><svg class="i"><use href="#code"/></svg></button>
    </div>
    <div class="filters">
        <label><svg class="i"><use href="#layers"/></svg><span>Tipo de pedido
            <select name="tipo" onchange="this.form.submit()"><option value="TODOS">Todos los tipos</option>@foreach(['SUPERMERCADO'=>'Supermercados','LOCAL'=>'Locales','ENCOMIENDA'=>'Encomiendas','EXPORTACION'=>'Exportaciones'] as $value=>$label)<option value="{{ $value }}" @selected(request('tipo')===$value)>{{ $label }}</option>@endforeach</select></span></label>
        <label><svg class="i"><use href="#filter"/></svg><span>Estado
            <select name="estado" onchange="this.form.submit()"><option value="">Pendientes y activos</option><option value="INCOMPLETO" @selected(request('estado')==='INCOMPLETO')>Incompleto</option><option value="PARCIAL" @selected(request('estado')==='PARCIAL')>Parcial</option><option value="COMPLETO" @selected(request('estado')==='COMPLETO')>Completo</option><option value="TODOS" @selected(request('estado')==='TODOS')>Todos los estados</option></select></span></label>
    </div>
</form>

<div class="stats">
    @foreach($stats as [$valor, $titulo, $total, $color, $fondo, $icono])
        <a class="stat {{ request('estado') === $valor ? 'on' : '' }}" style="--c:{{ $color }};--f:{{ $fondo }}" href="{{ route('mobile.orders.index', array_filter(['q' => request('q'), 'tipo' => request('tipo'), 'estado' => $valor])) }}">
            <svg class="i"><use href="#{{ $icono }}"/></svg><b>{{ $total }}</b><span>{{ $titulo }}</span>
        </a>
    @endforeach
</div>

<div class="section"><svg class="i"><use href="#list"/></svg><h2>Listado de pedidos</h2><small>{{ $orders->total() }} resultados</small></div>

@if($orders->count())
    <div class="list">
    @foreach($orders as $order)
        <a class="card {{ strtoupper($order->estado ?? '') }}" href="{{ route('mobile.orders.show',$order) }}">
            <span class="ic"><svg class="i"><use href="#box"/></svg></span>
            <div class="body">
                <div class="head"><span class="number">{{ $order->numero_orden ?: 'Pedido #'.$order->id }}</span><span class="pill">{{ ucfirst(strtolower(str_replace('_',' ',$order->estado ?? 'SIN ESTADO'))) }}</span></div>
                <div class="client">{{ $order->client->razon_social ?? 'Cliente no disponible' }}</div>
                <div class="meta">
                    @if($order->order_interna)<span><svg class="i"><use href="#file"/></svg>Ref. {{ $order->order_interna }}</span>@endif
                    <span><svg class="i"><use href="#cal"/></svg>{{ $order->fecha_pedido ? \Carbon\Carbon::parse($order->fecha_pedido)->format('d/m/Y') : 'Sin fecha' }}</span>
                </div>
                <div class="foot"><span><svg class="i"><use href="#pin"/></svg>{{ str_replace('_',' ',ucfirst(strtolower($order->tipo_orden ?? 'Pedido'))) }}</span><span><svg class="i"><use href="#box"/></svg>{{ $order->details_count }} productos</span></div>
            </div>
            <svg class="i chev"><use href="#chev"/></svg>
        </a>
    @endforeach
    </div>
    @if($orders->hasPages())
        @php $paginas = $orders->appends(request()->query()); @endphp
        <div class="pager">
            @if($paginas->previousPageUrl())<a href="{{ $paginas->previousPageUrl() }}">Anterior</a>@else<em>Anterior</em>@endif
            <span>{{ $paginas->currentPage() }} de {{ $paginas->lastPage() }}</span>
            @if($paginas->nextPageUrl())<a href="{{ $paginas->nextPageUrl() }}">Siguiente</a>@else<em>Siguiente</em>@endif
        </div>
    @endif
@else
    <div class="empty"><strong>No se encontraron pedidos</strong><br>Prueba con otro número, cliente o filtro.</div>
@endif
</main>
</div>

{{-- Solo aparece si existe la ruta para crear pedidos --}}
@if(\Illuminate\Support\Facades\Route::has('mobile.orders.create'))
    <a class="fab" href="{{ route('mobile.orders.create') }}"><span style="font-size:26px;line-height:1">+</span>Nuevo<br>pedido</a>
@endif

<nav class="bottom">
    <a href="{{ url('/mobile/orders') }}" class="on"><svg class="i"><use href="#box"/></svg>Pedidos</a>
    <a href="{{ url('/mobile/products') }}"><svg class="i"><use href="#grid"/></svg>Productos</a>
    <a href="{{ url('/') }}"><svg class="i"><use href="#home"/></svg>Inicio</a>
</nav>

<div class="camera" id="camera" hidden><video id="video" playsinline muted></video><span>Apunta al código del pedido</span><button type="button" id="cerrarCamara">Cerrar</button></div>
<script>
(function () {
    // El escáner solo se muestra si el navegador puede leer códigos.
    if (!('BarcodeDetector' in window) || !navigator.mediaDevices) return;
    var boton = document.getElementById('scanBtn'), capa = document.getElementById('camera'), video = document.getElementById('video');
    var stream = null, activo = false;
    boton.hidden = false;

    function cerrar() {
        activo = false;
        if (stream) stream.getTracks().forEach(function (t) { t.stop(); });
        stream = null; capa.hidden = true;
    }
    boton.addEventListener('click', async function () {
        if (activo) return;
        activo = true; capa.hidden = false;
        try {
            var s = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
            if (!activo) { s.getTracks().forEach(function (t) { t.stop(); }); return; }
            stream = s; video.srcObject = s; await video.play();
            var detector = new BarcodeDetector();
            (async function leer() {
                if (!activo) return;
                try {
                    var codigos = await detector.detect(video);
                    if (activo && codigos.length) {
                        document.getElementById('q').value = codigos[0].rawValue;
                        cerrar(); document.getElementById('filtros').submit(); return;
                    }
                } catch (e) {}
                setTimeout(leer, 250);
            })();
        } catch (e) {
            cerrar(); alert('No se pudo abrir la cámara. Revisa el permiso del navegador.');
        }
    });
    document.getElementById('cerrarCamara').addEventListener('click', cerrar);
})();
</script>
</body></html>
