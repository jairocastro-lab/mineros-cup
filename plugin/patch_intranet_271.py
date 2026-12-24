"""2.7.1: logo oficial Mineros Summer Cup 2027 en el menú de la intranet (Jairo, 24-dic)."""
import sys
f = sys.argv[1] if len(sys.argv) > 1 else 'plugin/mineroscup/assets/intranet.html'
s = open(f, encoding='utf-8').read()
old = '<div class="brand">Mineros Summer Cup<small>'
new = '<div class="brand"><img class="brand-logo" src="__LOGO__" alt="Logo Mineros Summer Cup 2027">Mineros Summer Cup<small>'
css = 'nav .brand .brand-logo{display:block;width:96px;height:auto;margin:6px auto 12px}\n'
if '__LOGO__' not in s:
    assert old in s
    s = s.replace(old, new, 1)
    s = s.replace('</style>', css + '</style>', 1)
old2 = "`<div class=\"brand\">${esc(S.cfg.nombre)}"
new2 = "`<div class=\"brand\"><img class=\"brand-logo\" src=\"__LOGO__\" alt=\"Logo Mineros Summer Cup 2027\">${esc(S.cfg.nombre)}"
if old2 in s:
    s = s.replace(old2, new2, 1)
open(f, 'w', encoding='utf-8').write(s)
print('ok')
