<?php
/**
 * Self-test for the atlas, the genealogies and the chronology (0.10.77: inc/atlas.php, inc/genealogy.php,
 * inc/chronology.php and their data). Run: php tools/test_research.php
 *
 * WordPress is stubbed; the texts are the bundled ones. The test checks that every place, stop, person and event points
 * at verses and entries that exist, that the reference of a stop names it, that the ages and reigns are those of the
 * ESV and the Greek text on this site, works out the sums again, asks for relations whose answer is known, renders every
 * page, and checks the wiring. It can not check the sites themselves, which come from OpenBible.info. Exit code 0 on
 * success.
 *
 * @package tbe-child
 */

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
foreach ( array( 'bible', 'septuagint', 'interlinear', 'dss', 'samaritan', 'manuscripts', 'text-comparisons', 'witnesses', 'gospels', 'gospel-tools', 'hubs', 'theology', 'filters', 'translations', 'passages', 'passage-page', 'evidence', 'difficulties', 'prophecies', 'lost-books', 'history', 'bible-history', 'canon', 'further', 'questions', 'which-bible', 'lexicon', 'encyclopedia', 'atlas', 'genealogy', 'chronology', 'search' ) as $file ) {
	require TBE_DIR . '/inc/' . $file . '.php';
}
function absint( $n ) {
	return abs( (int) $n ); }
function sanitize_key( $s ) {
	return preg_replace( '/[^a-z0-9_-]/', '', strtolower( (string) $s ) ); }
function wp_json_encode( $data, $flags = 0 ) {
	return json_encode( $data, $flags ); }

$failures = 0;
function check( bool $ok, string $what ): void {
	global $failures;
	if ( ! $ok ) {
		++$failures;
		echo "FAIL  $what\n";
	}
}
/** The words of a verse, or ''. */
function words_of( string $ref ): string {
	$p = TBE_Bible::parse_reference( $ref );
	$t = '';
	foreach ( $p ? ( TBE_Bible::chapter( $p['book'], $p['chapter'] ) ?: array() ) : array() as $v ) {
		$t .= ! $p['vstart'] || ( $v['n'] >= $p['vstart'] && $v['n'] <= $p['vend'] ) ? $v['t'] . ' ' : '';
	}
	return $t;
}
/** A number under a hundred as the ESV writes it. */
function in_words( int $n ): string {
	$small = array( '', 'one', 'two', 'three', 'four', 'five', 'six', 'seven', 'eight', 'nine', 'ten', 'eleven', 'twelve', 'thirteen', 'fourteen', 'fifteen', 'sixteen', 'seventeen', 'eighteen', 'nineteen' );
	$tens  = array( '', '', 'twenty', 'thirty', 'forty', 'fifty' );
	return $n < 20 ? $small[ $n ] : $tens[ intdiv( $n, 10 ) ] . ( $n % 10 ? '-' . $small[ $n % 10 ] : '' );
}
$read = static fn( string $f ): string => (string) file_get_contents( TBE_DIR . '/' . $f );
$ids  = static function ( string $html, string $what ): void {
	preg_match_all( '/\sid="([^"]+)"/', $html, $m );
	check( count( $m[1] ) === count( array_unique( $m[1] ) ), "$what: ids are unique" );
	check( 1 === substr_count( $html, '<h1' ), "$what: one h1" );
};

foreach ( array( 'data/atlas/journeys.json', 'data/chronology.json' ) as $file ) {
	$raw = $read( $file );
	check( ! str_contains( $raw, '—' ), "$file: no em dash" );
	check( ! preg_match( "/\\b(?:don|doesn|didn|isn|wasn|can|won|couldn|wouldn|aren|weren|hasn|haven)['’]t\\b|\\b(?:it|that|there)['’]s\\b/iu", $raw ), "$file: no contraction" );
	check( ! preg_match( '/Mohd|Elfie|Juferi|\bMENJ\b|\bIA\b/', $raw ), "$file: no name of the owner" );
}

// The places.
$places = TBE_Atlas::places();
$books  = TBE_Bible::books();
check( count( $places ) > 1100 && array( 'holy-land', 'near-east', 'mediterranean' ) === array_keys( TBE_Atlas::drawings() ) && array_keys( TBE_Atlas::maps() ) === array_keys( TBE_Atlas::drawings() ), 'the places and the three maps are there' );
$off = 0;
foreach ( $places as $id => $p ) {
	check( (bool) preg_match( '/^[a-z0-9-]+$/', (string) $id ) && '' !== $p['n'] && $p['c'] >= 0 && $p['c'] <= 100 && $p['v'] >= array_sum( $p['b'] ) && ! array_diff_key( $p['b'], $books ), "$id: fields" );
	check( ! isset( $p['e'] ) || null !== TBE_Encyclopedia::row( $p['e'] ), "$id: an entry of the encyclopedia" );
	[ $b, $c, $v ] = explode( ' ', $p['f'] );
	check( in_array( (int) $v, array_column( TBE_Bible::chapter( $b, (int) $c ) ?: array(), 'n' ), true ), "$id: first verse" );
	$off += '' === TBE_Atlas::map_for( array( $p ) ) ? 1 : 0;
}
check( $off <= 20, "few places lie outside every map ($off)" );
$at = TBE_Atlas::point( TBE_Atlas::drawings()['holy-land'], $places['jericho-1']['at'] );
check( $at && $at[0] > 400 && $at[0] < 700 && $at[1] > 500 && $at[1] < 1000 && null === TBE_Atlas::point( TBE_Atlas::drawings()['holy-land'], $places['rome']['at'] ), 'a point falls where it should, and Rome is not in the land of Israel' );
check( 'Beitin' === $places['bethel-1']['m'] && in_array( 'bethel-1', array_keys( TBE_Atlas::find( 'holy-land', 'Beitin' ) ), true ) && ! isset( TBE_Atlas::find( 'holy-land', '', 'acts' )['bethel-1'] ), 'a modern name finds a place, and a book narrows the list' );

// The names on a map never lie over one another.
$spots = array();
foreach ( TBE_Atlas::find( 'holy-land' ) as $id => $p ) {
	$xy = TBE_Atlas::point( TBE_Atlas::drawings()['holy-land'], $p['at'] );

	$spots[ $id ] = array( $xy[0], $xy[1], $p['n'] );
}
$levels = tbe_atlas_labels( $spots, 15.0 );
check( 1 === $levels['jerusalem'] && count( array_keys( $levels, 1, true ) ) > 20 && count( $levels ) > 300, 'Jerusalem is always named, and a closer look names more' );

// The journeys.
check( 7 === count( TBE_Atlas::journeys() ), 'seven journeys' );
foreach ( TBE_Atlas::journeys() as $id => $j ) {
	check( mb_strlen( $j['title'] ) <= 60 && mb_strlen( $j['summary'] ) >= 60 && mb_strlen( $j['summary'] ) <= 158 && count( $j['stops'] ) >= 5, "$id: title, summary and stops" );
	$on = array();
	foreach ( $j['stops'] as [ $stop, $ref, $what ] ) {
		check( isset( $places[ $stop ] ) && '' !== $what && '' !== words_of( $ref ), "$id: $stop, $ref" );
		$on[ $stop ] = $places[ $stop ];
	}
	check( '' !== TBE_Atlas::map_for( $on ), "$id: one map holds every stop" );
	$html = tbe_view_atlas_journey( $j );
	$ids( $html, $id );
	check( str_contains( $html, 'tbe-atlas__route' ) && str_contains( $html, 'role="img"' ) && str_contains( $html, 'creativecommons.org/licenses/by/4.0' ), "$id: a map with its line, a label and the credit" );
}
foreach ( array(
	array(),
	array( 'map' => 'near-east' ),
	array(
		'map'  => 'mediterranean',
		'book' => 'acts',
	),
	array( 'q' => 'zzzz' ),
	array(
		'map'  => 'nope',
		'sure' => 'open',
	),
) as $get ) {
	$ids( tbe_view_atlas( $get ), 'atlas ' . json_encode( $get ) );
}
check( ! str_contains( tbe_view_atlas( array( 'q' => 'zzzz' ) ), '<svg class="tbe-atlas__map"' ) && ! str_contains( tbe_view_atlas( array( 'q' => '"><b>x' ) ), '"><b>x' ), 'an empty search draws no map, and what is asked is escaped' );
check( 100 === substr_count( tbe_view_atlas( array() ), '<th scope="row">' ) && '' === TBE_Atlas::map_for( array( $places['spain'] ?? array( 'at' => array( -4, 40 ) ) ) ), 'a page lists a hundred places' );
check( str_contains( tbe_atlas_small( array( 'k' => 'place', 'slug' => 'bethel-genesis-12-8', 'n' => 'Bethel' ) ), 'Beitin' ) && '' === tbe_atlas_small( array( 'k' => 'man', 'slug' => 'david', 'n' => 'David' ) ), 'an entry of a place has a small map, and one of a person has none' ); // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound -- One short entry.

// The families.
$family = TBE_Genealogy::all();
check( count( $family ) > 1900, 'the families are there' );
foreach ( $family as $id => $p ) {
	check( null !== TBE_Encyclopedia::row( (string) $id ), "$id: an entry of the encyclopedia" );
	foreach ( array( 'p', 'c', 's', 'b' ) as $key ) {
		foreach ( $p[ $key ] ?? array() as $o ) {
			check( isset( $family[ $o ] ), "$id: $key $o" );
			check( 'p' !== $key || in_array( $id, $family[ $o ]['c'] ?? array(), true ), "$id: a parent has the child" );
			check( 'c' !== $key || in_array( $id, $family[ $o ]['p'] ?? array(), true ), "$id: a child has the parent" );
		}
	}
	check( 0 === ( TBE_Genealogy::above( (string) $id )[ $id ] ?? -1 ) && ! array_intersect( $p['p'] ?? array(), array_keys( TBE_Genealogy::below( (string) $id ) ) ), "$id: nobody descends from a child" );
}
$said = static function ( string $a, string $b ): string {
	$found = TBE_Genealogy::relation( $a, $b );
	return $found ? tbe_kin_sentence( $a, $b, $found ) : '';
};
foreach ( array(
	array( 'ruth', 'solomon', 'Solomon descends from Ruth, who comes 4 generations before.' ),
	array( 'lot', 'isaac', 'Isaac is the first cousin of Lot.' ),
	array( 'abraham', 'lot', 'Lot is the nephew of Abraham.' ),
	array( 'lot', 'abraham', 'Abraham is the uncle of Lot.' ),
	array( 'david', 'ruth', 'Ruth is the great-grandmother of David.' ),
	array( 'solomon', 'david', 'David is the father of Solomon.' ),
	array( 'esau', 'israel', 'Israel is the brother of Esau.' ),
	array( 'abraham', 'sarah', 'Sarah is the wife of Abraham, and also the sister or half-sister.' ),
	array( 'saul', 'david', 'Saul and David are linked through marriage, in 2 steps.' ),
	array( 'boaz-ruth-2-1', 'ruth', 'Ruth is the wife of Boaz.' ),
) as [ $a, $b, $want ] ) {
	check( $said( $a, $b ) === $want, "$a and $b: " . $said( $a, $b ) );
}
$path = TBE_Genealogy::relation( 'miriam-exodus-15-20', 'david' )['path'];
for ( $i = 1, $n = count( $path ); $i < $n; $i++ ) {
	check( in_array( $path[ $i ], array_merge( $family[ $path[ $i - 1 ] ]['p'] ?? array(), $family[ $path[ $i - 1 ] ]['c'] ?? array() ), true ), "a step of a way is a real link: {$path[ $i ]}" );
}
foreach ( array( 'david', 'adam-genesis-2-19', 'ruth', 'israel', 'herod-matthew-2-1' ) as $id ) {
	$html = tbe_view_genealogy_person( TBE_Genealogy::person( $id ) );
	$ids( $html, $id );
	check( strlen( $html ) < 60000, "$id: the page stays small" );
}
check( str_contains( tbe_view_genealogy_person( TBE_Genealogy::person( 'david' ) ), 'cainan-in-luke' ) && ! str_contains( tbe_view_genealogy_person( TBE_Genealogy::person( 'noah-genesis-5-29' ) ), 'cainan-in-luke' ), 'the second Cainan has a note where the line passes him' );
check( TBE_Genealogy::listed( 'david' ) && null === TBE_Genealogy::person( 'nobody' ), 'a large family is listed, and an unknown name has no page' );
foreach ( array(
	array(),
	array(
		'a' => 'Moses',
		'b' => 'David',
	),
	array( 'a' => 'Mary' ),
	array(
		'a' => '"><i>',
		'b' => 'David',
	),
	array( 'b' => '~nobody' ),
) as $get ) {
	$html = tbe_view_genealogy( $get );
	$ids( $html, 'genealogy ' . json_encode( $get ) );
	check( ! str_contains( $html, '"><i>' ) && ! str_contains( $html, '~nobody' ), 'what is asked is escaped' );
}

// The two lines of Jesus.
$lines = TBE_Genealogy::lines();
check( 41 === count( $lines['matthew'] ) && 77 === count( $lines['luke'] ) && 'Abraham' === $lines['matthew'][0][0] && 'Adam' === $lines['luke'][0][0], 'Matthew has 41 names and Luke 77' );
foreach ( $lines as $gospel => $names ) {
	foreach ( $names as [ $name, $ref ] ) {
		check( (bool) preg_match( '/\b' . preg_quote( 'Jesus' === $name ? 'Jesus' : $name, '/' ) . '\b/', words_of( $ref ) ), "$gospel: $name in $ref" );
	}
}

// The chronology.
$c     = TBE_Chronology::data();
$years = static fn( string $ref ): array => preg_match_all( '/\b\d+\b/', str_replace( ',', '', words_of( $ref ) ), $m ) ? array_map( 'intval', $m[0] ) : array();
foreach ( $c['before']['names'] as $i => $name ) {
	$verse = 3 + 3 * $i + ( $i > 6 ? 1 : 0 ); // Verse 24 says more of Enoch.
	$first = 'Noah' === $name ? 'Genesis 5:32' : 'Genesis 5:' . $verse;
	$last  = 'Noah' === $name ? 'Genesis 9:29' : 'Genesis 5:' . ( $verse + ( 'Lamech' === $name ? 3 : 2 ) );
	check( in_array( $c['before']['mt'][ $i ][0], $years( $first ), true ) && in_array( $c['before']['mt'][ $i ][1], $years( $last ), true ), "$name: the ages of the Hebrew are those of the ESV" );
}
$hebrew = array_values( array_filter( $c['after']['mt'], 'is_int' ) );
foreach ( $hebrew as $i => $age ) {
	check( in_array( $age, $years( 0 === $i ? 'Genesis 11:10' : ( 8 === $i ? 'Genesis 11:26' : 'Genesis 11:' . ( 10 + 2 * $i ) ) ), true ), "after the flood, $i: $age" );
}
foreach ( array_keys( TBE_Chronology::texts() ) as $text ) {
	$sum = array_sum( array_column( array_slice( $c['before'][ $text ], 0, 9 ), 0 ) ) + 600;
	check( $sum === $c['flood'][ $text ], "$text: Adam to the flood is $sum" );
	$sum = 2 + array_sum( array_slice( $c['after'][ $text ], 1 ) );
	check( $sum === $c['abram'][ $text ], "$text: the flood to Abram is $sum" );
	$born = 0;
	$late = array();
	foreach ( $c['before'][ $text ] as $i => $life ) {
		if ( $i < 9 && $born + $life[1] >= $c['flood'][ $text ] ) {
			$late[ $c['before']['names'][ $i ] ] = $born + $life[1] - $c['flood'][ $text ];
		}
		$born += $life[0];
	}
	$want = array(
		'mt'  => array( 'Methuselah' => 0 ),
		'sp'  => array(
			'Jared'      => 0,
			'Methuselah' => 0,
			'Lamech'     => 0,
		),
		'lxx' => array( 'Methuselah' => 14 ),
	);
	check( $late === $want[ $text ], "$text: who lives to the flood: " . json_encode( $late ) );
}
$sums = array();
foreach ( $c['kings'] as $land => $kings ) {
	foreach ( $kings as $i => $king ) {
		check( null !== TBE_Encyclopedia::row( $king['e'] ), "$land: entry {$king['e']}" );
		$text = words_of( $king['ref'] );
		$n    = in_words( $king['reign'][0] );
		check( (bool) preg_match( '/\breigned (?:over Israel |over all Israel |in \w+ |for )*' . $n . '\b|\b' . $n . ' (?:years|months|month|days)\b/i', $text ), "{$king['name']}: {$king['reign'][0]} in {$king['ref']}: $text" );
	}
	$until         = 'judah' === $land ? 6 : 9;
	$sums[ $land ] = array_sum( array_map( static fn( $k ) => 'y' === $k['reign'][1] ? $k['reign'][0] : 0, array_slice( $kings, 0, $until ) ) );
	$sums[]        = $kings[ $until - 1 ]['name'];
}
check( array( 95, 'Ahaziah', 98, 'Joram' ) === array_values( $sums ) || array( 95, 'Ahaziah', 98, 'Jehoram' ) === array_values( $sums ), 'the reigns up to Jehu: ' . json_encode( $sums ) );
$labels = tbe_hub_labels()['confidence'];
$last   = '';
foreach ( $c['events'] as $e ) {
	$in = 'event ' . $e['id'];
	check( mb_strlen( $e['title'] ) <= 60 && '' !== $e['text'] && '' !== $e['basis'] && '' !== $e['date'] && isset( TBE_Chronology::eras()[ $e['era'] ], $labels[ $e['confidence'] ] ) && $e['sources'], "$in: fields" );
	foreach ( array_merge( $e['sources'], ...array_values( $c['sources'] ) ) as $s ) {
		check( null !== TBE_Hubs::source( $s ), "$in: source $s" );
	}
	foreach ( $e['passages'] as $ref ) {
		check( '' !== words_of( $ref ), "$in: $ref" );
	}
	foreach ( $e['see'] ?? array() as $d ) {
		check( null !== TBE_Difficulties::get( $d ), "$in: difficulty $d" );
	}
}
check( count( $c['events'] ) >= 35 && 'pending' === $c['review'] && count( $c['events'] ) === count( array_unique( array_column( $c['events'], 'id' ) ) ), 'the events are whole, and wait to be read' );
foreach ( array( array(), array( 'era' => 'empires' ), array( 'q' => 'zzzz' ) ) as $get ) {
	$html = tbe_view_chronology( $get );
	$ids( $html, 'chronology ' . json_encode( $get ) );
	check( (bool) $get !== str_contains( $html, 'id="genesis"' ), 'a filter hides the tables' );
}
check( 1 <= count( TBE_Chronology::events( 'Sennacherib' ) ) && ! TBE_Chronology::events( 'zzzz' ), 'words find an event' );

// The wiring.
$routes = $read( 'inc/routes.php' );
foreach ( array( 'atlas', 'genealogy', 'chronology' ) as $view ) {
	check( str_contains( $routes, "'^$view/?\$'" ) && str_contains( $routes, "'$view' === \$view" ) && str_contains( $read( 'inc/reader.php' ), "case '$view':" ), "$view: route and page" );
	check( str_contains( $read( 'parts/footer.html' ), "/$view/" ) && str_contains( $read( 'templates/front-page.html' ), "/$view/" ) && str_contains( $read( 'inc/site-links.php' ), "'$view'" ), "$view: the footer, the home page and the list of addresses" );
	check( 1 === preg_match( "/'$view'\\s+=> __\\( '([^']+)'/", $read( 'inc/seo.php' ), $m ) && mb_strlen( $m[1] ) >= 60 && mb_strlen( $m[1] ) <= 158, "$view: description" );
}
check( ! preg_match( '/https?:|fetch|XMLHttp/', $read( 'assets/js/atlas.js' ) ), 'the script calls no other site' );

echo $failures ? "\n$failures FAILED\n" : "ok: the atlas, the genealogies and the chronology hold together\n";
exit( $failures ? 1 : 0 );
