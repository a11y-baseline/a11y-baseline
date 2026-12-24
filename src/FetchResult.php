<?php
/**
 * @package A11yBaseline
 */

namespace A11yBaseline;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class FetchResult {

	/** @var int */
	public $status;

	/** @var string */
	public $contentType;

	/** @var string */
	public $body;

	/** @var string Transport error (DNS, TLS, refused connection); empty when a response arrived. */
	public $error;

	public function __construct( int $status, string $content_type, string $body, string $error = '' ) {
		$this->status      = $status;
		$this->contentType = $content_type;
		$this->body        = $body;
		$this->error       = $error;
	}

	public function isHtml(): bool {
		return 0 === stripos( trim( $this->contentType ), 'text/html' );
	}
}
