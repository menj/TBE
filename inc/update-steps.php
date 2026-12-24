<?php
/**
 * The update steps the runner in inc/updater.php works through (0.10.37).
 *
 * tbe_update_steps() lists every step in the order they run: name => label, callback and whether "Run again" may
 * repeat it. tbe_update_versions() says which steps each version added, so an upgrade runs only the steps of the
 * versions it passes. A callback takes a TBE_Update_Context: it reports rows (item, result), its progress inside
 * long loops, and, before it changes stored data, the original value of each item for the undo journal.
 *
 * @package tbe-child
 */

defined( 'ABSPATH' ) || exit;

/**
 * Every step, in the order they run.
 *
 * @return array<string,array{label:string,run:callable,repeatable:bool}>
 */
function tbe_update_steps(): array {
	return array(
		'check_data'          => array(
			'label'      => __( 'Check the scripture data files', 'tbe-child' ),
			'run'        => 'tbe_update_step_check_data',
			'repeatable' => true,
		),
		'renumber_ezra_links' => array(
			'label'      => __( 'Renumber links to Ezra Sutu’el 5:36–70', 'tbe-child' ),
			'run'        => 'tbe_update_step_renumber_ezra_links',
			// A link written after the upgrade to the restored passage (5:36 to 5:105) is already right.
			'repeatable' => false,
		),
		'site_content'        => array(
			'label'      => __( 'Draft the About, guide, contact and privacy pages and the site update posts', 'tbe-child' ),
			'run'        => 'tbe_update_step_site_content',
			// Each item is made once: one you trash or delete is not made again.
			'repeatable' => true,
		),
		'post_order_import'   => array(
			'label'      => __( 'Take over the post orders of the ReOrder Posts within Categories plugin', 'tbe-child' ),
			'run'        => 'tbe_update_step_post_order_import',
			// It fills only what the theme does not have yet, and leaves the plugin's own data alone.
			'repeatable' => true,
		),
		'post_tags'           => array(
			'label'      => __( 'Tag the commentary entries and site update posts (lower case, six at most)', 'tbe-child' ),
			'run'        => 'tbe_update_step_post_tags',
			// Only the theme's own entries and posts are tagged, and running it again changes nothing more.
			'repeatable' => true,
		),
		'note_types'          => array(
			'label'      => __( 'Give the commentary entries their types', 'tbe-child' ),
			'run'        => 'tbe_update_step_note_types',
			// Only the theme's own entries that have no type yet; a type chosen by hand stays.
			'repeatable' => true,
		),
		'clear_old_caches'    => array(
			'label'      => __( 'Clear search caches from earlier versions', 'tbe-child' ),
			'run'        => 'tbe_update_step_clear_old_caches',
			'repeatable' => true,
		),
	);
}

/**
 * The steps each version added. An upgrade from version A runs the steps of every version after A, up to and
 * including the theme's own, in the order of tbe_update_steps().
 *
 * @return array<string,string[]>
 */
function tbe_update_versions(): array {
	return array(
		'0.10.36' => array( 'renumber_ezra_links' ),
		'0.10.37' => array( 'check_data', 'clear_old_caches' ),
		'0.10.43' => array( 'site_content' ),
		'0.10.48' => array( 'post_order_import' ),
		'0.10.53' => array( 'post_tags' ),
		'0.10.65' => array( 'note_types' ),
	);
}

/** Step: every JSON file the reader depends on decodes, and each Septuagint and further book has chapters. */
function tbe_update_step_check_data( TBE_Update_Context $ctx ): void {
	$files = array_merge(
		array( 'books.json', 'canons.json', 'link-map.json', 'lxx/index.json' ),
		array_map( static fn( $f ) => 'further/' . basename( $f ), (array) glob( TBE_DIR . '/data/further/*.json' ) ),
		array_map( static fn( $f ) => 'lxx/' . basename( $f ), array_filter( (array) glob( TBE_DIR . '/data/lxx/*.json' ), static fn( $f ) => 'index.json' !== basename( $f ) ) )
	);
	$total = count( $files );
	$bad   = 0;
	foreach ( $files as $i => $rel ) {
		$path = TBE_DIR . '/data/' . $rel;
		$data = is_readable( $path ) ? json_decode( (string) file_get_contents( $path ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions
		$book = str_starts_with( $rel, 'further/' ) || ( str_starts_with( $rel, 'lxx/' ) && 'lxx/index.json' !== $rel );
		if ( ! is_array( $data ) ) {
			++$bad;
			$ctx->row( $rel, is_readable( $path ) ? __( 'Not valid JSON.', 'tbe-child' ) : __( 'Missing.', 'tbe-child' ), 'error' );
		} elseif ( $book && empty( $data['chapters'] ) ) {
			++$bad;
			$ctx->row( $rel, __( 'No chapters.', 'tbe-child' ), 'error' );
		}
		$ctx->progress( $i + 1, $total );
	}
	/* translators: %d: number of files */
	$ctx->row( 'data/', $bad ? sprintf( _n( '%d file has a problem; upload the theme again', '%d files have a problem; upload the theme again', $bad, 'tbe-child' ), $bad ) : sprintf( _n( '%d file checked, all readable', '%d files checked, all readable', $total, 'tbe-child' ), $total ) );
}

/**
 * Step: since 0.10.36, Ezra Sutu'el 5:36-70 in the King James numbering are 5:106-140, and 5:36-105 is the restored
 * passage. Links written by hand in posts, pages and notes to /bible/4-ezra/5/#v36 to #v70 move up by 70. Each post
 * changed is journalled first; a post already in the journal was done by an earlier run and is left alone, so a run
 * cut short and restarted does not move a link twice.
 */
function tbe_update_step_renumber_ezra_links( TBE_Update_Context $ctx ): void {
	global $wpdb;
	$ids   = array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type IN ('post','page','tbe_commentary') AND post_content LIKE %s", '%' . $wpdb->esc_like( '/bible/4-ezra/5/' ) . '%' ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$total = count( $ids );
	foreach ( $ids as $i => $id ) {
		$key = 'post:' . $id . ':post_content';
		if ( ! $ctx->journalled( $key ) ) {
			$old = (string) $wpdb->get_var( $wpdb->prepare( "SELECT post_content FROM {$wpdb->posts} WHERE ID = %d", $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$new = tbe_update_renumber_ezra( $old );
			if ( $new !== $old ) {
				$ctx->journal( $key, $old );
				$wpdb->update( $wpdb->posts, array( 'post_content' => $new ), array( 'ID' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				clean_post_cache( $id );
				/* translators: 1: post ID, 2: post title */
				$ctx->row( sprintf( __( 'Post %1$d: %2$s', 'tbe-child' ), $id, get_the_title( $id ) ), __( 'links renumbered', 'tbe-child' ), 'change' );
			}
		}
		$ctx->progress( $i + 1, $total );
	}
	if ( ! $total ) {
		$ctx->row( '/bible/4-ezra/5/', __( 'no links to renumber', 'tbe-child' ) );
	}
}

/** The text with each link to Ezra Sutu'el 5:36-70 moved to 5:106-140. */
function tbe_update_renumber_ezra( string $html ): string {
	return (string) preg_replace_callback(
		'~(/bible/4-ezra/5/?#v)(\d+)\b~',
		static fn( $m ) => (int) $m[2] >= 36 && (int) $m[2] <= 70 ? $m[1] . ( (int) $m[2] + 70 ) : $m[0],
		$html
	);
}

/**
 * Step: the search and Samaritan count caches carry the theme version in their names (inc/search.php,
 * inc/which-bible.php), so those of earlier versions are never read again. They expire on their own; this
 * removes them now. Caches only: nothing to journal.
 */
function tbe_update_step_clear_old_caches( TBE_Update_Context $ctx ): void {
	global $wpdb;
	$names = (array) $wpdb->get_col( $wpdb->prepare( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s", $wpdb->esc_like( '_transient_tbe_s_' ) . '%', $wpdb->esc_like( '_transient_tbe_sp_counts_' ) . '%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$total = count( $names );
	$gone  = 0;
	foreach ( $names as $i => $name ) {
		$transient = substr( (string) $name, strlen( '_transient_' ) );
		// The current version's Samaritan counts are kept; the search keys hash the version in, so all of them go.
		if ( 'tbe_sp_counts_' . TBE_VERSION !== $transient && delete_transient( $transient ) ) {
			++$gone;
		}
		$ctx->progress( $i + 1, $total );
	}
	/* translators: %d: number of caches removed */
	$ctx->row( __( 'Search caches', 'tbe-child' ), sprintf( _n( '%d removed', '%d removed', $gone, 'tbe-child' ), $gone ) );
}

/**
 * Step (0.10.43): the pages and posts in data/site/content.json, as drafts for the owner to read, complete and
 * publish. Nothing that exists is changed: an item is made only if its slug is free, and the keys made are kept in
 * tbe_site_content_made, so one the owner trashes or deletes is never made again. The privacy page becomes
 * WordPress's privacy policy page when none is set. "{home}" in the text is the site's address.
 */
function tbe_update_step_site_content( TBE_Update_Context $ctx ): void {
	$data = json_decode( (string) file_get_contents( TBE_DIR . '/data/site/content.json' ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	if ( ! is_array( $data ) ) {
		$ctx->row( 'data/site/content.json', __( 'Missing or not valid JSON.', 'tbe-child' ), 'error' );
		return;
	}
	$made  = (array) get_option( 'tbe_site_content_made', array() );
	$home  = untrailingslashit( home_url() );
	$items = array();
	foreach ( (array) ( $data['pages'] ?? array() ) as $item ) {
		$items[] = array( 'page', $item );
	}
	foreach ( (array) ( $data['posts'] ?? array() ) as $item ) {
		$items[] = array( 'post', $item );
	}
	$cat = 0;
	foreach ( $items as $i => list( $type, $item ) ) {
		$key = $type . ':' . $item['key'];
		$ctx->progress( $i + 1, count( $items ) );
		if ( in_array( $key, $made, true ) ) {
			continue;
		}
		$slug = (string) ( $item['slug'] ?? sanitize_title( $item['title'] ) );
		if ( get_page_by_path( $slug, OBJECT, $type ) ) {
			$made[] = $key;
			$ctx->row( $item['title'], __( 'already there, left as it is', 'tbe-child' ) );
			continue;
		}
		$post = array(
			'post_type'    => $type,
			'post_status'  => 'draft',
			'post_title'   => wp_slash( (string) $item['title'] ),
			'post_name'    => $slug,
			'post_content' => wp_slash( str_replace( '{home}', $home, (string) $item['content'] ) ),
			'menu_order'   => (int) ( $item['order'] ?? 0 ),
		);
		if ( 'post' === $type && ! empty( $data['category'] ) ) {
			if ( ! $cat ) {
				$term = term_exists( (string) $data['category'], 'category' );
				$term = $term ? $term : wp_insert_term( (string) $data['category'], 'category' );
				$cat  = is_array( $term ) ? (int) $term['term_id'] : 0;
			}
			$post['post_category'] = $cat ? array( $cat ) : array();
		}
		if ( 'post' === $type && ! empty( $item['tags'] ) ) {
			$post['tags_input'] = tbe_tags_clean( (array) $item['tags'] );
		}
		$id = wp_insert_post( $post, true );
		if ( is_wp_error( $id ) ) {
			$ctx->row( $item['title'], $id->get_error_message(), 'error' );
			continue;
		}
		$made[] = $key;
		if ( ! empty( $item['privacy'] ) && ! (int) get_option( 'wp_page_for_privacy_policy' ) ) {
			update_option( 'wp_page_for_privacy_policy', (int) $id );
		}
		$ctx->row( $item['title'], 'page' === $type ? __( 'page drafted', 'tbe-child' ) : __( 'post drafted', 'tbe-child' ), 'change' );
	}
	update_option( 'tbe_site_content_made', array_values( array_unique( $made ) ), false );
}

/** Step: the theme's own commentary entries that have no type get the type of their pack and themes (0.10.65). */
function tbe_update_step_note_types( TBE_Update_Context $ctx ): void {
	tbe_seed_note_types();
	$entries = array();
	foreach ( tbe_packs() as $pack ) {
		$entries += array_column( $pack['entries'], null, 'key' );
	}
	$ids     = get_posts(
		array(
			'post_type'      => 'tbe_commentary',
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'meta_key'       => 'tbe_pack_key', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- A one-off update step.
		)
	);
	$changed = 0;
	foreach ( $ids as $i => $id ) {
		$ctx->progress( $i + 1, count( $ids ) );
		$entry = $entries[ (string) get_post_meta( $id, 'tbe_pack_key', true ) ] ?? null;
		if ( $entry && tbe_pack_set_types( (int) $id, $entry ) ) {
			++$changed;
		}
	}
	$ctx->row( __( 'Commentary entries', 'tbe-child' ), sprintf( /* translators: 1: changed, 2: all */ __( '%1$d of %2$d given a type', 'tbe-child' ), $changed, count( $ids ) ), $changed ? 'change' : '' );
}

/**
 * Step (0.10.53): the tags of the commentary entries the starter packs made, and of the site update posts, from
 * the theme's data: lower case, six at most. Tags only: titles, text and the owner's edits are not touched. A tag
 * the theme used before that no longer has any post (the old capitalised themes) is removed.
 */
function tbe_update_step_post_tags( TBE_Update_Context $ctx ): void {
	$want = array();
	foreach ( tbe_packs() as $pack ) {
		foreach ( $pack['entries'] as $entry ) {
			$want[ 'pack:' . $entry['key'] ] = tbe_pack_tags( $entry );
		}
	}
	$old_themes = array();
	foreach ( tbe_packs() as $pack ) {
		foreach ( $pack['entries'] as $entry ) {
			$old_themes = array_merge( $old_themes, (array) ( $entry['themes'] ?? array() ) );
		}
	}
	$ids     = get_posts(
		array(
			'post_type'      => 'tbe_commentary',
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'meta_key'       => 'tbe_pack_key', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- A one-off update step.
		)
	);
	$changed = 0;
	foreach ( $ids as $i => $id ) {
		$ctx->progress( $i + 1, count( $ids ) );
		$tags = $want[ 'pack:' . get_post_meta( $id, 'tbe_pack_key', true ) ] ?? null;
		if ( null === $tags ) {
			continue;
		}
		$now  = (array) wp_get_post_tags( $id, array( 'fields' => 'names' ) );
		$sort = $tags;
		sort( $now );
		sort( $sort );
		if ( $now !== $sort ) {
			wp_set_post_tags( $id, $tags, false );
			++$changed;
		}
	}
	$ctx->row( __( 'Commentary entries', 'tbe-child' ), sprintf( /* translators: 1: changed, 2: all */ __( '%1$d of %2$d tagged', 'tbe-child' ), $changed, count( $ids ) ), $changed ? 'change' : '' );

	$data = json_decode( (string) file_get_contents( TBE_DIR . '/data/site/content.json' ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	foreach ( (array) ( $data['posts'] ?? array() ) as $item ) {
		$slug = (string) ( $item['slug'] ?? sanitize_title( $item['title'] ) );
		$post = get_page_by_path( $slug, OBJECT, 'post' );
		if ( $post && ! empty( $item['tags'] ) ) {
			wp_set_post_tags( $post->ID, tbe_tags_clean( (array) $item['tags'] ), false );
			$ctx->row( $item['title'], __( 'tagged', 'tbe-child' ), 'change' );
		}
	}

	$removed = 0;
	foreach ( array_unique( $old_themes ) as $name ) {
		$term = get_term_by( 'name', $name, 'post_tag' );
		if ( $term && 0 === (int) $term->count && mb_strtolower( $name ) !== $name ) {
			wp_delete_term( $term->term_id, 'post_tag' );
			++$removed;
		}
	}
	if ( $removed ) {
		$ctx->row( __( 'Old tags', 'tbe-child' ), sprintf( /* translators: %d: number */ __( '%d unused capitalised tags removed', 'tbe-child' ), $removed ), 'change' );
	}
}

/**
 * Step (0.10.48): the settings of the ReOrder Posts within Categories plugin, for the theme's post order. Which
 * post types and taxonomies are ordered (the plugin's option deefuse_ReOrderSettingAdminOptions) fills the
 * Post order tab when the theme has none yet; each term's switches (_rpwc2_sort_options) fill
 * tbe_post_order_terms where the theme has no switches for that term. The orders themselves need no copy: the
 * theme reads the plugin's _rpwc2 rows. The plugin's options are left as they are, so it can be used again.
 */
function tbe_update_step_post_order_import( TBE_Update_Context $ctx ): void {
	$plugin = get_option( 'deefuse_ReOrderSettingAdminOptions', array() );
	$terms  = get_option( '_rpwc2_sort_options', array() );
	if ( ! is_array( $plugin ) || ! is_array( $terms ) || ( ! $plugin && ! $terms ) ) {
		$ctx->row( __( 'Plugin settings', 'tbe-child' ), __( 'none found', 'tbe-child' ) );
		return;
	}
	$settings = get_option( 'tbe_settings', array() );
	$settings = is_array( $settings ) ? $settings : array();
	if ( empty( $settings['post_order'] ) && ! empty( $plugin['categories_checked'] ) && is_array( $plugin['categories_checked'] ) ) {
		$types = array();
		foreach ( $plugin['categories_checked'] as $type => $taxes ) {
			$type  = sanitize_key( (string) $type );
			$taxes = array_values( array_filter( array_map( 'sanitize_key', (array) $taxes ) ) );
			if ( '' !== $type && $taxes ) {
				$types[ $type ] = $taxes;
			}
		}
		if ( $types ) {
			$settings['post_order'] = $types;
			update_option( 'tbe_settings', $settings );
			/* translators: %d: number of post types */
			$ctx->row( __( 'Post types to order', 'tbe-child' ), sprintf( _n( '%d taken over', '%d taken over', count( $types ), 'tbe-child' ), count( $types ) ), 'change' );
		}
	}
	$theme = get_option( 'tbe_post_order_terms', array() );
	$theme = is_array( $theme ) ? $theme : array();
	$added = 0;
	foreach ( $terms as $type => $list ) {
		$type = sanitize_key( (string) $type );
		if ( '' === $type || ! is_array( $list ) ) {
			continue;
		}
		foreach ( $list as $term_id => $state ) {
			if ( (int) $term_id > 0 && is_array( $state ) && ! isset( $theme[ $type ][ (int) $term_id ] ) ) {
				$theme[ $type ][ (int) $term_id ] = array(
					'order'    => empty( $state['order'] ) ? 0 : 1,
					'override' => empty( $state['override'] ) ? 0 : 1,
				);
				++$added;
			}
		}
	}
	if ( $added ) {
		update_option( 'tbe_post_order_terms', $theme, true );
		if ( function_exists( 'tbe_order_terms' ) ) {
			tbe_order_terms( true );
		}
	}
	/* translators: %d: number of terms */
	$ctx->row( __( 'Ordered terms', 'tbe-child' ), sprintf( _n( '%d taken over', '%d taken over', $added, 'tbe-child' ), $added ), $added ? 'change' : '' );
}
