@extends('layouts.app')
@section('content')
<style>
.dg{background:#f3f6fa;min-height:100vh;padding:22px;color:#172435;font-family:Segoe UI,Arial,sans-serif}.head{display:flex;justify-content:space-between;align-items:center;gap:18px;flex-wrap:wrap;margin-bottom:18px}.head h1{font-size:23px;margin:8px 0 4px}.muted{color:#68778b;font-size:13px}.brand{background:#fff;border:1px solid #e1e7ef;border-radius:14px;min-width:220px;min-height:88px;padding:12px 20px;display:flex;align-items:center;justify-content:center}.brand img{max-width:190px;max-height:60px;object-fit:contain}.brand b{color:#17633e;letter-spacing:.08em}.layout{display:grid;grid-template-columns:minmax(0,1fr) 280px;gap:16px}.card{background:#fff;border:1px solid #e1e7ef;border-radius:13px;padding:18px;margin-bottom:15px}.card h2{font-size:14px;text-transform:uppercase;color:#34445a;margin:0 0 15px}.grid{display:grid;grid-template-columns:1fr 1fr;gap:13px}.field label{display:block;font-size:11px;font-weight:700;color:#627188;margin-bottom:6px;text-transform:uppercase}.field input,.field select,.field textarea,.lines select,.lines input{width:100%;border:1px solid #d9e1eb;border-radius:8px;padding:10px;background:#fbfcfe}.full{grid-column:1/-1}.lines{width:100%;border-collapse:collapse}.lines th{text-align:left;background:#f5f8fb;color:#64748b;font-size:10px;padding:10px}.lines td{padding:8px;border-bottom:1px solid #edf1f5}.btn{border:0;border-radius:8px;padding:10px 15px;font-weight:700;cursor:pointer;text-decoration:none;display:inline-block;font-size:12px}.primary{background:#17633e;color:#fff}.light{background:#eaf0f6;color:#34445a}.remove{background:#fff0ef;color:#b42318}.hint{font-size:12px;line-height:1.6;color:#68778b}@media(max-width:850px){.layout,.grid{grid-template-columns:1fr}.full{grid-column:auto}}
</style>
<div class="dg">
 <div class="head"><div><span style="background:#e8f5ee;color:#17633e;border-radius:20px;padding:6px 10px;font-size:10px;font-weight:800">ALMACÉN DALSA · NUEVA GUÍA</span><h1>Crear guía de {{ strtolower($tipo) }}</h1><div class="muted">Registra varios productos y clasificaciones en un solo documento.</div></div>
 <div class="brand"><img src="{{ asset('images/valle-fertil-logo.png') }}" alt="Valle Fértil" onerror="this.style.display='none';this.nextElementSibling.style.display='block'"><b style="display:none">VALLE FÉRTIL</b></div></div>
 @if($errors->any())<div class="card" style="color:#a52a25;border-color:#efc2bf"><b>Revisa los datos:</b><ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
 <form method="POST" action="{{ route('dalsa.guides.store') }}">@csrf<input type="hidden" name="tipo" value="{{ $tipo }}">
 <div class="layout"><div>
  <div class="card"><h2>Datos de la guía</h2><div class="grid">
   <div class="field"><label>Fecha *</label><input type="date" name="fecha" value="{{ old('fecha',now()->format('Y-m-d')) }}" required></div>
   <div class="field"><label>Operación</label><input value="{{ $tipo==='ENTRADA'?'Ingreso a Dalsa':'Salida de Dalsa' }}" disabled></div>
   @if($tipo==='SALIDA')<div class="field full"><label>Destino</label><input name="destino" value="{{ old('destino','Almacén central') }}"></div>@endif
   <div class="field full"><label>Descripción / referencia</label><input name="descripcion" value="{{ old('descripcion') }}" placeholder="Referencia de traslado o documento"></div>
   <div class="field full"><label>Observaciones</label><textarea name="observaciones" rows="3">{{ old('observaciones') }}</textarea></div>
  </div></div>
  <div class="card"><h2>Productos</h2><div style="overflow-x:auto"><table class="lines"><thead><tr><th>Producto</th><th>Tipo de mercadería</th><th>Cajas</th><th></th></tr></thead><tbody id="rows">
   <tr><td><select name="detalles[0][product_id]" required><option value="">Seleccionar producto</option>@foreach($products as $p)<option value="{{ $p->id }}">{{ $p->sku }} · {{ $p->nombre }}</option>@endforeach</select></td>
   <td><select name="detalles[0][tipo_mercaderia]" required>@foreach($tiposMercaderia as $t)<option value="{{ $t }}">{{ str_replace('_',' ',$t) }}</option>@endforeach</select></td>
   <td><input type="number" name="detalles[0][cantidad]" min=".01" step=".01" placeholder="0.00" required></td><td><button type="button" class="btn remove" onclick="delRow(this)">Quitar</button></td></tr>
  </tbody></table></div><p><button type="button" class="btn light" onclick="addRow()">＋ Agregar producto</button></p></div>
  <div style="display:flex;gap:8px"><a class="btn light" href="{{ route('dalsa.guides.index') }}">Volver</a><button class="btn primary">Guardar borrador</button></div>
 </div><aside><div class="card"><h2>Valle Fértil · Dalsa</h2><p class="hint">La guía se crea como BORRADOR. No cambia el inventario hasta que la confirmes.</p><hr style="border:0;border-top:1px solid #edf1f5"><p class="hint"><b>Tipos disponibles</b><br>Normal<br>Exportación<br>Materia prima</p></div><div class="card"><h2>Control de stock</h2><p class="hint">Cada producto mantiene un saldo independiente por clasificación. Una salida de Exportación no descuenta Normal ni Materia prima.</p></div></aside></div></form>
</div>
<script>
let n=1;const products=@json($products->map(fn($p)=>['id'=>$p->id,'label'=>$p->sku.' · '.$p->nombre])->values());const types=@json($tiposMercaderia);
function addRow(){let tr=document.createElement('tr');let ps=products.map(p=>`<option value="${p.id}">${esc(p.label)}</option>`).join('');let ts=types.map(t=>`<option value="${t}">${t.replaceAll('_',' ')}</option>`).join('');tr.innerHTML=`<td><select name="detalles[${n}][product_id]" required><option value="">Seleccionar producto</option>${ps}</select></td><td><select name="detalles[${n}][tipo_mercaderia]" required>${ts}</select></td><td><input type="number" name="detalles[${n}][cantidad]" min=".01" step=".01" required></td><td><button type="button" class="btn remove" onclick="delRow(this)">Quitar</button></td>`;document.getElementById('rows').appendChild(tr);n++}
function delRow(b){if(document.querySelectorAll('#rows tr').length>1)b.closest('tr').remove()}
function esc(s){return String(s).replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]))}
</script>
@endsection