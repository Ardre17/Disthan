@extends('layouts.app')

@section('content')
@php
    $role    = auth()->user()->role;
    $perPage = 8; // filas por página

    // Octógonos de advertencia (mismos valores y URLs que ya usabas)
    $octogonos = [
        'AZUCAR' => ['https://pbs.twimg.com/media/F-6D6zQWEAMPN7d.png', 'Alto en azúcar'],
        'SODIO'  => ['https://blogs.ucontinental.edu.pe/wp-content/uploads/2019/06/Octogono-sodio.png', 'Alto en sodio'],
        'GRASAS' => ['https://dolcezzaperu.pe/wp-content/uploads/2023/06/MicrosoftTeams-image-2.png', 'Alto en grasas saturadas'],
    ];

    // Icono + color de cada categoría (por palabra clave; el resto usa un color según su nombre)
    $catMeta = function ($nombre) {
        $k = \Illuminate\Support\Str::ascii(mb_strtolower(trim((string) $nombre)));
        $map = [
            'galleta'   => ['🍪', 0],
            'bebida'    => ['🥤', 1],
            'lacteo'    => ['🥛', 2],
            'conserva'  => ['🥫', 3],
            'snack'     => ['🍿', 4],
            'limpieza'  => ['🧴', 5],
            'higiene'   => ['🧼', 6],
        ];
        foreach ($map as $kw => $v) {
            if (str_contains($k, $kw)) return ['icon' => $v[0], 'cls' => 'pv-c'.$v[1]];
        }
        return ['icon' => '📦', 'cls' => 'pv-c'.(7 + (crc32($k) % 3))];
    };

    $catKey = fn ($n) => mb_strtolower(trim((string) $n));

    // KPIs y conteo por categoría
    $hoy        = now()->startOfDay();
    $total      = $products->count();
    $stockBajo  = 0;
    $sinStock   = 0;
    $porVencer  = 0;
    $conteoCat  = [];

    foreach ($products as $p) {
        $s = (int) $p->stock;
        $m = (int) $p->stock_minimo;
        if ($s <= 0)      { $sinStock++; }
        elseif ($s <= $m) { $stockBajo++; }

        if ($p->fecha_vencimiento) {
            $d = (int) $hoy->diffInDays(\Carbon\Carbon::parse($p->fecha_vencimiento)->startOfDay(), false);
            if ($d >= 0 && $d <= 30) $porVencer++;
        }

        $k = (string) $p->category_id;
        $conteoCat[$k] = ($conteoCat[$k] ?? 0) + 1;
    }

    // Datos simples para el análisis de rotación (se preparan aquí para evitar
    // expresiones PHP complejas dentro de la directiva Blade @json).
    $productosRotacionJson = $products->map(function ($p) {
        return [
            'id' => (string) $p->id,
            'nombre' => $p->nombre,
            'sku' => $p->sku,
            'fecha_vencimiento' => $p->fecha_vencimiento
                ? \Carbon\Carbon::parse($p->fecha_vencimiento)->format('d/m/Y')
                : '—',
            'stock' => (float) ($p->stock ?? 0),
            'stock_minimo' => (float) ($p->stock_minimo ?? 0),
        ];
    })->values();

    // Pestaña activa si llega ?category_id=
    $catActiva = '';

    if (request()->filled('category_id')) {
        $catActiva = (string) request('category_id');
    }
@endphp

<style>
.pv-page{
    --blue:#1f6fff; --blue-d:#1558d6; --ink:#1b2437; --muted:#6b7689;
    --line:#e6eaf1; --bg:#f3f6fb; --card:#fff;
    --green:#16a34a; --orange:#f59e0b; --red:#ef4444;
    background:var(--bg);
    font-family:'Inter','Segoe UI',-apple-system,BlinkMacSystemFont,Roboto,Arial,sans-serif;
    color:var(--ink);
    padding:20px 24px 32px;
    font-size:13px;
    min-height:100%;
}
.pv-page *{box-sizing:border-box}
.pv-i{width:16px;height:16px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round;flex-shrink:0}
.pv-mono{font-family:'Consolas','SFMono-Regular',Menlo,monospace}
.pv-page [hidden]{display:none !important}

/* ---------- Cabecera + KPIs ---------- */
.pv-head{display:grid;grid-template-columns:auto 1fr auto;gap:16px;align-items:center;margin-bottom:16px}
.pv-title-wrap{display:flex;gap:12px;align-items:center}
.pv-logo{width:46px;height:46px;border-radius:12px;background:linear-gradient(135deg,#2f7bff,#1558d6);display:grid;place-items:center;color:#fff}
.pv-logo .pv-i{width:24px;height:24px}
.pv-title{font-size:26px;font-weight:700;margin:0;line-height:1.1}
.pv-sub{color:var(--muted);font-size:13px;margin-top:3px}
.pv-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}
.pv-kpi{display:flex;align-items:center;gap:12px;border-radius:14px;padding:12px 14px;border:1px solid transparent;min-width:0}
.pv-kpi .ic{width:42px;height:42px;border-radius:50%;display:grid;place-items:center;flex-shrink:0}
.pv-kpi .ic .pv-i{width:20px;height:20px}
.pv-kpi b{display:block;font-size:22px;line-height:1.1}
.pv-kpi span{color:var(--muted);font-size:12px}
.k-blue{background:#eaf2ff;border-color:#d5e5ff}.k-blue .ic{background:#d3e4ff;color:var(--blue)}
.k-green{background:#eaf8ef;border-color:#d1f0dc}.k-green .ic{background:#cdeedb;color:var(--green)}
.k-orange{background:#fff3e3;border-color:#ffe2bb}.k-orange .ic{background:#ffe0b3;color:#d97706}
.k-red{background:#ffecec;border-color:#ffd3d3}.k-red .ic{background:#ffd0d0;color:var(--red)}
.pv-btn-new{background:var(--blue);color:#fff;padding:13px 20px;border-radius:12px;font-weight:600;text-decoration:none;white-space:nowrap;display:inline-flex;gap:8px;align-items:center;transition:background .15s}
.pv-btn-new:hover{background:var(--blue-d);color:#fff}

/* ---------- Pestañas de categorías ---------- */
.pv-tabs{display:flex;gap:6px;overflow-x:auto;background:var(--card);border:1px solid var(--line);border-radius:14px;padding:6px;margin-bottom:12px;scrollbar-width:thin;scroll-snap-type:x proximity}
.pv-tab{flex:1 0 auto;min-width:96px;display:flex;align-items:center;justify-content:center;gap:9px;padding:9px 14px;border:0;background:transparent;border-radius:10px;cursor:pointer;font-family:inherit;color:var(--ink);scroll-snap-align:start;transition:background .15s}
.pv-tab:hover{background:#eef3fb}
.pv-tab .em{font-size:20px;line-height:1}
.pv-tab .t{display:flex;flex-direction:column;align-items:flex-start;text-align:left}
.pv-tab .n{font-size:11px;font-weight:700;letter-spacing:.3px;text-transform:uppercase}
.pv-tab .c{font-size:12.5px;font-weight:600;color:var(--muted)}
.pv-tab.active{background:var(--blue);color:#fff}
.pv-tab.active .c{color:#fff}
.pv-tab.all{flex-direction:column;gap:0}
.pv-tab.all .t{align-items:center;text-align:center}

/* ---------- Panel / barra de herramientas ---------- */
.pv-panel{background:var(--card);border:1px solid var(--line);border-radius:16px;overflow:hidden}
.pv-toolbar{display:flex;gap:12px;align-items:center;padding:14px}
.pv-search{flex:1;position:relative;min-width:0}
.pv-search .pv-i{position:absolute;left:12px;top:50%;transform:translateY(-50%);color:#8892a4}
.pv-search input{width:100%;padding:11px 12px 11px 38px;border:1px solid var(--line);border-radius:10px;font-size:13px;font-family:inherit;background:#fff;color:var(--ink)}
.pv-search input:focus,.pv-sort select:focus{outline:2px solid #bcd3ff;border-color:var(--blue)}
.pv-count{color:var(--muted);white-space:nowrap}
.pv-sort{position:relative}
.pv-sort .pv-i{position:absolute;left:11px;top:50%;transform:translateY(-50%);color:#6b7689;pointer-events:none}
.pv-sort select{appearance:none;-webkit-appearance:none;padding:11px 30px 11px 34px;border:1px solid var(--line);border-radius:10px;background:#fff;font-family:inherit;font-size:13px;color:var(--ink);cursor:pointer}

/* ---------- Tabla ---------- */
.pv-scroll{overflow-x:auto}
.pv-table{width:100%;border-collapse:collapse;min-width:1280px}
.pv-table th{font-size:10.5px;text-transform:uppercase;letter-spacing:.5px;color:#7a8497;text-align:left;padding:10px;border-top:1px solid var(--line);border-bottom:1px solid var(--line);background:#fafbfd;white-space:nowrap;font-weight:700}
.pv-table td{padding:8px 10px;border-bottom:1px solid #eef1f6;vertical-align:middle;white-space:nowrap}
.pv-row:hover td{background:#f8fbff}
.pv-thumb{width:44px;height:44px;border:1px solid var(--line);border-radius:8px;background:#fff;display:grid;place-items:center;overflow:hidden;font-size:20px}
.pv-thumb img{max-width:100%;max-height:100%;object-fit:contain;display:block}
.pv-pname{font-weight:700;font-size:13px;white-space:normal;max-width:220px;line-height:1.25}
.pv-psub{color:var(--muted);font-size:11.5px;margin-top:2px}
.pv-pill{display:inline-block;padding:4px 10px;border-radius:7px;font-size:11.5px;font-weight:600}
.pv-c0{background:#fff0dc;color:#b45309}.pv-c1{background:#dff0ff;color:#1d6fb8}
.pv-c2{background:#efe6ff;color:#6d3fc4}.pv-c3{background:#ffe3e3;color:#c0312b}
.pv-c4{background:#fff6cf;color:#a16207}.pv-c5{background:#d9f7ee;color:#0f8a6a}
.pv-c6{background:#ffe4f1;color:#c2307a}.pv-c7{background:#e8edf5;color:#475569}
.pv-c8{background:#e3f2e1;color:#2f7d32}.pv-c9{background:#e6e9ff;color:#4338ca}
.pv-stock{font-size:13px}.pv-stock.zero{color:var(--red)}
.pv-venc.bad{color:var(--red);font-weight:700}.pv-venc.soon{color:#d97706;font-weight:700}
.pv-rot{display:inline-block;padding:4px 10px;border-radius:7px;font-size:11px;font-weight:700;letter-spacing:.3px;text-transform:uppercase}
.r-top{background:#d9f7e4;color:#15803d}.r-high{background:#e3f6e1;color:#2f8f3a}
.r-mid{background:#fff3cf;color:#a16207}.r-low{background:#ffe0e0;color:#c0312b}.r-none{background:#eef1f6;color:#6b7689}
.pv-est{display:inline-flex;align-items:center;gap:6px;font-weight:600;font-size:12.5px}
.pv-est:before{content:"";width:8px;height:8px;border-radius:50%;background:currentColor}
.e-ok{color:var(--green)}.e-low{color:#d97706}.e-out{color:var(--red)}
.pv-oct{display:flex;gap:4px;align-items:center}
.pv-oct img{height:26px;width:auto;max-width:34px;object-fit:contain;display:block}
.pv-none{color:#a0a9b8}

/* Acciones */
.pv-act{display:flex;gap:6px;align-items:center}
.pv-ab{width:34px;height:34px;display:inline-grid;place-items:center;border:1px solid var(--line);border-radius:9px;background:#fff;color:var(--blue);cursor:pointer;text-decoration:none;transition:background .15s}
.pv-ab:hover{background:#eef4ff}
.pv-ab.gray{color:#475569}
.pv-menu{display:none;position:fixed;z-index:60;min-width:170px;background:#fff;border:1px solid var(--line);border-radius:10px;box-shadow:0 10px 28px rgba(15,23,42,.18);padding:6px}
.pv-menu.open{display:block}
.pv-menu a,.pv-menu button{display:flex;align-items:center;gap:8px;width:100%;padding:9px 10px;border:0;background:none;border-radius:7px;font:inherit;font-size:13px;color:var(--ink);text-decoration:none;cursor:pointer;text-align:left}
.pv-menu a:hover,.pv-menu button:hover{background:#f2f5fa}
.pv-menu .del{color:var(--red)}.pv-menu .del:hover{background:#fff0f0}
.pv-menu form{margin:0}

/* Pie / paginación */
.pv-foot{display:flex;justify-content:space-between;align-items:center;padding:12px 14px;gap:10px;flex-wrap:wrap}
.pv-info{color:var(--muted)}
.pv-pages{display:flex;gap:6px;flex-wrap:wrap}
.pv-pg{min-width:34px;height:34px;padding:0 8px;border:1px solid var(--line);border-radius:8px;background:#fff;color:var(--ink);font:inherit;cursor:pointer}
.pv-pg:hover:not(:disabled):not(.active){background:#eef4ff}
.pv-pg.active{background:var(--blue);border-color:var(--blue);color:#fff;font-weight:700}
.pv-pg:disabled{opacity:.45;cursor:default}
.pv-dots{display:grid;place-items:center;min-width:24px;color:var(--muted)}
.pv-empty{padding:50px 20px;text-align:center;color:var(--muted)}
.pv-empty h2{color:var(--ink);font-size:16px;margin:0 0 6px}

/* ---------- Modal detalle ---------- */
.pv-modal{display:none;position:fixed;inset:0;background:rgba(15,23,42,.6);z-index:9999;align-items:center;justify-content:center;padding:1rem}
.pv-modal-box{background:#fff;border-radius:16px;width:100%;max-width:520px;max-height:88vh;overflow-y:auto;box-shadow:0 14px 40px rgba(0,0,0,.3)}
.pv-modal-head{background:var(--blue);color:#fff;padding:.95rem 1.1rem;display:flex;justify-content:space-between;align-items:flex-start;gap:10px;position:sticky;top:0;z-index:1}
.pv-modal-name{font-size:15px;font-weight:700}
.pv-modal-sku{font-size:11px;color:#d6e4ff;font-family:'Consolas',Menlo,monospace;margin-top:2px}
.pv-modal-head button{background:none;border:none;color:#fff;font-size:22px;cursor:pointer;line-height:1;padding:2px 6px;flex-shrink:0}
.pv-modal-body{padding:1.1rem}
.pv-modal-img{width:100%;max-height:180px;object-fit:contain;background:#fafbfd;border-radius:10px;border:1px solid var(--line);margin-bottom:12px;display:block}
.pv-modal-title{font-size:10.5px;font-weight:700;text-transform:uppercase;letter-spacing:.6px;color:var(--muted);margin:14px 0 6px;padding-bottom:4px;border-bottom:2px solid var(--line)}
.pv-modal-title:first-of-type{margin-top:0}
.pv-modal-row{display:flex;justify-content:space-between;gap:12px;padding:5px 0;border-bottom:1px dashed #ecf0f4;font-size:12.5px}
.pv-modal-row:last-child{border-bottom:none}
.pv-modal-row .k{color:var(--muted)}
.pv-modal-row .v{font-weight:600;color:var(--ink);text-align:right}
.pv-modal-note{font-size:12px;color:var(--muted);font-style:italic;padding:6px 0}
.pv-modal-warn{display:flex;gap:6px;flex-wrap:wrap;margin-bottom:6px}
.pv-modal-warn img{height:38px;width:auto}

/* Asistente Fano en Productos */
.pv-fano-welcome{display:flex;align-items:center;gap:9px;min-width:205px;max-width:270px;padding:7px 11px 7px 7px;border:1px solid #dce8fb;border-radius:15px;background:linear-gradient(135deg,#f8fbff,#eaf3ff);}
.pv-fano-welcome img{width:58px;height:62px;object-fit:contain;object-position:center bottom;flex-shrink:0;}
.pv-fano-welcome strong{display:block;color:#174b9b;font-size:12px;margin-bottom:3px;}
.pv-fano-welcome span{display:block;color:#53647d;font-size:10.5px;line-height:1.35;}

/* Modal de detalle renovado */
.pv-modal{backdrop-filter:blur(5px);padding:18px}
.pv-modal-box{max-width:790px;max-height:92vh;border:1px solid rgba(226,232,240,.9);border-radius:22px;overflow:hidden;display:flex;flex-direction:column;}
.pv-modal-head{background:linear-gradient(120deg,#1558d6,#287bff);padding:17px 21px;align-items:center;}
.pv-modal-head-main{display:flex;align-items:center;gap:12px;min-width:0}
.pv-modal-head-icon{width:42px;height:42px;border-radius:13px;background:rgba(255,255,255,.17);display:grid;place-items:center;font-size:21px;flex-shrink:0;}
.pv-modal-name{font-size:16px;line-height:1.25;}
.pv-modal-sku{font-size:11px;opacity:.9;}
.pv-modal-head button{width:34px;height:34px;border-radius:10px;background:rgba(255,255,255,.14);font-size:20px;}
.pv-modal-head button:hover{background:rgba(255,255,255,.25)}
.pv-modal-body{padding:19px 21px 22px;overflow:auto;}
.pv-modal-hero{display:grid;grid-template-columns:minmax(0,1.1fr) minmax(220px,.9fr);gap:14px;margin-bottom:17px;}
.pv-modal-product-image{min-height:190px;border:1px solid #e8edf5;border-radius:16px;background:linear-gradient(145deg,#f8fafc,#fff);display:grid;place-items:center;padding:12px;overflow:hidden;}
.pv-modal-img{width:100%;height:190px;max-height:190px;object-fit:contain;border:0;background:transparent;margin:0;}
.pv-modal-stock-grid{display:grid;grid-template-columns:1fr 1fr;gap:10px;}
.pv-modal-stat{border:1px solid #e7edf5;border-radius:15px;padding:13px;background:#fff;display:flex;flex-direction:column;justify-content:center;min-width:0;}
.pv-modal-stat .stat-icon{width:31px;height:31px;border-radius:10px;display:grid;place-items:center;background:#edf4ff;color:#2465d8;font-size:16px;margin-bottom:8px;}
.pv-modal-stat small{font-size:10px;color:#778398;font-weight:700;text-transform:uppercase;letter-spacing:.35px;}
.pv-modal-stat strong{font-size:22px;line-height:1.2;color:#1b2437;margin-top:3px;overflow-wrap:anywhere;}
.pv-modal-stat.stock-alert{background:#fff8ed;border-color:#f9e3bd}.pv-modal-stat.stock-alert .stat-icon{background:#ffedcf;color:#bd7208;}
.pv-modal-section{border:1px solid #e9eef5;border-radius:15px;padding:13px 15px;margin-top:13px;background:#fff;}
.pv-modal-title{display:flex;align-items:center;gap:8px;font-size:11px;letter-spacing:.55px;color:#34445c;margin:0 0 9px;padding:0 0 9px;border-bottom:1px solid #edf1f6;}
.pv-modal-title .section-icon{width:27px;height:27px;border-radius:9px;background:#edf4ff;color:#2465d8;display:grid;place-items:center;font-size:14px;letter-spacing:0;}
.pv-modal-rows{display:grid;grid-template-columns:1fr 1fr;column-gap:22px;}
.pv-modal-row{align-items:center;min-height:35px;padding:7px 0;font-size:12px;border-bottom:1px solid #f0f2f6;}
.pv-modal-row .k{display:flex;align-items:center;gap:7px;color:#718096;}
.pv-modal-row .v{font-size:12px;overflow-wrap:anywhere;}
.pv-modal-time-grid{display:grid;grid-template-columns:1fr 1fr;gap:10px;}
.pv-modal-time{display:flex;align-items:center;gap:11px;padding:13px;border:1px solid #dfeaff;border-radius:13px;background:#f6f9ff;min-width:0;}
.pv-modal-time .time-icon{width:36px;height:36px;border-radius:11px;background:#e2edff;color:#1f63d4;display:grid;place-items:center;font-size:17px;flex-shrink:0;}
.pv-modal-time small{display:block;color:#6b7890;font-size:10px;font-weight:700;text-transform:uppercase;}
.pv-modal-time strong{display:block;color:#1b3766;font-size:12px;margin-top:4px;line-height:1.35;}
.pv-modal-fano{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-top:15px;padding:9px 13px 9px 15px;border-radius:15px;background:linear-gradient(110deg,#edf5ff,#f8fbff);border:1px solid #dce9fb;}
.pv-modal-fano p{margin:0;color:#355274;font-size:11px;line-height:1.45;}
.pv-modal-fano p strong{display:block;color:#174b9b;font-size:12px;margin-bottom:2px;}
.pv-modal-fano img{width:82px;height:94px;object-fit:contain;object-position:center bottom;flex-shrink:0;}
.pv-modal-note{font-size:11px;color:#8190a5;font-style:normal;padding:8px 0;}
.pv-modal-warn{margin:0 0 10px}
@media(max-width:640px){
 .pv-fano-welcome{min-width:0;max-width:none;flex:1 1 100%;order:0}
 .pv-head-actions{display:flex;flex-wrap:wrap}
 .pv-modal{padding:8px;align-items:flex-end}
 .pv-modal-box{max-height:94vh;border-radius:20px 20px 14px 14px;}
 .pv-modal-body{padding:13px}
 .pv-modal-hero{grid-template-columns:1fr;gap:10px}
 .pv-modal-product-image{min-height:145px}
 .pv-modal-img{height:145px}
 .pv-modal-stock-grid{grid-template-columns:1fr 1fr}
 .pv-modal-rows{grid-template-columns:1fr}
 .pv-modal-time-grid{grid-template-columns:1fr}
 .pv-modal-fano img{width:65px;height:78px}
}

/* ---------- Modal detalle · ficha de producto (estilo imagen de referencia) ---------- */
.pv-modal-box{max-width:600px;background:#f4f7fc;}
.pv-modal-sku{display:inline-block;margin-top:4px;padding:2px 10px;border-radius:999px;background:rgba(255,255,255,.18);color:#fff;font-weight:700;opacity:1;}
.pv-md-body{flex:1;min-height:0;padding:14px 16px 16px;background:linear-gradient(180deg,#eef4ff,#f7f9fd);}
.pv-md-hero{display:grid;grid-template-columns:118px minmax(0,1fr);gap:14px;padding:12px;background:#fff;border:1px solid #e1e9f7;border-radius:16px;}
.pv-md-photo{position:relative;width:118px;height:118px;border:1px solid #e3eaf5;border-radius:14px;background:#fff;display:grid;place-items:center;padding:6px;overflow:hidden;}
.pv-md-photo .pv-modal-img{width:100%;height:100%;max-height:none;object-fit:contain;border:0;background:transparent;margin:0;border-radius:8px;}
.pv-md-zoom{position:absolute;right:5px;bottom:5px;width:24px;height:24px;border-radius:50%;border:1px solid #d5e0f3;background:#fff;font-size:11px;line-height:1;cursor:pointer;padding:0;display:grid;place-items:center;box-shadow:0 1px 3px rgba(20,40,90,.15);}
.pv-md-hero-info{min-width:0;}
.pv-md-hero-top{display:flex;justify-content:space-between;align-items:flex-start;gap:8px;margin-bottom:6px;}
.pv-md-chip{display:inline-flex;align-items:center;gap:5px;max-width:100%;padding:3px 10px;border-radius:999px;background:#ece8ff;color:#5b3fc4;font-size:11px;font-weight:700;}
.pv-md-brand{height:38px;max-width:96px;width:auto;object-fit:contain;flex-shrink:0;margin-left:auto;}
.pv-md-title{margin:0 0 4px;font-size:17px;line-height:1.2;font-weight:800;color:#14233f;}
.pv-md-desc{margin:0 0 8px;font-size:11.5px;line-height:1.4;color:#5d6b82;}
.pv-md-desc:empty{display:none;}
.pv-md-meta{display:flex;flex-wrap:wrap;gap:4px 16px;font-size:11.5px;color:#64748b;padding-top:7px;border-top:1px solid #edf1f7;}
.pv-md-meta b{color:#1b2a44;font-weight:700;font-family:'JetBrains Mono','Consolas',Menlo,monospace;}
.pv-md-hero .pv-modal-warn{margin:8px 0 0;}
.pv-md-hero .pv-modal-warn:empty{display:none;}
.pv-md-hero .pv-modal-warn img{height:30px;}

.pv-md-grid2{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-top:12px;}
.pv-md-card{border:1px solid #dfe8f6;border-radius:15px;padding:11px 13px;background:#fff;min-width:0;}
.pv-md-card.blue{background:#f7faff;border-color:#d9e6fb;}
.pv-md-card.green{background:#f5fcf8;border-color:#cfeedd;}
.pv-md-card.violet{background:#f6f4ff;border-color:#dcd5fb;}
.pv-md-ct{display:flex;align-items:center;gap:7px;margin:0 0 8px;padding:0 0 7px;font-size:12.5px;font-weight:800;color:#1c3f7a;border-bottom:1px solid rgba(15,23,42,.07);}
.pv-md-card.green .pv-md-ct{color:#17794a;}
.pv-md-card.violet .pv-md-ct{color:#4a38a8;}
.pv-md-ci{width:24px;height:24px;border-radius:8px;display:grid;place-items:center;font-size:13px;background:#e4eeff;flex-shrink:0;}
.pv-md-card.green .pv-md-ci{background:#d9f3e5;}
.pv-md-card.violet .pv-md-ci{background:#e6e0ff;}
.pv-md-line{display:flex;justify-content:space-between;align-items:center;gap:8px;padding:6px 0;border-bottom:1px solid #edf1f7;font-size:11.5px;}
.pv-md-line:last-child{border-bottom:0;}
.pv-md-line .k{color:#64748b;display:flex;align-items:center;gap:6px;}
.pv-md-line .v{font-weight:700;color:#1b2a44;text-align:right;overflow-wrap:anywhere;}
.pv-md-pill{display:inline-block;padding:2px 9px;border-radius:999px;font-size:10.5px;font-weight:800;background:#eef1f6;color:#64748b;white-space:nowrap;}
.pv-md-pill.ok{background:#dcf5e7;color:#157a49;}
.pv-md-pill.warn{background:#fff0d6;color:#b4690a;}
.pv-md-pill.bad{background:#fde3e1;color:#c0312b;}

.pv-md-tiles{display:grid;grid-template-columns:repeat(3,1fr);gap:7px;}
.pv-md-tile{border-radius:12px;padding:9px 4px;text-align:center;display:flex;flex-direction:column;align-items:center;gap:3px;min-width:0;}
.pv-md-tile .ti{font-size:16px;line-height:1;}
.pv-md-tile small{font-size:9.5px;color:#64748b;font-weight:600;}
.pv-md-tile strong{font-size:15px;font-weight:800;color:#14233f;font-family:'JetBrains Mono','Consolas',Menlo,monospace;overflow-wrap:anywhere;}
.pv-md-tile .pv-md-pill{font-size:9.5px;padding:2px 6px;white-space:normal;line-height:1.25;}
.pv-md-tile.t-green{background:#e8f8ef;}
.pv-md-tile.t-amber{background:#fff4de;}
.pv-md-tile.t-red{background:#fdecea;}

.pv-md-lower{display:grid;grid-template-columns:minmax(0,1fr) 128px;gap:10px;margin-top:12px;align-items:end;}
.pv-md-lower-main{display:flex;flex-direction:column;gap:12px;min-width:0;}
.pv-md-mascot{width:128px;height:auto;max-height:200px;object-fit:contain;object-position:center bottom;display:block;}
.pv-md-times,.pv-md-dates{display:grid;grid-template-columns:1fr 1fr;gap:8px;}
.pv-md-time,.pv-md-date{display:flex;align-items:center;gap:9px;padding:9px 10px;background:#fff;border:1px solid #dcd5fb;border-radius:12px;min-width:0;}
.pv-md-date{border-color:#d9e6fb;}
.pv-md-time .tic,.pv-md-date .dic{width:30px;height:30px;border-radius:10px;background:#ece8ff;display:grid;place-items:center;font-size:15px;flex-shrink:0;}
.pv-md-date .dic{background:#e4eeff;}
.pv-md-time b{display:block;font-size:11.5px;color:#2b2a5c;margin-bottom:3px;}
.pv-md-time .pv-md-pill{background:#e8eefb;color:#4b5f86;font-weight:700;font-size:10px;white-space:normal;line-height:1.3;}
.pv-md-date small{display:block;font-size:10px;color:#64748b;font-weight:600;margin-bottom:2px;}
.pv-md-date strong{font-size:12.5px;color:#14233f;font-family:'JetBrains Mono','Consolas',Menlo,monospace;}
.pv-md-date .row{display:flex;align-items:center;flex-wrap:wrap;gap:5px;}

.pv-md-more{margin-top:12px;border:1px solid #dfe8f6;border-radius:14px;background:#fff;}
.pv-md-more summary{cursor:pointer;padding:10px 13px;font-size:12px;font-weight:700;color:#1c3f7a;list-style:none;}
.pv-md-more summary::-webkit-details-marker{display:none;}
.pv-md-more summary:before{content:'▸';margin-right:7px;}
.pv-md-more[open] summary:before{content:'▾';}
.pv-md-more-body{padding:0 13px 10px;}
.pv-md-more h5{margin:8px 0 2px;font-size:10.5px;text-transform:uppercase;letter-spacing:.5px;color:#64748b;}
#mdLogistica{display:grid;grid-template-columns:1fr 1fr;column-gap:22px;}
#mdLogistica .pv-modal-note{grid-column:1/-1;}

.pv-md-foot{display:flex;flex-wrap:wrap;gap:8px;padding:11px 16px;background:#fff;border-top:1px solid #e3eaf5;flex-shrink:0;}
.pv-md-btn{display:inline-flex;align-items:center;gap:6px;padding:8px 12px;border-radius:10px;border:1px solid #cfe0ff;background:#fff;color:#1558d6;font-family:inherit;font-size:11.5px;font-weight:700;text-decoration:none;cursor:pointer;transition:background .15s;}
.pv-md-btn:hover{background:#eef4ff;}
.pv-md-btn:disabled{opacity:.45;cursor:not-allowed;background:#fff;}
.pv-md-btn.primary{background:#1558d6;border-color:#1558d6;color:#fff;margin-left:auto;}
.pv-md-btn.primary:hover{background:#0f47b3;}

@media(max-width:460px){
 .pv-md-hero{grid-template-columns:92px minmax(0,1fr);gap:10px;padding:10px;}
 .pv-md-photo{width:92px;height:92px;}
 .pv-md-title{font-size:15px;}
 .pv-md-grid2,.pv-md-times,.pv-md-dates,#mdLogistica{grid-template-columns:1fr;}
 .pv-md-lower{grid-template-columns:minmax(0,1fr) 84px;}
 .pv-md-mascot{width:84px;}
 .pv-md-btn.primary{margin-left:0;}
}

/* ---------- Fano grande con globo (cabecera de Productos) ---------- */
.pv-head-actions{position:relative}
.pv-fano-welcome{position:absolute;right:0;bottom:calc(100% - 2px);min-width:0;max-width:none;padding:0;border:0;background:none;display:flex;align-items:flex-end;gap:0;z-index:5;pointer-events:none;flex:none;}
.pv-fano-welcome img{order:2;width:150px;height:150px;object-fit:contain;object-position:center bottom;margin-left:-4px;filter:drop-shadow(0 6px 10px rgba(20,40,90,.18));}
.pv-fano-welcome>div{order:1;position:relative;width:178px;margin-bottom:66px;padding:9px 12px;background:#fff;border:2px solid #2f7bff;border-radius:14px;box-shadow:0 6px 16px rgba(30,70,150,.14);}
.pv-fano-welcome>div:after{content:'';position:absolute;right:-8px;bottom:16px;width:12px;height:12px;background:#fff;border-right:2px solid #2f7bff;border-top:2px solid #2f7bff;transform:rotate(45deg);}
.pv-fano-welcome strong{font-size:15px;font-weight:800;color:#1558d6;margin-bottom:2px;}
.pv-fano-welcome span{font-size:11.5px;line-height:1.35;color:#1f3a63;font-weight:500;}
.pv-md-brand{height:44px;max-width:112px;}
@media(max-width:640px){
 .pv-head-actions{margin-top:92px}
 .pv-fano-welcome{flex:none;order:0}
 .pv-fano-welcome img{width:104px;height:104px}
 .pv-fano-welcome>div{width:150px;margin-bottom:38px;padding:7px 10px}
 .pv-fano-welcome strong{font-size:13px}
 .pv-fano-welcome span{font-size:10.5px}
}

/* Fano: se baja para que el menú superior no lo tape (solo escritorio/tablet) */
@media(min-width:641px){
 .pv-head{margin-top:66px}
 .pv-fano-welcome img{width:112px;height:112px}
 .pv-fano-welcome>div{width:162px;margin-bottom:40px;padding:8px 11px}
 .pv-fano-welcome strong{font-size:14px}
 .pv-fano-welcome span{font-size:11px}
}

/* Fano: la imagen ya trae su propio globo, se muestra sola y completa debajo del menú */
.pv-fano-welcome{bottom:calc(100% - 4px);}
.pv-fano-welcome img{order:0;width:220px;height:auto;max-width:none;margin:0;object-fit:contain;}
@media(min-width:641px){
 .pv-head{margin-top:92px}
 .pv-fano-welcome img{width:220px;height:auto}
}
@media(max-width:640px){
 .pv-head{margin-top:0}
 .pv-head-actions{margin-top:84px}
 .pv-fano-welcome img{width:170px;height:auto}
}

/* ---------- Análisis de rotación ---------- */
.pv-head-actions{display:flex;gap:8px;align-items:center;justify-content:flex-end;flex-wrap:wrap}
.pv-btn-analysis{background:#fff;color:#1558d6;border:1px solid #cfe0ff;padding:12px 15px;border-radius:12px;font-weight:700;text-decoration:none;white-space:nowrap;display:inline-flex;gap:8px;align-items:center;cursor:pointer;font-family:inherit;transition:background .15s}
.pv-btn-analysis:hover{background:#eef4ff}
.pv-rotation-modal{display:none;position:fixed;inset:0;background:rgba(15,23,42,.65);z-index:10000;align-items:center;justify-content:center;padding:16px}
.pv-rotation-box{width:min(1080px,100%);max-height:92vh;overflow:hidden;background:#fff;border-radius:18px;box-shadow:0 20px 60px rgba(0,0,0,.3);display:flex;flex-direction:column}
.pv-rotation-head{display:flex;justify-content:space-between;align-items:flex-start;gap:14px;padding:18px 20px;border-bottom:1px solid var(--line)}
.pv-rotation-head h2{font-size:19px;margin:0;font-weight:800;color:var(--ink)}
.pv-rotation-head p{margin:4px 0 0;color:var(--muted);font-size:12px}
.pv-rotation-close{border:0;background:#f1f4f9;color:#475569;width:34px;height:34px;border-radius:9px;font-size:21px;cursor:pointer;flex-shrink:0}
.pv-rotation-controls{display:flex;align-items:center;gap:10px;flex-wrap:wrap;padding:14px 20px;background:#fafbfd;border-bottom:1px solid var(--line)}
.pv-rotation-controls label{font-size:12px;font-weight:700;color:#475569}
.pv-rotation-controls select,.pv-rotation-controls input{height:38px;border:1px solid var(--line);border-radius:9px;padding:0 11px;background:#fff;font:inherit;color:var(--ink)}
.pv-rotation-controls input{flex:1;min-width:180px}
.pv-rotation-summary{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px;padding:14px 20px}
.pv-rotation-kpi{border:1px solid var(--line);border-radius:12px;padding:12px;min-width:0}
.pv-rotation-kpi b{display:block;font-size:24px;line-height:1.1}
.pv-rotation-kpi span{display:block;font-size:11px;color:var(--muted);margin-top:4px}
.pv-rotation-kpi.high{background:#effaf2;border-color:#d4f0dc;color:#15803d}
.pv-rotation-kpi.mid{background:#fff8e8;border-color:#f8e7b8;color:#a16207}
.pv-rotation-kpi.low{background:#fff1f1;border-color:#f6d5d5;color:#c0312b}
.pv-rotation-kpi.none{background:#f5f7fa;color:#64748b}
.pv-rotation-table-wrap{overflow:auto;padding:0 20px 18px;min-height:180px}
.pv-rotation-table{width:100%;min-width:650px;border-collapse:collapse}
.pv-rotation-table th{position:sticky;top:0;background:#f8fafc;color:#64748b;text-align:left;font-size:10px;text-transform:uppercase;letter-spacing:.4px;padding:11px;border-bottom:1px solid var(--line);z-index:1}
.pv-rotation-table td{padding:11px;border-bottom:1px solid #eef1f6;font-size:12px}
.pv-rotation-table tr:hover td{background:#fafcff}
.pv-rotation-badge{display:inline-block;padding:4px 9px;border-radius:7px;font-size:10px;font-weight:800;text-transform:uppercase;white-space:nowrap}
.pv-rotation-badge.high{background:#d9f7e4;color:#15803d}.pv-rotation-badge.mid{background:#fff3cf;color:#a16207}.pv-rotation-badge.low{background:#ffe0e0;color:#c0312b}.pv-rotation-badge.none{background:#eef1f6;color:#64748b}
.pv-rotation-empty{text-align:center;color:var(--muted);padding:34px 12px}
.pv-rotation-foot{padding:0 20px 16px;color:var(--muted);font-size:11px}

.pv-rotation-actions{display:flex;gap:8px;margin-left:auto}
.pv-rotation-btn{border:1px solid #cbd5e1;background:#fff;color:#1f4f9a;border-radius:9px;padding:9px 12px;font:inherit;font-size:12px;font-weight:700;cursor:pointer}
.pv-rotation-btn.primary{background:#1f6fff;color:#fff;border-color:#1f6fff}
.pv-rotation-table th[data-sort]{cursor:pointer;user-select:none}
.pv-rotation-table th[data-sort]:hover{background:#edf3ff;color:#1558d6}
.pv-rotation-table th .sort-ind{font-size:10px;margin-left:4px;color:#1f6fff}
.pv-rotation-mp{border:1px solid #cfe0ff;background:#eff6ff;color:#1558d6;border-radius:7px;padding:6px 9px;font-size:11px;font-weight:700;cursor:pointer;white-space:nowrap}
.pv-mp-modal{display:none;position:fixed;inset:0;z-index:10002;background:rgba(15,23,42,.65);align-items:center;justify-content:center;padding:15px}
.pv-mp-box{width:min(850px,100%);max-height:88vh;overflow:auto;background:#fff;border-radius:15px;box-shadow:0 18px 55px rgba(0,0,0,.28)}
.pv-mp-head{position:sticky;top:0;background:#1558d6;color:#fff;padding:15px 18px;display:flex;justify-content:space-between;align-items:flex-start;z-index:2}
.pv-mp-head h3{margin:0;font-size:16px}.pv-mp-head p{margin:4px 0 0;font-size:11px;color:#dbeafe}
.pv-mp-head button{border:0;background:transparent;color:#fff;font-size:23px;cursor:pointer}
.pv-mp-content{padding:16px;overflow:auto}
.pv-mp-table{width:100%;border-collapse:collapse;min-width:650px}
.pv-mp-table th,.pv-mp-table td{padding:10px;border-bottom:1px solid #e8edf4;text-align:left;font-size:12px}
.pv-mp-table th{background:#f8fafc;color:#64748b;text-transform:uppercase;font-size:10px}
.pv-mp-stock-low{color:#b45309;font-weight:800}.pv-mp-stock-zero{color:#dc2626;font-weight:800}.pv-mp-stock-ok{color:#15803d;font-weight:800}
.pv-mp-empty{padding:28px;text-align:center;color:#64748b}
@media print{
 body *{visibility:hidden!important}
 #modalAnalisisRotacion,#modalAnalisisRotacion *{visibility:visible!important}
 #modalAnalisisRotacion{display:block!important;position:absolute!important;inset:0!important;background:#fff!important;padding:0!important;overflow:visible!important}
 .pv-rotation-box{width:100%!important;max-height:none!important;overflow:visible!important;box-shadow:none!important;border-radius:0!important}
 .pv-rotation-head{padding:8px 0!important}.pv-rotation-controls,.pv-rotation-actions,.pv-rotation-close{display:none!important}
 .pv-rotation-summary{padding:8px 0!important;grid-template-columns:repeat(4,1fr)!important}
 .pv-rotation-table-wrap{overflow:visible!important;padding:0!important}
 .pv-rotation-table{min-width:0!important;width:100%!important}
 .pv-rotation-table th{position:static!important}.pv-rotation-table th,.pv-rotation-table td{padding:6px!important;font-size:9px!important}
 .pv-rotation-mp{display:none!important}.pv-rotation-foot{padding:8px 0!important}
 @page{size:landscape;margin:12mm}
}

@media(max-width:860px){.pv-head-actions{grid-column:1/-1;justify-content:stretch}.pv-head-actions>*{flex:1;justify-content:center}.pv-rotation-summary{grid-template-columns:repeat(2,minmax(0,1fr))}.pv-rotation-head{padding:15px}.pv-rotation-controls{padding:12px 15px}.pv-rotation-table-wrap{padding:0 15px 15px}}

/* ---------- Tablet ---------- */
@media (max-width:1180px){
    .pv-head{grid-template-columns:1fr auto}
    .pv-kpis{grid-column:1 / -1;order:3}
}

/* ---------- Celular / tablet chica: la tabla pasa a tarjetas ---------- */
@media (max-width:860px){
    .pv-page{padding:14px 12px 28px}
    .pv-title{font-size:22px}
    .pv-btn-new{padding:11px 14px}
    .pv-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}
    .pv-toolbar{flex-wrap:wrap}
    .pv-search{flex:1 1 100%}
    .pv-count{flex:1}
    .pv-scroll{overflow:visible}
    .pv-table{min-width:0;display:block}
    .pv-table thead{display:none}
    .pv-table tbody{display:block;padding:10px;background:var(--bg);border-top:1px solid var(--line)}
    .pv-row{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));column-gap:8px;row-gap:10px;background:#fff;border:1px solid var(--line);border-radius:14px;padding:12px;margin-bottom:10px}
    .pv-row:last-child{margin-bottom:0}
    .pv-table .pv-row td{display:block;padding:0;border:0;white-space:normal;grid-column:span 3;background:none}
    .pv-table .pv-row td:before{content:attr(data-label);display:block;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.4px;color:#8892a4;margin-bottom:3px}
    .pv-table .pv-row td.c-check{display:none}
    .pv-table .pv-row td.c-img{order:1;grid-column:span 1}
    .pv-table .pv-row td.c-prod{order:2;grid-column:span 5}
    .pv-table .pv-row td.c-img:before,.pv-table .pv-row td.c-prod:before,.pv-table .pv-row td.c-act:before{display:none}
    .pv-table .pv-row td.c-est{order:3}.pv-table .pv-row td.c-stock{order:4}
    .pv-table .pv-row td.c-caja{order:5}.pv-table .pv-row td.c-venc{order:6}
    .pv-table .pv-row td.c-rot{order:7}.pv-table .pv-row td.c-cat{order:8}
    .pv-table .pv-row td.c-sku{order:9}.pv-table .pv-row td.c-cu{order:10}
    .pv-table .pv-row td.c-cc{order:11}
    .pv-table .pv-row td.c-oct{order:12;grid-column:1 / -1}
    .pv-table .pv-row td.c-act{order:13;grid-column:1 / -1;border-top:1px solid #eef1f6;padding-top:10px}
    .pv-act{justify-content:flex-end}
    .pv-thumb{width:100%;height:auto;aspect-ratio:1/1;max-width:56px}
    .pv-pname{max-width:none;font-size:14px}
    .pv-foot{flex-direction:column;align-items:stretch;text-align:center}
    .pv-pages{justify-content:center}
}
@media (min-width:600px) and (max-width:860px){
    .pv-table .pv-row td{grid-column:span 2}
    .pv-table .pv-row td.c-img{grid-column:span 1}
    .pv-table .pv-row td.c-prod{grid-column:span 5}
    .pv-table .pv-row td.c-oct,.pv-table .pv-row td.c-act{grid-column:1 / -1}
}
@media (max-width:420px){
    .pv-kpi{padding:10px;gap:9px}
    .pv-kpi .ic{width:36px;height:36px}
    .pv-kpi b{font-size:19px}
    .pv-tab{min-width:84px;padding:8px 10px}
}
</style>

{{-- Iconos (sprite SVG) --}}
<svg width="0" height="0" style="position:absolute" aria-hidden="true">
    <symbol id="i-box" viewBox="0 0 24 24"><path d="M21 8l-9-5-9 5v8l9 5 9-5V8z"/><path d="M3.3 7.5L12 12.5l8.7-5M12 22V12.5"/></symbol>
    <symbol id="i-trend" viewBox="0 0 24 24"><path d="M3 17l6-6 4 4 8-8"/><path d="M15 7h6v6"/></symbol>
    <symbol id="i-clock" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></symbol>
    <symbol id="i-xc" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M15 9l-6 6M9 9l6 6"/></symbol>
    <symbol id="i-search" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/></symbol>
    <symbol id="i-plus" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></symbol>
    <symbol id="i-eye" viewBox="0 0 24 24"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></symbol>
    <symbol id="i-pen" viewBox="0 0 24 24"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 013 3L7 19l-4 1 1-4 12.5-12.5z"/></symbol>
    <symbol id="i-dots" viewBox="0 0 24 24"><circle cx="12" cy="5" r="1.7" fill="currentColor" stroke="none"/><circle cx="12" cy="12" r="1.7" fill="currentColor" stroke="none"/><circle cx="12" cy="19" r="1.7" fill="currentColor" stroke="none"/></symbol>
    <symbol id="i-sort" viewBox="0 0 24 24"><path d="M7 4v16M7 4L3 8M7 4l4 4M17 20V4M17 20l-4-4M17 20l4-4"/></symbol>
    <symbol id="i-trash" viewBox="0 0 24 24"><path d="M3 6h18M8 6V4h8v2M6 6l1 14h10l1-14"/></symbol>
    <symbol id="i-truck" viewBox="0 0 24 24"><path d="M1 6h13v10H1zM14 10h4l3 3v3h-7"/><circle cx="6" cy="18" r="2"/><circle cx="17" cy="18" r="2"/></symbol>
</svg>

<div class="pv-page">

    {{-- ===== Cabecera + KPIs ===== --}}
    <div class="pv-head">
        <div class="pv-title-wrap">
            <div class="pv-logo"><svg class="pv-i"><use href="#i-box"/></svg></div>
            <div>
                <h1 class="pv-title">Productos</h1>
                <div class="pv-sub">Gestiona tu catálogo de productos</div>
            </div>
        </div>

        <div class="pv-kpis">
            <div class="pv-kpi k-blue">
                <div class="ic"><svg class="pv-i"><use href="#i-box"/></svg></div>
                <div><b>{{ $total }}</b><span>Productos totales</span></div>
            </div>
            <div class="pv-kpi k-green">
                <div class="ic"><svg class="pv-i"><use href="#i-trend"/></svg></div>
                <div><b>{{ $stockBajo }}</b><span>Stock bajo</span></div>
            </div>
            <div class="pv-kpi k-orange">
                <div class="ic"><svg class="pv-i"><use href="#i-clock"/></svg></div>
                <div><b>{{ $porVencer }}</b><span>Por vencer</span></div>
            </div>
            <div class="pv-kpi k-red">
                <div class="ic"><svg class="pv-i"><use href="#i-xc"/></svg></div>
                <div><b>{{ $sinStock }}</b><span>Sin stock</span></div>
            </div>
        </div>

        <div class="pv-head-actions">
            <div class="pv-fano-welcome">
                <img src="{{ asset('images/fano_saludo.png') }}" alt="Fano, asistente de DISTAN" loading="lazy">
            </div>
            <button type="button" class="pv-btn-analysis" onclick="abrirAnalisisRotacion()">
                <svg class="pv-i"><use href="#i-trend"/></svg> Análisis de rotación
            </button>
            <a href="{{ route('products.create') }}" class="pv-btn-new">
                <svg class="pv-i"><use href="#i-plus"/></svg> Nuevo Producto
            </a>
        </div>
    </div>

    {{-- ===== Pestañas de categorías ===== --}}
    <div class="pv-tabs" id="pvTabs">
        <button type="button" class="pv-tab all {{ $catActiva === '' ? 'active' : '' }}" data-cat="">
            <span class="t"><span class="n">Todos</span><span class="c">{{ $total }}</span></span>
        </button>

        @foreach($categories as $category)
            @php
                $key  = (string) $category->id;
                $meta = $catMeta($category->nombre);
            @endphp

            <button type="button" class="pv-tab {{ $catActiva === $key ? 'active' : '' }}" data-cat="{{ $key }}">
                <span class="em">{{ $meta['icon'] }}</span>
                <span class="t">
                    <span class="n">{{ $category->nombre }}</span>
                    <span class="c">{{ $conteoCat[$key] ?? 0 }}</span>
                </span>
            </button>
        @endforeach
    </div>

    {{-- ===== Panel principal ===== --}}
    <div class="pv-panel">

        <div class="pv-toolbar">
            <div class="pv-search">
                <svg class="pv-i"><use href="#i-search"/></svg>
                <input type="text" id="pvSearch" value="{{ request('search') }}"
                       placeholder="Buscar por nombre, SKU, código de barras, código de caja o lote..." autocomplete="off">
            </div>
            <div class="pv-count" id="pvCount">{{ $total }} productos</div>
            <div class="pv-sort">
                <svg class="pv-i"><use href="#i-sort"/></svg>
                <select id="pvSort" aria-label="Ordenar por">
                    <option value="">Ordenar por</option>
                    <option value="nombre-asc">Nombre (A-Z)</option>
                    <option value="stock-asc">Stock (menor a mayor)</option>
                    <option value="stock-desc">Stock (mayor a menor)</option>
                    <option value="venc-asc">Vencimiento más próximo</option>
                    <option value="rot-desc">Rotación (mayor a menor)</option>
                </select>
            </div>
        </div>

        @if($products->count())
        <div class="pv-scroll">
            <table class="pv-table">
                <thead>
                    <tr>
                        <th style="width:36px"><input type="checkbox" id="pvCheckAll" aria-label="Seleccionar todos"></th>
                        <th>Imagen</th>
                        <th>Producto</th>
                        <th>SKU</th>
                        <th>Código unidad</th>
                        <th>Código caja</th>
                        <th>Categoría</th>
                        <th>Stock</th>
                        <th>Caja</th>
                        <th>Vencimiento</th>
                        <th>Rotación</th>
                        <th>Estado</th>
                        <th>Octógonos</th>
                        <th style="text-align:right">Acciones</th>
                    </tr>
                </thead>
                <tbody id="pvBody">
                @foreach($products as $product)
                    @php
                        $stk = (int) $product->stock;
                        $min = (int) $product->stock_minimo;

                        if ($stk <= 0)       { $estado = 'Sin stock';  $estCls = 'e-out'; }
                        elseif ($stk <= $min){ $estado = 'Stock bajo'; $estCls = 'e-low'; }
                        else                 { $estado = 'Activo';     $estCls = 'e-ok'; }

                        // Vencimiento
                        $vencTxt = '—'; $vencCls = ''; $vencTs = 0;
                        if ($product->fecha_vencimiento) {
                            $fv      = \Carbon\Carbon::parse($product->fecha_vencimiento)->startOfDay();
                            $vencTxt = $fv->format('d/m/Y');
                            $vencTs  = $fv->timestamp;
                            $dias    = (int) $hoy->diffInDays($fv, false);
                            if ($dias < 0)        { $vencCls = 'bad'; }
                            elseif ($dias <= 30)  { $vencCls = 'soon'; }
                        }

                        // Rotación
                        $rot = strtoupper((string) $product->rotacion);
                        $rotMap = [
                            'MUY_ALTA' => ['r-top', 4],
                            'ALTA'     => ['r-high', 3],
                            'MEDIA'    => ['r-mid', 2],
                        ];
                        if ($rot === '')              { $rotCls = 'r-none'; $rotRank = 0; }
                        else                          { $rotCls = $rotMap[$rot][0] ?? 'r-low'; $rotRank = $rotMap[$rot][1] ?? 1; }

                        // Octógonos
                        $adv = array_filter(array_map('trim', explode(',', strtoupper($product->advertencias ?? ''))));

                        $meta   = $catMeta($product->categoria);
                        $buscar = \Illuminate\Support\Str::ascii(mb_strtolower(
                            $product->nombre.' '.$product->sku.' '.$product->barcode.' '.$product->box_barcode.' '.$product->lote
                        ));

                        // La imagen puede ser una URL externa o una ruta del disco público.
                        $imagenUrl = $product->imagen
                            ? (\Illuminate\Support\Str::startsWith($product->imagen, ['http://', 'https://'])
                                ? $product->imagen
                                : \Illuminate\Support\Facades\Storage::disk('public')->url($product->imagen))
                            : null;

                        // Datos para el modal de detalle
                        $mdData = [
                            'sku' => $product->sku,
                            'nombre' => $product->nombre,
                            'categoria' => $product->categoria,
                            'imagen' => $imagenUrl,
                            'advertencias' => $product->advertencias,
                            'lote' => $product->lote,
                            'stock' => $product->stock,
                            'stock_minimo' => $product->stock_minimo,
                            'cantidad_por_caja' => $product->cantidad_por_caja,
                            'tiempo_armado_caja_local' => $product->tiempo_armado_caja_local,
                            'tiempo_armado_caja_supermercado' => $product->tiempo_armado_caja_supermercado,
                            'fecha_produccion' => $product->fecha_produccion,
                            'fecha_vencimiento' => $product->fecha_vencimiento,
                            'barcode' => $product->barcode,
                            'box_barcode' => $product->box_barcode,
                            'rotacion' => $product->rotacion,
                            // --- Claves adicionales para la ficha visual (no afectan nada existente) ---
                            'edit_url' => $role == 'admin' ? route('products.edit', $product) : null,
                            'descripcion' => $product->getAttributes()['descripcion'] ?? null,   // ← ajusta si tu columna se llama distinto
                            'marca_logo' => $product->getAttributes()['marca_logo'] ?? asset('icons/valle-fertil-logo-transparente.png'),  // ← logo de la marca (por defecto Valle Fértil)
                            'peso' => $product->getAttributes()['peso'] ?? null,                 // ← opcional; si no existe se toma del nombre (ej. "227 gr.")
                            'url_movimientos' => null,   // ← pon aquí tu route('...', $product) del historial de movimientos
                            'url_ubicaciones' => null,   // ← pon aquí tu route('...', $product) de ubicaciones
                            'logistic' => null,
                        ];

                        if ($product->logistic) {
                            $mdData['logistic'] = [
                                'largo_cm' => $product->logistic->largo_cm,
                                'ancho_cm' => $product->logistic->ancho_cm,
                                'alto_cm' => $product->logistic->alto_cm,
                                'peso_caja' => $product->logistic->peso_caja,
                                'max_cajas_pallet' => $product->logistic->max_cajas_pallet,
                                'max_niveles' => $product->logistic->max_niveles,
                                'altura_maxima_pallet' => $product->logistic->altura_maxima_pallet,
                                'permite_mezcla' => $product->logistic->permite_mezcla,
                                'orientacion' => $product->logistic->orientacion,
                                'activo' => $product->logistic->activo,
                            ];
                        }
                    @endphp

                    <tr class="pv-row"
                        data-idx="{{ $loop->index }}"
                        data-cat="{{ (string) $product->category_id }}"
                        data-nombre="{{ \Illuminate\Support\Str::ascii(mb_strtolower($product->nombre)) }}"
                        data-stock="{{ $stk }}"
                        data-venc="{{ $vencTs }}"
                        data-rot="{{ $rotRank }}"
                        data-search="{{ $buscar }}"
                        @if($loop->index >= $perPage) hidden @endif>

                        <td class="c-check"><input type="checkbox" class="pv-chk" aria-label="Seleccionar"></td>

                        <td class="c-img" data-label="Imagen">
                            <div class="pv-thumb">
                                @if($product->imagen)
                                    <img src="{{ $imagenUrl }}"
                                        alt="{{ $product->nombre }}"
                                        loading="lazy"
                                        decoding="async"
                                        onerror="this.style.display='none'; this.parentElement.innerHTML='📦';">
                                    @else
                                    📦
                                @endif
                            </div>
                        </td>

                        <td class="c-prod" data-label="Producto">
                            <div class="pv-pname">{{ $product->nombre }}</div>
                            <div class="pv-psub">Lote: {{ $product->lote ?: '—' }}</div>
                        </td>

                        <td class="c-sku" data-label="SKU"><span class="pv-mono">{{ $product->sku }}</span></td>
                        <td class="c-cu" data-label="Código unidad"><span class="pv-mono">{{ $product->barcode ?: '—' }}</span></td>
                        <td class="c-cc" data-label="Código caja"><span class="pv-mono">{{ $product->box_barcode ?: '—' }}</span></td>

                        <td class="c-cat" data-label="Categoría">
                            <span class="pv-pill {{ $meta['cls'] }}">{{ $product->categoria }}</span>
                        </td>

                        <td class="c-stock" data-label="Stock">
                            <b class="pv-stock pv-mono {{ $stk <= 0 ? 'zero' : '' }}">{{ $stk }}</b>
                        </td>

                        <td class="c-caja" data-label="Caja"><span class="pv-mono">{{ $product->cantidad_por_caja }}</span></td>

                        <td class="c-venc" data-label="Vencimiento">
                            <span class="pv-venc pv-mono {{ $vencCls }}">{{ $vencTxt }}</span>
                        </td>

                        <td class="c-rot" data-label="Rotación">
                            <span class="pv-rot {{ $rotCls }}">{{ $rot !== '' ? str_replace('_', ' ', $rot) : '—' }}</span>
                        </td>

                        <td class="c-est" data-label="Estado">
                            <span class="pv-est {{ $estCls }}">{{ $estado }}</span>
                        </td>

                        <td class="c-oct" data-label="Octógonos">
                            @if(count($adv))
                                <div class="pv-oct">
                                    @foreach($octogonos as $clave => $oct)
                                        @if(in_array($clave, $adv))
                                            <img src="{{ $oct[0] }}" alt="{{ $oct[1] }}" title="{{ $oct[1] }}" loading="lazy">
                                        @endif
                                    @endforeach
                                </div>
                            @else
                                <span class="pv-none">—</span>
                            @endif
                        </td>

                        <td class="c-act">
                            <div class="pv-act">
                                <button type="button" class="pv-ab" title="Ver detalle"
                                        onclick='abrirDetalle(@json($mdData, JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_TAG))'>
                                    <svg class="pv-i"><use href="#i-eye"/></svg>
                                </button>

                                @if($role == 'admin')
                                    <a href="{{ route('products.edit', $product) }}" class="pv-ab" title="Editar">
                                        <svg class="pv-i"><use href="#i-pen"/></svg>
                                    </a>

                                    <div>
                                        <button type="button" class="pv-ab gray pv-more" title="Más opciones">
                                            <svg class="pv-i"><use href="#i-dots"/></svg>
                                        </button>
                                        <div class="pv-menu">
                                            <a href="{{ route('products.logistic.edit', $product) }}">
                                                <svg class="pv-i"><use href="#i-truck"/></svg> Logística
                                            </a>
                                            <form action="{{ route('products.destroy', $product) }}" method="POST">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="del"
                                                        onclick="return confirm('¿Eliminar producto?')">
                                                    <svg class="pv-i"><use href="#i-trash"/></svg> Eliminar
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>

        <div class="pv-empty" id="pvNoResults" hidden>
            <h2>Sin resultados</h2>
            <p>No se encontraron productos con ese filtro o búsqueda.</p>
        </div>

        <div class="pv-foot">
            <div class="pv-info" id="pvInfo">Mostrando 0 productos</div>
            <div class="pv-pages" id="pvPager"></div>
        </div>
        @else
        <div class="pv-empty">
            <h2>No existen productos registrados</h2>
            <p>Comienza creando tu primer producto.</p>
        </div>
        @endif
    </div>

    {{-- ===== Modal análisis de rotación por frecuencia de salidas ===== --}}
    <div id="modalAnalisisRotacion" class="pv-rotation-modal" aria-hidden="true">
        <div class="pv-rotation-box" role="dialog" aria-modal="true" aria-labelledby="pvRotationTitle">
            <div class="pv-rotation-head">
                <div>
                    <h2 id="pvRotationTitle">Análisis de rotación de productos</h2>
                    <p>La clasificación se basa en la cantidad de pedidos distintos con despacho real, no en las unidades despachadas.</p>
                </div>
                <button type="button" class="pv-rotation-close" onclick="cerrarAnalisisRotacion()" aria-label="Cerrar">×</button>
            </div>
            <div class="pv-rotation-controls">
                <label for="pvRotationPeriod">Periodo</label>
                <select id="pvRotationPeriod">
                    <option value="30">Últimos 30 días</option>
                    <option value="60">Últimos 60 días</option>
                    <option value="90" selected>Últimos 90 días</option>
                    <option value="180">Últimos 180 días</option>
                </select>
                <input type="search" id="pvRotationSearch" placeholder="Buscar producto o SKU..." autocomplete="off">
                <label for="pvRotationFilter">Rotación</label>
                <select id="pvRotationFilter">
                    <option value="TODOS">Todas</option>
                    <option value="ALTA">Alta</option>
                    <option value="MEDIA">Media</option>
                    <option value="BAJA">Baja</option>
                    <option value="SIN_SALIDAS">Sin salidas</option>
                </select>
                <label for="pvRotationStockFilter">Stock</label>
                <select id="pvRotationStockFilter">
                    <option value="TODOS">Todos</option>
                    <option value="SIN_STOCK">Sin stock</option>
                    <option value="BAJO">Bajo</option>
                    <option value="MEDIO">Medio</option>
                    <option value="ALTO">Alto</option>
                </select>
                <div class="pv-rotation-actions">
                    <button type="button" class="pv-rotation-btn primary" onclick="imprimirAnalisisRotacion()">Imprimir / PDF</button>
                </div>
            </div>
            <div class="pv-rotation-summary">
                <div class="pv-rotation-kpi high"><b id="pvRotHigh">0</b><span>Alta rotación</span></div>
                <div class="pv-rotation-kpi mid"><b id="pvRotMid">0</b><span>Media rotación</span></div>
                <div class="pv-rotation-kpi low"><b id="pvRotLow">0</b><span>Baja rotación</span></div>
                <div class="pv-rotation-kpi none"><b id="pvRotNone">0</b><span>Sin salidas</span></div>
            </div>
            <div class="pv-rotation-table-wrap">
                <table class="pv-rotation-table">
                    <thead><tr><th data-sort="nombre">Producto <span class="sort-ind">↕</span></th><th data-sort="sku">SKU <span class="sort-ind">↕</span></th><th>Fecha de vencimiento</th><th data-sort="stock">Stock actual <span class="sort-ind">↕</span></th><th data-sort="salidas">Pedidos <span class="sort-ind">↕</span></th><th data-sort="unidades">Unidades despachadas <span class="sort-ind">↕</span></th><th data-sort="frecuencia">Frecuencia / 30 días <span class="sort-ind">↕</span></th><th>Rotación</th><th>Materia prima</th></tr></thead>
                    <tbody id="pvRotationBody"></tbody>
                </table>
                <div class="pv-rotation-empty" id="pvRotationEmpty" hidden>No hay productos que coincidan con los filtros.</div>
            </div>
            <div class="pv-rotation-foot">Criterio: alta = 8 o más pedidos con salida por cada 30 días; media = de 3 a menos de 8; baja = más de 0 y menos de 3. Los productos sin despachos se muestran por separado. La fecha de salida se aproxima con fecha de preparación y, si no existe, fecha de entrega o fecha del pedido.</div>
        </div>
    </div>

    <div id="modalMateriasPrimasProducto" class="pv-mp-modal" aria-hidden="true">
        <div class="pv-mp-box" role="dialog" aria-modal="true" aria-labelledby="pvMpTitle">
            <div class="pv-mp-head">
                <div><h3 id="pvMpTitle">Materias primas relacionadas</h3><p id="pvMpSubtitle">Historial de órdenes de producción</p></div>
                <button type="button" onclick="cerrarMateriasPrimas()" aria-label="Cerrar">×</button>
            </div>
            <div class="pv-mp-content" id="pvMpContent"></div>
        </div>
    </div>

    {{-- ===== Modal detalle de producto ===== --}}
    <div id="modalDetalle" class="pv-modal" aria-hidden="true">
        <div class="pv-modal-box" role="dialog" aria-modal="true" aria-labelledby="mdNombre">
            <div class="pv-modal-head">
                <div class="pv-modal-head-main">
                    <div class="pv-modal-head-icon">📦</div>
                    <div>
                        <div class="pv-modal-name" id="mdNombre">—</div>
                        <div class="pv-modal-sku" id="mdSku">SKU: —</div>
                    </div>
                </div>
                <button type="button" onclick="cerrarDetalle()" aria-label="Cerrar">✕</button>
            </div>
            <div class="pv-modal-body pv-md-body">

                {{-- Ficha del producto --}}
                <section class="pv-md-hero">
                    <div class="pv-md-photo">
                        <img id="mdImagen" class="pv-modal-img" style="display:none;" alt="Imagen del producto">
                        <div id="mdImagenPlaceholder" style="color:#9aa7b8;font-size:12px;text-align:center;">
                            <div style="font-size:30px;margin-bottom:4px;">📦</div>Imagen no registrada
                        </div>
                        <button type="button" class="pv-md-zoom" id="mdZoom" title="Ampliar imagen" aria-label="Ampliar imagen" style="display:none;">🔍</button>
                    </div>
                    <div class="pv-md-hero-info">
                        <div class="pv-md-hero-top">
                            <span class="pv-md-chip" id="mdChip" style="display:none;">🛍️ <span id="mdChipTxt"></span></span>
                            <img id="mdMarca" class="pv-md-brand" alt="Marca" style="display:none;">
                        </div>
                        <h4 class="pv-md-title" id="mdTitulo">—</h4>
                        <p class="pv-md-desc" id="mdDesc"></p>
                        <div class="pv-md-meta">
                            <span>▦ SKU: <b id="mdSkuHero">—</b></span>
                            <span>🔖 Lote: <b id="mdLote">—</b></span>
                        </div>
                        <div class="pv-modal-warn" id="mdWarnings"></div>
                    </div>
                </section>

                {{-- Información general + Stock y rotación --}}
                <div class="pv-md-grid2">
                    <section class="pv-md-card blue">
                        <h3 class="pv-md-ct"><span class="pv-md-ci">ℹ️</span>Información general</h3>
                        <div class="pv-md-line"><span class="k">🏷️ Categoría</span><span class="v" id="mdCategoria">—</span></div>
                        <div class="pv-md-line"><span class="k">🧮 Unidades por caja</span><span class="v" id="mdCaja">—</span></div>
                        <div class="pv-md-line"><span class="k">🔄 Rotación</span><span class="v"><span class="pv-md-pill" id="mdRotacion">—</span></span></div>
                        <div class="pv-md-line"><span class="k">⚖️ Peso</span><span class="v" id="mdPeso">—</span></div>
                    </section>

                    <section class="pv-md-card green">
                        <h3 class="pv-md-ct"><span class="pv-md-ci">📊</span>Stock y rotación</h3>
                        <div class="pv-md-tiles">
                            <div class="pv-md-tile t-green"><span class="ti">📦</span><small>Stock actual</small><strong id="mdStock">—</strong></div>
                            <div class="pv-md-tile t-amber"><span class="ti">⚠️</span><small>Stock mínimo</small><strong id="mdStockMin">—</strong></div>
                            <div class="pv-md-tile t-red" id="mdTileEstado"><span class="ti">📋</span><small>Estado</small><span class="pv-md-pill" id="mdEstadoStock">—</span></div>
                        </div>
                    </section>
                </div>

                {{-- Tiempos de armado + Vencimiento (con Fano a la derecha) --}}
                <div class="pv-md-lower">
                    <div class="pv-md-lower-main">
                        <section class="pv-md-card violet">
                            <h3 class="pv-md-ct"><span class="pv-md-ci">⏱️</span>Tiempos estándar de armado</h3>
                            <div class="pv-md-times">
                                <div class="pv-md-time"><span class="tic">🛒</span><div><b>Pedido local</b><span class="pv-md-pill" id="mdTiempoLocal">Pendiente de medición</span></div></div>
                                <div class="pv-md-time"><span class="tic">🏬</span><div><b>Supermercado</b><span class="pv-md-pill" id="mdTiempoSupermercado">Pendiente de medición</span></div></div>
                            </div>
                        </section>

                        <section class="pv-md-card blue">
                            <h3 class="pv-md-ct"><span class="pv-md-ci">📅</span>Vencimiento</h3>
                            <div class="pv-md-dates">
                                <div class="pv-md-date"><span class="dic">🏭</span><div><small>Fecha de producción</small><strong id="mdFechaProd">—</strong></div></div>
                                <div class="pv-md-date"><span class="dic">📅</span><div><small>Fecha de vencimiento</small><div class="row"><strong id="mdFechaVenc">—</strong><span class="pv-md-pill" id="mdEstadoVenc">—</span></div></div></div>
                            </div>
                        </section>
                    </div>
                    <img class="pv-md-mascot" src="{{ asset('images/fano_senala.png') }}" alt="Fano señalando la información" loading="lazy">
                </div>

                {{-- Datos que ya existían (códigos y logística): se conservan, plegados --}}
                <details class="pv-md-more" id="mdMas">
                    <summary>Códigos e información logística</summary>
                    <div class="pv-md-more-body">
                        <h5>▦ Códigos</h5>
                        <div class="pv-modal-rows">
                            <div class="pv-modal-row"><span class="k">Código unidad</span><span class="v" id="mdBarcode">—</span></div>
                            <div class="pv-modal-row"><span class="k">Código caja</span><span class="v" id="mdBoxBarcode">—</span></div>
                        </div>
                        <h5>🚚 Información logística</h5>
                        <div id="mdLogistica"></div>
                    </div>
                </details>
            </div>

            {{-- Acciones --}}
            <div class="pv-md-foot">
                <a href="#" class="pv-md-btn" id="mdBtnEditar" style="display:none;">✏️ Editar producto</a>
                <button type="button" class="pv-md-btn" id="mdBtnMov">📈 Historial de movimientos</button>
                <button type="button" class="pv-md-btn" id="mdBtnUbi">📍 Ver ubicaciones</button>
                <button type="button" class="pv-md-btn primary" onclick="cerrarDetalle()">✕ Cerrar</button>
            </div>
        </div>
    </div>

</div>

<script>
/* =========================================================
   Modal de detalle (funciones globales, llamadas desde onclick)
========================================================= */
function diasHasta(fechaStr){
    if(!fechaStr) return null;
    var hoy = new Date();
    hoy.setHours(0,0,0,0);
    var fecha = new Date(fechaStr);
    fecha.setHours(0,0,0,0);
    return Math.round((fecha - hoy) / (1000*60*60*24));
}

function fila(k, v){
    return '<div class="pv-modal-row"><span class="k">' + k + '</span><span class="v">' + v + '</span></div>';
}

function abrirDetalle(p){
    document.getElementById('mdNombre').textContent = p.nombre || '—';
    document.getElementById('mdSku').textContent = 'SKU: ' + (p.sku || '—');

    var img = document.getElementById('mdImagen');
    var imgPlaceholder = document.getElementById('mdImagenPlaceholder');
    img.onerror = function(){ img.style.display = 'none'; imgPlaceholder.style.display = 'block'; };
    if(p.imagen){
        img.src = p.imagen;
        img.style.display = 'block';
        imgPlaceholder.style.display = 'none';
    } else {
        img.removeAttribute('src');
        img.style.display = 'none';
        imgPlaceholder.style.display = 'block';
    }

    // Octógonos de advertencia
    var warnBox = document.getElementById('mdWarnings');
    warnBox.innerHTML = '';
    var advertencias = (p.advertencias || '').toUpperCase().split(',');
    var iconos = {
        'AZUCAR': 'https://pbs.twimg.com/media/F-6D6zQWEAMPN7d.png',
        'SODIO': 'https://blogs.ucontinental.edu.pe/wp-content/uploads/2019/06/Octogono-sodio.png',
        'GRASAS': 'https://dolcezzaperu.pe/wp-content/uploads/2023/06/MicrosoftTeams-image-2.png'
    };
    advertencias.forEach(function(a){
        a = a.trim();
        if(iconos[a]){
            var im = document.createElement('img');
            im.src = iconos[a];
            warnBox.appendChild(im);
        }
    });

    document.getElementById('mdCategoria').textContent = p.categoria || '—';
    document.getElementById('mdLote').textContent = p.lote || '—';
    document.getElementById('mdStock').textContent = (p.stock ?? '—');
    document.getElementById('mdStockMin').textContent = (p.stock_minimo ?? '—');
    document.getElementById('mdCaja').textContent = (p.cantidad_por_caja ?? '—');
    document.getElementById('mdRotacion').textContent = p.rotacion ? p.rotacion.replace('_',' ') : '—';

    function mostrarTiempoArmado(segundos) {
        if (segundos === null || segundos === undefined || segundos === '') return 'Pendiente de medición';
        var valor = Number(segundos);
        if (!Number.isFinite(valor) || valor <= 0) return 'Pendiente de medición';
        var minutos = Math.floor(valor / 60);
        var resto = valor % 60;
        if (minutos === 0) return valor + ' s por caja';
        if (resto === 0) return minutos + ' min por caja';
        return minutos + ' min ' + resto + ' s por caja';
    }
    document.getElementById('mdTiempoLocal').textContent = mostrarTiempoArmado(p.tiempo_armado_caja_local);
    document.getElementById('mdTiempoSupermercado').textContent = mostrarTiempoArmado(p.tiempo_armado_caja_supermercado);

    document.getElementById('mdFechaProd').textContent = p.fecha_produccion || '—';
    document.getElementById('mdFechaVenc').textContent = p.fecha_vencimiento || '—';

    var estadoEl = document.getElementById('mdEstadoVenc');
    if(p.fecha_vencimiento){
        var dias = diasHasta(p.fecha_vencimiento);
        if(dias < 0){
            estadoEl.innerHTML = '<span style="color:#c0312b;">🔴 Vencido</span>';
        } else if(dias <= 30){
            estadoEl.innerHTML = '<span style="color:#b9690e;">🟠 Próximo a vencer (' + dias + 'd)</span>';
        } else {
            estadoEl.innerHTML = '<span style="color:#1c7c4d;">🟢 Vigente (' + dias + 'd)</span>';
        }
    } else {
        estadoEl.textContent = '—';
    }

    document.getElementById('mdBarcode').textContent = p.barcode || '—';
    document.getElementById('mdBoxBarcode').textContent = p.box_barcode || '—';

    // Logística
    var logBox = document.getElementById('mdLogistica');
    if(p.logistic){
        var l = p.logistic;
        logBox.innerHTML =
            fila('Dimensiones (LxAxA cm)', (l.largo_cm ?? '—') + ' x ' + (l.ancho_cm ?? '—') + ' x ' + (l.alto_cm ?? '—')) +
            fila('Peso por caja', (l.peso_caja != null ? l.peso_caja + ' kg' : '—')) +
            fila('Máx. cajas por pallet', l.max_cajas_pallet ?? '—') +
            fila('Máx. niveles', l.max_niveles ?? '—') +
            fila('Altura máx. de pallet', (l.altura_maxima_pallet != null ? l.altura_maxima_pallet + ' cm' : '—')) +
            fila('Permite mezcla', l.permite_mezcla ? 'Sí' : 'No') +
            fila('Orientación', l.orientacion || '—') +
            fila('Activo', l.activo ? 'Sí' : 'No');
    } else {
        logBox.innerHTML = '<div class="pv-modal-note">Este producto aún no tiene datos de logística registrados.</div>';
    }

    /* ---- Complementos visuales de la ficha (solo presentación; se ejecuta después de la lógica original) ---- */
    (function(){
        function el(id){ return document.getElementById(id); }
        function fmtFecha(f){
            if(!f) return '—';
            var m = String(f).match(/^(\d{4})-(\d{2})-(\d{2})/);
            if(m) return m[3] + '/' + m[2] + '/' + m[1];
            var d = new Date(f);
            if(isNaN(d.getTime())) return String(f);
            return ('0' + d.getDate()).slice(-2) + '/' + ('0' + (d.getMonth() + 1)).slice(-2) + '/' + d.getFullYear();
        }
        function num2(v){
            var n = Number(v);
            return (v === null || v === undefined || v === '' || !Number.isFinite(n)) ? '—' : n.toFixed(2);
        }
        function setBtn(b, url){
            if(url){ b.disabled = false; b.title = ''; b.onclick = function(){ window.location.href = url; }; }
            else   { b.disabled = true;  b.title = 'Disponible próximamente'; b.onclick = null; }
        }

        // Cabecera de la ficha
        el('mdTitulo').textContent = p.nombre || '—';
        el('mdSkuHero').textContent = p.sku || '—';
        var desc = el('mdDesc'); desc.textContent = p.descripcion || '';

        var chip = el('mdChip');
        if(p.categoria){ el('mdChipTxt').textContent = p.categoria; chip.style.display = ''; } else { chip.style.display = 'none'; }

        var marca = el('mdMarca');
        marca.onerror = function(){ marca.style.display = 'none'; };
        if(p.marca_logo){ marca.src = p.marca_logo; marca.style.display = ''; } else { marca.removeAttribute('src'); marca.style.display = 'none'; }

        var zoom = el('mdZoom');
        if(p.imagen){ zoom.style.display = ''; zoom.onclick = function(){ window.open(p.imagen, '_blank', 'noopener'); }; }
        else { zoom.style.display = 'none'; zoom.onclick = null; }

        // Información general
        var peso = p.peso;
        if(!peso){
            var mp = String(p.nombre || '').match(/(\d+(?:[.,]\d+)?)\s*(kg|gr?s?|ml|lts?|l)\b/i);
            if(mp){
                var u = mp[2].toLowerCase();
                u = (u === 'kg') ? 'kg' : (u === 'ml') ? 'ml' : (u.charAt(0) === 'l') ? 'L' : 'g';
                peso = mp[1] + ' ' + u;
            }
        }
        el('mdPeso').textContent = peso || '—';

        var rot = String(p.rotacion || '').replace(/_/g, ' ').toUpperCase();
        var rotEl = el('mdRotacion');
        rotEl.textContent = rot || '—';
        rotEl.className = 'pv-md-pill' + (rot.indexOf('BAJA') > -1 ? ' bad' : rot.indexOf('MEDIA') > -1 ? ' warn' : rot.indexOf('ALTA') > -1 ? ' ok' : '');

        // Stock y estado
        el('mdStock').textContent = num2(p.stock);
        el('mdStockMin').textContent = num2(p.stock_minimo);
        var stk = Number(p.stock) || 0, mn = Number(p.stock_minimo) || 0;
        var est = el('mdEstadoStock'), tile = el('mdTileEstado');
        if(stk <= 0){ est.textContent = '● Sin stock'; est.className = 'pv-md-pill bad'; tile.className = 'pv-md-tile t-red'; }
        else if(stk <= mn){ est.textContent = '● Stock bajo'; est.className = 'pv-md-pill warn'; tile.className = 'pv-md-tile t-amber'; }
        else { est.textContent = '● Disponible'; est.className = 'pv-md-pill ok'; tile.className = 'pv-md-tile t-green'; }

        // Vencimiento
        el('mdFechaProd').textContent = fmtFecha(p.fecha_produccion);
        el('mdFechaVenc').textContent = fmtFecha(p.fecha_vencimiento);
        var ev = el('mdEstadoVenc');
        if(p.fecha_vencimiento){
            var dd = diasHasta(p.fecha_vencimiento);
            ev.style.display = '';
            if(dd < 0){ ev.textContent = 'Vencido hace ' + Math.abs(dd) + (Math.abs(dd) === 1 ? ' día' : ' días'); ev.className = 'pv-md-pill bad'; }
            else if(dd === 0){ ev.textContent = 'Vence hoy'; ev.className = 'pv-md-pill warn'; }
            else { ev.textContent = (dd === 1 ? 'Falta 1 día' : 'Faltan ' + dd + ' días'); ev.className = 'pv-md-pill ' + (dd <= 30 ? 'warn' : 'ok'); }
        } else { ev.style.display = 'none'; }

        // Botones de acción
        var bE = el('mdBtnEditar');
        if(p.edit_url){ bE.href = p.edit_url; bE.style.display = ''; } else { bE.style.display = 'none'; }
        setBtn(el('mdBtnMov'), p.url_movimientos);
        setBtn(el('mdBtnUbi'), p.url_ubicaciones);

        // Estado inicial de la ficha
        el('mdMas').open = false;
        var cuerpo = document.querySelector('#modalDetalle .pv-modal-body');
        if(cuerpo) cuerpo.scrollTop = 0;
    })();

    document.getElementById('modalDetalle').style.display = 'flex';
    document.getElementById('modalDetalle').setAttribute('aria-hidden', 'false');
}

function cerrarDetalle(){
    document.getElementById('modalDetalle').style.display = 'none';
    document.getElementById('modalDetalle').setAttribute('aria-hidden', 'true');
}

document.getElementById('modalDetalle').addEventListener('click', function(e){
    if(e.target === this) cerrarDetalle();
});
document.addEventListener('keydown', function(e){
    if(e.key === 'Escape') cerrarDetalle();
});

/* =========================================================
   Análisis de rotación: frecuencia de pedidos con despacho
========================================================= */
var datosRotacion = @json($rotacionAnalisis ?? []);
var materiasPrimasPorProducto = @json($materiasPrimasPorProducto ?? []);
var productosRotacion = @json($productosRotacionJson);
var rotacionOrden = {campo:'salidas', direccion:'desc'};
var rotacionListaVisible = [];

function clasificarRotacion(salidas, dias){
    if(!salidas) return {codigo:'SIN_SALIDAS', texto:'Sin salidas', clase:'none', frecuencia:0};
    var frecuencia = salidas * 30 / dias;
    if(frecuencia >= 8) return {codigo:'ALTA', texto:'Alta', clase:'high', frecuencia:frecuencia};
    if(frecuencia >= 3) return {codigo:'MEDIA', texto:'Media', clase:'mid', frecuencia:frecuencia};
    return {codigo:'BAJA', texto:'Baja', clase:'low', frecuencia:frecuencia};
}
function clasificarStockProducto(stock, minimo){
    if(stock <= 0) return 'SIN_STOCK';
    if(stock <= minimo) return 'BAJO';
    if(stock <= minimo * 2) return 'MEDIO';
    return 'ALTO';
}
function escaparHtmlRotacion(valor){
    return String(valor == null ? '' : valor).replace(/[&<>"']/g, function(c){
        return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c];
    });
}
function ordenarRotacion(lista){
    var campo = rotacionOrden.campo, dir = rotacionOrden.direccion === 'asc' ? 1 : -1;
    return lista.sort(function(a,b){
        var x, y;
        if(campo === 'nombre' || campo === 'sku'){
            x = String(a.producto[campo] || '').toLocaleLowerCase('es');
            y = String(b.producto[campo] || '').toLocaleLowerCase('es');
            return x.localeCompare(y, 'es') * dir;
        }
        x = Number(campo === 'stock' ? a.producto.stock : campo === 'salidas' ? a.salidas : campo === 'unidades' ? a.unidades : a.clase.frecuencia);
        y = Number(campo === 'stock' ? b.producto.stock : campo === 'salidas' ? b.salidas : campo === 'unidades' ? b.unidades : b.clase.frecuencia);
        return (x-y) * dir;
    });
}
function renderAnalisisRotacion(){
    var dias = parseInt(document.getElementById('pvRotationPeriod').value, 10) || 90;
    var filtro = document.getElementById('pvRotationFilter').value;
    var filtroStock = document.getElementById('pvRotationStockFilter').value;
    var termino = (document.getElementById('pvRotationSearch').value || '').trim().toLowerCase();
    var conteos = {ALTA:0, MEDIA:0, BAJA:0, SIN_SALIDAS:0};
    var lista = productosRotacion.map(function(p){
        var dato = (datosRotacion[p.id] && datosRotacion[p.id][dias]) ? datosRotacion[p.id][dias] : {salidas:0, unidades:0};
        var clase = clasificarRotacion(Number(dato.salidas || 0), dias);
        conteos[clase.codigo]++;
        return {producto:p, salidas:Number(dato.salidas || 0), unidades:Number(dato.unidades || 0), clase:clase, stockNivel:clasificarStockProducto(p.stock,p.stock_minimo)};
    });
    document.getElementById('pvRotHigh').textContent = conteos.ALTA;
    document.getElementById('pvRotMid').textContent = conteos.MEDIA;
    document.getElementById('pvRotLow').textContent = conteos.BAJA;
    document.getElementById('pvRotNone').textContent = conteos.SIN_SALIDAS;
    lista = lista.filter(function(x){
        var texto = (x.producto.nombre + ' ' + (x.producto.sku || '')).toLowerCase();
        return (filtro === 'TODOS' || filtro === x.clase.codigo) &&
            (filtroStock === 'TODOS' || filtroStock === x.stockNivel) &&
            (!termino || texto.indexOf(termino) !== -1);
    });
    lista = ordenarRotacion(lista);
    rotacionListaVisible = lista;
    var tbody = document.getElementById('pvRotationBody');
    tbody.innerHTML = lista.map(function(x){
        return '<tr>' +
            '<td><strong>' + escaparHtmlRotacion(x.producto.nombre) + '</strong></td>' +
            '<td class="pv-mono">' + escaparHtmlRotacion(x.producto.sku || '—') + '</td>' +
            '<td class="pv-mono">' + escaparHtmlRotacion(x.producto.fecha_vencimiento || '—') + '</td>' +
            '<td class="pv-mono">' + x.producto.stock.toLocaleString('es-PE',{maximumFractionDigits:2}) + '</td>' +
            '<td><strong>' + x.salidas.toLocaleString('es-PE') + '</strong></td>' +
            '<td class="pv-mono">' + x.unidades.toLocaleString('es-PE', {maximumFractionDigits:2}) + '</td>' +
            '<td>' + x.clase.frecuencia.toLocaleString('es-PE', {minimumFractionDigits:1, maximumFractionDigits:1}) + '</td>' +
            '<td><span class="pv-rotation-badge ' + x.clase.clase + '">' + x.clase.texto + '</span></td>' +
            '<td><button type="button" class="pv-rotation-mp" data-product-id="' + escaparHtmlRotacion(x.producto.id) + '">Consultar MP</button></td>' +
            '</tr>';
    }).join('');
    document.getElementById('pvRotationEmpty').hidden = lista.length > 0;
    document.querySelectorAll('.pv-rotation-table th[data-sort]').forEach(function(th){
        var active = th.dataset.sort === rotacionOrden.campo;
        var ind = th.querySelector('.sort-ind');
        if(ind) ind.textContent = active ? (rotacionOrden.direccion === 'asc' ? '↑' : '↓') : '↕';
    });
}
function consultarMateriasPrimas(productoId){
    var producto = productosRotacion.find(function(p){ return String(p.id) === String(productoId); });
    var lista = materiasPrimasPorProducto[String(productoId)] || [];
    document.getElementById('pvMpTitle').textContent = 'Materias primas relacionadas';
    document.getElementById('pvMpSubtitle').textContent = producto ? producto.nombre + ' · SKU ' + (producto.sku || '—') : 'Historial de órdenes de producción';
    var box = document.getElementById('pvMpContent');
    if(!lista.length){
        box.innerHTML = '<div class="pv-mp-empty">No se encontraron materias primas registradas en órdenes de producción para este producto.</div>';
    } else {
        box.innerHTML = '<table class="pv-mp-table"><thead><tr><th>Código</th><th>Materia prima</th><th>Categoría</th><th>Proveedor</th><th>Stock actual</th><th>Stock mínimo</th><th>Unidad</th><th>Órdenes</th><th>Consumido histórico</th><th>Estado</th></tr></thead><tbody>' + lista.map(function(mp){
            var cls = Number(mp.stock) <= 0 ? 'pv-mp-stock-zero' : (Number(mp.stock) <= Number(mp.minimum_stock) ? 'pv-mp-stock-low' : 'pv-mp-stock-ok');
            var estado = Number(mp.stock) <= 0 ? 'Sin stock' : (Number(mp.stock) <= Number(mp.minimum_stock) ? 'Stock bajo' : 'Disponible');
            return '<tr><td class="pv-mono">'+escaparHtmlRotacion(mp.code || '—')+'</td><td><strong>'+escaparHtmlRotacion(mp.name || '—')+'</strong></td><td>'+escaparHtmlRotacion(mp.category || '—')+'</td><td>'+escaparHtmlRotacion(mp.supplier || '—')+'</td><td class="'+cls+'">'+Number(mp.stock || 0).toLocaleString('es-PE')+'</td><td>'+Number(mp.minimum_stock || 0).toLocaleString('es-PE')+'</td><td>'+escaparHtmlRotacion(mp.unit || '—')+'</td><td>'+Number(mp.ordenes || 0)+'</td><td>'+Number(mp.consumido_historico || 0).toLocaleString('es-PE',{maximumFractionDigits:2})+'</td><td class="'+cls+'">'+estado+'</td></tr>';
        }).join('') + '</tbody></table><p class="pv-rotation-foot">Datos obtenidos de órdenes de producción históricas. No representan una fórmula fija de consumo del producto.</p>';
    }
    var modal = document.getElementById('modalMateriasPrimasProducto');
    modal.style.display = 'flex'; modal.setAttribute('aria-hidden','false');
}
function cerrarMateriasPrimas(){
    var modal = document.getElementById('modalMateriasPrimasProducto');
    modal.style.display = 'none'; modal.setAttribute('aria-hidden','true');
}
function imprimirAnalisisRotacion(){
    var periodo = document.getElementById('pvRotationPeriod');
    var filtro = document.getElementById('pvRotationFilter');
    var stock = document.getElementById('pvRotationStockFilter');
    var busqueda = document.getElementById('pvRotationSearch').value || '';
    var titulos = {30:'Últimos 30 días',60:'Últimos 60 días',90:'Últimos 90 días',180:'Últimos 180 días'};
    var filas = rotacionListaVisible.map(function(x){
        return '<tr><td>'+escaparHtmlRotacion(x.producto.nombre)+'</td><td>'+escaparHtmlRotacion(x.producto.sku||'—')+'</td><td>'+escaparHtmlRotacion(x.producto.fecha_vencimiento||'—')+'</td><td>'+x.producto.stock+'</td><td>'+x.salidas+'</td><td>'+x.unidades.toLocaleString('es-PE')+'</td><td>'+x.clase.frecuencia.toFixed(1)+'</td><td>'+x.clase.texto+'</td></tr>';
    }).join('');
    var html = '<!doctype html><html><head><meta charset="utf-8"><title>Reporte de rotación DISTAN ERP</title><style>body{font-family:Arial,sans-serif;color:#172033;padding:22px}h1{font-size:20px;margin:0 0 5px}.meta{font-size:11px;color:#526078;margin-bottom:16px}table{width:100%;border-collapse:collapse}th,td{border:1px solid #d9e0ea;padding:7px;text-align:left;font-size:10px}th{background:#edf2f8;text-transform:uppercase}footer{margin-top:14px;font-size:10px;color:#64748b}@page{size:landscape;margin:12mm}</style></head><body><h1>DISTAN ERP · Reporte de análisis de rotación</h1><div class="meta">Periodo: '+titulos[periodo.value]+' · Rotación: '+filtro.options[filtro.selectedIndex].text+' · Stock: '+stock.options[stock.selectedIndex].text+' · Búsqueda: '+escaparHtmlRotacion(busqueda||'Todas')+' · Generado: '+new Date().toLocaleString('es-PE')+'</div><table><thead><tr><th>Producto</th><th>SKU</th><th>Fecha de vencimiento</th><th>Stock actual</th><th>Pedidos con salida</th><th>Unidades despachadas</th><th>Frecuencia / 30 días</th><th>Clasificación</th></tr></thead><tbody>'+filas+'</tbody></table><footer>La frecuencia se calcula según pedidos distintos con despacho real. La consulta de materias primas se basa en órdenes de producción históricas y no constituye una fórmula fija.</footer><script>window.onload=function(){window.print();};<\/script></body></html>';
    var w = window.open('', '_blank');
    if(!w){ alert('El navegador bloqueó la ventana de impresión. Permite las ventanas emergentes para este sitio.'); return; }
    w.document.open(); w.document.write(html); w.document.close();
}

function abrirAnalisisRotacion(){
    var modal = document.getElementById('modalAnalisisRotacion');
    modal.style.display = 'flex';
    modal.setAttribute('aria-hidden', 'false');
    renderAnalisisRotacion();
}
function cerrarAnalisisRotacion(){
    var modal = document.getElementById('modalAnalisisRotacion');
    modal.style.display = 'none';
    modal.setAttribute('aria-hidden', 'true');
}

document.getElementById('pvRotationPeriod').addEventListener('change', renderAnalisisRotacion);
document.getElementById('pvRotationFilter').addEventListener('change', renderAnalisisRotacion);
document.getElementById('pvRotationSearch').addEventListener('input', renderAnalisisRotacion);
document.getElementById('pvRotationStockFilter').addEventListener('change', renderAnalisisRotacion);
document.querySelectorAll('.pv-rotation-table th[data-sort]').forEach(function(th){
    th.addEventListener('click', function(){
        var campo = th.dataset.sort;
        if(rotacionOrden.campo === campo) rotacionOrden.direccion = rotacionOrden.direccion === 'asc' ? 'desc' : 'asc';
        else { rotacionOrden.campo = campo; rotacionOrden.direccion = (campo === 'nombre' || campo === 'sku') ? 'asc' : 'desc'; }
        renderAnalisisRotacion();
    });
});
document.getElementById('pvRotationBody').addEventListener('click', function(e){
    var btn = e.target.closest('.pv-rotation-mp');
    if(btn) consultarMateriasPrimas(btn.dataset.productId);
});
document.getElementById('modalMateriasPrimasProducto').addEventListener('click', function(e){ if(e.target === this) cerrarMateriasPrimas(); });
document.getElementById('modalAnalisisRotacion').addEventListener('click', function(e){ if(e.target === this) cerrarAnalisisRotacion(); });
document.addEventListener('keydown', function(e){ if(e.key === 'Escape') cerrarAnalisisRotacion(); });

/* =========================================================
   Listado: pestañas, búsqueda, orden, paginación y menú ⋮
========================================================= */
(function(){
    var tbody = document.getElementById('pvBody');
    if(!tbody) return;

    var PER_PAGE = {{ $perPage }};
    var rows    = Array.prototype.slice.call(tbody.querySelectorAll('tr.pv-row'));
    var tabs    = document.querySelectorAll('.pv-tab');
    var search  = document.getElementById('pvSearch');
    var sortSel = document.getElementById('pvSort');
    var countEl = document.getElementById('pvCount');
    var infoEl  = document.getElementById('pvInfo');
    var pager   = document.getElementById('pvPager');
    var noRes   = document.getElementById('pvNoResults');
    var checkAll= document.getElementById('pvCheckAll');

    var activeTab = document.querySelector('.pv-tab.active');
    var state = { cat: activeTab ? activeTab.dataset.cat : '', page: 1, sort: '' };

    function norm(s){
        return (s || '').toString().toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
    }

    function comparator(){
        switch(state.sort){
            case 'nombre-asc': return function(a,b){ return a.dataset.nombre.localeCompare(b.dataset.nombre, 'es'); };
            case 'stock-asc':  return function(a,b){ return a.dataset.stock - b.dataset.stock; };
            case 'stock-desc': return function(a,b){ return b.dataset.stock - a.dataset.stock; };
            case 'rot-desc':   return function(a,b){ return b.dataset.rot - a.dataset.rot; };
            case 'venc-asc':   return function(a,b){
                var x = +a.dataset.venc || Infinity, y = +b.dataset.venc || Infinity;
                return x === y ? 0 : (x < y ? -1 : 1);
            };
            default:           return function(a,b){ return a.dataset.idx - b.dataset.idx; };
        }
    }

    function pageList(cur, total, sib){
        var set = {}; set[1] = true; set[total] = true;
        for(var i = cur - sib; i <= cur + sib; i++){ if(i >= 1 && i <= total) set[i] = true; }
        var arr = Object.keys(set).map(Number).sort(function(a,b){ return a-b; });
        var out = [], prev = 0;
        arr.forEach(function(n){
            if(prev && n - prev > 1) out.push('…');
            out.push(n); prev = n;
        });
        return out;
    }

    function renderPager(pages){
        var sib = window.matchMedia('(max-width:600px)').matches ? 1 : 2;
        var h = '<button class="pv-pg" data-p="' + (state.page-1) + '"' + (state.page<=1 ? ' disabled' : '') + '>‹</button>';
        pageList(state.page, pages, sib).forEach(function(n){
            if(n === '…'){ h += '<span class="pv-dots">…</span>'; }
            else { h += '<button class="pv-pg' + (n === state.page ? ' active' : '') + '" data-p="' + n + '">' + n + '</button>'; }
        });
        h += '<button class="pv-pg" data-p="' + (state.page+1) + '"' + (state.page>=pages ? ' disabled' : '') + '>›</button>';
        pager.innerHTML = h;
    }

    function updateSelected(){
        var n = tbody.querySelectorAll('.pv-chk:checked').length;
        var base = infoEl.dataset.base || '';
        infoEl.textContent = base + (n ? '  ·  ' + n + ' seleccionado' + (n > 1 ? 's' : '') : '');
    }

    function apply(){
        var term = norm(search.value.trim());
        var list = rows.filter(function(r){
            return (!state.cat || r.dataset.cat === state.cat) &&
                   (!term || r.dataset.search.indexOf(term) !== -1);
        });
        list.sort(comparator());

        var pages = Math.max(1, Math.ceil(list.length / PER_PAGE));
        if(state.page > pages) state.page = pages;
        var start = (state.page - 1) * PER_PAGE;

        rows.forEach(function(r){ r.hidden = true; });
        list.forEach(function(r, i){
            tbody.appendChild(r);
            r.hidden = !(i >= start && i < start + PER_PAGE);
        });

        countEl.textContent = list.length + ' producto' + (list.length === 1 ? '' : 's');
        noRes.hidden = list.length > 0;
        pager.style.display = list.length ? '' : 'none';

        var desde = list.length ? start + 1 : 0;
        var hasta = Math.min(start + PER_PAGE, list.length);
        infoEl.dataset.base = 'Mostrando ' + desde + ' a ' + hasta + ' de ' + list.length + ' productos';
        if(checkAll) checkAll.checked = false;
        updateSelected();
        renderPager(pages);
    }

    tabs.forEach(function(t){
        t.addEventListener('click', function(){
            tabs.forEach(function(x){ x.classList.remove('active'); });
            t.classList.add('active');
            t.scrollIntoView({ block:'nearest', inline:'center', behavior:'smooth' });
            state.cat = t.dataset.cat;
            state.page = 1;
            apply();
        });
    });

    search.addEventListener('input', function(){ state.page = 1; apply(); });
    sortSel.addEventListener('change', function(){ state.sort = sortSel.value; state.page = 1; apply(); });

    pager.addEventListener('click', function(e){
        var b = e.target.closest('.pv-pg');
        if(!b || b.disabled) return;
        state.page = parseInt(b.dataset.p, 10);
        apply();
        var panel = document.querySelector('.pv-panel');
        if(panel) panel.scrollIntoView({ behavior:'smooth', block:'start' });
    });

    if(checkAll){
        checkAll.addEventListener('change', function(){
            rows.forEach(function(r){
                if(!r.hidden){ r.querySelector('.pv-chk').checked = checkAll.checked; }
            });
            updateSelected();
        });
    }
    tbody.addEventListener('change', function(e){
        if(e.target.classList.contains('pv-chk')) updateSelected();
    });

    /* Menú ⋮ (posición fija para que no lo recorte el scroll de la tabla) */
    function closeMenus(){
        document.querySelectorAll('.pv-menu.open').forEach(function(m){ m.classList.remove('open'); });
    }
    document.addEventListener('click', function(e){
        var btn = e.target.closest('.pv-more');
        if(!btn){
            if(!e.target.closest('.pv-menu')) closeMenus();
            return;
        }
        var menu = btn.parentElement.querySelector('.pv-menu');
        var wasOpen = menu.classList.contains('open');
        closeMenus();
        if(wasOpen) return;

        menu.classList.add('open');
        var r = btn.getBoundingClientRect();
        var left = Math.max(8, Math.min(r.right - menu.offsetWidth, window.innerWidth - menu.offsetWidth - 8));
        var top  = r.bottom + 4;
        if(top + menu.offsetHeight > window.innerHeight - 8){ top = r.top - menu.offsetHeight - 4; }
        menu.style.left = left + 'px';
        menu.style.top  = Math.max(8, top) + 'px';
    });
    window.addEventListener('scroll', closeMenus, true);
    window.addEventListener('resize', closeMenus);

    apply();
})();
</script>

@endsection
