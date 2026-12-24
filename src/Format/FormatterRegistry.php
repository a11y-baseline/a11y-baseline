<?php
/**
 * Output formats for `wp a11y scan`: the built-in ones plus Formatters added by other plugins.
 *
 * @package A11yBaseline
 * @since   0.2.0
 */

namespace A11yBaseline\Format;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class FormatterRegistry {

	/** Formats rendered by WP-CLI itself. They cannot be replaced. */
	const BUILT_IN = array( 'table', 'json', 'count' );

	/** @var array<string,Formatter> */
	private $formatters = array();

	/** @var string[] */
	private $rejected = array();

	/**
	 * @param array<mixed> $formatters Usually the value of the `a11y_baseline_formatters` filter; invalid entries are skipped.
	 */
	public function __construct( array $formatters ) {
		foreach ( $formatters as $key => $formatter ) {
			if ( ! $formatter instanceof Formatter ) {
				$this->rejected[] = sprintf( 'Ignored formatter "%s": it does not implement %s.', $key, Formatter::class );
				continue;
			}
			$id = $formatter->id();
			if ( 1 !== preg_match( '/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $id ) ) {
				$this->rejected[] = sprintf( 'Ignored formatter "%s": an id may contain only lowercase letters, digits and hyphens.', $id );
				continue;
			}
			if ( in_array( $id, self::BUILT_IN, true ) ) {
				$this->rejected[] = sprintf( 'Format "%s" is built in and cannot be replaced.', $id );
				continue;
			}
			if ( isset( $this->formatters[ $id ] ) ) {
				$this->rejected[] = sprintf( 'Format "%s" is already registered.', $id );
				continue;
			}
			$this->formatters[ $id ] = $formatter;
		}
		ksort( $this->formatters );
	}

	/**
	 * @return string[] Built-in ids first, then registered ids in alphabetical order.
	 */
	public function ids(): array {
		return array_merge( self::BUILT_IN, array_keys( $this->formatters ) );
	}

	public function has( string $id ): bool {
		return $this->isBuiltIn( $id ) || isset( $this->formatters[ $id ] );
	}

	public function isBuiltIn( string $id ): bool {
		return in_array( $id, self::BUILT_IN, true );
	}

	/**
	 * The registered Formatter, or null for built-in and unknown formats.
	 */
	public function get( string $id ): ?Formatter {
		return $this->formatters[ $id ] ?? null;
	}

	/**
	 * @return string[] Why entries were skipped, for display as warnings.
	 */
	public function rejected(): array {
		return $this->rejected;
	}
}
