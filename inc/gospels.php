<?php
/**
 * Gospel parallels (0.10.49): the same story as Matthew, Mark, Luke and John tell it, side by side, at /parallels/
 * and /parallels/{passage}/.
 *
 * Data: data/gospels/parallels.json, built by tools/build_parallels.py from the owner's synopsis tables: the order
 * of the passages, their titles and the verses each Gospel gives them. The site names no source for the tables
 * (owner decision, 18 December 2026). The text is the bundled ESV. The count of shared Greek words comes from the
 * STEPBible interlinear in data/interlinear/, by dictionary form.
 *
 * data/gospels/notes.json holds the notes on where the Gospels disagree. Each quotes only the bundled ESV, and
 * tools/test_gospels.php checks every quotation against it. A note is keyed by the passage's title, so a passage
 * the table lists twice carries its notes in both places.
 *
 * @package tbe-child
 */

defined( 'ABSPATH' ) || exit;

final class TBE_Gospels {

	/** The four Gospels, in the order the columns stand. */
	public const BOOKS = array( 'matthew', 'mark', 'luke', 'john' );

	/** The whole data file, or empty lists when it is missing. */
	public static function data(): array {
		static $data = null;
		if ( null === $data ) {
			$data = self::read( 'parallels.json' ) + array(
				'sections' => array(),
				'passages' => array(),
			);
		}
		return $data;
	}

	private static function read( string $name ): array {
		$file = TBE_DIR . '/data/gospels/' . $name;
		$read = is_readable( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions
		return is_array( $read ) ? $read : array();
	}

	/** @return array<string,array> The passages keyed by id, in the table's order. */
	public static function passages(): array {
		static $out = null;
		if ( null === $out ) {
			$out = array();
			foreach ( (array) self::data()['passages'] as $p ) {
				$out[ (string) $p['id'] ] = $p;
			}
		}
		return $out;
	}

	public static function passage( string $id ): ?array {
		return self::passages()[ $id ] ?? null;
	}

	/** @return array<int,string> Section number => title. */
	public static function sections(): array {
		$out = array();
		foreach ( (array) self::data()['sections'] as $s ) {
			$out[ (int) $s['n'] ] = (string) $s['title'];
		}
		return $out;
	}

	public static function url( ?string $id = null ): string {
		return home_url( '/parallels/' . ( $id ? $id . '/' : '' ) );
	}

	/** The passage's title without its number: the key its notes are filed under. */
	public static function key( array $p ): string {
		return (string) preg_replace( '/^\d+-/', '', (string) $p['id'] );
	}

	/** @return array<int,array> The notes on one passage. */
	public static function notes( array $p ): array {
		static $notes = null;
		if ( null === $notes ) {
			$notes = (array) ( self::read( 'notes.json' )['notes'] ?? array() );
		}
		$key = self::key( $p );
		return array_values( array_filter( $notes, static fn( $n ) => in_array( $key, (array) $n['passages'], true ) ) );
	}

	public static function name( string $book ): string {
		$b = TBE_Bible::book( $book );
		return $b ? (string) $b['name'] : ucfirst( $book );
	}

	/** The table's reference as a reader would write it: "6:6b–13", "11:11; 11:15–17". */
	public static function ref( array $p, string $book ): string {
		$label = (string) ( $p['refs'][ $book ]['label'] ?? '' );
		if ( '' === $label || ! ( $p['refs'][ $book ]['ranges'] ?? array() ) ) {
			return $label;
		}
		return str_replace( '-', '–', (string) preg_replace( '/(?<=[0-9a-d])\s+(?=\d+:)/', '; ', $label ) );
	}

	/** "Mark 6:6b–13". */
	public static function label( array $p, string $book ): string {
		return self::name( $book ) . ' ' . self::ref( $p, $book );
	}

	/** The Gospels the passage is in, in column order. */
	public static function books_of( array $p ): array {
		return array_values( array_filter( self::BOOKS, static fn( $b ) => isset( $p['refs'][ $b ] ) ) );
	}

	/**
	 * The verses of one Gospel's part of a passage in a translation, the ESV unless another is asked for, each
	 * range in turn.
	 *
	 * @return array<int,array<int,array{c:int,n:int,t:string}>> One list of verses per range.
	 */
	public static function verses( array $p, string $book, string $translation = 'esv' ): array {
		$out = array();
		foreach ( (array) ( $p['refs'][ $book ]['ranges'] ?? array() ) as $range ) {
			[ $c1, $v1, $c2, $v2 ] = array_map( 'intval', $range );
			$part                  = array();
			for ( $c = $c1; $c <= $c2; $c++ ) {
				$text = 'esv' === $translation ? array_column( (array) TBE_Bible::chapter( $book, $c ), 't', 'n' ) : TBE_Translations::chapter( $translation, $book, $c );
				foreach ( $text as $n => $words ) {
					$n = (int) $n;
					if ( ( $c > $c1 || $n >= $v1 ) && ( $c < $c2 || $n <= $v2 ) ) {
						$part[] = array(
							'c' => $c,
							'n' => $n,
							't' => trim( (string) preg_replace( '/\s+/', ' ', str_replace( array( '[[', ']]' ), '', (string) $words ) ) ),
						);
					}
				}
			}
			$out[] = $part;
		}
		return $out;
	}

	/**
	 * The shared Greek words of each pair of Gospels in the passage.
	 *
	 * @return array<int,array{a:string,b:string,shared:int,na:int,nb:int}>
	 */
	public static function shares( array $p ): array {
		$out = array();
		foreach ( (array) ( $p['shared'] ?? array() ) as $pair => $shared ) {
			[ $a, $b ] = explode( '-', (string) $pair );
			$out[]     = array(
				'a'      => $a,
				'b'      => $b,
				'shared' => (int) $shared,
				'na'     => (int) ( $p['words'][ $a ] ?? 0 ),
				'nb'     => (int) ( $p['words'][ $b ] ?? 0 ),
			);
		}
		return $out;
	}

	/** Previous and next passage in the table's order, or null at either end. */
	public static function neighbours( array $p ): array {
		$ids = array_keys( self::passages() );
		$at  = (int) array_search( (string) $p['id'], $ids, true );
		return array(
			$at > 0 ? self::passages()[ $ids[ $at - 1 ] ] : null,
			$at < count( $ids ) - 1 ? self::passages()[ $ids[ $at + 1 ] ] : null,
		);
	}

	/** The passages one Gospel chapter takes part in. */
	public static function for_chapter( string $book, int $chapter ): array {
		return array_filter(
			self::passages(),
			static function ( $p ) use ( $book, $chapter ) {
				foreach ( (array) ( $p['refs'][ $book ]['ranges'] ?? array() ) as $r ) {
					if ( (int) $r[0] <= $chapter && (int) $r[2] >= $chapter ) {
						return true;
					}
				}
				return false;
			}
		);
	}
}

/** The percentage of $part in $whole, rounded: "77%". */
function tbe_gospels_percent( int $part, int $whole ): string {
	return $whole > 0 ? (int) round( 100 * $part / $whole ) . '%' : '–';
}

/** The credit under every page of the section: the text and the Greek. The tables name no source (18 December 2026). */
function tbe_gospels_credit( string $translation = 'esv' ): string {
	$t = TBE_Translations::all()[ $translation ];
	return '<p class="tbe-muted tbe-gospels__credit">' . wp_kses_post(
		sprintf(
			/* translators: 1: link to the Sources page, 2: translation */
			__( 'Scripture is the %2$s. The Greek words are counted from the STEPBible interlinear; see %1$s.', 'tbe-child' ),
			'<a href="' . esc_url( home_url( '/sources/' ) ) . '">' . esc_html__( 'Sources', 'tbe-child' ) . '</a>',
			esc_html( $t['short'] )
		)
	) . '</p>';
}

/** How the shared words are counted, and what the count shows. */
function tbe_gospels_method(): string {
	return '<details class="tbe-gospels__method"><summary>' . esc_html__( 'How the shared words are counted', 'tbe-child' ) . '</summary>'
		. '<p>' . esc_html__( 'Each Gospel’s part of the passage is taken in Greek, word by word, from the STEPBible interlinear. Words are compared by their dictionary form, so “said” and “says” count as the same word. A word counts as shared as many times as both Gospels use it: if Mark has a word four times and Matthew three, they share three. Small words such as “the” and “and” count like any other.', 'tbe-child' ) . '</p>'
		. '<p>' . esc_html__( 'The count is a measure of wording, not of meaning. Jesus taught in Aramaic, and the Gospels were written in Greek; two writers who remember the same event in their own words do not share most of their Greek. A count alone does not show that one Gospel used another. What scholars weigh in that argument is long runs of the same words in the same order. The page of a passage sets those in line; the count points to where to look.', 'tbe-child' ) . '</p>'
		. '<p>' . esc_html__( 'Because the small words count, two Gospels telling the same scene in their own words still share a good part of their Greek: John, whose account of the empty tomb is told in his own way, shares more than half of Mark’s words there. A figure means most beside the same pair elsewhere, and beside the text itself.', 'tbe-child' ) . '</p>'
		. '<p>' . esc_html__( 'Where the table gives part of a verse (“9a”), the whole verse is counted and shown.', 'tbe-child' ) . '</p></details>';
}

/** /parallels/: every passage, section by section, with the verses in each Gospel. */
function tbe_view_gospels(): string {
	$out      = '<div class="tbe-reader tbe-gospels">';
	$out     .= '<h1 class="tbe-title">' . esc_html__( 'Gospel parallels', 'tbe-child' ) . '</h1>';
	$out     .= '<p class="tbe-center tbe-muted">' . esc_html__( 'The same story as Matthew, Mark, Luke and John tell it, set side by side. Read in parallel, the Gospels show where they agree word for word, where a later writer changed what an earlier one said, and where they cannot all be right about what happened, when, or who said what.', 'tbe-child' ) . '</p>';
	$sections = TBE_Gospels::sections();
	$passages = TBE_Gospels::passages();
	if ( ! $passages ) {
		return $out . '<p class="tbe-notice">' . esc_html__( 'The Gospel parallels have not been built yet.', 'tbe-child' ) . '</p></div>';
	}
	$out .= tbe_picture( 'gospels' ) . tbe_gospels_narratives() . tbe_gospels_method();

	$out .= '<nav class="tbe-gospels__toc" aria-label="' . esc_attr__( 'Sections', 'tbe-child' ) . '"><ol>';
	foreach ( $sections as $n => $title ) {
		$out .= '<li><a href="#section-' . (int) $n . '">' . esc_html( $title ) . '</a></li>';
	}
	$out .= '</ol></nav>';

	foreach ( $sections as $n => $title ) {
		$rows = array_filter( $passages, static fn( $p ) => (int) $p['section'] === $n );
		$out .= '<h2 class="tbe-ornament" id="section-' . (int) $n . '">' . esc_html( $title ) . '</h2>';
		$out .= '<div class="tbe-tablewrap" role="region" tabindex="0" aria-label="' . esc_attr( $title ) . '"><table class="tbe-table tbe-gospels__index"><thead><tr><th scope="col">' . esc_html__( 'Passage', 'tbe-child' ) . '</th>';
		foreach ( TBE_Gospels::BOOKS as $book ) {
			$out .= '<th scope="col">' . esc_html( TBE_Gospels::name( $book ) ) . '</th>';
		}
		$out .= '</tr></thead><tbody>';
		foreach ( $rows as $id => $p ) {
			$flag = TBE_Gospels::notes( $p ) ? ' <span class="tbe-gospels__flag" title="' . esc_attr__( 'The Gospels disagree here', 'tbe-child' ) . '">' . esc_html__( 'Differs', 'tbe-child' ) . '</span>' : '';
			$out .= '<tr><td><a href="' . esc_url( TBE_Gospels::url( (string) $id ) ) . '">' . esc_html( (string) $p['title'] ) . '</a>' . $flag . '</td>';
			foreach ( TBE_Gospels::BOOKS as $book ) {
				$out .= '<td>' . esc_html( TBE_Gospels::ref( $p, $book ) ) . '</td>';
			}
			$out .= '</tr>';
		}
		$out .= '</tbody></table></div>';
	}
	return $out . tbe_gospels_credit() . '</div>';
}

/** One Gospel's column: its reference, linked to the reader, and its text. */
function tbe_gospels_column( array $p, string $book, string $translation = 'esv' ): string {
	$ranges = (array) ( $p['refs'][ $book ]['ranges'] ?? array() );
	$head   = esc_html( TBE_Gospels::name( $book ) ) . ' <span class="tbe-gospels__ref">' . esc_html( TBE_Gospels::ref( $p, $book ) ) . '</span>';
	if ( $ranges ) {
		$head = '<a href="' . esc_url( TBE_Bible::url( $book, (int) $ranges[0][0], (int) $ranges[0][1] ) ) . '">' . $head . '</a>';
	}
	$out = '<section class="tbe-gospels__col tbe-gospels__col--' . esc_attr( $book ) . '" aria-label="' . esc_attr( TBE_Gospels::label( $p, $book ) ) . '"><h2 class="tbe-gospels__book">' . $head . '</h2>';
	if ( ! $ranges ) {
		return $out . '<p class="tbe-muted">' . wp_kses_post(
			sprintf(
				/* translators: %s: link to the manuscripts page on the ending of Mark */
				__( 'The shorter ending of Mark has no verse number: the ESV prints it in a note after 16:8. Where it comes from, and the manuscripts that end Mark at 16:8, are set out on %s.', 'tbe-child' ),
				'<a href="' . esc_url( home_url( '/manuscripts/mark-16-9-20/' ) ) . '">' . esc_html__( 'the manuscripts page', 'tbe-child' ) . '</a>'
			)
		) . '</p></section>';
	}
	$parts = array();
	foreach ( TBE_Gospels::verses( $p, $book, $translation ) as $verses ) {
		$text = '';
		$last = 0;
		foreach ( $verses as $v ) {
			$num   = $v['c'] !== $last ? $v['c'] . ':' . $v['n'] : (string) $v['n'];
			$last  = $v['c'];
			$text .= '<span class="tbe-verse"><span class="tbe-vn">' . esc_html( $num ) . '</span> ' . esc_html( $v['t'] ) . '</span> ';
		}
		$parts[] = '<p class="tbe-gospels__text">' . trim( $text ) . '</p>';
	}
	return $out . implode( '<p class="tbe-gospels__gap" aria-hidden="true">…</p>', $parts ) . '</section>';
}

/**
 * /parallels/{passage}/: the Gospels in columns, the notes on where they differ, the shared words and the Greek in
 * line. The translation and the pair of Gospels are in the address (inc/gospel-tools.php).
 */
function tbe_view_gospel_passage( array $p, array $get = array() ): string {
	$chosen   = TBE_Gospel_Tools::translation( $get );
	$pair     = TBE_Gospel_Tools::pair( $p, $get );
	$books    = TBE_Gospels::books_of( $p );
	$sections = TBE_Gospels::sections();
	$out      = '<div class="tbe-reader tbe-gospels tbe-gospels--passage">';
	$out     .= '<nav class="tbe-breadcrumb" aria-label="' . esc_attr__( 'Breadcrumb', 'tbe-child' ) . '"><a href="' . esc_url( TBE_Gospels::url() ) . '">' . esc_html__( 'Gospel parallels', 'tbe-child' ) . '</a> <span aria-hidden="true">›</span> <a href="' . esc_url( TBE_Gospels::url() . '#section-' . (int) $p['section'] ) . '">' . esc_html( (string) ( $sections[ (int) $p['section'] ] ?? '' ) ) . '</a></nav>';
	$out     .= '<h1 class="tbe-title">' . esc_html( (string) $p['title'] ) . '</h1>';
	$out     .= '<p class="tbe-center tbe-muted">' . esc_html( implode( ' · ', array_map( static fn( $b ) => TBE_Gospels::label( $p, $b ), $books ) ) ) . '</p>';
	if ( 1 === count( $books ) ) {
		$out .= '<p class="tbe-center">' . esc_html( sprintf( /* translators: %s: Gospel */ __( 'Only %s tells this.', 'tbe-child' ), TBE_Gospels::name( $books[0] ) ) ) . '</p>';
	}

	$notes = TBE_Gospels::notes( $p );
	if ( $notes ) {
		$out .= '<section class="tbe-gospels__notes" aria-labelledby="tbe-gospels-differ"><h2 class="tbe-ornament" id="tbe-gospels-differ">' . esc_html__( 'Where the Gospels differ', 'tbe-child' ) . '</h2>';
		foreach ( $notes as $note ) {
			$out .= '<article class="tbe-gospels__note"><h3>' . esc_html( (string) $note['head'] ) . '</h3><ul class="tbe-gospels__quotes">';
			foreach ( (array) $note['quotes'] as $q ) {
				$out .= '<li><span class="tbe-gospels__qref">' . esc_html( TBE_Manuscripts::key_label( (string) $q['ref'] ) ) . '</span> <q>' . esc_html( (string) $q['text'] ) . '</q></li>';
			}
			$out .= '</ul><p>' . esc_html( (string) $note['text'] ) . '</p>';
			$out .= '</article>';
		}
		$out .= '</section>';
	}

	foreach ( TBE_Gospel_Tools::narratives() as $id => $narrative ) {
		if ( (int) $narrative['section'] === (int) $p['section'] ) {
			$out .= '<p class="tbe-center"><a href="' . esc_url( TBE_Gospels::url( (string) $id ) ) . '">' . esc_html( (string) $narrative['title'] ) . '</a> <span class="tbe-muted">' . esc_html__( 'Point by point', 'tbe-child' ) . '</span></p>';
		}
	}
	$versions = array();
	$asked    = is_string( $get['g'] ?? null ) ? $pair : '';
	foreach ( TBE_Gospel_Tools::translations() as $id ) {
		$versions[ $id ] = array( TBE_Translations::all()[ $id ]['short'], TBE_Gospel_Tools::url( (string) $p['id'], $id, $asked ) . '#text' );
	}
	$out .= '<div class="tbe-gospels__tools" id="text">' . tbe_gospels_choice( __( 'Translation', 'tbe-child' ), $versions, $chosen ) . tbe_gospels_files( (string) $p['id'], $chosen ) . '</div>';
	$out .= '<div class="tbe-gospels__cols tbe-gospels__cols--' . count( $books ) . '">';
	foreach ( $books as $book ) {
		$out .= tbe_gospels_column( $p, $book, $chosen );
	}
	$out .= '</div>';

	$shares = TBE_Gospels::shares( $p );
	if ( $shares ) {
		$out .= '<h2 class="tbe-ornament">' . esc_html__( 'Greek words in common', 'tbe-child' ) . '</h2>';
		$out .= '<div class="tbe-tablewrap" role="region" tabindex="0" aria-label="' . esc_attr__( 'Greek words in common', 'tbe-child' ) . '"><table class="tbe-table tbe-gospels__shares"><thead><tr><th scope="col">' . esc_html__( 'Gospels', 'tbe-child' ) . '</th><th scope="col">' . esc_html__( 'Words in common', 'tbe-child' ) . '</th><th scope="col">' . esc_html__( 'Share of each', 'tbe-child' ) . '</th></tr></thead><tbody>';
		foreach ( $shares as $s ) {
			$out .= '<tr><th scope="row">' . esc_html( sprintf( /* translators: 1, 2: Gospels */ __( '%1$s and %2$s', 'tbe-child' ), TBE_Gospels::name( $s['a'] ), TBE_Gospels::name( $s['b'] ) ) ) . '</th><td>' . (int) $s['shared'] . '</td><td>'
				. esc_html(
					sprintf(
						/* translators: 1: Gospel, 2: percent, 3: words, 4: Gospel, 5: percent, 6: words */
						__( '%2$s of %1$s’s %3$d, %5$s of %4$s’s %6$d', 'tbe-child' ),
						TBE_Gospels::name( $s['a'] ),
						tbe_gospels_percent( $s['shared'], $s['na'] ),
						$s['na'],
						TBE_Gospels::name( $s['b'] ),
						tbe_gospels_percent( $s['shared'], $s['nb'] ),
						$s['nb']
					)
				) . '</td></tr>';
		}
		$out .= '</tbody></table></div>' . tbe_gospels_method();
	}

	$out .= tbe_gospels_greek( $p, $pair, $chosen );

	$also = array_filter( array_map( array( 'TBE_Gospels', 'passage' ), (array) ( $p['also'] ?? array() ) ) );
	if ( $also ) {
		$out  .= '<p class="tbe-muted">' . esc_html__( 'The table lists this passage again, where another Gospel places it:', 'tbe-child' ) . ' ';
		$links = array();
		foreach ( $also as $other ) {
			$links[] = '<a href="' . esc_url( TBE_Gospels::url( (string) $other['id'] ) ) . '">' . esc_html( (string) ( $sections[ (int) $other['section'] ] ?? '' ) ) . '</a>';
		}
		$out .= implode( ', ', $links ) . '.</p>';
	}

	[ $prev, $next ] = TBE_Gospels::neighbours( $p );
	$out            .= '<nav class="tbe-pager" aria-label="' . esc_attr__( 'Passages', 'tbe-child' ) . '">'
		. ( $prev ? '<a class="tbe-pager__prev" rel="prev" href="' . esc_url( TBE_Gospels::url( (string) $prev['id'] ) ) . '"><span aria-hidden="true">←</span> ' . esc_html( (string) $prev['title'] ) . '</a>' : '<span></span>' )
		. ( $next ? '<a class="tbe-pager__next" rel="next" href="' . esc_url( TBE_Gospels::url( (string) $next['id'] ) ) . '">' . esc_html( (string) $next['title'] ) . ' <span aria-hidden="true">→</span></a>' : '' )
		. '</nav>';
	return $out . tbe_gospels_credit( $chosen ) . '</div>';
}

/** Under a Gospel chapter in the reader: the parallel passages it takes part in. */
function tbe_gospels_chapter_note( string $book, int $chapter ): string {
	if ( ! in_array( $book, TBE_Gospels::BOOKS, true ) ) {
		return '';
	}
	$found = TBE_Gospels::for_chapter( $book, $chapter );
	if ( ! $found ) {
		return '';
	}
	$items = '';
	$seen  = array();
	foreach ( $found as $id => $p ) {
		$key = TBE_Gospels::key( $p );
		if ( isset( $seen[ $key ] ) ) {
			continue;
		}
		$seen[ $key ] = true;
		$items       .= '<li><a href="' . esc_url( TBE_Gospels::url( (string) $id ) ) . '">' . esc_html( (string) $p['title'] ) . '</a> <span class="tbe-muted">' . esc_html( TBE_Gospels::ref( $p, $book ) ) . '</span></li>';
	}
	return '<details class="tbe-notice tbe-gospels__chapter"><summary>' . esc_html(
		sprintf(
			/* translators: %d: number of passages */
			_n( 'In the Gospel parallels: %d passage', 'In the Gospel parallels: %d passages', count( $seen ), 'tbe-child' ),
			count( $seen )
		)
	) . '</summary><ul>' . $items . '</ul></details>';
}
