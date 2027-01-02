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

		public function get_error_codes(): array {
			return '' === $this->code ? array() : array( $this->code );
		}

		public function add( string $code, string $message ): void {
			$this->code = $code;
			$this->message = $message;
		}

		public function add_data( array $data, string $code = '' ): void {
			$this->data = $data;
		}

		public function get_error_message( string $code = '' ): string {
			return $this->message;
		}

		public function get_error_data( string $code = '' ): array {
			return $this->data;
		}
	}
}

if ( ! class_exists( 'WP_REST_Response' ) ) {
	class WP_REST_Response {
		private $data;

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

		public function get_url_params(): array {
			return $this->params['url_params'] ?? $this->params;
		}

		public function get_params(): array {
			return $this->params;
		}

		public function get_body(): string {
			return (string) json_encode( $this->params );
		}

		public function get_query_params(): array {
			return array();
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
			return '';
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
	return $GLOBALS['npcink_toolbox_pause_options'][ $key ] ?? $default;
}

function get_current_user_id(): int {
	return 7;
}

function apply_filters( string $hook, $value, ...$args ) {
	if ( 'npcink_toolbox_image_source_cloud_request' === $hook && isset( $GLOBALS['stock_requests'] ) ) {
		$provider = $args[0]['input']['provider'];
		$GLOBALS['stock_requests'][] = $provider;
		return array( 'result' => array(
			'resolved_provider' => $provider,
			'images'            => array( array( 'id' => 'same-id', 'provider' => $provider, 'download_url' => 'https://example.test/image.jpg' ) ),
		) );
	}
	if ( 'npcink_toolbox_image_source_cloud_request' === $hook && isset( $GLOBALS['npcink_toolbox_image_source_error'] ) ) {
		return $GLOBALS['npcink_toolbox_image_source_error'];
	}
	if ( 'npcink_toolbox_rest_permission' === $hook && isset( $GLOBALS['sample_http'] ) ) {
		return $value && 'cap.toolbox.workflow_suggest' === $args[1] && 'scope_lost' !== $GLOBALS['review_case'];
	}
	if ( 'npcink_toolbox_hosted_ai_site_helper_runtime_payload' === $hook && 'scope' === ( $GLOBALS['review_case'] ?? '' ) ) {
		$GLOBALS['review_case'] = 'scope_lost';
	}
	if ( 'npcink_toolbox_hosted_ai_site_helper_runtime_payload' === $hook && 'revoke' === ( $GLOBALS['review_case'] ?? '' ) ) {
		$GLOBALS['review_case'] = 'denied';
	}
	if ( 'npcink_toolbox_hosted_ai_site_helper_cloud_request' === $hook && isset( $GLOBALS['sample_http'] ) ) {
		$GLOBALS['sample_payload']['filter'] = $args[0];
		if ( 'host_between' === $GLOBALS['review_case'] ) { $GLOBALS['review_case'] = 'admin_lost'; }
		if ( 'between' === $GLOBALS['review_case'] ) { $GLOBALS['review_case'] = 'denied'; }
	}
	if ( 'npcink_toolbox_hosted_ai_site_helper_cloud_request' === $hook && 'filter' === ( $GLOBALS['npcink_toolbox_site_helper_transport'] ?? '' ) ) {
		++$GLOBALS['review_dispatches'];
		return array( 'run_id' => 'site-helper-filter-run', 'result' => array( 'output_text' => 'Review only.' ) );
	}

	if ( in_array( $hook, array( 'npcink_toolbox_web_search_runtime_payload', 'npcink_toolbox_site_knowledge_runtime_payload', 'npcink_toolbox_hosted_ai_runtime_payload', 'npcink_toolbox_cloud_data_classification' ), true ) ) {
		return $value;
	}
	if ( 'npcink_toolbox_web_search_cloud_request' === $hook && isset( $GLOBALS['search_dispatches'] ) ) {
		$GLOBALS['search_dispatches'][] = $args[0];
		return new WP_Error( 'fixture_dispatch', 'Mock search' );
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
		if ( isset( $GLOBALS['direct_knowledge_failure'] ) ) { return null; }
		global $npcink_toolbox_progressive_site_knowledge_inputs, $npcink_toolbox_site_knowledge_status_mode;
		$site_knowledge_runtime = is_array( $args[0] ?? null ) ? $args[0] : array();
		$npcink_toolbox_progressive_site_knowledge_inputs[] = is_array( $site_knowledge_runtime['input'] ?? null ) ? $site_knowledge_runtime['input'] : array();
		if ( 'npcink-cloud/site-knowledge-status' === (string) ( $args[1] ?? '' ) ) {
			if ( 'evidence' === ( $GLOBALS['withdraw_at'] ?? '' ) ) { $GLOBALS['managed_ids'] = array(); }
			if ( ! empty( $GLOBALS['revoke_during_evidence'] ) ) {
				$GLOBALS['media_caps'] = array_diff( $GLOBALS['media_caps'], array( 'edit_post' ) );
			}
			if ( isset( $GLOBALS['npcink_toolbox_alt_cached_evidence'] ) ) {
				return array( 'status' => 'ok', 'data' => array( 'result' => array( 'status' => 'ready', 'media_evidence_items' => $GLOBALS['npcink_toolbox_alt_cached_evidence'] ) ) );
			}
			if ( isset( $GLOBALS['npcink_toolbox_status_coverage_fixture'] ) ) {
				return array( 'status' => 'ok', 'data' => array( 'result' => array( 'status' => 'ready', 'coverage' => $GLOBALS['npcink_toolbox_status_coverage_fixture'] ) ) );
			}
			if ( 'error' === ( $npcink_toolbox_site_knowledge_status_mode ?? '' ) ) {
				return new WP_Error( 'npcink_toolbox_site_knowledge_status_failed', 'Cloud status unavailable', array( 'status' => 503 ) );
			}
			return array(
				'status' => 'ok',
				'run_id' => 'media-evidence-status-run',
				'data'   => array( 'result' => array( 'status' => 'ready', 'media_evidence_items' => array() ) ),
			);
		}
		return array(
			'status' => 'ok',
			'run_id' => 'writing-pack-knowledge-run',
			'data'   => array(
				'result' => array(
					'status'  => 'ready',
					'intent'  => 'writing_support_plan',
					'results' => array(
						array( 'source_type' => 'post', 'post_id' => 991, 'title' => 'Existing site article', 'url' => 'https://example.test/existing', 'score' => 0.82 ),
					),
				),
			),
		);
	}
	if ( 'npcink_toolbox_hosted_ai_cloud_request' === $hook ) {
		$GLOBALS['budget_hosted_payload'] = $args[0];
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

function wp_json_encode( $value, int $flags = 0, int $depth = 512 ): string {
	return (string) json_encode( $value, $flags, $depth );
}

function is_wp_error( $value ): bool {
	return $value instanceof WP_Error;
}

function rest_ensure_response( $value ): WP_REST_Response|WP_Error {
	return $value instanceof WP_REST_Response || $value instanceof WP_Error ? $value : new WP_REST_Response( $value );
}

function get_object_taxonomies( string $post_type ): array {
	return 'post' === $post_type ? array( 'category', 'post_tag' ) : array();
}

function get_terms( array $args ): array|WP_Error {
	if ( is_array( $args['taxonomy'] ?? null ) ) { return 'terms' === ( $GLOBALS['review_case'] ?? '' ) ? new WP_Error( 'terms_failed' ) : array(); }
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

function npcink_toolbox_provider_services_media_inventory( array $input ): array {
	if ( 'inventory' === ( $GLOBALS['withdraw_at'] ?? '' ) ) { $GLOBALS['managed_ids'] = array(); }
	return array(
		'success' => true,
		'data'    => array(
			'items' => array(
				array(
					'attachment_id'     => 88,
					'url'               => 'https://example.test/library/workflow.jpg',
					'title'             => 'AI workflow diagram',
					'alt'               => 'AI workflow recommendation diagram',
					'mime_type'         => 'image/jpeg',
					'media_fingerprint' => 'sha256:' . str_repeat( 'a', 64 ),
					'format_inspection' => array( 'width' => 1200, 'height' => 800 ),
				),
			),
		),
	);
}

function npcink_abilities_toolkit_get_registered(): array {
	return array(
		'npcink-abilities-toolkit/build-taxonomy-tag-review-set' => array(
			'execute_callback' => 'npcink_toolbox_progressive_taxonomy_suggestions',
		),
		'npcink-abilities-toolkit/get-media-inventory-health' => array(
			'execute_callback' => 'npcink_toolbox_provider_services_media_inventory',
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
		(object) array( 'ID' => 31, 'post_type' => 'attachment', 'post_status' => 'inherit', 'post_parent' => 0, 'post_password' => '', 'post_title' => 'AI workflow diagram', 'post_excerpt' => 'Recommendation workflow', 'post_content' => 'Fast recommendation pipeline' ),
	);
}

function is_post_publicly_viewable( $post ) { return true; }
function get_current_blog_id() { return 1; }
function has_post_thumbnail( $id ) { return false; }
function get_permalink( $id ) { return home_url( '/post/' . $id ); }
function home_url( $path = '' ) { return 'https://example.test' . $path; }
function rest_url( $path ) { return home_url( '/' . $path ); }
function add_query_arg( $args, $url ) { return $url; }
function wp_safe_remote_get( $url, $options ) {
	++$GLOBALS['sample_http'];
	if ( 'offline' === $GLOBALS['review_case'] ) { return new WP_Error( 'offline' ); }
	return array( 'id' => 902, 'content' => array( 'protected' => false, 'rendered' => 'Anonymous evidence' . str_repeat( '文', 50000 ) . 'SENTINEL_TAIL' ) );
}
function wp_remote_retrieve_response_code( $response ) { return 200; }
function wp_remote_retrieve_body( $response ) { return json_encode( $response ); }
class WP_Post {
	public string $post_date_gmt = 'then';
	public string $post_modified_gmt = 'now';
	public string $post_type = 'post';
	public string $post_status = 'publish';
	public string $post_password = '';
	public int $ID = 902;
	public string $post_title = 'Sparse public article';
	public string $post_excerpt = 'Bounded public excerpt';
	public string $post_content = 'Public article without links.';
}

class WP_Query {
	public array $posts;

	public function __construct( array $args ) {
		if ( isset( $GLOBALS['review_case'] ) ) {
			++$GLOBALS['review_reads'];
			if ( is_array( $args['post_type'] ) ) {
				$case = $GLOBALS['review_case'];
				$GLOBALS['wpdb']->last_error = 'error' === $case || ( 'second' === $case && 'ASC' === $args['order'] ) ? 'failed' : '';
				$this->posts = 'empty' === $case ? array() : array( 902 );
				return;
			}
			npcink_toolbox_provider_services_assert( false === $args['has_password'] && 60 === $args['posts_per_page'], 'Bounded password-free review window.' );
			$GLOBALS['wpdb']->last_error = 'error' === $GLOBALS['review_case'] ? 'failed' : '';
			$this->posts = in_array( $GLOBALS['review_case'], array( 'empty', 'error' ), true ) ? array() : array( 902 );
			return;
		}
		$this->posts = empty( $GLOBALS['npcink_toolbox_site_helper_transport'] ) ? array() : array( 902 );
	}
}

function wp_get_post_terms( int $post_id, string $taxonomy, array $args ): array|WP_Error {
	if ( $taxonomy === ( $GLOBALS['review_case'] ?? '' ) ) { return new WP_Error( 'terms_failed', 'Unavailable.' ); }
	return array();
}

function npcink_cloud_addon_execute_toolbox_site_helper_runtime( array $payload, string $trace_id, string $idempotency_key ): array {
	if ( isset( $GLOBALS['sample_http'] ) ) { $GLOBALS['sample_payload']['addon'] = $payload; }
	++$GLOBALS['review_dispatches'];
	return array( 'run_id' => 'site-helper-addon-run', 'result' => array( 'output_text' => 'Review only.' ) );
}

function current_user_can( $capability, $post_id = 0 ): bool {
	if ( isset( $GLOBALS['media_caps'] ) ) { return in_array( $capability, $GLOBALS['media_caps'], true ); }
	if ( 'manage_options' === $capability && isset( $GLOBALS['sample_http'] ) ) { return 'admin_lost' !== $GLOBALS['review_case']; }
	if ( isset( $GLOBALS['review_case'] ) && ( 'edit_posts' === $capability || 902 === $post_id ) ) { return 'denied' !== $GLOBALS['review_case']; }
	if ( 'upload_files' === $capability ) { return ! empty( $GLOBALS['can_review_alt'] ); }
	return 'edit_post' === $capability && in_array( $post_id, array( 31, 88 ), true ) && ( $GLOBALS['can_edit_fixture'] ?? true );
}

function get_post( int $post_id ) {
	if ( $post_id >= 991 && $post_id <= 994 ) {
		return (object) array( 'ID' => $post_id, 'post_type' => 992 === $post_id ? 'page' : 'post',
			'post_password' => 993 === $post_id ? '0' : '', 'post_status' => 994 === $post_id ? 'private' : 'publish' );
	}
	if ( 902 === $post_id ) {
		$post = new WP_Post();
		if ( 'private' === ( $GLOBALS['review_case'] ?? '' ) ) { $post->post_status = 'private'; }
		if ( 'password' === ( $GLOBALS['review_case'] ?? '' ) ) { $post->post_password = '0'; }
		return $post;
	}
	if ( in_array( $post_id, array( 31, 88 ), true ) ) {
		return (object) array( 'ID' => $post_id, 'post_type' => 'attachment', 'post_status' => 'inherit', 'post_parent' => 0, 'post_password' => '', 'post_title' => 'AI workflow diagram', 'post_excerpt' => 'Recommendation workflow', 'post_content' => 'Fast recommendation pipeline' );
	}
	return null;
}

function get_post_type( $post ): string {
	if ( 902 === $post ) { return 'post'; }
	return is_object( $post ) ? (string) ( $post->post_type ?? '' ) : '';
}

function wp_attachment_is_image( int $attachment_id ): bool {
	return in_array( $attachment_id, array( 31, 88 ), true );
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
	$verified = false;
	return array( 'configured' => $verified, 'verified' => $verified );
}

function has_filter( string $hook ): bool {
	return false;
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
require_once dirname( __DIR__ ) . '/includes/Settings.php';
require_once dirname( __DIR__ ) . '/tests/load-provider-client.php';
require_once dirname( __DIR__ ) . '/includes/Publish_Preflight_Service.php';
require_once dirname( __DIR__ ) . '/includes/Editor_Content_Format.php';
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
/**
 * Direct behavior coverage for the two most complex provider cluster services.
 * These tests instantiate Provider_Workflow_Plans_Service and
 * Provider_Hosted_AI_Service directly, so a method accidentally duplicated
 * into (or silently detached from) the facade is caught independently of the
 * facade-driven editor flow tests.
 */

function sanitize_file_name( string $value ): string {
	return preg_replace( '/[^A-Za-z0-9._-]/', '', $value ) ?? '';
}

function parse_blocks( string $content ): array {
	$blocks = array();
	preg_match_all( '/<!-- wp:([a-z0-9\/-]+) (\{.*?\}) -->/', $content, $matches, PREG_SET_ORDER );
	foreach ( $matches as $match ) {
		$attrs = json_decode( $match[2], true );
		$blocks[] = array( 'blockName' => $match[1], 'attrs' => is_array( $attrs ) ? $attrs : array() );
	}
	return $blocks;
}

function npcink_toolbox_provider_services_assert( bool $condition, string $message ): void {
	if ( ! $condition ) {
		fwrite( STDERR, "FAIL: {$message}\n" );
		exit( 1 );
	}
	echo "PASS: {$message}\n";
}

$workflow_plans = new Npcink_Toolbox\Provider_Workflow_Plans_Service( $settings, $client );
$hosted_ai      = new Npcink_Toolbox\Provider_Hosted_AI_Service( $settings, $client );

function npcink_toolbox_provider_services_error_status( $error ): int {
	if ( ! $error instanceof WP_Error ) {
		return -1;
	}
	$data = $error->get_error_data();
	return is_array( $data ) ? (int) ( $data['status'] ?? 0 ) : 0;
}


// Verify the default pause before exercising dormant implementation below.
$pause_before_calls = $npcink_toolbox_progressive_cloud_calls;
$paused_site_ops = $client->run_site_ops_cloud_analysis( array() );
npcink_toolbox_provider_services_assert( is_wp_error( $paused_site_ops ) && 'npcink_toolbox_feature_paused' === $paused_site_ops->get_error_code(), 'Site Ops Cloud analysis is paused before transport.' );
npcink_toolbox_provider_services_assert( $pause_before_calls === $npcink_toolbox_progressive_cloud_calls, 'Paused Cloud features perform zero provider calls.' );


$paused_audio = $client->run_audio_generation( array( 'intent' => 'article_narration' ) );
npcink_toolbox_provider_services_assert( is_wp_error( $paused_audio ) && 'npcink_toolbox_feature_paused' === $paused_audio->get_error_code(), 'Audio is paused before summary generation or transport.' );
$paused_media = $client->build_media_derivative_handoff( array() );
npcink_toolbox_provider_services_assert( is_wp_error( $paused_media ) && 'npcink_toolbox_feature_paused' === $paused_media->get_error_code(), 'Media optimization planning is paused before provider or Core handoff.' );
$retained_feature_policy = new ReflectionProperty( Npcink_Toolbox\Settings::class, 'paused_cloud_features' );
$retained_feature_policy->setAccessible( true );
$retained_feature_snapshot = $retained_feature_policy->getValue();
$retained_feature_policy->setValue( null, array() );

// A policy toggle alone cannot bring back a removed Addon transport.

foreach ( array(
	$client->run_audio_generation( array( 'text' => 'Fixture narration' ) ),
	$client->run_site_ops_cloud_analysis( array() ),
) as $retired_operation ) {
	npcink_toolbox_provider_services_assert(
		is_wp_error( $retired_operation ) && 409 === npcink_toolbox_provider_services_error_status( $retired_operation )
		&& false === $retired_operation->get_error_data()['retryable']
		&& 'This Cloud feature has been retired. Reconnecting will not restore it.' === $retired_operation->get_error_message(),
		'Retired transports remain unavailable without retry or reconnection advice even with the pause policy cleared.'
	);
}

// ---- Provider_Workflow_Plans_Service -------------------------------------

// 1. Article write plans reject missing input before any composition.
$missing = $workflow_plans->build_article_write_plan( array( 'title' => 'Only a title' ) );
npcink_toolbox_provider_services_assert( $missing instanceof WP_Error && 'npcink_toolbox_missing_article_plan_input' === $missing->get_error_code(), 'Article write plan rejects missing content with the dedicated error code.' );
npcink_toolbox_provider_services_assert( 400 === npcink_toolbox_provider_services_error_status( $missing ), 'Article write plan input rejection is a 400.' );

// 2. A valid reviewed draft produces a dry-run, Core-handoff-only plan.
$plan = $workflow_plans->build_article_write_plan( array(
	'title'            => 'AI workflow operator guide',
	'content_markdown' => "A reviewed draft body with enough operator guidance to plan a WordPress draft creation through Core governance.\n\nIt covers fixed buttons, suggestion-only posture, and governed handoffs.",
) );
npcink_toolbox_provider_services_assert( is_array( $plan ), 'A reviewed draft builds an article write plan.' );
npcink_toolbox_provider_services_assert( 'article_write_plan' === (string) ( $plan['artifact_type'] ?? '' ), 'Article write plan declares its artifact type.' );
npcink_toolbox_provider_services_assert( 'core_proposal_handoff' === (string) ( $plan['write_posture'] ?? '' ) && false === ( $plan['direct_wordpress_write'] ?? true ), 'Article write plan stays Core-handoff only with no direct write.' );
npcink_toolbox_provider_services_assert( true === ( $plan['dry_run'] ?? false ) && false === ( $plan['commit_execution'] ?? true ), 'Article write plan stays dry-run with no commit execution.' );
$create_action = $plan['write_actions'][0] ?? array();
npcink_toolbox_provider_services_assert( 'npcink-abilities-toolkit/create-draft' === (string) ( $create_action['target_ability_id'] ?? '' ), 'Article write plan targets the Toolkit create-draft ability.' );
$action_input = is_array( $create_action['input'] ?? null ) ? $create_action['input'] : array();
npcink_toolbox_provider_services_assert( true === ( $action_input['dry_run'] ?? false ) && false === ( $action_input['commit'] ?? true ), 'The create-draft action input itself stays dry-run and uncommitted.' );

// 3. Batch write plans enforce their 2-to-5 article bounds.
$too_few = $workflow_plans->build_article_batch_write_plan( array( 'articles' => array( array( 'title' => 'One', 'content_markdown' => 'Only one reviewed draft.' ) ) ) );
npcink_toolbox_provider_services_assert( $too_few instanceof WP_Error && 'npcink_toolbox_article_batch_size_invalid' === $too_few->get_error_code(), 'Article batch write plan rejects a single-article batch.' );

$batch = $workflow_plans->build_article_batch_write_plan( array( 'articles' => array(
	array( 'title' => 'First reviewed draft', 'content_markdown' => 'First reviewed draft body for a bounded batch plan.' ),
	array( 'title' => 'Second reviewed draft', 'content_markdown' => 'Second reviewed draft body for a bounded batch plan.' ),
) ) );
npcink_toolbox_provider_services_assert( is_array( $batch ), 'A two-article batch builds a batch write plan.' );
npcink_toolbox_provider_services_assert( 2 === count( $batch['write_actions'] ?? array() ), 'Batch write plan carries one write action per reviewed article.' );
npcink_toolbox_provider_services_assert( false === ( $batch['commit_execution'] ?? true ) && false === ( $batch['direct_wordpress_write'] ?? true ), 'Batch write plan stays uncommitted with no direct write.' );

$review = $workflow_plans::review_facts( 'article_workflow', $plan, array(), array( 'direct_wordpress_write' => false ) );
npcink_toolbox_provider_services_assert( $review['article_goal_brief'] === $plan['article_goal_brief'] && ! isset( $review['write_actions'] ), 'Review selects evidence without forwarding execution inputs.' );
$batch['max_actions'] = 999;
$review = $workflow_plans::review_facts( 'article_batch_workflow', $batch, array( 'max_actions' => 5 ), array( 'direct_wordpress_write' => false ) );
npcink_toolbox_provider_services_assert( 5 === $review['max_actions'] && 2 === $review['article_count'] && $batch['articles'] === $review['articles'], 'Use actual article count and host bounds, not submitted hints.' );
npcink_toolbox_provider_services_assert( null === $workflow_plans::review_facts( 'unknown', $plan, array(), array() ), 'Unknown review sections have no fallback.' );

// 4. Content metadata apply plans only target existing terms.
$metadata = $workflow_plans->build_content_metadata_apply_plan( array(
	'post_id'  => 31,
	'excerpt'  => 'Operator-reviewed excerpt.',
	'category_ids' => array( 11 ),
	'tag_ids'  => array( 21 ),
) );
npcink_toolbox_provider_services_assert( is_array( $metadata ) || $metadata instanceof WP_Error, 'Metadata apply plan builder answers without a fatal.' );
if ( is_array( $metadata ) ) {
	$ability_ids = array();
	foreach ( ( $metadata['write_actions'] ?? array() ) as $meta_action ) {
		$ability_ids[] = (string) ( $meta_action['target_ability_id'] ?? '' );
	}
	npcink_toolbox_provider_services_assert( array() === array_diff( $ability_ids, array( 'npcink-abilities-toolkit/update-post', 'npcink-abilities-toolkit/set-post-terms' ) ), 'Metadata apply plan targets only update-post and set-post-terms abilities.' );
	npcink_toolbox_provider_services_assert( false !== strpos( wp_json_encode( $metadata ), '"create_missing":false' ) || in_array( 'npcink-abilities-toolkit/set-post-terms', $ability_ids, true ), 'Metadata apply plan keeps existing-terms-only semantics on the Toolkit path.' );
}

// Direct transport must not turn search errors into a successful indexing receipt.
function npcink_cloud_addon_dispatch_site_knowledge_runtime( $payload, $ability, $contract ) {
	$GLOBALS['direct_knowledge_payload'] = $payload;
	return $GLOBALS['direct_knowledge_failure'];
}
$GLOBALS['direct_knowledge_failure'] = new WP_Error( 'concurrency', 'max active cloud runs' );
foreach ( array( 'internal_links', 'writing_context', 'related_content' ) as $intent ) {
	$response = $client->search_site_knowledge( array( 'query' => 'fixture', 'intent' => $intent ) );
	$payload = $GLOBALS['direct_knowledge_payload'];
	npcink_toolbox_provider_services_assert( $response === $GLOBALS['direct_knowledge_failure'] && false === $payload['policy']['allow_fallback'], 'Preserve direct search errors and isolate text from fallback: ' . $intent );
}
unset( $GLOBALS['direct_knowledge_payload'] );
foreach ( array( array( 'intent' => 'media_library_search' ), array( 'filters' => array( 'source_types' => array( 'media' ) ) ), array( 'filters' => array( 'source_types' => array( ' media ' ) ) ), array( 'filters' => array( 'POST_TYPES' => array( 'attachment' ) ) ) ) as $legacy ) {
	$retired = $client->search_site_knowledge( $legacy + array( 'query' => 'fixture' ) );
	npcink_toolbox_provider_services_assert( is_wp_error( $retired ) && 410 === $retired->get_error_data()['status'] && ! isset( $GLOBALS['direct_knowledge_payload'] ), 'Retired media searches never dispatch text requests.' );
}
$client->search_site_knowledge( array( 'query' => 'fixture', 'filters' => array( 'post_types' => array( 'post' ) ) ) );
npcink_toolbox_provider_services_assert( array( 'post' ) === $GLOBALS['direct_knowledge_payload']['input']['filters']['post_types'], 'Article filters still dispatch.' );
unset( $GLOBALS['direct_knowledge_failure'], $GLOBALS['direct_knowledge_payload'] );

// ---- Site Knowledge status round trip -----------------------------------

$status_bridge = new Npcink_Toolbox\Rest_Site_Knowledge_Bridges( $client );
$status_projection = new ReflectionMethod( $status_bridge, 'site_knowledge_article_index_statuses' );
$status_projection->setAccessible( true );
$status_service = new Npcink_Toolbox\Provider_Site_Knowledge_Service( $settings, $client );
foreach ( array( false, true ) as $may_edit ) {
	$GLOBALS['can_edit_fixture'] = $may_edit;
	$filtered = $status_service->normalize_site_knowledge_cloud_response(
		array( 'result' => array( 'results' => array(
			array( 'source_type' => 'post', 'post_id' => 991, 'source_id' => 991 ),
			array( 'source_type' => 'page', 'post_id' => 992 ),
			array( 'source_type' => 'post', 'post_id' => 993 ),
			array( 'source_type' => 'post', 'post_id' => 994 ),
			array( 'source_type' => 'comment', 'post_id' => 991 ),
			array( 'source_type' => 'page', 'post_id' => 991 ),
			array( 'source_type' => 'post', 'post_id' => 991, 'source_id' => 992 ),
			array( 'source_type' => 'media', 'post_id' => 31 ),
		) ) ), 'site_knowledge_results', 'site_knowledge_context', array()
	);
	npcink_toolbox_provider_services_assert( ( $may_edit ? array( 991, 992, 31 ) : array( 991, 992 ) ) === array_column( $filtered['results'], 'post_id' ), 'Knowledge results exclude comments, wrong identities, password and private posts; retain attachment permissions.' );
}
unset( $GLOBALS['can_edit_fixture'] );
foreach ( array( 80, 81, 1000, 1001 ) as $status_size ) {
	$status_ids = range( 10000, 10000 + $status_size - 1 );
	$compared_ids = array_slice( $status_ids, 0, 1000 );
	$GLOBALS['npcink_toolbox_status_coverage_fixture'] = array(
		'indexed_post_ids' => $compared_ids,
		'indexed_post_ids_requested' => count( $compared_ids ),
		'unrelated_items' => range( 1, 100 ),
	);
	$status_response = $client->get_site_knowledge_status( array( 'post_ids' => $status_ids, 'include_coverage' => true ) );
	$status_sent = end( $npcink_toolbox_progressive_site_knowledge_inputs );
	npcink_toolbox_provider_services_assert( $compared_ids === $status_sent['post_ids'] && $compared_ids === $status_response['coverage']['indexed_post_ids'], "Status round trip preserves the bounded manifest for {$status_size} input IDs." );
	npcink_toolbox_provider_services_assert( 80 === count( $status_response['coverage']['unrelated_items'] ), 'Unrelated coverage arrays retain the generic 80-item limit.' );
}

// Reuse the real REST row projection with a bounded local-row cache fixture.
$status_rows = array_map( static fn( int $id ): array => array( 'post_id' => $id, 'title' => 'Fixture article', 'url' => 'https://example.test/article/' . $id, 'modified_gmt' => '' ), $compared_ids );
$status_cache_key = 'npcink_toolbox_site_knowledge_rows_' . md5( count( $compared_ids ) . '||' . md5( implode( ',', $compared_ids ) ) );
set_transient( $status_cache_key, $status_rows, 300 );
$status_projected = $status_projection->invoke( $status_bridge, $status_response, $compared_ids );
npcink_toolbox_provider_services_assert( 1000 === count( $status_projected ) && array( 'indexed' ) === array_values( array_unique( array_column( $status_projected, 'status' ) ) ), 'All 1,000 indexed articles remain indexed beyond row 80.' );

foreach ( array( 'missing', 'non_array', 'nested', 'boolean', 'zero', 'oversized', 'mismatched', 'empty', 'subset' ) as $receipt_case ) {
	$coverage = array( 'indexed_post_ids_requested' => 1000, 'indexed_post_ids' => $compared_ids );
	if ( 'missing' === $receipt_case ) {
		unset( $coverage['indexed_post_ids'] );
	} elseif ( 'non_array' === $receipt_case ) {
		$coverage['indexed_post_ids'] = 'invalid';
	} elseif ( in_array( $receipt_case, array( 'nested', 'boolean', 'zero' ), true ) ) {
		$coverage['indexed_post_ids'][999] = 'nested' === $receipt_case ? array( 10999 ) : ( 'boolean' === $receipt_case ? true : 0 );
	} elseif ( 'oversized' === $receipt_case ) {
		$coverage['indexed_post_ids'][] = 99999;
	} elseif ( 'mismatched' === $receipt_case ) {
		$coverage['indexed_post_ids_requested'] = 80;
	} elseif ( 'empty' === $receipt_case ) {
		$coverage['indexed_post_ids'] = array();
	} elseif ( 'subset' === $receipt_case ) {
		$coverage['indexed_post_ids'] = array_slice( $compared_ids, 500 );
	}
	$GLOBALS['npcink_toolbox_status_coverage_fixture'] = $coverage;
	$status_response = $client->get_site_knowledge_status( array( 'post_ids' => $compared_ids ) );
	$projected = $status_projection->invoke( $status_bridge, $status_response, $compared_ids );
	if ( in_array( $receipt_case, array( 'empty', 'subset' ), true ) ) {
		$expected_indexed = 'subset' === $receipt_case ? 500 : 0;
		npcink_toolbox_provider_services_assert( 1000 === count( $projected ) && $expected_indexed === count( array_filter( $projected, static fn( array $row ): bool => 'indexed' === $row['status'] ) ), "Complete {$receipt_case} Cloud evidence distinguishes indexed from not indexed." );
	} else {
		npcink_toolbox_provider_services_assert( array() === $projected, "The {$receipt_case} receipt suppresses article verdicts." );
	}
}
unset( $GLOBALS['npcink_toolbox_status_coverage_fixture'] );
$client->get_site_knowledge_status( array( 'post_ids' => array( 5, '5', 0, 9 ), 'media_attachment_ids' => range( 1, 21 ) ) );
$status_sent = end( $npcink_toolbox_progressive_site_knowledge_inputs );
npcink_toolbox_provider_services_assert( array( 5, 9 ) === $status_sent['post_ids'] && range( 1, 20 ) === $status_sent['media_attachment_ids'], 'The public status producer normalizes IDs and retains the 20-media-ID cap.' );

foreach ( array( array( 'npcink-cloud/site-knowledge-search', 'site_knowledge_status.v1' ), array( 'npcink-cloud/site-knowledge-status', 'site_knowledge_search.v1' ) ) as $wrong_contract ) {
	$bounded = $status_service->sanitize_runtime_input( array( 'post_ids' => range( 1, 1000 ), 'nested' => array( 'post_ids' => range( 1, 1000 ) ) ), $wrong_contract[0], $wrong_contract[1] );
	npcink_toolbox_provider_services_assert( 80 === count( $bounded['post_ids'] ) && 80 === count( $bounded['nested']['post_ids'] ), 'Both exact ability and status contract are required to widen the manifest bound.' );
	$normalized = $status_service->normalize_site_knowledge_cloud_response( array( 'coverage' => array( 'indexed_post_ids' => range( 1, 1000 ) ) ), 'site_knowledge_results', 'site_knowledge_context', array( 'ability_name' => $wrong_contract[0], 'contract_version' => $wrong_contract[1] ) );
	npcink_toolbox_provider_services_assert( 80 === count( $normalized['coverage']['indexed_post_ids'] ), 'Other response contracts retain generic bounds.' );
}
$bounded = $status_service->sanitize_runtime_input( array( 'post_ids' => array( 5, '5', 0, 9 ), 'media_attachment_ids' => range( 1, 20 ), 'nested' => array( 'post_ids' => range( 1, 1000 ) ) ), 'npcink-cloud/site-knowledge-status', 'site_knowledge_status.v1' );
npcink_toolbox_provider_services_assert( array( 5, 9 ) === $bounded['post_ids'] && 20 === count( $bounded['media_attachment_ids'] ) && 80 === count( $bounded['nested']['post_ids'] ), 'Status preserves ID normalization and media bounds without widening nested fields.' );

// ---- Provider_Hosted_AI_Service ------------------------------------------

// 5. Hosted AI content support rejects unknown intents before runtime calls.
$bad_intent = $hosted_ai->run_hosted_ai_content_support( array( 'intent' => 'not_a_hosted_intent' ) );
npcink_toolbox_provider_services_assert( $bad_intent instanceof WP_Error && 'npcink_toolbox_invalid_hosted_ai_intent' === $bad_intent->get_error_code(), 'Hosted AI content support rejects unknown intents.' );

$GLOBALS['review_dispatches'] = 0;
$missing = $client->run_hosted_ai_site_helper( array( 'intent' => 'taxonomy_tag_suggestions' ) );
npcink_toolbox_provider_services_assert( is_wp_error( $missing ) && 'npcink_toolbox_review_reader_unavailable' === $missing->get_error_code() && 0 === $GLOBALS['review_dispatches'], 'Absent reader stops delivery.' );
$snapshot_input = array( 'intent' => 'content_snapshot_suggestions' );
$missing = $client->run_hosted_ai_site_helper( $snapshot_input );
npcink_toolbox_provider_services_assert( is_wp_error( $missing ) && 'npcink_toolbox_review_reader_unavailable' === $missing->get_error_code() && ! $GLOBALS['review_dispatches'], 'No raw fallback without sample reader.' );
if ( getenv( 'NPCINK_TEST_TOOLKIT_ROOT' ) ) {
	$definitions = getenv( 'NPCINK_TEST_TOOLKIT_ROOT' ) . '/includes/Packages/Read_Definitions/';
	require $definitions . 'Smart_Ask_Projection.php';
	require $definitions . 'Public_Article_Search.php';
	if ( is_file( $definitions . 'Public_Content_Sample.php' ) ) { require $definitions . 'Public_Static_Text.php'; require $definitions . 'Public_Content_Sample.php'; }
} else {
	class ReviewReaderFixture {
		public static function recent_ids( $limit ) { return array( 902 ); }
		public static function visible_posts( $ids ) { return array( 902 ) === $ids; }
	}
	class_alias( ReviewReaderFixture::class, 'Npcink_Abilities_Toolkit\Packages\Read_Definitions\Public_Article_Search' );
	class_alias( ReviewReaderFixture::class, 'Npcink_Abilities_Toolkit\Packages\Read_Definitions\Smart_Ask_Projection' );
}
$GLOBALS['wpdb'] = (object) array( 'last_error' => '' );
$GLOBALS['review_reads'] = 0;
// Both successful transport paths must retain the locally built review sets.
set_error_handler( static function ( int $severity, string $message, string $file, int $line ): bool {
	throw new ErrorException( $message, 0, $severity, $file, $line );
} );
try {
	foreach ( array( 'filter', 'addon' ) as $transport ) {
		$GLOBALS['npcink_toolbox_site_helper_transport'] = $transport;
		foreach ( array( 'taxonomy_tag_suggestions' => 'taxonomy_tag_review_set', 'internal_link_suggestions' => 'internal_link_review_set' ) as $intent => $field ) {
			$before = $GLOBALS['review_dispatches'];
			if ( 'taxonomy_tag_suggestions' === $intent ) {
				foreach ( array( 'category', 'post_tag' ) as $case ) {
					$GLOBALS['review_case'] = $case;
					$out = $client->run_hosted_ai_site_helper( array( 'intent' => $intent ) );
					npcink_toolbox_provider_services_assert( $before === $GLOBALS['review_dispatches'] && is_wp_error( $out ) && 'terms_failed' === $out->get_error_code(), "{$case} errors stop {$transport}." );
				}
			}
			if ( getenv( 'NPCINK_TEST_TOOLKIT_ROOT' ) ) {
				foreach ( array( 'error', 'empty', 'password', 'denied', 'revoke' ) as $case ) {
					$GLOBALS['review_case'] = $case;
					$out = $client->run_hosted_ai_site_helper( array( 'intent' => $intent ) );
					if ( 'empty' === $case ) {
						$review = $out[ $field ];
						npcink_toolbox_provider_services_assert( 'not_requested' === $review['cloud_status'] && false === $review['retryable'] && '' === $review['retry_guidance'] && 'No eligible posts in this sample. No request was sent.' === $review['operator_next_action'] && ! $review['direct_wordpress_write'], 'Empty sample is not a Cloud failure.' );
					}
					npcink_toolbox_provider_services_assert( $before === $GLOBALS['review_dispatches'] && ( 'empty' === $case ? 'not_requested' === $out['cloud_status'] : is_wp_error( $out ) ), "{$case} stops before {$transport} for {$intent}." );
				}
			}
			$GLOBALS['review_case'] = 'ok';
			$before_reads = $GLOBALS['review_reads'];
			$response = $client->run_hosted_ai_site_helper( array( 'intent' => $intent ) );
			npcink_toolbox_provider_services_assert( $before + 1 === $GLOBALS['review_dispatches'] && ( ! getenv( 'NPCINK_TEST_TOOLKIT_ROOT' ) || $before_reads + 1 === $GLOBALS['review_reads'] ), 'One sample and one delivery.' );
			$review = $response[ $field ] ?? array();
			npcink_toolbox_provider_services_assert( $field . '.v1' === ( $review['contract_version'] ?? '' ), "The {$transport} path preserves the {$field} contract." );
			npcink_toolbox_provider_services_assert( 1 === ( $review['eligibility_summary']['sampled_post_count'] ?? 0 ) && 902 === ( $review['blocked_items'][0]['post_id'] ?? 0 ), "The {$transport} path retains the bounded sample in {$field}." );
			npcink_toolbox_provider_services_assert( array() === ( $review['selected_items'] ?? null ) && false === ( $review['direct_wordpress_write'] ?? true ), 'No unsupported suggestions or WordPress writes are fabricated.' );
			$other = 'taxonomy_tag_review_set' === $field ? 'internal_link_review_set' : 'taxonomy_tag_review_set';
			npcink_toolbox_provider_services_assert( array() === $response[ $other ], 'The unrelated review set stays empty.' );
		}
	}
} finally {
	unset( $GLOBALS['npcink_toolbox_site_helper_transport'], $GLOBALS['review_case'] );
	restore_error_handler();
}

// 6. Site-helper quality contracts expose a fail-closed review contract.
if ( class_exists( 'Npcink_Abilities_Toolkit\Packages\Read_Definitions\Public_Content_Sample' ) ) {
	$GLOBALS['wpdb'] = new class {
		public $posts = 'wp_posts', $last_error = '', $checks = 0;
		public function prepare( $sql, ...$ids ) { return $sql; }
		public function get_results( $sql ) {
			++$this->checks;
			if ( 'db' === $GLOBALS['review_case'] ) { $this->last_error = 'failed'; return array(); }
			return 'stale' === $GLOBALS['review_case'] ? array() : array( get_post( 902 ) );
		}
	};
	$send_sample = static function () use ( $controller, $snapshot_input ) {
		$GLOBALS['sample_payload'] = array();
		$response = $controller->hosted_ai_site_helper( new WP_REST_Request( $snapshot_input, '/npcink-toolbox/v1/ai/site-helpers' ) );
		return is_wp_error( $response ) ? $response : $response->get_data();
	};
	foreach ( array( 'filter', 'addon' ) as $transport ) {
		$GLOBALS['npcink_toolbox_site_helper_transport'] = $transport;
		$cases = array( 'scope' => 'knowledge_denied', 'empty' => '', 'error' => 'knowledge_unavailable', 'second' => 'knowledge_unavailable', 'offline' => 'knowledge_unavailable', 'db' => 'knowledge_unavailable', 'password' => 'knowledge_denied', 'private' => 'knowledge_denied', 'terms' => 'terms_failed', 'revoke' => 'knowledge_denied', 'stale' => 'knowledge_denied' );
		if ( 'addon' === $transport ) { $cases['between'] = $cases['host_between'] = 'knowledge_denied'; }
		foreach ( $cases as $case => $code ) {
			$GLOBALS['review_case'] = $case;
			$GLOBALS['sample_http'] = $GLOBALS['review_reads'] = $GLOBALS['review_dispatches'] = 0;
			$out = $send_sample();
			$expected = $code ? is_wp_error( $out ) && $code === $out->get_error_code() : 'not_requested' === $out['cloud_status'];
			npcink_toolbox_provider_services_assert( $expected && ( str_ends_with( $case, 'between' ) ? array( 'filter' ) : array() ) === array_keys( $GLOBALS['sample_payload'] ) && 0 === $GLOBALS['review_dispatches'] && $GLOBALS['review_reads'] <= 2 && $GLOBALS['sample_http'] <= 1, "Sample {$transport} {$case}: no dispatch." );
		}
		$GLOBALS['review_case'] = 'ok';
		$GLOBALS['sample_http'] = $GLOBALS['review_reads'] = $GLOBALS['wpdb']->checks = 0;
		$out = $send_sample();
		$received = $GLOBALS['sample_payload'][ $transport ];
		$payload = $received['input']['messages'][1]['content'];
		$snapshot = json_decode( $payload, true )['source']['site_snapshot'];
		$groups = array( 'recently_updated', 'older_content', 'missing_featured_image' );
		$row = $snapshot['content_samples'][0];
		npcink_toolbox_provider_services_assert( array( 902 ) === array_column( $snapshot['content_samples'], 'post_id' ) && $groups === $row['sample_groups'] && mb_strlen( $row['excerpt'], 'UTF-8' ) === 320 && mb_strlen( $row['content_excerpt'], 'UTF-8' ) === 540 && ! str_contains( $payload, 'SENTINEL_TAIL' ), "Sample {$transport}: bounded anonymous excerpts and exact groups." );
		foreach ( array( 'recent_content', 'older_content', 'missing_featured_image_content' ) as $key ) {
			npcink_toolbox_provider_services_assert( array( $row ) === $snapshot[ $key ], "Sample {$transport}: exact {$key} membership." );
		}
		npcink_toolbox_provider_services_assert( ! is_wp_error( $out ) && 1 === $GLOBALS['review_dispatches'] && 2 === $GLOBALS['review_reads'] && 1 === $GLOBALS['sample_http'] && ( 'filter' === $transport ? 1 : 2 ) === $GLOBALS['wpdb']->checks && str_contains( $payload, 'Anonymous evidence' ) && ! str_contains( $payload, 'Public article without links' ) && ! str_contains( $payload, 'Bounded public excerpt' ), "Sample {$transport}: three groups, one anonymous read and one dispatch." );
	}
	unset( $GLOBALS['sample_http'], $GLOBALS['review_case'], $GLOBALS['npcink_toolbox_site_helper_transport'] );
}

$quality = $hosted_ai->hosted_ai_site_helper_quality_contract( 'content_snapshot_suggestions' );
npcink_toolbox_provider_services_assert( is_array( $quality ) && array() !== $quality, 'The content snapshot site-helper quality contract is present.' );
$quality_json = wp_json_encode( $quality );
npcink_toolbox_provider_services_assert( false === strpos( $quality_json, 'wp_insert_post' ) && false === strpos( $quality_json, 'update_post_meta' ), 'The quality contract never names WordPress write functions.' );

// 8. Use the real Addon reader when available, only the transport is simulated.
function wp_get_environment_type() { return 'production'; }
class Npcink_Cloud_Native_Media_Transport {
	public static function managed() { return true; }
	public static function managed_list_ids( $ids, &$failed ) {
		$failed = ! empty( $GLOBALS['managed_check_failed'] );
		return $GLOBALS['managed_ids'] ?? $ids;
	}
	public static function available() { return true; }
	public static function search( $query ) {
		$GLOBALS['media_queries'][] = $query;
		return $GLOBALS['media_ids'];
	}
}
$media_caps = array( 'manage_options', 'upload_files', 'read_post', 'edit_post' );
$media_queries = array();
$media_options = array( 'provider' => 'site_media' );
$media_ids = array( 88 );
$missing = $client->image_candidates( 'snow', $media_options );
npcink_toolbox_provider_services_assert( is_wp_error( $missing ) && 503 === $missing->get_error_data()['status'] && ! $media_queries, 'An absent or old Addon cannot fall through to stock or generic search.' );
if ( getenv( 'NPCINK_TEST_ADDON_ROOT' ) ) {
	require getenv( 'NPCINK_TEST_ADDON_ROOT' ) . '/includes/Native_Media_Search.php';
	$unsafe = $client->image_candidates( 'bearer abcdefghijklmnop', $media_options );
	npcink_toolbox_provider_services_assert( is_wp_error( $unsafe ) && 422 === $unsafe->get_error_data()['status'] && ! $media_queries, 'Addon blocks sensitive text before transport.' );
} else {
	class FixtureMediaReader {
		public function description_ids( $query ) { return Npcink_Cloud_Native_Media_Transport::search( $query ); }
		public function can_return( $ids ) { return current_user_can( 'edit_post', 88 ); }
	}
	class_alias( FixtureMediaReader::class, 'Npcink_Cloud_Addon\Search\Native_Media_Search' );
}
$before_status = count( $npcink_toolbox_progressive_site_knowledge_inputs );
$media_ids = array();
$empty = $client->image_candidates( 'empty', $media_options );
$media_ids = new WP_Error( 'media_search_unavailable' );
$failed = $client->image_candidates( 'down', $media_options );
npcink_toolbox_provider_services_assert( array() === $empty['images'] && is_wp_error( $failed ) && array( 'empty', 'down' ) === $media_queries && $before_status === count( $npcink_toolbox_progressive_site_knowledge_inputs ), 'No match and failure are distinct; neither loads evidence or retries.' );
$media_ids = array( 88 );
// 8. Site-media search keeps a sanitized string status even when the
//    evidence status call answers with a full response payload or fails.
$GLOBALS['npcink_toolbox_site_knowledge_status_mode'] = 'ready';
$media_queries = array();
$site_media = $client->image_candidates( 'AI workflow diagram', array( 'provider' => 'site_media', 'per_page' => 5 ) );
npcink_toolbox_provider_services_assert( is_array( $site_media ), 'Site-media search returns a candidate response.' );
npcink_toolbox_provider_services_assert( 'ready' === (string) ( $site_media['status'] ?? '' ), 'Site-media search reports the sanitized Cloud readiness string, not the raw status payload (regression: shadowed status).' );
npcink_toolbox_provider_services_assert( ! empty( $site_media['images'] ) && 88 === absint( $site_media['images'][0]['attachment_id'] ?? 0 ), 'Site-media search surfaces the inventoried attachment as an image candidate.' );

$GLOBALS['npcink_toolbox_site_knowledge_status_mode'] = 'error';
$site_media_error = $client->image_candidates( 'AI workflow diagram', array( 'provider' => 'site_media', 'per_page' => 5 ) );
npcink_toolbox_provider_services_assert( is_array( $site_media_error ), 'Site-media search survives a failing evidence status call without a fatal (regression: WP_Error status).' );
npcink_toolbox_provider_services_assert( 'ready' === (string) ( $site_media_error['status'] ?? '' ), 'Site-media search keeps its Cloud search status when the evidence status call fails.' );

npcink_toolbox_provider_services_assert( array( 'AI workflow diagram', 'AI workflow diagram' ) === $media_queries && count( $npcink_toolbox_progressive_site_knowledge_inputs ) === $before_status + 2 && array( 88 ) === end( $npcink_toolbox_progressive_site_knowledge_inputs )['media_attachment_ids'], 'One search and one bounded evidence read per hit.' );
$GLOBALS['npcink_toolbox_site_knowledge_status_mode'] = 'ready';
$GLOBALS['revoke_during_evidence'] = true;
$revoked = $client->image_candidates( 'changed access', $media_options );
unset( $GLOBALS['revoke_during_evidence'] );
npcink_toolbox_provider_services_assert( is_wp_error( $revoked ) && 503 === $revoked->get_error_data()['status'] && 3 === count( $media_queries ), 'Revocation during evidence lookup suppresses results without a retry.' );
$media_caps[] = 'edit_post';
// REST image-source errors retain their status and safe diagnostics.
$GLOBALS['npcink_toolbox_pause_options']['npcink_toolbox_settings'] = array( 'enable_image_source' => false );
$disabled_site = $client->image_candidates( 'disabled', $media_options );
npcink_toolbox_provider_services_assert( is_wp_error( $disabled_site ) && 403 === $disabled_site->get_error_data()['status'] && 3 === count( $media_queries ), 'Direct invocation respects the image source switch.' );
$disabled_images = $controller->image_candidates( new WP_REST_Request( array( 'query' => 'diagram' ) ) );
npcink_toolbox_provider_services_assert( $disabled_images instanceof WP_Error && 'npcink_toolbox_disabled' === $disabled_images->get_error_code() && 403 === $disabled_images->get_error_data()['status'], 'Disabled image search returns a 403 error.' );
unset( $GLOBALS['npcink_toolbox_pause_options']['npcink_toolbox_settings'] );
$missing_query = $controller->image_candidates( new WP_REST_Request() );
npcink_toolbox_provider_services_assert( $missing_query instanceof WP_Error && 'npcink_toolbox_missing_query' === $missing_query->get_error_code() && 400 === $missing_query->get_error_data()['status'], 'A missing image query returns a 400 error.' );
$GLOBALS['npcink_toolbox_image_source_error'] = new WP_Error( 'fixture_image_source_unavailable', 'Temporarily unavailable.', array( 'status' => 503, 'request_id' => 'fixture-safe-id', 'raw_payload' => array( 'private' => 'omit this diagnostic' ) ) );
$provider_error = $controller->image_candidates( new WP_REST_Request( array( 'query' => 'diagram', 'refresh_variant' => 'failure' ) ) );
npcink_toolbox_provider_services_assert( $provider_error instanceof WP_Error && 'fixture_image_source_unavailable' === $provider_error->get_error_code() && array( 'status' => 503, 'request_id' => 'fixture-safe-id' ) === $provider_error->get_error_data(), 'Provider failures stay errors and retain only safe diagnostics.' );
unset( $GLOBALS['npcink_toolbox_image_source_error'] );
$GLOBALS['stock_requests'] = array();
foreach ( array( 'pexels', 'unsplash', 'pixabay', 'pexels' ) as $stock_provider ) {
	$stock = $controller->image_candidates( new WP_REST_Request( array( 'query' => 'same scene', 'provider' => $stock_provider, 'latency_mode' => 'fast_first' ) ) );
	npcink_toolbox_provider_services_assert( $stock_provider === $stock->get_data()['resolved_provider'], 'Same-query image caches do not cross providers.' );
}
npcink_toolbox_provider_services_assert( array( 'pexels', 'unsplash', 'pixabay' ) === $GLOBALS['stock_requests'], 'Only an identical source and query can reuse the REST cache.' );
unset( $GLOBALS['stock_requests'] );
$successful_images = $controller->image_candidates( new WP_REST_Request( array( 'query' => 'AI workflow diagram', 'provider' => 'site_media' ) ) );
npcink_toolbox_provider_services_assert( $successful_images instanceof WP_REST_Response && ! empty( $successful_images->get_data()['images'] ), 'Successful image search returns a REST response with candidates.' );

if ( getenv( 'NPCINK_TEST_ADDON_ROOT' ) ) {
	foreach ( array( 'inventory', 'evidence', 'failure' ) as $withdraw_at ) {
		$managed_check_failed = 'failure' === $withdraw_at;
		$before = count( $media_queries );
		$reads = count( $npcink_toolbox_progressive_site_knowledge_inputs );
		$revoked = $client->image_candidates( 'managed visibility', $media_options );
		npcink_toolbox_provider_services_assert( is_wp_error( $revoked ) && 503 === $revoked->get_error_data()['status'] && $before + 1 === count( $media_queries ) && $reads + ( 'evidence' === $withdraw_at ? 1 : 0 ) === count( $npcink_toolbox_progressive_site_knowledge_inputs ), 'Managed recheck blocks delivery without retry: ' . $withdraw_at );
		unset( $managed_ids, $managed_check_failed );
	}
	unset( $withdraw_at );
}
$before = count( $media_queries );
$request = new WP_REST_Request( array( 'query' => 'AI workflow diagram', 'provider' => 'site_media' ) );
$controller->image_candidates( $request );
npcink_toolbox_provider_services_assert( count( $media_queries ) === $before + 1, 'Repeat site query cannot consume a cached authorization.' );
foreach ( array( array( 'edit_posts', 'upload_files' ), array( 'manage_options' ) ) as $media_caps ) {
	$denied = $controller->image_candidates( $request );
	npcink_toolbox_provider_services_assert( is_wp_error( $denied ) && 403 === $denied->get_error_data()['status'] && count( $media_queries ) === $before + 1, 'No cached IDs or dispatch after administrator or upload revocation.' );
}
unset( $GLOBALS['media_caps'] );
echo "Provider services behavior checks passed.\n";

// Pause rejects specialist work before any paid call, while preserving stored settings.
$pause_settings = new Npcink_Toolbox\Settings();
$GLOBALS['npcink_toolbox_pause_options']['npcink_toolbox_content_context'] = array(
	'seo_rules'               => 'old search rules',
	'aeo_rules'               => 'old answer rules',
	'geo_rules'               => 'old entity rules',
	'allow_faq_generation'    => true,
	'allow_aeo_summary'       => true,
	'allow_geo_summary'       => true,
	'proposal_allowed_fields' => array( 'seo_title', 'seo_description', 'geo_summary', 'excerpt', 'slug' ),
);
$pause_saved = $pause_settings->sanitize_content_context( array( 'site_positioning' => 'New positioning' ) );
npcink_toolbox_progressive_assert( 'old search rules' === $pause_saved['seo_rules'] && true === $pause_saved['allow_geo_summary'], 'Hidden specialist rules and flags survive a normal profile save.' );
npcink_toolbox_progressive_assert( $pause_saved['proposal_allowed_fields'] === $GLOBALS['npcink_toolbox_pause_options']['npcink_toolbox_content_context']['proposal_allowed_fields'], 'The saved specialist field selection is preserved exactly.' );
$pause_projection = $pause_settings->get_content_context_for_ability();
npcink_toolbox_progressive_assert( '' === $pause_projection['rules']['seo'] && false === $pause_projection['rules']['allow_geo_summary'] && array( 'excerpt', 'slug' ) === $pause_projection['proposal_allowed_fields'], 'Runtime context masks specialist preferences without mutating stored data.' );
$pause_client = new Npcink_Toolbox\Provider_Client( $pause_settings );
$pause_calls  = $npcink_toolbox_progressive_cloud_calls;
$pause_result = $pause_client->build_content_discoverability_brief( array( 'topic' => 'SEO pause' ) );
npcink_toolbox_progressive_assert( is_wp_error( $pause_result ) && 'npcink_toolbox_feature_paused' === $pause_result->get_error_code() && $pause_calls === $npcink_toolbox_progressive_cloud_calls, 'Specialist brief is rejected before Cloud search or Provider work.' );

$pause_plan = $pause_client->build_content_metadata_apply_plan(
	array(
		'post_id'   => 1,
		'seo_title' => 'Old candidate',
	)
);
npcink_toolbox_progressive_assert( is_wp_error( $pause_plan ) && 'npcink_toolbox_feature_paused' === $pause_plan->get_error_code(), 'A stale structured SEO candidate cannot pass through the generic metadata planner.' );
if ( ! function_exists( 'remove_accents' ) ) {
	function remove_accents( $text ): string {
		return (string) $text; }
}
$pause_pack = $pause_client->build_ai_article_writing_pack(
	array(
		'title'                   => 'General writing',
		'topic'                   => 'General writing',
		'include_external_search' => false,
	)
);
npcink_toolbox_progressive_assert( is_array( $pause_pack ) && ! isset( $pause_pack['discoverability_brief']['seo'] ) && ! in_array( 'geo_summary', array_column( $pause_pack['suggested_article_structure'], 'section' ), true ), 'General writing preparation remains available without specialist brief sections or GEO instructions.' );

require_once dirname( __DIR__ ) . '/includes/Site_Content_Answer.php';
require_once dirname( __DIR__ ) . '/includes/Abilities.php';
function wp_register_ability( $id, $definition ) {
	$GLOBALS['pause_native_abilities'][]            = $id;
	$GLOBALS['toolbox_native_definitions'][ $id ] = $definition;
}
function npcink_abilities_toolkit_register_readonly( $id, $definition ) {
	$GLOBALS['pause_helper_abilities'][]            = $id;
	$GLOBALS['toolbox_helper_definitions'][ $id ] = $definition;
}
$pause_abilities = new Npcink_Toolbox\Abilities( $pause_settings, $pause_client );
$pause_abilities->register_native_abilities();
$pause_abilities->register_with_npcink_abilities_toolkit();
foreach ( array( 'pause_native_abilities', 'pause_helper_abilities' ) as $registration_lane ) {
	npcink_toolbox_progressive_assert( in_array( 'npcink-toolbox/get-content-discoverability-context', $GLOBALS[ $registration_lane ], true ), 'Generic context remains available in ' . $registration_lane . '.' );
	foreach ( array( 'build-content-discoverability-brief', 'validate-content-discoverability-context', 'build-ai-article-writing-pack', 'request-site-knowledge-sync', 'generate-image' ) as $slug ) {
		npcink_toolbox_progressive_assert( ! in_array( 'npcink-toolbox/' . $slug, $GLOBALS[ $registration_lane ], true ), $slug . ' is not registered in ' . $registration_lane . '.' );
	}
}

$general_catalog = array_keys( array_filter( $GLOBALS['toolbox_helper_definitions'], static fn( $definition ) => $definition['project_to_npcink_catalog'] ) );
sort( $general_catalog );
npcink_toolbox_progressive_assert( array( 'npcink-toolbox/answer-site-content', 'npcink-toolbox/cloud-web-search', 'npcink-toolbox/get-content-discoverability-context', 'npcink-toolbox/search-image-source' ) === $general_catalog, 'The general catalog omits plan builders, specialist reads, and operator actions.' );

foreach ( array(
	'build-article-batch-write-plan'       => array( 'articles', 'array', 2 ),
	'build-article-media-batch-write-plan' => array( 'articles', 'array', 1 ),
	'build-site-knowledge-review-plan'    => array( 'proposal_input', 'object', null ),
) as $slug => list( $field, $type, $minimum ) ) {
	$id           = 'npcink-toolbox/' . $slug;
	$native       = $GLOBALS['toolbox_native_definitions'][ $id ];
	$helper       = $GLOBALS['toolbox_helper_definitions'][ $id ];
	$field_schema = $native['input_schema']['properties'][ $field ];
	npcink_toolbox_progressive_assert( $native['input_schema'] === $helper['input_schema'] && true === $native['meta']['show_in_rest'] && true === $helper['meta']['show_in_rest'], $slug . ' remains addressable over Abilities REST with the same schema through both registration paths.' );
	npcink_toolbox_progressive_assert( $type === $field_schema['type'] && in_array( $field, $native['input_schema']['required'], true ), $slug . ' declares its required structured input.' );
	if ( 'array' === $type ) {
		npcink_toolbox_progressive_assert( 'object' === $field_schema['items']['type'] && $minimum === $field_schema['minItems'] && 5 === $field_schema['maxItems'], $slug . ' declares bounded object items.' );
	}
}

$GLOBALS['search_dispatches'] = array();
foreach ( array( 'zhida_simple', 'zhida_deep', 'zhida_deepsearch', 'zhihu_global_search', 'zhihu_unknown' ) as $retired ) {
	foreach ( array( 'managed_source', 'intent', 'source_type' ) as $field ) {
		$denied = $controller->web_search_test( new WP_REST_Request( array( 'query' => 'test', $field => $retired ) ) );
		npcink_toolbox_progressive_assert( is_wp_error( $denied ) && 'npcink_toolbox_invalid_web_search_source' === $denied->get_error_code(), 'Reject retired search selector: ' . $field . '/' . $retired );
	}
}
$denied = $pause_abilities->cloud_web_search( array( 'query' => 'test', 'intent' => 'zhihu_research', 'managed_source' => 'zhihu_hot_topics' ) );
npcink_toolbox_progressive_assert( is_wp_error( $denied ) && ! $GLOBALS['search_dispatches'], 'Conflicting or removed search selectors never fall through to general search.' );
$pause_abilities->cloud_web_search( array( 'query' => 'test', 'managed_source' => 'zhihu_research' ) );
$controller->web_search_test( new WP_REST_Request( array( 'query' => 'test', 'intent' => 'zhihu_hot_topics' ) ) );
$client->test_cloud_web_search( array( 'query' => 'test' ) );
foreach ( array( 'zhihu_search', 'zhihu_hot_list', '' ) as $index => $type ) {
	$dispatch = $GLOBALS['search_dispatches'][ $index ];
	npcink_toolbox_progressive_assert( $type === ( $dispatch['input']['source_type'] ?? '' ) && ( $type ? 'zhihu' : '' ) === ( $dispatch['input']['provider'] ?? '' ) && false === $dispatch['policy']['allow_fallback'] && 0 === $dispatch['retry_max'], 'One search lane, no retry or fallback: ' . $type );
}
unset( $GLOBALS['search_dispatches'] );

$search_ability = $pause_abilities->search_image_source( array( 'query' => 'diagram', 'provider' => 'ai_generated' ) );
npcink_toolbox_progressive_assert( is_wp_error( $search_ability ) && 'npcink_toolbox_image_generation_not_a_source' === $search_ability->get_error_code(), 'The search ability refuses the retired generation provider.' );
$search_rest = $controller->image_candidates( new WP_REST_Request( array( 'query' => 'diagram', 'provider' => 'ai_generated' ) ) );
npcink_toolbox_progressive_assert( is_wp_error( $search_rest ) && 'npcink_toolbox_image_generation_not_a_source' === $search_rest->get_error_code(), 'The image-source REST route refuses the retired generation provider.' );
$GLOBALS['npcink_toolbox_image_source_error'] = new WP_Error( 'fixture_source_dispatch', 'Image-source provider was called.', array( 'status' => 503 ) );
$search_stock = $controller->image_candidates( new WP_REST_Request( array( 'query' => 'diagram', 'provider' => 'unsplash', 'include_ai_generated' => true, 'generated_image_url' => 'https://example.test/generated.png' ) ) );
npcink_toolbox_progressive_assert( is_wp_error( $search_stock ) && 'fixture_source_dispatch' === $search_stock->get_error_code(), 'Retired generation fields cannot reroute provider search into generation.' );
unset( $GLOBALS['npcink_toolbox_image_source_error'] );

npcink_toolbox_progressive_assert( ! isset( $pause_pack['handoff']['brief_ability_id'] ) && false === strpos( implode( ' ', $pause_pack['handoff']['next_steps'] ), 'SEO/AEO/GEO' ), 'Retained writing packs do not send clients to a paused specialist ability or next step.' );
npcink_toolbox_progressive_assert( ! array_key_exists( 'pack_ability_id', $pause_pack['handoff'] ) && ! array_key_exists( 'validation_ability_id', $pause_pack['discoverability_brief']['handoff'] ) && 'npcink-toolbox/build-article-write-plan' === $pause_pack['handoff']['write_plan_ability_id'], 'Retained artifacts do not advertise either unregistered entrypoint and preserve the governed write-plan handoff.' );
foreach ( array( 'discoverability', 'publish_preflight' ) as $diagnostic_scenario ) {
    $diagnostic = $pause_client->diagnose_automatic_web_search( array( 'topic' => 'Generic source research', 'scenario' => $diagnostic_scenario ) );
    npcink_toolbox_progressive_assert( is_array( $diagnostic ) && 'web_search_diagnostics' === ( $diagnostic['artifact_type'] ?? '' ), 'Generic web-search diagnostics remain callable during the specialist pause: ' . $diagnostic_scenario );
}
$pause_surface = new Npcink_Toolbox\Rest_Surface_Bridges( $pause_settings, $pause_client );
$pause_projection_method = new ReflectionMethod( $pause_surface, 'content_operations_projection' );
$pause_projection_method->setAccessible( true );
$pause_projection = $pause_projection_method->invoke( $pause_surface, true );
npcink_toolbox_progressive_assert( ! in_array( 'discoverability', $pause_projection['surfaces']['editor_content_support']['intents'], true ) && 'paused' === $pause_projection['gap_contracts']['seo_metadata_suggestion.v1']['state'] && false === $pause_projection['gap_contracts']['seo_metadata_suggestion.v1']['available'] && ! isset( $pause_projection['gap_contracts']['seo_metadata_suggestion.v1']['target_ability_id'] ), 'Ready Cloud status does not advertise paused specialist intents or SEO write handoffs.' );

$retained_feature_policy->setValue( null, $retained_feature_snapshot );

$GLOBALS['pause_native_abilities'] = array();
$paused_media_abilities = new Npcink_Toolbox\Abilities( $pause_settings, $pause_client );
$paused_media_abilities->register_native_abilities();
npcink_toolbox_progressive_assert( ! in_array( 'npcink-toolbox/build-media-derivative-handoff', $GLOBALS['pause_native_abilities'], true ) && in_array( 'npcink-toolbox/get-site-knowledge-status', $GLOBALS['pause_native_abilities'], true ), 'Paused media planning is undiscoverable while Site Knowledge remains discoverable.' );
$default_projection = $pause_projection_method->invoke( $pause_surface, true );


npcink_toolbox_progressive_assert( ! isset( $default_projection['surfaces']['nightly_inspection'] ), 'No inspection surface even with a ready connection.' );
$legacy = array( 'nightly_inspection_enabled' => true, 'nightly_inspection_pro_enabled' => true );
$GLOBALS['npcink_toolbox_pause_options'][Npcink_Toolbox\Plugin::OPTION_NAME] = $legacy;
npcink_toolbox_progressive_assert( ! array_intersect_key( $legacy, $pause_settings->get_all() + $pause_settings->sanitize( $legacy ) ), 'Saved and submitted legacy switches have no effect.' );

// Shared recognition must still respect cache lineage and pending receipts.
function npcink_cloud_addon_request_image_context_evidence( array $request, string $trace_id, string $idempotency_key ) {
	$GLOBALS['npcink_toolbox_alt_visual_requests'][] = $request;
	if ( 'error' === ( $GLOBALS['npcink_toolbox_alt_visual_mode'] ?? 'ready' ) ) {
		return new WP_Error( 'vision_unavailable', 'Vision is unavailable.' );
	}
	if ( 'processing' === ( $GLOBALS['npcink_toolbox_alt_visual_mode'] ?? '' ) ) {
		return array(
			'contract_version'       => 'image_context_evidence.v1',
			'write_posture'          => 'suggestion_only',
			'direct_wordpress_write' => false,
			'status'                 => 'processing',
			'run_id'                 => 'vision-processing-run',
			'items'                  => array(),
		);
	}
	$items = array();
	foreach ( $request['items'] as $item ) {
		if ( 'partial' === ( $GLOBALS['npcink_toolbox_alt_visual_mode'] ?? '' ) && 42 !== $item['attachment_id'] ) {
			continue;
		}
		$items[] = array(
			'attachment_id'  => $item['attachment_id'],
			'visual_summary' => 'A red bicycle leans against a brick wall beside a tree.',
			'confidence'     => 0.9,
		);
	}
	return array(
		'contract_version'       => 'image_context_evidence.v1',
		'write_posture'          => 'suggestion_only',
		'direct_wordpress_write' => false,
		'run_id'                 => 'vision-test-run',
		'status'                 => 'partial' === ( $GLOBALS['npcink_toolbox_alt_visual_mode'] ?? '' ) ? 'partial' : 'ready',
		'items'                  => $items,
	);
}

$GLOBALS['npcink_toolbox_site_knowledge_status_mode'] = 'ready';
$GLOBALS['npcink_toolbox_alt_visual_requests']        = array();
$alt_item     = array(
	'attachment_id'     => 42,
	'alt'               => '',
	'title'             => 'An attractive mountain landscape with a lake',
	'description'       => 'Snow-covered mountains reflected in the calm water.',
	'caption'           => '',
	'filename'          => 'mountain-lake.jpg',
	'url'               => 'https://example.test/mountain-lake.jpg',
	'mime_type'         => 'image/jpeg',
	'media_fingerprint' => 'sha256:' . str_repeat( 'a', 64 ),
);

$request = array(
	'contract_version'       => 'image_context_evidence_request.v1',
	'write_posture'          => 'suggestion_only',
	'direct_wordpress_write' => false,
	'items'                  => array( $alt_item ),
);
$reads = count( $npcink_toolbox_progressive_site_knowledge_inputs );
$legacy = $controller->hosted_ai_site_helper( new WP_REST_Request( array( 'intent' => 'media_alt_suggestions', 'attachment_ids' => array( 42 ) ) ) );
npcink_toolbox_provider_services_assert( is_wp_error( $legacy ) && 'npcink_toolbox_unsupported_provider_field' === $legacy->get_error_code() && 400 === $legacy->get_error_data()['status'], 'Legacy attachment payload is rejected by the REST field list.' );
$retired = $controller->hosted_ai_site_helper( new WP_REST_Request( array( 'intent' => 'media_alt_suggestions' ) ) );
npcink_toolbox_provider_services_assert( is_wp_error( $retired ) && 'npcink_toolbox_invalid_hosted_ai_site_helper_intent' === $retired->get_error_code() && 400 === $retired->get_error_data()['status'] && $reads === count( $npcink_toolbox_progressive_site_knowledge_inputs ) && ! $GLOBALS['npcink_toolbox_alt_visual_requests'], 'Retired ALT intent cannot start recognition.' );
$GLOBALS['npcink_toolbox_site_knowledge_status_mode'] = 'error';
$failed = $client->resolve_media_image_context_evidence( $request );
npcink_toolbox_provider_services_assert( array() === $failed && ! $GLOBALS['npcink_toolbox_alt_visual_requests'], 'Status failure is not a recognition miss.' );
$GLOBALS['npcink_toolbox_site_knowledge_status_mode'] = 'ready';
$GLOBALS['npcink_toolbox_alt_cached_evidence'] = array(
	array(
		'attachment_id'     => 42,
		'media_fingerprint' => $alt_item['media_fingerprint'],
		'visual_evidence'   => array(
			'status'         => 'ready',
			'visual_summary' => 'A red bicycle leans against a brick wall beside a tree.',
		),
	),
);
$cached = $client->resolve_media_image_context_evidence( $request );
npcink_toolbox_provider_services_assert( ! empty( $cached['items'] ) && ! $GLOBALS['npcink_toolbox_alt_visual_requests'], 'Matching evidence avoids fresh recognition.' );
$request['items'][0]['media_fingerprint'] = 'sha256:' . str_repeat( 'b', 64 );
$GLOBALS['npcink_toolbox_alt_visual_mode'] = 'processing';
$pending = $client->resolve_media_image_context_evidence( $request );
npcink_toolbox_provider_services_assert( 'vision-processing-run' === ( $pending['run_id'] ?? '' ) && 1 === count( $GLOBALS['npcink_toolbox_alt_visual_requests'] ), 'Changed image requests recognition once and retains run ID.' );
unset( $GLOBALS['npcink_toolbox_alt_cached_evidence'], $GLOBALS['npcink_toolbox_alt_visual_mode'] );

$helper = new ReflectionMethod( Npcink_Toolbox\Provider_Client_Support::class, 'bounded_text' );
$helper->setAccessible( true );
foreach ( array( '中', '😀', 'a' ) as $char ) {
	$sample = str_repeat( $char, 800 );
	npcink_toolbox_provider_services_assert( $sample === $helper->invoke( $hosted_ai, $sample, 1200 ), 'Under-budget multilingual text is not byte-clipped.' );
	npcink_toolbox_provider_services_assert( str_repeat( $char, 1200 ) === $helper->invoke( $hosted_ai, str_repeat( $char, 1201 ), 1200 ), 'Oversize helper text clips at a valid Unicode boundary.' );
	foreach ( array( 'polish_notes' => 12000, 'summary_suggestions' => 50000 ) as $intent => $limit ) {
		$content = str_repeat( $char, $limit );
		$GLOBALS['budget_hosted_payload'] = null;
		$hosted_ai->run_hosted_ai_content_support( array( 'intent' => $intent, 'content' => $content, 'summary_generation_mode' => 'full_context' ) );
		$prompt = $GLOBALS['budget_hosted_payload']['input']['messages'][1]['content'] ?? '';
		npcink_toolbox_provider_services_assert( ( json_decode( $prompt, true )['source']['content'] ?? null ) === $content, 'Boundary article/selection reaches the final hosted prompt without excerpt clipping.' );
		$GLOBALS['budget_hosted_payload'] = null;
		$r = $hosted_ai->run_hosted_ai_content_support( array( 'intent' => $intent, 'content' => $content . $char, 'summary_generation_mode' => 'full_context' ) );
		npcink_toolbox_provider_services_assert( is_wp_error( $r ) && null === $GLOBALS['budget_hosted_payload'], 'Over-limit full context is rejected before hosted transport.' );
	}
}
