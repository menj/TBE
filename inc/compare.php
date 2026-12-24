<?php
/**
 * The passage comparison (0.10.67), /compare/: one passage in several translations, verse by verse, or up to four
 * passages side by side, in each translation chosen. The choice is in the address, ?p=Psalm+14;Psalm+53&t=kjv, so a
 * comparison can be shared, and the page needs no script. Styles: assets/css/passage.css.
 *
 * @package tbe-child
 */

defined( 'ABSPATH' ) || exit;

const TBE_COMPARE_MAX = 4;

/** The address of a comparison. @param string[] $translations */
function tbe_compare_url( string $passages = '', array $translations = array() ): string {
	$query = array();
	if ( '' !== trim( $passages ) ) {
		$query[] = 'p=' . str_replace( array( '%3A', '%3B', '%20' ), array( ':', ';', '+' ), rawurlencode( (string) preg_replace( '/\s*;\s*/', ';', trim( $passages ) ) ) );
		if ( $translations ) {
			$query[] = 't=' . implode( ',', $translations );
		}
	}
	return home_url( '/compare/' ) . ( $query ? '?' . implode( '&', $query ) : '' );
}

/**
 * The passages an address asks for, and the pieces that could not be read.
 *
 * @return array{0:array<int,array>,1:string[]}
 */
function tbe_compare_passages( string $input ): array {
	$found = array();
	$lost  = array();
	foreach ( array_filter( array_map( 'trim', explode( ';', $input ) ), 'strlen' ) as $piece ) {
		$p = TBE_Passage::parse( $piece );
		if ( $p && count( $found ) < TBE_COMPARE_MAX ) {
			$found[ TBE_Passage::label( $p ) ] = $p;
		} else {
			$lost[] = $piece;
		}
	}
	return array( array_values( $found ), $lost );
}

/** Comparisons to start from: passages the Bible itself tells twice. @return array<string,string> */
function tbe_compare_examples(): array {
	return array(
		'2 Samuel 24:1; 1 Chronicles 21:1'     => __( 'Who told David to count the people', 'tbe-child' ),
		'Matthew 1:1-17; Luke 3:23-38'         => __( 'Two family trees of Jesus', 'tbe-child' ),
		'Matthew 27:3-10; Acts 1:16-20'        => __( 'Two accounts of the death of Judas', 'tbe-child' ),
		'Genesis 1:1-2:3; Genesis 2:4-25'      => __( 'Two accounts of creation', 'tbe-child' ),
		'Psalm 14; Psalm 53'                   => __( 'One psalm, twice', 'tbe-child' ),
		'Isaiah 2:2-4; Micah 4:1-3'            => __( 'One prophecy in two prophets', 'tbe-child' ),
		'Exodus 20:1-17; Deuteronomy 5:6-21'   => __( 'The Ten Commandments', 'tbe-child' ),
		'2 Kings 24:8-9; 2 Chronicles 36:9-10' => __( 'The age of Jehoiachin', 'tbe-child' ),
	);
}

/** The columns of a comparison of several passages in one translation. @param array<int,array> $passages */
function tbe_compare_columns( array $passages, string $translation ): string {
	$t    = TBE_Translations::all()[ $translation ];
	$cols = '';
	$has  = false;
	foreach ( $passages as $p ) {
		$text  = tbe_passage_flow( $p, $translation );
		$has   = $has || '' !== $text;
		$cols .= '<div class="tbe-passage__col"><h3><a href="' . esc_url( TBE_Passage::url( $p ) ) . '">' . esc_html( TBE_Passage::label( $p ) ) . '</a></h3>'
			/* translators: %s: translation, such as JPS */
			. ( '' !== $text ? $text : '<p class="tbe-muted">' . esc_html( sprintf( __( 'The %s text on this site does not have this book.', 'tbe-child' ), $t['short'] ) ) . '</p>' ) . '</div>';
	}
	if ( ! $has ) {
		return '';
	}
	return '<section class="tbe-passage__set"><h2 class="tbe-ornament" id="' . esc_attr( $translation ) . '">' . esc_html( $t['name'] ) . '</h2><div class="tbe-passage__cols tbe-passage__cols--' . count( $passages ) . '">' . $cols . '</div></section>';
}

/** The button that prints a page or saves it as a PDF (assets/js/reader.js). */
function tbe_passage_print_button(): string {
	return '<button type="button" class="tbe-btn tbe-print" data-tbe-print data-tbe-tip="' . esc_attr__( 'Print this page, or choose Save as PDF in the print window.', 'tbe-child' ) . '">' . esc_html__( 'Print or save as PDF', 'tbe-child' ) . '</button>';
}

/** /compare/. @param array<string,mixed> $get */
function tbe_view_compare( array $get ): string {
	$input               = tbe_filter_value( $get, 'p' );
	[ $passages, $lost ] = tbe_compare_passages( $input );
	$single              = 1 === count( $passages );
	$chosen              = TBE_Translations::asked( $get, $single ? TBE_Translations::having( $passages[0]['book'] ) : array( 'esv' ) );

	$out = '<div class="tbe-reader tbe-hub tbe-passage tbe-compare"><h1 class="tbe-title">' . esc_html__( 'Compare passages', 'tbe-child' ) . '</h1>'
		. '<p class="tbe-title-sub">' . esc_html__( 'One passage in several translations, or several passages side by side', 'tbe-child' ) . '</p>';

	$out .= tbe_filter_form(
		__( 'Compare passages', 'tbe-child' ),
		tbe_compare_url(),
		'<p class="tbe-filter__field tbe-filter__field--wide"><label for="tbe-compare-p">' . esc_html__( 'Passages, with a semicolon between them (four at most)', 'tbe-child' ) . '</label><input type="text" id="tbe-compare-p" name="p" maxlength="120" required placeholder="Psalm 14; Psalm 53" value="' . esc_attr( (string) preg_replace( '/;\s*(?=\S)/', '; ', $input ) ) . '"></p>'
			. TBE_Translations::choices( array_keys( TBE_Translations::all() ), $chosen ),
		__( 'Compare', 'tbe-child' )
	);

	$out .= '<div id="results">';
	if ( $lost ) {
		/* translators: 1: what was typed, 2: number of passages */
		$out .= '<p class="tbe-notice" role="status">' . esc_html( sprintf( __( 'Not shown: %1$s. Write a passage as John 3:16, Mark 1:40-2:12 or Psalm 23, and %2$d at most.', 'tbe-child' ), implode( '; ', $lost ), TBE_COMPARE_MAX ) ) . '</p>';
	}
	if ( ! $passages ) {
		return $out . '</div>' . tbe_compare_start() . tbe_picture( 'compare' ) . '</div>';
	}

	$url  = tbe_compare_url( implode( ';', array_map( static fn( $p ) => str_replace( '–', '-', TBE_Passage::label( $p ) ), $passages ) ), $chosen );
	$out .= '<div class="tbe-toolbar tbe-passage__tools" role="group" aria-label="' . esc_attr__( 'This comparison', 'tbe-child' ) . '">'
		. '<span class="tbe-passage__copy" hidden><button type="button" class="tbe-btn" data-tbe-copy="tbe-compare-url" data-done="' . esc_attr__( 'Copied', 'tbe-child' ) . '" data-failed="' . esc_attr__( 'Copy the address by hand', 'tbe-child' ) . '">' . esc_html__( 'Copy the address', 'tbe-child' ) . '</button> <span role="status"></span></span>'
		. tbe_passage_print_button() . '</div><p id="tbe-compare-url" class="tbe-passage__address tbe-muted">' . esc_html( $url ) . '</p>';

	if ( $single ) {
		$out .= '<h2 class="tbe-ornament"><a href="' . esc_url( TBE_Passage::url( $passages[0] ) ) . '">' . esc_html( TBE_Passage::label( $passages[0] ) ) . '</a></h2>' . tbe_passage_rows( $passages[0], $chosen );
	} else {
		foreach ( $chosen as $id ) {
			$out .= tbe_compare_columns( $passages, $id );
		}
	}
	return $out . '</div>' . tbe_copyright_html() . tbe_compare_start() . '</div>';
}

/** The comparisons to start from. */
function tbe_compare_start(): string {
	$items = '';
	foreach ( tbe_compare_examples() as $refs => $what ) {
		$items .= '<li><a href="' . esc_url( tbe_compare_url( $refs, str_starts_with( $refs, '2 Kings 24' ) ? array( 'esv', 'kjv' ) : array() ) ) . '">' . esc_html( $what ) . '</a> <span class="tbe-muted">' . esc_html( str_replace( '-', '–', $refs ) ) . '</span></li>';
	}
	return '<section class="tbe-passage__examples"><h2 class="tbe-ornament">' . esc_html__( 'Passages told twice', 'tbe-child' ) . '</h2><ul class="tbe-hub__list">' . $items . '</ul></section>';
}
