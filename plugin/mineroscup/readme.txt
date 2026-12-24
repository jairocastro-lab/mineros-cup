=== Mineros Summer Cup ===
Stable tag: 2.8.0
Requires at least: 5.8
Requires PHP: 7.4

Mineros Summer Cup 2027 dentro de WordPress: sitio público, registro con aprobación e intranet completa del torneo con permisos por rol.

== Instalación ==
1. Si instalaste antes "mineros-cup", desactívalo y bórralo (los datos se conservan).
2. Plugins > Añadir nuevo > Subir plugin > mineroscup.zip > Instalar ahora > Activar.
3. Al activarlo se crean solas cuatro páginas, a pantalla completa:
   - /mineroscup/              sitio público ([mineros_cup])
   - /mineroscup/inscripcion/  inscripción de escuelas ([mineros_cup_inscripcion])
   - /mineroscup/registro/     pedir acceso a la intranet ([mineros_cup_registro])
   - /intranetmineroscup/    entrar a la intranet ([mineros_cup_intranet])
   Si venías de la 2.1.0, la antigua /mineroscup/intranet/ redirige sola a /intranetmineroscup/.
   Si ya existían, no se tocan. Puedes editarlas con Elementor y mover los shortcodes donde quieras.
4. En Mineros Summer Cup > Ajustes completa el WhatsApp, Instagram y correo públicos.

== Inscripción de escuelas ==
El botón "Inscribe a tu escuela" lleva a /mineroscup/inscripcion/. En 7 pasos la escuela entrega: datos y contactos, categorías (un equipo por categoría), nómina de jugadores (con RUT y fecha de nacimiento; revisa la regla Sub N), hasta 3 adultos responsables por equipo con su certificado de inhabilidades, y documentos (autorizaciones, fichas médicas, fotos, pago). Puede pegar la nómina desde Excel y el borrador queda guardado en su equipo.
Al enviar: se crea la escuela "Inscrita" con número de inscripción (MC-001…), sus equipos y jugadores, y la cuenta del encargado queda Pendiente en Mineros Summer Cup > Accesos (ya asociada a su escuela). Llega un correo al encargado y otro a la organización.
En la intranet: Escuelas y equipos > Ver ficha para revisar todo y "Confirmar inscripción"; botón "Adultos" de cada equipo para aprobar certificados.
Abrir o cerrar inscripciones y el texto del plazo: Mineros Summer Cup > Ajustes.

== Pago de inscripción ==
Al activarse crea /mineroscup/pago/ con [mineros_cup_pago]. En Mineros Summer Cup > Ajustes completa los datos de transferencia del club y, si quieres, un enlace de pago en línea (Mercado Pago, Flow, Webpay u otra). La escuela sube su comprobante con su folio y el correo del encargado; la organización lo revisa en Registro de equipos y registra el monto en la ficha (Pagado).

== Consultas ==
Las escuelas (y cualquiera) escriben en /mineroscup/consultas/ ([mineros_cup_consulta]) eligiendo el tema. La escuela con cuenta también lo hace en la intranet, sección Consultas. La organización ve el aviso en el Panel y responde en Consultas: la respuesta llega por correo a quien consultó y queda en la intranet de la escuela.

== Pantalla completa ==
Las páginas del torneo usan la plantilla "Mineros Summer Cup – pantalla completa" (todo el ancho, barra del torneo arriba). Para volver al diseño del tema: Mineros Summer Cup > Ajustes > Diseño. Aun dentro del tema, el bloque se estira al ancho de la ventana (usa [mineros_cup ancho="tema"] para evitarlo).
La intranet se abre directa en /intranetmineroscup/ a pantalla completa (ya no dentro de un recuadro).

== Registro y permisos ==
- La persona llena el formulario de registro. Queda "Pendiente" y no puede entrar.
- En Mineros Summer Cup > Accesos el administrador elige el rol y presiona Aprobar. Le llega un correo para crear su contraseña.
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

== Reglas del torneo (confirmadas el 22-dic-2026) ==
- Edad: Sub 9 = nacidos 2018 y 2019; las demás, nacidos en 2027 menos N o después. Las niñas pueden tener 1 año más (casilla "Niña").
- Cada jugador en un solo equipo (se revisa por RUT en todo el torneo).
- Máximo de jugadores: Sub 9 y Sub 11: 12; Sub 13: 15; Sub 15 y Sub 17: 18.
- Máximo 3 adultos por equipo, cada uno con certificado de inhabilidades (obligatorio para enviar la inscripción).
- Cuota: $20.000 por jugador.
- Inscripciones hasta el 8 de enero (se cierran solas) y cambios de nómina de las escuelas hasta el 12 de enero. Ambas fechas se cambian en Mineros Summer Cup > Ajustes. La organización puede editar después de esas fechas.
Al actualizar a 2.4.0 se aplican una vez estos valores a la configuración del torneo (las fechas del torneo no se tocan).

== Cambios ==
2.8.0: accesos dentro de la intranet. Quien pide acceso indica su rol; el administrador aprueba o rechaza en Intranet > Accesos y elige, persona por persona, qué secciones ve y cuáles edita (todo controlado en el servidor). Aviso en el Panel con las solicitudes pendientes.
2.7.3: correo de contacto del torneo torneo@lotaschwager.cl (contacto público y avisos de inscripciones, consultas y comprobantes; las respuestas de las escuelas llegan ahí).
2.7.2: logo oficial Mineros Summer Cup 2027 en la cabecera, la intranet y la inscripción (los colores del sitio no cambian).
2.7.1: portada con foto (niños con el balón minero) y la cuenta regresiva a la izquierda; en celular la foto va arriba y el texto debajo. Menú del celular ya no se encima.
2.7.0: consultas de los equipos (/mineroscup/consultas/ y sección Consultas de la intranet; aviso en el panel; la respuesta llega por correo); formato con 3er lugar en todas las categorías (64 partidos) y botón "Generar fase final" con horarios fijos del domingo; presupuesto con las cantidades de la planilla de implementos.
2.6.1: Sub 15 con 6 equipos; Sub 13 a las 14:15 y 15:30 y cancha completa de 16:45 a 21:50 para Sub 15 y Sub 17; presupuesto con 684 niños (se actualiza solo si no se había editado).
2.6.0: nombre oficial Mineros Summer Cup 2027; nueva página Pago de inscripción (/mineroscup/pago/, [mineros_cup_pago]): cuota y total, datos de transferencia y/o botón de pago en línea que se configuran en Ajustes, y envío del comprobante con folio y correo; queda en Registro de equipos > Comprobante de pago. La inscripción indica el total a pagar.
2.5.2: la cuota pasa a $20.000 por niño y los kinesiólogos a 1 en la mañana y 1 en la tarde (8 turnos) (configuración y presupuesto se actualizan solos si decían $15.000).
2.5.1: la intranet ocupa siempre toda la ventana aunque el tema u otro plugin agregue estilos o contenido antes; los montos grandes caben en sus tarjetas; el presupuesto y la configuración se ponen al día con 4 días y 792 niños, sin tocar lo que el club ya editó.
2.5.0: el torneo pasa a 4 días, del jueves 14 al domingo 17 de enero de 2027 (se actualiza la configuración y el aviso de fechas al actualizar).
2.4.1: la intranet se abre a pantalla completa en cualquier página que tenga [mineros_cup_intranet], también si se armó con Elementor; en el editor de Elementor muestra un aviso en vez de tomar la página; los plugins de caché no la guardan.
2.4.0: reglas confirmadas (edades con tope y tolerancia para niñas, un jugador por categoría, máximos, cuota $15.000, certificado obligatorio, plazos de inscripción y de nómina).
2.3.0: inscripción en línea de escuelas (equipos, jugadores, adultos, documentos); plantilla de pantalla completa; intranet directa a todo el ancho con colores del torneo; ficha de inscripción y adultos responsables en la intranet; botones con propósito claro; corrige error al actualizar el plugin (las páginas se crean en 'init').
2.2.0: la intranet se mueve a /intranetmineroscup/ y la dirección antigua redirige ahí.
