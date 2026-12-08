<?php
/**
 * "Project" custom post type, its meta registration and admin list columns.
 */

defined( 'ABSPATH' ) || exit;

final class NC_Post_Type {

	const POST_TYPE = 'project';

	const META_CLIENT = 'client_name';
	const META_STATUS = 'project_status';
	const META_BUDGET = 'budget';

	const STATUS_ACTIVE    = 'active';
	const STATUS_COMPLETED = 'completed';

	public static function init(): void {
		add_action( 'init', [ __CLASS__, 'register' ] );
		add_filter( 'manage_' . self::POST_TYPE . '_posts_columns', [ __CLASS__, 'admin_columns' ] );
		add_action( 'manage_' . self::POST_TYPE . '_posts_custom_column', [ __CLASS__, 'admin_column_content' ], 10, 2 );
	}

	/**
	 * Allowed statuses (slug => label).
	 */
	public static function statuses(): array {
		return [
			self::STATUS_ACTIVE    => __( 'Active', 'netcom-custom' ),
			self::STATUS_COMPLETED => __( 'Completed', 'netcom-custom' ),
		];
	}

	/**
	 * Register the CPT and its meta fields.
	 */
	public static function register(): void {
		$labels = [
			'name'               => _x( 'Projects', 'Post type general name', 'netcom-custom' ),
			'singular_name'      => _x( 'Project', 'Post type singular name', 'netcom-custom' ),
			'menu_name'          => _x( 'Projects', 'Admin menu text', 'netcom-custom' ),
			'name_admin_bar'     => _x( 'Project', 'Add New on Toolbar', 'netcom-custom' ),
			'add_new'            => __( 'Add New', 'netcom-custom' ),
			'add_new_item'       => __( 'Add New Project', 'netcom-custom' ),
			'new_item'           => __( 'New Project', 'netcom-custom' ),
			'edit_item'          => __( 'Edit Project', 'netcom-custom' ),
			'view_item'          => __( 'View Project', 'netcom-custom' ),
			'all_items'          => __( 'All Projects', 'netcom-custom' ),
			'search_items'       => __( 'Search Projects', 'netcom-custom' ),
			'not_found'          => __( 'No projects found.', 'netcom-custom' ),
			'not_found_in_trash' => __( 'No projects found in Trash.', 'netcom-custom' ),
		];

		register_post_type(
			self::POST_TYPE,
			[
				'labels'        => $labels,
				'public'        => true,
				'has_archive'   => true,
				'rewrite'       => [ 'slug' => 'projects' ],
				'menu_position' => 20,
				'menu_icon'     => 'dashicons-portfolio',
				'show_in_rest'  => true,
				'supports'      => [ 'title', 'editor', 'thumbnail', 'excerpt' ],
			]
		);

		self::register_meta();
	}

	/**
	 * Register meta so it is sanitized everywhere (admin, REST, code)
	 * and exposed in the core REST API.
	 */
	private static function register_meta(): void {
		$auth = static function ( $allowed, $meta_key, $post_id ) {
			return current_user_can( 'edit_post', $post_id );
		};

		register_post_meta(
			self::POST_TYPE,
			self::META_CLIENT,
			[
				'type'              => 'string',
				'single'            => true,
				'show_in_rest'      => true,
				'sanitize_callback' => 'sanitize_text_field',
				'auth_callback'     => $auth,
			]
		);

		register_post_meta(
			self::POST_TYPE,
			self::META_STATUS,
			[
				'type'              => 'string',
				'single'            => true,
				'default'           => self::STATUS_ACTIVE,
				'show_in_rest'      => true,
				'sanitize_callback' => [ __CLASS__, 'sanitize_status' ],
				'auth_callback'     => $auth,
			]
		);

		register_post_meta(
			self::POST_TYPE,
			self::META_BUDGET,
			[
				'type'              => 'number',
				'single'            => true,
				'show_in_rest'      => true,
				'sanitize_callback' => [ __CLASS__, 'sanitize_budget' ],
				'auth_callback'     => $auth,
			]
		);
	}

	/**
	 * Whitelist validation: anything unknown falls back to "active".
	 */
	public static function sanitize_status( $value ): string {
		$value = sanitize_key( (string) $value );
		return array_key_exists( $value, self::statuses() ) ? $value : self::STATUS_ACTIVE;
	}

	/**
	 * Budget must be a non-negative number; otherwise it is stored empty.
	 *
	 * @return float|string
	 */
	public static function sanitize_budget( $value ) {
		if ( ! is_numeric( $value ) || (float) $value < 0 ) {
			return '';
		}
		return round( (float) $value, 2 );
	}

	public static function admin_columns( array $columns ): array {
		$new = [];
		foreach ( $columns as $key => $label ) {
			$new[ $key ] = $label;
			if ( 'title' === $key ) {
				$new[ self::META_CLIENT ] = __( 'Client', 'netcom-custom' );
				$new[ self::META_STATUS ] = __( 'Status', 'netcom-custom' );
				$new[ self::META_BUDGET ] = __( 'Budget', 'netcom-custom' );
			}
		}
		return $new;
	}

	public static function admin_column_content( string $column, int $post_id ): void {
		switch ( $column ) {
			case self::META_CLIENT:
				echo esc_html( (string) get_post_meta( $post_id, self::META_CLIENT, true ) );
				break;
			case self::META_STATUS:
				$status   = self::sanitize_status( get_post_meta( $post_id, self::META_STATUS, true ) );
				$statuses = self::statuses();
				echo esc_html( $statuses[ $status ] );
				break;
			case self::META_BUDGET:
				$budget = get_post_meta( $post_id, self::META_BUDGET, true );
				echo '' === $budget ? '&mdash;' : esc_html( number_format_i18n( (float) $budget, 2 ) );
				break;
		}
	}
}
