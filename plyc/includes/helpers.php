<?php
declare(strict_types=1);

const PH_REMEMBER_COOKIE = 'plyc_helm_remember';
const PH_REMEMBER_DAYS   = 180;

/**
 * Admin gate for every page. A signed-in admin also gets a long-lived
 * "remember" cookie scoped to /plyc, so the iPhone home-screen app survives the
 * shared session's 24-minute server timeout. With no session, a valid remember
 * cookie signs the admin back in. Settings → "Sign out of Helm everywhere" clears them.
 */
function ph_admin(): array
{
    $user = tl_user();
    if (!$user && !empty($_COOKIE[PH_REMEMBER_COOKIE]) && is_string($_COOKIE[PH_REMEMBER_COOKIE])) {
        $st = tl_db()->prepare('SELECT r.user_id FROM ph_remember r JOIN users u ON u.id = r.user_id
                                WHERE r.token_hash = ? AND r.expires_at > NOW() AND u.is_admin = 1');
        $st->execute([hash('sha256', $_COOKIE[PH_REMEMBER_COOKIE])]);
        if ($uid = $st->fetchColumn()) {
            tl_start_session_for((int) $uid);
            $user = tl_user();
        }
    }
    $user = tl_require_admin();
    if (empty($_COOKIE[PH_REMEMBER_COOKIE]) && !headers_sent()) {
        $raw = bin2hex(random_bytes(32));
        tl_db()->prepare('INSERT INTO ph_remember (token_hash, user_id, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL ' . PH_REMEMBER_DAYS . ' DAY))')
            ->execute([hash('sha256', $raw), (int) $user['id']]);
        setcookie(PH_REMEMBER_COOKIE, $raw, [
            'expires'  => time() + PH_REMEMBER_DAYS * 86400,
            'path'     => PH_BASE . '/',
            'secure'   => (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') || (($_SERVER['HTTPS'] ?? '') !== '' && ($_SERVER['HTTPS'] ?? '') !== 'off'),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
    return $user;
}

function ph_forget_everywhere(int $userId): void
{
    tl_db()->prepare('DELETE FROM ph_remember WHERE user_id = ?')->execute([$userId]);
    setcookie(PH_REMEMBER_COOKIE, '', ['expires' => time() - 3600, 'path' => PH_BASE . '/']);
}

function h(?string $s): string
{
    return tl_h($s);
}

function ph_db(): PDO
{
    return tl_db();
}

function ph_url(string $path = ''): string
{
    return PH_BASE . '/' . ltrim($path, '/');
}

function ph_redirect(string $path): never
{
    header('Location: ' . (str_starts_with($path, '/') ? $path : ph_url($path)));
    exit;
}

/** POST guard: method + CSRF. Bad token → 400. */
function ph_post(): bool
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        return false;
    }
    if (!tl_csrf_ok($_POST['_csrf'] ?? null)) {
        http_response_code(400);
        exit('That form expired. Go back, reload the page, and try again.');
    }
    return true;
}

function ph_flash(?string $msg = null): ?string
{
    if ($msg !== null) {
        tl_session(true);
        $_SESSION['ph_flash'] = $msg;
        return null;
    }
    if (!tl_session() || empty($_SESSION['ph_flash'])) {
        return null;
    }
    $m = $_SESSION['ph_flash'];
    unset($_SESSION['ph_flash']);
    return $m;
}

function ph_setting(string $k, string $default = ''): string
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        foreach (ph_db()->query('SELECT k, v FROM ph_settings') as $r) {
            $cache[$r['k']] = (string) $r['v'];
        }
    }
    return $cache[$k] ?? $default;
}

function ph_set_setting(string $k, string $v): void
{
    $st = ph_db()->prepare('INSERT INTO ph_settings (k, v) VALUES (?, ?) AS n ON DUPLICATE KEY UPDATE v = n.v');
    $st->execute([$k, $v]);
}

function ph_horizon(): int
{
    return max(7, (int) ph_setting('horizon_days', '90'));
}

function ph_today(): string
{
    return (new DateTimeImmutable('now', new DateTimeZone('America/Los_Angeles')))->format('Y-m-d');
}

function ph_date(?string $ymd, string $fmt = 'D M j, Y'): string
{
    if (!$ymd) {
        return '';
    }
    $d = DateTimeImmutable::createFromFormat('Y-m-d', substr($ymd, 0, 10));
    return $d ? $d->format($fmt) : $ymd;
}

function ph_days_from_today(string $ymd): int
{
    $a = new DateTimeImmutable(ph_today());
    $b = new DateTimeImmutable(substr($ymd, 0, 10));
    return (int) $a->diff($b)->format('%r%a');
}

function ph_add_days(string $ymd, int $days): string
{
    return (new DateTimeImmutable($ymd))->modify(($days >= 0 ? '+' : '') . $days . ' days')->format('Y-m-d');
}

function ph_money(mixed $v, bool $cents = false): string
{
    if ($v === null || $v === '') {
        return '';
    }
    $n = (float) $v;
    $s = number_format(abs($n), $cents ? 2 : 0);
    return ($n < 0 ? '-$' : '$') . $s;
}

function ph_num(mixed $v): ?float
{
    if ($v === null) {
        return null;
    }
    $v = trim(str_replace([',', '$'], '', (string) $v));
    return $v === '' || !is_numeric($v) ? null : (float) $v;
}

function ph_int(mixed $v): ?int
{
    $n = ph_num($v);
    return $n === null ? null : (int) round($n);
}

function ph_time12(string $hm): string
{
    $d = DateTimeImmutable::createFromFormat('H:i', $hm);
    return $d ? strtolower($d->format('g:i A')) : $hm;
}

/** Split a free-text host field into names: "Geoff & Cindy, Peggy and Tom". */
function ph_split_names(string $s): array
{
    $parts = preg_split('/\s*(?:,|&|\+|\/|;|\band\b)\s*/i', $s) ?: [];
    $out = [];
    foreach ($parts as $p) {
        $p = trim($p, " .\t");
        if ($p !== '' && !preg_match('/^(tbd|tba|none|house|n\/a|\?)$/i', $p)) {
            $out[] = $p;
        }
    }
    return $out;
}

function ph_csv(string $s): array
{
    return array_values(array_filter(array_map('trim', explode(',', $s)), 'strlen'));
}
