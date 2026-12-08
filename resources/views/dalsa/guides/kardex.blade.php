@extends('layouts.app')
@section('content')
<style>
.dk-page{--dk-green:#17633e;--dk-ink:#172435;--dk-muted:#68778b;--dk-line:#e1e7ef;background:#f3f6fa;min-height:100vh;padding:22px;color:var(--dk-ink);font-family:Segoe UI,Arial,sans-serif}
.dk-page *{box-sizing:border-box}.dk-head{display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap;background:#fff;border:1px solid var(--dk-line);border-radius:13px;padding:17px 20px;margin-bottom:16px}.dk-kicker{font-size:10px;color:var(--dk-green);font-weight:800;letter-spacing:.08em}.dk-title{font-size:22px;font-weight:750;margin:6px 0 4px}.dk-sub{font-size:12px;color:var(--dk-muted)}.dk-brand{display:flex;align-items:center;justify-content:center;min-width:175px;min-height:62px}.dk-brand img{max-width:175px;max-height:58px;width:auto;height:auto;object-fit:contain}.dk-nav{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:15px}.dk-btn{display:inline-flex;align-items:center;justify-content:center;gap:6px;border:0;border-radius:8px;padding:10px 14px;font-size:12px;font-weight:750;text-decoration:none;cursor:pointer}.dk-primary{background:var(--dk-green);color:#fff}.dk-light{background:#eaf0f6;color:#34445a}.dk-card{background:#fff;border:1px solid var(--dk-line);border-radius:13px;overflow:hidden}.dk-card-head{padding:15px 18px;border-bottom:1px solid #edf1f5}.dk-card-head h2{font-size:13px;text-transform:uppercase;letter-spacing:.04em;color:#34445a;margin:0}.dk-card-body{padding:16px 18px}.dk-filters{display:grid;grid-template-columns:minmax(220px,1.4fr) minmax(190px,1fr) auto;gap:10px;align-items:end;margin-bottom:16px}.dk-field label{display:block;font-size:10px;font-weight:800;color:#627188;text-transform:uppercase;margin-bottom:6px}.dk-field select{width:100%;min-height:39px;border:1px solid #d9e1eb;border-radius:8px;padding:9px 11px;background:#fbfcfe;color:var(--dk-ink);font:inherit;font-size:12px}.dk-table-wrap{overflow-x:auto}.dk-table{width:100%;border-collapse:collapse;min-width:780px;font-size:12px}.dk-table th{background:#f5f8fb;color:#64748b;text-align:left;text-transform:uppercase;font-size:10px;letter-spacing:.04em;padding:11px 12px;white-space:nowrap;border-bottom:1px solid var(--dk-line)}.dk-table td{padding:11px 12px;border-bottom:1px solid #edf1f5;color:#34445a;vertical-align:middle}.dk-table tr:last-child td{border-bottom:0}.dk-table tbody tr:hover{background:#fafcff}.dk-right{text-align:right!important;font-variant-numeric:tabular-nums}.dk-tag{display:inline-block;padding:4px 8px;border-radius:20px;font-size:10px;font-weight:750;background:#eef2f7;color:#475569}.dk-in{background:#e8f5ee;color:#17633e}.dk-out{background:#fff0ef;color:#b42318}.dk-empty{text-align:center!important;padding:32px!important;color:var(--dk-muted)!important}.dk-link{color:var(--dk-green);font-weight:750;text-decoration:none}.dk-link:hover{text-decoration:underline}.dk-pagination{padding:12px 16px;border-top:1px solid #edf1f5}
@media(max-width:700px){.dk-page{padding:12px}.dk-filters{grid-template-columns:1fr}.dk-head{padding:14px}.dk-brand{justify-content:flex-start;min-width:130px}.dk-brand img{max-width:145px;max-height:48px}.dk-card-body{padding:12px}}
</style>
<div class="dk-page">
    <header class="dk-head">
        <div><div class="dk-kicker">LOGÍSTICA / ALMACENES / DALSA</div><h1 class="dk-title">Kardex Dalsa</h1><div class="dk-sub">Consulta los movimientos y saldos históricos por producto y tipo de mercadería.</div></div>
        <div class="dk-brand"><img src="{{ asset('icons/valle-fertil-logo-transparente.png') }}" alt="Valle Fértil"></div>
    </header>
    <nav class="dk-nav" aria-label="Navegación de Dalsa">
        <a class="dk-btn dk-light" href="{{ route('dalsa.guides.index') }}">← Volver al almacén</a>
        <a class="dk-btn dk-primary" href="{{ route('dalsa.guides.create',['tipo'=>'ENTRADA']) }}">＋ Nueva entrada</a>
        <a class="dk-btn dk-light" href="{{ route('dalsa.guides.create',['tipo'=>'SALIDA']) }}">− Nueva salida</a>
    </nav>
    <section class="dk-card">
        <div class="dk-card-head"><h2>Movimientos de inventario</h2></div>
        <div class="dk-card-body">
            <form method="GET" class="dk-filters">
                <div class="dk-field"><label for="dk-product">Producto</label><select id="dk-product" name="product_id"><option value="">Todos los productos</option>@foreach($products as $p)<option value="{{ $p->id }}" @selected(request('product_id')==$p->id)>{{ $p->sku }} · {{ $p->nombre }}</option>@endforeach</select></div>
                <div class="dk-field"><label for="dk-type">Tipo de mercadería</label><select id="dk-type" name="tipo_mercaderia"><option value="">Todos los tipos</option>@foreach(['NORMAL','EXPORTACION','MATERIA_PRIMA'] as $t)<option value="{{ $t }}" @selected(request('tipo_mercaderia')===$t)>{{ str_replace('_',' ',$t) }}</option>@endforeach</select></div>
                <div style="display:flex;gap:8px;flex-wrap:wrap"><button class="dk-btn dk-primary" type="submit">Filtrar</button><a class="dk-btn dk-light" href="{{ route('dalsa.guides.kardex') }}">Limpiar</a></div>
            </form>
            <div class="dk-table-wrap"><table class="dk-table"><thead><tr><th>Fecha</th><th>Guía</th><th>Producto</th><th>Tipo mercadería</th><th>Movimiento</th><th class="dk-right">Cantidad (cajas)</th><th class="dk-right">Saldo (cajas)</th></tr></thead><tbody>
                @forelse($movements as $m)
                    <tr><td>{{ $m->created_at->format('d/m/Y H:i') }}</td><td><a class="dk-link" href="{{ route('dalsa.guides.show',$m->guide) }}">{{ $m->guide->numero }}</a></td><td>{{ $m->product->nombre }}</td><td>{{ str_replace('_',' ',$m->tipo_mercaderia) }}</td><td><span class="dk-tag {{ $m->tipo==='ENTRADA'?'dk-in':'dk-out' }}">{{ $m->tipo }}</span></td><td class="dk-right"><strong>{{ $m->tipo==='ENTRADA'?'+':'−' }}{{ number_format($m->cantidad,2) }}</strong></td><td class="dk-right"><strong>{{ number_format($m->saldo_post,2) }}</strong></td></tr>
                @empty
                    <tr><td colspan="7" class="dk-empty">No hay movimientos para los filtros seleccionados.</td></tr>
                @endforelse
            </tbody></table></div>
        </div>
        @if(method_exists($movements,'links'))<div class="dk-pagination">{{ $movements->links() }}</div>@endif
    </section>
</div>
@endsection
