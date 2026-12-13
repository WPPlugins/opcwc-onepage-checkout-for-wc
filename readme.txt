=== OPCWC OnePage Checkout For WC ===
Contributors: mdshimolhasanboni
Donate link: https://donate-orpin.vercel.app/
Tags: woocommerce, one page checkout, fast checkout, direct checkout, skip cart
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 7.4
WC requires at least: 7.0
WC tested up to: 9.5
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Transform your WooCommerce store into a high-converting One-Page Checkout experience. Skip the cart, and embed checkout anywhere.

== Description ==

**OPCWC OnePage Checkout For WC** reduces cart abandonment by allowing customers to complete their purchase on a single, distraction-free page.

= Key Features =

* **Skip Cart (Direct Checkout):** Automatically redirect customers directly to the checkout page after clicking "Order Now" / "Add to Cart".
* **Checkout Field Optimizer:** Easily hide unnecessary fields like Company Name, Address Line 2, Order Notes, or the Coupon banner to speed up form completion.
* **Two-Column & Single-Column Funnel Layouts:** Choose between a modern two-column layout with a sticky order summary or a focused single-column funnel layout.
* **Single Product Page Embedded Checkout:** Display the checkout form directly below the product description for instant landing-page conversions.
* **Shortcode Builder (`[swift_onepage_checkout]`):** Turn any WordPress page into a custom landing page with live AJAX product switching and instant checkout.
* **HPOS Compatible:** Fully compatible with WooCommerce High-Performance Order Storage (Custom Order Tables).

= Shortcode Usage =

`[swift_onepage_checkout product_ids="12,34" layout="two-column"]`

= Developer & Support =

* Developer: Md.Shimol Hasan Boni (Bangladesh)
* Email: vipergadget20@gmail.com
* Facebook: https://facebook.com/ViperGadget
* TikTok: https://tiktok.com/@ViperGadget
* Donate: https://donate-orpin.vercel.app/

== Installation ==

1. Upload the `swift-onepage-checkout` folder to the `/wp-content/plugins/` directory, or install the plugin through the WordPress plugins screen directly.
2. Activate the plugin through the 'Plugins' screen in WordPress.
3. Ensure WooCommerce is installed and active.
4. Go to **WooCommerce > One-Page Checkout** to configure your fast checkout settings.

== Frequently Asked Questions ==

= How do I set up Direct Checkout (Skip Cart Page)? =
Go to WooCommerce > One-Page Checkout, enable "Skip Cart Page (Direct Checkout)", set your button text, and save settings.

= How do I embed checkout on Single Product pages? =
Enable "Embed Checkout on Product Pages" in the plugin settings and save changes.

= How do I create a custom Landing Page with multiple products? =
Use the shortcode `[swift_onepage_checkout product_ids="101,102" layout="two-column"]` on any page, replacing 101,102 with your WooCommerce Product IDs.

= Does this plugin work with any WooCommerce payment gateway? =
Yes! Because it uses WooCommerce's native checkout hooks and AJAX fragment updates, it works seamlessly with Stripe, PayPal, Cash on Delivery (COD), and local payment gateways.

= Is it compatible with WooCommerce HPOS? =
Yes, OPCWC OnePage Checkout For WC explicitly declares compatibility with WooCommerce High-Performance Order Storage (HPOS).


== Changelog ==

= 1.0.0 =
* Initial release on WordPress.org.
