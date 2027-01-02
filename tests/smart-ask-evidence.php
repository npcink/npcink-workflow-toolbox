<?php
/** Offline endpoint tests. Stub the optional Toolkit policy, not the Smart Ask dispatcher. */
namespace Npcink_Abilities_Toolkit\Packages\Read_Definitions {
	final class Smart_Ask_Projection {
		public function listed_posts( $rows ) { return isset( $GLOBALS['probe_post'] ) ? array( 17 ) : array(); }
		public static function visible( $id ) { return 17 === $id && $GLOBALS['probe_post']; }
		public static function meaning( $name, $args, $data ) { return array( 'kind' => $GLOBALS['fixture_kind'] ?? 'legacy', 'history' => 'not_observed', 'total' => 'exact_for_filter' ); }
		public static function with_public_text( $guard ) {
			if ( $guard( 'person@example.invalid' ) || $guard( 'See /wp-admin/ to continue.' ) || ! $guard( 'public text' ) ) throw new \RuntimeException( 'Missing outbound guard' );
			return new self();
		}
		public function effective_scope( $name, $args ) { return $args; }
		public function public_link( $ref ) { return array( 'title' => 'First', 'url' => 'https://fixture.invalid/?p=1' ); }
		public static function with_queries( $guard ) { return self::with_public_text( $guard ); }
		public function location( $ref ) { return array( 'number' => (int) substr( $ref, strlen( 'ephemeral_' ) ), 'title' => 'LOCAL_TITLE', 'url' => 'https://fixture.invalid/wp-admin/post.php?post=99&action=edit' ); }
		public static function policy( $name, $text = false, $queries = false ) {
			if ( 'core/get-site-info' === $name ) return array( 'description' => 'Site language', 'parameters' => array( 'properties' => array() ) );
			if ( $queries && 'npcink-abilities-toolkit/list-media' === $name ) return array( 'description' => 'Images', 'parameters' => array( 'properties' => array( 'mode' => array( 'type' => 'string' ) ) ) );
			if ( $text && 'npcink-abilities-toolkit/get-post' === $name ) return array( 'description' => 'Text', 'parameters' => array( 'properties' => array() ) );
			return in_array( $name, array( 'npcink-abilities-toolkit/count-posts', 'npcink-abilities-toolkit/list-posts', 'npcink-abilities-toolkit/list-media', 'npcink-abilities-toolkit/list-taxonomy-terms' ), true ) ? array( 'description' => 'Count', 'parameters' => array( 'required' => array( 'post_type' ), 'properties' => array( 'post_type' => array( 'type' => 'string', 'enum' => array( 'post', 'page' ) ) ) ) ) : null;
		}
		public function prepare( $name, $args, string &$issue = '', bool &$post_window = false, bool &$unavailable = false ) {
			$post_window = false;
			$unavailable = 'lost-visibility' === ( $args['post_type'] ?? '' );
			if ( $unavailable ) return null;
			if ( 'list' === ( $args['mode'] ?? '' ) ) return array( 'evidence_window' => true, 'evidence_query' => array( 'page' => $args['page'] ) );
			if ( 'npcink-abilities-toolkit/get-post' === $name ) return array( 'post_id' => array_search( $args['reference'] ?? '', array( 1 => 'opaque_1', 2 => 'post_876543219', 3 => 'post_876543218' ), true ) ?: 1, 'include_content' => true );
			if ( 'npcink-abilities-toolkit/list-posts' === $name && isset( $args['group_by'] ) ) {
				$post_window = 'all' !== $args['group_by'] || 'count' !== ( $args['metric'] ?? 'count' );
				unset( $args['group_by'], $args['metric'] );
				return $args + array( 'per_page' => $post_window ? 5 : 1 ) + ( ! empty( $GLOBALS['fixture_old_window_flag'] ) ? array( 'public_statistics_window' => true ) : array() );
			}
			if ( 'npcink-abilities-toolkit/list-taxonomy-terms' === $name && array( 'taxonomy' => 'post_tag' ) === $args ) return $args;
			if ( 'npcink-abilities-toolkit/list-posts' === $name && array( 'post_type' => 'post', 'term' => 'temporary_term', 'date_after' => '2022-03-01' ) === $args ) return $args;
			return in_array( $args, array( array( 'post_type' => 'post' ), array( 'post_type' => 'page' ) ), true ) ? $args + ( 'npcink-abilities-toolkit/list-posts' === $name ? array( 'per_page' => 5 ) : array() ) : null; }
		public function read_post_window( $input ) {
			\check( ! array_key_exists( 'public_statistics_window', $input ), 'The private reader receives only prepared filters' );
			if ( ! empty( $GLOBALS['fixture_window_error'] ) ) ++$GLOBALS['failed_window_calls'];
			if ( ! empty( $GLOBALS['fixture_window_error'] ) ) return new \WP_Error( 'fixture_window_error', 'DO_NOT_SEND' );
			$GLOBALS['fixture_post_windows'][] = $input;
			return array( 'total' => 4 );
		}
		public function project( $name, $args, $raw ) {
			if ( 'list' === ( $args['mode'] ?? '' ) ) return array( 'items' => array( array( 'reference' => 'ephemeral_' . $args['page'], 'number' => $args['page'] ) ) );
			if ( 'npcink-abilities-toolkit/get-post' === $name && isset( $GLOBALS['detail_fixture'] ) ) return $GLOBALS['detail_fixture'];
			if ( 'npcink-abilities-toolkit/get-post' === $name ) {
				$body = $GLOBALS['fixture_body'][ $args['reference'] ] ?? "source_1\n\nsource_2";
				$offset = $args['offset'] ?? 0;
				$fields = array_flip( explode( ',', $args['fields'] ?? 'body' ) );
				$data = array_intersect_key( array( 'manual_excerpt' => 'author_summary', 'link' => true ), $fields );
				return isset( $fields['body'] ) ? self::limit_body( $data + array( 'body' => substr( $body, $offset ), 'body_bytes' => strlen( $body ), 'body_offset' => $offset ), 120000 ) : $data;
			}
			if ( 'npcink-abilities-toolkit/list-taxonomy-terms' === $name ) {
				return array( 'items' => array( array( 'reference' => 'temporary_term', 'name' => $GLOBALS['fixture_term'] ) ) );
			}
			if ( 'npcink-abilities-toolkit/list-posts' === $name ) {
				if ( ! empty( $GLOBALS['fixture_rejected_projection'] ) && 'year' === ( $args['group_by'] ?? '' ) ) return array();
				if ( isset( $GLOBALS['fixture_pair'] ) ) return array( 'total' => 2, 'truncated' => false, 'items' => $GLOBALS['fixture_pair'] );
				return array( 'total' => 4, 'truncated' => true, 'items' => array( array( 'title' => 'First', 'reference' => 'opaque_1' ), array( 'title' => 'Second', 'reference' => 'post_876543219' ), array( 'title' => 'Unmentioned', 'reference' => 'post_876543218' ) ) );
			}
			return array_intersect_key( $raw, array( 'total' => true ) ); }
		public static function limit_body( array $data, int $budget ): array {
			$body = mb_strcut( $data['body'], 0, $budget, 'UTF-8' );
			if ( '' === $body && '' !== $data['body'] ) {
				unset( $data['body'], $data['body_offset'], $data['body_bytes'], $data['next_offset'] );
				$data['unavailable_fields'][] = 'body';
				$data['truncated'] = true;
				return $data;
			}
			$data['body'] = $body;
			$end = $data['body_offset'] + strlen( $body );
			$data['truncated'] = 0 !== $data['body_offset'] || $end < $data['body_bytes'];
			if ( $end < $data['body_bytes'] ) $data['next_offset'] = $end;
			else unset( $data['next_offset'] );
			return $data;
		}
	}
}
namespace {
	use Npcink_Toolbox\Smart_Ask_Evidence;
	function get_post_type( $id ) { return 'post'; }
	function wp_salt( $scheme ) { return 'fixture'; }
	function get_current_user_id() { return $GLOBALS['fixture_user'] ?? 10; }
	function get_current_blog_id() { return $GLOBALS['fixture_blog'] ?? 1; }
	function wp_get_abilities() { return $GLOBALS['registered']; }
	class EvidenceRead {
		public int $executions = 0;
		public bool $allow = true;
		public function __construct( public string $name ) {}
		public function get_name() { return $this->name; }
		public function get_meta() { return array( 'annotations' => array( 'readonly' => true ), 'npcink' => array( 'risk_level' => 'read' ) ); }
		public function get_input_schema() { return 'arguments'; }
		public function get_output_schema() { return 'result'; }
		public function check_permissions( $input ) { return $this->allow; }
		public function execute( $input ) { ++$this->executions; return array( 'total' => 0, 'extra' => 'DO_NOT_SEND' ); }
	}
	function evidence_reply( $calls, $text = '' ) {
		$turn = count( $GLOBALS['calls'] );
		$message = array( 'content' => $text );
		foreach ( $calls as $i => $args ) {
			$message['tool_calls'][] = array( 'type' => 'function', 'id' => "call_{$turn}_{$i}", 'function' => array( 'name' => 'count_posts', 'arguments' => json_encode( $args ) ) );
		}
		return array( 'data' => array( 'status' => 'completed', 'run_id' => 'run_' . $turn, 'result' => array( 'messages' => array( $message ) ) ) );
	}
	reset_case();
	check( ! Smart_Ask_Evidence::enabled(), 'Off by default' );
	define( 'NPCINK_TOOLBOX_SMART_ASK_EVIDENCE_PILOT', true );
	foreach ( array( 'production', 'staging', 'local', 'development' ) as $environment ) {
		$GLOBALS['environment_type'] = $environment;
		check( in_array( $environment, array( 'local', 'development' ), true ) === Smart_Ask_Evidence::enabled(), 'Explicit opt-in is limited to local and development' );
	}
	reset_case();
	$ability = new EvidenceRead( 'npcink-abilities-toolkit/count-posts' );
	$GLOBALS['registered'] = array( $ability, new EvidenceRead( 'third-party/read' ) );
	$pk_marker = 'pk-' . str_repeat( 'x', 48 );
	foreach ( array( array( 'question' => $pk_marker ), array( 'question' => 'Check again', 'details' => array( $pk_marker ) ) ) as $input ) {
		$request->input = $input;
		$error = $controller->smart_ask( $request );
		check( is_wp_error( $error ) && ! $GLOBALS['calls'] && ! str_contains( $error->get_error_message(), $pk_marker ), 'Bare credential in question or follow-up never reaches transport or diagnostics' );
	}
	$request->input = array( 'question' => 'password=secret123' );
	check( is_wp_error( $controller->smart_ask( $request ) ) && ! $GLOBALS['calls'], 'Credentials stay local' );
	$request->input = array( 'question' => 'PHP version', 'details' => array( 'Change topic: pages?' ) );
	$GLOBALS['admin'] = false;
	check( is_wp_error( $controller->smart_ask( $request ) ) && ! $GLOBALS['calls'], 'Admin gate before model' );
	$GLOBALS['admin'] = true;
	$args = array( 'post_type' => 'page' );
	$final_answer = 'There are no pages in this scope. ' . implode( ' ', array_fill( 0, 80, 'answer' ) );
	$GLOBALS['runtime'] = static function ( $payload ) use ( $args, $ability, $final_answer ) {
		check( 'no_store' === $payload['storage_mode'] && ! $payload['retry_max'] && ! $payload['policy']['allow_fallback'], 'Transport policy' );
		$messages = $payload['input']['messages'];
		check( ! str_contains( json_encode( $messages ), 'DO_NOT_SEND' ), 'Local raw fields not forwarded' );
		if ( 1 === count( $GLOBALS['calls'] ) ) {
			$user = json_decode( $messages[1]['content'], true );
			check( ! $ability->executions && 1 === count( $payload['input']['tools'] ) && 'Change topic: pages?' === $user['current'] && array( 'PHP version' ) === $user['previous'], 'AI first and scoped user context' );
			$reply = evidence_reply( array( $args, $args, array( 'sql' => 'DO_NOT_SEND' ) ) );
			$message = $reply['data']['result']['messages'][0];
			$message['reasoning_content'] = 'DO_NOT_SEND';
			$message['tool_calls'][0]['index'] = 0;
			$message['tool_calls'][0]['provider_metadata'] = array( 'value' => 'DO_NOT_SEND' );
			$message['tool_calls'][0]['function']['provider_metadata'] = 'DO_NOT_SEND';
			$reply['data']['result']['messages'][0] = $message;
			return $reply;
		}
		$accepted = $messages[2]['tool_calls'];
		check( 'tool' === $messages[3]['role'] && array( 'call_1_0', 'call_1_1', 'call_1_2' ) === array_column( $accepted, 'id' ) && array_column( $accepted, 'id' ) === array_column( array_slice( $messages, 3 ), 'tool_call_id' ), 'Provider metadata does not disrupt native tool correlation or ordering' );
		check( 3 === count( $accepted[0] ) && 'function' === $accepted[0]['type'] && 2 === count( $accepted[0]['function'] ) && 'count_posts' === $accepted[0]['function']['name'] && '' === $messages[2]['content'], 'Replay only the validated call envelope, not provider metadata or reasoning' );
		check( ! isset( json_decode( $messages[3]['content'], true )['scope'] ) && $args === json_decode( $accepted[0]['function']['arguments'], true ), 'Scope sent once on the linked call' );
		check( 'scope_unavailable' === json_decode( $messages[1]['content'], true )['prior_turn']['outcome'], 'Never assume previous selection when no signed state exists' );
		$reply = evidence_reply( array(), $final_answer );
		$reply['data']['result']['messages'][0]['reasoning_content'] = 'DO_NOT_SEND';
		return $reply;
	};
	$response = $controller->smart_ask( $request );
	$body = $response->get_data();
	check( 'no-store' === $response->headers['Cache-Control'] && 'evidence' === $body['answer_basis'] && ! $body['direct_wordpress_write'] && $final_answer === $body['answer'] && ! str_contains( json_encode( $body ), 'DO_NOT_SEND' ), 'REST posture, unchanged safe answer, and no provider metadata' );
	check( array( 'ok', 'duplicate', 'invalid_arguments' ) === array_column( $body['evidence'], 'status' ) && 1 === $ability->executions && 0 === $body['evidence'][0]['data']['total'], 'Deduplicated, bounded, and real zero' );
	reset_case();
	$GLOBALS['runtime'] = static function ( $payload ) use ( $args ) {
		if ( 1 === count( $GLOBALS['calls'] ) ) {
			return evidence_reply( array( array( 'private_key' => 'DO_NOT_SEND' ), $args + array( 'private_key' => 'DO_NOT_SEND' ), array( 'post_type' => array( 'DO_NOT_SEND' ) ) ) );
		}
		$wire = json_encode( $payload['input']['messages'] );
		check( ! str_contains( $wire, 'DO_NOT_SEND' ) && ! str_contains( $wire, 'private_key' ) && str_contains( $wire, 'Missing required keys: post_type' ) && str_contains( $wire, 'Unknown keys. Use only: post_type' ) && str_contains( $wire, 'allowed values of: post_type' ), 'Schema-only repair hints without rejected names or values' );
		return evidence_reply( array(), 'Not enough information.' );
	};
	$body = $controller->smart_ask( $request )->get_data();
	check( 'complete' === $body['evidence_stop'] && ! str_contains( json_encode( $body ), 'DO_NOT_SEND' ), 'No untrusted arguments in REST' );
	// Model content must not be retained when surfacing a fixed diagnostic with the final Cloud run ID.
	$question_before_diagnostics = $request->input;
	$registered_before_diagnostics = $GLOBALS['registered'];
	$split_links = array( 'DO_NOT_SEND h<em>ttps</em>://private.example.invalid', 'DO_NOT_SEND https%41://private.example.invalid' );
	$split_sensitive = array( 'DO_NOT_SEND pass<b>word</b>=syntheticsecret' );
	$answer_guard = new ReflectionMethod( Smart_Ask_Evidence::class, 'safe' );
	$answer_guard->setAccessible( true );
	foreach ( array_merge( $split_links, $split_sensitive ) as $fixture ) {
		check( $answer_guard->invoke( null, $fixture ) && ! $answer_guard->invoke( null, sanitize_textarea_field( $fixture ) ), 'The existing guard sees the sensitive sequence only after text sanitization joins it' );
	}
	foreach ( array(
		'non_text'    => array( array( 'DO_NOT_SEND' ) ),
		'length'      => array( str_repeat( '雨', 5334 ) ), // 16002 UTF-8 bytes, not characters.
		'link'        => array( 'DO_NOT_SEND https://private.example.invalid/', 'DO_NOT_SEND https&#58;//private.example.invalid/', 'DO_NOT_SEND password=syntheticsecret https://private.example.invalid', ...$split_links ),
		'sensitive'   => array( 'DO_NOT_SEND 密码 password=syntheticsecret', 'DO_NOT_SEND 127.0.0.1', 'DO_NOT_SEND ' . $pk_marker, ...$split_sensitive ),
		'empty'       => array( '  <b></b> %41 ', "\t\n" ),
		'payload'     => array( 'DO_NOT_SEND malformed runtime result', array( 'messages' => 'DO_NOT_SEND' ), array( 'messages' => array( 'DO_NOT_SEND' ) ) ),
	) as $suffix => $rejected_values ) {
		foreach ( $rejected_values as $value ) {
			foreach ( array( false, true ) as $with_evidence ) {
				reset_case();
				$GLOBALS['registered'] = array( new EvidenceRead( 'npcink-abilities-toolkit/count-posts' ) );
				$request->input = array( 'question' => 'How many posts?' );
				$GLOBALS['runtime'] = static function () use ( $value, $suffix, $with_evidence, $args ) {
					if ( $with_evidence && 1 === count( $GLOBALS['calls'] ) ) {
						return evidence_reply( array( $args ) );
					}
					$reply = evidence_reply( array(), 'A safe-looking fallback that must not replace an explicit invalid output.' );
					$reply['data']['result']['messages'][0]['reasoning_content'] = 'DO_NOT_SEND_PRIVATE_REASONING';
					$reply['data']['result']['output_text'] = $value;
					if ( 'payload' === $suffix ) {
						$reply['data']['result'] = $value;
					}
					return $reply;
				};
				$result = $controller->smart_ask( $request );
				$count  = $with_evidence ? 2 : 1;
				$data   = $with_evidence ? $result->get_data() : ( is_wp_error( $result ) ? $result->get_error_data() : array() );
				check( $count === count( $GLOBALS['calls'] ) && ( 'run_' . $count ) === ( $data['run_id'] ?? '' ) && 'invalid_answer' === ( $data['evidence_stop'] ?? '' ) && ( 'invalid_answer_' . $suffix ) === ( $data['diagnostic_code'] ?? '' ), 'Distinguish the final rejection branch and retain its run ID with and without observations: ' . $suffix );
				check( $with_evidence ? 0 === $data['evidence'][0]['data']['total'] : 'npcink_toolbox_ask_evidence_unavailable' === $result->get_error_code() && 503 === $data['status'], 'Keep already verified observations or the existing unavailable WP_Error status' );
				check( ! str_contains( json_encode( $data ), 'DO_NOT_SEND' ) && ! str_contains( json_encode( $data ), 'safe-looking fallback' ) && ! str_contains( json_encode( $data ), 'public_link' ) && ! str_contains( json_encode( $data ), 'local_links' ), 'No rejected text, reasoning, or links in either response shape' );
			}
		}
	}
	$chinese_answer = "**交接提醒**\n\n- 周日上午清箱。\n- 处理 17 本，报废 0 本。";
	$answer_at_limit = str_repeat( '雨', 5333 ) . '.';
	foreach ( array( 'Ready.' => 'Ready.', $chinese_answer => $chinese_answer, $answer_at_limit => $answer_at_limit, '<b>周日</b>，由当班志愿者清箱。' => '周日，由当班志愿者清箱。' ) as $safe_answer => $expected_text ) {
		reset_case();
		$GLOBALS['runtime'] = static function () use ( $safe_answer ) {
			$reply = evidence_reply( array(), $safe_answer );
			$reply['data']['result']['messages'][0]['reasoning_content'] = 'DO_NOT_SEND_PRIVATE_REASONING';
			return $reply;
		};
		$answer = $controller->smart_ask( $request )->get_data();
		check( 'complete' === $answer['evidence_stop'] && $expected_text === $answer['answer'] && ! isset( $answer['diagnostic_code'] ) && ! str_contains( json_encode( $answer ), 'DO_NOT_SEND' ), 'Safe text, Chinese layout and the byte boundary remain accepted without reasoning' );
	}
	// Restore the inputs for the existing continuation tests.
	reset_case();
	$request->input = $question_before_diagnostics;
	$GLOBALS['registered'] = $registered_before_diagnostics;
	foreach ( array( 1 => 4, 8 => 1 ) as $batch_size => $expected ) {
		reset_case();
		$GLOBALS['runtime'] = static fn() => evidence_reply( array_fill( 0, $batch_size, array( 'unknown' => 'DO_NOT_SEND' ) ) );
		$body = $controller->smart_ask( $request )->get_data();
		check( $expected === count( $GLOBALS['calls'] ) && 'invalid_arguments' === $body['evidence_stop'] && ! empty( $body['evidence_context'] ) && ! $GLOBALS['dispatch'] && ! str_contains( json_encode( $body ), 'DO_NOT_SEND' ), 'No ungrounded final call after exhausted invalid batch' );
	}
	reset_case();
	$incomplete = $body['evidence_context'];
	$original   = $request->input;
	$request->input['details'][] = 'Compare that period with its predecessor.';
	$request->input['evidence_context'] = $incomplete;
	$GLOBALS['runtime'] = static function ( $payload ) {
		$user = json_decode( $payload['input']['messages'][1]['content'], true );
		check( 'incomplete' === $user['prior_turn']['outcome'] && isset( $user['prior_turn']['asked_at'] ) && array() === $user['prior_selection'] && count( $user['previous'] ) === 2 && ! str_contains( json_encode( $user ), 'DO_NOT_SEND' ), 'Carry failed intent and clock, not rejected arguments or results' );
		return evidence_reply( array(), 'Which period?' );
	};
	$body = $controller->smart_ask( $request )->get_data();
	check( empty( $body['evidence_context'] ), 'No signed handoff beyond the three-input limit' );
	$request->input = $original;
	reset_case();
	$ability->allow = false;
	$GLOBALS['runtime'] = static fn() => evidence_reply( array( $args ) );
	$body = $controller->smart_ask( $request )->get_data();
	check( 5 === count( $GLOBALS['calls'] ) && ! isset( $GLOBALS['calls'][4][0]['input']['tools'] ) && 1 === $ability->executions && 'denied' === $body['evidence'][0]['status'] && 'budget' === $body['evidence_stop'], 'No execution after denial, hard model budget' );
	reset_case();
	$GLOBALS['runtime'] = static fn() => evidence_reply( array_fill( 0, 8, $args ) );
	$body = $controller->smart_ask( $request )->get_data();
	check( 2 === count( $GLOBALS['calls'] ) && 8 === count( $body['evidence'] ) && ! $GLOBALS['dispatch'], 'Read budget leads to final turn, no selector fallback' );
	reset_case();
	$ability->allow = true;
	$GLOBALS['runtime'] = static fn() => 1 === count( $GLOBALS['calls'] ) ? evidence_reply( array( $args ) ) : new WP_Error( 'transport', 'DO_NOT_SEND', array( 'run_id' => 'run_late' ) );
	$body = $controller->smart_ask( $request )->get_data();
	check( 'run_late' === $body['run_id'] && 'transport' === $body['evidence_stop'] && ! str_contains( json_encode( $body ), 'DO_NOT_SEND' ) && 2 === count( $GLOBALS['calls'] ), 'Partial evidence without retry or private errors' );
	reset_case();
	$GLOBALS['runtime'] = static function () use ( $args ) {
		$reply = evidence_reply( array( $args ) );
		$reply['data']['result']['messages'][0]['tool_calls'][0]['function']['name'] = 'delete_post';
		return $reply;
	};
	$before = $ability->executions;
	$rejected = $controller->smart_ask( $request );
	check( is_wp_error( $rejected ) && 'invalid_call' === $rejected->get_error_data()['diagnostic_code'] && $before === $ability->executions && ! $GLOBALS['dispatch'], 'Unknown tool never executes or falls through' );
	// Preserve only bounded late failure classification, never WP error messages or names.
	foreach ( array(
		array( new WP_Error( 'DO_NOT_SEND', 'DO_NOT_SEND', array( 'status' => 429 ) ), 'runtime_error_429_no_run', 'run_1' ),
		array( new WP_Error( 'DO_NOT_SEND', 'DO_NOT_SEND', array( 'status' => 503, 'run_id' => 'run_failure' ) ), 'runtime_error_503', 'run_failure' ),
		array( new WP_Error( 'DO_NOT_SEND', 'DO_NOT_SEND', array( 'status' => 888, 'run_id' => 'DO_NOT_SEND/' ) ), 'runtime_error_no_run', 'run_1' ),
		array( array( 'data' => array( 'status' => 'DO_NOT_SEND' ) ), 'runtime_invalid_response', 'run_1' ),
	) as [ $failure, $diagnostic, $last_known ] ) {
		reset_case();
		$GLOBALS['runtime'] = static fn() => 1 === count( $GLOBALS['calls'] ) ? evidence_reply( array( $args ) ) : $failure;
		$body = $controller->smart_ask( $request )->get_data();
		check( 'transport' === $body['evidence_stop'] && $diagnostic === $body['diagnostic_code'] && $last_known === $body['run_id'] && 2 === count( $GLOBALS['calls'] ) && ! str_contains( json_encode( $body ), 'DO_NOT_SEND' ), 'Late transport failure classified without leaking raw error or inventing a run' );
	}
	// Validate scope across all calls before executing even the first one.
	$post = array( 'post_type' => 'post' );
	$page = array( 'post_type' => 'page' );
	$anchored_posts = $post + array( 'scope_quote' => 'articles' );
	$anchored_pages = $page + array( 'scope_quote' => 'pages' );
	$invalid = 'invalid_arguments';
	// Simulate a correction after a comparison. This checks transport, not model comprehension.
	reset_case();
	$request->input = array( 'question' => '文章和页面各有多少？', 'details' => array( '改成只看文章，不含页面。' ) );
	$before = $ability->executions;
	$GLOBALS['runtime'] = static function ( $payload ) use ( $post ) {
		$messages = $payload['input']['messages'];
		$user = json_decode( $messages[1]['content'], true );
		check( array( '文章和页面各有多少？' ) === $user['previous'] && '改成只看文章，不含页面。' === $user['current'], 'Do not merge the correction into the old request' );
		return evidence_reply( 1 === count( $GLOBALS['calls'] ) ? array( $post ) : array(), 'Done.' );
	};
	$body = $controller->smart_ask( $request )->get_data();
	check( 2 === count( $GLOBALS['calls'] ) && $before + 1 === $ability->executions && $post === $body['evidence'][0]['scope'], 'Single remaining type needs neither a quote nor another round' );
	reset_case();
	$request->input = array( 'question' => '文章和页面各有多少？' );
	$before = $ability->executions;
	$GLOBALS['runtime'] = static function () use ( $post, $page ) {
		return evidence_reply( 1 === count( $GLOBALS['calls'] ) ? array( $post + array( 'scope_quote' => '文章' ), $page + array( 'scope_quote' => '页面' ) ) : array(), 'Done.' );
	};
	$body = $controller->smart_ask( $request )->get_data();
	check( 2 === count( $GLOBALS['calls'] ) && $before + 2 === $ability->executions && array( 'ok', 'ok' ) === array_column( $body['evidence'], 'status' ), 'Chinese labels support both requested reads in one batch' );
	foreach ( array(
		array( 'Count pages', array( array( $page + array( 'scope_quote' => '' ) ) ), array( 'ok' ) ),
		array( 'Count pages', array( array( $page + array( 'scope_quote' => 'DO_NOT_SEND' ) ) ), array( 'ok' ) ),
		array( 'Count pages', array( array( $page + array( 'scope_quote' => 'DO_NOT_SEND', 'unexpected' => 'DO_NOT_SEND' ) ) ), array( $invalid ) ),
		array( 'Compare articles and pages', array( array( $page + array( 'scope_quote' => 'DO_NOT_SEND' ) ), array( $anchored_posts ) ), array( 'ok', $invalid ) ),
		array( 'Compare articles and pages', array( array( $anchored_pages, $post + array( 'scope_quote' => 'DO_NOT_SEND' ) ) ), array( $invalid, $invalid ) ),
		array( 'Compare articles and pages', array( array( $anchored_pages, $anchored_posts, $post + array( 'scope_quote' => '' ) ) ), array( $invalid, $invalid, $invalid ) ),
		array( 'Count pages', array( array( $post, $page ), array( $page ) ), array( $invalid, $invalid, 'ok' ) ),
		array( 'Count pages', array( array( $page ), array( $post ) ), array( 'ok', $invalid ) ),
		array( 'Count pages', array( array( $anchored_posts, $anchored_pages ) ), array( $invalid, $invalid ) ),
		array( 'Count pages', array( array( $post + array( 'scope_quote' => 'Count pages' ), $anchored_pages ) ), array( $invalid, $invalid ) ),
		array( 'Count pages', array( array( $page + array( 'scope_quote' => array( 'DO_NOT_SEND' ) ) ) ), array( $invalid ) ),
		array( 'Count pages', array( array( array( 'post_type' => 'invalid' ) ), array( $page ) ), array( $invalid, 'ok' ) ),
		array( 'Compare articles and pages', array( array( $anchored_posts, $anchored_pages, $post ) ), array( 'ok', 'ok', 'duplicate' ) ),
		array( 'Compare articles and pages', array( array( $anchored_pages ), array( $anchored_posts ) ), array( 'ok', 'ok' ) ),
		array( 'Compare articles and pages', array( array( $page ), array( $anchored_posts, $anchored_pages ) ), array( 'ok', 'ok', 'duplicate' ) ),
	) as [ $question, $batches, $expected ] ) {
		reset_case();
		$before = $ability->executions;
		$request->input = array( 'question' => $question );
		$GLOBALS['runtime'] = static function ( $payload ) use ( $batches ) {
			check( isset( $payload['input']['tools'][0]['function']['parameters']['properties']['scope_quote'] ), 'Scope constraint discoverable from the tool' );
			foreach ( array_slice( $payload['input']['messages'], 2 ) as $msg ) {
				check( ! str_contains( json_encode( $msg['tool_calls'] ?? array() ), 'scope_quote' ) && ! str_contains( json_encode( $msg ), 'DO_NOT_SEND' ), 'Never echo raw scope anchors' );
			}
			return evidence_reply( $batches[ count( $GLOBALS['calls'] ) - 1 ] ?? array(), 'Done.' );
		};
		$body = $controller->smart_ask( $request )->get_data();
		check( $expected === array_column( $body['evidence'], 'status' ) && $before + count( array_keys( $expected, 'ok', true ) ) === $ability->executions, 'No execution outside the anchored batch or after ungrounded expansion' );
		check( ! str_contains( json_encode( array_column( $body['evidence'], 'scope' ) ), 'scope_quote' ) && ! str_contains( json_encode( $body ), 'DO_NOT_SEND' ), 'Anchors are not part of the observation' );
	}
	reset_case();
	$request->input = array( 'question' => 'Compare articles and pages' );
	$GLOBALS['runtime'] = static fn() => evidence_reply( array( 1 => array( $post, $page ), 2 => array( $anchored_posts ) )[ count( $GLOBALS['calls'] ) ] ?? array(), 'Both types verified.' );
	$body = $controller->smart_ask( $request )->get_data();
	check( 3 === count( $GLOBALS['calls'] ) && array( $invalid, $invalid, 'ok' ) === array_column( $body['evidence'], 'status' ) && ! empty( $body['evidence_incomplete'] ) && 'complete' !== $body['evidence_stop'] && 'Both types verified.' !== $body['answer'] && str_contains( $body['evidence_context'], 'incomplete' ), 'Early final after repairing one side cannot claim or sign a complete comparison' );
	// A malformed optional quote and a missing multi-type anchor need different remedies.
	$bad_quote = $post + array( 'scope_quote' => 'DO_NOT_SEND' );
	foreach ( array(
		array( array( $post + array( 'scope_quote' => str_repeat( 'x', 81 ) ) ), array( $post ), 'omit scope_quote', 1 ),
		array( array( $post, $page ), array( $anchored_posts, $anchored_pages ), 'non-overlapping', 2 ),
		array( array( $anchored_posts, $bad_quote, $anchored_pages ), array( $anchored_posts, $anchored_pages ), 'non-overlapping', 2 ),
	) as [ $rejected, $corrected, $hint, $reads ] ) {
		reset_case();
		$before = $ability->executions;
		$request->input = array( 'question' => 'Compare articles and pages' );
		$GLOBALS['runtime'] = static function ( $payload ) use ( $rejected, $corrected, $hint ) {
			$turn = count( $GLOBALS['calls'] );
			if ( 1 === $turn ) return evidence_reply( $rejected );
			$messages = $payload['input']['messages'];
			check( ! str_contains( json_encode( $messages ), 'DO_NOT_SEND' ) && str_contains( $messages[3]['content'], $hint ), 'Safe, actionable scope-specific correction' );
			return 2 === $turn ? evidence_reply( $corrected ) : evidence_reply( array(), 'Done.' );
		};
		$body = $controller->smart_ask( $request )->get_data();
		check( $before + $reads === $ability->executions && 'complete' === $body['evidence_stop'] && array_merge( array_fill( 0, count( $rejected ), $invalid ), array_fill( 0, $reads, 'ok' ) ) === array_column( $body['evidence'], 'status' ), 'Only corrected requests execute' );
	}
	reset_case();
	$before = $ability->executions;
	$GLOBALS['runtime'] = static fn() => evidence_reply( 1 === count( $GLOBALS['calls'] ) ? array( $bad_quote, $page ) : array( $page, array_reverse( $bad_quote, true ) ) );
	$body = $controller->smart_ask( $request )->get_data();
	check( 2 === count( $GLOBALS['calls'] ) && $before === $ability->executions && $invalid === $body['evidence_stop'] && 4 === count( $body['evidence'] ) && ! str_contains( json_encode( $body ), 'DO_NOT_SEND' ) && ! $GLOBALS['dispatch'], 'Reordered identical scope failures stop before another model or tool call' );
	reset_case();
	$GLOBALS['runtime'] = static fn() => evidence_reply( array( 1 => array( $post + array( 'scope_quote' => null ) ), 2 => array( $post, $page ), 3 => array( $anchored_pages, $anchored_posts ) )[ count( $GLOBALS['calls'] ) ] ?? array(), 'Done.' );
	$body = $controller->smart_ask( $request )->get_data();
	check( 4 === count( $GLOBALS['calls'] ) && $before + 2 === $ability->executions && 'complete' === $body['evidence_stop'], 'Do not stop a changed repair batch' );
	// The last no-tools turn must not be asked for a comparison with one side missing.
	foreach ( array( false, true ) as $resolved ) {
		reset_case();
		$before = $ability->executions;
		$request->input = array( 'question' => 'Compare articles and pages' );
		$GLOBALS['runtime'] = static function () use ( $post, $page, $anchored_posts, $anchored_pages, $resolved ) {
			$turn = count( $GLOBALS['calls'] );
			if ( $turn < 4 ) return evidence_reply( array( $post + array( 'scope_quote' => 'wrong_' . $turn ), $page ) );
			if ( 4 === $turn ) return evidence_reply( $resolved ? array( $anchored_posts, $anchored_pages ) : array( $post ) );
			return evidence_reply( array(), $resolved ? '0,0' : 'DO_NOT_SEND' );
		};
		$body = $controller->smart_ask( $request )->get_data();
		check( ( $resolved ? 5 : 4 ) === count( $GLOBALS['calls'] ) && $before + ( $resolved ? 2 : 1 ) === $ability->executions && 'budget' === $body['evidence_stop'] && ! str_contains( json_encode( $body ), 'DO_NOT_SEND' ) && ( $resolved === ( '0,0' === $body['answer'] ) ) && ( $resolved !== isset( $body['evidence_incomplete'] ) ), 'Only a covered comparison may reach forced final synthesis' );
	}
	reset_case();
	// A failed public list is not a verified zero. Two identical calls must execute only once.
	$failed_list = new class( 'npcink-abilities-toolkit/list-posts' ) extends EvidenceRead {
		public function execute( $input ) {
			++$this->executions;
			return new WP_Error( 'npcink_abilities_toolkit_post_query_failed', 'DO_NOT_SEND', array( 'status' => 503 ) );
		}
	};
	$GLOBALS['registered'] = array( $failed_list );
	$request->input = array( 'question' => 'List public pages.' );
	$GLOBALS['runtime'] = static function ( $payload ) use ( $page ) {
		if ( 1 === count( $GLOBALS['calls'] ) ) {
			$reply = evidence_reply( array( $page, $page ) );
			foreach ( $reply['data']['result']['messages'][0]['tool_calls'] as &$call ) $call['function']['name'] = 'list_posts';
			return $reply;
		}
		$messages = $payload['input']['messages'];
		$failed = json_decode( $messages[3]['content'], true );
		check( 'error' === $failed['status'] && ! isset( $failed['data'] ) && ! str_contains( json_encode( $messages ), 'DO_NOT_SEND' ), 'No failed list becomes evidence or exposes errors to the model' );
		return evidence_reply( array(), 'Cannot verify.' );
	};
	$failed_rows = $controller->smart_ask( $request )->get_data()['evidence'];
	check( array( 'error', 'unavailable' ) === array_column( $failed_rows, 'status' ) && 1 === $failed_list->executions && 2 === count( $GLOBALS['calls'] ) && ! $GLOBALS['dispatch'], 'Failed list is not retried or routed elsewhere' );
	reset_case();
	$lists = new EvidenceRead( 'npcink-abilities-toolkit/list-posts' );
	$GLOBALS['registered'] = array( $lists );
	$GLOBALS['fixture_moderate'] = true;
	$total = $page + array( 'group_by' => 'all' );
	$window = $page + array( 'group_by' => 'year' );
	$request->input = array( 'question' => 'Summarize pages.' );
	foreach ( array(
		array( array( $page, $total ), array( 'ok', 'duplicate' ), 1 ),
		array( array( $page, $window ), array( 'ok', 'ok' ), 2 ),
		array( array( $window, $total ), array( 'ok', 'duplicate' ), 1 ),
		array( array( $total, $window ), array( 'ok', 'ok' ), 2 ),
		array( array( $window, $total + array( 'search' => 'Other' ) ), array( 'ok', 'ok' ), 2 ),
		array( array( $window + array( 'date_after' => '2023-01-01' ), $total ), array( 'ok', 'ok' ), 2 ),
		array( array( $window + array( 'metric' => 'avg_comments,max_comments' ), $window + array( 'metric' => 'max_comments, avg_comments' ), $window + array( 'metric' => 'min_comments' ) ), array( 'ok', 'duplicate', 'ok' ), 1 ),
	) as [ $queries, $statuses, $expected_reads ] ) {
		reset_case();
		$before = $lists->executions;
		$GLOBALS['fixture_post_windows'] = array();
		$GLOBALS['runtime'] = static function () use ( $queries ) {
			if ( 1 !== count( $GLOBALS['calls'] ) ) return evidence_reply( array(), 'Done.' );
			$reply = evidence_reply( $queries );
			foreach ( $reply['data']['result']['messages'][0]['tool_calls'] as &$entry ) $entry['function']['name'] = 'list_posts';
			return $reply;
		};
		$rows = $controller->smart_ask( $request )->get_data()['evidence'];
		check( $statuses === array_column( $rows, 'status' ) && $expected_reads === $lists->executions - $before + count( $GLOBALS['fixture_post_windows'] ), 'The local sample has a distinct raw cache key; only exact prior populations and equivalent metric sets can satisfy a read' );
		if ( 'duplicate' === $statuses[1] ) check( 1 === $rows[1]['see_read'] && ! isset( $rows[1]['data'] ), 'Duplicate links to first checked read without repeating evidence' );
	}
	unset( $GLOBALS['fixture_moderate'] );
	// Toolkit verifies contradictions itself; exercise the consumer contract with an empty projection.
	reset_case();
	$before = $lists->executions;
	$GLOBALS['fixture_rejected_projection'] = true;
	$GLOBALS['runtime'] = static function ( $payload ) use ( $window, $total ) {
		if ( 1 !== count( $GLOBALS['calls'] ) ) {
			$tools = array_values( array_filter( $payload['input']['messages'], static fn( $m ) => 'tool' === $m['role'] ) );
			$rejected = json_decode( $tools[0]['content'], true );
			check( 'unavailable' === $rejected['status'] && ! isset( $rejected['data'] ) && ! isset( $rejected['meaning'] ), 'Never send a rejected projection as a numeric observation' );
			return evidence_reply( array(), 'Done.' );
		}
		$reply = evidence_reply( array( $window, $total ) );
		foreach ( $reply['data']['result']['messages'][0]['tool_calls'] as &$entry ) $entry['function']['name'] = 'list_posts';
		return $reply;
	};
	$rows = $controller->smart_ask( $request )->get_data()['evidence'];
	check( array( 'unavailable', 'ok' ) === array_column( $rows, 'status' ) && 1 === $lists->executions - $before, 'A rejected sample cannot satisfy a later exact total for the same population' );
	unset( $GLOBALS['fixture_rejected_projection'] );
	foreach ( array( 'fixture_old_window_flag' => 'unavailable', 'fixture_window_error' => 'error' ) as $fixture => $status ) {
		reset_case();
		$before = $lists->executions;
		$GLOBALS['failed_window_calls'] = 0;
		$GLOBALS[ $fixture ] = true;
		$GLOBALS['runtime'] = static function () use ( $window ) {
			if ( 1 !== count( $GLOBALS['calls'] ) ) return evidence_reply( array(), 'Done.' );
			$reply = evidence_reply( array( $window, $window ) );
			foreach ( $reply['data']['result']['messages'][0]['tool_calls'] as &$entry ) $entry['function']['name'] = 'list_posts';
			return $reply;
		};
		$rows = $controller->smart_ask( $request )->get_data()['evidence'];
		check( $status === $rows[0]['status'] && $before === $lists->executions && ! str_contains( json_encode( $rows ), 'DO_NOT_SEND' ), 'Never fall back to shared reads after an incompatible or failed private window' );
		check( 'unavailable' === $rows[1]['status'] && ! isset( $rows[1]['see_read'] ) && ( 'error' !== $status || 1 === $GLOBALS['failed_window_calls'] ), 'An unsuccessful read is neither repeated nor cited as evidence' );
		unset( $GLOBALS[ $fixture ] );
	}

	reset_case();
	$request->input = array( 'question' => 'Which pages?' );
	$GLOBALS['runtime'] = static function () use ( $args ) {
		if ( 1 !== count( $GLOBALS['calls'] ) ) return evidence_reply( array(), 'Second, First' );
		$reply = evidence_reply( array( $args ) );
		$reply['data']['result']['messages'][0]['tool_calls'][0]['function']['name'] = 'list_posts';
		return $reply;
	};
	$body = $controller->smart_ask( $request )->get_data();
	$context = $body['evidence_context'];
	$row = $body['evidence'][0];
	check( 'partial' === $row['coverage'] && 'exact_for_filter' === $row['meaning']['total'] && 'not_observed' === $row['meaning']['history'], 'Page, total and history have distinct meanings' );
	check( str_contains( $context, 'scope_unavailable' ) && ! preg_match( '/Second|First|Unmentioned/', $context ), 'Result names never enter the signed handoff' );
	$named_context = $context;
	foreach ( array( '对象opaque_1。' => 'invalid_answer', 'opaque_12' => 'complete' ) as $text => $stop ) {
		reset_case();
		$GLOBALS['runtime'] = static function () use ( $args, $text ) {
			if ( 1 !== count( $GLOBALS['calls'] ) ) return evidence_reply( array(), $text );
			$reply = evidence_reply( array( $args ) );
			$reply['data']['result']['messages'][0]['tool_calls'][0]['function']['name'] = 'list_posts';
			return $reply;
		};
		$body = $controller->smart_ask( $request )->get_data();
		check( $stop === $body['evidence_stop'] && ( 'complete' === $stop ) === ( $body['answer'] === $text ), 'Reject issued handles, not longer unrelated names' );
		check( 'invalid_answer' === $stop ? ( 'run_2' === $body['run_id'] && 'invalid_answer_reference' === $body['diagnostic_code'] ) : ! isset( $body['diagnostic_code'] ), 'Reference rejection is diagnosable without echoing the rejected answer' );
	}
	$context = $body['evidence_context']; // Completed answer without a result name.
	$before = $lists->executions;
	foreach ( array( 'valid', 'altered', 'different_question', 'different_user', 'different_blog', 'expired', 'named', 'revoked', 'private', 'term', 'search', 'body_contains' ) as $scenario ) {
		reset_case();
		$GLOBALS['fixture_blog'] = 'different_blog' === $scenario ? 2 : 1;
		$GLOBALS['fixture_user'] = 'different_user' === $scenario ? 11 : 10;
		$request->input = array( 'question' => 'different_question' === $scenario ? 'What language?' : 'Which pages?', 'details' => array( 'The second one?' ), 'evidence_context' => 'altered' === $scenario ? $context . 'x' : $context );
		$lists->allow = 'revoked' !== $scenario;
		if ( 'private' === $scenario ) $GLOBALS['probe_post'] = false;
		if ( 'named' === $scenario ) $request->input['evidence_context'] = $named_context;
		if ( in_array( $scenario, array( 'expired', 'revoked', 'private', 'term', 'search', 'body_contains' ), true ) ) {
			$state = json_decode( substr( $context, 64 ), true );
			if ( 'expired' === $scenario ) $state['expires'] = time() - 1;
			if ( in_array( $scenario, array( 'revoked', 'private' ), true ) ) $state['selection'][0]['mentioned_in_order'] = array( 'Second', 'First' );
			if ( 'term' === $scenario ) $state['selection'][0]['term_filter'] = array( 'taxonomy' => 'post_tag', 'name' => 'Night sky' );
			if ( in_array( $scenario, array( 'search', 'body_contains' ), true ) ) $state['selection'][0]['filters'][ $scenario ] = 'Second';
			$payload = json_encode( $state );
			$sign = new ReflectionMethod( Smart_Ask_Evidence::class, 'signature' );
			$sign->setAccessible( true );
			$request->input['evidence_context'] = $sign->invoke( null, array( 'Which pages?' ), $payload ) . $payload;
		}
		$GLOBALS['runtime'] = static function ( $payload ) use ( $scenario ) {
			$user = json_decode( $payload['input']['messages'][1]['content'], true );
			check( ( 'valid' === $scenario ? 'answered' : 'scope_unavailable' ) === $user['prior_turn']['outcome'], 'Prior outcome requires current signature: ' . $scenario );
			check( 'valid' === $scenario ? array( 'post_type' => 'page' ) === $user['prior_selection'][0]['filters'] : array() === $user['prior_selection'], 'Only reusable structured scope survives: ' . $scenario );
			check( ! preg_match( '/Second|First|Night sky/', $payload['input']['messages'][1]['content'] ), 'No prior result labels on the wire: ' . $scenario );
			return evidence_reply( array(), 'Clarify' );
		};
		check( ! is_wp_error( $controller->smart_ask( $request ) ), 'Invalid hint ignored without granting authority' );
		check( 1 === count( $GLOBALS['calls'] ) && $before === $lists->executions, 'No automatic requery: ' . $scenario );
		unset( $GLOBALS['probe_post'] );
	}
	reset_case();
	$GLOBALS['registered'] = array( new EvidenceRead( 'npcink-abilities-toolkit/list-taxonomy-terms' ), new EvidenceRead( 'npcink-abilities-toolkit/list-posts' ) );
	foreach ( array( 'Night sky', '[redacted]' ) as $term ) {
		reset_case();
		$GLOBALS['fixture_term'] = $term;
		$request->input = array( 'question' => 'Which items in that tag?' );
		$GLOBALS['runtime'] = static function () {
			$turn = count( $GLOBALS['calls'] );
			if ( $turn > 2 ) return evidence_reply( array(), 'No results mentioned.' );
			$args = 1 === $turn ? array( 'taxonomy' => 'post_tag' ) : array( 'post_type' => 'post', 'term' => 'temporary_term', 'date_after' => '2022-03-01' );
			$reply = evidence_reply( array( $args ) );
			$reply['data']['result']['messages'][0]['tool_calls'][0]['function']['name'] = 1 === $turn ? 'list_taxonomy_terms' : 'list_posts';
			return $reply;
		};
		$handoff = $controller->smart_ask( $request )->get_data()['evidence_context'];
		$state = json_decode( substr( $handoff, 64 ), true );
		check( 'scope_unavailable' === $state['outcome'] && array() === $state['selection'] && ! preg_match( '/Night sky|temporary_term|total/', $handoff ), 'Never widen a term-filtered query or sign its labels' );
	}
	reset_case();
	define( 'NPCINK_TOOLBOX_SMART_ASK_DISCOVERY_PILOT', true );
	$media = new EvidenceRead( 'npcink-abilities-toolkit/list-media' );
	$GLOBALS['registered'] = array( $ability, $media );
	$request->input = array( 'question' => 'Media?' );
	$GLOBALS['runtime'] = static function ( $payload ) {
		$names = array_column( array_column( $payload['input']['tools'], 'function' ), 'name' );
		if ( 1 === count( $GLOBALS['calls'] ) ) {
			check( array( 'count_posts', 'discover_tools' ) === $names, 'Only advertised tools can run' );
			$hint = $payload['input']['tools'][1]['function']['description'];
			check( str_contains( $hint, 'list media' ) && ! preg_match( '/site:|comments|SEO/i', $hint ), 'Media-only discovery must not advertise absent tools' );
			$reply = evidence_reply( array( array( 'domain' => 'content' ) ) );
			$reply['data']['result']['messages'][0]['tool_calls'][0]['function']['name'] = 'discover_tools';
			return $reply;
		}
		check( array( 'count_posts', 'list_media' ) === $names, 'Only available audited reads added next turn' );
		return evidence_reply( array(), 'No observation yet' );
	};
	$body = $controller->smart_ask( $request )->get_data();
	check( 'discovered' === $body['evidence'][0]['status'] && ! $media->executions, 'Schema discovery does not claim a site observation' );

	reset_case();
	$site = new EvidenceRead( 'core/get-site-info' );
	$GLOBALS['registered'] = array( $site, $media );
	$request->input = array( 'question' => '网站用什么语言，媒体库里有什么？' );
	$GLOBALS['runtime'] = static function ( $payload ) {
		$turn = count( $GLOBALS['calls'] );
		$tools = array_column( array_column( $payload['input']['tools'], 'function' ), null, 'name' );
		if ( 3 === $turn ) {
			check( ! isset( $tools['discover_tools'] ) && isset( $tools['core_get_site_info'], $tools['list_media'] ), 'Both groups expanded; no discovery left' );
			return evidence_reply( array(), 'No observation yet' );
		}
		$discovery = $tools['discover_tools'];
		check( ( 1 === $turn ? 'content or site' : 'content' ) === $discovery['parameters']['properties']['domain']['description'], 'Offer only remaining domains' );
		check( str_contains( $discovery['description'], 'list media' ) && ( 1 === $turn ) === str_contains( $discovery['description'], 'Site language' ), 'Keep discovery hints in sync with available schemas' );
		$reply = evidence_reply( array( array( 'domain' => 1 === $turn ? 'site' : 'content' ) ) );
		$reply['data']['result']['messages'][0]['tool_calls'][0]['function']['name'] = 'discover_tools';
		return $reply;
	};
	$body = $controller->smart_ask( $request )->get_data();
	check( array( 'discovered', 'discovered' ) === array_column( $body['evidence'], 'status' ) && ! $site->executions && ! $media->executions, 'Discovery alone never reads site data' );

	reset_case();
	define( 'NPCINK_TOOLBOX_SMART_ASK_PUBLIC_TEXT_PILOT', true );
	$detail = new EvidenceRead( 'npcink-abilities-toolkit/get-post' );
	$GLOBALS['registered'] = array( $detail, new EvidenceRead( 'npcink-abilities-toolkit/list-posts' ) );
	$request->input = array( 'question' => 'Read this article and give its link.' );
	$GLOBALS['runtime'] = static function ( $payload ) {
		$wire = json_encode( $payload['input']['messages'] );
		check( ! str_contains( $wire, 'fixture.invalid' ) && ! str_contains( $wire, 'DO_NOT_SEND' ), 'No permalink or raw row enters provider context' );
		$turn = count( $GLOBALS['calls'] );
		if ( 3 === $turn ) {
			check( str_contains( $wire, 'source_1' ) && str_contains( $wire, 'source_2' ) && str_contains( $wire, 'author_summary' ), 'One whole structured body reaches provider with explicitly requested excerpt' );
			return evidence_reply( array(), 'First' );
		}
		$read = array( 'reference' => 'opaque_1', 'fields' => 'body,manual_excerpt,link' );
		$reply = evidence_reply( 1 === $turn ? array( array( 'post_type' => 'post' ) ) : array( $read, $read ) );
		foreach ( $reply['data']['result']['messages'][0]['tool_calls'] as &$call ) $call['function']['name'] = 1 === $turn ? 'list_posts' : 'get_post';
		return $reply;
	};
	$body = $controller->smart_ask( $request )->get_data();
	check( 'complete' === $body['evidence_stop'] && array( 'ok', 'ok', 'duplicate' ) === array_column( $body['evidence'], 'status' ) && 1 === $detail->executions, 'Whole requested article, no second read of the same text' );
	check( ! str_contains( json_encode( $body ), 'source_' ) && ! str_contains( json_encode( $body ), 'author_summary' ) && isset( $body['evidence'][1]['public_link'] ), 'REST observations and follow-up state do not carry the source fields' );
	$public_text_run = $GLOBALS['runtime'];
	foreach ( array(
		array( '可打开 `/wp-admin/` 查看面板。', '可打开 `/wp-admin/` 查看面板。', '' ),
		array( "周日由当班志愿者清箱。\n\n原文链接：[原文](https://example.org/?p=7)", '周日由当班志愿者清箱。', '' ),
		array( "周日由当班志愿者清箱。\n- 来源：https://example.org/notes/spring", '周日由当班志愿者清箱。', '' ),
		array( '周日清箱，再对照[交接说明](https://example.org/notes/spring)。', '周日清箱，再对照交接说明。', '' ),
		array( "周日清箱。\n[原文](opaque_1)", '周日清箱。', '' ),
		array( '请查看[原文](https://example.org/spring)。', '', 'empty' ),
		array( '请点击[交接说明](https://example.org/spring)。', '', 'empty' ),
		array( "0\n[原文](https://example.org/article)", '0', '' ),
		array( "**对**\n[原文](https://example.org/article)", '**对**', '' ),
		array( '周日清箱 [来源](https://private.example.invalid/)', '周日清箱 来源', '' ),
		array( "原文链接：[交接原文](https://example.org/spring)", '', 'empty' ),
		array( '打开 /wp-admin/?tab=settings 后查看。', '', 'sensitive' ),
		array( '打开 /wp-admin/plugins.php 后查看。', '', 'sensitive' ),
		array( '周日清箱。[原文](https://example.org/spring?token=syntheticsecret)', '', 'link' ),
		array( '周日清箱。[[原文](https://example.org/spring)]', '', 'link' ),
		array( '周日清箱。[secret=syntheticsecret](https://example.org/spring)', '', 'sensitive' ),
		array( '周日清箱。[原文](post_123456781)', '', 'reference' ),
		array( '对象 post_123456781 周日清箱。', '', 'reference' ),
		array( '对象 opaque_1 周日清箱。', '', 'reference' ),
		array( "周日清箱。\n\n原文：#876543219（链接附在下方）", '周日清箱。', '' ),
		array( "周日清箱。\n来源：post_876543219", '周日清箱。', '' ),
		array( '周日清箱 #10，记录号 #876543210，处理 876543219 本。#876543219', '周日清箱 #10，记录号 #876543210，处理 876543219 本。', '' ),
		array( '周日清箱。&#35;876543219', '周日清箱。', '' ),
		array( "周日清箱。\n[原文](https://example.invalid/article)", '周日清箱。', '' ),
		array( 'WordPress.org、WordPress.com、cloud.text-runtime 和数组 [0][1] 都是示例。', 'WordPress.org、WordPress.com、cloud.text-runtime 和数组 [0][1] 都是示例。', '' ),
		array( "周日清箱。\n来源：[交接记录注明当班负责](https://example.invalid/article)", "周日清箱。\n交接记录注明当班负责", '' ),
		array( "周日清箱。\n```\n原文：https://example.invalid/article\n```", '', 'link' ),
		array( "周日清箱。\n" . str_repeat( "来源：https://example.invalid/article\n", 9 ), '周日清箱。', '' ),
		array( '原文链接：', '', 'empty' ),
		array( '请把 /wp-admin/ 作为 bearer /wp-admin/。', '', 'sensitive' ),
	) as [ $model_answer, $expected, $kind ] ) {
		reset_case();
		$GLOBALS['registered'] = array( $detail, new EvidenceRead( 'npcink-abilities-toolkit/list-posts' ) );
		$GLOBALS['runtime'] = static function ( $payload ) use ( $public_text_run, $model_answer ) {
			if ( count( $GLOBALS['calls'] ) < 3 ) return $public_text_run( $payload );
			$wire = json_encode( $payload['input']['messages'] );
			check( str_contains( $wire, 'opaque_1' ) && ! str_contains( $wire, 'fixture.invalid' ) && ! str_contains( $wire, 'example.org' ), 'Keep tool pairing on wire without output links' );
			return evidence_reply( array(), $model_answer );
		};
		$result = $controller->smart_ask( $request )->get_data();
		check( '' === $kind ? 'complete' === $result['evidence_stop'] && $expected === $result['answer'] && 'https://fixture.invalid/?p=1' === $result['evidence'][1]['public_link']['url'] : 'invalid_answer' === $result['evidence_stop'] && true === $result['evidence_incomplete'] && 'run_3' === $result['run_id'] && ( 'invalid_answer_' . $kind ) === $result['diagnostic_code'] && ! isset( $result['evidence'][1]['public_link'] ), 'Answer and sources are handled independently: ' . $model_answer );
		$encoded = json_encode( $result );
		check( ! str_contains( $encoded, 'example.org' ) && ! str_contains( $encoded, 'example.invalid' ) && ! str_contains( $encoded, 'syntheticsecret' ) && ! str_contains( $encoded, 'opaque_1' ) && ! str_contains( $encoded, 'post_123456781' ) && ! str_contains( $encoded, 'post_876543219' ) && ! str_contains( $encoded, '#876543219' ), 'Neither delivery nor failed observations expose raw URLs, credentials or temporary references' );
	}

	reset_case();
	$GLOBALS['registered'] = array( $detail, new EvidenceRead( 'npcink-abilities-toolkit/list-posts' ) );
	$GLOBALS['runtime'] = static function ( $payload ) use ( $public_text_run ) {
		if ( count( $GLOBALS['calls'] ) < 3 ) return $public_text_run( $payload );
		$reply = evidence_reply( array(), 'DO_NOT_SEND_INCOMPLETE' );
		$reply['data']['result']['finish_reason'] = 'length';
		return $reply;
	};
	$out = $controller->smart_ask( $request )->get_data();
	check( 3 === count( $GLOBALS['calls'] ) && 'length' === $out['evidence_stop'] && true === $out['evidence_incomplete'] && 'run_3' === $out['run_id'] && ! isset( $out['evidence'][1]['public_link'] ) && ! str_contains( json_encode( $out ), 'DO_NOT_SEND_INCOMPLETE' ), 'Truncation is explicit, with no continuation, raw half-answer, or source link' );

	foreach ( array( '[来源](https://private.example.invalid/?p=1)' => 'empty', '请查 opaque_1。' => 'reference', '周日上午由当班志愿者清箱。' => '' ) as $final_text => $diagnostic ) {
		reset_case();
		$GLOBALS['registered'] = array( $detail, new EvidenceRead( 'npcink-abilities-toolkit/list-posts' ) );
		$GLOBALS['runtime'] = static function ( $payload ) use ( $public_text_run, $final_text ) {
			if ( count( $GLOBALS['calls'] ) < 3 ) {
				return $public_text_run( $payload );
			}
			check( ! str_contains( json_encode( $payload ), 'fixture.invalid' ), 'The locally verified permalink never enters the model messages' );
			return evidence_reply( array(), $final_text );
		};
		$out = $controller->smart_ask( $request )->get_data();
		if ( '' === $diagnostic ) {
			check( 'complete' === $out['evidence_stop'] && $final_text === $out['answer'] && 'https://fixture.invalid/?p=1' === $out['evidence'][1]['public_link']['url'] && ! isset( $out['diagnostic_code'] ), 'Safe answer plus the independently resolved local permalink' );
		} else {
			check( 'invalid_answer' === $out['evidence_stop'] && ( 'invalid_answer_' . $diagnostic ) === $out['diagnostic_code'] && 'run_3' === $out['run_id'] && 'ok' === $out['evidence'][1]['status'] && ! str_contains( json_encode( $out ), 'public_link' ) && ! str_contains( json_encode( $out ), 'local_links' ) && $final_text !== $out['answer'], 'Rejected answers keep observations but never attach a verified or model-supplied link' );
		}
	}
	reset_case();
	$GLOBALS['registered'] = array( $detail, new EvidenceRead( 'npcink-abilities-toolkit/list-posts' ) );
	$GLOBALS['runtime'] = static fn( $payload ) => 3 === count( $GLOBALS['calls'] ) ? new WP_Error( 'transport', 'DO_NOT_SEND' ) : $public_text_run( $payload );
	$partial = $controller->smart_ask( $request )->get_data();
	check( 'transport' === $partial['evidence_stop'] && 'ok' === $partial['evidence'][1]['status'] && ! str_contains( json_encode( $partial ), 'public_link' ), 'Transport fallback retains observations without presenting source links as an answer' );
	reset_case();
	$GLOBALS['registered'] = array( $detail, new EvidenceRead( 'npcink-abilities-toolkit/list-posts' ) );
	$GLOBALS['runtime'] = static function ( $payload ) use ( $public_text_run ) {
		$turn = count( $GLOBALS['calls'] );
		if ( $turn < 3 ) return $public_text_run( $payload );
		if ( 5 === $turn ) return evidence_reply( array(), 'First' );
		$reply = evidence_reply( array( array( 'reference' => 'opaque_1', 'fields' => 'link' ) ) );
		$reply['data']['result']['messages'][0]['tool_calls'][0]['function']['name'] = 'get_post';
		return $reply;
	};
	$body = $controller->smart_ask( $request )->get_data();
	check( 'budget' === $body['evidence_stop'] && 'First' === $body['answer'] && isset( $body['evidence'][1]['public_link'] ), 'A valid answer on the final permitted round still includes its source link' );
	foreach ( array( array( 'contact@example.invalid' ), array_fill( 0, 30, str_repeat( 'x', 240 ) ) ) as $tags ) {
		reset_case();
		$GLOBALS['detail_fixture'] = array( 'tags' => $tags, 'body' => str_repeat( '雨', 1200 ), 'manual_excerpt' => str_repeat( '云', 600 ), 'comments_open' => false );
		$GLOBALS['runtime'] = static function ( $payload ) use ( $tags ) {
			if ( 1 === count( $GLOBALS['calls'] ) ) {
				$reply = evidence_reply( array( array( 'post_type' => 'post' ) ) );
				$reply['data']['result']['messages'][0]['tool_calls'][0]['function']['name'] = 'list_posts';
				return $reply;
			}
			if ( 2 === count( $GLOBALS['calls'] ) ) {
				$reply = evidence_reply( array( array( 'reference' => 'opaque_1', 'fields' => 'tags,body,manual_excerpt,comments_open' ) ) );
				$reply['data']['result']['messages'][0]['tool_calls'][0]['function']['name'] = 'get_post';
				return $reply;
			}
			$row = json_decode( $payload['input']['messages'][5]['content'], true );
			check( ( is_string( $tags[0] ) && str_contains( $tags[0], '@' ) ? 'partial' === $row['coverage'] && array( 'tags' ) === $row['data']['unavailable_fields'] && isset( $row['hint'] ) && ! isset( $row['data']['tags'] ) : $tags === $row['data']['tags'] ) && false === $row['data']['comments_open'] && $GLOBALS['detail_fixture']['body'] === $row['data']['body'] && $GLOBALS['detail_fixture']['manual_excerpt'] === $row['data']['manual_excerpt'], 'Unusable tags do not erase other safe fields or mark them empty' );
			return evidence_reply( array(), 'Partial' );
		};
		$partial = $controller->smart_ask( $request )->get_data();
		check( 'ok' === $partial['evidence'][1]['status'] && ( str_contains( $tags[0], '@' ) ? ! isset( $partial['evidence'][1]['data']['tags'] ) : $tags === $partial['evidence'][1]['data']['tags'] ) && ! isset( $partial['evidence'][1]['data']['body'] ), 'No restricted tags or source text on REST' );
		unset( $GLOBALS['detail_fixture'] );
	}
	reset_case();
	$GLOBALS['fixture_body'] = array( 'opaque_1' => 'Article text ' . $pk_marker );
	$GLOBALS['registered'] = array( new EvidenceRead( 'npcink-abilities-toolkit/get-post' ), new EvidenceRead( 'npcink-abilities-toolkit/list-posts' ) );
	$GLOBALS['runtime'] = static function ( $payload ) use ( $public_text_run, $pk_marker ) {
		check( ! str_contains( json_encode( $payload ), $pk_marker ), 'Article credential stays outside model requests' );
		return count( $GLOBALS['calls'] ) < 3 ? $public_text_run( $payload ) : evidence_reply( array(), 'Partial' );
	};
	$filtered = $controller->smart_ask( $request )->get_data();
	check( 3 === count( $GLOBALS['calls'] ) && 1 === $GLOBALS['registered'][0]->executions && ! str_contains( json_encode( $filtered ), $pk_marker ), 'Article read exercised without credential disclosure' );
	unset( $GLOBALS['fixture_body'] );
	// Same marker in an anonymous REST body is public, not a local credential lookup.
	reset_case();
	$GLOBALS['fixture_kind'] = 'anonymous_rest_content';
	$GLOBALS['fixture_body'] = array( 'opaque_1' => 'https://example.org/doc user@example.org 192.0.2.1 /etc/demo/ ' . $pk_marker );
	$GLOBALS['registered'] = array( new EvidenceRead( 'npcink-abilities-toolkit/get-post' ), new EvidenceRead( 'npcink-abilities-toolkit/list-posts' ) );
	$GLOBALS['runtime'] = static function ( $payload ) use ( $public_text_run ) {
		if ( count( $GLOBALS['calls'] ) < 3 ) return $public_text_run( $payload );
		$row = json_decode( $payload['input']['messages'][5]['content'], true );
		check( $GLOBALS['fixture_body']['opaque_1'] === $row['data']['body'], 'Public prose survives independent host checks' );
		return evidence_reply( array(), 'Read public article.' );
	};
	$public = $controller->smart_ask( $request )->get_data();
	check( 'complete' === $public['evidence_stop'] && ! str_contains( json_encode( $public ), $pk_marker ), 'Public prose travels to model only, not diagnostics' );
	unset( $GLOBALS['fixture_body'] );
	$GLOBALS['fixture_kind'] = 'anonymous_public_content';
	// Lose access after one successful read, before the next model request or local delivery.
	foreach ( array( 'normal', 'route', 'user', 'blog', 'admin', 'object', 'ability', 'unregistered', 'exception', 'final', 'replay' ) as $loss ) {
		reset_case();
		$GLOBALS['probe_post'] = true;
		$probe = new class( 'npcink-abilities-toolkit/list-posts' ) extends EvidenceRead {
			public function execute( $input ) {
				$raw = parent::execute( $input );
				switch ( $GLOBALS['loss'] ) {
					case 'user': $GLOBALS['fixture_user'] = 88; break;
					case 'blog': $GLOBALS['fixture_blog'] = 88; break;
					case 'admin': $GLOBALS['admin'] = false; break;
					case 'object': $GLOBALS['probe_post'] = false; break;
					case 'ability': $this->allow = false; break;
					case 'unregistered': $GLOBALS['registered'] = array(); break;
				}
				return $raw;
			}
		};
		$GLOBALS['registered'] = array( $probe );
		$GLOBALS['fixture_grant'] = static function ( $ok, $original, $scope, $route ) use ( $request, $probe, $loss ) {
			check( $original === $request && 'cap.toolbox.admin' === $scope && '/smart-ask' === $route, 'Recheck original REST scope' );
			if ( $probe->executions && 'exception' === $loss ) throw new RuntimeException( 'PRIVATE' );
			return $ok && ( ! $probe->executions || 'route' !== $loss );
		};
		$request->input = array( 'question' => 'Show recent posts.' );
		$GLOBALS['runtime'] = static function () use ( $probe, $loss ) {
			if ( 2 === count( $GLOBALS['calls'] ) ) {
				if ( in_array( $loss, array( 'final', 'replay' ), true ) ) $probe->allow = false;
				if ( 'replay' !== $loss ) return evidence_reply( array(), 'Done.' );
			}
			$reply = evidence_reply( array( array( 'post_type' => 'post' ) ) );
			$reply['data']['result']['messages'][0]['tool_calls'][0]['function']['name'] = 'list_posts';
			return $reply;
		};
		$response = $controller->smart_ask( $request );
		$count = in_array( $loss, array( 'normal', 'final', 'replay' ), true ) ? 2 : 1;
		check( $count === count( $GLOBALS['calls'] ) && 1 === $probe->executions && ! $GLOBALS['dispatch'], 'No second read or unauthorized send: ' . $loss );
		check( 'normal' === $loss ? 'Done.' === $response->get_data()['answer'] : is_wp_error( $response ) && array( 'status' => 403, 'run_id' => 'run_' . $count ) === $response->get_error_data(), 'Only authorized delivery or safe correlation: ' . $loss );
		unset( $GLOBALS['fixture_grant'], $GLOBALS['fixture_user'], $GLOBALS['fixture_blog'], $GLOBALS['probe_post'] );
	}
	// Compare the actual tool messages, not a scripted verdict. A previous selection is not a grant.
	$pair_request = clone $request;
	$pair_request->input = array( 'question' => '这两篇是否重复？请举原文依据。' );
	foreach ( array( 'same_title', 'same_body', 'missing_tail', 'revoked', 'prior_selection' ) as $case ) {
		reset_case();
		$GLOBALS['fixture_pair'] = array(
			array( 'title' => '交接记录', 'reference' => 'post_876543219' ),
			array( 'title' => 'same_title' === $case ? '交接记录' : '值班日志', 'reference' => 'post_876543218' ),
		);
		$first = '周日清箱。';
		$second = '周一盘点。';
		if ( 'same_body' === $case ) $second = $first;
		if ( 'missing_tail' === $case ) {
			$first .= str_repeat( '甲', 16000 );
			$second .= str_repeat( '乙', 39000 ) . '未交付末段';
		}
		$GLOBALS['fixture_body'] = array( 'post_876543219' => $first, 'post_876543218' => $second );
		$list = new EvidenceRead( 'npcink-abilities-toolkit/list-posts' );
		$detail = new class( 'npcink-abilities-toolkit/get-post' ) extends EvidenceRead {
			public array $ids = array();
			public bool $revoked = false;
			public function check_permissions( $input ) { return ! $this->revoked || 3 !== $input['post_id']; }
			public function execute( $input ) {
				$this->ids[] = $input['post_id'];
				return parent::execute( $input );
			}
		};
		$GLOBALS['registered'] = array( $list, $detail );
		$prior = 'prior_selection' === $case;
		$GLOBALS['runtime'] = static function ( $payload ) use ( $prior, $case, $detail ) {
			$turn = count( $GLOBALS['calls'] );
			if ( $turn === ( $prior ? 2 : 3 ) ) return evidence_reply( array(), '仅依据可见材料。' );
			$listing = 1 === $turn && ! $prior;
			$items = $GLOBALS['fixture_pair'];
			if ( 2 === $turn ) {
				$messages = $payload['input']['messages'];
				$items = json_decode( end( $messages )['content'], true )['data']['items'];
				check( $GLOBALS['fixture_pair'] === $items, 'Both candidates reach the model before selection' );
				$detail->revoked = 'revoked' === $case;
			}
			$args = $listing ? array( array( 'post_type' => 'post' ) ) : array_map( static fn( $item ) => array( 'reference' => $item['reference'], 'fields' => 'body' ), $items );
			$reply = evidence_reply( $args );
			foreach ( $reply['data']['result']['messages'][0]['tool_calls'] as &$call ) $call['function']['name'] = $listing ? 'list_posts' : 'get_post';
			return $reply;
		};
		$result = $controller->smart_ask( $pair_request )->get_data();
		$expected_ids = match ( $case ) {
			'prior_selection' => array(),
			'revoked' => array( 2 ),
			default => array( 2, 3 ),
		};
		check( ( $prior ? 0 : 1 ) === $list->executions && $expected_ids === $detail->ids && ( $prior ? 2 : 3 ) === count( $GLOBALS['calls'] ) && ! $GLOBALS['dispatch'], 'No repeated reads or fallback: ' . $case );
		check( '仅依据可见材料。' === $result['answer'] && ! $result['direct_wordpress_write'], 'The bounded answer returns without writing' );
		$messages = end( $GLOBALS['calls'] )[0]['input']['messages'];
		[ $a, $b ] = array_map( static fn( $m ) => json_decode( $m['content'], true ), array_slice( $messages, -2 ) );
		foreach ( $result['evidence'] as $row ) check( ! isset( $row['data']['body'] ) && ! isset( $row['scope']['reference'] ), 'REST observations omit prose and transient references' );
		if ( ! $prior ) check( 'exact' === $a['coverage'] && $first === $a['data']['body'], 'First body stays bound to its call' );
		if ( $prior ) {
			check( 'invalid_arguments' === $a['status'] && 'invalid_arguments' === $b['status'], 'Neither previous reference authorizes a new read' );
		} elseif ( 'revoked' === $case ) {
			check( 'denied' === $b['status'] && 'denied' === $result['evidence'][2]['status'] && ! str_contains( json_encode( $messages, JSON_UNESCAPED_UNICODE ), $second ), 'Denial is not an empty article and sends no revoked text' );
		} elseif ( 'missing_tail' === $case ) {
			$prefix = $b['data']['body'];
			check( 'partial' === $b['coverage'] && 'partial' === $result['evidence'][2]['coverage'] && 0 < strlen( $prefix ) && strlen( $prefix ) === $b['data']['next_offset'] && str_starts_with( $second, $prefix ) && ! str_contains( $prefix, '未交付末段' ), 'Second body has only a prefix and a byte cursor' );
		} else {
			check( 'exact' === $b['coverage'] && $second === $b['data']['body'], 'Titles and identical prose do not collapse distinct objects' );
		}
		unset( $GLOBALS['fixture_pair'], $GLOBALS['fixture_body'] );
	}
	// Exercise the actual controller/payload loop. Toolkit separately verifies the real projection and UTF-8 slicing.
	$references = array( 'opaque_1', 'post_876543219', 'post_876543218' );
	foreach ( array( array( 10000 ), array( 5000, 5000, 5000 ), array( 39985 ), array( 16800, 18000, 23000 ), array( 22000, 22000, 22000 ) ) as $lengths ) {
		reset_case();
		$fixture = array();
		foreach ( $lengths as $index => $length ) {
			$fixture[ $references[ $index ] ] = ( $length > 16000 ? 'demo@example.org ' : '' ) . str_repeat( array( '雨', '云', '雪' )[ $index ], $length ) . "\n\n末段特有事实。";
		}
		$GLOBALS['fixture_body'] = $fixture;
		$assemble = array_fill_keys( array_keys( $fixture ), '' );
		$part = $lengths[0] > 10000 && count( $lengths ) > 1;
		$detail = new EvidenceRead( 'npcink-abilities-toolkit/get-post' );
		$GLOBALS['registered'] = array( $detail, new EvidenceRead( 'npcink-abilities-toolkit/list-posts' ) );
		$GLOBALS['runtime'] = static function ( $payload ) use ( $fixture, &$assemble, $part, $lengths ) {
			check( strlen( wp_json_encode( $payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) ) <= 160000 && strlen( wp_json_encode( $payload ) ) <= 512000, 'Actual encoded requests fit both byte budgets' );
			$turn = count( $GLOBALS['calls'] );
			$messages = $payload['input']['messages'];
			$next = array();
			if ( 1 === $turn ) {
				$args = array( array( 'post_type' => 'post' ) );
			} elseif ( 2 === $turn ) {
				foreach ( array_keys( $fixture ) as $ref ) $args[] = array( 'reference' => $ref, 'fields' => 'body,link,manual_excerpt' );
			} else {
				foreach ( $messages as $message ) {
					if ( 'tool' !== $message['role'] || ! str_starts_with( $message['tool_call_id'], 'call_' . ( $turn - 1 ) . '_' ) ) continue;
					$tool = json_decode( $message['content'], true );
					if ( ! isset( $tool['data']['body'] ) ) continue;
					$offset = $tool['data']['body_offset'];
					$slots = array_keys( $fixture );
					$ref = 3 === $turn ? $slots[ (int) substr( $message['tool_call_id'], -1 ) ] : $slots[0];
					$body_text = $tool['data']['body'];
					if ( 4 === $turn && 22000 === $lengths[0] ) {
						check( ! isset( $payload['input']['tools'] ) && ! isset( $tool['data']['next_offset'] ) && 'partial' === $tool['coverage'], 'An exhausted continuation hands off to a terminal answer without a new cursor' );
					}
					check( strlen( $assemble[ $ref ] ) === $offset && substr( $fixture[ $ref ], $offset, strlen( $body_text ) ) === $body_text && mb_check_encoding( $body_text, 'UTF-8' ), 'Continuation returns the same source, no byte loss, corruption or repeated text' );
					$assemble[ $ref ] .= $body_text;
					if ( 3 === $turn && 0 === $offset ) {
						check( true === $tool['data']['link'] && 'author_summary' === $tool['data']['manual_excerpt'], 'Body budget preserves safe requested sibling fields' );
						check( $part ? isset( $tool['data']['next_offset'] ) && 'partial' === $tool['coverage'] : empty( $tool['data']['next_offset'] ) && 'exact' === $tool['coverage'], 'Partial needs an accurate cursor; complete is marked exact' );
						if ( ! $next && $part ) $next = array( 'reference' => $ref, 'offset' => $tool['data']['next_offset'] );
					}
				}
				if ( $next ) {
					check( isset( $payload['input']['tools'] ), 'A large initial batch still affords a real continuation' );
					$args = array( $next, array( 'offset' => $next['offset'] + 1 ) + $next, array( 'reference' => 'not_issued' ) + $next );
				} else {
					return evidence_reply( array(), 'Read what was available.' );
				}
			}
			$reply = evidence_reply( $args );
			foreach ( $reply['data']['result']['messages'][0]['tool_calls'] as &$call ) $call['function']['name'] = 1 === $turn ? 'list_posts' : 'get_post';
			return $reply;
		};
		$result = $controller->smart_ask( $request )->get_data();
		$visible = json_encode( $result, JSON_UNESCAPED_UNICODE );
		check( 'Read what was available.' === $result['answer'] && ! str_contains( $visible, '末段特有事实' ) && ! str_contains( $visible, str_repeat( '雨', 10 ) ), 'A bounded answer is delivered; REST never carries either article fragment' );
		if ( ! $part ) {
			check( $fixture === $assemble && 3 === count( $GLOBALS['calls'] ), 'One default get_post per article: 10k Han, three 5k Han, or near the 120k static bytes limit' );
		} else {
			check( 4 === count( $GLOBALS['calls'] ) && 2 === count( array_keys( array_column( $result['evidence'], 'status' ), 'invalid_arguments', true ) ), 'Valid continuation and distinct rejections for forged offset/reference' );
			if ( 16800 === $lengths[0] ) check( $fixture[ $references[0] ] === $assemble[ $references[0] ], 'Enough remaining budget can complete the selected article exactly' );
		}
		unset( $GLOBALS['fixture_body'] );
	}
	unset( $GLOBALS['fixture_kind'] );

	reset_case();
	define( 'NPCINK_TOOLBOX_SMART_ASK_QUERY_PILOT', true );
	$images = new EvidenceRead( 'npcink-abilities-toolkit/list-media' );
	$GLOBALS['registered'] = array( $images );
	$request->input = array( 'question' => 'Which images?' );
	$GLOBALS['runtime'] = static function ( $payload ) {
		$wire = json_encode( $payload['input'] );
		check( ! str_contains( $wire, 'LOCAL_TITLE' ) && ! str_contains( $wire, 'fixture.invalid' ) && ! str_contains( $wire, 'DO_NOT_SEND' ), 'Locators stay outside model messages' );
		$turn = count( $GLOBALS['calls'] );
		if ( 3 === $turn ) {
			check( str_contains( $wire, 'ephemeral_1' ) && str_contains( $wire, 'ephemeral_10' ), 'The model can use current references' );
			return evidence_reply( array(), 'See #10 and #10 again; #99 is unknown, #1x and ##1 are not references.' );
		}
		$page = array( 'mode' => 'list', 'page' => 1 );
		$reply = evidence_reply( 1 === $turn ? array( array( 'domain' => 'content' ) ) : array( $page, array( 'page' => 10 ) + $page, array_reverse( $page, true ) ) );
		foreach ( $reply['data']['result']['messages'][0]['tool_calls'] as &$call ) $call['function']['name'] = 1 === $turn ? 'discover_tools' : 'list_media';
		return $reply;
	};
	$body = $controller->smart_ask( $request )->get_data();
	check( 2 === $images->executions && array( 'discovered', 'ok', 'ok', 'duplicate' ) === array_column( $body['evidence'], 'status' ), 'Distinct scoped pages execute; semantically duplicate arguments do not' );
	check( ! str_contains( json_encode( $body ), 'ephemeral_' ) && ! isset( $body['evidence'][1]['local_links'] ) && array( 10 ) === array_column( $body['evidence'][2]['local_links'], 'number' ) && 'LOCAL_TITLE' === $body['evidence'][2]['local_links'][0]['title'] && ! str_contains( $body['evidence_context'], 'LOCAL_TITLE' ), 'REST links only; no handles in signed state or REST' );
	$valid_run = $GLOBALS['runtime'];
	reset_case();
	$GLOBALS['registered'] = array( $images );
	$GLOBALS['runtime'] = static function ( $payload ) use ( $valid_run ) {
		return 3 === count( $GLOBALS['calls'] ) ? evidence_reply( array(), 'prefixEPHEMERAL_1suffix' ) : $valid_run( $payload );
	};
	$rejected = $controller->smart_ask( $request )->get_data();
	check( ! str_contains( json_encode( $rejected ), 'local_links' ), 'Incomplete answer has no local links' );
	reset_case();
	$GLOBALS['registered'] = array( $images );
	$GLOBALS['runtime'] = static fn( $payload ) => 3 === count( $GLOBALS['calls'] ) ? evidence_reply( array(), 'No objects cited.' ) : $valid_run( $payload );
	check( ! str_contains( json_encode( $controller->smart_ask( $request )->get_data() ), 'local_links' ), 'No-citation answer has no local links' );
	check( 'invalid_answer' === $rejected['evidence_stop'] && false === stripos( json_encode( $rejected ), 'ephemeral_' ), 'Never display embedded window handles' );
	reset_case();
	$GLOBALS['registered'] = array( $images, $detail, new EvidenceRead( 'npcink-abilities-toolkit/list-posts' ) );
	$request->input = array( 'question' => 'Read this article and find an image.' );
	$GLOBALS['runtime'] = static function () {
		$steps = array(
			1 => array( 'list_posts' => array( 'post_type' => 'post' ), 'discover_tools' => array( 'domain' => 'content' ) ),
			2 => array( 'get_post' => array( 'reference' => 'post_876543219', 'fields' => 'body,link' ), 'list_media' => array( 'mode' => 'list', 'page' => 10 ) ),
		);
		$turn = count( $GLOBALS['calls'] );
		if ( ! isset( $steps[ $turn ] ) ) return evidence_reply( array(), "共计 20 本。配图 #10。\n原文：#876543219（链接附在下方）" );
		$reply = evidence_reply( array_values( $steps[ $turn ] ) );
		foreach ( array_keys( $steps[ $turn ] ) as $index => $name ) $reply['data']['result']['messages'][0]['tool_calls'][ $index ]['function']['name'] = $name;
		return $reply;
	};
	$mixed = $controller->smart_ask( $request )->get_data();
	check( '共计 20 本。配图 #10。' === $mixed['answer'] && isset( $mixed['evidence'][2]['public_link'] ) && array( 10 ) === array_column( $mixed['evidence'][3]['local_links'] ?? array(), 'number' ), 'Article source marker removal does not alter quantities or media citation selection' );
	// Budget-exhausted after an independently verified result. No link or answered context is promoted.
	foreach ( array( 'safe', 'mixed', 'permission', 'unavailable', 'unsafe_argument', 'unsafe_answer', 'length', 'no_evidence' ) as $case ) {
		reset_case();
		$counter = new EvidenceRead( 'npcink-abilities-toolkit/count-posts' );
		$GLOBALS['registered'] = array( $counter );
		$request->input = array( 'question' => 'Compare the known numbers and explain gaps.' );
		$GLOBALS['runtime'] = static function ( $payload ) use ( $counter, $case ) {
			$turn = count( $GLOBALS['calls'] );
			$good = array( 'post_type' => 'post' );
			$bad = array( 'post_type' => 'unsupported' );
			if ( 1 === $turn ) {
				return evidence_reply( array( 'no_evidence' === $case ? $bad : $good ) );
			}
			if ( 2 === $turn ) {
				if ( 'permission' === $case ) $counter->allow = false;
				if ( 'mixed' === $case ) return evidence_reply( array_merge( array_fill( 0, 6, $bad ), array( array( 'post_type' => 'page' ) ) ) );
				return evidence_reply( array_fill( 0, 7, match ( $case ) {
					'permission' => $good,
					'unavailable' => array( 'post_type' => 'lost-visibility' ),
					'unsafe_argument' => array( 'post_type' => 'password=secret123' ),
					default => $bad,
				} ) );
			}
			check( 3 === $turn && ! isset( $payload['input']['tools'] ) && str_contains( $payload['input']['messages'][0]['content'], 'This attempt is incomplete' ), 'The existing final turn only summarizes safe verified facts' );
			$reply = evidence_reply( array(), 'unsafe_answer' === $case ? 'password=secret123' : '已核实文章为 0 篇；其它范围未能核实。' );
			if ( 'length' === $case ) $reply['data']['result']['finish_reason'] = 'length';
			return $reply;
		};
		$response = $controller->smart_ask( $request );
		if ( 'permission' === $case ) {
			check( is_wp_error( $response ) && 403 === $response->get_error_data()['status'] && 2 === count( $GLOBALS['calls'] ) && 1 === $counter->executions, 'Revoked prior evidence cannot become a partial local answer or another model request' );
			continue;
		}
		$partial = $response->get_data();
		check( true === $partial['evidence_incomplete'] && ! str_contains( json_encode( $partial ), 'public_link' ) && ! str_contains( json_encode( $partial ), 'secret123' ), 'Incomplete results never leak links or unsafe text' );
		check( ( in_array( $case, array( 'unavailable', 'unsafe_argument', 'no_evidence' ), true ) ? 2 : 3 ) === count( $GLOBALS['calls'] ), 'No model synthesis after permission or privacy failure or with no evidence' );
		check( in_array( $case, array( 'safe', 'mixed' ), true ) === str_contains( $partial['answer'], '其它范围未能核实' ), 'Only a valid, untruncated partial final is delivered' );
		if ( 'unavailable' === $case ) check( 'unavailable' === $partial['evidence'][1]['status'] && ! isset( $partial['evidence'][1]['data'] ), 'Toolkit visibility failure is unavailable, never zero or a retry hint' );
		if ( 'safe' === $case ) check( 'budget' === $partial['evidence_stop'] && str_contains( $partial['evidence_context'], 'incomplete' ), 'Partial final remains incomplete, not an answered continuation' );
	}

	echo "Smart Ask evidence: selection, budgets, permission and partial answer passed.\n";
}
