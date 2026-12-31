<?php
/** Site grants for returning public article fragments to external tools. */
namespace Npcink_Toolbox;

use Npcink_Abilities_Toolkit\Packages\Read_Definitions\Public_Article_Search;

defined( 'ABSPATH' ) || exit;

final class Public_Article_Grants {
	public const OPTION = 'npcink_toolbox_public_articles';

	public static function register(): void {
		register_setting(
			self::OPTION,
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( self::class, 'sanitize' ),
			)
		);
	}

	public static function sanitize( $input ): array {
		$id = $input['workspace'] ?? 0;
		if ( is_string( $id ) && (string) (int) $id === $id ) {
			$id = (int) $id;
		}
		$valid = is_int( $id ) && $id > 0 && is_user_member_of_blog( $id ) && user_can( $id, 'edit_others_posts' ) && user_can( $id, 'edit_posts' );
		return array( 'workspace' => $valid ? $id : 0 );
	}

	public static function ready(): bool {
		return is_callable( array( Public_Article_Search::class, 'reserve' ) ) && is_callable( array( Public_Article_Search::class, 'local_search_schema' ) );
	}

	/** Bypass per-request option caches so long-running clients see revocations. */
	public static function allows( string $entry ): bool {
		$id = get_current_user_id();
		if ( 'workspace' !== $entry || ! $id || ! self::ready() || ! current_user_can( 'edit_others_posts' ) || ! current_user_can( 'edit_posts' ) || ! is_user_member_of_blog( $id ) ) {
			return false;
		}
		return $id === ( self::current_grants( self::OPTION )[ $entry ] ?? null );
	}

	/** Read current-site storage without inheriting another entry's authorization. */
	public static function current_grants( string $option ): array {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- in-flight revocation.
		$raw   = $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM $wpdb->options WHERE option_name = %s", $option ) );
		$grant = empty( $wpdb->last_error ) && is_string( $raw ) ? maybe_unserialize( $raw ) : null;
		return is_array( $grant ) ? $grant : array();
	}

	public static function render(): void {
		$grants = get_option( self::OPTION, array() );
		?>
		<form method="post" action="options.php" id="npcink-public-articles">
			<?php settings_fields( self::OPTION ); ?>
			<h2><?php esc_html_e( 'Public article search', 'npcink-workflow-toolbox' ); ?></h2>
			<p><?php esc_html_e( 'Choose one editor or administrator per tool. Only public articles they can edit are searched. Select Off and save to revoke access.', 'npcink-workflow-toolbox' ); ?></p>
			<p><?php esc_html_e( 'Search runs locally without Npcink Cloud. Titles, links and excerpts may reach the selected client, its models and history. Workspace may include user IDs and roles. Models may charge fees. Existing history is not erased when access is revoked.', 'npcink-workflow-toolbox' ); ?></p>
			<?php if ( ! self::ready() ) : ?>
				<p><strong><?php esc_html_e( 'Search is unavailable until a compatible Npcink Abilities Toolkit is active.', 'npcink-workflow-toolbox' ); ?></strong></p>
			<?php endif; ?>
			<label for="npcink-grant-workspace">WordPress AI Workspace</label>
			<?php
			wp_dropdown_users(
				array(
					'id'                => 'npcink-grant-workspace',
					'name'              => self::OPTION . '[workspace]',
					'capability'        => 'edit_others_posts',
					'show_option_none'  => __( 'Off', 'npcink-workflow-toolbox' ),
					'option_none_value' => '0',
					'show'              => 'user_login',
					'selected'          => $grants['workspace'] ?? 0,
				)
			);
			?>
			<p><?php esc_html_e( 'Manage MCP search separately in Npcink Abilities Toolkit. Saving here clears any legacy Toolbox MCP grant.', 'npcink-workflow-toolbox' ); ?></p>
			<?php submit_button( __( 'Save search access', 'npcink-workflow-toolbox' ), 'secondary' ); ?>
		</form>
		<?php
	}
}
