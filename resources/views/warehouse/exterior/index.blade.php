@extends('layouts.app')
@section('content')
@php
    $esAdmin = auth()->user()->role === 'admin';
    $filaGrid = [1=>1, 2=>2, 3=>3, 4=>4, 5=>5, 6=>7, 7=>8, 8=>9, 9=>10, 10=>11, 11=>12, 12=>13, 13=>14, 14=>15];
    $columnas = ['A','B','C','D','E','F','G','H','I','J','L'];
    $mapa = $ubicaciones->keyBy('id')->map(fn ($u) => [
        'codigo' => $u->etiqueta, 'nivel' => $u->nivel, 'fila' => $u->tipo === 'AREA' ? '—' : $u->espacio,
        'columna' => $u->tipo === 'AREA' ? 'Sector C' : $u->fila, 'estado' => $u->visual,
        'parcial' => $u->estado === 'PARCIAL', 'items' => $u->items,
    ]);
    $pct = fn ($n) => $resumen['ubicaciones'] ? round($n * 100 / $resumen['ubicaciones'], 1) : 0;
@endphp
<style>
.ax{background:#f3f6fb;min-height:100vh;padding:18px;color:#334155}
.ax *{box-sizing:border-box}
.ax-head{display:flex;align-items:center;gap:14px;flex-wrap:wrap}
.ax h1{font-size:22px;font-weight:800;color:#0f1f4b;margin:0}
.ax-tabs{display:flex;flex-wrap:wrap}
.ax-tabs>*{border:1px solid #cbd5e1;background:#fff;padding:8px 18px;font-size:12px;font-weight:700;color:#334155;text-decoration:none;cursor:pointer}
.ax-tabs>:first-child{border-radius:8px 0 0 8px}.ax-tabs>:last-child{border-radius:0 8px 8px 0}
.ax-tabs>.on{background:#1d5ff0;border-color:#1d5ff0;color:#fff}
.ax-tools{margin-left:auto;display:flex;gap:10px;align-items:center;flex-wrap:wrap;font-size:11px}
.ax select,.ax input{border:1px solid #cbd5e1;border-radius:8px;padding:7px 10px;font-size:12px;background:#fff;width:100%}
.ax-sub{font-size:12px;color:#64748b;margin:4px 0 12px}
.ax-kpis{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:10px;margin-bottom:12px}
.ax-card{background:#fff;border:1px solid #e2e8f0;border-radius:10px}
.ax-kpi{padding:10px 14px;font-size:11px;display:flex;gap:12px;align-items:center}
.ax-kpi i{width:36px;height:36px;border-radius:9px;display:grid;place-items:center;font-style:normal;font-size:19px}
.ax-kpi b{display:block;font-size:20px;color:#0f172a;font-family:monospace;line-height:1.2}
.ax-layout{display:grid;grid-template-columns:minmax(0,1fr) 320px;gap:12px;align-items:start}
.ax-scroll{overflow-x:auto;padding:12px}
.ax-top{min-width:840px;display:flex;align-items:center}
.ax-top strong{flex:1;text-align:center;font-size:12px;color:#0f1f4b}
.ax-grid{min-width:840px;display:grid;grid-template-columns:30px repeat(11,minmax(0,1fr));grid-template-rows:24px repeat(14,32px);gap:4px}
.ax-grid>span{font-size:11px;font-weight:800;color:#0f172a;display:grid;place-items:center}
.ax-slot{border:1px solid #cbd5e1;border-radius:6px;background:#fff;font:700 11px monospace;color:#334155;cursor:pointer}
.ax .ocupado{background:#dcfce7;border-color:#86efac;color:#14532d}
.ax .parcial{background:#fef9c3;border-color:#fde047;color:#713f12}
.ax .alerta{background:#fee2e2;border-color:#fca5a5;color:#991b1b}
.ax .libre{background:#fff}
.ax-slot.sel,.ax-slot:focus-visible{outline:2px solid #1d5ff0;outline-offset:1px}
.ax-block{display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;border-radius:8px;color:#0f1f4b;font-weight:800}
.ax-aisle{border:1px dashed #cbd5e1;background:#f1f5fd;font-size:12px}
.ax-wh{background:#e2e8f0;border:1px solid #94a3b8;font-size:17px}
.ax-tag{background:#e2e8f0;border:1px solid #94a3b8;font-size:11px}
.ax-void{border:1px dashed #94a3b8;border-radius:6px}
.ax-c{padding:6px 16px;border:1px dashed #94a3b8;border-radius:8px;font-size:11px;font-weight:800;cursor:pointer}
.ax-c small{display:block;font-weight:500;font-size:9px}
.ax .dim{opacity:.18}
.ax-panel{padding:13px}
.ax-panel h3{font-size:13px;font-weight:800;color:#0f172a;margin:10px 0 6px}
.ax-code{border:1px solid #86efac;background:#f0fdf4;border-radius:8px;padding:8px 12px;font:800 16px monospace}
.ax-info{display:flex;gap:16px;align-items:center;font-size:11px;line-height:1.8;padding:8px 0}
.ax-item{display:flex;gap:9px;border:1px solid #e2e8f0;border-radius:8px;padding:8px;font-size:11px;margin-bottom:6px}
.ax-btn{display:block;width:100%;border:1px solid #cbd5e1;border-radius:7px;background:#fff;padding:8px;font-size:12px;font-weight:700;cursor:pointer;margin-top:6px}
.ax-btn.pri{background:#1d5ff0;border-color:#1d5ff0;color:#fff}.ax-btn.red{color:#b91c1c}
.ax-btn:disabled{opacity:.45;cursor:not-allowed}
.ax-legend{display:grid;grid-template-columns:repeat(4,1fr);gap:6px;font-size:9px;text-align:center}
.ax-legend div{border-radius:8px;padding:8px 3px;border:1px solid}
.ax dialog{border:0;border-radius:12px;padding:18px;width:min(620px,95vw);max-height:90vh}
.ax dialog::backdrop{background:#0f172a99}
.ax-row{display:grid;grid-template-columns:repeat(3,1fr);gap:7px;border:1px solid #e2e8f0;border-radius:8px;padding:10px;margin-bottom:8px;font-size:10px}
.ax-row .wide{grid-column:span 2}.ax [hidden]{display:none!important}
@media(max-width:1150px){.ax-layout{grid-template-columns:1fr}}
@media(max-width:520px){.ax-row{grid-template-columns:1fr}.ax-row .wide{grid-column:auto}}
</style>

<div class="ax">
    <div class="ax-head">
        <h1>Mapa del Almacén</h1>
        <nav class="ax-tabs">
            <a href="{{ route('warehouse.index') }}">▣ Almacén de producto terminado</a>
            <a class="on" href="{{ route('warehouse.exterior.index') }}">▤ Almacén exterior</a>
        </nav>
        <div class="ax-tools">
            <div class="ax-tabs">
                <button type="button" class="ax-lv on" onclick="axNivel(1,this)">Nivel 1</button>
                <button type="button" class="ax-lv" onclick="axNivel(2,this)">Nivel 2</button>
            </div>
            <select style="width:auto" onchange="axSector(this.value)">
                <option value="">Todos los sectores</option>
                <option value="A">Sector A - Racks</option>
                <option value="C">Sector C</option>
            </select>
            <span>{{ now('America/Lima')->format('d/m/Y H:i') }}</span>
        </div>
    </div>
    <div class="ax-sub">Haz clic en una ubicación para ver su contenido y asignar partidas</div>

    @if(session('success'))<div class="ax-item" style="background:#ecfdf5;color:#166534">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="ax-item" style="background:#fef2f2;color:#991b1b">{{ session('error') }}</div>@endif
    @if($errors->any())<div class="ax-item" style="background:#fef2f2;color:#991b1b">{{ implode(' ', $errors->all()) }}</div>@endif

    <div class="ax-kpis">
        <div class="ax-card ax-kpi"><i style="background:#eff6ff;color:#2563eb">⬡</i><div>Total slots<b>{{ $resumen['ubicaciones'] }}</b></div></div>
        <div class="ax-card ax-kpi"><i style="background:#f0fdf4;color:#16a34a">✓</i><div>Ocupados<b>{{ $resumen['ocupadas'] }}</b>{{ $pct($resumen['ocupadas']) }} %</div></div>
        <div class="ax-card ax-kpi"><i style="background:#f1f5f9">▦</i><div>Libres<b>{{ $resumen['libres'] }}</b>{{ $pct($resumen['libres']) }} %</div></div>
        <div class="ax-card ax-kpi"><i style="background:#f5f3ff;color:#7c3aed">◈</i><div>Productos distintos<b>{{ $resumen['productos'] }}</b></div></div>
        <div class="ax-card ax-kpi"><i style="background:#fef2f2;color:#dc2626">⚠</i><div>Alertas<b>{{ $resumen['alertas'] }}</b>Vencidas o por vencer</div></div>
    </div>

    <div class="ax-layout">
        <section class="ax-card ax-scroll">
            @foreach([1,2] as $nivel)
            <div class="ax-level" data-level="{{ $nivel }}" @if($nivel === 2) hidden @endif>
                @php $c = $ubicaciones->get("EX-N{$nivel}-SECTOR-C"); @endphp
                <div class="ax-top">
                    <strong>Sector A - Racks</strong>
                    @if($c)
                    <button type="button" class="ax-slot ax-c {{ $c->visual }}" data-id="{{ $c->id }}" data-sector="C" onclick="axSelect({{ $c->id }})">
                        Sector C<small>Disposición libre · Nivel {{ $nivel }}</small>
                    </button>
                    @endif
                </div>
                <div class="ax-grid">
                    @foreach($columnas as $i => $letra)<span style="grid-area:1/{{ $i + 2 }}">{{ $letra }}</span>@endforeach
                    @foreach($filaGrid as $fila => $numero)<span style="grid-area:{{ $fila + 1 }}/1">{{ $numero }}</span>@endforeach

                    <div class="ax-block ax-aisle" style="grid-area:4/2/5/12;flex-direction:row;gap:30px">🚜 <span>– – – –</span> Pasadizo <span>– – – – →</span></div>
                    <div class="ax-block ax-aisle" style="grid-area:5/11/15/12">↑<br>Pasadizo<br>↓</div>
                    <div class="ax-void" style="grid-area:5/5"></div>
                    <div class="ax-block ax-wh" style="grid-area:6/2/16/8"><span style="font-size:42px">📦</span>Almacén de producto<br>terminado<span style="font-size:36px">📦📦📦</span></div>
                    <div class="ax-block ax-tag" style="grid-area:9/8/11/11">🖨<br>Almacén de<br>etiquetas</div>

                    @foreach($plano as $etiqueta => [$col, $fila])
                        @php $u = $ubicaciones->get("EX-N{$nivel}-{$etiqueta}"); @endphp
                        @if($u)
                        <button type="button" class="ax-slot {{ $u->visual }}" style="grid-area:{{ $fila + 1 }}/{{ $col + 1 }}"
                            data-id="{{ $u->id }}" data-sector="A" title="{{ $u->total ? number_format($u->total, 2).' registrados' : 'Libre' }}"
                            onclick="axSelect({{ $u->id }})">{{ $etiqueta }}</button>
                        @endif
                    @endforeach
                </div>
            </div>
            @endforeach
        </section>

        <aside class="ax-card ax-panel">
            <h3 style="margin-top:0">Ubicación seleccionada</h3>
            <div class="ax-code" id="axCode">Elige un espacio</div>
            <div class="ax-info"><span style="font-size:44px">📦</span><div id="axInfo"></div></div>
            <h3 id="axTitle">Mercadería en la ubicación</h3>
            <div id="axItems"></div>
            @if($esAdmin)
            <button type="button" class="ax-btn pri ax-act" onclick="axAsignar()" disabled>＋ Asignar mercadería</button>
            <button type="button" class="ax-btn ax-act" onclick="axRetirar()" disabled>⤓ Retirar mercadería</button>
            @endif
            <button type="button" class="ax-btn ax-act" onclick="axHistorial()" disabled>◷ Ver historial</button>
            <h3>Leyenda de estado</h3>
            <div class="ax-legend">
                <div class="ocupado"><b>Ocupado</b><br>Con mercadería</div>
                <div class="parcial"><b>Parcial</b><br>Uso parcial</div>
                <div style="border-color:#93c5fd"><b>Libre</b><br>Sin mercadería</div>
                <div class="alerta"><b>Alerta</b><br>Por vencer / vencido</div>
            </div>
        </aside>
    </div>

    @if($esAdmin)
    <dialog id="dlgAsignar">
        <form method="POST" id="formAsignar">
            @csrf
            <h3>Asignar mercadería · <span class="ax-dcode"></span></h3>
            <div id="axRows"></div>
            <button type="button" class="ax-btn" onclick="axFila()">＋ Agregar partida</button>
            <label style="display:flex;gap:8px;font-size:12px;margin:12px 0">
                <input type="checkbox" name="parcial" value="1" id="axParcial" style="width:auto"> Aún queda espacio (uso parcial)
            </label>
            <button class="ax-btn pri">Guardar partidas</button>
            <button type="button" class="ax-btn" onclick="this.closest('dialog').close()">Cerrar</button>
        </form>
        <form method="POST" id="formClear" onsubmit="return confirm('¿Vaciar toda la ubicación?')">
            @csrf @method('DELETE')
            <button class="ax-btn red">Vaciar ubicación</button>
        </form>
    </dialog>

    <dialog id="dlgRetirar">
        <form method="POST" id="formRetirar">
            @csrf
            <h3>Retirar mercadería · <span class="ax-dcode"></span></h3>
            <select name="existencia_id" id="axRetSel" onchange="axMax()" required></select>
            <input type="number" name="cantidad" id="axRetCant" min="0.01" step="0.01" placeholder="Cantidad a retirar" required style="margin-top:8px">
            <input type="text" name="documento" maxlength="100" placeholder="Documento o motivo (opcional)" style="margin-top:8px">
            <button class="ax-btn pri">Retirar</button>
            <button type="button" class="ax-btn" onclick="this.closest('dialog').close()">Cerrar</button>
        </form>
    </dialog>
    @endif

    <dialog id="dlgHistorial">
        <h3>Historial · <span class="ax-dcode"></span></h3>
        <div id="axHist"></div>
        <button type="button" class="ax-btn" onclick="this.closest('dialog').close()">Cerrar</button>
    </dialog>

    <template id="tplFila">
        <div class="ax-row">
            <input type="hidden" data-f="id">
            <label>Tipo
                <select data-f="tipo_item" onchange="axTipo(this.closest('.ax-row'))">
                    <option value="PRODUCTO_TERMINADO">Producto terminado</option>
                    <option value="MATERIA_PRIMA">Materia prima</option>
                    <option value="SUMINISTRO">Suministro</option>
                </select>
            </label>
            <label class="wide solo-prod">Producto
                <select data-f="product_id" onchange="axProducto(this)">
                    <option value="">Seleccionar producto</option>
                    @foreach($products as $p)
                    <option value="{{ $p->id }}" data-lote="{{ $p->lote }}" data-vence="{{ $p->fecha_vencimiento ? \Carbon\Carbon::parse($p->fecha_vencimiento)->format('Y-m-d') : '' }}">{{ $p->nombre }} ({{ $p->sku }}) · Stock: {{ $p->stock }}</option>
                    @endforeach
                </select>
            </label>
            <label class="wide solo-otro">Descripción<input data-f="descripcion" maxlength="200" placeholder="Ej. Sal industrial, cajas, etiquetas"></label>
            <label>Cantidad<input type="number" data-f="cantidad" min="0.01" step="0.01" required></label>
            <label class="solo-otro">Unidad<input data-f="unidad" maxlength="20" placeholder="kg, sacos, u."></label>
            <label>Lote<input data-f="lote" maxlength="100"></label>
            <label>Vencimiento<input type="date" data-f="fecha_vencimiento"></label>
            <label class="wide">Observaciones<input data-f="observaciones" maxlength="500"></label>
            <button type="button" class="ax-btn red" onclick="this.closest('.ax-row').remove()">Quitar</button>
        </div>
    </template>
</div>

<script>
const AX = @json($mapa);
const AX_HIST = @json($historial);
const AX_URL = {
    assign: "{{ route('warehouse.exterior.assign', '__ID__', false) }}",
    retirar: "{{ route('warehouse.exterior.retirar', '__ID__', false) }}",
    clear: "{{ route('warehouse.exterior.clear', '__ID__', false) }}",
};
let axId = null, axN = 0;
const $ax = id => document.getElementById(id);
const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const fecha = f => f ? f.split('-').reverse().join('/') : '—';
const num = n => Number(n).toLocaleString('es-PE', {minimumFractionDigits: 2});

function axNivel(n, btn) {
    document.querySelectorAll('.ax-level').forEach(x => x.hidden = x.dataset.level != n);
    document.querySelectorAll('.ax-lv').forEach(x => x.classList.toggle('on', x === btn));
    axId = null;
    document.querySelectorAll('.ax-slot').forEach(x => x.classList.remove('sel'));
    document.querySelectorAll('.ax-act').forEach(x => x.disabled = true);
    $ax('axCode').textContent = 'Elige un espacio';
    $ax('axInfo').innerHTML = $ax('axItems').innerHTML = '';
    $ax('axTitle').textContent = 'Mercadería en la ubicación';
}

function axSector(s) {
    document.querySelectorAll('.ax-slot').forEach(x => x.classList.toggle('dim', s !== '' && x.dataset.sector !== s));
}

function axSelect(id) {
    const u = AX[id];
    axId = id;
    document.querySelectorAll('.ax-slot').forEach(x => x.classList.toggle('sel', x.dataset.id == id));
    $ax('axCode').textContent = u.codigo;
    $ax('axInfo').innerHTML = `Estado: <b>${esc(u.estado)}</b><br>Fila: <b>${esc(u.fila)}</b><br>Columna: <b>${esc(u.columna)}</b><br>Nivel: <b>${esc(u.nivel)}</b>`;
    $ax('axTitle').textContent = `Mercadería en la ubicación (${u.items.length})`;
    $ax('axItems').innerHTML = u.items.map(i => `
        <div class="ax-item"><span style="font-size:24px">${i.tipo_item === 'PRODUCTO_TERMINADO' ? '🫙' : i.tipo_item === 'MATERIA_PRIMA' ? '🌶️' : '🧰'}</span>
        <div><b>${esc(i.nombre)}</b><br>${i.sku ? 'SKU: ' + esc(i.sku) + ' · ' : ''}Lote: ${esc(i.lote || '—')}<br>Cant.: ${num(i.cantidad)} ${esc(i.unidad)} · Vence: ${fecha(i.fecha_vencimiento)}</div></div>`).join('')
        || '<div class="ax-item">Espacio libre.</div>';
    document.querySelectorAll('.ax-act').forEach(x => x.disabled = false);
}

function axAbrir(dialogo) {
    const d = $ax(dialogo);
    d.querySelector('.ax-dcode').textContent = AX[axId].codigo;
    d.showModal();
}

function axAsignar() {
    $ax('axRows').innerHTML = '';
    AX[axId].items.forEach(axFila);
    if (!AX[axId].items.length) axFila();
    $ax('axParcial').checked = AX[axId].parcial;
    $ax('formAsignar').action = AX_URL.assign.replace('__ID__', axId);
    $ax('formClear').action = AX_URL.clear.replace('__ID__', axId);
    axAbrir('dlgAsignar');
}

function axFila(data) {
    const fila = $ax('tplFila').content.firstElementChild.cloneNode(true);
    const n = axN++;
    fila.querySelectorAll('[data-f]').forEach(el => {
        el.name = `partidas[${n}][${el.dataset.f}]`;
        if (data && data.id) el.value = data[el.dataset.f] ?? '';
    });
    $ax('axRows').append(fila);
    axTipo(fila);
    // En partidas ya guardadas no se cambia qué artículo es.
    if (data && data.id) {
        fila.querySelectorAll('[data-f=tipo_item],[data-f=product_id],[data-f=descripcion],[data-f=unidad]').forEach(el => {
            el.style.pointerEvents = 'none';
            el.tabIndex = -1;
            el.style.background = '#f1f5f9';
        });
    }
}

function axTipo(fila) {
    const prod = fila.querySelector('[data-f=tipo_item]').value === 'PRODUCTO_TERMINADO';
    fila.querySelectorAll('.solo-prod').forEach(x => x.hidden = !prod);
    fila.querySelectorAll('.solo-otro').forEach(x => x.hidden = prod);
    fila.querySelector('[data-f=product_id]').required = prod;
    fila.querySelector('[data-f=lote]').required = prod;
    fila.querySelector('[data-f=descripcion]').required = !prod;
}

function axProducto(sel) {
    const fila = sel.closest('.ax-row'), o = sel.selectedOptions[0];
    fila.querySelector('[data-f=lote]').value = o.dataset.lote || '';
    fila.querySelector('[data-f=fecha_vencimiento]').value = o.dataset.vence || '';
}

function axRetirar() {
    const items = AX[axId].items;
    if (!items.length) return alert('Este espacio no tiene mercadería.');
    $ax('axRetSel').innerHTML = items.map(i => `<option value="${i.id}" data-max="${i.cantidad}">${esc(i.nombre)} · ${esc(i.lote || 'sin lote')} · ${num(i.cantidad)}</option>`).join('');
    $ax('formRetirar').action = AX_URL.retirar.replace('__ID__', axId);
    axMax();
    axAbrir('dlgRetirar');
}

function axMax() {
    $ax('axRetCant').max = $ax('axRetSel').selectedOptions[0].dataset.max;
}

function axHistorial() {
    $ax('axHist').innerHTML = AX_HIST.filter(m => m.ubicacion_id == axId).map(m => `
        <div class="ax-item"><b style="color:${m.tipo === 'INGRESO' ? '#166534' : '#b91c1c'}">${esc(m.tipo)}</b>
        <div>${esc(m.nombre)} · ${num(m.cantidad)}<br>${esc(m.fecha)} · ${esc(m.usuario || '—')}${m.lote ? ' · Lote ' + esc(m.lote) : ''}${m.documento ? ' · ' + esc(m.documento) : ''}</div></div>`).join('')
        || '<div class="ax-item">Sin movimientos registrados.</div>';
    axAbrir('dlgHistorial');
}
</script>
@endsection
