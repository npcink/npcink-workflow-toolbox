<?php
/** Analysis-only declarations for the optional Toolkit read projection. */
namespace Npcink_Abilities_Toolkit\Packages\Read_Definitions;

final class Smart_Ask_Projection {
	public static function limit_body( array $data, int $budget ): array {}
	public static function meaning( string $name, array $args, array $data ): array {}
	public static function with_queries( \Closure $guard ): self {}
	public function location( string $reference ): ?array {}
	public static function with_public_text( \Closure $guard ): self {}
	public function public_link( string $reference ): ?array {}
	public static function policy( string $name, bool $public_text = false, bool $queries = false ): ?array {}
	public function effective_scope( string $name, array $args ): array {}
	public function prepare( string $name, array $args, string &$issue = '', bool &$post_window = false, bool &$unavailable = false ): ?array {}
	public function read_post_window( array $input ): array|\WP_Error {}
	public function project( string $name, array $args, array $raw ): array {}
}
