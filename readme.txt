=== Cartward – Order Limits for WooCommerce ===
Contributors: hunaindanish
Tags: woocommerce, minimum order, maximum order, order limit, quantity
Requires at least: 5.8
Tested up to: 7.2
Requires PHP: 7.2
Stable tag: 1.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Set minimum and maximum order subtotals and quantities for your WooCommerce store, with clear notices at the cart and checkout.

== Description ==

Cartward lets you control how much — and how many — customers must buy before they can check out.

Use it to enforce a minimum order value for wholesale, cap quantities on limited stock, or sell only in fixed multiples.

**Free features**

* Minimum order subtotal
* Maximum order subtotal
* Minimum total quantity in the cart
* Maximum total quantity in the cart
* Quantity step (sell in multiples, e.g. 6, 12, 18)
* Fully customizable notices with placeholders ({min}, {max}, {total}, {qty})
* Rules are enforced at both the cart and the checkout
* Works with simple and variable products
* Compatible with High-Performance Order Storage (HPOS)

**Planned Pro add-on (not available yet)**

Everything listed above is free and complete. A separate add-on is planned with:

* Minimum, maximum and step per product
* Minimum and maximum quantity per category
* Limits per user role (e.g. wholesale customers) and for guests
* Leave sale items out of the cart limits

== Installation ==

1. Upload the plugin files to the `/wp-content/plugins/cartward-order-limits-for-woocommerce` directory, or install it through the WordPress plugins screen.
2. Activate the plugin through the 'Plugins' screen in WordPress.
3. Go to WooCommerce > Settings > Order Limits to set your rules.

== Frequently Asked Questions ==

= Does this require WooCommerce? =

Yes. The plugin shows a notice and stays inactive until WooCommerce is installed and active.

= Which total does the minimum/maximum use? =

The cart subtotal — the value of the products, before discounts, shipping and fees. It includes tax if your store displays cart prices with tax.

= Can I set different limits for different products? =

Not in this plugin: it applies one set of rules to the whole cart. Per-product and per-category rules are planned for a separate add-on.

== Changelog ==

= 1.0.1 =
* The quantity step is now enforced at the cart and checkout, not only in the quantity box.
* The maximum quantity no longer overrides a product's stock limit.
* Shop page buttons add the smallest allowed quantity.
* The subtotal includes tax when the store displays prices with tax.
* Added developer filters so add-ons can extend the limits.

= 1.0.0 =
* Initial release.

== Upgrade Notice ==

= 1.0.1 =
Enforces the quantity step at checkout and respects stock limits.

= 1.0.0 =
Initial release.
