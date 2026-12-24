<?php
/**
 * Fetcher backed by the WordPress HTTP API.
 *
 * @package A11yBaseline
 */

namespace A11yBaseline\WordPress;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use A11yBaseline\Fetcher;
use A11yBaseline\FetchResult;

final class WpFetcher implements Fetcher {

	/** @var bool */
	private $verify_ssl;

	public function __construct( bool $verify_ssl = true ) {
		$this->verify_ssl = $verify_ssl;
	}

	public function fetch( string $url ): FetchResult {
		$response = wp_remote_get(
			$url,
			array(
				'timeout'     => 20,
				'redirection' => 3,
				'sslverify'   => $this->verify_ssl,
				'user-agent'  => 'A11yBaseline/' . A11Y_BASELINE_VERSION,
			)
		);
		if ( is_wp_error( $response ) ) {
			return new FetchResult( 0, '', '', (string) $response->get_error_message() );
		}
		return new FetchResult(
			(int) wp_remote_retrieve_response_code( $response ),
			(string) wp_remote_retrieve_header( $response, 'content-type' ),
			(string) wp_remote_retrieve_body( $response )
		);
	}
}
