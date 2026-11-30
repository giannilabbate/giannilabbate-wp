<?php
/**
 * Title: Percorso articolo
 * Slug: giannilabbate/breadcrumb
 * Categories: giannilabbate
 * Inserter: no
 */
?>
<!-- wp:group {"className":"breadcrumb"} -->
<div class="wp-block-group breadcrumb"><!-- wp:paragraph -->
<p><a href="<?php echo esc_url( home_url( '/' ) ); ?>">Home</a> /</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph -->
<p><a href="<?php echo giannilabbate_blog_url(); ?>">Blog</a> /</p>
<!-- /wp:paragraph -->
<!-- wp:post-terms {"term":"category"} /-->
</div>
<!-- /wp:group -->
