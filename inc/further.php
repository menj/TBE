<?php
/**
 * Further books: books counted as scripture by some churches beyond the 66, read on the site from data/further/.
 * The first are the three books of Meqabyan of the Ethiopian Orthodox Tewahedo canon, in the English translation
 * from Ge'ez made by Wikisource contributors (CC BY-SA 4.0), built by tools/build_meqabyan.py, and Jubilees in
 * R. H. Charles's translation of 1902 (public domain), built by tools/build_jubilees.py (0.10.26). Each file
 * names its source (title, url, credit, short, note, licence, licence_url, translator).
 *
 * A book is readable when data/further/{slug}.json exists and its slug is listed in one of the prepared sections
 * of data/canons.json. It answers at /bible/{slug}/ and /bible/{slug}/{chapter}/, the same addresses as the 66,
 * and the book list links it in its section in place of "Not on the site yet".
 *
 * @package tbe-child
 */

defined( 'ABSPATH' ) || exit;

final class TBE_Further {

	/** A further book by slug, with its chapters, or null. Only slugs listed in data/canons.json are read. */
	public static function book( string $slug ): ?array {
		static $cache = array();
		if ( array_key_exists( $slug, $cache ) ) {
			return $cache[ $slug ];
		}
		$cache[ $slug ] = null;
		if ( ! in_array( $slug, self::listed(), true ) ) {
			return null;
		}
		$file = TBE_DIR . '/data/further/' . $slug . '.json';
		$data = is_readable( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions
		if ( ! is_array( $data ) || empty( $data['chapters'] ) ) {
			return null;
		}
		$data['slug']          = $slug;
		$data['chapters']      = array_values( (array) $data['chapters'] );
		$data['count']         = count( $data['chapters'] );
		return $cache[ $slug ] = $data;
	}

	/** The slugs of every book in the prepared sections of data/canons.json, in their order. @return string[] */
	public static function listed(): array {
		$slugs = array();
		foreach ( TBE_Canon::data()['sections'] as $section ) {
			foreach ( (array) $section['books'] as $book ) {
				$slugs[] = (string) ( $book['slug'] ?? '' );
			}
		}
		return array_values( array_filter( $slugs ) );
	}

	/** The further books on the site, in the order of data/canons.json. @return array<string,array> */
	public static function books(): array {
		$out = array();
		foreach ( self::listed() as $slug ) {
			$book = self::book( $slug );
			if ( $book ) {
				$out[ $slug ] = $book;
			}
		}
		return $out;
	}

	/** One chapter: array{n:int,heading:string,verses:array<int,array{n:int,t:string}>}, or null. */
	public static function chapter( array $book, int $chapter ): ?array {
		return $book['chapters'][ $chapter - 1 ] ?? null;
	}

	/** The canon entry for a book (traditions, language, note). */
	public static function canon( string $slug ): array {
		foreach ( TBE_Canon::data()['sections'] as $section ) {
			foreach ( (array) $section['books'] as $book ) {
				if ( ( $book['slug'] ?? '' ) === $slug ) {
					return $book + array( 'section' => (string) $section['id'] );
				}
			}
		}
		return array();
	}

	/** The chapters before and after, crossing into the next further book of the same section: [ [slug, chapter]|null, ... ]. */
	public static function neighbours( string $slug, int $chapter ): array {
		$section = self::canon( $slug )['section'] ?? '';
		$books   = array_filter( self::books(), static fn( $b ) => ( self::canon( (string) $b['slug'] )['section'] ?? '' ) === $section );
		$slugs   = array_keys( $books );
		$i       = (int) array_search( $slug, $slugs, true );
		$prev    = $chapter > 1 ? array( $slug, $chapter - 1 ) : ( $i > 0 ? array( $slugs[ $i - 1 ], $books[ $slugs[ $i - 1 ] ]['count'] ) : null );
		$next    = $chapter < $books[ $slug ]['count'] ? array( $slug, $chapter + 1 ) : ( isset( $slugs[ $i + 1 ] ) ? array( $slugs[ $i + 1 ], 1 ) : null );
		return array( $prev, $next );
	}

	/** "1 Meqabyan 3", or for a book whose chapters have titles, "Shepherd of Hermas, Mandate 4". */
	public static function label( string $slug, int $chapter = 0 ): string {
		$book = self::book( $slug );
		$name = $book ? (string) $book['name'] : $slug;
		if ( ! $chapter ) {
			return $name;
		}
		$title = $book ? (string) ( self::chapter( $book, $chapter )['title'] ?? '' ) : '';
		return '' !== $title ? $name . ', ' . $title : $name . ' ' . $chapter;
	}
}

/** Where the translation comes from and under which licence, shown on the book page and its first chapter. */
function tbe_further_credit( array $book ): string {
	$src  = (array) ( $book['source'] ?? array() );
	$link = '<a href="' . esc_url( (string) ( $src['url'] ?? '' ) ) . '" rel="noopener">' . esc_html( (string) ( $src['title'] ?? '' ) ) . '</a>';
	if ( '' !== (string) ( $src['licence_url'] ?? '' ) ) {
		$licence = sprintf( /* translators: %s: link to the licence */ __( 'It is shared under %s.', 'tbe-child' ), '<a href="' . esc_url( (string) $src['licence_url'] ) . '" rel="noopener">' . esc_html( (string) ( $src['licence'] ?? '' ) ) . '</a>' );
	} elseif ( 'public domain' === strtolower( (string) ( $src['licence'] ?? '' ) ) ) {
		$licence = __( 'It is in the public domain.', 'tbe-child' );
	} else {
		$licence = esc_html( (string) ( $src['licence'] ?? '' ) ) . '.'; // such as "Used by permission"
	}
	$orig     = (array) ( $book['original'] ?? array() );
	$original = ! $orig ? '' : '<p>' . wp_kses_post(
		sprintf(
			/* translators: 1: language, such as Latin, 2: link to the edition, 3: licence, 4: notes on the text */
			__( '%1$s text: %2$s (%3$s). %4$s', 'tbe-child' ),
			esc_html( (string) $orig['name'] ),
			'<a href="' . esc_url( (string) $orig['url'] ) . '" rel="noopener">' . esc_html( (string) $orig['title'] ) . '</a>',
			esc_html( strtolower( (string) $orig['licence'] ) ),
			esc_html( (string) ( $orig['note'] ?? '' ) )
		)
	) . '</p>';
	return '<aside class="tbe-notice tbe-further__credit"><p>' . wp_kses_post(
		sprintf(
			/* translators: 1: who made the translation, 2: link to the source, 3: the licence sentence, 4: notes on the text */
			__( '%1$s (%2$s). %3$s %4$s', 'tbe-child' ),
			esc_html( (string) ( $src['credit'] ?? '' ) ),
			$link,
			$licence,
			esc_html( trim( (string) ( $src['church'] ?? '' ) . ' ' . (string) ( $src['note'] ?? '' ) ) )
		)
	) . '</p>' . $original . '</aside>';
}

/** The short credit under every other chapter: who made the translation and its licence. */
function tbe_further_credit_line( array $book ): string {
	$src = (array) ( $book['source'] ?? array() );
	return '<p class="tbe-copyright">' . wp_kses_post( sprintf( /* translators: 1: link to the source, 2: licence */ __( 'Translation: %1$s, %2$s.', 'tbe-child' ), '<a href="' . esc_url( (string) ( $src['url'] ?? '' ) ) . '" rel="noopener">' . esc_html( (string) ( $src['short'] ?? $src['title'] ?? '' ) ) . '</a>', esc_html( (string) ( $src['licence'] ?? '' ) ) ) ) . '</p>';
}

function tbe_further_breadcrumb( array $book, int $chapter = 0 ): string {
	$out = '<nav class="tbe-breadcrumb" aria-label="' . esc_attr__( 'Breadcrumb', 'tbe-child' ) . '"><a href="' . esc_url( TBE_Bible::url() ) . '">' . esc_html__( 'Books', 'tbe-child' ) . '</a>';
	if ( $chapter ) {
		$out .= ' <span aria-hidden="true">›</span> <a href="' . esc_url( TBE_Bible::url( (string) $book['slug'] ) ) . '">' . esc_html( (string) $book['name'] ) . '</a>';
	}
	return $out . '</nav>';
}

/** The eyebrow over a further book: the section of the book list it belongs to. */
function tbe_further_eyebrow( array $book ): string {
	$id = TBE_Further::canon( (string) $book['slug'] )['section'] ?? '';
	foreach ( TBE_Canon::data()['sections'] as $section ) {
		if ( $id === $section['id'] ) {
			return '<p class="tbe-eyebrow">' . esc_html( (string) $section['title'] ) . '</p>';
		}
	}
	return '';
}

/**
 * The other names a further book goes by ("also_called" in data/canons.json), and the books it is not to be
 * confused with ("not_to_confuse"). The books of Esdras have different names and numbers in each Bible.
 */
function tbe_further_names( array $canon ): string {
	$names = array_filter( array_map( 'strval', (array) ( $canon['also_called'] ?? array() ) ) );
	$out   = '';
	if ( $names ) {
		$out .= '<div class="tbe-further__names"><h2 class="tbe-further__names-title">' . esc_html__( 'Also called', 'tbe-child' ) . '</h2><ul>';
		foreach ( $names as $name ) {
			$out .= '<li>' . esc_html( $name ) . '</li>';
		}
		$out .= '</ul>';
		if ( ! empty( $canon['not_to_confuse'] ) ) {
			$out .= '<p>' . esc_html( (string) $canon['not_to_confuse'] ) . '</p>';
		}
		$out .= '</div>';
	}
	return $out;
}

/** A book's background ("background" in data/canons.json): paragraphs on where it came from and what became of it. */
function tbe_further_background( array $canon ): string {
	$paras = array_filter( array_map( 'strval', (array) ( $canon['background'] ?? array() ) ) );
	if ( ! $paras ) {
		return '';
	}
	$out = '<section class="tbe-further__background" aria-labelledby="tbe-further-background"><h2 class="tbe-ornament" id="tbe-further-background">' . esc_html__( 'Background', 'tbe-child' ) . '</h2>';
	foreach ( $paras as $para ) {
		$out .= '<p>' . esc_html( $para ) . '</p>';
	}
	return $out . '</section>';
}

function tbe_view_further_book( array $book ): string {
	$canon = TBE_Further::canon( (string) $book['slug'] );
	$out   = '<div class="tbe-reader tbe-book tbe-further">';
	$out  .= tbe_further_breadcrumb( $book );
	$out  .= tbe_further_eyebrow( $book );
	$out  .= '<h1 class="tbe-title">' . esc_html( (string) $book['name'] ) . '</h1>';
	if ( ! empty( $canon['geez'] ) ) {
		$out .= '<p class="tbe-title-sub"><span lang="gez">' . esc_html( (string) $canon['geez'] ) . '</span>' . ( empty( $canon['geez_latin'] ) ? '' : ' <i lang="gez-Latn">' . esc_html( (string) $canon['geez_latin'] ) . '</i>' ) . '</p>';
	}
	if ( ! empty( $canon['note'] ) ) {
		$out .= '<p class="tbe-title-sub">' . esc_html( (string) $canon['note'] ) . '</p>';
	}
	$out  .= tbe_further_names( $canon );
	$chips = tbe_canon_chips( (array) ( $canon['traditions'] ?? array() ) );
	if ( '' !== $chips ) {
		$out .= '<div class="tbe-canon-line"><span class="tbe-canon-line__label">' . esc_html__( 'Counted as scripture by', 'tbe-child' ) . '</span>' . $chips . '</div>';
	}
	$out   .= tbe_further_background( $canon );
	$out   .= tbe_further_credit( $book );
	$titled = '' !== (string) ( $book['chapters'][0]['title'] ?? '' );
	$out   .= '<h2 class="tbe-ornament">' . esc_html__( 'Chapters', 'tbe-child' ) . '</h2><ol class="' . ( $titled ? 'tbe-further__parts' : 'tbe-chapters' ) . '">';
	for ( $i = 1; $i <= $book['count']; $i++ ) {
		$label = $titled ? esc_html( (string) $book['chapters'][ $i - 1 ]['title'] ) : (string) $i;
		$out  .= '<li><a href="' . esc_url( TBE_Bible::url( (string) $book['slug'], $i ) ) . '">' . $label . '</a></li>';
	}
	return $out . '</ol></div>';
}

function tbe_view_further_chapter( array $book, int $chapter ): string {
	$slug   = (string) $book['slug'];
	$ch     = (array) TBE_Further::chapter( $book, $chapter );
	$layout = 'flow' === tbe_setting( 'layout' ) ? 'flow' : 'verse';
	$out    = '<div class="tbe-reader tbe-chapter tbe-further tbe-layout-' . esc_attr( $layout ) . '" data-book="' . esc_attr( $slug ) . '" data-chapter="' . (int) $chapter . '">';
	$out   .= tbe_further_breadcrumb( $book, $chapter );
	$title  = (string) ( $ch['title'] ?? '' );
	$out   .= '<p class="tbe-eyebrow">' . esc_html( '' !== $title ? $title : sprintf( /* translators: %d: chapter number */ __( 'Chapter %d', 'tbe-child' ), $chapter ) ) . '</p>';
	$out   .= '<h1 class="tbe-title">' . esc_html( (string) $book['name'] ) . '</h1>';
	$out   .= '<div class="tbe-toolbar" role="group" aria-label="' . esc_attr__( 'Reading tools', 'tbe-child' ) . '">'
		. '<button type="button" class="tbe-btn" data-tbe-size="-1" aria-label="A− ' . esc_attr__( 'Smaller text', 'tbe-child' ) . '" data-tbe-tip="' . esc_attr__( 'Smaller text', 'tbe-child' ) . '">A−</button>'
		. '<button type="button" class="tbe-btn" data-tbe-size="1" aria-label="A+ ' . esc_attr__( 'Larger text', 'tbe-child' ) . '" data-tbe-tip="' . esc_attr__( 'Larger text', 'tbe-child' ) . '">A+</button>'
		. '<button type="button" class="tbe-btn" data-tbe-numbers aria-pressed="' . ( tbe_setting( 'verse_numbers' ) ? 'true' : 'false' ) . '">' . esc_html__( 'Verse numbers', 'tbe-child' ) . '</button>'
		. '<button type="button" class="tbe-btn" data-tbe-layout aria-pressed="' . ( 'flow' === $layout ? 'true' : 'false' ) . '" data-tbe-tip="' . esc_attr__( 'Switch between one verse per line and continuous paragraphs', 'tbe-child' ) . '">' . esc_html__( 'Continuous text', 'tbe-child' ) . '</button>'
		. '<button type="button" class="tbe-btn tbe-print" data-tbe-print data-tbe-tip="' . esc_attr__( 'Print this page, or choose Save as PDF in the print window. Notes print open.', 'tbe-child' ) . '">' . esc_html__( 'Print or save as PDF', 'tbe-child' ) . '</button>'
		. '</div>';
	if ( 1 === $chapter ) {
		$out .= tbe_further_credit( $book );
	}
	if ( 1 === $chapter && '' !== (string) ( $book['prologue'] ?? '' ) ) {
		$out .= '<p class="tbe-further__heading">' . esc_html( (string) $book['prologue'] ) . '</p>';
	}
	$class  = 'tbe-text' . ( tbe_setting( 'verse_numbers' ) ? '' : ' tbe-hide-numbers' );
	$twin   = tbe_further_parallel( $book, $chapter );
	$verses = (array) ( $ch['verses'] ?? array() );
	$orig   = (array) ( $book['original'] ?? array() );
	$view   = '';
	if ( $orig ) {
		// The original beside the translation, verse by verse, as on the Septuagint's pages (Laodiceans, 0.11.2).
		$lang   = (string) $orig['lang'];
		$name   = (string) $orig['name'];
		$verses = array_map( static fn( $v ) => $v + array( 'ol' => $lang ), $verses );
		$class .= ' tbe-lxx-text';
		$view   = ' data-tbe-view="both" data-tbe-view-store="tbe-' . esc_attr( $lang ) . '-view"';
		$out   .= tbe_language_toolbar(
			array(
				/* translators: %s: language, such as Latin */
				'both' => sprintf( __( '%s and English', 'tbe-child' ), $name ),
				$lang  => $name,
				'en'   => __( 'English', 'tbe-child' ),
			)
		);
	}
	$out .= ( '' !== $twin ? '<div class="tbe-twin">' : '' ) . '<div class="' . esc_attr( $class ) . '" lang="en" dir="ltr"' . $view . '>';
	if ( '' !== (string) ( $ch['heading'] ?? '' ) ) {
		$out .= '<p class="tbe-further__heading">' . esc_html( (string) $ch['heading'] ) . '</p>';
	}
	$out .= tbe_render_verses( $verses, array(), array(), $slug, $chapter ) . '</div>';
	$out .= '' !== $twin ? $twin . '</div>' : '';

	[ $prev, $next ] = TBE_Further::neighbours( $slug, $chapter );
	$out            .= '<nav class="tbe-pager" aria-label="' . esc_attr__( 'Chapter navigation', 'tbe-child' ) . '">';
	$out            .= $prev ? '<a class="tbe-pager__prev" rel="prev" href="' . esc_url( TBE_Bible::url( $prev[0], $prev[1] ) ) . '"><span aria-hidden="true">←</span> ' . esc_html( TBE_Further::label( $prev[0], $prev[1] ) ) . '</a>' : '<span></span>';
	$out            .= $next ? '<a class="tbe-pager__next" rel="next" href="' . esc_url( TBE_Bible::url( $next[0], $next[1] ) ) . '">' . esc_html( TBE_Further::label( $next[0], $next[1] ) ) . ' <span aria-hidden="true">→</span></a>' : '<span></span>';
	$out            .= '</nav>';
	if ( 1 !== $chapter ) {
		$out .= tbe_further_credit_line( $book );
	}
	return $out . '</div>';
}

/**
 * A second translation of the chapter beside the first, with its own verse numbers (4 Baruch: S. E. Robinson's),
 * from the book's "parallel" field: title, credit and chapters keyed by number, each a list of verses.
 */
function tbe_further_parallel( array $book, int $chapter ): string {
	$par    = (array) ( $book['parallel'] ?? array() );
	$verses = (array) ( $par['chapters'][ (string) $chapter ] ?? array() );
	if ( ! $verses ) {
		return '';
	}
	$id  = 'tbe-parallel-' . $chapter;
	$out = '<section class="tbe-parallel" lang="en" aria-labelledby="' . esc_attr( $id ) . '">'
		. '<h2 class="tbe-parallel__title" id="' . esc_attr( $id ) . '">' . esc_html( (string) ( $par['title'] ?? '' ) ) . '</h2>'
		. '<p class="tbe-parallel__credit">' . esc_html( (string) ( $par['credit'] ?? '' ) ) . '</p><p class="tbe-parallel__text">';
	foreach ( $verses as $i => $text ) {
		// Anchored like the chapter's own verses, under p, since this translation numbers them differently (0.10.85).
		$n    = (int) $i + 1;
		$out .= '<span class="tbe-parallel__v" id="p' . $n . '"><sup><a class="tbe-vn" href="#p' . $n . '">' . $n . '</a></sup> ' . esc_html( (string) $text ) . '</span> ';
	}
	return $out . '</p></section>';
}
