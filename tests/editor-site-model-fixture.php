<?php
/** In-memory connector and public-title query for editor-content-support-behavior.php. */
require_once dirname( __DIR__ ) . '/includes/Editor_Site_Model.php';
class WP_Query {
	public array $posts;
	public function __construct( $args ) {
		$this->posts = $GLOBALS['trial_ids'];
	}
}
function is_post_publicly_viewable( $post ) { return 'publish' === $post->post_status; }
function wp_get_environment_type() { return 'development'; }
function wp_verify_nonce( $nonce, $action ) { return 'test' === $nonce && 'wp_rest' === $action; }
function wp_ai_client_prompt( $input ) {
	$GLOBALS['trial_inputs'][] = json_decode( $input, true );
	return new Trial_Model();
}
class Trial_Model {
	public static function defaultRegistry() { return new self(); }
	public function hasProvider( $id ) { return 'deepseek' === $id; }
	public function getProviderModel( $provider, $id ) { return $provider . '/' . $id; }
	public function using_model( $model ) {
		if ( 'deepseek/deepseek-flash' !== $model ) { throw new RuntimeException( 'Unexpected model' ); }
		return $this;
	}
	public function __call( $method, $args ) { return $this; }
	public function getCandidates() { return array( $this ); }
	public function getFinishReason() { return $GLOBALS['trial_finish']; }
	public function toText() { return $GLOBALS['trial_output']; }
}
class_alias( Trial_Model::class, 'WordPress\AiClient\AiClient' );
class_alias( Trial_Model::class, 'WordPress\AiClient\Providers\Models\DTO\ModelConfig' );
class_alias( Trial_Model::class, 'WordPress\AiClient\Providers\Http\DTO\RequestOptions' );
$wpdb = (object) array( 'last_error' => '' );
$trial_ids = $trial_inputs = array();
$trial_payload = array( 'intent' => 'site_related_content', 'title' => 'Example', 'post_id' => 31, 'site_model' => 'deepseek-flash' );
$trial_call = static fn( $overrides = array() ) => npcink_toolbox_editor_flow_call( $controller, $overrides + $trial_payload );
$knowledge_before = count( $npcink_toolbox_progressive_site_knowledge_inputs );
npcink_toolbox_editor_flow_assert( 403 === npcink_toolbox_editor_flow_error_status( $trial_call()['error'] ), 'A missing site-model nonce is rejected.' );
$trial_nonce = 'test';
foreach ( array( array( 'site_model' => 'unknown' ), array( 'post_id' => 96 ), array( 'intent' => 'related_content' ) ) as $bad ) {
	npcink_toolbox_editor_flow_assert( 403 === npcink_toolbox_editor_flow_error_status( $trial_call( $bad )['error'] ), 'Invalid routing or permission fails closed.' );
}
$wpdb->last_error = 'fixture';
npcink_toolbox_editor_flow_assert( 'npcink_site_model_query' === $trial_call()['error']->get_error_code(), 'Query failure is not an empty match.' );
$wpdb->last_error = '';
npcink_toolbox_editor_flow_assert( array() === $trial_call()['data']['sections']['related_content']['results'] && ! $trial_inputs, 'No charge for no candidates.' );
$trial_ids = array( 31, 88, 88, 89, 90, 91, 94, 95 );
$trial_finish = 'stop';
$trial_output = '{"indices":[1]}';
$trial_section = $trial_call()['data']['sections']['related_content'];
npcink_toolbox_editor_flow_assert( array( array( 'current' => 'Example', 'titles' => array( 'Verified article 88', 'Verified article 94' ) ) ) === $trial_inputs, 'One call, only eligible public titles, no body, URL or object ID.' );
npcink_toolbox_editor_flow_assert( 'wordpress_titles' === $trial_section['candidate_source'] && array( 94 ) === array_column( $trial_section['results'], 'post_id' ), 'Only a canonical local result is selected.' );
foreach ( array( '[1,1]', '[2]', '["0"]', 'null' ) as $bad ) {
	$trial_output = '{"indices":' . $bad . '}';
	npcink_toolbox_editor_flow_assert( 'npcink_site_model_candidate' === $trial_call()['error']->get_error_code(), 'Malformed or unverifiable indices rejected.' );
}
$trial_finish = 'length';
npcink_toolbox_editor_flow_assert( 'npcink_site_model_generation' === $trial_call()['error']->get_error_code() && 6 === count( $trial_inputs ) && $knowledge_before === count( $npcink_toolbox_progressive_site_knowledge_inputs ), 'Truncation fails without retry or Cloud fallback.' );
unset( $trial_nonce, $wpdb );
