"""2.8.0: accesos con permisos por persona dentro de la intranet (Jairo, 24-dic).
Cualquiera pide acceso e indica su rol; el administrador aprueba aquí y elige qué secciones ve y edita.
El servidor aplica los permisos (includes/permisos.php); esto solo arma las pantallas."""
import sys, re
f = sys.argv[1] if len(sys.argv) > 1 else 'plugin/mineroscup/assets/intranet.html'
s = open(f, encoding='utf-8').read()
if 'acc-perm' in s:
    print('ya aplicado'); sys.exit()

def rep(old, new, n=1):
    global s
    assert old in s, old[:80]
    s = s.replace(old, new, n)

# 1. menú según lo que el servidor dice que la persona ve
rep("const allowed=v=>isAdm()||(RVIEWS[ROLE]||RVIEWS.Visitante).includes(v);",
    "const allowed=v=>isAdm()||(window.MCUP&&MCUP.me&&Array.isArray(MCUP.me.vistas)&&MCUP.me.vistas.length?MCUP.me.vistas.includes(v):(RVIEWS[ROLE]||RVIEWS.Visitante).includes(v));\nconst canW=c=>isAdm()||!!(window.MCUP&&MCUP.me&&Array.isArray(MCUP.me.editar)&&MCUP.me.editar.includes(c));")

# 2. quien edita el fixture también puede generarlo
rep("${isAdm()?'<button class=\"p\" id=\"gen\">Generar fixture</button>", "${canW('partidos')?'<button class=\"p\" id=\"gen\">Generar fixture</button>")

# 3. no redibujar mientras se edita un acceso
rep("function soft(){const a=document.activeElement;if((view==='config'&&cfgDirty)||",
    "function soft(){const a=document.activeElement;if((view==='config'&&cfgDirty)||(view==='accesos'&&accDirty)||")

# 4. aviso en el Panel
rep("  ${allowed('consultas')?cqBanner():''}", "  ${isAdm()?accBanner():''}${allowed('consultas')?cqBanner():''}")

# 5. sección Accesos nueva
a = s.index("let accQ='',accHits=[],accNames={};")
b = s.index("/* ---------- partido ---------- */")
NEW = r'''let ACC=null,accOpen='',accMsg='',accBusy=false,accDirty=false;
const accApi=(p,o)=>window.MCUPAPI?MCUPAPI(p,o):Promise.reject(new Error('Sin conexión con el sitio.'));
async function accLoad(){try{ACC=await accApi('accesos');if(window.MCUP&&MCUP.me)MCUP.me.pendientes=ACC.pendientes.length}catch(e){ACC={error:e.message||'error'}}if(view==='accesos'||view==='panel')render()}
function accBanner(){const n=window.MCUP&&MCUP.me?+MCUP.me.pendientes||0:0;if(!n)return '';return `<div class="card cq-banner"><div><h3>${n===1?'Tienes 1 solicitud de acceso':'Tienes '+n+' solicitudes de acceso'} por revisar</h3><p class="small" style="margin:4px 0 0">Apruébalas y elige qué puede ver y editar cada persona.</p></div><a class="btn p" href="#accesos" style="display:inline-flex;align-items:center">Revisar</a></div>`}
function accGrid(rol,p,id){const R=ACC.roles;
  if(rol==='admin')return '<p class="note">El administrador ve y edita todo, incluidos presupuesto, correos, configuración y accesos.</p>';
  if(rol==='escuela')return '<p class="note">La escuela solo ve y edita lo de su propia escuela: sus equipos, jugadores, documentos y consultas. Además ve el fixture, los resultados y los avisos.</p>';
  p=p||(R[rol]&&R[rol].permisos)||{};
  return `<table class="stack acc-perm"><thead><tr><th>Sección</th><th>Sin acceso</th><th>Ver</th><th>Ver y editar</th></tr></thead><tbody>${ACC.secciones.map(x=>{const v=p[x.id]||'';return `<tr><td><b>${esc(x.nombre)}</b></td>${[['','Sin acceso'],['ver','Ver'],['editar','Ver y editar']].map(([o,l])=>`<td data-l="${l}"><input type="radio" name="ap_${esc(id)}_${x.id}" value="${o}" ${v===o?'checked':''} aria-label="${esc(x.nombre)}: ${l}"></td>`).join('')}</tr>`}).join('')}</tbody></table><p class="small mut">Viene marcado lo que trae el rol. Puedes cambiarlo solo para esta persona.</p>`}
function accEditor(a,modo){const R=ACC.roles,rol=modo==='editar'&&a.rol&&R[a.rol]?a.rol:(R[a.pidio]?a.pidio:'visitante');
  const p=modo==='editar'&&a.permisos&&Object.keys(a.permisos).length?a.permisos:null;
  return `<div class="acc-ed" data-acced="${esc(a.id)}"><div class="acc-g2"><label>Rol<select data-acrol="${esc(a.id)}">${Object.entries(R).map(([k,r])=>`<option value="${k}" ${k===rol?'selected':''}>${esc(r.nombre)}</option>`).join('')}</select></label>
   <label data-acescw="${esc(a.id)}" ${rol==='escuela'?'':'hidden'}>Escuela<select data-acesc="${esc(a.id)}"><option value="nueva">Crear ficha nueva con su escuela</option>${ACC.escuelas.map(e=>`<option value="${esc(e.id)}" ${a.escuela===e.id?'selected':''}>${esc(e.nombre)}</option>`).join('')}</select></label></div>
   <p class="small mut" data-acdesc="${esc(a.id)}">${esc(R[rol]?R[rol].desc:'')}</p><div data-acgrid="${esc(a.id)}">${accGrid(rol,p,a.id)}</div>
   <div class="bar" style="margin:10px 0 0"><button class="p" data-acgo="${esc(a.id)}">${modo==='aprobar'?'Aprobar y dar acceso':'Guardar cambios'}</button>${modo==='aprobar'&&a._pend?`<button class="x" data-acrej="${esc(a.id)}">Rechazar</button>`:'<button data-acclose="1">Cancelar</button>'}</div></div>`}
V.accesos=()=>{if(!ACC){accLoad();return head('Accesos','Cargando las solicitudes…')}
  if(ACC.error)return head('Accesos','')+`<div class="banner">No se pudo cargar los accesos: ${esc(ACC.error)}</div>`;
  const R=ACC.roles,rn=k=>R[k]?R[k].nombre:'—';
  const puede=a=>a.rol==='admin'?'Todo':a.rol==='escuela'?'Solo lo de su escuela':ACC.secciones.filter(x=>a.permisos&&a.permisos[x.id]).map(x=>x.nombre+(a.permisos[x.id]==='editar'?' (edita)':' (ve)')).join(', ')||'Solo el panel';
  ACC.pendientes.forEach(a=>a._pend=1);
  return head('Accesos','Quién entra a la intranet y qué puede ver y editar cada persona.')+(accMsg?`<p class="note">${esc(accMsg)}</p>`:'')+
  `<div class="card"><h3>Solicitudes pendientes (${ACC.pendientes.length})</h3>${ACC.pendientes.length?ACC.pendientes.map(a=>`<div class="acc-row"><div class="acc-who"><b>${esc(a.nombre)}</b> <span class="small mut">${esc(a.correo)}${a.telefono?' · '+esc(a.telefono):''}</span><div class="small">Pidió: <b>${esc(rn(a.pidio))}</b>${a.org?' · '+esc(a.org):''} · ${esc(String(a.fecha).slice(0,10))}</div>${a.motivo?`<div class="small mut">“${esc(a.motivo)}”</div>`:''}</div>${accEditor(a,'aprobar')}</div>`).join(''):`<p class="small mut">No hay solicitudes por revisar.${ACC.registro?` Quien necesite entrar la pide aquí: <a href="${esc(ACC.registro)}" target="_blank" rel="noopener">${esc(ACC.registro)}</a>`:''}</p>`}</div>
  <div class="card"><h3>Personas con acceso (${ACC.activos.length})</h3><table class="stack"><thead><tr><th>Persona</th><th>Rol</th><th>Puede</th><th></th></tr></thead><tbody>${ACC.activos.map(a=>`<tr><td data-l="Persona"><b>${esc(a.nombre)}</b><br><span class="small mut">${esc(a.correo)}</span>${a.org?`<br><span class="small mut">${esc(a.org)}</span>`:''}</td><td data-l="Rol">${esc(rn(a.rol))}${a.propios?' <span class="tag">a medida</span>':''}</td><td data-l="Puede" class="small">${esc(puede(a))}</td><td>${a.fijo?`<span class="small mut">${a.id===ME?'Eres tú':'Administrador del sitio'}</span>`:`<div class="bar" style="margin:0"><button class="s" data-acedit="${esc(a.id)}">Cambiar</button><button class="s x" data-acquitar="${esc(a.id)}">Quitar acceso</button></div>`}</td></tr>${accOpen===a.id?`<tr class="acc-open"><td colspan="4">${accEditor(a,'editar')}</td></tr>`:''}`).join('')}</tbody></table></div>
  ${ACC.rechazados.length?`<div class="card"><h3>Rechazados o sin acceso (${ACC.rechazados.length})</h3>${ACC.rechazados.map(a=>`<div class="acc-row"><div class="acc-who"><b>${esc(a.nombre)}</b> <span class="small mut">${esc(a.correo)}</span><div class="small">Pidió: ${esc(rn(a.pidio))}</div></div>${accOpen===a.id?accEditor(a,'aprobar'):`<button class="s" data-acedit="${esc(a.id)}">Dar acceso</button>`}</div>`).join('')}</div>`:''}
  <div class="card"><h3>Roles</h3><table class="stack"><thead><tr><th>Rol</th><th>Qué trae</th></tr></thead><tbody>${Object.values(R).map(r=>`<tr><td><b>${esc(r.nombre)}</b></td><td>${esc(r.desc)}</td></tr>`).join('')}</tbody></table><p class="small mut" style="margin-top:10px">Todo se controla en el servidor: nadie entra sin tu aprobación, y quien no tiene una sección no puede leerla ni cambiarla aunque conozca la dirección. Los administradores del sitio siempre tienen acceso completo, y nadie puede cambiar su propio acceso.</p></div>`};
async function accSend(body){if(accBusy)return;accBusy=true;
  try{const r=await accApi('accesos',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(body)});accMsg=r.msg||'Listo.';toast(accMsg);accOpen='';accDirty=false;await accLoad()}
  catch(e){toast(e.message||'No se pudo guardar.')}finally{accBusy=false}}
document.addEventListener('click',async e=>{const t=e.target.closest&&e.target.closest('[data-acgo],[data-acrej],[data-acedit],[data-acquitar],[data-acclose]');if(!t||!ACC)return;e.stopPropagation();e.preventDefault();const d=t.dataset;
  const all=[...ACC.pendientes,...ACC.activos,...ACC.rechazados],nom=id=>(all.find(x=>x.id===id)||{}).nombre||'esta persona';
  if(d.acclose){accOpen='';accDirty=false;render();return}
  if(d.acedit){accOpen=d.acedit;accDirty=false;render();return}
  if(d.acquitar){if(await ask('¿Quitarle el acceso a '+nom(d.acquitar)+'? Ya no podrá entrar a la intranet.'))accSend({uid:d.acquitar,accion:'quitar'});return}
  if(d.acrej){if(await ask('¿Rechazar la solicitud de '+nom(d.acrej)+'?'))accSend({uid:d.acrej,accion:'rechazar'});return}
  if(d.acgo){const id=d.acgo,box=document.querySelector(`[data-acced="${id}"]`),rol=box.querySelector('[data-acrol]').value,p={};
    ACC.secciones.forEach(x=>{const r=box.querySelector(`input[name="ap_${id}_${x.id}"]:checked`);p[x.id]=r?r.value:''});
    accSend({uid:id,accion:'aprobar',rol,escuela:rol==='escuela'?box.querySelector('[data-acesc]').value:'',permisos:p})}},true);
document.addEventListener('change',e=>{const t=e.target;if(!ACC||!t.closest||!t.closest('[data-acced]'))return;e.stopPropagation();accDirty=true;
  if(t.dataset.acrol!=null){const id=t.dataset.acrol,r=t.value,R=ACC.roles;document.querySelector(`[data-acgrid="${id}"]`).innerHTML=accGrid(r,null,id);
    document.querySelector(`[data-acescw="${id}"]`).hidden=r!=='escuela';document.querySelector(`[data-acdesc="${id}"]`).textContent=R[r]?R[r].desc:''}},true);
if(window.MCUP&&MCUP.me&&MCUP.me.rol==='Administrador')setTimeout(accLoad,1500);

'''
s = s[:a] + NEW + s[b:]

# 6. estilos
CSS = '.acc-row{display:grid;grid-template-columns:minmax(0,1fr);gap:10px;padding:14px 0;border-top:1px solid var(--line)}.acc-row:first-of-type{border-top:0}.acc-ed{background:#faf8f3;border:1px solid var(--line);border-radius:10px;padding:12px 14px}.acc-g2{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:10px}.acc-g2 label{display:flex;flex-direction:column;gap:4px;font-size:14px}.acc-perm td,.acc-perm th{text-align:center}.acc-perm td:first-child,.acc-perm th:first-child{text-align:left}.acc-perm input{width:20px;height:20px}tr.acc-open td{background:#fff}.acc-g2 label[hidden]{display:none}\n'
s = s.replace('</style>', CSS + '</style>', 1)
open(f, 'w', encoding='utf-8').write(s)
print('ok')
