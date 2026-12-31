<?php
namespace Npcink_Abilities_Toolkit\Packages\Read_Definitions {
	if ( getenv( 'NPCINK_TEST_TOOLKIT_ROOT' ) ) {
		require getenv( 'NPCINK_TEST_TOOLKIT_ROOT' ) . '/includes/Autoloader.php';
		\Npcink_Abilities_Toolkit\Autoloader::register();
	} else {
		// Standalone host tests only. Eligibility/query assertions run against the paired reader.
		final class Public_Post_Inventory {
			public function counts(): array { return array( 'post' => (array) wp_count_posts(), 'page' => (array) wp_count_posts( 'page' ) ); }
			public function publication_year( int $id ): string { return ''; }
			public function date_ids(): array { return get_posts( array( 'fields' => 'ids' ) ); }
			public function selected( array $ids ): array { return $ids ? get_posts() : array(); }
			public function oldest_modified( int $limit ): array { return array(); }
			public function verify(): void {}
		}
	}
}
namespace {
	function get_current_blog_id() { return $GLOBALS['inventory_blog'] ?? 1; }
	function get_current_user_id() { return $GLOBALS['inventory_user'] ?? 7; }
	function is_post_publicly_viewable( $post ) { return true; }
	function get_post( $id ) { return $GLOBALS['inventory_posts'][ $id ] ?? null; }
	$wpdb = new class {
		public $posts = 'wp_posts', $last_error = '', $checks = 0;
		public function prepare( $sql, ...$ids ) { return $ids; }
		public function get_results( $ids ) {
			++$this->checks;
			return empty( $GLOBALS['inventory_stale'] ) ? array_map( 'get_post', $ids ) : array();
		}
	};
	function check_inventory_delivery( callable $qa, callable $assert, bool $site ) {
		$request = new WP_REST_Request();
		$request->set_param( 'question', '哪些页面需要补充说明？' );
		\Npcink_Cloud_Runtime_Client_Factory::$requests = array();
		$checks = 0;
		$assert( is_wp_error( $qa( $request, static function () use ( &$checks ) { return ++$checks === 1; } ) ) && 2 === $checks && ! \Npcink_Cloud_Runtime_Client_Factory::$requests, 'Revoked host scope blocks dispatch.' );
		if ( ! getenv( 'NPCINK_TEST_TOOLKIT_ROOT' ) ) { return; }
		foreach ( array( 'inventory_stale', 'inventory_blog', 'inventory_user', 'inventory_denied' ) as $flag ) {
			$checks = 0;
			$result = $qa( $request, static function () use ( $flag, &$checks ) { if ( ++$checks === 2 ) { $GLOBALS[ $flag ] = 2; } return true; } );
			unset( $GLOBALS[ $flag ] );
			$assert( is_wp_error( $result ) && ! \Npcink_Cloud_Runtime_Client_Factory::$requests, $flag . ' stops delivery.' );
		}
		$GLOBALS['wpdb']->last_error = 'failed';
		$assert( is_wp_error( $qa( $request ) ) && ! \Npcink_Cloud_Runtime_Client_Factory::$requests, 'Read failures are not empty inventories.' );
		$GLOBALS['wpdb']->last_error = '';
		$GLOBALS['count_override'] = new WP_Error( 'failed', 'Count failed' );
		$assert( is_wp_error( $qa( $request ) ) && ! \Npcink_Cloud_Runtime_Client_Factory::$requests, 'Count errors never dispatch.' );
		$GLOBALS['count_override'] = (object) array( 'publish' => '0' );
		$GLOBALS['wpdb']->checks = 0;
		$qa( $request );
		unset( $GLOBALS['count_override'] );
		$requests = \Npcink_Cloud_Runtime_Client_Factory::$requests;
		$assert( 1 === count( $requests ) && 1 === $GLOBALS['wpdb']->checks && ! str_contains( json_encode( $requests ), 'PASSWORD_MARKER' ) && $site !== str_contains( json_encode( $requests ), 'Sample Public Title' ), 'One final verification and one correctly scoped QA request.' );
	}
}
