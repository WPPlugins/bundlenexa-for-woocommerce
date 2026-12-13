<?php
/** In-page campaign. @package WCSB */
defined( 'ABSPATH' ) || exit;
?>
<div class="wcsb-campaign wcsb-in-page" id="wcsb-campaign-<?php echo esc_attr( $wcsb_campaign_id ); ?>">
	<?php include WCSB_PATH . 'templates/frontend/campaign-card.php'; ?>
</div>
