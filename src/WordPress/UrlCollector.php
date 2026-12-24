<?php
/**
 * Collects public URLs to scan from the WordPress database.
 *
 * @package A11yBaseline
 */

namespace A11yBaseline\WordPress;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class UrlCollector {

	/**
	 * @param string[] $post_types
	 * @return string[]
	 */
	public function collect( array $post_types, int $limit ): array {
		$urls = array( home_url( '/' ) );

		$ids = get_posts(
			array(
				'post_type'        => $post_types,
				'post_status'      => 'publish',
				'has_password'     => false,
				'posts_per_page'   => max( 0, $limit - 1 ),
				'orderby'          => 'modified',
				'order'            => 'DESC',
				'fields'           => 'ids',
				'no_found_rows'    => true,
				'suppress_filters' => false,
			)
		);

		foreach ( $ids as $id ) {
			$permalink = get_permalink( $id );
			if ( is_string( $permalink ) && '' !== $permalink ) {
				$urls[] = $permalink;
			}
		}

		return array_slice( array_values( array_unique( $urls ) ), 0, max( 1, $limit ) );
	}
}
