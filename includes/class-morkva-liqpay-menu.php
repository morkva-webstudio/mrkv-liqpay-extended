<?php
if ( ! defined( 'ABSPATH' ) ) exit;
class MorkvaLiqpayMenu
{
    public $slug = 'admin.php?page=wc-settings&tab=checkout&section=morkva-liqpay';

    public function register_admin_menu()
    {
        add_menu_page(__('morkva LiqPay', 'mrkv-liqpay-extended'), __('morkva LiqPay', 'mrkv-liqpay-extended'), 'manage_options', $this->slug, false, plugin_dir_url(__DIR__) . 'img/morkva-icon-20x20.svg', 26);
    }
}