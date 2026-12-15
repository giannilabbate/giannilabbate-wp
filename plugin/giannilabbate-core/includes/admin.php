<?php
/**
 * Bacheca: menu, impostazioni, colonne, dettagli richiesta, esportazione iscritti.
 *
 * @package giannilabbate-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Menu "Gianni L'Abbate".
 */
function gl_core_admin_menu() {
	add_menu_page(
		__( 'Gianni L\'Abbate', 'giannilabbate-core' ),
		__( 'Gianni L\'Abbate', 'giannilabbate-core' ),
		'manage_options',
		'gl-core',
		'gl_core_render_page',
		'dashicons-admin-site-alt3',
		3
	);
	add_submenu_page( 'gl-core', __( 'Impostazioni', 'giannilabbate-core' ), __( 'Impostazioni', 'giannilabbate-core' ), 'manage_options', 'gl-core', 'gl_core_render_page' );
}
add_action( 'admin_menu', 'gl_core_admin_menu' );

/**
 * Registrazione delle impostazioni.
 */
function gl_core_register_settings() {
	register_setting(
		'gl_core_group',
		'gl_core',
		array(
			'type'              => 'array',
			'sanitize_callback' => 'gl_core_sanitize_settings',
		)
	);
}
add_action( 'admin_init', 'gl_core_register_settings' );

/**
 * Pulizia dei valori salvati.
 *
 * @param array $in Valori inviati.
 * @return array
 */
function gl_core_sanitize_settings( $in ) {
	$in   = is_array( $in ) ? $in : array();
	$prev = gl_core_settings();
	$out  = array(
		'notify_email'       => is_email( $in['notify_email'] ?? '' ) ? sanitize_email( $in['notify_email'] ) : get_option( 'admin_email' ),
		'brevo_key'          => isset( $in['brevo_key'] ) && '' !== trim( $in['brevo_key'] ) ? sanitize_text_field( $in['brevo_key'] ) : $prev['brevo_key'],
		'brevo_list'         => absint( $in['brevo_list'] ?? 0 ) ? absint( $in['brevo_list'] ) : '',
		'brevo_doi_template' => absint( $in['brevo_doi_template'] ?? 0 ) ? absint( $in['brevo_doi_template'] ) : '',
		'brevo_doi_redirect' => esc_url_raw( $in['brevo_doi_redirect'] ?? '' ),
		'seo_enabled'        => empty( $in['seo_enabled'] ) ? 0 : 1,
		'og_image'           => esc_url_raw( $in['og_image'] ?? '' ),
		'same_as'            => implode( "\n", array_filter( array_map( 'esc_url_raw', array_map( 'trim', explode( "\n", (string) ( $in['same_as'] ?? '' ) ) ) ) ) ),
		'redirects_enabled'  => empty( $in['redirects_enabled'] ) ? 0 : 1,
		'redirects'          => sanitize_textarea_field( $in['redirects'] ?? '' ),
		'disable_emoji'      => empty( $in['disable_emoji'] ) ? 0 : 1,
		'amazon_tag'         => preg_replace( '/[^A-Za-z0-9_-]/', '', (string) ( $in['amazon_tag'] ?? '' ) ),
		'amazon_domain'      => in_array( $in['amazon_domain'] ?? '', gl_core_amazon_domains(), true ) ? $in['amazon_domain'] : 'amazon.it',
		'amazon_rewrite'     => empty( $in['amazon_rewrite'] ) ? 0 : 1,
		'amazon_disclosure'  => sanitize_text_field( $in['amazon_disclosure'] ?? '' ),
		'classic_editor'     => empty( $in['classic_editor'] ) ? 0 : 1,
		'hide_author_boxes'  => empty( $in['hide_author_boxes'] ) ? 0 : 1,
		'amazon_api_id'      => sanitize_text_field( $in['amazon_api_id'] ?? '' ),
		'amazon_api_secret'  => isset( $in['amazon_api_secret'] ) && '' !== trim( $in['amazon_api_secret'] ) ? sanitize_text_field( $in['amazon_api_secret'] ) : ( empty( $in['amazon_api_secret_clear'] ) ? $prev['amazon_api_secret'] : '' ),
		'libri_cats'         => implode( ', ', array_filter( array_map( 'sanitize_title', explode( ',', (string) ( $in['libri_cats'] ?? '' ) ) ) ) ),
	);
	if ( ! empty( $in['brevo_key_clear'] ) ) {
		$out['brevo_key'] = '';
	}
	return $out;
}

/**
 * Negozi Amazon supportati.
 *
 * @return string[]
 */
function gl_core_amazon_domains() {
	return array( 'amazon.it', 'amazon.com', 'amazon.co.uk', 'amazon.de', 'amazon.fr', 'amazon.es' );
}

/**
 * Pagina con schede: Impostazioni e Configurazione.
 */
function gl_core_render_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$tab  = isset( $_GET['tab'] ) && 'setup' === $_GET['tab'] ? 'setup' : 'settings'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$base = admin_url( 'admin.php?page=gl-core' );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Gianni L\'Abbate Core', 'giannilabbate-core' ); ?></h1>
		<nav class="nav-tab-wrapper">
			<a href="<?php echo esc_url( $base ); ?>" class="nav-tab <?php echo 'settings' === $tab ? 'nav-tab-active' : ''; ?>"><?php esc_html_e( 'Impostazioni', 'giannilabbate-core' ); ?></a>
			<a href="<?php echo esc_url( $base . '&tab=setup' ); ?>" class="nav-tab <?php echo 'setup' === $tab ? 'nav-tab-active' : ''; ?>"><?php esc_html_e( 'Configurazione del sito', 'giannilabbate-core' ); ?></a>
		</nav>
		<?php
		if ( 'setup' === $tab ) {
			gl_core_render_setup();
		} else {
			gl_core_render_settings();
		}
		?>
	</div>
	<?php
}

/**
 * Scheda impostazioni.
 */
function gl_core_render_settings() {
	$s        = gl_core_settings();
	$has_key  = '' !== gl_core_brevo_key();
	$by_const = defined( 'GL_BREVO_API_KEY' ) && GL_BREVO_API_KEY;
	$seo_ext  = gl_core_seo_plugin_active();
	?>
	<form method="post" action="options.php">
		<?php settings_fields( 'gl_core_group' ); ?>
		<h2><?php esc_html_e( 'Modulo contatti', 'giannilabbate-core' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="gl-notify"><?php esc_html_e( 'Email che riceve le richieste', 'giannilabbate-core' ); ?></label></th>
				<td><input id="gl-notify" type="email" class="regular-text" name="gl_core[notify_email]" value="<?php echo esc_attr( $s['notify_email'] ); ?>">
				<p class="description"><?php esc_html_e( 'Le richieste sono salvate anche in "Richieste di contatto". Se le email non arrivano, installa un plugin SMTP (es. WP Mail SMTP).', 'giannilabbate-core' ); ?></p></td>
			</tr>
		</table>

		<h2><?php esc_html_e( 'Newsletter (Brevo)', 'giannilabbate-core' ); ?></h2>
		<p><?php esc_html_e( 'Gli iscritti sono sempre salvati in "Iscritti newsletter". Con Brevo configurato vengono anche aggiunti alla tua lista.', 'giannilabbate-core' ); ?></p>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="gl-brevo-key"><?php esc_html_e( 'Chiave API Brevo', 'giannilabbate-core' ); ?></label></th>
				<td>
					<?php if ( $by_const ) : ?>
						<p><?php esc_html_e( 'Impostata in wp-config.php (GL_BREVO_API_KEY).', 'giannilabbate-core' ); ?></p>
					<?php else : ?>
						<input id="gl-brevo-key" type="password" class="regular-text" name="gl_core[brevo_key]" value="" autocomplete="new-password" placeholder="<?php echo $has_key ? esc_attr__( 'Salvata — lascia vuoto per non cambiarla', 'giannilabbate-core' ) : 'xkeysib-…'; ?>">
						<?php if ( $has_key ) : ?>
							<label><input type="checkbox" name="gl_core[brevo_key_clear]" value="1"> <?php esc_html_e( 'Rimuovi la chiave', 'giannilabbate-core' ); ?></label>
						<?php endif; ?>
						<p class="description"><?php esc_html_e( 'Più sicuro: aggiungi define( \'GL_BREVO_API_KEY\', \'…\' ); in wp-config.php.', 'giannilabbate-core' ); ?></p>
					<?php endif; ?>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="gl-brevo-list"><?php esc_html_e( 'ID della lista', 'giannilabbate-core' ); ?></label></th>
				<td><input id="gl-brevo-list" type="number" min="1" class="small-text" name="gl_core[brevo_list]" value="<?php echo esc_attr( $s['brevo_list'] ); ?>"></td>
			</tr>
			<tr>
				<th scope="row"><label for="gl-brevo-doi"><?php esc_html_e( 'Doppio opt-in: ID del modello', 'giannilabbate-core' ); ?></label></th>
				<td><input id="gl-brevo-doi" type="number" min="1" class="small-text" name="gl_core[brevo_doi_template]" value="<?php echo esc_attr( $s['brevo_doi_template'] ); ?>">
				<p class="description"><?php esc_html_e( 'Consigliato. Se lo imposti, chi si iscrive riceve un’email di conferma prima di entrare in lista.', 'giannilabbate-core' ); ?></p></td>
			</tr>
			<tr>
				<th scope="row"><label for="gl-brevo-redir"><?php esc_html_e( 'Pagina dopo la conferma', 'giannilabbate-core' ); ?></label></th>
				<td><input id="gl-brevo-redir" type="url" class="regular-text" name="gl_core[brevo_doi_redirect]" value="<?php echo esc_attr( $s['brevo_doi_redirect'] ); ?>" placeholder="<?php echo esc_attr( home_url( '/' ) ); ?>"></td>
			</tr>
		</table>

		<h2><?php esc_html_e( 'Articoli', 'giannilabbate-core' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><?php esc_html_e( 'Editor', 'giannilabbate-core' ); ?></th>
				<td><label><input type="checkbox" name="gl_core[classic_editor]" value="1" <?php checked( $s['classic_editor'] ); ?>> <?php esc_html_e( 'Scrivi gli articoli con l\'editor classico (con il pulsante "Aggiungi libro")', 'giannilabbate-core' ); ?></label>
				<p><label><input type="checkbox" name="gl_core[hide_author_boxes]" value="1" <?php checked( $s['hide_author_boxes'] ); ?>> <?php esc_html_e( 'Togli dagli articoli i box autore aggiunti da altri plugin', 'giannilabbate-core' ); ?></label></p>
				<p class="description"><?php esc_html_e( 'Gli articoli delle categorie dei libri usano in automatico il layout "Articolo sui libri"; tutti gli altri il layout guida/articolo.', 'giannilabbate-core' ); ?></p></td>
			</tr>
		</table>

		<h2 id="amazon"><?php esc_html_e( 'Affiliazione Amazon e libri', 'giannilabbate-core' ); ?></h2>
		<p><?php esc_html_e( 'I link di affiliazione hanno questa forma: https://www.amazon.it/dp/CODICE/?tag=TUO-ID. Il codice (ASIN) lo ricavo dal link che incolli; l\'ID di monitoraggio è il tuo.', 'giannilabbate-core' ); ?></p>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="gl-amz-tag"><?php esc_html_e( 'ID di monitoraggio', 'giannilabbate-core' ); ?></label></th>
				<td><input id="gl-amz-tag" type="text" class="regular-text code" name="gl_core[amazon_tag]" value="<?php echo esc_attr( $s['amazon_tag'] ); ?>" placeholder="lbbgnn491-21">
				<p class="description"><?php esc_html_e( 'Lo trovi in Amazon Associates (programma-affiliazione.amazon.it) → in alto a destra, "Gestisci ID di monitoraggio". Per amazon.it finisce con -21.', 'giannilabbate-core' ); ?></p></td>
			</tr>
			<tr>
				<th scope="row"><label for="gl-amz-dom"><?php esc_html_e( 'Negozio', 'giannilabbate-core' ); ?></label></th>
				<td><select id="gl-amz-dom" name="gl_core[amazon_domain]">
					<?php foreach ( gl_core_amazon_domains() as $d ) : ?>
						<option value="<?php echo esc_attr( $d ); ?>" <?php selected( $s['amazon_domain'], $d ); ?>><?php echo esc_html( $d ); ?></option>
					<?php endforeach; ?>
				</select></td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Link negli articoli', 'giannilabbate-core' ); ?></th>
				<td><label><input type="checkbox" name="gl_core[amazon_rewrite]" value="1" <?php checked( $s['amazon_rewrite'] ); ?>> <?php esc_html_e( 'Aggiungi il mio ID a tutti i link Amazon negli articoli (i link brevi amzn.to restano come sono)', 'giannilabbate-core' ); ?></label>
				<p class="description"><?php esc_html_e( 'Se usi ancora un altro plugin di affiliazione che riscrive i link, tieni attivo solo uno dei due.', 'giannilabbate-core' ); ?></p></td>
			</tr>
			<tr>
				<th scope="row"><label for="gl-amz-disc"><?php esc_html_e( 'Informativa', 'giannilabbate-core' ); ?></label></th>
				<td><input id="gl-amz-disc" type="text" class="large-text" name="gl_core[amazon_disclosure]" value="<?php echo esc_attr( $s['amazon_disclosure'] ); ?>">
				<p class="description"><?php esc_html_e( 'Obbligatoria per il programma Amazon: appare sotto le liste di libri e in fondo agli articoli con link Amazon.', 'giannilabbate-core' ); ?></p></td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Copertine da Amazon (Creators API)', 'giannilabbate-core' ); ?></th>
				<td>
					<?php
					$test = get_transient( 'gl_amazon_test_' . get_current_user_id() );
					if ( $test ) {
						delete_transient( 'gl_amazon_test_' . get_current_user_id() );
						echo '<div class="notice notice-' . esc_attr( $test[0] ) . ' inline"><p>' . esc_html( $test[1] ) . '</p></div>';
					}
					$last_err = get_option( 'gl_amazon_last_error' );
					if ( $last_err ) {
						echo '<div class="notice notice-warning inline"><p>' . esc_html( sprintf( __( 'Ultimo aggiornamento non riuscito: %s', 'giannilabbate-core' ), $last_err ) ) . '</p></div>';
					}
					$by_c = defined( 'GL_AMAZON_CREDENTIAL_ID' );
					?>
					<p class="description" style="margin-bottom:8px"><?php esc_html_e( 'Con queste credenziali la copertina e i dati di ogni libro arrivano direttamente da Amazon e si aggiornano ogni giorno. Le crei in Amazon Associates → Strumenti → Creators API → Crea credenziali (versione 3.x). Senza, uso Google Books e Open Library.', 'giannilabbate-core' ); ?></p>
					<?php if ( $by_c ) : ?>
						<p><?php esc_html_e( 'Impostate in wp-config.php (GL_AMAZON_CREDENTIAL_ID e GL_AMAZON_CREDENTIAL_SECRET).', 'giannilabbate-core' ); ?></p>
					<?php else : ?>
						<p><label for="gl-amz-id"><?php esc_html_e( 'Credential ID', 'giannilabbate-core' ); ?></label><br><input id="gl-amz-id" type="text" class="regular-text code" name="gl_core[amazon_api_id]" value="<?php echo esc_attr( $s['amazon_api_id'] ); ?>" autocomplete="off"></p>
						<p><label for="gl-amz-secret"><?php esc_html_e( 'Credential Secret', 'giannilabbate-core' ); ?></label><br><input id="gl-amz-secret" type="password" class="regular-text code" name="gl_core[amazon_api_secret]" value="" autocomplete="new-password" placeholder="<?php echo '' !== $s['amazon_api_secret'] ? esc_attr__( 'Salvato — lascia vuoto per non cambiarlo', 'giannilabbate-core' ) : ''; ?>">
						<?php if ( '' !== $s['amazon_api_secret'] ) : ?>
							<label><input type="checkbox" name="gl_core[amazon_api_secret_clear]" value="1"> <?php esc_html_e( 'Rimuovi', 'giannilabbate-core' ); ?></label>
						<?php endif; ?></p>
					<?php endif; ?>
					<?php if ( gl_amazon_api_ready() ) : ?>
						<p><a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=gl_amazon_test' ), 'gl_amazon_test' ) ); ?>"><?php esc_html_e( 'Prova e aggiorna le copertine', 'giannilabbate-core' ); ?></a></p>
					<?php endif; ?>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="gl-libri-cats"><?php esc_html_e( 'Categorie dei libri', 'giannilabbate-core' ); ?></label></th>
				<td><input id="gl-libri-cats" type="text" class="regular-text code" name="gl_core[libri_cats]" value="<?php echo esc_attr( $s['libri_cats'] ); ?>">
				<p class="description"><?php esc_html_e( 'Slug delle categorie, separati da virgola. Questi articoli escono dal Blog e compaiono nella pagina Libri.', 'giannilabbate-core' ); ?></p></td>
			</tr>
		</table>

		<h2><?php esc_html_e( 'SEO di base', 'giannilabbate-core' ); ?></h2>
		<?php if ( $seo_ext ) : ?>
			<p><?php esc_html_e( 'Hai già un plugin SEO attivo: questa sezione resta spenta per evitare doppioni.', 'giannilabbate-core' ); ?></p>
		<?php endif; ?>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><?php esc_html_e( 'Meta e dati strutturati', 'giannilabbate-core' ); ?></th>
				<td><label><input type="checkbox" name="gl_core[seo_enabled]" value="1" <?php checked( $s['seo_enabled'] ); ?>> <?php esc_html_e( 'Description, Open Graph, schema Person, BlogPosting e breadcrumb', 'giannilabbate-core' ); ?></label></td>
			</tr>
			<tr>
				<th scope="row"><label for="gl-og"><?php esc_html_e( 'Immagine di condivisione predefinita', 'giannilabbate-core' ); ?></label></th>
				<td><input id="gl-og" type="url" class="regular-text" name="gl_core[og_image]" value="<?php echo esc_attr( $s['og_image'] ); ?>" placeholder="https://…/condivisione-1200x630.png"></td>
			</tr>
			<tr>
				<th scope="row"><label for="gl-same"><?php esc_html_e( 'Profili social (uno per riga)', 'giannilabbate-core' ); ?></label></th>
				<td><textarea id="gl-same" class="large-text" rows="4" name="gl_core[same_as]"><?php echo esc_textarea( $s['same_as'] ); ?></textarea></td>
			</tr>
		</table>

		<h2><?php esc_html_e( 'Redirect 301', 'giannilabbate-core' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><?php esc_html_e( 'Attivi', 'giannilabbate-core' ); ?></th>
				<td><label><input type="checkbox" name="gl_core[redirects_enabled]" value="1" <?php checked( $s['redirects_enabled'] ); ?>> <?php esc_html_e( 'Reindirizza solo gli indirizzi che non esistono più (404)', 'giannilabbate-core' ); ?></label></td>
			</tr>
			<tr>
				<th scope="row"><label for="gl-redir"><?php esc_html_e( 'Regole', 'giannilabbate-core' ); ?></label></th>
				<td><textarea id="gl-redir" class="large-text code" rows="12" name="gl_core[redirects]"><?php echo esc_textarea( $s['redirects'] ); ?></textarea>
				<p class="description"><?php esc_html_e( 'Una regola per riga: /vecchio-indirizzo/ -> /nuovo-indirizzo/. Un asterisco finale vale per tutto ciò che segue (es. /tag/* -> /blog/).', 'giannilabbate-core' ); ?></p></td>
			</tr>
		</table>

		<h2><?php esc_html_e( 'Pulizia', 'giannilabbate-core' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><?php esc_html_e( 'Emoji di WordPress', 'giannilabbate-core' ); ?></th>
				<td><label><input type="checkbox" name="gl_core[disable_emoji]" value="1" <?php checked( $s['disable_emoji'] ); ?>> <?php esc_html_e( 'Usa le emoji del dispositivo (più veloce, e l’avatar del tema resta animato)', 'giannilabbate-core' ); ?></label></td>
			</tr>
		</table>
		<?php submit_button( __( 'Salva', 'giannilabbate-core' ) ); ?>
	</form>
	<?php
}

/**
 * Scheda configurazione: checklist + pulsante.
 */
function gl_core_render_setup() {
	$done = get_transient( 'gl_core_setup_done_' . get_current_user_id() );
	if ( false !== $done ) {
		delete_transient( 'gl_core_setup_done_' . get_current_user_id() );
		echo '<div class="notice notice-success"><p>';
		echo $done ? esc_html( implode( ' · ', $done ) ) : esc_html__( 'Era già tutto a posto: nessuna modifica.', 'giannilabbate-core' );
		echo '</p></div>';
	}
	?>
	<p><?php esc_html_e( 'Controlla cosa serve al tema e crea quello che manca. Non cancella e non modifica contenuti esistenti; i permalink degli articoli non vengono toccati.', 'giannilabbate-core' ); ?></p>
	<table class="widefat striped" style="max-width:820px">
		<thead><tr><th><?php esc_html_e( 'Controllo', 'giannilabbate-core' ); ?></th><th><?php esc_html_e( 'Stato', 'giannilabbate-core' ); ?></th><th><?php esc_html_e( 'Dettaglio', 'giannilabbate-core' ); ?></th></tr></thead>
		<tbody>
		<?php foreach ( gl_core_checklist() as $row ) : ?>
			<tr>
				<td><?php echo esc_html( $row[0] ); ?></td>
				<td><?php echo $row[1] ? '<span style="color:#1a7f37;font-weight:600">✓ OK</span>' : '<span style="color:#b32d2e;font-weight:600">✗ Da fare</span>'; ?></td>
				<td><code><?php echo esc_html( $row[2] ); ?></code></td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top:20px">
		<input type="hidden" name="action" value="gl_core_setup">
		<?php wp_nonce_field( 'gl_core_setup' ); ?>
		<?php submit_button( __( 'Configura il sito', 'giannilabbate-core' ), 'primary', 'submit', false ); ?>
	</form>
	<p class="description" style="margin-top:12px"><?php esc_html_e( 'Crea le 4 categorie-tema e le pagine mancanti, imposta homepage e pagina Blog, e la base delle categorie "temi". La Privacy policy e la struttura dei permalink restano da controllare a mano.', 'giannilabbate-core' ); ?></p>
	<?php
}

/**
 * Colonne elenco richieste.
 *
 * @param array $cols Colonne.
 * @return array
 */
function gl_core_richiesta_columns( $cols ) {
	return array(
		'cb'          => $cols['cb'],
		'title'       => __( 'Richiesta', 'giannilabbate-core' ),
		'gl_email'    => __( 'Email', 'giannilabbate-core' ),
		'gl_azienda'  => __( 'Azienda', 'giannilabbate-core' ),
		'gl_mail'     => __( 'Notifica', 'giannilabbate-core' ),
		'date'        => $cols['date'],
	);
}
add_filter( 'manage_gl_richiesta_posts_columns', 'gl_core_richiesta_columns' );

/**
 * Colonne elenco iscritti.
 *
 * @param array $cols Colonne.
 * @return array
 */
function gl_core_iscritto_columns( $cols ) {
	return array(
		'cb'        => $cols['cb'],
		'title'     => __( 'Email', 'giannilabbate-core' ),
		'gl_brevo'  => __( 'Brevo', 'giannilabbate-core' ),
		'gl_source' => __( 'Pagina', 'giannilabbate-core' ),
		'date'      => $cols['date'],
	);
}
add_filter( 'manage_gl_iscritto_posts_columns', 'gl_core_iscritto_columns' );

/**
 * Valori delle colonne.
 *
 * @param string $col Colonna.
 * @param int    $id  ID.
 */
function gl_core_column_values( $col, $id ) {
	$map = array(
		'gl_email'   => '_gl_email',
		'gl_azienda' => '_gl_azienda',
		'gl_mail'    => '_gl_mail',
		'gl_source'  => '_gl_source',
	);
	if ( isset( $map[ $col ] ) ) {
		$v = (string) get_post_meta( $id, $map[ $col ], true );
		if ( 'gl_email' === $col && $v ) {
			echo '<a href="mailto:' . esc_attr( $v ) . '">' . esc_html( $v ) . '</a>';
		} elseif ( 'gl_source' === $col && $v ) {
			echo esc_html( wp_parse_url( $v, PHP_URL_PATH ) );
		} else {
			echo esc_html( $v );
		}
	}
	if ( 'gl_brevo' === $col ) {
		$labels = array(
			'off'   => __( 'non configurato', 'giannilabbate-core' ),
			'ok'    => __( 'in lista', 'giannilabbate-core' ),
			'doi'   => __( 'conferma inviata', 'giannilabbate-core' ),
			'error' => __( 'errore', 'giannilabbate-core' ),
		);
		$v = (string) get_post_meta( $id, '_gl_brevo', true );
		echo esc_html( $labels[ $v ] ?? $v );
	}
}
add_action( 'manage_gl_richiesta_posts_custom_column', 'gl_core_column_values', 10, 2 );
add_action( 'manage_gl_iscritto_posts_custom_column', 'gl_core_column_values', 10, 2 );

/**
 * Riquadro con i dati della richiesta.
 */
function gl_core_meta_boxes() {
	add_meta_box( 'gl-richiesta-dati', __( 'Dati del contatto', 'giannilabbate-core' ), 'gl_core_render_richiesta_box', 'gl_richiesta', 'side', 'high' );
}
add_action( 'add_meta_boxes', 'gl_core_meta_boxes' );

/**
 * Contenuto del riquadro.
 *
 * @param WP_Post $post Richiesta.
 */
function gl_core_render_richiesta_box( $post ) {
	$email = (string) get_post_meta( $post->ID, '_gl_email', true );
	$rows  = array(
		__( 'Email', 'giannilabbate-core' )    => $email,
		__( 'Azienda', 'giannilabbate-core' )  => get_post_meta( $post->ID, '_gl_azienda', true ),
		__( 'Servizio', 'giannilabbate-core' ) => get_post_meta( $post->ID, '_gl_servizio', true ),
		__( 'Pagina', 'giannilabbate-core' )   => get_post_meta( $post->ID, '_gl_source', true ),
		__( 'Consenso', 'giannilabbate-core' ) => get_post_meta( $post->ID, '_gl_consent', true ),
		__( 'Notifica', 'giannilabbate-core' ) => get_post_meta( $post->ID, '_gl_mail', true ),
	);
	echo '<dl>';
	foreach ( $rows as $k => $v ) {
		echo '<dt><strong>' . esc_html( $k ) . '</strong></dt><dd style="margin:0 0 8px;word-break:break-word">' . esc_html( (string) $v ) . '</dd>';
	}
	echo '</dl>';
	if ( $email ) {
		echo '<a class="button button-primary" href="mailto:' . esc_attr( $email ) . '">' . esc_html__( 'Rispondi', 'giannilabbate-core' ) . '</a>';
	}
}

/**
 * Pulsante "Esporta CSV" nell'elenco iscritti.
 *
 * @param string $which Posizione.
 */
function gl_core_export_button( $which ) {
	$screen = get_current_screen();
	if ( 'top' !== $which || ! $screen || 'gl_iscritto' !== $screen->post_type || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$url = wp_nonce_url( admin_url( 'admin-post.php?action=gl_core_export' ), 'gl_core_export' );
	echo '<div class="alignleft actions"><a class="button" href="' . esc_url( $url ) . '">' . esc_html__( 'Esporta CSV', 'giannilabbate-core' ) . '</a></div>';
}
add_action( 'manage_posts_extra_tablenav', 'gl_core_export_button' );

/**
 * Esportazione CSV degli iscritti.
 */
function gl_core_export_csv() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Permessi insufficienti.', 'giannilabbate-core' ) );
	}
	check_admin_referer( 'gl_core_export' );
	$ids = get_posts(
		array(
			'post_type'      => 'gl_iscritto',
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'orderby'        => 'date',
			'order'          => 'ASC',
		)
	);
	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename=iscritti-' . gmdate( 'Y-m-d' ) . '.csv' );
	$out = fopen( 'php://output', 'w' );
	fwrite( $out, "\xEF\xBB\xBF" );
	fputcsv( $out, array( 'email', 'data_iscrizione', 'consenso', 'brevo', 'pagina' ) );
	foreach ( $ids as $id ) {
		fputcsv(
			$out,
			array(
				get_the_title( $id ),
				get_post_time( 'Y-m-d H:i:s', false, $id ),
				get_post_meta( $id, '_gl_consent', true ),
				get_post_meta( $id, '_gl_brevo', true ),
				get_post_meta( $id, '_gl_source', true ),
			)
		);
	}
	fclose( $out );
	exit;
}
add_action( 'admin_post_gl_core_export', 'gl_core_export_csv' );
