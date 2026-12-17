@extends('layouts.app')
@section('content')
<style>
.dg{--green:#17633e;--ink:#172435;--muted:#68778b;--line:#e1e7ef;background:#f3f6fa;min-height:100vh;padding:22px;color:var(--ink);font-family:Segoe UI,Arial,sans-serif}
.dg *{box-sizing:border-box}.dg-head{display:flex;justify-content:space-between;align-items:center;gap:18px;flex-wrap:wrap;margin-bottom:16px;background:#fff;border:1px solid var(--line);border-radius:13px;padding:18px 20px}.dg-kicker{font-size:10px;color:var(--green);font-weight:800;letter-spacing:.08em}.dg-head h1{font-size:23px;margin:7px 0 4px}.dg-muted{color:var(--muted);font-size:12px}.dg-brand{background:#fff;border:1px solid var(--line);border-radius:10px;min-width:180px;min-height:65px;padding:10px 16px;display:flex;align-items:center;justify-content:center}.dg-brand img{max-width:165px;max-height:48px;object-fit:contain}.dg-brand b{color:var(--green);letter-spacing:.08em}.dg-nav{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:15px}.dg-btn{border:0;border-radius:8px;padding:10px 14px;font-weight:700;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;justify-content:center;font-size:12px;gap:6px}.dg-primary{background:var(--green);color:#fff}.dg-light{background:#eaf0f6;color:#34445a}.dg-remove{background:#fff0ef;color:#b42318}.dg-current{background:#e8f5ee;color:var(--green);border:1px solid #b7dfca}.dg-layout{display:grid;grid-template-columns:minmax(0,1fr) 280px;gap:16px}.dg-card{background:#fff;border:1px solid var(--line);border-radius:13px;padding:18px;margin-bottom:15px}.dg-card h2{font-size:13px;text-transform:uppercase;letter-spacing:.04em;color:#34445a;margin:0 0 15px}.dg-grid{display:grid;grid-template-columns:1fr 1fr;gap:13px}.dg-field label{display:block;font-size:10px;font-weight:800;color:#627188;margin-bottom:6px;text-transform:uppercase}.dg-field input,.dg-field select,.dg-field textarea,.dg-lines select,.dg-lines input{width:100%;border:1px solid #d9e1eb;border-radius:8px;padding:10px;background:#fbfcfe;color:var(--ink);font:inherit;font-size:12px}.dg-field input:focus,.dg-field select:focus,.dg-field textarea:focus,.dg-lines select:focus,.dg-lines input:focus{outline:2px solid #c5dfd0;border-color:#80ae91}.dg-full{grid-column:1/-1}.dg-lines{width:100%;border-collapse:collapse;min-width:850px}.dg-lines th{text-align:left;background:#f5f8fb;color:#64748b;font-size:10px;text-transform:uppercase;padding:10px}.dg-lines td{padding:8px;border-bottom:1px solid #edf1f5;vertical-align:top}.dg-hint{font-size:11px;line-height:1.65;color:var(--muted)}.dg-alert{background:#fff5f4;color:#a52a25;border:1px solid #efc2bf;border-radius:9px;padding:12px 15px;margin-bottom:14px;font-size:12px}.dg-aside-note{border-left:3px solid var(--green);padding-left:10px}.dg-btn-row{display:flex;gap:8px;flex-wrap:wrap}.dg-table-wrap{overflow-x:auto}.dg-line-meta{display:block;margin-top:4px;font-size:10px;color:#64748b}
@media(max-width:850px){.dg-layout{grid-template-columns:1fr}}@media(max-width:600px){.dg{padding:12px}.dg-grid{grid-template-columns:1fr}.dg-full{grid-column:auto}.dg-head h1{font-size:20px}.dg-brand{min-width:140px}.dg-card{padding:14px}}
</style>

<div class="dg">
    <header class="dg-head">
        <div>
            <div class="dg-kicker">ALMACÉN DALSA · REGISTRO DE MOVIMIENTO</div>
            <h1>Crear guía de {{ strtolower($tipo) }}</h1>
            <div class="dg-muted">Cada línea controla su propio lote y fecha de vencimiento.</div>
        </div>
        <div class="dg-brand">
            <img src="{{ asset('icons/valle-fertil-logo-transparente.png') }}" alt="Valle Fértil" onerror="this.style.display='none';this.nextElementSibling.style.display='block'">
            <b style="display:none">VALLE FÉRTIL</b>
        </div>
    </header>

    <nav class="dg-nav" aria-label="Navegación de Dalsa">
        <a class="dg-btn dg-light" href="{{ route('dalsa.guides.index') }}">← Volver al almacén</a>
        <a class="dg-btn {{ $tipo==='ENTRADA' ? 'dg-current' : 'dg-light' }}" href="{{ route('dalsa.guides.create',['tipo'=>'ENTRADA']) }}">＋ Nueva entrada</a>
        <a class="dg-btn {{ $tipo==='SALIDA' ? 'dg-current' : 'dg-light' }}" href="{{ route('dalsa.guides.create',['tipo'=>'SALIDA']) }}">− Nueva salida</a>
        <a class="dg-btn dg-light" href="{{ route('dalsa.guides.kardex') }}">Ver Kardex</a>
    </nav>

    @if($errors->any())
        <div class="dg-alert"><strong>Revisa los datos ingresados:</strong><ul style="margin:7px 0 0;padding-left:20px">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    <form method="POST" action="{{ route('dalsa.guides.store') }}">
        @csrf
        <input type="hidden" name="tipo" value="{{ $tipo }}">
        <div class="dg-layout">
            <div>
                <section class="dg-card">
                    <h2>Datos de la guía</h2>
                    <div class="dg-grid">
                        <div class="dg-field">
                            <label>Fecha *</label>
                            <input type="date" name="fecha" value="{{ old('fecha',now()->format('Y-m-d')) }}" required>
                        </div>
                        <div class="dg-field">
                            <label>Operación</label>
                            <input value="{{ $tipo==='ENTRADA'?'Ingreso a Dalsa':'Salida de Dalsa' }}" disabled>
                        </div>
                        @if($tipo==='SALIDA')
                            <div class="dg-field dg-full">
                                <label>Destino</label>
                                <input name="destino" value="{{ old('destino','Almacén central') }}" placeholder="Destino de la mercadería">
                            </div>
                        @endif
                        <div class="dg-field dg-full">
                            <label>Descripción / referencia</label>
                            <input name="descripcion" value="{{ old('descripcion') }}" placeholder="Referencia de traslado o documento">
                        </div>
                        <div class="dg-field dg-full">
                            <label>Observaciones</label>
                            <textarea name="observaciones" rows="3" placeholder="Información adicional de la operación">{{ old('observaciones') }}</textarea>
                        </div>
                    </div>
                </section>

                <section class="dg-card">
                    <h2>Detalle de productos y lotes</h2>
                    <div class="dg-table-wrap">
                        <table class="dg-lines">
                            <thead>
                            @if($tipo==='ENTRADA')
                                <tr><th style="min-width:240px">Producto</th><th style="min-width:145px">Clasificación</th><th style="min-width:125px">Lote *</th><th style="min-width:145px">Vencimiento</th><th style="width:115px">Cajas</th><th></th></tr>
                            @else
                                <tr><th style="min-width:390px">Producto / lote disponible</th><th style="min-width:140px">Vencimiento</th><th style="width:115px">Cajas</th><th></th></tr>
                            @endif
                            </thead>
                            <tbody id="rows">
                            <tr>
                                @if($tipo==='ENTRADA')
                                    <td><select name="detalles[0][product_id]" required><option value="">Seleccionar producto</option>@foreach($products as $p)<option value="{{ $p->id }}" @selected(old('detalles.0.product_id')==$p->id)>{{ $p->sku ? $p->sku.' · ' : '' }}{{ $p->nombre }}</option>@endforeach</select></td>
                                    <td><select name="detalles[0][tipo_mercaderia]" required>@foreach($tiposMercaderia as $t)<option value="{{ $t }}" @selected(old('detalles.0.tipo_mercaderia')==$t)>{{ str_replace('_',' ',$t) }}</option>@endforeach</select></td>
                                    <td><input name="detalles[0][lote]" maxlength="100" value="{{ old('detalles.0.lote') }}" placeholder="N.º de lote" required></td>
                                    <td><input type="date" name="detalles[0][fecha_vencimiento]" value="{{ old('detalles.0.fecha_vencimiento') }}"></td>
                                    <td><input type="number" name="detalles[0][cantidad]" min=".01" step=".01" value="{{ old('detalles.0.cantidad') }}" placeholder="0.00" required></td>
                                @else
                                    <td><select class="stock-select" name="detalles[0][dalsa_stock_id]" required><option value="">Seleccionar lote con stock</option>@foreach($stocks as $s)<option value="{{ $s->id }}" data-available="{{ $s->cantidad_actual }}" data-expiry="{{ optional($s->fecha_vencimiento)->format('Y-m-d') }}">{{ $s->product->sku ? $s->product->sku.' · ' : '' }}{{ $s->product->nombre }} — {{ str_replace('_',' ',$s->tipo_mercaderia) }} — Lote {{ $s->lote }} — {{ number_format((float)$s->cantidad_actual,2) }} cajas</option>@endforeach</select><small class="dg-line-meta stock-hint">Selecciona el lote que deseas retirar.</small></td>
                                    <td><input class="expiry-display" type="date" value="" disabled><small class="dg-line-meta"></small></td>
                                    <td><input class="dg-qty" type="number" name="detalles[0][cantidad]" min=".01" step=".01" placeholder="0.00" required></td>
                                @endif
                                <td><button type="button" class="dg-btn dg-remove" onclick="delRow(this)">Quitar</button></td>
                            </tr>
                            </tbody>
                        </table>
                    </div>
                    <p style="margin:13px 0 0"><button type="button" class="dg-btn dg-light" onclick="addRow()">＋ Agregar producto</button></p>
                </section>

                <div class="dg-btn-row">
                    <a class="dg-btn dg-light" href="{{ route('dalsa.guides.index') }}">Cancelar</a>
                    <button type="submit" class="dg-btn dg-primary">Guardar borrador</button>
                </div>
            </div>

            <aside>
                <section class="dg-card">
                    <h2>Estado del documento</h2>
                    <p class="dg-hint dg-aside-note">La guía se crea como <strong>BORRADOR</strong>. El inventario no cambia hasta que confirmes la guía.</p>
                    <hr style="border:0;border-top:1px solid #edf1f5;margin:14px 0">
                    <p class="dg-hint"><strong>Tipos de mercadería</strong><br>Normal<br>Exportación<br>Materia prima</p>
                </section>
                <section class="dg-card">
                    <h2>Control por lote</h2>
                    @if($tipo==='ENTRADA')
                        <p class="dg-hint">El catálogo muestra todos los productos activos. Registra lote y vencimiento en cada línea. Si el mismo producto y clasificación ingresan con lotes distintos, se crearán saldos separados.</p>
                    @else
                        <p class="dg-hint">Solo aparecen lotes con saldo positivo en DALSA. La salida descuenta el lote seleccionado, no el saldo global del producto.</p>
                    @endif
                </section>
            </aside>
        </div>
    </form>
</div>

<script>
let rowNumber = 1;
const guideType = @json($tipo);
const stockOptions = @json($stocks->map(function($s) {
    return [
        'id' => $s->id,
        'label' => trim(($s->product->sku ? $s->product->sku.' · ' : '').$s->product->nombre)
            .' — '.str_replace('_',' ',$s->tipo_mercaderia).' — Lote '.$s->lote
            .' — '.number_format((float)$s->cantidad_actual,2).' cajas',
        'available' => (float)$s->cantidad_actual,
        'expiry' => optional($s->fecha_vencimiento)->format('Y-m-d'),
    ];
})->values());

function escapeHtml(value) {
    return String(value).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
}
function bindStockRow(row) {
    const select = row.querySelector('.stock-select');
    if (!select) return;
    const qty = row.querySelector('.dg-qty');
    const expiry = row.querySelector('.expiry-display');
    const hint = row.querySelector('.stock-hint');
    select.addEventListener('change', () => {
        const option = select.selectedOptions[0];
        const available = Number(option?.dataset.available || 0);
        qty.max = available > 0 ? String(available) : '';
        expiry.value = option?.dataset.expiry || '';
        hint.textContent = option?.value ? `Disponible: ${available} cajas` : 'Selecciona el lote que deseas retirar.';
    });
}
function addRow() {
    const tr = document.createElement('tr');
    if (guideType === 'ENTRADA') {
        const products = @json($products->map(fn($p)=>['id'=>$p->id,'label'=>trim(($p->sku ? $p->sku.' · ' : '').$p->nombre)])->values());
        const types = @json($tiposMercaderia);
        tr.innerHTML = `
            <td><select name="detalles[${rowNumber}][product_id]" required><option value="">Seleccionar producto</option>${products.map(p=>`<option value="${p.id}">${escapeHtml(p.label)}</option>`).join('')}</select></td>
            <td><select name="detalles[${rowNumber}][tipo_mercaderia]" required>${types.map(t=>`<option value="${t}">${escapeHtml(t.replaceAll('_',' '))}</option>`).join('')}</select></td>
            <td><input name="detalles[${rowNumber}][lote]" maxlength="100" placeholder="N.º de lote" required></td>
            <td><input type="date" name="detalles[${rowNumber}][fecha_vencimiento]"></td>
            <td><input type="number" name="detalles[${rowNumber}][cantidad]" min=".01" step=".01" placeholder="0.00" required></td>
            <td><button type="button" class="dg-btn dg-remove" onclick="delRow(this)">Quitar</button></td>`;
    } else {
        tr.innerHTML = `
            <td><select class="stock-select" name="detalles[${rowNumber}][dalsa_stock_id]" required><option value="">Seleccionar lote con stock</option>${stockOptions.map(s=>`<option value="${s.id}" data-available="${s.available}" data-expiry="${s.expiry || ''}">${escapeHtml(s.label)}</option>`).join('')}</select><small class="dg-line-meta stock-hint">Selecciona el lote que deseas retirar.</small></td>
            <td><input class="expiry-display" type="date" value="" disabled></td>
            <td><input class="dg-qty" type="number" name="detalles[${rowNumber}][cantidad]" min=".01" step=".01" placeholder="0.00" required></td>
            <td><button type="button" class="dg-btn dg-remove" onclick="delRow(this)">Quitar</button></td>`;
    }
    document.getElementById('rows').appendChild(tr);
    bindStockRow(tr);
    rowNumber++;
}
function delRow(button) {
    if (document.querySelectorAll('#rows tr').length > 1) button.closest('tr').remove();
}
document.querySelectorAll('#rows tr').forEach(bindStockRow);
</script>
@endsection
