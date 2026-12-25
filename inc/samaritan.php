<?php
/**
 * The Samaritan view of a chapter of Genesis to Deuteronomy (0.10.66): the ESV beside the Samaritan Hebrew, with the
 * words that differ in meaning from the Masoretic text marked and explained under the verse.
 *
 * The Hebrew is not stored as a text. data/sp/ lists every place where it differs from the Masoretic text of
 * data/interlinear/, spelling included, so the whole verse follows from the two (tbe_sp_verse()). Source and
 * licence: tools/build_sp_variants.py. There is no English translation of it here, and the page says so.
 *
 * @package tbe-child
 */

defined( 'ABSPATH' ) || exit;

/** The five letters with a final form, printed as such at the end of a word; the dataset does not write them. */
function tbe_sp_finals( string $hebrew ): string {
	$finals = array(
		'כ' => 'ך',
		'מ' => 'ם',
		'נ' => 'ן',
		'פ' => 'ף',
		'צ' => 'ץ',
	);
	return (string) preg_replace_callback( '/[כמנפצ](?=\s|$)/u', static fn( $m ) => $finals[ $m[0] ], $hebrew );
}

/** A Masoretic word as the comparison has it: letters only. */
function tbe_sp_letters( string $word ): string {
	return (string) preg_replace( '/[^\x{05D0}-\x{05EA}]/u', '', $word );
}

/**
 * One verse of the Samaritan Hebrew, from the Masoretic words and the list of differences.
 *
 * @param array $words    The verse in data/interlinear/.
 * @param array $variants The verse in data/sp/, or an empty array when nothing differs.
 * @return array<int,array{t:string,v:?array,mt:string,gloss:string}> Runs of text; "v" is the difference of meaning
 *                                                                    a run holds, with the Masoretic words and gloss.
 */
function tbe_sp_verse( array $words, array $variants ): array {
	$parts = tbe_dss_parts( $words );
	$runs  = array();
	$plain = array();
	$at    = 0;
	$flush = static function () use ( &$runs, &$plain ) {
		if ( $plain ) {
			$runs[] = array(
				't'     => tbe_sp_finals( implode( ' ', $plain ) ),
				'v'     => null,
				'mt'    => '',
				'gloss' => '',
			);
			$plain  = array();
		}
	};
	foreach ( $variants as $variant ) {
		[ $from, $to ] = $variant['mt'];
		for ( ; $at < $from; $at++ ) {
			$plain[] = tbe_sp_letters( $parts[ $at ][1] ?? '' );
		}
		$at = $to;
		if ( 'm' !== $variant['k'] ) {
			$plain[] = (string) $variant['ds'];
			continue;
		}
		$flush();
		$glosses = array();
		foreach ( array_slice( $parts, $from, $to - $from ) as [ $index ] ) {
			$glosses[ $index ] = (string) ( $words[ $index ][2] ?? '' );
		}
		$runs[] = array(
			't'     => tbe_sp_finals( (string) $variant['ds'] ),
			'v'     => $variant,
			'mt'    => implode( ' ', array_map( static fn( $part ) => tbe_sp_letters( $part[1] ), array_slice( $parts, $from, $to - $from ) ) ),
			'gloss' => trim( implode( ' ', array_filter( $glosses, static fn( $g ) => ! str_contains( $g, '‹obj.›' ) ) ) ),
		);
	}
	$count = count( $parts );
	for ( ; $at < $count; $at++ ) {
		$plain[] = tbe_sp_letters( $parts[ $at ][1] );
	}
	$flush();
	return $runs;
}

/** Hebrew inside an English line. */
function tbe_sp_bdi( string $hebrew ): string {
	return '<bdi lang="he" dir="rtl">' . esc_html( $hebrew ) . '</bdi>';
}

/** What differs, in words: one line for a difference of meaning. @param array $run A run of tbe_sp_verse() with "v" set. */
function tbe_sp_note( array $run ): string {
	$masoretic = tbe_sp_bdi( $run['mt'] ) . ( '' === $run['gloss'] ? '' : ' (' . esc_html( $run['gloss'] ) . ')' );
	if ( 'o' === $run['v']['t'] ) {
		return sprintf( /* translators: %s: Hebrew words */ __( 'Leaves out %s.', 'tbe-child' ), $masoretic );
	}
	if ( 'a' === $run['v']['t'] ) {
		$count = count( explode( ' ', $run['t'] ) );
		return $count > 6
			? esc_html( sprintf( /* translators: %d: number of words */ __( 'Adds %d words, marked above.', 'tbe-child' ), $count ) )
			: sprintf( /* translators: %s: Hebrew words */ __( 'Adds %s.', 'tbe-child' ), tbe_sp_bdi( $run['t'] ) );
	}
	return sprintf( /* translators: 1: Samaritan reading, 2: Masoretic reading */ __( 'Reads %1$s; the Masoretic text has %2$s.', 'tbe-child' ), tbe_sp_bdi( $run['t'] ), $masoretic );
}

/**
 * The Samaritan column of a chapter, by verse, as HTML for inside a verse. Empty outside the Pentateuch.
 *
 * @return array<int,string>
 */
function tbe_sp_column( string $slug, int $chapter ): array {
	$data = tbe_dss_chapter( $slug, $chapter );
	$text = tbe_dss_is_sp( $data ) ? TBE_Interlinear::chapter( $slug, $chapter ) : null;
	$out  = array();
	foreach ( (array) ( $text['v'] ?? array() ) as $verse => $words ) {
		$notes = array();
		$line  = '';
		if ( isset( $data['at'][ $verse ] ) ) {
			$notes[] = tbe_sp_elsewhere( $slug, (string) $data['at'][ $verse ] );
		} else {
			foreach ( tbe_sp_verse( (array) $words, (array) ( $data['v'][ $verse ] ?? array() ) ) as $run ) {
				if ( null === $run['v'] ) {
					$line .= esc_html( $run['t'] ) . ' ';
					continue;
				}
				$line   .= '' === $run['t'] ? '' : '<mark class="tbe-sp__mark">' . esc_html( $run['t'] ) . '</mark> ';
				$notes[] = tbe_sp_note( $run );
			}
			if ( '' === $line ) {
				$notes = array( esc_html__( 'The Samaritan text does not have this verse.', 'tbe-child' ) );
			}
		}
		$out[ (int) $verse ] = '<span class="tbe-sp">'
			. ( '' === $line ? '' : '<span class="tbe-sp__he" lang="he" dir="rtl">' . rtrim( $line ) . '</span>' )
			. ( $notes ? '<span class="tbe-sp__note">' . implode( '</span><span class="tbe-sp__note">', $notes ) . '</span>' : '' )
			. '</span>';
	}
	return $out;
}

/** The note for a verse that stands somewhere else in the Samaritan text. @param string $at "chapter:verse". */
function tbe_sp_elsewhere( string $slug, string $at ): string {
	[ $chapter, $verse ] = array_map( 'intval', explode( ':', $at ) );
	$book                = TBE_Bible::book( $slug );
	return sprintf(
		/* translators: %s: link to a verse */
		esc_html__( 'The Samaritan text has this passage after %s.', 'tbe-child' ),
		'<a href="' . esc_url( TBE_Bible::url( $slug, $chapter ) . '#v' . $verse ) . '">' . esc_html( ( $book['name'] ?? $slug ) . ' ' . $at ) . '</a>'
	);
}

/** The lines above the column: what is compared, how much differs, and whose text it is. Shown in this view only. */
function tbe_sp_intro( string $slug, int $chapter ): string {
	[ $meaning, $spelling ] = tbe_dss_counts( (array) tbe_dss_chapter( $slug, $chapter ) );
	return '<div class="tbe-sp-intro"><p>'
		. esc_html__( 'The Samaritans’ Torah in Hebrew. The ESV, which translates the Masoretic Hebrew, can be shown beside it. This site has no English translation of the Samaritan text.', 'tbe-child' ) . ' '
		. esc_html( sprintf( /* translators: %d: number of differences */ _n( '%d difference of meaning in this chapter is marked and explained.', '%d differences of meaning in this chapter are marked and explained.', $meaning, 'tbe-child' ), $meaning ) ) . ' '
		. wp_kses_post( sprintf( /* translators: 1: number of differences, 2: link to the interlinear */ __( 'The differences of spelling (%1$d) are on the %2$s.', 'tbe-child' ), $spelling, '<a href="' . esc_url( TBE_Interlinear::url( $slug, $chapter ) ) . '">' . esc_html__( 'Hebrew interlinear', 'tbe-child' ) . '</a>' ) )
		. '</p><p class="tbe-muted">' . wp_kses_post( sprintf( /* translators: %s: link to the Sources page */ __( 'Text: Stefan Schorch’s edition, from the CACCHT dataset, CC BY-NC 4.0. See %s.', 'tbe-child' ), '<a href="' . esc_url( home_url( '/sources/' ) ) . '">' . esc_html__( 'Sources', 'tbe-child' ) . '</a>' ) ) . '</p></div>';
}
