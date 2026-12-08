<?php
/**
 * Custom REST endpoint: GET /wp-json/netcom-custom/v1/projects
 */

defined( 'ABSPATH' ) || exit;

final class NC_Rest_API {

	const REST_NAMESPACE = 'netcom-custom/v1';

	public static function init(): void {
		add_action( 'rest_api_init', [ __CLASS__, 'register_routes' ] );
	}

	public static function register_routes(): void {
		register_rest_route(
			self::REST_NAMESPACE,
			'/projects',
			[
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => [ __CLASS__, 'get_projects' ],
				// Public read-only data (published projects only).
				'permission_callback' => '__return_true',
				'args'                => [
					'status'   => [
						'description'       => __( 'Filter by project status.', 'netcom-custom' ),
						'type'              => 'string',
						'enum'              => array_keys( NC_Post_Type::statuses() ),
						'sanitize_callback' => 'sanitize_key',
						'validate_callback' => 'rest_validate_request_arg',
					],
					'per_page' => [
						'description'       => __( 'Maximum number of projects to return.', 'netcom-custom' ),
						'type'              => 'integer',
						'default'           => 20,
						'minimum'           => 1,
						'maximum'           => 100,
						'sanitize_callback' => 'absint',
						'validate_callback' => 'rest_validate_request_arg',
					],
				],
			]
		);
	}

	public static function get_projects( WP_REST_Request $request ): WP_REST_Response {
		$projects = NC_Repository::get_projects(
			[
				'status' => (string) $request->get_param( 'status' ),
				'limit'  => (int) $request->get_param( 'per_page' ),
			]
		);

		$items = array_map(
			static function ( array $project ): array {
				return [
					'id'           => $project['id'],
					'title'        => $project['title'],
					'client_name'  => $project['client_name'],
					'status'       => $project['status'],
					'status_label' => $project['status_label'],
					'budget'       => $project['budget'],
					'link'         => $project['permalink'],
				];
			},
			$projects
		);

		return rest_ensure_response(
			[
				'success'  => true,
				'count'    => count( $items ),
				'projects' => $items,
			]
		);
	}
}
