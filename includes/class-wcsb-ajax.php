<?php
/**
 * AJAX handlers.
 *
 * @package WCSB
 */

defined( 'ABSPATH' ) || exit;

final class WCSB_Ajax {
	public function __construct() {
		add_action( 'wp_ajax_wcsb_resolve_variation', array( $this, 'resolve_variation' ) );
		add_action( 'wp_ajax_nopriv_wcsb_resolve_variation', array( $this, 'resolve_variation' ) );
	}

	public function resolve_variation() {
		check_ajax_referer( 'wcsb_frontend', 'nonce' );
		$product_id = absint( $_POST['product_id'] ?? 0 );
		$attrs = filter_input( INPUT_POST, 'attributes', FILTER_DEFAULT, FILTER_REQUIRE_ARRAY );
		$attrs = is_array( $attrs ) ? map_deep( $attrs, 'wc_clean' ) : array();
		$product    = wc_get_product( $product_id );

		if ( ! $product || ! $product->is_type( 'variable' ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid variable product.', 'bundlenexa-for-woocommerce' ) ) );
		}

		$clean = array();
		foreach ( $attrs as $key => $value ) {
			$key = sanitize_title( $key );
			if ( 0 !== strpos( $key, 'attribute_' ) ) {
				$key = 'attribute_' . $key;
			}
			$clean[ $key ] = wc_clean( $value );
		}

		$data_store   = WC_Data_Store::load( 'product' );
		$variation_id = $data_store->find_matching_product_variation( $product, $clean );
		$variation    = $variation_id ? wc_get_product( $variation_id ) : false;

		if ( ! $variation || ! $variation->is_purchasable() || ! $variation->is_in_stock() ) {
			wp_send_json_error( array( 'message' => __( 'No purchasable matching variation was found.', 'bundlenexa-for-woocommerce' ) ) );
		}

		wp_send_json_success(
			array(
				'variation_id' => $variation_id,
				'attributes'   => $variation->get_variation_attributes(),
			)
		);
	}
}
