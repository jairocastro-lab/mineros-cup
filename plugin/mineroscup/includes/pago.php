<?php
/**
 * Pago de inscripción: [mineros_cup_pago], en /mineroscup/pago/.
 * Muestra la cuota, cómo pagar (datos de transferencia y/o un enlace de pago en línea que el club
 * configura en Ajustes) y un formulario para que la escuela envíe su comprobante con su folio.
 * El comprobante queda privado en la ficha de la escuela ("Registro de equipos" > Comprobante de pago)
 * para que la organización lo revise y registre el monto pagado.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function mcup_pago_cuota() {
	$cfg = mcup_get( 'config', 'torneo' );
	return (int) ( is_array( $cfg ) ? ( $cfg['cuota'] ?? 0 ) : 0 );
}

function mcup_plata( $n ) {
	return '$' . number_format( (float) $n, 0, ',', '.' );
}

function mcup_pago_page_url() {
	$id = (int) get_option( 'mcup_pago_page_id' );
	return $id ? (string) get_permalink( $id ) : '';
}

/** Ajustes de pago. */
function mcup_pago_settings() {
	register_setting( 'mcup', 'mcup_pago_transf', array( 'type' => 'string', 'sanitize_callback' => 'sanitize_textarea_field', 'default' => '' ) );
	register_setting( 'mcup', 'mcup_pago_enlace', array( 'type' => 'string', 'sanitize_callback' => 'esc_url_raw', 'default' => '' ) );
	register_setting( 'mcup', 'mcup_pago_enlace_txt', array( 'type' => 'string', 'sanitize_callback' => 'sanitize_text_field', 'default' => '' ) );
	register_setting( 'mcup', 'mcup_pago_nota', array( 'type' => 'string', 'sanitize_callback' => 'sanitize_textarea_field', 'default' => 'Adicionalmente, se entregará de manera oportuna otro método de pago.' ) );
}
add_action( 'admin_init', 'mcup_pago_settings' );

function mcup_pago_ajustes_html() {
	?>
	<tr><th scope="row"><label for="mcup_pago_transf">Pago de inscripción: datos de transferencia</label></th>
	<td><textarea class="large-text" rows="6" id="mcup_pago_transf" name="mcup_pago_transf" placeholder="Banco:&#10;Tipo de cuenta:&#10;Número de cuenta:&#10;Titular:&#10;RUT:&#10;Correo para el comprobante:"><?php echo esc_textarea( get_option( 'mcup_pago_transf', '' ) ); ?></textarea>
	<p class="description">Se muestran tal cual en la página <a href="<?php echo esc_url( mcup_pago_page_url() ); ?>">Pago de inscripción</a>. Si lo dejas vacío, la página dice que los datos se publicarán pronto.</p></td></tr>
	<tr><th scope="row"><label for="mcup_pago_enlace">Pago en línea (opcional)</label></th>
	<td><input type="url" class="large-text" id="mcup_pago_enlace" name="mcup_pago_enlace" placeholder="Enlace de pago de Mercado Pago, Flow, Webpay u otra" value="<?php echo esc_attr( get_option( 'mcup_pago_enlace', '' ) ); ?>">
	<p><input class="regular-text" id="mcup_pago_enlace_txt" name="mcup_pago_enlace_txt" placeholder="Texto del botón (por ejemplo: Pagar con Mercado Pago)" value="<?php echo esc_attr( get_option( 'mcup_pago_enlace_txt', '' ) ); ?>"></p>
	<p class="description">Si lo completas aparece un botón de pago. El cobro lo hace esa plataforma con la cuenta del club.</p></td></tr>
	<tr><th scope="row"><label for="mcup_pago_nota">Pago: nota adicional</label></th>
	<td><textarea class="large-text" rows="2" id="mcup_pago_nota" name="mcup_pago_nota"><?php echo esc_textarea( get_option( 'mcup_pago_nota', 'Adicionalmente, se entregará de manera oportuna otro método de pago.' ) ); ?></textarea></td></tr>
	<?php
}

function mcup_pago_shortcode() {
	wp_enqueue_style( 'mcup' );
	$cuota  = mcup_pago_cuota();
	$transf = trim( (string) get_option( 'mcup_pago_transf', '' ) );
	$link   = (string) get_option( 'mcup_pago_enlace', '' );
	$ltxt   = (string) get_option( 'mcup_pago_enlace_txt', '' );
	$nota   = trim( (string) get_option( 'mcup_pago_nota', 'Adicionalmente, se entregará de manera oportuna otro método de pago.' ) );
	$insc   = mcup_insc_abiertas() ? get_option( 'mcup_insc_page_url', '' ) : '';
	$conf   = array(
		'rest'    => esc_url_raw( rest_url( 'mcup/v1/pago' ) ),
		'wpnonce' => wp_create_nonce( 'wp_rest' ),
		'nonce'   => wp_create_nonce( 'mcup_insc' ),
		'cuota'   => $cuota,
		'maxMB'   => MCUP_INSC_MAX_MB,
	);
	ob_start();
	?>
	<div class="mcup mcup-insc mcup-pago" data-mcup-pago>
		<div class="mi-wrap">
		<div class="mi-head"><p class="mi-kick">Mineros Summer Cup 2027</p><h1>Pago de inscripción</h1></div>
		<div class="mp-grid">
			<section class="mi-box mp-monto">
				<h2>Cuánto se paga</h2>
				<p class="mp-big"><?php echo esc_html( $cuota ? mcup_plata( $cuota ) : 'Por confirmar' ); ?> <span>por jugador inscrito</span></p>
				<?php if ( $cuota ) : ?>
				<label class="mi-f mp-calc">Jugadores de tu escuela (todas las categorías)<input type="number" min="0" max="200" inputmode="numeric" value="12" data-mp-n></label>
				<p class="mp-total">Total a pagar: <b data-mp-total><?php echo esc_html( mcup_plata( 12 * $cuota ) ); ?></b></p>
				<?php endif; ?>
				<p class="mi-lead">Paga una sola vez por toda la escuela. Usa tu número de inscripción (folio, por ejemplo MC-004) como referencia del pago.</p>
				<?php if ( $insc ) : ?><p>¿Todavía no inscribes a tu escuela? <a href="<?php echo esc_url( $insc ); ?>">Inscríbela aquí</a> y recibirás tu folio por correo.</p><?php endif; ?>
			</section>
			<section class="mi-box mp-como">
				<h2>Cómo pagar</h2>
				<?php if ( $link ) : ?>
					<p><a class="mc-btn mc-cta" href="<?php echo esc_url( $link ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $ltxt ? $ltxt : 'Pagar en línea' ); ?></a></p>
				<?php endif; ?>
				<?php if ( $transf ) : ?>
					<h3>Transferencia bancaria</h3>
					<pre class="mp-datos" data-mp-datos><?php echo esc_html( $transf ); ?></pre>
					<p><button type="button" class="mc-btn mc-ghost" data-mp-copiar>Copiar datos</button></p>
				<?php endif; ?>
				<?php if ( ! $link && ! $transf ) : ?>
					<p class="mi-note">Los datos para pagar se publicarán aquí muy pronto. Mientras tanto puedes inscribir a tu escuela: el pago se hace después.</p>
				<?php endif; ?>
				<?php if ( $nota ) : ?><p class="mi-lead"><?php echo nl2br( esc_html( $nota ) ); ?></p><?php endif; ?>
			</section>
		</div>
		<section class="mi-box mp-form">
			<h2>Envía tu comprobante</h2>
			<p class="mi-lead">Cuando pagues, súbelo aquí. Queda en la ficha de tu escuela y la organización lo confirma en la intranet.</p>
			<form data-mp-form novalidate>
				<div class="mi-grid">
					<label class="mi-f">Folio de inscripción<input name="folio" type="text" required placeholder="MC-001" autocomplete="off"></label>
					<label class="mi-f">Correo del encargado<input name="correo" type="email" required autocomplete="email"></label>
					<label class="mi-f">Monto pagado ($)<input name="monto" type="number" min="1" required inputmode="numeric"></label>
					<label class="mi-f">Fecha del pago<input name="fecha" type="date" required></label>
				</div>
				<label class="mi-f mp-file">Comprobante (PDF o imagen, hasta <?php echo (int) MCUP_INSC_MAX_MB; ?> MB)<input name="file" type="file" accept=".pdf,.jpg,.jpeg,.png,.webp" required></label>
				<label class="mi-hp" aria-hidden="true">Web<input name="web" tabindex="-1" autocomplete="off"></label>
				<p class="mi-err" data-mp-err hidden></p>
				<p><button type="submit" class="mc-btn mc-cta">Enviar comprobante</button></p>
			</form>
			<div class="mp-ok" data-mp-ok hidden></div>
		</section>
		</div>
		<script type="application/json" class="mcup-pago-json"><?php echo wp_json_encode( $conf, JSON_HEX_TAG | JSON_HEX_AMP ); ?></script>
		<script>
		(function(){
			var root=document.currentScript.closest('[data-mcup-pago]'),C=JSON.parse(root.querySelector('.mcup-pago-json').textContent);
			function plata(n){return '$'+Math.round(n).toString().replace(/\B(?=(\d{3})+(?!\d))/g,'.')}
			var n=root.querySelector('[data-mp-n]'),t=root.querySelector('[data-mp-total]');
			if(n&&t)n.addEventListener('input',function(){t.textContent=plata((+n.value||0)*C.cuota)});
			var cp=root.querySelector('[data-mp-copiar]');
			if(cp)cp.addEventListener('click',function(){navigator.clipboard&&navigator.clipboard.writeText(root.querySelector('[data-mp-datos]').textContent).then(function(){cp.textContent='Datos copiados'})});
			var f=root.querySelector('[data-mp-form]'),err=root.querySelector('[data-mp-err]'),ok=root.querySelector('[data-mp-ok]');
			f.addEventListener('submit',function(ev){
				ev.preventDefault();err.hidden=true;
				var fi=f.file.files[0];
				var msg=!f.folio.value.trim()?'Escribe tu folio de inscripción (por ejemplo MC-004).':!/\S+@\S+\.\S+/.test(f.correo.value)?'Escribe el correo del encargado con el que inscribiste a la escuela.':!(+f.monto.value>0)?'Escribe el monto pagado.':!f.fecha.value?'Indica la fecha del pago.':!fi?'Adjunta el comprobante.':fi.size>C.maxMB*1048576?'El archivo pesa más de '+C.maxMB+' MB.':'';
				if(msg){err.textContent=msg;err.hidden=false;return}
				var fd=new FormData(f);fd.append('nonce',C.nonce);
				var b=f.querySelector('button[type=submit]');b.disabled=true;b.textContent='Enviando…';
				fetch(C.rest,{method:'POST',body:fd,headers:{'X-WP-Nonce':C.wpnonce},credentials:'same-origin'}).then(function(r){return r.json().then(function(j){return {ok:r.ok,j:j}})}).then(function(x){
					if(!x.ok)throw new Error(x.j&&x.j.message||'No se pudo enviar.');
					f.hidden=true;ok.hidden=false;ok.innerHTML='<h3>¡Comprobante recibido!</h3><p>Lo dejamos en la ficha de <b></b> ('+x.j.folio+'). Te enviamos una copia por correo. La organización lo revisará y verás el pago confirmado en la intranet.</p>';ok.querySelector('b').textContent=x.j.escuela;
				}).catch(function(e){err.textContent=e.message;err.hidden=false;b.disabled=false;b.textContent='Enviar comprobante'});
			});
		})();
		</script>
	</div>
	<?php
	return ob_get_clean();
}
add_shortcode( 'mineros_cup_pago', 'mcup_pago_shortcode' );

function mcup_pago_routes() {
	register_rest_route( 'mcup/v1', '/pago', array( 'methods' => 'POST', 'callback' => 'mcup_pago_enviar', 'permission_callback' => '__return_true' ) );
}
add_action( 'rest_api_init', 'mcup_pago_routes' );

function mcup_pago_enviar( WP_REST_Request $req ) {
	if ( ! wp_verify_nonce( (string) $req->get_param( 'nonce' ), 'mcup_insc' ) ) {
		return new WP_Error( 'mcup_expirado', 'La página estuvo abierta mucho tiempo. Recárgala e inténtalo de nuevo.', array( 'status' => 403 ) );
	}
	if ( '' !== (string) $req->get_param( 'web' ) ) {
		return new WP_Error( 'mcup_bad', 'No se pudo enviar.', array( 'status' => 400 ) );
	}
	$k = mcup_insc_ip_key( 'pago' );
	$n = (int) get_transient( $k );
	if ( $n >= 10 ) {
		return new WP_Error( 'mcup_limite', 'Demasiados intentos desde esta conexión. Espera una hora e inténtalo de nuevo.', array( 'status' => 429 ) );
	}
	set_transient( $k, $n + 1, HOUR_IN_SECONDS );

	$folio  = strtoupper( preg_replace( '/[^A-Za-z0-9-]/', '', (string) $req->get_param( 'folio' ) ) );
	if ( preg_match( '/^(MC)?-?0*(\d{1,4})$/', $folio, $m ) ) {
		$folio = 'MC-' . str_pad( $m[2], 3, '0', STR_PAD_LEFT );
	}
	$correo = strtolower( sanitize_email( (string) $req->get_param( 'correo' ) ) );
	$monto  = absint( $req->get_param( 'monto' ) );
	$fecha  = (string) $req->get_param( 'fecha' );
	if ( ! $folio || ! $correo || ! $monto || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $fecha ) ) {
		return new WP_Error( 'mcup_bad', 'Completa folio, correo, monto y fecha del pago.', array( 'status' => 400 ) );
	}
	$esc = null;
	foreach ( mcup_all( 'escuelas' ) as $e ) {
		if ( strtoupper( (string) ( $e['folio'] ?? '' ) ) === $folio ) {
			$esc = $e;
			break;
		}
	}
	$validos = $esc ? array_filter( array( strtolower( (string) ( $esc['email'] ?? '' ) ), strtolower( (string) ( $esc['insc']['contacto2']['email'] ?? '' ) ) ) ) : array();
	if ( ! $esc || ! in_array( $correo, $validos, true ) ) {
		return new WP_Error( 'mcup_bad', 'El folio y el correo no coinciden con ninguna inscripción. Revisa el correo que te llegó al inscribirte.', array( 'status' => 400 ) );
	}
	$files = $req->get_file_params();
	if ( empty( $files['file'] ) || ! empty( $files['file']['error'] ) ) {
		return new WP_Error( 'mcup_bad', 'No llegó el comprobante. Puede ser muy pesado: usa uno de hasta ' . MCUP_INSC_MAX_MB . ' MB.', array( 'status' => 400 ) );
	}
	$uids = get_users( array( 'meta_key' => 'mcup_escuela_id', 'meta_value' => $esc['id'], 'fields' => 'ID', 'number' => 1 ) ); // phpcs:ignore
	$g    = mcup_insc_guardar_archivo( $files['file'], array( 'by' => $uids ? (int) $uids[0] : 0 ) );
	if ( is_wp_error( $g ) ) {
		return $g;
	}
	$eid = $esc['id'];
	unset( $esc['id'] );
	$fecha_txt = gmdate( 'd-m-Y', strtotime( $fecha . ' 12:00:00' ) );
	$esc['pagos']         = array_values( (array) ( $esc['pagos'] ?? array() ) );
	$esc['pagos'][]       = array( 'fecha' => $fecha, 'monto' => $monto, 'asset' => $g['id'], 'archivo' => $g['name'], 'estado' => 'Por revisar', 'enviado' => current_time( 'Y-m-d H:i' ) );
	$esc['reg']           = (array) ( $esc['reg'] ?? array() );
	$esc['reg']['pago']   = array( 'asset' => $g['id'], 'archivo' => $g['name'], 'estado' => 'Recibido', 'fecha' => current_time( 'Y-m-d' ), 'nota' => 'Comprobante enviado en línea: ' . mcup_plata( $monto ) . ' pagados el ' . $fecha_txt . '. Falta confirmar y registrar el monto pagado.' );
	$esc['act']           = time() * 1000;
	mcup_put( 'escuelas', $eid, $esc );

	$nom    = (string) ( $esc['nombre'] ?? '' );
	$cfg    = mcup_get( 'config', 'torneo' );
	$torneo = is_array( $cfg ) && ! empty( $cfg['nombre'] ) ? $cfg['nombre'] : 'Mineros Summer Cup 2027';
	wp_mail( $correo, $torneo . ': recibimos tu comprobante de pago (' . $folio . ')', "Hola,\n\nRecibimos el comprobante de pago de " . $nom . ' (' . $folio . '): ' . mcup_plata( $monto ) . ' pagados el ' . $fecha_txt . ".\n\nLa organización lo revisará y verás el pago confirmado en la intranet.\n\nClub Deportes Lota Schwager", mcup_reply_to() );
	$admin = array_filter( array( get_option( 'admin_email' ), get_option( 'mcup_c_correo', '' ) ) );
	wp_mail( array_unique( $admin ), 'Mineros Summer Cup: comprobante de pago ' . $folio . ' – ' . $nom, $nom . ' (' . $folio . ') envió un comprobante por ' . mcup_plata( $monto ) . ' pagado el ' . $fecha_txt . ".\n\nRevísalo en la intranet: Registro de equipos > Comprobante de pago, y registra el monto en la ficha de la escuela (Pagado).\n" . get_option( 'mcup_intranet_page_url', '' ) );
	return array( 'ok' => true, 'folio' => $folio, 'escuela' => $nom );
}
