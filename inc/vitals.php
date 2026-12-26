<?php
/**
 * Web Vitals (0.11.0): how fast the site is for the people who read it. Off until an administrator turns it on
 * under Appearance → Web Vitals. Readers' browsers then measure each page with Google's web-vitals library
 * (assets/js/lib/, Apache 2.0) and send the figures to this site. Nothing goes anywhere else. A row holds the
 * measure, its value, the kind of page, phone or desktop, the part of the page at fault and the hour. It holds no
 * cookie, network address, browser name, account or page address. Signed-in people are not measured, and rows are
 * deleted after 90 days.
 *
 * @package tbe-child
 */

defined( 'ABSPATH' ) || exit;

/** Days a measure is kept. */
const TBE_VITALS_DAYS = 90;

/** The most rows kept; past it, new measures wait for old ones to expire. */
const TBE_VITALS_MAX_ROWS = 200000;

/** The measures taken, with their names, units and the limits web.dev gives for "good" and "poor". */
function tbe_vitals_metrics(): array {
	return array(
		'LCP'  => array( __( 'Largest content shown', 'tbe-child' ), 'ms', 2500, 4000 ),
		'INP'  => array( __( 'Response to a tap or click', 'tbe-child' ), 'ms', 200, 500 ),
		'CLS'  => array( __( 'Layout movement', 'tbe-child' ), '', 0.1, 0.25 ),
		'FCP'  => array( __( 'First content shown', 'tbe-child' ), 'ms', 1800, 3000 ),
		'TTFB' => array( __( 'Server’s first answer', 'tbe-child' ), 'ms', 800, 1800 ),
	);
}

/** Whether measuring is turned on. */
function tbe_vitals_on(): bool {
	return (bool) get_option( 'tbe_vitals_on', false );
}

/** The table's name. */
function tbe_vitals_table(): string {
	global $wpdb;
	return $wpdb->prefix . 'tbe_vitals';
}

/** Make the table, once. */
function tbe_vitals_install(): bool {
	global $wpdb;
	if ( get_option( 'tbe_vitals_table' ) ) {
		return true;
	}
	$table = tbe_vitals_table();
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta(
		"CREATE TABLE $table (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		metric varchar(4) NOT NULL,
		value double NOT NULL,
		page varchar(40) NOT NULL,
		device varchar(7) NOT NULL,
		element varchar(190) NOT NULL,
		recorded datetime NOT NULL,
		PRIMARY KEY  (id),
		KEY recorded (recorded),
		KEY metric_page (metric,page)
	) " . $wpdb->get_charset_collate() . ';'
	);
	if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) !== $table ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Verify the new table before using it.
		return false;
	}
	update_option( 'tbe_vitals_table', 1, false );
	return true;
}

/** The kind of page being shown, as the report groups it. */
function tbe_vitals_page(): string {
	$request = tbe_request();
	if ( $request ) {
		return sanitize_key( (string) $request['view'] );
	}
	foreach ( array(
		'home'       => is_front_page(),
		'commentary' => is_singular( 'tbe_commentary' ),
		'search'     => is_search(),
		'not-found'  => is_404(),
		'archive'    => is_archive(),
	) as $name => $is ) {
		if ( $is ) {
			return $name;
		}
	}
	return 'page';
}

add_action(
	'wp_enqueue_scripts',
	static function () {
		if ( ! tbe_vitals_on() || is_user_logged_in() || is_preview() || is_customize_preview() ) {
			return;
		}
		$defer = array(
			'in_footer' => true,
			'strategy'  => 'defer',
		);
		tbe_enqueue_theme_script( 'tbe-web-vitals', 'assets/js/lib/web-vitals.attribution.iife.js', array(), $defer );
		tbe_enqueue_theme_script( 'tbe-vitals', 'assets/js/vitals.js', array( 'tbe-web-vitals' ), $defer );
		wp_localize_script(
			'tbe-vitals',
			'tbeVitals',
			array(
				'url'  => rest_url( 'tbe/v1/vitals' ),
				'page' => tbe_vitals_page(),
			)
		);
	}
);

/**
 * One measure as it may be stored, or null when it is not one.
 *
 * @param mixed $item What the browser sent.
 */
function tbe_vitals_clean( $item ): ?array {
	if ( ! is_array( $item ) || ! isset( $item['name'], $item['value'] ) || ! is_string( $item['name'] ) || ! is_numeric( $item['value'] ) ) {
		return null;
	}
	$value = (float) $item['value'];
	if ( ! isset( tbe_vitals_metrics()[ $item['name'] ] ) || $value < 0 || $value > ( 'CLS' === $item['name'] ? 100 : 600000 ) ) {
		return null;
	}
	// A CSS selector only: tags, classes and ids, never the text of the page.
	$element = is_string( $item['element'] ?? null ) ? (string) preg_replace( '/[^A-Za-z0-9 ._#>:()\[\]="\'-]/', '', $item['element'] ) : '';
	return array(
		'metric'  => $item['name'],
		'value'   => round( $value, 'CLS' === $item['name'] ? 4 : 0 ),
		'element' => substr( $element, 0, 190 ),
	);
}

/** Take the measures of one page view. */
function tbe_vitals_collect( WP_REST_Request $request ): WP_REST_Response {
	global $wpdb;
	$done = new WP_REST_Response( null, 204 );
	// Only this site's own pages may send, and each address a limited number of times a minute.
	$origin = (string) $request->get_header( 'origin' );
	if ( ! tbe_vitals_on() || ( '' !== $origin && wp_parse_url( $origin, PHP_URL_HOST ) !== wp_parse_url( home_url(), PHP_URL_HOST ) ) ) {
		return $done;
	}
	$body = json_decode( substr( (string) $request->get_body(), 0, 4000 ), true );
	if ( ! is_array( $body ) || ! is_array( $body['metrics'] ?? null ) || tbe_rate_left( 'vitals', 30 ) < 0 || ! tbe_vitals_install() ) {
		return $done;
	}
	$table = tbe_vitals_table();
	$rows  = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT MAX(id) - MIN(id) FROM %i', $table ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- A cheap upper bound on the table's size.
	if ( $rows >= TBE_VITALS_MAX_ROWS ) {
		return $done;
	}
	$page   = substr( sanitize_key( (string) ( $body['page'] ?? '' ) ), 0, 40 );
	$device = 'phone' === ( $body['device'] ?? '' ) ? 'phone' : 'desktop';
	foreach ( array_slice( $body['metrics'], 0, 5 ) as $item ) {
		$row = tbe_vitals_clean( $item );
		if ( $row ) {
			$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Append a validated measure.
				$table,
				$row + array(
					'page'     => '' === $page ? 'page' : $page,
					'device'   => $device,
					'recorded' => gmdate( 'Y-m-d H:00:00' ),
				)
			);
		}
	}
	return $done;
}

add_action(
	'rest_api_init',
	static function () {
		if ( ! tbe_vitals_on() ) {
			return;
		}
		register_rest_route(
			'tbe/v1',
			'/vitals',
			array(
				'methods'             => 'POST',
				'permission_callback' => '__return_true', // Public on purpose: readers are not signed in. Everything sent is checked.
				'callback'            => 'tbe_vitals_collect',
			)
		);
	}
);

/**
 * The value three readers in four are at or below.
 *
 * @param float[] $values Values.
 */
function tbe_vitals_p75( array $values ): float {
	sort( $values );
	return $values ? (float) $values[ (int) ceil( count( $values ) * 0.75 ) - 1 ] : 0.0;
}

/** A value with its unit and verdict. */
function tbe_vitals_show( string $metric, float $value ): string {
	[ , $unit, $good, $poor ] = tbe_vitals_metrics()[ $metric ];

	$verdict = $value <= $good ? __( 'good', 'tbe-child' ) : ( $value <= $poor ? __( 'needs work', 'tbe-child' ) : __( 'poor', 'tbe-child' ) );
	$number  = 'ms' === $unit ? number_format_i18n( $value ) . ' ms' : number_format_i18n( $value, 2 );
	return $number . ' (' . $verdict . ')';
}

/**
 * The last 28 days, grouped for the report.
 *
 * @param array<object> $rows Rows with metric, value, page, device and element.
 * @return array{overall:array,pages:array,faults:array}
 */
function tbe_vitals_summary( array $rows ): array {
	$overall = array();
	$pages   = array();
	$faults  = array();
	foreach ( $rows as $row ) {
		$metrics = tbe_vitals_metrics();
		if ( ! isset( $metrics[ $row->metric ] ) ) {
			continue;
		}
		$overall[ $row->metric ][]                                    = (float) $row->value;
		$pages[ $row->page . ' · ' . $row->device ][ $row->metric ][] = (float) $row->value;
		if ( '' !== $row->element && (float) $row->value > $metrics[ $row->metric ][2] ) {
			$faults[ $row->metric ][ $row->element ] = ( $faults[ $row->metric ][ $row->element ] ?? 0 ) + 1;
		}
	}
	ksort( $pages );
	foreach ( $faults as &$list ) {
		arsort( $list );
		$list = array_slice( $list, 0, 5, true );
	}
	unset( $list );
	return array(
		'overall' => $overall,
		'pages'   => $pages,
		'faults'  => $faults,
	);
}

/** Appearance → Web Vitals. */
function tbe_vitals_screen(): void {
	global $wpdb;
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	echo '<div class="wrap"><h1>' . esc_html__( 'Web Vitals', 'tbe-child' ) . '</h1>';
	echo '<p>' . esc_html__( 'How fast the site is for its readers. Their browsers measure each page and send the figures to this site only. No cookie, network address, browser name, account or page address is stored. Signed-in people are not measured. Figures are deleted after 90 days. Not every browser reports every measure.', 'tbe-child' ) . '</p>';
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="tbe_vitals_save">';
	wp_nonce_field( 'tbe_vitals_save' );
	echo '<p><label><input type="checkbox" name="on" value="1"' . checked( tbe_vitals_on(), true, false ) . '> ' . esc_html__( 'Measure readers’ pages', 'tbe-child' ) . '</label></p>';
	echo '<p><button type="submit" class="button button-primary" name="do" value="save">' . esc_html__( 'Save', 'tbe-child' ) . '</button> <button type="submit" class="button" name="do" value="clear">' . esc_html__( 'Delete all figures', 'tbe-child' ) . '</button></p></form>';
	if ( ! get_option( 'tbe_vitals_table' ) ) {
		echo '<p>' . esc_html__( 'Nothing has been measured yet.', 'tbe-child' ) . '</p></div>';
		return;
	}
	$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT metric, value, page, device, element FROM %i WHERE recorded >= %s ORDER BY id DESC LIMIT 60000', tbe_vitals_table(), gmdate( 'Y-m-d H:i:s', time() - 28 * DAY_IN_SECONDS ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- The current report.
	$sum  = tbe_vitals_summary( (array) $rows );
	if ( ! $sum['overall'] ) {
		echo '<p>' . esc_html__( 'Nothing has been measured in the last 28 days.', 'tbe-child' ) . '</p></div>';
		return;
	}
	if ( 60000 === count( (array) $rows ) ) {
		echo '<p><strong>' . esc_html__( 'There are more figures than one report reads: what follows is from the latest 60,000, not the whole 28 days.', 'tbe-child' ) . '</strong></p>';
	}
	echo '<h2>' . esc_html__( 'The last 28 days: the figure three readers in four are within', 'tbe-child' ) . '</h2><table class="widefat striped"><thead><tr><th>' . esc_html__( 'Measure', 'tbe-child' ) . '</th><th>' . esc_html__( 'Figure', 'tbe-child' ) . '</th><th>' . esc_html__( 'Views measured', 'tbe-child' ) . '</th></tr></thead><tbody>';
	foreach ( tbe_vitals_metrics() as $key => $metric ) {
		if ( isset( $sum['overall'][ $key ] ) ) {
			echo '<tr><th scope="row">' . esc_html( $metric[0] . ' (' . $key . ')' ) . '</th><td>' . esc_html( tbe_vitals_show( $key, tbe_vitals_p75( $sum['overall'][ $key ] ) ) ) . '</td><td>' . esc_html( number_format_i18n( count( $sum['overall'][ $key ] ) ) ) . '</td></tr>';
		}
	}
	echo '</tbody></table><h2>' . esc_html__( 'By kind of page', 'tbe-child' ) . '</h2><table class="widefat striped"><thead><tr><th>' . esc_html__( 'Page', 'tbe-child' ) . '</th>';
	foreach ( array_keys( tbe_vitals_metrics() ) as $key ) {
		echo '<th>' . esc_html( $key ) . '</th>';
	}
	echo '</tr></thead><tbody>';
	foreach ( $sum['pages'] as $page => $measured ) {
		echo '<tr><th scope="row">' . esc_html( $page ) . '</th>';
		foreach ( array_keys( tbe_vitals_metrics() ) as $key ) {
			echo '<td>' . ( isset( $measured[ $key ] ) ? esc_html( tbe_vitals_show( $key, tbe_vitals_p75( $measured[ $key ] ) ) ) : '—' ) . '</td>';
		}
		echo '</tr>';
	}
	echo '</tbody></table>';
	if ( $sum['faults'] ) {
		echo '<h2>' . esc_html__( 'What is most often at fault', 'tbe-child' ) . '</h2><ul>';
		foreach ( $sum['faults'] as $key => $list ) {
			foreach ( $list as $element => $count ) {
				echo '<li>' . esc_html( $key ) . ': <code>' . esc_html( $element ) . '</code> × ' . esc_html( number_format_i18n( $count ) ) . '</li>';
			}
		}
		echo '</ul>';
	}
	echo '</div>';
}

add_action(
	'admin_menu',
	static function () {
		add_theme_page( __( 'Web Vitals', 'tbe-child' ), __( 'Web Vitals', 'tbe-child' ), 'manage_options', 'tbe-vitals', 'tbe_vitals_screen' );
	}
);

add_action(
	'admin_post_tbe_vitals_save',
	static function () {
		global $wpdb;
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You cannot change this.', 'tbe-child' ), 403 );
		}
		check_admin_referer( 'tbe_vitals_save' );
		if ( 'clear' === sanitize_key( wp_unslash( $_POST['do'] ?? '' ) ) ) {
			if ( get_option( 'tbe_vitals_table' ) ) {
				$wpdb->query( $wpdb->prepare( 'DELETE FROM %i', tbe_vitals_table() ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Explicit administrator action.
			}
		} else {
			$on = ! empty( $_POST['on'] );
			update_option( 'tbe_vitals_on', $on );
			if ( $on ) {
				tbe_vitals_install();
			}
		}
		wp_safe_redirect( admin_url( 'themes.php?page=tbe-vitals' ) );
		exit;
	}
);

/** Delete figures past their 90 days. */
function tbe_vitals_expire(): void {
	global $wpdb;
	if ( get_option( 'tbe_vitals_table' ) ) {
		$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE recorded < %s', tbe_vitals_table(), gmdate( 'Y-m-d H:i:s', time() - TBE_VITALS_DAYS * DAY_IN_SECONDS ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Scheduled removal of expired figures.
	}
}
add_action( 'tbe_vitals_retention', 'tbe_vitals_expire' );

add_action(
	'admin_init',
	static function () {
		if ( get_option( 'tbe_vitals_table' ) && ! wp_next_scheduled( 'tbe_vitals_retention' ) ) {
			wp_schedule_event( time() + DAY_IN_SECONDS, 'daily', 'tbe_vitals_retention' );
		}
		if ( tbe_vitals_on() && function_exists( 'wp_add_privacy_policy_content' ) ) {
			wp_add_privacy_policy_content( __( 'Page speed', 'tbe-child' ), '<p>' . esc_html__( 'To keep the site fast, your browser may measure how quickly a page loads and responds, and send those figures to this site. They hold no cookie, network address or account, and are deleted after 90 days.', 'tbe-child' ) . '</p>' );
		}
	}
);
add_action(
	'switch_theme',
	static function () {
		wp_clear_scheduled_hook( 'tbe_vitals_retention' );
	}
);
