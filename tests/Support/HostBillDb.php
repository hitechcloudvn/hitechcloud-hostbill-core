<?php

declare(strict_types=1);

namespace HiTechCloud\Reseller\Tests\Support;

use HiTechCloud\Reseller\HostBill\Db;
use PDO;

/** Fresh in-memory SQLite with the HostBill tables the code touches, plus the core tables. */
final class HostBillDb
{
    public static function reset(): PDO
    {
        $pdo = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
        $pdo->exec('CREATE TABLE hb_accounts (id INTEGER PRIMARY KEY, client_id INTEGER, product_id INTEGER, server_id INTEGER, status TEXT, next_due TEXT, billingcycle TEXT, domain TEXT)');
        $pdo->exec("CREATE TABLE hb_modules_configuration (id INTEGER PRIMARY KEY, module TEXT, type TEXT)");
        $pdo->exec("CREATE TABLE hb_categories (id INTEGER PRIMARY KEY, name TEXT, contains TEXT DEFAULT 'products', sort_order INTEGER DEFAULT 0)");
        $pdo->exec("CREATE TABLE hb_products (id INTEGER PRIMARY KEY AUTOINCREMENT, category_id INTEGER NOT NULL, type INTEGER NOT NULL, name TEXT NOT NULL, description TEXT NOT NULL, visible INTEGER DEFAULT 0, autosetup INTEGER DEFAULT 0, subdomain TEXT NOT NULL, upgrades TEXT NOT NULL)");
        $cols = '';
        foreach (['m', 'q', 's', 'a', 'b', 't', 'p4', 'p5', 'd', 'w', 'h'] as $c) {
            $cols .= ", $c REAL DEFAULT 0, {$c}_setup REAL DEFAULT 0, {$c}_enabled INTEGER DEFAULT 0";
        }
        $pdo->exec("CREATE TABLE hb_common (id INTEGER, rel TEXT, paytype TEXT DEFAULT 'Free'$cols)");
        $pdo->exec('CREATE TABLE hb_products_modules (product_id INTEGER, module INTEGER, main INTEGER DEFAULT 1, server TEXT NOT NULL, options TEXT NOT NULL)');
        Db::setPdo($pdo);
        Db::install();
        $GLOBALS['hostbill_calls'] = [];

        return $pdo;
    }
}
