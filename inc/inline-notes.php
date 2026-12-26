<?php
/**
 * Inline notes. Text written between double brackets in an entry, ((like this)), becomes a numbered note: the
 * number stays in the text as a link, and the notes are listed after the text. On a commentary page whose
 * template has the Notes and sources block, the list joins the WordPress footnotes there.
 *
 * ((ref:2)) repeats the second note's text. Notes with the same text share one number when notes_combine is on.
 * <!--startnum=5--> anywhere in the entry starts the count at 5. Scripts are never read. Feeds keep full links;
 * an excerpt, a search result or an archive shows the text without the notes.
 *
 * Appearance, TBE, Notes: notes_inline (on), notes_combine (on), notes_tips (on: the note shows when the
 * number is hovered or focused), notes_style (decimal, decimal-leading-zero, lower-alpha, upper-alpha,
 * lower-roman, upper-roman or symbol). An entry's own style: the custom field footnote_style.
 *
 * @package tbe-child
 */

defined( 'ABSPATH' ) || exit;

/** The numbering styles. */
function tbe_notes_styles(): array {
	return array(
		'decimal'              => __( '1, 2, 3', 'tbe-child' ),
		'decimal-leading-zero' => __( '01, 02, 03', 'tbe-child' ),
		'lower-alpha'          => __( 'a, b, c', 'tbe-child' ),
		'upper-alpha'          => __( 'A, B, C', 'tbe-child' ),
		'lower-roman'          => __( 'i, ii, iii', 'tbe-child' ),
		'upper-roman'          => __( 'I, II, III', 'tbe-child' ),
		'symbol'               => __( '*, †, ‡', 'tbe-child' ),
	);
}

/** A number in the chosen style. */
function tbe_notes_label( int $n, string $style, int $total ): string {
	switch ( $style ) {
		case 'decimal-leading-zero':
			return str_pad( (string) $n, max( 2, strlen( (string) $total ) ), '0', STR_PAD_LEFT );
		case 'lower-alpha':
		case 'upper-alpha':
			$out = '';
			for ( $i = $n; $i > 0; $i = intdiv( $i - 1, 26 ) ) {
				$out = chr( 97 + ( $i - 1 ) % 26 ) . $out;
			}
			return 'upper-alpha' === $style ? strtoupper( $out ) : $out;
		case 'lower-roman':
		case 'upper-roman':
			$map = array(
				'm'  => 1000,
				'cm' => 900,
				'd'  => 500,
				'cd' => 400,
				'c'  => 100,
				'xc' => 90,
				'l'  => 50,
				'xl' => 40,
				'x'  => 10,
				'ix' => 9,
				'v'  => 5,
				'iv' => 4,
				'i'  => 1,
			);
			$out = '';
			foreach ( $map as $roman => $value ) {
				while ( $n >= $value ) {
					$out .= $roman;
					$n   -= $value;
				}
			}
			return 'upper-roman' === $style ? strtoupper( $out ) : $out;
		case 'symbol':
			$signs = array( '*', '†', '‡', '§', '‖', '¶' );
			return str_repeat( $signs[ ( $n - 1 ) % 6 ], intdiv( $n - 1, 6 ) + 1 );
	}
	return (string) $n;
}

/** The markers around a note. Filter: tbe_notes_markers (an array of the opening and closing text). */
function tbe_notes_markers(): array {
	$markers = apply_filters( 'tbe_notes_markers', array( '((', '))' ) );
	return is_array( $markers ) && 2 === count( $markers ) && '' !== $markers[0] && '' !== $markers[1] ? array_values( array_map( 'strval', $markers ) ) : array( '((', '))' );
}

/**
 * Turn the inline notes of an entry into numbers and a list.
 *
 * @return array{0:string,1:string} The text with numbers, and the list (empty when there are no notes).
 */
function tbe_notes_build( string $html, int $post_id, array $opts ): array {
	list( $open, $close ) = tbe_notes_markers();
	$scripts              = array();
	$html                 = (string) preg_replace_callback(
		'#<script\b[^>]*>.*?</script>#is',
		static function ( $m ) use ( &$scripts ) {
			$scripts[] = $m[0];
			return '<!--tbe-script-' . ( count( $scripts ) - 1 ) . '-->';
		},
		$html
	);
	$restore              = static function ( string $out ) use ( $scripts ): string {
		foreach ( $scripts as $i => $tag ) {
			$out = str_replace( '<!--tbe-script-' . $i . '-->', $tag, $out );
		}
		return $out;
	};
	if ( ! preg_match_all( '/\s?' . preg_quote( $open, '/' ) . '(.+?)' . preg_quote( $close, '/' ) . '/s', $html, $found, PREG_SET_ORDER | PREG_OFFSET_CAPTURE ) ) {
		return array( $restore( $html ), '' );
	}
	$start = preg_match( '/<!--startnum=(\d+)-->/', $html, $sn ) ? max( 1, (int) $sn[1] ) : 1;
	$style = $opts['style'];
	$notes = array();
	$uses  = array();
	foreach ( $found as $i => $m ) {
		$text = trim( $m[1][0] );
		if ( preg_match( '/^ref:(\d+)$/', $text, $r ) && isset( $found[ (int) $r[1] - 1 ] ) ) {
			$text = trim( $found[ (int) $r[1] - 1 ][1][0] );
		}
		$key = $opts['combine'] ? array_search( $text, array_column( $notes, 'text' ), true ) : false;
		if ( false === $key ) {
			$key           = count( $notes );
			$notes[ $key ] = array(
				'text' => $text,
				'refs' => array(),
			);
		}
		$notes[ $key ]['refs'][] = $i;
		$uses[ $i ]              = $key;
	}
	$total = count( $notes ) + $start - 1;
	$base  = $opts['full'] ? get_permalink( $post_id ) : '';
	// The words before each number, so the way back can quote the place it goes to (0.10.84).
	$quotes = array();
	foreach ( $found as $i => $m ) {
		$quotes[ $i ] = tbe_notes_quote( substr( $html, 0, $m[0][1] ), $open, $close );
	}
	// Replace from the end, so the earlier offsets stay right.
	for ( $i = count( $found ) - 1; $i >= 0; $i-- ) {
		$key   = $uses[ $i ];
		$label = tbe_notes_label( $key + $start, $style, $total );
		$tip   = $opts['tips'] ? ' data-tbe-note="' . esc_attr( wp_html_excerpt( wp_strip_all_tags( $notes[ $key ]['text'] ), 300, '…' ) ) . '"' : '';
		$link  = '<sup class="tbe-noteref"><a href="' . esc_url( $base . '#tbe-note-' . $post_id . '-' . ( $key + $start ) ) . '" id="tbe-noteref-' . $post_id . '-' . ( $i + 1 ) . '" role="doc-noteref"' . $tip . '>' . esc_html( $label ) . '</a></sup>';
		$html  = substr_replace( $html, $link, $found[ $i ][0][1], strlen( $found[ $i ][0][0] ) );
	}
	$list = '<ol class="wp-block-footnotes tbe-notes" style="list-style-type:' . esc_attr( 'symbol' === $style ? 'none' : $style ) . '"' . ( 1 !== $start ? ' start="' . (int) $start . '"' : '' ) . '>';
	foreach ( $notes as $key => $note ) {
		$n     = $key + $start;
		$list .= '<li id="tbe-note-' . $post_id . '-' . $n . '">' . ( 'symbol' === $style ? esc_html( tbe_notes_label( $n, $style, $total ) ) . ' ' : '' ) . wp_kses_post( $note['text'] );
		foreach ( $note['refs'] as $j => $ref ) {
			$quote = $quotes[ $ref ];
			/* translators: %d: position among the places in the text that point to this note. */
			$list .= ' <a href="' . esc_url( $base . '#tbe-noteref-' . $post_id . '-' . ( $ref + 1 ) ) . '" class="tbe-note__back" role="doc-backlink" aria-label="' . esc_attr( sprintf( __( 'Back to reference %d', 'tbe-child' ), $j + 1 ) . ( '' === $quote ? '' : ': ' . $quote ) ) . '">↑&#xFE0E;' . ( '' === $quote ? '' : ' “' . esc_html( $quote ) . '”' ) . ( count( $note['refs'] ) > 1 ? '<sup>' . ( $j + 1 ) . '</sup>' : '' ) . '</a>';
		}
		$list .= '</li>';
	}
	$list .= '</ol>';
	return array( $restore( $html ), $list );
}

/** The last three words before a note, within its own paragraph, without other notes or tags. */
function tbe_notes_quote( string $before, string $open, string $close ): string {
	$before = (string) preg_replace( '/' . preg_quote( $open, '/' ) . '.+?' . preg_quote( $close, '/' ) . '/s', '', $before );
	$before = (string) preg_replace( '#</(?:p|li|h[1-6]|td|th|blockquote|figcaption|cite)>|<br\s*/?>#i', "\n", $before );
	$lines  = explode( "\n", html_entity_decode( wp_strip_all_tags( $before ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
	$words  = preg_split( '/\s+/u', trim( (string) end( $lines ) ), -1, PREG_SPLIT_NO_EMPTY );
	return (string) preg_replace( '/^[^\p{L}\p{N}]+|[^\p{L}\p{N}]+$/u', '', implode( ' ', array_slice( (array) $words, -3 ) ) );
}

/** The options for this entry. */
function tbe_notes_options( int $post_id ): array {
	$style = (string) get_post_meta( $post_id, 'footnote_style', true );
	return array(
		'style'   => array_key_exists( $style, tbe_notes_styles() ) ? $style : (string) tbe_setting( 'notes_style' ),
		'combine' => ! empty( tbe_setting( 'notes_combine' ) ),
		'tips'    => ! empty( tbe_setting( 'notes_tips' ) ) && ! is_feed(),
		'full'    => is_feed(),
	);
}

add_filter(
	'the_content',
	static function ( $content ) {
		$html = (string) $content;
		$post = get_post();
		if ( ! $post || empty( tbe_setting( 'notes_inline' ) ) || ! str_contains( $html, tbe_notes_markers()[0] ) ) {
			return $html;
		}
		list( $text, $list ) = tbe_notes_build( $html, (int) $post->ID, tbe_notes_options( (int) $post->ID ) );
		if ( '' === $list ) {
			return $text;
		}
		// Outside the entry itself (excerpts, search, archives) the numbers would point nowhere.
		if ( ! is_feed() && ! is_singular() ) {
			list( $open, $close ) = tbe_notes_markers();
			return (string) preg_replace( '/\s?' . preg_quote( $open, '/' ) . '.+?' . preg_quote( $close, '/' ) . '/s', '', $html );
		}
		$GLOBALS['tbe_notes_used'] = true;
		if ( function_exists( 'tbe_article_is_main' ) && tbe_article_is_main() && tbe_article_template_has_sources() ) {
			$GLOBALS['tbe_article_footnotes'] = ( $GLOBALS['tbe_article_footnotes'] ?? '' ) . $list;
			return $text;
		}
		return $text . '<section class="tbe-notes-section" aria-label="' . esc_attr__( 'Notes', 'tbe-child' ) . '">' . $list . '</section>';
	},
	9
);

add_action(
	'wp_enqueue_scripts',
	static function () {
		if ( empty( $GLOBALS['tbe_notes_used'] ) ) {
			return;
		}
		tbe_enqueue_theme_style( 'tbe-inline-notes', 'assets/css/inline-notes.css', array( 'tbe-base' ) );
	},
	20
);

/** The Notes tab. */
function tbe_render_notes_tab( array $s ): void {
	tbe_field_check( 'notes_inline', __( 'Turn text written ((between double brackets)) into numbered notes', 'tbe-child' ), $s['notes_inline'] );
	echo '<p class="description">' . esc_html__( 'Write the note where it belongs: "The verse is missing from the oldest copies ((Sinaiticus and Vaticanus omit it.)) and was added later." The note gets a number, and the notes are listed after the text, or in Notes and sources on a commentary page. ((ref:1)) repeats the first note.', 'tbe-child' ) . '</p>';
	tbe_field_check( 'notes_combine', __( 'Give notes with the same text one number', 'tbe-child' ), $s['notes_combine'] );
	tbe_field_check( 'notes_tips', __( 'Show the note when a reader points at or focuses its number', 'tbe-child' ), $s['notes_tips'] );
	echo '<div class="tbe-field"><label for="tbe-notes_style">' . esc_html__( 'Numbering', 'tbe-child' ) . '</label><select id="tbe-notes_style" name="tbe_settings[notes_style]">';
	foreach ( tbe_notes_styles() as $key => $label ) {
		echo '<option value="' . esc_attr( $key ) . '" ' . selected( $s['notes_style'], $key, false ) . '>' . esc_html( $label ) . '</option>';
	}
	echo '</select><p class="description">' . esc_html__( 'An entry can use another style with the custom field footnote_style.', 'tbe-child' ) . '</p></div>';
}
