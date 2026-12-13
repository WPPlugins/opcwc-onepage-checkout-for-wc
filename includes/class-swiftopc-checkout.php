<?php
/**
 * Core One-Page & Fast Checkout Engine.
 *
 * @package Swift_OnePage_Checkout
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SwiftOPC_Checkout {

	/**
	 * Singleton instance.
	 *
	 * @var SwiftOPC_Checkout|null
	 */
	private static $instance = null;

	/**
	 * Plugin options.
	 *
	 * @var array
	 */
	private $options = array();

	/**
	 * Get instance.
	 *
	 * @return SwiftOPC_Checkout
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
		$this->options = get_option( 'swiftopc_options', array() );

		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend_assets' ) );
		add_filter( 'body_class', array( $this, 'add_body_classes' ) );

		// Skip cart & button text customization.
		if ( $this->is_enabled( 'skip_cart' ) ) {
			add_filter( 'woocommerce_add_to_cart_redirect', array( $this, 'redirect_to_checkout' ) );
			add_filter( 'woocommerce_product_single_add_to_cart_text', array( $this, 'custom_buy_now_label' ) );
			add_filter( 'woocommerce_product_add_to_cart_text', array( $this, 'custom_buy_now_label' ) );
		}

		// Optimize checkout fields.
		add_filter( 'woocommerce_checkout_fields', array( $this, 'optimize_checkout_fields' ), 99 );

		// Hide coupon banner if configured.
		if ( $this->is_enabled( 'hide_coupon' ) ) {
			remove_action( 'woocommerce_before_checkout_form', 'woocommerce_checkout_coupon_form', 10 );
		}

		// Embed checkout directly on single product pages if enabled.
		if ( $this->is_enabled( 'single_page_products' ) ) {
			add_action( 'woocommerce_after_single_product_summary', array( $this, 'render_single_product_checkout' ), 15 );
		}

		// Register Shortcode: [swift_onepage_checkout].
		add_shortcode( 'swift_onepage_checkout', array( $this, 'render_shortcode' ) );

		// AJAX handlers for instant product selection & quantity updates on one-page checkout.
		add_action( 'wp_ajax_swiftopc_update_cart_item', array( $this, 'ajax_update_cart_item' ) );
		add_action( 'wp_ajax_nopriv_swiftopc_update_cart_item', array( $this, 'ajax_update_cart_item' ) );
	}

	/**
	 * Helper to check boolean option.
	 *
	 * @param string $key Option key.
	 * @return bool
	 */
	private function is_enabled( $key ) {
		return isset( $this->options[ $key ] ) && 'yes' === $this->options[ $key ];
	}

	/**
	 * Enqueue frontend CSS and JS.
	 */
	public function enqueue_frontend_assets() {
		if ( ! is_checkout() && ! is_product() && ! $this->page_has_shortcode() ) {
			return;
		}

		wp_enqueue_style(
			'swiftopc-frontend-css',
			SWIFTOPC_PLUGIN_URL . 'assets/css/frontend.css',
			array(),
			SWIFTOPC_VERSION
		);

		$primary_color = ! empty( $this->options['primary_color'] ) ? sanitize_hex_color( $this->options['primary_color'] ) : '#2563eb';
		$custom_css    = ":root { --swiftopc-primary: {$primary_color}; }";
		wp_add_inline_style( 'swiftopc-frontend-css', $custom_css );

		wp_enqueue_script(
			'swiftopc-frontend-js',
			SWIFTOPC_PLUGIN_URL . 'assets/js/frontend.js',
			array( 'jquery', 'wc-checkout' ),
			SWIFTOPC_VERSION,
			true
		);

		wp_localize_script(
			'swiftopc-frontend-js',
			'swiftopc_params',
			array(
				'ajax_url' => admin_url( 'admin-ajax.php' ),
				'nonce'    => wp_create_nonce( 'swiftopc_nonce' ),
			)
		);
	}

	/**
	 * Check if current post contains our shortcode.
	 *
	 * @return bool
	 */
	private function page_has_shortcode() {
		global $post;
		return is_a( $post, 'WP_Post' ) && has_shortcode( $post->post_content, 'swift_onepage_checkout' );
	}

	/**
	 * Add custom body classes for layout styling.
	 *
	 * @param array $classes Existing body classes.
	 * @return array
	 */
	public function add_body_classes( $classes ) {
		if ( $this->is_enabled( 'enable_onepage' ) && ( is_checkout() || $this->page_has_shortcode() ) ) {
			$classes[] = 'swiftopc-active';
			$layout    = isset( $this->options['layout_style'] ) ? sanitize_html_class( $this->options['layout_style'] ) : 'two-column';
			$classes[] = 'swiftopc-layout-' . $layout;
		}
		return $classes;
	}

	/**
	 * Redirect Add-to-Cart directly to Checkout URL.
	 *
	 * @return string
	 */
	public function redirect_to_checkout() {
		return wc_get_checkout_url();
	}

	/**
	 * Customize Add-to-Cart label when Skip Cart is active.
	 *
	 * @param string $default_text Default button label.
	 * @return string
	 */
	public function custom_buy_now_label( $default_text ) {
		if ( ! empty( $this->options['custom_buy_now_text'] ) ) {
			return esc_html( $this->options['custom_buy_now_text'] );
		}
		return $default_text;
	}

	/**
	 * Remove unnecessary checkout fields to reduce friction.
	 *
	 * @param array $fields Checkout fields.
	 * @return array
	 */
	public function optimize_checkout_fields( $fields ) {
		if ( $this->is_enabled( 'hide_company' ) ) {
			unset( $fields['billing']['billing_company'] );
			unset( $fields['shipping']['shipping_company'] );
		}

		if ( $this->is_enabled( 'hide_address_2' ) ) {
			unset( $fields['billing']['billing_address_2'] );
			unset( $fields['shipping']['shipping_address_2'] );
		}

		if ( $this->is_enabled( 'hide_order_notes' ) ) {
			unset( $fields['order']['order_comments'] );
		}

		return $fields;
	}

	/**
	 * Render embedded checkout on Single Product page.
	 */
	public function render_single_product_checkout() {
		global $product;
		if ( ! $product || ! $product->is_purchasable() || ! $product->is_in_stock() ) {
			return;
		}

		if ( WC()->cart && WC()->cart->is_empty() ) {
			WC()->cart->add_to_cart( $product->get_id(), 1 );
		}

		echo '<div id="swiftopc-product-checkout" class="swiftopc-embedded-wrapper swiftopc-active swiftopc-layout-two-column">';
		echo '<h2 class="swiftopc-section-title">' . esc_html__( 'Express One-Page Checkout', 'opcwc-onepage-checkout-for-wc' ) . '</h2>';
		echo do_shortcode( '[woocommerce_checkout]' );
		echo '</div>';
	}

	/**
	 * Shortcode callback: [swift_onepage_checkout product_ids="1,2" layout="two-column"]
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public function render_shortcode( $atts ) {
		if ( is_admin() && ! wp_doing_ajax() ) {
			return '';
		}

		$atts = shortcode_atts(
			array(
				'product_ids' => '',
				'layout'      => isset( $this->options['layout_style'] ) ? $this->options['layout_style'] : 'two-column',
			),
			$atts,
			'swift_onepage_checkout'
		);

		$layout_class = 'swiftopc-layout-' . sanitize_html_class( $atts['layout'] );
		$product_ids  = array_filter( array_map( 'absint', explode( ',', $atts['product_ids'] ) ) );

		ob_start();
		?>
		<div class="swiftopc-builder-container swiftopc-active <?php echo esc_attr( $layout_class ); ?>">
			<?php if ( ! empty( $product_ids ) ) : ?>
				<div class="swiftopc-product-selector">
					<h3><?php esc_html_e( 'Select Your Product / Package', 'opcwc-onepage-checkout-for-wc' ); ?></h3>
					<div class="swiftopc-product-grid">
						<?php
						foreach ( $product_ids as $pid ) :
							$product = wc_get_product( $pid );
							if ( ! $product || ! $product->is_purchasable() ) {
								continue;
							}
							$in_cart = false;
							if ( WC()->cart ) {
								foreach ( WC()->cart->get_cart() as $cart_item ) {
									if ( (int) $cart_item['product_id'] === $pid ) {
										$in_cart = true;
										break;
									}
								}
							}
							?>
							<div class="swiftopc-product-card <?php echo $in_cart ? 'is-selected' : ''; ?>" data-product-id="<?php echo esc_attr( $pid ); ?>">
								<div class="swiftopc-product-thumb">
									<?php echo wp_kses_post( $product->get_image( 'thumbnail' ) ); ?>
								</div>
								<div class="swiftopc-product-info">
									<h4><?php echo esc_html( $product->get_name() ); ?></h4>
									<div class="swiftopc-product-price"><?php echo wp_kses_post( $product->get_price_html() ); ?></div>
								</div>
								<div class="swiftopc-product-action">
									<button type="button" class="button swiftopc-select-product-btn" data-product-id="<?php echo esc_attr( $pid ); ?>">
										<?php echo $in_cart ? esc_html__( 'Selected', 'opcwc-onepage-checkout-for-wc' ) : esc_html__( 'Select', 'opcwc-onepage-checkout-for-wc' ); ?>
									</button>
								</div>
							</div>
						<?php endforeach; ?>
					</div>
				</div>
			<?php endif; ?>

			<div class="swiftopc-checkout-form-area">
				<?php echo do_shortcode( '[woocommerce_checkout]' ); ?>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * AJAX endpoint to switch or update product directly from One-Page Checkout.
	 */
	public function ajax_update_cart_item() {
		check_ajax_referer( 'swiftopc_nonce', 'nonce' );

		$product_id = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
		$quantity   = isset( $_POST['quantity'] ) ? max( 1, absint( $_POST['quantity'] ) ) : 1;

		if ( ! $product_id || ! WC()->cart ) {
			wp_send_json_error( array( 'message' => __( 'Invalid product selected.', 'opcwc-onepage-checkout-for-wc' ) ) );
		}

		WC()->cart->empty_cart();
		$added = WC()->cart->add_to_cart( $product_id, $quantity );

		if ( $added ) {
			wp_send_json_success( array( 'message' => __( 'Checkout updated.', 'opcwc-onepage-checkout-for-wc' ) ) );
		} else {
			wp_send_json_error( array( 'message' => __( 'Could not add product to checkout.', 'opcwc-onepage-checkout-for-wc' ) ) );
		}
	}
}
