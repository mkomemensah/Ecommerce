// business insights: checks every 30 seconds if anything happened (a payment, stock, an order moving)
// and only reloads when it did, keeping your place on the page. stops checking while the tab is hidden
(function () {
  'use strict';
  var head = document.querySelector('[data-insights-live]'); if (!head) return;
  var url = head.dataset.insightsLive, stamp = head.dataset.stamp, note = head.querySelector('[data-live-note]');
  var busy = false;

  // came back from a reload: put the scroll back where it was
  // (after everything has loaded, before that the page isn't tall enough to scroll back down)
  var back = function () { try { var y = sessionStorage.getItem('pookies-insights-y'); if (y !== null) { sessionStorage.removeItem('pookies-insights-y'); window.scrollTo({ top: parseInt(y, 10) || 0, behavior: 'instant' }); } } catch (e) {} };
  if (document.readyState === 'complete') { back(); } else { window.addEventListener('load', back); }

  function check() {
    if (busy || document.hidden) return;
    // don't reload while someone is typing or has a menu open
    var a = document.activeElement; if (a && /INPUT|SELECT|TEXTAREA/.test(a.tagName)) return;
    busy = true;
    fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, cache: 'no-store' })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (res.ok && res.stamp && res.stamp !== stamp) {
          if (note) note.textContent = 'updating...';
          try { sessionStorage.setItem('pookies-insights-y', String(window.scrollY)); } catch (e) {}
          location.reload();
        }
      })
      .catch(function () {})   // offline for a moment, just try again next time
      .then(function () { busy = false; });
  }
  setInterval(check, 30000);
  document.addEventListener('visibilitychange', function () { if (!document.hidden) check(); });   // back on the tab: check straight away
})();
