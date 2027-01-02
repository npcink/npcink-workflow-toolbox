<?php
/**
 * Builds a de-identified content-structure / SEO-health insight pack.
 *
 * Aggregates public counts, taxonomy shape, and bounded public title samples.
 * Never returns post body, comment text, emails, IPs, or secrets.
 *
 * @package Npcink_Toolbox
 */

namespace Npcink_Toolbox;

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/Public_Insight_Sampling.php';
require_once __DIR__ . '/Insight_Pack_Read.php';

final class Content_Structure_Insight_Builder {
	use Public_Insight_Sampling;

	private const RATE_SOURCE     = 'structure_signals';
	public const CONTRACT_VERSION = 'content_structure_insight_pack.v1';
	public const ARTIFACT_TYPE    = 'content_structure_insight_pack';

	public const SAMPLE_LIMIT_DEFAULT = 60;
	public const SAMPLE_LIMIT_MIN     = 6;
	public const SAMPLE_LIMIT_MAX     = 120;
	public const SAMPLE_LIMIT_FILTER  = 'npcink_toolbox_content_structure_sample_limit';

	private const TOP_TERMS_LIMIT = 12;

	/** Publish-date strata, oldest first. Population is split into equal thirds. */
	private const STRATA = array(
		'oldest' => '最早发布的三分之一',
		'middle' => '中间的三分之一',
		'newest' => '最新发布的三分之一',
	);

	/** Internal aggregate only. No REST registration, model dispatch or grant inheritance. */
	public static function field_coverage( callable $grant ): array|\WP_Error {
		$inventory = Insight_Pack_Read::open( $grant );
		if ( $inventory instanceof \WP_Error ) {
			return $inventory;
		}
		try {
			$plan    = self::plan_strata( $inventory->date_ids(), self::sample_limit() );
			$sample  = ( new self( $inventory ) )->collect_public_sample( $plan, true );
			$flags   = array_intersect_key( self::sample_flags(), array_flip( array( 'missing_excerpt_rate', 'missing_featured_image_rate' ) ) );
			$summary = self::summarize_sample( $plan, $sample, $flags, null );
		} catch ( \Throwable $error ) {
			return new \WP_Error( 'npcink_toolbox_inventory_unavailable', 'Public sample unavailable.', array( 'status' => 503 ) );
		}
		$error = Insight_Pack_Read::verify( $inventory, $grant );
		if ( $error ) {
			return $error;
		}
		$strata = array();
		foreach ( $summary['strata'] as $row ) {
			$strata[ $row['id'] ] = array(
				'population_count' => $row['population_count'],
				'sample_count'     => $row['sample_count'],
				'sample_rates'     => $row['sample_count'] ? $row['sample_rates'] : null,
			);
		}
		return array(
			'scope'  => 'filtered_public_posts_and_pages',
			'method' => $summary['method'],
			'strata' => $strata,
		);
	}

	/**
	 * @return array<string,mixed>
	 */
	public function build(): array {
		$timestamp    = time();
		$generated_at = gmdate( 'c', $timestamp );
		$plan         = self::plan_strata( $this->inventory->date_ids(), self::sample_limit() );
		$sample       = $this->collect_public_sample( $plan );
		$post_counts  = $this->inventory->counts();
		$sampling     = self::sampling_summary( $plan, $sample, $this->inventory );
		$taxonomies   = $this->collect_taxonomies();
		$signals      = $this->structure_signals( $sample, $generated_at );
		$findings     = $this->build_findings( $post_counts, $taxonomies, $signals, $sample );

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
			'run_id'                 => 'content-structure-' . gmdate( 'YmdHis', $timestamp ),
			'site_id'                => $this->site_id(),
			'generated_at'           => $generated_at,
			'write_posture'          => 'suggestion_only',
			'direct_wordpress_write' => false,
			'cloud_required'         => false,
			'core_proposal_created'  => false,
			'summary'                => $this->summary( $post_counts, $taxonomies, $signals, $findings ),
			'post_counts'            => $post_counts,
			'taxonomies'             => $taxonomies,
			'structure_signals'      => $signals,
			'sampling'               => $sampling,
			'top_findings'           => $findings,
			'opportunities'          => $this->opportunities( $findings ),
			'data_sources'           => array(
				'post_counts'   => array(
					'available' => true,
					'source'    => 'wp_count_posts',
				),
				'public_sample' => array(
					'available' => count( $sample ) > 0,
					'count'     => count( $sample ),
					'source'    => 'local_public_wordpress_titles_and_structure_flags',
					'method'    => 'publish_date_thirds_systematic',
				),
				'taxonomies'    => array(
					'available' => ! empty( $taxonomies ),
					'source'    => 'local_taxonomy_aggregates',
				),
			),
			'safety'                 => array(
				'operator_review_required'      => true,
				'direct_wordpress_write'        => false,
				'automatic_core_proposal'       => false,
				'post_body_returned'            => false,
				'comment_text_returned'         => false,
				'comment_author_email_returned' => false,
				'comment_ip_returned'           => false,
				'non_public_titles_returned'    => false,
				'cloud_called'                  => false,
				'local_scheduler_created'       => false,
				'custom_tables_created'         => false,
			),
		);
	}

	private static function sample_flags(): array {
		return array(
			'missing_meta_description_rate' => static fn( array $r ): bool => empty( $r['meta_description_present'] ),
			'missing_excerpt_rate'          => static fn( array $r ): bool => empty( $r['excerpt_present'] ),
			'missing_featured_image_rate'   => static fn( array $r ): bool => empty( $r['featured_image_present'] ),
			'thin_content_rate'             => static fn( array $r ): bool => (int) ( $r['word_count'] ?? 0 ) > 0 && (int) ( $r['word_count'] ?? 0 ) < 300,
		);
	}

	private function sample_details( int $post_id, string $content ): array {
		return array();
	}

	/**
	 * @param array<int,array<string,mixed>> $sample Sample.
	 * @return array<string,mixed>
	 */
	private function structure_signals( array $sample, string $generated_at ): array {
		$n               = count( $sample );
		$missing_excerpt = 0;
		$missing_meta    = 0;
		$missing_feat    = 0;
		$thin            = 0;
		$no_category     = 0;
		$no_tag          = 0;
		$buckets         = array(
			'under_300' => 0,
			'300_999'   => 0,
			'1000_plus' => 0,
		);
		$age             = array(
			'under_90d' => 0,
			'90_179d'   => 0,
			'180_plus'  => 0,
		);
		$title_samples   = array();

		foreach ( $sample as $item ) {
			$words = (int) ( $item['word_count'] ?? 0 );
			if ( $words > 0 && $words < 300 ) {
				++$thin;
				++$buckets['under_300'];
			} elseif ( $words >= 1000 ) {
				++$buckets['1000_plus'];
			} elseif ( $words >= 300 ) {
				++$buckets['300_999'];
			}

			if ( empty( $item['excerpt_present'] ) ) {
				++$missing_excerpt;
			}
			if ( empty( $item['meta_description_present'] ) ) {
				++$missing_meta;
			}
			if ( empty( $item['featured_image_present'] ) ) {
				++$missing_feat;
			}
			if ( (int) ( $item['category_count'] ?? 0 ) <= 0 && 'post' === (string) ( $item['object_type'] ?? '' ) ) {
				++$no_category;
			}
			if ( (int) ( $item['tag_count'] ?? 0 ) <= 0 && 'post' === (string) ( $item['object_type'] ?? '' ) ) {
				++$no_tag;
			}

			$days = $this->age_days( (string) ( $item['modified_at'] ?? '' ), $generated_at );
			if ( $days >= 180 ) {
				++$age['180_plus'];
			} elseif ( $days >= 90 ) {
				++$age['90_179d'];
			} else {
				++$age['under_90d'];
			}

			if ( count( $title_samples ) < 8 ) {
				$title_samples[] = array(
					'object_type' => (string) ( $item['object_type'] ?? 'post' ),
					'object_id'   => (int) ( $item['object_id'] ?? 0 ),
					'title'       => sanitize_text_field( (string) ( $item['title'] ?? '' ) ),
					'word_count'  => $words,
				);
			}
		}

		$rate = static function ( int $part, int $total ): float {
			return $total > 0 ? round( $part / $total, 3 ) : 0.0;
		};

		return array(
			'sample_size'                    => $n,
			'missing_excerpt_count'          => $missing_excerpt,
			'missing_excerpt_rate'           => $rate( $missing_excerpt, $n ),
			'missing_meta_description_count' => $missing_meta,
			'missing_meta_description_rate'  => $rate( $missing_meta, $n ),
			'missing_featured_image_count'   => $missing_feat,
			'missing_featured_image_rate'    => $rate( $missing_feat, $n ),
			'thin_content_count'             => $thin,
			'thin_content_rate'              => $rate( $thin, $n ),
			'posts_missing_category'         => $no_category,
			'posts_missing_tag'              => $no_tag,
			'word_count_buckets'             => $buckets,
			'age_buckets'                    => $age,
			'title_samples'                  => $title_samples,
		);
	}

	/**
	 * @param array<string,array<string,int>> $post_counts Counts.
	 * @param array<string,mixed>             $taxonomies Taxonomies.
	 * @param array<string,mixed>             $signals Signals.
	 * @param array<int,array<string,mixed>>  $sample Sample.
	 * @return array<int,array<string,mixed>>
	 */
	private function build_findings( array $post_counts, array $taxonomies, array $signals, array $sample ): array {
		$findings = array();
		$n        = max( 0, (int) ( $signals['sample_size'] ?? 0 ) );

		$missing_meta = (int) ( $signals['missing_meta_description_count'] ?? 0 );
		if ( $n > 0 && $missing_meta > 0 ) {
			$findings[] = $this->finding(
				'meta_description_coverage_gap',
				__( 'Many public items lack a meta description', 'npcink-workflow-toolbox' ),
				'seo_metadata',
				min( 92, 50 + $missing_meta * 4 ),
				$missing_meta >= max( 3, (int) floor( $n / 2 ) ) ? 'high' : 'medium',
				sprintf(
					/* translators: 1: missing count, 2: sample size. */
					__( '%1$d of %2$d sampled public posts/pages have no SEO meta description.', 'npcink-workflow-toolbox' ),
					$missing_meta,
					$n
				),
				__( 'Missing snippets weaken search CTR and AI citation clarity.', 'npcink-workflow-toolbox' ),
				__( 'Prioritize meta descriptions for high-traffic or cornerstone pages via the existing metadata workflow — suggestion only.', 'npcink-workflow-toolbox' ),
				'manual_review_only',
				array_slice( $this->refs_missing( $sample, 'meta_description_present' ), 0, 5 )
			);
		}

		$missing_excerpt = (int) ( $signals['missing_excerpt_count'] ?? 0 );
		if ( $n > 0 && $missing_excerpt > 0 ) {
			$findings[] = $this->finding(
				'excerpt_coverage_gap',
				__( 'Excerpts are missing on sampled public content', 'npcink-workflow-toolbox' ),
				'seo_metadata',
				min( 85, 40 + $missing_excerpt * 3 ),
				$missing_excerpt >= max( 4, (int) floor( $n / 2 ) ) ? 'medium' : 'low',
				sprintf(
					/* translators: 1: missing count, 2: sample size. */
					__( '%1$d of %2$d sampled items have no excerpt.', 'npcink-workflow-toolbox' ),
					$missing_excerpt,
					$n
				),
				__( 'Excerpts help archives, feeds, and discoverability cards stay readable.', 'npcink-workflow-toolbox' ),
				__( 'Add short excerpts on key posts/pages before expanding new topics.', 'npcink-workflow-toolbox' ),
				'manual_review_only',
				array_slice( $this->refs_missing( $sample, 'excerpt_present' ), 0, 5 )
			);
		}

		$thin = (int) ( $signals['thin_content_count'] ?? 0 );
		if ( $thin > 0 ) {
			$findings[] = $this->finding(
				'thin_content_sample',
				__( 'Some public pages look thin', 'npcink-workflow-toolbox' ),
				'content_depth',
				min( 90, 45 + $thin * 6 ),
				$thin >= 3 ? 'high' : 'medium',
				sprintf(
					/* translators: 1: thin count, 2: sample size. */
					__( '%1$d of %2$d sampled items are under 300 words.', 'npcink-workflow-toolbox' ),
					$thin,
					$n
				),
				__( 'Thin pages weaken topical authority and internal linking value.', 'npcink-workflow-toolbox' ),
				__( 'Refresh or merge thin pages before publishing near-duplicate topics.', 'npcink-workflow-toolbox' ),
				'manual_review_only',
				array_slice( $this->refs_thin( $sample ), 0, 5 )
			);
		}

		$stale = (int) ( ( $signals['age_buckets']['180_plus'] ?? 0 ) );
		if ( $stale > 0 ) {
			$findings[] = $this->finding(
				'stale_structure_backlog',
				__( 'A share of public content has not been refreshed in 180+ days', 'npcink-workflow-toolbox' ),
				'content_freshness',
				min( 88, 48 + $stale * 5 ),
				$stale >= 4 ? 'high' : 'medium',
				sprintf(
					/* translators: 1: stale count, 2: sample size. */
					__( '%1$d of %2$d sampled public items were last modified 180+ days ago.', 'npcink-workflow-toolbox' ),
					$stale,
					$n
				),
				__( 'Stale structure slows search freshness and reader trust.', 'npcink-workflow-toolbox' ),
				__( 'Schedule a refresh queue for the oldest active titles first.', 'npcink-workflow-toolbox' ),
				'core_handoff_candidate',
				array()
			);
		}

		$cat        = is_array( $taxonomies['category'] ?? null ) ? $taxonomies['category'] : array();
		$empty_cats = (int) ( $cat['empty_count'] ?? 0 );
		$low_cats   = (int) ( $cat['low_count'] ?? 0 );
		if ( $empty_cats + $low_cats >= 3 ) {
			$findings[] = $this->finding(
				'category_shape_imbalance',
				__( 'Category structure looks sparse or uneven', 'npcink-workflow-toolbox' ),
				'taxonomy_shape',
				min( 80, 35 + ( $empty_cats + $low_cats ) * 4 ),
				'medium',
				sprintf(
					/* translators: 1: empty categories, 2: low-count categories, 3: total. */
					__( '%1$d empty and %2$d single-item categories among %3$d category terms.', 'npcink-workflow-toolbox' ),
					$empty_cats,
					$low_cats,
					(int) ( $cat['total'] ?? 0 )
				),
				__( 'Sparse category trees confuse navigation and topical clustering.', 'npcink-workflow-toolbox' ),
				__( 'Merge empty/low categories and keep the top terms aligned with the site brief.', 'npcink-workflow-toolbox' ),
				'manual_review_only',
				array()
			);
		}

		$published_posts = (int) ( $post_counts['post']['publish'] ?? 0 );
		$published_pages = (int) ( $post_counts['page']['publish'] ?? 0 );
		if ( 0 === $published_posts && 0 === $published_pages ) {
			$findings[] = $this->finding(
				'no_public_content',
				__( 'No published posts or pages yet', 'npcink-workflow-toolbox' ),
				'content_depth',
				70,
				'medium',
				__( 'wp_count_posts reports zero publish status for posts and pages.', 'npcink-workflow-toolbox' ),
				__( 'Structure advice needs at least a small public corpus.', 'npcink-workflow-toolbox' ),
				__( 'Publish a cornerstone page or post, then re-ask this pack.', 'npcink-workflow-toolbox' ),
				'manual_review_only',
				array()
			);
		}

		return $findings;
	}

	/**
	 * @param array<string,array<string,int>> $post_counts Counts.
	 * @param array<string,mixed>             $taxonomies Taxonomies.
	 * @param array<string,mixed>             $signals Signals.
	 * @param array<int,array<string,mixed>>  $findings Findings.
	 * @return array<string,mixed>
	 */
	private function summary( array $post_counts, array $taxonomies, array $signals, array $findings ): array {
		$high = 0;
		foreach ( $findings as $finding ) {
			if ( 'high' === (string) ( $finding['severity'] ?? '' ) ) {
				++$high;
			}
		}

		return array(
			'published_posts'               => (int) ( $post_counts['post']['publish'] ?? 0 ),
			'published_pages'               => (int) ( $post_counts['page']['publish'] ?? 0 ),
			'draft_posts'                   => (int) ( $post_counts['post']['draft'] ?? 0 ),
			'sample_size'                   => (int) ( $signals['sample_size'] ?? 0 ),
			'category_terms'                => (int) ( $taxonomies['category']['total'] ?? 0 ),
			'tag_terms'                     => (int) ( $taxonomies['post_tag']['total'] ?? 0 ),
			'missing_meta_description_rate' => (float) ( $signals['missing_meta_description_rate'] ?? 0 ),
			'thin_content_rate'             => (float) ( $signals['thin_content_rate'] ?? 0 ),
			'stale_180d_rate'               => ( (int) ( $signals['sample_size'] ?? 0 ) > 0 )
				? round( ( (int) ( $signals['age_buckets']['180_plus'] ?? 0 ) ) / (int) $signals['sample_size'], 3 )
				: 0.0,
			'sampling_method'               => 'publish_date_thirds_systematic',
			'top_finding_count'             => count( $findings ),
			'high_priority_findings'        => $high,
		);
	}

	/**
	 * @param array<int,array<string,mixed>> $findings Findings.
	 * @return array<int,array<string,mixed>>
	 */
	private function opportunities( array $findings ): array {
		$items = array();
		foreach ( $findings as $finding ) {
			$items[] = array(
				'finding_id'      => (string) ( $finding['id'] ?? '' ),
				'opportunity'     => (string) ( $finding['recommended_action'] ?? '' ),
				'write_boundary'  => (string) ( $finding['write_boundary'] ?? 'suggestion_only' ),
				'operator_action' => 'review_finding',
			);
		}

		return array_slice( $items, 0, 5 );
	}

	/**
	 * @param array<int,array<string,mixed>> $sample Sample.
	 * @return array<int,array<string,mixed>>
	 */
	private function refs_missing( array $sample, string $flag_key ): array {
		$refs = array();
		foreach ( $sample as $item ) {
			if ( ! empty( $item[ $flag_key ] ) ) {
				continue;
			}
			$refs[] = array(
				'object_type' => sanitize_key( (string) ( $item['object_type'] ?? 'post' ) ),
				'object_id'   => (int) ( $item['object_id'] ?? 0 ),
				'title'       => sanitize_text_field( (string) ( $item['title'] ?? '' ) ),
			);
		}

		return $refs;
	}

	/**
	 * @param array<int,array<string,mixed>> $sample Sample.
	 * @return array<int,array<string,mixed>>
	 */
	private function refs_thin( array $sample ): array {
		$refs = array();
		foreach ( $sample as $item ) {
			$words = (int) ( $item['word_count'] ?? 0 );
			if ( $words <= 0 || $words >= 300 ) {
				continue;
			}
			$refs[] = array(
				'object_type' => sanitize_key( (string) ( $item['object_type'] ?? 'post' ) ),
				'object_id'   => (int) ( $item['object_id'] ?? 0 ),
				'title'       => sanitize_text_field( (string) ( $item['title'] ?? '' ) ),
				'word_count'  => $words,
			);
		}

		return $refs;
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
			'category'               => $issue_type,
			'severity'               => $severity,
			'priority_score'         => max( 0, min( 100, $priority_score ) ),
			'evidence_summary'       => $evidence_summary,
			'impact'                 => $impact,
			'recommended_action'     => $recommended_action,
			'write_boundary'         => $write_boundary,
			'core_handoff_candidate' => 'core_handoff_candidate' === $write_boundary,
			'direct_wordpress_write' => false,
			'source_refs'            => $source_refs,
		);
	}

	private function age_days( string $date, string $generated_at ): int {
		$date_ts = '' !== $date ? strtotime( $date ) : false;
		$now_ts  = '' !== $generated_at ? strtotime( $generated_at ) : false;
		if ( false === $date_ts || false === $now_ts || $now_ts <= $date_ts ) {
			return 0;
		}

		return (int) floor( ( $now_ts - $date_ts ) / 86400 );
	}

	private function gmt_iso( string $gmt ): string {
		$timestamp = '' !== $gmt ? strtotime( $gmt . ' UTC' ) : false;
		return false === $timestamp ? '' : gmdate( 'c', $timestamp );
	}

	private function site_id(): string {
		$host = (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST );
		return sanitize_key( '' !== $host ? $host : 'local-site' );
	}
}
