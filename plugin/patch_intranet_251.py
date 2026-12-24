"""2.5.1: la intranet ocupa siempre toda la ventana, aunque el tema u otro plugin
inyecte estilos (body angosto y centrado), y los montos grandes caben en sus tarjetas."""
import sys
p = sys.argv[1] if len(sys.argv) > 1 else 'mineroscup/assets/intranet.html'
s = open(p, encoding='utf-8').read()
if 'mcup-ancho' in s:
    sys.exit('ya aplicado')
css = '''</style>
<style id="mcup-ancho">
/* MCUP-2.5.1: pantalla completa pase lo que pase con los estilos del sitio */
html,html body{max-width:none!important;width:auto!important;min-width:0!important;margin:0!important;padding:0!important;border:0!important;transform:none!important;float:none!important}
html body .app{width:100%!important;max-width:none!important;margin:0!important;position:static!important}
html body .app>main{max-width:none!important;width:auto!important;margin:0!important}
nav{scrollbar-width:thin}
.kpis{grid-template-columns:repeat(auto-fit,minmax(180px,1fr))}
.kpi{container-type:inline-size}.kpi b{font-size:clamp(22px,16cqi,38px);white-space:nowrap}
</style>'''
s = s.replace('</style>', css, 1)
js = '''<script id="mcup-ancho-js">
/* Si algo externo deja la intranet angosta, se fuerza el ancho en cada contenedor. */
(function(){
  function fix(){
    var a=document.querySelector('.app');if(!a)return;
    if(a.getBoundingClientRect().width>=document.documentElement.clientWidth-4)return;
    var props={'max-width':'none','width':'auto','min-width':'0','margin':'0','padding':'0','border':'0','transform':'none','float':'none','zoom':'1'};
    for(var el=a.parentElement;el;el=el.parentElement){for(var k in props)el.style.setProperty(k,props[k],'important')}
    a.style.setProperty('width','100%','important');a.style.setProperty('max-width','none','important');a.style.setProperty('margin','0','important');
    if(window.console)console.info('Mineros Cup: se corrigió el ancho de la intranet');
  }
  if(document.readyState!=='loading')fix();else document.addEventListener('DOMContentLoaded',fix);
  window.addEventListener('load',fix);setTimeout(fix,1500);window.addEventListener('resize',fix);
})();
</script>
</body>'''
i = s.rfind('</body>')
s = s[:i] + js + s[i+7:]
open(p, 'w', encoding='utf-8').write(s)
print('ok')
