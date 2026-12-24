<?php
/**
 * Checks the post order of inc/post-order.php and inc/post-order-admin.php (0.10.48). Run: php tools/test_post_order.php
 *
 * WordPress is stubbed, but the SQL is real: the theme's queries run on an SQLite copy of the posts, post meta
 * and term tables, so the order a term's page shows, the previous and next links and the saved rows are checked
 * as the database returns them. Needs the pdo_sqlite extension. Exit code 0 on success.
 *
 * @package tbe-child
 */

// Run from the command line only: on a web server this file does nothing.
if ( 'cli' !== PHP_SAPI ) {
	exit;
}
if ( ! in_array( 'sqlite', PDO::getAvailableDrivers(), true ) ) {
	echo "FAIL the pdo_sqlite extension is needed\n";
	exit( 1 );
}

define( 'ABSPATH', __DIR__ . '/' );

/* An SQLite stand-in for $wpdb ---------------------------------------------------------------------------- */

class TBE_Test_PO_DB {
	public $posts              = 'wp_posts';
	public $postmeta           = 'wp_postmeta';
	public $term_relationships = 'wp_term_relationships';
	public $term_taxonomy      = 'wp_term_taxonomy';
	public $pdo;
	public $log = array();
	public function __construct() {
		$this->pdo = new PDO( 'sqlite::memory:' );
		$this->pdo->setAttribute( PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION );
		$this->pdo->exec( 'CREATE TABLE wp_posts ( ID INTEGER PRIMARY KEY, post_type TEXT, post_status TEXT, post_title TEXT, post_date TEXT )' );
		$this->pdo->exec( 'CREATE TABLE wp_postmeta ( meta_id INTEGER PRIMARY KEY AUTOINCREMENT, post_id INTEGER, meta_key TEXT, meta_value TEXT )' );
		$this->pdo->exec( 'CREATE TABLE wp_term_taxonomy ( term_taxonomy_id INTEGER PRIMARY KEY, term_id INTEGER, taxonomy TEXT, parent INTEGER DEFAULT 0 )' );
		$this->pdo->exec( 'CREATE TABLE wp_term_relationships ( object_id INTEGER, term_taxonomy_id INTEGER )' );
	}
	/** As WordPress's: %d becomes a whole number, %s a quoted string; arguments may come as one array. */
	public function prepare( $sql, ...$args ) {
		if ( 1 === count( $args ) && is_array( $args[0] ) ) {
			$args = $args[0];
		}
		$i = 0;
		return preg_replace_callback(
			'/%[ds]/',
			function ( $m ) use ( &$i, $args ) {
				$v = $args[ $i++ ] ?? '';
				return '%d' === $m[0] ? (string) (int) $v : $this->pdo->quote( (string) $v );
			},
			$sql
		);
	}
	public function query( $sql ) {
		$this->log[] = $sql;
		return $this->pdo->exec( $sql );
	}
	public function get_col( $sql ) {
		$this->log[] = $sql;
		return $this->pdo->query( $sql )->fetchAll( PDO::FETCH_COLUMN, 0 );
	}
	public function get_var( $sql ) {
		$this->log[] = $sql;
		$v           = $this->pdo->query( $sql )->fetchColumn();
		return false === $v ? null : $v;
	}
	public function get_results( $sql ) {
		$this->log[] = $sql;
		return $this->pdo->query( $sql )->fetchAll( PDO::FETCH_OBJ );
	}
	public function delete( $table, $where ) {
		$sql = 'DELETE FROM ' . $table . ' WHERE ' . implode( ' AND ', array_map( fn( $k ) => $k . ' = ' . $this->pdo->quote( (string) $where[ $k ] ), array_keys( $where ) ) );
		return $this->query( $sql );
	}
}
$GLOBALS['wpdb'] = new TBE_Test_PO_DB();
$db              = $GLOBALS['wpdb'];

/* WordPress, stubbed --------------------------------------------------------------------------------------- */

class WP_Term {
	public function __construct( public int $term_id, public string $taxonomy, public string $name = '', public int $parent = 0 ) {}
}
class WP_Post {
	public function __construct( public int $ID, public string $post_type, public string $post_status, public string $post_title = '' ) {}
}
class WP_Tax_Query {
	public function __construct( public array $queries ) {}
}
class WP_Query {
	public $is_category = false;
	public $is_tag      = false;
	public $is_tax      = false;
	public $tax_query;
	public $vars;
	public $term;
	public function __construct( array $vars = array(), $term = null ) {
		$this->vars = $vars;
		$this->term = $term;
		if ( $term ) {
			$this->is_category = 'category' === $term->taxonomy;
			$this->is_tag      = 'post_tag' === $term->taxonomy;
			$this->is_tax      = ! $this->is_category && ! $this->is_tag;
			$this->tax_query   = new WP_Tax_Query(
				array(
					array(
						'taxonomy' => $term->taxonomy,
						'terms'    => array( $term->term_id ),
					),
				)
			);
		}
	}
	public function get( $key ) {
		return $this->vars[ $key ] ?? '';
	}
	public function get_queried_object() {
		return $this->term;
	}
}
class WP_Error {}
class TBE_Test_Die extends Exception {}

$GLOBALS['po_settings'] = array(
	'post_order'      => array(
		'post'           => array( 'category' ),
		'tbe_commentary' => array( 'tbe_section', 'post_tag' ),
	),
	'order_new_first' => 0,
);
$GLOBALS['po_options']  = array();
$GLOBALS['po_hooks']    = array();
$GLOBALS['po_admin']    = true;
$GLOBALS['po_filter']   = '';
$GLOBALS['po_can']      = true;
$GLOBALS['po_nonce']    = true;
$GLOBALS['po_terms']    = array();
$GLOBALS['po_types']    = array(
	'post'           => array( 'category', 'post_tag' ),
	'tbe_commentary' => array( 'tbe_section', 'post_tag' ),
	'page'           => array(),
);

function tbe_setting( $key ) {
	return $GLOBALS['po_settings'][ $key ] ?? null;
}
function add_action( $hook, $cb, $p = 10, $a = 1 ) {
	$GLOBALS['po_hooks'][ $hook ][] = $cb;
}
function add_filter( $hook, $cb, $p = 10, $a = 1 ) {
	$GLOBALS['po_hooks'][ $hook ][] = $cb;
}
function apply_filters( $hook, $value ) {
	return $value;
}
function current_filter() {
	return $GLOBALS['po_filter'];
}
function is_admin() {
	return $GLOBALS['po_admin'];
}
function post_type_exists( $t ) {
	return isset( $GLOBALS['po_types'][ $t ] );
}
function taxonomy_exists( $t ) {
	return in_array( $t, array( 'category', 'post_tag', 'tbe_section' ), true );
}
function is_object_in_taxonomy( $type, $tax ) {
	return in_array( $tax, $GLOBALS['po_types'][ $type ] ?? array(), true );
}
function get_object_taxonomies( $type, $output = 'names' ) {
	$names = $GLOBALS['po_types'][ $type ] ?? array();
	if ( 'objects' !== $output ) {
		return $names;
	}
	$out = array();
	foreach ( $names as $n ) {
		$out[ $n ] = (object) array(
			'name'    => $n,
			'show_ui' => true,
			'labels'  => (object) array( 'name' => ucfirst( $n ) ),
		);
	}
	return $out;
}
function get_post_types( $args = array(), $output = 'names' ) {
	$out = array();
	foreach ( array_keys( $GLOBALS['po_types'] ) as $t ) {
		$out[ $t ] = (object) array(
			'name'   => $t,
			'labels' => (object) array( 'name' => ucfirst( $t ) ),
		);
	}
	return $out;
}
function get_option( $key, $default = false ) {
	return $GLOBALS['po_options'][ $key ] ?? $default;
}
function update_option( $key, $value, $autoload = null ) {
	$GLOBALS['po_options'][ $key ] = $value;
	return true;
}
function wp_cache_delete( $id, $group ) {
	return true;
}
function is_wp_error( $x ) {
	return $x instanceof WP_Error;
}
function wp_is_post_revision( $p ) {
	return false;
}
function sanitize_key( $s ) {
	return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $s ) );
}
function sanitize_text_field( $s ) {
	return trim( strip_tags( (string) $s ) );
}
function absint( $n ) {
	return abs( (int) $n );
}
function wp_unslash( $v ) {
	return $v;
}
function map_deep( $v, $cb ) {
	return is_array( $v ) ? array_map( fn( $x ) => map_deep( $x, $cb ), $v ) : $cb( $v );
}
function current_user_can( $cap ) {
	return $GLOBALS['po_can'];
}
function check_admin_referer( $action ) {
	if ( ! $GLOBALS['po_nonce'] ) {
		throw new TBE_Test_Die( 'nonce' );
	}
	return 1;
}
function wp_die( $message = '', $code = 0 ) {
	throw new TBE_Test_Die( (string) $code );
}
function esc_html__( $s ) {
	return $s;
}
function __( $s ) {
	return $s;
}
function tbe_unlisted_ids() {
	return $GLOBALS['po_unlisted'] ?? array();
}
function get_term( $id ) {
	return $GLOBALS['po_terms'][ (int) $id ] ?? null;
}
function get_post( $id ) {
	$row = $GLOBALS['wpdb']->pdo->query( 'SELECT * FROM wp_posts WHERE ID = ' . (int) $id )->fetch( PDO::FETCH_ASSOC );
	return $row ? new WP_Post( (int) $row['ID'], $row['post_type'], $row['post_status'], $row['post_title'] ) : null;
}
function get_post_meta( $id, $key, $single = false ) {
	$st = $GLOBALS['wpdb']->pdo->prepare( 'SELECT meta_value FROM wp_postmeta WHERE post_id = ? AND meta_key = ? ORDER BY meta_id' );
	$st->execute( array( (int) $id, $key ) );
	return $st->fetchAll( PDO::FETCH_COLUMN, 0 );
}
function add_post_meta( $id, $key, $value ) {
	$st = $GLOBALS['wpdb']->pdo->prepare( 'INSERT INTO wp_postmeta ( post_id, meta_key, meta_value ) VALUES ( ?, ?, ? )' );
	return $st->execute( array( (int) $id, $key, (string) $value ) );
}
function delete_post_meta( $id, $key, $value = '' ) {
	$st = $GLOBALS['wpdb']->pdo->prepare( 'DELETE FROM wp_postmeta WHERE post_id = ? AND meta_key = ?' . ( '' !== $value ? ' AND meta_value = ?' : '' ) );
	return $st->execute( '' !== $value ? array( (int) $id, $key, (string) $value ) : array( (int) $id, $key ) );
}
function wp_get_object_terms( $id, $tax, $args = array() ) {
	$st = $GLOBALS['wpdb']->pdo->prepare( 'SELECT tt.term_id FROM wp_term_relationships tr JOIN wp_term_taxonomy tt ON tt.term_taxonomy_id = tr.term_taxonomy_id WHERE tr.object_id = ? AND tt.taxonomy = ?' );
	$st->execute( array( (int) $id, $tax ) );
	return array_map( 'intval', $st->fetchAll( PDO::FETCH_COLUMN, 0 ) );
}
/** The tax_query and post__in cases the theme uses, on SQLite. */
function get_posts( $args ) {
	$where   = array( 'p.post_type = ' . $GLOBALS['wpdb']->pdo->quote( $args['post_type'] ) );
	$where[] = 'p.post_status IN ( ' . implode( ', ', array_map( array( $GLOBALS['wpdb']->pdo, 'quote' ), (array) $args['post_status'] ) ) . ' )';
	$join    = '';
	if ( ! empty( $args['tax_query'] ) ) {
		$t       = $args['tax_query'][0];
		$join    = ' JOIN wp_term_relationships tr ON tr.object_id = p.ID JOIN wp_term_taxonomy tt ON tt.term_taxonomy_id = tr.term_taxonomy_id';
		$where[] = 'tt.term_id = ' . (int) $t['terms'];
	}
	$order = 'title' === ( $args['orderby'] ?? '' ) ? 'p.post_title ASC' : 'p.post_date DESC';
	$ids   = array_map( 'intval', $GLOBALS['wpdb']->pdo->query( 'SELECT p.ID FROM wp_posts p' . $join . ' WHERE ' . implode( ' AND ', $where ) . ' ORDER BY ' . $order )->fetchAll( PDO::FETCH_COLUMN, 0 ) );
	return $ids;
}

/* Fixtures: category 5 (posts), section 9 (commentary) ---------------------------------------------------- */

$db->pdo->exec( "INSERT INTO wp_term_taxonomy VALUES ( 105, 5, 'category', 0 ), ( 109, 9, 'tbe_section', 0 ), ( 106, 6, 'category', 0 )" );
$GLOBALS['po_terms'] = array(
	5 => new WP_Term( 5, 'category', 'Updates' ),
	6 => new WP_Term( 6, 'category', 'Other' ),
	9 => new WP_Term( 9, 'tbe_section', 'Torah' ),
);
$posts               = array(
	// ID, type, status, title, date, term_taxonomy_id.
	array( 1, 'post', 'publish', 'Charlie', '2026-01-01', 105 ),
	array( 2, 'post', 'publish', 'Alpha', '2026-02-01', 105 ),
	array( 3, 'post', 'publish', 'Bravo', '2026-03-01', 105 ),
	array( 4, 'post', 'draft', 'Delta', '2026-04-01', 105 ),
	array( 7, 'tbe_commentary', 'publish', 'Note A', '2026-01-05', 109 ),
	array( 8, 'tbe_commentary', 'publish', 'Note B', '2026-01-06', 109 ),
);
foreach ( $posts as $p ) {
	$db->pdo->exec( sprintf( "INSERT INTO wp_posts VALUES ( %d, '%s', '%s', '%s', '%s' )", $p[0], $p[1], $p[2], $p[3], $p[4] ) );
	$db->pdo->exec( sprintf( 'INSERT INTO wp_term_relationships VALUES ( %d, %d )', $p[0], $p[5] ) );
}

require dirname( __DIR__ ) . '/inc/post-order.php';

$fails = 0;
function check( string $label, bool $ok ): void {
	global $fails;
	echo ( $ok ? 'ok   ' : 'FAIL ' ) . $label . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput
	if ( ! $ok ) {
		++$fails;
	}
}
/** Run a term page's query, with the theme's clauses, on SQLite. */
function page_ids( WP_Query $q ): array {
	global $db;
	$clauses = tbe_order_clauses(
		array(
			'join'    => ' INNER JOIN wp_term_relationships ON wp_term_relationships.object_id = wp_posts.ID INNER JOIN wp_term_taxonomy ON wp_term_taxonomy.term_taxonomy_id = wp_term_relationships.term_taxonomy_id',
			'orderby' => 'wp_posts.post_date DESC',
		),
		$q
	);
	$term    = $q->get_queried_object();
	$sql     = 'SELECT wp_posts.ID FROM wp_posts' . $clauses['join'] . " WHERE wp_term_taxonomy.term_id = {$term->term_id} AND wp_posts.post_status = 'publish' ORDER BY " . $clauses['orderby'];
	return array_map( 'intval', $db->pdo->query( $sql )->fetchAll( PDO::FETCH_COLUMN, 0 ) );
}

/* Settings and switches ----------------------------------------------------------------------------------- */

check( 'the theme runs while the plugin is not active', tbe_order_on() );
check(
	'the types come from the setting, each with its taxonomies',
	array(
		'post'           => array( 'category' ),
		'tbe_commentary' => array( 'tbe_section', 'post_tag' ),
	) === tbe_order_types()
);
$GLOBALS['po_settings']['post_order']['page'] = array( 'category' );
check( 'a taxonomy a type does not have is left out', ! isset( tbe_order_types()['page'] ) );
unset( $GLOBALS['po_settings']['post_order']['page'] );
check( 'a term not set up has no switches', null === tbe_order_term_state( 'post', 5 ) );
tbe_order_set_term_state( 'post', 5, true, false );
check(
	'switches are stored and read back',
	array(
		'order'    => 1,
		'override' => 0,
	) === tbe_order_term_state( 'post', 5 )
);

/* Writing an order ---------------------------------------------------------------------------------------- */

check( 'a term with no order lists nothing', array() === tbe_post_order( 'post', 5 ) );
check( 'the screen shows the term\'s ranked-status posts newest first when there is no order', array( 3, 2, 1 ) === tbe_order_screen_ids( 'post', 'category', 5 ) );
check( 'saving writes the order', tbe_order_save( 'post', 'category', 5, array( 2, 1, 3 ) ) && array( 2, 1, 3 ) === tbe_post_order( 'post', 5 ) );
tbe_order_save( 'post', 'category', 5, array( 1, 99, 7, 4, 1 ) );
check( 'saving keeps only the term\'s own posts of the type, in a ranked status, and adds the rest after', array( 1, 3, 2 ) === tbe_post_order( 'post', 5 ) );
check( 'no row is left for a post outside the term', '0' === (string) $db->get_var( "SELECT COUNT(*) FROM wp_postmeta WHERE meta_key = '_rpwc2' AND post_id IN ( 4, 7, 99 )" ) );
check( 'a hostile value in the posted order becomes a plain number', array( 3, 1, 2 ) === ( tbe_order_save( 'post', 'category', 5, array_map( 'absint', array( '3) OR 1=1 --', '1', '2' ) ) ) ? tbe_post_order( 'post', 5 ) : array() ) );
check( 'the posts table survives', '6' === (string) $db->get_var( 'SELECT COUNT(*) FROM wp_posts' ) );
check(
	'positions sort the cards, ties keep their order',
	array( 3, 1, 2 ) === tbe_order_by_positions(
		array( 1, 2, 3 ),
		array(
			1 => '2',
			2 => '2',
			3 => '1',
		)
	)
);
check( 'a missing or bad position keeps the card where it was', array( 1, 2, 3 ) === tbe_order_by_positions( array( 1, 2, 3 ), array( 2 => 'x' ) ) );

/* The term's page ----------------------------------------------------------------------------------------- */

$GLOBALS['po_admin'] = false;
$cat5                = new WP_Query( array(), $GLOBALS['po_terms'][5] );
check( 'a category page follows the order', array( 3, 1, 2 ) === page_ids( $cat5 ) );
tbe_order_set_term_state( 'post', 5, false, false );
check( 'with the order switched off the page keeps its own order', array( 3, 2, 1 ) === page_ids( $cat5 ) );
tbe_order_set_term_state( 'post', 5, true, false );
$db->pdo->exec( "DELETE FROM wp_postmeta WHERE post_id = 1 AND meta_key = '_rpwc2'" );
check( 'a post without a place still shows, after the ordered ones', array( 3, 2, 1 ) === page_ids( $cat5 ) );
tbe_order_save( 'post', 'category', 5, array( 3, 1, 2 ) );
check( 'a list that asks for its own order keeps it', null === tbe_order_query_target( new WP_Query( array( 'orderby' => 'title' ), $GLOBALS['po_terms'][5] ) ) );
tbe_order_set_term_state( 'post', 5, true, true );
check( 'with override on, that list follows the order too', array( 'post', 5 ) === tbe_order_query_target( new WP_Query( array( 'orderby' => 'title' ), $GLOBALS['po_terms'][5] ) ) );
check( 'a list of every post type is left alone', null === tbe_order_query_target( new WP_Query( array( 'post_type' => 'any' ), $GLOBALS['po_terms'][5] ) ) );
check( 'a list that is not of a term is left alone', null === tbe_order_query_target( new WP_Query() ) );
$two            = new WP_Query( array(), $GLOBALS['po_terms'][5] );
$two->tax_query = new WP_Tax_Query( array( array( 'terms' => array( 5, 6 ) ) ) );
check( 'a list of two terms is left alone', null === tbe_order_query_target( $two ) );
check( 'a term never set up is left alone', null === tbe_order_query_target( new WP_Query( array(), $GLOBALS['po_terms'][6] ) ) );
tbe_order_set_term_state( 'tbe_commentary', 9, true, false );
tbe_order_save( 'tbe_commentary', 'tbe_section', 9, array( 7, 8 ) );
check( 'a section page with no post type named finds the commentary type', array( 7, 8 ) === page_ids( new WP_Query( array(), $GLOBALS['po_terms'][9] ) ) );

/* Previous and next --------------------------------------------------------------------------------------- */

$post1                = get_post( 1 );
$GLOBALS['po_filter'] = 'get_next_post_where';
check( 'the next link follows the order', 'WHERE p.ID = 2' === tbe_order_adjacent_where( 'WHERE core', true, array(), 'category', $post1 ) );
$GLOBALS['po_filter'] = 'get_previous_post_where';
check( 'the previous link follows the order', 'WHERE p.ID = 3' === tbe_order_adjacent_where( 'WHERE core', true, array(), 'category', $post1 ) );
check( 'the first post has no previous link', 'WHERE p.ID = 0' === tbe_order_adjacent_where( 'WHERE core', true, array(), 'category', get_post( 3 ) ) );
check( 'links that do not keep to the term are left alone', 'WHERE core' === tbe_order_adjacent_where( 'WHERE core', false, array(), 'category', $post1 ) );
$GLOBALS['po_filter'] = 'get_previous_post_join';
check( 'the term join is dropped once the neighbour is known', '' === tbe_order_adjacent_join( 'JOIN core', true, array(), 'category', $post1 ) );
check( 'an excluded term keeps WordPress\'s own links', 'JOIN core' === tbe_order_adjacent_join( 'JOIN core', true, array( 5 ), 'category', $post1 ) );
$GLOBALS['po_unlisted'] = array( 2 );
$GLOBALS['po_filter']   = 'get_next_post_where';
check( 'an unlisted post is skipped', 'WHERE p.ID = 0' === tbe_order_adjacent_where( 'WHERE core', true, array(), 'category', $post1 ) );
$GLOBALS['po_unlisted'] = array();
check( 'the plugin\'s functions answer from the theme', array( 3, 1, 2 ) === get_rpwc2_order( 'post', 5 ) && '3' === get_adjacent_rpwc2_posts( 1, 5, 'post', 'category' )->prev_post );

/* Keeping orders up to date ------------------------------------------------------------------------------- */

$db->pdo->exec( "UPDATE wp_posts SET post_status = 'publish' WHERE ID = 4" );
tbe_order_sync_post( 4 );
check( 'a newly published post takes the last place', array( 3, 1, 2, 4 ) === tbe_post_order( 'post', 5 ) );
$db->pdo->exec( "UPDATE wp_posts SET post_status = 'draft' WHERE ID = 4" );
tbe_order_sync_post( 4 );
check( 'a post back to draft loses its place', array( 3, 1, 2 ) === tbe_post_order( 'post', 5 ) );
$GLOBALS['po_settings']['order_new_first'] = 1;
$db->pdo->exec( "UPDATE wp_posts SET post_status = 'publish' WHERE ID = 4" );
tbe_order_sync_post( 4 );
check( 'with New posts go first, it takes the first place', array( 4, 3, 1, 2 ) === tbe_post_order( 'post', 5 ) );
$db->pdo->exec( 'UPDATE wp_term_relationships SET term_taxonomy_id = 106 WHERE object_id = 4' );
tbe_order_sync_post( 4 );
check( 'a post moved to another term loses its place in the old one', array( 3, 1, 2 ) === tbe_post_order( 'post', 5 ) );
$GLOBALS['po_settings']['post_order'] = array( 'tbe_commentary' => array( 'tbe_section' ) );
tbe_order_sync_post( 1 );
check( 'turning a taxonomy off keeps its places, ready to turn back on', array( 3, 1, 2 ) === tbe_post_order( 'post', 5 ) );
tbe_order_forget_term( 5 );
check( 'a deleted term takes its places and switches with it', array() === tbe_post_order( 'post', 5 ) && null === tbe_order_term_state( 'post', 5 ) );

/* The admin side ------------------------------------------------------------------------------------------ */

$GLOBALS['po_settings']['post_order'] = array( 'post' => array( 'category' ) );
check(
	'the tab keeps only real post type and taxonomy pairs',
	array( 'post' => array( 'category' ) ) === tbe_order_sanitize_types(
		array(
			'post' => array( 'category', 'tbe_section', '<x>' ),
			'nope' => array( 'category' ),
			'page' => 'category',
		)
	)
);
check( 'Editors and Administrators may reorder by default', 'manage_categories' === tbe_order_capability( 'post' ) );
$_POST = array(
	'post_type' => 'post',
	'term'      => '5',
);
check( 'a good request names the type, taxonomy and term', array( 'post', 'category', 5 ) === tbe_order_request() );
$GLOBALS['po_can'] = false;
try {
	tbe_order_request();
	check( 'a user without the capability is refused', false );
} catch ( TBE_Test_Die $e ) {
	check( 'a user without the capability is refused', '403' === $e->getMessage() );
}
$GLOBALS['po_can']   = true;
$GLOBALS['po_nonce'] = false;
try {
	tbe_order_request();
	check( 'a request without a good nonce is refused', false );
} catch ( TBE_Test_Die $e ) {
	check( 'a request without a good nonce is refused', 'nonce' === $e->getMessage() );
}
$GLOBALS['po_nonce'] = true;
$_POST               = array(
	'post_type' => 'post',
	'term'      => '9',
);
try {
	tbe_order_request();
	check( 'a term of a taxonomy not set up for the type is refused', false );
} catch ( TBE_Test_Die $e ) {
	check( 'a term of a taxonomy not set up for the type is refused', '400' === $e->getMessage() );
}
$_POST = array(
	'post_type' => 'page',
	'term'      => '5',
);
try {
	tbe_order_request();
	check( 'a post type not set up is refused', false );
} catch ( TBE_Test_Die $e ) {
	check( 'a post type not set up is refused', '403' === $e->getMessage() );
}
check( 'the screen address keeps the term', str_contains( tbe_order_screen_url( 'tbe_commentary', 9 ), 'page=tbe-order-tbe_commentary' ) && str_contains( tbe_order_screen_url( 'tbe_commentary', 9 ), 'term=9' ) );

$src = (string) file_get_contents( dirname( __DIR__ ) . '/inc/post-order-admin.php' );
check( 'every save and reset goes through the capability and nonce check', 2 === substr_count( $src, '= tbe_order_request();' ) );
check( 'the term counts use prepared SQL', ! preg_match( '/\$wpdb->(get_results|get_var|get_col|query)\(\s*"/', $src ) );

if ( $fails ) {
	echo $fails . " failed\n"; // phpcs:ignore WordPress.Security.EscapeOutput
	exit( 1 );
}
echo "all passed\n";

function add_query_arg( ...$a ) {
	$args = is_array( $a[0] ) ? $a[0] : array( $a[0] => $a[1] );
	$url  = is_array( $a[0] ) ? $a[1] : $a[2];
	return $url . ( str_contains( $url, '?' ) ? '&' : '?' ) . http_build_query( $args );
}
function admin_url( $path = '' ) {
	return 'https://thebible.exposed/wp-admin/' . $path;
}
