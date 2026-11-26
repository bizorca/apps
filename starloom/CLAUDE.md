# Starloom (was Meridian) — tools.bizorca.com/starloom

**Renamed 2026-11-25:** Meridian became **Starloom**, the folder moved from
`apps/astrology/` to `apps/starloom/`, and the URL from /astrology to /starloom.
`apps/astrology/` now holds only redirect stubs (see its CLAUDE.md). The
`schema_migrations` rows were renamed from `astrology/...` to `starloom/...` on the
server and locally so nothing re-ran. Internal names stay: `as_` tables, `as_*`
functions, `includes/astrology.php`, `private_html/data/astrology-*`. The iOS app
will ship as "Starloom: Astrology & Tarot" (domain starloom.org).

Dual-system astrology: Chinese Ba Zi / Four Pillars (with TCM) and Western sun
signs, plus the Star Seed lineage quiz, AI-generated readings and weekly
forecasts, five element meditations, and the "Work with Jillian" offer ladder
(the app is the free lead magnet for Jillian Ribbons' readings; prices on that
page are PLACEHOLDERS). A JSON API serves the iOS companion app (`iOS-apps/Meridian/`, to be renamed Starloom).

**Ported 2026-10-08** from the original at `Archipelago/deprecated/astrology`
(astrology.bizorca.com, frozen 2026-10-01, no DNS since). Read `../CLAUDE.md`
first for the platform: shared account, shared MySQL, deploy. This is NOT the
financialhypnosis.com Five Element Money Wheel, which was rebuilt from the same
code and is a different product now.

## How it sits on the platform

- **Layout:** `public/` → `public_html/astrology/`; `includes/`, `templates/`,
  `migrations/`, `bin/` → `private_html/astrology/`. `public/_bootstrap.php`
  defines `AS_ROOT` and loads `includes/config.php`, which loads the shared core.
  Every page's first line is `require __DIR__ . '/_bootstrap.php';`
  (`dirname(__DIR__)` / `dirname(__DIR__, 2)` from `api/` and `api/*/`).
- **URLs:** page-per-file, real `.php` files. Every internal link goes through
  `url()`, which prefixes `BASE_PATH` (`/astrology`). Keep using it.
- **Accounts:** the shared tools account. Sign-in links use
  `authUrl('login'|'register', $redirect)`, which goes to `/account/...` and
  comes back through `auth-return.php`. That page claims what the visitor did
  before signing in: a pending star seed quiz (then shows its results) and an
  anonymous chart (which becomes their primary profile). The original only
  claimed the chart in its SSO callback, so password sign-ups lost it.
  `login.php`, `register.php`, `logout.php`, `forgot-password.php` are now
  one-line redirects for old links; `billing.php` and `stripe-checkout.php`
  redirect to pricing.
- **Per-person fields** that lived on the original `users` row
  (`primary_profile_id`, `timezone`) are in `as_members`, created on first visit
  or API login. `getCurrentUser()` returns the shared row merged with them, so
  pages read `$user['primary_profile_id']` as before; write it with
  `setPrimaryProfile()`. Name, email and password are edited on
  `/account/settings.php`; `settings.php` here keeps only the timezone.
- **Admin:** `isAdmin()` = site owner (`users.is_admin`) or a row in
  `as_admins`. The original's `ADMIN_EMAIL` account was imported into
  `as_admins`, not the site-wide flag. "Delete member" is now **Remove from
  Astrology**: it deletes the person's charts, readings, results, leads, tokens
  and `as_members` row, never the shared account (`removeAstrologyMember()`).
  Members lists show people with an `as_members` row, not every tools account.
- **Access:** `userHasAccess()` / `getEffectivePlan()` / `apiHasAccess()` still
  return true / 'premium' for everyone (free early access). They are the single
  seam if a paid plan ever returns. SSO entitlements, Stripe, `subscriptions`
  and Composer (`stripe/stripe-php` was its only package) are gone;
  `hasActiveSubscription()` returns false.
- **Sessions are lazy.** A GET resumes an existing session but never starts one,
  so reading the site sets no cookie (the original set one on every page). A
  POST may create one. Because an anonymous form has no session to hold a CSRF
  token, `csrfField()` renders an empty token when there is no session, and
  `verifyCSRFToken()` then accepts the POST only from this site (Origin, else
  Referer). With a session, the token is required as before. Session keys are
  `as_`-prefixed (`as_csrf_token`, `as_flash`, `as_pending_starseed`,
  `as_pending_profile_id`, `as_wf_generated_<week>`).
- **Database clock:** `getDB()` sets the session to America/Chicago's current
  offset. The live site's MySQL ran in America/Chicago with PHP in UTC (checked
  2026-10-08), so its pages showed TIMESTAMPs in Chicago time and its DATETIME
  columns (`as_api_tokens`, `as_weekly_forecasts.generated_at`) hold Chicago
  wall time. Neither the local nor the Cloudways MySQL has zone tables, so a
  named zone is impossible; the per-request offset means a timestamp from the
  other side of daylight saving displays one hour off from what live showed.
- **Headers** that came from `.htaccess` (ignored on this server) are sent from
  `config.php`; the shared core adds `Cache-Control: private, no-store`.
- **Mail:** only the "Request a spot" lead notification remains
  (`includes/mail.php`), sent as plain text through the shared `tl_mail()` with
  Reply-To set to the person. Recipient is `AS_LEAD_EMAIL` (default
  `jassen.bowman@gmail.com`, the original's hard-coded placeholder until Jillian
  takes over follow-up).

## JSON API (Starloom iOS)

Base URL: **`https://tools.bizorca.com/starloom/api/`**, and every endpoint
now ends in `.php`. The original's `.htaccess` rewrote `/api/user` to
`/api/user.php`; nginx here does no rewriting, so the app must call the file:

| Method | Path |
|---|---|
| POST | `auth/login.php` (email, password) → token |
| POST | `auth/register.php` (name, email, password ≥ 10 chars) → token |
| DELETE | `auth/logout.php` |
| GET | `user.php`, `profile.php`, `reading.php?type=teaser\|full\|western_teaser\|western_full`, `tcm.php`, `starseed.php`, `forecast/weekly.php?week=YYYY-MM-DD`, `forecast/monthly.php?month=YYYY-MM` |
| POST | `profile.php`, `forecast/generate.php` |

Bearer tokens (`as_api_tokens`, 90 days), never cookies; every endpoint defines
`AS_API` before the bootstrap so no session is touched. Login and register work
against the shared users table. Changes from the original: `auth/callback.php`
(SSO) is gone; the register minimum is 10 characters (the shared account's
rule; was 8); `plan` is now `getEffectivePlan()` ('premium' for everyone,
matching the web; the original said 'free' for accounts without an SSO
entitlement even though nothing was gated); the login password is no longer
trimmed (the web never trimmed it, so a password with edge spaces could not log
in on iOS). Response shapes are otherwise identical (compared field by field).

## Claude API

`includes/claude-api.php`, key `ANTHROPIC_API_KEY` (shared `.env.php`), model
`AS_ANTHROPIC_MODEL`, default `claude-sonnet-5` — what the live site ran with;
it generated a reading as late as 2026-10-01. With no key every generator
returns null and the pages show their "not available" states. Generation is
on demand only (dashboard load, reading pages, admin batch pages,
`api/forecast/generate.php`); there is no cron.

## Data import (done once, 2026-10-08)

`bin/import-mysqldump.php <dump.sql> [--dry-run]` stages a mysqldump of the old
database as `asimp_*` tables in the same database, copies into `as_` tables in
one transaction (users matched by email; new accounts keep their bcrypt hash;
ids kept; anonymous charts come across with their session ids; expired API
tokens skipped; meditations verified against the seed), and always drops the
staging tables. It refuses to run if any people table already has rows.

Migrations: `001_astrology.sql` (schema), `002_astrology_content.sql` (the five
meditations and app settings from the live database, original ids).

## Astrology system (unchanged from the original)

- **Ba Zi:** `includes/astrology.php`. Year/month/day/hour pillars with graceful
  degradation, Li Chun year boundary (~Feb 4), Day Master, element balance; stored
  as `four_pillars_json` on `as_profiles`, lazily backfilled.
- **Western:** `includes/western-astrology.php`. Sun sign from month + day,
  aspect-based compatibility.
- **Readings:** `as_readings.reading_type` is `teaser|full|western_teaser|western_full`
  and the timestamp is `created_at` (the API maps them to `type` / `generated_at`).
- **Star seed quiz:** all data inline in `starseed-quiz.php`; one
  `as_starseed_results` row per person, replaced on retake; a missing AI reading
  shows a "Generate My Reading" retry.

## Fixed during the port (all reproduced on the original)

- "Delete member" crashed (`Unknown column 'user_id'` on `password_resets`)
  **after** deleting the person's readings and charts, with no transaction: the
  data was gone and the account stayed.
- The member page read `$member['email_verified']`, which does not exist, and
  printed a PHP warning into the page.
- Signing up or logging in with a password never claimed the chart made just
  before; only the SSO callback did.

## Local dev

From the repo root: `php -S 127.0.0.1:8080 dev-router.php`, then
http://127.0.0.1:8080/astrology/. Needs the local `bizorca_tools` database with
the migrations applied.

## Tarot and Western astrology (added 2026-11-25)

Everything works without an account; an account is needed only to save,
track, and see trends. Readings and charts live in the URL, so GETs never start
a session. Signed-out "save" stashes the item in the session (`as_pending_tarot`,
`as_pending_chart`) and `auth-return.php` claims it after sign-in.

- **Tarot:** `includes/tarot-data.php` (78 RWS cards, Waite 1910 meanings,
  sources in `docs/SOURCES-tarot.md`), `includes/tarot.php` (shuffle, URL
  codec, saving, claims). Pages `tarot.php`, `tarot-reading.php`,
  `tarot-cards.php`, `tarot-card.php`, `tarot-history.php` (trends).
  Tables `as_tarot_readings`, `as_tarot_reading_cards` (migration 003). Art:
  `public/img/tarot/<slug>.webp`, made by `bin/generate-tarot-art.py` (Gemini,
  key `AF_GEMINI_API_KEY` from the server `.env.php`, passed as an env var only);
  raw PNGs in `art-src/` (gitignored).
- **Western astrology:** `includes/ephemeris.php` (VSOP87D, Meeus Moon and
  Pluto; within 10" of JPL Horizons 1900-2100; `php bin/test-ephemeris.php`;
  method in `docs/EPHEMERIS.md`), `includes/geo.php` (Open-Meteo geocoding,
  local time to UTC), `includes/natal-meanings.php` and
  `includes/forecast-meanings.php` (text in `includes/meanings/`, sources in
  `docs/SOURCES-astrology.md`), `includes/western-chart.php` (URL params,
  SVG wheel, saved charts), `includes/western-forecast.php` (personal
  forecasts, sun-sign horoscopes cached in `private_html/data/astrology-horoscopes/`).
  Pages `birth-chart.php`, `chart.php`, `horoscopes.php`, `horoscope.php`,
  `forecast-personal.php`, `my-charts.php`, `trends.php`, `checkin.php`,
  `chart-save.php`, `api/geocode.php`. Tables `as_charts`, `as_checkins`,
  `as_geo_cache` (migration 004). The old Claude-written forecasts stay as they were.
- **Engines with their own tests and docs:** cardology (`includes/cardology*.php`,
  art in `public/img/cards/`), numerology (`includes/numerology.php`), I Ching
  (`includes/iching.php`), sacred geometry (`public/js/geometry-*.js`,
  `includes/geometry-content.php`). Each has a `bin/test-*.php` and a `docs/*.md`;
  their pages are described in the sections below.
- **Readings menu:** `templates/nav-readings.php` (Tarot, Numerology, Cardology,
  I Ching, Sacred Geometry), included by `header.php` like `nav-astrology.php`.
  Template loop variables are prefixed (`$rdHref`, `$navHref`) because the
  header runs inside pages and would overwrite their variables.

## I Ching and sacred geometry pages (added 2026-11-25)

Same rules as tarot: no account to cast or draw, the item lives in its URL,
an account only to save. Page helpers: `includes/iching-pages.php` (URL codec,
SVG line drawing, saving, `claimPendingIching()`, session key
`as_pending_iching`) and `includes/geometry-pages.php` (mandala data, saved
mandalas, `claimPendingMandala()`, session key `as_pending_mandala`).

- **I Ching:** `iching.php` (form is a GET; `?cast=1` casts with `as_ic_cast`
  and 303s to the reading with `&new=1`, which plays the toss animation once
  and is then removed from the address bar), `iching-reading.php?v=789667&m=coins&q=`
  (or `?id=` for a saved cast, owner only; POST saves), `iching-hexagrams.php`,
  `iching-hexagram.php?n=`, `iching-history.php` (patterns and the question
  journal). Today's hexagram uses `as_ic_daily` in America/Chicago. Table
  `as_iching_readings`.
- **Sacred geometry:** `geometry.php` (overview, "My mandalas"),
  `geometry-meditation.php?f=`, `mandala.php?<chart.php params>` (SVG/PNG
  download in the browser; POST saves the birth details and a label, never the
  image), and the "Your chart in sacred geometry" section on `chart.php`.
  Table `as_mandalas` (columns match `as_charts`). The mandala's aspect web
  shows only aspects within 4° (6° with the Sun or Moon), at most the 12 tightest.
  Both tables are migration 006.

## Numerology and cardology pages (added 2026-11-25)

Same rules: no account to work out a profile, the profile lives in its URL
(`?d=YYYY-MM-DD`, plus `n` and `y` for numerology), an account only to save.
Shared helpers in `includes/profiles.php` (date and zone parsing, saved-profile
CRUD for both tables, cap 50 each, first save is primary and labeled "Me").
"Today" uses `?tz=`: the forms fill it from the browser, and a profile link
without it reloads once with the browser's zone (`as_pf_tz_script()`); without
JavaScript it is UTC. Save forms carry `tz` too, so the flash survives the redirect.

- **Numerology:** `includes/numerology-pages.php` (`as_nu_params`, `as_nu_url`,
  "33/6" formatting, `claimPendingNumerology()`, session key
  `as_pending_numerology`). Pages `numerology.php` (Universal Day, recomputed
  in the browser's date; the form; My profiles with rename, primary, delete),
  `numerology-profile.php` (core numbers with a "Show the math" toggle, karmic
  debt, lessons, hidden passion, pinnacles and challenges, today's Personal
  Year, Month, and Day; POST saves). Table `as_nu_profiles`.
- **Cardology:** `includes/cardology-pages.php` (`as_cd_img()` lays the rank and
  suit over the 18 painted cards, which have none in their art;
  `claimPendingCardology()`, session key `as_pending_cardology`). Pages
  `cardology.php` (today's calendar card, the form, My profiles),
  `cardology-profile.php` (birth, ruling, karma, Life Spread, this year's cards,
  the seven periods with the current one open, the daily cards; cusp, Joker,
  fixed-card, and February 29 notes), `cardology-cards.php`,
  `cardology-card.php?id=`. Table `as_cd_profiles`.
- **Dashboard:** `templates/numbers-dashboard-card.php` shows the primary
  profiles' Personal Day and current period card in `as_members.timezone`.
- Both landing pages offer to prefill from the primary saved birth chart
  (`as_charts`). Both tables are migration 005.

## Compatibility (added 2026-11-25)

Synastry and the midpoint composite for two people; same rules as the other
modalities (no account to compare, the pairing lives in its URL, an account
only to save). Engine and helpers: `includes/synastry.php` (`as_syn_*`, method
in `docs/SYNASTRY.md`, text in `includes/meanings/syn-*.php`, sources in
`docs/SOURCES-synastry.md`, `php bin/test-synastry.php [--db]`).
- Pages: `compatibility.php` (form for two people, fill from saved charts,
  My pairings with rename and delete) and `compatibility-reading.php?<chart.php
  params for A>&<the same with a b prefix for B>` (bi-wheel, harmony and friction
  both directions, house overlays, elements and modalities, composite; POST saves).
- Orbs 6° with the Sun or Moon, 4° otherwise; slow planets against each other
  skipped. Unknown times give noon charts: no Ascendant, no overlays into that
  chart, "Moon approx." labels. No score.
- Table `as_synastry_pairs` (migration 007, cap 50). Signed-out save goes to
  `as_pending_synastry`, claimed by `claimPendingSynastry()` in auth-return.php.

## Vedic astrology (added 2026-11-25)

Same rules: no account to cast a chart, the chart lives in its URL (the same
n, d, t, lat, lon, tz, place params as chart.php, plus node=true and
style=south), an account only to save. Engine `includes/vedic.php` (`as_vd_*`,
Lahiri ayanamsa from the 1955 definition plus IAU 2006 precession, matches the
Swiss Ephemeris within 1"; method in `docs/VEDIC.md`; `php bin/test-vedic.php`),
page helpers and SVG charts in `includes/vedic-pages.php`, text in
`includes/meanings/vd-*.php`, sources in `docs/SOURCES-vedic.md`.
- Pages: `vedic.php` (form, sidereal vs tropical, My Vedic charts with rename
  and delete) and `vedic-chart.php` (North/South Indian D1 and D9, nakshatras,
  Vimshottari dashas with the current one highlighted, dignities, yogas,
  Mangal dosha note; POST saves). Whole-sign houses; 365.25-day dasha year;
  unknown birth time gives a noon chart drawn from the Moon's sign.
  `chart.php` links to it with the same query.
- Table `as_vedic_charts` (migration 010, cap 50). Signed-out save goes to
  `as_pending_vedic`, claimed by `claimPendingVedic()` in auth-return.php.

## Runes (added 2026-11-25)

Elder Futhark, same rules: no account to cast, the cast lives in its URL, an
account only to save. Engine `includes/runes.php` (`as_rn_*`, data in
`includes/meanings/rn-*.php`, method in `docs/RUNES.md`, sources in
`docs/SOURCES-runes.md`, `php bin/test-runes.php`); page helpers
`includes/runes-pages.php` (stone-tile SVG from stroke lists, never the Unicode
font; `claimPendingRunes()`, session key `as_pending_runes`).
- Pages: `runes.php` (intro, rune of the day in America/Chicago, GET form;
  `?cast=1` draws with random_int and 303s with `&new=1` for the animation),
  `runes-reading.php?s=one|norns|cross&c=4.13.20m&q=` (or `?id=`; POST saves),
  `runes-list.php`, `rune.php?r=slug`, `runes-history.php` (most drawn,
  merkstave ratio, ætt shares, question journal).
- Nine symmetrical runes never land merkstave (checked from the geometry). No blank rune.
- Table `as_rune_casts` (migration 009). Poem originals were corrected by hand
  from an OCR'd scan; spot-check against page images before quoting elsewhere.

## Moon calendar and planetary hours (added 2026-11-25)

Engine `includes/moon.php` (as_mn_*: exact phases, ingresses, void of course, Meeus ch. 54
eclipses, folk Full Moon names, NOAA-convention sunrise/sunset, planetary hours); method and
measured accuracy in `docs/MOON.md`, text in `includes/meanings/mn-*.php`, sources in
`docs/SOURCES-moon.md`, `php bin/test-moon.php [--db]`. Page helpers `includes/moon-pages.php`.
- Pages: `moon.php?y=&m=&tz=` (month grid, list on phones; events, coming eclipses),
  `moon-day.php?d=&tz=` (phase, sign favors, garden note, hours, journal; POST saves),
  `planetary-hours.php?lat=&lon=&tz=&place=[&d=]` (live current hour; city search or
  browser location; POST saves home), `moon-journal.php` (mood by phase/sign, entries, home place).
- Optional on all: lat/lon/place, vc=m (void of course with the outer planets; default Sun-Saturn).
  No tz: one reload with the browser zone. A saved home place fills a missing place and zone.
- Tables `as_moon_home`, `as_moon_journal` (migration 008). Signed-out saves go to
  `as_pending_moon`, claimed by `claimPendingMoon()` in auth-return.php.
- Dashboard partial: `templates/moon-today-card.php` (both dashboard layouts).

## Geomancy (added 2026-11-25)

Western geomancy after Agrippa, "Of Geomancy" (Turner 1655); same rules as the
other modalities. Engine `includes/geomancy.php` (`as_gm_*`, figures as 4-bit
ints, head = bit 8, set bit = one point), text in `includes/meanings/gm-*.php`,
method in `docs/GEOMANCY.md`, sources in `docs/SOURCES-geomancy.md`,
`php bin/test-geomancy.php`. Page helpers `includes/geomancy-pages.php`.
- Pages: `geomancy.php` (question, topic house, random or mark-the-sand; GET
  `?cast=1` 303s to the reading with `&new=1` for the sand animation),
  `geomancy-reading.php?m=DA3F&h=7&how=random&q=` (four Mothers as hex digits;
  shield SVG, house chart, perfection, Witnesses, Reconciler, company, Way of
  the Point; `?id=` saved, POST saves), `geomancy-figures.php`,
  `geomancy-figure.php?f=<slug>`, `geomancy-history.php` (Judge frequency, journal).
- Table `as_geomancy_readings` (migration 012). Signed-out save goes to
  `as_pending_geomancy`, claimed by `claimPendingGeomancy()` in auth-return.php.

## Lenormand (added 2026-11-25)

Same rules as tarot: no account to draw, the reading lives in its URL, an
account only to save. `includes/lenormand-data.php` (36 cards, insets, meanings
from Hechtel 1799 and the c. 1846 sheet, classic pairs), `includes/lenormand.php`
(`as_ln_*`: spreads, codec, pair engine, Grand Tableau geometry, saving,
`claimPendingLenormand()`, session key `as_pending_lenormand`). Method in
`docs/LENORMAND.md`, sources in `docs/SOURCES-lenormand.md`, `php bin/test-lenormand.php`.
- Pages: `lenormand.php` (GET form; `?draw=1` 303s to the reading),
  `lenormand-reading.php?s=line3|line5|box9|gt&c=1,27,31&g=28|29&q=` (or `?id=`;
  POST saves), `lenormand-cards.php`, `lenormand-card.php?c=N`, `lenormand-history.php`.
- Art: `public/img/lenormand/NN-slug.webp` by `bin/generate-lenormand-art.py` (Gemini);
  the art has no text, and `as_ln_face()` overlays the inset and the title.
- Tables `as_lenormand_readings`, `as_lenormand_reading_cards` (migration 011).
- Grand Tableau follows the 1903 Evening World printing of the 1846 sheet
  (`art-src/lenormand-sheet/`, local only): left/right are the significator's own,
  above/below are whole rows, distance = max(2*cols, 3*rows) half-steps (near <= 6,
  far 7-8, very far 9+), "surrounded" = touching. Houses, knighting, cards of fate,
  and pairs are labeled later convention. `docs/LENORMAND.md` has the derivation.

## Financial Oracle (added 2026-11-25)

Jassen Bowman's Reflection Deck (Financial Reflections edition) as an oracle;
same rules as tarot (no account to draw, reading in the URL, account only to save).
Card names, readings, prompts, and keeplines are his, verbatim, in
`includes/oracle-data.php` (generated by `bin/build-oracle-data.php` from
hypnosis/website/apps/reflections; never hand-edit). The 36 oracle messages in
`includes/meanings/or-messages.php` are a DRAFT for Jassen to rewrite.
`includes/oracle.php` (`as_or_*`, `claimPendingOracle()`, session key
`as_pending_oracle`); method in `docs/ORACLE.md`; `php bin/test-oracle.php`.
- Pages: `oracle.php` (card of the day in America/Chicago, GET form; `?draw=1`
  303s with `&new=1` for the flip), `oracle-reading.php?s=day|one|three|five&c=4,27,12&d=&q=`
  (or `?id=`; POST saves), `oracle-cards.php`, `oracle-card.php?c=N`, `oracle-history.php`.
- Upright only. Art: `public/img/oracle/NN-slug.webp` from his printed oracle faces
  (`bin/build-oracle-art.py`). The landing page's financialhypnosis.com/reflections link is the only outbound link.
- No "not financial advice" line: Jassen gives financial advice.
- Tables `as_oracle_readings`, `as_oracle_reading_cards` (migration 013).

## Spoken meditations (added 2026-11-25)

`meditations.php` is now public: the spoken meditations (`includes/meditations-audio.php`,
files in `public/audio/meditations/`, 96 kbps mono) play for anyone; the five element
meditations below stay members-only. Audio is Jassen's ElevenLabs voice clone ("Jassen
Teaching", eleven_v4, tags like [softly] [slowly] [long pause]). The model keeps pauses
under a second, so each take's own pauses are stretched (about 4 s long, 2 s short; no
other edit to the voice) and set to about -18 LUFS, peaks under -2 dBFS. Scripts, raw
takes, and both paced takes are in `art-src/meditations/` (gitignored); to add one, write
the script there, generate, pace, and add a row to `as_med_audio()`.

## Sound healing (added 2026-11-25)

Every sound is synthesized live in the browser with the Web Audio API (no audio files).
Engine `public/js/sound-engine.js` (voices, stage timelines, wave-shaper limiter under -1 dBFS),
page script `public/js/sound-player.js`; data, presets, mix codec, saving in `includes/sound.php`
(`as_snd_*`, `claimPendingSound()`, session key `as_pending_sound`), copy in `includes/sound-content.php`.
Method in `docs/SOUND.md`, sources in `docs/SOURCES-sound.md`; `php bin/test-sound.php [--db]` and
`python3 bin/test-sound-engine.py [--pages http://127.0.0.1:PORT]` (renders every preset offline).
- Pages: `sound.php` (chooser, My mixes, About these frequencies), `sound-play.php?p=<preset>[&len=][&tune=432][&pl=]`
  or `?mix=bin_200_10_40~pink_25[&t=][&br=][&n=]` (player and mixer; POST saves a mix or logs a session),
  `sound-history.php` (calm before/after trend, saved mixes, session log).
- Planetary without `pl` reloads once with the browser's weekday ruler. No medical claims anywhere.
- Tables `as_sound_mixes` (cap 50), `as_sound_sessions` (migration 014).
- Every signed-out pending save calls `tl_session(true)` before writing `$_SESSION` (added to all pages 2026-11-25).
