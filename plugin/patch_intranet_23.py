"""Cambios 2.3.0 sobre la intranet del plugin (assets/intranet.html).

Uso: python3 patch_intranet_23.py mineroscup/assets/intranet.html
- Ocupa todo el ancho de la pantalla y usa la identidad negro/oro de la Mineros Cup (fondo claro).
- Escuelas: ficha completa de cada inscripción en línea y botón "Confirmar inscripción".
- Equipos: adultos responsables (máx. 3) con certificado de inhabilidades.
- Panel y Registro: avisos de inscripciones por revisar y certificados pendientes.
"""
import sys

p = sys.argv[1]
h = open(p, encoding='utf-8').read()
if 'MCUP-2.3.0' in h:
    print('ya aplicado'); sys.exit(0)


def R(a, b):
    global h
    assert h.count(a) == 1, ('NO ENCONTRADO', a[:90])
    h = h.replace(a, b)


CSS = '''
/* MCUP-2.3.0: ancho completo e identidad negro/oro, manteniendo el fondo claro */
:root{--bg:#f6f4ef;--card:#fff;--ink:#141414;--mut:#5f5a50;--line:#e4dfd3;--g:#141414;--g2:#fff1c7;--y:#F5B82E;--ok:#1f7a45}
main{max-width:none;padding:clamp(18px,2.4vw,40px) clamp(16px,3vw,48px)}
nav{background:#fbfaf6;color:#141414;border-right:1px solid var(--line)}
nav .brand{border-bottom:3px solid var(--y);color:#141414}
nav a:hover{background:rgba(245,184,46,.18)}nav a.on{background:#141414;color:#F5B82E}
.hero{background:#141414;color:#fff;border:0}.hero p{color:#e8e4da}.hero h1{color:#fff}
.hero p.small[style]{color:var(--y)!important}
.cdown div{background:var(--y);border:0}.cdown b{color:#141414}.cdown span{color:#141414}
button.p{background:#141414;border-color:#141414;color:#fff}button.y{background:var(--y);border-color:var(--y)}
.tag{background:#efeadf}.tag.ok{background:#dcf1e3;color:#14532d}
.cred{border-color:#141414}.cred .h{background:#141414}.cred .num{color:#141414}
.mcup-userbar{position:fixed;right:10px;bottom:10px;z-index:99;font:13px system-ui;background:#141414;color:#fff;border-radius:8px;padding:6px 10px;opacity:.92}
.mcup-userbar a{color:#F5B82E}
@media(max-width:860px){nav{background:#fbfaf6}}
.ficha h3{margin:18px 0 8px}.ficha dl{display:grid;grid-template-columns:max-content 1fr;gap:4px 14px;margin:0}.ficha dt{color:var(--mut)}.ficha dd{margin:0}
.ficha .eqx{border:1px solid var(--line);border-radius:10px;padding:10px 12px;margin-bottom:10px}
.dlg.wide{width:min(980px,100%)}
.adx{border:1px solid var(--line);border-radius:10px;padding:12px;margin-bottom:10px}
.adx .fg{margin:8px 0}
'''
R('</style>\n<script>new MutationObserver', CSS + '</style>\n<script>new MutationObserver')

# ---------- utilidades ----------
R("function toast(m){", """const REV=()=>['Administrador','Carga de datos','Inscripciones'].includes(ROLE);
const ADR=['Entrenador o DT','Ayudante técnico','Delegado','Preparador físico','Kinesiólogo o paramédico'];
const CEST={Falta:'b',Recibido:'w',Observado:'b',Aprobado:'ok'};
function rutOk(r){r=String(r||'').replace(/[^0-9kK]/g,'').toUpperCase();if(r.length<2)return false;const dv=r.slice(-1),n=r.slice(0,-1);if(!/^\\d+$/.test(n))return false;let s=0,m=2;for(let i=n.length-1;i>=0;i--){s+=+n[i]*m;m=m===7?2:m+1}let e=11-s%11;e=e===11?'0':e===10?'K':String(e);return e===dv}
function adStats(q){const A=(q&&q.adultos)||[];return{n:A.length,ok:A.filter(a=>a.cert?.estado==='Aprobado').length,rec:A.filter(a=>a.cert?.estado==='Recibido').length,falta:A.filter(a=>!a.cert||!a.cert.estado||a.cert.estado==='Falta'||a.cert.estado==='Observado').length}}
function toast(m){""")

# ---------- Escuelas: etiquetas, ficha y adultos ----------
R("""<h3>${esc(e.nombre)} <span class="tag ${e.estado==='Retirada'?'b':e.estado==='Confirmada'?'':'w'}">${esc(e.estado||'Sin estado')}</span></h3>""",
  """<h3>${esc(e.nombre)} <span class="tag ${e.estado==='Retirada'?'b':e.estado==='Confirmada'?'ok':'w'}">${esc(e.estado||'Sin estado')}</span>${e.folio?` <span class="tag">N° ${esc(e.folio)}</span>`:''}${e.origen&&e.estado==='Inscrita'?' <span class="tag w">En línea · por revisar</span>':''}</h3>""")
R("""<div class="bar" style="margin:0"><button class="s" data-ed="escuelas:${esc(e.id)}">Editar</button><button class="s" data-new="equipos" data-pre="escuela:${esc(e.id)}">+ Equipo</button></div></div>""",
  """<div class="bar" style="margin:0"><button class="s p" data-ficha="${esc(e.id)}">Ver ficha</button><button class="s" data-ed="escuelas:${esc(e.id)}">Editar</button><button class="s" data-new="equipos" data-pre="escuela:${esc(e.id)}">+ Equipo</button></div></div>""")
R("""${eq.length?`<div class="bar" style="margin:0">${eq.map(x=>`<button class="s" data-ed="equipos:${esc(x.id)}">${esc(cat(x.cat).nombre)}${x.grupo?' · Gr. '+esc(x.grupo):''} · ${S.jugadores.filter(j=>j.equipo===x.id).length} jug.</button>`).join('')}</div>`:''}</div>`}""",
  """${eq.length?`<div class="bar" style="margin:0">${eq.map(x=>{const a=adStats(x);return `<span style="display:inline-flex;gap:0"><button class="s" data-ed="equipos:${esc(x.id)}" style="border-radius:8px 0 0 8px">${esc(cat(x.cat).nombre)}${x.grupo?' · Gr. '+esc(x.grupo):''} · ${S.jugadores.filter(j=>j.equipo===x.id).length} jug.</button><button class="s" data-adul="${esc(x.id)}" style="border-radius:0 8px 8px 0;border-left:0" title="Adultos responsables y certificados de inhabilidades">${a.n}/3 adultos${a.n&&a.falta?' <span class="tag b">'+a.falta+' sin cert.</span>':''}</button></span>`}).join('')}</div>`:''}</div>`}""")

R('''`<button class="p" data-new="escuelas">+ Escuela</button><button data-new="equipos">+ Equipo</button>`''','''(ROLE==='Escuela'?'':`<button class="p" data-new="escuelas">+ Escuela</button>`)+`<button data-new="equipos">+ Equipo</button>`''')

# ---------- Registro: columna de inhabilidades ----------
R("""<th class="r">Aprobados</th><th></th></tr></thead>""", """<th>Inhabilidades</th><th class="r">Aprobados</th><th></th></tr></thead>""")
R("""<td class="r"><b>${done(e)}/${RDOCS.length}</b></td><td><button class="s" data-pedir""",
  """<td>${(()=>{const qs=S.equipos.filter(q=>q.escuela===e.id);const t=qs.reduce((s,q)=>s+adStats(q).n,0),ok=qs.reduce((s,q)=>s+adStats(q).ok,0),rec=qs.reduce((s,q)=>s+adStats(q).rec,0);return t?`<button class="s" data-ficha="${esc(e.id)}"><span class="tag ${ok===t?'ok':rec?'w':'b'}">${ok}/${t} aprobados</span></button>`:'<span class="small mut">Sin adultos</span>'})()}</td><td class="r"><b>${done(e)}/${RDOCS.length}</b></td><td><button class="s" data-pedir""")

# ---------- Panel: avisos ----------
R("""  const sinH=S.partidos.filter(p=>!p.fecha).length;""", """  const porRev=S.escuelas.filter(e=>e.estado==='Inscrita'&&e.origen).length;if(porRev)add(`${porRev} inscripciones en línea por revisar`,'b','escuelas');
  const sinCert=S.equipos.reduce((s,q)=>s+adStats(q).falta,0),cRec=S.equipos.reduce((s,q)=>s+adStats(q).rec,0);if(sinCert)add(`${sinCert} adultos sin certificado de inhabilidades`,'w','registro');if(cRec)add(`${cRec} certificados de inhabilidades por revisar`,'w','escuelas');
  for(const q of S.equipos){const n=(q.adultos||[]).length;if(n>3)add(`${teamName(q.id)} (${cat(q.cat).nombre}) tiene ${n} adultos, máximo 3`,'b','escuelas')}
  const sinH=S.partidos.filter(p=>!p.fecha).length;""")

# ---------- diálogos ----------
R("""/* ---------- cuenta regresiva y tareas ---------- */""", r"""/* ---------- ficha de inscripción y adultos responsables (2.3.0) ---------- */
function fichaDlg(eid){const e=byId('escuelas',eid);if(!e)return;const I=e.insc||{},c2=I.contacto2||{};const qs=S.equipos.filter(q=>q.escuela===eid).sort((a,b)=>S.cfg.cats.findIndex(c=>c.id===a.cat)-S.cfg.cats.findIndex(c=>c.id===b.cat));
  const dl=rows=>'<dl>'+rows.filter(r=>r[1]).map(([a,b])=>`<dt>${esc(a)}</dt><dd>${b}</dd>`).join('')+'</dl>';
  const lnk=x=>x&&safeUrl(x.url)?`<a href="${esc(safeUrl(x.url))}" target="_blank" rel="noopener">${esc(x.archivo||'ver archivo')}</a>`:'';
  const eqH=qs.map(q=>{const c=cat(q.cat),J=S.jugadores.filter(j=>j.equipo===q.id),fe=J.filter(j=>age(j)).length;
    return `<div class="eqx"><div class="top" style="margin:0 0 6px"><b>${esc(c.nombre)}${q.nombre?' · '+esc(q.nombre):''}</b><span><button type="button" class="s" data-dlgadul="${esc(q.id)}">Adultos</button></span></div>
    <p class="small" style="margin:0 0 6px">${J.length} jugadores${c.inscMax?' (máx. '+c.inscMax+')':''}${fe?` · <span class="tag b">${fe} fuera de edad</span>`:''}${c.inscMax&&J.length>c.inscMax?' · <span class="tag b">sobre el máximo</span>':''}${q.camiseta?' · camiseta '+esc(q.camiseta):''}</p>
    ${(q.adultos||[]).length?`<table><thead><tr><th>Adulto</th><th>Función</th><th>RUT</th><th>Teléfono</th><th>Certificado</th></tr></thead><tbody>${q.adultos.map(a=>`<tr><td>${esc(a.nombre)}</td><td>${esc(a.rol)}</td><td>${esc(a.rut)}${a.rut&&!rutOk(a.rut)?' <span class="tag b">RUT inválido</span>':''}</td><td>${esc(a.telefono)}</td><td><span class="tag ${CEST[a.cert?.estado||'Falta']}">${esc(a.cert?.estado||'Falta')}</span> ${lnk(a.cert)}</td></tr>`).join('')}</tbody></table>`:'<p class="small mut">Sin adultos registrados.</p>'}</div>`}).join('');
  const docs=RDOCS.map(([k,l])=>{const r=e.reg?.[k]||{};return `<tr><td>${esc(l)}</td><td><span class="tag ${CEST[r.estado||'Falta']}">${esc(r.estado||'Falta')}</span></td><td>${lnk(r)}</td></tr>`}).join('');
  const html=`<h2>${esc(e.nombre)}</h2><p class="mut">${e.folio?'Inscripción N° '+esc(e.folio)+' · ':''}${esc(e.origen||'Ingresada por la organización')}${I.fecha?' · '+esc(I.fecha):''} · Estado: <b>${esc(e.estado||'—')}</b></p><div class="ficha">
  <h3>Escuela y contactos</h3>${dl([['Comuna',esc(e.comuna)],['Dirección',esc(I.direccion)],['Colores',esc(I.colores)],['Redes',esc(I.redes)],['Escudo',lnk(e.logo)],['Encargado',esc([e.encargado,I.cargo].filter(Boolean).join(' · '))],['RUT encargado',esc(I.rut)],['Teléfono',esc(e.telefono)],['Correo',esc(e.email)],['2° contacto',esc([c2.nombre,c2.telefono,c2.email].filter(Boolean).join(' · '))],['Cuenta',I.cuenta==='existe'?'El correo ya tenía cuenta: asócialo a la escuela en Mineros Cup → Accesos.':I.cuenta?'Creada, pendiente de aprobación en Mineros Cup → Accesos.':''],['Comentario',esc(I.comentario)]])}
  <h3>Equipos (${qs.length})</h3>${eqH||'<p class="small mut">Sin equipos.</p>'}
  <h3>Documentos de la escuela</h3><table><tbody>${docs}</tbody></table>
  ${REV()?`<label class="full" style="margin-top:14px">Nota interna de revisión<textarea id="f_rnota">${esc(e.nota||'')}</textarea></label>`:''}</div>`;
  const conf=REV()&&e.estado!=='Confirmada';
  modal(html,async()=>{if(!REV())return;const n={...e,nota:($('#f_rnota')||{}).value??e.nota};if(conf)n.estado='Confirmada';await save('escuelas',n);toast(conf?'Inscripción confirmada. Recuerda aprobar la cuenta del encargado en Mineros Cup → Accesos.':'Guardado.')},conf?'Confirmar inscripción':REV()?'Guardar nota':'Cerrar');
  $('#dlg').classList.add('wide');document.activeElement&&document.activeElement.blur();$('.ov').scrollTop=0;
  $('#dlg').addEventListener('click',ev=>{const b=ev.target.closest('[data-dlgadul]');if(b){adultosDlg(b.dataset.dlgadul)}})}
function adultosDlg(qid){const q=byId('equipos',qid);if(!q)return;const A=[0,1,2].map(i=>({...(q.adultos||[])[i]||{}}));const rev=REV();
  const slot=(a,i)=>`<div class="adx"><b>Adulto ${i+1}</b>${i?'<span class="small mut"> (opcional)</span>':''}<div class="fg">
   <label>Nombre<input id="ad${i}_nombre" value="${esc(a.nombre)}"></label><label>RUT<input id="ad${i}_rut" value="${esc(a.rut)}" placeholder="12.345.678-9"></label>
   <label>Función<select id="ad${i}_rol">${ADR.map(r=>`<option ${a.rol===r?'selected':''}>${esc(r)}</option>`).join('')}</select></label>
   <label>Teléfono<input id="ad${i}_telefono" type="tel" value="${esc(a.telefono)}"></label><label>Correo<input id="ad${i}_email" type="email" value="${esc(a.email)}"></label>
   ${rev?`<label>Certificado de inhabilidades<select id="ad${i}_cest">${Object.keys(CEST).map(s=>`<option ${(a.cert?.estado||'Falta')===s?'selected':''}>${s}</option>`).join('')}</select></label>`:`<p class="small">Certificado: <span class="tag ${CEST[a.cert?.estado||'Falta']}">${esc(a.cert?.estado||'Falta')}</span></p>`}
   <label class="full">Subir certificado (PDF o imagen)<input type="file" id="ad${i}_file" accept="application/pdf,image/*"></label></div>
   ${a.cert&&safeUrl(a.cert.url)?`<p class="small"><a href="${esc(safeUrl(a.cert.url))}" target="_blank" rel="noopener">Ver certificado actual${a.cert.archivo?': '+esc(a.cert.archivo):''}</a></p>`:''}</div>`;
  modal(`<h2>Adultos responsables</h2><p class="mut">${esc(cat(q.cat).nombre)} · ${esc(teamName(q.id))}. Máximo 3 por equipo; cada uno necesita su certificado de inhabilidades para trabajar con menores. Deja el nombre vacío para quitar a alguien.</p>${A.map(slot).join('')}`,async()=>{
    const out=[];for(let i=0;i<3;i++){const g=k=>($('#ad'+i+'_'+k)||{}).value?.trim()||'';const nombre=g('nombre');if(!nombre)continue;
      if(g('rut')&&!rutOk(g('rut'))){toast('El RUT de '+nombre+' no es válido.');return false}
      const a={...A[i],nombre,rut:g('rut'),rol:g('rol'),telefono:g('telefono'),email:g('email')};a.cert={...(A[i].cert||{estado:'Falta'})};
      const f=$('#ad'+i+'_file').files[0];if(f){try{const u=await upload(f);a.cert={asset:u.id,url:u.url,archivo:f.name,estado:'Recibido',fecha:today()}}catch(x){toast('No se pudo subir el certificado de '+nombre+'. Usa PDF o imagen de hasta 32 MB.');return false}}
      if(rev){const s=g('cest');if(s)a.cert.estado=s}out.push(a)}
    if(!out.length){toast('Registra al menos un adulto responsable.');return false}
    await save('equipos',{...q,adultos:out,delegado:q.delegado||out[0].nombre,telefono:q.telefono||out[0].telefono,email:q.email||out[0].email});toast('Adultos guardados.')});
  $('#dlg').classList.add('wide')}

/* ---------- cuenta regresiva y tareas ---------- */""")

R("""  else if(d.reg){const[e,k]=d.reg.split(':');regDlg(e,k)}""", """  else if(d.reg){const[e,k]=d.reg.split(':');regDlg(e,k)}
  else if(d.ficha)fichaDlg(d.ficha)
  else if(d.adul)adultosDlg(d.adul)""")

# texto del registro: menciona la inscripción en línea
R("""Cada escuela entra con su propia cuenta y sube aquí sus documentos""", """Las escuelas se inscriben en línea (formulario “Inscribe a tu escuela”) y luego entran con su propia cuenta para subir aquí sus documentos""")

open(p, 'w', encoding='utf-8').write(h)
print('ok')
