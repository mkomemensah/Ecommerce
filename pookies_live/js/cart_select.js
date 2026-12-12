// cart tick boxes: pick what to check out, select all, remove selected
// only ticked items get charged at checkout
(function () {
  var wrap = document.getElementById('cart-lines');
  if (!wrap) return;
  var url = wrap.dataset.selectUrl;
  var csrf = (window.POOKIES && window.POOKIES.csrf) || '';
  var all = document.getElementById('cart-all');
  var picks = Array.prototype.slice.call(wrap.querySelectorAll('.cart-pick'));
  var removeBtn = document.getElementById('remove-selected');
  var idsBox = document.getElementById('remove-selected-ids');
  var subEl = document.getElementById('sel-subtotal'), countEl = document.getElementById('sel-count'), pluralEl = document.getElementById('sel-plural');
  var noteEl = document.getElementById('sel-note'), checkout = document.getElementById('checkout-btn');
  var defaultNote = noteEl ? (picks.every(function (p) { return p.checked; }) ? noteEl.textContent : 'Delivery fee and discount codes are applied at checkout. Orders need 48 hours’ notice.') : '';

  function money(n) { return 'GHS ' + Number(n).toFixed(2); }

  // update the page straight away, the server confirms after
  function refreshUi() {
    var picked = picks.filter(function (p) { return p.checked; });
    var sum = 0, qty = 0;
    picks.forEach(function (p) {
      var line = p.closest('.cart-line');
      line.classList.toggle('is-checked', p.checked);
      if (p.checked) { sum += parseFloat(line.dataset.total) || 0; qty += parseInt(line.dataset.qty, 10) || 0; }
    });
    if (subEl) subEl.textContent = money(sum);
    var hint = document.getElementById('coupon-hint');
    if (hint) {   // keeps "add GHS x more to use CODE" right as they tick / untick
      var gap = Math.round((parseFloat(hint.dataset.min) - sum) * 100) / 100;
      hint.textContent = gap > 0 ? 'Add ' + money(gap) + ' more to use ' + hint.dataset.code + '.' : hint.dataset.code + ' will be applied at checkout.';
      hint.classList.toggle('is-met', gap <= 0);
    }
    if (countEl) countEl.textContent = qty;
    if (pluralEl) pluralEl.textContent = qty === 1 ? '' : 's';
    if (all) { all.checked = picked.length === picks.length; all.indeterminate = picked.length > 0 && picked.length < picks.length; }
    if (removeBtn) removeBtn.disabled = picked.length === 0;
    if (idsBox) idsBox.innerHTML = picked.map(function (p) { return '<input type="hidden" name="item_ids[]" value="' + parseInt(p.value, 10) + '">'; }).join('');
    if (noteEl) noteEl.textContent = picked.length < picks.length ? 'Only ticked items are checked out. The rest stay in your cart for later.' : defaultNote;
    if (checkout && checkout.tagName === 'A') {
      var off = picked.length === 0;
      checkout.classList.toggle('btn-disabled', off);
      if (off) { checkout.setAttribute('aria-disabled', 'true'); checkout.setAttribute('tabindex', '-1'); } else { checkout.removeAttribute('aria-disabled'); checkout.removeAttribute('tabindex'); }
      checkout.textContent = off ? 'Tick an item to check out' : 'Checkout (' + qty + ')';
    }
  }

  var timer = null, queue = {};
  function save(ids, selected) {
    ids.forEach(function (id) { queue[id] = selected; });
    clearTimeout(timer);
    timer = setTimeout(function () {
      var on = [], off = [];
      Object.keys(queue).forEach(function (id) { (queue[id] ? on : off).push(id); });
      queue = {};
      [[on, 'select'], [off, 'unselect']].forEach(function (pair) {
        if (!pair[0].length) return;
        var fd = new FormData(); fd.append('csrf_token', csrf); fd.append('op', pair[1]);
        pair[0].forEach(function (id) { fd.append('item_ids[]', id); });
        fetch(url, { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } })
          .then(function (r) { return r.json(); })
          .then(function (j) { if (j && j.subtotal_text && subEl) { subEl.textContent = j.subtotal_text; } })
          .catch(function () { window.PookiesUI && PookiesUI.toast('Could not save your selection. Please refresh the page.', 'error'); });
      });
    }, 250);
  }

  picks.forEach(function (p) { p.addEventListener('change', function () { refreshUi(); save([p.value], p.checked); }); });
  if (all) all.addEventListener('change', function () {
    picks.forEach(function (p) { p.checked = all.checked; });
    refreshUi(); save(picks.map(function (p) { return p.value; }), all.checked);
  });
  if (checkout) checkout.addEventListener('click', function (e) { if (checkout.classList.contains('btn-disabled')) e.preventDefault(); });
  refreshUi();
})();

// "See more" on long custom box contents: only shown when the text is really cut off
(function () {
  document.querySelectorAll('.box-contents').forEach(function (p) {
    p.classList.add('is-clamped');
    if (p.scrollHeight <= p.clientHeight + 1) { p.classList.remove('is-clamped'); return; }   // short enough, no button
    var b = document.createElement('button');
    b.type = 'button'; b.className = 'see-more'; b.textContent = 'See more';
    b.setAttribute('aria-expanded', 'false');
    b.addEventListener('click', function () {
      var open = p.classList.toggle('is-clamped') === false;
      b.textContent = open ? 'See less' : 'See more';
      b.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
    p.insertAdjacentElement('afterend', b);
  });
})();
