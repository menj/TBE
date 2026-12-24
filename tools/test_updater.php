<?php
/**
 * Self-test for the update runner (inc/updater.php) and its steps (inc/update-steps.php). Run:
 * php tools/test_updater.php
 *
 * WordPress is stubbed: options, the lock helpers and $wpdb live in memory. With stand-in steps, the test checks
 * the version that starts the run (seeded from tbe_rewrite_version), the steps an upgrade takes, a full run
 * (report, version, state and lease cleared), one run at a time and the takeover of a stale lease, resuming a run
 * that stopped (finished steps skipped), a step cut short twice recorded as an error and passed over, an exception
 * caught and the run carried on, the progress record (this run's labels only, sub-progress at most every two
 * seconds), the undo journal (earliest copy only) and undo, "Run again", and that the endpoints refuse a user who
 * is not an administrator or has no nonce. A second process loads the real steps and checks the Ezra Sutu'el link
 * renumbering, the data check and the version map. Exit code 0 on success.
 *
 * @package tbe-child
 */

// Run from the command line only: on a web server this file does nothing.
if ( 'cli' !== PHP_SAPI ) {
	exit;
}

define( 'ABSPATH', __DIR__ . '/' );
define( 'TBE_DIR', dirname( __DIR__ ) );
define( 'MINUTE_IN_SECONDS', 60 );
define( 'TBE_VERSION', '0.10.37' );

$GLOBALS['opts'] = array();
function get_option( $k, $d = false ) {
	return array_key_exists( $k, $GLOBALS['opts'] ) ? $GLOBALS['opts'][ $k ] : $d; }
function update_option( $k, $v ) {
	$GLOBALS['opts'][ $k ] = $v;
	return true; }
function add_option( $k, $v ) {
	if ( array_key_exists( $k, $GLOBALS['opts'] ) ) {
		return false;
	} $GLOBALS['opts'][ $k ] = $v;
	return true; }
function delete_option( $k ) {
	unset( $GLOBALS['opts'][ $k ] );
	return true; }
function tbe_swap_lock( $k, $held, $next ) {
	if ( ( $GLOBALS['opts'][ $k ] ?? null ) !== $held ) {
		return false;
	} $GLOBALS['opts'][ $k ] = $next;
	return true; }
function tbe_release_lock( $k, $held ) {
	if ( ( $GLOBALS['opts'][ $k ] ?? null ) !== $held ) {
		return false;
	} unset( $GLOBALS['opts'][ $k ] );
	return true; }
function wp_cache_delete() {
	return true; }
function wp_rand( $a, $b ) {
	return random_int( $a, $b ); }
function __( $s ) {
	return $s; }
function _n( $one, $many, $n ) {
	return 1 === (int) $n ? $one : $many; }
function esc_html__( $s ) {
	return htmlspecialchars( (string) $s, ENT_QUOTES ); }
function esc_html( $s ) {
	return htmlspecialchars( (string) $s, ENT_QUOTES ); }
function esc_attr( $s ) {
	return htmlspecialchars( (string) $s, ENT_QUOTES ); }
function esc_url( $s ) {
	return (string) $s; }
function number_format_i18n( $n ) {
	return (string) $n; }
function add_action() {}
function admin_url( $p = '' ) {
	return 'https://example.org/wp-admin/' . $p; }
function clean_post_cache() {}
function get_the_title( $id ) {
	return 'Post ' . $id; }
function delete_transient( $k ) {
	return true; }
$GLOBALS['can']      = true;
$GLOBALS['nonce_ok'] = true;
function current_user_can() {
	return $GLOBALS['can']; }
function check_ajax_referer() {
	return $GLOBALS['nonce_ok']; }
final class Json_Sent extends Exception {} // phpcs:ignore
function wp_send_json_error( $data, $code ) {
	throw new Json_Sent( (string) $code ); }

$fail = 0;
function check( $ok, $label ) {
	global $fail;
	echo ( $ok ? 'ok   ' : 'FAIL ' ) . $label . "\n";
	$fail += $ok ? 0 : 1;
}

if ( 'steps' === ( $argv[1] ?? '' ) ) {
	// The real steps, in their own process (they define tbe_update_steps()).
	final class Fake_Wpdb { // phpcs:ignore
		public $posts   = 'wp_posts';
		public $options = 'wp_options';
		public $rows    = array( 7 => 'See <a href="/bible/4-ezra/5/#v40">5:40</a>, <a href="/bible/4-ezra/5/#v12">5:12</a> and <a href="/bible/4-ezra/5/#v80">5:80</a>.' );
		public function prepare( $q, ...$a ) {
			return array( $q, $a ); }
		public function esc_like( $s ) {
			return $s; }
		public function get_col( $q ) {
			return str_contains( $q[0], 'option_name' ) ? array( '_transient_tbe_s_abc', '_transient_tbe_sp_counts_0.10.36', '_transient_tbe_sp_counts_' . TBE_VERSION ) : array_keys( $this->rows ); }
		public function get_var( $q ) {
			return $this->rows[ $q[1][0] ]; }
		public function update( $t, $data, $where ) {
			$this->rows[ $where['ID'] ] = $data['post_content'];
			return 1; }
	}
	$GLOBALS['wpdb'] = new Fake_Wpdb();
	require __DIR__ . '/../inc/update-steps.php';
	require __DIR__ . '/../inc/updater.php';
	check( 'a /bible/4-ezra/5/#v110 b /bible/4-ezra/5#v140 c /bible/4-ezra/5/#v35 d /bible/4-ezra/6/#v40 e /bible/4-ezra/5/#v71' === tbe_update_renumber_ezra( 'a /bible/4-ezra/5/#v40 b /bible/4-ezra/5#v70 c /bible/4-ezra/5/#v35 d /bible/4-ezra/6/#v40 e /bible/4-ezra/5/#v71' ), 'Ezra Sutu\'el 5:36-70 move up by 70; 5:35, 5:71 and chapter 6 stay' );
	update_option( 'tbe_update_version', '0.10.35' );
	update_option(
		'tbe_update_report',
		array(
			'rows'    => array(),
			'changes' => 0,
			'errors'  => 0,
		)
	);
	tbe_update_step_renumber_ezra_links( new TBE_Update_Context( 'renumber_ezra_links' ) );
	check( str_contains( $GLOBALS['wpdb']->rows[7], '#v110' ) && str_contains( $GLOBALS['wpdb']->rows[7], '#v12"' ) && str_contains( $GLOBALS['wpdb']->rows[7], '#v80"' ), 'the step renumbers 5:40 in a post and leaves 5:12 and 5:80' );
	tbe_update_step_renumber_ezra_links( new TBE_Update_Context( 'renumber_ezra_links' ) );
	check( str_contains( $GLOBALS['wpdb']->rows[7], '#v110' ) && 1 === count( get_option( 'tbe_update_journal' ) ) && str_contains( (string) get_option( 'tbe_update_journal' )['renumber_ezra_links|post:7:post_content'], '#v40' ), 'run twice, a journalled post is not moved again; the journal holds its original once' );
	check( 1 === get_option( 'tbe_update_report' )['changes'], 'the change is counted in the report' );
	check( 1 === tbe_update_undo() && str_contains( $GLOBALS['wpdb']->rows[7], '#v40"' ) && false === get_option( 'tbe_update_journal' ), 'undo puts the original back and empties the journal' );
	tbe_update_step_check_data( new TBE_Update_Context( 'check_data' ) );
	$rows = get_option( 'tbe_update_report' )['rows'];
	check( 'data/' === end( $rows )[1] && str_contains( end( $rows )[2], 'all readable' ), 'the data check reads every file: ' . end( $rows )[2] );
	check( array( 'renumber_ezra_links', 'check_data', 'clear_old_caches' ) !== tbe_update_steps_since( '0.10.35' ) && array( 'check_data', 'renumber_ezra_links', 'clear_old_caches' ) === tbe_update_steps_since( '0.10.35' ) && array( 'check_data', 'clear_old_caches' ) === tbe_update_steps_since( '0.10.36' ), 'from 0.10.35 all three steps run, in order; from 0.10.36 only the 0.10.37 ones' );
	exit( $fail ? 1 : 0 );
}

// Stand-in steps, driven by globals. Declared in a block, so the process that loads the real steps never sees them.
$GLOBALS['ran']   = array();
$GLOBALS['throw'] = array();
if ( true ) {
	function tbe_update_steps(): array {
		$step = static function ( string $name ) {
			return static function ( TBE_Update_Context $ctx ) use ( $name ) {
				$GLOBALS['ran'][] = $name;
				if ( in_array( $name, $GLOBALS['throw'], true ) ) {
					throw new RuntimeException( 'broken ' . $name );
				}
				$GLOBALS['progress_at_start'][ $name ] = get_option( 'tbe_update_progress' );
				$ctx->row( $name . '-item', 'ok', 'b' === $name ? 'change' : '' );
			};
		};
		return array(
			'a' => array(
				'label'      => 'Step A',
				'run'        => $step( 'a' ),
				'repeatable' => true,
			),
			'b' => array(
				'label'      => 'Step B',
				'run'        => $step( 'b' ),
				'repeatable' => false,
			),
			'c' => array(
				'label'      => 'Step C',
				'run'        => $step( 'c' ),
				'repeatable' => true,
			),
		);
	}
	function tbe_update_versions(): array {
		return $GLOBALS['versions'] ?? array(
			'0.10.36' => array( 'b' ),
			'0.10.37' => array( 'a', 'c' ),
			'0.10.38' => array( 'a' ),
		);
	}
}
require __DIR__ . '/../inc/updater.php';

// The starting version.
update_option( 'tbe_rewrite_version', '0.10.36' );
check( '0.10.36' === tbe_update_stored_version() && '0.10.36' === get_option( 'tbe_update_version' ), 'with no update version stored, the version before this upload (tbe_rewrite_version) starts the run' );
$GLOBALS['opts'] = array();
check( TBE_VERSION === tbe_update_stored_version() && ! tbe_update_pending(), 'a new install has nothing pending' );
check( array( 'a', 'b', 'c' ) === tbe_update_steps_since( '0.10.35' ) && array( 'a', 'c' ) === tbe_update_steps_since( '0.10.36' ) && array() === tbe_update_steps_since( '0.10.37' ), 'an upgrade takes the steps of the versions it passes, in order, and none past the theme\'s own version' );

// A full run.
$GLOBALS['opts'] = array( 'tbe_update_version' => '0.10.35' );
check( tbe_update_pending() && 'done' === tbe_update_run(), 'an update is pending and runs' );
$report = get_option( 'tbe_update_report' );
check( array( 'a', 'b', 'c' ) === $GLOBALS['ran'] && 3 === count( $report['rows'] ) && 1 === $report['changes'] && 0 === $report['errors'] && $report['finished'] > 0, 'all three steps ran, with their rows, one change and no errors' );
check( TBE_VERSION === get_option( 'tbe_update_version' ) && false === get_option( 'tbe_update_state' ) && false === get_option( 'tbe_update_progress' ) && false === get_option( 'tbe_update_lock' ) && ! tbe_update_pending(), 'the version is stored; state, progress and lease are cleared' );
$p = $GLOBALS['progress_at_start']['b'];
check( 1 === $p['index'] && 3 === $p['total'] && 'b' === $p['step'] && 'Step B' === $p['label'] && array( 'Step A', 'Step B', 'Step C' ) === $p['labels'] && 0 === $p['sub'] && $p['started'] > 0 && 1 === $p['rows'], 'at the start of a step: index, total, name, label, this run\'s labels, sub 0, start time and row count' );
check( 'idle' === tbe_update_run(), 'with nothing pending, a run does nothing' );
$GLOBALS['opts'] = array( 'tbe_update_version' => '0.10.37.1' );
check( ! tbe_update_pending(), 'a version that is newer than the theme is not pending' );
$GLOBALS['versions'] = array( '0.10.36' => array( 'b' ) );
$GLOBALS['opts']     = array( 'tbe_update_version' => '0.10.36' );
check( ! tbe_update_pending() && TBE_VERSION === get_option( 'tbe_update_version' ), 'an upgrade with no steps of its own is not pending: the new version is just recorded' );
unset( $GLOBALS['versions'] );

// This run's labels only.
$GLOBALS['opts'] = array( 'tbe_update_version' => '0.10.36' );
$GLOBALS['ran']  = array();
tbe_update_run();
check( array( 'a', 'c' ) === $GLOBALS['ran'] && array( 'Step A', 'Step C' ) === $GLOBALS['progress_at_start']['c']['labels'] && 1 === $GLOBALS['progress_at_start']['c']['index'], 'an upgrade from 0.10.36 runs A and C only, and its progress lists only them' );

// One run at a time.
$GLOBALS['opts'] = array(
	'tbe_update_version' => '0.10.35',
	'tbe_update_lock'    => time() . '.123456',
);
check( 'busy' === tbe_update_run() && tbe_update_running(), 'a fresh lease held by another request: busy' );
$GLOBALS['opts']['tbe_update_lock'] = ( time() - 6 * MINUTE_IN_SECONDS ) . '.123456';
check( ! tbe_update_running() && 'done' === tbe_update_run(), 'a lease five minutes stale is taken over' );

// Resume.
$GLOBALS['ran']  = array();
$GLOBALS['opts'] = array(
	'tbe_update_version' => '0.10.35',
	'tbe_update_state'   => array(
		'steps'   => array( 'a', 'b', 'c' ),
		'done'    => array( 'a' ),
		'tries'   => array(
			'a' => 1,
			'b' => 1,
		),
		'from'    => '0.10.35',
		'started' => time() - 30,
	),
	'tbe_update_report'  => array(
		'rows'    => array( array( 'a', 'a-item', 'ok', '' ) ),
		'changes' => 0,
		'errors'  => 0,
		'started' => time() - 30,
	),
);
tbe_update_run();
check( array( 'b', 'c' ) === $GLOBALS['ran'] && 3 === count( get_option( 'tbe_update_report' )['rows'] ), 'a restarted run skips the finished step and keeps the report' );

// A step cut short twice.
$GLOBALS['ran']  = array();
$GLOBALS['opts'] = array(
	'tbe_update_version' => '0.10.35',
	'tbe_update_state'   => array(
		'steps'   => array( 'a', 'b', 'c' ),
		'done'    => array( 'a' ),
		'tries'   => array(
			'a' => 1,
			'b' => 2,
		),
		'from'    => '0.10.35',
		'started' => time(),
	),
	'tbe_update_report'  => array(
		'rows'    => array(),
		'changes' => 0,
		'errors'  => 0,
		'started' => time(),
	),
);
check( 'done' === tbe_update_run() && array( 'c' ) === $GLOBALS['ran'], 'a step started twice without finishing is not started a third time; the run goes on and ends' );
$report = get_option( 'tbe_update_report' );
check( 1 === $report['errors'] && 'b' === $report['rows'][0][0] && 'error' === $report['rows'][0][3] && str_contains( $report['rows'][0][2], 'Stopped twice' ), 'it is recorded as an error in the report' );

// The tries are saved before a step runs.
$GLOBALS['opts']  = array( 'tbe_update_version' => '0.10.35' );
$GLOBALS['ran']   = array();
$GLOBALS['throw'] = array( 'b' );
tbe_update_run();
$report = get_option( 'tbe_update_report' );
check( array( 'a', 'b', 'c' ) === $GLOBALS['ran'] && 1 === $report['errors'] && 'broken b' === $report['rows'][1][2] && TBE_VERSION === get_option( 'tbe_update_version' ), 'an exception in a step is caught and recorded, and the next step runs' );
$GLOBALS['throw'] = array();

// Progress inside a step, at most every two seconds.
update_option(
	'tbe_update_progress',
	array(
		'index' => 0,
		'total' => 3,
		'sub'   => 0,
	)
);
$ctx = new TBE_Update_Context( 'a' );
$ctx->progress( 1, 10 );
$first = get_option( 'tbe_update_progress' )['sub'];
$ctx->progress( 5, 10 );
$second = get_option( 'tbe_update_progress' )['sub'];
$ctx->progress( 10, 10 );
check( 0.1 === $first && 0.1 === $second && 1.0 === get_option( 'tbe_update_progress' )['sub'], 'sub-progress is saved at most every two seconds, and always at the end' );

// The journal keeps the earliest copy.
$GLOBALS['opts'] = array();
$ctx             = new TBE_Update_Context( 'b' );
$ctx->journal( 'post:1:post_content', 'first' );
$ctx->journal( 'post:1:post_content', 'second' );
check( array( 'b|post:1:post_content' => 'first' ) === get_option( 'tbe_update_journal' ) && $ctx->journalled( 'post:1:post_content' ), 'the undo journal keeps only the earliest copy of an item' );

// The endpoints.
$GLOBALS['can'] = false;
try {
	tbe_update_check_request();
	check( false, 'a user who cannot manage_options is refused' );
} catch ( Json_Sent $e ) {
	check( '403' === $e->getMessage(), 'a user who cannot manage_options is refused (403)' );
}
$GLOBALS['can']      = true;
$GLOBALS['nonce_ok'] = false;
try {
	tbe_update_check_request();
	check( false, 'a request without the nonce is refused' );
} catch ( Json_Sent $e ) {
	check( '403' === $e->getMessage(), 'a request without the nonce is refused (403)' );
}
$GLOBALS['nonce_ok'] = true;

// "Run again" asks for the repeatable steps.
$GLOBALS['opts'] = array(
	'tbe_update_version' => TBE_VERSION,
	'tbe_update_force'   => array( 'a', 'c' ),
);
$GLOBALS['ran']  = array();
check( tbe_update_pending() && array( 'a', 'c' ) === tbe_update_planned_steps(), '"Run again" makes the repeatable steps pending' );
tbe_update_run();
check( array( 'a', 'c' ) === $GLOBALS['ran'] && false === get_option( 'tbe_update_force' ), 'they run, and the request is cleared' );

$status = tbe_update_status();
check( false === $status['pending'] && '0 changes recorded' === $status['report']['summary'], 'the status says the run is over, with its summary' );

$code = 0;
passthru( escapeshellarg( PHP_BINARY ) . ' ' . escapeshellarg( __FILE__ ) . ' steps', $code );
$fail += $code ? 1 : 0;

$functions = (string) file_get_contents( TBE_DIR . '/functions.php' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
$js        = (string) file_get_contents( TBE_DIR . '/assets/js/updater.js' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
check( str_contains( $functions, "'update-steps', 'updater'" ), 'the theme loads the runner and its steps' );
check( str_contains( $js, 'POLL = 4000' ) && str_contains( $js, 'POLL_TIMEOUT = 20000' ) && str_contains( $js, 'MAX_RESTARTS = 3' ) && str_contains( $js, "post( 'tbe_update_run', 0 )" ), 'the page polls every 4 s, aborts a poll after 20 s, restarts at most 3 times, and starts the run with no timeout' );

echo $fail ? "\n$fail failed\n" : "\nall passed\n";
exit( $fail ? 1 : 0 );
