<?php
/** Bounded routing, permissions and no-data-before-selection contracts. */
namespace {
	define( 'ABSPATH', __DIR__ . '/' );
	define( 'KB_IN_BYTES', 1024 );
	define( 'MB_IN_BYTES', 1024 * KB_IN_BYTES );
	define( 'GB_IN_BYTES', 1024 * MB_IN_BYTES );
	class WP_Error {
		public function __construct( private string $code, private string $message = '', private array $data = array() ) {}
		public function get_error_code() { return $this->code; }
		public function get_error_message() { return $this->message; }
		public function get_error_data() { return $this->data; }
		public function add_data( $data ) { $this->data = $data; }
	}
	class WP_REST_Response {
		public array $headers = array();
		public function __construct( private array $data ) {}
		public function get_data() { return $this->data; }
		public function header( $key, $value ) { $this->headers[$key] = $value; }
	}
	class WP_REST_Request {
		public $input;
		public array $query = array();
		public function __construct( private string $method = 'POST' ) {}
		public function get_json_params() { return $this->input; }
		public function get_param( $key ) { return $this->input[ $key ] ?? $this->query[ $key ] ?? null; }
		public function get_route() { return '/npcink-toolbox/v1/smart-ask'; }
		public function get_method() { return $this->method; }
		public function get_file_params() { return array(); }
		public function get_query_params() { return $this->query; }
		public function get_header( $key ) { return 'X-WP-Nonce' === $key ? 'test' : ( $GLOBALS['origin'] ?? '' ); }
		public function set_header( ...$args ) {}
		public function set_body( $body ) { $this->input = json_decode( $body, true ); }
	}
	class WP_Post {
		public string $post_modified_gmt = '';
		public function __construct( public int $ID, public string $post_title, public string $post_content, public string $post_status = 'publish', public string $post_password = '', public string $post_type = 'post', public string $post_date = '2026-11-25 12:00:00' ) {}
	}
	class WP_Ability {
		public function __construct( public string $name, public $callback, public bool $readonly = true ) {}
		public function get_meta_item( $key, $default ) { return 'annotations' === $key ? array( 'readonly' => $this->readonly ) : $default; }
		public function execute( $args ) { $GLOBALS['ability_calls'][] = array( $this->name, $args ); return ( $this->callback )( $args ); }
	}
	function __( $text, $domain = '' ) { return $text; }
	function current_user_can( $cap, $id = 0 ) { return $GLOBALS['admin'] && ( 'manage_options' === $cap || ( 'moderate_comments' === $cap && ! empty( $GLOBALS['fixture_moderate'] ) ) || ( 'read_post' === $cap && $GLOBALS['can_read_article'] ) || ( ! empty( $GLOBALS['read_abilities'] ) && ( 'edit_posts' === $cap || ( 'edit_post' === $cap && ! empty( $GLOBALS['posts'][ $id ] ) ) ) ) || ( $GLOBALS['allow_images'] && ( 'upload_files' === $cap || ( 'edit_post' === $cap && 42 === $id ) ) ) ); }
	function current_datetime() { return new DateTimeImmutable( '2026-12-04 12:00:00', new DateTimeZone( 'Asia/Shanghai' ) ); }
	function get_post( $id ) { $GLOBALS['post_reads'][] = $id; return $GLOBALS['posts'][ $id ] ?? null; }
	function is_post_publicly_viewable( $post ) { return 'publish' === $post->post_status; }
	function wp_strip_all_tags( $text ) { return strip_tags( $text ); }
	function wp_attachment_is_image( $id ) { return 42 === $id || isset( $GLOBALS['batch_files'][ $id ] ); }
	function get_post_status( $id ) { return 42 === $id ? 'inherit' : false; }
	function wp_timezone_string() { return 'Asia/Shanghai'; }
	function is_wp_error( $value ) { return $value instanceof WP_Error; }
	function sanitize_textarea_field( $value ) { return trim( preg_replace( '/%[a-f0-9]{2}/i', '', strip_tags( $value ) ) ); }
	function sanitize_text_field( $value ) { return trim( strip_tags( $value ) ); }
	function sanitize_key( $value ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( $value ) ); }
	function wp_json_encode( $value, $flags = 0 ) { return json_encode( $value, $flags ); }
	function wp_generate_uuid4() { return $GLOBALS['batch_uuid'] ?? 'uuid_' . ++$GLOBALS['uuid']; }
	function wp_max_upload_size() { ++$GLOBALS['limit_reads']; return $GLOBALS['upload_limit']; }
	function get_option( $key, $default = false ) { return $GLOBALS['agent_options'][ $key ] ?? $default; }
	function wp_get_environment_type() { return $GLOBALS['environment_type'] ?? 'production'; }
	function wp_parse_url( $url, $component = -1 ) { return parse_url( $url, $component ); }
	function wp_get_upload_dir() { return array( 'basedir' => $GLOBALS['batch_dir'] ?? '', 'baseurl' => $GLOBALS['uploads_baseurl'] ?? 'https://example.test/wp-content/uploads' ); }
	function determine_locale() { return 'en_US'; }
	function admin_url( $path ) { return 'https://example.test/wp-admin/' . $path; }
	function wp_create_nonce( $action ) { return str_starts_with( $action, 'ask-draft:' ) ? substr( hash( 'sha256', get_current_user_id() . $action ), 0, 10 ) : 'nonce:' . $action; }
	function wp_date( $format, $timestamp ) { return ( new DateTimeImmutable( '@' . $timestamp ) )->setTimezone( new DateTimeZone( '+05:45' ) )->format( $format ); }
	function number_format_i18n( $number, $decimals = 0 ) { return number_format( $number, $decimals ); }
	function size_format( $bytes, $decimals = 0 ) { return ( $bytes / MB_IN_BYTES ) . ' MB'; }
	function rest_ensure_response( $value ) { return $value instanceof WP_REST_Response || is_wp_error( $value ) ? $value : new WP_REST_Response( $value ); }
	function register_rest_route( $namespace, $route, $args ) { $GLOBALS['routes'][$route] = $args; }
	function apply_filters( $filter, $value, ...$args ) {
		if ( 'npcink_toolbox_rest_permission' === $filter && isset( $GLOBALS['fixture_grant'] ) ) return $GLOBALS['fixture_grant']( $value, ...$args );
		if ( 'npcink_managed_agent_step' === $filter ) {
			$GLOBALS['steps'][] = $args[0];
			$reply = array_shift( $GLOBALS['replies'] );
			return is_wp_error( $reply ) ? $reply : $reply + array( 'task_id' => $args[0]['task_id'] );
		}
		return $value;
	}
	function rest_validate_value_from_schema( $value, $schema, $name ) {
		if ( is_array( $schema ) && 'string' === ( $schema['type'] ?? null ) ) {
			return is_string( $value ) && ( ! isset( $schema['enum'] ) || in_array( $value, $schema['enum'], true ) );
		}
		return $schema === $name && is_array( $value );
	}
	function wp_get_ability( $name ) {
		if ( isset( $GLOBALS['read_abilities'][ $name ] ) ) {
			return $GLOBALS['read_abilities'][ $name ];
		}
		if ( 'npcink-abilities-toolkit/resolve-media-attachment-by-url' === $name ) {
			return $GLOBALS['image_resolver'] ?? null;
		}
		if ( 'npcink-abilities-toolkit/wp-ops-diagnostics-detail' === $name ) {
			return $GLOBALS['diagnostic_ability'];
		}
		if ( 'npcink-abilities-toolkit/get-environment-snapshot' === $name ) {
			return $GLOBALS['environment_ability'];
		}
		return new class {
			public function execute( $input ) { return dispatch_answer( 'site_content', $input ); }
		};
	}
	function dispatch_answer( $source, $input ) {
		$GLOBALS['dispatch'][] = array( $source, $input );
		if ( $GLOBALS['answer_error'] ) return $GLOBALS['answer_error'];
		$data = array( 'ok' => true, 'answer' => 'Existing verified answer', 'run_id' => 'run_answer' );
		if ( 'site_content' === $source ) $data['grounded_evidence'] = array( 'status' => 'available', 'sources' => array() );
		return $data;
	}
	class Npcink_Cloud_Runtime_Client_Factory {
		public static function configured() { return $GLOBALS['configured'] ? new class {
			public function execute_runtime( ...$args ) {
				$GLOBALS['calls'][] = $args;
				return $GLOBALS['runtime'] ? ( $GLOBALS['runtime'] )( ...$args ) : $GLOBALS['reply'];
			}
		} : null; }
	}
}
namespace Npcink_Abilities_Toolkit\Support {
	class Site_Settings {
		public static function catalog() { return array( 'posts_per_page' => array( 'Posts per page', '每页文章数', 'reading', array( 1, 100 ) ) ); }
		public static function can_review( $key, $section ) { return $GLOBALS['allow_settings']; }
		public static function current( $key ) { return '10'; }
		public static function describe( $key, $value ) { return array( 'label' => $value ); }
		public static function input_spec( $key, $definition ) { return array( 'kind' => 'number', 'min' => 1, 'max' => 100 ); }
		public static function parse_value( $raw, $mode, $key, $definition ) { return $raw; }
		public static function review( $input ) {
			if ( ! $GLOBALS['allow_settings'] || ! ctype_digit( $input['value'] ) || (int) $input['value'] > 100 ) return new \WP_Error( 'invalid' );
			return array( 'setting' => $input['setting'], 'before' => '10', 'after' => $input['value'], 'page' => 'options-reading.php' );
		}
	}
}
namespace Npcink\OpenClawAdapter\Admin {
	class Site_Timezone_Action {
		public const ACTION = 'npcink_adapter_change_site_timezone';
		public static function available() { return $GLOBALS['settings_available']; }
	}
	class Site_Setting_Action {
		public static function available() { return $GLOBALS['settings_available']; }
		public static function nonce_action( ...$values ) { return implode( ':', $values ); }
	}
}
namespace Npcink_Toolbox {
	class Plugin { public const REST_NAMESPACE = 'npcink-toolbox/v1'; }
	class Bridge {
		public function __construct( private string $source ) {}
		public function __call( $name, $args ) { return \rest_ensure_response( \dispatch_answer( $this->source, $args[0]->get_json_params() ) ); }
	}
	class Rest_Site_Ops_Insight_Bridges extends Bridge {}
	class Rest_Content_Structure_Insight_Bridges extends Bridge {}
	class Rest_Page_Quality_Insight_Bridges extends Bridge {}
	class Rest_Environment_Performance_Insight_Bridges extends Bridge {}
}
namespace {
	require dirname( __DIR__ ) . '/includes/Cloud_Error_Plain_Messages.php';
	require dirname( __DIR__ ) . '/includes/Rest_Controller_Support.php';
	require dirname( __DIR__ ) . '/includes/Site_Content_Answer.php';
	require dirname( __DIR__ ) . '/includes/Insight_Pack_Answer_Guidance.php';
	require dirname( __DIR__ ) . '/includes/Article_Credential_Rules.php';
	require dirname( __DIR__ ) . '/includes/Smart_Ask_Settings.php';
	require dirname( __DIR__ ) . '/includes/Smart_Ask_Diagnostics.php';
	require dirname( __DIR__ ) . '/includes/Smart_Ask_Read_Preview.php';
	require dirname( __DIR__ ) . '/includes/Smart_Ask_Media_Preview.php';
	require dirname( __DIR__ ) . '/includes/Smart_Ask_Media_Batch_Preview.php';
	require dirname( __DIR__ ) . '/includes/Publish_Preflight_Service.php';
	require dirname( __DIR__ ) . '/includes/Smart_Ask_Image_Pilot.php';
	require dirname( __DIR__ ) . '/includes/Smart_Ask_Evidence.php';
	require dirname( __DIR__ ) . '/includes/Smart_Ask.php';
	require dirname( __DIR__ ) . '/includes/Rest_Controller.php';
	use Npcink_Toolbox\Rest_Controller;
	use Npcink_Toolbox\Smart_Ask;
	function check( $ok, $message ) { if ( ! $ok ) { fwrite( STDERR, "FAIL: $message\n" ); exit(1); } }
	function reset_case( $action = 'route', $source = 'site_ops', $message = '' ) {
		$GLOBALS['admin'] = true; $GLOBALS['configured'] = true; $GLOBALS['calls'] = array(); $GLOBALS['dispatch'] = array(); $GLOBALS['answer_error'] = null;
		$GLOBALS['allow_images'] = true;
		$GLOBALS['limit_reads'] = 0; $GLOBALS['upload_limit'] = 8 * MB_IN_BYTES;
		$GLOBALS['environment_type'] = 'local'; $GLOBALS['runtime'] = null;
		$GLOBALS['can_read_article'] = true; $GLOBALS['post_reads'] = array(); $GLOBALS['posts'] = array();
		$GLOBALS['environment_ability'] = null;
		$GLOBALS['diagnostic_ability'] = null;
		$GLOBALS['reply'] = array( 'data' => array( 'status' => 'completed', 'run_id' => 'run_decision', 'result' => array( 'output_text' => json_encode( compact( 'action', 'source', 'message' ) ) ) ) );
	}
	$GLOBALS['uuid'] = 0;
	$reflect = new ReflectionClass( Rest_Controller::class );
	$controller = $reflect->newInstanceWithoutConstructor();
	foreach ( array( 'site_ops_insight_bridges' => new Npcink_Toolbox\Rest_Site_Ops_Insight_Bridges('site_ops'), 'content_structure_bridges' => new Npcink_Toolbox\Rest_Content_Structure_Insight_Bridges('content_structure'), 'page_quality_bridges' => new Npcink_Toolbox\Rest_Page_Quality_Insight_Bridges('page_quality'), 'environment_performance_bridges' => new Npcink_Toolbox\Rest_Environment_Performance_Insight_Bridges('environment_performance') ) as $key => $bridge ) {
		$property = $reflect->getProperty( $key ); $property->setAccessible( true ); $property->setValue( $controller, $bridge );
	}
	$request = new WP_REST_Request(); $request->input = array( 'question' => 'How can I improve this site?' );
	$controller->register_routes();
	$route = $GLOBALS['routes']['/smart-ask'];
	check( 'boolean' === $route['args']['local_only']['type'], 'Local-only is a boolean on the existing route.' );
	check( 'POST' === $route['methods'] && 'string' === $route['args']['question']['type'] && 'object' === $route['args']['setting_preview']['type'], 'One authenticated POST accepts a question or a setting preview.' );
	reset_case();
	$GLOBALS['settings_available'] = $GLOBALS['allow_settings'] = true;
	if ( '--toolkit' === ( $argv[1] ?? '' ) ) {
		require __DIR__ . '/smart-ask-toolkit.php';
		exit;
	}
	if ( '--agent' === ( $argv[1] ?? '' ) ) {
		require __DIR__ . '/smart-ask-managed-agent.php';
		exit;
	}
	$request->input = array( 'question' => '将时区改为 Europe/London' );
	$timezone = $controller->smart_ask( $request )->get_data();
	check( 'Asia/Shanghai' === $timezone['setting_review']['before'] && 'Europe/London' === $timezone['setting_review']['after'] && ! $timezone['proposal_created'] && ! $GLOBALS['calls'], 'Explicit time zone requests preview both values locally.' );
	$request->input = array( 'question' => '将时区改为上海' );
	$timezone = $controller->smart_ask( $request )->get_data();
	check( ! isset( $timezone['setting_review'] ) && str_ends_with( $timezone['setting_url'], '#timezone_string' ), 'An unchanged time zone only offers the settings link.' );
	$request->input = array( 'question' => '把这张图片转成 WebP', 'image_context_id' => 42 );
	$media = $controller->smart_ask( $request )->get_data();
	check( 'local_media_action' === $media['answer_basis'] && array( 'format' => 'webp', 'attachment_id' => 42, 'context_bound' => true ) === $media['media_review'] && ! $media['direct_wordpress_write'] && ! $GLOBALS['calls'], 'Selected image opens a local action without a proposal or Cloud call.' );
	$request->input['question'] = '将图片 #43 转成 WebP';
	check( is_wp_error( $controller->smart_ask( $request ) ) && ! $GLOBALS['calls'], 'Different typed and attached image IDs fail before dispatch.' );
	$GLOBALS['allow_images'] = false;
	check( is_wp_error( $controller->smart_ask( $request ) ) && ! $GLOBALS['calls'], 'Image context requires uploader and object permissions.' );
	$GLOBALS['allow_images'] = true;
	foreach ( array( '每页文章数改成15', '设置每页文章数', '哪些站点设置可以修改？' ) as $question ) {
		$request->input = array( 'question' => $question );
		$response = $controller->smart_ask( $request );
		$value = $response->get_data();
		check( 'local_settings' === $value['answer_basis'] && ! $value['direct_wordpress_write'] && ! $value['proposal_created'] && ! $GLOBALS['calls'] && ! $GLOBALS['dispatch'] && 'no-store' === $response->headers['Cache-Control'], 'Setting questions return local no-store previews or help without Cloud or writes.' );
	}
	$request->input = array( 'question' => '设置每页文章数' );
	check( 'number' === $controller->smart_ask( $request )->get_data()['setting_picker']['input']['kind'], 'Missing values use the input spec supplied by Toolkit.' );
	$request->input = array( 'setting_preview' => array( 'setting' => 'posts_per_page', 'value' => '15' ) );
	$review = $controller->smart_ask( $request )->get_data()['setting_review'];
	check( '10' === $review['before'] && '15' === $review['after'] && 'nonce:posts_per_page:10:15' === $review['nonce'], 'A picker preview binds the current and requested values in the Adapter nonce.' );
	foreach ( array( '10', '101' ) as $value ) {
		$request->input['setting_preview']['value'] = $value;
		check( ! isset( $controller->smart_ask( $request )->get_data()['setting_review'] ), 'Unchanged or invalid settings cannot get an apply action.' );
	}
	$request->input['setting_preview']['value'] = '15';
	$GLOBALS['allow_settings'] = false;
	check( ! isset( $controller->smart_ask( $request )->get_data()['setting_review'] ), 'Toolkit permission denial prevents an apply action.' );
	$GLOBALS['settings_available'] = false;
	check( ! isset( $controller->smart_ask( $request )->get_data()['setting_review'] ), 'Missing Adapter support disables setting previews.' );
	foreach ( array( null, array( 'setting' => 'posts_per_page' ), array( 'setting' => 'posts_per_page', 'value' => 15 ), array( 'setting' => 'posts_per_page', 'value' => '15', 'expected' => '10' ) ) as $preview ) {
		$request->input = array( 'setting_preview' => $preview );
		check( is_wp_error( $controller->smart_ask( $request ) ) && ! $GLOBALS['calls'], 'Malformed previews are rejected before any Cloud call.' );
	}
	$request->input = array( 'setting_preview' => array( 'setting' => 'posts_per_page', 'value' => '15' ), 'question' => 'Mixed request' );
	check( is_wp_error( $controller->smart_ask( $request ) ) && ! $GLOBALS['calls'], 'Question and setting previews cannot be mixed.' );
	$request->input = array( 'question' => 'Question' );
	reset_case(); $GLOBALS['admin'] = false;
	check( ! $controller->permission( $request ) && is_wp_error( $controller->smart_ask( $request ) ), 'Authors and unauthenticated callers are denied, including direct callbacks.' );
	check( ! $GLOBALS['calls'] && ! $GLOBALS['dispatch'], 'Denial precedes data assembly and Cloud.' );
	reset_case( 'guidance', '', 'See attachment 1, line 8.' );
	$request->input = array( 'question' => 'What happened?', 'attachment_context' => array( array( 'coverage' => 'selected', 'text' => '[line 8] Browser failed on https://example.test/wp-admin/options.php from 192.0.2.81 or 2001:db8::1.' ) ) );
	$attached = $controller->smart_ask( $request )->get_data();
	$payload = $GLOBALS['calls'][0][0];
	$sent = json_decode( $payload['input']['messages'][1]['content'], true )['attachment_context'][0];
	check( 'attachment_guidance' === $attached['answer_basis'] && ! $attached['direct_wordpress_write'] && ! $GLOBALS['dispatch'] && 'no_store' === $payload['storage_mode'], 'Attachment analysis uses the existing no-store runtime and never dispatches a site read or write.' );
	check( 'selected' === $sent['coverage'] && 1 === $sent['attachment'] && str_contains( $sent['text'], '[line 8]' ) && str_contains( $sent['text'], '[management URL redacted]' ) && 2 === substr_count( $sent['text'], '[IP redacted]' ) && ! str_contains( $sent['text'], 'db8' ), 'Attachment excerpts preserve citations and redact management URLs and IP addresses.' );
	reset_case();
	$request->input['attachment_context'][0]['text'] = 'password=FixtureValue00000';
	check( 'npcink_toolbox_ask_attachment_credential' === $controller->smart_ask( $request )->get_error_code() && ! $GLOBALS['calls'], 'A suspected credential blocks dispatch.' );
	$request->input['attachment_context'][0]['text'] = 'Attachment fixture.';
	check( is_wp_error( $controller->smart_ask( $request ) ) && 1 === count( $GLOBALS['calls'] ) && ! $GLOBALS['dispatch'], 'An attachment cannot select a live site source.' );
	reset_case( 'guidance', '', 'An excerpt was available.' );
	$request->input['attachment_context'][0] = array( 'coverage' => 'complete', 'text' => str_repeat( '测试内容', 3000 ) );
	$controller->smart_ask( $request );
	$payload = $GLOBALS['calls'][0][0];
	check( strlen( wp_json_encode( $payload ) ) <= 32768 && 'selected' === json_decode( $payload['input']['messages'][1]['content'], true )['attachment_context'][0]['coverage'], 'Large multilingual input fits the full transport and downgrades coverage.' );
	reset_case(); check( $controller->permission( $request ), 'Existing manage_options permission is retained.' );
	$probe = new class {
		public array $calls = array();
		public bool $allow = true;
		public bool $throws = false;
		public bool $available = true;
		public array $runtime = array( 'php_version' => '8.5.12' );
		public function check_permissions( $args ) { return $this->allow; }
		public function execute( $args ) {
			$this->calls[] = $args;
			if ( $this->throws ) {
				throw new RuntimeException( 'Fixture internal error' );
			}
			return array(
				'observed_at' => '2026-11-28T20:55:28+00:00',
				'runtime' => $this->runtime,
				'load' => array( 'available' => $this->available, '1m' => 3.768, '5m' => 2.2, '15m' => 1.3 ),
				'opcache' => array( 'available' => $this->available, 'enabled' => false ),
			);
		}
	};
	$GLOBALS['configured'] = false;
	$GLOBALS['environment_ability'] = $probe;
	foreach ( array(
		array( '当前 PHP 的版本是多少？', 'runtime', '8.5.12' ),
		array( '当前系统的平均负载是多少？', 'load', '1 minute **3.77**' ),
		array( 'Is PHP OPcache enabled?', 'opcache', 'OPcache is disabled' ),
	) as list( $question, $section, $expected ) ) {
		$request->input = array( 'question' => $question );
		$response = $controller->smart_ask( $request );
		$data = $response->get_data();
		check( 'local_environment' === $data['answer_basis'] && str_contains( $data['answer'], $expected ), 'Explicit fact queries use the matching Toolkit section.' );
		check( array( 'sections' => array( $section ) ) === end( $probe->calls ) && ! $GLOBALS['calls'] && ! $GLOBALS['dispatch'], 'Local facts read only the requested section and never use Cloud.' );
		check( str_contains( $data['answer'], '2026-11-29 02:40 (UTC+05:45)' ), 'Sampling time reflects the WordPress timezone and local date rollover.' );
		check( '' === $data['run_id'] && ! $data['direct_wordpress_write'] && 'no-store' === $response->headers['Cache-Control'], 'The local answer preserves no-store and read-only status.' );
	}
	// Exercise actual shortcut payloads, including rechecks. Never infer consent from a configured client.
	$GLOBALS['configured'] = true;
	$shortcut_probe = clone $probe;
	$GLOBALS['environment_ability'] = $shortcut_probe;
	foreach ( array( 'runtime' => 'What is the current PHP version?', 'load' => 'What is the current system load?', 'opcache' => 'OPcache status' ) as $section => $question ) {
		$request->input = array( 'question' => $question, 'source_hint' => '', 'local_only' => true );
		foreach ( array( true, false ) as $allowed ) {
			$shortcut_probe->allow = $allowed;
			$shortcut_probe->calls = array();
			if ( ! $allowed ) $request->input['recheck'] = true;
			$result = $controller->smart_ask( $request );
			check( $allowed ? ! is_wp_error( $result ) : is_wp_error( $result ), 'Recheck observes permission withdrawal.' );
			check( ( $allowed ? array( array( 'sections' => array( $section ) ) ) : array() ) === $shortcut_probe->calls && ! $GLOBALS['calls'] && ! $GLOBALS['dispatch'], 'One scoped read or none; no model or pack fallback.' );
		}
	}
	$semantic_probe = clone $probe;
	$semantic_probe->calls = array();
	foreach ( array( 'runtime' => 'Which PHP release are we running?', 'load' => '机器现在忙不忙？给我负载值', 'opcache' => '有没有开着 OPcache 呀？' ) as $section => $natural ) {
		reset_case( 'fact', array( 'runtime' => 'php_version', 'load' => 'system_load', 'opcache' => 'opcache_enabled' )[ $section ] );
		$GLOBALS['environment_ability'] = $semantic_probe;
		$request->input = array( 'question' => $natural );
		$data = $controller->smart_ask( $request )->get_data();
		check( ! isset( $data['decision_run_id'] ), 'A selected local fact must not carry the delegated summary marker used for answer references.' );
		check( 'site_summary' === $data['answer_basis'] && 'run_decision' === $data['run_id'] && array( 'sections' => array( $section ) ) === end( $semantic_probe->calls ) && 1 === count( $GLOBALS['calls'] ) && ! $GLOBALS['dispatch'], 'A semantic fact decision reads one authorized section without returning local data to the model.' );
	}
	$semantic_probe->allow = false;
	check( 'npcink_toolbox_ask_forbidden' === $controller->smart_ask( $request )->get_error_code() && 3 === count( $semantic_probe->calls ), 'Model-selected facts retain permission checks.' );
	reset_case( 'fact', 'plugins' );
	check( is_wp_error( $controller->smart_ask( $request ) ) && ! $GLOBALS['dispatch'], 'Other sections cannot be selected.' );
	reset_case();
	$GLOBALS['configured'] = false;
	$GLOBALS['environment_ability'] = $probe;
	$diagnostic = new class {
		public $allowed = true;
		public $readonly = true;
		public $calls = array();
		public function get_input_schema() { return 'arguments'; }
		public function get_output_schema() { return 'result'; }
		public function check_permissions( $args ) { return $this->allowed; }
		public function get_meta() {
			return array( 'annotations' => array( 'readonly' => $this->readonly ), 'npcink' => array( 'risk_level' => 'read' ), 'npcink_smart_ask' => array( 'local' => array(
				'format' => 'report_v1', 'title' => 'Full site diagnostics', 'arguments' => array( 'include_plugins' => true ),
				'sections' => array( 'plugins' => array( 'title' => 'Active plugins', 'fields' => array( 'count' => 'Count' ), 'rows' => 'active', 'columns' => array( 'slug' => 'Plugin' ) ) ),
			) ) );
		}
		public function execute( $args ) {
			$this->calls[] = $args;
			return array( 'generated_at' => '2026-11-28T20:55:28Z', 'plugins' => array( 'count' => 1, 'active' => array( array( 'slug' => 'example-plugin', 'private' => 'do-not-render' ) ) ) );
		}
	};
	$GLOBALS['diagnostic_ability'] = $diagnostic;
	check( Npcink_Toolbox\Smart_Ask_Diagnostics::available() && ! $diagnostic->calls, 'Rendering shortcuts checks permission without collecting report data.' );
	$request->input = array( 'question' => '查看完整站点诊断', 'local_only' => true );
	$response = $controller->smart_ask( $request );
	$data = $response->get_data();
	check( 'local_environment' === $data['answer_basis'] && str_contains( $data['local_report']['sections'][0]['answer'], 'example-plugin' ) && ! str_contains( json_encode( $data ), 'do-not-render' ) && ! str_contains( $data['answer'], 'example-plugin' ), 'Report details expose only declared columns; copyable answer is a summary.' );
	check( 'no-store' === $response->headers['Cache-Control'] && ! $GLOBALS['calls'] && ! $GLOBALS['dispatch'] && array( array( 'include_plugins' => true ) ) === $diagnostic->calls, 'Report is local, bounded and no-store.' );
	$request->input['recheck'] = true;
	check( isset( $controller->smart_ask( $request )->get_data()['local_report'] ) && 2 === count( $diagnostic->calls ), 'Explicit recheck reads a fresh local report.' );
	$diagnostic->allowed = false;
	check( 'npcink_toolbox_ask_forbidden' === $controller->smart_ask( $request )->get_error_code(), 'Report permission denial does not execute.' );
	$diagnostic->allowed = true;
	$diagnostic->readonly = false;
	check( 'npcink_toolbox_ask_read_unavailable' === $controller->smart_ask( $request )->get_error_code() && 2 === count( $diagnostic->calls ), 'Undeclared read-only contracts fail closed.' );
	$GLOBALS['diagnostic_ability'] = null;
	unset( $request->input['local_only'] );
	check( 'npcink_toolbox_ask_read_unavailable' === $controller->smart_ask( $request )->get_error_code(), 'A missing report ability never falls back to Cloud.' );
	$request->input = array( 'question' => 'Unrecognized local query', 'local_only' => true );
	check( 'npcink_toolbox_ask_read_unavailable' === $controller->smart_ask( $request )->get_error_code() && ! $GLOBALS['calls'] && ! $GLOBALS['dispatch'], 'Unrecognized local shortcuts never fall back to Cloud.' );
	foreach ( array( 'details' => array( 'extra' ), 'image_context_id' => 42, 'attachment_context' => array(), 'local_only' => 'true' ) as $key => $value ) {
		check( is_wp_error( Smart_Ask::resolve( array_merge( $request->input, array( $key => $value ) ) ) ), 'Local-only rejects mixed context and non-boolean inputs.' );
	}
	$probe->runtime['php_version'] = '8.5.13';
	$request->input = array( 'question' => '当前 PHP 版本是多少？', 'recheck' => true );
	check( str_contains( $controller->smart_ask( $request )->get_data()['answer'], '8.5.13' ), 'Recheck reads the new value.' );
	$probe->allow = false;
	check( 'npcink_toolbox_ask_forbidden' === $controller->smart_ask( $request )->get_error_code() && 4 === count( $probe->calls ), 'Toolkit permission denial precedes execution.' );
	$probe->allow = true;
	$probe->runtime = array();
	check( 'npcink_toolbox_ask_environment_read' === $controller->smart_ask( $request )->get_error_code(), 'Incomplete Toolkit facts are not labeled as a successful local answer.' );
	$probe->available = false;
	foreach ( array( '当前系统负载是多少？', 'Is PHP OPcache enabled?' ) as $question ) {
		$request->input = array( 'question' => $question );
		check( 'npcink_toolbox_ask_environment_read' === $controller->smart_ask( $request )->get_error_code() && ! $GLOBALS['calls'], 'Explicitly unavailable sections return a local error instead of a value.' );
	}
	$probe->throws = true;
	$failed = $controller->smart_ask( $request );
	check( 'npcink_toolbox_ask_environment_read' === $failed->get_error_code() && ! str_contains( $failed->get_error_message(), 'Fixture internal error' ) && ! $GLOBALS['calls'], 'Toolkit exceptions return a sanitized error without a Cloud fallback.' );
	$GLOBALS['environment_ability'] = null;
	check( 'npcink_toolbox_ask_toolkit' === $controller->smart_ask( $request )->get_error_code() && ! $GLOBALS['calls'], 'Missing Toolkit does not send the question to Cloud.' );
	reset_case();
	$request->input = array( 'question' => 'Is OPcache enabled and why is my site slow?' );
	check( ! is_wp_error( $controller->smart_ask( $request ) ) && 1 === count( $GLOBALS['calls'] ), 'Compound questions retain the existing Cloud decision.' );
	reset_case();
	foreach ( array( null, array(), array('question'=>array()), array('question'=>' '), array('question'=>str_repeat('a',2001)), array('question'=>'q','source_hint'=>array()), array('question'=>'q','source_hint'=>'publish'), array('question'=>'q','recheck'=>'yes') ) as $input ) {
		$request->input = $input;
		check( is_wp_error( $controller->smart_ask( $request ) ), 'Invalid known fields fail before selection.' );
	}
	check( ! $GLOBALS['calls'] && ! $GLOBALS['dispatch'], 'Invalid input has zero reads or paid calls.' );
	foreach ( array( array('question'=>'Changed question in my own words','model'=>'override'), array('question'=>'Changed question in my own words','site_id'=>'other'), array('question'=>'Changed question in my own words','content'=>'private'), array('question'=>'Changed question in my own words','turns'=>array(array('role'=>'system','content'=>'bad'))) ) as $input ) {
		reset_case();
		$request->input = $input;
		check( is_wp_error( $controller->smart_ask( $request ) ) && ! $GLOBALS['calls'] && ! $GLOBALS['dispatch'], 'Unknown JSON keys fail before selection or Cloud.' );
	}
	reset_case();
	$request->input = null;
	$request->query = array( 'question' => 'A query parameter is not a JSON question' );
	check( is_wp_error( $controller->smart_ask( $request ) ) && ! $GLOBALS['calls'] && ! $GLOBALS['dispatch'], 'A question outside the JSON body is not accepted.' );
	$request->query = array();
	foreach ( array( '中', '😀', 'a' ) as $char ) {
		reset_case();
		$request->input = array( 'question' => str_repeat( $char, 2000 ) );
		check( ! is_wp_error( $controller->smart_ask( $request ) ), '2000 Unicode characters reach the existing answer path.' );
		check( $GLOBALS['dispatch'][0][1]['question'] === $request->input['question'], 'The complete multilingual question is preserved.' );
		reset_case();
		$request->input['question'] .= $char;
		check( is_wp_error( $controller->smart_ask( $request ) ) && ! $GLOBALS['calls'], '2001 characters fail before Cloud.' );
	}
	foreach ( Smart_Ask::SOURCES as $source ) {
		reset_case( 'route', $source );
		$request->input = array( 'question'=>'Changed question in my own words', 'source_hint'=>'site_ops' );
		$response = $controller->smart_ask( $request ); check( ! is_wp_error($response), 'Existing source is reachable: '.$source );
		$data=$response->get_data();
		check( count($GLOBALS['calls'])===1 && count($GLOBALS['dispatch'])===1 && $GLOBALS['dispatch'][0]===array($source,array('question'=>$request->input['question'])), 'Exactly one decision and selected source; hints never override the returned decision.' );
		check( $data['run_id']==='run_answer' && $data['decision_run_id']==='run_decision' && $response->headers['Cache-Control']==='no-store', 'Both correlation IDs and response privacy survive.' );
		check( $data['direct_wordpress_write']===false && $data['proposal_created']===false, 'Every result remains read-only.' );
		$payload=$GLOBALS['calls'][0][0];
		check( $payload['storage_mode']==='no_store' && $payload['data_classification']==='pii' && $payload['retry_max']===0 && $payload['timeout_seconds']===15 && $payload['profile_id']==='text.ai' && $payload['policy']['allow_fallback']===false, 'Decision preserves its route, privacy and timeout, and does not authorize Cloud candidate fallback or a model retry.' );
		check( json_decode($payload['input']['messages'][1]['content'],true)===$request->input && !isset($payload['input']['source']), 'Decision receives question and entry hint only, never site data.' );
		$instruction = $payload['input']['messages'][0]['content'];
		check( str_contains($instruction, 'Route concrete site slowness') && str_contains($instruction, 'Do not ask users to copy') && str_contains($instruction, 'Never request passwords'), 'Automatic context policy routes supported troubleshooting and never asks operators to prepare available facts or secrets.' );
	}
	$local_ok = function( $data, $response = null ) {
		check( 'upload_limit' === $data['answer_basis'] && 'site_summary' !== $data['answer_basis'], 'A local upload comparison is not labeled as a site or environment summary.' );
		check( str_contains( $data['answer'], 'not an environment inspection' ) && str_contains( $data['answer'], 'diagnosis' ), 'Local upload copy does not claim an environment inspection or a diagnosis.' );
		check( '' === $data['run_id'] && ! $data['direct_wordpress_write'] && ! $data['proposal_created'], 'The local answer has no fake Cloud run and remains read-only.' );
		if ( $response ) {
			check( $response->headers['Cache-Control'] === 'no-store', 'The local answer keeps the no-store response header.' );
		}
		check( ! $GLOBALS['calls'] && ! $GLOBALS['dispatch'], 'The local upload path never calls Cloud or another evidence path.' );
	};
	$upload_cases = array(
		array( 'question' => '图片为什么上传不了？', 'quoted' => '媒体库提示上传上限为 8 MB。', 'quoted_short' => '媒体库提示上传上限为 8兆。', 'file' => '18 MB 的图片在媒体库提示超限。', 'bare' => true ),
		array( 'question' => 'Why does image upload fail?', 'quoted' => 'The Media Library says the limit is 8 MB.', 'quoted_short' => 'The Media Library says the limit is 8M.', 'file' => 'The 18 MB file failed in Media Library.', 'bare' => true ),
		array( 'question' => 'Why does my upload fail?', 'quoted' => 'The Media Library says the limit is 8 MB.', 'quoted_short' => 'The Media Library says the limit is 8M.', 'file' => 'The 18 MB file failed in Media Library.', 'bare' => false ),
	);
	foreach ( $upload_cases as $case ) {
		reset_case();
		$GLOBALS['configured'] = false;
		if ( $case['bare'] ) {
			$request->input = array( 'question' => $case['question'] );
			$data = $controller->smart_ask( $request )->get_data();
			check( 'clarification' === $data['answer_basis'] && str_contains( $data['answer'], 'How large is the image' ) && 0 === $GLOBALS['limit_reads'] && ! $GLOBALS['calls'] && ! $GLOBALS['dispatch'], 'Equivalent CN/EN image-upload questions ask only for the file size, without reading the limit or calling Cloud.' );
		}
		$request->input = array( 'question' => $case['question'], 'details' => array( $case['quoted'] ) );
		$data = $controller->smart_ask( $request )->get_data();
		check( 'clarification' === $data['answer_basis'] && 0 === $GLOBALS['limit_reads'] && ! $GLOBALS['calls'] && ! $GLOBALS['dispatch'], 'A quoted limit is not treated as the file size.' );
		$request->input['details'] = array( $case['quoted_short'] );
		$data = $controller->smart_ask( $request )->get_data();
		check( 'clarification' === $data['answer_basis'] && 0 === $GLOBALS['limit_reads'], 'A quoted short unit such as 8M or 8兆 is still a limit notice, not the file size.' );
		$request->input['details'] = array( $case['file'] );
		$response = $controller->smart_ask( $request );
		$data = $response->get_data();
		$local_ok( $data, $response );
		check( str_contains( $data['answer'], 'larger than the 8 MB upload limit' ) && str_contains( $data['answer'], 'image smaller than that limit' ) && 1 === $GLOBALS['limit_reads'], 'An over-limit file gets one current wp_max_upload_size() read, a concrete comparison, and a smaller-file next step.' );
		$GLOBALS['upload_limit'] = 32 * MB_IN_BYTES;
		$request->input['recheck'] = true;
		$data = $controller->smart_ask( $request )->get_data();
		$local_ok( $data );
		check( str_contains( $data['answer'], 'within the 32 MB upload limit' ) && str_contains( $data['answer'], 'same image again' ) && 2 === $GLOBALS['limit_reads'], 'Recheck only re-reads the current wp_max_upload_size() and, when the file is now within the limit, does not diagnose the earlier error.' );
	}
	reset_case( 'route', 'environment_performance' );
	$request->input = array( 'question' => 'Why does my upload fail?' );
	$response = $controller->smart_ask( $request );
	check( ! is_wp_error( $response ) && 1 === count( $GLOBALS['calls'] ) && $GLOBALS['dispatch'] === array( array( 'environment_performance', array( 'question' => 'Why does my upload fail?' ) ) ) && 0 === $GLOBALS['limit_reads'], 'An upload-failure question with no image or media-library wording still uses the existing selector.' );
	reset_case();
	$GLOBALS['configured'] = false;
	$GLOBALS['upload_limit'] = 0;
	$request->input = array( 'question' => '图片为什么上传不了？', 'details' => array( '18 MB 的图片在媒体库提示超限。' ) );
	$data = $controller->smart_ask( $request )->get_data();
	$local_ok( $data );
	check( str_contains( $data['answer'], 'did not report a usable upload limit' ) && str_contains( $data['answer'], 'same image again' ) && 1 === $GLOBALS['limit_reads'], 'An unknown limit (wp_max_upload_size()<=0) still uses upload_limit, reads the current value once, and does not claim a diagnosis.' );
	$GLOBALS['upload_limit'] = -1;
	$request->input['recheck'] = true;
	$data = $controller->smart_ask( $request )->get_data();
	$local_ok( $data );
	check( str_contains( $data['answer'], 'did not report a usable upload limit' ) && 2 === $GLOBALS['limit_reads'] && ! $GLOBALS['calls'] && ! $GLOBALS['dispatch'], 'A negative reported limit is also unknown; recheck only reads wp_max_upload_size() again.' );
	$parser_details = array(
		'The 18M file failed in Media Library.',
		'The 18MB file failed in Media Library.',
		'18 兆 的图片在媒体库提示超限。',
		'18兆字节的图片在媒体库提示超限。',
		'The 18.1234 MB file failed in Media Library.',
	);
	foreach ( $parser_details as $detail ) {
		reset_case();
		$GLOBALS['configured'] = false;
		$request->input = array( 'question' => 'Why does image upload fail?', 'details' => array( $detail ) );
		$data = $controller->smart_ask( $request )->get_data();
		$local_ok( $data );
		check( str_contains( $data['answer'], 'larger than the 8 MB upload limit' ) && 1 === $GLOBALS['limit_reads'], 'Accepted size forms include 18M, 18MB, 18 兆, 18兆字节 and more than three decimal places, compared as integer bytes: ' . $detail );
	}
	reset_case();
	$GLOBALS['configured'] = false;
	$GLOBALS['upload_limit'] = 18 * MB_IN_BYTES;
	$request->input = array( 'question' => 'Why does image upload fail?', 'details' => array( 'The 18M file failed in Media Library.' ) );
	$data = $controller->smart_ask( $request )->get_data();
	$local_ok( $data );
	check( str_contains( $data['answer'], 'within the 18 MB upload limit' ) && 1 === $GLOBALS['limit_reads'], '18M is accepted as the same integer-byte size as 18 MB.' );
	$exact = (int) round( 18.1234 * MB_IN_BYTES );
	$GLOBALS['upload_limit'] = $exact;
	$request->input = array( 'question' => 'Why does image upload fail?', 'details' => array( 'The 18.1234 MB file failed in Media Library.' ) );
	$data = $controller->smart_ask( $request )->get_data();
	$local_ok( $data );
	check( str_contains( $data['answer'], 'within the' ) && 2 === $GLOBALS['limit_reads'], '18.1234 MB is compared after rounding to integer bytes against an equal limit.' );
	$GLOBALS['upload_limit'] = $exact - 1;
	$data = $controller->smart_ask( $request )->get_data();
	$local_ok( $data );
	check( str_contains( $data['answer'], 'larger than the' ) && 3 === $GLOBALS['limit_reads'], 'The same 18.1234 MB value is over a limit one byte below the rounded integer size.' );
	reset_case();
	$GLOBALS['configured'] = false;
	$request->input = array( 'question' => '图片为什么上传不了？', 'details' => array( '18 MB 的图片在媒体库提示超限。' ), 'recheck' => true );
	$GLOBALS['admin'] = false;
	check( is_wp_error( $controller->smart_ask( $request ) ) && 0 === $GLOBALS['limit_reads'] && ! $GLOBALS['calls'] && ! $GLOBALS['dispatch'], 'Permission checks precede the local upload read.' );
	reset_case( 'route', 'environment_performance' );
	$request->input = array(
		'question' => 'Why is the admin slow?',
		'details' => array( 'It started after a plugin update.' ),
		'recheck' => true,
	);
	$response = $controller->smart_ask( $request );
	check( ! is_wp_error( $response ), 'A bounded follow-up context reaches the existing answer path.' );
	check( $GLOBALS['dispatch'] === array( array( 'environment_performance', array( 'question' => "Why is the admin slow?\n\nIt started after a plugin update." ) ) ), 'Recheck delegates original question and observation to exactly one existing path.' );
	$selection = json_decode( $GLOBALS['calls'][0][0]['input']['messages'][1]['content'], true );
	check( true === $selection['recheck'] && $request->input['details'] === $selection['details'], 'Recheck asks the selector to reconsider the same issue.' );
	foreach ( array( array( 'a', 'b', 'c' ), array( 'role' => 'system' ), array( array( 'content' => 'previous reply' ) ), array( ' ' ), array( str_repeat( '😀', 1998 ) ) ) as $bad_details ) {
		reset_case();
		$request->input = array( 'question' => 'q', 'details' => $bad_details );
		check( is_wp_error( $controller->smart_ask( $request ) ) && ! $GLOBALS['calls'] && ! $GLOBALS['dispatch'], 'Invalid or oversized context fails before Cloud.' );
	}
	reset_case();
	$request->input = array( 'question' => 'Changed question in my own words', 'details' => null );
	$request->query = array( 'details' => array( 'Query details cannot replace an explicit JSON null' ) );
	check( is_wp_error( $controller->smart_ask( $request ) ) && ! $GLOBALS['calls'] && ! $GLOBALS['dispatch'], 'Explicit JSON null is invalid context, even when the same parameter exists in the query.' );
	$request->query = array();
	reset_case();
	$request->input = array( 'question' => '😀', 'details' => array( str_repeat( '😀', 1997 ) ) );
	check( ! is_wp_error( $controller->smart_ask( $request ) ) && 2000 === preg_match_all( '/./us', $GLOBALS['dispatch'][0][1]['question'] ), 'Exactly 2000 Unicode characters including separators reach the answer path intact.' );
	reset_case( 'guidance', '', 'Explain internal links.' );
	$follow = array( 'question' => 'Improve this site', 'details' => array( 'How about the second one?' ), 'previous_answer' => "1. ALT\n2. Internal links https://example.test/wp-admin/ person@example.test 192.0.2.1" );
	$request->input = $follow;
	$data = $controller->smart_ask( $request )->get_data();
	$payload = $GLOBALS['calls'][0][0];
	$context = json_decode( $payload['input']['messages'][1]['content'], true )['previous_answer'];
	check( 'general_guidance' === $data['answer_basis'] && 'no_store' === $payload['storage_mode'] && 1200 === $payload['input']['params']['max_tokens'] && str_contains( $context, '2. Internal links' ) && ! str_contains( $context, 'example.test' ) && ! str_contains( $context, '192.0.2.1' ), 'Live answer references are bounded, scrubbed and no-store.' );
	reset_case();
	$controller->smart_ask( $request );
	check( array( 'question' => "Improve this site\n\nHow about the second one?" ) === $GLOBALS['dispatch'][0][1], 'Prior answers never become evidence, pack input or tool arguments.' );
	foreach ( array( array( 'previous_answer' => null ), array( 'previous_answer' => array() ), array( 'previous_answer' => str_repeat( 'x', 6001 ) ), array( 'previous_answer' => 'password=FixtureValue00000' ), array( 'details' => array() ), array( 'recheck' => true ), array( 'image_context_id' => 42 ), array( 'attachment_context' => array() ), array( 'local_only' => true ) ) as $bad ) {
		reset_case();
		$request->input = $bad + $follow;
		check( is_wp_error( $controller->smart_ask( $request ) ) && ! $GLOBALS['calls'] && ! $GLOBALS['dispatch'], 'Invalid or mixed answer context never leaves WordPress.' );
	}
	reset_case();
	$request->input = array( 'question' => 'Site overview' );
	$GLOBALS['reply']['data']['result']['output_text'] = "```json\n" . $GLOBALS['reply']['data']['result']['output_text'] . "\n```";
	check( ! is_wp_error( $controller->smart_ask( $request ) ) && 1 === count( $GLOBALS['calls'] ) && 1 === count( $GLOBALS['dispatch'] ), 'Single JSON wrapper needs no paid retry.' );
	$request->input = array( 'question' => 'How can I improve this site?' );
	foreach ( array('clarify','guidance') as $action ) {
		reset_case($action,'','A short clarification or general answer.');
		$data=$controller->smart_ask($request)->get_data();
		check( !$GLOBALS['dispatch'] && count($GLOBALS['calls'])===1 && $data['answer_basis']===($action==='clarify'?'clarification':'general_guidance'), 'Clarification/general guidance neither scans nor claims site evidence.' );
	}
	foreach ( array( '{bad json', '```json{"action":"execute","source":"site_ops","message":""}```', 'extra ```json{"action":"route","source":"site_ops","message":""}```', '{"action":"route","source":"/publish","message":""}', '{"action":"route","source":"site_ops","message":"invented answer"}', '{"action":"execute","source":"site_ops","message":""}', '{"action":"route","source":"site_ops","message":"","endpoint":"/publish"}', '{"action":"clarify","source":"site_ops","message":"q"}', '{"action":"guidance","source":"","message":""}' ) as $output ) {
		reset_case(); $GLOBALS['reply']['data']['result']['output_text']=$output;
		check( is_wp_error($controller->smart_ask($request)) && !$GLOBALS['dispatch'], 'Malformed/unknown/overbroad decisions never dispatch or fall back.' );
	}
	foreach ( array( 12000, 12001 ) as $bytes ) {
		reset_case();
		$text = str_pad( $GLOBALS['reply']['data']['result']['output_text'], $bytes );
		$GLOBALS['reply']['data']['result'] = array( 'output' => array( 'output_text' => $text ) );
		$result = $controller->smart_ask( $request );
		check( 12000 === $bytes ? ! is_wp_error( $result ) : is_wp_error( $result ) && 'npcink_toolbox_ask_decision' === $result->get_error_code() && ! $GLOBALS['dispatch'], 'Bound nested decision output before decoding.' );
	}
	foreach ( array('running','failed','cancelled','') as $status ) {
		reset_case(); $GLOBALS['reply']['data']['status']=$status;
		check( is_wp_error($controller->smart_ask($request)) && !$GLOBALS['dispatch'], 'Noncompleted decisions never dispatch.' );
	}
	reset_case(); $GLOBALS['reply']=new WP_Error('cloud_commercial_concurrency_exceeded','secret upstream detail',array('status'=>429,'cloud_error_data'=>array('run_id'=>'run_busy','input'=>'secret')));
	$error=$controller->smart_ask($request);
	check( is_wp_error($error) && $error->get_error_data()['status']===429 && $error->get_error_data()['run_id']==='run_busy' && strpos(json_encode($error->get_error_data()),'secret')===false && !$GLOBALS['dispatch'], 'Busy errors preserve safe correlation without raw data or retry.' );
	reset_case(); $GLOBALS['answer_error']=new WP_Error('upstream_failed','secret body',array('status'=>503,'run_id'=>'run_failed_answer','private'=>'secret'));
	$error=$controller->smart_ask($request);
	check( is_wp_error($error) && $error->get_error_data()['run_id']==='run_failed_answer' && !isset($error->get_error_data()['private']) && count($GLOBALS['dispatch'])===1, 'Selected-source failure is final and bounded.' );
	reset_case( 'route', 'site_content' );
	$GLOBALS['answer_error'] = new WP_Error( 'npcink_toolbox_site_answer_source_mismatch', 'raw fixture detail', array( 'status' => 422, 'run_id' => 'run_named_source' ) );
	$error = $controller->smart_ask( $request );
	check( is_wp_error( $error ) && str_contains( $error->get_error_message(), 'article you named' ) && 422 === $error->get_error_data()['status'] && 'run_named_source' === $error->get_error_data()['run_id'] && 1 === count( $GLOBALS['dispatch'] ), 'Smart Ask surfaces the named-source evidence failure without retry or raw detail.' );
	reset_case(); $GLOBALS['answer_error']=new WP_Error('qa_cloud_failed','secret body',array('status'=>502,'error_data'=>array('cloud_error_data'=>array('run_id'=>'run_nested','input'=>'secret'))));
	$error=$controller->smart_ask($request);
	check( $error->get_error_data()['run_id']==='run_nested' && strpos(json_encode($error->get_error_data()),'secret')===false, 'Nested bridge errors retain the final Cloud run without retaining raw error data.' );
	reset_case(); $GLOBALS['reply']=new WP_Error('cloud_routing_no_candidates','internal routing detail',array('status'=>400));
	$error=$controller->smart_ask($request);
	check( $error->get_error_data()['diagnostic_code']==='cloud_routing_no_candidates' && !$GLOBALS['dispatch'], 'Unavailable routing stops before any evidence collection and does not change privacy or provider routing.' );
	reset_case(); $GLOBALS['configured']=false;
	check( is_wp_error($controller->smart_ask($request)) && !$GLOBALS['calls'] && !$GLOBALS['dispatch'], 'Disconnected Cloud never collects site evidence or substitutes a fake answer.' );
	if ( '--image-pilot' === ( $argv[1] ?? '' ) ) {
		$image_url = 'https://example.test/wp-content/uploads/2026/12/one.jpg';
		$request->input = array( 'question' => '这个图片改成webp如何？能节省多少空间？ ' . $image_url );
		$GLOBALS['environment_type'] = 'development';
		reset_case();
		check( 'site_summary' === $controller->smart_ask( $request )->get_data()['answer_basis'], 'Development still requires explicit opt-in.' );
		define( 'NPCINK_TOOLBOX_SMART_ASK_IMAGE_PILOT', true );
		$GLOBALS['environment_type'] = 'production';
		reset_case();
		check( 'site_summary' === $controller->smart_ask( $request )->get_data()['answer_basis'], 'An opt-in does not enable the pilot in production.' );
		$GLOBALS['environment_type'] = 'local';
		$GLOBALS['image_resolver'] = new class {
			public function check_permissions( $input ) { throw new \RuntimeException( 'Smart Ask must never authorize a URL lookup.' ); }
			public function execute( $input ) { throw new \RuntimeException( 'Smart Ask must never resolve a text locator.' ); }
		};
		$pilot_reply = static function ( array $decision = array( 'action' => 'compare_image', 'format' => 'webp' ) ): void {
			reset_case();
			$GLOBALS['reply']['data']['result']['output_text'] = json_encode( $decision );
		};
		foreach ( array( $request->input['question'], $request->input['question'] . '?signature=fixture-private', "What would this cost in bytes as WebP? <$image_url>", '这张做成 WebP 后能小多少？ /wp-content/uploads/2026/12/one.jpg', "转 WebP 能省多少？合适再替换。 $image_url" ) as $question ) {
			$pilot_reply();
			$request->input = array( 'question' => $question );
			$data = $controller->smart_ask( $request )->get_data();
			check( 'run_decision' === $data['run_id'] && 'local_media_action' === $data['answer_basis'] && array( 'format' => 'webp', 'attachment_id' => 0, 'context_bound' => false, 'measured_preview' => true ) === $data['media_review'], 'Paraphrases open a comparison card without selecting an image.' );
			check( count( $GLOBALS['calls'] ) === 1 && ! $GLOBALS['dispatch'] && ! $data['proposal_created'] && ! $data['direct_wordpress_write'], 'Decision never dispatches an answer pack, byte transfer or proposal.' );
			$payload = $GLOBALS['calls'][0][0];
			check( 'no_store' === $payload['storage_mode'] && 30 === $payload['timeout_seconds'] && 0 === $payload['retry_max'] && false === $payload['policy']['allow_fallback'], 'Pilot uses one bounded no-store call with a separate timeout for image decisions.' );
			$outbound = $payload['input']['messages'][1]['content'];
			check( str_contains( $outbound, '[image reference]' ) && ! str_contains( $outbound, 'one.jpg' ) && ! str_contains( $outbound, 'example.test' ) && ! str_contains( $outbound, 'fixture-private' ), 'The pasted URL, path, and query are never sent to the model.' );
		}
		foreach ( array(
			array( 'https://example.test/custom.assets', '/custom.assets/one.jpg' ),
			array( 'https://example.test/custom.assets', './custom.assets/one.jpg' ),
			array( 'https://uploads.example.test', 'https://uploads.example.test/one.jpg' ),
		) as list( $base_url, $locator ) ) {
			$pilot_reply();
			$GLOBALS['uploads_baseurl'] = $base_url;
			$request->input = array( 'question' => "把<$locator?signature=fixture-private>转换成 WebP 能省多少？" );
			check( 0 === $controller->smart_ask( $request )->get_data()['media_review']['attachment_id'], 'Custom upload paths are cues, not selection.' );
			$out = json_decode( $GLOBALS['calls'][0][0]['input']['messages'][1]['content'], true )['question'];
			check( '把[image reference]转换成 WebP 能省多少？' === $out, 'Explicit URL boundaries preserve adjacent Chinese prose without exposing a signed locator.' );
		}
		unset( $GLOBALS['uploads_baseurl'] );
		$pilot_reply();
		$request->input = array( 'question' => "把{$image_url}转换成 WebP 能省多少？" );
		check( 0 === $controller->smart_ask( $request )->get_data()['media_review']['attachment_id'], 'Do not bind a path with an attached Chinese suffix.' );
		$out = json_decode( $GLOBALS['calls'][0][0]['input']['messages'][1]['content'], true )['question'];
		check( '把[image reference] WebP 能省多少？' === $out, 'An ambiguous URL preserves the image cue and surrounding question without sending an opaque suffix.' );
		foreach ( array(
			'Compare https://example.test/one.jpg?token="fixture-private"&signature=fixture-signature as WebP.',
			"Compare https://example.test/one.jpg?token='fixture private'&signature=fixture-signature as WebP.",
			'Compare "https://example.test/one.jpg?token="fixture-private"&signature=fixture-signature" as WebP.',
			'Compare /media/one.jpg?token=`fixture private`&signature=fixture-signature as WebP.',
		) as $question ) {
			$pilot_reply();
			$request->input = array( 'question' => $question );
			check( is_wp_error( $controller->smart_ask( $request ) ) && ! $GLOBALS['calls'], 'Fail closed on ambiguously quoted query values before any outbound request.' );
		}
		$pilot_reply();
		$request->input = array( 'question' => 'Would a different format shrink this?', 'image_context_id' => 42 );
		check( 0 === $controller->smart_ask( $request )->get_data()['media_review']['attachment_id'], 'A validated deep link enables comparison but still requires a deliberate choice in the card.' );
		$out = json_decode( $GLOBALS['calls'][0][0]['input']['messages'][1]['content'], true );
		check( true === $out['selected_image'] && ! isset( $out['image_context_id'] ), 'Only the presence of structured context reaches Cloud, not the attachment ID.' );
		$pilot_reply();
		$request->input['image_context_id'] = 43;
		check( is_wp_error( $controller->smart_ask( $request ) ) && ! $GLOBALS['calls'], 'An unauthorized structured attachment is rejected before Cloud.' );
		foreach ( array(
			array( '把one.jpg转成 WebP', 'one.jpg', '[image reference]' ),
			array( "Can 'one.jpg' shrink as WebP?", 'one\.jpg', '[image reference]' ),
			array( 'Compare [one.jpg] as WebP.', 'one\.jpg', '[image reference]' ),
			array( 'Compare one.jpg! As WebP.', 'one\.jpg', '[image reference]' ),
			array( 'Compare private.jpg: would WebP be smaller?', 'private\.jpg', '[image reference]' ),
			array( 'Compare `Quarterly Budget.jpg` as WebP.', 'Quarterly|Budget', '[image reference]' ),
			array( 'Compare attachment_%00id=4242 as WebP.', 'attachment_id|4242', '[attachment reference]' ),
			array( 'Compare .private.jpg as WebP.', '\.private\.jpg', '[image reference]' ),
			array( 'Compare album(2026)/one.jpg as WebP.', 'album|one\.jpg', '[image reference]' ),
			array( 'Compare attachment ID 42 as WebP.', '42', '[attachment reference]' ),
			array( '把图片ID 42转成 WebP', '42', '[attachment reference]' ),
			array( 'Compare attachment 4242 as WebP.', '4242', '[attachment reference]' ),
			array( 'Compare attachment: 4242 as WebP.', '4242', '[attachment reference]' ),
			array( '把附件：4242转成 WebP', '4242', '[attachment reference]' ),
			array( 'Compare attachment_id=4242 as WebP.', 'attachment_id|4242', '[attachment reference]' ),
			array( 'Compare key=fixture-query&attachment_id=4242#fixture-fragment as WebP.', 'attachment_id|4242|fixture-query|fixture-fragment', '[attachment reference]' ),
			array( 'Compare ?attachment_id=4242&key=fixture-query#fixture-fragment as WebP.', '4242|fixture-query|fixture-fragment', '[attachment reference]' ),
			array( 'Compare ?key=fixture-query&attachment_id=4242#fixture-fragment as WebP.', '4242|fixture-query|fixture-fragment', '[attachment reference]' ),
			array( 'Compare ?preview&attachment_id=4242#fixture-fragment as WebP.', '4242|fixture-fragment', '[attachment reference]' ),
			array( 'Compare https://example.test/view?attachment_id=4242&key=fixture-query as WebP.', '4242|fixture-query|example\.test', '[attachment reference]' ),
			array( 'Compare /view?attachment_id=4242#fixture-fragment as WebP.', '4242|fixture-fragment', '[attachment reference]' ),
		) as list( $question, $private_reference, $redacted_reference ) ) {
			foreach ( array( array( false, 0 ), array( true, 0 ), array( true, 42 ) ) as list( $compare, $selected ) ) {
				reset_case();
				if ( $compare ) {
					$pilot_reply();
				}
				$request->input = array( 'question' => $question );
				if ( $selected ) {
					$request->input['image_context_id'] = $selected;
				}
				$result = $controller->smart_ask( $request );
				$out = $GLOBALS['calls'][0][0]['input']['messages'][1]['content'];
				check( str_contains( $out, $redacted_reference ) && 0 === preg_match( '~' . $private_reference . '~', $out ) && str_contains( $out, 'WebP' ), 'Compact image references stay private before Cloud dispatch.' );
				$data = $result->get_data();
				check( $compare ? 0 === $data['media_review']['attachment_id'] : 'site_summary' === $data['answer_basis'], 'Redaction does not select media or override the model decision.' );
			}
		}
		foreach ( array( 0, 42 ) as $selected ) {
			reset_case();
			$question = 'Site slow?Why now?';
			$request->input = array( 'question' => $question );
			if ( $selected ) {
				$request->input['image_context_id'] = $selected;
			}
			check( 'site_summary' === $controller->smart_ask( $request )->get_data()['answer_basis'], 'Question punctuation does not override the ordinary answer route.' );
			$out = json_decode( $GLOBALS['calls'][0][0]['input']['messages'][1]['content'], true );
			check( $question === $out['question'], 'Ordinary punctuation is preserved with or without selected media.' );
		}
		foreach ( array(
			'private/files/opaque?signature=fixture-query',
			'download?signature=fixture-query',
			'download(1)?signature=fixture-query#fixture-fragment',
			'folder(1)/file;v=1?signature=fixture-query#fixture-fragment',
			'private/files/download?preview&signature=fixture-query#fixture-fragment',
			'private/files/download?fixture-query#fixture-fragment',
			"https://example.test/download?name='fixture-name.jpg'&signature=fixture-query#fixture-fragment",
			'?download=fixture-query&signature=fixture-query#fixture-fragment',
			'?preview&signature=fixture-query#fixture-fragment',
		) as $locator ) {
			foreach ( array( array( false, 0 ), array( true, 0 ), array( true, 42 ) ) as list( $compare, $selected ) ) {
				reset_case();
				if ( $compare ) {
					$pilot_reply();
				}
				$request->input = array( 'question' => "Inspect site health near $locator today." . ( $compare && ! $selected ? ' Compare sibling.jpg as WebP.' : '' ) );
				if ( $selected ) {
					$request->input['image_context_id'] = $selected;
				}
				$data = $controller->smart_ask( $request )->get_data();
				check( $compare ? 0 === $data['media_review']['attachment_id'] : 'site_summary' === $data['answer_basis'], 'Opaque signed locators do not bind media or override ordinary answers.' );
				$out = $GLOBALS['calls'][0][0]['input']['messages'][1]['content'];
				$private_path = strstr( $locator, '?', true );
				check( str_contains( $out, '[link or path omitted]' ) && ( '' === $private_path || ! str_contains( $out, $private_path ) ) && ! str_contains( $out, 'fixture-name' ) && ! str_contains( $out, 'fixture-query' ) && ! str_contains( $out, 'fixture-fragment' ), 'Extensionless and query-only references stay private, including their queries and fragments.' );
			}
		}
		$pilot_reply();
		$request->input = array( 'question' => 'Would this be smaller as WebP?', 'details' => array( '私人图.jpg：这是要比较的文件。' ) );
		check( 0 === $controller->smart_ask( $request )->get_data()['media_review']['attachment_id'], 'A filename followed by a full-width colon in a detail is not an attachment selection.' );
		$out = json_decode( $GLOBALS['calls'][0][0]['input']['messages'][1]['content'], true );
		check( str_contains( $out['details'][0], '[image reference]' ) && ! str_contains( $out['details'][0], '私人图.jpg' ), 'A filename before a full-width colon stays private in follow-up details.' );
		$pilot_reply();
		$request->input = array( 'question' => 'Would this be smaller as WebP?', 'details' => array( 'The file is "Quarterly Budget.jpg".' ) );
		check( 0 === $controller->smart_ask( $request )->get_data()['media_review']['attachment_id'], 'Quoted filenames in details cannot select an attachment.' );
		$out = json_decode( $GLOBALS['calls'][0][0]['input']['messages'][1]['content'], true );
		check( 'The file is [image reference].' === $out['details'][0], 'A delimited filename with spaces is redacted in full.' );
		foreach ( array( 'data:image/png;base64,aGVsbG8=', 'data:image/svg+xml,<svg><text>fixture-private-image</text></svg>', 'data:ima%00ge/png;base64,aGVsbG8=' ) as $inline_image ) {
			foreach ( array( array( 'question' => "Compare $inline_image as WebP." ), array( 'question' => 'Would WebP be smaller?', 'details' => array( $inline_image ) ) ) as $input ) {
				reset_case();
				$request->input = $input;
				check( is_wp_error( $controller->smart_ask( $request ) ) && ! $GLOBALS['calls'], 'Inline image data is rejected before dispatch, even when exposed by sanitization.' );
			}
		}
		$parenthesized = str_replace( 'one.jpg', 'photo(1).jpg', $image_url );
		$pilot_reply();
		$request->input = array( 'question' => 'Would WebP shrink wp-content/uploads/2026/12/one.jpg?sig=(fixture-private) ?' );
		check( 0 === $controller->smart_ask( $request )->get_data()['media_review']['attachment_id'] && ! str_contains( $GLOBALS['calls'][0][0]['input']['messages'][1]['content'], 'fixture-private' ), 'Relative upload paths remain local without a preselected image.' );
		foreach ( array( "[image]($parenthesized?x=(fixture-private))", "<$parenthesized?x='[fixture-private]'>", "($parenthesized)，" ) as $locator ) {
			$pilot_reply();
			$request->input = array( 'question' => 'Would WebP shrink this?', 'details' => array( 'Image: ' . $locator ) );
			check( 0 === $controller->smart_ask( $request )->get_data()['media_review']['attachment_id'], 'Parenthesized filenames in details do not select an attachment.' );
			$out = $GLOBALS['calls'][0][0]['input']['messages'][1]['content'];
			check( str_contains( $out, '[image reference]' ) && ! str_contains( $out, 'fixture-private' ) && ! str_contains( $out, 'photo(1).jpg' ) && ! str_contains( $out, 'example.test' ), 'Redact the full URL and its query, including parentheses and apostrophes.' );
		}
		foreach ( array( 'attachment ID: 42', '图片 ID：42' ) as $locator ) {
			$pilot_reply();
			$request->input = array( 'question' => "Would $locator shrink as WebP?" );
			check( 0 === $controller->smart_ask( $request )->get_data()['media_review']['attachment_id'] && ! str_contains( $GLOBALS['calls'][0][0]['input']['messages'][1]['content'], '42' ), 'A qualified image ID offers comparison but is not a target.' );
		}
		$pilot_reply();
		$request->input = array( 'question' => "Would $image_url?token=fixture-private shrink as WebP?", 'details' => array( 'Image:/wp-content/uploads/2026/12/one.jpg#copy' ) );
		check( 0 === $controller->smart_ask( $request )->get_data()['media_review']['attachment_id'], 'Even duplicate absolute and relative locators require selection.' );
		$pilot_reply();
		$request->input = array( 'question' => 'Convert attachment #42draft to WebP.' );
		check( 0 === $controller->smart_ask( $request )->get_data()['media_review']['attachment_id'], 'An invalid attachment locator cannot bind its numeric prefix.' );
		$pilot_reply();
		$request->input = array( 'question' => "Would “{$image_url}” shrink as WebP?" );
		check( 0 === $controller->smart_ask( $request )->get_data()['media_review']['attachment_id'] && ! str_contains( $GLOBALS['calls'][0][0]['input']['messages'][1]['content'], 'example.test' ), 'Curly quotes do not defeat image recognition or redaction.' );
		$pilot_reply();
		$request->input = array( 'question' => "Convert ![a]($image_url?sig=(fixture-private))![b](https://example.test/wp-content/uploads/two.jpg) to WebP." );
		check( 0 === $controller->smart_ask( $request )->get_data()['media_review']['attachment_id'] && ! str_contains( $GLOBALS['calls'][0][0]['input']['messages'][1]['content'], 'fixture-private' ), 'Adjacent Markdown image links are redacted but never auto-bound.' );
		reset_case();
		$request->input = array( 'question' => 'Inspect the site at https://example.test/path?sig=(fixture-private) today.' );
		check( 'site_summary' === $controller->smart_ask( $request )->get_data()['answer_basis'] && ! str_contains( $GLOBALS['calls'][0][0]['input']['messages'][1]['content'], 'fixture-private' ), 'Development redaction survives skipping the image pilot.' );
		reset_case();
		$request->input = array( 'question' => 'Inspect the site near /assets/photos/one.jpg?signature=fixture-private today.' );
		check( 'site_summary' === $controller->smart_ask( $request )->get_data()['answer_basis'], 'An off-directory relative image path does not override the ordinary answer route.' );
		$out = $GLOBALS['calls'][0][0]['input']['messages'][1]['content'];
		check( ! str_contains( $out, 'assets/photos' ) && ! str_contains( $out, 'fixture-private' ), 'Even an unbindable relative path and its signature stay local.' );
		$pilot_reply();
		$request->input = array( 'question' => 'Compare private/photos/one.jpg?signature=fixture-private as WebP.', 'image_context_id' => 42 );
		check( 0 === $controller->smart_ask( $request )->get_data()['media_review']['attachment_id'], 'A relative image path cannot reuse the selected image.' );
		$out = $GLOBALS['calls'][0][0]['input']['messages'][1]['content'];
		check( ! str_contains( $out, 'private/photos' ) && ! str_contains( $out, 'fixture-private' ), 'Redact signed bare relative image paths independently of binding.' );
		$pilot_reply();
		$request->input = array( 'question' => 'Compare ../wp-content/uploads/2026/12/one.jpg as WebP.', 'image_context_id' => 42 );
		check( 0 === $controller->smart_ask( $request )->get_data()['media_review']['attachment_id'], 'Parent-relative paths are redacted in full and never select an image.' );
		check( ! str_contains( $GLOBALS['calls'][0][0]['input']['messages'][1]['content'], '../' ), 'Do not leave a truncated parent-relative prefix in the outbound prompt.' );
		foreach ( array( 'https://example.test/?attachment_id=43', 'example.test?attachment_id=43#fixture-private', '/?attachment_id=43&sig=fixture-private' ) as $locator ) {
			$pilot_reply();
			$request->input = array( 'question' => "Compare the image from $locator as WebP.", 'image_context_id' => 42 );
			check( 0 === $controller->smart_ask( $request )->get_data()['media_review']['attachment_id'], 'An unresolved link cannot silently reuse a different selected image.' );
			$out = $GLOBALS['calls'][0][0]['input']['messages'][1]['content'];
			check( ! str_contains( $out, 'attachment_id' ) && ! str_contains( $out, 'fixture-private' ) && ! str_contains( $out, 'example.test' ), 'Attachment query links remain private, including root-relative links.' );
		}
		foreach ( array( '[image](photo(1).jpg?sig=fixture-private)', '<photo(1).jpg?sig=fixture-private>', 'photo(1).jpg', '2026/12/photo%2Ejpg?sig=fixture-private', '@team/media/photo.jpg?sig=fixture-private' ) as $locator ) {
			$pilot_reply();
			$request->input = array( 'question' => "Compare $locator as WebP.", 'image_context_id' => 42 );
			check( 0 === $controller->smart_ask( $request )->get_data()['media_review']['attachment_id'], 'An unbound signed filename must never fall back to the selected image.' );
			$out = $GLOBALS['calls'][0][0]['input']['messages'][1]['content'];
			check( ! str_contains( $out, 'photo' ) && ! str_contains( $out, '@team' ) && ! str_contains( $out, 'fixture-private' ), 'Redact standalone filenames, encoded paths and signatures.' );
		}
		foreach ( array( '`other.jpg`', '"other.jpg"', '/wp-content/uploads/one.jpg?sig=fixture-private,/wp-content/uploads/two.jpg' ) as $locator ) {
			foreach ( array( false, true ) as $in_details ) {
				$pilot_reply();
				$request->input = array( 'question' => $in_details ? 'Would WebP shrink this?' : "Compare $locator as WebP.", 'image_context_id' => 42 );
				if ( $in_details ) {
					$request->input['details'] = array( "I meant $locator" );
				}
				$data = $controller->smart_ask( $request )->get_data();
				check( 0 === $data['media_review']['attachment_id'] && ! $data['media_review']['context_bound'], 'Pasted locators cannot silently select a different image, even with a deep link.' );
				$out = $GLOBALS['calls'][0][0]['input']['messages'][1]['content'];
				check( ! preg_match( '~other\.jpg|one\.jpg|two\.jpg|fixture-private~', $out ), 'Redact backtick-delimited filenames and adjacent paths with signatures.' );
			}
		}
		reset_case();
		$request->input = array( 'question' => 'Compress image #42 to WebP.' );
		check( 'site_summary' === $controller->smart_ask( $request )->get_data()['answer_basis'] && 1 === count( $GLOBALS['calls'] ), 'An enabled pilot cannot fall back to the old local text selector.' );
		reset_case();
		$request->input = array( 'question' => 'Does #42 explain what I saw?' );
		check( 'site_summary' === $controller->smart_ask( $request )->get_data()['answer_basis'] && ! str_contains( $GLOBALS['calls'][0][0]['input']['messages'][1]['content'], '42' ), 'An unqualified numeric locator stays private without selecting the comparison route.' );
		reset_case();
		$request->input = array( 'question' => 'Inspect site health near @team/media/photo.jpg?sig=fixture-private today.' );
		check( 'site_summary' === $controller->smart_ask( $request )->get_data()['answer_basis'], 'An unselected @-prefixed path keeps the ordinary answer route.' );
		$out = $GLOBALS['calls'][0][0]['input']['messages'][1]['content'];
		check( ! str_contains( $out, '@team' ) && ! str_contains( $out, 'fixture-private' ), 'Redact the complete @-prefixed path without a selection.' );
		reset_case();
		$request->input = array( 'question' => 'Inspect https://example.test/one.jpg?sig=fixture-private today.' );
		$previous_limit = ini_set( 'pcre.backtrack_limit', '1' );
		try {
			check( false === \Npcink_Toolbox\Smart_Ask_Image_Pilot::prepare( array( $request->input['question'] ), 0 ), 'A redaction regex failure is distinct from no locator.' );
			check( is_wp_error( $controller->smart_ask( $request ) ) && ! $GLOBALS['calls'], 'A redaction failure cannot dispatch any text to Cloud.' );
		} finally {
			ini_set( 'pcre.backtrack_limit', $previous_limit );
		}
		reset_case();
		$request->input = array( 'question' => 'What is the policy for image/png on example.test?view=fixture-private ?' );
		$data = $controller->smart_ask( $request )->get_data();
		$out = json_decode( $GLOBALS['calls'][0][0]['input']['messages'][1]['content'], true )['question'];
		check( 'site_summary' === $data['answer_basis'] && str_contains( $out, 'image/png' ) && ! str_contains( $out, 'fixture-private' ), 'Redact schemeless links without discarding MIME types in ordinary questions.' );
		reset_case();
		$request->input = array( 'question' => "Recheck site health near $parenthesized?x=(fixture-private)", 'details' => array( 'Still occurs after refreshing.' ), 'recheck' => true );
		check( 'site_summary' === $controller->smart_ask( $request )->get_data()['answer_basis'], 'Rechecks keep their existing evidence route.' );
		$out = json_decode( $GLOBALS['calls'][0][0]['input']['messages'][1]['content'], true );
		check( true === $out['recheck'] && $out['details'] === $request->input['details'] && ! str_contains( $out['question'], 'fixture-private' ) && ! str_contains( $out['question'], 'example.test' ), 'The recheck keeps its context but does not send the image URL.' );
		foreach ( array( 'https://other.test/wp-content/uploads/one.jpg', 'https://example.test:8443/wp-content/uploads/one.jpg', 'https://example.test/private/one.jpg', 'https://example.test/wp-content/uploads/%2e%2e/one.jpg', "$image_url https://example.test/wp-content/uploads/two.jpg", "图片 #43 $image_url", '#43 or attachment #42' ) as $reference ) {
			$pilot_reply();
			$request->input = array( 'question' => "Can I convert $reference to WebP?" );
			$data = $controller->smart_ask( $request )->get_data();
			check( 0 === $data['media_review']['attachment_id'] && ! $data['media_review']['context_bound'] && ! $GLOBALS['dispatch'], 'Unverified and conflicting references open the picker, never a site summary.' );
		}
		$request->input = array( 'question' => "Can I convert $image_url to WebP?" );
		foreach ( array( array( 'action' => 'route', 'format' => '' ), array( 'action' => 'compare_image', 'format' => 'exe' ), array( 'action' => 'compare_image', 'format' => 'webp', 'attachment_id' => 42 ) ) as $decision ) {
			$pilot_reply( $decision );
			check( is_wp_error( $controller->smart_ask( $request ) ) && 1 === count( $GLOBALS['calls'] ) && ! $GLOBALS['dispatch'], 'Unknown decisions, model IDs and formats fail closed without lookup or fallback.' );
		}
		$request->input = array( 'question' => 'What is the site health near //example.test/wp-content/uploads/one.jpg?sig=fixture-private today?' );
		foreach ( array( true, false ) as $can_upload ) {
			reset_case();
			$GLOBALS['allow_images'] = $can_upload;
			$data = $controller->smart_ask( $request )->get_data();
			check( 'site_summary' === $data['answer_basis'] && 1 === count( $GLOBALS['calls'] ) && 1 === count( $GLOBALS['dispatch'] ), 'An incidental image link must not take over the existing answer path or require upload permission.' );
			$out = $GLOBALS['calls'][0][0]['input']['messages'][1]['content'];
			check( ! str_contains( $out, 'fixture-private' ) && ! str_contains( $out, 'example.test' ), 'Redact protocol-relative locators even on ordinary routes.' );
		}
		$pilot_reply();
		$GLOBALS['allow_images'] = false;
		check( is_wp_error( $controller->smart_ask( $request ) ) && 1 === count( $GLOBALS['calls'] ) && ! $GLOBALS['dispatch'], 'Reject a comparison decision without upload permission before an evidence path.' );
		reset_case();
		$request->input = array( 'question' => 'Where is the article #42 (ID:42) about caching?' );
		check( 'site_summary' === $controller->smart_ask( $request )->get_data()['answer_basis'] && count( $GLOBALS['dispatch'] ) === 1, 'A normal site question without media context keeps its existing route.' );
		reset_case();
		$request->input = array( 'question' => "Where is article #42 or post (ID: 17)? Related link: $image_url" );
		check( 'site_summary' === $controller->smart_ask( $request )->get_data()['answer_basis'], 'An incidental image URL leaves the ordinary question on its own route.' );
		$out = $GLOBALS['calls'][0][0]['input']['messages'][1]['content'];
		check( str_contains( $out, 'article #42' ) && str_contains( $out, 'post (ID: 17)' ) && ! str_contains( $out, 'one.jpg' ), 'Do not remove an explicit non-media ID while redacting an incidental image reference.' );
		$pilot_reply();
		$request->input = array( 'question' => "Compare the image from post (ID: 17) <$image_url>." );
		check( 0 === $controller->smart_ask( $request )->get_data()['media_review']['attachment_id'], 'A post ID and an image URL cannot select media.' );
		reset_case();
		$request->input = array( 'question' => '<span data-padding="' . str_repeat( 'a', 8001 ) . '">Compare this photo.</span>' );
		check( is_wp_error( $controller->smart_ask( $request ) ) && ! $GLOBALS['calls'], 'Raw input hidden by sanitization is bounded before locator scanning.' );
		define( 'NPCINK_TOOLBOX_SMART_ASK_READ_PREVIEW', true );
		$pilot_reply();
		foreach ( array( 'npcink-abilities-toolkit/search-posts', 'npcink-abilities-toolkit/get-article-publish-preflight-context' ) as $name ) {
			$GLOBALS['read_abilities'][ $name ] = new WP_Ability( $name, static fn() => array() );
		}
		$request->input = array( 'question' => "Compare <$image_url> as WebP." );
		check( 0 === $controller->smart_ask( $request )->get_data()['media_review']['attachment_id'], 'Opting into the article read preview does not bind or suppress an image comparison.' );
		check( ! str_contains( $GLOBALS['calls'][0][0]['input']['messages'][0]['content'], 'npcink-abilities-toolkit/search-posts' ), 'Do not advertise the article read-tool composition instructions on an image comparison turn.' );
		reset_case();
		$request->input = array( 'question' => 'Where is my public article about caching?' );
		check( 'site_summary' === $controller->smart_ask( $request )->get_data()['answer_basis'] && str_contains( $GLOBALS['calls'][0][0]['input']['messages'][0]['content'], 'npcink-abilities-toolkit/search-posts' ), 'A non-image question can still use the opted-in article read-tool path.' );
		echo "Smart Ask image: explicit selection, sanitization and fail-closed comparison passed.\n";
		return;
	}
	define( 'NPCINK_TOOLBOX_SMART_ASK_UPLOAD_LIMIT_PILOT', true );
	$upload_question = 'Why does my 3 MiB image upload fail in the Media Library?';
	$request->input = array( 'question' => $upload_question );
	foreach ( array( 'production', 'staging' ) as $env ) {
		reset_case( 'route', 'upload_limit' );
		$GLOBALS['environment_type'] = $env;
		$local_ok( $controller->smart_ask( $request )->get_data() );
		$request->input = array( 'question' => 'A neutral question' );
		check( is_wp_error( $controller->smart_ask( $request ) ) && 1 === $GLOBALS['limit_reads'], 'The constant cannot expose the tool in production or staging.' );
		$request->input = array( 'question' => $upload_question );
	}
	foreach ( array( 2, 300, 0 ) as $mib ) {
		reset_case( 'route', 'upload_limit' );
		$GLOBALS['environment_type'] = 300 === $mib ? 'development' : 'local';
		$GLOBALS['upload_limit'] = $mib * MB_IN_BYTES;
		$request->input['recheck'] = 300 === $mib;
		$GLOBALS['runtime'] = static function ( $payload ) use ( $upload_question ) {
			$input = json_decode( $payload['input']['messages'][1]['content'], true );
			check( $upload_question === $input['question'] && ! $GLOBALS['dispatch'] && 0 === $GLOBALS['limit_reads'] && ! isset( $input['evidence'] ), 'The model chooses before reading or disclosing any site facts.' );
			check( 'no_store' === $payload['storage_mode'] && 0 === $payload['retention_ttl'] && 0 === $payload['retry_max'] && false === $payload['policy']['allow_fallback'], 'The choice retains the bounded no-store policy.' );
			check( str_contains( $payload['input']['messages'][0]['content'], 'takes no arguments' ), 'The upload tool is offered with a constrained contract.' );
			return $GLOBALS['reply'];
		};
		$response = $controller->smart_ask( $request );
		$data = $response->get_data();
		$expected = 2 === $mib ? 'larger than the 2 MiB' : ( 300 === $mib ? 'within the 300 MiB' : 'did not report a usable upload limit' );
		check( str_contains( $data['answer'], $expected ) && 'upload_limit' === $data['answer_basis'] && 'run_decision' === $data['run_id'] && ! isset( $data['decision_run_id'] ), 'WordPress compares exact units locally; only the real decision run ID is returned.' );
		check( 1 === count( $GLOBALS['calls'] ) && 1 === $GLOBALS['limit_reads'] && ! $data['direct_wordpress_write'] && ! $data['proposal_created'] && 'no-store' === $response->headers['Cache-Control'], 'Only one Cloud choice and one read, with no write or proposal.' );
	}
	foreach ( array( '310 MB' => 'within', '310 MiB' => 'larger than', 'not sure' => 'reply with the actual file size', '310 MiB or 310 MB' => 'reply with the actual file size', '310 MiB or 300兆' => 'reply with the actual file size' ) as $detail => $expected ) {
		reset_case( 'route', 'upload_limit' );
		$GLOBALS['upload_limit'] = 300 * MB_IN_BYTES;
		$request->input = array( 'question' => 'This file failed to upload. Is it above the limit?', 'details' => array( $detail ) );
		$data = $controller->smart_ask( $request )->get_data();
		check( str_contains( $data['answer'], $expected ) && str_contains( $data['answer'], '300 MiB' ) && ( 'reply with the actual file size' === $expected ? 'clarification' : 'upload_limit' ) === $data['answer_basis'] && 1 === count( $GLOBALS['calls'] ) && 1 === $GLOBALS['limit_reads'], 'Decimal and binary sizes compare differently; missing or ambiguous sizes return the fact and an actionable question.' );
	}
	$request->input = array( 'question' => $upload_question );
	unset( $request->input['recheck'] );
	foreach ( array( array( 'args' => array() ), array( 'message' => 'exec' ), array( 'source' => 'upload_max_filesize' ), array( 'action' => 'write' ) ) as $invalid ) {
		reset_case();
		$GLOBALS['reply']['data']['result']['output_text'] = json_encode( $invalid + array( 'action' => 'route', 'source' => 'upload_limit', 'message' => '' ) );
		check( is_wp_error( $controller->smart_ask( $request ) ) && 0 === $GLOBALS['limit_reads'] && 1 === count( $GLOBALS['calls'] ) && ! $GLOBALS['dispatch'], 'An undeclared action, argument, or source never executes.' );
	}
	reset_case( 'clarify', '', 'What is the file size?' );
	$request->input = array( 'question' => 'The upload did not work.' );
	check( 'clarification' === $controller->smart_ask( $request )->get_data()['answer_basis'] && 0 === $GLOBALS['limit_reads'], 'Clarification performs no read.' );
	reset_case( 'route', 'site_ops' );
	check( 'site_summary' === $controller->smart_ask( $request )->get_data()['answer_basis'] && 0 === $GLOBALS['limit_reads'] && 1 === count( $GLOBALS['dispatch'] ), 'Other existing sources stay available and do not read the upload limit.' );
	reset_case( 'route', 'upload_limit' );
	$request->input = array( 'question' => $upload_question, 'local_only' => true );
	$controller->smart_ask( $request );
	check( ! $GLOBALS['calls'] && 0 === $GLOBALS['limit_reads'], 'Local-only requests do not opt into Cloud.' );
	$request->input = array( 'question' => $upload_question, 'image_context_id' => 42 );
	$local_ok( $controller->smart_ask( $request )->get_data() );
	reset_case( 'route', 'upload_limit' );
	$request->input = array( 'question' => $upload_question, 'attachment_context' => array( array( 'coverage' => 'selected', 'text' => 'Fixture only.' ) ) );
	check( is_wp_error( $controller->smart_ask( $request ) ) && 0 === $GLOBALS['limit_reads'] && 1 === count( $GLOBALS['calls'] ), 'Text attachments cannot opt into the live read.' );
	reset_case( 'route', 'upload_limit' );
	$request->input = array( 'question' => $upload_question, 'details' => array( 'File /home/user/file.png and page https://example.test/(a)/upload?x=fixture-marker came from 192.0.2.42.' ) );
	$GLOBALS['runtime'] = static function ( $payload ) {
		$prompt = $payload['input']['messages'][1]['content'];
		foreach ( array( 'fixture-marker', '/home/user', '192.0.2.42' ) as $private ) {
			check( ! str_contains( $prompt, $private ), 'Private URL, path and IP examples are removed from the selection call.' );
		}
		return $GLOBALS['reply'];
	};
	$data = $controller->smart_ask( $request )->get_data();
	check( 'upload_limit' === $data['answer_basis'] && 1 === count( $GLOBALS['calls'] ) && 1 === $GLOBALS['limit_reads'], 'The local answer neither requires nor sends a second Cloud call.' );
	reset_case( 'route', 'upload_limit' );
	$request->input['details'] = array( 'password=FixtureValue00000' );
	check( is_wp_error( $controller->smart_ask( $request ) ) && ! $GLOBALS['calls'] && 0 === $GLOBALS['limit_reads'], 'Recognized credentials stop the pilot before selection.' );
	reset_case( 'route', 'upload_limit' );
	$request->input = array( 'question' => $upload_question );
	$GLOBALS['reply'] = new WP_Error( 'upstream_error', '', array( 'status' => 503 ) );
	check( is_wp_error( $controller->smart_ask( $request ) ) && 1 === count( $GLOBALS['calls'] ) && 0 === $GLOBALS['limit_reads'], 'A failed Cloud decision never reads or returns a fallback answer.' );
	reset_case( 'route', 'article_check' );
	$request->input = array( 'question' => '帮我看看已发表的 #123 写得有没有明显问题。' );
	check( is_wp_error( $controller->smart_ask( $request ) ) && ! $GLOBALS['post_reads'], 'The article tool is independently off by default.' );
	define( 'NPCINK_TOOLBOX_SMART_ASK_ARTICLE_CHECK_PILOT', true );
	foreach ( array( 'production', 'staging' ) as $env ) {
		reset_case( 'route', 'article_check' );
		$GLOBALS['environment_type'] = $env;
		check( is_wp_error( $controller->smart_ask( $request ) ) && ! $GLOBALS['post_reads'], 'Article check cannot be exposed in production or staging by the constant.' );
	}
	reset_case( 'route', 'article_check' );
	$GLOBALS['posts'][123] = new WP_Post( 123, 'Fixture article', '<p>body-canary，，有一处。</p>' . str_repeat( 'a', 65536 ) . '。。' );
	$GLOBALS['runtime'] = static function ( $payload ) {
		$input = $payload['input']['messages'][1]['content'];
		check( ! $GLOBALS['post_reads'] && ! str_contains( $input, '#123' ) && ! str_contains( $input, 'body-canary' ) && str_contains( $input, '[article ID provided]' ), 'Article selection happens without reads, locators, or body text in Cloud; Cloud only sees a marker.' );
		return $GLOBALS['reply'];
	};
	$response = $controller->smart_ask( $request );
	$data     = $response->get_data();
	check( 'article_check' === $data['answer_basis'] && 'run_decision' === $data['decision_run_id'] && $GLOBALS['post_reads'] === array( 123 ) && 1 === count( $GLOBALS['calls'] ) && ! $GLOBALS['dispatch'], 'One valid model choice reads exactly the operator-supplied post, with no second model call.' );
	check( str_contains( $data['answer'], 'matches: 1' ) && str_contains( $data['answer'], 'first 64 KiB' ) && ! str_contains( json_encode( $data ), 'body-canary' ) && ! $data['direct_wordpress_write'] && ! $data['proposal_created'] && 'no-store' === $response->headers['Cache-Control'], 'Local article findings do not expose body text, misrepresent partial coverage, or imply authorization.' );
	foreach ( array( 'draft', 'private', 'protected', 'page', 'denied', 'missing', 'ambiguous', 'url' ) as $case ) {
		reset_case( 'route', 'article_check' );
		$GLOBALS['posts'][123] = new WP_Post( 123, 'Confidential', 'body-canary。。', in_array( $case, array( 'draft', 'private' ), true ) ? $case : 'publish', 'protected' === $case ? 'secret' : '', 'page' === $case ? 'page' : 'post' );
		$GLOBALS['can_read_article'] = 'denied' !== $case;
		$request->input = array( 'question' => match ( $case ) { 'missing' => '检查文章', 'ambiguous' => '检查文章 #123 和 #124', 'url' => '检查 https://example.test/post/#123', default => '检查 #123' } );
		$data = $controller->smart_ask( $request )->get_data();
		check( 'clarification' === $data['answer_basis'] && ! isset( $data['local_report'] ) && ! str_contains( json_encode( $data ), 'Confidential' ) && ! $data['proposal_created'], 'Unsafe or unspecified article scope never returns an article report: ' . $case );
		if ( in_array( $case, array( 'missing', 'ambiguous', 'url' ), true ) ) {
			check( ! $GLOBALS['post_reads'], 'No user-supplied unambiguous #ID means no lookup.' );
		}
	}
	reset_case( 'route', 'article_check' );
	$request->input = array( 'question' => '检查 #123' );
	$GLOBALS['reply']['data']['result']['output_text'] = json_encode( array( 'action' => 'route', 'source' => 'article_check', 'message' => '', 'post_id' => 124 ) );
	check( is_wp_error( $controller->smart_ask( $request ) ) && ! $GLOBALS['post_reads'], 'The model cannot supply or override a post ID.' );

	$search_name = 'npcink-abilities-toolkit/search-posts';
	$check_name  = 'npcink-abilities-toolkit/get-article-publish-preflight-context';
	$model_response = static fn( array $value, string $run ): array => array( 'data' => array( 'status' => 'completed', 'run_id' => $run, 'result' => array( 'output_text' => json_encode( $value ) ) ) );
	$search_call = array( 'action' => 'call', 'tool' => $search_name, 'args' => array( 'search' => 'upload', 'period' => 'last_week' ) );
	reset_case();
	$request->input = array( 'question' => 'Find last week’s upload article and run publish preflight.' );
	$GLOBALS['reply'] = $model_response( $search_call, 'run_search' );
	check( is_wp_error( $controller->smart_ask( $request ) ) && ! str_contains( json_encode( $GLOBALS['calls'] ), $search_name ), 'Default Smart Ask neither advertises nor accepts the preview call.' );
	define( 'NPCINK_TOOLBOX_SMART_ASK_READ_PREVIEW', true );
	foreach ( array( 'compose', 'clarified', 'finish', 'partial', 'fenced', 'missing_run', 'oversized', 'failed_run', 'zero', 'ambiguous', 'ambiguous_reference', 'truncated', 'invented', 'raw_id', 'write', 'status', 'direct', 'first_failure', 'invalid_tool_result', 'post_changed', 'non_readonly', 'production', 'recheck', 'attachment', 'unauthorized' ) as $case ) {
		reset_case();
		$GLOBALS['ability_calls'] = array();
		$GLOBALS['posts'][8] = new WP_Post( 8, 'TITLE_CANARY', 'BODY_CANARY' );
		$GLOBALS['posts'][9] = new WP_Post( 9, 'PROTECTED_CANARY', 'BODY_CANARY', 'publish', 'private' );
		$GLOBALS['posts'][10] = new WP_Post( 10, 'SECOND_TITLE_CANARY', 'BODY_CANARY' );
		$rows = match ( $case ) {
			'zero' => array(),
			'clarified', 'ambiguous', 'ambiguous_reference' => array( array( 'id' => 8 ), array( 'id' => 10 ) ),
			'truncated' => array_merge( array( array( 'id' => 8 ), array( 'id' => 9 ) ), array_fill( 0, 4, array( 'id' => 10 ) ) ),
			default => array( array( 'id' => 8, 'excerpt' => 'BODY_CANARY' ), array( 'id' => 9 ) ),
		};
		$GLOBALS['read_abilities'] = array(
			$search_name => new WP_Ability( $search_name, static fn( array $query ) => 'clarified' === $case && 'admin notes' === $query['search'] ? array( 'total' => 1, 'items' => array( $rows[0] ) ) : array( 'total' => 'truncated' === $case ? 7 : count( $rows ), 'items' => $rows ) ),
			$check_name => new WP_Ability( $check_name, static fn() => 'invalid_tool_result' === $case ? new WP_Error( 'tool_failed' ) : array( 'success' => true, 'data' => array( 'publishing_checklist' => array( 'post_id' => 8, 'missing' => array( 'content' ), 'warnings' => array( 'excerpt', 'featured_media' ) ) ) ), 'non_readonly' !== $case ),
		);
		$request->input = array( 'question' => 'Find last week’s upload article and run publish preflight.' );
		if ( 'clarified' === $case ) $request->input['details'] = array( 'I mean the admin notes.' );
		if ( 'production' === $case ) $GLOBALS['environment_type'] = 'production';
		if ( 'unauthorized' === $case ) $GLOBALS['admin'] = false;
		if ( 'recheck' === $case ) $request->input['recheck'] = true;
		if ( 'attachment' === $case ) $request->input['attachment_context'] = array( array( 'attachment' => 1, 'coverage' => 'full', 'text' => 'Fixture only.' ) );
		$GLOBALS['runtime'] = static function ( array $payload ) use ( $case, $model_response, $search_call, $check_name ) {
			$body = json_decode( $payload['input']['messages'][1]['content'], true );
			check( 'no_store' === $payload['storage_mode'] && 0 === $payload['retry_max'] && false === $payload['policy']['allow_fallback'], 'Both steps share the no-store/no-retry/no-fallback policy.' );
			if ( ! isset( $body['observation'] ) ) {
				$decision = $search_call;
				if ( 'clarified' === $case ) {
					check( array( 'I mean the admin notes.' ) === ( $body['details'] ?? null ) && str_contains( $payload['input']['messages'][0]['content'], 'most specific title fragment from the latest detail' ), 'The read preview instructs the model to use the latest disambiguating detail.' );
					$decision['args']['search'] = 'admin notes';
				}
				if ( 'first_failure' === $case ) return new WP_Error( 'first_failure', '', array( 'run_id' => 'run_first_failed' ) );
				if ( 'status' === $case ) $decision['args']['status'] = 'draft';
				if ( 'write' === $case ) $decision['tool'] = 'npcink-abilities-toolkit/update-post';
				if ( 'direct' === $case ) $decision['tool'] = $check_name;
				return $model_response( $decision, 'run_search' );
			}
			$o = $body['observation'];
			check( ! preg_match( '/CANARY|post_id|excerpt|permalink/', json_encode( $body ) ), 'No raw article fields enter the follow-up.' );
			if ( in_array( $case, array( 'truncated', 'zero', 'ambiguous', 'ambiguous_reference' ), true ) ) check( ! isset( $o['reference'] ), 'No reference for zero, ambiguous or truncated searches.' );
			if ( in_array( $case, array( 'finish', 'zero', 'ambiguous' ), true ) ) return $model_response( array( 'action' => 'finish' ), 'run_finish' );
			if ( 'partial' === $case ) return new WP_Error( 'transport_fault', '', array( 'run_id' => 'run_partial' ) );
			if ( in_array( $case, array( 'fenced', 'missing_run', 'oversized', 'failed_run' ), true ) ) {
				$reply = $model_response( array( 'action' => 'finish' ), 'run_finish' );
				$text = $reply['data']['result']['output_text'];
				if ( 'fenced' === $case ) $reply['data']['result']['output_text'] = "```json\n$text\n```";
				if ( 'missing_run' === $case ) unset( $reply['data']['run_id'] );
				if ( 'oversized' === $case ) $reply['data']['result']['output_text'] = str_pad( $text, 12001 );
				if ( 'failed_run' === $case ) $reply['data']['status'] = 'failed';
				return $reply;
			}
			if ( 'post_changed' === $case ) $GLOBALS['posts'][8]->post_status = 'draft';
			$args = 'raw_id' === $case ? array( 'post_id' => 8 ) : array( 'reference' => 'invented' === $case ? 'invented' : ( $o['reference'] ?? 'missing' ) );
			return $model_response( array( 'action' => 'call', 'tool' => $check_name, 'args' => $args ), 'run_check' );
		};
		$result = $controller->smart_ask( $request );
		$expected = match ( $case ) {
			'compose', 'clarified' => 'article_preflight',
			'finish', 'zero' => 'article_search',
			'ambiguous' => 'article_search_clarification',
			'partial', 'fenced', 'missing_run', 'oversized', 'failed_run', 'invented', 'raw_id', 'ambiguous_reference', 'truncated', 'invalid_tool_result', 'post_changed' => 'article_search_partial',
			default => 'error',
		};
		if ( 'error' === $expected ) {
			check( is_wp_error( $result ) && ! $GLOBALS['ability_calls'], 'Unsafe or unavailable request cannot call either ability: ' . $case );
			continue;
		}
		$data = $result->get_data();
		check( $expected === $data['answer_basis'] && 2 === count( $GLOBALS['calls'] ) && false === $data['direct_wordpress_write'] && false === $data['proposal_created'], 'Bounded read-only result and model request count: ' . $case );
		check( array( 'search' => 'clarified' === $case ? 'admin notes' : 'upload', 'post_type' => 'post', 'status' => 'publish', 'per_page' => 6, 'date_after' => '2026-11-23', 'date_before' => '2026-11-29' ) === $GLOBALS['ability_calls'][0][1], 'Previous Monday–Sunday bounds are computed locally; search is restricted to posts.' );
		check( ( in_array( $case, array( 'compose', 'clarified', 'invalid_tool_result' ), true ) ? 2 : 1 ) === count( $GLOBALS['ability_calls'] ) && ! str_contains( json_encode( $data ), 'PROTECTED_CANARY' ), 'Only a valid unique request invokes preflight: ' . $case );
		if ( 'clarified' === $case ) check( 8 === $GLOBALS['ability_calls'][1][1]['post_id'], 'The clarified search invokes one preflight for the unique eligible post.' );
		if ( 'compose' === $case ) check( 'Body content' === $data['local_report']['sections'][1]['summary'], 'Publish checklist has the local finding, not model prose.' );
		if ( 'partial' === $case ) check( 'run_partial' === $data['run_id'] && 'run_search' === $data['decision_run_id'] && 'transport_fault' === $data['diagnostic_code'] && str_contains( json_encode( $data ), 'Publish preflight was not run.' ), 'Partial result retains safe correlation data and does not claim preflight.' );
		if ( 'post_changed' === $case ) check( ! str_contains( json_encode( $data ), 'TITLE_CANARY' ), 'A post changed to draft is not rendered or checked.' );
	}
	$image_tool = 'npcink-abilities-toolkit/list-post-image-references';
	foreach ( array( 'off', 'list', 'convert_goal', 'raw_id', 'invented', 'unexpected_arg', 'invalid_threshold', 'invented_size', 'size_omitted', 'binary_inclusive', 'ambiguous', 'ineligible_duplicate', 'unexpected_write', 'tool_error', 'changed_target', 'no_attachment_permission', 'finished' ) as $case ) {
		if ( 'list' === $case ) {
			define( 'NPCINK_TOOLBOX_SMART_ASK_MEDIA_INVENTORY_PILOT', true );
		}
		reset_case();
		$GLOBALS['environment_type'] = 'local';
		$GLOBALS['ability_calls'] = array();
		$GLOBALS['posts'][8] = new WP_Post( 8, 'ARTICLE_TITLE_ONLY_IN_WORDPRESS', 'ARTICLE_BODY_ONLY_IN_WORDPRESS' );
		$GLOBALS['posts'][9] = new WP_Post( 9, 'OTHER_POST', 'NONE', 'publish', 'ineligible_duplicate' === $case ? 'protected' : '' );
		$rows = in_array( $case, array( 'ambiguous', 'ineligible_duplicate' ), true ) ? array( array( 'id' => 8 ), array( 'id' => 9 ) ) : array( array( 'id' => 8 ) );
		$GLOBALS['read_abilities'] = array(
			$search_name => new WP_Ability( $search_name, static fn() => array( 'total' => count( $rows ), 'items' => $rows ) ),
			$check_name => new WP_Ability( $check_name, static fn() => array() ),
			$image_tool => new WP_Ability( $image_tool, static fn() => 'tool_error' === $case ? new WP_Error( 'inventory_failed' ) : array(
				'post_ids' => array( 8 ), 'items' => array( array( 'attachment_id' => 'no_attachment_permission' === $case ? 43 : 42, 'mime_type' => 'image/jpeg', 'body_post_ids' => array( 8 ), 'featured_post_ids' => array(), 'bytes' => 2048000 ) ),
				'matched_count' => 1, 'unknown_size_count' => 1, 'unresolved_count' => 2, 'scan_truncated' => true, 'items_truncated' => false,
			) ),
		);
		$request->input = array( 'question' => 'convert_goal' === $case ? '把《花园测试笔记》里大于 1 MB 的非封面 JPEG 转成 WebP 并替换原图' : '只列出《花园测试笔记》中大于 1 MB 的 JPEG，别算封面。' );
		if ( 'binary_inclusive' === $case ) {
			$request->input['question'] = '只列出《花园测试笔记》中至少 1 MiB 的 JPEG，别算封面。';
		}
		$GLOBALS['runtime'] = static function ( $payload ) use ( $case, $search_name, $image_tool, $model_response ) {
			$messages = $payload['input']['messages'];
			$user = json_decode( $messages[1]['content'], true );
			check( 'no_store' === $payload['storage_mode'] && 0 === $payload['retry_max'] && ! str_contains( json_encode( $payload ), 'ONLY_IN_WORDPRESS' ), 'Media pilot uses the existing no-store transport without replay or result fields.' );
			if ( ! isset( $user['observation'] ) ) {
				check( ( 'off' !== $case ) === str_contains( $messages[0]['content'], 'gather candidate images' ), 'Only an eligible opted-in turn advertises media inventory.' );
				return $model_response( array( 'action' => 'call', 'tool' => $search_name, 'args' => array( 'search' => '花园测试笔记' ) ), 'run_media_search' );
			}
			$observation = $user['observation'];
			check( ! array_diff( array_keys( $observation ), array( 'matches', 'truncated', 'reference' ) ), 'Follow-up sees only search projection, not article fields.' );
			if ( 'finished' === $case ) {
				return $model_response( array( 'action' => 'finish' ), 'run_media_finish' );
			}
			if ( 'changed_target' === $case ) {
				$GLOBALS['posts'][8]->post_status = 'draft';
			}
			$args = array( 'reference' => $observation['reference'] ?? 'missing', 'mime_type' => 'image/jpeg', 'minimum' => array( 'literal' => 'binary_inclusive' === $case ? '1 MiB' : '1 MB', 'comparison' => 'binary_inclusive' === $case ? 'at_least' : 'above' ), 'exclude_featured' => true );
			if ( 'invented' === $case ) $args['reference'] = 'invented';
			if ( 'raw_id' === $case ) $args['post_ids'] = array( 8 );
			if ( 'unexpected_arg' === $case ) $args['output_format'] = 'webp';
			if ( 'invalid_threshold' === $case ) $args['minimum']['comparison'] = 'less';
			if ( 'invented_size' === $case ) $args['minimum']['literal'] = '1 MiB';
			if ( 'size_omitted' === $case ) unset( $args['minimum'] );
			return $model_response( array( 'action' => 'call', 'tool' => 'unexpected_write' === $case ? 'npcink-abilities-toolkit/adopt-cloud-media-derivative' : $image_tool, 'args' => $args ), 'run_media_follow' );
		};
		$result = $controller->smart_ask( $request );
		check( ! is_wp_error( $result ), 'Media workflow retains a local answer: ' . $case );
		$data = $result->get_data();
		$success = in_array( $case, array( 'list', 'convert_goal', 'binary_inclusive' ), true );
		$invoked = $success || in_array( $case, array( 'tool_error', 'no_attachment_permission' ), true );
		check( false === $data['direct_wordpress_write'] && false === $data['proposal_created'] && 2 === count( $GLOBALS['calls'] ) && $invoked === ( 2 === count( $GLOBALS['ability_calls'] ) ), 'Media inventory does not dispatch or write: ' . $case );
		check( $success === ( 'article_image_inventory' === $data['answer_basis'] ), 'Inventory presentation requires a validated report: ' . $case );
		if ( $invoked ) {
			check( $image_tool === $GLOBALS['ability_calls'][1][0] && array( 'post_ids' => array( 8 ), 'limit' => 5, 'mime_type' => 'image/jpeg', 'min_bytes' => 'binary_inclusive' === $case ? 1048576 : 1000001, 'exclude_featured' => true ) == $GLOBALS['ability_calls'][1][1], 'Only the local resolved post ID and typed filters reach Toolkit.' );
		}
		if ( $success ) {
			check( str_contains( json_encode( $data ), 'Image #42' ) && str_contains( json_encode( $data ), 'The scan was incomplete.' ) && str_contains( json_encode( $data ), 'No images were sent, converted, or changed.' ), 'Local observation clearly marks scope, incomplete scan, and lack of mutations.' );
		}
	}
	// A model chooses the tool and copies the threshold. It cannot choose bytes or attachment IDs.
	foreach ( array( 'list_only', 'convert', 'boundary' ) as $intent ) {
		reset_case();
		$GLOBALS['environment_type'] = 'development';
		$GLOBALS['ability_calls'] = array();
		$GLOBALS['posts'][8] = new WP_Post( 8, '花园测试笔记', 'BODY_ONLY_IN_WORDPRESS' );
		$GLOBALS['read_abilities'] = array(
			$search_name => new WP_Ability( $search_name, static fn() => array( 'total' => 1, 'items' => array( array( 'id' => 8 ) ) ) ),
			$check_name => new WP_Ability( $check_name, static fn() => array() ),
			$image_tool => new WP_Ability( $image_tool, static function ( $args ) use ( $intent ) {
				check( array( 'post_ids' => array( 8 ), 'limit' => 5, 'min_bytes' => 500001 ) === $args, 'Strict 500KB is 500001 bytes without an invented source MIME or cover exclusion.' );
				return array(
					'post_ids' => array( 8 ), 'matched_count' => 1, 'unknown_size_count' => 0, 'unresolved_count' => 0,
					'scan_truncated' => false, 'items_truncated' => false,
					'items' => array( array( 'attachment_id' => 42, 'mime_type' => 'image/png', 'body_post_ids' => array( 8 ), 'featured_post_ids' => array(), 'bytes' => 'boundary' === $intent ? 500000 : 500001 ) ),
				);
			} ),
		);
		$request->input = array( 'question' => 'list_only' === $intent ? '只列出《花园测试笔记》中超过500KB的图片' : '把《花园测试笔记》中超过500KB的图片转为WebP，保持尺寸，预览后替换原图' );
		$GLOBALS['runtime'] = static function ( $payload ) use ( $search_name, $image_tool, $model_response ) {
			$user = json_decode( $payload['input']['messages'][1]['content'], true );
			if ( ! isset( $user['observation'] ) ) {
				return $model_response( array( 'action' => 'call', 'tool' => $search_name, 'args' => array( 'search' => '花园测试笔记' ) ), 'run_find_post' );
			}
			return $model_response( array( 'action' => 'call', 'tool' => $image_tool, 'args' => array(
				'reference' => $user['observation']['reference'], 'minimum' => array( 'literal' => '500KB', 'comparison' => 'above' ),
			) ), 'run_filter_images' );
		};
		$data = $controller->smart_ask( $request )->get_data();
		check( ( 'boundary' !== $intent ) === ( 'article_image_inventory' === $data['answer_basis'] ), 'Reject an out-of-scope result at exactly 500KB.' );
		check( 2 === count( $GLOBALS['ability_calls'] ) && ! $data['direct_wordpress_write'] && ! $data['proposal_created'] && ! isset( $data['media_preview_review'] ), 'Inventory alone does not authorize conversion or replacement.' );
	}
	// Exercise the same normal REST path after the existing article composition cases.
	$tool = 'npcink-abilities-toolkit/get-environment-snapshot';
	$call = array( 'action' => 'call', 'tool' => $tool, 'args' => array( 'sections' => array( 'runtime' ) ) );
	foreach ( array( 'blocked', 'writable', 'finish', 'clarify', 'missing_fact', 'invalid_args', 'wrong_tool', 'timeout', 'replay_id', 'over_limit', 'unknown_limit', 'recheck', 'write_ability', 'no_ability' ) as $case ) {
		reset_case( 'route', 'upload_limit' );
		$GLOBALS['read_abilities'] = array();
		$GLOBALS['ability_calls']  = array();
		$GLOBALS['upload_limit']   = 'over_limit' === $case ? 2 * MB_IN_BYTES : ( 'unknown_limit' === $case ? 0 : 8 * MB_IN_BYTES );
		$GLOBALS['environment_ability'] = 'no_ability' === $case ? null : new WP_Ability(
			$tool,
			static fn() => array( 'runtime' => array( 'uploads_dir_writable' => 'missing_fact' === $case ? null : 'blocked' !== $case, 'host_path' => 'CANARY_LOCAL_FACT' ) ),
			'write_ability' !== $case
		);
		$followup = match ( $case ) {
			'finish', 'clarify' => array( 'action' => $case ),
			'invalid_args'      => array_replace( $call, array( 'args' => array( 'sections' => array( 'plugins' ) ) ) ),
			'wrong_tool'        => array_replace( $call, array( 'tool' => 'anything/else' ) ),
			default             => $call,
		};
		$request->input = array( 'question' => 'A 3 MiB file still fails to upload.', 'details' => array( 'See https://private.example.test/path' ), 'recheck' => 'recheck' === $case );
		$GLOBALS['runtime'] = static function ( $payload ) use ( $case, $followup ) {
			if ( 1 === count( $GLOBALS['calls'] ) ) {
				check( 0 === $GLOBALS['limit_reads'], 'No evidence is read before initial selection.' );
				return $GLOBALS['reply'];
			}
			$input = json_decode( $payload['input']['messages'][1]['content'], true );
			check( 1 === $GLOBALS['limit_reads'] && ! $GLOBALS['ability_calls'], 'Compare locally before asking for a second decision.' );
			check( array( 'file_size_within_wp_limit' => true ) === $input['observation'] && ! str_contains( json_encode( $input ), 'private.example.test' ), 'Only the projected boolean and redacted input reach the continuation.' );
			check( 'no_store' === $payload['storage_mode'] && 0 === $payload['retry_max'] && false === $payload['policy']['allow_fallback'], 'The second decision inherits the existing no-store budget.' );
			if ( 'timeout' === $case ) {
				return new WP_Error( 'transport_fault', 'private error', array( 'run_id' => 'run_late' ) );
			}
			return array( 'data' => array( 'status' => 'completed', 'run_id' => 'replay_id' === $case ? 'run_decision' : 'run_next', 'result' => array( 'output_text' => json_encode( $followup ) ) ) );
		};
		$response = $controller->smart_ask( $request );
		$data = $response->get_data();
		$continuation = ! in_array( $case, array( 'over_limit', 'unknown_limit', 'recheck', 'write_ability', 'no_ability' ), true );
		$reads = in_array( $case, array( 'blocked', 'writable', 'missing_fact' ), true );
		check( ( $continuation ? 2 : 1 ) === count( $GLOBALS['calls'] ) && 1 === $GLOBALS['limit_reads'] && ! $GLOBALS['dispatch'], 'No third call or alternate source: ' . $case );
		check( ( $reads ? array( array( $tool, array( 'sections' => array( 'runtime' ) ) ) ) : array() ) === $GLOBALS['ability_calls'], 'Only the allowed second decision reads runtime: ' . $case );
		check( ! $data['direct_wordpress_write'] && ! $data['proposal_created'] && 'no-store' === $response->headers['Cache-Control'] && ! str_contains( json_encode( $data ), 'CANARY_LOCAL_FACT' ), 'No write, private tool data or cache: ' . $case );
		check( $continuation === isset( $data['decision_run_id'] ) && ( ! $continuation || 'run_decision' === $data['decision_run_id'] ), 'Correlate the original decision only when there is a continuation: ' . $case );
		if ( 'blocked' === $case ) check( 'upload_limit' === $data['answer_basis'] && str_contains( $data['answer'], 'cannot write' ) && str_contains( $data['answer'], 'does not by itself prove' ), 'An observed obstacle is not a complete diagnosis.' );
		if ( in_array( $case, array( 'writable', 'clarify' ), true ) ) check( 'clarification' === $data['answer_basis'] && str_contains( $data['answer'], 'What exact error' ), 'Ask for the on-screen symptom where appropriate.' );
		if ( 'finish' === $case ) check( 'upload_limit' === $data['answer_basis'] && ! str_contains( $data['answer'], 'What exact error' ), 'A completed comparison stops without probing.' );
		if ( in_array( $case, array( 'missing_fact', 'invalid_args', 'wrong_tool', 'timeout', 'replay_id' ), true ) ) check( 'clarification' === $data['answer_basis'] && str_contains( $data['answer'], 'did not complete' ) && ! str_contains( $data['answer'], 'private error' ), 'Invalid, missing and failed follow-ups preserve the comparison: ' . $case );
		if ( 'timeout' === $case ) check( 'transport_fault' === $data['diagnostic_code'] && 'run_late' === $data['run_id'], 'Keep sanitized transport correlation on partial results.' );
	}

	echo "Smart Ask: bounded routing, development-only model-selected checks, and fail-closed errors passed.\n";

	if ( '--media-batch' === ( $argv[1] ?? '' ) ) {
		require __DIR__ . '/smart-ask-media-batch.php';
	} else {
		require __DIR__ . '/smart-ask-evidence.php';
	}

}
