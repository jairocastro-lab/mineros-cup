=== Mineros Cup ===
Stable tag: 1.0.0
Requires at least: 5.8
Requires PHP: 7.4

Muestra la Copa de Verano Mineros Cup en cualquier página de WordPress.

== Instalación ==
1. Plugins > Añadir nuevo > Subir plugin > elige mineros-cup.zip > Instalar ahora > Activar.
2. Crea una página (por ejemplo "Mineros Cup") y en Elementor arrastra el widget "Shortcode".
3. Escribe [mineros_cup] y publica.

== Uso ==
[mineros_cup]  muestra todo: cuenta regresiva, cifras, fixture, resultados y tablas, avisos, categorías, bases, sede y contacto.
[mineros_cup secciones="cabecera"]  solo la cuenta regresiva (ideal para la portada).
[mineros_cup secciones="fixture,resultados"]  solo fixture y tablas.
[mineros_cup secciones="avisos"]  solo avisos.
[mineros_cup categoria="s11" secciones="fixture,resultados"]  una sola categoría (s9, s11, s13, s15, s17).
[mineros_cup ejemplo="no"]  oculta el botón "Ver cómo se verá".

== Datos ==
Los datos se leen de datos.json en github.com/jairocastro-lab/mineros-cup y se revisan cada 5 minutos.
Ajustes > Mineros Cup permite cambiar la fuente, el tiempo de revisión y forzar "Actualizar datos ahora".
Si GitHub no responde, se usa la última copia buena o la que trae el plugin.
