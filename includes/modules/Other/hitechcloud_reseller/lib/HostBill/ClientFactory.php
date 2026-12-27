<?php

declare(strict_types=1);

namespace HiTechCloud\Reseller\HostBill;

use HiTechCloud\Reseller\ApiClient;
use HiTechCloud\Reseller\Credentials;
use HiTechCloud\Reseller\Environment;
use HiTechCloud\Reseller\Redactor;

/**
 * Builds the API client for a HostBill call. Credentials come from, in order:
 *   1. the App connection of the product (Settings → Apps: hostname = api.hitechcloud.vn or
 *      ote.hitechcloud.vn, password = API token) — HostBill stores App passwords encrypted;
 *   2. the core settings (Extras → Plugins → HiTechCloud Reseller), encrypted the same way.
 * Every call is written to hb_hitechcloud_reseller_log with tokens masked (setting log_calls).
 */
final class ClientFactory
{
    public const VERSION = '0.1.1';

    /** @var mixed Guzzle handler injected by tests */
    private static $handler = null;
    /** @var (callable(float): void)|null */
    private static $sleep = null;

    /** @param mixed $handler */
    public static function setTestHandler($handler, ?callable $sleep = null): void
    {
        self::$handler = $handler;
        self::$sleep = $sleep;
    }

    /** @return array<string, mixed> options for a raw SDK client (login flow) */
    public static function sdkOptions(): array
    {
        $options = ['userAgent' => 'hitechcloud-hostbill/' . self::VERSION];
        if (self::$handler !== null) {
            $options['handler'] = self::$handler;
        }
        if (self::$sleep !== null) {
            $options['sleep'] = self::$sleep;
        }

        return $options;
    }

    /**
     * Client for a HostBill App connection (hostname = api.hitechcloud.vn | ote.hitechcloud.vn,
     * password = token). An App without a token falls back to the token stored in the core.
     *
     * @param array<string, mixed> $server HostBill server (App) details
     */
    public static function fromServer(array $server, string $module = 'hitechcloud_reseller'): ApiClient
    {
        return self::fromParams(['serverpassword' => $server['password'] ?? '', 'serverhostname' => $server['host'] ?? $server['hostname'] ?? $server['ip'] ?? ''], $module);
    }

    /**
     * Same, from the normalised service parameters built by the Hosting modules
     * (serverpassword / serverhostname).
     *
     * @param array<string, mixed> $params
     */
    public static function fromParams(array $params, string $module = 'hitechcloud_reseller'): ApiClient
    {
        $token = trim((string) ($params['serverpassword'] ?? ''));
        if ($token !== '') {
            $host = (string) ($params['serverhostname'] ?? '');
            $env = $host !== '' ? Environment::fromString($host) : Settings::environment();

            return self::make(new Credentials($env, $token), $module, false);
        }

        return self::fromSettings($module);
    }

    public static function fromSettings(string $module = 'hitechcloud_reseller'): ApiClient
    {
        return self::make(Settings::credentials(), $module, true);
    }

    public static function fromCredentials(Credentials $credentials, string $module = 'hitechcloud_reseller'): ApiClient
    {
        return self::make($credentials, $module, false);
    }

    private static function make(Credentials $credentials, string $module, bool $persist): ApiClient
    {
        $secrets = Redactor::secretValues($credentials);
        $logger = static function (string $action, array $request, $response) use ($module, $secrets): void {
            if (Settings::bool('log_calls')) {
                Log::write($module, $action, $request, $response, $secrets);
            }
        };
        $onTokens = $persist ? static function (string $token, ?string $refresh): void {
            Settings::set('api_token', $token);
            if ($refresh !== null) {
                Settings::set('refresh_token', $refresh);
            }
        } : null;
        return new ApiClient($credentials, self::sdkOptions(), $logger, $onTokens);
    }
}
