<?php
/**
 * The lost books (0.10.72): writings that the Bible and the Qur'an name and that are lost, found again or not
 * identified, on one page at /lost-books/, each at an anchor of its own.
 *
 * Data: data/lost/books.json; its sources are those of data/hubs/sources.json. tools/test_lost_books.php checks
 * every quotation against the bundled ESV and every link. The filters are GET fields (inc/filters.php); a filtered
 * list has the canonical address /lost-books/.
 *
 * @package tbe-child
 */

defined( 'ABSPATH' ) || exit;

final class TBE_Lost {

	/** @return array<string,array> Every writing by id, in the order of the file. */
	public static function all(): array {
		static $all = null;
		if ( null === $all ) {
			$file = TBE_DIR . '/data/lost/books.json';
			$read = is_readable( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions
			$all  = is_array( $read ) ? array_column( (array) ( $read['books'] ?? array() ), null, 'id' ) : array();
		}
		return $all;
	}

	public static function url( string $id = '' ): string {
		return home_url( '/lost-books/' . ( '' !== $id ? '#' . $id : '' ) );
	}

	/** @return array<string,string> The parts of the page, in order. */
	public static function groups(): array {
		return array(
			'early'    => __( 'Early books and songs', 'tbe-child' ),
			'royal'    => __( 'Royal records and registers', 'tbe-child' ),
			'prophets' => __( 'Writings of prophets, singers and kings', 'tbe-child' ),
			'letters'  => __( 'Letters and accounts in the New Testament', 'tbe-child' ),
			'quoted'   => __( 'Quoted in the New Testament', 'tbe-child' ),
			'quran'    => __( 'Named in the Qur’an', 'tbe-child' ),
		);
	}

	/** What is left of a writing: id => [name, what it means]. */
	public static function states(): array {
		return array(
			'lost'      => array( __( 'Lost', 'tbe-child' ), __( 'Nothing of it is known to survive.', 'tbe-child' ) ),
			'quoted'    => array( __( 'Lost but for a quotation', 'tbe-child' ), __( 'Only the words quoted in the Bible are left.', 'tbe-child' ) ),
			'partly'    => array( __( 'Survives in part', 'tbe-child' ), __( 'Pieces survive, or a book that may be part of it.', 'tbe-child' ) ),
			'preserved' => array( __( 'Survives', 'tbe-child' ), __( 'The text is thought to be known.', 'tbe-child' ) ),
			'replaced'  => array( __( 'Written again', 'tbe-child' ), __( 'The first copy was destroyed and a new one was made.', 'tbe-child' ) ),
			'uncertain' => array( __( 'Not identified', 'tbe-child' ), __( 'It may be lost, or it may be a book we have. Readers disagree.', 'tbe-child' ) ),
		);
	}

	/** @return array<string,array> The writings that a chapter names, by id. */
	public static function for_chapter( string $book, int $chapter ): array {
		static $index = null;
		if ( null === $index ) {
			$index = array();
			foreach ( self::all() as $id => $each ) {
				foreach ( $each['refs'] as $ref ) {
					$p = TBE_Bible::parse_reference( (string) $ref );
					if ( $p ) {
						$index[ $p['book'] . ':' . $p['chapter'] ][ $id ] = $each;
					}
				}
			}
		}
		return $index[ $book . ':' . $chapter ] ?? array();
	}

	/** Every word of an entry that a search looks through. */
	public static function text( array $b ): string {
		return wp_strip_all_tags( implode( ' ', array( $b['title'], $b['summary'], $b['text'], $b['identified'], implode( ' ', $b['refs'] ) ) ) );
	}

	/**
	 * The writings that pass every filter.
	 *
	 * @param array{q:string,state:string,book:string} $filter
	 * @return array<string,array>
	 */
	public static function filter( array $filter ): array {
		$terms = tbe_search_terms( $filter['q'] );
		return array_filter(
			self::all(),
			static fn( array $b ): bool => ( '' === $filter['state'] || $filter['state'] === $b['state'] )
				&& ( '' === $filter['book'] || in_array( $filter['book'], tbe_evidence_books( $b['refs'] ), true ) )
				&& tbe_evidence_matches( $terms, self::text( $b ) )
		);
	}
}

/** The filters in the address, each held to the values the form offers. */
function tbe_lost_query( array $get ): array {
	return array(
		'q'     => tbe_filter_value( $get, 'q' ),
		'state' => tbe_filter_choice( $get, 'state', array_keys( TBE_Lost::states() ) ),
		'book'  => tbe_filter_choice( $get, 'book', array_keys( TBE_Bible::books() ) ),
	);
}

/** The filter form. */
function tbe_lost_form( array $filter ): string {
	$used  = tbe_evidence_books( array_merge( array(), ...array_values( array_column( TBE_Lost::all(), 'refs' ) ) ) );
	$books = array();
	foreach ( TBE_Bible::books() as $slug => $book ) {
		if ( in_array( (string) $slug, $used, true ) ) {
			$books[ (string) $slug ] = (string) $book['name'];
		}
	}
	return tbe_filter_form(
		__( 'Lost books', 'tbe-child' ),
		TBE_Lost::url(),
		tbe_filter_search( 'tbe-lb-q', __( 'Words', 'tbe-child' ), $filter['q'] )
			. tbe_filter_select( 'tbe-lb-state', 'state', __( 'What is left of it', 'tbe-child' ), array( '' => __( 'Any', 'tbe-child' ) ) + array_map( static fn( $s ) => $s[0], TBE_Lost::states() ), $filter['state'] )
			. tbe_filter_select( 'tbe-lb-book', 'book', __( 'Named in', 'tbe-child' ), array( '' => __( 'Any book', 'tbe-child' ) ) + $books, $filter['book'] ),
		__( 'Show writings', 'tbe-child' )
	);
}

/** One writing. */
function tbe_lost_entry( array $b ): string {
	$labels = tbe_hub_labels();
	$out    = '<article class="tbe-lost__entry" id="' . esc_attr( (string) $b['id'] ) . '"><h3>' . esc_html( (string) $b['title'] ) . '</h3>'
		. '<p class="tbe-lost__state"><strong>' . esc_html( TBE_Lost::states()[ $b['state'] ][0] ) . '</strong> · ' . esc_html__( 'Evidence:', 'tbe-child' ) . ' ' . esc_html( $labels['confidence'][ $b['confidence'] ] ?? '' ) . '</p>'
		. '<p class="tbe-lost__summary">' . esc_html( (string) $b['summary'] ) . '</p>' . tbe_hub_refs( (array) $b['refs'] );
	if ( '' !== $b['quran'] ) {
		$out .= '<p class="tbe-lost__state">' . esc_html__( 'Qur’an', 'tbe-child' ) . ' ' . esc_html( (string) $b['quran'] ) . '</p>';
	}
	$out .= tbe_hub_text( (string) $b['text'] ) . '<h4>' . esc_html__( 'What it may have been', 'tbe-child' ) . '</h4>' . tbe_hub_text( (string) $b['identified'] );
	if ( '' !== $b['read'] ) {
		$out .= '<p class="tbe-lost__read"><a href="' . esc_url( home_url( (string) $b['read'] ) ) . '">' . esc_html__( 'Read more on this site', 'tbe-child' ) . '<span class="screen-reader-text">: ' . esc_html( (string) $b['title'] ) . '</span></a></p>';
	}
	return $out . '<details class="tbe-lost__sources"><summary>' . esc_html__( 'Sources', 'tbe-child' ) . '<span class="screen-reader-text">: ' . esc_html( (string) $b['title'] ) . '</span></summary>' . tbe_hub_sources( (array) $b['sources'] ) . '</details></article>';
}

/** /lost-books/: the filters and the writings in their groups. */
function tbe_view_lost_books( array $get ): string {
	$filter   = tbe_lost_query( $get );
	$found    = TBE_Lost::filter( $filter );
	$filtered = (bool) array_filter( $filter, 'strlen' );
	$out      = '<div class="tbe-reader tbe-hub tbe-evidence tbe-lost"><h1 class="tbe-title">' . esc_html__( 'Lost books', 'tbe-child' ) . '</h1>'
		. '<p class="tbe-title-sub">' . esc_html__( 'Writings that the Bible and the Qur’an name, and what became of them', 'tbe-child' ) . '</p>'
		. '<p>' . esc_html__( 'The writers of the Bible used other books and named some of them. Paul mentions letters that we do not have. A few lines are quoted as scripture, and no one has found where they come from. This page lists these writings, with what is known of each and what has been proposed.', 'tbe-child' ) . '</p>'
		. '<p>' . esc_html__( 'A book that is named is not always a lost book of scripture. A royal chronicle was a record, not a prophecy. Some of these titles may be other names for books that are in the Bible.', 'tbe-child' ) . '</p>'
		. tbe_lost_form( $filter );

	$out .= '<section aria-labelledby="results"><h2 class="tbe-ornament" id="results">' . ( $filtered ? esc_html__( 'Writings found', 'tbe-child' ) : esc_html__( 'The writings', 'tbe-child' ) ) . '</h2>';
	if ( $filtered ) {
		/* translators: %d: number of writings */
		$out .= tbe_evidence_status( $found ? sprintf( _n( '%d writing', '%d writings', count( $found ), 'tbe-child' ), count( $found ) ) : __( 'No writing matches. Try fewer words or another filter', 'tbe-child' ), TBE_Lost::url() );
	}
	$body = '';
	foreach ( TBE_Lost::groups() as $id => $name ) {
		$group = array_filter( $found, static fn( $b ) => $id === $b['group'] );
		if ( $group ) {
			$body .= '<h2 class="tbe-lost__group" id="group-' . esc_attr( $id ) . '">' . esc_html( $name ) . '</h2>' . implode( '', array_map( 'tbe_lost_entry', $group ) );
		}
	}
	$key = '';
	foreach ( TBE_Lost::states() as [ $name, $what ] ) {
		$key .= '<dt>' . esc_html( $name ) . '</dt><dd>' . esc_html( $what ) . '</dd>';
	}
	return $out . ( $filtered ? '' : tbe_hub_contents( $body ) ) . $body . '</section>'
		. '<h2 class="tbe-ornament" id="states">' . esc_html__( 'What is left', 'tbe-child' ) . '</h2><dl class="tbe-evidence__key">' . $key . '</dl>' . tbe_evidence_method()
		. '<h2 class="tbe-ornament" id="related">' . esc_html__( 'Related pages', 'tbe-child' ) . '</h2><ul class="tbe-hub__list"><li><a href="' . esc_url( tbe_which_bible_url() ) . '">' . esc_html__( 'Which Bible?', 'tbe-child' ) . '</a></li><li><a href="' . esc_url( TBE_Theology::url( 'bibliology' ) ) . '">' . esc_html__( 'Bibliology', 'tbe-child' ) . '</a></li>' . tbe_hub_related_items( array( 'prophetology/scrolls-of-abraham-and-moses' ) ) . '</ul></div>';
}

/** The lost books in the search page's studies. @param string[] $terms */
function tbe_lost_search_items( array $terms ): string {
	$items = '';
	foreach ( $terms ? TBE_Lost::all() : array() as $id => $b ) {
		if ( tbe_evidence_matches( $terms, TBE_Lost::text( $b ) ) ) {
			$items .= '<li><a class="tbe-hit__ref" href="' . esc_url( TBE_Lost::url( (string) $id ) ) . '">' . esc_html( (string) $b['title'] ) . '</a> <span class="tbe-muted">' . esc_html__( 'Lost books', 'tbe-child' ) . '</span><br><span class="tbe-hit__text">' . tbe_highlight( (string) $b['summary'], $terms ) . '</span></li>';
		}
	}
	return $items;
}
