<?php
/**
 * The evidence database (0.10.65): propositions at /evidence/, each with a page of its own, /evidence/{id}/, that
 * sorts the passages of the Bible into those that support it, those that qualify it and those that appear to
 * conflict with it. It gives the Hebrew and Greek words, the variants, the ways it has been read, an assessment
 * and a short summary to cite.
 *
 * Data: data/evidence/propositions.json; its sources are those of data/hubs/sources.json. The text of a passage is
 * read from the bundled ESV when the page is drawn. tools/test_evidence.php checks every quotation and link.
 * The filters are GET fields (inc/filters.php); the canonical address of a filtered list is /evidence/.
 *
 * @package tbe-child
 */

defined( 'ABSPATH' ) || exit;

final class TBE_Evidence {

	/** @return array<string,array> Every proposition by id, in the order of the file. */
	public static function all(): array {
		static $all = null;
		if ( null === $all ) {
			$file = TBE_DIR . '/data/evidence/propositions.json';
			$read = is_readable( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions
			$all  = is_array( $read ) ? array_column( (array) ( $read['propositions'] ?? array() ), null, 'id' ) : array();
		}
		return $all;
	}

	public static function get( string $id ): ?array {
		return self::all()[ $id ] ?? null;
	}

	public static function url( string $id = '', string $anchor = '' ): string {
		return home_url( '/evidence/' . ( '' !== $id ? $id . '/' : '' ) . ( '' !== $anchor ? '#' . $anchor : '' ) );
	}

	/** The three sides, in the order they are shown: id => [heading, what it means]. */
	public static function sides(): array {
		return array(
			'supports'  => array( __( 'Supports it', 'tbe-child' ), __( 'The passage says it, or takes it for granted.', 'tbe-child' ) ),
			'qualifies' => array( __( 'Qualifies it', 'tbe-child' ), __( 'The passage limits it, or can be read in more than one way.', 'tbe-child' ) ),
			'conflicts' => array( __( 'Appears to conflict', 'tbe-child' ), __( 'Read by itself, the passage says something else.', 'tbe-child' ) ),
		);
	}

	/** @return string[] The passages on one side. */
	public static function refs( array $proposition, string $side = '' ): array {
		return array_column( array_filter( $proposition['evidence'], static fn( $row ) => '' === $side || $side === $row['side'] ), 'ref' );
	}

	/** @return array<string,array> The propositions that read a chapter, by id. */
	public static function for_chapter( string $book, int $chapter ): array {
		static $index = null;
		if ( null === $index ) {
			$index = array();
			foreach ( self::all() as $id => $proposition ) {
				foreach ( self::refs( $proposition ) as $ref ) {
					$p = TBE_Bible::parse_reference( $ref );
					if ( $p ) {
						$index[ $p['book'] . ':' . $p['chapter'] ][ $id ] = $proposition;
					}
				}
			}
		}
		return $index[ $book . ':' . $chapter ] ?? array();
	}

	/** @return array<string,array> The propositions that bear on a question: "christology#claim" or "saviourism/ransom". */
	public static function for_question( string $key ): array {
		return array_filter( self::all(), static fn( $p ) => in_array( $key, (array) $p['questions'], true ) );
	}

	/**
	 * The propositions that pass every filter.
	 *
	 * @param array{q:string,subject:string,book:string,evidence:string,reception:string} $filter
	 * @return array<string,array>
	 */
	public static function filter( array $filter ): array {
		$terms = tbe_search_terms( $filter['q'] );
		return array_filter(
			self::all(),
			static fn( array $p ): bool => ( '' === $filter['subject'] || in_array( $filter['subject'], $p['subjects'], true ) )
				&& ( '' === $filter['book'] || in_array( $filter['book'], tbe_evidence_books( self::refs( $p ) ), true ) )
				&& ( '' === $filter['evidence'] || $filter['evidence'] === $p['assessment']['confidence'] )
				&& ( '' === $filter['reception'] || $filter['reception'] === $p['assessment']['reception'] )
				&& tbe_evidence_matches( $terms, $p['title'] . ' ' . $p['statement'] . ' ' . $p['summary'] . ' ' . wp_strip_all_tags( implode( ' ', array_merge( array_column( $p['evidence'], 'note' ), $p['language'], array_column( $p['variants'], 'note' ), array_column( $p['readings'], 'text' ), array( $p['assessment']['text'] ) ) ) ) )
		);
	}
}

/** Whether a text holds every search term. @param string[] $terms */
function tbe_evidence_matches( array $terms, string $text ): bool {
	return ! array_filter( $terms, static fn( $term ) => ! preg_match( tbe_term_pattern( $term ), $text ) );
}

/** The books that references stand in. @param string[] $refs @return string[] */
function tbe_evidence_books( array $refs ): array {
	$books = array();
	foreach ( $refs as $ref ) {
		$p = TBE_Bible::parse_reference( (string) $ref );
		if ( $p ) {
			$books[ $p['book'] ] = $p['book'];
		}
	}
	return array_values( $books );
}

/** Subject names by id, for a filter: those of $used, in the order of Theological Studies. @param string[] $used */
function tbe_evidence_subjects( array $used ): array {
	$out = array();
	foreach ( TBE_Theology::all() as $id => $subject ) {
		if ( in_array( (string) $id, $used, true ) ) {
			$out[ (string) $id ] = (string) $subject['name'];
		}
	}
	return $out;
}

/** The filters in the address, each held to the values the form offers. Shared with the questions index. */
function tbe_evidence_query( array $get ): array {
	$labels = tbe_hub_labels();
	return array(
		'q'         => tbe_filter_value( $get, 'q' ),
		'subject'   => tbe_filter_choice( $get, 'subject', array_keys( TBE_Theology::all() ) ),
		'book'      => tbe_filter_choice( $get, 'book', array_keys( TBE_Bible::books() ) ),
		'evidence'  => tbe_filter_choice( $get, 'evidence', array_keys( $labels['confidence'] ) ),
		'reception' => tbe_filter_choice( $get, 'reception', array_keys( $labels['reception'] ) ),
	);
}

/**
 * The filter form of the evidence database and of the questions index.
 *
 * @param string[] $subjects The subjects that occur in the list.
 * @param string[] $books    The books that occur in it.
 */
function tbe_evidence_form( array $filter, string $label, string $action, string $button, array $subjects, array $books ): string {
	$labels = tbe_hub_labels();
	$names  = array();
	foreach ( TBE_Bible::books() as $slug => $book ) {
		if ( in_array( (string) $slug, $books, true ) ) {
			$names[ (string) $slug ] = (string) $book['name'];
		}
	}
	return tbe_filter_form(
		$label,
		$action,
		tbe_filter_search( 'tbe-ev-q', __( 'Words', 'tbe-child' ), $filter['q'] )
			. tbe_filter_select( 'tbe-ev-subject', 'subject', __( 'Subject', 'tbe-child' ), array( '' => __( 'Every subject', 'tbe-child' ) ) + tbe_evidence_subjects( $subjects ), $filter['subject'] )
			. tbe_filter_select( 'tbe-ev-book', 'book', __( 'Reads a passage in', 'tbe-child' ), array( '' => __( 'Any book', 'tbe-child' ) ) + $names, $filter['book'] )
			. tbe_filter_select( 'tbe-ev-evidence', 'evidence', __( 'Evidence', 'tbe-child' ), array( '' => __( 'Any', 'tbe-child' ) ) + $labels['confidence'], $filter['evidence'] )
			. tbe_filter_select( 'tbe-ev-reception', 'reception', __( 'Reception', 'tbe-child' ), array( '' => __( 'Any', 'tbe-child' ) ) + $labels['reception'], $filter['reception'] ),
		$button
	);
}

/** How many were found, and the link that clears the filters. */
function tbe_evidence_status( string $count, string $url ): string {
	return '<p class="tbe-center tbe-muted" role="status">' . esc_html( $count ) . '. <a href="' . esc_url( $url ) . '">' . esc_html__( 'Clear the filters', 'tbe-child' ) . '</a></p>';
}

/** The two labels of an assessment in one line. */
function tbe_evidence_weight( array $assessment ): string {
	$labels = tbe_hub_labels();
	return '<span class="tbe-evidence__weight"><span>' . esc_html__( 'Evidence:', 'tbe-child' ) . ' <strong>' . esc_html( $labels['confidence'][ $assessment['confidence'] ] ?? '' ) . '</strong></span> <span>' . esc_html__( 'Reception:', 'tbe-child' ) . ' <strong>' . esc_html( $labels['reception'][ $assessment['reception'] ] ?? '' ) . '</strong></span></span>';
}

/** What the two labels mean, for the foot of both lists. */
function tbe_evidence_method(): string {
	return '<h2 class="tbe-ornament" id="method">' . esc_html__( 'What the labels mean', 'tbe-child' ) . '</h2>'
		. '<p>' . esc_html__( 'Evidence says how well the texts bear out the answer or proposition as it is worded. Reception says how widely it is held. They are kept apart because a view can be popular and poorly supported, or well supported and little known.', 'tbe-child' ) . '</p>'
		. '<dl class="tbe-evidence__key"><dt>' . esc_html__( 'Established', 'tbe-child' ) . '</dt><dd>' . esc_html__( 'The texts say it, and there is little serious dispute that they do.', 'tbe-child' ) . '</dd>'
		. '<dt>' . esc_html__( 'Probable', 'tbe-child' ) . '</dt><dd>' . esc_html__( 'It is the best reading of the evidence, and another remains possible.', 'tbe-child' ) . '</dd>'
		. '<dt>' . esc_html__( 'Disputed', 'tbe-child' ) . '</dt><dd>' . esc_html__( 'The texts pull in more than one direction, and careful readers disagree.', 'tbe-child' ) . '</dd>'
		. '<dt>' . esc_html__( 'Uncertain', 'tbe-child' ) . '</dt><dd>' . esc_html__( 'There is too little evidence to say.', 'tbe-child' ) . '</dd></dl>'
		. '<p>' . esc_html__( 'The labels are the judgement of this site. The passages are given so that you can weigh them for yourself.', 'tbe-child' ) . '</p>';
}

/** One proposition in the list. */
function tbe_evidence_card( array $p ): string {
	$counts = '';
	foreach ( TBE_Evidence::sides() as $side => [ $label ] ) {
		$n       = count( TBE_Evidence::refs( $p, $side ) );
		$counts .= $n ? '<span class="tbe-evidence__count tbe-evidence__count--' . esc_attr( $side ) . '">' . esc_html( $label ) . ' <strong>' . (int) $n . '</strong></span>' : '';
	}
	return '<li class="tbe-evidence__card"><h4><a href="' . esc_url( TBE_Evidence::url( (string) $p['id'] ) ) . '">' . esc_html( (string) $p['statement'] ) . '</a></h4><p class="tbe-evidence__counts">' . $counts . '</p><p>' . tbe_evidence_weight( (array) $p['assessment'] ) . '</p></li>';
}

/** /evidence/: the filters and the propositions under their first subject. */
function tbe_view_evidence( array $get ): string {
	$filter   = tbe_evidence_query( $get );
	$all      = TBE_Evidence::all();
	$found    = TBE_Evidence::filter( $filter );
	$filtered = (bool) array_filter( $filter, 'strlen' );
	$subjects = array_merge( array(), ...array_values( array_column( $all, 'subjects' ) ) );
	$books    = tbe_evidence_books( array_merge( array(), ...array_values( array_map( static fn( $p ) => TBE_Evidence::refs( $p ), $all ) ) ) );
	$out      = '<div class="tbe-reader tbe-hub tbe-evidence"><h1 class="tbe-title">' . esc_html__( 'Evidence database', 'tbe-child' ) . '</h1>'
		. '<p class="tbe-title-sub">' . esc_html__( 'What the texts say for a proposition, and what they say against it', 'tbe-child' ) . '</p>'
		. '<p>' . esc_html__( 'Each entry is one proposition about the Bible. Its page gives the passages that support it, those that qualify it and those that appear to conflict with it, all from the ESV, with the Hebrew and Greek, the variants in the manuscripts and the ways it has been read.', 'tbe-child' ) . '</p>'
		. tbe_evidence_form( $filter, __( 'Evidence database', 'tbe-child' ), TBE_Evidence::url(), __( 'Show propositions', 'tbe-child' ), $subjects, $books );

	$out .= '<section aria-labelledby="results"><h2 class="tbe-ornament" id="results">' . ( $filtered ? esc_html__( 'Propositions found', 'tbe-child' ) : esc_html__( 'The propositions', 'tbe-child' ) ) . '</h2>';
	if ( $filtered ) {
		/* translators: %d: number of propositions */
		$out .= tbe_evidence_status( $found ? sprintf( _n( '%d proposition', '%d propositions', count( $found ), 'tbe-child' ), count( $found ) ) : __( 'No proposition matches. Try fewer words or another filter', 'tbe-child' ), TBE_Evidence::url() );
	}
	// Under a chosen subject the list is one group; else each stands once, under the first subject it names.
	$groups = array();
	foreach ( $found as $p ) {
		$groups[ '' !== $filter['subject'] ? $filter['subject'] : (string) $p['subjects'][0] ][] = $p;
	}
	foreach ( tbe_evidence_subjects( array_keys( $groups ) ) as $id => $name ) {
		$out .= '<h3 class="tbe-hub__group">' . esc_html( $name ) . '</h3><ul class="tbe-evidence__cards">' . implode( '', array_map( 'tbe_evidence_card', $groups[ $id ] ) ) . '</ul>';
	}
	$out .= '</section>' . tbe_evidence_method();
	return $out . '<h2 class="tbe-ornament" id="related">' . esc_html__( 'Related pages', 'tbe-child' ) . '</h2><ul class="tbe-hub__list"><li><a href="' . esc_url( TBE_Questions::url() ) . '">' . esc_html__( 'Questions index', 'tbe-child' ) . '</a> <span class="tbe-muted">' . esc_html__( 'Every question the studies answer', 'tbe-child' ) . '</span></li><li><a href="' . esc_url( TBE_Theology::url() ) . '">' . esc_html__( 'Theological Studies', 'tbe-child' ) . '</a></li></ul></div>';
}

/** The place of a passage on its page: "Exodus 24:9-11" is #exodus-24-9. */
function tbe_evidence_anchor( string $ref ): string {
	$p = TBE_Bible::parse_reference( $ref );
	return $p ? $p['book'] . '-' . $p['chapter'] . '-' . $p['vstart'] : '';
}

/** The passages of one side, each quoted with its note. */
function tbe_evidence_side( array $p, string $side, string $heading, string $meaning ): string {
	$items = '';
	foreach ( $p['evidence'] as $row ) {
		if ( $side === $row['side'] ) {
			$items .= '<li id="' . esc_attr( tbe_evidence_anchor( (string) $row['ref'] ) ) . '">' . tbe_hub_passage( (string) $row['ref'] ) . tbe_hub_text( (string) $row['note'] ) . '</li>';
		}
	}
	return '' === $items ? '' : '<section class="tbe-evidence__side tbe-evidence__side--' . esc_attr( $side ) . '"><h3>' . esc_html( $heading ) . '</h3><p class="tbe-muted">' . esc_html( $meaning ) . '</p><ul>' . $items . '</ul></section>';
}

/** The variants that bear on a proposition, with a link to the manuscripts page where there is one. */
function tbe_evidence_variants( array $variants ): string {
	$items = '';
	foreach ( $variants as $variant ) {
		$ref    = str_replace( '-', '–', (string) $variant['ref'] );
		$place  = TBE_Bible::parse_reference( (string) $variant['ref'] );
		$url    = '' !== $variant['passage'] ? TBE_Manuscripts::url( (string) $variant['passage'] ) : ( $place ? TBE_Bible::url( $place['book'], $place['chapter'], $place['vstart'] ? $place['vstart'] : null ) : '' );
		$items .= '<dt>' . ( '' !== $url ? '<a href="' . esc_url( $url ) . '">' . esc_html( $ref ) . '</a>' : esc_html( $ref ) ) . ( '' !== $variant['passage'] ? ' <span class="tbe-muted">' . esc_html__( 'Manuscripts', 'tbe-child' ) . '</span>' : '' ) . '</dt>' . tbe_hub_text( (string) $variant['note'], 'dd' );
	}
	return '' === $items ? '' : '<dl class="tbe-hub__readings">' . $items . '</dl>';
}

/** A proposition in plain text, ready to quote: the statement, the passages, the assessment and the address. */
function tbe_evidence_summary( array $p ): string {
	$labels = tbe_hub_labels();
	$lines  = array( (string) $p['statement'] );
	foreach ( TBE_Evidence::sides() as $side => [ $heading ] ) {
		$refs = TBE_Evidence::refs( $p, $side );
		if ( $refs ) {
			$lines[] = $heading . ': ' . str_replace( '-', '–', implode( '; ', $refs ) ) . '.';
		}
	}
	$lines[] = __( 'Evidence:', 'tbe-child' ) . ' ' . mb_strtolower( $labels['confidence'][ $p['assessment']['confidence'] ] ?? '' ) . '. ' . __( 'Reception:', 'tbe-child' ) . ' ' . mb_strtolower( $labels['reception'][ $p['assessment']['reception'] ] ?? '' ) . '.';
	$lines[] = wp_strip_all_tags( (string) $p['assessment']['text'] );
	$lines[] = html_entity_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES, 'UTF-8' ) . ', ' . TBE_Evidence::url( (string) $p['id'] );
	return implode( "\n", $lines );
}

/** The items of a list of propositions. @param array<int|string,array> $propositions */
function tbe_evidence_items( array $propositions ): string {
	return implode( '', array_map( static fn( $p ) => '<li><a href="' . esc_url( TBE_Evidence::url( (string) $p['id'] ) ) . '">' . esc_html( (string) $p['statement'] ) . '</a> <span class="tbe-muted">' . esc_html__( 'Evidence', 'tbe-child' ) . '</span></li>', $propositions ) );
}

/** /evidence/{id}/. */
function tbe_view_evidence_page( array $p ): string {
	$body = '<h2 class="tbe-ornament" id="passages">' . esc_html__( 'The passages', 'tbe-child' ) . '</h2>';
	foreach ( TBE_Evidence::sides() as $side => [ $heading, $meaning ] ) {
		$body .= tbe_evidence_side( $p, $side, $heading, $meaning );
	}
	$body .= '<h2 class="tbe-ornament" id="words">' . esc_html__( 'The words', 'tbe-child' ) . '</h2>' . tbe_hub_paras( (array) $p['language'] )
		. ( $p['words'] ? tbe_hub_words( array_map( static fn( $n ) => array( (string) $n, '' ), $p['words'] ) ) : '' );
	if ( $p['variants'] ) {
		$body .= '<h2 class="tbe-ornament" id="variants">' . esc_html__( 'The manuscripts', 'tbe-child' ) . '</h2>' . tbe_evidence_variants( $p['variants'] );
	}
	$body .= '<h2 class="tbe-ornament" id="readings">' . esc_html__( 'How it has been read', 'tbe-child' ) . '</h2><dl class="tbe-hub__readings">';
	foreach ( (array) $p['readings'] as $reading ) {
		$body .= '<dt>' . esc_html( (string) $reading['name'] ) . '</dt>' . tbe_hub_text( (string) $reading['text'], 'dd' );
	}
	$body .= '</dl><h2 class="tbe-ornament" id="assessment">' . esc_html__( 'Our assessment', 'tbe-child' ) . '</h2><div class="tbe-hub__assessment">' . tbe_hub_text( (string) $p['assessment']['text'] ) . '<p>' . tbe_evidence_weight( (array) $p['assessment'] ) . '</p></div>';

	$notes = tbe_hub_notes( array( 'passages' => TBE_Evidence::refs( $p ) ) );
	if ( '' !== $notes ) {
		$body .= '<h2 class="tbe-ornament" id="notes">' . esc_html__( 'Commentary on these verses', 'tbe-child' ) . '</h2>' . $notes;
	}
	$related = '';
	foreach ( (array) $p['questions'] as $key ) {
		$question = TBE_Questions::get( (string) $key );
		$related .= $question ? '<li><a href="' . esc_url( $question['url'] ) . '">' . esc_html( $question['question'] ) . '</a> <span class="tbe-muted">' . esc_html( $question['where'] ) . '</span></li>' : '';
	}
	$body .= '<h2 class="tbe-ornament" id="related">' . esc_html__( 'Related questions and propositions', 'tbe-child' ) . '</h2><ul class="tbe-hub__list">' . $related . tbe_evidence_items( array_filter( array_map( array( 'TBE_Evidence', 'get' ), (array) $p['related'] ) ) ) . '</ul>';
	$body .= '<h2 class="tbe-ornament" id="summary">' . esc_html__( 'Summary to quote', 'tbe-child' ) . '</h2><div class="tbe-evidence__summary"><p id="tbe-evidence-summary">' . nl2br( esc_html( tbe_evidence_summary( $p ) ), false ) . '</p>'
		. '<p class="tbe-evidence__copy" hidden><button type="button" class="tbe-btn" data-tbe-copy="tbe-evidence-summary" data-done="' . esc_attr__( 'Copied', 'tbe-child' ) . '" data-failed="' . esc_attr__( 'Not copied. Select the text and copy it.', 'tbe-child' ) . '">' . esc_html__( 'Copy the summary', 'tbe-child' ) . '</button> <span role="status"></span></p></div>';
	$body .= '<h2 class="tbe-ornament" id="sources">' . esc_html__( 'Sources', 'tbe-child' ) . '</h2>' . tbe_hub_sources( (array) $p['sources'] );

	$chips = '';
	foreach ( tbe_evidence_subjects( (array) $p['subjects'] ) as $id => $name ) {
		$chips .= '<a href="' . esc_url( add_query_arg( 'subject', $id, TBE_Evidence::url() ) ) . '#results">' . esc_html( $name ) . '</a>';
	}
	$pages = array();
	foreach ( TBE_Evidence::all() as $id => $each ) {
		$pages[ (string) $id ] = array( TBE_Evidence::url( (string) $id ), (string) $each['title'] );
	}
	return '<div class="tbe-reader tbe-hub tbe-hub--study tbe-evidence"><p class="tbe-eyebrow tbe-center"><a href="' . esc_url( TBE_Evidence::url() ) . '">' . esc_html__( 'Evidence database', 'tbe-child' ) . '</a></p>'
		. '<h1 class="tbe-title">' . esc_html( (string) $p['title'] ) . '</h1><p class="tbe-title-sub">' . esc_html( (string) $p['statement'] ) . '</p><div class="tbe-chips tbe-evidence__subjects">' . $chips . '</div>'
		. tbe_hub_contents( $body ) . $body . tbe_hub_pager( $pages, (string) $p['id'], __( 'Propositions', 'tbe-child' ) )
		. tbe_hub_citation( (string) $p['title'], TBE_Evidence::url( (string) $p['id'] ), (string) $p['updated'] ) . '</div>';
}
