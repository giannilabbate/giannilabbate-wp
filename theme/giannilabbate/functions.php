<?php
/**
 * Gianni L'Abbate — funzioni del tema.
 *
 * @package giannilabbate
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'GIANNILABBATE_VERSION', '1.6.2' );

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
	foreach ( array( 'gl_libri', 'gl_libri_pagina', 'gl_libri_tema' ) as $tag ) {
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
	if ( false === strpos( $content, '[gl_libri' ) ) {
		return $content;
	}
	return do_shortcode( shortcode_unautop( $content ) );
}
add_filter( 'render_block_core/shortcode', 'giannilabbate_render_libri_shortcode', 25 );
