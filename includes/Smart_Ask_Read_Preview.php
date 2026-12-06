<?php
/**
 * Development dialog preview of two existing Toolkit read abilities.
 *
 * @package Npcink_Toolbox
 */

namespace Npcink_Toolbox;

use WP_Error;

defined( 'ABSPATH' ) || exit;

final class Smart_Ask_Read_Preview {

	private const SEARCH = 'npcink-abilities-toolkit/search-posts';
	private const CHECK  = 'npcink-abilities-toolkit/get-article-publish-preflight-context';
	private const LIMIT  = 6;

	public static function enabled(): bool {
		return defined( 'NPCINK_TOOLBOX_SMART_ASK_READ_PREVIEW' ) && true === NPCINK_TOOLBOX_SMART_ASK_READ_PREVIEW
			&& in_array( wp_get_environment_type(), array( 'local', 'development' ), true )
			&& current_user_can( 'manage_options' ) && current_user_can( 'edit_posts' )
			&& self::ability( self::SEARCH ) && self::ability( self::CHECK );
	}

	private static function ability( string $name ): ?\WP_Ability {
		$ability = function_exists( 'wp_get_ability' ) ? wp_get_ability( $name ) : null;
		return $ability instanceof \WP_Ability && true === ( $ability->get_meta_item( 'annotations', array() )['readonly'] ?? false ) ? $ability : null;
	}

	public static function instructions(): string {
		return <<<'PROMPT'

Development read-only capability in addition to the routes above: search saved published posts by keyword, then optionally run their existing publish preflight. For requests to find a specific published post by topic or title, including when a publish checklist is requested for that same post, return ONLY {"action":"call","tool":"npcink-abilities-toolkit/search-posts","args":{"search":"short relevant keyword"}}. Search args may also contain period="last_week" (previous Monday through Sunday in the site timezone), OR date_after/date_before (inclusive YYYY-MM-DD) when explicit dates are supplied. Never supply other args. Do not use this ability to answer what articles say. For an explicit punctuation check keep article_check; for general site or settings questions keep the existing choices. Do not search or take any action when asked to perform a write, even if the operator asks you to find the object first. Do not call preflight before receiving a unique reference from search. If you do not use search, keep the action/source/message schema above.
When details disambiguate the article from the original question, use the most specific title fragment from the latest detail as the search keyword instead of repeating the broader topic. Keep the original read intent and date bounds unless the operator changes them.
PROMPT;
	}

	/** @return array<string,mixed>|WP_Error */
	public static function follow( array $decision, string $first_run, callable $next ) {
		$args = $decision['args'] ?? null;
		if ( ! self::enabled() || 'call' !== ( $decision['action'] ?? null ) ) {
			return self::invalid( $first_run );
		}
		if ( 3 !== count( $decision ) || self::SEARCH !== ( $decision['tool'] ?? null ) || ! is_array( $args ) ) {
			return self::invalid( $first_run );
		}
		$query   = self::query( $args );
		$ability = self::ability( self::SEARCH );
		if ( null === $query || ! $ability ) {
			return self::invalid( $first_run );
		}
		$result = $ability->execute( $query );
		if ( ! is_array( $result ) || ! is_int( $result['total'] ?? null ) || ! is_array( $result['items'] ?? null )
			|| count( $result['items'] ) !== min( self::LIMIT, $result['total'] ) ) {
			return self::invalid( $first_run );
		}
		$posts = array();
		foreach ( $result['items'] as $row ) {
			$post = is_array( $row ) && is_int( $row['id'] ?? null ) ? self::eligible_post( $row['id'] ) : null;
			if ( $post ) {
				$posts[ $post->ID ] = $post;
			}
		}
		$truncated = $result['total'] > self::LIMIT;
		$target    = ! $truncated && 1 === count( $posts ) ? reset( $posts ) : null;
		$reference = $target ? 'article_' . wp_generate_uuid4() : '';
		$observed  = array(
			'matches'   => count( $posts ),
			'truncated' => $truncated,
		);
		if ( $reference ) {
			$observed['reference'] = $reference;
		}
		// The reference lives in this request only. Search results, including titles and dates, stay local.
		$reply = $next( $observed );
		$posts = array_filter( array_map( static fn( \WP_Post $post ) => self::eligible_post( $post->ID ), $posts ) );
		if ( is_wp_error( $reply ) ) {
			$data = (array) $reply->get_error_data();
			return self::search_report( $posts, $truncated, 'partial', $first_run, (string) ( $data['run_id'] ?? '' ), (string) ( $data['diagnostic_code'] ?? $reply->get_error_code() ) );
		}
		[ $choice, $run_id ] = $reply;
		if ( $first_run !== $run_id && array( 'action' => 'finish' ) === $choice ) {
			return self::search_report( $posts, $truncated, 'complete', $first_run, $run_id );
		}
		if ( $first_run !== $run_id && $target && isset( $posts[ $target->ID ] ) && $reference && is_array( $choice ) && 3 === count( $choice )
			&& 'call' === ( $choice['action'] ?? null ) && self::CHECK === ( $choice['tool'] ?? null )
			&& array( 'reference' => $reference ) === ( $choice['args'] ?? null ) ) {
			$post    = self::eligible_post( $target->ID );
			$ability = self::ability( self::CHECK );
			if ( $post && $ability ) {
				$report = self::check_report(
					$post,
					$ability->execute(
						array(
							'post_id'         => $post->ID,
							'include_content' => false,
							'target_status'   => 'publish',
							'window_days'     => 1,
						)
					)
				);
				if ( $report ) {
					return self::answer( 'local_preflight', $report, $first_run, $run_id );
				}
				return self::search_report( $posts, $truncated, 'check_failed', $first_run, $run_id, 'npcink_toolbox_ask_read_check' );
			}
		}
		return self::search_report( $posts, $truncated, 'partial', $first_run, $run_id, 'npcink_toolbox_ask_read_followup' );
	}

	private static function eligible_post( int $id ): ?\WP_Post {
		$post = $id > 0 ? get_post( $id ) : null;
		return $post instanceof \WP_Post && 'post' === $post->post_type && 'publish' === $post->post_status
			&& '' === $post->post_password && is_post_publicly_viewable( $post )
			&& current_user_can( 'read_post', $id ) && current_user_can( 'edit_post', $id ) ? $post : null;
	}

	private static function query( array $args ): ?array {
		if ( array_diff( array_keys( $args ), array( 'search', 'period', 'date_after', 'date_before' ) ) || ! is_string( $args['search'] ?? null ) ) {
			return null;
		}
		$keyword = trim( $args['search'] );
		if ( '' === $keyword || strlen( $keyword ) > 100 || sanitize_text_field( $keyword ) !== $keyword ) {
			return null;
		}
		$dates = array_intersect_key(
			$args,
			array(
				'date_after'  => true,
				'date_before' => true,
			)
		);
		if ( array_key_exists( 'period', $args ) ) {
			if ( 'last_week' !== $args['period'] || $dates ) {
				return null;
			}
			$monday = current_datetime()->modify( 'monday this week' );
			$dates  = array(
				'date_after'  => $monday->modify( '-7 days' )->format( 'Y-m-d' ),
				'date_before' => $monday->modify( '-1 day' )->format( 'Y-m-d' ),
			);
		}
		foreach ( $dates as $day ) {
			if ( ! is_string( $day ) || ! preg_match( '/\A(\d{4})-(\d{2})-(\d{2})\z/', $day, $parts ) || ! checkdate( (int) $parts[2], (int) $parts[3], (int) $parts[1] ) ) {
				return null;
			}
		}
		if ( isset( $dates['date_after'], $dates['date_before'] ) && $dates['date_after'] > $dates['date_before'] ) {
			return null;
		}
		return array(
			'search'    => $keyword,
			'post_type' => 'post',
			'status'    => 'publish',
			'per_page'  => self::LIMIT,
		) + $dates;
	}

	private static function invalid( string $run_id ): WP_Error {
		return new WP_Error(
			'npcink_toolbox_ask_read_preview',
			__( 'The requested article search could not be completed safely.', 'npcink-workflow-toolbox' ),
			array(
				'status' => 502,
				'run_id' => $run_id,
			)
		);
	}

	private static function check_report( \WP_Post $post, $result ): ?array {
		if ( ! is_array( $result ) || ! is_array( $result['data'] ?? null ) ) {
			return null;
		}
		$check = $result['data']['publishing_checklist'] ?? null;
		if ( true !== ( $result['success'] ?? false ) || ! is_array( $check ) || ( $check['post_id'] ?? null ) !== $post->ID
			|| ! is_array( $check['missing'] ?? null ) || ! is_array( $check['warnings'] ?? null ) ) {
			return null;
		}
		$labels   = array(
			'title'           => __( 'Title', 'npcink-workflow-toolbox' ),
			'content'         => __( 'Body content', 'npcink-workflow-toolbox' ),
			'slug'            => __( 'Slug', 'npcink-workflow-toolbox' ),
			'author'          => __( 'Author', 'npcink-workflow-toolbox' ),
			'categories'      => __( 'Categories', 'npcink-workflow-toolbox' ),
			'excerpt'         => __( 'Excerpt', 'npcink-workflow-toolbox' ),
			'featured_media'  => __( 'Featured image', 'npcink-workflow-toolbox' ),
			'seo_title'       => __( 'SEO title', 'npcink-workflow-toolbox' ),
			'seo_description' => __( 'SEO description', 'npcink-workflow-toolbox' ),
		);
		$sections = array();
		foreach ( array(
			'missing'  => __( 'Blocking items', 'npcink-workflow-toolbox' ),
			'warnings' => __( 'Warnings', 'npcink-workflow-toolbox' ),
		) as $key => $title ) {
			$items = array();
			foreach ( $check[ $key ] as $code ) {
				if ( ! is_string( $code ) || ! isset( $labels[ $code ] ) ) {
					return null;
				}
				$items[ $code ] = $labels[ $code ];
			}
			$sections[] = array(
				'title'   => $title,
				'summary' => $items ? implode( ' / ', $items ) : __( 'None', 'npcink-workflow-toolbox' ),
			);
		}
		return array(
			'title'    => __( 'Publish preflight', 'npcink-workflow-toolbox' ),
			'sections' => array_merge( array( self::post_section( $post ) ), $sections ),
		);
	}

	private static function post_section( \WP_Post $post ): array {
		$title = sanitize_text_field( $post->post_title );
		return array(
			'title'   => $title ?: __( '(Untitled article)', 'npcink-workflow-toolbox' ),
			'summary' => substr( $post->post_date, 0, 10 ),
		);
	}

	private static function search_report( array $posts, bool $truncated, string $state, string $first_run, string $run_id, string $code = '' ): array {
		$sections = array_values( array_map( array( self::class, 'post_section' ), $posts ) );
		if ( $truncated || count( $posts ) > 1 ) {
			$summary = $truncated ? __( 'The search is incomplete. Narrow it with a more specific title or date.', 'npcink-workflow-toolbox' ) : __( 'More than one article matches. Which one did you mean?', 'npcink-workflow-toolbox' );
		} elseif ( ! $posts ) {
			$summary = __( 'No accessible published article matched this search.', 'npcink-workflow-toolbox' );
		} else {
			$summary = __( 'One published article matched this search.', 'npcink-workflow-toolbox' );
		}
		$sections[] = array(
			'title'   => __( 'Search result', 'npcink-workflow-toolbox' ),
			'summary' => $summary,
		);
		$sections[] = array(
			'title'   => __( 'Publish preflight', 'npcink-workflow-toolbox' ),
			'summary' => 'check_failed' === $state ? __( 'Publish preflight could not be completed.', 'npcink-workflow-toolbox' ) : __( 'Publish preflight was not run.', 'npcink-workflow-toolbox' ),
		);
		$action     = 'complete' !== $state ? 'partial_article_search' : ( $truncated || count( $posts ) > 1 ? 'clarify_article_search' : 'local_article_search' );
		$result     = self::answer(
			$action,
			array(
				'title'    => __( 'Article search', 'npcink-workflow-toolbox' ),
				'sections' => $sections,
			),
			$first_run,
			$run_id
		);
		if ( $code ) {
			$result['diagnostic_code'] = sanitize_key( $code );
		}
		return $result;
	}

	private static function answer( string $action, array $report, string $first_run, string $run_id ): array {
		return array(
			'action'          => $action,
			'message'         => $report['title'],
			'local_report'    => $report,
			'decision_run_id' => $first_run,
			'run_id'          => $run_id,
		);
	}
}
