/*
 * SacredMandala: a personal mandala drawn deterministically from a birth chart.
 *
 *   SacredMandala.mount(el, chart, {theme: 'light'|'dark', filename: 'my-mandala', legend: true});
 *   var svgString = SacredMandala.svg(chart, {theme: 'light'});
 *   SacredMandala.png(chart, {size: 2048}).then(function (blob) { ... });
 *
 * chart is the chart engine's output through json_encode:
 *   {bodies: {sun: {lon, sign}, moon: {...}, ..., north_node: {...}},
 *    angles: {asc, mc} | null,
 *    aspects: [{a: 'sun', b: 'moon', type: 'trine', orb: 1.2}, ...],
 *    elements: {Fire, Earth, Air, Water}}
 *
 * How it is built (a modern design, not a traditional practice):
 *  - twelve-fold frame from the zodiac: twelve sign petals colored by element,
 *    deeper for the elements the chart has more of, outlined for a missing one;
 *  - planets as jewels on the zodiac band at their exact longitudes;
 *  - aspects as chords on an inner circle: each trine adds a faint inscribed
 *    triangle, each square a square, each sextile a hexagon, oppositions are
 *    diameters, conjunctions small rings. Only close aspects are drawn (orb
 *    4°, 6° with the Sun or Moon), at most the 12 tightest, in light lines;
 *  - the dominant element sets the center star and background tint;
 *  - the whole wheel turns so the Ascendant sits at the left (Aries 0 at the
 *    left when there is no birth time).
 * Same chart in, same SVG out. No text inside the SVG, so the PNG export
 * needs no fonts.
 */
(function (global) {
  'use strict';

  var SIGNS = ['Aries', 'Taurus', 'Gemini', 'Cancer', 'Leo', 'Virgo', 'Libra', 'Scorpio', 'Sagittarius', 'Capricorn', 'Aquarius', 'Pisces'];
  var ELEMS = ['Fire', 'Earth', 'Air', 'Water'];
  var BODY_ORDER = ['sun', 'moon', 'mercury', 'venus', 'mars', 'jupiter', 'saturn', 'uranus', 'neptune', 'pluto', 'north_node'];
  var BODY_SIZE = {sun: 15, moon: 14, mercury: 11, venus: 11, mars: 11, jupiter: 10, saturn: 10, uranus: 8.5, neptune: 8.5, pluto: 8.5, north_node: 7.5};
  var RAD = Math.PI / 180;
  // Aspect web: orb limits and how many lines at most (the tightest win).
  var ORB_MAX = 4, ORB_LUMINARY = 6, MAX_ASPECTS = 12;

  var PAL = {
    light: {
      bg: '#fbf5ea', edge: '#f3e6d2', gold: '#b08a35', goldSoft: '#d9c08a', ink: '#4a2410',
      hard: '#b4561f', soft: '#5a62a8',
      Fire: {deep: '#a3541b', mid: '#d4803e', light: '#f7d9bb'},
      Earth: {deep: '#6e4a1c', mid: '#b38f3a', light: '#efe1bb'},
      Air: {deep: '#2f6c80', mid: '#6aa2b5', light: '#d6eaf0'},
      Water: {deep: '#222b66', mid: '#3d5193', light: '#c3cce8'}
    },
    dark: {
      bg: '#15163a', edge: '#1f2152', gold: '#d8b968', goldSoft: '#8f7a45', ink: '#f3ead9',
      hard: '#e8a56b', soft: '#aab2ee',
      Fire: {deep: '#f5c9a0', mid: '#d4803e', light: '#6e3514'},
      Earth: {deep: '#efe1bb', mid: '#b38f3a', light: '#4f3d17'},
      Air: {deep: '#d6eaf0', mid: '#6aa2b5', light: '#1f4a5a'},
      Water: {deep: '#c3cce8', mid: '#5f78c0', light: '#1d2a5c'}
    }
  };

  function f(n) { return Math.round(n * 100) / 100; }
  function norm360(x) { x = x % 360; return x < 0 ? x + 360 : x; }
  function hex2rgb(h) { h = h.replace('#', ''); return [0, 2, 4].map(function (i) { return parseInt(h.substr(i, 2), 16); }); }
  function mix(a, b, t) {
    var x = hex2rgb(a), y = hex2rgb(b);
    return '#' + x.map(function (v, i) { return ('0' + Math.round(v + (y[i] - v) * t).toString(16)).slice(-2); }).join('');
  }

  /** Clean up whatever the page passes in. */
  function normalize(chart) {
    chart = chart || {};
    var bodies = {}, src = chart.bodies || {};
    Object.keys(src).forEach(function (k) {
      var b = src[k];
      var lon = b && typeof b === 'object' ? parseFloat(b.lon) : parseFloat(b);
      if (isFinite(lon)) bodies[k] = {lon: norm360(lon), sign: SIGNS[Math.floor(norm360(lon) / 30)]};
    });
    var angles = chart.angles && isFinite(parseFloat(chart.angles.asc)) ? {
      asc: norm360(parseFloat(chart.angles.asc)),
      mc: isFinite(parseFloat(chart.angles.mc)) ? norm360(parseFloat(chart.angles.mc)) : null
    } : null;
    var el = {}, total = 0;
    ELEMS.forEach(function (e) { el[e] = Math.max(0, parseInt(chart.elements && chart.elements[e], 10) || 0); total += el[e]; });
    if (!total) {
      BODY_ORDER.slice(0, 10).forEach(function (k) {
        if (bodies[k]) { el[ELEMS[Math.floor(bodies[k].lon / 30) % 4]]++; total++; }
      });
    }
    var pos = function (k) {
      if (bodies[k]) return bodies[k].lon;
      if (angles && k === 'asc') return angles.asc;
      if (angles && k === 'mc' && angles.mc != null) return angles.mc;
      return null;
    };
    var aspects = (chart.aspects || []).map(function (a) {
      return {a: a.a, b: a.b, type: String(a.type || '').toLowerCase(), orb: Math.abs(parseFloat(a.orb) || 0)};
    }).filter(function (a) {
      return pos(a.a) != null && pos(a.b) != null && ['conjunction', 'sextile', 'square', 'trine', 'opposition'].indexOf(a.type) >= 0;
    }).filter(function (a) {
      // Keep the center calm: only close aspects (4°, or 6° when the Sun or Moon is involved).
      var lum = a.a === 'sun' || a.a === 'moon' || a.b === 'sun' || a.b === 'moon';
      return a.orb <= (lum ? ORB_LUMINARY : ORB_MAX);
    });
    // The tightest few only; ties broken by name so the choice never depends on input order.
    aspects.sort(function (x, y) { return x.orb - y.orb || (x.a + x.b + x.type).localeCompare(y.a + y.b + y.type); });
    aspects = aspects.slice(0, MAX_ASPECTS);
    // stable order so output never depends on input order
    aspects.sort(function (x, y) { return (x.a + x.b + x.type).localeCompare(y.a + y.b + y.type); });
    return {bodies: bodies, angles: angles, elements: el, total: total, aspects: aspects, pos: pos};
  }

  function hash(str) {
    var h = 2166136261;
    for (var i = 0; i < str.length; i++) { h ^= str.charCodeAt(i); h = Math.imul(h, 16777619); }
    return (h >>> 0).toString(36);
  }

  function svg(chart, opts) {
    opts = opts || {};
    var c = normalize(chart);
    var P = PAL[opts.theme === 'dark' ? 'dark' : 'light'];
    var rot = c.angles ? c.angles.asc : 0;
    // Zodiac longitude -> point. Ascendant at the left (math angle 180), longitude
    // increasing counter-clockwise as on a chart wheel; SVG y points down.
    var P2 = function (r, lon) { var a = (180 + (lon - rot)) * RAD; return [f(r * Math.cos(a)), f(-r * Math.sin(a))]; };
    var rotFor = function (lon) { return f(-(180 + (lon - rot))); }; // SVG rotate() for a shape drawn along +x

    var max = Math.max.apply(null, ELEMS.map(function (e) { return c.elements[e]; })) || 1;
    var ranked = ELEMS.slice().sort(function (a, b) { return c.elements[b] - c.elements[a] || ELEMS.indexOf(a) - ELEMS.indexOf(b); });
    var dom = ranked[0];
    var weight = function (e) { return c.total ? c.elements[e] / max : 0.6; };
    var id = 'md' + hash(JSON.stringify([c.bodies, c.angles, c.aspects, c.elements, opts.theme || '']));
    var o = [];

    o.push('<svg xmlns="http://www.w3.org/2000/svg" viewBox="-500 -500 1000 1000" width="1000" height="1000" role="img" aria-label="Personal mandala generated from a birth chart">');
    o.push('<defs><radialGradient id="' + id + 'g" cx="0" cy="0" r="500" gradientUnits="userSpaceOnUse">' +
      '<stop offset="0" stop-color="' + mix(P.bg, P[dom].light, 0.55) + '"/>' +
      '<stop offset="0.62" stop-color="' + P.bg + '"/><stop offset="1" stop-color="' + P.edge + '"/></radialGradient></defs>');
    o.push('<rect x="-500" y="-500" width="1000" height="1000" fill="' + P.bg + '"/>');
    o.push('<circle r="490" fill="url(#' + id + 'g)"/>');

    // ---- outer border and beads (72 beads, every 5 degrees; larger at the sign cusps)
    o.push('<circle r="484" fill="none" stroke="' + P.gold + '" stroke-width="2.5"/>');
    o.push('<circle r="474" fill="none" stroke="' + P.gold + '" stroke-width="1"/>');
    for (var i = 0; i < 72; i++) {
      var lonB = i * 5, q = P2(461, lonB);
      if (i % 6 === 0) {
        o.push('<rect x="-5" y="-5" width="10" height="10" fill="' + P.gold + '" transform="translate(' + q[0] + ' ' + q[1] + ') rotate(' + f(rotFor(lonB) + 45) + ')"/>');
      } else {
        o.push('<circle cx="' + q[0] + '" cy="' + q[1] + '" r="' + (i % 3 === 0 ? 3.6 : 2.4) + '" fill="' + P.gold + '"/>');
      }
    }
    o.push('<circle r="448" fill="none" stroke="' + P.gold + '" stroke-width="1"/>');

    // ---- zodiac band: one cell per sign, tinted by its element
    for (var s = 0; s < 12; s++) {
      var e = ELEMS[s % 4], a0 = s * 30, a1 = s * 30 + 30;
      var p0 = P2(448, a0), p1 = P2(448, a1), p2 = P2(406, a1), p3 = P2(406, a0);
      o.push('<path d="M' + p0 + 'A448 448 0 0 0 ' + p1 + 'L' + p2 + 'A406 406 0 0 1 ' + p3 + 'Z" fill="' +
        (c.elements[e] || !c.total ? mix(P.bg, P[e].light, 0.35 + 0.65 * weight(e)) : P.bg) + '" stroke="' + P.goldSoft + '" stroke-width="1"/>');
    }
    o.push('<circle r="406" fill="none" stroke="' + P.gold + '" stroke-width="1.2"/>');

    // ---- small cusp petals (behind), then twelve sign petals
    for (s = 0; s < 12; s++) {
      o.push('<path d="M300 0C328 -30 368 -27 398 0C368 27 328 30 300 0Z" fill="' + mix(P.bg, P.goldSoft, 0.45) +
        '" stroke="' + P.gold + '" stroke-width="1" transform="rotate(' + rotFor(s * 30) + ')"/>');
    }
    for (s = 0; s < 12; s++) {
      e = ELEMS[s % 4];
      var w = weight(e), missing = c.total && !c.elements[e];
      var tr = ' transform="rotate(' + rotFor(s * 30 + 15) + ')"';
      var fill = missing ? P.bg : mix(P[e].light, P[e].mid, 0.15 + 0.7 * w);
      o.push('<path d="M232 0C268 -84 372 -74 400 0C372 74 268 84 232 0Z" fill="' + fill + '" stroke="' + P[e].deep +
        '" stroke-width="' + (missing ? 1.6 : 1.8) + '"' + (missing ? ' stroke-dasharray="7 6"' : '') + tr + '/>');
      o.push('<path d="M262 0C290 -44 352 -40 382 0C352 40 290 44 262 0Z" fill="' + (missing ? P.bg : mix(P[e].light, P.bg, 0.35)) +
        '" stroke="' + P[e].deep + '" stroke-width="1" stroke-opacity="0.8"' + tr + '/>');
      o.push('<path d="M282 0L364 0" stroke="' + P[e].deep + '" stroke-width="1" stroke-opacity="0.6"' + tr + '/>');
      var tip = P2(388, s * 30 + 15);
      o.push('<circle cx="' + tip[0] + '" cy="' + tip[1] + '" r="3.5" fill="' + P.gold + '"/>');
    }

    // ---- inner field
    o.push('<circle r="226" fill="' + P.bg + '" fill-opacity="0.85" stroke="' + P.gold + '" stroke-width="2"/>');
    o.push('<circle r="218" fill="none" stroke="' + P.gold + '" stroke-width="0.8"/>');
    // twelve-circle rosette around the center
    for (s = 0; s < 12; s++) {
      var rc = P2(62, s * 30 + 15);
      o.push('<circle cx="' + rc[0] + '" cy="' + rc[1] + '" r="62" fill="none" stroke="' + P[dom].mid + '" stroke-opacity="0.45" stroke-width="1"/>');
    }
    o.push('<circle r="124" fill="none" stroke="' + P.gold + '" stroke-width="1" stroke-opacity="0.6"/>');

    // ---- aspects on the 200 circle
    var RA = 200;
    o.push('<circle r="' + RA + '" fill="none" stroke="' + P.gold + '" stroke-width="1" stroke-opacity="0.7"/>');
    var polySeen = {};
    var poly = function (lon, n, color) {
      var step = 360 / n, k0 = Math.round(norm360(lon - rot) % step / 3);
      if (polySeen[n + ':' + k0]) return '';
      polySeen[n + ':' + k0] = 1;
      var pts = [];
      for (var k = 0; k < n; k++) pts.push(P2(RA, lon + k * 360 / n).join(' '));
      return '<polygon points="' + pts.join(' ') + '" fill="none" stroke="' + color + '" stroke-width="0.8" stroke-opacity="0.16" stroke-linejoin="round"/>';
    };
    var faint = [], chords = [], rings = [];
    c.aspects.forEach(function (a) {
      var la = c.pos(a.a), lb = c.pos(a.b), pa = P2(RA, la), pb = P2(RA, lb);
      var sw = f(Math.max(0.7, 1.5 - a.orb * 0.15));
      var hardA = a.type === 'square' || a.type === 'opposition';
      var color = hardA ? P.hard : P.soft;
      if (a.type === 'conjunction') {
        var mid = la + (((lb - la + 540) % 360) - 180) / 2, pm = P2(RA, mid);
        rings.push('<circle cx="' + pm[0] + '" cy="' + pm[1] + '" r="13" fill="none" stroke="' + P.gold + '" stroke-opacity="0.7" stroke-width="' + sw + '"/>');
        return;
      }
      if (a.type === 'trine') faint.push(poly(la, 3, color));
      if (a.type === 'square') faint.push(poly(la, 4, color));
      if (a.type === 'sextile') faint.push(poly(la, 6, color));
      if (a.type === 'opposition') {
        pa = P2(RA, la); pb = P2(RA, la + 180);
      }
      chords.push('<line x1="' + pa[0] + '" y1="' + pa[1] + '" x2="' + pb[0] + '" y2="' + pb[1] + '" stroke="' + color +
        '" stroke-width="' + sw + '" stroke-opacity="0.5" stroke-linecap="round"/>');
    });
    o.push(faint.join(''), chords.join(''), rings.join(''));

    // ---- center star from the dominant element
    var star = {Fire: [3, 4], Earth: [4, 3], Air: [6, 2], Water: [12, 1]}[dom];
    var starR = 72;
    for (var k = 0; k < star[1]; k++) {
      var pts = [];
      for (var v = 0; v < star[0]; v++) pts.push(P2(starR, rot + k * 360 / 12 + v * 360 / star[0]).join(' '));
      o.push('<polygon points="' + pts.join(' ') + '" fill="' + P[dom].light + '" fill-opacity="0.35" stroke="' + P[dom].deep + '" stroke-width="1.4" stroke-linejoin="round"/>');
    }
    if (dom === 'Water') {
      for (k = 0; k < 12; k++) {
        var wc = P2(starR * 0.5, rot + k * 30);
        o.push('<circle cx="' + wc[0] + '" cy="' + wc[1] + '" r="' + f(starR * 0.5) + '" fill="none" stroke="' + P[dom].deep + '" stroke-width="1" stroke-opacity="0.7"/>');
      }
    }
    var sunEl = c.bodies.sun ? ELEMS[Math.floor(c.bodies.sun.lon / 30) % 4] : dom;
    var moonEl = c.bodies.moon ? ELEMS[Math.floor(c.bodies.moon.lon / 30) % 4] : dom;
    o.push('<circle r="40" fill="' + P.bg + '" stroke="' + P.gold + '" stroke-width="2"/>');
    o.push('<circle r="31" fill="' + P[moonEl].mid + '" fill-opacity="0.55"/>');
    o.push('<circle r="21" fill="' + P[sunEl].mid + '" stroke="' + P.gold + '" stroke-width="1.5"/>');
    o.push('<circle r="6" fill="' + P.gold + '"/>');

    // ---- planets: points on the aspect circle, faint rays, jewels on the zodiac band
    var placed = [];
    var keys = BODY_ORDER.filter(function (k) { return c.bodies[k]; })
      .concat(Object.keys(c.bodies).filter(function (k) { return BODY_ORDER.indexOf(k) < 0; }).sort());
    var sorted = keys.slice().sort(function (x, y) { return c.bodies[x].lon - c.bodies[y].lon || keys.indexOf(x) - keys.indexOf(y); });
    var tiers = [427, 392, 462], tierOf = {};
    sorted.forEach(function (k) {
      var lon = c.bodies[k].lon, used = {};
      placed.forEach(function (p) { if (Math.abs(((lon - p.lon + 540) % 360) - 180) < 6.5) used[p.tier] = 1; });
      var t = 0; while (used[t] && t < 2) t++;
      tierOf[k] = t;
      placed.push({lon: lon, tier: t});
    });
    keys.forEach(function (k) {
      var lon = c.bodies[k].lon, inner = P2(RA, lon), outer = P2(tiers[tierOf[k]], lon);
      o.push('<line x1="' + inner[0] + '" y1="' + inner[1] + '" x2="' + P2(226, lon)[0] + '" y2="' + P2(226, lon)[1] +
        '" stroke="' + P.gold + '" stroke-width="1" stroke-opacity="0.6"/>');
    });
    keys.forEach(function (k) {
      var lon = c.bodies[k].lon, e2 = ELEMS[Math.floor(lon / 30) % 4], size = BODY_SIZE[k] || 8;
      var q2 = P2(tiers[tierOf[k]], lon), ip = P2(RA, lon);
      o.push('<circle cx="' + ip[0] + '" cy="' + ip[1] + '" r="5" fill="' + P[e2].mid + '" stroke="' + P.bg + '" stroke-width="1.5"/>');
      if (k === 'north_node') {
        o.push('<circle cx="' + q2[0] + '" cy="' + q2[1] + '" r="' + size + '" fill="' + P.bg + '" stroke="' + P.gold + '" stroke-width="2.2"/>');
        o.push('<circle cx="' + q2[0] + '" cy="' + q2[1] + '" r="2.5" fill="' + P.gold + '"/>');
        return;
      }
      // a small lens (vesica) pointing outward, with a gold-ringed jewel
      o.push('<path d="M' + (-size * 1.6) + ' 0Q0 ' + (-size * 1.15) + ' ' + (size * 1.6) + ' 0Q0 ' + (size * 1.15) + ' ' + (-size * 1.6) + ' 0Z" fill="' +
        mix(P[e2].light, P.bg, 0.2) + '" stroke="' + P.gold + '" stroke-width="1" transform="translate(' + q2[0] + ' ' + q2[1] + ') rotate(' + rotFor(lon) + ')"/>');
      o.push('<circle cx="' + q2[0] + '" cy="' + q2[1] + '" r="' + f(size * 0.62) + '" fill="' + P[e2].mid + '" stroke="' + P.gold + '" stroke-width="1.6"/>');
      if (k === 'sun' || k === 'moon') o.push('<circle cx="' + q2[0] + '" cy="' + q2[1] + '" r="' + f(size * 0.22) + '" fill="' + P.gold + '"/>');
    });

    // ---- Ascendant and Midheaven markers
    if (c.angles) {
      o.push('<path d="M-499 -11L-486 0L-499 11Z" fill="' + P.gold + '"/>');
      if (c.angles.mc != null) {
        var mq = P2(492, c.angles.mc);
        o.push('<circle cx="' + mq[0] + '" cy="' + mq[1] + '" r="5.5" fill="' + P.bg + '" stroke="' + P.gold + '" stroke-width="2"/>');
      }
    }
    o.push('</svg>');
    return o.join('');
  }

  function png(chart, opts) {
    opts = opts || {};
    var size = opts.size || 2048;
    var src = svg(chart, opts);
    return new Promise(function (resolve, reject) {
      var img = new Image();
      img.onload = function () {
        var cv = document.createElement('canvas');
        cv.width = cv.height = size;
        var ctx = cv.getContext('2d');
        ctx.drawImage(img, 0, 0, size, size);
        cv.toBlob(function (b) { b ? resolve(b) : reject(new Error('PNG export failed')); }, 'image/png');
      };
      img.onerror = function () { reject(new Error('Could not render the mandala')); };
      img.src = 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(src);
    });
  }

  function download(blob, name) {
    var a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = name;
    document.body.appendChild(a);
    a.click();
    setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 1500);
  }

  var CSS = [
    '.sd-mandala{font-family:inherit;color:inherit}',
    '.sd-art{max-width:600px;margin:0 auto;border-radius:50%;box-shadow:0 10px 40px rgba(74,36,16,.14)}',
    '.sd-art svg{display:block;width:100%;height:auto;border-radius:50%}',
    '.sd-actions{display:flex;flex-wrap:wrap;gap:8px;justify-content:center;margin-top:16px}',
    '.sd-actions button{font:inherit;font-size:14px;border-radius:999px;padding:8px 16px;cursor:pointer;min-height:38px;',
    'border:1px solid #c26a25;background:#c26a25;color:#fff}',
    '.sd-actions button.sd-ghost{background:transparent;color:#a3541b}',
    '.sd-actions button:focus-visible{outline:2px solid #b8963e;outline-offset:2px}',
    '.sd-legend{max-width:600px;margin:14px auto 0;font-size:14px;line-height:1.5;opacity:.85;text-align:center}'
  ].join('');

  function mount(root, chart, opts) {
    opts = opts || {};
    if (!document.getElementById('sd-mandala-css')) {
      var st = document.createElement('style');
      st.id = 'sd-mandala-css';
      st.textContent = CSS;
      document.head.appendChild(st);
    }
    var name = (opts.filename || 'mandala').replace(/[^\w.-]+/g, '-');
    var c = normalize(chart);
    var wrap = document.createElement('div');
    wrap.className = 'sd-mandala';
    wrap.innerHTML = '<div class="sd-art"></div>' +
      '<div class="sd-actions"><button type="button" class="sd-svg">Download SVG</button>' +
      '<button type="button" class="sd-png sd-ghost">Download PNG</button></div>' +
      (opts.legend === false ? '' : '<p class="sd-legend">Twelve petals for the twelve signs, colored by element. Jewels for your planets at their zodiac degrees. ' +
        'Lines for your closest aspects. ' + (c.angles ? 'Your Ascendant is at the left, marked with a gold arrow.' : 'With no birth time, 0° Aries sits at the left.') + '</p>');
    root.innerHTML = '';
    root.appendChild(wrap);
    var art = wrap.querySelector('.sd-art');
    var theme = opts.theme || 'light';
    art.innerHTML = svg(chart, {theme: theme});
    wrap.querySelector('.sd-svg').addEventListener('click', function () {
      download(new Blob([svg(chart, {theme: theme})], {type: 'image/svg+xml'}), name + '.svg');
    });
    var pngBtn = wrap.querySelector('.sd-png');
    pngBtn.addEventListener('click', function () {
      pngBtn.disabled = true;
      png(chart, {theme: theme, size: opts.pngSize || 2048}).then(function (b) { download(b, name + '.png'); })
        .catch(function () { alert('Sorry, the PNG could not be made in this browser. Try Download SVG.'); })
        .then(function () { pngBtn.disabled = false; });
    });
    return {
      setTheme: function (t) { theme = t; art.innerHTML = svg(chart, {theme: theme}); },
      destroy: function () { root.innerHTML = ''; }
    };
  }

  global.SacredMandala = {mount: mount, svg: svg, png: png};
})(window);
