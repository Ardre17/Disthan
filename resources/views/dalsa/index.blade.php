@extends('layouts.app')
@section('content')
<style>
.dalsa-page{--dalsa-green:#17633e;--dalsa-blue:#245b91;--dalsa-ink:#172435;--dalsa-muted:#68778b;--dalsa-line:#e1e7ef;background:#f3f6fa;min-height:100vh;padding:22px;color:var(--dalsa-ink);font-family:Segoe UI,Arial,sans-serif}
.dalsa-page *{box-sizing:border-box}.dalsa-top{display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap;background:#fff;border:1px solid var(--dalsa-line);border-radius:13px;padding:18px 20px;margin-bottom:16px}
.dalsa-brand{display:flex;align-items:center;justify-content:center;min-width:175px;min-height:62px;padding:8px 12px}.dalsa-brand img{display:block;max-width:175px;max-height:58px;width:auto;height:auto;object-fit:contain}.dalsa-title{font-size:23px;font-weight:750;margin:0}.dalsa-sub{font-size:12px;color:var(--dalsa-muted);margin-top:5px}.dalsa-crumb{font-size:11px;color:#5a8abf;margin-bottom:5px}
.dalsa-actions{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:12px;margin-bottom:16px}.dalsa-action{display:flex;align-items:center;gap:12px;text-decoration:none;background:#fff;border:1px solid var(--dalsa-line);border-radius:12px;padding:15px;color:var(--dalsa-ink);transition:.15s;min-height:76px}.dalsa-action:hover{border-color:#9ab9a7;box-shadow:0 5px 16px #1b34400d;transform:translateY(-1px)}.dalsa-action-icon{width:40px;height:40px;flex:0 0 40px;border-radius:10px;background:#e8f5ee;color:var(--dalsa-green);display:grid;place-items:center;font-size:19px;font-weight:800}.dalsa-action:nth-child(2) .dalsa-action-icon{background:#eaf2fb;color:#245b91}.dalsa-action:nth-child(3) .dalsa-action-icon{background:#fff3e5;color:#a85b12}.dalsa-action:nth-child(4) .dalsa-action-icon{background:#f0ebff;color:#6941a5}.dalsa-action:nth-child(5) .dalsa-action-icon{background:#e9f5f2;color:#167a68}.dalsa-action strong{display:block;font-size:13px}.dalsa-action small{display:block;color:var(--dalsa-muted);font-size:10px;line-height:1.4;margin-top:3px}
.dalsa-card{background:#fff;border:1px solid var(--dalsa-line);border-radius:13px;margin-bottom:16px;overflow:hidden}.dalsa-card-head{padding:15px 18px;border-bottom:1px solid #edf1f5;display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap}.dalsa-card-head h2{font-size:13px;letter-spacing:.04em;text-transform:uppercase;margin:0;color:#34445a}.dalsa-card-body{padding:16px 18px}.dalsa-total{font-size:12px;color:var(--dalsa-muted)}.dalsa-total strong{font-size:20px;color:var(--dalsa-green);margin-left:5px}
.dalsa-table-wrap{overflow-x:auto}.dalsa-table{width:100%;border-collapse:collapse;min-width:650px;font-size:12px}.dalsa-table th{background:#f5f8fb;color:#64748b;text-align:left;text-transform:uppercase;font-size:10px;letter-spacing:.04em;padding:11px 12px;white-space:nowrap;border-bottom:1px solid var(--dalsa-line)}.dalsa-table td{padding:11px 12px;border-bottom:1px solid #edf1f5;color:#34445a;vertical-align:middle}.dalsa-table tbody tr:hover{background:#fafcff}.dalsa-table tr:last-child td{border-bottom:0}.dalsa-right{text-align:right!important;font-variant-numeric:tabular-nums}.dalsa-tag{display:inline-block;border-radius:20px;padding:4px 8px;font-size:10px;font-weight:750;background:#eef2f7;color:#475569;white-space:nowrap}.dalsa-tag.normal{background:#e8f5ee;color:#17633e}.dalsa-tag.export{background:#eaf2fb;color:#245b91}.dalsa-tag.raw{background:#fff3e5;color:#a85b12}.dalsa-tag.entrada{background:#e8f5ee;color:#17633e}.dalsa-tag.salida{background:#fff0ef;color:#b42318}.dalsa-tag.ok{background:#e8f5ee;color:#17633e}.dalsa-tag.pending{background:#fff7e6;color:#9a6700}.dalsa-link{color:#17633e;text-decoration:none;font-weight:750}.dalsa-link:hover{text-decoration:underline}.dalsa-empty{text-align:center!important;padding:30px!important;color:var(--dalsa-muted)!important}.dalsa-alert{padding:11px 14px;border-radius:9px;margin-bottom:14px;font-size:12px;background:#e8f5ee;color:#17633e;border:1px solid #b7dfca}.dalsa-pagination{padding:12px 16px;border-top:1px solid #edf1f5}
@media(max-width:900px){.dalsa-actions{grid-template-columns:repeat(2,minmax(0,1fr))}}@media(max-width:560px){.dalsa-brand{min-width:130px;justify-content:flex-start}.dalsa-brand img{max-width:145px;max-height:48px}.dalsa-page{padding:12px}.dalsa-actions{grid-template-columns:1fr 1fr;gap:8px}.dalsa-action{padding:11px;gap:8px}.dalsa-action-icon{width:34px;height:34px;flex-basis:34px}.dalsa-action small{font-size:9px}.dalsa-title{font-size:20px}.dalsa-card-body{padding:12px}}
</style>

<div class="dalsa-page">
    @if(session('success'))
        <div class="dalsa-alert">✓ {{ session('success') }}</div>
    @endif

    <header class="dalsa-top">
        <div>
            <div class="dalsa-crumb">LOGÍSTICA / ALMACENES / DALSA</div>
            <h1 class="dalsa-title">Almacén Dalsa</h1>
            <div class="dalsa-sub">Control de guías, inventario independiente por tipo de mercadería y Kardex</div>
        </div>
        <div class="dalsa-brand" aria-label="Valle Fértil">
            <img src="{{ asset('icons/valle-fertil-logo-transparente.png') }}" alt="Valle Fértil">
        </div>
    </header>

    <nav class="dalsa-actions" aria-label="Accesos de Dalsa">
        <a class="dalsa-action" href="#historial-guias">
            <span class="dalsa-action-icon">☷</span>
            <span><strong>Ver guías</strong><small>Consultar documentos registrados</small></span>
        </a>
        <a class="dalsa-action" href="{{ route('dalsa.guides.create',['tipo'=>'ENTRADA']) }}">
            <span class="dalsa-action-icon">＋</span>
            <span><strong>Nueva entrada</strong><small>Registrar mercadería recibida</small></span>
        </a>
        <a class="dalsa-action" href="{{ route('dalsa.guides.create',['tipo'=>'SALIDA']) }}">
            <span class="dalsa-action-icon">−</span>
            <span><strong>Nueva salida</strong><small>Registrar traslado o despacho</small></span>
        </a>
        <a class="dalsa-action" href="{{ route('dalsa.guides.kardex') }}">
            <span class="dalsa-action-icon">▤</span>
            <span><strong>Ver Kardex</strong><small>Movimientos y saldos históricos</small></span>
        </a>
        <a class="dalsa-action" href="{{ route('dalsa.warehouse-map') }}" aria-label="Abrir plano de almacén DALSA">
            <span class="dalsa-action-icon">⌖</span>
            <span><strong>Plano de almacén</strong><small>Visualizar y organizar pallets</small></span>
        </a>
    </nav>

    <section class="dalsa-card">
        <div class="dalsa-card-head">
            <h2>Inventario actual</h2>
            <div class="dalsa-total">Total de cajas <strong>{{ number_format($totalCajas,2) }}</strong></div>
        </div>
        <div class="dalsa-table-wrap">
            <table class="dalsa-table">
                <thead><tr><th>SKU</th><th>Producto</th><th>Tipo de mercadería</th><th class="dalsa-right">Stock (cajas)</th></tr></thead>
                <tbody>
                @forelse($stocks as $s)
                    @php
                        $tipoClass = match($s->tipo_mercaderia) {
                            'NORMAL' => 'normal',
                            'EXPORTACION' => 'export',
                            'MATERIA_PRIMA' => 'raw',
                            default => ''
                        };
                    @endphp
                    <tr>
                        <td><strong>{{ $s->product->sku ?? '—' }}</strong></td>
                        <td>{{ $s->product->nombre ?? 'Producto no disponible' }}</td>
                        <td><span class="dalsa-tag {{ $tipoClass }}">{{ str_replace('_',' ',$s->tipo_mercaderia) }}</span></td>
                        <td class="dalsa-right"><strong>{{ number_format($s->cantidad_actual,2) }}</strong></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="dalsa-empty">No hay stock confirmado en Dalsa.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="dalsa-card" id="historial-guias">
        <div class="dalsa-card-head">
            <div><h2>Historial de guías</h2><div class="dalsa-sub">Consulta el detalle o imprime un documento registrado</div></div>
            <span class="dalsa-tag">{{ method_exists($guides,'total') ? $guides->total() : $guides->count() }} registros</span>
        </div>
        <div class="dalsa-table-wrap">
            <table class="dalsa-table">
                <thead><tr><th>Número</th><th>Fecha</th><th>Movimiento</th><th>Destino</th><th>Estado</th><th>Acción</th></tr></thead>
                <tbody>
                @forelse($guides as $g)
                    <tr>
                        <td><strong>{{ $g->numero }}</strong></td>
                        <td>{{ \Illuminate\Support\Carbon::parse($g->fecha)->format('d/m/Y') }}</td>
                        <td><span class="dalsa-tag {{ $g->tipo === 'ENTRADA' ? 'entrada' : 'salida' }}">{{ $g->tipo }}</span></td>
                        <td>{{ $g->destino ?: '—' }}</td>
                        <td><span class="dalsa-tag {{ $g->estado === 'CONFIRMADA' ? 'ok' : 'pending' }}">{{ $g->estado }}</span></td>
                        <td><a class="dalsa-link" href="{{ route('dalsa.guides.show',$g) }}">Abrir guía →</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="dalsa-empty">Todavía no hay guías registradas. Puedes crear la primera con los accesos de arriba.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if(method_exists($guides,'links'))
            <div class="dalsa-pagination">{{ $guides->links() }}</div>
        @endif
    </section>
</div>
@endsection
