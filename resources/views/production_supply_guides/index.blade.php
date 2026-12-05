@extends('layouts.app')
@section('content')
<style>
.sg-index{--blue:#2563eb;--blue-dark:#1746a2;--line:#e5eaf1;--muted:#718096;color:#172033}
.sg-top{display:flex;align-items:center;gap:14px;flex-wrap:wrap;margin-bottom:18px}
.sg-mark{width:54px;height:54px;border-radius:14px;background:#e8f0ff;color:var(--blue);display:grid;place-items:center;font-size:25px}
.sg-heading{min-width:230px;flex:1}.sg-heading h2{font-size:1.35rem;font-weight:750;margin:0;color:#172033}.sg-heading p{margin:3px 0 0;color:#7b8798;font-size:.82rem}
.sg-stat{background:#fff;border:1px solid var(--line);border-radius:13px;padding:12px 15px;display:flex;align-items:center;gap:12px;min-height:76px;height:100%}
.sg-stat .ic{width:40px;height:40px;border-radius:50%;display:grid;place-items:center;background:#eaf1ff;color:#2563eb;font-size:18px;flex:0 0 auto}
.sg-stat.warn .ic{background:#fff3dc;color:#d28a13}.sg-stat.ok .ic{background:#e3f7eb;color:#159451}.sg-stat .label{font-size:.66rem;color:#7b8798;text-transform:uppercase;letter-spacing:.45px;font-weight:700}.sg-stat .value{font-size:1.35rem;line-height:1.2;font-weight:750;color:#172033}
.sg-tabs{display:flex;gap:6px;align-items:center;border-bottom:1px solid var(--line);margin:18px 0 14px;padding-bottom:7px;overflow-x:auto}
.sg-tab{display:inline-flex;align-items:center;gap:8px;padding:9px 17px;border-radius:10px;text-decoration:none;color:#526174;font-size:.82rem;font-weight:650;white-space:nowrap}.sg-tab.active{background:var(--blue);color:#fff}.sg-tab .count{font-size:.72rem;opacity:.8}
.sg-panel{background:#fff;border:1px solid var(--line);border-radius:14px;overflow:hidden;box-shadow:0 2px 7px rgba(28,49,79,.035)}
.sg-filter{padding:14px 16px;border-bottom:1px solid var(--line);display:flex;gap:10px;align-items:center;flex-wrap:wrap}.sg-filter .search{flex:1;min-width:220px;position:relative}.sg-filter .search input{padding-left:38px}.sg-filter .search i{position:absolute;left:13px;top:11px;color:#8793a4}
.sg-index .form-control,.sg-index .form-select{border-color:#e1e6ee;border-radius:9px;min-height:40px;font-size:.82rem}.sg-index .form-control:focus,.sg-index .form-select:focus{border-color:#8bb2ff;box-shadow:0 0 0 .16rem rgba(37,99,235,.1)}
.sg-btn{border-radius:9px;padding:9px 14px;font-size:.8rem;font-weight:650;display:inline-flex;align-items:center;gap:7px;text-decoration:none;white-space:nowrap}.sg-btn-primary{background:var(--blue);border:1px solid var(--blue);color:#fff}.sg-btn-primary:hover{background:#1d4ed8;color:#fff}.sg-btn-outline{background:#fff;border:1px solid #dce4ef;color:#2757a8}.sg-btn-outline:hover{background:#f5f8ff;color:#1746a2}
.sg-table{margin:0;width:100%;min-width:950px}.sg-table thead th{background:#f7f9fc;color:#657286;border-top:0;border-bottom:1px solid var(--line);padding:12px 12px;font-size:.67rem;letter-spacing:.4px;text-transform:uppercase;white-space:nowrap;font-weight:750}.sg-table tbody td{padding:12px;border-color:#edf0f5;vertical-align:middle;font-size:.82rem}.sg-table tbody tr:hover{background:#f9fbff}
.sg-op{font-weight:750;color:#1756b7;text-decoration:none;font-family:ui-monospace,Consolas,monospace}.sg-product{font-weight:600;color:#293548}.sg-muted{color:#7b8798}.sg-state{display:inline-flex;align-items:center;gap:6px;border-radius:20px;padding:5px 10px;font-size:.67rem;font-weight:750;white-space:nowrap}.sg-state:before{content:'';width:7px;height:7px;border-radius:50%;background:currentColor}.sg-state.pending{background:#edf3ff;color:#2861c9}.sg-state.draft{background:#fff4dc;color:#a36b00}.sg-state.confirmed{background:#e3f7eb;color:#16834b}
.sg-icon-btn{width:34px;height:34px;display:inline-grid;place-items:center;border:1px solid #e0e6ef;background:#fff;color:#2563eb;border-radius:8px;text-decoration:none}.sg-icon-btn:hover{background:#eff5ff}.sg-empty{padding:44px 16px;text-align:center;color:#7b8798}.sg-footer{padding:12px 16px;display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap}.sg-footer small{color:#7b8798}
@media(max-width:767px){.sg-stat{min-height:68px}.sg-heading h2{font-size:1.15rem}.sg-filter>*{width:100%}.sg-filter .search{min-width:100%}}
</style>
<div class="container-fluid py-3 sg-index">
    @if(session('success'))<div class="alert alert-success alert-dismissible fade show">{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>@endif
    @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif

    <div class="sg-top">
        <div class="sg-mark"><i class="bi bi-clipboard2-check"></i></div>
        <div class="sg-heading"><h2>Guías de salida por OP</h2><p>Producción · Control de consumo de suministros</p></div>
        <div class="d-flex gap-2 ms-auto"><a href="{{ route('production-supply-guides.index') }}" class="sg-btn sg-btn-outline"><i class="bi bi-arrow-clockwise"></i> Actualizar</a></div>
    </div>

    <div class="row g-2 mb-3">
        <div class="col-6 col-xl-3"><div class="sg-stat"><div class="ic"><i class="bi bi-layers"></i></div><div><div class="label">OP listadas</div><div class="value">{{ number_format($totalOrders) }}</div></div></div></div>
        <div class="col-6 col-xl-3"><div class="sg-stat"><div class="ic"><i class="bi bi-clipboard"></i></div><div><div class="label">Sin guía</div><div class="value">{{ number_format($pendingCount) }}</div></div></div></div>
        <div class="col-6 col-xl-3"><div class="sg-stat warn"><div class="ic"><i class="bi bi-pencil-square"></i></div><div><div class="label">En borrador</div><div class="value">{{ number_format($draftCount) }}</div></div></div></div>
        <div class="col-6 col-xl-3"><div class="sg-stat ok"><div class="ic"><i class="bi bi-check-circle"></i></div><div><div class="label">Confirmadas</div><div class="value">{{ number_format($confirmedCount) }}</div></div></div></div>
    </div>

    <nav class="sg-tabs">
        @foreach(['TODAS'=>'Todas','PENDIENTES'=>'Sin guía','BORRADOR'=>'En borrador','CONFIRMADA'=>'Confirmadas'] as $key=>$label)
            <a class="sg-tab {{ $status === $key ? 'active' : '' }}" href="{{ route('production-supply-guides.index', array_filter(['estado'=>$key,'buscar'=>$search])) }}">{{ $label }} <span class="count">{{ number_format($key==='TODAS'?$totalOrders:($key==='PENDIENTES'?$pendingCount:($key==='BORRADOR'?$draftCount:$confirmedCount))) }}</span></a>
        @endforeach
    </nav>

    <div class="sg-panel">
        <form method="GET" action="{{ route('production-supply-guides.index') }}" class="sg-filter">
            <input type="hidden" name="estado" value="{{ $status }}">
            <div class="search"><i class="bi bi-search"></i><input type="text" name="buscar" value="{{ $search }}" class="form-control" placeholder="Buscar por OP o producto..."></div>
            <button class="sg-btn sg-btn-outline" type="submit"><i class="bi bi-search"></i> Buscar</button>
            <a href="{{ route('production-supply-guides.index') }}" class="sg-btn sg-btn-outline"><i class="bi bi-x-circle"></i> Limpiar</a>
        </form>
        <div class="table-responsive">
            <table class="table sg-table align-middle">
                <thead><tr><th>OP</th><th>Producto</th><th class="text-end">Producción real</th><th>Finalizada</th><th>Estado guía</th><th>Fecha guía</th><th class="text-end">Acciones</th></tr></thead>
                <tbody>
                @forelse($orders as $order)
                    @php $guide=$order->supplyGuide; $state=$guide?->estado==='CONFIRMADA'?'confirmed':($guide?->estado==='BORRADOR'?'draft':'pending'); $label=$guide?->estado==='CONFIRMADA'?'Confirmada':($guide?->estado==='BORRADOR'?'Borrador':'Sin guía'); @endphp
                    <tr>
                        <td><span class="sg-op">{{ $order->number }}</span></td>
                        <td><span class="sg-product">{{ $order->product?->nombre ?? 'Producto no disponible' }}</span></td>
                        <td class="text-end font-monospace">{{ number_format((float)$order->produced_quantity,2) }}</td>
                        <td>{{ $order->supplies_eligible_at ? \Carbon\Carbon::parse($order->supplies_eligible_at)->format('d/m/Y H:i') : '—' }}</td>
                        <td><span class="sg-state {{ $state }}">{{ $label }}</span></td>
                        <td>{{ $guide?->confirmed_at ? $guide->confirmed_at->format('d/m/Y H:i') : ($guide?->created_at ? $guide->created_at->format('d/m/Y H:i') : '—') }}</td>
                        <td class="text-end">
                            @if($guide)
                                <a class="sg-icon-btn" href="{{ route('production-supply-guides.show',$guide) }}" title="Ver detalle"><i class="bi bi-eye"></i></a>
                            @else
                                <form method="POST" action="{{ route('production-supply-guides.create',$order) }}" class="d-inline">@csrf<button class="sg-btn sg-btn-primary" type="submit"><i class="bi bi-plus-circle"></i> Generar guía</button></form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7"><div class="sg-empty"><i class="bi bi-inbox fs-2 d-block mb-2"></i>No se encontraron órdenes con los filtros seleccionados.</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="sg-footer"><small>Mostrando {{ $orders->firstItem() ?? 0 }}–{{ $orders->lastItem() ?? 0 }} de {{ $orders->total() }} registros</small>{{ $orders->links() }}</div>
    </div>
</div>
@endsection
