<?php
/**
 * Post order (0.10.48): a hand-set order for the posts of a category, tag, section or other term, built in from
 * the ReOrder Posts within Categories plugin (Aurovrata V. and others, GPLv2 or later).
 *
 * The order is stored the way the plugin stores it, so orders made with the plugin carry over and the plugin can
 * read the theme's: one post meta row `_rpwc2` per post and term, whose value is the term ID, and the order is the
 * order of the rows' meta IDs. Which post types and taxonomies can be ordered is the `post_order` setting
 * (Appearance, TBE, Post order); whether a term's order is used on the site is the option
 * `tbe_post_order_terms` (post type => term ID => on, override). The screens are in inc/post-order-admin.php.
 *
 * While the plugin is active, the theme leaves every part of this to it.
 *
 * @package tbe-child
 */

defined( 'ABSPATH' ) || exit;

/** The meta key of a post's place in a term's order. The plugin's key, so its orders carry over. */
const TBE_ORDER_META = '_rpwc2';

/** Whether the theme's post order runs: not while the plugin is active (filter `tbe_post_order_enabled`). */
function tbe_order_on(): bool {
	$plugin = defined( 'REORDER_POST_WITHIN_CATEGORIES_VERSION' ) || class_exists( 'Reorder_Post_Within_Categories', false );
	return (bool) apply_filters( 'tbe_post_order_enabled', ! $plugin );
}

/** Whether the plugin is active, for the notice on the settings tab. */
function tbe_order_plugin_active(): bool {
	return defined( 'REORDER_POST_WITHIN_CATEGORIES_VERSION' ) || class_exists( 'Reorder_Post_Within_Categories', false );
}

/**
 * The post types that can be ordered, each with the taxonomies whose terms can order it, from the `post_order`
 * setting. A post type or taxonomy that no longer exists, or no longer goes with the type, is left out.
 *
 * @return array<string,string[]>
 */
function tbe_order_types(): array {
	$out = array();
	foreach ( (array) tbe_setting( 'post_order' ) as $type => $taxes ) {
		$type = (string) $type;
		if ( ! post_type_exists( $type ) ) {
			continue;
		}
		$taxes = array_values(
			array_filter(
				array_map( 'strval', (array) $taxes ),
				static fn( string $tax ): bool => taxonomy_exists( $tax ) && is_object_in_taxonomy( $type, $tax )
			)
		);
		if ( $taxes ) {
			$out[ $type ] = $taxes;
		}
	}
	return $out;
}

/** The post statuses that hold a place in an order (filter `tbe_post_order_statuses`). */
function tbe_order_statuses(): array {
	$statuses = (array) apply_filters( 'tbe_post_order_statuses', array( 'publish', 'private', 'future' ) );
	return array_values( array_intersect( array_map( 'strval', $statuses ), array( 'publish', 'private', 'future', 'pending', 'draft' ) ) );
}

/* The per-term switches ----------------------------------------------------------------------------------- */

/**
 * Every term that has been set up: post type => term ID => array( 'order' => 0|1, 'override' => 0|1 ). "order"
 * puts the hand-set order on the site; "override" uses it even where a list asks for its own order.
 *
 * @param bool $reset Read the option again (after a save, and in the tests).
 * @return array<string,array<int,array{order:int,override:int}>>
 */
function tbe_order_terms( bool $reset = false ): array {
	static $cache = null;
	if ( null === $cache || $reset ) {
		$cache = array();
		foreach ( (array) get_option( 'tbe_post_order_terms', array() ) as $type => $terms ) {
			foreach ( (array) $terms as $term_id => $state ) {
				$cache[ (string) $type ][ (int) $term_id ] = array(
					'order'    => empty( $state['order'] ) ? 0 : 1,
					'override' => empty( $state['override'] ) ? 0 : 1,
				);
			}
		}
	}
	return $cache;
}

/**
 * A term's switches, or null when the term has never been set up for the type.
 *
 * @return array{order:int,override:int}|null
 */
function tbe_order_term_state( string $type, int $term_id ): ?array {
	return tbe_order_terms()[ $type ][ $term_id ] ?? null;
}

/** Store a term's switches. Setting up a term this way also makes new posts in it take a place in its order. */
function tbe_order_set_term_state( string $type, int $term_id, bool $order, bool $override ): void {
	$all                      = tbe_order_terms();
	$all[ $type ][ $term_id ] = array(
		'order'    => $order ? 1 : 0,
		'override' => $override ? 1 : 0,
	);
	update_option( 'tbe_post_order_terms', $all, true );
	tbe_order_terms( true );
}

/* Reading and writing an order ---------------------------------------------------------------------------- */

/**
 * The post IDs of a term's order, first to last, for one post type. Posts that left the term or the ranked
 * statuses since are still listed: the screen and the lifecycle hooks tidy them.
 *
 * @return int[]
 */
function tbe_post_order( string $type, int $term_id ): array {
	global $wpdb;
	$ids = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- the order is the meta IDs' order, which no API returns.
		$wpdb->prepare(
			"SELECT m.post_id FROM {$wpdb->postmeta} AS m INNER JOIN {$wpdb->posts} AS p ON p.ID = m.post_id WHERE m.meta_key = %s AND m.meta_value = %s AND p.post_type = %s ORDER BY m.meta_id ASC",
			TBE_ORDER_META,
			(string) $term_id,
			$type
		)
	);
	return array_values( array_unique( array_map( 'intval', (array) $ids ) ) );
}

/**
 * The posts of one type directly in a term (not its child terms), in a ranked status.
 *
 * @param string $by "date" for newest first, "title" for A to Z.
 * @return int[]
 */
function tbe_order_posts_in_term( string $type, string $taxonomy, int $term_id, string $by = 'date' ): array {
	$ids = get_posts(
		array(
			'post_type'        => $type,
			'post_status'      => tbe_order_statuses(),
			'posts_per_page'   => -1,
			'fields'           => 'ids',
			'no_found_rows'    => true,
			'suppress_filters' => true,
			'orderby'          => 'title' === $by ? 'title' : 'date',
			'order'            => 'title' === $by ? 'ASC' : 'DESC',
			'tax_query'        => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- the term's own posts are the point.
				array(
					'taxonomy'         => $taxonomy,
					'field'            => 'term_id',
					'terms'            => $term_id,
					'include_children' => false,
				),
			),
		)
	);
	return array_map( 'intval', (array) $ids );
}

/**
 * Write a term's whole order for one post type: the rows of that type for the term are replaced, in one insert,
 * so their meta IDs rise in the order given. IDs that are not whole numbers above zero, or repeat, are dropped.
 *
 * @param int[] $ids Post IDs, first to last.
 */
function tbe_order_write( string $type, int $term_id, array $ids ): bool {
	global $wpdb;
	$ids = array_values( array_unique( array_filter( array_map( 'intval', $ids ), static fn( int $id ): bool => $id > 0 ) ) );
	$old = tbe_post_order( $type, $term_id );
	if ( $old ) {
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->postmeta} WHERE meta_key = %s AND meta_value = %s AND post_id IN ( " . implode( ', ', array_fill( 0, count( $old ), '%d' ) ) . ' )', TBE_ORDER_META, (string) $term_id, ...$old ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- see tbe_post_order(); one %d per spread ID.
	}
	if ( $ids ) {
		$rows = implode( ', ', array_fill( 0, count( $ids ), '( %d, %s, %s )' ) );
		$args = array();
		foreach ( $ids as $id ) {
			array_push( $args, $id, TBE_ORDER_META, (string) $term_id );
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- one row of placeholders per ID, built above; one insert keeps the meta IDs in order.
		$done = $wpdb->query( $wpdb->prepare( "INSERT INTO {$wpdb->postmeta} ( post_id, meta_key, meta_value ) VALUES {$rows}", $args ) );
		if ( false === $done ) {
			return false;
		}
	}
	foreach ( array_unique( array_merge( $old, $ids ) ) as $id ) {
		wp_cache_delete( $id, 'post_meta' );
	}
	return true;
}

/**
 * The order the Reorder screen shows: the stored order, kept to posts still in the term and in a ranked status,
 * then the term's other posts, newest first.
 *
 * @return int[]
 */
function tbe_order_screen_ids( string $type, string $taxonomy, int $term_id ): array {
	$in_term = tbe_order_posts_in_term( $type, $taxonomy, $term_id );
	$ranked  = array_values( array_intersect( tbe_post_order( $type, $term_id ), $in_term ) );
	return array_merge( $ranked, array_values( array_diff( $in_term, $ranked ) ) );
}

/**
 * Save the order the owner set on the screen. Only posts of the type in the term are kept; any of the term's
 * posts the form left out go after the rest, newest first.
 *
 * @param int[] $ids Post IDs, first to last.
 */
function tbe_order_save( string $type, string $taxonomy, int $term_id, array $ids ): bool {
	$in_term = tbe_order_posts_in_term( $type, $taxonomy, $term_id );
	$ids     = array_values( array_intersect( array_unique( array_map( 'intval', $ids ) ), $in_term ) );
	return tbe_order_write( $type, $term_id, array_merge( $ids, array_values( array_diff( $in_term, $ids ) ) ) );
}

/**
 * Put a position number on each post and sort by it: the screen's fallback when JavaScript is off, and the way
 * a keyboard user moves a post. Equal numbers keep the order they came in.
 *
 * @param int[]           $ids       Post IDs in the order the form sent them.
 * @param array<int,mixed> $positions Post ID => position the owner typed.
 * @return int[]
 */
function tbe_order_by_positions( array $ids, array $positions ): array {
	$rows = array();
	foreach ( array_values( $ids ) as $i => $id ) {
		$id     = (int) $id;
		$pos    = isset( $positions[ $id ] ) && is_numeric( $positions[ $id ] ) ? (float) $positions[ $id ] : (float) ( $i + 1 );
		$rows[] = array( $pos, $i, $id );
	}
	usort( $rows, static fn( array $a, array $b ): int => array( $a[0], $a[1] ) <=> array( $b[0], $b[1] ) );
	return array_column( $rows, 2 );
}

/* The site: lists of a term ------------------------------------------------------------------------------- */

/**
 * The post type and term whose order a query should follow, or null. The query lists one term (a category,
 * tag or other term page, or a list of one term); the post type is the query's own, or the first type set up
 * for that taxonomy whose order for the term is on. A list that asks for its own order keeps it unless the
 * term's "override" switch is on. Filter `tbe_post_order_applies` has the last word.
 *
 * @param WP_Query $query The query.
 * @return array{0:string,1:int}|null
 */
function tbe_order_query_target( $query ): ?array {
	if ( ! ( $query instanceof WP_Query ) || ! ( $query->is_category || $query->is_tag || $query->is_tax ) ) {
		return null;
	}
	if ( (int) $query->is_category + (int) $query->is_tag + (int) $query->is_tax > 1 ) {
		return null;
	}
	if ( isset( $query->tax_query->queries ) ) {
		$clauses = array_filter( (array) $query->tax_query->queries, 'is_array' );
		if ( count( $clauses ) > 1 ) {
			return null;
		}
		foreach ( $clauses as $clause ) {
			if ( count( (array) ( $clause['terms'] ?? array() ) ) > 1 ) {
				return null;
			}
		}
	}
	$term = $query->get_queried_object();
	if ( ! ( $term instanceof WP_Term ) ) {
		return null;
	}
	$types = tbe_order_types();
	$want  = $query->get( 'post_type' );
	if ( 'any' === $want || ( is_array( $want ) && count( $want ) > 1 ) ) {
		return null;
	}
	$want       = is_array( $want ) ? (string) reset( $want ) : (string) $want;
	$candidates = '' !== $want ? array( $want ) : array_keys( $types );
	$target     = null;
	foreach ( $candidates as $type ) {
		$state = tbe_order_term_state( $type, (int) $term->term_id );
		if ( in_array( $term->taxonomy, $types[ $type ] ?? array(), true ) && $state && $state['order'] ) {
			$own    = $query->get( 'orderby' );
			$target = ( empty( $own ) || $state['override'] ) ? array( $type, (int) $term->term_id ) : null;
			break;
		}
	}
	return apply_filters( 'tbe_post_order_applies', $target, $query, $term );
}

/**
 * posts_clauses: a list of a term that follows its order. Posts with a place come first, in order; the term's
 * other posts follow in the list's own order, so a post never drops out of the list for want of a place.
 *
 * @param array    $clauses The query's clauses.
 * @param WP_Query $query   The query.
 * @return array
 */
function tbe_order_clauses( $clauses, $query ) {
	$target = tbe_order_query_target( $query );
	if ( ! $target ) {
		return $clauses;
	}
	global $wpdb;
	$clauses['join']   .= $wpdb->prepare(
		" LEFT JOIN ( SELECT tbe_rm.post_id, MIN( tbe_rm.meta_id ) AS rank_id FROM {$wpdb->postmeta} AS tbe_rm INNER JOIN {$wpdb->posts} AS tbe_rp ON tbe_rp.ID = tbe_rm.post_id WHERE tbe_rm.meta_key = %s AND tbe_rm.meta_value = %s AND tbe_rp.post_type = %s GROUP BY tbe_rm.post_id ) AS tbe_rank ON tbe_rank.post_id = {$wpdb->posts}.ID",
		TBE_ORDER_META,
		(string) $target[1],
		$target[0]
	);
	$own                = trim( (string) $clauses['orderby'] );
	$clauses['orderby'] = 'tbe_rank.rank_id IS NULL ASC, tbe_rank.rank_id ASC' . ( '' !== $own ? ', ' . $own : '' );
	return $clauses;
}

/* The site: previous and next ----------------------------------------------------------------------------- */

/**
 * The term whose order the previous and next links of a post follow, when they keep to the same term: the
 * first of the post's terms in that taxonomy, less the excluded ones, whose order is on (filter
 * `tbe_post_order_adjacent_term` picks another).
 *
 * @param WP_Post   $post     The post.
 * @param string    $taxonomy The links' taxonomy.
 * @param int[]|int $excluded Term IDs the links skip.
 */
function tbe_order_adjacent_term( $post, string $taxonomy, $excluded ): int {
	if ( ! ( $post instanceof WP_Post ) || ! in_array( $taxonomy, tbe_order_types()[ $post->post_type ] ?? array(), true ) ) {
		return 0;
	}
	$terms = wp_get_object_terms( $post->ID, $taxonomy, array( 'fields' => 'ids' ) );
	if ( is_wp_error( $terms ) ) {
		return 0;
	}
	$terms = array_values( array_diff( array_map( 'intval', $terms ), array_map( 'intval', (array) $excluded ) ) );
	$terms = array_values(
		array_filter(
			$terms,
			static function ( int $term_id ) use ( $post ): bool {
				$state = tbe_order_term_state( $post->post_type, $term_id );
				return $state && $state['order'];
			}
		)
	);
	return (int) apply_filters( 'tbe_post_order_adjacent_term', $terms[0] ?? 0, $terms, $post, $taxonomy );
}

/**
 * The published post before or after a post in a term's order, 0 at either end, or null when the post has no
 * place in the order (the links then keep WordPress's own order). Unlisted posts are skipped.
 */
function tbe_order_neighbour( int $post_id, int $term_id, string $type, bool $previous ): ?int {
	global $wpdb;
	$mine = $wpdb->get_var( $wpdb->prepare( "SELECT MIN( meta_id ) FROM {$wpdb->postmeta} WHERE post_id = %d AND meta_key = %s AND meta_value = %s", $post_id, TBE_ORDER_META, (string) $term_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- see tbe_post_order().
	if ( null === $mine ) {
		return null;
	}
	$skip = function_exists( 'tbe_unlisted_ids' ) ? array_map( 'intval', (array) tbe_unlisted_ids() ) : array();
	$skip = $skip ? ' AND p.ID NOT IN ( ' . implode( ', ', $skip ) . ' )' : '';
	$cmp  = $previous ? '<' : '>';
	$dir  = $previous ? 'DESC' : 'ASC';
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the comparison, direction and skipped whole numbers are built above, not from input.
	$id = $wpdb->get_var( $wpdb->prepare( "SELECT m.post_id FROM {$wpdb->postmeta} AS m INNER JOIN {$wpdb->posts} AS p ON p.ID = m.post_id WHERE m.meta_key = %s AND m.meta_value = %s AND p.post_type = %s AND p.post_status = 'publish' AND m.meta_id {$cmp} %d{$skip} ORDER BY m.meta_id {$dir} LIMIT 1", TBE_ORDER_META, (string) $term_id, $type, (int) $mine ) );
	return (int) $id;
}

/**
 * The neighbour a previous or next link should show, or null to leave WordPress's own.
 *
 * @param bool      $same     Whether the link keeps to the same term.
 * @param int[]|int $excluded Excluded term IDs.
 * @param string    $taxonomy The taxonomy.
 * @param WP_Post   $post     The post.
 */
function tbe_order_adjacent_id( $same, $excluded, $taxonomy, $post, bool $previous ): ?int {
	if ( ! $same || ! ( $post instanceof WP_Post ) ) {
		return null;
	}
	$term = tbe_order_adjacent_term( $post, (string) $taxonomy, $excluded );
	return $term ? tbe_order_neighbour( (int) $post->ID, $term, $post->post_type, $previous ) : null;
}

/** get_{previous,next}_post_join: the term join is not needed once the neighbour is known. */
function tbe_order_adjacent_join( $join, $same, $excluded, $taxonomy, $post ) {
	$previous = 'get_previous_post_join' === current_filter();
	return null === tbe_order_adjacent_id( $same, $excluded, $taxonomy, $post, $previous ) ? $join : '';
}

/** get_{previous,next}_post_where: the neighbour in the term's order. */
function tbe_order_adjacent_where( $where, $same, $excluded, $taxonomy, $post ) {
	$previous = 'get_previous_post_where' === current_filter();
	$id       = tbe_order_adjacent_id( $same, $excluded, $taxonomy, $post, $previous );
	return null === $id ? $where : sprintf( 'WHERE p.ID = %d', $id );
}

/* Keeping orders up to date ------------------------------------------------------------------------------- */

/**
 * Give a post its places: one in each set-up term it is in while its status is ranked, at the end of the order
 * (or the start, with "New posts go first"); none in a term it left, or while it is a draft, pending or in the
 * Trash. Places in terms the settings no longer cover are kept, so turning a taxonomy back on restores them.
 */
function tbe_order_sync_post( int $post_id ): void {
	$post = get_post( $post_id );
	if ( ! ( $post instanceof WP_Post ) ) {
		return;
	}
	$taxes = tbe_order_types()[ $post->post_type ] ?? array();
	$setup = array_keys( tbe_order_terms()[ $post->post_type ] ?? array() );
	$have  = array_map( 'intval', (array) get_post_meta( $post_id, TBE_ORDER_META, false ) );
	if ( ! $taxes && ! $have ) {
		return;
	}
	$ranked = in_array( $post->post_status, tbe_order_statuses(), true );
	$all    = array();
	foreach ( get_object_taxonomies( $post->post_type ) as $tax ) {
		$ids = wp_get_object_terms( $post_id, $tax, array( 'fields' => 'ids' ) );
		$all = array_merge( $all, is_wp_error( $ids ) ? array() : array_map( 'intval', $ids ) );
	}
	$keep = $ranked ? $all : array();
	foreach ( array_diff( $have, $keep ) as $term_id ) {
		delete_post_meta( $post_id, TBE_ORDER_META, (string) $term_id );
	}
	if ( ! $ranked || ! $taxes ) {
		return;
	}
	$want = array();
	foreach ( $taxes as $tax ) {
		$ids  = wp_get_object_terms( $post_id, $tax, array( 'fields' => 'ids' ) );
		$want = array_merge( $want, is_wp_error( $ids ) ? array() : array_map( 'intval', $ids ) );
	}
	foreach ( array_diff( array_intersect( $want, $setup ), $have ) as $term_id ) {
		if ( tbe_setting( 'order_new_first' ) ) {
			tbe_order_write( $post->post_type, (int) $term_id, array_merge( array( $post_id ), tbe_post_order( $post->post_type, (int) $term_id ) ) );
		} else {
			add_post_meta( $post_id, TBE_ORDER_META, (string) $term_id );
		}
	}
}

/** delete_term: a deleted term's places and switches go with it. */
function tbe_order_forget_term( $term_id ): void {
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.SlowDBQuery -- every place in the term goes at once.
	$wpdb->delete(
		$wpdb->postmeta,
		array(
			'meta_key'   => TBE_ORDER_META, // phpcs:ignore WordPress.DB.SlowDBQuery -- as above.
			'meta_value' => (string) (int) $term_id, // phpcs:ignore WordPress.DB.SlowDBQuery -- as above.
		)
	);
	$all     = tbe_order_terms();
	$changed = false;
	foreach ( $all as $type => $terms ) {
		if ( isset( $terms[ (int) $term_id ] ) ) {
			unset( $all[ $type ][ (int) $term_id ] );
			$changed = true;
		}
	}
	if ( $changed ) {
		update_option( 'tbe_post_order_terms', $all, true );
		tbe_order_terms( true );
	}
}

/* Functions the plugin offers, for code written against it ------------------------------------------------ */

if ( ! function_exists( 'get_rpwc2_order' ) ) {
	/**
	 * The plugin's function: the post IDs of a term's order.
	 *
	 * @param string $post_type Post type.
	 * @param int    $term_id   Term ID.
	 * @return int[]
	 */
	function get_rpwc2_order( $post_type, $term_id ) { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- the plugin's name, for code written against it.
		return tbe_post_order( (string) $post_type, (int) $term_id );
	}
}

if ( ! function_exists( 'get_adjacent_rpwc2_posts' ) ) {
	/**
	 * The plugin's function: the posts before and after a post in a term's order.
	 *
	 * @param int    $post_id   Post ID.
	 * @param int    $term_id   Term ID.
	 * @param string $post_type Post type.
	 * @param string $taxonomy  Taxonomy (unused, as in the plugin).
	 * @return object|null With prev_post and next_post, or null when the term's order is off.
	 */
	function get_adjacent_rpwc2_posts( $post_id, $term_id, $post_type, $taxonomy ) { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals, Generic.CodeAnalysis.UnusedFunctionParameter -- the plugin's name and signature.
		$state = tbe_order_term_state( (string) $post_type, (int) $term_id );
		if ( ! $state || ! $state['order'] ) {
			return null;
		}
		return (object) array(
			'prev_post' => (string) tbe_order_neighbour( (int) $post_id, (int) $term_id, (string) $post_type, true ),
			'next_post' => (string) tbe_order_neighbour( (int) $post_id, (int) $term_id, (string) $post_type, false ),
		);
	}
}

/* Hooks ---------------------------------------------------------------------------------------------------- */

if ( tbe_order_on() ) {
	if ( ! is_admin() ) {
		add_filter( 'posts_clauses', 'tbe_order_clauses', 20, 2 );
		add_filter( 'get_previous_post_join', 'tbe_order_adjacent_join', 10, 5 );
		add_filter( 'get_next_post_join', 'tbe_order_adjacent_join', 10, 5 );
		add_filter( 'get_previous_post_where', 'tbe_order_adjacent_where', 10, 5 );
		add_filter( 'get_next_post_where', 'tbe_order_adjacent_where', 10, 5 );
	}
	add_action(
		'transition_post_status',
		static function ( $new_status, $old_status, $post ) {
			if ( $post instanceof WP_Post && ! wp_is_post_revision( $post ) ) {
				tbe_order_sync_post( (int) $post->ID );
			}
		},
		10,
		3
	);
	// The block editor saves a post's terms after its status, so the terms' save checks again.
	add_action(
		'set_object_terms',
		static function ( $object_id ) {
			if ( get_post( (int) $object_id ) ) {
				tbe_order_sync_post( (int) $object_id );
			}
		}
	);
	add_action( 'delete_term', 'tbe_order_forget_term' );
}

if ( is_admin() ) {
	require_once __DIR__ . '/post-order-admin.php';
}
