<?php
/**
 * Title: Scheda libro
 * Slug: giannilabbate/scheda-libro
 * Categories: giannilabbate
 * Description: Copertina, titolo, autore, livello e link Amazon. Cambia la classe livello-base / livello-intermedio / livello-avanzato per il filtro.
 */
?>
<!-- wp:group {"className":"book livello-base"} -->
<div class="wp-block-group book livello-base"><!-- wp:group {"className":"cover"} -->
<div class="wp-block-group cover"><!-- wp:paragraph -->
<p>[Copertina]</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
<!-- wp:group {"className":"body"} -->
<div class="wp-block-group body"><!-- wp:paragraph {"className":"idx"} -->
<p class="idx">01</p>
<!-- /wp:paragraph -->
<!-- wp:heading -->
<h2 class="wp-block-heading">Titolo del libro</h2>
<!-- /wp:heading -->
<!-- wp:paragraph {"className":"muted"} -->
<p class="muted">Autore · Anno</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph {"className":"txt"} -->
<p class="txt">Perché lo consiglio, in due righe.</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph {"className":"tags"} -->
<p class="tags"><span class="tag-navy">Livello: base</span> <span class="tag-coral">Per: chi è il lettore ideale</span></p>
<!-- /wp:paragraph -->
<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button {"className":"is-style-ink"} -->
<div class="wp-block-button is-style-ink"><a class="wp-block-button__link wp-element-button" href="https://amzn.to/">Vedi su Amazon</a></div>
<!-- /wp:button -->
</div>
<!-- /wp:buttons -->
<!-- wp:paragraph {"className":"aff"} -->
<p class="aff">Link affiliato</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:group -->
