=== Mineros Cup ===
Stable tag: 2.2.0
Requires at least: 5.8
Requires PHP: 7.4

Copa de Verano Mineros Cup dentro de WordPress: sitio público, registro con aprobación e intranet completa del torneo con permisos por rol.

== Instalación ==
1. Si instalaste antes "mineros-cup", desactívalo y bórralo (los datos se conservan).
2. Plugins > Añadir nuevo > Subir plugin > mineroscup.zip > Instalar ahora > Activar.
3. Al activarlo se crean solas tres páginas:
   - /mineroscup/            sitio público ([mineros_cup])
   - /mineroscup/registro/   pedir acceso ([mineros_cup_registro])
   - /intranetmineroscup/    entrar a la intranet ([mineros_cup_intranet])
   Si venías de la 2.1.0, la antigua /mineroscup/intranet/ redirige sola a /intranetmineroscup/.
   Si ya existían, no se tocan. Puedes editarlas con Elementor y mover los shortcodes donde quieras.
4. En Mineros Cup > Ajustes completa el WhatsApp, Instagram y correo públicos.

== Registro y permisos ==
- La persona llena el formulario de registro. Queda "Pendiente" y no puede entrar.
- En Mineros Cup > Accesos el administrador elige el rol y presiona Aprobar. Le llega un correo para crear su contraseña.
- A un delegado de escuela se le asigna su ficha de escuela (o se crea una nueva con su nombre).
- Roles: Administrador, Carga de datos, Inscripciones, Planillero, Escuela (delegado) y Visitante.
- Los permisos se aplican en el servidor. Presupuesto, correos, contactos e informes: solo Administrador. Datos de jugadores (RUT, nacimiento, notas médicas): Administrador, Carga de datos, Inscripciones y la escuela dueña. Una escuela solo ve y edita lo suyo.
- Los archivos subidos quedan en wp-content/uploads/mcup-privado (bloqueado en Apache con .htaccess; en Nginx hay que bloquear esa carpeta) y se descargan solo con permiso.

== Sitio público ==
[mineros_cup] muestra cuenta regresiva, cifras, fixture, resultados y tablas, avisos, categorías, bases, sede y contacto, tomados de la intranet (sin datos personales ni presupuesto).
[mineros_cup secciones="cabecera"] solo la cuenta regresiva. Secciones: cabecera, cifras, fixture, resultados, avisos, categorias, bases, sede, contacto.
[mineros_cup categoria="s11" secciones="fixture,resultados"] una sola categoría.
Avisos públicos: los que van "Para" Todos, Escuelas, Apoderados o una categoría. Bases públicas: documentos de las carpetas Bases y reglamento, Formularios para escuelas o Programación y fixture que no sean "Para Administradores".

== Lo que no funciona en WordPress ==
- "Analizar con Claude" (solo en la intranet de claude.ai).
- Borradores de Gmail: los correos se envían desde el correo del sitio (wp_mail). Conviene un plugin SMTP para que no caigan en spam.

== Cambios ==
2.2.0: la intranet se mueve a /intranetmineroscup/ y la dirección antigua redirige ahí.
