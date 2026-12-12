// things slide in when you scroll to them, every time not just the first
// if someone has reduced motion on, it just shows everything
(function () {
  var items = document.querySelectorAll('.reveal');
  if (!items.length) return;
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (reduce || !('IntersectionObserver' in window)) {
    items.forEach(function (el) { el.classList.add('is-visible'); });
    return;
  }
  var io = new IntersectionObserver(function (entries) {
    entries.forEach(function (entry) {
      var el = entry.target;
      if (entry.isIntersecting) {
        // scrolling up -> slide down instead
        el.classList.toggle('from-above', entry.boundingClientRect.top < (entry.rootBounds ? entry.rootBounds.top : 0) + 10);
        el.classList.add('is-visible');
      } else if (entry.boundingClientRect.bottom < 0 || entry.boundingClientRect.top > window.innerHeight) {
        // off screen: reset it so it animates again
        el.classList.remove('is-visible');
      }
    });
  }, { threshold: 0.15, rootMargin: '0px 0px -60px 0px' });
  items.forEach(function (el) { io.observe(el); });
  window.PookiesReveal = { observe: function (el) { io.observe(el); } };
})();
