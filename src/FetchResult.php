<?php
/**
 * @package A11yBaseline
 */

namespace A11yBaseline;

final class FetchResult {

	/** @var int */
	public $status;

	/** @var string */
	public $contentType;

	/** @var string */
	public $body;

	public function __construct( int $status, string $content_type, string $body ) {
		$this->status      = $status;
		$this->contentType = $content_type;
		$this->body        = $body;
	}

	public function isHtml(): bool {
		return 0 === stripos( trim( $this->contentType ), 'text/html' );
	}
}
