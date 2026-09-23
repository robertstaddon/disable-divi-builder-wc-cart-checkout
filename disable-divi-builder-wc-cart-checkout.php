<?php
/**
 * Plugin Name:       Disable Divi Builder on WC Cart & Checkout
 * Plugin URI:        https://github.com/robertstaddon/disable-divi-builder-wc-cart-checkout
 * Description:       Disables the Divi Visual Builder on WooCommerce cart and checkout pages (Divi 5).
 * Version:           1.0.2
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * Author:            Abundant Designs
 * Author URI:        https://www.abundantdesigns.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       ddbwcc
 * Update URI: https://manage.abundantdesigns.com/wp-json/update-server/disable-divi-builder-wc-cart-checkout/
 *
 * @package DDBWCC
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'DDBWCC_VERSION', '1.0.2' );
define( 'DDBWCC_PLUGIN_FILE', __FILE__ );
define( 'DDBWCC_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );

/**
 * Bootstrap the plugin after Divi Builder has initialized.
 *
 * Load order: et_builder_d5_enabled() is defined when the parent theme loads
 * builder-5.php; et_builder_fb_enabled_for_post() is defined in core.php when
 * Divi runs et_setup_builder() on init priority 0.
 */
function ddbwcc_bootstrap(): void {
	if ( ! class_exists( 'WooCommerce' ) ) {
		add_action(
			'admin_notices',
			static function (): void {
				printf(
					'<div class="notice notice-error is-dismissible"><p>%s</p></div>',
					esc_html__(
						'Disable Divi Builder on WC Cart & Checkout requires WooCommerce to be installed and active.',
						'ddbwcc'
					)
				);
			}
		);
		return;
	}

	$divi_5_active = ( function_exists( 'et_builder_d5_enabled' ) && et_builder_d5_enabled() )
		|| defined( 'ET_BUILDER_5_URI' );

	if ( ! $divi_5_active ) {
		add_action(
			'admin_notices',
			static function (): void {
				printf(
					'<div class="notice notice-error is-dismissible"><p>%s</p></div>',
					esc_html__(
						'Disable Divi Builder on WC Cart & Checkout requires the Divi theme (or child theme) with Divi 5 enabled.',
						'ddbwcc'
					)
				);
			}
		);
		return;
	}

	if ( ! function_exists( 'et_builder_fb_enabled_for_post' ) ) {
		add_action(
			'admin_notices',
			static function (): void {
				printf(
					'<div class="notice notice-error is-dismissible"><p>%s</p></div>',
					esc_html__(
						'Disable Divi Builder on WC Cart & Checkout requires Divi Builder functions. Is the Divi theme active?',
						'ddbwcc'
					)
				);
			}
		);
		return;
	}

	require_once DDBWCC_PLUGIN_DIR . 'includes/class-plugin.php';

	DDBWCC_Plugin::init();
}

add_action( 'init', 'ddbwcc_bootstrap', 11 );
