# astrology/ — redirects only

The astrology tool was renamed **Starloom** and moved to `starloom/`
(tools.bizorca.com/starloom) on 2026-11-25. This folder only keeps old links
working: every page that existed under /astrology is a one-line stub that
requires `public/_redirect.php`, which sends the visitor to the same path and
query string under /starloom (301 for GET/HEAD, 308 otherwise, so the iOS
app's POSTs keep their bodies). Readings and charts live in their URLs, so
shared links matter.

If Starloom adds a page, nobody needs a stub for it: it never existed here.
Static files (img/, js/, audio/) are not redirected. No includes, no session.
