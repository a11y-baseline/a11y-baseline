<?php
/**
 * Parses `--report=<format>:<file>[,<format>:<file>...]`: extra report files written from one scan.
 *
 * @package A11yBaseline
 * @since   0.2.0
 */

namespace A11yBaseline\Format;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ReportTargets {

	/**
	 * @return array<string,string> Format id => file path, in the order given.
	 * @throws \InvalidArgumentException On bad syntax, an unknown or duplicate format. Shown by WP_CLI::error().
	 */
	public static function parse( string $value, FormatterRegistry $registry ): array {
		$writable = array_values(
			array_filter(
				$registry->ids(),
				static function ( string $id ) use ( $registry ): bool {
					return 'json' === $id || null !== $registry->get( $id );
				}
			)
		);
		sort( $writable );

		$targets = array();
		foreach ( array_filter( array_map( 'trim', explode( ',', $value ) ) ) as $pair ) {
			$parts = explode( ':', $pair, 2 );
			if ( 2 !== count( $parts ) || '' === trim( $parts[0] ) || '' === trim( $parts[1] ) ) {
				throw new \InvalidArgumentException( sprintf( 'Use --report=<format>:<file>, e.g. junit:junit.xml. Got "%s".', $pair ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
			}
			$format = trim( $parts[0] );
			if ( ! in_array( $format, $writable, true ) ) {
				throw new \InvalidArgumentException( sprintf( 'Unknown report format "%s". Formats that can be written to a file: %s.', $format, implode( ', ', $writable ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
			}
			if ( isset( $targets[ $format ] ) ) {
				throw new \InvalidArgumentException( sprintf( 'Report format "%s" is listed twice.', $format ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
			}
			$targets[ $format ] = trim( $parts[1] );
		}
		return $targets;
	}
}
