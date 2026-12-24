<?php
/**
 * Base de datos de la intranet dentro de WordPress, con permisos por rol
 * aplicados en el servidor (no solo ocultando pantallas).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'MCUP_COLS', array( 'escuelas', 'equipos', 'jugadores', 'partidos', 'staff', 'avisos', 'presupuesto', 'tareas', 'premios', 'contactos', 'correos', 'documentos', 'informes', 'consultas' ) );

function mcup_table() {
	global $wpdb;
	return $wpdb->prefix . 'mcup_docs';
}

function mcup_install_db() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$t = mcup_table();
	$c = $wpdb->get_charset_collate();
	dbDelta( "CREATE TABLE $t (\n col varchar(40) NOT NULL,\n id varchar(80) NOT NULL,\n data longtext NOT NULL,\n updated datetime NOT NULL,\n PRIMARY KEY  (col,id)\n) $c;" );
	if ( ! mcup_get( 'config', 'torneo' ) ) {
		$seed = json_decode( (string) file_get_contents( MCUP_DIR . 'data/semilla.json' ), true );
		if ( is_array( $seed ) ) {
			foreach ( $seed as $col => $docs ) {
				foreach ( $docs as $id => $data ) {
					mcup_put( $col, $id, $data );
				}
			}
		}
	}
	$dir = mcup_private_dir();
	if ( ! file_exists( $dir ) ) {
		wp_mkdir_p( $dir );
	}
	if ( ! file_exists( $dir . '/.htaccess' ) ) {
		file_put_contents( $dir . '/.htaccess', "Require all denied\nDeny from all\n" );
		file_put_contents( $dir . '/index.html', '' );
	}
}

function mcup_get( $col, $id ) {
	global $wpdb;
	$t   = mcup_table();
	$row = $wpdb->get_var( $wpdb->prepare( "SELECT data FROM $t WHERE col=%s AND id=%s", $col, $id ) ); // phpcs:ignore
	return $row ? json_decode( $row, true ) : null;
}

function mcup_all( $col ) {
	global $wpdb;
	$t    = mcup_table();
	$rows = $wpdb->get_results( $wpdb->prepare( "SELECT id,data FROM $t WHERE col=%s", $col ), ARRAY_A ); // phpcs:ignore
	$out  = array();
	foreach ( (array) $rows as $r ) {
		$d = json_decode( $r['data'], true );
		if ( is_array( $d ) ) {
			$d['id'] = $r['id'];
			$out[]   = $d;
		}
	}
	return $out;
}

function mcup_put( $col, $id, $data ) {
	global $wpdb;
	unset( $data['id'] );
	$wpdb->replace( mcup_table(), array( 'col' => $col, 'id' => $id, 'data' => wp_json_encode( $data ), 'updated' => current_time( 'mysql', true ) ) );
	update_option( 'mcup_rev', (int) get_option( 'mcup_rev', 0 ) + 1, false );
	delete_transient( 'mcup_datos' );
}

function mcup_del( $col, $id ) {
	global $wpdb;
	$wpdb->delete( mcup_table(), array( 'col' => $col, 'id' => $id ) );
	update_option( 'mcup_rev', (int) get_option( 'mcup_rev', 0 ) + 1, false );
	delete_transient( 'mcup_datos' );
}

/* ---------- quién es y qué puede ---------- */

/** Rol corto del usuario actual: admin, carga, inscripciones, planillero, escuela, visitante o '' (sin acceso). */
function mcup_rol( $user = null ) {
	$user = $user ? $user : wp_get_current_user();
	if ( ! $user || ! $user->ID ) {
		return '';
	}
	if ( 'activo' !== mcup_estado( $user->ID ) && ! user_can( $user, 'administrator' ) ) {
		return '';
	}
	if ( user_can( $user, 'administrator' ) || in_array( 'mcup_admin', $user->roles, true ) ) {
		return 'admin';
	}
	foreach ( array( 'carga', 'inscripciones', 'planillero', 'escuela', 'visitante' ) as $r ) {
		if ( in_array( 'mcup_' . $r, $user->roles, true ) ) {
			return $r;
		}
	}
	return '';
}

function mcup_rol_label( $r ) {
	$m = array( 'admin' => 'Administrador', 'carga' => 'Carga de datos', 'inscripciones' => 'Inscripciones', 'planillero' => 'Planillero', 'escuela' => 'Escuela', 'visitante' => 'Visitante' );
	return isset( $m[ $r ] ) ? $m[ $r ] : '';
}

function mcup_mi_escuela( $user_id = 0 ) {
	return (string) get_user_meta( $user_id ? $user_id : get_current_user_id(), 'mcup_escuela_id', true );
}

/** Colecciones que cada rol puede leer y escribir. */
function mcup_reglas() {
	return array(
		'admin'         => array( 'r' => array_merge( MCUP_COLS, array( 'accesos' ) ), 'w' => array_merge( MCUP_COLS, array( 'accesos', 'config' ) ) ),
		'carga'         => array( 'r' => array( 'escuelas', 'equipos', 'jugadores', 'partidos', 'staff', 'avisos', 'tareas', 'premios', 'documentos', 'consultas' ), 'w' => array( 'escuelas', 'equipos', 'jugadores', 'partidos', 'staff', 'avisos', 'tareas', 'premios', 'documentos', 'consultas' ) ),
		'inscripciones' => array( 'r' => array( 'escuelas', 'equipos', 'jugadores', 'partidos', 'avisos', 'premios', 'documentos', 'consultas' ), 'w' => array( 'escuelas', 'equipos', 'jugadores', 'documentos', 'consultas' ) ),
		'planillero'    => array( 'r' => array( 'escuelas', 'equipos', 'jugadores', 'partidos', 'avisos', 'premios' ), 'w' => array( 'partidos', 'premios' ) ),
		'escuela'       => array( 'r' => array( 'escuelas', 'equipos', 'jugadores', 'partidos', 'avisos', 'premios', 'documentos', 'consultas' ), 'w' => array( 'escuelas', 'equipos', 'jugadores', 'consultas' ) ),
		'visitante'     => array( 'r' => array( 'escuelas', 'equipos', 'partidos', 'avisos', 'premios' ), 'w' => array() ),
	);
}

function mcup_puede( $rol, $col, $modo ) {
	// Organización (no administrador ni escuela): lo que el administrador le dio por sección (2.8.0).
	if ( ! in_array( $rol, array( 'admin', 'escuela', '' ), true ) && function_exists( 'mcup_reglas_de' ) ) {
		$p = mcup_reglas_de();
		return isset( $p[ $modo ] ) && in_array( $col, $p[ $modo ], true );
	}
	$r = mcup_reglas();
	return isset( $r[ $rol ] ) && in_array( $col, $r[ $rol ][ $modo ], true );
}

function mcup_solo( $doc, $keys ) {
	$o = array( 'id' => $doc['id'] );
	foreach ( $keys as $k ) {
		if ( isset( $doc[ $k ] ) ) {
			$o[ $k ] = $doc[ $k ];
		}
	}
	return $o;
}

/** Lo que el rol ve de una colección (quita datos personales a quien no los necesita). */
function mcup_leer( $rol, $col ) {
	if ( 'accesos' === $col ) {
		return mcup_accesos_lista();
	}
	$docs = mcup_all( $col );
	// Datos completos (con datos personales y archivos) solo para quien puede editar esa sección.
	if ( 'admin' === $rol || ( 'escuela' !== $rol && ( mcup_puede( $rol, $col, 'w' ) || 'consultas' === $col ) ) ) {
		foreach ( $docs as &$d ) {
			if ( 'documentos' === $col ) {
				$d = mcup_doc_url( $d );
			} elseif ( 'equipos' === $col ) {
				$d = mcup_equipo_urls( $d );
			} elseif ( 'escuelas' === $col ) {
				$d = mcup_doc_reg_urls( $d );
			}
		}
		unset( $d );
		return $docs;
	}
	$mia     = 'escuela' === $rol ? mcup_mi_escuela() : '';
	$escNom  = array();
	foreach ( mcup_all( 'escuelas' ) as $e ) {
		$escNom[ $e['id'] ] = isset( $e['nombre'] ) ? $e['nombre'] : '';
	}
	$misEq = array();
	foreach ( mcup_all( 'equipos' ) as $q ) {
		if ( $mia && isset( $q['escuela'] ) && $q['escuela'] === $mia ) {
			$misEq[] = $q['id'];
		}
	}
	$out = array();
	foreach ( $docs as $d ) {
		switch ( $col ) {
			case 'escuelas':
				if ( 'escuela' === $rol ) {
					if ( $d['id'] === $mia ) {
						$out[] = mcup_doc_reg_urls( $d );
					}
					break;
				}
				$out[] = mcup_solo( $d, array( 'nombre', 'comuna', 'estado' ) );
				break;
			case 'equipos':
				if ( $mia && isset( $d['escuela'] ) && $d['escuela'] === $mia ) {
					$out[] = mcup_equipo_urls( $d );
				} else {
					$x = mcup_solo( $d, array( 'escuela', 'cat', 'nombre', 'grupo' ) );
					if ( empty( $x['nombre'] ) && isset( $d['escuela'], $escNom[ $d['escuela'] ] ) ) {
						$x['nombre'] = $escNom[ $d['escuela'] ];
					}
					$out[] = $x;
				}
				break;
			case 'jugadores':
				if ( 'escuela' === $rol ) {
					if ( isset( $d['equipo'] ) && in_array( $d['equipo'], $misEq, true ) ) {
						$out[] = $d;
					}
				} else {
					$out[] = mcup_solo( $d, array( 'equipo', 'nombre', 'numero' ) );
				}
				break;
			case 'consultas':
				if ( $mia && ( $d['escuela'] ?? '' ) === $mia ) {
					$out[] = $d;
				}
				break;
			case 'documentos':
				if ( isset( $d['para'] ) && 'Administradores' === $d['para'] ) {
					break;
				}
				$out[] = mcup_doc_url( $d );
				break;
			default:
				$out[] = $d;
		}
	}
	return $out;
}

/** Valida y prepara una escritura según el rol. Devuelve los datos a guardar o WP_Error. */
function mcup_preparar_escritura( $rol, $col, $id, $data ) {
	if ( ! mcup_puede( $rol, $col, 'w' ) ) {
		return new WP_Error( 'mcup_forbidden', 'Tu rol no puede cambiar esto.', array( 'status' => 403 ) );
	}
	$prev = mcup_get( $col, $id );
	if ( 'planillero' === $rol && 'partidos' === $col && ! mcup_tiene_permisos_propios() ) {
		if ( ! $prev ) {
			return new WP_Error( 'mcup_forbidden', 'Solo puedes cargar resultados de partidos ya programados.', array( 'status' => 403 ) );
		}
		foreach ( array( 'gl', 'gv', 'goles', 'tarjetas', 'estado', 'obs' ) as $k ) {
			if ( array_key_exists( $k, $data ) ) {
				$prev[ $k ] = $data[ $k ];
			}
		}
		$prev['act'] = isset( $data['act'] ) ? $data['act'] : time() * 1000;
		return $prev;
	}
	if ( 'consultas' === $col ) {
		if ( 'escuela' === $rol && ! mcup_mi_escuela() ) {
			return new WP_Error( 'mcup_forbidden', 'Tu cuenta aún no está asociada a una escuela.', array( 'status' => 403 ) );
		}
		return mcup_consulta_preparar( $rol, $id, $data, $prev );
	}
	if ( 'escuela' === $rol ) {
		$mia = mcup_mi_escuela();
		if ( ! $mia ) {
			return new WP_Error( 'mcup_forbidden', 'Tu cuenta aún no está asociada a una escuela.', array( 'status' => 403 ) );
		}
		if ( 'escuelas' === $col ) {
			if ( $id !== $mia ) {
				return new WP_Error( 'mcup_forbidden', 'Solo puedes editar tu escuela.', array( 'status' => 403 ) );
			}
			foreach ( array( 'estado', 'pagado', 'nota', 'folio', 'origen', 'pagos' ) as $k ) {
				if ( $prev && array_key_exists( $k, $prev ) ) {
					$data[ $k ] = $prev[ $k ];
				} else {
					unset( $data[ $k ] );
				}
			}
			$reg = isset( $data['reg'] ) && is_array( $data['reg'] ) ? $data['reg'] : array();
			$old = $prev && isset( $prev['reg'] ) && is_array( $prev['reg'] ) ? $prev['reg'] : array();
			foreach ( $reg as $k => $item ) {
				$oe = isset( $old[ $k ]['estado'] ) ? $old[ $k ]['estado'] : 'Falta';
				$ne = isset( $item['estado'] ) ? $item['estado'] : 'Falta';
				if ( 'Aprobado' === $oe ) {
					$reg[ $k ] = $old[ $k ];
				} elseif ( in_array( $ne, array( 'Aprobado', 'Observado' ), true ) && $ne !== $oe ) {
					$reg[ $k ]['estado'] = ! empty( $item['url'] ) ? 'Recibido' : $oe;
				}
			}
			if ( $reg || $old ) {
				$data['reg'] = $reg + $old;
			}
			return $data;
		}
		$misEq = array();
		foreach ( mcup_all( 'equipos' ) as $q ) {
			if ( isset( $q['escuela'] ) && $q['escuela'] === $mia ) {
				$misEq[] = $q['id'];
			}
		}
		if ( in_array( $col, array( 'equipos', 'jugadores' ), true ) && ! mcup_nomina_abierta() ) {
			return new WP_Error( 'mcup_forbidden', 'El plazo para cambiar la nómina terminó el ' . mcup_fecha_txt( mcup_nomina_hasta() ) . '. Para un cambio, escribe a la organización.', array( 'status' => 403 ) );
		}
		if ( 'equipos' === $col ) {
			if ( ( $prev && ( $prev['escuela'] ?? '' ) !== $mia ) || ( $data['escuela'] ?? '' ) !== $mia ) {
				return new WP_Error( 'mcup_forbidden', 'Solo puedes inscribir equipos de tu escuela.', array( 'status' => 403 ) );
			}
			$data['grupo'] = $prev['grupo'] ?? '';
			if ( $prev ) {
				$data['espera'] = ! empty( $prev['espera'] ); // solo la organización saca a un equipo de la lista de espera
			} else {
				$cfg  = mcup_get( 'config', 'torneo' );
				$cupo = 0;
				foreach ( (array) ( $cfg['cats'] ?? array() ) as $c ) {
					if ( ( $c['id'] ?? '' ) === ( $data['cat'] ?? '' ) ) {
						$cupo = (int) ( $c['equiposPlan'] ?? 0 );
					}
				}
				$usados = mcup_cupos_usados();
				$lleno  = 'libre' !== mcup_cupos_modo() && $cupo && (int) ( $usados[ $data['cat'] ?? '' ] ?? 0 ) >= $cupo;
				if ( $lleno && 'cerrar' === mcup_cupos_modo() ) {
					return new WP_Error( 'mcup_cupos', 'Los cupos de esa categoría ya están completos.', array( 'status' => 400 ) );
				}
				$data['espera'] = $lleno;
			}
			$data         = mcup_proteger_adultos( $data, $prev );
			if ( is_wp_error( $data ) ) {
				return $data;
			}
			return $data;
		}
		if ( 'jugadores' === $col ) {
			if ( ( $prev && ! in_array( $prev['equipo'] ?? '', $misEq, true ) ) || ! in_array( $data['equipo'] ?? '', $misEq, true ) ) {
				return new WP_Error( 'mcup_forbidden', 'Solo puedes inscribir jugadores en los equipos de tu escuela.', array( 'status' => 403 ) );
			}
			foreach ( array( 'pago', 'credencial' ) as $k ) {
				$data[ $k ] = $prev[ $k ] ?? false;
			}
			$err = mcup_validar_jugador( $id, $data );
			return $err ? new WP_Error( 'mcup_forbidden', $err, array( 'status' => 400 ) ) : $data;
		}
	}
	return $data;
}

/**
 * Adultos responsables de un equipo: máximo MCUP_MAX_ADULTOS y la escuela no puede aprobar
 * su propio certificado de inhabilidades (solo queda "Recibido" al subirlo).
 */
function mcup_proteger_adultos( $data, $prev ) {
	$ad = isset( $data['adultos'] ) && is_array( $data['adultos'] ) ? array_values( $data['adultos'] ) : array();
	if ( count( $ad ) > MCUP_MAX_ADULTOS ) {
		return new WP_Error( 'mcup_forbidden', 'Máximo ' . MCUP_MAX_ADULTOS . ' adultos por equipo.', array( 'status' => 400 ) );
	}
	$antes = array();
	foreach ( (array) ( $prev['adultos'] ?? array() ) as $a ) {
		if ( ! empty( $a['rut'] ) ) {
			$antes[ $a['rut'] ] = $a;
		}
	}
	foreach ( $ad as $i => $a ) {
		$old = isset( $a['rut'], $antes[ $a['rut'] ] ) ? ( $antes[ $a['rut'] ]['cert'] ?? array() ) : array();
		$oe  = $old['estado'] ?? 'Falta';
		$ne  = $a['cert']['estado'] ?? 'Falta';
		if ( 'Aprobado' === $oe && ( $a['cert']['asset'] ?? '' ) === ( $old['asset'] ?? '' ) ) {
			$ad[ $i ]['cert'] = $old;
		} elseif ( in_array( $ne, array( 'Aprobado', 'Observado' ), true ) && $ne !== $oe ) {
			$ad[ $i ]['cert']['estado'] = ! empty( $a['cert']['asset'] ) || ! empty( $a['cert']['url'] ) ? 'Recibido' : $oe;
		}
	}
	if ( isset( $data['adultos'] ) ) {
		$data['adultos'] = $ad;
	}
	return $data;
}

/** Reglas del jugador que la escuela no puede saltarse: edad, un solo equipo y máximo de la nómina. */
function mcup_validar_jugador( $id, $data ) {
	$cfg = mcup_get( 'config', 'torneo' );
	$eq  = mcup_get( 'equipos', $data['equipo'] ?? '' );
	$cat = null;
	foreach ( (array) ( $cfg['cats'] ?? array() ) as $c ) {
		if ( ( $c['id'] ?? '' ) === ( $eq['cat'] ?? '' ) ) {
			$cat = $c;
		}
	}
	$nom = $data['nombre'] ?? 'El jugador';
	if ( $cat && ! empty( $data['nac'] ) ) {
		$e = mcup_edad_error( $data['nac'], ! empty( $data['nina'] ), $cat, $cfg );
		if ( $e ) {
			return $nom . ' ' . $e;
		}
	}
	$rk = strtoupper( preg_replace( '/[^0-9kK]/', '', (string) ( $data['rut'] ?? '' ) ) );
	$ya = mcup_ruts_inscritos( $id );
	if ( $rk && isset( $ya[ $rk ] ) ) {
		return 'El RUT de ' . $nom . ' ya está inscrito en otro equipo. Cada jugador puede estar en una sola categoría.';
	}
	$max = (int) ( $cat['inscMax'] ?? 0 );
	if ( $max && ! mcup_get( 'jugadores', $id ) ) {
		$n = 0;
		foreach ( mcup_all( 'jugadores' ) as $j ) {
			if ( ( $j['equipo'] ?? '' ) === ( $data['equipo'] ?? '' ) ) {
				$n++;
			}
		}
		if ( $n >= $max ) {
			return 'Este equipo ya tiene ' . $n . ' jugadores, el máximo de ' . ( $cat['nombre'] ?? 'la categoría' ) . '.';
		}
	}
	return '';
}

function mcup_puede_borrar( $rol, $col, $id ) {
	if ( ! mcup_puede( $rol, $col, 'w' ) || ( 'planillero' === $rol && ! mcup_tiene_permisos_propios() ) ) {
		return false;
	}
	if ( 'escuela' === $rol ) {
		$prev = mcup_get( $col, $id );
		$mia  = mcup_mi_escuela();
		if ( ! mcup_nomina_abierta() ) {
			return false;
		}
		if ( 'equipos' === $col ) {
			return $prev && ( $prev['escuela'] ?? '' ) === $mia;
		}
		if ( 'jugadores' === $col && $prev ) {
			$eq = mcup_get( 'equipos', $prev['equipo'] ?? '' );
			return $eq && ( $eq['escuela'] ?? '' ) === $mia;
		}
		return false;
	}
	return true;
}

/* ---------- accesos (usuarios de WordPress) ---------- */
function mcup_accesos_lista() {
	$out = array();
	foreach ( get_users( array( 'meta_key' => 'mcup_estado', 'meta_value' => 'activo' ) ) as $u ) {
		$r = mcup_rol( $u );
		if ( $r ) {
			$out[] = array( 'id' => (string) $u->ID, 'rol' => mcup_rol_label( $r ), 'nombre' => $u->display_name, 'escuela' => mcup_mi_escuela( $u->ID ) );
		}
	}
	return $out;
}

/* ---------- archivos privados ---------- */
function mcup_private_dir() {
	$u = wp_upload_dir();
	return trailingslashit( $u['basedir'] ) . 'mcup-privado';
}

function mcup_file_url( $fid ) {
	return add_query_arg( 'mcup_file', rawurlencode( $fid ), home_url( '/' ) );
}

function mcup_doc_url( $d ) {
	if ( ! empty( $d['asset'] ) ) {
		$d['url'] = mcup_file_url( $d['asset'] );
	}
	return $d;
}

function mcup_equipo_urls( $q ) {
	if ( isset( $q['adultos'] ) && is_array( $q['adultos'] ) ) {
		foreach ( $q['adultos'] as $i => $a ) {
			if ( ! empty( $a['cert']['asset'] ) ) {
				$q['adultos'][ $i ]['cert']['url'] = mcup_file_url( $a['cert']['asset'] );
			}
		}
	}
	return $q;
}

function mcup_doc_reg_urls( $e ) {
	if ( ! empty( $e['logo']['asset'] ) ) {
		$e['logo']['url'] = mcup_file_url( $e['logo']['asset'] );
	}
	if ( isset( $e['reg'] ) && is_array( $e['reg'] ) ) {
		foreach ( $e['reg'] as $k => $r ) {
			if ( ! empty( $r['asset'] ) ) {
				$e['reg'][ $k ]['url'] = mcup_file_url( $r['asset'] );
			}
		}
	}
	return $e;
}

/** ¿Puede el usuario actual descargar este archivo? */
function mcup_puede_archivo( $fid ) {
	$meta = get_option( 'mcup_file_' . $fid );
	if ( ! $meta ) {
		return false;
	}
	foreach ( mcup_all( 'documentos' ) as $d ) {
		if ( ( $d['asset'] ?? '' ) === $fid && 'Administradores' !== ( $d['para'] ?? '' ) && in_array( $d['cat'] ?? '', array( 'Bases y reglamento', 'Formularios para escuelas', 'Programación y fixture' ), true ) ) {
			return true; // documento público del torneo
		}
	}
	$rol = mcup_rol();
	if ( 'admin' === $rol || ( $rol && 'escuela' !== $rol && ( mcup_puede( $rol, 'escuelas', 'w' ) || mcup_puede( $rol, 'jugadores', 'w' ) || mcup_puede( $rol, 'documentos', 'w' ) ) ) ) {
		return true;
	}
	if ( ! $rol ) {
		return false;
	}
	if ( (int) $meta['by'] === get_current_user_id() ) {
		return true;
	}
	foreach ( mcup_all( 'documentos' ) as $d ) {
		if ( ( $d['asset'] ?? '' ) === $fid && 'Administradores' !== ( $d['para'] ?? '' ) ) {
			return true;
		}
	}
	if ( 'escuela' === $rol ) {
		$mia = mcup_mi_escuela();
		$e   = mcup_get( 'escuelas', $mia );
		foreach ( (array) ( $e['reg'] ?? array() ) as $r ) {
			if ( ( $r['asset'] ?? '' ) === $fid ) {
				return true;
			}
		}
		if ( ( $e['logo']['asset'] ?? '' ) === $fid ) {
			return true;
		}
		foreach ( mcup_all( 'equipos' ) as $q ) {
			if ( ( $q['escuela'] ?? '' ) === $mia ) {
				foreach ( (array) ( $q['adultos'] ?? array() ) as $a ) {
					if ( ( $a['cert']['asset'] ?? '' ) === $fid ) {
						return true;
					}
				}
			}
		}
	}
	return false;
}

function mcup_servir_archivo() {
	if ( empty( $_GET['mcup_file'] ) ) {
		return;
	}
	$fid = sanitize_key( wp_unslash( $_GET['mcup_file'] ) );
	if ( ! mcup_puede_archivo( $fid ) ) {
		status_header( is_user_logged_in() ? 403 : 401 );
		wp_die( is_user_logged_in() ? 'No tienes permiso para ver este archivo.' : 'Inicia sesión para ver este archivo.', 'Mineros Summer Cup', array( 'response' => is_user_logged_in() ? 403 : 401 ) );
	}
	$meta = get_option( 'mcup_file_' . $fid );
	$path = mcup_private_dir() . '/' . basename( $meta['file'] );
	if ( ! file_exists( $path ) ) {
		status_header( 404 );
		exit;
	}
	nocache_headers();
	header( 'Content-Type: ' . $meta['type'] );
	header( 'Content-Disposition: inline; filename="' . str_replace( '"', '', $meta['name'] ) . '"' );
	header( 'Content-Length: ' . filesize( $path ) );
	header( 'X-Content-Type-Options: nosniff' );
	readfile( $path ); // phpcs:ignore
	exit;
}
add_action( 'init', 'mcup_servir_archivo' );

/* ---------- API REST ---------- */
function mcup_rest_routes() {
	$auth = function () {
		return '' !== mcup_rol();
	};
	register_rest_route( 'mcup/v1', '/snapshot', array( 'methods' => 'GET', 'callback' => 'mcup_rest_snapshot', 'permission_callback' => $auth ) );
	register_rest_route( 'mcup/v1', '/doc/(?P<col>[a-z]+)/(?P<id>[A-Za-z0-9_\-]+)', array(
		array( 'methods' => 'PUT', 'callback' => 'mcup_rest_put', 'permission_callback' => $auth ),
		array( 'methods' => 'DELETE', 'callback' => 'mcup_rest_delete', 'permission_callback' => $auth ),
	) );
	register_rest_route( 'mcup/v1', '/upload', array( 'methods' => 'POST', 'callback' => 'mcup_rest_upload', 'permission_callback' => $auth ) );
	register_rest_route( 'mcup/v1', '/users', array( 'methods' => 'GET', 'callback' => 'mcup_rest_users', 'permission_callback' => function () {
		return 'admin' === mcup_rol();
	} ) );
	register_rest_route( 'mcup/v1', '/mail', array( 'methods' => 'POST', 'callback' => 'mcup_rest_mail', 'permission_callback' => function () {
		return 'admin' === mcup_rol();
	} ) );
}
add_action( 'rest_api_init', 'mcup_rest_routes' );

function mcup_rest_snapshot() {
	$rol  = mcup_rol();
	$cols = array();
	foreach ( array_merge( MCUP_COLS, array( 'accesos' ) ) as $c ) {
		$cols[ $c ] = mcup_puede( $rol, $c, 'r' ) ? mcup_leer( $rol, $c ) : array();
	}
	$u = wp_get_current_user();
	if ( 'admin' !== $rol ) {
		$cols['accesos'] = array( array( 'id' => (string) $u->ID, 'rol' => mcup_rol_label( $rol ) ) );
	}
	return array(
		'rev'  => (int) get_option( 'mcup_rev', 0 ),
		'me'   => mcup_me_conf( $rol ),
		'cfg'  => mcup_get( 'config', 'torneo' ),
		'cols' => $cols,
	);
}

function mcup_rest_put( WP_REST_Request $req ) {
	$rol  = mcup_rol();
	$col  = $req['col'];
	$id   = $req['id'];
	$data = $req->get_json_params();
	if ( ! is_array( $data ) ) {
		return new WP_Error( 'mcup_bad', 'Datos no válidos.', array( 'status' => 400 ) );
	}
	if ( 'config' === $col ) {
		if ( 'admin' !== $rol || 'torneo' !== $id ) {
			return new WP_Error( 'mcup_forbidden', 'Solo un administrador cambia la configuración.', array( 'status' => 403 ) );
		}
		mcup_put( 'config', 'torneo', $data );
		return array( 'ok' => true );
	}
	if ( 'accesos' === $col ) {
		if ( 'admin' !== $rol ) {
			return new WP_Error( 'mcup_forbidden', 'Solo un administrador asigna roles.', array( 'status' => 403 ) );
		}
		return mcup_set_rol_por_label( (int) $id, (string) ( $data['rol'] ?? '' ) );
	}
	if ( ! in_array( $col, MCUP_COLS, true ) ) {
		return new WP_Error( 'mcup_bad', 'Colección desconocida.', array( 'status' => 400 ) );
	}
	$antes = 'consultas' === $col ? mcup_get( 'consultas', $id ) : null;
	$data = mcup_preparar_escritura( $rol, $col, $id, $data );
	if ( is_wp_error( $data ) ) {
		return $data;
	}
	if ( 'documentos' === $col ) {
		unset( $data['url'] );
	}
	if ( 'equipos' === $col && isset( $data['adultos'] ) && is_array( $data['adultos'] ) ) {
		if ( count( $data['adultos'] ) > MCUP_MAX_ADULTOS ) {
			return new WP_Error( 'mcup_bad', 'Máximo ' . MCUP_MAX_ADULTOS . ' adultos por equipo.', array( 'status' => 400 ) );
		}
		foreach ( $data['adultos'] as $k => $a ) {
			if ( ! empty( $a['cert']['asset'] ) ) {
				unset( $data['adultos'][ $k ]['cert']['url'] );
			}
		}
	}
	if ( 'escuelas' === $col && ! empty( $data['logo']['asset'] ) ) {
		unset( $data['logo']['url'] );
	}
	if ( 'escuelas' === $col && isset( $data['reg'] ) && is_array( $data['reg'] ) ) {
		foreach ( $data['reg'] as $k => $r ) {
			if ( ! empty( $r['asset'] ) ) {
				unset( $data['reg'][ $k ]['url'] );
			}
		}
	}
	mcup_put( $col, $id, $data );
	if ( 'consultas' === $col ) {
		mcup_consulta_despues( $antes, $data );
	}
	return array( 'ok' => true );
}

function mcup_rest_delete( WP_REST_Request $req ) {
	$rol = mcup_rol();
	$col = $req['col'];
	$id  = $req['id'];
	if ( 'accesos' === $col ) {
		if ( 'admin' !== $rol ) {
			return new WP_Error( 'mcup_forbidden', 'Solo un administrador quita accesos.', array( 'status' => 403 ) );
		}
		$u = get_userdata( (int) $id );
		if ( $u && ! user_can( $u, 'administrator' ) ) {
			$u->set_role( 'mcup_pendiente' );
			update_user_meta( $u->ID, 'mcup_estado', 'rechazado' );
		}
		return array( 'ok' => true );
	}
	if ( ! in_array( $col, MCUP_COLS, true ) || ! mcup_puede_borrar( $rol, $col, $id ) ) {
		return new WP_Error( 'mcup_forbidden', 'Tu rol no puede borrar esto.', array( 'status' => 403 ) );
	}
	mcup_del( $col, $id );
	return array( 'ok' => true );
}

function mcup_set_rol_por_label( $uid, $label ) {
	$u = get_userdata( $uid );
	if ( ! $u || user_can( $u, 'administrator' ) ) {
		return new WP_Error( 'mcup_bad', 'No se puede cambiar ese usuario.', array( 'status' => 400 ) );
	}
	$map = array( 'Administrador' => 'mcup_admin', 'Carga de datos' => 'mcup_carga', 'Inscripciones' => 'mcup_inscripciones', 'Planillero' => 'mcup_planillero', 'Escuela' => 'mcup_escuela', 'Visitante' => 'mcup_visitante' );
	if ( ! isset( $map[ $label ] ) ) {
		return new WP_Error( 'mcup_bad', 'Rol desconocido.', array( 'status' => 400 ) );
	}
	$u->set_role( $map[ $label ] );
	update_user_meta( $uid, 'mcup_estado', 'activo' );
	return array( 'ok' => true );
}

function mcup_rest_upload( WP_REST_Request $req ) {
	$rol = mcup_rol();
	if ( ! mcup_puede_subir( $rol ) ) {
		return new WP_Error( 'mcup_forbidden', 'Tu rol no puede subir archivos.', array( 'status' => 403 ) );
	}
	$files = $req->get_file_params();
	if ( empty( $files['file'] ) || ! empty( $files['file']['error'] ) ) {
		return new WP_Error( 'mcup_bad', 'No llegó el archivo.', array( 'status' => 400 ) );
	}
	$f    = $files['file'];
	$max  = 32 * 1024 * 1024;
	$ok   = array( 'pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'gif' => 'image/gif', 'txt' => 'text/plain', 'csv' => 'text/csv', 'md' => 'text/markdown' );
	$chk  = wp_check_filetype_and_ext( $f['tmp_name'], $f['name'], $ok );
	$ext  = strtolower( pathinfo( $f['name'], PATHINFO_EXTENSION ) );
	if ( $f['size'] > $max || ! isset( $ok[ $ext ] ) || ( $chk['ext'] && $chk['ext'] !== $ext && ! ( in_array( $chk['ext'], array( 'jpg', 'jpeg' ), true ) && in_array( $ext, array( 'jpg', 'jpeg' ), true ) ) ) ) {
		return new WP_Error( 'mcup_bad', 'Usa PDF, imagen o texto, de hasta 32 MB.', array( 'status' => 400 ) );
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
	update_option( 'mcup_file_' . $fid, array( 'file' => $file, 'name' => sanitize_file_name( $f['name'] ), 'type' => $ok[ $ext ], 'by' => get_current_user_id(), 'at' => time() ), false );
	return array( 'id' => $fid, 'url' => mcup_file_url( $fid ) );
}

function mcup_rest_users( WP_REST_Request $req ) {
	$q   = sanitize_text_field( (string) $req->get_param( 'q' ) );
	$ids = array_filter( array_map( 'absint', explode( ',', (string) $req->get_param( 'ids' ) ) ) );
	$args = array( 'number' => 20, 'fields' => array( 'ID', 'display_name', 'user_email' ) );
	if ( $ids ) {
		$args['include'] = $ids;
	} else {
		$args['search']         = '*' . $q . '*';
		$args['search_columns'] = array( 'display_name', 'user_email', 'user_login' );
	}
	$out = array();
	foreach ( get_users( $args ) as $u ) {
		$out[] = array( 'id' => (string) $u->ID, 'name' => $u->display_name . ' (' . $u->user_email . ')', 'isMe' => (int) $u->ID === get_current_user_id() );
	}
	return $out;
}

function mcup_rest_mail( WP_REST_Request $req ) {
	$p    = $req->get_json_params();
	$list = function ( $v ) {
		$v = is_array( $v ) ? $v : preg_split( '/[\s,;]+/', (string) $v );
		return array_values( array_filter( array_map( 'sanitize_email', $v ), 'is_email' ) );
	};
	$to   = $list( $p['to'] ?? array() );
	$bcc  = $list( $p['bcc'] ?? array() );
	if ( ! $to && ! $bcc ) {
		return new WP_Error( 'mcup_bad', 'Falta al menos un destinatario.', array( 'status' => 400 ) );
	}
	if ( count( $to ) + count( $bcc ) > 200 ) {
		return new WP_Error( 'mcup_bad', 'Máximo 200 destinatarios por envío.', array( 'status' => 400 ) );
	}
	$headers = array();
	foreach ( $bcc as $b ) {
		$headers[] = 'Bcc: ' . $b;
	}
	$ok = wp_mail( $to ? $to : get_option( 'admin_email' ), sanitize_text_field( $p['subject'] ?? '' ), sanitize_textarea_field( $p['body'] ?? '' ), $headers );
	return $ok ? array( 'ok' => true ) : new WP_Error( 'mcup_mail', 'El servidor de correo de WordPress no envió el mensaje.', array( 'status' => 500 ) );
}
