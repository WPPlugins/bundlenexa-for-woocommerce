<?php
/**
 * Cart and order integration.
 *
 * @package WCSB
 */

defined( 'ABSPATH' ) || exit;

final class WCSB_Cart {
	public function __construct() {
		add_action( 'wp_loaded', array( $this, 'handle_add_bundle' ), 20 );
		add_action( 'woocommerce_before_calculate_totals', array( $this, 'apply_prices' ), 20 );
		add_filter( 'woocommerce_get_item_data', array( $this, 'display_cart_item_data' ), 10, 2 );
		add_action( 'woocommerce_checkout_create_order_line_item', array( $this, 'order_item_meta' ), 10, 4 );
		add_filter( 'woocommerce_package_rates', array( $this, 'maybe_free_shipping' ), 20, 2 );
		add_filter( 'woocommerce_cart_item_quantity', array( $this, 'lock_bundle_quantity' ), 10, 3 );
		add_action( 'woocommerce_remove_cart_item', array( $this, 'remove_bundle_group' ), 10, 2 );
	}

	public function handle_add_bundle() {
		if ( empty( $_POST['wcsb_action'] ) || 'add_bundle' !== sanitize_key( wp_unslash( $_POST['wcsb_action'] ) ) ) {
			return;
		}
		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			return;
		}

		$campaign_id = absint( $_POST['wcsb_campaign_id'] ?? 0 );
		$nonce       = sanitize_text_field( wp_unslash( $_POST['wcsb_nonce'] ?? '' ) );
		if ( ! $campaign_id || ! wp_verify_nonce( $nonce, 'wcsb_add_' . $campaign_id ) ) {
			wc_add_notice( __( 'Invalid bundle request. Please refresh and try again.', 'bundlenexa-for-woocommerce' ), 'error' );
			return;
		}

		$data = WCSB_Utils::get_campaign( $campaign_id );
		if ( ! WCSB_Utils::is_campaign_active( $campaign_id, $data ) ) {
			wc_add_notice( __( 'This bundle campaign is not currently available.', 'bundlenexa-for-woocommerce' ), 'error' );
			return;
		}

		$trigger_product_id = absint( $_POST['wcsb_trigger_product_id'] ?? 0 );
		if ( ! $trigger_product_id || ! WCSB_Utils::product_matches_campaign( $trigger_product_id, $data ) ) {
			wc_add_notice( __( 'This product is not eligible for the selected bundle.', 'bundlenexa-for-woocommerce' ), 'error' );
			return;
		}

		$tier_index = absint( $_POST['wcsb_tier'] ?? 0 );
		if ( empty( $data['tiers'][ $tier_index ] ) ) {
			wc_add_notice( __( 'Invalid bundle offer.', 'bundlenexa-for-woocommerce' ), 'error' );
			return;
		}
		$tier = $data['tiers'][ $tier_index ];

		$components = array();
		$discount_type = $tier['discount_type'] ?? 'none';
		$discount_value = (float) ( $tier['discount'] ?? 0 );

		if ( 'quantity_break' === $data['campaign_type'] ) {
			$qty = max( 1, absint( $tier['qty'] ?? 1 ) );
			for ( $unit = 0; $unit < $qty; $unit++ ) {
				$components[] = array(
					'product_id'   => $trigger_product_id,
					'variation_id' => absint( $_POST[ 'wcsb_unit_variation_' . $unit ] ?? 0 ),
					'qty'          => 1,
				);
			}
		} else {
			if ( ! empty( $data['include_trigger'] ) ) {
				$components[] = array(
					'product_id'   => $trigger_product_id,
					'variation_id' => absint( $_POST['wcsb_trigger_variation'] ?? 0 ),
					'qty'          => 1,
				);
			}
			foreach ( (array) ( $tier['items'] ?? array() ) as $index => $row ) {
				$product_id = absint( $row['product_id'] ?? 0 );
				if ( ! $product_id ) {
					continue;
				}
				$components[] = array(
					'product_id'   => $product_id,
					'variation_id' => absint( $_POST[ 'wcsb_tier_variation_' . $index ] ?? 0 ),
					'qty'          => max( 1, absint( $row['qty'] ?? 1 ) ),
				);
			}
		}

		if ( empty( $components ) ) {
			wc_add_notice( __( 'This bundle contains no products.', 'bundlenexa-for-woocommerce' ), 'error' );
			return;
		}

		$prepared = array();
		$regular_total = 0.0;
		foreach ( $components as $component ) {
			$product = wc_get_product( $component['product_id'] );
			if ( ! $product ) {
				wc_add_notice( __( 'A bundle product could not be found.', 'bundlenexa-for-woocommerce' ), 'error' );
				return;
			}

			$variation_id = absint( $component['variation_id'] );
			$purchasable  = $product;
			$attributes   = array();

			if ( $product->is_type( 'variable' ) ) {
				$variation = $variation_id ? wc_get_product( $variation_id ) : false;
				if ( ! $variation || (int) $variation->get_parent_id() !== (int) $product->get_id() ) {
					/* translators: %s: product name requiring a variation selection. */
					wc_add_notice( sprintf( __( 'Please choose a variation for %s.', 'bundlenexa-for-woocommerce' ), $product->get_name() ), 'error' );
					return;
				}
				$purchasable = $variation;
				$attributes  = $variation->get_variation_attributes();
			} else {
				$variation_id = 0;
			}

			$qty = max( 1, absint( $component['qty'] ) );
			if ( ! $purchasable->is_purchasable() || ! $purchasable->is_in_stock() || ! $purchasable->has_enough_stock( $qty ) ) {
				/* translators: %s: product name that cannot be purchased in the requested quantity. */
				wc_add_notice( sprintf( __( '%s is not available in the requested quantity.', 'bundlenexa-for-woocommerce' ), $purchasable->get_name() ), 'error' );
				return;
			}

			$unit_price = (float) $purchasable->get_price();
			$regular_total += $unit_price * $qty;
			$prepared[] = array(
				'product_id'   => $product->get_id(),
				'variation_id' => $variation_id,
				'qty'          => $qty,
				'attributes'   => $attributes,
				'unit_price'   => $unit_price,
			);
		}

		$final_total = WCSB_Utils::discount_total( $regular_total, $discount_type, $discount_value );
		$factor      = $regular_total > 0 ? $final_total / $regular_total : 1;
		$group       = wp_generate_uuid4();
		$added_keys  = array();

		foreach ( $prepared as $item ) {
			$cart_item_data = array(
				'wcsb_campaign_id'     => $campaign_id,
				'wcsb_tier'            => $tier_index,
				'wcsb_group'           => $group,
				'wcsb_original_unit'   => $item['unit_price'],
				'wcsb_discounted_unit' => max( 0, $item['unit_price'] * $factor ),
				'wcsb_free_shipping'   => ! empty( $data['free_shipping'] ) ? 1 : 0,
				'wcsb_bundle_qty'      => $item['qty'],
				'wcsb_unique'          => md5( $group . '|' . $item['product_id'] . '|' . $item['variation_id'] . '|' . wp_rand() ),
			);
			$key = WC()->cart->add_to_cart( $item['product_id'], $item['qty'], $item['variation_id'], $item['attributes'], $cart_item_data );
			if ( ! $key ) {
				foreach ( $added_keys as $added_key ) {
					WC()->cart->remove_cart_item( $added_key );
				}
				wc_add_notice( __( 'The bundle could not be added to the cart.', 'bundlenexa-for-woocommerce' ), 'error' );
				return;
			}
			$added_keys[] = $key;
		}

		wc_add_notice( __( 'Bundle added to cart.', 'bundlenexa-for-woocommerce' ), 'success' );
		wp_safe_redirect( wc_get_cart_url() );
		exit;
	}

	public function apply_prices( $cart ) {
		if ( is_admin() && ! defined( 'DOING_AJAX' ) ) {
			return;
		}
		foreach ( $cart->get_cart() as $item ) {
			if ( isset( $item['wcsb_discounted_unit'] ) && $item['data'] instanceof WC_Product ) {
				$item['data']->set_price( max( 0, (float) $item['wcsb_discounted_unit'] ) );
			}
		}
	}

	public function display_cart_item_data( $item_data, $cart_item ) {
		if ( empty( $cart_item['wcsb_campaign_id'] ) ) {
			return $item_data;
		}
		$item_data[] = array(
			'key'   => __( 'Bundle', 'bundlenexa-for-woocommerce' ),
			'value' => get_the_title( absint( $cart_item['wcsb_campaign_id'] ) ),
		);
		$item_data[] = array(
			'key'   => __( 'Offer', 'bundlenexa-for-woocommerce' ),
			'value' => (string) ( absint( $cart_item['wcsb_tier'] ?? 0 ) + 1 ),
		);
		return $item_data;
	}

	public function order_item_meta( $item, $cart_item_key, $values, $order ) {
		if ( empty( $values['wcsb_campaign_id'] ) ) {
			return;
		}
		$item->add_meta_data( __( 'Bundle', 'bundlenexa-for-woocommerce' ), get_the_title( absint( $values['wcsb_campaign_id'] ) ), true );
		$item->add_meta_data( __( 'Bundle Offer', 'bundlenexa-for-woocommerce' ), absint( $values['wcsb_tier'] ?? 0 ) + 1, true );
		$item->add_meta_data( '_wcsb_campaign_id', absint( $values['wcsb_campaign_id'] ), true );
		$item->add_meta_data( '_wcsb_group', sanitize_text_field( $values['wcsb_group'] ?? '' ), true );
	}

	public function lock_bundle_quantity( $html, $cart_item_key, $cart_item ) {
		if ( empty( $cart_item['wcsb_campaign_id'] ) ) {
			return $html;
		}
		return '<span class="wcsb-cart-quantity">' . esc_html( (string) absint( $cart_item['quantity'] ) ) . '</span>';
	}

	public function remove_bundle_group( $cart_item_key, $cart ) {
		static $syncing = false;
		if ( $syncing ) {
			return;
		}
		$source = $cart->cart_contents[ $cart_item_key ] ?? ( $cart->removed_cart_contents[ $cart_item_key ] ?? array() );
		if ( empty( $source['wcsb_group'] ) ) {
			return;
		}
		$group = $source['wcsb_group'];
		$syncing = true;
		foreach ( array_keys( $cart->cart_contents ) as $key ) {
			if ( $key === $cart_item_key ) {
				continue;
			}
			if ( isset( $cart->cart_contents[ $key ]['wcsb_group'] ) && $group === $cart->cart_contents[ $key ]['wcsb_group'] ) {
				$cart->remove_cart_item( $key );
			}
		}
		$syncing = false;
	}

	public function maybe_free_shipping( $rates, $package ) {
		$qualifies = false;
		foreach ( (array) ( $package['contents'] ?? array() ) as $item ) {
			if ( ! empty( $item['wcsb_free_shipping'] ) ) {
				$qualifies = true;
				break;
			}
		}
		if ( ! $qualifies ) {
			return $rates;
		}
		foreach ( $rates as $rate ) {
			if ( ! is_object( $rate ) || ! method_exists( $rate, 'set_cost' ) ) {
				continue;
			}
			$rate->set_cost( 0 );
			if ( method_exists( $rate, 'get_taxes' ) && method_exists( $rate, 'set_taxes' ) ) {
				$taxes = array();
				foreach ( (array) $rate->get_taxes() as $tax_id => $tax ) {
					$taxes[ $tax_id ] = 0;
				}
				$rate->set_taxes( $taxes );
			}
		}
		return $rates;
	}
}
