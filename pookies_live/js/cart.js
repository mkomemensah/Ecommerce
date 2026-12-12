// add to cart without reloading, the qty picker and the product photo gallery
// without js the forms still work normally
(function () {
  document.querySelectorAll('form.js-add-form').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      if (!window.fetch) return;
      e.preventDefault();
      var btn = form.querySelector('button[type=submit]'); var label = btn ? btn.innerHTML : '';
      if (btn) { btn.classList.add('is-loading'); btn.disabled = true; }
      fetch(form.action, { method: 'POST', body: new FormData(form), headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } })
        .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
        .then(function (res) {
          if (res.ok && res.j.ok) {
            PookiesUI.toast(res.j.message, 'success'); PookiesUI.setCartCount(res.j.cart_count);
            if (btn) { btn.classList.add('is-added'); btn.textContent = 'Added \u2713'; setTimeout(function () { btn.innerHTML = label; btn.classList.remove('is-added'); }, 1400); }
          } else { PookiesUI.toast(res.j.message || 'Could not add that item.', 'error'); if (btn) btn.innerHTML = label; }
        })
        .catch(function () { form.submit(); })
        .then(function () { if (btn) { btn.classList.remove('is-loading'); btn.disabled = false; } });
    });
  });

  document.querySelectorAll('.qty-picker').forEach(function (box) {
    var input = box.querySelector('input[type=number]');
    box.querySelectorAll('button[data-step]').forEach(function (b) {
      b.addEventListener('click', function () {
        var v = (parseInt(input.value, 10) || 1) + parseInt(b.dataset.step, 10);
        var max = parseInt(input.max, 10) || 99; input.value = Math.max(1, Math.min(max, v));
      });
    });
  });

  var main = document.getElementById('gallery-main');
  document.querySelectorAll('.gallery-thumbs .thumb').forEach(function (t) {
    t.addEventListener('click', function () { if (main) { main.src = t.dataset.src; } });
  });
})();
