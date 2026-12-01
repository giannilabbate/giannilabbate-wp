<?php
/**
 * Title: Pagina di un tema dei libri
 * Slug: giannilabbate/pagina-libri-tema
 * Categories: giannilabbate
 * Description: Pagina indicizzabile /libri/<tema>/: titolo, introduzione (descrizione del tema), tutti i libri, articoli correlati.
 * Inserter: no
 */
?>
<!-- wp:group {"className":"wrap page-head"} -->
<div class="wp-block-group wrap page-head"><!-- wp:shortcode -->
[gl_libri_tema]
<!-- /wp:shortcode -->
</div>
<!-- /wp:group -->
<!-- wp:group {"className":"wrap block"} -->
<div class="wp-block-group wrap block"><!-- wp:group {"className":"band band-coral"} -->
<div class="wp-block-group band band-coral"><!-- wp:group {"className":"flex-1"} -->
<div class="wp-block-group flex-1"><!-- wp:paragraph {"className":"h4"} -->
<p class="h4">Manca un libro?</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph -->
<p>Suggeriscimelo: se lo leggo e merita, entra nella prossima versione della lista.</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button {"className":"is-style-ink"} -->
<div class="wp-block-button is-style-ink"><a class="wp-block-button__link wp-element-button" href="<?php echo giannilabbate_page_url( 'lavora-con-me' ); ?>#contatto">Scrivimi</a></div>
<!-- /wp:button -->
</div>
<!-- /wp:buttons -->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:group -->
