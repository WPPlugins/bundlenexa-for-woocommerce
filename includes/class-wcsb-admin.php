<?php
/**
 * Admin campaign builder.
 *
 * @package WCSB
 */

defined( 'ABSPATH' ) || exit;

final class WCSB_Admin {
	public function __construct() {
		add_action( 'add_meta_boxes_' . WCSB_Utils::CPT, array( $this, 'add_meta_box' ) );
		add_action( 'save_post_' . WCSB_Utils::CPT, array( $this, 'save_campaign' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_filter( 'manage_' . WCSB_Utils::CPT . '_posts_columns', array( $this, 'columns' ) );
		add_action( 'manage_' . WCSB_Utils::CPT . '_posts_custom_column', array( $this, 'column_content' ), 10, 2 );
		add_filter( 'plugin_action_links_' . plugin_basename( WCSB_FILE ), array( $this, 'plugin_links' ) );
	}

	public function add_meta_box() {
		add_meta_box(
			'wcsb_campaign_builder',
			__( 'Bundle Campaign Builder', 'bundlenexa-for-woocommerce' ),
			array( $this, 'render_builder' ),
			WCSB_Utils::CPT,
			'normal',
			'high'
		);
	}

	public function render_builder( $post ) {
		$wcsb_post = $post;
		$wcsb_data = WCSB_Utils::get_campaign( $post->ID );
		wp_nonce_field( 'wcsb_save_campaign', 'wcsb_nonce' );
		include WCSB_PATH . 'templates/admin/campaign-builder.php';
	}

	public function enqueue_assets( $hook ) {
		$screen = get_current_screen();
		if ( ! $screen || WCSB_Utils::CPT !== $screen->post_type ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_style( 'woocommerce_admin_styles' );
		wp_enqueue_script( 'wc-enhanced-select' );
		wp_enqueue_style( 'wcsb-admin', WCSB_URL . 'assets/css/admin.css', array(), WCSB_VERSION );
		wp_enqueue_script( 'wcsb-admin', WCSB_URL . 'assets/js/admin.js', array( 'jquery', 'wc-enhanced-select' ), WCSB_VERSION, true );
		wp_localize_script(
			'wcsb-admin',
			'WCSB_ADMIN',
			array(
				'ajaxUrl'        => admin_url( 'admin-ajax.php' ),
				'productNonce'   => wp_create_nonce( 'search-products' ),
				'currencySymbol' => get_woocommerce_currency_symbol(),
				'chooseImage'    => __( 'Choose bundle image', 'bundlenexa-for-woocommerce' ),
				'useImage'       => __( 'Use image', 'bundlenexa-for-woocommerce' ),
			)
		);
	}

	public function save_campaign( $post_id, $post ) {
		if ( ! isset( $_POST['wcsb_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wcsb_nonce'] ) ), 'wcsb_save_campaign' ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$raw = isset( $_POST['wcsb'] ) && is_array( $_POST['wcsb'] ) ? map_deep( wp_unslash( $_POST['wcsb'] ), 'sanitize_text_field' ) : array();
		$clean = WCSB_Utils::defaults();

		$clean['campaign_type']      = in_array( $raw['campaign_type'] ?? '', array( 'product_bundle', 'quantity_break' ), true ) ? $raw['campaign_type'] : 'product_bundle';
		$clean['display_style']      = in_array( $raw['display_style'] ?? '', array( 'in_page', 'popup', 'floating' ), true ) ? $raw['display_style'] : 'in_page';
		$clean['placement']          = 'after' === ( $raw['placement'] ?? '' ) ? 'after' : 'before';
		$clean['popup_animation']    = in_array( $raw['popup_animation'] ?? '', array( 'zoom', 'fade', 'slide' ), true ) ? $raw['popup_animation'] : 'zoom';
		$clean['popup_delay']        = min( 120, max( 0, absint( $raw['popup_delay'] ?? 0 ) ) );
		$clean['floating_position']  = in_array( $raw['floating_position'] ?? '', array( 'top_left', 'top_center', 'top_right', 'middle_left', 'middle_right', 'bottom_left', 'bottom_center', 'bottom_right' ), true ) ? $raw['floating_position'] : 'bottom_right';
		$clean['trigger_mode']       = 'all' === ( $raw['trigger_mode'] ?? '' ) ? 'all' : 'specific';
		$clean['trigger_products']   = array_values( array_filter( array_map( 'absint', (array) ( $raw['trigger_products'] ?? array() ) ) ) );
		$clean['include_trigger']    = ! empty( $raw['include_trigger'] ) ? 1 : 0;
		$clean['campaign_title']     = sanitize_text_field( $raw['campaign_title'] ?? '' );
		$clean['campaign_subheading']= sanitize_text_field( $raw['campaign_subheading'] ?? '' );
		$clean['cta_text']           = sanitize_text_field( $raw['cta_text'] ?? '' );
		$clean['free_shipping']      = ! empty( $raw['free_shipping'] ) ? 1 : 0;
		$clean['timer_enabled']      = ! empty( $raw['timer_enabled'] ) ? 1 : 0;
		$clean['animated_atc']       = ! empty( $raw['animated_atc'] ) ? 1 : 0;
		$clean['show_images']        = ! empty( $raw['show_images'] ) ? 1 : 0;
		$clean['show_savings']       = ! empty( $raw['show_savings'] ) ? 1 : 0;
		$clean['show_total']         = ! empty( $raw['show_total'] ) ? 1 : 0;
		$clean['start_mode']         = 'scheduled' === ( $raw['start_mode'] ?? '' ) ? 'scheduled' : 'now';
		$clean['start_datetime']     = sanitize_text_field( $raw['start_datetime'] ?? '' );
		$clean['end_datetime']       = sanitize_text_field( $raw['end_datetime'] ?? '' );
		$clean['floating_text']      = sanitize_text_field( $raw['floating_text'] ?? '' );
		$clean['accent_color']       = self::sanitize_color( $raw['accent_color'] ?? '', '#0a9f6e' );
		$clean['button_color']       = self::sanitize_color( $raw['button_color'] ?? '', '#111827' );
		$clean['button_text_color']  = self::sanitize_color( $raw['button_text_color'] ?? '', '#ffffff' );
		$clean['card_background']    = self::sanitize_color( $raw['card_background'] ?? '', '#ffffff' );
		$clean['soft_background']    = self::sanitize_color( $raw['soft_background'] ?? '', '#f5f8f7' );
		$clean['border_color']       = self::sanitize_color( $raw['border_color'] ?? '', '#d9e2df' );
		$clean['border_radius']      = min( 30, max( 0, absint( $raw['border_radius'] ?? 12 ) ) );

		$clean['tiers'] = array();
		foreach ( (array) ( $raw['tiers'] ?? array() ) as $tier ) {
			$type = in_array( $tier['discount_type'] ?? '', array( 'none', 'percent', 'fixed' ), true ) ? $tier['discount_type'] : 'none';
			$items = array();
			foreach ( (array) ( $tier['items'] ?? array() ) as $item ) {
				$product_id = absint( $item['product_id'] ?? 0 );
				if ( $product_id ) {
					$items[] = array(
						'product_id' => $product_id,
						'qty'        => max( 1, absint( $item['qty'] ?? 1 ) ),
					);
				}
			}
			$clean['tiers'][] = array(
				'label'         => sanitize_text_field( $tier['label'] ?? '' ),
				'qty'           => max( 1, absint( $tier['qty'] ?? 1 ) ),
				'discount_type' => $type,
				'discount'      => max( 0, (float) ( $tier['discount'] ?? 0 ) ),
				'badge'         => sanitize_text_field( $tier['badge'] ?? '' ),
				'image_id'      => absint( $tier['image_id'] ?? 0 ),
				'items'         => $items,
			);
		}

		if ( empty( $clean['tiers'] ) ) {
			$clean['tiers'] = WCSB_Utils::defaults()['tiers'];
		}

		// Keep old keys for compatibility with sites upgrading from the first build.
		$clean['offer_products']        = array();
		$clean['bundle_discount_type']  = 'none';
		$clean['bundle_discount']       = 0;

		update_post_meta( $post_id, WCSB_Utils::META_KEY, $clean );
	}

	private static function sanitize_color( $value, $fallback ) {
		$value = sanitize_hex_color( $value );
		return $value ? $value : $fallback;
	}

	public function columns( $columns ) {
		$columns['wcsb_type']    = __( 'Type', 'bundlenexa-for-woocommerce' );
		$columns['wcsb_display'] = __( 'Display', 'bundlenexa-for-woocommerce' );
		$columns['wcsb_trigger'] = __( 'Trigger', 'bundlenexa-for-woocommerce' );
		return $columns;
	}

	public function column_content( $column, $post_id ) {
		$data = WCSB_Utils::get_campaign( $post_id );
		if ( 'wcsb_type' === $column ) {
			echo esc_html( 'quantity_break' === $data['campaign_type'] ? __( 'Quantity Break', 'bundlenexa-for-woocommerce' ) : __( 'Product Bundle', 'bundlenexa-for-woocommerce' ) );
		} elseif ( 'wcsb_display' === $column ) {
			echo esc_html( ucwords( str_replace( '_', ' ', $data['display_style'] ) ) );
		} elseif ( 'wcsb_trigger' === $column ) {
			/* translators: %d: number of products selected for the campaign trigger. */
			echo esc_html( 'all' === $data['trigger_mode'] ? __( 'All products', 'bundlenexa-for-woocommerce' ) : sprintf( _n( '%d product', '%d products', count( $data['trigger_products'] ), 'bundlenexa-for-woocommerce' ), count( $data['trigger_products'] ) ) );
		}
	}

	public function plugin_links( $links ) {
		$url = admin_url( 'edit.php?post_type=' . WCSB_Utils::CPT );
		array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Campaigns', 'bundlenexa-for-woocommerce' ) . '</a>' );
		return $links;
	}
}
