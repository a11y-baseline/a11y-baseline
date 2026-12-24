<?php
/**
 * @package A11yBaseline
 */

namespace A11yBaseline;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

interface Fetcher {

	public function fetch( string $url ): FetchResult;
}
