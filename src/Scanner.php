<?php
/**
 * Runs all rules against an HTML document.
 *
 * @package A11yBaseline
 */

namespace A11yBaseline;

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
	 * @return Rules\Rule[]
	 */
	public static function defaultRules(): array {
		return array(
			new Rules\HtmlLang(),
			new Rules\ImgAlt(),
			new Rules\LinkName(),
			new Rules\ButtonName(),
			new Rules\FormLabel(),
			new Rules\HeadingOrder(),
			new Rules\DuplicateId(),
			new Rules\FrameTitle(),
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
