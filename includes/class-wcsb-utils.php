<?php
/**
 * Utility helpers.
 *
 * @package WCSB
 */

defined( 'ABSPATH' ) || exit;

final class WCSB_Utils {
	const META_KEY = '_wcsb_campaign';
	const CPT      = 'wcsb_campaign';

	public static function defaults() {
		return array(
			'campaign_type'         => 'product_bundle',
			'display_style'         => 'in_page',
			'placement'             => 'before',
			'popup_animation'       => 'zoom',
			'popup_delay'           => 0,
			'trigger_mode'          => 'specific',
			'trigger_products'      => array(),
			'include_trigger'       => 1,
			'tiers'                => array(
				array(
					'label'         => __( 'Buy 1', 'bundlenexa-for-woocommerce' ),
					'qty'           => 1,
					'discount_type' => 'none',
					'discount'      => 0,
					'badge'         => '',
					'image_id'      => 0,
					'items'         => array(),
				),
				array(
					'label'         => __( 'Buy 2', 'bundlenexa-for-woocommerce' ),
					'qty'           => 2,
					'discount_type' => 'percent',
					'discount'      => 10,
					'badge'         => __( 'Save 10%', 'bundlenexa-for-woocommerce' ),
					'image_id'      => 0,
					'items'         => array(),
				),
				array(
					'label'         => __( 'Buy 3', 'bundlenexa-for-woocommerce' ),
					'qty'           => 3,
					'discount_type' => 'percent',
					'discount'      => 15,
					'badge'         => __( 'Best value', 'bundlenexa-for-woocommerce' ),
					'image_id'      => 0,
					'items'         => array(),
				),
			),
			'campaign_title'       => __( 'Buy this bundle and save', 'bundlenexa-for-woocommerce' ),
			'campaign_subheading'  => '',
			'cta_text'             => __( 'Add Bundle to Cart', 'bundlenexa-for-woocommerce' ),
			'free_shipping'        => 0,
			'timer_enabled'        => 0,
			'start_mode'           => 'now',
			'start_datetime'       => '',
			'end_datetime'         => '',
			'animated_atc'         => 1,
			'show_images'          => 1,
			'show_savings'         => 1,
			'show_total'           => 1,
			'accent_color'         => '#0a9f6e',
			'button_color'         => '#111827',
			'button_text_color'    => '#ffffff',
			'card_background'      => '#ffffff',
			'soft_background'      => '#f5f8f7',
			'border_color'         => '#d9e2df',
			'border_radius'        => 12,
			'floating_text'        => __( 'View Bundle Offer', 'bundlenexa-for-woocommerce' ),
			'floating_position'    => 'bottom_right',
		);
	}

	public static function get_campaign( $campaign_id ) {
		$data = get_post_meta( $campaign_id, self::META_KEY, true );
		if ( ! is_array( $data ) ) {
			$data = array();
		}
		$data = wp_parse_args( $data, self::defaults() );

		// Migrate the original v1 data model to tier-specific bundle components.
		if ( ! empty( $data['offer_products'] ) && empty( array_filter( (array) $data['tiers'], static function( $tier ) {
			return ! empty( $tier['items'] );
		} ) ) ) {
			foreach ( $data['tiers'] as $index => $tier ) {
				$data['tiers'][ $index ]['items'] = array_values( (array) $data['offer_products'] );
				if ( isset( $data['bundle_discount_type'] ) && 'product_bundle' === $data['campaign_type'] ) {
					$data['tiers'][ $index ]['discount_type'] = $data['bundle_discount_type'];
					$data['tiers'][ $index ]['discount']      = (float) $data['bundle_discount'];
				}
			}
		}

		foreach ( $data['tiers'] as $index => $tier ) {
			$data['tiers'][ $index ] = wp_parse_args(
				is_array( $tier ) ? $tier : array(),
				array(
					'label'         => '',
					'qty'           => 1,
					'discount_type' => 'none',
					'discount'      => 0,
					'badge'         => '',
					'image_id'      => 0,
					'items'         => array(),
				)
			);
		}

		return $data;
	}

	public static function is_campaign_active( $campaign_id, $data = null ) {
		$post = get_post( $campaign_id );
		if ( ! $post || 'publish' !== $post->post_status ) {
			return false;
		}
		$data = is_array( $data ) ? $data : self::get_campaign( $campaign_id );
		$now  = current_datetime()->getTimestamp();
		if ( 'scheduled' === $data['start_mode'] && ! empty( $data['start_datetime'] ) ) {
			$start = self::local_datetime_timestamp( $data['start_datetime'] );
			if ( $start && $now < $start ) {
				return false;
			}
		}
		if ( ! empty( $data['end_datetime'] ) ) {
			$end = self::local_datetime_timestamp( $data['end_datetime'] );
			if ( $end && $now > $end ) {
				return false;
			}
		}
		return true;
	}

	public static function product_matches_campaign( $product_id, $data ) {
		if ( 'all' === $data['trigger_mode'] ) {
			return true;
		}
		$ids = array_map( 'absint', (array) $data['trigger_products'] );
		return in_array( absint( $product_id ), $ids, true );
	}

	public static function campaigns_for_product( $product_id ) {
		$ids = get_posts(
			array(
				'post_type'      => self::CPT,
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'orderby'        => 'menu_order date',
				'order'          => 'ASC',
			)
		);
		$out = array();
		foreach ( $ids as $id ) {
			$data = self::get_campaign( $id );
			if ( self::is_campaign_active( $id, $data ) && self::product_matches_campaign( $product_id, $data ) ) {
				$out[ $id ] = $data;
			}
		}
		return $out;
	}

	public static function get_wc_product_from_context() {
		global $product;
		if ( $product instanceof WC_Product ) {
			return $product;
		}
		$product_id = get_queried_object_id();
		return $product_id ? wc_get_product( $product_id ) : false;
	}

	public static function discount_total( $regular, $type, $value ) {
		$regular = max( 0, (float) $regular );
		$value   = max( 0, (float) $value );
		if ( 'percent' === $type ) {
			return max( 0, $regular * ( 1 - min( 100, $value ) / 100 ) );
		}
		if ( 'fixed' === $type ) {
			return max( 0, $regular - $value );
		}
		return $regular;
	}

	public static function local_datetime_timestamp( $value ) {
		if ( empty( $value ) ) {
			return 0;
		}
		try {
			$date = new DateTimeImmutable( $value, wp_timezone() );
			return $date->getTimestamp();
		} catch ( Exception $e ) {
			return 0;
		}
	}

	public static function format_local_datetime( $value ) {
		$timestamp = self::local_datetime_timestamp( $value );
		return $timestamp ? wp_date( 'Y-m-d\\TH:i', $timestamp, wp_timezone() ) : '';
	}

	public static function tier_items( $data, $tier ) {
		$items = array();
		if ( 'quantity_break' === $data['campaign_type'] ) {
			$qty = max( 1, absint( $tier['qty'] ?? 1 ) );
			return array(
				array(
					'product_id' => 0,
					'qty'        => $qty,
				)
			);
		}
		foreach ( (array) ( $tier['items'] ?? array() ) as $item ) {
			$product_id = absint( $item['product_id'] ?? 0 );
			if ( $product_id ) {
				$items[] = array(
					'product_id' => $product_id,
					'qty'        => max( 1, absint( $item['qty'] ?? 1 ) ),
				);
			}
		}
		return $items;
	}

	public static function tier_regular_total( $data, $tier, $trigger_product = false ) {
		$total = 0.0;
		if ( 'quantity_break' === $data['campaign_type'] ) {
			if ( ! $trigger_product ) {
				return 0;
			}
			$total = (float) $trigger_product->get_price() * max( 1, absint( $tier['qty'] ?? 1 ) );
			return $total;
		}
		if ( ! empty( $data['include_trigger'] ) && $trigger_product ) {
			$total += (float) $trigger_product->get_price();
		}
		foreach ( self::tier_items( $data, $tier ) as $item ) {
			$product = wc_get_product( $item['product_id'] );
			if ( $product ) {
				$total += (float) $product->get_price() * $item['qty'];
			}
		}
		return $total;
	}
}
