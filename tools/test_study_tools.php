<?php
/**
 * Self-test for the concordance, the grammar filters, word frequency, the encyclopedia, the search of four translations
 * and the rate limit (0.10.68: inc/concordance.php, inc/grammar.php, inc/word-frequency.php, inc/encyclopedia.php,
 * inc/search.php, inc/rate-limit.php, data/concordance/, data/encyclopedia/).
 * Run: php tools/test_study_tools.php
 *
 * WordPress is stubbed; the texts are the bundled ones. Exit code 0 on success.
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
function wp_unslash( $s ) {
	return $s; }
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
function sanitize_key( $s ) {
	return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $s ) ); }
function tbe_setting( $k ) {
	return 'copyright' === $k ? 'ESV notice. All rights reserved.' : ''; }
function tbe_copyright_html() {
	return '<p>ESV notice.</p>'; }
function tbe_breadcrumb() {
	return ''; }
function add_shortcode() {}
function wp_strip_all_tags( $s ) {
	return strip_tags( (string) $s ); }
function get_bloginfo() {
	return 'The Bible Exposed'; }
function tbe_commentary_for_chapter() {
	return array(); }
function tbe_linkify_references( $html ) {
	return $html; }
const HOUR_IN_SECONDS   = 3600;
const MINUTE_IN_SECONDS = 60;
const TBE_VERSION       = 'test';
$tbe_transients         = array();
$tbe_limit              = 0;
$tbe_status             = 0;
function apply_filters( $hook, $value ) {
	return 'tbe_rate_limit' === $hook ? $GLOBALS['tbe_limit'] : $value; }
function get_transient( $k ) {
	return $GLOBALS['tbe_transients'][ $k ] ?? false; }
function set_transient( $k, $v ) {
	$GLOBALS['tbe_transients'][ $k ] = $v; }
function current_user_can() {
	return false; }
function wp_hash( $s ) {
	return md5( $s ); }
function status_header( $n ) {
	$GLOBALS['tbe_status'] = $n; }
function nocache_headers() {}
function remove_accents( $s ) {
	return strtr( $s, array( 'ē' => 'e' ) ); }
function wp_kses_post( $s ) {
	return (string) $s; }
function tbe_glossary_terms() {
	return array(); }
foreach ( array( 'bible', 'canon', 'interlinear', 'lexicon', 'filters', 'hubs', 'theology', 'translations', 'passages', 'rate-limit', 'grammar', 'concordance', 'word-frequency', 'encyclopedia', 'atlas', 'genealogy', 'graph', 'search' ) as $tbe_file ) {
	require_once TBE_DIR . '/inc/' . $tbe_file . '.php';
}

$failures = 0;
function check( bool $ok, string $what ): void {
	global $failures;
	echo ( $ok ? 'ok   ' : 'FAIL ' ) . $what . "\n";
	$failures += $ok ? 0 : 1;
}

// The concordance: its counts are those of the lexicon, and the books add up to the testament.
$off = array();
foreach ( array( 'hebrew', 'greek' ) as $lang ) {
	$sum = 0;
	foreach ( TBE_Bible::books() as $slug => $book ) {
		if ( ( 'OT' === $book['testament'] ) === ( 'hebrew' === $lang ) ) {
			$sum += TBE_Concordance::counts( $slug )['n'];
		}
	}
	check( TBE_Concordance::counts( $lang )['n'] === $sum && $sum > 100000, "the books add up to the $lang words: $sum" );
}
foreach ( json_decode( (string) file_get_contents( TBE_DIR . '/data/concordance/find.json' ), true ) as $row ) {
	$lang  = 'H' === $row[0][0] ? 'hebrew' : 'greek';
	$count = TBE_Concordance::counts( $lang )['w'][ $row[0] ][0] ?? 0;
	if ( $count !== $row[4] || $count !== (int) ( TBE_Lexicon::entry( $row[0] )['c'] ?? $count ) ) {
		$off[] = $row[0];
	}
}
check( ! $off, 'every word is counted alike in the list, the table and the lexicon ' . implode( ' ', array_slice( $off, 0, 5 ) ) );

// The kinds of word that PHP reads in a chapter are those the build tool counted for the book.
foreach ( array( 'jude', 'obadiah' ) as $slug ) {
	check( tbe_frequency_chapter( $slug, 1 )['n'] === TBE_Concordance::counts( $slug )['n'] && tbe_frequency_chapter( $slug, 1 )['w'] == TBE_Concordance::counts( $slug )['w'], "$slug has one chapter, counted alike by the page and by the build tool" ); // phpcs:ignore Universal.Operators.StrictComparisons -- the order may differ.
}

// Places and grammar.
$all      = TBE_Concordance::places( 'G4102', '', array() );
$genitive = TBE_Concordance::places( 'G4102', '', array( 'case' => 'G' ) );
check( count( $all ) > count( $genitive ) && count( $genitive ) > 50, 'pistis: ' . count( $genitive ) . ' genitives of ' . count( $all ) );
$sum = 0;
foreach ( array( 'N', 'G', 'D', 'A', 'V' ) as $case ) {
	$sum += count( TBE_Concordance::places( 'G4102', '', array( 'case' => $case ) ) );
}
check( count( $all ) === $sum, 'the cases of pistis add up to its places' );
check( TBE_Concordance::find( 'love' ) && TBE_Concordance::find( 'λόγος' ) && TBE_Concordance::find( 'logos' ), 'a word is found by its meaning, its Greek and its plain letters' );
check( ! TBE_Concordance::places( 'G9999', '', array() ), 'a number that does not exist has no places' );
$html = tbe_view_concordance(
	array(
		'q'  => 'G0026',
		'pg' => '2',
	)
);
check( str_contains( $html, 'in the lexicon' ) && str_contains( $html, 'tbe-study__hits' ), 'the concordance shows a word' );
check(
	! str_contains(
		tbe_view_concordance(
			array(
				'q'    => '"><script>',
				'case' => array( 'x' ),
			)
		),
		'<script'
	),
	'what is typed is escaped'
);

// Word frequency.
$john = tbe_frequency_rows( TBE_Concordance::counts( 'john' ), TBE_Concordance::counts( 'greek' ), 'distinct', '' );
check( in_array( 'G2889', array_column( array_slice( $john, 0, 15 ), 0 ), true ), '"world" stands out in John' );
check( ! array_filter( $john, static fn( $r ) => $r[4] <= 1 || $r[1] < 3 ), 'a word that stands out is used three times and more often than elsewhere' );
check( tbe_frequency_keyness( 10, 1000, 100, 10000 ) < 0.0001 && tbe_frequency_keyness( 50, 1000, 100, 10000 ) > 100, 'an even share does not stand out, five times the share does' );
check( abs( tbe_frequency_keyness( 50, 1000, 100, 10000 ) - 103.9828 ) < 0.001, 'the log-likelihood ratio takes in all four cells of the table' );
check( ! array_filter( tbe_frequency_rows( TBE_Concordance::counts( 'john' ), TBE_Concordance::counts( 'greek' ), 'once', '' ), static fn( $r ) => 1 !== $r[2] ), 'words used once are used once' );
foreach ( array(
	array(),
	array(
		'b' => 'john',
		'c' => '3',
	),
	array(
		'b'    => 'john',
		'c'    => '99',
		'show' => 'nonsense',
	),
	array(
		'b'    => 'psalms',
		'show' => 'once',
		'k'    => 'verb',
	),
) as $get ) {
	check( str_contains( tbe_view_word_frequency( $get ), 'tbe-study__facts' ), 'word frequency answers for ' . implode( ' ', $get ) );
}

// The encyclopedia.
$rows = TBE_Encyclopedia::index();
$bad  = array();
foreach ( $rows as $row ) {
	$entry = TBE_Encyclopedia::entry( (string) $row[0] );
	if ( ! $entry || $entry['n'] !== $row[1] || ! isset( TBE_Encyclopedia::kinds()[ $entry['k'] ] ) || ! $entry['r'] ) {
		$bad[] = $row[0];
		continue;
	}
	$verses = 0;
	foreach ( $entry['r'] as $book => $at ) {
		$verses += count( explode( ' ', $at ) );
		if ( ! TBE_Bible::book( (string) $book ) ) {
			$bad[] = "$row[0] $book";
		}
	}
	if ( $verses !== $row[3] ) {
		$bad[] = $row[0] . ' count';
	}
	foreach ( array( 'parents', 'from', 'siblings', 'partners', 'children' ) as $key ) {
		foreach ( (array) ( $entry[ $key ] ?? array() ) as $other ) {
			if ( ! TBE_Encyclopedia::row( (string) $other ) ) {
				$bad[] = "$row[0] $key $other";
			}
		}
	}
}
check( count( $rows ) > 4000 && ! $bad, count( $rows ) . ' entries, their books, counts and family links right ' . implode( ', ', array_slice( $bad, 0, 5 ) ) );
check( count( $rows ) === count( array_unique( array_column( $rows, 0 ) ) ), 'every entry has its own address' );
$notes = json_decode( (string) file_get_contents( TBE_DIR . '/data/encyclopedia/descriptions.json' ), true );
$bad   = array();
foreach ( $notes as $slug => $text ) {
	if ( ! TBE_Encyclopedia::row( (string) $slug ) || preg_match( "/\\w'(t|re|ll)\\b|—/u", $text ) || strlen( $text ) > 600 ) {
		$bad[] = $slug;
	}
	preg_match_all( '/((?:[123] )?[A-Z][a-z]+(?: of Songs)?) (\d+):(\d+)/', $text, $found, PREG_SET_ORDER );
	foreach ( $found as $m ) {
		if ( ! TBE_Passage::parse( $m[0] ) ) {
			$bad[] = "$slug $m[0]";
		}
	}
}
check( count( $notes ) > 200 && ! $bad, count( $notes ) . ' descriptions, each of an entry, with references that exist ' . implode( ', ', array_slice( $bad, 0, 5 ) ) );
check( ! TBE_Encyclopedia::row( 'lord' ) && TBE_Encyclopedia::row( 'immanuel' ), 'the divine name is no entry, and Immanuel has its own' );
check( count( TBE_Encyclopedia::sharing( 'mary' ) ) >= 5 && ! TBE_Encyclopedia::entry( 'mary' ) && ! TBE_Encyclopedia::entry( '../index' ), 'several share the name Mary' );
check( 'moses' === ( TBE_Encyclopedia::search( 'moses' )[0][0] ?? '' ), 'a search puts the name itself first' );
check( in_array( 'nicodemus', array_column( TBE_Encyclopedia::in_verse( 'john', 3, 1 ), 0 ), true ), 'a verse knows its names' );
foreach ( array( 'moses', 'immanuel', (string) $rows[7][0] ) as $slug ) {
	check( str_contains( tbe_view_encyclopedia_entry( TBE_Encyclopedia::entry( $slug ) ), 'STEP' ), "$slug has a page with its source" );
}

// The search of the translations.
$esv = tbe_search_bible( 'charity' );
$kjv = tbe_search_bible( 'charity', 'kjv', '1-corinthians' );
check( count( $kjv['hits'] ) > 5 && count( $esv['hits'] ) < count( $kjv['hits'] ) && 'kjv' !== ( $kjv['hits'][0]['book'] ), '"charity" is a word of the KJV' );
$both = tbe_search_all( 'charity' );
$out  = tbe_search_all( 'charity', true );
check( $both['hits'] && count( $out['hits'] ) <= count( $both['hits'] ) && ! array_filter( $out['hits'], static fn( $h ) => 4 === count( $h['in'] ) ), 'only the verses where the translations differ' );
foreach ( array( 'esv', 'kjv', 'asv', 'web' ) as $id ) {
	$own = array_map( static fn( $h ) => "$h[book] $h[chapter]:$h[verse]", tbe_search_bible( 'propitiation', $id )['hits'] );
	$in  = array_map( static fn( $h ) => "$h[book] $h[chapter]:$h[verse]", array_filter( tbe_search_all( 'propitiation' )['hits'], static fn( $h ) => in_array( $id, $h['in'], true ) ) );
	check( $own === array_values( $in ), "the search of all four finds in the $id what a search of it finds: " . count( $own ) );
}
check( array( 't' => 'esv', 'book' => '', 'differ' => false ) === tbe_search_asked( array( 't' => 'jps', 'b' => 'nowhere', 'd' => '1' ) ), 'a choice the form does not offer is dropped' ); // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing

// The rate limit.
$tbe_transients = array();
$tbe_limit      = 2;
$asked          = array_map( static fn() => tbe_rate_allows(), range( 1, 5 ) ); // Five, in case the minute turns between them.
check( true === $asked[0] && in_array( false, $asked, true ), 'costly searches over the limit are refused' );
check( ! empty( tbe_search_bible( 'mercy' )['limited'] ), 'a search over the limit says so' );
check( str_contains( tbe_rate_notice(), 'wait a minute' ), 'the notice is a plain sentence' );

echo $failures ? "$failures failed\n" : "all passed\n";
exit( $failures ? 1 : 0 );
