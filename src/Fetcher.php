<?php
/**
 * @package A11yBaseline
 */

namespace A11yBaseline;

interface Fetcher {

	public function fetch( string $url ): FetchResult;
}
