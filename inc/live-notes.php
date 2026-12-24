<?php
/**
 * Live editing (0.10.61): what a signed-in editor can do on the site itself, without opening the dashboard.
 *
 * - On a Bible chapter: select verses and keep a private note on them, seen only by its writer, or start a
 *   commentary entry for them in the front-end drawer (inc/frontend-edit.php). A private note can be made public:
 *   it becomes a commentary draft for the same verses. Each commentary box carries a pencil that opens it in the drawer.
 * - On the home page: a short form for a new article (a post), saved as a draft or published, with its tags in
 *   lower case, six at most (tbe_tags_clean()).
 * - Keyboard shortcuts for both, listed by pressing "?".
 *
 * Highlights are private notes with a colour (tbe_ann_color: gold, rose, sage or sky) and no text; a note with text
 * may carry a colour too. Private notes are the tbe_annotation post type: never public, always status "private", read and written only
 * through the tbe/v1 routes below, which return the current user's own notes and nobody else's.
 *
 * @package TBE
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'init',
	static function () {
		register_post_type(
			'tbe_annotation',
			array(
				'labels'              => array(
					'name'          => __( 'Private notes', 'tbe-child' ),
					'singular_name' => __( 'Private note', 'tbe-child' ),
					'edit_item'     => __( 'Edit private note', 'tbe-child' ),
					'menu_name'     => __( 'Private notes', 'tbe-child' ),
				),
				'public'              => false,
				'publicly_queryable'  => false,
				'exclude_from_search' => true,
				'show_ui'             => true,
				'show_in_menu'        => 'edit.php?post_type=tbe_commentary',
				'show_in_rest'        => false,
				'show_in_nav_menus'   => false,
				'has_archive'         => false,
				'rewrite'             => false,
				'query_var'           => false,
				'supports'            => array( 'editor', 'author' ),
				'map_meta_cap'        => true,
			)
		);
	}
);

/** Whether the live tools run for this visitor at all, and which. */
function tbe_live_can(): bool {
	return is_user_logged_in() && ! is_admin() && current_user_can( 'edit_posts' );
}

/** The chapter on screen, when the request is a Bible chapter: book slug and number. */
function tbe_live_chapter(): ?array {
	$request = function_exists( 'tbe_request' ) ? tbe_request() : null;
	if ( ! $request || 'chapter' !== ( $request['view'] ?? '' ) ) {
		return null;
	}
	return array(
		'book'    => (string) $request['book']['slug'],
		'chapter' => (int) $request['chapter'],
	);
}

/**
 * Checks a book, chapter and verse range; the verses must exist in that chapter.
 *
 * @return array{book:string,chapter:int,vs:int,ve:int}|WP_Error
 */
function tbe_live_range( string $book, int $chapter, int $vs, int $ve ) {
	$verses = TBE_Bible::book( $book ) ? TBE_Bible::chapter( $book, $chapter ) : null;
	$last   = $verses ? (int) max( array_column( $verses, 'n' ) ) : 0;
	$ve     = max( $vs, $ve );
	if ( ! $last || $vs < 1 || $ve > $last ) {
		return new WP_Error( 'tbe_bad_range', __( 'Those verses are not in this chapter.', 'tbe-child' ), array( 'status' => 400 ) );
	}
	return array(
		'book'    => $book,
		'chapter' => $chapter,
		'vs'      => $vs,
		've'      => $ve,
	);
}

/** The highlight colours, as stored. */
function tbe_live_colors(): array {
	return array( 'gold', 'rose', 'sage', 'sky' );
}

/** A colour from a request: one of the four, or none. */
function tbe_live_color( $value ): string {
	$value = sanitize_key( (string) $value );
	return in_array( $value, tbe_live_colors(), true ) ? $value : '';
}

/** A private note as the browser receives it. */
function tbe_live_note_out( WP_Post $post ): array {
	$book    = (string) get_post_meta( $post->ID, 'tbe_ann_book', true );
	$chapter = (int) get_post_meta( $post->ID, 'tbe_ann_chapter', true );
	$vs      = (int) get_post_meta( $post->ID, 'tbe_ann_vs', true );
	$ve      = (int) get_post_meta( $post->ID, 'tbe_ann_ve', true );
	return array(
		'id'       => $post->ID,
		'vs'       => $vs,
		've'       => $ve,
		'label'    => TBE_Bible::label( $book, $chapter, $vs, $ve ),
		'text'     => $post->post_content,
		'modified' => get_post_modified_time( 'c', true, $post ),
		'promoted' => (int) get_post_meta( $post->ID, 'tbe_ann_promoted', true ),
		'color'    => tbe_live_color( get_post_meta( $post->ID, 'tbe_ann_color', true ) ),
	);
}

/** The note asked for, if it is the current user's own. */
function tbe_live_own_note( int $id ): ?WP_Post {
	$post = get_post( $id );
	if ( ! $post instanceof WP_Post || 'tbe_annotation' !== $post->post_type || get_current_user_id() !== (int) $post->post_author || ! current_user_can( 'edit_post', $id ) ) {
		return null;
	}
	return $post;
}

/** Plain text, one paragraph per blank-line break, as core paragraph blocks. */
function tbe_live_paragraphs( string $text ): string {
	$out = array();
	foreach ( preg_split( '/\R\s*\R/', trim( $text ) ) as $para ) {
		$para = trim( $para );
		if ( '' !== $para ) {
			$out[] = '<!-- wp:paragraph --><p>' . nl2br( esc_html( $para ), false ) . '</p><!-- /wp:paragraph -->';
		}
	}
	return implode( "\n", $out );
}

add_action(
	'rest_api_init',
	static function () {
		$can = static fn() => current_user_can( 'edit_posts' );
		$id  = array(
			'id' => array(
				'type'     => 'integer',
				'required' => true,
			),
		);
		register_rest_route(
			'tbe/v1',
			'/notes',
			array(
				array(
					'methods'             => 'GET',
					'permission_callback' => $can,
					'args'                => array(
						'book'    => array(
							'type'     => 'string',
							'required' => true,
						),
						'chapter' => array(
							'type'     => 'integer',
							'required' => true,
						),
					),
					'callback'            => static function ( WP_REST_Request $r ) {
						$posts = get_posts(
							array(
								'post_type'      => 'tbe_annotation',
								'post_status'    => 'private',
								'author'         => get_current_user_id(),
								'posts_per_page' => 200,
								'orderby'        => 'date',
								'order'          => 'ASC',
								'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery
									array(
										'key'   => 'tbe_ann_book',
										'value' => sanitize_key( (string) $r['book'] ),
									),
									array(
										'key'   => 'tbe_ann_chapter',
										'value' => (int) $r['chapter'],
									),
								),
							)
						);
						return array_map( 'tbe_live_note_out', $posts );
					},
				),
				array(
					'methods'             => 'POST',
					'permission_callback' => $can,
					'callback'            => static function ( WP_REST_Request $r ) {
						$range = tbe_live_range( sanitize_key( (string) $r['book'] ), (int) $r['chapter'], (int) $r['vs'], (int) $r['ve'] );
						$text  = sanitize_textarea_field( (string) $r['text'] );
						$color = tbe_live_color( $r['color'] );
						if ( is_wp_error( $range ) ) {
							return $range;
						}
						if ( '' === trim( $text ) && '' === $color ) {
							return new WP_Error( 'tbe_empty', __( 'The note is empty.', 'tbe-child' ), array( 'status' => 400 ) );
						}
						$id = wp_insert_post(
							array(
								'post_type'    => 'tbe_annotation',
								'post_status'  => 'private',
								'post_title'   => TBE_Bible::label( $range['book'], $range['chapter'], $range['vs'], $range['ve'] ),
								'post_content' => $text,
								'post_author'  => get_current_user_id(),
								'meta_input'   => array(
									'tbe_ann_book'    => $range['book'],
									'tbe_ann_chapter' => $range['chapter'],
									'tbe_ann_vs'      => $range['vs'],
									'tbe_ann_ve'      => $range['ve'],
									'tbe_ann_color'   => $color,
								),
							),
							true
						);
						return is_wp_error( $id ) ? $id : tbe_live_note_out( get_post( $id ) );
					},
				),
			)
		);
		register_rest_route(
			'tbe/v1',
			'/notes/(?P<id>\d+)',
			array(
				array(
					'methods'             => 'POST',
					'permission_callback' => $can,
					'args'                => $id,
					'callback'            => static function ( WP_REST_Request $r ) {
						$post  = tbe_live_own_note( (int) $r['id'] );
						$text  = sanitize_textarea_field( (string) $r['text'] );
						$color = $r->has_param( 'color' ) ? tbe_live_color( $r['color'] ) : (string) get_post_meta( (int) $r['id'], 'tbe_ann_color', true );
						if ( ! $post ) {
							return new WP_Error( 'tbe_not_yours', __( 'That note was not found.', 'tbe-child' ), array( 'status' => 404 ) );
						}
						if ( '' === trim( $text ) && '' === $color ) {
							return new WP_Error( 'tbe_empty', __( 'The note is empty.', 'tbe-child' ), array( 'status' => 400 ) );
						}
						if ( $r->has_param( 'vs' ) ) {
							$range = tbe_live_range( (string) get_post_meta( $post->ID, 'tbe_ann_book', true ), (int) get_post_meta( $post->ID, 'tbe_ann_chapter', true ), (int) $r['vs'], (int) $r['ve'] );
							if ( is_wp_error( $range ) ) {
								return $range;
							}
							update_post_meta( $post->ID, 'tbe_ann_vs', $range['vs'] );
							update_post_meta( $post->ID, 'tbe_ann_ve', $range['ve'] );
						}
						update_post_meta( $post->ID, 'tbe_ann_color', $color );
						wp_update_post(
							array(
								'ID'           => $post->ID,
								'post_content' => $text,
								'post_title'   => tbe_live_note_out( $post )['label'],
							)
						);
						return tbe_live_note_out( get_post( $post->ID ) );
					},
				),
				array(
					'methods'             => 'DELETE',
					'permission_callback' => $can,
					'args'                => $id,
					'callback'            => static function ( WP_REST_Request $r ) {
						$post = tbe_live_own_note( (int) $r['id'] );
						if ( ! $post ) {
							return new WP_Error( 'tbe_not_yours', __( 'That note was not found.', 'tbe-child' ), array( 'status' => 404 ) );
						}
						wp_trash_post( $post->ID );
						return array( 'deleted' => $post->ID );
					},
				),
			)
		);
		register_rest_route(
			'tbe/v1',
			'/notes/(?P<id>\d+)/promote',
			array(
				'methods'             => 'POST',
				'permission_callback' => static fn() => current_user_can( get_post_type_object( 'tbe_commentary' )->cap->create_posts ),
				'args'                => $id,
				'callback'            => static function ( WP_REST_Request $r ) {
					$post = tbe_live_own_note( (int) $r['id'] );
					if ( ! $post ) {
						return new WP_Error( 'tbe_not_yours', __( 'That note was not found.', 'tbe-child' ), array( 'status' => 404 ) );
					}
					$note = tbe_live_note_out( $post );
					if ( '' === trim( $post->post_content ) ) {
						return new WP_Error( 'tbe_empty', __( 'A highlight has no text to publish.', 'tbe-child' ), array( 'status' => 400 ) );
					}
					$draft = wp_insert_post(
						array(
							'post_type'    => 'tbe_commentary',
							'post_status'  => 'draft',
							/* translators: %s: a passage, e.g. John 1:1–3 */
							'post_title'   => sprintf( __( 'Note on %s', 'tbe-child' ), $note['label'] ),
							'post_content' => tbe_live_paragraphs( $post->post_content ),
						),
						true
					);
					if ( is_wp_error( $draft ) ) {
						return $draft;
					}
					tbe_store_passage( (int) $draft, $note['label'] );
					update_post_meta( $post->ID, 'tbe_ann_promoted', (int) $draft );
					return array( 'commentary' => (int) $draft );
				},
			)
		);
		register_rest_route(
			'tbe/v1',
			'/article',
			array(
				'methods'             => 'POST',
				'permission_callback' => $can,
				'callback'            => static function ( WP_REST_Request $r ) {
					$title   = sanitize_text_field( (string) $r['title'] );
					$text    = sanitize_textarea_field( (string) $r['text'] );
					$publish = 'publish' === $r['status'] && current_user_can( 'publish_posts' );
					if ( '' === trim( $title ) || '' === trim( $text ) ) {
						return new WP_Error( 'tbe_empty', __( 'An article needs a title and some text.', 'tbe-child' ), array( 'status' => 400 ) );
					}
					$tags = tbe_tags_clean( array_map( 'sanitize_text_field', (array) $r['tags'] ) );
					$id   = wp_insert_post(
						array(
							'post_type'    => 'post',
							'post_status'  => $publish ? 'publish' : 'draft',
							'post_title'   => $title,
							'post_content' => tbe_live_paragraphs( $text ),
							'tags_input'   => $tags,
						),
						true
					);
					if ( is_wp_error( $id ) ) {
						return $id;
					}
					return array(
						'id'     => (int) $id,
						'status' => get_post_status( $id ),
						'tags'   => $tags,
						'link'   => get_permalink( $id ),
						'edit'   => get_edit_post_link( $id, 'raw' ),
					);
				},
			)
		);
	}
);

add_action(
	'wp_enqueue_scripts',
	static function () {
		if ( ! tbe_live_can() ) {
			return;
		}
		$chapter = tbe_setting( 'live_notes' ) ? tbe_live_chapter() : null;
		$article = tbe_setting( 'article_box' ) && is_front_page() && ! ( function_exists( 'tbe_request' ) && tbe_request() ); // The theme's own routes answer through the front page.
		if ( ! $chapter && ! $article ) {
			return;
		}
		$type = get_post_type_object( 'tbe_commentary' );
		tbe_enqueue_theme_style( 'tbe-live', 'assets/css/live-notes.css', array( 'tbe-base' ) );
		tbe_enqueue_theme_script( 'tbe-live', 'assets/js/live-notes.js', array( 'wp-api-fetch' ), array( 'in_footer' => true ) );
		wp_add_inline_script(
			'tbe-live',
			'window.tbeLive = ' . wp_json_encode(
				array(
					'chapter'    => $chapter,
					'label'      => $chapter ? TBE_Bible::label( $chapter['book'], $chapter['chapter'] ) : '',
					'article'    => $article,
					'shortcuts'  => (bool) tbe_setting( 'live_shortcuts' ),
					'commentary' => $chapter && $type && current_user_can( $type->cap->create_posts ),
					'editOthers' => $type && current_user_can( $type->cap->edit_others_posts ),
					'publish'    => current_user_can( 'publish_posts' ),
					'i18n'       => array(
						'private'     => __( 'Private note', 'tbe-child' ),
						'highlight'   => __( 'Highlight', 'tbe-child' ),
						'colors'      => array(
							'gold' => __( 'Gold', 'tbe-child' ),
							'rose' => __( 'Rose', 'tbe-child' ),
							'sage' => __( 'Sage', 'tbe-child' ),
							'sky'  => __( 'Sky', 'tbe-child' ),
						),
						'noColor'     => __( 'No colour', 'tbe-child' ),
						'clear'       => __( 'Clear highlight', 'tbe-child' ),
						'kHigh'       => __( 'Highlight the selected verses', 'tbe-child' ),
						'onlyYou'     => __( 'Only you can see this note.', 'tbe-child' ),
						'commentary'  => __( 'Commentary', 'tbe-child' ),
						'noteOn'      => __( 'Note on', 'tbe-child' ),
						'verses'      => __( 'Verses', 'tbe-child' ),
						'to'          => __( 'to', 'tbe-child' ),
						'save'        => __( 'Save', 'tbe-child' ),
						'saving'      => __( 'Saving…', 'tbe-child' ),
						'saved'       => __( 'Saved.', 'tbe-child' ),
						'cancel'      => __( 'Cancel', 'tbe-child' ),
						'edit'        => __( 'Edit', 'tbe-child' ),
						'editNote'    => __( 'Edit this commentary note', 'tbe-child' ),
						'delete'      => __( 'Delete', 'tbe-child' ),
						'confirmDel'  => __( 'Delete this private note?', 'tbe-child' ),
						'promote'     => __( 'Make public', 'tbe-child' ),
						'promoted'    => __( 'A commentary draft was made from this note.', 'tbe-child' ),
						'failed'      => __( 'Could not save. Try again.', 'tbe-child' ),
						'empty'       => __( 'Write something first.', 'tbe-child' ),
						'select'      => __( 'Select one or more verses first.', 'tbe-child' ),
						'placeholder' => __( 'Your note on these verses', 'tbe-child' ),
						'newArticle'  => __( 'New article', 'tbe-child' ),
						'title'       => __( 'Title', 'tbe-child' ),
						'text'        => __( 'Text', 'tbe-child' ),
						'textHint'    => __( 'Leave a blank line between paragraphs.', 'tbe-child' ),
						'tags'        => __( 'Tags', 'tbe-child' ),
						'tagsHint'    => __( 'Separate with commas. Lower case, six at most.', 'tbe-child' ),
						'draft'       => __( 'Save draft', 'tbe-child' ),
						'publishBtn'  => __( 'Publish', 'tbe-child' ),
						'isDraft'     => __( 'Saved as a draft.', 'tbe-child' ),
						'isLive'      => __( 'Published.', 'tbe-child' ),
						'view'        => __( 'View', 'tbe-child' ),
						'fullEditor'  => __( 'Open in the full editor', 'tbe-child' ),
						'needTitle'   => __( 'An article needs a title and some text.', 'tbe-child' ),
						'keys'        => __( 'Keyboard shortcuts', 'tbe-child' ),
						'close'       => __( 'Close', 'tbe-child' ),
						'kNote'       => __( 'Private note on the selected verses', 'tbe-child' ),
						'kComm'       => __( 'Commentary on the selected verses', 'tbe-child' ),
						'kEdit'       => __( 'Edit the open note', 'tbe-child' ),
						'kNext'       => __( 'Next note', 'tbe-child' ),
						'kPrev'       => __( 'Previous note', 'tbe-child' ),
						'kArticle'    => __( 'New article', 'tbe-child' ),
						'kHelp'       => __( 'Show this list', 'tbe-child' ),
						'kEsc'        => __( 'Close a form', 'tbe-child' ),
					),
				)
			) . ';',
			'before'
		);
	}
);
