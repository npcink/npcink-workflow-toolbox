<?php
/** Read-only description search on the Media Library screen. @package Npcink_Toolbox */
namespace Npcink_Toolbox;

use Npcink_Cloud_Native_Media_Transport as Transport;

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/Native_Search_List.php';

final class Native_Media_Search {
	use Toolbox_Asset_Paths;
	use Native_Search_List;

	private const SCREEN = 'upload';

	private const LIMIT  = 10;
	private const ACTION = 'npcink_toolbox_native_media_search';

	public function register_hooks(): void {
		add_action( 'pre_get_posts', array( $this, 'filter_list' ), 99 );
		add_filter( 'screen_settings', array( $this, 'screen_settings' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
		add_action( 'wp_ajax_' . self::ACTION, array( $this, 'ajax' ) );
	}

	/** @phpstan-impure Authorization may change during the transport call. */
	private function allowed(): bool {
		return current_user_can( 'manage_options' ) && current_user_can( 'upload_files' )
			&& is_callable( array( Transport::class, 'available' ) ) && is_callable( array( Transport::class, 'search' ) )
			&& Transport::available();
	}

	/** Use the existing WordPress per-user screen preferences, not a site option. */
	public function screen_settings( string $html, \WP_Screen $screen ): string {
		if ( self::SCREEN !== $screen->id || ! $this->allowed() ) {
			return $html;
		}
		return $html . sprintf(
			'<fieldset><legend>%1$s</legend><label><input type="checkbox" id="npcink-media-default" %2$s /> %3$s</label> <span class="description">%4$s</span></fieldset>',
			esc_html__( 'Search', 'npcink-workflow-toolbox' ),
			checked( '1', get_user_setting( 'npcinkMediaDesc', '0' ), false ),
			esc_html__( 'Find by description', 'npcink-workflow-toolbox' ),
			esc_html__( 'Cloud searches indexed images. Do not enter private information.', 'npcink-workflow-toolbox' )
		);
	}

	public function enqueue( string $hook ): void {
		if ( 'upload.php' !== $hook || self::SCREEN !== ( get_current_screen()->id ?? '' ) || ! $this->allowed() ) {
			return;
		}
		$css = $this->asset_path( 'assets/native-media-search.css' );
		wp_enqueue_style( self::ACTION, NPCINK_TOOLBOX_URL . $css, array(), $this->asset_version( $css ) );
		$file = $this->asset_path( 'assets/native-description-search.js' );
		wp_enqueue_script( self::ACTION, NPCINK_TOOLBOX_URL . $file, array( 'utils' ), $this->asset_version( $file ), true );
		wp_localize_script(
			self::ACTION,
			'npcinkMediaSearch',
			array(
				'action'             => self::ACTION,
				'managed'            => $this->managed_search(),
				'defaultDescription' => '1' === get_user_setting( 'npcinkMediaDesc', '0' ) ? '1' : '0',
				'nonce'              => wp_create_nonce( self::ACTION ),
				'label'              => __( 'Search', 'npcink-workflow-toolbox' ),
				'keywords'           => __( 'Keywords', 'npcink-workflow-toolbox' ),
				'describe'           => __( 'Find by description', 'npcink-workflow-toolbox' ),
				'waiting'            => __( 'Still searching…', 'npcink-workflow-toolbox' ),
				'cancel'             => __( 'Stop waiting', 'npcink-workflow-toolbox' ),
				'failed'             => __( 'Request failed.', 'npcink-workflow-toolbox' ),
				'working'            => __( 'Searching', 'npcink-workflow-toolbox' ),
				'notice'             => __( 'Smart search · Cloud may charge', 'npcink-workflow-toolbox' ),
				'hint'               => __( 'Cloud searches indexed images. Do not enter private information.', 'npcink-workflow-toolbox' ),
				'busy'               => __( 'Finding similar images…', 'npcink-workflow-toolbox' ),
				'error'              => __( 'Description search is unavailable. Try again later or use keyword search.', 'npcink-workflow-toolbox' ),
				'blocked'            => __( 'Check the description for credentials or excessive length. Nothing was sent to Cloud.', 'npcink-workflow-toolbox' ),
			)
		);
	}

	public function ajax(): void {
		if ( ! $this->allowed() || ! check_ajax_referer( self::ACTION, 'nonce', false ) ) {
			wp_send_json_error( null, 403 );
		}
		// A stale client could mix unverified keyword hits back into the managed result.
		if ( $this->managed_search() !== ( '1' === ( $_POST['managed'] ?? '' ) ) ) {
			wp_send_json_error( null, 503 );
		}
		$raw = isset( $_POST['query'] ) && is_string( $_POST['query'] ) ? wp_unslash( $_POST['query'] ) : '';
		if ( strlen( $raw ) > 800 || ! preg_match( '/^.{1,200}$/uD', $raw ) ) {
			wp_send_json_error( null, 422 );
		}
		$query = sanitize_text_field( $raw );
		foreach ( array_unique( array( $raw, $query ) ) as $text ) {
			$decoded = html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
			if ( '' === $text || Article_Credential_Rules::categories( $text ) || preg_match( '#\b(?:[sp]k-[a-z0-9_.-]{10,}|bearer\s+[a-z0-9._~+/-]{10,}=*)#i', $text . "\n" . $decoded ) ) {
				wp_send_json_error( null, 422 );
			}
		}
		$ids = Transport::search( $query );
		if ( ! is_array( $ids ) || array_values( $ids ) !== $ids || count( $ids ) > self::LIMIT || ! $this->allowed() ) {
			wp_send_json_error( null, 503 );
		}
		$rows = array();
		$seen = array();
		foreach ( $ids as $id ) {
			if ( ! is_int( $id ) || $id < 1 || isset( $seen[ $id ] ) ) {
				wp_send_json_error( null, 503 );
			}
			$seen[ $id ] = true;
			if ( $this->visible( $id ) ) {
				$rows[] = $id;
			}
		}
		wp_send_json_success( $rows );
	}

	private function managed_search(): bool {
		return is_callable( array( Transport::class, 'managed_list_ids' ) )
			&& is_callable( array( Transport::class, 'managed' ) ) && Transport::managed();
	}

	/** The URL is untrusted. Intersect once per list, preserving search order. */
	private function permitted_list_ids( array $ids ): array {
		if ( ! $this->managed_search() ) {
			return $ids;
		}
		$failed  = false;
		$visible = Transport::managed_list_ids( $ids, $failed );
		if ( $failed ) {
			add_action(
				'admin_notices',
				static function () {
					echo '<div class="notice notice-error"><p>' . esc_html__( 'Description search is unavailable. Try again later or use keyword search.', 'npcink-workflow-toolbox' ) . '</p></div>';
				}
			);
			return array();
		}
		return array_intersect( $ids, $visible );
	}

	private function visible( int $id ): bool {
		$post = get_post( $id );
		if ( ! $post || 'attachment' !== $post->post_type || 'inherit' !== $post->post_status || '' !== $post->post_password
			|| ! current_user_can( 'read_post', $id ) || ! current_user_can( 'edit_post', $id ) || ! wp_attachment_is_image( $id ) ) {
			return false;
		}
		// Managed search already verified actual public use, not just the upload parent.
		if ( $post->post_parent && ! $this->managed_search() ) {
			$parent = get_post( $post->post_parent );
			if ( ! $parent || '' !== $parent->post_password || ! current_user_can( 'read_post', $parent->ID ) ) {
				return false;
			}
			if ( 'publish' === $parent->post_status ? ! is_post_publicly_viewable( $parent ) :
				( 'post' !== $parent->post_type || ! in_array( $parent->post_status, array( 'draft', 'pending', 'future' ), true ) || ! current_user_can( 'edit_post', $parent->ID ) ) ) {
				return false;
			}
		}
		return true;
	}
}
