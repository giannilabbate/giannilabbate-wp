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
