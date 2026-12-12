// admin insight pages: puts a little round photo in front of cookie names
// only where the text starts with the name (not in the middle of sentences), photos come from #cookie-thumbs
(function () {
  var el = document.getElementById('cookie-thumbs'); if (!el) return;
  var map; try { map = JSON.parse(el.textContent); } catch (e) { return; }
  var names = Object.keys(map).sort(function (a, b) { return b.length - a.length; });   // longest first
  if (!names.length) return;
  var root = document.querySelector('.admin-main') || document.body;
  var SKIP = 'script, style, select, option, textarea, button, canvas, svg, code, pre, iframe, [data-no-thumbs]';

  function nameAtStart(text) {
    text = text.replace(/^[\s\d.#)]+/, '');                   // allow "1. Lucky Charm..." / "#2 ..."
    for (var i = 0; i < names.length; i++) { if (text.indexOf(names[i]) === 0) return names[i]; }
    return null;
  }
  var walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT), hits = [], t;
  while ((t = walker.nextNode())) {
    var name = nameAtStart(t.nodeValue); if (!name) continue;
    var parent = t.parentElement; if (!parent || parent.closest(SKIP)) continue;
    var para = parent.closest('p');
    if (para && para.textContent.trim().length > 70) continue;   // a sentence, not a label
    hits.push([t, name]);
  }
  function thumb(name) {
    var img = document.createElement('img');
    img.className = 'ck-thumb'; img.src = map[name]; img.alt = ''; img.width = 26; img.height = 26; img.decoding = 'async';
    img.addEventListener('error', function () { img.remove(); }, { once: true });
    return img;
  }
  hits.forEach(function (h) {
    var node = h[0], prev = node.previousSibling;
    while (prev && prev.nodeType === 3 && !prev.nodeValue.trim()) prev = prev.previousSibling;
    if (prev && prev.nodeType === 1 && prev.classList.contains('ck-thumb')) return;
    node.parentNode.insertBefore(thumb(h[1]), node);
    // for pairs like "Red Velvet + Pistachio Crunch" the second one gets a photo too
    var at = node.nodeValue.indexOf(' + ');
    if (at > -1) {
      var second = nameAtStart(node.nodeValue.slice(at + 3));
      if (second) { var rest = node.splitText(at + 3); rest.parentNode.insertBefore(thumb(second), rest); }
    }
  });
})();
