<?php
/**
 * Link di affiliazione Amazon: ASIN, link con tag, riscrittura dei link negli articoli, informativa.
 *
 * Come funziona un link di affiliazione Amazon:
 * https://www.amazon.it/dp/<ASIN>/?tag=<ID di monitoraggio>
 * L'ASIN è il codice di 10 caratteri del prodotto (per i libri cartacei coincide con l'ISBN-10).
 * L'ID di monitoraggio (es. "giannilabbate-21") si trova in Amazon Associates → Gestisci ID di monitoraggio.
 *
 * @package giannilabbate-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Il dominio è di Amazon?
 *
 * @param string $host Host.
 * @return bool
 */
function gl_amazon_is_host( $host ) {
	$host = strtolower( (string) $host );
	return (bool) preg_match( '/(^|\.)(amazon\.[a-z.]{2,6}|amzn\.(to|eu|com)|a\.co)$/', $host );
}

/**
 * Link brevi (amzn.to, amzn.eu, a.co) che vanno aperti per trovare l'ASIN.
 *
 * @param string $host Host.
 * @return bool
 */
function gl_amazon_is_short( $host ) {
	return (bool) preg_match( '/(^|\.)(amzn\.(to|eu|com)|a\.co)$/', strtolower( (string) $host ) );
}

/**
 * Estrae l'ASIN da un indirizzo Amazon. Segue i link brevi (al massimo 3 passaggi).
 *
 * @param string $url Indirizzo incollato.
 * @param bool   $follow Se seguire i link brevi.
 * @return string ASIN in maiuscolo, oppure ''.
 */
function gl_amazon_asin( $url, $follow = true ) {
	$url = trim( (string) $url );
	if ( preg_match( '/^[A-Z0-9]{10}$/i', $url ) ) {
		return strtoupper( $url );
	}
	if ( preg_match( '#/(?:dp|gp/product|gp/aw/d|exec/obidos/ASIN|o/ASIN|product)/([A-Z0-9]{10})(?:[/?&\#]|$)#i', $url, $m ) ) {
		return strtoupper( $m[1] );
	}
	$host = wp_parse_url( $url, PHP_URL_HOST );
	if ( $follow && $host && gl_amazon_is_short( $host ) ) {
		$next = $url;
		for ( $i = 0; $i < 3; $i++ ) {
			$r = wp_remote_head( $next, array( 'redirection' => 0, 'timeout' => 8 ) );
			if ( is_wp_error( $r ) ) {
				return '';
			}
			$loc = wp_remote_retrieve_header( $r, 'location' );
			if ( ! $loc ) {
				return '';
			}
			$asin = gl_amazon_asin( $loc, false );
			if ( $asin ) {
				return $asin;
			}
			$next = $loc;
		}
	}
	return '';
}

/**
 * Link di affiliazione pulito per un ASIN.
 *
 * @param string $asin ASIN.
 * @return string
 */
function gl_amazon_link( $asin ) {
	$s    = gl_core_settings();
	$link = 'https://www.' . $s['amazon_domain'] . '/dp/' . rawurlencode( $asin ) . '/';
	if ( '' !== $s['amazon_tag'] ) {
		$link = add_query_arg( 'tag', rawurlencode( $s['amazon_tag'] ), $link );
	}
	return $link;
}

/**
 * Aggiunge il tag a un link Amazon esistente (lascia stare i link brevi: il tag è già dentro).
 *
 * @param string $url Indirizzo.
 * @return string
 */
function gl_amazon_tag_url( $url ) {
	$s    = gl_core_settings();
	$host = wp_parse_url( $url, PHP_URL_HOST );
	if ( '' === $s['amazon_tag'] || ! $host || ! gl_amazon_is_host( $host ) || gl_amazon_is_short( $host ) ) {
		return $url;
	}
	$asin = gl_amazon_asin( $url, false );
	if ( $asin ) {
		return gl_amazon_link( $asin );
	}
	return add_query_arg( 'tag', rawurlencode( $s['amazon_tag'] ), remove_query_arg( 'tag', $url ) );
}

/**
 * Negli articoli: tag su tutti i link Amazon, rel="sponsored", informativa in fondo.
 *
 * @param string $content Contenuto.
 * @return string
 */
function gl_amazon_filter_content( $content ) {
	$s = gl_core_settings();
	if ( false === stripos( $content, 'amazon.' ) && false === stripos( $content, 'amzn.' ) && false === stripos( $content, 'a.co/' ) ) {
		return $content;
	}
	if ( ! class_exists( 'WP_HTML_Tag_Processor' ) ) {
		return $content;
	}
	$found = false;
	$p     = new WP_HTML_Tag_Processor( $content );
	while ( $p->next_tag( 'a' ) ) {
		$href = (string) $p->get_attribute( 'href' );
		$host = wp_parse_url( $href, PHP_URL_HOST );
		if ( ! $host || ! gl_amazon_is_host( $host ) ) {
			continue;
		}
		$found = true;
		if ( $s['amazon_rewrite'] ) {
			$p->set_attribute( 'href', gl_amazon_tag_url( $href ) );
		}
		$rel = (string) $p->get_attribute( 'rel' );
		if ( false === stripos( $rel, 'sponsored' ) ) {
			$p->set_attribute( 'rel', trim( $rel . ' sponsored nofollow noopener' ) );
		}
		if ( ! $p->get_attribute( 'target' ) ) {
			$p->set_attribute( 'target', '_blank' );
		}
	}
	$content = $p->get_updated_html();
	if ( $found && $s['amazon_disclosure'] && is_singular() && (int) get_the_ID() === (int) get_queried_object_id() &&false === strpos( $content, 'gl-aff-note' ) ) {
		$content .= '<p class="gl-aff-note aff">' . esc_html( $s['amazon_disclosure'] ) . '</p>';
	}
	return $content;
}
add_filter( 'the_content', 'gl_amazon_filter_content', 15 );

/**
 * Dati del libro da ISBN: prima Google Books, poi Open Library. Gratuiti, senza chiave.
 * Funziona con l'ASIN dei libri cartacei (= ISBN-10); per gli eBook Kindle (ASIN B0…) i dati vanno inseriti a mano.
 *
 * @param string $asin ASIN o ISBN.
 * @return array|WP_Error title, authors, year, description, cover, isbn13
 */
function gl_book_lookup( $asin ) {
	$isbn = strtoupper( preg_replace( '/[^0-9X]/i', '', (string) $asin ) );
	if ( ! preg_match( '/^(\d{9}[\dX]|\d{13})$/', $isbn ) ) {
		return new WP_Error( 'gl_no_isbn', __( 'Questo prodotto non ha un ISBN (spesso è un eBook Kindle): compila i dati a mano o usa il link dell\'edizione cartacea.', 'giannilabbate-core' ) );
	}
	$cache = get_transient( 'gl_book_' . $isbn );
	if ( is_array( $cache ) ) {
		return $cache;
	}
	$out = array( 'title' => '', 'authors' => '', 'year' => '', 'description' => '', 'cover' => '', 'isbn' => $isbn );

	$r = wp_remote_get( 'https://www.googleapis.com/books/v1/volumes?country=IT&maxResults=1&q=isbn:' . $isbn, array( 'timeout' => 10 ) );
	if ( ! is_wp_error( $r ) && 200 === wp_remote_retrieve_response_code( $r ) ) {
		$j = json_decode( wp_remote_retrieve_body( $r ), true );
		if ( ! empty( $j['items'][0]['volumeInfo'] ) ) {
			$v                  = $j['items'][0]['volumeInfo'];
			$out['title']       = trim( ( $v['title'] ?? '' ) . ( ! empty( $v['subtitle'] ) ? '. ' . $v['subtitle'] : '' ) );
			$out['authors']     = implode( ', ', (array) ( $v['authors'] ?? array() ) );
			$out['year']        = substr( (string) ( $v['publishedDate'] ?? '' ), 0, 4 );
			$out['description'] = wp_strip_all_tags( (string) ( $v['description'] ?? '' ) );
			if ( ! empty( $v['imageLinks']['thumbnail'] ) ) {
				$out['cover'] = str_replace( array( 'http://', '&edge=curl' ), array( 'https://', '' ), $v['imageLinks']['thumbnail'] );
			}
		}
	}

	if ( '' === $out['title'] ) {
		$r = wp_remote_get( 'https://openlibrary.org/isbn/' . $isbn . '.json', array( 'timeout' => 10 ) );
		if ( ! is_wp_error( $r ) && 200 === wp_remote_retrieve_response_code( $r ) ) {
			$j            = json_decode( wp_remote_retrieve_body( $r ), true );
			$out['title'] = (string) ( $j['title'] ?? '' );
			if ( preg_match( '/\d{4}/', (string) ( $j['publish_date'] ?? '' ), $m ) ) {
				$out['year'] = $m[0];
			}
			if ( ! empty( $j['authors'][0]['key'] ) ) {
				$a = wp_remote_get( 'https://openlibrary.org' . $j['authors'][0]['key'] . '.json', array( 'timeout' => 8 ) );
				if ( ! is_wp_error( $a ) ) {
					$aj             = json_decode( wp_remote_retrieve_body( $a ), true );
					$out['authors'] = (string) ( $aj['name'] ?? '' );
				}
			}
		}
	}
	if ( '' === $out['cover'] ) {
		$c = wp_remote_head( 'https://covers.openlibrary.org/b/isbn/' . $isbn . '-L.jpg?default=false', array( 'timeout' => 8 ) );
		if ( ! is_wp_error( $c ) && 200 === wp_remote_retrieve_response_code( $c ) ) {
			$out['cover'] = 'https://covers.openlibrary.org/b/isbn/' . $isbn . '-L.jpg';
		}
	}

	if ( '' === $out['title'] ) {
		return new WP_Error( 'gl_not_found', __( 'Non ho trovato i dati di questo libro: compila titolo e autore a mano.', 'giannilabbate-core' ) );
	}
	set_transient( 'gl_book_' . $isbn, $out, WEEK_IN_SECONDS );
	return $out;
}

/* ---------- Creators API (API ufficiale di Amazon Associates, sostituisce la PA-API 5) ---------- */

/**
 * Credenziali della Creators API: le costanti in wp-config.php hanno la precedenza.
 *
 * @return array id, secret
 */
function gl_amazon_api_credentials() {
	$s = gl_core_settings();
	return array(
		'id'     => defined( 'GL_AMAZON_CREDENTIAL_ID' ) ? (string) GL_AMAZON_CREDENTIAL_ID : (string) $s['amazon_api_id'],
		'secret' => defined( 'GL_AMAZON_CREDENTIAL_SECRET' ) ? (string) GL_AMAZON_CREDENTIAL_SECRET : (string) $s['amazon_api_secret'],
	);
}

/**
 * La Creators API è configurata?
 *
 * @return bool
 */
function gl_amazon_api_ready() {
	$c = gl_amazon_api_credentials();
	return '' !== $c['id'] && '' !== $c['secret'] && '' !== gl_core_settings()['amazon_tag'];
}

/**
 * Endpoint del token per regione (credenziali versione 3.x).
 *
 * @return string
 */
function gl_amazon_token_endpoint() {
	$d = gl_core_settings()['amazon_domain'];
	if ( in_array( $d, array( 'amazon.com' ), true ) ) {
		return 'https://api.amazon.com/auth/o2/token';
	}
	return 'https://api.amazon.co.uk/auth/o2/token'; // Europa: IT, UK, DE, FR, ES…
}

/**
 * Token di accesso (valido un'ora, tenuto in cache 50 minuti).
 *
 * @return string|WP_Error
 */
function gl_amazon_token() {
	$cached = get_transient( 'gl_amazon_token' );
	if ( $cached ) {
		return $cached;
	}
	$c = gl_amazon_api_credentials();
	$r = wp_remote_post(
		gl_amazon_token_endpoint(),
		array(
			'timeout' => 12,
			'headers' => array( 'Content-Type' => 'application/json' ),
			'body'    => wp_json_encode(
				array(
					'grant_type'    => 'client_credentials',
					'client_id'     => $c['id'],
					'client_secret' => $c['secret'],
					'scope'         => 'creatorsapi::default',
				)
			),
		)
	);
	if ( is_wp_error( $r ) ) {
		return $r;
	}
	$j = json_decode( wp_remote_retrieve_body( $r ), true );
	if ( empty( $j['access_token'] ) ) {
		$msg = $j['error_description'] ?? ( $j['error'] ?? ( 'HTTP ' . wp_remote_retrieve_response_code( $r ) ) );
		return new WP_Error( 'gl_amazon_auth', sprintf( __( 'Amazon non ha accettato le credenziali della Creators API (%s). Controlla Credential ID e Secret.', 'giannilabbate-core' ), $msg ) );
	}
	set_transient( 'gl_amazon_token', $j['access_token'], 50 * MINUTE_IN_SECONDS );
	return $j['access_token'];
}

/**
 * Dati di uno o più prodotti dalla Creators API (GetItems, max 10 ASIN per chiamata).
 *
 * @param string[] $asins ASIN.
 * @return array|WP_Error asin => [title, authors, year, image, url]
 */
function gl_amazon_get_items( $asins ) {
	$asins = array_slice( array_values( array_unique( array_filter( array_map( 'strtoupper', (array) $asins ) ) ) ), 0, 10 );
	if ( ! $asins ) {
		return array();
	}
	if ( ! gl_amazon_api_ready() ) {
		return new WP_Error( 'gl_amazon_off', __( 'Creators API non configurata.', 'giannilabbate-core' ) );
	}
	$token = gl_amazon_token();
	if ( is_wp_error( $token ) ) {
		return $token;
	}
	$s      = gl_core_settings();
	$market = 'www.' . $s['amazon_domain'];
	$lang   = array( 'amazon.it' => 'it_IT', 'amazon.de' => 'de_DE', 'amazon.fr' => 'fr_FR', 'amazon.es' => 'es_ES', 'amazon.co.uk' => 'en_GB', 'amazon.com' => 'en_US' );
	$r      = wp_remote_post(
		'https://creatorsapi.amazon/catalog/v1/getItems',
		array(
			'timeout' => 15,
			'headers' => array(
				'Authorization' => 'Bearer ' . $token,
				'Content-Type'  => 'application/json',
				'x-marketplace' => $market,
			),
			'body'    => wp_json_encode(
				array(
					'itemIds'               => $asins,
					'itemIdType'            => 'ASIN',
					'marketplace'           => $market,
					'partnerTag'            => $s['amazon_tag'],
					'languagesOfPreference' => array( $lang[ $s['amazon_domain'] ] ?? 'it_IT' ),
					'resources'             => array( 'images.primary.large', 'itemInfo.title', 'itemInfo.byLineInfo', 'itemInfo.contentInfo' ),
				)
			),
		)
	);
	if ( is_wp_error( $r ) ) {
		return $r;
	}
	$code = (int) wp_remote_retrieve_response_code( $r );
	$j    = json_decode( wp_remote_retrieve_body( $r ), true );
	if ( 401 === $code ) {
		delete_transient( 'gl_amazon_token' );
	}
	$items = $j['itemResults']['items'] ?? ( $j['itemsResult']['items'] ?? array() );
	if ( ! $items && $code >= 400 ) {
		$err = $j['errors'][0]['message'] ?? ( $j['message'] ?? ( 'HTTP ' . $code ) );
		if ( false !== stripos( (string) ( $j['errors'][0]['code'] ?? '' ), 'NotEligible' ) ) {
			$err = __( 'il tuo account Associates non è ancora abilitato alla Creators API (di solito servono almeno 10 vendite negli ultimi 30 giorni).', 'giannilabbate-core' );
		}
		return new WP_Error( 'gl_amazon_api', sprintf( __( 'Creators API: %s', 'giannilabbate-core' ), $err ) );
	}
	$out = array();
	foreach ( $items as $it ) {
		$asin    = strtoupper( (string) ( $it['asin'] ?? '' ) );
		$info    = $it['itemInfo'] ?? array();
		$authors = array();
		foreach ( (array) ( $info['byLineInfo']['contributors'] ?? array() ) as $c ) {
			$role = strtolower( (string) ( $c['roleType'] ?? ( $c['role'] ?? 'author' ) ) );
			if ( ! empty( $c['name'] ) && ( false !== strpos( $role, 'author' ) || false !== strpos( $role, 'autore' ) ) ) {
				$authors[] = $c['name'];
			}
		}
		$date = (string) ( $info['contentInfo']['publicationDate']['displayValue'] ?? '' );
		$img  = $it['images']['primary']['large'] ?? ( $it['images']['primary']['medium'] ?? array() );
		if ( $asin ) {
			$out[ $asin ] = array(
				'title'   => (string) ( $info['title']['displayValue'] ?? '' ),
				'authors' => implode( ', ', array_unique( $authors ) ),
				'year'    => preg_match( '/\d{4}/', $date, $m ) ? $m[0] : '',
				'image'   => esc_url_raw( (string) ( $img['url'] ?? '' ) ),
				'url'     => esc_url_raw( (string) ( $it['detailPageURL'] ?? '' ) ),
			);
		}
	}
	return $out;
}

/**
 * Salva nel libro i dati Amazon: l'immagine resta sui server Amazon (le regole del programma
 * non permettono di copiarla) e viene aggiornata ogni giorno.
 *
 * @param int   $post_id Libro.
 * @param array $d       Dati da gl_amazon_get_items().
 */
function gl_amazon_store_item( $post_id, $d ) {
	update_post_meta( $post_id, '_gl_amazon_img', $d['image'] );
	update_post_meta( $post_id, '_gl_amazon_checked', time() );
	if ( $d['url'] ) {
		update_post_meta( $post_id, '_gl_amazon_detail', $d['url'] );
	}
}

/**
 * Aggiornamento giornaliero di copertine e link (richiesto dalle regole della Creators API: dati non più vecchi di 24 ore).
 */
function gl_amazon_refresh_books() {
	if ( ! gl_amazon_api_ready() ) {
		return;
	}
	$ids = get_posts(
		array(
			'post_type'   => 'gl_libro',
			'post_status' => array( 'publish', 'draft' ),
			'numberposts' => 200,
			'fields'      => 'ids',
			'meta_key'    => '_gl_asin', // phpcs:ignore
		)
	);
	$map = array();
	foreach ( $ids as $id ) {
		$asin = (string) get_post_meta( $id, '_gl_asin', true );
		if ( $asin ) {
			$map[ $asin ][] = $id;
		}
	}
	foreach ( array_chunk( array_keys( $map ), 10 ) as $chunk ) {
		$res = gl_amazon_get_items( $chunk );
		if ( is_wp_error( $res ) ) {
			update_option( 'gl_amazon_last_error', $res->get_error_message(), false );
			return;
		}
		foreach ( $chunk as $asin ) {
			foreach ( $map[ $asin ] as $id ) {
				if ( isset( $res[ $asin ] ) ) {
					gl_amazon_store_item( $id, $res[ $asin ] );
				} else {
					delete_post_meta( $id, '_gl_amazon_img' ); // Non più disponibile: si torna alla copertina salvata.
				}
			}
		}
	}
	delete_option( 'gl_amazon_last_error' );
}
add_action( 'gl_amazon_refresh', 'gl_amazon_refresh_books' );

/**
 * Pianifica l'aggiornamento giornaliero.
 */
function gl_amazon_schedule() {
	if ( gl_amazon_api_ready() && ! wp_next_scheduled( 'gl_amazon_refresh' ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'gl_amazon_refresh' );
	} elseif ( ! gl_amazon_api_ready() && wp_next_scheduled( 'gl_amazon_refresh' ) ) {
		wp_clear_scheduled_hook( 'gl_amazon_refresh' );
	}
}
add_action( 'init', 'gl_amazon_schedule' );

/**
 * Pulsante "Prova la Creators API" nelle impostazioni.
 */
function gl_amazon_handle_test() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Permessi insufficienti.', 'giannilabbate-core' ) );
	}
	check_admin_referer( 'gl_amazon_test' );
	delete_transient( 'gl_amazon_token' );
	$res = gl_amazon_get_items( array( '8820399427' ) );
	if ( is_wp_error( $res ) ) {
		$msg = array( 'error', $res->get_error_message() );
	} elseif ( ! $res ) {
		$msg = array( 'warning', __( 'Connessione riuscita, ma Amazon non ha restituito il libro di prova.', 'giannilabbate-core' ) );
	} else {
		$first = reset( $res );
		$msg   = array( 'success', sprintf( __( 'Funziona: ricevuto "%s" con la copertina. Aggiorno ora tutti i libri.', 'giannilabbate-core' ), $first['title'] ) );
		gl_amazon_refresh_books();
	}
	set_transient( 'gl_amazon_test_' . get_current_user_id(), $msg, 120 );
	wp_safe_redirect( admin_url( 'admin.php?page=gl-core#amazon' ) );
	exit;
}
add_action( 'admin_post_gl_amazon_test', 'gl_amazon_handle_test' );
