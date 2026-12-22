<?php
/**
 * Smart Ask development-only WebP preview and governed review bridge.
 *
 * @package Npcink_Toolbox
 */

namespace Npcink_Toolbox;

use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

defined( 'ABSPATH' ) || exit;

final class Smart_Ask_Media_Preview {

	private const REPLACEMENT_PLANNER = 'npcink-abilities-toolkit/build-media-replacement-plan';
	private const ADAPTER_PROPOSALS   = '/npcink-openclaw-adapter/v1/proposals';

	public static function enabled(): bool {
		return defined( 'NPCINK_TOOLBOX_SMART_ASK_MEDIA_PREVIEW_PILOT' ) && true === NPCINK_TOOLBOX_SMART_ASK_MEDIA_PREVIEW_PILOT
			&& Smart_Ask_Read_Preview::media_enabled() && current_user_can( 'manage_options' )
			&& function_exists( 'npcink_cloud_addon_get_media_derivative_dispatch_receipt' )
			&& function_exists( 'npcink_cloud_addon_get_media_derivative_run_result' );
	}

	/** The existing dialogue history stores only the operation and object references, not these review facts. */
	public static function review( int $article_id, array $attachment_ids, string $editor_context = '' ): ?array {
		$allowed = '' === $editor_context ? self::can_read_article( $article_id )
			: 2 === count( $attachment_ids ) && Smart_Ask_Media_Batch_Preview::from_editor( $editor_context )?->ID === $article_id;
		if ( ! self::enabled() || ! $allowed || ! $attachment_ids || count( $attachment_ids ) > 5 ) {
			return null;
		}
		$operation = wp_generate_uuid4();
		$items     = array();
		foreach ( $attachment_ids as $id ) {
			if ( ! self::can_use_attachment( $id ) ) {
				return null;
			}
			$path = get_attached_file( $id );
			$hash = is_string( $path ) && is_file( $path ) && is_readable( $path ) ? hash_file( 'sha256', $path ) : false;
			if ( ! $hash ) {
				return null;
			}
			$fingerprint = 'sha256:' . $hash;
			$items[]     = array(
				'attachment_id' => $id,
				'fingerprint'   => $fingerprint,
				'review_digest' => hash_hmac( 'sha256', $fingerprint, self::dispatch_key( $operation, $article_id, $id ) ),
			);
		}
		return array(
			'operation'  => $operation,
			'article_id' => $article_id,
			'items'      => $items,
		) + ( self::replacement_enabled() ? array( 'batch_proof' => self::batch_proof( $operation, $article_id, $attachment_ids ) ) : array() );
	}

	/** @return WP_REST_Response|WP_Error */
	public static function request( WP_REST_Request $request, Rest_Media_Derivative_Previews $bridge ) {
		$dispatch   = 'POST' === $request->get_method();
		$input      = $dispatch ? $request->get_json_params() : $request->get_query_params();
		$allowed    = array( 'operation', 'article_id', 'attachment_id' );
		$extras     = $dispatch ? array( 'fingerprint', 'review_digest' ) : array( '_wpnonce', 'rest_route' );
		$operation  = $input['operation'] ?? null;
		$article    = self::id( $input['article_id'] ?? null, $dispatch );
		$attachment = self::id( $input['attachment_id'] ?? null, $dispatch );
		if ( ! self::enabled() || ! function_exists( 'npcink_cloud_addon_get_media_derivative_dispatch_receipt' ) || ! is_user_logged_in() || ! wp_verify_nonce( (string) $request->get_header( 'X-WP-Nonce' ), 'wp_rest' ) ) {
			return self::error( 'unavailable', 403 );
		}
		if ( ! is_array( $input ) || array_diff( array_keys( $input ), array_merge( $allowed, $extras ) )
			|| ! self::valid_operation( $operation )
			|| ! $article || ! $attachment ) {
			return self::error( 'invalid', 400 );
		}
		if ( ! self::can_read_article( $article ) || ! self::can_use_attachment( $attachment ) ) {
			return self::error( 'unavailable', 403 );
		}
		$key = self::dispatch_key( $operation, $article, $attachment );
		if ( $dispatch ) {
			$fingerprint = $input['fingerprint'] ?? null;
			$digest      = $input['review_digest'] ?? null;
			if ( ! is_string( $fingerprint ) || 1 !== preg_match( '/\Asha256:[0-9a-f]{64}\z/', $fingerprint )
				|| ! is_string( $digest ) || ! hash_equals( hash_hmac( 'sha256', $fingerprint, $key ), $digest ) ) {
				return self::error( 'invalid_review', 400 );
			}
		}
		$result = npcink_cloud_addon_get_media_derivative_dispatch_receipt( $key );
		if ( is_wp_error( $result ) ) {
			$detail = $result->get_error_data();
			$absent = is_array( $detail ) && 404 === ( $detail['cloud_http_status'] ?? null ) && 'runtime.run_not_found' === ( $detail['cloud_error_code'] ?? null );
			if ( ! $absent || ! $dispatch ) {
				return $absent ? self::response( 'not_observed' ) : self::error( 'lookup_failed', 502 );
			}
			$result = $bridge->dispatch_dialogue_webp( $attachment, $key, $fingerprint );
			if ( is_wp_error( $result ) ) {
				if ( 'npcink_toolbox_ask_media_source_changed' === $result->get_error_code() ) {
					return self::response( 'source_changed' );
				}
				$failure = $result->get_error_data();
				if ( is_array( $failure ) && 429 === ( $failure['cloud_http_status'] ?? null ) ) {
					return self::response( 'capacity_limited' );
				}
				// The transport might have timed out after accepting the job. Never re-submit from a status read.
				return self::response( 'not_observed' );
			}
		}
		$status = $result['status'] ?? '';
		$run_id = $result['run_id'] ?? '';
		if ( 'succeeded' === $status && 1 === preg_match( '/\Arun_[0-9a-f]{32}\z/', $run_id ) ) {
			$verified = $bridge->read_dialogue_webp_result( $run_id, $attachment );
			return self::response( $verified['status'], $run_id, $verified['output'] ?? array() );
		}
		return self::response( $status, $run_id );
	}

	/** Creates a pending Core review only. The browser supplies no plan, Cloud run or artifact. */
	public static function replacement_review( WP_REST_Request $request, Rest_Media_Derivative_Previews $bridge ): WP_REST_Response|WP_Error {
		if ( ! self::replacement_enabled() || ! is_user_logged_in() || ! wp_verify_nonce( (string) $request->get_header( 'X-WP-Nonce' ), 'wp_rest' ) ) {
			return self::error( 'unavailable', 403 );
		}
		$input = $request->get_json_params();
		if ( is_array( $input ) && array_key_exists( 'cloud_batch_scope', $input ) ) {
			$manifest = Smart_Ask_Media_Batch_Preview::replacement_manifest( $input );
			return is_wp_error( $manifest ) ? $manifest : self::propose_replacement( $request, $manifest['article'], $manifest['ids'], $manifest['items'] );
		}
		if ( ! function_exists( 'npcink_cloud_addon_get_media_derivative_dispatch_receipt' ) ) {
			return self::error( 'unavailable', 403 );
		}
		$operation = $input['operation'] ?? null;
		$article   = self::id( $input['article_id'] ?? null, true );
		$ids       = $input['attachment_ids'] ?? null;
		$proof     = $input['batch_proof'] ?? null;
		if ( ! is_array( $input ) || array_diff( array_keys( $input ), array( 'operation', 'article_id', 'attachment_ids', 'batch_proof' ) )
			|| ! self::valid_operation( $operation ) || ! $article || ! is_array( $ids ) || ! $ids || array_keys( $ids ) !== range( 0, count( $ids ) - 1 ) || count( $ids ) > 5
			|| ! is_string( $proof ) ) {
			return self::error( 'invalid', 400 );
		}
		foreach ( $ids as $id ) {
			if ( ! self::id( $id, true ) ) {
				return self::error( 'invalid', 400 );
			}
		}
		if ( count( array_unique( $ids ) ) !== count( $ids ) || ! hash_equals( self::batch_proof( $operation, $article, $ids ), $proof ) ) {
			return self::error( 'invalid_review', 400 );
		}
		if ( ! self::can_read_article( $article ) || ! current_user_can( 'edit_post', $article ) ) {
			return self::error( 'unavailable', 403 );
		}
		foreach ( $ids as $id ) {
			if ( ! self::can_use_attachment( $id ) ) {
				return self::error( 'unavailable', 403 );
			}
		}
		$items = array();
		foreach ( $ids as $id ) {
			$receipt = npcink_cloud_addon_get_media_derivative_dispatch_receipt( self::dispatch_key( $operation, $article, $id ) );
			$run_id  = is_array( $receipt ) ? ( $receipt['run_id'] ?? null ) : null;
			if ( ! is_string( $run_id ) || 1 !== preg_match( '/\Arun_[0-9a-f]{32}\z/', $run_id ) || 'succeeded' !== ( $receipt['status'] ?? null ) ) {
				return self::error( 'replacement_not_ready', 409 );
			}
			$verified = $bridge->read_dialogue_webp_result( $run_id, $id );
			if ( 'succeeded' !== $verified['status'] || empty( $verified['derivative_artifact'] ) ) {
				return self::error( 'replacement_not_ready', 409 );
			}
			$items[] = array(
				'attachment_id'       => $id,
				'derivative_artifact' => $verified['derivative_artifact'],
			);
		}
		return self::propose_replacement( $request, $article, $ids, $items );
	}

	private static function propose_replacement( WP_REST_Request $request, int $article, array $ids, array $items ): WP_REST_Response|WP_Error {
		$planner = function_exists( 'wp_get_ability' ) ? wp_get_ability( self::REPLACEMENT_PLANNER ) : null;
		if ( ! $planner ) {
			return self::error( 'unavailable', 403 );
		}
		$envelope = $planner->execute( array( 'items' => $items ) );
		if ( is_wp_error( $envelope ) ) {
			return $envelope;
		}
		$plan = is_array( $envelope ) && true === ( $envelope['success'] ?? false ) ? ( $envelope['data'] ?? null ) : null;
		if ( ! is_array( $plan ) || count( $plan['write_actions'] ?? array() ) !== count( $ids ) ) {
			return self::error( 'replacement_plan_unavailable', 409 );
		}
		foreach ( $plan['write_actions'] as $index => $action ) {
			if ( ( $ids[ $index ] ?? null ) !== ( $action['input']['attachment_id'] ?? null )
				|| ! in_array( $article, $action['input']['expected_content_reference_post_ids'] ?? array(), true ) ) {
				return self::error( 'replacement_scope_changed', 409 );
			}
		}
		$handoff = new WP_REST_Request( 'POST', self::ADAPTER_PROPOSALS . '/from-plan' );
		$handoff->set_header( 'Content-Type', 'application/json' );
		$handoff->set_header( 'X-WP-Nonce', $request->get_header( 'X-WP-Nonce' ) );
		$handoff->set_body(
			(string) wp_json_encode(
				array(
					'plan_ability_id' => self::REPLACEMENT_PLANNER,
					'plan'            => $plan,
				)
			)
		);
		$result   = rest_do_request( $handoff );
		$data     = $result->get_data();
		$proposal = $data['proposals'][0] ?? array();
		$id       = $proposal['proposal_id'] ?? null;
		if ( $result->get_status() >= 300 || 1 !== ( $data['proposal_count'] ?? null ) || 'pending' !== ( $proposal['status'] ?? null )
			|| ! is_string( $id ) || 1 !== preg_match( '/\A[A-Za-z0-9_-]{1,100}\z/', $id ) ) {
			return self::error( 'replacement_review_unavailable', 409 );
		}
		$response = new WP_REST_Response(
			array(
				'proposal_id'            => $id,
				'direct_wordpress_write' => false,
			),
			201
		);
		$response->header( 'Cache-Control', 'no-store' );
		return $response;
	}

	public static function replacement_enabled(): bool {
		return defined( 'NPCINK_TOOLBOX_SMART_ASK_MEDIA_REPLACEMENT_PILOT' ) && true === NPCINK_TOOLBOX_SMART_ASK_MEDIA_REPLACEMENT_PILOT
			&& self::enabled() && function_exists( 'npcink_cloud_addon_receive_media_derivative_artifact' );
	}

	private static function valid_operation( $value ): bool {
		return is_string( $value ) && 1 === preg_match( '/\A[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}\z/', $value );
	}

	/** Scope integrity only, never accepted by an approval or execution route. */
	private static function batch_proof( string $operation, int $article, array $ids ): string {
		$data = implode( '|', array( 'ask_media_review_v1', get_current_blog_id(), get_current_user_id(), $operation, $article, implode( ',', $ids ), 'webp' ) );
		return hash_hmac( 'sha256', $data, wp_salt( 'auth' ) );
	}

	private static function id( $value, bool $dispatch ): int {
		if ( ! $dispatch && is_string( $value ) && ctype_digit( $value ) && (string) (int) $value === $value ) {
			$value = (int) $value;
		}
		return is_int( $value ) && $value > 0 ? $value : 0;
	}

	public static function can_read_article( int $id ): bool {
		$post = get_post( $id );
		return $post instanceof \WP_Post && 'post' === $post->post_type && 'publish' === $post->post_status && '' === $post->post_password && current_user_can( 'read_post', $id );
	}

	public static function can_use_attachment( int $id ): bool {
		return Smart_Ask::can_use_image_context( $id ) && current_user_can( 'edit_post', $id );
	}

	private static function dispatch_key( string $operation, int $article, int $attachment ): string {
		return 'ask_media_v1_' . hash_hmac( 'sha256', implode( '|', array( get_current_blog_id(), get_current_user_id(), $operation, $article, $attachment, 'webp' ) ), wp_salt( 'auth' ) );
	}

	/** @return WP_REST_Response|WP_Error */
	private static function response( string $status, string $run_id = '', array $output = array() ) {
		if ( ! in_array( $status, array( 'not_observed', 'source_changed', 'capacity_limited' ), true ) && ( ! in_array( $status, array( 'queued', 'running', 'succeeded', 'failed', 'canceled', 'result_unavailable' ), true ) || 1 !== preg_match( '/\Arun_[0-9a-f]{32}\z/', $run_id ) ) ) {
			return self::error( 'lookup_failed', 502 );
		}
		$response = new WP_REST_Response(
			array(
				'status'                 => $status,
				'run_id'                 => $run_id,
				'direct_wordpress_write' => false,
			) + ( $output ? array( 'output' => $output ) : array() )
		);
		$response->header( 'Cache-Control', 'no-store' );
		return $response;
	}

	private static function error( string $reason, int $status ): WP_Error {
		return new WP_Error( 'npcink_toolbox_ask_media_' . $reason, __( 'The media task could not be verified.', 'npcink-workflow-toolbox' ), array( 'status' => $status ) );
	}
}
