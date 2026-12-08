<?php
/**
 * Single data layer used by both the AJAX handler and the REST endpoint.
 * Results are cached in transients and invalidated whenever a project changes.
 */

defined( 'ABSPATH' ) || exit;

final class NC_Repository {

	const CACHE_VERSION_OPTION = 'nc_projects_cache_version';

	public static function init(): void {
		add_action( 'save_post_' . NC_Post_Type::POST_TYPE, [ __CLASS__, 'bump_cache' ], 99 );
		add_action( 'deleted_post', [ __CLASS__, 'bump_cache_for_post' ] );
		add_action( 'trashed_post', [ __CLASS__, 'bump_cache_for_post' ] );
		add_action( 'untrashed_post', [ __CLASS__, 'bump_cache_for_post' ] );

		// Meta can also be changed through the REST API / code, outside save_post.
		add_action( 'added_post_meta', [ __CLASS__, 'bump_cache_for_meta' ], 10, 3 );
		add_action( 'updated_post_meta', [ __CLASS__, 'bump_cache_for_meta' ], 10, 3 );
		add_action( 'deleted_post_meta', [ __CLASS__, 'bump_cache_for_meta' ], 10, 3 );
	}

	/**
	 * @param array $args {
	 *     @type string $status 'active' | 'completed' | '' (all).
	 *     @type int    $limit  1-100.
	 * }
	 * @return array[] List of normalized project arrays.
	 */
	public static function get_projects( array $args = [] ): array {
		$args = wp_parse_args( $args, [ 'status' => '', 'limit' => 20 ] );

		$status = array_key_exists( $args['status'], NC_Post_Type::statuses() ) ? $args['status'] : '';
		$limit  = max( 1, min( 100, (int) $args['limit'] ) );

		$cache_key = 'nc_projects_' . md5( get_option( self::CACHE_VERSION_OPTION, '1' ) . '|' . $status . '|' . $limit );
		$cached    = get_transient( $cache_key );
		if ( is_array( $cached ) ) {
			return $cached;
		}

		$query_args = [
			'post_type'              => NC_Post_Type::POST_TYPE,
			'post_status'            => 'publish',
			'posts_per_page'         => $limit,
			'no_found_rows'          => true, // Skip the pagination COUNT query.
			'ignore_sticky_posts'    => true,
			'update_post_term_cache' => false,
		];

		if ( '' !== $status ) {
			$query_args['meta_query'] = [
				[
					'key'     => NC_Post_Type::META_STATUS,
					'value'   => $status,
					'compare' => '=',
				],
			];
		}

		$query    = new WP_Query( $query_args );
		$projects = [];

		foreach ( $query->posts as $post ) {
			$projects[] = self::format( $post );
		}

		set_transient( $cache_key, $projects, HOUR_IN_SECONDS );

		return $projects;
	}

	private static function format( WP_Post $post ): array {
		$status   = NC_Post_Type::sanitize_status( get_post_meta( $post->ID, NC_Post_Type::META_STATUS, true ) );
		$statuses = NC_Post_Type::statuses();
		$budget   = get_post_meta( $post->ID, NC_Post_Type::META_BUDGET, true );

		return [
			'id'           => $post->ID,
			'title'        => get_the_title( $post ),
			'client_name'  => (string) get_post_meta( $post->ID, NC_Post_Type::META_CLIENT, true ),
			'status'       => $status,
			'status_label' => $statuses[ $status ],
			'budget'       => '' === $budget ? null : (float) $budget,
			'excerpt'      => wp_strip_all_tags( get_the_excerpt( $post ) ),
			'permalink'    => get_permalink( $post ),
			'thumbnail'    => (string) get_the_post_thumbnail_url( $post, 'medium' ),
		];
	}

	/* ---- Cache invalidation ------------------------------------------- */

	public static function bump_cache(): void {
		update_option( self::CACHE_VERSION_OPTION, (string) microtime( true ), false );
	}

	public static function bump_cache_for_post( $post_id ): void {
		if ( NC_Post_Type::POST_TYPE === get_post_type( $post_id ) ) {
			self::bump_cache();
		}
	}

	public static function bump_cache_for_meta( $meta_id, $post_id, $meta_key ): void {
		$watched = [
			NC_Post_Type::META_CLIENT,
			NC_Post_Type::META_STATUS,
			NC_Post_Type::META_BUDGET,
			'_thumbnail_id',
		];
		if ( in_array( $meta_key, $watched, true ) ) {
			self::bump_cache_for_post( $post_id );
		}
	}
}
