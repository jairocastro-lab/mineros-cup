<?php
/** Núcleo del plugin Mineros Summer Cup (se carga desde mineroscup.php). */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'MCUP_VERSION', '2.8.0' );
define( 'MCUP_CORREO_TORNEO', 'torneo@lotaschwager.cl' );
define( 'MCUP_URL', plugin_dir_url( __DIR__ ) );
define( 'MCUP_DIR', plugin_dir_path( __DIR__ ) );
define( 'MCUP_DEFAULT_SOURCE', 'https://raw.githubusercontent.com/jairocastro-lab/mineros-cup/main/datos.json' );
define( 'MCUP_SECTIONS', 'cabecera,cifras,inscripcion,fixture,resultados,avisos,categorias,bases,sede,contacto' );

require_once MCUP_DIR . 'includes/acceso.php';
require_once MCUP_DIR . 'includes/datos.php';
require_once MCUP_DIR . 'includes/permisos.php';
require_once MCUP_DIR . 'includes/app.php';
require_once MCUP_DIR . 'includes/inscripcion.php';
require_once MCUP_DIR . 'includes/plantilla.php';
require_once MCUP_DIR . 'includes/pago.php';
require_once MCUP_DIR . 'includes/consultas.php';

function mcup_activate() {
	mcup_install_roles();
	mcup_install_db();
	mcup_crear_paginas();
	mcup_migrar_240();
	mcup_migrar_250();
	mcup_migrar_251();
	mcup_migrar_252();
	mcup_migrar_260();
	mcup_migrar_261();
	mcup_migrar_270();
	mcup_migrar_272();
	update_option( 'mcup_db_version', MCUP_VERSION );
	flush_rewrite_rules();
}

/** Crea /mineroscup (sitio público), /mineroscup/registro e /intranetmineroscup si no existen. */
/**
 * Reglas confirmadas por el club el 22-dic-2026 (una sola vez por sitio): cuota $20.000 (era $15.000 hasta el 24-dic), máximos de
 * jugadores 12/12/15/18/18, Sub 9 = nacidos 2018-2019 y niñas con 1 año más. No toca las fechas del torneo.
 */
function mcup_migrar_240() {
	if ( get_option( 'mcup_mig_240' ) ) {
		return;
	}
	$cfg = mcup_get( 'config', 'torneo' );
	if ( is_array( $cfg ) ) {
		$max = array( 's9' => 12, 's11' => 12, 's13' => 15, 's15' => 18, 's17' => 18 );
		foreach ( (array) ( $cfg['cats'] ?? array() ) as $i => $c ) {
			$id = $c['id'] ?? '';
			if ( isset( $max[ $id ] ) ) {
				$cfg['cats'][ $i ]['inscMax'] = $max[ $id ];
			}
			if ( 's9' === $id ) {
				$cfg['cats'][ $i ]['anoDesde'] = 2018;
				$cfg['cats'][ $i ]['anoHasta'] = 2019;
			}
		}
		$cfg['cuota']           = 20000;
		$cfg['toleranciaNinas'] = 1;
		mcup_put( 'config', 'torneo', $cfg );
	}
	update_option( 'mcup_mig_240', current_time( 'mysql' ), false );
}

/**
 * 24-dic-2026: el club agregó el domingo 17; el torneo va del jueves 14 al domingo 17 de enero de 2027.
 * Solo cambia los días si siguen siendo los tres originales, y el aviso inicial si nadie lo editó.
 */
function mcup_migrar_250() {
	if ( get_option( 'mcup_mig_250' ) ) {
		return;
	}
	$viejos = array( '2027-01-14', '2027-01-15', '2027-01-16' );
	$cfg    = mcup_get( 'config', 'torneo' );
	if ( is_array( $cfg ) && array_values( (array) ( $cfg['dias'] ?? array() ) ) === $viejos ) {
		$cfg['dias'] = array( '2027-01-14', '2027-01-15', '2027-01-16', '2027-01-17' );
		if ( ! empty( $cfg['supuestos'] ) ) {
			$cfg['supuestos'] = str_replace( 'no caben todos los partidos en 3 días', 'no cabían todos los partidos en 3 días; el 24-dic se agregó el domingo 17 (4 días), hay que volver a generar el fixture', $cfg['supuestos'] );
		}
		mcup_put( 'config', 'torneo', $cfg );
	}
	$viejo = 'La Copa de Verano Mineros Cup se juega el jueves 14, viernes 15 y sábado 16 de enero de 2027 en el Estadio Federico Schwager.';
	foreach ( mcup_all( 'avisos' ) as $a ) {
		if ( 0 === strpos( (string) ( $a['texto'] ?? '' ), $viejo ) ) {
			$a['texto']  = str_replace( $viejo, 'La Copa de Verano Mineros Cup se juega del jueves 14 al domingo 17 de enero de 2027 (cuatro días) en el Estadio Federico Schwager.', $a['texto'] );
			$a['titulo'] = 'Fechas confirmadas: 14 al 17 de enero';
			$a['fecha']  = '2026-12-24';
			mcup_put( 'avisos', $a['id'], $a );
		}
	}
	update_option( 'mcup_mig_250', current_time( 'mysql' ), false );
}

/**
 * 2.5.1: pone al día el presupuesto y la configuración con 4 días y 792 niños (lo mismo que la
 * intranet del torneo). Solo cambia lo que sigue igual que la semilla anterior: si el club ya
 * editó un ítem o un campo en WordPress, se deja como está. Los ítems nuevos se agregan si faltan.
 * Los valores vienen de data/semilla.json (nuevos) y data/anterior-251.json (antiguos), que no van al repo.
 */
function mcup_migrar_251() {
	if ( get_option( 'mcup_mig_251' ) ) {
		return;
	}
	$nuevo = json_decode( (string) @file_get_contents( MCUP_DIR . 'data/semilla.json' ), true ); // phpcs:ignore
	$viejo = json_decode( (string) @file_get_contents( MCUP_DIR . 'data/anterior-251.json' ), true ); // phpcs:ignore
	if ( ! is_array( $nuevo ) || ! is_array( $viejo ) ) {
		update_option( 'mcup_mig_251', 'sin datos', false );
		return;
	}
	$hecho = array( 'actualizados' => 0, 'agregados' => 0, 'editados_por_el_club' => array() );
	foreach ( (array) ( $nuevo['presupuesto'] ?? array() ) as $id => $n ) {
		$id  = (string) $id;
		$cur = mcup_get( 'presupuesto', $id );
		$v   = $viejo['presupuesto'][ $id ] ?? null;
		if ( null === $cur ) {
			if ( null === $v ) { // ítem nuevo (no se agrega de vuelta uno que el club borró)
				mcup_put( 'presupuesto', $id, $n );
				$hecho['agregados']++;
			}
			continue;
		}
		if ( ! is_array( $v ) ) {
			continue;
		}
		$r = mcup_mig_campos( $cur, $v, $n );
		if ( $r['saltados'] ) { // el club cambió algo de este ítem: se deja entero como está
			$hecho['editados_por_el_club'][] = $id;
		} elseif ( $r['cambio'] ) {
			mcup_put( 'presupuesto', $id, $r['doc'] );
			$hecho['actualizados']++;
		}
	}
	$cfg = mcup_get( 'config', 'torneo' );
	$vt  = $viejo['torneo'] ?? null;
	$nt  = $nuevo['config']['torneo'] ?? null;
	if ( is_array( $cfg ) && is_array( $vt ) && is_array( $nt ) ) {
		$cambio = false;
		// el texto de supuestos pudo quedar como la semilla o como lo dejó la migración 2.5.0
		$sup_viejos = array( (string) ( $vt['supuestos'] ?? '' ), str_replace( 'no caben todos los partidos en 3 días', 'no cabían todos los partidos en 3 días; el 24-dic se agregó el domingo 17 (4 días), hay que volver a generar el fixture', (string) ( $vt['supuestos'] ?? '' ) ) );
		if ( isset( $cfg['supuestos'] ) && in_array( $cfg['supuestos'], $sup_viejos, true ) && ! empty( $nt['supuestos'] ) ) {
			$cfg['supuestos'] = $nt['supuestos'];
			$cambio           = true;
		}
		foreach ( (array) ( $cfg['cats'] ?? array() ) as $i => $c ) {
			$cid = $c['id'] ?? '';
			$vc  = current( array_filter( (array) ( $vt['cats'] ?? array() ), function ( $x ) use ( $cid ) { return ( $x['id'] ?? '' ) === $cid; } ) );
			$nc  = current( array_filter( (array) ( $nt['cats'] ?? array() ), function ( $x ) use ( $cid ) { return ( $x['id'] ?? '' ) === $cid; } ) );
			if ( ! $vc || ! $nc ) {
				continue;
			}
			$r = mcup_mig_campos( $c, $vc, $nc, array( 'sistema', 'canchas', 'cancha' ) );
			if ( $r['cambio'] ) {
				$cfg['cats'][ $i ] = $r['doc'];
				$cambio            = true;
			}
		}
		if ( $cambio ) {
			mcup_put( 'config', 'torneo', $cfg );
		}
	}
	update_option( 'mcup_mig_251', wp_json_encode( $hecho ), false );
}

/** Copia a $doc los campos que cambian de $viejo a $nuevo, solo si $doc todavía tiene el valor viejo. */
function mcup_mig_campos( $doc, $viejo, $nuevo, $solo = null ) {
	$cambio   = false;
	$saltados = false;
	foreach ( $nuevo as $f => $val ) {
		if ( 'id' === $f || ( $solo && ! in_array( $f, $solo, true ) ) || ( $viejo[ $f ] ?? null ) === $val ) {
			continue;
		}
		if ( ( $doc[ $f ] ?? null ) == ( $viejo[ $f ] ?? null ) ) { // phpcs:ignore -- 2232 y "2232" valen igual
			$doc[ $f ] = $val;
			$cambio    = true;
		} elseif ( ( $doc[ $f ] ?? null ) != $val ) { // phpcs:ignore
			$saltados = true;
		}
	}
	return array( 'doc' => $doc, 'cambio' => $cambio, 'saltados' => $saltados );
}

/** 2.5.2: Jairo dejó la cuota en $20.000 por niño y los kinesiólogos en 1 + 1 por día (24-dic). Solo cambia lo que sigue con el valor anterior. */
function mcup_migrar_252() {
	if ( get_option( 'mcup_mig_252' ) ) {
		return;
	}
	$cfg = mcup_get( 'config', 'torneo' );
	if ( is_array( $cfg ) ) {
		$cambio = false;
		if ( 15000 === (int) ( $cfg['cuota'] ?? 0 ) ) {
			$cfg['cuota'] = 20000;
			$cambio       = true;
		}
		if ( ! empty( $cfg['supuestos'] ) && false !== strpos( $cfg['supuestos'], 'cuota $15.000' ) ) {
			$cfg['supuestos'] = str_replace( 'cuota $15.000', 'cuota $20.000', $cfg['supuestos'] );
			$cambio           = true;
		}
		if ( $cambio ) {
			mcup_put( 'config', 'torneo', $cfg );
		}
	}
	foreach ( mcup_all( 'presupuesto' ) as $d ) {
		if ( 'Ingreso' === ( $d['tipo'] ?? '' ) && 15000 === (int) ( $d['unit'] ?? 0 ) && false !== stripos( (string) ( $d['item'] ?? '' ), 'cuota' ) ) {
			$d['unit'] = 20000;
			$d['nota'] = str_replace( '$15.000', '$20.000', (string) ( $d['nota'] ?? '' ) );
			$id        = $d['id'];
			unset( $d['id'] );
			mcup_put( 'presupuesto', $id, $d );
		}
	}
	// Kinesiólogos: 1 en la mañana y 1 en la tarde (Jairo, 24-dic) = 2 turnos × 4 días.
	$k = mcup_get( 'presupuesto', 'pg07' );
	if ( is_array( $k ) && 12 === (int) ( $k['cant'] ?? 0 ) && 0 === strpos( (string) ( $k['nota'] ?? '' ), '1 en la mañana y 2 en la tarde' ) ) {
		$k['cant'] = 8;
		$k['nota'] = '1 en la mañana y 1 en la tarde = 2 turnos por día × 4 días';
		mcup_put( 'presupuesto', 'pg07', $k );
	}
	update_option( 'mcup_mig_252', current_time( 'mysql' ), false );
}

/** 2.6.0: nombre oficial "Mineros Summer Cup 2027" (Jairo, 24-dic). Cambia el nombre guardado, los avisos y los títulos de página que seguían con el nombre anterior. Las direcciones no cambian. */
function mcup_migrar_260() {
	if ( get_option( 'mcup_mig_260' ) ) {
		return;
	}
	$nuevo = 'Mineros Summer Cup 2027';
	$cfg   = mcup_get( 'config', 'torneo' );
	if ( is_array( $cfg ) ) {
		$c = false;
		if ( in_array( (string) ( $cfg['nombre'] ?? '' ), array( '', 'Copa de Verano Mineros Cup', 'Mineros Cup', 'Copa de Verano Mineros Cup 2027' ), true ) ) {
			$cfg['nombre'] = $nuevo;
			$c             = true;
		}
		if ( $c ) {
			mcup_put( 'config', 'torneo', $cfg );
		}
	}
	foreach ( mcup_all( 'avisos' ) as $a ) {
		$id = $a['id'];
		unset( $a['id'] );
		$t = str_replace( 'Copa de Verano Mineros Cup', $nuevo, (string) ( $a['texto'] ?? '' ) );
		$h = str_replace( 'Copa de Verano Mineros Cup', $nuevo, (string) ( $a['titulo'] ?? '' ) );
		if ( $t !== ( $a['texto'] ?? '' ) || $h !== ( $a['titulo'] ?? '' ) ) {
			$a['texto']  = $t;
			$a['titulo'] = $h;
			mcup_put( 'avisos', $id, $a );
		}
	}
	$titulos = array( 'mcup_page_id' => array( 'Mineros Cup', 'Mineros Summer Cup' ), 'mcup_intranet_page_id' => array( 'Intranet Mineros Cup', 'Intranet Mineros Summer Cup' ) );
	foreach ( $titulos as $opt => $par ) {
		$pid = (int) get_option( $opt );
		if ( $pid && get_the_title( $pid ) === $par[0] ) {
			wp_update_post( array( 'ID' => $pid, 'post_title' => $par[1] ) );
		}
	}
	update_option( 'mcup_mig_260', current_time( 'mysql' ), false );
}

/**
 * 2.6.1: Sub 15 con 6 equipos; Sub 13 a las 14:15 y 15:30; cancha completa de 16:45 a 21:50 para
 * Sub 15 y Sub 17 (Jairo, 24-dic). Son 684 niños. Solo cambia lo que sigue con el valor anterior.
 */
function mcup_migrar_261() {
	if ( get_option( 'mcup_mig_261' ) ) {
		return;
	}
	$cfg = mcup_get( 'config', 'torneo' );
	if ( is_array( $cfg ) ) {
		$cambios = array(
			's13' => array( 'ventanas' => array( '15:00-17:00', '14:15-16:45' ) ),
			's15' => array( 'ventanas' => array( '18:00-20:00', '16:45-19:15' ), 'equiposPlan' => array( 12, 6 ), 'grupos' => array( 2, 1 ) ),
			's17' => array( 'ventanas' => array( '20:00-22:00', '19:15-21:50' ) ),
		);
		foreach ( (array) ( $cfg['cats'] ?? array() ) as $i => $c ) {
			foreach ( $cambios[ $c['id'] ?? '' ] ?? array() as $f => $par ) {
				if ( isset( $c[ $f ] ) && $c[ $f ] == $par[0] ) { // phpcs:ignore
					$cfg['cats'][ $i ][ $f ] = $par[1];
				}
			}
		}
		if ( ! empty( $cfg['supuestos'] ) ) {
			$cfg['supuestos'] = str_replace( '12 equipos por categoría y 6 en Sub 17 (792 niños)', '12 equipos en Sub 9, Sub 11 y Sub 13, y 6 en Sub 15 y Sub 17 (684 niños); Sub 13 juega a las 14:15 y 15:30, y la cancha completa se usa de 16:45 a 21:50 para Sub 15 y Sub 17 (24-dic)', $cfg['supuestos'] );
		}
		mcup_put( 'config', 'torneo', $cfg );
	}
	$items = array(
		'pg01' => array( array( 3168, '792 niños × 4 días; sponsor' ), array( 2736, '684 niños × 4 días; sponsor' ) ),
		'pg02' => array( array( 792, '792 niños; sponsor' ), array( 684, '684 niños; sponsor' ) ),
		'pg11' => array( array( 816, '792 jugadores + 24 representantes (2 por escuela); precio $1.500 es supuesto' ), array( 708, '684 jugadores + 24 representantes (2 por escuela); precio $1.500 es supuesto' ) ),
		'pi0'  => array( array( 792, '792 niños × $20.000 (proyección con cupos llenos)' ), array( 684, '684 niños × $20.000 (proyección con cupos llenos)' ) ),
	);
	foreach ( $items as $id => $par ) {
		$d = mcup_get( 'presupuesto', $id );
		if ( is_array( $d ) && (int) ( $d['cant'] ?? 0 ) === $par[0][0] && in_array( (string) ( $d['nota'] ?? '' ), array( $par[0][1], str_replace( '$20.000', '$15.000', $par[0][1] ) ), true ) ) {
			$d['cant'] = $par[1][0];
			$d['nota'] = $par[1][1];
			mcup_put( 'presupuesto', $id, $d );
		}
	}
	update_option( 'mcup_mig_261', current_time( 'mysql' ), false );
}

/** 2.7.3: correo de contacto del torneo torneo@lotaschwager.cl (Jairo, 24-dic). Solo si el club no puso otro. */
function mcup_migrar_272() {
	if ( get_option( 'mcup_mig_272' ) ) {
		return;
	}
	if ( '' === trim( (string) get_option( 'mcup_c_correo', '' ) ) ) {
		update_option( 'mcup_c_correo', MCUP_CORREO_TORNEO );
	}
	update_option( 'mcup_mig_272', '1', false );
}

/** Cabecera Reply-To para que las respuestas de las escuelas lleguen al correo del torneo. */
function mcup_reply_to() {
	$c = get_option( 'mcup_c_correo', '' );
	$c = is_email( $c ) ? $c : get_option( 'admin_email' );
	return array( 'Reply-To: ' . mcup_torneo_nombre_simple() . ' <' . $c . '>' );
}

function mcup_torneo_nombre_simple() {
	return 'Mineros Summer Cup';
}

/**
 * 2.7.0 (Jairo, 24-dic): formato de las bases con 3er lugar en todas las categorías (64 partidos):
 * Sub 9, 11 y 13 en 4 grupos de 3 + semifinales, 3er lugar y final; Sub 15 y 17 en 2 grupos de 3 +
 * 3er lugar y final. Domingo: finales de Sub 9 y 11 a las 11:00, semifinales de Sub 13 a las 13:00 y
 * su final a las 15:30; semifinales de Sub 11 el sábado. Sub 13 de 14:15 a 16:30.
 * Presupuesto con las cantidades de la planilla de implementos (data/anterior-270.json → semilla).
 */
function mcup_migrar_270() {
	if ( get_option( 'mcup_mig_270' ) ) {
		return;
	}
	$nuevo = json_decode( (string) @file_get_contents( MCUP_DIR . 'data/semilla.json' ), true ); // phpcs:ignore
	$viejo = json_decode( (string) @file_get_contents( MCUP_DIR . 'data/anterior-270.json' ), true ); // phpcs:ignore
	$hecho = array( 'actualizados' => 0, 'agregados' => 0, 'editados_por_el_club' => array() );
	if ( is_array( $nuevo ) && is_array( $viejo ) ) {
		foreach ( (array) ( $nuevo['presupuesto'] ?? array() ) as $id => $n ) {
			$id  = (string) $id;
			$cur = mcup_get( 'presupuesto', $id );
			$v   = $viejo['presupuesto'][ $id ] ?? null;
			if ( null === $cur ) {
				if ( null === $v ) {
					mcup_put( 'presupuesto', $id, $n );
					$hecho['agregados']++;
				}
				continue;
			}
			if ( ! is_array( $v ) ) {
				continue;
			}
			$r = mcup_mig_campos( $cur, $v, $n );
			if ( $r['saltados'] ) {
				$hecho['editados_por_el_club'][] = $id;
			} elseif ( $r['cambio'] ) {
				mcup_put( 'presupuesto', $id, $r['doc'] );
				$hecho['actualizados']++;
			}
		}
	}
	$cfg = mcup_get( 'config', 'torneo' );
	$ff  = array(
		's9'  => array( 4, '3er lugar 2027-01-17 11:00; Final 2027-01-17 11:00' ),
		's11' => array( 4, 'Semifinal 2027-01-16; 3er lugar 2027-01-17 11:00; Final 2027-01-17 11:00' ),
		's13' => array( 4, 'Semifinal 2027-01-17 13:00; 3er lugar 2027-01-17 15:30; Final 2027-01-17 15:30' ),
		's15' => array( 2, '3er lugar 2027-01-17; Final 2027-01-17' ),
		's17' => array( 2, '3er lugar 2027-01-17; Final 2027-01-17' ),
	);
	if ( is_array( $cfg ) ) {
		foreach ( (array) ( $cfg['cats'] ?? array() ) as $i => $c ) {
			$cid = $c['id'] ?? '';
			if ( ! isset( $ff[ $cid ] ) ) {
				continue;
			}
			if ( 'liga' === ( $c['formato'] ?? 'liga' ) ) {
				$cfg['cats'][ $i ]['formato']    = 'grupos';
				$cfg['cats'][ $i ]['grupos']     = $ff[ $cid ][0];
				$cfg['cats'][ $i ]['clasifican'] = 1;
			}
			if ( empty( $c['faseFinal'] ) ) {
				$cfg['cats'][ $i ]['faseFinal'] = $ff[ $cid ][1];
			}
			if ( 's13' === $cid && in_array( $c['ventanas'] ?? '', array( '14:15-16:45', '15:00-17:00' ), true ) ) {
				$cfg['cats'][ $i ]['ventanas'] = '14:15-16:30';
			}
		}
		mcup_put( 'config', 'torneo', $cfg );
	}
	update_option( 'mcup_mig_270', wp_json_encode( $hecho ), false );
}

function mcup_crear_paginas() {
	$main = get_page_by_path( 'mineroscup' );
	if ( ! $main ) {
		$id = wp_insert_post( array( 'post_title' => 'Mineros Summer Cup', 'post_name' => 'mineroscup', 'post_content' => '[mineros_cup]', 'post_status' => 'publish', 'post_type' => 'page', 'comment_status' => 'closed' ) );
		$main = $id && ! is_wp_error( $id ) ? get_post( $id ) : null;
	}
	if ( ! $main ) {
		return;
	}
	update_option( 'mcup_page_id', $main->ID );
	$hijas = array(
		'inscripcion' => array( 'Inscribe a tu escuela', '[mineros_cup_inscripcion]', 'mcup_insc_page_url', 'mcup_insc_page_id' ),
		'pago'        => array( 'Pago de inscripción', '[mineros_cup_pago]', 'mcup_pago_page_url', 'mcup_pago_page_id' ),
		'consultas'   => array( 'Consultas', '[mineros_cup_consulta]', 'mcup_consultas_page_url', 'mcup_consultas_page_id' ),
		'registro'    => array( 'Acceso a la intranet', '[mineros_cup_registro]', 'mcup_registro_url', 'mcup_registro_page_id' ),
	);
	foreach ( $hijas as $slug => $def ) {
		$p = get_page_by_path( 'mineroscup/' . $slug );
		if ( ! $p ) {
			$id = wp_insert_post( array( 'post_title' => $def[0], 'post_name' => $slug, 'post_parent' => $main->ID, 'post_content' => $def[1], 'post_status' => 'publish', 'post_type' => 'page', 'comment_status' => 'closed' ) );
			$p  = $id && ! is_wp_error( $id ) ? get_post( $id ) : null;
		}
		if ( $p && ! get_option( $def[2] ) ) {
			update_option( $def[2], get_permalink( $p ) );
		}
		if ( $p ) {
			update_option( $def[3], $p->ID );
		}
	}
	mcup_crear_intranet();
	mcup_tpl_aplicar();
}

/** La intranet vive en /intranetmineroscup/ (pedido del club). La antigua /mineroscup/intranet/ redirige ahí. */
function mcup_crear_intranet() {
	$p = get_page_by_path( 'intranetmineroscup' );
	if ( ! $p ) {
		$id = wp_insert_post( array( 'post_title' => 'Intranet Mineros Summer Cup', 'post_name' => 'intranetmineroscup', 'post_content' => '[mineros_cup_intranet]', 'post_status' => 'publish', 'post_type' => 'page', 'comment_status' => 'closed' ) );
		$p  = $id && ! is_wp_error( $id ) ? get_post( $id ) : null;
	}
	if ( ! $p ) {
		return;
	}
	update_option( 'mcup_intranet_page_id', $p->ID );
	$url  = get_permalink( $p );
	$prev = get_option( 'mcup_intranet_page_url', '' );
	$vieja = get_page_by_path( 'mineroscup/intranet' );
	/* Pasa a la nueva dirección si no había una o si apuntaba a la página antigua. */
	if ( ! $prev || ( $vieja && untrailingslashit( $prev ) === untrailingslashit( get_permalink( $vieja ) ) ) ) {
		update_option( 'mcup_intranet_page_url', $url );
	}
}

function mcup_redirigir_intranet_vieja() {
	if ( ! is_page() ) {
		return;
	}
	$vieja = get_page_by_path( 'mineroscup/intranet' );
	$nueva = get_option( 'mcup_intranet_page_id' );
	if ( $vieja && $nueva && (int) get_queried_object_id() === (int) $vieja->ID && (int) $vieja->ID !== (int) $nueva ) {
		wp_safe_redirect( get_permalink( $nueva ), 301 );
		exit;
	}
}
add_action( 'template_redirect', 'mcup_redirigir_intranet_vieja', 0 );
register_activation_hook( MCUP_DIR . 'mineroscup.php', 'mcup_activate' );

function mcup_maybe_upgrade() {
	if ( get_option( 'mcup_db_version' ) !== MCUP_VERSION ) {
		mcup_activate();
	}
}
/* En 'init' (no en plugins_loaded): crear páginas y enlaces necesita las reglas de enlaces permanentes ya cargadas. */
add_action( 'init', 'mcup_maybe_upgrade', 20 );

/** "@1° Grupo A" (fase final aún sin equipos) se muestra tal cual. */
function mcup_relleno( $id ) {
	return is_string( $id ) && '@' === substr( $id, 0, 1 ) ? substr( $id, 1 ) : 'Por definir';
}

/** Partidos que juega una categoría según su formato y equipos esperados. */
function mcup_partidos_plan( $c ) {
	$n = (int) ( $c['equiposPlan'] ?? 0 );
	if ( $n < 2 ) {
		return 0;
	}
	if ( 'grupos' !== ( $c['formato'] ?? 'liga' ) || (int) ( $c['grupos'] ?? 1 ) < 2 ) {
		return (int) ( $n * ( $n - 1 ) / 2 );
	}
	$g   = (int) $c['grupos'];
	$tot = 0;
	for ( $i = 0; $i < $g; $i++ ) {
		$m    = (int) floor( $n / $g ) + ( $i < $n % $g ? 1 : 0 );
		$tot += (int) ( $m * ( $m - 1 ) / 2 );
	}
	$cl = $g * max( 1, (int) ( $c['clasifican'] ?? 1 ) );
	return $tot + ( 4 === $cl ? 4 : ( 2 === $cl ? 2 : 0 ) ); // semis + 3er lugar + final, o 3er lugar + final
}

function mcup_formato_txt( $c ) {
	$n = (int) ( $c['equiposPlan'] ?? 0 );
	if ( 'grupos' !== ( $c['formato'] ?? 'liga' ) || (int) ( $c['grupos'] ?? 1 ) < 2 ) {
		return $n ? 'Todos contra todos' : '';
	}
	$g  = (int) $c['grupos'];
	$cl = $g * max( 1, (int) ( $c['clasifican'] ?? 1 ) );
	$t  = $g . ' grupos' . ( $n && 0 === $n % $g ? ' de ' . ( $n / $g ) : '' );
	return $t . ( 4 === $cl ? ', semifinales, 3er lugar y final' : ( 2 === $cl ? ', 3er lugar y final' : '' ) );
}

/** "Final y 3er lugar: domingo 17 a las 11:00" a partir de "Horario de la fase final". */
function mcup_finales_txt( $c ) {
	if ( ! preg_match_all( '/(Semifinal|3er lugar|Final)\s*:?\s*(\d{4}-\d{2}-\d{2})(?:\s+(\d{1,2}:\d{2}))?/i', (string) ( $c['faseFinal'] ?? '' ), $m, PREG_SET_ORDER ) ) {
		return '';
	}
	$out = array();
	foreach ( $m as $x ) {
		$k = mcup_fecha_txt( $x[2] ) . ( ! empty( $x[3] ) ? ' a las ' . $x[3] : '' );
		$out[ $k ][] = 'semifinal' === strtolower( $x[1] ) ? 'semifinales' : strtolower( $x[1] );
	}
	$t = array();
	foreach ( $out as $cuando => $fases ) {
		$t[] = ucfirst( implode( ' y ', $fases ) ) . ': ' . $cuando;
	}
	return implode( ' · ', $t );
}

/** Datos públicos armados desde la intranet en WordPress (sin datos personales ni presupuesto). */
function mcup_public_from_db() {
	$cfg = mcup_get( 'config', 'torneo' );
	if ( ! is_array( $cfg ) || empty( $cfg['dias'] ) ) {
		return null;
	}
	$esc = array();
	$activas = 0;
	foreach ( mcup_all( 'escuelas' ) as $e ) {
		$esc[ $e['id'] ] = $e['nombre'] ?? '';
		if ( 'Retirada' !== ( $e['estado'] ?? '' ) ) {
			$activas++;
		}
	}
	$eq = array();
	foreach ( mcup_all( 'equipos' ) as $q ) {
		$eq[ $q['id'] ] = ! empty( $q['nombre'] ) ? $q['nombre'] : ( $esc[ $q['escuela'] ?? '' ] ?? 'Equipo' );
	}
	$cats = array();
	foreach ( (array) ( $cfg['cats'] ?? array() ) as $c ) {
		$min    = (int) ( $c['min'] ?? 0 );
		$cats[] = array(
			'id'      => $c['id'],
			'nombre'  => $c['nombre'] ?? '',
			'nacidos' => ! empty( $c['anoDesde'] ) ? ( ! empty( $c['anoHasta'] ) ? $c['anoDesde'] . ' y ' . $c['anoHasta'] : $c['anoDesde'] . ' o después' ) : '',
			'max'     => (int) ( $c['inscMax'] ?? 0 ),
			'sistema' => $c['sistema'] ?? '',
			'cancha'  => $c['cancha'] ?? '',
			'tiempo'  => $min ? '2 × ' . $min . ' min' : '',
			'balon'   => ! empty( $c['balon'] ) ? 'N° ' . $c['balon'] : '',
			'horario' => str_replace( array( '-', ', ' ), array( ' a ', ' y ' ), (string) ( $c['ventanas'] ?? '' ) ),
			'formato' => mcup_formato_txt( $c ),
			'partidos' => mcup_partidos_plan( $c ),
			'finales' => mcup_finales_txt( $c ),
		);
	}
	$par = array();
	foreach ( mcup_all( 'partidos' ) as $p ) {
		if ( empty( $p['fecha'] ) || empty( $p['hora'] ) ) {
			continue;
		}
		$fin   = in_array( $p['estado'] ?? '', array( 'Finalizado', 'W.O.' ), true );
		$par[] = array(
			'cat'    => $p['cat'] ?? '',
			'fecha'  => $p['fecha'],
			'hora'   => $p['hora'],
			'cancha' => $p['cancha'] ?? '',
			'local'  => $eq[ $p['local'] ?? '' ] ?? mcup_relleno( $p['local'] ?? '' ),
			'visita' => $eq[ $p['visita'] ?? '' ] ?? mcup_relleno( $p['visita'] ?? '' ),
			'fase'   => $p['fase'] ?? '',
			'gl'     => $fin && isset( $p['gl'] ) && '' !== $p['gl'] ? (int) $p['gl'] : null,
			'gv'     => $fin && isset( $p['gv'] ) && '' !== $p['gv'] ? (int) $p['gv'] : null,
		);
	}
	$avisos = array();
	foreach ( mcup_all( 'avisos' ) as $a ) {
		$para = $a['para'] ?? 'Todos';
		if ( in_array( $para, array( 'Staff', 'Árbitros y planilleros' ), true ) || empty( $a['titulo'] ) ) {
			continue;
		}
		$avisos[] = array( 'fecha' => $a['fecha'] ?? current_time( 'Y-m-d' ), 'titulo' => $a['titulo'], 'texto' => $a['texto'] ?? '' );
	}
	$bases = array();
	foreach ( mcup_all( 'documentos' ) as $d ) {
		if ( 'Administradores' === ( $d['para'] ?? '' ) || ! in_array( $d['cat'] ?? '', array( 'Bases y reglamento', 'Formularios para escuelas', 'Programación y fixture' ), true ) ) {
			continue;
		}
		$url = ! empty( $d['asset'] ) ? mcup_file_url( $d['asset'] ) : ( $d['url'] ?? '' );
		if ( $url ) {
			$ext     = strtoupper( pathinfo( (string) ( $d['archivo'] ?? '' ), PATHINFO_EXTENSION ) );
			$bases[] = array( 'titulo' => $d['titulo'] ?? ( $d['archivo'] ?? 'Documento' ), 'archivo' => $url, 'tipo' => $ext ? $ext : 'enlace' );
		}
	}
	return array(
		'actualizado' => current_time( 'Y-m-d' ),
		'torneo'      => array(
			'nombre'   => $cfg['nombre'] ?? 'Mineros Summer Cup 2027',
			'inicio'   => $cfg['dias'][0] . 'T09:00:00-03:00',
			'dias'     => array_values( $cfg['dias'] ),
			'sede'     => $cfg['sede'] ?? '',
			'ciudad'   => get_option( 'mcup_ciudad', 'Coronel, Región del Biobío' ),
			'organiza' => 'Club Deportes Lota Schwager',
			'escuelas' => $activas ? $activas : 12,
			'ninas'    => (int) ( $cfg['toleranciaNinas'] ?? 0 ),
			'cuota'    => (int) ( $cfg['cuota'] ?? 0 ),
			'partidosPlan' => array_sum( array_column( $cats, 'partidos' ) ),
		),
		'categorias'  => $cats,
		'partidos'    => $par,
		'avisos'      => $avisos,
		'bases'       => $bases,
		'contacto'    => array(
			'correo'    => get_option( 'mcup_c_correo', '' ),
			'instagram' => get_option( 'mcup_c_instagram', '' ),
			'whatsapp'  => get_option( 'mcup_c_whatsapp', '' ),
		),
	);
}

/** Lee los datos del torneo: GitHub (con caché) o, si falla, la copia incluida en el plugin. */
function mcup_get_data() {
	$cached = get_transient( 'mcup_datos' );
	if ( is_array( $cached ) ) {
		return $cached;
	}
	if ( 'wordpress' === get_option( 'mcup_fuente', 'wordpress' ) ) {
		$own = mcup_public_from_db();
		if ( $own ) {
			set_transient( 'mcup_datos', $own, MINUTE_IN_SECONDS );
			return $own;
		}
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
			'ancho'     => 'completo',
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
		'ancho'     => 'tema' === $atts['ancho'] ? 'tema' : 'completo',
		'escudo'    => MCUP_URL . 'assets/escudo.svg',
		'portada'   => array( MCUP_URL . 'assets/portada.jpg?v=' . MCUP_VERSION, MCUP_URL . 'assets/portada-movil.jpg?v=' . MCUP_VERSION ),
		'registro'  => get_option( 'mcup_registro_url', '' ),
		'intranet'  => get_option( 'mcup_intranet_page_url', '' ),
		'inscripcion' => mcup_insc_abiertas() ? get_option( 'mcup_insc_page_url', '' ) : '',
		'pago'      => mcup_pago_page_url(),
		'cierre'    => mcup_insc_cierre_txt(),
		'plantilla' => function_exists( 'mcup_tpl_activa' ) && is_singular() && mcup_tpl_activa(),
		'base'      => trailingslashit( dirname( (string) get_option( 'mcup_source', MCUP_DEFAULT_SOURCE ) ) ),
	);
	$json = wp_json_encode( array( 'datos' => $data, 'config' => $config ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE );
	return '<div class="mcup" data-mcup><script type="application/json" class="mcup-json">' . $json . '</script><noscript>Activa JavaScript para ver la Mineros Summer Cup 2027.</noscript></div>';
}
add_shortcode( 'mineros_cup', 'mcup_shortcode' );

/* ---------- Ajustes en el administrador ---------- */
function mcup_admin_menu() {
	add_submenu_page( 'mcup', 'Ajustes', 'Ajustes', 'manage_options', 'mineros-cup', 'mcup_settings_page' );
}
add_action( 'admin_menu', 'mcup_admin_menu', 20 );

function mcup_register_settings() {
	register_setting( 'mcup', 'mcup_source', array( 'type' => 'string', 'sanitize_callback' => 'esc_url_raw', 'default' => MCUP_DEFAULT_SOURCE ) );
	register_setting( 'mcup', 'mcup_cache', array( 'type' => 'integer', 'sanitize_callback' => 'absint', 'default' => 5 ) );
	register_setting( 'mcup', 'mcup_fuente', array( 'type' => 'string', 'sanitize_callback' => 'sanitize_key', 'default' => 'wordpress' ) );
	register_setting( 'mcup', 'mcup_registro_url', array( 'type' => 'string', 'sanitize_callback' => 'esc_url_raw', 'default' => '' ) );
	register_setting( 'mcup', 'mcup_intranet_page_url', array( 'type' => 'string', 'sanitize_callback' => 'esc_url_raw', 'default' => '' ) );
	register_setting( 'mcup', 'mcup_insc_page_url', array( 'type' => 'string', 'sanitize_callback' => 'esc_url_raw', 'default' => '' ) );
	register_setting( 'mcup', 'mcup_insc_abiertas', array( 'type' => 'string', 'sanitize_callback' => 'sanitize_key', 'default' => 'si' ) );
	register_setting( 'mcup', 'mcup_insc_cierre', array( 'type' => 'string', 'sanitize_callback' => 'sanitize_text_field', 'default' => '' ) );
	register_setting( 'mcup', 'mcup_insc_hasta', array( 'type' => 'string', 'sanitize_callback' => 'sanitize_text_field', 'default' => MCUP_INSC_HASTA ) );
	register_setting( 'mcup', 'mcup_nomina_hasta', array( 'type' => 'string', 'sanitize_callback' => 'sanitize_text_field', 'default' => MCUP_NOMINA_HASTA ) );
	register_setting( 'mcup', 'mcup_cupos_modo', array( 'type' => 'string', 'sanitize_callback' => 'sanitize_key', 'default' => 'espera' ) );
	register_setting( 'mcup', 'mcup_diseno', array( 'type' => 'string', 'sanitize_callback' => 'sanitize_key', 'default' => 'completa' ) );
	register_setting( 'mcup', 'mcup_ciudad', array( 'type' => 'string', 'sanitize_callback' => 'sanitize_text_field', 'default' => 'Coronel, Región del Biobío' ) );
	foreach ( array( 'mcup_c_correo', 'mcup_c_instagram', 'mcup_c_whatsapp' ) as $o ) {
		register_setting( 'mcup', $o, array( 'type' => 'string', 'sanitize_callback' => 'sanitize_text_field', 'default' => '' ) );
	}
}
add_action( 'admin_init', 'mcup_register_settings' );

function mcup_flush_cache() {
	delete_transient( 'mcup_datos' );
}
add_action( 'update_option_mcup_source', 'mcup_flush_cache' );
add_action( 'update_option_mcup_cache', 'mcup_flush_cache' );
foreach ( array( 'mcup_insc_hasta', 'mcup_insc_cierre', 'mcup_insc_abiertas', 'mcup_insc_page_url', 'mcup_fuente', 'mcup_c_correo', 'mcup_c_instagram', 'mcup_c_whatsapp', 'mcup_ciudad' ) as $mcup_o ) {
	add_action( 'update_option_' . $mcup_o, 'mcup_flush_cache' );
}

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
		<h1>Mineros Summer Cup</h1>
		<p>Shortcodes (en Elementor, usa el widget <strong>Shortcode</strong>):</p>
		<ul style="list-style:disc;margin-left:20px">
			<li><code>[mineros_cup]</code>: sitio público del torneo.</li>
			<li><code>[mineros_cup_inscripcion]</code>: inscripción en línea de escuelas (equipos, jugadores, adultos y documentos).</li>
			<li><code>[mineros_cup_pago]</code>: pago de inscripción (cuota, cómo pagar y envío del comprobante).</li>
			<li><code>[mineros_cup_consulta]</code>: formulario de consultas de los equipos (se responden en la intranet).</li>
			<li><code>[mineros_cup_registro]</code>: formulario para pedir acceso a la intranet (organización y staff).</li>
			<li><code>[mineros_cup_intranet]</code>: entrada a la intranet (pide iniciar sesión).</li>
		</ul>
		<p>Partes sueltas: <code>[mineros_cup secciones="cabecera"]</code> (solo la cuenta regresiva), <code>[mineros_cup secciones="fixture,resultados"]</code>, <code>[mineros_cup secciones="avisos"]</code>. Secciones disponibles: <code><?php echo esc_html( MCUP_SECTIONS ); ?></code>.</p>
		<form method="post" action="options.php">
			<?php settings_fields( 'mcup' ); ?>
			<table class="form-table" role="presentation">
				<tr><th scope="row"><label for="mcup_fuente">Datos del sitio público</label></th>
				<td><select id="mcup_fuente" name="mcup_fuente"><option value="wordpress"<?php selected( get_option( 'mcup_fuente', 'wordpress' ), 'wordpress' ); ?>>Intranet de este WordPress (recomendado)</option><option value="github"<?php selected( get_option( 'mcup_fuente', 'wordpress' ), 'github' ); ?>>Archivo datos.json externo</option></select></td></tr>
				<tr><th scope="row"><label for="mcup_diseno">Diseño de las páginas del torneo</label></th>
				<td><select id="mcup_diseno" name="mcup_diseno"><option value="completa"<?php selected( get_option( 'mcup_diseno', 'completa' ), 'completa' ); ?>>Pantalla completa (recomendado)</option><option value="tema"<?php selected( get_option( 'mcup_diseno', 'completa' ), 'tema' ); ?>>Dentro del diseño del tema</option></select><p class="description">Pantalla completa usa todo el ancho, con la barra del torneo arriba. También puedes elegir la plantilla “Mineros Summer Cup – pantalla completa” en cualquier página (Atributos de página &gt; Plantilla).</p></td></tr>
				<tr><th scope="row"><label for="mcup_insc_abiertas">Inscripciones de escuelas</label></th>
				<td><select id="mcup_insc_abiertas" name="mcup_insc_abiertas"><option value="si"<?php selected( get_option( 'mcup_insc_abiertas', 'si' ), 'si' ); ?>>Abiertas</option><option value="no"<?php selected( get_option( 'mcup_insc_abiertas', 'si' ), 'no' ); ?>>Cerradas</option></select>
				<p><label for="mcup_insc_hasta">Último día para inscribirse</label><br><input type="date" id="mcup_insc_hasta" name="mcup_insc_hasta" value="<?php echo esc_attr( mcup_insc_hasta() ); ?>"> <span class="description">Después de ese día el formulario se cierra solo.</span></p>
				<p><label for="mcup_nomina_hasta">Último día para cambiar nóminas</label><br><input type="date" id="mcup_nomina_hasta" name="mcup_nomina_hasta" value="<?php echo esc_attr( mcup_nomina_hasta() ); ?>"> <span class="description">Hasta ese día cada escuela edita sus jugadores y adultos en la intranet. Después solo la organización.</span></p>
				<p><label for="mcup_insc_cierre">Texto del plazo (opcional)</label><br><input class="regular-text" id="mcup_insc_cierre" name="mcup_insc_cierre" placeholder="<?php echo esc_attr( 'hasta el ' . mcup_fecha_txt( mcup_insc_hasta() ) ); ?>" value="<?php echo esc_attr( get_option( 'mcup_insc_cierre', '' ) ); ?>"> <span class="description">Si lo dejas vacío se arma con la fecha de arriba.</span></p></td></tr>
				<tr><th scope="row"><label for="mcup_cupos_modo">Cupos por categoría</label></th>
				<td><select id="mcup_cupos_modo" name="mcup_cupos_modo"><?php foreach ( array( 'espera' => 'Por orden de inscripción; al llenarse, lista de espera', 'cerrar' => 'Por orden de inscripción; al llenarse, se cierra la categoría', 'libre' => 'Sin tope: la organización elige después' ) as $k => $l ) : ?><option value="<?php echo esc_attr( $k ); ?>"<?php selected( mcup_cupos_modo(), $k ); ?>><?php echo esc_html( $l ); ?></option><?php endforeach; ?></select><p class="description">El cupo de cada categoría es "Equipos planificados" en la configuración de la intranet (hoy 6 en Sub 15 y Sub 17).</p></td></tr>
				<tr><th scope="row"><label for="mcup_insc_page_url">Página de inscripción</label></th>
				<td><input type="url" class="large-text" id="mcup_insc_page_url" name="mcup_insc_page_url" value="<?php echo esc_attr( get_option( 'mcup_insc_page_url', '' ) ); ?>"><p class="description">Donde está [mineros_cup_inscripcion]. A ella lleva el botón “Inscribe a tu escuela”.</p></td></tr>
				<?php mcup_pago_ajustes_html(); ?>
				<tr><th scope="row"><label for="mcup_registro_url">Página de registro</label></th>
				<td><input type="url" class="large-text" id="mcup_registro_url" name="mcup_registro_url" placeholder="https://www.lotaschwager.cl/registro-mineros-cup/" value="<?php echo esc_attr( get_option( 'mcup_registro_url', '' ) ); ?>"></td></tr>
				<tr><th scope="row"><label for="mcup_intranet_page_url">Página de la intranet</label></th>
				<td><input type="url" class="large-text" id="mcup_intranet_page_url" name="mcup_intranet_page_url" placeholder="https://www.lotaschwager.cl/intranetmineroscup/" value="<?php echo esc_attr( get_option( 'mcup_intranet_page_url', '' ) ); ?>"><p class="description">Donde pusiste [mineros_cup_intranet]. Al iniciar sesión, las cuentas del torneo llegan aquí.</p></td></tr>
				<tr><th scope="row"><label for="mcup_ciudad">Ciudad de la sede</label></th>
				<td><input class="regular-text" id="mcup_ciudad" name="mcup_ciudad" value="<?php echo esc_attr( get_option( 'mcup_ciudad', 'Coronel, Región del Biobío' ) ); ?>"></td></tr>
				<tr><th scope="row"><label for="mcup_c_whatsapp">WhatsApp público</label></th>
				<td><input class="regular-text" id="mcup_c_whatsapp" name="mcup_c_whatsapp" placeholder="+56 9 …" value="<?php echo esc_attr( get_option( 'mcup_c_whatsapp', '' ) ); ?>"></td></tr>
				<tr><th scope="row"><label for="mcup_c_instagram">Instagram público</label></th>
				<td><input class="regular-text" id="mcup_c_instagram" name="mcup_c_instagram" placeholder="@usuario" value="<?php echo esc_attr( get_option( 'mcup_c_instagram', '' ) ); ?>"></td></tr>
				<tr><th scope="row"><label for="mcup_c_correo">Correo público</label></th>
				<td><input type="email" class="regular-text" id="mcup_c_correo" name="mcup_c_correo" value="<?php echo esc_attr( get_option( 'mcup_c_correo', '' ) ); ?>"><p class="description">Se muestra en el sitio y recibe los avisos de inscripciones, consultas y comprobantes. Las respuestas de las escuelas también llegan aquí.</p></td></tr>
				<tr><th scope="row"><label for="mcup_source">datos.json externo (opcional)</label></th>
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
	array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=mineros-cup' ) ) . '">Ajustes</a>' );
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( MCUP_DIR . 'mineroscup.php' ), 'mcup_action_links' );
