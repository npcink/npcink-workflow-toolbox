<?php
/**
 * Cloud-managed Site Knowledge service for the provider client.
 *
 * Owns the Site Knowledge search/status/sync ability calls, the Cloud
 * boundary and ownership projections, and display filtering of Cloud agent
 * handoffs. The shared Cloud runtime execution stays on the facade because
 * the media recognition continuation reuses it. Embeddings, indexing, and
 * collection lifecycle stay Cloud owned; nothing here writes WordPress data.
 *
 * @package Npcink_Toolbox
 */

namespace Npcink_Toolbox;

use WP_Error;

defined( 'ABSPATH' ) || exit;

final class Provider_Site_Knowledge_Service extends Provider_Client_Support {
	private const STATUS_POST_IDS_LIMIT = 1000;

	private Provider_Client $client;

	public function __construct( Settings $settings, Provider_Client $client ) {
		parent::__construct( $settings );
		$this->client = $client;
	}

	public function search_site_knowledge( array $input ) {
		$query = trim( sanitize_textarea_field( (string) ( $input['query'] ?? '' ) ) );
		if ( '' === $query ) {
			return new WP_Error(
				'npcink_toolbox_missing_site_knowledge_query',
				__( 'A query is required for site knowledge search.', 'npcink-workflow-toolbox' ),
				array( 'status' => 400 )
			);
		}

		$intent  = sanitize_key( (string) ( $input['intent'] ?? 'site_search' ) );
		$filters = is_array( $input['filters'] ?? null ) ? $this->sanitize_payload( $input['filters'] ) : array();
		// Never reinterpret a retired image request as a paid text query.
		if ( 'media_library_search' === $intent || in_array( 'media', (array) ( $input['filters']['source_types'] ?? array() ), true )
			|| in_array( 'attachment', (array) ( $input['filters']['post_types'] ?? array() ), true )
			|| in_array( 'media', (array) ( $filters['source_types'] ?? array() ), true )
			|| in_array( 'attachment', (array) ( $filters['post_types'] ?? array() ), true ) ) {
			return new WP_Error( 'npcink_toolbox_media_search_retired', __( 'Site image search is unavailable. Check Cloud Addon, media search access and Toolkit.', 'npcink-workflow-toolbox' ), array( 'status' => 410 ) );
		}
		if (
			! in_array(
				$intent,
				array(
					'site_search',
					'related_content',
					'writing_context',
					'internal_links',
					'refresh_suggestions',
					'image_context',
					'faq_candidates',
					'content_gap_analysis',
					'duplicate_check',
					'summary_context',
					'writing_support_plan',
				),
				true
			)
			) {
			$intent = 'site_search';
		}

		$result_granularity = sanitize_key( (string) ( $input['result_granularity'] ?? '' ) );
		$payload            = array(
			'contract_version'       => 'site_knowledge_search.v1',
			'query'                  => $query,
			'intent'                 => $intent,
			'current_post_id'        => absint( $input['current_post_id'] ?? 0 ),
			'max_results'            => max( 1, min( 20, absint( $input['max_results'] ?? 8 ) ) ),
			'filters'                => is_array( $filters ) ? $filters : array(),
			'write_posture'          => 'suggestion_only',
			'direct_wordpress_write' => false,
		);
		if ( in_array( $result_granularity, array( 'chunk', 'document' ), true ) ) {
			$payload['result_granularity'] = $result_granularity;
		}
		if ( 'internal_links' === $intent ) {
			$source_passages = $this->site_knowledge_source_passages( $input['source_passages'] ?? array() );
			if ( array() !== $source_passages ) {
				$payload['source_passages'] = $source_passages;
			}
		}

		return $this->client->execute_site_knowledge_cloud_request(
			'npcink-cloud/site-knowledge-search',
			'site_knowledge_search.v1',
			'inline',
			$payload,
			'site_knowledge_results',
			'site_knowledge_context'
		);
	}


	public function get_site_knowledge_status( array $input ) {
		$payload = array(
			'contract_version'       => 'site_knowledge_status.v1',
			'include_coverage'       => ! empty( $input['include_coverage'] ),
			'post_ids'               => array_slice( $this->sanitize_absint_list( $input['post_ids'] ?? array() ), 0, self::STATUS_POST_IDS_LIMIT ),
			'media_attachment_ids'   => array_slice( $this->sanitize_absint_list( $input['media_attachment_ids'] ?? array() ), 0, 20 ),
			'write_posture'          => 'suggestion_only',
			'direct_wordpress_write' => false,
		);

		return $this->client->execute_site_knowledge_cloud_request(
			'npcink-cloud/site-knowledge-status',
			'site_knowledge_status.v1',
			'inline',
			$payload,
			'site_knowledge_status',
			'site_knowledge_status'
		);
	}


	/**
	 * Keep the status manifest's contract bound through the shared transport.
	 * All other fields and Site Knowledge abilities retain generic bounds.
	 */
	public function sanitize_runtime_input( array $input, string $ability_name, string $contract_version ): array {
		$sanitized = $this->sanitize_payload( $input );
		if ( $this->is_status_contract( $ability_name, $contract_version ) ) {
			$sanitized['post_ids'] = array_slice( $this->sanitize_absint_list( $input['post_ids'] ?? array() ), 0, self::STATUS_POST_IDS_LIMIT );
		}
		return $sanitized;
	}


	private function valid_media_receipt( $items, array $requested ): bool {
		if ( ! is_array( $items ) || array_values( $items ) !== $items || count( $items ) > count( $requested ) ) {
			return false;
		}
		$seen = array();
		foreach ( $items as $item ) {
			$id = $item['attachment_id'] ?? null;
			if ( ! is_int( $id ) || ! in_array( $id, $requested, true ) || isset( $seen[ $id ] )
				|| ! is_string( $item['media_fingerprint'] ?? null ) || ! is_array( $item['visual_evidence'] ?? null ) ) {
				return false;
			}
			$seen[ $id ] = true;
		}
		return true;
	}


	private function is_status_contract( string $ability_name, string $contract_version ): bool {
		return 'npcink-cloud/site-knowledge-status' === $ability_name && 'site_knowledge_status.v1' === $contract_version;
	}


	private function sanitize_coverage( array $coverage, array $runtime_payload ): array {
		$sanitized = $this->sanitize_payload( $coverage );
		if ( ! $this->is_status_contract( (string) ( $runtime_payload['ability_name'] ?? '' ), (string) ( $runtime_payload['contract_version'] ?? '' ) ) ) {
			return $sanitized;
		}

		// A malformed or oversized receipt must not become a partial ID list
		// that marks the remaining local articles as not indexed.
		unset( $sanitized['indexed_post_ids'] );
		$ids = $coverage['indexed_post_ids'] ?? null;
		if ( ! is_array( $ids ) || count( $ids ) > self::STATUS_POST_IDS_LIMIT ) {
			return $sanitized;
		}
		foreach ( $ids as $id ) {
			if ( ( ! is_int( $id ) && ! ( is_string( $id ) && ctype_digit( $id ) ) ) || 0 >= (int) $id ) {
				return $sanitized;
			}
		}
		$sanitized['indexed_post_ids'] = $this->sanitize_absint_list( $ids );
		return $sanitized;
	}


	public function normalize_site_knowledge_cloud_response( array $response, string $artifact_type, string $composition_role, array $runtime_payload ): array {
		$result = $this->extract_cloud_runtime_result( $response );

		if ( 'internal_links' === ( $runtime_payload['input']['intent'] ?? '' ) ) {
			$rows = $result['results'] ?? null;
			if ( 'ready' === ( $result['status'] ?? '' ) && ( ! is_array( $rows ) || array_values( $rows ) !== $rows
				|| array_filter(
					$rows,
					static fn( $row ) => ! is_array( $row ) || ! is_int( $row['post_id'] ?? null ) || $row['post_id'] < 1
					|| ! is_string( $row['source_type'] ?? null ) || '' === $row['source_type']
				) ) ) {
				$result['status'] = 'failed';
			}
			if ( 'ready' !== ( $result['status'] ?? '' ) ) {
				$result['results'] = array();
			}
		}
		$results        = is_array( $result['results'] ?? null ) ? $this->sanitize_payload( $result['results'] ) : array();
		$results        = $this->filter_current_public_site_knowledge_results( $results );
		$results        = $this->sanitize_item_url_fields( $results, 3 );
		$agent_handoff  = is_array( $result['agent_handoff'] ?? null ) ? $this->sanitize_item_url_fields( $this->sanitize_payload( $result['agent_handoff'] ), 3 ) : array();
		$agent_handoff  = $this->current_handoff( $agent_handoff, $results );
		$cloud_boundary = $this->normalize_site_knowledge_cloud_boundary( $result, $response, $runtime_payload );

		$payload = $this->with_output_contract(
			array(
				'provider'             => 'npcink_cloud',
				'contract_version'     => sanitize_text_field( (string) ( $runtime_payload['contract_version'] ?? '' ) ),
				'cloud_ability'        => sanitize_text_field( (string) ( $runtime_payload['ability_name'] ?? '' ) ),
				'execution_pattern'    => sanitize_key( (string) ( $runtime_payload['execution_pattern'] ?? 'inline' ) ),
				'status'               => sanitize_key( (string) ( $result['status'] ?? ( $response['status'] ?? 'unknown' ) ) ),
				'run_id'               => sanitize_text_field( (string) ( $response['run_id'] ?? ( ( $response['data']['run_id'] ?? null ) ?: ( $result['run_id'] ?? '' ) ) ) ),
				'results'              => $results,
				'coverage'             => is_array( $result['coverage'] ?? null ) ? $this->sanitize_coverage( $result['coverage'], $runtime_payload ) : array(),
				'media_evidence_items' => is_array( $result['media_evidence_items'] ?? null ) ? $this->sanitize_item_url_fields( $this->sanitize_payload( $result['media_evidence_items'] ), 3 ) : array(),
				'sync'                 => is_array( $result['sync'] ?? null ) ? $this->sanitize_payload( $result['sync'] ) : array(),
				'progress'             => is_array( $result['progress'] ?? null ) ? $this->sanitize_payload( $result['progress'] ) : array(),
				'active_run'           => is_array( $result['active_run'] ?? null ) ? $this->sanitize_payload( $result['active_run'] ) : array(),
				'intent'               => sanitize_key( (string) ( $result['intent'] ?? '' ) ),
				'result_granularity'   => sanitize_key( (string) ( $result['result_granularity'] ?? 'chunk' ) ),
				'result_grouping'      => is_array( $result['result_grouping'] ?? null ) ? $this->sanitize_payload( $result['result_grouping'] ) : array(),
				'rerank'               => is_array( $result['rerank'] ?? null ) ? array_intersect_key( $this->sanitize_payload( $result['rerank'] ), array_flip( array( 'status', 'provider', 'candidate_count', 'reason' ) ) ) : array(),
				'evidence_gate'        => is_array( $result['evidence_gate'] ?? null ) ? $this->sanitize_payload( $result['evidence_gate'] ) : array(),
				'retrieval_readiness'  => is_array( $result['retrieval_readiness'] ?? null ) ? $this->sanitize_payload( $result['retrieval_readiness'] ) : array(),
				'agent_handoff'        => $agent_handoff,
				'handoff'              => $this->site_knowledge_handoff_for_display( $agent_handoff ),
			),
			$artifact_type,
			$composition_role
		);

		// Only an explicit, valid list can establish a miss before a paid recognition.
		$requested = $runtime_payload['input']['media_attachment_ids'] ?? array();
		if ( 'site_knowledge_status' === $artifact_type && ! empty( $requested )
			&& ( ! is_array( $requested ) || ! $this->valid_media_receipt( $result['media_evidence_items'] ?? null, $requested ) ) ) {
			unset( $payload['media_evidence_items'] );
		}

		if ( 'site_knowledge_status' === $artifact_type && ! empty( $requested ) && isset( $result['media_delivery'] ) ) {
			$delivery = $result['media_delivery'];
			if ( ! is_array( $delivery ) || 'production' !== ( $delivery['environment'] ?? null ) || empty( $delivery['generation'] ) || ! is_bool( $delivery['enabled'] ?? null ) ) {
				unset( $payload['media_evidence_items'] );
			} else {
				$payload['managed_media'] = true;
			}
		}

		if ( array() !== $cloud_boundary ) {
			$payload['site_knowledge_cloud_boundary'] = $cloud_boundary;
		}

		if ( 'site_knowledge_search.v1' !== ( $runtime_payload['contract_version'] ?? '' ) && $this->settings->raw_responses_enabled() ) {
			$payload['cloud_response'] = $this->sanitize_debug_payload( $response );
		}

		return $payload;
	}


	private function normalize_site_knowledge_cloud_boundary( array $result, array $response, array $runtime_payload ): array {
		$contract_version = sanitize_text_field( (string) ( $runtime_payload['contract_version'] ?? 'site_knowledge_status.v1' ) );
		$candidates       = array( $result, $response );

		foreach ( array( $result, $response ) as $source ) {
			if ( is_array( $source['site_knowledge_cloud_boundary'] ?? null ) ) {
				$candidates[] = $source['site_knowledge_cloud_boundary'];
			}
			if ( is_array( $source['data'] ?? null ) ) {
				$candidates[] = $source['data'];
				if ( is_array( $source['data']['site_knowledge_cloud_boundary'] ?? null ) ) {
					$candidates[] = $source['data']['site_knowledge_cloud_boundary'];
				}
				if ( is_array( $source['data']['result'] ?? null ) ) {
					$candidates[] = $source['data']['result'];
				}
			}
			if ( is_array( $source['run']['result'] ?? null ) ) {
				$candidates[] = $source['run']['result'];
			}
		}

		foreach ( $candidates as $candidate ) {
			if ( ! is_array( $candidate ) ) {
				continue;
			}

			$source           = is_array( $candidate['site_knowledge_cloud_boundary'] ?? null )
				? $candidate['site_knowledge_cloud_boundary']
				: $candidate;
			$ownership        = $this->normalize_site_knowledge_ownership_map( is_array( $source['ownership'] ?? null ) ? $source['ownership'] : array() );
			$truth_boundaries = $this->normalize_site_knowledge_truth_boundaries( is_array( $source['truth_boundaries'] ?? null ) ? $source['truth_boundaries'] : array() );

			if ( array() === $ownership && array() === $truth_boundaries ) {
				continue;
			}

			return array(
				'contract_version' => sanitize_text_field( (string) ( $source['contract_version'] ?? $contract_version ) ),
				'ownership'        => $ownership,
				'truth_boundaries' => $truth_boundaries,
				'projection_owner' => 'toolbox_read_only_consumer',
			);
		}

		return array();
	}

	/**
	 * @param array<string,mixed> $ownership Raw ownership map.
	 * @return array<string,string>
	 */
	private function normalize_site_knowledge_ownership_map( array $ownership ): array {
		$allowed_keys = array(
			'source_content_owner',
			'delivery_bridge_owner',
			'index_execution_owner',
			'index_lifecycle_owner',
			'freshness_policy_owner',
			'diagnostics_detail_owner',
			'vector_storage_owner',
			'embedding_execution_owner',
			'approval_owner',
			'final_write_owner',
			'wordpress_write_owner',
		);
		$normalized   = array();

		foreach ( $allowed_keys as $key ) {
			$value = sanitize_key( (string) ( $ownership[ $key ] ?? '' ) );
			if ( '' !== $value ) {
				$normalized[ $key ] = $value;
			}
		}

		return $normalized;
	}

	/**
	 * @param array<string,mixed> $truth_boundaries Raw truth boundary map.
	 * @return array<string,bool>
	 */
	private function normalize_site_knowledge_truth_boundaries( array $truth_boundaries ): array {
		$allowed_keys = array(
			'cloud_is_index_truth',
			'cloud_is_freshness_truth',
			'cloud_is_diagnostics_truth',
			'cloud_is_wordpress_control_plane',
			'cloud_creates_wordpress_writes',
			'cloud_owns_local_approval',
			'cloud_owns_ability_registry',
			'cloud_owns_workflow_registry',
		);
		$normalized   = array();

		foreach ( $allowed_keys as $key ) {
			if ( array_key_exists( $key, $truth_boundaries ) ) {
				$normalized[ $key ] = $this->normalize_site_knowledge_bool( $truth_boundaries[ $key ] );
			}
		}

		return $normalized;
	}


	private function normalize_site_knowledge_bool( $value ): bool {
		if ( is_bool( $value ) ) {
			return $value;
		}

		if ( is_string( $value ) ) {
			return in_array( strtolower( trim( $value ) ), array( '1', 'true', 'yes', 'on' ), true );
		}

		return (bool) $value;
	}


	private function site_knowledge_handoff_for_display( array $agent_handoff = array() ): array {
		$handoff = array(
			'cloud_runtime'          => 'npcink_cloud_addon',
			'final_writes'           => 'core_proposal_required',
			'direct_wordpress_write' => false,
			'write_posture'          => 'suggestion_only',
		);

		if ( array() === $agent_handoff ) {
			return $handoff;
		}

		$proposal_input = is_array( $agent_handoff['proposal_input'] ?? null ) ? $this->sanitize_payload( $agent_handoff['proposal_input'] ) : array();
		$handoff_type   = sanitize_key( (string) ( $agent_handoff['handoff_type'] ?? 'suggestion_only' ) );
		$next_action    = is_array( $proposal_input ) ? sanitize_key( (string) ( $proposal_input['local_next_action'] ?? '' ) ) : '';
		$next_steps     = array(
			__( 'Review returned site knowledge evidence before creating any local proposal.', 'npcink-workflow-toolbox' ),
		);

		if ( 'proposal_input' === $handoff_type ) {
			$next_steps[] = __( 'Use this as a Core proposal candidate only after operator review.', 'npcink-workflow-toolbox' );
			$next_steps[] = __( 'Keep final approval, preflight, audit, and WordPress writes in Core.', 'npcink-workflow-toolbox' );
		}

		return array_merge(
			$handoff,
			array(
				'agent_id'                => sanitize_key( (string) ( $agent_handoff['agent_id'] ?? '' ) ),
				'agent_version'           => sanitize_text_field( (string) ( $agent_handoff['agent_version'] ?? '' ) ),
				'handoff_type'            => $handoff_type,
				'handoff_owner'           => sanitize_key( (string) ( $agent_handoff['handoff_owner'] ?? 'wordpress_local' ) ),
				'requires_local_approval' => ! empty( $agent_handoff['requires_local_approval'] ),
				'workflow'                => sanitize_key( (string) ( $agent_handoff['workflow'] ?? '' ) ),
				'cloud_output'            => sanitize_key( (string) ( $agent_handoff['cloud_output'] ?? '' ) ),
				'evidence_gate_status'    => sanitize_key( (string) ( $agent_handoff['evidence_gate_status'] ?? '' ) ),
				'evidence_count'          => absint( $agent_handoff['evidence_count'] ?? 0 ),
				'local_next_action'       => $next_action,
				'proposal_input'          => $proposal_input,
				'next_steps'              => $next_steps,
			)
		);
	}


	public function revalidate_cached_knowledge( array $payload ): array {
		$payload['results']       = $this->filter_current_public_site_knowledge_results( is_array( $payload['results'] ?? null ) ? $payload['results'] : array() );
		$payload['agent_handoff'] = $this->current_handoff( is_array( $payload['agent_handoff'] ?? null ) ? $payload['agent_handoff'] : array(), $payload['results'] );
		$payload['handoff']       = $this->site_knowledge_handoff_for_display( $payload['agent_handoff'] );
		unset( $payload['cloud_response'] );
		return $payload;
	}

	private function current_handoff( array $agent, array $results ): array {
		if ( ! $agent || ! $results ) {
			return array();
		}
		$agent['evidence_count'] = min( 5, count( $results ) );
		if ( 'proposal_input' !== ( $agent['handoff_type'] ?? '' ) ) {
			unset( $agent['proposal_input'] );
			return $agent;
		}
		$refs = $agent['proposal_input']['evidence_refs'] ?? array();
		if ( ! is_array( $refs ) ) {
			return array();
		}
		$visible = array();
		foreach ( $results as $row ) {
			$visible[ $row['source_type'] ][ $row['post_id'] ] = true;
		}
		$refs = array_values(
			array_filter(
				$refs,
				static function ( $ref ) use ( $visible ) {
					return is_array( $ref ) && is_string( $ref['source_type'] ?? null ) && is_int( $ref['post_id'] ?? null )
					&& $ref['post_id'] === ( $ref['source_id'] ?? null ) && isset( $visible[ $ref['source_type'] ][ $ref['post_id'] ] );
				}
			)
		);
		if ( ! $refs ) {
			return array();
		}
		$agent['proposal_input']['evidence_refs'] = $refs;
		$agent['evidence_count']                  = count( $refs );
		return $agent;
	}

	private function filter_current_public_site_knowledge_results( array $results ): array {
		if ( ! function_exists( 'get_post' ) ) {
			return array();
		}

		return array_values(
			array_filter(
				$results,
				function ( $result ): bool {
					if ( ! is_array( $result ) || ! is_int( $result['post_id'] ?? null ) || $result['post_id'] < 1 ) {
						return false;
					}
					$post_id = $result['post_id'];
					$type    = $result['source_type'] ?? '';
					$post    = get_post( $post_id );
					if ( ! $post || $post_id !== ( $result['source_id'] ?? $post_id ) ) {
						return false;
					}
					if ( 'media' === $type ) {
						return 'attachment' === $post->post_type
							&& wp_attachment_is_image( $post_id )
							&& current_user_can( 'edit_post', $post_id );
					}

					return in_array( $type, array( 'post', 'page' ), true )
						&& $type === $post->post_type && 'publish' === $post->post_status
						&& '' === $post->post_password
						&& in_array( $type, $this->client->site_knowledge_post_types(), true );
				}
			)
		);
	}


	private function site_knowledge_source_passages( $value ): array {
		$passages    = array();
		$total_chars = 0;
		foreach ( array_slice( is_array( $value ) ? $value : array(), 0, 24 ) as $item ) {
			$text = trim( $this->bounded_text( (string) $item, 1200 ) );
			if ( '' === $text ) {
				continue;
			}
			$text_length = function_exists( 'mb_strlen' ) ? mb_strlen( $text ) : strlen( $text );
			if ( $total_chars + $text_length > 12000 ) {
				break;
			}
			$passages[]   = $text;
			$total_chars += $text_length;
		}

		return $passages;
	}
}
