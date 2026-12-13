<?php
/**
 * Uninstall handler.
 *
 * Campaign posts are intentionally preserved so uninstalling the plugin does
 * not silently destroy store configuration. Site owners may delete campaign
 * posts from WordPress before uninstalling if they want the data removed.
 *
 * @package WCSB
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;
