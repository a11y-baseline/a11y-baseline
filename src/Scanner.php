<?php
/**
 * Runs all rules against an HTML document.
 *
 * @package A11yBaseline
 */

namespace A11yBaseline;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use A11yBaseline\Rules;

final class Scanner {

	/** @var Rules\Rule[] */
	private $rules;

	/**
	 * @param Rules\Rule[]|null $rules Defaults to all built-in rules.
	 */
	public function __construct( ?array $rules = null ) {
		$this->rules = $rules ?? self::defaultRules();
	}

	/**
	 * @param string[] $skip Rule ids to leave out.
	 * @return Rules\Rule[]
	 * @throws \InvalidArgumentException When a rule id in $skip does not exist.
	 */
	public static function defaultRules( array $skip = array() ): array {
		$rules   = array(
			new Rules\HtmlLang(),
			new Rules\ImgAlt(),
			new Rules\LinkName(),
			new Rules\ButtonName(),
			new Rules\FormLabel(),
			new Rules\HeadingOrder(),
			new Rules\DuplicateId(),
			new Rules\FrameTitle(),
		);
		$ids     = array_map(
			static function ( Rules\Rule $rule ): string {
				return $rule->id();
			},
			$rules
		);
		$unknown = array_diff( $skip, $ids );
		if ( array() !== $unknown ) {
			// Shown by WP_CLI::error() on the command line, never in HTML.
			throw new \InvalidArgumentException( sprintf( 'Unknown rule: %s. Known rules: %s.', implode( ', ', $unknown ), implode( ', ', $ids ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
		}
		return array_values(
			array_filter(
				$rules,
				static function ( Rules\Rule $rule ) use ( $skip ): bool {
					return ! in_array( $rule->id(), $skip, true );
				}
			)
		);
	}

	/**
	 * @return Issue[]
	 */
	public function scan( string $html, string $path ): array {
		$page   = new Page( $html, $path );
		$issues = array();
		foreach ( $this->rules as $rule ) {
			foreach ( $rule->check( $page ) as $issue ) {
				$issues[] = $issue;
			}
		}
		return $issues;
	}
}
