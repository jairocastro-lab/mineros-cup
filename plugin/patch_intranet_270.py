"""2.7.0: consultas de los equipos (aviso en el panel y sección para responder) y fase final
(semifinales, 3er lugar y final) con horarios fijos por categoría."""
import sys
p = sys.argv[1] if len(sys.argv) > 1 else 'mineroscup/assets/intranet.html'
s = open(p, encoding='utf-8').read()
if 'V.consultas=' in s:
    sys.exit('ya aplicado')
def R(a, b):
    global s
    assert s.count(a) == 1, a[:80]
    s = s.replace(a, b)

R("'documentos','informes','accesos'];", "'documentos','informes','consultas','accesos'];")
R("const VIEWS=[['panel','Panel'],", "const VIEWS=[['panel','Panel'],['consultas','Consultas'],")
R("const RVIEWS={'Carga de datos':['panel',", "const RVIEWS={'Carga de datos':['panel','consultas',")
R(" Inscripciones:['panel',", " Inscripciones:['panel','consultas',")
R(" Escuela:['panel',", " Escuela:['panel','consultas',")
R("tareas:S.tareas.filter(t=>t.estado!=='Hecha').length};", "tareas:S.tareas.filter(t=>t.estado!=='Hecha').length,consultas:cqPend().length};")
R("  ${allowed('tareas')?taskPanel():''}", "  ${allowed('consultas')?cqBanner():''}\n  ${allowed('tareas')?taskPanel():''}")
# equipo de relleno de la fase final: "@1° Grupo A"
R("function teamName(id){const e=byId('equipos',id);if(!e)return '—';", "function teamName(id){if(typeof id==='string'&&id[0]==='@')return id.slice(1);const e=byId('equipos',id);if(!e)return '—';")

views = r"""
/* ---------- consultas ---------- */
const CQ_TEMAS=['Inscripción','Pago de la cuota','Jugadores y nómina','Documentos y certificados','Fixture y horarios','Reglamento y bases','Credenciales','Intranet y cuenta','Otro'];
const cqOrg=()=>ROLE!=='Escuela';
const cqPend=()=>S.consultas.filter(c=>cqOrg()?c.estado==='Nueva':c.estado==='Respondida'&&!c.visto);
const cqSort=(a,b)=>(a.estado==='Nueva'?0:a.estado==='Respondida'?1:2)-(b.estado==='Nueva'?0:b.estado==='Respondida'?1:2)||String(b.creada||'').localeCompare(String(a.creada||''));
function cqBanner(){const L=cqPend();if(!L.length)return '';
  return `<div class="card cq-banner"><div><h3>${cqOrg()?(L.length===1?'Tienes 1 consulta sin responder':'Tienes '+L.length+' consultas sin responder'):(L.length===1?'La organización respondió 1 consulta':'La organización respondió '+L.length+' consultas')}</h3>
  <p class="small" style="margin:4px 0 0">${L.slice(0,3).map(c=>`<b>${esc(c.numero||'')}</b> ${esc(c.tema)} · ${esc(c.escuelaNombre||c.nombre)}: ${esc(c.asunto)}`).join('<br>')}${L.length>3?'<br>…':''}</p></div><a class="btn p" href="#consultas" style="display:inline-flex;align-items:center">${cqOrg()?'Responder':'Ver respuestas'}</a></div>`}
V.consultas=()=>{const org=cqOrg();const st=filt.cqe||'';const q=(filt.cqq||'').toLowerCase();
  const L=S.consultas.filter(c=>(!st||c.estado===st)&&(!filt.cqt||c.tema===filt.cqt)&&(!q||[c.asunto,c.nombre,c.escuelaNombre,c.email,(c.mensajes||[]).map(m=>m.texto).join(' ')].join(' ').toLowerCase().includes(q))).sort(cqSort);
  const nN=S.consultas.filter(c=>c.estado==='Nueva').length;
  return head(org?'Consultas':'Mis consultas',org?`${nN} sin responder de ${S.consultas.length}. Al responder, la respuesta le llega por correo a quien consultó${S.consultas.some(c=>c.escuela)?' y la escuela la ve en su intranet':''}.`:'Escribe a la organización. La respuesta te llega por correo y queda aquí.',`<button class="p" id="cqNew">+ Nueva consulta</button>`)+
  `<div class="bar"><select data-f="cqe"><option value="">Todas</option>${['Nueva','Respondida','Cerrada'].map(x=>`<option ${st===x?'selected':''}>${x}</option>`).join('')}</select><select data-f="cqt"><option value="">Todos los temas</option>${CQ_TEMAS.map(x=>`<option ${filt.cqt===x?'selected':''}>${x}</option>`).join('')}</select>${org?`<input data-f="cqq" placeholder="Buscar" value="${esc(filt.cqq||'')}">`:''}</div>`+
  (L.length?L.map(c=>cqCard(c,org)).join(''):`<div class="card empty">${S.consultas.length?'No hay consultas con ese filtro.':'Todavía no hay consultas.'}</div>`)};
function cqCard(c,org){const tag=c.estado==='Nueva'?'b':c.estado==='Respondida'?'ok':'';
  return `<div class="card cq"><div class="cq-h"><div><span class="tag ${tag}">${esc(c.estado||'Nueva')}</span> <span class="tag">${esc(c.tema||'')}</span> <b>${esc(c.numero||'')}</b></div><span class="small mut">${esc(c.creada||'')} · ${esc(c.origen||'')}</span></div>
  <h3 style="margin:8px 0 2px">${esc(c.asunto||'')}</h3>${org?`<p class="small mut" style="margin:0 0 8px">${esc(c.nombre||'')}${c.escuelaNombre?' · '+esc(c.escuelaNombre):''}${c.email?` · <a href="mailto:${esc(c.email)}">${esc(c.email)}</a>`:''}${c.telefono?' · '+esc(c.telefono):''}</p>`:''}
  <div class="cq-msgs">${(c.mensajes||[]).map(m=>`<div class="cq-m ${m.de==='organizacion'?'org':''}"><div class="small mut">${m.de==='organizacion'?'Organización':'Escuela'} · ${esc(m.nombre||'')} · ${esc(m.fecha||'')}</div><div>${esc(m.texto||'').replace(/\n/g,'<br>')}</div></div>`).join('')}</div>
  ${c.estado!=='Cerrada'||org?`<div class="cq-r"><textarea id="cqt_${esc(c.id)}" placeholder="${org?'Escribe la respuesta: le llega por correo':'Agregar un mensaje'}"></textarea><div class="bar" style="margin:8px 0 0"><button class="p s" data-cqr="${esc(c.id)}">${org?'Responder':'Enviar'}</button>${org?(c.estado!=='Cerrada'?`<button class="s" data-cqe="${esc(c.id)}:Cerrada">Cerrar sin responder</button>`:`<button class="s" data-cqe="${esc(c.id)}:Nueva">Reabrir</button>`):''}</div></div>`:''}</div>`}
function cqNewDlg(){const org=cqOrg();modal(`<h2>Nueva consulta</h2><div class="fg">${field(['tema','¿De qué se trata?','sel',1,CQ_TEMAS.map(x=>[x,x])],'')}${field(['asunto','Asunto','text',1],'')}${org?field(['nombre','Nombre de quien consulta','text',1],'')+field(['email','Correo de quien consulta','email',1],'')+field(['escuela','Escuela','sel',0,()=>[['',''],...escOpts()]],''):''}<label class="full">Consulta<textarea id="f_texto" required></textarea></label></div>`,async()=>{
  const g=k=>($('#f_'+k)||{}).value||'';const t=g('texto').trim();if(!g('tema')||!t){toast('Elige el tema y escribe la consulta.');return false}
  const o={tema:g('tema'),asunto:g('asunto'),estado:'Nueva',mensajes:[{de:org?'organizacion':'escuela',texto:t}]};
  if(org){const e=byId('escuelas',g('escuela'));Object.assign(o,{nombre:g('nombre'),email:g('email'),escuela:g('escuela'),escuelaNombre:e?e.nombre:'',origen:'Organización',mensajes:[{de:'escuela',nombre:g('nombre'),texto:t,fecha:new Date().toISOString().slice(0,16).replace('T',' ')}]})}
  await save('consultas',o);toast(org?'Consulta registrada.':'Consulta enviada. Te avisaremos por correo cuando respondamos.')},'Enviar')}

/* ---------- fase final ---------- */
function ffPlan(c){const G=+c.grupos||1,k=+c.clasifican||1,n=c.formato==='grupos'?G*k:0,L='ABCDEFGH'.slice(0,G).split('');
  if(n===4&&k===1)return{semis:[['@1° Grupo '+L[0],'@1° Grupo '+L[3]],['@1° Grupo '+L[1],'@1° Grupo '+L[2]]],tercero:['@Perdedor semifinal 1','@Perdedor semifinal 2'],final:['@Ganador semifinal 1','@Ganador semifinal 2']};
  if(n===4&&k===2)return{semis:[['@1° Grupo '+L[0],'@2° Grupo '+L[1]],['@1° Grupo '+L[1],'@2° Grupo '+L[0]]],tercero:['@Perdedor semifinal 1','@Perdedor semifinal 2'],final:['@Ganador semifinal 1','@Ganador semifinal 2']};
  if(n===2&&k===1)return{semis:[],tercero:['@2° Grupo '+L[0],'@2° Grupo '+L[1]],final:['@1° Grupo '+L[0],'@1° Grupo '+L[1]]};
  if(n===2&&k===2)return{semis:[],tercero:['@2° Grupo '+L[0],'@3° Grupo '+L[0]],final:['@1° Grupo '+L[0],'@2° Grupo '+L[0]]};
  return null}
function ffHoras(c){const o={};String(c.faseFinal||'').replace(/(Semifinal|3er lugar|Final)\s*:?\s*(\d{4}-\d{2}-\d{2})(?:\s+(\d{1,2}:\d{2}))?/gi,(m,f,d,h)=>{f=f.toLowerCase();o[f.startsWith('semi')?'semis':f.startsWith('3')?'tercero':'final']={fecha:d,hora:h||''}});return o}
async function genFinal(){modal(`<h2>Generar fase final</h2><p>Crea semifinales, partido por el 3er lugar y final según el formato de la categoría, con los horarios de “Horario de la fase final” (Configuración). Los equipos se ven como “1° Grupo A” hasta que los elijas en cada partido. Reemplaza la fase final aún no jugada.</p><div class="fg">${field(['cat','Categoría','sel',1,catOpts],filt.cf)}</div>`,async()=>{
  const cid=$('#f_cat').value;const c=cat(cid);const pl=ffPlan(c);if(!pl){toast('La categoría no tiene un formato de grupos con 2 o 4 clasificados.');return false}
  for(const p of S.partidos.filter(p=>p.cat===cid&&['Cuartos de final','Semifinal','3er lugar','Final'].includes(p.fase)&&p.estado!=='Finalizado'))await del('partidos',p.id);
  const H=ffHoras(c),cs=(c.canchas||'').split(',').map(x=>x.trim()).filter(Boolean),d=dur(c);
  const busy=()=>S.partidos.filter(p=>p.fecha&&p.hora).map(p=>({fecha:p.fecha,cancha:p.cancha,s:toMin(p.hora),e:toMin(p.hora)+dur(cat(p.cat))}));
  const taken=[];const free=(f,s)=>cs.find(k=>![...busy(),...taken].some(b=>b.fecha===f&&b.cancha===k&&b.s<s+d&&s<b.e));
  const lastG=S.partidos.filter(p=>p.cat===cid&&p.fase==='Fase de grupos'&&p.fecha).map(p=>p.fecha+' '+p.hora).sort().pop()||'';
  const slot=(fase,after)=>{const h=H[fase];if(h&&h.fecha&&h.hora){const s=toMin(h.hora);const k=free(h.fecha,s)||cs[0]||'';taken.push({fecha:h.fecha,cancha:k,s,e:s+d});return{fecha:h.fecha,hora:h.hora,cancha:k}}
    const ok=slotsCat(c).filter(x=>(!h||!h.fecha||x.fecha===h.fecha)&&(x.fecha+' '+hm(x.s))>after&&!busy().concat(taken).some(b=>b.fecha===x.fecha&&b.cancha===x.cancha&&b.s<x.e&&x.s<b.e));const x=ok[0];if(!x)return{fecha:'',hora:'',cancha:''};taken.push(x);return{fecha:x.fecha,hora:hm(x.s),cancha:x.cancha}};
  const out=[];let tope=lastG;for(const[i,m]of pl.semis.entries()){const sl=slot('semis',lastG);out.push({fase:'Semifinal',grupo:'SF'+(i+1),local:m[0],visita:m[1],...sl});if(sl.fecha)tope=[tope,sl.fecha+' '+sl.hora].sort().pop()}
  out.push({fase:'3er lugar',grupo:'',local:pl.tercero[0],visita:pl.tercero[1],...slot('tercero',tope)});out.push({fase:'Final',grupo:'',local:pl.final[0],visita:pl.final[1],...slot('final',tope)});
  for(const p of out)await save('partidos',{cat:cid,estado:'Programado',goles:[],tarjetas:[],...p});
  filt.cf=cid;render();const sf=out.filter(p=>!p.fecha).length;toast(`${out.length} partidos de la fase final creados${sf?`, ${sf} sin horario`:''}.`)},'Generar')}
"""
R("async function genFixture(){", views.lstrip('\n') + "\nasync function genFixture(){")
R("${isAdm()?'<button class=\"p\" id=\"gen\">Generar fixture</button>", "${isAdm()?'<button class=\"p\" id=\"gen\">Generar fixture</button><button id=\"genF\">Generar fase final</button>")
R("  else if(b.id==='gen')genFixture()", "  else if(b.id==='gen')genFixture()\n  else if(b.id==='genF')genFinal()\n  else if(b.id==='cqNew')cqNewDlg()\n  else if(d.cqr){const c=byId('consultas',d.cqr);const t=($('#cqt_'+d.cqr)||{}).value||'';if(!t.trim())return toast('Escribe el mensaje.');await save('consultas',{...c,mensajes:[...(c.mensajes||[]),{texto:t.trim()}]});toast(cqOrg()?'Respuesta enviada por correo.':'Mensaje enviado.')}\n  else if(d.cqe){const[i,st]=d.cqe.split(':');const c=byId('consultas',i);await save('consultas',{...c,estado:st})}")
R("['balon','Balón N°','number']];", "['balon','Balón N°','number'],['faseFinal','Horario de la fase final (ej: Semifinal 2027-01-17 13:00; 3er lugar 2027-01-17 15:30; Final 2027-01-17 15:30)']];")
css = """.cq-banner{display:flex;gap:16px;align-items:center;justify-content:space-between;border-left:6px solid var(--y);background:#fffaea}
.cq-h{display:flex;flex-wrap:wrap;gap:8px;justify-content:space-between;align-items:center}
.cq-msgs{display:grid;gap:8px;margin:8px 0}.cq-m{background:#f6f4ef;border-radius:10px;padding:10px 12px;max-width:80ch}.cq-m.org{background:#fff1c7;margin-left:auto}
.cq-r textarea{min-height:70px}
</style>
<style id="mcup-ancho">"""
R("</style>\n<style id=\"mcup-ancho\">", css)
open(p, 'w', encoding='utf-8').write(s)
print('ok')
