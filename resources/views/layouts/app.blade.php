<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>@yield('title', 'DISTAN ERP')</title>
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Cdefs%3E%3ClinearGradient id='g' x1='0' y1='0' x2='1' y2='1'%3E%3Cstop stop-color='%232b8cff'/%3E%3Cstop offset='1' stop-color='%231565d8'/%3E%3C/linearGradient%3E%3C/defs%3E%3Crect width='64' height='64' rx='14' fill='url(%23g)'/%3E%3Cpath d='M17 13h13c14 0 22 7 22 19S44 51 30 51H17zm11 9v20h3c7 0 11-3 11-10s-4-10-11-10z' fill='white'/%3E%3C/svg%3E">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        body { margin:0; font-family:sans-serif; background:#f4f6f9; }
        #mainContent { padding:20px; min-height:100vh; transition:margin-left .3s ease; }
        #distanLoader{position:fixed;inset:0;z-index:99999;background:#f4f7fb;display:flex;align-items:center;justify-content:center;transition:opacity .28s ease,visibility .28s ease}
        #distanLoader.is-hidden{opacity:0;visibility:hidden;pointer-events:none}
        .distan-loader-mark{width:66px;height:66px;border-radius:19px;background:linear-gradient(135deg,#2b8cff,#1565d8);display:grid;place-items:center;color:#fff;font:900 40px/1 system-ui;box-shadow:0 12px 35px #1565d84a;animation:distanPulse 1.1s ease-in-out infinite}
        .distan-loader-caption{margin-top:13px;color:#345477;font:700 11px/1.2 system-ui;letter-spacing:2px;text-align:center}
        @keyframes distanPulse{0%,100%{transform:scale(.94);box-shadow:0 8px 22px #1565d82a}50%{transform:scale(1.04);box-shadow:0 14px 38px #1565d85c}}
    </style>
</head>
<body>
    <div id="distanLoader" aria-label="Cargando DISTAN">
        <div><div class="distan-loader-mark">D</div><div class="distan-loader-caption">DISTAN ERP</div></div>
    </div>

    @include('layouts.navigation')

    <div id="mainContent" class="main-content">
        @yield('content')
    </div>

    <script>
        (function(){
            const loader=document.getElementById('distanLoader');
            const hide=()=>{if(loader)loader.classList.add('is-hidden');};
            if(document.readyState==='complete') hide();
            else window.addEventListener('load',hide,{once:true});
            // Fallback para recursos externos lentos: no dejar la pantalla bloqueada.
            window.setTimeout(hide,3500);
        })();
    </script>
</body>
</html>
