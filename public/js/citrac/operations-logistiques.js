/* CITRAC : saisie des conteneurs, stocks résiduels et formules. */
(() => {
 'use strict';
 const form=document.getElementById('export-form'); if(!form)return;
 const read=id=>{try{return JSON.parse(document.getElementById(id)?.value||'[]');}catch{return [];}};
 const stocks=read('export-lots'), original=read('export-reservations-originales');
 let tcs=read('export-conteneurs'), affectations=read('export-affectations-initiales');
 const byId=new Map(stocks.map(l=>[String(l.id).toLowerCase(),{...l,id:String(l.id).toLowerCase(),pn:Number(l.pn),colis:Number(l.colis)}]));
 tcs.concat(original).forEach(tc=>(tc.lots||[]).forEach(l=>{l.id=String(l.id||'').toLowerCase();}));
 original.forEach(tc=>(tc.lots||[]).forEach(l=>{const s=byId.get(l.id);if(s){s.pn+=Number(l.qteExporter||0);s.colis+=Number(l.nbCartons||0);}}));
 const el=(tag,cls,text)=>{const e=document.createElement(tag);if(cls)e.className=cls;if(text!==undefined)e.textContent=text;return e;};
 const input=(type,value,cb)=>{const e=el('input');e.type=type;e.value=value??'';e.addEventListener('input',()=>{cb(e.value);sync();});return e;};
 const label=(text,control)=>{const e=el('label','exp-field',text);e.append(control);return e;};
 const button=(text,cb)=>{const e=el('button','exp-btn',text);e.type='button';e.addEventListener('click',cb);return e;};
 const number=(value,cb,sacs=false)=>{const e=input('number',value,cb);e.min='0';e.step=sacs?'1':'0.001';return e;};
 let rows=[];
 const grams=value=>Math.round(Number(value||0)*1000);
 function calculate(){
  const used=new Map();
  tcs.forEach(tc=>(tc.lots||[]).forEach(l=>{
   const stock=byId.get(l.id), u=used.get(l.id)||{kg:0,sacs:0};
   const charge=grams(l.qteExporter), ref=grams(stock?.pnReference), refSacs=Number(stock?.colisReference||0);
   const unit=Number(stock?.poidsNetEmballage)|| (refSacs>0?ref/1000/refSacs:0);
   const poids=grams(stock?.pn)-u.kg, sacs=Math.max(0,Number(stock?.colis||0)-u.sacs);
   l.nbCartons=tc.vrac||charge<=0||ref<=0||refSacs<=0?0:Math.min(sacs,charge===poids?sacs:Math.round((charge/1000)/unit));
   u.kg+=charge;u.sacs+=l.nbCartons;used.set(l.id,u);
  }));
 }
 function choices(select,tc,l){
  select.replaceChildren(new Option('Choisir le lot',''));
  byId.forEach(stock=>{
   if(stock.produit!==document.getElementById('produit').value || stock.proprietaire!==document.getElementById('proprietaire').value)return;
   if(stock.id!==l.id && (grams(remaining(stock.id,l).pn)<=0 || (tc.lots||[]).some(other=>other!==l&&other.id===stock.id))) return;
   const rest=remaining(stock.id,l);
   const o=new Option(`${stock.numero} — ${rest.pn.toLocaleString('fr-FR',{maximumFractionDigits:3})} kg disponibles`,stock.id);
   o.selected=stock.id===l.id;select.add(o);
  });
 }
 function refreshRows(){
  calculate();
  rows.forEach(({tc,l,select,sac,kg,info})=>{
   choices(select,tc,l);const rest=remaining(l.id,l), after=remaining(l.id,null), stock=byId.get(l.id);
   sac.value=String(l.nbCartons??0);sac.max=rest.sacs;kg.max=rest.pn;
   const incompatible=!!l.id&&(!stock||stock.produit!==document.getElementById('produit').value||stock.proprietaire!==document.getElementById('proprietaire').value);
   const bad=!!l.id&&!tc.vrac&&(!(Number(stock?.pnReference)>0)||!(Number(stock?.colisReference)>0));
   kg.setCustomValidity(incompatible?'Retirez ce lot : il ne correspond plus au propriétaire et au produit sélectionnés.':bad?'Renseignez le poids net initial et le nombre d’emballages du lot.':l.id&&Number(l.qteExporter)<=0?'Saisissez un poids net charge superieur a zero.':'');
   info.textContent=l.id?`${Number(stock?.poidsNetEmballage || (Number(stock?.pnReference)/Number(stock?.colisReference))).toLocaleString('fr-FR',{maximumFractionDigits:4})} kg nets / emballage — ${after.sacs} emballages / ${after.pn.toLocaleString('fr-FR',{maximumFractionDigits:3})} kg restants apres les chargements saisis`:'Sélectionnez un lot';
  });
 }
 function remaining(id,exclude){let kg=0,sacs=0;tcs.forEach(tc=>(tc.lots||[]).forEach(l=>{if(l!==exclude&&l.id===id){kg+=grams(l.qteExporter);sacs+=Number(l.nbCartons||0);}}));const s=byId.get(id);return {pn:Math.max(0,grams(s?.pn)-kg)/1000,sacs:Math.max(0,(s?.colis||0)-sacs)};}
 function render(){
  const host=document.getElementById('export-tcs');host.replaceChildren();rows=[];calculate();
  tcs.forEach((tc,idx)=>{
   const card=el('div','exp-card');
   const entete=el('div','exp-tc-entete');
   entete.append(el('span','exp-tc-numero',String(idx+1)),el('span','exp-tc-libelle','Conteneur '+(idx+1)+' / '+tcs.length));
   card.append(entete);
   const grid=el('div','exp-grid');
   grid.append(label('N° conteneur',input('text',tc.tc,v=>tc.tc=v)),label('N° plomb',input('text',tc.plomb,v=>tc.plomb=v)));
   const type=el('select');['Tc20','Tc40'].forEach(v=>{const o=new Option(v,v);o.selected=tc.typeTc===v;type.add(o);});type.addEventListener('change',()=>{tc.typeTc=type.value;sync();});grid.append(label('Type',type));
   const vrac=input('checkbox','',()=>tc.vrac=vrac.checked);vrac.checked=!!tc.vrac;grid.append(label('Vrac',vrac));card.append(grid);
   const table=el('table','exp-table');table.dataset.pagination='off';const head=el('thead');const hr=el('tr');['Lot','Nombre d’emballages (sacs, cartons, big bags)','Poids net chargé (kg)','Stock restant disponible','Action'].forEach(t=>hr.append(el('th','',t)));head.append(hr);table.append(head);const body=el('tbody');
   (tc.lots||[]).forEach((l,li)=>{
    const tr=el('tr'), select=el('select');select.add(new Option('Choisir le lot',''));
    choices(select,tc,l);
    select.addEventListener('change',()=>{l.id=select.value;const rest=remaining(l.id,l);l.qteExporter=l.id?rest.pn.toFixed(3):'';render();sync();});
    const sac=number(l.nbCartons,()=>{},true),kg=number(l.qteExporter,v=>{l.qteExporter=v;});
    sac.readOnly=true;sac.title='Calcul automatique : poids net charge / poids net moyen d’un emballage du lot.';
    const info=el('span');rows.push({tc,l,select,sac,kg,info});
    [select,sac,kg,info,button('Retirer',()=>{tc.lots.splice(li,1);render();sync();})].forEach(c=>{const td=el('td');td.append(c);tr.append(td);});body.append(tr);
   });table.append(body);const scroll=el('div','exp-scroll');scroll.append(table);card.append(scroll,button('+ Ajouter un lot',()=>{tc.lots??=[];tc.lots.push({id:'',nbCartons:'',qteExporter:''});render();sync();}),button('Retirer le conteneur',()=>{tcs.splice(idx,1);render();sync();}));host.append(card);
  });
 }
 function renderFormules(){const host=document.getElementById('export-formules');host.replaceChildren();affectations.forEach((a,i)=>{const tr=el('tr'),select=el('select');select.append(document.getElementById('export-formule-options').content.cloneNode(true));select.name=`formules[${i}][id]`;select.value=a.id||'';Array.from(select.options).forEach(o=>{if(o.value&&o.dataset.proprietaire!==document.getElementById('proprietaire').value&&o.value!==a.id)o.disabled=true;});select.addEventListener('change',()=>{a.id=select.value;const o=select.selectedOptions[0];if(!a.volume)a.volume='';renderFormules();sync();});const v=number(a.volume,x=>a.volume=x);v.readOnly=affectations.filter(item=>item.id).length===1&&!!a.id;v.name=`formules[${i}][volume]`;[select,v,button('Retirer',()=>{affectations.splice(i,1);renderFormules();sync();})].forEach(c=>{const td=el('td');td.append(c);tr.append(td);});host.append(tr);});}
 function sync(){refreshRows();document.getElementById('export-conteneurs').value=JSON.stringify(tcs);let kg=0;tcs.forEach(tc=>(tc.lots||[]).forEach(l=>kg+=Number(l.qteExporter||0)));const chosen=affectations.filter(a=>a.id);if(chosen.length===1){chosen[0].volume=kg.toFixed(3);const i=affectations.indexOf(chosen[0]);const field=form.querySelector(`[name="formules[${i}][volume]"]`);if(field)field.value=chosen[0].volume;}const covered=affectations.reduce((n,a)=>n+Number(a.volume||0),0);document.getElementById('export-total').textContent=kg.toLocaleString('fr-FR',{minimumFractionDigits:3});document.getElementById('export-couvert').textContent=covered.toLocaleString('fr-FR',{minimumFractionDigits:3});document.getElementById('export-ecart').textContent=`Écart : ${(kg-covered).toLocaleString('fr-FR')} kg`;}
 document.getElementById('export-add-tc').addEventListener('click',()=>{tcs.push({tc:'',typeTc:'Tc20',plomb:'',lots:[]});render();sync();});
 document.getElementById('export-add-formule').addEventListener('click',()=>{affectations.push({id:'',volume:''});renderFormules();sync();});
 form.addEventListener('submit',()=>sync());
 document.getElementById('produit').addEventListener('change',()=>{filtrerProduits();render();sync();documents();});document.getElementById('client').addEventListener('change',documents);
 function filtrerProduits(){
  const id=document.getElementById('proprietaire').value,p=document.getElementById('produit');
  Array.from(p.options).forEach(o=>{const exclu=!!o.value&&(!id||o.dataset.proprietaire!==id);o.disabled=exclu;o.hidden=exclu;});
  if(p.selectedOptions[0]?.disabled)p.value='';
  const bv=!!id&&p.selectedOptions[0]?.dataset.bv==='1';
  document.querySelectorAll('[data-bv-field]').forEach(zone=>{zone.hidden=!bv;zone.querySelectorAll('input').forEach(c=>{c.disabled=!bv;});});
 }
 document.getElementById('proprietaire').addEventListener('change',()=>{filtrerProduits();render();renderFormules();sync();documents();});
 document.addEventListener('citrac:formule-creee',e=>{const f=e.detail;const option=new Option(f.libelle,f.id);option.dataset.volume=f.volume;option.dataset.proprietaire=f.proprietaire;document.getElementById('export-formule-options').content.append(option);affectations.push({id:f.id,volume:''});renderFormules();sync();});
 let docRequest;
 async function documents(){const produit=document.getElementById('produit').value,client=document.getElementById('client').value,host=document.getElementById('export-doc-liste');host.replaceChildren();if(!produit||!client)return;docRequest?.abort();docRequest=new AbortController();try{const url=new URL(form.dataset.documentsUrl,location.href);url.searchParams.set('produit',produit);url.searchParams.set('client',client);if(form.dataset.dossier)url.searchParams.set('dossier',form.dataset.dossier);const resp=await fetch(url,{signal:docRequest.signal,credentials:'same-origin'});if(!resp.ok)throw Error('Lecture des documents impossible.');const d=await resp.json();document.getElementById('export-doc-modele').textContent=d.personnalise?'Modèle client personnalisé':'Modèle standard';(d.documents||[]).forEach(doc=>{const li=el('li','',`${doc.libelle}${doc.statut?' — '+doc.statut:''} `);if(doc.visualiser){const a=el('a','','Consulter');a.href=doc.visualiser;a.target='_blank';a.rel='noopener';li.append(a);}host.append(li);});}catch(e){if(e.name!=='AbortError')document.getElementById('export-doc-modele').textContent=e.message;}}
 filtrerProduits();render();renderFormules();sync();documents();
})();