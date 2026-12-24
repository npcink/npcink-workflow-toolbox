<?php
/**
 * Focused behavior checks for media-recognition Cloud errors and visual projection reuse.
 *
 * @package Npcink_Toolbox
 */

namespace {
	if ( ! defined( 'ABSPATH' ) ) {
		define( 'ABSPATH', __DIR__ . '/wp-stub/' );
	}

	if ( ! class_exists( 'WP_Error' ) ) {
		class WP_Error {
			private string $code;

			public function __construct( string $code ) {
				$this->code = $code;
			}

			public function get_error_code(): string {
				return $this->code;
			}
		}
	}

	function get_option( $key, $default ) { return $GLOBALS['media_options'][ $key ] ?? $default; }
	function add_option( $key, $value ) {
		if ( isset( $GLOBALS['media_options'][ $key ] ) ) { return false; }
		$GLOBALS['media_options'][ $key ] = $value;
		return true;
	}
	function delete_option( $key ) { unset( $GLOBALS['media_options'][ $key ] ); }
	function wp_generate_uuid4() { return 'editor-test-lock'; }
	function is_wp_error( $value ): bool {
		return $value instanceof WP_Error;
	}

	function wp_basename( $value ) { return basename( $value ); }
	function wp_parse_url( $url, $component ) { return parse_url( $url, $component ); }
	function wp_json_encode( $value ) { return json_encode( $value ); }
	function sanitize_file_name( $value ) { return $value; }

	function absint( $value ): int {
		return max( 0, (int) $value );
	}

	function sanitize_key( $value ): string {
		return preg_replace( '/[^a-z0-9_-]/', '', strtolower( (string) $value ) ) ?? '';
	}

	function sanitize_text_field( $value ): string {
		return trim( (string) $value );
	}

	function sanitize_textarea_field( $value ): string {
		return trim( (string) $value );
	}

	function __( string $value, string $domain = '' ): string {
		return $value;
	}

	$GLOBALS['npcink_toolbox_media_test_meta'] = array();

	function get_post_meta( int $post_id, string $key, bool $single = false ) {
		unset( $single );
		return $GLOBALS['npcink_toolbox_media_test_meta'][ $post_id ][ $key ] ?? array();
	}

	$GLOBALS['npcink_toolbox_media_provider_calls'] = 0;

	function npcink_cloud_addon_request_image_context_evidence( array $request, string $trace_id, string $idempotency_key ) {
		++$GLOBALS['npcink_toolbox_media_provider_calls'];
		$GLOBALS['npcink_toolbox_media_last_request'] = $request;
		return $GLOBALS['npcink_toolbox_media_vision_result'] ?? new WP_Error( 'cloud_media_recognition_temporarily_unavailable' );
	}

	if ( ! function_exists( 'apply_filters' ) ) {
		function apply_filters( string $tag, $value, ...$args ) {
			if ( 'npcink_toolbox_site_knowledge_cloud_request' === $tag ) {
				if ( 'npcink-cloud/site-knowledge-status' === ( $args[1] ?? '' ) ) {
					$GLOBALS['lookup_ids'][] = $args[0]['input']['media_attachment_ids'];
					if ( isset( $GLOBALS['invalid_receipt'] ) ) {
						return array( 'status' => 'ok', 'data' => array( 'result' => array( 'status' => 'ready' ) + $GLOBALS['invalid_receipt'] ) );
					}
					if ( ! empty( $GLOBALS['fail_evidence_lookup'] ) ) {
						return new WP_Error( 'evidence_lookup_failed' );
					}
					return array( 'status' => 'ok', 'data' => array( 'result' => array( 'status' => 'ready', 'media_evidence_items' => $GLOBALS['npcink_toolbox_media_cache'] ?? array() ) ) );
				}
				$GLOBALS['npcink_toolbox_media_projection'][] = $args[0]['input'];
				return array( 'status' => 'ok', 'data' => array( 'run_id' => 'sync-1', 'status' => 'queued' ) );
			}
			return $value;
		}
	}

	define( 'MB_IN_BYTES', 1024 * 1024 );
	function get_attached_file( int $id ) { return $GLOBALS['npcink_toolbox_media_files'][ $id ] ?? ''; }
	function wp_upload_dir(): array { return array( 'basedir' => sys_get_temp_dir() ); }
	function trailingslashit( string $path ): string { return rtrim( $path, '/' ) . '/'; }
	function wp_get_image_mime( string $path ): string { return 'image/png'; }
	function esc_url_raw( string $url, array $protocols = array() ): string { return $url; }
	function npcink_cloud_addon_upload_toolbox_site_media_visual_source( array $source, string $trace, string $key ): array {
		++$GLOBALS['npcink_toolbox_media_upload_calls'];
		if ( $GLOBALS['npcink_toolbox_media_upload_calls'] === ( $GLOBALS['fail_upload_at'] ?? 0 ) ) { return array(); }
		return array( 'artifact_id' => 'art_0123456789abcdef0123456789abcdef' );
	}

	function npcink_toolbox_media_recognition_error_assert( bool $condition, string $message ): void {
		if ( ! $condition ) {
			fwrite( STDERR, "FAIL: {$message}\n" );
			exit( 1 );
		}
		echo "PASS: {$message}\n";
	}
}

namespace Npcink_Toolbox {
	final class Settings {
		public function raw_responses_enabled(): bool { return false; }
	}
}

namespace {
	require_once dirname( __DIR__ ) . '/tests/load-provider-client.php';

	$client  = new Npcink_Toolbox\Provider_Client( new Npcink_Toolbox\Settings() );
	$request = array(
		'contract_version'       => 'image_context_evidence_request.v1',
		'write_posture'          => 'suggestion_only',
		'direct_wordpress_write' => false,
		'idempotency_scope'      => 'site_media_semantic_index',
		'items'                  => array(
			array(
				'attachment_id'    => 42,
				'media_fingerprint' => str_repeat( 'a', 64 ),
			),
		),
	);

	$background_request                  = $request;
	$background_request['dispatch_mode'] = 'background_completion';
	$background_result                   = $client->request_image_context_evidence( $background_request );

	npcink_toolbox_media_recognition_error_assert(
		is_wp_error( $background_result )
			&& 'cloud_media_recognition_temporarily_unavailable' === $background_result->get_error_code(),
		'Background media recognition returns the Cloud WP_Error without a PHP return-type failure.'
	);

	$interactive_result = $client->request_image_context_evidence( $request );
	npcink_toolbox_media_recognition_error_assert(
		array() === $interactive_result,
		'Interactive image evidence keeps the existing non-blocking empty fallback.'
	);

	$provider_calls_before_cache_only = $GLOBALS['npcink_toolbox_media_provider_calls'];
	$cache_only_result = $client->resolve_media_image_context_evidence( $request, false, '', false );
	npcink_toolbox_media_recognition_error_assert(
		is_array( $cache_only_result )
			&& 0 === (int) ( $cache_only_result['submitted_count'] ?? -1 )
			&& array( 42 ) === ( $cache_only_result['recognition_required_attachment_ids'] ?? array() )
			&& $provider_calls_before_cache_only === $GLOBALS['npcink_toolbox_media_provider_calls'],
		'Cache-only visual evidence resolution reports the miss without calling Cloud recognition.'
	);

	$reflection = new \ReflectionClass( $client );
	$fingerprint_method = $reflection->getMethod( 'runtime_safe_media_fingerprint' );
	$fingerprint_method->setAccessible( true );
	npcink_toolbox_media_recognition_error_assert(
		'sha256:' . str_repeat( 'a', 64 ) === $fingerprint_method->invoke( $client, str_repeat( 'A', 64 ) ),
		'Current media fingerprints normalize a raw SHA-256 digest to the canonical lowercase format.'
	);
	npcink_toolbox_media_recognition_error_assert(
		'' === $fingerprint_method->invoke( $client, 'attachment-42' ),
		'Unknown media identity values fail closed instead of being hashed into a fake file fingerprint.'
	);

	$reuse_method = $reflection->getMethod( 'media_visual_evidence_reuse_policy' );
	$reuse_method->setAccessible( true );
	$current_fingerprint = 'sha256:' . str_repeat( 'b', 64 );
	$evidence_fingerprint = 'sha256:' . str_repeat( 'a', 64 );
	npcink_toolbox_media_recognition_error_assert(
		'reuse' === $reuse_method->invoke( $client, 42, $current_fingerprint, $current_fingerprint, array() ),
		'Visual evidence for the exact current file fingerprint is reused without replacement lineage.'
	);
	$GLOBALS['npcink_toolbox_media_test_meta'][42]['_npcink_ai_media_file_replacement_history'] = array(
		array(
			'new_media_fingerprint' => $current_fingerprint,
			'derived_from_media_fingerprint' => 'sha256:' . str_repeat( 'c', 64 ),
			'visual_reuse_policy'   => 'reuse',
			'transform_facts'       => array( 'encoding_mode' => 'lossless' ),
		),
	);
	npcink_toolbox_media_recognition_error_assert(
		'' === $reuse_method->invoke( $client, 42, $current_fingerprint, $evidence_fingerprint, array() ),
		'Visual evidence is rejected when replacement lineage does not derive from its fingerprint.'
	);
	$GLOBALS['npcink_toolbox_media_test_meta'][42]['_npcink_ai_media_file_replacement_history'][0]['derived_from_media_fingerprint'] = $evidence_fingerprint;
	$GLOBALS['npcink_toolbox_media_test_meta'][42]['_npcink_ai_media_file_replacement_history'][0]['visual_reuse_policy'] = 'reuse_with_human_check';
	npcink_toolbox_media_recognition_error_assert(
		'reuse_with_human_check' === $reuse_method->invoke( $client, 42, $current_fingerprint, $evidence_fingerprint, array() ),
		'Lineage-matched visual evidence remains available only with its human-check policy.'
	);
	$GLOBALS['npcink_toolbox_media_test_meta'][42]['_npcink_ai_media_file_replacement_history'][0]['visual_reuse_policy'] = 'requires_reidentification';
	npcink_toolbox_media_recognition_error_assert(
		'' === $reuse_method->invoke( $client, 42, $current_fingerprint, $evidence_fingerprint, array() ),
		'Visual evidence requiring reidentification is never reused after a replacement.'
	);
	// Exercise the real local upload -> vision -> Cloud projection seam.
	$first_file = tempnam( sys_get_temp_dir(), 'npcink-visual-' );
	$changed_file = tempnam( sys_get_temp_dir(), 'npcink-visual-' );
	register_shutdown_function( static function () use ( $first_file, $changed_file ): void {
		unlink( $first_file );
		unlink( $changed_file );
	} );
	file_put_contents( $first_file, base64_decode( 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jf1sAAAAASUVORK5CYII=' ) );
	file_put_contents( $changed_file, file_get_contents( $first_file ) . 'changed-file-bytes' );
	$GLOBALS['npcink_toolbox_media_files'][42] = $first_file;
	$GLOBALS['npcink_toolbox_media_upload_calls'] = 0;
	$GLOBALS['npcink_toolbox_media_projection'] = array();
	$GLOBALS['npcink_toolbox_media_vision_result'] = array(
		'contract_version' => 'image_context_evidence.v1',
		'run_id' => 'run_visual_projection',
		'model_id' => 'vision-model',
		'write_posture' => 'suggestion_only',
		'direct_wordpress_write' => false,
		'items' => array( array( 'attachment_id' => 42, 'status' => 'ready', 'visual_summary' => 'A red sunset over the sea.', 'source' => 'hosted_vision_model' ) ),
	);
	$request['items'][0]['url'] = 'https://site.local/uploads/sunset.png';
	$GLOBALS['fail_evidence_lookup'] = true;
	$before = $GLOBALS['npcink_toolbox_media_provider_calls'];
	$interactive = $client->resolve_media_image_context_evidence( $request, true, 'test-upload' );
	$background = $client->resolve_media_image_context_evidence( $request + array( 'dispatch_mode' => 'background_completion' ), true, 'test-upload' );
	npcink_toolbox_media_recognition_error_assert(
		array() === $interactive && is_wp_error( $background ) && 'evidence_lookup_failed' === $background->get_error_code()
		&& 0 === $GLOBALS['npcink_toolbox_media_upload_calls'] && $before === $GLOBALS['npcink_toolbox_media_provider_calls'] && ! $GLOBALS['npcink_toolbox_media_projection'],
		'Unknown evidence stops interactive and background uploads, recognition and projection.'
	);
	unset( $GLOBALS['fail_evidence_lookup'] );
	$foreign = array( 'attachment_id' => 99, 'visual_evidence' => array(), 'media_fingerprint' => 'foreign' );
	foreach ( array( array(), array( 'media_evidence_items' => false ), array( 'media_evidence_items' => array( null ) ), array( 'media_evidence_items' => array( $foreign ) ) ) as $invalid_receipt ) {
		$interactive = $client->resolve_media_image_context_evidence( $request, true, 'test-upload' );
		$background = $client->resolve_media_image_context_evidence( $request + array( 'dispatch_mode' => 'background_completion' ), true, 'test-upload' );
		npcink_toolbox_media_recognition_error_assert(
			array() === $interactive && is_wp_error( $background ) && 0 === $GLOBALS['npcink_toolbox_media_upload_calls']
			&& $before === $GLOBALS['npcink_toolbox_media_provider_calls'] && ! $GLOBALS['npcink_toolbox_media_projection'],
			'An incomplete or foreign receipt cannot authorize a fresh upload or recognition.'
		);
	}
	unset( $GLOBALS['invalid_receipt'] );
	$first = $client->resolve_media_image_context_evidence( $request, true, 'test-upload' );
	$projection = $GLOBALS['npcink_toolbox_media_projection'][0]['media_items'][0] ?? array();
	$vision_request = $GLOBALS['npcink_toolbox_media_last_request']['items'][0] ?? array();
	npcink_toolbox_media_recognition_error_assert(
		1 === $first['recognized_count'] && true === $first['projection_queued']
		&& 'art_0123456789abcdef0123456789abcdef' === ( $projection['source_artifact_id'] ?? '' )
		&& $projection['source_artifact_id'] === ( $vision_request['source_artifact_id'] ?? '' )
		&& $request['items'][0]['url'] === ( $projection['url'] ?? '' ) && ! isset( $vision_request['url'] )
		&& 'sha256:' . hash_file( 'sha256', $first_file ) === ( $projection['media_fingerprint'] ?? '' )
		&& 'run_visual_projection' === ( $projection['vision_run_id'] ?? '' )
		&& 'vision-model' === ( $projection['vision_model_id'] ?? '' ),
		'Local visual projection retains the uploaded artifact, original URL, current fingerprint and Cloud provenance.'
	);
	$GLOBALS['npcink_toolbox_media_cache'] = array( array(
		'attachment_id' => 42,
		'media_fingerprint' => $projection['media_fingerprint'],
		'visual_evidence' => array( 'status' => 'ready', 'visual_summary' => $projection['visual_summary'] ),
	) );
	$GLOBALS['invalid_receipt'] = array( 'media_evidence_items' => $GLOBALS['npcink_toolbox_media_cache'], 'media_delivery' => array( 'environment' => 'production', 'generation' => 'g1', 'enabled' => true ) );
	$managed = $client->resolve_media_image_context_evidence( $request, false, '', false );
	npcink_toolbox_media_recognition_error_assert( true === $managed['managed_media'] && 1 === $managed['reused_count'], 'Cloud delivery scope survives status normalization without exposing the manifest.' );
	unset( $GLOBALS['invalid_receipt'] );
	$vision_calls = $GLOBALS['npcink_toolbox_media_provider_calls'];
	$second = $client->resolve_media_image_context_evidence( $request, true, 'test-upload' );
	npcink_toolbox_media_recognition_error_assert(
		1 === $second['reused_count'] && 0 === $second['recognized_count']
		&& $vision_calls === $GLOBALS['npcink_toolbox_media_provider_calls']
		&& 1 === $GLOBALS['npcink_toolbox_media_upload_calls']
		&& 1 === count( $GLOBALS['npcink_toolbox_media_projection'] ),
		'Cloud ready evidence for the same file avoids another upload, recognition or projection.'
	);
	$GLOBALS['npcink_toolbox_media_files'][42] = $changed_file;
	$changed = $client->resolve_media_image_context_evidence( $request, true, 'test-upload' );
	npcink_toolbox_media_recognition_error_assert(
		0 === $changed['reused_count'] && 1 === $changed['recognized_count']
		&& true === $changed['projection_queued'] && 2 === count( $GLOBALS['npcink_toolbox_media_projection'] )
		&& $vision_calls + 1 === $GLOBALS['npcink_toolbox_media_provider_calls']
		&& 'sha256:' . hash_file( 'sha256', $changed_file ) === ( $GLOBALS['npcink_toolbox_media_projection'][1]['media_items'][0]['media_fingerprint'] ?? '' ),
		'Changed file bytes reject stale Cloud evidence and project the newly recognized fingerprint.'
	);
	unset( $GLOBALS['npcink_toolbox_media_vision_result'] );
	$projection_count = count( $GLOBALS['npcink_toolbox_media_projection'] );
	$failed = $client->resolve_media_image_context_evidence( $request, true, 'test-upload' );
	npcink_toolbox_media_recognition_error_assert(
		0 === $failed['recognized_count'] && false === $failed['projection_queued']
		&& $projection_count === count( $GLOBALS['npcink_toolbox_media_projection'] ),
		'Failed recognition does not create a visual projection or a reusable success.'
	);

	foreach ( array( 'Rest_Controller_Support', 'Rest_Editor_Flow_Cache', 'Rest_Editor_Audio_Text', 'Rest_Editor_Media_Alt' ) as $class ) {
		require_once dirname( __DIR__ ) . '/includes/' . $class . '.php';
	}
	$editor = new Npcink_Toolbox\Rest_Editor_Media_Alt( $client );
	$image = array( 'attachment_id' => 42, 'url' => $request['items'][0]['url'], 'block_name' => 'core/image' );
	$context = array( 'media_items' => array( $image + array( 'occurrence_id' => 'a' ), $image + array( 'occurrence_id' => 'b' ) ) );
	$consent = $context + array( 'visual_recognition_consent' => true );
	$GLOBALS['lookup_ids'] = array();
	$GLOBALS['fail_evidence_lookup'] = true;
	$calls = $GLOBALS['npcink_toolbox_media_provider_calls'];
	$uploads = $GLOBALS['npcink_toolbox_media_upload_calls'];
	$error = $editor->editor_article_image_alt_suggestions( $consent );
	npcink_toolbox_media_recognition_error_assert(
		array( array( 42 ) ) === $GLOBALS['lookup_ids'] && 0 === $error['visual_recognition_required_count']
		&& 'unavailable' === $error['items'][0]['visual_evidence_status'] && ! $error['direct_wordpress_write'],
		'Two occurrences share one lookup; failure does not offer paid recognition.'
	);
	unset( $GLOBALS['fail_evidence_lookup'] );
	$miss = $editor->editor_article_image_alt_suggestions( $context );
	npcink_toolbox_media_recognition_error_assert( 2 === $miss['visual_recognition_required_count'] && 'recognition_required' === $miss['items'][1]['visual_evidence_status'], 'A confirmed miss offers explicit recognition.' );
	$GLOBALS['npcink_toolbox_media_files'][42] = $first_file;
	$hit = $editor->editor_article_image_alt_suggestions( $consent );
	npcink_toolbox_media_recognition_error_assert(
		'none' === $hit['provider_execution'] && 1 === $hit['visual_receipt']['reused_count'] && 2 === $hit['visual_evidence_used_count']
		&& 'site_knowledge_projection' === $hit['items'][0]['visual_evidence_status'] && $calls === $GLOBALS['npcink_toolbox_media_provider_calls']
		&& $uploads === $GLOBALS['npcink_toolbox_media_upload_calls'], 'Consent is not execution: cache-only review never uploads or recognizes.'
	);
	$GLOBALS['npcink_toolbox_media_cache'] = array();
	$GLOBALS['npcink_toolbox_media_vision_result'] = array(
		'contract_version' => 'image_context_evidence.v1', 'run_id' => 'run_pending', 'status' => 'queued',
		'write_posture' => 'suggestion_only', 'direct_wordpress_write' => false, 'items' => array(),
	);
	$background = $client->resolve_media_image_context_evidence( $request + array( 'dispatch_mode' => 'background_completion' ), false, 'plan-1' );
	$plan = 'npcink_toolbox_media_recognition_continuation';
	$GLOBALS['media_options'][ $plan ] = array( 'state' => 'processing', 'run_id' => 'private-background-id', 'submitted_fingerprints' => $background['submitted_fingerprints'] );
	$calls = $GLOBALS['npcink_toolbox_media_provider_calls'];
	$uploads = $GLOBALS['npcink_toolbox_media_upload_calls'];
	foreach ( array( $context, $consent ) as $check ) {
		$held = $editor->editor_article_image_alt_suggestions( $check );
		npcink_toolbox_media_recognition_error_assert( 'processing' === $held['items'][0]['visual_evidence_status'] && 0 === $held['visual_recognition_required_count'] && '' === $held['visual_receipt']['run_id'] && 0 === $held['visual_receipt']['submitted_count'] && $calls === $GLOBALS['npcink_toolbox_media_provider_calls'] && $uploads === $GLOBALS['npcink_toolbox_media_upload_calls'], 'Pending background bytes block editor resubmission without leaking the run.' );
	}
	$GLOBALS['npcink_toolbox_media_files'][42] = $changed_file;
	$replacement = $editor->editor_article_image_alt_suggestions( $context );
	npcink_toolbox_media_recognition_error_assert( 2 === $replacement['visual_recognition_required_count'], 'A different file does not inherit the pending byte identity.' );
	$GLOBALS['npcink_toolbox_media_files'][42] = $first_file;
	unset( $GLOBALS['media_options'][ $plan ] );
	$GLOBALS['media_options'][ $plan . '_lock' ] = array( 'token' => 'other', 'acquired_at' => time() );
	$busy = $editor->editor_article_image_alt_suggestions( $consent );
	npcink_toolbox_media_recognition_error_assert( 'processing' === $busy['items'][0]['visual_evidence_status'] && 'other' === $GLOBALS['media_options'][ $plan . '_lock' ]['token'] && $calls === $GLOBALS['npcink_toolbox_media_provider_calls'], 'Busy cron lock is neither bypassed nor released by the editor.' );
	unset( $GLOBALS['media_options'][ $plan . '_lock' ] );
	$pending = $editor->editor_article_image_alt_suggestions( $consent );
	npcink_toolbox_media_recognition_error_assert(
		'processing' === $pending['items'][0]['visual_evidence_status'] && 0 === $pending['visual_recognition_required_count']
		&& 'run_pending' === $pending['visual_receipt']['run_id'] && 'queued' === $pending['visual_receipt']['status']
		&& 1 === $pending['visual_receipt']['submitted_count'] && ! $pending['visual_receipt']['projection_queued'], 'Accepted work retains the Cloud receipt and offers no duplicate submission.'
	);
	$calls = $GLOBALS['npcink_toolbox_media_provider_calls'];
	$uploads = $GLOBALS['npcink_toolbox_media_upload_calls'];
	$GLOBALS['run_phase'] = 'queued';
	foreach ( array( $context, $consent ) as $again ) {
		$guarded = $editor->editor_article_image_alt_suggestions( $again );
		npcink_toolbox_media_recognition_error_assert( 'processing' === $guarded['items'][0]['visual_evidence_status'] && ! $guarded['visual_recognition_required_count'] && $calls === $GLOBALS['npcink_toolbox_media_provider_calls'] && $uploads === $GLOBALS['npcink_toolbox_media_upload_calls'], 'Editor refresh and renewed consent never resubmit its own queued bytes.' );
	}
	$mix = $consent;
	$mix['media_items'][1]['attachment_id'] = 43;
	$GLOBALS['npcink_toolbox_media_files'][43] = $changed_file;
	$editor->editor_article_image_alt_suggestions( $mix );
	npcink_toolbox_media_recognition_error_assert( array( 43 ) === array_column( $GLOBALS['npcink_toolbox_media_last_request']['items'], 'attachment_id' ) && $uploads + 1 === $GLOBALS['npcink_toolbox_media_upload_calls'], 'Mixed editor batch submits only the unrelated miss.' );
	$GLOBALS['result_id'] = '42';
	$GLOBALS['run_phase'] = 'succeeded';
	foreach ( array( 'poll_error', 'result_error' ) as $error_key ) {
		$GLOBALS[ $error_key ] = true;
		$before = array( $GLOBALS['npcink_toolbox_media_provider_calls'], $GLOBALS['npcink_toolbox_media_upload_calls'] );
		$held = $editor->editor_article_image_alt_suggestions( $consent );
		npcink_toolbox_media_recognition_error_assert( 'processing' === $held['items'][0]['visual_evidence_status'] && $before === array( $GLOBALS['npcink_toolbox_media_provider_calls'], $GLOBALS['npcink_toolbox_media_upload_calls'] ), 'Failed ' . $error_key . ' keeps original editor receipt.' );
		unset( $GLOBALS[ $error_key ] );
	}
	$recovered = $editor->editor_article_image_alt_suggestions( $context );
	npcink_toolbox_media_recognition_error_assert( 'editor_receipt' === $recovered['items'][0]['visual_evidence_status'] && 'none' === $recovered['provider_execution'], 'Completed editor receipt is read, not recognized again.' );
	unset( $GLOBALS['result_id'], $GLOBALS['run_phase'], $GLOBALS['media_transients'] );
	$GLOBALS['npcink_toolbox_media_vision_result']['items'][] = array( 'attachment_id' => '42', 'visual_summary' => 'Sunset.' );
	unset( $GLOBALS['npcink_toolbox_media_vision_result']['status'] );
	$consent['media_items'][1]['attachment_id'] = 43;
	$GLOBALS['npcink_toolbox_media_files'][43] = $changed_file;
	$fresh = $editor->editor_article_image_alt_suggestions( $consent );
	npcink_toolbox_media_recognition_error_assert(
		'explicit_visual_recognition' === $fresh['provider_execution'] && 1 === $fresh['visual_receipt']['recognized_count']
		&& 'new_visual_recognition' === $fresh['items'][0]['visual_evidence_status'] && 'unavailable' === $fresh['items'][1]['visual_evidence_status']
		&& $fresh['visual_receipt']['projection_queued'] && ! $fresh['direct_wordpress_write'], 'Partial evidence preserves the successful item without inventing a miss for the other.'
	);

	$calls = $GLOBALS['npcink_toolbox_media_provider_calls'];
	$editor->editor_article_image_alt_suggestions( $context + array( 'visual_recognition_consent' => true ) );
	npcink_toolbox_media_recognition_error_assert( $calls === $GLOBALS['npcink_toolbox_media_provider_calls'], 'Completed editor bytes stay protected before projection.' );
	unset( $GLOBALS['media_transients'] );
	$GLOBALS['npcink_toolbox_media_vision_result']['items'] = array();
	$editor->editor_article_image_alt_suggestions( $context + array( 'visual_recognition_consent' => true ) );
	$before = array( $GLOBALS['npcink_toolbox_media_provider_calls'], $GLOBALS['npcink_toolbox_media_upload_calls'] );
	$editor->editor_article_image_alt_suggestions( $context + array( 'visual_recognition_consent' => true ) );
	$owner = new Npcink_Toolbox\Media_Recognition_Continuation( $client );
	$owner->queue_changed_attachment( 42 );
	$owner->confirm_changed_attachments();
	foreach ( array( 'queued', 'succeeded', 'succeeded', 'succeeded' ) as $phase ) {
		$GLOBALS['run_phase'] = $phase;
		$GLOBALS['media_options'][ $plan ]['next_eligible_at'] = '';
		$owner->process();
		$wait = $owner->status();
		npcink_toolbox_media_recognition_error_assert( 'processing' === $wait['state'] && ! $wait['failed'] && ! $wait['retry_count'] && $before === array( $GLOBALS['npcink_toolbox_media_provider_calls'], $GLOBALS['npcink_toolbox_media_upload_calls'] ), 'Run-only editor receipt: normal ' . $phase . ' wait costs no retries or resubmissions.' );
	}
	foreach ( array_keys( $GLOBALS['media_transients'] ) as $key ) { $GLOBALS['media_transients'][ $key ]['started'] = time() - 3601; }
	$GLOBALS['media_options'][ $plan ]['next_eligible_at'] = '';
	$owner->process();
	npcink_toolbox_media_recognition_error_assert( 'media_editor_unresolved' === $owner->status()['pause_reason'], 'Unresolved editor receipt pauses for reconciliation.' );
	unset( $GLOBALS['media_transients'], $GLOBALS['run_phase'] );
	// Exercise the real continuation, inventory client, receipt parser and editor together.
	function get_transient( $key ) { return $GLOBALS['media_transients'][ $key ] ?? false; }
	function set_transient( $key, $value, $ttl ) { $GLOBALS['media_transients'][ $key ] = $value; return true; }
	function delete_transient( $key ) { unset( $GLOBALS['media_transients'][ $key ] ); }
	function get_locale() { return 'zh_CN'; }
	function update_option( $key, $value ) { $GLOBALS['media_options'][ $key ] = $value; return true; }
	function wp_next_scheduled() { return false; }
	function wp_schedule_single_event() { return true; }
	function get_current_user_id() { return 1; }
	function wp_set_current_user( $id ) {}
	function current_user_can( $cap ) { return 'upload_files' === $cap; }
	function npcink_abilities_toolkit_get_registered() {
		return array( 'npcink-abilities-toolkit/get-media-inventory-health' => array( 'execute_callback' => static function ( $input ) {
			$GLOBALS['inventory_reads'][] = $input['attachment_ids'];
			$rows = array_map( static fn( $id ) => array( 'attachment_id' => $id, 'mime_type' => 'image/png', 'url' => "https://example.org/$id.png" ), $input['attachment_ids'] );
			return array( 'success' => true, 'data' => array( 'items' => $rows, 'total' => count( $rows ) ) );
		} ) );
	}
	function npcink_cloud_addon_get_toolbox_runtime_run( $id ) {
		if ( ! empty( $GLOBALS['poll_error'] ) ) { return new WP_Error( 'poll_error' ); }
		return array( 'data' => array( 'run_id' => $id, 'status' => $GLOBALS['run_phase'] ?? 'succeeded' ) );
	}
	function npcink_cloud_addon_get_toolbox_runtime_run_result( $id ) {
		if ( ! empty( $GLOBALS['result_error'] ) ) { return new WP_Error( 'result_error' ); }
		if ( 'sync-1' === $id ) {
			return array( 'data' => array( 'run_id' => $id, 'result' => array(
				'run_id' => $id, 'contract_version' => 'site_knowledge_sync.v1', 'status' => 'completed',
				'sync' => array( 'sync_mode' => 'refresh', 'indexed_documents' => $GLOBALS['sync_indexed'] ?? 1, 'unchanged_documents' => 0, 'failed_documents' => 0, 'skipped_documents' => 0 ),
			) ) );
		}
		return array( 'data' => array( 'run_id' => $id, 'result' => array(
			'run_id' => $id, 'artifact_type' => 'image_context_evidence', 'contract_version' => 'image_context_evidence.v1',
			'items' => array( array( 'attachment_id' => $GLOBALS['result_id'] ?? '43', 'visual_summary' => 'Sunset.' ) ),
			'progress' => array( 'total_items' => 1, 'failed_items' => 0 ),
			'site_knowledge_projection' => array( 'status' => 'completed', 'indexed_documents' => 1, 'unchanged_documents' => 0 ),
			'write_posture' => 'suggestion_only', 'direct_wordpress_write' => false,
		) ) );
	}
	$owner = new Npcink_Toolbox\Media_Recognition_Continuation( $client );
	$GLOBALS['npcink_toolbox_media_vision_result']['items'] = array();
	$GLOBALS['npcink_toolbox_media_vision_result']['status'] = 'queued';
	foreach ( array( 'managed', 'legacy', 'cached' ) as $mode ) {
		$GLOBALS['media_options'] = $GLOBALS['inventory_reads'] = $GLOBALS['npcink_toolbox_media_projection'] = array();
		$GLOBALS['invalid_receipt'] = array( 'media_evidence_items' => array( array(
			'attachment_id' => 42, 'media_fingerprint' => 'sha256:' . hash_file( 'sha256', $first_file ),
			'visual_evidence' => array( 'status' => 'ready', 'visual_summary' => 'First.' ),
		) ) );
		if ( 'legacy' !== $mode ) {
			$GLOBALS['invalid_receipt']['media_delivery'] = array( 'environment' => 'production', 'generation' => 'g1', 'enabled' => true );
		}
		$calls = $GLOBALS['npcink_toolbox_media_provider_calls'];
		$uploads = $GLOBALS['npcink_toolbox_media_upload_calls'];
		$ids = 'cached' === $mode ? array( 42 ) : array( 42, 43 );
		foreach ( $ids as $id ) { $owner->queue_changed_attachment( $id ); }
		$owner->confirm_changed_attachments();
		$owner->process();
		if ( 'cached' !== $mode ) {
			$active = $owner->status();
			$preview = $editor->editor_article_image_alt_suggestions( $consent );
			npcink_toolbox_media_recognition_error_assert(
				'processing' === $active['state'] && array( 43 ) === array_keys( $active['submitted_fingerprints'] )
				&& 'processing' === $preview['items'][1]['visual_evidence_status'] && 1 === $preview['visual_receipt']['reused_count'],
				"$mode: editor sees one hit and one actual pending attachment."
			);
			$owner->process();
		}
		if ( 'legacy' === $mode ) {
			$sent = $owner->status();
			npcink_toolbox_media_recognition_error_assert( 'sync-1' === $sent['sync_run_id'] && 0 === $sent['next_cursor']['after_id'], 'Sync acceptance is not completion.' );
			$GLOBALS['sync_indexed'] = 0;
			$owner->process();
			npcink_toolbox_media_recognition_error_assert( 'retrying' === $owner->status()['state'] && 0 === $owner->status()['next_cursor']['after_id'], 'Wrong document count cannot release the pending cursor.' );
			unset( $GLOBALS['sync_indexed'] );
			$GLOBALS['media_options'][ $plan ]['next_eligible_at'] = '';
			$owner->process();
		}
		$done = $owner->status();
		$extra = 'cached' === $mode ? 0 : 1;
		$writes = $GLOBALS['npcink_toolbox_media_projection'];
		npcink_toolbox_media_recognition_error_assert(
			'complete' === $done['state'] && count( $ids ) === $done['qualified'] && count( $ids ) === $done['processed']
			&& max( $ids ) === $done['next_cursor']['after_id'] && $calls + $extra === $GLOBALS['npcink_toolbox_media_provider_calls']
			&& $uploads + $extra === $GLOBALS['npcink_toolbox_media_upload_calls']
			&& ( 'legacy' === $mode ? array( $ids, array( 43 ) ) : array( $ids ) ) === $GLOBALS['inventory_reads']
			&& ( 'legacy' === $mode ? 1 === count( $writes ) && array( 43 ) === $writes[0]['post_ids'] : ! $writes ),
			"$mode: exact uploads, recognition calls, inventory reads, sync targets and final cursor."
		);
	}
	foreach ( array( 'legacy', 'managed' ) as $mode ) {
		$GLOBALS['invalid_receipt'] = array( 'media_evidence_items' => array() );
		if ( 'managed' === $mode ) { $GLOBALS['invalid_receipt']['media_delivery'] = array( 'environment' => 'production', 'generation' => 'g1', 'enabled' => true ); }
		$GLOBALS['fail_upload_at'] = $GLOBALS['npcink_toolbox_media_upload_calls'] + 2;
		$calls = $GLOBALS['npcink_toolbox_media_provider_calls'];
		$owner->queue_changed_attachment( 42 );
		$owner->queue_changed_attachment( 43 );
		$owner->confirm_changed_attachments();
		$owner->process();
		$held = $owner->status();
		npcink_toolbox_media_recognition_error_assert( 'media_upload_incomplete' === $held['pause_reason'] && 0 === $held['next_cursor']['after_id'] && $calls === $GLOBALS['npcink_toolbox_media_provider_calls'], "$mode partial upload stops the batch before recognition." );
		$GLOBALS['media_options'] = array();
	}
}
