<?php
/**
 * Main plugin bootstrap.
 *
 * @package WCSB
 */

defined( 'ABSPATH' ) || exit;

final class WCSB_Plugin {
	/** @var WCSB_Plugin|null */
	private static $instance = null;

	/**
	 * Get plugin instance.
	 *
	 * @return WCSB_Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'before_woocommerce_init', array( $this, 'declare_hpos_compatibility' ) );

		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action( 'admin_notices', array( $this, 'woocommerce_missing_notice' ) );
			return;
		}

		new WCSB_Post_Type();
		new WCSB_Admin();
		new WCSB_Ajax();
		new WCSB_Cart();
		new WCSB_Frontend();
	}


	public function declare_hpos_compatibility() {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', WCSB_FILE, true );
		}
	}

	public function woocommerce_missing_notice() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		echo '<div class="notice notice-error"><p>' . esc_html__( 'BundleNexa for WooCommerce requires WooCommerce to be installed and active.', 'bundlenexa-for-woocommerce' ) . '</p></div>';
	}

	public static function activate() {
		WCSB_Post_Type::register();
		flush_rewrite_rules();
	}

	public static function deactivate() {
		flush_rewrite_rules();
	}
}
