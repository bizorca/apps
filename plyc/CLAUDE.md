# PLYC Helm

The Rear Commodore's private event desk for the Port Ludlow Yacht Club, built 2026-12-04 for Jassen (Rear Commodore and Event Director). Live at **tools.bizorca.com/plyc/**.

## Private, always
- Every page calls `ph_admin()` (`tl_require_admin()`). The one exception is `ics.php`, the phone calendar feed, which is guarded by a random token from Settings and compared with `hash_equals`.
- **No landing card on the tools.bizorca.com home page, ever** (same rule as Anglerfish).
- **Helm never sends email** (Jassen's rule). It writes drafts with a Copy button per part and an "Open in Gmail" compose link for jassen.bowman@gmail.com. "Mark as sent" only logs to `ph_comms`.
- **Keep the member roster out:** no member directories, MAST lists, applications, or passwords. People in `ph_people` are only officers, coordinators, hosts, and volunteers.

## Rules baked in (all from Jassen, 2026-12-04)
- **Planning horizon is 90 days.** Setting `horizon_days`.
- **Big vs. smaller.** `ph_auto_size()` in `includes/data.php`:
  - Big: member-chef or themed dinners, a fee of $25 or more, visiting clubs, Change of Watch, and holiday parties.
  - Smaller: Wednesday socials and Lite Bites, burgers and dogs, potlucks, pizza, and tastings.
  - Private events, meetings, and training are always smaller.
  - A manual choice (`size_manual`) wins.
  - Members asked for about one big event a month, so the dashboard, calendar, and trends flag months with more.
- **Mary Beth sends every Wreck Room communication** (her email, 2026-12-04): event and meeting announcements, volunteer needs, and closures. The announcement draft and the volunteer-call draft both go to her; the volunteer call lists the on-call people for her to use. Liz handles club communications, not the Wreck Room, so there is no Liz draft.
- **Mary Beth prefers a call or text** about any event with a problem. Her phone lives in `ph_people.phone` (never in the repo); the event page shows Call and Text buttons when staffing has issues.
- **Supervisor write-up:** only the attendee count and the names of the volunteers. No paragraph about how the night went.
- **Corey's staffing rules of thumb** (setting `open_threshold`, default 10):
  - 10 registered → try to stay open.
  - Closing is the last resort, decided by the Rear Commodore, Peggy, and Mary Beth together (Mary Beth, 2026-12-04; this replaces Corey's "your call").
  - Never open without someone who knows the whole operation (`ph_people.knows_operation`).
  - The on-call list (`on_call`, `on_call_roles`) goes to Mary Beth inside the volunteer-call draft when slots are short.
- **Per-event checklist:** copied from `ph_checklist_template` when an event is created. Meetings get none (2026-12-04). An event past Host needed counts its host item as done.
  - Due dates are counted back from the event date and shift when the date moves.
  - `item_key` items move the pipeline forward: host → info_needed, sent_mb, on_calendar, closed.
  - Big- and private-only items are added or removed when the size or type changes (`ph_sync_checklist_extras`).

## Pipeline
`host_needed → info_needed → sent_mb (Sent to Mary Beth) → on_calendar (On Squarespace) → held → closed`, plus `private` and `cancelled`. These are the same stages as the club's 2026 Event Planning Master spreadsheet.

## Layout
- **`public/`** (one page per file, POST then redirect, CSRF on every form):
  - `index.php`: dashboard.
  - `todo.php`: To Do (2026-12-04). One list of everything Jassen must do, in buckets (overdue, today, 7 days, 30 days, later): his own tasks (`ph_todos`, migration 003), event checklist items due within 14 days, this and next month's duties, the Jib Sheet deadline, the board report two days before the next board meeting, board action items owned by him (owner blank, Me, Jassen, or RC), unsent reimbursements, and close-outs. Ticking an item ticks it at its source. A side column lists things to keep an eye on (his watch items, staffing gaps, host or info needed, crowded big-event months, unpaid reimbursements, open upkeep).
  - `calendar.php`.
  - `events.php`.
  - `event.php`: checklist, staffing, details, close-out, reimbursements, drafts.
  - `event-edit.php`.
  - `people.php`, `reports.php`, `trends.php`, `money.php`, `board.php`, `duties.php`, `upkeep.php`, `settings.php`.
  - `ics.php`.
- **`includes/`:**
  - `config.php`: constants.
  - `helpers.php`.
  - `data.php`: events, checklist, staffing, alerts.
  - `drafts.php`: email drafts and the Gmail link.
  - `charts.php`: server-drawn SVG, no JavaScript.
  - `layout.php`.
- **Front end:** `public/assets/helm.css` (light and dark) and `helm.js`, which only handles copy buttons and confirm prompts.
- **`reports.php`:** the monthly board report, the Jib Sheet starter, the year in review, and the event close-out. Each prints or downloads as a `.doc` (HTML that Word opens).

## Data
- **Import file:** `Dropbox/PLYC/Helm Import/helm-import.json`, built by `extract.py` in the same folder from Corey's flash drive. It holds members' names, so it never goes in this repo.
  - 2024 to 2026 events with actuals.
  - Monthly stats, January 2023 to September 2026.
  - Yearly bar sales and volunteers, back to 2010.
- **Import script:** `php plyc/bin/import.php <json> [--dry-run]` is safe to rerun: it skips any event with the same date and name. Checklist items already past due at import time start checked, because they were handled outside Helm.
- **Tables:** `ph_` prefix, in `migrations/001_plyc.sql`. That migration also seeds the master checklist, the Rear Commodore's duties by month, and the officer contacts (names and roles only; Jassen adds emails in People).

## Local dev
From the repo root, run `php -S 127.0.0.1:8080 dev-router.php`, then open `/plyc/`. You need an admin account in the local `users` table.

## iPhone home screen (2026-12-04)
- **Not a native app.** Jassen adds Helm to his iPhone home screen from Safari. `layout.php` carries the Apple web-app meta tags and `apple-touch-icon` (`assets/icon-180.png`). `assets/manifest.json` has `scope` `/`, so the shared login page stays inside the app instead of opening Safari.
- **Stay signed in:**
  - The shared session cookie ends when the app closes, and the server drops idle sessions after 24 minutes.
  - To get around that, `ph_admin()` issues a 180-day `plyc_helm_remember` cookie: scoped to `/plyc/`, HttpOnly, stored hashed in `ph_remember`, and only for admins.
  - With no session, a valid cookie starts one.
  - Settings → "Sign out of Helm everywhere" deletes them.
