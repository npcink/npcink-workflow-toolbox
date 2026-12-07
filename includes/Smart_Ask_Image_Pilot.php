<?php
/**
 * Development-only, read-only Smart Ask image decision contract.
 *
 * @package Npcink_Toolbox
 */

namespace Npcink_Toolbox;

defined( 'ABSPATH' ) || exit;

final class Smart_Ask_Image_Pilot {

	private const IMAGE_EXTENSION = '\.(?:jpe?g|png|webp|avif|gif|bmp|tiff?|svg|heic|heif|ico)';

	public static function enabled(): bool {
		return defined( 'NPCINK_TOOLBOX_SMART_ASK_IMAGE_PILOT' ) && true === constant( 'NPCINK_TOOLBOX_SMART_ASK_IMAGE_PILOT' )
			&& in_array( wp_get_environment_type(), array( 'local', 'development' ), true );
	}

	/** Redact locators and detect cues for routing, never for attachment selection. */
	public static function prepare( array $parts, int $selected ): array|false|null {
		$has_image_reference = false;
		$has_reference       = false;
		$upload_path         = trim( (string) wp_parse_url( (string) ( wp_get_upload_dir()['baseurl'] ?? '' ), PHP_URL_PATH ), '/' );
		$upload_prefix       = '' === $upload_path ? '' : '(?<![\w/@.-])' . preg_quote( $upload_path, '~' ) . '/|';
		$locator_extension   = '(?:\.|%2e)' . substr( self::IMAGE_EXTENSION, 2 );
		$path_component      = '[\w.%\x7e!\x24&\x27()*+,;=@-]';
		$bare_image_path     = '(?<![\w/@.-])(?=(?:' . $path_component . '+/)+[^\s<>"`?#]+' . $locator_extension . '(?![a-z0-9_]))' . $path_component . '+/';
		$filename            = '[\w.%][^\s<>/"`?#]*' . $locator_extension;
		$explicit_filename   = '(?<![\w/@.-])(?=' . $filename . '(?:[?#)>"`.,:;!\x27\]，。：；！？”’」』】）\p{Han}]|\s|\z))[\w.%]';
		$attachment_query    = '(?<attachment_query>(?=\??(?:[^\s<>"`?#&]+&(?:amp;)?)*attachment_id=)(?:\?|(?<![\w/@.-])[\w%]))';
		$relative_path       = '[\w.%\x7e!\x24&\x27()*+,;=:@/-]';
		// A query can start with a flag; require an assignment or separator somewhere to distinguish it from prose.
		$relative_query_path = '(?:(?<![\w/@.-])' . $relative_path . '+)?\?(?=[^\s<>"`?#]*[=&])';
		$opaque_path_query   = '(?<![\w/@.-])(?:' . $path_component . '+/)+' . $path_component . '+\?(?=[^\s<>"`?#])';
		$quoted_image        = '(?<quoted_image>(?<!\w)(?<quote>["\x27`])(?:(?!\k<quote>)[^\r\n<>])+' . $locator_extension . '(?:[?#](?:(?!\k<quote>)[^\r\n<>])*)?\k<quote>)(?:(?=(?<quoted_continuation>[\p{L}\p{N}&=#%/\x27"`]))|)';
		foreach ( $parts as &$part ) {
			// Inline image data may contain markup and spaces, so its end is not safely identifiable.
			if ( false !== stripos( $part, 'data:image/' ) ) {
				return false;
			}
			$ambiguous_quote = false;
			// Scan together. Refuse a query cut short by ambiguous quotes rather than sending its remainder.
			$part = preg_replace_callback(
				'~' . $quoted_image . '|<?(?<locator>(?:[a-z][a-z0-9+.-]*://|(?<![a-z0-9_./-])(?:\.\.?/|/)|' . $upload_prefix . $bare_image_path . '|' . $explicit_filename . '|' . $attachment_query . '|' . $relative_query_path . '|' . $opaque_path_query . '|(?<![\w/@.-])(?:[\w-]+\.)+[a-z][a-z0-9-]*(?::[0-9]+)?[/?\#]|(?<![\w/@.-])(?:uploads|wp-content(?:/uploads)?|images|media)/)[^\s<>"`]+)(?<query_quote>["`])?>?~iu',
				static function ( array $match ) use ( &$has_image_reference, &$has_reference, &$ambiguous_quote ): string {
					$has_reference = true;
					if ( '' !== $match['quoted_image'] ) {
						$quoted_token        = substr( $match['quoted_image'], 1, -1 );
						$ambiguous_quote     = $ambiguous_quote || ( false !== strpbrk( $quoted_token, '?#' ) && ( ! empty( $match['quoted_continuation'] ) || str_ends_with( $quoted_token, '=' ) ) );
						$has_image_reference = true;
						return '[image reference]';
					}
					$token       = $match['locator'];
					$query_start = strcspn( $token, '?#' );
					if ( $query_start < strlen( $token ) && ( ! empty( $match['query_quote'] ) || 0 !== substr_count( substr( $token, $query_start ), "'" ) % 2 ) ) {
						$ambiguous_quote = true;
					}
					$url       = preg_replace( '/[.,:;!?\x27\]，。：；！？、）】”’」』]+\z/u', '', $token ) ?? $token;
					$unmatched = substr_count( $url, ')' ) - substr_count( $url, '(' );
					while ( $unmatched-- > 0 && str_ends_with( $url, ')' ) ) {
						$url = substr( $url, 0, -1 );
					}
					$query = wp_parse_url( $url, PHP_URL_QUERY );
					if ( '' !== ( $match['attachment_query'] ?? '' ) || ( is_string( $query ) && preg_match( '/(?:\A|&(?:amp;)?)attachment_id=/i', $query ) ) ) {
						$has_image_reference = true;
						return '[attachment reference]';
					}
					$path = wp_parse_url( $url, PHP_URL_PATH );
					if ( is_string( $path ) && preg_match( '~' . self::IMAGE_EXTENSION . '\z~i', rawurldecode( $path ) ) ) {
						$has_image_reference = true;
						return '[image reference]';
					}
					$path_token = substr( $url, 0, strcspn( $url, '?#' ) );
					if ( preg_match( '~' . self::IMAGE_EXTENSION . '[\p{Han}，。：；！？、]+\z~iu', rawurldecode( $path_token ) ) ) {
						$has_image_reference = true;
						return '[image reference]';
					}
					return '[link or path omitted]';
				},
				$part
			);
			if ( $ambiguous_quote || ! is_string( $part ) ) {
				return false;
			}
			$part = preg_replace_callback(
				'~(?:(?<image>\b(?:image|attachment)\b|图片|图像|附件)|(?<entity>\b(?:article|post|page|comment)\b|文章|页面|评论))?(?(entity)[\s(:：（]*|(?(image)[\s:：]*|\s*))\K(?:#|(?(image)ID(?:\s*[:：=]|\s+)|\bID\s*[:：=])|(?(image)(?<=[\s:：\p{Han}])|(?!)))\s*(?<id>[0-9]+)(?<suffix>[a-z0-9_]+|[./-][a-z0-9_]+)?~iu',
				static function ( array $match ) use ( &$has_image_reference, &$has_reference ): string {
					if ( ! empty( $match['entity'] ) ) {
						return $match[0];
					}
					$has_reference       = true;
					$has_image_reference = $has_image_reference || ! empty( $match['image'] );
					if ( ! empty( $match['suffix'] ) || ! preg_match( '/\A[1-9][0-9]{0,9}\z/', $match['id'] ) ) {
						return '[invalid attachment reference]';
					}
					return '[attachment reference]';
				},
				$part
			);
			if ( ! is_string( $part ) ) {
				return false;
			}
		}
		unset( $part );
		$can_offer = $selected > 0 || $has_image_reference;
		if ( ! $can_offer && ! $has_reference ) {
			return null;
		}
		return array(
			'parts'     => $parts,
			'can_offer' => $can_offer,
		);
	}

	public static function instructions(): string {
		return <<<'PROMPT'
One additional decision is available when the operator wants to compare one referenced image after compression or format conversion. For this decision only, return exactly action="compare_image" and format (webp, avif, jpeg, png, or original), without source or message. A redacted or selected image is a locator, not evidence. Questions about how much space a conversion would save can use this preview at original dimensions. For compression without a requested format use original; for a general comparison of more efficient output use webp. If the operator also mentions replacement, select only the preview; it never authorizes replacement. Do not use this option for deletion, write-only requests, bulk edits, watermarking, or resize. For other tasks, including an ordinary site question that happens to mention an image, or when clarification is needed, use the original action, source, message contract above.
PROMPT;
	}

	public static function valid_decision( $value ): bool {
		if ( ! is_array( $value ) || 2 !== count( $value ) || ! is_string( $value['action'] ?? null ) || ! is_string( $value['format'] ?? null ) ) {
			return false;
		}
		return 'compare_image' === $value['action'] && in_array( $value['format'], array( 'webp', 'avif', 'jpeg', 'png', 'original' ), true );
	}

	/** The existing Media Library picker supplies the target after the model decision. */
	public static function review( array $decision, string $run_id ): array {
		return array(
			'action'       => 'local_media_action',
			'message'      => __( 'Generate a preview to compare the actual file sizes. The original will stay unchanged.', 'npcink-workflow-toolbox' ),
			'media_review' => array(
				'format'           => $decision['format'],
				'attachment_id'    => 0,
				'context_bound'    => false,
				'measured_preview' => true,
			),
			'run_id'       => $run_id,
		);
	}
}
