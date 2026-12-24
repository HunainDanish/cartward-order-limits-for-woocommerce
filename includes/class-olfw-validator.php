<?php
/**
 * Applies the order-limit rules at the cart and checkout, and to quantity inputs.
 *
 * @package OrderLimitsForWooCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Checks the cart against the configured limits and adjusts quantity selectors.
 */
class OLFW_Validator {

	/**
	 * Hook into the cart checks and quantity inputs.
	 */
	public function __construct() {
		add_action( 'woocommerce_check_cart_items', array( $this, 'check_cart' ) );
		add_filter( 'woocommerce_quantity_input_args', array( $this, 'quantity_args' ), 10, 2 );
		add_filter( 'woocommerce_available_variation', array( $this, 'variation_args' ), 10, 3 );
		add_filter( 'woocommerce_loop_add_to_cart_args', array( $this, 'loop_args' ), 10, 2 );
	}

	/**
	 * Validate the cart contents. An error notice here also blocks checkout.
	 */
	public function check_cart() {
		if ( ! WC()->cart || WC()->cart->is_empty() ) {
			return;
		}

		/**
		 * Filter the cart subtotal and item count used for the checks.
		 * Add-ons (e.g. "exclude sale items") can adjust these.
		 */
		$subtotal = (float) apply_filters( 'olfw_cart_subtotal', $this->cart_subtotal() );
		$count    = (int) apply_filters( 'olfw_cart_item_count', (int) WC()->cart->get_cart_contents_count() );

		/**
		 * Filter the thresholds. Add-ons (e.g. per-role limits) can override them.
		 */
		$min_total = (float) apply_filters( 'olfw_min_total', (float) get_option( 'olfw_min_total', 0 ) );
		$max_total = (float) apply_filters( 'olfw_max_total', (float) get_option( 'olfw_max_total', 0 ) );
		$min_qty   = (int) apply_filters( 'olfw_min_qty', (int) get_option( 'olfw_min_qty', 0 ), null );
		$max_qty   = (int) apply_filters( 'olfw_max_qty', (int) get_option( 'olfw_max_qty', 0 ), null );

		if ( $min_total > 0 && $subtotal < $min_total ) {
			$this->notice(
				'olfw_msg_min_total',
				__( 'A minimum order of {min} is required (your subtotal is {total}).', 'cartward-order-limits-for-woocommerce' ),
				array(
					'{min}'   => wc_price( $min_total ),
					'{total}' => wc_price( $subtotal ),
				)
			);
		}

		if ( $max_total > 0 && $subtotal > $max_total ) {
			$this->notice(
				'olfw_msg_max_total',
				__( 'The maximum order allowed is {max} (your subtotal is {total}).', 'cartward-order-limits-for-woocommerce' ),
				array(
					'{max}'   => wc_price( $max_total ),
					'{total}' => wc_price( $subtotal ),
				)
			);
		}

		if ( $min_qty > 0 && $count < $min_qty ) {
			$this->notice(
				'olfw_msg_min_qty',
				__( 'Please add at least {min} items to your cart (you have {qty}).', 'cartward-order-limits-for-woocommerce' ),
				array(
					'{min}' => number_format_i18n( $min_qty ),
					'{qty}' => number_format_i18n( $count ),
				)
			);
		}

		if ( $max_qty > 0 && $count > $max_qty ) {
			$this->notice(
				'olfw_msg_max_qty',
				__( 'You can order at most {max} items (you have {qty}).', 'cartward-order-limits-for-woocommerce' ),
				array(
					'{max}' => number_format_i18n( $max_qty ),
					'{qty}' => number_format_i18n( $count ),
				)
			);
		}

		$this->check_steps();
	}

	/**
	 * Block quantities that are not a multiple of the step. The quantity box alone can be bypassed.
	 */
	private function check_steps() {
		foreach ( WC()->cart->get_cart() as $item ) {
			$product = $item['data'];
			$step    = $this->get_step( $product );

			if ( $step > 1 && ! $product->is_sold_individually() && 0 !== (int) $item['quantity'] % $step ) {
				wc_add_notice(
					sprintf(
						/* translators: 1: product name, 2: quantity step, 3: quantity in cart */
						esc_html__( '"%1$s" is sold in multiples of %2$s (you have %3$s).', 'cartward-order-limits-for-woocommerce' ),
						esc_html( $product->get_name() ),
						esc_html( number_format_i18n( $step ) ),
						esc_html( number_format_i18n( $item['quantity'] ) )
					),
					'error'
				);
			}
		}
	}

	/**
	 * Cart subtotal as the customer sees it: with tax only when the store displays it that way.
	 *
	 * @return float
	 */
	private function cart_subtotal() {
		$subtotal = (float) WC()->cart->get_subtotal();

		if ( WC()->cart->display_prices_including_tax() ) {
			$subtotal += (float) WC()->cart->get_subtotal_tax();
		}

		return round( $subtotal, wc_get_price_decimals() );
	}

	/**
	 * Quantity step for a product.
	 *
	 * @param WC_Product|null $product The product.
	 * @return int
	 */
	private function get_step( $product ) {
		return (int) apply_filters( 'olfw_qty_step', (int) get_option( 'olfw_qty_step', 0 ), $product );
	}

	/**
	 * Build a message from an admin-set template (or the default) and show it as an error.
	 *
	 * @param string $option       Option key holding the custom template.
	 * @param string $default      Default template with placeholders.
	 * @param array  $replacements Placeholder => value map.
	 */
	private function notice( $option, $default, $replacements ) {
		$template = (string) get_option( $option, '' );

		if ( '' === trim( $template ) ) {
			$template = $default;
		}

		$message = strtr( $template, $replacements );

		// Allow the price markup WooCommerce produces, nothing else.
		wc_add_notice( wp_kses_post( $message ), 'error' );
	}

	/**
	 * Work out the quantity bounds for a product without loosening its existing (e.g. stock) limits.
	 *
	 * @param int|float|string $min     Current minimum.
	 * @param int|float|string $max     Current maximum; empty or negative means unlimited.
	 * @param WC_Product|null  $product The product.
	 * @return array min, max ('' for unlimited) and step (0 for default).
	 */
	private function bounds( $min, $max, $product ) {
		$limit  = (int) apply_filters( 'olfw_max_qty', (int) get_option( 'olfw_max_qty', 0 ), $product );
		$bounds = array(
			'min'  => (float) $min,
			'max'  => (float) $max > 0 ? (float) $max : '',
			'step' => $this->get_step( $product ),
		);

		if ( $limit > 0 ) {
			$bounds['max'] = '' === $bounds['max'] ? $limit : min( $bounds['max'], $limit );
		}

		/**
		 * Filter the quantity bounds of a product.
		 *
		 * @param array           $bounds  Keys min, max and step.
		 * @param WC_Product|null $product The product.
		 */
		$bounds = apply_filters( 'olfw_quantity_bounds', $bounds, $product );

		// A minimum of 0 is the cart page letting customers remove an item, so leave it alone.
		if ( $bounds['step'] > 1 && $bounds['min'] > 0 ) {
			$bounds['min'] = ceil( $bounds['min'] / $bounds['step'] ) * $bounds['step'];
		}

		return $bounds;
	}

	/**
	 * Apply the limits to quantity inputs (also used by the cart and checkout blocks).
	 *
	 * @param array           $args    Quantity input args.
	 * @param WC_Product|null $product The product.
	 * @return array
	 */
	public function quantity_args( $args, $product = null ) {
		if ( $product && $product->is_sold_individually() ) {
			return $args;
		}

		$bounds = $this->bounds( $args['min_value'], $args['max_value'], $product );

		$args['min_value'] = $bounds['min'];
		$args['max_value'] = $bounds['max'];

		if ( $bounds['step'] > 1 ) {
			$args['step'] = $bounds['step'];
		}
		if ( $bounds['min'] > 0 ) {
			$args['input_value'] = isset( $args['input_value'] ) ? max( $args['input_value'], $bounds['min'] ) : $bounds['min'];
		}

		return $args;
	}

	/**
	 * Apply the limits to variation data, which replaces the input's bounds once options are chosen.
	 *
	 * @param array                $data      Variation data.
	 * @param WC_Product_Variable  $product   Parent product.
	 * @param WC_Product_Variation $variation The variation.
	 * @return array
	 */
	public function variation_args( $data, $product, $variation ) {
		if ( $variation->is_sold_individually() ) {
			return $data;
		}

		$bounds          = $this->bounds( $data['min_qty'], $data['max_qty'], $variation );
		$data['min_qty'] = $bounds['min'];
		$data['max_qty'] = $bounds['max'];

		return $data;
	}

	/**
	 * Make the shop page's "Add to cart" button add the smallest allowed quantity.
	 *
	 * @param array      $args    Button args.
	 * @param WC_Product $product The product.
	 * @return array
	 */
	public function loop_args( $args, $product ) {
		if ( ! $product->is_sold_individually() && $product->is_type( 'simple' ) ) {
			$bounds           = $this->bounds( $args['quantity'], '', $product );
			$args['quantity'] = $bounds['min'];
		}

		return $args;
	}
}
