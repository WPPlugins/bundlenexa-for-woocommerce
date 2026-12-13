<?php
/**
 * Campaign post type.
 *
 * @package WCSB
 */

defined( 'ABSPATH' ) || exit;

final class WCSB_Post_Type {
	public function __construct() {
		add_action( 'init', array( __CLASS__, 'register' ) );
	}

	public static function register() {
		register_post_type(
			WCSB_Utils::CPT,
			array(
				'labels' => array(
					'name'               => __( 'Bundle Offers', 'bundlenexa-for-woocommerce' ),
					'singular_name'      => __( 'Bundle Offer', 'bundlenexa-for-woocommerce' ),
					'add_new'            => __( 'Add New', 'bundlenexa-for-woocommerce' ),
					'add_new_item'       => __( 'Add New Bundle Campaign', 'bundlenexa-for-woocommerce' ),
					'edit_item'          => __( 'Edit Bundle Campaign', 'bundlenexa-for-woocommerce' ),
					'new_item'           => __( 'New Bundle Campaign', 'bundlenexa-for-woocommerce' ),
					'all_items'          => __( 'All Campaigns', 'bundlenexa-for-woocommerce' ),
					'search_items'       => __( 'Search Campaigns', 'bundlenexa-for-woocommerce' ),
					'not_found'          => __( 'No campaigns found.', 'bundlenexa-for-woocommerce' ),
					'not_found_in_trash' => __( 'No campaigns found in Trash.', 'bundlenexa-for-woocommerce' ),
				),
				'public'              => false,
				'show_ui'             => true,
				'show_in_menu'        => 'woocommerce',
				'menu_icon'           => 'dashicons-products',
				'supports'            => array( 'title', 'page-attributes' ),
				'capability_type'     => 'post',
				'capabilities'        => array(
					'edit_post'              => 'manage_woocommerce',
					'read_post'              => 'manage_woocommerce',
					'delete_post'            => 'manage_woocommerce',
					'edit_posts'             => 'manage_woocommerce',
					'edit_others_posts'      => 'manage_woocommerce',
					'publish_posts'          => 'manage_woocommerce',
					'read_private_posts'     => 'manage_woocommerce',
					'delete_posts'           => 'manage_woocommerce',
					'delete_private_posts'   => 'manage_woocommerce',
					'delete_published_posts' => 'manage_woocommerce',
					'delete_others_posts'    => 'manage_woocommerce',
					'edit_private_posts'     => 'manage_woocommerce',
					'edit_published_posts'   => 'manage_woocommerce',
				),
				'map_meta_cap'        => false,
				'show_in_rest'        => false,
			)
		);
	}
}
