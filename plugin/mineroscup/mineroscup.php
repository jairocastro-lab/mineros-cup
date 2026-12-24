<?php
/**
 * Plugin Name: Mineros Summer Cup
 * Description: Mineros Summer Cup 2027: sitio público ([mineros_cup]), inscripción de escuelas ([mineros_cup_inscripcion]), registro con aprobación ([mineros_cup_registro]) e intranet del torneo con permisos por rol ([mineros_cup_intranet]).
 * Version: 2.8.0
 * Author: Club Deportes Lota Schwager
 * Text Domain: mineroscup
 * Plugin URI: https://www.lotaschwager.cl/mineroscup/
 * Requires at least: 5.8
 * Requires PHP: 7.4
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* Si ya está activa otra copia (la versión anterior "mineros-cup"), no cargar dos veces. */
if ( defined( 'MCUP_VERSION' ) ) {
	add_action( 'admin_notices', function () {
		echo '<div class="notice notice-error"><p><strong>Mineros Summer Cup:</strong> hay dos copias del plugin activas. Desactiva y borra la versión anterior ("mineros-cup") y deja solo "mineroscup".</p></div>';
	} );
	return;
}

require_once __DIR__ . '/includes/main.php';

