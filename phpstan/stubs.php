<?php
/**
 * PHPStan bootstrap stubs for runtime symbols not discoverable from the
 * analysed paths or php-stubs/wordpress-stubs.
 *
 * @package Npcink_Toolbox
 */

// WordPress defines ARRAY_A as a global constant at runtime; the generated
// stubs only carry the wpdb class constant.
if ( ! defined( 'ARRAY_A' ) ) {
	define( 'ARRAY_A', 'ARRAY_A' );
}

// WordPress time/size constants are runtime defines the generated stubs
// do not export (same gap class as ARRAY_A).
if ( ! defined( 'WEEK_IN_SECONDS' ) ) {
	define( 'WEEK_IN_SECONDS', 604800 );
}
if ( ! defined( 'DAY_IN_SECONDS' ) ) {
	define( 'DAY_IN_SECONDS', 86400 );
}
if ( ! defined( 'HOUR_IN_SECONDS' ) ) {
	define( 'HOUR_IN_SECONDS', 3600 );
}
if ( ! defined( 'MB_IN_BYTES' ) ) {
	define( 'MB_IN_BYTES', 1048576 );
}
if ( ! defined( 'KB_IN_BYTES' ) ) {
	define( 'KB_IN_BYTES', 1024 );
}
if ( ! defined( 'GB_IN_BYTES' ) ) {
	define( 'GB_IN_BYTES', 1073741824 );
}

// Cross-plugin Cloud Addon seam, present only while npcink-cloud-addon is
// active; Toolbox guards the call with function_exists() at runtime.
if ( ! function_exists( 'npcink_cloud_addon_site_knowledge_change_bridge_health' ) ) {
	function npcink_cloud_addon_site_knowledge_change_bridge_health() {
		return array();
	}
}

// Plugin constants defined in the guarded bootstrap at the repository root;
// PHPStan's collector does not see past the early-return guard.
if ( ! defined( 'NPCINK_TOOLBOX_VERSION' ) ) {
	define( 'NPCINK_TOOLBOX_VERSION', '0.4.0' );
}
if ( ! defined( 'NPCINK_TOOLBOX_FILE' ) ) {
	define( 'NPCINK_TOOLBOX_FILE', __FILE__ );
}
if ( ! defined( 'NPCINK_TOOLBOX_DIR' ) ) {
	define( 'NPCINK_TOOLBOX_DIR', __DIR__ . '/../' );
}
if ( ! defined( 'NPCINK_TOOLBOX_URL' ) ) {
	define( 'NPCINK_TOOLBOX_URL', 'http://example.test/wp-content/plugins/npcink-workflow-toolbox/' );
}

// Optional two-source development transport provided by Cloud Addon.
if ( ! class_exists( 'Npcink_Cloud_Media_Batch_Transport' ) ) {
	final class Npcink_Cloud_Media_Batch_Transport {
		public static function is_enabled(): bool {
			return false;
		}

		/** @return array<string,mixed>|WP_Error */
		public static function recover( string $key, string $trace_id = '' ) {
			return array();
		}

		/**
		 * @param array<string,mixed> $file Source bytes and MIME.
		 * @return array{artifact_id:string,sha256:string}|WP_Error
		 */
		public static function upload_source( array $file, string $upload_key, string $trace_id = '' ) {
			return array( 'artifact_id' => '', 'sha256' => '' );
		}

		/**
		 * @param array<mixed> $sources Ordered source references.
		 * @return array<string,mixed>|WP_Error
		 */
		public static function submit( array $sources, string $key, int $quality = 82, string $trace_id = '' ) {
			return array();
		}
	}
}

// Optional Cloud Addon: signatures only, never loaded by WordPress.
if ( ! class_exists( 'Npcink_Cloud_Native_Media_Transport' ) ) {
	final class Npcink_Cloud_Native_Media_Transport {
		public static function managed(): bool {
			return false;
		}

		public static function managed_list_ids( array $ids, bool &$failed = false ): array {
			$failed = true;
			return array();
		}

		public static function available(): bool {
			return false;
		}

		/** @return array<array-key,mixed>|WP_Error Untrusted across plugin versions; validate IDs locally. */
		public static function search( string $query ) {
			return array();
		}
	}
}

if ( ! class_exists( 'Npcink_Cloud_Public_Site_Info' ) ) {
	final class Npcink_Cloud_Public_Site_Info {
		public static function current(): array { return array(); }
		public static function revision( array $facts ): string { return ''; }
		public static function project( string $entry, array $data ): array { return array(); }
	}
}
