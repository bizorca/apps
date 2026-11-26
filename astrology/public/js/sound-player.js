/*
 * SoundPlayer: the page around SoundEngine (sound-engine.js) on sound-play.php.
 *
 *   SoundPlayer.mount({mode: 'preset'|'mix', program, types, picks, chakraColors,
 *                      baseUrl, origin, maxLayers});
 *
 * Start / pause / stop, the clock and stage list (tap a stage to jump), master
 * volume, the breath pacer, a slow canvas visual, the Media Session (lock
 * screen controls), and in mix mode the layer editor, which writes every
 * change into the address bar so the mix is always shareable.
 *
 * The visual never follows the beat. Ripples take twelve seconds to cross the
 * screen and the breath circle moves at breathing speed, so nothing flickers.
 * Under prefers-reduced-motion nothing moves at all: the pacer is words and a
 * countdown.
 *
 * No storage of any kind: no cookies, localStorage, or sessionStorage.
 */
(function (global) {
  'use strict';

  var $ = function (id) { return document.getElementById(id); };
  var PITCH = {carrier: 1, freq: 1, root: 1, key: 1};
  var ENUM_LABELS = {mode: {s: 'Struck', r: 'Rimmed (sustained)', t: 'Tanpura (plucked)', p: 'Pad (held)'}};
  var NAMES = {carrier: 'Tone', beat: 'Beat', rate: 'Pulse rate', vol: 'Volume', freq: 'Pitch', every: 'Strike every',
               mode: 'Style', root: 'Root', key: 'Key', density: 'Strikes', period: 'Swell length'};

  function fmt(sec) {
    sec = Math.max(0, Math.floor(sec));
    var h = Math.floor(sec / 3600), m = Math.floor(sec / 60) % 60, s = sec % 60;
    return (h ? h + ':' + (m < 10 ? '0' : '') : '') + m + ':' + (s < 10 ? '0' : '') + s;
  }

  /** A one-second silent WAV, made here, looped in an <audio> element so phones treat the page as playing media. */
  function silentWav() {
    var sr = 8000, n = sr, buf = new ArrayBuffer(44 + n * 2), d = new DataView(buf);
    function str(o, s) { for (var i = 0; i < s.length; i++) d.setUint8(o + i, s.charCodeAt(i)); }
    str(0, 'RIFF'); d.setUint32(4, 36 + n * 2, true); str(8, 'WAVE'); str(12, 'fmt ');
    d.setUint32(16, 16, true); d.setUint16(20, 1, true); d.setUint16(22, 1, true);
    d.setUint32(24, sr, true); d.setUint32(28, sr * 2, true); d.setUint16(32, 2, true); d.setUint16(34, 16, true);
    str(36, 'data'); d.setUint32(40, n * 2, true);
    return URL.createObjectURL(new Blob([buf], {type: 'audio/wav'}));
  }

  function mount(cfg) {
    var AC = global.AudioContext || global.webkitAudioContext;
    var status = $('snd-status');
    if (!AC || !global.SoundEngine) { status.textContent = 'This browser cannot make sound with the Web Audio API.'; return; }

    var types = cfg.types, prog = cfg.program, isMix = cfg.mode === 'mix';
    var ctx = null, eng = null, tickId = null, keep = null;
    var state = 'idle';          // idle | playing | paused | ended
    var startAt = 0;             // program offset for the next start
    var segStart = 0;            // offset when the current engine started
    var listened = 0;            // seconds listened across jumps
    var reduced = global.matchMedia && global.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var playBtn = $('snd-play'), stopBtn = $('snd-stop');
    var breathT0 = performance.now();

    // Mixer state: layers with stable ids.
    var nextId = 0;
    var layers = prog.layers.map(function (l) { return {id: 'L' + (nextId++), type: l.type, p: JSON.parse(JSON.stringify(l.p))}; });

    function currentProgram() {
      if (!isMix) return prog;
      var t = +($('snd-timer') ? $('snd-timer').value : 0), sec = t * 60;
      return {key: 'mix', name: prog.name, sec: sec, len: t, fade_in: 6, fade_out: sec ? Math.min(30, sec / 4) : 0,
              breath: +$('snd-br').value, headphones: false, layers: layers.map(function (l) { return {id: l.id, type: l.type, p: l.p}; }),
              stages: [{name: 'Mix', note: '', start: 0, sec: sec, glide: 0, set: {}}]};
    }

    /* ── playback ─────────────────────────────────────────────── */

    function ensureCtx() {
      if (!ctx) {
        try { ctx = new AC({latencyHint: 'playback'}); } catch (e) { ctx = new AC(); }
        if (navigator.audioSession) { try { navigator.audioSession.type = 'playback'; } catch (e) {} }
      }
      if (ctx.state === 'suspended') ctx.resume();
      if (!keep) {
        keep = new Audio(silentWav());
        keep.loop = true;
        keep.setAttribute('playsinline', '');
      }
      var pr = keep.play();
      if (pr && pr.catch) pr.catch(function () {});
    }

    function begin(offset) {
      var p = currentProgram();
      eng = new SoundEngine.Engine(ctx, {volume: +$('snd-vol').value / 100, seed: (Date.now() & 0xffff) + 1});
      eng.load(p, {offset: offset});
      eng.onend = finished;
      eng.start();
      segStart = offset;
      if (tickId) clearInterval(tickId);
      tickId = setInterval(function () { if (eng) eng.tick(); paint(); }, 400);
    }

    function start() {
      ensureCtx();
      begin(startAt);
      state = 'playing';
      if ($('snd-log')) $('snd-log').classList.add('hidden');
      media();
      paint();
    }

    function pause() {
      if (!eng) return;
      eng.pause().then(function () { paint(); });
      if (keep) keep.pause();
      state = 'paused';
      media();
      paint();
    }

    function resume() {
      if (!eng) return;
      ensureCtx();
      eng.resume().then(paint);
      state = 'playing';
      media();
      paint();
    }

    function banked() { return eng ? Math.max(0, eng.elapsed() - segStart) : 0; }

    function stop(done) {
      if (!eng) return;
      listened += banked();
      var e = eng;
      eng = null;
      if (tickId) { clearInterval(tickId); tickId = null; }
      if (ctx.state === 'suspended') ctx.resume();
      e.stop(done ? 0.2 : 1.5).then(function () { if (keep) keep.pause(); });
      startAt = 0;
      state = 'ended';
      showLog(done);
      media();
      paint();
    }

    function finished() { stop(true); }

    function jump(offset) {
      if (state === 'playing' || state === 'paused') {
        listened += banked();
        var old = eng;
        old.stop(0.4);
        if (ctx.state === 'suspended') ctx.resume();
        state = 'playing';
        begin(offset);
        media();
      } else {
        startAt = offset;
      }
      paint();
    }

    function showLog(done) {
      var box = $('snd-log');
      if (!box || listened < 20) return;
      var f = box.querySelector('form');
      f.minutes.value = (listened / 60).toFixed(1);
      f.before.value = $('snd-before').value;
      if (isMix) f.mix.value = encoded();
      $('snd-log-title').textContent = done ? 'Session complete. How was that?' : 'How was that?';
      $('snd-log-summary').textContent = 'You listened for ' + fmt(listened) + '.' +
        ($('snd-before').value !== '' ? ' Before, you rated your calm ' + $('snd-before').value + ' out of 10.' : '');
      box.classList.remove('hidden');
      box.scrollIntoView({behavior: reduced ? 'auto' : 'smooth', block: 'nearest'});
    }

    playBtn.addEventListener('click', function () {
      if (state === 'playing') pause();
      else if (state === 'paused') resume();
      else { listened = state === 'ended' ? 0 : listened; start(); }
    });
    stopBtn.addEventListener('click', function () { stop(false); });

    $('snd-vol').addEventListener('input', function () {
      $('snd-vol-out').textContent = this.value + '%';
      if (eng) eng.setVolume(+this.value / 100);
    });

    Array.prototype.forEach.call(document.querySelectorAll('.snd-stage'), function (b) {
      b.addEventListener('click', function () { jump(+b.dataset.start); });
    });

    document.addEventListener('visibilitychange', function () {
      // A phone may suspend the context behind our back; wake it if we did not pause.
      if (!document.hidden && state === 'playing' && ctx && ctx.state !== 'running') ctx.resume();
    });

    /* ── media session ────────────────────────────────────────── */

    function media() {
      if (!('mediaSession' in navigator)) return;
      try {
        navigator.mediaSession.metadata = new MediaMetadata({title: prog.name, artist: 'Meridian', album: 'Sound healing'});
        navigator.mediaSession.playbackState = state === 'playing' ? 'playing' : (state === 'paused' ? 'paused' : 'none');
        navigator.mediaSession.setActionHandler('play', function () { state === 'paused' ? resume() : start(); });
        navigator.mediaSession.setActionHandler('pause', pause);
        navigator.mediaSession.setActionHandler('stop', function () { stop(false); });
      } catch (e) {}
    }

    /* ── display ──────────────────────────────────────────────── */

    function elapsed() { return eng ? eng.elapsed() : startAt; }
    function stageIdx(t) {
      var st = prog.stages || [], i;
      for (i = st.length - 1; i >= 0; i--) if (t >= st[i].start) return i;
      return 0;
    }

    function paint() {
      var t = elapsed(), p = currentProgram();
      $('snd-clock').textContent = fmt(t);
      playBtn.textContent = state === 'playing' ? 'Pause' : (state === 'paused' ? 'Resume' : (state === 'ended' ? 'Play again' : (startAt > 0 ? 'Start here' : 'Start')));
      stopBtn.classList.toggle('hidden', !(state === 'playing' || state === 'paused'));
      if ($('snd-before-wrap')) $('snd-before-wrap').classList.toggle('opacity-60', state !== 'idle');
      var i = stageIdx(t);
      if (!isMix && prog.stages.length) {
        $('snd-stage-name').textContent = prog.stages[i].name;
        Array.prototype.forEach.call(document.querySelectorAll('.snd-stage'), function (b) {
          if (+b.dataset.i === i && state !== 'idle' && state !== 'ended') b.setAttribute('aria-current', 'step'); else b.removeAttribute('aria-current');
        });
      }
      var msg = '';
      if (state === 'playing') {
        msg = !isMix && prog.stages[i].note ? prog.stages[i].note : 'Playing.';
        if (ctx && ctx.state !== 'running') msg = 'Starting audio...';
      } else if (state === 'paused') msg = 'Paused.';
      else if (state === 'ended') msg = 'Stopped.';
      else msg = prog.headphones ? 'Put on headphones, set a low volume, and press Start.' : 'Set a low volume and press Start.';
      status.textContent = msg;
      if (p.sec > 0 && $('snd-total')) $('snd-total').textContent = 'of ' + Math.round(p.sec / 60) + ' min';
      else if ($('snd-total')) $('snd-total').textContent = 'until you stop it';
    }

    /* ── visual + breath pacer ────────────────────────────────── */

    var cv = $('snd-visual'), g2 = cv.getContext('2d'), breathEl = $('snd-breath'), lastWord = '';
    function size() {
      var dpr = Math.min(2, global.devicePixelRatio || 1);
      cv.width = Math.round(cv.clientWidth * dpr); cv.height = Math.round(cv.clientHeight * dpr);
      g2.setTransform(dpr, 0, 0, dpr, 0, 0);
      if (reduced) draw(performance.now());
    }
    global.addEventListener('resize', size);

    function hue() {
      if (prog.key === 'chakra' && cfg.chakraColors) return cfg.chakraColors[stageIdx(elapsed())] || '#e8a56b';
      return '#e8a56b';
    }
    function rgba(hex, a) {
      var n = parseInt(hex.slice(1), 16);
      return 'rgba(' + (n >> 16 & 255) + ',' + (n >> 8 & 255) + ',' + (n & 255) + ',' + a.toFixed(3) + ')';
    }

    function breath(now) {
      var bpm = +$('snd-br').value;
      if (!bpm || state !== 'playing') return null;
      var cycle = 60 / bpm, ph = (((now - breathT0) / 1000) % cycle) / cycle, inFrac = 0.4;   // out a little longer than in
      var ease = function (x) { return 0.5 - 0.5 * Math.cos(Math.PI * x); };
      if (ph < inFrac) return {k: ease(ph / inFrac), word: 'Breathe in', left: Math.ceil((inFrac - ph) * cycle)};
      return {k: 1 - ease((ph - inFrac) / (1 - inFrac)), word: 'Breathe out', left: Math.ceil((1 - ph) * cycle)};
    }

    function draw(now) {
      var w = cv.clientWidth, h = cv.clientHeight, m = Math.min(w, h), col = hue();
      g2.clearRect(0, 0, w, h);
      var b = breath(now);
      var word = b ? (reduced ? b.word + ' · ' + b.left : b.word) : '';
      if (word !== lastWord) { breathEl.textContent = word; lastWord = word; }
      if ($('snd-viz').value === 'off') return;
      var cx = w / 2, cy = h / 2;
      if (!reduced) {
        // Five ripples, each twelve seconds from center to edge.
        for (var i = 0; i < 5; i++) {
          var ph = ((now / 1000) / 12 + i / 5) % 1;
          var r = m * 0.12 + ph * Math.max(w, h) * 0.6;
          g2.beginPath(); g2.arc(cx, cy, r, 0, Math.PI * 2);
          g2.strokeStyle = rgba(col, 0.22 * Math.sin(ph * Math.PI));
          g2.lineWidth = 2; g2.stroke();
        }
      }
      var k = b && !reduced ? b.k : 0.5;
      var rr = m * (0.14 + 0.16 * k);
      var grad = g2.createRadialGradient(cx, cy, 0, cx, cy, rr * 1.6);
      grad.addColorStop(0, rgba(col, 0.55)); grad.addColorStop(0.6, rgba(col, 0.18)); grad.addColorStop(1, rgba(col, 0));
      g2.fillStyle = grad;
      g2.beginPath(); g2.arc(cx, cy, rr * 1.6, 0, Math.PI * 2); g2.fill();
    }

    var lastFrame = 0;
    function loop(now) {
      requestAnimationFrame(loop);
      if (document.hidden || now - lastFrame < 33) return;   // about 30 frames a second, none when hidden
      lastFrame = now;
      if (reduced) { var b = breath(now), word = b ? b.word + ' · ' + b.left : ''; if (word !== lastWord) draw(now); return; }
      draw(now);
    }
    $('snd-viz').addEventListener('change', function () { draw(performance.now()); });
    $('snd-br').addEventListener('change', function () { breathT0 = performance.now(); if (isMix) syncUrl(); draw(breathT0); });

    /* ── mixer ────────────────────────────────────────────────── */

    function encoded() { return SoundEngine.encodeMix(layers, types); }

    function mixUrl() {
      var q = 'mix=' + encodeURIComponent(encoded()), t = +$('snd-timer').value, br = +$('snd-br').value, n = $('snd-name').value.trim();
      if (t) q += '&t=' + t;
      if (br) q += '&br=' + br;
      if (n) q += '&n=' + encodeURIComponent(n);
      return cfg.baseUrl + '?' + q;
    }

    var syncTimer = null;
    function syncUrl() {
      clearTimeout(syncTimer);
      syncTimer = setTimeout(function () {
        var u = mixUrl();
        try { history.replaceState(null, '', u); } catch (e) {}
        $('snd-link').value = cfg.origin + u;
        var f = $('snd-save-form');
        f.mix.value = encoded(); f.t.value = $('snd-timer').value; f.br.value = $('snd-br').value; f.back.value = u;
        var lf = $('snd-log') && $('snd-log').querySelector('form');
        if (lf) { lf.mix.value = encoded(); lf.back.value = u; }
        $('snd-add').disabled = layers.length >= cfg.maxLayers;
      }, 150);
    }

    function setParam(l, name, v) {
      l.p[name] = v;
      if (!eng) return;
      if (name === 'mode') {
        // A different style is a different instrument: swap the voice.
        eng.removeLayer(l.id);
        l.id = 'L' + (nextId++);
        eng.addLayer({id: l.id, type: l.type, p: l.p});
      } else {
        eng.setParam(l.id, name, v, name === 'vol' ? 0.15 : 0.3);
      }
    }

    function field(l, spec) {
      var wrap = document.createElement('label');
      wrap.className = 'block text-sm min-w-0';
      var name = spec[0], title = document.createElement('span');
      title.className = 'font-medium text-gray-800';
      title.textContent = NAMES[name] || name;
      wrap.appendChild(title);
      if (spec[1] === 'enum') {
        var sel = document.createElement('select');
        sel.className = 'mt-1 w-full rounded-lg border border-gray-300 px-2 py-1.5 text-sm';
        spec[2].forEach(function (v) {
          var o = document.createElement('option'); o.value = v; o.textContent = (ENUM_LABELS[name] || {})[v] || v;
          if (v === l.p[name]) o.selected = true; sel.appendChild(o);
        });
        sel.addEventListener('change', function () { setParam(l, name, sel.value); syncUrl(); });
        wrap.appendChild(sel);
        return wrap;
      }
      var row = document.createElement('span'); row.className = 'flex items-center gap-2 mt-1';
      var rng = document.createElement('input'); rng.type = 'range'; rng.className = 'snd-range flex-1 min-w-0';
      rng.min = spec[1]; rng.max = spec[2]; rng.step = name === 'vol' || name === 'every' || name === 'density' ? 1 : (PITCH[name] ? 0.01 : 0.1);
      rng.value = l.p[name];
      var box = document.createElement('input'); box.type = 'number'; box.className = 'w-24 rounded-lg border border-gray-300 px-2 py-1 text-sm tabular-nums';
      box.min = spec[1]; box.max = spec[2]; box.step = 'any'; box.value = l.p[name];
      box.setAttribute('aria-label', (NAMES[name] || name) + ' in ' + spec[4]);
      var unit = document.createElement('span'); unit.className = 'text-xs text-gray-500 w-12'; unit.textContent = spec[4];
      function set(v, from) {
        v = Math.round(Math.max(spec[1], Math.min(spec[2], +v)) * 100) / 100;
        if (!isFinite(v)) return;
        if (from !== rng) rng.value = v;
        if (from !== box) box.value = v;
        setParam(l, name, v);
        if (name === 'beat' || name === 'rate') hint.textContent = SoundEngine.band(v) + ' range';
        syncUrl();
      }
      rng.addEventListener('input', function () { set(rng.value, rng); });
      box.addEventListener('change', function () { set(box.value, box); });
      row.appendChild(rng); row.appendChild(box); row.appendChild(unit);
      wrap.appendChild(row);
      var hint = document.createElement('span'); hint.className = 'block text-xs text-gray-500 mt-0.5';
      if (name === 'beat' || name === 'rate') hint.textContent = SoundEngine.band(+l.p[name]) + ' range';
      if (PITCH[name] && cfg.picks) {
        var pick = document.createElement('select');
        pick.className = 'mt-1 w-full rounded-lg border border-gray-200 px-2 py-1 text-xs text-gray-600';
        pick.setAttribute('aria-label', 'Pick a named tone');
        var o0 = document.createElement('option'); o0.value = ''; o0.textContent = 'Pick a named tone...'; pick.appendChild(o0);
        Object.keys(cfg.picks).forEach(function (grp) {
          var og = document.createElement('optgroup'); og.label = grp;
          cfg.picks[grp].forEach(function (pk) {
            if (pk[1] < spec[1] || pk[1] > spec[2]) return;
            var o = document.createElement('option'); o.value = pk[1]; o.textContent = pk[0]; og.appendChild(o);
          });
          if (og.children.length) pick.appendChild(og);
        });
        pick.addEventListener('change', function () { if (pick.value) set(pick.value, null); pick.value = ''; });
        wrap.appendChild(pick);
      }
      wrap.appendChild(hint);
      return wrap;
    }

    function renderLayers() {
      var host = $('snd-layers');
      host.innerHTML = '';
      if (!layers.length) {
        host.innerHTML = '<p class="text-sm text-gray-500">No layers yet. Add a sound below.</p>';
      }
      layers.forEach(function (l, i) {
        var t = types[l.type], card = document.createElement('div');
        card.className = 'border border-gray-200 rounded-xl p-4';
        var head = document.createElement('div'); head.className = 'flex items-start justify-between gap-3 mb-2';
        var hl = document.createElement('div');
        hl.innerHTML = '<p class="font-semibold text-gray-900"></p><p class="text-xs text-gray-500"></p>';
        hl.children[0].textContent = t.label + (t.headphones ? ' (headphones)' : '');
        hl.children[1].textContent = t.blurb;
        var rm = document.createElement('button'); rm.type = 'button'; rm.className = 'text-sm text-red-600 hover:text-red-700 flex-shrink-0';
        rm.textContent = 'Remove';
        rm.addEventListener('click', function () {
          if (eng) eng.removeLayer(l.id);
          layers.splice(layers.indexOf(l), 1);
          renderLayers(); syncUrl();
        });
        head.appendChild(hl); head.appendChild(rm); card.appendChild(head);
        var grid = document.createElement('div'); grid.className = 'grid grid-cols-1 sm:grid-cols-2 gap-3';
        t.params.forEach(function (spec) { grid.appendChild(field(l, spec)); });
        card.appendChild(grid);
        host.appendChild(card);
      });
      var hp = layers.some(function (l) { return types[l.type].headphones; });
      prog.headphones = hp;
    }

    if (isMix) {
      $('snd-add').addEventListener('change', function () {
        var t = this.value;
        this.value = '';
        if (!t || layers.length >= cfg.maxLayers) return;
        var p = {};
        types[t].params.forEach(function (s) { p[s[0]] = s[3]; });
        var l = {id: 'L' + (nextId++), type: t, p: p};
        layers.push(l);
        if (eng) eng.addLayer({id: l.id, type: l.type, p: l.p});
        renderLayers(); syncUrl();
      });
      $('snd-timer').addEventListener('change', syncUrl);
      $('snd-name').addEventListener('input', syncUrl);
      renderLayers();
      syncUrl();
    }

    /* ── copy link ────────────────────────────────────────────── */

    $('snd-copy').addEventListener('click', function () {
      var input = $('snd-link'), btn = this;
      var done = function () { btn.textContent = 'Copied'; setTimeout(function () { btn.textContent = 'Copy'; }, 2000); };
      if (navigator.clipboard) navigator.clipboard.writeText(input.value).then(done, function () { input.select(); });
      else { input.select(); try { document.execCommand('copy'); done(); } catch (e) {} }
    });

    size();
    paint();
    playBtn.disabled = false;
    requestAnimationFrame(loop);
    if (reduced) draw(performance.now());

    // For tests and the console.
    global.SoundPlayer.state = function () { return {state: state, elapsed: elapsed(), listened: listened + banked(), ctx: ctx && ctx.state, layers: eng ? eng.voices.length : 0}; };
  }

  global.SoundPlayer = {mount: mount};
}(window));
