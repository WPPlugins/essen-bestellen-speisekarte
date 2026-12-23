<?php
/**
 * Plugin Name:       essen-bestellen.com – Speisekarte & Online-Bestellung
 * Plugin URI:        https://essen-bestellen.com/partner
 * Description:       Restaurant menu with allergens, opening hours and an order button. Works on its own or connected to essen-bestellen.com for commission-free online ordering.
 * Version:           1.1.0
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Author:            VersaMedia UG (haftungsbeschränkt)
 * Author URI:        https://essen-bestellen.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       essen-bestellen-speisekarte
 */

defined( 'ABSPATH' ) || exit;

define( 'EBSK_VERSION', '1.1.0' );
define( 'EBSK_FILE', __FILE__ );
define( 'EBSK_DIR', plugin_dir_path( __FILE__ ) );
define( 'EBSK_URL', plugin_dir_url( __FILE__ ) );

require_once EBSK_DIR . 'includes/hours.php';
require_once EBSK_DIR . 'includes/class-ebsk-options.php';
require_once EBSK_DIR . 'includes/class-ebsk-remote.php';
require_once EBSK_DIR . 'includes/class-ebsk-local.php';
require_once EBSK_DIR . 'includes/class-ebsk-data.php';
require_once EBSK_DIR . 'includes/class-ebsk-render.php';
require_once EBSK_DIR . 'includes/class-ebsk-blocks.php';
require_once EBSK_DIR . 'includes/class-ebsk-admin.php';
require_once EBSK_DIR . 'includes/class-ebsk-transfer.php';

add_action(
	'init',
	static function () {
		EBSK_Local::register();
		EBSK_Blocks::register();
	}
);
add_action( 'plugins_loaded', array( 'EBSK_Admin', 'hooks' ) );
add_action( 'plugins_loaded', array( 'EBSK_Render', 'hooks' ) );
add_action( 'plugins_loaded', array( 'EBSK_Transfer', 'hooks' ) );

register_activation_hook(
	__FILE__,
	static function () {
		EBSK_Local::register();
		flush_rewrite_rules();
	}
);
register_deactivation_hook( __FILE__, 'flush_rewrite_rules' );
