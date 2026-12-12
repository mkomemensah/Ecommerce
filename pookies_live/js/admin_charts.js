// draws every <canvas class="js-chart" data-chart='{...}'> with chart.js, in our pookies colours
(function () {
  var nodes = document.querySelectorAll('canvas.js-chart');
  if (!nodes.length) return;
  if (typeof Chart === 'undefined') {
    nodes.forEach(function (c) { var p = document.createElement('p'); p.className = 'chart-empty muted'; p.textContent = 'Charts need an internet connection to load Chart.js. The tables on this page show the same data.'; c.replaceWith(p); });
    return;
  }
  // chocolate, pink, caramel, sage, plum, blush, cocoa, teal
  var palette = ['#6B3E26', '#E9B6C8', '#C98B4E', '#7E9A3A', '#8A6FA8', '#F2A07B', '#3B2418', '#4A8BB0'];
  var INK = '#1F1612', MUTED = '#8A7468', GRID = 'rgba(36,26,21,.06)';
  var THUMBS = null; try { var tEl = document.getElementById('cookie-thumbs'); if (tEl) THUMBS = JSON.parse(tEl.textContent); } catch (e) {}   // cookie name => photo
  Chart.defaults.font.family = "'DM Sans', system-ui, sans-serif";
  Chart.defaults.font.size = 12;
  Chart.defaults.color = MUTED;
  Chart.defaults.plugins.legend.labels.usePointStyle = true;
  Chart.defaults.plugins.legend.labels.pointStyle = 'circle';
  Chart.defaults.plugins.legend.labels.boxWidth = 8;
  Chart.defaults.plugins.legend.labels.boxHeight = 8;
  Chart.defaults.plugins.legend.labels.padding = 16;
  Chart.defaults.plugins.tooltip.backgroundColor = INK;
  Chart.defaults.plugins.tooltip.padding = 10;
  Chart.defaults.plugins.tooltip.cornerRadius = 10;
  Chart.defaults.plugins.tooltip.titleFont = { weight: '600' };
  Chart.defaults.plugins.tooltip.boxPadding = 4;

  function hexA(hex, a) { var n = parseInt(hex.slice(1), 16); return 'rgba(' + (n >> 16 & 255) + ',' + (n >> 8 & 255) + ',' + (n & 255) + ',' + a + ')'; }
  var money = function (v) { return 'GHS ' + Number(v).toLocaleString(undefined, { maximumFractionDigits: 2 }); };
  var moneyShort = function (v) { v = Number(v); return 'GHS ' + (Math.abs(v) >= 1000 ? (v / 1000).toFixed(v % 1000 ? 1 : 0) + 'k' : v.toLocaleString(undefined, { maximumFractionDigits: 0 })); };

  nodes.forEach(function (canvas) {
    var cfg = JSON.parse(canvas.dataset.chart);
    var isPie = cfg.type === 'doughnut' || cfg.type === 'pie';
    var isLine = cfg.type === 'line';
    var single = cfg.datasets.length === 1;
    var ctx2d = canvas.getContext('2d');

    var datasets = cfg.datasets.map(function (d, i) {
      // skip the old black default so it uses our colours
      var color = (d.color && d.color.toLowerCase() !== '#111111' && d.color.toLowerCase() !== '#111') ? d.color : palette[i % palette.length];
      var o = { label: d.label, data: d.data, borderColor: color };
      if (isPie) {
        o.backgroundColor = cfg.labels.map(function (_, j) { return palette[j % palette.length]; });
        o.borderColor = '#fff'; o.borderWidth = 3; o.hoverOffset = 6;
      } else if (isLine) {
        var fillIt = single || i === 0;
        o.borderWidth = 2.5; o.tension = 0.4; o.cubicInterpolationMode = 'monotone';
        o.pointRadius = 0; o.pointHoverRadius = 5; o.pointHitRadius = 12;
        o.pointBackgroundColor = '#fff'; o.pointBorderColor = color; o.pointBorderWidth = 2;
        o.fill = fillIt ? 'origin' : false;
        if (fillIt) {
          var g = ctx2d.createLinearGradient(0, 0, 0, canvas.parentNode.clientHeight || 280);
          g.addColorStop(0, hexA(color, .22)); g.addColorStop(1, hexA(color, 0));
          o.backgroundColor = g;
        } else { o.backgroundColor = color; o.borderDash = [5, 4]; }
      } else { // bar
        o.backgroundColor = color;
        // biggest bar in full colour, the rest lighter, so the top one stands out
        if (single && !cfg.stacked) {
          var max = Math.max.apply(null, d.data.map(Number));
          o.backgroundColor = d.data.map(function (v) { return Number(v) === max ? color : hexA(color, .4); });
          o.hoverBackgroundColor = color;
        }
        o.borderWidth = 0; o.borderRadius = 8; o.borderSkipped = false;
        o.maxBarThickness = cfg.horizontal ? 22 : 34; o.categoryPercentage = .7; o.barPercentage = .9;
      }
      if (d.yAxisID) o.yAxisID = d.yAxisID;
      return o;
    });

    var options = {
      responsive: true, maintainAspectRatio: false, indexAxis: cfg.horizontal ? 'y' : 'x',
      interaction: { mode: isPie ? 'nearest' : 'index', intersect: isPie },
      layout: { padding: { top: 6, right: 6 } },
      plugins: {
        legend: { display: cfg.datasets.length > 1 || isPie, position: 'bottom', align: isPie ? 'center' : 'start' },
        tooltip: { callbacks: { label: function (ctx) {
          var v = isPie ? ctx.parsed : (cfg.horizontal ? ctx.parsed.x : ctx.parsed.y);
          var useMoney = cfg.money && ctx.dataset.yAxisID !== 'y1';
          return ' ' + (ctx.dataset.label ? ctx.dataset.label + ': ' : (isPie ? ctx.label + ': ' : '')) + (useMoney ? money(v) : v);
        } } }
      }
    };
    if (isPie) { options.cutout = '68%'; }
    else {
      // money on the number axis, names on the other (fixes the "0 / 1" labels on sideways bars)
      var valueAxis = { stacked: cfg.stacked, beginAtZero: true, border: { display: false }, grid: { color: GRID, drawTicks: false }, ticks: { padding: 8, maxTicksLimit: 6, precision: cfg.money ? undefined : 0, callback: function (v) { return cfg.money ? moneyShort(v) : v; } } };
      var catAxis = { stacked: cfg.stacked, border: { display: false }, grid: { display: false }, ticks: { padding: 6, autoSkip: true, maxRotation: 0, autoSkipPadding: 14, color: cfg.horizontal ? INK : MUTED } };
      options.scales = cfg.horizontal ? { x: valueAxis, y: catAxis } : { x: catAxis, y: valueAxis };
      var hasY1 = cfg.datasets.some(function (d) { return d.yAxisID === 'y1'; });
      if (hasY1) options.scales.y1 = { position: 'right', beginAtZero: true, border: { display: false }, grid: { drawOnChartArea: false }, ticks: { precision: 0, maxTicksLimit: 6 } };
    }
    // sideways cookie charts: put the cookie's photo next to its bar
    var plugins = [];
    if (cfg.horizontal && THUMBS && cfg.labels.some(function (l) { return THUMBS[l]; })) {
      options.scales.y.ticks.padding = 36;
      var imgs = {};
      cfg.labels.forEach(function (l) { if (THUMBS[l]) { var im = new Image(); im.onload = function () { if (chart) chart.draw(); }; im.src = THUMBS[l]; imgs[l] = im; } });
      plugins.push({ id: 'cookieThumbs', afterDraw: function (ch) {
        var y = ch.scales.y, ctx = ch.ctx, r = 12;
        ch.data.labels.forEach(function (l, i) {
          var im = imgs[l]; if (!im || !im.complete || !im.naturalWidth) return;
          var cy = y.getPixelForTick(i), cx = y.right - r - 6;
          ctx.save(); ctx.beginPath(); ctx.arc(cx, cy, r, 0, Math.PI * 2); ctx.closePath(); ctx.clip();
          var s = Math.min(im.naturalWidth, im.naturalHeight);
          ctx.drawImage(im, (im.naturalWidth - s) / 2, (im.naturalHeight - s) / 2, s, s, cx - r, cy - r, r * 2, r * 2);
          ctx.restore();
          ctx.beginPath(); ctx.arc(cx, cy, r, 0, Math.PI * 2); ctx.lineWidth = 2; ctx.strokeStyle = '#fff'; ctx.stroke();
        });
      } });
    }
    var chart = new Chart(canvas, { type: cfg.type, data: { labels: cfg.labels, datasets: datasets }, options: options, plugins: plugins });
  });
})();
