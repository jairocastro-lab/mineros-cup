/* Mineros Summer Cup: arma cada bloque [mineros_cup] de la página */
(function(){
'use strict';
var DN=['domingo','lunes','martes','miércoles','jueves','viernes','sábado'];
var MN=['enero','febrero','marzo','abril','mayo','junio','julio','agosto','septiembre','octubre','noviembre','diciembre'];
function esc(v){return String(v==null?'':v).replace(/[&<>"']/g,function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]})}
function pd(s){var a=String(s).split('-').map(Number);return new Date(a[0],a[1]-1,a[2])}
function cap(s){return s.charAt(0).toUpperCase()+s.slice(1)}
function dayLong(s){var d=pd(s);return DN[d.getDay()]+' '+d.getDate()+' de '+MN[d.getMonth()]}
function dayShort(s){var d=pd(s);return DN[d.getDay()].slice(0,3)+' '+d.getDate()}
function played(p){return p.gl!=null&&p.gv!=null&&p.gl!==''&&p.gv!==''}
var NAMES={fixture:'Fixture',resultados:'Resultados',avisos:'Avisos',categorias:'Categorías',bases:'Bases',sede:'Sede',contacto:'Contacto'};
var used=0;

function crestSvg(cls){return '<svg class="'+cls+'" viewBox="0 0 400 460" role="img" aria-label="Escudo Mineros Summer Cup"><path d="M200 12 L382 62 L382 232 C382 350 292 420 200 450 C108 420 18 350 18 232 L18 62 Z" fill="#141414" stroke="#F5B82E" stroke-width="8"/><path d="M200 34 L362 78 L362 232 C362 336 282 398 200 426 C118 398 38 336 38 232 L38 78 Z" fill="none" stroke="#3A3A3A" stroke-width="2"/><g stroke="#F5B82E" stroke-width="5" stroke-linecap="round"><line x1="200" y1="88" x2="200" y2="62"/><line x1="170" y1="96" x2="156" y2="74"/><line x1="230" y1="96" x2="244" y2="74"/><line x1="146" y1="114" x2="124" y2="100"/><line x1="254" y1="114" x2="276" y2="100"/></g><path d="M118 196 A82 82 0 0 1 282 196 Z" fill="#F5B82E"/><rect x="96" y="194" width="208" height="16" rx="8" fill="#F5B82E"/><circle cx="200" cy="150" r="20" fill="#FFFFFF" stroke="#141414" stroke-width="5"/><text x="200" y="292" text-anchor="middle" font-family="Anton, Impact, sans-serif" font-size="74" fill="#FFFFFF" letter-spacing="2">MINEROS</text><text x="200" y="350" text-anchor="middle" font-family="Anton, Impact, sans-serif" font-size="52" fill="#F5B82E" letter-spacing="14">CUP</text><text x="200" y="390" text-anchor="middle" font-family="Inter, sans-serif" font-weight="600" font-size="16" fill="#B5B5B5" letter-spacing="4">LOTA · CORONEL</text></svg>'}

function scene(){
  var s=7,g='';function r(){s=s*16807%2147483647;return s/2147483647}
  for(var x=4;x<640;x+=11){g+='<circle cx="'+x+'" cy="'+(248+r()*14).toFixed(1)+'" r="'+(4+r()*2).toFixed(1)+'"/>'}
  var lamp=function(x,y){return '<g transform="translate('+x+' '+y+')"><rect x="-3" y="0" width="6" height="150" fill="#3b332c"/><rect x="-26" y="-22" width="52" height="26" rx="3" fill="#2a241f"/><g fill="#ffe9a8"><circle cx="-15" cy="-13" r="5"/><circle cx="0" cy="-13" r="5"/><circle cx="15" cy="-13" r="5"/><circle cx="-15" cy="-3" r="4"/><circle cx="0" cy="-3" r="4"/><circle cx="15" cy="-3" r="4"/></g></g>'};
  return '<svg viewBox="0 0 640 400" preserveAspectRatio="xMidYMax slice" aria-hidden="true"><defs><linearGradient id="mcsk" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#0b0b0d"/><stop offset="1" stop-color="#2a2416"/></linearGradient><linearGradient id="mcgr" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#2f8a3b"/><stop offset="1" stop-color="#17561f"/></linearGradient></defs>'+
  '<rect width="640" height="400" fill="url(#mcsk)"/><g class="mc-beams"><path d="M90 60 L-40 280 H220Z" fill="#F5B82E" opacity=".10"/><path d="M560 50 L430 280 H690Z" fill="#F5B82E" opacity=".10"/></g>'+
  '<path d="M0 210 Q120 170 240 200 T480 190 T640 205 V260 H0Z" fill="#1d1a14"/>'+lamp(90,70)+lamp(560,60)+
  '<path d="M0 230 H640 V275 H0Z" fill="#2a241f"/><rect x="0" y="236" width="640" height="6" fill="#F5B82E" opacity=".9"/><g fill="#3a3326">'+g+'</g>'+
  '<path d="M-40 275 H680 L760 400 H-120Z" fill="url(#mcgr)"/><g fill="none" stroke="#e8f5e6" stroke-width="3" opacity=".9"><path d="M-20 290 H660 L740 400 M-100 400 L-20 290"/><path d="M320 290 V400"/><ellipse cx="320" cy="345" rx="90" ry="26"/><path d="M180 290 L150 330 H490 L460 290"/></g>'+
  '<rect x="282" y="262" width="76" height="30" fill="none" stroke="#fff" stroke-width="4"/><g transform="translate(250 372)"><ellipse cx="4" cy="12" rx="16" ry="4" fill="#1b5e24" opacity=".6"/><circle r="13" fill="#fff"/><path d="M0-6 L6-2 4 5 -4 5 -6-2Z" fill="#1d1a17"/></g></svg>';
}

function sample(D){
  var E=['Escuela Azul','Escuela Roja','Escuela Verde','Escuela Amarilla','Escuela Blanca','Escuela Celeste'];
  var hs={s9:['09:00','09:15','11:00'],s11:['11:15','13:00','13:15'],s13:['15:00','15:45','16:30']},p=[],id=1;
  D.torneo.dias.forEach(function(dia,di){Object.keys(hs).forEach(function(c){hs[c].forEach(function(h,i){var done=di===0;p.push({cat:c,fecha:dia,hora:h,cancha:c==='s13'?(i%2?'Mitad B':'Mitad A'):'Cuarto '+(i+1),local:E[(i+di)%6],visita:E[(i+di+3)%6],gl:done?(id*7)%4:null,gv:done?(id*3)%3:null});id++})})});
  return p;
}

function init(root){
  var raw=root.querySelector('.mcup-json');if(!raw)return;
  var J;try{J=JSON.parse(raw.textContent)}catch(e){return}
  var D=J.datos||{},C=J.config||{},S=C.secciones||[];
  if(!D.torneo){root.innerHTML='<div class="mc-band"><p>No se pudo cargar la información del torneo.</p></div>';return}
  var T=D.torneo,cats=D.categorias||[],cn={};cats.forEach(function(c){cn[c.id]=c.nombre});
  var first=used++===0,pre=first?'mc-':'mc'+used+'-';
  var st={day:'todos',cat:C.categoria||'todas',demo:false};
  var has=function(s){return S.indexOf(s)>-1};
  var C2=D.contacto||{},cl=[];
  if(C2.whatsapp){cl.push(['WhatsApp','https://wa.me/'+String(C2.whatsapp).replace(/[^0-9]/g,''),C2.whatsapp])}
  if(C2.instagram){var u=String(C2.instagram).replace(/^@/,'');cl.push(['Instagram','https://instagram.com/'+encodeURIComponent(u),'@'+u])}
  if(C2.correo){cl.push(['Correo','mailto:'+C2.correo,C2.correo])}
  var h='';
  var navItems=S.filter(function(s){return NAMES[s]&&(s!=='contacto'||cl.length)});
  /* Con la plantilla de pantalla completa la barra del torneo ya está arriba: no se repite. */
  if(has('cabecera')&&navItems.length>2&&!C.plantilla){var ext='<span class="mc-nav-acts">';if(C.intranet)ext+='<a class="mc-btn mc-ghost" href="'+esc(C.intranet)+'" title="Para escuelas inscritas y la organización">Intranet</a>';if(C.inscripcion)ext+='<a class="mc-btn mc-cta" href="'+esc(C.inscripcion)+'">Inscribe a tu escuela</a>';ext+='</span>';h+='<nav class="mc-nav" aria-label="Secciones Mineros Summer Cup"><span class="mc-nav-l">'+navItems.map(function(s){return '<a href="#'+pre+s+'">'+NAMES[s]+'</a>'}).join('')+'</span>'+ext+'</nav>'}
  var ds=T.dias.map(pd),when=ds.map(function(d){return d.getDate()}).join(', ').replace(/, (\d+)$/,' y $1')+' de '+MN[ds[0].getMonth()]+' de '+ds[0].getFullYear();
  S.forEach(function(s){
    if(s==='cabecera')h+='<div class="mc-hero'+(C.portada?' mc-hero-foto':'')+'">'+(C.portada?'<picture class="mc-foto"><source media="(max-width:900px)" srcset="'+esc(C.portada[1])+'"><img src="'+esc(C.portada[0])+'" alt="Niños jugando fútbol en el estadio con un balón gigante que lleva casco minero" fetchpriority="high"></picture>':'')+'<div class="mc-wrap"><div class="mc-txt"><p class="mc-title"><small>Torneo de verano '+ds[0].getFullYear()+'</small>Mineros <span class="g">Summer Cup</span></p><p class="mc-when">'+esc(when)+'</p><p class="mc-where">'+esc(T.sede)+', '+esc(String(T.ciudad||'').split(',')[0])+' · Torneo de escuelas de fútbol</p><div class="mc-cd"></div>'+(C.inscripcion||has('fixture')?'<div class="mc-ctas">'+(C.inscripcion?'<a class="mc-btn mc-cta mc-big" href="'+esc(C.inscripcion)+'">Inscribe a tu escuela</a>':'')+(has('fixture')?'<a class="mc-btn mc-ghost mc-big" href="#'+pre+'fixture">Ver fixture</a>':'')+'</div>'+(C.inscripcion?'<p class="mc-open"><span class="mc-dot"></span>Inscripciones abiertas'+(C.cierre?' · '+esc(C.cierre):'')+'</p>':''):'')+'</div>'+(C.portada?'':'<div class="mc-scene">'+scene()+crestSvg('mc-crest')+'</div>')+'</div></div>';
    if(s==='cifras'){var np=(D.partidos||[]).length;h+='<div class="mc-band mc-facts"><div class="mc-wrap">'+[[T.escuelas,'escuelas'],[cats.length,'categorías'+(cats.length?', de '+cats[0].nombre+' a '+cats[cats.length-1].nombre:'')],[T.dias.length,'días de fútbol'],[np||T.partidosPlan||'Por definir',np||T.partidosPlan?'partidos':'cantidad de partidos']].map(function(x){return '<div><b>'+esc(x[0])+'</b>'+esc(x[1])+'</div>'}).join('')+'</div></div>'}
    if(s==='inscripcion'&&C.inscripcion){h+='<section class="mc-band mc-insc" id="'+pre+'inscripcion"><div class="mc-wrap"><div class="mc-insc-head"><div><h2>Inscribe a tu escuela</h2><p>Todo en un solo formulario, en unos 15 minutos. Puedes dejarlo a medias y seguir después desde el mismo equipo.</p></div><a class="mc-btn mc-cta mc-big" href="'+esc(C.inscripcion)+'">Empezar inscripción</a></div><ol class="mc-steps"><li><b>Escuela y contactos</b><span>Nombre, comuna y el encargado que recibirá los avisos.</span></li><li><b>Equipos por categoría</b><span>'+(cats.length?esc(cats[0].nombre)+' a '+esc(cats[cats.length-1].nombre)+', ':'')+'un equipo por categoría.</span></li><li><b>Jugadores y adultos</b><span>Nómina con RUT y fecha de nacimiento, y hasta 3 adultos responsables por equipo.</span></li><li><b>Documentos</b><span>Certificado de inhabilidades de cada adulto, autorizaciones y fichas médicas. Lo que falte se sube después.</span></li>'+(C.pago?'<li><b>Pago</b><span>'+(T.cuota?'$'+String(T.cuota).replace(/\B(?=(\d{3})+(?!\d))/g,'.')+' por jugador. ':'')+'<a href="'+esc(C.pago)+'">Paga y sube tu comprobante</a>.</span></li>':'')+'</ol><p class="mc-small">Al enviar recibes un número de inscripción por correo. Cuando la organización la apruebe, el encargado entra a la <strong>intranet</strong> para completar lo pendiente y ver su fixture.</p></div></section>'}
    if(s==='fixture')h+='<section class="mc-band" id="'+pre+'fixture"><div class="mc-wrap"><h2>Fixture</h2><div class="mc-chips mc-days" role="group" aria-label="Día"></div>'+(C.categoria?'':'<div class="mc-chips mc-cats" role="group" aria-label="Categoría"></div>')+'<div class="mc-list"></div></div></section>';
    if(s==='resultados')h+='<section class="mc-band mc-alt" id="'+pre+'resultados"><div class="mc-wrap"><h2>Resultados y tablas</h2><div class="mc-tables"></div></div></section>';
    if(s==='avisos'){var av=(D.avisos||[]).slice().sort(function(a,b){return String(b.fecha).localeCompare(a.fecha)});h+='<section class="mc-band" id="'+pre+'avisos"><div class="mc-wrap"><h2>Avisos</h2><div class="mc-news">'+(av.length?av.map(function(a){var d=pd(a.fecha);return '<article><time datetime="'+esc(a.fecha)+'">'+d.getDate()+' de '+MN[d.getMonth()]+'</time><h3>'+esc(a.titulo)+'</h3><p>'+esc(a.texto)+'</p></article>'}).join(''):'<p>Sin avisos por ahora.</p>')+'</div></div></section>'}
    if(s==='categorias')h+='<section class="mc-band mc-alt" id="'+pre+'categorias"><div class="mc-wrap"><h2>Categorías</h2><div class="mc-scroll"><table class="mc-stack"><thead><tr><th>Categoría</th><th>Nacidos en</th><th>Modalidad</th><th>Cancha</th><th>Tiempo</th><th>Balón</th><th>Máx. jugadores</th><th>Formato</th><th>Horario</th></tr></thead><tbody>'+cats.map(function(c){return '<tr><td data-l="Categoría"><strong>'+esc(c.nombre)+'</strong></td><td data-l="Nacidos en">'+esc(c.nacidos)+'</td><td data-l="Modalidad">'+esc(c.sistema)+'</td><td data-l="Cancha">'+esc(c.cancha)+'</td><td data-l="Tiempo">'+esc(c.tiempo)+'</td><td data-l="Balón">'+esc(c.balon)+'</td><td data-l="Máx. jugadores">'+esc(c.max||'—')+'</td><td data-l="Formato">'+esc(c.formato||'—')+(c.partidos?' <small>('+c.partidos+' partidos)</small>':'')+'</td><td data-l="Horario">'+esc(c.horario)+(c.finales?'<br><small>'+esc(c.finales)+'</small>':'')+'</td></tr>'}).join('')+'</tbody></table></div><p class="mc-catnote">Cada jugador juega en una sola categoría.'+(T.ninas?' Las niñas pueden jugar con '+T.ninas+' año más que la categoría.':'')+(T.cuota?' Cuota de inscripción: $'+String(T.cuota).replace(/\B(?=(\d{3})+(?!\d))/g,'.')+' por jugador.':'')+'</p></div></section>';
    if(s==='bases'){var b=D.bases||[];h+='<section class="mc-band" id="'+pre+'bases"><div class="mc-wrap"><h2>Bases y documentos</h2>'+(b.length?'<ul class="mc-docs">'+b.map(function(x){var url=/^https?:\/\//.test(x.archivo)?x.archivo:(C.base||'')+String(x.archivo).replace(/^\.?\//,'');return '<li><a href="'+esc(url)+'" target="_blank" rel="noopener">'+esc(x.titulo)+'<span>Descargar '+esc(x.tipo||'PDF')+'</span></a></li>'}).join('')+'</ul>':'<div class="mc-empty"><p><strong>Las bases oficiales se publican pronto.</strong></p><p>Aquí podrás descargar el reglamento, la ficha de inscripción y la autorización de padres.</p></div>')+'</div></section>'}
    if(s==='sede'){var up=D.actualizado?pd(D.actualizado):null;h+='<section class="mc-band mc-alt" id="'+pre+'sede"><div class="mc-wrap mc-sede"><div><h2>Sede</h2><p><strong>'+esc(T.sede)+'</strong><br>'+esc(T.ciudad)+'</p><p>Todas las categorías juegan en el mismo estadio. Las categorías menores usan la cancha dividida en cuartos o mitades.</p><p><a class="mc-btn" target="_blank" rel="noopener" href="https://www.google.com/maps/search/?api=1&amp;query='+encodeURIComponent(T.sede+' '+String(T.ciudad||'').split(',')[0])+'">Cómo llegar en Google Maps</a></p></div><div class="mc-empty" style="border-style:solid"><h3 style="margin-bottom:8px">Organiza</h3><p>'+esc(T.organiza)+'</p>'+(up?'<p style="margin:0;color:var(--mc-soft)">Información actualizada el '+up.getDate()+' de '+MN[up.getMonth()]+' de '+up.getFullYear()+'.</p>':'')+'</div></div></section>'}
    if(s==='contacto'&&cl.length)h+='<section class="mc-band" id="'+pre+'contacto"><div class="mc-wrap"><h2>Contacto</h2><div class="mc-contact">'+cl.map(function(x){return '<a href="'+esc(x[1])+'" target="_blank" rel="noopener"><b>'+esc(x[0])+'</b><span>'+esc(x[2])+'</span></a>'}).join('')+'</div></div></section>';
  });
  root.innerHTML=h;
  if(C.ancho!=='tema'&&!C.plantilla)bleed(root);
  var q=function(s){return root.querySelector(s)};

  function partidos(){return st.demo?sample(D):(D.partidos||[])}
  function fixture(){
    var L=q('.mc-list');if(!L)return;
    var days=[['todos','Todos los días']].concat(T.dias.map(function(d){return[d,cap(dayShort(d))]}));
    q('.mc-days').innerHTML=days.map(function(x){return '<button type="button" data-d="'+esc(x[0])+'" aria-pressed="'+(x[0]===st.day)+'">'+esc(x[1])+'</button>'}).join('');
    if(q('.mc-cats'))q('.mc-cats').innerHTML=[['todas','Todas']].concat(cats.map(function(c){return[c.id,c.nombre]})).map(function(x){return '<button type="button" data-c="'+esc(x[0])+'" aria-pressed="'+(x[0]===st.cat)+'">'+esc(x[1])+'</button>'}).join('');
    var ps=partidos();
    if(!ps.length){L.innerHTML='<div class="mc-empty"><p><strong>El fixture se publica cuando cierren las inscripciones.</strong></p><p>Aquí aparecerán los partidos de cada categoría con día, hora y cancha.</p>'+(C.ejemplo?'<button type="button" class="mc-btn" data-demo="1">Ver cómo se verá</button>':'')+'</div>';return}
    var f=ps.filter(function(p){return(st.day==='todos'||p.fecha===st.day)&&(st.cat==='todas'||p.cat===st.cat)}).sort(function(a,b){return(a.fecha+a.hora).localeCompare(b.fecha+b.hora)});
    var o=st.demo?'<span class="mc-demo">Ejemplo con equipos inventados, no es el fixture real</span>':'',last='';
    if(!f.length)o+='<p>No hay partidos para este filtro.</p>';
    f.forEach(function(p){
      if(p.fecha!==last){last=p.fecha;o+='<h3 style="margin:22px 0 4px">'+esc(cap(dayLong(p.fecha)))+'</h3>'}
      var pl=played(p),cname=cn[p.cat]||p.cat;
      o+='<div class="mc-match"><span class="mc-h">'+esc(p.hora)+'</span><span class="mc-t">'+esc(p.local)+'<em>vs</em>'+esc(p.visita)+'</span>'+(pl?'<span class="mc-score">'+esc(p.gl)+' – '+esc(p.gv)+'</span>':'<span class="mc-tag">'+esc(cname)+'</span>')+'<span class="mc-m">'+esc(cname)+' · '+esc(p.cancha||'Cancha por definir')+(pl?' · Final':'')+'</span></div>';
    });
    if(st.demo)o+='<p style="margin-top:16px"><button type="button" class="mc-btn" data-demo="0">Ocultar ejemplo</button></p>';
    L.innerHTML=o;
  }
  function tablas(){
    var B=q('.mc-tables');if(!B)return;
    var ps=partidos().filter(played);
    if(!ps.length){B.innerHTML='<div class="mc-empty"><p><strong>Todavía no se juegan partidos.</strong></p><p>Las tablas de posiciones se arman solas con cada resultado: 3 puntos por triunfo y 1 por empate.</p></div>';return}
    var o=st.demo?'<span class="mc-demo">Ejemplo con resultados inventados</span>':'';o+='<div class="mc-grid2">';
    cats.filter(function(c){return !C.categoria||c.id===C.categoria}).forEach(function(c){
      var t={};function add(n){return t[n]||(t[n]={n:n,pj:0,g:0,e:0,p:0,gf:0,gc:0,pts:0})}
      ps.filter(function(p){return p.cat===c.id}).forEach(function(p){var a=add(p.local),b=add(p.visita),x=+p.gl,y=+p.gv;a.pj++;b.pj++;a.gf+=x;a.gc+=y;b.gf+=y;b.gc+=x;if(x>y){a.g++;b.p++;a.pts+=3}else if(x<y){b.g++;a.p++;b.pts+=3}else{a.e++;b.e++;a.pts++;b.pts++}});
      var rows=Object.keys(t).map(function(k){return t[k]}).sort(function(a,b){return b.pts-a.pts||(b.gf-b.gc)-(a.gf-a.gc)||b.gf-a.gf||a.n.localeCompare(b.n)});
      if(!rows.length)return;
      o+='<div><h3 style="margin:0 0 8px">'+esc(c.nombre)+'</h3><div class="mc-scroll"><table><thead><tr><th>Equipo</th><th class="n">PJ</th><th class="n">G</th><th class="n">E</th><th class="n">P</th><th class="n">DG</th><th class="n">Pts</th></tr></thead><tbody>'+rows.map(function(r){var dg=r.gf-r.gc;return '<tr><td>'+esc(r.n)+'</td><td class="n">'+r.pj+'</td><td class="n">'+r.g+'</td><td class="n">'+r.e+'</td><td class="n">'+r.p+'</td><td class="n">'+(dg>0?'+':'')+dg+'</td><td class="n"><strong>'+r.pts+'</strong></td></tr>'}).join('')+'</tbody></table></div></div>';
    });
    B.innerHTML=o+'</div>';
  }
  var cd=q('.mc-cd');
  function tick(){
    if(!cd)return false;
    var t=new Date(T.inicio)-Date.now();
    if(t<=0){var end=new Date(T.dias[T.dias.length-1]+'T23:59:00-03:00');cd.innerHTML='<p class="mc-live">'+(Date.now()<end?'¡El torneo se está jugando!':'¡Gracias por participar!')+'</p>';return false}
    var s=Math.floor(t/1000),p2=function(n){return String(n).padStart(2,'0')};
    cd.innerHTML='<div class="mc-count"><div><b>'+Math.floor(s/86400)+'</b><span>días</span></div><div><b>'+p2(Math.floor(s%86400/3600))+'</b><span>horas</span></div><div><b>'+p2(Math.floor(s%3600/60))+'</b><span>minutos</span></div><div><b>'+p2(s%60)+'</b><span>segundos</span></div></div>';
    return true;
  }
  root.addEventListener('click',function(e){
    var d=e.target.closest('[data-d]'),c=e.target.closest('[data-c]'),m=e.target.closest('[data-demo]');
    if(d){st.day=d.getAttribute('data-d');fixture()}
    if(c){st.cat=c.getAttribute('data-c');fixture()}
    if(m){st.demo=m.getAttribute('data-demo')==='1';fixture();tablas()}
  });
  fixture();tablas();
  if(tick()){var iv=setInterval(function(){if(!tick())clearInterval(iv)},1000)}
}
/* A todo el ancho de la ventana aunque el tema ponga el contenido en una columna angosta. */
function bleed(root){
  var st=root.style;
  function fit(){['margin-left','margin-right','width','max-width'].forEach(function(k){st.removeProperty(k)});var w=document.documentElement.clientWidth,r=root.getBoundingClientRect();if(r.width>=w-2)return;var x=-r.left+(parseFloat(getComputedStyle(root).marginLeft)||0);
    /* 'important' porque algunos temas (los de bloques) fuerzan los márgenes del contenido con !important */
    st.setProperty('width',w+'px','important');st.setProperty('max-width','none','important');st.setProperty('margin-right','0','important');st.setProperty('margin-left',x+'px','important');root.classList.add('mc-bleed')}
  fit();var t;window.addEventListener('resize',function(){clearTimeout(t);t=setTimeout(fit,120)});
}
function boot(){Array.prototype.forEach.call(document.querySelectorAll('[data-mcup]'),function(r){if(!r.getAttribute('data-mcup-ok')){r.setAttribute('data-mcup-ok','1');init(r)}})}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',boot);else boot();
/* Elementor carga widgets en el editor después del arranque */
if(window.jQuery)window.jQuery(window).on('elementor/frontend/init',function(){if(window.elementorFrontend&&window.elementorFrontend.hooks)window.elementorFrontend.hooks.addAction('frontend/element_ready/shortcode.default',boot)});
})();
