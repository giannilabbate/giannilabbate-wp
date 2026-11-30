<?php
/**
 * Title: Pagina 404
 * Slug: giannilabbate/pagina-404
 * Categories: giannilabbate
 * Inserter: no
 */
?>
<!-- wp:group {"className":"wrap hero"} -->
<div class="wp-block-group wrap hero"><!-- wp:group {"className":"flex-2"} -->
<div class="wp-block-group flex-2"><!-- wp:paragraph {"className":"eyebrow hl-coral"} -->
<p class="eyebrow hl-coral">Errore 404</p>
<!-- /wp:paragraph -->
<!-- wp:heading {"level":1,"className":"d1 mt-s"} -->
<h1 class="wp-block-heading d1 mt-s">Questa pagina <span class="hl-navy">non esiste.</span></h1>
<!-- /wp:heading -->
<!-- wp:paragraph {"className":"lead mt-m"} -->
<p class="lead mt-m">Forse l’indirizzo è cambiato con il nuovo sito. Prova dal blog o cerca un argomento.</p>
<!-- /wp:paragraph -->
<!-- wp:search {"label":"Cerca nel sito","buttonText":"Cerca","placeholder":"Es. TikTok Ads","className":"mt-l"} /-->
<!-- wp:buttons {"className":"mt-m"} -->
<div class="wp-block-buttons mt-m"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( home_url( '/' ) ); ?>">Torna alla home</a></div>
<!-- /wp:button -->
<!-- wp:button {"className":"is-style-ghost"} -->
<div class="wp-block-button is-style-ghost"><a class="wp-block-button__link wp-element-button" href="<?php echo giannilabbate_blog_url(); ?>">Vai al blog</a></div>
<!-- /wp:button -->
</div>
<!-- /wp:buttons -->
</div>
<!-- /wp:group -->
<!-- wp:group {"className":"flex-1 big-mark"} -->
<div class="wp-block-group flex-1 big-mark"><!-- wp:image {"className":"logo-l"} -->
<figure class="wp-block-image logo-l"><img src="<?php echo giannilabbate_asset( 'assets/brand/mark-navy.svg' ); ?>" alt=""/></figure>
<!-- /wp:image -->
<!-- wp:image {"className":"logo-d"} -->
<figure class="wp-block-image logo-d"><img src="<?php echo giannilabbate_asset( 'assets/brand/mark-white.svg' ); ?>" alt=""/></figure>
<!-- /wp:image -->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:group -->
