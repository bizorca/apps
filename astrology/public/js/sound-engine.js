/*
 * SoundEngine: every sound synthesized live with the Web Audio API.
 * No audio files, no libraries. Works with an AudioContext (to listen) or an
 * OfflineAudioContext (to test: bin/test-sound-engine.py renders each preset).
 *
 *   var eng = new SoundEngine.Engine(ctx, {volume: 0.6, seed: 7});
 *   eng.load(program, {offset: 0});   // program JSON from includes/sound.php
 *   eng.start();                       // fades in from silence
 *   eng.setVolume(0.4); eng.pause(); eng.resume(); eng.stop(2);
 *   eng.setParam('L0', 'beat', 6);     // live change (the mixer)
 *   eng.addLayer({id, type, p}); eng.removeLayer(id);
 *
 * Signal chain:  layers -> bus -> fade -> pause -> master -> limiter -> destination
 *   fade     program fade-in from 0, fade-out at the end of the timer, stop()
 *   pause    a 0.25 s duck before suspending, so pause never clicks
 *   master   the volume slider
 *   limiter  a soft-knee wave shaper: linear to 0.5, then a tanh knee that can
 *            never pass 0.87 (about -1.2 dBFS). A DynamicsCompressor was
 *            avoided on purpose: Chrome adds automatic make-up gain to it.
 *
 * Parameters ride a piecewise-linear timeline in program seconds (Param). A
 * preset's stages become ramps on those timelines, scheduled up front on the
 * AudioParams, so a 45-minute glide from alpha to delta needs no timers at all.
 * Struck sounds (bowls, gong, tanpura plucks, chimes) are events: a lookahead
 * scheduler creates them a few seconds ahead, reading the timeline for their
 * pitch and loudness at the moment they sound.
 *
 * Every gain change is a ramp. Linear, not exponential, wherever a value has
 * to reach zero (exponential ramps cannot), and setTargetAtTime for decays.
 */
(function (global) {
  'use strict';

  var TAU = Math.PI * 2;

  /* ─────────────────────────────────────────────────────── helpers ───── */

  function mulberry32(a) {
    return function () {
      a |= 0; a = (a + 0x6D2B79F5) | 0;
      var t = Math.imul(a ^ (a >>> 15), 1 | a);
      t = (t + Math.imul(t ^ (t >>> 7), 61 | t)) ^ t;
      return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
    };
  }

  /** Layer loudness: 0-100 to a gain, with a gentle curve so low settings stay usable. */
  function volGain(max) {
    return function (v) { v = Math.max(0, Math.min(100, v)) / 100; return max * Math.pow(v, 1.6); };
  }
  function ident(v) { return v; }

  /* ─────────────────────────────────────────── the parameter timeline ───── */

  function Param(eng, v0) {
    this.eng = eng;
    this.pts = [[0, v0]];
    this.targets = [];
  }
  Param.prototype.at = function (pt) {
    var p = this.pts, i;
    if (pt <= p[0][0]) {
      // ties at the first time: the last point at that time wins
      var v = p[0][1];
      for (i = 1; i < p.length && p[i][0] <= pt; i++) v = p[i][1];
      return v;
    }
    for (i = p.length - 1; i >= 0; i--) {
      if (p[i][0] <= pt) {
        if (i === p.length - 1) return p[i][1];
        var a = p[i], b = p[i + 1];
        if (b[0] === a[0]) return b[1];
        return a[1] + (b[1] - a[1]) * (pt - a[0]) / (b[0] - a[0]);
      }
    }
    return p[p.length - 1][1];
  };
  /** Add a ramp from whatever the value is at ptStart to v at ptEnd. Call in time order. */
  Param.prototype.addRamp = function (ptStart, ptEnd, v) {
    var cur = this.at(ptStart);
    this.pts.push([ptStart, cur], [Math.max(ptStart, ptEnd), v]);
  };
  Param.prototype.bind = function (ap, fn) {
    fn = fn || ident;
    this.targets.push({ap: ap, fn: fn});
    return this;
  };
  /** Schedule the whole timeline from program time fromPt on every bound AudioParam. */
  Param.prototype.apply = function (fromPt) {
    var eng = this.eng, self = this;
    this.targets.forEach(function (tg) {
      var v0 = tg.fn(self.at(fromPt));
      try { tg.ap.value = v0; } catch (e) {}
      tg.ap.setValueAtTime(v0, eng.ct(fromPt));
      self.pts.forEach(function (p) {
        if (p[0] > fromPt) tg.ap.linearRampToValueAtTime(tg.fn(p[1]), eng.ct(p[0]));
      });
    });
  };
  /** A live change: glide to v over `sec` from now, dropping anything scheduled. */
  Param.prototype.setNow = function (v, sec) {
    var eng = this.eng, now = eng.elapsed(), cur = this.at(now), self = this;
    sec = sec == null ? 0.12 : sec;
    this.pts = [[now, cur], [now + sec, v]];
    if (!eng.started) { this.pts = [[0, v]]; return; }
    var ct = Math.max(eng.ctx.currentTime, eng.ct(now));
    this.targets.forEach(function (tg) {
      tg.ap.cancelScheduledValues(ct);
      tg.ap.setValueAtTime(tg.fn(cur), ct);
      tg.ap.linearRampToValueAtTime(tg.fn(v), ct + sec);
    });
  };

  /* ─────────────────────────────────────────────────── noise buffers ───── */

  /**
   * An 8-second stereo buffer that loops without a seam: generate N + F
   * samples and equal-power crossfade the tail into the head, so the last
   * sample runs straight on into the first. Normalized to an RMS of 0.2.
   */
  function loopBuffer(ctx, rnd, gen) {
    var sr = ctx.sampleRate, N = Math.round(sr * 8), F = Math.round(sr * 0.25);
    var buf = ctx.createBuffer(2, N, sr);
    for (var ch = 0; ch < 2; ch++) {
      var x = gen(N + F, sr, rnd);
      var out = buf.getChannelData(ch), i, sum = 0;
      for (i = F; i < N; i++) out[i] = x[i];
      for (i = 0; i < F; i++) {
        var w = (i / F) * Math.PI / 2;
        out[i] = x[i] * Math.sin(w) + x[N + i] * Math.cos(w);
      }
      for (i = 0; i < N; i++) sum += out[i] * out[i];
      var g = 0.2 / Math.sqrt(sum / N || 1);
      for (i = 0; i < N; i++) out[i] *= g;
    }
    return buf;
  }

  function white(n, sr, rnd) {
    var x = new Float32Array(n);
    for (var i = 0; i < n; i++) x[i] = rnd() * 2 - 1;
    return x;
  }

  /** Paul Kellet's refined pink filter (public domain, music-dsp 1999). */
  function pink(n, sr, rnd) {
    var x = new Float32Array(n), b0 = 0, b1 = 0, b2 = 0, b3 = 0, b4 = 0, b5 = 0, b6 = 0;
    for (var i = 0; i < n; i++) {
      var w = rnd() * 2 - 1;
      b0 = 0.99886 * b0 + w * 0.0555179; b1 = 0.99332 * b1 + w * 0.0750759;
      b2 = 0.96900 * b2 + w * 0.1538520; b3 = 0.86650 * b3 + w * 0.3104856;
      b4 = 0.55000 * b4 + w * 0.5329522; b5 = -0.7616 * b5 - w * 0.0168980;
      x[i] = b0 + b1 + b2 + b3 + b4 + b5 + b6 + w * 0.5362;
      b6 = w * 0.115926;
    }
    return x;
  }

  /** One-pole high-pass in place (removes the DC drift brown noise wanders into). */
  function highpass(x, sr, fc) {
    var a = Math.exp(-TAU * fc / sr), py = 0, px = 0;
    for (var i = 0; i < x.length; i++) { var y = a * (py + x[i] - px); px = x[i]; py = y; x[i] = y; }
    return x;
  }

  function brown(n, sr, rnd) {
    var x = new Float32Array(n), last = 0;
    for (var i = 0; i < n; i++) { last = (last + 0.02 * (rnd() * 2 - 1)) / 1.02; x[i] = last * 3.5; }
    return highpass(x, sr, 18);
  }

  /** Rain: high-passed pink hiss plus scattered drops (short damped sines). */
  function rain(n, sr, rnd) {
    var x = highpass(pink(n, sr, rnd), sr, 700), i;
    for (i = 0; i < n; i++) x[i] *= 0.5;
    var drops = Math.round(n / sr * 55);
    for (var d = 0; d < drops; d++) {
      var at = Math.floor(rnd() * n), f = 1800 + rnd() * 3400, tau = (0.002 + rnd() * 0.006) * sr;
      var amp = 0.15 + 1.2 * Math.pow(rnd(), 3), len = Math.min(n - at, Math.round(tau * 6));
      for (i = 0; i < len; i++) {
        x[at + i] += amp * Math.sin(TAU * f * i / sr) * Math.exp(-i / tau) * (1 - Math.exp(-i / (0.0004 * sr)));
      }
    }
    return x;
  }

  var GENERATORS = {white: white, pink: pink, brown: brown, rain: rain};

  /* ────────────────────────────────────────────────────────── voices ───── */

  // Peak-ish gain of each layer type at volume 100, before the master.
  // Tuned so the presets sit around -24 to -30 dBFS RMS at the default volume
  // (measured by bin/test-sound-engine.py --notes).
  var LEVEL = {bin: 0.9, iso: 1.0, mon: 0.8, bowl: 1.1, crys: 0.85, gong: 1.2, drone: 1.0,
               chime: 1.0, white: 1.6, pink: 2.0, brown: 2.2, ocean: 3.6, rain: 2.2};

  /** Bowl partials: close to the ring modes in Rayleigh's Theory of Sound and to measured bowls. */
  var BOWL = {ratio: [1, 2.76, 5.18, 8.35], amp: [1, 0.42, 0.18, 0.08], decay: [16, 9, 5, 2.8], beat: [0.7, 1.5, 2.3, 3.1]};
  /** Gong: inharmonic partials; the higher ones bloom later, which is what a rolled mallet sounds like. */
  var GONG = [1, 1.47, 1.98, 2.52, 2.97, 3.53, 4.12, 4.67, 5.38, 6.03, 6.9, 7.8];
  /** Free-bar ratios for chime tubes, and a five-note scale. */
  var CHIME = {ratio: [1, 2.756, 5.404], amp: [1, 0.3, 0.1], decay: [4.5, 2.2, 1.0]};
  var PENTA = [1, 9 / 8, 5 / 4, 3 / 2, 5 / 3, 2];

  function osc(ctx, type, freq) {
    var o = ctx.createOscillator();
    if (type && typeof type !== 'string') o.setPeriodicWave(type); else o.type = type || 'sine';
    o.frequency.value = freq;
    return o;
  }
  function gain(ctx, v) { var g = ctx.createGain(); g.gain.value = v; return g; }
  function cs(ctx, v) { var c = ctx.createConstantSource(); c.offset.value = v; return c; }
  /** Disconnect a short-lived node chain once its source ends. */
  function onEnd(src, nodes) {
    src.onended = function () { nodes.forEach(function (n) { try { n.disconnect(); } catch (e) {} }); };
  }

  /**
   * Build one layer. Returns {id, type, out, params, sources, schedule(toPt), stopAt(ct)}.
   * `out` is the layer gain (driven by `vol`). Continuous sources go in `sources`
   * and start with the engine; event voices implement schedule().
   */
  function makeVoice(eng, layer) {
    var ctx = eng.ctx, p = layer.p, rnd = mulberry32(eng.seed + hash(layer.id)), v = {
      id: layer.id, type: layer.type, params: {}, sources: [], out: gain(ctx, 0), next: null, born: 0
    };
    function param(name, fn, ap) {
      var pr = new Param(eng, +p[name]);
      if (ap) pr.bind(ap, fn);
      v.params[name] = pr;
      return pr;
    }
    param('vol', volGain(LEVEL[layer.type] || 0.4), v.out.gain);

    switch (layer.type) {
      case 'bin':
      case 'mon': {
        var car = cs(ctx, p.carrier), bt = cs(ctx, p.beat);
        param('carrier', ident, car.offset);
        param('beat', ident, bt.offset);
        var l = osc(ctx, 'sine', 0), r = osc(ctx, 'sine', 0);
        var neg = gain(ctx, -0.5), pos = gain(ctx, 0.5);
        car.connect(l.frequency); car.connect(r.frequency);
        bt.connect(neg); neg.connect(l.frequency);
        bt.connect(pos); pos.connect(r.frequency);
        if (layer.type === 'bin') {
          // One tone per ear, hard-routed, as in the Slack Tide generator.
          var m = ctx.createChannelMerger(2);
          l.connect(m, 0, 0); r.connect(m, 0, 1); m.connect(v.out);
        } else {
          var half = gain(ctx, 0.5);
          l.connect(half); r.connect(half); half.connect(v.out);
        }
        v.sources.push(car, bt, l, r);
        break;
      }

      case 'iso': {
        var tone = osc(ctx, 'sine', p.carrier), amp = gain(ctx, 0), lfo = osc(ctx, 'sine', p.rate);
        param('carrier', ident, tone.frequency);
        param('rate', ident, lfo.frequency);
        // Sine LFO shaped into a soft-edged on/off pulse between 0 and 1: no clicks.
        var sh = ctx.createWaveShaper(), n = 1024, curve = new Float32Array(n), k = Math.tanh(4);
        for (var i = 0; i < n; i++) { var s = i / (n - 1) * 2 - 1; curve[i] = 0.5 * (1 + Math.tanh(4 * s) / k); }
        sh.curve = curve;
        lfo.connect(sh); sh.connect(amp.gain);
        tone.connect(amp); amp.connect(v.out);
        v.sources.push(tone, lfo);
        break;
      }

      case 'bowl': {
        param('freq');
        param('every');
        if (p.mode === 'r') {
          // Rimmed: the partials sustain, and the mallet going round the rim
          // makes a slow swell (about one turn every two seconds).
          var f = cs(ctx, p.freq);
          v.params.freq.bind(f.offset);
          var swell = gain(ctx, 0.75), sl = osc(ctx, 'sine', 0.45), sd = gain(ctx, 0.25);
          sl.connect(sd); sd.connect(swell.gain); swell.connect(v.out);
          for (var j = 0; j < 3; j++) {
            [-1, 1].forEach(function (sign) {
              var o = osc(ctx, 'sine', 0), rg = gain(ctx, BOWL.ratio[j] + sign * BOWL.beat[j] / 2 / Math.max(60, p.freq));
              f.connect(rg); rg.connect(o.frequency);
              var g = gain(ctx, BOWL.amp[j] * (j === 0 ? 0.5 : 0.35));
              o.connect(g); g.connect(swell);
              v.sources.push(o);
            });
          }
          v.sources.push(f, sl);
        } else {
          v.schedule = function (toPt) {
            if (v.next === null) v.next = v.born + 0.3;
            while (v.next < toPt) {
              var t = v.next;
              if (v.params.vol.at(t) > 0.5) strikeBowl(eng, v, t, v.params.freq.at(t), 0.8 + 0.2 * rnd());
              v.next = t + v.params.every.at(t) * (0.85 + 0.3 * rnd());
            }
          };
        }
        break;
      }

      case 'crys': {
        var fc = cs(ctx, p.freq);
        param('freq', ident, fc.offset);
        var shimmer = gain(ctx, 0.85), sh2 = osc(ctx, 'sine', 0.07), shd = gain(ctx, 0.15);
        sh2.connect(shd); shd.connect(shimmer.gain); shimmer.connect(v.out);
        // A doublet 0.35 Hz apart for the slow beating, and a faint upper partial.
        [[1, 0, 0.5], [1, 0.35, 0.5], [2.76, 0, 0.05]].forEach(function (d) {
          var o = osc(ctx, 'sine', d[1]), rg = gain(ctx, d[0]);
          fc.connect(rg); rg.connect(o.frequency);
          var g = gain(ctx, d[2]); o.connect(g); g.connect(shimmer);
          v.sources.push(o);
        });
        v.sources.push(fc, sh2);
        break;
      }

      case 'gong': {
        param('freq'); param('every');
        v.schedule = function (toPt) {
          if (v.next === null) v.next = v.born + 0.8;
          while (v.next < toPt) {
            var t = v.next;
            if (v.params.vol.at(t) > 0.5) strikeGong(eng, v, t, v.params.freq.at(t), rnd);
            v.next = t + v.params.every.at(t) * (0.9 + 0.2 * rnd());
          }
        };
        break;
      }

      case 'drone': {
        param('root');
        if (p.mode === 'p') {
          var rc = cs(ctx, p.root);
          v.params.root.bind(rc.offset);
          var lp = ctx.createBiquadFilter(); lp.type = 'lowpass'; lp.Q.value = 0.7;
          v.params.root.bind(lp.frequency, function (x) { return Math.min(8000, x * 5); });
          var pg = gain(ctx, 1); lp.connect(pg); pg.connect(v.out);
          var pl = osc(ctx, 'sine', 0.04), pd = gain(ctx, 0.12); pl.connect(pd); pd.connect(pg.gain);
          [[1, 0, 0.45], [1, 0.25, 0.3], [1.5, 0, 0.25], [2, 0.15, 0.18]].forEach(function (d) {
            var o = osc(ctx, eng.wave('pad'), d[1]), rg = gain(ctx, d[0]);
            rc.connect(rg); rg.connect(o.frequency);
            var g = gain(ctx, d[2]); o.connect(g); g.connect(lp);
            v.sources.push(o);
          });
          v.sources.push(rc, pl);
        } else {
          // Tanpura: Pa (low fifth), Sa, Sa, low Sa, over and over, each pluck
          // ringing long enough to overlap the next.
          var pattern = [0.75, 1, 1, 0.5], step = 1.3, idx = 0;
          v.schedule = function (toPt) {
            if (v.next === null) v.next = v.born + 0.2;
            while (v.next < toPt) {
              var t = v.next;
              if (v.params.vol.at(t) > 0.5) pluck(eng, v, t, v.params.root.at(t) * pattern[idx % 4], rnd);
              idx++;
              v.next = t + step * (idx % 4 === 0 ? 1.25 : 1) * (0.97 + 0.06 * rnd());
            }
          };
        }
        break;
      }

      case 'chime': {
        param('key'); param('density');
        v.schedule = function (toPt) {
          if (v.next === null) v.next = v.born + 0.5 + rnd() * 2;
          while (v.next < toPt) {
            var t = v.next;
            if (v.params.vol.at(t) > 0.5) chime(eng, v, t, v.params.key.at(t) * PENTA[Math.floor(rnd() * PENTA.length)], rnd);
            var rate = Math.max(0.5, v.params.density.at(t)) / 60;
            v.next = t + Math.max(0.15, -Math.log(1 - rnd()) / rate);
          }
        };
        break;
      }

      case 'white':
      case 'pink':
      case 'brown':
      case 'rain': {
        var src = ctx.createBufferSource();
        src.buffer = eng.buffer(layer.type);
        src.loop = true;
        if (layer.type === 'rain') {
          var soft = ctx.createBiquadFilter(); soft.type = 'lowpass'; soft.frequency.value = 7500;
          src.connect(soft); soft.connect(v.out);
        } else {
          src.connect(v.out);
        }
        v.sources.push(src);
        break;
      }

      case 'ocean': {
        param('period');
        var on = ctx.createBufferSource(); on.buffer = eng.buffer('brown'); on.loop = true;
        var op = ctx.createBufferSource(); op.buffer = eng.buffer('pink'); op.loop = true;
        var opg = gain(ctx, 0.35);
        var lpf = ctx.createBiquadFilter(); lpf.type = 'lowpass'; lpf.frequency.value = 650; lpf.Q.value = 0.5;
        var sw = gain(ctx, 0.5);
        on.connect(lpf); op.connect(opg); opg.connect(lpf); lpf.connect(sw); sw.connect(v.out);
        // Swells: a slow rise and a quicker fall, plus a second, longer swell so
        // no two waves are quite the same.
        var w1 = osc(ctx, eng.wave('swell'), 1 / p.period), w2 = osc(ctx, 'sine', 1 / (p.period * 2.618));
        v.params.period.bind(w1.frequency, function (x) { return 1 / x; });
        v.params.period.bind(w2.frequency, function (x) { return 1 / (x * 2.618); });
        var d1 = gain(ctx, 0.38), d2 = gain(ctx, 0.12), f1 = gain(ctx, 420), f2 = gain(ctx, 120);
        w1.connect(d1); d1.connect(sw.gain); w2.connect(d2); d2.connect(sw.gain);
        w1.connect(f1); f1.connect(lpf.frequency); w2.connect(f2); f2.connect(lpf.frequency);
        v.sources.push(on, op, w1, w2);
        break;
      }

      default:
        throw new Error('Unknown layer type: ' + layer.type);
    }
    return v;
  }

  function hash(s) {
    var h = 2166136261;
    for (var i = 0; i < s.length; i++) { h ^= s.charCodeAt(i); h = Math.imul(h, 16777619); }
    return h >>> 0;
  }

  /** When an event should start in context time, nudged forward if the scheduler is late. */
  function evTime(eng, pt) {
    return Math.max(eng.ct(pt), eng.ctx.currentTime + 0.01);
  }

  function strikeBowl(eng, v, pt, f, vel) {
    var ctx = eng.ctx, t = evTime(eng, pt), end = t + BOWL.decay[0] * 1.2;
    for (var k = 0; k < BOWL.ratio.length; k++) {
      var pf = f * BOWL.ratio[k];
      if (pf > ctx.sampleRate / 2.2) break;
      var g = ctx.createGain();
      g.gain.setValueAtTime(0, t);
      g.gain.linearRampToValueAtTime(BOWL.amp[k] * vel * 0.5, t + 0.006);
      g.gain.setTargetAtTime(0, t + 0.006, BOWL.decay[k] / 6.9);
      g.connect(v.out);
      for (var s = -1; s <= 1; s += 2) {
        var o = osc(ctx, 'sine', pf + s * BOWL.beat[k] / 2);
        o.connect(g); o.start(t); o.stop(end);
        if (s === 1) onEnd(o, [g]);
      }
    }
  }

  function strikeGong(eng, v, pt, f, rnd) {
    var ctx = eng.ctx, t = evTime(eng, pt), end = t + 40;
    for (var k = 0; k < GONG.length; k++) {
      var pf = f * GONG[k] * (1 + (rnd() - 0.5) * 0.004);
      if (pf > ctx.sampleRate / 2.2) break;
      var peak = 0.28 / (1 + 0.35 * k), rise = 1.2 + 0.35 * k, dec = 32 / (1 + 0.25 * k);
      var g = ctx.createGain();
      g.gain.setValueAtTime(0, t);
      g.gain.linearRampToValueAtTime(peak, t + rise);
      g.gain.setTargetAtTime(0, t + rise, dec / 6.9);
      g.connect(v.out);
      var o = osc(ctx, 'sine', pf);
      o.connect(g); o.start(t); o.stop(end);
      onEnd(o, [g]);
    }
    // The wash: pink noise through a band that sweeps up as the gong blooms.
    var n = ctx.createBufferSource(); n.buffer = eng.buffer('pink'); n.loop = true;
    var bp = ctx.createBiquadFilter(); bp.type = 'bandpass'; bp.Q.value = 1.2;
    bp.frequency.setValueAtTime(Math.max(120, f * 3), t);
    bp.frequency.exponentialRampToValueAtTime(Math.min(6000, f * 30), t + 5);
    bp.frequency.setTargetAtTime(Math.max(200, f * 6), t + 5, 6);
    var ng = ctx.createGain();
    ng.gain.setValueAtTime(0, t);
    ng.gain.linearRampToValueAtTime(0.35, t + 3.5);
    ng.gain.setTargetAtTime(0, t + 3.5, 3);
    n.connect(bp); bp.connect(ng); ng.connect(v.out);
    n.start(t, rnd() * 7); n.stop(t + 30);
    onEnd(n, [bp, ng]);
  }

  function pluck(eng, v, pt, f, rnd) {
    var ctx = eng.ctx, t = evTime(eng, pt), end = t + 9;
    var lp = ctx.createBiquadFilter(); lp.type = 'lowpass'; lp.Q.value = 2.5;
    // The jawari bridge makes the brightness bloom and settle: sweep the filter.
    lp.frequency.setValueAtTime(Math.min(9000, f * 4), t);
    lp.frequency.linearRampToValueAtTime(Math.min(11000, f * 18), t + 0.35);
    lp.frequency.setTargetAtTime(Math.min(9000, f * 5), t + 0.35, 1.2);
    var g = ctx.createGain();
    g.gain.setValueAtTime(0, t);
    g.gain.linearRampToValueAtTime(0.22, t + 0.012);
    g.gain.setTargetAtTime(0, t + 0.012, 1.7);
    lp.connect(g); g.connect(v.out);
    for (var s = 0; s < 2; s++) {
      var o = osc(ctx, eng.wave('tanpura'), f * (s ? 1.0012 : 0.9994));
      o.connect(lp); o.start(t); o.stop(end);
      if (s) onEnd(o, [lp, g]);
    }
  }

  function chime(eng, v, pt, f, rnd) {
    var ctx = eng.ctx, t = evTime(eng, pt), vel = 0.4 + 0.6 * rnd(), end = t + CHIME.decay[0] * 1.3;
    var pan = ctx.createStereoPanner ? ctx.createStereoPanner() : null, dest = v.out;
    if (pan) { pan.pan.value = rnd() * 1.4 - 0.7; pan.connect(v.out); dest = pan; }
    for (var k = 0; k < CHIME.ratio.length; k++) {
      var pf = f * CHIME.ratio[k];
      if (pf > ctx.sampleRate / 2.2) break;
      var g = ctx.createGain();
      g.gain.setValueAtTime(0, t);
      g.gain.linearRampToValueAtTime(CHIME.amp[k] * vel * 0.35, t + 0.003);
      g.gain.setTargetAtTime(0, t + 0.003, CHIME.decay[k] / 6.9);
      g.connect(dest);
      var o = osc(ctx, 'sine', pf);
      o.connect(g); o.start(t); o.stop(end);
      onEnd(o, k === 0 && pan ? [g, pan] : [g]);
    }
  }

  /* ────────────────────────────────────────────────────────── engine ───── */

  function Engine(ctx, opts) {
    opts = opts || {};
    this.ctx = ctx;
    this.seed = opts.seed || 1;
    this.voices = [];
    this.buffers = {};
    this.waves = {};
    this.started = false;
    this.ended = false;
    this.offset = 0;
    this.t0 = 0;
    this.program = null;
    this.onend = null;
    this.horizon = opts.horizon || 8;

    this.bus = gain(ctx, 1);
    this.fade = gain(ctx, 0);
    this.duck = gain(ctx, 1);
    this.master = gain(ctx, Math.pow(opts.volume == null ? 0.6 : opts.volume, 2));
    this.pre = gain(ctx, 0.5);           // the limiter curve covers inputs -2..2
    this.limiter = ctx.createWaveShaper();
    this.limiter.curve = Engine.limiterCurve();
    this.limiter.oversample = '2x';
    this.bus.connect(this.fade); this.fade.connect(this.duck); this.duck.connect(this.master);
    this.master.connect(this.pre); this.pre.connect(this.limiter);
    this.limiter.connect(opts.destination || ctx.destination);
  }

  Engine.CEILING = 0.87;
  /** Linear to 0.5, then a tanh knee toward the ceiling. Input domain is -2..2 (pre-gain 0.5). */
  Engine.limiterCurve = function () {
    var n = 4097, c = new Float32Array(n), k = 0.5, top = Engine.CEILING;
    for (var i = 0; i < n; i++) {
      var x = (i / (n - 1) * 2 - 1) * 2, a = Math.abs(x);
      var y = a <= k ? a : k + (top - k) * Math.tanh((a - k) / (top - k));
      c[i] = x < 0 ? -y : y;
    }
    return c;
  };

  Engine.prototype.buffer = function (type) {
    if (!this.buffers[type]) this.buffers[type] = loopBuffer(this.ctx, mulberry32(this.seed * 31 + hash(type)), GENERATORS[type]);
    return this.buffers[type];
  };

  Engine.prototype.wave = function (name) {
    if (this.waves[name]) return this.waves[name];
    var n = 32, re = new Float32Array(n), im = new Float32Array(n), i;
    if (name === 'tanpura') {
      // Bright and buzzy: slow roll-off with a lift around the 8th-14th harmonics.
      for (i = 1; i < n; i++) im[i] = (1 / Math.pow(i, 0.9)) * (i >= 8 && i <= 14 ? 1.6 : 1);
    } else if (name === 'pad') {
      for (i = 1; i < 12; i++) im[i] = 1 / (i * i);
    } else if (name === 'swell') {
      // A softened rising saw: slow build, quicker fall.
      for (i = 1; i < 6; i++) im[i] = -Math.pow(-1, i) / (i * i * 0.8);
    }
    this.waves[name] = this.ctx.createPeriodicWave(re, im, {disableNormalization: false});
    return this.waves[name];
  };

  /** Context time for a program time. */
  Engine.prototype.ct = function (pt) { return this.t0 + (pt - this.offset); };
  /** Program seconds elapsed (frozen while the context is suspended). */
  Engine.prototype.elapsed = function () {
    if (!this.started) return this.offset;
    return Math.max(this.offset, this.offset + this.ctx.currentTime - this.t0);
  };
  Engine.prototype.voice = function (id) {
    for (var i = 0; i < this.voices.length; i++) if (this.voices[i].id === id) return this.voices[i];
    return null;
  };

  /** Build every layer and lay the stages onto the parameter timelines. */
  Engine.prototype.load = function (program, opts) {
    opts = opts || {};
    var self = this;
    this.program = program;
    this.offset = Math.max(0, opts.offset || 0);
    this.voices = program.layers.map(function (l) {
      var v = makeVoice(self, l);
      v.out.connect(self.bus);
      return v;
    });
    (program.stages || []).forEach(function (st) {
      Object.keys(st.set || {}).forEach(function (id) {
        var v = self.voice(id);
        if (!v) throw new Error('Stage "' + st.name + '" sets unknown layer ' + id);
        Object.keys(st.set[id]).forEach(function (name) {
          var pr = v.params[name];
          if (!pr) throw new Error('Layer ' + id + ' (' + v.type + ') has no param ' + name);
          pr.addRamp(st.start, st.start + (st.glide || 0), +st.set[id][name]);
        });
      });
    });
    return this;
  };

  /** The stage playing at program time pt (or now). */
  Engine.prototype.stageIndex = function (pt) {
    var st = (this.program && this.program.stages) || [], t = pt == null ? this.elapsed() : pt, i;
    for (i = st.length - 1; i >= 0; i--) if (t >= st[i].start) return i;
    return 0;
  };

  Engine.prototype.start = function (when) {
    var ctx = this.ctx, self = this, prog = this.program;
    this.t0 = when != null ? when : ctx.currentTime + (ctx instanceof (global.OfflineAudioContext || function () {}) ? 0 : 0.06);
    this.started = true;
    this.voices.forEach(function (v) {
      v.born = self.offset;
      Object.keys(v.params).forEach(function (k) { v.params[k].apply(self.offset); });
      v.sources.forEach(function (s) { s.start(self.t0); });
    });
    var fi = Math.max(1, prog.fade_in || 4), fg = this.fade.gain;
    fg.setValueAtTime(0, this.t0);
    if (prog.sec > 0) {
      // Fade in, hold, fade out by the end. Starting late (a skip near the
      // end) shortens the fade-in to meet the fade-out; it never skips it.
      var fo = Math.max(1, prog.fade_out || 10);
      var foStart = Math.max(this.offset, prog.sec - fo);
      var fiEnd = Math.min(this.offset + fi, foStart);
      if (fiEnd > this.offset) fg.linearRampToValueAtTime(fiEnd >= this.offset + fi ? 1 : (fiEnd - this.offset) / fi, this.ct(fiEnd));
      if (foStart > fiEnd) fg.linearRampToValueAtTime(1, this.ct(foStart));   // hold
      fg.linearRampToValueAtTime(0, this.ct(prog.sec));
      this.voices.forEach(function (v) { v.sources.forEach(function (s) { s.stop(self.ct(prog.sec) + 0.1); }); });
    } else {
      fg.linearRampToValueAtTime(1, this.t0 + fi);
    }
    this.tick();
    return this;
  };

  /** Create upcoming events (bowls, plucks, chimes) up to `toPt`, default now + horizon. */
  Engine.prototype.tick = function (toPt) {
    if (!this.started) return;
    var end = this.program.sec > 0 ? this.program.sec : Infinity;
    var to = Math.min(end, toPt == null ? this.elapsed() + this.horizon : toPt);
    this.voices.forEach(function (v) { if (v.schedule && !v.dead) v.schedule(to); });
    if (!this.ended && end !== Infinity && this.elapsed() >= end) {
      this.ended = true;
      if (this.onend) this.onend();
    }
  };

  Engine.prototype.setVolume = function (v) {
    var g = Math.pow(Math.max(0, Math.min(1, v)), 2), t = this.ctx.currentTime;
    this.master.gain.cancelScheduledValues(t);
    this.master.gain.setValueAtTime(this.master.gain.value, t);
    this.master.gain.linearRampToValueAtTime(g, t + 0.08);
  };

  Engine.prototype.setParam = function (id, name, value, sec) {
    var v = this.voice(id);
    if (!v || !v.params[name]) return false;
    v.params[name].setNow(+value, sec);
    return true;
  };

  /** Add a layer while playing (the mixer). It fades in over 1.5 s. */
  Engine.prototype.addLayer = function (layer) {
    var v = makeVoice(this, layer), now = this.elapsed(), vol = +layer.p.vol, self = this;
    v.out.connect(this.bus);
    this.voices.push(v);
    if (this.started) {
      v.born = now;
      v.params.vol.pts = [[0, 0]];
      Object.keys(v.params).forEach(function (k) { v.params[k].apply(now); });
      v.params.vol.setNow(vol, 1.5);
      v.sources.forEach(function (s) { s.start(); });
      if (this.program.sec > 0) v.sources.forEach(function (s) { s.stop(self.ct(self.program.sec) + 0.1); });
      this.tick();
    }
    return v;
  };

  /** Fade a layer out over 1 s, then release its nodes. */
  Engine.prototype.removeLayer = function (id) {
    var v = this.voice(id), self = this;
    if (!v) return;
    this.voices = this.voices.filter(function (x) { return x !== v; });
    v.dead = true;
    if (!this.started) return;
    v.params.vol.setNow(0, 1);
    var t = this.ctx.currentTime + 1.1;
    v.sources.forEach(function (s) { try { s.stop(t); } catch (e) {} });
    setTimeout(function () { try { v.out.disconnect(); } catch (e) {} }, 2500);
  };

  Engine.prototype.pause = function () {
    var ctx = this.ctx, t = ctx.currentTime, d = this.duck.gain;
    d.cancelScheduledValues(t); d.setValueAtTime(d.value, t); d.linearRampToValueAtTime(0, t + 0.25);
    return new Promise(function (res) { setTimeout(function () { ctx.suspend().then(res, res); }, 300); });
  };

  Engine.prototype.resume = function () {
    var ctx = this.ctx, d = this.duck.gain;
    return ctx.resume().then(function () {
      var t = ctx.currentTime;
      d.cancelScheduledValues(t); d.setValueAtTime(0, t); d.linearRampToValueAtTime(1, t + 0.4);
    });
  };

  /** Fade everything out over `sec` and stop every source. */
  Engine.prototype.stop = function (sec) {
    var ctx = this.ctx, t = ctx.currentTime, f = this.fade.gain, self = this;
    sec = sec == null ? 1.5 : sec;
    f.cancelScheduledValues(t); f.setValueAtTime(f.value, t); f.linearRampToValueAtTime(0, t + sec);
    this.voices.forEach(function (v) {
      v.dead = true;
      v.sources.forEach(function (s) { try { s.stop(t + sec + 0.1); } catch (e) {} });
    });
    this.ended = true;
    return new Promise(function (res) { setTimeout(res, (sec + 0.2) * 1000); });
  };

  /* ──────────────────────────────────────────────────────── the codec ───── */

  // Mirrors as_snd_encode_mix() / as_snd_decode_mix() in includes/sound.php.
  // `types` is as_snd_types() as JSON: {bin: {params: [[name, min, max, def, unit], ...]}, ...}

  function num(v) {
    if (typeof v === 'string') return v;
    var r = Math.round(v * 100) / 100;
    return (Object.is(r, -0) ? 0 : r).toString();
  }
  function clampParam(spec, raw) {
    if (spec[1] === 'enum') return spec[2].indexOf(String(raw)) >= 0 ? String(raw) : null;
    if (typeof raw === 'string' && !/^-?\d+(\.\d+)?$/.test(raw)) return null;
    var v = +raw;
    if (!isFinite(v)) return null;
    return Math.round(Math.max(spec[1], Math.min(spec[2], v)) * 100) / 100;
  }
  function encodeMix(layers, types) {
    return layers.slice(0, 8).filter(function (l) { return types[l.type]; }).map(function (l) {
      return [l.type].concat(types[l.type].params.map(function (spec) {
        var v = clampParam(spec, l.p && l.p[spec[0]] != null ? l.p[spec[0]] : spec[3]);
        return num(v == null ? spec[3] : v);
      })).join('_');
    }).join('~');
  }
  function decodeMix(s, types) {
    if (!s || s.length > 400 || !/^[a-z0-9_.~-]+$/.test(s)) return null;
    var parts = s.split('~');
    if (parts.length > 8) return null;
    var out = [];
    for (var i = 0; i < parts.length; i++) {
      var f = parts[i].split('_'), t = f.shift(), spec = types[t];
      if (!spec || f.length > spec.params.length) return null;
      var p = {};
      for (var j = 0; j < spec.params.length; j++) {
        var sp = spec.params[j];
        if (f[j] == null || f[j] === '') { p[sp[0]] = sp[3]; continue; }
        var v = clampParam(sp, f[j]);
        if (v == null) return null;
        p[sp[0]] = v;
      }
      out.push({type: t, p: p});
    }
    return out;
  }

  /** Name a beat rate by the EEG band it sits in (as_snd_band() in PHP). */
  function band(hz) {
    return hz < 4 ? 'delta' : hz < 8 ? 'theta' : hz < 13 ? 'alpha' : hz < 30 ? 'beta' : 'gamma';
  }

  /* ───────────────────────────────────────── offline render + stats ───── */

  /**
   * Render `seconds` of a program starting at program time `offset` and
   * return simple stats. Used by the test runner; handy in a console too.
   */
  function renderStats(program, opts) {
    opts = opts || {};
    var sr = opts.sampleRate || 22050, secs = opts.seconds || 6, Off = global.OfflineAudioContext || global.webkitOfflineAudioContext;
    var ctx = new Off(2, Math.round(sr * secs), sr);
    var eng = new Engine(ctx, {volume: opts.volume == null ? 0.6 : opts.volume, seed: opts.seed || 7});
    eng.load(program, {offset: opts.offset || 0});
    eng.start(0);
    eng.tick((opts.offset || 0) + secs + 1);
    return ctx.startRendering().then(function (buf) {
      var stats = {nan: 0, peak: 0, rms: 0, rmsTail: 0, firstAbs: 0, first10ms: 0, length: buf.length, channels: buf.numberOfChannels};
      var tailFrom = Math.floor(buf.length * (opts.tailFrom == null ? 0.6 : opts.tailFrom));
      var sum = 0, sumTail = 0, nTail = 0, n10 = Math.round(sr * 0.01), s10 = 0;
      for (var ch = 0; ch < buf.numberOfChannels; ch++) {
        var d = buf.getChannelData(ch);
        for (var i = 0; i < d.length; i++) {
          var x = d[i];
          if (x !== x || !isFinite(x)) { stats.nan++; continue; }
          var a = Math.abs(x);
          if (a > stats.peak) stats.peak = a;
          sum += x * x;
          if (i >= tailFrom) { sumTail += x * x; nTail++; }
          if (i < n10) s10 += x * x;
        }
        stats.firstAbs = Math.max(stats.firstAbs, Math.abs(d[0]));
      }
      stats.rms = Math.sqrt(sum / (buf.length * buf.numberOfChannels));
      stats.rmsTail = Math.sqrt(sumTail / Math.max(1, nTail));
      stats.first10ms = Math.sqrt(s10 / (n10 * buf.numberOfChannels));
      stats.peakDb = 20 * Math.log10(stats.peak || 1e-12);
      stats.rmsDb = 20 * Math.log10(stats.rmsTail || 1e-12);
      return stats;
    });
  }

  global.SoundEngine = {
    Engine: Engine, Param: Param, encodeMix: encodeMix, decodeMix: decodeMix,
    band: band, renderStats: renderStats, volGain: volGain, LEVEL: LEVEL
  };
}(typeof window !== 'undefined' ? window : this));
