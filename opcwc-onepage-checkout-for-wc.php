<?php
/**
 * Plugin Name:       OPCWC OnePage Checkout For WC
 * Description:       A lightweight, high-converting One-Page & Fast Checkout builder for WooCommerce. Skip the cart, customize checkout fields, and boost conversions.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Md.Shimol Hasan Boni
 * Author URI:        https://facebook.com/BDshemul71
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       opcwc-onepage-checkout-for-wc
 * Requires Plugins:  woocommerce
 * WC requires at least: 7.0
 * WC tested up to:      9.5
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SWIFTOPC_VERSION', '1.0.0' );
define( 'SWIFTOPC_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'SWIFTOPC_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'SWIFTOPC_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Declare WooCommerce High-Performance Order Storage (HPOS) compatibility.
 */
add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
		}
	}
);

/**
 * Check if WooCommerce is active before initializing the plugin.
 */
function swiftopc_init() {
	if ( ! class_exists( 'WooCommerce' ) ) {
		add_action( 'admin_notices', 'swiftopc_woocommerce_missing_notice' );
		return;
	}


	require_once SWIFTOPC_PLUGIN_DIR . 'includes/class-swiftopc-settings.php';
	require_once SWIFTOPC_PLUGIN_DIR . 'includes/class-swiftopc-checkout.php';

	SwiftOPC_Settings::get_instance();
	SwiftOPC_Checkout::get_instance();
}
add_action( 'plugins_loaded', 'swiftopc_init' );

/**
 * Admin notice when WooCommerce is not active.
 */
function swiftopc_woocommerce_missing_notice() {
	?>
	<div class="notice notice-error">
		<p>
			<?php
			esc_html_e( 'OPCWC OnePage Checkout For WC requires WooCommerce to be installed and active.', 'opcwc-onepage-checkout-for-wc' );
			?>
		</p>
	</div>
	<?php
}

/**
 * Set default options on plugin activation.
 */
function swiftopc_activate() {
	$defaults = array(
		'enable_onepage'         => 'yes',
		'skip_cart'              => 'yes',
		'single_page_products'   => 'yes',
		'hide_company'           => 'yes',
		'hide_address_2'         => 'yes',
		'hide_order_notes'       => 'no',
		'hide_coupon'            => 'no',
		'layout_style'           => 'two-column',
		'primary_color'          => '#2563eb',
		'custom_buy_now_text'    => __( 'Order Now', 'opcwc-onepage-checkout-for-wc' ),
	);

	if ( false === get_option( 'swiftopc_options' ) ) {
		add_option( 'swiftopc_options', $defaults );
	}
}
register_activation_hook( __FILE__, 'swiftopc_activate' );

/**
 * Add Settings link on the Plugins page.
 */
function swiftopc_plugin_action_links( $links ) {
	$settings_link = '<a href="' . esc_url( admin_url( 'admin.php?page=swiftopc-settings' ) ) . '">' . esc_html__( 'Settings', 'opcwc-onepage-checkout-for-wc' ) . '</a>';
	array_unshift( $links, $settings_link );
	return $links;
}
add_filter( 'plugin_action_links_' . SWIFTOPC_PLUGIN_BASENAME, 'swiftopc_plugin_action_links' );
