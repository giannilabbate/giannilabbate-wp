<?php
/**
 * Title: Header
 * Slug: giannilabbate/header
 * Categories: giannilabbate
 * Inserter: no
 */
?>
<!-- wp:group {"className":"site-header"} -->
<div class="wp-block-group site-header"><!-- wp:group {"className":"wrap head-row"} -->
<div class="wp-block-group wrap head-row"><!-- wp:group {"className":"site-logo"} -->
<div class="wp-block-group site-logo"><!-- wp:image {"linkDestination":"custom","href":"<?php echo esc_url( home_url( '/' ) ); ?>","className":"logo-l"} -->
<figure class="wp-block-image logo-l"><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><img src="<?php echo giannilabbate_asset( 'assets/brand/logo-color.svg' ); ?>" alt="giannilabbate"/></a></figure>
<!-- /wp:image -->
<!-- wp:image {"linkDestination":"custom","href":"<?php echo esc_url( home_url( '/' ) ); ?>","className":"logo-d"} -->
<figure class="wp-block-image logo-d"><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><img src="<?php echo giannilabbate_asset( 'assets/brand/logo-white.svg' ); ?>" alt="giannilabbate"/></a></figure>
<!-- /wp:image -->
</div>
<!-- /wp:group -->
<!-- wp:navigation {"overlayMenu":"mobile","className":"nav","layout":{"type":"flex","justifyContent":"right","flexWrap":"wrap"}} -->
<!-- wp:navigation-link {"label":"Temi","url":"<?php echo giannilabbate_cat_url( 'intelligenza-artificiale' ); ?>","kind":"custom"} /-->
<!-- wp:navigation-link {"label":"Blog","url":"<?php echo giannilabbate_blog_url(); ?>","kind":"custom"} /-->
<!-- wp:navigation-link {"label":"Libri","url":"<?php echo giannilabbate_page_url( 'libri' ); ?>","kind":"custom"} /-->
<!-- wp:navigation-link {"label":"Stack","url":"<?php echo giannilabbate_page_url( 'stack' ); ?>","kind":"custom"} /-->
<!-- wp:navigation-link {"label":"Newsletter","url":"<?php echo esc_url( home_url( '/' ) ); ?>#newsletter","kind":"custom"} /-->
<!-- wp:navigation-link {"label":"Chi sono","url":"<?php echo giannilabbate_page_url( 'chi-sono' ); ?>","kind":"custom"} /-->
<!-- wp:navigation-link {"label":"Lavora con me","url":"<?php echo giannilabbate_page_url( 'lavora-con-me' ); ?>","kind":"custom","className":"menu-cta"} /-->
<!-- /wp:navigation -->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:group -->
