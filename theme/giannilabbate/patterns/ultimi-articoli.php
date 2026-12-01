<?php
/**
 * Title: Ultimi articoli
 * Slug: giannilabbate/ultimi-articoli
 * Categories: giannilabbate
 */
?>
<!-- wp:group {"tagName":"section","className":"wrap block"} -->
<section class="wp-block-group wrap block"><!-- wp:group {"className":"sec-head"} -->
<div class="wp-block-group sec-head"><!-- wp:heading {"className":"d2"} -->
<h2 class="wp-block-heading d2">Ultime dal blog</h2>
<!-- /wp:heading -->
<!-- wp:pattern {"slug":"giannilabbate/filtro-temi"} /-->
</div>
<!-- /wp:group -->
<!-- wp:query {"queryId":1,"query":{"perPage":6,"pages":0,"offset":0,"postType":"post","order":"desc","orderBy":"date","author":"","search":"","exclude":[],"sticky":"","inherit":false},"className":"post-grid"} -->
<div class="wp-block-query post-grid"><!-- wp:post-template -->
<!-- wp:group {"className":"post"} -->
<div class="wp-block-group post"><!-- wp:group {"className":"post-tax"} -->
<div class="wp-block-group post-tax">
<!-- wp:post-terms {"term":"gl_formato","className":"formato"} /-->
<!-- wp:post-terms {"term":"category"} /-->
</div>
<!-- /wp:group -->
<!-- wp:post-title {"isLink":true,"level":3} /-->
<!-- wp:post-date {"className":"meta"} /-->
</div>
<!-- /wp:group -->
<!-- /wp:post-template -->
<!-- wp:query-no-results -->
<!-- wp:paragraph {"className":"muted"} -->
<p class="muted">Non ci sono ancora articoli qui.</p>
<!-- /wp:paragraph -->
<!-- /wp:query-no-results -->
</div>
<!-- /wp:query -->
<!-- wp:paragraph {"className":"mt-m"} -->
<p class="mt-m"><a href="<?php echo giannilabbate_blog_url(); ?>"><strong>Tutti gli articoli →</strong></a></p>
<!-- /wp:paragraph -->
</section>
<!-- /wp:group -->
