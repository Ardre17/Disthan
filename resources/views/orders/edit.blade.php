@extends('layouts.app')

@section('content')

{{-- DISTAN: avance de armado sincronizado (independiente del despacho) --}}
<style>
.distan-prep-live{margin:12px 0 16px;padding:14px 16px;background:#eff6ff;border:1px solid #bfdbfe;border-radius:12px;color:#1e3a8a;display:flex;gap:16px;align-items:center;justify-content:space-between;flex-wrap:wrap}
.distan-prep-live .dpl-title{font-weight:800;font-size:13px}.distan-prep-live .dpl-sub{font-size:11px;color:#475569;margin-top:3px}
.distan-prep-live .dpl-stats{display:flex;gap:14px;flex-wrap:wrap}.distan-prep-live .dpl-stat{font-size:12px;color:#334155}.distan-prep-live .dpl-stat b{font-size:15px;color:#0f172a;margin-left:4px}
.distan-prep-live .dpl-progress{height:7px;background:#dbeafe;border-radius:99px;overflow:hidden;flex:1;min-width:120px}.distan-prep-live .dpl-progress i{display:block;height:100%;background:#2563eb;width:0;transition:width .25s}
.distan-prep-live .dpl-pct{font-weight:800;font-size:13px;min-width:42px;text-align:right}
.distan-prep-tag{display:inline-flex;align-items:center;gap:4px;margin-top:4px;padding:2px 7px;border-radius:99px;background:#dbeafe;color:#1d4ed8;font-size:10px;font-weight:700;white-space:nowrap}
.distan-prep-tag.partial{background:#fef3c7;color:#92400e}.distan-prep-tag.done{background:#dcfce7;color:#166534}
.distan-migrated-qty-tag{display:inline-flex;align-items:center;margin:4px 0 0 5px;padding:2px 7px;border-radius:99px;background:#f1f5f9;color:#334155;font-size:10px;font-weight:750;white-space:nowrap;border:1px solid #cbd5e1}

.distan-confirm-box{display:block;width:100%;box-sizing:border-box;grid-column:1 / -1;margin:10px 0;padding:12px 14px;border:1px solid #dbe5f0;border-radius:10px;background:#f8fbff;font-size:12px;color:#334155;line-height:1.55;}
.distan-confirm-box .dcb-actions{display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin-top:8px}
.distan-confirm-box .dcb-migrate{border:0;border-radius:7px;padding:8px 13px;background:#1d4ed8;color:#fff;font-weight:750;cursor:pointer;font-size:11px}
.distan-confirm-box .dcb-migrate:disabled{opacity:.55;cursor:wait}
.distan-confirm-box .dcb-btn{border:0;border-radius:7px;padding:7px 11px;background:#15803d;color:#fff;font-weight:750;cursor:pointer;font-size:11px;}
.distan-confirm-box .dcb-btn:disabled{opacity:.55;cursor:wait;}
.distan-confirm-box .dcb-ok{color:#166534;font-weight:750;}
.distan-confirm-box .dcb-wait{color:#92400e;font-weight:700;}

</style>
<div class="distan-prep-live" id="distanPrepLive" data-progress-url="{{ route('preparation.orders.preparation.progress', $order) }}">
  <div><div class="dpl-title">Armado del pedido · sincronización en vivo</div><div class="dpl-sub" id="dplUpdated">Consultando avance compartido…</div></div>
  <div class="dpl-stats"><span class="dpl-stat">Preparado<b id="dplPrepared">—</b></span><span class="dpl-stat">Pendiente<b id="dplPending">—</b></span><span class="dpl-stat">Solicitado<b id="dplRequested">—</b></span></div>
  <div class="dpl-progress"><i id="dplBar"></i></div><div class="dpl-pct" id="dplPercent">0%</div>
</div>
<script>
(function(){
  const box=document.getElementById('distanPrepLive'); if(!box) return;
  const url=box.dataset.progressUrl;
  const fmt=n=>Number(n||0).toLocaleString('es-PE',{maximumFractionDigits:3});
  async function refreshPreparation(){
    try{
      const response=await fetch(url,{headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'},cache:'no-store'});
      if(!response.ok) return;
      const data=await response.json();
      document.getElementById('dplPrepared').textContent=fmt(data.prepared);
      document.getElementById('dplPending').textContent=fmt(data.pending);
      document.getElementById('dplRequested').textContent=fmt(data.requested);
      document.getElementById('dplPercent').textContent=(data.percent||0)+'%';
      document.getElementById('dplBar').style.width=Math.min(100,Math.max(0,Number(data.percent)||0))+'%';
      document.getElementById('dplUpdated').textContent='Actualizado automáticamente · '+new Date().toLocaleTimeString('es-PE',{hour:'2-digit',minute:'2-digit',second:'2-digit'});
      (data.details||[]).forEach(item=>{
        const row=document.querySelector('[data-order-detail="'+item.id+'"]'); if(!row) return;
        let tag=row.querySelector('.distan-prep-tag');
        if(!tag){
          tag=document.createElement('span');tag.className='distan-prep-tag';
          const target=row.querySelector('.oc-pname,.lc-pname,.p-name')||row.querySelector('td:nth-child(2)')||row;
          target.appendChild(tag);
        }
        const prepared=Number(item.prepared)||0, requested=Number(item.requested)||0;
        const dispatched=Number(item.dispatched)||0;
        const pendingDispatch=Math.max(0,requested-dispatched);
        const dispatchPercent=requested>0?Math.min(100,Math.round((dispatched/requested)*100)):0;
        const dispatchedCell=row.querySelector('.oc-dispatched-cell');
        if(dispatchedCell) dispatchedCell.textContent=fmt(dispatched);
        const pendingCell=row.querySelector('.oc-pending-cell');
        if(pendingCell) pendingCell.textContent=fmt(pendingDispatch);
        const dispatchBar=row.querySelector('.oc-progress-bar-fill');
        if(dispatchBar) dispatchBar.style.width=dispatchPercent+'%';
        const dispatchPct=row.querySelector('.oc-progress-pct');
        if(dispatchPct) dispatchPct.textContent=dispatchPercent+'%';
        const status=prepared<=0?'Pendiente':(prepared+0.000001>=requested?'Completo':'Parcial');
        tag.className='distan-prep-tag '+(status==='Completo'?'done':(status==='Parcial'?'partial':''));
        tag.textContent='Armado: '+fmt(prepared)+' / '+fmt(requested)+' · '+status;
        tag.title='Pendiente de armado: '+fmt(item.pending);

        // La cantidad migrada se conserva como trazabilidad y, cuando proviene
        // de retiros físicos Mobile, también debe reflejarse en Despachado.
        const qtyTarget=row.querySelector('.oc-pname,.lc-pname,.p-name')||row.querySelector('td:nth-child(2)')||row;
        let migratedQtyTag=qtyTarget.querySelector('.distan-migrated-qty-tag');
        if(item.migrated_at){
          if(!migratedQtyTag){
            migratedQtyTag=document.createElement('span');
            migratedQtyTag.className='distan-migrated-qty-tag';
            qtyTarget.appendChild(migratedQtyTag);
          }
          migratedQtyTag.textContent='Migrado: '+fmt(item.migrated_quantity)+' un.';
          migratedQtyTag.title='Cantidad de retiro Mobile guardada mediante la migración. La columna Despachado muestra el retiro físico registrado; el despacho formal se confirma por separado.';
        }else if(migratedQtyTag){
          migratedQtyTag.remove();
        }

        // La cantidad migrada se muestra adicionalmente como trazabilidad.
        // Despachado/Pendiente se alimentan de item.dispatched (BD).
        const migratedCell=row.querySelector('.oc-migrated-cell');
        const hasMigration=!!item.migrated_at;
        if(migratedCell){
          migratedCell.textContent=hasMigration?fmt(item.migrated_quantity):'—';
          migratedCell.style.color=hasMigration?'#334155':'#94a3b8';
          migratedCell.style.fontWeight=hasMigration?'800':'500';
          migratedCell.title=hasMigration
            ? 'Cantidad migrada. El retiro físico se refleja también en Despachado; la formalización contable del despacho sigue separada.'
            : 'Este producto todavía no tiene migración registrada.';
        }
        const expandedDetail=document.getElementById('oc-det-'+item.id);
        const expandedMigrated=expandedDetail?.querySelector('.distan-migrated-detail-value');
        if(expandedMigrated){
          expandedMigrated.textContent=hasMigration?fmt(item.migrated_quantity)+' unidades':'Sin migrar';
          expandedMigrated.style.color=hasMigration?'#166534':'#64748b';
        }

        // Mostrar en vivo el nombre del usuario que registró el armado.
        let preparer=row.querySelector('.distan-prepared-by');
        if(!preparer){
          preparer=document.createElement('div');
          preparer.className='distan-prepared-by';
          preparer.style.cssText='margin-top:4px;font-size:11px;color:#475569;font-weight:600;';
          const target=row.querySelector('.oc-pname,.lc-pname,.p-name')||row.querySelector('td:nth-child(2)')||row;
          target.appendChild(preparer);
        }
        preparer.textContent=item.prepared_user?'Armado por: '+item.prepared_user:'Armado por: Pendiente de registro';

        // La columna «Armó» utiliza el mismo usuario que registró la preparación.
        const armadorCell=row.querySelector('.oc-armador-cell');
        if(armadorCell){
          armadorCell.textContent='';
          if(item.prepared_user){
            const persona=document.createElement('span');
            persona.className='oc-persona';
            const icon=document.createElement('span');
            icon.className='oc-persona-icon';
            icon.textContent='👤';
            const name=document.createElement('span');
            name.textContent=item.prepared_user;
            persona.append(icon,name);
            armadorCell.appendChild(persona);
          }else{
            const pending=document.createElement('span');
            pending.className='oc-dash';
            pending.textContent='Sin registrar';
            armadorCell.appendChild(pending);
          }
        }

        const confirmBox=document.querySelector('.distan-confirm-box[data-confirm-url*="/detail/'+item.id+'/confirm-information"]') || row.querySelector('.distan-confirm-box');
        if(confirmBox){
          const isComplete=requested>0 && prepared+0.000001>=requested;
          if(item.confirmed_at){
            const orderType=String(data.order_type||'').toUpperCase();
            const isSupermarket=orderType==='SUPERMERCADO';
            const migrated=!!item.migrated_at;
            const migratedQty=Number(item.migrated_quantity||0);
            const migrationHint=isSupermarket
              ? 'Copiará lote, fechas y responsable, y reflejará en Despachado las unidades realmente retiradas desde Mobile. La salida formal y el stock global se confirman por separado.'
              : 'Copiará lote y fechas y reflejará los retiros Mobile existentes sin descontar el inventario nuevamente.';
            confirmBox.innerHTML='<div><span class="dcb-ok">✓ Información verificada</span>'+(item.confirmed_user?' · '+String(item.confirmed_user).replace(/[<>]/g,''):'')+' · '+new Date(item.confirmed_at).toLocaleString('es-PE')+(item.prepared_user?' · Armado por: '+String(item.prepared_user).replace(/[<>]/g,''):'')+'</div>'+(migrated?'<div class="dcb-ok" style="margin-top:6px">✓ Datos migrados · Cantidad registrada: '+fmt(migratedQty)+' un.</div>':'<div class="dcb-actions"><button type="button" class="dcb-migrate">Migrar confirmación</button><span>'+migrationHint+'</span></div>');
            const migrateBtn=confirmBox.querySelector('.dcb-migrate');
            if(migrateBtn){migrateBtn.onclick=async()=>{migrateBtn.disabled=true;migrateBtn.textContent='Migrando…';try{const res=await fetch(confirmBox.dataset.migrateUrl,{method:'POST',headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest','X-CSRF-TOKEN':confirmBox.dataset.csrf}});const body=await res.json();if(!res.ok)throw new Error(body.message||Object.values(body.errors||{}).flat().join(' '));window.location.reload();}catch(err){alert(err.message||'No se pudo migrar la información.');migrateBtn.disabled=false;migrateBtn.textContent='Migrar confirmación';}};}
          }else if(isComplete){
            confirmBox.innerHTML='<button type="button" class="dcb-btn">Confirmar lote y fechas</button><div style="margin-top:4px">Revisa lote, producción y vencimiento antes de confirmar.</div>';
            const btn=confirmBox.querySelector('button');
            btn.onclick=async()=>{
              btn.disabled=true;btn.textContent='Confirmando…';
              try{
                const res=await fetch(confirmBox.dataset.confirmUrl,{method:'POST',headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest','X-CSRF-TOKEN':confirmBox.dataset.csrf}});
                const body=await res.json();
                if(!res.ok) throw new Error(body.message||Object.values(body.errors||{}).flat().join(' '));
                refreshPreparation();
              }catch(err){alert(err.message||'No se pudo confirmar la información.');btn.disabled=false;btn.textContent='Confirmar lote y fechas';}
            };
          }else{
            confirmBox.innerHTML='<span class="dcb-wait">Pendiente: confirma cuando el armado llegue al 100 %.</span>';
          }
        }
      });

      // Actualizar el panel superior con los operarios de todos los productos.
      const armadores=[...new Set((data.details||[])
        .map(item=>(item.prepared_user||'').trim())
        .filter(Boolean))];
      const nombres=document.getElementById('ocArmadoresNombres');
      const detalle=document.getElementById('ocArmadoresDetalle');
      if(nombres && detalle){
        nombres.classList.toggle('muted',armadores.length===0);
        nombres.textContent=armadores.length===0
          ? 'Aún no registrado'
          : (armadores.length===1 ? armadores[0] : armadores.length+' personas');
        detalle.textContent=armadores.length===0
          ? 'Se mostrará cuando se registre el armado de algún producto.'
          : (armadores.length===1
              ? 'Responsable registrado en la preparación de los productos.'
              : armadores.join(' · '));
      }
    }catch(e){ console.warn('No se pudo actualizar el avance de armado.',e); }
  }
  refreshPreparation();
  window.setInterval(refreshPreparation,6000);
})();
</script>


@php
    // Icono de pestaña e imagen animada de carga, siguiendo el estilo de Kardex.
    $erpLogoUrl = null;
    $erpLogoSvg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><defs><linearGradient id="erpLogoGrad" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#2b8cff"/><stop offset="1" stop-color="#1243a8"/></linearGradient></defs><rect width="64" height="64" rx="15" fill="url(#erpLogoGrad)"/><path fill="#fff" fill-rule="evenodd" d="M17 14h15.5a18 18 0 0 1 0 36H17zM27.5 23.2v17.6h5a8.8 8.8 0 0 0 0-17.6z"/></svg>';
    $erpFavicon = $erpLogoUrl ?: 'data:image/svg+xml,' . rawurlencode($erpLogoSvg);
@endphp

<style>
*{box-sizing:border-box;}
.pg{padding:1.25rem;background:#f1f5f9;min-height:100vh;}
.top-hdr{display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:1.1rem;flex-wrap:wrap;gap:10px;}
.hdr-left h1{font-size:20px;font-weight:700;color:#0f172a;display:flex;align-items:center;gap:8px;}
.hdr-left p{font-size:12px;color:#94a3b8;margin-top:2px;}
.hdr-right{display:flex;gap:8px;align-items:center;flex-wrap:wrap;}
.badge-estado{padding:5px 14px;border-radius:99px;font-size:12px;font-weight:700;color:#fff;}
.kpis{display:grid;grid-template-columns:repeat(4,1fr);gap:10px;margin-bottom:1.1rem;}
@media(max-width:700px){.kpis{grid-template-columns:repeat(2,1fr);}}
.kpi{background:#fff;border:1px solid #e2e8f0;border-radius:10px;padding:.8rem 1rem;display:flex;align-items:center;gap:10px;}
.kpi-icon{width:34px;height:34px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:15px;flex-shrink:0;}
.kpi-label{font-size:10px;color:#94a3b8;font-weight:600;text-transform:uppercase;letter-spacing:.05em;}
.kpi-val{font-size:18px;font-weight:700;color:#1e293b;line-height:1.1;}
.main-layout{display:grid;grid-template-columns:1fr 290px;gap:16px;}
@media(max-width:900px){.main-layout{grid-template-columns:1fr;}}
.left-col{display:flex;flex-direction:column;gap:14px;}
.right-col{display:flex;flex-direction:column;gap:12px;}
.section-card{background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:1.1rem 1.25rem;}
.sec-title{font-size:13px;font-weight:600;color:#1e293b;margin-bottom:.85rem;display:flex;align-items:center;gap:7px;}
.import-row{display:flex;align-items:center;gap:10px;flex-wrap:wrap;}
.file-label{display:inline-flex;align-items:center;gap:6px;padding:7px 12px;border:1px dashed #e2e8f0;border-radius:8px;font-size:12px;color:#64748b;cursor:pointer;background:#f8fafc;flex:1;transition:border-color .15s;}
.file-label:hover{border-color:#2563eb;color:#2563eb;}
.add-grid{display:grid;grid-template-columns:2fr 1fr 1fr auto;gap:8px;align-items:end;}
@media(max-width:600px){.add-grid{grid-template-columns:1fr 1fr;}}
.flabel{font-size:10px;font-weight:600;color:#64748b;text-transform:uppercase;letter-spacing:.05em;display:block;margin-bottom:3px;}
.finput{padding:8px 10px;border:1px solid #e2e8f0;border-radius:8px;font-size:12px;color:#1e293b;background:#fff;outline:none;width:100%;transition:border-color .15s;}
.finput:focus{border-color:#2563eb;box-shadow:0 0 0 3px rgba(37,99,235,.1);}
.products-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:12px;}
.prod-card{background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:1rem;display:flex;flex-direction:column;gap:.65rem;border-left:4px solid;transition:transform .15s;}
.prod-card:hover{transform:translateY(-2px);}
.prod-top{display:flex;justify-content:space-between;align-items:flex-start;}
.prod-name{font-size:13px;font-weight:700;color:#0f172a;}
.prod-sku{font-size:10px;color:#94a3b8;margin-top:1px;}
.prod-badge{font-size:10px;padding:2px 8px;border-radius:99px;font-weight:700;white-space:nowrap;}
.bc{background:#dcfce7;color:#15803d;}
.bp{background:#fef3c7;color:#b45309;}
.bi{background:#fee2e2;color:#b91c1c;}
.info-strip{display:grid;grid-template-columns:1fr 1fr;gap:5px;background:#f8fafc;border-radius:8px;padding:7px 9px;}
.info-item{font-size:11px;color:#64748b;display:flex;align-items:center;gap:4px;}
.info-val{font-weight:600;color:#374151;}
.prog-mini{width:100%;height:5px;background:#e5e7eb;border-radius:99px;overflow:hidden;}
.prog-mini-fill{height:100%;border-radius:99px;}
.fields-box{background:#f8fafc;border-radius:8px;padding:9px 10px;display:flex;flex-direction:column;gap:7px;}
.field-row{display:grid;grid-template-columns:1fr 1fr;gap:7px;}

/* Edición compacta en dos columnas */
.oc-info-grid{
    grid-template-columns:1fr 1fr !important;
    gap:6px;
    margin-bottom:8px;
}
.oc-info-card{
    min-height:34px;
    padding:7px 9px;
    background:#fff;
    border:1px solid #e2e8f0;
    border-radius:7px;
    display:grid;
    grid-template-columns:auto 1fr;
    align-items:center;
    column-gap:6px;
}
.oc-info-card .info-val{
    justify-self:end;
}
.oc-info-card small{
    grid-column:1 / -1;
    color:#94a3b8;
    font-size:9px;
    margin-top:1px;
}
.oc-info-progress{
    grid-column:1 / -1;
    padding:7px 9px;
    background:#fff;
    border:1px solid #e2e8f0;
    border-radius:7px;
    display:grid;
    grid-template-columns:auto 1fr auto;
    align-items:center;
    gap:7px;
}
.oc-info-progress .prog-mini{min-width:0;}
.oc-extra-units{color:#f59e0b !important;}

.oc-fields-grid{
    display:grid !important;
    grid-template-columns:1fr 1fr;
    gap:8px;
    align-items:end;
}
.oc-fields-grid > div{
    min-width:0;
}
.oc-fields-grid .finput{
    width:100%;
    box-sizing:border-box;
}
.oc-fields-grid .paleta-input{
    text-align:left;
    letter-spacing:1px;
}
.oc-form-subtotal{
    min-height:38px;
    padding:8px 10px;
    background:#fff;
    border:1px solid #e2e8f0;
    border-radius:8px;
    display:flex;
    align-items:center;
    justify-content:space-between;
    box-sizing:border-box;
}
.oc-form-subtotal span{
    font-size:11px;
    color:#64748b;
}
.oc-form-subtotal strong{
    font-size:13px;
    color:#0f172a;
}
.oc-form-save{
    display:flex;
    align-items:stretch;
}
.oc-form-save .btn{
    width:100%;
    min-height:38px;
}
@media(max-width:700px){
    .oc-info-grid,
    .oc-fields-grid{
        grid-template-columns:1fr 1fr !important;
    }
}

.paleta-input{width:100%;padding:10px 14px;font-size:17px;border:2px solid #2563eb;border-radius:9px;text-align:center;font-weight:700;letter-spacing:3px;outline:none;background:#fff;transition:box-shadow .15s;}
.paleta-input:focus{box-shadow:0 0 0 3px rgba(37,99,235,.1);}
.subtotal-row{display:flex;justify-content:space-between;align-items:center;}
.subtotal-val{font-size:14px;font-weight:700;color:#0f172a;}
.btn-row-prod{display:grid;grid-template-columns:1fr auto;gap:7px;}
hr.dv{border:none;border-top:1px solid #f1f5f9;}
.btn{display:inline-flex;align-items:center;justify-content:center;gap:5px;padding:8px 14px;border-radius:8px;font-size:12px;font-weight:600;text-decoration:none;cursor:pointer;border:none;transition:opacity .15s;}
.btn:hover{opacity:.85;}
.btn-green{background:#16a34a;color:#fff;}
.btn-blue{background:#2563eb;color:#fff;}
.btn-gray{background:#f1f5f9;color:#475569;border:1px solid #e2e8f0;}
.btn-red{background:#dc2626;color:#fff;}
.resumen-card{background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:1.1rem;}
.resumen-row{display:flex;justify-content:space-between;align-items:center;font-size:13px;color:#64748b;padding:5px 0;border-bottom:1px solid #f1f5f9;}
.resumen-row:last-child{border:none;}
.resumen-val{font-weight:600;color:#1e293b;}
.resumen-total-row{display:flex;justify-content:space-between;align-items:center;padding:8px 0;margin-top:4px;}
.prog-resumen{padding:10px;background:#f8fafc;border-radius:9px;}
.prog-label{display:flex;justify-content:space-between;font-size:11px;color:#64748b;margin-bottom:4px;}
.prog-bar{width:100%;height:7px;background:#e5e7eb;border-radius:99px;overflow:hidden;}
.prog-fill{height:100%;border-radius:99px;}
.legend{display:flex;flex-direction:column;gap:5px;margin-top:4px;}
.leg-row{display:flex;justify-content:space-between;align-items:center;font-size:12px;}
.leg-dot{width:8px;height:8px;border-radius:50%;flex-shrink:0;margin-right:5px;display:inline-block;}

/* ══════════════════════════════
   MAPA DE PALETAS
══════════════════════════════ */
.paleta-map-card {
    background:#fff; border:1px solid #e2e8f0;
    border-radius:12px; overflow:hidden;
}
.paleta-map-header {
    background:#0f172a; padding:10px 14px;
    display:flex; align-items:center; justify-content:space-between;
}
.paleta-map-title {
    font-size:12px; font-weight:700; color:#f8fafc;
    display:flex; align-items:center; gap:7px;
}
.paleta-map-body { padding:12px; }

.paleta-map-grid {
    display:grid;
    grid-template-columns:repeat(auto-fill, minmax(110px,1fr));
    gap:8px;
}

/* Cada caja de paleta en el mapa */
.paleta-box {
    border-radius:10px; border:2px solid transparent;
    padding:10px 8px; text-align:center;
    cursor:pointer; transition:transform .15s, box-shadow .15s;
    position:relative; user-select:none;
}
.paleta-box:hover {
    transform:translateY(-3px);
    box-shadow:0 6px 18px rgba(0,0,0,.12);
}
.paleta-box.estado-completo { background:#dcfce7; border-color:#86efac; }
.paleta-box.estado-parcial { background:#fef3c7; border-color:#fde68a; }
.paleta-box.estado-incompleto{ background:#fee2e2; border-color:#fca5a5; }
.paleta-box.estado-vacia { background:#f8fafc; border-color:#e2e8f0; }

.paleta-box-icon { font-size:22px; margin-bottom:4px; }
.paleta-box-name { font-size:12px; font-weight:800; color:#0f172a; }
.paleta-box-items { font-size:10px; color:#64748b; margin-top:2px; }
.paleta-box-pct { font-size:11px; font-weight:700; margin-top:3px; }
.paleta-box-bar { height:4px; border-radius:99px; background:#e5e7eb; overflow:hidden; margin-top:5px; }
.paleta-box-fill { height:100%; border-radius:99px; }

/* Aviso de paleta llena */
.paleta-box.paleta-llena { opacity:.85; }
.paleta-box-full-badge {
    position:absolute; top:6px; right:6px;
    background:#dc2626; color:#fff; font-size:9px; font-weight:800;
    padding:1px 6px; border-radius:99px;
}

/* Sin paleta chip */
.no-paleta-chip {
    display:flex; align-items:center; justify-content:space-between;
    background:#fff8f0; border:1px dashed #fed7aa;
    border-radius:8px; padding:7px 10px; font-size:12px;
    color:#92400e; margin-top:8px; cursor:pointer;
    transition:background .15s;
}
.no-paleta-chip:hover { background:#fef3e2; }

/* ══════════════════════════════
   MODAL DE DETALLE
══════════════════════════════ */
.pm-overlay {
    display:none; position:fixed; inset:0;
    background:rgba(15,23,42,.62); z-index:2147483000 !important;
    align-items:center; justify-content:center; padding:clamp(10px,2vw,24px);
    isolation:isolate; overscroll-behavior:contain;
}
.pm-overlay.open { display:flex; }
.pm-modal {
    background:#fff; border-radius:16px;
    width:min(760px, calc(100vw - 24px)); max-width:100%;
    max-height:min(92vh, 920px); max-height:min(92dvh, 920px);
    overflow-y:auto; overscroll-behavior:contain;
    box-shadow:0 24px 80px rgba(0,0,0,.32);
    animation:mIn .16s ease; position:relative; z-index:1;
}
@media(max-width:640px){.pm-overlay{align-items:flex-end;padding:0}.pm-modal{width:100%;max-height:94dvh;border-radius:18px 18px 0 0}.pm-body{padding:13px}.pm-kpis{gap:6px}.pm-kpi{padding:7px 5px}}
@keyframes mIn{from{transform:scale(.95);opacity:0}to{transform:scale(1);opacity:1}}
.pm-header {
    padding:14px 18px; display:flex; align-items:center;
    justify-content:space-between; border-bottom:1px solid #f1f5f9;
    position:sticky; top:0; background:#fff; z-index:1;
}
.pm-title { font-size:15px; font-weight:700; color:#0f172a; }
.pm-sub { font-size:11px; color:#94a3b8; margin-top:2px; }
.pm-body { padding:16px 18px; }
.pm-close { background:none; border:none; font-size:20px; cursor:pointer; color:#94a3b8; padding:2px 6px; }

.pm-kpis { display:grid; grid-template-columns:repeat(3,1fr); gap:8px; margin-bottom:14px; }
.pm-kpi {
    background:#f8fafc; border-radius:9px; padding:8px 10px;
    text-align:center; border:1px solid #e2e8f0;
}
.pm-kpi-label { font-size:10px; color:#94a3b8; font-weight:600; text-transform:uppercase; }
.pm-kpi-val { font-size:17px; font-weight:700; color:#1e293b; margin-top:2px; }

.pm-prog-wrap { background:#f8fafc; border-radius:9px; padding:10px 12px; margin-bottom:14px; }
.pm-prog-hdr { display:flex; justify-content:space-between; font-size:11px; color:#64748b; margin-bottom:5px; }
.pm-prog-bar { height:8px; background:#e5e7eb; border-radius:99px; overflow:hidden; }
.pm-prog-fill { height:100%; border-radius:99px; }

.pm-item {
    display:flex; align-items:center; gap:10px;
    padding:9px 0; border-bottom:1px solid #f1f5f9;
}
.pm-item:last-child { border-bottom:none; }
.pm-item-dot { width:9px; height:9px; border-radius:50%; flex-shrink:0; }
.pm-item-name { flex:1; font-size:12px; font-weight:500; color:#374151; }
.pm-item-right{ display:flex; align-items:center; gap:8px; flex-shrink:0; }
.pm-item-qty { font-size:12px; font-weight:700; color:#0f172a; }
.pm-item-badge{ font-size:10px; font-weight:700; padding:2px 7px; border-radius:99px; }

.et-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:1001;align-items:center;justify-content:center;padding:16px;}
.et-overlay.open{display:flex;}
.et-modal{background:#fff;border:1px solid #000;padding:22px 18px;width:300px;max-width:100%;text-align:center;}
.et-label{display:flex;flex-direction:column;align-items:center;gap:6px;color:#000;}
.et-nombre{font-size:14px;font-weight:700;text-transform:uppercase;letter-spacing:.03em;}
.et-cpc{font-size:11px;}
.et-info{margin-top:6px;font-size:11px;line-height:1.7;text-align:center;}
.et-actions{margin-top:16px;display:flex;gap:8px;justify-content:center;}
/* =========================================================
   VISOR 3D DE PALETA
========================================================= */

.p3d-overlay {
    display:none;
    position:fixed;
    inset:0;
    background:rgba(2,6,23,.72);
    z-index:3000;
    align-items:center;
    justify-content:center;
    padding:20px;
}

.p3d-overlay.open {
    display:flex;
}

.p3d-modal {
    width:min(1100px,96vw);
    height:min(760px,92vh);
    background:#f8fafc;
    border-radius:14px;
    overflow:hidden;
    box-shadow:0 25px 80px rgba(0,0,0,.35);
    display:flex;
    flex-direction:column;
}

.p3d-header {
    background:#0f172a;
    color:#fff;
    padding:13px 18px;
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:12px;
}

.p3d-title {
    font-size:16px;
    font-weight:800;
}

.p3d-subtitle {
    font-size:10px;
    color:#94a3b8;
    margin-top:2px;
}

.p3d-close {
    border:0;
    background:#1e293b;
    color:#fff;
    width:34px;
    height:34px;
    border-radius:7px;
    cursor:pointer;
    font-size:18px;
}

.p3d-body {
    flex:1;
    display:grid;
    grid-template-columns:1fr 270px;
    min-height:0;
}

@media(max-width:800px) {
    .p3d-body {
        grid-template-columns:1fr;
    }

    .p3d-panel {
        max-height:240px;
    }
}

/* Área donde gira la paleta */

.p3d-stage {
    position:relative;
    overflow:hidden;
    background:
        radial-gradient(circle at center,#ffffff 0,#f1f5f9 55%,#e2e8f0 100%);
    cursor:grab;
    perspective:1000px;
}

.p3d-stage.dragging {
    cursor:grabbing;
}

/* Contenedor 3D */

.p3d-world {
    position:absolute;
    left:50%;
    top:50%;
    width:600px;
    height:500px;
    transform-style:preserve-3d;
    transform:
        translate(-50%,-50%)
        rotateX(58deg)
        rotateZ(-28deg)
        scale(.85);
    transition:transform .08s linear;
}

/* Base de la paleta */

.p3d-pallet {
    position:absolute;
    left:50%;
    top:50%;
    width:520px;
    height:330px;
    transform:
        translate(-50%,-50%)
        translateZ(0);
    transform-style:preserve-3d;
}

.p3d-pallet-top {
    position:absolute;
    inset:0;
    background:
        repeating-linear-gradient(
            90deg,
            #b9824b 0,
            #b9824b 22px,
            #9f6c3e 23px,
            #9f6c3e 27px
        );
    border:4px solid #704214;
    border-radius:5px;
    box-shadow:
        0 15px 0 #704214,
        0 20px 25px rgba(0,0,0,.25);
}

/* Patas de la paleta */

.p3d-pallet-leg {
    position:absolute;
    width:55px;
    height:35px;
    background:#704214;
    bottom:-45px;
    border-radius:2px;
}

.p3d-pallet-leg.l1 {
    left:35px;
}

.p3d-pallet-leg.l2 {
    left:50%;
    transform:translateX(-50%);
}

.p3d-pallet-leg.l3 {
    right:35px;
}

/* =========================================================
   GRUPOS Y CAJAS 3D
========================================================= */

.p3d-product-group {
    position:absolute;
    transform-style:preserve-3d;
    cursor:grab;
    user-select:none;
    transition:filter .15s;
}

.p3d-product-group.dragging {
    cursor:grabbing;
}

.p3d-product-group:hover {
    filter:brightness(1.05);
}
/* =========================================================
   CAJAS 3D REALES
========================================================= */

.p3d-box {
    position:absolute;
    transform-style:preserve-3d;
    transform-origin:center center;
}

/* CARAS COMUNES */

.p3d-box-face {
    position:absolute;
    display:flex;
    align-items:center;
    justify-content:center;

    box-sizing:border-box;

    border:1.5px solid rgba(0,0,0,.35);
    backface-visibility:hidden;

    overflow:hidden;

    font-size:8px;
    font-weight:800;

    text-align:center;

    user-select:none;
}

/* FRENTE */

.p3d-box-front {
    transform-style:preserve-3d;
}

/* PARTE TRASERA */

.p3d-box-back {
    transform-style:preserve-3d;
}

/* DERECHA */

.p3d-box-right {
    transform-style:preserve-3d;
}

/* IZQUIERDA */

.p3d-box-left {
    transform-style:preserve-3d;
}

/* ARRIBA */

.p3d-box-top {
    transform-style:preserve-3d;
}

/* ABAJO */

.p3d-box-bottom {
    transform-style:preserve-3d;
}

.p3d-face {
    position:absolute;
    display:flex;
    align-items:center;
    justify-content:center;
    box-sizing:border-box;
    border:2px solid;
    backface-visibility:hidden;
    overflow:hidden;
    font-size:8px;
    font-weight:800;
    text-align:center;
    padding:3px;
}

/* FRENTE */
.p3d-front {
    transform:
        translateZ(
            calc(var(--box-depth, 55px) / 2)
        );
}

/* ATRÁS */
.p3d-back {
    transform:
        rotateY(180deg)
        translateZ(
            calc(var(--box-depth, 55px) / 2)
        );
}

/* DERECHA */
.p3d-right {
    transform:
        rotateY(90deg)
        translateZ(
            calc(var(--box-width, 75px) / 2)
        );
    transform-origin:center center;
}

/* IZQUIERDA */
.p3d-left {
    transform:
        rotateY(-90deg)
        translateZ(
            calc(var(--box-width, 75px) / 2)
        );
    transform-origin:center center;
}

/* ARRIBA */
.p3d-top {
    transform:
        rotateX(90deg)
        translateZ(
            calc(var(--box-height, 18px) / 2)
        );
}

/* ABAJO */
.p3d-bottom {
    transform:
        rotateX(-90deg)
        translateZ(
            calc(var(--box-height, 18px) / 2)
        );
}

.p3d-product-group {
    position:absolute;
    transform-style:preserve-3d;
    cursor:grab;
    user-select:none;
    transition:filter .15s;
}

.p3d-product-group.dragging {
    cursor:grabbing;
}

.p3d-product-group:hover {
    filter:brightness(1.05);
}
/*
|--------------------------------------------------------------------------
| PANEL DE EDICIÓN
|--------------------------------------------------------------------------
*/

.p3d-edit-box {
    margin-top:10px;

    padding:10px;

    background:#f8fafc;

    border:1px solid #dbe3ee;

    border-radius:8px;
}

.p3d-edit-title {
    font-size:10px;

    font-weight:800;

    color:#334155;

    margin-bottom:8px;

    text-transform:uppercase;
}

.p3d-edit-row {
    display:grid;

    grid-template-columns:1fr auto;

    gap:7px;

    align-items:center;

    margin-bottom:7px;
}

.p3d-edit-row label {
    font-size:10px;

    color:#64748b;
}

.p3d-edit-row strong {
    font-size:10px;

    color:#0f172a;
}

.p3d-edit-row input[type="range"] {
    grid-column:1 / -1;

    width:100%;
}

/* Panel lateral */

.p3d-panel {
    background:#fff;
    border-left:1px solid #e2e8f0;
    overflow-y:auto;
    padding:15px;
}

.p3d-panel-title {
    font-size:12px;
    font-weight:800;
    color:#334155;
    margin-bottom:10px;
}

.p3d-product-row {
    border:1px solid #e2e8f0;
    border-radius:8px;
    padding:9px;
    margin-bottom:7px;
    cursor:pointer;
    transition:.15s;
}

.p3d-product-row:hover,
.p3d-product-row.selected {
    border-color:#2563eb;
    background:#eff6ff;
}

.p3d-product-name {
    font-size:11px;
    font-weight:700;
    color:#1e293b;
}

.p3d-product-meta {
    font-size:10px;
    color:#64748b;
    margin-top:3px;
}

.p3d-controls {
    margin-top:14px;
    border-top:1px solid #e2e8f0;
    padding-top:12px;
}

.p3d-control-row {
    display:flex;
    justify-content:space-between;
    align-items:center;
    font-size:10px;
    color:#64748b;
    margin-bottom:7px;
}

.p3d-control-row strong {
    color:#1e293b;
}

.p3d-range {
    width:100%;
}

.p3d-help {
    margin-top:12px;
    padding:8px;
    background:#f8fafc;
    border:1px dashed #cbd5e1;
    border-radius:6px;
    font-size:9px;
    color:#64748b;
    line-height:1.5;
}

/* ══════════════════════════════════════════════════════════
   CONTROL DE LA ORDEN · rediseño ERP (prefijo oc-)
   Todo es aditivo: no pisa las clases anteriores.
══════════════════════════════════════════════════════════ */
.oc{
    --oc-navy:#1e3a5f; --oc-blue:#2563eb; --oc-blue-soft:#eaf1ff;
    --oc-green:#16a34a; --oc-green-soft:#dcfce7;
    --oc-orange:#f59e0b; --oc-orange-soft:#fef3c7;
    --oc-red:#dc2626; --oc-red-soft:#fee2e2;
    --oc-text:#0f172a; --oc-muted:#64748b; --oc-line:#e2e8f0; --oc-bg:#f8fafc;
    --oc-mono:'JetBrains Mono',ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;
    color:var(--oc-text);
}
.oc-i{width:16px;height:16px;flex-shrink:0;}
.oc-num{font-family:var(--oc-mono);font-variant-numeric:tabular-nums;}

/* Cabecera */
.oc-head{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:14px;}
.oc-head-l{display:flex;align-items:center;gap:12px;}
.oc-back{width:42px;height:42px;border-radius:10px;border:1px solid var(--oc-line);background:#fff;display:inline-flex;align-items:center;justify-content:center;color:var(--oc-navy);cursor:pointer;text-decoration:none;}
.oc-back .oc-i{width:18px;height:18px;}
.oc-title{font-size:22px;font-weight:800;color:var(--oc-navy);line-height:1.1;margin:0;}
.oc-sub{font-size:13px;color:var(--oc-muted);margin-top:3px;}
.oc-head-r{display:flex;gap:8px;flex-wrap:wrap;align-items:center;}
.oc-btn{display:inline-flex;align-items:center;gap:7px;padding:9px 14px;border:1px solid var(--oc-line);background:#fff;color:var(--oc-blue);border-radius:9px;font-size:13px;font-weight:600;cursor:pointer;text-decoration:none;font-family:inherit;transition:background .15s,border-color .15s;}
.oc-btn:hover{background:#f1f5ff;border-color:#bfd2ff;}
.oc-btn.is-off{opacity:.45;cursor:not-allowed;}
.oc-btn.is-off:hover{background:#fff;border-color:var(--oc-line);}
.oc-btn.sq{padding:9px 11px;}

/* Dropdowns */
.oc-dd{position:relative;}
.oc-dd-menu{display:none;position:absolute;right:0;top:calc(100% + 6px);min-width:230px;background:#fff;border:1px solid var(--oc-line);border-radius:10px;box-shadow:0 12px 30px rgba(15,23,42,.14);padding:8px;z-index:50;}
.oc-dd.open .oc-dd-menu{display:block;}
.oc-dd-item{display:flex;align-items:center;gap:9px;width:100%;padding:9px 10px;border:none;background:none;border-radius:7px;font-size:13px;color:#1e293b;cursor:pointer;text-decoration:none;font-family:inherit;text-align:left;}
.oc-dd-item:hover{background:#f1f5f9;}
.oc-dd-lbl{display:block;font-size:11px;font-weight:700;color:var(--oc-muted);text-transform:uppercase;letter-spacing:.04em;margin:6px 2px 4px;}
.oc-dd-sel{width:100%;padding:8px 10px;border:1px solid var(--oc-line);border-radius:8px;font-size:13px;background:#fff;font-family:inherit;}

/* Tarjetas */
.oc-card{background:#fff;border:1px solid var(--oc-line);border-radius:14px;padding:16px 18px;box-shadow:0 1px 2px rgba(15,23,42,.04);}
.oc-card-t{font-size:15px;font-weight:800;margin:0 0 12px;display:flex;justify-content:space-between;align-items:center;gap:8px;}
.oc-link{font-size:12px;font-weight:600;color:var(--oc-blue);background:var(--oc-blue-soft);border:none;border-radius:7px;padding:5px 10px;cursor:pointer;font-family:inherit;}
.oc-top{display:grid;grid-template-columns:1.35fr 1fr 1.7fr;gap:14px;margin-bottom:14px;}
@media(max-width:1200px){.oc-top{grid-template-columns:1fr 1fr;}.oc-top > :nth-child(3){grid-column:1/-1;}}
@media(max-width:760px){.oc-top{grid-template-columns:1fr;}}
.oc-chip{display:inline-flex;align-items:center;gap:5px;padding:3px 11px;border-radius:99px;font-size:12px;font-weight:700;}

/* Tarjeta de la orden */
.oc-ord-id{display:flex;align-items:center;gap:12px;margin-bottom:14px;flex-wrap:wrap;}
.oc-ord-ic{width:58px;height:58px;border-radius:12px;background:var(--oc-blue-soft);color:var(--oc-blue);display:flex;align-items:center;justify-content:center;}
.oc-ord-ic .oc-i{width:26px;height:26px;}
.oc-ord-num{font-size:26px;font-weight:800;color:var(--oc-navy);font-family:var(--oc-mono);letter-spacing:-.5px;}
.oc-meta{display:grid;grid-template-columns:repeat(4,auto);gap:14px;justify-content:space-between;}
@media(max-width:560px){.oc-meta{grid-template-columns:1fr 1fr;}}
.oc-meta label{display:block;font-size:11px;color:var(--oc-muted);margin-bottom:3px;}
.oc-meta b{font-size:13px;font-weight:600;}
.oc-obs{margin-top:14px;border:1px solid var(--oc-line);border-radius:10px;padding:10px 12px;background:var(--oc-bg);display:flex;gap:10px;align-items:center;color:var(--oc-muted);}
.oc-obs small{display:block;font-size:11px;}
.oc-obs span{font-size:13px;color:#334155;}

/* Donut */
.oc-donut-wrap{display:flex;align-items:center;gap:16px;flex-wrap:wrap;}
.oc-donut{position:relative;width:132px;height:132px;flex-shrink:0;}
.oc-donut svg{transform:rotate(-90deg);}
.oc-donut-c{position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;}
.oc-donut-c b{font-size:24px;font-weight:800;font-family:var(--oc-mono);}
.oc-donut-c small{font-size:11px;color:var(--oc-muted);}
.oc-leg{flex:1;min-width:150px;display:flex;flex-direction:column;gap:8px;}
.oc-leg-r{display:flex;justify-content:space-between;align-items:center;font-size:13px;color:#475569;}
.oc-leg-r i{display:inline-block;width:9px;height:9px;border-radius:50%;margin-right:8px;}
.oc-leg-r b{font-family:var(--oc-mono);color:var(--oc-text);}
.oc-leg-tot{border-top:1px solid var(--oc-line);padding-top:8px;}

/* Paletas */
.oc-pals{display:grid;grid-template-columns:repeat(auto-fill,minmax(112px,1fr));gap:10px;}
.oc-pal-card{border:1px solid var(--oc-line);border-radius:12px;padding:10px 8px;text-align:center;cursor:pointer;position:relative;background:#fff;transition:transform .15s,box-shadow .15s;user-select:none;}
.oc-pal-card:hover{transform:translateY(-3px);box-shadow:0 8px 20px rgba(15,23,42,.1);}
.oc-pal-card.paleta-llena{opacity:.9;}
.oc-pal-ic{color:#334155;display:flex;justify-content:center;margin-bottom:4px;}
.oc-pal-ic .oc-i{width:26px;height:26px;}
.oc-pal-n{font-size:16px;font-weight:800;font-family:var(--oc-mono);}
.oc-pal-st{display:block;margin:6px 0 4px;padding:3px 0;border-radius:6px;font-size:12px;font-weight:700;}
.oc-pal-cj{font-size:12px;color:#475569;}
.oc-pal-it{font-size:10px;color:#94a3b8;margin-top:2px;}
.oc-pal-bar{height:5px;background:#e5e7eb;border-radius:99px;overflow:hidden;margin-top:7px;}
.oc-pal-bar > div{height:100%;border-radius:99px;}
.oc-pal-new{border:2px dashed #cbd5e1;border-radius:12px;color:var(--oc-blue);display:flex;flex-direction:column;align-items:center;justify-content:center;gap:6px;font-weight:700;font-size:13px;cursor:pointer;background:#fbfdff;min-height:130px;font-family:inherit;}
.oc-pal-new:hover{background:#f1f5ff;border-color:#93b4ff;}
.oc-pal-new .oc-i{width:26px;height:26px;}
.oc-pal-sin{display:flex;align-items:center;justify-content:space-between;background:#fff8f0;border:1px dashed #fed7aa;border-radius:8px;padding:8px 12px;font-size:12px;color:#92400e;margin-top:10px;cursor:pointer;}
.oc-pal-sin:hover{background:#fef3e2;}

/* Panel de acciones (importar / agregar) */
.oc-accpanel{display:none;grid-template-columns:1fr 1.6fr;gap:14px;margin-bottom:14px;}
.oc-accpanel.open{display:grid;}
@media(max-width:900px){.oc-accpanel.open{grid-template-columns:1fr;}}

/* Tarjeta de tabla + tabs */
.oc-main{background:#fff;border:1px solid var(--oc-line);border-radius:14px;overflow:hidden;margin-bottom:14px;box-shadow:0 1px 2px rgba(15,23,42,.04);}
.oc-tabsbar{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;border-bottom:1px solid var(--oc-line);padding:0 14px;}
.oc-tabs{display:flex;gap:4px;flex-wrap:wrap;}
.oc-tab{background:none;border:none;padding:15px 14px;font-size:13px;font-weight:600;color:var(--oc-muted);cursor:pointer;display:inline-flex;gap:8px;align-items:center;border-bottom:3px solid transparent;margin-bottom:-1px;font-family:inherit;}
.oc-tab.on{color:var(--oc-blue);border-bottom-color:var(--oc-blue);}
.oc-tools{display:flex;gap:8px;align-items:center;flex-wrap:wrap;padding:8px 0;}
.oc-search{position:relative;}
.oc-search .oc-i{position:absolute;left:11px;top:50%;transform:translateY(-50%);color:#94a3b8;}
.oc-search input{padding:9px 12px 9px 34px;border:1px solid var(--oc-line);border-radius:9px;font-size:13px;width:260px;max-width:100%;outline:none;font-family:inherit;}
.oc-search input:focus{border-color:var(--oc-blue);box-shadow:0 0 0 3px rgba(37,99,235,.1);}
.oc-pane{display:none;}
.oc-pane.on{display:block;}
.oc-scroll{overflow-x:auto;}
.oc-count{padding:8px 16px;font-size:11px;color:var(--oc-muted);border-top:1px solid var(--oc-line);background:var(--oc-bg);}

/* Tabla */
.oc-tbl{width:100%;min-width:1480px;border-collapse:separate;border-spacing:0;font-size:12.5px;}
.oc-tbl th{background:#f1f5f9;color:#334155;font-size:11.5px;font-weight:700;text-align:left;padding:10px;white-space:nowrap;}
.oc-tbl td{padding:9px 10px;border-bottom:1px solid #eef2f7;vertical-align:middle;}
.oc-tbl tr.oc-row:hover td{background:#fafcff;}
/* Resaltado de pérdida total: despacho confirmado con cero unidades */
.oc-tbl tr.oc-row.oc-row-perdida > td,
.oc-tbl tr.oc-row.oc-row-perdida:hover > td,
.oc-tbl tr.oc-row.oc-row-perdida-preview > td,
.oc-tbl tr.oc-row.oc-row-perdida-preview:hover > td{
    background:#fff1f2 !important;
    border-bottom-color:#fecaca;
}
.oc-tbl tr.oc-row.oc-row-perdida > td:first-child,
.oc-tbl tr.oc-row.oc-row-perdida-preview > td:first-child{
    box-shadow:inset 4px 0 0 #dc2626;
}
.oc-tbl tr.oc-row.oc-row-perdida .oc-pname,
.oc-tbl tr.oc-row.oc-row-perdida-preview .oc-pname{
    color:#991b1b;
}
.oc-loss-badge{
    display:inline-flex;
    align-items:center;
    gap:4px;
    margin-top:4px;
    padding:3px 7px;
    border:1px solid #fecaca;
    border-radius:5px;
    background:#fee2e2;
    color:#991b1b;
    font-size:9px;
    font-weight:800;
    line-height:1.2;
    letter-spacing:.025em;
    white-space:nowrap;
}
.oc-loss-badge::before{content:'!';display:inline-flex;align-items:center;justify-content:center;width:13px;height:13px;border-radius:50%;background:#dc2626;color:#fff;font-size:9px;}
.oc-row-perdida .oc-loss-zero,
.oc-row-perdida-preview .oc-loss-zero{color:#b91c1c !important;font-weight:900 !important;}
.oc-tbl .c{text-align:center;}
.oc-prod{display:flex;align-items:center;gap:10px;min-width:200px;}
.oc-thumb{width:42px;height:42px;border-radius:8px;background:#f1f5f9;display:flex;align-items:center;justify-content:center;overflow:hidden;font-size:20px;flex-shrink:0;}
.oc-thumb img{width:100%;height:100%;object-fit:cover;}
.oc-pname{font-weight:700;font-size:13px;color:var(--oc-text);}
.oc-pmarca{font-size:11px;color:var(--oc-muted);}
.oc-av{display:flex;align-items:center;gap:8px;min-width:140px;}
.oc-av-bar{flex:1;height:7px;background:#e5e7eb;border-radius:99px;overflow:hidden;}
.oc-av-bar > div{height:100%;border-radius:99px;}
.oc-av b{font-family:var(--oc-mono);font-size:12px;min-width:38px;text-align:right;}
.oc-pal{display:inline-block;padding:3px 9px;border-radius:7px;background:var(--oc-blue-soft);color:var(--oc-blue);font-weight:700;font-size:12px;font-family:var(--oc-mono);}
.oc-dash{color:#94a3b8;}
.oc-octos-imgs{display:flex;align-items:center;justify-content:center;gap:4px;flex-wrap:wrap;min-width:72px;max-width:105px;}
.oc-oct-img{width:38px;height:38px;object-fit:contain;display:block;border-radius:3px;}
.oc-oct{width:38px;height:38px;background:#111;color:#fff;clip-path:polygon(30% 0,70% 0,100% 30%,100% 70%,70% 100%,30% 100%,0 70%,0 30%);display:inline-flex;flex-direction:column;align-items:center;justify-content:center;font-size:6.5px;font-weight:800;line-height:1.1;text-align:center;margin-right:3px;}
.oc-ult{font-size:12px;line-height:1.35;}
.oc-ult small{color:var(--oc-muted);display:block;}
.oc-acts{display:flex;gap:6px;align-items:center;}
.oc-acts form{display:inline;margin:0;}
.oc-ic{width:34px;height:34px;border:1px solid var(--oc-line);background:#fff;border-radius:8px;display:inline-flex;align-items:center;justify-content:center;cursor:pointer;color:var(--oc-blue);padding:0;}
.oc-ic:hover{background:#f1f5ff;}
.oc-ic.del{color:var(--oc-red);border-color:#fecaca;background:#fff5f5;}
.oc-ic.del:hover{background:#fee2e2;}
.oc-vacio{display:none;text-align:center;padding:26px;color:var(--oc-muted);font-size:13px;}

/* Fila expandible (info + formulario original de edición) */
.oc-detail{display:none;}
.oc-detail.open{display:table-row;}
.oc-detail > td{background:#f8fafc;padding:14px 16px !important;border-bottom:1px solid var(--oc-line);}
.oc-panel{display:grid;grid-template-columns:270px 1fr;gap:18px;align-items:start;}
@media(max-width:980px){.oc-panel{grid-template-columns:1fr;}}
.oc-form{display:grid;grid-column:1 / -1;width:100%;min-width:0;grid-template-columns:1fr 150px 150px 130px;gap:12px;align-items:end;}
.oc-panel > .oc-form{grid-column:1 / -1;}
.oc-form .fields-box{width:100%;min-width:0;}
@media(max-width:1100px){.oc-form{grid-template-columns:1fr 1fr;}.oc-form .fields-box{grid-column:1/-1;}}
.oc-form .fields-box{display:grid;grid-template-columns:repeat(5,1fr);gap:10px;background:transparent;padding:0;}
@media(max-width:700px){.oc-form .fields-box{grid-template-columns:1fr 1fr;}}
.oc-form .field-row{display:contents;}
.oc-form hr.dv{display:none;}
.oc-form > div[style*="margin-top"]{margin-top:0 !important;}
.oc-form .btn-row-prod{margin-top:0 !important;}

/* Historial / documentos */
.oc-simple{width:100%;border-collapse:collapse;font-size:13px;}
.oc-simple th{background:#f1f5f9;text-align:left;padding:10px 14px;font-size:11.5px;color:#334155;}
.oc-simple td{padding:10px 14px;border-bottom:1px solid #eef2f7;}
.oc-docs{padding:16px;display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:12px;}

/* Inferior */
.oc-bottom{display:grid;grid-template-columns:1.25fr 1fr 1fr;gap:14px;}
@media(max-width:1200px){.oc-bottom{grid-template-columns:1fr 1fr;}.oc-bottom > :first-child{grid-column:1/-1;}}
@media(max-width:760px){.oc-bottom{grid-template-columns:1fr;}}
.oc-acc{display:grid;grid-template-columns:repeat(3,1fr);gap:10px;}.oc-close-order-form{margin:0;min-width:0;}
@media(max-width:700px){.oc-acc{grid-template-columns:1fr 1fr;}}
.oc-tile{display:flex;align-items:center;gap:10px;padding:13px 14px;border-radius:10px;border:none;text-align:left;cursor:pointer;text-decoration:none;font-family:inherit;min-height:62px;}
.oc-tile .oc-i{width:26px;height:26px;}
.oc-tile b{display:block;font-size:13px;font-weight:700;}
.oc-tile small{display:block;font-size:11.5px;opacity:.8;margin-top:1px;}
.oc-tile.is-off{opacity:.5;cursor:not-allowed;}
.t-blue{background:#2563eb;color:#fff;}
.t-green{background:#dcfce7;color:#15803d;}
.t-purple{background:#ede9fe;color:#6d28d9;}
.t-orange{background:#fef3c7;color:#b45309;}
.t-sky{background:#e0ecff;color:#1d4ed8;}
.t-gray{background:#f1f5f9;color:#334155;}
.oc-kpi4{display:grid;grid-template-columns:repeat(4,1fr);gap:10px;}
@media(max-width:560px){.oc-kpi4{grid-template-columns:1fr 1fr;}}
.oc-k{border:1px solid var(--oc-line);border-radius:12px;padding:12px 6px;text-align:center;}
.oc-k-ic{width:38px;height:38px;border-radius:50%;margin:0 auto 6px;display:flex;align-items:center;justify-content:center;font-weight:800;}
.oc-k b{display:block;font-size:20px;font-weight:800;font-family:var(--oc-mono);}
.oc-k small{font-size:11px;color:var(--oc-muted);}
.oc-fin{display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap;margin-top:12px;padding:10px 12px;background:var(--oc-bg);border-radius:10px;font-size:12px;color:var(--oc-muted);}
.oc-fin b{color:var(--oc-text);font-family:var(--oc-mono);}
.oc-fin .tot b{color:#15803d;font-size:14px;}
.oc-info{display:grid;grid-template-columns:1fr 1fr;}
@media(max-width:560px){.oc-info{grid-template-columns:1fr;}}
.oc-info > div{display:flex;justify-content:space-between;gap:8px;padding:10px 8px;border-bottom:1px solid #eef2f7;font-size:12.5px;}
.oc-info span{color:var(--oc-muted);}
.oc-info b{font-weight:600;text-align:right;}

/* =========================================================
   DISTAN — CONTROL DE LA ORDEN
   Integración con layouts.app / sidebar existente
   No crea un segundo menú ni una segunda "ventana" de aplicación.
   ========================================================= */
html, body {
    margin: 0 !important;
    padding: 0 !important;
}

#mainContent.main-content {
    width: auto !important;
    max-width: none !important;
    padding: 0 !important;
    overflow-x: hidden;
}

#mainContent.main-content > .pg {
    width: 100% !important;
    max-width: none !important;
    margin: 0 !important;
    padding: 20px 22px 30px !important;
    min-height: 0 !important;
    background: #f1f5f9 !important;
}

/* El contenido interno es el que debe tener límites visuales,
   no el layout completo. */
#mainContent .oc-head,
#mainContent .oc-top,
#mainContent .oc-main,
#mainContent .oc-bottom,
#mainContent .oc-actions,
#mainContent .oc-info,
#mainContent .oc-wrap-inner {
    max-width: none;
}

/* La tabla ocupa todo el ancho disponible y se desplaza horizontalmente
   solo cuando la pantalla realmente no alcanza. */
#mainContent .oc-scroll {
    width: 100%;
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
}

#mainContent .oc-tbl {
    width: 100%;
    min-width: 1180px;
}

/* Evita que cards del layout de la aplicación se aniden dentro de la vista. */
#mainContent .pg > .card,
#mainContent .pg > .container,
#mainContent .pg > .max-w-7xl {
    max-width: none !important;
}

/* Responsive */
@media (max-width: 1100px) {
    #mainContent.main-content > .pg {
        padding: 16px !important;
    }
}

@media (max-width: 768px) {
    #mainContent.main-content > .pg {
        padding: 12px 10px 24px !important;
    }
}


/* ─────────────── RESPONSABLE DE ARMADO ─────────────── */
.oc-armado-card{
    background:#fff;
    border:1px solid #dbe5f0;
    border-radius:14px;
    margin:0 0 14px;
    padding:12px 15px;
    display:flex;
    align-items:center;
    gap:12px;
    box-shadow:0 1px 2px rgba(15,23,42,.04);
}
.oc-armado-icon{
    width:42px;
    height:42px;
    border-radius:11px;
    display:grid;
    place-items:center;
    background:#eff6ff;
    font-size:20px;
    flex:0 0 auto;
}
.oc-armado-body{min-width:0;flex:1;}
.oc-armado-label{
    font-size:9px;
    color:#64748b;
    font-weight:800;
    text-transform:uppercase;
    letter-spacing:.05em;
}
.oc-armado-name{
    color:#0f172a;
    font-size:14px;
    font-weight:850;
    margin-top:2px;
    white-space:nowrap;
    overflow:hidden;
    text-overflow:ellipsis;
}
.oc-armado-name.muted{color:#94a3b8;}
.oc-armado-help{
    font-size:10px;
    color:#94a3b8;
    margin-top:2px;
    white-space:nowrap;
    overflow:hidden;
    text-overflow:ellipsis;
}
.oc-armado-status{
    background:#f8fafc;
    border:1px solid #e2e8f0;
    color:#475569;
    border-radius:999px;
    padding:6px 10px;
    font-size:10px;
    font-weight:800;
    white-space:nowrap;
}
.oc-armador-cell{min-width:125px;}
.oc-persona{
    display:inline-flex;
    align-items:center;
    gap:5px;
    color:#334155;
    font-size:10px;
    font-weight:700;
    max-width:145px;
}
.oc-persona-icon{font-size:12px;}
@media(max-width:700px){
    .oc-armado-card{align-items:flex-start;}
    .oc-armado-status{margin-left:auto;}
}
@media(max-width:520px){
    .oc-armado-card{flex-wrap:wrap;}
    .oc-armado-status{width:100%;text-align:center;}
}


.oc-back-orders{
    display:inline-flex !important;
    align-items:center;
    gap:7px;
    text-decoration:none !important;
    white-space:nowrap;
}
.oc-back-orders span{
    font-size:11px;
    font-weight:800;
    color:#334155;
}
.oc-back-orders:hover{
    border-color:#93c5fd !important;
    background:#eff6ff !important;
    color:#2563eb !important;
}
@media(max-width:600px){
    .oc-back-orders span{display:inline;}
}


/* Buscador desplegable de productos con el mismo comportamiento visual que Kardex */
.erp-product-combo{position:relative;width:100%;min-width:0}
.erp-product-native{position:absolute!important;left:0!important;bottom:0!important;width:1px!important;height:1px!important;opacity:0!important;pointer-events:none!important}
.erp-product-trigger{width:100%;min-height:36px;display:flex;align-items:center;justify-content:space-between;gap:8px;padding:8px 10px;border:1px solid #d5e0ef;border-radius:8px;background:#fff;color:#1e293b;font:inherit;font-size:12px;text-align:left;cursor:pointer}
.erp-product-trigger:focus{outline:0;border-color:#2563eb;box-shadow:0 0 0 3px rgba(37,99,235,.1)}
.erp-product-trigger span{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.erp-product-trigger .erp-placeholder{color:#64748b}
.erp-product-panel{position:absolute;left:0;right:0;top:calc(100% + 6px);z-index:1000;padding:8px;background:#fff;border:1px solid #dfe8f5;border-radius:10px;box-shadow:0 16px 36px rgba(15,42,77,.2)}
.erp-product-panel[hidden]{display:none}
.erp-product-search{width:100%;height:36px;padding:0 10px;margin-bottom:6px;border:1px solid #d5e0ef;border-radius:8px;outline:0;font:inherit;font-size:12px}
.erp-product-search:focus{border-color:#2563eb;box-shadow:0 0 0 2px rgba(37,99,235,.1)}
.erp-product-options{list-style:none;margin:0;padding:0;max-height:220px;overflow-y:auto}
.erp-product-options li{padding:8px 10px;border-radius:7px;font-size:12px;color:#334155;cursor:pointer}
.erp-product-options li:hover,.erp-product-options li.is-active{background:#eef4fd;color:#1d4ed8}
.erp-product-options li.is-selected{font-weight:700;color:#1d4ed8}
.erp-product-empty{padding:12px;text-align:center;color:#94a3b8;font-size:12px}
.erp-view-loader{position:fixed;inset:0;z-index:99999;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:18px;background:rgba(243,247,253,.94);backdrop-filter:blur(4px);opacity:1;visibility:visible;transition:opacity .35s,visibility .35s}
.erp-view-loader.is-hidden{opacity:0;visibility:hidden;pointer-events:none}
.erp-view-loader-logo{position:relative;width:84px;height:84px;display:flex;align-items:center;justify-content:center}
.erp-view-loader-logo img,.erp-view-loader-logo svg{width:64px;height:64px;border-radius:16px;animation:erpLogoPulse 1.4s ease-in-out infinite;box-shadow:0 8px 24px rgba(29,78,216,.3)}
.erp-view-loader-ring{position:absolute;inset:0;border-radius:50%;border:3px solid #d6e4fb;border-top-color:#2563eb;animation:erpLogoSpin 1s linear infinite}
.erp-view-loader-text{font-size:13px;font-weight:700;color:#1e3a5f;letter-spacing:.3px}
.erp-view-loader-bar{width:150px;height:4px;border-radius:99px;background:#dbe6f6;overflow:hidden}
.erp-view-loader-bar i{display:block;width:40%;height:100%;background:#2563eb;border-radius:99px;animation:erpLogoSlide 1.1s ease-in-out infinite}
@keyframes erpLogoSpin{to{transform:rotate(360deg)}}@keyframes erpLogoPulse{0%,100%{transform:scale(1)}50%{transform:scale(1.07)}}@keyframes erpLogoSlide{0%{margin-left:-40%}100%{margin-left:100%}}
@media(max-width:600px){.erp-product-panel{min-width:0}}

</style>
<noscript><style>.erp-view-loader{display:none!important}</style></noscript>
<div class="erp-view-loader" id="erpViewLoader" role="status" aria-live="polite">
    <div class="erp-view-loader-logo"><span class="erp-view-loader-ring"></span>
        @if($erpLogoUrl)<img src="{{ $erpLogoUrl }}" alt="Logo DISTAN">@else{!! $erpLogoSvg !!}@endif
    </div>
    <div class="erp-view-loader-text">Cargando orden...</div><div class="erp-view-loader-bar"><i></i></div>
</div>


<div class="pg">

{{-- ── Datos base (SIN CAMBIOS respecto al original) ── --}}
@php
    $estadoColor = $order->estado === 'COMPLETO' ? '#15803d'
        : ($order->estado === 'PARCIAL' ? '#b45309' : '#b91c1c');
    $totalItems = $order->details->count();
    $armadoresOrden = $order->details
        ->pluck('personal_despacho')
        ->filter(fn($nombre) => trim((string) $nombre) !== '')
        ->map(fn($nombre) => trim((string) $nombre))
        ->unique()
        ->values();
    $armadorPrincipal = $armadoresOrden->count() === 1 ? $armadoresOrden->first() : null;

    $completados = $order->details->where('estado_item','COMPLETO')->count();
    $faltantes = $totalItems - $completados;
    $porcentaje = $totalItems > 0 ? round(($completados / $totalItems) * 100) : 0;
    $progColor = $porcentaje === 100 ? '#22c55e' : ($porcentaje > 40 ? '#f59e0b' : '#ef4444');

    // ── Preparar datos de paletas para el mapa ──────────────────────────
    $paletas = $order->details
        ->filter(fn($d) => !empty($d->paleta))
        ->groupBy('paleta')
        ->sortKeys();

    $sinPaleta = $order->details->filter(fn($d) => empty($d->paleta));

    // ── Límite de ítems por paleta ──────────────────────────────────────
    $paletaMax = 10;
    $paletaCounts = $paletas->map->count();
    $ocEsAdmin = strtolower(trim((string) auth()->user()->role)) === 'admin';
    $suministrosPorDetalle = $suministrosDetalle ?? collect();
    $ocResumenSuministros = collect($suministrosPorDetalle)->flatten(1)->groupBy('caja_id');
@endphp

{{-- ── Datos adicionales para el rediseño (solo lectura, no tocan lógica) ── --}}
@php
    // Rutas opcionales: si las defines, los botones se activan solos.
    // Ej: $ocRutaEtiquetas = route('orders.etiquetas', $order);
    $ocRutaEtiquetas = null;
    $ocRutaGuia      = null;

    $ocFecha = fn($v, $f = 'd/m/Y') => $v ? \Carbon\Carbon::parse($v)->format($f) : '—';
    $ocN     = fn($n) => rtrim(rtrim(number_format((float) $n, 2, '.', ''), '0'), '.');

    $ocParciales  = $order->details->where('estado_item','PARCIAL')->count();
    $ocPendientes = max($totalItems - $completados - $ocParciales, 0);

    $ocSumSol  = (float) $order->details->sum('cantidad_solicitada');
    $ocSumDesp = (float) $order->details->sum('cantidad_despachada');
    $ocSumPend = max($ocSumSol - $ocSumDesp, 0);
    // Color por paleta: mismo nombre = mismo color (tono calculado del número de paleta).
    $ocPalHue = function ($nombre) {
        $nombre = mb_strtoupper(trim((string) $nombre));
        if ($nombre === '') return 0;
        $digits = preg_replace('/\D/', '', $nombre);
        if ($digits !== '') {
            $n = (int) $digits;
        } else {
            $h = 0;
            foreach (mb_str_split($nombre) as $ch) { $h = (($h * 31) + mb_ord($ch)) & 0xFFFFFFFF; }
            $n = $h % 1000;
        }
        return (int) round(fmod($n * 137.508, 360));
    };

    // Pérdida valorizada: si el despacho fue confirmado, todo lo pendiente
    // se considera pérdida. Si no, solo se valoriza la parte que excede el
    // stock disponible actual. Así también se contemplan faltantes parciales.
    $ocMontoPerdida = round((float) $order->details->sum(function ($d) {
        $despachado = (float) ($d->cantidad_despachada ?? 0);
        $pendiente = max((float) ($d->cantidad_solicitada ?? 0) - $despachado, 0);
        if ($pendiente <= 0) return 0;
        $confirmado = (bool) ($d->despacho_confirmado ?? false) || !empty($d->informacion_migrada_at);
        $stockRaw = $d->product->stock ?? null;
        $unidadesPerdidas = $confirmado
            ? $pendiente
            : ($stockRaw !== null ? max($pendiente - max((float) $stockRaw, 0), 0) : 0);
        return round($unidadesPerdidas * (float) ($d->precio_unitario ?? 0), 2);
    }), 2);
    $ocAvance  = $ocSumSol > 0 ? round(($ocSumDesp / $ocSumSol) * 100, 1) : 0;

    $ocMaxNum = $paletas->keys()->map(fn($k) => (int) preg_replace('/\D/', '', (string) $k))->max() ?? 0;
    $ocSiguientePaleta = 'P' . str_pad($ocMaxNum + 1, 2, '0', STR_PAD_LEFT);
    $ocPrimeroSinPaleta = $sinPaleta->first()?->id;

    $ocObs = $order->observaciones ?? $order->observacion ?? null;

    $ocOctLabel = function ($k) {
        $k = mb_strtolower((string) $k);
        if (str_contains($k, 'azuc') || str_contains($k, 'azúc')) return ['ALTO EN', 'AZÚCAR'];
        if (str_contains($k, 'sod'))                              return ['ALTO EN', 'SODIO'];
        if (str_contains($k, 'satur'))                            return ['ALTO EN', 'GRAS.SAT.'];
        if (str_contains($k, 'trans'))                            return ['ALTO EN', 'GRAS.TRANS'];
        return ['', mb_strtoupper(mb_substr($k, 0, 10))];
    };

    $ocCsvRows = $order->details->map(function ($d) {
        $v = $d->fecha_vencimiento ?? ($d->product->fecha_vencimiento ?? null);
        return [
            $d->product->sku ?? '',
            $d->product->nombre ?? '',
            (float) $d->cantidad_solicitada,
            (float) $d->cantidad_despachada,
            max((float) $d->cantidad_solicitada - (float) $d->cantidad_despachada, 0),
            $d->lote ?? '',
            $v ? \Carbon\Carbon::parse($v)->format('d/m/Y') : '',
            $d->paleta ?? '',
            round((float) $d->cantidad_despachada * (float) $d->precio_unitario, 2),
        ];
    })->values();
@endphp

{{-- Iconos (sprite) --}}
<svg width="0" height="0" style="position:absolute" aria-hidden="true"><defs>
    <symbol id="oc-back" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></symbol>
    <symbol id="oc-file" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></symbol>
    <symbol id="oc-printer" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></symbol>
    <symbol id="oc-truck" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="3" width="15" height="13"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></symbol>
    <symbol id="oc-download" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></symbol>
    <symbol id="oc-chev" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></symbol>
    <symbol id="oc-dots" viewBox="0 0 24 24" fill="currentColor"><circle cx="5" cy="12" r="1.8"/><circle cx="12" cy="12" r="1.8"/><circle cx="19" cy="12" r="1.8"/></symbol>
    <symbol id="oc-cart" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 1.98-1.7L23 6H6"/></symbol>
    <symbol id="oc-grid" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></symbol>
    <symbol id="oc-plus" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></symbol>
    <symbol id="oc-box" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="16.5" y1="9.4" x2="7.5" y2="4.21"/><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/></symbol>
    <symbol id="oc-check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></symbol>
    <symbol id="oc-clock" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></symbol>
    <symbol id="oc-history" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="1 4 1 10 7 10"/><path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"/><polyline points="12 7 12 12 15 14"/></symbol>
    <symbol id="oc-search" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></symbol>
    <symbol id="oc-filter" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/></symbol>
    <symbol id="oc-sliders" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="4" y1="21" x2="4" y2="14"/><line x1="4" y1="10" x2="4" y2="3"/><line x1="12" y1="21" x2="12" y2="12"/><line x1="12" y1="8" x2="12" y2="3"/><line x1="20" y1="21" x2="20" y2="16"/><line x1="20" y1="12" x2="20" y2="3"/><line x1="1" y1="14" x2="7" y2="14"/><line x1="9" y1="8" x2="15" y2="8"/><line x1="17" y1="16" x2="23" y2="16"/></symbol>
    <symbol id="oc-eye" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></symbol>
    <symbol id="oc-edit" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 3a2.83 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5L17 3z"/></symbol>
    <symbol id="oc-trash" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></symbol>
    <symbol id="oc-scan" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7V5a2 2 0 0 1 2-2h2"/><path d="M17 3h2a2 2 0 0 1 2 2v2"/><path d="M21 17v2a2 2 0 0 1-2 2h-2"/><path d="M7 21H5a2 2 0 0 1-2-2v-2"/><line x1="7" y1="12" x2="17" y2="12"/></symbol>
</defs></svg>

<div class="oc">

{{-- LOADER PROFESIONAL AISLADO: no intercepta enlaces ni clicks globales --}}
<style>
#distanOrderLoader{display:none;position:fixed;inset:0;z-index:99999;align-items:center;justify-content:center;background:rgba(248,250,252,.72);backdrop-filter:blur(2px);pointer-events:none}
#distanOrderLoader.is-active{display:flex;pointer-events:auto}
.distan-loader-card{width:min(330px,90vw);padding:26px 24px;background:#fff;border:1px solid #e2e8f0;border-radius:18px;box-shadow:0 20px 55px rgba(15,23,42,.16);text-align:center}
.distan-cart-wrap{position:relative;width:64px;height:64px;margin:0 auto 14px;display:flex;align-items:center;justify-content:center}
.distan-cart{width:48px;height:48px;color:#2563eb;animation:distanCartFloat 1.2s ease-in-out infinite}
.distan-spinner{position:absolute;inset:0;border:3px solid #dbeafe;border-top-color:#2563eb;border-radius:50%;animation:distanSpin .85s linear infinite}
.distan-loader-title{font-size:15px;font-weight:800;color:#0f172a}.distan-loader-text{margin-top:5px;font-size:12px;color:#64748b}
.distan-dots span{display:inline-block;animation:distanDots 1.2s infinite;margin-left:2px}.distan-dots span:nth-child(2){animation-delay:.15s}.distan-dots span:nth-child(3){animation-delay:.3s}
@keyframes distanSpin{to{transform:rotate(360deg)}}@keyframes distanCartFloat{0%,100%{transform:translateY(0)}50%{transform:translateY(-3px)}}@keyframes distanDots{0%,60%,100%{opacity:.2}30%{opacity:1}}
</style>
<div id="distanOrderLoader" aria-hidden="true">
  <div class="distan-loader-card">
    <div class="distan-cart-wrap"><div class="distan-spinner"></div><svg class="distan-cart" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/><path d="M3 4h2l2.2 10.2a2 2 0 0 0 2 1.6h7.9a2 2 0 0 0 1.9-1.4L21 8H6"/><path d="M10 9.5l1.8 1.8L15 8.1"/></svg></div>
    <div class="distan-loader-title" id="distanOrderLoaderTitle">Procesando...</div>
    <div class="distan-loader-text">Espera un momento<span class="distan-dots"><span>.</span><span>.</span><span>.</span></span></div>
  </div>
</div>
<script>
(function(){
  window.distanShowOrderLoader=function(title){const l=document.getElementById('distanOrderLoader'),t=document.getElementById('distanOrderLoaderTitle');if(!l)return;if(t)t.textContent=title||'Procesando...';l.classList.add('is-active');l.setAttribute('aria-hidden','false')};
  window.distanHideOrderLoader=function(){const l=document.getElementById('distanOrderLoader');if(!l)return;l.classList.remove('is-active');l.setAttribute('aria-hidden','true')};
  document.querySelectorAll('form.distan-loader-form').forEach(function(f){f.addEventListener('submit',function(){window.distanShowOrderLoader(f.dataset.loaderTitle)})});
})();
</script>



{{-- ══════════ MEJORAS VISUALES (aditivas): formulario uniforme · stock cero · colores de paleta ══════════ --}}
<style>
/* ── 1) Panel de edición: info a la izquierda, formulario a la derecha, sin espacios vacíos ── */
.oc-tbl .oc-detail > td{padding:16px 18px !important;}
.oc-panel{grid-template-columns:300px minmax(0,1fr);gap:14px 18px;align-items:stretch;}
.oc-panel > .info-strip.oc-info-grid{grid-column:1;grid-row:1;align-self:stretch;margin-bottom:0;grid-auto-rows:1fr;background:#fff;border:1px solid #e2e8f0;border-radius:10px;padding:10px;}
.oc-panel > .info-strip.oc-info-grid .oc-info-card,
.oc-panel > .info-strip.oc-info-grid .oc-info-progress{background:#f8fafc;}
.oc-panel > .oc-form{grid-column:2;grid-row:1;grid-template-columns:minmax(0,1fr);align-self:stretch;}
.oc-panel > .distan-confirm-box{grid-column:1 / -1;grid-row:2;margin:0;}
.oc-panel .oc-form .fields-box.oc-fields-grid{
    grid-template-columns:repeat(3,minmax(0,1fr)) !important;
    gap:12px 14px;align-items:end;align-content:center;height:100%;
    background:#fff;border:1px solid #e2e8f0;border-radius:10px;padding:14px 16px;
}
.oc-panel .oc-fields-grid .finput{height:38px;padding:0 10px;font-size:13px;border-radius:8px;}
.oc-panel .oc-fields-grid .paleta-input{font-size:14px;font-weight:800;letter-spacing:2px;text-align:left;border-width:1px;border-color:#e2e8f0;}
.oc-panel .oc-fields-grid .paleta-input.oc-pal-on{border:2px solid hsl(var(--pal-h),65%,48%);background:hsl(var(--pal-h),90%,96%);color:hsl(var(--pal-h),70%,30%);}
.oc-panel .oc-fields-grid .paleta-input.oc-pal-on:focus{box-shadow:0 0 0 3px hsla(var(--pal-h),65%,48%,.2);}
.oc-panel .oc-fields-grid .flabel{margin-bottom:4px;}
.oc-panel .oc-form-subtotal{height:38px;min-height:38px;padding:0 12px;}
.oc-panel .oc-form-subtotal strong{font-family:var(--oc-mono);font-size:14px;}
.oc-panel .oc-form-save .btn{height:38px;min-height:38px;font-size:13px;}
@media(max-width:1100px){
    .oc-panel{grid-template-columns:minmax(0,1fr);}
    .oc-panel > .info-strip.oc-info-grid,
    .oc-panel > .oc-form,
    .oc-panel > .distan-confirm-box{grid-column:1 / -1;grid-row:auto;}
    .oc-panel > .info-strip.oc-info-grid{grid-template-columns:repeat(3,minmax(0,1fr)) !important;}
    .oc-panel > .info-strip.oc-info-grid .oc-info-progress{grid-column:1 / -1;}
}
@media(max-width:700px){
    .oc-panel > .info-strip.oc-info-grid{grid-template-columns:1fr 1fr !important;}
    .oc-panel .oc-form .fields-box.oc-fields-grid{grid-template-columns:1fr 1fr !important;}
    .oc-panel .oc-form-save{grid-column:1 / -1;}
}

/* ── 2) Stock cero: fila en rojo (mientras quede pendiente) ── */
.oc-tbl tr.oc-row.oc-row-sin-stock > td,
.oc-tbl tr.oc-row.oc-row-sin-stock:hover > td{
    background:#fff1f2 !important;
    border-bottom-color:#fecaca;
}
.oc-tbl tr.oc-row.oc-row-sin-stock > td:first-child{box-shadow:inset 4px 0 0 #dc2626;}
.oc-tbl tr.oc-row.oc-row-sin-stock .oc-pname{color:#991b1b;}
.oc-row-sin-stock .oc-loss-zero{color:#b91c1c !important;}
.oc-stock-badge{margin-right:4px;}
[data-loss-badge] ~ [data-stock-badge]{display:none;}
.oc-row:not(.oc-row-sin-stock) [data-stock-badge]{display:none;}

/* ── 3) Colores por paleta (mismo nombre = mismo color) ── */
.oc-pal-card.oc-pal-colored{
    border:2px solid hsl(var(--pal-h),60%,62%);
    background:hsl(var(--pal-h),90%,96%);
    overflow:hidden;
}
.oc-pal-card.oc-pal-colored::before{
    content:'';position:absolute;left:0;right:0;top:0;height:7px;
    background:hsl(var(--pal-h),65%,48%);
}
.oc-pal-card.oc-pal-colored .oc-pal-ic{color:hsl(var(--pal-h),65%,40%);margin-top:4px;}
.oc-pal-card.oc-pal-colored .oc-pal-n{color:hsl(var(--pal-h),70%,30%);}
.oc-pal-card.oc-pal-colored .oc-pal-bar{background:hsl(var(--pal-h),40%,88%);}
.oc-tbl tr.oc-row.oc-row > td.oc-pal-cell{
    background:hsl(var(--pal-h),90%,94%) !important;
    box-shadow:inset 0 0 0 1px hsl(var(--pal-h),60%,80%);
}
.oc-tbl td.oc-pal-cell .oc-pal{
    background:hsl(var(--pal-h),65%,45%);
    color:#fff;
}

/* Suministros por producto - supermercado */
.oc-supplies-summary{margin:14px 0 18px;padding:16px 18px;border:1px solid #dbe5f1;border-radius:15px;background:linear-gradient(135deg,#f8fbff,#fff);box-shadow:0 5px 18px rgba(15,23,42,.045)}
.oc-supplies-head{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:12px}.oc-supplies-head strong{display:block;color:#172554;font-size:14px}.oc-supplies-head small{display:block;color:#64748b;font-size:11px;margin-top:3px}.oc-supplies-tag{background:#eaf2ff;color:#2458a6;padding:5px 9px;border-radius:20px;font-size:10px;font-weight:800}.oc-supplies-list{display:flex;flex-wrap:wrap;gap:8px}.oc-supply-total{display:flex;align-items:center;gap:12px;padding:8px 11px;border:1px solid #e2e8f0;border-radius:10px;background:#fff;font-size:11px;color:#475569}.oc-supply-total b{color:#15803d}.oc-supplies-empty{font-size:11px;color:#94a3b8;padding:7px 0}
.oc-supplies-editor{grid-column:1/-1;border:1px solid #dbe5f1;background:#f8fafc;border-radius:12px;padding:14px;display:grid;grid-template-columns:minmax(220px,.8fr) minmax(300px,1.2fr);gap:14px}.oc-supplies-editor-title{grid-column:1/-1;display:flex;align-items:center;justify-content:space-between;gap:8px}.oc-supplies-editor-title span{font-weight:800;color:#1e293b;font-size:12px}.oc-supplies-editor-title small{font-size:10px;color:#64748b}.oc-supply-field{display:flex;flex-direction:column;gap:7px}.oc-supply-field .flabel{margin-top:2px}.oc-separators-list{display:flex;flex-direction:column;gap:7px}.oc-separator-row{display:grid;grid-template-columns:minmax(0,1fr) 90px 30px;gap:7px;align-items:center}.oc-separator-remove{height:36px;border:1px solid #fecaca;border-radius:8px;background:#fff1f2;color:#be123c;font-size:20px;cursor:pointer}.oc-add-separator{align-self:flex-start;border:1px dashed #93c5fd;background:#eff6ff;color:#1d4ed8;border-radius:8px;padding:8px 11px;font-size:11px;font-weight:800;cursor:pointer}.oc-detail.oc-readonly .oc-form input:not([type=hidden]),.oc-detail.oc-readonly .oc-form select,.oc-detail.oc-readonly .oc-form textarea{background:#f1f5f9!important;color:#475569!important;pointer-events:none}.oc-detail.oc-readonly .oc-form button[type=submit],.oc-detail.oc-readonly .oc-form .oc-add-separator,.oc-detail.oc-readonly .oc-form .oc-separator-remove,.oc-detail.oc-readonly .distan-confirm-box button{display:none!important}
@media(max-width:760px){.oc-supplies-editor{grid-template-columns:1fr}.oc-supplies-editor-title{align-items:flex-start;flex-direction:column}.oc-separator-row{grid-template-columns:minmax(0,1fr) 76px 30px}}

/* ══════════════════════════════════════════════════════════════════
   MEJORA VISUAL · Panel de edición del producto + cabecera fija
   (solo estilos: no cambia campos, nombres ni rutas)
   ══════════════════════════════════════════════════════════════════ */

/* ── A) Tabla de productos: cabecera inmóvil ─────────────────────── */
.oc-scroll.oc-scroll-sticky,
#mainContent .oc-scroll.oc-scroll-sticky{
    overflow:auto;
    max-height:calc(100vh - 170px);
    min-height:320px;
    -webkit-overflow-scrolling:touch;
}
.oc-scroll-sticky .oc-tbl{font-size:13.5px;}
.oc-scroll-sticky .oc-tbl thead th{
    position:sticky;
    top:0;
    z-index:20;
    background:#eaf0f7;
    color:#1e3a5f;
    font-size:12.5px;
    letter-spacing:.02em;
    padding:12px 10px;
    border-bottom:2px solid #cbd5e1;
    box-shadow:0 3px 8px -4px rgba(15,23,42,.25);
}

/* ── B) Panel expandido: distribución general ───────────────────── */
.oc-tbl .oc-detail > td{padding:18px 20px !important;}
.oc-panel{
    grid-template-columns:340px minmax(0,1fr);
    gap:16px 20px;
    align-items:start;
}

/* ── C) Tarjetas de resumen (izquierda): más grandes y sin huecos ─ */
.oc-panel > .info-strip.oc-info-grid{
    align-self:start;
    grid-auto-rows:auto;
    gap:10px;
    padding:14px;
    border-radius:12px;
    box-shadow:0 1px 3px rgba(15,23,42,.05);
}
.oc-panel > .info-strip.oc-info-grid .oc-info-card{
    display:flex;
    flex-direction:column;
    align-items:flex-start;
    justify-content:center;
    gap:4px;
    min-height:84px;
    padding:12px 14px;
    background:#f8fafc;
    border:1px solid #e2e8f0;
    border-radius:10px;
    font-size:12.5px;
    font-weight:600;
    color:#64748b;
}
.oc-panel > .info-strip.oc-info-grid .oc-info-card .info-val{
    justify-self:auto;
    font-family:var(--oc-mono);
    font-size:20px;
    font-weight:800;
    line-height:1.15;
    color:#0f172a;
}
.oc-panel > .info-strip.oc-info-grid .oc-info-card small{
    font-size:11.5px;
    color:#64748b;
    margin-top:0;
}
.oc-panel > .info-strip.oc-info-grid .oc-extra-units{color:#d97706 !important;font-weight:700;}
.oc-panel > .info-strip.oc-info-grid .oc-info-progress{
    grid-column:1 / -1;
    display:grid;
    grid-template-columns:auto minmax(0,1fr) auto;
    align-items:center;
    gap:12px;
    padding:12px 14px;
    background:#f8fafc;
    border:1px solid #e2e8f0;
    border-radius:10px;
    font-size:13px;
    font-weight:700;
    color:#334155;
}
.oc-panel > .info-strip.oc-info-grid .oc-info-progress .prog-mini{height:10px;}
.oc-panel > .info-strip.oc-info-grid .oc-info-progress strong{
    font-family:var(--oc-mono);
    font-size:15px;
}

/* ── D) Formulario (derecha): etiquetas e inputs más legibles ───── */
.oc-panel > .oc-form{align-self:start;}
.oc-panel .oc-form .fields-box.oc-fields-grid{
    grid-template-columns:repeat(3,minmax(0,1fr)) !important;
    gap:16px 18px;
    align-items:end;
    align-content:start;
    height:auto;
    padding:18px 20px;
    border-radius:12px;
    box-shadow:0 1px 3px rgba(15,23,42,.05);
}
.oc-panel .oc-fields-grid .flabel{
    font-size:12px;
    font-weight:700;
    letter-spacing:.04em;
    color:#475569;
    margin-bottom:6px;
}
.oc-panel .oc-fields-grid .finput{
    height:44px;
    font-size:14.5px;
    padding:0 12px;
    border-radius:9px;
}
.oc-panel .oc-fields-grid .paleta-input{font-size:16px;}

/* ── E) Suministros del producto ────────────────────────────────── */
.oc-panel .oc-supplies-editor{
    grid-column:1 / -1;
    grid-template-columns:minmax(0,1fr) minmax(0,1fr);
    gap:16px 24px;
    padding:18px 20px;
    border-radius:12px;
    background:#f8fafc;
}
.oc-panel .oc-supplies-editor-title{
    padding-bottom:10px;
    border-bottom:1px solid #e2e8f0;
}
.oc-panel .oc-supplies-editor-title span{font-size:14.5px;color:#1e3a5f;}
.oc-panel .oc-supplies-editor-title small{font-size:12px;color:#64748b;}
.oc-panel .oc-supply-field{gap:8px;}
.oc-panel .oc-supply-field .flabel{margin:0;}
.oc-panel .oc-supply-field .finput{height:44px;font-size:14px;}

/* Caja: selector + cantidad en la misma fila */
.oc-panel .oc-supply-field:not(.oc-separators-field){
    display:grid;
    grid-template-columns:minmax(0,1fr) 170px;
    column-gap:12px;
    row-gap:6px;
    align-content:start;
}
.oc-panel .oc-supply-field:not(.oc-separators-field) > .flabel:nth-child(1){grid-area:1 / 1;}
.oc-panel .oc-supply-field:not(.oc-separators-field) > select{grid-area:2 / 1;}
.oc-panel .oc-supply-field:not(.oc-separators-field) > .flabel:nth-child(3){grid-area:1 / 2;}
.oc-panel .oc-supply-field:not(.oc-separators-field) > input{grid-area:2 / 2;}

/* Separadores */
.oc-panel .oc-separators-list{gap:10px;}
.oc-panel .oc-separator-row{
    grid-template-columns:minmax(0,1fr) 110px 44px;
    gap:10px;
}
.oc-panel .oc-separator-remove{height:44px;width:44px;border-radius:9px;}
.oc-panel .oc-add-separator{
    padding:10px 14px;
    font-size:12.5px;
    border-radius:9px;
}

/* ── F) Subtotal y guardar ──────────────────────────────────────── */
.oc-panel .oc-form-subtotal{
    grid-column:span 2;
    height:44px;
    min-height:44px;
    padding:0 16px;
    border-radius:9px;
}
.oc-panel .oc-form-subtotal span{font-size:13px;font-weight:600;}
.oc-panel .oc-form-subtotal strong{font-size:17px;}
.oc-panel .oc-form-save{grid-column:span 1;}
.oc-panel .oc-form-save .btn{height:44px;min-height:44px;font-size:14px;font-weight:700;}

/* ── G) Pantallas medianas y celulares ──────────────────────────── */
@media(max-width:1100px){
    .oc-panel{grid-template-columns:minmax(0,1fr);}
    .oc-panel > .info-strip.oc-info-grid{grid-template-columns:repeat(4,minmax(0,1fr)) !important;}
    .oc-panel > .info-strip.oc-info-grid .oc-info-progress{grid-column:1 / -1;}
}
@media(max-width:900px){
    .oc-panel > .info-strip.oc-info-grid{grid-template-columns:repeat(2,minmax(0,1fr)) !important;}
    .oc-panel .oc-supplies-editor{grid-template-columns:minmax(0,1fr);}
}
@media(max-width:700px){
    .oc-panel .oc-form .fields-box.oc-fields-grid{grid-template-columns:1fr 1fr !important;padding:14px;}
    .oc-panel .oc-form-subtotal{grid-column:1 / -1;}
    .oc-panel .oc-form-save{grid-column:1 / -1;}
    .oc-panel .oc-supply-field:not(.oc-separators-field){grid-template-columns:minmax(0,1fr) 120px;}
    .oc-panel .oc-separator-row{grid-template-columns:minmax(0,1fr) 84px 44px;}
}


/* Reserva de lotes: ocupa todo el ancho del panel de edición */
.oc-panel > .oc-reservation-panel{grid-column:1 / -1 !important;grid-row:auto !important;width:100%;min-width:0;box-sizing:border-box;margin-top:0 !important;padding:20px 22px !important;border:1px solid #dbe5f1 !important;border-radius:14px !important;background:#fff !important;box-shadow:0 1px 3px rgba(15,23,42,.05);}
.oc-reservation-panel > div:first-child strong{display:block;font-size:16px;font-weight:800;}
.oc-reservation-panel > div:first-child div{max-width:760px;font-size:13px !important;line-height:1.5;}
.oc-reservation-panel [data-reservation-content]{width:100%;min-width:0;margin-top:16px !important;}
.oc-reservation-panel [data-reservation-content] table{width:100% !important;font-size:13px !important;}
.oc-reservation-panel [data-reservation-content] th{padding:12px 14px !important;background:#f1f5f9;font-size:12px;font-weight:800;border-bottom:1px solid #cbd5e1;}
.oc-reservation-panel [data-reservation-content] td{padding:12px 14px !important;font-size:13px;vertical-align:middle;}
.oc-reservation-panel [data-reservation-content] input[type="number"]{width:130px !important;max-width:100%;height:40px;padding:8px 10px !important;font-size:14px;border:1px solid #cbd5e1 !important;border-radius:8px !important;}
.oc-reservation-panel [data-reservation-content] [data-save-reservation]{min-height:42px;padding:0 20px;font-size:13px;font-weight:700;}
@media(max-width:700px){.oc-panel > .oc-reservation-panel{padding:14px !important;}.oc-reservation-panel [data-reservation-content] input[type="number"]{width:105px !important;}}

/* Vista de productos en cuadrícula: imagen + SKU, estado por color. */
.oc-view-switch{display:flex;align-items:center;border:1px solid var(--oc-line);border-radius:9px;overflow:hidden;background:#fff}
.oc-view-switch button{width:38px;height:36px;border:0;background:#fff;color:#475569;font-size:18px;cursor:pointer}
.oc-view-switch button.on{background:#1d4ed8;color:#fff}
.oc-product-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(132px,1fr));gap:12px;padding:16px}
.oc-product-tile{position:relative;min-height:150px;border:2px solid var(--tile-color,#dc2626);border-radius:14px;background:var(--tile-bg,#fff1f2);padding:12px 9px 10px;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:8px;cursor:pointer;color:#0f172a;transition:transform .14s,box-shadow .14s;font:inherit}
.oc-product-tile:hover{transform:translateY(-2px);box-shadow:0 8px 22px rgba(15,23,42,.12)}
.oc-product-tile .oc-tile-photo{width:76px;height:76px;border-radius:10px;background:rgba(255,255,255,.75);display:flex;align-items:center;justify-content:center;overflow:hidden}
.oc-product-tile img{width:100%;height:100%;object-fit:contain}
.oc-product-tile .oc-tile-noimg{font-size:30px}
.oc-product-tile strong{font-size:14px;font-weight:850;letter-spacing:.02em}
.oc-product-tile .oc-tile-state{position:absolute;right:8px;top:8px;width:25px;height:25px;border-radius:50%;display:grid;place-items:center;background:var(--tile-color);color:#fff;font-weight:900;font-size:14px}
.oc-product-tile.is-complete{--tile-color:#16a34a;--tile-bg:#dcfce7}
.oc-product-tile.is-partial{--tile-color:#eab308;--tile-bg:#fef9c3}
.oc-product-tile.is-pending{--tile-color:#dc2626;--tile-bg:#fee2e2}
.oc-product-tile.is-blocked{filter:saturate(.8)}
.oc-product-tile:disabled{cursor:not-allowed;opacity:.78;transform:none;box-shadow:none}
.oc-product-tile .oc-tile-lock{font-size:9px;font-weight:800;color:#991b1b;background:#fff;border:1px solid #fecaca;border-radius:99px;padding:2px 6px}
.oc-grid-empty{padding:24px;text-align:center;color:#64748b}
.oc-main:not(.oc-list-view) .oc-pane[data-pane="productos"] .oc-scroll{display:none}
.oc-main.oc-list-view .oc-product-grid,.oc-main.oc-list-view .oc-grid-empty{display:none}
.oc-main.oc-list-view .oc-pane[data-pane="productos"] .oc-scroll{display:block}
@media(max-width:560px){.oc-product-grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:9px;padding:11px}.oc-product-tile{min-height:135px}.oc-product-tile .oc-tile-photo{width:68px;height:68px}}


/* Modal de producto: composición propia, independiente de la tabla original.
   Se traslada únicamente .oc-panel al contenedor; la fila permanece en la tabla.
   No modifica ni comparte estilos con el modal de paletas. */
.oc-product-modal-overlay{position:fixed;inset:0;z-index:100500;display:none;align-items:center;justify-content:center;padding:16px;background:rgba(15,23,42,.58);backdrop-filter:blur(2px);overflow:auto;}
.oc-product-modal-overlay.is-open{display:flex;}
.oc-product-modal{width:min(820px,calc(100vw - 32px));max-height:calc(100vh - 32px);margin:auto;background:#f7fafc;border:1px solid #cbd5e1;border-radius:14px;box-shadow:0 24px 70px rgba(15,23,42,.38);overflow:hidden;display:flex;flex-direction:column;}
.oc-product-modal-head{display:flex;align-items:center;gap:12px;min-height:68px;padding:12px 16px;background:#173461;color:#fff;flex:0 0 auto;}
.oc-product-modal-photo{width:48px;height:48px;flex:0 0 48px;border-radius:9px;background:#fff;display:flex;align-items:center;justify-content:center;overflow:hidden;color:#334155;font-size:25px;}
.oc-product-modal-photo img{width:100%;height:100%;object-fit:contain;}
.oc-product-modal-heading{min-width:0;flex:1;}
.oc-product-modal-heading strong{display:block;color:#fff;font-size:14px;font-weight:800;line-height:1.35;}
.oc-product-modal-heading small{display:block;margin-top:3px;color:#c7d7ef;font-size:10px;}
.oc-product-modal-status{display:inline-flex;align-items:center;margin-top:4px;padding:2px 7px;border-radius:99px;background:#dbeafe;color:#1e40af;font-size:9px;font-weight:800;}
.oc-product-modal-close{width:36px;height:36px;flex:0 0 36px;border:0;border-radius:8px;background:rgba(255,255,255,.16);color:#fff;font-size:21px;cursor:pointer;}
.oc-product-modal-close:hover{background:rgba(255,255,255,.26);}
.oc-product-modal-metrics{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:6px;padding:9px 10px 4px;background:#f7fafc;flex:0 0 auto;}
.oc-product-modal-metric{min-width:0;min-height:56px;padding:8px 9px;border:1px solid #dbe3ec;border-radius:9px;background:#fff;}
.oc-product-modal-metric span{display:block;margin-bottom:5px;color:#64748b;font-size:9px;font-weight:700;}
.oc-product-modal-metric b{display:block;color:#172033;font-size:13px;font-weight:850;overflow-wrap:anywhere;}
.oc-product-modal-metric:nth-child(3) b{color:#d97706;}
.oc-product-modal-metric:nth-child(4) b{color:#dc2626;}
.oc-product-modal-meta{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:8px;padding:5px 12px 10px;background:#f7fafc;flex:0 0 auto;}
.oc-product-modal-meta div{min-width:0;font-size:10px;color:#64748b;}
.oc-product-modal-meta b{display:block;margin-top:2px;color:#334155;font-size:10px;font-weight:650;overflow-wrap:anywhere;}
.oc-product-modal-body{display:block;min-height:0;overflow:auto;padding:0 10px 12px;background:#f7fafc;overscroll-behavior:contain;}
.oc-product-modal-content{display:block;width:100%;min-width:0;}
.oc-product-modal-content>.oc-panel{display:grid!important;grid-template-columns:minmax(0,1fr)!important;gap:10px;width:100%;min-width:0;margin:0;padding:0;align-items:stretch;}
.oc-product-modal-content .oc-panel>.info-strip.oc-info-grid{display:grid!important;grid-column:1!important;grid-row:auto!important;grid-template-columns:repeat(3,minmax(0,1fr))!important;width:100%;min-width:0;margin:0;}
.oc-product-modal-content .oc-panel>.distan-confirm-box,.oc-product-modal-content .oc-panel>.oc-form,.oc-product-modal-content .oc-panel>.oc-reservation-panel{grid-column:1!important;grid-row:auto!important;width:100%;min-width:0;}
/* La apertura del producto es de consulta. Los formularios solo aparecen al pulsar Editar. */
.oc-product-modal-content .oc-form,.oc-product-modal-content .oc-reservation-panel,.oc-product-modal-content .distan-confirm-box{display:none!important;}
/* Consulta: solo se ven las tres tarjetas compactas, como en la vista local.
   Peso, cajas y migración permanecen disponibles en la vista de lista. */
.oc-product-modal-content:not(.is-editing) .oc-info-grid{display:none!important;}
.oc-product-modal-content.is-editing .oc-info-grid{display:grid!important;}
.oc-product-modal-content.is-editing .oc-form{display:grid!important;}
.oc-product-modal-content.is-editing .oc-reservation-panel,.oc-product-modal-content.is-editing .distan-confirm-box{display:block!important;}
.oc-product-modal-content.is-editing .oc-product-readonly-summary{display:none!important;}
.oc-product-readonly-summary{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:9px;width:100%;}
.oc-product-readonly-card{min-width:0;min-height:112px;padding:11px 12px;border:1px solid #dce5ed;border-top:3px solid var(--summary-accent,#0f766e);border-radius:10px;background:#fff;box-shadow:0 1px 2px rgba(15,23,42,.04);}
.oc-product-readonly-card:nth-child(2){--summary-accent:#2563eb;}
.oc-product-readonly-card:nth-child(3){--summary-accent:#a34b0b;}
.oc-product-readonly-card h4{margin:0 0 8px;color:var(--summary-accent,#0f766e);font-size:11px;font-weight:850;}
.oc-product-readonly-line{display:flex;justify-content:space-between;gap:10px;padding:4px 0;border-bottom:1px solid #eef2f7;font-size:10px;color:#64748b;}
.oc-product-readonly-line:last-child{border-bottom:0;}
.oc-product-readonly-line b{color:#1e293b;text-align:right;overflow-wrap:anywhere;font-weight:750;}
.oc-product-modal-actions{display:flex;align-items:center;gap:8px;margin-left:auto;}
.oc-product-modal-action-wrap{position:relative;}
.oc-product-modal-edit{display:inline-flex;align-items:center;gap:8px;border:1px solid rgba(255,255,255,.35);border-radius:8px;padding:9px 13px;background:#fff;color:#173461;font-size:11px;font-weight:800;cursor:pointer;white-space:nowrap;}
.oc-product-modal-edit:hover,.oc-product-modal-action-wrap.is-open .oc-product-modal-edit{background:#eaf2ff;}
.oc-product-modal-action-menu{display:none;position:absolute;right:0;top:calc(100% + 7px);z-index:30;min-width:190px;padding:6px;background:#fff;border:1px solid #dbe3ec;border-radius:10px;box-shadow:0 14px 34px rgba(15,23,42,.2);}
.oc-product-modal-action-wrap.is-open .oc-product-modal-action-menu{display:block;}
.oc-product-modal-action-menu button{display:flex;align-items:center;gap:9px;width:100%;padding:9px 10px;border:0;border-radius:7px;background:#fff;color:#334155;text-align:left;font-family:inherit;font-size:11px;font-weight:600;cursor:pointer;}
.oc-product-modal-action-menu button:hover{background:#f1f5f9;color:#173461;}
.oc-product-modal-action-menu button.danger{color:#b91c1c;}
.oc-product-modal-action-menu button:disabled{opacity:.45;cursor:not-allowed;}
.oc-product-modal-action-menu .oc-action-sep{height:1px;margin:5px 3px;background:#e2e8f0;}
/* Controles de organización de la cuadrícula: búsqueda, filtros y modo de vista. */
.oc-tools{display:flex;gap:8px;align-items:center;flex-wrap:wrap;padding:9px 0;}
.oc-view-switch{flex:0 0 auto;box-shadow:0 1px 2px rgba(15,23,42,.05);}
.oc-view-switch button{width:40px;height:36px;}
.oc-tools>.oc-btn{min-height:36px;}
@media(max-width:760px){.oc-product-modal-action-menu{right:-42px;}.oc-product-modal-action-menu button{padding:11px 10px;}.oc-product-modal-actions{gap:5px;}}
.oc-product-modal-content .oc-form .fields-box.oc-fields-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr))!important;width:100%;min-width:0;}
.oc-product-modal-content .oc-supplies-editor{width:100%;min-width:0;}
.oc-product-modal-content .oc-reservation-panel{margin-top:0!important;width:100%;min-width:0;}
.oc-product-modal-content .oc-reservation-panel [data-reservation-content]{overflow-x:auto;}
.oc-product-modal-content .oc-detail.oc-readonly .oc-form input:not([type=hidden]),.oc-product-modal-content .oc-detail.oc-readonly .oc-form select{pointer-events:none;}
@media(max-width:760px){
 .oc-product-modal-overlay{align-items:flex-start;padding:8px 6px;}
 .oc-product-modal{width:calc(100vw - 12px);max-height:calc(100vh - 16px);border-radius:11px;}
 .oc-product-modal-head{padding:10px;gap:9px;}
 .oc-product-modal-photo{width:42px;height:42px;flex-basis:42px;}
 .oc-product-modal-heading strong{font-size:12px;}
 .oc-product-modal-metrics{grid-template-columns:repeat(3,minmax(0,1fr));}
 .oc-product-modal-meta{grid-template-columns:repeat(3,minmax(0,1fr));}
 .oc-product-modal-content .oc-panel>.info-strip.oc-info-grid{grid-template-columns:repeat(2,minmax(0,1fr))!important;}
 .oc-product-modal-content .oc-form .fields-box.oc-fields-grid{grid-template-columns:repeat(2,minmax(0,1fr))!important;}
 .oc-product-modal-content .oc-supplies-editor{grid-template-columns:minmax(0,1fr)!important;}
 .oc-product-readonly-summary{grid-template-columns:1fr!important;}
}
</style>

{{-- ══════════ CABECERA ══════════ --}}
<div class="oc-head">
    <div class="oc-head-l">
        <div>
            <h1 class="oc-title">Control de la orden</h1>
            <div class="oc-sub">Gestiona los productos, despachos y paletas de la orden</div>
        </div>
    </div>
    <div class="oc-head-r">
        <a href="{{ route('orders.pdf',$order) }}" target="_blank" class="oc-btn"><svg class="oc-i"><use href="#oc-file"/></svg> Ver PDF</a>

        @if($ocRutaEtiquetas)
            <a href="{{ $ocRutaEtiquetas }}" target="_blank" class="oc-btn"><svg class="oc-i"><use href="#oc-printer"/></svg> Imprimir etiquetas</a>
        @else
            <button type="button" class="oc-btn is-off" disabled title="Ruta de impresión masiva sin configurar"><svg class="oc-i"><use href="#oc-printer"/></svg> Imprimir etiquetas</button>
        @endif

        @if($ocRutaGuia)
            <a href="{{ $ocRutaGuia }}" class="oc-btn"><svg class="oc-i"><use href="#oc-truck"/></svg> Generar guía</a>
        @else
            <button type="button" class="oc-btn is-off" disabled title="Ruta de guía sin configurar"><svg class="oc-i"><use href="#oc-truck"/></svg> Generar guía</button>
        @endif

        
