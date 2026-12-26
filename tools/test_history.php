<?php
/**
 * Self-test for Historical Christianity (0.10.73, 0.10.74, 0.10.75: inc/history.php, inc/bible-history.php, data/history/).
 * Run: php tools/test_history.php
 *
 * WordPress is stubbed; the texts are the bundled ones. The test checks the councils, creeds, movements, timeline and writers:
 * their fields, labels, dates, sources, passages and links, the prose rules and lengths, the filters, that every
 * page renders with ids of its own, and the wiring. It can not read the ancient sources, which are not bundled: their
 * quotations were compared with the editions named when the data was written. Exit code 0 on success.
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
foreach ( array( 'bible', 'septuagint', 'interlinear', 'dss', 'samaritan', 'manuscripts', 'text-comparisons', 'witnesses', 'gospels', 'gospel-tools', 'hubs', 'theology', 'filters', 'translations', 'passages', 'passage-page', 'evidence', 'difficulties', 'prophecies', 'lost-books', 'history', 'bible-history', 'canon', 'further', 'questions', 'which-bible', 'lexicon', 'encyclopedia', 'search' ) as $file ) {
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

$read   = static fn( string $f ): string => (string) file_get_contents( TBE_DIR . '/' . $f );
$labels = tbe_hub_labels()['confidence'];
$count  = array();
$pages  = array();
foreach ( array_keys( TBE_History::names() ) as $list ) {
	$raw = $read( "data/history/$list.json" );
	check( ! str_contains( $raw, '—' ), "$list: no em dash" );
	check( ! preg_match( "/\\b(?:don|doesn|didn|isn|wasn|can|won|couldn|wouldn|aren|weren|hasn|haven)['’]t\\b|\\b(?:it|that|there)['’]s\\b/iu", $raw ), "$list: no contraction" );
	check( ! preg_match( '/Mohd|Elfie|Juferi|\bMENJ\b|\bIA\b/', $raw ), "$list: no name of the owner" );
	$all            = TBE_History::all( $list );
	$count[ $list ] = count( $all );
	check( count( $all ) === substr_count( $raw, '"review": "pending"' ) && count( $all ) === count( array_unique( array_column( $all, 'title' ) ) ), "$list: ids and titles are unique, and each entry waits to be read" );
	foreach ( $all as $id => $e ) {
		$in = "$list $id";
		check( (bool) preg_match( '/^[a-z0-9-]+$/', $id ) && mb_strlen( $e['title'] ) <= 60 && mb_strlen( $e['summary'] ) >= 60 && mb_strlen( $e['summary'] ) <= 158 && '' !== $e['date'], "$in: address, title and summary" );
		foreach ( array_merge( $e['sources'], isset( $e['quote'] ) ? array( $e['quote']['source'] ) : array() ) as $source ) {
			check( null !== TBE_Hubs::source( $source ), "$in: source $source" );
		}
		check( (bool) $e['sources'] && ( ! isset( $e['quote'] ) || in_array( $e['quote']['source'], $e['sources'], true ) ), "$in: a quotation is from a source of the entry" );
		foreach ( $e['passages'] ?? array() as $ref ) {
			$p = TBE_Bible::parse_reference( $ref );
			check( $p && $p['vstart'] && in_array( $p['vend'], array_column( TBE_Bible::chapter( $p['book'], $p['chapter'] ) ?: array(), 'n' ), true ), "$in: $ref" );
		}
		if ( in_array( $list, TBE_History::PAGES, true ) ) {
			check( isset( $labels[ $e['assessment']['confidence'] ] ), "$in: evidence" );
			foreach ( $e['related'] as $other ) {
				check( $other !== $id && null !== TBE_History::get( $list, $other ), "$in: related $other" );
			}
		}
	}
}
check( $count['councils'] >= 19 && 6 === $count['creeds'] && 15 === $count['movements'] && $count['timeline'] >= 34 && 34 === $count['fathers'] && 37 === $count['authors'] && 23 === $count['canon'] && 21 === $count['second-temple'], 'the lists are whole: ' . implode( ', ', $count ) );
foreach ( TBE_History::all( 'councils' ) as $id => $c ) {
	check( isset( TBE_History::kinds()[ $c['kind'] ] ) && ! array_diff( $c['accepted'], array_keys( TBE_History::churches() ) ), "$id: kind and churches" );
	check( 'ecumenical' !== $c['kind'] || ! array_diff( array( 'catholic', 'orthodox' ), $c['accepted'] ), "$id: an ecumenical council is one that both count" );
}
check( 7 === count( TBE_History::filter( 'councils', '', array( 'kind' => 'ecumenical' ) ) ), 'there are seven ecumenical councils' );
foreach ( TBE_History::all( 'creeds' ) as $id => $c ) {
	check( 7 === count( array_filter( $c['compare'], 'strlen' ) ) && $c['text'] && ( '' === $c['council'] || TBE_History::get( 'councils', $c['council'] ) ), "$id: text, comparison and council" );
}
foreach ( TBE_History::all( 'fathers' ) as $id => $w ) {
	check( isset( TBE_History::periods()[ $w['period'] ], TBE_History::languages()[ $w['language'] ] ) && $w['life'] && $w['belief'] && $w['scripture'] && isset( $w['quote'] ), "$id: period, language and every section" );
	check( $w['works'] && ! array_filter( $w['works'], static fn( $x ) => '' === $x['about'] || ( isset( $x['url'] ) && ! preg_match( '#^https://www\.newadvent\.org/fathers/[0-9]+\.htm$#', $x['url'] ) ) ), "$id: works" );
}
$covered = array();
foreach ( TBE_History::all( 'authors' ) as $id => $a ) {
	check( isset( tbe_author_parts()[ $a['part'] ], tbe_author_states()[ $a['status'] ] ) && $a['says'] && $a['tradition'] && $a['evidence'] && $a['views'], "$id: part, label and every section" );
	$covered = array_merge( $covered, $a['books'] );
}
$bible = array_column( TBE_Bible::books(), 'slug' );
check( count( $covered ) === count( $bible ) && ! array_diff( $bible, $covered ), 'the authorship pages cover each of the 66 books once' );
$last = 0;
foreach ( TBE_History::all( 'canon' ) as $id => $l ) {
	check( $l['year'] >= $last && isset( tbe_canon_parts()[ $l['part'] ], $labels[ $l['confidence'] ] ) && ( ! isset( $l['ot'] ) && ! isset( $l['nt'] ) || '' !== ( $l['short'] ?? '' ) ), "$id: in order, with a part and evidence" );
	check( ! array_diff( array_merge( array_values( $l['ot'] ?? array() ), array_values( $l['nt'] ?? array() ) ), array( 'yes', 'disputed', 'reading', 'no', 'silent' ) ), "$id: the marks in the tables" );
	$last = $l['year'];
	$to   = explode( '/', ( $l['link'] ?? 'which-bible' ) . '/' );
	$own  = array( 'patristic-library' => 'fathers', 'councils' => 'councils', 'early-christian-movements' => 'movements', 'who-wrote-the-bible' => 'authors' ); // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound
	check( isset( $own[ $to[0] ] ) ? null !== TBE_History::get( $own[ $to[0] ], $to[1] ) : ( 'bible' === $to[0] ? null !== TBE_Further::book( $to[1] ) : in_array( $to[0], array( 'which-bible', 'manuscripts' ), true ) ), "$id: link " . implode( '/', $to ) );
}
check( 'silent' === TBE_History::get( 'canon', 'cyril' )['nt']['revelation'] && ! array_diff( array_slice( TBE_History::get( 'canon', 'athanasius' )['nt'], 0, 8 ), array( 'yes' ) ), 'Cyril passes over Revelation, and Athanasius has all twenty-seven' );
foreach ( TBE_History::all( 'second-temple' ) as $id => $w ) {
	check( isset( tbe_temple_kinds()[ $w['kind'] ], $labels[ $w['confidence'] ] ) && '' !== $w['bearing'] && '' !== $w['language'], "$id: kind, language and bearing" );
	check( ! isset( $w['read'] ) || 'septuagint' === $w['read'] || null !== TBE_Further::book( substr( $w['read'], 6 ) ), "$id: the text to read" );
}
$last = 0;
foreach ( TBE_History::all( 'timeline' ) as $id => $e ) {
	check( $e['year'] >= $last && isset( TBE_History::strands()[ $e['strand'] ], $labels[ $e['confidence'] ] ), "$id: in order, with a subject and evidence" );
	$last            = $e['year'];
	[ $hub, $topic ] = explode( '/', ( $e['link'] ?? 'which-bible' ) . '/' );
	$known           = array( 'councils' => 'councils', 'early-christian-movements' => 'movements' ); // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound
	check( isset( $known[ $hub ] ) ? null !== TBE_History::get( $known[ $hub ], $topic ) : ( '' === $topic ? in_array( $hub, array( 'which-bible', 'creeds', 'saviourism' ), true ) : null !== TBE_Hubs::topic( $hub, $topic ) ), "$id: link $hub/$topic" );
}

// The pages.
$pages = array(
	'councils'  => tbe_view_councils( array() ),
	'creeds'    => tbe_view_creeds(),
	'movements' => tbe_view_movements( array() ),
	'timeline'  => tbe_view_doctrine( array() ),
	'fathers'   => tbe_view_fathers( array() ),
	'authors'   => tbe_view_authors( array() ),
	'canon'     => tbe_view_canon( array() ),
	'temple'    => tbe_view_second_temple( array() ),
);
foreach ( TBE_History::all( 'councils' ) as $id => $c ) {
	$pages[ "council $id" ] = tbe_view_council( $c );
}
foreach ( TBE_History::all( 'movements' ) as $id => $m ) {
	$pages[ "movement $id" ] = tbe_view_movement( $m );
}
foreach ( TBE_History::all( 'fathers' ) as $id => $w ) {
	$pages[ "father $id" ] = tbe_view_father( $w );
}
foreach ( TBE_History::all( 'authors' ) as $id => $a ) {
	$pages[ "author $id" ] = tbe_view_author( $a );
}
foreach ( $pages as $name => $page ) {
	preg_match_all( '/ id="([^"]+)"/', $page, $m );
	check( count( $m[1] ) === count( array_unique( $m[1] ) ) && 1 === substr_count( $page, '<h1' ), "$name: one heading, and ids of its own" );
	check( substr_count( $page, '<div' ) === substr_count( $page, '</div>' ) && substr_count( $page, '<ul' ) === substr_count( $page, '</ul>' ), "$name: every element is closed" );
}
check( $count['councils'] === substr_count( $pages['councils'], 'class="tbe-hub__card"' ) && $count['timeline'] === substr_count( $pages['timeline'], 'class="tbe-history__entry"' ) && $count['fathers'] === substr_count( $pages['fathers'], 'class="tbe-hub__card"' ), 'each list shows every entry' );
check( str_contains( $pages['council nicaea-325'], '/creeds/#nicaea' ) && str_contains( $pages['creeds'], '/councils/nicaea-325/' ), 'the council and its creed link to one another' );
check( str_contains( tbe_view_councils( array( 'q' => 'zzzz' ) ), 'Nothing matches' ) && str_contains( tbe_view_councils( array( 'church' => 'east' ) ), 'nicaea-325' ), 'the filters of the councils' );
check( $pages['councils'] === tbe_view_councils( array( 'kind' => 'nonsense' ) ), 'an unknown filter value is ignored' );
check( str_contains( tbe_view_doctrine( array( 'strand' => 'spirit' ) ), 'gregory-spirit' ) && ! str_contains( tbe_view_doctrine( array( 'strand' => 'spirit' ) ), 'marcion-canon' ), 'the timeline filters by subject' );
check( array( 'ephrem' ) === array_keys( TBE_History::filter( 'fathers', '', array( 'language' => 'syriac' ) ) ) && str_contains( tbe_view_fathers( array( 'period' => 'later' ) ), 'patristic-library/leo/' ), 'the writers filter by language and period' );
check( str_contains( tbe_view_authors( array( 'status' => 'accepted' ) ), 'who-wrote-the-bible/ezekiel/' ) && ! str_contains( tbe_view_authors( array( 'status' => 'accepted' ) ), 'who-wrote-the-bible/daniel/' ), 'the books filter by the author today' );
check( str_contains( tbe_view_canon( array( 'part' => 'hebrew' ) ), 'id="josephus"' ) && ! str_contains( tbe_view_canon( array( 'part' => 'hebrew' ) ), '<table' ) && 2 === substr_count( $pages['canon'], '<table' ), 'the lists filter by part, and the whole page has two tables' );
check( str_contains( tbe_view_second_temple( array( 'kind' => 'community' ) ), 'id="temple-scroll"' ) && 21 === substr_count( $pages['temple'], 'class="tbe-history__entry"' ), 'the Second Temple writings filter by kind' );
check( str_contains( tbe_author_line( TBE_Bible::book( 'hebrews' ) ), 'who-wrote-the-bible/hebrews/' ), 'the page of a book leads to who wrote it' );
check( str_contains( tbe_history_search_items( array( 'Marcion' ) ), '/early-christian-movements/marcionites/' ) && '' === tbe_history_search_items( array() ), 'the search finds a movement' );
check( str_contains( tbe_hub_chapter_note( 'proverbs', 8 ), '/councils/nicaea-325/' ), 'Proverbs 8 lists the council of Nicaea' );

// The wiring.
foreach ( array(
	'functions.php'             => "'bible-history'",
	'inc/routes.php'            => "'^history-of-doctrine/?$'",
	'inc/reader.php'            => 'tbe_view_second_temple(',
	'inc/which-bible.php'       => "TBE_History::url( 'canon' )",
	'inc/seo.php'               => "'doctrine'",
	'inc/schema.php'            => 'TBE_History::names()',
	'inc/site-map.php'          => 'TBE_History::url(',
	'inc/passage-page.php'      => 'TBE_History::all(',
	'inc/enqueue.php'           => 'assets/css/history.css',
	'inc/site-links.php'        => "'history-of-doctrine'",
	'parts/footer.html'         => 'href="/early-christian-movements/"',
	'templates/front-page.html' => 'href="/councils/"',
) as $file => $needle ) {
	check( str_contains( $read( $file ), $needle ), "$file names the history pages" );
}
check( (bool) preg_match( "/isset\\( TBE_History::PAGES\\[ .view \\] \\).*?: array\\( 'view' => 'missing' \\);/s", substr( $read( 'inc/routes.php' ), 0, (int) strpos( $read( 'inc/routes.php' ), "'prophecy' === " ) ) ), 'an unknown council or movement is not found' );
check( ! preg_match( '/#[0-9a-f]{3,8}\b/i', $read( 'assets/css/history.css' ) ), 'the stylesheet takes its colours from the scheme' );

echo $failures ? "\n$failures failed\n" : 'ok  ' . implode( ', ', array_map( static fn( $k, $n ) => "$n $k", array_keys( $count ), $count ) ) . "\n";
exit( $failures ? 1 : 0 );
