<?php
/**
 * Plugin Name:       Netcom Custom
 * Plugin URI:        https://example.com
 * Description:       Projects custom post type with secure meta fields, an AJAX "Load Active Projects" feature and a custom REST API endpoint.
 * Version:           2.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Harsh Gajipara
 * Author URI:        https://example.com
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       netcom-custom
 * Domain Path:       /languages
 */

defined( 'ABSPATH' ) || exit;

define( 'NC_VERSION', '2.0.0' );
define( 'NC_PLUGIN_FILE', __FILE__ );
define( 'NC_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'NC_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

require_once NC_PLUGIN_DIR . 'includes/class-nc-post-type.php';
require_once NC_PLUGIN_DIR . 'includes/class-nc-meta-boxes.php';
require_once NC_PLUGIN_DIR . 'includes/class-nc-repository.php';
require_once NC_PLUGIN_DIR . 'includes/class-nc-ajax.php';
require_once NC_PLUGIN_DIR . 'includes/class-nc-rest-api.php';
require_once NC_PLUGIN_DIR . 'includes/class-nc-frontend.php';

/**
 * Boot the plugin.
 */
function nc_boot(): void {
	load_plugin_textdomain( 'netcom-custom', false, dirname( plugin_basename( NC_PLUGIN_FILE ) ) . '/languages' );

	NC_Post_Type::init();
	NC_Meta_Boxes::init();
	NC_Repository::init();
	NC_Ajax::init();
	NC_Rest_API::init();
	NC_Frontend::init();
}
add_action( 'plugins_loaded', 'nc_boot' );

/**
 * Activation: register the CPT first so its rewrite rules are flushed.
 */
function nc_activate(): void {
	NC_Post_Type::register();
	flush_rewrite_rules();
}
register_activation_hook( NC_PLUGIN_FILE, 'nc_activate' );

/**
 * Deactivation: clean up rewrite rules.
 */
function nc_deactivate(): void {
	flush_rewrite_rules();
}
register_deactivation_hook( NC_PLUGIN_FILE, 'nc_deactivate' );
