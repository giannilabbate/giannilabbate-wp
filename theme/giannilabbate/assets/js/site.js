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
    $$('.entry-content > h2, .entry-content .book h2').forEach(function (h, i) {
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

  /* Avatar dinamico: espressioni a rotazione, occhi che seguono il puntatore, stupore al tocco */
  (function () {
    var avatars = Array.prototype.slice.call(document.querySelectorAll('[data-avatar]'));
    if (!avatars.length) return;
    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var MOODS = ['smile', 'laugh', 'stars', 'wink'];
    avatars.forEach(function (av) {
      var irises = Array.prototype.slice.call(av.querySelectorAll('.av-iris'));
      var svg = av.querySelector('.av-svg');
      var i = 0;
      function setMood(m) {
        av.className = av.className.replace(/\bmood-[a-z]+\b/g, '').trim() + ' mood-' + m;
      }
      function next() { i = (i + 1) % MOODS.length; setMood(MOODS[i]); }
      setMood(MOODS[0]);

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

      av.querySelector('.av-btn').addEventListener('click', function () {
        av.classList.remove('is-wave'); void av.offsetWidth; av.classList.add('is-wave');
        setMood('wow');
        setTimeout(next, 900);
      });

      if (!reduce) {
        var timer = null;
        var start = function () { if (!timer) timer = setInterval(next, 3000); };
        var stop = function () { clearInterval(timer); timer = null; };
        if ('IntersectionObserver' in window) {
          new IntersectionObserver(function (en) { if (en[0].isIntersecting) { start(); } else { stop(); } }).observe(av);
        } else { start(); }
      }
    });
  })();

})();
