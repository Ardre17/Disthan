@extends('layouts.app')

@section('content')

@php
    $mcEsAdmin = strtolower(trim((string) (auth()->user()->role ?? ''))) === 'admin';

    // Rutas opcionales (si no existen, el bloque correspondiente simplemente no se dibuja)
    $mcRutaProgreso = \Illuminate\Support\Facades\Route::has('preparation.orders.preparation.progress') ? route('preparation.orders.preparation.progress', $order) : null;
    $mcHayConfirm   = \Illuminate\Support\Facades\Route::has('preparation.confirmInformation') && \Illuminate\Support\Facades\Route::has('preparation.migrateConfirmedInformation');
    $mcRutaPdf      = \Illuminate\Support\Facades\Route::has('orders.pdf') ? route('orders.pdf', $order) : null;
    $mcHayEtiqueta  = \Illuminate\Support\Facades\Route::has('orders.etiqueta.local');

    // Icono de pestaña e imagen animada de carga (igual que las demás vistas)
    $erpLogoUrl = null;
    $erpLogoSvg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><defs><linearGradient id="erpLogoGrad" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#2b8cff"/><stop offset="1" stop-color="#1243a8"/></linearGradient></defs><rect width="64" height="64" rx="15" fill="url(#erpLogoGrad)"/><path fill="#fff" fill-rule="evenodd" d="M17 14h15.5a18 18 0 0 1 0 36H17zM27.5 23.2v17.6h5a8.8 8.8 0 0 0 0-17.6z"/></svg>';
    $erpFavicon = $erpLogoUrl ?: 'data:image/svg+xml,' . rawurlencode($erpLogoSvg);
@endphp

<style>
/* ══════════════════════════════════════════════════════════
   CONTROL DE MUESTRA · mismo diseño que Pedido local (prefijo lc-)
══════════════════════════════════════════════════════════ */
.lc{
    --lc-navy:#1e3a5f; --lc-blue:#1d7ff2; --lc-blue-soft:#eaf2ff;
    --lc-green:#16a34a; --lc-orange:#f59e0b; --lc-red:#ef4444;
    --lc-text:#0f172a; --lc-muted:#64748b; --lc-line:#e2e8f0; --lc-bg:#f8fafc;
    --lc-mono:'JetBrains Mono',ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;
    color:var(--lc-text);
    padding:clamp(12px,1.5vw,22px);background:#f4f7fb;min-height:100vh;
}
.lc *{box-sizing:border-box;}
.lc-i{width:16px;height:16px;flex-shrink:0;}
.lc-num{font-family:var(--lc-mono);font-variant-numeric:tabular-nums;}
.lc-card{background:#fff;border:1px solid var(--lc-line);border-radius:14px;box-shadow:0 1px 2px rgba(15,23,42,.04);}
.lc-chip{display:inline-flex;align-items:center;gap:5px;padding:3px 11px;border-radius:7px;font-size:11.5px;font-weight:700;white-space:nowrap;}
.lc-chip.sm{padding:2px 8px;font-size:10.5px;}

/* Alertas */
.lc-al{border-radius:9px;padding:9px 12px;font-size:12.5px;margin-bottom:12px;display:flex;align-items:center;gap:8px;border:1px solid;}
.lc-al.ok{background:#f0fdf4;border-color:#bbf7d0;color:#15803d;}
.lc-al.warn{background:#fef3c7;border-color:#fde68a;color:#b45309;}
.lc-al.err{background:#fff1f2;border-color:#fecdd3;color:#be123c;}

/* Cabecera */
.lc-crumb{font-size:12.5px;color:var(--lc-muted);margin-bottom:10px;}
.lc-crumb b{color:var(--lc-text);font-weight:600;}
.lc-head{display:flex;justify-content:space-between;align-items:center;gap:14px;flex-wrap:wrap;margin-bottom:14px;}
.lc-head-l{display:flex;align-items:center;gap:14px;}
.lc-logo{width:56px;height:56px;border-radius:14px;background:#e3eefc;color:var(--lc-blue);display:flex;align-items:center;justify-content:center;flex-shrink:0;}
.lc-logo .lc-i{width:28px;height:28px;}
.lc-title{font-size:24px;font-weight:800;color:var(--lc-navy);margin:0;line-height:1.1;letter-spacing:-.3px;}
.lc-sub{font-size:13px;color:var(--lc-muted);margin-top:4px;}
.lc-head-r{display:flex;gap:8px;flex-wrap:wrap;align-items:center;}
.lc-btn{display:inline-flex;align-items:center;gap:7px;padding:10px 16px;border-radius:9px;font-size:13px;font-weight:700;cursor:pointer;text-decoration:none;border:1px solid transparent;font-family:inherit;transition:filter .15s,background .15s;}
.lc-btn:hover{filter:brightness(.95);}
.lc-btn.blue{background:var(--lc-blue);color:#fff;}
.lc-btn.green{background:#16a34a;color:#fff;}
.lc-btn.purple{background:#7c3aed;color:#fff;}
.lc-btn.white{background:#fff;color:var(--lc-blue);border-color:#cfe0fb;}
.lc-btn.sm{padding:8px 13px;font-size:12px;}
.lc-btn:disabled{opacity:.55;cursor:wait;}

/* KPIs */
.lc-kpis{display:grid;grid-template-columns:repeat(5,1fr);gap:12px;margin-bottom:14px;}
@media(max-width:1100px){.lc-kpis{grid-template-columns:repeat(3,1fr);}}
@media(max-width:620px){.lc-kpis{grid-template-columns:1fr 1fr;}}
.lc-k{display:flex;align-items:center;gap:12px;border-radius:14px;padding:13px 14px;background:#fff;border:1px solid var(--lc-line);}
.lc-k-ic{width:48px;height:48px;border-radius:12px;display:flex;align-items:center;justify-content:center;flex-shrink:0;}
.lc-k-ic .lc-i{width:24px;height:24px;}
.lc-k small.l{display:block;font-size:12px;font-weight:700;color:#334155;}
.lc-k b{display:block;font-size:24px;font-weight:800;line-height:1.1;font-family:var(--lc-mono);}
.lc-k small.s{font-size:11px;color:var(--lc-muted);}
.lc-k.t-blue .lc-k-ic{background:#dbeafe;color:#2563eb;}.lc-k.t-blue{background:#f3f8ff;border-color:#dbe8ff;}
.lc-k.t-green .lc-k-ic{background:#d1fae5;color:#16a34a;}.lc-k.t-green{background:#f1fcf5;border-color:#c9f0d5;}.lc-k.t-green b{color:#15803d;}
.lc-k.t-red .lc-k-ic{background:#fee2e2;color:#dc2626;}.lc-k.t-red{background:#fff4f4;border-color:#fecaca;}.lc-k.t-red b{color:#b91c1c;}
.lc-k.t-orange .lc-k-ic{background:#fde9c4;color:#d97706;}.lc-k.t-orange{background:#fff9ee;border-color:#fde7b0;}.lc-k.t-orange b{color:#b45309;}
.lc-k.t-navy .lc-k-ic{background:#dbe5f5;color:#1e3a5f;}.lc-k.t-navy{background:#f0f6ff;border-color:#d3e1f7;}.lc-k.t-navy b{color:var(--lc-navy);}

/* Franja: personal que armó + tiempo de armado */
.lc-band{display:flex;justify-content:space-between;align-items:center;gap:14px;flex-wrap:wrap;padding:12px 18px;margin-bottom:14px;}
.lc-band-l{display:flex;align-items:center;gap:12px;min-width:0;}
.lc-band-ic{width:42px;height:42px;border-radius:11px;background:#e8f0fe;color:var(--lc-blue);display:flex;align-items:center;justify-content:center;flex-shrink:0;}
.lc-band-ic .lc-i{width:22px;height:22px;}
.lc-band small.k{display:block;font-size:9.5px;font-weight:700;letter-spacing:.06em;color:#64748b;text-transform:uppercase;}
.lc-band b{display:block;font-size:15px;font-weight:800;margin-top:1px;}
.lc-band .names{font-size:10.5px;color:#94a3b8;margin-top:1px;max-width:560px;}
.lc-band-r{display:flex;gap:8px;flex-wrap:wrap;}
.lc-pill{display:inline-flex;align-items:center;gap:6px;border:1px solid #cfe0fb;background:#f3f8ff;border-radius:99px;padding:6px 13px;font-size:11.5px;font-weight:700;color:#1d4ed8;white-space:nowrap;}
.lc-pill .lc-i{width:14px;height:14px;}
.lc-pill.time{background:#fff7e6;border-color:#fde7b0;color:#b45309;}
.lc-pill.time b{display:inline;font-size:12.5px;margin:0;}

/* Armado en vivo (sincronización con la preparación) */
.distan-prep-live{margin:0 0 14px;padding:14px 16px;background:#eff6ff;border:1px solid #bfdbfe;border-radius:12px;color:#1e3a8a;display:flex;gap:16px;align-items:center;justify-content:space-between;flex-wrap:wrap}
.distan-prep-live .dpl-title{font-weight:800;font-size:13px;display:flex;align-items:center;gap:7px}
.distan-prep-live .dpl-led{width:9px;height:9px;border-radius:50%;background:#22c55e;animation:lcBlink 1.4s infinite}
.distan-prep-live .dpl-sub{font-size:11px;color:#475569;margin-top:3px}
.distan-prep-live .dpl-stats{display:flex;gap:14px;flex-wrap:wrap}.distan-prep-live .dpl-stat{font-size:12px;color:#334155}.distan-prep-live .dpl-stat b{font-size:15px;color:#0f172a;margin-left:4px;font-family:var(--lc-mono)}
.distan-prep-live .dpl-progress{height:7px;background:#dbeafe;border-radius:99px;overflow:hidden;flex:1;min-width:120px}.distan-prep-live .dpl-progress i{display:block;height:100%;background:#2563eb;width:0;transition:width .25s}
.distan-prep-live .dpl-pct{font-weight:800;font-size:13px;min-width:42px;text-align:right;font-family:var(--lc-mono)}
.distan-prep-tag{display:inline-flex;align-items:center;gap:4px;margin-top:4px;padding:2px 7px;border-radius:99px;background:#dbeafe;color:#1d4ed8;font-size:10px;font-weight:700;white-space:nowrap}
.distan-prep-tag.partial{background:#fef3c7;color:#92400e}.distan-prep-tag.done{background:#dcfce7;color:#166534}
.distan-confirm-box{display:block;width:100%;box-sizing:border-box;margin:4px 0 0;padding:10px 14px;border:1px solid #dbe5f0;border-radius:10px;background:#f8fbff;font-size:12px;color:#334155;line-height:1.55;}
.distan-confirm-box .dcb-actions{display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin-top:8px}
.distan-confirm-box .dcb-migrate{border:0;border-radius:7px;padding:8px 13px;background:#1d4ed8;color:#fff;font-weight:750;cursor:pointer;font-size:11px}
.distan-confirm-box .dcb-migrate:disabled{opacity:.55;cursor:wait}
.distan-confirm-box .dcb-btn{border:0;border-radius:7px;padding:7px 11px;background:#15803d;color:#fff;font-weight:750;cursor:pointer;font-size:11px;}
.distan-confirm-box .dcb-btn:disabled{opacity:.55;cursor:wait;}
.distan-confirm-box .dcb-ok{color:#166534;font-weight:750;}
.distan-confirm-box .dcb-wait{color:#92400e;font-weight:700;}
@keyframes lcBlink{0%,100%{opacity:1;}50%{opacity:.2;}}

/* Tarjeta principal */
.lc-main{margin-bottom:14px;overflow:hidden;}
.lc-oh{display:flex;justify-content:space-between;gap:14px;flex-wrap:wrap;align-items:flex-start;padding:16px 18px 6px;}
.lc-oh-l{display:flex;gap:13px;align-items:flex-start;min-width:0;}
.lc-oh-ic{width:48px;height:48px;border-radius:12px;background:#e8f0fe;color:var(--lc-blue);display:flex;align-items:center;justify-content:center;flex-shrink:0;}
.lc-oh-ic .lc-i{width:24px;height:24px;}
.lc-oh-t{display:flex;align-items:center;gap:10px;flex-wrap:wrap;}
.lc-oh-t strong{font-size:20px;font-weight:800;color:var(--lc-navy);font-family:var(--lc-mono);letter-spacing:-.5px;}
.lc-oh-cli{font-size:13.5px;font-weight:600;color:#334155;margin-top:3px;}
.lc-meta{display:flex;gap:22px;flex-wrap:wrap;padding:6px 18px 12px;font-size:12.5px;color:var(--lc-muted);}
.lc-meta span{display:inline-flex;align-items:center;gap:7px;}
.lc-meta b{color:var(--lc-text);font-weight:600;}

/* Pestañas */
.lc-tabs{display:flex;gap:2px;border-bottom:1px solid var(--lc-line);padding:0 14px;overflow-x:auto;}
.lc-tab{background:none;border:none;padding:12px 18px;font-size:13.5px;font-weight:600;color:var(--lc-muted);cursor:pointer;border-bottom:3px solid transparent;margin-bottom:-1px;white-space:nowrap;font-family:inherit;}
.lc-tab.on{color:var(--lc-blue);border-bottom-color:var(--lc-blue);}
.lc-pane{display:none;padding:16px 18px 18px;}
.lc-pane.on{display:block;}

/* Progreso */
.lc-prog-top{display:flex;justify-content:space-between;align-items:flex-end;gap:10px;margin-bottom:7px;flex-wrap:wrap;}
.lc-prog-top b{font-size:13.5px;}
.lc-prog-top span{font-size:12.5px;color:#334155;}
.lc-prog-row{display:flex;align-items:center;gap:14px;margin-bottom:14px;}
.lc-bar{flex:1;height:11px;background:#e5e7eb;border-radius:99px;overflow:hidden;}
.lc-bar > div{height:100%;border-radius:99px;transition:width .25s;}
.lc-prog-pct{font-size:24px;font-weight:800;font-family:var(--lc-mono);}

/* Scanner */
.lc-scanwrap{margin-bottom:12px;}
.scanner-erp{background:linear-gradient(110deg,#10294b,#163b69);border:1px solid #244a77;border-radius:12px;padding:10px 12px;box-shadow:0 4px 12px rgba(16,43,78,.08);display:flex;align-items:center;gap:8px;width:100%;}
.scan-led{width:10px;height:10px;border-radius:50%;background:#22c55e;flex-shrink:0;animation:lcBlink 1.4s infinite;}
.scan-input{flex:1;min-width:0;background:#fff;color:#102e5b;border:1px solid #d6e3f2;border-radius:8px;padding:9px 11px;font-size:14px;outline:none;font-family:'Courier New',monospace;letter-spacing:1px;}
.scan-input::placeholder{color:#8294ad;font-size:12px;letter-spacing:0;font-family:'Segoe UI',sans-serif;}
.scan-input:focus{border-color:#3b82f6;box-shadow:0 0 0 3px rgba(59,130,246,.15);}
@keyframes scanAnim{0%{top:0;}50%{top:calc(100% - 2px);}100%{top:0;}}

/* Agregar producto */
.lc-addbox{display:none;background:var(--lc-bg);border:1px solid var(--lc-line);border-radius:12px;padding:14px;margin-bottom:12px;}
.lc-addbox.open{display:block;}
.add-grid{display:grid;grid-template-columns:2fr 1fr auto;gap:9px;align-items:end;}
@media(max-width:700px){.add-grid{grid-template-columns:1fr 1fr;}.add-grid > div:first-child{grid-column:1 / -1;}.add-grid > button{grid-column:1 / -1;justify-content:center;}}
.flabel{font-size:10px;font-weight:700;color:#64748b;text-transform:uppercase;letter-spacing:.04em;display:block;margin-bottom:3px;}
.finput{padding:9px 10px;border:1px solid #d8e3f0;border-radius:8px;font-size:12px;min-height:36px;color:#1e293b;background:#fff;outline:none;width:100%;font-family:inherit;transition:border-color .15s;}
.finput:focus{border-color:#3b82f6;box-shadow:0 0 0 3px rgba(59,130,246,.1);}
textarea.finput{resize:vertical;min-height:84px;line-height:1.5;}

/* Buscador desplegable de productos (igual que Kardex) */
.erp-product-combo{position:relative;width:100%;min-width:0}
.erp-product-native{position:absolute!important;left:0!important;bottom:0!important;width:1px!important;height:1px!important;opacity:0!important;pointer-events:none!important}
.erp-product-trigger{width:100%;min-height:36px;display:flex;align-items:center;justify-content:space-between;gap:8px;padding:8px 10px;border:1px solid #d5e0ef;border-radius:8px;background:#fff;color:#1e293b;font:inherit;font-size:12px;text-align:left;cursor:pointer}
.erp-product-trigger:focus{outline:0;border-color:#2563eb;box-shadow:0 0 0 3px rgba(37,99,235,.1)}
.erp-product-trigger span{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.erp-product-trigger .erp-placeholder{color:#64748b}
.erp-product-panel{position:absolute;left:0;right:0;top:calc(100% + 6px);z-index:1000;padding:8px;background:#fff;border:1px solid #dfe8f5;border-radius:10px;box-shadow:0 16px 36px rgba(15,42,77,.2)}
.erp-product-panel[hidden]{display:none}
.erp-product-search{width:100%;height:36px;padding:0 10px;margin-bottom:6px;border:1px solid #d5e0ef;border-radius:8px;outline:0;font:inherit;font-size:12px}
.erp-product-search:focus{border-color:#2563eb;box-shadow:0 0 0 2px rgba(37,99,235,.1)}
.erp-product-options{list-style:none;margin:0;padding:0;max-height:220px;overflow-y:auto}
.erp-product-options li{padding:8px 10px;border-radius:7px;font-size:12px;color:#334155;cursor:pointer}
.erp-product-options li:hover,.erp-product-options li.is-active{background:#eef4fd;color:#1d4ed8}
.erp-product-options li.is-selected{font-weight:700;color:#1d4ed8}
.erp-product-empty{padding:12px;text-align:center;color:#94a3b8;font-size:12px}

/* Barra de herramientas */
.lc-tools{display:flex;gap:9px;align-items:center;flex-wrap:wrap;margin-bottom:12px;}
.lc-search{position:relative;flex:1;min-width:220px;}
.lc-search .lc-i{position:absolute;left:11px;top:50%;transform:translateY(-50%);color:#94a3b8;}
.lc-search input{width:100%;padding:10px 12px 10px 34px;border:1px solid var(--lc-line);border-radius:9px;font-size:13px;outline:none;font-family:inherit;}
.lc-search input:focus,.lc-sel:focus{border-color:var(--lc-blue);box-shadow:0 0 0 3px rgba(29,127,242,.1);outline:none;}
.lc-sel{padding:10px 11px;border:1px solid var(--lc-line);border-radius:9px;font-size:13px;background:#fff;font-family:inherit;color:var(--lc-text);}
.lc-dd{position:relative;}
.lc-dd-menu{display:none;position:absolute;right:0;top:calc(100% + 6px);min-width:230px;background:#fff;border:1px solid var(--lc-line);border-radius:10px;box-shadow:0 12px 30px rgba(15,23,42,.14);padding:10px;z-index:60;}
.lc-dd.open .lc-dd-menu{display:block;}
.lc-dd-lbl{display:block;font-size:10.5px;font-weight:700;color:var(--lc-muted);text-transform:uppercase;letter-spacing:.04em;margin:6px 2px 4px;}
.lc-dd-item{display:flex;align-items:center;gap:9px;width:100%;padding:9px 10px;border:none;background:none;border-radius:7px;font-size:13px;color:#1e293b;cursor:pointer;font-family:inherit;text-align:left;}
.lc-dd-item:hover{background:#f1f5f9;}

/* Tabla */
.lc-scroll{overflow-x:auto;-webkit-overflow-scrolling:touch;border:1px solid var(--lc-line);border-radius:12px;}
.lc-tbl{width:100%;min-width:1380px;border-collapse:collapse;font-size:12px;}
.lc-tbl th{background:#f1f6fc;color:#334155;font-size:11px;font-weight:700;padding:11px 9px;text-align:left;white-space:nowrap;}
.lc-tbl th.c,.lc-tbl td.c{text-align:center;}
.lc-tbl th.r,.lc-tbl td.r{text-align:right;}
.lc-tbl td{padding:8px 9px;border-top:1px solid #eef2f7;vertical-align:middle;}
.lc-tbl tr.lc-row:hover td{background:#f6faff;}
.lc-tbl tr.lc-row.sin-stock td{background:#fff5f5;}
.lc-tbl tr.lc-row.flash td{animation:lcFlash 1.8s ease;}
@keyframes lcFlash{0%{background:#bfdbfe;}100%{background:transparent;}}
.lc-tbl .idx{width:28px;color:#475569;}
.lc-prod{display:flex;align-items:center;gap:10px;min-width:230px;}
.lc-thumb{width:34px;height:34px;border-radius:8px;background:#f1f5f9;display:flex;align-items:center;justify-content:center;overflow:hidden;font-size:18px;flex-shrink:0;}
.lc-thumb img{width:100%;height:100%;object-fit:cover;}
.lc-pname{font-weight:800;font-size:12.5px;color:var(--lc-text);}
.lc-tbl .num-input{width:78px;padding:6px 7px;border:1px solid #d8e3f0;border-radius:7px;font-size:12.5px;text-align:center;background:#fff;outline:none;font-family:var(--lc-mono);}
.lc-tbl .num-input:focus{border-color:var(--lc-blue);}
/* La cantidad se ve como texto; al editar se vuelve campo */
.lc-tbl .num-input:disabled{border-color:transparent;background:transparent;font-weight:800;color:#16a34a;-webkit-text-fill-color:#16a34a;opacity:1;-moz-appearance:textfield;appearance:textfield;}
.lc-tbl .num-input:not(:disabled){border:1px solid #93c5fd;}
.lc-pg{display:flex;align-items:center;gap:7px;min-width:130px;}
.lc-pg .lc-bar{height:8px;}
.lc-pg b{font-family:var(--lc-mono);font-size:11.5px;min-width:36px;text-align:right;}
.lc-arm{display:inline-flex;align-items:center;gap:5px;font-size:11.5px;font-weight:700;color:#1e3a5f;white-space:nowrap;}
.lc-arm .lc-i{width:13px;height:13px;color:#2563eb;}
.lc-octs{display:flex;gap:4px;justify-content:center;align-items:center;flex-wrap:nowrap;min-width:125px;}
.lc-octw{display:inline-flex;align-items:center;justify-content:center;width:42px;height:42px;flex:0 0 42px;}
.lc-octimg{width:40px;height:40px;object-fit:contain;display:block;}
.lc-oct{width:40px;height:40px;flex:0 0 40px;background:#111;color:#fff;clip-path:polygon(30% 0,70% 0,100% 30%,100% 70%,70% 100%,30% 100%,0 70%,0 30%);display:inline-flex;flex-direction:column;align-items:center;justify-content:center;font-size:6.5px;font-weight:900;line-height:1.1;text-align:center;padding:2px;}
.lc-oct span{display:block;}
.lc-acts{display:flex;gap:7px;align-items:center;flex-wrap:nowrap;}
.lc-acts form{display:inline;margin:0;}
.lc-ic{width:34px;height:34px;border:1px solid transparent;background:transparent;border-radius:8px;display:inline-flex;align-items:center;justify-content:center;cursor:pointer;color:#334155;padding:0;text-decoration:none;}
.lc-ic:hover{background:#f1f5f9;}
.lc-ic .lc-i{width:16px;height:16px;}
.lc-ic.edit{background:#fef3c7;color:#b45309;border-color:#fde68a;}
.lc-ic.save{color:#fff;background:#16a34a;}
.lc-ic.save:hover{background:#15803d;}
.lc-ic.full{background:#dbeafe;color:#1d4ed8;border-color:#bfdbfe;}
.lc-ic.cancel{background:#f1f5f9;color:#475569;border-color:#e2e8f0;}
.lc-ic.fechas{width:auto;padding:0 10px;gap:5px;background:#eef2ff;color:#4338ca;border:1px solid #c7d2fe;font-size:11px;font-weight:700;white-space:nowrap;}
.lc-ic:disabled{opacity:.55;cursor:wait;}
.lc-count{padding:9px 14px;font-size:11.5px;color:var(--lc-muted);}
.lc-empty{display:none;text-align:center;padding:24px;color:var(--lc-muted);font-size:13px;}
.lc-confirm-row td{padding:0 12px 10px!important;border-top:0!important;}
.lc-confirm-row .distan-confirm-box:empty{display:none;}
.scroll-hint-mobile{display:none;font-size:10px;color:#94a3b8;padding:4px 10px 6px;text-align:right;}
@media(max-width:768px){.scroll-hint-mobile{display:block;}#btnCamara{display:flex!important;}}

/* Información / observaciones / historial */
.lc-info{display:grid;grid-template-columns:1fr 1fr;gap:14px;}
@media(max-width:820px){.lc-info{grid-template-columns:1fr;}}
.lc-box{border:1px solid var(--lc-line);border-radius:12px;padding:14px;}
.lc-box h4{margin:0 0 10px;font-size:13px;font-weight:800;color:var(--lc-navy);}
.summary-table{width:100%;font-size:12.5px;border-collapse:collapse;}
.summary-table tr td{padding:8px 7px;border-bottom:1px solid #edf2f8;color:#475569;}
.summary-table tr td:last-child{text-align:right;font-weight:600;color:#1e293b;}
.lc-obs-txt{font-size:13.5px;line-height:1.6;color:#334155;white-space:pre-wrap;min-height:60px;}
.lc-ev{display:flex;gap:12px;align-items:flex-start;padding:10px 12px;border:1px solid var(--lc-line);border-radius:11px;margin-bottom:7px;}
.lc-ev-ic{width:34px;height:34px;border-radius:9px;display:flex;align-items:center;justify-content:center;font-size:17px;flex-shrink:0;background:var(--lc-blue-soft);}
.lc-ev b{display:block;font-size:13px;}
.lc-ev span{font-size:12px;color:var(--lc-muted);}
.lc-ev time{margin-left:auto;font-size:11.5px;color:var(--lc-muted);font-family:var(--lc-mono);white-space:nowrap;}

/* Línea de estado */
.lc-steps{display:grid;grid-template-columns:repeat(4,1fr);padding:18px 24px 12px;position:relative;margin-bottom:6px;}
@media(max-width:700px){.lc-steps{padding:14px 4px 8px;}}
.lc-step{text-align:center;position:relative;font-size:12px;color:var(--lc-muted);padding-top:2px;}
.lc-step .dot{width:26px;height:26px;border-radius:50%;margin:0 auto 7px;display:flex;align-items:center;justify-content:center;background:#e5e7eb;color:#fff;position:relative;z-index:2;}
.lc-step .dot .lc-i{width:14px;height:14px;}
.lc-step::before{content:'';position:absolute;top:15px;left:-50%;width:100%;height:3px;background:#e5e7eb;z-index:1;}
.lc-step:first-child::before{display:none;}
.lc-step.done .dot{background:#2563eb;}
.lc-step.done::before{background:#2563eb;}
.lc-step.cur .dot{box-shadow:0 0 0 5px rgba(37,99,235,.15);}
.lc-step b{display:block;font-size:12px;color:#334155;font-weight:700;}
.lc-step.done b{color:var(--lc-text);}
.lc-step small{display:block;font-size:10.5px;color:#94a3b8;font-family:var(--lc-mono);margin-top:1px;min-height:13px;}

/* Barra de acciones */
.lc-actions{display:flex;justify-content:flex-end;gap:10px;flex-wrap:wrap;margin-top:6px;}
.lc-actions .lc-btn{padding:12px 20px;}
@media(max-width:620px){.lc-actions .lc-btn{flex:1;justify-content:center;}}

/* Modales */
.modal-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,.55);z-index:9999;align-items:center;justify-content:center;padding:1rem;backdrop-filter:blur(3px);}
.modal-box{background:#fff;border-radius:14px;width:100%;max-width:430px;overflow:hidden;box-shadow:0 18px 50px rgba(10,30,60,.28);}
.modal-head{background:#102e5b;padding:13px 16px;display:flex;justify-content:space-between;align-items:center;}
.modal-head span{color:#fff;font-size:13px;font-weight:700;}
.modal-head button{background:none;border:none;color:#dbeafe;font-size:18px;cursor:pointer;line-height:1;padding:2px 6px;}
.modal-body{padding:16px;}
.modal-warn{background:#fef3c7;border:1px solid #fde68a;border-radius:8px;padding:9px 10px;font-size:11px;color:#92400e;margin-bottom:12px;line-height:1.5;}
.btn-xs{display:inline-flex;align-items:center;gap:3px;padding:6px 9px;border-radius:7px;font-size:11px;font-weight:600;cursor:pointer;border:none;white-space:nowrap;}
.btn-save{background:#dbeafe;color:#1d4ed8;border:1px solid #bfdbfe;}
.btn-cancel{background:#f1f5f9;color:#475569;border:1px solid #e2e8f0;}

/* Aviso flotante */
.lc-toast{position:fixed;left:50%;bottom:26px;transform:translateX(-50%) translateY(20px);background:#102e5b;color:#fff;padding:10px 16px;border-radius:10px;font-size:12.5px;font-weight:600;box-shadow:0 12px 30px rgba(15,23,42,.3);opacity:0;pointer-events:none;transition:opacity .2s,transform .2s;z-index:100000;max-width:90vw;}
.lc-toast.on{opacity:1;transform:translateX(-50%) translateY(0);}
.lc-toast.err{background:#b91c1c;}
.lc-toast.ok{background:#15803d;}

/* Pantalla de carga */
.erp-view-loader{position:fixed;inset:0;z-index:99999;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:18px;background:rgba(243,247,253,.94);backdrop-filter:blur(4px);opacity:1;visibility:visible;transition:opacity .35s,visibility .35s;animation:erpLoaderOut .35s ease 5s forwards}
@keyframes erpLoaderOut{to{opacity:0;visibility:hidden;pointer-events:none}}
.erp-view-loader.is-hidden{opacity:0;visibility:hidden;pointer-events:none}
.erp-view-loader-logo{position:relative;width:84px;height:84px;display:flex;align-items:center;justify-content:center}
.erp-view-loader-logo img,.erp-view-loader-logo svg{width:64px;height:64px;border-radius:16px;animation:erpLogoPulse 1.4s ease-in-out infinite;box-shadow:0 8px 24px rgba(29,78,216,.3)}
.erp-view-loader-ring{position:absolute;inset:0;border-radius:50%;border:3px solid #d6e4fb;border-top-color:#2563eb;animation:erpLogoSpin 1s linear infinite}
.erp-view-loader-text{font-size:13px;font-weight:700;color:#1e3a5f;letter-spacing:.3px}
.erp-view-loader-bar{width:150px;height:4px;border-radius:99px;background:#dbe6f6;overflow:hidden}
.erp-view-loader-bar i{display:block;width:40%;height:100%;background:#2563eb;border-radius:99px;animation:erpLogoSlide 1.1s ease-in-out infinite}
@keyframes erpLogoSpin{to{transform:rotate(360deg)}}@keyframes erpLogoPulse{0%,100%{transform:scale(1)}50%{transform:scale(1.07)}}@keyframes erpLogoSlide{0%{margin-left:-40%}100%{margin-left:100%}}

@media(max-width:600px){
    .lc-title{font-size:20px;}
    .lc-card{border-radius:11px;}
    .lc-pane{padding:12px;}
    .scanner-erp{flex-wrap:wrap;}
    .scan-input{font-size:16px;width:100%;}
}
@media (prefers-reduced-motion:reduce){.scan-led,.dpl-led,.erp-view-loader-ring,.erp-view-loader-logo svg,.erp-view-loader-bar i,.lc-row.flash td{animation:none!important;}}
</style>
<noscript><style>.erp-view-loader{display:none!important}</style></noscript>

<div class="erp-view-loader" id="erpViewLoader" role="status" aria-live="polite">
    <div class="erp-view-loader-logo"><span class="erp-view-loader-ring"></span>
        @if($erpLogoUrl)<img src="{{ $erpLogoUrl }}" alt="Logo DISTAN">@else{!! $erpLogoSvg !!}@endif
    </div>
    <div class="erp-view-loader-text">Cargando muestra...</div><div class="erp-view-loader-bar"><i></i></div>
</div>
<script>
(function(){
  var l=document.getElementById('erpViewLoader'); if(!l) return;
  var h=function(){ l.classList.add('is-hidden'); };
  if(document.readyState==='complete'){ setTimeout(h,250); }
  else{
    document.addEventListener('DOMContentLoaded',function(){ setTimeout(h,300); });
    window.addEventListener('load',function(){ setTimeout(h,150); });
  }
  setTimeout(h,2500);
})();
</script>

{{-- ── Datos base ── --}}
@php
    $mcDetalles  = $order->details;
    $totalItems  = $mcDetalles->count();
    $completados = $mcDetalles->filter(fn($d) => $d->estado_item === 'COMPLETO')->count();
    $parciales   = $mcDetalles->filter(fn($d) => $d->estado_item === 'PARCIAL')->count();
    $pendientes  = max($totalItems - $completados - $parciales, 0);
    $uSol        = (float) $mcDetalles->sum(fn($d) => (float) $d->cantidad_solicitada);
    $uDes        = (float) $mcDetalles->sum(fn($d) => (float) $d->cantidad_despachada);

    $estadoColor = $order->estado === 'COMPLETO' ? '#15803d' : ($order->estado === 'PARCIAL' ? '#b45309' : '#b91c1c');
    $estadoBg    = $order->estado === 'COMPLETO' ? '#dcfce7' : ($order->estado === 'PARCIAL' ? '#fef3c7' : '#fee2e2');
    $mcEstadoTxt = ['COMPLETO' => 'Completada', 'PARCIAL' => 'En preparación'][$order->estado] ?? 'Pendiente';

    $mcPct      = $totalItems > 0 ? (int) round(($completados / $totalItems) * 100) : 0;
    $mcPctColor = $mcPct >= 100 ? '#16a34a' : '#1d7ff2';

    $mcClienteNombre = $order->client->razon_social ?? optional(collect($clients)->firstWhere('id', $order->client_id))->razon_social ?? null;
    $mcObs = $order->observaciones ?? null;

    $mcN = fn($n) => rtrim(rtrim(number_format((float) $n, 2, '.', ''), '0'), '.') ?: '0';
    $mcFechaHora = fn($v) => $v ? \Carbon\Carbon::parse($v)->format('d/m H:i') : '';
    $mcImg = function ($p) {
        if (!$p) { return null; }
        $i = $p->imagen ?? $p->image ?? $p->foto ?? null;
        if ($i && is_string($i) && !preg_match('#^(https?:)?//#', $i)) { $i = asset('storage/' . ltrim($i, '/')); }
        return is_string($i) ? $i : null;
    };

    // Quién armó cada línea (personal_despacho es el campo principal)
    $mcArmo = function ($i) {
        $n = $i->prepared_by_name ?? $i->personal_despacho ?? $i->armado_por ?? $i->armo ?? null;
        if (!is_string($n) || $n === '' || is_numeric($n)) {
            $u = $i->usuario ?? $i->user ?? $i->operario ?? null;
            $n = is_object($u) ? ($u->name ?? $u->nombre ?? null) : (is_string($u) ? $u : null);
        }
        return is_string($n) && trim($n) !== '' && !is_numeric($n) ? trim($n) : null;
    };
    $mcPersonas = [];
    foreach ($mcDetalles as $x) {
        $n = $mcArmo($x);
        if ($n) { $mcPersonas[$n] = ($mcPersonas[$n] ?? 0) + 1; }
    }
    ksort($mcPersonas);
    $mcPersonasN = count($mcPersonas);

    // Línea de estado
    $mcAnyDesp = $mcDetalles->contains(fn($d) => (float) $d->cantidad_despachada > 0);
    $mcAllDone = $totalItems > 0 && $completados === $totalItems;
    $mcUlt     = $mcDetalles->max('updated_at');
    $mcSteps = [
        ['Muestra registrada', true,                          $order->created_at ?? null],
        ['En preparación',     $mcAnyDesp,                    $mcAnyDesp ? $mcUlt : null],
        ['Armado completo',    $mcAllDone,                    $mcAllDone ? $mcUlt : null],
        ['Completada',         $order->estado === 'COMPLETO', $order->estado === 'COMPLETO' ? ($order->updated_at ?? null) : null],
    ];
    $mcCur = 0;
    foreach ($mcSteps as $k => $s) { if ($s[1]) { $mcCur = $k; } }

    // Tiempo de armado: del primer al último registro de salida
    $mcConDesp = $mcDetalles->filter(fn($i) => (float) $i->cantidad_despachada > 0 && ($i->updated_at ?? null));
    $mcIni = $order->inicio_armado ?? $order->armado_inicio ?? $mcConDesp->min('updated_at');
    $mcFin = $order->fin_armado ?? $order->armado_fin ?? ($mcAllDone ? $mcConDesp->max('updated_at') : null);
    $mcFinEf = $mcFin ?: now();
    $mcDur = function ($a, $b) {
        if (!$a || !$b) { return null; }
        $s = abs(\Carbon\Carbon::parse($b)->getTimestamp() - \Carbon\Carbon::parse($a)->getTimestamp());
        $d = intdiv($s, 86400); $h = intdiv($s % 86400, 3600); $m = intdiv($s % 3600, 60);
        $p = [];
        if ($d) { $p[] = $d . ' d'; }
        if ($h) { $p[] = $h . ' h'; }
        if ($m || !$p) { $p[] = $m . ' min'; }
        return implode(' ', $p);
    };
    $mcTiempoArmado = $mcIni ? $mcDur($mcIni, $mcFinEf) : null;
    $mcTiempoTotal  = ($order->created_at ?? null) ? $mcDur($order->created_at, $mcFinEf) : null;
    $mcEnCurso      = !$mcFin;

    // Octógonos
    $mcOctLabel = function ($k) {
        $k = mb_strtolower((string) $k);
        if (str_contains($k, 'azuc') || str_contains($k, 'azúc')) return ['ALTO EN', 'AZÚCAR'];
        if (str_contains($k, 'sod'))                              return ['ALTO EN', 'SODIO'];
        if (str_contains($k, 'satur'))                            return ['ALTO EN', 'GRAS.SAT.'];
        if (str_contains($k, 'trans'))                            return ['ALTO EN', 'GRAS.TRANS'];
        if (str_contains($k, 'grasa'))                            return ['ALTO EN', 'GRASAS'];
        return ['', mb_strtoupper(mb_substr($k, 0, 10))];
    };
    $mcOctImgs = [
        'azucar' => 'https://pbs.twimg.com/media/F-6D6zQWEAMPN7d.png',
        'sodio'  => 'https://blogs.ucontinental.edu.pe/wp-content/uploads/2019/06/Octogono-sodio.png',
        'grasas' => 'https://dolcezzaperu.pe/wp-content/uploads/2023/06/MicrosoftTeams-image-2.png',
    ];

    // Historial (derivado de las fechas de registro)
    $mcEventos = collect();
    $mcAdd = function ($f, $ico, $t, $d = '') use (&$mcEventos) {
        if (!$f) { return; }
        $c = \Carbon\Carbon::parse($f);
        $mcEventos->push(['f' => $c, 'ts' => $c->getTimestamp(), 'i' => $ico, 't' => $t, 'd' => $d]);
    };
    $mcAdd($order->created_at ?? null, '🧪', 'Muestra registrada', $order->numero_orden);
    foreach ($mcDetalles as $d) {
        $nom = $d->product->nombre ?? 'Producto';
        $mcAdd($d->created_at ?? null, '➕', 'Producto agregado', $nom . ' · ' . $mcN($d->cantidad_solicitada) . ' u');
        if (($d->created_at ?? null) && ($d->updated_at ?? null)
            && abs(\Carbon\Carbon::parse($d->updated_at)->getTimestamp() - \Carbon\Carbon::parse($d->created_at)->getTimestamp()) > 60) {
            $quien = $mcArmo($d);
            $mcAdd($d->updated_at, '✏️', 'Salida registrada', $nom . ' · sale ' . $mcN($d->cantidad_despachada) . ' de ' . $mcN($d->cantidad_solicitada) . ($quien ? ' · armó ' . $quien : ''));
        }
    }
    $mcEventos = $mcEventos->sortByDesc('ts')->values();

    $mcEnMuestra = $mcDetalles->pluck('product_id')->all();
@endphp

{{-- Iconos --}}
<svg width="0" height="0" style="position:absolute" aria-hidden="true"><defs>
    <symbol id="lc-flask" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 3h6"/><path d="M10 3v6.5L4.6 19a2 2 0 0 0 1.7 3h11.4a2 2 0 0 0 1.7-3L14 9.5V3"/><path d="M7.5 15h9"/></symbol>
    <symbol id="lc-box" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="16.5" y1="9.4" x2="7.5" y2="4.21"/><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/></symbol>
    <symbol id="lc-check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></symbol>
    <symbol id="lc-shield" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><polyline points="9 12 11 14 15 10"/></symbol>
    <symbol id="lc-clock" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></symbol>
    <symbol id="lc-alert" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></symbol>
    <symbol id="lc-file" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></symbol>
    <symbol id="lc-cal" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></symbol>
    <symbol id="lc-printer" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></symbol>
    <symbol id="lc-truck" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="3" width="15" height="13"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></symbol>
    <symbol id="lc-search" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></symbol>
    <symbol id="lc-plus" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></symbol>
    <symbol id="lc-user" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></symbol>
    <symbol id="lc-timer" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="13" r="8"/><polyline points="12 9 12 13 15 15"/><line x1="9" y1="2" x2="15" y2="2"/></symbol>
    <symbol id="lc-pencil" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 3a2.83 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5L17 3z"/></symbol>
    <symbol id="lc-save" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></symbol>
    <symbol id="lc-filter" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/></symbol>
    <symbol id="lc-sliders" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="4" y1="21" x2="4" y2="14"/><line x1="4" y1="10" x2="4" y2="3"/><line x1="12" y1="21" x2="12" y2="12"/><line x1="12" y1="8" x2="12" y2="3"/><line x1="20" y1="21" x2="20" y2="16"/><line x1="20" y1="12" x2="20" y2="3"/><line x1="1" y1="14" x2="7" y2="14"/><line x1="9" y1="8" x2="15" y2="8"/><line x1="17" y1="16" x2="23" y2="16"/></symbol>
    <symbol id="lc-chev" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></symbol>
    <symbol id="lc-back" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></symbol>
    <symbol id="lc-x" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></symbol>
    <symbol id="lc-checks" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="17 6 8 17 3 12"/><polyline points="22 6 13 17"/></symbol>
</defs></svg>

<div class="lc">

@if(session('success')) <div class="lc-al ok">✅ {{ session('success') }}</div> @endif
@if(session('error')) <div class="lc-al err">⚠️ {{ session('error') }}</div> @endif
@if($errors->any()) <div class="lc-al err">⚠️ {{ $errors->first() }}</div> @endif

{{-- ══════════ BREADCRUMB + CABECERA ══════════ --}}
<div class="lc-crumb">Operaciones &nbsp;/&nbsp; Órdenes &nbsp;/&nbsp; <b>Control de muestra</b></div>

<div class="lc-head">
    <div class="lc-head-l">
        <div class="lc-logo"><svg class="lc-i"><use href="#lc-flask"/></svg></div>
        <div>
            <h1 class="lc-title">Control de muestra</h1>
            <div class="lc-sub">Registra la salida de cada producto y da seguimiento al armado de la muestra.</div>
        </div>
    </div>
    <div class="lc-head-r">
        @if($mcRutaPdf)
        <a href="{{ $mcRutaPdf }}" target="_blank" class="lc-btn green"><svg class="lc-i"><use href="#lc-file"/></svg> PDF</a>
        @endif
        <a href="{{ route('orders.index') }}" class="lc-btn white"><svg class="lc-i"><use href="#lc-back"/></svg> Volver a pedidos</a>
    </div>
</div>

{{-- ══════════ KPIs (sin montos) ══════════ --}}
<div class="lc-kpis">
    <div class="lc-k t-blue"><div class="lc-k-ic"><svg class="lc-i"><use href="#lc-box"/></svg></div><div><small class="l">Productos</small><b>{{ $totalItems }}</b><small class="s">líneas de muestra</small></div></div>
    <div class="lc-k t-green"><div class="lc-k-ic"><svg class="lc-i"><use href="#lc-shield"/></svg></div><div><small class="l">Completos</small><b>{{ $completados }}</b><small class="s">ítems OK</small></div></div>
    <div class="lc-k t-orange"><div class="lc-k-ic"><svg class="lc-i"><use href="#lc-clock"/></svg></div><div><small class="l">En proceso</small><b>{{ $parciales }}</b><small class="s">salida parcial</small></div></div>
    <div class="lc-k t-red"><div class="lc-k-ic"><svg class="lc-i"><use href="#lc-alert"/></svg></div><div><small class="l">Pendientes</small><b>{{ $pendientes }}</b><small class="s">sin salida</small></div></div>
    <div class="lc-k t-navy"><div class="lc-k-ic"><svg class="lc-i"><use href="#lc-truck"/></svg></div><div><small class="l">Unidades que salen</small><b>{{ $mcN($uDes) }}</b><small class="s">de {{ $mcN($uSol) }} solicitadas</small></div></div>
</div>

{{-- ══════════ PERSONAL QUE ARMÓ + TIEMPO DE ARMADO ══════════ --}}
<div class="lc-card lc-band">
    <div class="lc-band-l">
        <div class="lc-band-ic"><svg class="lc-i"><use href="#lc-user"/></svg></div>
        <div style="min-width:0;">
            <small class="k">Personal que armó la muestra</small>
            <b id="mcBandCount">{{ $mcPersonasN > 0 ? $mcPersonasN . ($mcPersonasN === 1 ? ' persona' : ' personas') : 'Sin registrar' }}</b>
            <div class="names" id="mcBandNames">
                @if($mcPersonasN > 0)
                    {{ implode(' · ', array_keys($mcPersonas)) }}
                @else
                    El nombre de quien arma aparece apenas se registra la preparación.
                @endif
            </div>
        </div>
    </div>
    <div class="lc-band-r">
        <span class="lc-pill time" title="Del primer al último registro de salida{{ $mcEnCurso ? ' (aún en curso)' : '' }}">
            <svg class="lc-i"><use href="#lc-timer"/></svg>
            Tiempo de armado:
            <b class="lc-num">{{ $mcTiempoArmado ?? '—' }}</b>
            @if($mcTiempoArmado && $mcEnCurso)<em style="font-style:normal;font-weight:600;opacity:.8;">(en curso)</em>@endif
        </span>
        <span class="lc-pill">{{ $completados }} / {{ $totalItems }} productos completos</span>
    </div>
</div>

{{-- ══════════ ARMADO EN VIVO ══════════ --}}
@if($mcRutaProgreso)
<div class="distan-prep-live" id="distanPrepLive" data-progress-url="{{ $mcRutaProgreso }}">
  <div><div class="dpl-title"><span class="dpl-led"></span>Armado de la muestra · sincronización en vivo</div><div class="dpl-sub" id="dplUpdated">Consultando avance compartido…</div></div>
  <div class="dpl-stats"><span class="dpl-stat">Preparado<b id="dplPrepared">—</b></span><span class="dpl-stat">Pendiente<b id="dplPending">—</b></span><span class="dpl-stat">Solicitado<b id="dplRequested">—</b></span></div>
  <div class="dpl-progress"><i id="dplBar"></i></div><div class="dpl-pct" id="dplPercent">0%</div>
</div>
@endif

{{-- ══════════ TARJETA DE LA MUESTRA ══════════ --}}
<div class="lc-card lc-main">

    <div class="lc-oh">
        <div class="lc-oh-l">
            <div class="lc-oh-ic"><svg class="lc-i"><use href="#lc-flask"/></svg></div>
            <div>
                <div class="lc-oh-t">
                    <strong>{{ $order->numero_orden }}</strong>
                    <span class="lc-chip" style="background:#dbeafe;color:#1d4ed8;">MUESTRA</span>
                    <span class="lc-chip" style="background:{{ $estadoBg }};color:{{ $estadoColor }};" title="{{ $order->estado }}">{{ $mcEstadoTxt }}</span>
                </div>
                <div class="lc-oh-cli">{{ $mcClienteNombre ?: 'MUESTRA (sin cliente)' }}</div>
            </div>
        </div>
    </div>
    <div class="lc-meta">
        <span><svg class="lc-i"><use href="#lc-cal"/></svg><b class="lc-num">{{ \Carbon\Carbon::parse($order->fecha_pedido ?? now())->format('d/m/Y') }}</b></span>
        <span><svg class="lc-i"><use href="#lc-box"/></svg><b>{{ $totalItems }} productos</b></span>
        <span><svg class="lc-i"><use href="#lc-truck"/></svg><b class="lc-num">{{ $mcN($uDes) }} / {{ $mcN($uSol) }}</b> unidades</span>
    </div>

    <div class="lc-tabs">
        <button type="button" class="lc-tab on" data-tab="productos" onclick="lcTab('productos',this)">Productos ({{ $totalItems }})</button>
        <button type="button" class="lc-tab" data-tab="info" onclick="lcTab('info',this)">Información</button>
        <button type="button" class="lc-tab" data-tab="obs" onclick="lcTab('obs',this)">Observaciones</button>
        <button type="button" class="lc-tab" data-tab="hist" onclick="lcTab('hist',this)">Historial de salidas ({{ $mcEventos->count() }})</button>
        <button type="button" class="lc-tab" data-tab="docs" onclick="lcTab('docs',this)">Documentos</button>
    </div>

    {{-- ─────────── PRODUCTOS ─────────── --}}
    <div class="lc-pane on" data-pane="productos">

        <div class="lc-prog-top">
            <b>Progreso de preparación</b>
            <span class="lc-num">{{ $completados }} / {{ $totalItems }} productos</span>
        </div>
        <div class="lc-prog-row">
            <div class="lc-bar"><div style="width:{{ $mcPct }}%;background:{{ $mcPctColor }};"></div></div>
            <div class="lc-prog-pct" style="color:{{ $mcPctColor }};">{{ $mcPct }}%</div>
        </div>

        {{-- Scanner --}}
        <div class="lc-scanwrap">
            <div class="scanner-erp">
                <div class="scan-led"></div>
                <input type="text" id="scanner" class="scan-input" placeholder="Escanea o escribe código de barras" autocomplete="off">
                <span style="font-size:10px;color:#b8cbe5;white-space:nowrap;flex-shrink:0;">⏎ Enter</span>
                <button type="button" id="btnCamara" onclick="abrirCamara()"
                        style="display:none;background:#1e3a5f;border:1px solid #334155;color:#7eb8f7;border-radius:6px;padding:6px 10px;cursor:pointer;font-size:13px;white-space:nowrap;flex-shrink:0;">
                    📷 Cámara
                </button>
            </div>
        </div>

        {{-- Agregar producto (mismo formulario y mismos campos del original) --}}
        @if($order->estado !== 'COMPLETO')
        <div class="lc-addbox" id="lcAddBox">
            <div style="font-size:13px;font-weight:800;margin-bottom:10px;color:var(--lc-navy);">➕ Agregar otro producto a la muestra</div>
            <form method="POST" action="{{ route('muestras.producto', $order) }}" class="distan-loader-form">
                @csrf
                <div class="add-grid">
                    <div>
                        <label class="flabel">Producto</label>
                        <div class="erp-product-combo" data-erp-product-combo>
                            <select name="product_id" class="finput erp-product-native" data-erp-product-select required>
                                <option value="">Seleccionar producto...</option>
                                @foreach($products as $product)
                                    @unless(in_array($product->id, $mcEnMuestra))
                                        <option value="{{ $product->id }}">{{ $product->sku }} — {{ $product->nombre }} (Stock: {{ number_format((float)$product->stock, 2) }})</option>
                                    @endunless
                                @endforeach
                            </select>
                            <button type="button" class="erp-product-trigger" aria-expanded="false"><span class="erp-placeholder">Buscar producto...</span><b aria-hidden="true">⌄</b></button>
                            <div class="erp-product-panel" hidden><input type="search" class="erp-product-search" placeholder="Buscar por nombre o código..." autocomplete="off"><ul class="erp-product-options"></ul></div>
                        </div>
                    </div>
                    <div>
                        <label class="flabel">Solicitado</label>
                        <input type="number" name="cantidad_solicitada" class="finput" min="0.01" step="0.01" placeholder="0" required>
                    </div>
                    <button type="submit" class="lc-btn blue" style="align-self:end;"><svg class="lc-i"><use href="#lc-plus"/></svg> Agregar</button>
                </div>
            </form>
        </div>
        @endif

        <div class="lc-tools">
            <div class="lc-search">
                <svg class="lc-i"><use href="#lc-search"/></svg>
                <input type="text" id="lcBuscar" placeholder="Buscar producto, SKU, lote o quién armó..." oninput="lcFiltrar()">
            </div>

            <div class="lc-dd" id="lcDdFiltros">
                <button type="button" class="lc-btn white sm" style="color:#334155;" onclick="lcDD('lcDdFiltros',event)"><svg class="lc-i"><use href="#lc-filter"/></svg> Filtros <svg class="lc-i"><use href="#lc-chev"/></svg></button>
                <div class="lc-dd-menu" onclick="event.stopPropagation()">
                    <span class="lc-dd-lbl">Estado</span>
                    <select class="lc-sel" style="width:100%;" id="lcEstado" onchange="lcFiltrar()">
                        <option value="">Todos los estados</option>
                        <option value="LISTO">Completo</option>
                        <option value="PROCESO">En proceso</option>
                        <option value="PEND">Pendiente</option>
                        <option value="SINSTOCK">Sin stock</option>
                    </select>
                    <span class="lc-dd-lbl">Armó</span>
                    <select class="lc-sel" style="width:100%;" id="lcArmoSel" onchange="lcFiltrar()">
                        <option value="">Todo el personal</option>
                        @foreach(array_keys($mcPersonas) as $pn)
                            <option value="{{ mb_strtolower($pn) }}">{{ $pn }}</option>
                        @endforeach
                        <option value="__sin__">Sin registrar</option>
                    </select>
                    <button type="button" class="lc-dd-item" style="margin-top:6px;color:var(--lc-blue);" onclick="lcLimpiar()">Limpiar filtros</button>
                </div>
            </div>

            <div class="lc-dd" id="lcDdAcc">
                <button type="button" class="lc-btn white sm" style="color:#334155;" onclick="lcDD('lcDdAcc',event)"><svg class="lc-i"><use href="#lc-sliders"/></svg> Acciones <svg class="lc-i"><use href="#lc-chev"/></svg></button>
                <div class="lc-dd-menu" onclick="event.stopPropagation()">
                    @if($order->estado !== 'COMPLETO')
                    <button type="button" class="lc-dd-item" onclick="document.getElementById('lcAddBox').classList.add('open');lcDD('lcDdAcc',event)"><svg class="lc-i"><use href="#lc-plus"/></svg> Agregar producto</button>
                    @endif
                    <button type="button" class="lc-dd-item" onclick="lcPicking()"><svg class="lc-i"><use href="#lc-printer"/></svg> Imprimir picking</button>
                    <button type="button" class="lc-dd-item" onclick="lcExportCSV()"><svg class="lc-i"><use href="#lc-file"/></svg> Exportar CSV</button>
                </div>
            </div>
        </div>

        <div class="scroll-hint-mobile">← desliza horizontalmente →</div>

        <div class="lc-scroll">
        <table class="lc-tbl" id="lcTabla">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Producto</th>
                    <th>SKU</th>
                    <th class="c">Solicitado</th>
                    <th class="c">Cantidad que sale</th>
                    <th class="c">Pendiente</th>
                    <th class="c">Stock actual</th>
                    <th>Avance</th>
                    <th>Lote</th>
                    <th>Vencimiento</th>
                    <th class="c">Octógonos</th>
                    <th>Últ. salida</th>
                    <th>Armó</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
            @forelse($mcDetalles as $detail)
            @php
                $mcProd   = $detail->product;
                $mcNombre = $mcProd->nombre ?? 'Producto no disponible';
                $mcSku    = $mcProd->sku ?? '';
                $mcSol    = (float) $detail->cantidad_solicitada;
                $mcDesp   = (float) $detail->cantidad_despachada;
                $mcPend   = max($mcSol - $mcDesp, 0);
                $pct      = $mcSol > 0 ? min(($mcDesp / $mcSol) * 100, 100) : 0;
                $st       = $detail->estado_item;
                $mcEstK   = $st === 'COMPLETO' ? 'LISTO' : ($st === 'PARCIAL' ? 'PROCESO' : 'PEND');
                $mcBarC   = $st === 'COMPLETO' ? '#22c55e' : ($st === 'PARCIAL' ? '#f59e0b' : '#ef4444');
                $mcPctC   = $st === 'COMPLETO' ? '#16a34a' : ($st === 'PARCIAL' ? '#d97706' : '#dc2626');
                $mcChipBg = $st === 'COMPLETO' ? '#dcfce7' : ($st === 'PARCIAL' ? '#fef3c7' : '#fee2e2');
                $mcChipFg = $st === 'COMPLETO' ? '#15803d' : ($st === 'PARCIAL' ? '#b45309' : '#b91c1c');
                $mcThumb  = $mcImg($mcProd);

                $mcStockRaw  = $mcProd->stock ?? null;
                $mcStock     = $mcStockRaw !== null ? (float) $mcStockRaw : null;
                $mcStockCero = $mcStock !== null && $mcStock <= 0;
                $mcStockBajo = $mcStock !== null && !$mcStockCero && $mcStock < $mcPend;
                $mcSinStockPend = $mcStockCero && $mcPend > 0;

                $mcArmoN   = $mcArmo($detail);
                $mcLote    = $detail->lote ?? null;
                $mcVenc    = $detail->fecha_vencimiento ?? null;
                $vColor    = '#334155'; $diasVenc = null;
                if ($mcVenc) {
                    $diasVenc = (int) round(now()->diffInDays(\Carbon\Carbon::parse($mcVenc), false));
                    if ($diasVenc < 0)       { $vColor = '#b91c1c'; }
                    elseif ($diasVenc <= 30) { $vColor = '#b45309'; }
                }
                $mcUltD = $mcDesp > 0 ? ($detail->updated_at ?? null) : null;

                // Octógonos
                $mcOcts = [];
                foreach (['octogonos', 'advertencias'] as $campoOct) {
                    $raw = $mcProd->{$campoOct} ?? null;
                    if (is_string($raw) && trim($raw) !== '') {
                        $dec = json_decode($raw, true);
                        $raw = is_array($dec) ? $dec : preg_split('/[,;|]+/', $raw);
                    }
                    if (is_array($raw)) {
                        foreach ($raw as $o) {
                            if (is_string($o) || is_numeric($o)) { $mcOcts[] = trim((string) $o); }
                        }
                    }
                }
                foreach (['azucar'=>'alto_azucar','sodio'=>'alto_sodio','grasas saturadas'=>'alto_grasas_saturadas','grasas trans'=>'alto_grasas_trans'] as $k => $col) {
                    if (!empty($mcProd->{$col} ?? null)) { $mcOcts[] = $k; }
                }
                $mcOcts = array_values(array_unique(array_filter($mcOcts, fn($v) => trim((string) $v) !== '')));
                $mcOctKeys = [];
                foreach ($mcOcts as $o) {
                    $oNorm = strtr(mb_strtolower(trim((string) $o)), ['á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u','ü'=>'u']);
                    if ($oNorm === '') { continue; }
                    if (str_contains($oNorm, 'azuc')) { $ok = 'azucar'; }
                    elseif (str_contains($oNorm, 'sod')) { $ok = 'sodio'; }
                    elseif (str_contains($oNorm, 'grasa') || str_contains($oNorm, 'satur') || str_contains($oNorm, 'trans')) { $ok = 'grasas'; }
                    else { continue; }
                    $mcOctKeys[$ok] = $oNorm;
                }
            @endphp
                <tr class="lc-row {{ $mcSinStockPend ? 'sin-stock' : '' }}" id="row-{{ $detail->id }}" data-order-detail="{{ $detail->id }}"
                    data-product="{{ $detail->product_id }}"
                    data-estado="{{ $mcEstK }}"
                    data-sinstock="{{ $mcSinStockPend ? '1' : '0' }}"
                    data-nombre="{{ $mcNombre }}"
                    data-sku="{{ $mcSku }}"
                    data-stock="{{ $mcStock !== null ? $mcN($mcStock) : '' }}"
                    data-lote="{{ $mcLote ?? '' }}"
                    data-venc="{{ $mcVenc ? \Carbon\Carbon::parse($mcVenc)->format('d/m/Y') : '' }}"
                    data-armo="{{ $mcArmoN ? mb_strtolower($mcArmoN) : '' }}"
                    data-armo-txt="{{ $mcArmoN ?? '' }}"
                    data-search="{{ mb_strtolower($mcNombre.' '.$mcSku.' '.($mcLote ?? '').' '.($mcArmoN ?? '')) }}">

                    <td class="lc-num idx">{{ $loop->iteration }}</td>

                    <td>
                        <div class="lc-prod">
                            <div class="lc-thumb">@if($mcThumb)<img src="{{ $mcThumb }}" alt="" loading="lazy" onerror="this.replaceWith(document.createTextNode('📦'))">@else 📦 @endif</div>
                            <div class="lc-pname">{{ $mcNombre }}</div>
                        </div>
                    </td>

                    <td class="lc-num" style="color:#64748b;">{{ $mcSku !== '' ? $mcSku : '—' }}</td>

                    <td class="c lc-num" style="font-weight:800;">
                        <span id="sol-{{ $detail->id }}" data-val="{{ $detail->cantidad_solicitada }}">{{ number_format($mcSol, 2) }}</span>
                    </td>

                    {{-- Mismo campo del original: cantidad_despachada (min 0, max solicitado, step 0.01) --}}
                    <td class="c">
                        <input type="number" name="cantidad_despachada"
                               form="form-{{ $detail->id }}"
                               class="num-input des-in" id="des-{{ $detail->id }}"
                               min="0" max="{{ $detail->cantidad_solicitada }}" step="0.01"
                               value="{{ $detail->cantidad_despachada }}"
                               required disabled
                               oninput="mcRecalc({{ $detail->id }})"
                               onkeydown="if(event.key==='Escape'){cancelarEdicion({{ $detail->id }});}">
                    </td>

                    <td class="c lc-num" id="pend-{{ $detail->id }}" style="font-weight:800;color:{{ $mcPend > 0 ? '#f59e0b' : '#16a34a' }};">{{ $mcN($mcPend) }}</td>

                    <td class="c lc-num">
                        @if($mcStock === null)
                            <span style="color:#94a3b8;">—</span>
                        @elseif($mcStockCero)
                            <div style="font-weight:800;color:#dc2626;">{{ number_format($mcStock, 2) }}</div>
                            <span class="lc-chip sm" style="background:#fee2e2;color:#b91c1c;">Sin stock</span>
                        @elseif($mcStockBajo)
                            <div style="font-weight:800;color:#b45309;">{{ number_format($mcStock, 2) }}</div>
                            <span class="lc-chip sm" style="background:#fef3c7;color:#b45309;">Stock bajo</span>
                        @else
                            <span style="font-weight:700;">{{ number_format($mcStock, 2) }}</span>
                        @endif
                    </td>

                    <td>
                        <div class="lc-pg">
                            <div class="lc-bar"><div id="bar-{{ $detail->id }}" style="width:{{ $pct }}%;background:{{ $mcBarC }};"></div></div>
                            <b id="pct-{{ $detail->id }}" style="color:{{ $mcPctC }};">{{ number_format($pct, 0) }}%</b>
                        </div>
                        <span class="lc-chip sm" style="margin-top:4px;background:{{ $mcChipBg }};color:{{ $mcChipFg }};">{{ $st }}</span>
                    </td>

                    <td class="lc-num">{{ $mcLote ?: '—' }}</td>
                    <td class="lc-num" style="color:{{ $vColor }};{{ ($diasVenc !== null && $diasVenc < 0) ? 'font-weight:700;' : '' }}" @if($diasVenc !== null) title="{{ $diasVenc < 0 ? 'Vencido' : $diasVenc.' días para vencer' }}" @endif>
                        {{ $mcVenc ? \Carbon\Carbon::parse($mcVenc)->format('d/m/Y') : '—' }}
                    </td>

                    <td class="c">
                        <div class="lc-octs">
                        @forelse($mcOctKeys as $okey => $oRaw)
                            @php
                                $lb = $mcOctLabel($okey);
                                $octImg = $mcOctImgs[$okey] ?? null;
                            @endphp
                            <span class="lc-octw" title="{{ trim($lb[0].' '.$lb[1]) }}">
                                @if($octImg)
                                    <img class="lc-octimg" src="{{ $octImg }}" alt="{{ trim($lb[0].' '.$lb[1]) }}" loading="lazy"
                                         onerror="this.style.display='none';this.nextElementSibling.style.display='inline-flex';">
                                @endif
                                <span class="lc-oct" @if($octImg) style="display:none;" @endif><span>{{ $lb[0] }}</span><span>{{ $lb[1] }}</span></span>
                            </span>
                        @empty
                            <span style="color:#94a3b8;">–</span>
                        @endforelse
                        </div>
                    </td>

                    <td class="lc-num" style="font-size:11.5px;white-space:nowrap;">{{ $mcUltD ? \Carbon\Carbon::parse($mcUltD)->format('d/m H:i') : '—' }}</td>

                    <td data-armador-cell>
                        @if($mcArmoN)
                            <span class="lc-arm"><svg class="lc-i"><use href="#lc-user"/></svg>{{ $mcArmoN }}</span>
                        @else
                            <span style="color:#94a3b8;font-size:11.5px;">Sin registrar</span>
                        @endif
                    </td>

                    <td>
                        <div class="lc-acts">
                            @if($mcEsAdmin)
                            <button type="button" class="lc-ic fechas"
                                title="Editar lote, fecha de producción y vencimiento"
                                data-item-id="{{ $detail->id }}"
                                data-lote="{{ $mcLote ?? '' }}"
                                data-fecha-produccion="{{ ($detail->fecha_produccion ?? null) ? \Carbon\Carbon::parse($detail->fecha_produccion)->format('Y-m-d') : '' }}"
                                data-fecha-vencimiento="{{ $mcVenc ? \Carbon\Carbon::parse($mcVenc)->format('Y-m-d') : '' }}"
                                onclick="abrirModalLoteDesdeBoton(this)">🗓️ Fechas</button>
                            @endif
                            <button type="button" class="lc-ic edit" id="btn-edit-{{ $detail->id }}" title="Editar cantidad que sale" onclick="editar({{ $detail->id }})">
                                <svg class="lc-i"><use href="#lc-pencil"/></svg>
                            </button>
                            <button type="button" class="lc-ic full" id="btn-full-{{ $detail->id }}" title="Completar con la cantidad solicitada" style="display:none;" onclick="completarCantidad({{ $detail->id }})">
                                <svg class="lc-i"><use href="#lc-checks"/></svg>
                            </button>
                            <button type="submit" form="form-{{ $detail->id }}" class="lc-ic save" id="btn-save-{{ $detail->id }}" title="Guardar cambios" style="display:none;">
                                <svg class="lc-i"><use href="#lc-save"/></svg>
                            </button>
                            <button type="button" class="lc-ic cancel" id="btn-cancel-{{ $detail->id }}" title="Cancelar edición" style="display:none;" onclick="cancelarEdicion({{ $detail->id }})">
                                <svg class="lc-i"><use href="#lc-x"/></svg>
                            </button>
                            @if($mcHayEtiqueta)
                            <a href="{{ route('orders.etiqueta.local', $detail) }}" target="_blank" class="lc-ic" title="Imprimir etiqueta">
                                <svg class="lc-i"><use href="#lc-printer"/></svg>
                            </a>
                            @endif
                        </div>
                    </td>
                </tr>
                @if($mcHayConfirm)
                <tr class="lc-confirm-row" data-order-detail="{{ $detail->id }}">
                    <td colspan="14">
                        <div class="distan-confirm-box" data-confirm-url="{{ route('preparation.confirmInformation', $detail) }}" data-migrate-url="{{ route('preparation.migrateConfirmedInformation', $detail) }}" data-csrf="{{ csrf_token() }}" data-requested="{{ $detail->cantidad_solicitada }}" data-prepared="{{ $detail->cantidad_preparada ?? 0 }}"></div>
                    </td>
                </tr>
                @endif
            @empty
                <tr><td colspan="14" class="c" style="text-align:center;color:#94a3b8;padding:26px;">Todavía no hay productos en esta muestra.</td></tr>
            @endforelse
            </tbody>
        </table>
        </div>
        <div class="lc-empty" id="lcVacio">Ningún producto coincide con la búsqueda o el filtro.</div>
        <div class="lc-count"><span id="lcContador">{{ $totalItems }} de {{ $totalItems }}</span> productos</div>
    </div>

    {{-- ─────────── INFORMACIÓN ─────────── --}}
    <div class="lc-pane" data-pane="info">
        @if($mcAllDone)
        <div class="lc-al ok">✅ Todos los ítems completos</div>
        @else
        <div class="lc-al warn">⏳ {{ $completados }} de {{ $totalItems }} ítems completos</div>
        @endif

        <div class="lc-info">
            <div class="lc-box">
                <h4>Datos de la muestra</h4>
                <table class="summary-table">
                    <tr><td>Nº Orden</td><td>{{ $order->numero_orden }}</td></tr>
                    <tr><td>Tipo</td><td>MUESTRA</td></tr>
                    <tr><td>Fecha</td><td>{{ \Carbon\Carbon::parse($order->fecha_pedido ?? now())->format('d M Y') }}</td></tr>
                    <tr><td>Cliente</td><td style="font-size:11px;">{{ $mcClienteNombre ?: 'MUESTRA (sin cliente)' }}</td></tr>
                    <tr><td>Productos</td><td>{{ $totalItems }}</td></tr>
                    <tr><td>Unidades que salen</td><td>{{ $mcN($uDes) }} / {{ $mcN($uSol) }}</td></tr>
                    <tr><td>Tiempo de armado</td><td>{{ $mcTiempoArmado ?? '—' }}@if($mcTiempoArmado && $mcEnCurso) <small>(en curso)</small>@endif</td></tr>
                    <tr><td>Desde el registro</td><td>{{ $mcTiempoTotal ?? '—' }}</td></tr>
                    <tr><td>Personal</td><td style="font-size:11px;">{{ $mcPersonasN ? implode(', ', array_keys($mcPersonas)) : 'Sin registrar' }}</td></tr>
                </table>

                <hr style="border:none;border-top:1px solid #e2e8f0;margin:.75rem 0;">

                <div class="flabel">Estado de ítems</div>
                <div style="display:flex;justify-content:space-between;font-size:12px;padding:3px 0;color:#64748b;"><span>🟢 Completo</span><span style="font-weight:700;color:#15803d;">{{ $completados }}</span></div>
                <div style="display:flex;justify-content:space-between;font-size:12px;padding:3px 0;color:#64748b;"><span>🟡 Parcial</span><span style="font-weight:700;color:#b45309;">{{ $parciales }}</span></div>
                <div style="display:flex;justify-content:space-between;font-size:12px;padding:3px 0;color:#64748b;"><span>🔴 Pendiente</span><span style="font-weight:700;color:#b91c1c;">{{ $pendientes }}</span></div>
            </div>

            {{-- Formulario original: mismas rutas y campos (client_id, observaciones) --}}
            <div class="lc-box">
                <h4>Información de la muestra</h4>
                <form method="POST" action="{{ route('muestras.datos', $order) }}" class="distan-loader-form">
                    @csrf @method('PUT')
                    <label class="flabel">Cliente (opcional)</label>
                    <select name="client_id" class="finput" style="margin-bottom:12px;">
                        <option value="">MUESTRA (sin cliente)</option>
                        @foreach($clients as $client)
                            <option value="{{ $client->id }}" @selected($order->client_id == $client->id)>{{ $client->razon_social }}</option>
                        @endforeach
                    </select>

                    <label class="flabel">Observaciones / detalles</label>
                    <textarea name="observaciones" id="mcObsInput" class="finput" placeholder="Necesidades o detalles de esta muestra...">{{ $order->observaciones }}</textarea>

                    <div style="text-align:right;margin-top:12px;">
                        <button type="submit" class="lc-btn blue sm"><svg class="lc-i"><use href="#lc-save"/></svg> Guardar información</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- ─────────── OBSERVACIONES ─────────── --}}
    <div class="lc-pane" data-pane="obs">
        <div class="lc-box">
            <h4>Observaciones de la muestra</h4>
            <div class="lc-obs-txt">{{ $mcObs ?: 'Sin observaciones registradas.' }}</div>
            <div style="margin-top:10px;">
                <button type="button" class="lc-btn white sm" onclick="lcEditarObs()"><svg class="lc-i"><use href="#lc-pencil"/></svg> Editar observaciones</button>
            </div>
        </div>
    </div>

    {{-- ─────────── HISTORIAL ─────────── --}}
    <div class="lc-pane" data-pane="hist">
        @forelse($mcEventos as $ev)
            <div class="lc-ev">
                <div class="lc-ev-ic">{{ $ev['i'] }}</div>
                <div>
                    <b>{{ $ev['t'] }}</b>
                    @if($ev['d'] !== '')<span>{{ $ev['d'] }}</span>@endif
                </div>
                <time>{{ $ev['f']->format('d/m/Y H:i') }}</time>
            </div>
        @empty
            <div style="text-align:center;color:#94a3b8;padding:24px;">Aún no hay movimientos registrados.</div>
        @endforelse
        <div style="margin-top:8px;font-size:11px;color:var(--lc-muted);">El historial se arma con las fechas de registro de la muestra y sus líneas.</div>
    </div>

    {{-- ─────────── DOCUMENTOS ─────────── --}}
    <div class="lc-pane" data-pane="docs">
        <div style="display:flex;gap:10px;flex-wrap:wrap;">
            @if($mcRutaPdf)
            <a href="{{ $mcRutaPdf }}" target="_blank" class="lc-btn green"><svg class="lc-i"><use href="#lc-file"/></svg> PDF de la muestra</a>
            @endif
            <button type="button" class="lc-btn white" onclick="lcPicking()"><svg class="lc-i"><use href="#lc-printer"/></svg> Hoja de picking</button>
            <button type="button" class="lc-btn white" onclick="lcExportCSV()"><svg class="lc-i"><use href="#lc-file"/></svg> Exportar CSV</button>
        </div>
    </div>
</div>

{{-- ══════════ LÍNEA DE ESTADO ══════════ --}}
<div class="lc-card" style="padding:6px 10px;margin-bottom:12px;">
    <div class="lc-steps">
        @foreach($mcSteps as $k => $stp)
            <div class="lc-step {{ $stp[1] ? 'done' : '' }} {{ $k === $mcCur ? 'cur' : '' }}">
                <div class="dot">@if($stp[1])<svg class="lc-i"><use href="#lc-check"/></svg>@endif</div>
                <b>{{ $stp[0] }}</b>
                <small>{{ $stp[1] ? $mcFechaHora($stp[2]) : '' }}</small>
            </div>
        @endforeach
    </div>
</div>

{{-- ══════════ ACCIONES ══════════ --}}
<div class="lc-actions">
    <button type="button" class="lc-btn white" onclick="lcPicking()"><svg class="lc-i"><use href="#lc-printer"/></svg> Imprimir picking</button>
    <a href="{{ route('orders.index') }}" class="lc-btn white"><svg class="lc-i"><use href="#lc-back"/></svg> Volver a pedidos</a>
</div>

{{-- Formularios de salida por línea (misma ruta del original: muestras.salida) --}}
<div style="display:none;">
@foreach($mcDetalles as $detail)
    <form method="POST" action="{{ route('muestras.salida', $detail) }}" id="form-{{ $detail->id }}" class="distan-loader-form" style="display:none;">
        @csrf @method('PUT')
    </form>
@endforeach
</div>

{{-- ── Modal cámara ── --}}
<div id="modalCamara" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.85);z-index:9999;flex-direction:column;align-items:center;justify-content:center;padding:1rem;">
    <div style="background:#0f172a;border:1px solid #334155;border-radius:12px;width:100%;max-width:420px;overflow:hidden;">
        <div style="background:#1e293b;padding:.75rem 1rem;display:flex;justify-content:space-between;align-items:center;border-bottom:1px solid #334155;">
            <div style="display:flex;align-items:center;gap:8px;">
                <div class="scan-led"></div>
                <span style="color:#7eb8f7;font-size:13px;font-weight:600;">Escáner de cámara</span>
            </div>
            <button type="button" onclick="cerrarCamara()" style="background:none;border:none;color:#94a3b8;font-size:20px;cursor:pointer;line-height:1;padding:2px 6px;">✕</button>
        </div>
        <div style="position:relative;background:#000;">
            <video id="videoEscan" style="width:100%;display:block;max-height:300px;object-fit:cover;" autoplay playsinline muted></video>
            <div style="position:absolute;inset:0;display:flex;align-items:center;justify-content:center;pointer-events:none;">
                <div style="width:220px;height:110px;border:2px solid #22c55e;border-radius:6px;box-shadow:0 0 0 9999px rgba(0,0,0,.45);position:relative;">
                    <span style="position:absolute;top:-2px;left:-2px;width:18px;height:18px;border-top:3px solid #22c55e;border-left:3px solid #22c55e;border-radius:3px 0 0 0;"></span>
                    <span style="position:absolute;top:-2px;right:-2px;width:18px;height:18px;border-top:3px solid #22c55e;border-right:3px solid #22c55e;border-radius:0 3px 0 0;"></span>
                    <span style="position:absolute;bottom:-2px;left:-2px;width:18px;height:18px;border-bottom:3px solid #22c55e;border-left:3px solid #22c55e;border-radius:0 0 0 3px;"></span>
                    <span style="position:absolute;bottom:-2px;right:-2px;width:18px;height:18px;border-bottom:3px solid #22c55e;border-right:3px solid #22c55e;border-radius:0 0 3px 0;"></span>
                    <div style="position:absolute;left:0;right:0;height:2px;background:#22c55e;box-shadow:0 0 8px #22c55e;animation:scanAnim 2s ease-in-out infinite;top:0;"></div>
                </div>
            </div>
        </div>
        <div style="padding:.75rem 1rem;border-top:1px solid #334155;">
            <div id="scanResultado" style="font-size:12px;color:#94a3b8;text-align:center;min-height:24px;">Apunta la cámara al código de barras</div>
            <select id="selectCamara" style="display:none;width:100%;margin-top:8px;padding:6px 8px;background:#1e293b;border:1px solid #334155;color:#c8daf0;border-radius:6px;font-size:12px;"></select>
        </div>
    </div>
</div>

{{-- ── Modal editar lote / vencimiento (solo admin) ── --}}
@if($mcEsAdmin)
<div id="modalLote" class="modal-overlay">
    <div class="modal-box">
        <div class="modal-head">
            <span>🏷️ Editar lote y fechas</span>
            <button type="button" onclick="cerrarModalLote()">✕</button>
        </div>
        <div class="modal-body">
            <div class="modal-warn">
                ℹ️ Estos datos corresponden a <strong>este producto dentro de esta muestra</strong>.
                Los cambios se guardan en el detalle de la orden y no modifican la ficha general de Productos.
            </div>
            <form id="formLote" method="POST" action="">
                @csrf
                @method('PUT')
                <label class="flabel">Lote</label>
                <input type="text" name="lote" id="loteInput" class="finput" style="margin-bottom:10px;" maxlength="100" placeholder="Ej: L-2026-045">

                <label class="flabel">Fecha de producción</label>
                <input type="date" name="fecha_produccion" id="fechaProdInput" class="finput" style="margin-bottom:10px;">

                <label class="flabel">Fecha de vencimiento</label>
                <input type="date" name="fecha_vencimiento" id="fechaVencInput" class="finput" style="margin-bottom:14px;">

                <div style="display:flex;gap:8px;justify-content:flex-end;">
                    <button type="button" class="btn-xs btn-cancel" onclick="cerrarModalLote()">Cancelar</button>
                    <button type="submit" class="btn-xs btn-save">💾 Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

<div class="lc-toast" id="lcToast" role="status" aria-live="polite"></div>

</div>{{-- /.lc --}}

{{-- ══════════ ARMADO EN VIVO: quién armó y avance, actualizado solo ══════════ --}}
<script>
(function(){
  const box=document.getElementById('distanPrepLive'); if(!box) return;
  const url=box.dataset.progressUrl;
  const fmt=n=>Number(n||0).toLocaleString('es-PE',{maximumFractionDigits:3});
  async function refreshPreparation(){
    try{
      const response=await fetch(url,{headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'},cache:'no-store'});
      if(!response.ok) return;
      const data=await response.json();
      document.getElementById('dplPrepared').textContent=fmt(data.prepared);
      document.getElementById('dplPending').textContent=fmt(data.pending);
      document.getElementById('dplRequested').textContent=fmt(data.requested);
      document.getElementById('dplPercent').textContent=(data.percent||0)+'%';
      document.getElementById('dplBar').style.width=Math.min(100,Math.max(0,Number(data.percent)||0))+'%';
      document.getElementById('dplUpdated').textContent='Actualizado automáticamente · '+new Date().toLocaleTimeString('es-PE',{hour:'2-digit',minute:'2-digit',second:'2-digit'});
      (data.details||[]).forEach(item=>{
        const row=document.querySelector('[data-order-detail="'+item.id+'"]'); if(!row) return;
        let tag=row.querySelector('.distan-prep-tag');
        if(!tag){
          tag=document.createElement('span');tag.className='distan-prep-tag';
          const target=row.querySelector('.oc-pname,.lc-pname,.p-name')||row.querySelector('td:nth-child(2)')||row;
          target.appendChild(tag);
        }
        const prepared=Number(item.prepared)||0, requested=Number(item.requested)||0;
        const status=prepared<=0?'Pendiente':(prepared+0.000001>=requested?'Completo':'Parcial');
        tag.className='distan-prep-tag '+(status==='Completo'?'done':(status==='Parcial'?'partial':''));
        tag.textContent='Armado: '+fmt(prepared)+' / '+fmt(requested)+' · '+status;
        tag.title='Pendiente de armado: '+fmt(item.pending);

        // Usuario que registró la preparación, en la columna «Armó»
        const armCell=row.querySelector('td[data-armador-cell], .lc-armador-cell');
        if(armCell){
          armCell.textContent='';
          if(item.prepared_user){
            const label=document.createElement('span');
            label.className='lc-arm';
            label.textContent='👤 '+item.prepared_user;
            armCell.appendChild(label);
            row.dataset.armo=item.prepared_user.toLowerCase();
            row.dataset.armoTxt=item.prepared_user;
          }else{
            armCell.textContent='Sin registrar';
            row.dataset.armo='';
            row.dataset.armoTxt='';
          }
        }
        const confirmBox=document.querySelector('.distan-confirm-box[data-confirm-url*="/detail/'+item.id+'/confirm-information"]') || row.querySelector('.distan-confirm-box');
        if(confirmBox){
          const isComplete=requested>0 && prepared+0.000001>=requested;
          if(item.confirmed_at){
            const migrated=!!item.migrated_at && Number(item.dispatched||0)+0.000001>=Number(item.prepared||0);
            confirmBox.innerHTML='<div><span class="dcb-ok">✓ Información verificada</span>'+(item.confirmed_user?' · '+String(item.confirmed_user).replace(/[<>]/g,''):'')+' · '+new Date(item.confirmed_at).toLocaleString('es-PE')+(item.prepared_user?' · Armado por: '+String(item.prepared_user).replace(/[<>]/g,''):'')+'</div>'+(migrated?'<div class="dcb-ok" style="margin-top:6px">✓ Datos migrados a los campos del pedido</div>':'<div class="dcb-actions"><button type="button" class="dcb-migrate">Migrar confirmación</button><span>Copiará lote y fechas, registrará la cantidad preparada como despachada y actualizará el stock.</span></div>');
            const migrateBtn=confirmBox.querySelector('.dcb-migrate');
            if(migrateBtn){migrateBtn.onclick=async()=>{migrateBtn.disabled=true;migrateBtn.textContent='Migrando…';try{const res=await fetch(confirmBox.dataset.migrateUrl,{method:'POST',headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest','X-CSRF-TOKEN':confirmBox.dataset.csrf}});const body=await res.json();if(!res.ok)throw new Error(body.message||Object.values(body.errors||{}).flat().join(' '));window.location.reload();}catch(err){alert(err.message||'No se pudo migrar la información.');migrateBtn.disabled=false;migrateBtn.textContent='Migrar confirmación';}};}
          }else if(isComplete){
            confirmBox.innerHTML='<button type="button" class="dcb-btn">Confirmar lote y fechas</button><div style="margin-top:4px">Revisa lote, producción y vencimiento antes de confirmar.</div>';
            const btn=confirmBox.querySelector('button');
            btn.onclick=async()=>{
              btn.disabled=true;btn.textContent='Confirmando…';
              try{
                const res=await fetch(confirmBox.dataset.confirmUrl,{method:'POST',headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest','X-CSRF-TOKEN':confirmBox.dataset.csrf}});
                const body=await res.json();
                if(!res.ok) throw new Error(body.message||Object.values(body.errors||{}).flat().join(' '));
                refreshPreparation();
              }catch(err){alert(err.message||'No se pudo confirmar la información.');btn.disabled=false;btn.textContent='Confirmar lote y fechas';}
            };
          }else if(requested>0){
            confirmBox.innerHTML='<span class="dcb-wait">Pendiente: confirma cuando el armado llegue al 100 %.</span>';
          }
        }
      });
      // Actualiza la franja «Personal que armó» y el filtro «Armó» con lo que llegó en vivo
      if(window.mcAfterPrepRefresh) window.mcAfterPrepRefresh();
    }catch(e){ console.warn('No se pudo actualizar el avance de armado.',e); }
  }
  refreshPreparation();
  window.setInterval(refreshPreparation,6000);
})();
</script>

{{-- ══════════ LÓGICA DE LA VISTA ══════════ --}}
<script>
var LC_TOTAL   = @json($totalItems);
var LC_ORDEN   = @json($order->numero_orden);
var LC_CLIENTE = @json($mcClienteNombre ?: 'MUESTRA (sin cliente)');

function mcFmt(n){ return Number(n || 0).toLocaleString('es-PE', { maximumFractionDigits: 2 }); }

/* ── Aviso flotante ── */
var mcToastT = null;
function mcToast(msg, tipo){
    var t = document.getElementById('lcToast'); if (!t) return;
    t.className = 'lc-toast on ' + (tipo || '');
    t.textContent = msg;
    clearTimeout(mcToastT);
    mcToastT = setTimeout(function(){ t.classList.remove('on'); }, 2600);
}

/* ── Pestañas ── */
function lcTab(name, btn) {
    document.querySelectorAll('.lc-pane').forEach(function (p) { p.classList.toggle('on', p.dataset.pane === name); });
    document.querySelectorAll('.lc-tab').forEach(function (b) { b.classList.toggle('on', b === btn); });
}
function lcEditarObs() {
    lcTab('info', document.querySelector('.lc-tab[data-tab="info"]'));
    var o = document.getElementById('mcObsInput');
    if (o) { o.focus(); o.setSelectionRange(o.value.length, o.value.length); }
}

/* ── Edición de la cantidad que sale (lápiz → campo → guardar) ── */
function editar(id) {
    var des = document.getElementById('des-' + id); if (!des) return;
    des.disabled = false;
    document.getElementById('btn-edit-' + id).style.display = 'none';
    ['full', 'save', 'cancel'].forEach(function (k) {
        var b = document.getElementById('btn-' + k + '-' + id);
        if (b) b.style.display = 'inline-flex';
    });
    des.focus(); des.select();
}
function cancelarEdicion(id) {
    var des = document.getElementById('des-' + id); if (!des) return;
    des.value = des.defaultValue;
    des.disabled = true;
    document.getElementById('btn-edit-' + id).style.display = 'inline-flex';
    ['full', 'save', 'cancel'].forEach(function (k) {
        var b = document.getElementById('btn-' + k + '-' + id);
        if (b) b.style.display = 'none';
    });
    mcRecalc(id);
}
function completarCantidad(id) {
    var sol = document.getElementById('sol-' + id), des = document.getElementById('des-' + id);
    if (!sol || !des) return;
    des.value = sol.dataset.val;
    mcRecalc(id);
    des.focus();
}
/* Recalcula pendiente y avance mientras se escribe (solo vista; lo guardado lo decide el servidor) */
function mcRecalc(id) {
    var solEl = document.getElementById('sol-' + id), desEl = document.getElementById('des-' + id);
    if (!solEl || !desEl) return;
    var sol = parseFloat(solEl.dataset.val) || 0, des = parseFloat(desEl.value) || 0;
    var pend = Math.max(sol - des, 0);
    var pct = sol > 0 ? Math.min(des / sol * 100, 100) : 0;
    var col = pct >= 100 ? '#22c55e' : (pct > 0 ? '#f59e0b' : '#ef4444');
    var colT = pct >= 100 ? '#16a34a' : (pct > 0 ? '#d97706' : '#dc2626');
    var p = document.getElementById('pend-' + id);
    if (p) { p.textContent = mcFmt(pend); p.style.color = pend > 0 ? '#f59e0b' : '#16a34a'; }
    var b = document.getElementById('bar-' + id); if (b) { b.style.width = pct + '%'; b.style.background = col; }
    var t = document.getElementById('pct-' + id); if (t) { t.textContent = Math.round(pct) + '%'; t.style.color = colT; }
}

/* ── Modal lote / vencimiento ── */
function abrirModalLoteDesdeBoton(boton) {
    abrirModalLote(boton.dataset.itemId, boton.dataset.lote || '', boton.dataset.fechaProduccion || '', boton.dataset.fechaVencimiento || '');
}
function abrirModalLote(id, lote, fechaProduccion, fechaVencimiento) {
    var m = document.getElementById('modalLote'); if (!m) return;
    document.getElementById('formLote').action = '/order-details/' + id + '/lote';
    document.getElementById('loteInput').value = lote || '';
    document.getElementById('fechaProdInput').value = fechaProduccion || '';
    document.getElementById('fechaVencInput').value = fechaVencimiento || '';
    m.style.display = 'flex';
}
function cerrarModalLote() { var m = document.getElementById('modalLote'); if (m) m.style.display = 'none'; }
(function () {
    var m = document.getElementById('modalLote');
    if (m) m.addEventListener('click', function (e) { if (e.target === this) cerrarModalLote(); });
})();

/* ── Búsqueda + filtros (solo oculta/muestra filas) ── */
function lcFiltrar() {
    var q = (document.getElementById('lcBuscar').value || '').trim().toLowerCase();
    var est = document.getElementById('lcEstado').value;
    var arm = (document.getElementById('lcArmoSel') || {}).value || '';
    var n = 0;
    document.querySelectorAll('#lcTabla tr.lc-row').forEach(function (tr) {
        var okArm = !arm || (arm === '__sin__' ? !tr.dataset.armo : tr.dataset.armo === arm);
        var okEst = !est || (est === 'SINSTOCK' ? tr.dataset.sinstock === '1' : tr.dataset.estado === est);
        var ok = (!q || (tr.dataset.search || '').indexOf(q) !== -1) && okEst && okArm;
        tr.style.display = ok ? '' : 'none';
        var conf = tr.nextElementSibling;
        if (conf && conf.classList.contains('lc-confirm-row')) conf.style.display = ok ? '' : 'none';
        if (ok) n++;
    });
    document.getElementById('lcVacio').style.display = n ? 'none' : 'block';
    document.getElementById('lcContador').textContent = n + ' de ' + LC_TOTAL;
}
function lcLimpiar() {
    document.getElementById('lcBuscar').value = '';
    document.getElementById('lcEstado').value = '';
    var a = document.getElementById('lcArmoSel'); if (a) a.value = '';
    lcFiltrar();
}

/* ── Dropdowns ── */
function lcDD(id, ev) {
    ev.stopPropagation();
    document.querySelectorAll('.lc-dd.open').forEach(function (d) { if (d.id !== id) d.classList.remove('open'); });
    document.getElementById(id).classList.toggle('open');
}
document.addEventListener('click', function () {
    document.querySelectorAll('.lc-dd.open').forEach(function (d) { d.classList.remove('open'); });
});

/* ── Se llama después de cada actualización en vivo del armado ── */
window.mcAfterPrepRefresh = function () {
    var nombres = {};
    document.querySelectorAll('#lcTabla tr.lc-row').forEach(function (tr) {
        var n = (tr.dataset.armoTxt || '').trim();
        if (n) nombres[n] = true;
    });
    var lista = Object.keys(nombres).sort();
    var c = document.getElementById('mcBandCount'), nm = document.getElementById('mcBandNames');
    if (c) c.textContent = lista.length ? (lista.length + (lista.length === 1 ? ' persona' : ' personas')) : 'Sin registrar';
    if (nm) nm.textContent = lista.length ? lista.join(' · ') : 'El nombre de quien arma aparece apenas se registra la preparación.';
    var sel = document.getElementById('lcArmoSel');
    if (sel) {
        var actual = sel.value;
        var existentes = {};
        Array.prototype.forEach.call(sel.options, function (o) { existentes[o.value] = true; });
        var sin = Array.prototype.filter.call(sel.options, function (o) { return o.value === '__sin__'; })[0];
        lista.forEach(function (n) {
            var v = n.toLowerCase();
            if (!existentes[v]) {
                var o = document.createElement('option'); o.value = v; o.textContent = n;
                sel.insertBefore(o, sin || null);
            }
        });
        sel.value = actual;
    }
    lcFiltrar();
};

/* ── Exportar CSV (sin montos) ── */
function lcExportCSV() {
    var head = ['SKU', 'Producto', 'Solicitado', 'Sale', 'Pendiente', 'Stock actual', 'Lote', 'Vencimiento', 'Armó'];
    var esc = function (v) { return '"' + String(v == null ? '' : v).replace(/"/g, '""') + '"'; };
    var rows = [];
    document.querySelectorAll('#lcTabla tr.lc-row').forEach(function (tr) {
        var id = tr.id.replace('row-', '');
        var sol = parseFloat((document.getElementById('sol-' + id) || { dataset: {} }).dataset.val) || 0;
        var des = parseFloat((document.getElementById('des-' + id) || {}).value) || 0;
        rows.push([tr.dataset.sku, tr.dataset.nombre, sol, des, Math.max(sol - des, 0), tr.dataset.stock, tr.dataset.lote, tr.dataset.venc, tr.dataset.armoTxt]);
    });
    var csv = [head].concat(rows).map(function (r) { return r.map(esc).join(','); }).join('\r\n');
    var blob = new Blob(['\ufeff' + csv], { type: 'text/csv;charset=utf-8;' });
    var a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = 'muestra-' + LC_ORDEN + '.csv';
    document.body.appendChild(a); a.click(); a.remove();
    setTimeout(function () { URL.revokeObjectURL(a.href); }, 1000);
}

/* ── Imprimir picking ── */
function lcEsc(s) { return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) { return ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'})[c]; }); }
function lcPicking() {
    var w = window.open('', '_blank');
    if (!w) { alert('Permite las ventanas emergentes para imprimir.'); return; }
    var filas = '', i = 0;
    document.querySelectorAll('#lcTabla tr.lc-row').forEach(function (tr) {
        var id = tr.id.replace('row-', '');
        var sol = parseFloat((document.getElementById('sol-' + id) || { dataset: {} }).dataset.val) || 0;
        var des = parseFloat((document.getElementById('des-' + id) || {}).value) || 0;
        var pend = Math.max(sol - des, 0);
        i++;
        filas += '<tr><td>' + i + '</td><td>' + lcEsc(tr.dataset.sku) + '</td><td>' + lcEsc(tr.dataset.nombre) +
                 '</td><td>' + lcEsc(tr.dataset.lote || '—') + '</td><td class="n">' + sol + '</td><td class="n">' + des +
                 '</td><td class="n">' + pend + '</td><td>' + lcEsc(tr.dataset.armoTxt || '') + '</td><td class="chk"></td></tr>';
    });
    var css = 'body{font-family:Arial,Helvetica,sans-serif;margin:18px;color:#0f172a}h1{font-size:20px;margin:0 0 4px}' +
              '.s{font-size:13px;color:#475569;margin-bottom:14px}table{width:100%;border-collapse:collapse;font-size:12px}' +
              'th,td{border:1px solid #94a3b8;padding:6px 8px;text-align:left}th{background:#e2e8f0}.n{text-align:right;font-family:monospace}' +
              '.chk{width:50px}@page{size:A4;margin:10mm}';
    w.document.write('<!doctype html><html><head><meta charset="utf-8"><title>Picking ' + lcEsc(LC_ORDEN) + '</title><style>' + css +
        '</style></head><body><h1>Picking de muestra · ' + lcEsc(LC_ORDEN) + '</h1><div class="s">Cliente: ' + lcEsc(LC_CLIENTE) +
        ' · ' + new Date().toLocaleString('es-PE') + '</div><table><thead><tr><th>#</th><th>SKU</th><th>Producto</th><th>Lote</th>' +
        '<th>Solicitado</th><th>Sale</th><th>Pendiente</th><th>Armó</th><th>✓</th></tr></thead><tbody>' + filas + '</tbody></table></body></html>');
    w.document.close();
    w.focus();
    setTimeout(function () { w.print(); }, 350);
}

/* ── Scanner (teclado / lector físico) ──
   Si el producto ya está en la muestra: salta a su fila y abre la edición.
   Si no está: abre «Agregar producto» con el producto elegido. */
var mcScanner = document.getElementById('scanner');
if (mcScanner) mcScanner.addEventListener('keypress', function (e) {
    if (e.key !== 'Enter') return;
    e.preventDefault();
    var input = this;
    var codigo = input.value.trim();
    if (!codigo) return;
    input.value = '';

    fetch('/buscar-producto/' + encodeURIComponent(codigo))
        .then(function (res) { return res.json(); })
        .then(function (data) {
            if (!data || !data.id) { mcToast('❌ Producto no encontrado', 'err'); return; }

            var fila = document.querySelector('#lcTabla tr.lc-row[data-product="' + data.id + '"]');
            if (fila) {
                lcTab('productos', document.querySelector('.lc-tab[data-tab="productos"]'));
                fila.style.display = '';
                fila.scrollIntoView({ behavior: 'smooth', block: 'center' });
                fila.classList.remove('flash'); void fila.offsetWidth; fila.classList.add('flash');
                editar(fila.id.replace('row-', ''));
                mcToast('✅ ' + (fila.dataset.nombre || 'Producto') + ': escribe la cantidad que sale', 'ok');
                return;
            }

            var add = document.getElementById('lcAddBox');
            var sel = document.querySelector('#lcAddBox select[name="product_id"]');
            if (!add || !sel) { mcToast('Este producto no está en la muestra y ya no se pueden agregar más.', 'err'); return; }
            add.classList.add('open');
            sel.value = data.id;
            sel.dispatchEvent(new Event('change', { bubbles: true }));
            if (String(sel.value) !== String(data.id)) { mcToast('No se pudo seleccionar el producto escaneado.', 'err'); return; }
            var cant = document.querySelector('#lcAddBox input[name="cantidad_solicitada"]');
            if (cant) { cant.focus(); cant.select(); }
        })
        .catch(function () { mcToast('Error buscando el producto', 'err'); });
});

/* ── Cámara ZXing ── */
var codeReader = null;
var streamActual = null;

function mcCargarZXing(ok, fallo) {
    if (typeof ZXing !== 'undefined') { ok(); return; }
    var s = document.createElement('script');
    s.src = 'https://unpkg.com/@zxing/library@0.19.1/umd/index.min.js';
    s.onload = ok;
    s.onerror = fallo;
    document.head.appendChild(s);
}
function abrirCamara() {
    document.getElementById('modalCamara').style.display = 'flex';
    var resultado = document.getElementById('scanResultado');
    resultado.textContent = 'Cargando escáner...';
    mcCargarZXing(iniciarEscaneo, function () {
        resultado.innerHTML = '<span style="color:#ef4444;">No se pudo cargar el escáner. Revisa tu conexión.</span>';
    });
}
function cerrarCamara() {
    document.getElementById('modalCamara').style.display = 'none';
    detenerStream();
}
function detenerStream() {
    if (codeReader) { codeReader.reset(); codeReader = null; }
    if (streamActual) { streamActual.getTracks().forEach(function (t) { t.stop(); }); streamActual = null; }
    var video = document.getElementById('videoEscan');
    if (video) video.srcObject = null;
}
function iniciarEscaneo() {
    var resultado = document.getElementById('scanResultado');
    var selectCam = document.getElementById('selectCamara');

    if (typeof ZXing === 'undefined') {
        resultado.innerHTML = '<span style="color:#ef4444;">Error: librería no cargada</span>';
        return;
    }
    codeReader = new ZXing.BrowserMultiFormatReader();
    resultado.textContent = 'Iniciando cámara...';

    codeReader.listVideoInputDevices().then(function (devices) {
        if (!devices || devices.length === 0) {
            resultado.innerHTML = '<span style="color:#ef4444;">No se encontró cámara</span>';
            return;
        }
        if (devices.length > 1) {
            selectCam.style.display = 'block';
            selectCam.innerHTML = '';
            devices.forEach(function (d, i) {
                var opt = document.createElement('option');
                opt.value = d.deviceId;
                opt.textContent = d.label || ('Cámara ' + (i + 1));
                if (d.label && d.label.toLowerCase().includes('back')) opt.selected = true;
                selectCam.appendChild(opt);
            });
            selectCam.onchange = function () { codeReader.reset(); empezarConDispositivo(this.value); };
            empezarConDispositivo(selectCam.value);
        } else {
            empezarConDispositivo(devices[0].deviceId);
        }
    }).catch(function (err) {
        resultado.innerHTML = '<span style="color:#ef4444;">Sin permiso de cámara</span>';
        console.error(err);
    });
}
function empezarConDispositivo(deviceId) {
    var video = document.getElementById('videoEscan');
    var resultado = document.getElementById('scanResultado');
    resultado.textContent = 'Apunta la cámara al código de barras';

    codeReader.decodeFromVideoDevice(deviceId, video, function (result, err) {
        if (result) {
            var codigo = result.getText();
            resultado.innerHTML = '✅ <strong style="color:#22c55e;">' + lcEsc(codigo) + '</strong>';
            if (navigator.vibrate) navigator.vibrate(120);
            cerrarCamara();
            var inputScanner = document.getElementById('scanner');
            in
