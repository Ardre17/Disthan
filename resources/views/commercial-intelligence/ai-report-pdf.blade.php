<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Informe Fano - {{ $target }}</title>
<style>
@page { margin: 26mm 17mm 20mm 17mm; }
* { box-sizing: border-box; }
body { font-family: DejaVu Sans, sans-serif; color:#243447; font-size:9px; line-height:1.48; }
.header { position: fixed; top:-20mm; left:0; right:0; height:16mm; border-bottom:2px solid #d5a33a; padding-bottom:4mm; }
.brand { width:100%; border-collapse:collapse; }
.brand td { vertical-align:middle; }
.logo { max-width:42mm; max-height:15mm; }
.brand-right { text-align:right; color:#15365b; font-size:8px; font-weight:bold; letter-spacing:.7px; }
.footer { position: fixed; bottom:-13mm; left:0; right:0; border-top:1px solid #d9e2ec; padding-top:3mm; color:#64748b; font-size:7px; }
.footer .right { float:right; }
.kicker { color:#168a83; font-size:8px; font-weight:bold; letter-spacing:1px; text-transform:uppercase; }
h1 { color:#15365b; font-size:21px; line-height:1.2; margin:3mm 0 1mm; }
.subtitle { color:#64748b; font-size:9px; margin-bottom:5mm; }
.hero { background:#edf4fa; border:1px solid #d9e2ec; border-left:4px solid #2376b7; padding:4mm; margin:4mm 0 5mm; }
.hero table { width:100%; border-collapse:collapse; }
.hero img { max-width:29mm; max-height:30mm; }
.hero-title { color:#15365b; font-size:11px; font-weight:bold; }
.hero-copy { color:#475569; font-size:8px; }
.kpis { width:100%; border-collapse:separate; border-spacing:2mm; margin:2mm 0 5mm; }
.kpis td { width:25%; background:#f2f6fa; border:1px solid #d9e2ec; padding:3mm; vertical-align:top; }
.kpi-label { color:#64748b; font-size:7px; font-weight:bold; text-transform:uppercase; }
.kpi-value { color:#15365b; font-size:16px; font-weight:bold; margin-top:1mm; }
.kpi-note { color:#64748b; font-size:6.5px; }
h2 { color:#15365b; font-size:12px; margin:6mm 0 2mm; padding-bottom:1.5mm; border-bottom:1px solid #d9e2ec; }
h3 { color:#2376b7; font-size:10px; margin:4mm 0 1.5mm; }
p { margin:1.5mm 0 2mm; }
ul,ol { margin:1mm 0 3mm; padding-left:5mm; }
li { margin-bottom:1mm; }
table { border-collapse:collapse; width:100%; margin:2mm 0 4mm; }
th { background:#15365b; color:#fff; text-align:left; padding:2.2mm; font-size:7.5px; }
td { border:1px solid #d9e2ec; padding:2mm; vertical-align:top; font-size:7.5px; }
tr:nth-child(even) td { background:#f7f9fc; }
a { color:#1769aa; text-decoration:none; }
blockquote { margin:2mm 0; padding:3mm; background:#fbf5e7; border-left:3px solid #d5a33a; }
hr { border:0; border-top:1px solid #d9e2ec; margin:3mm 0; }
.chart-box { border:1px solid #d9e2ec; border-radius:3px; padding:4mm; margin:3mm 0 5mm; }
.chart-title { color:#15365b; font-weight:bold; font-size:9px; margin-bottom:3mm; }
.bar-row { width:100%; margin:2mm 0; }
.bar-label { width:34mm; font-size:7px; color:#334155; }
.bar-track { background:#edf2f7; height:5mm; }
.bar-fill { background:#2376b7; height:5mm; }
.bar-price { width:20mm; text-align:right; font-size:7px; font-weight:bold; color:#15365b; }
.note { background:#f2f6fa; padding:3mm; color:#475569; font-size:7px; margin-top:3mm; }
.sources { font-size:7px; }
.sources li { word-wrap:break-word; }
.small { color:#64748b; font-size:7px; }
</style>
</head>
<body>
<div class="header"><table class="brand"><tr><td>@if($logoData)<img class="logo" src="{{ $logoData }}">@else<strong style="color:#15365b">VALLE FÉRTIL</strong>@endif</td><td class="brand-right">DISTAN ERP<br>INTELIGENCIA COMERCIAL</td></tr></table></div>
<div class="footer">VALLE FÉRTIL SAC · DISTAN ERP · Informe confidencial de uso interno <span class="right">Generado {{ $generatedAt }} · Página <span class="page"></span></span></div>
<div class="kicker">Fano · Asistente de Inteligencia Comercial</div>
<h1>{{ $target }}</h1>
<div class="subtitle">Informe ejecutivo · Mercado peruano · Período: {{ $period }}</div>
<div class="hero"><table><tr><td style="width:31mm">@if($fanoData)<img src="{{ $fanoData }}">@endif</td><td><div class="hero-title">Análisis preparado por Fano</div><div class="hero-copy">Diagnóstico comercial, indicadores internos de DISTAN, referencias de mercado, oportunidades y recomendaciones para la toma de decisiones gerenciales.</div></td></tr></table></div>
@if(!empty($internal['indicadores']))
@php($k = $internal['indicadores'])
<table class="kpis">
<tr>
<td><div class="kpi-label">Pedidos</div><div class="kpi-value">{{ number_format((float)($k['pedidos'] ?? 0)) }}</div><div class="kpi-note">En el período</div></td>
<td><div class="kpi-label">Clientes</div><div class="kpi-value">{{ number_format((float)($k['clientes_compradores'] ?? 0)) }}</div><div class="kpi-note">Compradores</div></td>
<td><div class="kpi-label">Solicitadas</div><div class="kpi-value">{{ number_format((float)($k['unidades_solicitadas'] ?? 0),0) }}</div><div class="kpi-note">Unidades</div></td>
<td><div class="kpi-label">Despachadas</div><div class="kpi-value">{{ number_format((float)($k['unidades_despachadas'] ?? 0),0) }}</div><div class="kpi-note">{{ number_format((float)($k['cumplimiento_pct'] ?? 0),2) }}% cumplimiento</div></td>
</tr></table>
@endif
<h2>1. Diagnóstico y análisis ejecutivo</h2>
<div class="report-content">{!! $reportHtml !!}</div>
@if(count($prices))
<h2>2. Comparación visual de precios publicados</h2>
<div class="chart-box"><div class="chart-title">Precios encontrados en el benchmark del informe</div>
@php($maxPrice = max(array_column($prices, 'price')))
@foreach($prices as $item)
<table class="bar-row"><tr><td class="bar-label">{{ $item['label'] }}</td><td class="bar-track"><div class="bar-fill" style="width:{{ max(2, ($item['price'] / max($maxPrice, 0.01)) * 100) }}%"></div></td><td class="bar-price">S/ {{ number_format($item['price'],2) }}</td></tr></table>
@endforeach
<div class="small">El gráfico utiliza exclusivamente filas del benchmark que contienen un precio numérico publicado. La comparabilidad depende de presentación, gramaje y unidad indicados en la tabla.</div>
</div>
@else
<h2>2. Comparación visual de precios publicados</h2>
<div class="note">El informe no contiene filas de benchmark con precios numéricos extraíbles. No se dibuja un gráfico para evitar representar precios no verificados.</div>
@endif
@if(!empty($sources))
<h2>3. Fuentes consultadas</h2>
<ol class="sources">@foreach($sources as $source)<li><a href="{{ $source['url'] }}">{{ $source['title'] ?? $source['url'] }}</a><br><span class="small">{{ $source['url'] }}</span></li>@endforeach</ol>
@endif
<div class="note"><strong>Alcance y cautela:</strong> los indicadores internos proceden de DISTAN y los precios externos del benchmark generado en este análisis. El precio promedio ponderado de DISTAN corresponde al precio registrado en pedidos; no representa por sí mismo costo de fabricación. Los precios retail solo deben compararse cuando producto, presentación y unidad sean equivalentes.</div>
<script type="text/php">if (isset($pdf)) { $font = $fontMetrics->get_font("DejaVu Sans", "normal"); $pdf->page_text(520, 820, "{PAGE_NUM} / {PAGE_COUNT}", $font, 7, array(0.39,0.45,0.55)); }</script>
</body></html>