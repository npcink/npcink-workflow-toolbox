<?php
/**
 * Shared public post sampling for structure and page quality. No persisted state.
 *
 * @package Npcink_Toolbox
 */

namespace Npcink_Toolbox;

defined( 'ABSPATH' ) || exit;

trait Public_Insight_Sampling {
	/**
	 * @return array<string,array<string,int>>
	 */
	private function collect_post_counts(): array {
		$types = array( 'post', 'page' );
		$out   = array();
		foreach ( $types as $type ) {
			$counts = function_exists( 'wp_count_posts' ) ? wp_count_posts( $type ) : (object) array();
			$row    = array(
				'publish' => 0,
				'draft'   => 0,
				'pending' => 0,
				'private' => 0,
				'future'  => 0,
			);
			foreach ( array_keys( $row ) as $status ) {
				$row[ $status ] = max( 0, (int) ( $counts->$status ?? 0 ) );
			}
			$out[ $type ] = $row;
		}

		return $out;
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
	 * Eligible published post/page IDs, oldest first; host query filters apply.
	 *
	 * @return array<int,int>
	 */
	private function collect_public_ids_by_date(): array {
		if ( ! function_exists( 'get_posts' ) ) {
			return array();
		}
		$rows = get_posts(
			array(
				'post_type'              => array( 'post', 'page' ),
				'post_status'            => 'publish',
				'posts_per_page'         => -1,
				'fields'                 => 'ids',
				'orderby'                => array(
					'date' => 'ASC',
					'ID'   => 'ASC',
				),
				'no_found_rows'          => true,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
				'suppress_filters'       => false,
			)
		);
		$ids  = array();
		foreach ( $rows as $row ) {
			$id = $row instanceof \WP_Post ? (int) $row->ID : (int) $row;
			if ( $id > 0 ) {
				$ids[] = $id;
			}
		}

		return array_values( array_unique( $ids ) );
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
	private function collect_public_sample( array $plan ): array {
		if ( ! function_exists( 'get_posts' ) ) {
			return array();
		}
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

		$posts = get_posts(
			array(
				'post_type'        => array( 'post', 'page' ),
				'post_status'      => 'publish',
				'post__in'         => $order,
				'orderby'          => 'post__in',
				'posts_per_page'   => count( $order ),
				'no_found_rows'    => true,
				'suppress_filters' => false,
			)
		);

		$sample = array();
		foreach ( $posts as $post ) {
			if ( ! $post instanceof \WP_Post ) {
				continue;
			}
			$post_id = (int) $post->ID;
			// Query filters may replace results; keep only unique planned public objects.
			if ( ! isset( $stratum_of[ $post_id ] ) || isset( $sample[ $post_id ] ) || 'publish' !== $post->post_status || ! in_array( $post->post_type, array( 'post', 'page' ), true ) ) {
				continue;
			}

			$sample[ $post_id ] = array(
				'object_type'              => (string) $post->post_type,
				'object_id'                => $post_id,
				'stratum'                  => $stratum_of[ $post_id ],
				'title'                    => wp_strip_all_tags( (string) $post->post_title ),
				'published_at'             => $this->gmt_iso( (string) $post->post_date_gmt ),
				'modified_at'              => $this->gmt_iso( (string) $post->post_modified_gmt ),
				'word_count'               => $this->word_count( (string) $post->post_content ),
				'excerpt_present'          => '' !== trim( (string) $post->post_excerpt ),
				'meta_description_present' => '' !== $this->meta_description( $post_id ),
				'featured_image_present'   => function_exists( 'get_post_thumbnail_id' ) && (int) get_post_thumbnail_id( $post_id ) > 0,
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
	public static function sampling_summary( array $plan, array $sample ): array {
		$flags    = self::sample_flags();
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
				'published_from'   => self::year_of( (int) ( $row['first_id'] ?? 0 ) ),
				'published_to'     => self::year_of( (int) ( $row['last_id'] ?? 0 ) ),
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

	private static function year_of( int $post_id ): string {
		if ( $post_id <= 0 || ! function_exists( 'get_post_field' ) ) {
			return '';
		}
		$date = (string) get_post_field( 'post_date', $post_id );
		if ( 1 !== preg_match( '/^(\d{4})/', $date, $m ) || (int) $m[1] < 1990 ) {
			return ''; // Placeholder or corrupt dates (e.g. 0000-00-00) are not reported.
		}

		return $m[1];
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
