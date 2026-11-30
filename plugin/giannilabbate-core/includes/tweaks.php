<?php
/**
 * Pulizia e piccoli accorgimenti.
 *
 * @package giannilabbate-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Emoji del dispositivo invece delle immagini di WordPress (serve anche all'avatar animato del tema).
 */
function gl_core_disable_emoji() {
	$s = gl_core_settings();
	if ( empty( $s['disable_emoji'] ) ) {
		return;
	}
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	remove_action( 'admin_print_styles', 'print_emoji_styles' );
	remove_action( 'wp_enqueue_scripts', 'wp_enqueue_emoji_styles' );
	remove_action( 'admin_enqueue_scripts', 'wp_enqueue_emoji_styles' );
	remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
	remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
	remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );
	add_filter(
		'wp_resource_hints',
		function ( $urls, $relation ) {
			if ( 'dns-prefetch' === $relation ) {
				$urls = array_filter(
					$urls,
					function ( $u ) {
						return false === strpos( is_array( $u ) ? ( $u['href'] ?? '' ) : (string) $u, 's.w.org/images/core/emoji' );
					}
				);
			}
			return $urls;
		},
		10,
		2
	);
}
add_action( 'init', 'gl_core_disable_emoji' );

/* Meno rumore nell'head. */
remove_action( 'wp_head', 'wp_generator' );
remove_action( 'wp_head', 'wlwmanifest_link' );
remove_action( 'wp_head', 'rsd_link' );

/**
 * Nessun pingback via XML-RPC (spam e attacchi), il resto di XML-RPC resta attivo.
 *
 * @param array $methods Metodi.
 * @return array
 */
function gl_core_xmlrpc_methods( $methods ) {
	unset( $methods['pingback.ping'], $methods['pingback.extensions.getPingbacks'] );
	return $methods;
}
add_filter( 'xmlrpc_methods', 'gl_core_xmlrpc_methods' );

/**
 * Niente header X-Pingback.
 *
 * @param array $headers Header.
 * @return array
 */
function gl_core_headers( $headers ) {
	unset( $headers['X-Pingback'] );
	return $headers;
}
add_filter( 'wp_headers', 'gl_core_headers' );
