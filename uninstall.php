<?php
/**
 * Removes the plugin's stored options on uninstall.
 *
 * @package OrderLimitsForWooCommerce
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$olfw_options = array(
	'olfw_min_total',
	'olfw_max_total',
	'olfw_min_qty',
	'olfw_max_qty',
	'olfw_qty_step',
	'olfw_msg_min_total',
	'olfw_msg_max_total',
	'olfw_msg_min_qty',
	'olfw_msg_max_qty',
);

foreach ( $olfw_options as $olfw_option ) {
	delete_option( $olfw_option );
}
