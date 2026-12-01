<?php
/**
 * Formati del blog: Guide, Articoli, Riflessioni. Si scelgono nell'editor (pannello "Formati"),
 * hanno un archivio ciascuno (/formato/guide/ …) e compaiono come filtro nella pagina Blog.
 *
 * @package giannilabbate-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * I tre formati.
 *
 * @return array slug => [nome, descrizione]
 */
function gl_formati() {
	return array(
		'guide'       => array( 'Guide', 'Procedure passo passo e tutorial da applicare subito.' ),
		'articoli'    => array( 'Articoli', 'Analisi, novità e approfondimenti sugli strumenti e sui temi del marketing.' ),
		'riflessioni' => array( 'Riflessioni', 'Opinioni e appunti su come cambia il lavoro nel digital marketing.' ),
	);
}

/**
 * Registra la tassonomia "Formato".
 */
function gl_formati_register() {
	register_taxonomy(
		'gl_formato',
		'post',
		array(
			'labels'            => array(
				'name'          => __( 'Formati', 'giannilabbate-core' ),
				'singular_name' => __( 'Formato', 'giannilabbate-core' ),
				'menu_name'     => __( 'Formati', 'giannilabbate-core' ),
				'all_items'     => __( 'Tutti i formati', 'giannilabbate-core' ),
				'add_new_item'  => __( 'Aggiungi formato', 'giannilabbate-core' ),
			),
			'public'            => true,
			'hierarchical'      => true,
			'show_in_rest'      => true,
			'show_admin_column' => true,
			'rewrite'           => array( 'slug' => 'formato', 'with_front' => false ),
			'default_term'      => array( 'name' => 'Articoli', 'slug' => 'articoli' ),
		)
	);
}
add_action( 'init', 'gl_formati_register', 5 );

/**
 * Crea i formati mancanti.
 *
 * @return string[] Azioni eseguite.
 */
function gl_formati_ensure_terms() {
	$done = array();
	foreach ( gl_formati() as $slug => $f ) {
		if ( ! get_term_by( 'slug', $slug, 'gl_formato' ) ) {
			$r = wp_insert_term( $f[0], 'gl_formato', array( 'slug' => $slug, 'description' => $f[1] ) );
			if ( ! is_wp_error( $r ) ) {
				$done[] = 'Creato il formato ' . $f[0];
			}
		}
	}
	return $done;
}

/**
 * Assegna "Articoli" agli articoli pubblicati che non hanno un formato.
 *
 * @return int Numero di articoli aggiornati.
 */
function gl_formati_assign_default() {
	$ids = get_posts(
		array(
			'post_type'   => 'post',
			'post_status' => array( 'publish', 'future', 'draft', 'pending', 'private' ),
			'numberposts' => -1,
			'fields'      => 'ids',
			'tax_query'   => array( array( 'taxonomy' => 'gl_formato', 'operator' => 'NOT EXISTS' ) ), // phpcs:ignore
		)
	);
	foreach ( $ids as $id ) {
		wp_set_object_terms( $id, 'articoli', 'gl_formato' );
	}
	return count( $ids );
}
