<?php
/**
 * Native meta box for Client Name, Project Status and Budget.
 */

defined( 'ABSPATH' ) || exit;

final class NC_Meta_Boxes {

	const NONCE_ACTION = 'nc_save_project_details';
	const NONCE_NAME   = 'nc_project_details_nonce';

	public static function init(): void {
		add_action( 'add_meta_boxes_' . NC_Post_Type::POST_TYPE, [ __CLASS__, 'add' ] );
		add_action( 'save_post_' . NC_Post_Type::POST_TYPE, [ __CLASS__, 'save' ] );
	}

	public static function add(): void {
		add_meta_box(
			'nc_project_details',
			__( 'Project Details', 'netcom-custom' ),
			[ __CLASS__, 'render' ],
			NC_Post_Type::POST_TYPE,
			'normal',
			'high'
		);
	}

	public static function render( WP_Post $post ): void {
		$client = (string) get_post_meta( $post->ID, NC_Post_Type::META_CLIENT, true );
		$status = NC_Post_Type::sanitize_status( get_post_meta( $post->ID, NC_Post_Type::META_STATUS, true ) );
		$budget = get_post_meta( $post->ID, NC_Post_Type::META_BUDGET, true );

		wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME );
		?>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="nc_client_name"><?php esc_html_e( 'Client Name', 'netcom-custom' ); ?></label></th>
				<td><input type="text" class="regular-text" id="nc_client_name" name="nc_client_name" value="<?php echo esc_attr( $client ); ?>" maxlength="200"></td>
			</tr>
			<tr>
				<th scope="row"><label for="nc_project_status"><?php esc_html_e( 'Project Status', 'netcom-custom' ); ?></label></th>
				<td>
					<select id="nc_project_status" name="nc_project_status">
						<?php foreach ( NC_Post_Type::statuses() as $value => $label ) : ?>
							<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $status, $value ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="nc_budget"><?php esc_html_e( 'Budget', 'netcom-custom' ); ?></label></th>
				<td><input type="number" class="regular-text" id="nc_budget" name="nc_budget" value="<?php echo esc_attr( (string) $budget ); ?>" min="0" step="0.01"></td>
			</tr>
		</table>
		<?php
	}

	public static function save( int $post_id ): void {
		// 1. Nonce (CSRF).
		if ( ! isset( $_POST[ self::NONCE_NAME ] ) ) {
			return;
		}
		$nonce = sanitize_text_field( wp_unslash( $_POST[ self::NONCE_NAME ] ) );
		if ( ! wp_verify_nonce( $nonce, self::NONCE_ACTION ) ) {
			return;
		}

		// 2. Skip autosaves / revisions.
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ) {
			return;
		}

		// 3. Capability check.
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		// 4. Sanitize + validate, then store.
		$client = isset( $_POST['nc_client_name'] ) ? sanitize_text_field( wp_unslash( $_POST['nc_client_name'] ) ) : '';
		$status = isset( $_POST['nc_project_status'] ) ? NC_Post_Type::sanitize_status( wp_unslash( $_POST['nc_project_status'] ) ) : NC_Post_Type::STATUS_ACTIVE;
		$budget = isset( $_POST['nc_budget'] ) ? NC_Post_Type::sanitize_budget( wp_unslash( $_POST['nc_budget'] ) ) : '';

		self::update_or_delete( $post_id, NC_Post_Type::META_CLIENT, $client );
		update_post_meta( $post_id, NC_Post_Type::META_STATUS, $status );
		self::update_or_delete( $post_id, NC_Post_Type::META_BUDGET, $budget );
	}

	private static function update_or_delete( int $post_id, string $key, $value ): void {
		if ( '' === $value ) {
			delete_post_meta( $post_id, $key );
		} else {
			update_post_meta( $post_id, $key, $value );
		}
	}
}
