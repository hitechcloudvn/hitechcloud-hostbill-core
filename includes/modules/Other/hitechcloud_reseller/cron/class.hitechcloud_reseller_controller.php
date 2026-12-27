<?php

if (!defined('MAINDIR')) {
    die('Access denied');
}

class hitechcloud_reseller_controller extends HBController
{
    /** @var hitechcloud_reseller|null */
    public $module = null;

    /**
     * Every cron run; the sync itself is throttled by the "sync every N minutes" setting.
     *
     * @param array<string, mixed> $params
     * @return int
     */
    public function call_EveryRun($params = array())
    {
        if (!$this->module) {
            return 0;
        }
        try {
            $r = $this->module->cronTick();
            if ($r['checked'] > 0 || $r['errors'] !== []) {
                echo 'hitechcloud_reseller: ' . json_encode(['checked' => $r['checked'], 'changed' => $r['changed'], 'warnings' => count($r['warnings']), 'errors' => count($r['errors'])]) . "\n";
            }

            return (int) $r['checked'];
        } catch (\Throwable $e) {
            echo 'hitechcloud_reseller: ' . $e->getMessage() . "\n";

            return 0;
        }
    }
}
