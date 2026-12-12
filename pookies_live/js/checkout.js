// checkout steps, live totals from the server and the coupon box
// the server works the total out again when they place the order
(function () {
  var form = document.getElementById('checkout-form');
  if (!form) return;
  var panels = Array.prototype.slice.call(form.querySelectorAll('.step-panel'));
  var labels = document.querySelectorAll('#steps li');
  var prev = document.getElementById('prev-step'), next = document.getElementById('next-step');
  var step = 1, total = panels.length;
  var csrf = (window.POOKIES && window.POOKIES.csrf) || '';

  function money(n) { return 'GHS ' + Number(n).toFixed(2); }

  function show(n) {
    step = n;
    panels.forEach(function (p) { p.hidden = Number(p.dataset.step) !== n; });
    labels.forEach(function (l) { var i = Number(l.dataset.stepLabel); l.classList.toggle('active', i === n); l.classList.toggle('done', i < n); });
    prev.hidden = n === 1; next.hidden = n === total;
    if (n === total) refreshReview();
    window.scrollTo({ top: form.offsetTop - 120, behavior: 'smooth' });
  }

  function valid(n) {
    var err = '';
    if (n === 1) {
      ['recipient_name', 'delivery_phone', 'address_line', 'zone_id'].forEach(function (id) { var el = document.getElementById(id); if (!el.value.trim()) err = 'Please complete the delivery address and choose a zone.'; });
      var ph = document.getElementById('delivery_phone').value.replace(/[\s\-()]/g, '');
      if (!err && !/^(?:\+?233|0)[235]\d{8}$/.test(ph)) err = 'Enter a valid Ghana phone number (0XXXXXXXXX or +233XXXXXXXXX).';
    }
    if (n === 2) {
      if (!document.getElementById('delivery_date').value) err = 'Please choose a delivery date.';
      else if (document.getElementById('date-message').textContent) err = document.getElementById('date-message').textContent;
      else if (!form.querySelector('input[name=slot_id]:checked')) err = 'Please choose an available time slot.';
    }
    if (err) { window.PookiesUI && PookiesUI.toast(err, 'error'); return false; }
    return true;
  }

  var codeEl = document.getElementById('coupon_code'), cm = document.getElementById('coupon-message');
  function couponMsg(text, ok, shopLink) {
    cm.className = (ok ? 'field-ok' : 'field-error') + ' small'; cm.textContent = text;
    // order too small for the code: link back to the shop, the code stays saved for when they come back
    if (shopLink) { var a = document.createElement('a'); a.className = 'co-link'; a.href = cm.dataset.shopUrl; a.textContent = 'Add more cookies'; cm.appendChild(document.createTextNode(' ')); cm.appendChild(a); }
  }

  // asks the server for the totals, code '' = no discount
  function fetchQuote(code) {
    var body = new URLSearchParams();
    body.set('csrf_token', csrf); body.set('zone_id', document.getElementById('zone_id').value); body.set('coupon_code', code);
    return fetch(form.dataset.quoteUrl, { method: 'POST', headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }, body: body })
      .then(function (r) { return r.json().catch(function () { return null; }); });
  }
  function good(q) { return q && q.ok !== false && isFinite(q.subtotal) && isFinite(q.total); }

  function quote(done) {
    // codes never have spaces so just take them out ("sweet 20" -> "SWEET20")
    var code = codeEl.value.replace(/\s+/g, '').toUpperCase();
    if (code !== codeEl.value) { codeEl.value = code; codeEl.dispatchEvent(new Event('input', { bubbles: true })); }
    if (code && !/^[A-Z0-9_-]+$/.test(code)) {
      couponMsg('Discount codes only have letters, numbers, - and _. Check the code and try again.', false);
      return fetchQuote('').then(function (q) { if (good(q)) paint(q, true); }).catch(function () {});
    }
    fetchQuote(code).then(function (q) {
      if (!good(q)) {
        // server said no before it even checked the code, so show why and put the totals back without a discount
        couponMsg((q && q.message) || 'Couldn\'t check that code right now, try again.', false);
        if (code) fetchQuote('').then(function (q2) { if (good(q2)) paint(q2, true); }).catch(function () {});
        return;
      }
      paint(q, false);
      if (done) done(q);
    }).catch(function () { couponMsg('Couldn\'t check that code, check your connection and try again.', false); });
  }

  // puts the totals on the page, keepMsg = leave the error that's already showing
  function paint(q, keepMsg) {
    document.getElementById('q-subtotal').textContent = money(q.subtotal);
    document.getElementById('q-discount').textContent = '-' + money(q.discount);
    document.getElementById('q-fee').textContent = money(q.delivery_fee);
    document.getElementById('q-total').textContent = money(q.total);
    var tb = document.getElementById('q-total-btn'); if (tb) tb.textContent = money(q.total);
    document.querySelector('.co-discount') && document.querySelector('.co-discount').classList.toggle('is-zero', !(q.discount > 0));
    if (keepMsg) return;
    if (codeEl.value.trim()) {
      if (q.coupon_error || !q.coupon_code) couponMsg(q.coupon_error || 'That discount code is not valid.', false, q.coupon_short != null);
      else couponMsg('Code ' + q.coupon_code + ' applied. You save ' + money(q.discount) + '.', true);
    } else { cm.textContent = ''; }
  }

  function refreshReview() {
    var z = document.getElementById('zone_id'), slot = form.querySelector('input[name=slot_id]:checked');
    var box = document.getElementById('review-delivery');
    if (!box) return;
    var slotLabel = slot ? slot.parentNode.querySelector('strong').textContent : '-';
    var v = function (id) { var el = document.getElementById(id); return el ? el.value.trim() : ''; };
    var d = v('delivery_date'), when = d ? new Date(d + 'T12:00:00').toLocaleDateString(undefined, { weekday: 'long', day: 'numeric', month: 'long' }) : '-';
    var zone = z && z.selectedIndex > 0 ? z.options[z.selectedIndex].text : '';
    var gift = document.getElementById('is_gift').checked ? '<div class="co-review-item"><span>Gift for</span><strong>' + escapeHtml(v('gift_recipient_name') || 'Someone special') + '</strong><button type="button" class="co-link" data-goto="1">Edit</button></div>' : '';
    box.innerHTML =
      '<div class="co-review-item"><span>Deliver to</span><strong>' + escapeHtml(v('recipient_name')) + ' &middot; ' + escapeHtml(v('delivery_phone')) + '</strong><small>' + escapeHtml([v('address_line'), v('area'), v('city')].filter(Boolean).join(', ')) + (zone ? ' &middot; ' + escapeHtml(zone.split(' - ')[0]) : '') + '</small><button type="button" class="co-link" data-goto="1">Edit</button></div>' +
      '<div class="co-review-item"><span>Arriving</span><strong>' + escapeHtml(when) + '</strong><small>' + escapeHtml(slotLabel) + '</small><button type="button" class="co-link" data-goto="2">Edit</button></div>' + gift;
    quote();
  }
  function escapeHtml(s) { var d = document.createElement('div'); d.textContent = s; return d.innerHTML; }
  window.CheckoutSteps = { refreshReview: refreshReview };

  document.getElementById('review-delivery').addEventListener('click', function (e) { var b = e.target.closest('[data-goto]'); if (b) show(Number(b.dataset.goto)); });
  next.addEventListener('click', function () { if (valid(step)) show(Math.min(total, step + 1)); });
  prev.addEventListener('click', function () { show(Math.max(1, step - 1)); });
  document.getElementById('apply-coupon').addEventListener('click', function (e) { e.preventDefault(); quote(); });   // with js off it's a normal submit the server handles
  codeEl.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); quote(); } });   // enter applies the code, doesn't submit the order
  document.getElementById('zone_id').addEventListener('change', function () { quote(); });

  var gift = document.getElementById('is_gift'), giftBox = document.getElementById('gift-fields');
  function toggleGift() { giftBox.hidden = !gift.checked; }
  gift.addEventListener('change', toggleGift); toggleGift();
  
  // keeps the delivery instructions and gift details if they go off to keep shopping and come back
  // saved in this browser tab only, cleared when the order is placed (if the server sends the form back with errors, it fills it in itself)
  (function () {
    var KEY = 'pookies_checkout_notes';
    var ids = ['instructions', 'is_gift', 'gift_recipient_name', 'gift_occasion', 'gift_message'];
    function read() { try { return JSON.parse(sessionStorage.getItem(KEY) || '{}'); } catch (e) { return {}; } }
    function save() {
      var d = {};
      ids.forEach(function (id) { var el = document.getElementById(id); if (el) d[id] = el.type === 'checkbox' ? el.checked : el.value; });
      try { sessionStorage.setItem(KEY, JSON.stringify(d)); } catch (e) {}
    }
    if (!form.hasAttribute('data-has-old')) {
      var d = read();
      ids.forEach(function (id) {
        var el = document.getElementById(id);
        if (!el || !(id in d)) return;
        if (el.type === 'checkbox') el.checked = !!d[id]; else el.value = d[id];
      });
      toggleGift();   // opens the gift box if the gift tick was restored
    }
    form.addEventListener('input', save);
    form.addEventListener('change', save);
    form.addEventListener('submit', function () { try { sessionStorage.removeItem(KEY); } catch (e) {} });
  })();

  var saved = document.getElementById('saved_address');
  if (saved) saved.addEventListener('change', function () {
    var o = saved.options[saved.selectedIndex]; if (!o.value) return;
    document.getElementById('recipient_name').value = o.dataset.recipient; document.getElementById('delivery_phone').value = o.dataset.phone;
    document.getElementById('address_line').value = o.dataset.line; document.getElementById('area').value = o.dataset.area || ''; document.getElementById('city').value = o.dataset.city || '';
    if (o.dataset.zone && o.dataset.zone !== '0') document.getElementById('zone_id').value = o.dataset.zone;
    quote();
  });

  form.addEventListener('submit', function (e) {
    if (!document.getElementById('confirm_all').checked) { e.preventDefault(); PookiesUI.toast('Please confirm your details first.', 'error'); return; }
    codeEl.value = codeEl.value.replace(/\s+/g, '').toUpperCase();
    var b = document.getElementById('place-order'); b.classList.add('is-loading'); b.textContent = 'Placing your order...';
  });

  document.documentElement.classList.add('js-steps');
  show(1);
})();
