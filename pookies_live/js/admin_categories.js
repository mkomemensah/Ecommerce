// categories & brands page: saves without reloading, save button only shows when you change something,
// the visible switch saves straight away, and you can drag categories to reorder them
(function () {
  'use strict';
  var csrf = (window.POOKIES && window.POOKIES.csrf) || '';
  var toast = function (m, t) { if (window.PookiesUI) PookiesUI.toast(m, t || 'success'); };
  function send(form) {
    var fd = new FormData(form); fd.set('csrf_token', csrf);
    return fetch(form.action, { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } }).then(function (r) { return r.json(); });
  }

  document.querySelectorAll('.cb-form').forEach(function (form) {
    var card = form.closest('.cb-card');
    var fields = Array.prototype.slice.call(form.querySelectorAll('.cb-name, .cb-desc'));
    var sw = form.querySelector('[data-autosave]'), label = sw && sw.parentNode.querySelector('em');
    var snapshot = function () { fields.forEach(function (f) { f.dataset.orig = f.value; }); };
    var dirty = function () { return fields.some(function (f) { return f.value !== f.dataset.orig; }); };
    snapshot();
    var check = function () { card.classList.toggle('is-dirty', dirty()); };
    fields.forEach(function (f) {
      f.addEventListener('input', check);
      f.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') { fields.forEach(function (x) { x.value = x.dataset.orig; }); check(); f.blur(); }
        if (e.key === 'Enter' && (f.tagName !== 'TEXTAREA' || e.metaKey || e.ctrlKey)) { e.preventDefault(); form.requestSubmit(); }
      });
    });
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var btn = form.querySelector('.cb-save'); btn.disabled = true;
      send(form).then(function (j) {
        if (j.ok) { snapshot(); check(); card.classList.remove('flash'); void card.offsetWidth; card.classList.add('flash'); toast(j.message); }
        else { toast(j.message || 'Could not save.', 'error'); }
      }).catch(function () { toast('Network problem. Please try again.', 'error'); }).then(function () { btn.disabled = false; });
    });
    if (sw) sw.addEventListener('change', function () {
      card.classList.toggle('is-off', !sw.checked); if (label) label.textContent = sw.checked ? 'Visible' : 'Hidden';
      // only save the switch, not whatever they're halfway typing
      var cur = fields.map(function (f) { return f.value; });
      fields.forEach(function (f) { f.value = f.dataset.orig; });
      send(form).then(function (j) {
        if (!j.ok) { sw.checked = !sw.checked; card.classList.toggle('is-off', !sw.checked); toast(j.message || 'Could not save.', 'error'); }
        else { toast(sw.checked ? 'Now visible in the shop.' : 'Hidden from the shop.'); }
      }).catch(function () { toast('Network problem. Please try again.', 'error'); });
      fields.forEach(function (f, i) { f.value = cur[i]; }); check();
    });
  });

  /* ---- drag to reorder categories ---- */
  document.querySelectorAll('[data-sortable]').forEach(function (grid) {
    var dragging = null;
    grid.addEventListener('dragstart', function (e) {
      var c = e.target.closest('.cb-card[draggable]'); if (!c || e.target.closest('input, textarea')) { e.preventDefault(); return; }
      dragging = c; c.classList.add('is-dragging'); e.dataTransfer.effectAllowed = 'move'; e.dataTransfer.setData('text/plain', c.dataset.id);
    });
    grid.addEventListener('dragover', function (e) {
      if (!dragging) return; e.preventDefault();
      var over = e.target.closest('.cb-card[draggable]'); if (!over || over === dragging) return;
      var r = over.getBoundingClientRect(), after = (e.clientX - r.left) > r.width / 2;
      grid.insertBefore(dragging, after ? over.nextSibling : over);
    });
    grid.addEventListener('dragend', function () {
      if (!dragging) return; dragging.classList.remove('is-dragging'); dragging = null;
      var cards = Array.prototype.slice.call(grid.querySelectorAll('.cb-card[draggable]')), jobs = [];
      cards.forEach(function (c, i) {
        var f = c.querySelector('.cb-form'), so = f.querySelector('input[name=sort_order]');
        if (String(i + 1) !== so.value) {
          so.value = i + 1;
          var nameF = f.querySelector('.cb-name'), descF = f.querySelector('.cb-desc'), n = nameF.value, d = descF.value;
          nameF.value = nameF.dataset.orig; descF.value = descF.dataset.orig; // reorder saves only the order
          jobs.push(send(f)); nameF.value = n; descF.value = d;
        }
      });
      if (jobs.length) Promise.all(jobs).then(function (rs) { toast(rs.every(function (j) { return j.ok; }) ? 'New order saved. The shop filters use it straight away.' : 'Some cards could not be reordered.', rs.every(function (j) { return j.ok; }) ? 'success' : 'error'); });
    });
  });

  /* ---- edit panel (a <dialog>) ---- */
  document.querySelectorAll('[data-open-edit]').forEach(function (b) {
    var dlg = document.getElementById('edit-' + b.dataset.openEdit); if (!dlg) return;
    b.addEventListener('click', function () {
      if (dlg.showModal) { dlg.showModal(); } else { dlg.setAttribute('open', ''); }
      var picks = dlg.querySelector('[data-picks-field]');
      if (b.hasAttribute('data-focus-picks') && picks) { picks.scrollIntoView({ block: 'center' }); picks.classList.remove('flash'); void picks.offsetWidth; picks.classList.add('flash'); var cb = picks.querySelector('input'); if (cb) cb.focus({ preventScroll: true }); }
      else { var first = dlg.querySelector('input[name=name]'); if (first) { first.focus(); first.select(); } }
    });
    dlg.querySelectorAll('[data-close]').forEach(function (c) { c.addEventListener('click', function () { dlg.close ? dlg.close() : dlg.removeAttribute('open'); }); });
    dlg.addEventListener('click', function (e) { if (e.target === dlg) { dlg.close(); } }); // click outside the panel
    var count = dlg.querySelector('[data-pick-count]');
    if (count) dlg.addEventListener('change', function (e) {
      if (e.target.name !== 'product_ids[]') return;
      var n = dlg.querySelectorAll('input[name="product_ids[]"]:checked').length; count.textContent = n + ' selected';
    });
    var form = dlg.querySelector('form');
    form.addEventListener('submit', function () { var btn = form.querySelector('.btn-primary'); btn.disabled = true; btn.textContent = 'Saving\u2026'; });
  });

  /* "3 selected" count on the new category form */
  document.querySelectorAll('.cb-add-form [data-picks-field]').forEach(function (f) {
    var c = f.querySelector('[data-pick-count]');
    f.addEventListener('change', function () { c.textContent = f.querySelectorAll('input:checked').length + ' selected'; });
  });
})();
