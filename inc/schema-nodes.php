<?php
/**
 * schema.org structured data: the node builders (ids, references, the site, the Bible, books, authors,
 * notes, terms and post lists) that tbe_ld_graph() in inc/schema.php puts together. Split from
 * inc/schema.php in 0.10.38.
 *
 * @package tbe-child
 */

defined( 'ABSPATH' ) || exit;

/** A reference to a node defined elsewhere in the same graph. */
function tbe_ld_ref( string $id ): array {
	return array( '@id' => $id );
}

function tbe_ld_text( string $html ): string {
	return trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( $html ) ) );
}

/** Canonical URL of the page being viewed. */
function tbe_ld_current_url(): string {
	global $wp;
	$path = isset( $wp->request ) ? (string) $wp->request : '';
	return trailingslashit( home_url( '/' . $path ) );
}

/* Shared nodes ------------------------------------------------------------ */

function tbe_ld_org_id(): string {
	return home_url( '/#organization' );
}

function tbe_ld_site_id(): string {
	return home_url( '/#website' );
}

function tbe_ld_crossway_id(): string {
	return home_url( '/#crossway' );
}

function tbe_ld_bible_id(): string {
	return home_url( '/bible/#bible' );
}

function tbe_ld_book_id( string $slug ): string {
	return home_url( '/bible/' . $slug . '/#book' );
}

function tbe_ld_chapter_id( string $slug, int $chapter ): string {
	return TBE_Bible::url( $slug, $chapter ) . '#chapter';
}

/** The CNTR transcriptions behind the manuscripts pages, as a Dataset node. */
function tbe_ld_cntr_node(): array {
	return array(
		'@type'      => 'Dataset',
		'@id'        => home_url( '/#cntr-data' ),
		'name'       => 'CNTR Electronic Transcriptions of the early Greek New Testament manuscripts',
		'url'        => 'https://github.com/Center-for-New-Testament-Restoration/transcriptions',
		'license'    => 'https://creativecommons.org/licenses/by-sa/4.0/',
		'creator'    => array(
			'@type' => 'Organization',
			'name'  => 'Center for New Testament Restoration',
			'url'   => 'https://greekcntr.org/',
		),
		'inLanguage' => 'grc',
	);
}

function tbe_ld_terms_set_id(): string {
	return home_url( '/glossary/#terms' );
}

function tbe_ld_site_nodes(): array {
	$nodes   = array();
	$nodes[] = array(
		'@type' => 'Organization',
		'@id'   => tbe_ld_org_id(),
		'name'  => get_bloginfo( 'name' ),
		'url'   => home_url( '/' ),
	);
	// The brand images, versioned like the head tags (tbe_brand_url()), and left out while a file is missing.
	$logo  = function_exists( 'tbe_brand_url' ) ? tbe_brand_url( 'icon-512.png' ) : '';
	$image = function_exists( 'tbe_brand_url' ) ? tbe_brand_url( 'social-preview.png' ) : '';
	if ( '' !== $logo ) {
		$nodes[0]['logo'] = array(
			'@type'      => 'ImageObject',
			'url'        => $logo,
			'width'      => 512,
			'height'     => 512,
			'contentUrl' => $logo,
		);
	}
	if ( '' !== $image ) {
		$nodes[0]['image'] = $image;
	}
	$nodes[] = array(
		'@type'               => 'WebSite',
		'@id'                 => tbe_ld_site_id(),
		'url'                 => home_url( '/' ),
		'name'                => get_bloginfo( 'name' ),
		'description'         => (string) tbe_setting( 'tagline' ),
		'inLanguage'          => 'en',
		'publisher'           => tbe_ld_ref( tbe_ld_org_id() ),
		'isAccessibleForFree' => true,
		'potentialAction'     => array(
			'@type'       => 'SearchAction',
			'target'      => array(
				'@type'       => 'EntryPoint',
				'urlTemplate' => home_url( '/bible/search/?q={search_term_string}' ),
			),
			'query-input' => 'required name=search_term_string',
		),
	);
	$nodes[] = array(
		'@type' => 'Organization',
		'@id'   => tbe_ld_crossway_id(),
		'name'  => 'Crossway',
		'url'   => 'https://www.crossway.org/',
	);
	return $nodes;
}

/** Header, footer and the main navigation links, as parts of every page. */
function tbe_ld_chrome_nodes( string $page_id ): array {
	$links = array(
		array( 'The Books', home_url( '/bible/' ) ),
		array( 'Interlinear', home_url( '/bible/interlinear/' ) ),
		array( 'Commentary', home_url( '/commentary/' ) ),
		array( 'Index', home_url( '/glossary/' ) ),
	);
	$nodes = array();
	$parts = array();
	foreach ( $links as $i => $link ) {
		$id      = $page_id . '-nav-' . ( $i + 1 );
		$nodes[] = array(
			'@type'    => 'SiteNavigationElement',
			'@id'      => $id,
			'name'     => $link[0],
			'url'      => $link[1],
			'position' => $i + 1,
		);
		$parts[] = tbe_ld_ref( $id );
	}
	$nodes[] = array(
		'@type'       => 'WPHeader',
		'@id'         => $page_id . '-header',
		'cssSelector' => '.tbe-header',
		'hasPart'     => $parts,
	);
	$nodes[] = array(
		'@type'           => 'WPFooter',
		'@id'             => $page_id . '-footer',
		'cssSelector'     => '.tbe-footer',
		'copyrightNotice' => tbe_ld_text( (string) tbe_setting( 'copyright' ) ),
	);
	return $nodes;
}

/** BreadcrumbList from [ [name, url], ... ]. */
function tbe_ld_breadcrumb( string $page_id, array $trail ): array {
	$items = array();
	foreach ( $trail as $i => $step ) {
		$items[] = array(
			'@type'    => 'ListItem',
			'position' => $i + 1,
			'name'     => $step[0],
			'item'     => array(
				'@type' => 'WebPage',
				'@id'   => $step[1],
				'name'  => $step[0],
			),
		);
	}
	return array(
		'@type'           => 'BreadcrumbList',
		'@id'             => $page_id . '-breadcrumb',
		'itemListElement' => $items,
	);
}

/* Bible nodes ------------------------------------------------------------- */

function tbe_ld_bible_node( bool $with_books = false ): array {
	$books = array();
	if ( $with_books ) {
		foreach ( TBE_Bible::books() as $slug => $unused ) {
			$books[] = tbe_ld_ref( tbe_ld_book_id( $slug ) );
		}
	}
	$node = array(
		'@type'               => 'Book',
		'@id'                 => tbe_ld_bible_id(),
		'name'                => 'The Holy Bible, English Standard Version',
		'alternateName'       => 'ESV',
		'url'                 => home_url( '/bible/' ),
		'inLanguage'          => 'en',
		'genre'               => 'Religious text',
		'publisher'           => tbe_ld_ref( tbe_ld_crossway_id() ),
		'copyrightHolder'     => tbe_ld_ref( tbe_ld_crossway_id() ),
		'copyrightYear'       => 2001,
		'copyrightNotice'     => tbe_ld_text( (string) tbe_setting( 'copyright' ) ),
		'isAccessibleForFree' => true,
		'numberOfPages'       => TBE_Bible::total_chapters(),
	);
	if ( $books ) {
		$node['hasPart'] = $books;
	}
	return $node;
}

function tbe_ld_book_node( array $book, bool $with_chapters = false ): array {
	$node   = array(
		'@type'         => 'Book',
		'@id'           => tbe_ld_book_id( $book['slug'] ),
		'name'          => $book['name'],
		'url'           => TBE_Bible::url( $book['slug'] ),
		'position'      => (int) $book['order'],
		'inLanguage'    => 'en',
		'genre'         => 'OT' === $book['testament'] ? 'Old Testament' : 'New Testament',
		'isPartOf'      => tbe_ld_ref( tbe_ld_bible_id() ),
		'numberOfPages' => (int) $book['chapters'],
	);
	$jewish = TBE_Bible::jewish_name( $book['slug'] );
	if ( $jewish ) {
		$node['alternateName'] = $jewish['tr'];
	}
	if ( $with_chapters ) {
		$chapters = array();
		for ( $i = 1; $i <= $book['chapters']; $i++ ) {
			$chapters[] = array(
				'@type'    => 'Chapter',
				'@id'      => tbe_ld_chapter_id( $book['slug'], $i ),
				'name'     => TBE_Bible::label( $book['slug'], $i ),
				'url'      => TBE_Bible::url( $book['slug'], $i ),
				'position' => $i,
				'isPartOf' => tbe_ld_ref( tbe_ld_book_id( $book['slug'] ) ),
			);
		}
		$node['hasPart'] = array_map( static fn( $c ) => tbe_ld_ref( $c['@id'] ), $chapters );
		return array( $node, $chapters );
	}
	return array( $node, array() );
}

/**
 * The author of an entry: a reference to the one author Person. The owner
 * ruled on 4 November 2026 that the structured data names him as the author
 * of every entry, whoever the WordPress user is; nothing visible changes.
 *
 * @param int $user_id WordPress user, kept for callers; no longer read.
 */
function tbe_ld_person( int $user_id ): array {
	return tbe_ld_ref( tbe_ld_author_id() );
}

function tbe_ld_author_id(): string {
	return home_url( '/#author' );
}

/** The author Person: Mohd Elfie Nieshaem Juferi, at https://menj.bio. */
function tbe_ld_author_node(): array {
	return array(
		'@type'  => 'Person',
		'@id'    => tbe_ld_author_id(),
		'name'   => 'Mohd Elfie Nieshaem Juferi',
		'url'    => 'https://menj.bio',
		'sameAs' => array( 'https://menj.bio' ),
	);
}

/**
 * One author across the graph: every author value points to the author
 * Person, every article and page node without one gets that reference, and
 * the Person is added once. The publisher stays the site.
 *
 * @param array $nodes Top-level nodes.
 * @return array
 */
function tbe_ld_one_author( array $nodes ): array {
	$id    = tbe_ld_author_id();
	$walk  = static function ( $n ) use ( &$walk, $id ) {
		if ( ! is_array( $n ) ) {
			return $n;
		}
		foreach ( $n as $k => $v ) {
			if ( 'author' === $k ) {
				$n[ $k ] = tbe_ld_ref( $id );
			} elseif ( is_array( $v ) ) {
				$n[ $k ] = $walk( $v );
			}
		}
		return $n;
	};
	$types = array( 'Article', 'BlogPosting', 'WebPage', 'AboutPage', 'CollectionPage', 'ItemPage', 'SearchResultsPage', 'FAQPage', 'ProfilePage', 'ContactPage' );
	$have  = false;
	foreach ( $nodes as $i => $node ) {
		if ( ! is_array( $node ) ) {
			continue;
		}
		if ( ( $node['@id'] ?? '' ) === $id ) {
			$nodes[ $i ] = array_merge( $node, tbe_ld_author_node() );
			$have        = true;
			continue;
		}
		$node = $walk( $node );
		if ( array_intersect( (array) ( $node['@type'] ?? array() ), $types ) && empty( $node['author'] ) ) {
			$node['author'] = tbe_ld_ref( $id );
		}
		$nodes[ $i ] = $node;
	}
	if ( ! $have ) {
		$nodes[] = tbe_ld_author_node();
	}
	return array_values( $nodes );
}

/** Commentary entry as an Article, with its variants table, Qur'an citations and glossary mentions. */
function tbe_ld_note_nodes( WP_Post $entry, ?string $about_chapter_url = null ): array {
	$id      = get_permalink( $entry ) . '#article';
	$book    = (string) get_post_meta( $entry->ID, 'tbe_book', true );
	$chapter = (int) get_post_meta( $entry->ID, 'tbe_chapter', true );
	$vs      = (int) get_post_meta( $entry->ID, 'tbe_vstart', true );
	$ve      = max( $vs, (int) get_post_meta( $entry->ID, 'tbe_vend', true ) );
	$extra   = array();

	$about = array();
	if ( $book && $chapter && $vs ) {
		$base = TBE_Bible::url( $book, $chapter );
		for ( $v = $vs; $v <= min( $ve, $vs + 40 ); $v++ ) {
			$about[] = tbe_ld_ref( $base . '#v' . $v );
		}
	} elseif ( $book && $chapter ) {
		$about[] = tbe_ld_ref( tbe_ld_chapter_id( $book, $chapter ) );
	} elseif ( $book ) {
		$about[] = tbe_ld_ref( tbe_ld_book_id( $book ) );
	}

	$sections = array();
	$terms    = get_the_terms( $entry, 'tbe_section' );
	if ( is_array( $terms ) ) {
		foreach ( $terms as $term ) {
			$sections[] = $term->name;
		}
	}
	$themes      = array();
	$theme_terms = get_the_terms( $entry, 'post_tag' );
	if ( is_array( $theme_terms ) ) {
		foreach ( $theme_terms as $term ) {
			$themes[] = $term->name;
		}
	}

	$article = array(
		'@type'               => 'Article',
		'@id'                 => $id,
		'url'                 => get_permalink( $entry ),
		'mainEntityOfPage'    => get_permalink( $entry ),
		'headline'            => get_the_title( $entry ),
		'inLanguage'          => 'en',
		'datePublished'       => get_post_time( 'c', true, $entry ),
		'dateModified'        => get_post_modified_time( 'c', true, $entry ),
		'author'              => tbe_ld_person( (int) $entry->post_author ),
		'publisher'           => tbe_ld_ref( tbe_ld_org_id() ),
		'isAccessibleForFree' => true,
	);
	if ( $about ) {
		$article['about'] = $about;
	}
	if ( $sections ) {
		$article['articleSection'] = $sections;
	}
	if ( $themes ) {
		$article['keywords'] = implode( ', ', $themes );
	}
	if ( '' !== trim( (string) $entry->post_excerpt ) ) {
		$article['abstract'] = tbe_ld_text( $entry->post_excerpt );
	}
	if ( $about_chapter_url ) {
		$article['isPartOf'] = tbe_ld_ref( $about_chapter_url );
	}

	// Qur'an cross-references as citations.
	$citations = array();
	foreach ( tbe_get_quran_refs( $entry->ID ) as $row ) {
		$ref = tbe_parse_quran_ref( (string) $row['ref'] );
		if ( $ref ) {
			$citations[] = array(
				'@type'    => 'CreativeWork',
				'name'     => tbe_quran_label( $ref ),
				'url'      => tbe_quran_url( $ref ),
				'isPartOf' => array(
					'@type' => 'Book',
					'name'  => 'The Qur\'an',
				),
			);
		}
	}
	// The entry's footnotes, shown in its notes and sources block, as citations too (0.10.8).
	if ( function_exists( 'tbe_article_footnotes' ) ) {
		foreach ( tbe_article_footnotes( $entry->ID ) as $note ) {
			$cite = array(
				'@type' => 'CreativeWork',
				'name'  => $note['text'],
			);
			if ( '' !== $note['url'] ) {
				$cite['url'] = $note['url'];
			}
			$citations[] = $cite;
		}
	}
	if ( $citations ) {
		$article['citation'] = $citations;
	}

	// Variants table.
	if ( tbe_get_variants( $entry->ID ) ) {
		$table_id           = $id . '-variants';
		$extra[]            = array(
			'@type'       => 'Table',
			'@id'         => $table_id,
			'name'        => 'Textual variants',
			'cssSelector' => '#note-' . $entry->ID . ' .tbe-table, .single-tbe_commentary .tbe-table',
			'isPartOf'    => tbe_ld_ref( $id ),
		);
		$article['hasPart'] = array( tbe_ld_ref( $table_id ) );
	}

	// Glossary terms mentioned in the note.
	$mentions = array();
	$html     = function_exists( 'tbe_entry_html' ) ? tbe_entry_html( $entry ) : '';
	if ( '' !== $html && preg_match_all( '/class="tbe-term" href="([^"]+)"/', $html, $found ) ) {
		foreach ( array_unique( $found[1] ) as $url ) {
			$mentions[] = tbe_ld_ref( $url . '#term' );
		}
	}
	if ( $mentions ) {
		$article['mentions'] = $mentions;
	}

	array_unshift( $extra, $article );
	return $extra;
}

function tbe_ld_term_node( array $term ): array {
	$node = array(
		'@type'            => 'DefinedTerm',
		'@id'              => $term['url'] . '#term',
		'name'             => $term['title'],
		'description'      => $term['tip'],
		'url'              => $term['url'],
		'inDefinedTermSet' => tbe_ld_ref( tbe_ld_terms_set_id() ),
	);
	$alt  = array_values( array_diff( $term['names'], array( $term['title'] ) ) );
	if ( $alt ) {
		$node['alternateName'] = $alt;
	}
	return $node;
}


/** The language code of a further book's original language as data/further/ names it ("Greek" grc), or "und". */
function tbe_ld_language_code( string $language ): string {
	$codes = array(
		'greek'    => 'grc',
		"ge'ez"    => 'gez',
		'hebrew'   => 'he',
		'latin'    => 'la',
		'aramaic'  => 'arc',
		'syriac'   => 'syc',
		'coptic'   => 'cop',
		'armenian' => 'hy',
	);
	$first = strtolower( trim( (string) preg_split( '/\s+(?:and|or)\s+|,/', $language )[0] ) );
	return $codes[ $first ] ?? 'und';
}
