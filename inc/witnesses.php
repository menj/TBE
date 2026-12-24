<?php
/**
 * The manuscripts themselves (0.10.70): what each is, where it was found, where it is kept, how it is dated, and
 * what it has at the places this site compares. /manuscripts/witnesses/ lists them; /manuscripts/witnesses/{id}/
 * is one.
 *
 * Data: data/manuscripts/witnesses.json, written for the site; the readings come from passages.json, the pictures
 * from images.json (tools/fetch_manuscript_images.py). tools/test_witnesses.php checks them.
 *
 * @package tbe-child
 */

defined( 'ABSPATH' ) || exit;

final class TBE_Witnesses {

	/** @return array<string,array> Every manuscript by id. */
	public static function all(): array {
		static $all = null;
		if ( null === $all ) {
			$file = TBE_DIR . '/data/manuscripts/witnesses.json';
			$read = is_readable( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions
			$all  = array();
			foreach ( is_array( $read ) ? (array) ( $read['witnesses'] ?? array() ) : array() as $witness ) {
				$all[ 'w' . $witness['id'] ] = $witness; // A number such as 0171 or 1 would lose its form as a key.
			}
		}
		return $all;
	}

	public static function get( string $id ): ?array {
		return self::all()[ 'w' . $id ] ?? null;
	}

	/** A manuscript by the number the tables use, such as P66 or 01. */
	public static function by_number( string $number ): ?array {
		return self::get( strtolower( $number ) );
	}

	public static function url( string $id = '' ): string {
		return home_url( '/manuscripts/witnesses/' . ( '' !== $id ? $id . '/' : '' ) );
	}

	/** The groups of the list: id => [name, what they are]. */
	public static function groups(): array {
		return array(
			'papyrus'  => array( __( 'Papyri of the New Testament', 'tbe-child' ), __( 'The oldest copies, nearly all from the dry ground of Egypt. Most are pieces of a leaf.', 'tbe-child' ) ),
			'codex'    => array( __( 'The great codices', 'tbe-child' ), __( 'Large books of parchment, written in capitals.', 'tbe-child' ) ),
			'fragment' => array( __( 'Pieces of other parchment books', 'tbe-child' ), __( 'A leaf or two of books that are otherwise lost.', 'tbe-child' ) ),
			'hebrew'   => array( __( 'Hebrew manuscripts', 'tbe-child' ), __( 'The scrolls from the Dead Sea, and the two medieval books on which the printed Hebrew Bible rests.', 'tbe-child' ) ),
		);
	}

	/** The comparisons of the Old Testament's texts that a manuscript is part of. @return array<string,array> */
	public static function comparisons( array $witness ): array {
		$ids = (array) ( $witness['compares'] ?? array() );
		if ( array( '*mt' ) === $ids ) {
			return TBE_Comparisons::all();
		}
		return array_intersect_key( TBE_Comparisons::all(), array_flip( $ids ) );
	}

	/** The manuscripts a comparison rests on. @return array<int,array> */
	public static function for_comparison( string $id ): array {
		return array_values( array_filter( self::all(), static fn( $w ) => isset( self::comparisons( $w )[ $id ] ) ) );
	}

	/** The pictures of a manuscript. @return array<int,array> */
	public static function images( array $witness ): array {
		return TBE_Manuscripts::images_of( (string) $witness['ms'] );
	}
}

/** The date and the place of a manuscript, on one line. */
function tbe_witness_line( array $witness ): string {
	return $witness['date'] . ' · ' . implode( '; ', array_column( $witness['kept'], 'place' ) );
}

/** /manuscripts/witnesses/: every manuscript, in groups. */
function tbe_view_witnesses(): string {
	$out = '<div class="tbe-reader tbe-hub tbe-ms tbe-witnesses"><p class="tbe-eyebrow tbe-center"><a href="' . esc_url( TBE_Manuscripts::url() ) . '">' . esc_html__( 'Manuscripts', 'tbe-child' ) . '</a></p>'
		. '<h1 class="tbe-title">' . esc_html__( 'The manuscripts themselves', 'tbe-child' ) . '</h1><p class="tbe-title-sub">' . esc_html__( 'What they are, where they came from and how they are dated', 'tbe-child' ) . '</p>'
		. '<p>' . esc_html__( 'These are the copies behind the comparisons on this site. Few of them carry a date. Most are dated by their handwriting, which is set beside other writing of a known time, so a date is an estimate and can be out by fifty years or more. Many were bought from dealers, and where they were found is known only by report, or not at all.', 'tbe-child' ) . '</p>';
	foreach ( TBE_Witnesses::groups() as $group => [ $name, $what ] ) {
		$rows = '';
		foreach ( TBE_Witnesses::all() as $w ) {
			if ( $group === $w['group'] ) {
				$rows .= '<tr><th scope="row"><a href="' . esc_url( TBE_Witnesses::url( (string) $w['id'] ) ) . '">' . esc_html( (string) $w['name'] ) . '</a></th><td>' . esc_html( (string) $w['date'] ) . '</td><td>' . esc_html( (string) $w['contents'] ) . '</td><td>' . esc_html( implode( '; ', array_column( $w['kept'], 'place' ) ) ) . '</td></tr>';
			}
		}
		$out .= '<h2 class="tbe-ornament" id="' . esc_attr( $group ) . '">' . esc_html( $name ) . '</h2><p>' . esc_html( $what ) . '</p><div class="tbe-tablewrap" role="region" tabindex="0" aria-label="' . esc_attr( $name ) . '"><table class="tbe-table tbe-witnesses__table"><thead><tr><th scope="col">' . esc_html__( 'Manuscript', 'tbe-child' ) . '</th><th scope="col">' . esc_html__( 'Date', 'tbe-child' ) . '</th><th scope="col">' . esc_html__( 'What it has', 'tbe-child' ) . '</th><th scope="col">' . esc_html__( 'Where it is', 'tbe-child' ) . '</th></tr></thead><tbody>' . $rows . '</tbody></table></div>';
	}
	return $out . '</div>';
}

/** What a manuscript has at each place in the New Testament's tables. */
function tbe_witness_readings( array $witness ): string {
	$rows = '';
	foreach ( TBE_Manuscripts::passages() as $id => $p ) {
		$has = $p['mss'][ $witness['ms'] ] ?? null;
		if ( $has ) {
			$reading = (string) ( TBE_Manuscripts::reading( (string) $id )['reading'] ?? '' );
			$state   = TBE_Manuscripts::state_label( (string) $has['s'], $reading );
			$rows   .= '<tr><th scope="row"><a href="' . esc_url( TBE_Manuscripts::url( (string) $id ) . '#ms-' . $witness['ms'] ) . '">' . esc_html( TBE_Manuscripts::label( $p ) ) . '</a></th><td>' . esc_html( TBE_Manuscripts::about( (string) $id )[0] ) . '</td><td>' . esc_html( 'a' === $has['s'] && '' !== $reading ? sprintf( /* translators: %s: words of a verse */ __( 'Does not have “%s”', 'tbe-child' ), $reading ) : $state ) . '</td></tr>';
		}
	}
	return '' === $rows ? '' : '<div class="tbe-tablewrap" role="region" tabindex="0" aria-label="' . esc_attr__( 'What it has here', 'tbe-child' ) . '"><table class="tbe-table tbe-witnesses__readings"><thead><tr><th scope="col">' . esc_html__( 'Passage', 'tbe-child' ) . '</th><th scope="col">' . esc_html__( 'The question', 'tbe-child' ) . '</th><th scope="col">' . esc_html__( 'This manuscript', 'tbe-child' ) . '</th></tr></thead><tbody>' . $rows . '</tbody></table></div>';
}

/** /manuscripts/witnesses/{id}/. */
function tbe_view_witness( array $w ): string {
	$kept = '';
	foreach ( $w['kept'] as $place ) {
		$kept .= '<li>' . esc_html( (string) $place['place'] ) . ( '' !== $place['shelf'] ? ' <span class="tbe-muted">' . esc_html( (string) $place['shelf'] ) . '</span>' : '' ) . '</li>';
	}
	$facts = '';
	foreach ( array(
		__( 'Date', 'tbe-child' )        => $w['date'],
		__( 'Made of', 'tbe-child' )     => $w['material'],
		__( 'What it has', 'tbe-child' ) => $w['contents'],
		__( 'Found', 'tbe-child' )       => $w['found'],
	) as $label => $value ) {
		$facts .= '<div><dt>' . esc_html( $label ) . '</dt><dd>' . esc_html( (string) $value ) . '</dd></div>';
	}
	$body = '<h2 class="tbe-ornament" id="facts">' . esc_html__( 'At a glance', 'tbe-child' ) . '</h2><dl class="tbe-witness__facts">' . $facts . '<div><dt>' . esc_html__( 'Where it is', 'tbe-child' ) . '</dt><dd><ul>' . $kept . '</ul></dd></div></dl>'
		. tbe_manuscripts_figures( TBE_Witnesses::images( $w ) )
		. '<h2 class="tbe-ornament" id="history">' . esc_html__( 'Its history', 'tbe-child' ) . '</h2>' . tbe_hub_paras( (array) $w['about'] )
		. '<h2 class="tbe-ornament" id="dating">' . esc_html__( 'How it is dated', 'tbe-child' ) . '</h2>' . tbe_hub_text( (string) $w['dating'] );
	$read = tbe_witness_readings( $w );
	if ( '' !== $read ) {
		$body .= '<h2 class="tbe-ornament" id="readings">' . esc_html__( 'What it has at the disputed places', 'tbe-child' ) . '</h2>' . $read;
	}
	$items = '';
	foreach ( TBE_Witnesses::comparisons( $w ) as $id => $each ) {
		$items .= '<li><a href="' . esc_url( TBE_Comparisons::url( (string) $id ) ) . '">' . esc_html( TBE_Comparisons::label( $each ) ) . '</a> <span class="tbe-muted">' . esc_html( (string) $each['title'] ) . '</span></li>';
	}
	if ( '' !== $items ) {
		$body .= '<h2 class="tbe-ornament" id="compared">' . esc_html__( 'Where it is compared', 'tbe-child' ) . '</h2><ul class="tbe-compared__list">' . $items . '</ul>';
	}
	$body .= '<h2 class="tbe-ornament" id="sources">' . esc_html__( 'Sources', 'tbe-child' ) . '</h2>' . tbe_hub_sources( (array) $w['sources'] );
	$pages = array();
	foreach ( TBE_Witnesses::all() as $each ) {
		$pages[ 'w' . $each['id'] ] = array( TBE_Witnesses::url( (string) $each['id'] ), (string) $each['name'] );
	}
	return '<div class="tbe-reader tbe-hub tbe-hub--study tbe-ms tbe-witness"><p class="tbe-eyebrow tbe-center"><a href="' . esc_url( TBE_Witnesses::url() ) . '">' . esc_html__( 'The manuscripts themselves', 'tbe-child' ) . '</a></p>'
		. '<h1 class="tbe-title">' . esc_html( (string) $w['name'] ) . '</h1><p class="tbe-title-sub">' . esc_html( tbe_witness_line( $w ) ) . '</p>'
		. tbe_hub_contents( $body ) . $body . tbe_hub_pager( $pages, 'w' . $w['id'], __( 'Manuscripts', 'tbe-child' ) )
		. tbe_hub_citation( (string) $w['name'], TBE_Witnesses::url( (string) $w['id'] ), (string) $w['updated'] ) . ( '' !== $read ? tbe_manuscripts_credit() : '' ) . '</div>';
}

/** The manuscripts a comparison of the Old Testament's texts rests on, as links. '' for none. */
function tbe_witnesses_behind( string $comparison ): string {
	$items = '';
	foreach ( TBE_Witnesses::for_comparison( $comparison ) as $w ) {
		$items .= '<li><a href="' . esc_url( TBE_Witnesses::url( (string) $w['id'] ) ) . '">' . esc_html( (string) $w['name'] ) . '</a> <span class="tbe-muted">' . esc_html( (string) $w['date'] ) . '</span></li>';
	}
	return '' === $items ? '' : '<h3>' . esc_html__( 'The manuscripts', 'tbe-child' ) . '</h3><ul class="tbe-hub__list">' . $items . '</ul>';
}

/** The search page's part: manuscripts by name or number. @param string[] $terms */
function tbe_witnesses_search_items( array $terms ): string {
	$items = '';
	foreach ( $terms ? TBE_Witnesses::all() : array() as $w ) {
		if ( tbe_evidence_matches( $terms, $w['name'] . ' ' . $w['ms'] . ' ' . implode( ' ', array_column( $w['kept'], 'shelf' ) ) ) ) {
			$items .= '<li><a class="tbe-hit__ref" href="' . esc_url( TBE_Witnesses::url( (string) $w['id'] ) ) . '">' . esc_html( (string) $w['name'] ) . '</a> <span class="tbe-muted">' . esc_html__( 'Manuscripts', 'tbe-child' ) . '</span><br><span class="tbe-hit__text">' . esc_html( tbe_witness_line( $w ) ) . '</span></li>';
		}
	}
	return $items;
}
