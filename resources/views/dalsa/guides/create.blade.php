@extends('layouts.app')
@section('content')
<style>
.dg{--green:#17633e;--ink:#172435;--muted:#68778b;--line:#e1e7ef;background:#f3f6fa;min-height:100vh;padding:22px;color:var(--ink);font-family:Segoe UI,Arial,sans-serif}
.dg *{box-sizing:border-box}.dg-head{display:flex;justify-content:space-between;align-items:center;gap:18px;flex-wrap:wrap;margin-bottom:16px;background:#fff;border:1px solid var(--line);border-radius:13px;padding:18px 20px}.dg-kicker{font-size:10px;color:var(--green);font-weight:800;letter-spacing:.08em}.dg-head h1{font-size:23px;margin:7px 0 4px}.dg-muted{color:var(--muted);font-size:12px}.dg-brand{background:#fff;border:1px solid var(--line);border-radius:10px;min-width:180px;min-height:65px;padding:10px 16px;display:flex;align-items:center;justify-content:center}.dg-brand img{max-width:165px;max-height:48px;object-fit:contain}.dg-brand b{color:var(--green);letter-spacing:.08em}.dg-nav{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:15px}.dg-btn{border:0;border-radius:8px;padding:10px 14px;font-weight:700;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;justify-content:center;font-size:12px;gap:6px}.dg-primary{background:var(--green);color:#fff}.dg-light{background:#eaf0f6;color:#34445a}.dg-remove{background:#fff0ef;color:#b42318}.dg-current{background:#e8f5ee;color:var(--green);border:1px solid #b7dfca}.dg-layout{display:grid;grid-template-columns:minmax(0,1fr) 280px;gap:16px}.dg-card{background:#fff;border:1px solid var(--line);border-radius:13px;padding:18px;margin-bottom:15px}.dg-card h2{font-size:13px;text-transform:uppercase;letter-spacing:.04em;color:#34445a;margin:0 0 15px}.dg-grid{display:grid;grid-template-columns:1fr 1fr;gap:13px}.dg-field label{display:block;font-size:10px;font-weight:800;color:#627188;margin-bottom:6px;text-transform:uppercase}.dg-field input,.dg-field select,.dg-field textarea,.dg-lines select,.dg-lines input{width:100%;border:1px solid #d9e1eb;border-radius:8px;padding:10px;background:#fbfcfe;color:var(--ink);font:inherit;font-size:12px}.dg-field input:focus,.dg-field select:focus,.dg-field textarea:focus,.dg-lines select:focus,.dg-lines input:focus{outline:2px solid #c5dfd0;border-color:#80ae91}.dg-full{grid-column:1/-1}.dg-lines{width:100%;border-collapse:collapse;min-width:620px}.dg-lines th{text-align:left;background:#f5f8fb;color:#64748b;font-size:10px;text-transform:uppercase;padding:10px}.dg-lines td{padding:8px;border-bottom:1px solid #edf1f5}.dg-hint{font-size:11px;line-height:1.65;color:var(--muted)}.dg-alert{background:#fff5f4;color:#a52a25;border:1px solid #efc2bf;border-radius:9px;padding:12px 15px;margin-bottom:14px;font-size:12px}.dg-aside-note{border-left:3px solid var(--green);padding-left:10px}.dg-btn-row{display:flex;gap:8px;flex-wrap:wrap}.dg-table-wrap{overflow-x:auto}
@media(max-width:850px){.dg-layout{grid-template-columns:1fr}}@media(max-width:600px){.dg{padding:12px}.dg-grid{grid-template-columns:1fr}.dg-full{grid-column:auto}.dg-head h1{font-size:20px}.dg-brand{min-width:140px}.dg-card{padding:14px}}
</style>

<div class="dg">
    <header class="dg-head">
        <div>
            <div class="dg-kicker">ALMACÉN DALSA · REGISTRO DE MOVIMIENTO</div>
            <h1>Crear guía de {{ strtolower($tipo) }}</h1>
            <div class="dg-muted">Registra varios productos y clasificaciones en un solo documento.</div>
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
                    <h2>Detalle de productos</h2>
                    <div class="dg-table-wrap">
                        <table class="dg-lines">
                            <thead><tr><th style="width:44%">Producto</th><th>Tipo de mercadería</th><th style="width:120px">Cajas</th><th></th></tr></thead>
                            <tbody id="rows">
                                <tr>
                                    <td><select class="dg-product-select" name="detalles[0][product_id]" data-selected="{{ old('detalles.0.product_id') }}" required><option value="">Seleccionar producto</option></select></td>
                                    <td><select class="dg-type-select" name="detalles[0][tipo_mercaderia]" required>@foreach($tiposMercaderia as $t)<option value="{{ $t }}" @selected(old('detalles.0.tipo_mercaderia') == $t)>{{ str_replace('_',' ',$t) }}</option>@endforeach</select></td>
                                    <td><input class="dg-qty" type="number" name="detalles[0][cantidad]" min=".01" step=".01" value="{{ old('detalles.0.cantidad') }}" placeholder="0.00" required><small class="dg-stock-hint dg-hint"></small></td>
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
                    <h2>Control de inventario</h2>
                    <p class="dg-hint">Cada producto mantiene un saldo independiente por clasificación. Una salida solo permite seleccionar productos con stock disponible en el tipo de mercadería elegido. Una salida de Exportación no descuenta el stock Normal ni el de Materia prima.</p>
                </section>
            </aside>
        </div>
    </form>
</div>

<script>
let n=1;
const isSalida=@json($tipo==='SALIDA');
const products=@json($products->map(fn($p)=>[
    'id'=>$p->id,
    'label'=>trim(($p->sku ? $p->sku.' · ' : '').$p->nombre),
    'stock_by_type'=>$stockByProductType[$p->id] ?? []
])->values());
const types=@json($tiposMercaderia);

function esc(value){
    return String(value).replace(/[&<>"']/g,char=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[char]));
}
function refreshRow(row, preserve=true){
    const typeSelect=row.querySelector('.dg-type-select');
    const productSelect=row.querySelector('.dg-product-select');
    const qty=row.querySelector('.dg-qty');
    const hint=row.querySelector('.dg-stock-hint');
    const type=typeSelect.value;
    const selected=preserve ? (productSelect.dataset.selected || productSelect.value) : productSelect.value;
    const available=products.filter(p=>!isSalida || Number(p.stock_by_type[type] || 0)>0);
    productSelect.innerHTML='<option value="">Seleccionar producto</option>'+available.map(p=>{
        const stock=Number(p.stock_by_type[type] || 0);
        const suffix=isSalida ? ` · ${stock} cajas disponibles` : '';
        return `<option value="${p.id}" ${String(p.id)===String(selected)?'selected':''}>${esc(p.label+suffix)}</option>`;
    }).join('');
    productSelect.dataset.selected='';
    const product=products.find(p=>String(p.id)===String(productSelect.value));
    if(isSalida && product){
        const stock=Number(product.stock_by_type[type] || 0);
        qty.max=String(stock);
        hint.textContent=`Disponible: ${stock} cajas`;
    }else{
        qty.removeAttribute('max');
        hint.textContent=isSalida ? 'Selecciona un producto con stock en esta clasificación.' : '';
    }
}
function bindRow(row){
    row.querySelector('.dg-type-select').addEventListener('change',()=>refreshRow(row,false));
    row.querySelector('.dg-product-select').addEventListener('change',()=>{
        const p=products.find(x=>String(x.id)===String(row.querySelector('.dg-product-select').value));
        const type=row.querySelector('.dg-type-select').value;
        const qty=row.querySelector('.dg-qty');
        const hint=row.querySelector('.dg-stock-hint');
        if(isSalida && p){
            const stock=Number(p.stock_by_type[type] || 0);
            qty.max=String(stock);
            hint.textContent=`Disponible: ${stock} cajas`;
        }else{
            qty.removeAttribute('max'); hint.textContent='';
        }
    });
    refreshRow(row,true);
}
document.querySelectorAll('#rows tr').forEach(bindRow);
function addRow(){
    const tr=document.createElement('tr');
    const ts=types.map(t=>`<option value="${esc(t)}">${esc(t.replaceAll('_',' '))}</option>`).join('');
    tr.innerHTML=`<td><select class="dg-product-select" name="detalles[${n}][product_id]" required><option value="">Seleccionar producto</option></select></td><td><select class="dg-type-select" name="detalles[${n}][tipo_mercaderia]" required>${ts}</select></td><td><input class="dg-qty" type="number" name="detalles[${n}][cantidad]" min=".01" step=".01" placeholder="0.00" required><small class="dg-stock-hint dg-hint"></small></td><td><button type="button" class="dg-btn dg-remove" onclick="delRow(this)">Quitar</button></td>`;
    document.getElementById('rows').appendChild(tr);
    bindRow(tr);
    n++;
}
function delRow(button){
    if(document.querySelectorAll('#rows tr').length>1) button.closest('tr').remove();
}
</script>
@endsection
