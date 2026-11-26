<?php
/**
 * Sound healing copy: the safety note, "About these frequencies", and the
 * frequency pick-list the mixer offers. Plain claims only: these are
 * traditions and relaxation or focus aids, never treatments. Lineage and
 * sources are in docs/SOURCES-sound.md.
 */
require_once __DIR__ . '/sound.php';

/** The safety note, short form (player) or long form (chooser). */
function as_snd_safety_html(bool $long = false): string {
    $items = [
        '<strong>Keep the volume low.</strong> Start quiet and raise it slowly. Pure tones are louder than they seem, especially in headphones.',
        '<strong>Never while driving</strong> or doing anything that needs your full attention. Some programs are made to make you drowsy.',
        '<strong>The visuals are slow on purpose.</strong> Nothing flashes or follows the beat. If you have epilepsy or are sensitive to flicker, you can turn the visual off.',
    ];
    if ($long) {
        $items[] = 'This is a relaxation and focus aid. It does not diagnose or treat anything, and it is no replacement for care from a doctor or therapist.';
    }
    $out = '<ul class="space-y-1.5 text-sm text-amber-900 list-disc pl-5">';
    foreach ($items as $i) $out .= '<li>' . $i . '</li>';
    return $out . '</ul>';
}

/**
 * Named frequencies the mixer can drop into a pitch field, grouped.
 * [group label => [[label, hz], ...]]
 */
function as_snd_pick_list(): array {
    $out = [];
    foreach ([440, 432] as $a) {
        $g = [];
        foreach (as_snd_chakras() as $c) {
            foreach (['3', '4'] as $oct) {
                $g[] = [$c['name'] . ' · ' . $c['note'] . $oct, as_snd_note($c['note'] . $oct, (float) $a)];
            }
        }
        usort($g, function ($x, $y) { return $x[1] <=> $y[1]; });
        $out["Chakra notes, A = $a"] = $g;
    }
    $g = [];
    foreach (as_snd_solfeggio() as $hz => $syl) $g[] = [$hz . ' Hz' . ($syl !== '' ? ' (' . $syl . ')' : ''), (float) $hz];
    $out['Solfeggio set'] = $g;
    $g = [];
    foreach (as_snd_cosmic() as $c) $g[] = [$c['name'] . ' · ' . as_snd_num($c['hz']) . ' Hz', (float) $c['hz']];
    $out['Cosmic Octave (Cousto)'] = $g;
    return $out;
}

/** "About these frequencies": the honest lineage of each set. */
function as_snd_about_html(): string {
    $bands = '';
    foreach (as_snd_bands() as $name => $b) {
        $bands .= '<li><strong>' . ucfirst($name) . '</strong> (' . h($b['range']) . '): ' . h($b['text']) . '.</li>';
    }
    $cosmic = '';
    foreach (as_snd_cosmic() as $c) {
        $cosmic .= '<li>' . h($c['name']) . ': ' . h(as_snd_num($c['hz'])) . ' Hz, from ' . h($c['basis']) . '</li>';
    }
    $solf = implode(', ', array_keys(as_snd_solfeggio()));
    $chak = '';
    foreach (as_snd_chakras() as $c) {
        $chak .= '<li>' . h($c['name']) . ' (' . h($c['sanskrit']) . '), ' . h($c['place']) . ': ' . h($c['note']) . '</li>';
    }

    return <<<HTML
<div class="space-y-6 text-gray-700 text-sm leading-relaxed">
  <p>Every sound here is made live in your browser from plain math: sine waves, filtered noise, and a few envelopes. Nothing is a recording. Below is where each set of numbers comes from, told straight. They are traditions and listening aids. None of them is a treatment, and none is proven to change your body.</p>

  <div>
    <h3 class="font-semibold text-gray-900 mb-1">Beats and brainwave bands</h3>
    <p>A <strong>binaural beat</strong> is two tones a few hertz apart, one in each ear. Your brain hears a slow wobble at the difference, which is why it needs headphones. Heinrich Dove described the effect in 1839, and Gerald Oster popularized it in 1973. A <strong>monaural beat</strong> mixes the two tones in the air, so it works on speakers. An <strong>isochronic pulse</strong> is one tone switched softly on and off.</p>
    <p class="mt-2">The beat rates are named after the bands of the EEG, the electrical rhythm of the brain that Hans Berger first recorded in the 1920s:</p>
    <ul class="list-disc pl-5 mt-1 space-y-0.5">{$bands}</ul>
    <p class="mt-2">Whether a beat nudges your brain toward its band is an open question. Some small studies report modest effects on relaxation or anxiety, and others find nothing beyond what quiet sound does on its own. Treat the beat as a pleasant, steady anchor for attention, and judge it by how you feel. The before-and-after rating in your log is there for exactly that.</p>
  </div>

  <div>
    <h3 class="font-semibold text-gray-900 mb-1">A = 440 or A = 432</h3>
    <p>Tuning is the agreement about what pitch the note A sits at. A = 440 Hz was adopted at an international conference in London in 1939 and became the ISO standard in 1955. Before that, orchestras used everything from about 415 to 450. A = 432 has a modern following that says it sounds warmer or more natural, and Verdi argued for a pitch near it in the 1880s. In listening tests it mostly sounds a little lower. Pick whichever you like the sound of.</p>
  </div>

  <div>
    <h3 class="font-semibold text-gray-900 mb-1">The solfeggio set</h3>
    <p>{$solf} Hz. The syllables Ut, Re, Mi, Fa, Sol, La come from <em>Ut queant laxis</em>, an eighth-century hymn to John the Baptist that Guido of Arezzo used to teach singing around 1025. The hymn never had frequencies; nobody measured pitch in hertz until the 1800s. The six frequencies were put forward by Joseph Puleo in the 1970s from a numerological reading of the Book of Numbers, and spread widely after Leonard Horowitz's 1999 book. 174, 285, and 963 were added later still. Claims that these tones repair DNA or heal anything have no evidence behind them. They are offered here as a modern tradition many people enjoy meditating with.</p>
  </div>

  <div>
    <h3 class="font-semibold text-gray-900 mb-1">Chakra notes</h3>
    <p>The seven-chakra map most people know in the West comes from a sixteenth-century Sanskrit text, the <em>Ṣaṭ-cakra-nirūpaṇa</em>, translated by Arthur Avalon (Sir John Woodroffe) in <em>The Serpent Power</em> (1919). The rainbow colors and the musical notes are twentieth-century Western additions, not part of the Sanskrit sources. This app uses the most common modern pairing, one note of the C major scale per chakra:</p>
    <ul class="list-disc pl-5 mt-1 space-y-0.5">{$chak}</ul>
  </div>

  <div>
    <h3 class="font-semibold text-gray-900 mb-1">The Cosmic Octave</h3>
    <p>In 1978 the Swiss mathematician Hans Cousto proposed turning the cycles of the sky into audible tones: take one over the length of a cycle and double it until it lands in hearing range. The Earth's day, doubled 24 times, is 194.18 Hz. It is a lovely piece of arithmetic and a way to give each day's planet a sound. It is not an ancient tradition, and the planets do not hum at these pitches. The tones, with what each comes from:</p>
    <ul class="list-disc pl-5 mt-1 space-y-0.5">{$cosmic}</ul>
    <p class="mt-2">The planet of the day follows the old Chaldean order behind the names of the weekdays: the Sun on Sunday, the Moon on Monday, Mars on Tuesday, Mercury on Wednesday, Jupiter on Thursday, Venus on Friday, and Saturn on Saturday.</p>
  </div>

  <div>
    <h3 class="font-semibold text-gray-900 mb-1">The instruments</h3>
    <p>The singing bowl is built from its overtones, which on a real bowl are not whole-number multiples of the note: roughly 1, 2.8, 5.2, and 8.4 times the fundamental, close to the ring vibrations Lord Rayleigh worked out in <em>The Theory of Sound</em> (1877). Each overtone is a pair of tones a hair apart, which gives a bowl its slow wobble. The chimes use the overtones of a free metal bar, the gong a cluster of uneven overtones that bloom in from the bottom up, and the tanpura drone a bright, buzzy tone whose brightness swells after each pluck, the sound of its curved bridge that C. V. Raman studied in 1921. These are imitations, made to be pleasant, not recordings of real instruments.</p>
  </div>
</div>
HTML;
}
