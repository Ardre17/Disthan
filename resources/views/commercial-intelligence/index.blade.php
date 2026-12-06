@extends('layouts.app')

@section('content')
<style>
.ci{--navy:#1e3a5f;--blue:#1d7ff2;--line:#dfe6ef;--muted:#64748b;--text:#172033;background:#f1f4f8;padding:20px;color:var(--text);font-family:'Segoe UI',Arial,sans-serif;min-height:100vh}
.ci *{box-sizing:border-box}.ci-head{background:var(--navy);color:#fff;border-radius:12px;padding:18px 22px;display:flex;align-items:center;justify-content:space-between;gap:14px;margin-bottom:14px}.ci-head h1{font-size:21px;margin:0 0 4px;font-weight:800}.ci-head p{margin:0;color:#d5e2f0;font-size:12px}.ci-tag{font-size:10px;background:#294d75;padding:7px 10px;border-radius:7px;white-space:nowrap}
.ci-filters{background:#fff;border:1px solid var(--line);border-radius:12px;padding:13px;margin-bottom:12px;display:flex;gap:10px;align-items:end;flex-wrap:wrap}.ci-field{display:flex;flex-direction:column;gap:5px;min-width:145px}.ci-field label{font-size:10px;text-transform:uppercase;letter-spacing:.05em;font-weight:800;color:var(--muted)}.ci-field input,.ci-field select{height:36px;border:1px solid #cbd5e1;border-radius:7px;padding:0 9px;font:inherit;font-size:12px;min-width:145px;background:#fff;color:#172033}.ci-field.product-field{min-width:230px;flex:1}.ci-field.product-field input{width:100%}.ci-btn{height:36px;padding:0 14px;border:0;border-radius:7px;background:var(--blue);color:#fff;font-weight:700;font-size:12px;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;justify-content:center}.ci-btn.light{background:#f1f5f9;color:#1e40af;border:1px solid #cbd5e1}
.ci-tabs{display:flex;gap:7px;margin:0 0 14px;border-bottom:1px solid #d8e0ea}.ci-tab{padding:10px 16px;background:#e7edf5;color:#52647a;text-decoration:none;font-size:12px;font-weight:800;border-radius:8px 8px 0 0;border:1px solid transparent}.ci-tab.active{background:#fff;color:#1d4ed8;border-color:var(--line);border-bottom-color:#fff;margin-bottom:-1px}
.ci-kpis{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:11px;margin-bottom:14px}.ci-kpi{background:#fff;border:1px solid var(--line);border-radius:12px;padding:14px 15px;min-width:0}.ci-kpi small{display:block;color:var(--muted);font-size:10px;font-weight:800;text-transform:uppercase}.ci-kpi strong{display:block;font-size:24px;line-height:1.25;margin:5px 0 2px;font-weight:800;font-variant-numeric:tabular-nums}.ci-kpi span{font-size:10px;color:#94a3b8}
.ci-grid{display:grid;grid-template-columns:minmax(0,1.25fr) minmax(300px,.75fr);gap:14px;margin-bottom:14px}.ci-card{background:#fff;border:1px solid var(--line);border-radius:12px;padding:15px;min-width:0;margin-bottom:14px}.ci-card h2{font-size:14px;margin:0 0 12px;color:var(--navy);font-weight:800}.ci-sub{font-size:11px;color:var(--muted);font-weight:500;margin-left:5px}.ci-table-wrap{width:100%;overflow-x:auto}.ci-table{border-collapse:collapse;width:100%;font-size:11.5px;white-space:nowrap;table-layout:auto}.ci-table th{text-align:left;padding:10px 9px;background:#f8fafc;color:#475569;font-size:10px;text-transform:uppercase;letter-spacing:.025em;border-bottom:1px solid var(--line);vertical-align:middle}.ci-table td{padding:10px 9px;border-bottom:1px solid #eef2f7;vertical-align:middle}.ci-table th.ci-num{text-align:right}.ci-table td.ci-num{text-align:right;font-variant-numeric:tabular-nums;font-family:Consolas,monospace}.ci-table tbody tr:hover{background:#f8fbff}.ci-table tr:last-child td{border-bottom:0}.ci-table--summary{min-width:1450px}.ci-table--detail{min-width:1350px}.ci-table--summary th:first-child,.ci-table--summary td:first-child{min-width:220px;white-space:normal}.ci-table--detail th:nth-child(2),.ci-table--detail td:nth-child(2){min-width:230px;white-space:normal}.ci-table .ci-action-cell{text-align:center;white-space:nowrap}.ci-money{font-weight:700;color:#0f766e}.ci-money-loss{font-weight:700;color:#b45309}.ci-table tfoot th,.ci-table tfoot td{background:#f1f5f9;border-top:2px solid #cbd5e1;font-weight:900}
.ci-pill{display:inline-flex;padding:4px 8px;border-radius:6px;font-size:9px;font-weight:900;white-space:nowrap}.p-alta{background:#fee2e2;color:#b91c1c}.p-media{background:#fef3c7;color:#92400e}.p-seguimiento{background:#dbeafe;color:#1d4ed8}.p-atendido{background:#dcfce7;color:#15803d}
.ci-bars{display:flex;flex-direction:column;gap:12px}.ci-bar-row{display:grid;grid-template-columns:minmax(120px,145px) minmax(60px,1fr) 65px;gap:9px;align-items:center;font-size:11px}.ci-bar-track{height:9px;border-radius:99px;background:#edf2f7;overflow:hidden}.ci-bar-fill{height:100%;border-radius:99px;background:#1d7ff2}.ci-legend{display:flex;gap:12px;flex-wrap:wrap;margin:5px 0 8px;font-size:10px;color:var(--muted)}.ci-dot{display:inline-block;width:8px;height:8px;border-radius:3px;margin-right:4px}.ci-empty{text-align:center;color:#94a3b8;padding:22px;font-size:12px}.ci-foot{font-size:10px;color:#64748b;line-height:1.5;margin-top:12px}.ci-link{color:#1d4ed8;text-decoration:none;font-weight:800}.ci-link:hover{text-decoration:underline}.ci-back{display:inline-flex;margin-bottom:10px;color:#1d4ed8;text-decoration:none;font-size:12px;font-weight:800}.ci-detail-head{display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap}
@media(max-width:1100px){.ci-kpis{grid-template-columns:repeat(3,minmax(0,1fr))}.ci-grid{grid-template-columns:1fr}}@media(max-width:650px){.ci{padding:10px}.ci-head{align-items:flex-start;flex-direction:column}.ci-kpis{grid-template-columns:1fr 1fr}.ci-kpi strong{font-size:20px}.ci-field{flex:1;min-width:calc(50% - 8px)}.ci-field input,.ci-field select{width:100%;min-width:0}.ci-field.product-field{min-width:100%}.ci-btn{flex:1}.ci-tab{flex:1;text-align:center;padding:9px 5px}.ci-bar-row{grid-template-columns:110px 1fr 55px}}

.ci-info-wrap{display:inline-flex;position:relative;vertical-align:middle;margin-left:7px}
.ci-info-btn{width:19px;height:19px;border:1px solid #93c5fd;border-radius:50%;background:#eff6ff;color:#1d4ed8;font-size:12px;font-weight:900;line-height:17px;padding:0;cursor:pointer;display:inline-flex;align-items:center;justify-content:center}
.ci-info-btn:hover,.ci-info-btn[aria-expanded=true]{background:#1d4ed8;color:#fff}
.ci-info-panel{position:absolute;z-index:50;top:27px;left:0;width:min(340px,calc(100vw - 48px));white-space:normal;background:#fff;border:1px solid #cbd5e1;border-radius:10px;padding:12px 14px;box-shadow:0 12px 28px rgba(15,23,42,.18);color:#334155;font-size:11px;font-weight:400;line-height:1.55;text-transform:none;letter-spacing:normal}
.ci-info-panel ul{padding-left:17px;margin:6px 0}.ci-info-panel li{margin:3px 0}

/* ===== Gráficos · layout uniforme ===== */
.ci-chart-kpis{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:10px;margin-bottom:14px}
.ci-chart-kpi{border:1px solid var(--line);border-left:4px solid var(--navy);border-radius:10px;padding:11px 12px;background:#fff;min-width:0}
.ci-chart-kpi.is-blue{border-left-color:#2563eb}.ci-chart-kpi.is-teal{border-left-color:#0f766e}.ci-chart-kpi.is-amber{border-left-color:#f59e0b}.ci-chart-kpi.is-red{border-left-color:#dc2626}.ci-chart-kpi.is-violet{border-left-color:#8b5cf6}
.ci-chart-kpi small{display:block;color:var(--muted);font-size:9px;text-transform:uppercase;font-weight:800;letter-spacing:.03em;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.ci-chart-kpi strong{font-size:clamp(13px,1.1vw,17px);color:var(--navy);display:block;margin-top:4px;font-variant-numeric:tabular-nums;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.ci-chart-kpi span{display:block;font-size:9.5px;color:#94a3b8;margin-top:2px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.ci-chart-kpi strong.is-up{color:#15803d}.ci-chart-kpi strong.is-down{color:#b45309}

.ci-chart-grid{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:14px;margin-bottom:14px;align-items:stretch}
.ci-chart-card{background:#fff;border:1px solid var(--line);border-radius:12px;padding:14px 16px;min-width:0;display:flex;flex-direction:column}
.ci-span-2{grid-column:span 2}.ci-span-3{grid-column:span 3}.ci-chart-full{grid-column:1/-1}
.ci-chart-head{display:flex;align-items:flex-start;justify-content:space-between;gap:8px;margin-bottom:10px;min-height:34px}
.ci-chart-head h2{font-size:13.5px;color:var(--navy);margin:0;line-height:1.25}
.ci-chart-head .ci-chart-sub{display:block;font-size:10px;color:var(--muted);font-weight:500;line-height:1.4;margin-top:2px}
.ci-chart-head .ci-info-wrap{margin-left:0;flex:0 0 auto}
.ci-chart-head .ci-info-panel{left:auto;right:0}
.ci-chart-note{font-size:10px;color:var(--muted);line-height:1.45;margin:0 0 12px}

.ci-chart-scroll{width:100%;flex:1 1 auto;display:flex;min-height:0}
.ci-chart-box{position:relative;width:100%;flex:1 1 auto;height:230px;min-height:230px}
.ci-chart-box.tall{height:270px;min-height:270px}
.ci-chart-svg{width:100%;height:auto;display:block;overflow:visible}
.ci-chart-box .ci-chart-svg{position:absolute;inset:0;width:100%;height:100%}

.ci-donut{display:flex;align-items:center;gap:14px;min-height:230px}
.ci-donut svg{flex:0 0 150px;width:150px;height:150px}
.ci-donut-list{flex:1;min-width:0;list-style:none;margin:0;padding:0;max-height:210px;overflow-y:auto;font-size:11px}
.ci-donut-list li{display:grid;grid-template-columns:10px minmax(0,1fr) auto;gap:7px;align-items:center;padding:6px 0;border-bottom:1px solid #eef2f7}
.ci-donut-list li:last-child{border-bottom:0}
.ci-donut-list .nm{overflow:hidden;text-overflow:ellipsis;white-space:nowrap;color:#334155}
.ci-donut-list .vl{text-align:right;font-variant-numeric:tabular-nums;color:#1e3a5f;font-weight:800}
.ci-donut-list .vl small{display:block;font-weight:500;color:#94a3b8;font-size:9.5px}

.ci-chart-legend{display:flex;gap:12px;flex-wrap:wrap;font-size:10px;color:#475569;margin-top:10px}
.ci-chart-legend span{display:inline-flex;align-items:center;gap:5px}
.ci-chart-swatch{width:9px;height:9px;border-radius:3px;display:inline-block}
.ci-chart-swatch.line{height:0;width:16px;border-top:2px dashed #94a3b8;border-radius:0;background:none!important}
.ci-chart-tooltip{font-size:10px;color:#475569}

.ci-chart-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:8px;margin-top:10px}
.ci-chart-stat{background:#f8fafc;border:1px solid #eef2f7;border-radius:8px;padding:7px 9px;min-width:0}
.ci-chart-stat small{display:block;font-size:9px;color:var(--muted);text-transform:uppercase;font-weight:800;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.ci-chart-stat b{display:block;font-size:12px;color:var(--navy);font-variant-numeric:tabular-nums;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;margin-top:2px}
.ci-chart-stat b.is-up{color:#15803d}.ci-chart-stat b.is-down{color:#b45309}

.ci-watch{list-style:none;margin:0;padding:0;flex:1}
.ci-watch li{display:grid;grid-template-columns:24px minmax(0,1fr) auto;gap:10px;align-items:center;padding:10px 0;border-bottom:1px solid #eef2f7}
.ci-watch li:last-child{border-bottom:0}
.ci-watch .rk{width:24px;height:24px;border-radius:7px;background:#eef2f7;color:var(--navy);font-weight:800;font-size:10px;display:flex;align-items:center;justify-content:center}
.ci-watch .nm{font-size:11.5px;font-weight:700;color:var(--text);overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.ci-watch .meta{font-size:10px;color:var(--muted);font-family:Consolas,monospace;margin-top:2px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.ci-watch .rt{text-align:right}
.ci-watch .rt small{display:block;font-size:9.5px;color:#94a3b8;margin-top:3px}

@media(max-width:1280px){.ci-chart-kpis{grid-template-columns:repeat(3,minmax(0,1fr))}.ci-span-2{grid-column:span 3}.ci-span-2.ci-span-md-full{grid-column:1/-1}}
@media(max-width:850px){.ci-chart-grid{grid-template-columns:1fr}.ci-span-2,.ci-span-3,.ci-chart-full,.ci-span-2.ci-span-md-full{grid-column:auto}.ci-chart-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:650px){.ci-chart-scroll{overflow-x:auto}.ci-chart-scroll .ci-chart-box{min-width:540px}.ci-chart-stats{grid-template-columns:repeat(2,minmax(0,1fr))}.ci-donut{flex-direction:column;align-items:stretch}.ci-donut svg{align-self:center}.ci-donut-list{max-height:none}}

/* ===== Análisis en tablas ===== */
.ci-kpis--tight .ci-kpi strong{font-size:clamp(15px,1.35vw,20px);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.ci-kpis--tight .ci-kpi span{display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.ci-insights{display:grid;grid-template-columns:repeat(auto-fit,minmax(250px,1fr));gap:10px;margin-bottom:14px}
.ci-insight{background:#fff;border:1px solid var(--line);border-left:4px solid var(--blue);border-radius:10px;padding:10px 12px;font-size:11.5px;line-height:1.5;color:#334155;min-width:0}
.ci-insight b{color:var(--navy)}
.ci-insight small{display:block;font-size:9px;text-transform:uppercase;letter-spacing:.04em;font-weight:800;color:var(--muted);margin-bottom:3px}
.ci-insight.warn{border-left-color:#f59e0b}.ci-insight.bad{border-left-color:#dc2626}.ci-insight.ok{border-left-color:#16a34a}
.ci-prio-bar{display:flex;height:10px;border-radius:99px;overflow:hidden;background:#edf2f7;margin:4px 0 8px}
.ci-prio-bar i{display:block;height:100%}
.ci-toolbar{display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin:0 0 10px}
.ci-toolbar input[type=search]{height:32px;border:1px solid #cbd5e1;border-radius:7px;padding:0 10px;font:inherit;font-size:12px;min-width:220px;flex:1;max-width:340px;background:#fff;color:#172033}
.ci-toolbar .ci-btn{height:32px;font-size:11px}
.ci-toolbar .ci-count{font-size:11px;color:var(--muted);margin-left:auto}
.ci-toolbar .ci-hint{flex-basis:100%;font-size:10px;color:var(--muted);line-height:1.5}
.ci-table-wrap--scroll{max-height:70vh;overflow:auto}
.ci-table-wrap--scroll thead th{position:sticky;top:0;z-index:3;box-shadow:0 1px 0 var(--line)}
.ci-table[data-ci-sort] thead th{cursor:pointer;user-select:none}
.ci-table[data-ci-sort] thead th.ci-action-cell{cursor:default}
.ci-table[data-ci-sort] thead th.is-asc::after{content:' ▲';font-size:8px;color:#1d4ed8}
.ci-table[data-ci-sort] thead th.is-desc::after{content:' ▼';font-size:8px;color:#1d4ed8}
.ci-sticky-first thead th:first-child{position:sticky;left:0;z-index:5;background:#f8fafc}
.ci-sticky-first tbody td:first-child{position:sticky;left:0;z-index:2;background:#fff}
.ci-sticky-first tbody tr:hover td:first-child{background:#f8fbff}
.ci-sticky-first tfoot th:first-child{position:sticky;left:0;z-index:2;background:#f1f5f9}
.ci-meter{display:inline-block;width:44px;height:6px;border-radius:99px;background:#edf2f7;vertical-align:middle;margin-right:6px;overflow:hidden}
.ci-meter i{display:block;height:100%;border-radius:99px}
.ci-meter i.g{background:#16a34a}.ci-meter i.a{background:#f59e0b}.ci-meter i.r{background:#ef4444}
.ci-share{display:block;font-size:9.5px;font-weight:500;color:#94a3b8;font-family:'Segoe UI',Arial,sans-serif}
.ci-hot{color:#b91c1c!important}
.ci-abc{display:inline-flex;min-width:18px;justify-content:center;padding:2px 5px;border-radius:5px;font-size:9px;font-weight:900;margin-left:6px;vertical-align:middle}
.ci-abc.a{background:#dbeafe;color:#1d4ed8}.ci-abc.b{background:#fef3c7;color:#92400e}.ci-abc.c{background:#f1f5f9;color:#64748b}
.ci-row-alta td:first-child{box-shadow:inset 3px 0 0 #ef4444}.ci-row-media td:first-child{box-shadow:inset 3px 0 0 #f59e0b}.ci-row-seguimiento td:first-child{box-shadow:inset 3px 0 0 #3b82f6}.ci-row-atendido td:first-child{box-shadow:inset 3px 0 0 #16a34a}
@media(max-width:650px){.ci-toolbar input[type=search]{min-width:0;max-width:none}.ci-toolbar .ci-count{margin-left:0}}

/* ===== Menú único Exportar / Imprimir ===== */
.ci-export{position:relative;margin-left:auto}
.ci-export>summary{list-style:none;user-select:none;gap:8px;background:#166534}
.ci-export>summary::-webkit-details-marker{display:none}
.ci-export>summary::marker{content:''}
.ci-export[open]>summary{background:#14532d}
.ci-export-panel{position:absolute;right:0;top:calc(100% + 6px);z-index:60;width:320px;max-width:calc(100vw - 32px);background:#fff;border:1px solid #cbd5e1;border-radius:10px;box-shadow:0 12px 28px rgba(15,23,42,.18);padding:6px}
.ci-export-item{display:flex;gap:10px;align-items:flex-start;padding:9px 10px;border-radius:8px;text-decoration:none;color:#172033}
.ci-export-item:hover,.ci-export-item:focus{background:#f1f5f9;outline:0}
.ci-export-ico{flex:0 0 32px;height:32px;border-radius:7px;display:flex;align-items:center;justify-content:center;font-size:9px;font-weight:900;color:#fff;letter-spacing:.02em}
.ci-export-ico.xl{background:#166534}.ci-export-ico.pdf{background:#b91c1c}
.ci-export-item strong{display:block;font-size:12px;color:var(--navy)}
.ci-export-item small{display:block;font-size:10.5px;color:#64748b;line-height:1.4;margin-top:1px}
.ci-export-note{margin:4px 0 0;padding:8px 10px 4px;border-top:1px solid #eef2f7;font-size:10px;color:#64748b;line-height:1.45}
@media(max-width:650px){.ci-export{margin-left:0;flex:1 1 100%}.ci-export>summary{width:100%}.ci-export-panel{left:0;right:0;width:auto}}
/* Impresión directa de la pantalla (Ctrl+P): sin controles y con tablas completas */
@media print{
 .ci{background:#fff;padding:0}.ci-filters,.ci-tabs,.ci-toolbar,.ci-export,.ci-info-wrap{display:none!important}
 .ci-table-wrap--scroll{max-height:none!important;overflow:visible!important}
 .ci-sticky-first thead th:first-child,.ci-sticky-first tbody td:first-child,.ci-sticky-first tfoot th:first-child,.ci-table-wrap--scroll thead th{position:static!important}
 .ci-card,.ci-chart-card,.ci-kpi,.ci-chart-kpi,.ci-insight{break-inside:avoid;box-shadow:none}
 @page{size:A4 landscape;margin:10mm}
}

/* ===== Análisis con IA ===== */
.ci-ai-open{height:36px;padding:0 14px;border:1px solid rgba(255,255,255,.35);border-radius:7px;background:#fff;color:#1e3a5f;font-weight:800;font-size:12px;cursor:pointer;white-space:nowrap}
.ci-ai-open:hover{background:#eaf2ff}.ci-ai-modal{display:none;position:fixed;inset:0;z-index:1000;background:rgba(15,23,42,.58);padding:18px;overflow:auto}.ci-ai-modal.is-open{display:flex;align-items:flex-start;justify-content:center}.ci-ai-dialog{width:min(780px,100%);margin:3vh auto;background:#fff;border-radius:14px;box-shadow:0 24px 70px rgba(15,23,42,.3);overflow:hidden}.ci-ai-dialog-head{background:#1e3a5f;color:#fff;padding:16px 20px;display:flex;align-items:center;justify-content:space-between;gap:12px}.ci-ai-dialog-head h2{margin:0;font-size:17px}.ci-ai-close{border:0;background:rgba(255,255,255,.14);color:#fff;border-radius:7px;width:32px;height:32px;font-size:20px;cursor:pointer}.ci-ai-form{padding:18px 20px;display:grid;grid-template-columns:1fr 1fr;gap:12px}.ci-ai-form label{display:block;font-size:10px;text-transform:uppercase;letter-spacing:.04em;font-weight:800;color:#64748b;margin-bottom:5px}.ci-ai-form input,.ci-ai-form select{width:100%;height:38px;border:1px solid #cbd5e1;border-radius:7px;padding:0 10px;font:inherit;font-size:12px;background:#fff;color:#172033}.ci-ai-wide{grid-column:1/-1}.ci-ai-actions{display:flex;justify-content:flex-end;gap:8px;align-items:center;padding:0 20px 18px}.ci-ai-status{display:none;margin:0 20px 16px;padding:12px;border-radius:8px;background:#f1f5f9;color:#334155;font-size:12px;line-height:1.5}.ci-ai-status.is-visible{display:block}.ci-ai-status.error{background:#fff1f2;color:#9f1239}.ci-ai-result{display:none;border-top:1px solid #e2e8f0;padding:18px 20px 22px}.ci-ai-result.is-visible{display:block}.ci-ai-report{white-space:pre-wrap;overflow-wrap:anywhere;font-size:12px;line-height:1.65;color:#243247}.ci-ai-sources{margin-top:14px;padding-top:12px;border-top:1px solid #e2e8f0;font-size:11px}.ci-ai-sources a{display:block;color:#1d4ed8;margin:5px 0;overflow-wrap:anywhere}.ci-ai-loading{display:inline-block;width:13px;height:13px;border:2px solid #bfdbfe;border-top-color:#1d4ed8;border-radius:50%;animation:ciAiSpin .8s linear infinite;vertical-align:-2px;margin-right:7px}@keyframes ciAiSpin{to{transform:rotate(360deg)}}

.ci-ai-open{display:inline-flex;align-items:center;gap:8px}
.ci-ai-avatar{width:27px;height:27px;object-fit:contain;display:block}
.ci-ai-dialog-head{position:relative}
.ci-ai-brand{display:flex;align-items:center;gap:12px;min-width:0}
.ci-ai-brand-logo{width:112px;max-height:42px;object-fit:contain;background:#fff;border-radius:6px;padding:4px}
.ci-ai-brand-copy{min-width:0}
.ci-ai-brand-copy h2{margin:0;font-size:17px}
.ci-ai-loading-panel{display:flex;align-items:center;gap:14px}
.ci-ai-loading-panel img{width:92px;height:92px;object-fit:contain;flex:0 0 auto}
.ci-ai-loading-copy{font-weight:700}
.ci-ai-result-toolbar{display:flex;justify-content:flex-end;gap:8px;margin:0 0 12px}
.ci-ai-print-btn{height:34px;padding:0 13px;border:0;border-radius:7px;background:#166534;color:#fff;font-weight:800;font-size:11px;cursor:pointer}
.ci-ai-report-brand{display:flex;align-items:center;justify-content:space-between;gap:14px;padding:0 0 12px;margin:0 0 16px;border-bottom:2px solid #1e3a5f}
.ci-ai-report-brand img{width:135px;max-height:52px;object-fit:contain}
.ci-ai-report-brand strong{display:block;color:#1e3a5f;font-size:14px;text-align:right}
.ci-ai-report-brand small{display:block;color:#64748b;font-size:10px;text-align:right;margin-top:3px}
.ci-ai-result-hero{display:flex;align-items:center;gap:16px;margin:0 0 16px;padding:10px 14px;background:#f5f8fc;border:1px solid #e2e8f0;border-radius:10px}
.ci-ai-result-hero img{width:118px;height:118px;object-fit:contain;flex:0 0 auto}
.ci-ai-result-hero h3{margin:0 0 4px!important;font-size:16px!important}
.ci-ai-result-hero p{margin:0;color:#64748b;font-size:11px;line-height:1.5}
.ci-ai-report{white-space:normal;overflow-wrap:anywhere;font-size:12px;line-height:1.65;color:#243247}
.ci-ai-report h2,.ci-ai-report h3{color:#1e3a5f;margin:18px 0 8px;line-height:1.3}
.ci-ai-report h2{font-size:15px}.ci-ai-report h3{font-size:13px}
.ci-ai-report p{margin:7px 0}
.ci-ai-report ul,.ci-ai-report ol{margin:7px 0 12px;padding-left:22px}
.ci-ai-report li{margin:4px 0}
.ci-ai-report table{width:100%;border-collapse:collapse;margin:10px 0 14px;font-size:10.5px;display:table}
.ci-ai-report th{background:#eaf0f7;color:#1e3a5f;text-align:left;font-weight:800}
.ci-ai-report th,.ci-ai-report td{padding:7px 8px;border:1px solid #dbe3ed;vertical-align:top}
.ci-ai-report a{color:#1d4ed8;text-decoration:underline;overflow-wrap:anywhere}
.ci-ai-report blockquote{margin:9px 0;padding:8px 12px;border-left:3px solid #3b82f6;background:#f8fafc;color:#475569}
.ci-ai-report hr{border:0;border-top:1px solid #e2e8f0;margin:14px 0}
.ci-ai-sources strong{display:block;color:#1e3a5f;margin-bottom:6px}
@media print{
 body.ci-ai-printing .ci{background:#fff!important;padding:0!important}
 body.ci-ai-printing .ci> *:not(#ci-ai-modal){display:none!important}
 body.ci-ai-printing #ci-ai-modal{display:block!important;position:static!important;inset:auto!important;background:#fff!important;padding:0!important;overflow:visible!important}
 body.ci-ai-printing .ci-ai-dialog{width:100%!important;max-width:none!important;margin:0!important;box-shadow:none!important;border-radius:0!important;overflow:visible!important}
 body.ci-ai-printing .ci-ai-dialog-head,body.ci-ai-printing .ci-ai-form,body.ci-ai-printing .ci-ai-actions,body.ci-ai-printing .ci-ai-status,body.ci-ai-printing .ci-ai-result-toolbar,.ci-ai-loading-panel{display:none!important}
 body.ci-ai-printing .ci-ai-result{display:block!important;border:0!important;padding:0!important}
 body.ci-ai-printing .ci-ai-report{font-size:10.5pt!important;color:#111827!important}
 body.ci-ai-printing .ci-ai-report table{font-size:9pt!important;break-inside:auto}
 body.ci-ai-printing .ci-ai-report tr{break-inside:avoid}
 body.ci-ai-printing .ci-ai-report-brand,body.ci-ai-printing .ci-ai-result-hero{break-inside:avoid}
 @page{size:A4 portrait;margin:14mm}
}

@media(max-width:650px){.ci-ai-form{grid-template-columns:1fr}.ci-ai-wide{grid-column:auto}.ci-ai-open{width:100%}.ci-head{width:100%}}

</style>

@php
    $filterParams = array_filter([
        'desde' => $desde,
        'hasta' => $hasta,
        'tipo_cliente' => $tipoCliente,
        'producto' => $validated['producto'] ?? '',
        'prioridad' => $validated['prioridad'] ?? '',
        'categoria' => $validated['categoria'] ?? '',
    ], fn($v) => $v !== null && $v !== '');
    $matrixParams = array_merge($filterParams, ['vista' => 'matriz']);
    $clientParams = array_merge($filterParams, ['vista' => 'clientes']);
    $productParams = array_merge($filterParams, ['vista' => 'productos']);
    $chartParams = array_merge($filterParams, ['vista' => 'graficos']);
    $pdfParams = array_merge($filterParams, ['vista' => $vista]);
    if (!empty($validated['cliente'])) $pdfParams['cliente'] = $validated['cliente'];
    if (!empty($validated['cliente_detalle'])) $pdfParams['cliente_detalle'] = $validated['cliente_detalle'];
    if (!empty($validated['cliente'])) $pdfParams['cliente'] = $validated['cliente'];
    $excelParams = array_merge($pdfParams, ['vista' => $vista]);
    $priorityClass = ['ALTA'=>'p-alta','MEDIA'=>'p-media','SEGUIMIENTO'=>'p-seguimiento','ATENDIDO'=>'p-atendido'];
@endphp

@php
    // ---- Ayudas de presentación para el análisis en tablas (no tocan datos ni rutas) ----
    $ciMeter = function ($pct) {
        $pct = (float)$pct; $w = max(0, min(100, $pct));
        $c = $pct >= 95 ? 'g' : ($pct >= 80 ? 'a' : 'r');
        return '<span class="ci-meter"><i class="'.$c.'" style="width:'.round($w, 1).'%"></i></span>';
    };
    $ciShare = function ($v, $total) {
        return (float)$total > 0 ? number_format(((float)$v / (float)$total) * 100, 1).'% del total' : '';
    };
    $ciHot = function ($v, $avg) {
        return ((float)$v > 0 && (float)$v > ((float)$avg * 1.5)) ? ' ci-hot' : '';
    };
    $ciKpiRow = function (array $items) {
        $h = '<section class="ci-kpis ci-kpis--tight">';
        foreach ($items as $it) {
            $h .= '<div class="ci-kpi"><small>'.e($it[0]).'</small><strong>'.e($it[1]).'</strong><span>'.e($it[2] ?? '').'</span></div>';
        }
        return $h.'</section>';
    };
    $ciInsightRow = function (array $items) {
        $h = '<section class="ci-insights">';
        foreach ($items as $it) {
            $h .= '<div class="ci-insight '.$it[0].'"><small>'.e($it[1]).'</small>'.$it[2].'</div>';
        }
        return $h.'</section>';
    };
    $ciToolbar = function ($id, $placeholder, $file) {
        return '<div class="ci-toolbar"><input type="search" placeholder="'.e($placeholder).'" aria-label="'.e($placeholder).'" data-ci-filter="'.e($id).'"><button type="button" class="ci-btn light" data-ci-export="'.e($id).'" data-ci-file="'.e($file).'">Exportar CSV</button><span class="ci-count" data-ci-count="'.e($id).'"></span><span class="ci-hint">Clic en un encabezado para ordenar. Barra de cumplimiento: verde ≥ 95 %, ámbar 80–95 %, rojo &lt; 80 %. % de pérdida en rojo: más de 1.5 veces el promedio del listado.</span></div>';
    };
@endphp

<div class="ci">
    <header class="ci-head">
        <div><h1>Inteligencia Comercial</h1><p>Análisis de demanda, nivel de atención y comportamiento de compra por cliente</p></div>
        <div style="display:flex;align-items:center;gap:9px;flex-wrap:wrap">
            <button type="button" class="ci-ai-open" id="ci-ai-open"><img src="{{ asset('images/fano-avatar.png') }}" alt="" class="ci-ai-avatar"> Análisis</button>
            <span class="ci-tag">DISTAN ERP · SOLO LECTURA</span>
        </div>
    </header>

    <div class="ci-ai-modal" id="ci-ai-modal" aria-hidden="true">
        <section class="ci-ai-dialog" role="dialog" aria-modal="true" aria-labelledby="ci-ai-title">
            <div class="ci-ai-dialog-head"><div class="ci-ai-brand"><img class="ci-ai-brand-logo" src="{{ asset('icons/valle-fertil-logo-transparente.png') }}" alt="Valle Fértil"><div class="ci-ai-brand-copy"><h2 id="ci-ai-title">Análisis con Fano</h2><div style="font-size:10px;color:#d5e2f0;margin-top:3px">Tu asistente de Inteligencia Comercial · DISTAN ERP</div></div></div><button type="button" class="ci-ai-close" id="ci-ai-close" aria-label="Cerrar">×</button></div>
            <form class="ci-ai-form" id="ci-ai-form">
                <input type="hidden" name="_token" value="{{ csrf_token() }}">
                <div><label for="ci-ai-mode">Tipo de análisis</label><select id="ci-ai-mode" name="mode"><option value="producto">Producto individual</option><option value="categoria">Categoría completa</option></select></div>
                <div><label for="ci-ai-target">Producto o categoría</label><input id="ci-ai-target" name="target" list="ci-ai-targets" placeholder="Nombre del producto o SKU" required maxlength="160"><datalist id="ci-ai-targets">@foreach($productosFiltro as $pf)<option value="{{ $pf->nombre }}">{{ $pf->sku }}</option>@endforeach</datalist><datalist id="ci-ai-categories">@foreach($categoriasProducto as $categoria)<option value="{{ $categoria }}"></option>@endforeach</datalist></div>
                <div><label for="ci-ai-desde">Desde</label><input id="ci-ai-desde" name="desde" type="date" value="{{ $desde }}"></div>
                <div><label for="ci-ai-hasta">Hasta</label><input id="ci-ai-hasta" name="hasta" type="date" value="{{ $hasta }}"></div>
                <div class="ci-ai-wide"><label for="ci-ai-tipo">Canal de venta</label><select id="ci-ai-tipo" name="tipo_cliente"><option value="">Todos los canales</option><option value="MAYORISTA" @selected($tipoCliente === 'MAYORISTA')>Mayorista</option><option value="MINORISTA" @selected($tipoCliente === 'MINORISTA')>Minorista</option><option value="SUPERMERCADOS" @selected($tipoCliente === 'SUPERMERCADOS')>Supermercados</option></select></div>
            </form>
            <div class="ci-ai-status" id="ci-ai-status" role="status" aria-live="polite"></div>
            <div class="ci-ai-actions"><button type="button" class="ci-btn light" id="ci-ai-cancel">Cancelar</button><button type="submit" form="ci-ai-form" class="ci-btn" id="ci-ai-submit">Generar análisis</button></div>
            <div class="ci-ai-result" id="ci-ai-result">
                <div class="ci-ai-result-toolbar"><button type="button" class="ci-ai-print-btn" id="ci-ai-print">Imprimir</button><button type="button" class="ci-ai-print-btn" id="ci-ai-download-pdf">Descargar informe PDF</button></div>
                <div class="ci-ai-report-brand"><img src="{{ asset('icons/valle-fertil-logo-transparente.png') }}" alt="Valle Fértil"><div><strong>INTELIGENCIA COMERCIAL</strong><small>DISTAN ERP · Informe ejecutivo confidencial</small></div></div>
                <div class="ci-ai-result-hero"><img src="{{ asset('images/fano-leyendo.png') }}" alt="Fano revisando los resultados en su tablet"><div><h3>Fano, tu asistente IA</h3><p>He terminado de revisar los indicadores internos y la información pública del mercado. A continuación te presento los principales hallazgos.</p></div></div>
                <h3 style="font-size:14px;color:#1e3a5f;margin:0 0 10px">Informe ejecutivo</h3>
                <div class="ci-ai-report" id="ci-ai-report"></div><div class="ci-ai-sources" id="ci-ai-sources"></div>
            </div>
        </section>
    </div>

    <form method="GET" action="{{ route('commercial-intelligence.index') }}" class="ci-filters">
        <input type="hidden" name="vista" value="{{ $vista }}">
        <div class="ci-field"><label for="ci-desde">Desde</label><input id="ci-desde" type="date" name="desde" value="{{ $desde }}"></div>
        <div class="ci-field"><label for="ci-hasta">Hasta</label><input id="ci-hasta" type="date" name="hasta" value="{{ $hasta }}"></div>
        <div class="ci-field"><label for="ci-tipo">Tipo de cliente</label>
            <select id="ci-tipo" name="tipo_cliente">
                <option value="">Todos los tipos</option>
                @foreach(['MAYORISTA'=>'Mayorista','MINORISTA'=>'Minorista','SUPERMERCADOS'=>'Supermercados'] as $valor=>$texto)
                    <option value="{{ $valor }}" @selected($tipoCliente === $valor)>{{ $texto }}</option>
                @endforeach
            </select>
        </div>
        @if(in_array($vista, ['matriz','productos','graficos'], true))
            <div class="ci-field product-field"><label for="ci-producto">Producto o SKU</label>
                <input id="ci-producto" type="search" name="producto" list="ci-productos" placeholder="Escriba el nombre del producto..." value="{{ $validated['producto'] ?? '' }}" autocomplete="off">
                <datalist id="ci-productos">
                    @foreach($productosFiltro as $pf)
                        <option value="{{ $pf->nombre }}">{{ $pf->sku }}</option>
                    @endforeach
                </datalist>
            </div>
            @if(in_array($vista, ['productos','graficos'], true))
                <div class="ci-field"><label for="ci-categoria">Categoría</label>
                    <select id="ci-categoria" name="categoria">
                        <option value="">Todas las categorías</option>
                        @foreach($categoriasProducto as $categoria)
                            <option value="{{ $categoria }}" @selected(($validated['categoria'] ?? '') === $categoria)>{{ $categoria }}</option>
                        @endforeach
                    </select>
                </div>
            @elseif($vista === 'matriz')
                <div class="ci-field"><label for="ci-prioridad">Prioridad</label>
                    <select id="ci-prioridad" name="prioridad">
                        <option value="">Todas</option>
                        @foreach(['ALTA'=>'Alta','MEDIA'=>'Media','SEGUIMIENTO'=>'Seguimiento','ATENDIDO'=>'Atendido'] as $valor=>$texto)
                            <option value="{{ $valor }}" @selected(($validated['prioridad'] ?? '') === $valor)>{{ $texto }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
        @endif
        <button type="submit" class="ci-btn">Aplicar filtros</button>
        <a class="ci-btn light" href="{{ route('commercial-intelligence.index', ['vista'=>$vista]) }}">Limpiar</a>
        @php
            $exportTabs = ['matriz'=>'Matriz de prioridad','clientes'=>'Análisis por cliente','detalle'=>'Análisis por cliente','productos'=>'Análisis por producto','graficos'=>'Gráficos'];
            $exportTab = $exportTabs[$vista] ?? 'esta pestaña';
        @endphp
        <details class="ci-export" data-ci-export-menu>
            <summary class="ci-btn ci-export-btn" aria-label="Exportar o imprimir la información filtrada">Exportar / Imprimir <span aria-hidden="true">▾</span></summary>
            <div class="ci-export-panel">
                <a class="ci-export-item" href="{{ route('commercial-intelligence.excel', array_merge($excelParams, ['scope'=>'current'])) }}">
                    <span class="ci-export-ico xl">XLS</span>
                    <span><strong>Excel de esta pestaña</strong><small>{{ $exportTab }}, con los filtros aplicados</small></span>
                </a>
                <a class="ci-export-item" href="{{ route('commercial-intelligence.excel', array_merge($excelParams, ['scope'=>'all'])) }}">
                    <span class="ci-export-ico xl">XLS</span>
                    <span><strong>Excel informe completo</strong><small>Resumen, matriz, clientes, productos y gráficos en un solo libro</small></span>
                </a>
                @if(!in_array($vista, ['productos','graficos'], true))
                    <a class="ci-export-item" href="{{ route('commercial-intelligence.pdf', $pdfParams) }}" target="_blank" rel="noopener">
                        <span class="ci-export-ico pdf">PDF</span>
                        <span><strong>PDF para imprimir</strong><small>{{ $exportTab }}, hoja A4 horizontal</small></span>
                    </a>
                @endif
                <p class="ci-export-note">Se exportan los filtros ya aplicados. Si cambió alguno, presione «Aplicar filtros» primero.</p>
            </div>
        </details>
    </form>

    <nav class="ci-tabs" aria-label="Secciones de Inteligencia Comercial">
        <a class="ci-tab {{ $vista === 'matriz' ? 'active' : '' }}" href="{{ route('commercial-intelligence.index', $matrixParams) }}">Matriz de prioridad</a>
        <a class="ci-tab {{ in_array($vista, ['clientes','detalle'], true) ? 'active' : '' }}" href="{{ route('commercial-intelligence.index', $clientParams) }}">Análisis por cliente</a>
        <a class="ci-tab {{ $vista === 'productos' ? 'active' : '' }}" href="{{ route('commercial-intelligence.index', $productParams) }}">Análisis por producto</a>
        <a class="ci-tab {{ $vista === 'graficos' ? 'active' : '' }}" href="{{ route('commercial-intelligence.index', $chartParams) }}">Gráficos</a>
    </nav>


    @if($vista === 'productos')
        @php
            $pTot = ['sol'=>(float)$productosRanking->sum('solicitadas'),'des'=>(float)$productosRanking->sum('despachadas'),'vs'=>(float)$productosRanking->sum('venta_solicitada'),'vd'=>(float)$productosRanking->sum('venta_despachada'),'nd'=>(float)$productosRanking->sum('valor_no_despachado')];
            $pCump = $pTot['sol'] > 0 ? ($pTot['des'] / $pTot['sol']) * 100 : 0;
            $pPerd = $pTot['vs'] > 0 ? ($pTot['nd'] / $pTot['vs']) * 100 : 0;
            $abcMap = []; $accV = 0;
            foreach ($productosRanking as $pk => $pp) {
                $prevShare = $pTot['vs'] > 0 ? ($accV / $pTot['vs']) * 100 : 0;
                $abcMap[$pk] = $prevShare < 80 ? 'A' : ($prevShare < 95 ? 'B' : 'C');
                $accV += (float)$pp->venta_solicitada;
            }
            $pN = max(1, $productosRanking->count());
        @endphp
        @if($productosRanking->isNotEmpty())
            @php
                $pClaseA = $productosRanking->filter(fn($p, $k) => ($abcMap[$k] ?? '') === 'A');
                $pClaseAVS = (float)$pClaseA->sum('venta_solicitada');
                $pTopND = $productosRanking->sortByDesc(fn($p) => (float)$p->valor_no_despachado)->first();
                $pCat = $productosRanking->groupBy(fn($p) => $p->categoria ?: 'Sin categoría')->map(fn($g) => (float)$g->sum('venta_solicitada'))->sortDesc();
                $pCatNombre = (string)($pCat->keys()->first() ?? ''); $pCatVal = (float)($pCat->first() ?? 0);
                $pPeorA = $pClaseA->sortBy(fn($p) => (float)$p->atencion)->first();
            @endphp
            {!! $ciKpiRow([
                ['Productos en el ranking', number_format($productosRanking->count()), 'Con pedidos en el período'],
                ['Clase A (80% de la venta)', number_format($pClaseA->count()), number_format(($pClaseA->count() / $pN) * 100, 1).'% de los productos'],
                ['Venta solicitada', 'S/ '.number_format($pTot['vs'], 2), 'Valor no despachado S/ '.number_format($pTot['nd'], 2)],
                ['Pérdida comercial', number_format($pPerd, 2).'%', 'Valor no despachado / solicitado'],
                ['Cumplimiento de despacho', number_format($pCump, 2).'%', number_format($pTot['des'], 0).' de '.number_format($pTot['sol'], 0).' uds'],
            ]) !!}
            {!! $ciInsightRow([
                ['', 'Concentración (ABC)', '<b>'.number_format($pClaseA->count()).'</b> de '.number_format($productosRanking->count()).' productos generan el <b>'.number_format($pTot['vs'] > 0 ? ($pClaseAVS / $pTot['vs']) * 100 : 0, 1).'%</b> de la venta solicitada. Son los que más conviene proteger.'],
                ['warn', 'Mayor valor no despachado', '<b>'.e($pTopND->producto ?? '—').'</b> deja de despacharse por <b>S/ '.number_format((float)($pTopND->valor_no_despachado ?? 0), 2).'</b> (pérdida comercial '.number_format((float)($pTopND->perdida_comercial_pct ?? 0), 2).'%).'],
                ['', 'Categoría líder', '<b>'.e($pCatNombre).'</b> aporta el <b>'.number_format($pTot['vs'] > 0 ? ($pCatVal / $pTot['vs']) * 100 : 0, 1).'%</b> de la venta solicitada (S/ '.number_format($pCatVal, 2).').'],
                [($pPeorA && (float)$pPeorA->atencion < 95) ? 'bad' : 'ok', 'Clase A con menor cumplimiento', $pPeorA ? '<b>'.e($pPeorA->producto).'</b> cumple solo el <b>'.number_format((float)$pPeorA->atencion, 2).'%</b> de lo solicitado.' : 'Sin datos.'],
            ]) !!}
        @endif
        <article class="ci-card">
            <h2>Ranking de productos por valor de venta solicitada <span class="ci-sub">{{ number_format($productosRanking->count()) }} productos · orden descendente</span></h2>
            <p class="ci-foot" style="margin:0 0 10px">Identifica qué productos generan mayor valor de venta en DISTAN, sin ordenar por faltantes.</p>
            {!! $ciToolbar('ci-tbl-productos', 'Buscar por producto, SKU o categoría...', 'ranking-productos') !!}
            <div class="ci-table-wrap ci-table-wrap--scroll"><table class="ci-table ci-table--detail" id="ci-tbl-productos" data-ci-sort>
                <thead><tr><th>Posición</th><th>Producto</th><th>SKU</th><th>Categoría</th><th class="ci-num">Pedidos</th><th class="ci-num">Unidades solicitadas</th><th class="ci-num">Unidades despachadas</th><th class="ci-num">Precio unitario promedio (S/)</th><th class="ci-num">Valor de venta solicitada (S/)</th><th class="ci-num">Valor de venta despachada (S/)</th><th class="ci-num">Valor comercial no despachado (S/)</th><th class="ci-num">% Cumplimiento de despacho</th><th class="ci-num">% Unidades no despachadas</th><th class="ci-num">% Pérdida comercial</th></tr></thead>
                <tbody>
                @forelse($productosRanking as $i=>$p)
                    <tr><td><strong>{{ $i+1 }}</strong>@if(isset($abcMap[$i]))<span class="ci-abc {{ strtolower($abcMap[$i]) }}" title="Clase {{ $abcMap[$i] }} (análisis ABC por venta solicitada)">{{ $abcMap[$i] }}</span>@endif</td><td>{{ $p->producto }}</td><td><strong>{{ $p->sku }}</strong></td><td>{{ $p->categoria ?: 'Sin categoría' }}</td><td class="ci-num">{{ number_format($p->pedidos) }}</td><td class="ci-num">{{ number_format($p->solicitadas,0) }}</td><td class="ci-num">{{ number_format($p->despachadas,0) }}</td><td class="ci-num ci-money">S/ {{ number_format($p->precio_unitario_promedio,2) }}</td><td class="ci-num ci-money"><strong>S/ {{ number_format($p->venta_solicitada,2) }}</strong><span class="ci-share">{{ $ciShare($p->venta_solicitada, $pTot['vs']) }}</span></td><td class="ci-num ci-money">S/ {{ number_format($p->venta_despachada,2) }}</td><td class="ci-num ci-money-loss">S/ {{ number_format($p->valor_no_despachado,2) }}<span class="ci-share">{{ $ciShare($p->valor_no_despachado, $pTot['nd']) }}</span></td><td class="ci-num">{!! $ciMeter($p->atencion) !!}{{ number_format($p->atencion,2) }}%</td><td class="ci-num">{{ number_format($p->unidades_no_despachadas_pct,2) }}%</td><td class="ci-num{{ $ciHot($p->perdida_comercial_pct, $pPerd) }}">{{ number_format($p->perdida_comercial_pct,2) }}%</td></tr>
                @empty<tr><td colspan="14" class="ci-empty">No hay productos para los filtros seleccionados.</td></tr>@endforelse
                </tbody>
                @if($productosRanking->isNotEmpty())
                    <tfoot><tr><th colspan="5">TOTAL</th>
                        <th class="ci-num">{{ number_format($pTot['sol'],0) }}</th><th class="ci-num">{{ number_format($pTot['des'],0) }}</th>
                        <th class="ci-num ci-money">S/ {{ number_format($pTot['sol']>0?$pTot['vs']/$pTot['sol']:0,2) }}</th>
                        <th class="ci-num ci-money">S/ {{ number_format($pTot['vs'],2) }}</th><th class="ci-num ci-money">S/ {{ number_format($pTot['vd'],2) }}</th><th class="ci-num ci-money-loss">S/ {{ number_format($pTot['nd'],2) }}</th>
                        <th class="ci-num">{{ number_format($pCump,2) }}%</th><th class="ci-num">—</th><th class="ci-num ci-money-loss">{{ number_format($pPerd,2) }}%</th>
                    </tr></tfoot>
                @endif
            </table></div>
            <p class="ci-foot"><strong>Clasificación ABC:</strong> los productos se acumulan en el orden del ranking. Clase A = los que reúnen hasta el 80 % de la venta solicitada; clase B = hasta el 95 %; clase C = el resto. «% del total» indica la participación del producto sobre el total del listado.</p>
            <p class="ci-foot"><strong>Fórmulas:</strong> venta solicitada = unidades solicitadas × precio unitario; venta despachada = unidades despachadas × precio unitario; valor no despachado = faltante por línea × precio unitario; cumplimiento = unidades despachadas / solicitadas × 100; unidades no despachadas = faltantes / solicitadas × 100; pérdida comercial = valor no despachado / venta solicitada × 100.</p>
        </article>

    @elseif($vista === 'graficos')
        @php
            $fmtK = function ($v) {
                $v = (float)$v;
                if ($v >= 1000000) return number_format($v / 1000000, 1) . 'M';
                if ($v >= 1000) return number_format($v / 1000, 0) . 'k';
                return number_format($v, 0);
            };
            $ventaSolicitadaGraf = (float)($totalesGraficos->venta_solicitada ?? 0);
            $ventaDespachadaGraf = (float)($totalesGraficos->venta_despachada ?? 0);
            $valorNoDespGraf = (float)($totalesGraficos->valor_no_despachado ?? 0);
            $cumplimientoGraf = $solicitadas > 0 ? ($despachadas / $solicitadas) * 100 : 0;
            $perdidaGraf = $ventaSolicitadaGraf > 0 ? ($valorNoDespGraf / $ventaSolicitadaGraf) * 100 : 0;
            $pctDespachadoValor = $ventaSolicitadaGraf > 0 ? ($ventaDespachadaGraf / $ventaSolicitadaGraf) * 100 : 0;
            $donutTotal = max(0.0001, (float)$ventasPorTipo->sum('venta_solicitada'));
            $donutCategoriaTotal = max(0.0001, (float)$ventasPorCategoria->sum('venta_solicitada'));
            $donutOffset = 0;
            $donutColors = ['#2563eb','#0f766e','#f59e0b','#8b5cf6','#64748b'];
            $donutCirc = 2 * M_PI * 52;

            $scList = $productosScatter->values();
            $scatterMaxX = max(1, (float)($productosScatter->max('venta_solicitada') ?? 0));
            $scatterMaxUnits = max(1, (float)($productosScatter->max('solicitadas') ?? 0));
            $scAvgX = $scList->isNotEmpty() ? (float)$scList->avg('venta_solicitada') : 0;
            $scX0 = 52; $scW = 532; $scBase = 205; $scH = 183;
            $scXAvg = $scX0 + ($scAvgX / $scatterMaxX) * ($scW - 14);
            $scYCum = $scBase - (min(100, max(0, $cumplimientoGraf)) / 100) * $scH;
            $scCrit = $scList->filter(fn($p) => (float)$p->venta_solicitada >= $scAvgX && (float)$p->cumplimiento < $cumplimientoGraf);
            $watchList = $scCrit->sortByDesc(fn($p) => (float)$p->venta_solicitada * (100 - min(100, (float)$p->cumplimiento)))->take(5)->values();

            $paretoMax = max(1, (float)($paretoProductos->max('venta_solicitada') ?? 0));
            $paretoList = $paretoProductos->values();
            $paretoCount = max(1, $paretoList->count());
            $pareto80 = null;
            foreach ($paretoList as $pi => $pp) { if ((float)$pp->porcentaje_acumulado >= 80) { $pareto80 = $pi + 1; break; } }
            $paretoTopShare = (float)($paretoList->last()->porcentaje_acumulado ?? 0);
            $pX0 = 46; $pX1 = 552; $pBase = 190; $pH = 165;

            $history = $evolucionSemanal->values();
            $proyList = $proyeccionSemanal->values();
            $chartValues = $history->pluck('venta_solicitada')->map(fn($x)=>(float)$x);
            $chartMax = max(1, (float)$chartValues->max(), (float)$proyList->max('venta_proyectada'));
            $chartCount = max(1, $history->count() + $proyList->count());
            $evX0 = 46; $evW = 534; $evBase = 200; $evH = 165;
            $evStepX = $evW / max(1, $chartCount - 1);
            $chartPoints = []; $dispatchedPoints = [];
            foreach ($history as $i=>$r) {
                $chartPoints[] = ['x'=>$evX0 + ($i * $evStepX), 'y'=>$evBase - (min(1, (float)$r->venta_solicitada / $chartMax) * $evH)];
                $dispatchedPoints[] = ['x'=>$evX0 + ($i * $evStepX), 'y'=>$evBase - (min(1, (float)$r->venta_despachada / $chartMax) * $evH)];
            }
            $forecastPoints = [];
            foreach ($proyList as $i=>$r) {
                $idx = $history->count() + $i;
                $forecastPoints[] = ['x'=>$evX0 + ($idx * $evStepX), 'y'=>$evBase - (min(1, (float)$r->venta_proyectada / $chartMax) * $evH)];
            }
            if (count($forecastPoints) && count($chartPoints)) array_unshift($forecastPoints, end($chartPoints));
            $dispatchedPolyline = collect($dispatchedPoints)->map(fn($p)=>round($p['x'],1).','.round($p['y'],1))->implode(' ');
            $historyPolyline = collect($chartPoints)->map(fn($p)=>round($p['x'],1).','.round($p['y'],1))->implode(' ');
            $forecastPolyline = collect($forecastPoints)->map(fn($p)=>round($p['x'],1).','.round($p['y'],1))->implode(' ');

            $evStep = max(1, (int)ceil($chartCount / 8));
            $allWeeks = $history->pluck('semana')->concat($proyList->pluck('semana'))->values();
            $evLabels = [];
            foreach ($allWeeks as $wi => $w) {
                $isLast = $wi === $allWeeks->count() - 1;
                if ($wi % $evStep === 0 || ($isLast && ($wi % $evStep) >= (int)ceil($evStep / 2))) {
                    $evLabels[] = ['x' => $evX0 + ($wi * $evStepX), 'label' => \Carbon\Carbon::parse($w)->format('d/m')];
                }
            }

            $histAvg = $history->isNotEmpty() ? (float)$history->avg('venta_solicitada') : 0;
            $histBest = $history->sortByDesc(fn($r) => (float)$r->venta_solicitada)->first();
            $proySuma = (float)$proyList->sum('venta_proyectada');
            $varSemanal = null;
            if ($history->count() >= 2) {
                $ultSem = (float)$history->last()->venta_solicitada;
                $antSem = (float)$history[$history->count() - 2]->venta_solicitada;
                if ($antSem > 0) $varSemanal = (($ultSem - $antSem) / $antSem) * 100;
            }
        @endphp

        <section class="ci-chart-kpis">
            <div class="ci-chart-kpi is-blue"><small>Valor de venta solicitada</small><strong>S/ {{ number_format($ventaSolicitadaGraf,2) }}</strong><span>Total del período</span></div>
            <div class="ci-chart-kpi is-teal"><small>Valor de venta despachada</small><strong>S/ {{ number_format($ventaDespachadaGraf,2) }}</strong><span>{{ number_format($pctDespachadoValor,1) }}% del valor solicitado</span></div>
            <div class="ci-chart-kpi is-amber"><small>Valor no despachado</small><strong>S/ {{ number_format($valorNoDespGraf,2) }}</strong><span>Valor comercial pendiente</span></div>
            <div class="ci-chart-kpi"><small>Cumplimiento de despacho</small><strong>{{ number_format($cumplimientoGraf,2) }}%</strong><span>{{ number_format($despachadas,0) }} de {{ number_format($solicitadas,0) }} uds</span></div>
            <div class="ci-chart-kpi is-red"><small>Pérdida comercial</small><strong>{{ number_format($perdidaGraf,2) }}%</strong><span>Sobre la venta solicitada</span></div>
            <div class="ci-chart-kpi is-violet"><small>Variación semanal</small>
                @if($varSemanal !== null)
                    <strong class="{{ $varSemanal >= 0 ? 'is-up' : 'is-down' }}">{{ $varSemanal >= 0 ? '▲' : '▼' }} {{ number_format(abs($varSemanal),1) }}%</strong>
                @else
                    <strong>—</strong>
                @endif
                <span>Última semana vs. anterior</span>
            </div>
        </section>

        <section class="ci-chart-grid">
            {{-- 1. Dona por tipo de cliente --}}
            <article class="ci-chart-card ci-span-2">
                <div class="ci-chart-head">
                    <div><h2>Ventas por tipo de cliente</h2><span class="ci-chart-sub">Participación del valor solicitado</span></div>
                    <span class="ci-info-wrap"><button type="button" class="ci-info-btn" aria-label="Información sobre participación por tipo de cliente" aria-expanded="false" aria-controls="ci-info-g-tipo" data-ci-info>i</button><span class="ci-info-panel" id="ci-info-g-tipo" role="note" hidden>Distribución del valor de venta solicitada. Cada segmento representa su participación en el total.</span></span>
                </div>
                @if($ventasPorTipo->isNotEmpty())
                    <div class="ci-donut">
                        <svg viewBox="0 0 150 150" role="img" aria-label="Gráfico de dona de participación por tipo de cliente">
                            <circle cx="75" cy="75" r="52" fill="none" stroke="#e8eef5" stroke-width="20"/>
                            @foreach($ventasPorTipo as $i=>$r)
                                @php $portion = ((float)$r->venta_solicitada / $donutTotal) * 100; $dash = ($portion/100) * $donutCirc; @endphp
                                <circle cx="75" cy="75" r="52" fill="none" stroke="{{ $donutColors[$i % count($donutColors)] }}" stroke-width="20" stroke-dasharray="{{ $dash }} {{ $donutCirc }}" stroke-dashoffset="{{ -$donutOffset }}" transform="rotate(-90 75 75)"><title>{{ $r->tipo }} · {{ number_format($portion,1) }}%</title></circle>
                                @php $donutOffset += $dash; @endphp
                            @endforeach
                            <text x="75" y="71" text-anchor="middle" font-size="9" fill="#64748b">Venta solicitada</text>
                            <text x="75" y="88" text-anchor="middle" font-size="13" font-weight="700" fill="#1e3a5f">S/ {{ $fmtK($ventaSolicitadaGraf) }}</text>
                        </svg>
                        <ul class="ci-donut-list">
                            @foreach($ventasPorTipo as $i=>$r)
                                <li>
                                    <i class="ci-chart-swatch" style="background:{{ $donutColors[$i % count($donutColors)] }}"></i>
                                    <span class="nm" title="{{ $r->tipo }}">{{ $r->tipo }}</span>
                                    <span class="vl">{{ number_format(((float)$r->venta_solicitada/$donutTotal)*100,1) }}%<small>S/ {{ $fmtK($r->venta_solicitada) }}</small></span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @else <div class="ci-empty">No hay datos para distribuir.</div> @endif
            </article>

            {{-- 2. Dona por categoría --}}
            <article class="ci-chart-card ci-span-2">
                <div class="ci-chart-head">
                    <div><h2>Ventas por categoría</h2><span class="ci-chart-sub">Composición del valor solicitado</span></div>
                    <span class="ci-info-wrap"><button type="button" class="ci-info-btn" aria-label="Información sobre participación por categoría" aria-expanded="false" aria-controls="ci-info-g-cat" data-ci-info>i</button><span class="ci-info-panel" id="ci-info-g-cat" role="note" hidden>Composición del valor de venta solicitada según categoría del producto.</span></span>
                </div>
                @if($ventasPorCategoria->isNotEmpty())
                    @php $catOffset=0; $catColors=['#0f766e','#7c3aed','#d97706','#2563eb','#db2777','#64748b']; @endphp
                    <div class="ci-donut">
                        <svg viewBox="0 0 150 150" role="img" aria-label="Gráfico de dona de participación por categoría">
                            <circle cx="75" cy="75" r="52" fill="none" stroke="#e8eef5" stroke-width="20"/>
                            @foreach($ventasPorCategoria as $i=>$r)
                                @php $portion=((float)$r->venta_solicitada/$donutCategoriaTotal)*100; $dash=($portion/100)*$donutCirc; @endphp
                                <circle cx="75" cy="75" r="52" fill="none" stroke="{{ $catColors[$i % count($catColors)] }}" stroke-width="20" stroke-dasharray="{{ $dash }} {{ $donutCirc }}" stroke-dashoffset="{{ -$catOffset }}" transform="rotate(-90 75 75)"><title>{{ $r->categoria }} · {{ number_format($portion,1) }}%</title></circle>
                                @php $catOffset += $dash; @endphp
                            @endforeach
                            <text x="75" y="71" text-anchor="middle" font-size="9" fill="#64748b">Categorías</text>
                            <text x="75" y="89" text-anchor="middle" font-size="16" font-weight="700" fill="#1e3a5f">{{ $ventasPorCategoria->count() }}</text>
                        </svg>
                        <ul class="ci-donut-list">
                            @foreach($ventasPorCategoria as $i=>$r)
                                <li>
                                    <i class="ci-chart-swatch" style="background:{{ $catColors[$i % count($catColors)] }}"></i>
                                    <span class="nm" title="{{ $r->categoria }}">{{ \Illuminate\Support\Str::limit($r->categoria,22) }}</span>
                                    <span class="vl">{{ number_format(((float)$r->venta_solicitada/$donutCategoriaTotal)*100,1) }}%<small>S/ {{ $fmtK($r->venta_solicitada) }}</small></span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @else <div class="ci-empty">No hay categorías para distribuir.</div> @endif
            </article>

            {{-- 3. Cascada --}}
            <article class="ci-chart-card ci-span-2 ci-span-md-full">
                <div class="ci-chart-head">
                    <div><h2>Cascada de cumplimiento comercial</h2><span class="ci-chart-sub">Solicitado − no despachado → despachado</span></div>
                    <span class="ci-info-wrap"><button type="button" class="ci-info-btn" aria-label="Información sobre la cascada de cumplimiento" aria-expanded="false" aria-controls="ci-info-g-cascada" data-ci-info>i</button><span class="ci-info-panel" id="ci-info-g-cascada" role="note" hidden>Parte del valor solicitado, resta el valor comercial no despachado y llega al valor efectivamente despachado. Los valores se calculan por línea de pedido. Si existen excedentes de despacho, la suma despachada puede no coincidir exactamente con solicitado menos no despachado.</span></span>
                </div>
                <div class="ci-chart-scroll"><div class="ci-chart-box">
                    <svg class="ci-chart-svg" viewBox="0 0 420 230" role="img" aria-label="Gráfico de cascada de valor solicitado, no despachado y despachado">
                        @php
                            $wfMax=max(1,$ventaSolicitadaGraf);
                            $wfBase=185; $wfHeight=135;
                            $wfSolicitada=($ventaSolicitadaGraf/$wfMax)*$wfHeight;
                            $wfPerdida=($valorNoDespGraf/$wfMax)*$wfHeight;
                            $wfDespachada=($ventaDespachadaGraf/$wfMax)*$wfHeight;
                        @endphp
                        <line x1="20" y1="{{ $wfBase }}" x2="400" y2="{{ $wfBase }}" stroke="#cbd5e1"/>
                        <rect x="42" y="{{ $wfBase-$wfSolicitada }}" width="84" height="{{ $wfSolicitada }}" rx="4" fill="#2563eb"><title>Valor solicitado · S/ {{ number_format($ventaSolicitadaGraf,2) }}</title></rect>
                        <rect x="168" y="{{ $wfBase-$wfSolicitada }}" width="84" height="{{ $wfPerdida }}" rx="4" fill="#f59e0b"><title>Valor no despachado · S/ {{ number_format($valorNoDespGraf,2) }}</title></rect>
                        <rect x="294" y="{{ $wfBase-$wfDespachada }}" width="84" height="{{ $wfDespachada }}" rx="4" fill="#0f766e"><title>Valor despachado · S/ {{ number_format($ventaDespachadaGraf,2) }}</title></rect>
                        <line x1="126" y1="{{ $wfBase-$wfSolicitada }}" x2="168" y2="{{ $wfBase-$wfSolicitada }}" stroke="#94a3b8" stroke-dasharray="4 3"/>
                        <line x1="252" y1="{{ $wfBase-$wfDespachada }}" x2="294" y2="{{ $wfBase-$wfDespachada }}" stroke="#94a3b8" stroke-dasharray="4 3"/>
                        <text x="84" y="{{ max(14,$wfBase-$wfSolicitada-8) }}" text-anchor="middle" font-size="10" font-weight="700" fill="#1e3a5f">S/ {{ $fmtK($ventaSolicitadaGraf) }}</text>
                        <text x="210" y="{{ max(14,$wfBase-$wfSolicitada+$wfPerdida+13) }}" text-anchor="middle" font-size="10" font-weight="700" fill="#92400e">− S/ {{ $fmtK($valorNoDespGraf) }}</text>
                        <text x="336" y="{{ max(14,$wfBase-$wfDespachada-8) }}" text-anchor="middle" font-size="10" font-weight="700" fill="#0f766e">S/ {{ $fmtK($ventaDespachadaGraf) }}</text>
                        <text x="84" y="203" text-anchor="middle" font-size="10" fill="#334155">Solicitado</text>
                        <text x="210" y="203" text-anchor="middle" font-size="10" fill="#334155">No despachado</text>
                        <text x="336" y="203" text-anchor="middle" font-size="10" fill="#334155">Despachado</text>
                        <text x="84" y="218" text-anchor="middle" font-size="9" fill="#94a3b8">100%</text>
                        <text x="210" y="218" text-anchor="middle" font-size="9" fill="#b45309">{{ number_format($perdidaGraf,1) }}%</text>
                        <text x="336" y="218" text-anchor="middle" font-size="9" fill="#0f766e">{{ number_format($pctDespachadoValor,1) }}%</text>
                    </svg>
                </div></div>
                <div class="ci-chart-legend"><span><i class="ci-chart-swatch" style="background:#2563eb"></i>Valor solicitado</span><span><i class="ci-chart-swatch" style="background:#f59e0b"></i>Valor no despachado</span><span><i class="ci-chart-swatch" style="background:#0f766e"></i>Valor despachado</span></div>
            </article>

            {{-- 4. Evolución semanal y proyección --}}
            <article class="ci-chart-card ci-span-3">
                <div class="ci-chart-head">
                    <div><h2>Evolución semanal y proyección</h2><span class="ci-chart-sub">Ventas solicitadas vs. despachadas · proyección a 4 semanas</span></div>
                    <span class="ci-info-wrap"><button type="button" class="ci-info-btn" aria-label="Información sobre evolución semanal y proyección" aria-expanded="false" aria-controls="ci-info-g-evol" data-ci-info>i</button><span class="ci-info-panel" id="ci-info-g-evol" role="note" hidden>La línea continua representa ventas solicitadas históricas; la línea discontinua es una extrapolación lineal de cuatro semanas. No constituye una venta confirmada.</span></span>
                </div>
                @if($history->isNotEmpty())
                    <div class="ci-chart-scroll"><div class="ci-chart-box">
                        <svg class="ci-chart-svg" viewBox="0 0 600 250" role="img" aria-label="Evolución semanal y proyección lineal">
                            @if(count($forecastPoints)>1)
                                <rect x="{{ round($forecastPoints[0]['x'],1) }}" y="{{ $evBase-$evH-8 }}" width="{{ round(($evX0+$evW)-$forecastPoints[0]['x'],1) }}" height="{{ $evH+8 }}" fill="#fffbeb"/>
                                <text x="{{ $evX0+$evW-4 }}" y="{{ $evBase-$evH+4 }}" text-anchor="end" font-size="9" font-weight="700" fill="#b45309">Proyección</text>
                            @endif
                            @foreach([0,1,2,3,4] as $k)
                                <line x1="{{ $evX0 }}" y1="{{ $evBase-($k*$evH/4) }}" x2="{{ $evX0+$evW }}" y2="{{ $evBase-($k*$evH/4) }}" stroke="{{ $k===0 ? '#94a3b8' : '#e8eef5' }}"/>
                                <text x="{{ $evX0-6 }}" y="{{ $evBase-($k*$evH/4)+3 }}" text-anchor="end" font-size="9" fill="#64748b">{{ $fmtK($chartMax*$k/4) }}</text>
                            @endforeach
                            @if(count($chartPoints)>1)<polyline points="{{ $historyPolyline }}" fill="none" stroke="#2563eb" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round"/>@endif
                            @if(count($dispatchedPoints)>1)<polyline points="{{ $dispatchedPolyline }}" fill="none" stroke="#0f766e" stroke-width="2" stroke-linejoin="round" stroke-linecap="round"/>@endif
                            @if(count($forecastPoints)>1)<polyline points="{{ $forecastPolyline }}" fill="none" stroke="#f59e0b" stroke-width="2.5" stroke-dasharray="7 5" stroke-linejoin="round" stroke-linecap="round"/>@endif
                            @foreach($dispatchedPoints as $i=>$p)<circle cx="{{ round($p['x'],1) }}" cy="{{ round($p['y'],1) }}" r="3" fill="#0f766e"><title>Semana {{ $history[$i]->semana }} · Despachado: S/ {{ number_format($history[$i]->venta_despachada,2) }}</title></circle>@endforeach
                            @foreach($chartPoints as $i=>$p)<circle cx="{{ round($p['x'],1) }}" cy="{{ round($p['y'],1) }}" r="3.5" fill="#2563eb"><title>Semana {{ $history[$i]->semana }} · Solicitado: S/ {{ number_format($history[$i]->venta_solicitada,2) }}</title></circle>@endforeach
                            @foreach($forecastPoints as $i=>$p)
                                @if($i>0)<circle cx="{{ round($p['x'],1) }}" cy="{{ round($p['y'],1) }}" r="3.5" fill="#f59e0b"><title>Proyección · S/ {{ number_format($proyList[$i-1]->venta_proyectada,2) }}</title></circle>@endif
                            @endforeach
                            @foreach($evLabels as $lb)
                                <text x="{{ round($lb['x'],1) }}" y="{{ $evBase+16 }}" text-anchor="middle" font-size="9" fill="#64748b">{{ $lb['label'] }}</text>
                            @endforeach
                            <text x="{{ $evX0+($evW/2) }}" y="{{ $evBase+34 }}" text-anchor="middle" font-size="9.5" fill="#475569">Semana (inicio) · Valor en S/</text>
                        </svg>
                    </div></div>
                    <div class="ci-chart-legend"><span><i class="ci-chart-swatch" style="background:#2563eb"></i>Venta solicitada real</span><span><i class="ci-chart-swatch" style="background:#0f766e"></i>Venta despachada real</span><span><i class="ci-chart-swatch" style="background:#f59e0b"></i>Proyección de venta solicitada</span></div>
                    <div class="ci-chart-stats">
                        <div class="ci-chart-stat"><small>Promedio semanal</small><b>S/ {{ number_format($histAvg,0) }}</b></div>
                        <div class="ci-chart-stat"><small>Mejor semana</small><b>S/ {{ number_format((float)($histBest->venta_solicitada ?? 0),0) }}</b></div>
                        <div class="ci-chart-stat"><small>Última vs. anterior</small>@if($varSemanal !== null)<b class="{{ $varSemanal >= 0 ? 'is-up' : 'is-down' }}">{{ $varSemanal >= 0 ? '▲' : '▼' }} {{ number_format(abs($varSemanal),1) }}%</b>@else<b>—</b>@endif</div>
                        <div class="ci-chart-stat"><small>Proyección {{ $proyList->count() }} sem.</small><b>{{ $proyList->isNotEmpty() ? 'S/ '.number_format($proySuma,0) : '—' }}</b></div>
                    </div>
                    @if(!$historialSuficiente)<p class="ci-foot">Hay menos de cuatro semanas con registros; se muestra el histórico, pero no se genera proyección para evitar una estimación poco fiable.</p>@endif
                @else <div class="ci-empty">No hay historial semanal en el período seleccionado.</div> @endif
            </article>

            {{-- 5. Dispersión productos --}}
            <article class="ci-chart-card ci-span-3">
                <div class="ci-chart-head">
                    <div><h2>Productos: venta vs. cumplimiento</h2><span class="ci-chart-sub">@if($scList->isNotEmpty()){{ $scCrit->count() }} {{ $scCrit->count()===1 ? 'producto crítico' : 'productos críticos' }} (alta venta y bajo cumplimiento)@else Cada punto es un producto @endif</span></div>
                    <span class="ci-info-wrap"><button type="button" class="ci-info-btn" aria-label="Información sobre dispersión de productos" aria-expanded="false" aria-controls="ci-info-g-scatter" data-ci-info>i</button><span class="ci-info-panel" id="ci-info-g-scatter" role="note" hidden>Cada punto representa un producto. Eje horizontal: valor solicitado. Eje vertical: cumplimiento de despacho. El tamaño del punto representa las unidades solicitadas. Los puntos superiores tienen mayor cumplimiento. La zona roja agrupa los productos con venta igual o superior al promedio y cumplimiento inferior al cumplimiento global del período.</span></span>
                </div>
                @if($productosScatter->isNotEmpty())
                    <div class="ci-chart-scroll"><div class="ci-chart-box">
                        <svg class="ci-chart-svg" viewBox="0 0 600 250" role="img" aria-label="Dispersión de productos por venta y cumplimiento">
                            <rect x="{{ round($scXAvg,1) }}" y="{{ round($scYCum,1) }}" width="{{ round(($scX0+$scW)-$scXAvg,1) }}" height="{{ round($scBase-$scYCum,1) }}" fill="#fee2e2" fill-opacity=".55"/>
                            <text x="{{ $scX0+$scW-6 }}" y="{{ round($scYCum+12,1) }}" text-anchor="end" font-size="8.5" font-weight="700" fill="#b91c1c">ALTA VENTA · BAJO CUMPLIMIENTO</text>
                            @foreach([0,25,50,75,100] as $pct)
                                <line x1="{{ $scX0 }}" y1="{{ $scBase-($pct*$scH/100) }}" x2="{{ $scX0+$scW }}" y2="{{ $scBase-($pct*$scH/100) }}" stroke="#e8eef5" stroke-dasharray="3 4"/>
                                <text x="{{ $scX0-6 }}" y="{{ $scBase-($pct*$scH/100)+3 }}" text-anchor="end" font-size="9" fill="#64748b">{{ $pct }}%</text>
                            @endforeach
                            @foreach([0,1,2,3,4] as $k)
                                <text x="{{ round($scX0+($k/4)*($scW-14),1) }}" y="{{ $scBase+14 }}" text-anchor="middle" font-size="9" fill="#64748b">{{ $fmtK($scatterMaxX*$k/4) }}</text>
                            @endforeach
                            <line x1="{{ $scX0 }}" y1="{{ $scBase }}" x2="{{ $scX0+$scW }}" y2="{{ $scBase }}" stroke="#94a3b8"/>
                            <line x1="{{ $scX0 }}" y1="{{ $scBase-$scH }}" x2="{{ $scX0 }}" y2="{{ $scBase }}" stroke="#94a3b8"/>
                            <line x1="{{ round($scXAvg,1) }}" y1="{{ $scBase-$scH }}" x2="{{ round($scXAvg,1) }}" y2="{{ $scBase }}" stroke="#94a3b8" stroke-dasharray="4 3"/>
                            <line x1="{{ $scX0 }}" y1="{{ round($scYCum,1) }}" x2="{{ $scX0+$scW }}" y2="{{ round($scYCum,1) }}" stroke="#94a3b8" stroke-dasharray="4 3"/>
                            @foreach($scList as $p)
                                @php
                                    $sx=$scX0+(((float)$p->venta_solicitada/$scatterMaxX)*($scW-14));
                                    $sy=$scBase-((min(100,max(0,(float)$p->cumplimiento))/100)*$scH);
                                    $sr=3.5+sqrt((float)$p->solicitadas/$scatterMaxUnits)*8;
                                    $esCritico=((float)$p->venta_solicitada >= $scAvgX && (float)$p->cumplimiento < $cumplimientoGraf);
                                @endphp
                                <circle cx="{{ round($sx,1) }}" cy="{{ round($sy,1) }}" r="{{ round($sr,1) }}" fill="{{ $esCritico ? '#dc2626' : '#2563eb' }}" fill-opacity=".55" stroke="{{ $esCritico ? '#b91c1c' : '#1d4ed8' }}" stroke-width="1">
                                    <title>{{ $p->producto }} ({{ $p->sku }}) · Venta solicitada: S/ {{ number_format($p->venta_solicitada,2) }} · Cumplimiento: {{ number_format($p->cumplimiento,2) }}% · Unidades: {{ number_format($p->solicitadas,0) }}</title>
                                </circle>
                            @endforeach
                            <text x="{{ $scX0+($scW/2) }}" y="{{ $scBase+34 }}" text-anchor="middle" font-size="9.5" fill="#475569">Valor de venta solicitada (S/)</text>
                            <text x="12" y="{{ $scBase-($scH/2) }}" transform="rotate(-90 12 {{ $scBase-($scH/2) }})" text-anchor="middle" font-size="9.5" fill="#475569">Cumplimiento de despacho</text>
                        </svg>
                    </div></div>
                    <div class="ci-chart-legend"><span><i class="ci-chart-swatch" style="background:#2563eb"></i>Producto</span><span><i class="ci-chart-swatch" style="background:#dc2626"></i>Crítico</span><span><i class="ci-chart-swatch line"></i>Promedio de venta / cumplimiento global ({{ number_format($cumplimientoGraf,1) }}%)</span></div>
                @else <div class="ci-empty">No hay productos para comparar.</div> @endif
            </article>

            {{-- 6. Pareto --}}
            <article class="ci-chart-card ci-span-3">
                <div class="ci-chart-head">
                    <div><h2>Pareto: concentración de venta por producto</h2><span class="ci-chart-sub">@if($paretoList->isNotEmpty())@if($pareto80){{ $pareto80 }} {{ $pareto80===1 ? 'producto concentra' : 'productos concentran' }} el 80% del valor solicitado @else El top {{ $paretoList->count() }} acumula {{ number_format($paretoTopShare,1) }}% del valor solicitado @endif @else Top 15 productos @endif</span></div>
                    <span class="ci-info-wrap"><button type="button" class="ci-info-btn" aria-label="Información sobre el Pareto de ventas" aria-expanded="false" aria-controls="ci-info-g-pareto" data-ci-info>i</button><span class="ci-info-panel" id="ci-info-g-pareto" role="note" hidden>Columnas: valor de venta solicitado de los 15 productos principales (eje izquierdo, S/). Línea: porcentaje acumulado sobre el valor solicitado de todos los productos del período (eje derecho). Las columnas en azul intenso son los productos que se necesitan para alcanzar el 80% acumulado.</span></span>
                </div>
                @if($paretoProductos->isNotEmpty())
                    <div class="ci-chart-scroll"><div class="ci-chart-box">
                        <svg class="ci-chart-svg" viewBox="0 0 600 250" role="img" aria-label="Pareto de ventas por producto">
                            @foreach([0,20,40,60,80,100] as $pct)
                                <line x1="{{ $pX0 }}" y1="{{ $pBase-($pct*$pH/100) }}" x2="{{ $pX1 }}" y2="{{ $pBase-($pct*$pH/100) }}" stroke="{{ $pct===0 ? '#94a3b8' : '#e8eef5' }}"/>
                                <text x="{{ $pX0-6 }}" y="{{ $pBase-($pct*$pH/100)+3 }}" text-anchor="end" font-size="9" fill="#64748b">{{ $fmtK($paretoMax*$pct/100) }}</text>
                                <text x="{{ $pX1+6 }}" y="{{ $pBase-($pct*$pH/100)+3 }}" text-anchor="start" font-size="9" fill="#b45309">{{ $pct }}%</text>
                            @endforeach
                            <line x1="{{ $pX0 }}" y1="{{ $pBase-(0.8*$pH) }}" x2="{{ $pX1 }}" y2="{{ $pBase-(0.8*$pH) }}" stroke="#f59e0b" stroke-dasharray="5 4"/>
                            @php $paretoCoords=[]; $slot=($pX1-$pX0)/$paretoCount; $barW=min(30,$slot*0.7); @endphp
                            @foreach($paretoList as $i=>$p)
                                @php
                                    $x=$pX0+($i*$slot)+(($slot-$barW)/2);
                                    $h=((float)$p->venta_solicitada/$paretoMax)*$pH;
                                    $paretoCoords[]=['x'=>round($x+($barW/2),1),'y'=>round($pBase-(min(100,(float)$p->porcentaje_acumulado)/100*$pH),1)];
                                    $enClaseA=($pareto80 === null) || (($i+1) <= $pareto80);
                                @endphp
                                <rect x="{{ round($x,1) }}" y="{{ round($pBase-$h,1) }}" width="{{ round($barW,1) }}" height="{{ round($h,1) }}" rx="2" fill="{{ $enClaseA ? '#2563eb' : '#93c5fd' }}"><title>{{ $i+1 }}. {{ $p->producto }} · S/ {{ number_format($p->venta_solicitada,2) }}</title></rect>
                                <text x="{{ round($x+($barW/2),1) }}" y="{{ $pBase+13 }}" text-anchor="middle" font-size="8.5" fill="#64748b">{{ $i+1 }}</text>
                            @endforeach
                            <polyline points="{{ collect($paretoCoords)->map(fn($p)=>$p['x'].','.$p['y'])->implode(' ') }}" fill="none" stroke="#f59e0b" stroke-width="2.5" stroke-linejoin="round"/>
                            @foreach($paretoCoords as $i=>$p)<circle cx="{{ $p['x'] }}" cy="{{ $p['y'] }}" r="3" fill="#f59e0b"><title>{{ number_format($paretoList[$i]->porcentaje_acumulado,1) }}% acumulado</title></circle>@endforeach
                            <text x="{{ $pX0+(($pX1-$pX0)/2) }}" y="{{ $pBase+34 }}" text-anchor="middle" font-size="9.5" fill="#475569">Productos ordenados por valor solicitado (1 = mayor venta)</text>
                        </svg>
                    </div></div>
                    <div class="ci-chart-legend"><span><i class="ci-chart-swatch" style="background:#2563eb"></i>Hasta 80% acumulado</span><span><i class="ci-chart-swatch" style="background:#93c5fd"></i>Resto del top</span><span><i class="ci-chart-swatch" style="background:#f59e0b"></i>Porcentaje acumulado</span></div>
                @else <div class="ci-empty">No hay productos para el Pareto.</div> @endif
            </article>

            {{-- 7. Productos a vigilar --}}
            <article class="ci-chart-card ci-span-3">
                <div class="ci-chart-head">
                    <div><h2>Productos a vigilar</h2><span class="ci-chart-sub">Alta venta con cumplimiento bajo el global ({{ number_format($cumplimientoGraf,1) }}%)</span></div>
                    <span class="ci-info-wrap"><button type="button" class="ci-info-btn" aria-label="Información sobre productos a vigilar" aria-expanded="false" aria-controls="ci-info-g-watch" data-ci-info>i</button><span class="ci-info-panel" id="ci-info-g-watch" role="note" hidden>Productos cuyo valor solicitado es igual o superior al promedio y cuyo cumplimiento está por debajo del cumplimiento global del período. Se ordenan por venta solicitada × porcentaje no cumplido (estimación para priorizar). Color de la etiqueta: rojo menor a 80%, ámbar entre 80% y 95%, verde desde 95%.</span></span>
                </div>
                @if($watchList->isNotEmpty())
                    <ul class="ci-watch">
                        @foreach($watchList as $i=>$p)
                            @php $cp=(float)$p->cumplimiento; $cpClass = $cp < 80 ? 'p-alta' : ($cp < 95 ? 'p-media' : 'p-atendido'); @endphp
                            <li>
                                <span class="rk">{{ $i+1 }}</span>
                                <div style="min-width:0">
                                    <div class="nm" title="{{ $p->producto }}">{{ \Illuminate\Support\Str::limit($p->producto,40) }}</div>
                                    <div class="meta">{{ $p->sku }} · {{ number_format($p->solicitadas,0) }} uds</div>
                                </div>
                                <div class="rt"><span class="ci-pill {{ $cpClass }}">{{ number_format($cp,1) }}%</span><small>S/ {{ number_format($p->venta_solicitada,0) }}</small></div>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <div class="ci-empty">Ningún producto de alta venta está por debajo del cumplimiento global en este período.</div>
                @endif
            </article>
        </section>
        <p class="ci-foot" style="margin:0 0 14px">Pase el cursor sobre puntos, barras y segmentos para ver el detalle de cada dato. Use el botón «i» de cada gráfico para ver cómo se interpreta.</p>
@elseif($vista === 'matriz')
        @if(empty($validated['cliente']))
            @php
                $mTot = ['sol'=>(float)$matrixClientes->sum('solicitadas'),'des'=>(float)$matrixClientes->sum('despachadas'),'vs'=>(float)$matrixClientes->sum('venta_solicitada'),'vd'=>(float)$matrixClientes->sum('venta_despachada'),'nd'=>(float)$matrixClientes->sum('valor_no_despachado')];
                $mCump = $mTot['sol'] > 0 ? ($mTot['des'] / $mTot['sol']) * 100 : 0;
                $mPerd = $mTot['vs'] > 0 ? ($mTot['nd'] / $mTot['vs']) * 100 : 0;
                $mN = max(1, $matrixClientes->count());
            @endphp
            @if($matrixClientes->isNotEmpty())
                @php
                    $mAlta = $matrixClientes->where('prioridad', 'ALTA');
                    $mAltaND = (float)$mAlta->sum('valor_no_despachado');
                    $mTopND = $matrixClientes->sortByDesc(fn($r) => (float)$r->valor_no_despachado)->values();
                    $mTop1 = $mTopND->first();
                    $mTop3 = $mTot['nd'] > 0 ? ((float)$mTopND->take(3)->sum('valor_no_despachado') / $mTot['nd']) * 100 : 0;
                    $mPrioColor = ['ALTA'=>'#ef4444','MEDIA'=>'#f59e0b','SEGUIMIENTO'=>'#3b82f6','ATENDIDO'=>'#16a34a'];
                    $prioBar = '<div class="ci-prio-bar">'; $prioLeg = '<div class="ci-legend" style="margin:0">';
                    foreach ($mPrioColor as $pk => $pcol) {
                        $pn = $matrixClientes->where('prioridad', $pk)->count();
                        if ($pn > 0) $prioBar .= '<i style="width:'.round(($pn / $mN) * 100, 2).'%;background:'.$pcol.'" title="'.$pk.': '.$pn.'"></i>';
                        $prioLeg .= '<span><i class="ci-dot" style="background:'.$pcol.'"></i>'.$pk.' '.$pn.'</span>';
                    }
                    $prioBar .= '</div>'; $prioLeg .= '</div>';
                @endphp
                {!! $ciKpiRow([
                    ['Clientes analizados', number_format($matrixClientes->count()), number_format($matrixTotales['filas']).' combinaciones producto/cliente'],
                    ['Clientes en prioridad ALTA', number_format($mAlta->count()), number_format(($mAlta->count() / $mN) * 100, 1).'% de los clientes'],
                    ['Valor no despachado', 'S/ '.number_format($mTot['nd'], 2), 'Sobre S/ '.number_format($mTot['vs'], 2).' solicitados'],
                    ['Pérdida comercial', number_format($mPerd, 2).'%', 'Valor no despachado / solicitado'],
                    ['Cumplimiento de despacho', number_format($mCump, 2).'%', number_format($mTot['des'], 0).' de '.number_format($mTot['sol'], 0).' uds'],
                ]) !!}
                {!! $ciInsightRow([
                    [$mAlta->count() > 0 ? 'bad' : 'ok', 'Prioridad ALTA', $mAlta->count() > 0 ? '<b>'.$mAlta->count().'</b> '.($mAlta->count() === 1 ? 'cliente concentra' : 'clientes concentran').' <b>S/ '.number_format($mAltaND, 2).'</b> ('.number_format($mTot['nd'] > 0 ? ($mAltaND / $mTot['nd']) * 100 : 0, 1).'%) del valor no despachado. Conviene atenderlos primero.' : 'Ningún cliente está en prioridad ALTA en este período.'],
                    ['warn', 'Mayor valor no despachado', '<b>'.e($mTop1->cliente ?? '—').'</b> acumula <b>S/ '.number_format((float)($mTop1->valor_no_despachado ?? 0), 2).'</b> ('.number_format($mTot['nd'] > 0 ? ((float)($mTop1->valor_no_despachado ?? 0) / $mTot['nd']) * 100 : 0, 1).'% del total) con cumplimiento de '.number_format((float)($mTop1->atencion ?? 0), 2).'%.'],
                    ['', 'Concentración del faltante', 'Los 3 clientes con mayor valor no despachado explican el <b>'.number_format($mTop3, 1).'%</b> del total.'],
                    ['', 'Distribución por prioridad', $prioBar.$prioLeg],
                ]) !!}
            @endif
            <article class="ci-card">
                <h2>Clientes · Matriz de prioridad <span class="ci-info-wrap"><button type="button" class="ci-info-btn" aria-label="Información sobre matriz de prioridad" aria-expanded="false" aria-controls="ci-info-matrix" data-ci-info>i</button><span class="ci-info-panel" id="ci-info-matrix" role="note" hidden><b>Índice:</b> 0.40 × V + 0.35 × B + 0.25 × F. V compara el faltante del producto con el máximo faltante del cliente; B es 100 menos el cumplimiento de despacho; F compara los pedidos del producto con el máximo del cliente. Faltantes calculados por línea con MAX(solicitado − despachado, 0). % Unidades no despachadas = unidades faltantes / solicitadas × 100. % Pérdida comercial = valor no despachado / valor de venta solicitada × 100.</span></span> <span class="ci-sub">{{ number_format($matrixClientes->count()) }} clientes · {{ number_format($matrixTotales['filas']) }} combinaciones producto/cliente</span></h2>
                <div class="ci-legend"><span><i class="ci-dot" style="background:#ef4444"></i>ALTA: ≥ 70</span><span><i class="ci-dot" style="background:#f59e0b"></i>MEDIA: 45–69.99</span><span><i class="ci-dot" style="background:#3b82f6"></i>SEGUIMIENTO: menor de 45</span><span><i class="ci-dot" style="background:#16a34a"></i>ATENDIDO: sin faltante</span></div>
                <p class="ci-foot" style="margin:8px 0 10px">Se muestra un solo registro por cliente. Seleccione «Ver productos» para consultar sus productos y prioridades.</p>
                {!! $ciToolbar('ci-tbl-matriz', 'Buscar cliente...', 'matriz-prioridad') !!}
                <div class="ci-table-wrap ci-table-wrap--scroll"><table class="ci-table ci-table--summary ci-sticky-first" id="ci-tbl-matriz" data-ci-sort>
                    <thead><tr>
                        <th>Cliente</th><th class="ci-num">Productos</th>
                        <th class="ci-num">Unidades solicitadas</th><th class="ci-num">Unidades despachadas</th><th class="ci-num">Unidades faltantes</th><th class="ci-num">Precio unitario promedio (S/)</th>
                        <th class="ci-num">Valor de venta solicitada (S/)</th><th class="ci-num">Valor de venta despachada (S/)</th><th class="ci-num">Valor comercial no despachado (S/)</th>
                        <th class="ci-num">% Cumplimiento de despacho</th><th class="ci-num">% Unidades no despachadas</th><th class="ci-num">% Pérdida comercial</th>
                        <th>Prioridad</th><th class="ci-num">Índice máximo de prioridad</th><th class="ci-action-cell">Detalle</th>
                    </tr></thead>
                    <tbody>
                    @forelse($matrixClientes as $r)
                        @php $cls = $priorityClass[$r->prioridad] ?? 'p-atendido'; @endphp
                        <tr class="ci-row-{{ strtolower($r->prioridad) }}">
                            <td><strong>{{ $r->cliente }}</strong></td>
                            <td class="ci-num">{{ number_format($r->productos) }}</td>
                            <td class="ci-num">{{ number_format($r->solicitadas,0) }}</td>
                            <td class="ci-num">{{ number_format($r->despachadas,0) }}</td>
                            <td class="ci-num"><strong>{{ number_format($r->faltantes,0) }}</strong></td>
                            <td class="ci-num ci-money">S/ {{ number_format($r->precio_unitario_promedio,2) }}</td>
                            <td class="ci-num ci-money"><strong>S/ {{ number_format($r->venta_solicitada,2) }}</strong><span class="ci-share">{{ $ciShare($r->venta_solicitada, $mTot['vs']) }}</span></td>
                            <td class="ci-num ci-money">S/ {{ number_format($r->venta_despachada,2) }}</td>
                            <td class="ci-num ci-money-loss">S/ {{ number_format($r->valor_no_despachado,2) }}<span class="ci-share">{{ $ciShare($r->valor_no_despachado, $mTot['nd']) }}</span></td>
                            <td class="ci-num">{!! $ciMeter($r->atencion) !!}<strong>{{ number_format($r->atencion,2) }}%</strong></td>
                            <td class="ci-num">{{ number_format($r->unidades_no_despachadas_pct,2) }}%</td>
                            <td class="ci-num ci-money-loss{{ $ciHot($r->perdida_comercial_pct, $mPerd) }}"><strong>{{ number_format($r->perdida_comercial_pct,2) }}%</strong></td>
                            <td data-v="{{ $r->indice }}"><span class="ci-pill {{ $cls }}">{{ $r->prioridad }}</span></td>
                            <td class="ci-num">{{ number_format($r->indice,2) }}</td>
                            <td class="ci-action-cell"><a class="ci-link" href="{{ route('commercial-intelligence.index', array_merge($filterParams, ['vista'=>'matriz','cliente'=>$r->client_id])) }}">Ver productos →</a></td>
                        </tr>
                    @empty<tr><td colspan="15" class="ci-empty">No hay clientes que coincidan con los filtros.</td></tr>@endforelse
                    </tbody>
                    @if($matrixClientes->isNotEmpty())
                        @php
                            $sumSol = (float)$matrixClientes->sum('solicitadas');
                            $sumDes = (float)$matrixClientes->sum('despachadas');
                            $sumFal = (float)$matrixClientes->sum('faltantes');
                            $sumVentaSol = (float)$matrixClientes->sum('venta_solicitada');
                            $sumVentaDes = (float)$matrixClientes->sum('venta_despachada');
                            $sumNoDesp = (float)$matrixClientes->sum('valor_no_despachado');
                        @endphp
                        <tfoot><tr>
                            <th>TOTAL</th><th class="ci-num">{{ number_format($matrixClientes->sum('productos')) }}</th>
                            <th class="ci-num">{{ number_format($sumSol,0) }}</th>
                            <th class="ci-num">{{ number_format($sumDes,0) }}</th>
                            <th class="ci-num">{{ number_format($sumFal,0) }}</th>
                            <th class="ci-num ci-money">S/ {{ number_format($sumSol>0?$sumVentaSol/$sumSol:0,2) }}</th>
                            <th class="ci-num ci-money">S/ {{ number_format($sumVentaSol,2) }}</th>
                            <th class="ci-num ci-money">S/ {{ number_format($sumVentaDes,2) }}</th>
                            <th class="ci-num ci-money-loss">S/ {{ number_format($sumNoDesp,2) }}</th>
                            <th class="ci-num">{{ number_format($sumSol>0?($sumDes/$sumSol)*100:0,2) }}%</th>
                            <th class="ci-num">{{ number_format($sumSol>0?($sumFal/$sumSol)*100:0,2) }}%</th>
                            <th class="ci-num ci-money-loss">{{ number_format($sumVentaSol>0?($sumNoDesp/$sumVentaSol)*100:0,2) }}%</th>
                            <th colspan="3"></th>
                        </tr></tfoot>
                    @endif
                </table></div>
                <p class="ci-foot">Metodología: V = faltante de la combinación / máximo faltante del cliente × 100; B = 100 − nivel de atención; F = pedidos de la combinación / máximo de pedidos del cliente × 100. Índice = 0.40V + 0.35B + 0.25F. Faltante = suma de GREATEST(solicitado − despachado, 0) por línea. No se compensan excedentes entre SKU.</p>
            </article>
        @else
            @php $clienteSeleccionado = $clientes->firstWhere('id', (int)$validated['cliente']); @endphp
            <article class="ci-card">
                <a class="ci-back" href="{{ route('commercial-intelligence.index', $matrixParams) }}">← Volver a todos los clientes</a>
                <div class="ci-detail-head"><h2>Productos y prioridad · {{ $clienteSeleccionado->nombre ?? 'Cliente seleccionado' }} <span class="ci-sub">{{ number_format($matrix->count()) }} productos</span></h2></div>
                @php
                    $dTot = ['sol'=>(float)$matrix->sum('solicitadas'),'des'=>(float)$matrix->sum('despachadas'),'vs'=>(float)$matrix->sum('venta_solicitada'),'nd'=>(float)$matrix->sum('valor_no_despachado')];
                    $dCump = $dTot['sol'] > 0 ? ($dTot['des'] / $dTot['sol']) * 100 : 0;
                    $dPerd = $dTot['vs'] > 0 ? ($dTot['nd'] / $dTot['vs']) * 100 : 0;
                    $dN = max(1, $matrix->count());
                @endphp
                @if($matrix->isNotEmpty())
                    @php
                        $dAlta = $matrix->where('prioridad', 'ALTA');
                        $dAltaND = (float)$dAlta->sum('valor_no_despachado');
                        $dTopIdx = $matrix->sortByDesc(fn($r) => (float)$r->indice)->first();
                        $dTopND = $matrix->sortByDesc(fn($r) => (float)$r->valor_no_despachado)->first();
                    @endphp
                    {!! $ciKpiRow([
                        ['Productos del cliente', number_format($matrix->count()), 'Con pedidos en el período'],
                        ['Productos en prioridad ALTA', number_format($dAlta->count()), number_format(($dAlta->count() / $dN) * 100, 1).'% de sus productos'],
                        ['Valor no despachado', 'S/ '.number_format($dTot['nd'], 2), 'Sobre S/ '.number_format($dTot['vs'], 2).' solicitados'],
                        ['Pérdida comercial', number_format($dPerd, 2).'%', 'Valor no despachado / solicitado'],
                        ['Cumplimiento de despacho', number_format($dCump, 2).'%', number_format($dTot['des'], 0).' de '.number_format($dTot['sol'], 0).' uds'],
                    ]) !!}
                    {!! $ciInsightRow([
                        [$dAlta->count() > 0 ? 'bad' : 'ok', 'Prioridad ALTA', $dAlta->count() > 0 ? '<b>'.$dAlta->count().'</b> '.($dAlta->count() === 1 ? 'producto suma' : 'productos suman').' <b>S/ '.number_format($dAltaND, 2).'</b> ('.number_format($dTot['nd'] > 0 ? ($dAltaND / $dTot['nd']) * 100 : 0, 1).'%) del valor no despachado de este cliente.' : 'Este cliente no tiene productos en prioridad ALTA.'],
                        ['warn', 'Índice de prioridad más alto', '<b>'.e($dTopIdx->producto ?? '—').'</b> con índice <b>'.number_format((float)($dTopIdx->indice ?? 0), 2).'</b> ('.e($dTopIdx->prioridad ?? '—').').'],
                        ['', 'Mayor valor no despachado', '<b>'.e($dTopND->producto ?? '—').'</b> deja <b>S/ '.number_format((float)($dTopND->valor_no_despachado ?? 0), 2).'</b> sin despachar (cumplimiento '.number_format((float)($dTopND->atencion ?? 0), 2).'%).'],
                    ]) !!}
                @endif

                <div class="ci-legend"><span><i class="ci-dot" style="background:#ef4444"></i>ALTA: ≥ 70</span><span><i class="ci-dot" style="background:#f59e0b"></i>MEDIA: 45–69.99</span><span><i class="ci-dot" style="background:#3b82f6"></i>SEGUIMIENTO: menor de 45</span><span><i class="ci-dot" style="background:#16a34a"></i>ATENDIDO: sin faltante</span></div>
                {!! $ciToolbar('ci-tbl-matriz-cliente', 'Buscar producto o SKU...', 'matriz-cliente-productos') !!}
                <div class="ci-table-wrap ci-table-wrap--scroll"><table class="ci-table ci-table--detail" id="ci-tbl-matriz-cliente" data-ci-sort><thead><tr><th>Prioridad</th><th>Producto</th><th>SKU</th><th class="ci-num">Pedidos</th><th class="ci-num">Unidades solicitadas</th><th class="ci-num">Unidades despachadas</th><th class="ci-num">Unidades faltantes</th><th class="ci-num">Precio unitario promedio (S/)</th><th class="ci-num">Valor de venta solicitada (S/)</th><th class="ci-num">Valor de venta despachada (S/)</th><th class="ci-num">Valor comercial no despachado (S/)</th><th class="ci-num">% Cumplimiento de despacho</th><th class="ci-num">% Unidades no despachadas</th><th class="ci-num">% Pérdida comercial</th><th class="ci-num">Índice de prioridad</th></tr></thead><tbody>
                    @forelse($matrix as $r)
                        @php $cls = $priorityClass[$r->prioridad] ?? 'p-atendido'; @endphp
                        <tr class="ci-row-{{ strtolower($r->prioridad) }}"><td data-v="{{ $r->indice }}"><span class="ci-pill {{ $cls }}">{{ $r->prioridad }}</span></td><td>{{ $r->producto }}</td><td><strong>{{ $r->sku }}</strong></td><td class="ci-num">{{ number_format($r->pedidos) }}</td><td class="ci-num">{{ number_format($r->solicitadas,0) }}</td><td class="ci-num">{{ number_format($r->despachadas,0) }}</td><td class="ci-num"><strong>{{ number_format($r->faltantes,0) }}</strong></td><td class="ci-num ci-money">S/ {{ number_format($r->precio_unitario_promedio,2) }}</td><td class="ci-num ci-money">S/ {{ number_format($r->venta_solicitada,2) }}<span class="ci-share">{{ $ciShare($r->venta_solicitada, $dTot['vs']) }}</span></td><td class="ci-num ci-money">S/ {{ number_format($r->venta_despachada,2) }}</td><td class="ci-num ci-money-loss">S/ {{ number_format($r->valor_no_despachado,2) }}<span class="ci-share">{{ $ciShare($r->valor_no_despachado, $dTot['nd']) }}</span></td><td class="ci-num">{!! $ciMeter($r->atencion) !!}{{ number_format($r->atencion,2) }}%</td><td class="ci-num">{{ number_format($r->unidades_no_despachadas_pct,2) }}%</td><td class="ci-num ci-money-loss{{ $ciHot($r->perdida_comercial_pct, $dPerd) }}">{{ number_format($r->perdida_comercial_pct,2) }}%</td><td class="ci-num">{{ number_format($r->indice,2) }}</td></tr>
                    @empty<tr><td colspan="14" class="ci-empty">No hay productos que coincidan con los filtros.</td></tr>@endforelse
                </tbody>
                @if($matrix->isNotEmpty())
                    @php $sumSolDet=(float)$matrix->sum('solicitadas'); $sumVentaSolDet=(float)$matrix->sum('venta_solicitada'); @endphp
                    <tfoot><tr>
                        <th colspan="4">TOTAL</th><th class="ci-num">{{ number_format($sumSolDet,0) }}</th>
                        <th class="ci-num">{{ number_format($matrix->sum('despachadas'),0) }}</th><th class="ci-num">{{ number_format($matrix->sum('faltantes'),0) }}</th>
                        <th class="ci-num ci-money">S/ {{ number_format($sumSolDet>0?$sumVentaSolDet/$sumSolDet:0,2) }}</th>
                        <th class="ci-num ci-money">S/ {{ number_format($sumVentaSolDet,2) }}</th>
                        <th class="ci-num ci-money">S/ {{ number_format($matrix->sum('venta_despachada'),2) }}</th>
                        <th class="ci-num ci-money-loss">S/ {{ number_format($matrix->sum('valor_no_despachado'),2) }}</th>
                        <th class="ci-num">{{ number_format($sumSolDet>0?($matrix->sum('despachadas')/$sumSolDet)*100:0,2) }}%</th>
                        <th class="ci-num">{{ number_format($sumSolDet>0?($matrix->sum('faltantes')/$sumSolDet)*100:0,2) }}%</th>
                        <th class="ci-num">{{ number_format($sumVentaSolDet>0?($matrix->sum('valor_no_despachado')/$sumVentaSolDet)*100:0,2) }}%</th><th></th>
                    </tr></tfoot>
                @endif
                </table></div>
            </article>
        @endif

        <section class="ci-grid">
            <article class="ci-card"><h2>Demanda y atención por segmento <span class="ci-info-wrap"><button type="button" class="ci-info-btn" aria-label="Información sobre demanda por segmento" aria-expanded="false" aria-controls="ci-info-segment" data-ci-info>i</button><span class="ci-info-panel" id="ci-info-segment" role="note" hidden>Pedidos distintos y sumas de unidades por tipo de cliente. Venta despachada = despachado × precio unitario. Valor no despachado = MAX(solicitado − despachado, 0) × precio unitario por línea. Cumplimiento = unidades despachadas / solicitadas × 100.</span></span></h2>
                @php $segVS = (float)$porTipo->sum('venta_solicitada'); @endphp
                <div class="ci-table-wrap"><table class="ci-table"><thead><tr><th>Segmento</th><th class="ci-num">Pedidos</th><th class="ci-num">Unidades solicitadas</th><th class="ci-num">Unidades despachadas</th><th class="ci-num">Unidades faltantes</th><th class="ci-num">Precio unitario promedio (S/)</th><th class="ci-num">Valor de venta solicitada (S/)</th><th class="ci-num">Valor de venta despachada (S/)</th><th class="ci-num">Valor comercial no despachado (S/)</th><th class="ci-num">% Cumplimiento de despacho</th></tr></thead><tbody>
                @forelse($porTipo as $r) @php $pct = (float)$r->solicitadas > 0 ? ((float)$r->despachadas/(float)$r->solicitadas)*100 : 0; @endphp
                    <tr><td><strong>{{ $r->tipo }}</strong></td><td class="ci-num">{{ number_format($r->pedidos) }}</td><td class="ci-num">{{ number_format($r->solicitadas,0) }}</td><td class="ci-num">{{ number_format($r->despachadas,0) }}</td><td class="ci-num">{{ number_format($r->faltantes,0) }}</td><td class="ci-num ci-money">S/ {{ number_format($r->precio_unitario_promedio,2) }}</td><td class="ci-num ci-money">S/ {{ number_format($r->venta_solicitada,2) }}<span class="ci-share">{{ $ciShare($r->venta_solicitada, $segVS) }}</span></td><td class="ci-num ci-money">S/ {{ number_format($r->venta_despachada,2) }}</td><td class="ci-num ci-money-loss">S/ {{ number_format($r->valor_no_despachado,2) }}</td><td class="ci-num">{!! $ciMeter($pct) !!}{{ number_format($pct,2) }}%</td></tr>
                @empty<tr><td colspan="8" class="ci-empty">No hay información para el período seleccionado.</td></tr>@endforelse
                </tbody></table></div>
            </article>
            <article class="ci-card"><h2>Top productos con faltantes <span class="ci-info-wrap"><button type="button" class="ci-info-btn" aria-label="Información sobre productos con faltantes" aria-expanded="false" aria-controls="ci-info-missing" data-ci-info>i</button><span class="ci-info-panel" id="ci-info-missing" role="note" hidden>Ordenado por unidades faltantes, de mayor a menor. El importe es el valor comercial no despachado, calculado por línea. Este análisis no es el ranking por venta solicitada.</span></span> <span class="ci-sub">Por unidades</span></h2>
                <div class="ci-bars">@php $maxF = max(1, (float)($topProductos->max('faltantes') ?? 0)); @endphp
                    @forelse($topProductos as $p)
                        <div class="ci-bar-row"><div title="{{ $p->nombre }}"><strong>{{ $p->nombre }}</strong><br><span class="ci-muted">SKU: {{ $p->sku }}</span></div><div class="ci-bar-track"><div class="ci-bar-fill" style="width:{{ min(100,((float)$p->faltantes/$maxF)*100) }}%"></div></div><strong class="ci-num">{{ number_format($p->faltantes,0) }}<br><small class="ci-money-loss">S/ {{ number_format($p->valor_no_despachado,2) }}</small></strong></div>
                    @empty<div class="ci-empty">Sin faltantes registrados.</div>@endforelse
                </div>
            </article>
        </section>

    @elseif($vista === 'clientes')
        @php
            $cTot = ['ped'=>(float)$resumenClientes->sum('pedidos'),'sol'=>(float)$resumenClientes->sum('solicitadas'),'des'=>(float)$resumenClientes->sum('despachadas'),'fal'=>(float)$resumenClientes->sum('faltantes'),'vs'=>(float)$resumenClientes->sum('venta_solicitada'),'vd'=>(float)$resumenClientes->sum('venta_despachada'),'nd'=>(float)$resumenClientes->sum('valor_no_despachado')];
            $cCump = $cTot['sol'] > 0 ? ($cTot['des'] / $cTot['sol']) * 100 : 0;
            $cFalt = $cTot['sol'] > 0 ? ($cTot['fal'] / $cTot['sol']) * 100 : 0;
            $cPerd = $cTot['vs'] > 0 ? ($cTot['nd'] / $cTot['vs']) * 100 : 0;
            $cN = max(1, $resumenClientes->count());
        @endphp
        @if($resumenClientes->isNotEmpty())
            @php
                $cTopVS = $resumenClientes->sortByDesc(fn($r) => (float)$r->venta_solicitada)->values();
                $cTop3VS = $cTot['vs'] > 0 ? ((float)$cTopVS->take(3)->sum('venta_solicitada') / $cTot['vs']) * 100 : 0;
                $cTop3Nombres = $cTopVS->take(3)->map(fn($r) => '<b>'.e($r->cliente).'</b>')->implode(', ');
                $cTopND = $resumenClientes->sortByDesc(fn($r) => (float)$r->valor_no_despachado)->first();
                $cProm = $cTot['vs'] / $cN;
                $cAtender = $resumenClientes->filter(fn($r) => (float)$r->venta_solicitada >= $cProm && (float)$r->valor_no_despachado > 0)->sortBy(fn($r) => (float)$r->atencion)->first();
            @endphp
            {!! $ciKpiRow([
                ['Clientes con pedidos', number_format($resumenClientes->count()), number_format($cTot['ped']).' pedidos en el período'],
                ['Venta solicitada', 'S/ '.number_format($cTot['vs'], 2), 'Promedio por cliente S/ '.number_format($cProm, 2)],
                ['Valor no despachado', 'S/ '.number_format($cTot['nd'], 2), 'Valor comercial pendiente'],
                ['Pérdida comercial', number_format($cPerd, 2).'%', 'Valor no despachado / solicitado'],
                ['Cumplimiento de despacho', number_format($cCump, 2).'%', number_format($cTot['des'], 0).' de '.number_format($cTot['sol'], 0).' uds'],
            ]) !!}
            {!! $ciInsightRow([
                ['', 'Concentración de cartera', $cTop3Nombres.' concentran el <b>'.number_format($cTop3VS, 1).'%</b> de la venta solicitada.'],
                ['warn', 'Mayor valor no despachado', '<b>'.e($cTopND->cliente ?? '—').'</b> acumula <b>S/ '.number_format((float)($cTopND->valor_no_despachado ?? 0), 2).'</b> ('.number_format($cTot['nd'] > 0 ? ((float)($cTopND->valor_no_despachado ?? 0) / $cTot['nd']) * 100 : 0, 1).'% del total).'],
                [$cAtender ? 'bad' : 'ok', 'Cliente a atender primero', $cAtender ? '<b>'.e($cAtender->cliente).'</b>: compra por encima del promedio (S/ '.number_format((float)$cAtender->venta_solicitada, 2).') pero solo recibe el <b>'.number_format((float)$cAtender->atencion, 2).'%</b> de lo solicitado.' : 'Ningún cliente de venta superior al promedio presenta faltantes.'],
            ]) !!}
        @endif
        <article class="ci-card">
            <h2>Clientes · {{ $tipoCliente ? str_replace('_',' ', $tipoCliente) : 'Todos los tipos' }} <span class="ci-info-wrap"><button type="button" class="ci-info-btn" aria-label="Información sobre resumen de clientes" aria-expanded="false" aria-controls="ci-info-clients" data-ci-info>i</button><span class="ci-info-panel" id="ci-info-clients" role="note" hidden>Pedidos distintos y totales de unidades por cliente. Cumplimiento = unidades despachadas / unidades solicitadas × 100. Valor comercial no despachado = suma del faltante por línea × precio unitario.</span></span> <span class="ci-sub">{{ number_format($resumenClientes->count()) }} clientes con pedidos en el período</span></h2>
            <p class="ci-foot" style="margin:0 0 10px">Seleccione un cliente para consultar su detalle de productos.</p>
            {!! $ciToolbar('ci-tbl-clientes', 'Buscar cliente...', 'resumen-clientes') !!}
            <div class="ci-table-wrap ci-table-wrap--scroll"><table class="ci-table ci-table--summary ci-sticky-first" id="ci-tbl-clientes" data-ci-sort>
                <thead><tr><th>Cliente</th><th class="ci-num">Pedidos</th><th class="ci-num">Unidades solicitadas</th><th class="ci-num">Unidades despachadas</th><th class="ci-num">Unidades faltantes</th><th class="ci-num">Precio unitario promedio (S/)</th><th class="ci-num">Valor de venta solicitada (S/)</th><th class="ci-num">Valor de venta despachada (S/)</th><th class="ci-num">Valor comercial no despachado (S/)</th><th class="ci-num">% Cumplimiento de despacho</th><th class="ci-num">% Unidades no despachadas</th><th class="ci-num">% Pérdida comercial</th><th class="ci-action-cell">Detalle</th></tr></thead><tbody>
                @forelse($resumenClientes as $r)
                    <tr><td><strong>{{ $r->cliente }}</strong></td><td class="ci-num">{{ number_format($r->pedidos) }}</td><td class="ci-num">{{ number_format($r->solicitadas,0) }}</td><td class="ci-num">{{ number_format($r->despachadas,0) }}</td><td class="ci-num">{{ number_format($r->faltantes,0) }}</td><td class="ci-num ci-money">S/ {{ number_format($r->precio_unitario_promedio,2) }}</td><td class="ci-num ci-money">S/ {{ number_format($r->venta_solicitada,2) }}<span class="ci-share">{{ $ciShare($r->venta_solicitada, $cTot['vs']) }}</span></td><td class="ci-num ci-money">S/ {{ number_format($r->venta_despachada,2) }}</td><td class="ci-num ci-money-loss">S/ {{ number_format($r->valor_no_despachado,2) }}<span class="ci-share">{{ $ciShare($r->valor_no_despachado, $cTot['nd']) }}</span></td><td class="ci-num">{!! $ciMeter($r->atencion) !!}{{ number_format($r->atencion,2) }}%</td><td class="ci-num">{{ number_format($r->unidades_no_despachadas_pct,2) }}%</td><td class="ci-num ci-money-loss{{ $ciHot($r->perdida_comercial_pct, $cPerd) }}">{{ number_format($r->perdida_comercial_pct,2) }}%</td><td class="ci-action-cell"><a class="ci-link" href="{{ route('commercial-intelligence.index', array_merge($clientParams, ['vista'=>'detalle','cliente_detalle'=>$r->client_id])) }}">Ver productos →</a></td></tr>
                @empty<tr><td colspan="13" class="ci-empty">No hay clientes para los filtros seleccionados.</td></tr>@endforelse
                </tbody>
                @if($resumenClientes->isNotEmpty())
                    <tfoot><tr><th>TOTAL</th><th class="ci-num">{{ number_format($cTot['ped']) }}</th>
                        <th class="ci-num">{{ number_format($cTot['sol'],0) }}</th><th class="ci-num">{{ number_format($cTot['des'],0) }}</th><th class="ci-num">{{ number_format($cTot['fal'],0) }}</th>
                        <th class="ci-num ci-money">S/ {{ number_format($cTot['sol']>0?$cTot['vs']/$cTot['sol']:0,2) }}</th>
                        <th class="ci-num ci-money">S/ {{ number_format($cTot['vs'],2) }}</th><th class="ci-num ci-money">S/ {{ number_format($cTot['vd'],2) }}</th><th class="ci-num ci-money-loss">S/ {{ number_format($cTot['nd'],2) }}</th>
                        <th class="ci-num">{{ number_format($cCump,2) }}%</th><th class="ci-num">{{ number_format($cFalt,2) }}%</th><th class="ci-num ci-money-loss">{{ number_format($cPerd,2) }}%</th><th></th>
                    </tr></tfoot>
                @endif
                </table></div>
        </article>

    @else
        <article class="ci-card">
            <a class="ci-back" href="{{ route('commercial-intelligence.index', $clientParams) }}">← Volver a todos los clientes</a>
            @if($clienteDetalle)
                <div class="ci-detail-head"><h2>Productos solicitados por {{ $clienteDetalle->nombre }} <span class="ci-info-wrap"><button type="button" class="ci-info-btn" aria-label="Información sobre detalle de productos del cliente" aria-expanded="false" aria-controls="ci-info-client-detail" data-ci-info>i</button><span class="ci-info-panel" id="ci-info-client-detail" role="note" hidden>Los importes se calculan por línea: solicitado × precio, despachado × precio y MAX(solicitado − despachado, 0) × precio. Cumplimiento = despachado / solicitado × 100.</span></span></h2><span class="ci-sub">Ordenados de mayor a menor por unidades solicitadas</span></div>
                @php
                    $kTot = ['sol'=>(float)$productosCliente->sum('solicitadas'),'des'=>(float)$productosCliente->sum('despachadas'),'vs'=>(float)$productosCliente->sum('venta_solicitada'),'nd'=>(float)$productosCliente->sum('valor_no_despachado')];
                    $kCump = $kTot['sol'] > 0 ? ($kTot['des'] / $kTot['sol']) * 100 : 0;
                    $kPerd = $kTot['vs'] > 0 ? ($kTot['nd'] / $kTot['vs']) * 100 : 0;
                    $kN = max(1, $productosCliente->count());
                @endphp
                @if($productosCliente->isNotEmpty())
                    @php
                        $kTopVS = $productosCliente->sortByDesc(fn($p) => (float)$p->venta_solicitada)->first();
                        $kTopND = $productosCliente->sortByDesc(fn($p) => (float)$p->valor_no_despachado)->first();
                        $kBajo = $productosCliente->filter(fn($p) => (float)$p->atencion < 80)->count();
                    @endphp
                    {!! $ciKpiRow([
                        ['Productos solicitados', number_format($productosCliente->count()), 'En el período seleccionado'],
                        ['Venta solicitada', 'S/ '.number_format($kTot['vs'], 2), 'Valor no despachado S/ '.number_format($kTot['nd'], 2)],
                        ['Pérdida comercial', number_format($kPerd, 2).'%', 'Valor no despachado / solicitado'],
                        ['Cumplimiento de despacho', number_format($kCump, 2).'%', number_format($kTot['des'], 0).' de '.number_format($kTot['sol'], 0).' uds'],
                        ['Productos bajo 80%', number_format($kBajo), number_format(($kBajo / $kN) * 100, 1).'% de sus productos'],
                    ]) !!}
                    {!! $ciInsightRow([
                        ['', 'Producto principal', '<b>'.e($kTopVS->producto ?? '—').'</b> representa el <b>'.number_format($kTot['vs'] > 0 ? ((float)($kTopVS->venta_solicitada ?? 0) / $kTot['vs']) * 100 : 0, 1).'%</b> de la venta solicitada a este cliente.'],
                        ['warn', 'Mayor valor no despachado', '<b>'.e($kTopND->producto ?? '—').'</b> deja <b>S/ '.number_format((float)($kTopND->valor_no_despachado ?? 0), 2).'</b> sin despachar ('.number_format($kTot['nd'] > 0 ? ((float)($kTopND->valor_no_despachado ?? 0) / $kTot['nd']) * 100 : 0, 1).'% del faltante del cliente).'],
                        [$kBajo > 0 ? 'bad' : 'ok', 'Cumplimiento bajo', $kBajo > 0 ? '<b>'.$kBajo.'</b> de '.$productosCliente->count().' productos tienen un cumplimiento menor al 80%.' : 'Todos los productos superan el 80% de cumplimiento.'],
                    ]) !!}
                @endif

                {!! $ciToolbar('ci-tbl-detalle', 'Buscar producto o SKU...', 'detalle-cliente-productos') !!}
                <div class="ci-table-wrap ci-table-wrap--scroll"><table class="ci-table ci-table--detail" id="ci-tbl-detalle" data-ci-sort><thead><tr><th>#</th><th>Producto</th><th>SKU</th><th class="ci-num">Pedidos</th><th class="ci-num">Unidades solicitadas</th><th class="ci-num">Unidades despachadas</th><th class="ci-num">Unidades faltantes</th><th class="ci-num">Precio unitario promedio (S/)</th><th class="ci-num">Valor de venta solicitada (S/)</th><th class="ci-num">Valor de venta despachada (S/)</th><th class="ci-num">Valor comercial no despachado (S/)</th><th class="ci-num">% Cumplimiento de despacho</th><th class="ci-num">% Unidades no despachadas</th><th class="ci-num">% Pérdida comercial</th></tr></thead><tbody>
                @forelse($productosCliente as $i=>$p)
                    <tr><td>{{ $i+1 }}</td><td><strong>{{ $p->producto }}</strong></td><td>{{ $p->sku }}</td><td class="ci-num">{{ number_format($p->pedidos) }}</td><td class="ci-num"><strong>{{ number_format($p->solicitadas,0) }}</strong></td><td class="ci-num">{{ number_format($p->despachadas,0) }}</td><td class="ci-num">{{ number_format($p->faltantes,0) }}</td><td class="ci-num ci-money">S/ {{ number_format($p->precio_unitario_promedio,2) }}</td><td class="ci-num ci-money">S/ {{ number_format($p->venta_solicitada,2) }}<span class="ci-share">{{ $ciShare($p->venta_solicitada, $kTot['vs']) }}</span></td><td class="ci-num ci-money">S/ {{ number_format($p->venta_despachada,2) }}</td><td class="ci-num ci-money-loss">S/ {{ number_format($p->valor_no_despachado,2) }}<span class="ci-share">{{ $ciShare($p->valor_no_despachado, $kTot['nd']) }}</span></td><td class="ci-num">{!! $ciMeter($p->atencion) !!}{{ number_format($p->atencion,2) }}%</td><td class="ci-num">{{ number_format($p->unidades_no_despachadas_pct,2) }}%</td><td class="ci-num ci-money-loss{{ $ciHot($p->perdida_comercial_pct, $kPerd) }}">{{ number_format($p->perdida_comercial_pct,2) }}%</td></tr>
                @empty<tr><td colspan="14" class="ci-empty">No hay productos registrados para este cliente en el período.</td></tr>@endforelse
                </tbody>
                @if($productosCliente->isNotEmpty())
                    @php $sumSolCli=(float)$productosCliente->sum('solicitadas'); $sumVentaSolCli=(float)$productosCliente->sum('venta_solicitada'); @endphp
                    <tfoot><tr><th colspan="4">TOTAL</th><th class="ci-num">{{ number_format($sumSolCli,0) }}</th>
                        <th class="ci-num">{{ number_format($productosCliente->sum('despachadas'),0) }}</th><th class="ci-num">{{ number_format($productosCliente->sum('faltantes'),0) }}</th>
                        <th class="ci-num ci-money">S/ {{ number_format($sumSolCli>0?$sumVentaSolCli/$sumSolCli:0,2) }}</th>
                        <th class="ci-num ci-money">S/ {{ number_format($sumVentaSolCli,2) }}</th>
                        <th class="ci-num ci-money">S/ {{ number_format($productosCliente->sum('venta_despachada'),2) }}</th>
                        <th class="ci-num ci-money-loss">S/ {{ number_format($productosCliente->sum('valor_no_despachado'),2) }}</th>
                        <th class="ci-num">{{ number_format($sumSolCli>0?($productosCliente->sum('despachadas')/$sumSolCli)*100:0,2) }}%</th>
                        <th class="ci-num">{{ number_format($sumSolCli>0?($productosCliente->sum('faltantes')/$sumSolCli)*100:0,2) }}%</th>
                        <th class="ci-num">{{ number_format($sumVentaSolCli>0?($productosCliente->sum('valor_no_despachado')/$sumVentaSolCli)*100:0,2) }}%</th>
                    </tr></tfoot>
                @endif
                </table></div>
            @else
                <div class="ci-empty">No se encontró el cliente solicitado dentro del tipo y período seleccionados. Vuelva al listado y selecciónelo nuevamente.</div>
            @endif
        </article>
    @endif
</div>

<script>
document.addEventListener('click',function(e){
 const b=e.target.closest('[data-ci-info]');
 document.querySelectorAll('.ci-info-wrap').forEach(w=>{
  const x=w.querySelector('[data-ci-info]'),p=w.querySelector('.ci-info-panel');
  if(!x||!p)return;
  if(b&&w.contains(b)){const open=p.hidden;document.querySelectorAll('.ci-info-panel').forEach(y=>y.hidden=true);document.querySelectorAll('[data-ci-info]').forEach(y=>y.setAttribute('aria-expanded','false'));p.hidden=!open;x.setAttribute('aria-expanded',open?'true':'false');}
  else if(!w.contains(e.target)){p.hidden=true;x.setAttribute('aria-expanded','false');}
 });
});
document.addEventListener('keydown',e=>{if(e.key==='Escape'){document.querySelectorAll('.ci-info-panel').forEach(p=>p.hidden=true);document.querySelectorAll('[data-ci-info]').forEach(b=>b.setAttribute('aria-expanded','false'));}});
</script>


<script>
(function(){
 var NUMRE=/^[\sS\/%\-+\d.,]+$/;
 function cellVal(c){var x=c.cloneNode(true);x.querySelectorAll('.ci-share,.ci-meter,.ci-abc').forEach(function(n){n.remove();});return x.textContent.replace(/\s+/g,' ').trim();}
 function toNum(s){var m=String(s).replace(/,/g,'').match(/-?\d+(\.\d+)?/);return m?parseFloat(m[0]):null;}
 function bodyRows(tb){return Array.prototype.slice.call(tb.tBodies[0].rows).filter(function(r){return !r.querySelector('.ci-empty');});}

 document.querySelectorAll('table[data-ci-sort]').forEach(function(tb){
  var ths=tb.tHead.rows[0].cells;
  Array.prototype.forEach.call(ths,function(th,idx){
   if(th.classList.contains('ci-action-cell'))return;
   th.setAttribute('title','Clic para ordenar');
   th.addEventListener('click',function(){
    var dir=th.classList.contains('is-asc')?'desc':'asc';
    Array.prototype.forEach.call(ths,function(x){x.classList.remove('is-asc','is-desc');});
    th.classList.add(dir==='asc'?'is-asc':'is-desc');
    var rows=bodyRows(tb);
    var vals=rows.map(function(r){var c=r.cells[idx];if(!c)return '';return c.hasAttribute('data-v')?c.getAttribute('data-v'):cellVal(c);});
    var numeric=vals.every(function(v){return v===''||NUMRE.test(v);});
    var items=rows.map(function(r,i){return {r:r,v:numeric?toNum(vals[i]):vals[i].toLowerCase()};});
    items.sort(function(a,b){
     if(numeric){var av=a.v===null?-Infinity:a.v,bv=b.v===null?-Infinity:b.v;return dir==='asc'?av-bv:bv-av;}
     return dir==='asc'?a.v.localeCompare(b.v):b.v.localeCompare(a.v);
    });
    var body=tb.tBodies[0];
    items.forEach(function(it){body.appendChild(it.r);});
   });
  });
 });

 document.querySelectorAll('[data-ci-filter]').forEach(function(inp){
  var id=inp.getAttribute('data-ci-filter'),tb=document.getElementById(id);
  var cnt=document.querySelector('[data-ci-count="'+id+'"]');
  if(!tb)return;
  function apply(){
   var q=inp.value.trim().toLowerCase(),rows=bodyRows(tb),shown=0;
   rows.forEach(function(r){var ok=!q||r.textContent.toLowerCase().indexOf(q)>-1;r.style.display=ok?'':'none';if(ok)shown++;});
   if(cnt)cnt.textContent=shown+' de '+rows.length+' filas';
  }
  inp.addEventListener('input',apply);apply();
 });

 document.querySelectorAll('[data-ci-export]').forEach(function(btn){
  btn.addEventListener('click',function(){
   var tb=document.getElementById(btn.getAttribute('data-ci-export'));if(!tb)return;
   var head=[],skip=[];
   Array.prototype.forEach.call(tb.tHead.rows[0].cells,function(th,i){if(th.classList.contains('ci-action-cell')){skip.push(i);return;}head.push(th.textContent.trim());});
   var q=function(v){return '"'+String(v).replace(/"/g,'""')+'"';};
   var lines=[head.map(q).join(',')];
   bodyRows(tb).forEach(function(r){
    if(r.style.display==='none')return;
    var out=[];
    Array.prototype.forEach.call(r.cells,function(c,i){
     if(skip.indexOf(i)>-1)return;
     var v=cellVal(c);
     if(c.classList.contains('ci-num')&&v!==''&&NUMRE.test(v)&&toNum(v)!==null){out.push(toNum(v));}else{out.push(q(v));}
    });
    lines.push(out.join(','));
   });
   var blob=new Blob(['\ufeff'+lines.join('\r\n')],{type:'text/csv;charset=utf-8;'});
   var a=document.createElement('a');
   a.href=URL.createObjectURL(blob);
   a.download=(btn.getAttribute('data-ci-file')||'tabla')+'-'+new Date().toISOString().slice(0,10)+'.csv';
   document.body.appendChild(a);a.click();
   setTimeout(function(){URL.revokeObjectURL(a.href);a.remove();},0);
  });
 });
})();
</script>

<script>
(function(){
 document.addEventListener('click',function(e){
  document.querySelectorAll('[data-ci-export-menu][open]').forEach(function(d){if(!d.contains(e.target))d.removeAttribute('open');});
 });
 document.addEventListener('keydown',function(e){
  if(e.key==='Escape')document.querySelectorAll('[data-ci-export-menu][open]').forEach(function(d){d.removeAttribute('open');});
 });
})();
</script>

<script>
(function(){
 const modal=document.getElementById('ci-ai-modal');
 if(!modal)return;
 const form=document.getElementById('ci-ai-form');
 const mode=document.getElementById('ci-ai-mode');
 const target=document.getElementById('ci-ai-target');
 const datalist=document.getElementById('ci-ai-targets');
 const status=document.getElementById('ci-ai-status');
 const result=document.getElementById('ci-ai-result');
 const report=document.getElementById('ci-ai-report');
 const sources=document.getElementById('ci-ai-sources');
 const submit=document.getElementById('ci-ai-submit');
 function open(){modal.classList.add('is-open');modal.setAttribute('aria-hidden','false');target.focus();}
 function close(){modal.classList.remove('is-open');modal.setAttribute('aria-hidden','true');}
 document.getElementById('ci-ai-open').addEventListener('click',open);
 document.getElementById('ci-ai-close').addEventListener('click',close);
 document.getElementById('ci-ai-cancel').addEventListener('click',close);
 document.getElementById('ci-ai-print').addEventListener('click',()=>{document.body.classList.add('ci-ai-printing');window.print();setTimeout(()=>document.body.classList.remove('ci-ai-printing'),500);});
 window.addEventListener('afterprint',()=>document.body.classList.remove('ci-ai-printing'));
 let lastAnalysis=null;
 const downloadPdf=document.getElementById('ci-ai-download-pdf');
 downloadPdf.addEventListener('click',async()=>{
  if(!lastAnalysis){status.className='ci-ai-status is-visible error';status.textContent='Primero debes generar un análisis.';return;}
  downloadPdf.disabled=true;downloadPdf.textContent='Preparando PDF…';
  try{
   const response=await fetch(@json(route('commercial-intelligence.ai.pdf')),{method:'POST',headers:{'X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]')?.content||'','Accept':'application/pdf','Content-Type':'application/json'},body:JSON.stringify(lastAnalysis)});
   if(!response.ok){let message='No se pudo generar el PDF.';try{const err=await response.json();message=err.message||message;}catch(e){}throw new Error(message);}
   const blob=await response.blob();const url=URL.createObjectURL(blob);const a=document.createElement('a');a.href=url;a.download='Fano-Informe-'+(lastAnalysis.target||'Comercial').replace(/[^a-z0-9_-]+/gi,'-')+'.pdf';document.body.appendChild(a);a.click();a.remove();setTimeout(()=>URL.revokeObjectURL(url),1500);
  }catch(err){status.className='ci-ai-status is-visible error';status.textContent=err.message||'Error al generar el PDF.';}
  finally{downloadPdf.disabled=false;downloadPdf.textContent='Descargar informe PDF';}
 });
 modal.addEventListener('click',e=>{if(e.target===modal)close();});
 document.addEventListener('keydown',e=>{if(e.key==='Escape'&&modal.classList.contains('is-open'))close();});
 mode.addEventListener('change',()=>{const cat=mode.value==='categoria';target.value='';target.placeholder=cat?'Seleccione o escriba una categoría':'Nombre del producto o SKU';target.setAttribute('list',cat?'ci-ai-categories':'ci-ai-targets');});
 function escHtml(s){return String(s).replace(/[&<>"]/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c];});}
 function inlineMd(s){
  let x=escHtml(s);
  x=x.replace(/\[([^\]]+)\]\((https?:\/\/[^\s)]+)\)/g,'<a href="$2" target="_blank" rel="noopener noreferrer">$1</a>');
  x=x.replace(/(^|[\s(])(https?:\/\/[^\s<]+)/g,'$1<a href="$2" target="_blank" rel="noopener noreferrer">$2</a>');
  x=x.replace(/\*\*(.+?)\*\*/g,'<strong>$1</strong>').replace(/\*(.+?)\*/g,'<em>$1</em>').replace(/`([^`]+)`/g,'<code>$1</code>');
  return x;
 }
 function renderMarkdown(md){
  const lines=String(md||'').replace(/\r/g,'').split('\n');let html='',inList=false,listType='',inTable=false,tableRows=[];
  const closeList=()=>{if(inList){html+=listType==='ol'?'</ol>':'</ul>';inList=false;listType='';}};
  const flushTable=()=>{if(!inTable)return;const rows=tableRows.filter(r=>!/^\s*\|?\s*:?-{3,}/.test(r));if(rows.length){html+='<div class="ci-ai-table-wrap"><table>';rows.forEach((row,i)=>{const cells=row.trim().replace(/^\|/,'').replace(/\|$/,'').split('|').map(c=>c.trim());html+='<tr>'+cells.map(c=>i===0?'<th>'+inlineMd(c)+'</th>':'<td>'+inlineMd(c)+'</td>').join('')+'</tr>';});html+='</table></div>';}inTable=false;tableRows=[];};
  lines.forEach(raw=>{const line=raw.trim();if(!line){closeList();flushTable();return;}
   if(line.startsWith('|')&&line.includes('|')){closeList();inTable=true;tableRows.push(line);return;}else flushTable();
   let m;if((m=line.match(/^###\s+(.+)/))){closeList();html+='<h3>'+inlineMd(m[1])+'</h3>';return;}
   if((m=line.match(/^##\s+(.+)/))){closeList();html+='<h2>'+inlineMd(m[1])+'</h2>';return;}
   if((m=line.match(/^#\s+(.+)/))){closeList();html+='<h2>'+inlineMd(m[1])+'</h2>';return;}
   if(/^[-*]\s+/.test(line)||/^\d+[.)]\s+/.test(line)){const ordered=/^\d/.test(line),type=ordered?'ol':'ul';if(!inList||listType!==type){closeList();html+=ordered?'<ol>':'<ul>';inList=true;listType=type;}html+='<li>'+inlineMd(line.replace(/^([-*]|\d+[.)])\s+/,''))+'</li>';return;}
   closeList();if(/^---+$/.test(line)){html+='<hr>';return;}html+='<p>'+inlineMd(line)+'</p>';
  });closeList();flushTable();return html;
 }
 form.addEventListener('submit',async e=>{
  e.preventDefault();status.className='ci-ai-status is-visible';status.innerHTML='<div class="ci-ai-loading-panel"><img src="{{ asset('images/fano-analizando.png') }}?v=20261206" alt="Fano analizando" width="92" height="92" loading="eager" decoding="async" onerror="this.style.display='none'"><div><div class="ci-ai-loading-copy"><span class="ci-ai-loading"></span>Fano está analizando…</div><div>Preparando indicadores y comparando precios del mercado peruano. Esto puede tardar un poco.</div></div></div>';
  result.classList.remove('is-visible');report.innerHTML='';sources.innerHTML='';submit.disabled=true;submit.textContent='Analizando…';
  try{
   const response=await fetch(@json(route('commercial-intelligence.ai')), {method:'POST',headers:{'X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]')?.content||'','Accept':'application/json','Content-Type':'application/json'},body:JSON.stringify(Object.fromEntries(new FormData(form).entries()))});
   const data=await response.json();
   if(!response.ok){const msg=data.message||Object.values(data.errors||{}).flat().join(' ')||'No se pudo generar el análisis.';throw new Error(msg);}
   lastAnalysis={report:data.report||'',sources:data.sources||[],target:data.target||'',period:data.period||'',internal:data.internal||{},mode:data.mode||mode.value};
   report.innerHTML=renderMarkdown(data.report||'No se recibió el informe.');
   if((data.sources||[]).length){const title=document.createElement('strong');title.textContent='Fuentes consultadas';sources.appendChild(title);data.sources.forEach(src=>{const a=document.createElement('a');a.href=src.url;a.target='_blank';a.rel='noopener noreferrer';a.textContent=src.title||src.url;sources.appendChild(a);});}
   status.className='ci-ai-status is-visible';status.textContent='Análisis generado para '+data.target+'. Verifica las fuentes y la fecha de consulta antes de tomar decisiones.';result.classList.add('is-visible');
  }catch(err){status.className='ci-ai-status is-visible error';status.textContent=err.message||'Ocurrió un error al generar el análisis.';}
  finally{submit.disabled=false;submit.textContent='Generar análisis';}
 });
})();
</script>

@endsection
