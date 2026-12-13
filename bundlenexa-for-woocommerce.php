<?php
/**
 * Plugin Name: BundleNexa for WooCommerce
 * Plugin URI:  https://github.com/Mehedi-Hasan4
 * Description: Create quantity-break and product-bundle campaigns for WooCommerce with variable product support, discounts, scheduling, countdowns, popups and floating offers.
 * Version:     1.0.0
 * Author:      Md Mehedi Hasan
 * Author URI:  https://github.com/Mehedi-Hasan4
 * License:     GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: bundlenexa-for-woocommerce
 * Requires at least: 6.4
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce
 * WC requires at least: 8.0
 * WC tested up to: 11.1
 */

defined( 'ABSPATH' ) || exit;

define( 'WCSB_VERSION', '1.0.0' );
define( 'WCSB_FILE', __FILE__ );
define( 'WCSB_PATH', plugin_dir_path( __FILE__ ) );
define( 'WCSB_URL', plugin_dir_url( __FILE__ ) );

require_once WCSB_PATH . 'includes/class-wcsb-utils.php';
require_once WCSB_PATH . 'includes/class-wcsb-post-type.php';
require_once WCSB_PATH . 'includes/class-wcsb-admin.php';
require_once WCSB_PATH . 'includes/class-wcsb-ajax.php';
require_once WCSB_PATH . 'includes/class-wcsb-cart.php';
require_once WCSB_PATH . 'includes/class-wcsb-frontend.php';
require_once WCSB_PATH . 'includes/class-wcsb-plugin.php';

register_activation_hook( __FILE__, array( 'WCSB_Plugin', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'WCSB_Plugin', 'deactivate' ) );

add_action( 'plugins_loaded', static function() {
	WCSB_Plugin::instance();
} );
