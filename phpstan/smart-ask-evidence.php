<?php
/** Analysis-only declarations for the optional Toolkit read projection. */
namespace Npcink_Abilities_Toolkit\Packages\Read_Definitions;

final class Public_Post_Inventory {
	public function publication_year( int $id ): string { return ''; }
	public function date_ids(): array {}
	public function counts(): array {}
	/** @return list<\WP_Post> */
	public function selected( array $ids ): array {}
	/** @return list<\WP_Post> */
	public function oldest_modified( int $limit ): array {}
	public function verify(): void {}
}

final class Media_Inventory_Cursor {
	public static function read( int $after, int $size, callable $inventory ): array|\WP_Error {}
}

final class Public_Article_Search {
	public static function reserve(): bool {}
	public static function local_search_schema(): array {}
	public static function recent_ids( int $limit ): array|\WP_Error {}
	public function search( string $query, callable $grant ): array|\WP_Error {}
	public function fragment( int $id, string $query, callable $grant ): ?string {}
}

final class Smart_Ask_Projection {
	public static function visible( int $id ): bool {}
	public function listed_posts( array $items ): array {}
	public static function visible_posts( array $ids ): bool {}
	public static function public_article_text( int $id ): ?string {}
	public static function public_match( int $id, string $query ): ?string {}
	public static function limit_body( array $data, int $budget ): array {}
	public static function meaning( string $name, array $args, array $data ): array {}
	public static function with_queries( \Closure $guard ): self {}
	public function location( string $reference ): ?array {}
	public static function with_public_text( \Closure $guard ): self {}
	public function public_link( string $reference ): ?array {}
	public function set_public_profile( \Closure $project ): void {}
	public static function public_identifier_sources(): array {}
	public static function batch_policy( object $single, array $policy, ?\Closure $owns = null ): array {}
	public function prepare_batch( object $single, array $args, ?\Closure $owns = null ): ?array {}
	public static function project_batch( array $call, $raw ): ?array {}
	public static function policy( string $name, bool $public_text = false, bool $queries = false, bool $profile = false ): ?array {}
	public function effective_scope( string $name, array $args ): array {}
	public function prepare( string $name, array $args, string &$issue = '', bool &$post_window = false, bool &$unavailable = false ): ?array {}
	public function read_post_window( array $input ): array|\WP_Error {}
	public function project( string $name, array $args, array $raw ): array {}
}

final class Public_Content_Sample {
	public function window( string $order, int $limit ): array|\WP_Error {}
	public function item( int $id ): array|\WP_Error {}
	public function verify(): bool|\WP_Error {}
}

namespace WordPress\AI;

function normalize_content( string $content ): string {}

namespace WordPress\AI\Experiments\AI_Workspace;

class AI_Workspace {
	public static function user_can_use(): bool {}
}
class Turn_Context {
	public static function is_active(): bool {}
}
