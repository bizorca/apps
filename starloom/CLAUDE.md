# starloom/ — redirects only

Starloom moved to its own site, **starloom.org**, on 2026-11-25, with its own
Cloudways app, database, accounts, and repo: `Archipelago/starloom/`. Work
there, not here. This folder's git history holds everything before the move.

What is left: `public/_redirect.php` and one stub per old page
(`<?php require __DIR__ . '/_redirect.php';`, with `/..` for pages under
`api/`). Each sends `/starloom/<page>?<query>` to
`https://starloom.org/<page>?<query>`: 301 for GET and HEAD, 308 otherwise, so
the iOS app's old POSTs keep their bodies. No session, no cookie.

The `as_` tables and their `schema_migrations` rows were deleted from the
tools database after a row-for-row check against the starloom.org copy. Keep `starloom` in `deploy.sh`'s
TOOLS so the stubs keep deploying (dropping it would make the preflight refuse).
