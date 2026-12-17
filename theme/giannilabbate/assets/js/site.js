/* giannilabbate — interazioni del tema. Nessuna dipendenza. */
(function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };

  /* Header: bordo quando si scorre */
  var head = $('.wp-site-blocks > header.wp-block-template-part');
  /* Barra di lettura (solo articoli) */
  var prog = $('.progress i');
  function onScroll() {
    if (head) head.classList.toggle('scrolled', window.scrollY > 8);
    if (prog) {
      var h = document.documentElement.scrollHeight - window.innerHeight;
      prog.style.width = h > 0 ? (Math.min(1, window.scrollY / h) * 100) + '%' : '0';
    }
  }
  window.addEventListener('scroll', onScroll, { passive: true });
  onScroll();

  /* Indice automatico dai titoli H2 dell'articolo */
  var toc = $('.toc ol');
  if (toc) {
    var heads = $$('.entry-libri .book h2');
    if (!heads.length) heads = $$('.entry-content > h2, .entry-content .book h2');
    heads.forEach(function (h, i) {
      if (!h.id) h.id = 'sezione-' + (i + 1);
      var li = document.createElement('li');
      var a = document.createElement('a');
      a.href = '#' + h.id;
      a.textContent = h.textContent.trim();
      li.appendChild(a);
      toc.appendChild(li);
    });
  }

  /* Tab (percorso per livelli, bio) */
  $$('[role="tablist"]').forEach(function (list) {
    var tabs = $$('[role="tab"]', list);
    function select(t) {
      tabs.forEach(function (x) {
        var on = x === t;
        x.setAttribute('aria-selected', String(on));
        x.tabIndex = on ? 0 : -1;
        var p = document.getElementById(x.getAttribute('aria-controls'));
        if (p) p.hidden = !on;
      });
    }
    tabs.forEach(function (t, i) {
      t.addEventListener('click', function () { select(t); });
      t.addEventListener('keydown', function (e) {
        var d = e.key === 'ArrowRight' ? 1 : e.key === 'ArrowLeft' ? -1 : 0;
        if (!d) return;
        e.preventDefault();
        var n = tabs[(i + d + tabs.length) % tabs.length];
        select(n); n.focus();
      });
    });
    var first = tabs.filter(function (t) { return t.getAttribute('aria-selected') === 'true'; })[0] || tabs[0];
    if (first) select(first);
  });

  /* Filtro libri per livello (pattern "Filtro libri") */
  $$('[data-filtro-livello]').forEach(function (bar) {
    var btns = $$('button[data-livello]', bar);
    var scope = bar.closest('.entry-content') || document;
    btns.forEach(function (b) {
      b.addEventListener('click', function () {
        var v = b.getAttribute('data-livello');
        btns.forEach(function (x) { x.setAttribute('aria-pressed', String(x === b)); });
        $$('.book', scope).forEach(function (bk) {
          bk.hidden = !(v === 'tutti' || bk.classList.contains('livello-' + v));
        });
      });
    });
  });

  /* Filtro stack per categoria */
  var catBtns = $$('[data-stack-cat]');
  catBtns.forEach(function (b) {
    b.addEventListener('click', function () {
      var v = b.getAttribute('data-stack-cat');
      catBtns.forEach(function (x) { x.setAttribute('aria-pressed', String(x === b)); });
      $$('.stack-group').forEach(function (g) {
        g.hidden = !(v === 'tutto' || g.classList.contains('grp-' + v));
      });
    });
  });

  /* Pillole di navigazione: evidenzia la pagina corrente */
  $$('nav.pills a.pill').forEach(function (a) {
    try {
      var u = new URL(a.href, location.href);
      if (u.pathname.replace(/\/+$/, '') === location.pathname.replace(/\/+$/, '')) a.setAttribute('aria-current', 'page');
    } catch (e) {}
  });

  /* Pagina Libri: filtri per tema e livello */
  $$('[data-libri]').forEach(function (root) {
    var state = { tema: 'tutti', livello: 'tutti' };
    function apply() {
      $$('.libri-tema', root).forEach(function (sec) {
        var temaOk = state.tema === 'tutti' || sec.getAttribute('data-tema') === state.tema;
        var shown = 0;
        $$('.book', sec).forEach(function (bk) {
          var ok = state.livello === 'tutti' || bk.classList.contains('livello-' + state.livello);
          bk.hidden = !ok;
          if (ok) shown++;
        });
        sec.hidden = !temaOk;
        var empty = $('.libri-vuoto', sec);
        if (empty) empty.hidden = shown > 0;
      });
      var art = $('.libri-articoli', root);
      if (art) art.hidden = state.tema !== 'tutti';
    }
    ['tema', 'livello'].forEach(function (k) {
      var btns = $$('[data-libri-' + k + ']', root);
      btns.forEach(function (b) {
        b.addEventListener('click', function () {
          state[k] = b.getAttribute('data-libri-' + k);
          btns.forEach(function (x) { x.setAttribute('aria-pressed', String(x === b)); });
          apply();
        });
      });
    });
    /* /libri/#libri-growth-hacking apre direttamente quel tema */
    var h = location.hash.replace('#libri-', '');
    var pre = h && $('[data-libri-tema="' + h + '"]', root);
    if (pre) pre.click();
  });

  /* Copertine che non si caricano: al loro posto il titolo del libro */
  $$('.libri-mini-cover img').forEach(function (img) {
    function hide() { img.remove(); }
    if (img.complete && !img.naturalWidth) hide();
    else img.addEventListener('error', hide, { once: true });
  });
  $$('.book .cover img').forEach(function (img) {
    function fallback() {
      var p = document.createElement('p');
      p.textContent = (img.getAttribute('alt') || '').replace(/^Copertina di /, '');
      img.replaceWith(p);
    }
    if (img.complete && !img.naturalWidth) fallback();
    else img.addEventListener('error', fallback, { once: true });
  });

  /* Progetti web: filtro per categoria */
  $$('[data-progetti]').forEach(function (root) {
    var btns = $$('button[data-cat]', root);
    btns.forEach(function (b) {
      b.addEventListener('click', function () {
        var v = b.getAttribute('data-cat');
        btns.forEach(function (x) { x.setAttribute('aria-pressed', String(x === b)); });
        $$('.progetti-sez', root).forEach(function (s) { s.hidden = !(v === 'tutti' || s.getAttribute('data-cat') === v); });
      });
    });
  });

  /* Condividi: link dei social e "Copia link" */
  $$('[data-share]').forEach(function (box) {
    var url = encodeURIComponent(location.href.split('#')[0]);
    var title = encodeURIComponent(document.title);
    var nets = {
      linkedin: 'https://www.linkedin.com/sharing/share-offsite/?url=' + url,
      x: 'https://x.com/intent/post?url=' + url + '&text=' + title,
      whatsapp: 'https://wa.me/?text=' + title + '%20' + url,
      email: 'mailto:?subject=' + title + '&body=' + url
    };
    $$('[data-share-net]', box).forEach(function (a) { a.href = nets[a.getAttribute('data-share-net')] || '#'; });
    var copy = $('[data-share-copy]', box);
    if (copy) copy.addEventListener('click', function () {
      var label = copy.textContent;
      var done = function (ok) { copy.textContent = ok ? 'Link copiato' : 'Copia dalla barra'; setTimeout(function () { copy.textContent = label; }, 2200); };
      if (navigator.clipboard && navigator.clipboard.writeText) navigator.clipboard.writeText(decodeURIComponent(url)).then(function () { done(true); }, function () { done(false); });
      else done(false);
    });
  });

  /* Pulsanti servizio → modulo contatti */
  $$('.service .wp-block-button__link[href^="#contatto"]').forEach(function (a) {
    a.addEventListener('click', function () {
      var sel = document.getElementById('c-tipo');
      var svc = a.closest('.service');
      if (sel && svc && svc.dataset.servizio) sel.value = svc.dataset.servizio;
      if (!svc) return;
      var cls = Array.prototype.slice.call(svc.classList).filter(function (c) { return c.indexOf('svc-') === 0; })[0];
      if (sel && cls) sel.value = { 'svc-consulenza': 'Consulenza', 'svc-workshop': 'Workshop', 'svc-speaking': 'Speaking' }[cls] || sel.value;
    });
  });

  /* Copia email / bio */
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-copy], [data-copy-bio]');
    if (!b) return;
    var text;
    if (b.hasAttribute('data-copy-bio')) {
      var open = $$('.bio-box').filter(function (p) { return !p.hidden; })[0];
      text = open ? open.textContent.trim() : '';
    } else {
      text = b.getAttribute('data-copy');
    }
    var label = b.textContent;
    function done(ok) {
      b.textContent = ok ? 'Copiato' : 'Seleziona e copia';
      setTimeout(function () { b.textContent = label; }, 2200);
    }
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(text).then(function () { done(true); }, function () { done(false); });
    } else { done(false); }
  });

  /* Moduli: inviati al plugin "Gianni L'Abbate Core" (window.glCore). Senza plugin avvisano chi li usa. */
  var loadedAt = Date.now();
  document.addEventListener('submit', function (e) {
    var f = e.target.closest('form[data-gl-form]');
    if (!f) return;
    e.preventDefault();
    var type = f.getAttribute('data-gl-form');
    var msg = $('.form-msg', f);
    var say = function (t) { if (msg) msg.textContent = t; };
    var mail = $('input[type="email"]', f);
    if (mail && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(mail.value.trim())) {
      say('Inserisci un indirizzo email valido, ad esempio nome@azienda.it.'); mail.focus(); return;
    }
    if (type === 'contatto') {
      var nome = f.querySelector('[name="nome"]'), testo = f.querySelector('[name="messaggio"]'), ok = f.querySelector('[name="privacy"]');
      if (nome && !nome.value.trim()) { say('Scrivi il tuo nome.'); nome.focus(); return; }
      if (testo && testo.value.trim().length < 10) { say('Scrivi qualche riga sul tuo progetto.'); testo.focus(); return; }
      if (ok && !ok.checked) { say('Per inviare la richiesta serve il consenso sulla privacy.'); ok.focus(); return; }
    }
    if (!window.glCore || !window.glCore.rest) {
      say('Il modulo non è ancora attivo. Scrivimi a me@giannilabbate.com.'); return;
    }
    var data = {};
    Array.prototype.forEach.call(f.elements, function (el) {
      if (!el.name) return;
      data[el.name] = el.type === 'checkbox' ? (el.checked ? '1' : '') : el.value;
    });
    data.elapsed = Date.now() - loadedAt;
    data.page = window.location.href;
    f.setAttribute('aria-busy', 'true');
    say('Invio in corso…');
    fetch(window.glCore.rest + type, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(data)
    }).then(function (r) {
      return r.json().catch(function () { return {}; }).then(function (j) { return { ok: r.ok, j: j }; });
    }).then(function (res) {
      say(res.j && res.j.message ? res.j.message : (res.ok ? 'Fatto.' : 'Qualcosa non ha funzionato. Riprova o scrivimi a me@giannilabbate.com.'));
      if (res.ok) f.reset();
    }).catch(function () {
      say('Connessione non riuscita. Riprova tra poco o scrivimi a me@giannilabbate.com.');
    }).then(function () { f.removeAttribute('aria-busy'); });
  });

  /* Avatar dinamico: espressioni a rotazione, occhi che seguono il puntatore, stupore al tocco,
     modalità nerd al passaggio (codice negli occhiali, rete neurale, snippet), easter egg Konami */
  (function () {
    var avatars = Array.prototype.slice.call(document.querySelectorAll('[data-avatar]'));
    if (!avatars.length) return;
    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var MOODS = ['smile', 'laugh', 'stars', 'wink'];
    var SETS = [
      ['git push --growth', 'ai.ask("e se provassimo?")', 'if (ctr < 0.02) testaVariante();', '{ "ia": "usata bene" }'],
      ['npm run esperimento', 'prompt: "rendilo più chiaro"', 'while (true) { misura(); impara(); }', 'ROAS = ricavi / spesa'],
      ['SELECT lead FROM funnel;', 'model.generate(idea)', 'const metodo = dati + creatività;', '<content design="umano" />'],
      ['sudo make coffee', 'embedding("growth hacking")', 'utm_source=curiosità', '200 OK · idea approvata']
    ];
    var TERM = ['sto pensando…', 'training sul tuo funnel…', 'A/B test in corso…', 'tokens: ∞ · caffè: 2', 'deploy idea → prod'];
    var MATRIX = ['wake up, Neo…', 'segui il coniglio bianco', 'non c\'è nessun cucchiaio', 'modalità matrix: on'];

    avatars.forEach(function (av) {
      var irises = Array.prototype.slice.call(av.querySelectorAll('.av-iris'));
      var svg = av.querySelector('.av-svg');
      var btn = av.querySelector('.av-btn');
      var chips = Array.prototype.slice.call(av.querySelectorAll('.av-chip:not(.av-term)'));
      var term = av.querySelector('.av-term');
      var termText = term ? term.querySelector('i') : null;
      var i = 0, set = 0, nerd = false, timers = [], offTimer = null, taps = [];

      function setMood(m) {
        av.className = av.className.replace(/\bmood-[a-z]+\b/g, '').replace(/\s+/g, ' ').trim() + ' mood-' + m;
      }
      function next() { if (nerd) return; i = (i + 1) % MOODS.length; setMood(MOODS[i]); }
      setMood(MOODS[0]);

      function later(fn, ms) { timers.push(setTimeout(fn, ms)); }
      function clearTimers() { timers.forEach(clearTimeout); timers = []; }
      function type(el, text, delay) {
        el.textContent = '';
        later(function () { el.classList.add('on'); }, delay);
        if (reduce) { later(function () { el.textContent = text; }, delay); return delay; }
        for (var k = 1; k <= text.length; k++) {
          (function (n) { later(function () { el.textContent = text.slice(0, n); }, delay + 60 + n * 28); })(k);
        }
        return delay + 60 + text.length * 28;
      }
      function cycleTerm(lines, start) {
        if (!termText) return;
        term.classList.add('on');
        var t = start;
        lines.forEach(function (line) {
          t = type(termText, line, t) + 900;
        });
        if (!reduce) later(function () { if (nerd) cycleTerm(lines, 0); }, t);
      }
      function nerdOn() {
        if (nerd) return;
        nerd = true; clearTimers();
        av.classList.add('is-nerd');
        setMood('smile');
        var lines = SETS[set % SETS.length]; set++;
        var d = 0;
        chips.forEach(function (c, n) { d = type(c, lines[n] || '', n * 260); });
        var matrix = av.classList.contains('is-matrix');
        later(function () { cycleTerm(matrix ? MATRIX : TERM, 0); }, reduce ? 0 : 500);
      }
      function nerdOff() {
        if (!nerd) return;
        nerd = false; clearTimers();
        av.classList.remove('is-nerd');
        chips.concat(term ? [term] : []).forEach(function (c) { c.classList.remove('on'); });
      }
      function reshuffle() { nerdOff(); nerdOn(); }

      var lastType = 'mouse';
      av.addEventListener('pointerdown', function (e) { lastType = e.pointerType || 'mouse'; });
      av.addEventListener('pointerenter', function (e) { if (e.pointerType === 'mouse') nerdOn(); });
      av.addEventListener('pointerleave', function (e) { if (e.pointerType === 'mouse') nerdOff(); });
      btn.addEventListener('focus', function () { if (btn.matches(':focus-visible')) nerdOn(); });
      btn.addEventListener('blur', nerdOff);

      if (!reduce) {
        window.addEventListener('pointermove', function (e) {
          var r = svg.getBoundingClientRect();
          if (!r.width) return;
          var cx = r.left + r.width * 0.5, cy = r.top + r.height * 0.5;
          var dx = e.clientX - cx, dy = e.clientY - cy;
          var d = Math.sqrt(dx * dx + dy * dy) || 1;
          var k = Math.min(1, d / 320) * 5;
          var t = 'translate(' + (dx / d * k).toFixed(1) + 'px,' + (dy / d * k * 0.6).toFixed(1) + 'px)';
          irises.forEach(function (g) { g.style.transform = t; });
        }, { passive: true });
      }

      btn.addEventListener('click', function () {
        /* 5 tocchi in 2 secondi = modalità matrix */
        var now = Date.now();
        taps = taps.filter(function (x) { return now - x < 2000; }); taps.push(now);
        if (taps.length >= 5) { taps = []; toggleMatrix(); return; }
        av.classList.remove('is-wave'); void av.offsetWidth; av.classList.add('is-wave');
        if (nerd) { reshuffle(); return; }
        setMood('wow');
        setTimeout(next, 900);
        /* su touch il tocco accende la modalità nerd per qualche secondo */
        if (lastType !== 'mouse') {
          nerdOn();
          clearTimeout(offTimer); offTimer = setTimeout(nerdOff, 7000);
        }
      });

      function toggleMatrix() {
        av.classList.toggle('is-matrix');
        nerdOff(); nerdOn();
        clearTimeout(offTimer); offTimer = setTimeout(nerdOff, 9000);
      }
      av.glMatrix = toggleMatrix;

      if (!reduce) {
        var timer = null;
        var start = function () { if (!timer) timer = setInterval(next, 3000); };
        var stop = function () { clearInterval(timer); timer = null; };
        if ('IntersectionObserver' in window) {
          new IntersectionObserver(function (en) { if (en[0].isIntersecting) { start(); } else { stop(); } }).observe(av);
        } else { start(); }
      }
    });

    /* Codice Konami: ↑ ↑ ↓ ↓ ← → ← → B A */
    var KONAMI = ['ArrowUp', 'ArrowUp', 'ArrowDown', 'ArrowDown', 'ArrowLeft', 'ArrowRight', 'ArrowLeft', 'ArrowRight', 'b', 'a'];
    var pos = 0;
    document.addEventListener('keydown', function (e) {
      var k = e.key.length === 1 ? e.key.toLowerCase() : e.key;
      pos = k === KONAMI[pos] ? pos + 1 : (k === KONAMI[0] ? 1 : 0);
      if (pos === KONAMI.length) { pos = 0; avatars.forEach(function (av) { if (av.glMatrix) av.glMatrix(); }); }
    });
  })();

})();
