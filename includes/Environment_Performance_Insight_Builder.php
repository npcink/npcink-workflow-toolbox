<?php
/**
 * Builds a de-identified environment / performance-inventory insight pack.
 *
 * Config and inventory only: WP/PHP versions, memory limits, bounded theme and
 * plugin lists, debug and object-cache booleans, content volume aggregates.
 * Never returns secrets, absolute paths, phpinfo dumps, raw logs, Lighthouse
 * scores, or real speed measurements.
 *
 * @package Npcink_Toolbox
 */

namespace Npcink_Toolbox;

defined( 'ABSPATH' ) || exit;

final class Environment_Performance_Insight_Builder {
	public const CONTRACT_VERSION = 'environment_performance_insight_pack.v1';
	public const ARTIFACT_TYPE    = 'environment_performance_insight_pack';

	/** Keep the existing pack allowlist independent of future snapshot additions. */
	private const SECTIONS = array(
		'runtime'         => 'wordpress_version php_version memory_limit max_execution_time is_multisite home_is_https site_is_https uploads_dir_writable wp_upload_max_bytes',
		'theme'           => 'stylesheet version',
		'plugins'         => 'active_plugin_count listed_plugin_count list_truncated list_limit active_plugins common_cache_plugins',
		'volume'          => 'published_posts published_pages attachment_count cron_event_hook_count autoload_options',
		'cache_and_debug' => 'using_ext_object_cache object_cache_dropin wp_debug wp_debug_display wp_debug_log script_debug savequeries',
	);

	/** @return array<string,mixed>|\WP_Error */
	public function build() {
		$ability = function_exists( 'wp_get_ability' ) ? wp_get_ability( 'npcink-abilities-toolkit/get-environment-snapshot' ) : null;
		if ( ! $ability ) {
			return new \WP_Error( 'npcink_toolbox_ask_toolkit', __( 'Site environment information is unavailable. Install, activate or update Npcink Abilities Toolkit.', 'npcink-workflow-toolbox' ), array( 'status' => 503 ) );
		}
		$args = array( 'sections' => array_keys( self::SECTIONS ) );
		if ( true !== $ability->check_permissions( $args ) ) {
			return new \WP_Error( 'npcink_toolbox_ask_forbidden', __( 'Administrator permission required.', 'npcink-workflow-toolbox' ), array( 'status' => 403 ) );
		}
		$generated_at = gmdate( 'c' );
		$snapshot     = $ability->execute( $args );
		if ( is_wp_error( $snapshot ) ) {
			return $snapshot;
		}
		foreach ( self::SECTIONS as $section => $fields ) {
			$keys = array_flip( explode( ' ', $fields ) );
			if ( ! is_array( $snapshot[ $section ] ?? null ) || array_diff_key( $keys, $snapshot[ $section ] ) ) {
				throw new \UnexpectedValueException( 'Incomplete environment snapshot.' );
			}
			$snapshot[ $section ] = array_intersect_key( $snapshot[ $section ], $keys );
		}
		$runtime                         = $snapshot['runtime'];
		$theme                           = $snapshot['theme'];
		$plugins                         = $snapshot['plugins'];
		$volume                          = $snapshot['volume'];
		$cache_debug                     = $snapshot['cache_and_debug'];
		$plugins['active_plugins']       = array_map(
			static fn( array $row ): array => array_intersect_key(
				$row,
				array(
					'slug'    => true,
					'version' => true,
				)
			),
			$plugins['active_plugins']
		);
		$plugins['common_cache_plugins'] = array_intersect_key( $plugins['common_cache_plugins'], array_flip( array( 'redis_object_cache', 'memcached', 'wp_super_cache', 'w3_total_cache', 'litespeed_cache' ) ) );
		$volume['autoload_options']      = array_intersect_key( $volume['autoload_options'], array_flip( array( 'available', 'option_count', 'approx_bytes', 'reason' ) ) );
		// Report the effective flag, not WP_DEBUG_DISPLAY in isolation.
		$cache_debug['wp_debug_display'] = $cache_debug['wp_debug'] && $cache_debug['wp_debug_display'];
		$signals                         = $this->inventory_signals( $runtime, $theme, $plugins, $volume, $cache_debug );
		$findings                        = $this->build_findings( $signals, $plugins );

		usort(
			$findings,
			static function ( array $left, array $right ): int {
				$left_score  = (int) ( $left['priority_score'] ?? 0 );
				$right_score = (int) ( $right['priority_score'] ?? 0 );
				if ( $left_score === $right_score ) {
					return strcmp( (string) ( $left['id'] ?? '' ), (string) ( $right['id'] ?? '' ) );
				}

				return $right_score <=> $left_score;
			}
		);
		$findings = array_slice( $findings, 0, 8 );

		return array(
			'artifact_type'          => self::ARTIFACT_TYPE,
			'contract_version'       => self::CONTRACT_VERSION,
			'version'                => 1,
			'run_id'                 => 'environment-performance-' . gmdate( 'YmdHis' ),
			'site_id'                => $this->site_id(),
			'generated_at'           => $generated_at,
			'write_posture'          => 'suggestion_only',
			'direct_wordpress_write' => false,
			'cloud_required'         => false,
			'core_proposal_created'  => false,
			'measurement_kind'       => 'config_and_inventory_only',
			'summary'                => $this->summary( $runtime, $plugins, $volume, $cache_debug, $findings ),
			'runtime'                => $runtime,
			'theme'                  => $theme,
			'plugins'                => $plugins,
			'volume'                 => $volume,
			'cache_and_debug'        => $cache_debug,
			'inventory_signals'      => $signals,
			'top_findings'           => $findings,
			'opportunities'          => $this->opportunities( $findings ),
			'safety'                 => array(
				'operator_review_required' => true,
				'direct_wordpress_write'   => false,
				'automatic_core_proposal'  => false,
				'secrets_returned'         => false,
				'absolute_paths_returned'  => false,
				'phpinfo_returned'         => false,
				'raw_logs_returned'        => false,
				'speed_score_returned'     => false,
				'lighthouse_run'           => false,
				'cloud_called'             => false,
				'local_scheduler_created'  => false,
				'custom_tables_created'    => false,
				'config_written'           => false,
			),
		);
	}

	/**
	 * @param array<string,mixed> $runtime Runtime.
	 * @param array<string,mixed> $theme Theme.
	 * @param array<string,mixed> $plugins Plugins.
	 * @param array<string,mixed> $volume Volume.
	 * @param array<string,mixed> $cache_debug Cache/debug.
	 * @return array<string,mixed>
	 */
	private function inventory_signals( array $runtime, array $theme, array $plugins, array $volume, array $cache_debug ): array {
		$php       = (string) ( $runtime['php_version'] ?? '' );
		$mem       = (string) ( $runtime['memory_limit'] ?? '' );
		$mem_bytes = $this->memory_to_bytes( $mem );

		return array(
			'measurement_kind'        => 'config_and_inventory_only',
			'php_version'             => $php,
			'wordpress_version'       => (string) ( $runtime['wordpress_version'] ?? '' ),
			'memory_limit'            => $mem,
			'memory_limit_bytes'      => $mem_bytes,
			'memory_looks_low'        => ( null !== $mem_bytes && $mem_bytes > 0 && $mem_bytes < 128 * 1024 * 1024 ),
			'active_plugin_count'     => (int) ( $plugins['active_plugin_count'] ?? 0 ),
			'plugin_list_truncated'   => ! empty( $plugins['list_truncated'] ),
			'using_ext_object_cache'  => ! empty( $cache_debug['using_ext_object_cache'] ),
			'object_cache_dropin'     => ! empty( $cache_debug['object_cache_dropin'] ),
			'wp_debug_display'        => ! empty( $cache_debug['wp_debug_display'] ),
			'wp_debug'                => ! empty( $cache_debug['wp_debug'] ),
			'home_is_https'           => ! empty( $runtime['home_is_https'] ),
			'published_total'         => (int) ( $volume['published_posts'] ?? 0 ) + (int) ( $volume['published_pages'] ?? 0 ),
			'attachment_count'        => (int) ( $volume['attachment_count'] ?? 0 ),
			'theme_stylesheet'        => (string) ( $theme['stylesheet'] ?? '' ),
			'any_common_cache_plugin' => in_array( true, array_values( is_array( $plugins['common_cache_plugins'] ?? null ) ? $plugins['common_cache_plugins'] : array() ), true ),
		);
	}

	/**
	 * @param array<string,mixed>             $signals Signals.
	 * @param array<string,mixed>             $plugins Plugins.
	 * @return array<int,array<string,mixed>>
	 */
	private function build_findings( array $signals, array $plugins ): array {
		$findings = array();
		$count    = (int) ( $signals['active_plugin_count'] ?? 0 );

		if ( ! empty( $signals['wp_debug_display'] ) ) {
			$findings[] = $this->finding(
				'debug_display_on',
				__( 'Debug display may be on for visitors', 'npcink-workflow-toolbox' ),
				'debug_posture',
				88,
				'high',
				__( 'WP_DEBUG_DISPLAY looks enabled. That can slow pages and show internal messages to visitors.', 'npcink-workflow-toolbox' ),
				__( 'Debug output is meant for troubleshooting, not everyday visitors.', 'npcink-workflow-toolbox' ),
				__( 'Ask your host or developer to turn off front-end debug display after fixing issues. Toolbox will not change wp-config.', 'npcink-workflow-toolbox' ),
				'manual_review_only',
				array()
			);
		} elseif ( ! empty( $signals['wp_debug'] ) ) {
			$findings[] = $this->finding(
				'debug_mode_on',
				__( 'Debug mode appears to be on', 'npcink-workflow-toolbox' ),
				'debug_posture',
				70,
				'medium',
				__( 'WP_DEBUG is enabled. Fine while troubleshooting; leave it off for normal days.', 'npcink-workflow-toolbox' ),
				__( 'Debug mode can add overhead.', 'npcink-workflow-toolbox' ),
				__( 'Confirm with whoever manages the server whether debug should stay on. Suggestion only.', 'npcink-workflow-toolbox' ),
				'manual_review_only',
				array()
			);
		}

		if ( empty( $signals['using_ext_object_cache'] ) && empty( $signals['object_cache_dropin'] ) && empty( $signals['any_common_cache_plugin'] ) ) {
			$findings[] = $this->finding(
				'no_object_cache_signal',
				__( 'No object cache signal showed up', 'npcink-workflow-toolbox' ),
				'cache_inventory',
				72,
				'medium',
				__( 'This inventory did not see an object-cache drop-in or a common cache plugin. That is not a speed score—only a missing helper signal.', 'npcink-workflow-toolbox' ),
				__( 'Object cache can reduce repeated database work on busy sites.', 'npcink-workflow-toolbox' ),
				__( 'Ask your host whether object cache is available, or review caching plugins carefully. Do not treat this as a lab speed test.', 'npcink-workflow-toolbox' ),
				'manual_review_only',
				array()
			);
		}

		if ( ! empty( $signals['memory_looks_low'] ) ) {
			$findings[] = $this->finding(
				'memory_limit_looks_low',
				__( 'PHP memory limit looks low on paper', 'npcink-workflow-toolbox' ),
				'runtime_config',
				75,
				'medium',
				sprintf(
					/* translators: %s: memory_limit string. */
					__( 'memory_limit is set to %s. That may be tight for a large admin or many plugins—this is a config reading, not a measured crash.', 'npcink-workflow-toolbox' ),
					(string) ( $signals['memory_limit'] ?? '' )
				),
				__( 'Low PHP memory limits sometimes cause failed admin tasks.', 'npcink-workflow-toolbox' ),
				__( 'Ask the host whether raising the PHP memory limit is appropriate. Toolbox will not edit server config.', 'npcink-workflow-toolbox' ),
				'manual_review_only',
				array()
			);
		}

		if ( $count >= 40 ) {
			$findings[] = $this->finding(
				'many_active_plugins',
				__( 'Quite a few plugins are active', 'npcink-workflow-toolbox' ),
				'plugin_inventory',
				68,
				$count >= 60 ? 'high' : 'medium',
				sprintf(
					/* translators: %d: active plugin count. */
					__( '%d plugins are active. More plugins often mean more work for each page—still not a measured speed score.', 'npcink-workflow-toolbox' ),
					$count
				),
				__( 'Unused plugins add maintenance and sometimes load cost.', 'npcink-workflow-toolbox' ),
				__( 'In Plugins, turn off anything you no longer need, then watch the site. Suggestion only; no automatic deactivation.', 'npcink-workflow-toolbox' ),
				'manual_review_only',
				array()
			);
		}

		if ( empty( $signals['home_is_https'] ) ) {
			$findings[] = $this->finding(
				'home_not_https',
				__( 'Site address may not be using HTTPS', 'npcink-workflow-toolbox' ),
				'transport',
				80,
				'high',
				__( 'home_url does not start with https:// in this inventory.', 'npcink-workflow-toolbox' ),
				__( 'HTTPS protects visitors and is expected by modern browsers.', 'npcink-workflow-toolbox' ),
				__( 'Check Settings → General and your host SSL panel. Toolbox will not rewrite URLs.', 'npcink-workflow-toolbox' ),
				'manual_review_only',
				array()
			);
		}

		unset( $plugins );

		return $findings;
	}

	/**
	 * @param array<string,mixed>             $runtime Runtime.
	 * @param array<string,mixed>             $plugins Plugins.
	 * @param array<string,mixed>             $volume Volume.
	 * @param array<string,mixed>             $cache_debug Cache/debug.
	 * @param array<int,array<string,mixed>>  $findings Findings.
	 * @return array<string,mixed>
	 */
	private function summary( array $runtime, array $plugins, array $volume, array $cache_debug, array $findings ): array {
		return array(
			'measurement_kind'       => 'config_and_inventory_only',
			'wordpress_version'      => (string) ( $runtime['wordpress_version'] ?? '' ),
			'php_version'            => (string) ( $runtime['php_version'] ?? '' ),
			'memory_limit'           => (string) ( $runtime['memory_limit'] ?? '' ),
			'active_plugin_count'    => (int) ( $plugins['active_plugin_count'] ?? 0 ),
			'listed_plugin_count'    => (int) ( $plugins['listed_plugin_count'] ?? 0 ),
			'plugin_list_truncated'  => ! empty( $plugins['list_truncated'] ),
			'published_posts'        => (int) ( $volume['published_posts'] ?? 0 ),
			'published_pages'        => (int) ( $volume['published_pages'] ?? 0 ),
			'using_ext_object_cache' => ! empty( $cache_debug['using_ext_object_cache'] ),
			'wp_debug_display'       => ! empty( $cache_debug['wp_debug_display'] ),
			'top_finding_count'      => count( $findings ),
		);
	}

	/**
	 * @param array<int,array<string,mixed>> $findings Findings.
	 * @return array<int,array<string,mixed>>
	 */
	private function opportunities( array $findings ): array {
		$out = array();
		foreach ( array_slice( $findings, 0, 5 ) as $finding ) {
			$out[] = array(
				'id'                 => (string) ( $finding['id'] ?? '' ),
				'title'              => (string) ( $finding['title'] ?? '' ),
				'recommended_action' => (string) ( $finding['recommended_action'] ?? '' ),
				'write_boundary'     => (string) ( $finding['write_boundary'] ?? 'manual_review_only' ),
			);
		}

		return $out;
	}

	/**
	 * @param array<int,array<string,mixed>> $source_refs Refs.
	 * @return array<string,mixed>
	 */
	private function finding( string $id, string $title, string $issue_type, int $priority_score, string $severity, string $evidence_summary, string $impact, string $recommended_action, string $write_boundary, array $source_refs ): array {
		return array(
			'id'                     => $id,
			'title'                  => $title,
			'issue_type'             => $issue_type,
			'category'               => 'environment_performance',
			'priority_score'         => $priority_score,
			'severity'               => $severity,
			'evidence_summary'       => $evidence_summary,
			'impact'                 => $impact,
			'recommended_action'     => $recommended_action,
			'write_boundary'         => $write_boundary,
			'direct_wordpress_write' => false,
			'source_refs'            => $source_refs,
		);
	}


	private function memory_to_bytes( string $value ): ?int {
		$value = trim( $value );
		if ( '' === $value || '-1' === $value ) {
			return null;
		}
		if ( ! preg_match( '/^(\d+)\s*([KMG])?B?$/i', $value, $m ) ) {
			if ( ctype_digit( $value ) ) {
				return (int) $value;
			}

			return null;
		}
		$n = (int) $m[1];
		$u = strtoupper( (string) ( $m[2] ?? '' ) );
		if ( 'K' === $u ) {
			return $n * 1024;
		}
		if ( 'M' === $u ) {
			return $n * 1024 * 1024;
		}
		if ( 'G' === $u ) {
			return $n * 1024 * 1024 * 1024;
		}

		return $n;
	}

	private function site_id(): string {
		$host = '';
		if ( function_exists( 'home_url' ) ) {
			$host = (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST );
		}

		return '' !== $host ? sanitize_text_field( $host ) : 'local-site';
	}
}
