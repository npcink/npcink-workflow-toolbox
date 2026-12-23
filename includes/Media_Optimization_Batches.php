<?php
/**
 * Read and restore historical media batches; no new optimization runs.
 *
 * @package Npcink_Toolbox
 */

namespace Npcink_Toolbox;

use WP_Error;

defined( 'ABSPATH' ) || exit;

final class Media_Optimization_Batches {
	public const CONTRACT_VERSION     = 'toolbox_media_optimization_batch.v1';
	private const OPTION_NAME         = 'npcink_toolbox_media_optimization_batches';
	private const RESTORE_ABILITY_ID  = 'npcink-abilities-toolkit/restore-media-backup';
	private const CLEANUP_ABILITY_ID  = 'npcink-abilities-toolkit/cleanup-media-backups';
	private const MAX_BATCHES         = 20;

	/** @return array<string,mixed>|WP_Error */
	public function current() {
		$batches = $this->all();
		if ( empty( $batches ) ) {
			return $this->error( 'npcink_toolbox_media_batch_not_found', 'No media optimization history is available.', 404 );
		}
		$batch   = $this->with_summary( $batches[0] );
		$cleanup = $this->run_registered_ability(
			'npcink-abilities-toolkit/cleanup-media-backups',
			array(
				'dry_run' => true,
				'commit'  => false,
			)
		);
		if ( is_array( $cleanup ) ) {
			$batch['backup_cleanup_preview'] = array(
				'expired'                 => absint( $cleanup['expired'] ?? 0 ),
				'retention_days'          => absint( $cleanup['retention_days'] ?? 30 ),
				'current_media_preserved' => true,
			);
		}
		return $batch;
	}

	/** @return array<string,mixed>|WP_Error */
	public function preview_backup_cleanup() {
		return $this->run_registered_ability(
			self::CLEANUP_ABILITY_ID,
			array(
				'dry_run' => true,
				'commit'  => false,
			)
		);
	}

	/** @return array<string,mixed>|WP_Error */
	public function cleanup_backups( array $payload ) {
		if ( true !== ( $payload['confirm'] ?? null ) || true !== ( $payload['preview_verified'] ?? null ) ) {
			return $this->error( 'npcink_toolbox_media_backup_cleanup_unconfirmed', 'Review and confirm the expired backup cleanup before continuing.', 409 );
		}
		$preview = $this->preview_backup_cleanup();
		if ( is_wp_error( $preview ) ) {
			return $preview;
		}
		if ( absint( $payload['preview_expired'] ?? -1 ) !== absint( $preview['expired'] ?? 0 ) ) {
			return $this->error( 'npcink_toolbox_media_backup_cleanup_stale', 'The expired backup preview changed. Refresh it before confirming cleanup.', 409 );
		}
		$authorize = static fn( bool $allowed, string $ability_id ): bool => self::CLEANUP_ABILITY_ID === $ability_id ? true : $allowed;
		add_filter( 'npcink_abilities_toolkit_write_commit_allowed', $authorize, 10, 2 );
		try {
			return $this->run_registered_ability(
				self::CLEANUP_ABILITY_ID,
				array(
					'dry_run'         => false,
					'commit'          => true,
					'idempotency_key' => 'toolbox-media-backup-cleanup-' . gmdate( 'Ymd' ),
				)
			);
		} finally {
			remove_filter( 'npcink_abilities_toolkit_write_commit_allowed', $authorize, 10 );
		}
	}

	/** @return array<string,mixed>|WP_Error */
	public function restore_item( string $batch_id, int $attachment_id ) {
		$batch = $this->find( $batch_id );
		if ( is_wp_error( $batch ) ) {
			return $batch;
		}
		$index = $this->item_index( $batch, $attachment_id );
		if ( $index < 0 ) {
			return $this->error( 'npcink_toolbox_media_batch_item_not_found', 'The image is not part of this optimization batch.', 404 );
		}
		$item = $batch['items'][ $index ];
		if ( 'restored' === (string) ( $item['restore_status'] ?? '' ) ) {
			return $batch;
		}
		if ( 'completed' !== (string) ( $item['status'] ?? '' ) || empty( $item['replacement_id'] ) ) {
			return $this->error( 'npcink_toolbox_media_batch_restore_unavailable', 'This image does not have a completed optimization to restore.', 409 );
		}
		$input   = array(
			'attachment_id'        => $attachment_id,
			'backup_id'            => (string) $item['backup_id'],
			'target_conflict_mode' => 'fail',
			'idempotency_key'      => 'toolbox-batch-restore-' . sanitize_key( $batch_id ) . '-' . $attachment_id,
			'dry_run'              => true,
			'commit'               => false,
		);
		$preview = $this->run_registered_ability( self::RESTORE_ABILITY_ID, $input );
		if ( is_wp_error( $preview ) ) {
			return $preview;
		}
		$authorize = static fn( bool $allowed, string $ability_id ): bool => self::RESTORE_ABILITY_ID === $ability_id ? true : $allowed;
		add_filter( 'npcink_abilities_toolkit_write_commit_allowed', $authorize, 10, 2 );
		try {
			$input['dry_run'] = false;
			$input['commit']  = true;
			$result           = $this->run_registered_ability( self::RESTORE_ABILITY_ID, $input );
		} finally {
			remove_filter( 'npcink_abilities_toolkit_write_commit_allowed', $authorize, 10 );
		}
		if ( is_wp_error( $result ) ) {
			$item['restore_status']     = 'failed';
			$item['restore_error_code'] = sanitize_key( $result->get_error_code() );
		} else {
			$item['restore_status']  = 'restored';
			$item['restored_at_gmt'] = gmdate( 'c' );
		}
		$batch['items'][ $index ] = $item;
		$this->save_batch( $batch );
		return is_wp_error( $result ) ? $result : $this->with_summary( $batch );
	}

	/** @return array<int,array<string,mixed>> */
	public function all(): array {
		$value = get_option( self::OPTION_NAME, array() );
		return is_array( $value ) ? array_values( array_filter( $value, 'is_array' ) ) : array();
	}

	/** @return array<string,mixed>|WP_Error */
	public function find( string $batch_id ) {
		foreach ( $this->all() as $batch ) {
			if ( hash_equals( (string) ( $batch['batch_id'] ?? '' ), sanitize_text_field( $batch_id ) ) ) {
				return $this->with_summary( $batch );
			}
		}
		return $this->error( 'npcink_toolbox_media_batch_not_found', 'The media optimization batch was not found.', 404 );
	}

	private function run_registered_ability( string $ability_id, array $input ) {
		if ( ! function_exists( 'npcink_abilities_toolkit_get_registered' ) ) {
			return $this->error( 'npcink_toolbox_media_batch_toolkit_unavailable', 'Npcink Abilities Toolkit is required for media optimization.', 503 );
		}
		$registered = npcink_abilities_toolkit_get_registered();
		$callback   = $registered[ $ability_id ]['execute_callback'] ?? null;
		if ( ! is_callable( $callback ) ) {
			return $this->error( 'npcink_toolbox_media_batch_ability_unavailable', 'The requested Toolkit media ability is unavailable.', 503 );
		}
		$result = call_user_func( $callback, $input );
		return is_array( $result ) || is_wp_error( $result ) ? $result : $this->error( 'npcink_toolbox_media_batch_ability_invalid', 'The Toolkit returned an invalid media optimization result.', 502 );
	}

	private function item_index( array $batch, int $attachment_id ): int {
		foreach ( (array) ( $batch['items'] ?? array() ) as $index => $item ) {
			if ( $attachment_id === absint( is_array( $item ) ? ( $item['attachment_id'] ?? 0 ) : 0 ) ) {
				return (int) $index;
			}
		}
		return -1;
	}

	private function with_summary( array $batch ): array {
		$summary = array(
			'total'        => 0,
			'pending'      => 0,
			'success'      => 0,
			'skipped'      => 0,
			'failed'       => 0,
			'bytes_before' => 0,
			'bytes_after'  => 0,
			'bytes_saved'  => 0,
		);
		foreach ( (array) ( $batch['items'] ?? array() ) as $item ) {
			if ( ! is_array( $item ) ) {
				continue; }
			++$summary['total'];
			$status = (string) ( $item['status'] ?? 'pending' );
			$key    = 'completed' === $status ? 'success' : ( isset( $summary[ $status ] ) ? $status : 'pending' );
			++$summary[ $key ];
			if ( 'completed' === $status ) {
				$summary['bytes_before'] += absint( $item['filesize_bytes'] ?? 0 );
				$summary['bytes_after']  += absint( $item['bytes_after'] ?? 0 );
			}
		}
		$summary['bytes_saved']  = max( 0, $summary['bytes_before'] - $summary['bytes_after'] );
		$batch['summary']        = $summary;
		$batch['updated_at_gmt'] = gmdate( 'c' );
		return $batch;
	}

	private function save_batch( array $batch ): void {
		$batches = array_values( array_filter( $this->all(), static fn( $existing ) => (string) ( $existing['batch_id'] ?? '' ) !== (string) $batch['batch_id'] ) );
		array_unshift( $batches, $this->with_summary( $batch ) );
		update_option( self::OPTION_NAME, array_slice( $batches, 0, self::MAX_BATCHES ), false );
	}

	private function error( string $code, string $message, int $status ): WP_Error {
		return new WP_Error( $code, $message, array( 'status' => $status ) );
	}
}
