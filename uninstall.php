<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * Project posts are intentionally kept; only plugin options are removed.
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'nc_projects_cache_version' );
