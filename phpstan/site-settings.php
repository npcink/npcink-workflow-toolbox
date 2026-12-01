<?php
/** Cross-plugin declarations for the Toolkit and Adapter site settings contract. */

namespace Npcink_Abilities_Toolkit\Support;

final class Site_Settings {
	public static function catalog(): array {}
	public static function can_review( string $key, string $section ): bool {}
	public static function input_spec( string $key, array $definition ): ?array {}
	public static function parse_value( string $raw, string $mode, string $key, array $definition ): ?string {}
	public static function current( string $key ): string {}
	public static function describe( string $key, string $value ): array {}
	/** @return array<string,mixed>|\WP_Error */
	public static function review( array $input ) {}
}

namespace Npcink\OpenClawAdapter\Admin;

final class Site_Setting_Action {
	public const ACTION = 'npcink_adapter_change_site_setting';
	public static function available(): bool {}
	public static function nonce_action( string $setting, string $expected, string $value ): string {}
}

final class Site_Timezone_Action {
	public const ACTION = 'npcink_adapter_change_site_timezone';
	public static function available(): bool {}
}
