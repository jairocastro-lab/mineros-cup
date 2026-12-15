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
		return;
	}
	if ( ! is_user_logged_in() ) {
		auth_redirect();
	}
	$rol = mcup_rol();
	if ( ! $rol ) {
		wp_die( 'Tu cuenta todavía no tiene acceso a la intranet de la Mineros Cup. Cuando la organización apruebe tu registro recibirás un correo.', 'Mineros Cup', array( 'response' => 403 ) );
	}
	$u    = wp_get_current_user();
	$conf = array(
		'rest'  => esc_url_raw( rest_url( 'mcup/v1/' ) ),
		'nonce' => wp_create_nonce( 'wp_rest' ),
		'home'  => home_url( '/' ),
		'me'    => array( 'id' => (string) $u->ID, 'name' => $u->display_name, 'rol' => mcup_rol_label( $rol ), 'escuela' => mcup_mi_escuela() ),
	);
	$html = (string) file_get_contents( MCUP_DIR . 'assets/intranet.html' );
	$html = str_replace( '__MCUP__', wp_json_encode( $conf, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE ), $html );
	$html = str_replace( '__SHIM__', esc_url( MCUP_URL . 'assets/intranet-shim.js?v=' . MCUP_VERSION ), $html );
	$bar  = '<div style="position:fixed;right:10px;bottom:10px;z-index:99;font:13px system-ui;background:#141414;color:#fff;border-radius:8px;padding:6px 10px;opacity:.9">' . esc_html( $u->display_name ) . ' · <a style="color:#F5B82E" href="' . esc_url( wp_logout_url( home_url( '/' ) ) ) . '" target="_top">Salir</a></div>';
	$html = preg_replace( '/<body([^>]*)>/', '<body$1>' . $bar, $html, 1 );
	nocache_headers();
	header( 'Content-Type: text/html; charset=utf-8' );
	header( 'X-Frame-Options: SAMEORIGIN' );
	echo $html; // phpcs:ignore WordPress.Security.EscapeOutput
	exit;
}
add_action( 'template_redirect', 'mcup_servir_intranet', 1 );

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
		return '<div class="mcup mcup-form"><h2>Intranet Mineros Cup</h2><p>Entra con la cuenta que te aprobó la organización.</p>' . $form . '<p><a href="' . esc_url( wp_lostpassword_url( get_permalink() ) ) . '">¿Olvidaste tu contraseña?</a>' . ( $reg ? ' · <a href="' . esc_url( $reg ) . '">Pedir acceso</a>' : '' ) . '</p></div>';
	}
	if ( ! mcup_rol() ) {
		$e = mcup_estado( get_current_user_id() );
		$m = 'rechazado' === $e ? 'Tu solicitud de acceso no fue aprobada. Si crees que es un error, escribe a la organización.' : 'Tu solicitud está pendiente de aprobación. Te avisaremos por correo.';
		return '<div class="mcup mcup-form"><h2>Intranet Mineros Cup</h2><p class="mc-ok">' . esc_html( $m ) . '</p>' . ( $reg && ! $e ? '<p><a href="' . esc_url( $reg ) . '">Pedir acceso</a></p>' : '' ) . '</div>';
	}
	$h = max( 500, absint( $atts['alto'] ) );
	return '<div class="mcup mcup-app"><p class="mc-applink"><a href="' . esc_url( mcup_intranet_url() ) . '" target="_blank" rel="noopener">Abrir la intranet en pantalla completa</a></p><iframe title="Intranet Mineros Cup" src="' . esc_url( mcup_intranet_url() ) . '" style="width:100%;height:' . $h . 'px;border:0;border-radius:12px;background:#fff" loading="lazy"></iframe></div>';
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
