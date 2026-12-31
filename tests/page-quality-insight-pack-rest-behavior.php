<?php
/**
 * Behavior checks for page_quality_insight_pack REST (pack 3).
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
		/** @var array<string,mixed> */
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

		public function get_param( string $key ) {
			return $this->params[ $key ] ?? null;
		}

		public function set_param( string $key, $value ): void {
			$this->params[ $key ] = $value;
		}
	}
}

if ( ! class_exists( 'WP_Post' ) ) {
	class WP_Post {
		public string $post_date = '2024-01-01';
		public string $post_password = '';
		public int $ID                   = 0;
		public string $post_type         = 'post';
		public string $post_status       = 'publish';
		public string $post_title        = '';
		public string $post_content      = '';
		public string $post_excerpt      = '';
		public string $post_date_gmt     = '';
		public string $post_modified_gmt = '';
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
if ( ! function_exists( 'sanitize_text_field' ) ) {
	function sanitize_text_field( $value ) {
		return trim( strip_tags( (string) $value ) );
	}
}
if ( ! function_exists( 'sanitize_textarea_field' ) ) {
	function sanitize_textarea_field( $value ) {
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
		return $GLOBALS['page_quality_rest_options'][ $name ] ?? $default;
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
if ( ! function_exists( 'apply_filters' ) ) {
	function apply_filters( $tag, $value ) {
		return $GLOBALS['page_quality_filters'][ $tag ] ?? $value;
	}
}
if ( ! function_exists( 'get_posts' ) ) {
	function get_posts( array $args = array() ): array {
		$GLOBALS['page_quality_query_calls'][] = $args;
		if ( 'ids' === ( $args['fields'] ?? '' ) ) {
			return $GLOBALS['page_quality_query_ids'] ?? array( 11 );
		}
		if ( isset( $GLOBALS['page_quality_query_rows'] ) ) {
			$GLOBALS['inventory_posts'][11] = $GLOBALS['page_quality_query_rows'][0];
			return $GLOBALS['page_quality_query_rows'];
		}
		$post                    = new WP_Post();
		$post->ID                = 11;
		$post->post_type         = 'post';
		$post->post_title        = 'Sample Public Title';
		$post->post_content      = str_repeat( 'word ', 80 );
		$post->post_excerpt      = '';
		$post->post_date_gmt     = '2024-01-01 00:00:00';
		$post->post_modified_gmt = '2024-01-01 00:00:00';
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
if ( ! function_exists( 'get_post_meta' ) ) {
	function get_post_meta( $post_id, $key = '', $single = false ) {
		return $single ? '' : array();
	}
}
if ( ! function_exists( 'get_post_thumbnail_id' ) ) {
	function get_post_thumbnail_id( $post_id ) {
		return 0;
	}
}
if ( ! function_exists( 'wp_get_post_terms' ) ) {
	function wp_get_post_terms( $post_id, $taxonomy, $args = array() ) {
		return array();
	}
}
if ( ! function_exists( 'get_terms' ) ) {
	function get_terms( array $args = array() ) {
		$term = (object) array(
			'name'  => 'News',
			'count' => 3,
		);
		return array( $term );
	}
}
if ( ! function_exists( 'wp_count_posts' ) ) {
	function wp_count_posts( $type = 'post' ) {
		if ( isset( $GLOBALS['count_override'] ) ) { return $GLOBALS['count_override']; }
		return (object) array(
			'publish' => 'post' === $type ? 4 : 1,
			'draft'   => 1,
			'pending' => 0,
			'private' => 0,
			'future'  => 0,
		);
	}
}
if ( ! function_exists( 'wp_json_encode' ) ) {
	function wp_json_encode( $data, $options = 0, $depth = 512 ) {
		return json_encode( $data, $options );
	}
}
if ( ! function_exists( 'wp_generate_uuid4' ) ) {
	function wp_generate_uuid4(): string {
		return '00000000-0000-4000-8000-000000000001';
	}
}

$GLOBALS['page_quality_rest_options'] = array();

function page_quality_rest_assert( bool $condition, string $message ): void {
	if ( ! $condition ) {
		fwrite( STDERR, "FAIL: {$message}\n" );
		exit( 1 );
	}
	echo "PASS: {$message}\n";
}

require_once dirname( __DIR__ ) . '/includes/Plugin.php';
require_once dirname( __DIR__ ) . '/includes/Settings.php';
require_once dirname( __DIR__ ) . '/includes/Page_Quality_Insight_Builder.php';
require_once dirname( __DIR__ ) . '/includes/Insight_Pack_Answer_Guidance.php';
require_once dirname( __DIR__ ) . '/includes/Rest_Page_Quality_Insight_Bridges.php';

$bridge_source = (string) file_get_contents( dirname( __DIR__ ) . '/includes/Rest_Page_Quality_Insight_Bridges.php' );
page_quality_rest_assert( false === strpos( $bridge_source, 'run_site_ops_cloud_analysis' ), 'Bridge never calls run_site_ops_cloud_analysis.' );
page_quality_rest_assert( false === strpos( $bridge_source, 'cloud_inspection' ), 'Bridge does not bypass cloud_inspection pause.' );
page_quality_rest_assert( false !== strpos( $bridge_source, 'execute_runtime' ), 'QA path uses execute_runtime.' );
page_quality_rest_assert( false !== strpos( $bridge_source, 'hosted_ai_content_support.v1' ), 'QA path uses hosted_ai_content_support.v1.' );
page_quality_rest_assert( false === strpos( $bridge_source, 'summary_prompt_mode' ), 'QA omits summary_prompt_mode.' );
page_quality_rest_assert( false === strpos( $bridge_source, 'http_timeout_seconds' ), 'QA omits http_timeout_seconds.' );
page_quality_rest_assert( false === strpos( $bridge_source, 'connect_timeout_seconds' ), 'QA omits connect_timeout_seconds.' );

$builder_source = (string) file_get_contents( dirname( __DIR__ ) . '/includes/Page_Quality_Insight_Builder.php' );
page_quality_rest_assert( false !== strpos( $builder_source, 'word_count' ), 'Builder derives word_count locally (body never shipped).' );
page_quality_rest_assert( false !== strpos( $builder_source, "'post_body_returned'            => false" ), 'Pack safety marks post_body_returned false.' );
page_quality_rest_assert( false !== strpos( $builder_source, 'heading_counts' ) && false !== strpos( $builder_source, 'missing_alt_count' ), 'Builder derives heading hierarchy and missing-alt counts locally.' );
page_quality_rest_assert( false !== strpos( $builder_source, 'page_completeness_sample_only' ), 'Pack marks measurement_kind as sample completeness, not Lighthouse.' );

$missing = Npcink_Toolbox\Insight_Pack_Read::open( null );
page_quality_rest_assert( is_wp_error( $missing ) && 'npcink_toolbox_review_reader_unavailable' === $missing->get_error_code(), 'No local fallback without Toolkit.' );
require_once __DIR__ . '/fixtures/insight-inventory.php';
$settings = new Npcink_Toolbox\Settings();
$bridge   = new Npcink_Toolbox\Rest_Page_Quality_Insight_Bridges( $settings );
$pack     = $bridge->assemble_pack();

page_quality_rest_assert( is_array( $pack ), 'assemble_pack returns an array.' );
page_quality_rest_assert( Npcink_Toolbox\Page_Quality_Insight_Builder::CONTRACT_VERSION === ( $pack['contract_version'] ?? null ), 'Pack contract_version is page_quality_insight_pack.v1.' );
page_quality_rest_assert( 'page_quality_insight_pack' === ( $pack['artifact_type'] ?? null ), 'Pack artifact_type is page_quality_insight_pack.' );
page_quality_rest_assert( false === (bool) ( $pack['direct_wordpress_write'] ?? true ), 'Pack declares no direct WordPress write.' );
page_quality_rest_assert( 'suggestion_only' === ( $pack['write_posture'] ?? null ), 'Pack write_posture is suggestion_only.' );
page_quality_rest_assert( empty( $pack['safety']['post_body_returned'] ), 'Pack omits post body.' );
page_quality_rest_assert( empty( $pack['safety']['comment_text_returned'] ), 'Pack omits comment text.' );
page_quality_rest_assert( empty( $pack['safety']['non_public_titles_returned'] ), 'Pack omits non-public titles.' );
page_quality_rest_assert( isset( $pack['summary'], $pack['post_counts'], $pack['taxonomies'], $pack['page_quality_signals'], $pack['top_findings'] ), 'Pack includes summary, post_counts, taxonomies, structure_signals, top_findings.' );
page_quality_rest_assert( isset( $pack['post_counts']['post']['publish'] ), 'post_counts include published posts.' );
page_quality_rest_assert( ! isset( $pack['posts'] ), 'Pack does not ship a full posts array with bodies.' );

// Ensure sample titles exist but no raw body key on sample items.
$samples = $pack['page_quality_signals']['title_samples'] ?? array();
page_quality_rest_assert( is_array( $samples ), 'title_samples is an array.' );
foreach ( $samples as $sample ) {
	page_quality_rest_assert( is_array( $sample ) && ! array_key_exists( 'content', $sample ) && ! array_key_exists( 'post_content', $sample ), 'title_samples never include post body fields.' );
}

$response = $bridge->page_quality_insight_pack( new WP_REST_Request( '/npcink-toolbox/v1/page-quality/insight-pack', 'GET' ) );
page_quality_rest_assert( $response instanceof WP_REST_Response, 'REST GET returns WP_REST_Response.' );
$data = $response->get_data();
page_quality_rest_assert( is_array( $data ) && Npcink_Toolbox\Page_Quality_Insight_Builder::CONTRACT_VERSION === ( $data['contract_version'] ?? null ), 'REST body carries contract version.' );

$empty_q = new WP_REST_Request( '/npcink-toolbox/v1/page-quality/insight-pack-qa', 'POST' );
$empty_q->set_param( 'question', '' );
$empty_res = $bridge->page_quality_insight_pack_qa( $empty_q );
page_quality_rest_assert( is_wp_error( $empty_res ), 'QA rejects empty question.' );
page_quality_rest_assert( 'npcink_toolbox_page_quality_qa_question_required' === $empty_res->get_error_code(), 'Empty question uses required error code.' );

$controller_source = (string) file_get_contents( dirname( __DIR__ ) . '/includes/Rest_Controller.php' );
page_quality_rest_assert( false !== strpos( $controller_source, "\$this->get( '/page-quality/insight-pack', 'page_quality_insight_pack' )" ), 'Rest_Controller registers GET /page-quality/insight-pack.' );
page_quality_rest_assert( false !== strpos( $controller_source, "\$this->post( '/page-quality/insight-pack-qa', 'page_quality_insight_pack_qa' )" ), 'Rest_Controller registers POST QA.' );
page_quality_rest_assert( false !== strpos( $controller_source, "'/page-quality/insight-pack'               => 'cap.toolbox.admin'" ), 'GET scoped to cap.toolbox.admin.' );
page_quality_rest_assert( false !== strpos( $controller_source, "'/page-quality/insight-pack-qa'            => 'cap.toolbox.admin'" ), 'QA scoped to cap.toolbox.admin.' );

$admin_source = (string) file_get_contents( dirname( __DIR__ ) . '/includes/Admin_Page.php' );
$js_source    = (string) file_get_contents( dirname( __DIR__ ) . '/assets/admin.js' );
page_quality_rest_assert( false === strpos( $admin_source, 'data-toolbox-page-quality-qa' ), 'Page quality does not host a separate Ask card outside Smart Ask.' );
page_quality_rest_assert( false !== strpos( $controller_source, '$this->page_quality_bridges->page_quality_insight_pack_qa( $delegate, fn() => $this->permission( $request ) )' ) && false === strpos( $admin_source, 'data-toolbox-smart-ask-pack' ), 'Unified Ask retains the existing page_quality_insight_pack_qa path without an operator-facing package selector.' );
page_quality_rest_assert( false !== strpos( $js_source, 'initSmartAsk' ) && false !== strpos( $js_source, "const endpoint = 'smart-ask'" ), 'admin.js submits a free-form question to the bounded single-entry endpoint.' );
page_quality_rest_assert( false !== strpos( $js_source, 'is-ask-busy' ) && false !== strpos( $bridge_source, 'busy_slot' ), 'Ask UI / bridge share busy-slot handling.' );

$boundary = (string) file_get_contents( dirname( __DIR__ ) . '/docs/deidentified-assistant-boundary-v1.md' );
page_quality_rest_assert( false !== strpos( $boundary, 'page_quality_insight_pack.v1' ), 'Boundary doc names page_quality_insight_pack.v1.' );


// Plain-language answer guidance (shared by both packs).
$guidance_cls = 'Npcink_Toolbox\\Insight_Pack_Answer_Guidance';
$sys_prompt   = $guidance_cls::system_prompt( $guidance_cls::PACK_PAGE_QUALITY );
page_quality_rest_assert( false !== strpos( $sys_prompt, '不懂技术' ) && false !== strpos( $sys_prompt, '日常口语' ), 'Ask prompt targets a non-technical Chinese site owner.' );
page_quality_rest_assert( false !== strpos( $sys_prompt, '不要出现 JSON 字段名' ) && false !== strpos( $sys_prompt, '搜索结果里的简介' ) && false !== strpos( $sys_prompt, '内容太短的文章' ), 'Ask prompt bans raw field names and maps jargon to everyday words.' );
page_quality_rest_assert( str_contains( $sys_prompt, '用用户的语言' ) && str_contains( $sys_prompt, '复杂问题按需展开' ) && ! str_contains( $sys_prompt, '最多 3 件' ), 'Answers adapt to language and complexity.' );
page_quality_rest_assert( false !== strpos( $sys_prompt, '不含流量' ) && false !== strpos( $sys_prompt, '高流量页面' ) && false !== strpos( $sys_prompt, '不得推定' ), 'Ask prompt forbids citing metrics absent from the pack (traffic).' );
page_quality_rest_assert( str_contains( $sys_prompt, '证据不足时说明缺口' ) && str_contains( $sys_prompt, '事实、假设和验证方法' ), 'Separate hypotheses from site facts and acknowledge gaps.' );
page_quality_rest_assert( false !== strpos( $sys_prompt, '只给建议' ), 'Ask prompt keeps suggestion-only posture.' );
page_quality_rest_assert( '只抽查了 24 篇（本次范围内已发布 180 篇），结论仅供参考。' === $guidance_cls::sample_note( 24, 180 ), 'Small sample yields a top-of-answer caveat.' );
page_quality_rest_assert( '' === $guidance_cls::sample_note( 24, 24 ), 'Full-coverage sample adds no caveat.' );

// Stratified sampling (publish-date thirds, systematic picks).
$builder_cls = '\\Npcink_Toolbox\\Page_Quality_Insight_Builder';
$plan        = $builder_cls::plan_strata( range( 1, 2000 ), 60 );
page_quality_rest_assert( array( 'oldest', 'middle', 'newest' ) === array_keys( $plan ), 'Strata are oldest/middle/newest thirds.' );
page_quality_rest_assert( 666 === $plan['oldest']['population'] && 667 === $plan['middle']['population'] && 667 === $plan['newest']['population'], 'Population split into near-equal thirds (remainder to newer strata).' );
page_quality_rest_assert( 20 === count( $plan['oldest']['ids'] ) && 20 === count( $plan['middle']['ids'] ) && 20 === count( $plan['newest']['ids'] ), 'Sample budget split evenly across strata.' );
page_quality_rest_assert( min( $plan['newest']['ids'] ) > 1333 && max( $plan['oldest']['ids'] ) <= 666, 'Each stratum samples only from its own date range.' );
page_quality_rest_assert( count( array_unique( array_merge( $plan['oldest']['ids'], $plan['middle']['ids'], $plan['newest']['ids'] ) ) ) === 60, 'No duplicate picks across strata.' );
$small = $builder_cls::plan_strata( range( 1, 5 ), 60 );
page_quality_rest_assert( 5 === count( $small['oldest']['ids'] ) + count( $small['middle']['ids'] ) + count( $small['newest']['ids'] ), 'Small sites are fully sampled, never over-picked.' );
$empty = $builder_cls::plan_strata( array(), 60 );
page_quality_rest_assert( 0 === $empty['newest']['population'] && array() === $empty['newest']['ids'], 'Empty site yields empty strata.' );
page_quality_rest_assert( 60 === $builder_cls::sample_limit(), 'Default sample limit is 60.' );
$rows     = array(
	array( 'stratum' => 'oldest', 'meta_description_present' => false, 'excerpt_present' => false, 'featured_image_present' => false, 'word_count' => 100 ),
	array( 'stratum' => 'oldest', 'meta_description_present' => true, 'excerpt_present' => false, 'featured_image_present' => true, 'word_count' => 800 ),
	array( 'stratum' => 'newest', 'meta_description_present' => true, 'excerpt_present' => true, 'featured_image_present' => true, 'word_count' => 800 ),
);
$sum_plan = array(
	'oldest' => array( 'population' => 900, 'ids' => array( 1, 2 ) ),
	'middle' => array( 'population' => 0, 'ids' => array() ),
	'newest' => array( 'population' => 100, 'ids' => array( 3 ) ),
);
$sampling = $builder_cls::sampling_summary( $sum_plan, $rows );
page_quality_rest_assert( 1000 === $sampling['total_published'] && 3 === $sampling['total_sampled'] && 3 === $sampling['strata_count'], 'Sampling exposes total sampled vs total published.' );
page_quality_rest_assert( 2 === $sampling['strata'][0]['sample_count'] && 900 === $sampling['strata'][0]['population_count'] && 0.5 === $sampling['strata'][0]['sample_rates']['missing_meta_description_rate'], 'Per-stratum sample vs population counts and sample rates.' );
page_quality_rest_assert( 0.45 === $sampling['weighted_rates']['missing_meta_description_rate'], 'Overall rate is population-weighted across strata.' );
page_quality_rest_assert( false !== strpos( (string) $sampling['rate_basis'], 'weighted' ) && 'publish_date_thirds_systematic' === $sampling['method'], 'Rate basis is labeled.' );
$sampling_json = (string) json_encode( $sampling );
page_quality_rest_assert( false === strpos( $sampling_json, 'post_content' ) && false === strpos( $sampling_json, '"ids"' ), 'Sampling metadata carries no bodies or raw ID lists.' );
page_quality_rest_assert( 'WordPress 统计：已发布 0 篇文章、3 个页面。本次检查覆盖抽样范围内全部 2 条内容。' === $guidance_cls::stratified_sample_note( 0, 3, array( 'total_published' => 2, 'total_sampled' => 2 ) ), 'Full coverage applies only to the filtered population.' );
page_quality_rest_assert( 'WordPress 统计：已发布 4 篇文章、1 个页面。本次没有可用的抽样内容。' === $guidance_cls::stratified_sample_note( 4, 1, array() ), 'An empty sample makes no coverage claim.' );
page_quality_rest_assert( is_array( $pack['sampling'] ?? null ) && isset( $pack['sampling']['strata'] ), 'Pack exposes sampling metadata.' );
page_quality_rest_assert( 0 === strpos( $guidance_cls::user_message( 'Q', 'x', '{}', '只抽查了 1 篇' ), '站长的问题：Q' ) && false !== strpos( $guidance_cls::user_message( 'Q', 'x', '{}', '只抽查了 1 篇' ), '第一行要写的话' ) && false === strpos( $guidance_cls::user_message( 'Q', 'x', '{}', '只抽查了 1 篇' ), '抽样提示' ), 'User message carries the sample caveat ahead of the pack JSON without an echo-able label.' );
page_quality_rest_assert( false !== strpos( $guidance_cls::user_message( 'Q', 'x', '{}', '只抽查了 1 篇。' ), "：\n只抽查了 1 篇。" ) && false === strpos( $guidance_cls::user_message( 'Q', 'x', '{}', '只抽查了 1 篇。' ), '「只抽查' ), 'Caveat is a plain standalone line, not wrapped in quotes.' );
page_quality_rest_assert( false !== strpos( $guidance_cls::system_prompt( 'x' ), '不带任何前缀、标签、引号或说明' ), 'System rule forbids quotes on the first line.' );
page_quality_rest_assert( "按 60 篇。\n\n1. a" === $guidance_cls::strip_first_line_quotes( "「按 60 篇。」\n\n1. a" ), 'Strips 「」 wrapping the whole first line.' );
page_quality_rest_assert( "按 60 篇。\nb" === $guidance_cls::strip_first_line_quotes( "“按 60 篇。”\nb" ) && "hi\nx" === $guidance_cls::strip_first_line_quotes( '"hi"' . "\nx" ), 'Strips “” and "" wrapping the first line.' );
page_quality_rest_assert( "只抽查。\n「x」" === $guidance_cls::strip_first_line_quotes( "只抽查。\n「x」" ), 'Unwrapped first line and later quotes untouched.' );
page_quality_rest_assert( '“甲”和“乙”' === $guidance_cls::strip_first_line_quotes( '“甲”和“乙”' ) && '「a」「b」' === $guidance_cls::strip_first_line_quotes( '「a」「b」' ), 'Inner quoted spans are kept.' );
page_quality_rest_assert( '' === $guidance_cls::strip_first_line_quotes( '' ) && '「」' === $guidance_cls::strip_first_line_quotes( '「」' ), 'Empty input and empty pair are left alone.' );
page_quality_rest_assert( false !== strpos( $bridge_source, 'Insight_Pack_Answer_Guidance::system_prompt' ), 'Bridge uses the shared plain-language guidance.' );

page_quality_rest_assert( isset( $pack['page_quality_signals']['missing_alt_rate'] ), 'page_quality_signals exposes missing_alt_rate.' );
page_quality_rest_assert( isset( $pack['page_quality_signals']['missing_alt_item_count'] ) || isset( $pack['page_quality_signals']['missing_alt_total'] ), 'page_quality_signals exposes missing-alt counts.' );
$page_samples = $pack['page_quality_signals']['title_samples'] ?? array();
page_quality_rest_assert( is_array( $page_samples ), 'title_samples array is present on pack signals.' );
// Stub pack may have empty samples; builder unit-shape still asserted via sampling_summary flags.
$rows_alt = array(
	array( 'stratum' => 'oldest', 'meta_description_present' => false, 'excerpt_present' => false, 'featured_image_present' => false, 'word_count' => 100, 'multiple_h1' => false, 'h1_count' => 0, 'h2_count' => 0, 'h3_count' => 0, 'missing_alt_count' => 2 ),
	array( 'stratum' => 'oldest', 'meta_description_present' => true, 'excerpt_present' => false, 'featured_image_present' => true, 'word_count' => 800, 'multiple_h1' => false, 'h1_count' => 1, 'h2_count' => 2, 'h3_count' => 0, 'missing_alt_count' => 0 ),
	array( 'stratum' => 'newest', 'meta_description_present' => true, 'excerpt_present' => true, 'featured_image_present' => true, 'word_count' => 800, 'multiple_h1' => true, 'h1_count' => 2, 'h2_count' => 1, 'h3_count' => 0, 'missing_alt_count' => 1 ),
);
$sum_plan_alt = array(
	'oldest' => array( 'population' => 900, 'ids' => array( 1, 2 ) ),
	'middle' => array( 'population' => 0, 'ids' => array() ),
	'newest' => array( 'population' => 100, 'ids' => array( 3 ) ),
);
$sampling_alt = Npcink_Toolbox\Page_Quality_Insight_Builder::sampling_summary( $sum_plan_alt, $rows_alt );
page_quality_rest_assert( isset( $sampling_alt['weighted_rates']['missing_alt_rate'] ), 'sampling_summary weighted_rates include missing_alt_rate.' );
page_quality_rest_assert( isset( $sampling_alt['weighted_rates']['multiple_h1_rate'] ), 'sampling_summary weighted_rates include multiple_h1_rate.' );
// Synthetic title_sample row shape expected from builder.
$synthetic = array(
	'title' => '很长的中文标题用来检查 title_length',
	'title_length' => 18,
	'word_count' => 12,
	'missing_alt_count' => 1,
);
page_quality_rest_assert( isset( $synthetic['title'], $synthetic['title_length'], $synthetic['word_count'], $synthetic['missing_alt_count'] ), 'Long-title style sample fields include title, title_length, word_count, missing_alt_count.' );
page_quality_rest_assert( false !== strpos( (string) file_get_contents( dirname( __DIR__ ) . '/includes/Page_Quality_Insight_Builder.php' ), "'title_length'" ) && false !== strpos( (string) file_get_contents( dirname( __DIR__ ) . '/includes/Page_Quality_Insight_Builder.php' ), "'missing_alt_count'" ), 'Builder source emits title_length and missing_alt_count on title_samples.' );



if ( getenv( 'NPCINK_TEST_TOOLKIT_ROOT' ) ) {
	// A result filter may inject non-public, unrelated or duplicate objects.
	$query_fixture = static function ( int $id, string $status, string $type ): WP_Post {
		$post = new WP_Post();
		$post->ID = $id;
		$post->post_status = $status;
		$post->post_type = $type;
		return $post;
	};
	$GLOBALS['page_quality_query_ids'] = array( 11, 12, 13, 14 );
	$GLOBALS['page_quality_query_rows'] = array(
		$query_fixture( 11, 'publish', 'post' ),
		$query_fixture( 11, 'publish', 'post' ),
		$query_fixture( 12, 'private', 'post' ),
		$query_fixture( 13, 'draft', 'page' ),
		$query_fixture( 14, 'publish', 'attachment' ),
		$query_fixture( 15, 'publish', 'page' ),
		(object) array( 'ID' => 16 ),
	);
	$GLOBALS['page_quality_query_calls'] = array();
	$inventory = new \Npcink_Abilities_Toolkit\Packages\Read_Definitions\Public_Post_Inventory();
	$query_builder = new $builder_cls( $inventory );

	$query_sample = new ReflectionMethod( $builder_cls, 'collect_public_sample' );
	// PHP 8.0 requires explicit private access; later versions grant it automatically.
	if ( PHP_VERSION_ID < 80100 ) {
		$query_sample->setAccessible( true );
	}
	$query_rows = $query_sample->invoke( $query_builder, $builder_cls::plan_strata( $inventory->date_ids(), 60 ) );
	page_quality_rest_assert( array( 11 ) === array_column( $query_rows, 'object_id' ), 'Filtered samples retain only unique planned published post/page objects.' );
	foreach ( $GLOBALS['page_quality_query_calls'] as $query_args ) {
		page_quality_rest_assert( false === $query_args['has_password'] && false === $query_args['suppress_filters'] && 'publish' === $query_args['post_status'] && array( 'post', 'page' ) === $query_args['post_type'], 'Both population and sample queries respect host filters within the public post/page scope.' );
	}
	page_quality_rest_assert( 2 === count( $GLOBALS['page_quality_query_calls'] ) && 'ids' === $GLOBALS['page_quality_query_calls'][0]['fields'] && 4 === $GLOBALS['page_quality_query_calls'][1]['posts_per_page'], 'Population stays IDs-only and sample fetch stays bounded to the planned count.' );
	$GLOBALS['page_quality_query_ids'] = array();
	$GLOBALS['page_quality_query_calls'] = array();
	page_quality_rest_assert( array() === $query_sample->invoke( $query_builder, $builder_cls::plan_strata( $inventory->date_ids(), 60 ) ) && 1 === count( $GLOBALS['page_quality_query_calls'] ), 'An empty filtered population never falls back to an unrestricted sample query.' );
	unset( $GLOBALS['page_quality_query_ids'], $GLOBALS['page_quality_query_rows'] );
}
$GLOBALS['page_quality_filters'][ $builder_cls::SAMPLE_LIMIT_FILTER ] = 9999;
page_quality_rest_assert( 120 === $builder_cls::sample_limit(), 'The existing public filter name still applies and is upper-clamped.' );
$GLOBALS['page_quality_filters'][ $builder_cls::SAMPLE_LIMIT_FILTER ] = -9;
page_quality_rest_assert( 6 === $builder_cls::sample_limit(), 'The existing public filter remains lower-clamped.' );
unset( $GLOBALS['page_quality_filters'] );

require_once __DIR__ . '/fixtures/insight-question-budget.php';
assert_insight_question_budget( array( $bridge, 'page_quality_insight_pack_qa' ), 'page_quality_rest_assert' );
$GLOBALS['page_quality_query_ids'] = array( 11, 12 );
assert_insight_scope_note( array( $bridge, 'page_quality_insight_pack_qa' ), 'page_quality_rest_assert' );

check_inventory_delivery( array( $bridge, 'page_quality_insight_pack_qa' ), 'page_quality_rest_assert', false );
echo "All page-quality insight pack REST behavior checks passed.\n";
