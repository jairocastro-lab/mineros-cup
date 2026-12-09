<?php
/**
 * Plugin Name: Mineros Cup
 * Description: Muestra la Copa de Verano Mineros Cup (cuenta regresiva, fixture, resultados, tablas, avisos, categorías, bases, sede y contacto) con el shortcode [mineros_cup]. Los datos se leen de datos.json en GitHub y se actualizan solos.
 * Version: 1.0.0
 * Author: Club Deportes Lota Schwager
 * Text Domain: mineros-cup
 * Requires at least: 5.8
 * Requires PHP: 7.4
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'MCUP_VERSION', '1.0.0' );
define( 'MCUP_URL', plugin_dir_url( __FILE__ ) );
define( 'MCUP_DIR', plugin_dir_path( __FILE__ ) );
define( 'MCUP_DEFAULT_SOURCE', 'https://raw.githubusercontent.com/jairocastro-lab/mineros-cup/main/datos.json' );
define( 'MCUP_SECTIONS', 'cabecera,cifras,fixture,resultados,avisos,categorias,bases,sede,contacto' );

/** Lee los datos del torneo: GitHub (con caché) o, si falla, la copia incluida en el plugin. */
function mcup_get_data() {
	$cached = get_transient( 'mcup_datos' );
	if ( is_array( $cached ) ) {
		return $cached;
	}
	$source = get_option( 'mcup_source', MCUP_DEFAULT_SOURCE );
	$data   = null;
	if ( $source ) {
		$res = wp_remote_get( add_query_arg( 't', time(), $source ), array( 'timeout' => 8 ) );
		if ( ! is_wp_error( $res ) && 200 === wp_remote_retrieve_response_code( $res ) ) {
			$data = json_decode( wp_remote_retrieve_body( $res ), true );
		}
	}
	if ( is_array( $data ) && isset( $data['torneo'] ) ) {
		update_option( 'mcup_last_good', $data, false );
	} else {
		$data = get_option( 'mcup_last_good' );
		if ( ! is_array( $data ) ) {
			$data = json_decode( (string) file_get_contents( MCUP_DIR . 'datos.json' ), true );
		}
	}
	$minutes = max( 1, (int) get_option( 'mcup_cache', 5 ) );
	set_transient( 'mcup_datos', $data, $minutes * MINUTE_IN_SECONDS );
	return $data;
}

function mcup_register_assets() {
	wp_register_style( 'mcup-fonts', 'https://fonts.googleapis.com/css2?family=Anton&family=Inter:wght@400;600;800&display=swap', array(), null );
	wp_register_style( 'mcup', MCUP_URL . 'assets/mineros-cup.css', array( 'mcup-fonts' ), MCUP_VERSION );
	wp_register_script( 'mcup', MCUP_URL . 'assets/mineros-cup.js', array(), MCUP_VERSION, true );
}
add_action( 'wp_enqueue_scripts', 'mcup_register_assets' );

/**
 * [mineros_cup] muestra todo.
 * [mineros_cup secciones="cabecera,fixture"] muestra solo esas partes.
 * Secciones: cabecera, cifras, fixture, resultados, avisos, categorias, bases, sede, contacto.
 * [mineros_cup categoria="s11"] fija el fixture y las tablas en una categoría (s9, s11, s13, s15, s17).
 */
function mcup_shortcode( $atts ) {
	$atts = shortcode_atts(
		array(
			'secciones' => MCUP_SECTIONS,
			'categoria' => '',
			'ejemplo'   => 'si',
		),
		$atts,
		'mineros_cup'
	);
	wp_enqueue_style( 'mcup' );
	wp_enqueue_script( 'mcup' );
	$data = mcup_get_data();
	$sections = array_filter( array_map( 'sanitize_key', explode( ',', $atts['secciones'] ) ) );
	$config = array(
		'secciones' => array_values( $sections ),
		'categoria' => sanitize_key( $atts['categoria'] ),
		'ejemplo'   => 'no' !== $atts['ejemplo'],
		'escudo'    => MCUP_URL . 'assets/escudo.svg',
		'base'      => trailingslashit( dirname( (string) get_option( 'mcup_source', MCUP_DEFAULT_SOURCE ) ) ),
	);
	$json = wp_json_encode( array( 'datos' => $data, 'config' => $config ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE );
	return '<div class="mcup" data-mcup><script type="application/json" class="mcup-json">' . $json . '</script><noscript>Activa JavaScript para ver la Copa de Verano Mineros Cup.</noscript></div>';
}
add_shortcode( 'mineros_cup', 'mcup_shortcode' );

/* ---------- Ajustes en el administrador ---------- */
function mcup_admin_menu() {
	add_options_page( 'Mineros Cup', 'Mineros Cup', 'manage_options', 'mineros-cup', 'mcup_settings_page' );
}
add_action( 'admin_menu', 'mcup_admin_menu' );

function mcup_register_settings() {
	register_setting( 'mcup', 'mcup_source', array( 'type' => 'string', 'sanitize_callback' => 'esc_url_raw', 'default' => MCUP_DEFAULT_SOURCE ) );
	register_setting( 'mcup', 'mcup_cache', array( 'type' => 'integer', 'sanitize_callback' => 'absint', 'default' => 5 ) );
}
add_action( 'admin_init', 'mcup_register_settings' );

function mcup_flush_cache() {
	delete_transient( 'mcup_datos' );
}
add_action( 'update_option_mcup_source', 'mcup_flush_cache' );
add_action( 'update_option_mcup_cache', 'mcup_flush_cache' );

function mcup_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	if ( isset( $_POST['mcup_refresh'] ) && check_admin_referer( 'mcup_refresh' ) ) {
		mcup_flush_cache();
		echo '<div class="notice notice-success"><p>Datos actualizados desde la fuente.</p></div>';
	}
	$data = mcup_get_data();
	?>
	<div class="wrap">
		<h1>Mineros Cup</h1>
		<p>Pega <code>[mineros_cup]</code> en cualquier página (en Elementor, usa el widget <strong>Shortcode</strong>).</p>
		<p>Partes sueltas: <code>[mineros_cup secciones="cabecera"]</code> (solo la cuenta regresiva), <code>[mineros_cup secciones="fixture,resultados"]</code>, <code>[mineros_cup secciones="avisos"]</code>. Secciones disponibles: <code><?php echo esc_html( MCUP_SECTIONS ); ?></code>.</p>
		<form method="post" action="options.php">
			<?php settings_fields( 'mcup' ); ?>
			<table class="form-table" role="presentation">
				<tr><th scope="row"><label for="mcup_source">Fuente de datos (datos.json)</label></th>
				<td><input type="url" class="large-text" id="mcup_source" name="mcup_source" value="<?php echo esc_attr( get_option( 'mcup_source', MCUP_DEFAULT_SOURCE ) ); ?>"></td></tr>
				<tr><th scope="row"><label for="mcup_cache">Revisar cambios cada (minutos)</label></th>
				<td><input type="number" min="1" id="mcup_cache" name="mcup_cache" value="<?php echo esc_attr( get_option( 'mcup_cache', 5 ) ); ?>"></td></tr>
			</table>
			<?php submit_button( 'Guardar' ); ?>
		</form>
		<form method="post"><?php wp_nonce_field( 'mcup_refresh' ); ?><input type="hidden" name="mcup_refresh" value="1"><?php submit_button( 'Actualizar datos ahora', 'secondary' ); ?></form>
		<p>Datos cargados: actualizados el <strong><?php echo esc_html( isset( $data['actualizado'] ) ? $data['actualizado'] : '—' ); ?></strong>, <?php echo esc_html( count( isset( $data['partidos'] ) ? $data['partidos'] : array() ) ); ?> partidos, <?php echo esc_html( count( isset( $data['avisos'] ) ? $data['avisos'] : array() ) ); ?> avisos.</p>
	</div>
	<?php
}

function mcup_action_links( $links ) {
	array_unshift( $links, '<a href="' . esc_url( admin_url( 'options-general.php?page=mineros-cup' ) ) . '">Ajustes</a>' );
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'mcup_action_links' );
