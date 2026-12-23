<?php
/** Verifies the frozen default fixed-button ownership and coverage table. */

$root    = dirname( __DIR__ );
$path    = $root . '/docs/fixed-button-contract-table.json';
$decoded = is_file( $path ) ? json_decode( (string) file_get_contents( $path ), true ) : null;
$errors  = array();
$passes  = 0;

function npcink_fixed_button_check( bool $condition, string $message ): void {
	global $errors, $passes;
	if ( $condition ) {
		++$passes;
		echo "PASS: {$message}\n";
		return;
	}
	$errors[] = $message;
	fwrite( STDERR, "FAIL: {$message}\n" );
}

npcink_fixed_button_check( is_array( $decoded ), 'Fixed-button contract table is readable JSON' );
npcink_fixed_button_check( 'npcink_fixed_button_contract_table.v1' === (string) ( $decoded['schema_version'] ?? '' ), 'Fixed-button table uses the v1 schema' );
npcink_fixed_button_check( 'npcink-abilities-toolkit' === (string) ( $decoded['canonical_workflow_owner'] ?? '' ), 'Toolkit remains the canonical workflow owner' );
npcink_fixed_button_check( 'npcink-governance-core' === (string) ( $decoded['governance_owner'] ?? '' ), 'Core remains the governance owner' );
npcink_fixed_button_check( 'npcink-ai-client-adapter' === (string) ( $decoded['external_client_owner'] ?? '' ), 'Adapter remains the external-client owner' );

$buttons      = is_array( $decoded['buttons'] ?? null ) ? $decoded['buttons'] : array();
$expected_ids = array( 'format_content', 'site_check', 'source_adaptation_review', 'publish_preflight', 'category_suggestions', 'tag_suggestions', 'internal_link_candidates', 'related_reading', 'article_image_alt', 'image_candidates', 'article_narration', 'article_audio_summary', 'image_compression', 'batch_alt_review', 'flagged_media_review' );
$actual_ids   = array();
$allowed_lanes = array( 'review_only', 'native_editor_commit', 'core_proposal_required', 'mixed_review_and_core_handoff' );
$allowed_parity = array( 'workflow_projection_proven', 'ability_parity_ready', 'ability_parity_ready_editor_commit_excluded', 'partial_contract_reuse' );

foreach ( $buttons as $button ) {
	$button_id = strtolower( preg_replace( '/[^a-z0-9_\-]/', '', (string) ( $button['button_id'] ?? '' ) ) );
	$actual_ids[] = $button_id;
	npcink_fixed_button_check( '' !== $button_id, 'Every fixed button has an id' );
	npcink_fixed_button_check( '' !== (string) ( $button['surface'] ?? '' ), "{$button_id} declares an owning surface" );
	npcink_fixed_button_check( ! empty( $button['source_contracts'] ) && is_array( $button['source_contracts'] ), "{$button_id} declares source contracts" );
	npcink_fixed_button_check( '' !== (string) ( $button['runtime_owner'] ?? '' ), "{$button_id} declares a runtime owner" );
	npcink_fixed_button_check( in_array( (string) ( $button['write_lane'] ?? '' ), $allowed_lanes, true ), "{$button_id} uses an allowed write lane" );
	npcink_fixed_button_check( '' !== (string) ( $button['handoff_owner'] ?? '' ), "{$button_id} declares a handoff owner" );
	npcink_fixed_button_check( in_array( (string) ( $button['adapter_parity_status'] ?? '' ), $allowed_parity, true ), "{$button_id} reports an honest Adapter parity status" );
	npcink_fixed_button_check( false === ( $button['direct_wordpress_write'] ?? null ), "{$button_id} prohibits direct Toolbox WordPress writes" );
	if ( 'image_compression' === $button_id ) {
		npcink_fixed_button_check(
			'core_proposal_required' === ( $button['write_lane'] ?? '' )
			&& 'npcink-ai-client-adapter_to_core' === ( $button['handoff_owner'] ?? '' )
			&& 'ability_parity_ready' === ( $button['adapter_parity_status'] ?? '' ),
			'Compression requires Adapter/Core review and does not inherit retired workflow parity'
		);
	}

	$source_file = $root . '/' . ltrim( (string) ( $button['source_file'] ?? '' ), '/' );
	$source      = is_file( $source_file ) ? file_get_contents( $source_file ) : false;
	npcink_fixed_button_check( false !== $source && false !== strpos( $source, (string) ( $button['source_marker'] ?? '' ) ), "{$button_id} source marker exists in production" );
}

sort( $actual_ids );
sort( $expected_ids );
npcink_fixed_button_check( $expected_ids === $actual_ids, 'The table covers exactly the fifteen fixed-button contracts' );
npcink_fixed_button_check(
	array( 'article_narration', 'article_audio_summary', 'batch_alt_review' ) === array_values( array_map( static fn( array $button ): string => (string) $button['button_id'], array_filter( $buttons, static fn( array $button ): bool => false === ( $button['default_visible'] ?? true ) ) ) ),
	'Audio and ALT compatibility contracts remain absent from the default menu'
);
npcink_fixed_button_check( 0 === count( array_filter( $buttons, static fn( array $button ): bool => 'workflow_projection_proven' === ( $button['adapter_parity_status'] ?? '' ) ) ), 'No remaining button claims full workflow projection parity' );

$editor_source_raw = file_get_contents( $root . '/assets/editor-content-support.js' );
npcink_fixed_button_check( false !== $editor_source_raw, 'Editor content-support main bundle is readable' );
$editor_source = false !== $editor_source_raw ? (string) $editor_source_raw : '';
$editor_support_php = file_get_contents( $root . '/includes/Editor_Content_Support.php' );
$editor_registered_parts = is_string( $editor_support_php ) && preg_match_all( '#assets/editor-content-support/([\w.-]+\.js)#', $editor_support_php, $editor_part_matches )
	? array_values( array_unique( $editor_part_matches[1] ) )
	: array();
$editor_disk_parts = array_map( 'basename', glob( $root . '/assets/editor-content-support/*.js' ) ?: array() );
sort( $editor_disk_parts );
$editor_sorted_registered_parts = $editor_registered_parts;
sort( $editor_sorted_registered_parts );
npcink_fixed_button_check( ! empty( $editor_registered_parts ) && $editor_disk_parts === $editor_sorted_registered_parts, 'Every editor content-support part on disk is registered in the enqueue chain, and every registered part exists on disk' );
foreach ( $editor_registered_parts as $editor_registered_part ) {
	$editor_source .= "\n" . (string) file_get_contents( $root . '/assets/editor-content-support/' . $editor_registered_part );
}
$editor_block  = preg_match( '/const flows = \[(.*?)\n\t\];/s', $editor_source, $editor_match ) ? $editor_match[1] : '';
preg_match_all( "/\n\s*intent:\s*'([^']+)'/", $editor_block, $editor_intents );
$editor_table_count = count( array_filter( $buttons, static fn( array $button ): bool => 'editor_content_support' === ( $button['surface'] ?? '' ) ) );
npcink_fixed_button_check( $editor_table_count === count( array_unique( $editor_intents[1] ?? array() ) ), 'Every committed editor flow has one fixed-button contract row' );

$admin_source = file_get_contents( $root . '/includes/Admin_Page.php' );
$admin_block  = false !== $admin_source && preg_match( '/private function render_tool_cards.*?\$tools\s*=\s*array\((.*?)\n\t\t\);/s', $admin_source, $admin_match ) ? $admin_match[1] : '';
$admin_tool_blocks = preg_split( '/\n\s*\),\n\s*array\(/', trim( $admin_block ) ) ?: array();
$admin_execution_ids = array();
$admin_local_settings_ids = array();
foreach ( $admin_tool_blocks as $admin_tool_block ) {
	if ( 1 !== preg_match( "/'id'\s*=>\s*'([^']+)'/", $admin_tool_block, $admin_id_match ) ) {
		continue;
	}
	$admin_tool_id = (string) $admin_id_match[1];
	$admin_endpoint = 1 === preg_match( "/'endpoint'\s*=>\s*'([^']*)'/", $admin_tool_block, $admin_endpoint_match )
		? (string) $admin_endpoint_match[1]
		: '';
	// Compression uses a custom renderer, not the generic endpoint dispatcher.
	if ( 'media-batch-optimize' === $admin_tool_id && preg_match( "/'custom'\s*=>\s*'image_compression'/", $admin_tool_block ) ) {
		$admin_execution_ids[] = 'image_compression';
		continue;
	}
	if ( '' === $admin_endpoint ) {
		$admin_local_settings_ids[] = $admin_tool_id;
		continue;
	}
	$admin_execution_ids[] = str_replace( '-', '_', $admin_tool_id );
}
$admin_table_ids = array_column( array_filter( $buttons, static fn( array $button ): bool => 'admin_image_handling' === ( $button['surface'] ?? '' ) ), 'button_id' );
sort( $admin_table_ids );
sort( $admin_execution_ids );
npcink_fixed_button_check( $admin_table_ids === $admin_execution_ids, 'Every executable Image Handling tool has one matching fixed-button contract row' );
npcink_fixed_button_check( array( 'image-settings' ) === $admin_local_settings_ids, 'Image Handling navigation links and local settings stay outside fixed-button runtime contracts' );

$adr = file_get_contents( $root . '/docs/decisions/ADR-008-freeze-fixed-button-and-generic-client-boundary.md' );
foreach ( array( 'No further broad ownership migration', 'External clients do not inherit this exception', 'consumer-conformance test', 'must not add a channel' ) as $marker ) {
	npcink_fixed_button_check( false !== $adr && false !== strpos( $adr, $marker ), "ADR-008 freezes boundary marker: {$marker}" );
}

if ( $errors ) {
	fwrite( STDERR, sprintf( "Fixed-button contracts failed: %d failure(s), %d pass(es).\n", count( $errors ), $passes ) );
	exit( 1 );
}

echo sprintf( "Fixed-button contracts passed: %d pass(es).\n", $passes );
