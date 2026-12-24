"""2.5.2: cuota por defecto $20.000 por niño (Jairo, 24-dic)."""
import sys
p = sys.argv[1] if len(sys.argv) > 1 else 'mineroscup/assets/intranet.html'
s = open(p, encoding='utf-8').read()
assert s.count('cuota:15000,') == 1, 'no encontrado'
open(p, 'w', encoding='utf-8').write(s.replace('cuota:15000,', 'cuota:20000,'))
print('ok')
