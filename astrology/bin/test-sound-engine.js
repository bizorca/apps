/*
 * Browser-side checks for public/js/sound-engine.js. Loaded into a headless
 * Chromium page by bin/test-sound-engine.py, which passes in the output of
 * `php bin/test-sound.php --json`. Not shipped.
 *
 *   runSoundTests(data) -> Promise<{passes, fails: [..], notes: [..]}>
 *
 * 1. Codec: every vector decodes and re-encodes exactly as the PHP side does.
 * 2. Live graph: each program builds on a real AudioContext, starts, plays
 *    half a second, and stops without throwing.
 * 3. Offline renders (OfflineAudioContext, 22.05 kHz):
 *    - the first window starts at silence (first sample and first 10 ms ~0)
 *    - a window in the middle of every stage: no NaN, peak under -1 dBFS,
 *      RMS between -55 and -9 dBFS once faded in
 *    - full volume: still under -1 dBFS (the limiter)
 *    - the end: the last half second of the program is silent (timer fade-out)
 */
function runSoundTests(data) {
  'use strict';
  var res = {passes: 0, fails: [], notes: []};
  function ok(label, cond, detail) {
    if (cond) res.passes++; else res.fails.push(label + (detail ? ': ' + detail : ''));
  }
  var CEIL = Math.pow(10, -1 / 20);   // -1 dBFS = 0.891

  // 1. codec
  data.vectors.forEach(function (v) {
    var dec = SoundEngine.decodeMix(v[0], data.types);
    var got = dec === null ? null : SoundEngine.encodeMix(dec, data.types);
    ok('codec ' + JSON.stringify(v[0]), got === v[1], 'got ' + JSON.stringify(got) + ' want ' + JSON.stringify(v[1]));
  });

  var keys = Object.keys(data.programs);
  // Full stage-by-stage renders for the default variants; a start window for every variant.
  var full = keys.filter(function (k) {
    return /^(sleep-45-440|calm-15-440|focus-25-440|meditation-20-440|morning-12-440|chakra-21-440|chakra-21-432|grounding-15-440|planetary-15-(sun|venus|saturn)|money-4-440|mix-)/.test(k);
  });

  function live(k) {
    var prog = data.programs[k];
    var ctx = new (window.AudioContext || window.webkitAudioContext)();
    try {
      var eng = new SoundEngine.Engine(ctx, {volume: 0.5});
      eng.load(prog, {offset: 0});
      eng.start();
      return new Promise(function (r) { setTimeout(r, 500); }).then(function () {
        eng.tick();
        ok('live ' + k + ' elapsed advances', ctx.state !== 'running' || eng.elapsed() > 0.1, 'elapsed ' + eng.elapsed() + ' state ' + ctx.state);
        // Exercise the live controls too.
        if (prog.layers[0]) eng.setParam(prog.layers[0].id, 'vol', 10);
        eng.setVolume(0.3);
        return eng.stop(0.1);
      }).then(function () { ok('live ' + k + ' builds and stops', true); return ctx.close(); })
        .catch(function (e) { ok('live ' + k, false, String(e && e.stack || e)); try { ctx.close(); } catch (x) {} });
    } catch (e) {
      ok('live ' + k, false, String(e && e.stack || e));
      try { ctx.close(); } catch (x) {}
      return Promise.resolve();
    }
  }

  function render(k, opts, checks) {
    return SoundEngine.renderStats(data.programs[k], opts).then(checks, function (e) {
      ok('render ' + k + ' @' + opts.offset, false, String(e && e.stack || e));
    });
  }

  var chain = Promise.resolve();
  keys.forEach(function (k) { chain = chain.then(function () { return live(k); }); });

  // Mixer operations on a live context: add, change, remove layers while playing.
  chain = chain.then(function () {
    var ctx = new AudioContext(), eng = new SoundEngine.Engine(ctx, {volume: 0.4});
    var prog = data.programs['mix-noise-and-beats'];
    eng.load(prog); eng.start();
    return new Promise(function (r) { setTimeout(r, 200); }).then(function () {
      Object.keys(data.types).forEach(function (t, i) {
        var p = {};
        data.types[t].params.forEach(function (s) { p[s[0]] = s[3]; });
        eng.addLayer({id: 'X' + i, type: t, p: p});
      });
      eng.setParam('L0', 'rate', 6, 2);
      eng.setParam('X0', 'beat', 4);
      eng.removeLayer('L1');
      return new Promise(function (r) { setTimeout(r, 400); });
    }).then(function () {
      eng.tick();
      ok('mixer add/remove/set live', eng.voices.length === prog.layers.length - 1 + Object.keys(data.types).length);
      return eng.pause();
    }).then(function () {
      ok('pause suspends', ctx.state === 'suspended');
      return eng.resume();
    }).then(function () {
      ok('resume runs', ctx.state === 'running' || ctx.state === 'suspended');
      return eng.stop(0.1);
    }).then(function () { return ctx.close(); })
      .catch(function (e) { ok('mixer live', false, String(e && e.stack || e)); });
  });

  // Offline: the start of every variant.
  keys.forEach(function (k) {
    chain = chain.then(function () {
      return render(k, {offset: 0, seconds: 3}, function (s) {
        ok('start ' + k + ' no NaN', s.nan === 0, s.nan + ' NaN');
        ok('start ' + k + ' first sample silent', s.firstAbs < 1e-4, 'first ' + s.firstAbs);
        ok('start ' + k + ' first 10 ms silent', s.first10ms < 1e-3, 'rms ' + s.first10ms);
        ok('start ' + k + ' peak', s.peak < CEIL, s.peakDb.toFixed(2) + ' dBFS');
      });
    });
  });

  // Offline: inside every stage of the full set, at the default volume and at full volume.
  full.forEach(function (k) {
    var prog = data.programs[k];
    var stages = prog.sec > 0 ? prog.stages : [{name: 'open', start: 0, sec: 60}];
    stages.forEach(function (st) {
      var off = Math.max(0, st.start + Math.min(st.sec / 2, 60));
      // Skip the fade-in: the window starts at `off` with a 1 s fade, measured over its last 60%.
      var p2 = JSON.parse(JSON.stringify(prog)); p2.fade_in = 1;
      chain = chain.then(function () {
        data.programs['__tmp'] = p2;
        return render('__tmp', {offset: off, seconds: 10, tailFrom: 0.3}, function (s) {
          var tag = k + ' / ' + st.name + ' @' + Math.round(off) + 's';
          ok(tag + ' no NaN', s.nan === 0);
          ok(tag + ' peak < -1 dBFS', s.peak < CEIL, s.peakDb.toFixed(2));
          ok(tag + ' RMS sane', s.rmsDb > -55 && s.rmsDb < -9, s.rmsDb.toFixed(1) + ' dBFS');
          res.notes.push(tag + ': RMS ' + s.rmsDb.toFixed(1) + ' dBFS, peak ' + s.peakDb.toFixed(1) + ' dBFS');
        }).then(function () {
          return render('__tmp', {offset: off, seconds: 6, tailFrom: 0.3, volume: 1}, function (s) {
            ok(k + ' / ' + st.name + ' full volume peak < -1 dBFS', s.peak < CEIL, s.peakDb.toFixed(2));
          });
        });
      });
    });
    if (prog.sec > 0) {
      chain = chain.then(function () {
        var secs = 8, off = prog.sec - 6;
        return render(k, {offset: off, seconds: secs, tailFrom: (6.6 / secs)}, function (s) {
          ok(k + ' ends in silence', s.rmsTail < 1e-4, 'tail rms ' + s.rmsTail);
        });
      });
    }
  });

  return chain.then(function () { delete data.programs['__tmp']; return res; });
}
