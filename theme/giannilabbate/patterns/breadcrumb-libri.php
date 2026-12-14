<?php
/**
 * Title: Percorso articolo sui libri
 * Slug: giannilabbate/breadcrumb-libri
 * Categories: giannilabbate
 * Inserter: no
 */
?>
<!-- wp:group {"className":"breadcrumb"} -->
<div class="wp-block-group breadcrumb"><!-- wp:paragraph -->
<p><a href="<?php echo esc_url( home_url( '/' ) ); ?>">Home</a> /</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph -->
<p><a href="<?php echo giannilabbate_page_url( 'libri' ); ?>">Libri</a> /</p>
<!-- /wp:paragraph -->
<!-- wp:post-terms {"term":"category"} /-->
</div>
<!-- /wp:group -->
