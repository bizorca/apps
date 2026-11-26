# astrology/ — redirects only

The astrology tool was renamed **Starloom** on 2026-11-25 and moved the same
day to its own site, **starloom.org** (repo `Archipelago/starloom/`). This
folder only keeps old links working: every page that existed under /astrology
is a one-line stub that requires `public/_redirect.php`, which sends the
visitor straight to the same path and query string on starloom.org (301 for
GET/HEAD, 308 otherwise, so the iOS
app's POSTs keep their bodies). Readings and charts live in their URLs, so
shared links matter.

If Starloom adds a page, nobody needs a stub for it: it never existed here.
`apps/starloom/` does the same for /starloom.
Static files (img/, js/, audio/) are not redirected. No includes, no session.
