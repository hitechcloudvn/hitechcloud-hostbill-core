<?php

/**
 * HiTechCloud Reseller core for HostBill — loaded by the plugin and by every hitechcloud_*
 * module. Safe to include many times.
 */

if (!defined('MAINDIR') && !defined('HITECHCLOUD_RESELLER_TESTING')) {
    die('Access denied');
}

if (!defined('HITECHCLOUD_RESELLER_CORE')) {
    define('HITECHCLOUD_RESELLER_CORE', '0.1.0');
    $hitechcloudAutoload = __DIR__ . '/vendor/autoload.php';
    if (!is_file($hitechcloudAutoload)) {
        throw new RuntimeException('HiTechCloud Reseller core: vendor/ is missing. Install the release zip, or run "composer install --no-dev" in the core repository.');
    }
    require_once $hitechcloudAutoload;
    unset($hitechcloudAutoload);
}
