<?php
/**
 * MVP CLI: load local site_ops insight pack and ask Cloud one question.
 *
 * Uses Addon Npcink_Cloud_Runtime_Client::execute_runtime with
 * hosted_ai_content_support.v1. Intentionally omits Cloud-rejected extras:
 * summary_prompt_mode, http_timeout_seconds, connect_timeout_seconds
 * (Cloud RuntimePayload has extra=forbid; Addon may still allow those keys
 * locally, but forwarding them fails the Cloud request).
 *
 * Does not write WordPress. Does not call paused cloud_inspection /
 * analyze-site-ops. Suggestion-only.
 *
 * Usage (prefer the shell wrapper):
 *
 *   scripts/insight-pack-cloud-qa.sh
 *   scripts/insight-pack-cloud-qa.sh "站点优先该处理什么？"
 *   scripts/insight-pack-cloud-qa.sh "问题" "/Users/muze/Local Sites/magick-ai/app/public"
 *
 * Or via WP-CLI directly (must run as an admin who can manage_options):
 *
 *   wp --path="$WP_PATH" --user=178 eval-file \
 *     /Users/muze/gitee/npcink-workflow-toolbox/scripts/insight-pack-cloud-qa.php \
 *     "根据这份巡检摘要，站点优先该处理哪 1–3 件事？"
 *
 * Env overrides:
 *   NPCINK_INSIGHT_QA_QUESTION  — question text
 *   NPCINK_INSIGHT_QA_OUT       — optional path to write full JSON result
 *   NPCINK_INSIGHT_QA_USER      — WP user login or id (default 178)
 *
 * Prints: pack_run_id, cloud run_id, and answer text.
 *
 * Notes:
 *   - Dispatch once. Reconcile uncertain outcomes before a new invocation.
 *   - Avoids paused paths: analyze-site-ops / cloud_inspection.

 *
 *
 * Full runbook (humans + other AIs): docs/insight-pack-cloud-qa-cli.md
 * MVP boundary draft: docs/deidentified-assistant-boundary-draft-v1.md
 *
 * @package Npcink_Toolbox
 */

defined( 'ABSPATH' ) || exit;

$default_question = '根据这份巡检摘要，站点优先该处理哪 1–3 件事？用大白话回答。';

$question = '';
if ( isset( $args ) && is_array( $args ) && isset( $args[0] ) && is_string( $args[0] ) && '' !== trim( $args[0] ) ) {
	$question = trim( $args[0] );
}
if ( '' === $question ) {
	$env_q = getenv( 'NPCINK_INSIGHT_QA_QUESTION' );
	if ( is_string( $env_q ) && '' !== trim( $env_q ) ) {
		$question = trim( $env_q );
	}
}
if ( '' === $question ) {
	$question = $default_question;
}

$out_path = getenv( 'NPCINK_INSIGHT_QA_OUT' );
$out_path = is_string( $out_path ) && '' !== trim( $out_path ) ? trim( $out_path ) : '';

/**
 * Fail fast with a clear line for CLI operators.
 *
 * @param string               $code Error code.
 * @param string               $message Human message.
 * @param array<string,mixed> $extra Optional context.
 */
$fail = static function ( string $code, string $message, array $extra = array() ): void {
	$payload = array_merge(
		array(
			'ok'      => false,
			'error'   => $code,
			'message' => $message,
		),
		$extra
	);
	fwrite( STDERR, wp_json_encode( $payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT ) . "\n" );
	exit( 1 );
};

if ( ! current_user_can( 'manage_options' ) ) {
	$fail( 'forbidden', 'manage_options required (try --user=178 for magick-ai admin login 2).' );
}

if ( ! class_exists( '\Npcink_Cloud_Runtime_Client_Factory' ) ) {
	$fail( 'addon_missing', 'Npcink Cloud Addon is not loaded (need Npcink_Cloud_Runtime_Client_Factory).' );
}

$client = \Npcink_Cloud_Runtime_Client_Factory::configured();
if ( ! $client ) {
	$fail( 'cloud_unconfigured', 'Npcink Cloud Addon is not configured (site key / endpoint).' );
}

try {
	$inventory = new \Npcink_Abilities_Toolkit\Packages\Read_Definitions\Public_Post_Inventory();
	$bridges   = new \Npcink_Toolbox\Rest_Site_Ops_Insight_Bridges( new \Npcink_Toolbox\Settings() );
	$counts    = $inventory->counts();
	$pack      = $bridges->assemble_insight_pack( $inventory );
	$scope = \Npcink_Toolbox\Insight_Pack_Answer_Guidance::site_scope( $pack, $counts );
	$runtime_payload = $bridges->qa_payload( $pack, $question, $scope );
} catch ( \Throwable $e ) {
	$fail( 'pack_failed', 'Unable to build the public inventory.' );
}
if ( is_wp_error( $runtime_payload ) ) {
	$fail( $runtime_payload->get_error_code(), $runtime_payload->get_error_message() );
}
$pack_run_id     = (string) ( $pack['run_id'] ?? '' );
$trace_id        = 'insight_pack_qa_' . wp_generate_uuid4();
$idempotency_key = 'insight_pack_qa_' . wp_generate_uuid4();
try {
	$inventory->verify();
} catch ( \Throwable $e ) {
	$fail( 'pack_changed', 'Unable to verify the current sample.' );
}
$started  = microtime( true );
$response = $client->execute_runtime( $runtime_payload, $trace_id, $idempotency_key );
$elapsed = (int) round( ( microtime( true ) - $started ) * 1000 );

if ( is_wp_error( $response ) ) {
	$fail(
		(string) $response->get_error_code(),
		(string) $response->get_error_message(),
		array(
			'pack_run_id'     => $pack_run_id,
			'trace_id'        => $trace_id,
			'idempotency_key' => $idempotency_key,
			'elapsed_ms'      => $elapsed,
			'attempts'        => 1,
			'error_data'      => $response->get_error_data(),
			'hint'            => 'Reconcile this request before any new authorized invocation.',
		)
	);
}

if ( ! is_array( $response ) ) {
	$fail( 'invalid_response', 'execute_runtime returned a non-array response.', array( 'pack_run_id' => $pack_run_id, 'trace_id' => $trace_id, 'idempotency_key' => $idempotency_key, 'attempts' => 1 ) );
}

/**
 * Pull assistant text from Cloud runtime execute result shapes.
 *
 * @param array<string,mixed> $response Runtime response.
 */
$extract_text = static function ( array $response ): string {
	$data   = is_array( $response['data'] ?? null ) ? $response['data'] : $response;
	$result = is_array( $data['result'] ?? null ) ? $data['result'] : array();

	if ( is_string( $result['output_text'] ?? null ) && '' !== trim( (string) $result['output_text'] ) ) {
		return trim( (string) $result['output_text'] );
	}

	$messages = is_array( $result['messages'] ?? null ) ? $result['messages'] : array();
	foreach ( $messages as $message ) {
		if ( ! is_array( $message ) ) {
			continue;
		}
		if ( 'assistant' !== (string) ( $message['role'] ?? '' ) ) {
			continue;
		}
		$content = $message['content'] ?? '';
		if ( is_string( $content ) && '' !== trim( $content ) ) {
			return trim( $content );
		}
	}

	$output = is_array( $result['output'] ?? null ) ? $result['output'] : array();
	foreach ( $output as $item ) {
		if ( ! is_array( $item ) ) {
			continue;
		}
		$content = is_array( $item['content'] ?? null ) ? $item['content'] : array();
		foreach ( $content as $part ) {
			if ( is_array( $part ) && is_string( $part['text'] ?? null ) && '' !== trim( (string) $part['text'] ) ) {
				return trim( (string) $part['text'] );
			}
		}
	}

	if ( is_string( $data['message'] ?? null ) && '' !== trim( (string) $data['message'] ) ) {
		return trim( (string) $data['message'] );
	}

	return '';
};

$data   = is_array( $response['data'] ?? null ) ? $response['data'] : $response;
$run_id = (string) ( $data['run_id'] ?? '' );
$answer = $extract_text( $response );
if ( '' !== $answer ) {
	$answer = $scope . "\n\n" . $answer;
}
$status = (string) ( $data['status'] ?? ( $response['status'] ?? '' ) );

$result = array(
	'ok'              => ( '' !== $run_id && '' !== $answer ),
	'path'            => 'Npcink_Cloud_Runtime_Client::execute_runtime via hosted_ai_content_support.v1 (no summary_prompt_mode/http_timeout_seconds/connect_timeout_seconds)',
	'ability_name'    => 'npcink-toolbox/ai-content-support',
	'contract'        => 'hosted_ai_content_support.v1',
	'pack_run_id'     => $pack_run_id,
	'run_id'          => $run_id,
	'status'          => $status,
	'trace_id'        => $trace_id,
	'idempotency_key' => $idempotency_key,
	'elapsed_ms'      => $elapsed,
	'question'        => $question,
	'answer'          => $answer,
	'response'        => $response,
);

if ( '' !== $out_path ) {
	$dir = dirname( $out_path );
	if ( ! is_dir( $dir ) ) {
		wp_mkdir_p( $dir );
	}
	file_put_contents( $out_path, wp_json_encode( $result, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT ) . "\n" );
}

// Human-readable summary first (operators reading the terminal).
echo "pack_run_id: {$pack_run_id}\n";
echo "run_id: {$run_id}\n";
echo "status: {$status}\n";
echo "elapsed_ms: {$elapsed}\n";
echo "--- answer ---\n";
echo ( '' !== $answer ? $answer : '(empty answer — inspect NPCINK_INSIGHT_QA_OUT JSON)' ) . "\n";

if ( '' === $run_id || '' === $answer ) {
	exit( 2 );
}
