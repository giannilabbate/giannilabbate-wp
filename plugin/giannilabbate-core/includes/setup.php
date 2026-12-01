<?php
/**
 * Configurazione guidata: categorie-tema, pagine, lettura, base categorie.
 *
 * @package giannilabbate-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Le quattro categorie-tema.
 *
 * @return array slug => [nome, descrizione]
 */
function gl_core_themes() {
	return array(
		'growth-hacking'           => array( 'Growth Hacking', 'Esperimenti, funnel e growth loop per crescere senza sprecare budget.' ),
		'intelligenza-artificiale' => array( 'Intelligenza Artificiale', 'Prompt, agenti e flussi di lavoro con l’IA per team di marketing.' ),
		'content-design'           => array( 'Content Design', 'Contenuti progettati per chi li legge: struttura, parole, formati.' ),
		'advertising-dati'         => array( 'Advertising & Dati', 'Campagne Meta, Google e TikTok misurate con tracciamento solido.' ),
	);
}

/**
 * Pagine richieste dal tema.
 *
 * @return array slug => [titolo, stato alla creazione]
 */
function gl_core_pages() {
	return array(
		'home'          => array( 'Home', 'publish' ),
		'blog'          => array( 'Blog', 'publish' ),
		'libri'         => array( 'Libri', 'publish' ),
		'stack'         => array( 'Stack', 'publish' ),
		'chi-sono'      => array( 'Chi sono', 'publish' ),
		'lavora-con-me' => array( 'Lavora con me', 'publish' ),
		'cookie-policy' => array( 'Cookie policy', 'draft' ),
	);
}

/**
 * Stato di ogni controllo.
 *
 * @return array Elenco di [etichetta, ok(bool), nota].
 */
function gl_core_checklist() {
	$items = array();

	$theme   = wp_get_theme();
	$items[] = array(
		'Tema "Gianni L\'Abbate" attivo',
		'giannilabbate' === get_stylesheet() || 'giannilabbate' === $theme->get_template(),
		$theme->get( 'Name' ),
	);

	foreach ( gl_core_themes() as $slug => $data ) {
		$items[] = array( 'Categoria ' . $data[0], (bool) get_term_by( 'slug', $slug, 'category' ), '/' . $slug . '/' );
	}
	foreach ( gl_formati() as $slug => $f ) {
		$items[] = array( 'Formato ' . $f[0], (bool) get_term_by( 'slug', $slug, 'gl_formato' ), '/formato/' . $slug . '/' );
	}
	$temi_libri = get_terms( array( 'taxonomy' => 'gl_tema_libro', 'hide_empty' => false, 'fields' => 'ids' ) );
	$items[]    = array( 'Temi dei libri', ! is_wp_error( $temi_libri ) && count( $temi_libri ) > 0, is_wp_error( $temi_libri ) ? '' : count( $temi_libri ) . ' temi' );
	$items[]    = array( 'ID di monitoraggio Amazon', '' !== gl_core_settings()['amazon_tag'], gl_core_settings()['amazon_tag'] ? gl_core_settings()['amazon_tag'] : 'Impostazioni → Affiliazione Amazon' );

	foreach ( gl_core_pages() as $slug => $data ) {
		$p       = get_page_by_path( $slug );
		$items[] = array( 'Pagina ' . $data[0], $p && 'publish' === $p->post_status, $p ? $p->post_status : 'mancante' );
	}
	$privacy = (int) get_option( 'wp_page_for_privacy_policy' );
	$items[] = array( 'Pagina Privacy policy pubblicata', $privacy && 'publish' === get_post_status( $privacy ), $privacy ? get_post_status( $privacy ) : 'non impostata' );

	$blog    = get_page_by_path( 'blog' );
	$items[] = array(
		'Lettura: homepage statica e pagina articoli "Blog"',
		'page' === get_option( 'show_on_front' ) && $blog && (int) get_option( 'page_for_posts' ) === (int) $blog->ID,
		'',
	);
	$items[] = array( 'Base delle categorie = "temi"', 'temi' === get_option( 'category_base' ), get_option( 'category_base' ) ? get_option( 'category_base' ) : 'category' );
	$items[] = array(
		'Permalink "Nome articolo" (/%postname%/)',
		'/%postname%/' === get_option( 'permalink_structure' ),
		get_option( 'permalink_structure' ) ? get_option( 'permalink_structure' ) : 'predefiniti',
	);
	return $items;
}

/**
 * Esegue la configurazione. Non cancella né sovrascrive contenuti esistenti.
 *
 * @return string[] Azioni eseguite.
 */
function gl_core_run_setup() {
	$done = array();

	foreach ( gl_core_themes() as $slug => $data ) {
		if ( ! get_term_by( 'slug', $slug, 'category' ) ) {
			$r = wp_insert_term( $data[0], 'category', array( 'slug' => $slug, 'description' => $data[1] ) );
			if ( ! is_wp_error( $r ) ) {
				$done[] = 'Creata la categoria ' . $data[0];
			}
		}
	}

	foreach ( gl_core_pages() as $slug => $data ) {
		$p = get_page_by_path( $slug );
		if ( ! $p ) {
			$content = 'cookie-policy' === $slug ? '<!-- wp:paragraph --><p>[TESTO LEGALE da far compilare a un professionista]</p><!-- /wp:paragraph -->' : '';
			$id      = wp_insert_post(
				array(
					'post_type'    => 'page',
					'post_status'  => $data[1],
					'post_title'   => $data[0],
					'post_name'    => $slug,
					'post_content' => $content,
				)
			);
			if ( $id && ! is_wp_error( $id ) ) {
				$done[] = 'Creata la pagina ' . $data[0] . ( 'draft' === $data[1] ? ' (bozza)' : '' );
			}
		}
	}

	$done = array_merge( $done, gl_libri_ensure_page(), gl_formati_ensure_terms() );
	$n    = gl_formati_assign_default();
	if ( $n ) {
		$done[] = sprintf( 'Formato "Articoli" assegnato a %d articoli che non ne avevano uno', $n );
	}
	foreach ( gl_libri_temi_default() as $slug => $name ) {
		if ( ! get_term_by( 'slug', $slug, 'gl_tema_libro' ) ) {
			$r = wp_insert_term( $name, 'gl_tema_libro', array( 'slug' => $slug ) );
			if ( ! is_wp_error( $r ) ) {
				$done[] = 'Creato il tema dei libri ' . $name;
			}
		}
	}

	$home = get_page_by_path( 'home' );
	$blog = get_page_by_path( 'blog' );
	if ( $home && $blog ) {
		if ( 'page' !== get_option( 'show_on_front' ) || (int) get_option( 'page_for_posts' ) !== (int) $blog->ID ) {
			update_option( 'show_on_front', 'page' );
			if ( ! (int) get_option( 'page_on_front' ) ) {
				update_option( 'page_on_front', (int) $home->ID );
			}
			update_option( 'page_for_posts', (int) $blog->ID );
			$done[] = 'Impostata la lettura: homepage statica, articoli nella pagina Blog';
		}
	}

	if ( 'temi' !== get_option( 'category_base' ) ) {
		update_option( 'category_base', 'temi' );
		$done[] = 'Base delle categorie impostata su "temi"';
	}

	flush_rewrite_rules();
	return $done;
}

/**
 * Gestione del pulsante "Configura il sito".
 */
function gl_core_handle_setup() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Permessi insufficienti.', 'giannilabbate-core' ) );
	}
	check_admin_referer( 'gl_core_setup' );
	$done = gl_core_run_setup();
	set_transient( 'gl_core_setup_done_' . get_current_user_id(), $done, 120 );
	wp_safe_redirect( admin_url( 'admin.php?page=gl-core&tab=setup' ) );
	exit;
}
add_action( 'admin_post_gl_core_setup', 'gl_core_handle_setup' );

/**
 * Le pagine gestite dal tema (Chi sono, Stack, Lavora con me, Libri, Blog, Home) usano sempre i modelli del tema.
 * Se una pagina ha ancora un modello del vecchio tema o di un page builder (es. Elementor "Canvas" o
 * "Header e footer"), quel modello toglie header e footer e mostra il vecchio contenuto: qui viene ignorato.
 *
 * @param mixed  $value    Valore (null = nessun intervento).
 * @param int    $post_id  ID.
 * @param string $meta_key Chiave.
 * @return mixed
 */
function gl_core_force_theme_templates( $value, $post_id, $meta_key ) {
	if ( '_wp_page_template' !== $meta_key || is_admin() ) {
		return $value;
	}
	$post = get_post( $post_id );
	if ( ! $post || 'page' !== $post->post_type || ! array_key_exists( $post->post_name, gl_core_pages() ) ) {
		return $value;
	}
	return array( 'default' );
}
add_filter( 'get_post_metadata', 'gl_core_force_theme_templates', 10, 3 );
