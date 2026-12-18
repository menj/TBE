<?php
/**
 * Checks that the theme is light only (owner decision, 6 November 2026; 0.10.47): no stylesheet, PHP file, script,
 * template, JSON settings file or static error page carries a dark colour scheme. Run: php tools/test_light_only.php
 *
 * Every .css, .js, .php, .html and .json file of the theme is read, at any depth, with style.css and theme.json
 * among them (0.10.49). Left out: vendor/, node_modules/, .git/, the content in data/ (Bible text and notes, which
 * may say "dark" in their own words) and the tests in tools/, which name the patterns. A file that cannot be read
 * fails the test, so a missing file is never counted as checked.
 *
 * @package tbe-child
 */

// Run from the command line only: on a web server this file does nothing.
if ( 'cli' !== PHP_SAPI ) {
	exit;
}

$tbe_root  = dirname( __DIR__ );
$tbe_fails = 0;
$tbe_skip  = '#^(?:vendor|node_modules|\.git|data|tools)/#';
$tbe_files = array();
$tbe_walk  = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $tbe_root, FilesystemIterator::SKIP_DOTS ) );
foreach ( $tbe_walk as $tbe_info ) {
	$tbe_rel = str_replace( '\\', '/', substr( $tbe_info->getPathname(), strlen( $tbe_root ) + 1 ) );
	if ( ! preg_match( $tbe_skip, $tbe_rel ) && preg_match( '/\.(?:css|js|mjs|php|html|json)$/', $tbe_rel ) ) {
		$tbe_files[] = $tbe_rel;
	}
}
sort( $tbe_files );

$tbe_rules = array(
	'a prefers-color-scheme: dark query' => '/prefers-color-scheme\s*:\s*dark/i',
	// CSS (color-scheme: light dark) and JSON ("color-scheme": "dark") alike.
	'color-scheme naming dark'           => '/["\']?color-scheme["\']?\s*:\s*["\']?[^;}\n]*\bdark\b/i',
	// [data-theme="dark"], [data-theme=dark], data-theme='dark'.
	'a dark theme attribute'             => '/data-(?:theme|mode|color-scheme)\s*=\s*["\']?dark\b/i',
	// .dark, .is-dark, .dark-mode, .theme-dark as a class, in a selector or a class list.
	'a dark-mode class'                  => '/(?:(?<![\w$)\]])\.|class(?:Name|List)?[^\n]{0,40}?["\'\s])(?:is-dark|dark-mode|theme-dark|dark)(?![\w-])/i',
);

foreach ( array( 'style.css', 'theme.json', 'functions.php' ) as $tbe_must ) {
	if ( ! in_array( $tbe_must, $tbe_files, true ) ) {
		echo 'FAIL ' . $tbe_must . " is missing\n"; // phpcs:ignore WordPress.Security.EscapeOutput
		++$tbe_fails;
	}
}

$tbe_read = 0;
foreach ( $tbe_files as $tbe_rel ) {
	$tbe_text = @file_get_contents( $tbe_root . '/' . $tbe_rel ); // phpcs:ignore WordPress.WP.AlternativeFunctions, WordPress.PHP.NoSilencedErrors
	if ( false === $tbe_text ) {
		echo 'FAIL ' . $tbe_rel . " could not be read\n"; // phpcs:ignore WordPress.Security.EscapeOutput
		++$tbe_fails;
		continue;
	}
	++$tbe_read;
	foreach ( $tbe_rules as $tbe_what => $tbe_re ) {
		if ( preg_match( $tbe_re, $tbe_text, $tbe_m ) ) {
			echo 'FAIL ' . $tbe_rel . ' has ' . $tbe_what . ': ' . trim( $tbe_m[0] ) . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput
			++$tbe_fails;
		}
	}
}

// The patterns themselves: each catches the forms the review named, and none fires on the light rules in use.
$tbe_must_catch = array(
	'@media (prefers-color-scheme: dark) { body { color: #fff } }',
	':root { color-scheme: light dark; }',
	'{ "styles": { "css": "", "color-scheme": "dark" } }',
	'[data-theme=dark] body { background: #000 }',
	'[data-theme="dark"] body { background: #000 }',
	'.dark body { background: #000 }',
	'.is-dark .tbe-reader { color: #fff }',
	'document.body.classList.add( "dark" );',
);
$tbe_must_pass  = array(
	':root { color-scheme: light; }',
	'.tbe-btn--solid { color: var(--tbe-paper); }',
	'.tbe-darker { color: #333 }',
	'const text = "a dark saying";',
);
foreach ( $tbe_must_catch as $tbe_sample ) {
	$tbe_hit = false;
	foreach ( $tbe_rules as $tbe_re ) {
		$tbe_hit = $tbe_hit || (bool) preg_match( $tbe_re, $tbe_sample );
	}
	if ( ! $tbe_hit ) {
		echo 'FAIL the rules miss: ' . $tbe_sample . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput
		++$tbe_fails;
	}
}
foreach ( $tbe_must_pass as $tbe_sample ) {
	foreach ( $tbe_rules as $tbe_what => $tbe_re ) {
		if ( preg_match( $tbe_re, $tbe_sample ) ) {
			echo 'FAIL ' . $tbe_what . ' fires on a light rule: ' . $tbe_sample . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput
			++$tbe_fails;
		}
	}
}

echo 'ok   ' . $tbe_read . ' of ' . count( $tbe_files ) . " files read and checked for dark rules\n"; // phpcs:ignore WordPress.Security.EscapeOutput

if ( $tbe_fails ) {
	echo $tbe_fails . " failed\n"; // phpcs:ignore WordPress.Security.EscapeOutput
	exit( 1 );
}
echo "all passed\n";
