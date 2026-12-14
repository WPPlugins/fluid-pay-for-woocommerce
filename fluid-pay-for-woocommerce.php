<?php
/**
 * Plugin Name: Fluid Pay for WooCommerce
 * Description: Accept card and ACH payments in WooCommerce through Fluid Pay.
 * Version: 1.0.0
 * Author: Fluid Pay
 * Author URI: https://www.fluidpay.com
 * Requires PHP: 8.1
 * Requires at least: 6.9
 * Requires Plugins: woocommerce
 * WC requires at least: 9.0
 * WC tested up to: 11.3
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 *
 * Text Domain: fluid-pay-for-woocommerce
 */

use Automattic\WooCommerce\Utilities\FeaturesUtil;
use FpPmGwWc\Container;
use FpPmGwWc\Install;
use FpPmGwWc\Plugin;

defined( 'ABSPATH' ) || exit;

define( 'FPPMGWWC_PLUGIN_FILE', __FILE__ );

require 'autoload.php';

// Declares HPOS (custom order tables) compatibility - the plugin only ever touches orders through
// WC_Order's own CRUD methods, never legacy post meta directly, so this is accurate as-is.
add_action( 'before_woocommerce_init', function() {
	if ( class_exists( FeaturesUtil::class ) ) {
		FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__ );
	}
} );

( static function (): void {
	$active_plugins = (array) apply_filters( 'active_plugins', get_option( 'active_plugins', [] ) );

	if ( is_multisite() ) {
		$active_plugins = array_merge( $active_plugins, array_keys( (array) get_site_option( 'active_sitewide_plugins', [] ) ) );
	}

	if ( ! in_array( 'woocommerce/woocommerce.php', $active_plugins, true ) ) {
		return;
	}

	register_activation_hook( __FILE__, static function (): void {
		$install        = new Install( new Container() );
		$updates        = $install->get_all_updates();
		$db_version_key = $install->get_db_version_key();

		if ( ! get_option( $db_version_key ) ) {
			update_option( $db_version_key, array_keys( $updates )[ count( $updates ) - 1 ] );
		}
	} );

	( new Plugin( new Container() ) )->init();
} )();
