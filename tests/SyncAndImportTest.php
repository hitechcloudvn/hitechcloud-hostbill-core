<?php

declare(strict_types=1);

namespace HiTechCloud\Reseller\Tests;

use HiTechCloud\Reseller\HostBill\ClientFactory;
use HiTechCloud\Reseller\HostBill\Db;
use HiTechCloud\Reseller\HostBill\Links;
use HiTechCloud\Reseller\HostBill\Log;
use HiTechCloud\Reseller\HostBill\ProductImporter;
use HiTechCloud\Reseller\HostBill\Settings;
use HiTechCloud\Reseller\HostBill\Sync;
use HiTechCloud\Reseller\Pricing;
use HiTechCloud\Reseller\Tests\Support\HostBillDb;
use HiTechCloud\Reseller\Tests\Support\MockApi;
use PHPUnit\Framework\TestCase;

final class SyncAndImportTest extends TestCase
{
    private MockApi $api;

    protected function setUp(): void
    {
        HostBillDb::reset();
        Settings::forget();
        Settings::set('api_token', 'hbuat_testtokentesttoken');
        $this->api = new MockApi();
        ClientFactory::setTestHandler($this->api->handler(), static function (): void {
        });
        Db::exec("INSERT INTO hb_modules_configuration (id, module, type) VALUES (77, 'hitechcloud_storage', 'Hosting')");
    }

    protected function tearDown(): void
    {
        ClientFactory::setTestHandler(null);
    }

    public function testImportCreatesHiddenProductWithModuleAndMarkup(): void
    {
        $this->api->on('GET /category', ['categories' => [['id' => 1, 'name' => 'Cloud', 'subcategories' => [['id' => 5, 'name' => 'Storage']]]]])
            ->on('GET /category/1/product', ['products' => []])
            ->on('GET /category/5/product', ['products' => [['id' => 4489, 'name' => 'Object Storage 50GB', 'description' => 'S3', 'periods' => [
                ['title' => 'Monthly', 'value' => 'm', 'price' => '100000', 'setup' => '0'],
                ['title' => 'Annually', 'value' => 'a', 'price' => '1000000', 'setup' => '0'],
            ]]]]);
        $importer = new ProductImporter(ClientFactory::fromSettings(), new Pricing(20, 0, 1000), 1.0);
        $r = $importer->import([4489], 9, 'hitechcloud_storage');
        self::assertCount(1, $r['created'], implode('; ', $r['skipped']));
        $p = Db::one('SELECT * FROM hb_products');
        self::assertSame(0, (int) $p['visible']);
        self::assertSame(9, (int) $p['category_id']);
        $c = Db::one("SELECT * FROM hb_common WHERE id = ? AND rel = 'Product'", [$p['id']]);
        self::assertSame('Regular', $c['paytype']);
        self::assertSame(120000.0, (float) $c['m']);
        self::assertSame(1, (int) $c['m_enabled']);
        self::assertSame(1200000.0, (float) $c['a']);
        self::assertSame(0, (int) $c['q_enabled']);
        $pm = Db::one('SELECT * FROM hb_products_modules WHERE product_id = ?', [$p['id']]);
        self::assertSame(77, (int) $pm['module']);
        self::assertSame('4489', unserialize($pm['options'])['product_id']);

        $again = $importer->import([4489], 9, 'hitechcloud_storage');
        self::assertCount(1, $again['updated']);
        self::assertSame(1, (int) Db::one('SELECT COUNT(*) n FROM hb_products')['n']);
        self::assertSame(1, $importer->refreshPrices());
    }

    public function testImportNeedsActivatedModule(): void
    {
        $r = (new ProductImporter(ClientFactory::fromSettings(), new Pricing(), 1.0))->import([1], 1, 'hitechcloud_gpu');
        self::assertStringContainsString('not activated', $r['skipped'][0]);
    }

    public function testSyncRecordsStatusWarnsAndMirrorsWhenEnabled(): void
    {
        Db::exec("INSERT INTO hb_accounts (id, client_id, product_id, status, next_due) VALUES (501, 7, 1, 'Active', '2027-06-01')");
        Links::save(Links::SERVICE, 501, 'ote', ['remote_id' => 700000001]);
        $this->api->on('GET /service/700000001', ['service' => ['id' => 700000001, 'status' => 'Active', 'next_due' => '2027-01-15']]);
        $r = Sync::run(true);
        self::assertSame(1, $r['checked']);
        self::assertNotEmpty($r['warnings']);
        self::assertSame('2027-06-01', Db::one('SELECT next_due FROM hb_accounts WHERE id = 501')['next_due'], 'not changed unless enabled');
        self::assertSame([], Sync::run(false)['warnings'], 'throttled');

        Settings::set('sync_next_due', '1');
        Settings::set('mirror_cancelled', '1');
        $this->api->on('GET /service/700000001', ['service' => ['id' => 700000001, 'status' => 'Terminated', 'next_due' => '2027-01-15']]);
        Sync::run(true);
        $acc = Db::one('SELECT * FROM hb_accounts WHERE id = 501');
        self::assertSame('2027-01-15', $acc['next_due']);
        self::assertSame('Cancelled', $acc['status']);
        self::assertNotEmpty(Log::recent());
        self::assertStringNotContainsString('testtokentesttoken', (string) json_encode(Log::recent()));
    }
}
