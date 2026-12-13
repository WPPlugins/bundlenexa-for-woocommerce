<?php
/**
 * Shared campaign card.
 *
 * Expected: $wcsb_campaign_id, $wcsb_data, $wcsb_trigger_product.
 *
 * @package WCSB
 */

defined( 'ABSPATH' ) || exit;

$wcsb_campaign_id   = absint( $wcsb_campaign_id );
$wcsb_trigger_id    = $wcsb_trigger_product->get_id();
$wcsb_nonce         = wp_create_nonce( 'wcsb_add_' . $wcsb_campaign_id );
$wcsb_end_timestamp = ! empty( $wcsb_data['end_datetime'] ) ? WCSB_Utils::local_datetime_timestamp( $wcsb_data['end_datetime'] ) : 0;
$wcsb_remaining_seconds = $wcsb_end_timestamp ? max( 0, $wcsb_end_timestamp - current_datetime()->getTimestamp() ) : 0;
$wcsb_remaining_days = floor( $wcsb_remaining_seconds / DAY_IN_SECONDS );
$wcsb_remaining_hours = floor( ( $wcsb_remaining_seconds % DAY_IN_SECONDS ) / HOUR_IN_SECONDS );
$wcsb_remaining_minutes = floor( ( $wcsb_remaining_seconds % HOUR_IN_SECONDS ) / MINUTE_IN_SECONDS );
$wcsb_remaining_secs = $wcsb_remaining_seconds % MINUTE_IN_SECONDS;
$wcsb_remaining_parts = array();
if ( $wcsb_remaining_days > 0 ) {
	$wcsb_remaining_parts[] = str_pad( (string) $wcsb_remaining_days, 2, '0', STR_PAD_LEFT );
}
$wcsb_remaining_parts[] = str_pad( (string) $wcsb_remaining_hours, 2, '0', STR_PAD_LEFT );
$wcsb_remaining_parts[] = str_pad( (string) $wcsb_remaining_minutes, 2, '0', STR_PAD_LEFT );
$wcsb_remaining_parts[] = str_pad( (string) $wcsb_remaining_secs, 2, '0', STR_PAD_LEFT );
$wcsb_remaining_display = implode( ' : ', $wcsb_remaining_parts );

$wcsb_render_attributes = static function( $wcsb_product, $wcsb_scope_class = '', $wcsb_multiple = false ) {
	if ( ! $wcsb_product || ! $wcsb_product->is_type( 'variable' ) ) {
		return;
	}
	$wcsb_attributes = $wcsb_product->get_variation_attributes();
	if ( empty( $wcsb_attributes ) ) {
		return;
	}
	?>
	<div class="wcsb-variation-fields <?php echo esc_attr( $wcsb_scope_class ); ?>" data-product-id="<?php echo esc_attr( $wcsb_product->get_id() ); ?>">
		<?php foreach ( $wcsb_attributes as $wcsb_attribute_name => $wcsb_options ) : ?>
			<label class="wcsb-variation-field">
				<span><?php echo esc_html( wc_attribute_label( $wcsb_attribute_name, $wcsb_product ) ); ?></span>
				<select class="wcsb-attribute" data-attribute="<?php echo esc_attr( $wcsb_attribute_name ); ?>" required>
					<?php /* translators: %s: variation attribute label. */ ?>
					<option value=""><?php echo esc_html( sprintf( __( 'Choose %s', 'bundlenexa-for-woocommerce' ), wc_attribute_label( $wcsb_attribute_name, $wcsb_product ) ) ); ?></option>
					<?php foreach ( $wcsb_options as $wcsb_option ) : ?>
						<option value="<?php echo esc_attr( $wcsb_option ); ?>"><?php echo esc_html( $wcsb_option ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
		<?php endforeach; ?>
	</div>
	<?php
};
?>
<div class="wcsb-card"
	data-campaign-id="<?php echo esc_attr( $wcsb_campaign_id ); ?>"
	data-trigger-product="<?php echo esc_attr( $wcsb_trigger_id ); ?>"
	data-animated="<?php echo ! empty( $wcsb_data['animated_atc'] ) ? '1' : '0'; ?>"
	data-accent="<?php echo esc_attr( $wcsb_data['accent_color'] ); ?>"
	data-button="<?php echo esc_attr( $wcsb_data['button_color'] ); ?>"
	data-button-text="<?php echo esc_attr( $wcsb_data['button_text_color'] ); ?>"
	data-card="<?php echo esc_attr( $wcsb_data['card_background'] ); ?>"
	data-soft="<?php echo esc_attr( $wcsb_data['soft_background'] ); ?>"
	data-border="<?php echo esc_attr( $wcsb_data['border_color'] ); ?>"
	data-radius="<?php echo esc_attr( absint( $wcsb_data['border_radius'] ) ); ?>">
	<header class="wcsb-card-header">
		<div>
			<h3><?php echo esc_html( $wcsb_data['campaign_title'] ?: get_the_title( $wcsb_campaign_id ) ); ?></h3>
			<?php if ( ! empty( $wcsb_data['campaign_subheading'] ) ) : ?>
				<p><?php echo esc_html( $wcsb_data['campaign_subheading'] ); ?></p>
			<?php endif; ?>
		</div>
	</header>

	<?php if ( ! empty( $wcsb_data['timer_enabled'] ) && $wcsb_end_timestamp ) : ?>
		<div class="wcsb-countdown" data-end="<?php echo esc_attr( $wcsb_end_timestamp ); ?>">
			<span><?php esc_html_e( 'Hurry! Offer ends in', 'bundlenexa-for-woocommerce' ); ?></span>
			<strong class="wcsb-countdown-value"><?php echo esc_html( $wcsb_remaining_display ); ?></strong>
		</div>
	<?php endif; ?>

	<form class="wcsb-bundle-form" method="post">
		<input type="hidden" name="wcsb_action" value="add_bundle">
		<input type="hidden" name="wcsb_campaign_id" value="<?php echo esc_attr( $wcsb_campaign_id ); ?>">
		<input type="hidden" name="wcsb_trigger_product_id" value="<?php echo esc_attr( $wcsb_trigger_id ); ?>">
		<input type="hidden" name="wcsb_nonce" value="<?php echo esc_attr( $wcsb_nonce ); ?>">

		<div class="wcsb-tier-list">
			<?php foreach ( (array) $wcsb_data['tiers'] as $wcsb_tier_index => $wcsb_tier ) :
				$wcsb_regular = WCSB_Utils::tier_regular_total( $wcsb_data, $wcsb_tier, $wcsb_trigger_product );
				$wcsb_final   = WCSB_Utils::discount_total( $wcsb_regular, $wcsb_tier['discount_type'], $wcsb_tier['discount'] );
				$wcsb_items   = WCSB_Utils::tier_items( $wcsb_data, $wcsb_tier );
			?>
				<div class="wcsb-tier <?php echo 0 === $wcsb_tier_index ? 'is-selected' : ''; ?>" data-tier="<?php echo esc_attr( $wcsb_tier_index ); ?>" data-regular="<?php echo esc_attr( $wcsb_regular ); ?>" data-final="<?php echo esc_attr( $wcsb_final ); ?>" data-regular-html="<?php echo esc_attr( wp_kses_post( wc_price( $wcsb_regular ) ) ); ?>" data-final-html="<?php echo esc_attr( wp_kses_post( wc_price( $wcsb_final ) ) ); ?>">
					<label class="wcsb-tier-summary">
						<input type="radio" name="wcsb_tier" value="<?php echo esc_attr( $wcsb_tier_index ); ?>" <?php checked( 0, $wcsb_tier_index ); ?>>
						<span class="wcsb-radio-dot"></span>
						<?php if ( ! empty( $wcsb_tier['image_id'] ) && ! empty( $wcsb_data['show_images'] ) ) : ?>
							<span class="wcsb-tier-image"><?php echo wp_kses_post( wp_get_attachment_image( absint( $wcsb_tier['image_id'] ), 'thumbnail' ) ); ?></span>
						<?php endif; ?>
						<span class="wcsb-tier-title">
							<?php /* translators: %d: quantity included in the offer. */ ?>
							<strong><?php echo esc_html( $wcsb_tier['label'] ?: sprintf( __( 'Buy %d', 'bundlenexa-for-woocommerce' ), max( 1, absint( $wcsb_tier['qty'] ) ) ) ); ?></strong>
							<?php if ( ! empty( $wcsb_tier['badge'] ) ) : ?><small><?php echo esc_html( $wcsb_tier['badge'] ); ?></small><?php endif; ?>
						</span>
						<span class="wcsb-tier-price">
							<?php if ( $wcsb_final < $wcsb_regular ) : ?><del><?php echo wp_kses_post( wc_price( $wcsb_regular ) ); ?></del><?php endif; ?>
							<strong><?php echo wp_kses_post( wc_price( $wcsb_final ) ); ?></strong>
						</span>
					</label>

					<div class="wcsb-tier-options">
						<?php if ( 'quantity_break' === $wcsb_data['campaign_type'] ) : ?>
							<?php if ( $wcsb_trigger_product->is_type( 'variable' ) ) : ?>
								<?php for ( $wcsb_unit = 0; $wcsb_unit < max( 1, absint( $wcsb_tier['qty'] ) ); $wcsb_unit++ ) : ?>
									<div class="wcsb-unit" data-unit="<?php echo esc_attr( $wcsb_unit ); ?>">
										<?php /* translators: %d: item number within the bundle. */ ?>
								<strong><?php echo esc_html( sprintf( __( 'Item %d', 'bundlenexa-for-woocommerce' ), $wcsb_unit + 1 ) ); ?></strong>
										<?php $wcsb_render_attributes( $wcsb_trigger_product, 'wcsb-unit-variation' ); ?>
									</div>
								<?php endfor; ?>
							<?php endif; ?>
						<?php else : ?>
							<div class="wcsb-products-list">
								<?php if ( ! empty( $wcsb_data['include_trigger'] ) ) : ?>
									<div class="wcsb-product-row wcsb-trigger-row" data-product-id="<?php echo esc_attr( $wcsb_trigger_id ); ?>">
										<?php if ( ! empty( $wcsb_data['show_images'] ) ) : ?><div class="wcsb-product-image"><?php echo wp_kses_post( $wcsb_trigger_product->get_image( 'woocommerce_thumbnail' ) ); ?></div><?php endif; ?>
										<div class="wcsb-product-info"><strong><?php echo esc_html( $wcsb_trigger_product->get_name() ); ?></strong><span><?php echo wp_kses_post( $wcsb_trigger_product->get_price_html() ); ?></span><?php $wcsb_render_attributes( $wcsb_trigger_product, 'wcsb-trigger-variation' ); ?></div>
									</div>
								<?php endif; ?>

								<?php foreach ( $wcsb_items as $wcsb_index => $wcsb_row ) :
									$wcsb_offer_product = wc_get_product( absint( $wcsb_row['product_id'] ) );
									if ( ! $wcsb_offer_product ) {
										continue;
									}
								?>
									<?php if ( ! empty( $wcsb_data['include_trigger'] ) || $wcsb_index > 0 ) : ?><div class="wcsb-connector"><span>+</span></div><?php endif; ?>
									<div class="wcsb-product-row wcsb-offer-row" data-index="<?php echo esc_attr( $wcsb_index ); ?>" data-product-id="<?php echo esc_attr( $wcsb_offer_product->get_id() ); ?>">
										<?php if ( ! empty( $wcsb_data['show_images'] ) ) : ?><div class="wcsb-product-image"><?php echo wp_kses_post( $wcsb_offer_product->get_image( 'woocommerce_thumbnail' ) ); ?></div><?php endif; ?>
										<div class="wcsb-product-info"><strong><?php echo esc_html( $wcsb_offer_product->get_name() ); ?><?php if ( absint( $wcsb_row['qty'] ) > 1 ) : ?> × <?php echo esc_html( absint( $wcsb_row['qty'] ) ); ?><?php endif; ?></strong><span><?php echo wp_kses_post( $wcsb_offer_product->get_price_html() ); ?></span><?php $wcsb_render_attributes( $wcsb_offer_product, 'wcsb-offer-variation' ); ?></div>
									</div>
								<?php endforeach; ?>
							</div>
						<?php endif; ?>
					</div>
				</div>
			<?php endforeach; ?>
		</div>

		<?php
		$wcsb_selected_tier = $wcsb_data['tiers'][0] ?? array( 'discount_type' => 'none', 'discount' => 0, 'qty' => 1 );
		$wcsb_selected_regular = WCSB_Utils::tier_regular_total( $wcsb_data, $wcsb_selected_tier, $wcsb_trigger_product );
		$wcsb_selected_final   = WCSB_Utils::discount_total( $wcsb_selected_regular, $wcsb_selected_tier['discount_type'], $wcsb_selected_tier['discount'] );
		$wcsb_selected_saving  = max( 0, $wcsb_selected_regular - $wcsb_selected_final );
		?>
		<?php if ( ! empty( $wcsb_data['show_total'] ) ) : ?>
			<div class="wcsb-bundle-total" data-total-container>
				<div class="wcsb-total-label"><span><?php esc_html_e( 'BUNDLE OFFER', 'bundlenexa-for-woocommerce' ); ?></span><strong><?php esc_html_e( 'Total', 'bundlenexa-for-woocommerce' ); ?></strong></div>
				<div class="wcsb-total-price"><del data-regular-total><?php echo wp_kses_post( wc_price( $wcsb_selected_regular ) ); ?></del><strong data-final-total><?php echo wp_kses_post( wc_price( $wcsb_selected_final ) ); ?></strong></div>
				<?php if ( ! empty( $wcsb_data['show_savings'] ) ) : ?>
					<?php /* translators: %s: formatted currency amount saved by the customer. */ ?>
					<small data-saving-total><?php echo esc_html( sprintf( __( 'Save %s', 'bundlenexa-for-woocommerce' ), wp_strip_all_tags( wc_price( $wcsb_selected_saving ) ) ) ); ?></small>
				<?php endif; ?>
			</div>
		<?php endif; ?>

		<div class="wcsb-form-error" role="alert" aria-live="polite"></div>
		<button type="submit" class="wcsb-add-button"><?php echo esc_html( $wcsb_data['cta_text'] ?: __( 'Add Bundle to Cart', 'bundlenexa-for-woocommerce' ) ); ?></button>
	</form>
</div>
