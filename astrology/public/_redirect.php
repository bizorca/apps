<?php
/**
 * tools.bizorca.com/astrology became /starloom, then moved to its own site,
 * starloom.org, on 2026-11-25. Every old page is a stub that requires this
 * file, which sends the visitor to the same page and query string there: 301 for GET and HEAD,
 * 308 for anything else, so a POST keeps its method and body. No session, no
 * cookie.
 */
$uri  = (string) ($_SERVER['REQUEST_URI'] ?? '/astrology/');
$path = preg_replace('#^/astrology(?=/|$|\?)#', '', $uri, 1);
if (!is_string($path) || $path === $uri) {
    $path = '/';
}
if ($path === '' || $path[0] !== '/') {
    $path = '/' . $path;
}
$method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
header('Cache-Control: public, max-age=86400');
header('Location: https://starloom.org' . $path, true, in_array($method, ['GET', 'HEAD'], true) ? 301 : 308);
exit;
