"""Cambios 2.4.0 sobre la intranet (assets/intranet.html), después de patch_intranet_23.py.

Uso: python3 patch_intranet_24.py mineroscup/assets/intranet.html
Reglas confirmadas por el club el 22-dic-2026: Sub 9 = 2018-2019 (campo "Nacidos hasta el año"),
niñas con 1 año más, un jugador en una sola categoría, cuota $15.000 y plazo de nóminas.
"""
import sys

p = sys.argv[1]
h = open(p, encoding='utf-8').read()
if 'MCUP-2.4.0' in h:
    print('ya aplicado'); sys.exit(0)


def R(a, b):
    global h
    assert h.count(a) == 1, ('NO ENCONTRADO', a[:90])
    h = h.replace(a, b)


R("cuota:20000,", "cuota:15000,toleranciaNinas:1,")
R("""function age(j){const c=cat(byId('equipos',j.equipo)?.cat);if(!j.nac||!c.anoDesde)return '';const y=+j.nac.slice(0,4);return y<+c.anoDesde?'Fuera de edad':''}""",
  """/* MCUP-2.4.0: Sub N desde anoDesde (y hasta anoHasta si la categoría lo tiene); niñas con toleranciaNinas años más */
function age(j){const c=cat(byId('equipos',j.equipo)?.cat);if(!j.nac||!c.anoDesde)return '';const y=+j.nac.slice(0,4),tol=j.nina?(+S.cfg.toleranciaNinas||0):0;return y<+c.anoDesde-tol||(c.anoHasta&&y>+c.anoHasta)?'Fuera de edad':''}
function rutKey(r){return String(r||'').replace(/[^0-9kK]/g,'').toUpperCase()}""")
R("""['nac','Fecha de nacimiento','date'],['numero','N° camiseta','number']""",
  """['nac','Fecha de nacimiento','date'],['nina','Niña (puede tener 1 año más que la categoría)','chk'],['numero','N° camiseta','number']""")
R("""['anoDesde','Nacidos desde el año','number'],""", """['anoDesde','Nacidos desde el año','number'],['anoHasta','Nacidos hasta el año (vacío = sin tope)','number'],""")
R("""  const fe=S.jugadores.filter(j=>age(j)).length;""", """  const rr={};S.jugadores.forEach(j=>{const k=rutKey(j.rut);if(k)(rr[k]=rr[k]||[]).push(j)});const dup=Object.values(rr).filter(l=>l.length>1);if(dup.length)add(`${dup.length} jugadores inscritos en más de un equipo (${dup.slice(0,3).map(l=>l[0].nombre).join(', ')}${dup.length>3?'…':''})`,'b','jugadores');
  const fe=S.jugadores.filter(j=>age(j)).length;""")
R("""(roleReady&&!isAdm()?`<p class="small mut" style="margin:0 0 10px">Entraste con el rol <b>${esc(ROLE)}</b>.</p>`:'')""",
  """(roleReady&&!isAdm()?`<p class="small mut" style="margin:0 0 10px">Entraste con el rol <b>${esc(ROLE)}</b>.</p>`:'')+(roleReady&&ROLE==='Escuela'&&window.MCUP&&MCUP.plazos&&MCUP.plazos.nominaTxt?(MCUP.plazos.abierta?`<p class="note">Puedes cambiar tu nómina, jugadores y adultos hasta el <b>${esc(MCUP.plazos.nominaTxt)}</b>. Cada adulto debe tener su certificado de inhabilidades.</p>`:`<div class="banner">El plazo para cambiar la nómina terminó el ${esc(MCUP.plazos.nominaTxt)}. Para un cambio, escribe a la organización.</div>`):'')""")
open(p, 'w', encoding='utf-8').write(h)
print('ok')
