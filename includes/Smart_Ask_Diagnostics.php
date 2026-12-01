<?php
/**
 * Display the Toolkit-declared local operations report in Smart Ask.
 *
 * @package Npcink_Toolbox
 */

namespace Npcink_Toolbox;

use WP_Error;

defined( 'ABSPATH' ) || exit;

final class Smart_Ask_Diagnostics {

	private const ABILITY = 'npcink-abilities-toolkit/wp-ops-diagnostics-detail';

	private static function specification(): ?array {
		if ( ! function_exists( 'wp_get_ability' ) || ! function_exists( 'rest_validate_value_from_schema' ) ) {
			return null;
		}
		$ability = wp_get_ability( self::ABILITY );
		if ( ! $ability ) {
			return null;
		}
		$meta = $ability->get_meta();
		$spec = $meta['npcink_smart_ask']['local'] ?? null;
		if ( true !== ( $meta['annotations']['readonly'] ?? null ) || true === ( $meta['annotations']['destructive'] ?? null ) || 'read' !== ( $meta['npcink']['risk_level'] ?? null ) || ! is_array( $spec ) || 'report_v1' !== ( $spec['format'] ?? null ) || ! is_string( $spec['title'] ?? null ) || ! is_array( $spec['arguments'] ?? null ) || ! is_array( $spec['sections'] ?? null ) || true !== rest_validate_value_from_schema( $spec['arguments'], $ability->get_input_schema(), 'arguments' ) ) {
			return null;
		}
		return array( $ability, $spec );
	}

	public static function available(): bool {
		if ( ! current_user_can( 'manage_options' ) ) {
			return false;
		}
		try {
			$specification = self::specification();
			return null !== $specification && true === $specification[0]->check_permissions( $specification[1]['arguments'] );
		} catch ( \Throwable $e ) {
			return false;
		}
	}

	public static function matches( string $question ): bool {
		return 1 === preg_match( '/\A(?:(?:show |view )?full site diagnostics|(?:查看(?:本站)?)?完整站点诊断|查看站点运维详情)[\s?？。!！]*\z/iu', $question );
	}

	/** @return array<string,mixed>|WP_Error */
	public static function answer() {
		try {
			$specification = self::specification();
			if ( null === $specification ) {
				return self::unavailable();
			}
			list( $ability, $spec ) = $specification;
			if ( true !== $ability->check_permissions( $spec['arguments'] ) ) {
				return new WP_Error( 'npcink_toolbox_ask_forbidden', __( 'Administrator permission required.', 'npcink-workflow-toolbox' ), array( 'status' => 403 ) );
			}
			$result = $ability->execute( $spec['arguments'] );
			if ( ! is_array( $result ) || true !== rest_validate_value_from_schema( $result, $ability->get_output_schema(), 'result' ) ) {
				return self::unavailable();
			}
		} catch ( \Throwable $e ) {
			return self::unavailable();
		}

		$sections = self::sections( $spec['sections'], $result );
		if ( ! $sections ) {
			return self::unavailable();
		}
		$observed = $result['observed_at'] ?? $result['generated_at'] ?? null;
		$time     = Insight_Pack_Answer_Guidance::sample_time_line( is_string( $observed ) ? preg_replace( '/Z\z/', '+00:00', $observed ) : null );
		$title    = sanitize_text_field( $spec['title'] );
		return array(
			'action'       => 'local_environment',
			'message'      => implode( "\n\n", array_filter( array_merge( array( $title, $time ), array_map( static fn( array $part ): string => $part['title'] . ( '' !== $part['summary'] ? ': ' . $part['summary'] : '' ), $sections ) ) ) ),
			'run_id'       => '',
			'local_report' => array(
				'title'       => $title,
				'sample_time' => $time,
				'sections'    => $sections,
			),
		);
	}

	private static function sections( array $specs, array $result ): array {
		$sections = array();
		foreach ( array_slice( $specs, 0, 8, true ) as $key => $spec ) {
			$data = $result[ $key ] ?? null;
			if ( ! is_array( $data ) || ! is_array( $spec ) || ! is_string( $spec['title'] ?? null ) ) {
				continue;
			}
			$fields  = array();
			$summary = array();
			foreach ( array_slice( (array) ( $spec['fields'] ?? array() ), 0, 24, true ) as $field => $label ) {
				$value    = $data[ $field ] ?? null;
				$fields[] = array( $label, $value );
				if ( count( $summary ) < 2 && is_scalar( $value ) ) {
					$summary[] = self::cell( $label ) . ': ' . self::cell( $value );
				}
			}
			$tables = array();
			if ( $fields ) {
				$tables[] = self::table( array( __( 'Item', 'npcink-workflow-toolbox' ), __( 'Value', 'npcink-workflow-toolbox' ) ), $fields );
			}
			$columns = array_slice( (array) ( $spec['columns'] ?? array() ), 0, 8, true );
			$items   = $data[ $spec['rows'] ?? '' ] ?? null;
			$rows    = array();
			if ( $columns && is_array( $items ) ) {
				$time_columns = array_intersect_key( (array) ( $spec['site_time_columns'] ?? array() ), $columns );
				foreach ( array_slice( $items, 0, 50 ) as $item ) {
					if ( is_array( $item ) ) {
						$rows[] = array_map( static fn( $field ) => isset( $time_columns[ $field ] ) ? self::site_time( $item[ $field ] ?? null ) : ( $item[ $field ] ?? null ), array_keys( $columns ) );
					}
				}
				if ( $rows ) {
					$tables[] = self::table( array_replace( $columns, $time_columns ), $rows );
				}
			}
			if ( $tables ) {
				$sections[] = array(
					'title'   => sanitize_text_field( $spec['title'] ),
					'summary' => implode( ' · ', $summary ),
					'answer'  => implode( "\n\n", $tables ),
				);
			}
		}
		return $sections;
	}

	private static function site_time( $value ): ?string {
		if ( ! is_string( $value ) || ! preg_match( '/\A\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}\z/', $value ) ) {
			return null;
		}
		$format = 'Y-m-d H:i:s';
		$utc    = \DateTimeImmutable::createFromFormat( '!' . $format, $value, new \DateTimeZone( 'UTC' ) );
		if ( false === $utc || $utc->format( $format ) !== $value ) {
			return null;
		}
		$local = wp_date( $format . ' (\U\T\CP)', $utc->getTimestamp() );
		return is_string( $local ) ? $local : null;
	}

	private static function table( array $columns, array $rows ): string {
		$lines = array( self::row( $columns ), self::row( array_fill( 0, count( $columns ), '---' ) ) );
		foreach ( $rows as $row ) {
			$lines[] = self::row( $row );
		}
		return implode( "\n", $lines );
	}

	private static function row( array $cells ): string {
		return '| ' . implode( ' | ', array_map( array( self::class, 'cell' ), $cells ) ) . ' |';
	}

	private static function cell( $value ): string {
		if ( is_bool( $value ) ) {
			return $value ? __( 'Yes', 'npcink-workflow-toolbox' ) : __( 'No', 'npcink-workflow-toolbox' );
		}
		if ( is_float( $value ) ) {
			return number_format_i18n( $value, 2 );
		}
		if ( ! is_scalar( $value ) || '' === $value ) {
			return '—';
		}
		return str_replace( array( '\\', '|', '`', '[', ']', '*' ), array( '\\\\', '\\|', "'", '(', ')', '' ), sanitize_text_field( (string) $value ) );
	}

	public static function unavailable(): WP_Error {
		return new WP_Error( 'npcink_toolbox_ask_read_unavailable', __( 'The selected site information is unavailable.', 'npcink-workflow-toolbox' ), array( 'status' => 503 ) );
	}
}
