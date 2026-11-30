<?php
/**
 * Title: Newsletter (blocco grande)
 * Slug: giannilabbate/newsletter
 * Categories: giannilabbate
 */
?>
<!-- wp:group {"tagName":"section","anchor":"newsletter","className":"wrap block"} -->
<section id="newsletter" class="wp-block-group wrap block"><!-- wp:group {"className":"band band-navy"} -->
<div class="wp-block-group band band-navy"><!-- wp:group {"className":"flex-2"} -->
<div class="wp-block-group flex-2"><!-- wp:image {"className":"nl-mark"} -->
<figure class="wp-block-image nl-mark"><img src="<?php echo giannilabbate_asset( 'assets/brand/mark-white.svg' ); ?>" alt=""/></figure>
<!-- /wp:image -->
<!-- wp:heading {"className":"d2 mt-m"} -->
<h2 class="wp-block-heading d2 mt-m"><mark class="ph">[Nome newsletter]</mark></h2>
<!-- /wp:heading -->
<!-- wp:paragraph {"className":"lead on-navy-muted mt-s"} -->
<p class="lead on-navy-muted mt-s">Ogni <mark class="ph">[giorno]</mark>: un esperimento di growth, un uso concreto dell’IA e un contenuto che vale la pena studiare. Letta da <mark class="ph">[N]</mark> marketer.</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
<!-- wp:html -->
<!-- Gestito dal plugin Gianni L'Abbate Core (iscritti salvati e, se configurato, inviati a Brevo). -->
<form class="nl-form" data-gl-form="newsletter" novalidate>
  <label for="nl-main">La tua email</label>
  <div class="nl-row"><input id="nl-main" type="email" name="email" placeholder="nome@esempio.it" autocomplete="email" required><button class="btn btn-coral" type="submit">Iscriviti gratis</button></div>
  <div class="gl-hp" aria-hidden="true"><label>Sito web<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
  <p class="form-note on-navy-muted">Niente spam, ti cancelli con un clic. Leggi l’<a href="<?php echo giannilabbate_page_url( 'privacy-policy' ); ?>">informativa privacy</a>.</p>
  <p class="form-msg" aria-live="polite"></p>
</form>
<!-- /wp:html -->
</div>
<!-- /wp:group -->
</section>
<!-- /wp:group -->
