<?php
/**
 * Bounded local continuation for Cloud-owned site media recognition.
 *
 * @package Npcink_Toolbox
 */

namespace Npcink_Toolbox;

use WP_Error;

defined( 'ABSPATH' ) || exit;

final class Media_Recognition_Continuation {
	private const OPTION_NAME  = 'npcink_toolbox_media_recognition_continuation';
	private const LOCK_NAME    = 'npcink_toolbox_media_recognition_continuation_lock';
	private const CRON_HOOK    = 'npcink_toolbox_continue_media_recognition';
	private const MAX_RETRIES  = 3;
	private const MAX_PER_PAGE = 10;
	private const LOCK_TTL     = 600;

	private Provider_Client $client;

	public function __construct( Provider_Client $client ) {
		$this->client = $client;
	}

	public function register_hooks(): void {
		add_action( 'init', array( $this, 'ensure_schedule' ) );
		add_action( 'rest_api_init', array( $this, 'ensure_schedule' ) );
		add_action( self::CRON_HOOK, array( $this, 'process' ) );
		add_action( 'npcink_abilities_toolkit_media_file_version_changed', array( $this, 'queue_changed_attachment' ), 10, 2 );
	}


	public static function deactivate(): void {
		wp_clear_scheduled_hook( self::CRON_HOOK );
		delete_option( self::LOCK_NAME );
	}

	/** Restores one missing wakeup for an active continuation. */
	public function ensure_schedule(): void {
		if ( ! Toolbox_Request_Context::is_maintenance_request() ) {
			return;
		}

		$state = $this->status();
		if (
			! in_array( $state['state'], array( 'queued', 'processing', 'retrying' ), true )
			|| false !== wp_next_scheduled( self::CRON_HOOK )
			|| $this->lock_is_current()
		) {
			return;
		}

		$eligible_at = strtotime( (string) $state['next_eligible_at'] );
		$this->schedule( false !== $eligible_at && $eligible_at > time() ? $eligible_at - time() : 30 );
	}

	/** @return array<string,mixed> */
	public function status(): array {
		$state = get_option( self::OPTION_NAME, array() );
		return is_array( $state ) ? $this->normalize_state( $state ) : $this->default_state();
	}

	/** @return array<string,mixed>|WP_Error */
	public function start( array $input = array() ) {
		$current = $this->status();
		if ( in_array( $current['state'], array( 'awaiting_confirmation', 'queued', 'processing', 'retrying', 'paused' ), true ) ) {
			return $current;
		}
		$initiated_by = get_current_user_id();
		if ( $initiated_by <= 0 || ! current_user_can( 'upload_files' ) ) {
			return new WP_Error( 'npcink_toolbox_media_recognition_permission_denied', 'You do not have permission to start media recognition.' );
		}

		$state                     = $this->default_state();
		$state['plan_id']          = 'media_recognition_' . wp_generate_uuid4();
		$state['scope']            = 'full';
		$state['initiated_by']     = $initiated_by;
		$state['per_page']         = max( 1, min( self::MAX_PER_PAGE, absint( $input['per_page'] ?? self::MAX_PER_PAGE ) ) );
		$state['state']            = 'queued';
		$state['next_eligible_at'] = gmdate( 'c' );
		update_option( self::OPTION_NAME, $state, false );
		$this->schedule( 1 );

		return $state;
	}

	/** Records a changed attachment without starting recognition. */
	public function queue_changed_attachment( int $attachment_id, array $facts = array() ): void {
		if ( $attachment_id <= 0 ) {
			return;
		}
		$state = $this->status();
		if ( 'awaiting_confirmation' === $state['state'] && 'changed_attachments' === $state['scope'] ) {
			$state['attachment_ids'] = $this->normalize_attachment_ids( array_merge( $state['attachment_ids'], array( $attachment_id ) ) );
			update_option( self::OPTION_NAME, $state, false );
			return;
		}
		$active = in_array( $state['state'], array( 'queued', 'processing', 'retrying', 'paused' ), true );
		if ( $active ) {
			$state['pending_attachment_ids'] = $this->normalize_attachment_ids( array_merge( $state['pending_attachment_ids'], array( $attachment_id ) ) );
		} else {
			$state = $this->changed_attachments_state( array( $attachment_id ) );
		}
		update_option( self::OPTION_NAME, $state, false );
	}

	/** @return array<string,mixed>|WP_Error */
	public function confirm_changed_attachments() {
		$state = $this->status();
		if ( 'awaiting_confirmation' !== $state['state'] || 'changed_attachments' !== $state['scope'] ) {
			return $state;
		}
		$initiated_by = get_current_user_id();
		if ( $initiated_by <= 0 || ! current_user_can( 'upload_files' ) ) {
			return new WP_Error( 'npcink_toolbox_media_recognition_permission_denied', 'You do not have permission to confirm media recognition.' );
		}
		$state['initiated_by']        = $initiated_by;
		$state['confirmation_status'] = 'confirmed';
		$state['state']               = 'queued';
		$state['next_eligible_at']    = gmdate( 'c' );
		update_option( self::OPTION_NAME, $state, false );
		$this->schedule( 1 );
		return $state;
	}

	/** @return array<string,mixed>|WP_Error */
	public function resume() {
		$state = $this->status();
		if ( 'paused' !== $state['state'] ) {
			return $state;
		}
		$initiated_by = get_current_user_id();
		if ( $initiated_by <= 0 || ! current_user_can( 'upload_files' ) ) {
			return new WP_Error( 'npcink_toolbox_media_recognition_permission_denied', 'You do not have permission to resume media recognition.' );
		}

		if ( in_array( $state['pause_reason'], array( 'cloud_run_failed', 'cloud_run_error' ), true ) ) {
			// Only explicit recovery may submit a new batch after a terminal failure.
			$state['run_id'] = '';
		}
		if ( in_array( $state['pause_reason'], array( 'media_sync_failed', 'media_sync_error' ), true ) ) {
			$state['sync_run_id']    = '';
			$state['sync_documents'] = 0;
			$state['sync_counts']    = array();
		}
		$state['initiated_by']     = $initiated_by;
		$state['state']            = 'queued';
		$state['pause_reason']     = '';
		$state['retry_count']      = 0;
		$state['next_eligible_at'] = gmdate( 'c' );
		update_option( self::OPTION_NAME, $state, false );
		$this->schedule( 1 );

		return $state;
	}

	/** Serialize confirmed editor submissions with cron, never pass another user's run to the editor. */
	public function guard_editor_request( bool $submit, callable $resolve ) {
		$token = $submit ? $this->acquire_lock() : '';
		try {
			$state   = $this->status();
			$busy    = $submit ? '' === $token : $this->lock_is_current();
			$pending = array();
			if ( '' !== $state['run_id'] && ! in_array( $state['pause_reason'], array( 'cloud_run_failed', 'cloud_run_error' ), true ) ) {
				$pending = $state['submitted_fingerprints'];
				if ( ! $pending ) {
					// Pre-upgrade plans lack file identities. Do not guess a miss.
					$busy = true;
				}
			}
			return $resolve( $busy, $pending );
		} finally {
			if ( '' !== $token ) {
				$this->release_lock( $token );
			}
		}
	}

	public function process(): void {
		$state = $this->status();
		if ( ! in_array( $state['state'], array( 'queued', 'processing', 'retrying' ), true ) ) {
			return;
		}

		$eligible_at = strtotime( (string) $state['next_eligible_at'] );
		if ( false !== $eligible_at && $eligible_at > time() ) {
			$this->schedule( max( 1, $eligible_at - time() ) );
			return;
		}

		$lock_token = $this->acquire_lock();
		if ( '' === $lock_token ) {
			$this->schedule( 30 );
			return;
		}

		$previous_user_id = get_current_user_id();
		try {
			if ( $state !== $this->status() ) {
				return;
			}
			$initiated_by = absint( $state['initiated_by'] ?? 0 );
			if ( $initiated_by <= 0 ) {
				$this->pause_for_permission( $state );
				return;
			}
			wp_set_current_user( $initiated_by );
			if ( ! current_user_can( 'upload_files' ) ) {
				$this->pause_for_permission( $state );
				return;
			}
			$this->advance( $state );
		} finally {
			wp_set_current_user( $previous_user_id );
			$this->release_lock( $lock_token );
		}
	}

	/** @param array<string,mixed> $state */
	private function pause_for_permission( array $state ): void {
		$state['state']        = 'paused';
		$state['pause_reason'] = 'initiator_permission_revoked';
		update_option( self::OPTION_NAME, $state, false );
	}

	/** @param array<string,mixed> $state */
	private function advance( array $state ): void {
		if ( '' !== $state['sync_run_id'] || '' !== $state['run_id'] ) {
			$this->advance_cloud_run( $state );
			return;
		}

		$state['state']       = 'processing';
		$batch_attachment_ids = 'changed_attachments' === $state['scope']
			? array_slice( array_values( array_filter( $state['attachment_ids'], static fn( int $id ): bool => $id > absint( $state['next_cursor']['after_id'] ?? 0 ) ) ), 0, $state['per_page'] )
			: array();
		if ( 'changed_attachments' === $state['scope'] && empty( $batch_attachment_ids ) ) {
			$state['has_more'] = false;
			$state             = $this->commit_pending_batch( $state );
			update_option( self::OPTION_NAME, $state, false );
			return;
		}
		$result = $this->client->refresh_site_media_index_batch(
			array_filter(
				array(
					'after_id'       => absint( $state['next_cursor']['after_id'] ?? 0 ),
					'per_page'       => $state['per_page'],
					'upload_scope'   => $state['plan_id'],
					'attachment_ids' => $batch_attachment_ids,
				),
				static fn( $value, $key ): bool => 'attachment_ids' !== $key || ! empty( $value ),
				ARRAY_FILTER_USE_BOTH
			)
		);
		if ( is_wp_error( $result ) ) {
			if ( in_array( $result->get_error_code(), array( 'media_editor_pending', 'media_projection_pending' ), true ) ) {
				$state['next_eligible_at'] = gmdate( 'c', time() + 120 );
				update_option( self::OPTION_NAME, $state, false );
				$this->schedule( 120 );
				return;
			}
			if ( in_array( $result->get_error_code(), array( 'media_sync_receipt_missing', 'media_editor_unresolved' ), true ) ) {
				$state['retry_count'] = self::MAX_RETRIES - 1;
			}
			$this->retry_or_pause( $state, $result->get_error_code() );
			return;
		}

		$state['run_id']                       = sanitize_text_field( (string) ( $result['visual_evidence_run_id'] ?? $result['run_id'] ?? '' ) );
		$state['current_batch_attachment_ids'] = $batch_attachment_ids;
		$state['submitted_fingerprints']       = $result['submitted_fingerprints'] ?? array();
		$state['managed_media']                = ! empty( $result['managed_media'] );
		$state['has_more']                     = 'changed_attachments' === $state['scope']
			? count( array_filter( $state['attachment_ids'], static fn( int $id ): bool => $id > ( ! empty( $batch_attachment_ids ) ? max( $batch_attachment_ids ) : 0 ) ) ) > 0
			: ! empty( $result['has_more'] );
		$state['pending_counts']               = array(
			'processed' => absint( $result['indexed_items'] ?? 0 ),
			'qualified' => absint( $result['visual_evidence_reused_items'] ?? 0 ) + absint( $result['visual_evidence_recognized_items'] ?? 0 ),
			'skipped'   => absint( $result['screened_items'] ?? 0 ),
			'failed'    => 0,
		);
		$state['pending_cursor']               = array(
			'after_id' => ! empty( $batch_attachment_ids ) ? max( $batch_attachment_ids ) : absint( $result['next_cursor']['after_id'] ?? $state['next_cursor']['after_id'] ),
		);

		if ( ! empty( $result['sync_run_id'] ) ) {
			$state['sync_run_id']    = $result['sync_run_id'];
			$state['sync_documents'] = $state['pending_counts']['processed'];
		}
		if ( '' !== $state['run_id'] || '' !== $state['sync_run_id'] ) {
			$state['state'] = 'processing';
		} else {
			$state = $this->commit_pending_batch( $state );
		}
		$state['retry_count']      = 0;
		$state['pause_reason']     = '';
		$state['next_eligible_at'] = '';
		update_option( self::OPTION_NAME, $state, false );
		if ( in_array( $state['state'], array( 'queued', 'processing' ), true ) ) {
			$this->schedule( 'processing' === $state['state'] ? 30 : 15 );
		}
	}

	/** @param array<string,mixed> $state */
	private function advance_cloud_run( array $state ): void {
		$syncing = '' !== $state['sync_run_id'];
		$run_id  = $syncing ? $state['sync_run_id'] : $state['run_id'];
		$run     = function_exists( 'npcink_cloud_addon_get_toolbox_runtime_run' )
			? npcink_cloud_addon_get_toolbox_runtime_run( $run_id, 'media_recognition_poll' )
			: new WP_Error( 'cloud_runtime_unavailable', 'Cloud runtime facade unavailable.' );
		if ( is_wp_error( $run ) ) {
			$this->retry_or_pause( $state, 'poll_' . $run->get_error_code() );
			return;
		}

		$run_data = is_array( $run['data'] ?? null ) ? $run['data'] : $run;
		if ( ( $run_data['run_id'] ?? $run_id ) !== $run_id || ( $run['run_id'] ?? $run_id ) !== $run_id ) {
			$this->retry_or_pause( $state, 'media_recognition_run_mismatch' );
			return;
		}
		$remote_state = sanitize_key( (string) ( $run_data['status'] ?? '' ) );
		if ( ! in_array( $remote_state, array( 'completed', 'succeeded', 'failed', 'error', 'skipped' ), true ) ) {
			$state['state'] = 'processing';
			update_option( self::OPTION_NAME, $state, false );
			$this->schedule( 30 );
			return;
		}
		if ( in_array( $remote_state, array( 'failed', 'error' ), true ) ) {
			$state['retry_count'] = self::MAX_RETRIES - 1;
			$this->retry_or_pause( $state, ( $syncing ? 'media_sync_' : 'cloud_run_' ) . $remote_state );
			return;
		}

		$result = function_exists( 'npcink_cloud_addon_get_toolbox_runtime_run_result' )
			? npcink_cloud_addon_get_toolbox_runtime_run_result( $run_id, 'media_recognition_result' )
			: new WP_Error( 'cloud_runtime_result_unavailable', 'Cloud runtime result facade unavailable.' );
		if ( is_wp_error( $result ) ) {
			$this->retry_or_pause( $state, 'result_' . $result->get_error_code() );
			return;
		}

		if ( $syncing ) {
			$data    = $result['data'] ?? $result;
			$receipt = $data['result'] ?? array();
			$sync    = $receipt['sync'] ?? array();
			if ( ( $result['run_id'] ?? $run_id ) !== $run_id || ( $data['run_id'] ?? $run_id ) !== $run_id || ( $receipt['run_id'] ?? null ) !== $run_id
				|| 'site_knowledge_sync.v1' !== ( $receipt['contract_version'] ?? null ) || 'completed' !== ( $receipt['status'] ?? null )
				|| 'refresh' !== ( $sync['sync_mode'] ?? null ) || 0 !== ( $sync['failed_documents'] ?? null ) || 0 !== ( $sync['skipped_documents'] ?? null )
				|| ! is_int( $sync['indexed_documents'] ?? null ) || $sync['indexed_documents'] < 0
				|| ! is_int( $sync['unchanged_documents'] ?? null ) || $sync['unchanged_documents'] < 0
				|| $state['sync_documents'] !== $sync['indexed_documents'] + $sync['unchanged_documents'] ) {
				$this->retry_or_pause( $state, 'media_sync_receipt_invalid' );
				return;
			}
			$this->finish_cloud_batch( $state );
			return;
		}

		$evidence = $this->result_evidence( $result );
		if ( is_wp_error( $evidence ) ) {
			$this->retry_or_pause( $state, $evidence->get_error_code() );
			return;
		}
		$counts     = $this->result_counts( $evidence );
		$ids        = $this->normalize_attachment_ids( array_column( (array) ( $evidence['items'] ?? array() ), 'attachment_id' ) );
		$submitted  = array_keys( $state['submitted_fingerprints'] );
		$expected   = $submitted ?: $state['current_batch_attachment_ids'];
		$projection = $evidence['site_knowledge_projection'] ?? null;
		if ( ( $result['data']['run_id'] ?? $state['run_id'] ) !== $state['run_id']
			|| ( $result['run_id'] ?? $state['run_id'] ) !== $state['run_id']
			|| ( $evidence['run_id'] ?? ( $submitted ? '' : $state['run_id'] ) ) !== $state['run_id']
			|| ! $ids || count( $ids ) !== count( $evidence['items'] )
			|| ( $expected && array_diff( $ids, $expected ) )
			|| ( ! $expected && ( min( $ids ) <= $state['next_cursor']['after_id'] || max( $ids ) > $state['pending_cursor']['after_id'] ) )
			|| ( $submitted && array_sum( $counts ) !== count( $submitted ) )
			|| ( ( $state['managed_media'] || null !== $projection ) && (
				'completed' !== ( $projection['status'] ?? '' )
				|| ! is_int( $projection['indexed_documents'] ?? null ) || $projection['indexed_documents'] < 0
				|| ! is_int( $projection['unchanged_documents'] ?? null ) || $projection['unchanged_documents'] < 0
				|| count( $ids ) !== $projection['indexed_documents'] + $projection['unchanged_documents']
			) ) ) {
			$this->retry_or_pause( $state, 'media_recognition_projection_invalid' );
			return;
		}
		if ( ! $state['managed_media'] ) {
			// Legacy sites still need the Addon's independently verified public metadata.
			$sync = $this->client->refresh_site_media_index_batch(
				array(
					'per_page'               => $state['per_page'],
					'attachment_ids'         => $ids,
					'submitted_fingerprints' => $state['submitted_fingerprints'],
					'image_context_evidence' => $evidence,
				)
			);
			if ( is_wp_error( $sync ) || count( $ids ) !== ( $sync['indexed_items'] ?? null ) || ! empty( $sync['visual_evidence_run_id'] ) || empty( $sync['sync_run_id'] ) ) {
				$state['retry_count'] = self::MAX_RETRIES - 1;
				$this->retry_or_pause( $state, is_wp_error( $sync ) ? 'dispatch_' . $sync->get_error_code() : 'media_recognition_result_replay_invalid' );
				return;
			}
			$state['sync_run_id']    = $sync['sync_run_id'];
			$state['sync_documents'] = count( $ids );
		}
		$state['sync_counts'] = $counts;
		if ( '' !== $state['sync_run_id'] ) {
			$state['state']       = 'processing';
			$state['retry_count'] = 0;
			update_option( self::OPTION_NAME, $state, false );
			$this->schedule( 30 );
			return;
		}
		$this->finish_cloud_batch( $state );
	}

	private function finish_cloud_batch( array $state ): void {
		foreach ( array( 'qualified', 'skipped', 'failed' ) as $key ) {
			$state['pending_counts'][ $key ] += absint( $state['sync_counts'][ $key ] ?? 0 );
		}
		$state['sync_counts']      = array();
		$state['sync_run_id']      = '';
		$state['sync_documents']   = 0;
		$state['run_id']           = '';
		$state                     = $this->commit_pending_batch( $state );
		$state['retry_count']      = 0;
		$state['pause_reason']     = '';
		$state['next_eligible_at'] = '';
		update_option( self::OPTION_NAME, $state, false );
		if ( 'queued' === $state['state'] ) {
			$this->schedule( 15 );
		}
	}

	/** @param array<string,mixed> $state @return array<string,mixed> */
	private function commit_pending_batch( array $state ): array {
		foreach ( array( 'processed', 'qualified', 'skipped', 'failed' ) as $key ) {
			$state[ $key ] += absint( $state['pending_counts'][ $key ] ?? 0 );
		}
		$state['next_cursor']                  = $state['pending_cursor'];
		$state['pending_counts']               = $this->empty_counts();
		$state['current_batch_attachment_ids'] = array();
		$state['submitted_fingerprints']       = array();
		$state['managed_media']                = false;
		$state['state']                        = ! empty( $state['has_more'] ) ? 'queued' : 'complete';
		if ( 'complete' === $state['state'] && ! empty( $state['pending_attachment_ids'] ) ) {
			$state = $this->changed_attachments_state( $state['pending_attachment_ids'] );
		}
		return $state;
	}

	/** @param array<string,mixed> $state */
	private function retry_or_pause( array $state, string $reason ): void {
		++$state['retry_count'];
		++$state['failed'];
		$state['pause_reason'] = sanitize_key( $reason );
		if ( $state['retry_count'] >= self::MAX_RETRIES ) {
			$state['state'] = 'paused';
			update_option( self::OPTION_NAME, $state, false );
			return;
		}

		$state['state']            = 'retrying';
		$state['next_eligible_at'] = gmdate( 'c', time() + 300 );
		update_option( self::OPTION_NAME, $state, false );
		$this->schedule( 300 );
	}

	private function schedule( int $delay ): void {
		if ( false === wp_next_scheduled( self::CRON_HOOK ) ) {
			wp_schedule_single_event( time() + max( 1, $delay ), self::CRON_HOOK );
		}
	}

	private function acquire_lock(): string {
		$lock = $this->normalized_lock();
		if ( ! empty( $lock ) && $lock['acquired_at'] < time() - self::LOCK_TTL ) {
			delete_option( self::LOCK_NAME );
		}

		$token = wp_generate_uuid4();
		return add_option(
			self::LOCK_NAME,
			array(
				'token'       => $token,
				'acquired_at' => time(),
			),
			'',
			false
		) ? $token : '';
	}

	private function lock_is_current(): bool {
		$lock = $this->normalized_lock();
		return ! empty( $lock ) && $lock['acquired_at'] >= time() - self::LOCK_TTL;
	}

	private function release_lock( string $token ): void {
		$lock = $this->normalized_lock();
		if ( ! empty( $lock ) && hash_equals( $lock['token'], $token ) ) {
			delete_option( self::LOCK_NAME );
		}
	}

	/** @return array{token:string,acquired_at:int}|array{} */
	private function normalized_lock(): array {
		$lock = get_option( self::LOCK_NAME, array() );
		if ( ! is_array( $lock ) || '' === (string) ( $lock['token'] ?? '' ) || 0 >= absint( $lock['acquired_at'] ?? 0 ) ) {
			return array();
		}
		return array(
			'token'       => (string) $lock['token'],
			'acquired_at' => absint( $lock['acquired_at'] ),
		);
	}

	/** @param array<string,mixed> $response @return array<string,mixed>|WP_Error */
	private function result_evidence( array $response ) {
		$result = is_array( $response['data']['result'] ?? null ) ? $response['data']['result'] : ( is_array( $response['result'] ?? null ) ? $response['result'] : array() );
		if (
			! is_array( $result['items'] ?? null )
			|| 'image_context_evidence.v1' !== (string) ( $result['contract_version'] ?? '' )
			|| 'image_context_evidence' !== (string) ( $result['artifact_type'] ?? '' )
			|| 'suggestion_only' !== (string) ( $result['write_posture'] ?? '' )
			|| false !== ( $result['direct_wordpress_write'] ?? null )
		) {
			return new WP_Error( 'media_recognition_result_contract_invalid', 'Cloud returned an incompatible media recognition result.' );
		}

		foreach ( $result['items'] as $item ) {
			$id = $item['attachment_id'] ?? null;
			if ( ( ! is_int( $id ) && ! is_string( $id ) ) || (int) $id <= 0 || (string) (int) $id !== (string) $id ) {
				return new WP_Error( 'media_recognition_attachment_invalid', 'Invalid media receipt attachment.' );
			}
		}
		$progress = $result['progress'] ?? array();
		if ( ! is_array( $progress ) ) {
			return new WP_Error( 'media_recognition_progress_invalid', 'Invalid media progress.' );
		}
		foreach ( array( 'skipped_items', 'failed_items' ) as $key ) {
			if ( array_key_exists( $key, $progress ) && ( ! is_int( $progress[ $key ] ) || $progress[ $key ] < 0 ) ) {
				return new WP_Error( 'media_recognition_progress_invalid', 'Invalid media progress.' );
			}
		}
		$total = array_sum( $this->result_counts( $result ) );
		foreach ( array(
			'total_items'      => $total,
			'processed_items'  => $total,
			'successful_items' => count( $result['items'] ),
		) as $key => $expected ) {
			if ( array_key_exists( $key, $progress ) && $progress[ $key ] !== $expected ) {
				return new WP_Error( 'media_recognition_progress_invalid', 'Mismatched media progress.' );
			}
		}
		return $result;
	}

	/** @param array<string,mixed> $result @return array{qualified:int,skipped:int,failed:int} */
	private function result_counts( array $result ): array {
		return array(
			'qualified' => count( $result['items'] ),
			'skipped'   => $result['progress']['skipped_items'] ?? 0,
			'failed'    => $result['progress']['failed_items'] ?? 0,
		);
	}

	/** @return array<string,mixed> */
	private function default_state(): array {
		return array(
			'plan_id'                      => '',
			'stable_order'                 => 'id_asc',
			'next_cursor'                  => array( 'after_id' => 0 ),
			'scope'                        => 'full',
			'confirmation_status'          => 'not_required',
			'attachment_ids'               => array(),
			'pending_attachment_ids'       => array(),
			'current_batch_attachment_ids' => array(),
			'pending_cursor'               => array( 'after_id' => 0 ),
			'managed_media'                => false,
			'submitted_fingerprints'       => array(),
			'pending_counts'               => $this->empty_counts(),
			'initiated_by'                 => 0,
			'run_id'                       => '',
			'sync_run_id'                  => '',
			'sync_documents'               => 0,
			'sync_counts'                  => array(),
			'state'                        => 'idle',
			'processed'                    => 0,
			'failed'                       => 0,
			'skipped'                      => 0,
			'qualified'                    => 0,
			'retry_count'                  => 0,
			'next_eligible_at'             => '',
			'pause_reason'                 => '',
			'per_page'                     => self::MAX_PER_PAGE,
			'has_more'                     => false,
		);
	}

	/** @param array<string,mixed> $state @return array<string,mixed> */
	private function normalize_state( array $state ): array {
		$next_cursor    = is_array( $state['next_cursor'] ?? null ) ? $state['next_cursor'] : array();
		$pending_cursor = is_array( $state['pending_cursor'] ?? null ) ? $state['pending_cursor'] : array();
		$pending_counts = is_array( $state['pending_counts'] ?? null ) ? $state['pending_counts'] : array();
		return array_merge(
			$this->default_state(),
			array(
				'plan_id'                      => sanitize_text_field( (string) ( $state['plan_id'] ?? '' ) ),
				'scope'                        => 'changed_attachments' === sanitize_key( (string) ( $state['scope'] ?? '' ) ) ? 'changed_attachments' : 'full',
				'confirmation_status'          => sanitize_key( (string) ( $state['confirmation_status'] ?? 'not_required' ) ),
				'attachment_ids'               => $this->normalize_attachment_ids( $state['attachment_ids'] ?? array() ),
				'pending_attachment_ids'       => $this->normalize_attachment_ids( $state['pending_attachment_ids'] ?? array() ),
				'managed_media'                => true === ( $state['managed_media'] ?? false ),
				'submitted_fingerprints'       => is_array( $state['submitted_fingerprints'] ?? null ) ? $state['submitted_fingerprints'] : array(),
				'current_batch_attachment_ids' => $this->normalize_attachment_ids( $state['current_batch_attachment_ids'] ?? array() ),
				'initiated_by'                 => absint( $state['initiated_by'] ?? 0 ),
				'stable_order'                 => 'id_asc',
				'next_cursor'                  => array( 'after_id' => absint( $next_cursor['after_id'] ?? 0 ) ),
				'pending_cursor'               => array( 'after_id' => absint( $pending_cursor['after_id'] ?? $next_cursor['after_id'] ?? 0 ) ),
				'pending_counts'               => array(
					'processed' => absint( $pending_counts['processed'] ?? 0 ),
					'qualified' => absint( $pending_counts['qualified'] ?? 0 ),
					'skipped'   => absint( $pending_counts['skipped'] ?? 0 ),
					'failed'    => absint( $pending_counts['failed'] ?? 0 ),
				),
				'sync_run_id'                  => sanitize_text_field( (string) ( $state['sync_run_id'] ?? '' ) ),
				'sync_counts'                  => is_array( $state['sync_counts'] ?? null ) ? $state['sync_counts'] : array(),
				'sync_documents'               => absint( $state['sync_documents'] ?? 0 ),
				'run_id'                       => sanitize_text_field( (string) ( $state['run_id'] ?? '' ) ),
				'state'                        => sanitize_key( (string) ( $state['state'] ?? 'idle' ) ),
				'processed'                    => absint( $state['processed'] ?? 0 ),
				'failed'                       => absint( $state['failed'] ?? 0 ),
				'skipped'                      => absint( $state['skipped'] ?? 0 ),
				'qualified'                    => absint( $state['qualified'] ?? 0 ),
				'retry_count'                  => min( self::MAX_RETRIES, absint( $state['retry_count'] ?? 0 ) ),
				'next_eligible_at'             => sanitize_text_field( (string) ( $state['next_eligible_at'] ?? '' ) ),
				'pause_reason'                 => sanitize_key( (string) ( $state['pause_reason'] ?? '' ) ),
				'per_page'                     => max( 1, min( self::MAX_PER_PAGE, absint( $state['per_page'] ?? self::MAX_PER_PAGE ) ) ),
				'has_more'                     => ! empty( $state['has_more'] ),
			)
		);
	}

	/** @return array{processed:int,qualified:int,skipped:int,failed:int} */
	private function empty_counts(): array {
		return array(
			'processed' => 0,
			'qualified' => 0,
			'skipped'   => 0,
			'failed'    => 0,
		);
	}

	/** @param array<int,int> $attachment_ids @return array<string,mixed> */
	private function changed_attachments_state( array $attachment_ids ): array {
		$state                        = $this->default_state();
		$state['plan_id']             = 'media_changes_' . wp_generate_uuid4();
		$state['scope']               = 'changed_attachments';
		$state['attachment_ids']      = $this->normalize_attachment_ids( $attachment_ids );
		$state['confirmation_status'] = 'awaiting_confirmation';
		$state['state']               = 'awaiting_confirmation';
		return $state;
	}

	/** @param mixed $ids @return array<int,int> */
	private function normalize_attachment_ids( $ids ): array {
		$normalized = array_values( array_unique( array_filter( array_map( 'absint', is_array( $ids ) ? $ids : array() ) ) ) );
		sort( $normalized, SORT_NUMERIC );
		return $normalized;
	}
}
