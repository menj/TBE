<?php
/**
 * Self-test for the knowledge graph and the research API (0.10.78: inc/graph.php, inc/api.php, inc/rate-limit.php).
 * Run: php tools/test_graph.php
 *
 * WordPress is stubbed; the data is the theme's own. The test checks that every link of the graph leads to something
 * that exists and has a reason, tries links whose answer is known, asks every route of the API for its own example,
 * and checks that the ESV, accounts and addresses stay out, that the limit holds and that the wiring is in place.
 * Exit code 0 on success.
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
	return 'tbe_api_limit' === $hook ? $GLOBALS['limit'] : $value; }
function wp_strip_all_tags( $s ) {
	return strip_tags( (string) $s ); }
function get_bloginfo() {
	return 'The Bible Exposed'; }
function tbe_commentary_for_chapter() {
	return array(); }
function tbe_linkify_references( $html ) {
	return $html; }
foreach ( array( 'bible', 'septuagint', 'interlinear', 'dss', 'samaritan', 'manuscripts', 'text-comparisons', 'witnesses', 'gospels', 'gospel-tools', 'hubs', 'theology', 'filters', 'translations', 'passages', 'passage-page', 'evidence', 'difficulties', 'prophecies', 'lost-books', 'history', 'bible-history', 'canon', 'further', 'questions', 'which-bible', 'lexicon', 'concordance', 'encyclopedia', 'atlas', 'genealogy', 'chronology', 'graph', 'api', 'rate-limit', 'search' ) as $file ) {
	require TBE_DIR . '/inc/' . $file . '.php';
}
function absint( $n ) {
	return abs( (int) $n ); }
function sanitize_key( $s ) {
	return preg_replace( '/[^a-z0-9_-]/', '', strtolower( (string) $s ) ); }
function wp_json_encode( $data, $flags = 0 ) {
	return json_encode( $data, $flags ); }

const MINUTE_IN_SECONDS = 60;
const TBE_VERSION       = 'test';
$limit                  = 0;
$kept                   = array();
$switch                 = true;
function tbe_setting() {
	return $GLOBALS['switch']; }
function rest_url( $p = '' ) {
	return 'https://thebible.exposed/wp-json/' . $p; }
function untrailingslashit( $s ) {
	return rtrim( $s, '/' ); }
$author = false;
function current_user_can() {
	return $GLOBALS['author']; }
function wp_hash( $s ) {
	return hash( 'sha256', 'salt' . $s ); }
function get_transient( $k ) {
	return $GLOBALS['kept'][ $k ] ?? false; }
function set_transient( $k, $v ) {
	$GLOBALS['kept'][ $k ] = $v; }
function is_wp_error( $x ) {
	return $x instanceof WP_Error; }
class WP_Error {
	public function __construct( public string $code, public string $message, public array $data ) {}
	public function get_error_code() {
		return $this->code; }
	public function get_error_message() {
		return $this->message; }
	public function get_error_data() {
		return $this->data; }
}
class WP_REST_Response {
	public function __construct( public mixed $data, public int $status = 200, public array $headers = array() ) {}
}
/** A request with its fields, as WordPress hands it over once they are checked. */
class Request extends ArrayObject {
	public string $match = '';
	public function get_header() {
		return $this->match; }
	public function offsetGet( mixed $key ): mixed {
		return parent::offsetExists( $key ) ? parent::offsetGet( $key ) : null; }
}

$failures = 0;
function check( bool $ok, string $what ): void {
	global $failures;
	if ( ! $ok ) {
		++$failures;
		echo "FAIL: $what\n";
	}
}

// Every page in the graph has a title, an address and passages that exist, and what it calls related is there.
$works = TBE_Graph::works();
$types = TBE_Graph::types();
check( count( $works ) > 300, 'the graph knows the studies' );
foreach ( $works as $key => $w ) {
	check( $w['type'] . '/' . $w['id'] === $key && isset( $types[ $w['type'] ] ), "$key has a type" );
	check( 1 === preg_match( '/^[a-z0-9-]{1,120}$/', $w['id'] ), "$key can stand in an address" );
	check( '' !== $w['title'] && str_starts_with( $w['url'], 'https://thebible.exposed/' ), "$key has a title and an address" );
	foreach ( $w['refs'] as $ref ) {
		check( null !== TBE_Graph::passage( TBE_Graph::ref_id( (string) $ref ) ), "$key: $ref is a passage" );
	}
	foreach ( $w['related'] as $other ) {
		check( null !== TBE_Graph::node( ...explode( '/', $other, 2 ) ), "$key: $other exists" );
	}
}
foreach ( array_diff( array_keys( $types ), array( 'name', 'passage', 'subject' ) ) as $type ) {
	check( in_array( $type, array_column( $works, 'type' ), true ), "there is a $type" );
}

// The links of everything that is not a name: each leads somewhere, once in its group, with a reason, never to itself.
$look = array_keys( $works );
foreach ( array_keys( TBE_Graph::subjects() ) as $id ) {
	$look[] = 'subject/' . $id;
}
foreach ( array( 'moses', 'jerusalem', 'ruth', 'mary-matthew-1-16', 'babylon' ) as $id ) {
	$look[] = 'name/' . $id;
}
foreach ( array( 'john-1-1', 'john-1-1-18', 'psalms-22', '1-corinthians-15-3', 'genesis-1' ) as $id ) {
	$look[] = 'passage/' . $id;
}
foreach ( $look as $key ) {
	[ $type, $id ] = explode( '/', $key, 2 );
	$groups        = TBE_Graph::links( $type, $id );
	if ( 'lost-book/the-gospel-given-to-jesus' === $key ) { // It reads no passage and shares no two sources: its page says that nothing is joined to it.
		check( ! $groups && str_contains( tbe_view_graph_node( TBE_Graph::node( $type, $id ) ), 'Nothing on this site is joined to it yet.' ), "$key says that it stands alone" );
		continue;
	}
	check( (bool) $groups, "$key is joined to something" );
	foreach ( $groups as $group => [ $title, $items ] ) {
		$keys = array_column( $items, 'key' );
		check( '' !== $title && $items && count( array_unique( $keys ) ) === count( $keys ), "$key: $group has no doubles" );
		check( ! in_array( $key, $keys, true ), "$key: $group does not lead back" );
		check( 'subject' === $type || count( $items ) <= TBE_GRAPH_GROUP, "$key: $group is short" );
		check( ! in_array( '', array_column( $items, 'why' ), true ), "$key: $group gives its reasons" );
	}
}

// Links whose answer is known.
$to = static fn( string $type, string $id, string $group ): array => array_column( TBE_Graph::links( $type, $id )[ $group ][1] ?? array(), 'why', 'key' );
check( 'husband' === ( $to( 'name', 'ruth', 'family' )['name/boaz-ruth-2-1'] ?? '' ), 'Boaz is the husband of Ruth' );
check( isset( $to( 'name', 'moses', 'names' )['name/aaron'], $to( 'name', 'moses', 'places' )['name/egypt-genesis-12-10'] ), 'Moses stands beside Aaron and Egypt' );
check( isset( $to( 'council', 'nicaea-325', 'passages' )['passage/john-14-28'] ), 'Nicaea turns on John 14:28' );
check( isset( $to( 'passage', 'john-1-1', 'events' )['council/nicaea-325'] ), 'and John 1:1 leads to Nicaea' );
check( isset( $to( 'passage', 'isaiah-7-14', 'names' )['name/immanuel'] ), 'Isaiah 7:14 names Immanuel' );

// Only one way of writing a passage has a page.
foreach ( array( 'john-1-01', 'john-1-1-1', 'john-1-99', 'john-99', 'john', 'john-1-5-2', 'nobody-1-1', 'john-1-1-18-20', '' ) as $id ) {
	check( null === TBE_Graph::passage( $id ), "\"$id\" is no passage" );
}
check( null !== TBE_Graph::passage( 'song-of-solomon-1' ) && null !== TBE_Graph::passage( '1-john-4-8' ), 'books of several words and with a number are read' );
check( isset( $to( 'doctrine', 'chalcedon', 'time' )['doctrine/ephesus'] ), 'Ephesus comes before Chalcedon' );
check( null === tbe_graph_node( 'user', 'admin' ) && null === tbe_graph_node( 'name', '../x' ) && null === tbe_graph_node( 'council', 'nope' ), 'what is not there is missing' );

// The search.
$found = static fn( string $q, string $type = '' ): array => array_column( TBE_Graph::find( $q, 30, $type ), 'key' );
check( 'passage/john-1-1' === $found( 'John 1:1' )[0], 'a passage is found' );
check( in_array( 'council/nicaea-325', $found( 'nicaea' ), true ) && in_array( 'name/moses', $found( 'moses' ), true ), 'a council and a name are found' );
check( array( 'council' ) === array_values( array_unique( array_map( static fn( $k ) => strtok( $k, '/' ), $found( 'nicaea', 'council' ) ) ) ), 'the type narrows it' );
check( array() === $found( 'zzqx' ) && array() === $found( '' ), 'nothing is found for nothing' );

// The pages.
$html = tbe_view_graph( array( 'q' => 'nicaea' ) );
check( str_contains( $html, '/graph/council/nicaea-325/' ) && str_contains( $html, '/research-api/' ), 'the start page answers and leads to the API' );
check( ! str_contains( tbe_view_graph( array( 'q' => '<script>x' ) ), '<script>x' ), 'a search is escaped' );
$html = tbe_view_graph_node( TBE_Graph::node( 'name', 'moses' ) );
check( 1 === substr_count( $html, '<h1' ) && str_contains( $html, 'aria-hidden="true"' ), 'a page of the graph has one heading, and its drawing is for the eye' );
check( substr_count( $html, '<circle' ) === substr_count( $html, 'tabindex="-1"' ), 'the drawing stays out of the tab order' );
$dom = new DOMDocument();
check( $dom->loadXML( tbe_graph_svg( TBE_Graph::node( 'name', 'moses' ), TBE_Graph::links( 'name', 'moses' ) ) ), 'the drawing is well formed' );

// The API: every route answers its own example.
$routes = tbe_api_routes();
$ask    = static function ( string $id, array $fields = array(), string $match = '' ) use ( $routes ) {
	$default = array_filter( array_map( static fn( $f ) => $f[3]['default'] ?? null, $routes[ $id ]['fields'] ), static fn( $d ) => null !== $d );
	$r       = new Request( $fields + $default );

	$r->match = $match;
	return tbe_api_answer( $routes[ $id ], $r );
};
$all    = '';
foreach ( $routes as $id => $route ) {
	$pattern = '#^' . preg_replace( '/\\\\\{([a-z]+)\\\\\}/', '(?<$1>[a-z0-9-]+)', preg_quote( $route['path'], '#' ) ) . '$#';
	$parts   = explode( '?', $route['example'], 2 );
	check( 1 === preg_match( $pattern, $parts[0], $m ), "$id: the example fits the route" );
	parse_str( $parts[1] ?? '', $fields );
	$fields += array_filter( $m, 'is_string', ARRAY_FILTER_USE_KEY );
	if ( isset( $fields['t'] ) ) {
		$fields['t'] = explode( ',', $fields['t'] );
	}
	check( ! array_diff_key( $fields, $route['fields'] ), "$id: the example uses known fields" );
	foreach ( $route['fields'] as $name => $field ) {
		check( ! $field[1] || isset( $fields[ $name ] ), "$id: the example gives $name" );
		check( 'string' !== $field[0] || $field[3], "$id: $name has a rule" );
		check( ! isset( $field[3]['pattern'], $fields[ $name ] ) || 1 === preg_match( '#' . $field[3]['pattern'] . '#', $fields[ $name ] ), "$id: the example of $name keeps its rule" );
	}
	$answer = $ask( $id, $fields );
	check( $answer instanceof WP_REST_Response && 200 === $answer->status, "$id answers its example" );
	check( 'openapi' === $id || ( ! empty( $answer->data['data'] ) && ! empty( $answer->data['licence'] ) ), "$id gives data and a licence" );
	check( str_starts_with( $answer->headers['Cache-Control'], 'public' ), "$id may be kept" );
	check( 304 === $ask( $id, $fields, $answer->headers['ETag'] )->status, "$id has not changed" );
	$all .= json_encode( $answer->data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
}
check( ! preg_match( '/juferi|user_login|@/i', $all ), 'no answer names an account or a person behind the site' );

// The ESV never leaves through the API: neither the rule of the field nor the answer lets it by.
check( ! in_array( 'esv', $routes['passages']['fields']['t'][3]['items']['enum'], true ), 'the ESV can not be asked for' );
foreach ( $routes['passages']['fields']['t'][3]['items']['enum'] as $t ) {
	check( true === TBE_Translations::all()[ $t ]['free'], "$t is free" );
}
$answer = $ask(
	'passages',
	array(
		'ref' => 'john-1-1',
		't'   => array( 'esv', 'nope', 'kjv' ),
	)
)->data['data'];
check( array( 'kjv' ) === array_column( $answer['text'], 'translation' ) && 1 === count( $answer['text'][0]['verses'] ), 'and is not given when it is' );
check( str_contains( $answer['text'][0]['verses'][0]['text'], 'In the beginning was the Word' ), 'the King James Version is' );
check( array() === $ask( 'passages', array( 'ref' => 'john-1-1' ) )->data['data']['text'], 'no text unless asked' );

// Known answers, pages and what is missing.
$answer = $ask(
	'relations',
	array(
		'a' => 'ruth',
		'b' => 'david',
	)
)->data['data'];
check( $answer['related'] && array( 'ruth', 'obed-ruth-4-17', 'jesse', 'david' ) === array_column( $answer['steps'], 'id' ), 'Ruth to David is three steps' );
$one = $ask(
	'names',
	array(
		'kind'     => 'woman',
		'per_page' => 10,
		'page'     => 1,
	)
)->data['data'];
$two = $ask(
	'names',
	array(
		'kind'     => 'woman',
		'per_page' => 10,
		'page'     => 2,
	)
)->data['data'];
check( 10 === count( $one['items'] ) && ! array_intersect( array_column( $one['items'], 'id' ), array_column( $two['items'], 'id' ) ) && (int) ceil( $one['total'] / 10 ) === $one['pages'], 'the pages of a list follow on' );
check( array() === $ask( 'names', array( 'page' => 1000 ) )->data['data']['items'], 'past the end is empty' );
foreach ( array(
	array( 'name', array( 'id' => 'nobody' ) ),
	array(
		'graph',
		array(
			'type' => 'council',
			'id'   => 'nope',
		),
	),
	array( 'passages', array( 'ref' => 'john-99' ) ),
	array(
		'relations',
		array(
			'a' => 'ruth',
			'b' => 'ruth',
		),
	),
) as [ $id, $fields ] ) {
	$answer = $ask( $id, $fields );
	check( 404 === $answer->status && 'tbe_not_found' === $answer->data['code'] && 'no-store' === $answer->headers['Cache-Control'], "$id says what is missing" );
}

// The limit: so many a minute, then 429, apart from the count of the searches.
$limit                  = 3;
$_SERVER['REMOTE_ADDR'] = '192.0.2.7';
while ( time() % 60 > 57 ) {
	usleep( 200000 ); // The count starts anew with each minute.
}
$codes = array();
for ( $i = 0; $i < 4; $i++ ) {
	$answer  = $ask( 'name', array( 'id' => 'ruth' ) );
	$codes[] = array( $answer->status, $answer->headers['X-RateLimit-Remaining'] );
}
check( array( array( 200, '2' ), array( 200, '1' ), array( 200, '0' ), array( 429, '0' ) ) === $codes, 'the fourth request of three is refused' );
check( (int) $answer->headers['Retry-After'] >= 1 && (int) $answer->headers['Retry-After'] <= 60 && 'no-store' === $answer->headers['Cache-Control'], 'and says when to come back' );
check( tbe_rate_allows(), 'the searches have their own count' );
check( ! str_contains( json_encode( $kept ), '192.0.2.7' ) && ! str_contains( implode( array_keys( $kept ) ), '192.0.2.7' ), 'no address is kept' );
$author = true;
check( 429 === $ask( 'name', array( 'id' => 'ruth' ) )->status, 'the API counts an author too' );
$author                 = false;
$_SERVER['REMOTE_ADDR'] = '192.0.2.8';
check( '2' === $ask( 'name', array( 'id' => 'nobody' ) )->headers['X-RateLimit-Remaining'], 'a missing id counts and says what is left' );
check( 200 === $ask( 'name', array( 'id' => 'ruth' ) )->status, 'another address is not held up' );

// The handbook and the OpenAPI file say what the routes do.
$html = tbe_view_api();
$open = tbe_api_openapi();
foreach ( $routes as $id => $route ) {
	check( str_contains( $html, 'id="' . $id . '"' ) && isset( $open['paths'][ $route['path'] ]['get'] ), "$id is in the handbook and in the OpenAPI file" );
}
check( str_contains( $html, '3 requests a minute' ), 'the handbook gives the limit' );
$switch = false;
check( ! str_contains( tbe_graph_method(), 'research-api' ), 'with the switch off no page leads to the API' );

// The wiring.
foreach ( array(
	'functions.php'             => "'graph', 'api', 'search'",
	'inc/routes.php'            => "'api' === \$view && tbe_api_on()",
	'inc/reader.php'            => "case 'graph-node':",
	'inc/seo.php'               => "'encyclopedia-name', 'graph-node'",
	'inc/schema.php'            => "array( 'graph', 'graph-node' )",
	'inc/enqueue.php'           => 'assets/css/graph.css',
	'inc/site-map.php'          => 'TBE_Graph::url()',
	'inc/site-links.php'        => "'graph', 'questions', 'research-api'",
	'inc/settings.php'          => "\$flag( 'public_api' )",
	'inc/encyclopedia.php'      => "tbe_graph_link( 'name'",
	'inc/passage-page.php'      => "tbe_graph_link( 'passage'",
	'templates/front-page.html' => 'href="/graph/"',
	'parts/footer.html'         => 'href="/graph/"',
) as $file => $needle ) {
	check( str_contains( (string) file_get_contents( TBE_DIR . '/' . $file ), $needle ), "$file is wired" );
}
check( 1 === preg_match_all( "/'methods'\s*=>/", (string) file_get_contents( TBE_DIR . '/inc/api.php' ) ), 'the API only reads' );

echo $failures ? "$failures failure(s)\n" : "ok: graph and research API\n";
exit( $failures ? 1 : 0 );
