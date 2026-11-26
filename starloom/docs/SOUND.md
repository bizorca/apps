# Sound healing: method

Every sound is synthesized live in the browser with the Web Audio API. There
are no audio files and no libraries. The server only describes what to play
(`includes/sound.php`); the browser plays it (`public/js/sound-engine.js`).

## Files

- `includes/sound.php`: frequency sets, layer types and their ranges, the mix
  URL codec, the preset programs, saving mixes and logging sessions,
  `claimPendingSound()` (session key `as_pending_sound`).
- `includes/sound-content.php`: the safety note, "About these frequencies",
  and the named-tone list the mixer offers.
- `public/js/sound-engine.js`: the engine (voices, timelines, limiter, codec
  mirror, offline render stats).
- `public/js/sound-player.js`: the page around it (controls, stage list,
  breath pacer, canvas visual, Media Session, the mixer editor).
- Pages: `sound.php`, `sound-play.php`, `sound-history.php`.
- Tests: `php bin/test-sound.php [--db]`, `python3 bin/test-sound-engine.py
  [--notes] [--pages http://127.0.0.1:PORT]` (with `bin/test-sound-engine.js`).
- Tables: `as_sound_mixes`, `as_sound_sessions` (migration `014_sound.sql`).

## Programs are timelines

A program is a list of layers (each a type plus parameters) and a list of
stages. A stage names targets for some layer parameters and a glide time; the
engine ramps each parameter linearly from wherever it is at the stage start to
the target over the glide. Stage minutes are written for a preset's default
length and scaled when someone picks another length, so the Sleep program's
shape is the same at 30 or 45 minutes.

In the engine each parameter is a `Param`: a piecewise-linear timeline in
program seconds. At start, every timeline is written onto its AudioParams in
one go (`setValueAtTime` plus `linearRampToValueAtTime`), so a 45-minute glide
needs no timers and keeps going if the page's JavaScript is throttled.
Starting from a stage ("Tap a stage to jump") starts the same timelines from an
offset.

Struck sounds (struck bowls, gong, tanpura plucks, chimes) are events. A
lookahead scheduler creates them up to eight seconds ahead, reading the
timeline for pitch and loudness at the moment each sounds, so a chakra bowl
changes pitch on its next strike instead of sliding while it rings. Events
skip any moment their layer is silent.

## Signal chain and safety of levels

`layers -> bus -> fade -> duck -> master -> pre-gain 0.5 -> wave-shaper limiter -> output`

- **fade:** starts at exactly 0 and ramps up over the program's fade-in, holds,
  and ramps to 0 by the end of the timer. A late start shortens the fade-in
  rather than skipping the fade-out.
- **duck:** a 0.25 s ramp before `ctx.suspend()`, so pause never clicks.
- **master:** the volume slider, squared for a natural taper.
- **limiter:** a wave-shaper curve, linear to 0.5 and then a tanh knee that
  approaches 0.87 (about -1.2 dBFS) and can never pass it. A
  DynamicsCompressor was rejected because Chrome adds automatic make-up gain.
- Every gain change is a ramp; nothing is set instantly while audible.

## Voices

| type | how |
|---|---|
| bin | two sines, carrier minus and plus half the beat, hard-routed left and right through a ChannelMerger (as in Slack Tide's `beats.js`). Carrier and beat are ConstantSource offsets feeding both oscillator frequencies, so each is one automatable value. |
| mon | the same two sines mixed to both ears. |
| iso | one sine through a gain driven by a sine LFO at the pulse rate, shaped by a tanh curve into a soft-edged on/off pulse (no clicks). |
| bowl, struck | four partials at about 1, 2.76, 5.18, 8.35 times the note (close to Rayleigh's ring modes and to measured bowls), each a pair of sines 0.7 to 3.1 Hz apart for the beating, 6 ms attack, decays of 16, 9, 5, 2.8 s. |
| bowl, rimmed | the first three partial pairs sustained, under a 0.45 Hz swell (the mallet going round the rim). |
| crys | a doublet 0.35 Hz apart plus a faint 2.76x partial, under a 0.07 Hz shimmer. |
| gong | twelve inharmonic partials whose attack lengthens with height (1.2 s to 5 s), long decays, plus pink noise through a band-pass that sweeps up as it blooms. |
| drone, tanpura | plucks of low Pa, Sa, Sa, low Sa, each a bright periodic wave through a low-pass that swells after the pluck (the jawari buzz), 1.7 s decay so plucks overlap. |
| drone, pad | root, a detuned root, fifth, and octave through a slowly breathing low-pass. |
| chime | Poisson-timed strikes on a five-note scale, free-bar partials 1, 2.756, 5.404, random pan. |
| white, pink, brown, rain | 8 s stereo buffers generated at load (Kellet's pink filter; brown as a leaky integrator, high-passed at 18 Hz), made seamless by an equal-power crossfade of the tail into the head, normalized to RMS 0.2. Rain is high-passed pink plus about 55 damped-sine drops a second. |
| ocean | brown plus a little pink through a low-pass; a slow rising-saw LFO (the swell period) and a second LFO 2.618 times longer move both the level and the cutoff. |

## The mix codec

`?mix=bin_200_10_40~pink_25~bowl_220_30_r_20` is layers joined by `~`, each
`type_param_param...` in the type's parameter order (`as_snd_types()`). Numbers
have at most two decimals; letter choices are single letters. Missing trailing
params take defaults, values are clamped to range, and anything unreadable
(unknown type, too many params, a non-number, more than 8 layers, over 400
characters) rejects the whole mix. Optional `t` (timer minutes), `br` (breath
pacer, breaths a minute), and `n` (a name) ride alongside. PHP and JS
implement the same codec; both run the same vectors in their tests.

## Presets

| key | default | shape |
|---|---|---|
| sleep | 45 (or 30) | binaural 10 Hz gliding to 8, 5.5, 2.5, 1.5 Hz; pad drone and pink noise hand over to brown noise; 3-minute fade-out. Ends in brown noise and delta. |
| calm | 15 (10, 20) | ocean, rimmed bowl, binaural 10 to 7 Hz and back to 10, a struck bowl, breath pacer at 6 a minute. |
| focus | 25 | pink noise, binaural and isochronic at 12 then 14 Hz (low beta), a bowl to finish the block. |
| meditation | 20 (10, 30) | binaural 9 to 6 to 5 Hz, tanpura, two bowls, back to 9 Hz. |
| morning | 12 (8) | chimes, crystal bowl, isochronic climbing 8 to 18 Hz. |
| chakra | 21 (14, 35) | seven stages, bowl on C4 to B4 and pad drone an octave below, in the chosen tuning. |
| grounding | 15 (10, 20) | tanpura on half the Earth-year tone, brown noise, binaural on 136.10 Hz at 7 to 5 Hz, a bowl on the Earth-day tone. |
| planetary | 15 (10) | the day ruler's Cosmic Octave tone as pad, binaural carrier, and (an octave up) crystal bowl and struck bowl. Without `pl`, the page reloads once with the browser's weekday. |
| money | 4 | ocean, rimmed bowl, a faint pulse, breath pacer; a bowl at the end is the cue to open the bank app. |

Tuning (A = 440 or 432) changes the note-based presets; fixed-frequency
presets (focus, grounding, planetary, money) ignore it.

## Phones and the lock screen

The player sets `navigator.audioSession.type = 'playback'` where it exists
(Safari 16.4+), plays a one-second silent WAV (generated in JavaScript, not a
file) in a looping `<audio>` element so the page counts as playing media, and
fills in the Media Session with play, pause, and stop. Whether sound survives a
locked screen still depends on the phone and browser; the page says so.

## Visual

A canvas with five ripples that each take twelve seconds to cross, and a glow
that grows on the in-breath and shrinks on the out-breath (in 40%, out 60% of
the cycle). It never follows the beat rate, so nothing flickers. Under
`prefers-reduced-motion` nothing moves: the pacer is words and a countdown.
The visual can be switched off.

## Test results (2026-11-25)

- `php bin/test-sound.php --db`: 3805 checks pass (notes, Cousto tones
  recomputed from their periods, codec vectors, every program at every length
  and tuning, the database round trip rolled back).
- `python3 bin/test-sound-engine.py --pages ...`: 565 checks pass. Every
  program builds and plays on a live AudioContext; every variant's first
  sample and first 10 ms are silent; inside every stage of the default
  variants there is no NaN, the peak stays under -1 dBFS at the default and
  at full volume, and RMS sits between about -28 and -36 dBFS at the default
  70% volume; every timed program ends in silence. The real pages start,
  pause, resume, jump, stop into the log form, and the mixer writes its
  changes into the address bar; nothing overflows a 375 px phone.
