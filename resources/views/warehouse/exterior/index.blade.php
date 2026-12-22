@extends('layouts.app')
@section('content')
@php
    $niveles = [1, 2];
    $porNivel = $ubicaciones->groupBy('nivel');
    $ubicacion = fn($codigo) => $ubicaciones->firstWhere('codigo', $codigo);
@endphp
<style>
.ex-page{background:#f3f6fb;min-height:100vh;padding:18px;color:#334155}
.ex-head{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:14px}
.ex-title{font-size:22px;font-weight:800;color:#1e3a5f}
.ex-sub{font-size:12px;color:#64748b}
.ex-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px;margin-bottom:14px}
.ex-kpi,.ex-card{background:#fff;border:1px solid #e2e8f0;border-radius:12px;box-shadow:0 1px 2px #0f172a08}
.ex-kpi{padding:12px 15px}.ex-kpi span{font-size:11px;color:#64748b}.ex-kpi strong{display:block;font-size:22px;color:#0f172a}
.ex-layout{display:grid;grid-template-columns:minmax(0,1fr) 330px;gap:14px;align-items:start}
.ex-map{padding:14px}.ex-map-top{display:flex;justify-content:space-between;align-items:center;gap:10px;margin-bottom:12px}
.ex-tabs{display:flex;gap:4px;background:#f1f5f9;padding:3px;border-radius:9px}
.ex-tabs button{border:0;border-radius:7px;padding:7px 14px;font-size:12px;font-weight:700;color:#64748b;background:transparent;cursor:pointer}
.ex-tabs button.active{background:#2563eb;color:white}
.ex-floor-scroll{overflow-x:auto}.ex-floor{min-width:850px;display:grid;grid-template-columns:minmax(0,1fr) 170px;gap:12px;padding:12px;background:#f8fafc;border:1px solid #cbd5e1;border-radius:12px}
.ex-main{display:flex;flex-direction:column;gap:9px}.ex-row{display:grid;grid-template-columns:88px minmax(0,1fr);gap:9px;align-items:stretch}
.ex-aux{display:flex;align-items:center;justify-content:center;text-align:center;border:1px dashed #cbd5e1;border-radius:9px;background:#fff;color:#64748b;font-size:10px;font-weight:700;padding:8px;min-height:74px}
.ex-aux.office{background:#f1f5f9}.ex-racks{display:grid;gap:8px;grid-template-columns:repeat(4,minmax(0,1fr))}
.ex-rack{background:#fff;border:1px solid #cbd5e1;border-radius:9px;padding:5px;display:flex;flex-direction:column;gap:4px}
.ex-rack.a5{grid-column:auto}.ex-rack-name{text-align:center;font-size:10px;font-weight:800;color:#1e3a5f}
.ex-slots{display:grid;grid-template-columns:1fr 1fr;gap:4px;flex:1}
.ex-slot{min-height:43px;position:relative;border-radius:5px;border:1px dashed #cbd5e1;background:#f8fafc;color:#94a3b8;display:flex;align-items:center;justify-content:center;flex-direction:column;cursor:pointer;font-size:10px;font-weight:800}
.ex-slot .num{position:absolute;top:2px;left:4px;font-size:8px;opacity:.7}
.ex-slot:hover,.ex-slot.selected{outline:2px solid #2563eb;outline-offset:1px;z-index:2}
.ex-slot.product{background:#dbeafe;border:1px solid #93c5fd;color:#1d4ed8}
.ex-slot.raw{background:#dcfce7;border:1px solid #86efac;color:#166534}
.ex-slot.material{background:#ffedd5;border:1px solid #fdba74;color:#9a3412}
.ex-slot.packaging{background:#f3e8ff;border:1px solid #d8b4fe;color:#7e22ce}
.ex-slot.mixed{background:#fef3c7;border:1px solid #fcd34d;color:#92400e}
.ex-slot.alert{background:#fee2e2;border:1px solid #fca5a5;color:#991b1b}
.ex-aisle{height:30px;border:1px dashed #cbd5e1;border-radius:7px;background:repeating-linear-gradient(90deg,#eef2f7 0,#eef2f7 10px,#f8fafc 10px,#f8fafc 20px);display:flex;align-items:center;justify-content:center;color:#64748b;font-size:10px;font-weight:700}
.ex-side{display:flex;flex-direction:column;gap:10px}
.ex-zone{border:1px solid #cbd5e1;background:#f1f5f9;border-radius:10px;padding:9px;min-height:170px}
.ex-zone h4{text-align:center;font-size:11px;font-weight:800;color:#1e3a5f;margin-bottom:7px}
.ex-zone p{text-align:center;font-size:9px;color:#64748b;margin-bottom:8px}
.ex-free{width:100%;min-height:100px;border:1px dashed #cbd5e1;border-radius:9px;background:#fff;color:#64748b;font-size:11px;font-weight:700;cursor:pointer}
.ex-picking{background:#fff7ed;border-color:#fdba74;color:#9a3412}
.ex-legend{display:flex;flex-wrap:wrap;gap:12px;margin-top:12px;padding:10px;border:1px solid #e2e8f0;background:#fafbfd;border-radius:9px;font-size:10px;color:#475569}
.ex-legend i{display:inline-block;width:10px;height:10px;border-radius:3px;margin-right:4px}
.ex-panel{padding:15px;position:sticky;top:12px}.ex-panel-empty{text-align:center;padding:40px 10px;color:#64748b;font-size:12px}
.ex-panel-head{background:#0f172a;color:white;border-radius:10px;padding:14px;margin:12px 0}
.ex-panel-head strong{display:block;font-size:21px}.ex-meta{display:flex;justify-content:space-between;border-bottom:1px solid #e2e8f0;padding:8px 0;font-size:11px}
.ex-lines{margin-top:12px;display:grid;gap:7px}.ex-line{border:1px solid #e2e8f0;border-radius:8px;padding:9px;font-size:11px}
.ex-line.product{background:#eff6ff;border-color:#bfdbfe}.ex-line.raw{background:#f0fdf4;border-color:#bbf7d0}
.ex-line strong{display:block;margin-bottom:3px}.ex-total{margin-top:12px;background:#f0fdf4;border:1px solid #bbf7d0;border-radius:8px;padding:10px;font-size:11px}
@media(max-width:1100px){.ex-layout{grid-template-columns:1fr}.ex-panel{position:static}.ex-kpis{grid-template-columns:repeat(2,1fr)}}
</style>
<div class="ex-page">
 <div class="ex-head">
  <div><div class="ex-title">Mapa del Almacén Exterior</div><div class="ex-sub">Plano físico precargado · Selecciona una ubicación para consultar su contenido</div></div>
  <a href="{{ route('warehouse.index') }}" style="background:#fff;border:1px solid #e2e8f0;border-radius:8px;padding:9px 13px;font-size:12px;font-weight:700;color:#334155;text-decoration:none">← Almacén principal</a>
 </div>
 @if(session('success'))<div style="padding:10px;background:#ecfdf5;color:#166534;border-radius:8px;margin-bottom:10px">{{ session('success') }}</div>@endif
 @if(session('error'))<div style="padding:10px;background:#fef2f2;color:#991b1b;border-radius:8px;margin-bottom:10px">{{ session('error') }}</div>@endif
 <div class="ex-kpis">
  <div class="ex-kpi"><span>Total de paletas</span><strong>{{ $resumen['ubicaciones'] }}</strong></div>
  <div class="ex-kpi"><span>Ocupadas</span><strong style="color:#2563eb">{{ $resumen['ocupadas'] }}</strong></div>
  <div class="ex-kpi"><span>Libres</span><strong style="color:#16a34a">{{ $resumen['libres'] }}</strong></div>
  <div class="ex-kpi"><span>Alertas</span><strong style="color:#dc2626">{{ $resumen['alertas'] }}</strong></div>
 </div>
 <div class="ex-layout">
  <section class="ex-card ex-map">
   <div class="ex-map-top"><div><strong style="font-size:14px;color:#0f172a">Plano de ubicaciones</strong><div class="ex-sub">Distribución por racks, pasillos y zonas de disposición libre.</div></div>
    <div class="ex-tabs">@foreach($niveles as $n)<button type="button" class="{{ $loop->first?'active':'' }}" onclick="exNivel({{ $n }},this)">Nivel {{ $n }}</button>@endforeach</div>
   </div>
   @foreach($niveles as $nivel)
   <div class="ex-level" id="ex-level-{{ $nivel }}" style="{{ $nivel===1?'':'display:none' }}">
    <div class="ex-floor-scroll"><div class="ex-floor">
     <div class="ex-main">
      <div class="ex-row">
       <div class="ex-aux">Zona de armado<br>Uso temporal</div>
       <div class="ex-racks" style="grid-template-columns:repeat(4,minmax(0,1fr))">
        @foreach([1,2,3,4,5] as $rack)
        <div class="ex-rack {{ $rack===5?'a5':'' }}"><div class="ex-rack-name">A{{ $rack }}</div><div class="ex-slots">
         @foreach(($rack===5?[1,2]:[1,2,3,4]) as $slot)
          @php $u=$ubicacion("N{$nivel}-A{$rack}-".str_pad((string)$slot,2,'0',STR_PAD_LEFT)); @endphp
          @if($u)
          @php $cat=$u->estado_visual; $cls=match($cat){'MATERIA_PRIMA'=>'raw','MATERIAL'=>'material','ENVASE'=>'packaging','MIXTO'=>'mixed','PRODUCTO_TERMINADO'=>'product','ALERTA'=>'alert',default=>'empty'}; @endphp
          <button type="button" class="ex-slot {{ $cls }}" data-id="{{ $u->id }}" data-code="{{ $u->codigo }}" data-name="{{ $u->nombre }}" data-zone="{{ $u->zona }}" data-type="{{ $u->tipo }}" data-state="{{ $u->estado }}" data-total="{{ $u->total_unidades }}" data-lines='@json($u->existencias)' onclick="exSelect(this)"><span class="num">{{ $slot }}</span>{{ $u->productos_distintos ? number_format($u->total_unidades,0) : '' }}</button>
          @endif
         @endforeach
        </div></div>
        @endforeach
       </div>
      </div>
      <div class="ex-aisle">← PASILLO PRINCIPAL · CIRCULACIÓN →</div>
      <div class="ex-row">
       <div class="ex-aux">Mesa de empaque<br>(B1) <br><br>Oficina (B2)</div>
       <div class="ex-racks" style="grid-template-columns:repeat(3,minmax(0,1fr))">
        @foreach([3,4,5] as $rack)
        <div class="ex-rack"><div class="ex-rack-name">B{{ $rack }}</div><div class="ex-slots">
         @foreach([1,2,3,4] as $slot)
          @php $u=$ubicacion("N{$nivel}-B{$rack}-".str_pad((string)$slot,2,'0',STR_PAD_LEFT)); @endphp
          @if($u)
          @php $cat=$u->estado_visual; $cls=match($cat){'MATERIA_PRIMA'=>'raw','MATERIAL'=>'material','ENVASE'=>'packaging','MIXTO'=>'mixed','PRODUCTO_TERMINADO'=>'product','ALERTA'=>'alert',default=>'empty'}; @endphp
          <button type="button" class="ex-slot {{ $cls }}" data-id="{{ $u->id }}" data-code="{{ $u->codigo }}" data-name="{{ $u->nombre }}" data-zone="{{ $u->zona }}" data-type="{{ $u->tipo }}" data-state="{{ $u->estado }}" data-total="{{ $u->total_unidades }}" data-lines='@json($u->existencias)' onclick="exSelect(this)"><span class="num">{{ $slot }}</span>{{ $u->productos_distintos ? number_format($u->total_unidades,0) : '' }}</button>
          @endif
         @endforeach
        </div></div>
        @endforeach
       </div>
      </div>
     </div>
     <div class="ex-side">
      @php $c=$ubicacion("N{$nivel}-SECTOR-C"); @endphp
      <div class="ex-zone"><h4>SECTOR C</h4><p>Disposición libre · Nivel {{ $nivel }}</p>
       @if($c)<button class="ex-free" type="button" data-id="{{ $c->id }}" data-code="{{ $c->codigo }}" data-name="{{ $c->nombre }}" data-zone="{{ $c->zona }}" data-type="{{ $c->tipo }}" data-state="{{ $c->estado }}" data-total="{{ $c->total_unidades }}" data-lines='@json($c->existencias)' onclick="exSelect(this)">Área libre de distribución<br>{{ $c->productos_distintos }} referencias</button>@endif
      </div>
      @if($nivel===1)
      @php $pick=$ubicacion('PICKING'); @endphp
      <div class="ex-zone" style="background:#fff7ed;border-color:#fdba74"><h4 style="color:#9a3412">ZONA DE PICKING</h4><p>Disposición libre</p>
       @if($pick)<button class="ex-free ex-picking" type="button" data-id="{{ $pick->id }}" data-code="{{ $pick->codigo }}" data-name="{{ $pick->nombre }}" data-zone="{{ $pick->zona }}" data-type="{{ $pick->tipo }}" data-state="{{ $pick->estado }}" data-total="{{ $pick->total_unidades }}" data-lines='@json($pick->existencias)' onclick="exSelect(this)">Picking<br>{{ $pick->productos_distintos }} referencias</button>@endif
      </div>
      @endif
     </div>
    </div></div>
   </div>
   @endforeach
   <div class="ex-legend">
    <span><i style="background:#dbeafe"></i>Producto terminado</span><span><i style="background:#dcfce7"></i>Materia prima</span><span><i style="background:#ffedd5"></i>Materiales</span><span><i style="background:#f8fafc;border:1px dashed #cbd5e1"></i>Paleta vacía</span><span><i style="background:#f3e8ff"></i>Envases</span><span><i style="background:#fef3c7"></i>Mixta</span>
   </div>
  </section>
  <aside class="ex-card ex-panel">
   <strong style="font-size:14px;color:#0f172a">Ubicación seleccionada</strong>
   <div class="ex-sub">Detalle del espacio y mercadería registrada.</div>
   <div id="ex-empty" class="ex-panel-empty">▦<br><br>Selecciona una ubicación del plano.</div>
   <div id="ex-detail" style="display:none">
    <div class="ex-panel-head"><span style="font-size:10px;color:#cbd5e1">Código de ubicación</span><strong id="ex-code"></strong><span id="ex-name" style="font-size:11px;color:#cbd5e1"></span><div id="ex-zone" style="font-size:10px;color:#94a3b8;margin-top:5px"></div></div>
    <div class="ex-meta"><span>Estado</span><strong id="ex-state"></strong></div>
    <div class="ex-meta"><span>Referencias</span><strong id="ex-count"></strong></div>
    <div style="font-size:12px;font-weight:800;margin-top:14px;color:#0f172a">Mercadería en la ubicación</div>
    <div id="ex-lines" class="ex-lines"></div>
    <div class="ex-total">Total registrado: <strong id="ex-total"></strong></div>
    <p style="font-size:10px;color:#64748b;margin-top:10px">La asignación y retiro se conectarán con el flujo de movimientos del almacén exterior.</p>
   </div>
  </aside>
 </div>
</div>
<script>
function exNivel(n,btn){document.querySelectorAll('.ex-level').forEach(x=>x.style.display='none');document.getElementById('ex-level-'+n).style.display='block';document.querySelectorAll('.ex-tabs button').forEach(x=>x.classList.remove('active'));btn.classList.add('active');}
function exSelect(el){
 document.querySelectorAll('.ex-slot,.ex-free').forEach(x=>x.classList.remove('selected'));el.classList.add('selected');
 document.getElementById('ex-empty').style.display='none';document.getElementById('ex-detail').style.display='block';
 document.getElementById('ex-code').textContent=el.dataset.code;document.getElementById('ex-name').textContent=el.dataset.name;
 document.getElementById('ex-zone').textContent=el.dataset.zone+' · '+el.dataset.type;document.getElementById('ex-state').textContent=el.dataset.state;
 let lines=[];try{lines=JSON.parse(el.dataset.lines||'[]')}catch(e){}
 document.getElementById('ex-count').textContent=lines.length;
 document.getElementById('ex-total').textContent=Number(el.dataset.total||0).toLocaleString('es-PE')+' unidades';
 const target=document.getElementById('ex-lines');target.innerHTML='';
 if(!lines.length){target.innerHTML='<div class="ex-line">Paleta vacía · Disponible para asignar mercadería.</div>';return;}
 lines.forEach(x=>{const div=document.createElement('div');div.className='ex-line '+(x.tipo_item==='MATERIA_PRIMA'?'raw':'product');const title=document.createElement('strong');title.textContent=x.tipo_item==='MATERIA_PRIMA'?'Materia prima':'Producto terminado';div.append(title);const q=document.createElement('span');q.textContent=Number(x.cantidad||0).toLocaleString('es-PE')+' unidades';div.append(q);if(x.lote){const l=document.createElement('div');l.textContent='Lote: '+x.lote;div.append(l)}if(x.fecha_vencimiento){const f=document.createElement('div');f.textContent='Vence: '+x.fecha_vencimiento;div.append(f)}target.append(div);});
}
</script>
@endsection
