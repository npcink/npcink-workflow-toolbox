<?php
/** Offline joint check. Run with paths to local Addon and Toolkit checkouts. */
use Npcink_Toolbox\Public_Site_Info as Grants;
use Npcink_Toolbox\Smart_Ask_Evidence as Evidence;
use Npcink_Cloud_Public_Site_Info as Profile;
if ( 'cli' !== PHP_SAPI || 3 !== $argc ) { exit( 1 ); }
define( 'ABSPATH', __DIR__ );
define( 'NPCINK_TOOLBOX_SMART_ASK_EVIDENCE_PILOT', true );
define( 'NPCINK_WORKSPACE_READONLY_PILOT', true );
require $argv[1] . '/includes/class-cloud-wordpress-ai-workspace-model.php';
require $argv[2] . '/includes/Packages/Read_Definitions/Public_Static_Text.php';
require $argv[2] . '/includes/Packages/Read_Definitions/Smart_Ask_Projection.php';
foreach ( array( 'Article_Credential_Rules', 'Public_Article_Grants', 'Public_Site_Info', 'Smart_Ask_Evidence' ) as $file ) { require dirname( __DIR__ ) . '/includes/' . $file . '.php'; }
function verify( $ok, $why ) { if ( ! $ok ) { throw new RuntimeException( $why ); } }
function wp_get_environment_type() { return 'development'; }
function current_user_can( $cap ) { return $GLOBALS['admin']; }
function wp_specialchars_decode( $text, $flags ) { return htmlspecialchars_decode( $text, $flags ); }
function get_option( $key, $default = false ) { return $GLOBALS['options'][ $key ] ?? $default; }
function maybe_unserialize( $raw ) { return @unserialize( $raw, array( 'allowed_classes' => false ) ); }
// Normal writes populate both views. A second worker changes storage only.
$wpdb = new class {
	public $options = 'wp_7_options';
	public $last_error = '';
	public function prepare( $sql, $key ) {
		verify( str_contains( $sql, 'FROM wp_7_options WHERE option_name = %s' ) && Grants::OPTION === $key, 'Current site and grant option only' );
		return $sql;
	}
	public function get_var( $sql ) {
		$this->last_error = $GLOBALS['storage']['error'] ?? '';
		return isset( $GLOBALS['storage'] ) ? $GLOBALS['storage']['raw'] : serialize( get_option( Grants::OPTION ) );
	}
};
function home_url( $path = '' ) { return 'https://library.example' . $path; }
function trailingslashit( $str ) { return rtrim( $str, '/' ) . '/'; }
function get_locale() { return 'zh_CN'; }
function wp_json_encode( $value, $flags = 0 ) { return json_encode( $value, $flags ); }
function add_action( ...$args ) {}
function add_filter( $key, $callback, ...$args ) { $GLOBALS['hooks'][ $key ] = $callback; }
function has_filter( $key ) { return isset( $GLOBALS['hooks'][ $key ] ); }
function apply_filters( $key, $default, ...$args ) {
	$result = $GLOBALS['hooks'][ $key ]( $default, ...$args );
	if ( isset( $GLOBALS['during_projection'] ) ) { $GLOBALS['storage'] = $GLOBALS['during_projection']; }
	return $result;
}
function sanitize_text_field( $value ) { return trim( strip_tags( $value ) ); }
function rest_validate_value_from_schema( $value, $schema, $key ) { return ! isset( $schema['enum'] ) || in_array( $value, $schema['enum'], true ); }
function wp_get_abilities() { return $GLOBALS['registered'] ?? array( $GLOBALS['ability'] ); }
function get_current_blog_id() { return 1; }
function get_current_user_id() { return 1; }
function wp_salt( $key ) { return 'fixture'; }
function sanitize_textarea_field( $value ) { return $value; }
function current_datetime() { return new DateTimeImmutable(); }
function wp_generate_uuid4() { return 'local'; }
function is_wp_error( $value ) { return $value instanceof WP_Error; }
function add_settings_error( ...$args ) { $GLOBALS['errors'][] = $args; }
function settings_fields( $group ) { verify( Grants::OPTION === $group, 'Dedicated settings group' ); }
function esc_attr( $s ) { return htmlspecialchars( $s ); }
function esc_html( $s ) { return htmlspecialchars( $s ); }
function esc_html_e( $s ) { echo esc_html( $s ); }
function checked( $value, $saved ) { if ( $value === $saved ) { echo 'checked'; } }
function submit_button( $label ) { echo '<button>' . esc_html( $label ) . '</button>'; }
function render_grants() { ob_start(); Grants::render(); return ob_get_clean(); }
function __( $text ) { return $text; }
class WP_Error { public function __construct( ...$args ) {} }
class Npcink_Cloud_Addon_Settings {
	public static function is_wordpress_ai_connector_enabled() { return $GLOBALS['connected']; }
	public static function get_settings() { return array( 'site_id' => 'test', 'base_url' => 'https://cloud.example', 'key_id' => $GLOBALS['key'] ); }
}
class Npcink_Cloud_Runtime_Client_Factory {
	public static function configured() { return new self(); }
	public function execute_runtime( $payload ) {
		$GLOBALS['sent'][] = $payload['input'];
		if ( isset( $GLOBALS['before_read'] ) ) { $GLOBALS['storage'] = $GLOBALS['before_read']; }
		if ( isset( $GLOBALS['replay'] ) ) {
			$message = ( $GLOBALS['replay'] )( count( $GLOBALS['sent'] ), $payload['input'] );
			return array( 'data' => array( 'run_id' => 'run_1', 'status' => 'completed', 'result' => array( 'messages' => array( $message ) ) ) );
		}
		if ( isset( $GLOBALS['registered'] ) && 1 === count( $GLOBALS['sent'] ) ) {
			$discover = array( 'type' => 'function', 'id' => 'call1', 'function' => array( 'name' => 'discover_tools', 'arguments' => '{"domain":"site"}' ) );
			return array( 'data' => array( 'run_id' => 'run_1', 'status' => 'completed', 'result' => array( 'messages' => array( array( 'tool_calls' => array( $discover ) ) ) ) ) );
		}
		if ( count( $GLOBALS['sent'] ) > 1 ) { return array( 'data' => array( 'run_id' => 'run_2', 'status' => 'completed', 'result' => array( 'messages' => array( array( 'content' => 'Libraries' ) ) ) ) ); }
		$call = array( 'type' => 'function', 'id' => 'call1', 'function' => array( 'name' => 'site_info', 'arguments' => '{"field":"profile"}' ) );
		return array( 'data' => array( 'run_id' => 'run_1', 'status' => 'completed', 'result' => array( 'messages' => array( array( 'tool_calls' => array( $call, array( 'id' => 'call2' ) + $call ) ) ) ) ) );
	}
}
$ability = new class {
	public int $reads = 0;
	public function get_name() { return 'npcink-abilities-toolkit/site-info'; }
	public function get_meta() { return array( 'annotations' => array( 'readonly' => true ), 'npcink' => array( 'risk_level' => 'read' ) ); }
	public function get_input_schema() { return array(); }
	public function get_output_schema() { return array(); }
	public function check_permissions( $args ) { return true; }
	public function execute( $args ) {
		++$this->reads;
		return array( 'home_url' => home_url(), 'name' => get_option( 'blogname' ), 'description' => get_option( 'blogdescription' ), 'language' => get_locale(), 'theme' => 'PRIVATE' );
	}
};
$admin = $connected = true;
$key = 'current';
$options = array( 'blog_public' => '1', 'blogname' => 'Books &amp; Maps', 'blogdescription' => 'Libraries', 'date_format' => 'Y-m-d', 'time_format' => 'H:i' );
Grants::register();
$facts = Profile::current();
$revision = Profile::revision( $facts );
$workspace = static fn() => Profile::project( 'workspace', $facts + array( 'home_url' => home_url( '/' ) ) );
verify( ! $workspace() && ! Grants::smart_revision(), 'No inherited grant' );
$options[ Grants::OPTION ] = Grants::sanitize( array( 'workspace' => $revision ) );
$html = render_grants();
verify( 4 === substr_count( $html, 'type="checkbox"' ) && 1 === substr_count( $html, ' checked' ) && str_contains( $html, 'Books &amp; Maps' ), 'Review exact values and saved destination' );
verify( $facts === $workspace() && ! Grants::smart_revision(), 'Workspace grant independent' );
$options[ Grants::OPTION ] = Grants::sanitize( array( 'smart_ask' => $revision ) );
verify( ! $workspace() && Grants::smart_revision() === $revision, 'Smart Ask grant independent' );
$options[ Grants::OPTION ] = Grants::sanitize( array( 'workspace' => $revision, 'smart_ask' => $revision ) );
$sent = array();
$answer = Evidence::answer( array( 'Who is this site for?' ) );
verify( 2 === count( $sent ) && 1 === $ability->reads, 'One site read and one follow-up' );
verify( ! str_contains( json_encode( $sent[0] ), 'Libraries' ) && str_contains( json_encode( $sent[0]['tools'] ), 'profile' ), 'Discoverable, not injected' );
verify( 'Libraries' === ( $answer['message'] ?? '' ) && str_contains( $sent[1]['messages'][4]['content'], 'duplicate' ), 'Follow-up answer and duplicate receipt' );
$read = json_decode( $sent[1]['messages'][3]['content'], true );
verify( $read['data'] == $workspace() && 5 === count( $read['data'] ) && ! str_contains( json_encode( $sent ), 'PRIVATE' ), 'Both tools see same five facts' );
$denials = array(
	array( 'raw' => serialize( array() ) ),
	array( 'raw' => null ),
	array( 'raw' => 'not serialized' ),
	array( 'raw' => serialize( array( 'smart_ask' => 'other', 'workspace' => 'other' ) ) ),
	array( 'raw' => serialize( $options[ Grants::OPTION ] ), 'error' => 'failed' ),
);
foreach ( $denials as $denial ) {
	foreach ( array( 'during_projection' => 1, 'before_read' => 0 ) as $stage => $expected_reads ) {
		$GLOBALS[ $stage ] = $denial;
		$sent = array();
		$before = $ability->reads;
		$result = Evidence::answer( array( 'Who is this site for?' ) );
		verify( is_wp_error( $result ) && 1 === count( $sent ) && ! str_contains( json_encode( $sent ), 'Libraries' ) && $before + $expected_reads === $ability->reads, 'No protected delivery or retry: ' . $stage );
		verify( ! $workspace() && ! Grants::smart_revision() && $revision === get_option( Grants::OPTION )['smart_ask'], 'Storage overrides stale request cache on both hosts' );
		unset( $GLOBALS[ $stage ], $storage );
	}
}
$options['blogdescription'] = 'New';
verify( str_contains( render_grants(), 'Paused permissions:' ), 'Stale review shown' );
verify( ! $workspace() && ! Grants::smart_revision() && ! Grants::sanitize( array( 'workspace' => $revision ) ), 'Changed values and stale form rejected' );
$options['blogdescription'] = 'Libraries';
$key = 'other';
verify( ! $workspace() && ! Grants::smart_revision(), 'No transfer across connections' );
$key = 'current';
foreach ( array( 'connected', 'admin' ) as $flag ) {
	$GLOBALS[ $flag ] = false;
	verify( ! $workspace() && ! Grants::smart_revision(), 'Revocation stops both tools' );
	$GLOBALS[ $flag ] = true;
}
$options[ Grants::OPTION ] = Grants::sanitize( array( 'save' => '1' ) );
verify( ! $workspace() && ! Grants::smart_revision(), 'Uncheck both' );
class Npcink_Cloud_WordPress_AI_Connector {
	public static function using_workspace_model() { return $GLOBALS['turn']; }
	public static function in_workspace_turn() { return $GLOBALS['turn']; }
	public static function is_model_available( $id ) { return $GLOBALS['connected']; }
}
class Npcink_Cloud_WordPress_AI_Workspace_Local_Config {
	public static function transport() { return array(); }
}
$turn = true;
$allowed = static fn() => apply_filters( 'npcink_workspace_post_relations_allowed', false );
verify( ! $allowed() && preg_match( '/\[workspace_relations\]" value="([a-f0-9]{64})"/', render_grants(), $matches ), 'Separate unchecked review for public assignments' );
verify( ! Grants::sanitize( array( 'workspace_relations' => $revision ) ), 'Profile approval cannot substitute for membership' );
$options[ Grants::OPTION ] = Grants::sanitize( array( 'workspace_relations' => $matches[1] ) );
verify( $allowed() && ! $workspace() && ! Grants::smart_revision(), 'Relations alone do not grant profile access' );
$identifiers = static fn( $reading = true ) => apply_filters( 'npcink_workspace_identifiers_allowed', false, $reading );
verify( ! $identifiers( false ) && preg_match( '/\[workspace_identifiers\]" value="([a-f0-9]{64})"/', render_grants(), $ids ), 'Relations do not authorize structure' );
verify( ! Grants::sanitize( array( 'workspace_identifiers' => $matches[1] ) ) && ! Grants::sanitize( array( 'workspace_identifiers' => $revision ) ), 'No reused grant' );
$relations_only = $options[ Grants::OPTION ];
$options[ Grants::OPTION ] += Grants::sanitize( array( 'workspace' => $revision, 'smart_ask' => $revision, 'workspace_identifiers' => $ids[1] ) );
$options['blogdescription'] = 'New';
$html = render_grants();
verify( str_contains( $html, 'Paused permissions: Workspace site details, Smart Ask site details' ) && str_contains( $html, 'resume automatically' ) && str_contains( $html, 'unchecked and save' ) && 2 === substr_count( $html, ' checked' ), 'Mixed grants identify only paused profiles and explain restoration and revocation' );
verify( ! $workspace() && ! Grants::smart_revision() && $allowed() && $identifiers(), 'Relations and identifiers stay authorized' );
$options['blogdescription'] = 'Libraries';
verify( $workspace() && Grants::smart_revision() && ! str_contains( render_grants(), 'Paused permissions:' ), 'Exact restoration resumes unchanged grants without saving' );
$options['blogdescription'] = 'New';
$options[ Grants::OPTION ] = Grants::sanitize( $relations_only );
$options['blogdescription'] = 'Libraries';
verify( ! $workspace() && ! Grants::smart_revision() && ! $identifiers() && $allowed(), 'Saving only the checked grant prevents automatic restoration of unchecked grants' );
$key = 'other';
verify( ! $allowed(), 'No approval transfer to another connection' );
$key = 'current';
$turn = false;
verify( ! $allowed() && apply_filters( 'npcink_workspace_post_relations_allowed', false, false ), 'Schema discovery before the turn is not read permission' );
$turn = true;
require $argv[2] . '/includes/Integration/Workspace_Public_Read_Policy.php';
require $argv[2] . '/includes/Integration/Workspace_Readonly.php';
function wp_has_ability( $name ) { return isset( $GLOBALS['registry'][ $name ] ); }
function wp_get_ability( $name ) { return $GLOBALS['registry'][ $name ]; }
function wp_register_ability( $name, $args ) { return $GLOBALS['registry'][ $name ] = new class( $args ) {
	public function __construct( public array $args ) {}
	public function get_input_schema() { return $this->args['input_schema']; }
	public function get_description() { return $this->args['description']; }
	public function execute( $input ) { return ( $this->args['execute_callback'] )( $input ); }
}; }
function get_taxonomy( $name ) { return (object) array( 'public' => true, 'cap' => (object) array( 'manage_terms' => 'manage_categories' ) ); }
class WP_Post {
	public $ID, $post_type, $post_title, $post_date, $post_modified, $post_status, $post_password;
}
function get_permalink( $post ) { return home_url( '/?p=' . $post->ID ); }
function wp_strip_all_tags( $text ) { return strip_tags( $text ); }
function rest_url( $path ) { return home_url( '/' . $path ); }
function add_query_arg( $args, $url ) { return $url; }
function wp_safe_remote_get( $url, $options ) {
	$GLOBALS['visitor_reads'][] = $url;
	return (int) basename( $url );
}
function wp_remote_retrieve_response_code( $id ) { return 200; }
function wp_remote_retrieve_body( $id ) { return json_encode( array( 'id' => $id, 'content' => array( 'protected' => false, 'rendered' => '<p>Visitor ' . $id . '</p>' ) ) ); }
function get_post( $id ) {
	if ( isset( $GLOBALS['fixture_posts'][ $id ] ) ) { return $GLOBALS['fixture_posts'][ $id ]; }
	$post = new WP_Post();
	foreach ( array( 'ID' => $id, 'post_type' => 'post', 'post_title' => 'Archive', 'post_date' => '2026-12-01', 'post_modified' => '2026-12-01', 'post_status' => 'publish', 'post_password' => '' ) as $key => $value ) { $post->$key = $value; }
	$GLOBALS['fixture_posts'][ $id ] = $post;
	return $post;
}
function get_post_type( $id ) { return 'post'; }
function is_post_publicly_viewable( $post ) { return true; }
function get_the_terms( $id, $type ) { return array( (object) array( 'term_id' => 2, 'name' => 'category' === $type ? 'History' : 'Maps' ) ); }
function wp_html_excerpt( $text, $max, $more ) { return $text; }
$registry['npcink-abilities-toolkit/list-posts'] = new class {
	public int $reads = 0;
	public function get_meta_item( $key ) { return array( 'readonly' => true, 'destructive' => false ); }
	public function get_name() { return 'npcink-abilities-toolkit/list-posts'; }
	public function validate_input( $args ) { return true; }
	public function check_permissions( $args ) { return true; }
	public function execute( $args ) { ++$this->reads; return $GLOBALS['list_fixture'] ?? array( 'total' => 1, 'items' => array( array( 'id' => 1, 'author' => 'PRIVATE' ) ) ); }
};
$list_source = $registry['npcink-abilities-toolkit/list-posts'];
$pilot = new \Npcink_Abilities_Toolkit\Integration\Workspace_Readonly( static fn( $name, $ability ) => $ability === $list_source );
$pilot->boot();
$pilot->register();
$name = 'npcink-workspace/list-posts';
$args = array( 'membership' => 'categories,tags', 'date_after' => '2026-12-01' );
$data = wp_get_ability( $name )->execute( $args );
$project = static fn() => Npcink_Cloud_Workspace_Batch::project( $name, array( 'wp_tool_result' => array( 'ability' => $name, 'status' => 'success', 'data' => $data ) ), $args );
$row = $project()['wp_tool_result']['data']['items'][0];
verify( array( 'History' ) === $row['categories'] && array( 'Maps' ) === $row['tags'] && ! isset( $row['author'] ), 'Toolbox consent, Toolkit result and real Addon projection agree' );
foreach ( $denials as $storage ) {
	if ( isset( $storage['error'] ) ) { $storage['raw'] = serialize( $options[ Grants::OPTION ] ); }
	verify( null === $project() && 1 === $registry['npcink-abilities-toolkit/list-posts']->reads, 'Stale Workspace grant cannot deliver or retry' );
}
unset( $storage );
$options[ Grants::OPTION ] = Grants::sanitize( array( 'save' => '1' ) );
verify( null === $project() && 1 === $registry['npcink-abilities-toolkit/list-posts']->reads, 'Withdrawal blocks the same result without rereading' );
// Body permission is independent of relation consent. Two same-title rows cannot be joined by title.
verify( null === apply_filters( 'npcink_workspace_listed_post_ids', null, $args, $data ), 'No reading pilot, no IDs' );
define( 'NPCINK_WORKSPACE_PUBLIC_READS', true );
apply_filters( 'wpai_workspace_tool_candidates', array() );
$list_fixture = array( 'total' => 2, 'items' => array( array( 'id' => 2 ), array( 'id' => 1 ) ) );
$filters = array( 'date_after' => '2026-11-01' );
$listed = wp_get_ability( $name )->execute( $filters );
$policy = apply_filters( 'npcink_workspace_public_read_policy', null );
$body = 'ai/read-content-bodies';
$selection = array( 'ids' => array( 1 ) );
$attach = static fn( $input, $result ) => Npcink_Cloud_Workspace_Public_Reads::listed( $input, $result, $result['items'] );
verify( ! $policy->allows( $body, $selection ) && null === $attach( array(), $listed ) && null === $attach( $filters, $listed + array( 'forged' => true ) ), 'Raw lists and mismatched receipts cannot authorize a read' );
$items = $attach( $filters, $listed );
verify( array( 2, 1 ) === array_column( $items, 'id' ) && home_url( '/?p=1' ) === $items[1]['link'] && empty( $visitor_reads ), 'Preserve order and links without fetching text' );
verify( $policy->allows( $body, $selection ) && ! $policy->allows( $body, array( 'ids' => array( 3 ) ) ), 'Only listed IDs work' );
$read = Npcink_Cloud_Workspace_Public_Reads::project( $body, array( 'posts' => array( array( 'id' => 1, 'content' => 'PRIVATE' ) ) ) );
verify( 'Visitor 1' === $read['posts'][0]['content'] && 1 === count( $visitor_reads ) && 2 === $registry['npcink-abilities-toolkit/list-posts']->reads, 'One new list, zero searches, one selected anonymous body' );
get_post( 1 )->post_password = 'locked';
verify( ! $policy->allows( $body, $selection ) && null === $attach( $filters, $listed ), 'New password revokes list and read' );
get_post( 1 )->post_password = '';
apply_filters( 'wpai_workspace_tool_candidates', array() );
verify( ! $policy->allows( $body, $selection ) && null === $attach( $filters, $listed ), 'A new selector cannot reuse list or IDs' );
// Only the intersection of available abilities and the shared contract belongs in discovery.
define( 'NPCINK_TOOLBOX_SMART_ASK_DISCOVERY_PILOT', true );
$sources = \Npcink_Abilities_Toolkit\Packages\Read_Definitions\Smart_Ask_Projection::public_identifier_sources();
foreach ( array( array_slice( $sources, 0, 1 ), $sources ) as $available ) {
	$sent = $registered = $aliases = array();
	foreach ( $available as $source ) {
		$registered[] = new class( $source ) {
			public function __construct( private string $name ) {}
			public function get_name() { return $this->name; }
			public function get_meta() { return array( 'annotations' => array( 'readonly' => true ), 'npcink' => array( 'risk_level' => 'read' ) ); }
		};
		$aliases[] = str_replace( '-', '_', explode( '/', $source )[1] );
	}
	Evidence::answer( array( 'What public content structures are available?' ) );
	verify( 2 === count( $sent ) && array( 'discover_tools' ) === array_column( array_column( $sent[0]['tools'], 'function' ), 'name' ), 'Only discovery before selecting the site group' );
	verify( $aliases === array_column( array_column( $sent[1]['tools'], 'function' ), 'name' ), 'One or both registered sources appear without executing a read' );
}
// A real form value must reach the shared wrapper, including revocation before transport.
$grant = array( 'workspace_identifiers' => $ids[1] );
$options[ Grants::OPTION ] = Grants::sanitize( $grant );
verify( $identifiers() && ! $allowed() && ! $workspace() && ! Grants::smart_revision(), 'Identifiers alone grant no other permission' );
$key = 'changed';
verify( ! $identifiers( false ) && ! Grants::sanitize( $grant ) && str_contains( render_grants(), 'Paused permissions: Workspace content type and taxonomy identifiers' ), 'Destination change invalidates the saved and pending grant' );
$key = 'current';
foreach ( array( 'connected', 'admin' ) as $flag ) {
	$GLOBALS[ $flag ] = false;
	verify( ! $identifiers( false ), 'Authorization requires admin and connection' );
	$GLOBALS[ $flag ] = true;
}
$options['blog_public'] = '0';
verify( ! $identifiers(), 'Private site' );
$options['blog_public'] = '1';
$turn = false;
$source = $registry['npcink-abilities-toolkit/list-post-types'] = new class {
	public int $reads = 0;
	public function get_meta_item( $key ) { return array( 'readonly' => true, 'destructive' => false ); }
	public function prepare_input( $v ) { return $v; }
	public function validate_input( $v ) { return true; }
	public function check_permissions( $v ) { return true; }
	public function get_output_schema() { return array(); }
	public function execute( $v ) { ++$this->reads; return array( 'total' => 1, 'items' => array( array( 'public' => true, 'post_type' => 'book' ) ) ); }
};
$pilot = new \Npcink_Abilities_Toolkit\Integration\Workspace_Readonly( static fn( $name, $ability ) => $ability === $source );
$pilot->boot();
$pilot->register();
$name = Npcink_Cloud_Workspace_Batch::IDENTIFIERS;
verify( isset( apply_filters( 'wpai_workspace_tool_candidates', array() )[ $name ] ) && ! $identifiers() && ! Npcink_Cloud_Workspace_Batch::identifier_tool(), 'Discovery is not execution' );
$args = array( 'selection' => 'list-post-types:include_builtin=false' );
verify( is_wp_error( wp_get_ability( $name )->execute( $args ) ) && ! $source->reads, 'No selected model, no read' );
$turn = true;
$data = Npcink_Cloud_Workspace_Batch::identifier_tool()->execute( $args );
$send = static fn() => Npcink_Cloud_Workspace_Batch::project( $name, array( 'wp_tool_result' => array( 'ability' => $name, 'status' => 'success', 'data' => $data ) ), $args );
verify( array( 'book' ) === $send()['wp_tool_result']['data']['names'] && 1 === $source->reads, 'One selected read, no repeated query' );
foreach ( $denials as $storage ) {
	if ( isset( $storage['error'] ) ) { $storage['raw'] = serialize( $options[ Grants::OPTION ] ); }
	verify( null === $send() && 1 === $source->reads, 'Stale Workspace grant cannot deliver or retry' );
}
unset( $storage );
$options[ Grants::OPTION ] = Grants::sanitize( array( 'save' => '1' ) );
verify( null === $send() && ! isset( apply_filters( 'wpai_workspace_tool_candidates', array() )[ $name ] ) && 1 === $source->reads, 'Withdrawal stops pending delivery and new discovery' );
// Same three selected posts through both hosts. Registry callbacks stand in for WordPress.
require $argv[2] . '/includes/Packages/Read_Definitions/Smart_Ask_Window.php';
define( 'NPCINK_TOOLBOX_SMART_ASK_PUBLIC_TEXT_PILOT', true );
define( 'NPCINK_TOOLBOX_SMART_ASK_QUERY_PILOT', true );
class FixtureOwner {
	public static function instance() { return new self(); }
	public function owns_read( $name, $ability ) { return ( $GLOBALS['owned'][ $name ] ?? null ) === $ability; }
}
class_alias( FixtureOwner::class, 'Npcink_Abilities_Toolkit\Plugin' );
class FixtureChecklist {
	public int $reads = 0;
	public function __construct( private string $name ) {}
	public function get_name() { return $this->name; }
	public function get_meta_item( $key ) { return array( 'readonly' => true, 'destructive' => false ); }
	public function get_meta() { return array( 'annotations' => $this->get_meta_item( 'annotations' ), 'npcink' => array( 'risk_level' => 'read' ) ); }
	public function get_input_schema() { return array(); }
	public function get_output_schema() { return array(); }
	public function validate_input( $args ) { return true; }
	public function check_permissions( $args ) {
		if ( isset( $GLOBALS['checks_left'] ) && isset( $args['post_ids'] ) ) {
			return 0 < $GLOBALS['checks_left']--;
		}
		return true;
	}
	public function execute( $input ) {
		++$this->reads;
		if ( str_ends_with( $this->name, '/list-posts' ) ) {
			return array( 'total' => 3, 'items' => array_map( static fn( $id ) => compact( 'id' ), array( 11, 12, 13 ) ) );
		}
		if ( isset( $input['post_id'] ) ) {
			return array( 'success' => true, 'data' => array( 'publishing_checklist' => array(
				'post_id' => $input['post_id'], 'checks' => array( array( 'key' => 'categories', 'status' => 'warning' ) ),
			) ) );
		}
		verify( array( 11, 12, 13 ) === $input['post_ids'], 'Only listed posts, once each' );
		$items = array();
		foreach ( $input['post_ids'] as $id ) {
			$items[] = array( 'post_id' => $id, 'summary' => 'PRIVATE', 'check_statuses' => array(
				'excerpt' => 'warning', 'featured_media' => 'pass', 'categories' => array( 11 => 'pass', 12 => 'fail', 13 => 'warning' )[ $id ],
			) );
		}
		return array( 'success' => true, 'data' => array( 'total' => 3, 'items' => $items ) );
	}
}
$registry = $owned = array();
foreach ( array( 'list-posts', 'get-article-publish-preflight-context', 'get-bulk-publishing-checklist' ) as $suffix ) {
	$name = 'npcink-abilities-toolkit/' . $suffix;
	$owned[ $name ] = $registry[ $name ] = new FixtureChecklist( $name );
}
$registered = array_values( $owned );
[ $listing, $single, $bulk ] = $registered;
$pilot = new \Npcink_Abilities_Toolkit\Integration\Workspace_Readonly( Closure::fromCallable( array( new FixtureOwner(), 'owns_read' ) ) );
$pilot->boot();
$pilot->register();
apply_filters( 'wpai_workspace_tool_candidates', array() );
$question = '最近发布的三篇文章有哪些缺少摘要、特色图片或分类？';
$list_args = array( 'per_page' => 3, 'orderby' => 'date', 'order' => 'DESC' );
$page = wp_get_ability( 'npcink-workspace/list-posts' )->execute( $list_args );
$refs = array_column( $page['items'], 'reference' );
$args = array( 'references' => implode( ',', $refs ) );
$name = 'npcink-workspace/check-post';
$tool = wp_get_ability( $name );
verify( isset( $tool->get_input_schema()['properties']['references'] ) && 3 === count( $refs ), 'Plural checks discoverable' );
foreach ( array( array( 'references' => '11' ), array( 'references' => implode( ',', array_merge( $refs, $refs ) ) ), array( 'references' => $refs[0] . ',' . $refs[0] ), $args + array( 'reference' => $refs[0] ), $args + array( 'fields' => 'title' ) ) as $bad ) {
	verify( is_wp_error( $tool->execute( $bad ) ) && ! $bulk->reads, 'Reject invalid scope before reading' );
}
$data = $tool->execute( $args );
$send = static fn( $value ) => Npcink_Cloud_Workspace_Batch::project( $name, array( 'wp_tool_result' => array( 'ability' => $name, 'status' => 'success', 'data' => $value ) ), $args );
verify( 1 === $listing->reads && 1 === $bulk->reads && ! $single->reads && $data === $send( $data )['wp_tool_result']['data'], 'Two Workspace reads, no single preflight' );
verify( array( true, false ) === array_column( array_column( $data['items'], 'categories' ), 'assigned' ) && array( 'categories' ) === $data['items'][2]['unavailable_fields'] && ! str_contains( json_encode( $data ), 'PRIVATE' ), 'Unknown is not absent' );
verify( null === $send( array( 'items' => array_reverse( $data['items'] ) ) ), 'Reject altered receipt' );
get_post( 13 )->post_password = 'protected';
verify( null === $send( $data ) && is_wp_error( $tool->execute( $args ) ), 'Revoke before delivery' );
get_post( 13 )->post_password = '';
apply_filters( 'wpai_workspace_tool_candidates', array() );
verify( null === $send( $data ) && is_wp_error( $tool->execute( $args ) ) && 1 === $bulk->reads, 'Reset drops all handles' );
$sent = array();
$replay = static function ( $round, $input ) use ( $list_args ) {
	$call = static fn( $id, $name, $args ) => array( 'type' => 'function', 'id' => $id, 'function' => array( 'name' => $name, 'arguments' => json_encode( $args ) ) );
	if ( 1 === $round ) {
		return array( 'tool_calls' => array( $call( 'list', 'list_posts', $list_args + array( 'post_type' => 'post' ) ), $call( 'load', 'discover_tools', array( 'domain' => 'content' ) ) ) );
	}
	if ( 2 === $round ) {
		foreach ( $input['messages'] as $row ) {
			if ( 'list' === ( $row['tool_call_id'] ?? '' ) ) {
				$refs = array_column( json_decode( $row['content'], true )['data']['items'], 'reference' );
				return array( 'tool_calls' => array( $call( 'check', 'get_article_publish_preflight_context', array( 'references' => implode( ',', $refs ) ) ) ) );
			}
		}
	}
	return array( 'content' => '第三篇分类无法确认。' );
};
Evidence::answer( array( $question ) );
verify( 3 === count( $sent ) && 2 === $listing->reads && 2 === $bulk->reads && ! $single->reads, 'Smart Ask: list, discovery, one batch' );
$last = end( $sent[2]['messages'] );
$observation = json_decode( $last['content'], true );
verify( 'partial' === $observation['coverage'] && ! str_contains( json_encode( $sent ), 'PRIVATE' ), 'Partial batch reported without raw details' );
foreach ( $observation['data']['items'] as $i => $row ) {
	verify( array_diff_key( $row, array( 'reference' => true ) ) === array_diff_key( $data['items'][ $i ], array( 'reference' => true ) ), 'Same evidence across hosts' );
}
// The third permission check is immediately before model dispatch, after a valid projection.
$checks_left = 2;
$sent = array();
Evidence::answer( array( $question ) );
verify( -1 === $checks_left && 2 === count( $sent ) && 3 === $bulk->reads, 'Revocation stops the pending batch, without repeating the read' );
// A last-round recheck of a field already reported unknown must not lose the other facts.
unset( $checks_left );
$sent = array();
$initial = $replay;
$replay = static function ( $round, $input ) use ( $initial ) {
	if ( 3 === $round ) {
		$GLOBALS['repeat_ref'] = json_decode( end( $input['messages'] )['content'], true )['data']['items'][2]['reference'];
		$name = 'list_posts';
		$args = array( 'post_type' => 'post', 'fields' => 'title,categories', 'per_page' => 1 );
	} elseif ( 4 === $round ) {
		$name = 'get_article_publish_preflight_context';
		$args = array( 'reference' => $GLOBALS['repeat_ref'], 'fields' => 'categories' );
	} else {
		return $initial( $round, $input );
	}
	return array( 'tool_calls' => array( array( 'type' => 'function', 'id' => 'extra' . $round, 'function' => array( 'name' => $name, 'arguments' => json_encode( $args ) ) ) ) );
};
$answer = Evidence::answer( array( $question ) );
verify( 5 === count( $sent ) && ! $single->reads && 4 === $bulk->reads && '第三篇分类无法确认。' === $answer['message'], 'Repeated unknown preserves the final answer without another preflight' );
$repeat = json_decode( end( $sent[4]['messages'] )['content'], true );
verify( 'duplicate' === $repeat['status'] && 3 === $repeat['see_read'] && ! str_contains( json_encode( $answer['evidence'] ), $repeat_ref ), 'Refer to delivered batch, never expose handles in local observations' );
echo "Shared site facts OK\n";
