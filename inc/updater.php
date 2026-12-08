<?php
/**
 * The update runner (0.10.37): works through the steps in inc/update-steps.php after the theme is upgraded, in the
 * background, with a live progress page.
 *
 * Pending: the version stored in tbe_update_version is older than TBE_VERSION, or "Run again" asked for a run
 * (tbe_update_force). A run takes only the steps of the versions it passes (tbe_update_versions()).
 *
 * One run at a time: the lease in tbe_update_lock is taken with add_option() and, once five minutes stale, taken
 * over with the compare-and-set of tbe_swap_lock() (inc/dev-files.php). It is renewed while the run reports
 * progress and released when the request ends, even on a fatal error or a timeout (a shutdown function).
 *
 * Resumable: tbe_update_state holds the steps of this run, those finished and how many times each was started. A
 * restarted run skips finished steps; a step started twice without finishing (a timeout, or memory) is recorded as
 * an error and passed over, so every run ends. Each step's errors are caught and recorded, and the run carries on.
 * The state is removed when the run ends.
 *
 * Progress: tbe_update_progress holds the step index, total, name and label, the labels of this run's steps,
 * the progress inside the step (0 to 1, saved at most every two seconds), the start time and the report's row
 * count. The progress page (tbe_update_render_page()) polls it through admin-ajax.
 *
 * Report: tbe_update_report keeps the rows (step, item, result) of the last run for the Updates tab, with
 * "Run again". Undo journal: tbe_update_journal keeps the original value of each item a step changed, the
 * earliest copy only, so it grows with the items changed and never with the runs; "Undo" restores them.
 *
 * Endpoints: wp_ajax_tbe_update_run and wp_ajax_tbe_update_status, each for a user who can manage_options and
 * with the tbe_update nonce. Actions: admin_post_tbe_update_again and admin_post_tbe_update_undo.
 *
 * @package tbe-child
 */

defined( 'ABSPATH' ) || exit;

/** A lease older than this belongs to a request that died, and may be taken over. */
const TBE_UPDATE_STALE = 5 * MINUTE_IN_SECONDS;

/** The rows kept in the report; a run that writes more keeps the first ones and counts the rest. */
const TBE_UPDATE_MAX_ROWS = 2000;

/** What a step is given: rows for the report, progress inside its loops and the undo journal. */
final class TBE_Update_Context {

	private float $saved = 0.0;

	public function __construct( private string $step ) {}

	/** Add a report row. $kind: 'change' when the row records a change to stored data, 'error' for a problem. */
	public function row( string $item, string $result, string $kind = '' ): void {
		tbe_update_add_row( $this->step, $item, $result, $kind );
	}

	/** Progress inside the step: $done of $total items. Saved at most every two seconds, and renews the lease. */
	public function progress( int $done, int $total ): void {
		$now = microtime( true );
		if ( $now - $this->saved < 2.0 && $done < $total ) {
			return;
		}
		$this->saved = $now;
		$progress    = (array) get_option( 'tbe_update_progress', array() );
		if ( $progress ) {
			$progress['sub']     = $total > 0 ? max( 0.0, min( 1.0, (float) $done / $total ) ) : 1.0;
			$progress['updated'] = time();
			update_option( 'tbe_update_progress', $progress, false );
		}
		tbe_update_renew_lease();
	}

	/** Keep the original value of an item before the step changes it. Only the earliest copy is kept. */
	public function journal( string $key, $original ): void {
		$journal = (array) get_option( 'tbe_update_journal', array() );
		if ( ! array_key_exists( $this->step . '|' . $key, $journal ) ) {
			$journal[ $this->step . '|' . $key ] = $original;
			update_option( 'tbe_update_journal', $journal, false );
		}
	}

	/** Whether this step already changed the item in an earlier run (it is in the journal). */
	public function journalled( string $key ): bool {
		return array_key_exists( $this->step . '|' . $key, (array) get_option( 'tbe_update_journal', array() ) );
	}
}

/* Versions ------------------------------------------------------------------------------------------------ */

/**
 * The version the update steps have reached. Before the runner existed (0.10.37) nothing stored it; the version
 * the site ran before this upload is then read from tbe_rewrite_version, which init renews only at priority 99,
 * and a new install, with neither, needs no steps.
 */
function tbe_update_stored_version(): string {
	$stored = (string) get_option( 'tbe_update_version', '' );
	if ( '' === $stored ) {
		$stored = (string) get_option( 'tbe_rewrite_version', '' );
		$stored = '' === $stored ? TBE_VERSION : $stored;
		add_option( 'tbe_update_version', $stored, '', false );
	}
	return $stored;
}
add_action( 'init', 'tbe_update_stored_version', 5 );

/** The steps a run from $from to the theme's version takes, in the order of tbe_update_steps(). @return string[] */
function tbe_update_steps_since( string $from ): array {
	$wanted = array();
	foreach ( tbe_update_versions() as $version => $steps ) {
		if ( version_compare( $version, $from, '>' ) && version_compare( $version, TBE_VERSION, '<=' ) ) {
			$wanted = array_merge( $wanted, $steps );
		}
	}
	return array_values( array_intersect( array_keys( tbe_update_steps() ), $wanted ) );
}

/**
 * Whether a run is waiting: the stored version is older than the theme's, or "Run again" asked for one. An upgrade
 * with no steps to take just records the new version.
 */
function tbe_update_pending(): bool {
	if ( (array) get_option( 'tbe_update_force', array() ) || get_option( 'tbe_update_state' ) ) {
		return true;
	}
	$stored = tbe_update_stored_version();
	if ( ! version_compare( $stored, TBE_VERSION, '<' ) ) {
		return false;
	}
	if ( ! tbe_update_steps_since( $stored ) ) {
		update_option( 'tbe_update_version', TBE_VERSION, false );
		return false;
	}
	return true;
}

/** The steps the next (or current) run takes. @return string[] */
function tbe_update_planned_steps(): array {
	$state = (array) get_option( 'tbe_update_state', array() );
	if ( ! empty( $state['steps'] ) ) {
		return array_values( (array) $state['steps'] );
	}
	$force = (array) get_option( 'tbe_update_force', array() );
	return $force ? array_values( array_intersect( array_keys( tbe_update_steps() ), $force ) ) : tbe_update_steps_since( tbe_update_stored_version() );
}

/* The lease ----------------------------------------------------------------------------------------------- */

/** Take the run's lease, or take over a stale one. Returns the lease held, or ''. */
function tbe_update_take_lease(): string {
	$lease = time() . '.' . wp_rand( 100000, 999999 );
	if ( add_option( 'tbe_update_lock', $lease, '', false ) ) {
		return $lease;
	}
	$held = (string) get_option( 'tbe_update_lock' );
	if ( time() - (int) $held < TBE_UPDATE_STALE || ! tbe_swap_lock( 'tbe_update_lock', $held, $lease ) ) {
		return '';
	}
	return $lease;
}

/** Renew the lease this request holds, at most once a minute. */
function tbe_update_renew_lease(): void {
	$held = (string) ( $GLOBALS['tbe_update_lease'] ?? '' );
	if ( '' === $held || time() - (int) $held < MINUTE_IN_SECONDS ) {
		return;
	}
	$next = time() . substr( $held, (int) strpos( $held, '.' ) );
	if ( tbe_swap_lock( 'tbe_update_lock', $held, $next ) ) {
		$GLOBALS['tbe_update_lease'] = $next;
	}
}

/** Whether a run holds a lease that is not stale. */
function tbe_update_running(): bool {
	wp_cache_delete( 'tbe_update_lock', 'options' );
	$held = (string) get_option( 'tbe_update_lock', '' );
	return '' !== $held && time() - (int) $held < TBE_UPDATE_STALE;
}

/** Release this request's lease when it ends, whatever ended it (registered by tbe_update_run()). */
function tbe_update_release_on_shutdown(): void {
	$held = (string) ( $GLOBALS['tbe_update_lease'] ?? '' );
	if ( '' !== $held ) {
		tbe_release_lock( 'tbe_update_lock', $held );
		unset( $GLOBALS['tbe_update_lease'] );
	}
}

/* The report ---------------------------------------------------------------------------------------------- */

/** Add a row (step, item, result, kind) to the report of the run in progress. $kind: '', 'change' or 'error'. */
function tbe_update_add_row( string $step, string $item, string $result, string $kind = '' ): void {
	$report = (array) get_option( 'tbe_update_report', array() );
	if ( count( (array) ( $report['rows'] ?? array() ) ) < TBE_UPDATE_MAX_ROWS ) {
		$report['rows'][] = array( $step, $item, $result, $kind );
	} else {
		$report['dropped'] = (int) ( $report['dropped'] ?? 0 ) + 1;
	}
	$report['changes'] = (int) ( $report['changes'] ?? 0 ) + ( 'change' === $kind ? 1 : 0 );
	$report['errors']  = (int) ( $report['errors'] ?? 0 ) + ( 'error' === $kind ? 1 : 0 );
	update_option( 'tbe_update_report', $report, false );
}

/* The run ------------------------------------------------------------------------------------------------- */

/**
 * Run (or resume) the pending update to its end. Returns 'done', 'busy' (another request holds the lease) or
 * 'idle' (nothing pending).
 */
function tbe_update_run(): string {
	if ( ! tbe_update_pending() ) {
		return 'idle';
	}
	$lease = tbe_update_take_lease();
	if ( '' === $lease ) {
		return 'busy';
	}
	$GLOBALS['tbe_update_lease'] = $lease;
	register_shutdown_function( 'tbe_update_release_on_shutdown' );

	$all   = tbe_update_steps();
	$state = (array) get_option( 'tbe_update_state', array() );
	if ( empty( $state['steps'] ) ) {
		$state = array(
			'steps'   => tbe_update_planned_steps(),
			'done'    => array(),
			'tries'   => array(),
			'from'    => tbe_update_stored_version(),
			'started' => time(),
		);
		update_option( 'tbe_update_state', $state, false );
		update_option(
			'tbe_update_report',
			array(
				'from'    => $state['from'],
				'to'      => TBE_VERSION,
				'started' => $state['started'],
				'rows'    => array(),
				'changes' => 0,
				'errors'  => 0,
			),
			false
		);
	}
	$steps  = (array) $state['steps'];
	$labels = array_map( static fn( $s ) => (string) ( $all[ $s ]['label'] ?? $s ), $steps );

	foreach ( $steps as $index => $step ) {
		if ( in_array( $step, (array) $state['done'], true ) ) {
			continue;
		}
		$report = (array) get_option( 'tbe_update_report', array() );
		update_option(
			'tbe_update_progress',
			array(
				'index'   => $index,
				'total'   => count( $steps ),
				'step'    => $step,
				'label'   => $labels[ $index ],
				'labels'  => $labels,
				'sub'     => 0,
				'started' => (int) $state['started'],
				'rows'    => count( (array) ( $report['rows'] ?? array() ) ),
				'updated' => time(),
			),
			false
		);
		$tries = (int) ( $state['tries'][ $step ] ?? 0 );
		if ( $tries >= 2 || ! isset( $all[ $step ] ) ) {
			tbe_update_add_row( $step, $labels[ $index ], isset( $all[ $step ] ) ? __( 'Stopped twice before finishing (a timeout or memory limit); passed over.', 'tbe-child' ) : __( 'No such step; passed over.', 'tbe-child' ), 'error' );
		} else {
			$state['tries'][ $step ] = $tries + 1; // saved before the step, so a step that kills the request is counted
			update_option( 'tbe_update_state', $state, false );
			try {
				call_user_func( $all[ $step ]['run'], new TBE_Update_Context( $step ) );
			} catch ( Throwable $e ) {
				tbe_update_add_row( $step, $labels[ $index ], $e->getMessage(), 'error' );
			}
		}
		$state['done'][] = $step;
		update_option( 'tbe_update_state', $state, false );
		tbe_update_renew_lease();
	}

	$report             = (array) get_option( 'tbe_update_report', array() );
	$report['finished'] = time();
	update_option( 'tbe_update_report', $report, false );
	update_option( 'tbe_update_version', TBE_VERSION, false );
	delete_option( 'tbe_update_force' );
	delete_option( 'tbe_update_state' );
	delete_option( 'tbe_update_progress' );
	tbe_update_release_on_shutdown();
	return 'done';
}

/** The status the progress page polls. */
function tbe_update_status(): array {
	$report = (array) get_option( 'tbe_update_report', array() );
	$all    = tbe_update_steps();
	$steps  = tbe_update_planned_steps();
	return array(
		'pending'  => tbe_update_pending(),
		'running'  => tbe_update_running(),
		'progress' => (array) get_option( 'tbe_update_progress', array() ) ?: null,
		'labels'   => array_map( static fn( $s ) => (string) ( $all[ $s ]['label'] ?? $s ), $steps ),
		'report'   => array(
			'finished' => (int) ( $report['finished'] ?? 0 ),
			'changes'  => (int) ( $report['changes'] ?? 0 ),
			'errors'   => (int) ( $report['errors'] ?? 0 ),
			'summary'  => tbe_update_summary( $report ),
		),
		'now'      => time(),
	);
}

/** "3 changes recorded", and the errors if there were any. */
function tbe_update_summary( array $report ): string {
	$changes = (int) ( $report['changes'] ?? 0 );
	$errors  = (int) ( $report['errors'] ?? 0 );
	/* translators: %s: number of changes */
	$text = sprintf( _n( '%s change recorded', '%s changes recorded', $changes, 'tbe-child' ), number_format_i18n( $changes ) );
	if ( $errors ) {
		/* translators: %s: number of errors */
		$text .= ' · ' . sprintf( _n( '%s error: see the report', '%s errors: see the report', $errors, 'tbe-child' ), number_format_i18n( $errors ) );
	}
	return $text;
}

/* Endpoints ----------------------------------------------------------------------------------------------- */

/** Stop unless the request comes from an administrator with the tbe_update nonce. */
function tbe_update_check_request(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'message' => __( 'You are not allowed to run updates.', 'tbe-child' ) ), 403 );
	}
	if ( ! check_ajax_referer( 'tbe_update', 'nonce', false ) ) {
		wp_send_json_error( array( 'message' => __( 'The page has expired. Reload it and try again.', 'tbe-child' ) ), 403 );
	}
}

add_action(
	'wp_ajax_tbe_update_run',
	static function () {
		tbe_update_check_request();
		ignore_user_abort( true ); // the run finishes on the server even if the page is closed
		if ( function_exists( 'set_time_limit' ) ) {
			@set_time_limit( 0 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		}
		wp_raise_memory_limit( 'admin' );
		if ( function_exists( 'session_write_close' ) ) {
			session_write_close(); // let the status polls through while the run works
		}
		$result = tbe_update_run();
		wp_send_json_success( array( 'result' => $result ) + tbe_update_status() );
	}
);

add_action(
	'wp_ajax_tbe_update_status',
	static function () {
		tbe_update_check_request();
		wp_send_json_success( tbe_update_status() );
	}
);

/** "Run again": the repeatable steps of the last run, or of this version, run once more. */
add_action(
	'admin_post_tbe_update_again',
	static function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to run updates.', 'tbe-child' ), 403 );
		}
		check_admin_referer( 'tbe_update_again' );
		$repeatable = array_keys( array_filter( tbe_update_steps(), static fn( $s ) => ! empty( $s['repeatable'] ) ) );
		update_option( 'tbe_update_force', $repeatable, false );
		wp_safe_redirect( tbe_update_page_url() );
		exit;
	}
);

/** "Undo": put back the original value of every item in the journal, then empty it. */
add_action(
	'admin_post_tbe_update_undo',
	static function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to run updates.', 'tbe-child' ), 403 );
		}
		check_admin_referer( 'tbe_update_undo' );
		$restored = tbe_update_undo();
		wp_safe_redirect(
			add_query_arg(
				array(
					'page'       => 'tbe-settings',
					'tab'        => 'updates',
					'tbe_undone' => $restored,
				),
				admin_url( 'themes.php' )
			)
		);
		exit;
	}
);

/** Restore each journalled item; returns how many. Items are keyed "step|kind:id:field". */
function tbe_update_undo(): int {
	global $wpdb;
	$journal  = (array) get_option( 'tbe_update_journal', array() );
	$restored = 0;
	foreach ( $journal as $key => $original ) {
		$parts = explode( ':', (string) substr( (string) $key, (int) strpos( (string) $key, '|' ) + 1 ) );
		if ( 3 === count( $parts ) && 'post' === $parts[0] && 'post_content' === $parts[2] ) {
			$wpdb->update( $wpdb->posts, array( 'post_content' => (string) $original ), array( 'ID' => (int) $parts[1] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			clean_post_cache( (int) $parts[1] );
			++$restored;
		}
	}
	delete_option( 'tbe_update_journal' );
	return $restored;
}

/* The progress page --------------------------------------------------------------------------------------- */

function tbe_update_page_url(): string {
	return admin_url( 'admin.php?page=tbe-update' );
}

/** The progress page is a hidden admin page (no menu item) that draws its own full-screen document. */
add_action(
	'admin_menu',
	static function () {
		$hook = add_submenu_page( 'options.php', __( 'Updating', 'tbe-child' ), __( 'Updating', 'tbe-child' ), 'manage_options', 'tbe-update', '__return_null' );
		if ( $hook ) {
			add_action( 'load-' . $hook, 'tbe_update_render_page' );
		}
	}
);

/** The full-screen progress page, drawn before the admin's header and ended here. */
function tbe_update_render_page(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to run updates.', 'tbe-child' ), 403 );
	}
	$config = array(
		'ajax'      => admin_url( 'admin-ajax.php' ),
		'nonce'     => wp_create_nonce( 'tbe_update' ),
		'report'    => add_query_arg(
			array(
				'page' => 'tbe-settings',
				'tab'  => 'updates',
			),
			admin_url( 'themes.php' )
		),
		'dashboard' => admin_url(),
		'status'    => tbe_update_status(),
		'text'      => array(
			/* translators: 1: step number, 2: number of steps */
			'step'       => __( 'Step %1$s of %2$s', 'tbe-child' ),
			'starting'   => __( 'Starting…', 'tbe-child' ),
			'working'    => __( 'Working. You can leave this page; the update carries on.', 'tbe-child' ),
			'restarting' => __( 'The update stopped. Starting it again…', 'tbe-child' ),
			'stuck'      => __( 'The update stopped three times. Open the report to see where, or try again later.', 'tbe-child' ),
			'offline'    => __( 'You are offline. The update carries on on the server; this page will catch up when you are back.', 'tbe-child' ),
			'online'     => __( 'Back online.', 'tbe-child' ),
			'slow'       => __( 'The server is slow to answer. Still checking…', 'tbe-child' ),
			'denied'     => __( 'Your session has expired. Log in again and reload this page.', 'tbe-child' ),
			'done'       => __( 'Update complete', 'tbe-child' ),
			'idle'       => __( 'Nothing to update. The site is up to date.', 'tbe-child' ),
			/* translators: %s: time, such as 1 min 20 s */
			'elapsed'    => __( 'Elapsed %s', 'tbe-child' ),
			/* translators: %s: time, such as 1 min 20 s */
			'left'       => __( 'About %s left', 'tbe-child' ),
			'estimating' => __( 'Estimating time left…', 'tbe-child' ),
			/* translators: 1: minutes, 2: seconds */
			'minsec'     => __( '%1$s min %2$s s', 'tbe-child' ),
			/* translators: %s: seconds */
			'sec'        => __( '%s s', 'tbe-child' ),
			'stateDone'  => __( 'done', 'tbe-child' ),
			'stateNow'   => __( 'in progress', 'tbe-child' ),
			'stateWait'  => __( 'waiting', 'tbe-child' ),
		),
	);
	$css    = tbe_asset_url( 'assets/css/updater.css' );
	$js     = tbe_asset_url( 'assets/js/updater.js' );
	nocache_headers();
	header( 'Content-Type: text/html; charset=' . get_option( 'blog_charset' ) );
	?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php echo esc_attr( (string) get_option( 'blog_charset' ) ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title><?php echo esc_html( sprintf( /* translators: %s: site name */ __( 'Updating · %s', 'tbe-child' ), get_bloginfo( 'name' ) ) ); ?></title>
	<?php
	if ( '' !== $css ) :
		?>
		<link rel="stylesheet" href="<?php echo esc_url( $css ); /* phpcs:ignore WordPress.WP.EnqueuedResources -- a standalone page with no wp_head(). */ ?>"><?php endif; ?>
<style><?php echo tbe_scheme_css(); // phpcs:ignore WordPress.Security.EscapeOutput -- colours from the sanitised settings ?></style>
</head>
<body class="tbe-update">
<main class="tbe-update__card" aria-labelledby="tbe-update-title">
	<p class="tbe-update__product"><?php echo esc_html( get_bloginfo( 'name' ) ); ?> · <?php echo esc_html( sprintf( /* translators: %s: version */ __( 'Theme %s', 'tbe-child' ), TBE_VERSION ) ); ?></p>
	<h1 class="tbe-update__title" id="tbe-update-title" data-tbe-title><?php esc_html_e( 'Updating', 'tbe-child' ); ?></h1>
	<p class="tbe-update__percent" aria-hidden="true"><span data-tbe-percent>0</span><span class="tbe-update__unit">%</span></p>
	<p class="tbe-update__step" data-tbe-step><?php esc_html_e( 'Starting…', 'tbe-child' ); ?></p>
	<div class="tbe-update__bar" role="progressbar" aria-label="<?php esc_attr_e( 'Update progress', 'tbe-child' ); ?>" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" data-tbe-bar><span class="tbe-update__fill" data-tbe-fill></span></div>
	<ol class="tbe-update__grid" aria-label="<?php esc_attr_e( 'Steps in this update', 'tbe-child' ); ?>" data-tbe-grid></ol>
	<p class="tbe-update__times"><span data-tbe-elapsed></span><span data-tbe-left></span></p>
	<p class="tbe-update__message" role="status" aria-live="polite" data-tbe-message></p>
	<p class="tbe-update__actions" data-tbe-actions>
		<a class="tbe-update__button tbe-update__button--quiet" href="<?php echo esc_url( admin_url() ); ?>" data-tbe-background><?php esc_html_e( 'Finish in the background', 'tbe-child' ); ?></a>
	</p>
	<p class="tbe-update__actions" data-tbe-finished hidden>
		<a class="tbe-update__button" href="<?php echo esc_url( (string) $config['report'] ); ?>"><?php esc_html_e( 'View the report', 'tbe-child' ); ?></a>
		<a class="tbe-update__button tbe-update__button--quiet" href="<?php echo esc_url( admin_url() ); ?>"><?php esc_html_e( 'Back to the dashboard', 'tbe-child' ); ?></a>
	</p>
	<noscript><p class="tbe-update__message"><?php esc_html_e( 'This page needs JavaScript to run the update.', 'tbe-child' ); ?></p></noscript>
</main>
<script type="application/json" id="tbe-update-config"><?php echo wp_json_encode( $config, JSON_HEX_TAG | JSON_HEX_AMP ); ?></script>
	<?php
	if ( '' !== $js ) :
		?>
		<script src="<?php echo esc_url( $js ); /* phpcs:ignore WordPress.WP.EnqueuedResources -- a standalone page with no wp_footer(). */ ?>"></script><?php endif; ?>
</body>
</html>
	<?php
	exit;
}

/* Notices ------------------------------------------------------------------------------------------------- */

/** In the admin: an update waiting, one finishing in the background, or one that stopped part-way. */
add_action(
	'admin_notices',
	static function () {
		if ( ! current_user_can( 'manage_options' ) || ! tbe_update_pending() ) {
			return;
		}
		$link = '<a href="' . esc_url( tbe_update_page_url() ) . '">%s</a>';
		if ( tbe_update_running() ) {
			$text = __( 'Update is finishing in the background.', 'tbe-child' ) . ' ' . sprintf( $link, esc_html__( 'Watch its progress', 'tbe-child' ) );
		} elseif ( get_option( 'tbe_update_state' ) ) {
			$text = __( 'The theme update stopped part-way.', 'tbe-child' ) . ' ' . sprintf( $link, esc_html__( 'Resume it', 'tbe-child' ) );
		} else {
			$text = __( 'The theme has update steps to run.', 'tbe-child' ) . ' ' . sprintf( $link, esc_html__( 'Run them now', 'tbe-child' ) );
		}
		echo '<div class="notice notice-info"><p>' . wp_kses_post( $text ) . '</p></div>';
	}
);

/* The Updates tab ----------------------------------------------------------------------------------------- */

/** Appearance → TBE → Updates: the state, the last run's report, "Run again" and "Undo". */
function tbe_render_updates_tab(): void {
	// phpcs:disable WordPress.Security.NonceVerification
	if ( isset( $_GET['tbe_undone'] ) ) {
		$n = absint( $_GET['tbe_undone'] );
		/* translators: %d: number of items */
		echo '<div class="notice notice-success inline"><p>' . esc_html( sprintf( _n( '%d item restored to its original value.', '%d items restored to their original values.', $n, 'tbe-child' ), $n ) ) . '</p></div>';
	}
	// phpcs:enable
	$report  = (array) get_option( 'tbe_update_report', array() );
	$steps   = tbe_update_steps();
	$journal = (array) get_option( 'tbe_update_journal', array() );

	echo '<h2>' . esc_html__( 'Update steps', 'tbe-child' ) . '</h2><p>' . esc_html__( 'After the theme is upgraded, it runs the steps the new version needs: checking its data files, moving links whose numbers changed, clearing old caches. They run in the background, one at a time, and pick up where they stopped if the server cuts them short.', 'tbe-child' ) . '</p>';
	echo '<table class="tbe-status"><tbody>';
	echo '<tr><th>' . esc_html__( 'Theme version', 'tbe-child' ) . '</th><td>' . esc_html( TBE_VERSION ) . '</td></tr>';
	echo '<tr><th>' . esc_html__( 'Steps done up to', 'tbe-child' ) . '</th><td>' . esc_html( tbe_update_stored_version() ) . '</td></tr>';
	echo '<tr><th>' . esc_html__( 'State', 'tbe-child' ) . '</th><td>' . esc_html( tbe_update_running() ? __( 'running', 'tbe-child' ) : ( tbe_update_pending() ? __( 'waiting to run', 'tbe-child' ) : __( 'up to date', 'tbe-child' ) ) ) . '</td></tr>';
	echo '</tbody></table>';

	if ( tbe_update_pending() ) {
		echo '<p><a class="button button-primary" href="' . esc_url( tbe_update_page_url() ) . '">' . esc_html( tbe_update_running() || get_option( 'tbe_update_state' ) ? __( 'Watch the update', 'tbe-child' ) : __( 'Run the update', 'tbe-child' ) ) . '</a></p>';
	}

	if ( empty( $report['started'] ) ) {
		echo '<p>' . esc_html__( 'No update has run on this site yet.', 'tbe-child' ) . '</p>';
		return;
	}
	echo '<h2>' . esc_html__( 'Last run', 'tbe-child' ) . '</h2><p>' . esc_html(
		sprintf(
			/* translators: 1: version before, 2: version after, 3: date and time, 4: number of changes, 5: number of errors */
			__( 'From %1$s to %2$s, %3$s: %4$d changes, %5$d errors.', 'tbe-child' ),
			(string) ( $report['from'] ?? '' ),
			(string) ( $report['to'] ?? '' ),
			wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $report['started'] ),
			(int) ( $report['changes'] ?? 0 ),
			(int) ( $report['errors'] ?? 0 )
		)
	) . ( empty( $report['finished'] ) ? ' ' . esc_html__( 'It has not finished.', 'tbe-child' ) : '' ) . '</p>';
	echo '<table class="widefat striped tbe-table-admin"><thead><tr><th>' . esc_html__( 'Step', 'tbe-child' ) . '</th><th>' . esc_html__( 'Item', 'tbe-child' ) . '</th><th>' . esc_html__( 'Result', 'tbe-child' ) . '</th></tr></thead><tbody>';
	foreach ( (array) ( $report['rows'] ?? array() ) as $row ) {
		echo '<tr' . ( 'error' === ( $row[3] ?? '' ) ? ' class="tbe-update-error"' : '' ) . '><td>' . esc_html( (string) ( $steps[ $row[0] ]['label'] ?? $row[0] ) ) . '</td><td>' . esc_html( (string) $row[1] ) . '</td><td>' . esc_html( (string) $row[2] ) . '</td></tr>';
	}
	echo '</tbody></table>';
	if ( ! empty( $report['dropped'] ) ) {
		/* translators: %d: number of rows */
		echo '<p>' . esc_html( sprintf( __( '%d more rows were not kept.', 'tbe-child' ), (int) $report['dropped'] ) ) . '</p>';
	}

	echo '<p class="tbe-update-actions">';
	if ( ! tbe_update_pending() ) {
		echo '<a class="button" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=tbe_update_again' ), 'tbe_update_again' ) ) . '">' . esc_html__( 'Run again', 'tbe-child' ) . '</a> ';
	}
	if ( $journal ) {
		/* translators: %d: number of items */
		$confirm = sprintf( _n( 'Put %d item back to its value before the update? Edits made since then to it are lost.', 'Put %d items back to their values before the update? Edits made since then to them are lost.', count( $journal ), 'tbe-child' ), count( $journal ) );
		echo '<a class="button" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=tbe_update_undo' ), 'tbe_update_undo' ) ) . '" data-tbe-confirm="' . esc_attr( $confirm ) . '">' . esc_html(
			/* translators: %d: number of items */
			sprintf( _n( 'Undo the change (%d item)', 'Undo the changes (%d items)', count( $journal ), 'tbe-child' ), count( $journal ) )
		) . '</a>';
	}
	echo '</p><p class="description">' . esc_html__( '“Run again” repeats the steps that are safe to repeat. The undo journal keeps the value each item had before its first change, once per item.', 'tbe-child' ) . '</p>';
}
