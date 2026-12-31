<?php
/**
 * Site maps (0.10.40), after Google's SEO Starter Guide: "prepare two sitemaps: one for users, one for search
 * engines".
 *
 * For people: /sitemap/, a page in the theme's own style that lists the whole site by subject: the Bible, the
 * books beyond the 66, the Septuagint, the study tools, the commentary by section, the glossary and the pages.
 *
 * For search engines: the theme's own pages (books, chapters, interlinear chapters, the books beyond the 66, the
 * Septuagint, lexicon entries and the study pages) are not posts, so no sitemap lists them. The theme serves
 * them as /tbe-{part}-sitemap.xml and adds them to the sitemap index that is live: Rank Math's, Yoast SEO's, or
 * WordPress's own (as a sitemap provider). A sitemap shown in a browser uses the theme's stylesheet,
 * /tbe-sitemap.xsl, in place of the plugin's or WordPress's.
 *
 * @package tbe-child
 */

defined( 'ABSPATH' ) || exit;

/** The parts of the theme's own sitemap, in order: key => label. */
function tbe_sitemap_parts(): array {
	return array(
		'bible'      => __( 'The Bible', 'tbe-child' ),
		'further'    => __( 'Books beyond the 66', 'tbe-child' ),
		'septuagint' => __( 'The Septuagint', 'tbe-child' ),
		'lexicon'    => __( 'Lexicon', 'tbe-child' ),
		'study'      => __( 'Study pages', 'tbe-child' ),
		'names'      => __( 'Encyclopedia', 'tbe-child' ),
	);
}

/** The address of one part of the theme's sitemap. */
function tbe_sitemap_part_url( string $part ): string {
	return home_url( '/tbe-' . $part . '-sitemap.xml' );
}

/** The addresses of one part of the theme's sitemap. */
function tbe_sitemap_urls( string $part ): array {
	$urls = array();
	switch ( $part ) {
		case 'bible':
			$urls[] = TBE_Bible::url();
			foreach ( TBE_Bible::books() as $book ) {
				$urls[] = TBE_Bible::url( (string) $book['slug'] );
				for ( $ch = 1; $ch <= (int) $book['chapters']; $ch++ ) {
					$urls[] = TBE_Bible::url( (string) $book['slug'], $ch );
					if ( TBE_Interlinear::available( (string) $book['slug'], $ch ) ) {
						$urls[] = TBE_Interlinear::url( (string) $book['slug'], $ch );
					}
				}
			}
			break;
		case 'further':
			foreach ( TBE_Further::books() as $slug => $book ) {
				$urls[] = TBE_Bible::url( (string) $slug );
				$count  = count( (array) ( $book['chapters'] ?? array() ) );
				for ( $ch = 1; $ch <= $count; $ch++ ) {
					$urls[] = TBE_Bible::url( (string) $slug, $ch );
				}
			}
			break;
		case 'septuagint':
			$urls[] = TBE_Septuagint::url();
			foreach ( TBE_Septuagint::books() as $slug => $book ) {
				$urls[] = TBE_Septuagint::url( (string) $slug );
				for ( $ch = 1; $ch <= (int) ( $book['chapters'] ?? 0 ); $ch++ ) {
					$urls[] = TBE_Septuagint::url( (string) $slug, $ch );
				}
			}
			break;
		case 'lexicon':
			$urls[] = TBE_Lexicon::url();
			$urls[] = home_url( '/lexicon/greek/frequency/' );
			foreach ( array( 'greek', 'hebrew' ) as $lang ) {
				foreach ( array_keys( TBE_Lexicon::letters( $lang ) ) as $letter ) {
					$urls[] = home_url( '/lexicon/' . $lang . '/' . $letter . '/' );
				}
				foreach ( TBE_Lexicon::index( $lang ) as $row ) {
					$urls[] = TBE_Lexicon::url( (string) ( $row[0] ?? '' ) );
				}
			}
			break;
		case 'study':
			$urls[] = home_url( '/sitemap/' );
			$urls[] = home_url( '/bible/interlinear/' );
			$urls[] = home_url( '/bible/index/' );
			$urls[] = TBE_Manuscripts::url();
			$urls[] = home_url( '/manuscripts/hebrew/' );
			foreach ( array_keys( TBE_Manuscripts::passages() ) as $id ) {
				$urls[] = TBE_Manuscripts::url( (string) $id );
			}
			foreach ( array_keys( TBE_Comparisons::all() ) as $id ) {
				$urls[] = TBE_Comparisons::url( (string) $id );
			}
			$urls[] = TBE_Witnesses::url();
			foreach ( TBE_Witnesses::all() as $witness ) {
				$urls[] = TBE_Witnesses::url( (string) $witness['id'] );
			}
			foreach ( array_keys( TBE_Gospel_Tools::narratives() ) as $id ) {
				$urls[] = TBE_Gospels::url( (string) $id );
			}
			$urls[] = TBE_Difficulties::url();
			foreach ( array_keys( TBE_Difficulties::all() ) as $id ) {
				$urls[] = TBE_Difficulties::url( (string) $id );
			}
			$urls[] = TBE_Lost::url();
			foreach ( array_keys( TBE_History::names() ) as $list ) {
				$urls[] = TBE_History::url( $list );
			}
			foreach ( TBE_History::PAGES as $list ) {
				foreach ( array_keys( TBE_History::all( $list ) ) as $id ) {
					$urls[] = TBE_History::url( $list, (string) $id );
				}
			}
			$urls[] = TBE_Prophecies::url();
			foreach ( array_keys( TBE_Prophecies::all() ) as $id ) {
				$urls[] = TBE_Prophecies::url( (string) $id );
			}
			$urls[] = TBE_Gospels::url();
			foreach ( array_keys( TBE_Gospels::passages() ) as $id ) {
				$urls[] = TBE_Gospels::url( (string) $id );
			}
			$urls[] = TBE_Evidence::url();
			foreach ( array_keys( TBE_Evidence::all() ) as $id ) {
				$urls[] = TBE_Evidence::url( (string) $id );
			}
			$urls[] = TBE_Plans::url();
			foreach ( array_keys( TBE_Plans::all() ) as $id ) {
				$urls[] = TBE_Plans::url( (string) $id );
			}
			$urls[] = TBE_Graph::url();
			if ( tbe_api_on() ) {
				$urls[] = tbe_api_docs_url();
			}
			$urls[] = TBE_Atlas::url();
			foreach ( array_keys( TBE_Atlas::journeys() ) as $id ) {
				$urls[] = TBE_Atlas::url( (string) $id );
			}
			$urls[] = TBE_Chronology::url();
			$urls[] = TBE_Genealogy::url();
			foreach ( array_filter( array_map( 'strval', array_keys( TBE_Genealogy::all() ) ), array( 'TBE_Genealogy', 'listed' ) ) as $id ) {
				$urls[] = TBE_Genealogy::url( $id );
			}
			$urls[] = tbe_compare_url();
			$urls[] = TBE_Concordance::url();
			$urls[] = tbe_frequency_url();
			$urls[] = TBE_Questions::url();
			$urls[] = TBE_Words::url();
			foreach ( array_keys( TBE_Words::PAGES ) as $page ) {
				$urls[] = TBE_Words::url( (string) $page );
			}
			if ( TBE_Theology::landing() ) {
				$urls[] = TBE_Theology::url();
			}
			foreach ( array_keys( TBE_Theology::sections() ) as $id ) {
				$urls[] = TBE_Theology::url( (string) $id );
			}
			foreach ( array_keys( TBE_Hubs::all() ) as $hub ) {
				$urls[] = TBE_Hubs::url( (string) $hub );
			}
			foreach ( array_keys( TBE_Hubs::parents() ) as $parent ) {
				foreach ( array_keys( TBE_Hubs::topics( (string) $parent ) ) as $id ) {
					$urls[] = TBE_Hubs::url( (string) $parent, (string) $id );
				}
			}
			$urls[] = tbe_which_bible_url();
			$urls[] = home_url( '/sources/' );
			break;
		case 'names':
			$urls[] = TBE_Encyclopedia::url();
			foreach ( range( 'a', 'z' ) as $letter ) {
				$urls[] = 'x' === $letter ? '' : TBE_Encyclopedia::url( $letter );
			}
			foreach ( TBE_Encyclopedia::index() as $row ) {
				$urls[] = TBE_Encyclopedia::listed( $row ) ? TBE_Encyclopedia::url( (string) $row[0] ) : '';
			}
			break;
	}
	return array_values( array_unique( array_filter( $urls ) ) );
}

/** When the theme's pages last changed: the newest of its data index files and style.css, as W3C time. */
function tbe_sitemap_lastmod(): string {
	$time = (int) @filemtime( TBE_DIR . '/style.css' ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	$hubs = array_map( static fn( $id ) => 'hubs/' . $id . '.json', array_merge( array( 'theological-studies' ), TBE_Theology::IDS, TBE_Hubs::IDS ) );
	foreach ( array_merge( array( 'books.json', 'canons.json', 'lxx/index.json', 'lexicon/g-index.json', 'gospels/words.json', 'evidence/propositions.json', 'difficulties/difficulties.json', 'prophecies/prophecies.json', 'lost/books.json', 'history/councils.json', 'history/creeds.json', 'history/movements.json', 'history/timeline.json', 'history/fathers.json', 'history/authors.json', 'history/canon.json', 'history/second-temple.json', 'manuscripts/passages.json', 'manuscripts/old-testament.json', 'manuscripts/witnesses.json', 'gospels/narratives.json', 'atlas/places.json', 'atlas/journeys.json', 'family.json', 'genealogies.json', 'chronology.json' ), $hubs ) as $file ) {
		$time = max( $time, (int) @filemtime( TBE_DIR . '/data/' . $file ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	}
	return gmdate( 'c', $time ? $time : time() );
}

/** The XML of one part, or of the theme's index of parts ('' as $part). */
function tbe_sitemap_xml( string $part ): string {
	$xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<?xml-stylesheet type="text/xsl" href="' . esc_url( home_url( '/tbe-sitemap.xsl' ) ) . '"?>' . "\n";
	$mod = tbe_sitemap_lastmod();
	if ( '' === $part ) {
		$xml .= '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
		foreach ( array_keys( tbe_sitemap_parts() ) as $key ) {
			$xml .= "\t<sitemap><loc>" . esc_url( tbe_sitemap_part_url( $key ) ) . '</loc><lastmod>' . $mod . "</lastmod></sitemap>\n";
		}
		return $xml . '</sitemapindex>' . "\n";
	}
	$xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
	foreach ( tbe_sitemap_urls( $part ) as $url ) {
		$xml .= "\t<url><loc>" . esc_url( $url ) . "</loc></url>\n";
	}
	return $xml . '</urlset>' . "\n";
}

/** The stylesheet a browser uses to show any sitemap of the site: the theme's colours, a clear table. */
function tbe_sitemap_xsl(): string {
	$site  = esc_html( get_bloginfo( 'name' ) );
	$home  = esc_url( home_url( '/' ) );
	$human = esc_url( home_url( '/sitemap/' ) );
	$intro = esc_html__( 'This list is for search engines. People will find the site map easier to read.', 'tbe-child' );
	$open  = esc_html__( 'Open the site map', 'tbe-child' );
	$index = esc_html__( 'Sitemap index', 'tbe-child' );
	$list  = esc_html__( 'Sitemap', 'tbe-child' );
	$addr  = esc_html__( 'Address', 'tbe-child' );
	$mod   = esc_html__( 'Last changed', 'tbe-child' );
	$files = esc_html__( 'sitemaps', 'tbe-child' );
	$pages = esc_html__( 'addresses', 'tbe-child' );
	// The active colour scheme, as the front end, the login and the update screens have it (0.10.49).
	$colors = array(
		'paper'   => '#f6f1e3',
		'surface' => '#fbf8ee',
		'ink'     => '#1f1a14',
		'muted'   => '#66594a',
		'accent'  => '#6a1b24',
		'gold'    => '#a67c2e',
		'line'    => '#d5c9a8',
	);
	if ( function_exists( 'tbe_active_colors' ) ) {
		foreach ( tbe_active_colors() as $role => $hex ) {
			if ( isset( $colors[ $role ] ) && preg_match( '/^#[0-9a-f]{3,8}$/i', (string) $hex ) ) {
				$colors[ $role ] = (string) $hex;
			}
		}
	}
	$root = '';
	foreach ( $colors as $role => $hex ) {
		$root .= '--' . $role . ':' . $hex . ';';
	}
	return <<<XSL
<?xml version="1.0" encoding="UTF-8"?>
<xsl:stylesheet version="1.0" xmlns:xsl="http://www.w3.org/1999/XSL/Transform" xmlns:s="http://www.sitemaps.org/schemas/sitemap/0.9" exclude-result-prefixes="s">
<xsl:output method="html" encoding="UTF-8" indent="yes"/>
<xsl:template match="/">
<html lang="en">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1"/>
<meta name="robots" content="noindex, follow"/>
<title><xsl:choose><xsl:when test="s:sitemapindex">{$index}</xsl:when><xsl:otherwise>{$list}</xsl:otherwise></xsl:choose> | {$site}</title>
<style>
:root{{$root}color-scheme:light}
*{box-sizing:border-box}
body{margin:0;background:var(--paper);color:var(--ink);font:1.0625rem/1.6 Georgia,"Times New Roman",serif}
.wrap{max-width:60rem;margin:0 auto;padding:clamp(1.5rem,5vw,3rem) 1rem 4rem}
.brand{font:600 .75rem/1 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;letter-spacing:.12em;text-transform:uppercase}
.brand a{color:var(--accent);text-decoration:none}
h1{font-weight:400;font-size:clamp(1.8rem,4vw,2.4rem);margin:.6rem 0 .4rem;text-align:center}
.rule{height:1px;margin:1.2rem auto 1.6rem;max-width:16rem;background:linear-gradient(to right,transparent,var(--gold),transparent)}
.note{background:var(--surface);border:1px solid var(--line);border-radius:10px;padding:.9rem 1.1rem;margin:0 0 1.6rem;color:var(--muted);text-align:center}
.note a{color:var(--accent);font-weight:600}
.count{font:.8rem/1.4 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;color:var(--muted);text-align:center;margin:0 0 .8rem}
table{width:100%;border-collapse:collapse;background:var(--surface);border:1px solid var(--line);border-radius:10px;overflow:hidden}
th{font:600 .72rem/1 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);text-align:left;padding:.8rem 1rem;border-bottom:1px solid var(--line)}
td{padding:.55rem 1rem;border-bottom:1px solid var(--line);vertical-align:top}
tr:last-child td{border-bottom:0}
tr:nth-child(even) td{background:color-mix(in srgb,var(--paper) 45%,var(--surface))}
td a{color:var(--ink);text-decoration:none;word-break:break-all}
td a:hover{color:var(--accent);text-decoration:underline}
th.date{white-space:nowrap}
td.date{font:.85rem/1.6 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;color:var(--muted);white-space:nowrap;width:1%}
@media (max-width:40rem){td.date{display:none}th.date{display:none}}
</style>
</head>
<body>
<div class="wrap">
<p class="brand" style="text-align:center"><a href="{$home}">{$site}</a></p>
<h1><xsl:choose><xsl:when test="s:sitemapindex">{$index}</xsl:when><xsl:otherwise>{$list}</xsl:otherwise></xsl:choose></h1>
<div class="rule"></div>
<p class="note">{$intro} <a href="{$human}">{$open}</a></p>
<xsl:choose>
<xsl:when test="s:sitemapindex">
<p class="count"><xsl:value-of select="count(s:sitemapindex/s:sitemap)"/> {$files}</p>
<table><thead><tr><th>{$list}</th><th class="date">{$mod}</th></tr></thead><tbody>
<xsl:for-each select="s:sitemapindex/s:sitemap"><tr><td><a href="{s:loc}"><xsl:value-of select="s:loc"/></a></td><td class="date"><xsl:value-of select="substring(s:lastmod,1,10)"/></td></tr></xsl:for-each>
</tbody></table>
</xsl:when>
<xsl:otherwise>
<p class="count"><xsl:value-of select="count(s:urlset/s:url)"/> {$pages}</p>
<table><thead><tr><th>{$addr}</th><th class="date">{$mod}</th></tr></thead><tbody>
<xsl:for-each select="s:urlset/s:url"><tr><td><a href="{s:loc}"><xsl:value-of select="s:loc"/></a></td><td class="date"><xsl:value-of select="substring(s:lastmod,1,10)"/></td></tr></xsl:for-each>
</tbody></table>
</xsl:otherwise>
</xsl:choose>
</div>
</body>
</html>
</xsl:template>
</xsl:stylesheet>
XSL;
}

/** Serve the theme's sitemap files and stylesheet, before WordPress or a plugin looks at the address. */
function tbe_sitemap_serve(): void {
	$path = trim( (string) wp_parse_url( (string) ( $_SERVER['REQUEST_URI'] ?? '' ), PHP_URL_PATH ), '/' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- matched against fixed patterns only.
	$home = trim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );
	if ( '' !== $home && str_starts_with( $path . '/', $home . '/' ) ) {
		$path = trim( substr( $path, strlen( $home ) ), '/' );
	}
	$body = null;
	$type = 'application/xml';
	if ( 'tbe-sitemap.xsl' === $path || ( '' !== tbe_plugin_sitemap_url() && preg_match( '/^(main-)?sitemap\.xsl$/', $path ) ) ) {
		$body = tbe_sitemap_xsl();
		$type = 'text/xsl';
	} elseif ( 'tbe-sitemap.xml' === $path ) {
		$body = tbe_sitemap_xml( '' );
	} elseif ( preg_match( '/^tbe-([a-z]+)-sitemap\.xml$/', $path, $m ) && isset( tbe_sitemap_parts()[ $m[1] ] ) ) {
		$body = tbe_sitemap_xml( $m[1] );
	}
	if ( null === $body ) {
		return;
	}
	status_header( 200 );
	header( 'Content-Type: ' . $type . '; charset=UTF-8' );
	header( 'X-Robots-Tag: noindex, follow' );
	echo $body; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- XML built with escaped values.
	exit;
}
add_action( 'parse_request', 'tbe_sitemap_serve', 0 );

/** The theme's parts as entries of a plugin's sitemap index. */
function tbe_sitemap_index_entries(): string {
	$mod = tbe_sitemap_lastmod();
	$xml = '';
	foreach ( array_keys( tbe_sitemap_parts() ) as $key ) {
		$xml .= "\t<sitemap>\n\t\t<loc>" . esc_url( tbe_sitemap_part_url( $key ) ) . "</loc>\n\t\t<lastmod>" . $mod . "</lastmod>\n\t</sitemap>\n";
	}
	return $xml;
}
add_filter(
	'rank_math/sitemap/index',
	static function ( $xml ) {
		return (string) $xml . tbe_sitemap_index_entries();
	},
	11
);
add_filter(
	'wpseo_sitemap_index',
	static function ( $xml ) {
		return (string) $xml . tbe_sitemap_index_entries();
	}
);

// WordPress's own sitemaps: the theme's parts as one provider, and its stylesheet for the browser.
add_action(
	'init',
	static function () {
		if ( ! function_exists( 'wp_register_sitemap_provider' ) || ! class_exists( 'WP_Sitemaps_Provider' ) ) {
			return;
		}
		require_once __DIR__ . '/site-map-provider.php';
		wp_register_sitemap_provider( 'tbe', new TBE_Sitemap_Provider() );
	}
);
add_filter( 'wp_sitemaps_stylesheet_content', 'tbe_sitemap_xsl' );
add_filter( 'wp_sitemaps_stylesheet_index_content', 'tbe_sitemap_xsl' );

/* ---------------------------------------------------------------------------------------------------------
 * The site map for people: /sitemap/.
 * ------------------------------------------------------------------------------------------------------ */

/** A list of links in columns. $links: array of [url, label, note]. */
function tbe_site_map_links( array $links, string $class = '' ): string {
	if ( ! $links ) {
		return '';
	}
	$out = '<ul class="tbe-sitemap__links' . ( '' !== $class ? ' ' . esc_attr( $class ) : '' ) . '">';
	foreach ( $links as $link ) {
		$note = isset( $link[2] ) && '' !== (string) $link[2] ? ' <span class="tbe-sitemap__note">' . esc_html( (string) $link[2] ) . '</span>' : '';
		$out .= '<li><a href="' . esc_url( (string) $link[0] ) . '">' . esc_html( (string) $link[1] ) . '</a>' . $note . '</li>';
	}
	return $out . '</ul>';
}

/** One section of the site map: a heading with its anchor, a line on what it holds, and its content. */
function tbe_site_map_section( string $id, string $title, string $lead, string $body ): string {
	return '<section class="tbe-sitemap__group tbe-sitemap__group--' . esc_attr( $id ) . '" id="' . esc_attr( $id ) . '" aria-labelledby="' . esc_attr( $id ) . '-h"><h2 class="tbe-sitemap__banner" id="' . esc_attr( $id ) . '-h">' . esc_html( $title ) . '</h2>'
		. '<div class="tbe-sitemap__body">' . ( '' !== $lead ? '<p class="tbe-sitemap__lead">' . esc_html( $lead ) . '</p>' : '' ) . $body . '</div></section>';
}

/** The site map page. */
function tbe_view_site_map(): string {
	$sections = array();

	// The Bible.
	$bible = '';
	foreach ( array(
		'OT' => __( 'Old Testament', 'tbe-child' ),
		'NT' => __( 'New Testament', 'tbe-child' ),
	) as $code => $heading ) {
		$items = array();
		foreach ( TBE_Bible::books() as $book ) {
			if ( $book['testament'] === $code ) {
				/* translators: %d: number of chapters */
				$items[] = array( TBE_Bible::url( (string) $book['slug'] ), (string) $book['name'], sprintf( _n( '%d chapter', '%d chapters', (int) $book['chapters'], 'tbe-child' ), (int) $book['chapters'] ) );
			}
		}
		$bible .= '<h3 class="tbe-sitemap__sub">' . esc_html( $heading ) . '</h3>' . tbe_site_map_links( $items );
	}
	$sections[] = array( 'bible', __( 'The Bible', 'tbe-child' ), __( 'Every book of the 66, in canon order. Each book lists its chapters.', 'tbe-child' ), $bible );

	// Beyond the 66.
	$further = array();
	foreach ( TBE_Further::books() as $slug => $book ) {
		$count = count( (array) ( $book['chapters'] ?? array() ) );
		/* translators: %d: number of chapters */
		$further[] = array( TBE_Bible::url( (string) $slug ), (string) $book['name'], sprintf( _n( '%d chapter', '%d chapters', $count, 'tbe-child' ), $count ) );
	}
	$sections[] = array( 'further', __( 'Books beyond the 66', 'tbe-child' ), __( 'The Apocrypha and the books other churches read, with the books proposed as the Scrolls of Abraham and Moses.', 'tbe-child' ), tbe_site_map_links( $further ) );

	// The Septuagint.
	$lxx = array( array( TBE_Septuagint::url(), __( 'The Septuagint: all books', 'tbe-child' ), '' ) );
	foreach ( TBE_Septuagint::books() as $slug => $book ) {
		$lxx[] = array( TBE_Septuagint::url( (string) $slug ), (string) $book['name'], (string) ( $book['greek'] ?? '' ) );
	}
	$sections[] = array( 'septuagint', __( 'The Septuagint', 'tbe-child' ), __( 'The Greek Old Testament, with Brenton\'s English.', 'tbe-child' ), tbe_site_map_links( $lxx ) );

	// Theological Studies: the landing page and its one-page subjects (0.10.63).
	$landing = TBE_Theology::landing();
	if ( $landing ) {
		$subjects = array( array( TBE_Theology::url(), __( 'All twelve subjects', 'tbe-child' ), '' ) );
		foreach ( TBE_Theology::sections() as $id => $section ) {
			$subjects[] = array( TBE_Theology::url( (string) $id ), (string) $section['name'], (string) $section['subtitle'] );
		}
		$sections[] = array( 'theology', (string) $landing['name'], (string) $landing['subtitle'], tbe_site_map_links( $subjects ) );
	}

	// The subject hubs, and the subject that has studies, each with its list (0.10.62, 0.10.64).
	foreach ( TBE_Hubs::parents() as $id => $hub ) {
		$studies = array( array( TBE_Hubs::url( (string) $id ), sprintf( /* translators: %s: hub name */ __( '%s: all studies', 'tbe-child' ), (string) $hub['name'] ), '' ) );
		foreach ( TBE_Hubs::topics( (string) $id ) as $key => $topic ) {
			$studies[] = array( TBE_Hubs::url( (string) $id, (string) $key ), (string) $topic['title'], '' );
		}
		$sections[] = array( (string) $id, (string) $hub['name'], (string) $hub['subtitle'], tbe_site_map_links( $studies ) );
	}

	// Study tools.
	$tools = array(
		array( home_url( '/bible/interlinear/' ), __( 'Interlinear', 'tbe-child' ), __( 'Hebrew and Greek, word by word', 'tbe-child' ) ),
		array( TBE_Lexicon::url(), __( 'Lexicon', 'tbe-child' ), __( 'Every Strong\'s number', 'tbe-child' ) ),
		array( home_url( '/lexicon/greek/frequency/' ), __( 'Greek words by frequency', 'tbe-child' ), '' ),
		array( TBE_Concordance::url(), __( 'Concordance', 'tbe-child' ), __( 'Every place a Hebrew or Greek word is used', 'tbe-child' ) ),
		array( tbe_frequency_url(), __( 'Word frequency', 'tbe-child' ), __( 'Which words a book uses most', 'tbe-child' ) ),
		array( TBE_Encyclopedia::url(), __( 'Biblical Encyclopedia', 'tbe-child' ), __( 'People, places and subjects from A to Z', 'tbe-child' ) ),
		array( TBE_Plans::url(), __( 'Reading plans', 'tbe-child' ), __( 'Short courses of passages, each on one question', 'tbe-child' ) ),
		array( TBE_Graph::url(), __( 'Knowledge Graph', 'tbe-child' ), __( 'How people, places, passages and studies are joined', 'tbe-child' ) ),
		array( TBE_Atlas::url(), __( 'Biblical Atlas', 'tbe-child' ), __( 'Where the places were, and how sure we can be', 'tbe-child' ) ),
		array( TBE_Genealogy::url(), __( 'Genealogy Explorer', 'tbe-child' ), __( 'The families of the Bible, and how two people are related', 'tbe-child' ) ),
		array( TBE_Chronology::url(), __( 'Bible Chronology', 'tbe-child' ), __( 'Ages, reigns and dated events', 'tbe-child' ) ),
		array( TBE_Manuscripts::url(), __( 'Manuscripts', 'tbe-child' ), __( 'Where the witnesses disagree', 'tbe-child' ) ),
		array( home_url( '/manuscripts/hebrew/' ), __( 'Written one way, read another', 'tbe-child' ), __( 'Ketiv and qere', 'tbe-child' ) ),
		array( TBE_Gospels::url(), __( 'Gospel parallels', 'tbe-child' ), __( 'The four Gospels side by side', 'tbe-child' ) ),
		array( tbe_compare_url(), __( 'Compare passages', 'tbe-child' ), __( 'Translations and passages side by side', 'tbe-child' ) ),
		array( TBE_Evidence::url(), __( 'Evidence database', 'tbe-child' ), __( 'Passages for and against a proposition', 'tbe-child' ) ),
		array( TBE_Witnesses::url(), __( 'The manuscripts themselves', 'tbe-child' ), __( 'Their dates, where they were found and where they are', 'tbe-child' ) ),
		array( TBE_Gospels::url( 'crucifixion' ), __( 'The crucifixion in four Gospels', 'tbe-child' ), __( 'Point by point', 'tbe-child' ) ),
		array( TBE_Gospels::url( 'resurrection' ), __( 'The resurrection narratives compared', 'tbe-child' ), __( 'Point by point', 'tbe-child' ) ),
		array( TBE_Difficulties::url(), __( 'Biblical difficulties', 'tbe-child' ), __( 'Where two passages do not seem to agree', 'tbe-child' ) ),
		array( TBE_Prophecies::url(), __( 'Messianic prophecies', 'tbe-child' ), __( 'In their own setting and as they were read later', 'tbe-child' ) ),
		array( TBE_Lost::url(), __( 'Lost books', 'tbe-child' ), __( 'Writings that the Bible names, and what became of them', 'tbe-child' ) ),
		array( TBE_History::url( 'timeline' ), __( 'History of Christian doctrine', 'tbe-child' ), __( 'A timeline from Paul to 1870, in the words of the writers', 'tbe-child' ) ),
		array( TBE_History::url( 'authors' ), __( 'Who wrote the Bible?', 'tbe-child' ), __( 'The authorship of every book', 'tbe-child' ) ),
		array( TBE_History::url( 'canon' ), __( 'The canon of scripture', 'tbe-child' ), __( 'How the list of books was made, list by list', 'tbe-child' ) ),
		array( TBE_History::url( 'second-temple' ), __( 'Second Temple Judaism', 'tbe-child' ), __( 'Jewish writings between the Testaments', 'tbe-child' ) ),
		array( TBE_History::url( 'fathers' ), __( 'Patristic Library', 'tbe-child' ), __( 'The early Christian writers, and where to read them', 'tbe-child' ) ),
		array( TBE_History::url( 'councils' ), __( 'Councils of the Church', 'tbe-child' ), __( 'What each decided, and which churches accept it', 'tbe-child' ) ),
		array( TBE_History::url( 'creeds' ), __( 'The creeds compared', 'tbe-child' ), __( 'Six texts side by side', 'tbe-child' ) ),
		array( TBE_History::url( 'movements' ), __( 'Early Christian movements', 'tbe-child' ), __( 'What they taught, and how we know', 'tbe-child' ) ),
		array( TBE_Questions::url(), __( 'Questions index', 'tbe-child' ), __( 'Every question the studies answer', 'tbe-child' ) ),
		array( TBE_Words::url(), __( 'The Words of Jesus', 'tbe-child' ), __( 'What he says, where, and to whom', 'tbe-child' ) ),
		array( tbe_which_bible_url(), __( 'Which Bible?', 'tbe-child' ), __( 'The canons compared', 'tbe-child' ) ),
		array( home_url( '/bible/index/' ), __( 'Commentary by passage', 'tbe-child' ), __( 'By book and verse', 'tbe-child' ) ),
		array( home_url( '/bible/search/' ), __( 'Search', 'tbe-child' ), '' ),
	);
	if ( tbe_notebook_on() ) {
		$tools[] = array( tbe_notebook_url(), __( 'My notebook', 'tbe-child' ), __( 'Pages you have saved, with your notes', 'tbe-child' ) );
	}
	if ( tbe_api_on() ) {
		$tools[] = array( tbe_api_docs_url(), __( 'Research API', 'tbe-child' ), __( 'The data behind the study tools, as JSON', 'tbe-child' ) );
	}
	$letters = '';
	foreach ( array(
		'greek'  => __( 'Greek lexicon by letter', 'tbe-child' ),
		'hebrew' => __( 'Hebrew lexicon by letter', 'tbe-child' ),
	) as $lang => $label ) {
		$chips = '';
		foreach ( TBE_Lexicon::letters( $lang ) as $key => $letter ) {
			$chips .= '<li><a href="' . esc_url( home_url( '/lexicon/' . $lang . '/' . $key . '/' ) ) . '" lang="' . ( 'hebrew' === $lang ? 'he' : 'grc' ) . '" title="' . esc_attr( ucfirst( (string) $key ) ) . '">' . esc_html( (string) $letter ) . '</a></li>';
		}
		$letters .= '<h3 class="tbe-sitemap__sub">' . esc_html( $label ) . '</h3><ul class="tbe-chapters tbe-sitemap__letters"' . ( 'hebrew' === $lang ? ' dir="rtl"' : '' ) . '>' . $chips . '</ul>';
	}
	$passages = array();
	foreach ( TBE_Manuscripts::passages() as $id => $passage ) {
		$passages[] = array( TBE_Manuscripts::url( (string) $id ), TBE_Manuscripts::label( $passage ), '' );
	}
	foreach ( TBE_Comparisons::all() as $id => $each ) {
		$passages[] = array( TBE_Comparisons::url( (string) $id ), TBE_Comparisons::label( $each ), '' );
	}
	$study      = tbe_site_map_links( $tools, 'tbe-sitemap__links--described' ) . $letters
		. ( $passages ? '<h3 class="tbe-sitemap__sub">' . esc_html__( 'Manuscript passages', 'tbe-child' ) . '</h3>' . tbe_site_map_links( $passages ) : '' );
	$sections[] = array( 'study', __( 'Study tools', 'tbe-child' ), __( 'The languages, the manuscripts and the canons behind the text.', 'tbe-child' ), $study );

	// Commentary, by section.
	if ( post_type_exists( 'tbe_commentary' ) ) {
		$body  = '';
		$terms = taxonomy_exists( 'tbe_section' ) ? get_terms(
			array(
				'taxonomy'   => 'tbe_section',
				'hide_empty' => true,
			)
		) : array();
		$seen  = array();
		foreach ( is_array( $terms ) ? $terms : array() as $term ) {
			$posts = get_posts(
				array(
					'post_type'        => 'tbe_commentary',
					'numberposts'      => -1, // phpcs:ignore WordPress.WP.PostsPerPage -- the site map lists every entry.
					'orderby'          => 'title',
					'order'            => 'ASC',
					'suppress_filters' => false,
					'tax_query'        => array( // phpcs:ignore WordPress.DB.SlowDBQuery -- one query per section, cached by the object cache.
						array(
							'taxonomy' => 'tbe_section',
							'terms'    => $term->term_id,
						),
					),
				)
			);
			$items = array();
			foreach ( $posts as $post ) {
				$seen[ $post->ID ] = true;
				$items[]           = array( get_permalink( $post ), get_the_title( $post ), '' );
			}
			$body .= '<h3 class="tbe-sitemap__sub"><a href="' . esc_url( (string) get_term_link( $term ) ) . '">' . esc_html( $term->name ) . '</a></h3>' . tbe_site_map_links( $items );
		}
		$rest  = get_posts(
			array(
				'post_type'        => 'tbe_commentary',
				'numberposts'      => -1, // phpcs:ignore WordPress.WP.PostsPerPage -- the site map lists every entry.
				'orderby'          => 'title',
				'order'            => 'ASC',
				'suppress_filters' => false,
				'exclude'          => array_keys( $seen ), // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams -- a short list.
			)
		);
		$items = array();
		foreach ( $rest as $post ) {
			$items[] = array( get_permalink( $post ), get_the_title( $post ), '' );
		}
		if ( $items ) {
			$body .= ( '' !== $body ? '<h3 class="tbe-sitemap__sub">' . esc_html__( 'Other notes', 'tbe-child' ) . '</h3>' : '' ) . tbe_site_map_links( $items );
		}
		$all        = '<p class="tbe-sitemap__more"><a href="' . esc_url( (string) get_post_type_archive_link( 'tbe_commentary' ) ) . '">' . esc_html__( 'All commentary, newest first', 'tbe-child' ) . '</a></p>';
		$sections[] = array( 'commentary', __( 'Commentary', 'tbe-child' ), __( 'Notes and articles, by section.', 'tbe-child' ), $body . $all );
	}

	// Glossary, A to Z.
	if ( post_type_exists( 'tbe_term' ) ) {
		$terms = get_posts(
			array(
				'post_type'        => 'tbe_term',
				'numberposts'      => -1, // phpcs:ignore WordPress.WP.PostsPerPage -- the site map lists every entry.
				'orderby'          => 'title',
				'order'            => 'ASC',
				'suppress_filters' => false,
			)
		);
		$items = array();
		foreach ( $terms as $post ) {
			$items[] = array( get_permalink( $post ), get_the_title( $post ), '' );
		}
		if ( $items ) {
			$all        = '<p class="tbe-sitemap__more"><a href="' . esc_url( (string) get_post_type_archive_link( 'tbe_term' ) ) . '">' . esc_html__( 'The glossary page', 'tbe-child' ) . '</a></p>';
			$sections[] = array( 'glossary', __( 'Glossary', 'tbe-child' ), __( 'Names, places and terms, A to Z.', 'tbe-child' ), tbe_site_map_links( $items, 'tbe-sitemap__links--dense' ) . $all );
		}
	}

	// Site updates: the published posts (0.10.43).
	$news = array();
	foreach ( get_posts(
		array(
			'post_type'   => 'post',
			'post_status' => 'publish',
			'numberposts' => 50,
		)
	) as $post ) {
		$news[] = array( get_permalink( $post ), get_the_title( $post ), get_the_date( '', $post ) );
	}
	if ( $news ) {
		$sections[] = array( 'updates', __( 'Site updates', 'tbe-child' ), __( 'What is new on the site.', 'tbe-child' ), tbe_site_map_links( $news ) );
	}

	// Pages and sources.
	$pages = array();
	foreach ( get_pages(
		array(
			'sort_column' => 'menu_order,post_title',
			'post_status' => 'publish',
		)
	) as $page ) {
		if ( (int) get_option( 'page_on_front' ) !== (int) $page->ID ) {
			$pages[] = array( get_permalink( $page ), get_the_title( $page ), '' );
		}
	}
	$pages[]    = array( home_url( '/sources/' ), __( 'Sources', 'tbe-child' ), __( 'Texts, licences and thanks', 'tbe-child' ) );
	$sections[] = array( 'about', __( 'About the site', 'tbe-child' ), '', tbe_site_map_links( $pages ) );

	$sections = (array) apply_filters( 'tbe_site_map_sections', $sections );

	$out  = '<div class="tbe-reader tbe-sitemap">';
	$out .= '<h1 class="tbe-title">' . esc_html__( 'Site map', 'tbe-child' ) . '</h1>';
	$out .= '<p class="tbe-sitemap__intro">' . esc_html__( 'Everything on The Bible Exposed, by subject. Start with a book of the Bible, or jump to a part below.', 'tbe-child' ) . '</p>';
	$out .= '<nav class="tbe-sitemap__jump" aria-label="' . esc_attr__( 'Parts of the site map', 'tbe-child' ) . '"><ul>';
	foreach ( $sections as $section ) {
		$out .= '<li><a class="tbe-chip" href="#' . esc_attr( (string) $section[0] ) . '">' . esc_html( (string) $section[1] ) . '</a></li>';
	}
	$out .= '</ul></nav>';
	// The Bible runs the full width; the other parts sit side by side, two to a row on a wide screen.
	foreach ( $sections as $i => $section ) {
		$out .= 1 === $i ? '<div class="tbe-sitemap__grid">' : '';
		$out .= tbe_site_map_section( (string) $section[0], (string) $section[1], (string) $section[2], (string) $section[3] );
	}
	$out .= count( $sections ) > 1 ? '</div>' : '';
	$xml  = tbe_active_sitemap_url();
	$out .= '' !== $xml ? '<p class="tbe-sitemap__xml">' . esc_html__( 'For search engines:', 'tbe-child' ) . ' <a href="' . esc_url( $xml ) . '">' . esc_html__( 'the XML sitemap', 'tbe-child' ) . '</a></p>' : '';
	return $out . '</div>';
}
