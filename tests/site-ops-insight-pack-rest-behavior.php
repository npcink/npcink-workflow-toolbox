<?php
/**
 * Behavior checks for the Site Ops insight pack REST bridge (read-only pack + MVP QA).
 *
 * @package Npcink_Toolbox
 */

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/wp-stub/' );
}

if ( ! class_exists( 'WP_Error' ) ) {
	class WP_Error {
		private string $code;
		private string $message;
		/** @var array<string,mixed> */
		private array $data;

		public function __construct( string $code, string $message = '', array $data = array() ) {
			$this->code    = $code;
			$this->message = $message;
			$this->data    = $data;
		}

		public function get_error_code(): string {
			return $this->code;
		}

		public function get_error_message(): string {
			return $this->message;
		}

		/** @return array<string,mixed> */
		public function get_error_data() {
			return $this->data;
		}
	}
}

if ( ! class_exists( 'WP_REST_Response' ) ) {
	class WP_REST_Response {
		/** @var mixed */
		private $data;

		public function __construct( $data = null ) {
			$this->data = $data;
		}

		public function get_data() {
			return $this->data;
		}
	}
}

if ( ! class_exists( 'WP_REST_Request' ) ) {
	class WP_REST_Request {
		private string $route  = '';
		private string $method = 'GET';
		private array $params = array();

		public function __construct( string $route = '', string $method = 'GET' ) {
			$this->route  = $route;
			$this->method = $method;
		}

		public function get_route(): string {
			return $this->route;
		}

		public function get_method(): string {
			return $this->method;
		}

		public function get_header( string $key ) {
			return null;
		}

		public function get_param( string $key ) {
			return $this->params[ $key ] ?? null;
		}
		public function set_param( string $key, $value ): void {
			$this->params[ $key ] = $value;
		}
	}
}

if ( ! function_exists( '__' ) ) {
	function __( $text, $domain = null ) {
		return $text;
	}
}
if ( ! function_exists( 'is_wp_error' ) ) {
	function is_wp_error( $value ): bool {
		return $value instanceof WP_Error;
	}
}
if ( ! function_exists( 'rest_ensure_response' ) ) {
	function rest_ensure_response( $value ) {
		return $value instanceof WP_REST_Response ? $value : new WP_REST_Response( $value );
	}
}
if ( ! function_exists( 'sanitize_key' ) ) {
	function sanitize_key( $key ) {
		return strtolower( preg_replace( '/[^a-zA-Z0-9_\-]/', '', (string) $key ) );
	}
}
if ( ! function_exists( 'sanitize_textarea_field' ) ) {
	function sanitize_textarea_field( $value ) {
		return trim( strip_tags( (string) $value ) );
	}
}

if ( ! function_exists( 'wp_json_encode' ) ) {
	function wp_json_encode( $data, $options = 0, $depth = 512 ) {
		return json_encode( $data, $options, $depth );
	}
}

if ( ! function_exists( 'wp_generate_uuid4' ) ) {
	function wp_generate_uuid4(): string {
		return '00000000-0000-4000-8000-000000000000';
	}
}

if ( ! function_exists( 'sanitize_text_field' ) ) {
	function sanitize_text_field( $value ) {
		return trim( strip_tags( (string) $value ) );
	}
}
if ( ! function_exists( 'wp_strip_all_tags' ) ) {
	function wp_strip_all_tags( $value ) {
		return strip_tags( (string) $value );
	}
}
if ( ! function_exists( 'absint' ) ) {
	function absint( $value ): int {
		return abs( (int) $value );
	}
}
if ( ! function_exists( 'current_user_can' ) ) {
	function current_user_can( string $capability ): bool {
		return empty( $GLOBALS['inventory_denied'] ) && in_array( $capability, array( 'manage_options', 'edit_posts', 'read_post', 'edit_post' ), true );
	}
}
if ( ! function_exists( 'get_option' ) ) {
	function get_option( string $name, $default = false ) {
		return $GLOBALS['site_ops_rest_options'][ $name ] ?? $default;
	}
}
if ( ! function_exists( 'get_bloginfo' ) ) {
	function get_bloginfo( string $show ) {
		$map = array(
			'name'        => 'Example Site',
			'description' => 'Example description',
		);
		return $map[ $show ] ?? '';
	}
}
if ( ! function_exists( 'home_url' ) ) {
	function home_url( string $path = '/' ): string {
		return 'https://example.test' . $path;
	}
}
if ( ! function_exists( 'wp_parse_url' ) ) {
	function wp_parse_url( $url, $component = -1 ) {
		$parts = parse_url( (string) $url );
		if ( -1 === $component ) {
			return $parts;
		}
		$map = array(
			PHP_URL_SCHEME => 'scheme',
			PHP_URL_HOST   => 'host',
			PHP_URL_PORT   => 'port',
			PHP_URL_PATH   => 'path',
		);
		$key = $map[ $component ] ?? null;
		return null === $key ? null : ( $parts[ $key ] ?? null );
	}
}
class WP_Post extends stdClass {}
function get_post_meta() { return ''; }
function get_post_thumbnail_id() { return 0; }
function get_comments_number() { return 0; }
function wp_get_post_terms() { return array(); }
if ( ! function_exists( 'get_posts' ) ) {
	function get_posts( array $args = array() ): array {
		if ( ! empty( $GLOBALS['empty_window'] ) || 'attachment' === $args['post_type'] ) { return array(); }
		$post = new WP_Post();
		$post->ID = 11;
		$post->post_title = 'Sample Public Title';
		$post->post_status = 'publish';
		$post->post_date = '2020-01-01';
		$post->post_type = 'post';
		$post->post_content = $post->post_excerpt = $post->post_date_gmt = $post->post_modified_gmt = $post->post_password = '';
		$GLOBALS['inventory_posts'][11] = $post;
		if ( getenv( 'NPCINK_TEST_TOOLKIT_ROOT' ) ) {
			$protected = clone $post;
			$protected->ID = 12;
			$protected->post_password = '0';
			$protected->post_title = 'PASSWORD_MARKER';
			$GLOBALS['inventory_posts'][12] = $protected;
			return array( $protected, $post );
		}
		return array( $post );
	}
}
if ( ! function_exists( 'get_comments' ) ) {
	function get_comments( array $args = array() ): array {
		return array();
	}
}
if ( ! function_exists( 'get_terms' ) ) {
	function get_terms( array $args = array() ) {
		return array();
	}
}
if ( ! function_exists( 'wp_count_posts' ) ) {
	function wp_count_posts( $type = 'post' ) {
		if ( isset( $GLOBALS['count_override'] ) ) { return $GLOBALS['count_override']; }
		return (object) array( 'publish' => 'post' === $type ? 4 : 1 );
	}
}
if ( ! function_exists( 'wp_count_attachments' ) ) {
	function wp_count_attachments() {
		return (object) array( 'image' => 0 );
	}
}
if ( ! function_exists( 'wp_count_comments' ) ) {
	function wp_count_comments() {
		return (object) array( 'approved' => 0, 'moderated' => 0, 'spam' => 0, 'trash' => 0, 'total_comments' => 0 );
	}
}
if ( ! function_exists( 'has_filter' ) ) {
	function has_filter( $hook ) {
		return false;
	}
}
if ( ! function_exists( 'apply_filters' ) ) {
	function apply_filters( $hook, $value ) {
		return $value;
	}
}
if ( ! function_exists( 'is_plugin_active' ) ) {
	function is_plugin_active( $plugin ): bool {
		return false;
	}
}
if ( ! function_exists( 'get_plugins' ) ) {
	function get_plugins(): array {
		return array();
	}
}

$GLOBALS['site_ops_rest_options'] = array();

function site_ops_rest_assert( bool $condition, string $message ): void {
	if ( ! $condition ) {
		fwrite( STDERR, "FAIL: {$message}\n" );
		exit( 1 );
	}
	echo "PASS: {$message}\n";
}

require_once dirname( __DIR__ ) . '/includes/Plugin.php';
require_once dirname( __DIR__ ) . '/includes/Settings.php';
require_once dirname( __DIR__ ) . '/includes/Site_Ops_Snapshot_Collector.php';
require_once dirname( __DIR__ ) . '/includes/Site_Ops_Insight_Builder.php';
require_once dirname( __DIR__ ) . '/includes/Insight_Pack_Answer_Guidance.php';
require_once dirname( __DIR__ ) . '/includes/Rest_Site_Ops_Insight_Bridges.php';

$bridge_source = (string) file_get_contents( dirname( __DIR__ ) . '/includes/Rest_Site_Ops_Insight_Bridges.php' );
site_ops_rest_assert( false === strpos( $bridge_source, 'run_site_ops_cloud_analysis' ), 'Bridge source never calls run_site_ops_cloud_analysis.' );
site_ops_rest_assert( false === strpos( $bridge_source, 'cloud_inspection' ), 'Bridge source does not reference cloud_inspection pause bypass.' );
site_ops_rest_assert( false === strpos( $bridge_source, 'Site_Ops_Cloud_Request_Builder' ), 'Bridge source does not assemble Cloud request payloads.' );
site_ops_rest_assert( false !== strpos( $bridge_source, 'site_ops_insight_pack_qa' ), 'Bridge exposes site_ops_insight_pack_qa for MVP UI.' );
site_ops_rest_assert( false !== strpos( $bridge_source, 'execute_runtime' ), 'QA path uses Runtime Client execute_runtime.' );
site_ops_rest_assert( false !== strpos( $bridge_source, 'hosted_ai_content_support.v1' ), 'QA path uses hosted_ai_content_support.v1.' );
site_ops_rest_assert( false === strpos( $bridge_source, 'summary_prompt_mode' ), 'QA payload omits rejected summary_prompt_mode.' );
site_ops_rest_assert( false === strpos( $bridge_source, 'http_timeout_seconds' ), 'QA payload omits rejected http_timeout_seconds.' );
site_ops_rest_assert( false === strpos( $bridge_source, 'connect_timeout_seconds' ), 'QA payload omits rejected connect_timeout_seconds.' );

$missing = Npcink_Toolbox\Insight_Pack_Read::open( null );
site_ops_rest_assert( is_wp_error( $missing ) && 'npcink_toolbox_review_reader_unavailable' === $missing->get_error_code(), 'No local fallback without Toolkit.' );
require_once __DIR__ . '/fixtures/insight-inventory.php';
// Exercise the real CLI script with an isolated, single-use error transport.
if ( in_array( $argv[1] ?? '', array( 'scope_success', 'cloud_runtime_response_invalid', 'cloud_commercial_concurrency_exceeded' ), true ) ) {
	class Npcink_Cloud_Runtime_Client_Factory {
		public static function configured(): self { return new self(); }
		public function execute_runtime( $payload, $trace, $key ) {
			$message = $payload['input']['messages'][1]['content'];
			if ( str_contains( $message, 'site_id' ) || str_contains( $message, 'PASSWORD_MARKER' ) ) { exit( 3 ); }
			fwrite( STDOUT, "CLI_DISPATCH\n" );
			if ( 'scope_success' === $GLOBALS['argv'][1] ) {
				return array( 'run_id' => 'fixture', 'status' => 'succeeded', 'result' => array( 'output_text' => 'CLI fixture' ) );
			}
			return new WP_Error( $GLOBALS['argv'][1], 'Fixture failure' );
		}
	}
	putenv( 'NPCINK_INSIGHT_QA_OUT' );
	$args = array( '检查本站' );
	require dirname( __DIR__ ) . '/scripts/insight-pack-cloud-qa.php';
	exit( 'scope_success' === $argv[1] ? 0 : 4 );
}
$settings = new Npcink_Toolbox\Settings();
$bridge   = new Npcink_Toolbox\Rest_Site_Ops_Insight_Bridges( $settings );
$pack     = $bridge->assemble_insight_pack();

site_ops_rest_assert( is_array( $pack ), 'assemble_insight_pack returns an array.' );
site_ops_rest_assert( Npcink_Toolbox\Site_Ops_Insight_Builder::CONTRACT_VERSION === ( $pack['contract_version'] ?? null ), 'Pack carries site_ops_insight_pack.v1 contract_version.' );
site_ops_rest_assert( 'site_ops_insight_pack' === ( $pack['artifact_type'] ?? null ), 'Pack artifact_type is site_ops_insight_pack.' );
site_ops_rest_assert( false === (bool) ( $pack['direct_wordpress_write'] ?? true ), 'Pack declares no direct WordPress write.' );
site_ops_rest_assert( 'suggestion_only' === ( $pack['write_posture'] ?? null ), 'Pack write_posture is suggestion_only.' );
site_ops_rest_assert( empty( $pack['safety']['cloud_called'] ), 'Pack safety marks cloud_called false.' );
site_ops_rest_assert( empty( $pack['safety']['comment_text_returned'] ), 'Pack omits comment text.' );
site_ops_rest_assert( empty( $pack['safety']['comment_author_email_returned'] ), 'Pack omits comment author email.' );
site_ops_rest_assert( empty( $pack['safety']['comment_ip_returned'] ), 'Pack omits comment IP.' );
site_ops_rest_assert( isset( $pack['summary'], $pack['top_findings'], $pack['data_sources'] ), 'Pack includes summary, top_findings, and data_sources.' );

$response = $bridge->site_ops_insight_pack( new WP_REST_Request( '/npcink-toolbox/v1/site-ops/insight-pack', 'GET' ) );
site_ops_rest_assert( $response instanceof WP_REST_Response, 'REST handler returns WP_REST_Response.' );
$data = $response->get_data();
site_ops_rest_assert( is_array( $data ) && Npcink_Toolbox\Site_Ops_Insight_Builder::CONTRACT_VERSION === ( $data['contract_version'] ?? null ), 'REST response body is the insight pack with contract version.' );

$controller_source = (string) file_get_contents( dirname( __DIR__ ) . '/includes/Rest_Controller.php' );
site_ops_rest_assert( false !== strpos( $controller_source, "\$this->get( '/site-ops/insight-pack', 'site_ops_insight_pack' )" ), 'Rest_Controller registers GET /site-ops/insight-pack.' );
site_ops_rest_assert( false !== strpos( $controller_source, "\$this->post( '/site-ops/insight-pack-qa', 'site_ops_insight_pack_qa' )" ), 'Rest_Controller registers POST /site-ops/insight-pack-qa.' );
// Whitespace-insensitive: phpcs aligns this route map, so the number of spaces
// before => depends on the neighbouring keys. Pinning an exact run of spaces
// would encode formatting instead of behaviour.
site_ops_rest_assert( 1 === preg_match( "~'/site-ops/insight-pack'\s+=> 'cap\.toolbox\.admin'~", $controller_source ), 'Rest_Controller scopes insight-pack to cap.toolbox.admin (manage_options default).' );
site_ops_rest_assert( 1 === preg_match( "~'/site-ops/insight-pack-qa'\s+=> 'cap\.toolbox\.admin'~", $controller_source ), 'Rest_Controller scopes insight-pack-qa to cap.toolbox.admin.' );
site_ops_rest_assert( false !== strpos( $controller_source, 'return $this->site_ops_insight_bridges->site_ops_insight_pack( $request, fn() => $this->permission( $request ) );' ), 'Rest_Controller delegates to the Site Ops insight bridge.' );
site_ops_rest_assert( false !== strpos( $controller_source, 'return $this->site_ops_insight_bridges->site_ops_insight_pack_qa( $request, fn() => $this->permission( $request ) );' ), 'Rest_Controller delegates insight-pack-qa to the Site Ops insight bridge.' );

$admin_source = (string) file_get_contents( dirname( __DIR__ ) . '/includes/Admin_Page.php' );
$js_source    = (string) file_get_contents( dirname( __DIR__ ) . '/assets/admin.js' );
site_ops_rest_assert( false !== strpos( $admin_source, 'data-toolbox-smart-ask' ) && false !== strpos( $admin_source, "'site-and-ask' => true" ) && false !== strpos( $admin_source, 'data-toolbox-tab-target="site-and-ask"' ) && false !== strpos( $admin_source, 'render_smart_ask_panel' ) && false !== strpos( $admin_source, 'data-toolbox-site-check-fold' ), 'Site & Ask hosts the unified Smart Ask shell and folded Site Check.' );
site_ops_rest_assert( false === strpos( $admin_source, 'data-toolbox-insight-pack-qa' ) && false !== strpos( $admin_source, 'data-toolbox-check-to-ask' ) && false !== strpos( $admin_source, 'Ask about this check' ) && false !== strpos( $admin_source, "smart_ask_url( 'site_ops'" ), 'Site Check Current check primary CTA deep-links to Smart Ask with site_ops instead of hosting its own Ask card.' );
site_ops_rest_assert( false !== strpos( $js_source, "const endpoint = 'smart-ask'" ) && false !== strpos( $controller_source, 'public function smart_ask(' ) && false !== strpos( $controller_source, '$this->site_ops_insight_bridges->site_ops_insight_pack_qa( $delegate, fn() => $this->permission( $request ) )' ), 'Unified Ask dispatches to the existing site-check answer path after evidence selection.' );
site_ops_rest_assert( false === strpos( $admin_source, 'data-toolbox-smart-ask-notice' ) && false !== strpos( $js_source, 'This change is saved only after you confirm it.' ) && false === strpos( $admin_source, 'data-toolbox-smart-ask-pack' ) && false !== strpos( $admin_source, 'data-source-hint' ) && false !== strpos( $admin_source, "query_text_param( 'ask_pack' )" ), 'Smart Ask shows the confirmation note contextually, has no package selector, and retains the ask_pack entry hint.' );
site_ops_rest_assert( false !== strpos( $js_source, 'renderSafeMarkdown' ) && false !== strpos( $js_source, 'setMarkdownContent' ) && false !== strpos( $js_source, 'escapeHtml' ), 'Ask UI renders Cloud answers through a sanitizing Markdown helper.' );
site_ops_rest_assert( false !== strpos( $admin_source, 'npcink-toolbox__markdown' ) && false !== strpos( $admin_source, 'data-toolbox-smart-ask-answer' ) && false === strpos( $admin_source, 'data-toolbox-smart-ask-answer style=' ), 'Ask UI answer surface is a Markdown container, not a raw <pre> dump.' );
site_ops_rest_assert( false !== strpos( $admin_source, 'role="status" data-toolbox-smart-ask-progress' ) && false !== strpos( $js_source, 'inputRow.hidden = showWait' ) && false !== strpos( $js_source, 'Processing your question…' ), 'Ask UI replaces the composer controls with a live waiting status while a question is in flight.' );
// Whitespace-insensitive: phpcs requires this assignment block to be aligned, and
// how many spaces that takes depends on the neighbouring keys. Asserting an exact
// run of spaces would pin a formatting accident, not behaviour.
$busy_slot_bridge_wired = false !== strpos( $bridge_source, 'busy_slot' )
	&& 1 === preg_match( '/\$data\[\'status\'\]\s+= 429/', $bridge_source );
site_ops_rest_assert( false !== strpos( $js_source, 'isBusySlotError' ) && false !== strpos( $js_source, 'The previous AI task on this site has not finished yet' ) && $busy_slot_bridge_wired, 'Ask UI maps Cloud busy-slot / 429 to Chinese-friendly copy without raw status dumps.' );


// Plain-language answer guidance (shared by both packs).
$guidance_cls = 'Npcink_Toolbox\\Insight_Pack_Answer_Guidance';

$nested   = array( array( 'content' => array( array( 'text' => ' nested ' ) ) ) );
$messages = array(
	array(
		'role'    => 'user',
		'content' => 'ignored',
	),
	array(
		'role'    => 'assistant',
		'content' => ' assistant ',
	),
);
foreach ( array(
	array(
		array(
			'data' => array(
				'result' => array(
					'output_text' => ' direct ',
					'messages'    => $messages,
				),
			),
		),
		'direct',
	),
	array(
		array(
			'result' => array(
				'messages' => $messages,
				'output'   => $nested,
			),
		),
		'assistant',
	),
	array(
		array(
			'result'  => array( 'output' => $nested ),
			'message' => 'fallback',
		),
		'nested',
	),
	array( array( 'data' => array( 'message' => ' fallback ' ) ), 'fallback' ),
	array(
		array(
			'result' => array(
				'output_text' => ' ',
				'messages'    => array( null ),
				'output'      => false,
			),
		),
		'',
	),
	array( array(), '' ),
) as $case ) {
	site_ops_rest_assert( $case[1] === $guidance_cls::extract_hosted_ai_answer_text( $case[0] ), 'Shared answer extraction preserves response precedence and empty results.' );
}

$sys_prompt = $guidance_cls::system_prompt( $guidance_cls::PACK_SITE_OPS );
site_ops_rest_assert( false !== strpos( $sys_prompt, '不懂技术' ) && false !== strpos( $sys_prompt, '日常口语' ), 'Ask prompt targets a non-technical Chinese site owner.' );
site_ops_rest_assert( false !== strpos( $sys_prompt, '不要出现 JSON 字段名' ) && false !== strpos( $sys_prompt, '搜索结果里的简介' ) && false !== strpos( $sys_prompt, '内容太短的文章' ), 'Ask prompt bans raw field names and maps jargon to everyday words.' );
site_ops_rest_assert( str_contains( $sys_prompt, '用用户的语言' ) && str_contains( $sys_prompt, '复杂问题按需展开' ) && ! str_contains( $sys_prompt, '最多 3 件' ), 'Answers adapt to language and complexity.' );
site_ops_rest_assert( false !== strpos( $sys_prompt, '不含流量' ) && false !== strpos( $sys_prompt, '高流量页面' ) && false !== strpos( $sys_prompt, '不得推定' ), 'Ask prompt forbids citing metrics absent from the pack (traffic).' );
site_ops_rest_assert( str_contains( $sys_prompt, '证据不足时说明缺口' ) && str_contains( $sys_prompt, '事实、假设和验证方法' ), 'Separate hypotheses from site facts and acknowledge gaps.' );
site_ops_rest_assert( false !== strpos( $sys_prompt, '只给建议' ), 'Ask prompt keeps suggestion-only posture.' );
site_ops_rest_assert( 0 === strpos( $guidance_cls::user_message( 'Q', 'x', '{}', '只抽查了 1 篇' ), '站长的问题：Q' ) && false !== strpos( $guidance_cls::user_message( 'Q', 'x', '{}', '只抽查了 1 篇' ), '第一行要写的话' ) && false === strpos( $guidance_cls::user_message( 'Q', 'x', '{}', '只抽查了 1 篇' ), '抽样提示' ), 'User message carries the sample caveat ahead of the pack JSON without an echo-able label.' );
site_ops_rest_assert( false !== strpos( $guidance_cls::user_message( 'Q', 'x', '{}', '只抽查了 1 篇。' ), "：\n只抽查了 1 篇。" ) && false === strpos( $guidance_cls::user_message( 'Q', 'x', '{}', '只抽查了 1 篇。' ), '「只抽查' ), 'Caveat is a plain standalone line, not wrapped in quotes.' );
site_ops_rest_assert( false !== strpos( $guidance_cls::system_prompt( 'x' ), '不带任何前缀、标签、引号或说明' ), 'System rule forbids quotes on the first line.' );
site_ops_rest_assert( "按 60 篇。\n\n1. a" === $guidance_cls::strip_first_line_quotes( "「按 60 篇。」\n\n1. a" ), 'Strips 「」 wrapping the whole first line.' );
site_ops_rest_assert( "按 60 篇。\nb" === $guidance_cls::strip_first_line_quotes( "“按 60 篇。”\nb" ) && "hi\nx" === $guidance_cls::strip_first_line_quotes( '"hi"' . "\nx" ), 'Strips “” and "" wrapping the first line.' );
site_ops_rest_assert( "只抽查。\n「x」" === $guidance_cls::strip_first_line_quotes( "只抽查。\n「x」" ), 'Unwrapped first line and later quotes untouched.' );
site_ops_rest_assert( '“甲”和“乙”' === $guidance_cls::strip_first_line_quotes( '“甲”和“乙”' ) && '「a」「b」' === $guidance_cls::strip_first_line_quotes( '「a」「b」' ), 'Inner quoted spans are kept.' );
site_ops_rest_assert( '' === $guidance_cls::strip_first_line_quotes( '' ) && '「」' === $guidance_cls::strip_first_line_quotes( '「」' ), 'Empty input and empty pair are left alone.' );
site_ops_rest_assert( false !== strpos( $bridge_source, 'Insight_Pack_Answer_Guidance::system_prompt' ), 'Bridge uses the shared plain-language guidance.' );

require_once __DIR__ . '/fixtures/insight-question-budget.php';
assert_insight_question_budget( array( $bridge, 'site_ops_insight_pack_qa' ), 'site_ops_rest_assert' );

check_inventory_delivery( array( $bridge, 'site_ops_insight_pack_qa' ), 'site_ops_rest_assert', true );


if ( getenv( 'NPCINK_TEST_TOOLKIT_ROOT' ) ) {
	$request = new WP_REST_Request();
	$request->set_param( 'question', '本站最值得优化什么？' );
	foreach ( array( '共检查 1 条', '没有可用的公开内容样本' ) as $empty => $expected ) {
		$GLOBALS['empty_window'] = $empty;
		Npcink_Cloud_Runtime_Client_Factory::$requests = array();
		$data = $bridge->site_ops_insight_pack_qa( $request )->get_data();
		$sent = Npcink_Cloud_Runtime_Client_Factory::$requests;
		$messages = $sent[0]['input']['messages'];
		site_ops_rest_assert( 1 === count( $sent ) && str_contains( $messages[0]['content'], $expected ) && ! str_contains( $messages[1]['content'], '第一行要写的话' ), 'One request with accurate scope, no forced echo.' );
		site_ops_rest_assert( str_contains( $data['answer'], '已发布 4 篇文章、1 个页面' ) && str_contains( $data['answer'], $expected ) && str_ends_with( $data['answer'], 'Fixture answer' ), 'Local scope distinguishes the publication counts from the window.' );
	}
	$GLOBALS['fixture_answer'] = '';
	$data = $bridge->site_ops_insight_pack_qa( $request )->get_data();
	site_ops_rest_assert( ! $data['ok'] && '' === $data['answer'], 'A scope note cannot turn an empty answer into success.' );
}
echo "All Site Ops insight pack REST behavior checks passed.\n";
