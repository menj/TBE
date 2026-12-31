<?php
/**
 * Self-test for the evidence database, the questions index and the types of commentary (0.10.65: inc/evidence.php,
 * inc/questions.php, inc/note-types.php, inc/filters.php, data/evidence/). Run: php tools/test_evidence.php
 *
 * WordPress is stubbed; the Bible text is the bundled ESV. The test checks that every proposition has passages on
 * more than one side, that each quotation in a note is in the passage it stands under, word for word, and every
 * other quotation is in one of its passages or on the short list of quoted variants, that words, sources, variants,
 * questions and related propositions resolve, the prose rules and the lengths, that every page renders, that the
 * index lists every question once and its links lead to anchors and studies that exist, the filters, the types a
 * pack entry gets, and the wiring. Exit code 0 on success.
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
function wp_strip_all_tags( $s ) {
	return strip_tags( (string) $s ); }
function get_bloginfo() {
	return 'The Bible Exposed'; }
function tbe_commentary_for_chapter() {
	return array(); }
function tbe_linkify_references( $html ) {
	return $html; }
require TBE_DIR . '/inc/bible.php';
require TBE_DIR . '/inc/lexicon.php';
require TBE_DIR . '/inc/search.php';
require TBE_DIR . '/inc/manuscripts.php';
require TBE_DIR . '/inc/text-comparisons.php';
require TBE_DIR . '/inc/witnesses.php';
require TBE_DIR . '/inc/gospels.php';
require TBE_DIR . '/inc/gospel-tools.php';
require TBE_DIR . '/inc/hubs.php';
require TBE_DIR . '/inc/theology.php';
require TBE_DIR . '/inc/filters.php';
require TBE_DIR . '/inc/evidence.php';
require TBE_DIR . '/inc/difficulties.php';
require TBE_DIR . '/inc/prophecies.php';
require TBE_DIR . '/inc/lost-books.php';
require TBE_DIR . '/inc/plans.php';
require TBE_DIR . '/inc/history.php';
require TBE_DIR . '/inc/questions.php';
require TBE_DIR . '/inc/note-types.php';

$failures = 0;
function check( bool $ok, string $what ): void {
	global $failures;
	if ( ! $ok ) {
		++$failures;
		echo "FAIL  $what\n";
	}
}
$plain  = static fn( string $s ): string => mb_strtolower( trim( (string) preg_replace( '/\s+/u', ' ', str_replace( array( '’', '‘', '“', '”', '"', "'" ), '', strip_tags( $s ) ) ) ) );
$esv    = static function ( string $ref ) use ( $plain ): string {
	$p    = TBE_Bible::parse_reference( $ref );
	$text = '';
	foreach ( $p && $p['vstart'] ? TBE_Bible::chapter( $p['book'], $p['chapter'] ) ?: array() : array() as $v ) {
		if ( $v['n'] >= $p['vstart'] && $v['n'] <= $p['vend'] ) {
			$text .= $v['t'] . ' ';
		}
	}
	return $plain( $text );
};
$quotes = static function ( string $text ) use ( $plain ): array {
	preg_match_all( '/“([^”]+)”/u', $text, $m );
	return array_map( static fn( $q ) => rtrim( $plain( $q ), '.!,' ), $m[1] );
};
$read   = static fn( string $f ): string => (string) file_get_contents( TBE_DIR . '/' . $f );

$all    = TBE_Evidence::all();
$labels = tbe_hub_labels();
$raw    = $read( 'data/evidence/propositions.json' );
$quoted = 0;
$titles = array();
// Quoted, and not from the ESV: readings of manuscripts and versions, a literal rendering, and Philippians 1:1.
$other = array( 'sons of israel', 'angels of god', 'god', 'son', 'the only god', 'the only son', 'who', 'which', 'nor the son', 'father, forgive them', 'cleansing all foods', 'deacons', 'third hour', 'the prophet', 'sixth', 'third', 'faith alone', 'one', 'forever', 'shades', 'relent', 'change his mind', 'regret', 'keep on sinning', 'all people' );

check( count( $all ) >= 25 && count( $all ) === substr_count( $raw, '"statement"' ), 'every proposition has an id of its own (' . count( $all ) . ')' );
check( null === TBE_Evidence::get( 'none' ) && ! preg_match( '/—/u', $raw ), 'no other name is a proposition, and no em dash' );
check( ! preg_match( "/\\b(?:don|doesn|didn|isn|wasn|can|won|couldn|wouldn|aren|weren|hasn|haven)['’]t\\b|\\b(?:it|that|there)['’]s\\b/iu", $raw ), 'no contraction' );

foreach ( $all as $id => $p ) {
	$titles[] = $p['title'];
	check( (bool) preg_match( '/^[a-z0-9-]+$/', $id ) && mb_strlen( $p['summary'] ) <= 158 && mb_strlen( $p['title'] ) <= 42, "$id: address and lengths" );
	check( count( TBE_Evidence::refs( $p, 'supports' ) ) >= 2 && count( TBE_Evidence::refs( $p, 'qualifies' ) ) + count( TBE_Evidence::refs( $p, 'conflicts' ) ) >= 2, "$id: passages on more than one side" );
	check( isset( $labels['confidence'][ $p['assessment']['confidence'] ], $labels['reception'][ $p['assessment']['reception'] ] ) && count( $p['readings'] ) >= 2 && $p['language'], "$id: labels, readings and words" );
	check( ! array_diff( $p['subjects'], array_keys( TBE_Theology::all() ) ) && $p['subjects'], "$id: subjects" );
	check( count( $p['evidence'] ) === count( array_unique( TBE_Evidence::refs( $p ) ) ), "$id: a passage stands on one side only" );
	$every = '';
	foreach ( $p['evidence'] as $row ) {
		$text   = $esv( $row['ref'] );
		$every .= $text . ' ';
		check( '' !== $text && isset( TBE_Evidence::sides()[ $row['side'] ] ) && '' !== $row['note'], "$id: {$row['ref']}" );
		foreach ( $quotes( $row['note'] ) as $q ) {
			++$quoted;
			check( str_contains( $text, $q ), "$id: \"$q\" is in {$row['ref']}" );
		}
	}
	foreach ( $quotes( implode( ' ', array_merge( $p['language'], array_column( $p['readings'], 'text' ), array_column( $p['variants'], 'note' ), array( $p['assessment']['text'] ) ) ) ) as $q ) {
		check( str_contains( $every, $q ) || in_array( $q, $other, true ), "$id: \"$q\" is in one of its passages" );
	}
	foreach ( $p['words'] as $word ) {
		check( null !== TBE_Lexicon::entry( $word ), "$id: word $word" );
	}
	foreach ( $p['variants'] as $variant ) {
		check( TBE_Manuscripts::has_page( $variant['passage'] ), "$id: variant {$variant['passage']}" );
	}
	foreach ( $p['questions'] as $key ) {
		check( null !== TBE_Questions::get( $key ), "$id: question $key" );
	}
	foreach ( $p['related'] as $other_id ) {
		check( $other_id !== $id && null !== TBE_Evidence::get( $other_id ), "$id: related $other_id" );
	}
	foreach ( $p['sources'] as $source ) {
		check( null !== TBE_Hubs::source( $source ), "$id: source $source" );
	}
	$view = tbe_view_evidence_page( $p );
	check( 1 === substr_count( $view, '<h1' ) && substr_count( $view, 'tbe-hub__passage' ) === count( $p['evidence'] ), "$id: renders every passage" );
	preg_match_all( '/ id="([^"]+)"/', $view, $m );
	check( count( $m[1] ) === count( array_unique( $m[1] ) ), "$id: ids are unique" );
	check( ! preg_match( '/Mohd|Elfie|Juferi|\bMENJ\b/i', $view ), "$id: no name of the owner" );
	$summary = tbe_evidence_summary( $p );
	check( str_starts_with( $summary, $p['statement'] ) && str_ends_with( $summary, "https://thebible.exposed/evidence/$id/" ) && ! str_contains( $summary, '<' ), "$id: the summary is plain text with its address" );
}
check( count( $titles ) === count( array_unique( $titles ) ), 'titles are unique' );
check( $quoted > 120, "quotations checked ($quoted)" );

// The filters and the list.
$with = static fn( array $get ): array => array_keys( TBE_Evidence::filter( tbe_evidence_query( $get ) ) );
check( count( $all ) === count( $with( array() ) ) && count( $all ) === count( $with( array( 'subject' => 'nothing', 'evidence' => array( 'x' ), 'book' => '../esv' ) ) ), 'an unknown value is no filter' ); // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound
check( in_array( 'jesus-is-called-god', $with( array( 'subject' => 'christology' ) ), true ) && ! in_array( 'jesus-and-divorce', $with( array( 'subject' => 'christology' ) ), true ), 'the subject filter' );
check( array( 'warnings-can-be-withdrawn', 'forgiveness-without-sacrifice' ) === array_reverse( $with( array( 'book' => 'jonah' ) ) ), 'the book filter' );
check( array( 'jesus-and-divorce' ) === $with( array( 'q' => 'divorce certificate' ) ) && array() === $with( array( 'q' => 'zebra' ) ), 'the words filter' );
$list = tbe_view_evidence( array() );
check( substr_count( $list, 'tbe-evidence__card"' ) === count( $all ) && 1 === substr_count( $list, '<h1' ) && ! str_contains( $list, 'role="status"' ), 'the list has every proposition once' );
$list = tbe_view_evidence( array( 'evidence' => 'disputed' ) );
check( str_contains( $list, 'role="status"' ) && str_contains( $list, '<option value="disputed" selected>' ), 'a filtered list says how many and keeps the choice' );
check( str_contains( tbe_view_evidence( array( 'q' => '"><script>' ) ), 'value="&quot;&gt;' ), 'the search words are escaped' );

// The questions index.
$questions = TBE_Questions::all();
$expected  = 0;
foreach ( TBE_Theology::all() as $id => $subject ) {
	$expected += count( TBE_Theology::section( (string) $id )['questions'] ?? array() ) + count( TBE_Hubs::topics( (string) $id ) );
}
check( $expected === count( $questions ) && $expected >= 92, "every question is listed ($expected)" );
$index = tbe_view_questions( array() );
check( substr_count( $index, 'tbe-evidence__weight"' ) === $expected && str_contains( $index, "$expected questions" ), 'the index draws every question once' );
foreach ( TBE_Theology::sections() as $id => $section ) {
	$view = tbe_view_theology_section( $section );
	foreach ( $section['questions'] as $q ) {
		check( str_contains( $index, "/$id/#{$q['id']}\"" ) && str_contains( $view, "id=\"{$q['id']}\"" ), "$id#{$q['id']}: the link leads to its anchor" );
	}
}
$found = TBE_Questions::filter( tbe_evidence_query( array( 'subject' => 'saviourism', 'evidence' => 'disputed' ) ) ); // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound
check( array( 'saviourism/substitution', 'saviourism/penal-substitution', 'saviourism/universal-salvation' ) === array_keys( $found ), 'two filters together' );

// The links between them.
check( str_contains( tbe_hub_chapter_note( 'james', 2 ), '/evidence/justified-by-faith/' ), 'a chapter lists the propositions that read it' );
check( str_contains( tbe_hub_search_results( array( 'Nineveh' ) ), '/evidence/warnings-can-be-withdrawn/' ), 'the search page finds propositions' );
check( str_contains( tbe_view_hub_topic( TBE_Hubs::hub( 'saviourism' ), TBE_Hubs::topic( 'saviourism', 'faith-and-works' ) ), '/evidence/justified-by-faith/' ) && str_contains( tbe_view_theology_section( TBE_Theology::section( 'christology' ) ), '/evidence/jesus-is-called-god/' ), 'studies and subjects link to the evidence' );

// The types of commentary.
check( array( 'linguistic', 'textual', 'historical', 'comparative', 'theological', 'patristic', 'interreligious', 'ethical', 'exegetical' ) === array_keys( tbe_note_types() ), 'the nine types' );
check( '' === tbe_note_label_key( 'confidence', 'mainstream' ) && 'probable' === tbe_note_label_key( 'confidence', 'probable' ) && '' === tbe_note_label_key( 'reception', array( 'x' ) ), 'only the labels of a kind are kept' );
$types = array();
foreach ( glob( TBE_DIR . '/data/commentary/*.json' ) as $file ) {
	$pack = json_decode( (string) file_get_contents( $file ), true );
	foreach ( $pack['entries'] as $entry ) {
		$got = tbe_pack_types( $entry );
		check( $got && ! array_diff( $got, array_keys( tbe_note_types() ) ), $entry['key'] . ': has a type' );
		$types = array_merge( $types, $got );
	}
}
check( 5 < count( array_unique( $types ) ), 'the packs use several types' );

// The wiring.
foreach ( array(
	'functions.php'              => "'evidence', 'difficulties', 'prophecies', 'lost-books', 'plans', 'notebook', 'history', 'questions'",
	'inc/routes.php'             => "'^evidence/([a-z0-9-]+)/?$'",
	'inc/reader.php'             => 'tbe_view_questions(',
	'inc/seo.php'                => "case 'evidence-page':",
	'inc/schema.php'             => "'evidence-page'",
	'inc/site-links.php'         => "'evidence', 'genealogy', 'graph', 'questions'",
	'inc/enqueue.php'            => 'assets/js/evidence.js',
	'inc/article.php'            => 'tbe_note_meta_items(',
	'inc/starter-commentary.php' => 'tbe_pack_set_types(',
	'inc/update-steps.php'       => "'0.10.65' => array( 'note_types' )",
	'parts/footer.html'          => 'href="/questions/"',
	'templates/front-page.html'  => 'href="/evidence/"',
) as $file => $needle ) {
	check( str_contains( $read( $file ), $needle ), "$file names the new sections" );
}
foreach ( array( 'evidence', 'filters' ) as $sheet ) {
	check( ! preg_match( '/#[0-9a-f]{3,8}\b/i', $read( "assets/css/$sheet.css" ) ), "$sheet.css takes its colours from the scheme" );
}

if ( $failures ) {
	echo "\n$failures failure(s).\n";
	exit( 1 );
}
echo 'test_evidence: OK (' . count( $all ) . " propositions, $quoted quotations in notes, $expected questions)\n";
