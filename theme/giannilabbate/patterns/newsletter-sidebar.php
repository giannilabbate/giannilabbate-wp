<?php
/**
 * Title: Newsletter (barra laterale)
 * Slug: giannilabbate/newsletter-sidebar
 * Categories: giannilabbate
 */
?>
<!-- wp:group {"className":"band band-navy band-col"} -->
<div class="wp-block-group band band-navy band-col"><!-- wp:paragraph {"className":"h4"} -->
<p class="h4">Un libro e tre link utili, ogni mese.</p>
<!-- /wp:paragraph -->
<!-- wp:html -->
<!-- Gestito dal plugin Gianni L'Abbate Core (iscritti salvati e, se configurato, inviati a Brevo). -->
<form class="nl-form" data-gl-form="newsletter" novalidate>
  <label for="nl-side">La tua email</label>
  <div class="nl-row"><input id="nl-side" type="email" name="email" placeholder="nome@esempio.it" autocomplete="email" required><button class="btn btn-coral" type="submit">Iscriviti</button></div>
  <div class="gl-hp" aria-hidden="true"><label>Sito web<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
  <p class="form-note on-navy-muted">Niente spam, ti cancelli con un clic. Leggi l’<a href="<?php echo giannilabbate_page_url( 'privacy-policy' ); ?>">informativa privacy</a>.</p>
  <p class="form-msg" aria-live="polite"></p>
</form>
<!-- /wp:html -->
</div>
<!-- /wp:group -->
