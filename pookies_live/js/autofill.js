// helpers to fill forms in faster (all done on our side, nothing gets sent anywhere)
// switch them on by adding these to an input:
//   data-area-zone="selector"  suggests areas, and picking one picks the delivery zone
//   data-quickfill='[...]'     tap to add suggestions under a box (or {"Option": [...]} + data-quickfill-by)
//   data-tidy-name             "ama  mensah" -> "Ama Mensah"
//   data-fill-from="selector"  copies another box until you type your own
// email boxes (typo check) and phone boxes (tidy up) work by themselves
(function () {
  function scope(el) { return el.form || el.closest('form') || document; }
  function find(el, sel) { return sel ? (scope(el).querySelector(sel) || document.querySelector(sel)) : null; }
  function note(el, cls) {
    var n = el.parentNode.querySelector('.' + cls);
    if (!n) { n = document.createElement('div'); n.className = 'af-note ' + cls; n.setAttribute('aria-live', 'polite'); n.hidden = true; el.insertAdjacentElement('afterend', n); }
    return n;
  }
  function fire(el, type) { el.dispatchEvent(new Event(type, { bubbles: true })); }

  /* ---- 1. area -> delivery zone ---- */
  function areaMatch(v) {
    var list = document.getElementById('pk-areas'); if (!list || !v) return null;
    v = v.trim().toLowerCase();
    var opts = list.options, i;
    for (i = 0; i < opts.length; i++) if (opts[i].value.toLowerCase() === v) return opts[i];
    return null;
  }
  function areaZone(input) {
    var sel = find(input, input.getAttribute('data-area-zone')), o = areaMatch(input.value), n = note(input, 'af-zone');
    if (!sel) return;
    if (o) {
      if (input.value !== o.value) input.value = o.value;               // "osu" -> "Osu"
      if (sel.value !== o.dataset.zone) { sel.value = o.dataset.zone; fire(sel, 'change'); }
      n.innerHTML = '';
      n.appendChild(document.createTextNode('✓ Delivery zone set to ' + o.dataset.zoneName));
      n.hidden = false;
    } else { n.hidden = true; }
  }
  document.addEventListener('input', function (e) { if (e.target.matches && e.target.matches('[data-area-zone]') && areaMatch(e.target.value)) areaZone(e.target); });
  document.addEventListener('change', function (e) { if (e.target.matches && e.target.matches('[data-area-zone]')) areaZone(e.target); });

  /* ---- 2. tap to add suggestions ---- */
  function quickfill(box) {
    var data; try { data = JSON.parse(box.getAttribute('data-quickfill')); } catch (err) { return; }
    var by = find(box, box.getAttribute('data-quickfill-by'));
    var wrap = document.createElement('div'); wrap.className = 'af-chips'; wrap.setAttribute('aria-label', 'Suggestions');
    box.insertAdjacentElement('afterend', wrap);
    function draw() {
      var list = Array.isArray(data) ? data : (data[by ? by.value : ''] || data[''] || []);
      wrap.innerHTML = ''; wrap.hidden = !list.length;
      list.forEach(function (text) {
        var b = document.createElement('button'); b.type = 'button'; b.className = 'af-chip'; b.textContent = text;
        b.addEventListener('click', function () {
          var cur = box.value.trim();
          if (cur.indexOf(text) !== -1) return;                          // already there
          box.value = Array.isArray(data) && cur ? cur.replace(/[.\s]*$/, '') + '. ' + text : text; // notes add on, gift messages replace
          fire(box, 'input'); box.focus();
        });
        wrap.appendChild(b);
      });
    }
    if (by) by.addEventListener('change', draw);
    draw();
  }

  /* ---- 3. names ---- */
  function tidyName(v) {
    var t = v.replace(/\s+/g, ' ').trim();
    if (t !== t.toLowerCase() && t !== t.toUpperCase()) return t;          // they typed their own capitals so leave it
    return t.toLowerCase().replace(/(^|[\s\-'’])(\p{L})/gu, function (m, a, c) { return a + c.toUpperCase(); });
  }

  /* ---- 4. email typos ---- */
  var DOMAINS = ['gmail.com', 'yahoo.com', 'hotmail.com', 'outlook.com', 'icloud.com', 'live.com', 'ymail.com', 'aol.com', 'ashesi.edu.gh', 'st.ug.edu.gh', 'knust.edu.gh'];
  function dist(a, b) {                                                   // how many letters are different
    var m = [], i, j;
    for (i = 0; i <= a.length; i++) { m[i] = [i]; }
    for (j = 0; j <= b.length; j++) { m[0][j] = j; }
    for (i = 1; i <= a.length; i++) for (j = 1; j <= b.length; j++) {
      m[i][j] = Math.min(m[i - 1][j] + 1, m[i][j - 1] + 1, m[i - 1][j - 1] + (a[i - 1] === b[j - 1] ? 0 : 1));
      if (i > 1 && j > 1 && a[i - 1] === b[j - 2] && a[i - 2] === b[j - 1]) m[i][j] = Math.min(m[i][j], m[i - 2][j - 2] + 1); // swapped letters count as 1 ("gmial")
    }
    return m[a.length][b.length];
  }
  function emailFix(v) {
    var at = v.lastIndexOf('@'); if (at < 1) return null;
    var dom = v.slice(at + 1).toLowerCase(); if (!dom || DOMAINS.indexOf(dom) !== -1) return null;
    var best = null, bestD = 3;
    DOMAINS.forEach(function (d) { var k = dist(dom, d); if (k < bestD) { bestD = k; best = d; } });
    if (!best && /^(gmail|yahoo|hotmail|outlook|icloud)$/.test(dom)) best = dom + '.com';   // "ama@gmail"
    return best && best !== dom ? v.slice(0, at + 1) + best : null;
  }
  function emailCheck(input) {
    var fix = emailFix(input.value.trim()), n = note(input, 'af-email');
    if (!fix) { n.hidden = true; return; }
    n.innerHTML = 'Did you mean <button type="button" class="af-link"></button>?';
    var b = n.querySelector('button'); b.textContent = fix;
    b.addEventListener('click', function () { input.value = fix; n.hidden = true; fire(input, 'input'); input.focus(); });
    n.hidden = false;
  }

  /* ---- 5. phone numbers ---- */
  function tidyPhone(v) {
    var d = v.replace(/[\s\-().]/g, '');
    var m = d.match(/^0(\d{2})(\d{3})(\d{4})$/); if (m) return '0' + m[1] + ' ' + m[2] + ' ' + m[3];
    m = d.match(/^(?:\+?233)(\d{2})(\d{3})(\d{4})$/); if (m) return '+233 ' + m[1] + ' ' + m[2] + ' ' + m[3];
    return v;
  }

  /* ---- when they leave a box ---- */
  document.addEventListener('focusout', function (e) {
    var el = e.target; if (!el.matches) return;
    if (el.matches('[data-tidy-name]') && el.value.trim()) { var t = tidyName(el.value); if (t !== el.value) { el.value = t; fire(el, 'input'); } }
    if (el.matches('input[type=tel]') && el.value.trim()) { var p = tidyPhone(el.value); if (p !== el.value) el.value = p; }
    if (el.matches('input[type=email]')) emailCheck(el);
  }, true);

  /* ---- copy from another box until they type their own ---- */
  function fillFrom(target) {
    var src = find(target, target.getAttribute('data-fill-from')); if (!src) return;
    var tpl = target.getAttribute('data-fill-template') || '{v}';
    var mine = target.value.trim() !== '';                                // already has its own text, leave it
    target.addEventListener('input', function (ev) { if (ev.isTrusted) mine = target.value.trim() !== ''; });
    function sync() { if (!mine) target.value = src.value.trim() ? tpl.replace('{v}', src.value.trim()) : ''; }
    src.addEventListener('input', sync); sync();
  }

  function init(root) {
    (root || document).querySelectorAll('[data-quickfill]:not([data-af])').forEach(function (b) { b.setAttribute('data-af', '1'); quickfill(b); });
    (root || document).querySelectorAll('[data-fill-from]:not([data-af])').forEach(function (b) { b.setAttribute('data-af', '1'); fillFrom(b); });
    (root || document).querySelectorAll('[data-area-zone]').forEach(function (a) { if (a.value) areaZone(a); });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', function () { init(); }); else init();
  window.PookiesAutofill = { init: init, emailFix: emailFix, tidyName: tidyName, tidyPhone: tidyPhone };
})();
