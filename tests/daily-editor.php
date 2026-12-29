<?php
/** Exercise core module and REST fallback inputs without an HTTP transport. */
namespace Npcink_Abilities_Toolkit\Packages\Read_Definitions {
	class Smart_Ask_Projection {
		public static function public_article_text( $id ) { return 42 === $id ? 'public' : null; }
	}
}
namespace WordPress\AI {
	function normalize_content( $text ) { return $text; }
}
namespace Npcink_Toolbox {
	function sys_get_temp_dir() { return $GLOBALS['dir']; }
}
namespace {
	define( 'ABSPATH', __DIR__ );
	require dirname( __DIR__ ) . '/includes/Daily_Article_Access.php';
	class WP_Error { public function __construct( ...$args ) {} }
	class WP_REST_Request {
		public function __construct( public array $input, public string $task = 'summarization' ) {}
		public function get_route() { return '/wp-abilities/v1/abilities/ai/' . $this->task . '/run'; }
		public function get_method() { return 'POST'; }
		public function get_json_params() { return array( 'input' => $this->input ); }
		public function set_param( $key, $v ) { $this->input = $v; }
	}
	function wp_get_ability( $n ) { if ( ! empty( $GLOBALS['missing'] ) ) { return null; } return new class() {
		public function get_input_schema() { return array( 'properties' => array( 'length' => array( 'enum' => $GLOBALS['enum'] ) ) ); }
	}; }
	function current_user_can( ...$args ) { return true; }
	function get_current_user_id() { return $GLOBALS['user']; }
	function get_option( $k ) { return array( 'editor_user' => 5, 'generation' => str_repeat( 'a', 32 ) ); }
	function get_post_type( $id ) { return 'post'; }
	function wp_hash( ...$args ) { return 'fixture'; }
	function wp_json_encode( $data ) { return json_encode( $data ); }
	function check_editor( $ok ) { if ( ! $ok ) { throw new RuntimeException( 'Failed line ' . debug_backtrace()[0]['line'] ); } }
	$dir = sys_get_temp_dir() . '/editor-' . bin2hex( random_bytes( 8 ) );
	mkdir( $dir, 0700 );
	register_shutdown_function( static function () use ( $dir ) { @unlink( $dir . '/npcink119-daily-rate' ); rmdir( $dir ); } );
	$a = new Npcink_Toolbox\Daily_Article_Access();
	$input = array( 'context' => '42', 'content' => 'private' );
	$models = array( array( 'direct' ), array( 'npcink-cloud', 'npcink-cloud-scene-text' ) );
	$user = 6;
	$r = new WP_REST_Request( $input );
	check_editor( null === $a->editor_input( null, $r ) && $r->input === $input && $models === $a->editor_models( $models ) );
	$user = 5;
	$missing = true;
	check_editor( $a->editor_input( null, $r ) instanceof WP_Error && $r->input === $input );
	$missing = false;
	foreach ( array( null, 'medium', array(), array( null ) ) as $enum ) {
		check_editor( $a->editor_input( null, new WP_REST_Request( $input + array( 'length' => 'medium' ) ) ) instanceof WP_Error );
	}
	$enum = array( 'short', 'medium', 'long' );
	check_editor( $a->editor_input( null, new WP_REST_Request( $input + array( 'length' => 'medium' ), 'title-generation' ) ) instanceof WP_Error );
	foreach ( array( array( 'context' => '43' ), array( 'context' => 'draft' ), array( 'length' => null ), array( 'length' => false ), array( 'length' => array() ), array( 'length' => 'secret' ), array( 'other' => 'private' ) ) as $bad ) {
		check_editor( $a->editor_input( null, new WP_REST_Request( $bad + $input ) ) instanceof WP_Error );
	}
	foreach ( array( 'title-generation', 'summarization', 'short', 'medium', 'long' ) as $case ) {
		$opt = in_array( $case, $enum, true ) ? array( 'length' => $case ) : array();
		$r = new WP_REST_Request( $input + $opt, $opt ? 'summarization' : $case );
		check_editor( null === $a->editor_input( null, $r ) && $r->input === $opt + array( 'content' => 'public' ) );
		check_editor( array( $models[1] ) === $a->editor_models( $models ) && array() === $a->editor_models( array( $models[0] ) ) );
		$url = 'http://127.0.0.1:18010/v1/runtime/execute';
		$args = array( 'headers' => array( 'Idempotency-Key' => 'wp_ai_connector_fixture' ), 'method' => 'POST', 'body' => '{"input":{"operation_contract":{"task":"text_generation","request":{"source_text":"<content>public</content>"}}}}' );
		check_editor( $a->editor_http( false, $args, 'https://other.invalid/' ) instanceof WP_Error );
		$bad = $args;
		$bad['body'] = str_replace( 'public', 'private', $args['body'] );
		check_editor( $bad === $a->authorize( $bad, $url ) );
		$user = 6;
		check_editor( $args === $a->authorize( $args, $url ) );
		$user = 5;
		check_editor( false === $a->editor_http( false, $a->authorize( $args, $url ), $url ) );
		check_editor( $args === $a->authorize( $args, $url ) );
		$a->editor_done( null, null, $r );
		check_editor( $models === $a->editor_models( $models ) );
	}
	echo "Editor grant and input checks passed.\n";
}
