// delivery date + time slot picker
// same rules as the server, php checks it again anyway
(function () {
  var form = document.getElementById('checkout-form');
  if (!form) return;
  var dateEl = document.getElementById('delivery_date');
  var slotsEl = document.getElementById('slots');
  var msg = document.getElementById('date-message');
  var pref = document.getElementById('slot_pref');
  var blocked = [];
  try { blocked = JSON.parse(form.dataset.blocked || '[]'); } catch (e) {}

  function esc(s) { var d = document.createElement('div'); d.textContent = s; return d.innerHTML; }

  function load(date) {
    msg.textContent = '';
    if (!date) return;
    if (date < form.dataset.earliest) {
      msg.textContent = 'We need at least ' + form.dataset.lead + ' hours\' notice. Please choose ' + form.dataset.earliest + ' or later.';
    } else if (blocked.indexOf(date) !== -1) {
      msg.textContent = 'We don\'t deliver on that date (closed or non-delivery day). Please choose another.';
    }
    fetch(form.dataset.availUrl + '?date=' + encodeURIComponent(date), { headers: { 'Accept': 'application/json' } })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        var html = '<legend>Time slot</legend>';
        data.slots.forEach(function (s) {
          html += '<label class="slot ' + (s.available ? '' : 'is-off') + '"><input type="radio" name="slot_id" value="' + s.id + '" ' + (s.available ? '' : 'disabled') + '> <span><strong>' + esc(s.label) + '</strong>' +
            (s.available ? '<small>' + s.left + ' spot' + (s.left === 1 ? '' : 's') + ' left</small>' : '<small>' + esc(s.reason || 'Unavailable') + '</small>') + '</span></label>';
        });
        slotsEl.innerHTML = html;
        var want = pref && pref.value;
        if (want) { var r = slotsEl.querySelector('input[value="' + want + '"]:not([disabled])'); if (r) r.checked = true; }
        if (window.CheckoutSteps) window.CheckoutSteps.refreshReview();
      })
      .catch(function () { slotsEl.innerHTML = '<legend>Time slot</legend><p class="field-error">Could not load time slots. Please try again.</p>'; });
  }

  dateEl.addEventListener('change', function () { if (pref) pref.value = ''; load(dateEl.value); });
  var btn = document.getElementById('use-earliest');
  if (btn) btn.addEventListener('click', function () { dateEl.value = btn.dataset.date; if (pref) pref.value = btn.dataset.slot; load(dateEl.value); });
  if (dateEl.value) load(dateEl.value);
})();
