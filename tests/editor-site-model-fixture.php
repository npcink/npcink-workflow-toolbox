<?php
/** In-memory connector and public-title query for editor-content-support-behavior.php. */
use Npcink_Toolbox\Editor_Site_Model;
function add_settings_error( ...$args ) {
	$GLOBALS['trial_errors'][] = $args; }
class WP_Query {
	public array $posts;
	public function __construct( $args ) {
		$GLOBALS['trial_queries'][] = $args;
		$this->posts                = $GLOBALS['trial_ids'];
	}
}
function wp_get_post_terms( $id, $taxonomy, $args ) {
	return $GLOBALS['trial_terms'] ?? array(); }
function is_post_publicly_viewable( $post ) {
	return 'publish' === $post->post_status; }
function wp_get_environment_type() {
	return 'development'; }
function wp_verify_nonce( $nonce, $action ) {
	return 'test' === $nonce && 'wp_rest' === $action; }
function wp_ai_client_prompt( $input ) {
	$GLOBALS['trial_inputs'][] = json_decode( $input, true );
	return new Trial_Model();
}
class Trial_Finish_Reason {
	private string $value;
	public function __construct( string $value ) {
		$this->value = $value; }
	public function equals( string $value ): bool {
		return $this->value === $value; }
	public function __toString(): string {
		return $this->value; }
}
class Trial_Model {
	public static function defaultRegistry() {
		return new self(); }
	public function getRegisteredProviderIds() {
		return array( 'npcink-cloud', 'deepseek', 'other' ); }
	public function isProviderConfigured( $id ) {
		return 'deepseek' === $id && empty( $GLOBALS['trial_revoked'] ); }
	public function getProviderClassName( $id ) {
		return self::class; }
	public static function modelMetadataDirectory() {
		return new self(); }
	public function listModelMetadata() {
		return array( $this ); }
	public function getSupportedCapabilities() {
		return array( 'text_generation' ); }
	public function getId() {
		return 'deepseek-flash'; }
	public function getProviderModel( $provider, $id ) {
		return $provider . '/' . $id; }
	public function using_model( $model ) {
		if ( 'deepseek/deepseek-flash' !== $model ) {
			throw new RuntimeException( 'Unexpected model' ); }
		return $this;
	}
	public function __call( $method, $args ) {
		return $this; }
	public function getCandidates() {
		return array( $this ); }
	public function getFinishReason() {
		return new Trial_Finish_Reason( $GLOBALS['trial_finish'] ); }
	public function toText() {
		return $GLOBALS['trial_output']; }
}
class_alias( Trial_Model::class, 'WordPress\AiClient\AiClient' );
class_alias( Trial_Model::class, 'WordPress\AiClient\Providers\Models\DTO\ModelConfig' );
class_alias( Trial_Model::class, 'WordPress\AiClient\Providers\Http\DTO\RequestOptions' );
$wpdb             = (object) array( 'last_error' => '' );
$trial_ids        = $trial_inputs = array();
$trial_payload    = array(
	'intent'     => 'site_related_content',
	'title'      => 'Example',
	'post_id'    => 31,
	'site_model' => 'deepseek/deepseek-flash',
);
$trial_call       = static fn( $overrides = array() ) => npcink_toolbox_editor_flow_call( $controller, $overrides + $trial_payload );
$knowledge_before = count( $npcink_toolbox_progressive_site_knowledge_inputs );
npcink_toolbox_editor_flow_assert( 403 === npcink_toolbox_editor_flow_error_status( $trial_call()['error'] ), 'Cannot override hosted service from an editor.' );
$trial_saved = Editor_Site_Model::sanitize( $trial_payload['site_model'] );
npcink_toolbox_editor_flow_assert( $trial_payload['site_model'] === $trial_saved && ! $trial_inputs, 'Admin model validation never generates.' );
npcink_toolbox_editor_flow_assert( $trial_saved === Editor_Site_Model::sanitize( 'deepseek/invalid' ) && 1 === count( $trial_errors ), 'Invalid model preserves settings.' );
$old_caps = $GLOBALS['npcink_toolbox_simulated_capabilities'] ?? null;
$GLOBALS['npcink_toolbox_simulated_capabilities'] = array( 'edit_posts' );
npcink_toolbox_editor_flow_assert( ! Editor_Site_Model::can_configure() && $trial_saved === Editor_Site_Model::sanitize( 'other/model' ) && 2 === count( $trial_errors ), 'Editors cannot configure models.' );
npcink_toolbox_editor_flow_assert( 403 === npcink_toolbox_editor_flow_error_status( $trial_call()['error'] ), 'A missing site-model nonce is rejected.' );
$trial_nonce = 'test';
foreach ( array( 'related_content', 'body_faq', 'format_content' ) as $stale ) {
	$blocked = npcink_toolbox_editor_flow_call(
		$controller,
		array(
			'intent'  => $stale,
			'post_id' => 31,
		)
	);
	npcink_toolbox_editor_flow_assert( 403 === npcink_toolbox_editor_flow_error_status( $blocked['error'] ) && ! $trial_inputs, 'Stale hosted editor must reload, not switch providers.' );
}
foreach ( array( array( 'intent' => 'site_models' ), array( 'site_model' => 'deepseek/deepseek-v4-pro' ), array( 'site_model' => 'unknown' ), array( 'site_model' => 'npcink-cloud/model' ), array( 'site_model' => null ), array( 'post_id' => 96 ), array( 'intent' => 'related_content' ) ) as $bad ) {
	npcink_toolbox_editor_flow_assert( 403 === npcink_toolbox_editor_flow_error_status( $trial_call( $bad )['error'] ), 'Invalid routing or permission fails closed.' );
}
$wpdb->last_error = 'fixture';
npcink_toolbox_editor_flow_assert( 'npcink_site_model_query' === $trial_call()['error']->get_error_code(), 'Query failure is not an empty match.' );
$wpdb->last_error = '';
npcink_toolbox_editor_flow_assert( array() === $trial_call()['data']['sections']['related_content']['results'] && ! $trial_inputs, 'No charge for no candidates.' );
$trial_queries = array();
$trial_call( array( 'title' => '冬季书屋借阅规则' ) );
npcink_toolbox_editor_flow_assert( in_array( '书屋', array_column( $trial_queries, 's' ), true ) && ! in_array( '屋', array_column( $trial_queries, 's' ), true ), 'Avoid searching a single Han character or the entire continuous headline.' );
$trial_queries = array();
$trial_terms   = array( 2 );
$trial_call( array( 'title' => 'Winter Library Guide' ) );
npcink_toolbox_editor_flow_assert( 4 === count( $trial_queries ) && 'winter' === $trial_queries[0]['s'] && isset( $trial_queries[3]['tax_query'] ) && ! isset( $trial_queries[0]['date_query'] ), 'Three native keyword queries and one taxonomy query without date restrictions.' );
$trial_ids     = array( 31, 88, 88, 89, 90, 91, 95, 95, 95, 94 );
$trial_revoked = true;
npcink_toolbox_editor_flow_assert( 'npcink_site_model_connection' === $trial_call()['error']->get_error_code() && ! $trial_inputs, 'Revoked connector never generates or falls back.' );
$trial_revoked = false;
$trial_finish  = 'stop';
$trial_output  = '{"indices":[1]}';
$trial_section = $trial_call()['data']['sections']['related_content'];
npcink_toolbox_editor_flow_assert(
	array(
		array(
			'current' => 'Example',
			'titles'  => array( 'Verified article 88', 'Verified article 94' ),
		),
	) === $trial_inputs,
	'One call, only eligible public titles, no body, URL or object ID.'
);
npcink_toolbox_editor_flow_assert( 'wordpress_titles' === $trial_section['candidate_source'] && array( 94 ) === array_column( $trial_section['results'], 'post_id' ), 'Only a canonical local result is selected.' );
foreach ( array( '[1,1]', '[2]', '["0"]', 'null' ) as $bad ) {
	$trial_output = '{"indices":' . $bad . '}';
	npcink_toolbox_editor_flow_assert( 'npcink_site_model_candidate' === $trial_call()['error']->get_error_code(), 'Malformed or unverifiable indices rejected.' );
}
$trial_finish = 'length';
npcink_toolbox_editor_flow_assert( 'npcink_site_model_generation' === $trial_call()['error']->get_error_code() && 6 === count( $trial_inputs ) && $knowledge_before === count( $npcink_toolbox_progressive_site_knowledge_inputs ), 'Truncation fails without retry or Cloud fallback.' );
require_once dirname( __DIR__ ) . '/includes/Editor_Body_FAQ.php';
$trial_finish = 'stop';
$trial_output = '{"items":[]}';
$long_body    = str_repeat( 'Winter reading. ', 1000 );
$long_request = array(
	'intent'     => 'body_faq',
	'post_id'    => 31,
	'site_model' => 'deepseek/deepseek-flash',
	'content'    => '<p>' . $long_body . '</p>',
);
$faq          = npcink_toolbox_editor_flow_call( $controller, $long_request );
npcink_toolbox_editor_flow_assert( 'empty' === $faq['data']['status'] && 7 === count( $trial_inputs ) && trim( $long_body ) === $trial_inputs[6]['body'], 'One complete long FAQ body, without hosted-envelope or 4000-character truncation.' );
$long_request['content'] = str_repeat( 'A', 50001 );
$too_long                = npcink_toolbox_editor_flow_call( $controller, $long_request );
npcink_toolbox_editor_flow_assert( 'npcink_toolbox_faq_too_long' === $too_long['error']->get_error_code() && 7 === count( $trial_inputs ), 'Editor safety ceiling fails before generation.' );
$GLOBALS['npcink_toolbox_simulated_capabilities'] = $old_caps;
$trial_saved                                      = Editor_Site_Model::sanitize( 'disabled' );
npcink_toolbox_editor_flow_assert( 'disabled' === $trial_saved && 403 === npcink_toolbox_editor_flow_error_status( $trial_call()['error'] ) && 7 === count( $trial_inputs ), 'Disabling blocks a stale direct request without generation.' );
unset( $trial_nonce, $wpdb, $trial_saved );
