<?php
/**
 * Plantilla "Mineros Summer Cup – pantalla completa": muestra las páginas del torneo a todo el ancho,
 * sin la columna angosta del tema. Se puede elegir en el editor de cualquier página
 * (Atributos de página > Plantilla) y el plugin la pone sola en sus propias páginas.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'MCUP_TPL', 'mcup-pantalla-completa' );

function mcup_tpl_lista( $templates ) {
	$templates[ MCUP_TPL ] = 'Mineros Summer Cup – pantalla completa';
	return $templates;
}
add_filter( 'theme_page_templates', 'mcup_tpl_lista' );

/** ¿Esta página usa la plantilla de pantalla completa? */
function mcup_tpl_activa( $post_id = 0 ) {
	$post_id = $post_id ? $post_id : get_queried_object_id();
	return $post_id && MCUP_TPL === get_page_template_slug( $post_id );
}

function mcup_tpl_incluir( $template ) {
	if ( is_singular() && mcup_tpl_activa() ) {
		return MCUP_DIR . 'templates/pantalla-completa.php';
	}
	return $template;
}
add_filter( 'template_include', 'mcup_tpl_incluir', 99 );

function mcup_tpl_body_class( $classes ) {
	if ( is_singular() && mcup_tpl_activa() ) {
		$classes[] = 'mcup-pagina';
	}
	return $classes;
}
add_filter( 'body_class', 'mcup_tpl_body_class' );

/** Las páginas propias del plugin quedan con la plantilla, salvo que el club elija usar la del tema. */
function mcup_tpl_aplicar() {
	$modo = get_option( 'mcup_diseno', 'completa' );
	foreach ( array( 'mcup_page_id', 'mcup_registro_page_id', 'mcup_insc_page_id', 'mcup_pago_page_id', 'mcup_consultas_page_id', 'mcup_intranet_page_id' ) as $opt ) {
		$id = (int) get_option( $opt );
		if ( ! $id || ! get_post( $id ) ) {
			continue;
		}
		$actual = get_page_template_slug( $id );
		if ( 'completa' === $modo && ( '' === $actual || 'default' === $actual ) ) {
			update_post_meta( $id, '_wp_page_template', MCUP_TPL );
		} elseif ( 'tema' === $modo && MCUP_TPL === $actual ) {
			update_post_meta( $id, '_wp_page_template', 'default' );
		}
	}
}
add_action( 'update_option_mcup_diseno', 'mcup_tpl_aplicar' );
add_action( 'add_option_mcup_diseno', 'mcup_tpl_aplicar' );
