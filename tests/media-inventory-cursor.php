<?php
/** Test the actual Toolbox dispatch without starting an index run. */
namespace Npcink_Toolbox {
	class Provider_Client_Support {
		protected function sanitize_absint_list( $ids ) { return $ids; }
	}
}
namespace {
	define( 'ABSPATH', __DIR__ );
	require dirname( __DIR__ ) . '/includes/Provider_Client.php';
	function verify_cursor( $ok ) {
		if ( ! $ok ) { throw new RuntimeException( 'Failed at line ' . debug_backtrace()[0]['line'] ); }
	}
	class WP_Error {
		public function __construct( public $code ) {}
	}
	function __( $text ) { return $text; }
	function absint( $value ) { return abs( (int) $value ); }
	function is_wp_error( $value ) { return $value instanceof WP_Error; }
	function current_user_can( $cap ) { return 'upload_files' === $cap; }
	function npcink_abilities_toolkit_get_registered() {
		return array( 'npcink-abilities-toolkit/get-media-inventory-health' => array( 'execute_callback' => static function ( $args ) {
			++$GLOBALS['reads'];
			verify_cursor( array( 33, 39 ) === $args['attachment_ids'] );
			return array( 'success' => true, 'data' => array( 'items' => array(), 'total' => 0 ) );
		} ) );
	}
	$wpdb = new class {
		public $posts = 'wp_posts', $last_error = '', $rows = array(), $calls = 0;
		public function prepare( $sql, ...$args ) { return $sql; }
		public function get_col( $sql ) { ++$this->calls; return $this->rows; }
	};
	$reads = 0;
	$client = ( new ReflectionClass( Npcink_Toolbox\Provider_Client::class ) )->newInstanceWithoutConstructor();
	$input = array( 'after_id' => 32, 'per_page' => 2 );
	$result = $client->refresh_site_media_index_batch( $input );
	verify_cursor( is_wp_error( $result ) && 'npcink_toolbox_site_media_toolkit_unavailable' === $result->code && 0 === $wpdb->calls );
	if ( getenv( 'NPCINK_TEST_TOOLKIT_ROOT' ) ) {
		require getenv( 'NPCINK_TEST_TOOLKIT_ROOT' ) . '/includes/Packages/Read_Definitions/Media_Inventory_Cursor.php';
		$wpdb->last_error = 'failed';
		$result = $client->refresh_site_media_index_batch( $input );
		verify_cursor( is_wp_error( $result ) && 'npcink_media_window_unavailable' === $result->code && 0 === $reads );
		$wpdb->last_error = '';
		$result = $client->refresh_site_media_index_batch( $input );
		verify_cursor( 'empty' === $result['status'] && ! $result['has_more'] && 32 === $result['next_cursor']['after_id'] && 0 === $reads );
		$wpdb->rows = array( '33', '39', '44' );
		$result = $client->refresh_site_media_index_batch( $input );
		verify_cursor( $result['has_more'] && 39 === $result['next_cursor']['after_id'] && 1 === $reads && 3 === $wpdb->calls );
		echo "Cross-repo media cursor passed.\n";
	}
	echo "Missing media cursor denied.\n";
}
