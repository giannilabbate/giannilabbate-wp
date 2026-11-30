<?php
/**
 * Moduli: newsletter e contatti (REST API, archivio in bacheca, email, Brevo).
 *
 * @package giannilabbate-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Tipi di contenuto privati: richieste di contatto e iscritti.
 */
function gl_core_register_types() {
	$common = array(
		'public'              => false,
		'show_ui'             => true,
		'show_in_menu'        => 'gl-core',
		'show_in_rest'        => false,
		'exclude_from_search' => true,
		'publicly_queryable'  => false,
		'has_archive'         => false,
		'rewrite'             => false,
		'map_meta_cap'        => true,
		'capability_type'     => 'post',
		'capabilities'        => array( 'create_posts' => 'do_not_allow' ),
	);
	register_post_type(
		'gl_richiesta',
		array_merge(
			$common,
			array(
				'labels'   => array(
					'name'          => __( 'Richieste', 'giannilabbate-core' ),
					'singular_name' => __( 'Richiesta', 'giannilabbate-core' ),
					'all_items'     => __( 'Richieste di contatto', 'giannilabbate-core' ),
					'edit_item'     => __( 'Richiesta', 'giannilabbate-core' ),
					'not_found'     => __( 'Nessuna richiesta ricevuta.', 'giannilabbate-core' ),
				),
				'supports' => array( 'title', 'editor' ),
			)
		)
	);
	register_post_type(
		'gl_iscritto',
		array_merge(
			$common,
			array(
				'labels'   => array(
					'name'          => __( 'Iscritti', 'giannilabbate-core' ),
					'singular_name' => __( 'Iscritto', 'giannilabbate-core' ),
					'all_items'     => __( 'Iscritti newsletter', 'giannilabbate-core' ),
					'edit_item'     => __( 'Iscritto', 'giannilabbate-core' ),
					'not_found'     => __( 'Nessun iscritto.', 'giannilabbate-core' ),
				),
				'supports' => array( 'title' ),
			)
		)
	);
}
add_action( 'init', 'gl_core_register_types' );

/**
 * Rende disponibile al tema l'indirizzo delle API dei moduli.
 */
function gl_core_print_config() {
	$config = array( 'rest' => esc_url_raw( rest_url( 'gl/v1/' ) ) );
	wp_print_inline_script_tag( 'window.glCore = ' . wp_json_encode( $config ) . ';' );
}
add_action( 'wp_head', 'gl_core_print_config', 5 );

/**
 * Rotte REST.
 */
function gl_core_register_routes() {
	register_rest_route(
		'gl/v1',
		'/newsletter',
		array(
			'methods'             => 'POST',
			'callback'            => 'gl_core_handle_newsletter',
			'permission_callback' => '__return_true',
		)
	);
	register_rest_route(
		'gl/v1',
		'/contatto',
		array(
			'methods'             => 'POST',
			'callback'            => 'gl_core_handle_contact',
			'permission_callback' => '__return_true',
		)
	);
}
add_action( 'rest_api_init', 'gl_core_register_routes' );

/**
 * Risposta JSON con messaggio leggibile.
 *
 * @param string $message Messaggio per chi compila il modulo.
 * @param int    $status  Codice HTTP.
 * @return WP_REST_Response
 */
function gl_core_reply( $message, $status = 200 ) {
	return new WP_REST_Response( array( 'message' => $message ), $status );
}

/**
 * Controlli anti-spam: campo nascosto, tempo minimo di compilazione, limite per IP.
 *
 * @param WP_REST_Request $req  Richiesta.
 * @param string          $type Tipo di modulo.
 * @return true|WP_REST_Response True se passa; altrimenti la risposta da restituire.
 */
function gl_core_spam_check( $req, $type ) {
	// Campo trappola compilato: rispondiamo "ok" senza salvare nulla.
	if ( '' !== trim( (string) $req->get_param( 'website' ) ) ) {
		return gl_core_reply( __( 'Grazie!', 'giannilabbate-core' ) );
	}
	$elapsed = (int) $req->get_param( 'elapsed' );
	if ( $elapsed > 0 && $elapsed < 2500 ) {
		return gl_core_reply( __( 'Invio troppo rapido. Riprova tra qualche secondo.', 'giannilabbate-core' ), 429 );
	}
	$ip    = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$key   = 'gl_rl_' . md5( $type . '|' . $ip . '|' . wp_salt() );
	$count = (int) get_transient( $key );
	if ( $count >= 5 ) {
		return gl_core_reply( __( 'Hai inviato troppe richieste. Riprova tra un’ora o scrivimi a me@giannilabbate.com.', 'giannilabbate-core' ), 429 );
	}
	set_transient( $key, $count + 1, HOUR_IN_SECONDS );
	return true;
}

/**
 * Pagina di provenienza (solo URL del sito).
 *
 * @param WP_REST_Request $req Richiesta.
 * @return string
 */
function gl_core_source_page( $req ) {
	$page = esc_url_raw( (string) $req->get_param( 'page' ) );
	return ( $page && 0 === strpos( $page, home_url() ) ) ? $page : '';
}

/**
 * Iscrizione alla newsletter.
 *
 * @param WP_REST_Request $req Richiesta.
 * @return WP_REST_Response
 */
function gl_core_handle_newsletter( WP_REST_Request $req ) {
	$check = gl_core_spam_check( $req, 'newsletter' );
	if ( true !== $check ) {
		return $check;
	}
	$email = sanitize_email( (string) $req->get_param( 'email' ) );
	if ( ! is_email( $email ) ) {
		return gl_core_reply( __( 'Inserisci un indirizzo email valido, ad esempio nome@azienda.it.', 'giannilabbate-core' ), 400 );
	}

	$existing = get_posts(
		array(
			'post_type'      => 'gl_iscritto',
			'post_status'    => 'any',
			'title'          => $email,
			'posts_per_page' => 1,
			'fields'         => 'ids',
		)
	);
	$id = $existing ? (int) $existing[0] : wp_insert_post(
		array(
			'post_type'   => 'gl_iscritto',
			'post_status' => 'private',
			'post_title'  => $email,
		)
	);
	if ( ! $id || is_wp_error( $id ) ) {
		return gl_core_reply( __( 'Iscrizione non riuscita. Riprova o scrivimi a me@giannilabbate.com.', 'giannilabbate-core' ), 500 );
	}
	if ( ! $existing ) {
		update_post_meta( $id, '_gl_source', gl_core_source_page( $req ) );
		update_post_meta( $id, '_gl_consent', current_time( 'mysql' ) );
	}

	$brevo = gl_core_brevo_subscribe( $email );
	update_post_meta( $id, '_gl_brevo', $brevo['status'] );

	if ( 'doi' === $brevo['status'] ) {
		return gl_core_reply( __( 'Quasi fatto: controlla la tua email e conferma l’iscrizione.', 'giannilabbate-core' ) );
	}
	if ( $existing ) {
		return gl_core_reply( __( 'Sei già iscritto. Grazie!', 'giannilabbate-core' ) );
	}
	return gl_core_reply( __( 'Perfetto, sei iscritto. Ci sentiamo presto.', 'giannilabbate-core' ) );
}

/**
 * Invio a Brevo (se configurato). Con un modello di doppio opt-in usa la conferma via email.
 *
 * @param string $email Email.
 * @return array { status: off|ok|doi|error, detail }
 */
function gl_core_brevo_subscribe( $email ) {
	$s    = gl_core_settings();
	$key  = gl_core_brevo_key();
	$list = (int) $s['brevo_list'];
	if ( ! $key || ! $list ) {
		return array( 'status' => 'off', 'detail' => '' );
	}
	$headers = array(
		'api-key'      => $key,
		'Content-Type' => 'application/json',
		'Accept'       => 'application/json',
	);
	$template = (int) $s['brevo_doi_template'];
	if ( $template ) {
		$url  = 'https://api.brevo.com/v3/contacts/doubleOptinConfirmation';
		$body = array(
			'email'          => $email,
			'includeListIds' => array( $list ),
			'templateId'     => $template,
			'redirectionUrl' => $s['brevo_doi_redirect'] ? $s['brevo_doi_redirect'] : home_url( '/' ),
		);
	} else {
		$url  = 'https://api.brevo.com/v3/contacts';
		$body = array(
			'email'         => $email,
			'listIds'       => array( $list ),
			'updateEnabled' => true,
		);
	}
	$res = wp_remote_post(
		$url,
		array(
			'headers' => $headers,
			'body'    => wp_json_encode( $body ),
			'timeout' => 12,
		)
	);
	if ( is_wp_error( $res ) ) {
		return array( 'status' => 'error', 'detail' => $res->get_error_message() );
	}
	$code = (int) wp_remote_retrieve_response_code( $res );
	if ( $code >= 200 && $code < 300 ) {
		return array( 'status' => $template ? 'doi' : 'ok', 'detail' => '' );
	}
	return array( 'status' => 'error', 'detail' => 'HTTP ' . $code . ' ' . wp_remote_retrieve_body( $res ) );
}

/**
 * Richiesta di contatto.
 *
 * @param WP_REST_Request $req Richiesta.
 * @return WP_REST_Response
 */
function gl_core_handle_contact( WP_REST_Request $req ) {
	$check = gl_core_spam_check( $req, 'contatto' );
	if ( true !== $check ) {
		return $check;
	}
	$nome      = sanitize_text_field( (string) $req->get_param( 'nome' ) );
	$email     = sanitize_email( (string) $req->get_param( 'email' ) );
	$azienda   = sanitize_text_field( (string) $req->get_param( 'azienda' ) );
	$servizio  = sanitize_text_field( (string) $req->get_param( 'servizio' ) );
	$messaggio = sanitize_textarea_field( (string) $req->get_param( 'messaggio' ) );
	$privacy   = (string) $req->get_param( 'privacy' );

	if ( '' === $nome ) {
		return gl_core_reply( __( 'Scrivi il tuo nome.', 'giannilabbate-core' ), 400 );
	}
	if ( ! is_email( $email ) ) {
		return gl_core_reply( __( 'Inserisci un indirizzo email valido, ad esempio nome@azienda.it.', 'giannilabbate-core' ), 400 );
	}
	if ( mb_strlen( $messaggio ) < 10 ) {
		return gl_core_reply( __( 'Scrivi qualche riga sul tuo progetto.', 'giannilabbate-core' ), 400 );
	}
	if ( '1' !== $privacy ) {
		return gl_core_reply( __( 'Per inviare la richiesta serve il consenso sulla privacy.', 'giannilabbate-core' ), 400 );
	}
	if ( ! in_array( $servizio, array( 'Consulenza', 'Workshop', 'Speaking', 'Altro' ), true ) ) {
		$servizio = 'Altro';
	}
	$messaggio = mb_substr( $messaggio, 0, 5000 );
	$nome      = mb_substr( $nome, 0, 120 );
	$azienda   = mb_substr( $azienda, 0, 160 );

	$id = wp_insert_post(
		array(
			'post_type'    => 'gl_richiesta',
			'post_status'  => 'private',
			/* translators: 1: servizio, 2: nome. */
			'post_title'   => sprintf( __( '%1$s · %2$s', 'giannilabbate-core' ), $servizio, $nome ),
			'post_content' => $messaggio,
		)
	);
	if ( $id && ! is_wp_error( $id ) ) {
		update_post_meta( $id, '_gl_email', $email );
		update_post_meta( $id, '_gl_azienda', $azienda );
		update_post_meta( $id, '_gl_servizio', $servizio );
		update_post_meta( $id, '_gl_source', gl_core_source_page( $req ) );
		update_post_meta( $id, '_gl_consent', current_time( 'mysql' ) );
	}

	$s       = gl_core_settings();
	$to      = is_email( $s['notify_email'] ) ? $s['notify_email'] : get_option( 'admin_email' );
	$subject = sprintf( '[giannilabbate.com] %s da %s', $servizio, $nome );
	$body    = "Nome: {$nome}\nEmail: {$email}\nAzienda: {$azienda}\nServizio: {$servizio}\n\n{$messaggio}\n\n—\nPagina: " . gl_core_source_page( $req );
	if ( $id && ! is_wp_error( $id ) ) {
		$body .= "\nIn bacheca: " . admin_url( 'post.php?post=' . (int) $id . '&action=edit' );
	}
	$sent = wp_mail( $to, $subject, $body, array( 'Reply-To: ' . $nome . ' <' . $email . '>' ) );
	if ( $id && ! is_wp_error( $id ) ) {
		update_post_meta( $id, '_gl_mail', $sent ? 'inviata' : 'non inviata' );
	}

	if ( ! $id || is_wp_error( $id ) ) {
		if ( ! $sent ) {
			return gl_core_reply( __( 'Invio non riuscito. Scrivimi direttamente a me@giannilabbate.com.', 'giannilabbate-core' ), 500 );
		}
	}
	/* translators: %s: nome. */
	return gl_core_reply( sprintf( __( 'Grazie %s, ho ricevuto la tua richiesta. Ti rispondo presto.', 'giannilabbate-core' ), $nome ) );
}
