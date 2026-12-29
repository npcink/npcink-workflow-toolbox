<?php
/**
 * Bind a reviewed Smart Ask preview to one Cloud batch, without local runtime state.
 *
 * @package Npcink_Toolbox
 */

namespace Npcink_Toolbox;

use Npcink_Cloud_Media_Batch_Transport as Cloud_Batch;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

defined( 'ABSPATH' ) || exit;

final class Smart_Ask_Media_Batch_Preview {
	private const MAX_BATCH_BYTES = 16 * 1024 * 1024;
	private const MIME_TYPES      = array( 'image/jpeg', 'image/png' );

	public static function requested(): bool {
		return defined( 'NPCINK_TOOLBOX_SMART_ASK_MEDIA_BATCH_PILOT' ) && true === NPCINK_TOOLBOX_SMART_ASK_MEDIA_BATCH_PILOT;
	}

	public static function enabled(): bool {
		return self::requested() && Smart_Ask_Media_Preview::enabled() && class_exists( Cloud_Batch::class ) && Cloud_Batch::is_enabled();
	}

	/** Local only. A draft is never a site search result or a model-selected ID. */
	public static function draft( int $id ): ?\WP_Post {
		$post = $id > 0 && self::enabled() ? get_post( $id ) : null;
		return $post instanceof \WP_Post && 'post' === $post->post_type && 'draft' === $post->post_status
			&& '' === $post->post_password && current_user_can( 'read_post', $id ) && current_user_can( 'edit_post', $id ) ? $post : null;
	}

	private static function version( \WP_Post $post ): string {
		return hash( 'sha256', serialize( array( get_current_blog_id(), $post->ID, $post->post_modified_gmt, $post->post_title, $post->post_content, get_post_thumbnail_id( $post->ID ) ) ) );
	}

	public static function editor_context( \WP_Post $post ): string {
		return $post->ID . '.' . wp_create_nonce( 'ask-draft:' . self::version( $post ) );
	}

	public static function from_editor( string $context ): ?\WP_Post {
		if ( ! preg_match( '/\A([1-9][0-9]{0,14})\.([a-zA-Z0-9]{10})\z/', $context, $match ) ) {
			return null;
		}
		$post = self::draft( (int) $match[1] );
		return $post && wp_verify_nonce( $match[2], 'ask-draft:' . self::version( $post ) ) ? $post : null;
	}

	/** Local, session-bound selection only. Never a dispatch or replacement credential. */
	public static function selection( string $context, $conversation, array $selection ): ?string {
		if ( ! self::valid_conversation( $conversation ) || ! self::from_editor( $context ) ) {
			return null;
		}
		$json = (string) wp_json_encode( $selection );
		return wp_create_nonce( 'ask-draft:selection:' . $context . ':' . $conversation . ':' . $json ) . '.' . $json;
	}

	public static function read_selection( string $context, $conversation, $token ): ?array {
		if ( ! self::valid_conversation( $conversation ) || ! is_string( $token ) || strlen( $token ) > 1600 || '.' !== substr( $token, 10, 1 ) ) {
			return null;
		}
		$json = substr( $token, 11 );
		if ( ! wp_verify_nonce( substr( $token, 0, 10 ), 'ask-draft:selection:' . $context . ':' . $conversation . ':' . $json ) ) {
			return null;
		}
		return json_decode( $json, true );
	}

	/**
	 * Project the already reviewed Toolkit inventory for this conversation only.
	 * These integrity proofs cannot authorize or execute a WordPress write.
	 */
	public static function bind_review( array $review, $conversation ): ?array {
		if ( ! self::enabled() || ! self::valid_conversation( $conversation ) || empty( $review['items'] ) || count( $review['items'] ) > 5 ) {
			return null;
		}
		$ids = array_column( $review['items'], 'attachment_id' );
		if ( count( $review['items'] ) !== count( array_unique( $ids ) ) ) {
			return null;
		}
		foreach ( $ids as $id ) {
			if ( ! in_array( get_post_mime_type( $id ), self::MIME_TYPES, true ) ) {
				return null;
			}
		}
		$scope = self::scope( $conversation, $review['operation'], $review['article_id'], implode( ',', $ids ) );
		return array(
			'operation'         => $review['operation'],
			'article_id'        => $review['article_id'],
			'items'             => array_map(
				static fn( $item ) => array_intersect_key(
					$item,
					array(
						'attachment_id' => true,
						'fingerprint'   => true,
					)
				),
				$review['items']
			),
			'cloud_batch_scope' => $scope,
			'manifest_digest'   => self::manifest_digest( $scope, array_column( $review['items'], 'fingerprint' ) ),
		);
	}

	/** @return WP_REST_Response|WP_Error */
	public static function request( WP_REST_Request $request ) {
		if ( ! self::enabled() || ! is_user_logged_in() || ! wp_verify_nonce( (string) $request->get_header( 'X-WP-Nonce' ), 'wp_rest' ) ) {
			return self::error( 'unavailable', 403 );
		}
		$dispatch = 'POST' === $request->get_method();
		$input    = $dispatch ? $request->get_json_params() : $request->get_query_params();
		$allowed  = array( 'conversation', 'operation', 'article_id', 'attachment_ids', 'cloud_batch_scope' );
		if ( ! is_array( $input ) || array_diff( array_keys( $input ), array_merge( $allowed, $dispatch ? array( 'fingerprints', 'manifest_digest' ) : array( 'rest_route' ) ) ) ) {
			return self::error( 'invalid', 400 );
		}
		$bound = self::resolve_scope( $input );
		if ( is_wp_error( $bound ) ) {
			return $bound;
		}
		$ids          = $bound['ids'];
		$scope        = $bound['scope'];
		$fingerprints = $input['fingerprints'] ?? null;
		$digest       = $input['manifest_digest'] ?? null;
		if ( $dispatch ) {
			if ( ! is_array( $fingerprints ) || array_keys( $fingerprints ) !== array_keys( $ids ) || ! is_string( $digest ) ) {
				return self::error( 'invalid_review', 400 );
			}
			foreach ( $fingerprints as $fingerprint ) {
				if ( ! self::valid_fingerprint( $fingerprint ) ) {
					return self::error( 'invalid_review', 400 );
				}
			}
			if ( ! hash_equals( self::manifest_digest( $scope, $fingerprints ), $digest ) ) {
				return self::error( 'invalid_review', 400 );
			}
		}
		$key     = 'ask_media_batch_v1_' . $scope;
		$receipt = Cloud_Batch::recover( $key );
		if ( ! is_wp_error( $receipt ) ) {
			return self::receipt( $receipt, $ids );
		}
		$failure = $receipt->get_error_data();
		if ( ! is_array( $failure ) || 404 !== ( $failure['cloud_http_status'] ?? null ) || 'runtime.run_not_found' !== ( $failure['cloud_error_code'] ?? null ) ) {
			return self::error( 'lookup_failed', 502 );
		}
		if ( ! $dispatch || ! is_array( $fingerprints ) ) {
			return self::response( 'not_observed' );
		}
		$uploads   = wp_get_upload_dir();
		$root      = realpath( (string) ( $uploads['basedir'] ?? '' ) );
		$files     = array();
		$remaining = self::source_byte_budget();
		foreach ( $ids as $index => $id ) {
			$path = get_attached_file( $id );
			$real = is_string( $path ) ? realpath( $path ) : false;
			$mime = get_post_mime_type( $id );
			// Normalize Windows only: a backslash is a literal filename character on Unix.
			if ( '\\' === DIRECTORY_SEPARATOR && false !== $root && false !== $real ) {
				$root = wp_normalize_path( $root );
				$real = wp_normalize_path( $real );
			}
			$prefix = false === $root ? '' : rtrim( $root, '/' ) . '/';
			if ( false === $root || false === $real || ! str_starts_with( $real, $prefix ) || ! is_file( $real ) || ! is_readable( $real ) || ! in_array( $mime, self::MIME_TYPES, true ) ) {
				return self::response( 'source_changed' );
			}
			if ( wp_filesize( $real ) > $remaining || $remaining < 1 ) {
				return self::response( 'source_budget_exceeded' );
			}
			$bytes = @file_get_contents( $real, false, null, 0, $remaining + 1 ); // Bound the read even if the file grows after the stat.
			if ( is_string( $bytes ) && strlen( $bytes ) > $remaining ) {
				return self::response( 'source_budget_exceeded' );
			}
			if ( ! is_string( $bytes ) || '' === $bytes
				|| ! hash_equals( $fingerprints[ $index ], 'sha256:' . hash( 'sha256', $bytes ) )
				|| ( ( @getimagesizefromstring( $bytes ) ?: array() )['mime'] ?? null ) !== $mime ) {
				return self::response( 'source_changed' );
			}
			$remaining -= strlen( $bytes );
			$files[]    = array(
				'contents'  => $bytes,
				'mime_type' => $mime,
				'filename'  => 'source-' . ( $index + 1 ) . ( 'image/jpeg' === $mime ? '.jpg' : '.png' ),
			);
		}
		$sources = array();
		foreach ( $files as $index => $file ) {
			$source = Cloud_Batch::upload_source( $file, $key . '_source_' . ( $index + 1 ) );
			if ( is_wp_error( $source ) ) {
				return self::dispatch_error( $source );
			}
			$sources[] = $source;
		}
		$receipt = Cloud_Batch::submit( $sources, $key );
		return is_wp_error( $receipt ) ? self::dispatch_error( $receipt ) : self::receipt( $receipt, $ids );
	}

	/** Leave room for multipart and HTTP buffers; never raise the site's PHP limit. */
	private static function source_byte_budget(): int {
		$limit = wp_convert_hr_to_bytes( (string) ini_get( 'memory_limit' ) );
		if ( $limit < 0 ) {
			return self::MAX_BATCH_BYTES;
		}
		$available = max( 0, $limit - memory_get_usage( true ) - 16 * 1024 * 1024 );
		return min( self::MAX_BATCH_BYTES, intdiv( $available, 4 ) );
	}

	/** Resolve all artifacts of the admitted batch for a new Core review. Never dispatch. */
	public static function replacement_manifest( array $input ): array|WP_Error {
		if ( ! self::enabled() ) {
			return self::error( 'unavailable', 403 );
		}
		if ( array_diff( array_keys( $input ), array( 'conversation', 'operation', 'article_id', 'attachment_ids', 'cloud_batch_scope' ) ) ) {
			return self::error( 'invalid_review', 400 );
		}
		$bound = self::resolve_scope( $input );
		if ( is_wp_error( $bound ) ) {
			return $bound;
		}
		if ( ! current_user_can( 'edit_post', $bound['article'] ) ) {
			return self::error( 'unavailable', 403 );
		}
		$receipt = Cloud_Batch::recover( 'ask_media_batch_v1_' . $bound['scope'] );
		if ( is_wp_error( $receipt ) || 'succeeded' !== $receipt['status'] || 'complete' !== $receipt['outcome'] || count( $receipt['items'] ) !== count( $bound['ids'] ) ) {
			return self::error( 'replacement_not_ready', 409 );
		}
		$items     = array();
		$artifacts = array();
		foreach ( $bound['ids'] as $index => $id ) {
			$item     = $receipt['items'][ $index ] ?? array();
			$artifact = $item['derivative_artifact'] ?? null;
			if ( $index + 1 !== ( $item['position'] ?? null ) || 'succeeded' !== ( $item['status'] ?? null ) || true !== ( $item['artifact_available'] ?? null ) || ! is_array( $artifact ) ) {
				return self::error( 'replacement_not_ready', 409 );
			}
			$verified = Rest_Media_Derivative_Previews::verify_dialogue_webp_artifact( $artifact, $id );
			if ( 'succeeded' !== $verified['status'] || in_array( $artifact['artifact_id'], $artifacts, true ) ) {
				return self::error( 'replacement_not_ready', 409 );
			}
			$artifacts[] = $artifact['artifact_id'];
			$items[]     = array(
				'attachment_id'       => $id,
				'derivative_artifact' => $verified['derivative_artifact'],
			);
		}
		return $bound + array( 'items' => $items );
	}

	/** @return array{article:int,ids:list<int>,scope:string}|WP_Error */
	private static function resolve_scope( array $input ): array|WP_Error {
		$operation    = $input['operation'] ?? null;
		$conversation = $input['conversation'] ?? null;
		$id_list      = $input['attachment_ids'] ?? null;
		$article      = $input['article_id'] ?? null;
		$scope        = $input['cloud_batch_scope'] ?? null;
		if ( ! self::valid_conversation( $conversation ) || ! is_string( $operation ) || ! preg_match( '/\A[0-9a-f-]{36}\z/', $operation )
			|| ! is_string( $id_list ) || ! preg_match( '/\A[1-9][0-9]{0,14}(?:,[1-9][0-9]{0,14}){0,4}\z/', $id_list )
			|| ! ( is_int( $article ) || ( is_string( $article ) && preg_match( '/\A[1-9][0-9]{0,14}\z/', $article ) ) ) || $article <= 0
			|| ! is_string( $scope ) || ! hash_equals( self::scope( $conversation, $operation, (int) $article, $id_list ), $scope ) ) {
			return self::error( 'invalid_review', 400 );
		}
		$ids = array_map( 'intval', explode( ',', $id_list ) );
		if ( count( array_unique( $ids ) ) !== count( $ids ) || ( ! Smart_Ask_Media_Preview::can_read_article( (int) $article ) && ! self::draft( (int) $article ) ) ) {
			return self::error( 'unavailable', 403 );
		}
		foreach ( $ids as $id ) {
			if ( ! Smart_Ask_Media_Preview::can_use_attachment( $id ) ) {
				return self::error( 'unavailable', 403 );
			}
		}
		return array(
			'article' => (int) $article,
			'ids'     => $ids,
			'scope'   => $scope,
		);
	}

	private static function valid_conversation( $value ): bool {
		return is_string( $value ) && 1 === preg_match( '/\A[a-z0-9-]{12,64}\z/', $value );
	}

	private static function valid_fingerprint( $value ): bool {
		return is_string( $value ) && 1 === preg_match( '/\Asha256:[0-9a-f]{64}\z/', $value );
	}

	private static function scope( string $conversation, string $operation, int $article, string $id_list ): string {
		$parts = array( 'ask_media_batch_v1', get_current_blog_id(), get_current_user_id(), $conversation, $operation, $article, $id_list );
		$draft = self::draft( $article );
		if ( $draft ) {
			$parts[] = self::version( $draft );
		}
		return hash_hmac( 'sha256', implode( '|', $parts ), wp_salt( 'auth' ) );
	}

	private static function manifest_digest( string $scope, array $fingerprints ): string {
		return hash_hmac( 'sha256', 'ask_media_batch_manifest_v1|' . $scope . '|' . implode( '|', $fingerprints ), wp_salt( 'auth' ) );
	}

	private static function dispatch_error( WP_Error $error ): WP_REST_Response {
		$data = $error->get_error_data();
		return self::response( is_array( $data ) && 429 === ( $data['cloud_http_status'] ?? null ) ? 'capacity_limited' : 'not_observed' );
	}

	/** @param list<int> $ids Reviewed attachments in the same order as the Cloud receipt. */
	private static function receipt( array $receipt, array $ids ): WP_REST_Response|WP_Error {
		if ( count( $receipt['items'] ) !== count( $ids ) ) {
			return self::error( 'invalid_receipt', 502 );
		}
		$items = array();
		foreach ( $ids as $index => $id ) {
			$item   = $receipt['items'][ $index ] ?? array();
			$status = $index + 1 === ( $item['position'] ?? null ) ? $item['status'] : 'result_unavailable';
			$output = array();
			if ( 'succeeded' === $status ) {
				$artifact = $item['derivative_artifact'] ?? null;
				$verified = true === ( $item['artifact_available'] ?? null ) && is_array( $artifact )
					? Rest_Media_Derivative_Previews::verify_dialogue_webp_artifact( $artifact, $id )
					: array( 'status' => 'result_unavailable' );
				$status   = $verified['status'];
				if ( 'succeeded' === $status ) {
					$output = array_intersect_key(
						$verified['output'],
						array(
							'format'                => true,
							'width'                 => true,
							'height'                => true,
							'filesize_bytes'        => true,
							'source_filesize_bytes' => true,
						)
					);
				}
			}
			$items[] = array( 'status' => $status ) + ( $output ? array( 'output' => $output ) : array() );
		}
		return self::response(
			$receipt['status'],
			array(
				'run_id'  => $receipt['run_id'],
				'outcome' => $receipt['outcome'],
				'items'   => $items,
			)
		);
	}

	private static function response( string $status, array $data = array() ): WP_REST_Response {
		$response = new WP_REST_Response(
			array(
				'status'                 => $status,
				'direct_wordpress_write' => false,
			) + $data
		);
		$response->header( 'Cache-Control', 'no-store' );
		return $response;
	}

	private static function error( string $reason, int $status ): WP_Error {
		return new WP_Error( 'npcink_toolbox_ask_media_batch_' . $reason, __( 'The media task could not be verified.', 'npcink-workflow-toolbox' ), array( 'status' => $status ) );
	}
}
