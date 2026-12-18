<?php
/**
 * Optional citation counts. The event table has no user, cookie, IP or session fields.
 *
 * @package tbe-child
 */

defined( 'ABSPATH' ) || exit;

function tbe_citation_prepare_stats(): bool {
	global $wpdb;
	if ( ! get_option( 'tbe_citation_table' ) ) {
		$table = $wpdb->prefix . 'tbe_citation_events';
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta(
			"CREATE TABLE $table (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			legacy_id bigint(20) unsigned DEFAULT NULL,
			post_id bigint(20) unsigned NOT NULL,
			citation_style varchar(50) NOT NULL,
			action_type varchar(20) NOT NULL,
			recorded datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY legacy_id (legacy_id),
			KEY recorded (recorded),
			KEY post_id (post_id),
			KEY action_style (action_type,citation_style)
		) " . $wpdb->get_charset_collate() . ';'
		);
		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) !== $table ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Verify the new table before using it.
			return false;
		}
		update_option( 'tbe_citation_table', 1, false );
	}
	return true;
}

function tbe_citation_schedule(): void {
	if ( get_option( 'tbe_citation_table' ) && ! wp_next_scheduled( 'tbe_citation_retention' ) ) {
		wp_schedule_event( time() + DAY_IN_SECONDS, 'daily', 'tbe_citation_retention' );
	}
}
add_action( 'admin_init', 'tbe_citation_schedule', 50 );
add_action(
	'switch_theme',
	static function () {
		wp_clear_scheduled_hook( 'tbe_citation_retention' );
	}
);
add_action(
	'tbe_citation_retention',
	static function () {
		global $wpdb;
		$days = (int) tbe_publishing_options( 'citations' )['analytics_retention_days'];
		if ( $days && get_option( 'tbe_citation_table' ) ) {
			$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE recorded < %s', $wpdb->prefix . 'tbe_citation_events', gmdate( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Scheduled removal of expired counts.
		}
	}
);

/** A missing consent signal never counts as permission. */
function tbe_citation_consent(): bool {
	$consent = apply_filters( 'tbe_citation_consent', null );
	if ( null !== $consent ) {
		return true === $consent;
	}
	$cookie  = static fn( $name ) => isset( $_COOKIE[ $name ] ) ? sanitize_text_field( wp_unslash( $_COOKIE[ $name ] ) ) : '';
	$moove   = json_decode( $cookie( 'moove_gdpr_popup' ), true );
	$borlabs = json_decode( $cookie( 'borlabs-cookie' ), true );
	return 'allow' === $cookie( 'cmplz_statistics' ) || 'yes' === $cookie( 'cookielawinfo-checkbox-analytics' )
		|| (bool) preg_match( '/(?:^|[,;\s])analytics:yes(?:$|[,;\s])/', $cookie( 'cookieyes-consent' ) )
		|| (bool) preg_match( '/\bstatistics:true\b/', $cookie( 'CookieConsent' ) )
		|| '1' === ( $moove['thirdparty'] ?? '' ) || true === ( $borlabs['statistics'] ?? false );
}

function tbe_citation_count(): void {
	global $wpdb;
	check_ajax_referer( 'tbe_citation_count', 'nonce' );
	$s = tbe_publishing_options( 'citations' );
	if ( ! $s['enable_analytics'] || tbe_publishing_external( 'citations' ) || ! get_option( 'tbe_citation_table' ) || apply_filters( 'tbe_citation_optout', false ) || ( $s['require_consent_for_analytics'] && ! tbe_citation_consent() ) ) {
		wp_send_json_success( false );
	}
	$id      = absint( $_POST['post_id'] ?? 0 );
	$event   = sanitize_key( wp_unslash( $_POST['event'] ?? '' ) );
	$format  = sanitize_key( wp_unslash( $_POST['format'] ?? '' ) );
	$allowed = 'export' === $event ? $s['enabled_export_formats'] : array_keys( tbe_citation_labels() );
	$post    = $id ? get_post( $id ) : null;
	if ( ! $post || ! is_post_publicly_viewable( $post ) || $post->post_password || in_array( $id, $s['excluded_posts'], true ) || ! in_array( $event, array( 'view', 'copy', 'export' ), true ) || ! in_array( $format, $allowed, true ) ) {
		wp_send_json_error( null, 400 );
	}
	$mode = $s['analytics_cooldown_mode'];
	if ( 'none' !== $mode ) {
		$ip      = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? '' ) );
		$visitor = 'ip_hash' === $mode ? $ip : ( wp_get_session_token() ?: $ip . sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ?? '' ) ) );
		$key     = 'tbe_count_' . wp_hash( $visitor . '|' . $event . '|' . $id . '|' . $format );
		if ( get_transient( $key ) ) {
			wp_send_json_success( false );
		}
		set_transient( $key, 1, 'view' === $event ? MINUTE_IN_SECONDS : 10 );
	}
	$result = $wpdb->insert(
		$wpdb->prefix . 'tbe_citation_events',
		array(
			'post_id'        => $id,
			'action_type'    => $event,
			'citation_style' => $format,
			'recorded'       => current_time( 'mysql', true ),
		)
	); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Append a validated event.
	if ( false === $result ) {
		wp_send_json_error( null, 500 );
	}
	wp_send_json_success( true );
}
add_action( 'wp_ajax_tbe_citation_count', 'tbe_citation_count' );
add_action( 'wp_ajax_nopriv_tbe_citation_count', 'tbe_citation_count' );

add_action(
	'admin_post_tbe_clear_citation_counts',
	static function () {
		global $wpdb;
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You cannot clear these counts.', 'tbe-child' ), 403 );
		}
		check_admin_referer( 'tbe_clear_citation_counts' );
		if ( get_option( 'tbe_citation_table' ) ) {
			$wpdb->query( $wpdb->prepare( 'DELETE FROM %i', $wpdb->prefix . 'tbe_citation_events' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Explicit administrator action.
			update_option( 'tbe_citation_history', 1, false );
		}
		wp_safe_redirect( admin_url( 'themes.php?page=tbe-settings&tab=citations' ) );
		exit;
	}
);

function tbe_citation_stats_panel(): void {
	global $wpdb;
	echo '<h2>' . esc_html__( 'Citation activity', 'tbe-child' ) . '</h2>';
	echo '<p>' . esc_html__( 'Counts record the article, action, format and time. Repeat limits use a short-lived hash. No visitor details are stored in the report.', 'tbe-child' ) . '</p>';
	if ( ! get_option( 'tbe_citation_table' ) ) {
		return;
	}
	$table  = $wpdb->prefix . 'tbe_citation_events';
	$rows   = $wpdb->get_results( $wpdb->prepare( 'SELECT citation_style, action_type, COUNT(*) AS n FROM %i GROUP BY citation_style, action_type ORDER BY citation_style', $table ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Current report on the settings screen.
	$totals = array(
		'view'   => 0,
		'copy'   => 0,
		'export' => 0,
	);
	$counts = array();
	foreach ( $rows as $row ) {
		if ( isset( $totals[ $row->action_type ] ) ) {
			$totals[ $row->action_type ]                        += (int) $row->n;
			$counts[ $row->citation_style ][ $row->action_type ] = (int) $row->n;
		}
	}
	$labels          = tbe_citation_labels() + tbe_citation_exports() + array( 'total' => __( 'Total', 'tbe-child' ) );
	$counts['total'] = $totals;
	echo '<table class="widefat striped"><thead><tr><th>' . esc_html__( 'Format', 'tbe-child' ) . '</th><th>' . esc_html__( 'Views', 'tbe-child' ) . '</th><th>' . esc_html__( 'Copies', 'tbe-child' ) . '</th><th>' . esc_html__( 'Downloads', 'tbe-child' ) . '</th></tr></thead><tbody>';
	foreach ( $counts as $slug => $row ) {
		printf( '<tr><th scope="row">%s</th><td>%d</td><td>%d</td><td>%d</td></tr>', esc_html( $labels[ $slug ] ?? $slug ), (int) ( $row['view'] ?? 0 ), (int) ( $row['copy'] ?? 0 ), (int) ( $row['export'] ?? 0 ) );
	}
	echo '</tbody></table>';
	$top = $wpdb->get_results( $wpdb->prepare( 'SELECT post_id, COUNT(*) AS n FROM %i GROUP BY post_id ORDER BY n DESC LIMIT 10', $table ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Top ten articles for the same report.
	if ( $top ) {
		echo '<h3>' . esc_html__( 'Most cited articles by activity', 'tbe-child' ) . '</h3><ol>';
		foreach ( $top as $item ) {
			printf( '<li>%s (%d)</li>', esc_html( get_the_title( $item->post_id ) ?: '#' . $item->post_id ), (int) $item->n );
		}
		echo '</ol><form action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" method="post"><input type="hidden" name="action" value="tbe_clear_citation_counts">';
		wp_nonce_field( 'tbe_clear_citation_counts' );
		echo '<button type="submit" class="button" data-tbe-confirm="' . esc_attr__( 'Permanently clear all citation counts?', 'tbe-child' ) . '">' . esc_html__( 'Clear counts', 'tbe-child' ) . '</button></form>';
	}
}

add_action(
	'admin_init',
	static function () {
		if ( is_admin() && function_exists( 'wp_add_privacy_policy_content' ) && tbe_publishing_options( 'citations' )['enable_analytics'] && ! tbe_publishing_external( 'citations' ) ) {
			wp_add_privacy_policy_content( __( 'Article citations', 'tbe-child' ), '<p>' . esc_html__( 'We count citation views, copies and downloads by article, time and format. A short-lived hash of the session or network address may limit repeat counts. No visitor identifier is stored with the events.', 'tbe-child' ) . '</p>' );
		}
	}
);
