@extends('layouts.app')
@section('content')
<style>
/* DISTAN | Producción - Guías de salida por OP */
.psg-page{
    --psg-blue:#2563eb;--psg-blue-dark:#1d4ed8;--psg-ink:#172033;--psg-muted:#718096;
    --psg-line:#e5eaf1;--psg-soft:#f5f7fb;--psg-green:#16834b;--psg-amber:#a36b00;
    color:var(--psg-ink);padding:18px 20px 26px;
}
.psg-page *{box-sizing:border-box}
.psg-glyph{display:inline-flex;align-items:center;justify-content:center;min-width:1em;font-family:Arial,"Segoe UI Symbol",sans-serif;font-style:normal;font-weight:800;line-height:1;color:currentColor}
.psg-stat-icon .psg-glyph{font-size:22px}
.psg-header-icon .psg-glyph{font-size:27px}
.psg-icon-btn .psg-glyph{font-size:19px}
.psg-empty .psg-glyph{font-size:30px}
.psg-btn .psg-glyph{font-size:16px}
.psg-header{display:flex;align-items:center;gap:14px;margin-bottom:18px;flex-wrap:wrap}
.psg-header-icon{width:48px;height:48px;flex:0 0 48px;border-radius:14px;background:#eaf1ff;color:var(--psg-blue);display:grid;place-items:center;font-size:22px}
.psg-heading{min-width:220px;flex:1}
.psg-heading h1{font-size:1.28rem;line-height:1.25;font-weight:750;margin:0;color:var(--psg-ink)}
.psg-heading p{font-size:.8rem;color:var(--psg-muted);margin:4px 0 0}
.psg-actions{display:flex;gap:8px;align-items:center}
.psg-btn{min-height:38px;padding:8px 13px;border-radius:9px;display:inline-flex;align-items:center;justify-content:center;gap:7px;font-size:.78rem;font-weight:700;text-decoration:none;white-space:nowrap;transition:.15s ease;cursor:pointer}
.psg-btn-outline{background:#fff;border:1px solid #dce4ef;color:#315b9f}
.psg-btn-outline:hover{background:#f4f7ff;border-color:#c6d6f4;color:#1746a2}
.psg-btn-primary{background:var(--psg-blue);border:1px solid var(--psg-blue);color:#fff}
.psg-btn-primary:hover{background:var(--psg-blue-dark);border-color:var(--psg-blue-dark);color:#fff}
.psg-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;margin-bottom:18px}
.psg-stat{min-height:88px;background:#fff;border:1px solid var(--psg-line);border-radius:13px;padding:14px 16px;display:flex;align-items:center;gap:13px;box-shadow:0 2px 8px rgba(28,49,79,.025)}
.psg-stat-icon{width:42px;height:42px;flex:0 0 42px;border-radius:13px;background:#eaf1ff;color:var(--psg-blue);display:grid;place-items:center;font-size:18px}
.psg-stat.is-warn .psg-stat-icon{background:#fff4df;color:#c18412}
.psg-stat.is-ok .psg-stat-icon{background:#e5f6ed;color:var(--psg-green)}
.psg-stat-label{font-size:.65rem;line-height:1.3;text-transform:uppercase;letter-spacing:.45px;font-weight:750;color:var(--psg-muted);margin-bottom:4px}
.psg-stat-value{font-size:1.45rem;line-height:1.1;font-weight:800;color:var(--psg-ink);font-variant-numeric:tabular-nums}
.psg-tabs-wrap{display:flex;align-items:center;justify-content:space-between;gap:12px;margin:0 0 12px;flex-wrap:wrap}
.psg-tabs{display:flex;gap:6px;align-items:center;overflow-x:auto;padding:3px 0 5px;max-width:100%}
.psg-tab{display:inline-flex;align-items:center;gap:8px;padding:9px 13px;border-radius:9px;text-decoration:none;color:#5c687a;font-size:.77rem;font-weight:700;white-space:nowrap;border:1px solid transparent}
.psg-tab:hover{background:#eef3fb;color:#244f96}
.psg-tab.active{background:var(--psg-blue);color:#fff;box-shadow:0 3px 8px rgba(37,99,235,.18)}
.psg-tab-count{font-size:.68rem;opacity:.82;font-variant-numeric:tabular-nums}
.psg-panel{background:#fff;border:1px solid var(--psg-line);border-radius:14px;overflow:hidden;box-shadow:0 3px 12px rgba(28,49,79,.035)}
.psg-filter{display:flex;align-items:center;gap:9px;padding:13px 15px;border-bottom:1px solid var(--psg-line);flex-wrap:wrap}
.psg-search{position:relative;flex:1;min-width:240px;max-width:440px}
.psg-search i{position:absolute;left:13px;top:50%;transform:translateY(-50%);color:#8793a4;font-size:14px;pointer-events:none}
.psg-search input{width:100%;height:39px;border:1px solid #dfe5ee;border-radius:9px;background:#fff;padding:8px 12px 8px 37px;font-size:.79rem;color:var(--psg-ink);outline:none}
.psg-search input:focus{border-color:#8bb2ff;box-shadow:0 0 0 3px rgba(37,99,235,.09)}
.psg-table-wrap{width:100%;overflow-x:auto}
.psg-table{width:100%;min-width:940px;border-collapse:separate;border-spacing:0;margin:0}
.psg-table thead th{background:#f7f9fc;color:#657286;border-bottom:1px solid var(--psg-line);padding:12px 13px;text-align:left;font-size:.64rem;letter-spacing:.45px;text-transform:uppercase;white-space:nowrap;font-weight:800}
.psg-table thead th:first-child{padding-left:17px}
.psg-table tbody td{padding:13px;border-bottom:1px solid #edf0f5;vertical-align:middle;font-size:.78rem;color:#3c485b}
.psg-table tbody tr:last-child td{border-bottom:0}
.psg-table tbody tr:hover{background:#f9fbff}
.psg-table .text-end{text-align:right}
.psg-op{font-weight:800;color:#1756b7;font-family:ui-monospace,SFMono-Regular,Consolas,monospace;white-space:nowrap}
.psg-product{font-weight:700;color:#293548;min-width:190px}
.psg-number{font-family:ui-monospace,SFMono-Regular,Consolas,monospace;font-variant-numeric:tabular-nums;font-weight:700;color:#34445a}
.psg-date{white-space:nowrap;color:#657286;font-size:.74rem}
.psg-state{display:inline-flex;align-items:center;gap:6px;border-radius:20px;padding:6px 10px;font-size:.67rem;font-weight:800;white-space:nowrap}
.psg-state:before{content:'';width:7px;height:7px;border-radius:50%;background:currentColor}
.psg-state.pending{background:#edf3ff;color:#2861c9}
.psg-state.draft{background:#fff4dc;color:#a36b00}
.psg-state.confirmed{background:#e3f7eb;color:#16834b}
.psg-icon-btn{width:35px;height:35px;display:inline-grid;place-items:center;border:1px solid #dce6f5;background:#fff;color:var(--psg-blue);border-radius:9px;text-decoration:none}
.psg-icon-btn:hover{background:#eff5ff;border-color:#c8d9f5;color:#1746a2}
.psg-empty{padding:42px 16px;text-align:center;color:#7b8798}
.psg-empty i,.psg-empty .psg-glyph{font-size:27px;display:block;margin:0 auto 8px;color:#aab5c4}
.psg-footer{padding:12px 16px;display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;border-top:1px solid var(--psg-line)}
.psg-footer small{color:var(--psg-muted);font-size:.73rem}
.psg-footer nav .pagination{margin:0}
.psg-page .alert{border-radius:10px;font-size:.82rem}
@media(max-width:991px){.psg-stats{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:575px){.psg-page{padding:13px 10px 20px}.psg-header{align-items:flex-start}.psg-heading h1{font-size:1.12rem}.psg-actions{width:100%}.psg-actions .psg-btn{flex:1}.psg-stats{gap:8px}.psg-stat{padding:11px;min-height:76px;gap:9px}.psg-stat-icon{width:36px;height:36px;flex-basis:36px;font-size:16px}.psg-stat-value{font-size:1.25rem}.psg-filter{padding:11px}.psg-search{min-width:100%;max-width:none}.psg-filter .psg-btn{flex:1}}
</style>

<div class="container-fluid psg-page">
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <span class="psg-glyph me-1" aria-hidden="true">✓</span> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
        </div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger" role="alert"><span class="psg-glyph me-1" aria-hidden="true">!</span> {{ $errors->first() }}</div>
    @endif

    <header class="psg-header">
        <div class="psg-header-icon"><span aria-hidden="true">▤</span></div>
        <div class="psg-heading">
            <h1>Guías de salida por OP</h1>
            <p>Producción <span class="mx-1">·</span> Control de consumo de suministros</p>
        </div>
        <div class="psg-actions">
            <a href="{{ route('production-supply-guides.index') }}" class="psg-btn psg-btn-outline">
                <span class="psg-glyph" aria-hidden="true">↻</span> Actualizar
            </a>
        </div>
    </header>

    <section class="psg-stats" aria-label="Resumen de órdenes de producción">
        <article class="psg-stat">
            <div class="psg-stat-icon"><span class="psg-glyph" aria-hidden="true">▥</span></div>
            <div><div class="psg-stat-label">OP listadas</div><div class="psg-stat-value">{{ number_format($totalOrders) }}</div></div>
        </article>
        <article class="psg-stat">
            <div class="psg-stat-icon"><span class="psg-glyph" aria-hidden="true">▣</span></div>
            <div><div class="psg-stat-label">Sin guía</div><div class="psg-stat-value">{{ number_format($pendingCount) }}</div></div>
        </article>
        <article class="psg-stat is-warn">
            <div class="psg-stat-icon"><span class="psg-glyph" aria-hidden="true">✎</span></div>
            <div><div class="psg-stat-label">En borrador</div><div class="psg-stat-value">{{ number_format($draftCount) }}</div></div>
        </article>
        <article class="psg-stat is-ok">
            <div class="psg-stat-icon"><span class="psg-glyph" aria-hidden="true">✓</span></div>
            <div><div class="psg-stat-label">Confirmadas</div><div class="psg-stat-value">{{ number_format($confirmedCount) }}</div></div>
        </article>
    </section>

    <div class="psg-tabs-wrap">
        <nav class="psg-tabs" aria-label="Filtrar por estado">
            @foreach(['TODAS'=>'Todas','PENDIENTES'=>'Sin guía','BORRADOR'=>'En borrador','CONFIRMADA'=>'Confirmadas'] as $key=>$label)
                <a class="psg-tab {{ $status === $key ? 'active' : '' }}"
                   href="{{ route('production-supply-guides.index', array_filter(['estado'=>$key,'buscar'=>$search])) }}">
                    {{ $label }}
                    <span class="psg-tab-count">{{ number_format($key==='TODAS'?$totalOrders:($key==='PENDIENTES'?$pendingCount:($key==='BORRADOR'?$draftCount:$confirmedCount))) }}</span>
                </a>
            @endforeach
        </nav>
    </div>

    <section class="psg-panel">
        <form method="GET" action="{{ route('production-supply-guides.index') }}" class="psg-filter">
            <input type="hidden" name="estado" value="{{ $status }}">
            <div class="psg-search">
                <span class="psg-glyph" aria-hidden="true">⌕</span>
                <input type="text" name="buscar" value="{{ $search }}" placeholder="Buscar por OP o producto..." aria-label="Buscar por OP o producto">
            </div>
            <button class="psg-btn psg-btn-outline" type="submit"><span class="psg-glyph" aria-hidden="true">⌕</span> Buscar</button>
            <a href="{{ route('production-supply-guides.index') }}" class="psg-btn psg-btn-outline"><span class="psg-glyph" aria-hidden="true">×</span> Limpiar</a>
        </form>

        <div class="psg-table-wrap">
            <table class="psg-table">
                <thead>
                    <tr>
                        <th>OP</th>
                        <th>Producto</th>
                        <th class="text-end">Producción real</th>
                        <th>Finalizada</th>
                        <th>Estado guía</th>
                        <th>Fecha guía</th>
                        <th class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($orders as $order)
                    @php
                        $guide = $order->supplyGuide;
                        $state = $guide?->estado === 'CONFIRMADA' ? 'confirmed' : ($guide?->estado === 'BORRADOR' ? 'draft' : 'pending');
                        $label = $guide?->estado === 'CONFIRMADA' ? 'Confirmada' : ($guide?->estado === 'BORRADOR' ? 'Borrador' : 'Sin guía');
                    @endphp
                    <tr>
                        <td><span class="psg-op">{{ $order->number }}</span></td>
                        <td><span class="psg-product">{{ $order->product?->nombre ?? 'Producto no disponible' }}</span></td>
                        <td class="text-end"><span class="psg-number">{{ number_format((float)$order->produced_quantity,2) }}</span></td>
                        <td><span class="psg-date">{{ $order->supplies_eligible_at ? \Carbon\Carbon::parse($order->supplies_eligible_at)->format('d/m/Y H:i') : '—' }}</span></td>
                        <td><span class="psg-state {{ $state }}">{{ $label }}</span></td>
                        <td><span class="psg-date">{{ $guide?->confirmed_at ? $guide->confirmed_at->format('d/m/Y H:i') : ($guide?->created_at ? $guide->created_at->format('d/m/Y H:i') : '—') }}</span></td>
                        <td class="text-end">
                            @if($guide)
                                <a class="psg-icon-btn" href="{{ route('production-supply-guides.show',$guide) }}" title="Ver detalle" aria-label="Ver detalle"><span class="psg-glyph" aria-hidden="true">◉</span></a>
                            @else
                                <form method="POST" action="{{ route('production-supply-guides.create',$order) }}" class="d-inline">
                                    @csrf
                                    <button class="psg-btn psg-btn-primary" type="submit"><span class="psg-glyph" aria-hidden="true">＋</span> Generar guía</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7"><div class="psg-empty"><span class="psg-glyph" aria-hidden="true">▱</span>No se encontraron órdenes con los filtros seleccionados.</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <footer class="psg-footer">
            <small>Mostrando {{ $orders->firstItem() ?? 0 }}–{{ $orders->lastItem() ?? 0 }} de {{ $orders->total() }} registros</small>
            {{ $orders->links() }}
        </footer>
    </section>
</div>
@endsection
