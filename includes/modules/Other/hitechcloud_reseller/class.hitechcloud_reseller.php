<?php

/**
 * HiTechCloud Reseller — HostBill plugin (core). Holds the shared API client, encrypted token,
 * API log, product import and the status / due date / price sync used by the hitechcloud_*
 * Hosting modules and the hitechcloud_domains Domain module.
 */

if (!defined('MAINDIR')) {
    die('Access denied');
}

require_once __DIR__ . '/bootstrap.php';

#[\AllowDynamicProperties]
class hitechcloud_reseller extends OtherModule
{
    protected $version = '0.1.1';

    protected $modname = 'HiTechCloud Reseller';

    protected $description = 'Resell my.hitechcloud.vn services and domains through the HiTechCloud User API (production or OTE sandbox): encrypted API token, product and price import with markup, status / due date / price sync, API log.';

    protected $info = [
        self::INFO_HAVEADMIN => true,
        self::INFO_HAVEUSER => false,
        self::INFO_HAVETPL => true,
        self::INFO_HAVECRON => true,
        self::INFO_ISOBSERVER => false,
        self::INFO_EXTRAS_MENU => true,
    ];

    /** @return bool */
    public function install()
    {
        try {
            \HiTechCloud\Reseller\HostBill\Db::install();
        } catch (\Throwable $e) {
            $this->addError('hitechcloud_reseller: could not create tables — ' . $e->getMessage());

            return false;
        }

        return true;
    }

    /**
     * @param string $old
     * @return bool
     */
    public function upgrade($old)
    {
        return $this->install();
    }

    /**
     * Tables are kept on uninstall: removing them would orphan upstream services.
     *
     * @return bool
     */
    public function uninstall()
    {
        return true;
    }

    /** @return array{checked: int, changed: int, warnings: list<string>, errors: list<string>, prices: int} */
    public function cronTick()
    {
        return \HiTechCloud\Reseller\HostBill\Sync::run(false);
    }
}
