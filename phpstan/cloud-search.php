<?php
namespace Npcink_Cloud_Addon\Search;
final class Native_Article_Search {
	public function public_matches( string $raw, callable $grant ): ?array {}
}
final class Native_Media_Search {
	public function description_ids( string $raw ): array|\WP_Error {}
	/** @phpstan-impure Authorization can be revoked during evidence reads. */
	public function can_return( array $ids ): bool {}
}
