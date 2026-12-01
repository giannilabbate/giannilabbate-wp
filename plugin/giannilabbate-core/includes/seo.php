<?php
/**
 * SEO di base: description, Open Graph, dati strutturati. Si spegne se c'è un plugin SEO.
 *
 * @package giannilabbate-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * C'è già un plugin SEO attivo?
 *
 * @return bool
 */
function gl_core_seo_plugin_active() {
	return defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'AIOSEO_VERSION' )
		|| defined( 'SEOPRESS_VERSION' ) || defined( 'THE_SEO_FRAMEWORK_VERSION' ) || class_exists( 'RankMath' );
}

/**
 * Testo breve senza HTML.
 *
 * @param string $text Testo.
 * @param int    $len  Caratteri massimi.
 * @return string
 */
function gl_core_clip( $text, $len = 160 ) {
	$text = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( strip_shortcodes( (string) $text ) ) ) );
	if ( mb_strlen( $text ) <= $len ) {
		return $text;
	}
	$cut = mb_substr( $text, 0, $len - 1 );
	$sp  = mb_strrpos( $cut, ' ' );
	return ( $sp ? mb_substr( $cut, 0, $sp ) : $cut ) . '…';
}

/**
 * Description della pagina corrente.
 *
 * @return string
 */
function gl_core_description() {
	if ( is_singular() ) {
		$post = get_queried_object();
		if ( has_excerpt( $post ) ) {
			return gl_core_clip( get_the_excerpt( $post ) );
		}
		return gl_core_clip( $post->post_content );
	}
	if ( is_tax( 'gl_tema_libro' ) ) {
		$t = get_queried_object();
		$d = term_description();
		return gl_core_clip( $d ? $d : sprintf( 'I migliori libri di %s scelti da Gianni L\'Abbate, divisi per livello: dai fondamentali per chi inizia ai testi per chi vuole andare a fondo.', $t->name ) );
	}
	if ( is_category() || is_tag() || is_tax() ) {
		$d = term_description();
		if ( $d ) {
			return gl_core_clip( $d );
		}
	}
	if ( is_home() && ! is_front_page() ) {
		return 'Guide, articoli e riflessioni su growth hacking, intelligenza artificiale, content design e advertising.';
	}
	return gl_core_clip( get_bloginfo( 'description' ) );
}

/**
 * Immagine di condivisione.
 *
 * @return string
 */
function gl_core_og_image() {
	if ( is_singular() && has_post_thumbnail() ) {
		$src = wp_get_attachment_image_src( get_post_thumbnail_id(), 'large' );
		if ( $src ) {
			return $src[0];
		}
	}
	$s = gl_core_settings();
	if ( $s['og_image'] ) {
		return $s['og_image'];
	}
	$icon = get_site_icon_url( 512 );
	return $icon ? $icon : '';
}

/**
 * Oggetto Person usato negli schemi.
 *
 * @return array
 */
function gl_core_person() {
	$s       = gl_core_settings();
	$same_as = array_values( array_filter( array_map( 'trim', explode( "\n", (string) $s['same_as'] ) ) ) );
	$p       = array(
		'@type'    => 'Person',
		'@id'      => home_url( '/#gianni' ),
		'name'     => 'Gianni L\'Abbate',
		'jobTitle' => 'Digital marketing strategist',
		'url'      => home_url( '/' ),
		'knowsAbout' => array( 'Growth hacking', 'Intelligenza artificiale', 'Content design', 'Digital advertising' ),
	);
	if ( $same_as ) {
		$p['sameAs'] = $same_as;
	}
	return $p;
}

/**
 * Stampa meta e JSON-LD.
 */
function gl_core_seo_head() {
	$s = gl_core_settings();
	if ( empty( $s['seo_enabled'] ) || gl_core_seo_plugin_active() || is_admin() ) {
		return;
	}
	$desc  = gl_core_description();
	$title = wp_get_document_title();
	$url   = is_singular() ? get_permalink() : ( ( is_category() || is_tax() ) ? get_term_link( get_queried_object() ) : home_url( add_query_arg( array() ) ) );
	$url   = is_wp_error( $url ) ? home_url( '/' ) : $url;
	$img   = gl_core_og_image();
	$type  = is_singular( 'post' ) ? 'article' : 'website';

	echo "\n<!-- Gianni L'Abbate Core: SEO -->\n";
	if ( is_tax( 'gl_tema_libro' ) ) {
		printf( '<link rel="canonical" href="%s">' . "\n", esc_url( $url ) );
	}
	if ( $desc ) {
		printf( '<meta name="description" content="%s">' . "\n", esc_attr( $desc ) );
	}
	printf( '<meta property="og:locale" content="it_IT">' . "\n" );
	printf( '<meta property="og:type" content="%s">' . "\n", esc_attr( $type ) );
	printf( '<meta property="og:title" content="%s">' . "\n", esc_attr( $title ) );
	if ( $desc ) {
		printf( '<meta property="og:description" content="%s">' . "\n", esc_attr( $desc ) );
	}
	printf( '<meta property="og:url" content="%s">' . "\n", esc_url( $url ) );
	printf( '<meta property="og:site_name" content="%s">' . "\n", esc_attr( get_bloginfo( 'name' ) ) );
	if ( $img ) {
		printf( '<meta property="og:image" content="%s">' . "\n", esc_url( $img ) );
	}
	printf( '<meta name="twitter:card" content="%s">' . "\n", $img ? 'summary_large_image' : 'summary' );
	if ( 'article' === $type ) {
		printf( '<meta property="article:published_time" content="%s">' . "\n", esc_attr( get_the_date( 'c' ) ) );
		printf( '<meta property="article:modified_time" content="%s">' . "\n", esc_attr( get_the_modified_date( 'c' ) ) );
	}

	$graph = array();
	if ( is_front_page() ) {
		$graph[] = array(
			'@type'     => 'WebSite',
			'@id'       => home_url( '/#website' ),
			'url'       => home_url( '/' ),
			'name'      => get_bloginfo( 'name' ),
			'inLanguage' => 'it-IT',
			'publisher' => array( '@id' => home_url( '/#gianni' ) ),
		);
		$graph[] = gl_core_person();
	} elseif ( is_page( 'chi-sono' ) ) {
		$graph[] = array(
			'@type'      => 'ProfilePage',
			'url'        => get_permalink(),
			'mainEntity' => gl_core_person(),
		);
	} elseif ( is_singular( 'post' ) ) {
		$post    = get_queried_object();
		$article = array(
			'@type'            => 'BlogPosting',
			'headline'         => gl_core_clip( get_the_title( $post ), 110 ),
			'description'      => $desc,
			'datePublished'    => get_the_date( 'c', $post ),
			'dateModified'     => get_the_modified_date( 'c', $post ),
			'mainEntityOfPage' => get_permalink( $post ),
			'inLanguage'       => 'it-IT',
			'author'           => array( '@id' => home_url( '/#gianni' ), '@type' => 'Person', 'name' => 'Gianni L\'Abbate', 'url' => home_url( '/' ) ),
		);
		if ( $img ) {
			$article['image'] = $img;
		}
		$graph[] = $article;

		$crumbs = array(
			array( 'name' => 'Home', 'item' => home_url( '/' ) ),
		);
		$blog  = (int) get_option( 'page_for_posts' );
		$libri = ( function_exists( 'gl_libri_page' ) ? gl_libri_page() : null );
		if ( $libri && function_exists( 'gl_libri_is_libri_post' ) && gl_libri_is_libri_post( $post->ID ) ) {
			$crumbs[] = array( 'name' => get_the_title( $libri ), 'item' => get_permalink( $libri ) );
		} elseif ( $blog ) {
			$crumbs[] = array( 'name' => get_the_title( $blog ), 'item' => get_permalink( $blog ) );
		}
		$cats = get_the_category( $post->ID );
		if ( $cats ) {
			$crumbs[] = array( 'name' => $cats[0]->name, 'item' => get_category_link( $cats[0]->term_id ) );
		}
		$crumbs[] = array( 'name' => get_the_title( $post ), 'item' => get_permalink( $post ) );
		$list     = array();
		foreach ( $crumbs as $i => $c ) {
			$list[] = array( '@type' => 'ListItem', 'position' => $i + 1, 'name' => wp_strip_all_tags( $c['name'] ), 'item' => $c['item'] );
		}
		$graph[] = array( '@type' => 'BreadcrumbList', 'itemListElement' => $list );
	}
	if ( is_tax( 'gl_tema_libro' ) && function_exists( 'gl_libri_query' ) ) {
		$t     = get_queried_object();
		$items = array();
		foreach ( gl_libri_query( array( 'tema' => $t->slug ) ) as $i => $b ) {
			$book = array( '@type' => 'Book', 'name' => get_the_title( $b ) );
			$aut  = (string) get_post_meta( $b->ID, '_gl_autore', true );
			$asin = (string) get_post_meta( $b->ID, '_gl_asin', true );
			if ( $aut ) {
				$book['author'] = array_map(
					function ( $n ) {
						return array( '@type' => 'Person', 'name' => trim( $n ) );
					},
					explode( ',', $aut )
				);
			}
			if ( preg_match( '/^\d{9}[\dX]$/', $asin ) ) {
				$book['isbn'] = $asin;
			}
			$cover = function_exists( 'gl_libri_cover_url' ) ? gl_libri_cover_url( $b ) : '';
			if ( $cover ) {
				$book['image'] = $cover;
			}
			if ( has_excerpt( $b ) ) {
				$book['description'] = get_the_excerpt( $b );
			}
			$items[] = array( '@type' => 'ListItem', 'position' => $i + 1, 'item' => $book );
		}
		$graph[] = array(
			'@type'       => 'CollectionPage',
			'name'        => gl_libri_titolo( $t ),
			'url'         => $url,
			'inLanguage'  => 'it-IT',
			'description' => $desc,
			'author'      => array( '@id' => home_url( '/#gianni' ), '@type' => 'Person', 'name' => 'Gianni L\'Abbate' ),
			'mainEntity'  => array( '@type' => 'ItemList', 'numberOfItems' => count( $items ), 'itemListElement' => $items ),
		);
		$crumbs = array( array( 'Home', home_url( '/' ) ) );
		$libri  = ( function_exists( 'gl_libri_page' ) ? gl_libri_page() : null );
		if ( $libri ) {
			$crumbs[] = array( get_the_title( $libri ), get_permalink( $libri ) );
		}
		$crumbs[] = array( $t->name, $url );
		$list     = array();
		foreach ( $crumbs as $i => $c ) {
			$list[] = array( '@type' => 'ListItem', 'position' => $i + 1, 'name' => wp_strip_all_tags( $c[0] ), 'item' => $c[1] );
		}
		$graph[] = array( '@type' => 'BreadcrumbList', 'itemListElement' => $list );
	}
	if ( $graph ) {
		echo '<script type="application/ld+json">' . wp_json_encode( array( '@context' => 'https://schema.org', '@graph' => $graph ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "</script>\n";
	}
}
add_action( 'wp_head', 'gl_core_seo_head', 2 );

/**
 * Niente indicizzazione per ricerca interna e 404.
 *
 * @param array $robots Direttive.
 * @return array
 */
function gl_core_robots( $robots ) {
	$s = gl_core_settings();
	if ( ! empty( $s['seo_enabled'] ) && ! gl_core_seo_plugin_active() && ( is_search() || is_404() ) ) {
		$robots['noindex'] = true;
		$robots['follow']  = true;
	}
	return $robots;
}
add_filter( 'wp_robots', 'gl_core_robots' );
