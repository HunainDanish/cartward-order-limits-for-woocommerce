<?php
/**
 * Plugin Name:          Cartward – Order Limits for WooCommerce
 * Description:          Set minimum and maximum order subtotals and quantities for your WooCommerce store, with clear, customizable notices at the cart and checkout.
 * Version:              1.0.1
 * Requires at least:    5.8
 * Requires PHP:         7.2
 * Requires Plugins:     woocommerce
 * Author:               Hunain Danish
 * License:              GPLv2 or later
 * License URI:          https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:          cartward-order-limits-for-woocommerce
 * WC requires at least: 6.0
 * WC tested up to:      11.4
 *
 * @package OrderLimitsForWooCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'OLFW_VERSION', '1.0.1' );
define( 'OLFW_FILE', __FILE__ );
define( 'OLFW_PATH', plugin_dir_path( __FILE__ ) );
define( 'OLFW_URL', plugin_dir_url( __FILE__ ) );

/**
 * Declare compatibility with WooCommerce High-Performance Order Storage.
 */
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', OLFW_FILE, true );
		}
	}
);

/**
 * Boot the plugin once all plugins are loaded, so we can check for WooCommerce.
 */
add_action( 'plugins_loaded', 'olfw_init' );

/**
 * Initialise the plugin.
 */
function olfw_init() {

	if ( ! class_exists( 'WooCommerce' ) ) {
		add_action( 'admin_notices', 'olfw_missing_wc_notice' );
		return;
	}

	require_once OLFW_PATH . 'includes/class-olfw-settings.php';
	require_once OLFW_PATH . 'includes/class-olfw-validator.php';

	new OLFW_Settings();
	new OLFW_Validator();
}

/**
 * Admin notice shown when WooCommerce is not active.
 */
function olfw_missing_wc_notice() {
	echo '<div class="notice notice-error"><p>';
	echo esc_html__( 'Cartward – Order Limits for WooCommerce requires WooCommerce to be installed and active.', 'cartward-order-limits-for-woocommerce' );
	echo '</p></div>';
}

/**
 * Add a Settings link on the Plugins screen.
 */
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'olfw_settings_link' );

/**
 * @param array $links Existing action links.
 * @return array
 */
function olfw_settings_link( $links ) {
	$url  = admin_url( 'admin.php?page=wc-settings&tab=olfw' );
	$link = '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'cartward-order-limits-for-woocommerce' ) . '</a>';
	array_unshift( $links, $link );
	return $links;
}
