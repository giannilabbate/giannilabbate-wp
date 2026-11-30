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
