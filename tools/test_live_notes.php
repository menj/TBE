<?php
/**
 * Checks live editing (0.10.61): private notes, the article form and the shortcuts. Run: php tools/test_live_notes.php
 *
 * @package tbe-child
 */

// Run from the command line only: on a web server this file does nothing.
if ( 'cli' !== PHP_SAPI ) {
	exit;
}

$fail = 0;
function check( bool $ok, string $what ): void {
	global $fail;
	if ( ! $ok ) {
		++$fail;
	}
	echo ( $ok ? 'ok   ' : 'FAIL ' ) . $what . "\n";
}

$dir  = dirname( __DIR__ );
$php  = (string) file_get_contents( $dir . '/inc/live-notes.php' );
$js   = (string) file_get_contents( $dir . '/assets/js/live-notes.js' );
$css  = (string) file_get_contents( $dir . '/assets/css/live-notes.css' );
$fe   = (string) file_get_contents( $dir . '/inc/frontend-edit.php' );
$fejs = (string) file_get_contents( $dir . '/assets/js/frontend-edit.js' );
$set  = (string) file_get_contents( $dir . '/inc/settings.php' );
$fn   = (string) file_get_contents( $dir . '/functions.php' );

check( str_contains( $fn, "'frontend-edit', 'live-notes'," ), 'the module loads after the front-end editor' );

// Private notes are never public.
preg_match( "/register_post_type\(\s*'tbe_annotation',(.*?)\n\t\t\);/s", $php, $type );
$args = $type[1] ?? '';
foreach ( array( "'public'              => false", "'publicly_queryable'  => false", "'exclude_from_search' => true", "'show_in_rest'        => false", "'rewrite'             => false", "'query_var'           => false" ) as $want ) {
	check( str_contains( $args, $want ), 'private notes: ' . $want );
}
check( 2 === substr_count( $php, "'post_status'    => 'private'," ) + substr_count( $php, "'post_status'  => 'private'," ), 'notes are stored and listed with status private' );
check( str_contains( $php, "'author'         => get_current_user_id()" ), 'a list holds the current user\'s own notes only' );
check( str_contains( $php, 'get_current_user_id() !== (int) $post->post_author' ), 'a note is edited, deleted or made public only by its writer' );

// Every route checks the user.
preg_match_all( "/register_rest_route\(\s*'tbe\/v1',\s*'([^']+)'/", $php, $routes );
check( array( '/notes', '/notes/(?P<id>\d+)', '/notes/(?P<id>\d+)/promote', '/article' ) === $routes[1], 'four routes: ' . implode( ', ', $routes[1] ) );
check( ! str_contains( $php, '__return_true' ) && 6 === substr_count( $php, "'permission_callback'" ), 'every method has a permission check, none open' );
check( str_contains( $php, "static fn() => current_user_can( 'edit_posts' )" ), 'notes and articles need edit_posts' );
check( str_contains( $php, "'publish' === \$r['status'] && current_user_can( 'publish_posts' )" ), 'an article is published only by someone who may publish' );
check( str_contains( $php, "'post_status'  => 'draft'" ) && str_contains( $php, "'post_type'    => 'tbe_commentary'" ), 'a note made public becomes a commentary draft, never published directly' );
check( str_contains( $php, 'tbe_tags_clean(' ), 'article tags: lower case, without repeats, six at most' );
check( 3 === substr_count( $php, 'sanitize_textarea_field(' ) && str_contains( $php, 'esc_html( $para )' ), 'text is cleaned on the way in and escaped into blocks' );
check( str_contains( $php, 'function tbe_live_range(' ) && str_contains( $php, 'TBE_Bible::chapter(' ), 'a verse range must exist in its chapter' );

// Only signed-in editors load anything.
check( str_contains( $php, "is_user_logged_in() && ! is_admin() && current_user_can( 'edit_posts' )" ) && str_contains( $php, "if ( ! tbe_live_can() ) {\n\t\t\treturn;" ), 'scripts load for signed-in editors only' );
check( str_contains( $php, "is_front_page() && ! ( function_exists( 'tbe_request' ) && tbe_request() )" ), 'the article form is on the home page, not on the theme\'s own routes' );

// The browser side never writes HTML from data.
check( ! preg_match( '/innerHTML|outerHTML|insertAdjacentHTML|document\.write/', $js ), 'live-notes.js sets text with textContent, never as HTML' );
check( str_contains( $js, "'tbe-edit:open'" ) && str_contains( $fejs, "'tbe-edit:open'" ), 'the verse bar and the pencils open the front-end drawer' );
check( str_contains( $php, "array( 'gold', 'rose', 'sage', 'sky' )" ) && str_contains( $php, "'' === trim( \$text ) && '' === \$color" ), 'highlights: four colours, and a note needs text or a colour' );
check( str_contains( $php, 'A highlight has no text to publish.' ), 'a bare highlight cannot be made public' );
check( str_contains( $js, 'function paint()' ) && str_contains( $js, "'tbe-hl--' + note.color" ), 'highlighted verses are coloured in place' );
foreach ( array( "key === 'h'", "key === 'n'", "key === 'c'", "key === 'e'", "key === 'j'", "key === 'k'", "key === 'a'", "key === '?'" ) as $key ) {
	check( str_contains( $js, $key ), 'shortcut ' . $key );
}
check( str_contains( $js, 'e.metaKey || e.ctrlKey || e.altKey || typing( e )' ), 'shortcuts never fire while typing or with a modifier' );

// The drawer reads the passage of a saved note (it was lost before 0.10.61).
check( str_contains( $fe, "register_rest_field(\n\t\t\t'tbe_commentary',\n\t\t\t'tbe_passage_text'," ) && str_contains( $fejs, 'post.tbe_passage_text ||' ), 'the drawer opens a saved note with its passage' );

// Settings: a tab, on by default.
check( str_contains( $set, "'live'       => __( 'Live editing', 'tbe-child' )" ), 'a Live editing settings tab' );
foreach ( array( 'live_notes', 'article_box', 'live_shortcuts' ) as $key ) {
	check( str_contains( $set, "'$key'" ) && preg_match( "/'$key'\s*=> 1,/", $set ) && str_contains( $set, "\$new['$key']" ), "setting $key: on by default and saved" );
}

// Colours come from the scheme.
preg_match_all( '/#[0-9a-f]{3,6}\b/i', preg_replace( '/url\("data:[^"]+"\)/', '', $css ), $hex );
check( array( '#fff', '#fff' ) === $hex[0], 'the stylesheet uses the scheme\'s colours (white text on the accent only)' );
check( str_contains( $css, '@media print' ) && str_contains( $css, '.tbe-verse.tbe-hl { background: none; }' ), 'nothing of it prints, highlights included' );

exit( $fail ? 1 : 0 );
