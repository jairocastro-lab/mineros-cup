"""2.6.1: equipos en lista de espera (cupos por categoría)."""
import sys
p = sys.argv[1] if len(sys.argv) > 1 else 'mineroscup/assets/intranet.html'
s = open(p, encoding='utf-8').read()
a = "['email','Correo delegado','email']]},"
assert s.count(a) == 1
s = s.replace(a, "['email','Correo delegado','email'],['espera','En lista de espera (sin cupo todavía)','chk']]},")
b = "${x.grupo?' · Gr. '+esc(x.grupo):''} · ${S.jugadores.filter(j=>j.equipo===x.id).length} jug.</button>"
assert s.count(b) == 1
s = s.replace(b, "${x.grupo?' · Gr. '+esc(x.grupo):''} · ${S.jugadores.filter(j=>j.equipo===x.id).length} jug.${x.espera?' <span class=\"tag w\">Lista de espera</span>':''}</button>")
open(p, 'w', encoding='utf-8').write(s)
print('ok')
# el fixture y los conteos de cupos no consideran equipos en lista de espera
s = open(p, encoding='utf-8').read()
for a, b in [
    ("const eq=S.equipos.filter(e=>e.cat===cid);if(eq.length<2)", "const eq=S.equipos.filter(e=>e.cat===cid&&!e.espera);if(eq.length<2)"),
    ("for(const c of S.cfg.cats){const n=S.equipos.filter(e=>e.cat===c.id).length;", "for(const c of S.cfg.cats){const n=S.equipos.filter(e=>e.cat===c.id&&!e.espera).length;"),
    ("${S.equipos.filter(e=>e.cat===c.id).length}/${+c.equiposPlan||'?'}", "${S.equipos.filter(e=>e.cat===c.id&&!e.espera).length}/${+c.equiposPlan||'?'}"),
]:
    assert s.count(a) == 1, a
    s = s.replace(a, b)
open(p, 'w', encoding='utf-8').write(s)
print('ok 2')
