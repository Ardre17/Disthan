<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Informe ejecutivo - {{ $target }}</title>
<style>
@page { margin: 25mm 17mm 19mm 17mm; }
* { box-sizing: border-box; }
body { font-family: DejaVu Sans, sans-serif; color:#263445; font-size:9px; line-height:1.55; }
.header { position: fixed; top:-19mm; left:0; right:0; height:15mm; border-bottom:2px solid #c49a42; padding-bottom:3mm; }
.brand { width:100%; border-collapse:collapse; }
.brand td { vertical-align:middle; border:0; padding:0; }
.brand-name { color:#17365b; font-size:15px; font-weight:bold; letter-spacing:.5px; }
.brand-sub { color:#64748b; font-size:7px; letter-spacing:1px; margin-top:1mm; }
.brand-right { text-align:right; color:#17365b; font-size:8px; font-weight:bold; letter-spacing:.5px; }
.footer { position: fixed; bottom:-12mm; left:0; right:0; border-top:1px solid #d9e2ec; padding-top:3mm; color:#64748b; font-size:7px; }
.footer .right { float:right; }
.kicker { color:#147d78; font-size:8px; font-weight:bold; letter-spacing:1px; text-transform:uppercase; }
h1 { color:#17365b; font-size:21px; line-height:1.2; margin:3mm 0 1mm; }
.subtitle { color:#64748b; font-size:9px; margin-bottom:5mm; }
.intro { border-left:4px solid #c49a42; background:#f4f7fa; padding:4mm; margin:4mm 0 5mm; }
.intro-title { color:#17365b; font-size:11px; font-weight:bold; margin-bottom:1mm; }
.intro-copy { color:#526174; font-size:8px; }
.kpis { width:100%; border-collapse:separate; border-spacing:2mm; margin:2mm 0 5mm; }
.kpis td { width:25%; background:#f3f6f9; border:1px solid #dce4ec; padding:3mm; vertical-align:top; }
.kpi-label { color:#64748b; font-size:7px; font-weight:bold; text-transform:uppercase; }
.kpi-value { color:#17365b; font-size:15px; font-weight:bold; margin-top:1mm; }
.kpi-note { color:#64748b; font-size:6.5px; }
h2 { color:#17365b; font-size:12px; margin:6mm 0 2mm; padding-bottom:1.5mm; border-bottom:1px solid #d9e2ec; page-break-after:avoid; }
h3 { color:#2376a8; font-size:10px; margin:4mm 0 1.5mm; page-break-after:avoid; }
p { margin:1.5mm 0 2mm; }
ul,ol { margin:1mm 0 3mm; padding-left:5mm; }
li { margin-bottom:1mm; }
table { border-collapse:collapse; width:100%; margin:2mm 0 4mm; }
th { background:#17365b; color:#fff; text-align:left; padding:2.2mm; font-size:7.5px; }
td { border:1px solid #dce4ec; padding:2mm; vertical-align:top; font-size:7.5px; }
tr:nth-child(even) td { background:#f7f9fb; }
a { color:#1769aa; text-decoration:none; word-wrap:break-word; }
blockquote { margin:2mm 0; padding:3mm; background:#fbf7ed; border-left:3px solid #c49a42; }
hr { border:0; border-top:1px solid #d9e2ec; margin:3mm 0; }
.note { background:#f3f6f9; border:1px solid #dce4ec; padding:3mm; color:#526174; font-size:7px; margin-top:4mm; }
.sources { font-size:7px; }
.sources li { word-wrap:break-word; margin-bottom:2mm; }
.small { color:#64748b; font-size:7px; }
.report-content img { display:none !important; }
</style>
</head>
<body>
<div class="header">
  <table class="brand"><tr>
    <td><div class="brand-name">VALLE FÉRTIL</div><div class="brand-sub">SOLUCIONES ALIMENTARIAS</div></td>
    <td class="brand-right">DISTAN ERP<br>INTELIGENCIA COMERCIAL</td>
  </tr></table>
</div>
<div class="footer">VALLE FÉRTIL SAC · DISTAN ERP · Informe confidencial de uso interno <span class="right">Generado {{ $generatedAt }}</span></div>

<div class="kicker">Fano · Asistente de Inteligencia Comercial</div>
<h1>{{ $target }}</h1>
<div class="subtitle">Informe ejecutivo · Mercado peruano · Período: {{ $period }}</div>

<div class="intro">
  <div class="intro-title">Análisis ejecutivo</div>
  <div class="intro-copy">Informe preparado a partir de los indicadores internos de DISTAN y la investigación de mercado recopilada durante este análisis. Las conclusiones distinguen datos confirmados, hipótesis y recomendaciones.</div>
</div>

@if(!empty($internal['indicadores']))
@php($k = $internal['indicadores'])
<table class="kpis"><tr>
  <td><div class="kpi-label">Pedidos</div><div class="kpi-value">{{ number_format((float)($k['pedidos'] ?? 0)) }}</div><div class="kpi-note">En el período</div></td>
  <td><div class="kpi-label">Clientes</div><div class="kpi-value">{{ number_format((float)($k['clientes_compradores'] ?? 0)) }}</div><div class="kpi-note">Compradores</div></td>
  <td><div class="kpi-label">Unidades solicitadas</div><div class="kpi-value">{{ number_format((float)($k['unidades_solicitadas'] ?? 0),0) }}</div><div class="kpi-note">Unidades</div></td>
  <td><div class="kpi-label">Cumplimiento</div><div class="kpi-value">{{ number_format((float)($k['cumplimiento_pct'] ?? 0),1) }}%</div><div class="kpi-note">{{ number_format((float)($k['unidades_despachadas'] ?? 0),0) }} despachadas</div></td>
</tr></table>
@endif

<h2>1. Diagnóstico y análisis ejecutivo</h2>
<div class="report-content">{!! $reportHtml !!}</div>

@if(!empty($sources))
<h2>2. Fuentes consultadas</h2>
<ol class="sources">
@foreach($sources as $source)
<li><strong>{{ $source['title'] ?? $source['url'] }}</strong><br><a href="{{ $source['url'] }}">{{ $source['url'] }}</a></li>
@endforeach
</ol>
@endif

<div class="note"><strong>Alcance y cautela:</strong> los indicadores internos proceden de DISTAN y los precios externos corresponden a las referencias recopiladas durante este análisis. El precio promedio ponderado de DISTAN corresponde al precio registrado en pedidos; no representa por sí mismo costo de fabricación. Los precios de otras cadenas solo deben compararse cuando producto, presentación y unidad sean equivalentes. El valor no despachado no equivale automáticamente a pérdida definitiva.</div>
</body>
</html>
