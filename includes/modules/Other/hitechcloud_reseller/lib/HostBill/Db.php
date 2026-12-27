<?php

declare(strict_types=1);

namespace HiTechCloud\Reseller\HostBill;

use PDO;

/**
 * PDO access to the HostBill database (HBRegistry::db()). Tests inject SQLite with setPdo().
 */
final class Db
{
    public const SETTINGS = 'hb_hitechcloud_reseller_settings';
    public const LINKS = 'hb_hitechcloud_reseller_links';
    public const LOG = 'hb_hitechcloud_reseller_log';

    private static ?PDO $pdo = null;

    public static function setPdo(?PDO $pdo): void
    {
        self::$pdo = $pdo;
    }

    public static function pdo(): PDO
    {
        if (self::$pdo === null) {
            if (!class_exists('\HBRegistry')) {
                throw new \RuntimeException('HostBill database connection is not available');
            }
            $db = \HBRegistry::db();
            if (!$db instanceof PDO) {
                throw new \RuntimeException('HostBill database connection is not a PDO instance');
            }
            self::$pdo = $db;
            self::$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        }

        return self::$pdo;
    }

    /**
     * @param array<string|int, mixed> $args
     * @return list<array<string, mixed>>
     */
    public static function all(string $sql, array $args = []): array
    {
        $st = self::pdo()->prepare($sql);
        $st->execute($args);
        return array_values($st->fetchAll(PDO::FETCH_ASSOC));
    }

    /**
     * @param array<string|int, mixed> $args
     * @return array<string, mixed>|null
     */
    public static function one(string $sql, array $args = []): ?array
    {
        $rows = self::all($sql, $args);

        return $rows[0] ?? null;
    }

    /** @param array<string|int, mixed> $args */
    public static function exec(string $sql, array $args = []): int
    {
        $st = self::pdo()->prepare($sql);
        $st->execute($args);

        return $st->rowCount();
    }

    public static function driver(): string
    {
        return (string) self::pdo()->getAttribute(PDO::ATTR_DRIVER_NAME);
    }

    public static function install(): void
    {
        $sqlite = self::driver() === 'sqlite';
        $pk = $sqlite ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY';
        $tail = $sqlite ? '' : ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4';
        self::pdo()->exec('CREATE TABLE IF NOT EXISTS ' . self::SETTINGS . ' (
            name VARCHAR(64) NOT NULL PRIMARY KEY,
            value TEXT NULL,
            updated_at DATETIME NULL
        )' . $tail);
        self::pdo()->exec('CREATE TABLE IF NOT EXISTS ' . self::LINKS . ' (
            id ' . $pk . ',
            kind VARCHAR(16) NOT NULL,
            local_id INT NOT NULL,
            ref VARCHAR(64) NOT NULL DEFAULT \'\',
            environment VARCHAR(16) NOT NULL,
            remote_id BIGINT NULL,
            product_id INT NULL,
            order_num BIGINT NULL,
            invoice_id BIGINT NULL,
            paid TINYINT NOT NULL DEFAULT 0,
            remote_status VARCHAR(32) NULL,
            remote_next_due DATE NULL,
            last_sync DATETIME NULL,
            note TEXT NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL
        )' . $tail);
        self::pdo()->exec('CREATE TABLE IF NOT EXISTS ' . self::LOG . ' (
            id ' . $pk . ',
            created_at DATETIME NOT NULL,
            module VARCHAR(64) NOT NULL,
            action VARCHAR(191) NOT NULL,
            ok TINYINT NOT NULL DEFAULT 1,
            request TEXT NULL,
            response TEXT NULL
        )' . $tail);
        $index = 'CREATE UNIQUE INDEX ' . ($sqlite ? 'IF NOT EXISTS ' : '') . 'hb_hitechcloud_reseller_links_key ON ' . self::LINKS . ' (kind, local_id, ref, environment)';
        try {
            self::pdo()->exec($index);
        } catch (\PDOException $e) {
            // MySQL has no IF NOT EXISTS for indexes: an existing index is the expected case on upgrade.
            if (stripos($e->getMessage(), 'Duplicate') === false && stripos($e->getMessage(), 'exists') === false) {
                throw $e;
            }
        }
    }

    public static function now(): string
    {
        return date('Y-m-d H:i:s');
    }
}
