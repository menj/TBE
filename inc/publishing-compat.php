<?php
/**
 * Read older content without rewriting posts, taking over active tools or exposing their UI.
 *
 * @package tbe-child
 */

defined( 'ABSPATH' ) || exit;

function tbe_publishing_external( string $tab ): bool {
	return 'citations' === $tab ? defined( 'CITEPRESS_VERSION' ) || function_exists( 'citepress_display_citation' ) : class_exists( 'Endmark_Plugin', false );
}

function tbe_publishing_aliases( string $tab ): array {
	return 'citations' === $tab
		? array(
			'block'     => 'citepress/block',
			'shortcode' => 'citepress_cite',
			'list'      => 'citepress_cite_bibliography',
		)
		: array(
			'block'     => 'endmark/endmark',
			'shortcode' => 'endmark',
		);
}

function tbe_previous_publishing_options( string $tab ): array {
	$old = get_option( 'citations' === $tab ? 'citepress_setting' : 'endmark_settings', array() );
	if ( ! is_array( $old ) || ! $old ) {
		return array();
	}
	if ( ! isset( $old['post_types'] ) ) {
		$where             = $old['where'] ?? 'post';
		$old['post_types'] = 'both' === $where ? array( 'post', 'page' ) : array( $where );
	}
	if ( 'citations' === $tab ) {
		$old += array( 'auto_display' => 'no' );
	}
	return $old;
}

function tbe_previous_mark_disabled( int $id ): bool {
	return (bool) get_post_meta( $id, '_endmark_disable', true );
}

/** Copy overrides in bounded batches. A new per-post choice always wins. */
function tbe_import_mark_overrides(): void {
	global $wpdb;
	if ( get_option( 'tbe_mark_imported' ) ) {
		return;
	}
	$ids = $wpdb->get_col( $wpdb->prepare( 'SELECT DISTINCT a.post_id FROM %i a LEFT JOIN %i b ON a.post_id=b.post_id AND b.meta_key=%s WHERE a.meta_key=%s AND b.meta_id IS NULL LIMIT 100', $wpdb->postmeta, $wpdb->postmeta, '_tbe_hide_mark', '_endmark_disable' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Migration of legacy metadata only.
	if ( $wpdb->last_error ) {
		return;
	}
	foreach ( $ids as $id ) {
		add_post_meta( (int) $id, '_tbe_hide_mark', (int) tbe_previous_mark_disabled( (int) $id ), true );
	}
	if ( ! $ids ) {
		update_option( 'tbe_mark_imported', 1, false );
	}
}

/** The old event log stays untouched. Never import it twice or after an explicit purge. */
function tbe_import_citation_events(): void {
	global $wpdb;
	if ( get_option( 'tbe_citation_history' ) || ! get_option( 'citepress_db_version' ) ) {
		return;
	}
	$table = $wpdb->prefix . 'citepress_analytics';
	if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) !== $table ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Check before copying the previous event log.
		return;
	}
	// The original event ID is unique in the new table, so a retry cannot duplicate history.
	$copied = $wpdb->query( $wpdb->prepare( 'INSERT IGNORE INTO %i (legacy_id, post_id, citation_style, action_type, recorded) SELECT id, post_id, citation_style, action_type, timestamp FROM %i', $wpdb->prefix . 'tbe_citation_events', $table ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- One-time copy between site tables.
	if ( false !== $copied ) {
		update_option( 'tbe_citation_history', 1, false );
	}
}

add_action(
	'admin_init',
	static function () {
		if ( ! current_user_can( 'manage_options' ) || wp_doing_ajax() ) {
			return;
		}
		foreach ( array( 'citations', 'closing' ) as $tab ) {
			if ( tbe_publishing_external( $tab ) ) {
				continue;
			}
			if ( false === get_option( 'tbe_' . $tab ) ) {
				add_option( 'tbe_' . $tab, tbe_publishing_options( $tab ), '', false );
			}
			if ( 'closing' === $tab ) {
				tbe_import_mark_overrides();
			} elseif ( ( tbe_publishing_options( $tab )['enable_analytics'] || get_option( 'citepress_db_version' ) ) && tbe_citation_prepare_stats() ) {
				tbe_import_citation_events();
			}
		}
	},
	30
);
