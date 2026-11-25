/*
 * SacredSolids: the five Platonic solids weighted by a chart's element balance.
 *
 *   SacredSolids.mount(el, {
 *     elements: {Fire: 3, Earth: 1, Air: 4, Water: 2},   // from the chart engine
 *     solids:   <?= json_encode(as_geo_solids()) ?>,      // optional text, includes/geometry-content.php
 *     theme:    'auto' | 'light' | 'dark'                 // default 'auto' (follows prefers-color-scheme)
 *   });
 *
 * Plain JS + SVG, no libraries. A hand-written wireframe renderer: faces are
 * found as the convex hull of each solid's vertices, back edges are dashed,
 * front faces are lightly shaded. The strongest element's solid turns slowly
 * inside a faint dodecahedron (the whole); drag to turn it by hand. Motion
 * stops under prefers-reduced-motion, while off screen, and in hidden tabs.
 * Returns {destroy(), select(element)}.
 */
(function (global) {
  'use strict';

  var NS = 'http://www.w3.org/2000/svg';
  var PHI = (1 + Math.sqrt(5)) / 2;
  var ORDER = ['Fire', 'Earth', 'Air', 'Water', 'Cosmos'];

  // Fallback text if the page does not pass as_geo_solids().
  var FALLBACK = {
    Fire: {name: 'Tetrahedron', element: 'Fire', faces: 4, edges: 6, vertices: 4, face_shape: 'triangle'},
    Earth: {name: 'Cube', element: 'Earth', faces: 6, edges: 12, vertices: 8, face_shape: 'square'},
    Air: {name: 'Octahedron', element: 'Air', faces: 8, edges: 12, vertices: 6, face_shape: 'triangle'},
    Water: {name: 'Icosahedron', element: 'Water', faces: 20, edges: 30, vertices: 12, face_shape: 'triangle'},
    Cosmos: {name: 'Dodecahedron', element: 'Cosmos', faces: 12, edges: 30, vertices: 20, face_shape: 'pentagon'}
  };

  // ---------------------------------------------------------------- geometry

  function perms(list, out) {
    // cyclic permutations of (a, b, c)
    list.forEach(function (p) {
      out.push([p[0], p[1], p[2]], [p[2], p[0], p[1]], [p[1], p[2], p[0]]);
    });
    return out;
  }
  function signs(a, b, c) {
    var out = [];
    var sa = a ? [a, -a] : [0], sb = b ? [b, -b] : [0], sc = c ? [c, -c] : [0];
    sa.forEach(function (x) { sb.forEach(function (y) { sc.forEach(function (z) { out.push([x, y, z]); }); }); });
    return out;
  }
  var RAW = {
    Fire: [[1, 1, 1], [1, -1, -1], [-1, 1, -1], [-1, -1, 1]],
    Earth: signs(1, 1, 1),
    Air: [[1, 0, 0], [-1, 0, 0], [0, 1, 0], [0, -1, 0], [0, 0, 1], [0, 0, -1]],
    Water: perms(signs(0, 1, PHI), []),
    Cosmos: perms(signs(0, 1 / PHI, PHI), signs(1, 1, 1))
  };

  function sub(a, b) { return [a[0] - b[0], a[1] - b[1], a[2] - b[2]]; }
  function dot(a, b) { return a[0] * b[0] + a[1] * b[1] + a[2] * b[2]; }
  function cross(a, b) { return [a[1] * b[2] - a[2] * b[1], a[2] * b[0] - a[0] * b[2], a[0] * b[1] - a[1] * b[0]]; }
  function norm(a) { var l = Math.sqrt(dot(a, a)) || 1; return [a[0] / l, a[1] / l, a[2] / l]; }

  function buildSolid(raw) {
    var r = Math.sqrt(dot(raw[0], raw[0]));
    var v = raw.map(function (p) { return [p[0] / r, p[1] / r, p[2] / r]; });
    var n = v.length, seen = {}, faces = [];
    for (var i = 0; i < n; i++) for (var j = i + 1; j < n; j++) for (var k = j + 1; k < n; k++) {
      var nn = cross(sub(v[j], v[i]), sub(v[k], v[i]));
      if (dot(nn, nn) < 1e-10) continue;
      nn = norm(nn);
      var d = dot(nn, v[i]), pos = 0, neg = 0, on = [];
      for (var m = 0; m < n; m++) {
        var s = dot(nn, v[m]) - d;
        if (s > 1e-6) pos++; else if (s < -1e-6) neg++; else on.push(m);
      }
      if (pos && neg) continue;
      if (pos) nn = [-nn[0], -nn[1], -nn[2]];
      var key = on.slice().sort(function (a, b) { return a - b; }).join(',');
      if (seen[key]) continue;
      seen[key] = 1;
      var c = [0, 0, 0];
      on.forEach(function (idx) { c[0] += v[idx][0] / on.length; c[1] += v[idx][1] / on.length; c[2] += v[idx][2] / on.length; });
      var u = norm(sub(v[on[0]], c)), w = cross(nn, u);
      on.sort(function (a, b) {
        var pa = sub(v[a], c), pb = sub(v[b], c);
        return Math.atan2(dot(pa, w), dot(pa, u)) - Math.atan2(dot(pb, w), dot(pb, u));
      });
      faces.push(on);
    }
    var edges = [], eseen = {};
    faces.forEach(function (f) {
      f.forEach(function (a, idx) {
        var b = f[(idx + 1) % f.length], key = Math.min(a, b) + '-' + Math.max(a, b);
        if (!eseen[key]) { eseen[key] = 1; edges.push([a, b]); }
      });
    });
    return {verts: v, faces: faces, edges: edges};
  }

  var SOLIDS = {};
  ORDER.forEach(function (k) { SOLIDS[k] = buildSolid(RAW[k]); });

  function rotate(p, ay, ax) {
    var cy = Math.cos(ay), sy = Math.sin(ay), cx = Math.cos(ax), sx = Math.sin(ax);
    var x = p[0] * cy + p[2] * sy, z = -p[0] * sy + p[2] * cy, y = p[1];
    return [x, y * cx - z * sx, y * sx + z * cx];
  }

  var LIGHT = norm([-0.45, 0.65, 0.75]);

  // ---------------------------------------------------------------- renderer

  function el(name, attrs, parent) {
    var e = document.createElementNS(NS, name);
    for (var k in attrs) e.setAttribute(k, attrs[k]);
    if (parent) parent.appendChild(e);
    return e;
  }

  /** A drawable solid inside an SVG group. style: {color, R, outline, faint} */
  function Drawn(group, key, style) {
    this.solid = SOLIDS[key];
    this.style = style;
    this.back = el('path', {fill: 'none', stroke: style.color, 'stroke-width': style.outline ? 1 : 0.9,
      'stroke-dasharray': '3 3', 'stroke-opacity': style.faint ? 0.18 : 0.35, 'stroke-linejoin': 'round'}, group);
    this.facePaths = this.solid.faces.map(function () {
      return el('path', {stroke: style.color, 'stroke-width': style.outline ? 1.3 : 1.5,
        'stroke-linejoin': 'round', 'stroke-dasharray': style.outline ? '5 4' : 'none'}, group);
    });
  }
  Drawn.prototype.draw = function (ay, ax) {
    var st = this.style, R = st.R, persp = 5;
    var rv = this.solid.verts.map(function (p) { return rotate(p, ay, ax); });
    var pt = rv.map(function (p) {
      var f = persp / (persp - p[2]);
      return [p[0] * R * f, -p[1] * R * f];
    });
    var backD = '';
    var self = this;
    // back edges: an edge is "back" if both adjacent faces face away; simpler: draw all back faces' outlines dashed
    var order = this.solid.faces.map(function (f, i) {
      var nrm = norm(cross(sub(rv[f[1]], rv[f[0]]), sub(rv[f[2]], rv[f[0]])));
      var z = 0; f.forEach(function (idx) { z += rv[idx][2]; });
      return {i: i, n: nrm, z: z / f.length};
    });
    order.forEach(function (o) {
      var f = self.solid.faces[o.i], d = 'M' + f.map(function (idx) {
        return pt[idx][0].toFixed(2) + ' ' + pt[idx][1].toFixed(2);
      }).join('L') + 'Z';
      var path = self.facePaths[o.i];
      if (o.n[2] <= 0.0001) {
        backD += d;
        path.setAttribute('d', '');
        return;
      }
      path.setAttribute('d', d);
      if (st.outline || st.faint) {
        path.setAttribute('fill', 'none');
        path.setAttribute('stroke-opacity', st.faint ? 0.3 : 0.75);
      } else {
        var light = Math.max(0, dot(o.n, LIGHT));
        path.setAttribute('fill', st.color);
        path.setAttribute('fill-opacity', (0.1 + 0.42 * light).toFixed(3));
        path.setAttribute('stroke-opacity', 0.95);
      }
    });
    this.back.setAttribute('d', backD);
  };

  // ---------------------------------------------------------------- styles

  var CSS = [
    '.sg-solids{--sg-bg:#fdf6f0;--sg-ink:#2a2140;--sg-muted:#6b5f73;--sg-line:#ead9c6;--sg-card:#fffaf4;--sg-gold:#b8963e;',
    '--sg-Fire:#c26a25;--sg-Earth:#7a4a24;--sg-Air:#3f8aa0;--sg-Water:#2f3f86;--sg-Cosmos:#a8862f;',
    'background:var(--sg-bg);color:var(--sg-ink);border:1px solid var(--sg-line);border-radius:18px;padding:20px;',
    'font-family:inherit;line-height:1.55;box-sizing:border-box}',
    '.sg-solids *{box-sizing:border-box}',
    '.sg-dark{--sg-bg:#17183a;--sg-ink:#f3ead9;--sg-muted:#b9b0c9;--sg-line:#2e3060;--sg-card:#1f2150;--sg-gold:#d8b968;',
    '--sg-Fire:#e8a56b;--sg-Earth:#d09a66;--sg-Air:#8cc6d6;--sg-Water:#7fa3e0;--sg-Cosmos:#d8b968}',
    '@media (prefers-color-scheme:dark){.sg-auto{--sg-bg:#17183a;--sg-ink:#f3ead9;--sg-muted:#b9b0c9;--sg-line:#2e3060;--sg-card:#1f2150;--sg-gold:#d8b968;',
    '--sg-Fire:#e8a56b;--sg-Earth:#d09a66;--sg-Air:#8cc6d6;--sg-Water:#7fa3e0;--sg-Cosmos:#d8b968}}',
    '.sg-hero{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1.15fr);gap:24px;align-items:start}',
    '@media (max-width:720px){.sg-hero{grid-template-columns:minmax(0,1fr)}.sg-stage{max-width:320px}}',
    '.sg-stage{position:relative;aspect-ratio:1/1;max-width:420px;width:100%;margin:0 auto;touch-action:none;cursor:grab}',
    '.sg-stage:active{cursor:grabbing}',
    '.sg-stage svg{width:100%;height:100%;display:block;overflow:visible}',
    '.sg-hint{text-align:center;font-size:12px;color:var(--sg-muted);margin-top:4px}',
    '.sg-kicker{font-size:12px;letter-spacing:.08em;text-transform:uppercase;color:var(--sg-muted);margin:0 0 2px}',
    '.sg-detail h3{font-size:24px;font-weight:700;margin:0 0 4px;line-height:1.2}',
    '.sg-detail h4{font-size:14px;font-weight:700;margin:16px 0 4px}',
    '.sg-detail p{margin:0 0 8px;font-size:15px}',
    '.sg-facts{color:var(--sg-muted);font-size:14px!important}',
    '.sg-note{border-left:3px solid var(--sg-gold);padding:8px 12px;background:var(--sg-card);border-radius:6px;font-size:14px!important}',
    '.sg-quote{margin:16px 0 0;padding:12px 16px;background:var(--sg-card);border-radius:10px;font-style:italic;font-size:15px}',
    '.sg-quote cite{display:block;font-style:normal;font-size:12px;color:var(--sg-muted);margin-top:6px}',
    '.sg-tiles{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:10px;margin-top:20px}',
    '@media (max-width:560px){.sg-tiles{grid-template-columns:repeat(3,minmax(0,1fr))}}',
    '.sg-tile{appearance:none;background:var(--sg-card);border:1px solid var(--sg-line);border-radius:12px;padding:8px 6px 10px;',
    'color:var(--sg-ink);font:inherit;cursor:pointer;text-align:center;transition:border-color .2s,transform .2s}',
    '.sg-tile:hover{transform:translateY(-1px)}',
    '.sg-tile:focus-visible{outline:2px solid var(--sg-gold);outline-offset:2px}',
    '.sg-tile[aria-pressed="true"]{border-color:var(--sg-gold);box-shadow:0 0 0 1px var(--sg-gold) inset}',
    '.sg-tile svg{width:100%;aspect-ratio:1/1;display:block}',
    '.sg-tile b{display:block;font-size:13px;line-height:1.3}',
    '.sg-tile span{display:block;font-size:12px;color:var(--sg-muted);line-height:1.3}',
    '.sg-balance{margin:16px 0 0;font-size:14px;color:var(--sg-muted);text-align:center}'
  ].join('');

  function injectCSS() {
    if (document.getElementById('sg-solids-css')) return;
    var s = document.createElement('style');
    s.id = 'sg-solids-css';
    s.textContent = CSS;
    document.head.appendChild(s);
  }

  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) {
      return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;'}[c];
    });
  }

  function listJoin(items) {
    if (items.length < 2) return items.join('');
    if (items.length === 2) return items[0] + ' and ' + items[1];
    return items.slice(0, -1).join(', ') + ', and ' + items[items.length - 1];
  }

  // ---------------------------------------------------------------- mount

  function mount(root, opts) {
    opts = opts || {};
    injectCSS();
    var content = {};
    ORDER.forEach(function (k) {
      content[k] = Object.assign({}, FALLBACK[k], (opts.solids && opts.solids[k]) || {});
    });
    var raw = opts.elements || {};
    var counts = {}, total = 0, max = 0;
    ORDER.slice(0, 4).forEach(function (k) {
      counts[k] = Math.max(0, parseInt(raw[k], 10) || 0);
      total += counts[k];
      max = Math.max(max, counts[k]);
    });
    var leaders = ORDER.slice(0, 4).filter(function (k) { return max > 0 && counts[k] === max; });
    var dominant = leaders[0] || 'Cosmos';
    var reduce = opts.reducedMotion != null ? !!opts.reducedMotion :
      (global.matchMedia && global.matchMedia('(prefers-reduced-motion: reduce)').matches);

    var theme = opts.theme || 'auto';
    var wrap = document.createElement('div');
    wrap.className = 'sg-solids ' + (theme === 'dark' ? 'sg-dark' : theme === 'light' ? 'sg-light' : 'sg-auto');
    wrap.innerHTML =
      '<div class="sg-hero">' +
        '<div><div class="sg-stage"></div><div class="sg-hint">' + (reduce ? 'Drag to turn it.' : 'Turning slowly. Drag to turn it yourself.') + '</div></div>' +
        '<div class="sg-detail" aria-live="polite"></div>' +
      '</div>' +
      '<div class="sg-tiles" role="group" aria-label="The five solids"></div>' +
      '<p class="sg-balance"></p>';
    root.innerHTML = '';
    root.appendChild(wrap);

    var stage = wrap.querySelector('.sg-stage');
    var detail = wrap.querySelector('.sg-detail');
    var tilesEl = wrap.querySelector('.sg-tiles');
    var cssVar = function (k) { return getComputedStyle(wrap).getPropertyValue('--sg-' + k).trim() || '#c26a25'; };

    // Balance sentence
    var balance = wrap.querySelector('.sg-balance');
    if (!total) {
      balance.textContent = 'No element counts were given, so all five solids are shown at the same size.';
    } else {
      var ranked = ORDER.slice(0, 4).slice().sort(function (a, b) { return counts[b] - counts[a] || ORDER.indexOf(a) - ORDER.indexOf(b); });
      var lead = leaders.length > 1
        ? listJoin(leaders) + ' share the lead with ' + max + ' each'
        : dominant + ' leads with ' + max + ' of ' + total + ' placements';
      var rest = ranked.filter(function (k) { return leaders.indexOf(k) < 0 && counts[k] > 0; })
        .map(function (k) { return k + ' (' + counts[k] + ')'; });
      var missing = ranked.filter(function (k) { return counts[k] === 0; });
      balance.textContent = lead + (rest.length ? ', followed by ' + listJoin(rest) : '') + '.' +
        (missing.length ? ' No placements in ' + listJoin(missing) + ', so ' + (missing.length > 1 ? 'those solids are' : 'its solid is') + ' drawn as an outline.' : '');
    }

    // Hero stage
    var svg = el('svg', {viewBox: '-112 -112 224 224', role: 'img'});
    stage.appendChild(svg);
    var outerG = el('g', {}, svg), innerG = el('g', {}, svg);
    var outer = null, inner = null;
    var selected = null;
    var ay = 0.6, ax = -0.42, oy = -0.3;

    function setHero(k) {
      selected = k;
      while (outerG.firstChild) outerG.removeChild(outerG.firstChild);
      while (innerG.firstChild) innerG.removeChild(innerG.firstChild);
      var missing = k !== 'Cosmos' && total > 0 && counts[k] === 0;
      outer = k === 'Cosmos' ? null : new Drawn(outerG, 'Cosmos', {color: cssVar('Cosmos'), R: 104, faint: true});
      inner = new Drawn(innerG, k, {color: cssVar(k), R: k === 'Cosmos' ? 92 : 66, outline: missing});
      svg.setAttribute('aria-label', content[k].name + (k === 'Cosmos' ? ', the whole' : ', ' + k) +
        (missing ? ', drawn as an outline because the chart has no ' + k : ''));
      draw();
      renderDetail(k, missing);
      tiles.forEach(function (t) { t.btn.setAttribute('aria-pressed', t.k === k ? 'true' : 'false'); });
    }

    function draw() {
      if (outer) outer.draw(oy, ax * 0.6 + 0.3);
      if (inner) inner.draw(ay, ax);
    }

    function renderDetail(k, missing) {
      var c = content[k];
      var kicker = k === 'Cosmos' ? 'The whole' :
        k + (total ? ', ' + counts[k] + ' of ' + total + ' placements' : '');
      var shape = {triangle: 'triangular', square: 'square', pentagon: 'pentagonal'}[c.face_shape] || '';
      var html = '<p class="sg-kicker">' + esc(kicker) + '</p><h3>' + esc(c.name) + '</h3>' +
        '<p class="sg-facts">' + c.faces + ' ' + shape + ' faces, ' + c.edges + ' edges, ' + c.vertices + ' vertices</p>';
      if (missing) {
        html += '<p class="sg-note">There are no placements in ' + esc(k) + ' in this chart, so its solid is drawn as an outline. ' +
          'A missing element is not a flaw. It often shows up as a quality you notice in other people, look for in a partner, or build on purpose over time.</p>';
      } else if (k !== 'Cosmos' && leaders.indexOf(k) >= 0) {
        html += '<p class="sg-note">' + (leaders.length > 1 ? 'One of the strongest elements in this chart.' : 'The strongest element in this chart.') + '</p>';
      }
      if (c.reasoning) html += '<h4>' + (k === 'Cosmos' ? 'The fifth solid' : 'Why Plato chose it') + '</h4><p>' + esc(c.reasoning) + '</p>';
      if (c.meaning) html += '<h4>' + (k === 'Cosmos' ? 'In a chart' : k + ' in a chart') + '</h4><p>' + esc(c.meaning) + '</p>';
      if (c.quote) html += '<blockquote class="sg-quote">“' + esc(c.quote) + '”<cite>' + esc(c.citation || '') + '</cite></blockquote>';
      detail.innerHTML = html;
    }

    // Tiles
    var tiles = ORDER.map(function (k, i) {
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'sg-tile';
      var missing = k !== 'Cosmos' && total > 0 && counts[k] === 0;
      var scale = k === 'Cosmos' || !total ? 1 : (missing ? 0.62 : 0.42 + 0.58 * counts[k] / max);
      var ts = el('svg', {viewBox: '-50 -50 100 100', 'aria-hidden': 'true'});
      btn.appendChild(ts);
      var label = document.createElement('b');
      label.textContent = content[k].name;
      var sub = document.createElement('span');
      sub.textContent = k === 'Cosmos' ? 'The whole' : k + ': ' + (missing ? 'none' : (total ? counts[k] : '–'));
      btn.appendChild(label);
      btn.appendChild(sub);
      btn.setAttribute('aria-label', content[k].name + ', ' + (k === 'Cosmos' ? 'the whole' : k + ', ' + counts[k] + ' placements'));
      btn.addEventListener('click', function () { setHero(k); });
      tilesEl.appendChild(btn);
      var d = new Drawn(el('g', {}, ts), k, {color: cssVar(k), R: 40 * scale, outline: missing});
      d.draw(0.5 + i * 0.37, -0.45);
      return {k: k, btn: btn, drawn: d, missing: missing, scale: scale, ts: ts, i: i};
    });

    // Re-color if the color scheme changes (auto theme)
    function recolor() {
      tiles.forEach(function (t) {
        var g = t.ts.firstChild;
        while (g.firstChild) g.removeChild(g.firstChild);
        t.drawn = new Drawn(g, t.k, {color: cssVar(t.k), R: 40 * t.scale, outline: t.missing});
        t.drawn.draw(0.5 + t.i * 0.37, -0.45);
      });
      setHero(selected);
    }
    var mq = global.matchMedia ? global.matchMedia('(prefers-color-scheme: dark)') : null;
    if (mq && theme === 'auto' && mq.addEventListener) mq.addEventListener('change', recolor);

    setHero(dominant);

    // Drag to rotate
    var dragging = false, lx = 0, ly = 0;
    stage.addEventListener('pointerdown', function (e) {
      dragging = true; lx = e.clientX; ly = e.clientY;
      if (stage.setPointerCapture) stage.setPointerCapture(e.pointerId);
    });
    stage.addEventListener('pointermove', function (e) {
      if (!dragging) return;
      var w = stage.clientWidth || 300;
      ay += (e.clientX - lx) / w * 4;
      ax += (e.clientY - ly) / w * 4;
      ax = Math.max(-1.5, Math.min(1.5, ax));
      lx = e.clientX; ly = e.clientY;
      draw();
    });
    function endDrag() { dragging = false; }
    stage.addEventListener('pointerup', endDrag);
    stage.addEventListener('pointercancel', endDrag);

    // Slow turn
    var visible = true, raf = 0, last = 0, dead = false;
    var io = global.IntersectionObserver ? new IntersectionObserver(function (es) {
      visible = es[0].isIntersecting;
      if (visible) kick();
    }) : null;
    if (io) io.observe(stage);
    function frame(t) {
      raf = 0;
      if (dead || reduce || !visible || document.hidden) return;
      var dt = last ? Math.min(0.1, (t - last) / 1000) : 0;
      last = t;
      if (!dragging) {
        ay += dt * (2 * Math.PI / 48); // one turn every 48 s
        oy -= dt * (2 * Math.PI / 140);
        draw();
      }
      raf = requestAnimationFrame(frame);
    }
    function kick() { if (!raf && !reduce && !dead) { last = 0; raf = requestAnimationFrame(frame); } }
    function onVis() { if (!document.hidden) kick(); }
    document.addEventListener('visibilitychange', onVis);
    kick();

    return {
      select: function (k) { if (SOLIDS[k]) setHero(k); },
      destroy: function () {
        dead = true;
        if (raf) cancelAnimationFrame(raf);
        if (io) io.disconnect();
        document.removeEventListener('visibilitychange', onVis);
        if (mq && mq.removeEventListener) mq.removeEventListener('change', recolor);
        root.innerHTML = '';
      }
    };
  }

  global.SacredSolids = {
    mount: mount,
    // exposed for tests: {verts, faces, edges} per element key
    geometry: SOLIDS
  };
})(window);
