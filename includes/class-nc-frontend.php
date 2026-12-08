<?php
/**
 * Front-end assets and the [netcom_active_projects] shortcode.
 */

defined( 'ABSPATH' ) || exit;

final class NC_Frontend {

	const SHORTCODE = 'netcom_active_projects';

	private static bool $enqueued = false;

	public static function init(): void {
		add_action( 'wp_enqueue_scripts', [ __CLASS__, 'maybe_enqueue' ] );
		add_shortcode( self::SHORTCODE, [ __CLASS__, 'render_shortcode' ] );
	}

	/**
	 * Load assets on the front page, or on any singular page using the shortcode.
	 */
	public static function maybe_enqueue(): void {
		$load = is_front_page() || is_home();

		if ( ! $load && is_singular() ) {
			$post = get_post();
			$load = $post && has_shortcode( $post->post_content, self::SHORTCODE );
		}

		/**
		 * Filter whether the Active Projects assets should load on this request.
		 */
		if ( apply_filters( 'nc_load_projects_assets', $load ) ) {
			self::enqueue_assets();
		}
	}

	public static function enqueue_assets(): void {
		if ( self::$enqueued ) {
			return;
		}
		self::$enqueued = true;

		wp_enqueue_style( 'nc-projects', NC_PLUGIN_URL . 'assets/css/projects.css', [], NC_VERSION );
		wp_enqueue_script( 'nc-projects', NC_PLUGIN_URL . 'assets/js/load-active-projects.js', [], NC_VERSION, true );

		wp_localize_script(
			'nc-projects',
			'NetcomProjects',
			[
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'action'  => NC_Ajax::ACTION,
				'nonce'   => wp_create_nonce( NC_Ajax::NONCE_ACTION ),
				'i18n'    => [
					'loading' => __( 'Loading active projects...', 'netcom-custom' ),
					'empty'   => __( 'No active projects found.', 'netcom-custom' ),
					'error'   => __( 'Something went wrong. Please try again.', 'netcom-custom' ),
					/* translators: %d: number of projects */
					'showing' => __( 'Showing %d active project(s).', 'netcom-custom' ),
					'client'  => __( 'Client:', 'netcom-custom' ),
					'budget'  => __( 'Budget:', 'netcom-custom' ),
				],
			]
		);
	}

	/**
	 * Usage: [netcom_active_projects button_label="Load Active Projects"]
	 */
	public static function render_shortcode( $atts ): string {
		$atts = shortcode_atts(
			[ 'button_label' => __( 'Load Active Projects', 'netcom-custom' ) ],
			$atts,
			self::SHORTCODE
		);

		self::enqueue_assets();

		return sprintf(
			'<section class="nc-projects" data-nc-projects>
				<button type="button" class="nc-projects__button" data-nc-load>%s</button>
				<div class="nc-projects__status" data-nc-status aria-live="polite"></div>
				<div class="nc-projects__list" data-nc-list></div>
			</section>',
			esc_html( $atts['button_label'] )
		);
	}
}
