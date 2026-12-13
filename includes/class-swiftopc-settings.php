<?php
/**
 * Admin Settings Page for Swift One-Page Checkout For Woocommerce.
 *
 * @package Swift_OnePage_Checkout_For_Woocommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SwiftOPC_Settings {

	/**
	 * Singleton instance.
	 *
	 * @var SwiftOPC_Settings|null
	 */
	private static $instance = null;

	/**
	 * Get instance.
	 *
	 * @return SwiftOPC_Settings
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
	}

	/**
	 * Add submenu under WooCommerce.
	 */
	public function add_admin_menu() {
		add_submenu_page(
			'woocommerce',
			__( 'One-Page Checkout', 'opcwc-onepage-checkout-for-wc' ),
			__( 'One-Page Checkout', 'opcwc-onepage-checkout-for-wc' ),
			'manage_woocommerce',
			'swiftopc-settings',
			array( $this, 'render_settings_page' )
		);
	}

	/**
	 * Enqueue admin scripts & styles only on plugin settings page.
	 *
	 * @param string $hook Current admin hook.
	 */
	public function enqueue_admin_assets( $hook ) {
		if ( 'woocommerce_page_swiftopc-settings' !== $hook ) {
			return;
		}
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'wp-color-picker' );
		wp_enqueue_style(
			'swiftopc-admin-css',
			SWIFTOPC_PLUGIN_URL . 'assets/css/admin.css',
			array(),
			SWIFTOPC_VERSION
		);
		wp_add_inline_script(
			'wp-color-picker',
			'jQuery(document).ready(function($){ $(".swiftopc-color-picker").wpColorPicker(); });'
		);
	}

	/**
	 * Register settings using WordPress Settings API.
	 */
	public function register_settings() {
		register_setting(
			'swiftopc_settings_group',
			'swiftopc_options',
			array(
				'sanitize_callback' => array( $this, 'sanitize_options' ),
			)
		);
	}

	/**
	 * Sanitize all input fields securely.
	 *
	 * @param array $input Raw input values.
	 * @return array Sanitized options.
	 */
	public function sanitize_options( $input ) {
		$sanitized = array();

		$checkboxes = array(
			'enable_onepage',
			'skip_cart',
			'single_page_products',
			'hide_company',
			'hide_address_2',
			'hide_order_notes',
			'hide_coupon',
		);

		foreach ( $checkboxes as $key ) {
			$sanitized[ $key ] = ( isset( $input[ $key ] ) && 'yes' === $input[ $key ] ) ? 'yes' : 'no';
		}

		$allowed_layouts           = array( 'two-column', 'single-column' );
		$sanitized['layout_style'] = ( isset( $input['layout_style'] ) && in_array( $input['layout_style'], $allowed_layouts, true ) )
			? $input['layout_style']
			: 'two-column';

		$color                      = isset( $input['primary_color'] ) ? sanitize_hex_color( $input['primary_color'] ) : '';
		$sanitized['primary_color'] = ! empty( $color ) ? $color : '#2563eb';

		$sanitized['custom_buy_now_text'] = isset( $input['custom_buy_now_text'] )
			? sanitize_text_field( wp_unslash( $input['custom_buy_now_text'] ) )
			: __( 'Order Now', 'opcwc-onepage-checkout-for-wc' );

		return $sanitized;
	}

	/**
	 * Render admin settings page HTML.
	 */
	public function render_settings_page() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$options = get_option( 'swiftopc_options', array() );
		?>
		<div class="wrap swiftopc-admin-wrap">
			<h1><?php esc_html_e( 'Swift One-Page Checkout Settings', 'opcwc-onepage-checkout-for-wc' ); ?></h1>
			<p class="description">
				<?php esc_html_e( 'Configure your fast one-page checkout experience, remove friction fields, and use the [swift_onepage_checkout] shortcode anywhere.', 'opcwc-onepage-checkout-for-wc' ); ?>
			</p>

			<?php settings_errors(); ?>

			<form method="post" action="options.php" class="swiftopc-settings-form">
				<?php settings_fields( 'swiftopc_settings_group' ); ?>

				<div class="swiftopc-card">
					<h2><?php esc_html_e( '1. Core Fast Checkout Behavior', 'opcwc-onepage-checkout-for-wc' ); ?></h2>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><?php esc_html_e( 'Enable Fast Checkout Styling', 'opcwc-onepage-checkout-for-wc' ); ?></th>
							<td>
								<label>
									<input type="checkbox" name="swiftopc_options[enable_onepage]" value="yes" <?php checked( isset( $options['enable_onepage'] ) ? $options['enable_onepage'] : 'yes', 'yes' ); ?> />
									<?php esc_html_e( 'Apply modern distraction-free One-Page Checkout UI on the checkout page.', 'opcwc-onepage-checkout-for-wc' ); ?>
								</label>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Skip Cart Page (Direct Checkout)', 'opcwc-onepage-checkout-for-wc' ); ?></th>
							<td>
								<label>
									<input type="checkbox" name="swiftopc_options[skip_cart]" value="yes" <?php checked( isset( $options['skip_cart'] ) ? $options['skip_cart'] : 'yes', 'yes' ); ?> />
									<?php esc_html_e( 'Redirect users straight to Checkout when they click Add to Cart.', 'opcwc-onepage-checkout-for-wc' ); ?>
								</label>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Embed Checkout on Product Pages', 'opcwc-onepage-checkout-for-wc' ); ?></th>
							<td>
								<label>
									<input type="checkbox" name="swiftopc_options[single_page_products]" value="yes" <?php checked( isset( $options['single_page_products'] ) ? $options['single_page_products'] : 'no', 'yes' ); ?> />
									<?php esc_html_e( 'Display an instant checkout form directly below the single product summary (great for landing pages).', 'opcwc-onepage-checkout-for-wc' ); ?>
								</label>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="swiftopc_buy_now_text"><?php esc_html_e( 'Add to Cart Button Text', 'opcwc-onepage-checkout-for-wc' ); ?></label></th>
							<td>
								<input type="text" id="swiftopc_buy_now_text" name="swiftopc_options[custom_buy_now_text]" value="<?php echo esc_attr( isset( $options['custom_buy_now_text'] ) ? $options['custom_buy_now_text'] : __( 'Order Now', 'opcwc-onepage-checkout-for-wc' ) ); ?>" class="regular-text" />
								<p class="description"><?php esc_html_e( 'Applies when Skip Cart is enabled. Leave empty to keep default WooCommerce text.', 'opcwc-onepage-checkout-for-wc' ); ?></p>
							</td>
						</tr>
					</table>
				</div>

				<div class="swiftopc-card">
					<h2><?php esc_html_e( '2. Checkout Field Optimizer (Remove Friction)', 'opcwc-onepage-checkout-for-wc' ); ?></h2>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><?php esc_html_e( 'Hide Company Name', 'opcwc-onepage-checkout-for-wc' ); ?></th>
							<td>
								<label>
									<input type="checkbox" name="swiftopc_options[hide_company]" value="yes" <?php checked( isset( $options['hide_company'] ) ? $options['hide_company'] : 'yes', 'yes' ); ?> />
									<?php esc_html_e( 'Remove billing & shipping company field.', 'opcwc-onepage-checkout-for-wc' ); ?>
								</label>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Hide Address Line 2', 'opcwc-onepage-checkout-for-wc' ); ?></th>
							<td>
								<label>
									<input type="checkbox" name="swiftopc_options[hide_address_2]" value="yes" <?php checked( isset( $options['hide_address_2'] ) ? $options['hide_address_2'] : 'yes', 'yes' ); ?> />
									<?php esc_html_e( 'Remove apartment/suite second address line.', 'opcwc-onepage-checkout-for-wc' ); ?>
								</label>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Hide Order Notes', 'opcwc-onepage-checkout-for-wc' ); ?></th>
							<td>
								<label>
									<input type="checkbox" name="swiftopc_options[hide_order_notes]" value="yes" <?php checked( isset( $options['hide_order_notes'] ) ? $options['hide_order_notes'] : 'no', 'yes' ); ?> />
									<?php esc_html_e( 'Remove additional order notes box.', 'opcwc-onepage-checkout-for-wc' ); ?>
								</label>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Hide Coupon Banner', 'opcwc-onepage-checkout-for-wc' ); ?></th>
							<td>
								<label>
									<input type="checkbox" name="swiftopc_options[hide_coupon]" value="yes" <?php checked( isset( $options['hide_coupon'] ) ? $options['hide_coupon'] : 'no', 'yes' ); ?> />
									<?php esc_html_e( 'Hide the "Have a coupon?" toggle at the top of checkout.', 'opcwc-onepage-checkout-for-wc' ); ?>
								</label>
							</td>
						</tr>
					</table>
				</div>

				<div class="swiftopc-card">
					<h2><?php esc_html_e( '3. Layout & Design Customization', 'opcwc-onepage-checkout-for-wc' ); ?></h2>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><label for="swiftopc_layout_style"><?php esc_html_e( 'Checkout Layout', 'opcwc-onepage-checkout-for-wc' ); ?></label></th>
							<td>
								<select id="swiftopc_layout_style" name="swiftopc_options[layout_style]">
									<option value="two-column" <?php selected( isset( $options['layout_style'] ) ? $options['layout_style'] : 'two-column', 'two-column' ); ?>>
										<?php esc_html_e( 'Modern Two-Column (Sticky Order Summary)', 'opcwc-onepage-checkout-for-wc' ); ?>
									</option>
									<option value="single-column" <?php selected( isset( $options['layout_style'] ) ? $options['layout_style'] : 'two-column', 'single-column' ); ?>>
										<?php esc_html_e( 'Focused Single-Column Funnel', 'opcwc-onepage-checkout-for-wc' ); ?>
									</option>
								</select>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="swiftopc_primary_color"><?php esc_html_e( 'Primary Accent & Button Color', 'opcwc-onepage-checkout-for-wc' ); ?></label></th>
							<td>
								<input type="text" id="swiftopc_primary_color" name="swiftopc_options[primary_color]" value="<?php echo esc_attr( isset( $options['primary_color'] ) ? $options['primary_color'] : '#2563eb' ); ?>" class="swiftopc-color-picker" />
							</td>
						</tr>
					</table>
				</div>

				<div class="swiftopc-card">
					<h2><?php esc_html_e( '4. Shortcode Builder Usage', 'opcwc-onepage-checkout-for-wc' ); ?></h2>
					<p><?php esc_html_e( 'Use the shortcode below on any landing page or post to render a complete One-Page Checkout with product selector & live quantity control:', 'opcwc-onepage-checkout-for-wc' ); ?></p>
					<code>[swift_onepage_checkout product_ids="12,34" layout="two-column"]</code>
					<p class="description" style="margin-top: 8px;">
						<?php esc_html_e( 'Leave product_ids empty to show current cart items, or pass comma-separated WooCommerce Product IDs to allow instant selection on the same page.', 'opcwc-onepage-checkout-for-wc' ); ?>
					</p>
				</div>

				<?php submit_button( __( 'Save Checkout Settings', 'opcwc-onepage-checkout-for-wc' ) ); ?>
			</form>

			<div class="swiftopc-card">
				<h2><?php esc_html_e( '5. Frequently Asked Questions (FAQ & Setup Guide)', 'opcwc-onepage-checkout-for-wc' ); ?></h2>
				<div class="swiftopc-faq-list">
					<details style="margin-bottom: 12px; border-bottom: 1px solid #f0f0f1; padding-bottom: 10px;" open>
						<summary style="font-weight: 600; cursor: pointer;"><?php esc_html_e( 'Q1. How do I set up Direct Checkout (Skip Cart Page)?', 'opcwc-onepage-checkout-for-wc' ); ?></summary>
						<p class="description" style="margin-top: 6px;"><?php esc_html_e( 'Go to Section 1 (Core Fast Checkout Behavior), check "Skip Cart Page (Direct Checkout)", set your custom button text (e.g., Order Now), and click Save Checkout Settings. Also make sure WooCommerce > Settings > Products > "Enable AJAX add to cart buttons on archives" is unchecked if you want archive buttons to redirect immediately.', 'opcwc-onepage-checkout-for-wc' ); ?></p>
					</details>
					<details style="margin-bottom: 12px; border-bottom: 1px solid #f0f0f1; padding-bottom: 10px;">
						<summary style="font-weight: 600; cursor: pointer;"><?php esc_html_e( 'Q2. How do I display the One-Page Checkout form inside Single Product pages?', 'opcwc-onepage-checkout-for-wc' ); ?></summary>
						<p class="description" style="margin-top: 6px;"><?php esc_html_e( 'Check "Embed Checkout on Product Pages" in Section 1 and save changes. An express checkout form will automatically appear right below the product summary on every single product page.', 'opcwc-onepage-checkout-for-wc' ); ?></p>
					</details>
					<details style="margin-bottom: 12px; border-bottom: 1px solid #f0f0f1; padding-bottom: 10px;">
						<summary style="font-weight: 600; cursor: pointer;"><?php esc_html_e( 'Q3. How do I create a custom Landing Page with multiple product choices?', 'opcwc-onepage-checkout-for-wc' ); ?></summary>
						<p class="description" style="margin-top: 6px;"><?php esc_html_e( 'Create a new Page in WordPress, add a Shortcode block, and paste [swift_onepage_checkout product_ids="101,102" layout="two-column"]. Replace 101,102 with your actual WooCommerce Product IDs (found under Products > All Products). Customers can switch products live without reloading the page.', 'opcwc-onepage-checkout-for-wc' ); ?></p>
					</details>
					<details style="margin-bottom: 12px; border-bottom: 1px solid #f0f0f1; padding-bottom: 10px;">
						<summary style="font-weight: 600; cursor: pointer;"><?php esc_html_e( 'Q4. How can I remove extra fields like Company Name or Address Line 2?', 'opcwc-onepage-checkout-for-wc' ); ?></summary>
						<p class="description" style="margin-top: 6px;"><?php esc_html_e( 'In Section 2 (Checkout Field Optimizer), check the fields you want to hide (Company Name, Address Line 2, Order Notes, or Coupon Banner) and click Save Checkout Settings.', 'opcwc-onepage-checkout-for-wc' ); ?></p>
					</details>
					<details style="margin-bottom: 12px; border-bottom: 1px solid #f0f0f1; padding-bottom: 10px;">
						<summary style="font-weight: 600; cursor: pointer;"><?php esc_html_e( 'Q5. Does this plugin support WooCommerce Block Checkout?', 'opcwc-onepage-checkout-for-wc' ); ?></summary>
						<p class="description" style="margin-top: 6px;"><?php esc_html_e( 'This plugin optimizes the classic [woocommerce_checkout] shortcode. If your Checkout page uses the new WooCommerce Checkout Block, replace it with the Classic Checkout block or [woocommerce_checkout] shortcode for full field optimization and layout styling.', 'opcwc-onepage-checkout-for-wc' ); ?></p>
					</details>
					<details style="margin-bottom: 4px;">
						<summary style="font-weight: 600; cursor: pointer;"><?php esc_html_e( 'Q6. Is it compatible with Cash on Delivery (COD), bKash/Nagad plugins, Stripe, and PayPal?', 'opcwc-onepage-checkout-for-wc' ); ?></summary>
						<p class="description" style="margin-top: 6px;"><?php esc_html_e( 'Yes! Swift One-Page Checkout uses standard WooCommerce checkout hooks and AJAX fragment updates, making it 100% compatible with all WooCommerce payment gateways and HPOS.', 'opcwc-onepage-checkout-for-wc' ); ?></p>
					</details>
				</div>
			</div>

			<div class="swiftopc-card">
				<h2><?php esc_html_e( '6. Developer & Support Information', 'opcwc-onepage-checkout-for-wc' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Developer Name', 'opcwc-onepage-checkout-for-wc' ); ?></th>
						<td><strong><?php esc_html_e( 'Md.Shimol Hasan Boni', 'opcwc-onepage-checkout-for-wc' ); ?></strong></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Country', 'opcwc-onepage-checkout-for-wc' ); ?></th>
						<td><?php esc_html_e( 'Bangladesh', 'opcwc-onepage-checkout-for-wc' ); ?></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Email Support', 'opcwc-onepage-checkout-for-wc' ); ?></th>
						<td><a href="mailto:vipergadget20@gmail.com">vipergadget20@gmail.com</a></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Facebook Page', 'opcwc-onepage-checkout-for-wc' ); ?></th>
						<td><a href="https://facebook.com/ViperGadget" target="_blank" rel="noopener noreferrer">https://facebook.com/ViperGadget</a></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'TikTok', 'opcwc-onepage-checkout-for-wc' ); ?></th>
						<td><a href="https://tiktok.com/@ViperGadget" target="_blank" rel="noopener noreferrer">https://tiktok.com/@ViperGadget</a></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Donate For Inspiration', 'opcwc-onepage-checkout-for-wc' ); ?></th>
						<td><a href="https://donate-orpin.vercel.app/" target="_blank" rel="noopener noreferrer" class="button button-secondary"><?php esc_html_e( 'Support & Donate', 'opcwc-onepage-checkout-for-wc' ); ?></a> &nbsp;<code>https://donate-orpin.vercel.app/</code></td>
					</tr>
				</table>
			</div>
		</div>
		<?php
	}
}
