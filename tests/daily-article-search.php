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
namespace Npcink_Abilities_Toolkit\Packages\Read_Definitions {
	// Single-repo CI supplies fixed reader outcomes. Cross-repo checks load the actual reader instead.
	if ( ! getenv( 'NPCINK_TEST_TOOLKIT_ROOT' ) && ! in_array( '--legacy', $argv, true ) ) {
		class Public_Article_Search {
			public static function reserve() { return $GLOBALS['wpdb']->slots-- > 0; }
			public static function local_search_schema() { return array( 'type' => 'object' ); }
			public function fragment( $id, $query, $grant ) {
				return $grant() && ! get_post( $id )->post_password ? Smart_Ask_Projection::public_match( $id, $query ) : null;
			}
			public function search( $query, $grant ) {
				if ( ! $grant() ) { throw new \RuntimeException( 'Read before authorization' ); }
				if ( 'error' === $query ) { return new \WP_Error( 'keyword_unavailable', '' ); }
				if ( in_array( $query, array( 'revoke', 'local-revoke', 'site-revoke' ), true ) ) {
					get_posts( array( 's' => $query ) );
					if ( $grant() ) { throw new \RuntimeException( 'Stale grant' ); }
					return new \WP_Error( 'knowledge_denied', '' );
				}
				$ids = match ( $query ) {
					'many' => array( 1, 3, 4, 5, 6 ),
					'none', 'offline', 'Resources' => array(),
					default => array( 1 ),
				};
				$rows = array();
				foreach ( $ids as $id ) { $rows[ $id ] = array( 'id' => $id, 'match' => 'Public ' . $query ); }
				return array( 'rows' => $rows, 'partial' => in_array( $query, array( 'offline', 'many' ), true ) );
			}
		}
	}
}
namespace WordPress\AI\Experiments\AI_Workspace {
	class AI_Workspace { public static function user_can_use() { return empty( $GLOBALS['denied'] ); } }
	class Turn_Context { public static function is_active() { return $GLOBALS['turn']; } }
}
namespace Npcink_Toolbox {
	function sys_get_temp_dir() { return $GLOBALS['dir']; }
}
namespace Npcink_Cloud_Addon\Search {
	class Native_Article_Search {
		public function public_matches( $query ) {
			++$GLOBALS['calls'];
			if ( 'empty' === $query ) { return array( 'ids' => array(), 'degraded' => false ); }
			return 'down' === $query ? null : array( 'ids' => array( 1, 2 ), 'degraded' => 'rank' === $query );
		}
	}
}
namespace {
	define( 'ABSPATH', __DIR__ );
	if ( getenv( 'NPCINK_TEST_TOOLKIT_ROOT' ) ) {
		require getenv( 'NPCINK_TEST_TOOLKIT_ROOT' ) . '/includes/Autoloader.php';
		Npcink_Abilities_Toolkit\Autoloader::register();
	}
	define( 'NPCINK_WORKSPACE_READONLY_PILOT', true );
	define( 'NPCINK_WORKSPACE_PUBLIC_READS', true );
	require dirname( __DIR__ ) . '/includes/Daily_Article_Access.php';
	use Npcink_Toolbox\Daily_Article_Access as Access;
	class WP_Error { public function __construct( public string $code, $message ) {} }
	class Npcink_Cloud_Addon_Settings { public static function is_site_knowledge_delivery_enabled() { return true; } }
	class Npcink_Cloud_WordPress_AI_Connector { public static function in_workspace_turn() { return true; } public static function is_model_available( $id ) { return empty( $GLOBALS['offline'] ); } }
	function get_current_blog_id() { return 1; }
	function get_current_user_id() { return $GLOBALS['user']; }
	function __( $text ) { return $text; }
	function get_option( $key ) { if ( 'npcink_abilities_toolkit_article_mcp' === $key ) { return 2; } return 'npcink_toolbox_public_article_rate' === $key ? false : $GLOBALS['grant']; }
	function wp_cache_delete( ...$args ) {}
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
	function wp_get_environment_type() { return $GLOBALS['env'] ?? 'development'; }
	function current_user_can( ...$args ) { return ( $GLOBALS['deny_cap'] ?? '' ) !== $args[0]; }
	function is_user_member_of_blog( $id ) { return $id < 3; }
	function user_can( $id, $cap ) { return $id < 3; }
	function maybe_unserialize( $raw ) { return json_decode( $raw, true ); }
	function wp_json_encode( $data ) { return json_encode( $data ); }
	function wp_strip_all_tags( $s ) { return strip_tags( $s ); }
	function get_post( $id ) { return $GLOBALS['posts'][ $id ]; }
	function get_posts( $args ) {
		if ( 'site-revoke' === $args['s'] ) { $GLOBALS['db_grant']['mcp'] = 0; }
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
	class ArticleDatabase {
		public $posts = 'wp_posts';
		public $last_error = '';
		private $ids;
		public function prepare( $sql, ...$args ) {
			if ( str_contains( $sql, 'FROM wp_posts' ) ) { $this->ids = $args; }
			return $sql . $args[0];
		}
		public function get_results( $sql ) {
			verify_search( str_contains( $sql, 'FROM wp_posts' ) && count( $this->ids ) <= 5 );
			return array_map( 'get_post', $this->ids );
		}
	}
	$wpdb = new ArticleDatabase();
	foreach ( range( 1, 7 ) as $id ) {
		$posts[ $id ] = (object) array( 'ID' => $id, 'post_title' => 'Resources', 'post_status' => 'publish', 'post_password' => '', 'post_type' => 'post', 'post_modified_gmt' => 'now' );
	}
	if ( in_array( '--legacy', $argv, true ) ) {
		require dirname( __DIR__ ) . '/includes/Public_Article_Grants.php';
		$grant = array( 'workspace' => 1, 'mcp' => 1 );
		$env = 'production';
		Access::register();
		foreach ( $init as $register ) { $register(); }
		verify_search( empty( $specs ) && isset( $hooks['admin_init'] ) && ! $reads && ! $calls );
		echo "Older Toolkit: no local tools, revocation remains available.\n";
		return;
	}
	$grant = array( 'mcp' => true, 'workspace' => true, 'user' => 1 );
	if ( getenv( 'NPCINK_TEST_TOOLKIT_ROOT' ) ) {
		verify_search( ! Npcink_Abilities_Toolkit\Admin\Article_Search_Access::independent() );
	}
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
	$page = array_map( static fn( $id ) => array( 'id' => $id ), range( 3, 12 ) );
	$args = array( 'post_type' => array( 'post' ), 'per_page' => 10 );
	$status = $hooks['npcink_workspace_search_status'];
	verify_search( $page === $wp( $page, array( 'search' => 'full' ) + $args ) && 3 === $calls && '' === $status( '' ) );
	verify_search( array_slice( $page, 0, 5 ) === $wp( $page, array( 'search' => 'default', 'post_type' => array( 'post' ) ) ) && 3 === $calls );
	$short = array_slice( $page, 0, 8 );
	foreach ( array( 'empty', 'empty' ) as $q ) {
		verify_search( $short === $wp( $short, array( 'search' => $q ) + $args ) && 4 === $calls && 'available' === $status( '' ) );
	}
	$short[] = array( 'id' => 1, 'title' => 'Native' );
	$merged = $wp( $short, array( 'search' => 'rank' ) + $args );
	verify_search( $short === array_slice( $merged, 0, 9 ) && 10 === count( $merged ) && 2 === $merged[9]['id'] && 'degraded' === $status( '' ) && 5 === $calls );
	verify_search( array( 1 ) === array_column( $wp( array(), array( 'search' => 'rank', 'per_page' => 1 ) + $args ), 'id' ) && 5 === $calls );
	foreach ( array( 'down', 'other' ) as $q ) {
		verify_search( array( 1 ) === $wp( array( 1 ), array( 'search' => $q, 'post_type' => array( 'post' ) ) ) );
	}
	verify_search( 6 === $calls && 'unavailable' === $status( '' ) );
	$fragment = $hooks['npcink_workspace_public_match'];
	verify_search( 'Public test' === $fragment( null, 1, 'test' ) );
	$many = $search( 'many', 'hybrid' );
	verify_search( $many['partial'] && array( 1, 3, 4, 2, 5 ) === array_column( $many['results'], 'id' ) && 'Public many' === $many['results'][0]['match'] );
	$posts[1]->post_password = 'protected';
	verify_search( null === $fragment( null, 1, 'test' ) );
	$user = 2;
	verify_search( $search( 'test', 'keyword' ) instanceof WP_Error && 7 === $calls );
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
	verify_search( ! $local['permission_callback']() && ! $discover( array() ) && 7 === $calls );
	// No paid entry granted. Local consent belongs to each destination separately.
	$grant = array( 'user' => 1, 'local_article_read' => true, 'mcp_public_results' => true );
	verify_search( ! $discover( array() ) && 'Public test' === $search( 'test', 'keyword' )['results'][0]['match'] );
	foreach ( array( 'semantic', 'hybrid' ) as $paid ) {
		verify_search( $search( 'test', $paid ) instanceof WP_Error && 7 === $calls );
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
	verify_search( $search( 'test', 'hybrid' ) instanceof WP_Error && 7 === $calls );
	// A normal site never consumes a development grant, even with an available Cloud connector.
	require dirname( __DIR__ ) . '/includes/Public_Article_Grants.php';
	$env = 'production';
	$abilities = $hooks = $specs = $init = array();
	$wpdb = new class extends ArticleDatabase {
		public $options = 'wp_options';
		public $slots = 7;
		public function get_var( $sql ) { if ( str_contains( $sql, 'npcink_abilities_toolkit_article_mcp' ) ) { return (string) $GLOBALS['db_grant']['mcp']; } return json_encode( $GLOBALS['db_grant'] ); }
		public function query( $sql ) {
			// All workers saw the same stale miss. The row now exists with seven slots left.
			if ( str_starts_with( $sql, 'INSERT IGNORE' ) ) { return 0; }
			if ( ! str_starts_with( $sql, 'UPDATE' ) ) { throw new RuntimeException( 'Unexpected counter write' ); }
			return $this->slots-- > 0 ? 1 : 0;
		}
	};
	$grant = $db_grant = Npcink_Toolbox\Public_Article_Grants::sanitize( array( 'workspace' => '1', 'mcp' => '2' ) );
	verify_search( array( 'workspace' => 1 ) === $grant );
	verify_search( array( 'workspace' => 0 ) === Npcink_Toolbox\Public_Article_Grants::sanitize( array( 'workspace' => '1x', 'mcp' => 3 ) ) );
	Access::register();
	foreach ( $init as $register ) { $register(); }
	verify_search( ! isset( $hooks['http_request_args'], $hooks['rest_dispatch_request'] ) );
	$local = $specs[ Access::LOCAL_SEARCH ];
	verify_search( ! isset( $specs[ Access::ABILITY ] ) && $local['permission_callback']() );
	verify_search( 'Public test' === $local['execute_callback']( array( 'query' => 'test' ) )['results'][0]['match'] );
	verify_search( 6 === $wpdb->slots );
	if ( ! getenv( 'NPCINK_TEST_TOOLKIT_ROOT' ) ) {
		echo "Workspace and paired search passed; normal MCP belongs to Toolkit.\n";
		return;
	}
	$db_grant['mcp'] = 2;
	Npcink_Abilities_Toolkit\Integration\Article_Search_Mcp::register();
	$execute = $specs[ Access::ABILITY ]['execute_callback'];
	$schema = $specs[ Access::ABILITY ]['output_schema'];
	verify_search( $schema === $local['output_schema'] && 5 === $schema['properties']['results']['maxItems'] );
	verify_search( array( 'keyword' ) === $specs[ Access::ABILITY ]['input_schema']['properties']['mode']['enum'] );
	verify_search( array( 'not_requested' ) === $schema['properties']['semantic']['enum'] );
	verify_search( ! in_array( 'match', $schema['properties']['results']['items']['required'], true ) );
	$check = $specs[ Access::ABILITY ]['permission_callback'];
	verify_search( $local['permission_callback']() && ! $check( array( 'mode' => 'keyword' ) ) );
	$user = 2;
	verify_search( ! $local['permission_callback']() && $check( array( 'mode' => 'keyword' ) ) );
	foreach ( array( array(), array( 'mode' => 'semantic' ), array( 'mode' => 'hybrid' ) ) as $paid ) {
		verify_search( ! $check( $paid ) );
	}
	$deny_cap = 'edit_others_posts';
	verify_search( ! $check( array( 'mode' => 'keyword' ) ) );
	$deny_cap = '';
	$site_search = static function ( $query ) use ( $hooks, $execute ) {
		$args = array( 'query' => $query, 'mode' => 'keyword' );
		$hooks['wp_before_execute_ability']( 'mcp-adapter/execute-ability', array( 'ability_name' => Access::ABILITY, 'parameters' => $args ) );
		return $execute( $args );
	};
	verify_search( 'Public test' === $site_search( 'test' )['results'][0]['match'] );
	$empty = $site_search( 'none' );
	verify_search( array() === $empty['results'] && false === $empty['partial'] );
	$incomplete = $site_search( 'offline' );
	verify_search( array() === $incomplete['results'] && true === $incomplete['partial'] );
	verify_search( 'keyword_unavailable' === $site_search( 'error' )->code );
	$wpdb->last_error = '';
	$deny_cap = 'edit_post';
	verify_search( array() === $site_search( 'Resources' )['results'] );
	$deny_cap = '';
	$before = $reads;
	verify_search( 'knowledge_denied' === $site_search( 'site-revoke' )->code && $before === $reads );
	verify_search( ! $check( array( 'mode' => 'keyword' ) ) );
	$db_grant['mcp'] = 2;
	verify_search( 'knowledge_limited' === $site_search( 'test' )->code && 7 === $calls );
	echo "Public search modes and authorization passed\n";
}
