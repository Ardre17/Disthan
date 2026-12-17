@extends('layouts.app')
@section('content')
<style>
.dg-page{--green:#17633e;--green2:#e9f4ed;--ink:#182638;--muted:#718096;--line:#e5ebf1;background:#f3f6fa;min-height:100vh;padding:24px;color:var(--ink);font-family:Segoe UI,Arial,sans-serif}
.dg-page *{box-sizing:border-box}.dg-wrap{max-width:1440px;margin:0 auto}.dg-top{display:flex;justify-content:space-between;align-items:flex-start;gap:18px;flex-wrap:wrap;background:linear-gradient(120deg,#fff 0%,#f9fcfa 100%);border:1px solid var(--line);border-radius:16px;padding:22px 24px;margin-bottom:16px;box-shadow:0 4px 16px rgba(20,40,60,.035)}
.dg-kicker{font-size:10px;font-weight:800;letter-spacing:.1em;color:var(--green);text-transform:uppercase}.dg-number{font-size:25px;line-height:1.2;font-weight:800;margin:7px 0;color:var(--ink);letter-spacing:-.03em}.dg-meta{display:flex;gap:9px;flex-wrap:wrap;color:var(--muted);font-size:12px}.dg-pill{display:inline-flex;align-items:center;padding:6px 10px;border-radius:30px;background:#eef2f6;color:#475569;font-size:10px;font-weight:800;letter-spacing:.04em}.dg-pill.ok{background:var(--green2);color:var(--green)}.dg-pill.draft{background:#fff5df;color:#946200}.dg-actions{display:flex;gap:8px;flex-wrap:wrap;align-items:center}.dg-btn{display:inline-flex;align-items:center;justify-content:center;gap:7px;padding:10px 14px;border-radius:9px;text-decoration:none;border:1px solid transparent;font-size:12px;font-weight:750;cursor:pointer}.dg-btn.light{background:#fff;border-color:var(--line);color:#34445a}.dg-btn.primary{background:var(--green);color:#fff}.dg-btn:hover{filter:brightness(.97)}.dg-alert{padding:12px 15px;border-radius:10px;margin-bottom:14px;font-size:12px}.dg-success{background:#e9f6ee;color:#17633e;border:1px solid #cce8d6}.dg-error{background:#fff0ef;color:#a52a25;border:1px solid #f3d0cd}.dg-info{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;margin-bottom:16px}.dg-info-card{background:#fff;border:1px solid var(--line);border-radius:13px;padding:16px 18px;min-width:0}.dg-label{font-size:10px;text-transform:uppercase;letter-spacing:.06em;font-weight:800;color:var(--muted);margin-bottom:7px}.dg-value{font-size:13px;font-weight:650;color:#27384b;overflow-wrap:anywhere}.dg-card{background:#fff;border:1px solid var(--line);border-radius:14px;overflow:hidden;box-shadow:0 3px 12px rgba(20,40,60,.025)}.dg-card-head{padding:17px 20px;border-bottom:1px solid #edf1f5;display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap}.dg-card-head h2{margin:0;font-size:14px;font-weight:800}.dg-card-head p{margin:4px 0 0;color:var(--muted);font-size:11px}.dg-table-wrap{overflow-x:auto}.dg-table{width:100%;border-collapse:collapse;min-width:850px;font-size:12px}.dg-table th{background:#f7f9fb;color:#66758a;text-align:left;padding:12px 14px;font-size:10px;text-transform:uppercase;letter-spacing:.05em;white-space:nowrap}.dg-table td{padding:14px;border-top:1px solid #edf1f5;color:#34445a;vertical-align:middle}.dg-table tbody tr:hover{background:#fbfdfc}.dg-sku{font-weight:800;color:#26384c}.dg-product{font-weight:700;color:#1f3044}.dg-sub{font-size:10px;color:var(--muted);margin-top:4px}.dg-type{display:inline-block;background:#edf3f8;color:#456078;padding:5px 8px;border-radius:6px;font-size:10px;font-weight:800}.dg-lot{font-weight:750;color:#27384b}.dg-date{font-variant-numeric:tabular-nums;color:#536477}.dg-num{text-align:right;font-variant-numeric:tabular-nums;white-space:nowrap}.dg-balance{font-weight:800;color:var(--green)}.dg-footer{padding:14px 18px;border-top:1px solid #edf1f5;color:var(--muted);font-size:11px}
@media(max-width:800px){.dg-page{padding:12px}.dg-top{padding:17px}.dg-number{font-size:21px}.dg-info{grid-template-columns:1fr 1fr}.dg-info-card:last-child{grid-column:1/-1}}
@media(max-width:480px){.dg-info{grid-template-columns:1fr}.dg-info-card:last-child{grid-column:auto}.dg-actions{width:100%}.dg-btn{flex:1}}
</style>
<div class="dg-page"><div class="dg-wrap">
    @if(session('success'))<div class="dg-alert dg-success">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="dg-alert dg-error">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
    <header class="dg-top">
        <div>
            <div class="dg-kicker">Logística / Almacenes / Dalsa</div>
            <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin-top:7px">
                <span class="dg-pill {{ $guide->estado==='CONFIRMADA'?'ok':'draft' }}">{{ $guide->estado }}</span>
                <span class="dg-pill">{{ $guide->tipo }}</span>
            </div>
            <h1 class="dg-number">{{ $guide->numero }}</h1>
            <div class="dg-meta"><span>Fecha: {{ $guide->fecha->format('d/m/Y') }}</span><span>•</span><span>{{ $guide->details->count() }} líneas de producto</span></div>
        </div>
        <div class="dg-actions">
            <a class="dg-btn light" href="{{ route('dalsa.guides.index') }}">← Volver</a>
            <a class="dg-btn light" target="_blank" href="{{ route('dalsa.guides.print',$guide) }}">Imprimir</a>
            @if($guide->estado==='BORRADOR')
                <form method="POST" action="{{ route('dalsa.guides.confirm',$guide) }}" onsubmit="return confirm('¿Confirmar y aplicar al inventario?')">@csrf<button class="dg-btn primary" type="submit">✓ Confirmar guía</button></form>
            @endif
        </div>
    </header>
    <section class="dg-info">
        <div class="dg-info-card"><div class="dg-label">Descripción / referencia</div><div class="dg-value">{{ $guide->descripcion ?: '—' }}</div></div>
        <div class="dg-info-card"><div class="dg-label">Destino</div><div class="dg-value">{{ $guide->destino ?: '—' }}</div></div>
        <div class="dg-info-card"><div class="dg-label">Observaciones</div><div class="dg-value">{{ $guide->observaciones ?: '—' }}</div></div>
    </section>
    <section class="dg-card">
        <div class="dg-card-head"><div><h2>Detalle de productos</h2><p>Detalle por clasificación, lote y fecha de vencimiento.</p></div><span class="dg-pill">{{ $guide->details->count() }} registros</span></div>
        <div class="dg-table-wrap"><table class="dg-table">
            <thead><tr><th>SKU</th><th>Producto</th><th>Tipo</th><th>Lote</th><th>Vencimiento</th><th class="dg-num">Cajas</th><th class="dg-num">Saldo posterior</th></tr></thead>
            <tbody>
            @foreach($guide->details as $d)
                @php($m=$guide->stockMovements->firstWhere('dalsa_guide_detail_id',$d->id))
                <tr>
                    <td class="dg-sku">{{ $d->product->sku }}</td>
                    <td><div class="dg-product">{{ $d->product->nombre }}</div></td>
                    <td><span class="dg-type">{{ str_replace('_',' ',$d->tipo_mercaderia) }}</span></td>
                    <td><span class="dg-lot">{{ $d->lote ?: '—' }}</span></td>
                    <td class="dg-date">{{ $d->fecha_vencimiento ? $d->fecha_vencimiento->format('d/m/Y') : '—' }}</td>
                    <td class="dg-num"><strong>{{ number_format((float)$d->cantidad,2) }}</strong></td>
                    <td class="dg-num dg-balance">{{ $m ? number_format((float)$m->saldo_post,2) : '—' }}</td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
        <div class="dg-footer">Los saldos se muestran después de aplicar cada movimiento confirmado. En borradores todavía no se modifica el inventario.</div>
    </section>
</div></div>
@endsection
