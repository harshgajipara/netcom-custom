<?php
/**
 * AJAX: "Load Active Projects" (logged-in and guest visitors).
 */

defined( 'ABSPATH' ) || exit;

final class NC_Ajax {

	const ACTION       = 'nc_load_active_projects';
	const NONCE_ACTION = 'nc_load_active_projects_nonce';

	public static function init(): void {
		add_action( 'wp_ajax_' . self::ACTION, [ __CLASS__, 'handle' ] );
		add_action( 'wp_ajax_nopriv_' . self::ACTION, [ __CLASS__, 'handle' ] );
	}

	public static function handle(): void {
		if ( ! check_ajax_referer( self::NONCE_ACTION, 'nonce', false ) ) {
			wp_send_json_error(
				[ 'message' => __( 'Security check failed. Please refresh the page and try again.', 'netcom-custom' ) ],
				403
			);
		}

		/**
		 * Filter the maximum number of projects returned by the AJAX request.
		 */
		$limit = (int) apply_filters( 'nc_ajax_projects_limit', 50 );

		$projects = NC_Repository::get_projects(
			[
				'status' => NC_Post_Type::STATUS_ACTIVE,
				'limit'  => $limit,
			]
		);

		wp_send_json_success(
			[
				'count'    => count( $projects ),
				'projects' => $projects,
			]
		);
	}
}
