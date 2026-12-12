// products page: filter tabs, search, the stock + / - (saves straight away), on sale / featured switches
// the server checks it all again anyway
(function () {
  'use strict';
  var bar = document.querySelector('.pc-bar'); if (!bar) return;
  var invUrl = bar.dataset.invUrl, toggleUrl = bar.dataset.toggleUrl;
  var csrf = (window.POOKIES && window.POOKIES.csrf) || '';
  var cards = Array.prototype.slice.call(document.querySelectorAll('.pc-card'));
  var none = document.querySelector('.pc-none');
  var toast = function (m, t) { if (window.PookiesUI) PookiesUI.toast(m, t || 'success'); };
  var post = function (url, data) {
    var fd = new FormData(); fd.append('csrf_token', csrf); Object.keys(data).forEach(function (k) { fd.append(k, data[k]); });
    return fetch(url, { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } })
      .then(function (r) { return r.json(); });
  };

  /* ---- filter tabs + live search ---- */
  var filter = 'all', term = '';
  var search = document.querySelector('[data-live-search]');
  var noneText = none ? none.textContent : '';
  // just numbers = a code number, so 13 finds PK-013 but 222 finds nothing
  function matches(c) {
    if (!term) return true;
    if (/^\d+$/.test(term)) { return new RegExp('[a-z]+-0*' + (term.replace(/^0+/, '') || '0') + '(\\s|$)').test(c.dataset.search); }
    return c.dataset.search.indexOf(term) > -1;
  }
  function apply() {
    var shown = 0;
    cards.forEach(function (c) {
      var okTab = filter === 'all' || (' ' + c.dataset.tags + ' ').indexOf(' ' + filter + ' ') > -1;
      c.hidden = !(okTab && matches(c)); if (!c.hidden) shown++;
    });
    if (none) {
      none.hidden = shown > 0;
      none.textContent = term ? 'Nothing matches \u201c' + search.value.trim() + '\u201d. Try a cookie name or a code like PK-013.' : noneText;
    }
  }
  // only letters, numbers, spaces, - ' & make sense in a cookie name or code, drop the rest
  function clean(v) { return v.replace(/[^\p{L}\p{N}\s'&-]/gu, '').replace(/\s+/g, ' ').trim().toLowerCase(); }
  bar.querySelectorAll('[data-filter]').forEach(function (b) {
    b.addEventListener('click', function () {
      filter = b.dataset.filter;
      bar.querySelectorAll('[data-filter]').forEach(function (x) { x.classList.toggle('active', x === b); });
      apply();
    });
  });
  if (search) {
    search.addEventListener('input', function () { term = clean(search.value); apply(); });
    if (search.value) { term = clean(search.value); apply(); }
  }

  /* ---- stock stepper ---- */
  cards.forEach(function (card) {
    var box = card.querySelector('.pc-stock'); if (!box) return;
    var qtyEl = box.querySelector('[data-qty]'), pendEl = box.querySelector('[data-pending]'), barEl = box.querySelector('[data-bar]');
    var saveRow = box.querySelector('.pc-save'), saveBtn = box.querySelector('[data-save]'), cancelBtn = box.querySelector('[data-cancel]');
    var stock = parseInt(card.dataset.stock, 10) || 0, thr = parseInt(card.dataset.threshold, 10) || 0, max = parseInt(card.dataset.max, 10) || 1;
    var delta = 0;
    function level(n) { return n <= 0 ? 'out' : (n <= thr ? 'low' : 'ok'); }
    function paint() {
      var after = stock + delta;
      pendEl.hidden = delta === 0;
      pendEl.textContent = (delta > 0 ? '+' : '') + delta + ' → ' + after;
      saveRow.hidden = delta === 0;
      box.classList.toggle('is-changing', delta !== 0);
      barEl.style.width = Math.max(3, Math.min(100, after / Math.max(max, after) * 100)) + '%';
      ['ok', 'low', 'out'].forEach(function (l) { box.classList.toggle('pc-' + l, level(after) === l); });
      box.querySelector('.pc-badge').textContent = after <= 0 ? 'Out of stock' : (after <= thr ? 'Low' : 'In stock');
      box.querySelector('[data-step="-1"]').disabled = after <= 0;
    }
    box.querySelectorAll('[data-step]').forEach(function (b) {
      b.addEventListener('click', function () { delta = Math.max(-stock, delta + parseInt(b.dataset.step, 10)); paint(); });
    });
    cancelBtn.addEventListener('click', function () { delta = 0; paint(); });
    saveBtn.addEventListener('click', function () {
      if (!delta) return;
      saveBtn.disabled = true; saveBtn.textContent = 'Saving…';
      post(invUrl, { product_id: card.dataset.id, delta: delta, type: delta > 0 ? 'restock' : 'adjustment', note: (delta > 0 ? 'Restock' : 'Adjustment') + ' from ' + (bar.dataset.source || 'Products page') })
        .then(function (j) {
          if (j.ok) {
            stock = j.after; card.dataset.stock = stock; delta = 0; qtyEl.textContent = stock;
            qtyEl.classList.remove('pop'); void qtyEl.offsetWidth; qtyEl.classList.add('pop');
            var tags = card.dataset.tags.replace(/\blow\b/g, '').trim(); if (level(stock) !== 'ok') tags = ('low ' + tags).trim(); card.dataset.tags = tags;
            toast(j.message, 'success');
          } else { toast(j.message || 'Could not update stock.', 'error'); }
          paint();
        })
        .catch(function () { toast('Network problem. Please try again.', 'error'); })
        .then(function () { saveBtn.disabled = false; saveBtn.textContent = 'Update stock'; });
    });
    paint();
  });

  /* ---- on sale / featured switches ---- */
  cards.forEach(function (card) {
    card.querySelectorAll('[data-toggle]').forEach(function (cb) {
      cb.addEventListener('change', function () {
        var field = cb.dataset.toggle, val = cb.checked ? 1 : 0;
        cb.disabled = true;
        post(toggleUrl, { product_id: card.dataset.id, field: field, value: val })
          .then(function (j) {
            if (!j.ok) { cb.checked = !cb.checked; toast(j.message || 'Could not save.', 'error'); return; }
            toast(j.message, 'success');
            var tags = (' ' + card.dataset.tags + ' ');
            if (field === 'is_active') { card.classList.toggle('is-hidden', !val); tags = val ? tags.replace(' hidden ', ' ') : tags + 'hidden '; }
            if (field === 'is_featured') {
              tags = val ? tags + 'featured ' : tags.replace(' featured ', ' ');
              var ribs = card.querySelector('.pc-ribbons'), r = ribs.querySelector('[data-rib=featured]');
              if (val && !r) { r = document.createElement('span'); r.className = 'pc-rib pc-rib-feat'; r.dataset.rib = 'featured'; r.textContent = '★ Featured'; ribs.insertBefore(r, ribs.firstChild); }
              if (!val && r) r.remove();
            }
            card.dataset.tags = tags.replace(/\s+/g, ' ').trim();
          })
          .catch(function () { cb.checked = !cb.checked; toast('Network problem. Please try again.', 'error'); })
          .then(function () { cb.disabled = false; });
      });
    });
  });

  /* ---- restock suggestions on the inventory page, one click ---- */
  document.querySelectorAll('[data-suggest]').forEach(function (b) {
    b.addEventListener('click', function () {
      var card = document.querySelector('.pc-card[data-id="' + b.dataset.id + '"]'); if (!card) return;
      var plus = card.querySelector('[data-step="1"]'), n = parseInt(b.dataset.suggest, 10) || 0;
      card.scrollIntoView({ behavior: 'smooth', block: 'center' });
      for (var i = 0; i < n; i++) { plus.click(); }
      card.classList.remove('flash'); void card.offsetWidth; card.classList.add('flash');
    });
  });

  apply();
})();

// cookie id on the product form: tells you straight away if it's taken and gives you the next free one
(function () {
  var input = document.querySelector('[data-sku-check]'), dataEl = document.getElementById('sku-data'), msg = document.getElementById('sku-msg');
  if (!input || !dataEl || !msg) return;
  var taken = JSON.parse(dataEl.textContent).taken || {}, used = Object.keys(taken), defaultHint = msg.innerHTML;
  function nextFrom(like) {
    like = (like || '').trim().toUpperCase();
    var m = like.match(/^(.*?)(\d+)$/), prefix, width;
    if (m) { prefix = m[1]; width = Math.max(3, m[2].length); }
    else {
      var counts = {}; used.forEach(function (u) { var x = u.match(/^(.*?)(\d+)$/); if (x) counts[x[1]] = (counts[x[1]] || 0) + 1; });
      prefix = like || Object.keys(counts).sort(function (a, b) { return counts[b] - counts[a]; })[0] || 'PK-'; width = 3;
    }
    var max = 0;
    used.forEach(function (u) { if (u.indexOf(prefix) === 0 && /^\d+$/.test(u.slice(prefix.length))) max = Math.max(max, parseInt(u.slice(prefix.length), 10)); });
    var next; do { next = prefix + String(++max).padStart(width, '0'); } while (taken[next]);
    return next;
  }
  function esc(t) { var d = document.createElement('div'); d.textContent = t; return d.innerHTML; }
  function check() {
    var v = input.value.trim().toUpperCase();
    if (v && taken[v]) {
      var n = nextFrom(v);
      msg.innerHTML = '<span class="sku-taken">' + esc(v) + ' is already used by ' + esc(taken[v]) + '.</span> Next free ID: <button type="button" class="sku-use" data-sku-use="' + esc(n) + '">Use ' + esc(n) + '</button>';
      msg.classList.add('is-error'); input.setAttribute('aria-invalid', 'true');
      input.setCustomValidity(v + ' is already used. Try ' + n + '.');
    } else {
      msg.innerHTML = defaultHint; msg.classList.remove('is-error'); input.removeAttribute('aria-invalid'); input.setCustomValidity('');
    }
  }
  input.addEventListener('input', check);
  input.addEventListener('blur', function () { input.value = input.value.trim().toUpperCase(); check(); });
  msg.addEventListener('click', function (e) {
    var b = e.target.closest('[data-sku-use]'); if (!b) return;
    input.value = b.dataset.skuUse; check(); input.focus();
    input.classList.remove('sku-filled'); void input.offsetWidth; input.classList.add('sku-filled');
  });
  check();
})();
