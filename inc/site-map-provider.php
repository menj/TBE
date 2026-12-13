<?php
/**
 * The theme's own pages as a provider of WordPress's sitemaps (0.10.40), used while no SEO plugin serves its
 * own sitemap: /wp-sitemap-tbe-bible-1.xml and the rest, one subtype per part of tbe_sitemap_parts(). Loaded by
 * inc/site-map.php once WordPress's sitemap classes exist.
 *
 * @package tbe-child
 */

defined( 'ABSPATH' ) || exit;

/** The theme's pages, by part. */
final class TBE_Sitemap_Provider extends WP_Sitemaps_Provider {

	/** Addresses in one file. */
	private const PER_PAGE = 2000;

	public function __construct() {
		$this->name        = 'tbe';
		$this->object_type = 'tbe';
	}

	/** One subtype per part. */
	public function get_object_subtypes() {
		$out = array();
		foreach ( tbe_sitemap_parts() as $key => $label ) {
			$out[ $key ] = (object) array(
				'name'  => $key,
				'label' => $label,
			);
		}
		return $out;
	}

	/**
	 * The addresses of one page of a part.
	 *
	 * @param int    $page_num       Page, from 1.
	 * @param string $object_subtype Part.
	 */
	public function get_url_list( $page_num, $object_subtype = '' ) {
		$urls = array_slice( tbe_sitemap_urls( (string) $object_subtype ), ( max( 1, (int) $page_num ) - 1 ) * self::PER_PAGE, self::PER_PAGE );
		return array_map(
			static function ( $url ) {
				return array( 'loc' => $url );
			},
			$urls
		);
	}

	/**
	 * How many pages a part takes.
	 *
	 * @param string $object_subtype Part.
	 */
	public function get_max_num_pages( $object_subtype = '' ) {
		return (int) ceil( count( tbe_sitemap_urls( (string) $object_subtype ) ) / self::PER_PAGE );
	}
}
