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

