# HiTechCloud Reseller core for HostBill

[Tiếng Việt](README.vi.md)

HostBill plugin `hitechcloud_reseller` (Other module). It is the shared base of every HiTechCloud
reseller module for HostBill: it holds your HiTechCloud credentials, talks to the public **User
API** of my.hitechcloud.vn through the official PHP SDK
([hitechcloud-sdk](https://github.com/hitechcloudvn/hitechcloud-sdk)), imports products with your
markup and keeps HostBill in step with the upstream services from the HostBill cron.

## Features

| Area | What it does |
|---|---|
| Environment | Production `https://api.hitechcloud.vn/api` or the OTE sandbox `https://ote.hitechcloud.vn/api` (writes simulated, nothing billed) |
| Credentials | Personal access token, or e-mail + password with 2FA that the plugin exchanges for a token. Stored encrypted with HostBill `Utilities::encrypt()` in `hb_hitechcloud_reseller_settings` |
| Product import | Reads the upstream catalogue and creates **hidden** HostBill products in the category you choose, bound to the HiTechCloud Hosting module, with recurring prices = cost × exchange rate × (1 + markup %) + fixed markup, rounded |
| Cron sync | Every HostBill cron run, throttled to "sync every N minutes": upstream status (report only by default), next due date (optional), mirror upstream cancellation (optional), price refresh (optional) |
| Log | Own API log (Extras → HiTechCloud Reseller → Log) with tokens and passwords masked, kept to the last 5000 calls |
| Status map | Upstream `Active / Pending / Suspended / Terminated / Cancelled / Fraud` → HostBill account status |

## Requirements

1. HostBill on PHP 8.1 to 8.4 with `curl`, `json`, `mbstring`, `pdo_mysql`.
2. A HiTechCloud customer account with credit and a personal access token (my.hitechcloud.vn →
   **API & MCP**). Use the OTE sandbox to test.

## Installation

1. Download `hitechcloud-hostbill-core-<version>.zip` from the
   [releases](https://github.com/hitechcloudvn/hitechcloud-hostbill-core/releases) and unzip it into
   the HostBill root (`includes/modules/Other/hitechcloud_reseller`, SDK in `vendor/`).
2. Settings → Modules → Plugins → activate **HiTechCloud Reseller** (creates its three tables).
3. Extras → HiTechCloud Reseller → **Settings**: environment (start with `ote`), token or the
   **Login** tab, markup, exchange rate.
4. Install the service group modules and activate them in Settings → Modules → Hosting Modules;
   add an App connection for each with hostname `api.hitechcloud.vn` / `ote.hitechcloud.vn` and the
   token as password (empty password = token stored in this plugin).
5. **Import** tab: pick upstream products, a category and the module.

## Known limits of v0.1.0

1. Product import writes the three HostBill product tables directly (`hb_products`,
   `hb_common`, `hb_products_modules`); prices go to the main currency only.
2. Service actions are offered in the client area widget of each module; the admin account page
   shows the upstream link but has no per-action buttons yet.
3. The cron sync uses the token stored in this plugin.

## Development

```
composer install
includes/modules/Other/hitechcloud_reseller/vendor/bin/phpunit
includes/modules/Other/hitechcloud_reseller/vendor/bin/phpstan analyse
```

Tests use HostBill stand-ins (`stubs/hostbill.php`), SQLite and a mocked HTTP handler.

## License

MIT, see [LICENSE](LICENSE).
