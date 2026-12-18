<?php
/**
 * The old transport must not read or forward code, regardless of the opt-in flag.
 *
 * @package Npcink_Toolbox
 */

define( 'ABSPATH', __DIR__ );

final class WP_Error {
	public function __construct( public string $code, public string $message, public array $data ) {}
}

final class WP_REST_Request {
	public function get_json_params(): array {
		throw new RuntimeException( 'The retired transport must not read the body.' );
	}
}

function __( $message, $domain ) {
	return $message;
}

function npcink_cloud_addon_execute_toolbox_code_preview_runtime( $payload ) {
	throw new RuntimeException( 'The retired transport must not call Cloud.' );
}

require __DIR__ . '/../includes/Editor_Code_Format.php';

function check_local_code_format( bool $enabled, int $status ): void {
	if ( $enabled !== Npcink_Toolbox\Editor_Code_Format::enabled() ) {
		throw new RuntimeException( 'Unexpected pilot availability.' );
	}
	$result = Npcink_Toolbox\Editor_Code_Format::request( new WP_REST_Request() );
	if ( 'npcink_code_format_local_only' !== $result->code || $status !== $result->data['status'] ) {
		throw new RuntimeException( 'The retired REST transport must reject every request.' );
	}
}

check_local_code_format( false, 404 );
define( 'NPCINK_TOOLBOX_CODE_FORMAT_PILOT', true );
check_local_code_format( true, 410 );
echo "PASS: the retired code preview transport never reads code or calls Cloud.\n";
