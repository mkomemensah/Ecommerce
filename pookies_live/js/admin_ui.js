// makes the admin pages less busy (everything still works without js)
// 1. tables: save only shows when a row changes, esc undoes it
// 2. long explanations fold into an "i" button
// 3. inventory: the adjust bits hide behind an adjust button
// 4. the big numbers count up
(function () {
  'use strict';
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* ---------- 1. edit tables ---------- */
  document.querySelectorAll('.admin-main .data-table').forEach(function (table) {
    var rows = Array.prototype.slice.call(table.querySelectorAll('tr')).filter(function (tr) {
      return tr.querySelector('td input:not([type=hidden]), td select, td textarea');
    });
    if (!rows.length) return;
    table.classList.add('edit-table');
    requestAnimationFrame(function () { requestAnimationFrame(function () { table.classList.add('is-ready'); }); }); // only animate after the first paint so it doesn't flicker
    rows.forEach(function (tr) {
      var fields = Array.prototype.slice.call(tr.querySelectorAll('input:not([type=hidden]), select, textarea'));
      var isAdjust = !!tr.querySelector('input[name=delta]'); // inventory rows are handled below
      fields.forEach(function (f) { f.dataset.orig = f.type === 'checkbox' || f.type === 'radio' ? (f.checked ? '1' : '0') : f.value; });
      tr.querySelectorAll('button, a').forEach(function (b) {
        var t = (b.textContent || '').trim().toLowerCase();
        if (t === 'save' || t === 'apply') { b.classList.add('row-save'); }
        if (t === 'delete' || t === 'remove') { b.classList.add('row-del'); }
      });
      if (isAdjust) return;
      var check = function () {
        var dirty = fields.some(function (f) { return (f.type === 'checkbox' || f.type === 'radio' ? (f.checked ? '1' : '0') : f.value) !== f.dataset.orig; });
        tr.classList.toggle('is-dirty', dirty);
      };
      fields.forEach(function (f) {
        f.addEventListener('input', check); f.addEventListener('change', check);
        f.addEventListener('keydown', function (e) {
          if (e.key === 'Escape') { // undo this row
            fields.forEach(function (x) { if (x.type === 'checkbox' || x.type === 'radio') { x.checked = x.dataset.orig === '1'; } else { x.value = x.dataset.orig; } });
            check(); f.blur();
          }
          if (e.key === 'Enter' && f.tagName !== 'TEXTAREA') { var s = tr.querySelector('.row-save'); if (s) { e.preventDefault(); s.click(); } }
        });
      });
    });
  });

  /* ---------- 2. fold long explanations ---------- */
  document.querySelectorAll('.admin-main .definition').forEach(function (d) {
    if (d.closest('.info-toggle')) return;
    var det = document.createElement('details'); det.className = 'info-toggle';
    var sum = document.createElement('summary'); sum.innerHTML = '<span aria-hidden="true">i</span>How these numbers are calculated';
    d.parentNode.insertBefore(det, d); det.appendChild(sum); det.appendChild(d);
  });

  /* ---------- 3. inventory: adjust button ---------- */
  document.querySelectorAll('.admin-main tr').forEach(function (tr) {
    var delta = tr.querySelector('input[name=delta]');
    if (!delta) return;
    var cell = delta.closest('td'); if (!cell || cell.querySelector('.adj-toggle')) return;
    var box = document.createElement('div'); box.className = 'adj-box';
    while (cell.firstChild) { box.appendChild(cell.firstChild); }
    var btn = document.createElement('button'); btn.type = 'button'; btn.className = 'btn btn-small btn-outline adj-toggle'; btn.textContent = 'Adjust';
    var cancel = document.createElement('button'); cancel.type = 'button'; cancel.className = 'link-btn adj-cancel'; cancel.textContent = 'Cancel';
    box.appendChild(cancel); cell.appendChild(btn); cell.appendChild(box);
    btn.addEventListener('click', function () { tr.classList.add('is-adjusting'); delta.focus(); });
    cancel.addEventListener('click', function () { tr.classList.remove('is-adjusting'); delta.value = ''; });
  });

  /* ---------- 4. KPI numbers count up ---------- */
  if (!reduce && 'IntersectionObserver' in window) {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (!en.isIntersecting) return; io.unobserve(en.target);
        var el = en.target, text = el.textContent.trim();
        var m = text.match(/^([^\d-]*)(-?[\d,]+(?:\.\d+)?)(.*)$/); if (!m) return;
        var target = parseFloat(m[2].replace(/,/g, '')); if (!isFinite(target) || target === 0) return;
        var dec = (m[2].split('.')[1] || '').length, start = null, dur = 700;
        var fmt = function (v) { return m[1] + v.toLocaleString(undefined, { minimumFractionDigits: dec, maximumFractionDigits: dec }) + m[3]; };
        var step = function (t) { if (!start) start = t; var p = Math.min(1, (t - start) / dur); el.textContent = fmt(target * (1 - Math.pow(1 - p, 3))); if (p < 1) requestAnimationFrame(step); else el.textContent = text; };
        requestAnimationFrame(step);
      });
    }, { threshold: .4 });
    document.querySelectorAll('.admin-main .kpi-value:not(.kpi-value-text), .admin-main .att-num').forEach(function (el) { io.observe(el); });
  }

  /* product form: how many categories are ticked */
  document.querySelectorAll('.prod-cats').forEach(function (sec) {
    var c = sec.querySelector('[data-cat-count]');
    sec.addEventListener('change', function () { c.textContent = sec.querySelectorAll('input:checked').length + ' selected'; });
  });

  /* start / end dates: end can't be before start (those days get greyed out) */
  var pairs = {};
  document.querySelectorAll('[data-pair]').forEach(function (el) { (pairs[el.dataset.pair] = pairs[el.dataset.pair] || {})[el.dataset.role] = el; });
  Object.keys(pairs).forEach(function (k) {
    var p = pairs[k]; if (!p.start || !p.end) return;
    var baseMin = p.end.getAttribute('min') || '';
    var sync = function () {
      var v = p.start.value; if (!v) { if (baseMin) p.end.min = baseMin; else p.end.removeAttribute('min'); return; }
      if (p.end.type === 'date' && v.length > 10) v = v.slice(0, 10);
      p.end.min = baseMin && baseMin > v ? baseMin : v;
      if (p.end.value && p.end.value < p.end.min) { p.end.value = ''; p.end.classList.add('needs-fix'); }
      if (p.start.max === '' || !p.start.hasAttribute('max')) { /* keep */ }
    };
    p.start.addEventListener('change', sync); p.end.addEventListener('input', function () { p.end.classList.remove('needs-fix'); });
    sync();
  });
})();

// open / close the admin sidebar, it remembers which one you chose
(function () {
  var btn = document.querySelector('[data-sb-toggle]'); if (!btn) return;
  var root = document.documentElement, KEY = 'pookies-admin-sidebar';
  var phone = window.matchMedia('(max-width: 860px)');          // on phones the same button opens / closes the menu instead
  function sync() {
    if (phone.matches) {
      var o = root.classList.contains('sb-menu-open');
      btn.setAttribute('aria-expanded', o ? 'true' : 'false'); btn.setAttribute('aria-label', o ? 'Close menu' : 'Open menu'); btn.title = o ? 'Close menu' : 'Open menu';
      return;
    }
    var c = root.classList.contains('sb-collapsed'), t = c ? 'Expand sidebar' : 'Collapse sidebar';
    btn.setAttribute('aria-expanded', c ? 'false' : 'true'); btn.setAttribute('aria-label', t); btn.title = t;
  }
  if (phone.addEventListener) phone.addEventListener('change', sync);
  btn.addEventListener('click', function () {
    if (phone.matches) { root.classList.toggle('sb-menu-open'); sync(); return; }
    var c = root.classList.toggle('sb-collapsed');
    try { localStorage.setItem(KEY, c ? 'collapsed' : 'expanded'); } catch (e) {}
    sync();
    setTimeout(function () { window.dispatchEvent(new Event('resize')); }, 280);   // let charts resize to the new width
  });
  // press "[" to open / close it (not while typing)
  document.addEventListener('keydown', function (e) {
    if (e.key !== '[' || e.metaKey || e.ctrlKey || e.altKey) return;
    var t = e.target; if (t && (t.isContentEditable || /^(INPUT|TEXTAREA|SELECT)$/.test(t.tagName))) return;
    btn.click();
  });
  sync();
})();
