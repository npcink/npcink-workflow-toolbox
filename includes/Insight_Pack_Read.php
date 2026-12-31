<?php
/**
 * Request-local host permission checks for reports with WordPress post samples.
 *
 * @package Npcink_Toolbox
 */

namespace Npcink_Toolbox;

use Npcink_Abilities_Toolkit\Packages\Read_Definitions\Public_Post_Inventory;
use WP_Error;

defined( 'ABSPATH' ) || exit;

final class Insight_Pack_Read {
	/** Recheck the original REST request, not a synthetic Smart Ask delegate. */
	public static function open( ?callable $grant ): Public_Post_Inventory|WP_Error {
		if ( ! class_exists( Public_Post_Inventory::class ) ) {
			return new WP_Error( 'npcink_toolbox_review_reader_unavailable', 'Update Npcink Abilities Toolkit to read public samples.', array( 'status' => 503 ) );
		}
		try {
			if ( ! $grant || $grant() ) {
				return new Public_Post_Inventory();
			}
		} catch ( \Throwable $error ) {
			return self::denied();
		}
		return self::denied();
	}

	public static function verify( Public_Post_Inventory $inventory, ?callable $grant ): ?WP_Error {
		try {
			if ( $grant && ! $grant() ) {
				return self::denied();
			}
			$inventory->verify();
			return null;
		} catch ( \Throwable $error ) {
			return new WP_Error( 'npcink_toolbox_inventory_changed', 'Public sample unavailable or changed.', array( 'status' => 503 ) );
		}
	}

	private static function denied(): WP_Error {
		return new WP_Error( 'npcink_toolbox_ask_forbidden', __( 'Administrator permission required.', 'npcink-workflow-toolbox' ), array( 'status' => 403 ) );
	}
}
