<?php
/**
 * Fired when the plugin is uninstalled.
 *
 * @package Swift_OnePage_Checkout_For_Woocommerce
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'swiftopc_options' );
