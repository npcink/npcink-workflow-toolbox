<?php
/** Isolated public search contract: neither WP writes nor provider traffic. */
namespace Npcink_Abilities_Toolkit\Packages\Read_Definitions {
	class Smart_Ask_Projection {
		public static function public_match( $id, $query ) {
			++$GLOBALS['reads'];
			return 'offline' === $query ? null : 'Public ' . $query;
		}
	}
}
namespace WordPress\AI\Experiments\AI_Workspace {
	class AI_Workspace { public static function user_can_use() { return empty( $GLOBALS['denied'] ); } }
	class Turn_Context { public static function is_active() { return $GLOBALS['turn']; } }
}
namespace Npcink_Toolbox {
	function sys_get_temp_dir() { return $GLOBALS['dir']; }
	class Native_Article_Search {
		public function public_matches( $query ) {
			++$GLOBALS['calls'];
			return 'down' === $query ? null : array( 'ids' => array( 1, 2 ), 'degraded' => false );
		}
	}
}
namespace {
	define( 'ABSPATH', __DIR__ );
	define( 'NPCINK_WORKSPACE_READONLY_PILOT', true );
	define( 'NPCINK_WORKSPACE_PUBLIC_READS', true );
	require dirname( __DIR__ ) . '/includes/Daily_Article_Access.php';
	use Npcink_Toolbox\Daily_Article_Access as Access;
	class WP_Error { public function __construct( public string $code, $message ) {} }
	class Npcink_Cloud_Addon_Settings { public static function is_site_knowledge_delivery_enabled() { return true; } }
	class Npcink_Cloud_WordPress_AI_Connector { public static function in_workspace_turn() { return true; } public static function is_model_available( $id ) { return empty( $GLOBALS['offline'] ); } }
	function get_current_blog_id() { return 1; }
	function get_current_user_id() { return $GLOBALS['user']; }
	function get_option( $key ) { return $GLOBALS['grant']; }
	class WP_Ability {}
	function wp_has_ability( $name ) { return isset( $GLOBALS['abilities'][ $name ] ); }
	function wp_get_ability( $name ) { return $GLOBALS['abilities'][ $name ]; }
	function wp_register_ability( $name, $spec ) {
		$GLOBALS['specs'][ $name ] = $spec;
		return $GLOBALS['abilities'][ $name ] = new WP_Ability();
	 }
	function add_filter( $hook, $fn ) { $GLOBALS['hooks'][ $hook ] = $fn; }
	function add_action( $hook, $fn ) {
		if ( 'wp_abilities_api_init' === $hook ) { $GLOBALS['init'][] = $fn; return; }
		add_filter( $hook, $fn );
	}
	function home_url() { return 'http://127.0.0.1:18020'; }
	function wp_get_environment_type() { return 'development'; }
	function current_user_can( ...$args ) { return true; }
	function wp_json_encode( $data ) { return json_encode( $data ); }
	function wp_strip_all_tags( $s ) { return strip_tags( $s ); }
	function get_post( $id ) { return $GLOBALS['posts'][ $id ]; }
	function get_posts( $args ) {
		if ( 'error' === $args['s'] ) { $GLOBALS['wpdb']->last_error = 'failed'; return array(); }
		if ( 'local-revoke' === $args['s'] ) { unset( $GLOBALS['grant']['local_article_read'], $GLOBALS['grant']['mcp_public_results'] ); }
		if ( 'revoke' === $args['s'] ) { $GLOBALS['grant']['workspace_public_results'] = false; }
		if ( 'many' === $args['s'] ) { return array_map( 'get_post', array( 1, 3, 4, 5, 6, 7 ) ); } return 'none' === $args['s'] ? array() : array( get_post( 1 ) ); }
	function is_post_publicly_viewable( $post ) { return true; }
	function get_permalink( $post ) { return '/post/' . $post->ID; }
	function verify_search( $ok ) { if ( ! $ok ) { throw new RuntimeException( 'Failed line ' . debug_backtrace()[0]['line'] ); } }
	$dir = sys_get_temp_dir() . '/p33-' . bin2hex( random_bytes( 8 ) );
	mkdir( $dir, 0700 );
	register_shutdown_function( static function () use ( $dir ) { @unlink( $dir . '/npcink119-daily-rate' ); rmdir( $dir ); } );
	$user = 1;
	$reads = $calls = 0;
	$wpdb = (object) array( 'last_error' => '' );
	foreach ( range( 1, 7 ) as $id ) {
		$posts[ $id ] = (object) array( 'ID' => $id, 'post_title' => 'Resources', 'post_status' => 'publish', 'post_password' => '', 'post_type' => 'post', 'post_modified_gmt' => 'now' );
	}
	$grant = array( 'mcp' => true, 'workspace' => true, 'user' => 1 );
	Access::register();
	foreach ( $init as $register ) { $register(); }
	verify_search( ! wp_has_ability( Access::LOCAL_SEARCH ) );
	foreach ( array( null, array(), 'unknown' ) as $bad_mode ) {
		verify_search( ! $specs[ Access::ABILITY ]['permission_callback']( array( 'mode' => $bad_mode ) ) );
	}
	$execute = $specs[ Access::ABILITY ]['execute_callback'];
	$search = static function ( $query, $mode ) use ( $hooks, $execute ) {
		$args = compact( 'query', 'mode' );
		$hooks['wp_before_execute_ability']( 'mcp-adapter/execute-ability', array( 'ability_name' => Access::ABILITY, 'parameters' => $args ) );
		return $execute( $args );
	};
	verify_search( 'Public test' === $search( 'test', 'keyword' )['results'][0]['match'] && 0 === $calls );
	verify_search( array() === $search( 'none', 'keyword' )['results'] );
	verify_search( $search( 'offline', 'keyword' )['partial'] );
	verify_search( 2 === count( $search( 'test', 'hybrid' )['results'] ) && 1 === $calls );
	$result = $search( 'down', 'hybrid' );
	verify_search( 'unavailable' === $result['semantic'] && 'Public down' === $result['results'][0]['match'] && 2 === $calls );
	verify_search( $search( 'down', 'semantic' ) instanceof WP_Error && 3 === $calls );
	$wp = $hooks['npcink_workspace_search_candidates'];
	foreach ( array( 'denied', 'offline' ) as $flag ) {
		$GLOBALS[ $flag ] = true;
		$counter = file_get_contents( $dir . '/npcink119-daily-rate' );
		verify_search( array() === $wp( array(), array( 'search' => 'blocked', 'post_type' => array( 'post' ) ) ) && 3 === $calls && $counter === file_get_contents( $dir . '/npcink119-daily-rate' ) );
		$GLOBALS[ $flag ] = false;
	}
	foreach ( array( 'down', 'other' ) as $q ) {
		verify_search( array( 1 ) === $wp( array( 1 ), array( 'search' => $q, 'post_type' => array( 'post' ) ) ) );
	}
	verify_search( 4 === $calls );
	$fragment = $hooks['npcink_workspace_public_match'];
	verify_search( 'Public test' === $fragment( null, 1, 'test' ) );
	$many = $search( 'many', 'hybrid' );
	verify_search( $many['partial'] && array( 1, 3, 4, 2, 5 ) === array_column( $many['results'], 'id' ) && 'Public many' === $many['results'][0]['match'] );
	$posts[1]->post_password = 'protected';
	verify_search( null === $fragment( null, 1, 'test' ) );
	$user = 2;
	verify_search( $search( 'test', 'keyword' ) instanceof WP_Error && 5 === $calls );
	// A separate minute for the independent Workspace permission matrix.
	unlink( $dir . '/npcink119-daily-rate' );
	$user = 1;
	$posts[1]->post_password = '';
	$grant['mcp'] = false;
	$grant['workspace_public_results'] = true;
	foreach ( $init as $register ) { $register(); }
	$local = $specs[ Access::LOCAL_SEARCH ];
	$tool = $local['execute_callback'];
	$discover = $hooks['wpai_workspace_tool_candidates'];
	$turn = false;
	verify_search( isset( $discover( array() )[ Access::LOCAL_SEARCH ] ) && ! $local['permission_callback']() );
	verify_search( ! $local['meta']['show_in_rest'] && ! $local['meta']['mcp']['public'] && ! $local['meta']['annotations']['open_world'] );
	verify_search( $tool( array( 'query' => 'test' ) ) instanceof WP_Error );
	$turn = true;
	verify_search( $local['permission_callback']() && 'Public test' === $tool( array( 'query' => 'test' ) )['results'][0]['match'] );
	verify_search( 'keyword_unavailable' === $tool( array( 'query' => 'error' ) )->code );
	$wpdb->last_error = '';
	$before = $reads;
	$grant['mcp'] = true;
	verify_search( 'knowledge_denied' === $tool( array( 'query' => 'revoke' ) )->code );
	verify_search( $before === $reads );
	verify_search( ! $local['permission_callback']() && ! $discover( array() ) && 5 === $calls );
	// No paid entry granted. Local consent belongs to each destination separately.
	$grant = array( 'user' => 1, 'local_article_read' => true, 'mcp_public_results' => true );
	verify_search( ! $discover( array() ) && 'Public test' === $search( 'test', 'keyword' )['results'][0]['match'] );
	foreach ( array( 'semantic', 'hybrid' ) as $paid ) {
		verify_search( $search( 'test', $paid ) instanceof WP_Error && 5 === $calls );
	}
	$grant['workspace_public_results'] = true;
	$grant['mcp_public_results'] = false;
	verify_search( $local['permission_callback']() && 'Public test' === $tool( array( 'query' => 'test' ) )['results'][0]['match'] );
	verify_search( $search( 'test', 'keyword' ) instanceof WP_Error );
	$grant['mcp_public_results'] = true;
	$grant['mcp'] = true;
	$before = $reads;
	verify_search( 'knowledge_denied' === $search( 'local-revoke', 'keyword' )->code && $before === $reads );
	$grant['local_article_read'] = false;
	verify_search( ! $local['permission_callback']() && $search( 'test', 'keyword' ) instanceof WP_Error );
	verify_search( $search( 'test', 'hybrid' ) instanceof WP_Error && 5 === $calls );
	echo "Public search modes and authorization passed\n";
}
