/* Mineros Summer Cup: inscripción en línea de escuelas, paso a paso, con borrador guardado en el navegador. */
(function(){
'use strict';
var root=document.querySelector('[data-mcup-insc]');if(!root)return;
var C;try{C=JSON.parse(root.querySelector('.mcup-insc-json').textContent)}catch(e){return}
var KEY='mcup_inscripcion_v1';
var PASOS=['Antes de empezar','Escuela','Categorías','Jugadores','Adultos','Documentos','Revisar y enviar'];
var MN=['enero','febrero','marzo','abril','mayo','junio','julio','agosto','septiembre','octubre','noviembre','diciembre'];
function esc(v){return String(v==null?'':v).replace(/[&<>"']/g,function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]})}
function rnd(){var a=new Uint8Array(18);(window.crypto||window.msCrypto).getRandomValues(a);return Array.prototype.map.call(a,function(x){return('0'+x.toString(36)).slice(-2)}).join('').replace(/[^a-z0-9]/g,'x')}
function nuevo(){return{paso:0,visto:0,token:rnd(),escuela:{},contacto:{},contacto2:{},equipos:{},docs:{},comentario:'',acepto:false,autorizo:false}}
var S;try{S=JSON.parse(localStorage.getItem(KEY)||'null')}catch(e){S=null}
var habiaBorrador=!!(S&&S.escuela&&S.escuela.nombre);
if(!S||!S.token)S=nuevo();
var cats=C.cats||[],catBy={};cats.forEach(function(c){catBy[c.id]=c});
var tab=null,errores=[],enviando=false,hecho=null,pegar=false;
var tGuardar;function guardar(){clearTimeout(tGuardar);tGuardar=setTimeout(function(){try{localStorage.setItem(KEY,JSON.stringify(S))}catch(e){}},250)}
function sel(){return cats.filter(function(c){return S.equipos[c.id]&&S.equipos[c.id].on})}
function eq(cid){var q=S.equipos[cid]||(S.equipos[cid]={on:false});q.jugadores=q.jugadores||[];q.adultos=q.adultos||[];return q}

/* ---------- RUT ---------- */
function rutLimpio(r){return String(r||'').replace(/[^0-9kK]/g,'').toUpperCase()}
function rutOk(r){r=rutLimpio(r);if(r.length<2)return false;var dv=r.slice(-1),n=r.slice(0,-1),s=0,m=2;if(!/^\d+$/.test(n))return false;for(var i=n.length-1;i>=0;i--){s+=+n[i]*m;m=m===7?2:m+1}var e=11-s%11;e=e===11?'0':e===10?'K':String(e);return e===dv}
function rutFmt(r){r=rutLimpio(r);if(r.length<2)return r;return r.slice(0,-1).replace(/\B(?=(\d{3})+(?!\d))/g,'.')+'-'+r.slice(-1)}
function fechaISO(s){s=String(s||'').trim();var m=s.match(/^(\d{4})-(\d{1,2})-(\d{1,2})$/);if(m)return m[1]+'-'+('0'+m[2]).slice(-2)+'-'+('0'+m[3]).slice(-2);m=s.match(/^(\d{1,2})[\/\-.](\d{1,2})[\/\-.](\d{4})$/);if(m)return m[3]+'-'+('0'+m[2]).slice(-2)+'-'+('0'+m[1]).slice(-2);return ''}
function rango(c){return c.anoHasta?'nacidos entre '+c.anoDesde+' y '+c.anoHasta:'nacidos en '+c.anoDesde+' o después'}
function rangoCorto(c){return c.anoHasta?c.anoDesde+' y '+c.anoHasta:c.anoDesde+' o después'}
function edadError(nac,nina,c){var y=+String(nac).slice(0,4),tol=nina?(C.tolNinas||0):0;if(!y)return '';
  if(c.anoDesde&&y<c.anoDesde-tol)return 'nació en '+y+'. '+c.nombre+' es para '+rango(c)+(tol?' (niñas desde '+(c.anoDesde-tol)+')':(C.tolNinas&&y===c.anoDesde-1?'. Si es niña, márcalo: las niñas pueden tener '+C.tolNinas+' año más':''))+'.';
  if(c.anoHasta&&y>c.anoHasta)return 'nació en '+y+'. '+c.nombre+' es para '+rango(c)+'.';return ''}
function plata(n){return '$'+String(Math.round(+n||0)).replace(/\B(?=(\d{3})+(?!\d))/g,'.')}
function emailOk(e){return /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(String(e||''))}

/* ---------- validación por paso ---------- */
function vEscuela(){var E=[],e=S.escuela,c=S.contacto;
  if(!e.nombre)E.push(['escuela.nombre','Escribe el nombre de la escuela.']);
  if(!e.comuna)E.push(['escuela.comuna','Escribe la comuna.']);
  if(!c.nombre)E.push(['contacto.nombre','Escribe el nombre del encargado.']);
  if(c.rut&&!rutOk(c.rut))E.push(['contacto.rut','El RUT del encargado no es válido.']);
  if(!c.telefono)E.push(['contacto.telefono','Escribe un teléfono del encargado.']);
  if(!emailOk(c.email))E.push(['contacto.email','Escribe un correo válido del encargado: ahí llegará la confirmación y el acceso a la intranet.']);
  if(S.contacto2.email&&!emailOk(S.contacto2.email))E.push(['contacto2.email','El correo del segundo contacto no es válido.']);
  return E}
function vCats(){return sel().length?[]:[['cats','Elige al menos una categoría.']]}
function vJug(){var E=[],vistos={};sel().forEach(function(c){var q=eq(c.id);q.jugadores.forEach(function(j,i){if(!filaUsada(j))return;var n=j.nombre||('Jugador '+(i+1)),p='j:'+c.id+':'+i+':';
  if(!j.nombre)E.push([p+'nombre',c.nombre+': falta el nombre del jugador '+(i+1)+'.']);
  if(!rutOk(j.rut))E.push([p+'rut',c.nombre+': el RUT de '+n+' no es válido.']);
  else{var k=rutLimpio(j.rut);if(vistos[k])E.push([p+'rut','El RUT de '+n+' ya está en '+vistos[k]+'. Cada jugador puede estar en un solo equipo.']);vistos[k]=c.nombre}
  if(!j.nac)E.push([p+'nac',c.nombre+': falta la fecha de nacimiento de '+n+'.']);
  else{var ee=edadError(j.nac,j.nina,c);if(ee)E.push([p+'nac',c.nombre+': '+n+' '+ee])}});
  var nj=q.jugadores.filter(filaUsada).length;if(c.max&&nj>c.max)E.push(['jvacio:'+c.id,c.nombre+': '+nj+' jugadores; el máximo es '+c.max+'.']);
  if(!q.jugadores.filter(filaUsada).length&&!q.despues)E.push(['jvacio:'+c.id,c.nombre+': agrega jugadores o marca que enviarás la nómina después.'])});return E}
function filaUsada(j){return !!(j.nombre||j.rut||j.nac||j.numero||j.apoderado||j.telefono)}
function vAdul(){var E=[];sel().forEach(function(c){var q=eq(c.id),n=0;q.adultos.forEach(function(a,i){if(!(a.nombre||a.rut||a.telefono||a.email))return;n++;var p='a:'+c.id+':'+i+':',nm=a.nombre||('adulto '+(i+1));
  if(!a.nombre)E.push([p+'nombre',c.nombre+': falta el nombre del adulto '+(i+1)+'.']);
  if(!rutOk(a.rut))E.push([p+'rut',c.nombre+': el RUT de '+nm+' no es válido.']);
  if(!a.telefono)E.push([p+'telefono',c.nombre+': falta el teléfono de '+nm+'.']);
  if(!(a.cert&&a.cert.id))E.push(['cert:'+c.id+':'+i,c.nombre+': falta el certificado de inhabilidades de '+nm+' (es obligatorio).'])});
  if(!n)E.push(['avacio:'+c.id,c.nombre+': registra al menos un adulto responsable.']);
  if(n>C.maxAdult)E.push(['avacio:'+c.id,c.nombre+': máximo '+C.maxAdult+' adultos.'])});return E}
function vFinal(){var E=[];if(!S.acepto)E.push(['acepto','Marca la declaración de que los datos son correctos.']);if(!S.autorizo)E.push(['autorizo','Marca la autorización de los apoderados.']);return E}
var VAL=[function(){return[]},vEscuela,vCats,vJug,vAdul,function(){return[]},function(){return vEscuela().concat(vCats(),vJug(),vAdul(),vFinal())}];
function avisos(){var W=[];sel().forEach(function(c){var q=eq(c.id),nj=q.jugadores.filter(filaUsada).length;
  if(!nj)W.push(c.nombre+': la nómina queda pendiente'+(C.nomina?' (se completa en la intranet hasta el '+C.nomina+')':'')+'.')});
  (C.docs||[]).forEach(function(d){if(!(S.docs[d.k]&&S.docs[d.k].id)&&d.k!=='pago')W.push(d.l+': pendiente.')});return W}

/* ---------- piezas ---------- */
function get(path){var p=path.split('.'),o=S;for(var i=0;i<p.length;i++){o=o==null?undefined:o[p[i]]}return o}
function set(path,v){var p=path.split('.'),o=S;for(var i=0;i<p.length-1;i++){o=o[p[i]]=o[p[i]]||{}}o[p[p.length-1]]=v}
function bad(k){return errores.some(function(e){return e[0]===k})}
function inp(path,label,o){o=o||{};var id='mi-'+path.replace(/[^a-z0-9]/gi,'-'),v=get(path);
  return '<label class="mi-f'+(o.full?' mi-full':'')+'" for="'+id+'"><span>'+esc(label)+(o.req?' <i aria-hidden="true">*</i>':'')+'</span>'+(o.area?'<textarea id="'+id+'" data-b="'+path+'" rows="3">'+esc(v)+'</textarea>':'<input id="'+id+'" data-b="'+path+'" type="'+(o.type||'text')+'" value="'+esc(v)+'"'+(o.ph?' placeholder="'+esc(o.ph)+'"':'')+(o.ac?' autocomplete="'+o.ac+'"':'')+(bad(path)?' aria-invalid="true"':'')+(o.req?' required':'')+'>')+(o.hint?'<small>'+o.hint+'</small>':'')+'</label>'}
function archivo(key,label,hint,cur){var f=cur&&cur.id;
  return '<div class="mi-file" data-file="'+esc(key)+'"><span class="mi-fl">'+esc(label)+'</span>'+(hint?'<small>'+esc(hint)+'</small>':'')+
  (f?'<p class="mi-ok">✓ '+esc(cur.name)+' <button type="button" class="mi-link" data-quitar="'+esc(key)+'">Quitar</button></p>':'<label class="mi-up"><input type="file" accept="application/pdf,image/jpeg,image/png,image/webp" data-up="'+esc(key)+'"><span>Elegir archivo</span></label><span class="mi-st" aria-live="polite"></span>')+'</div>'}
function fileAt(key){var p=key.split(':');if(p[0]==='logo')return S.escuela.logo;if(p[0]==='doc')return S.docs[p[1]];if(p[0]==='cert'){var a=eq(p[1]).adultos[+p[2]];return a&&a.cert}}
function fileSet(key,v){var p=key.split(':');if(p[0]==='logo')S.escuela.logo=v;else if(p[0]==='doc'){if(v)S.docs[p[1]]=v;else delete S.docs[p[1]]}else if(p[0]==='cert'){var a=eq(p[1]).adultos[+p[2]];if(a)a.cert=v}guardar()}
function diasTxt(){var d=(C.dias||[]).map(function(s){return +s.slice(8,10)});if(!d.length)return '';var m=+C.dias[0].slice(5,7)-1;return d.join(', ').replace(/, (\d+)$/,' y $1')+' de '+MN[m]+' de '+C.dias[0].slice(0,4)}

/* ---------- pasos ---------- */
var P=[];
P[0]=function(){return '<h2>Antes de empezar</h2><p class="mi-lead">Inscribe a tu escuela en la <strong>'+esc(C.torneo)+'</strong>, '+esc(diasTxt())+' en el '+esc(C.sede)+'.'+(C.cierre?' Inscripciones <strong>'+esc(C.cierre)+'</strong>'+(C.nomina?'; la nómina se puede cambiar hasta el <strong>'+esc(C.nomina)+'</strong>':'')+'.':'')+'</p>'+
  (habiaBorrador?'<p class="mi-note">Encontramos una inscripción a medias de <strong>'+esc(S.escuela.nombre)+'</strong> en este equipo. Puedes seguir donde quedaste o <button type="button" class="mi-link" data-reset="1">empezar de cero</button>.</p>':'')+
  '<div class="mi-cols"><div class="mi-box"><h3>Categorías</h3><table class="mi-tab"><thead><tr><th>Categoría</th><th>Nacidos en</th><th>Modalidad</th><th>Máx. jugadores</th></tr></thead><tbody>'+cats.map(function(c){return '<tr><td><b>'+esc(c.nombre)+'</b></td><td>'+esc(c.anoDesde?rangoCorto(c):'Por definir')+'</td><td>'+esc(c.sistema)+'</td><td>'+(c.max?c.max:'—')+'</td></tr>'}).join('')+'</tbody></table><p class="mi-small">Un equipo por categoría en cada escuela, y cada jugador en una sola categoría.'+(C.tolNinas?' Las niñas pueden jugar con '+C.tolNinas+' año más que la categoría.':'')+'</p></div>'+
  '<div class="mi-box"><h3>Ten a mano</h3><ul class="mi-list"><li>Datos de la escuela y de un encargado (correo y teléfono).</li><li>Por cada jugador: nombre, RUT, fecha de nacimiento y datos del apoderado.</li><li>Hasta <b>'+C.maxAdult+' adultos responsables por equipo</b>, con RUT y <b>certificado de inhabilidades para trabajar con menores, obligatorio</b> (se obtiene gratis en el Registro Civil).</li>'+(C.cuota?'<li>Cuota de inscripción: <b>'+plata(C.cuota)+' por jugador</b>. La organización te indicará cómo pagar.</li>':'')+'<li>Si los tienes: autorizaciones de apoderados, fichas médicas o seguro, y fotos para credenciales. PDF o imagen de hasta '+C.maxMB+' MB.</li></ul></div></div>'+
  '<div class="mi-box mi-how"><h3>Cómo funciona</h3><ol><li>Completas los pasos. Lo que escribes se guarda en este equipo, así que puedes seguir después.</li><li>Al enviar recibes un <b>número de inscripción</b> en tu correo.</li><li>La organización revisa los datos y documentos.</li><li>Cuando la aprueben, te llega un correo para crear tu contraseña y entrar a la <b>intranet</b>, donde completas lo pendiente y ves tu fixture.</li></ol>'+
  ((C.bases||[]).length?'<p class="mi-small">Bases del torneo: '+C.bases.map(function(b){return '<a href="'+esc(b.url)+'" target="_blank" rel="noopener">'+esc(b.titulo)+'</a>'}).join(' · ')+'</p>':'')+'</div>'};
P[1]=function(){return '<h2>Escuela y contactos</h2><p class="mi-lead">El encargado recibe la confirmación, los avisos y el acceso a la intranet.</p>'+
  '<fieldset><legend>Escuela</legend><div class="mi-grid">'+inp('escuela.nombre','Nombre de la escuela',{req:1,ac:'organization'})+inp('escuela.comuna','Comuna',{req:1})+inp('escuela.direccion','Dirección o cancha donde entrenan')+inp('escuela.colores','Colores de camiseta',{ph:'Ej.: rojo y blanco'})+inp('escuela.redes','Instagram o Facebook',{ph:'@escuela'})+'</div>'+archivo('logo','Escudo o logo de la escuela (opcional)','Lo usaremos en el fixture y las credenciales.',S.escuela.logo)+'</fieldset>'+
  '<fieldset><legend>Encargado de la inscripción</legend><div class="mi-grid">'+inp('contacto.nombre','Nombre y apellido',{req:1,ac:'name'})+inp('contacto.rut','RUT',{ph:'12.345.678-9'})+inp('contacto.cargo','Cargo en la escuela',{ph:'Ej.: director, profesor'})+inp('contacto.telefono','Teléfono (WhatsApp)',{req:1,type:'tel',ac:'tel',ph:'+56 9 …'})+inp('contacto.email','Correo',{req:1,type:'email',ac:'email',hint:'Aquí llega la confirmación y el acceso a la intranet.'})+'</div></fieldset>'+
  '<fieldset><legend>Segundo contacto (opcional)</legend><p class="mi-small">Por si no logramos ubicar al encargado durante el torneo.</p><div class="mi-grid">'+inp('contacto2.nombre','Nombre')+inp('contacto2.telefono','Teléfono',{type:'tel'})+inp('contacto2.email','Correo',{type:'email'})+'</div></fieldset>'};
function cupoTxt(c){if(!c.cupos)return '';var q=c.cupos-c.usados;if(q>0)return '<small class="mi-cupo">'+c.cupos+' cupos · '+(q===1?'queda 1':'quedan '+q)+'</small>';return '<small class="mi-cupo mi-lleno">Cupos completos ('+c.cupos+' equipos)'+(C.cuposModo==='espera'?': tu equipo queda en lista de espera':': ya no se puede inscribir')+'</small>'}
P[2]=function(){return '<h2>Categorías</h2><p class="mi-lead">Marca las categorías en que participa tu escuela. Un equipo por categoría.</p><div class="mi-cats'+(bad('cats')?' mi-bad':'')+'">'+cats.map(function(c){var q=eq(c.id);return '<div class="mi-cat'+(q.on?' on':'')+'"><label class="mi-chk"><input type="checkbox" data-cat="'+esc(c.id)+'"'+(q.on?' checked':'')+'><span><b>'+esc(c.nombre)+'</b><small>Nacidos en '+esc(c.anoDesde?rangoCorto(c):'—')+' · '+esc(c.sistema)+(c.max?' · hasta '+c.max+' jugadores':'')+'</small>'+cupoTxt(c)+'</span></label>'+
  (q.on?'<div class="mi-grid">'+inp('equipos.'+c.id+'.nombre','Nombre del equipo (opcional)',{ph:'Si lo dejas vacío, usamos el de la escuela'})+inp('equipos.'+c.id+'.camiseta','Color de camiseta de este equipo (opcional)')+'</div>':'')+'</div>'}).join('')+'</div>'};
var JCOLS=[['nombre','Nombre completo','text'],['rut','RUT','text'],['nac','Fecha de nacimiento','date'],['nina','Niña','chk'],['numero','N°','number'],['apoderado','Apoderado','text'],['telefono','Teléfono apoderado','tel']];
function tabs(){var s=sel();if(!s.length)return '';if(!tab||!s.some(function(c){return c.id===tab}))tab=s[0].id;
  return '<div class="mi-tabs" role="tablist">'+s.map(function(c){var q=eq(c.id),n=q.jugadores.filter(filaUsada).length;return '<button type="button" role="tab" aria-selected="'+(c.id===tab)+'" data-tab="'+esc(c.id)+'">'+esc(c.nombre)+' <small>'+(P._modo==='a'?q.adultos.filter(function(a){return a.nombre}).length+'/'+C.maxAdult:n)+'</small></button>'}).join('')+'</div>'}
P[3]=function(){P._modo='j';var s=sel();if(!s.length)return '<h2>Jugadores</h2><p>Primero elige categorías.</p>';var t=tabs(),c=catBy[tab],q=eq(tab);if(!q.jugadores.length)q.jugadores.push({});var n=q.jugadores.filter(filaUsada).length;
  return '<h2>Jugadores</h2><p class="mi-lead">Nómina de cada equipo. La fecha de nacimiento se revisa con la regla de la categoría: <b>'+esc(c.nombre)+' = '+esc(rango(c))+'</b>'+(C.tolNinas?'; las niñas pueden tener '+C.tolNinas+' año más (marca “Niña”)':'')+'. Cada jugador puede estar en una sola categoría.</p>'+t+
  '<div class="mi-count'+(c.max&&n>c.max?' mi-e':'')+'">'+n+' jugador'+(n===1?'':'es')+(c.max?' de '+c.max+' como máximo':'')+'</div>'+
  '<div class="mi-rows mi-j" role="table"><div class="mi-rh" role="row">'+JCOLS.map(function(x){return '<span role="columnheader">'+x[1]+'</span>'}).join('')+'<span></span></div>'+
  q.jugadores.map(function(j,i){return '<div class="mi-r" role="row">'+JCOLS.map(function(x){var k='j:'+tab+':'+i+':'+x[0];if(x[2]==='chk')return '<label class="mi-nina"><span>'+x[1]+'</span><input type="checkbox" data-jn="'+k+'"'+(j.nina?' checked':'')+' aria-label="Niña"></label>';return '<label><span>'+x[1]+'</span><input data-j="'+k+'" type="'+x[2]+'" value="'+esc(j[x[0]])+'"'+(x[0]==='rut'?' placeholder="12.345.678-9"':'')+(x[0]==='nac'&&c.anoDesde?' min="'+(c.anoDesde-(C.tolNinas||0))+'-01-01"'+(c.anoHasta?' max="'+c.anoHasta+'-12-31"':''):'')+(bad(k)?' aria-invalid="true"':'')+'></label>'}).join('')+'<button type="button" class="mi-x" data-qj="'+i+'" aria-label="Quitar fila">×</button></div>'}).join('')+'</div>'+
  '<div class="mi-bar"><button type="button" class="mc-btn mc-ghost2" data-addj="1">+ Agregar jugador</button><button type="button" class="mi-link" data-pegar="1">'+(pegar?'Cerrar pegado':'Pegar desde Excel o Google Sheets')+'</button></div>'+
  (pegar?'<div class="mi-paste"><p class="mi-small">Copia las filas de tu planilla con estas columnas, en este orden: <b>Nombre · RUT · Fecha de nacimiento (dd-mm-aaaa) · N° · Apoderado · Teléfono</b>, y pégalas aquí.</p><textarea id="mi-pegado" rows="6" placeholder="Juan Pérez Soto	21.234.567-8	14-03-2016	10	María Soto	+56 9 1234 5678"></textarea><button type="button" class="mc-btn" data-pegok="1">Agregar estas filas</button></div>':'')+
  '<label class="mi-chk mi-later'+(bad('jvacio:'+tab)?' mi-bad':'')+'"><input type="checkbox" data-desp="'+esc(tab)+'"'+(q.despues?' checked':'')+'><span>Enviaré la nómina de '+esc(c.nombre)+' después, desde la intranet.</span></label>'};
var ACOLS=[['nombre','Nombre completo','text'],['rut','RUT','text'],['rol','Función','sel'],['telefono','Teléfono','tel'],['email','Correo','email']];
P[4]=function(){P._modo='a';var s=sel();if(!s.length)return '<h2>Adultos responsables</h2><p>Primero elige categorías.</p>';var t=tabs(),c=catBy[tab],q=eq(tab);if(!q.adultos.length)q.adultos.push({rol:C.roles[0]});
  var otros=s.filter(function(x){return x.id!==tab&&eq(x.id).adultos.some(function(a){return a.nombre})});
  return '<h2>Adultos responsables</h2><p class="mi-lead">Máximo <b>'+C.maxAdult+' adultos por equipo</b> (entrenador, ayudante o delegado). Solo ellos pueden estar en la banca. Cada uno debe subir su <b>certificado de inhabilidades para trabajar con menores</b>: es obligatorio para enviar la inscripción.</p>'+t+
  (otros.length?'<p class="mi-small">¿Son los mismos de otra categoría? '+otros.map(function(o){return '<button type="button" class="mi-link" data-copia="'+esc(o.id)+'">Copiar los de '+esc(o.nombre)+'</button>'}).join(' · ')+'</p>':'')+
  q.adultos.map(function(a,i){return '<div class="mi-adult'+(bad('avacio:'+tab)?' mi-bad':'')+'"><div class="mi-ah"><b>Adulto '+(i+1)+'</b>'+(q.adultos.length>1?'<button type="button" class="mi-link" data-qa="'+i+'">Quitar</button>':'')+'</div><div class="mi-grid">'+ACOLS.map(function(x){var k='a:'+tab+':'+i+':'+x[0];
    if(x[2]==='sel')return '<label class="mi-f"><span>'+x[1]+'</span><select data-a="'+k+'">'+C.roles.map(function(r){return '<option'+(a.rol===r?' selected':'')+'>'+esc(r)+'</option>'}).join('')+'</select></label>';
    return '<label class="mi-f"><span>'+x[1]+(x[0]==='nombre'||x[0]==='rut'||x[0]==='telefono'?' <i>*</i>':'')+'</span><input data-a="'+k+'" type="'+x[2]+'" value="'+esc(a[x[0]])+'"'+(x[0]==='rut'?' placeholder="12.345.678-9"':'')+(bad(k)?' aria-invalid="true"':'')+'></label>'}).join('')+'</div>'+
    '<div class="'+(bad('cert:'+tab+':'+i)?'mi-bad':'')+'">'+archivo('cert:'+tab+':'+i,'Certificado de inhabilidades (obligatorio)','PDF o foto legible. Se descarga gratis en registrocivil.cl con ClaveÚnica.',a.cert)+'</div>'+'</div>'}).join('')+
  (q.adultos.length<C.maxAdult?'<div class="mi-bar"><button type="button" class="mc-btn mc-ghost2" data-adda="1">+ Agregar adulto</button><span class="mi-small">'+q.adultos.length+' de '+C.maxAdult+'</span></div>':'<p class="mi-small">Llegaste al máximo de '+C.maxAdult+' adultos para '+esc(c.nombre)+'.</p>')};
P[5]=function(){return '<h2>Documentos</h2><p class="mi-lead">Súbelos ahora si los tienes. Todos son opcionales en este paso: lo que falte lo subes después desde la intranet. Si tienes varias hojas, júntalas en un solo PDF.</p>'+(C.cuota?'<p class="mi-small">Cuota: '+plata(C.cuota)+' por jugador. Si ya pagaste, sube el comprobante'+(C.pago?'; si no, lo subes después en <a href="'+esc(C.pago)+'" target="_blank">Pago de inscripción</a>':'')+'.</p>':'')+'<div class="mi-docs">'+(C.docs||[]).map(function(d){return archivo('doc:'+d.k,d.l,d.h,S.docs[d.k])}).join('')+'</div>'+
  '<fieldset><legend>Comentarios para la organización (opcional)</legend>'+inp('comentario','¿Algo que debamos saber?',{area:1,full:1})+'</fieldset>'};
P[6]=function(){var s=sel(),W=avisos(),E=VAL[6]();
  return '<h2>Revisar y enviar</h2><p class="mi-lead">Revisa que todo esté bien. Después de enviar, los cambios se hacen desde la intranet.</p>'+
  '<div class="mi-sum"><div class="mi-box"><h3>'+esc(S.escuela.nombre||'Escuela sin nombre')+' <button type="button" class="mi-link" data-ir="1">Editar</button></h3><p>'+esc([S.escuela.comuna,S.escuela.colores].filter(Boolean).join(' · '))+'</p><p><b>Encargado:</b> '+esc(S.contacto.nombre)+'<br>'+esc([S.contacto.telefono,S.contacto.email].filter(Boolean).join(' · '))+'</p></div>'+
  s.map(function(c){var q=eq(c.id),js=q.jugadores.filter(filaUsada),as=q.adultos.filter(function(a){return a.nombre});return '<div class="mi-box"><h3>'+esc(c.nombre)+(q.nombre?' · '+esc(q.nombre):'')+' <button type="button" class="mi-link" data-ir="3" data-tab2="'+esc(c.id)+'">Editar</button></h3><p><b>'+js.length+'</b> jugadores'+(q.despues&&!js.length?' (nómina después)':'')+' · <b>'+as.length+'</b> adulto'+(as.length===1?'':'s')+'</p><p class="mi-small">'+as.map(function(a){return esc(a.nombre)+' ('+esc(a.rol)+')'+(a.cert&&a.cert.id?' ✓ certificado':' · falta certificado')}).join('<br>')+'</p></div>'}).join('')+'</div>'+
  (W.length?'<div class="mi-warn"><h3>Quedará pendiente</h3><ul>'+W.map(function(w){return '<li>'+esc(w)+'</li>'}).join('')+'</ul><p class="mi-small">Puedes enviar igual y completarlo después desde la intranet.</p></div>':'')+
  '<fieldset class="mi-decl"><legend>Declaraciones</legend><label class="mi-chk'+(bad('acepto')?' mi-bad':'')+'"><input type="checkbox" data-bool="acepto"'+(S.acepto?' checked':'')+'><span>Declaro que los datos son correctos y que la escuela conoce y acepta las bases del torneo.</span></label><label class="mi-chk'+(bad('autorizo')?' mi-bad':'')+'"><input type="checkbox" data-bool="autorizo"'+(S.autorizo?' checked':'')+'><span>Cuento con la autorización de los apoderados para entregar los datos de los jugadores, que el club usará solo para organizar la '+esc(C.torneo)+'.</span></label></fieldset>'+
  '<p class="mi-hp" aria-hidden="true"><label>No llenar<input type="text" id="mi-web" tabindex="-1" autocomplete="off"></label></p>'+
  (E.length&&errores.length?'':'')};

/* ---------- pintar ---------- */
function pintar(foco){
  if(!C.abiertas){root.innerHTML='<div class="mi-wrap"><div class="mi-card"><h2>Inscripciones cerradas</h2><p>Las inscripciones de la '+esc(C.torneo)+' están cerradas. Si tu escuela necesita ayuda, escribe a la organización'+(C.contacto&&C.contacto.correo?' a <a href="mailto:'+esc(C.contacto.correo)+'">'+esc(C.contacto.correo)+'</a>':'')+'.</p><p><a class="mc-btn" href="'+esc(C.sitio)+'">Volver al sitio del torneo</a></p></div></div>';return}
  if(hecho){root.innerHTML='<div class="mi-wrap"><div class="mi-card mi-done"><img src="'+esc(C.escudo)+'" alt="" width="72"><h2>¡Inscripción enviada!</h2><p class="mi-folio">N° '+esc(hecho.folio)+'</p><p>Recibimos la inscripción de <strong>'+esc(hecho.escuela)+'</strong>. Te enviamos el resumen a <strong>'+esc(hecho.correo)+'</strong> (revisa también la carpeta de spam).</p><ol class="mi-next"><li>La organización revisa los datos y documentos.</li><li>Cuando la aprueben, '+(hecho.cuenta==='existe'?'te avisaremos por correo: ese correo ya tenía una cuenta en el sitio.':'te llega un correo para crear tu contraseña.')+'</li>'+(hecho.espera&&hecho.espera.length?'<li>En lista de espera: <strong>'+esc(hecho.espera.join(', '))+'</strong>. Te avisaremos si se libera un cupo; esos jugadores no se pagan todavía.</li>':'')+(hecho.total?'<li>Paga la cuota: '+hecho.jugadores+' jugadores × '+plata(C.cuota)+' = <strong>'+plata(hecho.total)+'</strong>, con tu folio como referencia'+(C.pago?', y sube el comprobante en <a href="'+esc(C.pago)+'">Pago de inscripción</a>':'')+'.</li>':'')+'<li>Entras a la <strong>intranet</strong> para completar lo pendiente, ver tu fixture y descargar credenciales.</li></ol><p><a class="mc-btn" href="'+esc(C.sitio)+'">Volver al sitio del torneo</a></p></div></div>';return}
  var p=S.paso;
  var prog='<ol class="mi-prog" aria-label="Pasos de la inscripción">'+PASOS.map(function(n,i){var st=i<p?'ok':i===p?'on':'';return '<li class="'+st+'">'+(i<=S.visto?'<button type="button" data-ir="'+i+'"'+(i===p?' aria-current="step"':'')+'>':'<span>')+'<i>'+(i<p?'✓':i+1)+'</i><span class="mi-pn">'+esc(n)+'</span>'+(i<=S.visto?'</button>':'</span>')+'</li>'}).join('')+'</ol>';
  var err=errores.length?'<div class="mi-err" role="alert" tabindex="-1"><b>Revisa esto antes de seguir:</b><ul>'+errores.map(function(e){return '<li>'+esc(e[1])+'</li>'}).join('')+'</ul></div>':'';
  var nav='<div class="mi-nav">'+(p>0?'<button type="button" class="mc-btn mc-ghost2" data-prev="1">← Anterior</button>':'<span></span>')+(p>0?'<span class="mi-saved">Borrador guardado en este equipo</span>':'<span></span>')+(p<PASOS.length-1?'<button type="button" class="mc-btn mc-cta" data-next="1">'+(p===0?'Comenzar':'Siguiente')+' →</button>':'<button type="button" class="mc-btn mc-cta" data-send="1"'+(enviando?' disabled':'')+'>'+(enviando?'Enviando…':'Enviar inscripción')+'</button>')+'</div>';
  root.innerHTML='<div class="mi-wrap"><header class="mi-head"><p class="mi-kick">'+esc(C.torneo)+'</p><h1>Inscribe a tu escuela</h1></header>'+prog+'<div class="mi-card">'+err+P[p]()+nav+'</div><p class="mi-help">¿Dudas? '+(C.contacto&&C.contacto.whatsapp?'WhatsApp <a href="https://wa.me/'+esc(String(C.contacto.whatsapp).replace(/[^0-9]/g,''))+'" target="_blank" rel="noopener">'+esc(C.contacto.whatsapp)+'</a>':'')+(C.contacto&&C.contacto.correo?(C.contacto.whatsapp?' · ':'')+'<a href="mailto:'+esc(C.contacto.correo)+'">'+esc(C.contacto.correo)+'</a>':'')+(!C.contacto||(!C.contacto.correo&&!C.contacto.whatsapp)?'Escribe a la organización del torneo.':'')+(C.intranet?' · ¿Tu escuela ya está inscrita? <a href="'+esc(C.intranet)+'">Entra a la intranet</a>':'')+'</p></div>';
  if(foco==='err'){var x=root.querySelector('.mi-err');if(x)x.focus()}else if(foco==='top'){var h=root.querySelector('.mi-prog');if(h){var y=h.getBoundingClientRect().top+window.pageYOffset-90;if(y<window.pageYOffset)window.scrollTo(0,Math.max(0,y))}}
}
function ir(n){errores=[];S.paso=n;S.visto=Math.max(S.visto||0,n);guardar();pintar('top')}

/* ---------- eventos ---------- */
root.addEventListener('input',function(e){var t=e.target,b=t.getAttribute('data-b'),j=t.getAttribute('data-j'),a=t.getAttribute('data-a');
  if(b){set(b,t.value);guardar()}
  if(j){var p=j.split(':'),q=eq(p[1]);q.jugadores[+p[2]]=q.jugadores[+p[2]]||{};q.jugadores[+p[2]][p[3]]=t.value;guardar()}
  if(a){var r=a.split(':'),w=eq(r[1]);w.adultos[+r[2]]=w.adultos[+r[2]]||{};w.adultos[+r[2]][r[3]]=t.value;guardar()}
  if(t.getAttribute('aria-invalid'))t.removeAttribute('aria-invalid')});
root.addEventListener('change',function(e){var t=e.target;
  if(t.hasAttribute('data-cat')){eq(t.getAttribute('data-cat')).on=t.checked;guardar();pintar()}
  if(t.hasAttribute('data-jn')){var pj=t.getAttribute('data-jn').split(':'),qq=eq(pj[1]);qq.jugadores[+pj[2]]=qq.jugadores[+pj[2]]||{};qq.jugadores[+pj[2]].nina=t.checked;guardar()}
  if(t.hasAttribute('data-desp')){eq(t.getAttribute('data-desp')).despues=t.checked;guardar()}
  if(t.hasAttribute('data-bool')){S[t.getAttribute('data-bool')]=t.checked;guardar()}
  if(t.hasAttribute('data-a')&&t.tagName==='SELECT'){var r=t.getAttribute('data-a').split(':');eq(r[1]).adultos[+r[2]].rol=t.value;guardar()}
  if(t.hasAttribute('data-up'))subir(t)});
root.addEventListener('focusout',function(e){var t=e.target,k=t.getAttribute('data-j')||t.getAttribute('data-a')||t.getAttribute('data-b')||'';
  if(/rut$/.test(k)&&t.value&&rutOk(t.value)){t.value=rutFmt(t.value);t.dispatchEvent(new Event('input',{bubbles:true}))}});
root.addEventListener('click',function(e){var t=e.target.closest('button');if(!t)return;
  if(t.hasAttribute('data-next')){errores=VAL[S.paso]();if(errores.length){pintar('err');return}ir(S.paso+1)}
  else if(t.hasAttribute('data-prev'))ir(S.paso-1);
  else if(t.hasAttribute('data-ir')){if(t.hasAttribute('data-tab2'))tab=t.getAttribute('data-tab2');ir(+t.getAttribute('data-ir'))}
  else if(t.hasAttribute('data-tab')){tab=t.getAttribute('data-tab');pegar=false;errores=[];pintar()}
  else if(t.hasAttribute('data-addj')){eq(tab).jugadores.push({});guardar();pintar();var l=root.querySelectorAll('.mi-j .mi-r');if(l.length){l[l.length-1].querySelector('input').focus()}}
  else if(t.hasAttribute('data-qj')){eq(tab).jugadores.splice(+t.getAttribute('data-qj'),1);errores=[];guardar();pintar()}
  else if(t.hasAttribute('data-adda')){var q=eq(tab);if(q.adultos.length<C.maxAdult)q.adultos.push({rol:C.roles[0]});guardar();pintar()}
  else if(t.hasAttribute('data-qa')){eq(tab).adultos.splice(+t.getAttribute('data-qa'),1);errores=[];guardar();pintar()}
  else if(t.hasAttribute('data-copia')){eq(tab).adultos=eq(t.getAttribute('data-copia')).adultos.filter(function(a){return a.nombre}).slice(0,C.maxAdult).map(function(a){return JSON.parse(JSON.stringify(a))});guardar();pintar()}
  else if(t.hasAttribute('data-pegar')){pegar=!pegar;pintar()}
  else if(t.hasAttribute('data-pegok')){pegarFilas()}
  else if(t.hasAttribute('data-quitar')){fileSet(t.getAttribute('data-quitar'),null);pintar()}
  else if(t.hasAttribute("data-reset")){S=nuevo();habiaBorrador=false;guardar();pintar()}
  else if(t.hasAttribute('data-send'))enviar()});
function pegarFilas(){var ta=document.getElementById('mi-pegado');if(!ta)return;var q=eq(tab),n=0;
  q.jugadores=q.jugadores.filter(filaUsada);
  ta.value.split(/\r?\n/).forEach(function(l){if(!l.trim())return;var c=l.indexOf('\t')>-1?l.split('\t'):l.split(/;|,(?=\s*\d)/);c=c.map(function(x){return x.trim()});
    q.jugadores.push({nombre:c[0]||'',rut:c[1]&&rutOk(c[1])?rutFmt(c[1]):(c[1]||''),nac:fechaISO(c[2]),numero:(c[3]||'').replace(/\D/g,''),apoderado:c[4]||'',telefono:c[5]||''});n++});
  pegar=false;guardar();pintar();var m=root.querySelector('.mi-count');if(m)m.textContent+=' · se agregaron '+n+' filas, revísalas'}

/* ---------- archivos ---------- */
function subir(inputEl){var f=inputEl.files[0],key=inputEl.getAttribute('data-up'),box=inputEl.closest('.mi-file'),st=box.querySelector('.mi-st');if(!f)return;
  if(f.size>C.maxMB*1048576){st.textContent='El archivo pesa más de '+C.maxMB+' MB. Comprímelo o envíalo después.';st.className='mi-st mi-e';inputEl.value='';return}
  if(!/\.(pdf|jpe?g|png|webp)$/i.test(f.name)){st.textContent='Usa un PDF o una imagen JPG, PNG o WEBP.';st.className='mi-st mi-e';inputEl.value='';return}
  st.textContent='Subiendo '+f.name+'…';st.className='mi-st';inputEl.disabled=true;
  var fd=new FormData();fd.append('file',f);fd.append('token',S.token);fd.append('nonce',C.nonce);
  fetch(C.rest+'/archivo',{method:'POST',body:fd,credentials:'same-origin',headers:{'X-WP-Nonce':C.wpnonce}}).then(function(r){return r.json().then(function(j){if(!r.ok)throw j;return j})})
  .then(function(j){fileSet(key,{id:j.id,name:j.name||f.name});box.outerHTML=archivo(key,box.querySelector('.mi-fl').textContent,(box.querySelector('small')||{}).textContent||'',fileAt(key))})
  .catch(function(j){inputEl.disabled=false;inputEl.value='';st.textContent=(j&&j.message)||'No se pudo subir. Revisa tu conexión e inténtalo de nuevo.';st.className='mi-st mi-e'})}

/* ---------- envío ---------- */
function enviar(){errores=VAL[6]();if(errores.length){pintar('err');return}
  var hp=document.getElementById('mi-web');
  var datos={escuela:{nombre:S.escuela.nombre,comuna:S.escuela.comuna,direccion:S.escuela.direccion,colores:S.escuela.colores,redes:S.escuela.redes,logo:S.escuela.logo&&S.escuela.logo.id},contacto:S.contacto,contacto2:S.contacto2,comentario:S.comentario,acepto:S.acepto,autorizo:S.autorizo,docs:{},
    equipos:sel().map(function(c){var q=eq(c.id);return{cat:c.id,nombre:q.nombre||'',camiseta:q.camiseta||'',jugadores:q.jugadores.filter(filaUsada),adultos:q.adultos.filter(function(a){return a.nombre}).map(function(a){return{nombre:a.nombre,rut:a.rut,rol:a.rol,telefono:a.telefono,email:a.email,cert:a.cert&&a.cert.id}})}})};
  Object.keys(S.docs).forEach(function(k){if(S.docs[k]&&S.docs[k].id)datos.docs[k]=S.docs[k].id});
  enviando=true;pintar();
  var fd=new FormData();fd.append('datos',JSON.stringify(datos));fd.append('token',S.token);fd.append('nonce',C.nonce);fd.append('web',hp?hp.value:'');
  fetch(C.rest,{method:'POST',body:fd,credentials:'same-origin',headers:{'X-WP-Nonce':C.wpnonce}}).then(function(r){return r.json().then(function(j){if(!r.ok)throw j;return j})})
  .then(function(j){hecho=j;try{localStorage.removeItem(KEY)}catch(e){}window.scrollTo(0,0);pintar()})
  .catch(function(j){enviando=false;var l=j&&j.data&&j.data.errores?j.data.errores:[(j&&j.message)||'No se pudo enviar. Revisa tu conexión e inténtalo de nuevo; tus datos siguen guardados.'];errores=l.map(function(m){return['srv',m]});pintar('err')})}

pintar();
})();
