<?php
/**
 * The reader's notebook (0.12.0): bookmarks, notes, collections and places in the reading plans, for every visitor
 * and without an account.
 *
 * Everything is kept in the reader's own browser (local storage, key tbe-notebook) by assets/js/notebook.js. The
 * server never receives it: this file only prints the pages and the script's words. A collection is shared by a link
 * that carries the list itself after the "#", a part of an address that browsers do not send to a server.
 *
 * - A "Save" button on the pages of the reader and on articles; on a chapter it saves the verses in the address (#v16).
 * - /notebook/ : the notebook.
 * - /notebook/shared/#… : a list someone shared, marked as made by a reader. Its text is set as text, never as HTML,
 *   and only addresses on this site are shown (the script's cleanPath()).
 *
 * The private notes of signed-in editors (inc/live-notes.php) are another thing: those are kept on the server.
 * The setting "notebook" (General) switches all of it off.
 *
 * @package tbe-child
 */

defined( 'ABSPATH' ) || exit;

function tbe_notebook_on(): bool {
	return (bool) tbe_setting( 'notebook' );
}

function tbe_notebook_url( bool $shared = false ): string {
	return home_url( $shared ? '/notebook/shared/' : '/notebook/' );
}

/** What the Save button saves on this page: null where there is none, else the page's name ('' to take the heading). */
function tbe_notebook_here(): ?string {
	$request = tbe_request();
	if ( ! $request ) {
		return is_singular() && ! is_front_page() ? get_the_title() : null;
	}
	switch ( $request['view'] ) {
		case 'notebook':
		case 'notebook-shared':
		case 'search':
		case 'missing':
		case 'sitemap':
			return null;
		case 'chapter':
			return TBE_Bible::label( (string) $request['book']['slug'], (int) $request['chapter'] );
		case 'interlinear':
			/* translators: %s: chapter, such as John 1 */
			return sprintf( __( '%s, interlinear', 'tbe-child' ), TBE_Bible::label( (string) $request['book']['slug'], (int) $request['chapter'] ) );
		case 'further-chapter':
			return TBE_Further::label( (string) $request['book']['slug'], (int) $request['chapter'] );
		case 'lxx-chapter':
			/* translators: 1: book, 2: chapter number */
			return sprintf( __( '%1$s %2$d, Septuagint', 'tbe-child' ), (string) $request['book']['name'], (int) $request['chapter'] );
		default:
			return '';
	}
}

/** The words assets/js/notebook.js shows. */
function tbe_notebook_strings(): array {
	return array(
		'save'        => __( 'Save', 'tbe-child' ),
		/* translators: %s: verses, such as John 3:16 */
		'saveVerse'   => __( 'Save %s', 'tbe-child' ),
		'saved'       => __( 'Saved', 'tbe-child' ),
		'savedStatus' => __( 'Saved in your notebook, in this browser.', 'tbe-child' ),
		'open'        => __( 'Open the notebook', 'tbe-child' ),
		'note'        => __( 'Your note', 'tbe-child' ),
		'collections' => __( 'Collections', 'tbe-child' ),
		'newList'     => __( 'New collection', 'tbe-child' ),
		'add'         => __( 'Add', 'tbe-child' ),
		'done'        => __( 'Done', 'tbe-child' ),
		'edit'        => __( 'Edit', 'tbe-child' ),
		'remove'      => __( 'Remove', 'tbe-child' ),
		/* translators: %s: name of a saved page or a collection */
		'removed'     => __( '%s removed.', 'tbe-child' ),
		'undo'        => __( 'Undo', 'tbe-child' ),
		'empty'       => __( 'Nothing is saved yet. Open a chapter or a study and press Save.', 'tbe-child' ),
		'noMatch'     => __( 'Nothing saved matches.', 'tbe-child' ),
		'find'        => __( 'Find in the notebook', 'tbe-child' ),
		'show'        => __( 'Show', 'tbe-child' ),
		'all'         => __( 'Everything', 'tbe-child' ),
		'noList'      => __( 'In no collection', 'tbe-child' ),
		/* translators: %d: number of saved pages */
		'count'       => __( 'Saved pages: %d', 'tbe-child' ),
		'rename'      => __( 'Rename', 'tbe-child' ),
		'name'        => __( 'Name of the collection', 'tbe-child' ),
		'deleteList'  => __( 'Delete the collection', 'tbe-child' ),
		'share'       => __( 'Share', 'tbe-child' ),
		/* translators: %s: name of a collection */
		'shareTitle'  => __( 'Share “%s”', 'tbe-child' ),
		'shareAbout'  => __( 'The link holds the list itself. Anyone who has the link can read it, and a link cannot be called back.', 'tbe-child' ),
		'withNotes'   => __( 'Include my notes', 'tbe-child' ),
		'link'        => __( 'Link', 'tbe-child' ),
		'copy'        => __( 'Copy the link', 'tbe-child' ),
		'copied'      => __( 'Copied.', 'tbe-child' ),
		'copyFailed'  => __( 'Copying failed. Select the link and copy it.', 'tbe-child' ),
		'tooLong'     => __( 'This collection is too long for a link. Leave the notes out, or make two shorter collections.', 'tbe-child' ),
		'nothingHere' => __( 'Save a page in this collection first.', 'tbe-child' ),
		'close'       => __( 'Close', 'tbe-child' ),
		'cancel'      => __( 'Cancel', 'tbe-child' ),
		'plans'       => __( 'Reading plans', 'tbe-child' ),
		/* translators: 1: readings done, 2: number of readings */
		'progress'    => __( '%1$d of %2$d read', 'tbe-child' ),
		'finished'    => __( 'You have finished this plan.', 'tbe-child' ),
		'next'        => __( 'Next reading:', 'tbe-child' ),
		'startAgain'  => __( 'Start again', 'tbe-child' ),
		'keep'        => __( 'Keep it safe', 'tbe-child' ),
		'keepAbout'   => __( 'The notebook is only in this browser, on this device. Clearing the browser’s data deletes it, and some browsers do so by themselves after a while. Save a copy as a file now and then, and open the file here to bring the notebook back or to move it.', 'tbe-child' ),
		'saveCopy'    => __( 'Save a copy', 'tbe-child' ),
		'openCopy'    => __( 'Open a copy', 'tbe-child' ),
		/* translators: %d: number of saved pages */
		'opened'      => __( 'The copy is in the notebook. Pages added: %d', 'tbe-child' ),
		'badFile'     => __( 'That file is not a copy of a notebook.', 'tbe-child' ),
		'print'       => __( 'Print', 'tbe-child' ),
		'deleteAll'   => __( 'Delete everything', 'tbe-child' ),
		'deleteSure'  => __( 'Delete every saved page, note and collection, and your place in every plan? This cannot be undone.', 'tbe-child' ),
		'deleted'     => __( 'The notebook is empty.', 'tbe-child' ),
		'full'        => __( 'That was not kept. The notebook, a note in it or the browser’s storage is full, or the storage is switched off.', 'tbe-child' ),
		'sharedEmpty' => __( 'This link has no list in it, or part of it is missing. Ask for the link again.', 'tbe-child' ),
		'takeCopy'    => __( 'Keep this list in my notebook', 'tbe-child' ),
		'taken'       => __( 'The list is in your notebook.', 'tbe-child' ),
		/* translators: %d: number of pages */
		'sharedCount' => __( 'Pages in the list: %d', 'tbe-child' ),
		'sharedNote'  => __( 'Note from the person who made the list', 'tbe-child' ),
		'untitled'    => __( 'A shared list', 'tbe-child' ),
	);
}

/** /notebook/ */
function tbe_view_notebook(): string {
	$out = '<div class="tbe-reader tbe-hub tbe-notebook"><h1 class="tbe-title">' . esc_html__( 'My notebook', 'tbe-child' ) . '</h1>'
		. '<p class="tbe-title-sub">' . esc_html__( 'Pages you have saved, with your notes', 'tbe-child' ) . '</p>'
		. '<p>' . esc_html__( 'Save a chapter, a verse or a study with the Save button near its heading. Add a note, and put pages together in collections. There is no account: the notebook is kept in your own browser, and nothing in it is sent to this site.', 'tbe-child' ) . '</p>';
	if ( current_user_can( 'edit_posts' ) ) {
		$out .= '<p class="tbe-muted">' . wp_kses_post( sprintf( /* translators: %s: address of the list in the dashboard */ __( 'The private notes you write on verses while signed in are kept apart, <a href="%s">in the dashboard</a>.', 'tbe-child' ), esc_url( admin_url( 'edit.php?post_type=tbe_annotation' ) ) ) ) . '</p>';
	}
	return $out . '<noscript><p class="tbe-notice">' . esc_html__( 'The notebook needs JavaScript, because it is kept in the browser.', 'tbe-child' ) . '</p></noscript><div data-tbe-notebook></div></div>';
}

/** /notebook/shared/ */
function tbe_view_notebook_shared(): string {
	return '<div class="tbe-reader tbe-hub tbe-notebook"><nav class="tbe-breadcrumb" aria-label="' . esc_attr__( 'Breadcrumb', 'tbe-child' ) . '"><a href="' . esc_url( tbe_notebook_url() ) . '">' . esc_html__( 'My notebook', 'tbe-child' ) . '</a></nav>'
		. '<h1 class="tbe-title" data-tbe-shared-title>' . esc_html__( 'A shared list', 'tbe-child' ) . '</h1>'
		. '<p class="tbe-notice">' . esc_html__( 'A reader made this list and shared it by a link. Its title and its notes are the reader’s own words. This site did not write them, has not checked them and does not store them.', 'tbe-child' ) . '</p>'
		. '<noscript><p class="tbe-notice">' . esc_html__( 'A shared list needs JavaScript, because the list is in the link itself.', 'tbe-child' ) . '</p></noscript><div data-tbe-shared></div></div>';
}

add_action(
	'wp_enqueue_scripts',
	static function () {
		if ( ! tbe_notebook_on() ) {
			return;
		}
		$request = tbe_request();
		$view    = (string) ( $request['view'] ?? '' );
		$here    = tbe_notebook_here();
		if ( null === $here && ! in_array( $view, array( 'notebook', 'notebook-shared' ), true ) ) {
			return;
		}
		tbe_enqueue_theme_style( 'tbe-notebook', 'assets/css/notebook.css', array( 'tbe-components' ) );
		tbe_enqueue_theme_script(
			'tbe-notebook',
			'assets/js/notebook.js',
			array(),
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
		$plans = array();
		foreach ( 'notebook' === $view ? TBE_Plans::all() : array() as $id => $plan ) {
			$plans[ $id ] = array(
				'title' => (string) $plan['title'],
				'url'   => TBE_Plans::url( (string) $id ),
				'of'    => count( $plan['readings'] ),
			);
		}
		wp_localize_script(
			'tbe-notebook',
			'tbeNotebook',
			array(
				'page'    => null === $here ? '' : 'save',
				'label'   => (string) $here,
				'chapter' => 'chapter' === $view ? 1 : 0,
				'home'    => tbe_notebook_url(),
				'shared'  => tbe_notebook_url( true ),
				'plans'   => (object) $plans,
				't'       => tbe_notebook_strings(),
			)
		);
	},
	20
);

/** The footer's link to the notebook goes when the notebook is off. By now inc/site-links.php has made it a full address. */
add_filter(
	'render_block_core/html',
	static function ( string $html ): string {
		return tbe_notebook_on() ? $html : (string) preg_replace( '#\s*<li><a[^>]* href="[^"]*/notebook/".*?</li>#s', '', $html );
	}
);
