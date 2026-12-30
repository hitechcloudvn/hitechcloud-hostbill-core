<p align="center"><img src="images/banner-en.png" alt="HiTechCloud Reseller Core for HostBill"></p>

# HiTechCloud Reseller Core for HostBill: showcase

**English** · [Tiếng Việt](SHOWCASE.vi.md) · [Back to README](../../README.md)

The HostBill plugin behind every HiTechCloud reseller module.

Download: [PowerPoint](hitechcloud-hostbill-core-en.pptx) · [PDF](hitechcloud-hostbill-core-en.pdf)

## Shared work done once

| Before | With this project |
| --- | --- |
| Each Hosting module needs its own API connection code | One HTTP client and one stored token serve all of them |
| Product prices are recalculated in a spreadsheet | Import applies exchange rate, percent and fixed markup |
| Nobody can tell which API call failed | The Log tab keeps the last 5000 calls with secrets masked |

## What the core plugin provides

<img src="images/features-en.png" alt="Encrypted credentials; Product import; Cron sync; API log; Production or OTE; Status map">

## From plugin to products on sale

<img src="images/flow-en.png" alt="Activate → Connect → Import → Cron">

## Where things are

| Part | What it does |
| --- | --- |
| class.hitechcloud_reseller.php | Plugin class in includes/modules/Other/hitechcloud_reseller |
| admin/ + templates/admin/ | Settings, Login, Import and Log pages |
| cron/ | Controller that the HostBill cron runs |
| lib/Common/ | API client, orders, pricing and domain logic shared with WHMCS |
| lib/HostBill/ | Importer, sync, log and base classes for Hosting and Domain modules |

## Set up the core plugin

1. Unzip the release into the HostBill root
2. Activate HiTechCloud Reseller under Plugins
3. Set environment ote, token, markup and rate
4. Install the Hosting modules, then use the Import tab

```bash
unzip hitechcloud-hostbill-core-<version>.zip \
  -d /path/to/hostbill

# Settings > Modules > Plugins
#   activate HiTechCloud Reseller
# Extras > HiTechCloud Reseller > Settings
#   environment: ote, token: hbuat_...
```

## Known limits of v0.1

- **Import writes HostBill tables.** It fills hb_products, hb_common and hb_products_modules directly
- **Main currency only.** Imported prices are written in the main HostBill currency
- **No admin action buttons.** Service actions are in the client widget; the admin page shows only the service link
- **Requirements.** HostBill on PHP 8.1 to 8.4 with curl, json, mbstring and pdo_mysql

## Deck preview

[<img src="images/deck-en.png" alt="Deck preview">](hitechcloud-hostbill-core-en.pdf)
