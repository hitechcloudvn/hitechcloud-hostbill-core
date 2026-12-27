<?php

declare(strict_types=1);

define('HITECHCLOUD_RESELLER_TESTING', true);

$root = dirname(__DIR__);
require $root . '/includes/modules/Other/hitechcloud_reseller/vendor/autoload.php';
require $root . '/stubs/hostbill.php';
require __DIR__ . '/Support/HostBillDb.php';
require __DIR__ . '/Support/MockApi.php';
require __DIR__ . '/Support/TestGroup.php';
