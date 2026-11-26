<?php
/**
 * Shared by the numerology and cardology pages: birth date and time zone
 * parsing, the "today in the visitor's zone" clock, and saved profiles
 * (as_nu_profiles, as_cd_profiles; migration 005).
 *
 * A profile lives in its URL (?d=YYYY-MM-DD plus the feature's own params), so
 * working one out needs no account and no session. "Today" comes from ?tz=,
 * the visitor's browser zone, which the forms fill in and the profile pages
 * add with as_pf_tz_script() when a link arrives without it; else UTC.
 */

const AS_PF_MAX = 50;                  // saved profiles per person, per feature
const AS_PF_TABLES = ['as_nu_profiles', 'as_cd_profiles'];
const AS_PF_MIN_YEAR = 1800;

/** A valid YYYY-MM-DD birth date from AS_PF_MIN_YEAR up to today (UTC+14), or null. */
function as_pf_parse_date(?string $d): ?array
{
    $d = trim((string) $d);
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $d, $m)) {
        return null;
    }
    [$y, $mo, $da] = [(int) $m[1], (int) $m[2], (int) $m[3]];
    if ($y < AS_PF_MIN_YEAR || !checkdate($mo, $da, $y)) {
        return null;
    }
    $latest = (new DateTimeImmutable('now', new DateTimeZone('Pacific/Kiritimati')))->format('Y-m-d');
    if ($d > $latest) {
        return null;
    }
    return ['y' => $y, 'm' => $mo, 'd' => $da, 'iso' => $d];
}

/** A known IANA zone name, else 'UTC'. */
function as_pf_tz(?string $tz): string
{
    $tz = trim((string) $tz);
    if ($tz !== '' && strlen($tz) <= 64 && in_array($tz, DateTimeZone::listIdentifiers(), true)) {
        return $tz;
    }
    return 'UTC';
}

/** Midnight today in $tz, as a date-only DateTimeImmutable. */
function as_pf_today(string $tz): DateTimeImmutable
{
    $now = new DateTimeImmutable('now', new DateTimeZone($tz));
    return new DateTimeImmutable($now->format('Y-m-d'));
}

/** Completed years on $today. */
function as_pf_age(array $b, DateTimeInterface $today): int
{
    $age = (int) $today->format('Y') - $b['y'];
    if ((int) $today->format('md') < $b['m'] * 100 + $b['d']) {
        $age--;
    }
    return $age;
}

/** Trim a label or name, drop control characters, cap its length. */
function as_pf_clean(?string $s, int $max): string
{
    $s = (string) preg_replace('/[\x00-\x1F\x7F]+/u', ' ', (string) $s);
    $s = trim((string) preg_replace('/\s+/u', ' ', $s));
    return mb_substr($s, 0, $max);
}

/**
 * Adds the browser's time zone to the current URL when it is missing, so
 * "today" is the visitor's today. Without JavaScript the page stays on UTC.
 */
function as_pf_tz_script(): string
{
    return <<<'JS'
<script>
(function () {
    try {
        var tz = Intl.DateTimeFormat().resolvedOptions().timeZone;
        var u = new URL(location.href);
        if (tz && !u.searchParams.get('tz')) { u.searchParams.set('tz', tz); location.replace(u.toString()); }
    } catch (e) {}
})();
</script>
JS;
}

/** Fills every input[name=tz] in the page with the browser's zone. */
function as_pf_tz_fill_script(): string
{
    return <<<'JS'
<script>
(function () {
    try {
        var tz = Intl.DateTimeFormat().resolvedOptions().timeZone;
        if (tz) document.querySelectorAll('input[name="tz"]').forEach(function (i) { i.value = tz; });
    } catch (e) {}
})();
</script>
JS;
}

/* ─────────────────────────────────────────────────────── saved profiles ───── */

function as_pf_table(string $table): string
{
    if (!in_array($table, AS_PF_TABLES, true)) {
        throw new InvalidArgumentException('Unknown profile table');
    }
    return $table;
}

function as_pf_list(string $table, int $userId): array
{
    $st = getDB()->prepare('SELECT * FROM ' . as_pf_table($table) . ' WHERE user_id = ? ORDER BY is_primary DESC, label, id');
    $st->execute([$userId]);
    return $st->fetchAll();
}

/** One profile, only if it belongs to $userId. */
function as_pf_get(string $table, int $userId, int $id): ?array
{
    $st = getDB()->prepare('SELECT * FROM ' . as_pf_table($table) . ' WHERE id = ? AND user_id = ?');
    $st->execute([$id, $userId]);
    return $st->fetch() ?: null;
}

function as_pf_primary(string $table, int $userId): ?array
{
    $st = getDB()->prepare('SELECT * FROM ' . as_pf_table($table) . ' WHERE user_id = ? ORDER BY is_primary DESC, id LIMIT 1');
    $st->execute([$userId]);
    return $st->fetch() ?: null;
}

/**
 * Insert a profile. $match are the columns that identify the same profile
 * (an identical one is returned instead of a copy); $fields are every column
 * to write besides user_id, label, and is_primary. Returns the id, or 0 at the cap.
 * The first profile a person saves is primary and is labeled "Me" by default.
 */
function as_pf_save(string $table, int $userId, array $match, array $fields, string $label, string $fallbackLabel): int
{
    $table = as_pf_table($table);
    $db = getDB();
    $where = [];
    $args = [$userId];
    foreach ($match as $col => $val) {
        $where[] = "$col = ?";
        $args[] = $val;
    }
    $st = $db->prepare("SELECT id FROM $table WHERE user_id = ? AND " . implode(' AND ', $where) . ' ORDER BY id LIMIT 1');
    $st->execute($args);
    $existing = $st->fetchColumn();
    if ($existing) {
        return (int) $existing;
    }
    $st = $db->prepare("SELECT COUNT(*) AS n, COALESCE(SUM(is_primary), 0) AS p FROM $table WHERE user_id = ?");
    $st->execute([$userId]);
    $row = $st->fetch();
    if ((int) $row['n'] >= AS_PF_MAX) {
        return 0;
    }
    $primary = (int) $row['p'] === 0 ? 1 : 0;
    $label = as_pf_clean($label, 60);
    if ($label === '') {
        $label = $primary ? 'Me' : ($fallbackLabel !== '' ? as_pf_clean($fallbackLabel, 60) : 'Profile ' . ((int) $row['n'] + 1));
    }
    $cols = array_merge(['user_id', 'label', 'is_primary'], array_keys($fields));
    $vals = array_merge([$userId, $label, $primary], array_values($fields));
    $db->prepare("INSERT INTO $table (" . implode(', ', $cols) . ') VALUES (' . implode(', ', array_fill(0, count($cols), '?')) . ')')
       ->execute($vals);
    $id = (int) $db->lastInsertId();
    $db->prepare('INSERT IGNORE INTO as_members (user_id) VALUES (?)')->execute([$userId]);
    return $id;
}

/**
 * Rename, make primary, or delete a saved profile, checking ownership.
 * Returns [flashType, flashMessage]. Messages are HTML-safe.
 */
function as_pf_action(string $table, int $userId, string $action, int $id, string $label = ''): array
{
    $table = as_pf_table($table);
    $row = as_pf_get($table, $userId, $id);
    if (!$row) {
        return ['error', 'That profile was not found.'];
    }
    $db = getDB();
    if ($action === 'primary') {
        $db->beginTransaction();
        $db->prepare("UPDATE $table SET is_primary = 0 WHERE user_id = ?")->execute([$userId]);
        $db->prepare("UPDATE $table SET is_primary = 1 WHERE id = ? AND user_id = ?")->execute([$id, $userId]);
        $db->commit();
        return ['success', h($row['label']) . ' is now your primary profile. Your dashboard shows it.'];
    }
    if ($action === 'rename') {
        $label = as_pf_clean($label, 60);
        if ($label === '') {
            return ['error', 'Give the profile a label, such as Me or Partner.'];
        }
        $db->prepare("UPDATE $table SET label = ? WHERE id = ? AND user_id = ?")->execute([$label, $id, $userId]);
        return ['success', 'Renamed to ' . h($label) . '.'];
    }
    if ($action === 'delete') {
        $db->beginTransaction();
        $db->prepare("DELETE FROM $table WHERE id = ? AND user_id = ?")->execute([$id, $userId]);
        if ($row['is_primary']) {
            // Hand primary to the oldest remaining profile.
            $db->prepare("UPDATE $table SET is_primary = 1 WHERE user_id = ? ORDER BY id LIMIT 1")->execute([$userId]);
        }
        $db->commit();
        return ['success', 'Deleted ' . h($row['label']) . '.'];
    }
    return ['error', 'Unknown action.'];
}
