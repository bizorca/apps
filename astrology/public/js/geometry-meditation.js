/*
 * SacredMeditation: a slow compass-and-straightedge drawing to breathe with.
 *
 *   SacredMeditation.mount(el, {
 *     figure:  'flower-of-life',   // vesica-piscis | seed-of-life | flower-of-life | metatrons-cube | golden-spiral
 *     breath:  true,               // start with the breath pacer on (draw on the inhale, rest on the exhale)
 *     bpm:     5,                  // breaths per minute: 4, 5, or 6
 *     speed:   1,                  // free-drawing speed: 0.5, 1, or 2
 *     theme:   'auto',             // 'light' | 'dark' | 'auto'
 *     figures: <?= json_encode(as_geo_figures()) ?>,  // optional captions + history (includes/geometry-content.php)
 *     chooser: true,               // show the figure picker
 *     reducedMotion: undefined     // force on/off; default follows prefers-reduced-motion
 *   });
 *
 * Plain JS + SVG. Every line is drawn with stroke-dashoffset on a path with
 * pathLength=1, so pause, speed, and breath mode just move one clock. Under
 * prefers-reduced-motion nothing animates: the finished figure shows, with a
 * step-through. Returns {destroy(), setFigure(slug)}.
 */
(function (global) {
  'use strict';

  var NS = 'http://www.w3.org/2000/svg';
  var PHI = (1 + Math.sqrt(5)) / 2;
  var RAD = Math.PI / 180;
  var SLUGS = ['vesica-piscis', 'seed-of-life', 'flower-of-life', 'metatrons-cube', 'golden-spiral'];

  // ------------------------------------------------------------ primitives
  function L(x1, y1, x2, y2, cls) { return {t: 'line', x1: x1, y1: y1, x2: x2, y2: y2, cls: cls || 'main'}; }
  function A(cx, cy, r, a0, a1, cls) { return {t: 'arc', cx: cx, cy: cy, r: r, a0: a0, a1: a1, cls: cls || 'main'}; }
  function C(cx, cy, r, a0, cls) { return A(cx, cy, r, a0, a0 + 360, cls); }
  function D(x, y, cls) { return {t: 'dot', x: x, y: y, cls: cls || 'mark'}; }
  function T(x, y, text) { return {t: 'label', x: x, y: y, text: text}; }
  function F(d, cls) { return {t: 'fill', d: d, cls: cls || 'fill'}; }
  function beat(prims, seq) { return {prims: prims, seq: seq == null ? prims.length <= 3 : seq}; }
  function each(arr, fn) { return arr.map(fn); }
  function pol(r, deg) { return [r * Math.cos(deg * RAD), r * Math.sin(deg * RAD)]; }
  function angTo(from, to) { return Math.atan2(to[1] - from[1], to[0] - from[0]) / RAD; }

  // ------------------------------------------------------------ figures
  function vesica() {
    var a = [-30, 0], b = [30, 0], r = 60, h = r * Math.sin(60 * RAD);
    var c = [0, -h], d = [0, h];
    var lens = 'M0 ' + (-h) + 'A60 60 0 0 1 0 ' + h + 'A60 60 0 0 1 0 ' + (-h) + 'Z';
    return [
      [beat([L(a[0], a[1], b[0], b[1])]), beat([D(a[0], a[1]), T(-38, 14, 'A'), D(b[0], b[1]), T(34, 14, 'B')])],
      [beat([C(a[0], a[1], r, 0)])],
      [beat([C(b[0], b[1], r, 180)])],
      [beat([D(c[0], c[1]), T(-4, -h - 7, 'C')]), beat([L(c[0], c[1], a[0], a[1]), L(c[0], c[1], b[0], b[1])])],
      [beat([F(lens), L(c[0], c[1], d[0], d[1], 'gold'), D(d[0], d[1])], false)]
    ];
  }

  function ringCircles(n, dist, r, startDeg) {
    var out = [];
    for (var k = 0; k < n; k++) {
      var p = pol(dist, startDeg + k * 360 / n);
      out.push(beat([C(p[0], p[1], r, angTo(p, [0, 0]))]));
    }
    return out;
  }

  function seed() {
    var r = 34, p0 = pol(r, -90);
    var rest = ringCircles(6, r, r, -90).slice(1);
    return [
      [beat([C(0, 0, r, -90)])],
      [beat([D(p0[0], p0[1]), C(p0[0], p0[1], r, 90)])],
      rest,
      [beat([C(0, 0, 2 * r, -90, 'gold')])]
    ];
  }

  function flower() {
    var r = 26;
    return [
      [beat([C(0, 0, r, -90)])],
      ringCircles(6, r, r, -90),
      ringCircles(6, Math.sqrt(3) * r, r, -60),
      ringCircles(6, 2 * r, r, -90),
      [beat([C(0, 0, 3 * r, -90, 'gold')]), beat([C(0, 0, 3 * r + 5, -90, 'gold')])]
    ];
  }

  function metatron() {
    var r = 17, pts = [[0, 0]], k;
    for (k = 0; k < 6; k++) pts.push(pol(2 * r, -90 + 60 * k));
    for (k = 0; k < 6; k++) pts.push(pol(4 * r, -90 + 60 * k));
    var used = {}, key = function (i, j) { return Math.min(i, j) + '-' + Math.max(i, j); };
    var ln = function (i, j, cls) { used[key(i, j)] = 1; return L(pts[i][0], pts[i][1], pts[j][0], pts[j][1], cls); };
    var outerHex = [], innerHex = [], spokes = [], outerStar = [], innerStar = [], rest = [];
    for (k = 0; k < 6; k++) {
      outerHex.push(ln(7 + k, 7 + (k + 1) % 6));
      innerHex.push(ln(1 + k, 1 + (k + 1) % 6));
    }
    for (k = 1; k <= 12; k++) spokes.push(ln(0, k));
    for (k = 0; k < 6; k++) {
      outerStar.push(ln(7 + k, 7 + (k + 2) % 6));
      innerStar.push(ln(1 + k, 1 + (k + 2) % 6));
    }
    for (var i = 0; i < 13; i++) for (var j = i + 1; j < 13; j++) if (!used[key(i, j)]) rest.push(ln(i, j));
    var restBeats = [];
    for (k = 0; k < rest.length; k += 7) restBeats.push(beat(rest.slice(k, k + 7), false));
    var cube = [];
    for (k = 0; k < 6; k++) cube.push(L(pts[7 + k][0], pts[7 + k][1], pts[7 + (k + 1) % 6][0], pts[7 + (k + 1) % 6][1], 'gold'));
    [8, 10, 12].forEach(function (p) { cube.push(L(0, 0, pts[p][0], pts[p][1], 'gold')); });
    return [
      [beat([C(0, 0, r, -90)])],
      ringCircles(6, 2 * r, r, -90),
      ringCircles(6, 4 * r, r, -90),
      [beat(outerHex, false), beat(innerHex, false)],
      [beat(spokes, false), beat(outerStar, false), beat(innerStar, false)].concat(restBeats),
      [beat(cube, false)]
    ];
  }

  function golden() {
    var s = 100, w = PHI * s, x0 = -w / 2, y0 = -s / 2;
    var m = [x0 + s / 2, y0 + s], cTop = [x0 + s, y0], rr = Math.hypot(s / 2, s);
    var e = [m[0] + rr, y0 + s];
    var square = [L(x0, y0 + s, x0 + s, y0 + s), L(x0 + s, y0 + s, x0 + s, y0), L(x0 + s, y0, x0, y0), L(x0, y0, x0, y0 + s)];
    // successive squares and quarter arcs (screen coords, y down; angles grow clockwise)
    var rect = {x: x0, y: y0, w: w, h: s}, lines = [], arcs = [];
    for (var i = 0; i < 8; i++) {
      var d = i % 4, side, cx, cy;
      if (d === 0) { side = rect.h; cx = rect.x + side; cy = rect.y + side;
        if (i) lines.push(L(rect.x + side, rect.y, rect.x + side, rect.y + rect.h));
        rect = {x: rect.x + side, y: rect.y, w: rect.w - side, h: rect.h};
      } else if (d === 1) { side = rect.w; cx = rect.x; cy = rect.y + side;
        lines.push(L(rect.x, rect.y + side, rect.x + rect.w, rect.y + side));
        rect = {x: rect.x, y: rect.y + side, w: rect.w, h: rect.h - side};
      } else if (d === 2) { side = rect.h; cx = rect.x + rect.w - side; cy = rect.y;
        lines.push(L(cx, rect.y, cx, rect.y + rect.h));
        rect = {x: rect.x, y: rect.y, w: rect.w - side, h: rect.h};
      } else { side = rect.w; cx = rect.x + side; cy = rect.y + rect.h - side;
        lines.push(L(rect.x, cy, rect.x + rect.w, cy));
        rect = {x: rect.x, y: rect.y, w: rect.w, h: rect.h - side};
      }
      arcs.push(A(cx, cy, side, 180 + 90 * d, 270 + 90 * d, 'gold'));
    }
    var lineBeats = [];
    for (var k = 0; k < lines.length; k += 2) lineBeats.push(beat(lines.slice(k, k + 2), true));
    return [
      [beat(square, true)],
      [beat([D(m[0], m[1]), L(m[0], m[1], cTop[0], cTop[1], 'aux')])],
      [beat([L(x0 + s, y0 + s, e[0] + 6, y0 + s, 'guide'), A(m[0], m[1], rr, angTo(m, cTop), 0, 'aux'), D(e[0], e[1])])],
      [beat([L(e[0], e[1], e[0], y0), L(e[0], y0, x0 + s, y0)])],
      lineBeats,
      arcs.map(function (a) { return beat([a]); })
    ];
  }

  var FIGS = {
    'vesica-piscis': {name: 'Vesica Piscis', build: vesica, steps: [
      'Draw a straight line. Call its ends A and B.',
      'Set the compass point on A, open it to B, and draw a circle.',
      'Move the point to B, keep the same opening, and draw a second circle.',
      'Join the top crossing point to A and to B. You have drawn an equilateral triangle, the first proposition in Euclid.',
      'The almond-shaped overlap of the two circles is the vesica piscis.']},
    'seed-of-life': {name: 'Seed of Life', build: seed, steps: [
      'Draw one circle.',
      'Put the compass point anywhere on that circle and draw a second circle the same size.',
      'Move the point to where the circles cross and draw again. Keep walking around.',
      'Six circles now ring the first. Draw a larger circle around them all.']},
    'flower-of-life': {name: 'Flower of Life', build: flower, steps: [
      'Begin with one circle.',
      'Walk the compass around it to make six more. That is the Seed of Life.',
      'Set the point on each outer crossing and draw six more circles.',
      'Do the same at the next row of crossings: six more, nineteen circles in all.',
      'Two rings around the outside frame the Flower of Life.']},
    'metatrons-cube': {name: 'Metatron’s Cube', build: metatron, steps: [
      'Draw one circle in the center.',
      'Draw six circles of the same size around it, each just touching it.',
      'Draw six more circles beyond those, on the same lines out from the center. Thirteen circles in all.',
      'Join the outer six centers into a hexagon, then do the same with the inner six.',
      'Now connect every center to every other center. Seventy-eight lines in all.',
      'Look for the cube: a hexagon with three lines meeting in the middle.']},
    'golden-spiral': {name: 'Golden Spiral', build: golden, steps: [
      'Draw a square.',
      'Find the middle of the bottom side and draw a line from there to the top corner on the far side.',
      'Set the compass on that midpoint, open it to the corner, and swing an arc down to the extended base line.',
      'Close the long rectangle. Its sides are in the golden ratio, about 1 to 1.618.',
      'Cut a square from what is left over, then another from what remains. Each leftover piece is a smaller golden rectangle.',
      'Draw a quarter circle in each square. Together they make the golden spiral.']}
  };

  // ------------------------------------------------------------ styles
  var CSS = [
    '.sm-med{--sm-bg:#fbf5ea;--sm-ink:#8a4317;--sm-guide:#cdb89a;--sm-gold:#b08a35;--sm-text:#3a2a20;--sm-muted:#7a6a5c;',
    '--sm-btn:#fffaf2;--sm-line:#ead9c6;--sm-fill:rgba(184,150,62,.22);',
    'background:var(--sm-bg);color:var(--sm-text);border:1px solid var(--sm-line);border-radius:18px;padding:16px;',
    'font-family:inherit;line-height:1.5;box-sizing:border-box;transition:background .6s,color .6s}',
    '.sm-med *{box-sizing:border-box}',
    '.sm-med.sm-dark{--sm-bg:#14153a;--sm-ink:#f0d9a8;--sm-guide:#4b4d85;--sm-gold:#e8c070;--sm-text:#efe6d6;--sm-muted:#aaa3c2;',
    '--sm-btn:#1f2152;--sm-line:#2c2e64;--sm-fill:rgba(232,192,112,.18)}',
    '.sm-top{display:flex;flex-wrap:wrap;gap:8px 12px;align-items:center;justify-content:space-between;margin-bottom:8px}',
    '.sm-title{font-size:20px;font-weight:700;margin:0}',
    '.sm-stage{position:relative;width:100%;max-width:560px;margin:0 auto;aspect-ratio:1/1}',
    '.sm-stage svg{width:100%;height:100%;display:block}',
    '.sm-main{fill:none;stroke:var(--sm-ink);stroke-width:.85;stroke-linecap:round;stroke-linejoin:round}',
    '.sm-guide{fill:none;stroke:var(--sm-guide);stroke-width:.6;stroke-linecap:round;stroke-dasharray:2 2}',
    '.sm-aux{fill:none;stroke:var(--sm-muted);stroke-width:.65;stroke-linecap:round;stroke-opacity:.8}',
    '.sm-gold{fill:none;stroke:var(--sm-gold);stroke-width:1.2;stroke-linecap:round}',
    '.sm-fill{fill:var(--sm-fill);stroke:none}',
    '.sm-mark{fill:var(--sm-ink)}',
    '.sm-label{fill:var(--sm-muted);font-size:9px;font-family:Georgia,serif;font-style:italic}',
    '.sm-tool line{stroke:var(--sm-muted);stroke-width:.5;stroke-opacity:.7}',
    '.sm-tool .sm-needle{fill:none;stroke:var(--sm-muted);stroke-width:.6}',
    '.sm-tool .sm-tip{fill:var(--sm-gold)}',
    '.sm-tool .sm-edge{stroke:var(--sm-guide);stroke-width:3;stroke-opacity:.35;stroke-linecap:round}',
    '.sm-breath{position:absolute;right:4px;bottom:4px;display:flex;align-items:center;gap:8px;font-size:13px;color:var(--sm-muted);pointer-events:none}',
    '.sm-orb{width:28px;height:28px;border-radius:50%;background:var(--sm-gold);opacity:.55;transform:scale(.45);will-change:transform}',
    '.sm-caption{min-height:3.2em;text-align:center;margin:8px auto 4px;max-width:560px;font-size:15px}',
    '.sm-caption small{display:block;color:var(--sm-muted);font-size:12px;letter-spacing:.06em;text-transform:uppercase}',
    '.sm-controls{display:flex;flex-wrap:wrap;gap:8px;justify-content:center;align-items:center;margin-top:6px}',
    '.sm-med button,.sm-med select{font:inherit;font-size:14px;color:var(--sm-text);background:var(--sm-btn);border:1px solid var(--sm-line);',
    'border-radius:999px;padding:6px 14px;cursor:pointer;min-height:36px}',
    '.sm-med select{border-radius:10px;padding:6px 10px}',
    '.sm-med button:focus-visible,.sm-med select:focus-visible{outline:2px solid var(--sm-gold);outline-offset:2px}',
    '.sm-med button[aria-pressed="true"]{border-color:var(--sm-gold);box-shadow:0 0 0 1px var(--sm-gold) inset}',
    '.sm-med .sm-primary{background:var(--sm-ink);color:var(--sm-bg);border-color:var(--sm-ink);font-weight:600}',
    '.sm-med label{font-size:13px;color:var(--sm-muted);display:inline-flex;align-items:center;gap:6px}',
    '.sm-history{max-width:640px;margin:14px auto 0;font-size:15px;border-top:1px solid var(--sm-line);padding-top:10px}',
    '.sm-history summary{cursor:pointer;font-weight:600}',
    '.sm-history p{margin:8px 0}',
    '.sm-history .sm-modern{color:var(--sm-muted);font-size:14px;border-left:3px solid var(--sm-gold);padding-left:10px}',
    '.sm-hidden{display:none!important}',
    '.sm-med:fullscreen{border-radius:0;border:0;display:flex;flex-direction:column;justify-content:center;padding:16px;overflow:auto}',
    '.sm-med:fullscreen .sm-stage{max-width:min(92vw,78vh);width:min(92vw,78vh)}',
    '.sm-med:fullscreen .sm-history{display:none}'
  ].join('');

  function injectCSS() {
    if (document.getElementById('sm-med-css')) return;
    var s = document.createElement('style');
    s.id = 'sm-med-css';
    s.textContent = CSS;
    document.head.appendChild(s);
  }

  function svgEl(name, attrs, parent) {
    var e = document.createElementNS(NS, name);
    for (var k in attrs) e.setAttribute(k, attrs[k]);
    if (parent) parent.appendChild(e);
    return e;
  }

  function arcPath(p) {
    var span = p.a1 - p.a0, d = '', a = p.a0;
    // split into pieces of at most 180 degrees so every piece is a simple arc
    var pieces = Math.ceil(Math.abs(span) / 180 - 1e-9), step = span / pieces;
    var pt = function (deg) { return (p.cx + p.r * Math.cos(deg * RAD)).toFixed(3) + ' ' + (p.cy + p.r * Math.sin(deg * RAD)).toFixed(3); };
    d = 'M' + pt(a);
    for (var i = 0; i < pieces; i++) {
      a += step;
      d += 'A' + p.r + ' ' + p.r + ' 0 0 1 ' + pt(a);
    }
    return d;
  }

  function ease(x) { return 0.5 - 0.5 * Math.cos(Math.PI * Math.max(0, Math.min(1, x))); }

  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) {
      return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;'}[c];
    });
  }

  // ------------------------------------------------------------ mount
  function mount(root, opts) {
    opts = opts || {};
    injectCSS();
    var text = opts.figures || {};
    var reduce = opts.reducedMotion != null ? !!opts.reducedMotion :
      !!(global.matchMedia && global.matchMedia('(prefers-reduced-motion: reduce)').matches);
    var dark = opts.theme === 'dark' || (opts.theme !== 'light' && global.matchMedia &&
      global.matchMedia('(prefers-color-scheme: dark)').matches);
    var state = {
      slug: FIGS[opts.figure] ? opts.figure : 'flower-of-life',
      breath: !reduce && !!opts.breath,
      bpm: [4, 5, 6].indexOf(+opts.bpm) >= 0 ? +opts.bpm : 5,
      speed: [0.5, 1, 2].indexOf(+opts.speed) >= 0 ? +opts.speed : 1,
      playing: false, beat: 0, prog: 0, hold: 0, breathT: 0, done: false, viewStep: -1
    };

    var wrap = document.createElement('div');
    wrap.className = 'sm-med' + (dark ? ' sm-dark' : '');
    var chooser = opts.chooser === false ? '' :
      '<label>Figure <select class="sm-fig">' + SLUGS.map(function (s) {
        return '<option value="' + s + '">' + esc((text[s] && text[s].name) || FIGS[s].name) + '</option>';
      }).join('') + '</select></label>';
    wrap.innerHTML =
      '<div class="sm-top"><h3 class="sm-title"></h3>' + chooser + '</div>' +
      '<div class="sm-stage"><svg viewBox="-110 -110 220 220" role="img"></svg>' +
        '<div class="sm-breath sm-hidden" aria-hidden="true"><span class="sm-breath-text"></span><span class="sm-orb"></span></div></div>' +
      '<p class="sm-caption" aria-live="polite"></p>' +
      '<div class="sm-controls">' +
        (reduce
          ? '<button type="button" class="sm-primary sm-step-start">Step through</button>' +
            '<button type="button" class="sm-prev">Previous</button><button type="button" class="sm-next">Next</button>' +
            '<button type="button" class="sm-finish">Show finished</button>'
          : '<button type="button" class="sm-primary sm-play">Play</button>' +
            '<button type="button" class="sm-restart">Restart</button>' +
            '<button type="button" class="sm-breath-btn" aria-pressed="false">Breath pacer</button>' +
            '<label class="sm-bpm-wrap">Breaths <select class="sm-bpm"><option value="4">4 a minute</option><option value="5">5 a minute</option><option value="6">6 a minute</option></select></label>' +
            '<label class="sm-speed-wrap">Speed <select class="sm-speed"><option value="0.5">Slow</option><option value="1">Gentle</option><option value="2">Brisk</option></select></label>') +
        '<button type="button" class="sm-theme"></button>' +
        '<button type="button" class="sm-fs">Full screen</button>' +
      '</div>' +
      '<details class="sm-history"></details>';
    root.innerHTML = '';
    root.appendChild(wrap);

    var $ = function (sel) { return wrap.querySelector(sel); };
    var svg = $('svg'), caption = $('.sm-caption'), titleEl = $('.sm-title'), hist = $('.sm-history');
    var breathBox = $('.sm-breath'), orb = $('.sm-orb'), breathText = $('.sm-breath-text');
    var drawG = svgEl('g', {}, svg), toolG = svgEl('g', {'class': 'sm-tool'}, svg);
    var edge = svgEl('line', {'class': 'sm-edge'}, toolG);
    var leg = svgEl('line', {}, toolG);
    var needle = svgEl('circle', {'class': 'sm-needle', r: 1.6}, toolG);
    var tip = svgEl('circle', {'class': 'sm-tip', r: 1.5}, toolG);

    var fig, steps, beats, prims;

    function captionsFor(slug) {
      var t = text[slug], own = FIGS[slug].steps;
      return (t && t.steps && t.steps.length === own.length) ? t.steps : own;
    }

    function load(slug) {
      state.slug = slug;
      fig = FIGS[slug];
      steps = fig.build();
      beats = []; prims = [];
      while (drawG.firstChild) drawG.removeChild(drawG.firstChild);
      steps.forEach(function (bs, si) {
        bs.forEach(function (b) {
          var bi = beats.length;
          beats.push({step: si, seq: b.seq, n: b.prims.length});
          b.prims.forEach(function (p, slot) {
            p.beat = bi; p.slot = slot;
            if (p.t === 'line' || p.t === 'arc') {
              p.el = svgEl('path', {'class': 'sm-' + p.cls, d: p.t === 'line'
                ? 'M' + p.x1 + ' ' + p.y1 + 'L' + p.x2 + ' ' + p.y2 : arcPath(p), pathLength: 1,
                'stroke-dasharray': '1 2', 'stroke-dashoffset': 1, opacity: 0}, drawG);
            } else if (p.t === 'dot') {
              p.el = svgEl('circle', {'class': 'sm-' + p.cls, cx: p.x, cy: p.y, r: 1.6, opacity: 0}, drawG);
            } else if (p.t === 'label') {
              p.el = svgEl('text', {'class': 'sm-label', x: p.x, y: p.y, opacity: 0}, drawG);
              p.el.textContent = p.text;
            } else if (p.t === 'fill') {
              p.el = svgEl('path', {'class': 'sm-' + p.cls, d: p.d, opacity: 0}, drawG);
              drawG.insertBefore(p.el, drawG.firstChild);
            }
            p.last = -1;
            prims.push(p);
          });
        });
      });
      var name = (text[slug] && text[slug].name) || fig.name;
      titleEl.textContent = name;
      svg.setAttribute('aria-label', name + ', drawn with compass and straightedge');
      var sel = $('.sm-fig');
      if (sel) sel.value = slug;
      var t = text[slug];
      if (t && (t.history || t.modern_note) && opts.showHistory !== false) {
        hist.classList.remove('sm-hidden');
        hist.innerHTML = '<summary>About this figure</summary>' +
          (t.history || []).map(function (p) { return '<p>' + esc(p) + '</p>'; }).join('') +
          (t.modern_note ? '<p class="sm-modern">' + esc(t.modern_note) + '</p>' : '');
      } else {
        hist.classList.add('sm-hidden');
      }
      state.beat = 0; state.prog = 0; state.hold = 0; state.breathT = 0; state.done = false;
      if (reduce) { state.beat = beats.length; state.viewStep = -1; }
      render();
    }

    function primProgress(p) {
      if (p.beat < state.beat) return 1;
      if (p.beat > state.beat) return 0;
      var b = beats[p.beat];
      if (b.seq) return ease(state.prog * b.n - p.slot);
      return ease(state.prog);
    }

    function render() {
      var active = null;
      for (var i = 0; i < prims.length; i++) {
        var p = prims[i], v = primProgress(p);
        if (p.beat === state.beat && v > 0 && v < 1 && (beats[p.beat].seq || beats[p.beat].n === 1)) active = p;
        if (Math.abs(v - p.last) < 1e-4) continue;
        p.last = v;
        if (p.t === 'line' || p.t === 'arc') {
          p.el.setAttribute('stroke-dashoffset', (1 - v).toFixed(4));
          p.el.setAttribute('opacity', v > 0 ? 1 : 0);
        } else {
          p.el.setAttribute('opacity', v.toFixed(3));
        }
      }
      // compass and straightedge
      var showTool = active && state.hold <= 0;
      toolG.style.display = showTool ? '' : 'none';
      if (showTool) {
        var v2 = primProgress(active), tx, ty;
        if (active.t === 'arc') {
          var a = (active.a0 + (active.a1 - active.a0) * v2) * RAD;
          tx = active.cx + active.r * Math.cos(a); ty = active.cy + active.r * Math.sin(a);
          set(leg, {x1: active.cx, y1: active.cy, x2: tx, y2: ty});
          set(needle, {cx: active.cx, cy: active.cy});
          leg.style.display = needle.style.display = '';
          edge.style.display = 'none';
        } else if (active.t === 'line') {
          tx = active.x1 + (active.x2 - active.x1) * v2; ty = active.y1 + (active.y2 - active.y1) * v2;
          set(edge, {x1: active.x1, y1: active.y1, x2: active.x2, y2: active.y2});
          edge.style.display = '';
          leg.style.display = needle.style.display = 'none';
        } else {
          toolG.style.display = 'none';
        }
        if (tx != null) set(tip, {cx: tx, cy: ty});
      }
      // caption
      var caps = captionsFor(state.slug), si, html;
      if (reduce) {
        si = state.viewStep;
        html = si < 0 ? '<small>Finished figure</small>' + esc((text[state.slug] && text[state.slug].summary) || 'Use Step through to see how it is built.')
          : '<small>Step ' + (si + 1) + ' of ' + steps.length + '</small>' + esc(caps[si]);
      } else if (state.done) {
        html = '<small>Finished</small>' + (state.breath ? 'Rest here with the finished figure for as long as you like.' : 'Rest with the finished figure, or press Again.');
      } else if (!state.playing && state.beat === 0 && state.prog === 0) {
        html = '<small>Ready</small>' + (state.breath ? 'Press Play. Lines draw while you breathe in and pause while you breathe out.' : 'Press Play and follow the compass.');
      } else {
        si = beats[Math.min(state.beat, beats.length - 1)].step;
        html = '<small>Step ' + (si + 1) + ' of ' + steps.length + '</small>' + esc(caps[si]);
      }
      if (caption._h !== html) { caption.innerHTML = html; caption._h = html; }
    }

    function set(e, attrs) { for (var k in attrs) e.setAttribute(k, (+attrs[k]).toFixed(3)); }

    // --------------------------------------------------------- clock
    var raf = 0, last = 0, dead = false;
    var BEAT = 3.4, STEP_PAUSE = 1.8;

    function tick(t) {
      raf = 0;
      if (dead) return;
      var dt = last ? Math.min(0.1, (t - last) / 1000) : 0;
      last = t;
      if (state.playing && !document.hidden) advance(dt);
      render();
      if (state.playing) raf = requestAnimationFrame(tick);
    }

    function advance(dt) {
      if (state.breath) {
        var T = 60 / state.bpm, inhale = T * 0.4;
        state.breathT += dt;
        var phase = state.breathT % T, inhaling = phase < inhale;
        var scale = inhaling ? 0.45 + 0.55 * ease(phase / inhale) : 1 - 0.55 * ease((phase - inhale) / (T - inhale));
        orb.style.transform = 'scale(' + scale.toFixed(3) + ')';
        breathText.textContent = inhaling ? 'Breathe in' : 'Breathe out';
        state.hold = inhaling ? 0 : 1;
        if (state.done) return;
        if (inhaling) {
          state.prog = phase / inhale;
        } else if (state.prog > 0) {
          completeBeat();
        }
        return;
      }
      if (state.done) { state.playing = false; syncButtons(); return; }
      if (state.hold > 0) { state.hold -= dt * state.speed; return; }
      state.prog += dt * state.speed / BEAT;
      if (state.prog >= 1) {
        var prevStep = beats[state.beat].step;
        completeBeat();
        if (!state.done && beats[state.beat].step !== prevStep) state.hold = STEP_PAUSE;
      }
    }

    function completeBeat() {
      state.beat++; state.prog = 0;
      if (state.beat >= beats.length) {
        state.done = true;
        if (!state.breath) { state.playing = false; syncButtons(); }
      }
    }

    function play() {
      if (state.done) restart();
      state.playing = true;
      last = 0;
      if (!raf) raf = requestAnimationFrame(tick);
      syncButtons();
    }
    function pause() { state.playing = false; syncButtons(); render(); }
    function restart() {
      prims.forEach(function (p) { p.last = -1; });
      state.beat = 0; state.prog = 0; state.hold = 0; state.breathT = 0; state.done = false;
      render();
    }

    function syncButtons() {
      var pb = $('.sm-play');
      if (pb) pb.textContent = state.playing ? 'Pause' : (state.done ? 'Again' : (state.beat || state.prog ? 'Resume' : 'Play'));
      var bb = $('.sm-breath-btn');
      if (bb) bb.setAttribute('aria-pressed', state.breath ? 'true' : 'false');
      var bw = $('.sm-bpm-wrap'), sw = $('.sm-speed-wrap');
      if (bw) bw.classList.toggle('sm-hidden', !state.breath);
      if (sw) sw.classList.toggle('sm-hidden', state.breath);
      breathBox.classList.toggle('sm-hidden', !state.breath);
      $('.sm-theme').textContent = wrap.classList.contains('sm-dark') ? 'Light background' : 'Dark background';
      var fs = $('.sm-fs');
      if (fs) fs.textContent = document.fullscreenElement === wrap ? 'Exit full screen' : 'Full screen';
    }

    // reduced motion: static step-through
    function showStep(si) {
      state.viewStep = si;
      if (si < 0) { state.beat = beats.length; }
      else {
        var b = 0;
        while (b < beats.length && beats[b].step <= si) b++;
        state.beat = b;
      }
      state.prog = 0;
      render();
      var prev = $('.sm-prev'), next = $('.sm-next');
      if (prev) prev.disabled = si <= 0;
      if (next) next.disabled = si < 0 || si >= steps.length - 1;
    }

    // --------------------------------------------------------- wiring
    var on = function (sel, ev, fn) { var e = $(sel); if (e) e.addEventListener(ev, fn); };
    on('.sm-fig', 'change', function (e) {
      var was = state.playing;
      pause(); load(e.target.value);
      if (reduce) showStep(-1); else if (was) play();
      syncButtons();
    });
    on('.sm-play', 'click', function () { state.playing ? pause() : play(); });
    on('.sm-restart', 'click', function () { restart(); syncButtons(); });
    on('.sm-breath-btn', 'click', function () {
      state.breath = !state.breath;
      state.prog = 0; state.hold = 0; state.breathT = 0;
      if (state.done && state.breath) { /* keep breathing with the finished figure */ }
      orb.style.transform = 'scale(.45)';
      breathText.textContent = '';
      syncButtons(); render();
    });
    on('.sm-bpm', 'change', function (e) { state.bpm = +e.target.value; state.breathT = 0; state.prog = 0; });
    on('.sm-speed', 'change', function (e) { state.speed = +e.target.value; });
    on('.sm-theme', 'click', function () { wrap.classList.toggle('sm-dark'); syncButtons(); });
    on('.sm-fs', 'click', function () {
      if (document.fullscreenElement === wrap) { document.exitFullscreen(); }
      else if (wrap.requestFullscreen) { wrap.requestFullscreen().catch(function () {}); }
    });
    function onFs() { syncButtons(); }
    document.addEventListener('fullscreenchange', onFs);
    on('.sm-step-start', 'click', function () { showStep(0); });
    on('.sm-prev', 'click', function () { if (state.viewStep > 0) showStep(state.viewStep - 1); });
    on('.sm-next', 'click', function () { if (state.viewStep < steps.length - 1) showStep(state.viewStep + 1); });
    on('.sm-finish', 'click', function () { showStep(-1); });
    function onVis() { if (!document.hidden && state.playing) { last = 0; if (!raf) raf = requestAnimationFrame(tick); } }
    document.addEventListener('visibilitychange', onVis);

    var bpmSel = $('.sm-bpm'); if (bpmSel) bpmSel.value = String(state.bpm);
    var spSel = $('.sm-speed'); if (spSel) spSel.value = String(state.speed);
    load(state.slug);
    if (reduce) showStep(-1);
    syncButtons();
    if (!reduce && opts.autoplay) play();

    return {
      setFigure: function (slug) { if (FIGS[slug]) { pause(); load(slug); if (reduce) showStep(-1); syncButtons(); } },
      play: function () { if (!reduce) play(); },
      pause: pause,
      destroy: function () {
        dead = true;
        if (raf) cancelAnimationFrame(raf);
        document.removeEventListener('visibilitychange', onVis);
        document.removeEventListener('fullscreenchange', onFs);
        root.innerHTML = '';
      }
    };
  }

  global.SacredMeditation = {mount: mount, figures: SLUGS.slice()};
})(window);
