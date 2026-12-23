<?php
/**
 * Source-only smoke for scoped permission filters and debug payload hardening.
 *
 * @package Npcink_Toolbox
 */

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/wp-stub/' );
}

class WP_REST_Request {
	private string $route;
	private string $method;
	/** @var array<string,string> */
	private array $headers;

	/** @param array<string,string> $headers */
	public function __construct( string $route, string $method = 'GET', array $headers = array() ) {
		$this->route   = $route;
		$this->method  = $method;
		$this->headers = array_change_key_case( $headers, CASE_LOWER );
	}

	public function get_route(): string {
		return $this->route;
	}

	public function get_method(): string {
		return $this->method;
	}

	public function get_header( string $name ): string {
		return (string) ( $this->headers[ strtolower( $name ) ] ?? '' );
	}
}

define( 'LOGGED_IN_COOKIE', 'npcink_test_logged_in' );

function wp_verify_nonce( string $nonce, string $action ): bool {
	return 'valid-rest-nonce' === $nonce && 'wp_rest' === $action;
}

function wp_parse_url( string $url, int $component = -1 ) {
	return parse_url( $url, $component );
}

function home_url( string $path = '/' ): string {
	return 'https://example.test' . $path;
}

function admin_url( string $path = '/' ): string {
	return 'https://example.test/wp-admin/' . ltrim( $path, '/' );
}

function absint( $value ): int {
	return abs( (int) $value );
}

if ( ! function_exists( 'current_user_can' ) ) {
	function current_user_can( $capability ): bool {
		return 'manage_options' === $capability ? false : false;
	}
}

if ( ! function_exists( 'apply_filters' ) ) {
	function apply_filters( $hook_name, $value, ...$args ) {
		$GLOBALS['npcink_toolbox_security_smoke_filters'][] = array_merge( array( $hook_name, $value ), $args );

		if ( 'npcink_toolbox_rest_permission' === $hook_name ) {
			$scope = (string) ( $args[1] ?? '' );
			return 'cap.toolbox.knowledge.search' === $scope;
		}

		if ( 'npcink_toolbox_ability_permission' === $hook_name ) {
			$scope = (string) ( $args[1] ?? '' );
			return 'cap.toolbox.image_source' === $scope;
		}

		return $value;
	}
}

if ( ! function_exists( '__' ) ) {
	function __( $text, $domain = 'default' ) {
		return $text;
	}
}

if ( ! function_exists( 'sanitize_key' ) ) {
	function sanitize_key( $key ) {
		$key = strtolower( (string) $key );
		return preg_replace( '/[^a-z0-9_\-]/', '', $key );
	}
}

if ( ! function_exists( 'sanitize_textarea_field' ) ) {
	function sanitize_textarea_field( $value ) {
		return trim( strip_tags( (string) $value ) );
	}
}

if ( ! function_exists( 'wp_json_encode' ) ) {
	function wp_json_encode( $value ) {
		return json_encode( $value );
	}
}

if ( ! defined( 'NPCINK_TOOLBOX_DISABLE_RAW_RESPONSES' ) ) {
	define( 'NPCINK_TOOLBOX_DISABLE_RAW_RESPONSES', true );
}

$root = dirname( __DIR__ );
require_once $root . '/includes/Cloud_Error_Plain_Messages.php';
require_once $root . '/includes/Plugin.php';
require_once $root . '/includes/Settings.php';
require_once $root . '/tests/load-provider-client.php';
require_once $root . '/includes/Rest_Controller_Support.php';
require_once $root . '/includes/Rest_Surface_Bridges.php';
require_once $root . '/includes/Rest_Editor_Flow_Cache.php';
require_once $root . '/includes/Rest_Editor_Taxonomy_Shaping.php';
require_once $root . '/includes/Rest_Editor_Summary_Terms.php';
require_once $root . '/includes/Rest_Editor_Writing_Pack_Shaping.php';
require_once $root . '/includes/Rest_Editor_Progressive_Recommendations.php';
require_once $root . '/includes/Rest_Editor_Media_Alt.php';
require_once $root . '/includes/Rest_Editor_Internal_Links.php';
require_once $root . '/includes/Rest_Editor_Content_Support.php';
require_once $root . '/includes/Rest_Editor_Paragraph_Check.php';
require_once $root . '/includes/Rest_Editor_Audio_Text.php';
require_once $root . '/includes/Rest_Local_Admin_Consent.php';
require_once $root . '/includes/Rest_Media_Optimization_Bridges.php';
require_once $root . '/includes/Rest_Flow_Plan_Bridges.php';
require_once $root . '/includes/Rest_Media_Derivative_Previews.php';
require_once $root . '/includes/Rest_Site_Knowledge_Bridges.php';
require_once $root . '/includes/Rest_Web_Search_Bridges.php';
require_once $root . '/includes/Rest_Nightly_Inspection_Bridges.php';
require_once $root . '/includes/Insight_Pack_Answer_Guidance.php';
require_once $root . '/includes/Rest_Site_Ops_Insight_Bridges.php';
require_once $root . '/includes/Content_Structure_Insight_Builder.php';
require_once $root . '/includes/Page_Quality_Insight_Builder.php';
require_once $root . '/includes/Environment_Performance_Insight_Builder.php';
require_once $root . '/includes/Rest_Content_Structure_Insight_Bridges.php';
require_once $root . '/includes/Rest_Page_Quality_Insight_Bridges.php';
require_once $root . '/includes/Rest_Environment_Performance_Insight_Bridges.php';
require_once $root . '/includes/Rest_Controller.php';
require_once $root . '/includes/Site_Content_Answer.php';
require_once $root . '/includes/Abilities.php';
require_once $root . '/includes/Editor_Content_Support.php';

$fail = static function ( string $message ): void {
	fwrite( STDERR, '[fail] ' . $message . "\n" );
	exit( 1 );
};

$assert = static function ( bool $condition, string $message ) use ( $fail ): void {
	if ( ! $condition ) {
		$fail( $message );
	}

	echo '[ok] ' . $message . "\n";
};

$rest_controller = ( new ReflectionClass( \Npcink_Toolbox\Rest_Controller::class ) )->newInstanceWithoutConstructor();
$editor_service_for_urls = ( new ReflectionClass( \Npcink_Toolbox\Rest_Editor_Content_Support::class ) )->newInstanceWithoutConstructor();
$route_scope     = new ReflectionMethod( \Npcink_Toolbox\Rest_Controller::class, 'rest_route_scope' );
$route_scope->setAccessible( true );
$permission = new ReflectionMethod( \Npcink_Toolbox\Rest_Controller::class, 'permission' );
$permission->setAccessible( true );
$present_admin_ui = new ReflectionMethod( \Npcink_Toolbox\Rest_Controller::class, 'is_present_admin_ui_request' );
$present_admin_ui->setAccessible( true );

$assert( 'cap.toolbox.knowledge.search' === $route_scope->invoke( $rest_controller, '/site-knowledge/search' ), 'Site Knowledge search maps to the knowledge search scope.' );
$assert( 'cap.toolbox.nightly_inspection' === $route_scope->invoke( $rest_controller, '/nightly-inspection/cloud-batch/run_abc/result' ), 'Nightly dynamic result route maps to the nightly scope.' );
$assert( 'cap.toolbox.admin' === $route_scope->invoke( $rest_controller, '/strong-local-confirmation/media-derivative-backups/42' ), 'Retired media backup route falls back to the admin scope and is not registered.' );
$assert( 'cap.toolbox.admin' === $route_scope->invoke( $rest_controller, '/unexpected-route' ), 'Unknown REST route falls back to the admin scope.' );

$allowed = $permission->invoke( $rest_controller, new WP_REST_Request( '/npcink-toolbox/v1/site-knowledge/search' ) );
$denied  = $permission->invoke( $rest_controller, new WP_REST_Request( '/npcink-toolbox/v1/status' ) );
$assert( true === $allowed, 'REST host filter can grant the matching scoped route.' );
$assert( false === $denied, 'REST host filter does not grant a mismatched scoped route.' );

foreach ( array( '/media-optimization-batches', '/media-optimization-batches/current', '/media-optimization-batches/media_opt_abc/items/41/restore', '/media-backup-cleanup/preview', '/media-backup-cleanup/confirm' ) as $history_route ) {
	$assert( 'cap.toolbox.image_adoption' === $route_scope->invoke( $rest_controller, $history_route ), 'Historical media routes retain image adoption scope: ' . $history_route );
}
$local_request = static fn( array $headers ): WP_REST_Request => new WP_REST_Request( '/npcink-toolbox/v1/media-optimization-batches/media_opt_abc/items/41/restore', 'POST', $headers );
$_COOKIE[ LOGGED_IN_COOKIE ] = 'logged-in-session';
$assert( true === $present_admin_ui->invoke( $rest_controller, $local_request( array( 'X-WP-Nonce' => 'valid-rest-nonce', 'Origin' => 'https://example.test' ) ) ), 'Present-admin gate accepts a same-origin cookie-authenticated REST request with a valid nonce.' );
$assert( false === $present_admin_ui->invoke( $rest_controller, $local_request( array( 'Origin' => 'https://example.test' ) ) ), 'Present-admin gate rejects an application-password-style request without a REST nonce.' );
$assert( false === $present_admin_ui->invoke( $rest_controller, $local_request( array( 'X-WP-Nonce' => 'invalid', 'Origin' => 'https://example.test' ) ) ), 'Present-admin gate rejects an invalid REST nonce.' );
$assert( false === $present_admin_ui->invoke( $rest_controller, $local_request( array( 'X-WP-Nonce' => 'valid-rest-nonce', 'Origin' => 'https://external.test' ) ) ), 'Present-admin gate rejects a cross-origin request.' );
unset( $_COOKIE[ LOGGED_IN_COOKIE ] );
$assert( false === $present_admin_ui->invoke( $rest_controller, $local_request( array( 'X-WP-Nonce' => 'valid-rest-nonce', 'Origin' => 'https://example.test' ) ) ), 'Present-admin gate rejects a request without the logged-in cookie.' );

$rest_filter_call = $GLOBALS['npcink_toolbox_security_smoke_filters'][0] ?? array();
$assert(
	'npcink_toolbox_rest_permission' === (string) ( $rest_filter_call[0] ?? '' )
	&& $rest_filter_call[2] instanceof WP_REST_Request
	&& 'cap.toolbox.knowledge.search' === (string) ( $rest_filter_call[3] ?? '' )
	&& '/site-knowledge/search' === (string) ( $rest_filter_call[4] ?? '' ),
	'REST permission filter receives request, required scope, and normalized route.'
);

$abilities          = ( new ReflectionClass( \Npcink_Toolbox\Abilities::class ) )->newInstanceWithoutConstructor();
$ability_permission = new ReflectionMethod( \Npcink_Toolbox\Abilities::class, 'can_execute_ability' );
$ability_permission->setAccessible( true );
$assert( true === $ability_permission->invoke( $abilities, 'npcink-toolbox/search-image-source', 'cap.toolbox.image_source' ), 'Ability host filter can grant the matching ability scope.' );
$assert( false === $ability_permission->invoke( $abilities, 'npcink-toolbox/request-site-knowledge-sync', 'cap.toolbox.knowledge.sync' ), 'Ability host filter denies a mismatched ability scope.' );

$ability_filter_call = null;
foreach ( $GLOBALS['npcink_toolbox_security_smoke_filters'] as $filter_call ) {
	if ( 'npcink_toolbox_ability_permission' === (string) ( $filter_call[0] ?? '' ) ) {
		$ability_filter_call = $filter_call;
		break;
	}
}
$assert(
	is_array( $ability_filter_call )
	&& 'npcink-toolbox/search-image-source' === (string) ( $ability_filter_call[2] ?? '' )
	&& 'cap.toolbox.image_source' === (string) ( $ability_filter_call[3] ?? '' ),
	'Ability permission filter receives ability id and required scope.'
);

$settings     = new \Npcink_Toolbox\Settings();
$provider     = new \Npcink_Toolbox\Provider_Client( $settings );
$with_raw     = new ReflectionMethod( \Npcink_Toolbox\Provider_Client::class, 'with_optional_raw' );
$sanitize_raw = new ReflectionMethod( \Npcink_Toolbox\Provider_Client::class, 'sanitize_debug_payload' );
$with_raw->setAccessible( true );
$sanitize_raw->setAccessible( true );

$payload = $with_raw->invoke(
	$provider,
	array( 'status' => 'ok' ),
	array( 'message' => 'Bearer sk-testsecret1234567890' )
);
$assert( ! array_key_exists( 'raw', $payload ), 'Raw payloads are force-disabled by NPCINK_TOOLBOX_DISABLE_RAW_RESPONSES.' );
$assert( false === $settings->raw_responses_enabled(), 'The centralized settings policy honors the raw-response kill switch.' );

$editor_diagnostics = new ReflectionMethod( \Npcink_Toolbox\Editor_Content_Support::class, 'show_runtime_diagnostics' );
$editor_diagnostics->setAccessible( true );
$editor_support = new \Npcink_Toolbox\Editor_Content_Support( $settings );
$assert( false === $editor_diagnostics->invoke( $editor_support ), 'Editor diagnostics honor the centralized raw-response kill switch.' );

$redacted = $sanitize_raw->invoke(
	$provider,
	array(
		'note'       => 'Authorization header Bearer abcdefghijklmnopqrstuvwxyz123456',
		'diagnostic' => 'api_key=sk-abcdefghijklmnopqrstuvwxyz',
		'nested'     => array(
			'jwt' => 'aaaaaaaaaaaaaaaaaaaaaaaa.bbbbbbbbbbbbbbbb.cccccccccccccccc',
		),
	)
);
$encoded = wp_json_encode( $redacted );
$assert( is_string( $encoded ) && false === strpos( $encoded, 'abcdefghijklmnopqrstuvwxyz123456' ), 'Debug payload redacts bearer-shaped secrets in non-sensitive fields.' );
$assert( is_string( $encoded ) && false === strpos( $encoded, 'sk-abcdefghijklmnopqrstuvwxyz' ), 'Debug payload redacts API-key-shaped secrets in non-sensitive fields.' );
$assert( is_string( $encoded ) && false === strpos( $encoded, 'aaaaaaaaaaaaaaaaaaaaaaaa.bbbbbbbbbbbbbbbb.cccccccccccccccc' ), 'Debug payload redacts JWT-shaped strings.' );

$deep_redacted = $sanitize_raw->invoke(
	$provider,
	array(
		'level_1' => array(
			'level_2' => array(
				'level_3' => array(
					'level_4' => array(
						'level_5' => array(
							'message' => 'Bearer abcdefghijklmnopqrstuvwxyz123456',
						),
					),
				),
			),
		),
	)
);
$deep_encoded = wp_json_encode( $deep_redacted );
$assert( is_string( $deep_encoded ) && false === strpos( $deep_encoded, 'abcdefghijklmnopqrstuvwxyz123456' ), 'Debug payload redacts secrets at the maximum nesting depth.' );

$classify = new ReflectionMethod( \Npcink_Toolbox\Provider_Client::class, 'runtime_payload_data_classification' );
$storage  = new ReflectionMethod( \Npcink_Toolbox\Provider_Client::class, 'runtime_payload_storage_mode' );
$classify->setAccessible( true );
$storage->setAccessible( true );
$classification = $classify->invoke( $provider, array( 'content' => 'api_key=sk-abcdefghijklmnopqrstuvwxyz' ), 'public_site_content', array() );
$assert( 'secret' === $classification, 'Secret-shaped editor text is classified as secret before Cloud handoff.' );
$assert( 'no_store' === $storage->invoke( $provider, $classification ), 'Secret-shaped editor text forces no_store Cloud handling.' );
$requested_pii_secret = $classify->invoke(
	$provider,
	array( 'content' => 'api_key=sk-abcdefghijklmnopqrstuvwxyz' ),
	'public_site_content',
	array( 'runtime_data_classification' => 'pii' )
);
$assert( 'secret' === $requested_pii_secret, 'Detected secrets take priority over a caller-requested PII classification.' );

$deep_secret = 'api_key=sk-abcdefghijklmnopqrstuvwxyz';
for ( $depth = 0; $depth < 8; ++$depth ) {
	$deep_secret = array( 'nested' => $deep_secret );
}
$assert( 'secret' === $classify->invoke( $provider, $deep_secret, 'public_site_content', array() ), 'Uninspected payload data at the recursion budget fails closed as secret.' );
$assert( 'public_site_content' === $classify->invoke( $provider, array( 'quota' => 100 ), 'public_site_content', array() ), 'Non-secret operational metadata is not misclassified as a secret.' );

$public_host = new ReflectionMethod( \Npcink_Toolbox\Rest_Editor_Content_Support::class, 'editor_source_adaptation_host_is_public' );
$public_host->setAccessible( true );
$assert( false === $public_host->invoke( $editor_service_for_urls, '169.254.169.254' ), 'Source URL validation rejects link-local IP addresses.' );
$assert( false === $public_host->invoke( $editor_service_for_urls, '255.255.255.255' ), 'Source URL validation rejects reserved broadcast IP addresses.' );
$assert( false === $public_host->invoke( $editor_service_for_urls, '100.64.0.1' ), 'Source URL validation rejects shared CGNAT addresses.' );
$assert( false === $public_host->invoke( $editor_service_for_urls, '198.18.0.1' ), 'Source URL validation rejects benchmark network addresses.' );
$assert( false === $public_host->invoke( $editor_service_for_urls, '192.0.2.1' ), 'Source URL validation rejects documentation network addresses.' );
$assert( false === $public_host->invoke( $editor_service_for_urls, '::ffff:10.0.0.1' ), 'Source URL validation rechecks IPv4-mapped IPv6 private addresses.' );
$assert( true === $public_host->invoke( $editor_service_for_urls, '::ffff:93.184.216.34' ), 'Source URL validation permits an IPv4-mapped public address after rechecking it.' );
$assert( false === $public_host->invoke( $editor_service_for_urls, '2001:db8::1' ), 'Source URL validation rejects IPv6 documentation addresses.' );
$assert( true === $public_host->invoke( $editor_service_for_urls, '2606:4700:4700::1111' ), 'Source URL validation permits a global IPv6 address.' );
$assert( true === $public_host->invoke( $editor_service_for_urls, '93.184.216.34' ), 'Source URL validation permits a public IP address.' );

$provider_source_files = glob( $root . '/includes/*.php' );
$provider_source       = '';
foreach ( $provider_source_files as $provider_source_file ) {
	$provider_source .= "\n" . (string) file_get_contents( $provider_source_file );
}
$rest_controller_files = array( 'Rest_Controller.php', 'Rest_Nightly_Inspection_Bridges.php', 'Rest_Controller_Support.php', 'Rest_Web_Search_Bridges.php', 'Rest_Site_Knowledge_Bridges.php', 'Rest_Site_Ops_Insight_Bridges.php', 'Rest_Media_Derivative_Previews.php', 'Rest_Flow_Plan_Bridges.php', 'Rest_Media_Optimization_Bridges.php', 'Rest_Surface_Bridges.php', 'Rest_Local_Admin_Consent.php', 'Rest_Editor_Flow_Cache.php', 'Rest_Editor_Content_Support.php', 'Rest_Editor_Taxonomy_Shaping.php', 'Rest_Editor_Summary_Terms.php', 'Rest_Editor_Writing_Pack_Shaping.php', 'Rest_Editor_Progressive_Recommendations.php', 'Rest_Editor_Media_Alt.php', 'Rest_Editor_Paragraph_Check.php', 'Rest_Editor_Audio_Text.php' );
$rest_source     = '';
foreach ( $rest_controller_files as $rest_controller_file_index => $rest_controller_file ) {
	$rest_source .= ( 0 === $rest_controller_file_index ? '' : "\n" ) . (string) file_get_contents( $root . '/includes/' . $rest_controller_file );
}
$assert( false === strpos( $provider_source, "settings->get( 'include_raw_responses' )" ), 'Provider normalizers cannot bypass the centralized raw-response policy.' );
$assert( false !== strpos( $rest_source, 'wp_http_validate_url' ) && false !== strpos( $rest_source, '$safe_port' ) && false !== strpos( $rest_source, '100.64.0.0/10' ) && false !== strpos( $rest_source, '2001:db8::/32' ) && false !== strpos( $rest_source, 'Cloud Addon owns fetch-time DNS and redirect validation' ), 'External source URLs reject literal special-purpose addresses and non-standard ports while Cloud Addon owns fetch-time DNS validation.' );

echo "Security permission/debug smoke: ok\n";
