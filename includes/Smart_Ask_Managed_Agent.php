<?php
/** Development-only Smart Ask transport. Addon owns task execution and idempotency. */

namespace Npcink_Toolbox;

use WP_Error;

defined( 'ABSPATH' ) || exit;

final class Smart_Ask_Managed_Agent {
	public static function requested(): bool {
		return defined( 'NPCINK_MANAGED_AGENT_PILOT' ) && true === constant( 'NPCINK_MANAGED_AGENT_PILOT' )
			&& in_array( wp_get_environment_type(), array( 'local', 'development' ), true );
	}

	public static function enabled(): bool {
		return self::requested() && current_user_can( 'manage_options' ) && has_filter( 'npcink_managed_agent_step' );
	}

	/** Bind the displayed fee terms to this login and the existing server grant, not a browser-selected task. */
	public static function notice_action(): string {
		return self::content_notice_action();
	}

	/** The Addon must verify this scope before offering post lists and taxonomy directories together. */
	public static function content_notice_action(): string {
		$grant = defined( 'NPCINK_MANAGED_AGENT_HTTP_GRANT' ) ? constant( 'NPCINK_MANAGED_AGENT_HTTP_GRANT' ) : null;
		if ( ! self::enabled() || ! is_string( $grant ) || ! preg_match( '/^[a-f0-9]{64}$/D', $grant ) || '' === wp_get_session_token() ) {
			return '';
		}
		return 'npcink_ask:direct:delivery5:usage-v6:' . get_current_blog_id() . ':' . $grant;
	}

	private static function nonce_action( string $id ): string {
		return 'npcink_managed_agent:' . get_current_blog_id() . ':' . $id;
	}

	/** Internal only. The browser never supplies a task, actor, tool result or action. */
	public static function step( array $request, string $ticket ): WP_Error|array {
		$id      = $request['task_id'] ?? null;
		$action  = $request['action'] ?? null;
		$start   = 'start' === $action;
		$invalid = new WP_Error( 'invalid_agent_request', 'Invalid task request.', array( 'status' => 400 ) );
		if ( ! is_string( $id ) || ! preg_match( '/^[a-f0-9]{32}$/D', $id )
			|| ( ! $start && 'poll' !== $action ) || count( $request ) !== ( $start ? 3 : 2 ) ) {
			return $invalid;
		}
		if ( ! self::enabled() || ! wp_verify_nonce( $ticket, self::nonce_action( $id ) ) ) {
			return new WP_Error( 'agent_forbidden', 'Task unavailable.', array( 'status' => 403 ) );
		}
		if ( $start ) {
			$task = $request['task'] ?? null;
			if ( ! is_string( $task ) || ! preg_match( '/\S/u', $task ) || ! preg_match( '/^.{1,1000}$/usD', $task ) ) {
				return $invalid;
			}
		}

		$result = apply_filters( 'npcink_managed_agent_step', null, $request );
		// Never forward raw provider errors, tool frames or unrelated fields.
		$unknown = new WP_Error( 'agent_status_unknown', 'Task status unavailable.', array( 'status' => 502 ) );
		if ( $result instanceof WP_Error ) {
			$code = $result->get_error_code();
			if ( is_string( $code ) && preg_match( '/^managed_agent_[a-z_]{1,48}$/D', $code ) ) {
				$not_started = $start && in_array( $code, array( 'managed_agent_denied', 'managed_agent_budget', 'managed_agent_quota', 'managed_agent_concurrency' ), true ) && true === ( $result->get_error_data()['not_started'] ?? false );
				return new WP_Error(
					$code,
					'Task status unavailable.',
					array(
						'status'      => 502,
						'not_started' => $not_started,
					)
				);
			}
			return $unknown;
		}
		if ( ! is_array( $result ) || ( $result['task_id'] ?? null ) !== $id
			|| ! in_array( $result['status'] ?? null, array( 'running', 'waiting', 'succeeded', 'failed' ), true ) ) {
			return $unknown;
		}
		$data = array(
			'task_id' => $id,
			'status'  => $result['status'],
		);
		if ( 'succeeded' === $result['status'] && is_string( $result['answer'] ?? null ) ) {
			$data['answer'] = $result['answer'];
			// Only local Addon read receipts. Never use a URL from a tool or the answer.
			if ( is_array( $result['read_posts'] ?? null ) && count( $result['read_posts'] ) <= 3 ) {
				foreach ( $result['read_posts'] as $post ) {
					$id = $post['id'] ?? null;
					if ( is_int( $id ) && $id > 0 && is_string( $post['title'] ?? null ) ) {
						$data['article_links'][] = array(
							'title' => '#' . $id . ' ' . $post['title'],
							'url'   => home_url( '/?p=' . $id ),
						);
					}
				}
			}
		}
		if ( is_string( $result['code'] ?? null ) && preg_match( '/^[a-zA-Z0-9_.-]{1,80}$/D', $result['code'] ) ) {
			$data['code'] = $result['code'];
		}
		return $data;
	}

	private static function forget( string $key, array $receipt ): void {
		$lock = $key . '_lock';
		if ( ! add_option( $lock, 1, '', false ) ) {
			return;
		}
		try {
			if ( get_option( $key ) === $receipt ) {
				delete_option( $key );
			}
		} finally {
			delete_option( $lock );
		}
	}

	private static function continuation( array $receipt ): string {
		$scope = array( get_current_blog_id(), get_current_user_id(), wp_get_session_token(), $receipt );
		return hash_hmac( 'sha256', 'poll:' . wp_json_encode( $scope ), wp_salt() );
	}

	private static function question_digest( string $original ): string {
		$scope = array( get_current_blog_id(), get_current_user_id(), wp_get_session_token(), $original );
		return hash_hmac( 'sha256', (string) wp_json_encode( $scope ), wp_salt() );
	}

	/** Hint only. Revalidate under the receipt lock before polling; never start on a stale hint. */
	public static function should_resume( string $original ): bool {
		$receipt = get_option( 'npcink_ask_' . get_current_user_id(), false );
		if ( false === $receipt ) {
			return false;
		}
		if ( ! is_array( $receipt ) || ! is_int( $receipt[3] ?? null ) || ! is_string( $receipt[2] ?? null ) ) {
			return true;
		}
		return time() < $receipt[3] && hash_equals( $receipt[2], self::question_digest( $original ) );
	}

	/** One request, bounded status reads. Repeating an unresolved question only checks its receipt. */
	public static function answer( string $question, string $original, ?string $continuation = null, bool $resume_only = false, ?callable $allowed = null ): WP_Error|array {
		$unavailable = new WP_Error( 'agent_unavailable', __( 'Article analysis is temporarily unavailable. Please try again later.', 'npcink-workflow-toolbox' ), array( 'status' => 503 ) );
		if ( ! self::enabled() ) {
			return $unavailable;
		}
		if ( null === $continuation && ! preg_match( '/^.{1,1000}$/usD', $question ) ) {
			return new WP_Error( 'agent_length', __( 'Keep the question and details within 1000 characters.', 'npcink-workflow-toolbox' ), array( 'status' => 400 ) );
		}
		$pending = new WP_Error( 'agent_pending', __( 'No confirmed answer yet. Send the same question again within 15 minutes to check the existing task.', 'npcink-workflow-toolbox' ), array( 'status' => 503 ) );
		// Only a receipt pointer, never prompt text, answer or a second task record.
		$key    = 'npcink_ask_' . get_current_user_id();
		$digest = self::question_digest( $original );
		// Serialize receipt creation only; Addon locks each step independently.
		$lock = $key . '_lock';
		if ( ! add_option( $lock, 1, '', false ) ) {
			return $unavailable;
		}
		try {
			// One non-autoloaded pointer per user: cache eviction must never restart an uncertain task.
			$receipt = get_option( $key, false );
			if ( null !== $continuation ) {
				// A delayed browser poll can never start a task, even after expiry or another tab finishing.
				if ( ! is_array( $receipt ) || ! is_int( $receipt[3] ?? null ) || time() >= $receipt[3]
					|| ! hash_equals( self::continuation( $receipt ), $continuation ) ) {
					return $unavailable;
				}
			} elseif ( false !== $receipt ) {
				if ( ! is_array( $receipt ) || ! is_int( $receipt[3] ?? null ) ) {
					return $unavailable;
				}
				if ( time() >= $receipt[3] ) {
					if ( ! delete_option( $key ) ) {
						return $unavailable;
					}
					$receipt = false;
				} elseif ( ( $receipt[2] ?? null ) !== $digest ) {
					return $pending;
				}
			}
			$start = false === $receipt;
			// Never create a paid task or receipt against a pre-cutover Addon. Polls remain available.
			if ( $start && ( $resume_only || ! class_exists( \Npcink_Cloud_Addon\Search\Native_Article_Search::class ) ) ) {
				return $unavailable;
			}
			if ( $start ) {
				$id      = bin2hex( random_bytes( 16 ) );
				$receipt = array( $id, wp_create_nonce( self::nonce_action( $id ) ), $digest, time() + 900 );
				if ( ! add_option( $key, $receipt, '', false ) ) {
					return $unavailable;
				}
			}
		} finally {
			delete_option( $lock );
		}
		if ( ! is_string( $receipt[0] ?? null ) || ! is_string( $receipt[1] ?? null ) ) {
			return $unavailable;
		}
		list( $id, $ticket ) = $receipt;
		$poll                = array(
			'task_id' => $id,
			'action'  => 'poll',
		);
		$next                = $start ? array(
			'action' => 'start',
			'task'   => $question,
		) + $poll : $poll;
		for ( $i = 0; $i < 5; ++$i ) {
			if ( $allowed && ! $allowed() ) {
				if ( $start && 0 === $i ) {
					self::forget( $key, $receipt );
				}
				return new WP_Error( 'agent_forbidden', __( 'Administrator permission required.', 'npcink-workflow-toolbox' ), array( 'status' => 403 ) );
			}
			$result = self::step( $next, $ticket );
			if ( is_wp_error( $result ) ) {
				$code = $result->get_error_code();
				if ( true === ( $result->get_error_data()['not_started'] ?? false ) ) {
					self::forget( $key, $receipt );
					if ( 'managed_agent_budget' === $code ) {
						return new WP_Error( 'agent_budget_exceeded', __( 'The service budget has been reached. Article analysis did not start. No delivery fee was charged.', 'npcink-workflow-toolbox' ), array( 'status' => 503 ) );
					}
					if ( 'managed_agent_concurrency' === $code ) {
						return new WP_Error( 'agent_concurrency_exceeded', __( 'The previous AI task on this site has not finished yet. Wait about 3 minutes, then try again.', 'npcink-workflow-toolbox' ), array( 'status' => 429 ) );
					}
					if ( 'managed_agent_quota' === $code ) {
						return new WP_Error( 'agent_quota_exceeded', __( 'Your account has insufficient quota. Article analysis did not start. Check your AI credits.', 'npcink-workflow-toolbox' ), array( 'status' => 429 ) );
					}
				}
				if ( 'managed_agent_denied' === $code ) {
					return new WP_Error(
						'agent_unavailable',
						__( 'Article analysis is unavailable. Check the Cloud Addon connection and site data sharing permission.', 'npcink-workflow-toolbox' ),
						array(
							'status' => 503,
							'reason' => 'access_denied',
						)
					);
				}
				return in_array( $code, array( 'agent_forbidden', 'managed_agent_offline', 'managed_agent_session', 'managed_agent_service_unavailable', 'managed_agent_tool_unavailable' ), true ) ? $unavailable : $pending;
			}
			if ( 'failed' === $result['status'] || 'succeeded' === $result['status'] ) {
				if ( 'succeeded' === $result['status'] && '' === trim( $result['answer'] ?? '' ) ) {
					return $pending;
				}
				self::forget( $key, $receipt );
				if ( 'failed' === $result['status'] ) {
					return $unavailable;
				}
				return array(
					'action'        => 'managed',
					'message'       => $result['answer'],
					'run_id'        => '',
					'article_links' => $result['article_links'] ?? null,
				);
			}
			$next = $poll;
			if ( $i < 4 && 'running' === $result['status'] ) {
				usleep( 500000 );
			}
		}
		// Only confirmed progress may prompt another automatic poll. Unknown receipts stay manual.
		$pending->add_data(
			array(
				'status'       => 503,
				'continuation' => self::continuation( $receipt ),
			)
		);
		return $pending;
	}
}
