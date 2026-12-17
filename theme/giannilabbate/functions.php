<?php
/**
 * Gianni L'Abbate — funzioni del tema.
 *
 * @package giannilabbate
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'GIANNILABBATE_VERSION', '2.0.0' );

/**
 * Supporti del tema.
 */
function giannilabbate_setup() {
	add_theme_support( 'wp-block-styles' );
	add_theme_support( 'editor-styles' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'post-thumbnails' );
	add_editor_style( 'style.css' );
}
add_action( 'after_setup_theme', 'giannilabbate_setup' );

/**
 * CSS e JS del sito.
 */
function giannilabbate_assets() {
	wp_enqueue_style(
		'giannilabbate',
		get_stylesheet_uri(),
		array(),
		GIANNILABBATE_VERSION . '.' . (int) filemtime( get_stylesheet_directory() . '/style.css' )
	);
	wp_enqueue_script(
		'giannilabbate',
		get_theme_file_uri( 'assets/js/site.js' ),
		array(),
		GIANNILABBATE_VERSION . '.' . (int) filemtime( get_theme_file_path( 'assets/js/site.js' ) ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
}
add_action( 'wp_enqueue_scripts', 'giannilabbate_assets' );

/**
 * Stili dei pulsanti selezionabili nell'editor.
 */
function giannilabbate_block_styles() {
	register_block_style( 'core/button', array( 'name' => 'coral', 'label' => __( 'Corallo', 'giannilabbate' ) ) );
	register_block_style( 'core/button', array( 'name' => 'ink', 'label' => __( 'Nero', 'giannilabbate' ) ) );
	register_block_style( 'core/button', array( 'name' => 'ghost', 'label' => __( 'Contorno', 'giannilabbate' ) ) );
}
add_action( 'init', 'giannilabbate_block_styles' );

/**
 * Categoria dei pattern nell'editor.
 */
function giannilabbate_pattern_categories() {
	register_block_pattern_category(
		'giannilabbate',
		array( 'label' => __( 'Gianni L\'Abbate', 'giannilabbate' ) )
	);
}
add_action( 'init', 'giannilabbate_pattern_categories' );

/**
 * URL di un file del tema (usato nei pattern per loghi e immagini).
 *
 * @param string $path Percorso relativo alla cartella del tema.
 * @return string
 */
function giannilabbate_asset( $path ) {
	return esc_url( get_theme_file_uri( $path ) );
}

/**
 * URL di una categoria-tema, con ripiego su /temi/<slug>/ se la categoria non esiste ancora.
 *
 * @param string $slug Slug della categoria.
 * @return string
 */
function giannilabbate_cat_url( $slug ) {
	$term = get_term_by( 'slug', $slug, 'category' );
	if ( $term && ! is_wp_error( $term ) ) {
		$link = get_term_link( $term );
		if ( ! is_wp_error( $link ) ) {
			return esc_url( $link );
		}
	}
	return esc_url( home_url( '/temi/' . $slug . '/' ) );
}

/**
 * URL di un termine di una tassonomia (es. i formati del blog), con ripiego su /<base>/<slug>/.
 *
 * @param string $taxonomy Tassonomia.
 * @param string $slug     Slug del termine.
 * @param string $base     Base dell'indirizzo di ripiego.
 * @return string
 */
function giannilabbate_term_url( $taxonomy, $slug, $base ) {
	if ( taxonomy_exists( $taxonomy ) ) {
		$term = get_term_by( 'slug', $slug, $taxonomy );
		if ( $term && ! is_wp_error( $term ) ) {
			$link = get_term_link( $term );
			if ( ! is_wp_error( $link ) ) {
				return esc_url( $link );
			}
		}
	}
	return esc_url( home_url( '/' . $base . '/' . $slug . '/' ) );
}

/**
 * Senza il plugin "Gianni L'Abbate Core" gli shortcode dei libri non mostrano testo grezzo.
 */
function giannilabbate_fallback_shortcodes() {
	foreach ( array( 'gl_libri', 'gl_libri_pagina', 'gl_libri_tema', 'gl_progetti' ) as $tag ) {
		if ( ! shortcode_exists( $tag ) ) {
			add_shortcode( $tag, 'giannilabbate_missing_plugin_notice' );
		}
	}
}
add_action( 'init', 'giannilabbate_fallback_shortcodes', 99 );

/**
 * Avviso (solo per chi amministra) quando manca il plugin che genera le liste di libri.
 *
 * @return string
 */
function giannilabbate_missing_plugin_notice() {
	if ( ! current_user_can( 'activate_plugins' ) ) {
		return '';
	}
	return '<div class="card"><p><strong>Le liste di libri non compaiono perché il plugin "Gianni L\'Abbate Core" non è attivo.</strong> Vai in Plugin e premi Attiva. (Questo avviso lo vedi solo tu.)</p></div>';
}

/**
 * URL di una pagina dato lo slug, con ripiego su /<slug>/.
 *
 * @param string $slug Slug della pagina.
 * @return string
 */
function giannilabbate_page_url( $slug ) {
	$page = get_page_by_path( $slug, OBJECT, 'page' );
	if ( $page && 'page' === $page->post_type && 'publish' === $page->post_status ) {
		return esc_url( get_permalink( $page ) );
	}
	return esc_url( home_url( '/' . $slug . '/' ) );
}

/**
 * URL della pagina articoli (Blog).
 *
 * @return string
 */
function giannilabbate_blog_url() {
	$id = (int) get_option( 'page_for_posts' );
	if ( $id ) {
		return esc_url( get_permalink( $id ) );
	}
	return esc_url( home_url( '/blog/' ) );
}

/**
 * Favicon dal simbolo "g" se non è impostata un'icona del sito.
 */
function giannilabbate_favicon() {
	if ( has_site_icon() ) {
		return;
	}
	printf(
		'<link rel="icon" type="image/svg+xml" href="%s">' . "\n",
		giannilabbate_asset( 'assets/brand/mark-navy.svg' )
	);
}
add_action( 'wp_head', 'giannilabbate_favicon' );

/**
 * Link "sponsored" sui link Amazon dentro gli articoli.
 *
 * @param string $content Contenuto del post.
 * @return string
 */
function giannilabbate_affiliate_rel( $content ) {
	if ( function_exists( 'gl_amazon_filter_content' ) ) {
		return $content; // Ci pensa il plugin core (tag di affiliazione, rel, informativa).
	}
	return preg_replace_callback(
		'#<a\s([^>]*href="https?://(?:www\.)?(?:amzn\.to|amazon\.it)[^"]*"[^>]*)>#i',
		function ( $m ) {
			if ( false !== stripos( $m[1], 'rel=' ) ) {
				return $m[0];
			}
			return '<a ' . $m[1] . ' rel="sponsored noopener" target="_blank">';
		},
		$content
	);
}
add_filter( 'the_content', 'giannilabbate_affiliate_rel', 20 );

/**
 * Gli shortcode dei libri dentro i pattern dei template: li esegue il blocco Shortcode
 * (serve anche senza plugin, per mostrare l'avviso al posto del testo grezzo).
 *
 * @param string $content HTML del blocco.
 * @return string
 */
function giannilabbate_render_libri_shortcode( $content ) {
	if ( false === strpos( $content, '[gl_' ) ) {
		return $content;
	}
	return do_shortcode( shortcode_unautop( $content ) );
}
add_filter( 'render_block_core/shortcode', 'giannilabbate_render_libri_shortcode', 25 );

/**
 * Avatar di Gianni (lo stesso disegno della home) al posto di Gravatar per chi amministra il sito:
 * compare nella firma degli articoli, nel box autore e nei commenti.
 *
 * @param array $args        Dati dell'avatar.
 * @param mixed $id_or_email Utente, ID, email, post o commento.
 * @return array
 */
function giannilabbate_avatar_data( $args, $id_or_email ) {
	$user = false;
	if ( $id_or_email instanceof WP_User ) {
		$user = $id_or_email;
	} elseif ( $id_or_email instanceof WP_Post ) {
		$user = get_userdata( (int) $id_or_email->post_author );
	} elseif ( $id_or_email instanceof WP_Comment ) {
		$user = $id_or_email->user_id ? get_userdata( (int) $id_or_email->user_id ) : false;
	} elseif ( is_numeric( $id_or_email ) ) {
		$user = get_userdata( (int) $id_or_email );
	} elseif ( is_string( $id_or_email ) && is_email( $id_or_email ) ) {
		$user = get_user_by( 'email', $id_or_email );
	}
	if ( $user && user_can( $user, 'manage_options' ) ) {
		$args['url']          = get_theme_file_uri( 'assets/brand/avatar-gianni.svg' );
		$args['found_avatar'] = true;
	}
	return $args;
}
add_filter( 'pre_get_avatar_data', 'giannilabbate_avatar_data', 10, 2 );

/**
 * Firma dell'articolo: data, eventuale "aggiornato il" e tempo di lettura.
 *
 * @param string $html  HTML del blocco Data.
 * @param array  $block Blocco.
 * @return string
 */
function giannilabbate_byline_date( $html, $block ) {
	if ( empty( $block['attrs']['className'] ) || false === strpos( $block['attrs']['className'], 'byline-date' ) || ! is_singular( 'post' ) ) {
		return $html;
	}
	$post  = get_post( get_queried_object_id() );
	$text  = wp_strip_all_tags( preg_replace( '/\[\/?[a-z_]+[^\]]*\]/', ' ', $post->post_content ) );
	$words = count( preg_split( '/\s+/u', trim( $text ), -1, PREG_SPLIT_NO_EMPTY ) );
	$min   = max( 1, (int) round( $words / 200 ) );
	$extra = array();
	if ( strtotime( $post->post_modified ) - strtotime( $post->post_date ) > 7 * DAY_IN_SECONDS ) {
		/* translators: %s: data. */
		$extra[] = sprintf( __( 'aggiornato il %s', 'giannilabbate' ), get_the_modified_date( '', $post ) );
	}
	/* translators: %d: minuti. */
	$extra[] = sprintf( _n( '%d minuto di lettura', '%d minuti di lettura', $min, 'giannilabbate' ), $min );
	return preg_replace( '#</div>\s*$#', ' <span class="byline-extra">· ' . esc_html( implode( ' · ', $extra ) ) . '</span></div>', $html, 1 );
}
add_filter( 'render_block_core/post-date', 'giannilabbate_byline_date', 10, 2 );
