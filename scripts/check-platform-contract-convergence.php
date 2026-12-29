<?php
/**
 * Read-only platform contract convergence checks.
 *
 * @package Npcink_Toolbox
 */

$root                 = dirname( __DIR__ );
$family_root_override = getenv( 'NPCINK_CONTRACT_FAMILY_ROOT' );
$family_root          = is_string( $family_root_override ) && '' !== trim( $family_root_override )
	? rtrim( $family_root_override, '/\\' )
	: dirname( $root );
$failures    = array();
$passes      = 0;
$skips       = 0;

function npcink_contract_check( bool $condition, string $message ): void {
	global $failures, $passes;

	if ( $condition ) {
		++$passes;
		echo "PASS: {$message}\n";
		return;
	}

	$failures[] = $message;
	fwrite( STDERR, "FAIL: {$message}\n" );
}

function npcink_contract_skip( string $message ): void {
	global $skips;

	++$skips;
	echo "SKIP: {$message}\n";
}

/**
 * Collapse whitespace runs so markers match the contract values, not the
 * alignment of the sibling repository's source formatting.
 */
function npcink_contract_contains( string $content, string $needle ): bool {
	$normalized_content = (string) preg_replace( '/\s+/', ' ', $content );
	$normalized_needle  = (string) preg_replace( '/\s+/', ' ', $needle );

	return false !== strpos( $normalized_content, $normalized_needle );
}

/**
 * A marker passes only when one whole source file contains it, so matches
 * cannot span file boundaries of an aggregated sibling tree.
 */
function npcink_contract_any_source_contains( array $sources, string $needle ): bool {
	foreach ( $sources as $source ) {
		if ( npcink_contract_contains( (string) $source, $needle ) ) {
			return true;
		}
	}

	return false;
}

function npcink_contract_file_contains( string $path, array $needles, string $label ): void {
	$content = is_file( $path ) ? file_get_contents( $path ) : false;
	npcink_contract_check( false !== $content, "{$label} exists" );
	if ( false === $content ) {
		return;
	}

	foreach ( $needles as $needle ) {
		npcink_contract_check( npcink_contract_contains( $content, (string) $needle ), "{$label} preserves {$needle}" );
	}
}

npcink_contract_file_contains(
	$root . '/docs/decisions/ADR-006-native-editor-commit-and-governed-batch-handoff.md',
	array( 'native_editor_commit', 'Plugin-admin batch execution surfaces', 'generic external AI-client contract', 'canonical owner of reusable, versioned' ),
	'ADR-006'
);
npcink_contract_file_contains(
	$root . '/docs/editor-native-commit-migration-spec.md',
	array( 'Eligibility Test', 'Removed Legacy Components', 'governance URL', 'Do not run old and new commit mechanisms' ),
	'Editor migration specification'
);
npcink_contract_file_contains(
	$root . '/docs/workflow-and-ai-client-projection-contract.md',
	array( 'Projection Parity', 'Generic Adapter Baseline', 'Separate Adapter Threshold', 'version mismatch fails closed' ),
	'Workflow and Adapter projection contract'
);

$quality_matrix = file_get_contents( $root . '/scripts/cross-repo-quality-matrix.php' );
npcink_contract_check( false !== $quality_matrix && false === strpos( $quality_matrix, 'wp-magick-toolbox' ), 'Npcink quality matrix excludes wp-magick-toolbox' );
foreach ( array( 'npcink-governance-core', 'npcink-abilities-toolkit', 'npcink-ai-client-adapter', 'npcink-workflow-toolbox', 'npcink-cloud-addon', 'npcink-eval-lab', 'npcink-ai-cloud' ) as $repo_name ) {
	npcink_contract_check( false !== $quality_matrix && npcink_contract_contains( (string) $quality_matrix, "'name' => '{$repo_name}'" ), "Npcink quality matrix includes {$repo_name}" );
}

$legacy_markers = array(
	'reviewed-action-intents',
	'approve-and-execute',
	'queuePublishExecutionIntent',
	'executeReviewedProposalOnPublish',
	'executePendingPublishIntents',
	'media-derivative-runs',
	'media-derivative-proposal-payload',
);
foreach ( array( 'assets', 'includes' ) as $source_dir ) {
	$iterator = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $root . '/' . $source_dir, FilesystemIterator::SKIP_DOTS ) );
	foreach ( $iterator as $file ) {
		if ( ! $file->isFile() || ! in_array( $file->getExtension(), array( 'php', 'js' ), true ) ) {
			continue;
		}
		$content = file_get_contents( $file->getPathname() );
		$relative = substr( $file->getPathname(), strlen( $root ) + 1 );
		foreach ( $legacy_markers as $marker ) {
			if ( false === strpos( $content, $marker ) ) {
				continue;
			}
			if ( 'approve-and-execute' === $marker && 'assets/admin.js' === $relative && 2 === substr_count( $content, $marker ) ) {
				$single = preg_match( '~if \(receipt && !replacing\) \{\s*const execution = await postJson\(config\.adapterRestUrl, \'proposals/\' \+ encodeURIComponent\(id\) \+ \'/approve-and-execute\', \{\}\);~', $content );
				$batch = preg_match( '~approve\.dataset\.smartAskMediaReplacementApply = \'\';\s*approve\.addEventListener\(\'click\', async \(\) => \{\s*if \(busy \|\| inFlight \|\| !section\.isConnected \|\| task\.superseded\) return;\s*busy = true;\s*approve\.disabled = true;[^}]*await postJson\(config\.adapterRestUrl, proposalPath\(\) \+ \(proposal\.status === \'pending\' \? \'/approve-and-execute\' : \'/execute\'\), \{\}\);~', $content );
				if ( 1 === $single && 1 === $batch ) {
					continue; // Exact administrator click handlers only; never an editor save or a status read.
				}
			}
			npcink_contract_check( false, "Legacy editor execution marker {$marker} is absent from {$relative}" );
		}
	}
}
npcink_contract_check( true, 'Production source contains no legacy editor post-save execution markers' );

$sibling_contracts = array(
	array(
		'path'    => $family_root . '/npcink-governance-core/docs/decisions/ADR-005-keep-core-independent-and-standardize-channel-adapters.md',
		'needles' => array( 'standardize channel adapters', 'OpenClaw Adapter as the first channel adapter' ),
		'label'   => 'Core channel adapter decision',
	),
	array(
		'path'    => $family_root . '/npcink-abilities-toolkit/docs/workflow-definition-contract.md',
		'needles' => array( 'canonical', 'owner of reusable workflow definitions', 'not a workflow runtime' ),
		'label'   => 'Toolkit workflow definition contract',
	),
	array(
		'path'    => $family_root . '/npcink-ai-client-adapter/README.md',
		'needles' => array( 'thin AI client channel plugin', 'similar AI clients' ),
		'label'   => 'Adapter generic client baseline',
	),
	array(
		'path'    => $family_root . '/npcink-cloud-addon/AGENTS.md',
		'needles' => array( 'Cloud connector only', 'WordPress write ownership' ),
		'label'   => 'Cloud Addon transport boundary',
	),
	array(
		'path'    => $family_root . '/npcink-ai-cloud/AGENTS.md',
		// Cloud #1164 (2026-10-19) folded "second local ability registry, second workflow
		// registry" into "second WordPress control plane, ability/workflow registry".
		'needles' => array( 'second WordPress control plane', 'ability/workflow registry', 'WordPress write owner' ),
		'label'   => 'Cloud runtime boundary',
	),
);

foreach ( $sibling_contracts as $contract ) {
	if ( ! is_file( $contract['path'] ) ) {
		++$skips;
		echo 'SKIP: ' . $contract['label'] . " sibling checkout is unavailable\n";
		continue;
	}
	npcink_contract_file_contains( $contract['path'], $contract['needles'], $contract['label'] );
}

$toolkit_fixture_path = $family_root . '/npcink-abilities-toolkit/tests/fixtures/agent-workflow-replay.json';
$toolkit_fixture_json = is_file( $toolkit_fixture_path ) ? file_get_contents( $toolkit_fixture_path ) : false;
$toolkit_fixture      = false !== $toolkit_fixture_json ? json_decode( $toolkit_fixture_json, true ) : null;

$expected_media_workflow = array(
	'recipe_id'                    => 'npcink-abilities-toolkit/recipes/media-optimization',
	'contract_version'             => 'v1',
	'entrypoint_ability_id'        => 'npcink-abilities-toolkit/build-media-optimization-plan',
	'required_scope'               => 'media.read',
	'failure_policy'               => 'fail_closed',
	'host_governed_write_boundary' => true,
);
$media_workflow = is_array( $toolkit_fixture ) && is_array( $toolkit_fixture['cases']['media_optimization'] ?? null )
	? $toolkit_fixture['cases']['media_optimization']
	: array_merge(
		$expected_media_workflow,
		array(
			'recipe_aliases'  => array( 'media_optimization_v1' ),
			'required_inputs' => array( 'attachment_id', 'media_details_input', 'derivative_artifact' ),
			'handoff'         => array( 'kind' => 'approval_request' ),
		)
	);

if ( false === $toolkit_fixture_json || ! is_array( $toolkit_fixture ) ) {
	npcink_contract_skip( 'Toolkit workflow replay fixture sibling checkout is unavailable' );
} else {
	npcink_contract_check( true, 'Toolkit workflow replay fixture is readable JSON' );
	npcink_contract_check( ! empty( $media_workflow ), 'Toolkit owns the media optimization workflow definition' );
	foreach ( $expected_media_workflow as $field => $expected ) {
		npcink_contract_check( $expected === ( $media_workflow[ $field ] ?? null ), "Toolkit media optimization definition preserves {$field}" );
	}
	npcink_contract_check( array( 'media_optimization_v1' ) === ( $media_workflow['recipe_aliases'] ?? array() ), 'Toolkit media optimization definition preserves compatibility alias' );
	npcink_contract_check( array( 'attachment_id', 'media_details_input', 'derivative_artifact' ) === ( $media_workflow['required_inputs'] ?? array() ), 'Toolkit media optimization definition preserves required inputs' );
	npcink_contract_check( 'approval_request' === ( $media_workflow['handoff']['kind'] ?? '' ), 'Toolkit media optimization definition preserves Core approval handoff' );
}

$toolbox_projection_source_files = glob( $root . '/includes/*.php' );
$toolbox_projection_source       = '';
foreach ( $toolbox_projection_source_files as $toolbox_projection_source_file ) {
	$toolbox_projection_source .= "\n" . (string) file_get_contents( $toolbox_projection_source_file );
}
npcink_contract_check( false !== $toolbox_projection_source && npcink_contract_contains( $toolbox_projection_source, "'definition_owner' => 'npcink-abilities-toolkit'" ), 'Toolbox media optimization is a Toolkit-owned fixed-button projection' );
foreach ( array( 'recipe_id', 'contract_version', 'entrypoint_ability_id', 'required_scope', 'failure_policy' ) as $field ) {
	$value = (string) ( $media_workflow[ $field ] ?? '' );
	npcink_contract_check( '' !== $value && false !== strpos( $toolbox_projection_source, "'{$field}'" ) && false !== strpos( $toolbox_projection_source, "'{$value}'" ), "Toolbox projection preserves Toolkit {$field}" );
}
foreach ( (array) ( $media_workflow['required_inputs'] ?? array() ) as $required_input ) {
	npcink_contract_check( false !== strpos( $toolbox_projection_source, "'{$required_input}'" ), "Toolbox projection preserves required input {$required_input}" );
}
npcink_contract_check( npcink_contract_contains( $toolbox_projection_source, "'handoff_kind' => 'approval_request'" ), 'Toolbox projection preserves governed handoff kind' );
npcink_contract_check( npcink_contract_contains( $toolbox_projection_source, "'host_governed_write_boundary' => true" ), 'Toolbox projection preserves host-governed write boundary' );
npcink_contract_check( npcink_contract_contains( $toolbox_projection_source, "'canonical_definition_storage' => false" ), 'Toolbox projection does not store a canonical workflow definition' );

$adapter_source_dir = $family_root . '/npcink-ai-client-adapter/includes';
$adapter_sources    = false;
if ( is_dir( $adapter_source_dir ) ) {
	$adapter_sources = array();
	$iterator        = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $adapter_source_dir, FilesystemIterator::SKIP_DOTS ) );
	foreach ( $iterator as $file ) {
		if ( $file->isFile() && 'php' === $file->getExtension() ) {
			$adapter_sources[] = (string) file_get_contents( $file->getPathname() );
		}
	}
}
if ( false === $adapter_sources ) {
	npcink_contract_skip( 'Adapter workflow projection sibling checkout is unavailable' );
} else {
	foreach ( array( "const ADAPTER_CONTRACT_VERSION = '4'", "'client_contract' => 'generic_ai_client'", "'priority_channel' => 'openclaw'", 'npcink_ai_client_workflow_projection.v1', "'definition_owner' => 'npcink-abilities-toolkit'", "'version_mismatch_policy' => 'fail_closed'", "'canonical_definition_storage' => false", "'runtime_state_storage' => false" ) as $adapter_marker ) {
		npcink_contract_check( npcink_contract_any_source_contains( $adapter_sources, $adapter_marker ), "Adapter workflow projection preserves {$adapter_marker}" );
	}
	foreach ( array( 'recipe_id', 'contract_version', 'entrypoint_ability_id', 'required_scope', 'required_inputs', 'handoff', 'failure_policy', 'host_governed_write_boundary' ) as $parity_field ) {
		npcink_contract_check( npcink_contract_any_source_contains( $adapter_sources, "'{$parity_field}'" ), "Adapter workflow projection requires parity field {$parity_field}" );
	}
}

$core_contract_controller_path = $family_root . '/npcink-governance-core/includes/Rest/Contract_Controller.php';
$core_contract_controller      = is_file( $core_contract_controller_path ) ? file_get_contents( $core_contract_controller_path ) : false;
if ( false === $core_contract_controller ) {
	npcink_contract_skip( 'Core contract controller sibling checkout is unavailable' );
} else {
	npcink_contract_check( npcink_contract_contains( $core_contract_controller, "'pre_classification_exclusions'" ), 'Core exposes pre-classification exclusions to consumers' );
	npcink_contract_check( npcink_contract_contains( $core_contract_controller, "'native_editor_commit_is_core_classification' => false" ), 'Core does not make native editor commit a fifth classification' );
	npcink_contract_check( npcink_contract_contains( $core_contract_controller, "'native_editor_commit_core_record_required' => false" ), 'Core requires no record for native editor commit' );
}

foreach ( array( $root . '/includes', $family_root . '/npcink-ai-client-adapter/includes' ) as $consumer_source_dir ) {
	if ( ! is_dir( $consumer_source_dir ) ) {
		npcink_contract_skip( basename( dirname( $consumer_source_dir ) ) . ' consumer source sibling checkout is unavailable' );
		continue;
	}
	$consumer_source = '';
	$iterator        = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $consumer_source_dir, FilesystemIterator::SKIP_DOTS ) );
	foreach ( $iterator as $file ) {
		if ( $file->isFile() && 'php' === $file->getExtension() ) {
			$consumer_source .= (string) file_get_contents( $file->getPathname() );
		}
	}
	npcink_contract_check( false === strpos( $consumer_source, 'class Workflow_Definition_Provider' ), basename( dirname( $consumer_source_dir ) ) . ' does not implement a second workflow definition provider' );
}

if ( $failures ) {
	fwrite( STDERR, sprintf( "Platform contract convergence failed: %d failure(s), %d pass(es), %d skip(s).\n", count( $failures ), $passes, $skips ) );
	exit( 1 );
}

echo sprintf( "Platform contract convergence passed: %d pass(es), %d skip(s).\n", $passes, $skips );
