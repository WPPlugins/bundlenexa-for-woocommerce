<?php
/** Floating campaign. @package WCSB */
defined( 'ABSPATH' ) || exit;
$wcsb_floating_positions = array( 'top_left', 'top_center', 'top_right', 'middle_left', 'middle_right', 'bottom_left', 'bottom_center', 'bottom_right' );
$wcsb_floating_position = in_array( $wcsb_data['floating_position'] ?? 'bottom_right', $wcsb_floating_positions, true ) ? $wcsb_data['floating_position'] : 'bottom_right';
?>
<button type="button" class="wcsb-floating-trigger wcsb-floating-position-<?php echo esc_attr( $wcsb_floating_position ); ?>" data-wcsb-open="wcsb-modal-<?php echo esc_attr( $wcsb_campaign_id ); ?>" data-accent="<?php echo esc_attr( $wcsb_data['accent_color'] ); ?>" data-button="<?php echo esc_attr( $wcsb_data['button_color'] ); ?>" data-button-text="<?php echo esc_attr( $wcsb_data['button_text_color'] ); ?>"><?php echo esc_html( $wcsb_data['floating_text'] ?: __( 'View Bundle Offer', 'bundlenexa-for-woocommerce' ) ); ?></button>
<div class="wcsb-modal" id="wcsb-modal-<?php echo esc_attr( $wcsb_campaign_id ); ?>" data-delay="-1" data-animation="<?php echo esc_attr( $wcsb_data['popup_animation'] ); ?>" aria-hidden="true">
	<div class="wcsb-modal-backdrop" data-wcsb-close></div>
	<div class="wcsb-modal-dialog" role="dialog" aria-modal="true" aria-label="<?php echo esc_attr( $wcsb_data['campaign_title'] ); ?>">
		<button type="button" class="wcsb-modal-close" data-wcsb-close aria-label="<?php esc_attr_e( 'Close', 'bundlenexa-for-woocommerce' ); ?>">×</button>
		<?php include WCSB_PATH . 'templates/frontend/campaign-card.php'; ?>
	</div>
</div>
