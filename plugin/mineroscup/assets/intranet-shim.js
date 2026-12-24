/* Mineros Summer Cup: conecta la intranet con WordPress (base de datos, usuario, archivos y correo). */
(function(){
'use strict';
var M=window.MCUP||{};
var listeners={},cfgListeners=[],last=null,timer=null,busy=false;
function api(path,opt){
  opt=opt||{};opt.credentials='same-origin';opt.headers=Object.assign({'X-WP-Nonce':M.nonce},opt.headers||{});
  var q='',i=path.indexOf('?');if(i>-1){q=path.slice(i+1);path=path.slice(0,i)}
  var url=M.rest+path+(q?(M.rest.indexOf('?')>-1?'&':'?')+q:'');
  return fetch(url,opt).then(function(r){return r.json().catch(function(){return{}}).then(function(j){if(!r.ok){var e=new Error(j&&j.message||'error');e.code=j&&j.code||('http_'+r.status);throw e}return j})});
}
function snap(list){return{docs:list.map(function(d){var x=Object.assign({},d);var id=x.id;delete x.id;return{id:id,data:function(){return x}}}),metadata:{fromCache:false}}}
function emit(){
  if(!last)return;
  cfgListeners.forEach(function(cb){var c=last.cfg;cb({exists:!!c,data:function(){return c||{}},metadata:{fromCache:false}})});
  Object.keys(listeners).forEach(function(col){var l=(last.cols&&last.cols[col])||[];listeners[col].forEach(function(cb){cb(snap(l))})});
}
function poll(){
  if(busy)return Promise.resolve();busy=true;
  return api('snapshot').then(function(j){var ch=!last||j.rev!==last.rev||JSON.stringify(j.me)!==JSON.stringify(last.me);last=j;if(j.me)M.me=Object.assign(M.me||{},j.me);if(ch)emit()}).catch(function(e){if(e.code==='http_401'||e.code==='rest_forbidden'){location.reload()}}).then(function(){busy=false});
}
var first=null;
function start(){if(timer)return first;first=poll();timer=setInterval(function(){if(!document.hidden)poll()},8000);return first}
function refreshSoon(){busy=false;return poll()}
var db={
  collection:function(col){return{
    onSnapshot:function(cb){(listeners[col]=listeners[col]||[]).push(cb);start();if(last)cb(snap((last.cols&&last.cols[col])||[]));return function(){}},
    doc:function(id){return{
      set:function(obj){return api('doc/'+encodeURIComponent(col)+'/'+encodeURIComponent(id),{method:'PUT',headers:{'Content-Type':'application/json'},body:JSON.stringify(obj)}).then(refreshSoon)},
      delete:function(){return api('doc/'+encodeURIComponent(col)+'/'+encodeURIComponent(id),{method:'DELETE'}).then(refreshSoon)}
    }}
  }},
  doc:function(path){var p=path.split('/');return{
    onSnapshot:function(cb){cfgListeners.push(cb);start();if(last)cb({exists:!!last.cfg,data:function(){return last.cfg||{}},metadata:{fromCache:false}});return function(){}},
    set:function(obj){return api('doc/'+p[0]+'/'+p[1],{method:'PUT',headers:{'Content-Type':'application/json'},body:JSON.stringify(obj)}).then(refreshSoon)}
  }}
};
var user={
  id:function(){return Promise.resolve(String(M.me&&M.me.id||''))},
  isOwner:function(){return start().then(function(){return !!(M.me&&M.me.rol==='Administrador')})},
  canEdit:function(){return start().then(function(){return !!(M.me&&M.me.rol==='Administrador')})},
  search:function(q){return api('users?q='+encodeURIComponent(q||'')).catch(function(){return[]})},
  profiles:function(ids){return api('users?ids='+encodeURIComponent((ids||[]).join(','))).then(function(l){var o={};l.forEach(function(u){o[u.id]={name:u.name}});return o}).catch(function(){return{}})}
};
var assets={
  upload:function(file){var fd=new FormData();fd.append('file',file);return api('upload',{method:'POST',body:fd})},
  delete:function(){return Promise.resolve()}
};
var downloads={save:function(o){var b=o.data instanceof Blob?o.data:new Blob([o.data],{type:o.type||'application/octet-stream'});var a=document.createElement('a');a.href=URL.createObjectURL(b);a.download=o.filename||'archivo';document.body.appendChild(a);a.click();setTimeout(function(){URL.revokeObjectURL(a.href);a.remove()},2000);return Promise.resolve()}};
var mcp={callTool:function(server,tool,input){
  if(tool!=='send_message'){var e=new Error('En el sitio web no hay borradores: usa Enviar o Copiar direcciones.');e.code='no_drafts';return Promise.reject(e)}
  return api('mail',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(input)});
}};
window.MCUPAPI=api;
window.claude={use:function(name){
  if(name==='db')return Promise.resolve(db);
  if(name==='user')return Promise.resolve(user);
  if(name==='assets')return Promise.resolve(M.me&&(M.me.subir||['Administrador','Escuela'].indexOf(M.me.rol)>-1)?assets:null);
  if(name==='downloads')return Promise.resolve(downloads);
  if(name==='mcp')return Promise.resolve(M.me&&M.me.rol==='Administrador'?mcp:null);
  return Promise.resolve(null);
}};
})();
