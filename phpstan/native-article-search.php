<?php
/** Analysis-only declarations for the optional Cloud Addon search bridge. */
class Npcink_Cloud_Addon_Settings {
	public static function is_site_knowledge_delivery_enabled(): bool {}
}

function npcink_cloud_addon_dispatch_site_knowledge_runtime( array $runtime_payload, string $ability_name = '', string $contract_version = '' ) {}
