<?php
/**
 * Plantilla Mineros Summer Cup – pantalla completa.
 * Usa el ancho total de la pantalla, con la barra del torneo arriba y un pie simple.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
wp_enqueue_style( 'mcup' );
$mcup_main  = get_option( 'mcup_page_id' ) ? get_permalink( get_option( 'mcup_page_id' ) ) : home_url( '/' );
$mcup_insc  = get_option( 'mcup_insc_page_url', '' );
$mcup_intra = get_option( 'mcup_intranet_page_url', '' );
$mcup_here  = get_queried_object_id();
$mcup_links = array(
	'fixture'    => 'Fixture',
	'resultados' => 'Resultados',
	'avisos'     => 'Avisos',
	'categorias' => 'Categorías',
	'bases'      => 'Bases',
	'sede'       => 'Sede',
);
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<header class="mcup mcup-top">
	<div class="mt-in">
		<a class="mt-brand" href="<?php echo esc_url( $mcup_main ); ?>"><img src="<?php echo esc_url( MCUP_URL . 'assets/escudo.svg' ); ?>" alt="" width="34" height="45"><span>Mineros <b>Summer Cup</b></span></a>
		<nav class="mt-links" aria-label="Secciones del torneo">
			<?php foreach ( $mcup_links as $k => $l ) : ?>
				<a href="<?php echo esc_url( $mcup_main . '#mc-' . $k ); ?>"><?php echo esc_html( $l ); ?></a>
			<?php endforeach; ?>
			<?php if ( mcup_consultas_page_url() ) : ?><a href="<?php echo esc_url( mcup_consultas_page_url() ); ?>">Consultas</a><?php endif; ?>
			<?php if ( mcup_pago_page_url() ) : ?><a href="<?php echo esc_url( mcup_pago_page_url() ); ?>">Pago</a><?php endif; ?>
			<?php if ( $mcup_intra ) : ?><a class="mt-sm" href="<?php echo esc_url( $mcup_intra ); ?>">Intranet</a><?php endif; ?>
		</nav>
		<div class="mt-acts">
			<?php if ( $mcup_intra ) : ?><a class="mc-btn mc-ghost mt-intra" href="<?php echo esc_url( $mcup_intra ); ?>" title="Para escuelas inscritas y la organización">Intranet</a><?php endif; ?>
			<?php if ( $mcup_insc && (int) get_option( 'mcup_insc_page_id' ) !== (int) $mcup_here && mcup_insc_abiertas() ) : ?><a class="mc-btn mc-cta" href="<?php echo esc_url( $mcup_insc ); ?>">Inscribe a tu escuela</a><?php endif; ?>
		</div>
	</div>
</header>
<main id="mcup-contenido" class="mcup-main">
<?php
while ( have_posts() ) {
	the_post();
	the_content();
}
?>
</main>
<footer class="mcup mcup-pie">
	<div class="mt-in">
		<p><strong>Mineros Summer Cup 2027</strong> · Organiza Club Deportes Lota Schwager</p>
		<p><a href="<?php echo esc_url( home_url( '/' ) ); ?>">Volver a <?php echo esc_html( wp_parse_url( home_url(), PHP_URL_HOST ) ); ?></a></p>
	</div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
