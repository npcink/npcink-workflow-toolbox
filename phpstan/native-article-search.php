<?php
/** Analysis-only declarations for the optional Cloud Addon search bridge. */
class Npcink_Cloud_Addon_Settings {
	public static function is_site_knowledge_delivery_enabled(): bool {}
}

function npcink_cloud_addon_dispatch_site_knowledge_runtime( array $runtime_payload, string $ability_name = '', string $contract_version = '' ) {}

class Npcink_Cloud_WordPress_AI_Connector {
	public static function is_model_available( string $id ): bool {}
	public static function using_workspace_model(): bool {}
	public static function in_workspace_turn(): bool {}
}

final class Npcink_Cloud_Managed_Agent {
	public static function can_classify(): bool {}
	public static function can_query_public_content(): bool {}
	public static function can_list_recent_posts(): bool {}
}
