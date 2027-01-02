<?php
/** Offline REST → real Toolkit policies → simulated ability and model I/O. */
$root = getenv( 'NPCINK_TEST_TOOLKIT_ROOT' );
check( $root && is_dir( $root ), 'Set NPCINK_TEST_TOOLKIT_ROOT to the Toolkit checkout.' );
$definitions = $root . '/includes/Packages/Read_Definitions/';
require $definitions . 'Public_Static_Text.php';
require $definitions . 'Smart_Ask_Read_Metadata.php';
require $definitions . 'Smart_Ask_Projection.php';
define( 'NPCINK_TOOLBOX_SMART_ASK_EVIDENCE_PILOT', true );
function get_current_user_id() { return 1; }
function get_current_blog_id() { return 2; }
function wp_salt( $scheme ) { return 'fixture'; }
function wp_get_abilities() { return $GLOBALS['registered']; }
final class EnvironmentRead {
	public array $reads = array();
	public bool $allow = true;
	public function __construct( private string $name, public array $raw ) {}
	public function get_name() { return 'npcink-abilities-toolkit/' . $this->name; }
	public function get_meta() { return array( 'annotations' => array( 'readonly' => true ), 'npcink' => array( 'risk_level' => 'read' ) ); }
	public function get_input_schema() { return 'arguments'; }
	public function get_output_schema() { return 'result'; }
	public function check_permissions( $input ) { return $this->allow; }
	public function execute( $input ) { $this->reads[] = $input; return $this->raw; }
}
$env = new EnvironmentRead( 'get-environment-snapshot', array(
	'runtime' => array( 'php_version' => '8.3.12', 'memory_limit' => '123M' ),
	'load' => array( 'available' => true, '1m' => 0.0, '5m' => 2.2, '15m' => 1.3 ),
) );
$ops = new EnvironmentRead( 'wp-ops-diagnostics-detail', array( 'opcache' => array( 'available' => true, 'enabled' => false ) ) );
$registered = array( $env, $ops, new EnvironmentRead( 'unknown', array() ) );
$php = array( 'get_environment_snapshot', 'runtime', 'php_version' );
$load = array( 'get_environment_snapshot', 'load', 'available,1m,5m,15m' );
$cache = array( 'wp_ops_diagnostics_detail', 'opcache', 'available,enabled' );
$ask = static function ( $question, $plan, $revoke = false ) use ( $controller, $request, $env, $ops ) {
	reset_case();
	$env->reads = $ops->reads = array();
	$env->allow = true;
	$request->input = array( 'question' => $question, 'source_hint' => '' );
	$GLOBALS['runtime'] = static function ( $payload ) use ( $plan, $revoke, $env, $ops ) {
		$turn = count( $GLOBALS['calls'] );
		check( $turn <= 2 && ! str_contains( json_encode( $payload ), '123M' ), 'No unrelated memory limit or extra model turn.' );
		$message = array( 'content' => 'Fixture answer.' );
		if ( 1 === $turn ) {
			check( ! $env->reads && ! $ops->reads, 'No prefetch.' );
			$names = array_column( array_column( $payload['input']['tools'], 'function' ), 'name' );
			sort( $names );
			check( array( 'get_environment_snapshot', 'wp_ops_diagnostics_detail' ) === $names, 'Discover only registered projected tools.' );
			foreach ( $plan as $index => [ $name, $section, $fields ] ) {
				$message['content'] = '';
				$message['tool_calls'][] = array( 'type' => 'function', 'id' => 'call_' . $index, 'function' => array( 'name' => $name, 'arguments' => json_encode( compact( 'section', 'fields' ) ) ) );
			}
		} elseif ( $revoke ) {
			$env->allow = false;
		}
		return array( 'data' => array( 'status' => 'completed', 'run_id' => 'run_' . $turn, 'result' => array( 'messages' => array( $message ) ) ) );
	};
	$result = $controller->smart_ask( $request );
	check( ! $GLOBALS['dispatch'] && count( $GLOBALS['calls'] ) === ( $plan ? 2 : 1 ), 'No pack or selector fallback.' );
	if ( $revoke ) {
		check( is_wp_error( $result ) && 'npcink_toolbox_ask_forbidden' === $result->get_error_code(), 'Revocation blocks final delivery.' );
		return;
	}
	check( ! is_wp_error( $result ) && ! $result->get_data()['direct_wordpress_write'], 'Read-only response.' );
	$rows = $result->get_data()['evidence'] ?? array();
	check( count( $rows ) === count( $plan ), 'Every tool call returns an observation.' );
	foreach ( $rows as $index => $row ) {
		$message = $GLOBALS['calls'][1][0]['input']['messages'][ 3 + $index ];
		$sent = json_decode( $message['content'], true );
		check( 'tool' === $message['role'] && 'call_' . $index === $message['tool_call_id'] && $sent['status'] === $row['status'], 'Pair the result with its model call.' );
		check( ( $sent['data'] ?? null ) === json_decode( json_encode( $row['data'] ?? null ), true ) && ! empty( $row['observed_at'] ), 'Only projected observations reach the next turn.' );
	}
	return $rows;
};
check( ! $ask( 'PHP 是什么？', array() ) && ! $env->reads && ! $ops->reads, 'General answer needs no reads.' );
$rows = $ask( '当前 PHP 版本是多少？', array( $php ) );
check( array( 'php_version' => '8.3.12' ) === $rows[0]['data'] && count( $env->reads ) === 1 && ! $ops->reads, 'Single field, single read.' );
$rows = $ask( '系统负载是多少，OPcache 开了吗？', array( $load, $cache, $load ) );
check( array( 'ok', 'ok', 'duplicate' ) === array_column( $rows, 'status' ) && in_array( $rows[0]['data']['1m'], array( 0, 0.0 ), true ) && false === $rows[1]['data']['enabled'] && count( $env->reads ) === 1 && count( $ops->reads ) === 1, 'Preserve zero and false; duplicate does not reread.' );
$ops->raw['opcache']['available'] = false;
$rows = $ask( 'OPcache 开了吗？', array( $cache ) );
check( ! isset( $rows[0]['data']['enabled'] ) && array( 'enabled' ) === $rows[0]['data']['unavailable_fields'], 'Unavailable is not disabled.' );
$rows = $ask( '当前 PHP 版本是多少？', array( array( 'get_environment_snapshot', 'runtime', 'database_password' ) ) );
check( 'invalid_arguments' === $rows[0]['status'] && ! $env->reads, 'Out-of-scope fields never execute.' );
$ops->allow = false;
$rows = $ask( 'OPcache 开了吗？', array( $cache ) );
check( 'denied' === $rows[0]['status'] && ! $ops->reads, 'Denied is not unavailable.' );
$ask( '当前 PHP 版本是多少？', array( $php ), true );
echo "Smart Ask real Toolkit projection checks passed.\n";
