<?php
/**
 * Redirect 301 dai vecchi indirizzi. Agisce solo sulle pagine che darebbero 404.
 *
 * @package giannilabbate-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Regole in formato [da, a, wildcard].
 *
 * @return array
 */
function gl_core_redirect_rules() {
	$s     = gl_core_settings();
	$rules = array();
	foreach ( explode( "\n", (string) $s['redirects'] ) as $line ) {
		$parts = array_map( 'trim', explode( '->', $line ) );
		if ( 2 !== count( $parts ) || '' === $parts[0] || '' === $parts[1] ) {
			continue;
		}
		$wild    = '*' === substr( $parts[0], -1 );
		$from    = $wild ? substr( $parts[0], 0, -1 ) : $parts[0];
		$rules[] = array( '/' . trim( $from, '/' ), $parts[1], $wild );
	}
	return $rules;
}

/**
 * Esegue il redirect se il percorso richiesto corrisponde a una regola.
 */
function gl_core_maybe_redirect() {
	$s = gl_core_settings();
	if ( empty( $s['redirects_enabled'] ) || ! is_404() ) {
		return;
	}
	$uri  = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	$path = (string) wp_parse_url( $uri, PHP_URL_PATH );
	$home = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
	if ( $home && '/' !== $home && 0 === strpos( $path, rtrim( $home, '/' ) ) ) {
		$path = substr( $path, strlen( rtrim( $home, '/' ) ) );
	}
	$path = '/' . trim( rawurldecode( $path ), '/' );

	foreach ( gl_core_redirect_rules() as $rule ) {
		list( $from, $to, $wild ) = $rule;
		$match = $wild ? ( 0 === strpos( $path . '/', rtrim( $from, '/' ) . '/' ) ) : ( $path === $from );
		if ( ! $match ) {
			continue;
		}
		$target = preg_match( '#^https?://#i', $to ) ? $to : home_url( '/' . ltrim( $to, '/' ) );
		if ( untrailingslashit( $target ) === untrailingslashit( home_url( $path ) ) ) {
			return;
		}
		wp_safe_redirect( $target, 301, 'Gianni L\'Abbate Core' );
		exit;
	}
}
add_action( 'template_redirect', 'gl_core_maybe_redirect', 1 );
