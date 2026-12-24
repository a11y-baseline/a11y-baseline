<?php
/**
 * A single accessibility issue found on a page.
 *
 * @package A11yBaseline
 */

namespace A11yBaseline;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Issue {

	/** @var string Rule identifier, e.g. "img-alt". */
	public $rule;

	/** @var string URL path (and query) of the scanned page. Host-independent so baselines are portable. */
	public $path;

	/** @var string Opening tag of the offending element. */
	public $snippet;

	/** @var string Human-readable explanation. */
	public $message;

	public function __construct( string $rule, string $path, string $snippet, string $message ) {
		$this->rule    = $rule;
		$this->path    = $path;
		$this->snippet = $snippet;
		$this->message = $message;
	}

	/**
	 * Stable identity used for baseline comparison. Whitespace differences are ignored.
	 */
	public function fingerprint(): string {
		$snippet = trim( (string) preg_replace( '/\s+/', ' ', $this->snippet ) );
		return sha1( $this->rule . "\0" . $this->path . "\0" . $snippet );
	}

	/**
	 * @return array{rule:string,path:string,snippet:string,message:string}
	 */
	public function toArray(): array {
		return array(
			'rule'    => $this->rule,
			'path'    => $this->path,
			'snippet' => $this->snippet,
			'message' => $this->message,
		);
	}
}
