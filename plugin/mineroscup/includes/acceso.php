<?php
/**
 * Registro previo, aprobación y roles de la Mineros Summer Cup.
 * Usa las cuentas de usuario de WordPress: quien se registra queda "Pendiente"
 * hasta que un administrador lo aprueba y le asigna un rol.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Roles del torneo: clave => [nombre, descripción, permisos]. */
function mcup_roles() {
	return array(
		'mcup_admin'         => array( 'Administrador Mineros Summer Cup', 'Ve y edita todo, incluido presupuesto y correos. Aprueba registros y asigna roles.', array( 'mcup_ver', 'mcup_editar', 'mcup_resultados', 'mcup_inscripciones', 'mcup_documentos', 'mcup_finanzas', 'mcup_aprobar' ) ),
		'mcup_carga'         => array( 'Carga de datos', 'Edita escuelas, equipos, fixture, avisos y documentos. No ve presupuesto.', array( 'mcup_ver', 'mcup_editar', 'mcup_resultados', 'mcup_documentos' ) ),
		'mcup_inscripciones' => array( 'Inscripciones', 'Revisa y aprueba inscripciones de equipos y jugadores y sus documentos.', array( 'mcup_ver', 'mcup_inscripciones', 'mcup_documentos' ) ),
		'mcup_planillero'    => array( 'Planillero', 'Carga resultados y planillas de los partidos que tiene asignados.', array( 'mcup_ver', 'mcup_resultados' ) ),
		'mcup_escuela'       => array( 'Escuela (delegado)', 'Inscribe a su escuela, sus equipos y jugadores y sube sus documentos. Solo ve lo de su escuela.', array( 'mcup_ver', 'mcup_mi_escuela' ) ),
		'mcup_visitante'     => array( 'Visitante', 'Consulta la información interna, sin editar.', array( 'mcup_ver' ) ),
	);
}

/** Roles que una persona puede pedir al registrarse (Administrador solo lo asigna otro admin). */
function mcup_roles_solicitables() {
	$r = mcup_roles();
	unset( $r['mcup_admin'] );
	return $r;
}

function mcup_install_roles() {
	add_role( 'mcup_pendiente', 'Mineros Summer Cup: pendiente', array( 'read' => false ) );
	foreach ( mcup_roles() as $key => $def ) {
		remove_role( $key );
		$caps = array( 'read' => true );
		foreach ( $def[2] as $c ) {
			$caps[ $c ] = true;
		}
		add_role( $key, $def[0], $caps );
	}
	$admin = get_role( 'administrator' );
	if ( $admin ) {
		foreach ( mcup_roles()['mcup_admin'][2] as $c ) {
			$admin->add_cap( $c );
		}
	}
}

function mcup_estado( $user_id ) {
	return get_user_meta( $user_id, 'mcup_estado', true );
}

/* ---------- Formulario de registro: [mineros_cup_registro] ---------- */
function mcup_registro_shortcode() {
	wp_enqueue_style( 'mcup' );
	if ( is_user_logged_in() ) {
		$u = wp_get_current_user();
		if ( 'pendiente' === mcup_estado( $u->ID ) ) {
			return '<div class="mcup mcup-form"><p class="mc-ok">Tu solicitud está pendiente de aprobación. Te avisaremos por correo.</p></div>';
		}
		return '<div class="mcup mcup-form"><p>Ya tienes una cuenta activa como <strong>' . esc_html( $u->display_name ) . '</strong>.</p></div>';
	}
	$msg  = '';
	$vals = array( 'nombre' => '', 'correo' => '', 'telefono' => '', 'organizacion' => '', 'rol' => 'mcup_escuela', 'motivo' => '' );
	if ( 'POST' === $_SERVER['REQUEST_METHOD'] && isset( $_POST['mcup_registro'] ) ) {
		$res = mcup_procesar_registro();
		if ( true === $res ) {
			return '<div class="mcup mcup-form"><p class="mc-ok"><strong>¡Solicitud enviada!</strong> La organización revisará tus datos. Cuando te aprueben recibirás un correo para crear tu contraseña.</p></div>';
		}
		$msg = '<p class="mc-err">' . esc_html( $res ) . '</p>';
		foreach ( $vals as $k => $v ) {
			$vals[ $k ] = isset( $_POST[ 'mcup_' . $k ] ) ? sanitize_text_field( wp_unslash( $_POST[ 'mcup_' . $k ] ) ) : $v;
		}
	}
	$opts = '';
	foreach ( mcup_roles_solicitables() as $k => $def ) {
		$opts .= '<option value="' . esc_attr( $k ) . '"' . selected( $vals['rol'], $k, false ) . '>' . esc_html( $def[0] ) . '</option>';
	}
	ob_start();
	?>
	<div class="mcup mcup-form">
		<h2>Acceso a la intranet</h2>
		<p>Para la organización, el staff y los delegados de escuelas ya inscritas. La organización aprueba cada solicitud antes de activarla.</p>
		<?php $insc = get_option( 'mcup_insc_page_url', '' ); if ( $insc && function_exists( 'mcup_insc_abiertas' ) && mcup_insc_abiertas() ) : ?>
		<p class="mc-callout"><strong>¿Quieres inscribir a tu escuela?</strong> No necesitas este formulario: <a href="<?php echo esc_url( $insc ); ?>">usa la inscripción de escuelas</a>. Ahí registras equipos, jugadores y adultos, y la cuenta del encargado se crea sola.</p>
		<?php endif; ?>
		<?php echo $msg; // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<form method="post" novalidate>
			<?php wp_nonce_field( 'mcup_registro', 'mcup_nonce' ); ?>
			<input type="hidden" name="mcup_registro" value="1">
			<p class="mc-hp" aria-hidden="true"><label>No llenar <input type="text" name="mcup_web" tabindex="-1" autocomplete="off"></label></p>
			<p><label for="mcup_nombre">Nombre y apellido</label><input id="mcup_nombre" name="mcup_nombre" required value="<?php echo esc_attr( $vals['nombre'] ); ?>" autocomplete="name"></p>
			<p><label for="mcup_correo">Correo</label><input id="mcup_correo" name="mcup_correo" type="email" required value="<?php echo esc_attr( $vals['correo'] ); ?>" autocomplete="email"></p>
			<p><label for="mcup_telefono">Teléfono</label><input id="mcup_telefono" name="mcup_telefono" type="tel" value="<?php echo esc_attr( $vals['telefono'] ); ?>" autocomplete="tel"></p>
			<p><label for="mcup_organizacion">Escuela de fútbol o cargo</label><input id="mcup_organizacion" name="mcup_organizacion" required value="<?php echo esc_attr( $vals['organizacion'] ); ?>"></p>
			<p><label for="mcup_rol">Acceso que solicitas</label><select id="mcup_rol" name="mcup_rol"><?php echo $opts; // phpcs:ignore ?></select></p>
			<p><label for="mcup_motivo">Comentario (opcional)</label><textarea id="mcup_motivo" name="mcup_motivo" rows="3"><?php echo esc_textarea( $vals['motivo'] ); ?></textarea></p>
			<p class="mc-check"><label><input type="checkbox" name="mcup_acepto" value="1" required> Acepto que la organización use estos datos solo para gestionar la Mineros Summer Cup 2027.</label></p>
			<p><button type="submit" class="mc-btn">Enviar solicitud</button></p>
		</form>
		<p>¿Ya tienes cuenta? <a href="<?php echo esc_url( wp_login_url( get_permalink() ) ); ?>">Inicia sesión</a></p>
	</div>
	<?php
	return ob_get_clean();
}
add_shortcode( 'mineros_cup_registro', 'mcup_registro_shortcode' );

/** Devuelve true si se creó la solicitud, o un mensaje de error. */
function mcup_procesar_registro() {
	if ( ! isset( $_POST['mcup_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['mcup_nonce'] ), 'mcup_registro' ) ) {
		return 'La página expiró. Recárgala e inténtalo de nuevo.';
	}
	if ( ! empty( $_POST['mcup_web'] ) ) {
		return 'No se pudo enviar la solicitud.';
	}
	$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$key = 'mcup_reg_' . md5( $ip );
	$n   = (int) get_transient( $key );
	if ( $n >= 5 ) {
		return 'Demasiadas solicitudes desde esta conexión. Inténtalo en una hora.';
	}
	$f = function ( $k ) {
		return isset( $_POST[ 'mcup_' . $k ] ) ? sanitize_text_field( wp_unslash( $_POST[ 'mcup_' . $k ] ) ) : '';
	};
	$nombre = $f( 'nombre' );
	$correo = sanitize_email( $f( 'correo' ) );
	$org    = $f( 'organizacion' );
	$rol    = $f( 'rol' );
	$motivo = isset( $_POST['mcup_motivo'] ) ? sanitize_textarea_field( wp_unslash( $_POST['mcup_motivo'] ) ) : '';
	if ( '' === $nombre || '' === $org ) {
		return 'Completa tu nombre y tu escuela o cargo.';
	}
	if ( ! is_email( $correo ) ) {
		return 'Revisa el correo: no parece válido.';
	}
	if ( empty( $_POST['mcup_acepto'] ) ) {
		return 'Debes aceptar el uso de tus datos para el torneo.';
	}
	if ( ! array_key_exists( $rol, mcup_roles_solicitables() ) ) {
		$rol = 'mcup_visitante';
	}
	if ( email_exists( $correo ) ) {
		return 'Ese correo ya está registrado. Inicia sesión o recupera tu contraseña.';
	}
	$base  = sanitize_user( strtolower( strstr( $correo, '@', true ) ), true );
	$login = $base ? $base : 'mcup';
	$i     = 1;
	while ( username_exists( $login ) ) {
		$login = $base . ( ++$i );
	}
	$id = wp_insert_user(
		array(
			'user_login'   => $login,
			'user_email'   => $correo,
			'user_pass'    => wp_generate_password( 24 ),
			'display_name' => $nombre,
			'first_name'   => $nombre,
			'role'         => 'mcup_pendiente',
		)
	);
	if ( is_wp_error( $id ) ) {
		return 'No se pudo crear la solicitud: ' . $id->get_error_message();
	}
	update_user_meta( $id, 'mcup_estado', 'pendiente' );
	update_user_meta( $id, 'mcup_rol_solicitado', $rol );
	update_user_meta( $id, 'mcup_organizacion', $org );
	update_user_meta( $id, 'mcup_telefono', $f( 'telefono' ) );
	update_user_meta( $id, 'mcup_motivo', $motivo );
	update_user_meta( $id, 'mcup_solicitado', current_time( 'mysql' ) );
	set_transient( $key, $n + 1, HOUR_IN_SECONDS );

	$roles = mcup_roles();
	wp_mail(
		get_option( 'admin_email' ),
		'Mineros Summer Cup: nueva solicitud de acceso',
		sprintf( "%s (%s) pide acceso como %s.\nEscuela o cargo: %s\n\nRevisa y aprueba en: %s", $nombre, $correo, $roles[ $rol ][0], $org, admin_url( 'admin.php?page=mcup-accesos' ) )
	);
	return true;
}

/** Quien está pendiente o rechazado no puede iniciar sesión. */
function mcup_bloquear_pendientes( $user ) {
	if ( $user instanceof WP_User ) {
		$e = mcup_estado( $user->ID );
		if ( 'pendiente' === $e ) {
			return new WP_Error( 'mcup_pendiente', 'Tu cuenta de la Mineros Summer Cup aún está pendiente de aprobación.' );
		}
		if ( 'rechazado' === $e ) {
			return new WP_Error( 'mcup_rechazado', 'Tu solicitud de acceso a la Mineros Summer Cup no fue aprobada.' );
		}
	}
	return $user;
}
add_filter( 'wp_authenticate_user', 'mcup_bloquear_pendientes' );

/* ---------- Administrador: Mineros Summer Cup > Accesos ---------- */
function mcup_accesos_menu() {
	add_menu_page( 'Mineros Summer Cup', 'Mineros Summer Cup', 'mcup_ver', 'mcup', 'mcup_panel_admin', 'dashicons-awards', 26 );
	$pend = count( get_users( array( 'meta_key' => 'mcup_estado', 'meta_value' => 'pendiente', 'fields' => 'ID' ) ) );
	add_submenu_page( 'mcup', 'Accesos', 'Accesos' . ( $pend ? ' <span class="awaiting-mod">' . $pend . '</span>' : '' ), 'mcup_aprobar', 'mcup-accesos', 'mcup_accesos_page' );
}
add_action( 'admin_menu', 'mcup_accesos_menu' );

function mcup_panel_admin() {
	echo '<div class="wrap"><h1>Mineros Summer Cup</h1><p>Usa <strong>Accesos</strong> para aprobar registros. La intranet del torneo se muestra en la página donde pongas <code>[mineros_cup_intranet]</code>.</p></div>';
}

function mcup_accesos_acciones() {
	if ( ! isset( $_POST['mcup_accion'] ) || ! current_user_can( 'mcup_aprobar' ) ) {
		return '';
	}
	check_admin_referer( 'mcup_accesos' );
	$uid    = absint( $_POST['mcup_uid'] ?? 0 );
	$accion = sanitize_key( $_POST['mcup_accion'] );
	$rol    = sanitize_key( $_POST['mcup_rol'] ?? '' );
	$user   = get_userdata( $uid );
	if ( ! $user || user_can( $user, 'administrator' ) ) {
		return '<div class="notice notice-error"><p>No se puede cambiar ese usuario.</p></div>';
	}
	$roles = mcup_roles();
	if ( 'aprobar' === $accion && isset( $roles[ $rol ] ) ) {
		$was = mcup_estado( $uid );
		$user->set_role( $rol );
		if ( 'mcup_escuela' === $rol ) {
			$eid = sanitize_text_field( wp_unslash( $_POST['mcup_esc'] ?? '' ) );
			if ( '' === $eid || 'nueva' === $eid || ! mcup_get( 'escuelas', $eid ) ) {
				$eid = 'es' . strtolower( wp_generate_password( 10, false ) );
				mcup_put( 'escuelas', $eid, array(
					'nombre'    => get_user_meta( $uid, 'mcup_organizacion', true ) ?: $user->display_name,
					'encargado' => $user->display_name,
					'telefono'  => get_user_meta( $uid, 'mcup_telefono', true ),
					'email'     => $user->user_email,
					'estado'    => 'Interesada',
					'act'       => time() * 1000,
				) );
			}
			update_user_meta( $uid, 'mcup_escuela_id', $eid );
		}
		update_user_meta( $uid, 'mcup_estado', 'activo' );
		update_user_meta( $uid, 'mcup_aprobado_por', get_current_user_id() );
		if ( 'activo' !== $was ) {
			wp_new_user_notification( $uid, null, 'user' );
		}
		return '<div class="notice notice-success"><p>' . esc_html( $user->display_name ) . ' quedó como ' . esc_html( $roles[ $rol ][0] ) . '.' . ( 'activo' !== $was ? ' Le enviamos un correo para crear su contraseña.' : '' ) . '</p></div>';
	}
	if ( 'rechazar' === $accion ) {
		$user->set_role( 'mcup_pendiente' );
		update_user_meta( $uid, 'mcup_estado', 'rechazado' );
		return '<div class="notice notice-warning"><p>Se rechazó la solicitud de ' . esc_html( $user->display_name ) . '.</p></div>';
	}
	if ( 'quitar' === $accion ) {
		$user->set_role( 'mcup_pendiente' );
		update_user_meta( $uid, 'mcup_estado', 'rechazado' );
		return '<div class="notice notice-warning"><p>Se quitó el acceso a ' . esc_html( $user->display_name ) . '.</p></div>';
	}
	return '';
}

function mcup_accesos_page() {
	if ( ! current_user_can( 'mcup_aprobar' ) ) {
		return;
	}
	$notice = mcup_accesos_acciones();
	$roles  = mcup_roles();
	$escuelas = function_exists( 'mcup_all' ) ? mcup_all( 'escuelas' ) : array();
	usort( $escuelas, function ( $a, $b ) {
		return strcmp( $a['nombre'] ?? '', $b['nombre'] ?? '' );
	} );
	$grupos = array(
		'pendiente' => 'Solicitudes pendientes',
		'activo'    => 'Personas con acceso',
		'rechazado' => 'Rechazados o sin acceso',
	);
	echo '<div class="wrap"><h1>Mineros Summer Cup: accesos</h1>' . $notice; // phpcs:ignore
	echo '<p>Página de registro: pon <code>[mineros_cup_registro]</code> en una página pública. Los roles:</p><ul style="list-style:disc;margin-left:20px">';
	foreach ( $roles as $def ) {
		echo '<li><strong>' . esc_html( $def[0] ) . '</strong>: ' . esc_html( $def[1] ) . '</li>';
	}
	echo '</ul>';
	foreach ( $grupos as $estado => $titulo ) {
		$users = get_users( array( 'meta_key' => 'mcup_estado', 'meta_value' => $estado, 'orderby' => 'registered', 'order' => 'DESC' ) );
		echo '<h2>' . esc_html( $titulo ) . ' (' . count( $users ) . ')</h2>';
		if ( ! $users ) {
			echo '<p>Nadie por ahora.</p>';
			continue;
		}
		echo '<table class="widefat striped"><thead><tr><th>Nombre</th><th>Correo</th><th>Teléfono</th><th>Escuela o cargo</th><th>Pidió</th><th>Rol</th><th>Acción</th></tr></thead><tbody>';
		foreach ( $users as $u ) {
			$pidio  = get_user_meta( $u->ID, 'mcup_rol_solicitado', true );
			$actual = array_values( array_intersect( $u->roles, array_keys( $roles ) ) );
			$sel    = $actual ? $actual[0] : ( $pidio ? $pidio : 'mcup_visitante' );
			$opts   = '';
			foreach ( $roles as $k => $def ) {
				$opts .= '<option value="' . esc_attr( $k ) . '"' . selected( $sel, $k, false ) . '>' . esc_html( $def[0] ) . '</option>';
			}
			$motivo = get_user_meta( $u->ID, 'mcup_motivo', true );
			$miE    = get_user_meta( $u->ID, 'mcup_escuela_id', true );
			$eopts  = '<option value="nueva">Crear ficha nueva con su escuela</option>';
			foreach ( $escuelas as $e ) {
				$eopts .= '<option value="' . esc_attr( $e['id'] ) . '"' . selected( $miE, $e['id'], false ) . '>' . esc_html( $e['nombre'] ?? $e['id'] ) . '</option>';
			}
			echo '<tr><td>' . esc_html( $u->display_name ) . ( $motivo ? '<br><small>' . esc_html( $motivo ) . '</small>' : '' ) . '</td><td>' . esc_html( $u->user_email ) . '</td><td>' . esc_html( get_user_meta( $u->ID, 'mcup_telefono', true ) ) . '</td><td>' . esc_html( get_user_meta( $u->ID, 'mcup_organizacion', true ) ) . '</td><td>' . esc_html( isset( $roles[ $pidio ] ) ? $roles[ $pidio ][0] : '—' ) . '</td>';
			echo '<td><form method="post" style="display:flex;gap:6px;flex-wrap:wrap">' . wp_nonce_field( 'mcup_accesos', '_wpnonce', true, false ) . '<input type="hidden" name="mcup_uid" value="' . esc_attr( $u->ID ) . '"><select name="mcup_rol">' . $opts . '</select><label style="width:100%">Si es Escuela: <select name="mcup_esc">' . $eopts . '</select></label></td><td>'; // phpcs:ignore
			echo '<button class="button button-primary" name="mcup_accion" value="aprobar">' . ( 'activo' === $estado ? 'Cambiar rol' : 'Aprobar' ) . '</button> ';
			echo '<button class="button" name="mcup_accion" value="' . ( 'activo' === $estado ? 'quitar' : 'rechazar' ) . '">' . ( 'activo' === $estado ? 'Quitar acceso' : 'Rechazar' ) . '</button></form></td></tr>';
		}
		echo '</tbody></table>';
	}
	echo '</div>';
}
