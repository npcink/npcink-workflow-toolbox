<?php
/** Limit a native admin list to locally permitted IDs, never a new content query. */
namespace Npcink_Toolbox;

defined( 'ABSPATH' ) || exit;

trait Native_Search_List {
	/** A bookmarked result is not proof of permission, even on a development site. */
	public function filter_list( \WP_Query $query ): void {
		if ( ! isset( $_GET['npcink_matches'] ) || ! is_admin() || ! $query->is_main_query()
			|| ! function_exists( 'get_current_screen' ) || self::SCREEN !== ( get_current_screen()->id ?? '' ) ) {
			return;
		}
		$raw = $_GET['npcink_matches'];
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
		// An empty post__in would display the entire library.
		$query->set( 'post__in', $ids ? array_values( $ids ) : array( 0 ) );
	}
}
