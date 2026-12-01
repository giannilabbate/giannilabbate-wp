<?php
/**
 * Title: Pagina Libri
 * Slug: giannilabbate/pagina-libri
 * Categories: giannilabbate
 * Description: Liste automatiche dei libri (Libri → Aggiungi da Amazon), divise per tema, con filtri per tema e livello.
 * Inserter: no
 */
?>
<!-- wp:group {"className":"wrap page-head"} -->
<div class="wp-block-group wrap page-head"><!-- wp:heading {"level":1,"className":"d1"} -->
<h1 class="wp-block-heading d1">Libri</h1>
<!-- /wp:heading -->
<!-- wp:paragraph {"className":"lead mt-m"} -->
<p class="lead mt-m">I libri che consiglio su digital marketing, growth hacking, intelligenza artificiale, content design e advertising. Divisi per tema e per livello, da chi inizia a chi vuole andare a fondo.</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
<!-- wp:group {"className":"wrap block"} -->
<div class="wp-block-group wrap block"><!-- wp:shortcode -->
[gl_libri_pagina]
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
