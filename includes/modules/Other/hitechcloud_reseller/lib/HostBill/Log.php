<?php

declare(strict_types=1);

namespace HiTechCloud\Reseller\HostBill;

use HiTechCloud\Reseller\Redactor;

/**
 * API call log in hb_hitechcloud_reseller_log (Extras → HiTechCloud Reseller → Log). Request and
 * response are redacted (tokens, passwords, keys) and cut to 8 KB; the cron keeps the newest
 * 5 000 rows. This is a troubleshooting aid, not an audit trail.
 */
final class Log
{
    public const KEEP = 5000;

    /**
     * @param array<string, mixed> $request
     * @param mixed $response
     * @param list<string> $secrets
     */
    public static function write(string $module, string $action, array $request, $response, array $secrets = []): void
    {
        $ok = !(is_array($response) && (isset($response['error']) || ($response['success'] ?? true) === false));
        $enc = static function ($v) use ($secrets): string {
            $text = (string) json_encode(Redactor::redact($v), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR);
            foreach ($secrets as $s) {
                if ($s !== '') {
                    $text = str_replace($s, '***', $text);
                }
            }

            return strlen($text) > 8192 ? substr($text, 0, 8192) . '…' : $text;
        };
        try {
            Db::exec('INSERT INTO ' . Db::LOG . ' (created_at, module, action, ok, request, response) VALUES (?, ?, ?, ?, ?, ?)', [Db::now(), substr($module, 0, 64), substr($action, 0, 191), $ok ? 1 : 0, $enc($request), $enc($response)]);
        } catch (\Throwable $e) {
            // Logging must never break provisioning.
        }
    }

    public static function prune(): void
    {
        $row = Db::one('SELECT id FROM ' . Db::LOG . ' ORDER BY id DESC LIMIT 1 OFFSET ' . (self::KEEP - 1));
        if ($row !== null) {
            Db::exec('DELETE FROM ' . Db::LOG . ' WHERE id < ?', [(int) $row['id']]);
        }
    }

    /** @return list<array<string, mixed>> */
    public static function recent(int $limit = 100): array
    {
        return Db::all('SELECT * FROM ' . Db::LOG . ' ORDER BY id DESC LIMIT ' . max(1, min(500, $limit)));
    }
}
