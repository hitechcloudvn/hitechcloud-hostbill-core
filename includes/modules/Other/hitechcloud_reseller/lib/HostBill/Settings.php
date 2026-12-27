<?php

declare(strict_types=1);

namespace HiTechCloud\Reseller\HostBill;

use HiTechCloud\Reseller\Credentials;
use HiTechCloud\Reseller\Environment;
use HiTechCloud\Reseller\Pricing;

/**
 * Core settings in hb_hitechcloud_reseller_settings. Secrets (API token, refresh token) are
 * stored with HostBill's Utilities::encrypt()/decrypt() — the same mechanism HostBill uses for
 * its own secrets. They are never sent back to the browser.
 */
final class Settings
{
    public const SECRETS = ['api_token', 'refresh_token'];

    public const DEFAULTS = [
        'environment' => Environment::OTE,
        'markup_percent' => '20',
        'markup_fixed' => '0',
        'round_to' => '1000',
        'exchange_rate' => '1',
        'auto_pay' => '1',
        'sync_status' => '1',
        'sync_next_due' => '0',
        'sync_prices' => '0',
        'mirror_cancelled' => '0',
        'sync_batch' => '200',
        'sync_every_minutes' => '60',
        'log_calls' => '1',
    ];

    /** @var array<string, string>|null */
    private static ?array $cache = null;

    public static function get(string $name): string
    {
        $all = self::all();

        return $all[$name] ?? (self::DEFAULTS[$name] ?? '');
    }

    public static function bool(string $name): bool
    {
        return in_array(strtolower(self::get($name)), ['1', 'on', 'yes', 'true'], true);
    }

    public static function float(string $name): float
    {
        $v = str_replace(',', '.', self::get($name));

        return is_numeric($v) ? (float) $v : 0.0;
    }

    /** @return array<string, string> */
    public static function all(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }
        $out = [];
        foreach (Db::all('SELECT name, value FROM ' . Db::SETTINGS) as $row) {
            $name = (string) $row['name'];
            $value = (string) ($row['value'] ?? '');
            $out[$name] = in_array($name, self::SECRETS, true) && $value !== '' ? self::decrypt($value) : $value;
        }

        return self::$cache = $out;
    }

    public static function set(string $name, string $value): void
    {
        $stored = in_array($name, self::SECRETS, true) && $value !== '' ? self::encrypt($value) : $value;
        $updated = Db::exec('UPDATE ' . Db::SETTINGS . ' SET value = ?, updated_at = ? WHERE name = ?', [$stored, Db::now(), $name]);
        if ($updated === 0 && Db::one('SELECT name FROM ' . Db::SETTINGS . ' WHERE name = ?', [$name]) === null) {
            Db::exec('INSERT INTO ' . Db::SETTINGS . ' (name, value, updated_at) VALUES (?, ?, ?)', [$name, $stored, Db::now()]);
        }
        self::$cache = null;
    }

    public static function forget(): void
    {
        self::$cache = null;
    }

    public static function environment(): Environment
    {
        return Environment::fromString(self::get('environment'));
    }

    public static function credentials(): Credentials
    {
        return new Credentials(self::environment(), self::get('api_token'), self::get('refresh_token'));
    }

    public static function pricing(): Pricing
    {
        return new Pricing(self::float('markup_percent'), self::float('markup_fixed'), self::float('round_to'));
    }

    private static function encrypt(string $value): string
    {
        if (!class_exists('\Utilities')) {
            throw new \RuntimeException('HostBill Utilities::encrypt() is not available; refusing to store a secret in clear text');
        }

        return (string) \Utilities::encrypt($value);
    }

    private static function decrypt(string $value): string
    {
        return class_exists('\Utilities') ? (string) \Utilities::decrypt($value) : '';
    }
}
