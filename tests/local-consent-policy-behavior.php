<?php
/** Isolated host fixture: no real posts or attachments. */
define( 'ABSPATH', __DIR__ . '/' );
require_once dirname( __DIR__ ) . '/includes/Rest_Local_Admin_Consent.php';
class WP_Error {
	public function __construct( public string $code, $message = '', $data = array() ) {}
}
class WP_REST_Request {
	public function get_param( $key ) { return array( 'post_id' => 1, 'attachment_id' => 2, 'candidate' => array( 'title' => 'Image', 'url' => 'https://example.test/image' ) )[ $key ] ?? null; }
	public function get_header( $key ) { return 'test'; }
}
function current_user_can( $cap, $id = 0 ) { return $id !== ( $GLOBALS['denied'] ?? -1 ); }
function get_post( $id ) { return (object) array( 'ID' => $id ); }
function get_post_type( $post ) { return 'attachment'; }
function wp_attachment_is_image( $id ) { return true; }
function absint( $id ) { return abs( (int) $id ); }
function __( $s ) { return $s; }
function sanitize_text_field( $s ) { return $s; }
function sanitize_key( $s ) { return $s; }
function esc_url_raw( $s ) { return $s; }
function get_current_user_id() { return 7; }
function get_post_thumbnail_id( $id ) { return $GLOBALS['thumbnail']; }
function set_post_thumbnail( $id, $image ) { $GLOBALS['writes'][] = $image; if ( 3 === $image && ! empty( $GLOBALS['refuse_restore'] ) ) { return false; } $GLOBALS['thumbnail'] = $image; return true; }
function delete_post_thumbnail( $id ) { $GLOBALS['writes'][] = 0; if ( ! empty( $GLOBALS['refuse_restore'] ) ) { return false; } $GLOBALS['thumbnail'] = 0; return true; }
function is_wp_error( $v ) { return $v instanceof WP_Error; }
function rest_ensure_response( $v ) { return $v; }
function apply_filters( $hook, $default, $event, $data ) {
	if ( 'set_featured_image' !== $data['operation_classification']['decision_envelope']['operation_kind'] ) { throw new RuntimeException( 'Wrong audit target' ); }
	$GLOBALS['events'][] = $event;
	if ( 'local_admin_consent.completed' === $event && ! empty( $GLOBALS['concurrent'] ) ) { $GLOBALS['thumbnail'] = 4; }
	return $event === $GLOBALS['failure'] ? new WP_Error( 'audit' ) : array( 'event_id' => 1 );
}
function check_consent( $ok ) { if ( ! $ok ) { throw new RuntimeException( 'Unexpected consent result' ); } }
$bridge = new Npcink_Toolbox\Rest_Local_Admin_Consent();
$call = static fn() => $bridge->local_admin_consent_featured_image( new WP_REST_Request() );
$thumbnail = 3;
$writes = $events = array();
check_consent( 'npcink_toolbox_local_consent_core_audit_unavailable' === $call()->code && ! $writes );
if ( ! empty( $argv[1] ) ) {
	require_once $argv[1] . '/includes/Governance/Operation_Classifier.php';
} else {
	class Consent_Core_Fixture {
		const SOURCE_WP_ADMIN_UI = 'wp_admin_ui', ACTOR_PRESENT_CLICK = 'present_click', PREVIEW_EXACT_FINAL = 'exact_final', SCOPE_ONE_OBJECT = 'one_object', REVERSIBILITY_EASY_UNDO = 'easy_undo', KIND_SET_FEATURED_IMAGE = 'set_featured_image', CLASSIFICATION_LOCAL_ADMIN_CONSENT = 'local_admin_consent';
		public function classify( $input ) { return array( 'classification' => $GLOBALS['decision'], 'decision_envelope' => $input, 'policy_version' => 'operation-classification-v1' ); }
	}
	class_alias( Consent_Core_Fixture::class, 'Npcink\GovernanceCore\Governance\Operation_Classifier' );
	$decision = 'core_proposal_required';
	check_consent( 'npcink_toolbox_local_featured_image_classification_rejected' === $call()->code && ! $events && ! $writes );
	$decision = 'local_admin_consent';
}
$denied = 2;
check_consent( is_wp_error( $call() ) && ! $writes && ! $events );
$denied = -1;
$failure = 'local_admin_consent.requested';
check_consent( is_wp_error( $call() ) && ! $writes );
$failure = 'local_admin_consent.completed';
check_consent( is_wp_error( $call() ) && array( 2, 3 ) === $writes && 3 === $thumbnail );
foreach ( array( 3, 0 ) as $original ) {
	$refuse_restore = true;
	$thumbnail = $original;
	$writes = array();
	check_consent( 'npcink_toolbox_local_featured_image_restore_unconfirmed' === $call()->code && 2 === $thumbnail && array( 2, $original ) === $writes );
}
$refuse_restore = false;
$thumbnail = 0;
check_consent( 'npcink_toolbox_local_featured_image_completion_audit_failed' === $call()->code && 0 === $thumbnail );
$concurrent = true;
$thumbnail = 3;
$writes = array();
check_consent( 'npcink_toolbox_local_featured_image_restore_unconfirmed' === $call()->code && 4 === $thumbnail && array( 2 ) === $writes );
$concurrent = false;
$events = array();
$failure = '';
check_consent( 'completed' === $call()['status'] && 2 === $thumbnail && array( 'local_admin_consent.requested', 'local_admin_consent.completed' ) === $events );
echo "Local consent checks passed.\n";
