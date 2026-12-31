<?php
/**
 * Self-test for inc/site-map.php (0.10.40): the /sitemap/ page for people, the theme's XML sitemap parts for
 * search engines, the stylesheet that shows a sitemap in a browser, and the entries added to Rank Math's index.
 * WordPress is stubbed; the Bible, the further books, the Septuagint, the lexicon and the manuscripts are read
 * from data/. Run: php tools/test_site_map.php [--html file] to also write the page for a look in a browser.
 * Exit code 0 on success.
 *
 * @package tbe-child
 */

// Run from the command line only: on a web server this file does nothing.
if ( 'cli' !== PHP_SAPI ) {
	exit;
}

define( 'ABSPATH', __DIR__ . '/' );
define( 'TBE_DIR', dirname( __DIR__ ) );
$GLOBALS['filters'] = array();
function __( $s ) {
	return $s; }
function _n( $one, $many, $n ) {
	return 1 === (int) $n ? $one : $many; }
function esc_html__( $s ) {
	return htmlspecialchars( (string) $s, ENT_QUOTES ); }
function esc_attr__( $s ) {
	return htmlspecialchars( (string) $s, ENT_QUOTES ); }
function esc_html( $s ) {
	return htmlspecialchars( (string) $s, ENT_QUOTES ); }
function esc_attr( $s ) {
	return htmlspecialchars( (string) $s, ENT_QUOTES ); }
function esc_url( $s ) {
	return htmlspecialchars( (string) $s, ENT_QUOTES ); }
function wp_kses_post( $s ) {
	return (string) $s; }
function wp_kses( $s ) {
	return (string) $s; }
function home_url( $p = '' ) {
	return 'https://thebible.exposed' . $p; }
function get_bloginfo( $k ) {
	return 'The Bible Exposed'; }
function add_filter( $hook, $cb, $prio = 10 ) {
	$GLOBALS['filters'][ $hook ][] = $cb; }
function add_action( $hook, $cb, $prio = 10 ) {
	add_filter( $hook, $cb, $prio ); }
function apply_filters( $hook, $value ) {
	foreach ( $GLOBALS['filters'][ $hook ] ?? array() as $cb ) {
		$value = $cb( $value );
	}
	return $value;
}
function tbe_setting( $k ) {
	return false; }
function tbe_plugin_sitemap_url() {
	return 'https://thebible.exposed/sitemap_index.xml'; }
function tbe_active_sitemap_url() {
	return tbe_plugin_sitemap_url(); }
function tbe_which_bible_url() {
	return home_url( '/which-bible/' ); }
function post_type_exists( $t ) {
	return true; }
function taxonomy_exists( $t ) {
	return true; }
function get_terms() {
	return array(
		(object) array(
			'term_id' => 1,
			'name'    => 'Textual criticism',
		),
	); }
function get_term_link( $t ) {
	return home_url( '/section/textual-criticism/' ); }
function get_posts( $args ) {
	if ( 'tbe_term' === $args['post_type'] ) {
		return array(
			(object) array(
				'ID'         => 9,
				'post_title' => 'Aaron',
			),
			(object) array(
				'ID'         => 10,
				'post_title' => 'Abraham',
			),
		);
	}
	if ( 'post' === $args['post_type'] ) {
		return array(
			(object) array(
				'ID'         => 20,
				'post_title' => 'The Septuagint is here',
			),
		);
	}
	return isset( $args['tax_query'] ) ? array(
		(object) array(
			'ID'         => 1,
			'post_title' => 'The ending of Mark',
		),
	) : array(
		(object) array(
			'ID'         => 2,
			'post_title' => 'A note with no section',
		),
	);
}
function get_pages() {
	return array(
		(object) array(
			'ID'         => 5,
			'post_title' => 'About',
		),
	); }
function get_option( $k ) {
	return 0; }
function get_permalink( $p ) {
	return home_url( '/p/' . $p->ID . '/' ); }
function get_the_title( $p ) {
	return $p->post_title; }
function get_the_date() {
	return '13 December 2026'; }
function get_post_type_archive_link( $t ) {
	return home_url( 'tbe_term' === $t ? '/glossary/' : '/commentary/' ); }
require TBE_DIR . '/inc/bible.php';
require TBE_DIR . '/inc/canon.php';
require TBE_DIR . '/inc/further.php';
require TBE_DIR . '/inc/septuagint.php';
require TBE_DIR . '/inc/lexicon.php';
require TBE_DIR . '/inc/manuscripts.php';
require TBE_DIR . '/inc/text-comparisons.php';
require TBE_DIR . '/inc/witnesses.php';
require TBE_DIR . '/inc/gospels.php';
require TBE_DIR . '/inc/gospel-tools.php';
require TBE_DIR . '/inc/hubs.php';
require TBE_DIR . '/inc/theology.php';
require TBE_DIR . '/inc/filters.php';
require TBE_DIR . '/inc/passages.php';
require TBE_DIR . '/inc/compare.php';
require TBE_DIR . '/inc/evidence.php';
require TBE_DIR . '/inc/difficulties.php';
require TBE_DIR . '/inc/prophecies.php';
require TBE_DIR . '/inc/lost-books.php';
require TBE_DIR . '/inc/plans.php';
require TBE_DIR . '/inc/history.php';
require TBE_DIR . '/inc/questions.php';
require TBE_DIR . '/inc/words.php';
require TBE_DIR . '/inc/interlinear.php';
require TBE_DIR . '/inc/grammar.php';
require TBE_DIR . '/inc/concordance.php';
require TBE_DIR . '/inc/word-frequency.php';
require TBE_DIR . '/inc/encyclopedia.php';
require TBE_DIR . '/inc/atlas.php';
require TBE_DIR . '/inc/genealogy.php';
require TBE_DIR . '/inc/chronology.php';
require TBE_DIR . '/inc/notebook.php';
require TBE_DIR . '/inc/graph.php';
require TBE_DIR . '/inc/api.php';
require TBE_DIR . '/inc/site-map.php';

$fail = 0;
function check( $ok, $label ) {
	global $fail;
	echo ( $ok ? 'ok   ' : 'FAIL ' ) . $label . "\n";
	$fail += $ok ? 0 : 1;
}

// The page for people.
$page = tbe_view_site_map();
check( 1 === substr_count( $page, '<h1' ) && str_contains( $page, '>Site map</h1>' ), 'the page has one h1, "Site map"' );
preg_match_all( '/<section class="tbe-sitemap__group tbe-sitemap__group--[a-z-]+" id="([a-z-]+)"/', $page, $m );
check( array( 'bible', 'further', 'septuagint', 'theology', 'peccatism', 'saviourism', 'worship', 'biblical-ethics', 'prophetology', 'theology-proper', 'study', 'commentary', 'glossary', 'updates', 'about' ) === $m[1], 'its parts, in order: ' . implode( ', ', $m[1] ) );
preg_match_all( '/<a class="tbe-chip" href="#([a-z-]+)"/', $page, $j );
check( $m[1] === $j[1], 'the jump links name every part, in the same order' );
check( 66 === substr_count( substr( $page, 0, strpos( $page, 'id="further"' ) ), '<li><a href="https://thebible.exposed/bible/' ), 'the Bible part links the 66 books' );
check( str_contains( $page, '>Genesis</a> <span class="tbe-sitemap__note">50 chapters</span>' ), 'each book says how many chapters it has' );
check( str_contains( $page, 'href="https://thebible.exposed/bible/1-enoch/"' ) && str_contains( $page, 'href="https://thebible.exposed/septuagint/genesis/"' ), 'the books beyond the 66 and the Septuagint books are linked' );
check( str_contains( $page, 'href="https://thebible.exposed/lexicon/hebrew/aleph/"' ) && str_contains( $page, 'href="https://thebible.exposed/manuscripts/' ), 'the lexicon letters and the manuscript passages are linked' );
check( str_contains( $page, '>Textual criticism</a></h3>' ) && str_contains( $page, '>The ending of Mark</a>' ) && str_contains( $page, 'Other notes' ), 'commentary is listed by section, then the notes with none' );
check( str_contains( $page, '>Abraham</a>' ) && str_contains( $page, '>About</a>' ) && str_contains( $page, '>Sources</a>' ), 'the glossary, the pages and the sources are listed' );
check( str_contains( $page, '<h2 class="tbe-sitemap__banner" id="bible-h">The Bible</h2>' ) && 1 === substr_count( $page, '<div class="tbe-sitemap__grid">' ) && strpos( $page, 'tbe-sitemap__grid' ) < strpos( $page, 'id="further"' ) && strpos( $page, 'tbe-sitemap__grid' ) > strpos( $page, 'id="bible"' ), 'each part has a banner heading; the Bible runs full width and the other parts share a grid' );
check( str_contains( $page, 'href="https://thebible.exposed/sitemap_index.xml"' ), 'it ends with a link to the XML sitemap' );
check( str_contains( $page, 'href="https://thebible.exposed/parallels/"' ) && in_array( 'https://thebible.exposed/parallels/254-the-rich-young-man/', tbe_sitemap_urls( 'study' ), true ), 'the Gospel parallels are linked, and every passage is in the study sitemap' );

$study = tbe_sitemap_urls( 'study' );
check( 34 === count( preg_grep( '#/(?:peccatism|saviourism)/#', $study ) ) && ! preg_grep( '#/saviorism/#', $study ) && count( $study ) === count( array_unique( $study ) ), 'both subject hubs and their 32 studies are in the study sitemap once, and the other spelling is not' );
check( 20 === count( preg_grep( '#/biblical-ethics/.#', $study ) ) && 20 === count( preg_grep( '#/prophetology/.#', $study ) ) && 8 === count( preg_grep( '#/theology-proper/.#', $study ) ) && 14 === count( preg_grep( '#/worship/.#', $study ) ) && in_array( 'https://thebible.exposed/lost-books/', $study, true ) && 7 === count( preg_grep( '#/words-of-jesus/#', $study ) ) && str_contains( $page, 'href="https://thebible.exposed/words-of-jesus/"' ), 'the studies of the subjects, Worship and Practice, the lost books and the Words of Jesus are in the study sitemap' );
check( 1 + count( TBE_Evidence::all() ) === count( preg_grep( '#/evidence/#', $study ) ) && in_array( 'https://thebible.exposed/questions/', $study, true ) && str_contains( $page, 'href="https://thebible.exposed/evidence/"' ) && str_contains( $page, 'href="https://thebible.exposed/questions/"' ), 'the evidence database and the questions index are in both' );
check( in_array( 'https://thebible.exposed/theological-studies/', $study, true ) && in_array( 'https://thebible.exposed/christology/', $study, true ) && str_contains( $page, 'href="https://thebible.exposed/biblical-law/"' ), 'Theological Studies and its subjects are in both' );
check( str_contains( $page, 'href="https://thebible.exposed/saviourism/ransom/"' ) && ! str_contains( $page, '/saviorism/' ), 'the studies are linked on the page' );

// The XML parts for search engines.
$bible = tbe_sitemap_urls( 'bible' );
check( count( $bible ) > 1189 + 66 && in_array( 'https://thebible.exposed/bible/genesis/1/', $bible, true ) && in_array( 'https://thebible.exposed/bible/revelation/22/', $bible, true ), 'the Bible part lists the books and all chapters (' . count( $bible ) . ' addresses)' );
check( (bool) preg_grep( '#/bible/genesis/1/interlinear/$#', $bible ), 'and the interlinear chapters' );
$lex = tbe_sitemap_urls( 'lexicon' );
check( count( $lex ) > 10000 && in_array( 'https://thebible.exposed/lexicon/g3056/', $lex, true ), 'the lexicon part lists every entry (' . count( $lex ) . ')' );
check( count( tbe_sitemap_urls( 'further' ) ) > 35 && count( tbe_sitemap_urls( 'septuagint' ) ) > 50 && in_array( 'https://thebible.exposed/sitemap/', tbe_sitemap_urls( 'study' ), true ), 'the further books, the Septuagint and the study pages, with the site map itself' );
foreach ( array_keys( tbe_sitemap_parts() ) as $part ) {
	$n = count( tbe_sitemap_urls( $part ) );
	check( $n > 0 && $n < 50000, "part $part stays under the 50,000 addresses a sitemap may hold ($n)" );
}
$xml = tbe_sitemap_xml( 'septuagint' );
$doc = new DOMDocument();
check( $doc->loadXML( $xml ) && 'urlset' === $doc->documentElement->localName && str_contains( $xml, 'href="https://thebible.exposed/tbe-sitemap.xsl"' ), 'a part is valid XML with the theme\'s stylesheet' );
$index = apply_filters( 'rank_math/sitemap/index', '' );
$names = tbe_sitemap_urls( 'names' );
check( in_array( 'https://thebible.exposed/encyclopedia/moses/', $names, true ) && ! in_array( 'https://thebible.exposed/encyclopedia/mary/', $names, true ) && count( $names ) < 1500, 'the encyclopedia part has the entries worth a page: ' . count( $names ) );
check( 6 === substr_count( $index, '<sitemap>' ) && str_contains( $index, '<loc>https://thebible.exposed/tbe-bible-sitemap.xml</loc>' ), 'the six parts are added to Rank Math\'s sitemap index' );

// The stylesheet.
$xsl = new DOMDocument();
check( $xsl->loadXML( tbe_sitemap_xsl() ), 'the stylesheet is well-formed XML' );
check( str_contains( tbe_sitemap_xsl(), ':root{--paper:#f6f1e3;' ) && str_contains( tbe_sitemap_xsl(), 'color-scheme:light}' ), 'the stylesheet carries the colour scheme and stays light' );
function tbe_active_colors() {
	return array(
		'accent' => '#1f4e6e',
		'paper'  => 'red;}body{',
	); }
check( str_contains( tbe_sitemap_xsl(), '--accent:#1f4e6e;' ) && str_contains( tbe_sitemap_xsl(), '--paper:#f6f1e3;' ), 'the active scheme\'s colours are used, and a value that is not a colour is not' );
if ( class_exists( 'XSLTProcessor' ) ) {
	$proc = new XSLTProcessor();
	$proc->importStylesheet( $xsl );
	$html = (string) $proc->transformToXml( $doc );
	check( str_contains( $html, '<table' ) && str_contains( $html, 'https://thebible.exposed/septuagint/genesis/' ) && str_contains( $html, 'href="https://thebible.exposed/sitemap/"' ), 'it turns a sitemap into a table that links the site map for people' );
}

if ( false !== ( $i = array_search( '--html', $argv, true ) ) && isset( $argv[ $i + 1 ] ) ) {
	file_put_contents( $argv[ $i + 1 ], $page );
}
echo $fail ? "$fail failed\n" : "all passed\n";
check( false !== strpos( $page, 'tbe-sitemap__group--updates' ) && false !== strpos( $page, 'The Septuagint is here' ), 'published posts are listed under Site updates' );
exit( $fail ? 1 : 0 );
