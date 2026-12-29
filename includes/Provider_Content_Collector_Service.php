<?php
/**
 * Bounded content collector service for the provider client.
 *
 * Owns the read-only local snapshot collectors: hosted AI post and site
 * snapshots, flagged media metadata samples, and
 * the bounded public Site Knowledge sync manifest documents and comments.
 * Collection is read-only with byte budgets; no indexing lifecycle, queue,
 * or WordPress write lives here.
 *
 * @package Npcink_Toolbox
 */

namespace Npcink_Toolbox;

defined( 'ABSPATH' ) || exit;

final class Provider_Content_Collector_Service extends Provider_Client_Support {
	private Provider_Client $client;

	public function __construct( Settings $settings, Provider_Client $client ) {
		parent::__construct( $settings );
		$this->client = $client;
	}

	public function collect_hosted_ai_post_context( int $post_id ): array {
		if ( 0 >= $post_id || ! function_exists( 'get_post' ) ) {
			return array();
		}

		$post = get_post( $post_id );
		if ( ! is_object( $post ) ) {
			return array();
		}

		$content = wp_strip_all_tags( (string) ( self::object_property( $post, 'post_content', '' ) ) );
		$terms   = array();
		if ( function_exists( 'get_the_terms' ) ) {
			foreach ( array( 'category', 'post_tag' ) as $taxonomy ) {
				$items = get_the_terms( $post_id, $taxonomy );
				if ( is_wp_error( $items ) || ! is_array( $items ) ) {
					continue;
				}
				foreach ( $items as $term ) {
					$terms[] = sanitize_text_field( (string) ( self::object_property( $term, 'name', '' ) ) );
				}
			}
		}

		$thumbnail_id = function_exists( 'get_post_thumbnail_id' ) ? absint( get_post_thumbnail_id( $post_id ) ) : 0;

		return array(
			'post_id'             => $post_id,
			'post_type'           => function_exists( 'get_post_type' ) ? sanitize_key( (string) get_post_type( $post_id ) ) : sanitize_key( (string) ( self::object_property( $post, 'post_type', '' ) ) ),
			'post_status'         => function_exists( 'get_post_status' ) ? sanitize_key( (string) get_post_status( $post_id ) ) : sanitize_key( (string) ( self::object_property( $post, 'post_status', '' ) ) ),
			'title'               => function_exists( 'get_the_title' ) ? sanitize_text_field( (string) get_the_title( $post_id ) ) : sanitize_text_field( (string) ( self::object_property( $post, 'post_title', '' ) ) ),
			'url'                 => function_exists( 'get_permalink' ) ? esc_url_raw( (string) get_permalink( $post_id ) ) : '',
			'excerpt'             => function_exists( 'get_the_excerpt' ) ? sanitize_textarea_field( (string) wp_strip_all_tags( get_the_excerpt( $post ) ) ) : '',
			'content_excerpt'     => sanitize_textarea_field( wp_trim_words( $content, 180, '' ) ),
			'terms'               => array_values( array_filter( array_unique( $terms ) ) ),
			'featured_image_id'   => $thumbnail_id,
			'featured_image_alt'  => $thumbnail_id && function_exists( 'get_post_meta' ) ? sanitize_text_field( (string) get_post_meta( $thumbnail_id, '_wp_attachment_image_alt', true ) ) : '',
			'modified_gmt'        => sanitize_text_field( (string) ( self::object_property( $post, 'post_modified_gmt', '' ) ) ),
			'operator_reviewable' => true,
		);
	}


	public function collect_hosted_ai_site_snapshot(): array {
		$query_defaults = array(
			'post_type'           => array( 'post', 'page' ),
			'post_status'         => 'publish',
			'posts_per_page'      => 6,
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
		);
		$items_by_id    = array();
		$append_posts   = function ( array $posts, string $sample_group, string $sample_reason ) use ( &$items_by_id ): void {
			foreach ( $posts as $post ) {
				if ( ! is_object( $post ) ) {
					continue;
				}
				$post_id = absint( self::object_property( $post, 'ID', 0 ) );
				if ( 0 >= $post_id ) {
					continue;
				}

				if ( isset( $items_by_id[ $post_id ] ) ) {
					$items_by_id[ $post_id ]['sample_groups'][]  = $sample_group;
					$items_by_id[ $post_id ]['sample_reasons'][] = $sample_reason;
					$items_by_id[ $post_id ]['sample_groups']    = array_values( array_unique( $items_by_id[ $post_id ]['sample_groups'] ) );
					$items_by_id[ $post_id ]['sample_reasons']   = array_values( array_unique( $items_by_id[ $post_id ]['sample_reasons'] ) );
					continue;
				}

				$content                 = wp_strip_all_tags( (string) ( self::object_property( $post, 'post_content', '' ) ) );
				$excerpt                 = function_exists( 'get_the_excerpt' ) ? wp_strip_all_tags( (string) get_the_excerpt( $post ) ) : '';
				$items_by_id[ $post_id ] = array(
					'post_id'            => $post_id,
					'post_type'          => function_exists( 'get_post_type' ) ? sanitize_key( (string) get_post_type( $post_id ) ) : sanitize_key( (string) ( self::object_property( $post, 'post_type', '' ) ) ),
					'title'              => function_exists( 'get_the_title' ) ? sanitize_text_field( (string) get_the_title( $post_id ) ) : sanitize_text_field( (string) ( self::object_property( $post, 'post_title', '' ) ) ),
					'url'                => function_exists( 'get_permalink' ) ? esc_url_raw( (string) get_permalink( $post_id ) ) : '',
					'excerpt'            => sanitize_textarea_field( (string) $excerpt ),
					'content_excerpt'    => sanitize_textarea_field( wp_trim_words( $content, 90, '' ) ),
					'word_count_approx'  => str_word_count( wp_strip_all_tags( $content ) ),
					'modified_gmt'       => sanitize_text_field( (string) ( self::object_property( $post, 'post_modified_gmt', '' ) ) ),
					'published_gmt'      => sanitize_text_field( (string) ( self::object_property( $post, 'post_date_gmt', '' ) ) ),
					'has_featured_image' => function_exists( 'has_post_thumbnail' ) ? (bool) has_post_thumbnail( $post_id ) : false,
					'sample_groups'      => array( $sample_group ),
					'sample_reasons'     => array( $sample_reason ),
				);
			}
		};

		if ( function_exists( 'get_posts' ) ) {
			$append_posts(
				get_posts(
					array_merge(
						$query_defaults,
						array(
							'orderby' => 'modified',
							'order'   => 'DESC',
						)
					)
				),
				'recently_updated',
				'recent public content that may need follow-up or internal links'
			);
			$append_posts(
				get_posts(
					array_merge(
						$query_defaults,
						array(
							'orderby' => 'modified',
							'order'   => 'ASC',
						)
					)
				),
				'older_content',
				'older public content that may need refresh or consolidation'
			);
			$missing_featured_image_posts = function_exists( 'has_post_thumbnail' )
				? array_slice(
					array_values(
						array_filter(
							get_posts(
								array_merge(
									$query_defaults,
									array(
										'posts_per_page' => 18,
										'orderby'        => 'modified',
										'order'          => 'DESC',
									)
								)
							),
							static function ( $post ): bool {
								$post_id = is_object( $post ) ? absint( self::object_property( $post, 'ID', 0 ) ) : 0;
								return 0 < $post_id && ! has_post_thumbnail( $post_id );
							}
						)
					),
					0,
					6
				)
				: array();
			$append_posts(
				$missing_featured_image_posts,
				'missing_featured_image',
				'public content without a featured image candidate'
			);
		}

		$items          = array_values( $items_by_id );
		$items_in_group = static function ( array $sample_items, string $group ): array {
			return array_values(
				array_filter(
					$sample_items,
					static function ( array $item ) use ( $group ): bool {
						return in_array( $group, (array) ( $item['sample_groups'] ?? array() ), true );
					}
				)
			);
		};

		$counts = array();
		if ( function_exists( 'wp_count_posts' ) ) {
			foreach ( array( 'post', 'page' ) as $post_type ) {
				$count                = wp_count_posts( $post_type );
				$counts[ $post_type ] = array(
					'publish' => absint( $count->publish ?? 0 ),
					'draft'   => absint( $count->draft ?? 0 ),
					'future'  => absint( $count->future ?? 0 ),
				);
			}
		}

		$terms = array();
		if ( function_exists( 'get_terms' ) ) {
			$term_items = get_terms(
				array(
					'taxonomy'   => array( 'category', 'post_tag' ),
					'hide_empty' => true,
					'number'     => 12,
					'orderby'    => 'count',
					'order'      => 'DESC',
				)
			);
			if ( ! is_wp_error( $term_items ) && is_array( $term_items ) ) {
				foreach ( $term_items as $term ) {
					$terms[] = array(
						'name'     => sanitize_text_field( (string) ( self::object_property( $term, 'name', '' ) ) ),
						'taxonomy' => sanitize_key( (string) ( self::object_property( $term, 'taxonomy', '' ) ) ),
						'count'    => absint( self::object_property( $term, 'count', 0 ) ),
					);
				}
			}
		}

		return array(
			'site_name'                      => function_exists( 'get_bloginfo' ) ? sanitize_text_field( (string) get_bloginfo( 'name' ) ) : '',
			'tagline'                        => function_exists( 'get_bloginfo' ) ? sanitize_text_field( (string) get_bloginfo( 'description' ) ) : '',
			'home_url'                       => function_exists( 'home_url' ) ? esc_url_raw( (string) home_url( '/' ) ) : '',
			'post_counts'                    => $counts,
			'top_terms'                      => $terms,
			'content_samples'                => $items,
			'recent_content'                 => $items_in_group( $items, 'recently_updated' ),
			'older_content'                  => $items_in_group( $items, 'older_content' ),
			'missing_featured_image_content' => $items_in_group( $items, 'missing_featured_image' ),
			'sample_summary'                 => array(
				'total_unique_content_items'   => count( $items ),
				'recent_content_count'         => count( $items_in_group( $items, 'recently_updated' ) ),
				'older_content_count'          => count( $items_in_group( $items, 'older_content' ) ),
				'missing_featured_image_count' => count( $items_in_group( $items, 'missing_featured_image' ) ),
				'top_term_count'               => count( $terms ),
			),
			'snapshot_policy'                => 'bounded_public_content_opportunity_sample_only',
		);
	}


	public function collect_hosted_ai_media_alt_snapshot( int $limit ): array {
		$attachments = function_exists( 'get_posts' ) ? get_posts(
			array(
				'post_type'      => 'attachment',
				'post_status'    => 'inherit',
				'post_mime_type' => 'image',
				'posts_per_page' => max( 1, min( 60, $limit * 4 ) ),
				'orderby'        => 'date',
				'order'          => 'DESC',
			)
		) : array();

		$items       = array();
		$missing_alt = 0;
		$weak_alt    = 0;
		foreach ( is_array( $attachments ) ? $attachments : array() as $attachment ) {
			if ( ! is_object( $attachment ) ) {
				continue;
			}
			$attachment_id = absint( self::object_property( $attachment, 'ID', 0 ) );
			if ( 0 >= $attachment_id ) {
				continue;
			}
			$item = $this->client->hosted_ai_media_alt_snapshot_item( $attachment_id, 'media_library_sample' );
			if ( empty( $item ) ) {
				continue;
			}
			if ( ! empty( $item['missing_alt'] ) ) {
				++$missing_alt;
			}
			$is_weak_alt = ! empty( $item['missing_alt'] )
				|| $this->media_alt_candidate_is_too_short( (string) ( $item['alt'] ?? '' ) )
				|| $this->media_alt_is_filename_like( (string) ( $item['alt'] ?? '' ), $item );
			if ( $is_weak_alt ) {
				++$weak_alt;
			}
			$items[] = $item;
			if ( count( $items ) >= $limit ) {
				break;
			}
		}

		return array(
			'sample_size'       => count( $items ),
			'missing_alt_count' => $missing_alt,
			'weak_alt_count'    => $weak_alt,
			'items'             => array_slice( $items, 0, $limit ),
			'snapshot_policy'   => 'media_library_metadata_sample_only',
			'media_scope'       => 'media_library_sample',
			'media_filter'      => 'all_recent',
		);
	}


	private function media_alt_clean_candidate( string $value ): string {
		$value = trim( sanitize_textarea_field( wp_strip_all_tags( $value ) ) );
		$value = preg_replace( '/\s+/u', ' ', $value ) ?? $value;

		return trim( $value );
	}


	private function media_alt_normalized_candidate( string $value ): string {
		$value = strtolower( $this->media_alt_clean_candidate( $value ) );
		$value = preg_replace( '/https?:\/\/\S+/i', '', $value ) ?? $value;
		$value = preg_replace( '/\.[a-z0-9]{2,5}\b/i', '', $value ) ?? $value;
		$value = preg_replace( '/[^a-z0-9\x{4e00}-\x{9fff}]+/u', ' ', $value ) ?? $value;
		$value = preg_replace( '/\s+/u', ' ', $value ) ?? $value;

		return trim( $value );
	}


	private function media_alt_candidate_is_too_short( string $value ): bool {
		$normalized = $this->media_alt_normalized_candidate( $value );
		if ( '' === $normalized ) {
			return true;
		}
		if ( preg_match( '/\p{Han}/u', $normalized ) ) {
			return $this->hosted_ai_text_length( $normalized ) < 4;
		}

		return $this->hosted_ai_text_length( $normalized ) < 18;
	}


	private function media_alt_filename_descriptor( string $filename ): string {
		$value = preg_replace( '/\.[a-z0-9]{2,5}$/i', '', $filename );
		$value = preg_replace( '/[-_]+/', ' ', is_string( $value ) ? $value : '' );
		$value = preg_replace( '/\b\d{2,5}x\d{2,5}\b/i', '', is_string( $value ) ? $value : '' );
		$value = preg_replace( '/\s+/', ' ', is_string( $value ) ? $value : '' );

		return sanitize_text_field( trim( (string) $value ) );
	}


	private function media_alt_is_filename_like( string $value, array $item ): bool {
		$value = strtolower( trim( $value ) );
		if ( '' === $value ) {
			return false;
		}

		$filename = strtolower( $this->media_alt_filename_descriptor( (string) ( $item['filename'] ?? '' ) ) );
		if ( '' !== $filename && $value === $filename ) {
			return true;
		}

		return (bool) preg_match( '/^(img|dsc|image|photo|screenshot|screen-shot)[-_ ]?\d+$/i', $value );
	}


	public function site_knowledge_post_types(): array {
		$post_types = apply_filters( 'npcink_toolbox_site_knowledge_post_types', array( 'post', 'page' ) );
		if ( ! is_array( $post_types ) ) {
			$post_types = array( 'post', 'page' );
		}

		$post_types = array_values(
			array_unique(
				array_filter(
					array_map( 'sanitize_key', $post_types ),
					static fn( string $post_type ): bool => '' !== $post_type && 'attachment' !== $post_type
				)
			)
		);

		return array() === $post_types ? array( 'post', 'page' ) : $post_types;
	}


	/**
	 * Bounded pending-comment sample for the Cloud comment moderation review.
	 *
	 * Collects only approved-would-be-public fields: comment content truncated
	 * to 2000 characters, author display name, author URL, and a bounded parent
	 * post title. Comment author email, IP address, and user agent are never
	 * collected or forwarded.
	 */
	public function collect_hosted_ai_comment_moderation_sample( int $limit ): array {
		$limit    = max( 1, min( 50, $limit ) );
		$comments = array();
		if ( function_exists( 'get_comments' ) ) {
			$comments = get_comments(
				array(
					'status'  => 'hold',
					'type'    => 'comment',
					'number'  => $limit,
					'orderby' => 'comment_date_gmt',
					'order'   => 'DESC',
				)
			);
		}

		$items = array();
		foreach ( $comments as $comment ) {
			if ( ! is_object( $comment ) ) {
				continue;
			}
			$comment_id = absint( self::object_property( $comment, 'comment_ID', 0 ) );
			if ( 0 >= $comment_id ) {
				continue;
			}

			$post_id    = absint( self::object_property( $comment, 'comment_post_ID', 0 ) );
			$post_title = '';
			if ( $post_id && function_exists( 'get_post_status' ) && 'publish' === (string) get_post_status( $post_id ) && function_exists( 'get_the_title' ) ) {
				// Explicit character bound: wp_trim_words switches to character mode on character-count locales and would truncate mid-word.
				$post_title = sanitize_text_field( (string) get_the_title( $post_id ) );
				$post_title = function_exists( 'mb_substr' ) ? mb_substr( $post_title, 0, 80 ) : substr( $post_title, 0, 80 );
			}
			$content = (string) ( self::object_property( $comment, 'comment_content', '' ) );
			if ( function_exists( 'mb_substr' ) ) {
				$content = mb_substr( $content, 0, 2000 );
			} else {
				$content = substr( $content, 0, 2000 );
			}

			$items[] = array(
				'comment_id'  => $comment_id,
				'post_id'     => $post_id,
				'post_title'  => $post_title,
				'author_name' => sanitize_text_field( (string) ( self::object_property( $comment, 'comment_author', '' ) ) ),
				'author_url'  => esc_url_raw( (string) ( self::object_property( $comment, 'comment_author_url', '' ) ) ),
				'content'     => sanitize_textarea_field( $content ),
				'date_gmt'    => sanitize_text_field( (string) ( self::object_property( $comment, 'comment_date_gmt', '' ) ) ),
			);
		}

		$pending_total = count( $items );
		if ( function_exists( 'wp_count_comments' ) ) {
			$counts        = wp_count_comments();
			$pending_total = absint( $counts->moderated ?? 0 );
		}

		return array(
			'snapshot_policy' => 'pending_hold_approved_would_be_public_fields_only',
			'sampled_status'  => 'hold',
			'limit'           => $limit,
			'pending_total'   => $pending_total,
			'items'           => $items,
		);
	}
}
