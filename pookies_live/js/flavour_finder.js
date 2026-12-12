// flavour finder quiz: one question at a time with a progress bar, skips questions that don't apply
(function () {
  var form = document.getElementById('ff-form');
  if (!form) return;
  var steps = Array.prototype.slice.call(form.querySelectorAll('.ff-step'));
  var bar = document.getElementById('ff-bar'), count = document.getElementById('ff-count');
  var next = document.getElementById('ff-next'), prev = document.getElementById('ff-prev'), submit = document.getElementById('ff-submit');
  var idx = 0;
  document.documentElement.classList.add('js-ff');

  function skipped(step) {
    var k = step.dataset.skipKey; if (!k) return false;
    var chosen = form.querySelector('input[name="' + k + '"]:checked');
    return chosen && chosen.value === step.dataset.skipVal;
  }
  function visible() { return steps.filter(function (s) { return !skipped(s); }); }

  function render() {
    var vis = visible(); var cur = steps[idx];
    if (skipped(cur)) { var any = form.querySelector('input[name="' + cur.dataset.key + '"][value="any"]'); if (any) any.checked = true; }
    steps.forEach(function (s, i) { s.hidden = i !== idx; });
    var pos = Math.max(0, vis.indexOf(cur)) + 1;
    bar.style.width = (pos / vis.length * 100) + '%';
    count.textContent = 'Question ' + pos + ' of ' + vis.length;
    prev.hidden = idx === 0;
    var isLast = vis.indexOf(cur) === vis.length - 1;
    next.hidden = isLast; submit.hidden = !isLast;
  }
  function go(dir) {
    var n = idx + dir;
    while (n >= 0 && n < steps.length && skipped(steps[n])) { var any = form.querySelector('input[name="' + steps[n].dataset.key + '"][value="any"]'); if (any) any.checked = true; n += dir; }
    if (n < 0 || n >= steps.length) return;
    idx = n; render();
  }
  next.addEventListener('click', function () {
    if (!steps[idx].querySelector('input:checked')) { window.PookiesUI && PookiesUI.toast('Please choose an option to continue.', 'error'); return; }
    go(1);
  });
  prev.addEventListener('click', function () { go(-1); });
  steps.forEach(function (s) {
    s.addEventListener('change', function () { if (s.dataset.key !== 'occasion') setTimeout(function () { if (!next.hidden) go(1); }, 250); });
  });
  form.addEventListener('submit', function (e) {
    for (var i = 0; i < steps.length; i++) {
      if (!skipped(steps[i]) && !steps[i].querySelector('input:checked')) { e.preventDefault(); idx = i; render(); PookiesUI.toast('Please answer this question first.', 'error'); return; }
    }
    submit.classList.add('is-loading');
  });
  render();
})();
