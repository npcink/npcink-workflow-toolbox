<?php
/**
 * Shared public post sampling for structure and page quality. No persisted state.
 *
 * @package Npcink_Toolbox
 */

namespace Npcink_Toolbox;

use Npcink_Abilities_Toolkit\Packages\Read_Definitions\Public_Post_Inventory;

defined( 'ABSPATH' ) || exit;

trait Public_Insight_Sampling {
	private Public_Post_Inventory $inventory;

	public function __construct( Public_Post_Inventory $inventory ) {
		$this->inventory = $inventory;
	}

	/** Bounded sample size; filterable, clamped to keep the Cloud payload small. */
	public static function sample_limit(): int {
		$limit = self::SAMPLE_LIMIT_DEFAULT;
		if ( function_exists( 'apply_filters' ) ) {
			$limit = (int) apply_filters( self::SAMPLE_LIMIT_FILTER, $limit );
		}

		return max( self::SAMPLE_LIMIT_MIN, min( self::SAMPLE_LIMIT_MAX, $limit ) );
	}

	/**
	 * Splits date-ordered IDs into oldest/middle/newest thirds and picks evenly
	 * spaced IDs from each (deterministic systematic sampling). Pure: no WP calls.
	 *
	 * @param array<int,int> $ids_by_date Published IDs, oldest first.
	 * @return array<string,array{population:int,ids:array<int,int>,first_id:int,last_id:int}>
	 */
	public static function plan_strata( array $ids_by_date, int $limit ): array {
		$ids    = array_values( array_map( 'intval', $ids_by_date ) );
		$total  = count( $ids );
		$keys   = array_keys( self::STRATA );
		$k      = count( $keys );
		$limit  = max( 0, $limit );
		$plan   = array();
		$offset = 0;
		foreach ( $keys as $index => $key ) {
			$size    = intdiv( $total, $k ) + ( $index >= $k - ( $total % $k ) ? 1 : 0 );
			$slice   = array_slice( $ids, $offset, $size );
			$offset += $size;
			// Remainder of the budget goes to the newest strata first.
			$quota  = intdiv( $limit, $k ) + ( $index >= $k - ( $limit % $k ) ? 1 : 0 );
			$quota  = min( $quota, $size );
			$picked = array();
			if ( $quota > 0 ) {
				$step = $size / $quota;
				for ( $i = 0; $i < $quota; $i++ ) {
					$picked[] = $slice[ (int) floor( $i * $step + $step / 2 ) ];
				}
			}
			$plan[ $key ] = array(
				'population' => $size,
				'ids'        => $picked,
				'first_id'   => $size > 0 ? (int) $slice[0] : 0,
				'last_id'    => $size > 0 ? (int) $slice[ $size - 1 ] : 0,
			);
		}

		return $plan;
	}

	/**
	 * Bounded public titles + structure flags only. Body is read locally for word
	 * count and never returned.
	 *
	 * @param array<string,array<string,mixed>> $plan Strata plan.
	 * @return array<int,array<string,mixed>>
	 */
	private function collect_public_sample( array $plan, bool $coverage_only = false ): array {
		$stratum_of = array();
		$lanes      = array();
		foreach ( array_reverse( $plan, true ) as $key => $row ) {
			$lanes[ $key ] = array_values( (array) $row['ids'] );
			foreach ( $lanes[ $key ] as $id ) {
				$stratum_of[ (int) $id ] = (string) $key;
			}
		}
		// Interleave newest/middle/oldest so short prefixes (title samples, refs) span all strata.
		$order = array();
		for ( $i = 0, $max = max( array_map( 'count', $lanes ?: array( array() ) ) ); $i < $max; $i++ ) {
			foreach ( $lanes as $lane ) {
				if ( isset( $lane[ $i ] ) ) {
					$order[] = (int) $lane[ $i ];
				}
			}
		}
		if ( empty( $order ) ) {
			return array();
		}

		$sample = array();
		foreach ( $this->inventory->selected( $order ) as $post ) {
			$post_id   = (int) $post->ID;
			$thumbnail = function_exists( 'get_post_thumbnail_id' ) ? get_post_thumbnail_id( $post_id ) : false;
			if ( $coverage_only && false === $thumbnail ) {
				throw new \RuntimeException( 'Featured image status unavailable.' );
			}
			$sample[ $post_id ] = array(
				'stratum'                => $stratum_of[ $post_id ],
				'excerpt_present'        => '' !== trim( (string) $post->post_excerpt ),
				'featured_image_present' => (int) $thumbnail > 0,
			);
			if ( $coverage_only ) {
				continue;
			}
			$sample[ $post_id ] += array(
				'object_type'              => (string) $post->post_type,
				'object_id'                => $post_id,
				'title'                    => wp_strip_all_tags( (string) $post->post_title ),
				'published_at'             => $this->gmt_iso( (string) $post->post_date_gmt ),
				'modified_at'              => $this->gmt_iso( (string) $post->post_modified_gmt ),
				'word_count'               => $this->word_count( (string) $post->post_content ),
				'meta_description_present' => '' !== $this->meta_description( $post_id ),
				'category_count'           => count( $this->term_names( $post_id, 'category' ) ),
				'tag_count'                => count( $this->term_names( $post_id, 'post_tag' ) ),
			) + $this->sample_details( $post_id, (string) $post->post_content );
		}

		return array_values( $sample );
	}

	/**
	 * De-identified sampling metadata: strata, per-stratum population vs sample,
	 * per-stratum sample rates, and population-weighted overall estimates.
	 *
	 * @param array<string,array<string,mixed>> $plan Strata plan.
	 * @param array<int,array<string,mixed>>    $sample Sample rows.
	 * @return array<string,mixed>
	 */
	public static function sampling_summary( array $plan, array $sample, ?Public_Post_Inventory $inventory = null ): array {
		return self::summarize_sample( $plan, $sample, self::sample_flags(), $inventory );
	}

	private static function summarize_sample( array $plan, array $sample, array $flags, ?Public_Post_Inventory $inventory ): array {
		$strata   = array();
		$weighted = array_fill_keys( array_keys( $flags ), 0.0 );
		$pop_used = 0;
		$total    = 0;
		$sampled  = 0;
		foreach ( $plan as $key => $row ) {
			$rows       = array_values( array_filter( $sample, static fn( array $r ): bool => (string) ( $r['stratum'] ?? '' ) === (string) $key ) );
			$n          = count( $rows );
			$population = (int) ( $row['population'] ?? 0 );
			$total     += $population;
			$sampled   += $n;
			$rates      = array();
			foreach ( $flags as $name => $test ) {
				$hits           = count( array_filter( $rows, $test ) );
				$rates[ $name ] = $n > 0 ? round( $hits / $n, 3 ) : 0.0;
				if ( $n > 0 ) {
					$weighted[ $name ] += $rates[ $name ] * $population;
				}
			}
			if ( $n > 0 ) {
				$pop_used += $population;
			}
			$strata[] = array(
				'id'               => (string) $key,
				'label'            => self::STRATA[ $key ] ?? (string) $key,
				'published_from'   => $inventory?->publication_year( (int) ( $row['first_id'] ?? 0 ) ) ?? '',
				'published_to'     => $inventory?->publication_year( (int) ( $row['last_id'] ?? 0 ) ) ?? '',
				'population_count' => $population,
				'sample_count'     => $n,
				'sample_rates'     => $rates,
			);
		}
		foreach ( $weighted as $name => $sum ) {
			$weighted[ $name ] = $pop_used > 0 ? round( $sum / $pop_used, 3 ) : 0.0;
		}

		return array(
			'method'            => 'publish_date_thirds_systematic',
			'strata_definition' => '已发布文章和页面按发布时间从早到晚排序，平均分成三批，每批等间隔抽取',
			'strata_count'      => count( $plan ),
			'sample_limit'      => self::sample_limit(),
			'total_published'   => $total,
			'total_sampled'     => $sampled,
			'strata'            => $strata,
			'weighted_rates'    => $weighted,
			'rate_basis'        => self::RATE_SOURCE . ' rates are raw sample rates; weighted_rates weight each stratum by its population',
		);
	}

	/**
	 * @return array<string,mixed>
	 */
	private function collect_taxonomies(): array {
		return array(
			'category' => $this->taxonomy_shape( 'category' ),
			'post_tag' => $this->taxonomy_shape( 'post_tag' ),
		);
	}

	/**
	 * @return array<string,mixed>
	 */
	private function taxonomy_shape( string $taxonomy ): array {
		if ( ! function_exists( 'get_terms' ) ) {
			return array(
				'total'       => 0,
				'empty_count' => 0,
				'low_count'   => 0,
				'top_terms'   => array(),
			);
		}

		$terms = get_terms(
			array(
				'taxonomy'   => $taxonomy,
				'hide_empty' => false,
				'number'     => 100,
				'orderby'    => 'count',
				'order'      => 'DESC',
			)
		);
		if ( is_wp_error( $terms ) || ! is_array( $terms ) ) {
			return array(
				'total'       => 0,
				'empty_count' => 0,
				'low_count'   => 0,
				'top_terms'   => array(),
			);
		}

		$empty_count = 0;
		$low_count   = 0;
		$top_terms   = array();
		foreach ( $terms as $term ) {
			$count = (int) $term->count;
			if ( 0 === $count ) {
				++$empty_count;
			}
			if ( $count > 0 && $count <= 1 ) {
				++$low_count;
			}
			if ( count( $top_terms ) < self::TOP_TERMS_LIMIT && $count > 0 ) {
				$top_terms[] = array(
					'name'  => sanitize_text_field( (string) $term->name ),
					'count' => $count,
				);
			}
		}

		return array(
			'total'       => count( $terms ),
			'empty_count' => $empty_count,
			'low_count'   => $low_count,
			'top_terms'   => $top_terms,
		);
	}

	/**
	 * @return array<int,string>
	 */
	private function term_names( int $post_id, string $taxonomy ): array {
		if ( ! function_exists( 'wp_get_post_terms' ) ) {
			return array();
		}
		$terms = wp_get_post_terms(
			$post_id,
			$taxonomy,
			array(
				'fields' => 'names',
			)
		);
		if ( is_wp_error( $terms ) || ! is_array( $terms ) ) {
			return array();
		}

		return array_values(
			array_filter(
				array_map(
					static fn( $term ): string => trim( (string) $term ),
					$terms
				)
			)
		);
	}

	private function meta_description( int $post_id ): string {
		foreach ( array( '_yoast_wpseo_metadesc', '_aioseo_description', 'rank_math_description' ) as $meta_key ) {
			$value = trim( (string) get_post_meta( $post_id, $meta_key, true ) );
			if ( '' !== $value ) {
				return $value;
			}
		}

		return '';
	}

	private function word_count( string $content ): int {
		$text = trim( wp_strip_all_tags( $content ) );
		if ( '' === $text ) {
			return 0;
		}
		$count = str_word_count( $text );
		if ( $count > 0 ) {
			return $count;
		}

		return (int) ceil( mb_strlen( preg_replace( '/\s+/u', '', $text ) ?: '' ) / 2 );
	}
}
