<?php
/**
 * Articoli: editor classico, due layout (guida/articolo e articolo sui libri),
 * schede libro dentro gli articoli con lo shortcode [libro] e il pulsante "Aggiungi libro".
 *
 * @package giannilabbate-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ---------- Editor classico ---------- */

/**
 * Gli articoli si scrivono con l'editor classico (impostazione "Editor classico per gli articoli").
 *
 * @param bool   $use       Usa l'editor a blocchi.
 * @param string $post_type Tipo di contenuto.
 * @return bool
 */
function gl_articoli_classic_editor( $use, $post_type ) {
	if ( 'post' === $post_type && gl_core_settings()['classic_editor'] ) {
		return false;
	}
	return $use;
}
add_filter( 'use_block_editor_for_post_type', 'gl_articoli_classic_editor', 20, 2 );

/* ---------- Layout ---------- */

/**
 * Gli articoli delle categorie dei libri usano il modello "Articolo sui libri"
 * (salvo un modello scelto a mano nell'articolo).
 *
 * @param string[] $templates Gerarchia dei modelli.
 * @return string[]
 */
function gl_articoli_template_hierarchy( $templates ) {
	$post = get_queried_object();
	if ( $post instanceof WP_Post && 'post' === $post->post_type && ! get_page_template_slug( $post ) && gl_libri_is_libri_post( $post->ID ) ) {
		array_unshift( $templates, 'articolo-libri' );
	}
	return $templates;
}
add_filter( 'single_template_hierarchy', 'gl_articoli_template_hierarchy' );

/* ---------- Shortcode [libro] ---------- */

/**
 * Riparte da 01 la numerazione delle schede a ogni articolo.
 *
 * @param string $content Contenuto.
 * @return string
 */
function gl_libro_reset_counter( $content ) {
	$GLOBALS['gl_libro_n'] = 0;
	return $content;
}
add_filter( 'the_content', 'gl_libro_reset_counter', 1 );

/**
 * Trova il libro della sezione Libri a cui si riferisce uno shortcode.
 *
 * @param array $a       Attributi.
 * @param int   $post_id Articolo (per i link brevi già risolti al salvataggio).
 * @return WP_Post|null
 */
function gl_libro_find( $a, $post_id = 0 ) {
	if ( ! empty( $a['id'] ) ) {
		$p = get_post( (int) $a['id'] );
		return ( $p && 'gl_libro' === $p->post_type ) ? $p : null;
	}
	$link = isset( $a['link'] ) ? trim( (string) $a['link'] ) : '';
	$asin = ! empty( $a['asin'] ) ? strtoupper( (string) $a['asin'] ) : gl_amazon_asin( $link, false );
	if ( ! $asin && $link && $post_id ) {
		$map  = (array) get_post_meta( $post_id, '_gl_libro_asins', true );
		$asin = $map[ md5( $link ) ] ?? '';
	}
	if ( ! $asin ) {
		return null;
	}
	$q = get_posts(
		array(
			'post_type'   => 'gl_libro',
			'post_status' => array( 'publish', 'draft' ),
			'meta_key'    => '_gl_asin', // phpcs:ignore
			'meta_value'  => $asin, // phpcs:ignore
			'numberposts' => 1,
		)
	);
	return $q ? $q[0] : null;
}

/**
 * [libro link="https://amzn.eu/…" livello="base" per="chi inizia"]Perché lo consiglio.[/libro]
 * Mostra la scheda del libro (copertina, titolo, autore, livello, pulsante Amazon con il tuo ID).
 * Il libro viene aggiunto da solo alla sezione Libri quando salvi l'articolo.
 *
 * @param array  $atts    Attributi: link | asin | id, livello, per, titolo, autore.
 * @param string $content Testo tra i tag.
 * @return string
 */
function gl_libro_shortcode( $atts, $content = '' ) {
	$a = shortcode_atts(
		array( 'link' => '', 'asin' => '', 'id' => '', 'livello' => '', 'per' => '', 'titolo' => '', 'autore' => '' ),
		$atts,
		'libro'
	);
	$GLOBALS['gl_libro_n'] = (int) ( $GLOBALS['gl_libro_n'] ?? 0 ) + 1;
	$n    = $GLOBALS['gl_libro_n'];
	$txt  = trim( (string) $content );
	$book = gl_libro_find( $a, (int) get_the_ID() );
	$over = array(
		'livello' => isset( gl_libri_livelli()[ sanitize_key( $a['livello'] ) ] ) ? sanitize_key( $a['livello'] ) : '',
		'per'     => sanitize_text_field( $a['per'] ),
		'txt'     => $txt,
		'titolo'  => sanitize_text_field( $a['titolo'] ),
		'autore'  => sanitize_text_field( $a['autore'] ),
	);
	if ( $book ) {
		return gl_libri_card( $book, $n, 'h2', $over );
	}

	// Libro non ancora nella sezione Libri (es. salvataggio non riuscito): scheda semplice con il link affiliato.
	$link  = $a['link'] ? gl_amazon_tag_url( esc_url_raw( $a['link'] ) ) : ( $a['asin'] ? gl_amazon_link( strtoupper( $a['asin'] ) ) : '' );
	$title = $a['titolo'] ? $a['titolo'] : __( 'Libro consigliato', 'giannilabbate-core' );
	$liv   = $over['livello'] ? $over['livello'] : 'base';
	$h     = '<div class="book livello-' . esc_attr( $liv ) . '"><div class="cover"><p>' . esc_html( $title ) . '</p></div><div class="body">';
	$h    .= '<p class="idx">' . esc_html( str_pad( (string) $n, 2, '0', STR_PAD_LEFT ) ) . '</p><h2 class="wp-block-heading">' . esc_html( $title ) . '</h2>';
	if ( $a['autore'] ) {
		$h .= '<p class="muted">' . esc_html( $a['autore'] ) . '</p>';
	}
	if ( $txt ) {
		$h .= '<div class="txt">' . wp_kses_post( wpautop( $txt ) ) . '</div>';
	}
	if ( $link ) {
		$h .= '<div class="wp-block-buttons"><div class="wp-block-button is-style-ink"><a class="wp-block-button__link wp-element-button" href="' . esc_url( $link ) . '" rel="sponsored nofollow noopener" target="_blank">' . esc_html__( 'Vedi su Amazon', 'giannilabbate-core' ) . '</a></div></div><p class="aff">' . esc_html__( 'Link affiliato', 'giannilabbate-core' ) . '</p>';
	}
	return $h . '</div></div>';
}
add_shortcode( 'libro', 'gl_libro_shortcode' );

/**
 * Al salvataggio dell'articolo: ogni [libro] con un link nuovo diventa un libro della sezione Libri
 * (con dati, copertina e tema presi dalle categorie dell'articolo).
 *
 * @param int     $post_id Articolo.
 * @param WP_Post $post    Oggetto.
 */
function gl_libro_sync_on_save( $post_id, $post ) {
	if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) || 'trash' === $post->post_status ) {
		return;
	}
	$m = array();
	if ( false !== strpos( $post->post_content, '[libro' ) ) {
		preg_match_all( '/' . get_shortcode_regex( array( 'libro' ) ) . '/s', $post->post_content, $m, PREG_SET_ORDER );
	}
	// Link Amazon incollati da soli su una riga: diventano schede libro.
	foreach ( gl_libro_standalone_links( $post->post_content ) as $url ) {
		$m[] = array( '', '', 'libro', ' link="' . str_replace( '"', '', $url ) . '"', '', '' );
	}
	if ( ! $m ) {
		return;
	}
	$map = (array) get_post_meta( $post_id, '_gl_libro_asins', true );

	// Tema dei libri: le categorie dell'articolo con lo stesso slug di un tema; altrimenti "Digital Marketing".
	$temi = array();
	foreach ( wp_get_post_categories( $post_id, array( 'fields' => 'slugs' ) ) as $slug ) {
		$t = get_term_by( 'slug', $slug, 'gl_tema_libro' );
		if ( $t ) {
			$temi[] = (int) $t->term_id;
		}
	}
	if ( ! $temi ) {
		$t = get_term_by( 'slug', 'digital-marketing', 'gl_tema_libro' );
		if ( $t ) {
			$temi[] = (int) $t->term_id;
		}
	}

	foreach ( array_slice( $m, 0, 40 ) as $sc ) {
		$a = shortcode_parse_atts( $sc[3] );
		$a = is_array( $a ) ? $a : array();
		if ( ! empty( $a['id'] ) || empty( $a['link'] ) && empty( $a['asin'] ) ) {
			continue;
		}
		$link = trim( (string) ( $a['link'] ?? '' ) );
		$asin = ! empty( $a['asin'] ) ? strtoupper( $a['asin'] ) : gl_amazon_asin( $link );
		if ( ! $asin ) {
			continue;
		}
		if ( $link ) {
			$map[ md5( $link ) ] = $asin;
		}
		$existing = gl_libro_find( array( 'asin' => $asin ) );
		if ( $existing ) {
			// Nome e autore scritti nell'articolo completano un libro rimasto senza dati.
			if ( ! empty( $a['titolo'] ) && ( '' === trim( $existing->post_title ) || 'Libro ' . $asin === $existing->post_title ) ) {
				wp_update_post( array( 'ID' => $existing->ID, 'post_title' => sanitize_text_field( $a['titolo'] ) ) );
				if ( 'draft' === $existing->post_status ) {
					wp_update_post( array( 'ID' => $existing->ID, 'post_status' => 'publish' ) );
				}
			}
			if ( ! empty( $a['autore'] ) && ! get_post_meta( $existing->ID, '_gl_autore', true ) ) {
				update_post_meta( $existing->ID, '_gl_autore', sanitize_text_field( $a['autore'] ) );
			}
			continue;
		}
		$id = wp_insert_post(
			array(
				'post_type'    => 'gl_libro',
				'post_status'  => 'publish',
				'post_title'   => ! empty( $a['titolo'] ) ? sanitize_text_field( $a['titolo'] ) : 'Libro ' . $asin,
				'post_excerpt' => wp_strip_all_tags( (string) $sc[5] ),
			)
		);
		if ( ! $id || is_wp_error( $id ) ) {
			continue;
		}
		update_post_meta( $id, '_gl_amazon_url', esc_url_raw( $link ? $link : gl_amazon_link( $asin ) ) );
		update_post_meta( $id, '_gl_asin', $asin );
		$liv = sanitize_key( $a['livello'] ?? 'base' );
		update_post_meta( $id, '_gl_livello', isset( gl_libri_livelli()[ $liv ] ) ? $liv : 'base' );
		if ( ! empty( $a['per'] ) ) {
			update_post_meta( $id, '_gl_per', sanitize_text_field( $a['per'] ) );
		}
		if ( ! empty( $a['autore'] ) ) {
			update_post_meta( $id, '_gl_autore', sanitize_text_field( $a['autore'] ) );
		}
		if ( $temi ) {
			wp_set_object_terms( $id, $temi, 'gl_tema_libro' );
		}
		$r = gl_libri_autofill( $id );
		if ( is_wp_error( $r ) && empty( $a['titolo'] ) ) {
			wp_update_post( array( 'ID' => $id, 'post_status' => 'draft' ) );
		}
	}
	update_post_meta( $post_id, '_gl_libro_asins', $map );
}
add_action( 'save_post_post', 'gl_libro_sync_on_save', 20, 2 );

/* ---------- Filtro per livello e articoli correlati (modello "Articolo sui libri") ---------- */

/**
 * [gl_libri_filtro] — pillole "Livello" sopra l'articolo, se contiene almeno due libri.
 *
 * @return string
 */
function gl_libri_filtro_shortcode() {
	$post = get_post( get_queried_object_id() );
	if ( ! $post || substr_count( $post->post_content, '[libro' ) < 2 ) {
		return '';
	}
	$h  = '<div class="pills libri-filtro-art" data-filtro-livello role="group" aria-label="' . esc_attr__( 'Filtra i libri per livello', 'giannilabbate-core' ) . '"><span class="pills-label">' . esc_html__( 'Livello', 'giannilabbate-core' ) . '</span>';
	$h .= '<button class="pill" type="button" data-livello="tutti" aria-pressed="true">' . esc_html__( 'Tutti', 'giannilabbate-core' ) . '</button>';
	foreach ( gl_libri_livelli() as $k => $label ) {
		$h .= '<button class="pill" type="button" data-livello="' . esc_attr( $k ) . '" aria-pressed="false">' . esc_html( $label ) . '</button>';
	}
	return $h . '</div>';
}
add_shortcode( 'gl_libri_filtro', 'gl_libri_filtro_shortcode' );

/**
 * [gl_libri_correlati] — altri articoli sui libri e link alla sezione Libri.
 *
 * @return string
 */
function gl_libri_correlati_shortcode() {
	$cats  = gl_libri_cat_ids();
	$page  = gl_libri_page();
	$posts = $cats ? get_posts(
		array(
			'category__in' => $cats,
			'post__not_in' => array( (int) get_queried_object_id() ),
			'numberposts'  => 3,
			'post_status'  => 'publish',
		)
	) : array();
	$h = '<div class="libri-correlati">';
	if ( $posts ) {
		$h .= gl_libri_articoli_html( $posts, __( 'Altre liste di libri', 'giannilabbate-core' ) );
	}
	if ( $page ) {
		$h .= '<p><a class="libri-tutti" href="' . esc_url( get_permalink( $page ) ) . '">' . esc_html__( 'Tutti i libri consigliati, divisi per tema →', 'giannilabbate-core' ) . '</a></p>';
	}
	return $h . '</div>';
}
add_shortcode( 'gl_libri_correlati', 'gl_libri_correlati_shortcode' );

/* ---------- Pulsante "Aggiungi libro" nell'editor classico ---------- */

/**
 * Pulsante accanto ad "Aggiungi media".
 *
 * @param string $editor_id Editor.
 */
function gl_libro_media_button( $editor_id ) {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( 'content' !== $editor_id || ! $screen || 'post' !== $screen->post_type ) {
		return;
	}
	echo '<button type="button" class="button gl-libro-btn" id="gl-libro-open"><span class="dashicons dashicons-book-alt" style="vertical-align:text-top;margin-right:3px"></span>' . esc_html__( 'Aggiungi libro', 'giannilabbate-core' ) . '</button>';
}
add_action( 'media_buttons', 'gl_libro_media_button', 20 );

/**
 * Finestra per inserire una scheda libro.
 */
function gl_libro_dialog() {
	$screen = get_current_screen();
	if ( ! $screen || 'post' !== $screen->base || 'post' !== $screen->post_type ) {
		return;
	}
	$books = get_posts( array( 'post_type' => 'gl_libro', 'post_status' => array( 'publish', 'draft' ), 'numberposts' => 300, 'orderby' => 'title', 'order' => 'ASC' ) );
	?>
	<dialog id="gl-libro-dialog" style="max-width:560px;width:94vw;border:0;border-radius:8px;padding:0;box-shadow:0 20px 60px rgba(0,0,0,.3)">
		<form method="dialog" style="padding:20px 24px;display:flex;flex-direction:column;gap:14px">
			<h2 style="margin:0"><?php esc_html_e( 'Aggiungi un libro all\'articolo', 'giannilabbate-core' ); ?></h2>
			<p style="margin:0;color:#50575e"><?php esc_html_e( 'Scorciatoia: puoi anche incollare il link Amazon direttamente nel testo, da solo su una riga, e diventa la scheda. Qui puoi in più scrivere titolo e autore, scegliere livello, per chi è e il tuo commento.', 'giannilabbate-core' ); ?></p>
			<label><strong><?php esc_html_e( 'Link Amazon', 'giannilabbate-core' ); ?></strong><br><input type="url" id="gl-l-link" class="widefat" placeholder="https://www.amazon.it/dp/… o https://amzn.eu/d/…"></label>
			<?php if ( $books ) : ?>
				<label><strong><?php esc_html_e( 'oppure scegli un libro già presente', 'giannilabbate-core' ); ?></strong><br>
					<select id="gl-l-id" class="widefat"><option value=""><?php esc_html_e( '— nessuno —', 'giannilabbate-core' ); ?></option>
						<?php foreach ( $books as $b ) : ?>
							<option value="<?php echo (int) $b->ID; ?>"><?php echo esc_html( get_the_title( $b ) ); ?></option>
						<?php endforeach; ?>
					</select></label>
			<?php endif; ?>
			<div style="display:flex;gap:12px;flex-wrap:wrap">
				<label style="flex:3 1 260px"><strong><?php esc_html_e( 'Titolo del libro', 'giannilabbate-core' ); ?></strong><br><input type="text" id="gl-l-tit" class="widefat" placeholder="<?php esc_attr_e( 'facoltativo: se vuoto lo cerco io', 'giannilabbate-core' ); ?>"></label>
				<label style="flex:2 1 180px"><strong><?php esc_html_e( 'Autore', 'giannilabbate-core' ); ?></strong><br><input type="text" id="gl-l-aut" class="widefat" placeholder="<?php esc_attr_e( 'facoltativo', 'giannilabbate-core' ); ?>"></label>
			</div>
			<div style="display:flex;gap:12px;flex-wrap:wrap">
				<label style="flex:1 1 140px"><strong><?php esc_html_e( 'Livello', 'giannilabbate-core' ); ?></strong><br><select id="gl-l-liv" class="widefat">
					<?php foreach ( gl_libri_livelli() as $k => $label ) : ?>
						<option value="<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select></label>
				<label style="flex:2 1 220px"><strong><?php esc_html_e( 'Per chi è', 'giannilabbate-core' ); ?></strong><br><input type="text" id="gl-l-per" class="widefat" placeholder="<?php esc_attr_e( 'es. chi inizia con le ads', 'giannilabbate-core' ); ?>"></label>
			</div>
			<label><strong><?php esc_html_e( 'Perché lo consiglio', 'giannilabbate-core' ); ?></strong><br><textarea id="gl-l-txt" rows="4" class="widefat"></textarea></label>
			<p id="gl-l-err" style="margin:0;color:#b32d2e" hidden><?php esc_html_e( 'Incolla un link Amazon o scegli un libro dalla lista.', 'giannilabbate-core' ); ?></p>
			<div style="display:flex;gap:8px;justify-content:flex-end">
				<button class="button" value="cancel"><?php esc_html_e( 'Annulla', 'giannilabbate-core' ); ?></button>
				<button class="button button-primary" id="gl-l-ok" value="ok"><?php esc_html_e( 'Inserisci la scheda', 'giannilabbate-core' ); ?></button>
			</div>
		</form>
	</dialog>
	<script>
	( function () {
		var d = document.getElementById( 'gl-libro-dialog' ), open = document.getElementById( 'gl-libro-open' );
		if ( ! d || ! open ) { return; }
		var $ = function ( id ) { return document.getElementById( id ); };
		var q = function ( v ) { return String( v || '' ).replace( /"/g, '”' ).replace( /\]/g, ')' ).trim(); };
		open.addEventListener( 'click', function () {
			[ 'gl-l-link', 'gl-l-tit', 'gl-l-aut', 'gl-l-per', 'gl-l-txt' ].forEach( function ( id ) { $( id ).value = ''; } );
			if ( $( 'gl-l-id' ) ) { $( 'gl-l-id' ).value = ''; }
			$( 'gl-l-err' ).hidden = true;
			d.showModal();
		} );
		$( 'gl-l-ok' ).addEventListener( 'click', function ( e ) {
			var link = q( $( 'gl-l-link' ).value ), id = $( 'gl-l-id' ) ? $( 'gl-l-id' ).value : '';
			if ( ! link && ! id ) { e.preventDefault(); $( 'gl-l-err' ).hidden = false; return; }
			// Solo il link, livello base e niente note: basta il link su una riga (diventa la scheda da solo).
			if ( link && ! id && 'base' === $( 'gl-l-liv' ).value && ! $( 'gl-l-tit' ).value.trim() && ! $( 'gl-l-aut' ).value.trim() && ! $( 'gl-l-per' ).value.trim() && ! $( 'gl-l-txt' ).value.trim() ) {
				window.send_to_editor( '\n\n' + link + '\n\n' );
				return;
			}
			var sc = '[libro ' + ( id ? 'id="' + id + '"' : 'link="' + link + '"' ) + ' livello="' + $( 'gl-l-liv' ).value + '"';
			if ( $( 'gl-l-tit' ).value.trim() ) { sc += ' titolo="' + q( $( 'gl-l-tit' ).value ) + '"'; }
			if ( $( 'gl-l-aut' ).value.trim() ) { sc += ' autore="' + q( $( 'gl-l-aut' ).value ) + '"'; }
			if ( $( 'gl-l-per' ).value.trim() ) { sc += ' per="' + q( $( 'gl-l-per' ).value ) + '"'; }
			sc += ']' + $( 'gl-l-txt' ).value.replace( /\[/g, '(' ).replace( /\]/g, ')' ).trim() + '[/libro]';
			window.send_to_editor( '\n' + sc + '\n' );
		} );
	} )();
	</script>
	<?php
}
add_action( 'admin_footer-post.php', 'gl_libro_dialog' );
add_action( 'admin_footer-post-new.php', 'gl_libro_dialog' );


/* ---------- Il modo più semplice: incolla il link Amazon su una riga da solo ---------- */

/**
 * Link Amazon scritti da soli su una riga (come per incorporare un video di YouTube).
 *
 * @param string $content Contenuto.
 * @return string[]
 */
function gl_libro_standalone_links( $content ) {
	$out = array();
	if ( preg_match_all( '#^\s*(?:<p>)?\s*(https?://[^\s<>"]+)\s*(?:</p>)?\s*$#mi', (string) $content, $mm ) ) {
		foreach ( $mm[1] as $url ) {
			$host = wp_parse_url( $url, PHP_URL_HOST );
			if ( $host && gl_amazon_is_host( $host ) ) {
				$out[] = $url;
			}
		}
	}
	return array_values( array_unique( $out ) );
}

/**
 * Incorporamento: un link Amazon da solo su una riga diventa la scheda del libro.
 * Funziona anche nell'anteprima dell'editor classico (modalità Visuale).
 *
 * @param array  $matches Corrispondenze.
 * @param array  $attr    Attributi.
 * @param string $url     Link.
 * @return string
 */
function gl_libro_embed( $matches, $attr, $url ) {
	$post_id = (int) get_the_ID();
	if ( ! $post_id && isset( $_POST['post_ID'] ) ) { // phpcs:ignore -- anteprima nell'editor.
		$post_id = absint( $_POST['post_ID'] ); // phpcs:ignore
	}
	$GLOBALS['gl_libro_n'] = (int) ( $GLOBALS['gl_libro_n'] ?? 0 ) + 1;
	$book = gl_libro_find( array( 'link' => $url ), $post_id );
	if ( ! $book && is_admin() ) {
		$asin = gl_amazon_asin( $url );
		$book = $asin ? gl_libro_find( array( 'asin' => $asin ) ) : null;
	}
	if ( $book ) {
		return gl_libri_card( $book, (int) $GLOBALS['gl_libro_n'], 'h2' );
	}
	$GLOBALS['gl_libro_n']--;
	return gl_libro_shortcode( array( 'link' => $url ) );
}

/**
 * Registra l'incorporamento dei link Amazon.
 */
function gl_libro_register_embed() {
	wp_embed_register_handler(
		'gl_amazon_libro',
		'#^https?://(?:www\.)?(?:amazon\.[a-z.]{2,6}(?:/\S*)?/(?:dp|gp/product)/[A-Z0-9]{10}\S*|amzn\.(?:eu|to)/\S+|a\.co/\S+)$#i',
		'gl_libro_embed'
	);
}
add_action( 'init', 'gl_libro_register_embed' );

/* ---------- Box autore di altri plugin: tolto dagli articoli (c'è già quello del tema) ---------- */

/**
 * Toglie dal testo degli articoli i box autore aggiunti da altri plugin
 * (riconosciuti da avatar + classi "author/bio/about" o dalla scritta "Member since").
 *
 * @param string $content Contenuto.
 * @return string
 */
function gl_articoli_remove_foreign_author_box( $content ) {
	if ( ! is_singular( 'post' ) || ! gl_core_settings()['hide_author_boxes'] ) {
		return $content;
	}
	$has_avatar = false !== stripos( $content, 'avatar' );
	$has_member = false !== stripos( $content, 'Member since' ) || false !== stripos( $content, 'Membro dal' ) || false !== stripos( $content, 'Edit my profile' );
	if ( ! $has_avatar && ! $has_member ) {
		return $content;
	}
	if ( ! class_exists( 'DOMDocument' ) ) {
		return $content;
	}
	$doc  = new DOMDocument();
	$prev = libxml_use_internal_errors( true );
	$ok   = $doc->loadHTML( '<?xml encoding="utf-8"?><div id="gl-root">' . $content . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD );
	libxml_clear_errors();
	libxml_use_internal_errors( $prev );
	if ( ! $ok ) {
		return $content;
	}
	$xp      = new DOMXPath( $doc );
	$removed = false;
	foreach ( $xp->query( '//*[@id="gl-root"]//*[self::div or self::section or self::aside or self::figure]' ) as $el ) {
		// Salta i nodi già tolti insieme a un box più esterno.
		$attached = false;
		for ( $up = $el->parentNode; $up; $up = $up->parentNode ) {
			if ( $up instanceof DOMElement && 'gl-root' === $up->getAttribute( 'id' ) ) {
				$attached = true;
				break;
			}
		}
		if ( ! $attached ) {
			continue;
		}
		$cls  = strtolower( (string) $el->getAttribute( 'class' ) . ' ' . $el->getAttribute( 'id' ) );
		$text = $el->textContent;
		if ( false !== strpos( $cls, 'book' ) ) {
			continue; // Le schede libro restano.
		}
		$authorish = (bool) preg_match( '/author|autore|bio|about|profile|saboxplugin|ppma|abh_|molongui|m-a-box|wp-about|starbox|ppress/', $cls );
		$avatar    = $xp->query( './/img[contains(@class,"avatar")]', $el )->length > 0;
		$member    = (bool) preg_match( '/Member since|Membro dal|Edit my profile|Modifica il mio profilo/i', $text );
		if ( ( $authorish && ( $avatar || $member ) ) || ( $avatar && $member ) ) {
			// Risale al contenitore più esterno che contiene solo il box.
			$node = $el;
			while ( $node->parentNode instanceof DOMElement && 'gl-root' !== $node->parentNode->getAttribute( 'id' ) && 1 === $node->parentNode->childNodes->length ) {
				$node = $node->parentNode;
			}
			$node->parentNode->removeChild( $node );
			$removed = true;
		}
	}
	if ( ! $removed ) {
		return $content;
	}
	$root = $doc->getElementById( 'gl-root' );
	$html = '';
	foreach ( $root->childNodes as $child ) {
		$html .= $doc->saveHTML( $child );
	}
	return $html;
}
add_filter(
	'the_content',
	function ( $content ) {
		try {
			return gl_articoli_remove_foreign_author_box( $content );
		} catch ( Throwable $e ) {
			return $content; // In caso di dubbio il contenuto resta com'è.
		}
	},
	14
);
