// the cookie lab: build your box, drag & drop or tap to place, live price
// this only suggests the box, the server checks everything again
(function () {
  var dataEl = document.getElementById('lab-data');
  if (!dataEl) return;
  var D = JSON.parse(dataEl.textContent);
  var sizeById = {}, prodById = {};
  D.sizes.forEach(function (s) { sizeById[s.id] = s; });
  D.products.forEach(function (p) { prodById[p.id] = p; });
  var COLS = { 4: 2, 6: 3, 9: 3, 12: 4 };                         // how many columns each normal box size gets
  // other sizes: pick 2-6 columns so the rows come out even
  function bestCols(n) {
    var best = Math.min(6, Math.ceil(Math.sqrt(n))), score = Infinity;
    for (var c = 2; c <= 6; c++) {
      var rows = Math.ceil(n / c), gap = rows * c - n, sc = gap * 10 + Math.abs(c - Math.sqrt(n) * 1.2);   // real boxes are a little wider than tall
      if (sc < score) { score = sc; best = c; }
    }
    return best;
  }

  // grabbing all the bits of the page we touch
  var el = {
    grid: document.getElementById('box-grid'), box: document.getElementById('lab-box'),
    size: document.getElementById('st-size'), sel: document.getElementById('st-selected'), left: document.getElementById('st-left'), total: document.getElementById('st-total'),
    bar: document.getElementById('lab-bar'), status: document.getElementById('lab-status'), breakdown: document.getElementById('price-breakdown'),
    comp: document.getElementById('composition'), sug: document.getElementById('suggestions'), chips: document.getElementById('suggest-chips'),
    add: document.getElementById('lab-add'), clear: document.getElementById('lab-clear'), done: document.getElementById('lab-done'), again: document.getElementById('lab-again'),
    list: document.getElementById('flavour-list'), hint: document.getElementById('lab-hint'),
    mbText: document.getElementById('mb-text'), mbGo: document.getElementById('mb-go'), stage: document.getElementById('box-stage')
  };
  // slots = what's in each spot (null = empty), armed = cookie picked on tap waiting for a spot
  var state = { sizeId: D.sizes[0].id, slots: [], armed: null, busy: false, added: false };
  var events = [], flushTimer = null, lastTotal = 0;
  var money = function (n) { return D.currency + ' ' + Number(n).toFixed(2); };

  // allergies: ticked ones never go in through surprise me, and adding one by hand asks first
  var AKEY = 'pookies-lab-avoid', avoid = {}, fromProfile = false;
  try { var saved = JSON.parse(localStorage.getItem(AKEY) || 'null'); } catch (e) { saved = null; }
  (saved || D.avoidFromProfile || []).forEach(function (k) { avoid[k] = true; });
  if (!saved && (D.avoidFromProfile || []).length) fromProfile = true;
  function avoiding() { return Object.keys(avoid).filter(function (k) { return avoid[k]; }); }
  function hits(pid) {                                            // which ticked allergens this cookie has ([] = fine)
    var p = prodById[pid], on = avoiding();
    if (!on.length || !p) return [];
    if (!p.allergens) return [];                                  // no allergens listed = nothing to flag
    return on.filter(function (k) { return p.allergens.indexOf(k) !== -1; });
  }
  function joinWords(a, conj) { return a.length < 2 ? a.join('') : a.slice(0, -1).join(', ') + ' ' + (conj || 'and') + ' ' + a[a.length - 1]; }
  function hitText(h) { return 'contains ' + joinWords(h.map(function (k) { return D.allergenNames[k]; })); }
  function saveAvoid() { try { localStorage.setItem(AKEY, JSON.stringify(avoiding())); } catch (e) {} }
  var cap = function () { return sizeById[state.sizeId].qty; };

  // tracking what they pick (for analytics), sent in batches so we're not spamming the server
  function track(type, productId) {
    events.push({ type: type, product_id: productId || null, size_id: state.sizeId });
    clearTimeout(flushTimer); flushTimer = setTimeout(flush, 2500);
  }
  // beacon is for when they leave the page so the last events still get sent
  function flush(useBeacon) {
    if (!events.length) return;
    var fd = new FormData(); fd.append('csrf_token', window.POOKIES_LAB_CSRF); fd.append('events', JSON.stringify(events)); events = [];
    if (useBeacon && navigator.sendBeacon) { navigator.sendBeacon(D.eventUrl, fd); return; }
    fetch(D.eventUrl, { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' }, keepalive: true }).catch(function () {});
  }
  window.addEventListener('pagehide', function () { flush(true); });

  // changing box size keeps whatever fits in the new one
  function resize(newSizeId) {
    var old = state.slots.slice();
    state.sizeId = newSizeId;
    state.slots = [];
    for (var i = 0; i < cap(); i++) state.slots.push(old[i] || null);
    state.added = false; el.done.hidden = true;
    track('box_size_selected');
  }
  function countOf(pid) { return state.slots.filter(function (s) { return s === pid; }).length; }
  // stops them adding more of a cookie than we have in stock
  function canAdd(pid, replacingIndex) {
    var p = prodById[pid]; if (!p || p.max <= 0) return false;
    var c = countOf(pid) - (replacingIndex != null && state.slots[replacingIndex] === pid ? 1 : 0);
    return c < p.max;
  }
  function firstEmpty() { return state.slots.indexOf(null); }
  function filled() { return state.slots.filter(Boolean).length; }

  // puts a cookie in a spot (or the next empty one if no index)
  function place(pid, index, sure) {
    var h = hits(pid);
    if (h.length && !sure) {                                      // they said they're allergic: double check before it goes in
      var go = function () { place(pid, index, true); };
      if (window.PookiesConfirm) { window.PookiesConfirm(prodById[pid].name + ' ' + hitText(h) + ', which you said you\'re avoiding. Add it anyway?', go, 'Add anyway'); } else { go(); }
      return;
    }
    if (state.added) { state.added = false; el.done.hidden = true; }
    if (index == null) index = firstEmpty();
    if (index < 0) { PookiesUI.toast('Your box is full. Remove a cookie or drop onto one to swap it.', 'info'); return; }
    if (!canAdd(pid, index)) { PookiesUI.toast('That is all we have of ' + prodById[pid].name + ' right now.', 'error'); return; }
    var prev = state.slots[index];
    state.slots[index] = pid;
    if (prev && prev !== pid) { track('flavour_changed', pid); } else if (!prev) { track('flavour_added', pid); }
    render(index, 'in');
  }
  function removeAt(index) {
    var pid = state.slots[index]; if (!pid) return;
    var node = el.grid.children[index]; if (node) node.classList.add('pop-out');
    track('flavour_removed', pid);
    setTimeout(function () { state.slots[index] = null; render(); }, 220);   // wait for the pop out animation first
  }
  function swap(a, b) {
    if (a === b) return;
    var t = state.slots[a]; state.slots[a] = state.slots[b]; state.slots[b] = t;
    render(b, 'in');
  }

  // redraws the whole box + stats every time something changes
  function render(changedIndex, anim) {
    var n = cap(), cols = COLS[n] || bestCols(n);
    el.grid.style.setProperty('--cols', cols); el.box.dataset.cols = cols;
    el.grid.innerHTML = '';
    state.slots.forEach(function (pid, i) {
      var b = document.createElement('div');
      b.className = 'slot' + (pid ? ' filled' : ' can-drop'); b.dataset.index = i; b.tabIndex = 0;
      b.setAttribute('role', 'button');
      if (pid) {
        var p = prodById[pid];
        b.draggable = true; b.setAttribute('aria-label', 'Position ' + (i + 1) + ': ' + p.name + '. Press Delete to remove.');
        b.innerHTML = '<img src="' + p.img + '" alt="' + escapeHtml(p.name) + '" draggable="false"><span class="slot-label">' + escapeHtml(p.name) + '</span>';
        var x = document.createElement('button'); x.type = 'button'; x.className = 'slot-remove'; x.setAttribute('aria-label', 'Remove ' + p.name); x.innerHTML = '&times;';
        x.addEventListener('click', function (ev) { ev.stopPropagation(); removeAt(i); }); b.appendChild(x);
        var img = b.querySelector('img'); img.addEventListener('error', function () { img.src = (window.POOKIES ? window.POOKIES.baseUrl : '') + '/images/cookie-placeholder.svg'; }, { once: true });
        if (changedIndex === i && anim === 'in') b.classList.add('pop-in');
        var bh = hits(pid);
        if (bh.length) { b.classList.add('is-allergen'); b.title = p.name + ' ' + hitText(bh); }
      } else {
        b.setAttribute('aria-label', 'Empty position ' + (i + 1)); b.textContent = i + 1;
      }
      el.grid.appendChild(b);
    });
    // stats
    var f = filled(), left = n - f, size = sizeById[state.sizeId];
    var sur = state.slots.reduce(function (s, pid) { return s + (pid ? prodById[pid].surcharge : 0); }, 0);
    var total = size.price + sur;                                   // what the full box costs
    // price goes up as cookies go in (each one adds its share of the box price + any extra)
    var each = size.price / n;
    var running = f === n ? total : Math.round((each * f + sur) * 100) / 100;
    el.size.textContent = n + ' cookies'; el.sel.textContent = f; el.left.textContent = left;
    var tl = el.total.previousElementSibling; if (tl) tl.textContent = left === 0 ? 'Total' : 'Price so far';
    if (running !== lastTotal) {
      tweenMoney(el.total, lastTotal, running);
      el.total.classList.remove('bump'); void el.total.offsetWidth; el.total.classList.add('bump');
      if (running > lastTotal && f > 0) floatDelta(running - lastTotal);
      lastTotal = running;
    }
    el.bar.style.width = (f / n * 100) + '%';
    el.breakdown.innerHTML = '<span>' + money(each) + ' per cookie &middot; full ' + n + '-box ' + money(size.price) + '</span>' + (sur > 0 ? '<span>Premium flavours: +' + money(sur) + '</span>' : '')
      + (left > 0 ? '<span class="pb-full">Full box total: <b>' + money(total) + '</b></span>' : '');
    el.status.textContent = left === 0 ? 'Your box is full. Happy with it?' : (f === 0 ? 'Your box is empty. Add ' + left + ' cookies.' : left + ' more space' + (left === 1 ? '' : 's') + ' to fill.');
    var wasFull = el.box.classList.contains('is-full-flag');
    el.box.classList.toggle('is-full-flag', left === 0);
    if (left === 0 && !wasFull) { el.box.classList.remove('is-full'); void el.box.offsetWidth; el.box.classList.add('is-full'); }
    el.add.disabled = left !== 0 || state.busy || state.added;
    el.add.textContent = state.busy ? 'Adding...' : (left === 0 ? (state.added ? 'Added to cart' : 'Add box to cart - ' + money(total)) : 'Fill your box to add it to the cart');
    // composition
    var counts = {}; state.slots.forEach(function (pid) { if (pid) counts[pid] = (counts[pid] || 0) + 1; });
    el.comp.innerHTML = Object.keys(counts).map(function (pid) { return '<span class="chip">' + counts[pid] + ' &times; ' + escapeHtml(prodById[pid].name) + '</span>'; }).join('');
    // flavour list counters
    allergyUi();
    el.list.querySelectorAll('.flavour-card').forEach(function (card) {
      var pid = +card.dataset.id, c = counts[pid] || 0, badge = card.querySelector('[data-count]');
      var h = hits(pid), warn = card.querySelector('[data-warn]');
      card.classList.toggle('is-allergen', h.length > 0);
      if (warn) { warn.hidden = !h.length; warn.textContent = h.length ? '\u26A0 Contains ' + joinWords(h.map(function (k) { return D.allergenNames[k]; })) : ''; }
      badge.hidden = !c; badge.textContent = c; card.classList.toggle('is-maxed', !canAdd(pid) || left === 0);
      card.classList.toggle('is-armed', state.armed === pid);
    });
    document.querySelectorAll('.size-btn').forEach(function (b) { b.setAttribute('aria-checked', +b.dataset.size === state.sizeId ? 'true' : 'false'); });
    if (el.mbText) {
      el.mbText.textContent = f + ' of ' + n + ' \u00b7 ' + money(running);
      el.mbGo.textContent = left === 0 && !state.added ? 'Add to cart' : 'View box';
    }
    suggestions(counts, left);
    if (typeof surpriseLabel === 'function') surpriseLabel();
  }
  // price counts up / down instead of jumping
  var tweenId = 0;
  function tweenMoney(node, from, to) {
    var id = ++tweenId, start = null, dur = 380;
    if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) { node.textContent = money(to); return; }
    function step(ts) {
      if (id !== tweenId) return;
      if (!start) start = ts;
      var k = Math.min(1, (ts - start) / dur), e = 1 - Math.pow(1 - k, 3);
      node.textContent = money(from + (to - from) * e);
      if (k < 1) requestAnimationFrame(step);
    }
    requestAnimationFrame(step);
    setTimeout(function () { if (id === tweenId) node.textContent = money(to); }, dur + 80);   // always land on the exact figure
  }
  // the little "+GHS 22.50" that floats up when a cookie goes in
  function floatDelta(d) {
    var host = el.total.parentNode; if (!host) return;
    var t = document.createElement('span'); t.className = 'price-float'; t.textContent = '+' + money(d);
    host.appendChild(t); setTimeout(function () { t.remove(); }, 900);
  }
  function escapeHtml(s) { var d = document.createElement('div'); d.textContent = s; return d.innerHTML; }

  // suggestions (just tries to balance the flavour families)
  function suggestions(counts, left) {
    var ids = Object.keys(counts);
    if (!ids.length || left === 0) { el.sug.hidden = true; return; }
    var fam = {}; ids.forEach(function (pid) { var f = prodById[pid].family; fam[f] = (fam[f] || 0) + counts[pid]; });
    var topFam = Object.keys(fam).sort(function (a, b) { return fam[b] - fam[a]; })[0];
    var safe = D.products.filter(function (p) { return !hits(p.id).length; });   // never suggest something they're allergic to
    var picks = safe.filter(function (p) { return p.family !== topFam && !counts[p.id] && p.max > 0; }).slice(0, 2);
    if (!picks.length) picks = safe.filter(function (p) { return !counts[p.id] && p.max > 0; }).slice(0, 2);
    el.chips.innerHTML = '';
    picks.forEach(function (p) {
      var b = document.createElement('button'); b.type = 'button'; b.textContent = '+ ' + p.name;
      b.title = 'Balances your ' + topFam + '-heavy box'; b.addEventListener('click', function () { place(p.id); });
      el.chips.appendChild(b);
    });
    el.sug.hidden = !picks.length;
  }

  // box size buttons
  document.querySelectorAll('.size-btn').forEach(function (b) {
    b.addEventListener('click', function () {
      var id = +b.dataset.size; if (id === state.sizeId) return;
      el.box.classList.add('is-switching');
      setTimeout(function () { resize(id); render(); el.box.classList.remove('is-switching'); }, 180);
    });
  });

  // tapping a card arms it, tapping the + adds it straight in
  el.list.addEventListener('click', function (e) {
    var card = e.target.closest('.flavour-card'); if (!card || card.classList.contains('is-out')) return;
    var pid = +card.dataset.id;
    if (e.target.closest('.fc-add')) { place(pid); return; }
    state.armed = state.armed === pid ? null : pid; render();
    if (state.armed) el.hint.textContent = 'Now tap an empty space in the box (or any cookie to swap it).';
  });
  el.list.addEventListener('keydown', function (e) {
    if (e.key === 'Enter' && e.target.classList.contains('flavour-card')) { place(+e.target.dataset.id); }
  });
  // only show the round cookie while dragging, not the whole card
  function cookieGhost(e, imgSrc) {
    if (!e.dataTransfer.setDragImage) return;
    var g = document.createElement('div'); g.className = 'drag-ghost';
    var im = document.createElement('img'); im.src = imgSrc; g.appendChild(im);
    document.body.appendChild(g);
    e.dataTransfer.setDragImage(g, 46, 46);
    setTimeout(function () { g.remove(); }, 0);
  }
  el.list.addEventListener('dragstart', function (e) {
    var card = e.target.closest('.flavour-card'); if (!card) return;
    e.dataTransfer.setData('text/plain', 'new:' + card.dataset.id); e.dataTransfer.effectAllowed = 'copy'; card.classList.add('is-dragging');
    cookieGhost(e, card.querySelector('img').src);
  });

  // flavour filters
  document.querySelectorAll('.ff-filter').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var f = btn.dataset.filter;
      document.querySelectorAll('.ff-filter').forEach(function (b) { var on = b === btn; b.classList.toggle('is-active', on); b.setAttribute('aria-pressed', on ? 'true' : 'false'); });
      el.list.querySelectorAll('.flavour-card').forEach(function (c) { c.hidden = f !== 'all' && (' ' + c.dataset.families + ' ').indexOf(' ' + f + ' ') === -1; });
    });
  });
  el.list.addEventListener('dragend', function (e) { var c = e.target.closest('.flavour-card'); if (c) c.classList.remove('is-dragging'); });

  // dropping an armed cookie into the spot they tapped
  el.grid.addEventListener('click', function (e) {
    var s = e.target.closest('.slot'); if (!s || e.target.closest('.slot-remove')) return;
    var i = +s.dataset.index;
    if (state.armed) { place(state.armed, i); state.armed = null; el.hint.textContent = 'Drag a cookie into the box, or tap one to add it to the next free space.'; render(); }
  });
  el.grid.addEventListener('keydown', function (e) {
    var s = e.target.closest('.slot'); if (!s) return; var i = +s.dataset.index;
    if ((e.key === 'Delete' || e.key === 'Backspace') && state.slots[i]) { e.preventDefault(); removeAt(i); }
    if ((e.key === 'Enter' || e.key === ' ') && state.armed) { e.preventDefault(); place(state.armed, i); state.armed = null; render(); }
  });
  // dragging cookies around inside the box swaps them
  el.grid.addEventListener('dragstart', function (e) {
    var s = e.target.closest('.slot.filled'); if (!s) return;
    e.dataTransfer.setData('text/plain', 'move:' + s.dataset.index); e.dataTransfer.effectAllowed = 'move'; s.classList.add('dragging');
    var si = s.querySelector('img'); if (si) cookieGhost(e, si.src);
  });
  el.grid.addEventListener('dragend', function () { el.grid.querySelectorAll('.dragging,.is-over').forEach(function (n) { n.classList.remove('dragging', 'is-over'); }); });
  el.grid.addEventListener('dragover', function (e) { var s = e.target.closest('.slot'); if (s) { e.preventDefault(); s.classList.add('is-over'); } });
  el.grid.addEventListener('dragleave', function (e) { var s = e.target.closest('.slot'); if (s) s.classList.remove('is-over'); });
  el.grid.addEventListener('drop', function (e) {
    var s = e.target.closest('.slot'); if (!s) return; e.preventDefault();
    var i = +s.dataset.index, t = (e.dataTransfer.getData('text/plain') || '').split(':');
    if (t[0] === 'new') place(+t[1], i);
    else if (t[0] === 'move') swap(+t[1], i);
  });

  // "surprise me": fills the empty spots randomly, keeps what's already there
  var surprise = document.getElementById('lab-surprise'), rolling = false;
  function surpriseLabel() {
    var l = surprise && surprise.querySelector('[data-surprise-label]');
    if (l) l.textContent = filled() === cap() ? 'Shuffle my box' : (filled() ? 'Fill the rest for me' : "Can't decide? Surprise me");
  }
  if (surprise) surprise.addEventListener('click', function () {
    if (rolling || state.busy) return;
    if (state.added) { state.added = false; el.done.hidden = true; }
    if (filled() === cap()) { state.slots = state.slots.map(function () { return null; }); render(); }   // full box: reshuffle everything
    var empty = []; state.slots.forEach(function (pid, i) { if (!pid) empty.push(i); });
    var counts = {}; state.slots.forEach(function (pid) { if (pid) counts[pid] = (counts[pid] || 0) + 1; });
    var picks = [];
    empty.forEach(function () {
      var open = D.products.filter(function (p) { return p.max > (counts[p.id] || 0) && !hits(p.id).length; });   // skips anything they're allergic to
      if (!open.length) return;
      var fresh = open.filter(function (p) { return !counts[p.id]; });     // try a new flavour before repeating one
      var pool = fresh.length ? fresh : open, p = pool[Math.floor(Math.random() * pool.length)];
      counts[p.id] = (counts[p.id] || 0) + 1; picks.push(p.id);
    });
    if (!picks.length) {
      PookiesUI.toast(avoiding().length ? 'None of the cookies we have right now are free from ' + joinWords(avoiding().map(function (k) { return D.allergenNames[k]; }), 'or') + ', so we couldn\'t pick any for you.' : 'We are out of cookies to pick from right now.', 'error');
      return;
    }
    rolling = true; surprise.classList.add('is-rolling'); surprise.disabled = true;
    picks.forEach(function (pid, k) {                                 // drops them in one by one so it looks fun
      setTimeout(function () {
        state.slots[empty[k]] = pid; track('flavour_added', pid); render(empty[k], 'in');
        if (k === picks.length - 1) {
          rolling = false; surprise.classList.remove('is-rolling'); surprise.disabled = false; surpriseLabel();
          if (picks.length < empty.length) PookiesUI.toast(avoiding().length ? 'We filled what we could with cookies that are safe for you. There aren\'t enough of them in stock to fill the rest.' : 'We filled what we could. Some flavours are running low.', 'info');
          else if (avoiding().length) PookiesUI.toast('Picked only cookies without ' + joinWords(avoiding().map(function (k) { return D.allergenNames[k]; }), 'or') + '.', 'success');
        }
      }, 110 * k);
    });
  });

  // mobile bar button: adds to cart if full, otherwise just scrolls to the box
  if (el.mbGo) el.mbGo.addEventListener('click', function () {
    if (filled() === cap() && !state.added && !state.busy) { el.add.click(); }
    else if (el.stage) { el.stage.scrollIntoView({ behavior: 'smooth', block: 'center' }); }
  });
  el.clear.addEventListener('click', function () {
    if (!filled()) return;
    var wipe = function () { state.slots = state.slots.map(function () { return null; }); state.added = false; el.done.hidden = true; render(); };
    if (window.PookiesConfirm) { window.PookiesConfirm('Clear every cookie from this box?', wipe, 'Clear box'); } else { wipe(); }
  });
  el.again.addEventListener('click', function () { state.slots = state.slots.map(function () { return null; }); state.added = false; el.done.hidden = true; render(); });

  // sends the box to the server, it checks stock + price again before adding
  el.add.addEventListener('click', function () {
    if (state.busy || filled() !== cap()) return;
    state.busy = true; render();
    var fd = new FormData();
    fd.append('csrf_token', window.POOKIES_LAB_CSRF); fd.append('box_size_id', state.sizeId); fd.append('slots', JSON.stringify(state.slots));
    flush();
    fetch(D.addUrl, { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } })
      .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
      .then(function (res) {
        state.busy = false;
        if (res.ok && res.j.ok) { state.added = true; el.done.hidden = false; PookiesUI.setCartCount(res.j.cart_count); PookiesUI.toast(res.j.message, 'success'); }
        else { PookiesUI.toast(res.j.message || 'Could not add your box.', 'error'); }
        render();
      })
      .catch(function () { state.busy = false; PookiesUI.toast('Network problem. Please try again.', 'error'); render(); });
  });

  // allergy chips + the note under them (and a swap button if the box already has something they're avoiding)
  var allergyNote = document.getElementById('allergy-note');
  document.querySelectorAll('.allergy-chip').forEach(function (chip) {
    chip.addEventListener('click', function () {
      var k = chip.dataset.allergen; avoid[k] = !avoid[k]; fromProfile = false;
      saveAvoid(); render();
    });
  });
  function allergyUi() {
    document.querySelectorAll('.allergy-chip').forEach(function (chip) { var on = !!avoid[chip.dataset.allergen]; chip.classList.toggle('is-on', on); chip.setAttribute('aria-pressed', on ? 'true' : 'false'); });
    if (!allergyNote) return;
    var on = avoiding();
    if (!on.length) { allergyNote.hidden = true; return; }
    var bad = state.slots.filter(function (pid) { return pid && hits(pid).length; }).length;
    var safeCount = D.products.filter(function (p) { return p.max > 0 && !hits(p.id).length; }).length;
    allergyNote.innerHTML = '';
    allergyNote.appendChild(document.createTextNode((fromProfile ? 'Ticked from your taste profile. ' : '') + safeCount + ' cookie' + (safeCount === 1 ? '' : 's') + ' left without ' + joinWords(on.map(function (k) { return D.allergenNames[k]; }), 'or') + '. Always check the full ingredients if your allergy is serious.'));
    if (bad) {
      var w = document.createElement('span'); w.className = 'allergy-box-warn';
      w.textContent = ' ' + bad + ' cookie' + (bad === 1 ? ' in your box has' : 's in your box have') + ' something you\'re avoiding. ';
      var sw = document.createElement('button'); sw.type = 'button'; sw.className = 'link-btn'; sw.textContent = 'Swap ' + (bad === 1 ? 'it' : 'them') + ' for safe ones';
      sw.addEventListener('click', function () {
        state.slots = state.slots.map(function (pid) { return pid && hits(pid).length ? null : pid; });
        render(); if (surprise) surprise.click();
      });
      w.appendChild(sw); allergyNote.appendChild(w);
    }
    allergyNote.hidden = false;
  }

  resize(state.sizeId); events = []; render();                      // first load, don't count the starting size as a pick
})();
