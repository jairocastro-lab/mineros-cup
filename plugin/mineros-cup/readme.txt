=== Mineros Cup ===
Stable tag: 2.0.1
Requires at least: 5.8
Requires PHP: 7.4

Copa de Verano Mineros Cup dentro de WordPress: sitio público, registro con aprobación e intranet completa del torneo con permisos por rol.

== Instalación ==
1. Plugins > Añadir nuevo > Subir plugin > mineros-cup.zip > Instalar ahora > Activar.
2. Crea tres páginas y en cada una pon un widget "Shortcode" de Elementor:
   - "Mineros Cup" con [mineros_cup]  (sitio público)
   - "Registro Mineros Cup" con [mineros_cup_registro]  (pedir acceso)
   - "Intranet Mineros Cup" con [mineros_cup_intranet]  (entrar a la intranet)
3. En Mineros Cup > Ajustes pega las direcciones de la página de registro y de la intranet, y el WhatsApp, Instagram y correo públicos.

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
