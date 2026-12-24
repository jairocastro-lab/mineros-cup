<?php
/**
 * Inscripción en línea de escuelas: [mineros_cup_inscripcion].
 * La escuela completa en un solo flujo sus datos, equipos por categoría, jugadores,
 * adultos responsables (máx. 3 por equipo) y documentos. Todo queda "Inscrita" para
 * que la organización lo revise en la intranet, y se crea la cuenta del delegado
 * como "Pendiente" en Mineros Summer Cup > Accesos.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'MCUP_MAX_ADULTOS', 3 );
define( 'MCUP_INSC_MAX_MB', 10 );

/** Documentos de la escuela que se pueden adjuntar al inscribirse (mismas claves que "Registro de equipos" de la intranet). */
function mcup_insc_docs() {
	return array(
		'autoriz' => array( 'Autorizaciones de apoderados firmadas', 'Un PDF con todas las autorizaciones, o fotos legibles.' ),
		'medica'  => array( 'Fichas médicas o seguro escolar', 'Certificado o ficha de cada jugador.' ),
		'fotos'   => array( 'Fotos para credenciales', 'Puede ser un PDF o una imagen con las fotos y nombres.' ),
		'pago'    => array( 'Comprobante de pago', 'Solo si ya pagaste la inscripción.' ),
	);
}

/** Cuántos equipos ya ocupan cupo en cada categoría (sin escuelas retiradas ni equipos en lista de espera). */
function mcup_cupos_usados() {
	$ret = array();
	foreach ( mcup_all( 'escuelas' ) as $e ) {
		if ( 'Retirada' === ( $e['estado'] ?? '' ) ) {
			$ret[ $e['id'] ] = true;
		}
	}
	$n = array();
	foreach ( mcup_all( 'equipos' ) as $q ) {
		if ( empty( $q['espera'] ) && empty( $ret[ $q['escuela'] ?? '' ] ) ) {
			$c       = (string) ( $q['cat'] ?? '' );
			$n[ $c ] = ( $n[ $c ] ?? 0 ) + 1;
		}
	}
	return $n;
}

/** espera: los que llegan con la categoría llena quedan en lista de espera; cerrar: no se puede marcar; libre: sin tope. */
function mcup_cupos_modo() {
	$m = (string) get_option( 'mcup_cupos_modo', 'espera' );
	return in_array( $m, array( 'espera', 'cerrar', 'libre' ), true ) ? $m : 'espera';
}

function mcup_insc_roles_adulto() {
	return array( 'Entrenador o DT', 'Ayudante técnico', 'Delegado', 'Preparador físico', 'Kinesiólogo o paramédico' );
}

/* Plazos confirmados por el club (22-dic): inscripciones hasta el 8 de enero y cambios de nómina hasta el 12. */
define( 'MCUP_INSC_HASTA', '2027-01-08' );
define( 'MCUP_NOMINA_HASTA', '2027-01-12' );

function mcup_hoy() {
	return wp_date( 'Y-m-d' );
}

function mcup_insc_hasta() {
	$d = (string) get_option( 'mcup_insc_hasta', MCUP_INSC_HASTA );
	return preg_match( '/^\d{4}-\d{2}-\d{2}$/', $d ) ? $d : '';
}

function mcup_nomina_hasta() {
	$d = (string) get_option( 'mcup_nomina_hasta', MCUP_NOMINA_HASTA );
	return preg_match( '/^\d{4}-\d{2}-\d{2}$/', $d ) ? $d : '';
}

/** "viernes 8 de enero" */
function mcup_fecha_txt( $ymd ) {
	if ( ! $ymd ) {
		return '';
	}
	$dias  = array( 'domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado' );
	$meses = array( 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre' );
	$t     = strtotime( $ymd . ' 12:00:00' );
	return $dias[ (int) gmdate( 'w', $t ) ] . ' ' . (int) gmdate( 'j', $t ) . ' de ' . $meses[ (int) gmdate( 'n', $t ) - 1 ];
}

/** Abiertas si el club no las cerró a mano y no pasó la fecha de cierre (el día de cierre cuenta completo). */
function mcup_insc_abiertas() {
	$h = mcup_insc_hasta();
	return 'no' !== get_option( 'mcup_insc_abiertas', 'si' ) && ( ! $h || mcup_hoy() <= $h );
}

/** ¿La escuela todavía puede cambiar su nómina (equipos, jugadores y adultos)? */
function mcup_nomina_abierta() {
	$h = mcup_nomina_hasta();
	return ! $h || mcup_hoy() <= $h;
}

function mcup_insc_cierre_txt() {
	$txt = (string) get_option( 'mcup_insc_cierre', '' );
	return '' !== $txt ? $txt : ( mcup_insc_hasta() ? 'hasta el ' . mcup_fecha_txt( mcup_insc_hasta() ) : '' );
}

/**
 * Regla de edad. Sub N: nacidos desde anoDesde (y hasta anoHasta si la categoría lo tiene, p. ej. Sub 9 = 2018-2019).
 * Las niñas pueden tener hasta "toleranciaNinas" años más (confirmado: 1 año).
 * Devuelve '' si cumple o el motivo si no.
 */
function mcup_edad_error( $nac, $nina, $cat, $cfg = null ) {
	$cfg   = $cfg ? $cfg : mcup_get( 'config', 'torneo' );
	$y     = (int) substr( (string) $nac, 0, 4 );
	$desde = (int) ( $cat['anoDesde'] ?? 0 );
	$hasta = (int) ( $cat['anoHasta'] ?? 0 );
	$tol   = $nina ? (int) ( $cfg['toleranciaNinas'] ?? 0 ) : 0;
	$rango = $hasta ? 'nacidos entre ' . $desde . ' y ' . $hasta : 'nacidos en ' . $desde . ' o después';
	if ( ! $y ) {
		return '';
	}
	if ( $desde && $y < $desde - $tol ) {
		return 'nació en ' . $y . ' y ' . ( $cat['nombre'] ?? 'la categoría' ) . ' es para ' . $rango . ( $tol ? ' (niñas desde ' . ( $desde - $tol ) . ')' : ( (int) ( $cfg['toleranciaNinas'] ?? 0 ) && $y === $desde - 1 ? '; si es niña, márcalo' : '' ) ) . '.';
	}
	if ( $hasta && $y > $hasta ) {
		return 'nació en ' . $y . ' y ' . ( $cat['nombre'] ?? 'la categoría' ) . ' es para ' . $rango . '.';
	}
	return '';
}

/** RUT de jugadores ya inscritos en cualquier equipo: rut => [equipo, nombre]. */
function mcup_ruts_inscritos( $excepto_id = '' ) {
	$out = array();
	foreach ( mcup_all( 'jugadores' ) as $j ) {
		if ( $excepto_id && $j['id'] === $excepto_id ) {
			continue;
		}
		$k = strtoupper( preg_replace( '/[^0-9kK]/', '', (string) ( $j['rut'] ?? '' ) ) );
		if ( $k ) {
			$out[ $k ] = array( $j['equipo'] ?? '', $j['nombre'] ?? '' );
		}
	}
	return $out;
}

/** Configuración que necesita el formulario (sin datos privados). */
function mcup_insc_config() {
	$cfg  = mcup_get( 'config', 'torneo' );
	$cats = array();
	$usados = mcup_cupos_usados();
	foreach ( (array) ( $cfg['cats'] ?? array() ) as $c ) {
		$cats[] = array(
			'id'       => $c['id'],
			'nombre'   => $c['nombre'] ?? $c['id'],
			'anoDesde' => (int) ( $c['anoDesde'] ?? 0 ),
			'sistema'  => $c['sistema'] ?? '',
			'max'      => (int) ( $c['inscMax'] ?? 0 ),
			'anoHasta' => (int) ( $c['anoHasta'] ?? 0 ),
			'cupos'    => 'libre' === mcup_cupos_modo() ? 0 : (int) ( $c['equiposPlan'] ?? 0 ),
			'usados'   => (int) ( $usados[ $c['id'] ] ?? 0 ),
		);
	}
	$bases = array();
	$pub   = mcup_get_data();
	foreach ( (array) ( $pub['bases'] ?? array() ) as $b ) {
		$bases[] = array( 'titulo' => $b['titulo'] ?? 'Documento', 'url' => $b['archivo'] ?? '' );
	}
	$docs = array();
	foreach ( mcup_insc_docs() as $k => $d ) {
		$docs[] = array( 'k' => $k, 'l' => $d[0], 'h' => $d[1] );
	}
	return array(
		'rest'      => esc_url_raw( rest_url( 'mcup/v1/inscripcion' ) ),
		'wpnonce'   => wp_create_nonce( 'wp_rest' ),
		'nonce'     => wp_create_nonce( 'mcup_insc' ),
		'torneo'    => $cfg['nombre'] ?? 'Mineros Summer Cup 2027',
		'sede'      => $cfg['sede'] ?? '',
		'dias'      => array_values( (array) ( $cfg['dias'] ?? array() ) ),
		'cats'      => $cats,
		'cuposModo' => mcup_cupos_modo(),
		'maxAdult'  => MCUP_MAX_ADULTOS,
		'maxMB'     => MCUP_INSC_MAX_MB,
		'roles'     => mcup_insc_roles_adulto(),
		'docs'      => $docs,
		'bases'     => $bases,
		'abiertas'  => mcup_insc_abiertas(),
		'cierre'    => mcup_insc_cierre_txt(),
		'nomina'    => mcup_nomina_hasta() ? mcup_fecha_txt( mcup_nomina_hasta() ) : '',
		'cuota'     => (int) ( $cfg['cuota'] ?? 0 ),
		'pago'      => function_exists( 'mcup_pago_page_url' ) ? mcup_pago_page_url() : '',
		'tolNinas'  => (int) ( $cfg['toleranciaNinas'] ?? 0 ),
		'intranet'  => get_option( 'mcup_intranet_page_url', '' ),
		'sitio'     => get_option( 'mcup_page_id' ) ? get_permalink( get_option( 'mcup_page_id' ) ) : home_url( '/' ),
		'contacto'  => array(
			'correo'   => get_option( 'mcup_c_correo', '' ),
			'whatsapp' => get_option( 'mcup_c_whatsapp', '' ),
		),
		'escudo'    => MCUP_URL . 'assets/escudo-claro.svg',
	);
}

function mcup_insc_shortcode() {
	wp_enqueue_style( 'mcup' );
	wp_enqueue_script( 'mcup-insc', MCUP_URL . 'assets/inscripcion.js', array(), MCUP_VERSION, true );
	$json = wp_json_encode( mcup_insc_config(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE );
	return '<div class="mcup mcup-insc" data-mcup-insc><script type="application/json" class="mcup-insc-json">' . $json . '</script><noscript><p>Activa JavaScript para inscribir a tu escuela.</p></noscript><p class="mi-loading">Cargando el formulario de inscripción…</p></div>';
}
add_shortcode( 'mineros_cup_inscripcion', 'mcup_insc_shortcode' );

/* ---------- API pública de inscripción ---------- */
function mcup_insc_routes() {
	register_rest_route( 'mcup/v1', '/inscripcion/archivo', array( 'methods' => 'POST', 'callback' => 'mcup_insc_archivo', 'permission_callback' => '__return_true' ) );
	register_rest_route( 'mcup/v1', '/inscripcion', array( 'methods' => 'POST', 'callback' => 'mcup_insc_enviar', 'permission_callback' => '__return_true' ) );
}
add_action( 'rest_api_init', 'mcup_insc_routes' );

function mcup_insc_ip_key( $tipo ) {
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	return 'mcup_' . $tipo . '_' . md5( $ip );
}

/** Comprueba nonce, que estén abiertas y el límite por conexión. */
function mcup_insc_guardia( WP_REST_Request $req, $tipo, $limite ) {
	if ( ! wp_verify_nonce( (string) $req->get_param( 'nonce' ), 'mcup_insc' ) ) {
		return new WP_Error( 'mcup_expirado', 'La página estuvo abierta mucho tiempo. Recárgala: lo que escribiste queda guardado en este equipo.', array( 'status' => 403 ) );
	}
	if ( ! mcup_insc_abiertas() ) {
		return new WP_Error( 'mcup_cerrado', 'Las inscripciones están cerradas.', array( 'status' => 403 ) );
	}
	$k = mcup_insc_ip_key( $tipo );
	$n = (int) get_transient( $k );
	if ( $n >= $limite ) {
		return new WP_Error( 'mcup_limite', 'Demasiados intentos desde esta conexión. Espera una hora e inténtalo de nuevo.', array( 'status' => 429 ) );
	}
	set_transient( $k, $n + 1, HOUR_IN_SECONDS );
	return true;
}

function mcup_insc_token_hash( $token ) {
	$token = preg_replace( '/[^A-Za-z0-9]/', '', (string) $token );
	return strlen( $token ) >= 20 ? wp_hash( 'mcup_insc_' . $token ) : '';
}

/** Sube un archivo del formulario. Queda privado y asociado al borrador hasta que se envía la inscripción. */
function mcup_insc_archivo( WP_REST_Request $req ) {
	$g = mcup_insc_guardia( $req, 'insc_up', 80 );
	if ( is_wp_error( $g ) ) {
		return $g;
	}
	$hash = mcup_insc_token_hash( $req->get_param( 'token' ) );
	if ( ! $hash ) {
		return new WP_Error( 'mcup_bad', 'Falta el identificador del borrador. Recarga la página.', array( 'status' => 400 ) );
	}
	$files = $req->get_file_params();
	if ( empty( $files['file'] ) || ! empty( $files['file']['error'] ) ) {
		return new WP_Error( 'mcup_bad', 'No llegó el archivo. Puede ser muy pesado: usa uno de hasta ' . MCUP_INSC_MAX_MB . ' MB.', array( 'status' => 400 ) );
	}
	$g = mcup_insc_guardar_archivo( $files['file'], array( 'borrador' => $hash ) );
	if ( is_wp_error( $g ) ) {
		return $g;
	}
	mcup_insc_limpiar_borradores();
	return $g;
}

/** Valida y guarda en la carpeta privada un PDF o imagen subido. Devuelve id y nombre, o un error. */
function mcup_insc_guardar_archivo( $f, $extra = array() ) {
	$ok  = array( 'pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp' );
	$ext = strtolower( pathinfo( $f['name'], PATHINFO_EXTENSION ) );
	$chk = wp_check_filetype_and_ext( $f['tmp_name'], $f['name'], $ok );
	if ( $f['size'] > MCUP_INSC_MAX_MB * 1024 * 1024 || ! isset( $ok[ $ext ] ) || ( $chk['ext'] && $chk['ext'] !== $ext && ! ( in_array( $chk['ext'], array( 'jpg', 'jpeg' ), true ) && in_array( $ext, array( 'jpg', 'jpeg' ), true ) ) ) ) {
		return new WP_Error( 'mcup_bad', 'Usa un PDF o una imagen (JPG, PNG o WEBP) de hasta ' . MCUP_INSC_MAX_MB . ' MB.', array( 'status' => 400 ) );
	}
	$dir = mcup_private_dir();
	if ( ! file_exists( $dir ) ) {
		mcup_install_db();
	}
	$fid  = strtolower( wp_generate_password( 20, false ) );
	$file = $fid . '.' . $ext;
	if ( ! move_uploaded_file( $f['tmp_name'], $dir . '/' . $file ) && ! rename( $f['tmp_name'], $dir . '/' . $file ) ) {
		return new WP_Error( 'mcup_bad', 'No se pudo guardar el archivo.', array( 'status' => 500 ) );
	}
	update_option( 'mcup_file_' . $fid, array( 'file' => $file, 'name' => sanitize_file_name( $f['name'] ), 'type' => $ok[ $ext ], 'by' => get_current_user_id(), 'at' => time() ) + $extra, false );
	return array( 'id' => $fid, 'name' => sanitize_file_name( $f['name'] ) );
}

/** Borra archivos de borradores que nunca se enviaron (más de 3 días). */
function mcup_insc_limpiar_borradores() {
	if ( get_transient( 'mcup_limpieza' ) ) {
		return;
	}
	set_transient( 'mcup_limpieza', 1, 6 * HOUR_IN_SECONDS );
	global $wpdb;
	$rows = $wpdb->get_col( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE 'mcup\\_file\\_%'" ); // phpcs:ignore
	foreach ( $rows as $name ) {
		$m = get_option( $name );
		if ( is_array( $m ) && ! empty( $m['borrador'] ) && ( $m['at'] ?? 0 ) < time() - 3 * DAY_IN_SECONDS ) {
			@unlink( mcup_private_dir() . '/' . basename( $m['file'] ) ); // phpcs:ignore
			delete_option( $name );
		}
	}
}

/** Devuelve el archivo si pertenece a este borrador, para dejarlo definitivo. */
function mcup_insc_tomar_archivo( $fid, $hash ) {
	$fid  = sanitize_key( (string) $fid );
	$meta = $fid ? get_option( 'mcup_file_' . $fid ) : null;
	if ( ! is_array( $meta ) || empty( $meta['borrador'] ) || ! hash_equals( $meta['borrador'], $hash ) ) {
		return null;
	}
	return array( 'asset' => $fid, 'archivo' => $meta['name'] );
}

function mcup_insc_fijar_archivo( $fid, $user_id ) {
	$meta = get_option( 'mcup_file_' . $fid );
	if ( is_array( $meta ) ) {
		unset( $meta['borrador'] );
		$meta['by'] = (int) $user_id;
		update_option( 'mcup_file_' . $fid, $meta, false );
	}
}

/** Valida un RUT chileno (módulo 11). */
function mcup_rut_ok( $rut ) {
	$r = strtoupper( preg_replace( '/[^0-9kK]/', '', (string) $rut ) );
	if ( strlen( $r ) < 2 ) {
		return false;
	}
	$dv  = substr( $r, -1 );
	$num = substr( $r, 0, -1 );
	if ( ! ctype_digit( $num ) ) {
		return false;
	}
	$s = 0;
	$m = 2;
	for ( $i = strlen( $num ) - 1; $i >= 0; $i-- ) {
		$s += (int) $num[ $i ] * $m;
		$m  = 7 === $m ? 2 : $m + 1;
	}
	$e = 11 - ( $s % 11 );
	$e = 11 === $e ? '0' : ( 10 === $e ? 'K' : (string) $e );
	return $e === $dv;
}

function mcup_rut_fmt( $rut ) {
	$r = strtoupper( preg_replace( '/[^0-9kK]/', '', (string) $rut ) );
	if ( strlen( $r ) < 2 ) {
		return $r;
	}
	return number_format( (int) substr( $r, 0, -1 ), 0, ',', '.' ) . '-' . substr( $r, -1 );
}

function mcup_insc_norm( $s ) {
	$s = remove_accents( strtolower( trim( (string) $s ) ) );
	return preg_replace( '/[^a-z0-9]+/', ' ', $s );
}

/** Recibe la inscripción completa. */
function mcup_insc_enviar( WP_REST_Request $req ) {
	$g = mcup_insc_guardia( $req, 'insc_send', 6 );
	if ( is_wp_error( $g ) ) {
		return $g;
	}
	if ( '' !== (string) $req->get_param( 'web' ) ) {
		return new WP_Error( 'mcup_bad', 'No se pudo enviar.', array( 'status' => 400 ) );
	}
	$hash = mcup_insc_token_hash( $req->get_param( 'token' ) );
	$d    = $req->get_param( 'datos' );
	if ( is_string( $d ) ) {
		$d = json_decode( $d, true );
	}
	if ( ! $hash || ! is_array( $d ) ) {
		return new WP_Error( 'mcup_bad', 'Datos no válidos. Recarga la página e inténtalo de nuevo.', array( 'status' => 400 ) );
	}
	$t   = function ( $v, $max = 160 ) {
		return mb_substr( sanitize_text_field( (string) $v ), 0, $max );
	};
	$err = array();

	/* Escuela y contactos */
	$e     = (array) ( $d['escuela'] ?? array() );
	$c     = (array) ( $d['contacto'] ?? array() );
	$c2    = (array) ( $d['contacto2'] ?? array() );
	$nom   = $t( $e['nombre'] ?? '' );
	$correo = sanitize_email( (string) ( $c['email'] ?? '' ) );
	if ( '' === $nom ) {
		$err[] = 'Falta el nombre de la escuela.';
	}
	if ( '' === $t( $e['comuna'] ?? '' ) ) {
		$err[] = 'Falta la comuna de la escuela.';
	}
	if ( '' === $t( $c['nombre'] ?? '' ) || '' === $t( $c['telefono'] ?? '' ) ) {
		$err[] = 'Falta el nombre o el teléfono del encargado.';
	}
	if ( ! is_email( $correo ) ) {
		$err[] = 'El correo del encargado no es válido.';
	}
	if ( ! empty( $c['rut'] ) && ! mcup_rut_ok( $c['rut'] ) ) {
		$err[] = 'El RUT del encargado no es válido.';
	}
	foreach ( mcup_all( 'escuelas' ) as $x ) {
		if ( 'Retirada' !== ( $x['estado'] ?? '' ) && mcup_insc_norm( $x['nombre'] ?? '' ) === mcup_insc_norm( $nom ) && '' !== $nom ) {
			$err[] = 'Ya hay una escuela inscrita con el nombre "' . $nom . '". Si eres su encargado, ingresa a la intranet o escribe a la organización.';
		}
	}

	/* Equipos */
	$cfg   = mcup_get( 'config', 'torneo' );
	$cats  = array();
	foreach ( (array) ( $cfg['cats'] ?? array() ) as $cc ) {
		$cats[ $cc['id'] ] = $cc;
	}
	$equipos   = array();
	$ruts      = array();
	$inscritos = mcup_ruts_inscritos();
	$usados_cat = mcup_cupos_usados();
	foreach ( (array) ( $d['equipos'] ?? array() ) as $q ) {
		$cid = sanitize_key( $q['cat'] ?? '' );
		if ( ! isset( $cats[ $cid ] ) ) {
			continue;
		}
		if ( isset( $equipos[ $cid ] ) ) {
			$err[] = 'Solo se puede inscribir un equipo por categoría.';
			continue;
		}
		$cn      = $cats[ $cid ]['nombre'] ?? $cid;
		$max     = (int) ( $cats[ $cid ]['inscMax'] ?? 0 );
		$cupo    = 'libre' === mcup_cupos_modo() ? 0 : (int) ( $cats[ $cid ]['equiposPlan'] ?? 0 );
		$lleno   = $cupo && (int) ( $usados_cat[ $cid ] ?? 0 ) >= $cupo;
		if ( $lleno && 'cerrar' === mcup_cupos_modo() ) {
			$err[] = $cn . ': los ' . $cupo . ' cupos ya están completos. Desmarca esa categoría.';
		}
		$adultos = array();
		foreach ( array_slice( (array) ( $q['adultos'] ?? array() ), 0, 50 ) as $a ) {
			if ( '' === $t( $a['nombre'] ?? '' ) ) {
				continue;
			}
			if ( empty( $a['rut'] ) || ! mcup_rut_ok( $a['rut'] ) ) {
				$err[] = $cn . ': el RUT de ' . $t( $a['nombre'] ) . ' no es válido.';
			}
			$cert = null;
			if ( ! empty( $a['cert'] ) ) {
				$cert = mcup_insc_tomar_archivo( $a['cert'], $hash );
			}
			if ( ! $cert ) {
				$err[] = $cn . ': falta el certificado de inhabilidades de ' . $t( $a['nombre'] ) . ' (es obligatorio).';
			}
			$adultos[] = array(
				'nombre'   => $t( $a['nombre'] ),
				'rut'      => mcup_rut_fmt( $a['rut'] ?? '' ),
				'rol'      => in_array( $a['rol'] ?? '', mcup_insc_roles_adulto(), true ) ? $a['rol'] : 'Entrenador o DT',
				'telefono' => $t( $a['telefono'] ?? '', 40 ),
				'email'    => sanitize_email( (string) ( $a['email'] ?? '' ) ),
				'cert'     => $cert ? array_merge( $cert, array( 'estado' => 'Recibido', 'fecha' => current_time( 'Y-m-d' ) ) ) : array( 'estado' => 'Falta' ),
			);
		}
		if ( ! $adultos ) {
			$err[] = $cn . ': registra al menos un adulto responsable.';
		}
		if ( count( $adultos ) > MCUP_MAX_ADULTOS ) {
			$err[] = $cn . ': máximo ' . MCUP_MAX_ADULTOS . ' adultos por equipo.';
		}
		$jug = array();
		foreach ( array_slice( (array) ( $q['jugadores'] ?? array() ), 0, 60 ) as $j ) {
			if ( '' === $t( $j['nombre'] ?? '' ) ) {
				continue;
			}
			$jn  = $t( $j['nombre'] );
			$nac = preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) ( $j['nac'] ?? '' ) ) ? $j['nac'] : '';
			if ( empty( $j['rut'] ) || ! mcup_rut_ok( $j['rut'] ) ) {
				$err[] = $cn . ': el RUT de ' . $jn . ' no es válido.';
			}
			if ( ! $nac ) {
				$err[] = $cn . ': falta la fecha de nacimiento de ' . $jn . '.';
			} else {
				$edad = mcup_edad_error( $nac, ! empty( $j['nina'] ), $cats[ $cid ], $cfg );
				if ( $edad ) {
					$err[] = $cn . ': ' . $jn . ' ' . $edad;
				}
			}
			$rk = mcup_rut_fmt( $j['rut'] ?? '' );
			$rl = strtoupper( preg_replace( '/[^0-9kK]/', '', $rk ) );
			if ( $rk && isset( $ruts[ $rk ] ) ) {
				$err[] = 'El RUT ' . $rk . ' (' . $jn . ') aparece en dos categorías. Cada jugador puede estar en un solo equipo.';
			} elseif ( $rl && isset( $inscritos[ $rl ] ) ) {
				$err[] = 'El RUT ' . $rk . ' (' . $jn . ') ya está inscrito en otro equipo del torneo. Si es un error, escribe a la organización.';
			}
			$ruts[ $rk ] = 1;
			$jug[]       = array(
				'nombre'    => $jn,
				'rut'       => $rk,
				'nac'       => $nac,
				'numero'    => '' === (string) ( $j['numero'] ?? '' ) ? '' : absint( $j['numero'] ),
				'apoderado' => $t( $j['apoderado'] ?? '' ),
				'telefono'  => $t( $j['telefono'] ?? '', 40 ),
				'emailApod' => sanitize_email( (string) ( $j['emailApod'] ?? '' ) ),
				'nina'      => ! empty( $j['nina'] ),
			);
		}
		if ( $max && count( $jug ) > $max ) {
			$err[] = $cn . ': ' . count( $jug ) . ' jugadores; el máximo es ' . $max . '.';
		}
		$equipos[ $cid ] = array(
			'cat'       => $cid,
			'nombre'    => $t( $q['nombre'] ?? '' ),
			'camiseta'  => $t( $q['camiseta'] ?? '', 80 ),
			'adultos'   => $adultos,
			'jugadores' => $jug,
			'espera'    => $lleno && 'espera' === mcup_cupos_modo(),
		);
	}
	if ( ! $equipos ) {
		$err[] = 'Elige al menos una categoría.';
	}
	if ( empty( $d['acepto'] ) || empty( $d['autorizo'] ) ) {
		$err[] = 'Debes aceptar las dos declaraciones del final.';
	}
	if ( $err ) {
		return new WP_Error( 'mcup_validacion', implode( "\n", array_unique( $err ) ), array( 'status' => 400, 'errores' => array_values( array_unique( $err ) ) ) );
	}

	/* Documentos de la escuela */
	$reg = array();
	foreach ( array_keys( mcup_insc_docs() ) as $k ) {
		if ( ! empty( $d['docs'][ $k ] ) ) {
			$a = mcup_insc_tomar_archivo( $d['docs'][ $k ], $hash );
			if ( $a ) {
				$reg[ $k ] = array_merge( $a, array( 'estado' => 'Recibido', 'fecha' => current_time( 'Y-m-d' ), 'nota' => 'Enviado con la inscripción en línea.' ) );
			}
		}
	}
	$reg['ficha'] = array( 'estado' => 'Recibido', 'fecha' => current_time( 'Y-m-d' ), 'nota' => 'Ficha completada en la inscripción en línea.' );
	$nj           = 0;
	$nj_pago      = 0; // los equipos en lista de espera no pagan hasta tener cupo
	foreach ( $equipos as $q ) {
		$nj += count( $q['jugadores'] );
		if ( empty( $q['espera'] ) ) {
			$nj_pago += count( $q['jugadores'] );
		}
	}
	if ( $nj ) {
		$reg['nomina'] = array( 'estado' => 'Recibido', 'fecha' => current_time( 'Y-m-d' ), 'nota' => $nj . ' jugadores cargados en la inscripción en línea.' );
	}
	$logo = ! empty( $d['escuela']['logo'] ) ? mcup_insc_tomar_archivo( $d['escuela']['logo'], $hash ) : null;

	/* Cuenta del encargado (queda pendiente de aprobación) */
	$uid      = 0;
	$cuenta   = 'nueva';
	$existing = get_user_by( 'email', $correo );
	if ( $existing ) {
		$cuenta = 'existe';
		$uid    = $existing->ID;
	} else {
		$base  = sanitize_user( strtolower( strstr( $correo, '@', true ) ), true );
		$login = $base ? $base : 'escuela';
		$i     = 1;
		while ( username_exists( $login ) ) {
			$login = $base . ( ++$i );
		}
		$new = wp_insert_user( array( 'user_login' => $login, 'user_email' => $correo, 'user_pass' => wp_generate_password( 24 ), 'display_name' => $t( $c['nombre'] ), 'first_name' => $t( $c['nombre'] ), 'role' => 'mcup_pendiente' ) );
		if ( is_wp_error( $new ) ) {
			return new WP_Error( 'mcup_bad', 'No se pudo crear la cuenta del encargado: ' . $new->get_error_message(), array( 'status' => 500 ) );
		}
		$uid = $new;
		update_user_meta( $uid, 'mcup_estado', 'pendiente' );
		update_user_meta( $uid, 'mcup_rol_solicitado', 'mcup_escuela' );
		update_user_meta( $uid, 'mcup_organizacion', $nom );
		update_user_meta( $uid, 'mcup_telefono', $t( $c['telefono'], 40 ) );
		update_user_meta( $uid, 'mcup_motivo', 'Inscripción en línea de la escuela.' );
		update_user_meta( $uid, 'mcup_solicitado', current_time( 'mysql' ) );
	}

	/* Guardar escuela, equipos y jugadores */
	$folio = (int) get_option( 'mcup_folio', 0 ) + 1;
	update_option( 'mcup_folio', $folio, false );
	$folio = 'MC-' . str_pad( (string) $folio, 3, '0', STR_PAD_LEFT );
	$eid   = 'es' . strtolower( wp_generate_password( 10, false ) );
	$ahora = time() * 1000;
	mcup_put( 'escuelas', $eid, array(
		'nombre'    => $nom,
		'comuna'    => $t( $e['comuna'] ),
		'encargado' => $t( $c['nombre'] ),
		'telefono'  => $t( $c['telefono'], 40 ),
		'email'     => $correo,
		'estado'    => 'Inscrita',
		'folio'     => $folio,
		'origen'    => 'Inscripción en línea',
		'insc'      => array(
			'fecha'      => current_time( 'Y-m-d H:i' ),
			'direccion'  => $t( $e['direccion'] ?? '' ),
			'redes'      => $t( $e['redes'] ?? '' ),
			'colores'    => $t( $e['colores'] ?? '', 80 ),
			'rut'        => mcup_rut_fmt( $c['rut'] ?? '' ),
			'cargo'      => $t( $c['cargo'] ?? '', 80 ),
			'contacto2'  => array( 'nombre' => $t( $c2['nombre'] ?? '' ), 'telefono' => $t( $c2['telefono'] ?? '', 40 ), 'email' => sanitize_email( (string) ( $c2['email'] ?? '' ) ) ),
			'comentario' => mb_substr( sanitize_textarea_field( (string) ( $d['comentario'] ?? '' ) ), 0, 1500 ),
			'cuenta'     => $cuenta,
		),
		'logo'      => $logo ? $logo : null,
		'reg'       => $reg,
		'act'       => $ahora,
	) );
	$resumen = array();
	foreach ( $equipos as $q ) {
		$qid = 'eq' . strtolower( wp_generate_password( 10, false ) );
		$a0  = $q['adultos'][0];
		mcup_put( 'equipos', $qid, array(
			'escuela'  => $eid,
			'cat'      => $q['cat'],
			'nombre'   => $q['nombre'],
			'camiseta' => $q['camiseta'],
			'delegado' => $a0['nombre'],
			'telefono' => $a0['telefono'],
			'email'    => $a0['email'],
			'adultos'  => $q['adultos'],
			'espera'   => ! empty( $q['espera'] ),
			'grupo'    => '',
			'act'      => $ahora,
		) );
		foreach ( $q['adultos'] as $a ) {
			if ( ! empty( $a['cert']['asset'] ) ) {
				mcup_insc_fijar_archivo( $a['cert']['asset'], $uid );
			}
		}
		foreach ( $q['jugadores'] as $j ) {
			mcup_put( 'jugadores', 'ju' . strtolower( wp_generate_password( 10, false ) ), array_merge( $j, array( 'equipo' => $qid, 'autorizacion' => false, 'ficha' => false, 'pago' => false, 'credencial' => false, 'act' => $ahora ) ) );
		}
		$resumen[] = sprintf( '- %s: %d jugadores, %d adultos', $cats[ $q['cat'] ]['nombre'] ?? $q['cat'], count( $q['jugadores'] ), count( $q['adultos'] ) ) . ( ! empty( $q['espera'] ) ? ' (LISTA DE ESPERA: los cupos de esta categoría estaban completos; te avisaremos si se libera uno)' : '' );
	}
	foreach ( $reg as $r ) {
		if ( ! empty( $r['asset'] ) ) {
			mcup_insc_fijar_archivo( $r['asset'], $uid );
		}
	}
	if ( $logo ) {
		mcup_insc_fijar_archivo( $logo['asset'], $uid );
	}
	if ( 'nueva' === $cuenta ) {
		update_user_meta( $uid, 'mcup_escuela_id', $eid );
	}

	/* Correos */
	$torneo = $cfg['nombre'] ?? 'Mineros Summer Cup 2027';
	$intra  = get_option( 'mcup_intranet_page_url', '' );
	$cuota    = (int) ( $cfg['cuota'] ?? 0 );
	$pago_url = function_exists( 'mcup_pago_page_url' ) ? mcup_pago_page_url() : '';
	$pago_txt = $cuota && $nj_pago ? "\n\nPago de la inscripción: " . $nj_pago . ' jugadores × ' . mcup_plata( $cuota ) . ' = ' . mcup_plata( $nj_pago * $cuota ) . '. Usa tu número ' . $folio . ' como referencia' . ( $pago_url ? ' y sube el comprobante en ' . $pago_url : '' ) . '.' : '';
	wp_mail(
		$correo,
		$torneo . ': recibimos la inscripción de ' . $nom . ' (' . $folio . ')',
		"Hola " . $t( $c['nombre'] ) . ",\n\nRecibimos la inscripción de " . $nom . " en la " . $torneo . ". Tu número de inscripción es " . $folio . ".\n\n" . implode( "\n", $resumen ) . $pago_txt . "\n\nQué sigue:\n1. La organización revisa los datos y documentos.\n2. Cuando la aprueben te llegará otro correo para crear tu contraseña.\n3. Con ella entras a la intranet" . ( $intra ? ' (' . $intra . ')' : '' ) . " para completar la nómina, subir documentos pendientes y ver el fixture.\n\nSi necesitas corregir algo antes, responde este correo o escribe a la organización.\n\nClub Deportes Lota Schwager",
		mcup_reply_to()
	);
	$dest = array_filter( array_unique( array( get_option( 'admin_email' ), get_option( 'mcup_c_correo', '' ) ) ), 'is_email' );
	wp_mail(
		$dest,
		'Mineros Summer Cup: nueva inscripción ' . $folio . ' – ' . $nom,
		$nom . ' (' . $t( $e['comuna'] ) . ") se inscribió en línea.\nEncargado: " . $t( $c['nombre'] ) . ' · ' . $correo . ' · ' . $t( $c['telefono'], 40 ) . "\n\n" . implode( "\n", $resumen ) . "\n\nRevisa la ficha en la intranet (Escuelas y equipos) y aprueba la cuenta del encargado en " . admin_url( 'admin.php?page=mcup-accesos' ) . ( 'existe' === $cuenta ? "\n\nOjo: ese correo ya tenía cuenta en el sitio. Asócialo a la escuela desde Mineros Summer Cup > Accesos." : '' )
	);

	return array( 'ok' => true, 'folio' => $folio, 'escuela' => $nom, 'correo' => $correo, 'cuenta' => $cuenta, 'jugadores' => $nj_pago, 'total' => $cuota * $nj_pago, 'espera' => array_values( array_map( function ( $q ) use ( $cats ) { return $cats[ $q['cat'] ]['nombre'] ?? $q['cat']; }, array_filter( $equipos, function ( $q ) { return ! empty( $q['espera'] ); } ) ) ) );
}
