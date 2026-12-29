<?php
/** Focused behavior checks for historical media batches, restore and cleanup. */

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/wp-stub/' );
}

class WP_Error {
	private string $code;
	public function __construct( string $code ) { $this->code = $code; }
	public function get_error_code(): string { return $this->code; }
}

function __( $text, $domain = null ) { return $text; }
function absint( $value ): int { return abs( (int) $value ); }
function sanitize_key( string $value ): string { return preg_replace( '/[^a-z0-9_-]/', '', strtolower( $value ) ) ?? ''; }
function sanitize_text_field( string $value ): string { return trim( $value ); }
function is_wp_error( $value ): bool { return $value instanceof WP_Error; }
function get_option( string $name, $default = false ) { return $GLOBALS['batch_options'][ $name ] ?? $default; }
function update_option( string $name, $value ): bool { $GLOBALS['batch_options'][ $name ] = $value; return true; }

$GLOBALS['batch_filters'] = array();
$GLOBALS['batch_ability_calls'] = array();
$GLOBALS['batch_cleanup_expired'] = 2;
$GLOBALS['batch_cleanup_commits'] = 0;
function add_filter( string $hook, callable $callback ): void { $GLOBALS['batch_filters'][ $hook ] = $callback; }
function remove_filter( string $hook, callable $callback ): void {
	if ( ( $GLOBALS['batch_filters'][ $hook ] ?? null ) === $callback ) unset( $GLOBALS['batch_filters'][ $hook ] );
}
function npcink_abilities_toolkit_get_registered(): array {
	return array(
		'npcink-abilities-toolkit/restore-media-backup' => array(
			'execute_callback' => static function ( array $input ) {
				$GLOBALS['batch_ability_calls'][] = array( 'restore', $input );
				if ( 'backup-' . $input['attachment_id'] !== $input['backup_id'] ) return new WP_Error( 'test_restore_backup_id_mismatch' );
				return array( 'restored' => true );
			},
		),
		'npcink-abilities-toolkit/cleanup-media-backups' => array(
			'execute_callback' => static function ( array $input ) {
				$GLOBALS['batch_ability_calls'][] = array( 'cleanup', $input );
				if ( ! empty( $input['dry_run'] ) ) {
					return array( 'retention_days' => 30, 'expired' => (int) $GLOBALS['batch_cleanup_expired'], 'removed' => 0, 'dry_run' => true );
				}
				$filter = $GLOBALS['batch_filters']['npcink_abilities_toolkit_write_commit_allowed'] ?? null;
				if ( ! is_callable( $filter ) || ! $filter( false, 'npcink-abilities-toolkit/cleanup-media-backups' ) ) return new WP_Error( 'test_cleanup_scope_failed' );
				++$GLOBALS['batch_cleanup_commits'];
				return array( 'retention_days' => 30, 'expired' => (int) $GLOBALS['batch_cleanup_expired'], 'removed' => (int) $GLOBALS['batch_cleanup_expired'], 'dry_run' => false );
			},
		),
	);
}

function batch_assert( bool $condition, string $message ): void {
	if ( ! $condition ) { fwrite( STDERR, "FAIL: {$message}\n" ); exit( 1 ); }
	echo "PASS: {$message}\n";
}

require_once dirname( __DIR__ ) . '/includes/Media_Optimization_Batches.php';
$service = new \Npcink_Toolbox\Media_Optimization_Batches();
foreach ( array( 'build_manifest', 'create', 'confirm', 'complete_item' ) as $method ) {
	batch_assert( ! method_exists( $service, $method ), 'Retired write method absent: ' . $method );
}
batch_assert( is_wp_error( $service->current() ) && ! $GLOBALS['batch_ability_calls'], 'Empty history does not call Toolkit.' );
$success_batch = array(
	'batch_id' => 'media_opt_fixture',
	'status'   => 'completed',
	'items'    => array(
		array( 'attachment_id' => 41, 'status' => 'completed', 'replacement_id' => 'replacement-41', 'backup_id' => 'backup-41', 'restore_status' => 'available', 'filesize_bytes' => 1000, 'bytes_after' => 500 ),
		array( 'attachment_id' => 42, 'status' => 'skipped' ),
	),
);
update_option( 'npcink_toolbox_media_optimization_batches', array( $success_batch ) );
batch_assert( is_wp_error( $service->restore_item( 'media_opt_fixture', 42 ) ) && ! $GLOBALS['batch_ability_calls'], 'Skipped items cannot trigger a restore.' );
$current = ( new \Npcink_Toolbox\Media_Optimization_Batches() )->current();
batch_assert( $success_batch['batch_id'] === $current['batch_id'], 'A fresh service instance resumes from the latest persisted batch.' );
$restored = $service->restore_item( $success_batch['batch_id'], 41 );
batch_assert( is_array( $restored ) && 'restored' === $restored['items'][0]['restore_status'], 'A completed batch item can be restored through the existing Toolkit ability.' );
batch_assert( 'backup-41' === (string) ( $GLOBALS['batch_ability_calls'][ count( $GLOBALS['batch_ability_calls'] ) - 1 ][1]['backup_id'] ?? '' ), 'Batch restore passes the exact Toolkit backup identifier rather than the replacement history identifier.' );
batch_assert( 500 === $restored['summary']['bytes_saved'] && 1 === $restored['summary']['skipped'], 'History retains saved bytes and skipped items.' );
$restored_again = $service->restore_item( $success_batch['batch_id'], 41 );
batch_assert( is_array( $restored_again ) && 'restored' === $restored_again['items'][0]['restore_status'], 'Repeated restore is idempotent.' );
batch_assert( empty( $GLOBALS['batch_filters'] ), 'Request-scoped Toolkit write authorization is always removed.' );

$unconfirmed_cleanup = $service->cleanup_backups( array( 'confirm' => false, 'preview_verified' => false, 'preview_expired' => 2 ) );
batch_assert( is_wp_error( $unconfirmed_cleanup ) && 'npcink_toolbox_media_backup_cleanup_unconfirmed' === $unconfirmed_cleanup->get_error_code(), 'Backup cleanup rejects requests without explicit confirmation.' );
$GLOBALS['batch_cleanup_expired'] = 3;
$stale_cleanup = $service->cleanup_backups( array( 'confirm' => true, 'preview_verified' => true, 'preview_expired' => 2 ) );
batch_assert( is_wp_error( $stale_cleanup ) && 'npcink_toolbox_media_backup_cleanup_stale' === $stale_cleanup->get_error_code(), 'Backup cleanup rejects a stale preview count before execution.' );
$GLOBALS['batch_cleanup_expired'] = 2;
$cleanup = $service->cleanup_backups( array( 'confirm' => true, 'preview_verified' => true, 'preview_expired' => 2 ) );
batch_assert( is_array( $cleanup ) && false === (bool) ( $cleanup['dry_run'] ?? true ) && 2 === (int) ( $cleanup['removed'] ?? 0 ), 'Confirmed backup cleanup delegates execution to Toolkit after a fresh preview.' );
$cleanup_call = $GLOBALS['batch_ability_calls'][ count( $GLOBALS['batch_ability_calls'] ) - 1 ][1] ?? array();
batch_assert( 'toolbox-media-backup-cleanup-' . gmdate( 'Ymd' ) === (string) ( $cleanup_call['idempotency_key'] ?? '' ), 'Backup cleanup uses a stable daily idempotency key.' );
batch_assert( empty( $GLOBALS['batch_filters'] ), 'Backup cleanup removes its request-scoped Toolkit authorization filter.' );
$cleanup_again = $service->cleanup_backups( array( 'confirm' => true, 'preview_verified' => true, 'preview_expired' => 2 ) );
batch_assert( is_array( $cleanup_again ) && 2 === (int) ( $cleanup_again['removed'] ?? 0 ) && 2 === $GLOBALS['batch_cleanup_commits'], 'Repeated backup cleanup confirmation remains safe for the idempotent Toolkit ability.' );

echo "OK: media optimization batch behavior\n";
