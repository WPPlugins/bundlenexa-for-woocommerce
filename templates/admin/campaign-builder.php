<?php
/**
 * Admin campaign builder.
 *
 * @var WP_Post $wcsb_post
 * @var array   $wcsb_data
 * @package WCSB
 */

defined( 'ABSPATH' ) || exit;

$wcsb_render_product = static function( $wcsb_product_id ) {
	$wcsb_product = wc_get_product( $wcsb_product_id );
	if ( $wcsb_product ) {
		echo '<option value="' . esc_attr( $wcsb_product_id ) . '" selected="selected">' . esc_html( wp_strip_all_tags( $wcsb_product->get_formatted_name() ) ) . '</option>';
	}
};
?>
<div class="wcsb-builder" data-campaign-id="<?php echo esc_attr( $wcsb_post->ID ); ?>">
	<div class="wcsb-builder-main">
		<section class="wcsb-admin-section">
			<div class="wcsb-section-heading">
				<div><h2><?php esc_html_e( 'General', 'bundlenexa-for-woocommerce' ); ?></h2><p><?php esc_html_e( 'Choose how this campaign works and where it should appear.', 'bundlenexa-for-woocommerce' ); ?></p></div>
			</div>
			<div class="wcsb-field-row">
				<label><strong><?php esc_html_e( 'Bundle type', 'bundlenexa-for-woocommerce' ); ?></strong></label>
				<select name="wcsb[campaign_type]" id="wcsb-campaign-type">
					<option value="product_bundle" <?php selected( $wcsb_data['campaign_type'], 'product_bundle' ); ?>><?php esc_html_e( 'Multiple Products — Bundle', 'bundlenexa-for-woocommerce' ); ?></option>
					<option value="quantity_break" <?php selected( $wcsb_data['campaign_type'], 'quantity_break' ); ?>><?php esc_html_e( 'Same Product — Quantity Break', 'bundlenexa-for-woocommerce' ); ?></option>
				</select>
			</div>
			<div class="wcsb-field-row">
				<label><strong><?php esc_html_e( 'Campaign trigger product', 'bundlenexa-for-woocommerce' ); ?></strong><small><?php esc_html_e( 'The product page(s) where the offer can appear.', 'bundlenexa-for-woocommerce' ); ?></small></label>
				<div>
					<select class="wc-product-search" multiple="multiple" style="width:100%" name="wcsb[trigger_products][]" data-placeholder="<?php esc_attr_e( 'Search products…', 'bundlenexa-for-woocommerce' ); ?>" data-action="woocommerce_json_search_products">
						<?php foreach ( (array) $wcsb_data['trigger_products'] as $wcsb_product_id ) { $wcsb_render_product( $wcsb_product_id ); } ?>
					</select>
					<label class="wcsb-checkbox"><input type="checkbox" name="wcsb[include_trigger]" value="1" <?php checked( $wcsb_data['include_trigger'], 1 ); ?>> <?php esc_html_e( 'Include the trigger product in the bundle', 'bundlenexa-for-woocommerce' ); ?></label>
					<p class="description"><?php esc_html_e( 'Use “All products” below if this campaign should be available on every WooCommerce product page.', 'bundlenexa-for-woocommerce' ); ?></p>
				</div>
			</div>
			<div class="wcsb-field-row">
				<label><strong><?php esc_html_e( 'Trigger scope', 'bundlenexa-for-woocommerce' ); ?></strong></label>
				<div class="wcsb-radio-group">
					<label><input type="radio" name="wcsb[trigger_mode]" value="specific" <?php checked( $wcsb_data['trigger_mode'], 'specific' ); ?>> <?php esc_html_e( 'Specific products', 'bundlenexa-for-woocommerce' ); ?></label>
					<label><input type="radio" name="wcsb[trigger_mode]" value="all" <?php checked( $wcsb_data['trigger_mode'], 'all' ); ?>> <?php esc_html_e( 'All products', 'bundlenexa-for-woocommerce' ); ?></label>
				</div>
			</div>
			<div class="wcsb-field-row">
				<label><strong><?php esc_html_e( 'Show offers', 'bundlenexa-for-woocommerce' ); ?></strong></label>
				<div class="wcsb-radio-group">
					<label><input type="radio" name="wcsb[placement]" value="before" <?php checked( $wcsb_data['placement'], 'before' ); ?>> <?php esc_html_e( 'Before Add to Cart', 'bundlenexa-for-woocommerce' ); ?></label>
					<label><input type="radio" name="wcsb[placement]" value="after" <?php checked( $wcsb_data['placement'], 'after' ); ?>> <?php esc_html_e( 'After Add to Cart', 'bundlenexa-for-woocommerce' ); ?></label>
				</div>
			</div>
		</section>

		<section class="wcsb-admin-section">
			<div class="wcsb-section-heading">
				<div><h2><?php esc_html_e( 'Offer Tiers', 'bundlenexa-for-woocommerce' ); ?></h2><p><?php esc_html_e( 'Build each offer separately. Every tier can contain its own products, quantity, image, badge and discount.', 'bundlenexa-for-woocommerce' ); ?></p></div>
				<button type="button" class="button button-primary" id="wcsb-add-tier"><?php esc_html_e( '+ Add Offer', 'bundlenexa-for-woocommerce' ); ?></button>
			</div>
			<div id="wcsb-tiers">
				<?php foreach ( (array) $wcsb_data['tiers'] as $wcsb_tier_index => $wcsb_tier ) : ?>
					<div class="wcsb-tier-builder" data-tier-index="<?php echo esc_attr( $wcsb_tier_index ); ?>">
						<div class="wcsb-tier-head">
							<div class="wcsb-tier-grid">
								<label><span><?php esc_html_e( 'Offer title', 'bundlenexa-for-woocommerce' ); ?></span><input type="text" name="wcsb[tiers][<?php echo esc_attr( $wcsb_tier_index ); ?>][label]" value="<?php echo esc_attr( $wcsb_tier['label'] ); ?>" placeholder="e.g. Buy 2 & Save"></label>
								<label><span><?php esc_html_e( 'Qty', 'bundlenexa-for-woocommerce' ); ?></span><input type="number" min="1" name="wcsb[tiers][<?php echo esc_attr( $wcsb_tier_index ); ?>][qty]" value="<?php echo esc_attr( max( 1, absint( $wcsb_tier['qty'] ) ) ); ?>"></label>
								<label><span><?php esc_html_e( 'Discount', 'bundlenexa-for-woocommerce' ); ?></span><select name="wcsb[tiers][<?php echo esc_attr( $wcsb_tier_index ); ?>][discount_type]"><option value="none" <?php selected( $wcsb_tier['discount_type'], 'none' ); ?>><?php esc_html_e( 'No discount', 'bundlenexa-for-woocommerce' ); ?></option><option value="percent" <?php selected( $wcsb_tier['discount_type'], 'percent' ); ?>><?php esc_html_e( 'Percent', 'bundlenexa-for-woocommerce' ); ?></option><option value="fixed" <?php selected( $wcsb_tier['discount_type'], 'fixed' ); ?>><?php esc_html_e( 'Fixed', 'bundlenexa-for-woocommerce' ); ?></option></select></label>
								<label><span><?php esc_html_e( 'Value', 'bundlenexa-for-woocommerce' ); ?></span><input type="number" min="0" step="0.01" name="wcsb[tiers][<?php echo esc_attr( $wcsb_tier_index ); ?>][discount]" value="<?php echo esc_attr( $wcsb_tier['discount'] ); ?>"></label>
								<label><span><?php esc_html_e( 'Badge', 'bundlenexa-for-woocommerce' ); ?></span><input type="text" name="wcsb[tiers][<?php echo esc_attr( $wcsb_tier_index ); ?>][badge]" value="<?php echo esc_attr( $wcsb_tier['badge'] ); ?>" placeholder="Save 10% / Best Value"></label>
								<div class="wcsb-tier-actions"><button type="button" class="button wcsb-select-image"><?php esc_html_e( 'Add Image', 'bundlenexa-for-woocommerce' ); ?></button><button type="button" class="button-link-delete wcsb-remove-tier"><?php esc_html_e( 'Remove', 'bundlenexa-for-woocommerce' ); ?></button></div>
							</div>
							<input type="hidden" class="wcsb-image-id" name="wcsb[tiers][<?php echo esc_attr( $wcsb_tier_index ); ?>][image_id]" value="<?php echo esc_attr( absint( $wcsb_tier['image_id'] ) ); ?>">
							<div class="wcsb-image-preview"><?php if ( ! empty( $wcsb_tier['image_id'] ) ) { echo wp_kses_post( wp_get_attachment_image( absint( $wcsb_tier['image_id'] ), 'thumbnail' ) ); } ?></div>
						</div>

						<div class="wcsb-components-wrap">
							<div class="wcsb-components-heading"><strong><?php esc_html_e( 'Bundle components', 'bundlenexa-for-woocommerce' ); ?></strong><span><?php esc_html_e( 'Only used for Multiple Products — Bundle.', 'bundlenexa-for-woocommerce' ); ?></span><button type="button" class="button wcsb-add-component"><?php esc_html_e( 'Add Product', 'bundlenexa-for-woocommerce' ); ?></button></div>
							<div class="wcsb-components-list">
								<?php foreach ( (array) $wcsb_tier['items'] as $wcsb_item_index => $wcsb_item ) : ?>
									<div class="wcsb-component-row">
										<select class="wc-product-search" style="width:100%" name="wcsb[tiers][<?php echo esc_attr( $wcsb_tier_index ); ?>][items][<?php echo esc_attr( $wcsb_item_index ); ?>][product_id]" data-placeholder="<?php esc_attr_e( 'Search product…', 'bundlenexa-for-woocommerce' ); ?>" data-action="woocommerce_json_search_products"><?php $wcsb_render_product( absint( $wcsb_item['product_id'] ) ); ?></select>
										<input type="number" min="1" name="wcsb[tiers][<?php echo esc_attr( $wcsb_tier_index ); ?>][items][<?php echo esc_attr( $wcsb_item_index ); ?>][qty]" value="<?php echo esc_attr( max( 1, absint( $wcsb_item['qty'] ) ) ); ?>" aria-label="<?php esc_attr_e( 'Quantity', 'bundlenexa-for-woocommerce' ); ?>">
										<button type="button" class="button wcsb-remove-component"><?php esc_html_e( 'Remove', 'bundlenexa-for-woocommerce' ); ?></button>
									</div>
								<?php endforeach; ?>
							</div>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		</section>

		<section class="wcsb-admin-section">
			<div class="wcsb-section-heading"><div><h2><?php esc_html_e( 'Front-end Campaign Title', 'bundlenexa-for-woocommerce' ); ?></h2><p><?php esc_html_e( 'Control the text customers see in the bundle card or popup.', 'bundlenexa-for-woocommerce' ); ?></p></div></div>
			<div class="wcsb-field-grid two">
				<label><span><?php esc_html_e( 'Campaign title', 'bundlenexa-for-woocommerce' ); ?></span><input id="wcsb-title" type="text" name="wcsb[campaign_title]" value="<?php echo esc_attr( $wcsb_data['campaign_title'] ); ?>"></label>
				<label><span><?php esc_html_e( 'Campaign subheading', 'bundlenexa-for-woocommerce' ); ?></span><input id="wcsb-subheading" type="text" name="wcsb[campaign_subheading]" value="<?php echo esc_attr( $wcsb_data['campaign_subheading'] ); ?>" placeholder="e.g. Build your bundle and save more."></label>
			</div>
			<div class="wcsb-field-grid three">
				<label><span><?php esc_html_e( 'Button text', 'bundlenexa-for-woocommerce' ); ?></span><input type="text" name="wcsb[cta_text]" value="<?php echo esc_attr( $wcsb_data['cta_text'] ); ?>"></label>
				<label><span><?php esc_html_e( 'Floating button text', 'bundlenexa-for-woocommerce' ); ?></span><input type="text" name="wcsb[floating_text]" value="<?php echo esc_attr( $wcsb_data['floating_text'] ); ?>"></label>
				<label class="wcsb-switch"><input type="checkbox" name="wcsb[animated_atc]" value="1" <?php checked( $wcsb_data['animated_atc'], 1 ); ?>><span><?php esc_html_e( 'Animated Add to Cart', 'bundlenexa-for-woocommerce' ); ?></span></label>
			</div>
		</section>

		<section class="wcsb-admin-section">
			<div class="wcsb-section-heading"><div><h2><?php esc_html_e( 'Campaign Features', 'bundlenexa-for-woocommerce' ); ?></h2><p><?php esc_html_e( 'Optional urgency and display controls.', 'bundlenexa-for-woocommerce' ); ?></p></div></div>
			<div class="wcsb-toggle-grid">
				<label class="wcsb-toggle"><input type="checkbox" name="wcsb[timer_enabled]" value="1" <?php checked( $wcsb_data['timer_enabled'], 1 ); ?>><span><?php esc_html_e( 'Countdown Timer', 'bundlenexa-for-woocommerce' ); ?></span></label>
				<label class="wcsb-toggle"><input type="checkbox" name="wcsb[free_shipping]" value="1" <?php checked( $wcsb_data['free_shipping'], 1 ); ?>><span><?php esc_html_e( 'Free Shipping', 'bundlenexa-for-woocommerce' ); ?></span></label>
				<label class="wcsb-toggle"><input type="checkbox" name="wcsb[show_images]" value="1" <?php checked( $wcsb_data['show_images'], 1 ); ?>><span><?php esc_html_e( 'Show Product Images', 'bundlenexa-for-woocommerce' ); ?></span></label>
				<label class="wcsb-toggle"><input type="checkbox" name="wcsb[show_savings]" value="1" <?php checked( $wcsb_data['show_savings'], 1 ); ?>><span><?php esc_html_e( 'Show Savings', 'bundlenexa-for-woocommerce' ); ?></span></label>
				<label class="wcsb-toggle"><input type="checkbox" name="wcsb[show_total]" value="1" <?php checked( $wcsb_data['show_total'], 1 ); ?>><span><?php esc_html_e( 'Show Bundle Total', 'bundlenexa-for-woocommerce' ); ?></span></label>
			</div>
			<div class="wcsb-field-grid three wcsb-schedule-fields">
				<label><span><?php esc_html_e( 'Start', 'bundlenexa-for-woocommerce' ); ?></span><select name="wcsb[start_mode]"><option value="now" <?php selected( $wcsb_data['start_mode'], 'now' ); ?>><?php esc_html_e( 'Right now', 'bundlenexa-for-woocommerce' ); ?></option><option value="scheduled" <?php selected( $wcsb_data['start_mode'], 'scheduled' ); ?>><?php esc_html_e( 'Schedule to start later', 'bundlenexa-for-woocommerce' ); ?></option></select></label>
				<label><span><?php esc_html_e( 'Start date & time', 'bundlenexa-for-woocommerce' ); ?></span><input type="datetime-local" name="wcsb[start_datetime]" value="<?php echo esc_attr( WCSB_Utils::format_local_datetime( $wcsb_data['start_datetime'] ) ); ?>"></label>
				<label><span><?php esc_html_e( 'End date & time', 'bundlenexa-for-woocommerce' ); ?></span><input type="datetime-local" name="wcsb[end_datetime]" value="<?php echo esc_attr( WCSB_Utils::format_local_datetime( $wcsb_data['end_datetime'] ) ); ?>"></label>
			</div>
		</section>

		<section class="wcsb-admin-section">
			<div class="wcsb-section-heading"><div><h2><?php esc_html_e( 'Display Style', 'bundlenexa-for-woocommerce' ); ?></h2><p><?php esc_html_e( 'Choose In Page, Pop Up or Floating and customize the popup behavior.', 'bundlenexa-for-woocommerce' ); ?></p></div></div>
			<div class="wcsb-display-options">
				<label class="wcsb-display-option"><input type="radio" name="wcsb[display_style]" value="in_page" <?php checked( $wcsb_data['display_style'], 'in_page' ); ?>><span><?php esc_html_e( 'In Page', 'bundlenexa-for-woocommerce' ); ?></span></label>
				<label class="wcsb-display-option"><input type="radio" name="wcsb[display_style]" value="popup" <?php checked( $wcsb_data['display_style'], 'popup' ); ?>><span><?php esc_html_e( 'Pop Up', 'bundlenexa-for-woocommerce' ); ?></span></label>
				<label class="wcsb-display-option"><input type="radio" name="wcsb[display_style]" value="floating" <?php checked( $wcsb_data['display_style'], 'floating' ); ?>><span><?php esc_html_e( 'Floating', 'bundlenexa-for-woocommerce' ); ?></span></label>
			</div>
			<div class="wcsb-field-grid three wcsb-popup-fields">
				<label><span><?php esc_html_e( 'Pop-up animation', 'bundlenexa-for-woocommerce' ); ?></span><select name="wcsb[popup_animation]"><option value="zoom" <?php selected( $wcsb_data['popup_animation'], 'zoom' ); ?>>Zoom</option><option value="fade" <?php selected( $wcsb_data['popup_animation'], 'fade' ); ?>>Fade</option><option value="slide" <?php selected( $wcsb_data['popup_animation'], 'slide' ); ?>>Slide</option></select></label>
				<label><span><?php esc_html_e( 'Pop-up delay', 'bundlenexa-for-woocommerce' ); ?></span><input type="number" min="0" max="120" name="wcsb[popup_delay]" value="<?php echo esc_attr( $wcsb_data['popup_delay'] ); ?>"><small><?php esc_html_e( '0 = open immediately. Higher values open after that many seconds. A View Bundle Offer button is also shown on the product page.', 'bundlenexa-for-woocommerce' ); ?></small></label>
			</div>
			<div class="wcsb-field-grid two wcsb-floating-fields">
				<label><span><?php esc_html_e( 'Floating button position', 'bundlenexa-for-woocommerce' ); ?></span>
					<select name="wcsb[floating_position]">
						<option value="top_left" <?php selected( $wcsb_data['floating_position'], 'top_left' ); ?>><?php esc_html_e( 'Top Left', 'bundlenexa-for-woocommerce' ); ?></option>
						<option value="top_center" <?php selected( $wcsb_data['floating_position'], 'top_center' ); ?>><?php esc_html_e( 'Top Center', 'bundlenexa-for-woocommerce' ); ?></option>
						<option value="top_right" <?php selected( $wcsb_data['floating_position'], 'top_right' ); ?>><?php esc_html_e( 'Top Right', 'bundlenexa-for-woocommerce' ); ?></option>
						<option value="middle_left" <?php selected( $wcsb_data['floating_position'], 'middle_left' ); ?>><?php esc_html_e( 'Middle Left', 'bundlenexa-for-woocommerce' ); ?></option>
						<option value="middle_right" <?php selected( $wcsb_data['floating_position'], 'middle_right' ); ?>><?php esc_html_e( 'Middle Right', 'bundlenexa-for-woocommerce' ); ?></option>
						<option value="bottom_left" <?php selected( $wcsb_data['floating_position'], 'bottom_left' ); ?>><?php esc_html_e( 'Bottom Left', 'bundlenexa-for-woocommerce' ); ?></option>
						<option value="bottom_center" <?php selected( $wcsb_data['floating_position'], 'bottom_center' ); ?>><?php esc_html_e( 'Bottom Center', 'bundlenexa-for-woocommerce' ); ?></option>
						<option value="bottom_right" <?php selected( $wcsb_data['floating_position'], 'bottom_right' ); ?>><?php esc_html_e( 'Bottom Right', 'bundlenexa-for-woocommerce' ); ?></option>
					</select>
					<small><?php esc_html_e( 'Choose where the fixed Floating button stays on the screen.', 'bundlenexa-for-woocommerce' ); ?></small>
				</label>
			</div>
		</section>

		<section class="wcsb-admin-section">
			<div class="wcsb-section-heading"><div><h2><?php esc_html_e( 'Appearance', 'bundlenexa-for-woocommerce' ); ?></h2><p><?php esc_html_e( 'Customize the bundle card without editing theme files.', 'bundlenexa-for-woocommerce' ); ?></p></div></div>
			<div class="wcsb-color-grid">
				<label><span><?php esc_html_e( 'Accent color', 'bundlenexa-for-woocommerce' ); ?></span><input type="color" name="wcsb[accent_color]" value="<?php echo esc_attr( $wcsb_data['accent_color'] ); ?>"></label>
				<label><span><?php esc_html_e( 'Button color', 'bundlenexa-for-woocommerce' ); ?></span><input type="color" name="wcsb[button_color]" value="<?php echo esc_attr( $wcsb_data['button_color'] ); ?>"></label>
				<label><span><?php esc_html_e( 'Button text color', 'bundlenexa-for-woocommerce' ); ?></span><input type="color" name="wcsb[button_text_color]" value="<?php echo esc_attr( $wcsb_data['button_text_color'] ); ?>"></label>
				<label><span><?php esc_html_e( 'Card background', 'bundlenexa-for-woocommerce' ); ?></span><input type="color" name="wcsb[card_background]" value="<?php echo esc_attr( $wcsb_data['card_background'] ); ?>"></label>
				<label><span><?php esc_html_e( 'Soft background', 'bundlenexa-for-woocommerce' ); ?></span><input type="color" name="wcsb[soft_background]" value="<?php echo esc_attr( $wcsb_data['soft_background'] ); ?>"></label>
				<label><span><?php esc_html_e( 'Border color', 'bundlenexa-for-woocommerce' ); ?></span><input type="color" name="wcsb[border_color]" value="<?php echo esc_attr( $wcsb_data['border_color'] ); ?>"></label>
				<label><span><?php esc_html_e( 'Border radius', 'bundlenexa-for-woocommerce' ); ?></span><input type="number" min="0" max="30" name="wcsb[border_radius]" value="<?php echo esc_attr( $wcsb_data['border_radius'] ); ?>"><small>px</small></label>
			</div>
		</section>

		<section class="wcsb-admin-section wcsb-shortcode-box">
			<h2><?php esc_html_e( 'Shortcode', 'bundlenexa-for-woocommerce' ); ?></h2>
			<div class="wcsb-shortcode-row"><code>[wcsb_campaign id="<?php echo esc_html( $wcsb_post->ID ); ?>"]</code><button type="button" class="button" id="wcsb-copy-shortcode"><?php esc_html_e( 'Copy', 'bundlenexa-for-woocommerce' ); ?></button></div>
		</section>
	</div>

	<aside class="wcsb-preview-panel">
		<div class="wcsb-preview-sticky">
			<h2><?php esc_html_e( 'Live Preview', 'bundlenexa-for-woocommerce' ); ?></h2>
			<div class="wcsb-preview-card" id="wcsb-admin-preview">
				<div class="wcsb-preview-header"><div><h3 id="wcsb-preview-title"><?php echo esc_html( $wcsb_data['campaign_title'] ?: __( 'Buy this bundle and save', 'bundlenexa-for-woocommerce' ) ); ?></h3><p id="wcsb-preview-subheading"><?php echo esc_html( $wcsb_data['campaign_subheading'] ); ?></p></div><button type="button" class="wcsb-preview-close">×</button></div>
				<div class="wcsb-preview-timer" id="wcsb-preview-timer"><?php esc_html_e( 'Hurry! Offer ends in', 'bundlenexa-for-woocommerce' ); ?> <strong>10 : 20 : 43</strong></div>
				<div class="wcsb-preview-products">
					<div class="wcsb-preview-product"><span class="wcsb-preview-thumb"></span><span><strong><?php esc_html_e( 'Trigger Product', 'bundlenexa-for-woocommerce' ); ?></strong><small><?php echo esc_html( get_woocommerce_currency_symbol() ); ?>49.00</small></span></div>
					<div class="wcsb-preview-plus">+</div>
					<div class="wcsb-preview-product"><span class="wcsb-preview-thumb"></span><span><strong><?php esc_html_e( 'Bundle Product', 'bundlenexa-for-woocommerce' ); ?></strong><small><?php echo esc_html( get_woocommerce_currency_symbol() ); ?>39.00</small></span></div>
				</div>
				<div class="wcsb-preview-total"><span><?php esc_html_e( 'BUNDLE OFFER', 'bundlenexa-for-woocommerce' ); ?></span><strong><?php esc_html_e( 'Total', 'bundlenexa-for-woocommerce' ); ?> <b><?php echo esc_html( get_woocommerce_currency_symbol() ); ?>79.00</b></strong></div>
				<button type="button" id="wcsb-preview-button"><?php echo esc_html( $wcsb_data['cta_text'] ?: __( 'Add Bundle to Cart', 'bundlenexa-for-woocommerce' ) ); ?></button>
			</div>
		</div>
	</aside>
</div>
