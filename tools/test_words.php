<?php
/**
 * Self-test for the Words of Jesus (0.10.64: inc/words.php, data/gospels/words.json). Run: php tools/test_words.php
 *
 * WordPress is stubbed; the text is the bundled ESV. The test checks that every span lies inside its verse and
 * starts and ends at a quotation mark or the edge of the verse, that spans run in order, that the word counts are
 * right, that passages, audiences, notes and anchors resolve, that every quotation in a note is in the ESV, that
 * the filters do what they say and refuse other values, that the pages render with their words set apart, and that
 * the routes, sitemap, search, schema and menus name them. Exit code 0 on success.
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
function tbe_linkify_references( $html ) {
	return $html; }
require TBE_DIR . '/inc/bible.php';
require TBE_DIR . '/inc/lexicon.php';
require TBE_DIR . '/inc/search.php';
require TBE_DIR . '/inc/gospels.php';
require TBE_DIR . '/inc/hubs.php';
require TBE_DIR . '/inc/filters.php';
require TBE_DIR . '/inc/words.php';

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
			$s,
			array(
				'’' => "'",
				'‘' => "'",
				'“' => '"',
				'”' => '"',
			)
		)
	)
);

$books = TBE_Words::books();
check( array_keys( $books ) === array_merge( ...array_values( TBE_Words::PAGES ) ), 'the pages hold every book of the data file, in order' );
$letters = array_keys( TBE_Words::audiences() );
$quotes  = 0;
$whole   = '';
foreach ( array( 'matthew', 'mark', 'luke', 'john', 'acts', '1-corinthians', '2-corinthians', 'revelation' ) as $book ) {
	for ( $c = 1; $c <= (int) TBE_Bible::book( $book )['chapters']; $c++ ) {
		$whole .= implode( ' ', TBE_Words::verses( $book, $c ) ) . ' ';
	}
}
$whole = $plain( $whole );

foreach ( $books as $book => $units ) {
	$anchors = array();
	$seen    = array();
	$last    = 0;
	foreach ( $units as $unit ) {
		$at        = $book . ' ' . $unit['c'] . ':' . implode( '-', TBE_Words::range( $unit ) );
		$verses    = TBE_Words::verses( $book, (int) $unit['c'] );
		$anchors[] = TBE_Words::anchor( $book, $unit );
		$place     = 1000 * $unit['c'] + TBE_Words::range( $unit )[0];
		check( $place > $last, "$at: in the order of the book" );
		$last = $place;
		check( '' !== TBE_Words::title( $unit ), "$at: has a title" );
		check( isset( $unit['t'] ) xor null !== TBE_Gospels::passage( (string) ( $unit['p'] ?? '' ) ), "$at: its own title or a passage of the parallels" );
		check( '' !== $unit['to'] && ! array_diff( str_split( $unit['to'] ), $letters ), "$at: audience $unit[to]" );
		foreach ( $unit['v'] as $n => $spans ) {
			$text = $verses[ (int) $n ] ?? '';
			$key  = $unit['c'] . ':' . $n;
			check( '' !== $text && ! isset( $seen[ $key ] ), "$at: verse $n is in the ESV, once" );
			$seen[ $key ] = true;
			if ( 1 === $spans ) {
				continue;
			}
			$end = 0;
			foreach ( $spans as [ $from, $to ] ) {
				check( $from >= $end && $to > $from && $to <= mb_strlen( $text ), "$at: verse $n, span $from-$to lies in the verse" );
				check( 0 === $from || in_array( mb_substr( $text, $from, 1 ), array( '“', '‘' ), true ) || '—' === mb_substr( $text, $from - 1, 1 ), "$at: verse $n opens at a quotation mark: " . mb_substr( $text, $from, 20 ) );
				check( mb_strlen( $text ) === $to || (bool) preg_match( '/[”’—]/u', mb_substr( $text, $to - 1, 1 ) ), "$at: verse $n closes at a quotation mark: " . mb_substr( $text, max( 0, $to - 20 ), 20 ) );
				$end = $to;
			}
			check( implode( '', array_column( TBE_Words::split( $text, $spans ), 1 ) ) === $text, "$at: verse $n is whole when cut" );
		}
		foreach ( $unit['n'] ?? array() as [ $kind, $where, $note ] ) {
			check( in_array( $kind, array( 'speaker', 'text', 'accounts' ), true ) && (bool) preg_match( '/^(?:v|\d+(?:-\d+)?)$/', $where ), "$at: note $kind $where" );
			check( ! preg_match( "/—|n’t\\b|\\b(?:it|that|there)’s\\b/iu", $note ), "$at: the note keeps the prose rules" );
			preg_match_all( '/“([^”]{12,})”/u', $note, $m );
			foreach ( $m[1] as $quote ) {
				// The one quotation that is not in the ESV: the ending later manuscripts give the Lord's Prayer.
				if ( str_starts_with( $quote, 'For yours is the kingdom' ) ) {
					continue;
				}
				++$quotes;
				check( str_contains( $whole, rtrim( $plain( $quote ), '.,' ) ), "$at: “{$quote}” is in the ESV" );
			}
		}
	}
	check( count( $anchors ) === count( array_unique( $anchors ) ), "$book: every passage has its own anchor" );
}
[ $n_units, $n_verses, $n_words ] = TBE_Words::totals( TBE_Words::units() );
check( $n_units > 400 && $n_verses > 1900 && $n_words > 40000, "the totals ($n_units, $n_verses, $n_words)" );

// Who speaks where: places that go wrong easily.
$spoken = static function ( string $book, int $c, int $v ): string {
	foreach ( TBE_Words::books()[ $book ] as $unit ) {
		if ( (int) $unit['c'] === $c && isset( $unit['v'][ (string) $v ] ) ) {
			return TBE_Words::spoken( $book, array( 'v' => array( (string) $v => $unit['v'][ (string) $v ] ) ) + $unit );
		}
	}
	return '';
};
check( '“Follow me, and I will make you fishers of men.”' === $spoken( 'matthew', 4, 19 ), 'Matthew 4:19 without the narrator' );
check( '' === $spoken( 'matthew', 3, 17 ) && '' === $spoken( 'mark', 1, 7 ) && '' === $spoken( 'john', 1, 29 ), 'the voice from heaven and John the Baptist are not Jesus' );
check( '' === $spoken( 'john', 11, 35 ), 'a verse in which he does not speak' );
check( '' !== $spoken( 'acts', 20, 35 ) && '' !== $spoken( '1-corinthians', 11, 24 ) && '' === $spoken( 'revelation', 21, 5 ), 'Acts, Paul and Revelation' );

// The filters.
$query = static fn( array $get ): array => tbe_words_query( $get );
$run   = static fn( array $get ): array => TBE_Words::filter( $query( $get ) );
check(
	array(
		'q'      => '',
		'book'   => '',
		'to'     => '',
		'beside' => '',
		'notes'  => '',
	) === $query(
		array(
			'book'   => 'genesis',
			'to'     => '<b>',
			'beside' => '9',
			'notes'  => 'yes',
			'q'      => array( 'x' ),
		)
	),
	'values the form does not offer are dropped'
);
check( count( $run( array() ) ) === $n_units, 'no filter lists everything' );
check( count( $run( array( 'book' => 'mark' ) ) ) === count( $books['mark'] ), 'the book filter' );
foreach ( $run( array( 'to' => 'prayer' ) ) as $row ) {
	check( str_contains( $row[1]['to'], 'P' ), 'the audience filter' );
}
foreach ( $run( array( 'beside' => '1' ) ) as $row ) {
	check( 1 === TBE_Words::side_by_side( $row[1] ), 'the Gospel filter' );
}
$hits = $run( array( 'q' => 'mustard seed' ) );
check( 5 === count( $hits ), 'mustard seed is in five passages (' . count( $hits ) . ')' );
check( array() === $run( array( 'q' => '"voice of one crying"' ) ), 'search reads his words only' );
$one = tbe_view_words( array( 'q' => 'mustard seed' ) );
check( str_contains( $one, '<mark>mustard</mark>' ) && 5 === substr_count( $one, '<article' ) && str_contains( $one, 'value="mustard seed"' ), 'the list marks the words and keeps the form filled in' );
$many = tbe_view_words(
	array(
		'to' => 'disciples',
		'pg' => '2',
	)
);
check( TBE_Words::PER_PAGE === substr_count( $many, '<article' ) && str_contains( $many, 'rel="prev"' ) && str_contains( $many, '?to=disciples&pg=3#results' ), 'long lists come in pages' );
check( ! str_contains( tbe_view_words( array( 'q' => '"><script>alert(1)</script>' ) ), '<script' ), 'what is typed is escaped' );
check( str_contains( tbe_view_words( array( 'q' => 'zebra' ) ), 'No passage matches' ), 'an empty list says so' );

// The pages.
$landing = tbe_view_words( array() );
check( 1 === substr_count( $landing, '<h1' ) && 6 === substr_count( $landing, '<th scope="row">' ) && str_contains( $landing, 'id="method"' ), 'the landing page: six pages and the method' );
foreach ( array_keys( TBE_Words::PAGES ) as $page ) {
	$html = tbe_view_words_page( $page );
	check( 1 === substr_count( $html, '<h1' ) && substr_count( $html, '<article' ) === count( TBE_Words::units( $page ) ), "$page: every passage is on the page" );
	check( ! preg_match( '/Mohd|Elfie|Juferi|\bMENJ\b/i', $html . $landing ), "$page: no name of the owner" );
	check( ! str_contains( $html, 'tbe-words__said"></span>' ), "$page: no empty mark" );
	preg_match_all( '/ id="([^"]+)"/', $html, $m );
	check( count( $m[1] ) === count( array_unique( $m[1] ) ), "$page: ids are unique" );
}
check( str_contains( tbe_words_chapter_note( 'john', 3 ), '/words-of-jesus/john/#john-3"' ) && '' === tbe_words_chapter_note( 'romans', 8 ) && '' === tbe_words_chapter_note( 'luke', 1 ), 'the note under a chapter' );
check( str_contains( tbe_words_search_note( 'mustard seed' ), '5 passages' ) && '' === tbe_words_search_note( 'zebra' ) && '' === tbe_words_search_note( '' ), 'the note on the search page' );

// The wiring.
$read = static fn( string $f ): string => (string) file_get_contents( TBE_DIR . '/' . $f );
foreach ( array(
	'functions.php'             => "'words'",
	'inc/routes.php'            => "'^words-of-jesus/([a-z-]+)/?$'",
	'inc/reader.php'            => 'tbe_words_chapter_note(',
	'inc/seo.php'               => "case 'words-page':",
	'inc/schema.php'            => "'words-page' === \$request['view']",
	'inc/site-map.php'          => 'TBE_Words::PAGES',
	'inc/site-links.php'        => "'words-of-jesus'",
	'inc/search.php'            => 'tbe_words_search_note(',
	'inc/enqueue.php'           => 'assets/css/words.css',
	'parts/footer.html'         => 'href="/words-of-jesus/"',
	'templates/front-page.html' => 'href="/words-of-jesus/"',
) as $file => $needle ) {
	check( str_contains( $read( $file ), $needle ), "$file names the Words of Jesus" );
}
check( ! preg_match( '/#[0-9a-f]{3,8}\b/i', $read( 'assets/css/words.css' ) ), 'the stylesheet takes its colours from the scheme' );

if ( $failures ) {
	echo "\n$failures failure(s).\n";
	exit( 1 );
}
echo "test_words: OK ($n_units passages, $n_verses verses, $quotes quotations in notes)\n";
