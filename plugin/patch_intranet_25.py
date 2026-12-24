"""Cambio 2.5.0 sobre la intranet (assets/intranet.html): el torneo pasa a 4 días (14 al 17 de enero de 2027).
Solo cambia los días por defecto; los días reales vienen de la configuración guardada.
Uso: python3 patch_intranet_25.py mineroscup/assets/intranet.html
"""
import sys
p = sys.argv[1]
h = open(p, encoding='utf-8').read()
a = "dias:['2027-01-14','2027-01-15','2027-01-16'],"
if a in h:
    h = h.replace(a, "dias:['2027-01-14','2027-01-15','2027-01-16','2027-01-17'],")
    open(p, 'w', encoding='utf-8').write(h)
print('ok')
