<?php
/**
 * La intranet del torneo dentro de WordPress: página completa en ?mcup_intranet=1
 * y el shortcode [mineros_cup_intranet] que la muestra dentro de una página del sitio.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function mcup_intranet_url() {
	return add_query_arg( 'mcup_intranet', '1', home_url( '/' ) );
}

/** Página completa de la intranet. */
function mcup_servir_intranet() {
	if ( empty( $_GET['mcup_intranet'] ) ) {
		mcup_intranet_en_su_pagina();
		return;
	}
	if ( ! is_user_logged_in() ) {
		auth_redirect();
	}
	$rol = mcup_rol();
	if ( ! $rol ) {
		wp_die( 'Tu cuenta todavía no tiene acceso a la intranet de la Mineros Summer Cup. Cuando la organización apruebe tu registro recibirás un correo.', 'Mineros Summer Cup', array( 'response' => 403 ) );
	}
	$u    = wp_get_current_user();
	$conf = array(
		'rest'  => esc_url_raw( rest_url( 'mcup/v1/' ) ),
		'nonce' => wp_create_nonce( 'wp_rest' ),
		'home'  => home_url( '/' ),
		'plazos' => array( 'nomina' => mcup_nomina_hasta(), 'nominaTxt' => mcup_fecha_txt( mcup_nomina_hasta() ), 'abierta' => mcup_nomina_abierta() ),
		'me'    => array( 'id' => (string) $u->ID, 'name' => $u->display_name, 'rol' => mcup_rol_label( $rol ), 'escuela' => mcup_mi_escuela() ),
	);
	$html = (string) file_get_contents( MCUP_DIR . 'assets/intranet.html' );
	$html = str_replace( '__MCUP__', wp_json_encode( $conf, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE ), $html );
	$html = str_replace( '__LOGO__', esc_url( MCUP_URL . 'assets/escudo-claro.svg?v=' . MCUP_VERSION ), $html );
	$html = str_replace( '__SHIM__', esc_url( MCUP_URL . 'assets/intranet-shim.js?v=' . MCUP_VERSION ), $html );
	$sitio = get_option( 'mcup_page_id' ) ? get_permalink( get_option( 'mcup_page_id' ) ) : home_url( '/' );
	$bar   = '<div class="mcup-userbar">' . esc_html( $u->display_name ) . ' · <a href="' . esc_url( $sitio ) . '" target="_top">Ver sitio del torneo</a> · <a href="' . esc_url( wp_logout_url( $sitio ) ) . '" target="_top">Salir</a></div>';
	$html = preg_replace( '/<body([^>]*)>/', '<body$1>' . $bar, $html, 1 );
	// Si el tema u otro plugin ya imprimió algo (estilos, avisos), se descarta: la intranet es una página
	// propia y cualquier cosa antes del <!DOCTYPE> la deja en modo antiguo y angosta.
	while ( ob_get_level() > 0 ) {
		ob_end_clean();
	}
	nocache_headers();
	header( 'Content-Type: text/html; charset=utf-8' );
	header( 'X-Frame-Options: SAMEORIGIN' );
	echo $html; // phpcs:ignore WordPress.Security.EscapeOutput
	exit;
}
add_action( 'template_redirect', 'mcup_servir_intranet', 1 );

/**
 * En /intranetmineroscup/ (la página con [mineros_cup_intranet]) quien ya tiene acceso ve la intranet
 * directo y a pantalla completa, sin el marco del tema ni un recuadro con barra de desplazamiento.
 * Quien no ha entrado ve el formulario de ingreso dentro de la página.
 */
function mcup_intranet_en_su_pagina() {
	if ( ! is_singular() || ! is_user_logged_in() || ! mcup_rol() || 'marco' === get_option( 'mcup_intranet_modo', 'directa' ) || mcup_es_vista_editor() ) {
		return;
	}
	$pid = (int) get_option( 'mcup_intranet_page_id' );
	$id  = (int) get_queried_object_id();
	if ( ! ( $pid && $id === $pid ) && ! mcup_pagina_tiene_intranet( $id ) ) {
		return;
	}
	if ( ! defined( 'DONOTCACHEPAGE' ) ) {
		define( 'DONOTCACHEPAGE', true ); // plugins de caché: nunca guardar la intranet
	}
	$_GET['mcup_intranet'] = '1';
	mcup_servir_intranet();
}

/**
 * ¿La página tiene el shortcode de la intranet? Sirve también si el club la armó con Elementor
 * (el shortcode queda en _elementor_data y no en el contenido) o la puso en otra dirección.
 */
function mcup_pagina_tiene_intranet( $id ) {
	if ( ! $id ) {
		return false;
	}
	$post = get_post( $id );
	if ( $post && has_shortcode( (string) $post->post_content, 'mineros_cup_intranet' ) ) {
		return true;
	}
	$el = get_post_meta( $id, '_elementor_data', true );
	return is_string( $el ) && false !== strpos( $el, 'mineros_cup_intranet' );
}

/** No tomar la página mientras se edita con Elementor u otro editor visual, para que se pueda editar. */
function mcup_es_vista_editor() {
	return is_preview() || isset( $_GET['elementor-preview'] ) || isset( $_GET['elementor_library'] ) || isset( $_GET['fl_builder'] ) || isset( $_GET['et_fb'] ) || ( defined( 'ELEMENTOR_VERSION' ) && class_exists( 'Elementor\\Plugin' ) && isset( \Elementor\Plugin::$instance->preview ) && \Elementor\Plugin::$instance->preview->is_preview_mode() ); // phpcs:ignore
}

/** [mineros_cup_intranet]: acceso, estado del registro o la intranet embebida. */
function mcup_intranet_shortcode( $atts ) {
	$atts = shortcode_atts( array( 'alto' => '900' ), $atts, 'mineros_cup_intranet' );
	wp_enqueue_style( 'mcup' );
	$reg = get_option( 'mcup_registro_url', '' );
	if ( ! is_user_logged_in() ) {
		$form = wp_login_form(
			array(
				'echo'           => false,
				'redirect'       => get_permalink(),
				'label_username' => 'Correo o usuario',
				'label_password' => 'Contraseña',
				'label_log_in'   => 'Entrar',
				'label_remember' => 'Recordarme',
			)
		);
		$insc = function_exists( 'mcup_insc_abiertas' ) && mcup_insc_abiertas() ? get_option( 'mcup_insc_page_url', '' ) : '';
		return '<div class="mcup mcup-form"><h2>Intranet Mineros Summer Cup</h2><p>Para escuelas inscritas y la organización. Entra con la cuenta que te aprobó la organización.</p>' . $form . '<p><a href="' . esc_url( wp_lostpassword_url( get_permalink() ) ) . '">¿Olvidaste tu contraseña o es tu primera vez?</a>' . ( $reg ? ' · <a href="' . esc_url( $reg ) . '">Pedir acceso (organización y staff)</a>' : '' ) . '</p>' . ( $insc ? '<p class="mc-callout">¿Tu escuela todavía no está inscrita? <a href="' . esc_url( $insc ) . '"><strong>Inscríbela aquí</strong></a>.</p>' : '' ) . '</div>';
	}
	if ( ! mcup_rol() ) {
		$e = mcup_estado( get_current_user_id() );
		$m = 'rechazado' === $e ? 'Tu solicitud de acceso no fue aprobada. Si crees que es un error, escribe a la organización.' : 'Tu solicitud está pendiente de aprobación. Te avisaremos por correo.';
		return '<div class="mcup mcup-form"><h2>Intranet Mineros Summer Cup</h2><p class="mc-ok">' . esc_html( $m ) . '</p>' . ( $reg && ! $e ? '<p><a href="' . esc_url( $reg ) . '">Pedir acceso</a></p>' : '' ) . '</div>';
	}
	$h = max( 500, absint( $atts['alto'] ) );
	if ( mcup_es_vista_editor() ) {
		return '<div class="mcup mcup-form"><h2>Intranet Mineros Summer Cup</h2><p>Aquí se abre la intranet a pantalla completa para quien entra con su cuenta. En el editor solo se muestra este aviso.</p></div>';
	}
	return '<div class="mcup mcup-app"><p class="mc-applink"><a href="' . esc_url( mcup_intranet_url() ) . '" target="_blank" rel="noopener">Abrir la intranet en pantalla completa</a></p><iframe title="Intranet Mineros Summer Cup" src="' . esc_url( mcup_intranet_url() ) . '" style="width:100%;height:' . $h . 'px;border:0;border-radius:12px;background:#fff" loading="lazy"></iframe></div>';
}
add_shortcode( 'mineros_cup_intranet', 'mcup_intranet_shortcode' );

/* ---------- experiencia de las cuentas del torneo ---------- */
function mcup_es_cuenta_torneo( $user ) {
	if ( ! $user || ! $user->ID || user_can( $user, 'edit_posts' ) ) {
		return false;
	}
	foreach ( (array) $user->roles as $r ) {
		if ( 0 === strpos( $r, 'mcup_' ) ) {
			return true;
		}
	}
	return false;
}

/** Al entrar, las cuentas del torneo van directo a la intranet. */
function mcup_login_redirect( $to, $requested, $user ) {
	if ( $user instanceof WP_User && mcup_es_cuenta_torneo( $user ) ) {
		$page = get_option( 'mcup_intranet_page_url', '' );
		return $page ? $page : mcup_intranet_url();
	}
	return $to;
}
add_filter( 'login_redirect', 'mcup_login_redirect', 20, 3 );

/** Sin barra de WordPress ni escritorio para ellas (salvo su perfil para cambiar la contraseña). */
function mcup_ocultar_barra( $show ) {
	return mcup_es_cuenta_torneo( wp_get_current_user() ) ? false : $show;
}
add_filter( 'show_admin_bar', 'mcup_ocultar_barra' );

function mcup_fuera_del_escritorio() {
	if ( wp_doing_ajax() || ! mcup_es_cuenta_torneo( wp_get_current_user() ) ) {
		return;
	}
	global $pagenow;
	if ( 'profile.php' === $pagenow ) {
		return;
	}
	$page = get_option( 'mcup_intranet_page_url', '' );
	wp_safe_redirect( $page ? $page : mcup_intranet_url() );
	exit;
}
add_action( 'admin_init', 'mcup_fuera_del_escritorio' );
