<?php
/**
 * Local interpretation of explicit requests to change a WordPress setting.
 *
 * @package Npcink_Toolbox
 */

namespace Npcink_Toolbox;

use Npcink_Abilities_Toolkit\Support\Site_Settings;
use Npcink\OpenClawAdapter\Admin\Site_Setting_Action;

defined( 'ABSPATH' ) || exit;

final class Smart_Ask_Settings {

	public static function available(): bool {
		return class_exists( Site_Settings::class ) && class_exists( Site_Setting_Action::class ) && Site_Setting_Action::available();
	}

	public static function shortcut(): string {
		return __( 'Which site settings can I change?', 'npcink-workflow-toolbox' );
	}

	/** @return array<string,mixed>|null */
	public static function resolve( string $question ): ?array {
		if ( ! class_exists( Site_Settings::class ) || ! current_user_can( 'manage_options' ) ) {
			return null;
		}
		$catalog = Site_Settings::catalog();
		if ( preg_match( '/\A(?:哪些(?:站点|网站|WordPress)?设置可以修改|可以修改哪些(?:站点|网站|WordPress)?设置|查看可修改的(?:站点|网站)?设置|which site settings can i change)[?？。.!！]?\z/iu', $question ) ) {
			if ( ! self::available() ) {
				return self::answer( __( 'Changing settings in the conversation is unavailable. Use WordPress Settings.', 'npcink-workflow-toolbox' ) );
			}
			$groups = array();
			foreach ( $catalog as $key => list( $label, $aliases, $section ) ) {
				if ( self::can_review( $key, $section ) ) {
					$groups[ $section ][] = self::setting_label( $label, $aliases );
				}
			}
			$names = array(
				'general'    => __( 'General', 'npcink-workflow-toolbox' ),
				'writing'    => __( 'Writing', 'npcink-workflow-toolbox' ),
				'reading'    => __( 'Reading', 'npcink-workflow-toolbox' ),
				'discussion' => __( 'Discussion', 'npcink-workflow-toolbox' ),
				'media'      => __( 'Media', 'npcink-workflow-toolbox' ),
			);
			$lines = array( __( 'One setting per request. Review its current and proposed values before applying.', 'npcink-workflow-toolbox' ) );
			foreach ( $groups as $section => $labels ) {
				$lines[] = '**' . ( $names[ $section ] ?? $section ) . '**: ' . implode( ', ', $labels );
			}
			return self::answer( implode( "\n\n", $lines ) );
		}
		if ( isset( $catalog['site_icon'] ) && preg_match( '/\A(?:(?:移除|删除)\s*(?:站点|网站)图标|remove (?:the )?site icon)[。.!！]?\z/iu', $question ) ) {
			return self::review( 'site_icon', '0', $catalog['site_icon'] );
		}

		$mode   = '';
		$part   = '';
		$raw    = '';
		$choose = false;
		if ( preg_match( '/\A(?:请\s*)?(?:帮我\s*)?(?:把|将)?\s*(?:本站的?|这个网站的?)?\s*(.{1,100}?)\s*(?:改为|改成|设置为|设为|调成|调整为|调整到|改到|设成)\s*(.{1,512})\z/u', $question, $match ) || preg_match( '/\A(?:please\s+)?(?:set|change)\s+(?:the\s+)?(.{1,100}?)\s+to\s+(.{1,512})\z/iu', $question, $match ) ) {
			$part = trim( $match[1] );
			$raw  = trim( $match[2] );
		} elseif ( preg_match( '/\A(?:请\s*)?(?:帮我\s*)?(开启|打开|启用|关闭|禁用|允许|禁止|enable|disable)\s*(.{1,100}?)[。.!！]?\z/iu', $question, $match ) ) {
			$mode = strtolower( $match[1] );
			$part = trim( $match[2] );
		} elseif ( preg_match( '/\A(?:请\s*)?(?:帮我\s*)?(?:设置|修改|更换|选择)\s*(.{1,100}?)[。.!！]?\z/u', $question, $match ) || preg_match( '/\A(?:please\s+)?(?:set|change|choose)\s+(?:the\s+)?(.{1,100}?)[.!]?\z/iu', $question, $match ) ) {
			$part   = trim( $match[1] );
			$choose = true;
		} else {
			return null;
		}

		foreach ( $catalog as $key => $definition ) {
			list( $label, $aliases ) = $definition;
			$names                   = array_merge( explode( '|', $aliases ), array( $key, str_replace( '_', ' ', $key ), $label ) );
			if ( ! in_array( strtolower( $part ), array_map( 'strtolower', $names ), true ) ) {
				continue;
			}
			if ( ! self::available() || ! self::can_review( $key, $definition[2] ) ) {
				return self::unavailable();
			}
			if ( $choose ) {
				return self::picker( $key, $definition );
			}
			$value = Site_Settings::parse_value( $raw, $mode, $key, $definition );
			if ( null === $value && 'homepage' === $key && '' !== $raw ) {
				return self::homepage_by_title( $raw, $definition );
			}
			if ( null === $value && in_array( $key, array( 'site_icon', 'homepage' ), true ) ) {
				return self::picker( $key, $definition );
			}
			return self::review( $key, $value, array( $label, $aliases ) );
		}
		return null;
	}

	private static function can_review( string $key, string $section ): bool {
		return Site_Settings::can_review( $key, $section );
	}

	/** Structured values from a live picker use the same review as typed requests. */
	public static function preview( string $key, string $value ): array {
		$definition = self::available() ? ( Site_Settings::catalog()[ $key ] ?? null ) : null;
		return $definition ? self::review( $key, $value, $definition ) : self::unavailable();
	}

	private static function unavailable(): array {
		return self::answer( __( 'Changing settings in the conversation is unavailable. Use WordPress Settings.', 'npcink-workflow-toolbox' ) );
	}

	private static function homepage_by_title( string $raw, array $definition ): array {
		if ( ! self::can_review( 'homepage', $definition[2] ) ) {
			return self::unavailable();
		}
		$title  = trim( preg_replace( '/[。.!！]\z/u', '', $raw ) ?? $raw );
		$title  = preg_replace( '/\A(?:「(.+)」|“(.+)”|"(.+)")\z/u', '$1$2$3', $title ) ?? $title;
		$result = self::picker( 'homepage', $definition );
		if ( '' === $title || ! isset( $result['setting_picker'] ) ) {
			return $result;
		}

		$pages = get_posts(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'has_password' => false,
				'title'        => $title,
				'numberposts'  => 9,
				'orderby'      => 'ID',
				'order'        => 'ASC',
			)
		);
		if ( count( $pages ) > 8 ) {
			return $result;
		}
		$posts_page = explode( ':', $result['setting_picker']['current'] )[2] ?? '0';
		$choices    = array();
		foreach ( $pages as $page ) {
			if ( $page->post_title !== $title || ! current_user_can( 'read_post', $page->ID ) ) {
				continue;
			}
			if ( (string) $page->ID === $posts_page ) {
				// The existing form can explicitly choose a different posts page.
				return $result;
			}
			$choices[] = array(
				'label' => $page->post_title,
				'path'  => '/' . rawurldecode( get_page_uri( $page ) ) . ' · #' . $page->ID,
				'value' => 'page:' . $page->ID . ':' . $posts_page,
			);
		}
		if ( 1 === count( $choices ) ) {
			return self::review( 'homepage', $choices[0]['value'], $definition );
		}
		if ( $choices ) {
			$result['setting_picker']['input']['choices'] = $choices;
		}
		return $result;
	}

	private static function picker( string $key, array $definition ): array {
		list( $label, $aliases, $section ) = $definition;
		if ( ! self::can_review( $key, $section ) ) {
			return self::unavailable();
		}
		$spec = Site_Settings::input_spec( $key, $definition );
		if ( ! $spec ) {
			return self::answer( __( 'Enter the desired value in your question, or use WordPress Settings.', 'npcink-workflow-toolbox' ) );
		}
		$current = Site_Settings::current( $key );
		$display = Site_Settings::describe( $key, $current );
		return self::answer( 'icon' === $spec['kind'] ? __( 'Choose a square image at least 512 × 512 pixels.', 'npcink-workflow-toolbox' ) : __( 'Choose a value to preview the change.', 'npcink-workflow-toolbox' ) ) + array(
			'setting_picker' => array(
				'setting' => $key,
				'label'   => self::setting_label( $label, $aliases ),
				'current' => $current,
				'display' => $display,
				'input'   => $spec,
			),
		);
	}

	private static function review( string $key, ?string $value, array $definition ): array {
		if ( ! self::available() ) {
			return self::answer( __( 'Changing settings in the conversation is unavailable. Use WordPress Settings.', 'npcink-workflow-toolbox' ) );
		}
		$review = Site_Settings::review(
			array(
				'setting' => $key,
				'value'   => $value,
			)
		);
		if ( is_wp_error( $review ) ) {
			return self::answer( __( 'That setting or value cannot be applied. Review it in WordPress Settings or enter a supported value.', 'npcink-workflow-toolbox' ) );
		}
		if ( $review['before'] === $review['after'] ) {
			return self::answer( __( 'This setting already has the requested value.', 'npcink-workflow-toolbox' ) );
		}
		if ( in_array( $key, array( 'site_icon', 'homepage', 'avatar_default' ), true ) ) {
			$review['display_before'] = Site_Settings::describe( $key, $review['before'] );
			$review['display_after']  = Site_Settings::describe( $key, $review['after'] );
		}
		$review['label'] = self::setting_label( $definition[0], $definition[1] );
		$review['url']   = admin_url( $review['page'] );
		$review['nonce'] = wp_create_nonce( Site_Setting_Action::nonce_action( $key, $review['before'], $review['after'] ) );
		return self::answer( __( 'Review this setting before applying the change.', 'npcink-workflow-toolbox' ) ) + array( 'setting_review' => $review );
	}

	private static function setting_label( string $label, string $aliases ): string {
		return 0 === strpos( determine_locale(), 'zh' ) ? explode( '|', $aliases )[0] : $label;
	}

	/** @return array<string,mixed> */
	private static function answer( string $message ): array {
		return array(
			'action'  => 'local_settings',
			'message' => $message,
			'run_id'  => '',
		);
	}
}
