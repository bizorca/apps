<?php
/**
 * Find PLYC Helm's private files and load its config. First require on every page.
 *
 *   repo       plyc/public/          ->  plyc/includes
 *   Cloudways  public_html/plyc/     ->  private_html/plyc/includes
 */

declare(strict_types=1);

foreach ([__DIR__ . '/..', __DIR__ . '/../../private_html/plyc'] as $dir) {
    if (is_file($dir . '/includes/config.php')) {
        define('PH_ROOT', realpath($dir));
        break;
    }
}

if (!defined('PH_ROOT')) {
    http_response_code(500);
    exit('PLYC Helm configuration not found. Check the deploy.');
}

require_once PH_ROOT . '/includes/config.php';
