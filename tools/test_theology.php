<?php
/**
 * Self-test for Theological Studies (0.10.63: inc/theology.php, data/hubs/). Run: php tools/test_theology.php
 *
 * WordPress is stubbed; the Bible text is the bundled ESV and the words are the bundled lexicon. The test checks
 * that the landing page lists the twelve subjects once each, that every subject asks at least four questions with
 * passages, two readings or more and an assessment, that every quotation is in the ESV word for word and stands in
 * its answer, that sources, words, related subjects and site links resolve, the prose rules, the lengths of titles
 * and descriptions, that every page renders, and that the routes, sitemap, search, schema and menus name them.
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
function __( $s ) {
	return $s; }
function _n( $one, $many, $n ) {
	return 1 === (int) $n ? $one : $many; }
function esc_html__( $s ) {
	return htmlspecialchars( (string) $s, ENT_QUOTES ); }
function esc_attr__( $s ) {
	return htmlspecialchars( (string) $s, ENT_QUOTES ); }
function esc_html( $s ) {
	return htmlspecialchars( (string) $s, ENT_QUOTES, 'UTF-8', false ); }
function esc_attr( $s ) {
	return htmlspecialchars( (string) $s, ENT_QUOTES ); }
function esc_url( $s ) {
	return (string) $s; }
function wp_kses( $s ) {
	return (string) $s; }
function wp_strip_all_tags( $s ) {
	return strip_tags( (string) $s ); }
function home_url( $p = '' ) {
	return 'https://thebible.exposed' . $p; }
function number_format_i18n( $n ) {
	return number_format( $n ); }
function add_filter() {}
function add_action() {}
function add_shortcode() {}
function apply_filters( $hook, $value ) {
	return $value; }
function tbe_linkify_references( $html ) {
	return $html; }
function tbe_commentary_for_chapter() {
	return array(); }
function wp_unslash( $s ) {
	return $s; }
function sanitize_text_field( $s ) {
	return trim( strip_tags( (string) $s ) ); }
require TBE_DIR . '/inc/bible.php';
require TBE_DIR . '/inc/lexicon.php';
require TBE_DIR . '/inc/search.php';
require TBE_DIR . '/inc/hubs.php';
require TBE_DIR . '/inc/theology.php';
require TBE_DIR . '/inc/filters.php';
require TBE_DIR . '/inc/evidence.php';
require TBE_DIR . '/inc/difficulties.php';
require TBE_DIR . '/inc/prophecies.php';
require TBE_DIR . '/inc/lost-books.php';
require TBE_DIR . '/inc/plans.php';
require TBE_DIR . '/inc/history.php';
require TBE_DIR . '/inc/manuscripts.php';
require TBE_DIR . '/inc/text-comparisons.php';
require TBE_DIR . '/inc/witnesses.php';
require TBE_DIR . '/inc/gospels.php';
require TBE_DIR . '/inc/gospel-tools.php';
require TBE_DIR . '/inc/questions.php';

$failures = 0;
function check( bool $ok, string $what ): void {
	global $failures;
	if ( ! $ok ) {
		++$failures;
		echo "FAIL  $what\n";
	}
}
$plain = static fn( string $s ): string => trim(
	(string) preg_replace(
		'/\s+/u',
		' ',
		strtr(
			strip_tags( $s ),
			array(
				'’' => "'",
				'‘' => "'",
				'“' => '"',
				'”' => '"',
			)
		)
	)
);
$esv   = static function ( string $ref ) use ( $plain ): string {
	$p    = TBE_Bible::parse_reference( $ref );
	$text = '';
	foreach ( $p ? TBE_Bible::chapter( $p['book'], $p['chapter'] ) ?: array() : array() as $v ) {
		if ( ! $p['vstart'] || ( $v['n'] >= $p['vstart'] && $v['n'] <= $p['vend'] ) ) {
			$text .= $v['t'] . ' ';
		}
	}
	return $plain( $text );
};

$labels  = tbe_hub_labels();
$sources = json_decode( (string) file_get_contents( TBE_DIR . '/data/hubs/sources.json' ), true );
$landing = TBE_Theology::landing();
$all     = TBE_Theology::all();
$listed  = array_merge( ...array_column( $landing['groups'], 'sections' ) );
$quoted  = 0;
$asked   = 0;
$read    = static fn( string $f ): string => (string) file_get_contents( TBE_DIR . '/' . $f );

check( 12 === count( $all ) && 12 === count( array_unique( $listed ) ) && ! array_diff( array_merge( TBE_Theology::IDS, array_diff( TBE_Hubs::IDS, array( 'worship' ) ) ), $listed ) && str_contains( $landing['intro'][2], 'href="/worship/"' ), 'the landing page lists the twelve subjects once each, and Worship and Practice stands beside them' );
check( null === TBE_Theology::section( 'sources' ) && null === TBE_Theology::section( 'peccatism' ) && null === TBE_Theology::section( '../canons' ), 'no other file is a subject' );
check( mb_strlen( $landing['description'] ) <= 158, 'landing page description length' );
$page = tbe_view_theology( $landing );
check( 12 === substr_count( $page, 'tbe-hub__subject' ) && 1 === substr_count( $page, '<h1' ), 'the landing page draws twelve subjects' );

foreach ( TBE_Theology::sections() as $id => $s ) {
	check( mb_strlen( $s['name'] . ' | The Bible Exposed' ) < 60 && mb_strlen( $s['description'] ) >= 70 && mb_strlen( $s['description'] ) <= 158, "$id: title and description lengths" );
	check( count( $s['questions'] ) >= 4 && count( $s['words'] ) >= 3 && count( $s['sources'] ) >= 4, "$id: questions, words and sources" );
	check( count( array_unique( array_column( $s['questions'], 'id' ) ) ) === count( $s['questions'] ), "$id: each question has its own anchor" );
	check( ! array_diff( $s['sources'], array_keys( $sources ) ), "$id: sources resolve: " . implode( ', ', array_diff( $s['sources'], array_keys( $sources ) ) ) );
	foreach ( $s['words'] as $w ) {
		check( null !== TBE_Lexicon::entry( $w[0] ), "$id: word $w[0]" );
	}
	foreach ( $s['related'] as $path ) {
		check( isset( $all[ $path ] ) || ( str_contains( $path, '/' ) && null !== TBE_Hubs::topic( ...explode( '/', $path ) ) ), "$id: related $path" );
	}
	foreach ( $s['links'] as $l ) {
		check( in_array( explode( '/', $l[0] )[1], array( 'bible', 'manuscripts', 'parallels', 'prophecies', 'septuagint', 'which-bible', 'words-of-jesus' ), true ), "$id: link $l[0]" );
	}
	foreach ( $s['questions'] as $q ) {
		$at = "$id#{$q['id']}";
		++$asked;
		check( $q['passages'] && $q['text'] && count( $q['readings'] ) >= 2, "$at: passages, text and readings" );
		check( isset( $labels['confidence'][ $q['assessment']['confidence'] ], $labels['reception'][ $q['assessment']['reception'] ] ), "$at: labels" );
		foreach ( array_merge( $q['passages'], $q['see'] ) as $ref ) {
			check( '' !== $esv( $ref ), "$at: $ref exists" );
		}
		$text = $plain( implode( ' ', array_merge( $q['text'], array_column( $q['readings'], 'text' ), array( $q['assessment']['text'] ) ) ) );
		foreach ( $q['quotes'] as [ $ref, $quote ] ) {
			++$quoted;
			check( str_contains( $esv( $ref ), $plain( $quote ) ), "$at: \"$quote\" is in $ref" );
			check( str_contains( $text, $plain( $quote ) ), "$at: \"$quote\" stands in the answer" );
		}
	}
	$view = tbe_view_theology_section( $s );
	check( 1 === substr_count( $view, '<h1' ) && substr_count( $view, 'class="tbe-hub__assessment"' ) === count( $s['questions'] ), "$id: renders every question" );
	check( substr_count( $view, 'tbe-hub__passage' ) === count( array_merge( ...array_column( $s['questions'], 'passages' ) ) ), "$id: every passage is quoted on the page" );
	check( substr_count( $view, 'class="tbe-hub__card"' ) === count( TBE_Hubs::topics( $id ) ) && 1 === preg_match_all( '/id="related"/', $view ) && 1 === preg_match_all( '/<ul class="tbe-hub__list">/', (string) strstr( (string) strstr( $view, 'id="related"' ), 'id="sources"', true ) ), "$id: a card for each study, and one list of related pages" );
	check( ! preg_match( '/Mohd|Elfie|Juferi|\bMENJ\b/i', $view ), "$id: no name of the owner" );
	$raw = $read( "data/hubs/$id.json" );
	check( ! str_contains( $raw, '—' ), "$id: no em dash" );
	check( ! preg_match( "/\\b(?:don|doesn|didn|isn|wasn|can|won|couldn|wouldn|aren|weren|hasn|haven)['’]t\\b|\\b(?:it|that|there)['’]s\\b/iu", $raw ), "$id: no contraction" );
}
check( $asked >= 40 && $quoted >= 90, "questions and quotations ($asked, $quoted)" );

// The chapter note and search.
check( str_contains( tbe_hub_chapter_note( 'daniel', 12 ), '/eschatology/#resurrection' ), 'Daniel 12 lists the question that reads it' );
check( 'filioque' === ( tbe_theology_search( array( 'Florence' ) )[0][1]['id'] ?? '' ), 'search reads the text of the answers' );
check( str_contains( tbe_hub_search_results( array( 'Paraclete' ) ), '/pneumatology/#paraclete' ), 'the search page links to the question' );

// The wiring: the rewrite rule names the same subjects as the class.
preg_match( "/'\\^\\(([a-z|-]+)\\)\\/\\?\\$', 'index\\.php\\?tbe_view=theology-section/", $read( 'inc/routes.php' ), $m );
$rule = explode( '|', $m[1] ?? '' );
sort( $rule );
$ids = TBE_Theology::IDS;
sort( $ids );
check( $rule === $ids, 'the rewrite rule and the class name the same subjects' );
foreach ( array(
	'functions.php'             => "'theology'",
	'inc/reader.php'            => 'tbe_view_theology_section(',
	'inc/seo.php'               => "case 'theology-section':",
	'inc/schema.php'            => "'theology-section' === \$request['view']",
	'inc/site-map.php'          => 'TBE_Theology::sections()',
	'inc/site-links.php'        => "'theological-studies'",
	'inc/enqueue.php'           => "'theology-section'",
	'parts/header.html'         => '"/theological-studies/"',
	'parts/footer.html'         => 'href="/theological-studies/"',
	'templates/front-page.html' => 'href="/theological-studies/"',
) as $file => $needle ) {
	check( str_contains( $read( $file ), $needle ), "$file names Theological Studies" );
}

if ( $failures ) {
	echo "\n$failures failure(s).\n";
	exit( 1 );
}
echo "test_theology: OK ($asked questions, $quoted quotations)\n";
