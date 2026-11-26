<?php
/**
 * Spoken guided meditations, in Jassen Bowman's voice (an ElevenLabs clone,
 * eleven_v4), played on meditations.php for anyone, no account needed.
 *
 * Scripts and raw takes live in art-src/meditations/ (gitignored). The model
 * keeps pauses under a second, so each take is "paced": its own pauses are
 * stretched to about 4 s (long) and 2 s (short), with no other edit to the
 * voice, then set to about -18 LUFS with a peak limiter at -2 dBFS.
 * Files: public/audio/meditations/<file>.
 */
function as_med_audio(): array
{
    return [
        ['slug' => 'arriving', 'title' => 'Arriving', 'file' => '01-arriving.mp3', 'minutes' => 2,
         'when' => 'Any time',
         'blurb' => 'A short settling practice: a few slow breaths, the weight of your body, and a moment to set your questions down.'],
        ['slug' => 'money-calm', 'title' => 'Money Calm', 'file' => '02-money-calm.mp3', 'minutes' => 3,
         'when' => 'Before you look at your accounts',
         'blurb' => 'For the minute before you open the bank app or a bill. The number is just information, and you can meet it calmly.'],
        ['slug' => 'body-scan-sleep', 'title' => 'Body Scan for Sleep', 'file' => '03-body-scan-sleep.mp3', 'minutes' => 3,
         'when' => 'At bedtime',
         'blurb' => 'Feet to forehead, one place at a time, ending with nothing left to do today.'],
        ['slug' => 'grounding', 'title' => 'Grounding', 'file' => '04-grounding.mp3', 'minutes' => 3,
         'when' => 'When you feel scattered',
         'blurb' => 'Your feet on the floor and the five senses, five things down to one, to bring you back to this room.'],
        ['slug' => 'new-moon', 'title' => 'New Moon Intention', 'file' => '05-new-moon-intention.mp3', 'minutes' => 3,
         'when' => 'At the New Moon',
         'blurb' => 'Choose one small thing to grow over the next four weeks, and put it in a single plain sentence.'],
        ['slug' => 'full-moon', 'title' => 'Full Moon Release', 'file' => '06-full-moon-release.mp3', 'minutes' => 3,
         'when' => 'At the Full Moon',
         'blurb' => 'Notice what you have been carrying this month, and set one thing down.'],
    ];
}
