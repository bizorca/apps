<?php
declare(strict_types=1);

/*
 * PLYC Helm, tools.bizorca.com/plyc: the Rear Commodore's private event desk.
 *
 * PRIVATE: every page except ics.php (token-gated) calls ph_admin(), which is
 * tl_require_admin(). No landing card, ever (same rule as Anglerfish).
 * Helm never sends email. It writes drafts that Jassen pastes into Gmail.
 */

foreach ([PH_ROOT . '/../includes', PH_ROOT . '/../private_html/includes'] as $_dir) {
    if (is_file($_dir . '/bootstrap.php')) {
        require_once $_dir . '/bootstrap.php';
        break;
    }
}
unset($_dir);

const PH_BASE = '/plyc';
const PH_URL  = 'https://tools.bizorca.com/plyc';

const PH_TYPES = [
    'club'     => 'Club event',
    'private'  => 'Private event',
    'meeting'  => 'Meeting',
    'training' => 'Training / seminar',
    'closed'   => 'Closed night',
];

/** The planning pipeline, in order, then the end states. */
const PH_STATUSES = [
    'host_needed' => 'Host needed',
    'info_needed' => 'Info needed',
    'sent_mb'     => 'Sent to Mary Beth',
    'on_calendar' => 'On Squarespace',
    'private'     => 'Private event',
    'held'        => 'Held, closing out',
    'closed'      => 'Closed out',
    'cancelled'   => 'Cancelled',
];

const PH_ROLES = [
    'supervisor'   => 'Supervisor',
    'cashier'      => 'Cashier',
    'bartender'    => 'Bartender',
    'helper'       => 'Helper',
    'grillmeister' => 'Grillmeister',
    'chef'         => 'Chef / food coordinator',
    'host'         => 'Host',
];

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/data.php';
require_once __DIR__ . '/drafts.php';
require_once __DIR__ . '/charts.php';
require_once __DIR__ . '/layout.php';
