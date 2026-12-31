<?php
/**
 * Self-test for the subject hubs (0.10.62: inc/hubs.php, data/hubs/). Run: php tools/test_hubs.php
 *
 * WordPress is stubbed; the Bible text is the bundled ESV and the words are the bundled lexicon. The test checks
 * that every subject and research question has its study, that every passage exists, that every quotation listed
 * for a study is in the ESV word for word and stands in the study's text, that sources, words and related studies
 * resolve, the labels, the prose rules, title and description lengths, that both landing pages and every study
 * render, and that the addresses, the one 301, the sitemap, search, schema and styles name the hubs.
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

$expect = array(
	'peccatism'  => array( 'origin-of-sin', 'original-sin', 'inherited-guilt', 'human-depravity', 'innocence-of-children', 'free-will', 'sin-and-law', 'repentance-and-forgiveness', 'righteous-before-christ', 'augustine-and-pelagius', 'ancestral-sin', 'immaculate-conception', 'denominations' ),
	'saviourism' => array( 'god-as-saviour', 'salvation-words', 'human-saviours', 'jesus-as-saviour', 'salvation-before-jesus', 'blood-atonement', 'forgiveness-without-blood', 'substitution', 'penal-substitution', 'ransom', 'christus-victor', 'moral-influence', 'faith-and-works', 'salvation-according-to-jesus', 'pauline-soteriology', 'universal-salvation', 'exclusivism-inclusivism', 'atonement-theories', 'denominations' ),
	'worship'    => array( 'prostration', 'hours-of-prayer', 'direction-of-prayer', 'washing-before-prayer', 'fasting', 'almsgiving', 'clean-and-unclean', 'pork', 'blood', 'wine', 'circumcision', 'circumcision-and-paul', 'pilgrimage', 'head-covering' ),
);
// The subject of Theological Studies that has studies too (0.10.64). Its own page is checked by test_theology.php.
$ethics = array( 'hebrew-ethics', 'jewish-context', 'justice-and-the-poor', 'ethics-of-jesus', 'kingdom-of-god', 'sermon-on-the-mount', 'interior-morality', 'love-of-enemies', 'forgiveness-between-people', 'wealth-and-renunciation', 'jesus-and-the-law', 'religious-observance', 'religious-institutions', 'asceticism', 'pauline-ethics', 'jesus-and-paul', 'ethics-and-salvation', 'community-of-goods', 'household-and-slavery', 'church-and-state' );
// Since 0.10.71 Prophetology has studies as well.
$prophets = array( 'deuteronomy-18', 'from-your-brothers', 'waiting-for-the-prophet', 'moses-and-jesus', 'moses-and-muhammad', 'paraclete-sayings', 'paraclete-and-spirit', 'who-the-paraclete-is', 'hagar-and-ishmael', 'the-blessing-of-ishmael', 'the-sons-of-ishmael', 'paran', 'ishmael-in-later-tradition', 'calling-of-a-prophet', 'the-prophets-commission', 'prophets-and-the-spirit', 'women-prophets', 'prophets-beyond-israel', 'scrolls-of-abraham-and-moses', 'the-end-of-prophecy' );
// And since 0.10.72 Theology Proper.
$unity    = array( 'the-shema', 'gods-beside-god', 'god-without-image', 'jesus-and-the-shema', 'what-worship-means', 'to-whom-jesus-prayed', 'the-same-god', 'unity-compared' );
$quoted   = 0;
$titles   = array();
$labels   = tbe_hub_labels();
$cited_by = array();
foreach ( TBE_Theology::sections() as $section ) {
	$cited_by = array_merge( $cited_by, $section['sources'] );
}
$sources = json_decode( (string) file_get_contents( TBE_DIR . '/data/hubs/sources.json' ), true );
foreach ( TBE_Evidence::all() as $proposition ) {
	$cited_by = array_merge( $cited_by, $proposition['sources'] );
}
$used = $cited_by;
check( array_keys( $expect ) === array_keys( TBE_Hubs::all() ), 'the hubs load' );
check( array( 'peccatism', 'saviourism', 'worship', 'biblical-ethics', 'prophetology', 'theology-proper' ) === array_keys( TBE_Hubs::parents() ) && null === TBE_Hubs::hub( 'biblical-ethics' ) && null === TBE_Hubs::parent( 'christology' ), 'three subjects have studies, and none is a hub' );
check( array_keys( TBE_Hubs::topics( 'biblical-ethics' ) ) === $ethics, 'biblical-ethics: the studies, in order' );
check( str_contains( TBE_Hubs::parent( 'biblical-ethics' )['description'], count( $ethics ) . ' studies' ), 'biblical-ethics: the count of studies is right' );
check( array_keys( TBE_Hubs::topics( 'prophetology' ) ) === $prophets && str_contains( TBE_Hubs::parent( 'prophetology' )['description'], count( $prophets ) . ' studies' ), 'prophetology: the studies, in order, and their count' );
check( array_keys( TBE_Hubs::topics( 'theology-proper' ) ) === $unity && str_contains( TBE_Hubs::parent( 'theology-proper' )['description'], count( $unity ) . ' studies' ), 'theology-proper: the studies, in order, and their count' );
check( null === TBE_Hubs::hub( 'saviorism' ) && null === TBE_Hubs::hub( '../canons' ), 'no other name is a hub' );

foreach ( TBE_Hubs::all() as $id => $hub ) {
	$topics = TBE_Hubs::topics( $id );
	check( ! array_diff( $expect[ $id ], array_keys( $topics ) ) && count( $topics ) === count( $expect[ $id ] ), "$id: every subject has its study" );
	check( str_contains( $hub['description'], count( $topics ) . ' studies' ) && str_contains( (string) file_get_contents( TBE_DIR . '/templates/front-page.html' ), 'in ' . count( $topics ) . ' studies' ), "$id: the count of studies is right" );
	check( mb_strlen( $hub['description'] ) <= 158, "$id: description length" );
	check( count( $hub['questions'] ) >= 4, "$id: the research questions" );
	foreach ( $hub['questions'] as $q ) {
		check( $q['topics'] && ! array_diff( $q['topics'], array_keys( $topics ) ), "$id: \"{$q['q']}\" names its studies" );
	}
	foreach ( $hub['words'] as $w ) {
		check( null !== TBE_Lexicon::entry( $w[0] ), "$id: word $w[0]" );
	}
	foreach ( $hub['timeline'] as $row ) {
		check( '' === $row[2] || 1 === preg_match( '#^/(peccatism|saviourism|worship)/([a-z-]+)/$#', $row[2], $m ) && in_array( $m[2], $expect[ $m[1] ], true ) || str_starts_with( $row[2], '/bible/' ), "$id: timeline link $row[2]" );
	}
	$cited = $hub['further'];
	foreach ( $hub['table']['rows'] as $row ) {
		$cited = array_merge( $cited, (array) end( $row ) );
	}
	$page = tbe_view_hub( $hub );
	foreach ( array( 'questions', 'studies', 'words', 'compared', 'timeline', 'reading' ) as $part ) {
		check( str_contains( $page, 'id="' . $part . '"' ), "$id: the landing page has its $part" );
	}
	check( substr_count( $page, 'class="tbe-hub__card"' ) === count( $topics ), "$id: a card for each study" );
	check( ! preg_match( '/Mohd|Elfie|Juferi|\bMENJ\b/i', $page ), "$id: no name of the owner" );
	check( ! array_diff( $cited, array_keys( $sources ) ), "$id: the landing page's sources resolve" );
	$used   = array_merge( $used, $cited );
	$others = implode( ' ', array_merge( ...array_column( $hub['topics'], 'related' ) ) );
	check( str_contains( $others, ( 'saviourism' === $id ? 'peccatism' : 'saviourism' ) . '/' ), "$id: links to another hub" );
}

// Every study, of the hubs and of the subject.
$linked = array();
foreach ( TBE_Hubs::parents() as $id => $hub ) {
	$topics = TBE_Hubs::topics( $id );
	$listed = array_merge( ...array_column( $hub['groups'], 'topics' ) );
	$cited  = array();
	check( count( $listed ) === count( array_unique( $listed ) ) && ! array_diff( array_keys( $topics ), $listed ), "$id: every study is in one group" );
	foreach ( $topics as $key => $t ) {
		$at = "$id/$key";
		check( mb_strlen( $t['title'] . ' | The Bible Exposed' ) < 60 && ! isset( $titles[ $t['title'] ] ), "$at: a short title of its own" );
		$titles[ $t['title'] ] = true;
		check( mb_strlen( $t['summary'] ) >= 60 && mb_strlen( $t['summary'] ) <= 158, "$at: summary length" );
		check( $t['passages'] && $t['context'] && $t['language'] && count( $t['readings'] ) >= 2 && $t['sources'], "$at: evidence, readings and sources" );
		foreach ( array_merge( $t['passages'], $t['see'] ) as $ref ) {
			check( '' !== $esv( $ref ), "$at: $ref exists" );
		}
		$text = $plain( implode( ' ', array_merge( $t['context'], $t['language'], array_column( $t['readings'], 'text' ), $t['history'], array( $t['assessment']['text'] ) ) ) );
		foreach ( $t['quotes'] as [ $ref, $quote ] ) {
			++$quoted;
			check( str_contains( $esv( $ref ), $plain( $quote ) ), "$at: \"$quote\" is in $ref" );
			check( str_contains( $text, $plain( $quote ) ), "$at: \"$quote\" stands in the study" );
		}
		foreach ( $t['words'] as $n ) {
			check( null !== TBE_Lexicon::entry( $n ), "$at: word $n" );
		}
		foreach ( $t['related'] as $path ) {
			[ $h, $k ] = explode( '/', $path );
			check( null !== TBE_Hubs::topic( $h, $k ) && $path !== $at, "$at: related $path" );
		}
		$cited = array_merge( $cited, $t['sources'] );
		check( isset( $labels['confidence'][ $t['assessment']['confidence'] ], $labels['reception'][ $t['assessment']['reception'] ] ), "$at: labels" );
		$view = tbe_view_hub_topic( $hub, $t );
		foreach ( $t['elsewhere'] ?? array() as $page_id ) {
			$page     = TBE_Hubs::elsewhere( $page_id );
			$linked[] = $page_id;
			check( $page && str_contains( $view, 'href="' . $page['url'] . '"' ) && str_contains( $view, $page['name'] . ', ' . $page['about'] ), "$at: links to $page_id and says what kind of site it is" );
		}
		check( substr_count( $view, 'tbe-hub__passage' ) === count( $t['passages'] ), "$at: every passage is quoted on the page" );
		check( str_contains( $view, 'id="assessment"' ) && str_contains( $view, 'id="sources"' ) && 1 === substr_count( $view, '<h1' ), "$at: renders" );
		check( ! preg_match( '/Mohd|Elfie|Juferi|\bMENJ\b/i', $view ), "$at: no name of the owner" );
	}
	check( ! array_diff( $cited, array_keys( $sources ) ), "$id: sources resolve: " . implode( ', ', array_diff( $cited, array_keys( $sources ) ) ) );
	$used = array_merge( $used, $cited );
	$raw  = (string) file_get_contents( TBE_DIR . "/data/hubs/$id.json" );
	check( ! str_contains( $raw, '—' ), "$id: no em dash" );
	check( ! preg_match( "/\\b(?:don|doesn|didn|isn|wasn|can|won|couldn|wouldn|aren|weren|hasn|haven)['’]t\\b|\\b(?:it|that|there)['’]s\\b/iu", $raw ), "$id: no contraction" );
}
$elsewhere = json_decode( (string) file_get_contents( TBE_DIR . '/data/hubs/elsewhere.json' ), true );
check( ! array_diff( array_keys( $elsewhere['pages'] ), $linked ) && ! array_filter( $elsewhere['pages'], static fn( $p ) => ! str_starts_with( $p['url'], 'https://' ) || ! isset( $elsewhere['sites'][ $p['site'] ] ) ), 'every page of another site is used, secure and has its site' );
// The difficulties and the pages on variants draw on the same list (0.10.69).
foreach ( array( 'difficulties/difficulties.json', 'manuscripts/old-testament.json', 'manuscripts/readings.json' ) as $file ) {
	$data = json_decode( (string) file_get_contents( TBE_DIR . '/data/' . $file ), true );
	$used = array_merge( $used, ...array_column( array_values( (array) reset( $data ) ), 'sources' ) );
}
// So do the comparisons of the Gospels and the pages on the manuscripts (0.10.70).
foreach ( array(
	'gospels/narratives.json'    => 'narratives',
	'manuscripts/witnesses.json' => 'witnesses',
	'prophecies/prophecies.json' => 'prophecies',
	'lost/books.json'            => 'books',
	'history/councils.json'      => 'councils',
	'history/creeds.json'        => 'creeds',
	'history/movements.json'     => 'movements',
	'history/timeline.json'      => 'entries',
	'history/fathers.json'       => 'writers',
	'history/authors.json'       => 'entries',
	'history/canon.json'         => 'lists',
	'history/second-temple.json' => 'writings',
) as $file => $list ) {
	$data = json_decode( (string) file_get_contents( TBE_DIR . '/data/' . $file ), true );
	$used = array_merge( $used, ...array_column( $data[ $list ], 'sources' ) );
}
$data = json_decode( (string) file_get_contents( TBE_DIR . '/data/chronology.json' ), true );
$used = array_merge( $used, ...array_values( $data['sources'] ), ...array_column( $data['events'], 'sources' ) );
check( ! array_diff( array_keys( $sources ), $used ), 'no source is listed without use: ' . implode( ', ', array_diff( array_keys( $sources ), $used ) ) );
check( $quoted > 50, "quotations checked ($quoted)" );

// The chapter note and search.
check( str_contains( tbe_hub_chapter_note( 'ezekiel', 18 ), '/peccatism/inherited-guilt/' ), 'Ezekiel 18 lists its studies' );
check( '' === tbe_hub_chapter_note( 'esther', 8 ), 'a chapter no study reads has no note' );
check( array( 'saviourism', 'ransom' ) === ( tbe_hub_search( array( 'ransom' ) )[0] ?? null ), 'search finds the ransom study first' );
check( 10 === count( tbe_hub_search( array( 'Saviorism' ) ) ), 'search knows the other spelling' );
check( '' === tbe_hub_search_results( array( 'zebra' ) ) && array() === tbe_hub_search( array() ), 'search finds nothing for nothing' );

// The wiring.
$read   = static fn( string $f ): string => (string) file_get_contents( TBE_DIR . '/' . $f );
$routes = $read( 'inc/routes.php' );
check( str_contains( $routes, "'^saviorism(?:/([a-z0-9-]+))?/?$'" ) && (bool) preg_match( "/'saviorism' ===.*?wp_safe_redirect\\( TBE_Hubs::url\\( 'saviourism'.*?301 \\)/s", $routes ), 'the other spelling answers with one 301' );
check( ! str_contains( $read( 'inc/site-map.php' ) . $read( 'inc/hubs.php' ), "url( 'saviorism'" ), 'nothing links to the other spelling' );
foreach ( array(
	'functions.php'     => "'hubs'",
	'inc/reader.php'    => 'tbe_hub_chapter_note(',
	'inc/seo.php'       => "case 'hub-topic':",
	'inc/schema.php'    => "'DefinedTerm'",
	'inc/site-map.php'  => 'TBE_Hubs::all()',
	'inc/search.php'    => 'tbe_hub_search_results(',
	'inc/enqueue.php'   => 'assets/css/hubs.css',
	'parts/footer.html' => 'href="/saviourism/"',
) as $file => $needle ) {
	check( str_contains( $read( $file ), $needle ), "$file names the hubs" );
}
check( ! preg_match( '/#[0-9a-f]{3,8}\b/i', $read( 'assets/css/hubs.css' ) ), 'the stylesheet takes its colours from the scheme' );

if ( $failures ) {
	echo "\n$failures failure(s).\n";
	exit( 1 );
}
echo 'test_hubs: OK (' . count( $titles ) . " studies, $quoted quotations)\n";
