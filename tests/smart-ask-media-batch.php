<?php
/** Exercise the real Smart Ask controller and batch bridge with a local transport double. */
use Npcink_Toolbox\Smart_Ask_Media_Batch_Preview;

define( 'NPCINK_TOOLBOX_SMART_ASK_MEDIA_PREVIEW_PILOT', true );
define( 'NPCINK_TOOLBOX_SMART_ASK_MEDIA_BATCH_PILOT', true );
function npcink_cloud_addon_get_media_derivative_dispatch_receipt() { throw new Exception( 'No single-image dispatch.' ); }
function npcink_cloud_addon_get_media_derivative_run_result() { throw new Exception( 'No single-image result.' ); }
function get_post_thumbnail_id( $id ) { return 0; }
function wp_verify_nonce( $nonce, $action ) { return 'wp_rest' === $action ? 'test' === $nonce : wp_create_nonce( $action ) === $nonce; }
function is_user_logged_in() { return true; }
function get_current_user_id() { return $GLOBALS['fixture_user']; }
function get_current_blog_id() { return 1; }
function wp_salt( $scheme ) { return 'test'; }
function get_attached_file( $id ) { return $GLOBALS['batch_files'][ $id ]; }
function wp_filesize( $path ) { return filesize( $path ); }
function wp_convert_hr_to_bytes( $limit ) { return -1; }
function get_post_mime_type( $id ) { return $GLOBALS['fixture_mime'][ $id ] ?? 'image/png'; }

final class Npcink_Cloud_Media_Batch_Transport {
	public static array $calls = array();
	public static $receipt;
	public static function is_enabled() { return true; }
	public static function recover( $key ) {
		check( $key === 'ask_media_batch_v1_' . $GLOBALS['review']['cloud_batch_scope'], 'Recovery uses the reviewed key.' );
		self::$calls[] = 'read';
		return self::$receipt ?? new WP_Error( 'missing', '', array( 'cloud_http_status' => 404, 'cloud_error_code' => 'runtime.run_not_found' ) );
	}
	public static function upload_source( $file, $key ) {
		self::$calls[] = 'upload';
		return hash( 'sha256', $file['contents'] );
	}
	public static function submit( $sources, $key ) {
		check( array_values( array_map( static fn( $item ) => hash_file( 'sha256', get_attached_file( $item['attachment_id'] ) ), $GLOBALS['review']['items'] ) ) === $sources, 'Reviewed order reaches Cloud.' );
		check( $key === 'ask_media_batch_v1_' . $GLOBALS['review']['cloud_batch_scope'], 'Submission uses the reviewed key.' );
		self::$calls[] = 'submit';
		self::$receipt = array( 'run_id' => 'run_' . str_repeat( 'a', 32 ), 'status' => 'queued', 'outcome' => 'pending', 'items' => array_map(
			static fn( $position ) => array( 'position' => $position, 'status' => 'queued' ), range( 1, count( $sources ) )
		) );
		return new WP_Error( 'lost_response' );
	}
}

reset_case();
$fixture_user = 11;
$batch_uuid = '01234567-89ab-4cde-8012-123456789abc';
$batch_dir = sys_get_temp_dir() . '/ask-pair-' . bin2hex( random_bytes( 8 ) );
mkdir( $batch_dir, 0700 );
$batch_files = array( 42 => "$batch_dir/a.png", 44 => "$batch_dir/b.png" );
register_shutdown_function( static function () use ( &$batch_files, $batch_dir ) {
	foreach ( $batch_files as $path ) if ( is_file( $path ) ) unlink( $path );
	rmdir( $batch_dir );
} );
$png = base64_decode( 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=' );
$rows = array();
foreach ( $batch_files as $id => $path ) {
	file_put_contents( $path, $png . str_repeat( chr( $id ), 500001 ) );
	$GLOBALS['posts'][ $id ] = new WP_Post( $id, 'Attachment', '', 'inherit', '', 'attachment' );
	$rows[] = array( 'attachment_id' => $id, 'mime_type' => 'image/png', 'body_post_ids' => array( 8 ), 'featured_post_ids' => array(), 'bytes' => filesize( $path ) );
}
$GLOBALS['posts'][8] = new WP_Post( 8, '花园测试笔记', '' );
$GLOBALS['read_abilities'] = array(
	$search_name => new WP_Ability( $search_name, static fn() => array( 'total' => 1, 'items' => array( array( 'id' => 8 ) ) ) ),
	$check_name => new WP_Ability( $check_name, static fn() => array() ),
	$image_tool => new WP_Ability( $image_tool, static function ( $args ) use ( &$rows ) {
		check( 500001 === $args['min_bytes'] && ! isset( $args['preview_format'] ), 'Only inventory fields reach the local reader.' );
		return array( 'post_ids' => array( 8 ), 'items' => $rows, 'matched_count' => count( $rows ), 'unknown_size_count' => 0, 'unresolved_count' => 0, 'scan_truncated' => false, 'items_truncated' => false );
	} ),
);
$GLOBALS['runtime'] = static function ( $payload ) use ( $search_name, $image_tool, $model_response ) {
	$user = json_decode( $payload['input']['messages'][1]['content'], true );
	if ( ! isset( $user['observation'] ) ) return $model_response( array( 'action' => 'call', 'tool' => $search_name, 'args' => array( 'search' => '花园测试笔记' ) ), 'run_find' );
	return $model_response( array( 'action' => 'call', 'tool' => $image_tool, 'args' => array(
		'reference' => $user['observation']['reference'], 'minimum' => array( 'literal' => '500KB', 'comparison' => 'above' ), 'preview_format' => 'webp',
	) ), 'run_preview' );
};
$ask = new WP_REST_Request();
$ask->input = array( 'question' => '把《花园测试笔记》中超过500KB的图片转为WebP，保持尺寸，预览后替换原图', 'conversation_id' => 'test-conversation' );
$review = $controller->smart_ask( $ask )->get_data()['media_preview_review'] ?? null;
check( $review && array( 42, 44 ) === array_column( $review['items'], 'attachment_id' ), 'Smart Ask binds both images before dispatch.' );
check( 600 === end( $GLOBALS['calls'] )[0]['input']['params']['max_tokens'], 'Published inventory keeps its original selector budget.' );
$draft = clone $GLOBALS['posts'][8];
$draft->post_status = 'draft';
$draft->post_content = 'private-editor-text';
$GLOBALS['posts'][8] = $draft;
$editor = clone $ask;
$editor->input['question'] = '把这篇草稿超过500KB的图片转换为WebP';
$editor->input['editor_media'] = Npcink_Toolbox\Smart_Ask_Media_Batch_Preview::editor_context( $draft );
$selector = $GLOBALS['runtime'];
$GLOBALS['runtime'] = static function ( $payload ) use ( $selector, $editor ) {
	check( 1200 === $payload['input']['params']['max_tokens'] && 0 === $payload['retry_max'] && false === $payload['policy']['allow_fallback'], 'Bound the draft selector to one attempt.' );
	$json = json_encode( $payload, JSON_UNESCAPED_UNICODE );
	foreach ( array( 'private-editor-text', '花园测试笔记', $editor->input['editor_media'], 'test-conversation' ) as $private ) {
		check( ! str_contains( $json, $private ), 'No draft information sent to the model.' );
	}
	return $selector( $payload );
};
$draft_review = $controller->smart_ask( $editor )->get_data()['media_preview_review'] ?? null;
check( $draft_review && $draft_review['cloud_batch_scope'] !== $review['cloud_batch_scope'], 'Only saved editor context offers the draft pair.' );
// A draft always protects image references, regardless of the separate single-image pilot.
$draft_runtime = $GLOBALS['runtime'];
foreach ( array( false, true ) as $single_image_enabled ) {
	if ( $single_image_enabled ) define( 'NPCINK_TOOLBOX_SMART_ASK_IMAGE_PILOT', true );
	foreach ( array( 'question', 'details' ) as $turn ) {
		foreach ( array( 'images/private.jpg?x=fixture-private', 'data:image/png;base64,aGVsbG8=', 'data:im<b>age/png;base64,aGVsbG8=', 'images/private.jpg?x="fixture-private"' ) as $index => $locator ) {
			$probe = clone $editor;
			if ( 'question' === $turn ) {
				$probe->input['question'] .= ' ' . $locator;
			} else {
				$probe->input['details'] = array( '也看看 ' . $locator );
			}
			$sent = 0;
			$GLOBALS['runtime'] = static function ( $payload ) use ( &$sent, $draft_runtime ) {
				++$sent;
				$json = json_encode( $payload, JSON_UNESCAPED_SLASHES );
				check( str_contains( $json, '[image reference]' ) && ! str_contains( $json, 'fixture-private' ) && ! str_contains( $json, 'private.jpg' ) && ! str_contains( $json, 'aGVsbG8=' ), 'Draft locators never reach the selector.' );
				return $draft_runtime( $payload );
			};
			$response = $controller->smart_ask( $probe );
			if ( 0 === $index ) {
				check( 1 === $sent && array( 42, 44 ) === array_column( $response->get_data()['media_preview_review']['items'], 'attachment_id' ), 'Redaction preserves the reviewed draft scope, not a single-image offer.' );
			} else {
				check( 0 === $sent && is_wp_error( $response ) && 'npcink_toolbox_ask_context' === $response->get_error_code(), 'Reject inline or ambiguous image data before model dispatch.' );
			}
		}
	}
}
$GLOBALS['runtime'] = $draft_runtime;
// Exercise the real draft controller; issue new reviews in visible order.
$original_reader = $GLOBALS['read_abilities'][ $image_tool ];
$original_rows = $rows;
foreach ( array( 'complete', 'tie', 'zero', 'unknown', 'partial', 'unresolved', 'hidden_size', 'truncated' ) as $case ) {
	$rows = $original_rows;
	$rows[0]['bytes'] = 'zero' === $case ? 0 : 600000;
	$rows[1]['bytes'] = in_array( $case, array( 'tie', 'zero' ), true ) ? $rows[0]['bytes'] : 1800000;
	if ( 'unknown' === $case ) unset( $rows[0]['bytes'] );
	if ( 'truncated' === $case ) {
		foreach ( array( 45, 46, 47 ) as $id ) {
			$GLOBALS['posts'][$id] = new WP_Post( $id, 'Attachment', '', 'inherit', '', 'attachment' );
			$batch_files[$id] = "$batch_dir/$id.png";
			$rows[] = array( 'attachment_id' => $id ) + $rows[0];
		}
	}
	$GLOBALS['read_abilities'][$image_tool] = new WP_Ability( $image_tool, static fn() => array(
		'post_ids' => array( 8 ), 'items' => $rows, 'matched_count' => 'truncated' === $case ? 6 : 2,
		'unknown_size_count' => (int) ( 'hidden_size' === $case ), 'unresolved_count' => (int) ( 'unresolved' === $case ),
		'scan_truncated' => 'partial' === $case, 'items_truncated' => 'truncated' === $case,
	) );
	$compare = clone $editor;
	$compare->input['question'] = '看看哪些图片比较占空间';
	$GLOBALS['runtime'] = static function ( $payload ) use ( $image_tool, $model_response ) {
		$user = json_decode( $payload['input']['messages'][1]['content'], true );
		return $model_response( array( 'action' => 'call', 'tool' => $image_tool, 'args' => array( 'reference' => $user['observation']['reference'] ) ), 'run_sizes' );
	};
	$before = count( $GLOBALS['calls'] );
	$data = $controller->smart_ask( $compare )->get_data();
	$parts = $data['local_report']['sections'];
	check( $before + 1 === count( $GLOBALS['calls'] ) && ! isset( $data['media_preview_review'] ), 'No extra model turn or conversion offer.' );
	check( ( 'complete' === $case ? '1. Image #44' : '1. Image #42' ) === $parts[2]['title'], 'Only rank complete results, preserving ties: ' . $case );
	check( in_array( $case, array( 'complete', 'tie' ), true ) === str_contains( json_encode( $parts ), '% of matching' ), 'Comparison scope: ' . $case );
	if ( 'complete' === $case ) {
		check( str_contains( $parts[2]['summary'], '75.0%' ) && str_contains( $parts[3]['summary'], '25.0%' ), 'Shares use total matching bytes.' );
		// Same size question, optional next step: the answer and scope must not change.
		$GLOBALS['runtime'] = static function ( $payload ) use ( $image_tool, $model_response ) {
			$user = json_decode( $payload['input']['messages'][1]['content'], true );
			return $model_response( array( 'action' => 'call', 'tool' => $image_tool, 'args' => array( 'reference' => $user['observation']['reference'], 'preview_format' => 'webp' ) ), 'run_sizes_offer' );
		};
		$offered = $controller->smart_ask( $compare )->get_data();
		check( $parts === $offered['local_report']['sections'] && array( 44, 42 ) === array_column( $offered['media_preview_review']['items'], 'attachment_id' ), 'An optional offer preserves the ranked size answer and its exact scope.' );
		check( $before + 2 === count( $GLOBALS['calls'] ) && ! Npcink_Cloud_Media_Batch_Transport::$calls && false === $offered['proposal_created'] && ! $offered['direct_wordpress_write'], 'An offer adds no model turn, conversion, proposal or write.' );
		$GLOBALS['runtime'] = $selector;
		$ranked = $controller->smart_ask( $editor )->get_data();
		check( array( 44, 42 ) === array_column( $ranked['media_preview_review']['items'], 'attachment_id' ), 'Review order matches the numbered report.' );
		$quality = clone $editor;
		$quality->input['editor_selection'] = $ranked['editor_selection'];
		$quality->input['details'] = array( '超过 500KB', '转 WebP', '哪张图片压缩后效果不好？' );
		$GLOBALS['runtime'] = static function ( $payload ) use ( $model_response ) {
			$user = json_decode( $payload['input']['messages'][1]['content'], true );
			check( '哪张图片压缩后效果不好？' === $user['question'] && array( '超过 500KB', '转 WebP' ) === array_slice( $user['history'], 1 ) && ! isset( $user['details'] ), 'Fourth request is current, earlier filters remain history.' );
			$observation = $user['observation'];
			unset( $observation['reference'] );
			check( array( 'list_count' => 2, 'webp_offer' => true ) === $observation, 'A preview offer does not report conversion or quality.' );
			return $model_response( array( 'action' => 'clarify', 'message' => '还没有效果数据，需要先预览吗？' ), 'run_effect' );
		};
		$effect = $controller->smart_ask( $quality )->get_data();
		check( 'clarification' === $effect['answer_basis'] && ! isset( $effect['media_preview_review'] ) && ! Npcink_Cloud_Media_Batch_Transport::$calls, 'Clarification neither repeats the offer nor dispatches.' );
		$before = count( $GLOBALS['calls'] );
		$explanation = '上次提供了两张图的预览入口，没有可比较的结果。';
		$GLOBALS['runtime'] = static fn() => $model_response( array( 'action' => 'guidance', 'message' => $explanation ), 'run_guidance' );
		$answer = $controller->smart_ask( $quality )->get_data();
		check( 'general_guidance' === $answer['answer_basis'] && $explanation === $answer['answer'] && 'run_guidance' === $answer['run_id'], 'Explain the evidence gap as an ordinary answer.' );
		check( ! array_intersect( array_keys( $answer ), array( 'editor_selection', 'local_report', 'media_preview_review', 'setting_review' ) ) && $before + 1 === count( $GLOBALS['calls'] ) && 'no_store' === $GLOBALS['calls'][$before][0]['storage_mode'] && ! Npcink_Cloud_Media_Batch_Transport::$calls, 'One answer, no new selection or tool.' );
		foreach ( array( '', 'password=FixtureValue00000', 'https://example.invalid', '<b>foo</b>', str_repeat( 'x', 601 ), array() ) as $unsafe ) {
			$GLOBALS['runtime'] = static fn() => $model_response( array( 'action' => 'guidance', 'message' => $unsafe ), 'run_unsafe' );
			check( is_wp_error( $controller->smart_ask( $quality ) ), 'Unsafe guidance rejected.' );
		}
		$GLOBALS['runtime'] = static fn() => $model_response( array( 'action' => 'guidance', 'message' => $explanation, 'tool' => $image_tool, 'args' => array() ), 'run_mixed' );
		check( is_wp_error( $controller->smart_ask( $quality ) ), 'Guidance cannot include a tool call.' );
		$probe = clone $quality;
		$before = count( $GLOBALS['calls'] );
		foreach ( array( 'password=FixtureValue00000', str_repeat( '图', 2000 ) ) as $blocked ) {
			$probe->input['details'][0] = $blocked;
			check( is_wp_error( $controller->smart_ask( $probe ) ) && $before === count( $GLOBALS['calls'] ), 'Old unsafe or oversized turns fail before dispatch.' );
		}
		$GLOBALS['runtime'] = $selector;
		$GLOBALS['fixture_mime'][42] = 'image/gif';
		$mixed = $controller->smart_ask( $editor )->get_data();
		unset( $GLOBALS['fixture_mime'][42] );
		check( ! isset( $mixed['media_preview_review'] ) && isset( $mixed['editor_selection'] ), 'Rejected mixed batch still returns a scoped inventory.' );
		$quality->input['editor_selection'] = $mixed['editor_selection'];
		$GLOBALS['runtime'] = static function ( $payload ) use ( $model_response ) {
			$user = json_decode( $payload['input']['messages'][1]['content'], true );
			check( false === $user['observation']['webp_offer'], 'A rejected batch never offered a preview, even with source fingerprints.' );
			return $model_response( array( 'action' => 'finish' ), 'run_no_offer' );
		};
		check( 'clarification' === $controller->smart_ask( $quality )->get_data()['answer_basis'] && ! Npcink_Cloud_Media_Batch_Transport::$calls, 'Rejected offer remains read-only.' );
		$GLOBALS['runtime'] = $selector;
		$empty = clone $editor;
		$empty->input['editor_selection'] = $ranked['editor_selection'];
		$empty->input['details'] = array( '只要超过2MB的' );
		$reader = $GLOBALS['read_abilities'][$image_tool];
		$GLOBALS['read_abilities'][$image_tool] = new WP_Ability( $image_tool, static fn() => array(
			'post_ids' => array( 8 ), 'items' => array(), 'matched_count' => 0, 'unknown_size_count' => 0,
			'unresolved_count' => 0, 'scan_truncated' => false, 'items_truncated' => false,
		) );
		check( is_wp_error( $controller->smart_ask( $empty ) ), 'A stale size cannot override a new filter.' );
		$GLOBALS['runtime'] = static function ( $payload ) use ( $model_response, $image_tool ) {
			$user = json_decode( $payload['input']['messages'][1]['content'], true );
			return $model_response( array( 'action' => 'call', 'tool' => $image_tool, 'args' => array( 'reference' => $user['observation']['reference'], 'minimum' => array( 'literal' => '2MB', 'comparison' => 'above' ), 'preview_format' => 'webp' ) ), 'run_empty' );
		};
		$zero = $controller->smart_ask( $empty )->get_data();
		check( 'article_image_inventory' === $zero['answer_basis'] && str_contains( $zero['local_report']['sections'][2]['summary'], 'Observed matches: 0.' ) && ! isset( $zero['media_preview_review'] ), 'Valid zero matches retire the old offer.' );
		$empty->input['editor_selection'] = $zero['editor_selection'];
		$empty->input['details'] = array( '还是超过500KB', '预览' );
		$GLOBALS['read_abilities'][$image_tool] = $reader;
		$GLOBALS['runtime'] = $selector;
		$zero = $controller->smart_ask( $empty )->get_data();
		check( isset( $zero['editor_selection'] ) && ! isset( $zero['media_preview_review'] ) && count( $zero['local_report']['sections'] ) === 3, 'An empty selection cannot silently repopulate.' );
		$next = clone $editor;
		$next->input['question'] = '找出大图';
		$next->input['details'] = array( '画质如何', '第二张不要处理，其余的转 WebP' );
		$next->input['editor_selection'] = $ranked['editor_selection'];
		$subset_selector = static function ( $args ) use ( $image_tool, $model_response ) {
			return static function ( $payload ) use ( $args, $image_tool, $model_response ) {
				$user = json_decode( $payload['input']['messages'][1]['content'], true );
				check( ! isset( $user['editor_selection'] ) && ! str_contains( json_encode( $payload ), 'sha256:' ), 'Selection stays local.' );
				return $model_response( array( 'action' => 'call', 'tool' => $image_tool, 'args' => array( 'reference' => $user['observation']['reference'], 'preview_format' => 'webp' ) + $args ), 'run_subset' );
			};
		};
		$GLOBALS['runtime'] = $subset_selector( array( 'exclude_positions' => array( 2 ) ) );
		$subset = $controller->smart_ask( $next )->get_data();
		check( array( 44 ) === array_column( $subset['media_preview_review']['items'], 'attachment_id' ) && $subset['media_preview_review']['cloud_batch_scope'] !== $ranked['media_preview_review']['cloud_batch_scope'] && ! Npcink_Cloud_Media_Batch_Transport::$calls, 'Narrow by visible position; new offer, no execution.' );
		check( str_contains( $subset['local_report']['sections'][1]['summary'], '500,001' ), 'Keep size threshold outside rolling text.' );
		$again = clone $next;
		$again->input['editor_selection'] = $subset['editor_selection'];
		$GLOBALS['runtime'] = $subset_selector( array() );
		check( array( 44 ) === array_column( $controller->smart_ask( $again )->get_data()['media_preview_review']['items'], 'attachment_id' ), 'Never broaden the previous subset.' );
		$solo = clone $again;
		unset( $solo->input['details'] );
		$solo->input['question'] = str_repeat( '图', 2000 );
		check( array( 44 ) === array_column( $controller->smart_ask( $solo )->get_data()['media_preview_review']['items'], 'attachment_id' ), 'Evicting all text history preserves signed subset.' );
		$before = count( $GLOBALS['calls'] );
		$solo->input['editor_selection'] .= 'x';
		check( is_wp_error( $controller->smart_ask( $solo ) ) && $before === count( $GLOBALS['calls'] ), 'No history does not bypass signature checks.' );
		$solo->input = array( 'question' => 'Hello', 'details' => array( 'a', 'b', 'c' ) );
		check( is_wp_error( $controller->smart_ask( $solo ) ) && $before === count( $GLOBALS['calls'] ), 'Ordinary context limit unchanged.' );
		foreach ( array( 'conversation_id' => 'another-conversation', 'editor_selection' => $ranked['editor_selection'] . 'x' ) as $field => $bad ) {
			$probe = clone $next;
			$probe->input[ $field ] = $bad;
			$before = count( $GLOBALS['calls'] );
			check( is_wp_error( $controller->smart_ask( $probe ) ) && $before === count( $GLOBALS['calls'] ), 'Reject a foreign or tampered selection before the selector.' );
		}
		foreach ( array( array(), array( 0 ), array( 3 ), array( 2, 2 ), array( '1' ), array( 1, 2 ) ) as $bad ) {
			$GLOBALS['runtime'] = $subset_selector( array( 'exclude_positions' => $bad ) );
			check( is_wp_error( $controller->smart_ask( $next ) ), 'Invalid or empty subset rejected.' );
		}
		$GLOBALS['runtime'] = $subset_selector( array( 'positions' => array( 1 ) ) );
		$source = file_get_contents( $batch_files[44] );
		file_put_contents( $batch_files[44], $source . 'changed' );
		check( is_wp_error( $controller->smart_ask( $next ) ), 'Reject a changed preview source.' );
		file_put_contents( $batch_files[44], $source );
		$GLOBALS['runtime'] = $selector;
	}
	if ( 'truncated' === $case ) check( 8 === count( $parts ) && str_contains( $parts[7]['summary'], 'Only the first' ), 'Keep the incomplete notice in the visible report.' );
}
foreach ( array( 45, 46, 47 ) as $id ) unset( $batch_files[$id], $GLOBALS['posts'][$id] );
$rows = $original_rows;
$GLOBALS['read_abilities'][$image_tool] = $original_reader;
$unrelated = clone $editor;
$unrelated->input['question'] = '将时区改为 Europe/London';
$GLOBALS['runtime'] = static fn() => $model_response( array( 'action' => 'finish' ), 'run_unrelated' );
$stopped = $controller->smart_ask( $unrelated )->get_data();
check( 'clarification' === $stopped['answer_basis'] && 'run_unrelated' === $stopped['run_id'] && ! isset( $stopped['setting_review'] ) && ! isset( $stopped['media_preview_review'] ), 'A valid finish clarifies without settings or writes.' );
$thread = clone $editor;
$thread->input['question'] = '这篇文章有哪些大图片？';
$GLOBALS['runtime'] = static fn() => $model_response( array( 'action' => 'clarify', 'message' => '请说明多大的图片需要列出来' ), 'run_clarify' );
$reply = $controller->smart_ask( $thread )->get_data();
check( 'clarification' === $reply['answer_basis'] && '请说明多大的图片需要列出来' === $reply['answer'] && ! isset( $reply['local_report'] ), 'An ambiguous scope can be clarified without choosing a default.' );
$thread->input['details'] = array( '只列超过500KB的' );
$GLOBALS['runtime'] = static function ( $payload ) use ( $thread, $model_response, $image_tool ) {
	$user = json_decode( $payload['input']['messages'][1]['content'], true );
	check( $thread->input['details'][0] === $user['question'] && array( $thread->input['question'] ) === $user['history'] && ! array_diff( array_keys( $user ), array( 'question', 'source_hint', 'history', 'observation' ) ), 'Only bounded user turns and an opaque reference are shared.' );
	return $model_response( array( 'action' => 'call', 'tool' => $image_tool, 'args' => array( 'reference' => $user['observation']['reference'], 'minimum' => array( 'literal' => '500KB', 'comparison' => 'above' ) ) ), 'run_inventory' );
};
$list = $controller->smart_ask( $thread )->get_data();
check( 'article_image_inventory' === $list['answer_basis'] && ! isset( $list['media_preview_review'] ), 'Second turn filters without preparing conversion.' );
$thread->input['details'][] = '这两张转成WebP，保持尺寸，先预览';
$GLOBALS['runtime'] = $selector;
$offer = $controller->smart_ask( $thread )->get_data()['media_preview_review'] ?? null;
check( $offer && array( 42, 44 ) === array_column( $offer['items'], 'attachment_id' ) && ! Npcink_Cloud_Media_Batch_Transport::$calls, 'Third turn rechecks prior scope without dispatch.' );
$thread->input['details'][1] = '改成超过1MB的';
check( is_wp_error( $controller->smart_ask( $thread ) ), 'An older threshold cannot override a correction.' );
$thread->input['details'][1] = '取消大小限制，列出全部图片';
$before = count( $GLOBALS['ability_calls'] );
$GLOBALS['runtime'] = static function ( $payload ) use ( $image_tool, $model_response ) {
	$user = json_decode( $payload['input']['messages'][1]['content'], true );
	return $model_response( array( 'action' => 'call', 'tool' => $image_tool, 'args' => array( 'reference' => $user['observation']['reference'] ) ), 'run_omission' );
};
$missing = $controller->smart_ask( $thread )->get_data();
check( 'clarification' === $missing['answer_basis'] && count( $GLOBALS['ability_calls'] ) === $before && ! isset( $missing['media_preview_review'] ), 'Omitted prior filter must not broaden, dispatch or fail with 502.' );
$thread->input['previous_answer'] = 'private';
$GLOBALS['runtime'] = static function () { throw new Exception( 'No history answers in draft requests.' ); };
check( is_wp_error( $controller->smart_ask( $thread ) ), 'Draft refuses previous answer replay.' );
foreach ( array( array( 'action' => 'finish', 'execute' => true ), array( 'action' => 'clarify', 'message' => 'https://example.invalid?' ), array( 'action' => 'write' ) ) as $bad ) {
	$GLOBALS['runtime'] = static fn() => $model_response( $bad, 'run_bad' );
	check( is_wp_error( $controller->smart_ask( $editor ) ), 'Malformed decisions fail closed.' );
}
$GLOBALS['runtime'] = $selector;
$fixture_user = 12;
check( is_wp_error( $controller->smart_ask( $editor ) ), 'Editor context belongs to one operator.' );
$fixture_user = 11;
$draft->post_content .= 'changed';
check( is_wp_error( $controller->smart_ask( $editor ) ), 'Changed draft rejected before selection.' );
$stale = new WP_REST_Request();
$stale->input = array( 'operation' => $draft_review['operation'], 'conversation' => 'test-conversation', 'article_id' => 8, 'attachment_ids' => '42,44', 'cloud_batch_scope' => $draft_review['cloud_batch_scope'], 'fingerprints' => array_column( $draft_review['items'], 'fingerprint' ), 'manifest_digest' => $draft_review['manifest_digest'] );
check( is_wp_error( $controller->smart_ask_media_batch_preview( $stale ) ) && ! Npcink_Cloud_Media_Batch_Transport::$calls, 'Changed draft invalidates the manifest before recovery.' );
$GLOBALS['posts'][8] = new WP_Post( 8, '花园测试笔记', '' );

$rows = array();
check( ! isset( $controller->smart_ask( $ask )->get_data()['media_preview_review'] ) && ! Npcink_Cloud_Media_Batch_Transport::$calls, 'No partial review or automatic single-image fallback.' );
$scope = array( 'conversation' => 'test-conversation', 'operation' => $review['operation'], 'article_id' => 8, 'attachment_ids' => '42,44', 'cloud_batch_scope' => $review['cloud_batch_scope'] );
$post = new WP_REST_Request();
$post->input = $scope + array( 'fingerprints' => array_column( $review['items'], 'fingerprint' ), 'manifest_digest' => $review['manifest_digest'] );
$fixture_user = 12;
check( is_wp_error( $controller->smart_ask_media_batch_preview( $post ) ) && ! Npcink_Cloud_Media_Batch_Transport::$calls, 'Another operator cannot recover or send.' );
$fixture_user = 11;
$original = file_get_contents( $batch_files[44] );
file_put_contents( $batch_files[44], $original . 'changed' );
check( 'source_changed' === $controller->smart_ask_media_batch_preview( $post )->get_data()['status'] && array( 'read' ) === Npcink_Cloud_Media_Batch_Transport::$calls, 'Changed second file prevents both uploads.' );
file_put_contents( $batch_files[44], $original );
Npcink_Cloud_Media_Batch_Transport::$receipt = new WP_Error( 'cloud_media_batch_status_unavailable', '', array( 'status' => 502 ) );
check( is_wp_error( $controller->smart_ask_media_batch_preview( $post ) ) && array( 'read', 'read' ) === Npcink_Cloud_Media_Batch_Transport::$calls, 'A missing status after admission cannot trigger uploads.' );
Npcink_Cloud_Media_Batch_Transport::$receipt = null;
Npcink_Cloud_Media_Batch_Transport::$calls = array();
check( 'not_observed' === $controller->smart_ask_media_batch_preview( $post )->get_data()['status'], 'Submission response lost.' );
$get = new WP_REST_Request( 'GET' );
$get->query = $scope;
check( 'queued' === $controller->smart_ask_media_batch_preview( $get )->get_data()['status'] && array( 'read', 'upload', 'upload', 'submit', 'read' ) === Npcink_Cloud_Media_Batch_Transport::$calls, 'Reopen only reads after one submission.' );
foreach ( array( 'partial_success', 'complete' ) as $outcome ) {
	Npcink_Cloud_Media_Batch_Transport::$receipt = array( 'status' => 'succeeded', 'outcome' => $outcome, 'items' => array( array( 'position' => 1, 'status' => 'succeeded', 'artifact_available' => false ) ) );
	check( is_wp_error( Smart_Ask_Media_Batch_Preview::replacement_manifest( $scope ) ), 'Partial or expired output blocks replacement.' );
}
$GLOBALS['posts'][8] = $draft;
$editor->input['editor_media'] = Smart_Ask_Media_Batch_Preview::editor_context( $draft );
$all_rows = $original_rows;
foreach ( array( 45, 46, 47 ) as $id ) {
	$batch_files[$id] = "$batch_dir/$id.png";
	file_put_contents( $batch_files[$id], $png . str_repeat( chr( $id ), 500001 ) );
	$GLOBALS['posts'][$id] = new WP_Post( $id, 'Attachment', '', 'inherit', '', 'attachment' );
	$all_rows[] = array( 'attachment_id' => $id ) + $original_rows[0];
}
require_once dirname( __DIR__ ) . '/includes/Rest_Media_Derivative_Previews.php';
$bridge = ( new ReflectionClass( Npcink_Toolbox\Rest_Media_Derivative_Previews::class ) )->newInstanceWithoutConstructor();
$preview_property = $reflect->getProperty( 'media_derivative_previews' );
if ( PHP_VERSION_ID < 80100 ) {
	$preview_property->setAccessible( true );
}
$preview_property->setValue( $controller, $bridge );
define( 'NPCINK_TOOLBOX_SMART_ASK_MEDIA_REPLACEMENT_PILOT', true );
function npcink_cloud_addon_receive_media_derivative_artifact() { throw new Exception( 'No download during review.' ); }
function rest_do_request( $request ) {
	$GLOBALS['submitted_plans'][] = $request->input['plan'];
	return new class extends WP_REST_Response {
		public function __construct() {
			parent::__construct( array( 'proposal_count' => 1, 'proposals' => array( array( 'status' => 'pending', 'proposal_id' => 'review-1' ) ) ) );
		}
		public function get_status() { return 201; }
	};
}
$planner = 'npcink-abilities-toolkit/build-media-replacement-plan';
$GLOBALS['read_abilities'][$planner] = new WP_Ability( $planner, static function ( $args ) {
	$actions = array();
	foreach ( $args['items'] as $item ) {
		$actions[] = array( 'input' => $item + array( 'expected_content_reference_post_ids' => $GLOBALS['reference_posts'] ) );
	}
	return array( 'success' => true, 'data' => array( 'write_actions' => $actions ) );
} );
function preview_item( $id, $position ) {
	$path = get_attached_file( $id );
	$output = hash( 'sha256', 'output-' . $id );
	return array(
		'position' => $position, 'status' => 'succeeded', 'artifact_available' => true,
		'derivative_artifact' => array(
			'artifact_id' => 'art_' . substr( $output, 0, 32 ), 'sha256' => $output,
			'format' => 'webp', 'mime_type' => 'image/webp', 'width' => 1, 'height' => 1, 'filesize_bytes' => 100,
			'transform_facts' => array(
				'source_checksum' => 'sha256:' . hash_file( 'sha256', $path ), 'source_filesize_bytes' => filesize( $path ),
				'decodable' => true, 'output_checksum' => 'sha256:' . $output, 'output_format' => 'webp',
				'output_mime_type' => 'image/webp', 'output_width' => 1, 'output_height' => 1, 'output_filesize_bytes' => 100,
			),
		),
	);
}
foreach ( range( 1, 5 ) as $n ) {
	$rows = array_slice( $all_rows, 0, $n );
	$review = $controller->smart_ask( $editor )->get_data()['media_preview_review'];
	$ids = array_column( $rows, 'attachment_id' );
	check( $ids === array_column( $review['items'], 'attachment_id' ), 'Exact reviewed set.' );
	$scope['attachment_ids'] = implode( ',', $ids );
	$scope['cloud_batch_scope'] = $review['cloud_batch_scope'];
	$scope['operation'] = $review['operation'];
	$post->input = $scope + array( 'fingerprints' => array_column( $review['items'], 'fingerprint' ), 'manifest_digest' => $review['manifest_digest'] );
	$get->query = $scope;
	Npcink_Cloud_Media_Batch_Transport::$receipt = null;
	Npcink_Cloud_Media_Batch_Transport::$calls = array();
	$bad = clone $post;
	array_pop( $bad->input['fingerprints'] );
	check( is_wp_error( $controller->smart_ask_media_batch_preview( $bad ) ), 'Missing fingerprint rejected.' );
	if ( $n > 1 ) {
		$bad->input = $post->input;
		$bad->input['attachment_ids'] = implode( ',', array_reverse( $ids ) );
		check( is_wp_error( $controller->smart_ask_media_batch_preview( $bad ) ), 'Reordering rejected.' );
		$last = end( $ids );
		$attachment = $GLOBALS['posts'][$last];
		unset( $GLOBALS['posts'][$last] );
		check( is_wp_error( $controller->smart_ask_media_batch_preview( $post ) ), 'Last attachment permission lost.' );
		$GLOBALS['posts'][$last] = $attachment;
	}
	check( ! Npcink_Cloud_Media_Batch_Transport::$calls, 'Rejected before Cloud lookup.' );
	check( 'not_observed' === $controller->smart_ask_media_batch_preview( $post )->get_data()['status'], 'Lost response.' );
	check( $n === count( $controller->smart_ask_media_batch_preview( $get )->get_data()['items'] ), 'Exact read-only recovery.' );
	check( array_merge( array( 'read' ), array_fill( 0, $n, 'upload' ), array( 'submit', 'read' ) ) === Npcink_Cloud_Media_Batch_Transport::$calls, 'One submission.' );
	Npcink_Cloud_Media_Batch_Transport::$receipt['items'][] = array( 'position' => $n + 1, 'status' => 'queued' );
	check( is_wp_error( $controller->smart_ask_media_batch_preview( $get ) ), 'No prefix-only recovery.' );
	$complete = array( 'run_id' => 'run_' . str_repeat( 'a', 32 ), 'status' => 'succeeded', 'outcome' => 'complete', 'items' => array_map( 'preview_item', $ids, range( 1, $n ) ) );
	$replace = new WP_REST_Request();
	$replace->input = $scope;
	$GLOBALS['submitted_plans'] = array();
	$GLOBALS['reference_posts'] = array( 8, 19 );
	foreach ( array( 'short', 'extra', 'partial', 'expired', 'position', 'source', 'lost_reference' ) as $fault ) {
		$broken = $complete;
		switch ( $fault ) {
			case 'short': array_pop( $broken['items'] ); break;
			case 'extra': $broken['items'][] = preview_item( 42, $n + 1 ); break;
			case 'partial': $broken['outcome'] = 'partial_success'; break;
			case 'expired': $broken['items'][$n - 1]['artifact_available'] = false; break;
			case 'position': $broken['items'][$n - 1]['position'] = 99; break;
			case 'source': $broken['items'][$n - 1]['derivative_artifact']['transform_facts']['source_checksum'] = 'sha256:' . str_repeat( '0', 64 ); break;
			case 'lost_reference': $GLOBALS['reference_posts'] = array( 19 ); break;
		}
		Npcink_Cloud_Media_Batch_Transport::$receipt = $broken;
		check( is_wp_error( $controller->smart_ask_media_replacement_review( $replace ) ) && ! $GLOBALS['submitted_plans'], 'No partial proposal: ' . $fault );
	}
	$GLOBALS['reference_posts'] = array( 8, 19 );
	Npcink_Cloud_Media_Batch_Transport::$receipt = $complete;
	if ( 3 === $n ) {
		$narrow = clone $replace;
		$narrow->input['attachment_ids'] = $ids[0] . ',' . $ids[2];
		check( is_wp_error( $controller->smart_ask_media_replacement_review( $narrow ) ) && ! $GLOBALS['submitted_plans'], 'Removing the second image cannot reuse a full batch receipt.' );
	}
	$result = $controller->smart_ask_media_replacement_review( $replace );
	check( ! is_wp_error( $result ) && 'review-1' === $result->get_data()['proposal_id'] && ! $result->get_data()['direct_wordpress_write'], 'Only a pending review.' );
	check( 1 === count( $GLOBALS['submitted_plans'] ), 'One intact plan.' );
	$inputs = array_column( $GLOBALS['submitted_plans'][0]['write_actions'], 'input' );
	check( $ids === array_column( $inputs, 'attachment_id' ) && array_fill( 0, $n, array( 8, 19 ) ) === array_column( $inputs, 'expected_content_reference_post_ids' ), 'Ordered IDs and shared references survive intake.' );
}
echo "Smart Ask: 1-5 image dispatch and read-only recovery passed.\n";
foreach ( array( array(), array_merge( $review['items'], array( $review['items'][0] ) ), array( $review['items'][0], $review['items'][0] ) ) as $invalid ) {
	check( null === Smart_Ask_Media_Batch_Preview::bind_review( array( 'items' => $invalid ), 'test-conversation' ), 'Invalid batch size or repeated attachment.' );
}
Npcink_Cloud_Media_Batch_Transport::$receipt = null;
Npcink_Cloud_Media_Batch_Transport::$calls = array();
$last_path = $batch_files[47];
$bytes = file_get_contents( $last_path );
$handle = fopen( $last_path, 'ab' );
ftruncate( $handle, 16 * MB_IN_BYTES );
fclose( $handle );
clearstatcache();
check( 'source_budget_exceeded' === $controller->smart_ask_media_batch_preview( $post )->get_data()['status'] && array( 'read' ) === Npcink_Cloud_Media_Batch_Transport::$calls, 'Last file exhausts aggregate budget before uploads.' );
file_put_contents( $last_path, $bytes );
clearstatcache();
