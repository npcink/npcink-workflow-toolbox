<?php
/**
 * Focused behavior checks for editor progressive recommendations.
 *
 * @package Npcink_Toolbox
 */

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/wp-stub/' );
}

$npcink_toolbox_progressive_cloud_calls = 0;
$npcink_toolbox_progressive_taxonomy_inputs = array();
$npcink_toolbox_progressive_transients = array();
$npcink_toolbox_progressive_draft_inputs = array();
$npcink_toolbox_progressive_writing_pack_inputs = array();
$npcink_toolbox_progressive_site_knowledge_inputs = array();
$npcink_toolbox_progressive_source_reader_calls = 0;
$npcink_toolbox_progressive_source_reader_mode = 'ready';
$npcink_toolbox_article_review_response = array(
	'status' => 'ok',
	'run_id' => 'article-review-test-run',
	'data'   => array(
		'result' => array(
			'contract_version'  => 'article_review_cloud_result.v2',
			'snapshot_sha256'   => '',
			'checks'            => array(
				'language'     => array( 'status' => 'completed', 'reason_code' => 'none' ),
				'logic'        => array( 'status' => 'not_checked', 'reason_code' => 'not_supported' ),
				'content_risk' => array( 'status' => 'not_checked', 'reason_code' => 'not_supported' ),
			),
			'findings'          => array(),
			'invalid_finding_count' => 0,
			'result_limit_reached'  => false,
		),
	),
);

if ( ! function_exists( 'npcink_cloud_addon_execute_toolbox_article_review_runtime' ) ) {
	function npcink_cloud_addon_execute_toolbox_article_review_runtime( array $request, string $trace_id = '', string $idempotency_key = '' ) {
		global $npcink_toolbox_article_review_response;
		$GLOBALS['npcink_toolbox_article_review_inputs'][] = $request;
		$response = $npcink_toolbox_article_review_response;
		if ( is_wp_error( $response ) ) { return $response; }
		if ( '' === ( $response['data']['result']['snapshot_sha256'] ?? null ) ) {
			$response['data']['result']['snapshot_sha256'] = (string) ( $request['snapshot_sha256'] ?? '' );
		}
		return $response;
	}
}

if ( ! class_exists( 'WP_Error' ) ) {
	class WP_Error {
		private string $code;
		private string $message;
		private array $data;

		public function __construct( string $code = '', string $message = '', array $data = array() ) {
			$this->code    = $code;
			$this->message = $message;
			$this->data    = $data;
		}

		public function get_error_code(): string {
			return $this->code;
		}

		public function get_error_message(): string {
			return $this->message;
		}

		public function get_error_data(): array {
			return $this->data;
		}
	}
}

if ( ! class_exists( 'WP_REST_Response' ) ) {
	class WP_REST_Response {
		private $data;
		public function header( $name, $value ) { $this->headers[ $name ] = $value; }
		public array $headers = array();

		public function __construct( $data = null ) {
			$this->data = $data;
		}

		public function get_data() {
			return $this->data;
		}
	}
}

if ( ! class_exists( 'WP_REST_Request' ) ) {
	class WP_REST_Request {
		private array $params;
		private string $route;
		private string $method;

		public function __construct( array $params = array(), string $route = '', string $method = 'POST' ) {
			$this->params = $params;
			$this->route  = $route;
			$this->method = $method;
		}

		public function get_param( string $key ) {
			return $this->params[ $key ] ?? null;
		}

		public function get_params(): array {
			return $this->params;
		}

		public function get_json_params() {
			return $this->params;
		}

		public function get_route(): string {
			return $this->route;
		}

		public function get_method(): string {
			return $this->method;
		}

		public function get_header( string $name ): string {
			return 'X-WP-Nonce' === $name ? ( $GLOBALS['trial_nonce'] ?? '' ) : '';
		}
	}
}

function npcink_toolbox_progressive_assert( bool $condition, string $message ): void {
	if ( ! $condition ) {
		fwrite( STDERR, "FAIL: {$message}\n" );
		exit( 1 );
	}
	echo "PASS: {$message}\n";
}

function __( string $text, string $domain = 'default' ): string {
	return $text;
}

function get_locale(): string {
	return 'zh_CN';
}

function absint( $value ): int {
	return max( 0, (int) $value );
}

function sanitize_key( $key ): string {
	$key = strtolower( (string) $key );
	return preg_replace( '/[^a-z0-9_\\-]/', '', $key ) ?? '';
}

function sanitize_text_field( $value ): string {
	return trim( preg_replace( '/\\s+/', ' ', wp_strip_all_tags( (string) $value ) ) ?? '' );
}

function sanitize_textarea_field( $value ): string {
	return trim( wp_strip_all_tags( (string) $value ) );
}

function sanitize_title( $value ): string {
	$value = strtolower( sanitize_text_field( $value ) );
	return trim( preg_replace( '/[^a-z0-9]+/', '-', $value ) ?? '', '-' );
}

function esc_url_raw( $value, $protocols = null ): string {
	return trim( (string) $value );
}

function wp_parse_url( string $url, int $component = -1 ) {
	return -1 === $component ? parse_url( $url ) : parse_url( $url, $component );
}

function get_transient( string $key ) {
	global $npcink_toolbox_progressive_transients;
	return $npcink_toolbox_progressive_transients[ $key ] ?? false;
}

function set_transient( string $key, $value, int $expiration = 0 ): bool {
	global $npcink_toolbox_progressive_transients;
	$npcink_toolbox_progressive_transients[ $key ] = $value;
	return true;
}

function delete_transient( string $key ): bool {
	global $npcink_toolbox_progressive_transients;
	unset( $npcink_toolbox_progressive_transients[ $key ] );
	return true;
}

function rest_sanitize_boolean( $value ): bool {
	return in_array( $value, array( true, 1, '1', 'true' ), true );
}

function get_option( string $key, $default = false ) {
	if ( 'npcink_toolbox_editor_model' === $key ) { return $GLOBALS['trial_saved'] ?? $default; }
	return $default;
}

function apply_filters( string $hook, $value, ...$args ) {
	if ( 'npcink_toolbox_image_source_cloud_request' === $hook ) {
		$GLOBALS['image_dispatches'][] = $args[0];
	}
	if ( in_array( $hook, array( 'npcink_toolbox_web_search_runtime_payload', 'npcink_toolbox_site_knowledge_runtime_payload', 'npcink_toolbox_hosted_ai_runtime_payload', 'npcink_toolbox_cloud_data_classification' ), true ) ) {
		return $value;
	}
	if ( 'npcink_toolbox_web_search_cloud_request' === $hook ) {
		global $npcink_toolbox_progressive_source_reader_calls, $npcink_toolbox_progressive_source_reader_mode;
		$runtime_input = is_array( $args[1] ?? null ) ? $args[1] : array();
		$source_url = (string) ( $runtime_input['source_url'] ?? '' );
		++$npcink_toolbox_progressive_source_reader_calls;
		if ( 'blocked' === $npcink_toolbox_progressive_source_reader_mode ) {
			return array(
				'status' => 'ok',
				'run_id' => 'writing-pack-source-blocked-run',
				'data'   => array(
					'result' => array(
						'artifact_type'    => 'source_extraction_preview',
						'contract_version' => 'source_extraction_preview.v1',
						'output_contract'  => 'source_extraction_preview.v1',
						'status'           => 'blocked',
						'intent'           => 'source_extraction_preview',
						'requested_url'    => $source_url,
						'resolved_url'     => '',
						'url_match'        => 'unavailable',
						'char_count'       => 0,
						'word_count'       => 0,
						'results'          => array(),
					),
				),
			);
		}
		return array(
			'status' => 'ok',
			'run_id' => 'writing-pack-source-run',
			'data'   => array(
				'result' => array(
					'artifact_type'    => 'source_extraction_preview',
					'contract_version' => 'source_extraction_preview.v1',
					'output_contract'  => 'source_extraction_preview.v1',
					'status'           => 'ready',
					'intent'           => 'source_extraction_preview',
					'requested_url'    => $source_url,
					'resolved_url'     => $source_url,
					'url_match'        => 'matched',
					'title'            => 'Exact source article',
					'content_hash'     => 'sha256-exact-source',
					'char_count'       => 1200,
					'word_count'       => 180,
					'content_trust'    => 'untrusted_external_source',
					'prompt_injection_review_required' => true,
					'coverage'         => array( 'level' => 'partial', 'reader_bounded' => true, 'complete_capture_claimed' => false ),
					'results'          => array(
						array(
							'title'          => 'Exact source article',
							'url'            => $source_url,
							'reader_excerpt' => "* [Showcase](https://example.com/showcase)\n* [Plugins](https://example.com/plugins)\n# Exact source article\n" . str_repeat( 'This article explains a staged source workflow with concrete editorial evidence. ', 12 ),
							'reader_status'  => 'ready',
						),
					),
				),
			),
		);
	}
	if ( 'npcink_toolbox_site_knowledge_cloud_request' === $hook ) {
		if ( isset( $GLOBALS['npcink_toolbox_abstention_test_result'] ) ) {
			$GLOBALS['knowledge_fixture_calls'] = ( $GLOBALS['knowledge_fixture_calls'] ?? 0 ) + 1;
			return array( 'status' => 'ok', 'run_id' => 'abstention-control', 'data' => array( 'result' => $GLOBALS['npcink_toolbox_abstention_test_result'] ) );
		}
		global $npcink_toolbox_progressive_site_knowledge_inputs;
		$site_knowledge_runtime = is_array( $args[0] ?? null ) ? $args[0] : array();
		$npcink_toolbox_progressive_site_knowledge_inputs[] = is_array( $site_knowledge_runtime['input'] ?? null ) ? $site_knowledge_runtime['input'] : array();
		return array(
			'status' => 'ok',
			'run_id' => 'writing-pack-knowledge-run',
			'data'   => array(
				'result' => array(
					'status'  => 'ready',
					'intent'  => 'writing_support_plan',
					'results' => array(
						array( 'post_id' => 88, 'title' => 'Existing site article', 'url' => 'https://example.test/existing', 'score' => 0.82 ),
					),
				),
			),
		);
	}
	if ( 'npcink_toolbox_hosted_ai_cloud_request' === $hook ) {
		global $npcink_toolbox_progressive_draft_inputs, $npcink_toolbox_progressive_writing_pack_inputs;
		$runtime_input = is_array( $args[1] ?? null ) ? $args[1] : array();
		if ( 'article_draft_from_writing_pack' === (string) ( $runtime_input['intent'] ?? '' ) ) {
			$npcink_toolbox_progressive_draft_inputs[] = $runtime_input;
			return array(
				'status' => 'ok',
				'run_id' => 'writing-pack-draft-run',
				'data'   => array(
					'result' => array(
						'status'      => 'ready',
						'output_json' => array(
							'title'   => 'A reviewed writing-pack workflow',
							'excerpt' => 'A source-grounded planning and review path before drafting.',
							'sections' => array(
								array( 'heading' => 'Verify the source', 'body' => 'Review bounded source evidence before using factual claims.', 'supporting_fact_refs' => array( 'fact_ledger:0' ) ),
								array( 'heading' => 'Confirm the plan', 'body' => 'Confirm audience, focus, angle, and outline before draft generation.', 'supporting_fact_refs' => array() ),
							),
							'verification_notes' => array( 'Verify every source-supported claim.' ),
							'source_attribution_notes' => array( 'Confirm quotation and attribution requirements.' ),
						),
					),
				),
			);
		}
		$npcink_toolbox_progressive_writing_pack_inputs[] = $runtime_input;
		return array(
			'status' => 'ok',
			'run_id' => 'writing-pack-ai-run',
			'data'   => array(
				'result' => array(
					'status'      => 'ready',
					'output_json' => array(
						'editorial_direction' => array( 'audience' => 'WordPress site operators', 'article_goal' => 'Plan a distinct article.', 'reader_problem' => 'Source use lacks review.', 'focus_points' => array( 'Evidence', 'Distinct angle' ) ),
						'research_basis' => array( 'source_summary' => array( 'A staged workflow.' ), 'fact_ledger' => array( array( 'claim' => 'The source describes stages.', 'evidence_basis' => 'reader_excerpt', 'verification_status' => 'source_supported' ) ) ),
						'site_adaptation' => array( 'overlap_map' => array( 'Governance basics already exist.' ), 'site_style_signals' => array( 'Use operational language.' ), 'unique_angle' => 'Focus on the pre-generation review gate.' ),
						'writing_plan' => array( 'title_directions' => array( 'From evidence to writing pack' ), 'reader_promise' => 'A safer planning path.', 'content_type' => 'tutorial', 'outline' => array( 'Verify', 'Compare', 'Review' ) ),
						'risk_review' => array( 'rights_risks' => array( 'Confirm quotation rights.' ), 'similarity_risks' => array( 'Do not mirror structure.' ) ),
					),
				),
			),
		);
	}

	return $value;
}

function wp_strip_all_tags( $value ): string {
	return strip_tags( (string) $value );
}

function wp_trim_words( $text, int $num_words = 55, ?string $more = null ): string {
	$words = preg_split( '/\\s+/', trim( (string) $text ) );
	if ( ! is_array( $words ) || count( $words ) <= $num_words ) {
		return trim( (string) $text );
	}
	return implode( ' ', array_slice( $words, 0, $num_words ) ) . ( null === $more ? '' : $more );
}

function wp_json_encode( $value ): string {
	return (string) json_encode( $value );
}

function is_wp_error( $value ): bool {
	return $value instanceof WP_Error;
}

function rest_ensure_response( $value ): WP_REST_Response {
	return $value instanceof WP_REST_Response ? $value : new WP_REST_Response( $value );
}

function get_object_taxonomies( string $post_type ): array {
	return 'post' === $post_type ? array( 'category', 'post_tag' ) : array();
}

function get_terms( array $args ): array {
	$taxonomy = (string) ( $args['taxonomy'] ?? '' );
	if ( 'category' === $taxonomy ) {
		return array(
			(object) array( 'term_id' => 11, 'name' => 'AI Workflow', 'slug' => 'ai-workflow', 'description' => 'AI workflow planning', 'count' => 8 ),
			(object) array( 'term_id' => 12, 'name' => 'Operations', 'slug' => 'operations', 'description' => 'Operator process', 'count' => 5 ),
			(object) array( 'term_id' => 13, 'name' => 'This', 'slug' => 'this', 'description' => 'this', 'count' => 9 ),
			(object) array( 'term_id' => 14, 'name' => '渐进推荐', 'slug' => 'progressive-recommendation', 'description' => '渐进推荐 系统', 'count' => 6 ),
			(object) array( 'term_id' => 15, 'name' => 'Post Formats', 'slug' => 'post-formats', 'description' => 'post format archive', 'count' => 12 ),
			(object) array( 'term_id' => 16, 'name' => 'Editorial Ops', 'slug' => 'editorial-ops', 'description' => 'workflow only', 'count' => 10 ),
		);
	}
	if ( 'post_tag' === $taxonomy ) {
		return array(
			(object) array( 'term_id' => 21, 'name' => 'recommendation', 'slug' => 'recommendation', 'description' => 'recommendation system', 'count' => 7 ),
			(object) array( 'term_id' => 22, 'name' => 'latency', 'slug' => 'latency', 'description' => 'fast response', 'count' => 4 ),
		);
	}
	return array();
}

function npcink_abilities_toolkit_get_registered(): array {
	if ( isset( $GLOBALS['link_calls'] ) ) {
		return array( 'npcink-abilities-toolkit/resolve-internal-link-targets' => array( 'execute_callback' => static function () {
			++$GLOBALS['link_calls'];
			return array( 'internal_link_candidates' => array( 'items' => array( array( 'title' => 'Local candidate', 'target_post_id' => 88 ) ) ) );
		} ) );
	}
	return array(
		'npcink-abilities-toolkit/build-taxonomy-tag-review-set' => array(
			'execute_callback' => 'npcink_toolbox_progressive_taxonomy_suggestions',
		),
	);
}

function npcink_toolbox_progressive_taxonomy_suggestion_item( string $taxonomy, int $term_id, string $name, string $slug, array $signals, string $reason ): array {
	return array(
		'taxonomy'        => $taxonomy,
		'term_id'         => $term_id,
		'name'            => $name,
		'slug'            => $slug,
		'score'           => 4.5,
		'confidence'      => 0.9,
		'match_signals'   => $signals,
		'reason'          => $reason,
		'evidence_refs'   => array( 'toolkit_stub' ),
		'related_context' => array(
			'source_count' => in_array( 'related_site_knowledge_term', $signals, true ) ? 1 : 0,
		),
	);
}

function npcink_toolbox_progressive_taxonomy_suggestions( array $input, bool $include_candidates ): array {
	if ( ! $include_candidates ) {
		throw new RuntimeException( 'Expected candidates from the same review.' );
	}
	global $npcink_toolbox_progressive_taxonomy_inputs;
	$npcink_toolbox_progressive_taxonomy_inputs[] = $input;

	$title = (string) ( $input['title'] ?? '' );
	$items = array();
	if ( false !== stripos( $title, 'AI Workflow' ) || false !== stripos( $title, 'Fast AI recommendation workflow' ) ) {
		$items[] = npcink_toolbox_progressive_taxonomy_suggestion_item(
			'category',
			11,
			'AI Workflow',
			'ai-workflow',
			array( 'current_draft_match', 'title_term_name_match' ),
			'Matched tokens: ai, workflow.'
		);
		$items[] = npcink_toolbox_progressive_taxonomy_suggestion_item(
			'post_tag',
			21,
			'recommendation',
			'recommendation',
			array( 'current_draft_match' ),
			'Matched tokens: recommendation.'
		);
	}
	if ( false !== strpos( $title, '渐进推荐' ) ) {
		$items[] = npcink_toolbox_progressive_taxonomy_suggestion_item(
			'category',
			14,
			'渐进推荐',
			'progressive-recommendation',
			array( 'current_draft_match', 'title_term_name_match' ),
			'Matched tokens: 渐进推荐.'
		);
	}

	return array(
		'success' => true,
		'data'    => array(
			'artifact_type'          => 'taxonomy_tag_review_set',
			'contract_version'       => 'taxonomy_tag_review_set.v1',
			'proposal_created'       => false,
			'write_posture'          => 'suggestion_only',
			'final_write_path'       => 'core_proposal_required',
			'direct_wordpress_write' => false,
			'taxonomy_terms'         => array(
				'candidate_type'         => 'taxonomy_tag_candidates',
				'write_posture'          => 'suggestion_only',
				'direct_wordpress_write' => false,
				'ranking_context'        => array(
					'related_term_policy' => 'ranking_evidence_only_no_term_creation_or_assignment',
				),
				'items'                  => $items,
			),
		),
	);
}

function get_posts( array $args ): array {
	return array(
		(object) array( 'ID' => 31, 'post_type' => 'attachment', 'post_title' => 'AI workflow diagram', 'post_excerpt' => 'Recommendation workflow', 'post_content' => 'Fast recommendation pipeline' ),
	);
}

function get_permalink( int $post_id ): string {
	return 'https://example.test/reading-' . $post_id;
}

function get_post( int $post_id ) {
	if ( isset( $GLOBALS['npcink_toolbox_reading_posts'][ $post_id ] ) ) {
		return (object) $GLOBALS['npcink_toolbox_reading_posts'][ $post_id ];
	}
	if ( 31 === $post_id ) {
		return (object) array( 'ID' => 31, 'post_type' => 'attachment', 'post_title' => 'AI workflow diagram', 'post_excerpt' => 'Recommendation workflow', 'post_content' => 'Fast recommendation pipeline' );
	}
	return null;
}

function get_post_type( $post ): string {
	return is_object( $post ) ? (string) ( $post->post_type ?? '' ) : '';
}

function wp_attachment_is_image( int $attachment_id ): bool {
	return 31 === $attachment_id;
}

function wp_get_attachment_image_src( int $attachment_id, string $size ) {
	return array( 'https://example.test/workflow-thumb.jpg', 300, 200 );
}

function get_post_meta( int $post_id, string $key, bool $single = false ): string {
	return '_wp_attachment_image_alt' === $key ? 'AI workflow recommendation diagram' : '';
}

function wp_get_attachment_url( int $attachment_id ): string {
	return 'https://example.test/workflow.jpg';
}

function npcink_cloud_addon_get_connection_state(): array {
	return array( 'configured' => false, 'verified' => false );
}

if ( ! class_exists( 'Npcink_Toolbox\\Plugin' ) ) {
	class Npcink_Toolbox_Progressive_Plugin_Stub {
		public const OPTION_NAME         = 'npcink_toolbox_settings';
		public const CONTEXT_OPTION_NAME = 'npcink_toolbox_content_context';
		public const MEDIA_OPTION_NAME   = 'npcink_toolbox_media_settings';
		public const REST_NAMESPACE      = 'npcink-toolbox/v1';
	}
	class_alias( Npcink_Toolbox_Progressive_Plugin_Stub::class, 'Npcink_Toolbox\\Plugin' );
}

require_once dirname( __DIR__ ) . '/includes/Cloud_Error_Plain_Messages.php';
require_once dirname( __DIR__ ) . '/includes/Recommendation_Metadata.php';
require_once dirname( __DIR__ ) . '/includes/Settings.php';
require_once dirname( __DIR__ ) . '/tests/load-provider-client.php';
require_once dirname( __DIR__ ) . '/includes/Publish_Preflight_Service.php';
require_once dirname( __DIR__ ) . '/includes/Editor_Site_Model.php';
require_once dirname( __DIR__ ) . '/includes/Editor_Content_Format.php';
require_once dirname( __DIR__ ) . '/includes/Toolbox_Asset_Paths.php';
require_once dirname( __DIR__ ) . '/includes/Article_Credential_Rules.php';
require_once dirname( __DIR__ ) . '/includes/Article_Credential_Check.php';
require_once dirname( __DIR__ ) . '/includes/Rest_Controller_Support.php';
require_once dirname( __DIR__ ) . '/includes/Rest_Editor_Flow_Cache.php';
require_once dirname( __DIR__ ) . '/includes/Rest_Editor_Taxonomy_Shaping.php';
require_once dirname( __DIR__ ) . '/includes/Rest_Editor_Summary_Terms.php';
require_once dirname( __DIR__ ) . '/includes/Rest_Editor_Writing_Pack_Shaping.php';
require_once dirname( __DIR__ ) . '/includes/Rest_Editor_Progressive_Recommendations.php';
require_once dirname( __DIR__ ) . '/includes/Rest_Editor_Media_Alt.php';
require_once dirname( __DIR__ ) . '/includes/Rest_Surface_Bridges.php';
require_once dirname( __DIR__ ) . '/includes/Rest_Editor_Internal_Links.php';
require_once dirname( __DIR__ ) . '/includes/Rest_Editor_Content_Support.php';
require_once dirname( __DIR__ ) . '/includes/Rest_Editor_Paragraph_Check.php';
require_once dirname( __DIR__ ) . '/includes/Rest_Editor_Audio_Text.php';
require_once dirname( __DIR__ ) . '/includes/Rest_Local_Admin_Consent.php';
require_once dirname( __DIR__ ) . '/includes/Rest_Media_Optimization_Bridges.php';
require_once dirname( __DIR__ ) . '/includes/Rest_Flow_Plan_Bridges.php';
require_once dirname( __DIR__ ) . '/includes/Rest_Media_Derivative_Previews.php';
require_once dirname( __DIR__ ) . '/includes/Rest_Site_Knowledge_Bridges.php';
require_once dirname( __DIR__ ) . '/includes/Rest_Web_Search_Bridges.php';
require_once dirname( __DIR__ ) . '/includes/Insight_Pack_Answer_Guidance.php';
require_once dirname( __DIR__ ) . '/includes/Rest_Site_Ops_Insight_Bridges.php';
require_once dirname( __DIR__ ) . '/includes/Content_Structure_Insight_Builder.php';
require_once dirname( __DIR__ ) . '/includes/Page_Quality_Insight_Builder.php';
require_once dirname( __DIR__ ) . '/includes/Environment_Performance_Insight_Builder.php';
require_once dirname( __DIR__ ) . '/includes/Rest_Content_Structure_Insight_Bridges.php';
require_once dirname( __DIR__ ) . '/includes/Rest_Page_Quality_Insight_Bridges.php';
require_once dirname( __DIR__ ) . '/includes/Rest_Environment_Performance_Insight_Bridges.php';
require_once dirname( __DIR__ ) . '/includes/Rest_Controller.php';

$settings   = new Npcink_Toolbox\Settings();
$client     = new Npcink_Toolbox\Provider_Client( $settings );
$preflight  = new Npcink_Toolbox\Publish_Preflight_Service();
$controller = new Npcink_Toolbox\Rest_Controller( $settings, $client, $preflight );
$editor_service = new Npcink_Toolbox\Rest_Editor_Content_Support( $client, $preflight );
$media_alt_service = new Npcink_Toolbox\Rest_Editor_Media_Alt( $client );

/**
 * Behavior coverage for the default editor sidebar button intents on
 * /editor/content-support. Pins dispatch, suggestion-only posture, fail-closed
 * Cloud/Toolkit absence, and the absence of any WordPress write call so the
 * handler can be refactored safely.
 */

$npcink_toolbox_editor_flow_writes = array();

function remove_accents( string $text ): string {
	return $text;
}

function wp_html_excerpt( string $str, int $count, string $more = '' ): string {
	$words = preg_split( '/\s+/', trim( $str ) );
	$short = is_array( $words ) ? implode( ' ', array_slice( $words, 0, $count ) ) : $str;
	return $short . ( is_array( $words ) && count( $words ) > $count ? $more : '' );
}

$GLOBALS['npcink_toolbox_simulated_capabilities'] = array( 'manage_options', 'edit_posts', 'edit_post', 'upload_files', 'moderate_comments' );
$GLOBALS['npcink_toolbox_simulated_editable_post_ids'] = array( 31 );

function get_current_user_id(): int {
	return 1;
}

function current_user_can( string $capability, $object_id = null ): bool {
	$granted = $GLOBALS['npcink_toolbox_simulated_capabilities'] ?? array( 'manage_options', 'edit_posts', 'edit_post' );
	if ( 'edit_post' === $capability || 'read_post' === $capability ) {
		$editable = $GLOBALS['npcink_toolbox_simulated_editable_post_ids'] ?? array( 31 );
		return in_array( 'edit_posts', $granted, true ) && in_array( (int) $object_id, $editable, true );
	}
	return in_array( $capability, $granted, true );
}

function npcink_toolbox_editor_flow_record_write( string $fn ): void {
	global $npcink_toolbox_editor_flow_writes;
	$npcink_toolbox_editor_flow_writes[] = $fn;
}

function wp_insert_post( $postarr, $wp_error = false ) {
	npcink_toolbox_editor_flow_record_write( 'wp_insert_post' );
	return 0;
}
function wp_update_post( $postarr = array() ) {
	npcink_toolbox_editor_flow_record_write( 'wp_update_post' );
	return 0;
}
function wp_delete_post( $postid = 0, $force = false ) {
	npcink_toolbox_editor_flow_record_write( 'wp_delete_post' );
	return false;
}
function wp_set_object_terms( $object_id, $terms, $taxonomy, $append = false ) {
	npcink_toolbox_editor_flow_record_write( 'wp_set_object_terms' );
	return array();
}
function set_post_thumbnail( $post, $thumbnail_id ) {
	npcink_toolbox_editor_flow_record_write( 'set_post_thumbnail' );
	return false;
}
function update_post_meta( $post_id, $meta_key, $meta_value ) {
	npcink_toolbox_editor_flow_record_write( 'update_post_meta' );
	return false;
}
function wp_update_attachment_metadata( $attachment_id, $data ) {
	npcink_toolbox_editor_flow_record_write( 'wp_update_attachment_metadata' );
	return false;
}
function wp_insert_attachment( ...$args ) {
	npcink_toolbox_editor_flow_record_write( 'wp_insert_attachment' );
	return 0;
}

function npcink_toolbox_editor_flow_assert( bool $condition, string $message ): void {
	if ( ! $condition ) {
		fwrite( STDERR, "FAIL: {$message}\n" );
		exit( 1 );
	}
	echo "PASS: {$message}\n";
}

/**
 * @return array{error?: WP_Error, data?: array}
 */
function npcink_toolbox_editor_flow_call( Npcink_Toolbox\Rest_Controller $controller, array $payload ): array {
	$response = $controller->editor_content_support( new WP_REST_Request( $payload ) );
	if ( $response instanceof WP_Error ) {
		return array( 'error' => $response );
	}
	return array( 'data' => is_array( $response->get_data() ) ? $response->get_data() : array() );
}

function npcink_toolbox_editor_flow_error_status( WP_Error $error ): int {
	$data = $error->get_error_data();
	return is_array( $data ) ? (int) ( $data['status'] ?? 0 ) : 0;
}

$npcink_toolbox_editor_flow_draft = array(
	'title'   => 'AI Workflow 渐进推荐快速建议',
	'excerpt' => 'Recommendation workflow for operators.',
	'content' => '渐进推荐 workflow with recommendation steps, internal link guidance, and publish readiness checks for WordPress operators.',
);

// 1. Unknown intent is rejected before any context or Cloud work.
$unknown = npcink_toolbox_editor_flow_call( $controller, array( 'intent' => 'definitely_not_an_intent' ) + $npcink_toolbox_editor_flow_draft );
npcink_toolbox_editor_flow_assert( isset( $unknown['error'] ) && 'npcink_toolbox_invalid_editor_support_intent' === $unknown['error']->get_error_code(), 'Unknown editor intent is rejected with the invalid-intent error.' );
npcink_toolbox_editor_flow_assert( 400 === npcink_toolbox_editor_flow_error_status( $unknown['error'] ), 'Unknown editor intent rejection is a 400.' );

// 2. Empty draft context is rejected for context-dependent intents.
$empty_context = npcink_toolbox_editor_flow_call( $controller, array( 'intent' => 'internal_links' ) );
npcink_toolbox_editor_flow_assert( isset( $empty_context['error'] ) && 'npcink_toolbox_missing_editor_context' === $empty_context['error']->get_error_code(), 'Empty draft context is rejected for internal links.' );

// 3. Paragraph review requires an explicit selection.
$no_selection = npcink_toolbox_editor_flow_call( $controller, array( 'intent' => 'polish_notes' ) + $npcink_toolbox_editor_flow_draft );
npcink_toolbox_editor_flow_assert( isset( $no_selection['error'] ) && 'npcink_toolbox_missing_editor_selection' === $no_selection['error']->get_error_code(), 'Paragraph review without a selection is rejected.' );

// Local report coverage and locations must describe the actual bounded check.
$review_service = new Npcink_Toolbox\Rest_Editor_Content_Support( $client, $preflight );
$review_context = new ReflectionMethod( $review_service, 'editor_post_context' );
$review_method  = new ReflectionMethod( $review_service, 'editor_article_checkup_section' );
if ( PHP_VERSION_ID < 80100 ) {
	$review_context->setAccessible( true );
	$review_method->setAccessible( true );
}
$review_text    = '原文，，标点只提示。';
$review_input   = array( 'title' => '文章', 'excerpt' => '摘要', 'content' => $review_text, 'content_blocks' => array( array( 'client_id' => 'review-block', 'block_name' => 'core/paragraph', 'text' => $review_text ) ) );
$review_report  = $review_method->invoke( $review_service, $review_context->invoke( $review_service, new WP_REST_Request( $review_input ) ) );
$punctuation    = array_values( array_filter( $review_report['items'], static fn( array $item ): bool => 'punctuation' === $item['type'] ) )[0];
npcink_toolbox_editor_flow_assert( 'article_review_report.v1' === $review_report['report_contract'] && false === $review_report['direct_wordpress_write'], 'Article review extends the existing preflight artifact without a writer or new intent.' );
npcink_toolbox_editor_flow_assert( 'review-block' === $punctuation['source_location']['client_id'] && $review_text === $punctuation['evidence'], 'Punctuation is quoted unchanged with a unique source block for navigation.' );
npcink_toolbox_editor_flow_assert( 'operator_review_only_no_insert' === $punctuation['action_policy'] && ! isset( $punctuation['replacement'] ) && $review_text === $review_input['content'], 'Punctuation review never supplies an executable correction or mutates its input.' );
$review_input['content_blocks'][] = array( 'client_id' => 'duplicate-block', 'block_name' => 'core/paragraph', 'text' => $review_text );
$ambiguous = $review_method->invoke( $review_service, $review_context->invoke( $review_service, new WP_REST_Request( $review_input ) ) );
npcink_toolbox_editor_flow_assert( 'unavailable' === $ambiguous['items'][0]['source_location']['status'], 'Repeated source evidence does not navigate to an arbitrary block.' );
$paragraphs = array();
for ( $i = 0; $i < 30; ++$i ) {
	$paragraphs[] = "第{$i}段，，保留原文。第二句。第三句。第四句。";
}
$bounded = $review_method->invoke( $review_service, array( 'title' => '文章', 'excerpt' => '摘要', 'content_full_text' => implode( "\n\n", $paragraphs ) ) );
npcink_toolbox_editor_flow_assert( 24 === $bounded['coverage']['paragraphs_checked'] && 30 === $bounded['coverage']['paragraphs_in_context'] && 0 === $bounded['coverage']['semantic_sentences_checked'] && 120 === $bounded['coverage']['sentences_in_context'], 'Report distinguishes 24 of 30 punctuation-checked paragraphs and explicitly pauses local semantic checking.' );
npcink_toolbox_editor_flow_assert( true === $bounded['coverage']['partial'] && 12 === $bounded['coverage']['issues_shown'] && $bounded['coverage']['issues_found'] > 12 && in_array( 'body_risk_classification', $bounded['coverage']['not_checked'], true ), 'Report discloses issue truncation and unimplemented content-risk checking.' );
$long_input = array( 'title' => 'Article', 'excerpt' => 'Summary', 'content' => str_repeat( 'unchanged ', 6000 ) );
$limited = $review_method->invoke( $review_service, $review_context->invoke( $review_service, new WP_REST_Request( $long_input ) ) );
npcink_toolbox_editor_flow_assert( true === $limited['coverage']['context_truncated'] && $limited['coverage']['input_text_characters'] > $limited['coverage']['context_text_characters'], 'Report reveals the 50,000-character context limit before claiming coverage.' );
$clear = $review_method->invoke( $review_service, array( 'title' => 'Article', 'excerpt' => 'Summary', 'content_full_text' => 'A short note.' ) );
npcink_toolbox_editor_flow_assert( 0 === $clear['coverage']['issues_found'] && 0 === $clear['coverage']['issues_shown'] && 0 === $clear['summary']['issue_count'], 'A no-findings notice is not counted as a finding or a comprehensive pass.' );

// Generic editorial preferences and missing metadata must not drown out precise issues.
$generic_text = str_repeat( '性能提升 20%，完全适合本次测试。', 30 );
$generic = $review_method->invoke( $review_service, array( 'content_full_text' => $generic_text ) );
npcink_toolbox_editor_flow_assert( array() === $generic['items'] && 'not_checked' === $generic['format_consistency']['status'] && 'not_checked' === $generic['semantic_consistency']['status'], 'Digits, tone, length, missing title/excerpt and format preferences create no local warnings.' );
$precise = $review_method->invoke( $review_service, array( 'content_full_text' => $generic_text . "\n\n最后一段，，需要核对。" ) );
npcink_toolbox_editor_flow_assert( 1 === count( $precise['items'] ) && 'punctuation' === $precise['items'][0]['type'], 'A concrete punctuation issue survives after broad editorial content.' );

$late_punctuation = $review_method->invoke( $review_service, array( 'content_full_text' => str_repeat( '保留正常原文', 30 ) . '，，需要核对。' ) );
npcink_toolbox_editor_flow_assert( false !== strpos( $late_punctuation['items'][0]['evidence'], '，，' ), 'Long-paragraph evidence quotes the actual punctuation instead of an unrelated leading excerpt.' );

// The release pause rejects every retained drafting stage before context or transport.
$drafting_call_snapshot = array( $npcink_toolbox_progressive_cloud_calls, $npcink_toolbox_progressive_source_reader_calls, $npcink_toolbox_progressive_writing_pack_inputs, $npcink_toolbox_progressive_draft_inputs, $npcink_toolbox_progressive_site_knowledge_inputs );
foreach ( array( 'extract', 'research_plan', 'adapt', 'draft' ) as $stage ) {
	$paused_drafting = npcink_toolbox_editor_flow_call( $controller, array( 'intent' => 'source_adaptation_review', 'source_stage' => $stage, 'input_mode' => 'manual_brief' ) );
	npcink_toolbox_editor_flow_assert( isset( $paused_drafting['error'] ) && 409 === npcink_toolbox_editor_flow_error_status( $paused_drafting['error'] ) && 'npcink_toolbox_feature_paused' === $paused_drafting['error']->get_error_code() && 'source_drafting' === $paused_drafting['error']->get_error_data()['feature'] && false === $paused_drafting['error']->get_error_data()['retryable'], "Drafting stage {$stage} is paused before parsing malformed or missing source context." );
}
foreach ( array( 'source_adaptation_review', 'article_draft_from_writing_pack' ) as $drafting_intent ) {
	$paused_provider = $client->run_hosted_ai_content_support( array( 'intent' => $drafting_intent ) );
	npcink_toolbox_editor_flow_assert( is_wp_error( $paused_provider ) && 'npcink_toolbox_feature_paused' === $paused_provider->get_error_code(), "Direct hosted provider intent {$drafting_intent} cannot bypass the release pause." );
}
npcink_toolbox_editor_flow_assert( $drafting_call_snapshot === array( $npcink_toolbox_progressive_cloud_calls, $npcink_toolbox_progressive_source_reader_calls, $npcink_toolbox_progressive_writing_pack_inputs, $npcink_toolbox_progressive_draft_inputs, $npcink_toolbox_progressive_site_knowledge_inputs ), 'Paused source drafting makes zero Reader, Site Knowledge, writing pack or model calls.' );

// A2. Audio intents are paused at the REST editor path before generation or transport.
foreach ( array( 'article_narration', 'article_audio_summary' ) as $audio_intent ) {
	$paused_audio = npcink_toolbox_editor_flow_call( $controller, array( 'intent' => $audio_intent ) + $npcink_toolbox_editor_flow_draft );
	npcink_toolbox_editor_flow_assert( isset( $paused_audio['error'] ) && 'npcink_toolbox_feature_paused' === $paused_audio['error']->get_error_code(), "{$audio_intent} is paused with npcink_toolbox_feature_paused at the editor REST path." );
	npcink_toolbox_editor_flow_assert( 409 === npcink_toolbox_editor_flow_error_status( $paused_audio['error'] ), "{$audio_intent} pause rejection is a 409." );
	$paused_audio_data = $paused_audio['error']->get_error_data();
	npcink_toolbox_editor_flow_assert( is_array( $paused_audio_data ) && 'audio_generation' === (string) ( $paused_audio_data['feature'] ?? '' ), "{$audio_intent} pause names feature=audio_generation." );
}

/**
 * Checks shared by every successful default-button intent.
 */
function npcink_toolbox_editor_flow_assert_flow_contract( array $data, string $intent, string $message ): void {
	npcink_toolbox_editor_flow_assert( 'editor_content_support_flow' === (string) ( $data['artifact_type'] ?? '' ), $message . ': artifact stays editor_content_support_flow.' );
	npcink_toolbox_editor_flow_assert( $intent === (string) ( $data['intent'] ?? '' ), $message . ': response records the requested intent.' );
	npcink_toolbox_editor_flow_assert( 'suggestion_only' === (string) ( $data['write_posture'] ?? '' ), $message . ': write posture stays suggestion_only.' );
	npcink_toolbox_editor_flow_assert( false === ( $data['direct_wordpress_write'] ?? true ), $message . ': no direct WordPress write flag.' );
	npcink_toolbox_editor_flow_assert( 'core_proposal_required' === (string) ( $data['final_write_path'] ?? '' ), $message . ': final writes stay on the Core proposal path.' );
	npcink_toolbox_editor_flow_assert( false === ( $data['remote_execution_policy']['workflow_runtime'] ?? true ), $message . ': no workflow runtime claim.' );
	npcink_toolbox_editor_flow_assert( isset( $data['recommendation_set']['content_fingerprint'] ) && '' !== (string) $data['recommendation_set']['content_fingerprint'], $message . ': recommendation set carries a content fingerprint.' );
}

// 4. Category suggestions use the Toolkit ranking path suggestion-only.
$category = npcink_toolbox_editor_flow_call( $controller, array( 'intent' => 'category_suggestions' ) + $npcink_toolbox_editor_flow_draft );
npcink_toolbox_editor_flow_assert( isset( $category['data'] ), 'Category suggestions return a flow response.' );
npcink_toolbox_editor_flow_assert_flow_contract( $category['data'], 'category_suggestions', 'Category suggestions' );
npcink_toolbox_editor_flow_assert( isset( $category['data']['sections']['summary_terms_optimization'] ), 'Category suggestions fill the summary terms optimization section.' );

// 5. Tag suggestions keep the same contract.
$tags = npcink_toolbox_editor_flow_call( $controller, array( 'intent' => 'tag_suggestions' ) + $npcink_toolbox_editor_flow_draft );
npcink_toolbox_editor_flow_assert( isset( $tags['data'] ), 'Tag suggestions return a flow response.' );
npcink_toolbox_editor_flow_assert_flow_contract( $tags['data'], 'tag_suggestions', 'Tag suggestions' );

// 6. Internal links fail soft when the Toolkit resolver ability is absent.
$links = npcink_toolbox_editor_flow_call( $controller, array( 'intent' => 'internal_links' ) + $npcink_toolbox_editor_flow_draft );
npcink_toolbox_editor_flow_assert( isset( $links['data'] ), 'Internal links return a flow response even without the Toolkit resolver.' );
npcink_toolbox_editor_flow_assert_flow_contract( $links['data'], 'internal_links', 'Internal links' );
npcink_toolbox_editor_flow_assert( isset( $links['data']['sections']['internal_links'] ) && is_array( $links['data']['sections']['internal_links'] ), 'Internal links fill their section without a fatal.' );
npcink_toolbox_editor_flow_assert( 'https://example.test/toolkit-target/' === Npcink_Toolbox\Rest_Editor_Internal_Links::editor_internal_link_safe_candidate_url( array( 'source' => array( 'target_url' => 'https://example.test/toolkit-target/' ) ) ), 'Internal-link service resolves the Toolkit artifact source.target_url fallback on the server.' );
npcink_toolbox_editor_flow_assert( 'https://example.test/toolkit-url/' === Npcink_Toolbox\Rest_Editor_Internal_Links::editor_internal_link_safe_candidate_url( array( 'source' => array( 'url' => 'https://example.test/toolkit-url/' ) ) ), 'Internal-link service resolves the Toolkit artifact source.url fallback on the server.' );

// Resolver anchor/graph priority must not replace Cloud article order.
$cloud_order_evidence = array(
	array( 'post_id' => 101, 'url' => 'https://example.test/first', 'candidate_relevance' => 'strong' ),
	array( 'post_id' => 102, 'url' => 'https://example.test/second', 'candidate_relevance' => 'review' ),
	array( 'post_id' => 103, 'url' => 'https://example.test/third', 'candidate_relevance' => 'strong' ),
);
$resolver_order_items = array(
	array( 'target_post_id' => 102, 'title' => 'Second article', 'anchor_or_context' => 'Specific anchor', 'source_match' => array( 'matched_text' => 'Specific anchor', 'expected_text' => 'Specific anchor', 'block_client_id' => 'block-1', 'block_name' => 'core/paragraph', 'text_offset' => 0 ) ),
	array( 'target_post_id' => 901, 'title' => 'Unmatched first' ),
	array( 'target_post_id' => 101, 'title' => 'First article without anchor' ),
	array( 'target_post_id' => 0, 'title' => 'URL fallback', 'source' => array( 'target_url' => 'https://example.test/third' ) ),
	array( 'target_post_id' => 902, 'title' => 'Unmatched second' ),
	array( 'target_post_id' => 102, 'title' => 'Second article alternate placement' ),
);
$cloud_order_items = Npcink_Toolbox\Rest_Editor_Internal_Links::editor_internal_link_merge_cloud_relevance( $resolver_order_items, $cloud_order_evidence );
npcink_toolbox_editor_flow_assert( array( 'First article without anchor', 'Second article', 'Second article alternate placement', 'URL fallback', 'Unmatched first', 'Unmatched second' ) === array_column( $cloud_order_items, 'title' ), 'Cloud order survives resolver priority; duplicate placements and unmatched fallback items remain stable.' );
npcink_toolbox_editor_flow_assert( array( 'strong', 'review', 'review', 'strong' ) === array_column( array_slice( $cloud_order_items, 0, 4 ), 'candidate_relevance' ), 'Relevance follows the same ID/URL identity as Cloud order.' );
npcink_toolbox_editor_flow_assert( $resolver_order_items[0]['source_match'] === $cloud_order_items[1]['source_match'], 'Restoring article order preserves the resolver source match.' );
$cloud_order_candidates = Npcink_Toolbox\Rest_Editor_Internal_Links::editor_internal_link_recommendation_candidates( $cloud_order_items, true );
npcink_toolbox_editor_flow_assert( 'First article without anchor' === $cloud_order_candidates[0]['label'] && 'strong' === $cloud_order_candidates[0]['candidate_relevance'] && false === $cloud_order_candidates[0]['can_apply_to_editor'], 'A first-ranked relevant article without a safe anchor remains first and copy/open only.' );
npcink_toolbox_editor_flow_assert( $resolver_order_items === Npcink_Toolbox\Rest_Editor_Internal_Links::editor_internal_link_merge_cloud_relevance( $resolver_order_items, array() ), 'Without Cloud evidence the local fallback order and fields stay unchanged.' );
$duplicate_cloud_order = Npcink_Toolbox\Rest_Editor_Internal_Links::editor_internal_link_merge_cloud_relevance( $resolver_order_items, array_merge( $cloud_order_evidence, array( $cloud_order_evidence[0] ) ) );
npcink_toolbox_editor_flow_assert( $cloud_order_items === $duplicate_cloud_order, 'Repeated Cloud identities retain their first evidence position.' );

// Same user, same draft and same transient: visibility is not cached authority.
$before_visibility = $npcink_toolbox_progressive_transients;
$npcink_toolbox_progressive_transients = array();
$GLOBALS['knowledge_fixture_calls'] = 0;
$GLOBALS['npcink_toolbox_reading_posts'][88] = array( 'ID' => 88, 'post_type' => 'post', 'post_status' => 'publish', 'post_password' => '' );
$GLOBALS['npcink_toolbox_abstention_test_result'] = array( 'status' => 'ready', 'results' => array(
	array( 'source_type' => 'post', 'post_id' => 88, 'title' => 'Cached title', 'excerpt' => 'Cached excerpt' ),
) );
$GLOBALS['npcink_toolbox_abstention_test_result']['agent_handoff'] = array(
	'handoff_type' => 'proposal_input', 'evidence_count' => 2,
	'proposal_input' => array( 'evidence_refs' => array(
		array( 'source_type' => 'post', 'post_id' => 88, 'source_id' => 88, 'title' => 'Cached title', 'url' => 'https://example.test/withdrawn' ),
		array( 'source_type' => 'comment', 'post_id' => 88, 'source_id' => 98, 'title' => 'Legacy comment' ),
	) ),
);
$duplicate_probe = static function () use ( $controller, $npcink_toolbox_editor_flow_draft ) {
	return npcink_toolbox_editor_flow_call( $controller, array( 'intent' => 'publish_preflight' ) + $npcink_toolbox_editor_flow_draft )['data']['sections']['duplicate_check'];
};
$first_duplicate = $duplicate_probe();
npcink_toolbox_editor_flow_assert( 'miss' === $first_duplicate['cache_status'] && array( 88 ) === array_column( $first_duplicate['results'], 'post_id' ), 'Public duplicate candidate is cached.' );
npcink_toolbox_editor_flow_assert( 1 === $first_duplicate['agent_handoff']['evidence_count'] && ! str_contains( wp_json_encode( $first_duplicate ), 'Legacy comment' ), 'Only current evidence survives in proposal inputs.' );
foreach ( array( 'password', 'private', 'deleted' ) as $change ) {
	$GLOBALS['npcink_toolbox_reading_posts'][88]['post_password'] = 'password' === $change ? '0' : '';
	if ( 'private' === $change ) { $GLOBALS['npcink_toolbox_reading_posts'][88]['post_status'] = 'private'; }
	if ( 'deleted' === $change ) { unset( $GLOBALS['npcink_toolbox_reading_posts'][88] ); }
	$duplicate = $duplicate_probe();
	npcink_toolbox_editor_flow_assert( ! preg_match( '/Cached title|Cached excerpt|withdrawn|Legacy comment/', wp_json_encode( $duplicate ) ), 'No stale titles or URLs in either handoff.' );
	npcink_toolbox_editor_flow_assert( 'hit' === $duplicate['cache_status'] && array() === $duplicate['results'] && 1 === $GLOBALS['knowledge_fixture_calls'], 'Cached evidence must respect ' . $change . ' without another query.' );
}
$npcink_toolbox_progressive_transients = array();
$removed = $duplicate_probe();
npcink_toolbox_editor_flow_assert( 'miss' === $removed['cache_status'] && ! preg_match( '/Cached title|Cached excerpt|withdrawn|Legacy comment/', wp_json_encode( $removed ) ), 'Stale Cloud handoff cannot restore withdrawn references on a fresh search.' );
$npcink_toolbox_progressive_transients = $before_visibility;
unset( $GLOBALS['npcink_toolbox_abstention_test_result'], $GLOBALS['npcink_toolbox_reading_posts'] );

// A healthy explicit v2 abstention bypasses an absent Toolkit, never a Cloud failure.
$before_abstention_transients = $npcink_toolbox_progressive_transients;
foreach ( array( 'healthy_v2', 'failed_v2', 'legacy_empty', 'scope_required', 'model_mismatch', 'malformed', 'bad_row', 'bad_map', 'registered_empty' ) as $mode ) {
 if ( 'legacy_empty' !== $mode ) { $GLOBALS['link_calls'] = 0; } else { unset( $GLOBALS['link_calls'] ); }
 $npcink_toolbox_progressive_transients = array();
 $GLOBALS['npcink_toolbox_abstention_test_result'] = array( 'status' => 'failed_v2' === $mode ? 'failed' : 'ready', 'results' => array(),
  'result_grouping' => array( 'ranking_version' => 'legacy_empty' === $mode ? 'internal_links.v1' : 'internal_links.v2', 'recommendation_quality' => array( 'abstained' => true ) ) );
 if ( in_array( $mode, array( 'scope_required', 'model_mismatch' ), true ) ) {
  $GLOBALS['npcink_toolbox_abstention_test_result'] = array( 'status' => 'not_ready', 'results' => array(), 'retrieval_readiness' => array( 'reason' => $mode ) );
 } elseif ( in_array( $mode, array( 'bad_row', 'bad_map', 'registered_empty' ), true ) ) {
  $GLOBALS['npcink_toolbox_abstention_test_result'] = array( 'status' => 'ready', 'results' => array( 'bad_row' => array( null ), 'bad_map' => array( 'error' => 'bad' ), 'registered_empty' => array() )[ $mode ] );
 } elseif ( 'malformed' === $mode ) {
  $GLOBALS['npcink_toolbox_abstention_test_result'] = array( 'status' => 'ready', 'results' => 'invalid' );
 }
 $empty = npcink_toolbox_editor_flow_call( $controller, array( 'intent' => 'internal_links' ) + $npcink_toolbox_editor_flow_draft );
 $section = $empty['data']['sections']['internal_links'];
 if ( 'registered_empty' === $mode ) {
  npcink_toolbox_editor_flow_assert( 1 === $GLOBALS['link_calls'] && $section['fallback_used'], 'A healthy legacy miss may use the registered resolver once.' );
  continue;
 }
 if ( isset( $GLOBALS['link_calls'] ) ) {
  npcink_toolbox_editor_flow_assert( 0 === $GLOBALS['link_calls'] && empty( $section['items'] ), 'No resolver invocation or local items for ' . $mode );
 }
 if ( 'healthy_v2' === $mode ) {
  npcink_toolbox_editor_flow_assert( 'internal_links.v2' === $section['ranking_version'] && 'no_evidence' === $section['retrieval_source'] && false === $section['fallback_used'] && array() === $section['recommendation_candidates'], 'Healthy v2 abstention remains versioned empty evidence without local fallback.' );
  npcink_toolbox_editor_flow_assert( 'internal_link_candidates.v1' === $section['artifact_type'] && 'current_article_multi_link_result.v1' === $section['editor_transaction']['schema'] && false === $section['direct_wordpress_write'], 'Healthy abstention preserves the editor artifact and transaction contracts.' );
  npcink_toolbox_editor_flow_assert( '' === $section['source_ability_id'] && array() === $section['toolkit_artifact'] && ! isset( $section['error_code'] ), 'Healthy abstention does not invent a Toolkit execution or an error.' );
 } elseif ( 'legacy_empty' !== $mode ) {
  npcink_toolbox_editor_flow_assert( false === $section['fallback_used'] && 'cloud_unavailable' === $section['retrieval_status'], 'Cloud failures cannot become healthy abstentions.' );
 } else {
  npcink_toolbox_editor_flow_assert( true === $section['fallback_used'] && true === $section['toolkit_required'], 'Legacy empty responses retain their original Toolkit fallback contract.' );
 }
}
unset( $GLOBALS['npcink_toolbox_abstention_test_result'], $GLOBALS['link_calls'] );
$npcink_toolbox_progressive_transients = $before_abstention_transients;

// Related reading reuses full-article retrieval and verifies each local target.
$reading_transients = $npcink_toolbox_progressive_transients;
$GLOBALS['npcink_toolbox_simulated_editable_post_ids'] = array( 31, 88, 89, 90, 91, 92, 93, 94 );
$GLOBALS['npcink_toolbox_reading_posts'] = array();
foreach ( array( 88, 89, 90, 91, 92, 93, 94 ) as $id ) {
	$GLOBALS['npcink_toolbox_reading_posts'][ $id ] = array( 'ID' => $id, 'post_type' => 'post', 'post_status' => 'publish', 'post_password' => '', 'post_title' => 'Verified article ' . $id );
}
$GLOBALS['npcink_toolbox_reading_posts'][89]['post_status'] = 'draft';
$GLOBALS['npcink_toolbox_reading_posts'][90]['post_password'] = 'protected';
$GLOBALS['npcink_toolbox_reading_posts'][91]['post_type'] = 'attachment';
$GLOBALS['npcink_toolbox_reading_posts'][94]['post_type'] = 'page';
foreach ( array( 'ready', 'failed' ) as $reading_status ) {
	$npcink_toolbox_progressive_transients = array();
	$GLOBALS['npcink_toolbox_abstention_test_result'] = array( 'status' => $reading_status, 'results' => array_map( static function ( $id ) {
		return array( 'source_type' => 94 === $id ? 'page' : 'post', 'post_id' => $id, 'title' => 'Untrusted cloud title', 'url' => 'https://outside.test/', 'candidate_relevance' => 92 === $id ? 'weak' : 'strong' );
	}, array( 88, 89, 90, 91, 92, 93, 94, 95 ) ) );
	$reading = npcink_toolbox_editor_flow_call( $controller, array( 'intent' => 'related_content', 'post_id' => 31, 'context_scope' => 'selected_text', 'selected_text' => 'UNRELATED_SELECTION_ONLY' ) + $npcink_toolbox_editor_flow_draft );
	$data = $reading['data'];
	$section = $data['sections']['related_content'];
	npcink_toolbox_editor_flow_assert( 'full_article' === $data['post_context']['context_scope'] && false === strpos( $data['query'], 'UNRELATED_SELECTION_ONLY' ), 'Related reading uses the full article even when a selection is supplied.' );
	npcink_toolbox_editor_flow_assert( 'native_editor_commit' === $data['final_write_path'] && 'wordpress_native_save' === $data['handoff']['final_writes'] && false === $data['direct_wordpress_write'], 'Related reading is suggestion-only with an explicit native-editor handoff.' );
	if ( 'ready' === $reading_status ) {
		npcink_toolbox_editor_flow_assert( array( 88, 93, 94 ) === array_column( $section['results'], 'post_id' ), 'Related reading excludes unpublished, protected, unsupported, weak and unreadable targets without changing order.' );
		npcink_toolbox_editor_flow_assert( 'Verified article 88' === $section['results'][0]['title'] && 'https://example.test/reading-88' === $section['results'][0]['url'] && 'page' === $section['results'][2]['target_ref']['post_type'], 'Related reading uses canonical local titles, URLs and target types.' );
	} else {
		npcink_toolbox_editor_flow_assert( array() === $section['results'] && '' === $section['candidate_source'], 'Unavailable Cloud evidence cannot become selectable related reading.' );
	}
}
// Self and duplicate ids cannot be inserted as separate recommendations.
$npcink_toolbox_progressive_transients = array();
$GLOBALS['npcink_toolbox_abstention_test_result'] = array( 'status' => 'ready', 'results' => array( array( 'source_type' => 'post', 'post_id' => 31 ), array( 'source_type' => 'post', 'post_id' => 88 ), array( 'source_type' => 'post', 'post_id' => 88 ) ) );
$reading = npcink_toolbox_editor_flow_call( $controller, array( 'intent' => 'related_content', 'post_id' => 31 ) + $npcink_toolbox_editor_flow_draft );
npcink_toolbox_editor_flow_assert( array( 88 ) === array_column( $reading['data']['sections']['related_content']['results'], 'post_id' ), 'Related reading excludes self and repeated target ids.' );
require __DIR__ . '/editor-site-model-fixture.php';
unset( $GLOBALS['npcink_toolbox_abstention_test_result'], $GLOBALS['npcink_toolbox_reading_posts'], $GLOBALS['npcink_toolbox_simulated_editable_post_ids'] );
$npcink_toolbox_progressive_transients = $reading_transients;

// 7. Image candidates fail closed when Cloud transport is unavailable.
$GLOBALS['image_dispatches'] = array();
$images = npcink_toolbox_editor_flow_call( $controller, array( 'intent' => 'image_candidates' ) + $npcink_toolbox_editor_flow_draft );
npcink_toolbox_editor_flow_assert( isset( $images['data'] ), 'Image candidates return a flow response even when Cloud is unavailable.' );
npcink_toolbox_editor_flow_assert_flow_contract( $images['data'], 'image_candidates', 'Image candidates' );
npcink_toolbox_editor_flow_assert( isset( $images['data']['sections']['image_candidates'] ) && is_array( $images['data']['sections']['image_candidates'] ), 'Image candidates fill their section without a fatal.' );
npcink_toolbox_editor_flow_call( $controller, array( 'intent' => 'image_candidates', 'provider' => 'pixabay' ) + $npcink_toolbox_editor_flow_draft );
npcink_toolbox_editor_flow_assert( array( 'pexels', 'pixabay' ) === array_column( array_column( $GLOBALS['image_dispatches'], 'input' ), 'provider' ), 'Editor defaults to Pexels and forwards an explicit choice exactly once.' );
foreach ( $GLOBALS['image_dispatches'] as $dispatch ) {
	npcink_toolbox_editor_flow_assert( false === $dispatch['policy']['allow_fallback'] && 0 === $dispatch['retry_max'], 'Explicit sources disallow fallback and retries.' );
}

// 8. Publish preflight stays advisory with Cloud-dependent sections degraded.
$preflight_run = npcink_toolbox_editor_flow_call( $controller, array( 'intent' => 'publish_preflight' ) + $npcink_toolbox_editor_flow_draft );
npcink_toolbox_editor_flow_assert( isset( $preflight_run['data'] ), 'Publish preflight returns a flow response.' );
npcink_toolbox_editor_flow_assert_flow_contract( $preflight_run['data'], 'publish_preflight', 'Publish preflight' );
npcink_toolbox_editor_flow_assert( empty( $preflight_run['data']['sections']['discoverability'] ) && ! isset( $preflight_run['data']['sections']['seo_handoff'] ), 'Publish preflight omits specialist candidates and SEO handoff.' );
$fixture = 'gh' . 'p_' . str_repeat( 'b', 36 );
$credential_payload = array(
	'intent' => 'publish_preflight',
	'title' => 'Synthetic credential test',
	'content' => '<p>' . substr( $fixture, 0, 2 ) . '<strong>' . substr( $fixture, 2 ) . '</strong></p>',
	'article_review_snapshot' => array( 'blocks' => array( array( 'client_id' => 'cloud-review-block', 'kind' => 'body', 'text' => 'Clean review block' ) ), 'coverage' => array( 'eligible' => 1 ) ),
);
$remote_counts = static fn(): array => array(
	(int) $GLOBALS['npcink_toolbox_progressive_cloud_calls'],
	count( $GLOBALS['npcink_toolbox_progressive_site_knowledge_inputs'] ),
	count( $GLOBALS['npcink_toolbox_article_review_inputs'] ?? array() ),
);
$before = $remote_counts();
$from_query = npcink_toolbox_editor_flow_call( $controller, $credential_payload );
$credential_payload['content'] = 'Clean body';
$credential_payload['article_review_snapshot']['blocks'][0]['text'] = $fixture;
$from_snapshot = npcink_toolbox_editor_flow_call( $controller, $credential_payload );
npcink_toolbox_editor_flow_assert( 'npcink_article_credential_check_hit' === ( $from_query['error'] ?? null )?->get_error_code() && 'npcink_article_credential_check_hit' === ( $from_snapshot['error'] ?? null )?->get_error_code() && $before === $remote_counts(), 'Preflight scans the derived query and validated Cloud blocks before any remote section starts.' );

$review_response_backup = $npcink_toolbox_article_review_response;
$npcink_toolbox_article_review_response['data']['result']['findings'] = array(
	array(
		'check' => 'language', 'kind' => 'punctuation', 'reason' => '请核对重复标点。', 'review_direction' => '请作者人工确认是否有意。',
		'evidence' => array( array( 'block_ref' => 'b1', 'start' => 2, 'end' => 4, 'quote' => '，，' ) ),
	),
);
$cloud_review = npcink_toolbox_editor_flow_call( $controller, array(
	'intent' => 'publish_preflight', 'title' => '', 'excerpt' => '', 'content' => '原文，，保留。',
	'article_review_snapshot' => array( 'blocks' => array( array( 'client_id' => 'cloud-review-block', 'kind' => 'body', 'text' => '原文，，保留。' ) ), 'coverage' => array( 'eligible' => 1, 'excluded' => 0, 'omitted' => 0, 'truncated' => 0 ) ),
) );
$cloud_section = $cloud_review['data']['sections']['article_language_review'];
npcink_toolbox_editor_flow_assert( 'ready' === $cloud_section['status'] && 'completed' === $cloud_section['checks']['language']['status'] && 'not_checked' === $cloud_section['checks']['logic']['status'], 'Cloud article review is exposed as a separate language-only preflight section.' );
npcink_toolbox_editor_flow_assert( '，，' === $cloud_section['items'][0]['evidence'] && 'cloud-review-block' === $cloud_section['items'][0]['source_location']['client_id'] && 'operator_review_only_no_insert' === $cloud_section['items'][0]['action_policy'], 'Cloud article review independently verifies the original quote and keeps navigation review-only.' );

$valid_review = $npcink_toolbox_article_review_response;
$review_payload = array(
	'intent' => 'publish_preflight', 'title' => '', 'content' => '😀原文，，保留。',
	'article_review_snapshot' => array( 'blocks' => array( array( 'client_id' => 'cloud-review-block', 'kind' => 'body', 'text' => "😀原文，，  保留。\n<x>\u{2028}" ) ), 'coverage' => array( 'eligible' => 1 ) ),
);
$npcink_toolbox_article_review_response['data']['result']['findings'][0]['evidence'][0]['start'] = 4;
$npcink_toolbox_article_review_response['data']['result']['findings'][0]['evidence'][0]['end'] = 6;
$valid_review = $npcink_toolbox_article_review_response;
$run_review = static function ( array $payload ) use ( $controller ): array {
	return npcink_toolbox_editor_flow_call( $controller, $payload )['data']['sections']['article_language_review'];
};
$review_payload['article_review_snapshot']['instruction'] = 'untrusted-rest-override';
$emoji_review = $run_review( $review_payload );
npcink_toolbox_editor_flow_assert( ! str_contains( end( $GLOBALS['npcink_toolbox_article_review_inputs'] )['instruction'], 'untrusted-rest-override' ), 'REST input cannot supply the model instruction.' );
npcink_toolbox_editor_flow_assert( 'ready' === $emoji_review['status'] && '，，' === $emoji_review['items'][0]['evidence'], 'Emoji before evidence uses UTF-16 units even without mbstring.' );
$sent = end( $GLOBALS['npcink_toolbox_article_review_inputs'] );
npcink_toolbox_editor_flow_assert( $sent['blocks'][0]['text'] === $review_payload['article_review_snapshot']['blocks'][0]['text'], 'Cloud snapshot preserves exact whitespace, line separators and visible angle brackets.' );
$canonical = json_encode( array( 'article_review_cloud_request.v2', 'zh-CN', array( 'language' ), $sent['instruction'], array( array( 'b1', 'body', $sent['blocks'][0]['text'] ) ) ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_LINE_TERMINATORS );
npcink_toolbox_editor_flow_assert( hash( 'sha256', $canonical ) === $sent['snapshot_sha256'], 'Canonical snapshot keeps Unicode line separators literal for the Cloud identity.' );
$before_calls = count( $GLOBALS['npcink_toolbox_article_review_inputs'] );
$legacy = $run_review( array( 'intent' => 'publish_preflight', 'title' => 'Only legacy title', 'content' => '正文' ) );
npcink_toolbox_editor_flow_assert( 'unavailable' === $legacy['status'] && $before_calls === count( $GLOBALS['npcink_toolbox_article_review_inputs'] ), 'A missing exact snapshot cannot silently fall back to title-only review.' );
$bad_results = array();
$bad = $valid_review['data']['result']; $bad['contract_version'] = 'article_review_cloud_result.v1'; $bad_results[] = $bad;
$base_result = $valid_review['data']['result'];
$bad_results[] = $base_result + array( 'replacement' => 'bad' );
$bad = $base_result; $bad['snapshot_sha256'] = str_repeat( '0', 64 ); $bad_results[] = $bad;
$bad = $base_result; $bad['checks']['language']['status'] = 'failed'; $bad_results[] = $bad;
$bad = $base_result; $bad['checks']['logic']['status'] = 'completed'; $bad_results[] = $bad;
$bad = $base_result; $bad['result_limit_reached'] = 'false'; $bad_results[] = $bad;
$bad = $base_result; unset( $bad['checks']['language']['reason_code'] ); $bad_results[] = $bad;
foreach ( $bad_results as $bad ) {
	$npcink_toolbox_article_review_response = $valid_review;
	$npcink_toolbox_article_review_response['data']['result'] = $bad;
	npcink_toolbox_editor_flow_assert( 'unavailable' === $run_review( $review_payload )['status'], 'Malformed or unsupported check status is never presented as a successful report.' );
}
$bad_findings = array();
$base_finding = $base_result['findings'][0];
$bad = $base_finding; unset( $bad['check'] ); $bad_findings[] = $bad;
$bad = $base_finding; $bad['replacement'] = 'bad'; $bad_findings[] = $bad;
$bad = $base_finding; $bad['reason'] = str_repeat( '长', 601 ); $bad_findings[] = $bad;
$bad = $base_finding; $bad['evidence'][] = array( 'block_ref' => 'b1', 'start' => 0, 'end' => 2, 'quote' => '伪造' ); $bad_findings[] = $bad;
$bad = $base_finding; $bad['evidence'][0]['start'] = '4'; $bad_findings[] = $bad;
foreach ( $bad_findings as $bad ) {
	$npcink_toolbox_article_review_response = $valid_review;
	$npcink_toolbox_article_review_response['data']['result']['findings'] = array( $bad );
	$section = $run_review( $review_payload );
	npcink_toolbox_editor_flow_assert( 'partial' === $section['status'] && empty( $section['items'] ) && 1 === $section['invalid_finding_count'], 'One invalid field or evidence hides the entire finding and declares incomplete coverage.' );
}
$npcink_toolbox_article_review_response = new WP_Error( 'cloud_unavailable', 'unavailable' );
npcink_toolbox_editor_flow_assert( 'unavailable' === $run_review( $review_payload )['status'], 'Cloud failure degrades only its advisory language section.' );
// Explicit extended callers preserve check identity and every original evidence span.
$extended_payload = $review_payload;
$extended_payload['article_review_snapshot']['checks'] = array( 'language', 'logic', 'content_risk' );
$extended_payload['article_review_snapshot']['blocks'] = array(
    array( 'kind' => 'body', 'client_id' => 'logic-a', 'text' => '2025年总支出是10万元。' ),
    array( 'kind' => 'body', 'client_id' => 'logic-b', 'text' => '上述同一年同一项目的总支出是12万元。' ),
);
$extended_result = $base_result;
$extended_result['snapshot_sha256'] = '';
foreach ( array( 'language', 'logic', 'content_risk' ) as $check ) {
    $extended_result['checks'][ $check ] = array( 'status' => 'completed', 'reason_code' => 'none' );
}
$logic_item = $base_finding;
$logic_item['check'] = 'logic'; $logic_item['kind'] = 'contradiction'; $logic_item['scope'] = 'across_blocks';
$logic_item['evidence'] = array(
    array( 'block_ref' => 'b1', 'start' => 5, 'end' => 14, 'quote' => '总支出是10万元。' ),
    array( 'block_ref' => 'b2', 'start' => 10, 'end' => 19, 'quote' => '总支出是12万元。' ),
);
$extended_result['findings'] = array( $logic_item );
$npcink_toolbox_article_review_response = array( 'data' => array( 'result' => $extended_result ) );
$section = $run_review( $extended_payload );
npcink_toolbox_editor_flow_assert( 1 === count( $section['items'] ) && 'logic-b' === $section['items'][0]['evidence_refs'][1]['client_id'], 'Cross-paragraph logic retains two independently verified author-only locations.' );
$sent = end( $GLOBALS['npcink_toolbox_article_review_inputs'] );
npcink_toolbox_editor_flow_assert( $sent['checks'] === array( 'language', 'logic', 'content_risk' ), 'Explicit checks reach the fixed Addon facade without changing old callers.' );
foreach ( array( 'duplicate', 'single_body', 'missing_scope', 'wrong_context', 'wrong_kind', 'within', 'forged' ) as $case ) {
    $bad = $logic_item;
    if ( 'duplicate' === $case ) { $bad['evidence'][1] = $bad['evidence'][0]; }
    if ( 'single_body' === $case ) { $bad['evidence'][1] = array( 'block_ref' => 'b1', 'start' => 0, 'end' => 5, 'quote' => '2025年' ); }
    if ( 'missing_scope' === $case ) { unset( $bad['scope'] ); }
    if ( 'wrong_kind' === $case ) { $bad['kind'] = 'punctuation'; }
    if ( 'within' === $case ) { $bad['scope'] = 'within_block'; }
    if ( 'wrong_context' === $case ) { $bad['context'] = 'unknown'; }
    if ( 'forged' === $case ) { $bad['evidence'][1]['quote'] = '伪造'; }
    $npcink_toolbox_article_review_response['data']['result'] = $extended_result;
    $npcink_toolbox_article_review_response['data']['result']['findings'] = array( $bad );
    $section = $run_review( $extended_payload );
    npcink_toolbox_editor_flow_assert( 'partial' === $section['status'] && 'partial' === $section['checks']['logic']['status'] && 'completed' === $section['checks']['language']['status'] && empty( $section['items'] ), 'Invalid semantic scope, duplicate or forged logic evidence cannot be displayed.' );
}
$npcink_toolbox_article_review_response['data']['result'] = $extended_result;
$npcink_toolbox_article_review_response['data']['result']['findings'] = array();
$npcink_toolbox_article_review_response['data']['result']['checks']['content_risk'] = array( 'status' => 'refused', 'reason_code' => 'provider_refused' );
$section = $run_review( $extended_payload );
npcink_toolbox_editor_flow_assert( 'partial' === $section['status'] && 'refused' === $section['checks']['content_risk']['status'], 'Risk refusal remains separate from completed language/logic and zero findings.' );
$before_calls = count( $GLOBALS['npcink_toolbox_article_review_inputs'] );
$bad = $extended_payload; $bad['article_review_snapshot']['checks'] = array( 'logic', 'language' );
npcink_toolbox_editor_flow_assert( 'unavailable' === $run_review( $bad )['status'] && $before_calls === count( $GLOBALS['npcink_toolbox_article_review_inputs'] ), 'Unsorted check selection cannot call Cloud.' );
$npcink_toolbox_article_review_response = new WP_Error( 'cloud_failure', 'private provider text', array( 'cloud_error_code' => 'provider.timeout' ) );
$section = $run_review( $extended_payload );
npcink_toolbox_editor_flow_assert( 'failed' === $section['checks']['logic']['status'] && 'timeout' === $section['checks']['logic']['reason_code'] && false === strpos( json_encode( $section ), 'private provider text' ), 'Timeout is disclosed without provider prose, retry or a misleading zero-hint success.' );

$npcink_toolbox_article_review_response = new WP_Error( 'cloud_failure', 'private refusal prose', array( 'cloud_error_code' => 'provider.content_filtered' ) );
$section = $run_review( $extended_payload );
npcink_toolbox_editor_flow_assert( 'refused' === $section['checks']['content_risk']['status'] && false === strpos( json_encode( $section ), 'private refusal prose' ), 'Normalized provider content-filter refusal remains distinct from failure or a completed risk check.' );
$npcink_toolbox_article_review_response = $review_response_backup;

// 9. No default-button intent performed any WordPress write, and none of them
//    fired a hosted-AI writing-pack/draft request or an external source-reader
//    fetch: those stay explicit follow-up actions for the writing-pack flow.
npcink_toolbox_editor_flow_assert( array() === $npcink_toolbox_editor_flow_writes, 'No editor content-support intent performed a WordPress write (' . implode( ', ', $npcink_toolbox_editor_flow_writes ) . ').' );
npcink_toolbox_editor_flow_assert( array() === $npcink_toolbox_progressive_writing_pack_inputs, 'No default-button intent fired a hosted-AI writing-pack or draft request.' );
npcink_toolbox_editor_flow_assert( 0 === $npcink_toolbox_progressive_source_reader_calls, 'Default intents perform no incidental discoverability search while specialist features are paused.' );

/**
 * ADR-018 permission behavior: an edit_posts-only user passes the scoped
 * editor suggestion and agent-feedback routes, while admin-gated scopes and
 * the unknown-route fallback stay denied for that user.
 */
$permission_probe = static function ( string $route ) use ( $controller ): bool {
	return $controller->permission( new WP_REST_Request( array( 'intent' => 'publish_preflight' ), '/' . Npcink_Toolbox\Plugin::REST_NAMESPACE . $route, 'POST' ) );
};

$GLOBALS['npcink_toolbox_simulated_capabilities'] = array( 'edit_posts' );
npcink_toolbox_editor_flow_assert( true === $permission_probe( '/editor/content-support' ), 'Editor-role users pass the scoped editor content-support permission.' );
npcink_toolbox_editor_flow_assert( true === $permission_probe( '/agent-feedback' ), 'Editor-role users pass the scoped agent-feedback permission.' );
npcink_toolbox_editor_flow_assert( true === $permission_probe( '/image-candidates' ) && true === $permission_probe( '/ai/image-generation' ), 'Editor-role users pass the scoped image-source candidate routes used by the editor modal.' );
npcink_toolbox_editor_flow_assert( false === $permission_probe( '/flows/article-plan' ), 'Editor-role users are denied the admin-gated article-plan flow route.' );
npcink_toolbox_editor_flow_assert( false === $permission_probe( '/flows/content-metadata-apply-plan' ), 'Editor-role users are denied the admin-gated metadata apply-plan route.' );
npcink_toolbox_editor_flow_assert( false === $permission_probe( '/ai/content-support' ), 'Editor-role users are denied the admin-gated generic AI route.' );
npcink_toolbox_editor_flow_assert( false === $permission_probe( '/status' ), 'Editor-role users are denied the admin-gated status route.' );
npcink_toolbox_editor_flow_assert( false === $permission_probe( '/not-a-registered-route' ), 'Editor-role users are denied unknown routes through the manage_options fallback scope.' );

// The local-admin-consent route is additionally guarded by the present-admin-UI
// nonce gate, so a plain permission() probe is denied for every role and proves
// nothing about the capability map; pin the scope mappings directly instead.
npcink_toolbox_editor_flow_assert( 'manage_options' === Npcink_Toolbox\Rest_Controller::default_capability_for_scope( 'cap.toolbox.local_admin_consent' ), 'The local-admin-consent scope keeps the manage_options default capability.' );
npcink_toolbox_editor_flow_assert( 'manage_options' === Npcink_Toolbox\Rest_Controller::default_capability_for_scope( 'cap.toolbox.workflow_suggest' ) && 'manage_options' === Npcink_Toolbox\Rest_Controller::default_capability_for_scope( 'cap.toolbox.admin' ), 'The workflow-suggest scope and the unknown-route fallback keep the manage_options default capability.' );
npcink_toolbox_editor_flow_assert( 'edit_posts' === Npcink_Toolbox\Rest_Controller::default_capability_for_scope( 'cap.toolbox.editor_suggest' ) && 'edit_posts' === Npcink_Toolbox\Rest_Controller::default_capability_for_scope( 'cap.toolbox.image_source' ) && 'edit_posts' === Npcink_Toolbox\Rest_Controller::default_capability_for_scope( 'cap.toolbox.feedback.write' ), 'The ADR-018 editor suggestion, image-source, and feedback scopes map to edit_posts.' );

// format_content keeps its per-post boundary: the edit_posts user may format
// their own post (proven by reaching the missing-Cloud-Addon stop) and is
// denied for a post they cannot edit.
$format_request = static function ( int $post_id ): WP_Error {
	$result = Npcink_Toolbox\Editor_Content_Format::request( new WP_REST_Request( array( 'content' => '这是一段需要整理的正文。', 'intent' => 'format_content', 'post_id' => $post_id ) ) );
	return $result instanceof WP_Error ? $result : new WP_Error( '', '', array() );
};
npcink_toolbox_editor_flow_assert( 'npcink_content_format_unavailable' === $format_request( 31 )->get_error_code(), 'The format_content intent passes the scoped permission gate for the author own post and stops only at the missing Cloud Addon facade.' );
npcink_toolbox_editor_flow_assert( 'npcink_content_format_permission' === $format_request( 999 )->get_error_code(), 'The format_content intent stays denied for a post the edit_posts user cannot edit.' );

$GLOBALS['npcink_toolbox_simulated_capabilities'] = array( 'edit_posts', 'manage_options' );
npcink_toolbox_editor_flow_assert( true === $permission_probe( '/flows/article-plan' ) && true === $permission_probe( '/editor/content-support' ), 'Administrator users pass both scoped and admin-gated Toolbox routes.' );

// Attachment metadata resolution inside the editor route stays object-authorized:
// enumerating attachment ids requires upload_files regardless of the route scope.
$attachment_item = new ReflectionMethod( Npcink_Toolbox\Rest_Editor_Media_Alt::class, 'editor_attachment_media_item' );
$attachment_item->setAccessible( true );
$GLOBALS['npcink_toolbox_simulated_capabilities'] = array( 'edit_posts' );
npcink_toolbox_editor_flow_assert( array() === $attachment_item->invoke( $media_alt_service, 31, 'featured_media' ), 'Editor-role users without upload_files cannot resolve attachment metadata by id.' );
$GLOBALS['npcink_toolbox_simulated_capabilities'] = array( 'edit_posts', 'upload_files' );
npcink_toolbox_editor_flow_assert( array() !== $attachment_item->invoke( $media_alt_service, 31, 'featured_media' ), 'Users with upload_files resolve attachment metadata for the editor media context.' );

$GLOBALS['npcink_toolbox_simulated_capabilities'] = array();
npcink_toolbox_editor_flow_assert( false === $permission_probe( '/editor/content-support' ) && false === $permission_probe( '/agent-feedback' ), 'Users without the scoped capability are denied even the relaxed editor routes.' );

echo "Editor content support behavior checks passed.\n";

foreach ( array( '中', '😀', 'a' ) as $char ) {
	$input = array( 'content' => str_repeat( $char, 50000 ), 'selected_text' => str_repeat( $char, 12000 ) );
	$context = $review_context->invoke( $review_service, new WP_REST_Request( $input ) );
	npcink_toolbox_editor_flow_assert( $context['content_full_text'] === $input['content'] && $context['selected_text_full'] === $input['selected_text'] && ! $context['selection_truncated'] && ! $context['article_review_truncated'], 'Full article and selection preserve exact Unicode boundary content.' );
	$input['selected_text'] .= $char;
	$response = npcink_toolbox_editor_flow_call( $controller, array( 'intent' => 'polish_notes' ) + $input );
	npcink_toolbox_editor_flow_assert( isset( $response['error'] ) && 'npcink_toolbox_editor_selection_too_long' === $response['error']->get_error_code(), 'Oversize selections fail explicitly before model execution.' );
}
