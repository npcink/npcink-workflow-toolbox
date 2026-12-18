<?php
/**
 * Opt-in, browser-local formatting for one selected editor Code block.
 *
 * @package Npcink_Toolbox
 */

namespace Npcink_Toolbox;

use WP_Error;
use WP_REST_Request;

defined( 'ABSPATH' ) || exit;

final class Editor_Code_Format {

	public static function enabled(): bool {
		return defined( 'NPCINK_TOOLBOX_CODE_FORMAT_PILOT' ) && true === constant( 'NPCINK_TOOLBOX_CODE_FORMAT_PILOT' );
	}

	/** The retired transport never reads input or forwards it, even with the local pilot enabled. */
	public static function request( WP_REST_Request $_request ): WP_Error {
		return new WP_Error(
			'npcink_code_format_local_only',
			__( 'The code preview is unavailable. The original code is unchanged.', 'npcink-workflow-toolbox' ),
			array( 'status' => self::enabled() ? 410 : 404 )
		);
	}
}
