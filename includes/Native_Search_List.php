<?php
/** Limit a native admin list to locally permitted IDs, never a new content query. */
namespace Npcink_Toolbox;

defined( 'ABSPATH' ) || exit;

trait Native_Search_List {
	private function permitted_list_ids( array $ids ): array {
		return $ids;
	}

	/** A bookmarked result is not proof of permission, even on a development site. */
	public function filter_list( \WP_Query $query ): void {
		if ( ! is_admin() || ! $query->is_main_query()
			|| ! function_exists( 'get_current_screen' ) || self::SCREEN !== ( get_current_screen()->id ?? '' ) ) {
			return;
		}
		$raw = filter_input( INPUT_GET, 'npcink_matches', FILTER_SANITIZE_FULL_SPECIAL_CHARS );
		if ( null === $raw ) {
			return;
		}
		$ids = array();
		if ( is_string( $raw ) && strlen( $raw ) <= 210 && preg_match( '/^[1-9][0-9]{0,18}(?:,[1-9][0-9]{0,18})*$/D', $raw ) && $this->allowed() ) {
			$parts = explode( ',', $raw );
			if ( count( $parts ) <= self::LIMIT ) {
				foreach ( $parts as $part ) {
					$id = (int) $part;
					if ( (string) $id === $part && $this->visible( $id ) ) {
						$ids[ $id ] = $id;
					}
				}
			}
		}
		$include = $query->get( 'post__in' );
		if ( $include ) {
			$ids = array_intersect( $ids, wp_parse_id_list( $include ) );
		}
		$ids = array_diff( $ids, wp_parse_id_list( $query->get( 'post__not_in' ) ) );
		if ( $ids ) {
			$ids = $this->permitted_list_ids( array_values( $ids ) );
		}
		// An empty post__in would display the entire library.
		$query->set( 'post__in', $ids ? array_values( $ids ) : array( 0 ) );
	}
}
