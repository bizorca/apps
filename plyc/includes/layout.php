<?php
declare(strict_types=1);

const PH_NAV = [
    'index.php'    => 'Dashboard',
    'todo.php'     => 'To Do',
    'calendar.php' => 'Calendar',
    'events.php'   => 'Events',
    'people.php'   => 'People',
    'reports.php'  => 'Reports',
    'trends.php'   => 'Trends',
    'money.php'    => 'Money',
    'board.php'    => 'Board',
    'duties.php'   => 'Duties',
    'upkeep.php'   => 'Upkeep',
    'settings.php' => 'Settings',
];

function ph_head(string $title, string $active = ''): void
{
    $flash = ph_flash();
    $css = ph_url('assets/helm.css') . '?v=' . @filemtime(dirname(__DIR__) . '/public/assets/helm.css');
    $js  = ph_url('assets/helm.js') . '?v=' . @filemtime(dirname(__DIR__) . '/public/assets/helm.js');
    ?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex, nofollow">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="PLYC Helm">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<meta name="theme-color" content="#1b3a63">
<link rel="apple-touch-icon" href="<?= ph_url('assets/icon-180.png') ?>">
<link rel="icon" type="image/png" sizes="192x192" href="<?= ph_url('assets/icon-192.png') ?>">
<link rel="manifest" href="<?= ph_url('assets/manifest.json') ?>">
<title><?= h($title) ?> · PLYC Helm</title>
<link rel="stylesheet" href="<?= h($css) ?>">
<script src="<?= h($js) ?>" defer></script>
</head>
<body>
<header class="top">
  <div class="wrap top-in">
    <a class="brand" href="<?= ph_url('index.php') ?>"><span class="burgee" aria-hidden="true"></span>PLYC Helm</a>
    <nav class="nav" aria-label="Sections">
      <?php foreach (PH_NAV as $file => $label): ?>
        <a href="<?= ph_url($file) ?>"<?= $active === $file ? ' aria-current="page"' : '' ?>><?= h($label) ?></a>
      <?php endforeach; ?>
    </nav>
  </div>
</header>
<main class="wrap">
<?php if ($flash): ?><p class="flash" role="status"><?= h($flash) ?></p><?php endif;
}

function ph_foot(): void
{
    ?></main>
<footer class="wrap foot">PLYC Helm · private to the Rear Commodore · planning <?= ph_horizon() ?> days ahead</footer>
</body>
</html><?php
}

function ph_status_chip(string $status): string
{
    return '<span class="chip st-' . h($status) . '">' . h(PH_STATUSES[$status] ?? $status) . '</span>';
}

function ph_size_chip(array $e): string
{
    if ($e['type'] === 'closed') {
        return '';
    }
    return $e['size'] === 'big' ? '<span class="chip big" title="Big event">Big</span>' : '<span class="chip small" title="Smaller event">Smaller</span>';
}

function ph_event_link(array $e, bool $withDate = true): string
{
    return '<a href="' . ph_url('event.php?id=' . (int) $e['id']) . '">' . ($withDate ? '<span class="d">' . h(ph_date($e['event_date'], 'D M j')) . '</span> ' : '') . h($e['name']) . '</a>';
}

/** One draft, with a copy button per part and the Gmail compose link. */
function ph_draft_box(array $d, ?int $eventId = null): string
{
    $id = 'd' . substr(md5($d['kind'] . $d['subject']), 0, 8);
    $part = function (string $label, string $val, bool $multi = false) use ($id) {
        if ($val === '') {
            return '';
        }
        $fid = $id . '-' . strtolower($label);
        return '<div class="dpart"><div class="dlabel">' . h($label) . ' <button type="button" class="copy" data-copy="' . $fid . '">Copy</button></div>'
            . ($multi ? '<textarea id="' . $fid . '" readonly rows="' . min(18, substr_count($val, "\n") + 2) . '">' . h($val) . '</textarea>'
                      : '<input id="' . $fid . '" readonly value="' . h($val) . '">') . '</div>';
    };
    $log = $eventId !== null
        ? '<form method="post" action="' . ph_url('event.php?id=' . $eventId) . '" class="inline">' . tl_csrf_field()
          . '<input type="hidden" name="act" value="log_draft"><input type="hidden" name="kind" value="' . h($d['kind']) . '">'
          . '<input type="hidden" name="to" value="' . h(trim($d['to'] . ' ' . $d['bcc'])) . '"><input type="hidden" name="subject" value="' . h($d['subject']) . '">'
          . '<input type="hidden" name="body" value="' . h($d['body']) . '"><button class="btn ghost sm">Mark as sent</button></form>'
        : '';
    return '<div class="draft">' . $part('To', $d['to']) . $part('Cc', $d['cc']) . $part('Bcc', $d['bcc']) . $part('Subject', $d['subject']) . $part('Body', $d['body'], true)
        . '<div class="row gap"><a class="btn" href="' . h(ph_gmail_url($d)) . '" target="_blank" rel="noopener">Open in Gmail</a>' . $log . '</div></div>';
}
