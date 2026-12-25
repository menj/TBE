<?php
/**
 * The Messianic prophecies (0.10.71): passages of the Old Testament that have been read of a coming Messiah, at
 * /prophecies/, each with a page of its own, /prophecies/{id}/. A page gives the passage in its own setting, what
 * the New Testament does with it, the Jewish, Christian, Muslim and critical readings, the text and its
 * translation, an assessment and the sources.
 *
 * Data: data/prophecies/prophecies.json; its sources are those of data/hubs/sources.json. The text of a passage is
 * read from the bundled ESV when the page is drawn. tools/test_prophecies.php checks every quotation and link. The
 * filters are GET fields (inc/filters.php); a filtered list has the canonical address /prophecies/.
 *
 * @package tbe-child
 */

defined( 'ABSPATH' ) || exit;

final class TBE_Prophecies {

	/** @return array<string,array> Every prophecy by id, in the order of the file. */
	public static function all(): array {
		static $all = null;
		if ( null === $all ) {
			$file = TBE_DIR . '/data/prophecies/prophecies.json';
			$read = is_readable( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions
			$all  = is_array( $read ) ? array_column( (array) ( $read['prophecies'] ?? array() ), null, 'id' ) : array();
		}
		return $all;
	}

	public static function get( string $id ): ?array {
		return self::all()[ $id ] ?? null;
	}

	public static function url( string $id = '' ): string {
		return home_url( '/prophecies/' . ( '' !== $id ? $id . '/' : '' ) );
	}

	/** What the New Testament does with a passage: id => [name, what it means]. */
	public static function uses(): array {
		return array(
			'fulfilled' => array( __( 'Said to be fulfilled', 'tbe-child' ), __( 'A New Testament writer quotes the passage and says that it was fulfilled in Jesus or in his story.', 'tbe-child' ) ),
			'applied'   => array( __( 'Applied to Jesus', 'tbe-child' ), __( 'The New Testament quotes the passage or takes it up for Jesus, and does not say that it was fulfilled.', 'tbe-child' ) ),
			'later'     => array( __( 'Read so later', 'tbe-child' ), __( 'The New Testament does not quote the passage of Jesus. Later readers took it so.', 'tbe-child' ) ),
		);
	}

	/** @return string[] The passages of a prophecy. */
	public static function refs( array $prophecy ): array {
		return array_column( $prophecy['passages'], 'ref' );
	}

	/** @return array<string,array> The prophecies that read a chapter, by id. */
	public static function for_chapter( string $book, int $chapter ): array {
		static $index = null;
		if ( null === $index ) {
			$index = array();
			foreach ( self::all() as $id => $prophecy ) {
				foreach ( self::refs( $prophecy ) as $ref ) {
					$p = TBE_Bible::parse_reference( $ref );
					if ( $p ) {
						$index[ $p['book'] . ':' . $p['chapter'] ][ $id ] = $prophecy;
					}
				}
			}
		}
		return $index[ $book . ':' . $chapter ] ?? array();
	}

	/** Every word of a prophecy that a search looks through. */
	public static function text( array $p ): string {
		return wp_strip_all_tags( implode( ' ', array_merge( array( $p['title'], $p['question'], $p['summary'], $p['nt'], $p['text'], $p['assessment']['text'] ), $p['context'], array_column( $p['passages'], 'note' ), array_column( $p['readings'], 'name' ), array_column( $p['readings'], 'text' ) ) ) );
	}

	/**
	 * The prophecies that pass every filter.
	 *
	 * @param array{q:string,use:string,book:string,evidence:string,reception:string} $filter
	 * @return array<string,array>
	 */
	public static function filter( array $filter ): array {
		$terms = tbe_search_terms( $filter['q'] );
		return array_filter(
			self::all(),
			static fn( array $p ): bool => ( '' === $filter['use'] || $filter['use'] === $p['use'] )
				&& ( '' === $filter['book'] || in_array( $filter['book'], tbe_evidence_books( self::refs( $p ) ), true ) )
				&& ( '' === $filter['evidence'] || $filter['evidence'] === $p['assessment']['confidence'] )
				&& ( '' === $filter['reception'] || $filter['reception'] === $p['assessment']['reception'] )
				&& tbe_evidence_matches( $terms, self::text( $p ) )
		);
	}
}

/** The filters in the address, each held to the values the form offers. */
function tbe_prophecies_query( array $get ): array {
	$labels = tbe_hub_labels();
	return array(
		'q'         => tbe_filter_value( $get, 'q' ),
		'use'       => tbe_filter_choice( $get, 'use', array_keys( TBE_Prophecies::uses() ) ),
		'book'      => tbe_filter_choice( $get, 'book', array_keys( TBE_Bible::books() ) ),
		'evidence'  => tbe_filter_choice( $get, 'evidence', array_keys( $labels['confidence'] ) ),
		'reception' => tbe_filter_choice( $get, 'reception', array_keys( $labels['reception'] ) ),
	);
}

/** The filter form. */
function tbe_prophecies_form( array $filter ): string {
	$labels = tbe_hub_labels();
	$used   = tbe_evidence_books( array_merge( array(), ...array_values( array_map( array( 'TBE_Prophecies', 'refs' ), TBE_Prophecies::all() ) ) ) );
	$books  = array();
	foreach ( TBE_Bible::books() as $slug => $book ) {
		if ( in_array( (string) $slug, $used, true ) ) {
			$books[ (string) $slug ] = (string) $book['name'];
		}
	}
	return tbe_filter_form(
		__( 'Messianic prophecies', 'tbe-child' ),
		TBE_Prophecies::url(),
		tbe_filter_search( 'tbe-pr-q', __( 'Words', 'tbe-child' ), $filter['q'] )
			. tbe_filter_select( 'tbe-pr-use', 'use', __( 'In the New Testament', 'tbe-child' ), array( '' => __( 'Any use', 'tbe-child' ) ) + array_map( static fn( $u ) => $u[0], TBE_Prophecies::uses() ), $filter['use'] )
			. tbe_filter_select( 'tbe-pr-book', 'book', __( 'Reads a passage in', 'tbe-child' ), array( '' => __( 'Any book', 'tbe-child' ) ) + $books, $filter['book'] )
			. tbe_filter_select( 'tbe-pr-evidence', 'evidence', __( 'Evidence', 'tbe-child' ), array( '' => __( 'Any', 'tbe-child' ) ) + $labels['confidence'], $filter['evidence'] )
			. tbe_filter_select( 'tbe-pr-reception', 'reception', __( 'Reception', 'tbe-child' ), array( '' => __( 'Any', 'tbe-child' ) ) + $labels['reception'], $filter['reception'] ),
		__( 'Show prophecies', 'tbe-child' )
	);
}

/** One prophecy in the list. */
function tbe_prophecy_card( array $p ): string {
	return '<li class="tbe-evidence__card"><h4><a href="' . esc_url( TBE_Prophecies::url( (string) $p['id'] ) ) . '">' . esc_html( (string) $p['title'] ) . '</a></h4>'
		. '<p>' . esc_html( (string) $p['question'] ) . '</p><p class="tbe-difficulty__refs">' . esc_html( str_replace( '-', '–', implode( ' · ', TBE_Prophecies::refs( $p ) ) ) ) . '</p></li>';
}

/** /prophecies/: the filters and the prophecies under what the New Testament does with them. */
function tbe_view_prophecies( array $get ): string {
	$filter   = tbe_prophecies_query( $get );
	$found    = TBE_Prophecies::filter( $filter );
	$filtered = (bool) array_filter( $filter, 'strlen' );
	$out      = '<div class="tbe-reader tbe-hub tbe-evidence tbe-difficulties"><h1 class="tbe-title">' . esc_html__( 'Messianic prophecies', 'tbe-child' ) . '</h1>'
		. '<p class="tbe-title-sub">' . esc_html__( 'What each passage says in its own place, and how it was read later', 'tbe-child' ) . '</p>'
		. '<p>' . esc_html__( 'These passages of the Old Testament have been read of a coming Messiah. Each page begins with the passage in its own time. It then says what the New Testament does with it, and how Jewish, Christian, Muslim and critical readers understand it, where they have written on it. The assessment at the end is the judgement of this site.', 'tbe-child' ) . '</p>'
		. '<p>' . esc_html__( 'In the Hebrew Bible the anointed one, in Hebrew the messiah, is a king or a priest in office, and once a foreign king, Cyrus. The hope for one last anointed king grew after the kingdom of David had fallen.', 'tbe-child' ) . '</p>'
		. tbe_prophecies_form( $filter );

	$out .= '<section aria-labelledby="results"><h2 class="tbe-ornament" id="results">' . ( $filtered ? esc_html__( 'Prophecies found', 'tbe-child' ) : esc_html__( 'The passages', 'tbe-child' ) ) . '</h2>';
	if ( $filtered ) {
		/* translators: %d: number of prophecies */
		$out .= tbe_evidence_status( $found ? sprintf( _n( '%d prophecy', '%d prophecies', count( $found ), 'tbe-child' ), count( $found ) ) : __( 'No prophecy matches. Try fewer words or another filter', 'tbe-child' ), TBE_Prophecies::url() );
	}
	foreach ( TBE_Prophecies::uses() as $use => [ $name, $what ] ) {
		$group = array_filter( $found, static fn( $p ) => $use === $p['use'] );
		if ( $group ) {
			$out .= '<h3 class="tbe-hub__group">' . esc_html( $name ) . '</h3><p class="tbe-muted">' . esc_html( $what ) . '</p><ul class="tbe-evidence__cards">' . implode( '', array_map( 'tbe_prophecy_card', $group ) ) . '</ul>';
		}
	}
	return $out . '</section>' . tbe_evidence_method() . '<h2 class="tbe-ornament" id="related">' . esc_html__( 'Related pages', 'tbe-child' ) . '</h2><ul class="tbe-hub__list"><li><a href="' . esc_url( TBE_Theology::url( 'prophetology' ) ) . '">' . esc_html__( 'Prophetology', 'tbe-child' ) . '</a></li><li><a href="' . esc_url( TBE_Theology::url( 'christology' ) ) . '">' . esc_html__( 'Christology', 'tbe-child' ) . '</a></li><li><a href="' . esc_url( TBE_Difficulties::url() ) . '">' . esc_html__( 'Biblical difficulties', 'tbe-child' ) . '</a></li></ul></div>';
}

/** A prophecy in plain text, ready to quote. */
function tbe_prophecy_summary( array $p ): string {
	$labels = tbe_hub_labels();
	return implode(
		"\n",
		array(
			(string) $p['question'],
			__( 'Passages:', 'tbe-child' ) . ' ' . str_replace( '-', '–', implode( '; ', TBE_Prophecies::refs( $p ) ) ) . '.',
			__( 'In the New Testament:', 'tbe-child' ) . ' ' . mb_strtolower( TBE_Prophecies::uses()[ $p['use'] ][0] ) . '.',
			__( 'Readings:', 'tbe-child' ) . ' ' . implode( '; ', array_column( $p['readings'], 'name' ) ) . '.',
			__( 'Evidence:', 'tbe-child' ) . ' ' . mb_strtolower( $labels['confidence'][ $p['assessment']['confidence'] ] ?? '' ) . '. ' . __( 'Reception:', 'tbe-child' ) . ' ' . mb_strtolower( $labels['reception'][ $p['assessment']['reception'] ] ?? '' ) . '.',
			wp_strip_all_tags( (string) $p['assessment']['text'] ),
			html_entity_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES, 'UTF-8' ) . ', ' . TBE_Prophecies::url( (string) $p['id'] ),
		)
	);
}

/** /prophecies/{id}/. */
function tbe_view_prophecy( array $p ): string {
	$items = '';
	foreach ( $p['passages'] as $row ) {
		$items .= '<li id="' . esc_attr( tbe_evidence_anchor( (string) $row['ref'] ) ) . '">' . tbe_hub_passage( (string) $row['ref'] ) . tbe_hub_text( (string) $row['note'] ) . '</li>';
	}
	$body = '<h2 class="tbe-ornament" id="passages">' . esc_html__( 'The passages', 'tbe-child' ) . '</h2><ul class="tbe-difficulty__passages">' . $items . '</ul>'
		. '<h2 class="tbe-ornament" id="setting">' . esc_html__( 'In its own setting', 'tbe-child' ) . '</h2>' . implode( '', array_map( 'tbe_hub_text', $p['context'] ) )
		. '<h2 class="tbe-ornament" id="use">' . esc_html__( 'In the New Testament', 'tbe-child' ) . '</h2>' . tbe_hub_text( (string) $p['nt'] )
		. '<h2 class="tbe-ornament" id="readings">' . esc_html__( 'How it has been read', 'tbe-child' ) . '</h2>' . tbe_difficulty_answers( $p['readings'] );
	if ( '' !== $p['text'] || $p['variants'] ) {
		$body .= '<h2 class="tbe-ornament" id="text">' . esc_html__( 'The text and its translation', 'tbe-child' ) . '</h2>' . ( '' !== $p['text'] ? tbe_hub_text( (string) $p['text'] ) : '' ) . tbe_evidence_variants( $p['variants'] );
	}
	$body .= '<h2 class="tbe-ornament" id="assessment">' . esc_html__( 'Our assessment', 'tbe-child' ) . '</h2><div class="tbe-hub__assessment">' . tbe_hub_text( (string) $p['assessment']['text'] ) . '<p>' . tbe_evidence_weight( (array) $p['assessment'] ) . '</p></div>';
	$notes = tbe_hub_notes( array( 'passages' => TBE_Prophecies::refs( $p ) ) );
	if ( '' !== $notes ) {
		$body .= '<h2 class="tbe-ornament" id="notes">' . esc_html__( 'Commentary on these verses', 'tbe-child' ) . '</h2>' . $notes;
	}
	if ( $p['studies'] ) {
		$body .= '<h2 class="tbe-ornament" id="studies">' . esc_html__( 'Studies', 'tbe-child' ) . '</h2><ul class="tbe-hub__list">' . tbe_hub_related_items( $p['studies'] ) . '</ul>';
	}
	$body .= '<h2 class="tbe-ornament" id="related">' . esc_html__( 'Related prophecies', 'tbe-child' ) . '</h2><ul class="tbe-hub__list">';
	foreach ( array_filter( array_map( array( 'TBE_Prophecies', 'get' ), (array) $p['related'] ) ) as $other ) {
		$body .= '<li><a href="' . esc_url( TBE_Prophecies::url( (string) $other['id'] ) ) . '">' . esc_html( (string) $other['title'] ) . '</a> <span class="tbe-muted">' . esc_html( (string) $other['question'] ) . '</span></li>';
	}
	$body .= '</ul><h2 class="tbe-ornament" id="summary">' . esc_html__( 'Summary to quote', 'tbe-child' ) . '</h2><div class="tbe-evidence__summary"><p id="tbe-evidence-summary">' . nl2br( esc_html( tbe_prophecy_summary( $p ) ), false ) . '</p>'
		. '<p class="tbe-evidence__copy" hidden><button type="button" class="tbe-btn" data-tbe-copy="tbe-evidence-summary" data-done="' . esc_attr__( 'Copied', 'tbe-child' ) . '" data-failed="' . esc_attr__( 'Not copied. Select the text and copy it.', 'tbe-child' ) . '">' . esc_html__( 'Copy the summary', 'tbe-child' ) . '</button> <span role="status"></span></p></div>'
		. '<h2 class="tbe-ornament" id="sources">' . esc_html__( 'Sources', 'tbe-child' ) . '</h2>' . tbe_hub_sources( (array) $p['sources'] );

	$pages = array();
	foreach ( TBE_Prophecies::all() as $id => $each ) {
		$pages[ (string) $id ] = array( TBE_Prophecies::url( (string) $id ), (string) $each['title'] );
	}
	return '<div class="tbe-reader tbe-hub tbe-hub--study tbe-evidence tbe-difficulty"><p class="tbe-eyebrow tbe-center"><a href="' . esc_url( TBE_Prophecies::url() ) . '">' . esc_html__( 'Messianic prophecies', 'tbe-child' ) . '</a></p>'
		. '<h1 class="tbe-title">' . esc_html( (string) $p['title'] ) . '</h1><p class="tbe-title-sub">' . esc_html( (string) $p['question'] ) . '</p>'
		. '<div class="tbe-chips tbe-evidence__subjects"><a href="' . esc_url( add_query_arg( 'use', $p['use'], TBE_Prophecies::url() ) ) . '#results">' . esc_html( TBE_Prophecies::uses()[ $p['use'] ][0] ) . '</a></div>'
		. tbe_hub_contents( $body ) . $body . tbe_hub_pager( $pages, (string) $p['id'], __( 'Messianic prophecies', 'tbe-child' ) )
		. tbe_hub_citation( (string) $p['title'], TBE_Prophecies::url( (string) $p['id'] ), (string) $p['updated'] ) . '</div>';
}

/** The prophecies part of the search page's studies. @param string[] $terms */
function tbe_prophecies_search_items( array $terms ): string {
	$items = '';
	foreach ( $terms ? TBE_Prophecies::all() : array() as $id => $p ) {
		if ( tbe_evidence_matches( $terms, TBE_Prophecies::text( $p ) ) ) {
			$items .= '<li><a class="tbe-hit__ref" href="' . esc_url( TBE_Prophecies::url( (string) $id ) ) . '">' . esc_html( (string) $p['title'] ) . '</a> <span class="tbe-muted">' . esc_html__( 'Prophecies', 'tbe-child' ) . '</span><br><span class="tbe-hit__text">' . tbe_highlight( (string) $p['summary'], $terms ) . '</span></li>';
		}
	}
	return $items;
}
