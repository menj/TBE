<?php
/**
 * The Biblical encyclopedia, /encyclopedia/ (0.10.68): the people, places, peoples, feasts and other names of the
 * Bible from A to Z, each with its verses, its Hebrew and Greek, and its family, beside the site's own subjects,
 * studies, books and glossary terms.
 *
 * Data: data/encyclopedia/, built by tools/build_encyclopedia.py, which gives the format and says what is left out;
 * descriptions.json is written by hand.
 *
 * @package tbe-child
 */

defined( 'ABSPATH' ) || exit;

/** An entry with fewer verses than this, and no description, is left out of search engines and the sitemap. */
const TBE_ENCYCLOPEDIA_MIN = 5;

final class TBE_Encyclopedia {

	public static function url( string $slug = '' ): string {
		return home_url( '/encyclopedia/' . ( '' !== $slug ? $slug . '/' : '' ) );
	}

	private static function read( string $path ): array {
		static $cache = array();
		if ( ! isset( $cache[ $path ] ) ) {
			$file           = TBE_DIR . '/data/encyclopedia/' . $path . '.json';
			$data           = is_readable( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions
			$cache[ $path ] = is_array( $data ) ? $data : array();
		}
		return $cache[ $path ];
	}

	/** Every entry by name: slug, name, kind, number of verses, first verse ("genesis 5 3"), other names. */
	public static function index(): array {
		return self::read( 'index' );
	}

	/** The row of the index for an entry. */
	public static function row( string $slug ): ?array {
		static $rows = null;
		$rows        = $rows ?? array_column( self::index(), null, 0 );
		return $rows[ $slug ] ?? null;
	}

	public static function entry( string $slug ): ?array {
		$entry = preg_match( '/^[a-z][a-z0-9-]*$/', $slug ) ? ( self::read( $slug[0] )[ $slug ] ?? null ) : null;
		return $entry ? array( 'slug' => $slug ) + $entry : null;
	}

	/** What the hand-written descriptions say of an entry, or ''. */
	public static function description( string $slug ): string {
		return (string) ( self::read( 'descriptions' )[ $slug ] ?? '' );
	}

	/** Whether search engines should have the entry: it has a description or enough verses to be worth a page. */
	public static function listed( array $row ): bool {
		return $row[3] >= TBE_ENCYCLOPEDIA_MIN || '' !== self::description( (string) $row[0] );
	}

	/** A name as it stands in an address, as tools/build_encyclopedia.py makes it. */
	public static function slug( string $name ): string {
		return trim( (string) preg_replace( '/[^a-z0-9]+/', '-', str_replace( "'", '', strtolower( $name ) ) ), '-' );
	}

	/** The rows that share a name, under it or as another name: the address of the name alone lists them. */
	public static function sharing( string $slug ): array {
		return array_values( array_filter( self::index(), static fn( $row ) => in_array( $slug, array_map( array( self::class, 'slug' ), array_merge( array( $row[1] ), $row[5] ) ), true ) ) );
	}

	/** The names in a verse. @return array[] Rows of the index. */
	public static function in_verse( string $book, int $chapter, int $verse ): array {
		return array_values( array_filter( array_map( array( self::class, 'row' ), (array) ( self::read( 'verses/' . $book )[ $chapter . '.' . $verse ] ?? array() ) ) ) );
	}

	/** The rows whose name, or another name, starts with the words or holds them; the closest first. */
	public static function search( string $query, string $kind = '' ): array {
		$word = TBE_Concordance::fold( str_replace( '-', ' ', $query ) );
		$out  = array( array(), array(), array() );
		foreach ( self::index() as $row ) {
			if ( '' !== $kind && $row[2] !== $kind ) {
				continue;
			}
			if ( '' === $word ) {
				$out[0][] = $row;
				continue;
			}
			$best = 9;
			foreach ( array_merge( array( $row[1] ), $row[5] ) as $i => $name ) {
				$name = TBE_Concordance::fold( str_replace( '-', ' ', (string) $name ) );
				if ( $name === $word ) {
					$best = min( $best, $i ? 1 : 0 );
				} elseif ( mb_strlen( $word ) > 2 && preg_match( '/(?<!\p{L})' . preg_quote( $word, '/' ) . '/u', $name ) ) {
					$best = min( $best, 2 );
				}
			}
			if ( $best < 9 ) {
				$out[ $best ][] = $row;
			}
		}
		if ( '' !== $word ) {
			foreach ( $out as &$group ) {
				usort( $group, static fn( $a, $b ) => $b[3] <=> $a[3] );
			}
		}
		return array_merge( ...$out );
	}

	/** @return array<string,string> What an entry is, by kind. */
	public static function kinds(): array {
		return array(
			'man'      => __( 'Man', 'tbe-child' ),
			'woman'    => __( 'Woman', 'tbe-child' ),
			'group'    => __( 'People or group', 'tbe-child' ),
			'place'    => __( 'Place', 'tbe-child' ),
			'being'    => __( 'God, angel or spirit', 'tbe-child' ),
			'time'     => __( 'Month or feast', 'tbe-child' ),
			'title'    => __( 'Title or byname', 'tbe-child' ),
			'music'    => __( 'Word of worship or music', 'tbe-child' ),
			'star'     => __( 'Star or constellation', 'tbe-child' ),
			'language' => __( 'Language', 'tbe-child' ),
			'other'    => __( 'Thing or word', 'tbe-child' ),
		);
	}
}

/** The first verse of a row as a label. */
function tbe_encyclopedia_first( array $row ): string {
	[ $book, $chapter, $verse ] = explode( ' ', (string) $row[4] );
	return TBE_Bible::label( $book, (int) $chapter, (int) $verse );
}

/** A row in a few words: "Man, Exodus 4:14, 333 verses". */
function tbe_encyclopedia_about( array $row ): string {
	$kind = TBE_Encyclopedia::kinds()[ $row[2] ] ?? '';
	/* translators: 1: kind, such as Man, 2: first verse, 3: number of verses */
	return 1 === $row[3] ? $kind . ', ' . tbe_encyclopedia_first( $row ) : sprintf( __( '%1$s, %2$s and on, %3$s verses', 'tbe-child' ), $kind, tbe_encyclopedia_first( $row ), number_format_i18n( $row[3] ) );
}

/** The site's own pages that have a place in an A to Z: [title, address, what it is]. */
function tbe_encyclopedia_subjects(): array {
	static $out = null;
	if ( null !== $out ) {
		return $out;
	}
	$out = array();
	foreach ( TBE_Theology::sections() as $id => $section ) {
		$out[] = array( (string) $section['name'], TBE_Theology::url( (string) $id ), __( 'Subject', 'tbe-child' ) );
	}
	foreach ( TBE_Hubs::all() as $id => $hub ) {
		$out[] = array( (string) $hub['name'], TBE_Hubs::url( (string) $id ), __( 'Subject', 'tbe-child' ) );
	}
	foreach ( TBE_Hubs::parents() as $hub => $parent ) {
		foreach ( TBE_Hubs::topics( (string) $hub ) as $id => $topic ) {
			/* translators: %s: subject the study belongs to */
			$out[] = array( (string) $topic['title'], TBE_Hubs::url( (string) $hub, (string) $id ), sprintf( __( 'Study, %s', 'tbe-child' ), (string) $parent['name'] ) );
		}
	}
	foreach ( TBE_Bible::books() as $slug => $book ) {
		$out[] = array( (string) $book['name'], TBE_Bible::url( (string) $slug ), __( 'Book of the Bible', 'tbe-child' ) );
	}
	foreach ( tbe_glossary_terms() as $term ) {
		$out[] = array( (string) $term['title'], (string) $term['url'], __( 'Glossary', 'tbe-child' ) );
	}
	return $out;
}

/** The letter a title is filed under; "The" does not count, nor a number before a book. */
function tbe_encyclopedia_letter( string $title ): string {
	$title = strtolower( remove_accents( $title ) );
	return preg_match( '/[a-z]/', (string) preg_replace( '/^(the|a|an) /', '', $title ), $m ) ? $m[0] : '';
}

/** The alphabet, the current letter marked. */
function tbe_encyclopedia_letters( string $current = '' ): string {
	$has = array();
	foreach ( TBE_Encyclopedia::index() as $row ) {
		$has[ $row[0][0] ] = true;
	}
	foreach ( tbe_encyclopedia_subjects() as $subject ) {
		$has[ tbe_encyclopedia_letter( $subject[0] ) ] = true;
	}
	$out = '';
	foreach ( range( 'a', 'z' ) as $letter ) {
		$out .= '<li>' . ( isset( $has[ $letter ] ) ? '<a href="' . esc_url( TBE_Encyclopedia::url( $letter ) ) . '"' . ( $letter === $current ? ' aria-current="page"' : '' ) . '>' . strtoupper( $letter ) . '</a>' : '<span class="tbe-muted">' . strtoupper( $letter ) . '</span>' ) . '</li>';
	}
	return '<nav aria-label="' . esc_attr__( 'Letters', 'tbe-child' ) . '"><ul class="tbe-study__az">' . $out . '</ul></nav>';
}

/** A list of entries and of the site's pages. */
function tbe_encyclopedia_list( array $rows, array $subjects = array() ): string {
	$items = array();
	foreach ( $rows as $row ) {
		$items[] = array( $row[1], TBE_Encyclopedia::url( $row[0] ), tbe_encyclopedia_about( $row ) );
	}
	$items = array_merge( $items, $subjects );
	if ( $subjects ) {
		usort( $items, static fn( $a, $b ) => strcasecmp( (string) preg_replace( '/^The /', '', $a[0] ), (string) preg_replace( '/^The /', '', $b[0] ) ) );
	}
	$out = '';
	foreach ( $items as [ $title, $url, $about ] ) {
		$out .= '<li><a href="' . esc_url( $url ) . '">' . esc_html( $title ) . '</a> <span class="tbe-muted">' . esc_html( $about ) . '</span></li>';
	}
	return '' === $out ? '' : '<ul class="tbe-study__list">' . $out . '</ul>';
}

/** The search box, with the kind of name. */
function tbe_encyclopedia_form( string $query, string $kind ): string {
	return tbe_filter_form(
		__( 'Search the encyclopedia', 'tbe-child' ),
		TBE_Encyclopedia::url(),
		tbe_filter_search( 'tbe-enc-q', __( 'Name of a person, place or subject', 'tbe-child' ), $query )
			. tbe_filter_select( 'tbe-enc-k', 'k', __( 'Kind', 'tbe-child' ), array( '' => __( 'All', 'tbe-child' ) ) + TBE_Encyclopedia::kinds(), $kind ),
		__( 'Search', 'tbe-child' )
	);
}

/** /encyclopedia/ */
function tbe_view_encyclopedia( array $get ): string {
	$query = tbe_filter_value( $get, 'q' );
	$kind  = tbe_filter_choice( $get, 'k', array_keys( TBE_Encyclopedia::kinds() ) );
	$out   = '<div class="tbe-reader tbe-study tbe-encyclopedia"><h1 class="tbe-title">' . esc_html__( 'Biblical Encyclopedia', 'tbe-child' ) . '</h1>';
	$out  .= '<p class="tbe-center tbe-muted">' . esc_html( sprintf( /* translators: %s: number of names */ __( '%s people, places, peoples and feasts of the Bible, with every verse that names them, beside the subjects, studies and books of this site.', 'tbe-child' ), number_format_i18n( count( TBE_Encyclopedia::index() ) ) ) ) . '</p>';
	$out  .= tbe_encyclopedia_form( $query, $kind ) . tbe_encyclopedia_letters() . '<div id="results">';
	if ( '' === $query && '' === $kind ) {
		$most = TBE_Encyclopedia::index();
		usort( $most, static fn( $a, $b ) => $b[3] <=> $a[3] );
		foreach ( array(
			__( 'People', 'tbe-child' )                   => array( 'man', 'woman' ),
			__( 'Places', 'tbe-child' )                   => array( 'place' ),
			__( 'Peoples and groups', 'tbe-child' )       => array( 'group' ),
			__( 'Feasts and months', 'tbe-child' )        => array( 'time' ),
			__( 'Gods, angels and spirits', 'tbe-child' ) => array( 'being' ),
		) as $label => $kinds ) {
			$rows  = array_slice( array_values( array_filter( $most, static fn( $row ) => in_array( $row[2], $kinds, true ) ) ), 0, 12 );
			$chips = '';
			foreach ( $rows as $row ) {
				$chips .= '<li><a href="' . esc_url( TBE_Encyclopedia::url( $row[0] ) ) . '">' . esc_html( $row[1] ) . '</a></li>';
			}
			$all  = 'man' === $kinds[0] ? '' : ' <a class="tbe-study__more" href="' . esc_url( add_query_arg( 'k', $kinds[0], TBE_Encyclopedia::url() ) . '#results' ) . '">' . esc_html__( 'All', 'tbe-child' ) . '<span class="screen-reader-text">: ' . esc_html( $label ) . '</span></a>';
			$out .= '<section><h2 class="tbe-study__sub">' . esc_html( $label ) . $all . '</h2><ul class="tbe-study__chips">' . $chips . '</ul></section>';
		}
		$out .= '<p class="tbe-muted">' . wp_kses_post( sprintf( /* translators: 1: link to the index of commentary, 2: link to the glossary */ __( 'The notes on each passage are in the %1$s, and terms of study in the %2$s.', 'tbe-child' ), '<a href="' . esc_url( home_url( '/bible/index/' ) ) . '">' . esc_html__( 'index of commentary', 'tbe-child' ) . '</a>', '<a href="' . esc_url( home_url( '/glossary/' ) ) . '">' . esc_html__( 'glossary', 'tbe-child' ) . '</a>' ) ) . '</p>';
		return $out . '</div>' . tbe_encyclopedia_credit() . '</div>';
	}
	$rows     = TBE_Encyclopedia::search( $query, $kind );
	$terms    = array_map( 'tbe_term_pattern', tbe_search_terms( $query ) );
	$subjects = '' === $kind && $terms ? array_values( array_filter( tbe_encyclopedia_subjects(), static fn( $s ) => tbe_search_fits( $s[0], $terms ) ) ) : array();
	$total    = count( $rows );
	$pages    = max( 1, (int) ceil( $total / 100 ) );
	$page     = min( $pages, max( 1, (int) tbe_filter_value( $get, 'pg' ) ) );
	$out     .= '<p class="tbe-muted" role="status">' . esc_html( sprintf( /* translators: %s: number of names */ _n( '%s name', '%s names', $total, 'tbe-child' ), number_format_i18n( $total ) ) ) . '</p>';
	if ( $total ) {
		$out .= tbe_encyclopedia_list( array_slice( $rows, ( $page - 1 ) * 100, 100 ) ) . tbe_pager(
			TBE_Encyclopedia::url(),
			array_filter(
				array(
					'q' => $query,
					'k' => $kind,
				),
				'strlen'
			),
			$page,
			$pages
		);
	}
	if ( $subjects ) {
		$out .= '<h2 class="tbe-ornament">' . esc_html__( 'On this site', 'tbe-child' ) . '</h2>' . tbe_encyclopedia_list( array(), array_slice( $subjects, 0, 40 ) );
	}
	return $out . '</div>' . tbe_encyclopedia_credit() . '</div>';
}

/** /encyclopedia/{letter}/ */
function tbe_view_encyclopedia_letter( string $letter ): string {
	$rows     = array_values( array_filter( TBE_Encyclopedia::index(), static fn( $row ) => $row[0][0] === $letter ) );
	$subjects = array_values( array_filter( tbe_encyclopedia_subjects(), static fn( $s ) => tbe_encyclopedia_letter( $s[0] ) === $letter ) );
	return '<div class="tbe-reader tbe-study tbe-encyclopedia">' . tbe_encyclopedia_eyebrow() . '<h1 class="tbe-title">' . strtoupper( $letter ) . '</h1>' . tbe_encyclopedia_letters( $letter )
		. '<p class="tbe-muted">' . esc_html( sprintf( /* translators: %s: number of entries */ _n( '%s entry', '%s entries', count( $rows ) + count( $subjects ), 'tbe-child' ), number_format_i18n( count( $rows ) + count( $subjects ) ) ) ) . '</p>'
		. tbe_encyclopedia_list( $rows, $subjects ) . tbe_encyclopedia_credit() . '</div>';
}

/** /encyclopedia/{name}/ for a name that several share. */
function tbe_view_encyclopedia_name( string $name, array $rows ): string {
	return '<div class="tbe-reader tbe-study tbe-encyclopedia">' . tbe_encyclopedia_eyebrow() . '<h1 class="tbe-title">' . esc_html( $name ) . '</h1>'
		. '<p class="tbe-center tbe-muted">' . esc_html( sprintf( /* translators: 1: number of entries, 2: name */ _n( '%1$s entry has the name %2$s.', '%1$s entries share the name %2$s. The verse is the first that names each.', count( $rows ), 'tbe-child' ), number_format_i18n( count( $rows ) ), $name ) ) . '</p>'
		. '<ul class="tbe-study__list tbe-study__list--one">' . implode( '', array_map( 'tbe_encyclopedia_who', $rows ) ) . '</ul>' . tbe_encyclopedia_credit() . '</div>';
}

/** An entry in a list of people of one name: who it is, by its description or its parents. */
function tbe_encyclopedia_who( array $row ): string {
	$text = TBE_Encyclopedia::description( (string) $row[0] );
	if ( '' === $text ) {
		$entry   = TBE_Encyclopedia::entry( (string) $row[0] );
		$parents = array_map( static fn( $slug ) => (string) ( TBE_Encyclopedia::row( (string) $slug )[1] ?? '' ), (array) ( $entry['parents'] ?? array() ) );
		/* translators: %s: one or two names */
		$text = $parents ? sprintf( __( 'Child of %s.', 'tbe-child' ), implode( __( ' and ', 'tbe-child' ), array_slice( $parents, 0, 2 ) ) ) : '';
	}
	return '<li><a href="' . esc_url( TBE_Encyclopedia::url( (string) $row[0] ) ) . '">' . esc_html( $row[1] ) . '</a> <span class="tbe-muted">' . esc_html( tbe_encyclopedia_about( $row ) ) . '</span>' . ( '' !== $text ? '<p>' . esc_html( $text ) . '</p>' : '' ) . '</li>';
}

/** The name that rows found by an address share, as it is spelled. */
function tbe_encyclopedia_shared_name( string $slug, array $rows ): string {
	foreach ( $rows as $row ) {
		foreach ( array_merge( array( $row[1] ), $row[5] ) as $name ) {
			if ( TBE_Encyclopedia::slug( (string) $name ) === $slug ) {
				return (string) $name;
			}
		}
	}
	return '';
}

function tbe_encyclopedia_eyebrow(): string {
	return '<p class="tbe-eyebrow tbe-center"><a href="' . esc_url( TBE_Encyclopedia::url() ) . '">' . esc_html__( 'Biblical Encyclopedia', 'tbe-child' ) . '</a></p>';
}

/** Links to other entries. @param string[] $slugs */
function tbe_encyclopedia_people( array $slugs ): string {
	$links = array();
	foreach ( $slugs as $slug ) {
		$row     = TBE_Encyclopedia::row( (string) $slug );
		$links[] = $row ? '<a href="' . esc_url( TBE_Encyclopedia::url( $row[0] ) ) . '">' . esc_html( $row[1] ) . '</a>' : '';
	}
	return implode( ', ', array_filter( $links ) );
}

/** One sentence made from the data, for an entry without a description. */
function tbe_encyclopedia_sentence( array $entry, array $row ): string {
	$kinds = array(
		'man'      => __( 'A man named', 'tbe-child' ),
		'woman'    => __( 'A woman named', 'tbe-child' ),
		'group'    => __( 'A people or group named', 'tbe-child' ),
		'place'    => __( 'A place named', 'tbe-child' ),
		'being'    => __( 'A god, angel or spirit named', 'tbe-child' ),
		'time'     => __( 'A month or feast named', 'tbe-child' ),
		'title'    => __( 'A title used', 'tbe-child' ),
		'music'    => __( 'A word of worship or music used', 'tbe-child' ),
		'star'     => __( 'A star or constellation named', 'tbe-child' ),
		'language' => __( 'A language named', 'tbe-child' ),
		'other'    => __( 'Named', 'tbe-child' ),
	);
	$books = count( $entry['r'] );
	if ( 1 === $row[3] ) {
		/* translators: 1: "A man named", 2: verse */
		return sprintf( __( '%1$s once in the Bible, in %2$s.', 'tbe-child' ), $kinds[ $row[2] ], tbe_encyclopedia_first( $row ) );
	}
	return 1 === $books
		/* translators: 1: "A man named", 2: number of verses, 3: book, 4: first verse */
		? sprintf( __( '%1$s in %2$s verses of %3$s, first in %4$s.', 'tbe-child' ), $kinds[ $row[2] ], number_format_i18n( $row[3] ), TBE_Bible::book( (string) array_key_first( $entry['r'] ) )['name'], tbe_encyclopedia_first( $row ) )
		/* translators: 1: "A man named", 2: number of verses, 3: number of books, 4: first verse */
		: sprintf( __( '%1$s in %2$s verses of %3$s books, first in %4$s.', 'tbe-child' ), $kinds[ $row[2] ], number_format_i18n( $row[3] ), number_format_i18n( $books ), tbe_encyclopedia_first( $row ) );
}

/** The verses of an entry, book by book; a book with many is folded. */
function tbe_encyclopedia_verses( array $entry ): string {
	$out = '';
	foreach ( $entry['r'] as $slug => $at ) {
		$links = array();
		foreach ( explode( ' ', $at ) as $place ) {
			[ $c, $v ] = array_map( 'intval', explode( '.', $place ) );
			$links[]   = '<a href="' . esc_url( TBE_Bible::url( (string) $slug, $c, $v ) ) . '">' . $c . ':' . $v . '</a>';
		}
		$out .= '<details class="tbe-study__book"' . ( count( $links ) <= 12 || 1 === count( $entry['r'] ) ? ' open' : '' ) . '><summary>' . esc_html( TBE_Bible::book( (string) $slug )['name'] ) . ' <span class="tbe-muted">' . esc_html( number_format_i18n( count( $links ) ) ) . '</span></summary><p class="tbe-lex__refs">' . implode( ', ', $links ) . '</p></details>';
	}
	return $out;
}

/** /encyclopedia/{entry}/ */
function tbe_view_encyclopedia_entry( array $entry ): string {
	$slug = (string) $entry['slug'];
	$row  = TBE_Encyclopedia::row( $slug );
	$name = (string) $entry['n'];
	$text = TBE_Encyclopedia::description( $slug );
	$out  = '<div class="tbe-reader tbe-study tbe-encyclopedia">' . tbe_encyclopedia_eyebrow() . '<h1 class="tbe-title">' . esc_html( $name ) . '</h1>';
	$out .= '<p class="tbe-title-sub">' . esc_html( TBE_Encyclopedia::kinds()[ $entry['k'] ] . ( isset( $entry['t'] ) ? ' · ' . sprintf( /* translators: %s: name of the tribe */ __( 'tribe of %s', 'tbe-child' ), $entry['t'] ) : '' ) ) . '</p>';
	$out .= '' !== $text ? tbe_linkify_references( '<p class="tbe-study__lead">' . esc_html( $text ) . '</p>' ) : '<p class="tbe-study__lead">' . esc_html( tbe_encyclopedia_sentence( $entry, $row ) ) . '</p>';

	$facts = array();
	if ( ! empty( $entry['a'] ) ) {
		$facts[ __( 'Also called', 'tbe-child' ) ] = esc_html( implode( ', ', $entry['a'] ) );
	}
	$parents = (array) ( $entry['parents'] ?? array() );
	$named   = array_merge(
		array(
			'parents'  => __( 'Parents', 'tbe-child' ),
			'from'     => __( 'Descended from', 'tbe-child' ),
			'siblings' => __( 'Brothers and sisters', 'tbe-child' ),
			'partners' => __( 'Husband or wife', 'tbe-child' ),
			'children' => __( 'Children', 'tbe-child' ),
		),
		// Two men can stand as fathers, where the genealogies differ.
		1 === count( $parents ) || 2 === count( array_filter( $parents, static fn( $p ) => 'man' === ( TBE_Encyclopedia::row( (string) $p )[2] ?? '' ) ) ) ? array( 'parents' => __( 'Child of', 'tbe-child' ) ) : array()
	);
	foreach ( $named as $key => $label ) {
		if ( ! empty( $entry[ $key ] ) ) {
			$facts[ $label ] = tbe_encyclopedia_people( $entry[ $key ] );
		}
	}
	if ( $facts ) {
		$out .= '<dl class="tbe-study__about">';
		foreach ( $facts as $label => $html ) {
			$out .= '<div><dt>' . esc_html( $label ) . '</dt><dd>' . $html . '</dd></div>';
		}
		$out .= '</dl>';
	}

	$out .= tbe_atlas_small( array( 'slug' => $slug ) + $entry ) . tbe_graph_link( 'name', $slug, $name );
	if ( TBE_Genealogy::person( $slug ) ) {
		/* translators: %s: name */
		$out .= '<p><a href="' . esc_url( TBE_Genealogy::url( $slug ) ) . '">' . esc_html( sprintf( __( 'The family of %s: the line back, and the descendants', 'tbe-child' ), $name ) ) . '</a></p>';
	}

	if ( ! empty( $entry['f'] ) ) {
		$out .= '<h2 class="tbe-ornament">' . esc_html__( 'In Hebrew and Greek', 'tbe-child' ) . '</h2><ul class="tbe-lex__list">';
		foreach ( $entry['f'] as [ $num, $word ] ) {
			$url  = TBE_Lexicon::entry( $num ) ? TBE_Lexicon::url( $num ) : '';
			$html = tbe_original( $word, 'H' === $num[0], 'tbe-lex__word' );
			$out .= '<li>' . ( '' !== $url ? '<a href="' . esc_url( $url ) . '">' . $html . '</a>' : $html ) . ' <span class="tbe-muted tbe-lex__num">' . esc_html( $num ) . ( TBE_Concordance::codes( $num ) ? ' · <a href="' . esc_url( TBE_Concordance::url( array( 'q' => $num ) ) . '#results' ) . '">' . esc_html__( 'concordance', 'tbe-child' ) . '<span class="screen-reader-text"> ' . esc_html( $num ) . '</span></a>' : '' ) . '</span></li>';
		}
		$out .= '</ul>';
	}

	$out .= '<h2 class="tbe-ornament">' . esc_html( sprintf( /* translators: %s: number of verses */ _n( '%s verse', '%s verses', $row[3], 'tbe-child' ), number_format_i18n( $row[3] ) ) ) . '</h2>' . tbe_encyclopedia_verses( $entry );

	$others = array_values( array_filter( TBE_Encyclopedia::sharing( TBE_Encyclopedia::slug( $name ) ), static fn( $r ) => $r[0] !== $slug ) );
	if ( $others ) {
		/* translators: %s: name */
		$out .= '<h2 class="tbe-ornament">' . esc_html( sprintf( __( 'Others called %s', 'tbe-child' ), $name ) ) . '</h2>' . tbe_encyclopedia_list( array_slice( $others, 0, 30 ) );
	}
	$pattern = '/(?<!\p{L})' . preg_quote( $name, '/' ) . '(?!\p{L})/u';
	$here    = array_values( array_filter( tbe_encyclopedia_subjects(), static fn( $s ) => (bool) preg_match( $pattern, $s[0] ) ) );
	if ( $here ) {
		$out .= '<h2 class="tbe-ornament">' . esc_html__( 'On this site', 'tbe-child' ) . '</h2>' . tbe_encyclopedia_list( array(), array_slice( $here, 0, 12 ) );
	}
	return $out . tbe_hub_citation( $name, TBE_Encyclopedia::url( $slug ), TBE_ENCYCLOPEDIA_DATE ) . tbe_encyclopedia_credit() . '</div>';
}

/** The day the entries were last built, for citations. */
const TBE_ENCYCLOPEDIA_DATE = '2026-12-24';

/** How the entries are made, and the source. */
function tbe_encyclopedia_credit(): string {
	return '<p class="tbe-muted tbe-lex__credit">' . wp_kses_post(
		sprintf(
			/* translators: 1: link to STEPBible, 2: link to the licence */
			__( 'Names, verses and family links from the Translators Individualised Proper Names by %1$s, based on work at Tyndale House, Cambridge (%2$s), reformatted and corrected here. A family link is shown only where the two names stand close together in the text. Where a tribe, people or land has the name of a person, its verses are counted with the person. Which verses speak of the same person is sometimes a judgement. The descriptions are written for this site.', 'tbe-child' ),
			'<a href="https://www.STEPBible.org" rel="noopener">STEP Bible</a>',
			'<a href="https://creativecommons.org/licenses/by/4.0/" rel="noopener">CC BY 4.0</a>'
		)
	) . '</p>';
}
