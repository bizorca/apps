<?php
declare(strict_types=1);

/*
 * Server-drawn SVG charts: no library, no JavaScript. Colors come from CSS
 * variables in helm.css (--c1 current, --c2 past, --neg, --grid, --ink2), so
 * they follow the page's light and dark themes. Every mark carries a <title>
 * for a native hover tooltip.
 */

function ph_nice_max(float $v): float
{
    if ($v <= 0) {
        return 1;
    }
    $p = 10 ** floor(log10($v));
    foreach ([1, 1.2, 1.5, 2, 2.5, 3, 4, 5, 6, 8, 10] as $m) {
        if ($m * $p >= $v) {
            return $m * $p;
        }
    }
    return 10 * $p;
}

function ph_fmt(float $v, string $unit): string
{
    return $unit === '$' ? ph_money($v) : number_format($v, $v == floor($v) ? 0 : 1);
}

/**
 * Vertical bars. $data = [['label' => 'Jan', 'value' => 12, 'hi' => true, 'title' => '...'], ...]
 */
function ph_svg_bars(array $data, string $unit = '', int $h = 220, string $aria = 'Bar chart'): string
{
    $data = array_values($data);
    if (!$data) {
        return '<p class="muted">No data yet.</p>';
    }
    $w = max(320, count($data) * 46 + 60);
    $m = ['t' => 18, 'r' => 8, 'b' => 26, 'l' => 52];
    $iw = $w - $m['l'] - $m['r'];
    $ih = $h - $m['t'] - $m['b'];
    $vals = array_map(fn($d) => (float) ($d['value'] ?? 0), $data);
    $lo = min(0, ...$vals);
    $hi = max(0.0001, ...$vals);
    $step = ph_nice_max(($hi - $lo) / 4);
    $min = floor($lo / $step) * $step;
    $max = max($min + $step, ceil($hi / $step) * $step);
    $span = $max - $min;
    $ticks = (int) round($span / $step);
    $y = fn(float $v) => $m['t'] + $ih - (($v - $min) / $span) * $ih;
    $o = '<svg class="chart" viewBox="0 0 ' . $w . ' ' . $h . '" role="img" aria-label="' . h($aria) . '" preserveAspectRatio="xMinYMid meet">';
    for ($i = 0; $i <= $ticks; $i++) {
        $v = $min + $step * $i;
        $yy = round($y($v), 1);
        $o .= '<line x1="' . $m['l'] . '" x2="' . ($w - $m['r']) . '" y1="' . $yy . '" y2="' . $yy . '" class="grid"/>'
            . '<text x="' . ($m['l'] - 6) . '" y="' . ($yy + 4) . '" class="axis" text-anchor="end">' . h(ph_fmt($v, $unit)) . '</text>';
    }
    $band = $iw / count($data);
    $bw = max(6, min(36, $band * 0.7));
    foreach ($data as $i => $d) {
        $v = (float) ($d['value'] ?? 0);
        $cx = $m['l'] + $band * $i + $band / 2;
        $top = min($y($v), $y(0));
        $bh = max(1, abs($y($v) - $y(0)));
        $cls = $v < 0 ? 'neg' : (!empty($d['hi']) ? 'c1' : 'c2');
        $title = $d['title'] ?? ($d['label'] . ': ' . ph_fmt($v, $unit));
        $o .= '<g><title>' . h($title) . '</title><rect x="' . round($cx - $bw / 2, 1) . '" y="' . round($top, 1) . '" width="' . round($bw, 1) . '" height="' . round($bh, 1) . '" rx="3" class="' . $cls . '"/>'
            . '<rect x="' . round($m['l'] + $band * $i, 1) . '" y="' . $m['t'] . '" width="' . round($band, 1) . '" height="' . $ih . '" class="hit"/></g>';
        $o .= '<text x="' . round($cx, 1) . '" y="' . ($h - 8) . '" class="axis" text-anchor="middle">' . h((string) $d['label']) . '</text>';
    }
    return $o . '</svg>';
}

/**
 * Lines over shared labels. $series = [['name' => '2026', 'values' => [..], 'cls' => 'c1', 'dash' => false], ...]
 */
function ph_svg_lines(array $labels, array $series, string $unit = '', int $h = 230, string $aria = 'Line chart'): string
{
    $all = [];
    foreach ($series as $s) {
        foreach ($s['values'] as $v) {
            if ($v !== null) {
                $all[] = (float) $v;
            }
        }
    }
    if (!$all) {
        return '<p class="muted">No data yet.</p>';
    }
    $w = 640;
    $m = ['t' => 18, 'r' => 12, 'b' => 26, 'l' => 52];
    $iw = $w - $m['l'] - $m['r'];
    $ih = $h - $m['t'] - $m['b'];
    $max = ph_nice_max(max($all));
    $n = max(2, count($labels));
    $x = fn(int $i) => $m['l'] + $iw * $i / ($n - 1);
    $y = fn(float $v) => $m['t'] + $ih - ($v / $max) * $ih;
    $o = '<svg class="chart" viewBox="0 0 ' . $w . ' ' . $h . '" role="img" aria-label="' . h($aria) . '">';
    for ($i = 0; $i <= 4; $i++) {
        $v = $max / 4 * $i;
        $yy = round($y($v), 1);
        $o .= '<line x1="' . $m['l'] . '" x2="' . ($w - $m['r']) . '" y1="' . $yy . '" y2="' . $yy . '" class="grid"/>'
            . '<text x="' . ($m['l'] - 6) . '" y="' . ($yy + 4) . '" class="axis" text-anchor="end">' . h(ph_fmt($v, $unit)) . '</text>';
    }
    foreach ($labels as $i => $l) {
        $o .= '<text x="' . round($x($i), 1) . '" y="' . ($h - 8) . '" class="axis" text-anchor="middle">' . h((string) $l) . '</text>';
    }
    foreach ($series as $s) {
        $pts = [];
        $dots = '';
        foreach ($s['values'] as $i => $v) {
            if ($v === null) {
                continue;
            }
            $px = round($x($i), 1);
            $py = round($y((float) $v), 1);
            $pts[] = "$px,$py";
            $dots .= '<g><title>' . h($s['name'] . ', ' . $labels[$i] . ': ' . ph_fmt((float) $v, $unit)) . '</title><circle cx="' . $px . '" cy="' . $py . '" r="4" class="dot ' . $s['cls'] . '"/><circle cx="' . $px . '" cy="' . $py . '" r="12" class="hit"/></g>';
        }
        $o .= '<polyline points="' . implode(' ', $pts) . '" class="line ' . $s['cls'] . (!empty($s['dash']) ? ' dash' : '') . '"/>' . $dots;
    }
    return $o . '</svg>';
}

/** Horizontal bars for ranked lists. $data = [['label' => 'Thai Night', 'value' => 435], ...] */
function ph_svg_hbars(array $data, string $unit = '$', string $aria = 'Ranked bars'): string
{
    $data = array_values($data);
    if (!$data) {
        return '<p class="muted">No data yet.</p>';
    }
    $row = 30;
    $w = 640;
    $h = count($data) * $row + 8;
    $labW = 220;
    $valW = 70;
    $vals = array_map(fn($d) => (float) $d['value'], $data);
    $min = min(0, ...$vals);
    $max = max(0, ...$vals);
    $span = ($max - $min) ?: 1;
    $iw = $w - $labW - $valW;
    $x = fn(float $v) => $labW + (($v - $min) / $span) * $iw;
    $o = '<svg class="chart" viewBox="0 0 ' . $w . ' ' . $h . '" role="img" aria-label="' . h($aria) . '">';
    foreach ($data as $i => $d) {
        $v = (float) $d['value'];
        $yy = $i * $row + 6;
        $x0 = $x(0);
        $x1 = $x($v);
        $o .= '<g><title>' . h($d['label'] . ': ' . ph_fmt($v, $unit)) . '</title>'
            . '<text x="' . ($labW - 8) . '" y="' . ($yy + 13) . '" class="lab" text-anchor="end">' . h(mb_strimwidth((string) $d['label'], 0, 30, '…')) . '</text>'
            . '<rect x="' . round(min($x0, $x1), 1) . '" y="' . $yy . '" width="' . round(max(1, abs($x1 - $x0)), 1) . '" height="18" rx="3" class="' . ($v < 0 ? 'neg' : 'c1') . '"/>'
            . '<text x="' . round(max($x0, $x1) + 6, 1) . '" y="' . ($yy + 13) . '" class="lab">' . h(ph_fmt($v, $unit)) . '</text>'
            . '<rect x="0" y="' . ($yy - 6) . '" width="' . $w . '" height="' . $row . '" class="hit"/></g>';
    }
    return $o . '</svg>';
}
