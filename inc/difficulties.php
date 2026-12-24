<?php
/**
 * The Biblical Difficulties database (0.10.69): places where two passages of the Bible do not seem to agree, at
 * /difficulties/, each with a page of its own, /difficulties/{id}/. A page gives the passages, the harmonies that
 * have been proposed, the critical responses, the variants in the manuscripts, an assessment and the sources.
 *
 * Data: data/difficulties/difficulties.json; its sources are those of data/hubs/sources.json. The text of a
 * passage is read from the bundled ESV when the page is drawn. tools/test_difficulties.php checks every quotation
 * and link. The filters are GET fields (inc/filters.php); a filtered list has the canonical address /difficulties/.
 *
 * @package tbe-child
 */

defined( 'ABSPATH' ) || exit;

final class TBE_Difficulties {

	/** @return array<string,array> Every difficulty by id, in the order of the file. */
	public static function all(): array {
		static $all = null;
		if ( null === $all ) {
			$file = TBE_DIR . '/data/difficulties/difficulties.json';
			$read = is_readable( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions
			$all  = is_array( $read ) ? array_column( (array) ( $read['difficulties'] ?? array() ), null, 'id' ) : array();
		}
		return $all;
	}

	public static function get( string $id ): ?array {
		return self::all()[ $id ] ?? null;
	}

	public static function url( string $id = '' ): string {
		return home_url( '/difficulties/' . ( '' !== $id ? $id . '/' : '' ) );
	}

	/** The kinds of difficulty: id => [name, what it means]. */
	public static function kinds(): array {
		return array(
			'numerical'     => array( __( 'Numerical', 'tbe-child' ), __( 'Totals, prices, ages and measures that differ.', 'tbe-child' ) ),
			'chronological' => array( __( 'Chronological', 'tbe-child' ), __( 'Dates, hours and the order of events.', 'tbe-child' ) ),
			'genealogical'  => array( __( 'Genealogical', 'tbe-child' ), __( 'Fathers, sons, wives and family trees.', 'tbe-child' ) ),
			'narrative'     => array( __( 'Narrative', 'tbe-child' ), __( 'Who did what, where, and what was said.', 'tbe-child' ) ),
		);
	}

	/** @return string[] The passages of a difficulty. */
	public static function refs( array $difficulty ): array {
		return array_column( $difficulty['passages'], 'ref' );
	}

	/** @return array<string,array> The difficulties that read a chapter, by id. */
	public static function for_chapter( string $book, int $chapter ): array {
		static $index = null;
		if ( null === $index ) {
			$index = array();
			foreach ( self::all() as $id => $difficulty ) {
				foreach ( self::refs( $difficulty ) as $ref ) {
					$p = TBE_Bible::parse_reference( $ref );
					if ( $p ) {
						$index[ $p['book'] . ':' . $p['chapter'] ][ $id ] = $difficulty;
					}
				}
			}
		}
		return $index[ $book . ':' . $chapter ] ?? array();
	}

	/** Every word of a difficulty that a search looks through. */
	public static function text( array $d ): string {
		return wp_strip_all_tags( implode( ' ', array_merge( array( $d['title'], $d['question'], $d['summary'], $d['assessment']['text'] ), array_column( $d['passages'], 'note' ), array_column( $d['harmonies'], 'name' ), array_column( $d['harmonies'], 'text' ), array_column( $d['critics'], 'name' ), array_column( $d['critics'], 'text' ), array_column( $d['variants'], 'note' ) ) ) );
	}

	/**
	 * The difficulties that pass every filter.
	 *
	 * @param array{q:string,kind:string,book:string,evidence:string,reception:string} $filter
	 * @return array<string,array>
	 */
	public static function filter( array $filter ): array {
		$terms = tbe_search_terms( $filter['q'] );
		return array_filter(
			self::all(),
			static fn( array $d ): bool => ( '' === $filter['kind'] || in_array( $filter['kind'], $d['kinds'], true ) )
				&& ( '' === $filter['book'] || in_array( $filter['book'], tbe_evidence_books( self::refs( $d ) ), true ) )
				&& ( '' === $filter['evidence'] || $filter['evidence'] === $d['assessment']['confidence'] )
				&& ( '' === $filter['reception'] || $filter['reception'] === $d['assessment']['reception'] )
				&& tbe_evidence_matches( $terms, self::text( $d ) )
		);
	}
}

/** The filters in the address, each held to the values the form offers. */
function tbe_difficulties_query( array $get ): array {
	$labels = tbe_hub_labels();
	return array(
		'q'         => tbe_filter_value( $get, 'q' ),
		'kind'      => tbe_filter_choice( $get, 'kind', array_keys( TBE_Difficulties::kinds() ) ),
		'book'      => tbe_filter_choice( $get, 'book', array_keys( TBE_Bible::books() ) ),
		'evidence'  => tbe_filter_choice( $get, 'evidence', array_keys( $labels['confidence'] ) ),
		'reception' => tbe_filter_choice( $get, 'reception', array_keys( $labels['reception'] ) ),
	);
}

/** The filter form. */
function tbe_difficulties_form( array $filter ): string {
	$labels = tbe_hub_labels();
	$used   = tbe_evidence_books( array_merge( array(), ...array_values( array_map( array( 'TBE_Difficulties', 'refs' ), TBE_Difficulties::all() ) ) ) );
	$books  = array();
	foreach ( TBE_Bible::books() as $slug => $book ) {
		if ( in_array( (string) $slug, $used, true ) ) {
			$books[ (string) $slug ] = (string) $book['name'];
		}
	}
	return tbe_filter_form(
		__( 'Biblical difficulties', 'tbe-child' ),
		TBE_Difficulties::url(),
		tbe_filter_search( 'tbe-df-q', __( 'Words', 'tbe-child' ), $filter['q'] )
			. tbe_filter_select( 'tbe-df-kind', 'kind', __( 'Kind', 'tbe-child' ), array( '' => __( 'Every kind', 'tbe-child' ) ) + array_map( static fn( $k ) => $k[0], TBE_Difficulties::kinds() ), $filter['kind'] )
			. tbe_filter_select( 'tbe-df-book', 'book', __( 'Reads a passage in', 'tbe-child' ), array( '' => __( 'Any book', 'tbe-child' ) ) + $books, $filter['book'] )
			. tbe_filter_select( 'tbe-df-evidence', 'evidence', __( 'Evidence', 'tbe-child' ), array( '' => __( 'Any', 'tbe-child' ) ) + $labels['confidence'], $filter['evidence'] )
			. tbe_filter_select( 'tbe-df-reception', 'reception', __( 'Reception', 'tbe-child' ), array( '' => __( 'Any', 'tbe-child' ) ) + $labels['reception'], $filter['reception'] ),
		__( 'Show difficulties', 'tbe-child' )
	);
}

/** One difficulty in the list. */
function tbe_difficulty_card( array $d ): string {
	return '<li class="tbe-evidence__card"><h4><a href="' . esc_url( TBE_Difficulties::url( (string) $d['id'] ) ) . '">' . esc_html( (string) $d['title'] ) . '</a></h4>'
		. '<p>' . esc_html( (string) $d['question'] ) . '</p><p class="tbe-difficulty__refs">' . esc_html( str_replace( '-', '–', implode( ' · ', TBE_Difficulties::refs( $d ) ) ) ) . '</p></li>';
}

/** /difficulties/: the filters and the difficulties under their first kind. */
function tbe_view_difficulties( array $get ): string {
	$filter   = tbe_difficulties_query( $get );
	$found    = TBE_Difficulties::filter( $filter );
	$filtered = (bool) array_filter( $filter, 'strlen' );
	$out      = '<div class="tbe-reader tbe-hub tbe-evidence tbe-difficulties"><h1 class="tbe-title">' . esc_html__( 'Biblical difficulties', 'tbe-child' ) . '</h1>'
		. '<p class="tbe-title-sub">' . esc_html__( 'Where two passages do not seem to agree', 'tbe-child' ) . '</p>'
		. '<p>' . esc_html__( 'Each page sets the passages side by side in the ESV. It then gives the ways in which they have been harmonised, the answers of critical scholars, and what the manuscripts have. Both sides are put as those who hold them would put them. The assessment at the end is the judgement of this site.', 'tbe-child' ) . '</p>'
		. tbe_difficulties_form( $filter );

	$out .= '<section aria-labelledby="results"><h2 class="tbe-ornament" id="results">' . ( $filtered ? esc_html__( 'Difficulties found', 'tbe-child' ) : esc_html__( 'The difficulties', 'tbe-child' ) ) . '</h2>';
	if ( $filtered ) {
		/* translators: %d: number of difficulties */
		$out .= tbe_evidence_status( $found ? sprintf( _n( '%d difficulty', '%d difficulties', count( $found ), 'tbe-child' ), count( $found ) ) : __( 'No difficulty matches. Try fewer words or another filter', 'tbe-child' ), TBE_Difficulties::url() );
	}
	// Under a chosen kind the list is one group; else each stands once, under the first kind it names.
	foreach ( TBE_Difficulties::kinds() as $kind => [ $name, $what ] ) {
		$group = array_filter( $found, static fn( $d ) => ( '' !== $filter['kind'] ? $filter['kind'] : $d['kinds'][0] ) === $kind );
		if ( $group ) {
			$out .= '<h3 class="tbe-hub__group">' . esc_html( $name ) . '</h3><p class="tbe-muted">' . esc_html( $what ) . '</p><ul class="tbe-evidence__cards">' . implode( '', array_map( 'tbe_difficulty_card', $group ) ) . '</ul>';
		}
	}
	return $out . '</section>' . tbe_evidence_method() . '<h2 class="tbe-ornament" id="related">' . esc_html__( 'Related pages', 'tbe-child' ) . '</h2><ul class="tbe-hub__list"><li><a href="' . esc_url( TBE_Evidence::url() ) . '">' . esc_html__( 'Evidence database', 'tbe-child' ) . '</a></li><li><a href="' . esc_url( TBE_Manuscripts::url() ) . '">' . esc_html__( 'Manuscripts', 'tbe-child' ) . '</a></li><li><a href="' . esc_url( TBE_Gospels::url() ) . '">' . esc_html__( 'Gospel parallels', 'tbe-child' ) . '</a></li></ul></div>';
}

/** A list of answers, each with a name. @param array<int,array{name:string,text:string}> $answers */
function tbe_difficulty_answers( array $answers ): string {
	$out = '';
	foreach ( $answers as $answer ) {
		$out .= '<dt>' . esc_html( (string) $answer['name'] ) . '</dt>' . tbe_hub_text( (string) $answer['text'], 'dd' );
	}
	return '<dl class="tbe-hub__readings">' . $out . '</dl>';
}

/** A difficulty in plain text, ready to quote. */
function tbe_difficulty_summary( array $d ): string {
	$labels = tbe_hub_labels();
	return implode(
		"\n",
		array(
			(string) $d['question'],
			__( 'Passages:', 'tbe-child' ) . ' ' . str_replace( '-', '–', implode( '; ', TBE_Difficulties::refs( $d ) ) ) . '.',
			__( 'Proposed harmonies:', 'tbe-child' ) . ' ' . implode( '; ', array_column( $d['harmonies'], 'name' ) ) . '.',
			__( 'Critical responses:', 'tbe-child' ) . ' ' . implode( '; ', array_column( $d['critics'], 'name' ) ) . '.',
			__( 'Evidence:', 'tbe-child' ) . ' ' . mb_strtolower( $labels['confidence'][ $d['assessment']['confidence'] ] ?? '' ) . '. ' . __( 'Reception:', 'tbe-child' ) . ' ' . mb_strtolower( $labels['reception'][ $d['assessment']['reception'] ] ?? '' ) . '.',
			wp_strip_all_tags( (string) $d['assessment']['text'] ),
			html_entity_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES, 'UTF-8' ) . ', ' . TBE_Difficulties::url( (string) $d['id'] ),
		)
	);
}

/** /difficulties/{id}/. */
function tbe_view_difficulty( array $d ): string {
	$items = '';
	foreach ( $d['passages'] as $row ) {
		$items .= '<li id="' . esc_attr( tbe_evidence_anchor( (string) $row['ref'] ) ) . '">' . tbe_hub_passage( (string) $row['ref'] ) . tbe_hub_text( (string) $row['note'] ) . '</li>';
	}
	$body = '<h2 class="tbe-ornament" id="passages">' . esc_html__( 'The passages', 'tbe-child' ) . '</h2><ul class="tbe-difficulty__passages">' . $items . '</ul>'
		. '<h2 class="tbe-ornament" id="harmonies">' . esc_html__( 'Proposed harmonies', 'tbe-child' ) . '</h2>' . tbe_difficulty_answers( $d['harmonies'] )
		. '<h2 class="tbe-ornament" id="critics">' . esc_html__( 'Critical responses', 'tbe-child' ) . '</h2>' . tbe_difficulty_answers( $d['critics'] );
	if ( $d['variants'] ) {
		$body .= '<h2 class="tbe-ornament" id="variants">' . esc_html__( 'The manuscripts', 'tbe-child' ) . '</h2>' . tbe_evidence_variants( $d['variants'] );
	}
	$body .= '<h2 class="tbe-ornament" id="assessment">' . esc_html__( 'Our assessment', 'tbe-child' ) . '</h2><div class="tbe-hub__assessment">' . tbe_hub_text( (string) $d['assessment']['text'] ) . '<p>' . tbe_evidence_weight( (array) $d['assessment'] ) . '</p></div>';
	$notes = tbe_hub_notes( array( 'passages' => TBE_Difficulties::refs( $d ) ) );
	if ( '' !== $notes ) {
		$body .= '<h2 class="tbe-ornament" id="notes">' . esc_html__( 'Commentary on these verses', 'tbe-child' ) . '</h2>' . $notes;
	}
	$body .= '<h2 class="tbe-ornament" id="related">' . esc_html__( 'Related difficulties', 'tbe-child' ) . '</h2><ul class="tbe-hub__list">';
	foreach ( array_filter( array_map( array( 'TBE_Difficulties', 'get' ), (array) $d['related'] ) ) as $other ) {
		$body .= '<li><a href="' . esc_url( TBE_Difficulties::url( (string) $other['id'] ) ) . '">' . esc_html( (string) $other['title'] ) . '</a> <span class="tbe-muted">' . esc_html( (string) $other['question'] ) . '</span></li>';
	}
	$body .= '</ul><h2 class="tbe-ornament" id="summary">' . esc_html__( 'Summary to quote', 'tbe-child' ) . '</h2><div class="tbe-evidence__summary"><p id="tbe-evidence-summary">' . nl2br( esc_html( tbe_difficulty_summary( $d ) ), false ) . '</p>'
		. '<p class="tbe-evidence__copy" hidden><button type="button" class="tbe-btn" data-tbe-copy="tbe-evidence-summary" data-done="' . esc_attr__( 'Copied', 'tbe-child' ) . '" data-failed="' . esc_attr__( 'Not copied. Select the text and copy it.', 'tbe-child' ) . '">' . esc_html__( 'Copy the summary', 'tbe-child' ) . '</button> <span role="status"></span></p></div>'
		. '<h2 class="tbe-ornament" id="sources">' . esc_html__( 'Sources', 'tbe-child' ) . '</h2>' . tbe_hub_sources( (array) $d['sources'] );

	$chips = '';
	foreach ( (array) $d['kinds'] as $kind ) {
		$chips .= '<a href="' . esc_url( add_query_arg( 'kind', $kind, TBE_Difficulties::url() ) ) . '#results">' . esc_html( TBE_Difficulties::kinds()[ $kind ][0] ) . '</a>';
	}
	$pages = array();
	foreach ( TBE_Difficulties::all() as $id => $each ) {
		$pages[ (string) $id ] = array( TBE_Difficulties::url( (string) $id ), (string) $each['title'] );
	}
	return '<div class="tbe-reader tbe-hub tbe-hub--study tbe-evidence tbe-difficulty"><p class="tbe-eyebrow tbe-center"><a href="' . esc_url( TBE_Difficulties::url() ) . '">' . esc_html__( 'Biblical difficulties', 'tbe-child' ) . '</a></p>'
		. '<h1 class="tbe-title">' . esc_html( (string) $d['title'] ) . '</h1><p class="tbe-title-sub">' . esc_html( (string) $d['question'] ) . '</p><div class="tbe-chips tbe-evidence__subjects">' . $chips . '</div>'
		. tbe_hub_contents( $body ) . $body . tbe_hub_pager( $pages, (string) $d['id'], __( 'Difficulties', 'tbe-child' ) )
		. tbe_hub_citation( (string) $d['title'], TBE_Difficulties::url( (string) $d['id'] ), (string) $d['updated'] ) . '</div>';
}

/** The difficulties part of the search page's studies. @param string[] $terms */
function tbe_difficulties_search_items( array $terms ): string {
	$items = '';
	foreach ( $terms ? TBE_Difficulties::all() : array() as $id => $d ) {
		if ( tbe_evidence_matches( $terms, TBE_Difficulties::text( $d ) ) ) {
			$items .= '<li><a class="tbe-hit__ref" href="' . esc_url( TBE_Difficulties::url( (string) $id ) ) . '">' . esc_html( (string) $d['title'] ) . '</a> <span class="tbe-muted">' . esc_html__( 'Difficulties', 'tbe-child' ) . '</span><br><span class="tbe-hit__text">' . tbe_highlight( (string) $d['summary'], $terms ) . '</span></li>';
		}
	}
	return $items;
}
