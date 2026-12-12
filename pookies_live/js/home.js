// home page stuff:
// 1. the video card: tilts with the mouse, tap to pause, hold to speed up, pauses when off screen
// 2. the mini cookie box: lid opens when you scroll to it, change size, swap cookies, shuffle
// without js the video just plays and the box shows its cookies
(function () {
  'use strict';
  var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var finePointer = window.matchMedia && window.matchMedia('(hover: hover) and (pointer: fine)').matches;

  /* tilt that follows the mouse (sets --mx / --my) */
  function tilt(area, target, activeEl) {
    if (reduceMotion || !finePointer || !area) return;
    var raf = 0;
    area.addEventListener('pointermove', function (e) {
      var r = area.getBoundingClientRect();
      var x = (e.clientX - r.left) / r.width - 0.5, y = (e.clientY - r.top) / r.height - 0.5;
      cancelAnimationFrame(raf);
      raf = requestAnimationFrame(function () {
        target.style.setProperty('--mx', x.toFixed(3));
        target.style.setProperty('--my', y.toFixed(3));
      });
      (activeEl || target).classList.add('is-active');
    });
    area.addEventListener('pointerleave', function () {
      cancelAnimationFrame(raf);
      target.style.setProperty('--mx', 0);
      target.style.setProperty('--my', 0);
      (activeEl || target).classList.remove('is-active');
    });
  }

  /* ---------- 1. hero reel ---------- */
  var stage = document.querySelector('[data-hero-stage]');
  if (stage) {
    tilt(stage, stage);

    var video = stage.querySelector('[data-hero-video]');
    var toggle = stage.querySelector('[data-reel-toggle]');
    var speed = stage.querySelector('[data-reel-speed]');
    if (video) {
      var userPaused = reduceMotion; // starts paused if they've turned animations off
      var setState = function () {
        var paused = video.paused;
        if (toggle) { toggle.setAttribute('aria-pressed', paused ? 'true' : 'false'); toggle.setAttribute('aria-label', paused ? 'Play video' : 'Pause video'); }
      };
      var play = function () { var p = video.play(); if (p && p.catch) p.catch(function () {}); };
      if (reduceMotion) { video.removeAttribute('autoplay'); video.pause(); }
      video.addEventListener('play', setState);
      video.addEventListener('pause', setState);
      setState();

      var flip = function () { userPaused = !video.paused; if (video.paused) play(); else video.pause(); };
      if (toggle) toggle.addEventListener('click', function (e) { e.stopPropagation(); flip(); });
      video.addEventListener('click', flip);

      // hold to speed up the bake (mouse, touch or holding space / enter)
      if (speed) {
        var fast = function (on) {
          video.playbackRate = on ? 3 : 1;
          speed.setAttribute('aria-pressed', on ? 'true' : 'false');
          if (on) speed.classList.add('was-used'); // stop the pulsing hint once they've found it
          var lbl = speed.querySelector('[data-reel-speed-label]'); if (lbl) lbl.textContent = on ? 'Baking 3× faster' : 'Hold to bake faster';
          if (on && video.paused) { userPaused = false; play(); }
        };
        speed.addEventListener('pointerdown', function (e) { e.stopPropagation(); speed.setPointerCapture && speed.setPointerCapture(e.pointerId); fast(true); });
        ['pointerup', 'pointercancel', 'lostpointercapture'].forEach(function (t) { speed.addEventListener(t, function () { fast(false); }); });
        speed.addEventListener('keydown', function (e) { if ((e.key === ' ' || e.key === 'Enter') && !e.repeat) { e.preventDefault(); fast(true); } });
        speed.addEventListener('keyup', function (e) { if (e.key === ' ' || e.key === 'Enter') fast(false); });
        speed.addEventListener('click', function (e) { e.stopPropagation(); });
      }

      // only play when it's on screen (saves battery)
      if ('IntersectionObserver' in window) {
        new IntersectionObserver(function (entries) {
          entries.forEach(function (en) {
            if (en.isIntersecting) { if (!userPaused) play(); } else if (!video.paused) { video.pause(); }
          });
        }, { threshold: 0.15 }).observe(video);
      }
    }
  }

  /* ---------- 2. mini cookie lab box ---------- */
  var lab = document.querySelector('[data-mini-lab]');
  if (!lab) return;
  var wrap = lab.querySelector('.mini-box-wrap');
  var box = lab.querySelector('[data-mini-box]');
  var lid = lab.querySelector('.mini-lid');
  var caption = lab.querySelector('[data-mini-caption]');
  var defaultCaption = caption ? caption.innerHTML : '';
  var cookies = Array.prototype.slice.call(box.querySelectorAll('.mini-cookie'));
  var selected = null;
  tilt(wrap, wrap);

  function say(html) { if (caption) caption.innerHTML = html; }
  function esc(s) { return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function describe(c) { return '<strong>' + esc(c.dataset.name) + '</strong> &middot; ' + esc(c.dataset.price); }
  function visible() { return cookies.filter(function (c) { return !c.hidden; }); }

  function open() {
    if (wrap.classList.contains('is-open')) return;
    wrap.classList.add('is-open');
    say('Your box is open! Drag cookies to swap them, or pick a size above.');
  }
  function close() {
    if (!wrap.classList.contains('is-open') || dragging) return;
    clearSelection();
    wrap.classList.remove('is-open');
    say(defaultCaption);
  }
  lid.addEventListener('click', open);
  if ('IntersectionObserver' in window && !reduceMotion) {
    // lid opens when the box comes on screen and closes when it leaves, so it plays every time
    var openTimer = null;
    new IntersectionObserver(function (entries) {
      var en = entries[0];
      clearTimeout(openTimer);
      if (en.intersectionRatio >= 0.6) { openTimer = setTimeout(open, 500); }
      else if (!en.isIntersecting) { close(); }
    }, { threshold: [0, 0.6] }).observe(wrap);
  } else { open(); }

  // swap two cookies (swaps what's inside so the grid doesn't jump)
  function swap(a, b) {
    if (!a || !b || a === b) return;
    var ia = a.querySelector('img'), ib = b.querySelector('img');
    var src = ia.src; ia.src = ib.src; ib.src = src;
    ['name', 'price'].forEach(function (k) { var t = a.dataset[k]; a.dataset[k] = b.dataset[k]; b.dataset[k] = t; });
    [a, b].forEach(function (c, i) {
      c.setAttribute('aria-label', c.dataset.name + ', slot ' + (cookies.indexOf(c) + 1) + '. Select, then select another cookie to swap.');
      c.classList.remove('is-swapped'); void c.offsetWidth; c.classList.add('is-swapped');
    });
    say('Swapped! ' + describe(b) + ' ⇄ ' + describe(a));
  }
  function clearSelection() { if (selected) selected.classList.remove('is-selected'); selected = null; }

  cookies.forEach(function (c) {
    c.addEventListener('mouseenter', function () { if (!selected && !dragging) say(describe(c)); });
    c.addEventListener('focus', function () { if (!selected) say(describe(c)); });
    c.addEventListener('mouseleave', function () { if (!selected && !dragging) say(defaultCaption); });
    // tap one then another to swap them
    c.addEventListener('click', function () {
      if (suppressClick) { suppressClick = false; return; }
      open();
      if (!selected) { selected = c; c.classList.add('is-selected'); say(describe(c) + ' selected &ndash; now pick a cookie to swap with.'); }
      else if (selected === c) { clearSelection(); say(describe(c)); }
      else { var s = selected; clearSelection(); swap(s, c); }
    });
  });

  // drag and drop (mouse + touch)
  var dragging = null, startX = 0, startY = 0, moved = false, suppressClick = false, over = null;
  box.addEventListener('pointerdown', function (e) {
    var c = e.target.closest('.mini-cookie');
    if (!c || e.button > 0) return;
    dragging = c; moved = false; startX = e.clientX; startY = e.clientY;
    c.setPointerCapture && c.setPointerCapture(e.pointerId);
  });
  box.addEventListener('pointermove', function (e) {
    if (!dragging) return;
    var dx = e.clientX - startX, dy = e.clientY - startY;
    if (!moved && Math.abs(dx) + Math.abs(dy) < 6) return;
    if (!moved) { moved = true; clearSelection(); dragging.classList.add('is-dragging'); open(); }
    dragging.style.transform = 'translate(' + dx + 'px,' + dy + 'px) scale(1.1) rotate(' + (dx / 8) + 'deg)';
    var hit = document.elementsFromPoint ? document.elementsFromPoint(e.clientX, e.clientY) : [];
    var target = null;
    for (var i = 0; i < hit.length; i++) { if (hit[i] !== dragging && hit[i].classList && hit[i].classList.contains('mini-cookie')) { target = hit[i]; break; } }
    if (over !== target) { if (over) over.classList.remove('is-target'); over = target; if (over) { over.classList.add('is-target'); say('Drop to swap with ' + describe(over)); } }
  });
  function endDrag() {
    if (!dragging) return;
    var c = dragging; dragging = null;
    c.classList.remove('is-dragging'); c.style.transform = '';
    if (moved) { suppressClick = true; setTimeout(function () { suppressClick = false; }, 0); if (over) swap(c, over); else say(describe(c)); }
    if (over) over.classList.remove('is-target'); over = null;
  }
  box.addEventListener('pointerup', endDrag);
  box.addEventListener('pointercancel', endDrag);
  box.addEventListener('lostpointercapture', endDrag);

  // box size: 4 / 6 / 9
  lab.querySelectorAll('[data-size]').forEach(function (btn) {
    if (btn === box) return;
    btn.addEventListener('click', function () {
      var n = parseInt(btn.dataset.size, 10);
      lab.querySelectorAll('.mini-size').forEach(function (b) { var on = b === btn; b.classList.toggle('is-active', on); b.setAttribute('aria-pressed', on ? 'true' : 'false'); });
      box.dataset.size = n; clearSelection(); open();
      cookies.forEach(function (c, i) {
        var show = i < n;
        if (show && c.hidden) { c.style.animationDelay = ((i - 3) * 60) + 'ms'; c.style.animation = 'none'; void c.offsetWidth; c.style.animation = ''; }
        c.hidden = !show;
      });
      say('A box of <strong>' + n + '</strong> &ndash; build yours for real in The Cookie Lab.');
    });
  });

  // shuffle
  var shuffleBtn = lab.querySelector('[data-mini-shuffle]');
  if (shuffleBtn) shuffleBtn.addEventListener('click', function () {
    open(); clearSelection();
    var v = visible();
    for (var i = v.length - 1; i > 0; i--) { var j = Math.floor(Math.random() * (i + 1)); if (i !== j) swap(v[i], v[j]); }
    say('Shuffled! Every box is a little different.');
  });
})();

// mini flavour quiz on the home page: pick a mood, see the best cookie for it
(function () {
  'use strict';
  var quiz = document.querySelector('[data-ff-quiz]');
  if (!quiz) return;
  var moods = quiz.querySelectorAll('.ff-mood');
  var empty = quiz.querySelector('[data-ff-empty]');
  var another = quiz.querySelector('[data-ff-another]');
  var full = quiz.querySelector('[data-ff-full]');
  var current = null, index = 0;

  function cards(mood) { return quiz.querySelectorAll('.ff-match[data-mood="' + mood + '"]'); }
  function show(mood, i) {
    quiz.querySelectorAll('.ff-match').forEach(function (c) { c.hidden = true; c.classList.remove('is-in'); });
    var list = cards(mood); if (!list.length) { empty.hidden = false; return; }
    index = i % list.length;
    var card = list[index]; card.hidden = false; void card.offsetWidth; card.classList.add('is-in');
    another.hidden = list.length < 2;
    full.href = full.dataset.base + (full.dataset.base.indexOf('?') > -1 ? '&' : '?') + 'flavour=' + encodeURIComponent(mood);
  }
  moods.forEach(function (b) {
    b.addEventListener('click', function () {
      moods.forEach(function (o) { o.setAttribute('aria-pressed', o === b ? 'true' : 'false'); });
      current = b.dataset.mood; show(current, 0);
    });
  });
  another.addEventListener('click', function () { if (current) show(current, index + 1); });
})();
