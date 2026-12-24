<?php
/**
 * Permisos por persona (2.8.0, pedido de Jairo el 24-dic): cualquiera pide acceso e indica su rol,
 * y un administrador, desde la misma intranet, aprueba y elige qué secciones ve y cuáles edita.
 * Todo se aplica en el servidor: la intranet solo muestra lo que el servidor deja leer y escribir.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Secciones que se pueden dar por persona: clave => [nombre, colecciones, vistas de la intranet]. */
function mcup_secciones() {
	return array(
		'consultas'   => array( 'Consultas de las escuelas', array( 'consultas' ), array( 'consultas' ) ),
		'escuelas'    => array( 'Escuelas, equipos y registro', array( 'escuelas', 'equipos' ), array( 'escuelas', 'registro' ) ),
		'jugadores'   => array( 'Jugadores y credenciales', array( 'jugadores' ), array( 'jugadores', 'credenciales' ) ),
		'fixture'     => array( 'Fixture y resultados', array( 'partidos' ), array( 'fixture', 'resultados' ) ),
		'premios'     => array( 'Goleadores y premios', array( 'premios' ), array( 'premios' ) ),
		'staff'       => array( 'Árbitros y staff', array( 'staff' ), array( 'staff' ) ),
		'avisos'      => array( 'Avisos', array( 'avisos' ), array( 'avisos' ) ),
		'documentos'  => array( 'Documentos y bases', array( 'documentos' ), array( 'documentos' ) ),
		'tareas'      => array( 'Tareas', array( 'tareas' ), array( 'tareas' ) ),
		'informes'    => array( 'Informes', array( 'informes' ), array( 'informes' ) ),
		'contactos'   => array( 'Contactos', array( 'contactos' ), array( 'contactos' ) ),
		'presupuesto' => array( 'Presupuesto y proveedores', array( 'presupuesto' ), array( 'presupuesto' ) ),
	);
}

/** Lo que trae cada rol si el administrador no lo cambia ('editar', 'ver' o nada). */
function mcup_permisos_por_rol( $rol ) {
	$d = array(
		'carga'         => array( 'consultas' => 'editar', 'escuelas' => 'editar', 'jugadores' => 'editar', 'fixture' => 'editar', 'premios' => 'editar', 'staff' => 'editar', 'avisos' => 'editar', 'documentos' => 'editar', 'tareas' => 'editar' ),
		'inscripciones' => array( 'consultas' => 'editar', 'escuelas' => 'editar', 'jugadores' => 'editar', 'avisos' => 'ver', 'documentos' => 'editar' ),
		'planillero'    => array( 'fixture' => 'editar', 'premios' => 'editar', 'avisos' => 'ver' ),
		'visitante'     => array( 'fixture' => 'ver', 'premios' => 'ver', 'avisos' => 'ver' ),
	);
	$out = array();
	foreach ( array_keys( mcup_secciones() ) as $s ) {
		$out[ $s ] = 'admin' === $rol ? 'editar' : ( $d[ $rol ][ $s ] ?? '' );
	}
	return $out;
}

/** Limpia lo que llega del formulario: solo secciones conocidas y valores ver/editar. */
function mcup_permisos_limpiar( $p ) {
	$out = array();
	foreach ( array_keys( mcup_secciones() ) as $s ) {
		$v         = is_array( $p ) ? (string) ( $p[ $s ] ?? '' ) : '';
		$out[ $s ] = in_array( $v, array( 'ver', 'editar' ), true ) ? $v : '';
	}
	return $out;
}

/** ¿El administrador le cambió los permisos a esta persona (en vez de usar los de su rol)? */
function mcup_tiene_permisos_propios( $uid = 0 ) {
	$p = get_user_meta( $uid ? $uid : get_current_user_id(), 'mcup_permisos', true );
	return is_array( $p ) && $p;
}

/** Permisos efectivos por sección. Administrador: todo. Escuela: no aplica (solo ve lo suyo). */
function mcup_permisos_de( $uid = 0 ) {
	$uid = $uid ? $uid : get_current_user_id();
	$u   = get_userdata( $uid );
	$rol = $u ? mcup_rol( $u ) : '';
	if ( '' === $rol || 'escuela' === $rol ) {
		return array();
	}
	if ( 'admin' !== $rol && mcup_tiene_permisos_propios( $uid ) ) {
		return mcup_permisos_limpiar( get_user_meta( $uid, 'mcup_permisos', true ) );
	}
	return mcup_permisos_por_rol( $rol );
}

/** Colecciones que lee y escribe una persona según sus permisos (no se usa para admin ni escuela). */
function mcup_reglas_de( $uid = 0 ) {
	static $cache = array();
	$uid = $uid ? $uid : get_current_user_id();
	if ( isset( $cache[ $uid ] ) ) {
		return $cache[ $uid ];
	}
	// Nombres de escuelas y equipos, fixture, avisos y premios: lo mínimo para que la intranet funcione.
	$r   = array( 'escuelas', 'equipos', 'partidos', 'avisos', 'premios' );
	$w   = array();
	$sec = mcup_secciones();
	foreach ( mcup_permisos_de( $uid ) as $s => $v ) {
		if ( '' === $v || ! isset( $sec[ $s ] ) ) {
			continue;
		}
		$r = array_merge( $r, $sec[ $s ][1] );
		if ( 'editar' === $v ) {
			$w = array_merge( $w, $sec[ $s ][1] );
			if ( in_array( $s, array( 'fixture', 'premios' ), true ) ) {
				$r[] = 'jugadores'; // nombre y número, para anotar goles y tarjetas
			}
		}
	}
	$cache[ $uid ] = array( 'r' => array_values( array_unique( $r ) ), 'w' => array_values( array_unique( $w ) ) );
	return $cache[ $uid ];
}

/** Vistas de la intranet que ve la persona actual (para el menú). */
function mcup_vistas_de( $uid = 0 ) {
	$rol = mcup_rol( $uid ? get_userdata( $uid ) : null );
	if ( 'admin' === $rol ) {
		return array();
	}
	if ( 'escuela' === $rol ) {
		return array( 'panel', 'consultas', 'escuelas', 'registro', 'jugadores', 'fixture', 'resultados', 'premios', 'avisos', 'documentos' );
	}
	$v   = array( 'panel' );
	$sec = mcup_secciones();
	foreach ( mcup_permisos_de( $uid ) as $s => $p ) {
		if ( $p && isset( $sec[ $s ] ) ) {
			$v = array_merge( $v, $sec[ $s ][2] );
		}
	}
	return array_values( array_unique( $v ) );
}

/** ¿Puede subir archivos? (quien edita escuelas, equipos, jugadores o documentos). */
function mcup_puede_subir( $rol ) {
	if ( in_array( $rol, array( 'admin', 'escuela' ), true ) ) {
		return true;
	}
	foreach ( array( 'escuelas', 'equipos', 'jugadores', 'documentos' ) as $c ) {
		if ( mcup_puede( $rol, $c, 'w' ) ) {
			return true;
		}
	}
	return false;
}

/* ---------- aprobar, cambiar y quitar accesos (lo usan la intranet y el escritorio de WordPress) ---------- */

function mcup_rol_clave( $r ) {
	$r = sanitize_key( $r );
	return 0 === strpos( $r, 'mcup_' ) ? $r : 'mcup_' . $r;
}

/**
 * Aplica una acción sobre la cuenta $uid. Acciones: aprobar (o cambiar rol y permisos), rechazar, quitar.
 * Nunca toca a un administrador de WordPress ni a quien la ejecuta, así nadie queda fuera por error.
 */
function mcup_acceso_aplicar( $uid, $accion, $rol = '', $escuela = '', $permisos = null ) {
	if ( ! current_user_can( 'mcup_aprobar' ) ) {
		return new WP_Error( 'mcup_forbidden', 'Solo un administrador da accesos.', array( 'status' => 403 ) );
	}
	$user = get_userdata( (int) $uid );
	if ( ! $user ) {
		return new WP_Error( 'mcup_bad', 'No existe esa persona.', array( 'status' => 404 ) );
	}
	if ( user_can( $user, 'administrator' ) ) {
		return new WP_Error( 'mcup_bad', 'Los administradores del sitio siempre tienen acceso completo y no se cambian aquí.', array( 'status' => 400 ) );
	}
	if ( (int) $user->ID === get_current_user_id() ) {
		return new WP_Error( 'mcup_bad', 'No puedes cambiar tu propio acceso. Pídeselo a otro administrador.', array( 'status' => 400 ) );
	}
	$roles = mcup_roles();
	if ( 'aprobar' === $accion ) {
		$rol = mcup_rol_clave( $rol );
		if ( ! isset( $roles[ $rol ] ) ) {
			return new WP_Error( 'mcup_bad', 'Elige un rol.', array( 'status' => 400 ) );
		}
		$was = mcup_estado( $user->ID );
		$user->set_role( $rol );
		if ( 'mcup_escuela' === $rol ) {
			$eid = sanitize_text_field( (string) $escuela );
			if ( '' === $eid || 'nueva' === $eid || ! mcup_get( 'escuelas', $eid ) ) {
				$eid = 'es' . strtolower( wp_generate_password( 10, false ) );
				mcup_put( 'escuelas', $eid, array(
					'nombre'    => get_user_meta( $user->ID, 'mcup_organizacion', true ) ?: $user->display_name,
					'encargado' => $user->display_name,
					'telefono'  => get_user_meta( $user->ID, 'mcup_telefono', true ),
					'email'     => $user->user_email,
					'estado'    => 'Interesada',
					'act'       => time() * 1000,
				) );
			}
			update_user_meta( $user->ID, 'mcup_escuela_id', $eid );
		}
		$corto = substr( $rol, 5 );
		if ( is_array( $permisos ) && ! in_array( $corto, array( 'admin', 'escuela' ), true ) ) {
			$p = mcup_permisos_limpiar( $permisos );
			if ( $p === mcup_permisos_por_rol( $corto ) ) {
				delete_user_meta( $user->ID, 'mcup_permisos' );
			} else {
				update_user_meta( $user->ID, 'mcup_permisos', $p );
			}
		} elseif ( in_array( $corto, array( 'admin', 'escuela' ), true ) ) {
			delete_user_meta( $user->ID, 'mcup_permisos' );
		}
		update_user_meta( $user->ID, 'mcup_estado', 'activo' );
		update_user_meta( $user->ID, 'mcup_aprobado_por', get_current_user_id() );
		$nuevo = 'activo' !== $was;
		if ( $nuevo ) {
			wp_new_user_notification( $user->ID, null, 'user' );
		}
		mcup_put_rev();
		return array( 'ok' => true, 'msg' => $user->display_name . ' quedó como ' . $roles[ $rol ][0] . '.' . ( $nuevo ? ' Le enviamos un correo para crear su contraseña.' : '' ) );
	}
	if ( in_array( $accion, array( 'rechazar', 'quitar' ), true ) ) {
		$user->set_role( 'mcup_pendiente' );
		update_user_meta( $user->ID, 'mcup_estado', 'rechazado' );
		mcup_put_rev();
		return array( 'ok' => true, 'msg' => ( 'quitar' === $accion ? 'Se quitó el acceso a ' : 'Se rechazó la solicitud de ' ) . $user->display_name . '.' );
	}
	return new WP_Error( 'mcup_bad', 'Acción desconocida.', array( 'status' => 400 ) );
}

/** Avisa a las intranets abiertas que algo cambió. */
function mcup_put_rev() {
	update_option( 'mcup_rev', (int) get_option( 'mcup_rev', 0 ) + 1, false );
}

function mcup_acceso_fila( $u ) {
	$pidio = get_user_meta( $u->ID, 'mcup_rol_solicitado', true );
	$rol   = mcup_rol( $u );
	$actual = '';
	foreach ( array_keys( mcup_roles() ) as $k ) {
		if ( in_array( $k, (array) $u->roles, true ) ) {
			$actual = substr( $k, 5 );
		}
	}
	return array(
		'id'        => (string) $u->ID,
		'nombre'    => $u->display_name,
		'correo'    => $u->user_email,
		'telefono'  => (string) get_user_meta( $u->ID, 'mcup_telefono', true ),
		'org'       => (string) get_user_meta( $u->ID, 'mcup_organizacion', true ),
		'cargo'     => (string) get_user_meta( $u->ID, 'mcup_cargo', true ),
		'motivo'    => (string) get_user_meta( $u->ID, 'mcup_motivo', true ),
		'pidio'     => $pidio ? substr( $pidio, 5 ) : '',
		'rol'       => user_can( $u, 'administrator' ) ? 'admin' : ( $rol ? $rol : $actual ),
		'fecha'     => (string) ( get_user_meta( $u->ID, 'mcup_solicitado', true ) ?: $u->user_registered ),
		'escuela'   => mcup_mi_escuela( $u->ID ),
		'propios'   => mcup_tiene_permisos_propios( $u->ID ),
		'permisos'  => mcup_permisos_de( $u->ID ) ?: ( $actual ? mcup_permisos_por_rol( $actual ) : ( $pidio ? mcup_permisos_por_rol( substr( $pidio, 5 ) ) : array() ) ),
		'fijo'      => user_can( $u, 'administrator' ) || (int) $u->ID === get_current_user_id(),
	);
}

/** Todo lo que necesita la sección Accesos de la intranet. */
function mcup_rest_accesos_get() {
	$grupos = array( 'pendientes' => 'pendiente', 'activos' => 'activo', 'rechazados' => 'rechazado' );
	$out    = array();
	foreach ( $grupos as $k => $estado ) {
		$out[ $k ] = array();
		foreach ( get_users( array( 'meta_key' => 'mcup_estado', 'meta_value' => $estado, 'orderby' => 'registered', 'order' => 'DESC' ) ) as $u ) {
			if ( 'activo' === $estado && user_can( $u, 'administrator' ) ) {
				continue;
			}
			$out[ $k ][] = mcup_acceso_fila( $u );
		}
	}
	foreach ( get_users( array( 'role' => 'administrator' ) ) as $u ) {
		array_unshift( $out['activos'], mcup_acceso_fila( $u ) );
	}
	$roles = array();
	foreach ( mcup_roles() as $k => $def ) {
		$c           = substr( $k, 5 );
		$roles[ $c ] = array( 'nombre' => $def[0], 'desc' => $def[1], 'permisos' => in_array( $c, array( 'admin', 'escuela' ), true ) ? null : mcup_permisos_por_rol( $c ) );
	}
	$secs = array();
	foreach ( mcup_secciones() as $k => $s ) {
		$secs[] = array( 'id' => $k, 'nombre' => $s[0] );
	}
	$esc = array();
	foreach ( mcup_all( 'escuelas' ) as $e ) {
		$esc[] = array( 'id' => $e['id'], 'nombre' => $e['nombre'] ?? $e['id'] );
	}
	usort( $esc, function ( $a, $b ) {
		return strcmp( $a['nombre'], $b['nombre'] );
	} );
	$out['roles']      = $roles;
	$out['secciones']  = $secs;
	$out['escuelas']   = $esc;
	$out['registro']   = (string) get_option( 'mcup_registro_url', '' );
	return $out;
}

function mcup_rest_accesos_post( WP_REST_Request $req ) {
	$p = $req->get_json_params();
	$p = is_array( $p ) ? $p : array();
	$r = mcup_acceso_aplicar( absint( $p['uid'] ?? 0 ), sanitize_key( $p['accion'] ?? '' ), (string) ( $p['rol'] ?? '' ), (string) ( $p['escuela'] ?? '' ), isset( $p['permisos'] ) && is_array( $p['permisos'] ) ? $p['permisos'] : null );
	return $r;
}

function mcup_permisos_rutas() {
	$adm = function () {
		return 'admin' === mcup_rol() && current_user_can( 'mcup_aprobar' );
	};
	register_rest_route( 'mcup/v1', '/accesos', array(
		array( 'methods' => 'GET', 'callback' => 'mcup_rest_accesos_get', 'permission_callback' => $adm ),
		array( 'methods' => 'POST', 'callback' => 'mcup_rest_accesos_post', 'permission_callback' => $adm ),
	) );
}
add_action( 'rest_api_init', 'mcup_permisos_rutas' );

/** Número de solicitudes pendientes (para el aviso del Panel). */
function mcup_accesos_pendientes() {
	return count( get_users( array( 'meta_key' => 'mcup_estado', 'meta_value' => 'pendiente', 'fields' => 'ID' ) ) );
}

/** Datos de la persona que la intranet necesita para armar su menú. */
function mcup_me_conf( $rol ) {
	$u = wp_get_current_user();
	$w = array();
	if ( 'admin' !== $rol && 'escuela' !== $rol ) {
		$w = mcup_reglas_de()['w'];
	}
	return array(
		'id'         => (string) $u->ID,
		'name'       => $u->display_name,
		'rol'        => mcup_rol_label( $rol ),
		'escuela'    => mcup_mi_escuela(),
		'vistas'     => mcup_vistas_de(),
		'editar'     => $w,
		'subir'      => mcup_puede_subir( $rol ),
		'pendientes' => 'admin' === $rol ? mcup_accesos_pendientes() : 0,
	);
}
