<?php
/** Same controller and request shape as the normal Smart Ask composer. */
require_once dirname( __DIR__ ) . '/includes/Toolbox_Asset_Paths.php';
require dirname( __DIR__ ) . '/includes/Smart_Ask_Managed_Agent.php';
function home_url( $path ) { return 'https://example.test' . $path; }
function absint( $value ) { return abs( (int) $value ); }
function wp_verify_nonce( $nonce, $action ) { return 'wp_rest' === $action ? 'test' === $nonce : wp_create_nonce( $action ) === $nonce; }
function get_current_blog_id() { return 1; }
function get_current_user_id() { return 2; }
function wp_get_session_token() { return 'fixture'; }
function add_option( $key, $value, ...$args ) {
	if ( ! empty( $GLOBALS['locked'] ) || isset( $GLOBALS['agent_options'][ $key ] ) ) return false;
	$GLOBALS['agent_options'][ $key ] = $value;
	return true;
}
function delete_option( $key ) { unset( $GLOBALS['agent_options'][ $key ] ); return true; }
function wp_salt() { return 'fixture'; }
function has_filter( $hook ) { return 'npcink_managed_agent_step' === $hook && $GLOBALS['addon']; }
function get_transient( $key ) { return $GLOBALS['pending'][ $key ] ?? false; }
function set_transient( $key, $id, $ttl ) { $GLOBALS['pending'][ $key ] = $id; return true; }
function delete_transient( $key ) { unset( $GLOBALS['pending'][ $key ] ); }
define( 'LOGGED_IN_COOKIE', 'fixture' );
$_COOKIE[ LOGGED_IN_COOKIE ] = 'yes';
define( 'NPCINK_MANAGED_AGENT_PILOT', true );
$steps = $pending = $agent_options = array();
$addon = true;
$origin = 'https://example.test';
check( ! isset( $GLOBALS['routes']['/smart-ask/managed-agent'] ), 'No second endpoint.' );
$ask = static fn() => $route['callback']( $request );
$plain = array( 'question' => '找出讨论图片优化的文章', 'source_hint' => '' );
$request->input = $plain;
foreach ( array( 'admin' => false, 'origin' => 'https://other.invalid', 'addon' => false ) as $key => $bad ) {
	$before = $$key; $$key = $bad;
	check( is_wp_error( $ask() ), $key );
	$$key = $before;
}
check( is_wp_error( $ask() ) && ! $steps && ! $agent_options, 'Old Addon cannot start a new paid task without its reader.' );
$existing = str_repeat( 'a', 32 );
$pointer = array( $existing, wp_create_nonce( 'npcink_managed_agent:1:' . $existing ), 'digest', time() + 900 );
$agent_options['npcink_ask_2'] = $pointer;
$token = hash_hmac( 'sha256', 'poll:' . wp_json_encode( array( 1, 2, wp_get_session_token(), $pointer ) ), wp_salt() );
$resume = static fn() => \Npcink_Toolbox\Smart_Ask_Managed_Agent::answer( '', '', $token, true );
check( is_wp_error( $resume() ) && ! $steps && $agent_options['npcink_ask_2'] === $pointer, 'Old Addon cannot consume a pending search key.' );
class_alias( WP_Error::class, \Npcink_Cloud_Addon\Search\Native_Article_Search::class );
$replies = array( array( 'status' => 'succeeded', 'answer' => 'Restored' ) );
check( ! is_wp_error( $resume() ) && ! $agent_options && array( 'poll' ) === array_column( $steps, 'action' ) && $existing === $steps[0]['task_id'], 'Restoring Addon only polls the original task.' );
$steps = array();
$locked = true;
check( is_wp_error( $ask() ) && ! $steps, 'Concurrent start fails closed.' );
$locked = false;
$request->input = array( 'question' => str_repeat( '文', 1001 ) );
check( 'agent_length' === $ask()->get_error_code() && ! $steps, 'No silent truncation.' );
$request->input = $plain + array( 'task_id' => 'forged' );
check( is_wp_error( $ask() ), 'No browser task control.' );
$request->input = array( 'question' => '将时区改为 Europe/London' );
check( isset( $ask()->get_data()['setting_review'] ) && ! $steps && ! $calls, 'Local review stays local.' );
$request->input = $plain;
$done = array( 'status' => 'succeeded', 'answer' => '没有匹配文章', 'setting_review' => 'unsafe' );
$replies = array( array( 'status' => 'waiting' ), $done + array( 'read_posts' => array(
	array( 'id' => 42, 'title' => 'Example', 'url' => 'https://outside.invalid' ),
	array( 'id' => '43', 'title' => 'invalid' ),
) ) );
check( ! class_exists( \Npcink_Toolbox\Native_Article_Search::class, false ), 'Local answers do not load article search.' );
$response = $ask();
check( ! class_exists( \Npcink_Toolbox\Native_Article_Search::class, false ), 'Managed REST leaves search to Addon.' );
$data = $response->get_data();
check( array( array( 'title' => '#42 Example', 'url' => 'https://example.test/?p=42' ) ) === $data['article_links'], 'Only a local post URL, no supplied URL.' );
check( $data['ok'] && '没有匹配文章' === $data['answer'] && ! $data['direct_wordpress_write'] && ! $data['proposal_created'] && ! isset( $data['setting_review'] ) && 'no-store' === $response->headers['Cache-Control'], 'Answer only.' );
check( array( 'start', 'poll' ) === array_column( $steps, 'action' ) && 1 === count( array_unique( array_column( $steps, 'task_id' ) ) ) && ! $agent_options, 'One start.' );
$request->input += array( 'details' => array( '还有吗' ), 'previous_answer' => 'PRIVATE' );
$replies = array( array( 'task_id' => 'wrong' ) + $done, $done );
check( 'agent_pending' === $ask()->get_error_code() && $agent_options && ! str_contains( json_encode( $steps ), 'PRIVATE' ), 'Unknown receipt, not a miss.' );
$pending = array(); // Evict the entire transient cache between attempts.
check( $ask()->get_data()['ok'] && 'poll' === $steps[3]['action'] && $steps[3]['task_id'] === $steps[2]['task_id'] && ! isset( $steps[3]['task'] ), 'Only poll after ambiguity.' );
$replies = array( array( 'status' => 'failed' ) );
check( is_wp_error( $ask() ) && ! $calls && ! $dispatch, 'Never fall back to another model.' );
$replies = array( new WP_Error( 'managed_agent_denied', 'PRIVATE' ) );
$denied = $ask();
check( 'agent_unavailable' === $denied->get_error_code() && 503 === $denied->get_error_data()['status'] && str_contains( $denied->get_error_message(), 'Cloud Addon' ) && ! str_contains( $denied->get_error_message(), 'PRIVATE' ) && ! $calls && ! $dispatch, 'Access denial explains setup without exposing details or falling back.' );
$replies = array( $done );
check( $ask()->get_data()['ok'] && 'poll' === end( $steps )['action'], 'Uncertain revocation never clears the pointer.' );
$replies = array( new WP_Error( 'managed_agent_denied', '', array( 'not_started' => true ) ), $done );
check( is_wp_error( $ask() ) && ! $agent_options, 'Proven pre-dispatch refusal releases the pointer.' );
check( $ask()->get_data()['ok'] && 'start' === end( $steps )['action'], 'Consent restoration starts rather than polling a nonexistent run.' );
foreach ( array( 'budget', 'quota', 'concurrency' ) as $reason ) {
	$replies = array( new WP_Error( 'managed_agent_' . $reason, 'PRIVATE', array( 'not_started' => true ) ) );
	$failure = $ask();
	check( 'agent_' . $reason . '_exceeded' === $failure->get_error_code() && ! $agent_options && ! str_contains( $failure->get_error_message(), 'PRIVATE' ), 'Confirmed refusal releases only the start: ' . $reason );
}
$replies = array( new WP_Error( 'managed_agent_service_unavailable' ), new WP_Error( 'managed_agent_budget', '', array( 'not_started' => true ) ), $done );
check( 'agent_unavailable' === $ask()->get_error_code() && $agent_options && 'start' === end( $steps )['action'], 'Fresh start after capacity refusal; service error keeps uncertain receipt.' );
check( 'agent_pending' === $ask()->get_error_code() && $agent_options && 'poll' === end( $steps )['action'], 'Poll cannot pretend to be a start refusal.' );
check( $ask()->get_data()['ok'] && 'poll' === end( $steps )['action'] && ! $agent_options, 'Recover by polling only.' );
// A browser may follow only its own live receipt; no prompt, task ID or action on the wire.
$request->input = $plain;
$steps = array();
$replies = array_fill( 0, 5, array( 'status' => 'waiting' ) );
$response = $ask();
$poll = $response->get_data();
check( array_keys( $poll ) === array( 'agent_receipt' ) && strlen( $poll['agent_receipt'] ) === 64 && 'no-store' === $response->headers['Cache-Control'], 'Only opaque continuation.' );
foreach ( array( $poll + $plain, array( 'agent_receipt' => null ), array( 'agent_receipt' => str_repeat( 'a', 64 ) ) ) as $bad ) {
	$request->input = $bad;
	check( is_wp_error( $ask() ) && count( $steps ) === 5, 'Forged or mixed poll rejected.' );
}
$request->input = $poll;
$admin = false;
check( is_wp_error( $ask() ) && count( $steps ) === 5, 'Revoked poll rejected.' );
$admin = true;
$replies = array( $done );
check( $ask()->get_data()['ok'] && 'poll' === end( $steps )['action'] && ! $agent_options, 'Poll completes the same task.' );
check( is_wp_error( $ask() ) && count( $steps ) === 6 && ! $agent_options, 'Late poll cannot restart.' );
$request->input = $plain;
$replies = array_fill( 0, 5, array( 'status' => 'waiting' ) );
$new = $ask()->get_data();
$request->input = $poll;
check( is_wp_error( $ask() ) && count( $steps ) === 11, 'Old tab cannot poll new task.' );
$request->input = $new;
$agent_options['npcink_ask_2'][3] = time() - 1;
check( is_wp_error( $ask() ) && count( $steps ) === 11, 'Expired poll cannot restart.' );
// No browser-supplied fee marker can enable a paid transport. Old tabs cannot inherit a new grant.
$request->input = $plain + array( 'ask_notice' => 'fake' );
check( is_wp_error( $ask() ) && count( $steps ) === 11, 'No grant.' );
final class Npcink_Cloud_Managed_Agent {
	public static bool $sharing = true;
	public static bool $recent = false;
	public static bool $content = false;
	public static function can_query_public_content(): bool { return self::$content; }
	public static function can_list_recent_posts(): bool { return self::$recent; }
	public static function can_classify(): bool { return self::$sharing; }
}
define( 'NPCINK_MANAGED_AGENT_HTTP_GRANT', str_repeat( 'd', 64 ) );
$action = \Npcink_Toolbox\Smart_Ask_Managed_Agent::notice_action();
check( $action === \Npcink_Toolbox\Smart_Ask_Managed_Agent::content_notice_action() && str_contains( $action, ':usage-v6:' ), 'New notice binds the public content scope.' );
$proof = array( 'ask_notice' => wp_create_nonce( $action ) );
foreach ( array( $plain, $plain + array( 'agent_fee' => 'legacy' ), $plain + array( 'ask_notice' => null ), $plain + array( 'ask_notice' => wp_create_nonce( $action . 'old' ) ), $new + $proof, $plain + $proof + array( 'image_context_id' => 42 ), array( 'source_hint' => 'site_content' ) + $plain + $proof ) as $bad ) {
	$request->input = $bad;
	check( is_wp_error( $ask() ) && count( $steps ) === 11, 'Unpriced, invalid or mixed request denied.' );
}
$request->input = $plain + $proof;
$admin = false;
check( is_wp_error( $ask() ) && count( $steps ) === 11, 'Revoked notice.' );
reset_case( 'route', 'site_ops' );
Npcink_Cloud_Managed_Agent::$sharing = false;
check( is_wp_error( $ask() ) && ! $calls && count( $steps ) === 11, 'Sharing revoked: no classification, start or fallback.' );
Npcink_Cloud_Managed_Agent::$sharing = true;
check( ! is_wp_error( $ask() ) && count( $steps ) === 11 && count( $calls ) === 1, 'Ordinary question keeps its own route.' );
reset_case( 'route', 'site_content' );
$replies = array_fill( 0, 5, array( 'status' => 'waiting' ) );
$request->input = $ask()->get_data();
check( str_starts_with( $calls[0][2], 'smart_ask_direct_' ) && 600 === $calls[0][0]['input']['params']['max_tokens'], 'Only a verified plain question uses direct classification.' );
check( count( $calls ) === 1 && ! $dispatch && ! str_contains( json_encode( $calls ), 'ask_notice' ), 'One selector and no traditional answer.' );
check( array_keys( $request->input ) === array( 'agent_receipt' ) && ! isset( $steps[11]['ask_notice'] ), 'Notice proof stays in WordPress.' );
$replies = array( $done );
check( $ask()->get_data()['ok'] && 'poll' === end( $steps )['action'] && count( $steps ) === 17, 'Receipt only after priced start.' );
$request->input = $plain + $proof;
$replies = array( array( 'status' => 'failed' ) );
check( is_wp_error( $ask() ) && count( $calls ) === 2 && ! $dispatch, 'Failed delivery never invokes a second answer.' );
$replies = array( array( 'task_id' => 'wrong' ) + $done, $done );
check( is_wp_error( $ask() ) && count( $calls ) === 3, 'Ambiguous task kept.' );
check( $ask()->get_data()['ok'] && 'poll' === end( $steps )['action'] && count( $calls ) === 3, 'No second classification on recovery.' );
reset_case( 'route', 'site_content' );
$before = count( $steps );
$fixture_grant = static fn( $allowed ) => $allowed && ! $GLOBALS['calls'];
check( is_wp_error( $ask() ) && count( $calls ) === 1 && count( $steps ) === $before && ! $agent_options && ! $dispatch, 'Revoked during selection: no start, pointer or fallback.' );
unset( $fixture_grant );
$replies = array_fill( 0, 5, array( 'status' => 'waiting' ) );
$waiting = $ask()->get_data();
$pointer = $agent_options;
// A pending article receipt cannot authorize a local-only environment lookup or a paid fallback.
reset_case();
$before = count( $steps );
foreach ( array( 'usage-v4', 'usage-v5' ) as $legacy ) {
	$request->input = $plain + array( 'ask_notice' => wp_create_nonce( str_replace( 'usage-v6', $legacy, $action ) ) );
	check( is_wp_error( $ask() ) && ! $calls && ! $dispatch && count( $steps ) === $before && $pointer === $agent_options, 'Stale notice cannot start or consume a pending task.' );
}
$local = array( 'question' => 'What is the current PHP version?', 'source_hint' => '', 'local_only' => true );
foreach ( array( $local, $local + $proof, $local + array( 'recheck' => true ) ) as $input ) {
	$request->input = $input;
	check( is_wp_error( $ask() ) && ! $calls && ! $dispatch && count( $steps ) === $before && $pointer === $agent_options, 'Local-only must fail closed under the HTTP grant without touching the article receipt.' );
}
reset_case( 'route', 'site_ops' );
$request->input = array( 'question' => '检查站点健康情况' ) + $proof;
check( ! is_wp_error( $ask() ) && count( $calls ) === 1 && $pointer === $agent_options, 'Unrelated question does not consume a pending article task.' );
$request->input = $waiting;
$replies = array( $done );
check( $ask()->get_data()['ok'] && 'poll' === end( $steps )['action'] && count( $calls ) === 1 && ! $agent_options, 'Original task continues without another classification.' );
$recent_question = array( 'question' => '最近三篇文章哪些缺手动摘要、特色图或分类？', 'source_hint' => '' );
$request->input = $recent_question + $proof;
reset_case( 'clarify', '', 'Which posts?' );
$before = count( $steps );
check( ! is_wp_error( $ask() ) && count( $steps ) === $before && ! $dispatch, 'Unsupported recent listing does not force a managed task.' );
$original = $calls[0][0]['input']['messages'];
check( ! str_contains( $original[0]['content'], 'manual excerpt' ), 'Unavailable capability is not advertised.' );
Npcink_Cloud_Managed_Agent::$recent = true;
reset_case( 'route', 'site_content' );
$replies = array( $done );
check( ! is_wp_error( $ask() ) && count( $calls ) === 1 && count( $steps ) === $before + 1 && ! $dispatch, 'One selected recent task without a second answer.' );
$messages = $calls[0][0]['input']['messages'];
check( $messages[1] === $original[1] && str_starts_with( $messages[0]['content'], $original[0]['content'] ) && str_contains( $messages[0]['content'], 'manual excerpt' ) && str_contains( $messages[0]['content'], 'Unknown is not missing' ), 'Only selector capabilities change; no site facts or question rewriting.' );
Npcink_Cloud_Managed_Agent::$content = true;
reset_case( 'guidance', '', 'A manual excerpt is a short description.' );
$request->input = array( 'question' => '什么是手动摘要？' ) + $proof;
$before = count( $steps );
check( 'general_guidance' === $ask()->get_data()['answer_basis'] && count( $calls ) === 1 && ! $dispatch && count( $steps ) === $before, 'Guidance does not read site content.' );
reset_case( 'route', 'site_content' );
$question = '对比早期和近期文章，哪些需要补手动摘要或特色图？它们集中在哪些分类？';
$request->input = array( 'question' => $question ) + $proof;
$replies = array( $done );
check( ! is_wp_error( $ask() ) && count( $calls ) === 1 && ! $dispatch && count( $steps ) === $before + 1 && end( $steps )['task'] === $question, 'One unchanged task without a second answer or preselected evidence.' );
$system = $calls[0][0]['input']['messages'][0]['content'];
check( str_contains( $system, 'association count' ) && ! str_contains( $system, 'This listing cannot' ) && ! str_contains( $messages[0]['content'], 'association count' ) && ! str_contains( json_encode( array( $calls, $steps ) ), 'usage-v6' ), 'Only the available capability is described; proof stays local.' );
foreach ( array( 'page_quality', 'content_structure' ) as $source ) {
	reset_case( 'route', $source );
	$request->input = array( 'question' => '全站抽样检查结果如何？' ) + $proof;
	check( ! is_wp_error( $ask() ) && $source === $dispatch[0][0] && count( $steps ) === $before + 1, 'Sampled checks retain their original route.' );
}
echo "Smart Ask single entry, authorization, privacy, poll-only recovery and no fallback passed.\n";
