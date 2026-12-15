<?php
/**
 * Libri consigliati: tipo di contenuto "Libro", temi dei libri, aggiunta da link Amazon,
 * liste automatiche per tema (pagina Libri e shortcode [gl_libri]).
 *
 * @package giannilabbate-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Livelli di lettura.
 *
 * @return array
 */
function gl_libri_livelli() {
	return array(
		'base'       => __( 'Base', 'giannilabbate-core' ),
		'intermedio' => __( 'Intermedio', 'giannilabbate-core' ),
		'avanzato'   => __( 'Avanzato', 'giannilabbate-core' ),
	);
}

/**
 * Temi dei libri creati alla prima configurazione (poi si gestiscono da Libri → Temi dei libri).
 *
 * @return array slug => nome
 */
function gl_libri_temi_default() {
	return array(
		'digital-marketing'        => 'Digital Marketing',
		'growth-hacking'           => 'Growth Hacking',
		'intelligenza-artificiale' => 'Intelligenza Artificiale',
		'content-design'           => 'Content Design',
		'advertising-dati'         => 'Advertising & Dati',
	);
}

/**
 * Registra il tipo "Libro" e la tassonomia "Tema del libro".
 */
function gl_libri_register() {
	register_post_type(
		'gl_libro',
		array(
			'labels'          => array(
				'name'               => __( 'Libri', 'giannilabbate-core' ),
				'singular_name'      => __( 'Libro', 'giannilabbate-core' ),
				'add_new'            => __( 'Aggiungi a mano', 'giannilabbate-core' ),
				'add_new_item'       => __( 'Aggiungi libro', 'giannilabbate-core' ),
				'edit_item'          => __( 'Modifica libro', 'giannilabbate-core' ),
				'all_items'          => __( 'Tutti i libri', 'giannilabbate-core' ),
				'search_items'       => __( 'Cerca libri', 'giannilabbate-core' ),
				'not_found'          => __( 'Nessun libro. Inizia da "Aggiungi da Amazon".', 'giannilabbate-core' ),
				'featured_image'     => __( 'Copertina', 'giannilabbate-core' ),
				'set_featured_image' => __( 'Imposta copertina', 'giannilabbate-core' ),
			),
			'public'          => false,
			'show_ui'         => true,
			'show_in_menu'    => true,
			'menu_position'   => 6,
			'menu_icon'       => 'dashicons-book-alt',
			'show_in_rest'    => false,
			'supports'        => array( 'title', 'excerpt', 'thumbnail', 'page-attributes' ),
			'capability_type' => 'post',
		)
	);
	register_taxonomy(
		'gl_tema_libro',
		'gl_libro',
		array(
			'labels'            => array(
				'name'          => __( 'Temi dei libri', 'giannilabbate-core' ),
				'singular_name' => __( 'Tema', 'giannilabbate-core' ),
				'add_new_item'  => __( 'Aggiungi tema', 'giannilabbate-core' ),
				'edit_item'     => __( 'Modifica tema', 'giannilabbate-core' ),
				'menu_name'     => __( 'Temi dei libri', 'giannilabbate-core' ),
				'view_item'     => __( 'Vedi la pagina del tema', 'giannilabbate-core' ),
			),
			'description'       => __( 'Ogni tema ha una pagina indicizzabile /libri/<tema>/ con la lista dei migliori libri.', 'giannilabbate-core' ),
			'public'            => true,
			'publicly_queryable' => true,
			'show_ui'           => true,
			'show_admin_column' => true,
			'show_in_nav_menus' => true,
			'hierarchical'      => true,
			'show_in_rest'      => false,
			'rewrite'           => array( 'slug' => 'libri', 'with_front' => false ),
		)
	);
}
add_action( 'init', 'gl_libri_register' );

/**
 * La casella "Riassunto" diventa "Perché lo consiglio".
 *
 * @param string $text Testo.
 * @param string $orig Testo originale.
 * @return string
 */
function gl_libri_excerpt_label( $text, $orig ) {
	global $post_type;
	if ( 'gl_libro' === $post_type && 'Excerpt' === $orig ) {
		return __( 'Perché lo consiglio (2-3 righe)', 'giannilabbate-core' );
	}
	return $text;
}
add_filter( 'gettext', 'gl_libri_excerpt_label', 10, 2 );

/**
 * Meta box "Dati del libro".
 */
function gl_libri_meta_box() {
	add_meta_box( 'gl-libro', __( 'Dati del libro', 'giannilabbate-core' ), 'gl_libri_render_box', 'gl_libro', 'normal', 'high' );
}
add_action( 'add_meta_boxes', 'gl_libri_meta_box' );

/**
 * Campi del libro.
 *
 * @param WP_Post $post Libro.
 */
function gl_libri_render_box( $post ) {
	wp_nonce_field( 'gl_libro_save', 'gl_libro_nonce' );
	$v = function ( $k ) use ( $post ) {
		return (string) get_post_meta( $post->ID, $k, true );
	};
	$asin = $v( '_gl_asin' );
	?>
	<table class="form-table" role="presentation">
		<tr>
			<th scope="row"><label for="gl-amazon"><?php esc_html_e( 'Link Amazon', 'giannilabbate-core' ); ?></label></th>
			<td><input id="gl-amazon" type="url" class="large-text" name="gl_amazon" value="<?php echo esc_attr( $v( '_gl_amazon_url' ) ); ?>" placeholder="https://www.amazon.it/…/dp/88…">
			<p class="description">
				<?php if ( $asin ) : ?>
					<?php echo esc_html( sprintf( __( 'ASIN %s · link di affiliazione:', 'giannilabbate-core' ), $asin ) ); ?> <code><?php echo esc_html( gl_amazon_link( $asin ) ); ?></code>
				<?php else : ?>
					<?php esc_html_e( 'Incolla il link della pagina del libro (anche amzn.eu o amzn.to). Al salvataggio genero il link di affiliazione e compilo i campi vuoti.', 'giannilabbate-core' ); ?>
				<?php endif; ?>
			</p></td>
		</tr>
		<tr>
			<th scope="row"><label for="gl-autore"><?php esc_html_e( 'Autore', 'giannilabbate-core' ); ?></label></th>
			<td><input id="gl-autore" type="text" class="regular-text" name="gl_autore" value="<?php echo esc_attr( $v( '_gl_autore' ) ); ?>"></td>
		</tr>
		<tr>
			<th scope="row"><label for="gl-anno"><?php esc_html_e( 'Anno', 'giannilabbate-core' ); ?></label></th>
			<td><input id="gl-anno" type="text" inputmode="numeric" maxlength="4" class="small-text" name="gl_anno" value="<?php echo esc_attr( $v( '_gl_anno' ) ); ?>"></td>
		</tr>
		<tr>
			<th scope="row"><label for="gl-livello"><?php esc_html_e( 'Livello', 'giannilabbate-core' ); ?></label></th>
			<td><select id="gl-livello" name="gl_livello">
				<?php foreach ( gl_libri_livelli() as $k => $label ) : ?>
					<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $v( '_gl_livello' ) ? $v( '_gl_livello' ) : 'base', $k ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select></td>
		</tr>
		<tr>
			<th scope="row"><label for="gl-per"><?php esc_html_e( 'Per chi è', 'giannilabbate-core' ); ?></label></th>
			<td><input id="gl-per" type="text" class="regular-text" name="gl_per" value="<?php echo esc_attr( $v( '_gl_per' ) ); ?>" placeholder="<?php esc_attr_e( 'es. chi inizia con le campagne Meta', 'giannilabbate-core' ); ?>"></td>
		</tr>
		<tr>
			<th scope="row"><?php esc_html_e( 'Aggiorna dati', 'giannilabbate-core' ); ?></th>
			<td><label><input type="checkbox" name="gl_refresh" value="1"> <?php esc_html_e( 'Ricarica titolo, autore, anno e copertina da Google Books / Open Library (sovrascrive)', 'giannilabbate-core' ); ?></label></td>
		</tr>
	</table>
	<p class="description"><?php esc_html_e( 'Ordine nella lista: "Attributi → Ordine" (0 = primo). A parità d\'ordine, i più recenti prima.', 'giannilabbate-core' ); ?></p>
	<?php
}

/**
 * Compila i dati mancanti (o tutti, con $force) e scarica la copertina.
 *
 * @param int  $post_id Libro.
 * @param bool $force   Sovrascrivi i dati esistenti.
 * @return true|WP_Error
 */
function gl_libri_autofill( $post_id, $force = false ) {
	$asin = (string) get_post_meta( $post_id, '_gl_asin', true );
	if ( ! $asin ) {
		return new WP_Error( 'gl_no_asin', __( 'Manca il link Amazon.', 'giannilabbate-core' ) );
	}
	// 1. Amazon (Creators API), se configurata: copertina ufficiale e dati del prodotto.
	$amz = array();
	if ( gl_amazon_api_ready() ) {
		$res = gl_amazon_get_items( array( $asin ) );
		if ( ! is_wp_error( $res ) && isset( $res[ $asin ] ) ) {
			$amz = $res[ $asin ];
			gl_amazon_store_item( $post_id, $amz );
		}
	}
	// 2. Google Books / Open Library per i campi che mancano.
	$d = gl_book_lookup( $asin );
	if ( is_wp_error( $d ) ) {
		if ( ! $amz ) {
			return $d;
		}
		$d = array( 'title' => '', 'authors' => '', 'year' => '', 'cover' => '' );
	}
	foreach ( array( 'title', 'authors', 'year' ) as $k ) {
		if ( ! empty( $amz[ $k ] ) && ( 'title' !== $k || '' === $d['title'] ) ) {
			$d[ $k ] = $amz[ $k ];
		}
	}
	if ( ! empty( $amz['image'] ) ) {
		$d['cover'] = ''; // C'è la copertina di Amazon: niente copie nella libreria media.
	}
	$post   = get_post( $post_id );
	$update = array( 'ID' => $post_id );
	if ( $force || '' === trim( $post->post_title ) || 'Libro ' . $asin === $post->post_title ) {
		$update['post_title'] = $d['title'];
	}
	if ( count( $update ) > 1 ) {
		remove_action( 'save_post_gl_libro', 'gl_libri_save', 10 );
		wp_update_post( $update );
		add_action( 'save_post_gl_libro', 'gl_libri_save', 10, 2 );
	}
	foreach ( array( '_gl_autore' => 'authors', '_gl_anno' => 'year' ) as $meta => $key ) {
		if ( $d[ $key ] && ( $force || ! get_post_meta( $post_id, $meta, true ) ) ) {
			update_post_meta( $post_id, $meta, sanitize_text_field( $d[ $key ] ) );
		}
	}
	if ( $d['cover'] && ( $force || ! has_post_thumbnail( $post_id ) ) ) {
		gl_libri_sideload_cover( $d['cover'], $post_id, $d['title'] );
	}
	return true;
}

/**
 * Scarica la copertina nella libreria media e la imposta come immagine in evidenza.
 *
 * @param string $url     Indirizzo dell'immagine.
 * @param int    $post_id Libro.
 * @param string $title   Titolo per il testo alternativo.
 */
function gl_libri_sideload_cover( $url, $post_id, $title ) {
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$tmp = download_url( $url, 15 );
	if ( is_wp_error( $tmp ) ) {
		return;
	}
	$file = array(
		'name'     => 'copertina-' . sanitize_title( $title ? $title : (string) $post_id ) . '.jpg',
		'tmp_name' => $tmp,
	);
	$id = media_handle_sideload( $file, $post_id, $title );
	if ( is_wp_error( $id ) ) {
		@unlink( $tmp ); // phpcs:ignore
		return;
	}
	/* translators: %s: titolo del libro. */
	update_post_meta( $id, '_wp_attachment_image_alt', sprintf( __( 'Copertina di %s', 'giannilabbate-core' ), $title ) );
	set_post_thumbnail( $post_id, $id );
}

/**
 * Salvataggio del libro.
 *
 * @param int     $post_id Libro.
 * @param WP_Post $post    Oggetto.
 */
function gl_libri_save( $post_id, $post ) {
	if ( ! isset( $_POST['gl_libro_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['gl_libro_nonce'] ), 'gl_libro_save' ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	$url      = isset( $_POST['gl_amazon'] ) ? esc_url_raw( wp_unslash( $_POST['gl_amazon'] ) ) : '';
	$old_asin = (string) get_post_meta( $post_id, '_gl_asin', true );
	update_post_meta( $post_id, '_gl_amazon_url', $url );
	$asin = $url ? gl_amazon_asin( $url ) : '';
	update_post_meta( $post_id, '_gl_asin', $asin );

	update_post_meta( $post_id, '_gl_autore', sanitize_text_field( wp_unslash( $_POST['gl_autore'] ?? '' ) ) );
	update_post_meta( $post_id, '_gl_anno', preg_replace( '/\D/', '', (string) wp_unslash( $_POST['gl_anno'] ?? '' ) ) );
	$liv = sanitize_key( $_POST['gl_livello'] ?? 'base' );
	update_post_meta( $post_id, '_gl_livello', isset( gl_libri_livelli()[ $liv ] ) ? $liv : 'base' );
	update_post_meta( $post_id, '_gl_per', sanitize_text_field( wp_unslash( $_POST['gl_per'] ?? '' ) ) );

	if ( $url && ! $asin ) {
		set_transient( 'gl_libro_msg_' . get_current_user_id(), __( 'Non riesco a leggere il codice del prodotto da questo link. Usa il link completo della pagina Amazon del libro.', 'giannilabbate-core' ), 60 );
		return;
	}
	if ( $asin && ( ! empty( $_POST['gl_refresh'] ) || $asin !== $old_asin ) ) {
		$r = gl_libri_autofill( $post_id, ! empty( $_POST['gl_refresh'] ) );
		if ( is_wp_error( $r ) ) {
			set_transient( 'gl_libro_msg_' . get_current_user_id(), $r->get_error_message(), 60 );
		}
	}
}
add_action( 'save_post_gl_libro', 'gl_libri_save', 10, 2 );

/**
 * Avviso dopo il salvataggio.
 */
function gl_libri_notice() {
	$msg = get_transient( 'gl_libro_msg_' . get_current_user_id() );
	if ( $msg ) {
		delete_transient( 'gl_libro_msg_' . get_current_user_id() );
		echo '<div class="notice notice-warning is-dismissible"><p>' . esc_html( $msg ) . '</p></div>';
	}
}
add_action( 'admin_notices', 'gl_libri_notice' );

/**
 * Colonne nell'elenco dei libri.
 *
 * @param array $cols Colonne.
 * @return array
 */
function gl_libri_columns( $cols ) {
	$new = array();
	foreach ( $cols as $k => $label ) {
		if ( 'title' === $k ) {
			$new['gl_cover'] = '';
		}
		$new[ $k ] = $label;
		if ( 'title' === $k ) {
			$new['gl_autore']  = __( 'Autore', 'giannilabbate-core' );
			$new['gl_livello'] = __( 'Livello', 'giannilabbate-core' );
			$new['gl_ordine']  = __( 'Ordine', 'giannilabbate-core' );
		}
	}
	return $new;
}
add_filter( 'manage_gl_libro_posts_columns', 'gl_libri_columns' );

/**
 * Valori delle colonne.
 *
 * @param string $col     Colonna.
 * @param int    $post_id Libro.
 */
function gl_libri_column( $col, $post_id ) {
	if ( 'gl_cover' === $col ) {
		$amz = (string) get_post_meta( $post_id, '_gl_amazon_img', true );
		echo $amz ? '<img src="' . esc_url( $amz ) . '" alt="" style="width:40px;height:auto;border-radius:3px">' : get_the_post_thumbnail( $post_id, array( 40, 60 ), array( 'style' => 'width:40px;height:auto;border-radius:3px' ) ); // phpcs:ignore
	} elseif ( 'gl_autore' === $col ) {
		echo esc_html( get_post_meta( $post_id, '_gl_autore', true ) );
	} elseif ( 'gl_livello' === $col ) {
		$l = gl_libri_livelli();
		$k = (string) get_post_meta( $post_id, '_gl_livello', true );
		echo esc_html( $l[ $k ] ?? '' );
	} elseif ( 'gl_ordine' === $col ) {
		echo (int) get_post_field( 'menu_order', $post_id );
	}
}
add_action( 'manage_gl_libro_posts_custom_column', 'gl_libri_column', 10, 2 );

/**
 * Pagina "Aggiungi da Amazon".
 */
function gl_libri_admin_menu() {
	add_submenu_page( 'edit.php?post_type=gl_libro', __( 'Aggiungi da Amazon', 'giannilabbate-core' ), __( 'Aggiungi da Amazon', 'giannilabbate-core' ), 'edit_posts', 'gl-libri-aggiungi', 'gl_libri_render_add', 1 );
}
add_action( 'admin_menu', 'gl_libri_admin_menu' );

/**
 * Modulo di aggiunta rapida.
 */
function gl_libri_render_add() {
	$res  = get_transient( 'gl_libri_add_' . get_current_user_id() );
	$temi = get_terms( array( 'taxonomy' => 'gl_tema_libro', 'hide_empty' => false ) );
	$tag  = gl_core_settings()['amazon_tag'];
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Aggiungi libri da Amazon', 'giannilabbate-core' ); ?></h1>
		<?php if ( '' === $tag ) : ?>
			<div class="notice notice-warning"><p><?php echo wp_kses_post( sprintf( __( 'Manca l\'ID di monitoraggio Amazon: i link non guadagnano finché non lo inserisci in <a href="%s">Gianni L\'Abbate → Impostazioni</a>.', 'giannilabbate-core' ), esc_url( admin_url( 'admin.php?page=gl-core' ) ) ) ); ?></p></div>
		<?php endif; ?>
		<?php
		if ( is_array( $res ) ) {
			delete_transient( 'gl_libri_add_' . get_current_user_id() );
			echo '<div class="notice notice-info"><ul style="list-style:disc;margin-left:20px">';
			foreach ( $res as $line ) {
				echo '<li>' . wp_kses_post( $line ) . '</li>';
			}
			echo '</ul></div>';
		}
		?>
		<p><?php esc_html_e( 'Incolla uno o più link di libri Amazon, uno per riga. Per ogni link creo il libro, genero il link di affiliazione e compilo titolo, autore, anno e copertina. Poi aggiungi tu due righe sul perché lo consigli.', 'giannilabbate-core' ); ?></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="gl_libri_add">
			<?php wp_nonce_field( 'gl_libri_add' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="gl-links"><?php esc_html_e( 'Link Amazon', 'giannilabbate-core' ); ?></label></th>
					<td><textarea id="gl-links" name="links" rows="6" class="large-text code" required placeholder="https://www.amazon.it/dp/8820399427&#10;https://amzn.eu/d/…"></textarea></td>
				</tr>
				<tr>
					<th scope="row"><label for="gl-tema"><?php esc_html_e( 'Tema', 'giannilabbate-core' ); ?></label></th>
					<td><select id="gl-tema" name="tema">
						<?php foreach ( $temi as $t ) : ?>
							<option value="<?php echo (int) $t->term_id; ?>"><?php echo esc_html( $t->name ); ?></option>
						<?php endforeach; ?>
					</select>
					<p class="description"><a href="<?php echo esc_url( admin_url( 'edit-tags.php?taxonomy=gl_tema_libro&post_type=gl_libro' ) ); ?>"><?php esc_html_e( 'Aggiungi o rinomina i temi', 'giannilabbate-core' ); ?></a></p></td>
				</tr>
				<tr>
					<th scope="row"><label for="gl-liv"><?php esc_html_e( 'Livello', 'giannilabbate-core' ); ?></label></th>
					<td><select id="gl-liv" name="livello">
						<?php foreach ( gl_libri_livelli() as $k => $label ) : ?>
							<option value="<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Pubblicazione', 'giannilabbate-core' ); ?></th>
					<td><label><input type="checkbox" name="publish" value="1" checked> <?php esc_html_e( 'Pubblica subito (altrimenti restano in bozza)', 'giannilabbate-core' ); ?></label></td>
				</tr>
			</table>
			<?php submit_button( __( 'Aggiungi libri', 'giannilabbate-core' ) ); ?>
		</form>
	</div>
	<?php
}

/**
 * Crea i libri dai link.
 */
function gl_libri_handle_add() {
	if ( ! current_user_can( 'edit_posts' ) ) {
		wp_die( esc_html__( 'Permessi insufficienti.', 'giannilabbate-core' ) );
	}
	check_admin_referer( 'gl_libri_add' );
	$links   = preg_split( '/\s+/', (string) wp_unslash( $_POST['links'] ?? '' ) );
	$tema    = absint( $_POST['tema'] ?? 0 );
	$livello = sanitize_key( $_POST['livello'] ?? 'base' );
	$status  = empty( $_POST['publish'] ) ? 'draft' : 'publish';
	$out     = array();
	foreach ( array_slice( array_filter( array_map( 'trim', $links ) ), 0, 20 ) as $link ) {
		$link = esc_url_raw( $link );
		$asin = gl_amazon_asin( $link );
		if ( ! $asin ) {
			$out[] = esc_html( $link ) . ' — ' . esc_html__( 'non riconosco il prodotto: usa il link completo della pagina del libro.', 'giannilabbate-core' );
			continue;
		}
		$dup = get_posts( array( 'post_type' => 'gl_libro', 'post_status' => 'any', 'meta_key' => '_gl_asin', 'meta_value' => $asin, 'fields' => 'ids', 'numberposts' => 1 ) ); // phpcs:ignore
		if ( $dup ) {
			$out[] = sprintf( '<a href="%s">%s</a> — %s', esc_url( get_edit_post_link( $dup[0] ) ), esc_html( get_the_title( $dup[0] ) ), esc_html__( 'c\'è già.', 'giannilabbate-core' ) );
			continue;
		}
		$id = wp_insert_post(
			array(
				'post_type'   => 'gl_libro',
				'post_status' => $status,
				'post_title'  => 'Libro ' . $asin,
			)
		);
		if ( ! $id || is_wp_error( $id ) ) {
			continue;
		}
		update_post_meta( $id, '_gl_amazon_url', $link );
		update_post_meta( $id, '_gl_asin', $asin );
		update_post_meta( $id, '_gl_livello', isset( gl_libri_livelli()[ $livello ] ) ? $livello : 'base' );
		if ( $tema ) {
			wp_set_object_terms( $id, array( $tema ), 'gl_tema_libro' );
		}
		$r = gl_libri_autofill( $id );
		if ( is_wp_error( $r ) && 'publish' === $status ) {
			wp_update_post( array( 'ID' => $id, 'post_status' => 'draft' ) ); // Dati da completare: resta in bozza.
		}
		$title = get_the_title( $id );
		$out[] = sprintf( '<a href="%s">%s</a> — %s', esc_url( get_edit_post_link( $id ) ), esc_html( $title ), is_wp_error( $r ) ? esc_html( $r->get_error_message() . ' ' . __( 'Salvato in bozza.', 'giannilabbate-core' ) ) : esc_html__( 'aggiunto. Scrivi perché lo consigli.', 'giannilabbate-core' ) );
	}
	set_transient( 'gl_libri_add_' . get_current_user_id(), $out ? $out : array( esc_html__( 'Nessun link da aggiungere.', 'giannilabbate-core' ) ), 120 );
	wp_safe_redirect( admin_url( 'edit.php?post_type=gl_libro&page=gl-libri-aggiungi' ) );
	exit;
}
add_action( 'admin_post_gl_libri_add', 'gl_libri_handle_add' );


/**
 * La pagina "Libri" (solo pagine vere: get_page_by_path() può restituire anche un'immagine chiamata "libri").
 *
 * @param bool $published_only Solo se pubblicata.
 * @return WP_Post|null
 */
function gl_libri_page( $published_only = true ) {
	static $cache = array();
	$k = (int) $published_only;
	if ( array_key_exists( $k, $cache ) ) {
		return $cache[ $k ];
	}
	$q = get_posts(
		array(
			'post_type'   => 'page',
			'name'        => 'libri',
			'post_status' => $published_only ? 'publish' : array( 'publish', 'draft', 'pending', 'private', 'future' ),
			'numberposts' => 1,
		)
	);
	$cache[ $k ] = $q ? $q[0] : null;
	return $cache[ $k ];
}

/**
 * Si assicura che esista una pagina pubblicata con indirizzo esattamente /libri/:
 * pubblica una bozza esistente, libera lo slug se è occupato da un'immagine o da una pagina "libri-2".
 *
 * @return string[] Azioni eseguite.
 */
function gl_libri_ensure_page() {
	global $wpdb;
	$done = array();
	// Un allegato (es. libri.jpg) con slug "libri" blocca l'indirizzo della pagina: lo rinomino.
	$att = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_name = %s AND post_type = 'attachment'", 'libri' ) ); // phpcs:ignore
	foreach ( $att as $id ) {
		wp_update_post( array( 'ID' => (int) $id, 'post_name' => 'libri-immagine-' . (int) $id ) );
		$done[] = 'Rinominato l\'indirizzo dell\'immagine "libri" che occupava /libri/';
	}
	$page = gl_libri_page( false );
	if ( ! $page ) {
		// Pagina "Libri" creata con un altro slug (es. libri-2): la riporto a /libri/.
		$alt = get_posts(
			array(
				'post_type'   => 'page',
				'title'       => 'Libri',
				'post_status' => array( 'publish', 'draft', 'pending', 'private' ),
				'numberposts' => 1,
			)
		);
		if ( $alt ) {
			wp_update_post( array( 'ID' => $alt[0]->ID, 'post_name' => 'libri' ) );
			$done[] = 'Indirizzo della pagina Libri riportato a /libri/';
		} else {
			wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Libri', 'post_name' => 'libri' ) );
			$done[] = 'Creata la pagina Libri';
		}
	}
	$page = get_posts( array( 'post_type' => 'page', 'name' => 'libri', 'post_status' => array( 'publish', 'draft', 'pending', 'private', 'future' ), 'numberposts' => 1 ) );
	if ( $page && 'publish' !== $page[0]->post_status ) {
		wp_update_post( array( 'ID' => $page[0]->ID, 'post_status' => 'publish' ) );
		$done[] = 'Pubblicata la pagina Libri (era ' . $page[0]->post_status . ')';
	}
	if ( $page && 'libri' !== get_post_field( 'post_name', $page[0]->ID ) ) {
		wp_update_post( array( 'ID' => $page[0]->ID, 'post_name' => 'libri' ) );
	}
	return $done;
}

/* ---------- Visualizzazione ---------- */

/**
 * Libri di un tema, in ordine.
 *
 * @param array $args tema (slug), livello, max.
 * @return WP_Post[]
 */
function gl_libri_query( $args ) {
	$q = array(
		'post_type'      => 'gl_libro',
		'post_status'    => 'publish',
		'posts_per_page' => max( 1, min( 50, (int) ( $args['max'] ?? 50 ) ) ),
		'orderby'        => array( 'menu_order' => 'ASC', 'date' => 'DESC' ),
		'no_found_rows'  => true,
	);
	if ( ! empty( $args['tema'] ) ) {
		$q['tax_query'] = array( array( 'taxonomy' => 'gl_tema_libro', 'field' => 'slug', 'terms' => array_map( 'trim', explode( ',', $args['tema'] ) ) ) ); // phpcs:ignore
	}
	if ( ! empty( $args['livello'] ) ) {
		$q['meta_query'] = array( array( 'key' => '_gl_livello', 'value' => sanitize_key( $args['livello'] ) ) ); // phpcs:ignore
	}
	return get_posts( $q );
}

/**
 * URL della copertina: quella di Amazon (Creators API) se c'è, altrimenti l'immagine in evidenza.
 *
 * @param WP_Post|int $p    Libro.
 * @param string      $size Dimensione WordPress.
 * @return string
 */
function gl_libri_cover_url( $p, $size = 'medium' ) {
	$p   = get_post( $p );
	$amz = (string) get_post_meta( $p->ID, '_gl_amazon_img', true );
	if ( $amz ) {
		return $amz;
	}
	return has_post_thumbnail( $p ) ? (string) get_the_post_thumbnail_url( $p, $size ) : '';
}

/**
 * HTML della copertina.
 *
 * @param WP_Post $p Libro.
 * @return string
 */
function gl_libri_cover_html( $p ) {
	$amz = (string) get_post_meta( $p->ID, '_gl_amazon_img', true );
	/* translators: %s: titolo del libro. */
	$alt = sprintf( __( 'Copertina di %s', 'giannilabbate-core' ), get_the_title( $p ) );
	if ( $amz ) {
		return '<img src="' . esc_url( $amz ) . '" alt="' . esc_attr( $alt ) . '" loading="lazy" decoding="async" referrerpolicy="no-referrer-when-downgrade">';
	}
	if ( has_post_thumbnail( $p ) ) {
		return get_the_post_thumbnail( $p, 'medium', array( 'loading' => 'lazy', 'alt' => $alt ) );
	}
	return '<p>' . esc_html( get_the_title( $p ) ) . '</p>';
}

/**
 * Scheda di un libro (stessa struttura del pattern "Scheda libro" del tema).
 *
 * @param WP_Post $p   Libro.
 * @param int     $n   Posizione.
 * @param string  $tag Tag del titolo.
 * @return string
 */
function gl_libri_card( $p, $n, $tag = 'h3', $over = array() ) {
	$liv    = ! empty( $over['livello'] ) ? (string) $over['livello'] : (string) get_post_meta( $p->ID, '_gl_livello', true );
	$liv    = $liv ? $liv : 'base';
	$asin   = (string) get_post_meta( $p->ID, '_gl_asin', true );
	$autore = ! empty( $over['autore'] ) ? (string) $over['autore'] : (string) get_post_meta( $p->ID, '_gl_autore', true );
	$titolo = ! empty( $over['titolo'] ) ? (string) $over['titolo'] : get_the_title( $p );
	$anno   = (string) get_post_meta( $p->ID, '_gl_anno', true );
	$per    = ! empty( $over['per'] ) ? (string) $over['per'] : (string) get_post_meta( $p->ID, '_gl_per', true );
	$link   = $asin ? gl_amazon_link( $asin ) : (string) get_post_meta( $p->ID, '_gl_amazon_url', true );
	$cover  = gl_libri_cover_html( $p );
	$meta   = implode( ' · ', array_filter( array( $autore, $anno ) ) );
	$labels = gl_libri_livelli();

	$h  = '<div class="book livello-' . esc_attr( $liv ) . '">';
	$h .= '<div class="cover">' . $cover . '</div>';
	$h .= '<div class="body">';
	if ( $n > 0 ) {
		$h .= '<p class="idx">' . esc_html( str_pad( (string) $n, 2, '0', STR_PAD_LEFT ) ) . '</p>';
	} else {
		$temi = get_the_terms( $p, 'gl_tema_libro' );
		if ( $temi && ! is_wp_error( $temi ) ) {
			$h .= '<p class="libro-temi">';
			foreach ( $temi as $t ) {
				$h .= '<a class="chip" href="' . esc_url( get_term_link( $t ) ) . '">' . esc_html( $t->name ) . '</a> ';
			}
			$h .= '</p>';
		}
	}
	$h .= '<' . $tag . ' class="wp-block-heading">' . esc_html( $titolo ) . '</' . $tag . '>';
	if ( $meta ) {
		$h .= '<p class="muted">' . esc_html( $meta ) . '</p>';
	}
	if ( ! empty( $over['txt'] ) ) {
		$h .= '<div class="txt">' . wp_kses_post( wpautop( $over['txt'] ) ) . '</div>';
	} elseif ( has_excerpt( $p ) ) {
		$h .= '<p class="txt">' . esc_html( get_the_excerpt( $p ) ) . '</p>';
	}
	$h .= '<p class="tags"><span class="tag-navy">' . esc_html( sprintf( __( 'Livello: %s', 'giannilabbate-core' ), strtolower( $labels[ $liv ] ?? $liv ) ) ) . '</span>';
	if ( $per ) {
		$h .= ' <span class="tag-coral">' . esc_html( sprintf( __( 'Per: %s', 'giannilabbate-core' ), $per ) ) . '</span>';
	}
	$h .= '</p>';
	if ( $link ) {
		$h .= '<div class="wp-block-buttons"><div class="wp-block-button is-style-ink"><a class="wp-block-button__link wp-element-button" href="' . esc_url( $link ) . '" rel="sponsored nofollow noopener" target="_blank">' . esc_html__( 'Vedi su Amazon', 'giannilabbate-core' ) . '</a></div></div>';
		$h .= '<p class="aff">' . esc_html__( 'Link affiliato', 'giannilabbate-core' ) . '</p>';
	}
	$h .= '</div></div>';
	return $h;
}

/**
 * Informativa di affiliazione.
 *
 * @return string
 */
function gl_libri_disclosure() {
	$d = gl_core_settings()['amazon_disclosure'];
	return $d ? '<p class="aff gl-aff-note">' . esc_html( $d ) . '</p>' : '';
}

/**
 * [gl_libri tema="growth-hacking" livello="base" max="5"] — lista dei migliori libri di un tema, da usare negli articoli.
 *
 * @param array $atts Attributi.
 * @return string
 */
function gl_libri_shortcode( $atts ) {
	$a     = shortcode_atts( array( 'tema' => '', 'livello' => '', 'max' => 10 ), $atts, 'gl_libri' );
	$books = gl_libri_query( $a );
	if ( ! $books ) {
		return '';
	}
	$h = '<div class="gl-libri-lista">';
	foreach ( $books as $i => $b ) {
		$h .= gl_libri_card( $b, $i + 1 );
	}
	return $h . gl_libri_disclosure() . '</div>';
}
add_shortcode( 'gl_libri', 'gl_libri_shortcode' );

/**
 * Categorie degli articoli sui libri (impostazione "Categorie dei libri").
 *
 * @return int[] ID delle categorie esistenti.
 */
function gl_libri_cat_ids() {
	static $ids = null;
	if ( null !== $ids ) {
		return $ids;
	}
	$ids = array();
	foreach ( array_filter( array_map( 'trim', explode( ',', gl_core_settings()['libri_cats'] ) ) ) as $slug ) {
		$t = get_term_by( 'slug', sanitize_title( $slug ), 'category' );
		if ( $t ) {
			$ids[] = (int) $t->term_id;
		}
	}
	return $ids;
}

/**
 * Temi dei libri che hanno almeno un libro pubblicato.
 *
 * @return WP_Term[]
 */
function gl_libri_temi( $hide_empty = true ) {
	$t = get_terms( array( 'taxonomy' => 'gl_tema_libro', 'hide_empty' => $hide_empty, 'orderby' => 'term_id' ) );
	return is_wp_error( $t ) ? array() : $t;
}

/**
 * Titolo della lista di un tema.
 *
 * @param WP_Term $t Tema.
 * @return string
 */
function gl_libri_titolo( $t ) {
	/* translators: %s: nome del tema. */
	return sprintf( __( 'I migliori libri di %s', 'giannilabbate-core' ), $t->name );
}

/**
 * Pillole di navigazione tra i temi (link veri, utili anche a Google).
 *
 * @param string $current Slug del tema corrente.
 * @return string
 */
function gl_libri_nav( $current = '' ) {
	$temi = gl_libri_temi( false );
	if ( ! $temi ) {
		return '';
	}
	$libri = gl_libri_page();
	$h     = '<nav class="pills" aria-label="' . esc_attr__( 'Temi dei libri', 'giannilabbate-core' ) . '"><span class="pills-label">' . esc_html__( 'Tema', 'giannilabbate-core' ) . '</span>';
	if ( $libri ) {
		$h .= '<a class="pill" href="' . esc_url( get_permalink( $libri ) ) . '"' . ( '' === $current ? ' aria-current="page"' : '' ) . '>' . esc_html__( 'Tutti', 'giannilabbate-core' ) . '</a>';
	}
	foreach ( $temi as $t ) {
		$h .= '<a class="pill" href="' . esc_url( get_term_link( $t ) ) . '"' . ( $t->slug === $current ? ' aria-current="page"' : '' ) . '>' . esc_html( $t->name ) . '</a>';
	}
	return $h . '</nav>';
}

/**
 * Filtro per livello (funziona con lo script del tema).
 *
 * @return string
 */
function gl_libri_filtro_livello() {
	$h  = '<div class="pills" role="group" aria-label="' . esc_attr__( 'Filtra per livello', 'giannilabbate-core' ) . '"><span class="pills-label">' . esc_html__( 'Livello', 'giannilabbate-core' ) . '</span>';
	$h .= '<button class="pill" type="button" data-libri-livello="tutti" aria-pressed="true">' . esc_html__( 'Tutti', 'giannilabbate-core' ) . '</button>';
	foreach ( gl_libri_livelli() as $k => $label ) {
		$h .= '<button class="pill" type="button" data-libri-livello="' . esc_attr( $k ) . '" aria-pressed="false">' . esc_html( $label ) . '</button>';
	}
	return $h . '</div>';
}

/**
 * Articoli delle categorie dei libri, opzionalmente solo quelli di una categoria-tema con lo stesso slug.
 *
 * @param string $tema_slug Slug del tema (stesso slug della categoria-tema), o '' per tutti.
 * @param int    $max       Quanti.
 * @return WP_Post[]
 */
function gl_libri_articoli( $tema_slug = '', $max = 6 ) {
	$cats = gl_libri_cat_ids();
	if ( ! $cats ) {
		return array();
	}
	$q = array( 'category__in' => $cats, 'numberposts' => $max, 'post_status' => 'publish' );
	if ( $tema_slug ) {
		$cat = get_term_by( 'slug', $tema_slug, 'category' );
		if ( ! $cat ) {
			return array();
		}
		unset( $q['category__in'] );
		$q['category__and'] = array( (int) $cat->term_id );
		$q['tax_query']     = array( array( 'taxonomy' => 'category', 'field' => 'term_id', 'terms' => $cats ) ); // phpcs:ignore
	}
	return get_posts( $q );
}

/**
 * Griglia di schede articolo.
 *
 * @param WP_Post[] $posts Articoli.
 * @param string    $title Titolo della sezione.
 * @return string
 */
function gl_libri_articoli_html( $posts, $title ) {
	if ( ! $posts ) {
		return '';
	}
	$h = '<section class="libri-articoli"><h2 class="wp-block-heading d3">' . esc_html( $title ) . '</h2><div class="post-grid">';
	foreach ( $posts as $p ) {
		$h .= '<div class="wp-block-group post"><h3 class="wp-block-post-title"><a href="' . esc_url( get_permalink( $p ) ) . '">' . esc_html( get_the_title( $p ) ) . '</a></h3><div class="wp-block-post-date meta"><time datetime="' . esc_attr( get_the_date( 'c', $p ) ) . '">' . esc_html( get_the_date( '', $p ) ) . '</time></div></div>';
	}
	return $h . '</div></section>';
}

/**
 * [gl_libri_pagina] — la pagina /libri/: per ogni tema i primi libri e il link alla pagina del tema.
 *
 * @return string
 */
function gl_libri_page_shortcode() {
	$temi = gl_libri_temi( false );
	$h    = '<div class="libri" data-libri>';

	// Tutti i temi creati, con i primi libri in copertina e il numero di titoli.
	if ( $temi ) {
		$h .= '<section class="libri-sezione"><h2 class="wp-block-heading d3">' . esc_html__( 'Scegli un tema', 'giannilabbate-core' ) . '</h2><div class="libri-temi">';
		foreach ( $temi as $t ) {
			$books = gl_libri_query( array( 'tema' => $t->slug, 'max' => 3 ) );
			$n     = (int) $t->count;
			$h    .= '<article class="libri-tema-card' . ( $n ? '' : ' is-vuoto' ) . '">';
			$h    .= '<div class="libri-mini-cover" aria-hidden="true">';
			foreach ( $books as $b ) {
				$h .= '<span>' . gl_libri_cover_html( $b ) . '</span>';
			}
			$h .= '</div>';
			$h .= '<p class="eyebrow">' . ( $n ? esc_html( sprintf( _n( '%d libro', '%d libri', $n, 'giannilabbate-core' ), $n ) ) : esc_html__( 'In arrivo', 'giannilabbate-core' ) ) . '</p>';
			$h .= '<h3 class="wp-block-heading"><a href="' . esc_url( get_term_link( $t ) ) . '">' . esc_html( $t->name ) . '</a></h3>';
			if ( $t->description ) {
				$h .= '<p class="muted">' . esc_html( wp_trim_words( wp_strip_all_tags( $t->description ), 22 ) ) . '</p>';
			}
			$h .= '<p class="libri-vai">' . esc_html__( 'Vedi i libri →', 'giannilabbate-core' ) . '</p>';
			$h .= '</article>';
		}
		$h .= '</div></section>';
	}

	// Ultimi libri aggiunti.
	$ultimi = get_posts(
		array(
			'post_type'   => 'gl_libro',
			'post_status' => 'publish',
			'numberposts' => 6,
			'orderby'     => 'date',
			'order'       => 'DESC',
		)
	);
	if ( $ultimi ) {
		$h .= '<section class="libri-sezione libri-ultimi"><div class="libri-tema-head"><h2 class="wp-block-heading d3">' . esc_html__( 'Ultimi libri aggiunti', 'giannilabbate-core' ) . '</h2>';
		$h .= '<p class="lead">' . esc_html__( 'Le letture entrate da poco nelle liste.', 'giannilabbate-core' ) . '</p></div><div class="libri-grid">';
		foreach ( $ultimi as $b ) {
			$h .= gl_libri_card( $b, 0 );
		}
		$h .= '</div></section>';
	}

	if ( ! $temi && ! $ultimi ) {
		$h .= '<p class="muted">' . esc_html__( 'Le liste di libri arrivano presto.', 'giannilabbate-core' ) . '</p>';
	}
	if ( current_user_can( 'edit_posts' ) ) {
		$c      = wp_count_posts( 'gl_libro' );
		$h     .= '<div class="libri-admin card"><p class="eyebrow">' . esc_html__( 'Visibile solo a te', 'giannilabbate-core' ) . '</p><p>';
		$h     .= esc_html( sprintf( __( 'Temi: %1$d · Libri pubblicati: %2$d · In bozza: %3$d', 'giannilabbate-core' ), count( $temi ), (int) $c->publish, (int) $c->draft ) );
		$h     .= '</p><p><a href="' . esc_url( admin_url( 'edit.php?post_type=gl_libro&page=gl-libri-aggiungi' ) ) . '">' . esc_html__( 'Aggiungi libri da Amazon →', 'giannilabbate-core' ) . '</a>';
		if ( (int) $c->draft ) {
			$h .= ' · <a href="' . esc_url( admin_url( 'edit.php?post_type=gl_libro&post_status=draft' ) ) . '">' . esc_html__( 'Completa e pubblica le bozze →', 'giannilabbate-core' ) . '</a>';
		}
		$h .= '</p></div>';
	}
	$h .= gl_libri_articoli_html( gl_libri_articoli(), __( 'Articoli e liste sui libri', 'giannilabbate-core' ) );
	return $h . gl_libri_disclosure() . '</div>';
}
add_shortcode( 'gl_libri_pagina', 'gl_libri_page_shortcode' );

/**
 * [gl_libri_tema] — la pagina indicizzabile di un tema (/libri/<tema>/): titolo, introduzione, tutti i libri, articoli correlati.
 *
 * @return string
 */
function gl_libri_tema_shortcode() {
	$t = get_queried_object();
	if ( ! $t instanceof WP_Term || 'gl_tema_libro' !== $t->taxonomy ) {
		return '';
	}
	$books = gl_libri_query( array( 'tema' => $t->slug ) );
	$libri = gl_libri_page();
	$last  = $books ? max( array_map( function ( $b ) { return strtotime( $b->post_modified ); }, $books ) ) : 0;

	$h  = '<div class="libri libri-pagina-tema" data-libri>';
	$h .= '<div class="libri-tema-top">';
	$h .= '<nav class="breadcrumb" aria-label="' . esc_attr__( 'Percorso', 'giannilabbate-core' ) . '"><p><a href="' . esc_url( home_url( '/' ) ) . '">Home</a> /</p>';
	if ( $libri ) {
		$h .= '<p><a href="' . esc_url( get_permalink( $libri ) ) . '">' . esc_html( get_the_title( $libri ) ) . '</a> /</p>';
	}
	$h .= '<p>' . esc_html( $t->name ) . '</p></nav>';
	$h .= '<h1 class="wp-block-heading d1">' . esc_html( gl_libri_titolo( $t ) ) . '</h1>';
	if ( $t->description ) {
		$h .= '<div class="lead libri-intro">' . wp_kses_post( wpautop( $t->description ) ) . '</div>';
	}
	if ( $books ) {
		/* translators: 1: numero di libri, 2: mese e anno. */
		$h .= '<p class="muted">' . esc_html( sprintf( __( '%1$d libri scelti da Gianni L\'Abbate · aggiornato a %2$s', 'giannilabbate-core' ), count( $books ), date_i18n( 'F Y', $last ) ) ) . '</p>';
	}
	$h .= '</div>';
	$h .= '<div class="libri-filtri">' . gl_libri_nav( $t->slug ) . ( $books ? gl_libri_filtro_livello() : '' ) . '</div>';
	if ( $books ) {
		$h .= '<section class="libri-tema" data-tema="' . esc_attr( $t->slug ) . '"><div class="libri-grid">';
		foreach ( $books as $i => $b ) {
			$h .= gl_libri_card( $b, $i + 1, 'h2' );
		}
		$h .= '</div><p class="libri-vuoto muted" hidden>' . esc_html__( 'Nessun libro di questo livello, per ora.', 'giannilabbate-core' ) . '</p></section>';
	} else {
		$h .= '<p class="muted">' . esc_html__( 'Stiamo scegliendo i libri di questo tema.', 'giannilabbate-core' ) . '</p>';
	}
	/* translators: %s: nome del tema. */
	$h .= gl_libri_articoli_html( gl_libri_articoli( $t->slug ), sprintf( __( 'Articoli sui libri di %s', 'giannilabbate-core' ), $t->name ) );
	return $h . gl_libri_disclosure() . '</div>';
}
add_shortcode( 'gl_libri_tema', 'gl_libri_tema_shortcode' );

/**
 * Pagine dei temi: la query principale prende i libri del tema (serve a WordPress per non dare 404).
 *
 * @param WP_Query $q Query.
 */
function gl_libri_tema_query( $q ) {
	if ( ! is_admin() && $q->is_main_query() && $q->is_tax( 'gl_tema_libro' ) ) {
		$q->set( 'post_type', 'gl_libro' );
		$q->set( 'posts_per_page', 50 );
		$q->set( 'no_found_rows', true );
	}
}
add_action( 'pre_get_posts', 'gl_libri_tema_query' );

/**
 * Titolo nella scheda del browser e su Google: "I migliori libri di <tema>".
 *
 * @param array $parts Parti del titolo.
 * @return array
 */
function gl_libri_document_title( $parts ) {
	if ( is_tax( 'gl_tema_libro' ) ) {
		$t              = get_queried_object();
		$parts['title'] = gl_libri_titolo( $t );
	}
	return $parts;
}
add_filter( 'document_title_parts', 'gl_libri_document_title' );

/**
 * Articoli nelle categorie dei libri: il percorso porta a "Libri" invece che a "Blog".
 *
 * @param string $html  HTML del blocco.
 * @param array  $block Blocco.
 * @return string
 */
function gl_libri_breadcrumb( $html, $block ) {
	if ( empty( $block['attrs']['className'] ) || false === strpos( $block['attrs']['className'], 'breadcrumb' ) || ! is_singular( 'post' ) ) {
		return $html;
	}
	$libri = gl_libri_page();
	$blog  = (int) get_option( 'page_for_posts' );
	if ( ! $libri || ! $blog || ! array_intersect( wp_get_post_categories( get_queried_object_id() ), gl_libri_cat_ids() ) ) {
		return $html;
	}
	$from = esc_url( get_permalink( $blog ) );
	return str_replace(
		array( 'href="' . $from . '">' . esc_html( get_the_title( $blog ) ) . '<', 'href="' . $from . '">Blog<' ),
		'href="' . esc_url( get_permalink( $libri ) ) . '">' . esc_html( get_the_title( $libri ) ) . '<',
		$html
	);
}
add_filter( 'render_block_core/group', 'gl_libri_breadcrumb', 10, 2 );

/**
 * L'articolo è in una categoria dei libri?
 *
 * @param int $post_id Articolo.
 * @return bool
 */
function gl_libri_is_libri_post( $post_id ) {
	return (bool) array_intersect( wp_get_post_categories( $post_id ), gl_libri_cat_ids() );
}

/* ---------- Blog senza articoli sui libri ---------- */

/**
 * Pagina Blog (e feed): esclude le categorie dei libri.
 *
 * @param WP_Query $q Query.
 */
function gl_libri_exclude_main( $q ) {
	if ( is_admin() || ! $q->is_main_query() ) {
		return;
	}
	if ( $q->is_home() || $q->is_feed() || $q->is_tax( 'gl_formato' ) ) {
		$ids = gl_libri_cat_ids();
		if ( $ids ) {
			$q->set( 'category__not_in', array_merge( (array) $q->get( 'category__not_in' ), $ids ) );
		}
	}
}
add_action( 'pre_get_posts', 'gl_libri_exclude_main' );

/**
 * Blocchi "Query" degli articoli (es. "Ultimi articoli" in home): escludono i libri,
 * tranne nelle pagine delle categorie e nei blocchi con classe "con-libri".
 *
 * @param array    $query Variabili della query.
 * @param WP_Block $block Blocco.
 * @return array
 */
function gl_libri_exclude_blocks( $query, $block ) {
	if ( is_category() || ( isset( $query['post_type'] ) && 'post' !== $query['post_type'] ) ) {
		return $query;
	}
	$cls = (string) ( $block->context['query']['className'] ?? '' );
	if ( isset( $block->parsed_block['attrs']['className'] ) ) {
		$cls .= ' ' . $block->parsed_block['attrs']['className'];
	}
	if ( false !== strpos( $cls, 'con-libri' ) ) {
		return $query;
	}
	$ids = gl_libri_cat_ids();
	if ( $ids ) {
		$query['category__not_in'] = array_merge( (array) ( $query['category__not_in'] ?? array() ), $ids );
	}
	// In un articolo, "Continua a leggere" non ripropone l'articolo stesso.
	if ( is_singular( 'post' ) ) {
		$query['post__not_in'] = array_merge( (array) ( $query['post__not_in'] ?? array() ), array( (int) get_queried_object_id() ) );
	}
	return $query;
}
add_filter( 'query_loop_block_query_vars', 'gl_libri_exclude_blocks', 10, 2 );

/**
 * Gli shortcode dentro i pattern dei template vengono espansi dopo do_shortcode():
 * il blocco Shortcode li esegue qui, così [gl_libri_pagina] funziona anche nel template della pagina Libri.
 *
 * @param string $content HTML del blocco.
 * @return string
 */
function gl_libri_render_shortcode_block( $content ) {
	if ( false === strpos( $content, '[gl_libri' ) ) {
		return $content;
	}
	return do_shortcode( shortcode_unautop( $content ) );
}
add_filter( 'render_block_core/shortcode', 'gl_libri_render_shortcode_block', 20 );


/**
 * Le pagine di temi ancora senza libri non vanno indicizzate (sarebbero pagine vuote per Google).
 *
 * @param array $robots Direttive.
 * @return array
 */
function gl_libri_robots( $robots ) {
	if ( is_tax( 'gl_tema_libro' ) ) {
		$t = get_queried_object();
		if ( $t instanceof WP_Term && 0 === (int) $t->count ) {
			$robots['noindex'] = true;
			$robots['follow']  = true;
		}
	}
	return $robots;
}
add_filter( 'wp_robots', 'gl_libri_robots' );

/* ---------- /libri/ è la pagina Libri, anche se la categoria "Libri" ha lo stesso indirizzo ---------- */

/**
 * Slug delle categorie dei libri.
 *
 * @return string[]
 */
function gl_libri_cat_slugs() {
	return array_filter( array_map( 'sanitize_title', array_map( 'trim', explode( ',', gl_core_settings()['libri_cats'] ) ) ) );
}

/**
 * Con i plugin SEO che tolgono la base delle categorie (Yoast, Rank Math, "No Category Base"…)
 * /libri/ diventerebbe l'archivio della categoria Libri e la pagina non si vedrebbe mai.
 * Le richieste per le categorie dei libri aprono invece la pagina Libri, che ne raccoglie gli articoli.
 *
 * @param array $qv Variabili della richiesta.
 * @return array
 */
function gl_libri_request( $qv ) {
	if ( is_admin() || empty( $qv['category_name'] ) || isset( $qv['feed'] ) ) {
		return $qv;
	}
	$parts = explode( '/', trim( (string) $qv['category_name'], '/' ) );
	$slug  = end( $parts );
	if ( ! in_array( $slug, gl_libri_cat_slugs(), true ) ) {
		return $qv;
	}
	$page = gl_libri_page();
	if ( ! $page ) {
		return $qv;
	}
	return array( 'page_id' => (int) $page->ID );
}
add_filter( 'request', 'gl_libri_request', 20 );

/**
 * Gli altri indirizzi delle categorie dei libri (es. /libri-marketing-comunicazione/, /temi/libri/)
 * vengono reindirizzati in modo permanente a /libri/.
 */
function gl_libri_redirect_categories() {
	$page = gl_libri_page();
	if ( ! $page || ! is_page( $page->ID ) ) {
		return;
	}
	$want = wp_parse_url( get_permalink( get_queried_object_id() ), PHP_URL_PATH );
	$path = wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '', PHP_URL_PATH ); // phpcs:ignore
	if ( $want && $path && untrailingslashit( $want ) !== untrailingslashit( $path ) ) {
		wp_safe_redirect( get_permalink( get_queried_object_id() ), 301, 'Gianni L\'Abbate Core' );
		exit;
	}
}
add_action( 'template_redirect', 'gl_libri_redirect_categories', 5 );

/**
 * I link alla categoria Libri (es. nelle pillole degli articoli) portano alla pagina Libri.
 *
 * @param string $link Link.
 * @param int    $id   ID della categoria.
 * @return string
 */
function gl_libri_category_link( $link, $id ) {
	if ( in_array( (int) $id, gl_libri_cat_ids(), true ) ) {
		$page = gl_libri_page();
		if ( $page ) {
			return get_permalink( $page );
		}
	}
	return $link;
}
add_filter( 'category_link', 'gl_libri_category_link', 10, 2 );
