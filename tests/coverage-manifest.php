<?php
/** Offline status dispatch; set NPCINK_TEST_ADDON_ROOT to load the actual connector. */
namespace Npcink_Toolbox {
	class Rest_Controller_Support {}
	class Provider_Client {
		public array $calls = array();
		public function get_site_knowledge_status( $args ) {
			$this->calls[] = $args;
			return array(); // Deliberately incomplete receipt.
		}
	}
	class Site_Knowledge_Auto_Sync {
		public static function health_snapshot() { return array(); }
		public static function cloud_boundary_projection( $bridge ) { return array(); }
	}
}
namespace {
	define( 'ABSPATH', __DIR__ );
	class WP_REST_Request {}
	class WP_Error { public function __construct( public $code ) {} }
	function rest_ensure_response( $value ) { return $value; }
	function absint( $value ) { return abs( (int) $value ); }
	function verify_manifest( $ok ) {
		if ( ! $ok ) { throw new RuntimeException( 'Manifest check failed at line ' . debug_backtrace()[0]['line'] ); }
	}
	function get_posts( $args ) {
		global $reads, $ids, $addon;
		++$reads;
		verify_manifest( $addon === ( 'Npcink_Cloud_Site_Knowledge_Runtime_Bridge' === ( debug_backtrace()[1]['class'] ?? '' ) ) );
		verify_manifest( 1001 === $args['posts_per_page'] && false === $args['has_password'] && 'modified' === $args['orderby'] && 'publish' === $args['post_status'] && array( 'post', 'page' ) === $args['post_type'] );
		return $ids;
	}
	$addon = (bool) getenv( 'NPCINK_TEST_ADDON_ROOT' );
	if ( $addon ) {
		require getenv( 'NPCINK_TEST_ADDON_ROOT' ) . '/includes/class-cloud-site-knowledge-runtime-bridge.php';
	}
	if ( in_array( '--legacy', $argv, true ) ) {
		verify_manifest( $addon && ! is_callable( array( 'Npcink_Cloud_Site_Knowledge_Runtime_Bridge', 'local_public_post_ids' ) ) );
		$addon = false;
	}
	require dirname( __DIR__ ) . '/includes/Rest_Site_Knowledge_Bridges.php';
	$client = new Npcink_Toolbox\Provider_Client();
	$bridge = new Npcink_Toolbox\Rest_Site_Knowledge_Bridges( $client );
	$reads = 0;
	$wpdb = (object) array( 'last_error' => 'query failed' );
	foreach ( array( array(), array( 1, 1 ), array( -1 ), null ) as $ids ) {
		$result = $bridge->site_knowledge_status( new WP_REST_Request() );
		verify_manifest( $result instanceof WP_Error && 'npcink_toolbox_coverage_unavailable' === $result->code && ! $client->calls );
		$wpdb->last_error = '';
	}
	foreach ( array( array(), range( 1, 1000 ), range( 1, 1001 ) ) as $ids ) {
		$result = $bridge->site_knowledge_status( new WP_REST_Request() );
		verify_manifest( ( count( $ids ) > 1000 ) === $result['article_manifest_has_more'] && array() === $result['article_index_statuses'] );
		verify_manifest( array_slice( $ids, 0, 1000 ) === end( $client->calls )['post_ids'] );
	}
	verify_manifest( 7 === $reads && 3 === count( $client->calls ) );
	echo ( $addon ? 'Addon' : 'Host' ) . ": 7 reads, 3 mock status calls, no dispatch on errors.\n";
}
