(function($) {
	'use strict';

	$(document).ready(function() {
		// Handle product selection card click in [swift_onepage_checkout] shortcode
		$(document).on('click', '.swiftopc-product-card, .swiftopc-select-product-btn', function(e) {
			e.preventDefault();
			e.stopPropagation();

			var $card = $(this).closest('.swiftopc-product-card');
			var productId = $card.data('product-id');

			if (!productId || $card.hasClass('is-loading')) {
				return;
			}

			$('.swiftopc-product-card').removeClass('is-selected');
			$card.addClass('is-selected is-loading');
			$card.find('.swiftopc-select-product-btn').text('Updating...');

			$.ajax({
				type: 'POST',
				url: swiftopc_params.ajax_url,
				data: {
					action: 'swiftopc_update_cart_item',
					nonce: swiftopc_params.nonce,
					product_id: productId,
					quantity: 1
				},
				success: function(response) {
					$card.removeClass('is-loading');
					$('.swiftopc-select-product-btn').text('Select');
					if (response.success) {
						$card.find('.swiftopc-select-product-btn').text('Selected');
						// Trigger WooCommerce native checkout fragment refresh
						$(document.body).trigger('update_checkout');
					}
				},
				error: function() {
					$card.removeClass('is-loading');
				}
			});
		});
	});
})(jQuery);
