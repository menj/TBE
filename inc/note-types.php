<?php
/**
 * What kind of note a commentary entry is, and how strong its evidence is (0.10.65).
 *
 * The kinds are nine fixed terms of the taxonomy tbe_type; an entry can have several, and each has an archive at
 * /commentary-type/{kind}/. The assessment is two choices, kept apart as in the studies (tbe_hub_labels()):
 * tbe_confidence, how well the texts bear the note out, and tbe_reception, how widely its reading is held. Neither
 * is set for you: an entry without them shows none.
 *
 * @package tbe-child
 */

defined( 'ABSPATH' ) || exit;

/** The nine kinds: slug => [name, what it does]. */
function tbe_note_types(): array {
	return array(
		'linguistic'     => array( __( 'Linguistic', 'tbe-child' ), __( 'Studies the Hebrew, Aramaic or Greek words.', 'tbe-child' ) ),
		'textual'        => array( __( 'Textual', 'tbe-child' ), __( 'Compares manuscripts, versions and editions.', 'tbe-child' ) ),
		'historical'     => array( __( 'Historical', 'tbe-child' ), __( 'Asks when, where and by whom.', 'tbe-child' ) ),
		'comparative'    => array( __( 'Comparative', 'tbe-child' ), __( 'Sets passages or books side by side.', 'tbe-child' ) ),
		'theological'    => array( __( 'Theological', 'tbe-child' ), __( 'Follows what the passage says about God, Christ or salvation.', 'tbe-child' ) ),
		'patristic'      => array( __( 'Patristic', 'tbe-child' ), __( 'Reports how early Christian writers read it.', 'tbe-child' ) ),
		'interreligious' => array( __( 'Interreligious', 'tbe-child' ), __( 'Compares the reading of one religion with that of another.', 'tbe-child' ) ),
		'ethical'        => array( __( 'Ethical', 'tbe-child' ), __( 'Asks what it demands of people.', 'tbe-child' ) ),
		'exegetical'     => array( __( 'Exegetical', 'tbe-child' ), __( 'Explains the passage in its own context.', 'tbe-child' ) ),
	);
}

add_action(
	'init',
	static function () {
		register_taxonomy(
			'tbe_type',
			'tbe_commentary',
			array(
				'labels'            => array(
					'name'          => __( 'Types of commentary', 'tbe-child' ),
					'singular_name' => __( 'Type of commentary', 'tbe-child' ),
				),
				'public'            => true,
				'hierarchical'      => true, // Shown as check boxes in the editor.
				'show_in_rest'      => true,
				'show_admin_column' => true,
				'rewrite'           => array(
					'slug'       => 'commentary-type',
					'with_front' => false,
				),
				// The nine are fixed: editors choose among them, and nobody adds or removes one by hand.
				'capabilities'      => array(
					'manage_terms' => 'do_not_allow',
					'edit_terms'   => 'do_not_allow',
					'delete_terms' => 'do_not_allow',
					'assign_terms' => 'edit_posts',
				),
			)
		);
		foreach ( array_keys( tbe_hub_labels() ) as $key ) {
			register_post_meta(
				'tbe_commentary',
				'tbe_' . $key,
				array(
					'type'              => 'string',
					'single'            => true,
					'show_in_rest'      => true,
					'sanitize_callback' => static fn( $value ) => tbe_note_label_key( $key, $value ),
					'auth_callback'     => static fn() => current_user_can( 'edit_posts' ),
				)
			);
		}
	}
);

add_action(
	'init',
	static function () {
		if ( ! get_option( 'tbe_types_seeded' ) ) {
			tbe_seed_note_types();
		}
	},
	20
);

/** Create the terms that are not there yet. Marked done only when all nine exist, so a failed insert is tried again. */
function tbe_seed_note_types(): void {
	$done = true;
	foreach ( tbe_note_types() as $slug => [ $name, $help ] ) {
		if ( term_exists( $slug, 'tbe_type' ) ) {
			continue;
		}
		$term = wp_insert_term(
			$name,
			'tbe_type',
			array(
				'slug'        => $slug,
				'description' => $help,
			)
		);
		$done = $done && ! is_wp_error( $term );
	}
	if ( $done ) {
		update_option( 'tbe_types_seeded', 1, true ); // Autoloaded: read on every request.
	}
}

/** A label's key when the theme knows it, else ''. $kind is "confidence" or "reception". */
function tbe_note_label_key( string $kind, $value ): string {
	return is_string( $value ) && isset( tbe_hub_labels()[ $kind ][ $value ] ) ? $value : '';
}

/** The labels set on an entry, by kind. @return array<string,string> */
function tbe_note_assessment( int $post_id ): array {
	$out = array();
	foreach ( tbe_hub_labels() as $kind => $labels ) {
		$key = tbe_note_label_key( $kind, get_post_meta( $post_id, 'tbe_' . $kind, true ) );
		if ( '' !== $key ) {
			$out[ $kind ] = $labels[ $key ];
		}
	}
	return $out;
}

/** The types of an entry. @return WP_Term[] */
function tbe_note_type_terms( int $post_id ): array {
	$terms = get_the_terms( $post_id, 'tbe_type' );
	return is_array( $terms ) ? $terms : array();
}

/* The editor's box. -------------------------------------------------------- */

add_action(
	'add_meta_boxes',
	static function () {
		add_meta_box( 'tbe_assessment', __( 'Evidence and reception', 'tbe-child' ), 'tbe_assessment_box', 'tbe_commentary', 'side', 'default' );
	}
);

function tbe_assessment_box( WP_Post $post ): void {
	wp_nonce_field( 'tbe_assessment', 'tbe_assessment_nonce' );
	$names = array(
		'confidence' => __( 'How well the texts bear it out', 'tbe-child' ),
		'reception'  => __( 'How widely the reading is held', 'tbe-child' ),
	);
	foreach ( tbe_hub_labels() as $kind => $labels ) {
		$now = tbe_note_label_key( $kind, get_post_meta( $post->ID, 'tbe_' . $kind, true ) );
		echo '<p><label for="tbe-' . esc_attr( $kind ) . '">' . esc_html( $names[ $kind ] ) . '</label><select id="tbe-' . esc_attr( $kind ) . '" name="tbe_' . esc_attr( $kind ) . '" class="widefat"><option value="">' . esc_html__( 'Not assessed', 'tbe-child' ) . '</option>';
		foreach ( $labels as $key => $label ) {
			echo '<option value="' . esc_attr( $key ) . '"' . selected( $key, $now, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select></p>';
	}
	echo '<p class="description">' . esc_html__( 'Two separate questions. A reading can be widely held and poorly supported. Readers see the labels on the note.', 'tbe-child' ) . '</p>';
}

add_action(
	'save_post_tbe_commentary',
	static function ( int $post_id ) {
		if ( ! isset( $_POST['tbe_assessment_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['tbe_assessment_nonce'] ) ), 'tbe_assessment' ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		foreach ( array_keys( tbe_hub_labels() ) as $kind ) {
			$key = tbe_note_label_key( $kind, sanitize_key( wp_unslash( $_POST[ 'tbe_' . $kind ] ?? '' ) ) );
			if ( '' === $key ) {
				delete_post_meta( $post_id, 'tbe_' . $kind );
			} else {
				update_post_meta( $post_id, 'tbe_' . $kind, $key );
			}
		}
	}
);

/* On the page. ------------------------------------------------------------- */

/** The chips of an entry's types and labels, in a commentary box on a chapter. */
function tbe_note_chips( int $post_id ): string {
	$types = tbe_note_types();
	$out   = '';
	foreach ( tbe_note_type_terms( $post_id ) as $term ) {
		$out .= '<span class="tbe-chip tbe-chip--type" data-tbe-tip="' . esc_attr( $types[ $term->slug ][1] ?? '' ) . '" tabindex="0">' . esc_html( $types[ $term->slug ][0] ?? $term->name ) . '</span>';
	}
	foreach ( tbe_note_assessment( $post_id ) as $kind => $label ) {
		$tip  = 'confidence' === $kind ? __( 'How well the texts bear this note out.', 'tbe-child' ) : __( 'How widely this reading is held.', 'tbe-child' );
		$name = 'confidence' === $kind ? __( 'Evidence:', 'tbe-child' ) : __( 'Reception:', 'tbe-child' );
		$out .= '<span class="tbe-chip tbe-chip--type" data-tbe-tip="' . esc_attr( $tip ) . '" tabindex="0">' . esc_html( $name . ' ' . $label ) . '</span>';
	}
	return $out;
}

/** The same for the line of dates on the entry's own page, as items of that line. @return string[] */
function tbe_note_meta_items( int $post_id ): array {
	$items = array();
	$links = array();
	foreach ( tbe_note_type_terms( $post_id ) as $term ) {
		$url     = get_term_link( $term );
		$name    = esc_html( tbe_note_types()[ $term->slug ][0] ?? $term->name );
		$links[] = is_wp_error( $url ) ? $name : '<a href="' . esc_url( $url ) . '">' . $name . '</a>';
	}
	if ( $links ) {
		$items[] = '<span class="tbe-meta__item">' . esc_html__( 'Type:', 'tbe-child' ) . ' ' . implode( ', ', $links ) . '</span>';
	}
	foreach ( tbe_note_assessment( $post_id ) as $kind => $label ) {
		$items[] = '<span class="tbe-meta__item">' . ( 'confidence' === $kind ? esc_html__( 'Evidence:', 'tbe-child' ) : esc_html__( 'Reception:', 'tbe-child' ) ) . ' ' . esc_html( $label ) . '</span>';
	}
	return $items;
}

/* The theme's own packs. --------------------------------------------------- */

/** The types of a pack entry, from its themes; a pack without a listed theme falls back on its own type. @return string[] */
function tbe_pack_types( array $entry ): array {
	$by_theme = array(
		'Cross-reference'                     => 'comparative',
		'How God is described'                => 'theological',
		'How the canon was formed'            => 'historical',
		'How the New Testament came together' => 'historical',
		'How the text was handed down'        => 'textual',
		'Numbers and dates'                   => 'comparative',
		'Sayings of Jesus'                    => 'exegetical',
		'The Gospels compared'                => 'comparative',
		'The church and its teaching'         => 'historical',
		'The law and its keeping'             => 'exegetical',
		'The law in the New Testament'        => 'theological',
		'The patriarchs and prophets'         => 'exegetical',
		'Who Jesus is said to be'             => 'theological',
		'Who wrote the Torah'                 => 'historical',
	);
	$by_pack  = array( 'combat-kit' => 'interreligious' );
	$types    = array_values( array_unique( array_intersect_key( $by_theme, array_flip( (array) $entry['themes'] ) ) ) );
	$pack     = explode( ':', (string) $entry['key'], 2 )[0];
	return $types ? $types : ( isset( $by_pack[ $pack ] ) ? array( $by_pack[ $pack ] ) : array( 'exegetical' ) );
}

/** Give an entry of a pack its types, unless it has some already: a choice made in the editor stays. */
function tbe_pack_set_types( int $post_id, array $entry ): bool {
	if ( tbe_note_type_terms( $post_id ) ) {
		return false;
	}
	// By term ID: the taxonomy is hierarchical, and slugs that no longer exist must not become new terms.
	$ids = array_filter( array_map( static fn( $slug ) => (int) ( get_term_by( 'slug', $slug, 'tbe_type' )->term_id ?? 0 ), tbe_pack_types( $entry ) ) );
	return $ids && ! is_wp_error( wp_set_object_terms( $post_id, $ids, 'tbe_type' ) );
}
