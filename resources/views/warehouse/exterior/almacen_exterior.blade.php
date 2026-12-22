@extends('layouts.app')

@section('content')
@php
    /*
     * Vista inicial del Almacén Externo.
     * Las ubicaciones se presentan como estructura visual; en la siguiente etapa
     * se conectarán con las tablas y consultas del inventario externo.
     */
    $totalSlots = $totalSlots ?? 56;
    $ocupados = $ocupados ?? 0;
    $libres = $libres ?? $totalSlots;
    $productosDistintos = $productosDistintos ?? 0;
    $alertas = $alertas ?? 0;

    $slotsMapa = [
        ['A1-01','B1-01','C1-01','D1-01','E1-01','F1-01','G1-01','H1-01','I1-01','K1-01','L1-01'],
        ['A2-01','B2-01','C2-01','D2-01','E2-01','F2-01','G2-01','H2-01','I2-01','J2-01','K2-01'],
        ['A4-01','B4-01','C4-01','D4-01','E4-01','F4-01','G4-01','H4-01'],
    ];
    $lateralesK = ['K4-01','K5-01','K6-01','K8-01','K9-01','K10-01','K11-01','K12-01','K13-01','K14-01'];
    $lateralesJ = ['J7-01','J8-01','J11-01','J12-01','J13-01','J14-01','J15-01'];
@endphp

<style>
    .ae-page{--ae-navy:#17365d;--ae-blue:#155eef;--ae-line:#d9e1ec;--ae-muted:#64748b;--ae-ink:#0f172a;background:#f3f6fb;min-height:100vh;padding:16px;color:#263449}
    .ae-head{display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap;margin-bottom:14px}
    .ae-title{font-size:23px;font-weight:750;color:var(--ae-navy);margin:0}.ae-sub{font-size:12px;color:var(--ae-muted);margin:3px 0 0}
    .ae-tabs{display:flex;gap:3px;padding:3px;border:1px solid var(--ae-line);border-radius:10px;background:#fff}
    .ae-tab{display:inline-flex;align-items:center;gap:8px;padding:9px 15px;border-radius:7px;text-decoration:none;font-size:12px;font-weight:700;color:#334155;white-space:nowrap}
    .ae-tab.active{background:#155eef;color:#fff}.ae-tab:not(.active):hover{background:#eff6ff;color:#1d4ed8}
    .ae-tools{display:flex;align-items:center;gap:10px;flex-wrap:wrap}.ae-select{border:1px solid var(--ae-line);border-radius:9px;background:#fff;padding:9px 12px;font-size:12px;color:#334155}.ae-clock{font-size:11px;color:var(--ae-muted)}
    .ae-kpis{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:11px;margin-bottom:14px}.ae-kpi{display:flex;align-items:center;gap:11px;background:#fff;border:1px solid var(--ae-line);border-radius:12px;padding:12px;min-width:0}.ae-kpi-icon{width:36px;height:36px;display:grid;place-items:center;border-radius:10px;background:#eff6ff;color:#2563eb;font-size:18px;flex:none}.ae-kpi-label{font-size:10px;color:var(--ae-muted)}.ae-kpi-value{font-size:20px;line-height:1.2;font-weight:750;color:#101828}.ae-kpi-sub{font-size:10px;color:var(--ae-muted)}
    .ae-layout{display:grid;grid-template-columns:minmax(0,1fr) 330px;gap:13px;align-items:stretch}.ae-card{background:#fff;border:1px solid var(--ae-line);border-radius:13px;box-shadow:0 1px 3px #0f172a0a}.ae-map-card{padding:13px;min-width:0}.ae-map-scroll{overflow-x:auto}.ae-map{min-width:900px;min-height:580px;position:relative;display:grid;grid-template-columns:minmax(0,1fr) 78px;grid-template-rows:34px 44px 44px 48px 44px minmax(260px,1fr);gap:5px;padding:10px;background:#f8fafc;border:1px solid #cbd5e1;border-radius:12px}
    .ae-colheads{grid-column:1/3;display:grid;grid-template-columns:repeat(11,minmax(0,1fr));gap:5px;align-items:center;text-align:center;font-size:12px;font-weight:800;color:#111827}.ae-row{display:grid;grid-template-columns:repeat(11,minmax(0,1fr));gap:5px;grid-column:1;align-items:stretch}.ae-slot{min-width:0;min-height:35px;border:1px solid #86efac;background:#dcfce7;color:#166534;border-radius:7px;display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:750;cursor:pointer;transition:.12s}.ae-slot:hover{transform:translateY(-1px);box-shadow:0 3px 8px #0f172a1c}.ae-slot.empty{background:#f8fafc;border:1px dashed #cbd5e1;color:#94a3b8}.ae-slot.partial{background:#fef3c7;border-color:#fcd34d;color:#92400e}.ae-slot.alert{background:#fee2e2;border-color:#fca5a5;color:#991b1b}.ae-slot.selected{outline:2px solid #2563eb;outline-offset:2px}
    .ae-aisle{grid-column:1/3;display:flex;align-items:center;justify-content:center;gap:18px;background:repeating-linear-gradient(90deg,#edf2f8 0,#edf2f8 12px,#f8fafc 12px,#f8fafc 24px);border:1px dashed #cbd5e1;border-radius:8px;color:#475569;font-size:12px;font-weight:800;letter-spacing:.03em}.ae-aisle .arrow{font-size:20px;color:#94a3b8}
    .ae-row-four{grid-template-columns:repeat(8,minmax(0,1fr));grid-column:1}.ae-row-four .ae-slot{min-height:36px}.ae-h5{position:absolute;left:60%;top:242px;width:82px;min-height:35px}.ae-map-lower{grid-column:1;display:grid;grid-template-columns:minmax(0,1fr) 145px 78px;gap:8px;min-height:260px}.ae-finished{border:2px solid #94a3b8;border-radius:10px;background:linear-gradient(145deg,#eaf2fc,#dce7f5);display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;padding:15px;color:#102d5b;min-height:260px}.ae-finished .symbol{font-size:40px;line-height:1}.ae-finished strong{font-size:19px;max-width:260px;line-height:1.2}.ae-finished .pallet-art{font-size:42px;margin-top:18px}.ae-labels{border:2px solid #94a3b8;border-radius:10px;background:#e8edf5;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;color:#102d5b;padding:10px}.ae-labels .symbol{font-size:27px}.ae-labels strong{font-size:13px;line-height:1.2}.ae-j-stack{display:flex;flex-direction:column;justify-content:space-around;gap:5px}.ae-k-stack{grid-column:2;grid-row:4/7;display:flex;flex-direction:column;justify-content:space-between;gap:5px;padding:3px 0}.ae-side-aisle{position:absolute;right:92px;top:205px;bottom:20px;width:58px;border-left:1px dashed #cbd5e1;border-right:1px dashed #cbd5e1;display:flex;align-items:center;justify-content:center;writing-mode:vertical-rl;transform:none;color:#64748b;font-size:11px;font-weight:800;pointer-events:none}.ae-panel{padding:15px;display:flex;flex-direction:column;gap:11px}.ae-panel-title{font-size:15px;font-weight:800;color:#101828;margin:0}.ae-selected{border:1px solid #86efac;background:#f0fdf4;border-radius:9px;padding:9px 11px;font-size:18px;font-weight:800;color:#166534}.ae-meta{display:grid;grid-template-columns:1fr 1fr;gap:8px;padding:10px;background:#f8fafc;border:1px solid var(--ae-line);border-radius:9px;font-size:11px}.ae-meta span{display:block;color:var(--ae-muted);font-size:10px}.ae-meta strong{color:#101828}.ae-section{font-size:12px;font-weight:800;color:#101828;margin:0}.ae-empty{padding:17px 10px;text-align:center;border:1px dashed var(--ae-line);border-radius:9px;color:var(--ae-muted);font-size:11px}.ae-action{border:1px solid #cbd5e1;background:#fff;border-radius:8px;padding:10px 12px;font-size:12px;font-weight:750;color:#0f172a;text-align:center}.ae-action.primary{background:#155eef;border-color:#155eef;color:#fff}.ae-action:disabled{opacity:.55;cursor:not-allowed}.ae-legend{border-top:1px solid var(--ae-line);padding-top:10px}.ae-legend-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:6px;margin-top:8px}.ae-legend-item{text-align:center;border-radius:8px;padding:9px 3px;font-size:10px;font-weight:700}.ae-legend-item span{display:block;font-size:17px;margin-bottom:3px}.ae-legend-item.ok{background:#f0fdf4;color:#15803d}.ae-legend-item.partial{background:#fffbeb;color:#b45309}.ae-legend-item.free{background:#eff6ff;color:#2563eb}.ae-legend-item.alert{background:#fff1f2;color:#e11d48}
    @media(max-width:1250px){.ae-layout{grid-template-columns:1fr}.ae-panel{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));align-items:start}.ae-panel .ae-panel-title,.ae-panel .ae-selected,.ae-panel .ae-legend{grid-column:1/-1}}
    @media(max-width:760px){.ae-page{padding:10px}.ae-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}.ae-head{align-items:flex-start}.ae-tabs{width:100%;overflow:auto}.ae-tab{flex:1;justify-content:center}.ae-panel{display:flex}}
</style>

<div class="ae-page">
    <div class="ae-head">
        <div>
            <h1 class="ae-title">Mapa del Almacén</h1>
            <p class="ae-sub">Selecciona una ubicación para consultar o asignar mercadería.</p>
        </div>
        <nav class="ae-tabs" aria-label="Mapas de almacén">
            <a class="ae-tab" href="{{ url('/warehouse') }}">▣ Almacén de producto terminado</a>
            <a class="ae-tab active" href="{{ url('/warehouse/exterior') }}" aria-current="page">▤ Almacén exterior</a>
        </nav>
        <div class="ae-tools">
            <select class="ae-select" id="aeSectorFilter" onchange="aeFilter(this.value)">
                <option value="all">Todos los sectores</option>
                <option value="racks">Racks</option>
                <option value="finished">Producto terminado</option>
                <option value="labels">Etiquetas</option>
            </select>
            <span class="ae-clock">{{ now()->format('d/m/Y H:i') }}</span>
        </div>
    </div>

    <div class="ae-kpis">
        <div class="ae-kpi"><div class="ae-kpi-icon">⬡</div><div><div class="ae-kpi-label">Total espacios</div><div class="ae-kpi-value">{{ $totalSlots }}</div></div></div>
        <div class="ae-kpi"><div class="ae-kpi-icon" style="background:#f0fdf4;color:#16a34a">✓</div><div><div class="ae-kpi-label">Ocupados</div><div class="ae-kpi-value">{{ $ocupados }}</div><div class="ae-kpi-sub">{{ $totalSlots ? round($ocupados / $totalSlots * 100, 1) : 0 }} %</div></div></div>
        <div class="ae-kpi"><div class="ae-kpi-icon" style="background:#f1f5f9;color:#64748b">▦</div><div><div class="ae-kpi-label">Libres</div><div class="ae-kpi-value">{{ $libres }}</div><div class="ae-kpi-sub">{{ $totalSlots ? round($libres / $totalSlots * 100, 1) : 0 }} %</div></div></div>
        <div class="ae-kpi"><div class="ae-kpi-icon" style="background:#f5f3ff;color:#7c3aed">◇</div><div><div class="ae-kpi-label">Productos distintos</div><div class="ae-kpi-value">{{ $productosDistintos }}</div></div></div>
        <div class="ae-kpi"><div class="ae-kpi-icon" style="background:#fff1f2;color:#e11d48">△</div><div><div class="ae-kpi-label">Alertas</div><div class="ae-kpi-value">{{ $alertas }}</div><div class="ae-kpi-sub">Vencidas o por vencer</div></div></div>
    </div>

    <div class="ae-layout">
        <section class="ae-card ae-map-card">
            <div class="ae-map-scroll">
                <div class="ae-map" id="aeMap">
                    <div class="ae-colheads"><span>A</span><span>B</span><span>C</span><span>D</span><span>E</span><span>F</span><span>G</span><span>H</span><span>I</span><span>J</span><span>K/L</span></div>
                    <div class="ae-row" data-zone="racks">
                        @foreach($slotsMapa[0] as $code)<button type="button" class="ae-slot empty" data-code="{{ $code }}" onclick="aeSelect(this)">{{ $code }}</button>@endforeach
                    </div>
                    <div class="ae-row" data-zone="racks">
                        @foreach($slotsMapa[1] as $code)<button type="button" class="ae-slot empty" data-code="{{ $code }}" onclick="aeSelect(this)">{{ $code }}</button>@endforeach
                    </div>
                    <div class="ae-aisle"><span class="arrow">←</span> PASADIZO PRINCIPAL <span class="arrow">→</span></div>
                    <div class="ae-row ae-row-four" data-zone="racks">
                        @foreach($slotsMapa[2] as $code)<button type="button" class="ae-slot empty" data-code="{{ $code }}" onclick="aeSelect(this)">{{ $code }}</button>@endforeach
                    </div>
                    <button type="button" class="ae-slot empty ae-h5" data-code="H5-01" onclick="aeSelect(this)">H5-01</button>
                    <div class="ae-map-lower">
                        <div class="ae-finished" data-zone="finished"><div class="symbol">▱</div><strong>Almacén de producto terminado</strong><div class="pallet-art">📦 📦 📦</div></div>
                        <div class="ae-labels" data-zone="labels"><div class="symbol">▤</div><strong>Almacén de etiquetas</strong></div>
                        <div class="ae-j-stack" data-zone="racks">
                            @foreach($lateralesJ as $code)<button type="button" class="ae-slot empty" data-code="{{ $code }}" onclick="aeSelect(this)">{{ $code }}</button>@endforeach
                        </div>
                    </div>
                    <div class="ae-k-stack" data-zone="racks">
                        @foreach($lateralesK as $code)<button type="button" class="ae-slot empty" data-code="{{ $code }}" onclick="aeSelect(this)">{{ $code }}</button>@endforeach
                    </div>
                    <div class="ae-side-aisle">PASADIZO LATERAL</div>
                </div>
            </div>
            <div class="ae-legend">
                <p class="ae-section">Leyenda de estado</p>
                <div class="ae-legend-grid">
                    <div class="ae-legend-item ok"><span>▱</span>Ocupado</div>
                    <div class="ae-legend-item partial"><span>▱</span>Parcial</div>
                    <div class="ae-legend-item free"><span>▱</span>Libre</div>
                    <div class="ae-legend-item alert"><span>▱</span>Alerta</div>
                </div>
            </div>
        </section>

        <aside class="ae-card ae-panel">
            <h2 class="ae-panel-title">Ubicación seleccionada</h2>
            <div class="ae-selected" id="aeSelectedCode">Selecciona una pallet</div>
            <div class="ae-meta">
                <div><span>Estado</span><strong id="aeStatus">Sin seleccionar</strong></div>
                <div><span>Tipo</span><strong id="aeType">—</strong></div>
                <div><span>Contenido</span><strong id="aeContents">—</strong></div>
                <div><span>Código</span><strong id="aeCodeMeta">—</strong></div>
            </div>
            <p class="ae-section">Mercadería en la ubicación</p>
            <div class="ae-empty" id="aeInventory">Selecciona una ubicación para consultar su contenido.</div>
            <button type="button" class="ae-action primary" disabled title="Se conectará en la siguiente etapa">＋ Asignar materia prima / producto terminado</button>
            <button type="button" class="ae-action" disabled title="Se conectará en la siguiente etapa">↓ Retirar mercadería</button>
            <button type="button" class="ae-action" disabled title="Se conectará en la siguiente etapa">◷ Ver historial</button>
            <div class="ae-legend">
                <p class="ae-section">Reglas de operación</p>
                <div class="ae-empty" style="text-align:left;line-height:1.6">
                    <b>Materias primas:</b> se asignan por cantidad y se descuentan al confirmar producción, empezando por la asignación más antigua (FIFO).<br><br>
                    <b>Productos terminados:</b> se registran con cantidad, lote y vencimiento.
                </div>
            </div>
        </aside>
    </div>
</div>

<script>
function aeSelect(button) {
    document.querySelectorAll('.ae-slot.selected').forEach(el => el.classList.remove('selected'));
    button.classList.add('selected');
    const code = button.dataset.code;
    document.getElementById('aeSelectedCode').textContent = code;
    document.getElementById('aeStatus').textContent = 'Libre';
    document.getElementById('aeType').textContent = 'Pallet';
    document.getElementById('aeContents').textContent = 'Sin mercadería';
    document.getElementById('aeCodeMeta').textContent = code;
    document.getElementById('aeInventory').textContent = 'Esta ubicación todavía no tiene mercadería asignada.';
}
function aeFilter(zone) {
    document.querySelectorAll('#aeMap [data-zone]').forEach(el => {
        el.style.opacity = zone === 'all' || el.dataset.zone === zone ? '1' : '.22';
    });
}
</script>
@endsection
