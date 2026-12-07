@extends('layouts.app')

@section('content')

<style>
:root{
    --erp-bg:#f3f6fb;
    --erp-surface:#ffffff;
    --erp-border:#e5eaf2;
    --erp-ink:#172b4d;
    --erp-ink-muted:#64748b;
    --erp-accent:#2563eb;
    --erp-accent-dark:#1d4ed8;
    --erp-danger:#dc2626;
    --erp-danger-bg:#fef2f2;
    --erp-warn:#b45309;
    --erp-warn-bg:#fff7ed;
    --erp-ok:#15803d;
    --erp-ok-bg:#f0fdf4;
    --font-ui:'Segoe UI',-apple-system,BlinkMacSystemFont,Roboto,Arial,sans-serif;
    --font-mono:'Consolas','SFMono-Regular',Menlo,monospace;
}
*{box-sizing:border-box}
.page{background:var(--erp-bg);font-family:var(--font-ui);color:var(--erp-ink);padding:0;min-height:100vh;font-size:14px}
.body{padding:1.35rem}
.page-hdr{display:flex;justify-content:space-between;align-items:center;margin-bottom:1.25rem;flex-wrap:wrap;gap:12px}
.page-title{font-size:23px;font-weight:750;color:#102a4c;display:flex;align-items:center;gap:10px;letter-spacing:-.025em}
.page-title:before{content:"";width:5px;height:27px;background:var(--erp-accent);border-radius:8px;display:inline-block}
.page-sub{font-size:12px;color:var(--erp-ink-muted);margin-top:5px;line-height:1.6}
.btn{padding:9px 14px;border-radius:9px;font-size:12px;font-weight:650;text-decoration:none;display:inline-flex;align-items:center;justify-content:center;gap:6px;transition:all .18s ease;border:1px solid transparent;cursor:pointer}
.btn-primary{background:var(--erp-accent);color:#fff}
.btn-primary:hover{background:var(--erp-accent-dark);color:#fff;transform:translateY(-1px)}
.btn-ok{background:var(--erp-ok);color:#fff}
.btn-ok:hover{background:#166534;color:#fff;transform:translateY(-1px)}
.btn-ghost{background:#fff;color:#475569;border-color:var(--erp-border)}
.btn-ghost:hover{background:#f8fafc;border-color:#cbd5e1;color:#1e40af}
.kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;margin-bottom:1.25rem}
.kpi{background:var(--erp-surface);border:1px solid var(--erp-border);border-radius:14px;padding:16px 18px;border-left:4px solid;position:relative;overflow:hidden;box-shadow:0 2px 8px rgba(15,35,65,.035);min-height:105px}
.kpi-icon{position:absolute;right:15px;top:50%;transform:translateY(-50%);font-size:30px;opacity:.12}
.kpi-label{font-size:10px;color:var(--erp-ink-muted);text-transform:uppercase;letter-spacing:.07em;font-weight:750;margin-bottom:8px}
.kpi-val{font-size:25px;font-weight:800;color:var(--erp-ink);line-height:1.05;letter-spacing:-.03em}
.kpi-sub{font-size:11px;color:#94a3b8;margin-top:6px}
.main-layout{display:grid;grid-template-columns:minmax(0,1fr) 350px;gap:16px;align-items:start}
.erp-card{background:var(--erp-surface);border:1px solid var(--erp-border);border-radius:15px;overflow:hidden;margin-bottom:16px;box-shadow:0 3px 12px rgba(15,35,65,.045)}
.erp-card-hdr{background:#fff;border-bottom:1px solid #edf1f7;padding:15px 18px;display:flex;align-items:center;justify-content:space-between;gap:8px}
.erp-card-title{font-size:12px;font-weight:750;color:#243b5a;text-transform:uppercase;letter-spacing:.055em;display:flex;align-items:center;gap:8px}
.erp-card-body{padding:18px}
.info-row{display:flex;justify-content:space-between;align-items:center;gap:12px;padding:10px 0;border-bottom:1px solid #f1f4f8;font-size:12px;color:var(--erp-ink-muted)}
.info-row:last-child{border-bottom:none}
.info-val{font-weight:700;color:var(--erp-ink);text-align:right}
.info-col{padding:0 14px;border-right:1px solid #edf1f7}
.info-col:last-child{border-right:none}
.stock-hero{padding:20px;border-radius:13px;display:flex;align-items:center;justify-content:space-between;margin-bottom:16px}
.stock-hero-num{font-family:var(--font-mono);font-size:40px;font-weight:900;line-height:1;letter-spacing:-.04em}
.stock-hero-label{font-size:12px;color:var(--erp-ink-muted);margin-top:6px}
.stock-bar-wrap{margin-bottom:16px}
.stock-bar-labels{display:flex;justify-content:space-between;gap:8px;font-size:10px;color:var(--erp-ink-muted);margin-bottom:7px}
.stock-bar{height:9px;background:#e8edf4;border-radius:99px;overflow:hidden}
.stock-bar-fill{height:100%;border-radius:99px;transition:width .4s}
.status-badge{display:inline-flex;align-items:center;gap:4px;font-size:10px;font-weight:750;padding:5px 10px;border-radius:99px;white-space:nowrap}
.sb-ok{background:var(--erp-ok-bg);color:var(--erp-ok);border:1px solid #bbf7d0}
.sb-warn{background:var(--erp-warn-bg);color:var(--erp-warn);border:1px solid #fed7aa}
.sb-low{background:var(--erp-danger-bg);color:var(--erp-danger);border:1px solid #fecaca}
.field{display:flex;flex-direction:column;gap:6px;margin-bottom:13px}
.flabel{font-size:10px;font-weight:750;color:#64748b;text-transform:uppercase;letter-spacing:.065em}
.finput,.fselect,.ftarea{padding:10px 12px;border:1px solid #dbe3ef;border-radius:9px;font-size:13px;color:var(--erp-ink);background:#fbfcff;outline:none;width:100%;font-family:var(--font-ui);transition:border-color .15s,box-shadow .15s}
.finput:focus,.fselect:focus,.ftarea:focus{border-color:var(--erp-accent);box-shadow:0 0 0 3px rgba(37,99,235,.10)}
.ftarea{resize:vertical;min-height:82px}
.finput-qty{padding:13px;border:1px solid #bbf7d0;border-radius:10px;font-size:27px;font-weight:800;text-align:center;outline:none;width:100%;font-family:var(--font-mono);color:var(--erp-ok);background:#f0fdf4;transition:border-color .15s}
.finput-qty:focus{border-color:var(--erp-ok);box-shadow:0 0 0 3px rgba(21,128,61,.10)}
.alert-ok{background:#f0fdf4;color:#166534;border:1px solid #bbf7d0;border-radius:10px;padding:11px 15px;font-size:12px;font-weight:550;margin-bottom:1rem;display:flex;align-items:center;gap:8px}
.alert-err{background:#fef2f2;color:#b91c1c;border:1px solid #fecaca;border-radius:10px;padding:11px 15px;font-size:12px;margin-bottom:1rem}

.hist-table{width:100%;border-collapse:collapse;font-size:12px;min-width:560px;}
.hist-table th{background:#f8fafc;color:var(--erp-ink-muted);font-size:10px;font-weight:750;text-transform:uppercase;letter-spacing:.055em;padding:12px 14px;text-align:left;border-bottom:1px solid var(--erp-border);white-space:nowrap;}
.hist-table td{padding:12px 14px;border-bottom:1px solid #f1f4f8;color:var(--erp-ink);vertical-align:middle;}
.hist-table tbody tr:hover td{background:#f8fbff;}
.hist-table tfoot td{background:#f8fafc;font-weight:750;color:var(--erp-accent);border-top:1px solid var(--erp-border);}
.tipo-entrada{display:inline-flex;align-items:center;font-size:10px;font-weight:750;padding:5px 9px;border-radius:7px;background:var(--erp-ok-bg);color:var(--erp-ok);border:1px solid #bbf7d0;white-space:nowrap;}
.pager{display:flex;gap:5px;align-items:center;flex-wrap:wrap;}
.pager a,.pager span{padding:6px 10px;border:1px solid var(--erp-border);border-radius:7px;font-size:11px;text-decoration:none;color:var(--erp-ink-muted);background:#fff;}
.pager a:hover{background:#f8fafc;border-color:#cbd5e1;}
.pager .active-page{background:var(--erp-accent);color:#fff;border-color:var(--erp-accent);}
.pager .disabled{color:#cbd5e1;cursor:default;}

@media(max-width:1050px){.main-layout{grid-template-columns:minmax(0,1fr) 320px}}
@media(max-width:900px){.main-layout{grid-template-columns:1fr}.kpis{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:600px){
    .body{padding:1rem .75rem}
    .page-hdr{align-items:flex-start}
    .page-title{font-size:20px}
    .kpis{gap:8px}
    .kpi{padding:13px;min-height:96px}
    .kpi-val{font-size:21px}
    .kpi-icon{font-size:24px;right:10px}
    .erp-card-body{padding:14px}
    .erp-card-hdr{padding:13px 14px}
    .stock-hero-num{font-size:34px}
    .info-col{padding:0 8px}
}
@media(max-width:390px){.kpis{grid-template-columns:1fr 1fr}.kpi-label{font-size:9px}.info-row{font-size:11px}}
</style>

<div class="page">

<div class="body">

{{-- Alertas --}}
@if(session('success'))
<div class="alert-ok">✅ {{ session('success') }}</div>
@endif
@if($errors->any())
<div class="alert-err">
    ⚠️ <strong>Error:</strong>
    <ul style="margin:.4rem 0 0 1rem;padding:0;">
        @foreach($errors->all() as $e)<li style="font-size:11px;">{{ $e }}</li>@endforeach
    </ul>
</div>
@endif

{{-- Header --}}
<div class="page-hdr">
    <div>
        <div class="page-title">{{ $raw_material->name }}</div>
        <div class="page-sub">
            Código: <strong>{{ $raw_material->code }}</strong> ·
            Categoría: {{ $raw_material->category ?? '—' }} ·
            Proveedor: {{ $raw_material->supplier ?? '—' }}
        </div>
    </div>
    <div style="display:flex;gap:7px;flex-wrap:wrap;">
        <a href="{{ route('raw-materials.edit', $raw_material) }}" class="btn btn-ghost">✏️ Editar</a>
        <a href="{{ route('raw-materials.index') }}" class="btn btn-ghost">← Volver</a>
    </div>
</div>

{{-- KPIs --}}
@php
    $statusClass = match($raw_material->status) {
        'DISPONIBLE' => 'var(--erp-ok)',
        'STOCK_BAJO' => '#f59e0b',
        default      => 'var(--erp-danger)',
    };
    $pct = $raw_material->minimum_stock > 0
        ? min(100, round(($raw_material->stock / ($raw_material->minimum_stock * 2)) * 100))
        : 100;
    $ratio = $totalEntradas > 0
        ? round(($totalConsumido / $totalEntradas) * 100, 1)
        : 0;
@endphp
<div class="kpis">
    <div class="kpi" style="border-left-color:{{ $statusClass }};">
        <div class="kpi-icon">📦</div>
        <div class="kpi-label">Stock actual</div>
        <div class="kpi-val" style="color:{{ $statusClass }};">{{ number_format($raw_material->stock) }}</div>
        <div class="kpi-sub">{{ $raw_material->unit }}</div>
    </div>
    <div class="kpi" style="border-left-color:var(--erp-ok);">
        <div class="kpi-icon">📥</div>
        <div class="kpi-label">Total ingresado</div>
        <div class="kpi-val" style="color:var(--erp-ok);">{{ number_format($totalEntradas) }}</div>
        <div class="kpi-sub">{{ $raw_material->unit }} acumulado</div>
    </div>
    <div class="kpi" style="border-left-color:var(--erp-danger);">
        <div class="kpi-icon">🏭</div>
        <div class="kpi-label">Total consumido</div>
        <div class="kpi-val" style="color:var(--erp-danger);">{{ number_format($totalConsumido) }}</div>
        <div class="kpi-sub">en producción finalizada</div>
    </div>
    <div class="kpi" style="border-left-color:var(--erp-accent);">
        <div class="kpi-icon">📊</div>
        <div class="kpi-label">% consumido</div>
        <div class="kpi-val" style="color:var(--erp-accent);">{{ $ratio }}%</div>
        <div class="kpi-sub">del total ingresado</div>
    </div>
</div>

{{-- Layout principal --}}
<div class="main-layout">

    {{-- ── COLUMNA IZQUIERDA ── --}}
    <div>

        {{-- Datos del material --}}
        <div class="erp-card">
            <div class="erp-card-hdr">
                <div class="erp-card-title">📋 Datos del material</div>
                @php
                    $badgeClass = match($raw_material->status) {
                        'DISPONIBLE' => 'sb-ok',
                        'STOCK_BAJO' => 'sb-warn',
                        default      => 'sb-low',
                    };
                    $badgeLabel = match($raw_material->status) {
                        'DISPONIBLE' => '✅ Disponible',
                        'STOCK_BAJO' => '⚠️ Stock bajo',
                        default      => '🔴 Agotado',
                    };
                @endphp
                <span class="status-badge {{ $badgeClass }}">{{ $badgeLabel }}</span>
            </div>
            <div class="erp-card-body">

                {{-- Stock hero --}}
                <div class="stock-hero" style="background:{{ $raw_material->status === 'DISPONIBLE' ? 'var(--erp-ok-bg)' : ($raw_material->status === 'STOCK_BAJO' ? 'var(--erp-warn-bg)' : 'var(--erp-danger-bg)') }};">
                    <div>
                        <div class="stock-hero-num" style="color:{{ $statusClass }};">
                            {{ number_format($raw_material->stock) }}
                        </div>
                        <div class="stock-hero-label">{{ $raw_material->unit }} disponibles en inventario</div>
                    </div>
                    <div style="font-size:40px;opacity:.2;">📦</div>
                </div>

                {{-- Barra de nivel --}}
                <div class="stock-bar-wrap">
                    <div class="stock-bar-labels">
                        <span>0</span>
                        <span style="color:var(--erp-warn);">Mínimo: {{ $raw_material->minimum_stock }}</span>
                        <span>{{ $raw_material->minimum_stock * 2 }}</span>
                    </div>
                    <div class="stock-bar">
                        <div class="stock-bar-fill" style="width:{{ $pct }}%;background:{{ $statusClass }};"></div>
                    </div>
                </div>

                {{-- Info grid --}}
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:0;">
                    <div class="info-col">
                        <div class="info-row"><span>Código</span><span class="info-val" style="font-family:var(--font-mono);">{{ $raw_material->code }}</span></div>
                        <div class="info-row"><span>Categoría</span><span class="info-val">{{ $raw_material->category ?? '—' }}</span></div>
                        <div class="info-row"><span>Unidad</span><span class="info-val">{{ $raw_material->unit }}</span></div>
                    </div>
                    <div class="info-col">
                        <div class="info-row"><span>Proveedor</span><span class="info-val">{{ $raw_material->supplier ?? '—' }}</span></div>
                        <div class="info-row"><span>Color</span><span class="info-val">{{ $raw_material->color ?? '—' }}</span></div>
                        <div class="info-row"><span>Stock mínimo</span><span class="info-val">{{ $raw_material->minimum_stock }}</span></div>
                    </div>
                </div>

                @if($raw_material->notes)
                <div style="margin-top:10px;background:#f8fafc;border:1px solid var(--erp-border);border-radius:3px;padding:8px 10px;font-size:12px;color:var(--erp-ink-muted);">
                    📝 {{ $raw_material->notes }}
                </div>
                @endif

            </div>
        </div>

        {{-- Historial de entradas --}}
        <div class="erp-card">
            <div class="erp-card-hdr">
                <div class="erp-card-title">📥 Historial de entradas</div>
                <span style="font-size:11px;color:var(--erp-ink-muted);">{{ $entradas->total() }} registros</span>
            </div>
            <div style="overflow-x:auto;">
                <table class="hist-table">
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Proveedor</th>
                            <th style="text-align:right;">Cantidad</th>
                            <th>Observación</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($entradas as $entrada)
                        <tr>
                            <td style="white-space:nowrap;color:var(--erp-ink-muted);">
                                {{ $entrada->created_at->format('d/m/Y') }}
                            </td>
                            {{-- 👉 AJUSTA: si tu campo se llama distinto a 'supplier' --}}
                            <td>{{ $entrada->supplier ?? '—' }}</td>
                            {{-- 👉 AJUSTA: si tu campo se llama distinto a 'quantity' --}}
                            <td style="text-align:right;">
                                <span class="tipo-entrada">+{{ number_format($entrada->quantity) }} {{ $raw_material->unit }}</span>
                            </td>
                            {{-- 👉 AJUSTA: si tu campo se llama distinto a 'observation' --}}
                            <td style="color:var(--erp-ink-muted);font-size:11px;max-width:200px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                                {{ $entrada->observation ?? '—' }}
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="4" style="text-align:center;padding:24px;color:#94a3b8;">
                                📭 Sin entradas registradas aún
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                    @if($entradas->total() > 0)
                    <tfoot>
                        <tr>
                            <td colspan="2" style="text-align:right;color:var(--erp-ink-muted);">TOTAL INGRESADO</td>
                            <td style="text-align:right;">{{ number_format($totalEntradas) }} {{ $raw_material->unit }}</td>
                            <td></td>
                        </tr>
                    </tfoot>
                    @endif
                </table>
            </div>

            {{-- Paginador --}}
            @if($entradas->hasPages())
            <div style="padding:10px 14px;border-top:1px solid var(--erp-border);">
                <div class="pager">
                    @if($entradas->onFirstPage())
                        <span class="disabled">‹</span>
                    @else
                        <a href="{{ $entradas->previousPageUrl() }}">‹</a>
                    @endif

                    @foreach($entradas->getUrlRange(max(1,$entradas->currentPage()-2), min($entradas->lastPage(),$entradas->currentPage()+2)) as $page => $url)
                        @if($page == $entradas->currentPage())
                            <span class="active-page">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}">{{ $page }}</a>
                        @endif
                    @endforeach

                    @if($entradas->hasMorePages())
                        <a href="{{ $entradas->nextPageUrl() }}">›</a>
                    @else
                        <span class="disabled">›</span>
                    @endif
                </div>
            </div>
            @endif
        </div>


    </div>{{-- /.left --}}

    {{-- ── COLUMNA DERECHA ── --}}
    <div>

        {{-- Formulario de entrada --}}
        <div class="erp-card">
            <div class="erp-card-hdr" style="background:#e8f5ee;border-color:#b7dfca;">
                <div class="erp-card-title" style="color:var(--erp-ok);">📥 Registrar entrada</div>
            </div>
            <div class="erp-card-body">
                {{-- 👉 AJUSTA: cambia la ruta si la tuya se llama distinto --}}
                <form method="POST" action="{{ route('raw-material-entries.store') }}">
                    @csrf
                    <input type="hidden" name="raw_material_id" value="{{ $raw_material->id }}">

                    <div class="field">
                        <label class="flabel">Cantidad <span style="color:var(--erp-danger);">*</span></label>
                        <input type="number" step="0.01" name="quantity"
                            class="finput-qty" placeholder="0" required
                            value="{{ old('quantity') }}">
                        <span style="font-size:10px;color:#94a3b8;margin-top:2px;">{{ $raw_material->unit }}</span>
                    </div>

                    <div class="field">
                        <label class="flabel">Proveedor <span style="color:var(--erp-danger);">*</span></label>
                        <input type="text" name="supplier" class="finput"
                            value="{{ old('supplier', $raw_material->supplier) }}"
                            placeholder="Nombre del proveedor" required>
                    </div>

                    <div class="field">
                        <label class="flabel">Observación</label>
                        <textarea name="observation" class="ftarea"
                            placeholder="Número de guía, lote, condiciones...">{{ old('observation') }}</textarea>
                    </div>

                    <button type="submit" class="btn btn-ok" style="width:100%;justify-content:center;">
                        📥 Registrar entrada
                    </button>
                </form>
            </div>
        </div>

        {{-- Resumen rápido --}}
        <div class="erp-card">
            <div class="erp-card-hdr">
                <div class="erp-card-title">📊 Resumen</div>
            </div>
            <div class="erp-card-body">
                <div class="info-row"><span>Stock actual</span><span class="info-val" style="color:{{ $statusClass }};">{{ number_format($raw_material->stock) }} {{ $raw_material->unit }}</span></div>
                <div class="info-row"><span>Stock mínimo</span><span class="info-val">{{ $raw_material->minimum_stock }} {{ $raw_material->unit }}</span></div>
                <div class="info-row"><span>Total entradas</span><span class="info-val" style="color:var(--erp-ok);">{{ number_format($totalEntradas) }}</span></div>
                <div class="info-row"><span>Total consumido</span><span class="info-val" style="color:var(--erp-danger);">{{ number_format($totalConsumido) }}</span></div>
                <div class="info-row"><span>Producciones</span><span class="info-val">{{ $produccionesUsadas->count() }}</span></div>
                @php $faltante = max(0, $raw_material->minimum_stock - $raw_material->stock); @endphp
                @if($faltante > 0)
                <div style="margin-top:10px;background:var(--erp-danger-bg);border:1px solid #f3c7c4;border-radius:3px;padding:8px 10px;font-size:11px;color:var(--erp-danger);">
                    ⚠️ Faltan <strong>{{ number_format($faltante) }} {{ $raw_material->unit }}</strong> para alcanzar el stock mínimo.
                </div>
                @endif
            </div>
        </div>

        {{-- Acciones --}}
        <div class="erp-card">
            <div class="erp-card-hdr">
                <div class="erp-card-title">⚙️ Acciones</div>
            </div>
            <div class="erp-card-body" style="display:flex;flex-direction:column;gap:7px;">
                <a href="{{ route('raw-materials.edit', $raw_material) }}" class="btn btn-ghost" style="width:100%;justify-content:center;">
                    ✏️ Editar información
                </a>
                <a href="{{ route('raw-materials.index') }}" class="btn btn-ghost" style="width:100%;justify-content:center;">
                    ← Volver al listado
                </a>
                <form method="POST" action="{{ route('raw-materials.destroy', $raw_material) }}"
                    onsubmit="return confirm('¿Desactivar {{ $raw_material->name }}? No se eliminará del historial.')">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn" style="width:100%;justify-content:center;background:var(--erp-danger-bg);color:var(--erp-danger);border:1px solid #f3c7c4;">
                        🗑 Desactivar material
                    </button>
                </form>
            </div>
        </div>

    </div>{{-- /.right --}}

</div>{{-- /.main-layout --}}
</div>{{-- /.body --}}
</div>{{-- /.page --}}

@endsection