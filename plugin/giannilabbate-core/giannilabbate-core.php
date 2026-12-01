<?php
/**
 * Plugin Name:       Gianni L'Abbate Core
 * Plugin URI:        https://www.giannilabbate.com/
 * Description:       Funzioni del sito giannilabbate.com: moduli newsletter e contatti, libri consigliati con link di affiliazione Amazon, formati del blog, configurazione guidata, redirect, SEO di base e pulizia. Pensato per il tema "Gianni L'Abbate".
 * Version:           1.1.0
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Author:            Gianni L'Abbate
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       giannilabbate-core
 *
 * @package giannilabbate-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'GL_CORE_VERSION', '1.1.0' );
define( 'GL_CORE_FILE', __FILE__ );
define( 'GL_CORE_DIR', plugin_dir_path( __FILE__ ) );

/**
 * Impostazioni con valori predefiniti.
 *
 * @return array
 */
function gl_core_settings() {
	$defaults = array(
		'notify_email'       => get_option( 'admin_email' ),
		'brevo_key'          => '',
		'brevo_list'         => '',
		'brevo_doi_template' => '',
		'brevo_doi_redirect' => '',
		'seo_enabled'        => 1,
		'og_image'           => '',
		'same_as'            => "https://instagram.com/giannilabbate\nhttps://twitter.com/giannilabbate",
		'redirects_enabled'  => 1,
		'redirects'          => gl_core_default_redirects(),
		'disable_emoji'      => 1,
		'amazon_tag'         => 'lbbgnn491-21',
		'amazon_domain'      => 'amazon.it',
		'amazon_rewrite'     => 1,
		'amazon_disclosure'  => 'In qualità di Affiliato Amazon ricevo un guadagno dagli acquisti idonei.',
		'libri_cats'         => 'libri, libri-marketing-comunicazione',
	);
	$saved = get_option( 'gl_core', array() );
	return wp_parse_args( is_array( $saved ) ? $saved : array(), $defaults );
}

/**
 * Chiave API Brevo: la costante in wp-config.php ha la precedenza sul valore salvato.
 *
 * @return string
 */
function gl_core_brevo_key() {
	if ( defined( 'GL_BREVO_API_KEY' ) && GL_BREVO_API_KEY ) {
		return (string) GL_BREVO_API_KEY;
	}
	$s = gl_core_settings();
	return (string) $s['brevo_key'];
}

/**
 * Redirect predefiniti dalle vecchie categorie ai nuovi temi.
 *
 * @return string
 */
function gl_core_default_redirects() {
	return implode(
		"\n",
		array(
			'/digital-marketing/ -> /temi/advertising-dati/',
			'/social-media/ -> /temi/content-design/',
			'/social-advertising/ -> /temi/advertising-dati/',
			'/facebook-ads/ -> /temi/advertising-dati/',
			'/instagram/ -> /temi/advertising-dati/',
			'/tik-tok-marketing/ -> /temi/advertising-dati/',
			'/content-creator/ -> /temi/content-design/',
			'/libri-marketing-comunicazione/ -> /libri/',
			'/strumenti-digital-social-media-marketing/ -> /stack/',
			'/tools/ -> /stack/',
			'/profile/admin/ -> /chi-sono/',
			'/tag/* -> /blog/',
		)
	);
}

require_once GL_CORE_DIR . 'includes/forms.php';
require_once GL_CORE_DIR . 'includes/amazon.php';
require_once GL_CORE_DIR . 'includes/libri.php';
require_once GL_CORE_DIR . 'includes/formati.php';
require_once GL_CORE_DIR . 'includes/setup.php';
require_once GL_CORE_DIR . 'includes/admin.php';
require_once GL_CORE_DIR . 'includes/seo.php';
require_once GL_CORE_DIR . 'includes/redirects.php';
require_once GL_CORE_DIR . 'includes/tweaks.php';

register_activation_hook( __FILE__, 'gl_core_activate' );
/**
 * Attivazione: registra i tipi di contenuto e aggiorna i permalink.
 */
function gl_core_activate() {
	gl_core_register_types();
	gl_libri_register();
	gl_formati_register();
	flush_rewrite_rules();
}

register_deactivation_hook( __FILE__, 'flush_rewrite_rules' );

/**
 * Link "Impostazioni" nella lista plugin.
 *
 * @param array $links Link esistenti.
 * @return array
 */
function gl_core_action_links( $links ) {
	array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=gl-core' ) ) . '">' . esc_html__( 'Impostazioni', 'giannilabbate-core' ) . '</a>' );
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'gl_core_action_links' );

/**
 * Dopo un aggiornamento del plugin (anche via FTP, senza riattivarlo) aggiorna una volta i permalink,
 * così i nuovi indirizzi (es. /formato/guide/) funzionano subito.
 */
function gl_core_maybe_upgrade() {
	if ( get_option( 'gl_core_version' ) !== GL_CORE_VERSION ) {
		flush_rewrite_rules( false );
		update_option( 'gl_core_version', GL_CORE_VERSION, false );
	}
}
add_action( 'init', 'gl_core_maybe_upgrade', 99 );
