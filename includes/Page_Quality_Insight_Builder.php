<?php
/**
 * Builds a de-identified page-quality insight pack.
 *
 * Stratified public samples with completeness flags, optional heading hierarchy
 * and in-content missing-alt counts. Never returns post body, comment text,
 * emails, IPs, secrets, Lighthouse scores, or traffic/ranking claims.
 *
 * @package Npcink_Toolbox
 */

namespace Npcink_Toolbox;

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/Public_Insight_Sampling.php';

final class Page_Quality_Insight_Builder {
	use Public_Insight_Sampling;

	private const RATE_SOURCE     = 'page_quality_signals';
	public const CONTRACT_VERSION = 'page_quality_insight_pack.v1';
	public const ARTIFACT_TYPE    = 'page_quality_insight_pack';

	public const SAMPLE_LIMIT_DEFAULT = 60;
	public const SAMPLE_LIMIT_MIN     = 6;
	public const SAMPLE_LIMIT_MAX     = 120;
	public const SAMPLE_LIMIT_FILTER  = 'npcink_toolbox_page_quality_sample_limit';

	private const TOP_TERMS_LIMIT = 12;

	/** Publish-date strata, oldest first. Population is split into equal thirds. */
	private const STRATA = array(
		'oldest' => '最早发布的三分之一',
		'middle' => '中间的三分之一',
		'newest' => '最新发布的三分之一',
	);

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
		$signals      = $this->page_quality_signals( $sample, $generated_at );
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
			'run_id'                 => 'page-quality-' . gmdate( 'YmdHis', $timestamp ),
			'site_id'                => $this->site_id(),
			'generated_at'           => $generated_at,
			'write_posture'          => 'suggestion_only',
			'direct_wordpress_write' => false,
			'cloud_required'         => false,
			'core_proposal_created'  => false,
			'summary'                => $this->summary( $post_counts, $taxonomies, $signals, $findings ),
			'post_counts'            => $post_counts,
			'taxonomies'             => $taxonomies,
			'page_quality_signals'   => $signals,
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
			'multiple_h1_rate'              => static fn( array $r ): bool => ! empty( $r['multiple_h1'] ),
			'missing_heading_rate'          => static fn( array $r ): bool => ( (int) ( $r['h1_count'] ?? 0 ) + (int) ( $r['h2_count'] ?? 0 ) + (int) ( $r['h3_count'] ?? 0 ) ) <= 0 && (int) ( $r['word_count'] ?? 0 ) >= 300,
			'missing_alt_rate'              => static fn( array $r ): bool => (int) ( $r['missing_alt_count'] ?? 0 ) > 0,
		);
	}

	private function sample_details( int $post_id, string $content ): array {
		$headings = $this->heading_counts( $content );
		return array(
			'h1_count'          => (int) $headings['h1'],
			'h2_count'          => (int) $headings['h2'],
			'h3_count'          => (int) $headings['h3'],
			'multiple_h1'       => (int) $headings['h1'] > 1,
			'missing_alt_count' => $this->missing_alt_count( $post_id, $content ),
		);
	}

	/**
	 * @param array<int,array<string,mixed>> $sample Sample.
	 * @return array<string,mixed>
	 */
	private function page_quality_signals( array $sample, string $generated_at ): array {
		$n               = count( $sample );
		$missing_excerpt = 0;
		$missing_meta    = 0;
		$missing_feat    = 0;
		$thin            = 0;
		$no_category     = 0;
		$no_tag          = 0;
		$multiple_h1     = 0;
		$missing_heading = 0;
		$missing_alt     = 0;
		$missing_alt_sum = 0;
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
			if ( ! empty( $item['multiple_h1'] ) ) {
				++$multiple_h1;
			}
			$heading_total = (int) ( $item['h1_count'] ?? 0 ) + (int) ( $item['h2_count'] ?? 0 ) + (int) ( $item['h3_count'] ?? 0 );
			if ( $heading_total <= 0 && $words >= 300 ) {
				++$missing_heading;
			}
			$alt_gap = (int) ( $item['missing_alt_count'] ?? 0 );
			if ( $alt_gap > 0 ) {
				++$missing_alt;
				$missing_alt_sum += $alt_gap;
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
				$title_text      = sanitize_text_field( (string) ( $item['title'] ?? '' ) );
				$title_samples[] = array(
					'object_type'       => (string) ( $item['object_type'] ?? 'post' ),
					'object_id'         => (int) ( $item['object_id'] ?? 0 ),
					'title'             => $title_text,
					'title_length'      => function_exists( 'mb_strlen' ) ? mb_strlen( $title_text ) : strlen( $title_text ),
					'word_count'        => $words,
					'missing_alt_count' => (int) ( $item['missing_alt_count'] ?? 0 ),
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
			'multiple_h1_count'              => $multiple_h1,
			'multiple_h1_rate'               => $rate( $multiple_h1, $n ),
			'missing_heading_count'          => $missing_heading,
			'missing_heading_rate'           => $rate( $missing_heading, $n ),
			'missing_alt_item_count'         => $missing_alt,
			'missing_alt_rate'               => $rate( $missing_alt, $n ),
			'missing_alt_total'              => $missing_alt_sum,
			'word_count_buckets'             => $buckets,
			'age_buckets'                    => $age,
			'title_samples'                  => $title_samples,
			'measurement_kind'               => 'page_completeness_sample_only',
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
				__( 'Prioritize meta descriptions for important pages via the existing metadata workflow — suggestion only.', 'npcink-workflow-toolbox' ),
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

		$multi_h1 = (int) ( $signals['multiple_h1_count'] ?? 0 );
		if ( $multi_h1 > 0 ) {
			$findings[] = $this->finding(
				'multiple_h1_structure',
				__( 'Some pages look like they have more than one top heading', 'npcink-workflow-toolbox' ),
				'heading_structure',
				min( 78, 40 + $multi_h1 * 5 ),
				$multi_h1 >= 3 ? 'medium' : 'low',
				sprintf(
					/* translators: 1: count, 2: sample size. */
					__( '%1$d of %2$d sampled items appear to use more than one H1.', 'npcink-workflow-toolbox' ),
					$multi_h1,
					$n
				),
				__( 'Messy heading levels make pages harder to skim and for search to understand.', 'npcink-workflow-toolbox' ),
				__( 'Open those pages in the editor and keep one clear top heading, with H2/H3 for sections. Manual review only.', 'npcink-workflow-toolbox' ),
				'manual_review_only',
				array()
			);
		}

		$missing_heading = (int) ( $signals['missing_heading_count'] ?? 0 );
		if ( $missing_heading > 0 ) {
			$findings[] = $this->finding(
				'missing_heading_structure',
				__( 'Longer pages are missing clear section headings', 'npcink-workflow-toolbox' ),
				'heading_structure',
				min( 82, 42 + $missing_heading * 5 ),
				$missing_heading >= 3 ? 'medium' : 'low',
				sprintf(
					/* translators: 1: count, 2: sample size. */
					__( '%1$d of %2$d sampled longer items have no H1/H2/H3 headings.', 'npcink-workflow-toolbox' ),
					$missing_heading,
					$n
				),
				__( 'Without section headings, long pages are hard to scan.', 'npcink-workflow-toolbox' ),
				__( 'Add a few short headings that match the sections you already wrote. Suggestion only.', 'npcink-workflow-toolbox' ),
				'manual_review_only',
				array()
			);
		}

		$missing_alt = (int) ( $signals['missing_alt_item_count'] ?? 0 );
		$alt_total   = (int) ( $signals['missing_alt_total'] ?? 0 );
		if ( $missing_alt > 0 ) {
			$findings[] = $this->finding(
				'in_content_missing_alt',
				__( 'Images in sampled pages are missing text descriptions', 'npcink-workflow-toolbox' ),
				'media_accessibility',
				min( 88, 44 + $missing_alt * 5 ),
				$missing_alt >= 4 ? 'high' : 'medium',
				sprintf(
					/* translators: 1: pages with gaps, 2: sample size, 3: total missing alts. */
					__( '%1$d of %2$d sampled items have images without ALT text (%3$d gaps counted).', 'npcink-workflow-toolbox' ),
					$missing_alt,
					$n,
					$alt_total
				),
				__( 'Missing image text hurts accessibility and makes pictures harder to reuse.', 'npcink-workflow-toolbox' ),
				__( 'In the editor or media library, add a short description for each image. Suggestion only.', 'npcink-workflow-toolbox' ),
				'manual_review_only',
				array()
			);
		}

		$stale = (int) ( ( $signals['age_buckets']['180_plus'] ?? 0 ) );
		if ( $stale > 0 ) {
			$findings[] = $this->finding(
				'stale_page_backlog',
				__( 'A share of public pages has not been refreshed in 180+ days', 'npcink-workflow-toolbox' ),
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

	/**
	 * Count h1/h2/h3 tags in HTML content (heuristic; body never leaves the site).
	 *
	 * @return array{h1:int,h2:int,h3:int}
	 */
	private function heading_counts( string $content ): array {
		$counts = array(
			'h1' => 0,
			'h2' => 0,
			'h3' => 0,
		);
		if ( '' === $content ) {
			return $counts;
		}
		foreach ( array( 'h1', 'h2', 'h3' ) as $tag ) {
			if ( preg_match_all( '/<' . $tag . '\b[^>]*>/i', $content, $m ) ) {
				$counts[ $tag ] = count( $m[0] );
			}
		}

		return $counts;
	}

	/**
	 * Count images in content (and featured image) missing ALT text.
	 */
	private function missing_alt_count( int $post_id, string $content ): int {
		$missing = 0;
		if ( function_exists( 'get_post_thumbnail_id' ) ) {
			$featured_id = (int) get_post_thumbnail_id( $post_id );
			if ( $featured_id > 0 && '' === trim( (string) get_post_meta( $featured_id, '_wp_attachment_image_alt', true ) ) ) {
				++$missing;
			}
		}
		if ( '' === $content || ! preg_match_all( '/<img\b[^>]*>/i', $content, $imgs ) ) {
			return $missing;
		}
		foreach ( $imgs[0] as $img ) {
			if ( preg_match( '/\balt\s*=\s*([\'"])\s*\1/i', $img ) || ! preg_match( '/\balt\s*=/i', $img ) ) {
				++$missing;
			}
		}

		return $missing;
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
