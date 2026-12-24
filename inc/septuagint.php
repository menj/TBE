<?php
/**
 * The Septuagint (0.10.36): the Greek Old Testament with the books the Greek Bible adds, in Sir Lancelot Brenton's
 * Greek text and English translation (1844), both public domain, from eBible.org. Built by tools/build_lxx.py
 * into data/lxx/: index.json (sections, books, names, and how an ESV chapter finds its Greek chapter) and one file
 * per book, each verse with the English in "t" and the Greek in "o".
 *
 * It keeps the Septuagint's own order, names and numbering, and answers at /septuagint/, /septuagint/{book}/ and
 * /septuagint/{book}/{chapter}/. A chapter page shows the Greek, the English, or both (one under the other, or side
 * by side on a wide screen). Each Old Testament chapter of the ESV links to its Greek chapter
 * (tbe_lxx_chapter_link()), renumbered where the two differ: the Psalms, Jeremiah, Joel, Malachi, Ezra and Nehemiah.
 *
 * @package tbe-child
 */

defined( 'ABSPATH' ) || exit;

final class TBE_Septuagint {

	/** data/lxx/index.json. @return array{sections:array,books:array,esv:array,esv_same:array} */
	public static function index(): array {
		static $index = null;
		if ( null === $index ) {
			$file  = TBE_DIR . '/data/lxx/index.json';
			$json  = is_readable( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions
			$index = array(
				'sections' => (array) ( $json['sections'] ?? array() ),
				'books'    => (array) ( $json['books'] ?? array() ),
				'esv'      => (array) ( $json['esv'] ?? array() ),
				'esv_same' => (array) ( $json['esv_same'] ?? array() ),
			);
		}
		return $index;
	}

	/** The books, keyed by slug, in the Septuagint's order: slug, section, name, greek, chapters, also_called. @return array<string,array> */
	public static function books(): array {
		static $books = null;
		if ( null === $books ) {
			$books = array();
			foreach ( self::index()['books'] as $book ) {
				$books[ (string) $book['slug'] ] = $book;
			}
		}
		return $books;
	}

	/** A book with its chapters, or null. Only slugs in index.json are read. */
	public static function book( string $slug ): ?array {
		static $cache = array();
		if ( array_key_exists( $slug, $cache ) ) {
			return $cache[ $slug ];
		}
		$meta = self::books()[ $slug ] ?? null;
		$file = TBE_DIR . '/data/lxx/' . $slug . '.json';
		$data = $meta && is_readable( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions
		if ( ! is_array( $data ) || empty( $data['chapters'] ) ) {
			return $cache[ $slug ] = null;
		}
		return $cache[ $slug ] = $meta + array( 'chapter_list' => array_values( (array) $data['chapters'] ) );
	}

	/** One chapter's verses: array<int,array{n:int,t:string,o?:string}>. */
	public static function verses( array $book, int $chapter ): array {
		return (array) ( $book['chapter_list'][ $chapter - 1 ]['verses'] ?? array() );
	}

	public static function url( ?string $slug = null, ?int $chapter = null ): string {
		return home_url( '/septuagint/' . ( $slug ? $slug . '/' . ( $chapter ? $chapter . '/' : '' ) : '' ) );
	}

	/** "Septuagint, Psalms 22". */
	public static function label( string $slug, int $chapter = 0 ): string {
		$name = (string) ( self::books()[ $slug ]['name'] ?? $slug );
		/* translators: %s: book and chapter, such as Psalms 22 */
		return sprintf( __( 'Septuagint, %s', 'tbe-child' ), $chapter ? $name . ' ' . $chapter : $name );
	}

	/** The chapters before and after, crossing into the next book: [ [slug, chapter]|null, [slug, chapter]|null ]. */
	public static function neighbours( string $slug, int $chapter ): array {
		$books = self::books();
		$slugs = array_keys( $books );
		$i     = (int) array_search( $slug, $slugs, true );
		$prev  = $chapter > 1 ? array( $slug, $chapter - 1 ) : ( $i > 0 ? array( $slugs[ $i - 1 ], (int) $books[ $slugs[ $i - 1 ] ]['chapters'] ) : null );
		$next  = $chapter < (int) $books[ $slug ]['chapters'] ? array( $slug, $chapter + 1 ) : ( isset( $slugs[ $i + 1 ] ) ? array( $slugs[ $i + 1 ], 1 ) : null );
		return array( $prev, $next );
	}

	/**
	 * The Greek chapter for an ESV chapter: [slug, chapter], or null for a New Testament book. Where the two
	 * number alike the chapter is the same; the Psalms, Jeremiah, Joel, Malachi, Ezra and Nehemiah are looked up.
	 */
	public static function for_esv( string $slug, int $chapter ): ?array {
		$index = self::index();
		if ( isset( $index['esv'][ $slug ] ) ) {
			[ $lxx, $map ] = $index['esv'][ $slug ];
			$to            = (int) ( $map[ (string) $chapter ] ?? 0 );
			return $to ? array( (string) $lxx, $to ) : null;
		}
		if ( isset( $index['esv_same'][ $slug ] ) ) {
			$lxx = (string) $index['esv_same'][ $slug ];
			return $chapter <= (int) ( self::books()[ $lxx ]['chapters'] ?? 0 ) ? array( $lxx, $chapter ) : null;
		}
		return null;
	}
}

/** The link from an ESV chapter to the same chapter in the Septuagint, saying so where the number differs. */
function tbe_lxx_chapter_link( string $slug, int $chapter ): string {
	$to = TBE_Septuagint::for_esv( $slug, $chapter );
	if ( ! $to ) {
		return '';
	}
	$name  = (string) TBE_Septuagint::books()[ $to[0] ]['name'];
	$label = $name . ' ' . $to[1];
	$same  = $to[1] === $chapter && ! in_array( $slug, array( 'ezra', 'nehemiah' ), true );
	$text  = $same
		/* translators: %s: link to the Septuagint chapter */
		? __( 'Read this chapter in the Greek Septuagint, with Brenton’s English: %s.', 'tbe-child' )
		/* translators: %s: link to the Septuagint chapter, such as Psalms 22 */
		: __( 'In the Greek Septuagint this chapter is numbered differently: %s, with Brenton’s English.', 'tbe-child' );
	return '<p class="tbe-lxx-link">' . wp_kses_post( sprintf( $text, '<a href="' . esc_url( TBE_Septuagint::url( $to[0], $to[1] ) ) . '" lang="en">' . esc_html( $label ) . '</a>' ) ) . '</p>';
}

/** Breadcrumb: Septuagint › Book. */
function tbe_lxx_breadcrumb( ?array $book = null ): string {
	$out  = '<nav class="tbe-breadcrumb" aria-label="' . esc_attr__( 'Breadcrumb', 'tbe-child' ) . '"><a href="' . esc_url( TBE_Bible::url() ) . '">' . esc_html__( 'Books', 'tbe-child' ) . '</a>';
	$out .= ' <span aria-hidden="true">›</span> <a href="' . esc_url( TBE_Septuagint::url() ) . '">' . esc_html__( 'Septuagint', 'tbe-child' ) . '</a>';
	if ( $book ) {
		$out .= ' <span aria-hidden="true">›</span> <a href="' . esc_url( TBE_Septuagint::url( (string) $book['slug'] ) ) . '">' . esc_html( (string) $book['name'] ) . '</a>';
	}
	return $out . '</nav>';
}

/** Where the text comes from. */
function tbe_lxx_credit(): string {
	return '<aside class="tbe-notice tbe-further__credit"><p>' . wp_kses_post(
		sprintf(
			/* translators: 1: link to the Greek text, 2: link to the English translation */
			__( 'The Greek is the text printed by Sir Lancelot Brenton (%1$s), and the English is his translation, The Septuagint Version of the Old Testament (1844; %2$s). Both are in the public domain. The Septuagint keeps its own names, order and numbering: the Psalms run one behind the Hebrew from Psalm 10 to 147, Jeremiah has a different order of chapters, and Samuel and Kings are 1 to 4 Kingdoms. In 1 Kingdoms 17 Brenton translates verses 12 to 31 and 55 to 58 from Codex Alexandrinus; his Greek, from Codex Vaticanus, does not have them.', 'tbe-child' ),
			'<a href="https://ebible.org/details.php?id=grcbrent" rel="noopener">eBible.org</a>',
			'<a href="https://ebible.org/details.php?id=eng-Brenton" rel="noopener">eBible.org</a>'
		)
	) . '</p></aside>';
}

/** /septuagint/: the books in their sections. */
function tbe_view_lxx_index(): string {
	$out   = '<div class="tbe-reader tbe-books tbe-lxx">';
	$out  .= '<nav class="tbe-breadcrumb" aria-label="' . esc_attr__( 'Breadcrumb', 'tbe-child' ) . '"><a href="' . esc_url( TBE_Bible::url() ) . '">' . esc_html__( 'Books', 'tbe-child' ) . '</a></nav>';
	$out  .= '<p class="tbe-eyebrow">' . esc_html__( 'The Greek Old Testament', 'tbe-child' ) . '</p>';
	$out  .= '<h1 class="tbe-title">' . esc_html__( 'The Septuagint', 'tbe-child' ) . '</h1>';
	$out  .= '<p class="tbe-title-sub"><span lang="grc">Ἡ μετάφρασις τῶν Ἑβδομήκοντα</span> <i>' . esc_html__( 'the translation of the Seventy, LXX', 'tbe-child' ) . '</i></p>';
	$out  .= '<p class="tbe-center">' . esc_html__( 'The Greek translation of the Hebrew scriptures, begun in Alexandria in the third century BCE, with the books the Greek Bible adds. It is the Old Testament the New Testament writers quote most, and the Old Testament of the Orthodox churches today.', 'tbe-child' ) . '</p>';
	$out  .= tbe_lxx_credit() . tbe_picture( 'septuagint' );
	$books = TBE_Septuagint::books();
	foreach ( TBE_Septuagint::index()['sections'] as $section ) {
		$out .= '<section class="tbe-testament"><h2 class="tbe-ornament">' . esc_html( (string) $section['title'] ) . '</h2><ul class="tbe-booklist">';
		foreach ( $books as $book ) {
			if ( (string) $book['section'] !== (string) $section['id'] ) {
				continue;
			}
			$out .= '<li><a href="' . esc_url( TBE_Septuagint::url( (string) $book['slug'] ) ) . '"><span class="tbe-booklist__name">' . esc_html( (string) $book['name'] ) . ' <span class="tbe-lxx__greek" lang="grc">' . esc_html( (string) $book['greek'] ) . '</span></span><span class="tbe-booklist__count">' . esc_html( sprintf( /* translators: %d: number of chapters */ _n( '%d chapter', '%d chapters', (int) $book['chapters'], 'tbe-child' ), $book['chapters'] ) ) . '</span></a></li>';
		}
		$out .= '</ul></section>';
	}
	return $out . '</div>';
}

/** /septuagint/{book}/: its names and chapters. */
function tbe_view_lxx_book( array $book ): string {
	$out  = '<div class="tbe-reader tbe-book tbe-further tbe-lxx">';
	$out .= tbe_lxx_breadcrumb();
	$out .= '<p class="tbe-eyebrow">' . esc_html__( 'Septuagint', 'tbe-child' ) . '</p>';
	$out .= '<h1 class="tbe-title">' . esc_html( (string) $book['name'] ) . '</h1>';
	$out .= '<p class="tbe-title-sub"><span lang="grc">' . esc_html( (string) $book['greek'] ) . '</span></p>';
	$out .= tbe_further_names( array( 'also_called' => (array) ( $book['also_called'] ?? array() ) ) );
	$out .= '<h2 class="tbe-ornament">' . esc_html__( 'Chapters', 'tbe-child' ) . '</h2><ol class="tbe-chapters">';
	for ( $i = 1; $i <= (int) $book['chapters']; $i++ ) {
		$out .= '<li><a href="' . esc_url( TBE_Septuagint::url( (string) $book['slug'], $i ) ) . '">' . $i . '</a></li>';
	}
	return $out . '</ol>' . tbe_lxx_credit() . '</div>';
}

/** /septuagint/{book}/{chapter}/: the Greek and English, with a choice of which to show. */
function tbe_view_lxx_chapter( array $book, int $chapter ): string {
	$slug   = (string) $book['slug'];
	$layout = 'flow' === tbe_setting( 'layout' ) ? 'flow' : 'verse';
	$out    = '<div class="tbe-reader tbe-chapter tbe-further tbe-lxx tbe-layout-' . esc_attr( $layout ) . '" data-book="' . esc_attr( $slug ) . '" data-chapter="' . (int) $chapter . '">';
	$out   .= tbe_lxx_breadcrumb( $book );
	$out   .= '<p class="tbe-eyebrow">' . esc_html( sprintf( /* translators: %d: chapter number */ __( 'Septuagint · Chapter %d', 'tbe-child' ), $chapter ) ) . '</p>';
	$out   .= '<h1 class="tbe-title">' . esc_html( (string) $book['name'] ) . '</h1>';
	$out   .= '<p class="tbe-title-sub"><span lang="grc">' . esc_html( (string) $book['greek'] ) . '</span></p>';
	$out   .= (string) preg_replace( '#<button[^>]*data-tbe-toggle-notes[^>]*>.*?</button>#', '', tbe_reader_toolbar() ); // no notes here to open
	$views  = array(
		'both' => __( 'Greek and English', 'tbe-child' ),
		'grc'  => __( 'Greek', 'tbe-child' ),
		'en'   => __( 'English', 'tbe-child' ),
	);
	$out   .= '<div class="tbe-toolbar tbe-parallel" role="group" aria-label="' . esc_attr__( 'Language', 'tbe-child' ) . '">';
	foreach ( $views as $key => $label ) {
		$out .= '<button type="button" class="tbe-btn" data-tbe-view-set="' . esc_attr( $key ) . '" aria-pressed="' . ( 'both' === $key ? 'true' : 'false' ) . '">' . esc_html( $label ) . '</button>';
	}
	$out  .= '</div>';
	$class = 'tbe-text tbe-lxx-text' . ( tbe_setting( 'verse_numbers' ) ? '' : ' tbe-hide-numbers' );
	$out  .= '<div class="' . esc_attr( $class ) . '" lang="en" dir="ltr" data-tbe-view="both" data-tbe-view-store="tbe-lxx-view">';
	$out  .= tbe_render_verses( TBE_Septuagint::verses( $book, $chapter ), array(), array(), $slug, $chapter ) . '</div>';

	[ $prev, $next ] = TBE_Septuagint::neighbours( $slug, $chapter );
	$books           = TBE_Septuagint::books();
	$out            .= '<nav class="tbe-pager" aria-label="' . esc_attr__( 'Chapter navigation', 'tbe-child' ) . '">';
	$out            .= $prev ? '<a class="tbe-pager__prev" rel="prev" href="' . esc_url( TBE_Septuagint::url( $prev[0], $prev[1] ) ) . '"><span aria-hidden="true">←</span> ' . esc_html( $books[ $prev[0] ]['name'] . ' ' . $prev[1] ) . '</a>' : '<span></span>';
	$out            .= $next ? '<a class="tbe-pager__next" rel="next" href="' . esc_url( TBE_Septuagint::url( $next[0], $next[1] ) ) . '">' . esc_html( $books[ $next[0] ]['name'] . ' ' . $next[1] ) . ' <span aria-hidden="true">→</span></a>' : '<span></span>';
	$out            .= '</nav>';
	$out            .= '<p class="tbe-copyright">' . wp_kses_post( sprintf( /* translators: %s: link to the Septuagint's front page */ __( 'Greek text and English translation: Sir Lancelot Brenton, public domain. %s', 'tbe-child' ), '<a href="' . esc_url( TBE_Septuagint::url() ) . '">' . esc_html__( 'About this text', 'tbe-child' ) . '</a>' ) ) . '</p>';
	return $out . '</div>';
}
