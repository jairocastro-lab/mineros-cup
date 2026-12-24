<?php
/**
 * Consultas de los equipos.
 * - Cualquiera las envía desde el sitio: [mineros_cup_consulta] en /mineroscup/consultas/.
 * - Una escuela con cuenta las envía y ve las respuestas en la intranet (sección Consultas).
 * - La organización las ve en el inicio de la intranet y las responde ahí; la respuesta llega
 *   por correo a quien consultó y queda visible en la intranet de la escuela.
 * Colección "consultas": {tema, asunto, nombre, email, telefono, escuela, escuelaNombre, origen,
 *   estado (Nueva|Respondida|Cerrada), mensajes[{de: escuela|organizacion, nombre, texto, fecha}], creada}
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function mcup_consulta_temas() {
	return array( 'Inscripción', 'Pago de la cuota', 'Jugadores y nómina', 'Documentos y certificados', 'Fixture y horarios', 'Reglamento y bases', 'Credenciales', 'Intranet y cuenta', 'Otro' );
}

function mcup_consultas_page_url() {
	$id = (int) get_option( 'mcup_consultas_page_id' );
	return $id ? (string) get_permalink( $id ) : '';
}

function mcup_consulta_txt( $s, $max = 160 ) {
	return mb_substr( trim( sanitize_text_field( (string) $s ) ), 0, $max );
}

/** Busca la escuela por correo del encargado o del segundo contacto. */
function mcup_escuela_por_correo( $correo ) {
	$correo = strtolower( (string) $correo );
	if ( ! $correo ) {
		return null;
	}
	foreach ( mcup_all( 'escuelas' ) as $e ) {
		$m = array( strtolower( (string) ( $e['email'] ?? '' ) ), strtolower( (string) ( $e['insc']['contacto2']['email'] ?? '' ) ) );
		if ( in_array( $correo, $m, true ) ) {
			return $e;
		}
	}
	return null;
}

function mcup_consulta_shortcode() {
	wp_enqueue_style( 'mcup' );
	$conf = array(
		'rest'    => esc_url_raw( rest_url( 'mcup/v1/consulta' ) ),
		'wpnonce' => wp_create_nonce( 'wp_rest' ),
		'nonce'   => wp_create_nonce( 'mcup_insc' ),
	);
	$intra = get_option( 'mcup_intranet_page_url', '' );
	$u     = wp_get_current_user();
	ob_start();
	?>
	<div class="mcup mcup-insc mcup-consulta" data-mcup-consulta>
		<div class="mi-wrap">
		<div class="mi-head"><p class="mi-kick">Mineros Summer Cup 2027</p><h1>Consultas</h1></div>
		<section class="mi-box">
			<p class="mi-lead">¿Tienes una duda sobre el torneo? Escríbenos y te respondemos por correo. Si tu escuela ya tiene cuenta, también verás la respuesta en la <?php echo $intra ? '<a href="' . esc_url( $intra ) . '">intranet</a>' : 'intranet'; ?>.</p>
			<form data-mc-form novalidate>
				<div class="mi-grid">
					<label class="mi-f">¿De qué se trata?<select name="tema" required><option value="">Elige un tema</option><?php foreach ( mcup_consulta_temas() as $t ) : ?><option><?php echo esc_html( $t ); ?></option><?php endforeach; ?></select></label>
					<label class="mi-f">Tu nombre<input name="nombre" type="text" required autocomplete="name" value="<?php echo esc_attr( $u->ID ? $u->display_name : '' ); ?>"></label>
					<label class="mi-f">Escuela<input name="escuela" type="text" autocomplete="organization" placeholder="Si aún no te inscribes, igual escríbela"></label>
					<label class="mi-f">Correo<input name="correo" type="email" required autocomplete="email" value="<?php echo esc_attr( $u->ID ? $u->user_email : '' ); ?>"></label>
					<label class="mi-f">Teléfono o WhatsApp (opcional)<input name="telefono" type="tel" autocomplete="tel"></label>
					<label class="mi-f mi-full">Asunto<input name="asunto" type="text" required maxlength="120" placeholder="En pocas palabras"></label>
					<label class="mi-f mi-full">Tu consulta<textarea name="mensaje" rows="6" required maxlength="3000"></textarea></label>
				</div>
				<label class="mi-hp" aria-hidden="true">Web<input name="web" tabindex="-1" autocomplete="off"></label>
				<p class="mi-err" data-mc-err hidden></p>
				<p><button type="submit" class="mc-btn mc-cta">Enviar consulta</button></p>
			</form>
			<div class="mp-ok" data-mc-ok hidden></div>
		</section>
		</div>
		<script type="application/json" class="mcup-consulta-json"><?php echo wp_json_encode( $conf, JSON_HEX_TAG | JSON_HEX_AMP ); ?></script>
		<script>
		(function(){
			var root=document.currentScript.closest('[data-mcup-consulta]'),C=JSON.parse(root.querySelector('.mcup-consulta-json').textContent);
			var f=root.querySelector('[data-mc-form]'),err=root.querySelector('[data-mc-err]'),ok=root.querySelector('[data-mc-ok]');
			f.addEventListener('submit',function(ev){
				ev.preventDefault();err.hidden=true;
				var msg=!f.tema.value?'Elige de qué se trata tu consulta.':!f.nombre.value.trim()?'Escribe tu nombre.':!/\S+@\S+\.\S+/.test(f.correo.value)?'Escribe un correo válido: ahí te llegará la respuesta.':!f.asunto.value.trim()?'Escribe el asunto.':f.mensaje.value.trim().length<5?'Escribe tu consulta.':'';
				if(msg){err.textContent=msg;err.hidden=false;return}
				var fd=new FormData(f);fd.append('nonce',C.nonce);
				var b=f.querySelector('button[type=submit]');b.disabled=true;b.textContent='Enviando…';
				fetch(C.rest,{method:'POST',body:fd,headers:{'X-WP-Nonce':C.wpnonce},credentials:'same-origin'}).then(function(r){return r.json().then(function(j){return {ok:r.ok,j:j}})}).then(function(x){
					if(!x.ok)throw new Error(x.j&&x.j.message||'No se pudo enviar.');
					f.hidden=true;ok.hidden=false;ok.innerHTML='<h3>¡Consulta enviada!</h3><p>Tu número es <b></b>. Te responderemos a <b></b>.</p>';var bs=ok.querySelectorAll('b');bs[0].textContent=x.j.numero;bs[1].textContent=f.correo.value;
				}).catch(function(e){err.textContent=e.message;err.hidden=false;b.disabled=false;b.textContent='Enviar consulta'});
			});
		})();
		</script>
	</div>
	<?php
	return ob_get_clean();
}
add_shortcode( 'mineros_cup_consulta', 'mcup_consulta_shortcode' );

function mcup_consulta_routes() {
	register_rest_route( 'mcup/v1', '/consulta', array( 'methods' => 'POST', 'callback' => 'mcup_consulta_enviar', 'permission_callback' => '__return_true' ) );
}
add_action( 'rest_api_init', 'mcup_consulta_routes' );

function mcup_consulta_numero() {
	$n = (int) get_option( 'mcup_consulta_n', 0 ) + 1;
	update_option( 'mcup_consulta_n', $n, false );
	return 'C-' . str_pad( (string) $n, 3, '0', STR_PAD_LEFT );
}

function mcup_consulta_enviar( WP_REST_Request $req ) {
	if ( ! wp_verify_nonce( (string) $req->get_param( 'nonce' ), 'mcup_insc' ) ) {
		return new WP_Error( 'mcup_expirado', 'La página estuvo abierta mucho tiempo. Recárgala e inténtalo de nuevo.', array( 'status' => 403 ) );
	}
	if ( '' !== (string) $req->get_param( 'web' ) ) {
		return new WP_Error( 'mcup_bad', 'No se pudo enviar.', array( 'status' => 400 ) );
	}
	$k = mcup_insc_ip_key( 'consulta' );
	$n = (int) get_transient( $k );
	if ( $n >= 8 ) {
		return new WP_Error( 'mcup_limite', 'Enviaste muchas consultas seguidas. Espera una hora o escríbenos por correo.', array( 'status' => 429 ) );
	}
	set_transient( $k, $n + 1, HOUR_IN_SECONDS );
	$tema    = (string) $req->get_param( 'tema' );
	$nombre  = mcup_consulta_txt( $req->get_param( 'nombre' ), 100 );
	$correo  = strtolower( sanitize_email( (string) $req->get_param( 'correo' ) ) );
	$asunto  = mcup_consulta_txt( $req->get_param( 'asunto' ), 120 );
	$mensaje = mb_substr( trim( sanitize_textarea_field( (string) $req->get_param( 'mensaje' ) ) ), 0, 3000 );
	if ( ! in_array( $tema, mcup_consulta_temas(), true ) || ! $nombre || ! is_email( $correo ) || ! $asunto || mb_strlen( $mensaje ) < 5 ) {
		return new WP_Error( 'mcup_bad', 'Completa el tema, tu nombre, un correo válido, el asunto y la consulta.', array( 'status' => 400 ) );
	}
	$esc = null;
	if ( 'escuela' === mcup_rol() && mcup_mi_escuela() ) {
		$esc = mcup_get( 'escuelas', mcup_mi_escuela() );
		if ( $esc ) {
			$esc['id'] = mcup_mi_escuela();
		}
	}
	if ( ! $esc ) {
		$esc = mcup_escuela_por_correo( $correo );
	}
	$num = mcup_consulta_numero();
	$doc = array(
		'numero'        => $num,
		'tema'          => $tema,
		'asunto'        => $asunto,
		'nombre'        => $nombre,
		'email'         => $correo,
		'telefono'      => mcup_consulta_txt( $req->get_param( 'telefono' ), 40 ),
		'escuela'       => $esc ? $esc['id'] : '',
		'escuelaNombre' => $esc ? (string) ( $esc['nombre'] ?? '' ) : mcup_consulta_txt( $req->get_param( 'escuela' ), 120 ),
		'origen'        => 'Sitio web',
		'estado'        => 'Nueva',
		'mensajes'      => array( array( 'de' => 'escuela', 'nombre' => $nombre, 'texto' => $mensaje, 'fecha' => current_time( 'Y-m-d H:i' ) ) ),
		'creada'        => current_time( 'Y-m-d H:i' ),
		'act'           => time() * 1000,
	);
	mcup_put( 'consultas', 'cq' . strtolower( wp_generate_password( 10, false ) ), $doc );
	mcup_consulta_avisar_org( $doc, $mensaje );
	wp_mail( $correo, mcup_torneo_nombre() . ': recibimos tu consulta ' . $num, "Hola " . $nombre . ",\n\nRecibimos tu consulta " . $num . ' sobre "' . $tema . '": ' . $asunto . ".\nTe responderemos a este correo lo antes posible.\n\nClub Deportes Lota Schwager", mcup_reply_to() );
	return array( 'ok' => true, 'numero' => $num );
}

function mcup_torneo_nombre() {
	$cfg = mcup_get( 'config', 'torneo' );
	return is_array( $cfg ) && ! empty( $cfg['nombre'] ) ? $cfg['nombre'] : 'Mineros Summer Cup 2027';
}

function mcup_consulta_avisar_org( $doc, $texto ) {
	$admin = array_unique( array_filter( array( get_option( 'admin_email' ), get_option( 'mcup_c_correo', '' ) ) ) );
	wp_mail( $admin, 'Mineros Summer Cup: consulta ' . ( $doc['numero'] ?? '' ) . ' – ' . ( $doc['tema'] ?? '' ), ( $doc['nombre'] ?? '' ) . ( ! empty( $doc['escuelaNombre'] ) ? ' (' . $doc['escuelaNombre'] . ')' : '' ) . ' · ' . ( $doc['email'] ?? '' ) . "\nAsunto: " . ( $doc['asunto'] ?? '' ) . "\n\n" . $texto . "\n\nRespóndela en la intranet, sección Consultas:\n" . get_option( 'mcup_intranet_page_url', '' ) );
}

/**
 * Escritura de consultas desde la intranet.
 * La escuela crea consultas de su escuela y agrega mensajes a las suyas; no cambia nada más.
 * La organización responde agregando mensajes y cambia el estado.
 */
function mcup_consulta_preparar( $rol, $id, $data, $prev ) {
	$u     = wp_get_current_user();
	$ahora = current_time( 'Y-m-d H:i' );
	$msgs  = array_values( array_filter( (array) ( $data['mensajes'] ?? array() ), 'is_array' ) );
	if ( 'escuela' === $rol ) {
		$mia = mcup_mi_escuela();
		if ( $prev ) {
			if ( ( $prev['escuela'] ?? '' ) !== $mia ) {
				return new WP_Error( 'mcup_forbidden', 'Solo puedes responder consultas de tu escuela.', array( 'status' => 403 ) );
			}
			$nuevos = array_slice( $msgs, count( (array) ( $prev['mensajes'] ?? array() ) ) );
			$out    = $prev;
			foreach ( $nuevos as $m ) {
				$t = mb_substr( trim( sanitize_textarea_field( (string) ( $m['texto'] ?? '' ) ) ), 0, 3000 );
				if ( '' !== $t ) {
					$out['mensajes'][] = array( 'de' => 'escuela', 'nombre' => $u->display_name, 'texto' => $t, 'fecha' => $ahora );
					$out['estado']     = 'Nueva';
				}
			}
			$out['act'] = time() * 1000;
			return $out;
		}
		$esc   = mcup_get( 'escuelas', $mia );
		$texto = mb_substr( trim( sanitize_textarea_field( (string) ( $msgs[0]['texto'] ?? '' ) ) ), 0, 3000 );
		$tema  = (string) ( $data['tema'] ?? '' );
		if ( '' === $texto || ! in_array( $tema, mcup_consulta_temas(), true ) ) {
			return new WP_Error( 'mcup_bad', 'Elige el tema y escribe tu consulta.', array( 'status' => 400 ) );
		}
		return array(
			'numero'        => mcup_consulta_numero(),
			'tema'          => $tema,
			'asunto'        => mcup_consulta_txt( $data['asunto'] ?? '', 120 ) ?: $tema,
			'nombre'        => $u->display_name,
			'email'         => strtolower( $u->user_email ),
			'telefono'      => mcup_consulta_txt( $data['telefono'] ?? ( $esc['telefono'] ?? '' ), 40 ),
			'escuela'       => $mia,
			'escuelaNombre' => (string) ( $esc['nombre'] ?? '' ),
			'origen'        => 'Intranet',
			'estado'        => 'Nueva',
			'mensajes'      => array( array( 'de' => 'escuela', 'nombre' => $u->display_name, 'texto' => $texto, 'fecha' => $ahora ) ),
			'creada'        => $ahora,
			'act'           => time() * 1000,
		);
	}
	// organización
	if ( ! $prev ) {
		$data['numero']   = mcup_consulta_numero();
		$data['creada']   = $ahora;
		$data['origen']   = $data['origen'] ?? 'Organización';
		$data['estado']   = $data['estado'] ?? 'Nueva';
		$data['mensajes'] = $msgs;
		return $data;
	}
	$out   = $prev;
	$antes = count( (array) ( $prev['mensajes'] ?? array() ) );
	foreach ( array_slice( $msgs, $antes ) as $m ) {
		$t = mb_substr( trim( sanitize_textarea_field( (string) ( $m['texto'] ?? '' ) ) ), 0, 5000 );
		if ( '' !== $t ) {
			$out['mensajes'][] = array( 'de' => 'organizacion', 'nombre' => $u->display_name, 'texto' => $t, 'fecha' => $ahora );
			$out['estado']     = 'Respondida';
		}
	}
	if ( isset( $data['estado'] ) && in_array( $data['estado'], array( 'Nueva', 'Respondida', 'Cerrada' ), true ) && count( (array) $out['mensajes'] ) === $antes ) {
		$out['estado'] = $data['estado'];
	}
	foreach ( array( 'tema', 'nota' ) as $f ) {
		if ( isset( $data[ $f ] ) ) {
			$out[ $f ] = $data[ $f ];
		}
	}
	$out['act'] = time() * 1000;
	return $out;
}

/** Después de guardar: avisa por correo los mensajes nuevos. */
function mcup_consulta_despues( $prev, $doc ) {
	$antes = $prev ? count( (array) ( $prev['mensajes'] ?? array() ) ) : 0;
	foreach ( array_slice( (array) ( $doc['mensajes'] ?? array() ), $antes ) as $m ) {
		if ( 'organizacion' === ( $m['de'] ?? '' ) && ! empty( $doc['email'] ) ) {
			$intra = get_option( 'mcup_intranet_page_url', '' );
			wp_mail(
				$doc['email'],
				mcup_torneo_nombre() . ': respuesta a tu consulta ' . ( $doc['numero'] ?? '' ),
				'Hola ' . ( $doc['nombre'] ?? '' ) . ",\n\nRespuesta a tu consulta \"" . ( $doc['asunto'] ?? '' ) . "\":\n\n" . $m['texto'] . "\n\n" . ( $doc['escuela'] && $intra ? 'También puedes verla y seguir la conversación en la intranet, sección Consultas: ' . $intra . "\n" : 'Si necesitas algo más, responde este correo o envía otra consulta.' . "\n" ) . "\n" . ( $m['nombre'] ?? '' ) . "\nOrganización " . mcup_torneo_nombre(),
				array( 'Reply-To: ' . ( get_option( 'mcup_c_correo', '' ) ? get_option( 'mcup_c_correo' ) : get_option( 'admin_email' ) ) )
			);
		} elseif ( 'escuela' === ( $m['de'] ?? '' ) ) {
			mcup_consulta_avisar_org( $doc, (string) ( $m['texto'] ?? '' ) );
		}
	}
}
