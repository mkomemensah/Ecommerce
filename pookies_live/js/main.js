// stuff every page uses: phone menu, toasts, broken image fallback, cart count
document.documentElement.classList.remove('no-js');

(function () {
  // phone menu
  var toggle = document.querySelector('.nav-toggle');
  var nav = document.getElementById('primary-nav');
  if (toggle && nav) {
    toggle.addEventListener('click', function () {
      var open = nav.classList.toggle('is-open');
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  }

  // messages at the top go away by themselves
  document.querySelectorAll('.toast').forEach(function (t) {
    setTimeout(function () {
      t.classList.add('is-leaving');
      setTimeout(function () { t.remove(); }, 350);
    }, 5000);
  });

  // if a photo doesn't load, show the pink placeholder
  var placeholder = (window.POOKIES ? window.POOKIES.baseUrl : '') + '/images/cookie-placeholder.svg';
  document.querySelectorAll('img[data-fallback]').forEach(function (img) {
    img.addEventListener('error', function handler() {
      img.removeEventListener('error', handler);
      img.src = placeholder;
    });
  });

  // helpers the other js files use
  window.PookiesUI = {
    toast: function (message, type) {
      var region = document.getElementById('toast-region');
      if (!region) return;
      var el = document.createElement('div');
      el.className = 'toast toast-' + (type || 'info');
      el.setAttribute('role', 'status');
      el.textContent = message;
      region.appendChild(el);
      setTimeout(function () { el.classList.add('is-leaving'); setTimeout(function () { el.remove(); }, 350); }, 4500);
    },
    setCartCount: function (n) {
      // the menu one and the phone header one
      document.querySelectorAll('[data-cart-count]').forEach(function (badge) {
        badge.textContent = n;
        badge.hidden = n <= 0;
        badge.classList.remove('pop'); void badge.offsetWidth; badge.classList.add('pop');
      });
    }
  };
})();

// spaces check for every text box on the site
// just spaces = not allowed, and email / web / code boxes can't have spaces in them at all ("ama @gmail.com")
(function () {
  var TEXTY = /^(text|email|tel|password|search|url)$/;
  var ONLY_SPACES = /^[\s​﻿]+$/;
  function isTexty(f) { return (f.tagName === 'TEXTAREA' || (f.tagName === 'INPUT' && TEXTY.test(f.type || 'text'))) && !f.disabled && !f.readOnly; }
  function noSpaces(f) { return f.type === 'email' || f.type === 'url' || /(^|_)(email|code|sku|coupon_code|username)$/.test(f.name || ''); }
  function label(f) {
    var l = (f.id && document.querySelector('label[for="' + f.id + '"]')) || f.closest('label') || (f.closest('.form-group') && f.closest('.form-group').querySelector('label'));
    var t = l ? l.textContent.replace(/\*|\(optional\)/gi, '').trim() : (f.getAttribute('aria-label') || '');
    return t && t.length < 40 ? t : 'This field';
  }
  function issue(f) {
    var v = f.value;
    if (!v) return '';
    if (ONLY_SPACES.test(v)) return label(f) + " can't be just spaces.";
    if (noSpaces(f) && /\s/.test(v.trim())) return label(f) + " can't contain spaces.";
    return '';
  }
  function owned(f) { return f.dataset.ruled || f.hasAttribute('data-rule'); } // already checked by the rulebook / validate.js
  function msgEl(f) {
    var m = f._spaceMsg;
    if (!m) { m = f._spaceMsg = document.createElement('span'); m.className = 'field-rule-msg'; m.hidden = true; f.insertAdjacentElement('afterend', m); }
    return m;
  }
  function check(f, show) {
    if (!isTexty(f) || owned(f)) return '';
    var p = issue(f);
    if (p || f._spaceFlag) { f.setCustomValidity(p); f._spaceFlag = !!p; }
    if (show || !p) {
      if (p || f._spaceMsg) { var m = msgEl(f); m.textContent = p; m.hidden = !p; }
      if (p || f.classList.contains('is-invalid')) f.classList.toggle('is-invalid', !!p);
    }
    return p;
  }
  document.addEventListener('input', function (e) { var f = e.target; if (f._spaceFlag || (f.value && ONLY_SPACES.test(f.value))) check(f, true); else check(f, false); }, true);
  document.addEventListener('focusout', function (e) {
    var f = e.target; if (!isTexty(f) || owned(f)) return;
    if (noSpaces(f) && f.value !== f.value.trim() && !ONLY_SPACES.test(f.value)) f.value = f.value.trim();
    check(f, true);
  }, true);
  // checks again when they submit, before the "are you sure?" pops up
  document.addEventListener('submit', function (e) {
    var form = e.target, bad = null;
    Array.prototype.forEach.call(form.elements || [], function (f) {
      if (!isTexty(f)) return;
      var p = owned(f) ? (f.value && ONLY_SPACES.test(f.value) ? label(f) + " can't be just spaces." : '') : check(f, true);
      if (p && !bad) bad = { f: f, p: p };
    });
    if (bad) {
      e.preventDefault(); e.stopImmediatePropagation();
      bad.f.focus();
      if (window.PookiesUI && PookiesUI.toast) PookiesUI.toast(bad.p, 'error');
    }
  }, true);
})();

// our own "are you sure?" box for any <form data-confirm="...">, instead of the ugly "localhost says" one
// esc = cancel, enter = yes
(function () {
  var dlg, msgEl, okBtn, cancelBtn, pending = null, lastFocus = null;
  function build() {
    dlg = document.createElement('div');
    dlg.className = 'pk-confirm'; dlg.hidden = true;
    dlg.innerHTML = '<div class="pk-confirm-backdrop" data-cancel></div>' +
      '<div class="pk-confirm-box" role="alertdialog" aria-modal="true" aria-labelledby="pk-confirm-title" aria-describedby="pk-confirm-msg">' +
      '<div class="pk-confirm-icon" aria-hidden="true"></div>' +
      '<h2 id="pk-confirm-title">Are you sure?</h2><p id="pk-confirm-msg"></p>' +
      '<div class="pk-confirm-actions"><button type="button" class="btn btn-outline" data-cancel>Cancel</button><button type="button" class="btn btn-primary" data-ok>Yes, continue</button></div></div>';
    document.body.appendChild(dlg);
    msgEl = dlg.querySelector('#pk-confirm-msg'); okBtn = dlg.querySelector('[data-ok]'); cancelBtn = dlg.querySelector('button[data-cancel]');
    dlg.addEventListener('click', function (e) { if (e.target.closest('[data-cancel]')) close(false); else if (e.target.closest('[data-ok]')) close(true); });
    dlg.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') { e.preventDefault(); close(false); }
      if (e.key === 'Tab') { // keep focus inside the dialog
        var f = [cancelBtn, okBtn], i = f.indexOf(document.activeElement);
        e.preventDefault(); f[(i + (e.shiftKey ? -1 : 1) + f.length) % f.length].focus();
      }
    });
  }
  // opts: { text, ok, collapse, run }, run() happens when they say yes
  function open(opts) {
    if (!dlg) build();
    var text = opts.text || 'Are you sure?';
    var danger = /\b(delete|remove|clear|purge)\b/i.test(text);
    msgEl.textContent = text;
    var plural = /\b(selected|everything|all)\b/i.test(text);
    dlg.querySelector('h2').textContent = danger ? ((/\bdelete\b/i.test(text) ? 'Delete ' : 'Remove ') + (plural ? 'these items?' : 'this?')) : 'Please confirm';
    var verb = text.match(/\b(delete|remove|clear)\b/i);
    okBtn.textContent = opts.ok || (danger ? (verb ? verb[0].replace(/^./, function (c) { return c.toUpperCase(); }) : 'Yes') : 'Yes, continue');
    dlg.classList.toggle('is-danger', danger);
    pending = opts;
    lastFocus = document.activeElement;
    dlg.hidden = false; document.documentElement.classList.add('pk-confirm-open');
    void dlg.offsetWidth; // make the browser lay it out first, so the fade-in always plays (even on the very first open)
    dlg.classList.add('is-in'); (danger ? cancelBtn : okBtn).focus();
  }
  function close(ok) {
    var p = pending; pending = null;
    dlg.classList.remove('is-in'); document.documentElement.classList.remove('pk-confirm-open');
    setTimeout(function () { dlg.hidden = true; }, 220);
    if (ok && p) {
      // data-confirm-collapse="selector" folds away what's being removed first
      var sel = p.collapse, delay = 0;
      if (sel) {
        var els = document.querySelectorAll(sel);
        els.forEach(function (el, i) {
          el.style.height = el.offsetHeight + 'px'; el.style.transitionDelay = (i * 50) + 'ms';
          void el.offsetWidth; el.classList.add('pk-leaving');
        });
        if (els.length) { delay = 380 + Math.min(els.length, 6) * 50; }
      }
      if (delay) { setTimeout(p.run, delay); } else { p.run(); }
    } else if (lastFocus && lastFocus.focus) { lastFocus.focus(); }
  }
  // the form or just the button can have data-confirm (e.g. the "-" when there's only 1 left)
  document.addEventListener('submit', function (e) {
    var form = e.target, btn = e.submitter || null;
    if (!form.matches) return;
    var asker = btn && btn.hasAttribute('data-confirm') ? btn : (form.matches('form[data-confirm]') ? form : null);
    if (!asker) return;
    if (form.dataset.confirmed === '1') { delete form.dataset.confirmed; return; } // already confirmed: let it go
    e.preventDefault(); e.stopImmediatePropagation();
    open({
      text: asker.getAttribute('data-confirm'), ok: asker.getAttribute('data-confirm-ok'), collapse: asker.getAttribute('data-confirm-collapse'),
      run: function () {
        form.dataset.confirmed = '1';
        if (form.requestSubmit) { form.requestSubmit(btn && btn.form === form ? btn : undefined); } else { form.submit(); }
      }
    });
  }, true);
  // for js removes with no form: PookiesConfirm('Clear the box?', function () { ... })
  window.PookiesConfirm = function (text, run, ok) { open({ text: text, ok: ok, run: run }); };
})();

// form rules (same rulebook as core/input_rules.php on the server, same messages too)
// text: maxlength, a character counter on long boxes, warns about numbers only, html, weird characters etc
// emails, phones, numbers and dates get checked as you type as well
(function () {
  var RULES = window.POOKIES_RULES || {};
  var NUMBERISH = /^(int|money|date|datetime|time)$/;
  function realDate(t, type) {                                   // "2026-02-31" isn't real
    var m = t.match(/^(\d{4})-(\d{2})-(\d{2})(?:[T ](\d{2}):(\d{2})(?::(\d{2}))?)?$/);
    if (type === 'time') m = t.match(/^()()()(\d{2}):(\d{2})(?::(\d{2}))?$/);
    if (!m) return false;
    if (type === 'date' && m[4] !== undefined) return false;
    if (type === 'datetime' && m[4] === undefined) return false;
    if (m[4] !== undefined && (+m[4] > 23 || +m[5] > 59 || (m[6] && +m[6] > 59))) return false;
    if (type === 'time') return true;
    var d = new Date(Date.UTC(+m[1], +m[2] - 1, +m[3]));
    return d.getUTCFullYear() === +m[1] && d.getUTCMonth() === +m[2] - 1 && d.getUTCDate() === +m[3];
  }
  function problem(v, r) {
    var label = r[0], min = r[1], max = r[2], type = r[3], t = v.trim(), len = t.length;
    if (v.length && /^[\s\u200B\uFEFF]+$/.test(v)) return label + " can't be just spaces.";
    if (NUMBERISH.test(type)) {                                  // min / max are values here, not lengths
      if (!len) return r[4] ? label + ' is required.' : '';
      if (type === 'int' && !/^-?\d{1,9}$/.test(t)) return label + ' must be a whole number.';
      if (type === 'money' && !/^\d{1,7}(\.\d{1,2})?$/.test(t)) return label + ' must be an amount like 25 or 25.50.';
      if (type === 'int' || type === 'money') {
        if (+t < min) return label + ' must be at least ' + min + '.';
        if (+t > max) return label + ' can be at most ' + max + '.';
        return '';
      }
      return realDate(t, type) ? '' : label + " isn't a real " + (type === 'time' ? 'time' : 'date') + '.';
    }
    if (!len) return min > 0 ? label + ' is required.' : '';
    if (type === 'email' || type === 'new_email') {
      if (len > max) return label + ' can be at most ' + max + ' characters.';
      if (/\s/.test(t)) return label + " can't contain spaces.";
      if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(t)) return 'Enter a valid email address, like ama@gmail.com.';
      // sign up: the ending has to be letters (.com, .gh), the server checks fakes, typos and if the domain exists
      if (type === 'new_email' && !/^([a-z0-9]([a-z0-9-]*[a-z0-9])?\.)+[a-z]{2,24}$/i.test(t.split('@')[1])) return "That email address doesn't end properly, it should look like ama@gmail.com.";
      return '';
    }
    if (type === 'phone') return /^(?:\+?233|0)[235]\d{8}$/.test(t.replace(/[\s\-()]/g, '')) ? '' : 'Enter a valid Ghana number, like 024 123 4567 or +233 24 123 4567.';
    if (len < min) return label + ' needs at least ' + min + ' characters.';
    if (len > max) return label + ' can be at most ' + max + ' characters.';
    if (type === 'code') {
      if (!/^[A-Za-z0-9_-]+$/.test(t)) return label + ' can only use letters, numbers, - and _ (no spaces).';
      if (!/[A-Za-z]/.test(t)) return label + ' must include at least one letter.';
      return '';
    }
    if (type === 'name') {
      var nm = t.replace(/\s+/g, ' ');
      if (!/^[\p{L}][\p{L}\p{M}\s'’.\-]*$/u.test(nm)) return label + ' can only use letters, spaces, hyphens and apostrophes.';
      if ((nm.match(/\p{L}/gu) || []).length < 2) return label + ' needs at least 2 letters.';
      if (!/[\p{L}\p{M}.]$/u.test(nm) || /[\-'’.]{2,}|[\-'’]\s|\s[\-'’.]/u.test(nm)) return label + " doesn't look like a real name, check the spaces and symbols.";
      return '';
    }
    if (/<\s*\/?\s*[a-z!]/i.test(t)) return label + " can't contain HTML or code.";
    if ((t.match(/\p{L}/gu) || []).length < 2) return label + ' must contain words, not just numbers or symbols.';
    if (/^(.)\1+$/u.test(t.replace(/\s+/g, ''))) return label + " doesn't look like real text.";
    if (/(.)\1{9,}/u.test(t)) return label + ' has too many repeated characters.';
    return junk(t, label, type === 'prose');
  }
  // same as text_junk_problem() in core/input_rules.php: keyboard mashing, the same word over and over, no-vowel nonsense, a1b2c3
  var ROWS = ['qwertyuiop', 'asdfghjkl', 'zxcvbnm'], MASH = ['asdf', 'sdfg', 'dfgh', 'fghj', 'ghjk', 'hjkl', 'qwer', 'zxcv', 'xcvb', 'cvbn', 'vbnm', 'uiop', 'lkjh', 'fdsa'];
  function junk(t, label, prose) {
    var letters = (t.match(/\p{L}/gu) || []).length, digits = (t.match(/\p{N}/gu) || []).length;
    if (prose && digits > letters) return label + ' should be written in words, not mostly numbers.';
    var words = t.split(/[^\p{L}\p{N}]+/u).filter(function (w) { return /\p{L}/u.test(w); });
    if (!words.length) return '';
    var bad = words.filter(function (w) {
      var low = w.toLowerCase(), only = low.replace(/\P{L}/gu, '');
      if (only.length >= 4 && w !== w.toUpperCase() && !/[aeiouy\u00E0-\u00FF]/u.test(only)) return true;
      if (low.length >= 6 && /^(.{1,3})\1{2,}$/u.test(low)) return true;
      if ((w.match(/\p{L}+|\p{N}+/gu) || []).length >= 5 || w.length > 30 || MASH.indexOf(only) !== -1) return true;
      return ROWS.some(function (r) { return [r, r.split('').reverse().join('')].some(function (x) { for (var i = 0; i + 5 <= x.length; i++) if (only.indexOf(x.substr(i, 5)) !== -1) return true; return false; }); });
    }).length;
    if (bad * 2 > words.length) return label + " doesn't look like real words. Please write it properly.";
    if (words.length >= 4) {
      var c = {}, top = 0; words.forEach(function (w) { var k = w.toLowerCase(); c[k] = (c[k] || 0) + 1; top = Math.max(top, c[k]); });
      if (top * 2 > words.length) return label + ' repeats the same word too much.';
    }
    return '';
  }
  function actionName(form) { var a = form.getAttribute('action') || ''; var m = a.match(/\/actions\/([a-z_]+)\.php/); return m ? m[1] : ''; }

  function wire(field, rule) {
    if (field.dataset.ruled) return; field.dataset.ruled = '1';
    var type = rule[3], numberish = NUMBERISH.test(type);
    if (numberish) {                                             // html limits too, in case the view forgot them
      if (rule[4] && !field.required) field.required = true;
      if ((type === 'int' || type === 'money') && field.type === 'number') {
        if (!field.hasAttribute('min')) field.min = rule[1];
        if (!field.hasAttribute('max')) field.max = rule[2];
        if (!field.hasAttribute('step')) field.step = type === 'money' ? '0.01' : '1';
      }
    } else {
      field.maxLength = rule[2];
      if (rule[1] > 0 && !field.hasAttribute('required')) field.required = true;
    }
    var counter = null;
    if (!numberish && type !== 'email' && type !== 'new_email' && type !== 'phone' && (field.tagName === 'TEXTAREA' || rule[2] >= 200)) {
      counter = document.createElement('span'); counter.className = 'char-count'; counter.setAttribute('aria-live', 'polite');
      field.insertAdjacentElement('afterend', counter);
    }
    var msg = document.createElement('span'); msg.className = 'field-rule-msg'; msg.hidden = true;
    (counter || field).insertAdjacentElement('afterend', msg);
    var check = function (show) {
      var p = field.validity && field.validity.badInput ? rule[0] + (type === 'int' || type === 'money' ? ' must be a number.' : " isn't a real " + (type === 'time' ? 'time' : 'date') + '.') : problem(field.value, rule);
      field.setCustomValidity(p);
      if (show || !p) { msg.textContent = p; msg.hidden = !p; field.classList.toggle('is-invalid', !!p); }
      if (counter) {
        var n = field.value.length; counter.textContent = n + ' / ' + rule[2];
        counter.classList.toggle('near', n > rule[2] * .9); counter.hidden = n === 0 && field.tagName !== 'TEXTAREA';
      }
      return p;
    };
    field.addEventListener(field.tagName === 'SELECT' ? 'change' : 'input', function () { check(field.classList.contains('is-invalid')); });
    field.addEventListener('blur', function () { check(true); });
    field.addEventListener('invalid', function () { check(true); });
    check(false);
  }

  function apply(root) {
    (root || document).querySelectorAll('form').forEach(function (form) {
      var rules = RULES[actionName(form)]; if (!rules) return;
      Object.keys(rules).forEach(function (name) {
        // fields in the form + ones in table rows linked with form="id"
        var sel = '[name="' + name + '"]';
        var fields = Array.prototype.slice.call(form.querySelectorAll(sel));
        var fid = form.getAttribute('id');                       // not form.id, a hidden input called "id" hides it
        if (fid) fields = fields.concat(Array.prototype.slice.call(document.querySelectorAll(sel + '[form="' + fid + '"]')));
        fields.forEach(function (f) {
          if (f.hasAttribute('data-rule') && !/^(words|name|code)$/.test(rules[name][3])) return;   // validate.js already looks after this one
          if (f.tagName === 'TEXTAREA' || f.tagName === 'SELECT' || (f.tagName === 'INPUT' && /^(text|search|email|tel|number|date|time|datetime-local|)$/.test(f.type))) wire(f, rules[name]);
        });
      });
    });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', function () { apply(); }); else apply();
  window.PookiesRules = { apply: apply, problem: problem };
})();

// read more: cuts long text ([data-readmore="N"]) to N lines, the link only shows if it's actually longer
(function () {
  var els = document.querySelectorAll('[data-readmore]'); if (!els.length) return;
  function setup(el) {
    if (el.dataset.rmReady) return; el.dataset.rmReady = '1';
    var lines = parseInt(el.dataset.readmore, 10) || 3;
    el.style.setProperty('--rm-lines', lines);
    el.classList.add('rm-clamp');
    if (el.scrollHeight <= el.clientHeight + 4) { el.classList.remove('rm-clamp'); return; }   // short enough: leave it
    var btn = document.createElement('button');
    btn.type = 'button'; btn.className = 'rm-toggle'; btn.textContent = 'Read more'; btn.setAttribute('aria-expanded', 'false');
    btn.addEventListener('click', function (e) {
      e.preventDefault(); e.stopPropagation();
      var open = el.classList.toggle('rm-open');
      btn.textContent = open ? 'Show less' : 'Read more'; btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
    el.insertAdjacentElement('afterend', btn);
  }
  // wait for the fonts so the line count is right
  var run = function () { els.forEach(setup); };
  if (document.fonts && document.fonts.ready) { document.fonts.ready.then(run); } else { window.addEventListener('load', run); }
})();

// these used to be onclick / onchange in the html but the security policy blocks that now, so they're here
(function () {
  // <button data-print-frame="iframe-id"> prints that iframe (receipt page)
  document.addEventListener('click', function (e) {
    var b = e.target.closest && e.target.closest('[data-print-frame]'); if (!b) return;
    var f = document.getElementById(b.getAttribute('data-print-frame'));
    if (f && f.contentWindow) { f.contentWindow.focus(); f.contentWindow.print(); }
  });
  // <select data-autosubmit> sends its form as soon as it changes
  document.addEventListener('change', function (e) {
    if (e.target.matches && e.target.matches('select[data-autosubmit]') && e.target.form) { e.target.form.submit(); }
  });
  // <iframe data-autoheight> grows to fit its content (weekly report preview)
  document.querySelectorAll('iframe[data-autoheight]').forEach(function (f) {
    function fit() { try { f.style.height = f.contentDocument.documentElement.scrollHeight + 'px'; } catch (err) { /* can't read it, keep the css height */ } }
    f.addEventListener('load', fit);
    try { if (f.contentDocument && f.contentDocument.readyState === 'complete') { fit(); } } catch (err) {}
  });
})();

// what happens after a form passes all the checks above:
// - the button shows a spinner + what's happening ("Saving...", "Deleting...") so they know it's working
// - clicking again while it's sending does nothing (no double orders, no double reviews)
// - edit forms (data-edit) with nothing changed don't get sent at all, they just get told
// the server also ignores the same form twice (form_once in core.php), this is the friendly side of it
(function () {
  var VERBS = [[/^(save|update)/i, 'Saving'], [/^delete/i, 'Deleting'], [/^remove/i, 'Removing'], [/^clear/i, 'Clearing'], [/^add/i, 'Adding'],
    [/^create/i, 'Creating'], [/^log ?in|^sign ?in/i, 'Logging in'], [/^log ?out/i, 'Logging out'], [/^(send|resend|email)/i, 'Sending'],
    [/^apply/i, 'Applying'], [/^subscribe/i, 'Subscribing'], [/^change/i, 'Changing'], [/^place/i, 'Placing your order'], [/^(pay|retry)/i, 'Taking you to payment'],
    [/^upload/i, 'Uploading'], [/^(generate|regenerate|refresh)/i, 'Generating'], [/^reset/i, 'Resetting'], [/^(show|see|find|get)/i, 'Finding'],
    [/^(approve|publish)/i, 'Publishing'], [/^(hide|reject)/i, 'Hiding'], [/^reply|^post/i, 'Posting'], [/^(re)?order/i, 'Adding to your cart'], [/^move/i, 'Updating']];
  function verb(btn) {
    var t = (btn && (btn.value && btn.tagName === 'INPUT' ? btn.value : btn.textContent) || '').trim();
    for (var i = 0; i < VERBS.length; i++) if (VERBS[i][0].test(t)) return VERBS[i][1] + '...';
    return 'Sending...';
  }
  function snapshot(form) {                                     // everything the form would send, as one string
    var out = [];
    new FormData(form).forEach(function (v, k) {
      if (k === 'csrf_token' || k === 'form_once') return;
      out.push(k + '=' + (typeof v === 'string' ? v : (v.name ? v.name + ':' + v.size : '')));
    });
    return out.join('&');
  }
  function remember() { document.querySelectorAll('form[data-edit]').forEach(function (f) { f._start = snapshot(f); }); }
  // wait till every script has finished filling things in (autofill etc) before taking the "before" picture
  if (document.readyState === 'complete') setTimeout(remember, 0); else window.addEventListener('load', function () { setTimeout(remember, 0); });

  function buttons(form) {                                     // includes buttons outside the form linked with form="id"
    return Array.prototype.filter.call(form.elements, function (el) { return el.tagName === 'BUTTON' || el.type === 'submit'; });
  }
  function busy(form, btn) {
    form.dataset.sending = '1'; form.setAttribute('aria-busy', 'true');
    if (btn && !btn.classList.contains('is-loading') && btn.tagName === 'BUTTON') {
      btn._label = btn.innerHTML;
      btn.style.minWidth = btn.offsetWidth + 'px';             // so the button doesn't jump in size
      btn.innerHTML = '<span class="btn-spin" aria-hidden="true"></span>' + verb(btn);
      btn.classList.add('is-sending');
    }
    // disable the other buttons after the browser has packed up the form (disabling now would drop the clicked button's value)
    setTimeout(function () {
      Array.prototype.forEach.call(buttons(form), function (b) { if (!b.disabled) { b.disabled = true; b._autoOff = true; } });
    }, 0);
    // slow connection: tell them it's still going
    form._slow = setTimeout(function () { if (window.PookiesUI) PookiesUI.toast('Still working on it, please don\'t close this page...', 'info'); }, 8000);
    document.documentElement.classList.add('pk-navigating');
  }
  function unbusy(form) {
    delete form.dataset.sending; form.removeAttribute('aria-busy'); clearTimeout(form._slow);
    Array.prototype.forEach.call(buttons(form), function (b) {
      if (b._autoOff) { b.disabled = false; b._autoOff = false; }
      if (b._label !== undefined) { b.innerHTML = b._label; b._label = undefined; b.classList.remove('is-sending'); b.style.minWidth = ''; }
    });
    document.documentElement.classList.remove('pk-navigating');
  }

  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (e.defaultPrevented || !form.matches || (form.method || 'get').toLowerCase() !== 'post') return;   // ajax forms and searches handle themselves
    if (form.dataset.sending === '1') {
      e.preventDefault();
      if (window.PookiesUI) PookiesUI.toast('Hang on, that\'s already being sent.', 'info');
      return;
    }
    if (form.hasAttribute('data-edit') && form._start !== undefined && snapshot(form) === form._start) {
      e.preventDefault();
      if (window.PookiesUI) PookiesUI.toast('Nothing has changed, so there\'s nothing to save.', 'info');
      return;
    }
    busy(form, e.submitter || form.querySelector('button[type=submit], button:not([type])'));
    if (form.target && form.target !== '_self') setTimeout(function () { unbusy(form); }, 1500);   // opens somewhere else, so this page stays
  });

  // coming back with the back button: the page comes out of the cache still "sending", so reset it
  window.addEventListener('pageshow', function (e) {
    if (e.persisted) { document.querySelectorAll('form[data-sending]').forEach(unbusy); remember(); }
  });
  window.PookiesForms = { busy: busy, unbusy: unbusy, changed: function (f) { return snapshot(f) !== f._start; } };
})();
