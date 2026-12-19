<?php
/**
 * Progetti web: elenco dei siti realizzati, divisi per categoria, con screenshot automatici
 * (desktop e telefono) e una pagina nascosta /progetti/ (noindex, fuori da menu, sitemap e ricerca).
 *
 * @package giannilabbate-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registra "Progetto web" e "Categoria progetto".
 */
function gl_progetti_register() {
	register_post_type(
		'gl_progetto',
		array(
			'labels'        => array(
				'name'          => __( 'Progetti web', 'giannilabbate-core' ),
				'singular_name' => __( 'Progetto web', 'giannilabbate-core' ),
				'add_new'       => __( 'Aggiungi progetto', 'giannilabbate-core' ),
				'add_new_item'  => __( 'Aggiungi progetto web', 'giannilabbate-core' ),
				'edit_item'     => __( 'Modifica progetto', 'giannilabbate-core' ),
				'all_items'     => __( 'Tutti i progetti', 'giannilabbate-core' ),
				'featured_image' => __( 'Screenshot desktop (facoltativo: se vuoto lo genero io)', 'giannilabbate-core' ),
			),
			'public'        => false,
			'show_ui'       => true,
			'show_in_menu'  => true,
			'menu_position' => 7,
			'menu_icon'     => 'dashicons-desktop',
			'show_in_rest'  => false,
			'supports'      => array( 'title', 'excerpt', 'thumbnail', 'page-attributes' ),
		)
	);
	register_taxonomy(
		'gl_cat_progetto',
		'gl_progetto',
		array(
			'labels'            => array(
				'name'          => __( 'Categorie progetti', 'giannilabbate-core' ),
				'singular_name' => __( 'Categoria', 'giannilabbate-core' ),
				'menu_name'     => __( 'Categorie', 'giannilabbate-core' ),
			),
			'public'            => false,
			'show_ui'           => true,
			'show_admin_column' => true,
			'hierarchical'      => true,
			'show_in_rest'      => false,
		)
	);
}
add_action( 'init', 'gl_progetti_register' );

/**
 * Progetti e categorie di partenza (modificabili da Bacheca → Progetti web).
 *
 * @return array
 */
function gl_progetti_default() {
	return array(
		'Ospitalità'                  => array( 'violacharminghouse.it', 'donnamariapolignano.it', 'marianna25.it', 'verdelunapolignano.it', 'lamamonachile.com', 'poeticapolignano.it', '2errepolignano.com' ),
		'Ristorazione e locali'       => array( 'lacasadelmojito.com', 'ruzcucinaconfidenziale.it' ),
		'Salute, benessere e cura'    => array( 'studiomedicomontanaro.it', 'bijayogastudio.it', 'figarobarbiere.com' ),
		'Personal brand'              => array( 'lucabarbarossa.it', 'modestoguglielmi.it' ),
		'Associazioni e non profit'   => array( 'als-fattore2a.org' ),
	);
}

/**
 * Crea i progetti di partenza una sola volta.
 *
 * @return int Progetti creati.
 */
function gl_progetti_seed() {
	if ( get_option( 'gl_progetti_seeded' ) ) {
		return 0;
	}
	$n     = 0;
	$order = 0;
	foreach ( gl_progetti_default() as $cat => $domains ) {
		$term = term_exists( $cat, 'gl_cat_progetto' );
		if ( ! $term ) {
			$term = wp_insert_term( $cat, 'gl_cat_progetto' );
		}
		$term_id = is_array( $term ) ? (int) $term['term_id'] : 0;
		foreach ( $domains as $d ) {
			$url = ( '2errepolignano.com' === $d ? 'http://' : 'https://' ) . $d . '/';
			$id  = wp_insert_post(
				array(
					'post_type'   => 'gl_progetto',
					'post_status' => 'publish',
					'post_title'  => $d,
					'menu_order'  => $order++,
				)
			);
			if ( $id && ! is_wp_error( $id ) ) {
				update_post_meta( $id, '_gl_url', esc_url_raw( $url ) );
				if ( $term_id ) {
					wp_set_object_terms( $id, array( $term_id ), 'gl_cat_progetto' );
				}
				++$n;
			}
		}
	}
	update_option( 'gl_progetti_seeded', 1, false );
	return $n;
}

/* ---------- Campi ---------- */

/**
 * Meta box "Sito".
 */
function gl_progetti_meta_box() {
	add_meta_box( 'gl-progetto', __( 'Sito', 'giannilabbate-core' ), 'gl_progetti_render_box', 'gl_progetto', 'normal', 'high' );
}
add_action( 'add_meta_boxes', 'gl_progetti_meta_box' );

/**
 * Campi del progetto.
 *
 * @param WP_Post $post Progetto.
 */
function gl_progetti_render_box( $post ) {
	wp_nonce_field( 'gl_progetto_save', 'gl_progetto_nonce' );
	$url  = (string) get_post_meta( $post->ID, '_gl_url', true );
	$serv = (string) get_post_meta( $post->ID, '_gl_servizi', true );
	$anno = (string) get_post_meta( $post->ID, '_gl_anno', true );
	$d    = (int) get_post_meta( $post->ID, '_gl_shot_desktop', true );
	$m    = (int) get_post_meta( $post->ID, '_gl_shot_mobile', true );
	?>
	<table class="form-table" role="presentation">
		<tr><th scope="row"><label for="gl-p-url"><?php esc_html_e( 'Indirizzo del sito', 'giannilabbate-core' ); ?></label></th>
			<td><input id="gl-p-url" type="url" class="large-text" name="gl_url" value="<?php echo esc_attr( $url ); ?>" placeholder="https://"></td></tr>
		<tr><th scope="row"><label for="gl-p-serv"><?php esc_html_e( 'Cosa ho fatto', 'giannilabbate-core' ); ?></label></th>
			<td><input id="gl-p-serv" type="text" class="regular-text" name="gl_servizi" value="<?php echo esc_attr( $serv ); ?>" placeholder="<?php esc_attr_e( 'es. Sito web, SEO, foto', 'giannilabbate-core' ); ?>"></td></tr>
		<tr><th scope="row"><label for="gl-p-anno"><?php esc_html_e( 'Anno', 'giannilabbate-core' ); ?></label></th>
			<td><input id="gl-p-anno" type="text" class="small-text" maxlength="4" name="gl_anno" value="<?php echo esc_attr( $anno ); ?>"></td></tr>
		<tr><th scope="row"><?php esc_html_e( 'Screenshot', 'giannilabbate-core' ); ?></th>
			<td>
				<div style="display:flex;gap:12px;align-items:flex-start">
					<?php echo $d ? wp_get_attachment_image( $d, array( 240, 150 ), false, array( 'style' => 'border:1px solid #ddd' ) ) : '<em>' . esc_html__( 'desktop: in preparazione', 'giannilabbate-core' ) . '</em>'; // phpcs:ignore ?>
					<?php echo $m ? wp_get_attachment_image( $m, array( 70, 150 ), false, array( 'style' => 'border:1px solid #ddd' ) ) : '<em>' . esc_html__( 'telefono: in preparazione', 'giannilabbate-core' ) . '</em>'; // phpcs:ignore ?>
				</div>
				<p><label><input type="checkbox" name="gl_rifai" value="1"> <?php esc_html_e( 'Rifai gli screenshot (il sito è cambiato)', 'giannilabbate-core' ); ?></label></p>
				<p class="description"><?php esc_html_e( 'Gli screenshot si generano da soli (servizio mShots di WordPress.com) e si salvano nella libreria media. La prima volta possono servire alcuni minuti. Per usare un\'immagine tua, imposta l\'immagine in evidenza.', 'giannilabbate-core' ); ?></p>
			</td></tr>
	</table>
	<?php
}

/**
 * Salvataggio del progetto.
 *
 * @param int $post_id Progetto.
 */
function gl_progetti_save( $post_id ) {
	if ( ! isset( $_POST['gl_progetto_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['gl_progetto_nonce'] ), 'gl_progetto_save' ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	$old = (string) get_post_meta( $post_id, '_gl_url', true );
	$url = esc_url_raw( wp_unslash( $_POST['gl_url'] ?? '' ) );
	update_post_meta( $post_id, '_gl_url', $url );
	update_post_meta( $post_id, '_gl_servizi', sanitize_text_field( wp_unslash( $_POST['gl_servizi'] ?? '' ) ) );
	update_post_meta( $post_id, '_gl_anno', preg_replace( '/\D/', '', (string) wp_unslash( $_POST['gl_anno'] ?? '' ) ) );
	if ( $url !== $old || ! empty( $_POST['gl_rifai'] ) ) {
		delete_post_meta( $post_id, '_gl_shot_desktop' );
		delete_post_meta( $post_id, '_gl_shot_mobile' );
		delete_post_meta( $post_id, '_gl_shot_tries' );
		wp_schedule_single_event( time() + 30, 'gl_progetti_shots' );
	}
}
add_action( 'save_post_gl_progetto', 'gl_progetti_save' );

/* ---------- Screenshot (mShots di WordPress.com) ---------- */

/**
 * URL dello screenshot generato da mShots.
 *
 * @param string $url    Sito.
 * @param string $device desktop | mobile.
 * @return string
 */
function gl_progetti_mshots( $url, $device = 'desktop' ) {
	$size = 'mobile' === $device ? array( 390, 844 ) : array( 1440, 900 );
	return add_query_arg(
		array(
			'w'   => $size[0],
			'h'   => $size[1],
			'vpw' => $size[0],
			'vph' => $size[1],
		),
		'https://s.wordpress.com/mshots/v1/' . rawurlencode( $url )
	);
}

/**
 * Prova a salvare nella libreria media gli screenshot che mancano (al massimo 4 per volta).
 */
function gl_progetti_fetch_shots() {
	$ids = get_posts( array( 'post_type' => 'gl_progetto', 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids' ) );
	$done = 0;
	$left = false;
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	foreach ( $ids as $id ) {
		$url = (string) get_post_meta( $id, '_gl_url', true );
		if ( ! $url ) {
			continue;
		}
		foreach ( array( 'desktop', 'mobile' ) as $dev ) {
			if ( get_post_meta( $id, '_gl_shot_' . $dev, true ) ) {
				continue;
			}
			$tries = (int) get_post_meta( $id, '_gl_shot_tries', true );
			if ( $tries > 24 || $done >= 4 ) {
				$left = $left || $tries <= 24;
				continue;
			}
			// Prima richiesta: mShots inizia a generare e risponde con un'immagine "in caricamento".
			$r    = wp_remote_get( gl_progetti_mshots( $url, $dev ), array( 'timeout' => 25, 'redirection' => 0 ) );
			$type = (string) wp_remote_retrieve_header( $r, 'content-type' );
			$body = (string) wp_remote_retrieve_body( $r );
			if ( is_wp_error( $r ) || 200 !== (int) wp_remote_retrieve_response_code( $r ) || false === strpos( $type, 'jpeg' ) || strlen( $body ) < 15000 ) {
				update_post_meta( $id, '_gl_shot_tries', $tries + 1 );
				$left = true;
				continue;
			}
			$tmp = wp_tempnam( 'gl-shot' );
			file_put_contents( $tmp, $body ); // phpcs:ignore
			$name = sanitize_title( wp_parse_url( $url, PHP_URL_HOST ) ) . '-' . $dev . '.jpg';
			$att  = media_handle_sideload( array( 'name' => $name, 'tmp_name' => $tmp ), $id, get_the_title( $id ) . ( 'mobile' === $dev ? ' (telefono)' : '' ) );
			if ( is_wp_error( $att ) ) {
				@unlink( $tmp ); // phpcs:ignore
				$left = true;
				continue;
			}
			/* translators: %s: nome del sito. */
			update_post_meta( $att, '_wp_attachment_image_alt', sprintf( __( 'Schermata del sito %s', 'giannilabbate-core' ), get_the_title( $id ) ) );
			update_post_meta( $id, '_gl_shot_' . $dev, (int) $att );
			++$done;
		}
	}
	if ( $left && ! wp_next_scheduled( 'gl_progetti_shots' ) ) {
		wp_schedule_single_event( time() + 3 * MINUTE_IN_SECONDS, 'gl_progetti_shots' );
	}
}
add_action( 'gl_progetti_shots', 'gl_progetti_fetch_shots' );

/**
 * URL dell'immagine da mostrare: immagine in evidenza o screenshot salvato; altrimenti mShots al volo.
 *
 * @param int    $id  Progetto.
 * @param string $dev desktop | mobile.
 * @return string
 */
function gl_progetti_img( $id, $dev ) {
	if ( 'desktop' === $dev && has_post_thumbnail( $id ) ) {
		return (string) get_the_post_thumbnail_url( $id, 'large' );
	}
	$att = (int) get_post_meta( $id, '_gl_shot_' . $dev, true );
	if ( $att ) {
		$src = wp_get_attachment_image_url( $att, 'desktop' === $dev ? 'large' : 'medium_large' );
		if ( $src ) {
			return $src;
		}
	}
	$url = (string) get_post_meta( $id, '_gl_url', true );
	return $url ? gl_progetti_mshots( $url, $dev ) : '';
}

/* ---------- Pagina /progetti/ ---------- */

/**
 * [gl_progetti] — progetti divisi per categoria, con filtro e mockup desktop + telefono.
 *
 * @return string
 */
function gl_progetti_shortcode() {
	$cats = get_terms( array( 'taxonomy' => 'gl_cat_progetto', 'hide_empty' => true, 'orderby' => 'term_id' ) );
	if ( ! $cats || is_wp_error( $cats ) ) {
		return '<p class="muted">' . esc_html__( 'Nessun progetto pubblicato.', 'giannilabbate-core' ) . '</p>';
	}
	$total = (int) wp_count_posts( 'gl_progetto' )->publish;
	$h     = '<div class="progetti" data-progetti>';
	$h    .= '<div class="pills" role="group" aria-label="' . esc_attr__( 'Filtra per categoria', 'giannilabbate-core' ) . '"><button class="pill" type="button" data-cat="tutti" aria-pressed="true">' . esc_html( sprintf( __( 'Tutti · %d', 'giannilabbate-core' ), $total ) ) . '</button>';
	foreach ( $cats as $c ) {
		$h .= '<button class="pill" type="button" data-cat="' . esc_attr( $c->slug ) . '" aria-pressed="false">' . esc_html( $c->name ) . ' · ' . (int) $c->count . '</button>';
	}
	$h .= '</div>';
	foreach ( $cats as $c ) {
		$items = get_posts(
			array(
				'post_type'   => 'gl_progetto',
				'post_status' => 'publish',
				'numberposts' => -1,
				'orderby'     => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
				'tax_query'   => array( array( 'taxonomy' => 'gl_cat_progetto', 'field' => 'term_id', 'terms' => $c->term_id ) ), // phpcs:ignore
			)
		);
		if ( ! $items ) {
			continue;
		}
		$h .= '<section class="progetti-sez" data-cat="' . esc_attr( $c->slug ) . '"><div class="progetti-head"><h2 class="wp-block-heading d3">' . esc_html( $c->name ) . '</h2>';
		if ( $c->description ) {
			$h .= '<p class="lead">' . esc_html( $c->description ) . '</p>';
		}
		$h .= '</div><div class="progetti-grid">';
		foreach ( $items as $p ) {
			$url   = (string) get_post_meta( $p->ID, '_gl_url', true );
			$host  = preg_replace( '/^www\./', '', (string) wp_parse_url( $url, PHP_URL_HOST ) );
			$serv  = (string) get_post_meta( $p->ID, '_gl_servizi', true );
			$anno  = (string) get_post_meta( $p->ID, '_gl_anno', true );
			$title = get_the_title( $p );
			$alt   = sprintf( __( 'Schermata del sito %s', 'giannilabbate-core' ), $title );
			$h    .= '<article class="progetto">';
			$h    .= '<a class="mockup" href="' . esc_url( $url ) . '" target="_blank" rel="noopener" aria-label="' . esc_attr( sprintf( __( 'Apri %s in una nuova scheda', 'giannilabbate-core' ), $host ) ) . '">';
			$h    .= '<span class="mk-browser"><span class="mk-bar"><i></i><i></i><i></i><b>' . esc_html( $host ) . '</b></span><span class="mk-screen"><img src="' . esc_url( gl_progetti_img( $p->ID, 'desktop' ) ) . '" alt="' . esc_attr( $alt ) . '" loading="lazy" decoding="async"></span></span>';
			$h    .= '<span class="mk-phone"><span class="mk-screen"><img src="' . esc_url( gl_progetti_img( $p->ID, 'mobile' ) ) . '" alt="" loading="lazy" decoding="async"></span></span>';
			$h    .= '</a><div class="progetto-txt"><h3 class="wp-block-heading">' . esc_html( $title ) . '</h3>';
			$meta  = array_filter( array( $serv, $anno ) );
			if ( $meta ) {
				$h .= '<p class="muted">' . esc_html( implode( ' · ', $meta ) ) . '</p>';
			}
			if ( has_excerpt( $p ) ) {
				$h .= '<p>' . esc_html( get_the_excerpt( $p ) ) . '</p>';
			}
			$h .= '<p><a class="progetto-link" href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . esc_html__( 'Visita il sito', 'giannilabbate-core' ) . ' ↗</a></p></div></article>';
		}
		$h .= '</div></section>';
	}
	if ( ! wp_next_scheduled( 'gl_progetti_shots' ) ) {
		wp_schedule_single_event( time() + 10, 'gl_progetti_shots' );
	}
	return $h . '</div>';
}
add_shortcode( 'gl_progetti', 'gl_progetti_shortcode' );

/**
 * La pagina Progetti (slug "progetti").
 *
 * @return WP_Post|null
 */
function gl_progetti_page() {
	$q = get_posts( array( 'post_type' => 'page', 'name' => 'progetti', 'post_status' => array( 'publish', 'private' ), 'numberposts' => 1 ) );
	return $q ? $q[0] : null;
}

/**
 * Crea la pagina nascosta se manca.
 */
function gl_progetti_ensure_page() {
	if ( ! get_posts( array( 'post_type' => 'page', 'name' => 'progetti', 'post_status' => array( 'publish', 'draft', 'private', 'pending' ), 'numberposts' => 1 ) ) ) {
		wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Progetti web', 'post_name' => 'progetti' ) );
	}
}

/* ---------- Pagina nascosta: niente Google, sitemap, ricerca ---------- */

/**
 * Noindex.
 *
 * @param array $robots Direttive.
 * @return array
 */
function gl_progetti_robots( $robots ) {
	$p = gl_progetti_page();
	if ( $p && is_page( $p->ID ) ) {
		$robots['noindex']  = true;
		$robots['nofollow'] = true;
		unset( $robots['max-image-preview'] );
	}
	return $robots;
}
add_filter( 'wp_robots', 'gl_progetti_robots', 20 );

/**
 * Fuori dalla sitemap di WordPress.
 *
 * @param array  $args      Argomenti.
 * @param string $post_type Tipo.
 * @return array
 */
function gl_progetti_sitemap( $args, $post_type ) {
	$p = gl_progetti_page();
	if ( 'page' === $post_type && $p ) {
		$args['post__not_in'] = array_merge( (array) ( $args['post__not_in'] ?? array() ), array( $p->ID ) );
	}
	return $args;
}
add_filter( 'wp_sitemaps_posts_query_args', 'gl_progetti_sitemap', 10, 2 );

/**
 * Fuori dalla sitemap di Yoast e Rank Math.
 *
 * @param int[] $ids ID esclusi.
 * @return int[]
 */
function gl_progetti_seo_plugins_exclude( $ids ) {
	$p = gl_progetti_page();
	return $p ? array_merge( (array) $ids, array( $p->ID ) ) : $ids;
}
add_filter( 'wpseo_exclude_from_sitemap_by_post_ids', 'gl_progetti_seo_plugins_exclude' );
add_filter(
	'rank_math/sitemap/exclude_post',
	function ( $exclude, $post ) {
		$p = gl_progetti_page();
		return ( $p && $post && (int) $post->ID === (int) $p->ID ) ? true : $exclude;
	},
	10,
	2
);
add_filter(
	'wpseo_robots',
	function ( $robots ) {
		$p = gl_progetti_page();
		return ( $p && is_page( $p->ID ) ) ? 'noindex, nofollow' : $robots;
	}
);

/**
 * Fuori dalla ricerca interna.
 *
 * @param WP_Query $q Query.
 */
function gl_progetti_search( $q ) {
	if ( ! is_admin() && $q->is_main_query() && $q->is_search() ) {
		$p = gl_progetti_page();
		if ( $p ) {
			$q->set( 'post__not_in', array_merge( (array) $q->get( 'post__not_in' ), array( $p->ID ) ) );
		}
	}
}
add_action( 'pre_get_posts', 'gl_progetti_search' );

/**
 * Link rapido alla pagina nell'elenco progetti.
 */
function gl_progetti_admin_notice() {
	$s = get_current_screen();
	$p = gl_progetti_page();
	if ( $s && 'edit-gl_progetto' === $s->id && $p ) {
		echo '<div class="notice notice-info"><p>' . wp_kses_post( sprintf( __( 'Pagina nascosta (non indicizzata, fuori da menu e sitemap): <a href="%1$s" target="_blank">%1$s</a> — condividi questo link solo con chi vuoi.', 'giannilabbate-core' ), esc_url( get_permalink( $p ) ) ) ) . '</p></div>';
	}
}
add_action( 'admin_notices', 'gl_progetti_admin_notice' );

/**
 * Correzioni agli indirizzi dei progetti già creati (una volta sola per correzione).
 */
function gl_progetti_fix_urls() {
	$fix  = array( 'lucabarbarossa.com' => 'lucabarbarossa.it' );
	$done = (array) get_option( 'gl_progetti_fixes', array() );
	foreach ( $fix as $from => $to ) {
		if ( in_array( $from, $done, true ) ) {
			continue;
		}
		foreach ( get_posts( array( 'post_type' => 'gl_progetto', 'post_status' => 'any', 'numberposts' => -1 ) ) as $p ) {
			$url = (string) get_post_meta( $p->ID, '_gl_url', true );
			if ( false === stripos( $url, $from ) ) {
				continue;
			}
			update_post_meta( $p->ID, '_gl_url', str_ireplace( $from, $to, $url ) );
			if ( $from === $p->post_title ) {
				wp_update_post( array( 'ID' => $p->ID, 'post_title' => $to ) );
			}
			delete_post_meta( $p->ID, '_gl_shot_desktop' );
			delete_post_meta( $p->ID, '_gl_shot_mobile' );
			delete_post_meta( $p->ID, '_gl_shot_tries' );
		}
		$done[] = $from;
	}
	update_option( 'gl_progetti_fixes', $done, false );
}
