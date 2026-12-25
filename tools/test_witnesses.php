<?php
/**
 * Self-test for the pages on the manuscripts themselves (0.10.70: inc/witnesses.php, data/manuscripts/witnesses.json).
 * Run: php tools/test_witnesses.php
 *
 * WordPress is stubbed. The test checks that every manuscript of the tables has a page, that the dates agree with
 * the tables, that the sources and the comparisons resolve, the pictures and their licences, the prose rules, that
 * every page renders, and the wiring. Exit code 0 on success.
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
function wp_kses_post( $s ) {
	return (string) $s; }
function wp_unslash( $s ) {
	return stripslashes( (string) $s ); }
function sanitize_key( $s ) {
	return preg_replace( '/[^a-z0-9_-]/', '', strtolower( (string) $s ) ); }
function sanitize_text_field( $s ) {
	return trim( strip_tags( (string) $s ) ); }
function home_url( $p = '' ) {
	return 'https://thebible.exposed' . $p; }
function number_format_i18n( $n ) {
	return number_format( $n ); }
function add_query_arg( $a, $b, $c = '' ) {
	return is_array( $a ) ? $b . '?' . implode( '&', array_map( static fn( $k, $v ) => "$k=$v", array_keys( $a ), $a ) ) : "$c?$a=$b"; }
function add_filter() {}
function add_action() {}
function add_shortcode() {}
function apply_filters( $hook, $value ) {
	return $value; }
function wp_strip_all_tags( $s ) {
	return strip_tags( (string) $s ); }
function get_bloginfo() {
	return 'The Bible Exposed'; }
function tbe_commentary_for_chapter() {
	return array(); }
function tbe_linkify_references( $html ) {
	return $html; }
foreach ( array( 'bible', 'septuagint', 'interlinear', 'dss', 'samaritan', 'manuscripts', 'text-comparisons', 'witnesses', 'gospels', 'gospel-tools', 'hubs', 'theology', 'filters', 'translations', 'passages', 'compare', 'passage-page', 'evidence', 'difficulties', 'prophecies', 'lost-books', 'history', 'questions', 'lexicon', 'encyclopedia', 'search' ) as $file ) {
	require TBE_DIR . '/inc/' . $file . '.php';
}
function tbe_copyright_html(): string {
	return '<p>ESV text. Used by permission.</p>'; }

$failures = 0;
function check( bool $ok, string $what ): void {
	global $failures;
	if ( ! $ok ) {
		++$failures;
		echo "FAIL  $what\n";
	}
}
$read = static fn( string $f ): string => (string) file_get_contents( TBE_DIR . '/' . $f );
$rule = static function ( string $file ) use ( $read ): void {
	$raw = $read( $file );
	check( ! str_contains( $raw, '—' ), "$file: no em dash" );
	check( ! preg_match( "/\\b(?:don|doesn|didn|isn|wasn|can|won|couldn|wouldn|aren|weren|hasn|haven)['’]t\\b|\\b(?:it|that|there)['’]s\\b/iu", $raw ), "$file: no contraction" );
	check( ! preg_match( '/Mohd|Elfie|Juferi|\bMENJ\b|\bIA\b/', $raw ), "$file: no name of the owner" );
};

$rule( 'data/manuscripts/witnesses.json' );
$all  = TBE_Witnesses::all();
$used = array();
foreach ( TBE_Manuscripts::passages() as $p ) {
	$used += $p['mss'];
}
check( count( $all ) >= 31 && count( $all ) === substr_count( $read( 'data/manuscripts/witnesses.json' ), '"contents"' ), 'every manuscript has an id of its own (' . count( $all ) . ')' );
$missing = array_filter( array_keys( $used ), static fn( $ms ) => null === TBE_Witnesses::by_number( (string) $ms ) );
check( ! $missing, 'every manuscript of the tables has a page: ' . implode( ', ', $missing ) );
foreach ( $all as $w ) {
	$id = (string) $w['id'];
	check( 1 === preg_match( '/^[a-z0-9-]+$/', $id ) && isset( TBE_Witnesses::groups()[ $w['group'] ] ) && $w['kept'] && $w['about'] && '' !== $w['dating'], "$id: address, group and facts" );
	check( $w['sources'] && ! array_filter( $w['sources'], static fn( $s ) => null === TBE_Hubs::source( $s ) ), "$id: sources" );
	if ( 'hebrew' !== $w['group'] ) {
		[ $name, $date ] = TBE_Manuscripts::witness( (string) $w['ms'] );
		check( isset( $used[ $w['ms'] ] ) && $name === $w['name'] && '' !== $date && str_starts_with( $w['date'], $date ), "$id: the name and the date are those of the tables ($name, $date)" );
	}
	foreach ( array_diff( (array) ( $w['compares'] ?? array() ), array( '*mt' ) ) as $comparison ) {
		check( null !== TBE_Comparisons::get( $comparison ), "$id: comparison $comparison" );
	}
	$view = tbe_view_witness( $w );
	preg_match_all( '/ id="([^"]+)"/', $view, $m );
	check( 1 === substr_count( $view, '<h1' ) && count( $m[1] ) === count( array_unique( $m[1] ) ) && str_contains( $view, 'How it is dated' ), "$id: renders" );
	check( ( 'hebrew' === $w['group'] ) !== str_contains( $view, 'What it has at the disputed places' ), "$id: its readings" );
}
check( null === TBE_Witnesses::get( 'none' ) && 'Codex Sinaiticus' === TBE_Witnesses::get( '01' )['name'], 'a number keeps its zero' );
check( str_contains( tbe_view_witness( TBE_Witnesses::get( 'p75' ) ), 'John 1:18' ), 'Papyrus 75 lists John 1:18' );
$deuteronomy = tbe_view_comparison( TBE_Comparisons::get( 'deuteronomy-32-8' ) );
check( str_contains( $deuteronomy, '/manuscripts/witnesses/4qdeutj/' ) && str_contains( $deuteronomy, '/manuscripts/witnesses/leningrad/' ), 'a comparison links to its manuscripts' );
check( str_contains( tbe_view_manuscript_passage( TBE_Manuscripts::passage( 'john-1-18' ) ), '/manuscripts/witnesses/p66/' ), 'a passage links to its manuscripts' );
$index = tbe_view_witnesses();
check( substr_count( $index, '<th scope="row">' ) === count( $all ), 'the list has every manuscript once' );
check( str_contains( tbe_witnesses_search_items( array( 'sinaiticus' ) ), '/witnesses/01/' ) && '' === tbe_witnesses_search_items( array() ), 'the search finds a manuscript' );

// The pictures: free, credited and in the theme.
$images = json_decode( $read( 'data/manuscripts/images.json' ), true )['images'];
foreach ( $images as $image ) {
	check( null !== TBE_Witnesses::by_number( $image['ms'] ), "the picture {$image['file']} is of a manuscript with a page" );
	if ( ! empty( $image['src'] ) ) {
		check( is_readable( TBE_DIR . '/' . $image['src'] ) && preg_match( '/^(public domain|cc0|cc by)/i', $image['license'] ) && ! empty( $image['page'] ), "{$image['src']}: file, licence and page" );
	}
}

// The wiring.
$routes = $read( 'inc/routes.php' );
check( str_contains( $routes, "'^manuscripts/witnesses/?$'" ) && strpos( $routes, "'^manuscripts/witnesses/([a-z0-9-]+)/?$'" ) < strpos( $routes, "'^manuscripts/([a-z0-9-]+)/?$'" ), 'the routes answer before the passages' );
check( str_contains( $read( 'functions.php' ), "'witnesses'" ) && str_contains( $read( 'inc/reader.php' ), 'tbe_view_witness(' ) && str_contains( $read( 'inc/site-map.php' ), 'TBE_Witnesses::all()' ) && str_contains( $read( 'inc/seo.php' ), "case 'witness':" ), 'the loader, the reader, the sitemap and the descriptions know them' );

echo $failures ? "\n$failures failed\n" : 'ok  ' . count( $all ) . " manuscripts\n";
exit( $failures ? 1 : 0 );
