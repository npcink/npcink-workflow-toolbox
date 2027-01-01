<?php
/**
 * REST endpoints for Toolbox admin actions and future clients.
 *
 * @package Npcink_Toolbox
 */

namespace Npcink_Toolbox;

use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

defined( 'ABSPATH' ) || exit;

final class Rest_Controller extends Rest_Controller_Support {

	private Settings $settings;
	private Provider_Client $client;
	private Rest_Web_Search_Bridges $web_search_bridges;
	private Rest_Site_Knowledge_Bridges $site_knowledge_bridges;
	private Rest_Site_Ops_Insight_Bridges $site_ops_insight_bridges;
	private Rest_Content_Structure_Insight_Bridges $content_structure_bridges;
	private Rest_Page_Quality_Insight_Bridges $page_quality_bridges;
	private Rest_Environment_Performance_Insight_Bridges $environment_performance_bridges;
	private Rest_Media_Derivative_Previews $media_derivative_previews;
	private Rest_Flow_Plan_Bridges $flow_plan_bridges;
	private Rest_Media_Optimization_Bridges $media_optimization_bridges;
	private Rest_Surface_Bridges $surface_bridges;
	private Rest_Local_Admin_Consent $local_admin_consent;
	private Rest_Editor_Content_Support $editor_content_support_service;

	/** ADR-018 scoped default capabilities; every unlisted scope and the fallback stay manage_options. */
	private const SCOPED_DEFAULT_CAPABILITIES = array(
		'cap.toolbox.editor_suggest' => 'edit_posts',
		'cap.toolbox.image_source'   => 'edit_posts',
		'cap.toolbox.feedback.write' => 'edit_posts',
	);

	/** Request-body fields /ai/content-support consumes (Provider_Hosted_AI_Service::run_hosted_ai_content_support). */
	private const HOSTED_AI_CONTENT_SUPPORT_FIELDS = array(
		'intent',
		'title',
		'excerpt',
		'content',
		'post_id',
		'user_instruction',
		'generation_variant',
		'summary_generation_mode',
		'summary_vector_context',
		'writing_pack',
		'writing_pack_review',
		'draft_review_feedback',
		'editorial_brief',
		'related_content_context',
		'source_url',
		'source_reader_status',
		'input_mode',
	);

	/** Request-body fields /ai/site-helper consumes (run_hosted_ai_site_helper plus its media samplers and admin review-set forms). */
	private const HOSTED_AI_SITE_HELPER_FIELDS = array(
		'intent',
		'post_id',
		'focus',
		'sample_size',
		'comment_sample_size',
		'internal_link_sample_size',
		'taxonomy_sample_size',
		'media_sample_size',
		'quality_contract',
		'source_policy',
	);

	public function __construct( Settings $settings, Provider_Client $client, Publish_Preflight_Service $publish_preflight ) {
		$this->settings                        = $settings;
		$this->client                          = $client;
		$this->web_search_bridges              = new Rest_Web_Search_Bridges( $client );
		$this->site_knowledge_bridges          = new Rest_Site_Knowledge_Bridges( $client );
		$this->site_ops_insight_bridges        = new Rest_Site_Ops_Insight_Bridges( $settings );
		$this->content_structure_bridges       = new Rest_Content_Structure_Insight_Bridges( $settings );
		$this->page_quality_bridges            = new Rest_Page_Quality_Insight_Bridges( $settings );
		$this->environment_performance_bridges = new Rest_Environment_Performance_Insight_Bridges( $settings );
		$this->media_derivative_previews       = new Rest_Media_Derivative_Previews( $client );
		$this->flow_plan_bridges               = new Rest_Flow_Plan_Bridges( $client );
		$this->media_optimization_bridges      = new Rest_Media_Optimization_Bridges();
		$this->surface_bridges                 = new Rest_Surface_Bridges( $settings, $client );
		$this->local_admin_consent             = new Rest_Local_Admin_Consent();
		$this->editor_content_support_service  = new Rest_Editor_Content_Support( $client, $publish_preflight );
	}

	public function register_routes(): void {
		$this->post( '/image-candidates', 'image_candidates' );
		$this->post( '/web-search/test', 'web_search_test' );
		$this->post( '/web-search/diagnostics', 'web_search_diagnostics' );
		$this->post( '/site-knowledge/search', 'site_knowledge_search' );
		$this->post( '/site-knowledge/answers', 'site_content_answer' );
		$this->post(
			'/smart-ask',
			'smart_ask',
			array(
				'question'         => array(
					'type'      => 'string',
					'minLength' => 1,
					'maxLength' => 2000,
				),
				'source_hint'      => array(
					'type' => 'string',
					'enum' => array_merge( array( '' ), Smart_Ask::SOURCES ),
				),
				'details'          => array(
					'type'     => 'array',
					'maxItems' => intdiv( 2000 - 1, 3 ), // One initial character, then two separators and at least one character per turn.
					'items'    => array(
						'type'      => 'string',
						'minLength' => 1,
						'maxLength' => 2000,
					),
				),
				'previous_answer'  => array(
					'type'      => 'string',
					'minLength' => 1,
					'maxLength' => 6000,
				),
				'recheck'          => array( 'type' => 'boolean' ),
				'local_only'       => array( 'type' => 'boolean' ),
				'image_context_id' => array(
					'type'    => 'integer',
					'minimum' => 1,
				),
				'setting_preview'  => array(
					'type'                 => 'object',
					'required'             => array( 'setting', 'value' ),
					'properties'           => array(
						'setting' => array(
							'type'    => 'string',
							'pattern' => '^[a-z_]{1,64}$',
						),
						'value'   => array(
							'type'      => 'string',
							'maxLength' => 512,
						),
					),
					'additionalProperties' => false,
				),
			)
		);
		$this->post( '/site-media/index-batch', 'site_media_index_batch' );
		$this->post( '/agent-feedback', 'agent_feedback' );
		$this->post( '/agent-feedback/summary', 'agent_feedback_summary' );
		$this->post( '/ai/content-support', 'hosted_ai_content_support' );
		$this->post( '/ai/site-helpers', 'hosted_ai_site_helper' );
		$this->post( '/ai/image-generation', 'ai_image_generation' );
		$this->post( '/flows/article-plan', 'article_plan' );
		$this->post( '/flows/image-candidate-adoption-plan', 'image_candidate_adoption_plan' );
		$this->post( '/flows/article-audio-adoption-plan', 'article_audio_adoption_plan' );
		$this->post( '/local-admin-consent/featured-image', 'local_admin_consent_featured_image' );
		$this->get( '/media-optimization-health', 'media_optimization_health' );
		$this->get( '/media-optimization-batches', 'media_optimization_batches' );
		$this->get( '/media-optimization-batches/current', 'media_optimization_batch_current' );
		$this->get( '/media-backup-cleanup/preview', 'media_backup_cleanup_preview' );
		$this->post( '/media-backup-cleanup/confirm', 'media_backup_cleanup_confirm' );
		$this->post( '/media-optimization-batches/(?P<batch_id>media_opt_[A-Za-z0-9]+)/items/(?P<attachment_id>[0-9]+)/restore', 'media_optimization_batch_restore_item' );
		$this->post( '/flows/site-knowledge-review-plan', 'site_knowledge_review_plan' );
		$this->post( '/flows/content-metadata-apply-plan', 'content_metadata_apply_plan' );
		$this->post( '/flows/media-brief', 'media_brief' );
		$this->post( '/editor/content-support', 'editor_content_support' );
		$this->post( '/media-derivative-handoff', 'media_derivative_handoff' );
		$this->post( '/processed-image-preview', 'create_processed_image_preview' );
		$this->post( '/smart-ask/media-preview', 'smart_ask_media_preview' );
		$this->get( '/smart-ask/media-preview', 'smart_ask_media_preview' );
		$this->post( '/smart-ask/media-batch-preview', 'smart_ask_media_batch_preview' );
		$this->get( '/smart-ask/media-batch-preview', 'smart_ask_media_batch_preview' );
		$this->post( '/smart-ask/media-replacement-review', 'smart_ask_media_replacement_review' );
		$this->post( '/media-derivative-preview', 'create_media_derivative_preview' );
		$this->get( '/media-derivative-preview/(?P<run_id>[A-Za-z0-9._:-]+)', 'get_media_derivative_preview' );
		$this->get( '/media-derivative-preview/(?P<run_id>[A-Za-z0-9._:-]+)/result', 'get_media_derivative_preview_result' );
		$this->post( '/media-derivative-optimization-payload', 'build_media_derivative_optimization_payload' );
		$this->post( '/review-tally/mark', 'review_tally_mark' );
		$this->get( '/review-tally/summary', 'review_tally_summary' );
		$this->get( '/site-ops/insight-pack', 'site_ops_insight_pack' );
		$this->post( '/site-ops/insight-pack-qa', 'site_ops_insight_pack_qa' );
		$this->get( '/content-structure/insight-pack', 'content_structure_insight_pack' );
		$this->post( '/content-structure/insight-pack-qa', 'content_structure_insight_pack_qa' );
		$this->get( '/page-quality/insight-pack', 'page_quality_insight_pack' );
		$this->post( '/page-quality/insight-pack-qa', 'page_quality_insight_pack_qa' );
		$this->get( '/environment-performance/insight-pack', 'environment_performance_insight_pack' );
		$this->post( '/environment-performance/insight-pack-qa', 'environment_performance_insight_pack_qa' );

		register_rest_route(
			Plugin::REST_NAMESPACE,
			'/status',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'status' ),
				'permission_callback' => array( $this, 'permission' ),
			)
		);

		register_rest_route(
			Plugin::REST_NAMESPACE,
			'/site-knowledge/status',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'site_knowledge_status' ),
				'permission_callback' => array( $this, 'permission' ),
			)
		);

		register_rest_route(
			Plugin::REST_NAMESPACE,
			'/media-derivative-local-review/(?P<artifact_id>art_[0-9a-f]{32})',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'serve_media_derivative_local_review' ),
				'permission_callback' => array( $this, 'permission' ),
				'args'                => $this->media_derivative_local_review_route_args(),
			)
		);
	}

	public function permission( $request = null ): bool {
		$route          = $request instanceof WP_REST_Request ? $this->normalize_route_for_scope( (string) $request->get_route() ) : '';
		$required_scope = $this->rest_route_scope( $route );
		if ( $request instanceof WP_REST_Request && $this->requires_present_admin_ui( $route, $request->get_method() ) && ! $this->is_present_admin_ui_request( $request ) ) {
			return false;
		}

		$default_capability = self::default_capability_for_scope( $required_scope );
		return $this->filtered_rest_permission( current_user_can( $default_capability ), $request, $required_scope, $route );
	}

	public static function default_capability_for_scope( string $scope ): string {
		return self::SCOPED_DEFAULT_CAPABILITIES[ $scope ] ?? 'manage_options';
	}

	public static function user_can_use_editor_support(): bool {
		return current_user_can( self::default_capability_for_scope( 'cap.toolbox.editor_suggest' ) );
	}

	private function requires_present_admin_ui( string $route, string $method ): bool {
		if ( 'POST' !== strtoupper( $method ) ) {
			return false;
		}

		if ( in_array( $route, array( '/local-admin-consent/featured-image', '/media-backup-cleanup/confirm' ), true ) ) {
			return true;
		}

		return 1 === preg_match( '#^/media-optimization-batches/media_opt_[A-Za-z0-9]+/items/[0-9]+/restore$#', $route );
	}

	private function is_present_admin_ui_request( WP_REST_Request $request ): bool {
		$nonce = (string) $request->get_header( 'X-WP-Nonce' );
		if ( '' === $nonce || ! wp_verify_nonce( $nonce, 'wp_rest' ) ) {
			return false;
		}

		if ( ! defined( 'LOGGED_IN_COOKIE' ) || empty( $_COOKIE[ LOGGED_IN_COOKIE ] ) ) {
			return false;
		}

		$source = (string) ( $request->get_header( 'Origin' ) ?: $request->get_header( 'Referer' ) );
		if ( '' === $source ) {
			return false;
		}

		$source_origin = $this->url_origin( $source );
		return '' !== $source_origin && in_array( $source_origin, array( $this->url_origin( home_url( '/' ) ), $this->url_origin( admin_url( '/' ) ) ), true );
	}

	private function url_origin( string $url ): string {
		$scheme = strtolower( (string) wp_parse_url( $url, PHP_URL_SCHEME ) );
		$host   = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
		$port   = absint( wp_parse_url( $url, PHP_URL_PORT ) );
		if ( '' === $scheme || '' === $host || ! in_array( $scheme, array( 'http', 'https' ), true ) ) {
			return '';
		}
		if ( 0 === $port ) {
			$port = 'https' === $scheme ? 443 : 80;
		}

		return $scheme . '://' . $host . ':' . $port;
	}

	private function filtered_rest_permission( bool $allowed, $request, string $required_scope, string $route ): bool {
		return (bool) apply_filters( 'npcink_toolbox_rest_permission', $allowed, $request, $required_scope, $route );
	}

	private function normalize_route_for_scope( string $route ): string {
		$prefix = '/' . Plugin::REST_NAMESPACE;
		if ( str_starts_with( $route, $prefix ) ) {
			$route = substr( $route, strlen( $prefix ) );
		}

		return '' === $route ? '/' : $route;
	}

	private function rest_route_scope( string $route ): string {
		if ( preg_match( '#^/media-derivative-preview/[A-Za-z0-9._:-]+(?:/result)?$#', $route ) ) {
			return 'cap.toolbox.workflow_suggest';
		}
		if ( preg_match( '#^/media-derivative-local-review/art_[0-9a-f]{32}$#', $route ) ) {
			return 'cap.toolbox.workflow_suggest';
		}
		if ( preg_match( '#^/media-optimization-batches(?:/current|/media_opt_[A-Za-z0-9]+/items/[0-9]+/restore)?$#', $route ) ) {
			return 'cap.toolbox.image_adoption';
		}
		if ( in_array( $route, array( '/media-backup-cleanup/preview', '/media-backup-cleanup/confirm' ), true ) ) {
			return 'cap.toolbox.image_adoption';
		}

		$scopes = array(
			'/status'                                  => 'cap.toolbox.status.read',
			'/image-candidates'                        => 'cap.toolbox.image_source',
			'/web-search/test'                         => 'cap.toolbox.web_search',
			'/web-search/diagnostics'                  => 'cap.toolbox.web_search',
			'/site-ops/insight-pack'                   => 'cap.toolbox.admin',
			'/site-ops/insight-pack-qa'                => 'cap.toolbox.admin',
			'/site-knowledge/status'                   => 'cap.toolbox.knowledge.read',
			'/site-knowledge/answers'                  => 'cap.toolbox.admin',
			'/smart-ask'                               => 'cap.toolbox.admin',
			'/smart-ask/media-preview'                 => 'cap.toolbox.admin',
			'/smart-ask/media-batch-preview'           => 'cap.toolbox.admin',
			'/smart-ask/media-replacement-review'      => 'cap.toolbox.admin',
			'/site-knowledge/search'                   => 'cap.toolbox.knowledge.search',
			'/site-media/index-batch'                  => 'cap.toolbox.knowledge.sync',
			'/agent-feedback'                          => 'cap.toolbox.feedback.write',
			'/agent-feedback/summary'                  => 'cap.toolbox.feedback.read',
			'/ai/content-support'                      => 'cap.toolbox.workflow_suggest',
			'/ai/site-helpers'                         => 'cap.toolbox.workflow_suggest',
			'/review-tally/mark'                       => 'cap.toolbox.workflow_suggest',
			'/review-tally/summary'                    => 'cap.toolbox.workflow_suggest',
			'/ai/image-generation'                     => 'cap.toolbox.image_source',
			'/flows/article-plan'                      => 'cap.toolbox.workflow_suggest',
			'/flows/image-candidate-adoption-plan'     => 'cap.toolbox.workflow_suggest',
			'/flows/article-audio-adoption-plan'       => 'cap.toolbox.workflow_suggest',
			'/local-admin-consent' . '/featured-image' => 'cap.toolbox.local_admin_consent',
			'/media-optimization-health'               => 'cap.toolbox.image_adoption',
			'/flows/site-knowledge-review-plan'        => 'cap.toolbox.workflow_suggest',
			'/flows/content-metadata-apply-plan'       => 'cap.toolbox.workflow_suggest',
			'/flows/media-brief'                       => 'cap.toolbox.workflow_suggest',
			'/editor/content-support'                  => 'cap.toolbox.editor_suggest',
			'/media-derivative-handoff'                => 'cap.toolbox.workflow_suggest',
			'/processed-image-preview'                 => 'cap.toolbox.workflow_suggest',
			'/media-derivative-preview'                => 'cap.toolbox.workflow_suggest',
			'/media-derivative-optimization-payload'   => 'cap.toolbox.workflow_suggest',
			'/content-structure/insight-pack'          => 'cap.toolbox.admin',
			'/content-structure/insight-pack-qa'       => 'cap.toolbox.admin',
			'/page-quality/insight-pack'               => 'cap.toolbox.admin',
			'/page-quality/insight-pack-qa'            => 'cap.toolbox.admin',
			'/environment-performance/insight-pack'    => 'cap.toolbox.admin',
			'/environment-performance/insight-pack-qa' => 'cap.toolbox.admin',
		);

		return $scopes[ $route ] ?? 'cap.toolbox.admin';
	}

	public function status(): WP_REST_Response {
		return $this->surface_bridges->status();
	}

	public function media_optimization_health(): WP_REST_Response {
		return $this->media_optimization_bridges->media_optimization_health();
	}

	/**
	 * @return WP_REST_Response|WP_Error
	 */
	public function image_candidates( WP_REST_Request $request ) {
		return $this->surface_bridges->image_candidates( $request );
	}

	public function site_media_index_batch( WP_REST_Request $request ) {
		return $this->surface_bridges->site_media_index_batch( $request );
	}

	public function site_ops_insight_pack( WP_REST_Request $request ) {
		return $this->site_ops_insight_bridges->site_ops_insight_pack( $request, fn() => $this->permission( $request ) );
	}

	public function site_ops_insight_pack_qa( WP_REST_Request $request ) {
		return $this->site_ops_insight_bridges->site_ops_insight_pack_qa( $request, fn() => $this->permission( $request ) );
	}

	public function content_structure_insight_pack( WP_REST_Request $request ) {
		return $this->content_structure_bridges->content_structure_insight_pack( $request, fn() => $this->permission( $request ) );
	}

	public function site_content_answer( WP_REST_Request $request ) {
		$ability = function_exists( 'wp_get_ability' ) ? wp_get_ability( Site_Content_Answer::ABILITY ) : null;
		if ( ! $ability ) {
			return new WP_Error( 'npcink_toolbox_site_answer_unavailable', __( 'The site-answer ability is unavailable.', 'npcink-workflow-toolbox' ), array( 'status' => 503 ) );
		}
		$result = $ability->execute( $request->get_json_params() );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		$response = rest_ensure_response( $result );
		$response->header( 'Cache-Control', 'no-store' );
		return $response;
	}

	/** Bounded read-only answers and opt-in continuation; no Toolbox replay or writes. */
	public function smart_ask( WP_REST_Request $request ) {
		// Keep the JSON key set and explicit nulls so the resolver can reject invalid input.
		$input = $request->get_json_params();
		if ( is_array( $input ) ) {
			foreach ( array( 'question', 'source_hint', 'details', 'recheck' ) as $key ) {
				if ( isset( $input[ $key ] ) ) {
					$input[ $key ] = $request->get_param( $key );
				}
			}
		}
		$conversation = null;
		if ( is_array( $input ) && Smart_Ask_Media_Batch_Preview::requested() ) {
			$conversation = $input['conversation_id'] ?? null;
			unset( $input['conversation_id'] ); // Local scope only; never a selector input.
		}
		if ( is_array( $input ) && array_key_exists( 'agent_fee', $input ) ) {
			return new WP_Error( 'agent_forbidden', __( 'Request failed.', 'npcink-workflow-toolbox' ), array( 'status' => 403 ) );
		}
		// Fee notice proof is local to this composer. Never forward it to a selector or provider.
		$fee = is_array( $input ) && array_key_exists( 'ask_notice', $input );
		if ( $fee ) {
			$action = class_exists( Smart_Ask_Managed_Agent::class ) ? Smart_Ask_Managed_Agent::notice_action() : '';
			if ( '' === $action || ! is_string( $input['ask_notice'] ) || ! wp_verify_nonce( $input['ask_notice'], $action )
				|| array_diff( array_keys( $input ), array( 'question', 'source_hint', 'details', 'previous_answer', 'ask_notice' ) )
				|| '' !== ( $input['source_hint'] ?? '' ) || ! $this->permission( $request ) || ! $this->is_present_admin_ui_request( $request )
				|| $request->get_file_params() || array_diff_key( $request->get_query_params(), array( 'rest_route' => true ) ) ) {
				return new WP_Error( 'agent_forbidden', __( 'Request failed.', 'npcink-workflow-toolbox' ), array( 'status' => 403 ) );
			}
			unset( $input['ask_notice'] );
		}
		$poll = is_array( $input ) && array_key_exists( 'agent_receipt', $input );
		if ( ! $poll && ! $fee && defined( 'NPCINK_MANAGED_AGENT_HTTP_GRANT' ) ) {
			return new WP_Error( 'agent_forbidden', __( 'Request failed.', 'npcink-workflow-toolbox' ), array( 'status' => 403 ) );
		}
		if ( $poll && ( array_keys( $request->get_json_params() ) !== array( 'agent_receipt' )
			|| ! is_string( $input['agent_receipt'] ) || ! preg_match( '/^[a-f0-9]{64}$/D', $input['agent_receipt'] )
			|| ! class_exists( Smart_Ask_Managed_Agent::class ) || ! $this->permission( $request ) ) ) {
			return new WP_Error( 'agent_forbidden', __( 'Request failed.', 'npcink-workflow-toolbox' ), array( 'status' => 403 ) );
		}
		$decision = $poll ? array( 'action' => 'managed' ) : Smart_Ask::resolve( $input, $conversation, fn() => $this->permission( $request ), $fee );
		if ( is_wp_error( $decision ) ) {
			return $decision;
		}
		if ( 'managed' === $decision['action'] ) {
			$allowed = fn() => $this->permission( $request );
			if ( ! $allowed() || ! $this->is_present_admin_ui_request( $request ) || $request->get_file_params()
				|| array_diff_key( $request->get_query_params(), array( 'rest_route' => true ) ) ) {
				return new WP_Error( 'agent_forbidden', __( 'Administrator permission required.', 'npcink-workflow-toolbox' ), array( 'status' => 403 ) );
			}
			$decision = $poll ? Smart_Ask_Managed_Agent::answer( '', '', $input['agent_receipt'], false, $allowed )
				: Smart_Ask_Managed_Agent::answer( $decision['question'], $decision['original'], null, $decision['resume_only'] ?? false, $allowed );
			if ( is_wp_error( $decision ) && 'agent_pending' === $decision->get_error_code() && isset( $decision->get_error_data()['continuation'] ) ) {
				$response = rest_ensure_response( array( 'agent_receipt' => $decision->get_error_data()['continuation'] ) );
				$response->header( 'Cache-Control', 'no-store' );
				return $response;
			}
			if ( is_wp_error( $decision ) ) {
				return $decision;
			}
		}
		if ( isset( $decision['media_preview_review'] ) && Smart_Ask_Media_Batch_Preview::requested() ) {
			$decision['media_preview_review'] = Smart_Ask_Media_Batch_Preview::bind_review( $decision['media_preview_review'], $conversation );
		}
		if ( isset( $decision['selection_fields'] ) ) {
			// A fingerprint protects the source, but only a bound review offers a preview.
			$fields                       = $decision['selection_fields'];
			$fields['webp_offer']         = isset( $decision['media_preview_review'] );
			$decision['editor_selection'] = Smart_Ask_Media_Batch_Preview::selection( $input['editor_media'], $conversation, $fields );
		}
		if ( 'route' !== $decision['action'] ) {
			$basis  = array(
				'managed'                => 'managed',
				'evidence'               => 'evidence',
				'clarify'                => 'clarification',
				'local_limit'            => 'upload_limit',
				'local_article'          => 'article_check',
				'local_article_search'   => 'article_search',
				'clarify_article_search' => 'article_search_clarification',
				'partial_article_search' => 'article_search_partial',
				'local_preflight'        => 'article_preflight',
				'local_article_images'   => 'article_image_inventory',
				'local_environment'      => 'local_environment',
				'selected_fact'          => 'site_summary',
				'local_settings'         => 'local_settings',
				'local_media_action'     => 'local_media_action',
				'attachment_guidance'    => 'attachment_guidance',
				'guidance'               => 'general_guidance',
			);
			$result = array(
				'ok'           => true,
				'answer'       => $decision['message'],
				'answer_basis' => $basis[ $decision['action'] ],
				'run_id'       => $decision['run_id'],
			);
			foreach ( array( 'article_links', 'evidence', 'evidence_stop', 'evidence_incomplete', 'evidence_runs', 'evidence_context', 'setting_review', 'setting_picker', 'setting_url', 'media_review', 'local_report', 'editor_selection', 'media_preview_review', 'decision_run_id', 'diagnostic_code' ) as $key ) {
				if ( isset( $decision[ $key ] ) ) {
					$result[ $key ] = $decision[ $key ];
				}
			}
		} else {
			$delegate = new WP_REST_Request( 'POST' );
			$delegate->set_header( 'Content-Type', 'application/json' );
			$delegate->set_body( (string) wp_json_encode( array( 'question' => $decision['question'] ) ) );
			switch ( $decision['source'] ) {
				case 'site_ops':
					$response = $this->site_ops_insight_bridges->site_ops_insight_pack_qa( $delegate, fn() => $this->permission( $request ) );
					break;
				case 'content_structure':
					$response = $this->content_structure_bridges->content_structure_insight_pack_qa( $delegate, fn() => $this->permission( $request ) );
					break;
				case 'page_quality':
					$response = $this->page_quality_bridges->page_quality_insight_pack_qa( $delegate, fn() => $this->permission( $request ) );
					break;
				case 'environment_performance':
					$response = $this->environment_performance_insight_pack_qa( $delegate );
					break;
				default: // resolve() validates the closed source allow-list first.
					$response = $this->site_content_answer( $delegate );
			}
			if ( is_wp_error( $response ) ) {
				return Smart_Ask::failure( $response, $decision['run_id'] );
			}
			$result                    = $response->get_data();
			$result['answer_basis']    = isset( $result['grounded_evidence'] ) ? 'public_content' : 'site_summary';
			$result['decision_run_id'] = $decision['run_id'];
		}
		$result['write_posture']          = 'suggestion_only';
		$result['direct_wordpress_write'] = false;
		$result['proposal_created']       = false;
		$response                         = rest_ensure_response( $result );
		$response->header( 'Cache-Control', 'no-store' );
		return $response;
	}

	public function content_structure_insight_pack_qa( WP_REST_Request $request ) {
		return $this->content_structure_bridges->content_structure_insight_pack_qa( $request, fn() => $this->permission( $request ) );
	}

	public function page_quality_insight_pack( WP_REST_Request $request ) {
		return $this->page_quality_bridges->page_quality_insight_pack( $request, fn() => $this->permission( $request ) );
	}

	public function page_quality_insight_pack_qa( WP_REST_Request $request ) {
		return $this->page_quality_bridges->page_quality_insight_pack_qa( $request, fn() => $this->permission( $request ) );
	}

	public function environment_performance_insight_pack( WP_REST_Request $request ) {
		return $this->environment_performance_bridges->environment_performance_insight_pack( $request );
	}

	public function environment_performance_insight_pack_qa( WP_REST_Request $request ) {
		return $this->environment_performance_bridges->environment_performance_insight_pack_qa( $request );
	}



	public function site_knowledge_status( WP_REST_Request $request ) {
		return $this->site_knowledge_bridges->site_knowledge_status( $request );
	}

	public function web_search_test( WP_REST_Request $request ) {
		return $this->web_search_bridges->web_search_test( $request );
	}

	public function web_search_diagnostics( WP_REST_Request $request ) {
		return $this->web_search_bridges->web_search_diagnostics( $request );
	}

	public function site_knowledge_search( WP_REST_Request $request ) {
		return $this->site_knowledge_bridges->site_knowledge_search( $request );
	}

	public function hosted_ai_content_support( WP_REST_Request $request ) {
		return $this->forward_provider_request(
			$request,
			self::HOSTED_AI_CONTENT_SUPPORT_FIELDS,
			fn( array $params ) => $this->client->run_hosted_ai_content_support( $params ),
			'hosted_ai_content_support'
		);
	}

	public function hosted_ai_site_helper( WP_REST_Request $request ) {
		return $this->forward_provider_request(
			$request,
			self::HOSTED_AI_SITE_HELPER_FIELDS,
			fn( array $params ) => $this->client->run_hosted_ai_site_helper( $params, fn() => $this->permission( $request ) ),
			'hosted_ai_site_helper'
		);
	}

	public function ai_image_generation( WP_REST_Request $request ) {
		return $this->forward_provider_request(
			$request,
			array( 'prompt', 'prompt_source_locale', 'prompt_translation_mode', 'provider_prompt_reviewed_by_operator', 'prompt_reviewed_by_operator', 'aspect_ratio', 'resolution', 'response_format', 'n', 'purpose', 'review', 'regeneration_mode', 'refresh_variant', 'media_context', 'post_context', 'handoff', 'title', 'alt', 'alt_text', 'media_alt', 'media_description', 'media_title' ),
			fn( array $params ) => $this->client->run_ai_image_generation( $params ),
			'ai_image_generation',
			true,
			fn( array $result ): bool => ! empty( $result['images'] )
		);
	}
	public function review_tally_mark( WP_REST_Request $request ) {
		$review_set = sanitize_key( (string) $request->get_param( 'review_set' ) );
		$decision   = sanitize_key( (string) $request->get_param( 'decision' ) );
		if ( ! array_key_exists( $review_set, Settings::REVIEW_TALLY_SETS ) ) {
			return new WP_Error(
				'npcink_toolbox_review_tally_unknown_set',
				__( 'A supported review set is required.', 'npcink-workflow-toolbox' ),
				array( 'status' => 400 )
			);
		}
		if ( ! in_array( $decision, array( 'accepted', 'ignored' ), true ) ) {
			return new WP_Error(
				'npcink_toolbox_review_tally_invalid_decision',
				__( 'The tally decision must be accepted or ignored.', 'npcink-workflow-toolbox' ),
				array( 'status' => 400 )
			);
		}
		$this->settings->record_review_tally_mark( $review_set, $decision );
		return rest_ensure_response( $this->settings->review_tally_summary() );
	}

	public function review_tally_summary( WP_REST_Request $request ) {
		$requested_days = absint( $request->get_param( 'days' ) );
		$days           = $requested_days ? max( 1, min( 90, $requested_days ) ) : 7;
		return rest_ensure_response( $this->settings->review_tally_summary( $days ) );
	}
	public function agent_feedback( WP_REST_Request $request ) {
		return $this->surface_bridges->agent_feedback( $request );
	}

	public function agent_feedback_summary( WP_REST_Request $request ) {
		return $this->surface_bridges->agent_feedback_summary( $request );
	}

	public function article_plan( WP_REST_Request $request ) {
		return $this->flow_plan_bridges->article_plan( $request );
	}

	public function image_candidate_adoption_plan( WP_REST_Request $request ) {
		return $this->flow_plan_bridges->image_candidate_adoption_plan( $request );
	}

	public function article_audio_adoption_plan( WP_REST_Request $request ) {
		return $this->flow_plan_bridges->article_audio_adoption_plan( $request );
	}

	public function local_admin_consent_featured_image( WP_REST_Request $request ) {
		return $this->local_admin_consent->local_admin_consent_featured_image( $request );
	}

	public function media_optimization_batches() {
		return $this->media_optimization_bridges->media_optimization_batches();
	}

	public function media_optimization_batch_current() {
		return $this->media_optimization_bridges->media_optimization_batch_current();
	}

	public function media_optimization_batch_restore_item( WP_REST_Request $request ) {
		return $this->media_optimization_bridges->media_optimization_batch_restore_item( $request );
	}

	public function media_backup_cleanup_preview() {
		return $this->media_optimization_bridges->media_backup_cleanup_preview();
	}

	public function media_backup_cleanup_confirm( WP_REST_Request $request ) {
		return $this->media_optimization_bridges->media_backup_cleanup_confirm( $request );
	}

	public function site_knowledge_review_plan( WP_REST_Request $request ) {
		return $this->site_knowledge_bridges->site_knowledge_review_plan( $request );
	}
	public function content_metadata_apply_plan( WP_REST_Request $request ) {
		return $this->flow_plan_bridges->content_metadata_apply_plan( $request );
	}

	public function media_brief( WP_REST_Request $request ) {
		return $this->editor_content_support_service->media_brief( $request );
	}

	public function editor_content_support( WP_REST_Request $request ) {
		return $this->editor_content_support_service->editor_content_support( $request );
	}

	public function media_derivative_handoff( WP_REST_Request $request ) {
		return $this->media_derivative_previews->media_derivative_handoff( $request );
	}

	public function smart_ask_media_preview( WP_REST_Request $request ) {
		return Smart_Ask_Media_Preview::request( $request, $this->media_derivative_previews );
	}

	public function smart_ask_media_batch_preview( WP_REST_Request $request ) {
		return Smart_Ask_Media_Batch_Preview::request( $request );
	}

	public function smart_ask_media_replacement_review( WP_REST_Request $request ) {
		return Smart_Ask_Media_Preview::replacement_review( $request, $this->media_derivative_previews );
	}

	public function create_processed_image_preview( WP_REST_Request $request ) {
		return $this->media_derivative_previews->create_processed_image_preview( $request );
	}

	public function create_media_derivative_preview( WP_REST_Request $request ) {
		return $this->media_derivative_previews->create_media_derivative_preview( $request );
	}

	public function get_media_derivative_preview( WP_REST_Request $request ) {
		return $this->media_derivative_previews->get_media_derivative_preview( $request );
	}

	public function get_media_derivative_preview_result( WP_REST_Request $request ) {
		return $this->media_derivative_previews->get_media_derivative_preview_result( $request );
	}

	public function build_media_derivative_optimization_payload( WP_REST_Request $request ) {
		return $this->media_derivative_previews->build_media_derivative_optimization_payload( $request );
	}

	public function serve_media_derivative_local_review( WP_REST_Request $request ) {
		return $this->media_derivative_previews->serve_media_derivative_local_review( $request );
	}

	private function post( string $route, string $method, array $args = array() ): void {
		register_rest_route(
			Plugin::REST_NAMESPACE,
			$route,
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, $method ),
				'permission_callback' => array( $this, 'permission' ),
				'args'                => $args,
			)
		);
	}

	private function get( string $route, string $method ): void {
		register_rest_route(
			Plugin::REST_NAMESPACE,
			$route,
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, $method ),
				'permission_callback' => array( $this, 'permission' ),
			)
		);
	}

	private function media_derivative_local_review_route_args(): array {
		return array(
			'artifact_id' => array(
				'required'          => true,
				'type'              => 'string',
				'validate_callback' => static fn( $value ): bool => is_string( $value ) && 1 === preg_match( '/^art_[0-9a-f]{32}$/', $value ),
			),
			'artifact'    => array(
				'required'             => true,
				'type'                 => 'object',
				'additionalProperties' => false,
				'validate_callback'    => 'rest_validate_request_arg',
				'properties'           => array(
					'artifact_id'         => array(
						'required' => true,
						'type'     => 'string',
						'pattern'  => '^art_[0-9a-f]{32}$',
					),
					'expires_at'          => array(
						'required' => true,
						'type'     => 'string',
					),
					'mime_type'           => array(
						'required' => true,
						'type'     => 'string',
						'enum'     => array( 'image/avif', 'image/jpeg', 'image/png', 'image/webp' ),
					),
					'format'              => array(
						'required' => true,
						'type'     => 'string',
						'enum'     => array( 'avif', 'jpeg', 'png', 'webp' ),
					),
					'width'               => array(
						'required' => true,
						'type'     => 'integer',
						'minimum'  => 1,
						'maximum'  => 8192,
					),
					'height'              => array(
						'required' => true,
						'type'     => 'integer',
						'minimum'  => 1,
						'maximum'  => 8192,
					),
					'filesize_bytes'      => array(
						'required' => true,
						'type'     => 'integer',
						'minimum'  => 1,
						'maximum'  => 26214400,
					),
					'sha256'              => array(
						'required' => true,
						'type'     => 'string',
						'pattern'  => '^[0-9a-f]{64}$',
					),
					'suggested_filename'  => array(
						'required'  => true,
						'type'      => 'string',
						'minLength' => 1,
						'maxLength' => 120,
					),
					'filename_basis'      => array(
						'required' => true,
						'type'     => 'object',
						'anyOf'    => array(
							array(
								'type'                 => 'object',
								'additionalProperties' => false,
								'required'             => array( 'owner', 'strategy', 'final_sanitize_unique_required' ),
								'properties'           => array(
									'owner'    => array(
										'type' => 'string',
										'enum' => array( 'wordpress_write_ability_final' ),
									),
									'strategy' => array(
										'type' => 'string',
										'enum' => array( 'format_checksum' ),
									),
									'final_sanitize_unique_required' => array(
										'type' => 'boolean',
										'enum' => array( true ),
									),
								),
							),
						),
					),
					'processing_warnings' => array(
						'required' => true,
						'type'     => 'array',
						'maxItems' => 20,
						'items'    => array(
							'type'      => 'string',
							'maxLength' => 200,
						),
					),
					'transform_facts'     => array(
						'required'             => true,
						'type'                 => 'object',
						'additionalProperties' => true,
					),
				),
			),
		);
	}
}
