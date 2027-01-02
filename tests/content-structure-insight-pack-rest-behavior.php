<?php
/**
 * Behavior checks for content_structure_insight_pack REST (pack 2).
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
		return $GLOBALS['content_structure_rest_options'][ $name ] ?? $default;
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
		return $GLOBALS['content_structure_filters'][ $tag ] ?? $value;
	}
}
if ( ! function_exists( 'get_posts' ) ) {
	function get_posts( array $args = array() ): array {
		$GLOBALS['content_structure_query_calls'][] = $args;
		if ( 'ids' === ( $args['fields'] ?? '' ) ) {
			return $GLOBALS['content_structure_query_ids'] ?? array( 11 );
		}
		if ( isset( $GLOBALS['content_structure_query_rows'] ) ) {
			foreach ( $GLOBALS['content_structure_query_rows'] as $row ) {
				if ( $row instanceof WP_Post ) { $GLOBALS['inventory_posts'][ $row->ID ] = $row; }
			}
			return $GLOBALS['content_structure_query_rows'];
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
		return $GLOBALS['coverage_images'][ $post_id ] ?? 0;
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

$GLOBALS['content_structure_rest_options'] = array();

function content_structure_rest_assert( bool $condition, string $message ): void {
	if ( ! $condition ) {
		fwrite( STDERR, "FAIL: {$message}\n" );
		exit( 1 );
	}
	echo "PASS: {$message}\n";
}

require_once dirname( __DIR__ ) . '/includes/Plugin.php';
require_once dirname( __DIR__ ) . '/includes/Settings.php';
require_once dirname( __DIR__ ) . '/includes/Content_Structure_Insight_Builder.php';
require_once dirname( __DIR__ ) . '/includes/Insight_Pack_Answer_Guidance.php';
require_once dirname( __DIR__ ) . '/includes/Rest_Content_Structure_Insight_Bridges.php';

$bridge_source = (string) file_get_contents( dirname( __DIR__ ) . '/includes/Rest_Content_Structure_Insight_Bridges.php' );
content_structure_rest_assert( false === strpos( $bridge_source, 'run_site_ops_cloud_analysis' ), 'Bridge never calls run_site_ops_cloud_analysis.' );
content_structure_rest_assert( false === strpos( $bridge_source, 'cloud_inspection' ), 'Bridge does not bypass cloud_inspection pause.' );
content_structure_rest_assert( false !== strpos( $bridge_source, 'execute_runtime' ), 'QA path uses execute_runtime.' );
content_structure_rest_assert( false !== strpos( $bridge_source, 'hosted_ai_content_support.v1' ), 'QA path uses hosted_ai_content_support.v1.' );
content_structure_rest_assert( false === strpos( $bridge_source, 'summary_prompt_mode' ), 'QA omits summary_prompt_mode.' );
content_structure_rest_assert( false === strpos( $bridge_source, 'http_timeout_seconds' ), 'QA omits http_timeout_seconds.' );
content_structure_rest_assert( false === strpos( $bridge_source, 'connect_timeout_seconds' ), 'QA omits connect_timeout_seconds.' );

$builder_source = (string) file_get_contents( dirname( __DIR__ ) . '/includes/Content_Structure_Insight_Builder.php' );
content_structure_rest_assert( false !== strpos( $builder_source, 'word_count' ), 'Builder derives word_count locally (body never shipped).' );
content_structure_rest_assert( false !== strpos( $builder_source, "'post_body_returned'            => false" ), 'Pack safety marks post_body_returned false.' );

$missing = Npcink_Toolbox\Insight_Pack_Read::open( null );
content_structure_rest_assert( is_wp_error( $missing ) && 'npcink_toolbox_review_reader_unavailable' === $missing->get_error_code(), 'No local fallback without Toolkit.' );
require_once __DIR__ . '/fixtures/insight-inventory.php';
$settings = new Npcink_Toolbox\Settings();
$bridge   = new Npcink_Toolbox\Rest_Content_Structure_Insight_Bridges( $settings );
$pack     = $bridge->assemble_pack();

content_structure_rest_assert( is_array( $pack ), 'assemble_pack returns an array.' );
content_structure_rest_assert( Npcink_Toolbox\Content_Structure_Insight_Builder::CONTRACT_VERSION === ( $pack['contract_version'] ?? null ), 'Pack contract_version is content_structure_insight_pack.v1.' );
content_structure_rest_assert( 'content_structure_insight_pack' === ( $pack['artifact_type'] ?? null ), 'Pack artifact_type is content_structure_insight_pack.' );
content_structure_rest_assert( false === (bool) ( $pack['direct_wordpress_write'] ?? true ), 'Pack declares no direct WordPress write.' );
content_structure_rest_assert( 'suggestion_only' === ( $pack['write_posture'] ?? null ), 'Pack write_posture is suggestion_only.' );
content_structure_rest_assert( empty( $pack['safety']['post_body_returned'] ), 'Pack omits post body.' );
content_structure_rest_assert( empty( $pack['safety']['comment_text_returned'] ), 'Pack omits comment text.' );
content_structure_rest_assert( empty( $pack['safety']['non_public_titles_returned'] ), 'Pack omits non-public titles.' );
content_structure_rest_assert( isset( $pack['summary'], $pack['post_counts'], $pack['taxonomies'], $pack['structure_signals'], $pack['top_findings'] ), 'Pack includes summary, post_counts, taxonomies, structure_signals, top_findings.' );
content_structure_rest_assert( isset( $pack['post_counts']['post']['publish'] ), 'post_counts include published posts.' );
content_structure_rest_assert( ! isset( $pack['posts'] ), 'Pack does not ship a full posts array with bodies.' );

// Ensure sample titles exist but no raw body key on sample items.
$samples = $pack['structure_signals']['title_samples'] ?? array();
content_structure_rest_assert( is_array( $samples ), 'title_samples is an array.' );
foreach ( $samples as $sample ) {
	content_structure_rest_assert( is_array( $sample ) && ! array_key_exists( 'content', $sample ) && ! array_key_exists( 'post_content', $sample ), 'title_samples never include post body fields.' );
}

$response = $bridge->content_structure_insight_pack( new WP_REST_Request( '/npcink-toolbox/v1/content-structure/insight-pack', 'GET' ) );
content_structure_rest_assert( $response instanceof WP_REST_Response, 'REST GET returns WP_REST_Response.' );
$data = $response->get_data();
content_structure_rest_assert( is_array( $data ) && Npcink_Toolbox\Content_Structure_Insight_Builder::CONTRACT_VERSION === ( $data['contract_version'] ?? null ), 'REST body carries contract version.' );

$empty_q = new WP_REST_Request( '/npcink-toolbox/v1/content-structure/insight-pack-qa', 'POST' );
$empty_q->set_param( 'question', '' );
$empty_res = $bridge->content_structure_insight_pack_qa( $empty_q );
content_structure_rest_assert( is_wp_error( $empty_res ), 'QA rejects empty question.' );
content_structure_rest_assert( 'npcink_toolbox_content_structure_qa_question_required' === $empty_res->get_error_code(), 'Empty question uses required error code.' );

$controller_source = (string) file_get_contents( dirname( __DIR__ ) . '/includes/Rest_Controller.php' );
content_structure_rest_assert( false !== strpos( $controller_source, "\$this->get( '/content-structure/insight-pack', 'content_structure_insight_pack' )" ), 'Rest_Controller registers GET /content-structure/insight-pack.' );
content_structure_rest_assert( false !== strpos( $controller_source, "\$this->post( '/content-structure/insight-pack-qa', 'content_structure_insight_pack_qa' )" ), 'Rest_Controller registers POST QA.' );
content_structure_rest_assert( false !== strpos( $controller_source, "'/content-structure/insight-pack'          => 'cap.toolbox.admin'" ), 'GET scoped to cap.toolbox.admin.' );
content_structure_rest_assert( false !== strpos( $controller_source, "'/content-structure/insight-pack-qa'       => 'cap.toolbox.admin'" ), 'QA scoped to cap.toolbox.admin.' );

$admin_source = (string) file_get_contents( dirname( __DIR__ ) . '/includes/Admin_Page.php' );
$js_source    = (string) file_get_contents( dirname( __DIR__ ) . '/assets/admin.js' );
content_structure_rest_assert( false === strpos( $admin_source, 'data-toolbox-content-structure-qa' ) && false === strpos( $admin_source, 'render_smart_ask_link' ) && false === strpos( $admin_source, 'data-toolbox-smart-ask-pack' ) && false !== strpos( $admin_source, 'data-toolbox-smart-ask-question' ), 'Site Profile omits duplicate Ask UI while the shared natural-language question remains available.' );
content_structure_rest_assert( false !== strpos( $controller_source, '$this->content_structure_bridges->content_structure_insight_pack_qa( $delegate, fn() => $this->permission( $request ) )' ) && false === strpos( $admin_source, 'data-toolbox-smart-ask-pack' ), 'Unified Ask retains the existing content_structure_insight_pack_qa path without an operator-facing package selector.' );
content_structure_rest_assert( false !== strpos( $js_source, 'initSmartAsk' ) && false !== strpos( $js_source, "const endpoint = 'smart-ask'" ), 'admin.js submits a free-form question to the bounded single-entry endpoint.' );
content_structure_rest_assert( false !== strpos( $js_source, 'is-ask-busy' ) && false !== strpos( $bridge_source, 'busy_slot' ), 'Ask UI / bridge share busy-slot handling.' );

$boundary = (string) file_get_contents( dirname( __DIR__ ) . '/docs/deidentified-assistant-boundary-v1.md' );
content_structure_rest_assert( false !== strpos( $boundary, 'content_structure_insight_pack.v1' ), 'Boundary doc names second pack contract.' );


// Plain-language answer guidance (shared by both packs).
$guidance_cls = 'Npcink_Toolbox\\Insight_Pack_Answer_Guidance';
$sys_prompt   = $guidance_cls::system_prompt( $guidance_cls::PACK_CONTENT_STRUCTURE );
content_structure_rest_assert( false !== strpos( $sys_prompt, '不懂技术' ) && false !== strpos( $sys_prompt, '日常口语' ), 'Ask prompt targets a non-technical Chinese site owner.' );
content_structure_rest_assert( false !== strpos( $sys_prompt, '不要出现 JSON 字段名' ) && false !== strpos( $sys_prompt, '搜索结果里的简介' ) && false !== strpos( $sys_prompt, '内容太短的文章' ), 'Ask prompt bans raw field names and maps jargon to everyday words.' );
content_structure_rest_assert( str_contains( $sys_prompt, '用用户的语言' ) && str_contains( $sys_prompt, '复杂问题按需展开' ) && ! str_contains( $sys_prompt, '最多 3 件' ), 'Answers adapt to language and complexity.' );
content_structure_rest_assert( false !== strpos( $sys_prompt, '不含流量' ) && false !== strpos( $sys_prompt, '高流量页面' ) && false !== strpos( $sys_prompt, '不得推定' ), 'Ask prompt forbids citing metrics absent from the pack (traffic).' );
content_structure_rest_assert( str_contains( $sys_prompt, '证据不足时说明缺口' ) && str_contains( $sys_prompt, '事实、假设和验证方法' ), 'Separate hypotheses from site facts and acknowledge gaps.' );
content_structure_rest_assert( false !== strpos( $sys_prompt, '只给建议' ), 'Ask prompt keeps suggestion-only posture.' );

// Stratified sampling (publish-date thirds, systematic picks).
$builder_cls = '\\Npcink_Toolbox\\Content_Structure_Insight_Builder';
$plan        = $builder_cls::plan_strata( range( 1, 2000 ), 60 );
content_structure_rest_assert( array( 'oldest', 'middle', 'newest' ) === array_keys( $plan ), 'Strata are oldest/middle/newest thirds.' );
content_structure_rest_assert( 666 === $plan['oldest']['population'] && 667 === $plan['middle']['population'] && 667 === $plan['newest']['population'], 'Population split into near-equal thirds (remainder to newer strata).' );
content_structure_rest_assert( 20 === count( $plan['oldest']['ids'] ) && 20 === count( $plan['middle']['ids'] ) && 20 === count( $plan['newest']['ids'] ), 'Sample budget split evenly across strata.' );
content_structure_rest_assert( min( $plan['newest']['ids'] ) > 1333 && max( $plan['oldest']['ids'] ) <= 666, 'Each stratum samples only from its own date range.' );
content_structure_rest_assert( count( array_unique( array_merge( $plan['oldest']['ids'], $plan['middle']['ids'], $plan['newest']['ids'] ) ) ) === 60, 'No duplicate picks across strata.' );
$small = $builder_cls::plan_strata( range( 1, 5 ), 60 );
content_structure_rest_assert( 5 === count( $small['oldest']['ids'] ) + count( $small['middle']['ids'] ) + count( $small['newest']['ids'] ), 'Small sites are fully sampled, never over-picked.' );
$empty = $builder_cls::plan_strata( array(), 60 );
content_structure_rest_assert( 0 === $empty['newest']['population'] && array() === $empty['newest']['ids'], 'Empty site yields empty strata.' );
content_structure_rest_assert( 60 === $builder_cls::sample_limit(), 'Default sample limit is 60.' );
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
content_structure_rest_assert( 1000 === $sampling['total_published'] && 3 === $sampling['total_sampled'] && 3 === $sampling['strata_count'], 'Sampling exposes total sampled vs total published.' );
content_structure_rest_assert( 2 === $sampling['strata'][0]['sample_count'] && 900 === $sampling['strata'][0]['population_count'] && 0.5 === $sampling['strata'][0]['sample_rates']['missing_meta_description_rate'], 'Per-stratum sample vs population counts and sample rates.' );
content_structure_rest_assert( 0.45 === $sampling['weighted_rates']['missing_meta_description_rate'], 'Overall rate is population-weighted across strata.' );
content_structure_rest_assert( false !== strpos( (string) $sampling['rate_basis'], 'weighted' ) && 'publish_date_thirds_systematic' === $sampling['method'], 'Rate basis is labeled.' );
$sampling_json = (string) json_encode( $sampling );
content_structure_rest_assert( false === strpos( $sampling_json, 'post_content' ) && false === strpos( $sampling_json, '"ids"' ), 'Sampling metadata carries no bodies or raw ID lists.' );
content_structure_rest_assert( 'WordPress 统计：已发布 1965 篇文章、33 个页面。本次从抽样范围的 1000 条内容中按发布时间分 2 批抽查 3 条；抽样指标仅供参考。' === $guidance_cls::stratified_sample_note( 1965, 33, $sampling ), 'Separates published types, sampled population and nonempty batches.' );
content_structure_rest_assert( 'WordPress 统计：已发布 20 篇文章、0 个页面。本次从抽样范围的 10 条内容中抽查 1 条；抽样指标仅供参考。' === $guidance_cls::stratified_sample_note( 20, 0, array( 'total_published' => 10, 'total_sampled' => 1 ) ), 'A small single-batch sample is not described as stratified or site-wide.' );
content_structure_rest_assert( is_array( $pack['sampling'] ?? null ) && isset( $pack['sampling']['strata'] ), 'Pack exposes sampling metadata.' );
content_structure_rest_assert( 0 === strpos( $guidance_cls::user_message( 'Q', 'x', '{}', '只抽查了 1 篇' ), '站长的问题：Q' ) && false !== strpos( $guidance_cls::user_message( 'Q', 'x', '{}', '只抽查了 1 篇' ), '第一行要写的话' ) && false === strpos( $guidance_cls::user_message( 'Q', 'x', '{}', '只抽查了 1 篇' ), '抽样提示' ), 'User message carries the sample caveat ahead of the pack JSON without an echo-able label.' );
content_structure_rest_assert( false !== strpos( $guidance_cls::user_message( 'Q', 'x', '{}', '只抽查了 1 篇。' ), "：\n只抽查了 1 篇。" ) && false === strpos( $guidance_cls::user_message( 'Q', 'x', '{}', '只抽查了 1 篇。' ), '「只抽查' ), 'Caveat is a plain standalone line, not wrapped in quotes.' );
content_structure_rest_assert( false !== strpos( $guidance_cls::system_prompt( 'x' ), '不带任何前缀、标签、引号或说明' ), 'System rule forbids quotes on the first line.' );
content_structure_rest_assert( "按 60 篇。\n\n1. a" === $guidance_cls::strip_first_line_quotes( "「按 60 篇。」\n\n1. a" ), 'Strips 「」 wrapping the whole first line.' );
content_structure_rest_assert( "按 60 篇。\nb" === $guidance_cls::strip_first_line_quotes( "“按 60 篇。”\nb" ) && "hi\nx" === $guidance_cls::strip_first_line_quotes( '"hi"' . "\nx" ), 'Strips “” and "" wrapping the first line.' );
content_structure_rest_assert( "只抽查。\n「x」" === $guidance_cls::strip_first_line_quotes( "只抽查。\n「x」" ), 'Unwrapped first line and later quotes untouched.' );
content_structure_rest_assert( '“甲”和“乙”' === $guidance_cls::strip_first_line_quotes( '“甲”和“乙”' ) && '「a」「b」' === $guidance_cls::strip_first_line_quotes( '「a」「b」' ), 'Inner quoted spans are kept.' );
content_structure_rest_assert( '' === $guidance_cls::strip_first_line_quotes( '' ) && '「」' === $guidance_cls::strip_first_line_quotes( '「」' ), 'Empty input and empty pair are left alone.' );
content_structure_rest_assert( false !== strpos( $bridge_source, 'Insight_Pack_Answer_Guidance::system_prompt' ), 'Bridge uses the shared plain-language guidance.' );

if ( getenv( 'NPCINK_TEST_TOOLKIT_ROOT' ) ) {
	// A result filter may inject non-public, unrelated or duplicate objects.
	$query_fixture = static function ( int $id, string $status, string $type ): WP_Post {
		$post = new WP_Post();
		$post->ID = $id;
		$post->post_status = $status;
		$post->post_type = $type;
		return $post;
	};
	$GLOBALS['content_structure_query_ids'] = array( 11, 12, 13, 14 );
	$GLOBALS['content_structure_query_rows'] = array(
		$query_fixture( 11, 'publish', 'post' ),
		$query_fixture( 11, 'publish', 'post' ),
		$query_fixture( 12, 'private', 'post' ),
		$query_fixture( 13, 'draft', 'page' ),
		$query_fixture( 14, 'publish', 'attachment' ),
		$query_fixture( 15, 'publish', 'page' ),
		(object) array( 'ID' => 16 ),
	);
	$GLOBALS['content_structure_query_calls'] = array();
	$inventory = new \Npcink_Abilities_Toolkit\Packages\Read_Definitions\Public_Post_Inventory();
	$query_builder = new $builder_cls( $inventory );

	$query_sample = new ReflectionMethod( $builder_cls, 'collect_public_sample' );
	// PHP 8.0 requires explicit private access; later versions grant it automatically.
	if ( PHP_VERSION_ID < 80100 ) {
		$query_sample->setAccessible( true );
	}
	$query_rows = $query_sample->invoke( $query_builder, $builder_cls::plan_strata( $inventory->date_ids(), 60 ) );
	content_structure_rest_assert( array( 11 ) === array_column( $query_rows, 'object_id' ), 'Filtered samples retain only unique planned published post/page objects.' );
	foreach ( $GLOBALS['content_structure_query_calls'] as $query_args ) {
		content_structure_rest_assert( false === $query_args['has_password'] && false === $query_args['suppress_filters'] && 'publish' === $query_args['post_status'] && array( 'post', 'page' ) === $query_args['post_type'], 'Both population and sample queries respect host filters within the public post/page scope.' );
	}
	content_structure_rest_assert( 2 === count( $GLOBALS['content_structure_query_calls'] ) && 'ids' === $GLOBALS['content_structure_query_calls'][0]['fields'] && 4 === $GLOBALS['content_structure_query_calls'][1]['posts_per_page'], 'Population stays IDs-only and sample fetch stays bounded to the planned count.' );
	$GLOBALS['content_structure_query_ids'] = array();
	$GLOBALS['content_structure_query_calls'] = array();
	content_structure_rest_assert( array() === $query_sample->invoke( $query_builder, $builder_cls::plan_strata( $inventory->date_ids(), 60 ) ) && 1 === count( $GLOBALS['content_structure_query_calls'] ), 'An empty filtered population never falls back to an unrestricted sample query.' );
	unset( $GLOBALS['content_structure_query_ids'], $GLOBALS['content_structure_query_rows'] );
}
$GLOBALS['content_structure_filters'][ $builder_cls::SAMPLE_LIMIT_FILTER ] = 9999;
content_structure_rest_assert( 120 === $builder_cls::sample_limit(), 'The existing public filter name still applies and is upper-clamped.' );
$GLOBALS['content_structure_filters'][ $builder_cls::SAMPLE_LIMIT_FILTER ] = -9;
content_structure_rest_assert( 6 === $builder_cls::sample_limit(), 'The existing public filter remains lower-clamped.' );
unset( $GLOBALS['content_structure_filters'] );

require_once __DIR__ . '/fixtures/insight-question-budget.php';
assert_insight_question_budget( array( $bridge, 'content_structure_insight_pack_qa' ), 'content_structure_rest_assert' );
$GLOBALS['content_structure_query_ids'] = array( 11, 12 );
assert_insight_scope_note( array( $bridge, 'content_structure_insight_pack_qa' ), 'content_structure_rest_assert' );

check_inventory_delivery( array( $bridge, 'content_structure_insight_pack_qa' ), 'content_structure_rest_assert', false );
// Same six public objects, opposing trends. Only the legacy pack may contain findings.
$allow = static fn() => true;
$GLOBALS['content_structure_query_ids'] = range( 11, 16 );
$GLOBALS['content_structure_query_rows'] = array();
foreach ( $GLOBALS['content_structure_query_ids'] as $id ) {
	$post = new WP_Post();
	$post->ID = $id;
	$post->post_title = $post->post_content = 'NOT_FOR_EXPORT';
	$post->post_excerpt = $id < 14 ? '' : 'NOT_FOR_EXPORT';
	$GLOBALS['content_structure_query_rows'][] = $post;
	$GLOBALS['coverage_images'][ $id ] = $id < 14 ? 99 : 0;
}
$legacy = $bridge->assemble_pack();
$GLOBALS['content_structure_query_calls'] = array();
$GLOBALS['wpdb']->checks = 0;
Npcink_Cloud_Runtime_Client_Factory::$requests = array();
$facts = $builder_cls::field_coverage( $allow );
content_structure_rest_assert( 2 === count( $GLOBALS['content_structure_query_calls'] ) && ( ! getenv( 'NPCINK_TEST_TOOLKIT_ROOT' ) || 1 === $GLOBALS['wpdb']->checks ), 'One population query, one bounded sample query, one paired inventory verification.' );
$expected = array();
foreach ( array( 'oldest' => 1.0, 'middle' => 0.5, 'newest' => 0.0 ) as $key => $rate ) {
	$expected[ $key ] = array(
		'population_count' => 2,
		'sample_count' => 2,
		'sample_rates' => array( 'missing_excerpt_rate' => $rate, 'missing_featured_image_rate' => 1.0 - $rate ),
	);
}
content_structure_rest_assert( array( 'scope' => 'filtered_public_posts_and_pages', 'method' => 'publish_date_thirds_systematic', 'strata' => $expected ) === $facts, 'Only denominators and measured rates, no text, titles, IDs, scores or recommendations.' );
foreach ( $legacy['sampling']['strata'] as $row ) {
	$rates = $facts['strata'][ $row['id'] ]['sample_rates'];
	content_structure_rest_assert( $rates === array_intersect_key( $row['sample_rates'], $rates ), 'Legacy and fact-only rates agree for ' . $row['id'] );
}
$checks = 0;
$revoked = $builder_cls::field_coverage( static function () use ( &$checks ) { return 1 === ++$checks; } );
content_structure_rest_assert( is_wp_error( $revoked ) && 2 === $checks, 'Revocation withholds aggregates.' );
$GLOBALS['coverage_images'][11] = false;
content_structure_rest_assert( is_wp_error( $builder_cls::field_coverage( $allow ) ), 'Unavailable thumbnail is not a measured absence.' );
$GLOBALS['coverage_images'][11] = 99;
$GLOBALS['content_structure_query_rows'] = array_slice( $GLOBALS['content_structure_query_rows'], 2 );
$partial = $builder_cls::field_coverage( $allow );
content_structure_rest_assert( array( 'population_count' => 2, 'sample_count' => 0, 'sample_rates' => null ) === $partial['strata']['oldest'] && 0.0 === $partial['strata']['newest']['sample_rates']['missing_excerpt_rate'], 'An unobserved group is not confused with a measured zero.' );
if ( getenv( 'NPCINK_TEST_TOOLKIT_ROOT' ) ) {
	$GLOBALS['wpdb']->last_error = 'failed';
	content_structure_rest_assert( is_wp_error( $builder_cls::field_coverage( $allow ) ), 'Failed inventory is not an empty sample.' );
	$GLOBALS['wpdb']->last_error = '';
}
$GLOBALS['content_structure_query_ids'] = array();
$GLOBALS['content_structure_query_calls'] = array();
$empty = $builder_cls::field_coverage( $allow );
content_structure_rest_assert( array( null, null, null ) === array_column( $empty['strata'], 'sample_rates' ) && 1 === count( $GLOBALS['content_structure_query_calls'] ), 'No sample means unknown rates and no unbounded fallback.' );
content_structure_rest_assert( ! Npcink_Cloud_Runtime_Client_Factory::$requests, 'Local facts never start a second answer.' );
echo "All content-structure insight pack REST behavior checks passed.\n";
