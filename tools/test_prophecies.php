<?php
/**
 * Self-test for the Messianic prophecies (0.10.71: inc/prophecies.php, data/prophecies/prophecies.json).
 * Run: php tools/test_prophecies.php
 *
 * WordPress is stubbed; the texts are the bundled ones. The test checks that every quotation is in a passage of its
 * entry, word for word, that each entry gives the setting, the use in the New Testament, two readings or more and
 * an assessment, that a use says what the passages show, that sources, variants, studies and related entries
 * resolve, the prose rules and lengths, the filters, that every page renders, and the wiring. Exit code 0 on success.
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
foreach ( array( 'bible', 'septuagint', 'interlinear', 'dss', 'samaritan', 'manuscripts', 'text-comparisons', 'witnesses', 'gospels', 'gospel-tools', 'hubs', 'theology', 'filters', 'translations', 'passages', 'passage-page', 'evidence', 'difficulties', 'prophecies', 'lost-books', 'history', 'questions', 'lexicon', 'encyclopedia', 'search' ) as $file ) {
	require TBE_DIR . '/inc/' . $file . '.php';
}

$failures = 0;
function check( bool $ok, string $what ): void {
	global $failures;
	if ( ! $ok ) {
		++$failures;
		echo "FAIL  $what\n";
	}
}
$plain = static fn( string $s ): string => mb_strtolower( trim( (string) preg_replace( '/\s+/u', ' ', str_replace( array( '’', '‘', '“', '”', '"', "'" ), '', strip_tags( $s ) ) ) ) );
$esv   = static function ( string $ref ) use ( $plain ): string {
	$p    = TBE_Bible::parse_reference( $ref );
	$text = '';
	foreach ( $p && $p['vstart'] ? TBE_Bible::chapter( $p['book'], $p['chapter'] ) ?: array() : array() as $v ) {
		if ( $v['n'] >= $p['vstart'] && $v['n'] <= $p['vend'] ) {
			$text .= $v['t'] . ' ';
		}
	}
	return $plain( $text );
};
// Quotations can stand inside a quotation, as in Galatians 3:16.
$quotes = static function ( string $text ) use ( $plain ): array {
	preg_match_all( '/“((?:[^“”]|“[^”]*”)+)”/u', $text, $m );
	return array_map( static fn( $q ) => rtrim( $plain( $q ), '.!,?;:' ), $m[1] );
};
$read   = static fn( string $f ): string => (string) file_get_contents( TBE_DIR . '/' . $f );
$raw    = $read( 'data/prophecies/prophecies.json' );
check( ! str_contains( $raw, '—' ), 'no em dash' );
check( ! preg_match( "/\\b(?:don|doesn|didn|isn|wasn|can|won|couldn|wouldn|aren|weren|hasn|haven)['’]t\\b|\\b(?:it|that|there)['’]s\\b/iu", $raw ), 'no contraction' );
check( ! preg_match( '/Mohd|Elfie|Juferi|\bMENJ\b|\bIA\b/', $raw ), 'no name of the owner' );
check( 'pending' === json_decode( $raw, true )['review'], 'the texts wait for the owner to read them' );

$all    = TBE_Prophecies::all();
$labels = tbe_hub_labels();
$titles = array();
$quoted = 0;
// Quoted, and not the ESV of a passage of the entry: words of other versions.
$other = array( 'until shiloh comes', 'until he comes to shiloh', 'until he comes to whom it belongs', 'like a lion', 'in the prophets', 'he shall see light', 'the messiah the prince' );
check( count( $all ) >= 32 && count( $all ) === substr_count( $raw, '"question"' ), 'every prophecy has an id of its own (' . count( $all ) . ')' );
check( null === TBE_Prophecies::get( 'none' ), 'no other name is a prophecy' );
foreach ( $all as $id => $p ) {
	$titles[] = $p['title'];
	check( (bool) preg_match( '/^[a-z0-9-]+$/', $id ) && mb_strlen( $p['summary'] ) >= 60 && mb_strlen( $p['summary'] ) <= 158 && mb_strlen( $p['title'] ) <= 42, "$id: address and lengths" );
	check( $p['passages'] && $p['context'] && '' !== $p['nt'] && count( $p['readings'] ) >= 2 && $p['sources'], "$id: setting, use, readings and sources" );
	check( isset( TBE_Prophecies::uses()[ $p['use'] ], $labels['confidence'][ $p['assessment']['confidence'] ], $labels['reception'][ $p['assessment']['reception'] ] ), "$id: labels" );
	check( count( $p['passages'] ) === count( array_unique( TBE_Prophecies::refs( $p ) ) ), "$id: a passage stands once" );
	$every = '';
	$new   = false;
	foreach ( $p['passages'] as $row ) {
		$text   = $esv( $row['ref'] );
		$every .= $text . ' ';
		$place  = TBE_Bible::parse_reference( $row['ref'] );
		$new    = $new || ( $place && 'NT' === TBE_Bible::book( $place['book'] )['testament'] );
		check( '' !== $text && '' !== $row['note'], "$id: {$row['ref']}" );
	}
	check( 'later' === $p['use'] || $new, "$id: a passage of the New Testament stands behind \"{$p['use']}\"" );
	check( 'fulfilled' !== $p['use'] || str_contains( $every, 'fulfill' ), "$id: the word fulfilled is in one of its passages" );
	$rest = implode( ' ', array_merge( $p['context'], array( $p['nt'], $p['text'], $p['assessment']['text'], $p['summary'] ), array_column( $p['passages'], 'note' ), array_column( $p['readings'], 'text' ), array_column( $p['variants'], 'note' ) ) );
	foreach ( $quotes( $rest ) as $q ) {
		++$quoted;
		check( str_contains( $every, $q ) || in_array( $q, $other, true ), "$id: \"$q\" is in one of its passages" );
	}
	preg_match_all( '#/lexicon/([gh])(\d+)/#', $rest, $words, PREG_SET_ORDER );
	foreach ( $words as $word ) {
		check( null !== TBE_Lexicon::entry( strtoupper( $word[1] ) . $word[2] ), "$id: word $word[0]" );
	}
	foreach ( $p['variants'] as $variant ) {
		check( TBE_Manuscripts::has_page( $variant['passage'] ) && null !== TBE_Bible::parse_reference( $variant['ref'] ), "$id: variant {$variant['ref']}" );
	}
	foreach ( $p['related'] as $other_id ) {
		check( $other_id !== $id && null !== TBE_Prophecies::get( $other_id ), "$id: related $other_id" );
	}
	foreach ( $p['studies'] as $path ) {
		check( null !== TBE_Hubs::topic( ...explode( '/', $path ) ), "$id: study $path" );
	}
	foreach ( $p['sources'] as $source ) {
		check( null !== TBE_Hubs::source( $source ), "$id: source $source" );
	}
	$view = tbe_view_prophecy( $p );
	check( 1 === substr_count( $view, '<h1' ) && substr_count( $view, 'tbe-hub__passage' ) === count( $p['passages'] ), "$id: renders every passage" );
	preg_match_all( '/ id="([^"]+)"/', $view, $m );
	check( count( $m[1] ) === count( array_unique( $m[1] ) ), "$id: ids are unique" );
	check( str_contains( tbe_prophecy_summary( $p ), TBE_Prophecies::url( $id ) ), "$id: the summary carries its address" );
}
check( count( $titles ) === count( array_unique( $titles ) ) && $quoted > 100, "titles are unique and $quoted quotations were checked" );
foreach ( array_keys( TBE_Prophecies::uses() ) as $use ) {
	$found = TBE_Prophecies::filter( tbe_prophecies_query( array( 'use' => $use ) ) );
	check( count( $found ) >= 3 && ! array_filter( $found, static fn( $p ) => $use !== $p['use'] ), "the filter finds the $use ones (" . count( $found ) . ')' );
}
check( array( 'immanuel' ) === array_keys( TBE_Prophecies::filter( tbe_prophecies_query( array( 'q' => 'Ahaz Hezekiah Trypho' ) ) ) ), 'words find an entry' );
check( isset( TBE_Prophecies::for_chapter( 'isaiah', 53 )['the-suffering-servant'], TBE_Prophecies::filter( tbe_prophecies_query( array( 'book' => 'hosea' ) ) )['out-of-egypt'] ), 'a chapter and a book find their entries' );
check( count( $all ) === count( TBE_Prophecies::filter( tbe_prophecies_query( array( 'use' => 'nonsense' ) ) ) ), 'an unknown filter value is ignored' );
$index = tbe_view_prophecies( array() );
check( substr_count( $index, 'class="tbe-evidence__card"' ) === count( $all ) && 1 === substr_count( $index, '<h1' ), 'the index lists each entry once' );
check( str_contains( tbe_view_prophecies( array( 'q' => 'zzzz' ) ), 'No prophecy matches' ), 'an empty result says so' );
check( str_contains( tbe_prophecies_search_items( array( 'immanuel' ) ), '/prophecies/immanuel/' ) && '' === tbe_prophecies_search_items( array() ), 'the search finds a prophecy' );
check( str_contains( tbe_hub_chapter_note( 'isaiah', 53 ), '/prophecies/the-suffering-servant/' ), 'Isaiah 53 lists its page' );

// The wiring.
$routes = $read( 'inc/routes.php' );
check( str_contains( $routes, "'^prophecies/?$'" ) && str_contains( $routes, "'^prophecies/([a-z0-9-]+)/?$'" ), 'the routes answer the list and its pages' );
foreach ( array(
	'functions.php'             => "'prophecies'",
	'inc/reader.php'            => 'tbe_view_prophecy(',
	'inc/seo.php'               => "case 'prophecy':",
	'inc/schema.php'            => 'TBE_Prophecies',
	'inc/site-map.php'          => 'TBE_Prophecies::all()',
	'inc/passage-page.php'      => 'TBE_Prophecies::all()',
	'inc/enqueue.php'           => "'prophecies', 'prophecy'",
	'inc/site-links.php'        => "'prophecies'",
	'parts/footer.html'         => 'href="/prophecies/"',
	'templates/front-page.html' => 'href="/prophecies/"',
) as $file => $needle ) {
	check( str_contains( $read( $file ), $needle ), "$file names the prophecies" );
}

echo $failures ? "\n$failures failed\n" : 'ok  ' . count( $all ) . " prophecies, $quoted quotations\n";
exit( $failures ? 1 : 0 );
