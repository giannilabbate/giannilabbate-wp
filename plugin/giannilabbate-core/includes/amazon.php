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
