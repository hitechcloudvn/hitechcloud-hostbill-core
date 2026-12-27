<?php

if (!defined('MAINDIR')) {
    die('Access denied');
}

#[\AllowDynamicProperties]
class hitechcloud_reseller_controller extends HBController
{
    /** @var hitechcloud_reseller|null */
    public $module = null;

    /** @var mixed */
    public $template = null;

    /**
     * @param array<string, mixed> $params
     * @return bool
     */
    public function beforeCall($params)
    {
        $this->template->pageTitle = 'HiTechCloud Reseller';
        $this->template->module_template_dir = APPDIR_MODULES . 'Other' . DS . 'hitechcloud_reseller' . DS . 'templates' . DS . 'admin';
        $this->template->showtpl = 'default';

        return true;
    }

    /**
     * @param array<string, mixed> $params
     * @return void
     */
    public function _default($params)
    {
        $base = '?cmd=hitechcloud_reseller';
        $page = new \HiTechCloud\Reseller\HostBill\AdminPage($base, !empty($params['token_valid']));
        $this->template->assign('hc_html', $page->render());
    }
}
