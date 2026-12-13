<?php
/** Popup campaign. @package WCSB */
defined( 'ABSPATH' ) || exit;
?>
<div class="wcsb-modal" id="wcsb-modal-<?php echo esc_attr( $wcsb_campaign_id ); ?>" data-delay="<?php echo esc_attr( absint( $wcsb_data['popup_delay'] ) * 1000 ); ?>" data-animation="<?php echo esc_attr( $wcsb_data['popup_animation'] ); ?>" aria-hidden="true">
	<div class="wcsb-modal-backdrop" data-wcsb-close></div>
	<div class="wcsb-modal-dialog" role="dialog" aria-modal="true" aria-label="<?php echo esc_attr( $wcsb_data['campaign_title'] ); ?>">
		<button type="button" class="wcsb-modal-close" data-wcsb-close aria-label="<?php esc_attr_e( 'Close', 'bundlenexa-for-woocommerce' ); ?>">×</button>
		<?php include WCSB_PATH . 'templates/frontend/campaign-card.php'; ?>
	</div>
</div>
