<?php
/**
 * Plugin Name: LINE Pay Gateway for WooCommerce
 * Description: WooCommerce LINE Pay Online API v3 金流整合外掛。
 * Version: 1.1.2
 * Author: Solemen
 * Requires Plugins: woocommerce
 * Text Domain: linepay-woocommerce
 */

if (!defined('ABSPATH')) {
	exit;
}

define('WC_LINEPAY_PLUGIN_VERSION', '1.1.2');
define('WC_LINEPAY_PLUGIN_PATH', plugin_dir_path(__FILE__));
define('WC_LINEPAY_PLUGIN_URL', plugin_dir_url(__FILE__));

require_once WC_LINEPAY_PLUGIN_PATH . 'includes/class-linepay-api.php';

/**
 * Initialize plugin only after plugins are loaded.
 */
function wc_linepay_init_gateway() {
	if (!class_exists('WC_Payment_Gateway')) {
		return;
	}

	require_once WC_LINEPAY_PLUGIN_PATH . 'includes/class-wc-gateway-linepay.php';
	add_filter('woocommerce_payment_gateways', 'wc_linepay_register_gateway');
}
add_action('plugins_loaded', 'wc_linepay_init_gateway', 20);

/**
 * Register gateway after WooCommerce is loaded.
 */
function wc_linepay_register_gateway($methods) {
	$methods[] = 'WC_Gateway_LinePay';
	return $methods;
}

/**
 * Show notice when WooCommerce is missing.
 */
function wc_linepay_missing_wc_notice() {
	if (class_exists('WooCommerce')) {
		return;
	}
	echo '<div class="notice notice-error"><p>LINE Pay Gateway 需要先安裝並啟用 WooCommerce。</p></div>';
}
add_action('admin_notices', 'wc_linepay_missing_wc_notice');
