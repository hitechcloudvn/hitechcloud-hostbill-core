<?php

declare(strict_types=1);

namespace HiTechCloud\Reseller\HostBill;

use HiTechCloud\Reseller\ApiClient;
use HiTechCloud\Reseller\BillingCycle;
use HiTechCloud\Reseller\Catalog;
use HiTechCloud\Reseller\Pricing;

/**
 * Upstream catalogue → HostBill products, sell price = cost × exchange rate × (1 + markup %)
 * + fixed, rounded up.
 *  - New products are created HIDDEN (visible = 0, auto-setup after payment) in the chosen
 *    category, with the hitechcloud_* module attached and its "Upstream product ID" option set,
 *    so the reseller reviews them before selling. HostBill has no local API for creating
 *    products, so the three rows HostBill itself writes are inserted: hb_products, hb_common
 *    (rel = Product, paytype = Regular) and hb_products_modules.
 *  - Existing products (same module, same upstream product ID) only get new prices.
 *  - Cycles HostBill has (h d w m q s a b t p4 p5) are all filled; others are ignored.
 */
final class ProductImporter
{
    public const CYCLES = ['h', 'd', 'w', 'm', 'q', 's', 'a', 'b', 't', 'p4', 'p5'];

    private ApiClient $api;
    private Pricing $pricing;
    private float $rate;

    /** Prices are written in the HostBill main currency (hb_common has no currency column). */
    public function __construct(ApiClient $api, Pricing $pricing, float $exchangeRate = 1.0)
    {
        $this->api = $api;
        $this->pricing = $pricing;
        $this->rate = $exchangeRate > 0 ? $exchangeRate : 1.0;
    }

    /**
     * @param list<int> $productIds upstream product IDs
     * @return array{created: list<string>, updated: list<string>, skipped: list<string>}
     */
    public function import(array $productIds, int $categoryId, string $module): array
    {
        $result = ['created' => [], 'updated' => [], 'skipped' => []];
        $moduleId = self::moduleId($module);
        if ($moduleId === null) {
            $result['skipped'][] = 'module ' . $module . ' is not activated in Settings → Modules';

            return $result;
        }
        $want = array_flip($productIds);
        $existing = self::mapped($moduleId);
        foreach ((new Catalog($this->api))->allProducts() as $p) {
            if (!isset($want[$p['id']])) {
                continue;
            }
            unset($want[$p['id']]);
            $prices = $this->prices($p['prices']);
            if (isset($existing[$p['id']])) {
                foreach ($existing[$p['id']] as $local) {
                    $this->writePricing($local, $prices);
                }
                $result['updated'][] = $p['name'] . ' (#' . $p['id'] . ')';
                continue;
            }
            $local = $this->create($p, $categoryId, $moduleId, $prices);
            $result['created'][] = $p['name'] . ' (#' . $p['id'] . ' → HostBill #' . $local . ', hidden)';
        }
        foreach (array_keys($want) as $missing) {
            $result['skipped'][] = 'upstream product #' . $missing . ' not found in the catalogue';
        }

        return $result;
    }

    /** Re-price every product of every hitechcloud_* module. @return int products updated */
    public function refreshPrices(): int
    {
        $local = [];
        foreach (Db::all("SELECT id FROM hb_modules_configuration WHERE SUBSTR(module, 1, 12) = 'hitechcloud_' AND type = 'Hosting'") as $m) {
            foreach (self::mapped((int) $m['id']) as $upstream => $ids) {
                $local[$upstream] = array_merge($local[$upstream] ?? [], $ids);
            }
        }
        if ($local === []) {
            return 0;
        }
        $n = 0;
        foreach ((new Catalog($this->api))->allProducts() as $p) {
            foreach ($local[$p['id']] ?? [] as $pid) {
                $this->writePricing($pid, $this->prices($p['prices']));
                $n++;
            }
        }

        return $n;
    }

    /**
     * @param array<string, array{price: float, setup: float}> $prices
     * @return array<string, array{price: float, setup: float}> sell prices by HostBill cycle
     */
    public function prices(array $prices): array
    {
        $out = [];
        foreach ($prices as $code => $p) {
            if (in_array($code, self::CYCLES, true)) {
                $out[$code] = ['price' => $this->pricing->sell($p['price'] * $this->rate), 'setup' => $this->pricing->sell($p['setup'] * $this->rate)];
            }
        }

        return $out;
    }

    public static function moduleId(string $module): ?int
    {
        $row = Db::one("SELECT id FROM hb_modules_configuration WHERE module = ? AND type = 'Hosting'", [$module]);

        return $row === null ? null : (int) $row['id'];
    }

    /** @return array<int, list<int>> upstream product ID → HostBill product IDs */
    public static function mapped(int $moduleId): array
    {
        $out = [];
        foreach (Db::all('SELECT product_id, options FROM hb_products_modules WHERE module = ?', [$moduleId]) as $row) {
            $opts = @unserialize((string) $row['options'], ['allowed_classes' => false]);
            $up = is_array($opts) ? (int) ($opts['product_id'] ?? 0) : 0;
            if ($up > 0) {
                $out[$up][] = (int) $row['product_id'];
            }
        }

        return $out;
    }

    /**
     * @param array{id: int, name: string, description: string} $p
     * @param array<string, array{price: float, setup: float}> $prices
     */
    private function create(array $p, int $categoryId, int $moduleId, array $prices): int
    {
        Db::exec('INSERT INTO hb_products (category_id, type, name, description, visible, autosetup, subdomain, upgrades) VALUES (?, 5, ?, ?, 0, 2, \'\', \'\')',
            [$categoryId, $p['name'], strip_tags(str_replace(['<br>', '<br/>', '<br />'], "\n", $p['description']))]);
        $pid = (int) Db::pdo()->lastInsertId();
        Db::exec("INSERT INTO hb_common (id, rel, paytype) VALUES (?, 'Product', 'Regular')", [$pid]);
        $this->writePricing($pid, $prices);
        $options = ['product_id' => (string) $p['id'], 'cycle' => 'auto', 'on_suspend' => 'local', 'on_terminate' => 'end', 'auto_pay' => '1', 'client_actions' => '1', 'option_map' => ''];
        Db::exec('INSERT INTO hb_products_modules (product_id, module, main, server, options) VALUES (?, ?, 1, \'\', ?)', [$pid, $moduleId, serialize($options)]);

        return $pid;
    }

    /** @param array<string, array{price: float, setup: float}> $prices */
    private function writePricing(int $productId, array $prices): void
    {
        $set = [];
        $args = [];
        foreach (self::CYCLES as $c) {
            $on = isset($prices[$c]);
            $set[] = $c . ' = ?';
            $args[] = $on ? $prices[$c]['price'] : 0;
            $set[] = $c . '_setup = ?';
            $args[] = $on ? $prices[$c]['setup'] : 0;
            $set[] = $c . '_enabled = ?';
            $args[] = $on ? 1 : 0;
        }
        $args[] = $productId;
        Db::exec('UPDATE hb_common SET paytype = \'Regular\', ' . implode(', ', $set) . " WHERE id = ? AND rel = 'Product'", $args);
    }
}
