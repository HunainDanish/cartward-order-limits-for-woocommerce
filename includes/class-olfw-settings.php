<?php
/**
 * Settings tab under WooCommerce > Settings > Order Limits.
 *
 * @package OrderLimitsForWooCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers and renders the plugin's settings using the WooCommerce settings API.
 */
class OLFW_Settings {

	/**
	 * Hook into WooCommerce's settings screen.
	 */
	public function __construct() {
		add_filter( 'woocommerce_settings_tabs_array', array( $this, 'add_tab' ), 50 );
		add_action( 'woocommerce_settings_tabs_olfw', array( $this, 'render_fields' ) );
		add_action( 'woocommerce_update_options_olfw', array( $this, 'save' ) );
	}

	/**
	 * Add the "Order Limits" tab.
	 *
	 * @param array $tabs Existing settings tabs.
	 * @return array
	 */
	public function add_tab( $tabs ) {
		$tabs['olfw'] = __( 'Order Limits', 'cartward-order-limits-for-woocommerce' );
		return $tabs;
	}

	/**
	 * The full field definition, used for both rendering and saving.
	 *
	 * @return array
	 */
	public function get_fields() {
		$fields = array(
			array(
				'title' => __( 'Order value limits', 'cartward-order-limits-for-woocommerce' ),
				'type'  => 'title',
				'desc'  => __( 'Limits based on the cart subtotal (the value of the products, before shipping). Set a value to 0 to switch a rule off.', 'cartward-order-limits-for-woocommerce' ),
				'id'    => 'olfw_section_value',
			),
			array(
				'title'             => __( 'Minimum order subtotal', 'cartward-order-limits-for-woocommerce' ),
				'id'                => 'olfw_min_total',
				'type'              => 'number',
				'default'           => '0',
				'custom_attributes' => array(
					'min'  => '0',
					'step' => '0.01',
				),
			),
			array(
				'title'             => __( 'Maximum order subtotal', 'cartward-order-limits-for-woocommerce' ),
				'id'                => 'olfw_max_total',
				'type'              => 'number',
				'default'           => '0',
				'custom_attributes' => array(
					'min'  => '0',
					'step' => '0.01',
				),
			),
			array(
				'type' => 'sectionend',
				'id'   => 'olfw_section_value',
			),

			array(
				'title' => __( 'Quantity limits', 'cartward-order-limits-for-woocommerce' ),
				'type'  => 'title',
				'desc'  => __( 'Limits based on the total number of items in the cart. Set a value to 0 to switch a rule off.', 'cartward-order-limits-for-woocommerce' ),
				'id'    => 'olfw_section_qty',
			),
			array(
				'title'             => __( 'Minimum total quantity', 'cartward-order-limits-for-woocommerce' ),
				'id'                => 'olfw_min_qty',
				'type'              => 'number',
				'default'           => '0',
				'custom_attributes' => array(
					'min'  => '0',
					'step' => '1',
				),
			),
			array(
				'title'             => __( 'Maximum total quantity', 'cartward-order-limits-for-woocommerce' ),
				'id'                => 'olfw_max_qty',
				'type'              => 'number',
				'default'           => '0',
				'custom_attributes' => array(
					'min'  => '0',
					'step' => '1',
				),
			),
			array(
				'title'             => __( 'Quantity step', 'cartward-order-limits-for-woocommerce' ),
				'desc'              => __( 'Force quantities to move in steps (e.g. 6 means customers can buy 6, 12, 18...). Leave 0 for the default of 1.', 'cartward-order-limits-for-woocommerce' ),
				'id'                => 'olfw_qty_step',
				'type'              => 'number',
				'default'           => '0',
				'desc_tip'          => true,
				'custom_attributes' => array(
					'min'  => '0',
					'step' => '1',
				),
			),
			array(
				'type' => 'sectionend',
				'id'   => 'olfw_section_qty',
			),

			array(
				'title' => __( 'Messages', 'cartward-order-limits-for-woocommerce' ),
				'type'  => 'title',
				'desc'  => __( 'Shown to the customer when a rule is not met. Placeholders: {min}, {max}, {total}, {qty}. Leave blank to use the default wording.', 'cartward-order-limits-for-woocommerce' ),
				'id'    => 'olfw_section_msg',
			),
			array(
				'title'       => __( 'Below minimum subtotal', 'cartward-order-limits-for-woocommerce' ),
				'id'          => 'olfw_msg_min_total',
				'type'        => 'textarea',
				'css'         => 'width:100%; height:60px;',
				'placeholder' => __( 'A minimum order of {min} is required (your subtotal is {total}).', 'cartward-order-limits-for-woocommerce' ),
			),
			array(
				'title'       => __( 'Above maximum subtotal', 'cartward-order-limits-for-woocommerce' ),
				'id'          => 'olfw_msg_max_total',
				'type'        => 'textarea',
				'css'         => 'width:100%; height:60px;',
				'placeholder' => __( 'The maximum order allowed is {max} (your subtotal is {total}).', 'cartward-order-limits-for-woocommerce' ),
			),
			array(
				'title'       => __( 'Below minimum quantity', 'cartward-order-limits-for-woocommerce' ),
				'id'          => 'olfw_msg_min_qty',
				'type'        => 'textarea',
				'css'         => 'width:100%; height:60px;',
				'placeholder' => __( 'Please add at least {min} items to your cart (you have {qty}).', 'cartward-order-limits-for-woocommerce' ),
			),
			array(
				'title'       => __( 'Above maximum quantity', 'cartward-order-limits-for-woocommerce' ),
				'id'          => 'olfw_msg_max_qty',
				'type'        => 'textarea',
				'css'         => 'width:100%; height:60px;',
				'placeholder' => __( 'You can order at most {max} items (you have {qty}).', 'cartward-order-limits-for-woocommerce' ),
			),
			array(
				'type' => 'sectionend',
				'id'   => 'olfw_section_msg',
			),
		);

		/**
		 * Filter the plugin's settings fields.
		 *
		 * @param array $fields The settings field definitions.
		 */
		return apply_filters( 'olfw_settings_fields', $fields );
	}

	/**
	 * Render the fields.
	 */
	public function render_fields() {
		woocommerce_admin_fields( $this->get_fields() );
	}

	/**
	 * Save the fields. WooCommerce handles the nonce and capability checks for this screen.
	 */
	public function save() {
		woocommerce_update_options( $this->get_fields() );
	}
}
