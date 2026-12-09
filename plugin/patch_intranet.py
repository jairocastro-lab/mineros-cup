import sys
src,dst=sys.argv[1],sys.argv[2]
h=open(src).read()
def R(a,b):
    global h
    assert h.count(a)>=1,('MISSING',a[:80]); h=h.replace(a,b,1)
R('<script>\n{\nconst VIEWS=','<script>window.MCUP=__MCUP__;</script><script src="__SHIM__"></script>\n<script>\n{\nconst VIEWS=')
R("Visitante:['panel','fixture','resultados','premios','avisos']}","Escuela:['panel','escuelas','registro','jugadores','fixture','resultados','premios','avisos','documentos'],Visitante:['panel','fixture','resultados','premios','avisos']}")
R("Planillero:'Solo fixture y carga de resultados, goles y tarjetas.',","Planillero:'Solo fixture y carga de resultados, goles y tarjetas.',Escuela:'Delegado de una escuela: inscribe sus equipos y jugadores y sube sus documentos. Solo ve lo de su escuela.',")
i=h.find('<div class="card"><h3>Cómo compartir</h3>');assert i>0
j=h.find('</div>',h.find('</p>',i))
h=h[:i]+'<div class="card"><h3>Cómo se da acceso</h3><ol style="margin:8px 0 0;padding-left:20px"><li>La persona se registra en la página de registro del sitio (la que tiene <b>[mineros_cup_registro]</b>).</li><li>En el administrador de WordPress, entra a <b>Mineros Cup → Accesos</b>, revisa la solicitud, elige el rol y presiona <b>Aprobar</b>. Le llega un correo para crear su contraseña.</li><li>Aquí puedes cambiarle el rol cuando quieras. A una escuela asígnale su ficha desde Mineros Cup → Accesos.</li></ol><p class="note" style="margin-top:12px">Los permisos se aplican en el servidor: presupuesto, correos, contactos, informes y accesos solo los leen los administradores. Los datos de los jugadores (RUT, nacimiento, notas médicas) solo los ven Administrador, Carga de datos, Inscripciones y la escuela dueña de esos jugadores.</p>'+h[j:]
R("Se envían desde la cuenta de Gmail de quien usa la intranet.","Se envían desde el correo del sitio web, con copia oculta.")
R('id="send">Enviar con Gmail</button><button type="button" id="draft">Guardar borrador en Gmail</button>','id="send">Enviar correo</button>')
R("No se puede usar Gmail desde esta vista. Usa “Copiar direcciones” y envíalo desde tu correo.","Solo los administradores pueden enviar correos desde aquí. Usa “Copiar direcciones” y envíalo desde tu correo.")
R("Solo editores pueden subir; PDF o imagen, máx. 32 MB.","Tu rol no puede subir archivos, o el archivo no es PDF, imagen o texto de hasta 32 MB.")
R("Solo los editores de la intranet pueden subir archivos.","Tu rol no puede subir archivos.")
R("const safeUrl=u=>/^https:\\/\\//.test(u||'')||/^\\/_blob\\//.test(u||'')?u:'';","const safeUrl=u=>/^https:\\/\\//.test(u||'')||/^\\/_blob\\//.test(u||'')||String(u||'').indexOf(location.origin+'/')===0?u:'';")
R("'El análisis con Claude no está disponible en esta vista.'","'El análisis con Claude solo funciona en la intranet de claude.ai; en el sitio web no está disponible.'")
open(dst,'w').write(h);print('ok')
h=open(dst).read()
for a,b in [("destinatarios desde tu Gmail?","destinatarios desde el sitio web?"),("'No se pudo usar Gmail: '","'No se pudo enviar: '")]:
    assert a in h,a; h=h.replace(a,b)
open(dst,'w').write(h);print('ok2')
h=open(dst).read()
a='Acceso de cada escuela: pega en su ficha el enlace a su carpeta privada (por ejemplo, una carpeta de Google Drive compartida solo con su correo). La escuela sube ahí sus documentos y aquí se revisan y aprueban. El botón “Pedir pendientes” prepara el correo con lo que falta y el enlace de su carpeta.'
b='Cada escuela entra con su propia cuenta y sube aquí sus documentos: quedan como “Recibido” y la organización los revisa y marca “Aprobado” u “Observado”. Los archivos solo los ven la organización y la escuela dueña. El botón “Pedir pendientes” prepara el correo con lo que falta.'
assert a in h; h=h.replace(a,b); open(dst,'w').write(h); print('ok3')
