<?php
/**
 * Self-test for the lost books (0.10.72: inc/lost-books.php, data/lost/books.json).
 * Run: php tools/test_lost_books.php
 *
 * WordPress is stubbed; the texts are the bundled ones. The test checks that every quotation is in a passage of its
 * entry, word for word, that each entry has its group, state, evidence and sources, that every link on this site
 * resolves, the prose rules and lengths, the filters, that the page renders, and the wiring. Exit code 0 on success.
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
foreach ( array( 'bible', 'septuagint', 'interlinear', 'dss', 'samaritan', 'manuscripts', 'text-comparisons', 'witnesses', 'gospels', 'gospel-tools', 'hubs', 'theology', 'filters', 'translations', 'passages', 'passage-page', 'evidence', 'difficulties', 'prophecies', 'lost-books', 'history', 'questions', 'which-bible', 'lexicon', 'encyclopedia', 'search' ) as $file ) {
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
$raw    = $read( 'data/lost/books.json' );
check( ! str_contains( $raw, '—' ), 'no em dash' );
check( ! preg_match( "/\\b(?:don|doesn|didn|isn|wasn|can|won|couldn|wouldn|aren|weren|hasn|haven)['’]t\\b|\\b(?:it|that|there)['’]s\\b/iu", $raw ), 'no contraction' );
check( ! preg_match( '/Mohd|Elfie|Juferi|\bMENJ\b|\bIA\b/', $raw ), 'no name of the owner' );
check( 'pending' === json_decode( $raw, true )['review'], 'the texts wait for the owner to read them' );

$all    = TBE_Lost::all();
$labels = tbe_hub_labels();
$quoted = 0;
// Quoted, and not the ESV of a passage of the entry: the Greek of Numbers 21:14 and 1 Kings 8:53, and single words.
$other = array( 'therefore it is said in a book, a war of the lord has set on fire zoob', 'the book of the song', 'song', 'upright', 'prophets', 'what no eye has seen', 'nor is there any doubt that many others are lost', 'wrote many things which are not extant now', 'i wrote', 'in ephesus' );
foreach ( array(
	'numbers'    => array( 21, 14, 'Therefore it is said in a book, A war of the Lord has set on fire Zoob' ),
	'3-kingdoms' => array( 8, 53, 'the book of the song' ),
) as $slug => [ $chapter, $verse, $words ] ) {
	$greek = json_decode( $read( "data/lxx/$slug.json" ), true );
	$row   = array_column( array_column( $greek['chapters'], null, 'n' )[ $chapter ]['verses'], 't', 'n' );
	check( str_contains( $row[ $verse ], $words ), "the Greek $slug $chapter:$verse says so" );
}
check( count( $all ) >= 33 && count( $all ) === substr_count( $raw, '"identified"' ), 'every writing has an id of its own (' . count( $all ) . ')' );
foreach ( $all as $id => $b ) {
	check( (bool) preg_match( '/^[a-z0-9-]+$/', $id ) && mb_strlen( $b['title'] ) <= 48 && mb_strlen( $b['summary'] ) >= 40 && mb_strlen( $b['summary'] ) <= 158, "$id: address and lengths" );
	check( isset( TBE_Lost::groups()[ $b['group'] ], TBE_Lost::states()[ $b['state'] ], $labels['confidence'][ $b['confidence'] ] ), "$id: group, state and evidence" );
	check( ( 'quran' === $b['group'] ) === ( '' !== $b['quran'] ) && ( $b['refs'] || '' !== $b['quran'] ) && $b['sources'], "$id: where it is named, and sources" );
	$every = '';
	foreach ( $b['refs'] as $ref ) {
		$text   = $esv( $ref );
		$every .= $text . ' ';
		check( '' !== $text, "$id: $ref" );
	}
	$rest = $b['title'] . ' ' . $b['text'] . ' ' . $b['identified'];
	foreach ( $quotes( $rest ) as $q ) {
		++$quoted;
		check( str_contains( $every, $q ) || in_array( $q, $other, true ), "$id: \"$q\" is in one of its passages" );
	}
	preg_match_all( '#href="/([a-z-]+)/(?:([a-z0-9-]+)/)?#', $rest . ( '' !== $b['read'] ? ' href="' . $b['read'] : '' ), $links, PREG_SET_ORDER );
	foreach ( $links as $l ) {
		$name = $l[2] ?? '';
		check( 'bible' === $l[1] ? null !== TBE_Bible::book( $name ) || is_file( TBE_DIR . "/data/further/$name.json" ) : ( 'prophetology' === $l[1] ? null !== TBE_Hubs::topic( 'prophetology', $name ) : in_array( $l[1], array( 'prophecies', 'parallels' ), true ) ), "$id: link $l[0]" );
	}
	foreach ( $b['sources'] as $source ) {
		check( null !== TBE_Hubs::source( $source ), "$id: source $source" );
	}
}
check( count( $all ) === count( array_unique( array_column( $all, 'title' ) ) ) && $quoted > 35, "titles are unique and $quoted quotations were checked" );
foreach ( array_keys( TBE_Lost::states() ) as $state ) {
	$found = TBE_Lost::filter( tbe_lost_query( array( 'state' => $state ) ) );
	check( $found && ! array_filter( $found, static fn( $b ) => $state !== $b['state'] ), "the filter finds the $state ones" );
}
check( array( 'jashar' ) === array_keys( TBE_Lost::filter( tbe_lost_query( array( 'q' => 'Venice' ) ) ) ), 'words find a writing' );
check( isset( TBE_Lost::for_chapter( 'joshua', 10 )['jashar'], TBE_Lost::filter( tbe_lost_query( array( 'book' => 'jude' ) ) )['enoch'] ), 'a chapter and a book find their writings' );
check( count( $all ) === count( TBE_Lost::filter( tbe_lost_query( array( 'state' => 'nonsense' ) ) ) ), 'an unknown filter value is ignored' );
$page = tbe_view_lost_books( array() );
check( substr_count( $page, 'class="tbe-lost__entry"' ) === count( $all ) && 1 === substr_count( $page, '<h1' ), 'the page lists each writing once' );
preg_match_all( '/ id="([^"]+)"/', $page, $m );
check( count( $m[1] ) === count( array_unique( $m[1] ) ), 'ids are unique' );
check( str_contains( tbe_view_lost_books( array( 'q' => 'zzzz' ) ), 'No writing matches' ), 'an empty result says so' );
check( str_contains( tbe_lost_search_items( array( 'jashar' ) ), '/lost-books/#jashar' ) && '' === tbe_lost_search_items( array() ), 'the search finds a writing' );
check( str_contains( tbe_hub_chapter_note( 'joshua', 10 ), '/lost-books/#jashar' ), 'Joshua 10 lists the book of Jashar' );

// The wiring.
foreach ( array(
	'functions.php'             => "'lost-books'",
	'inc/routes.php'            => "'^lost-books/?$'",
	'inc/reader.php'            => 'tbe_view_lost_books(',
	'inc/seo.php'               => "'lost-books'",
	'inc/schema.php'            => 'TBE_Lost',
	'inc/site-map.php'          => 'TBE_Lost::url()',
	'inc/passage-page.php'      => 'TBE_Lost::all()',
	'inc/enqueue.php'           => 'assets/css/lost-books.css',
	'inc/site-links.php'        => "'lost-books'",
	'parts/footer.html'         => 'href="/lost-books/"',
	'templates/front-page.html' => 'href="/lost-books/"',
) as $file => $needle ) {
	check( str_contains( $read( $file ), $needle ), "$file names the lost books" );
}
check( ! preg_match( '/#[0-9a-f]{3,8}\b/i', $read( 'assets/css/lost-books.css' ) ), 'the stylesheet takes its colours from the scheme' );

echo $failures ? "\n$failures failed\n" : 'ok  ' . count( $all ) . " writings, $quoted quotations\n";
exit( $failures ? 1 : 0 );
