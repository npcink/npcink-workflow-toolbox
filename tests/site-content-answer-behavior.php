<?php
/** Isolated behavior checks; WordPress schema validation is a controlled dependency. */
define( 'ABSPATH', __DIR__ . '/' );
class WP_Error {
	public function __construct( private string $code, private string $message = '', private array $data = array() ) {}
	public function get_error_code() { return $this->code; }
	public function get_error_data() { return $this->data; }
	public function add_data( $data ) { $this->data = $data; }
}
function __( $text, $domain = '' ) { return $text; }
function current_user_can( $cap, $id = null ) { return 'read_post' === $cap ? $GLOBALS['readable'] && 42 === $id : $GLOBALS['admin']; }
function get_post( $id ) { return 42 === $id ? $GLOBALS['source_post'] : null; }
function is_post_publicly_viewable( $post ) { return $GLOBALS['viewable']; }
function get_permalink( $post ) { return 'https://site.test/' . $post->ID; }
function esc_url_raw( $url, $protocols ) { return $url; }
function is_wp_error( $value ) { return $value instanceof WP_Error; }
function sanitize_textarea_field( $value ) { return trim( strip_tags( $value ) ); }
function sanitize_text_field( $value ) { return trim( strip_tags( $value ) ); }
function wp_generate_uuid4() { return uniqid(); }
function rest_validate_value_from_schema( $value, $schema, $name ) {
	$GLOBALS['schema_value'] = $value;
	return $GLOBALS['schema_valid'] ? true : new WP_Error( 'rest_invalid_type' );
}
function npcink_cloud_addon_execute_registered_ai_task_runtime( ...$args ) {
	$GLOBALS['calls'][] = $args;
	return $GLOBALS['reply'];
}
require dirname( __DIR__ ) . '/includes/Site_Content_Answer.php';
require dirname( __DIR__ ) . '/includes/Cloud_Error_Plain_Messages.php';
use Npcink_Toolbox\Site_Content_Answer;
function check( $condition, $message ) {
	if ( ! $condition ) { fwrite( STDERR, "FAIL: $message\n" ); exit( 1 ); }
}
function fixture() {
	return array( 'data' => array( 'run_id' => 'run_fixture', 'result' => array( 'output' => array(
		'output_text' => json_encode( array( 'answer' => 'The launch is in May. [1]', 'citations' => array( array( 'id' => 'source-1', 'quote' => 'The launch is in May.' ) ) ) ),
		'grounded_evidence' => array( 'contract_version' => 'grounded_answer_evidence.v1', 'status' => 'available', 'verification' => 'citation_identity_and_exact_quote', 'sources' => array( array( 'id' => 'source-1', 'title' => '<script>bad()</script>', 'url' => 'javascript:bad()', 'source_completeness' => 'complete', 'text' => 'must not leak the full source', 'unexpected' => 'must not leak' ) ) ),
	) ) ) );
}
function answer( $question = 'When is the launch?' ) { return Site_Content_Answer::answer( array( 'question' => $question ) ); }
function rejected( $result, $code ) { check( is_wp_error( $result ) && $result->get_error_code() === $code, $code ); }
$GLOBALS['admin'] = false;
$GLOBALS['calls'] = array();
$GLOBALS['schema_valid'] = true;
rejected( answer(), 'npcink_toolbox_site_answer_forbidden' );
$GLOBALS['admin'] = true;
foreach ( array( null, array(), array( 'question' => array() ), array( 'question' => 'q', 'site_id' => 'other' ), array( 'question' => 'q', 'model' => 'override' ) ) as $input ) {
	rejected( Site_Content_Answer::answer( $input ), 'npcink_toolbox_site_answer_input' );
}
foreach ( array( ' ', str_repeat( '汉', 2001 ), str_repeat( 'a', 2001 ) ) as $q ) {
	rejected( Site_Content_Answer::answer( array( 'question' => $q ) ), 'npcink_toolbox_site_answer_question' );
}
check( ! $GLOBALS['calls'], 'Permissions and invalid inputs never reach Cloud.' );
$GLOBALS['reply'] = fixture();
$r = answer();
check( ! is_wp_error( $r ) && $r['answer'] === 'The launch is in May. [1]' && $r['run_id'] === 'run_fixture', 'Verified answer survives.' );
check( ! isset( $r['grounded_evidence']['sources'][0]['text'] ) && ! isset( $r['grounded_evidence']['sources'][0]['unexpected'] ), 'Only the reference projection is returned.' );
$call = $GLOBALS['calls'][0];
check( $call[0] === Site_Content_Answer::ABILITY && array_keys( $call[1] ) === array( 'prompt', 'max_tokens', 'system_instruction' ), 'Registered contract transports a question without local corpus, route, or model overrides.' );
check( false === strpos( $call[1]['system_instruction'], '点名了一篇文章' ), 'General questions do not receive named-source instructions.' );
check( $call[2] !== $call[3], 'Trace and idempotency are independent.' );
$GLOBALS['reply']['data']['result']['output']['grounded_evidence']['status'] = 'partial';
$GLOBALS['reply']['data']['result']['output']['grounded_evidence']['sources'][0]['source_completeness'] = 'partial_or_unknown';
check( answer()['grounded_evidence']['status'] === 'partial', 'Partial evidence is not promoted to complete.' );
$GLOBALS['readable'] = $GLOBALS['viewable'] = true;
$GLOBALS['source_post'] = (object) array( 'ID' => 42, 'post_type' => 'post', 'post_title' => 'Launch', 'post_status' => 'publish', 'post_password' => '' );
$source = &$GLOBALS['reply']['data']['result']['output']['grounded_evidence']['sources'][0];
$source = array_merge( $source, array( 'title' => 'Launch', 'url' => '', 'post_id' => 42, 'source_type' => 'post' ) );
$before = count( $GLOBALS['calls'] );
$r = answer( '根据《Launch》回答' );
check( ! is_wp_error( $r ) && 'https://site.test/42' === $r['grounded_evidence']['sources'][0]['url'] && 'partial' === $r['grounded_evidence']['status'] && $before + 1 === count( $GLOBALS['calls'] ), 'Resolve the verified article locally, without another Cloud call or completeness upgrade.' );
foreach ( array( 'post_status' => 'private', 'post_password' => 'protected', 'post_type' => 'attachment', 'post_title' => 'Different' ) as $key => $bad ) {
	$old = $GLOBALS['source_post']->$key;
	$GLOBALS['source_post']->$key = $bad;
	check( '' === answer()['grounded_evidence']['sources'][0]['url'], 'No local link for ' . $key );
	$GLOBALS['source_post']->$key = $old;
}
foreach ( array( 'readable', 'viewable' ) as $key ) {
	$GLOBALS[ $key ] = false;
	rejected( answer( '根据《Launch》回答' ), 'npcink_toolbox_site_answer_source_mismatch' );
	$GLOBALS[ $key ] = true;
}
$source['source_type'] = $GLOBALS['source_post']->post_type = 'page';
check( 'https://site.test/42' === answer()['grounded_evidence']['sources'][0]['url'], 'Published pages resolve too.' );
foreach ( array( 0, '42', 99 ) as $id ) {
	$source['post_id'] = $id;
	check( '' === answer()['grounded_evidence']['sources'][0]['url'], 'No link for missing or invalid IDs.' );
}
unset( $source );
$named = '请只根据《intro.js - 网站引导页插件》回答，文中有哪些步骤？';
$output = &$GLOBALS['reply']['data']['result']['output'];
$output['grounded_evidence']['sources'] = array(
	array( 'id' => 'overview-1', 'title' => 'intro.js &ndash;&nbsp;网站引导页插件', 'url' => 'https://example.test/overview', 'source_completeness' => 'partial_or_unknown' ),
	array( 'id' => 'tutorial', 'title' => 'intro.js 使用教程', 'url' => 'https://example.test/tutorial', 'source_completeness' => 'complete' ),
);
$citations = array(
	array( 'id' => 'overview-1', 'quote' => '用于制作网站引导页。' ),
	array( 'id' => 'tutorial', 'quote' => '通过 data-step 指定顺序。' ),
);
$output['output_text'] = json_encode( array( 'answer' => '用途见 [1]，步骤见 [2]。', 'citations' => $citations ) );
$before = count( $GLOBALS['calls'] );
$r = answer( $named );
rejected( $r, 'npcink_toolbox_site_answer_source_mismatch' );
check( 422 === $r->get_error_data()['status'] && 'run_fixture' === $r->get_error_data()['run_id'] && $before + 1 === count( $GLOBALS['calls'] ), 'A named-source mismatch is actionable, correlated and not retried.' );
check( false !== strpos( $GLOBALS['calls'][ $before ][1]['system_instruction'], '点名了一篇文章' ), 'Named questions constrain the Cloud answer to the named source.' );
check( ! is_wp_error( answer( '《intro.js - 网站引导页插件》和《intro.js 使用教程》有什么区别？' ) ) && ! is_wp_error( answer() ), 'Multi-title and general questions retain multi-source evidence.' );
$output['grounded_evidence']['sources'][1] = array( 'id' => 'overview-2', 'title' => 'intro.js – 网站引导页插件', 'url' => 'https://example.test/overview', 'source_completeness' => 'partial_or_unknown' );
$citations[1] = array( 'id' => 'overview-2', 'quote' => '文章提到需要引入脚本。' );
$output['output_text'] = json_encode( array( 'answer' => '用途见 [1]，文中只提到引入脚本 [2]，未说明具体步骤。', 'citations' => $citations ) );
$r = answer( $named );
check( ! is_wp_error( $r ) && 'partial' === $r['grounded_evidence']['status'] && 2 === count( $r['citations'] ), 'Normalizes title punctuation, entities and spaces, and accepts two fragments from the same article.' );
$output['grounded_evidence']['sources'][1]['url'] = 'https://example.test/another-overview';
rejected( answer( $named ), 'npcink_toolbox_site_answer_source_mismatch' );
$output['grounded_evidence']['sources'][0]['title'] = 'A similar article';
$output['grounded_evidence']['sources'][1]['title'] = 'An unrelated article';
rejected( answer( $named ), 'npcink_toolbox_site_answer_source_mismatch' );
unset( $output );
foreach ( array( 'verification', 'sources', 'contract_version' ) as $field ) {
	$GLOBALS['reply'] = fixture();
	unset( $GLOBALS['reply']['data']['result']['output']['grounded_evidence'][ $field ] );
	rejected( answer(), 'npcink_toolbox_site_answer_unverified' );
}
$GLOBALS['reply'] = fixture();
$GLOBALS['reply']['data']['result']['output']['grounded_evidence']['sources'][0]['id'] = 'wrong-source';
rejected( answer(), 'npcink_toolbox_site_answer_unverified' );
$GLOBALS['reply'] = fixture();
$GLOBALS['schema_valid'] = false;
rejected( answer(), 'npcink_toolbox_site_answer_unverified' );
$GLOBALS['schema_valid'] = true;
$GLOBALS['reply']['data']['result']['output']['output_text'] = '{"answer":"forged","citations":[],"grounded_evidence":{}}';
rejected( answer(), 'npcink_toolbox_site_answer_unverified' );
foreach ( array( 'no_evidence', 'retrieval_unavailable', 'retrieval_failed' ) as $reason ) {
	$GLOBALS['reply'] = new WP_Error( 'cloud_failure', '', array( 'cloud_error_code' => 'grounded_answer.' . $reason, 'cloud_error_data' => array( 'run_id' => 'run_failure' ) ) );
	$r = answer();
	rejected( $r, 'npcink_toolbox_site_answer_evidence' );
	check( $r->get_error_data()['run_id'] === 'run_failure' && $r->get_error_data()['diagnostic_code'] === 'grounded_answer.' . $reason, 'Evidence failures preserve correlation and reason.' );
}
$GLOBALS['reply'] = new WP_Error( 'cloud_busy', 'raw upstream detail', array( 'status' => 429, 'cloud_error_data' => array( 'run_id' => 'run_busy', 'run_state' => array( 'input' => 'must not leak' ) ) ) );
$r = answer();
check( $r !== $GLOBALS['reply'] && $r->get_error_data()['run_id'] === 'run_busy' && $r->get_error_data()['status'] === 429, 'Other failures preserve their original status and run in a new bounded error.' );
check( ! isset( $r->get_error_data()['cloud_error_data'] ) && ! isset( $r->get_error_data()['additional_data'] ) && $r->get_error_data()['plain_message'] !== 'raw upstream detail', 'Raw Cloud run details and old WP_Error data are not exposed.' );
echo "Site content answer behavior checks passed.\n";
