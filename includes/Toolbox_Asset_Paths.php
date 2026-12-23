<?php
/**
 * Shared asset path and version helpers for the enqueue surfaces.
 *
 * Release packages ship .min siblings next to the readable sources (see
 * scripts/minify-assets.sh); enqueues prefer the .min sibling unless
 * SCRIPT_DEBUG is on or a local/development install has readable sources.
 *
 * @package Npcink_Toolbox
 */

namespace Npcink_Toolbox;

defined( 'ABSPATH' ) || exit;

trait Toolbox_Asset_Paths {

	private static array $resolved_asset_paths = array();

	private function asset_path( string $relative_path ): string {
		if ( array_key_exists( $relative_path, self::$resolved_asset_paths ) ) {
			return self::$resolved_asset_paths[ $relative_path ];
		}

		$min_path    = (string) preg_replace( '/\.(js|css)$/i', '.min.$1', $relative_path );
		$development = in_array( wp_get_environment_type(), array( 'local', 'development' ), true );
		if ( ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ) || ! file_exists( NPCINK_TOOLBOX_DIR . $min_path )
			|| ( $development && is_readable( NPCINK_TOOLBOX_DIR . $relative_path ) ) ) {
			$min_path = $relative_path;
		}

		self::$resolved_asset_paths[ $relative_path ] = $min_path;
		return $min_path;
	}

	private function asset_version( string $relative_path ): string {
		$path     = NPCINK_TOOLBOX_DIR . ltrim( $relative_path, '/' );
		$modified = file_exists( $path ) ? filemtime( $path ) : false;
		return NPCINK_TOOLBOX_VERSION . ( $modified ? '-' . (string) $modified : '' );
	}
}
