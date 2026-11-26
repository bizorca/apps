<?php
/**
 * tools.bizorca.com/astrology moved to /starloom on 2026-11-25. Every old page
 * is a stub that requires this file, which sends the visitor to the same page
 * and query string under /starloom: 301 for GET and HEAD, 308 for anything
 * else, so a POST keeps its method and body. No session, no cookie.
 */
$uri = (string) ($_SERVER['REQUEST_URI'] ?? '/astrology/');
$to = preg_replace('#^/astrology(?=/|$|\?)#', '/starloom', $uri, 1);
if (!is_string($to) || $to === $uri || !str_starts_with($to, '/starloom')) {
    $to = '/starloom/';
}
$method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
header('Cache-Control: public, max-age=86400');
header('Location: ' . $to, true, in_array($method, ['GET', 'HEAD'], true) ? 301 : 308);
exit;
