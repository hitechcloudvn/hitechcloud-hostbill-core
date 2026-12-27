<?php

declare(strict_types=1);

namespace HiTechCloud\Reseller\HostBill;

use HiTechCloud\Reseller\ApiError;
use HiTechCloud\Reseller\Lifecycle;
use HiTechCloud\Reseller\StatusMap;

/**
 * Cron (call_EveryRun of the core plugin, throttled by sync_every_minutes). For every linked
 * account it records the upstream status and next due date, then — only where the reseller
 * enabled it —
 *   sync_next_due     copies the upstream next due date onto hb_accounts.next_due;
 *   mirror_cancelled  marks the HostBill account Cancelled when upstream is Cancelled/Terminated
 *                     (never Terminated: that would run module commands);
 *   sync_prices       re-prices imported products from the catalogue.
 * Upstream due dates earlier than the local ones are always reported: that is when a customer
 * who has paid the reseller can still be suspended upstream.
 * Uses the token stored in the core: Apps of hitechcloud_* modules should hold the same
 * account's token, or none.
 */
final class Sync
{
    /**
     * @return array{checked: int, changed: int, warnings: list<string>, errors: list<string>, prices: int}
     */
    public static function run(bool $force = false): array
    {
        $out = ['checked' => 0, 'changed' => 0, 'warnings' => [], 'errors' => [], 'prices' => 0];
        if (!$force) {
            $last = strtotime(substr(Settings::get('last_sync'), 0, 19)) ?: 0;
            if (time() - $last < 60 * max(5, (int) Settings::get('sync_every_minutes'))) {
                return $out;
            }
        }
        if (!Settings::credentials()->isConfigured()) {
            $out['errors'][] = 'API token not configured';

            return $out;
        }
        $api = ClientFactory::fromSettings();
        $env = $api->environment()->name();
        $life = new Lifecycle($api);
        foreach (Links::linkedServices($env, max(1, (int) Settings::get('sync_batch'))) as $link) {
            $accountId = (int) $link['local_id'];
            $remoteId = (int) $link['remote_id'];
            try {
                $snap = $life->snapshot($remoteId);
            } catch (ApiError $e) {
                if ($e->kind() === ApiError::KIND_RATE_LIMIT) {
                    $out['errors'][] = 'rate limited — stopping, the rest is synced next run';
                    break;
                }
                $out['errors'][] = 'account #' . $accountId . ': ' . $e->getMessage();
                continue;
            }
            $out['checked']++;
            Links::save(Links::SERVICE, $accountId, $env, [
                'remote_status' => $snap['status'] ?? $snap['upstream_status'],
                'remote_next_due' => $snap['next_due'],
                'last_sync' => Db::now(),
            ]);
            $local = Db::one('SELECT id, client_id, status, next_due FROM hb_accounts WHERE id = ?', [$accountId]);
            if ($local === null) {
                continue;
            }
            $localDue = substr((string) ($local['next_due'] ?? ''), 0, 10);
            if ($snap['next_due'] !== null && $localDue !== '' && $localDue !== '0000-00-00' && $snap['next_due'] < $localDue) {
                $out['warnings'][] = sprintf('account #%d: upstream due %s is before local due %s', $accountId, $snap['next_due'], $localDue);
            }
            $set = [];
            if (Settings::bool('sync_next_due') && $snap['next_due'] !== null && $snap['next_due'] !== $localDue) {
                $set['next_due'] = $snap['next_due'];
            }
            $live = in_array((string) $local['status'], ['Active', 'Suspended'], true);
            if ($live && StatusMap::isFinal($snap['status'])) {
                if (Settings::bool('mirror_cancelled')) {
                    $set['status'] = 'Cancelled';
                } else {
                    $out['warnings'][] = sprintf('account #%d: upstream #%d is %s but the HostBill account is %s', $accountId, $remoteId, $snap['upstream_status'], $local['status']);
                }
            }
            if ($set !== []) {
                $cols = implode(', ', array_map(static fn (string $c): string => $c . ' = ?', array_keys($set)));
                Db::exec('UPDATE hb_accounts SET ' . $cols . ' WHERE id = ?', array_merge(array_values($set), [$accountId]));
                Links::appendNote(Links::SERVICE, $accountId, $env, 'sync changed ' . implode(', ', array_map(static fn ($k, $v): string => $k . '=' . $v, array_keys($set), $set)));
                $out['changed']++;
            }
        }
        if (Settings::bool('sync_prices')) {
            try {
                $out['prices'] = (new ProductImporter($api, Settings::pricing(), Settings::float('exchange_rate')))->refreshPrices();
            } catch (ApiError $e) {
                $out['errors'][] = 'prices: ' . $e->getMessage();
            }
        }
        foreach (array_merge($out['warnings'], $out['errors']) as $line) {
            Log::write('hitechcloud_reseller', 'sync', ['message' => $line], null);
        }
        Log::prune();
        Settings::set('last_sync', Db::now() . ' ' . json_encode(['checked' => $out['checked'], 'changed' => $out['changed'], 'warnings' => count($out['warnings']), 'errors' => count($out['errors']), 'prices' => $out['prices']]));

        return $out;
    }
}
