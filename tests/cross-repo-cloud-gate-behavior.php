<?php
/**
 * Behavioral tests for Cloud source evidence gates.
 *
 * @package Npcink_Toolbox
 */

require_once __DIR__ . '/git-fixture-environment.php';

$root = dirname( __DIR__ );
$temp = sys_get_temp_dir() . '/npcink-cloud-gate-' . bin2hex( random_bytes( 6 ) );
mkdir( $temp, 0700, true );

/**
 * Recursively remove the isolated test repository.
 *
 * @param string $path Path.
 * @return void
 */
function npcink_cloud_gate_remove_tree( string $path ): void {
	if ( ! is_dir( $path ) ) {
		return;
	}
	$items = scandir( $path );
	if ( false === $items ) {
		return;
	}
	foreach ( $items as $item ) {
		if ( '.' === $item || '..' === $item ) {
			continue;
		}
		$target = $path . DIRECTORY_SEPARATOR . $item;
		if ( is_dir( $target ) && ! is_link( $target ) ) {
			npcink_cloud_gate_remove_tree( $target );
		} else {
			unlink( $target );
		}
	}
	rmdir( $path );
}

/**
 * Run a command.
 *
 * @param string $command Command.
 * @param array  $env Environment additions.
 * @return array{exit:int,output:string}
 */
function npcink_cloud_gate_test_run( string $command, array $env = array() ): array {
	$process = proc_open(
		array( 'bash', '-c', $command ),
		array(
			0 => array( 'pipe', 'r' ),
			1 => array( 'pipe', 'w' ),
			2 => array( 'pipe', 'w' ),
		),
		$pipes,
		null,
		npcink_toolbox_git_fixture_environment( $env )
	);
	if ( ! is_resource( $process ) ) {
		throw new RuntimeException( 'Failed to start test process.' );
	}
	fclose( $pipes[0] );
	$output = stream_get_contents( $pipes[1] );
	$error  = stream_get_contents( $pipes[2] );
	fclose( $pipes[1] );
	fclose( $pipes[2] );
	return array(
		'exit'   => (int) proc_close( $process ),
		'output' => trim( (string) $output . "\n" . (string) $error ),
	);
}

/**
 * Assert a test condition.
 *
 * @param bool   $condition Condition.
 * @param string $message Message.
 * @return void
 */
function npcink_cloud_gate_assert( bool $condition, string $message ): void {
	if ( ! $condition ) {
		throw new RuntimeException( $message );
	}
}

try {
	file_put_contents( $temp . '/README.md', "fixture\n" );
	$setup = npcink_cloud_gate_test_run(
		'git init -q ' . escapeshellarg( $temp )
		. ' && git -C ' . escapeshellarg( $temp ) . ' config user.email fixture@example.com'
		. ' && git -C ' . escapeshellarg( $temp ) . ' config user.name Fixture'
		. ' && git -C ' . escapeshellarg( $temp ) . ' add README.md'
		. ' && git -C ' . escapeshellarg( $temp ) . ' commit -qm fixture'
	);
	npcink_cloud_gate_assert( 0 === $setup['exit'], 'Unable to create fixture Git repository: ' . $setup['output'] );
	$head = trim(
		npcink_cloud_gate_test_run(
			'git -C ' . escapeshellarg( $temp ) . ' rev-parse HEAD'
		)['output']
	);

	$checks = array();
	foreach ( array( 'backend', 'frontend', 'Secret scan', 'Analyze (python)', 'Analyze (javascript-typescript)' ) as $name ) {
		$checks[] = array(
			'name'       => $name,
			'status'     => 'completed',
			'conclusion' => 'success',
		);
	}
	$source = npcink_cloud_gate_test_run(
		escapeshellarg( PHP_BINARY ) . ' '
		. escapeshellarg( $root . '/scripts/check-cloud-github-ci.php' ) . ' '
		. escapeshellarg( '--repo-path=' . $temp ),
		array( 'NPCINK_CLOUD_CHECK_RUNS_JSON' => json_encode( array( 'check_runs' => $checks ) ) )
	);
	npcink_cloud_gate_assert( 0 === $source['exit'], 'Exact-SHA GitHub source fixture should pass.' );
	npcink_cloud_gate_assert( false !== strpos( $source['output'], "source_revision={$head}" ), 'Source gate must report exact revision.' );

	$pending_checks                = $checks;
	$pending_checks[0]['status']   = 'in_progress';
	$pending_checks[0]['conclusion'] = null;
	$pending = npcink_cloud_gate_test_run(
		escapeshellarg( PHP_BINARY ) . ' '
		. escapeshellarg( $root . '/scripts/check-cloud-github-ci.php' ) . ' '
		. escapeshellarg( '--repo-path=' . $temp ),
		array( 'NPCINK_CLOUD_CHECK_RUNS_JSON' => json_encode( array( 'check_runs' => $pending_checks ) ) )
	);
	npcink_cloud_gate_assert( 78 === $pending['exit'], 'Pending GitHub checks must need validation.' );
	$unavailable_source = npcink_cloud_gate_test_run(
		escapeshellarg( PHP_BINARY ) . ' '
		. escapeshellarg( $root . '/scripts/check-cloud-github-ci.php' ) . ' '
		. escapeshellarg( '--repo-path=' . $temp ),
		array( 'NPCINK_CLOUD_CHECK_RUNS_JSON' => '{}' )
	);
	npcink_cloud_gate_assert( 75 === $unavailable_source['exit'], 'Invalid GitHub evidence must be blocked_environment.' );

	file_put_contents( $temp . '/README.md', "dirty\n" );
	$dirty = npcink_cloud_gate_test_run(
		escapeshellarg( PHP_BINARY ) . ' '
		. escapeshellarg( $root . '/scripts/check-cloud-github-ci.php' ) . ' '
		. escapeshellarg( '--repo-path=' . $temp ),
		array( 'NPCINK_CLOUD_CHECK_RUNS_JSON' => json_encode( array( 'check_runs' => $checks ) ) )
	);
	npcink_cloud_gate_assert( 78 === $dirty['exit'], 'Dirty Cloud source must need validation.' );

	echo "Cloud source evidence gate behavior passed.\n";
} finally {
	npcink_cloud_gate_remove_tree( $temp );
}
