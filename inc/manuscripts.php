<?php
/**
 * Manuscripts: the places where the early Greek manuscripts of the New Testament disagree, shown manuscript by
 * manuscript, at /manuscripts/ and /manuscripts/{passage}/.
 *
 * Data: data/manuscripts/passages.json, built by tools/build_manuscripts.py from the Center for New Testament
 * Restoration's transcriptions (Alan Bunning, CC BY-SA 4.0) and the public-domain English translations on its
 * translation pages. For each passage and each early manuscript that covers the place, the file says whether the
 * passage is written (p), the page survives without it (a), some of its verses are written (s), or the page is
 * lost (l); and it carries the manuscript's own text of the passage and of the verses either side.
 *
 * Since 0.10.69 some passages are places where the copies have different words. data/manuscripts/readings.json,
 * written for the site, says which reading the table looks for, and why it matters. The Old Testament's
 * comparisons are in inc/text-comparisons.php.
 *
 * @package tbe-child
 */

defined( 'ABSPATH' ) || exit;

final class TBE_Manuscripts {

	/** The whole data file, or an empty list when it is missing. */
	public static function data(): array {
		static $data = null;
		if ( null === $data ) {
			$file = TBE_DIR . '/data/manuscripts/passages.json';
			$read = is_readable( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions
			$data = is_array( $read ) && isset( $read['passages'] ) ? $read : array( 'passages' => array() );
		}
		return $data;
	}

	/** @return array<string,array> The passages keyed by id, in the file's order. */
	public static function passages(): array {
		$out = array();
		foreach ( self::data()['passages'] as $p ) {
			if ( TBE_Bible::book( (string) $p['book'] ) ) {
				$out[ (string) $p['id'] ] = $p;
			}
		}
		return $out;
	}

	public static function passage( string $id ): ?array {
		return self::passages()[ $id ] ?? null;
	}

	public static function url( ?string $id = null ): string {
		return home_url( '/manuscripts/' . ( $id ? $id . '/' : '' ) );
	}

	/** "Mark 16:9–20", "John 7:53–8:11", "Mark 9:44, 46". */
	public static function label( array $p ): string {
		[ $c1, $v1, $c2, $v2 ] = array_map( 'intval', $p['ref'] );
		$book                  = TBE_Bible::book( (string) $p['book'] );
		$name                  = $book ? $book['name'] : (string) $p['book'];
		if ( ! empty( $p['only'] ) ) {
			return $name . ' ' . $c1 . ':' . implode( ', ', array_map( 'intval', $p['only'] ) );
		}
		if ( $c1 !== $c2 ) {
			return $name . ' ' . $c1 . ':' . $v1 . '–' . $c2 . ':' . $v2;
		}
		return TBE_Bible::label( (string) $p['book'], $c1, $v1, $v2 );
	}

	/** A data key such as "luke 1:1" as a reference, "Luke 1:1". */
	public static function key_label( string $key ): string {
		if ( ! preg_match( '/^([a-z0-9-]+) (\d+):(\d+)$/', $key, $m ) ) {
			return $key;
		}
		return TBE_Bible::label( $m[1], (int) $m[2], (int) $m[3] );
	}

	/** The passages that touch one chapter. */
	public static function for_chapter( string $slug, int $chapter ): array {
		return array_filter(
			self::passages(),
			static fn( $p ) => $p['book'] === $slug && (int) $p['ref'][0] <= $chapter && (int) $p['ref'][2] >= $chapter
		);
	}

	/**
	 * What each passage is: a title and one plain sentence. Written for the site; the counts come from the data.
	 *
	 * @return array{0:string,1:string}
	 */
	public static function about( string $id ): array {
		$about   = array(
			'mark-16-9-20'   => array( __( 'The long ending of Mark', 'tbe-child' ), __( 'Twelve verses after Mark 16:8 that tell of Jesus appearing after the empty tomb, the commission, the signs that follow believers and the ascension.', 'tbe-child' ) ),
			'john-7-53-8-11' => array( __( 'The woman caught in adultery', 'tbe-child' ), __( 'The story that ends “Let him who is without sin among you cast the first stone”, set between John 7:52 and 8:12.', 'tbe-child' ) ),
			'luke-22-43-44'  => array( __( 'The angel and the sweat like blood', 'tbe-child' ), __( 'Two verses on the Mount of Olives: an angel strengthens Jesus, and his sweat falls like drops of blood.', 'tbe-child' ) ),
			'luke-23-34'     => array( __( '“Father, forgive them”', 'tbe-child' ), __( 'The prayer from the cross, “Father, forgive them, for they know not what they do”, at the start of Luke 23:34.', 'tbe-child' ) ),
			'matthew-6-13'   => array( __( 'The ending of the Lord’s Prayer', 'tbe-child' ), __( 'The closing words “For thine is the kingdom, and the power, and the glory, for ever. Amen.”', 'tbe-child' ) ),
			'luke-3-22'      => array( __( '“Today I have begotten you”', 'tbe-child' ), __( 'At Jesus’ baptism, does the voice from heaven say “You are my beloved Son; with you I am well pleased”, or quote Psalm 2:7, “You are my Son; today I have begotten you”? The second reading could be taken to mean that Jesus became God’s Son at his baptism. Here “has it” means a manuscript reads “today I have begotten you”.', 'tbe-child' ) ),
			'1-timothy-3-16' => array( __( '“God was manifested in the flesh”', 'tbe-child' ), __( 'Does the hymn begin “God was manifested in the flesh” or “He who was manifested in the flesh”? In capitals the two differ by a stroke: ΟΣ, “who”, and ΘΣ, the usual short form of ΘΕΟΣ, “God”. Here “has it” means a manuscript reads “God”.', 'tbe-child' ) ),
			'1-john-5-7-8'   => array( __( 'The three witnesses in heaven', 'tbe-child' ), __( 'The words “in heaven, the Father, the Word, and the Holy Ghost: and these three are one”, the only verse that names the three together as one.', 'tbe-child' ) ),
			'john-5-4'       => array( __( 'The angel at the pool', 'tbe-child' ), __( 'The verse that explains the pool of Bethesda: an angel stirred the water, and the first one in was healed.', 'tbe-child' ) ),
			'acts-8-37'      => array( __( 'The Ethiopian’s confession', 'tbe-child' ), __( 'Philip’s condition for baptism and the answer “I believe that Jesus Christ is the Son of God.”', 'tbe-child' ) ),
			'matthew-17-21'  => array( __( 'Prayer and fasting', 'tbe-child' ), __( '“This kind goes not out but by prayer and fasting.”', 'tbe-child' ) ),
			'matthew-18-11'  => array( __( 'To save the lost', 'tbe-child' ), __( '“For the Son of man is come to save that which was lost.”', 'tbe-child' ) ),
			'matthew-23-14'  => array( __( 'Widows’ houses', 'tbe-child' ), __( 'A woe on those who devour widows’ houses and make long prayers for show.', 'tbe-child' ) ),
			'mark-7-16'      => array( __( 'Ears to hear', 'tbe-child' ), __( '“If any man have ears to hear, let him hear.”', 'tbe-child' ) ),
			'mark-9-44-46'   => array( __( 'Where the worm dies not', 'tbe-child' ), __( 'Two verses that repeat “where their worm dies not, and the fire is not quenched”, which also stands in Mark 9:48.', 'tbe-child' ) ),
			'mark-11-26'     => array( __( 'Forgiveness withheld', 'tbe-child' ), __( '“But if ye do not forgive, neither will your Father which is in heaven forgive your trespasses.”', 'tbe-child' ) ),
			'mark-15-28'     => array( __( 'Numbered with the transgressors', 'tbe-child' ), __( 'A verse that applies Isaiah 53:12 to the crucifixion.', 'tbe-child' ) ),
			'luke-17-36'     => array( __( 'Two in the field', 'tbe-child' ), __( '“Two men shall be in the field; the one shall be taken, and the other left.”', 'tbe-child' ) ),
			'luke-23-17'     => array( __( 'The release at the feast', 'tbe-child' ), __( 'The note that Pilate had to release one prisoner at the feast.', 'tbe-child' ) ),
			'acts-15-34'     => array( __( 'Silas stays', 'tbe-child' ), __( '“It pleased Silas to abide there still.”', 'tbe-child' ) ),
			'acts-28-29'     => array( __( 'The Jews depart', 'tbe-child' ), __( 'The Jews leave Paul in Rome, arguing among themselves.', 'tbe-child' ) ),
			'romans-16-24'   => array( __( 'A second grace', 'tbe-child' ), __( '“The grace of our Lord Jesus Christ be with you all. Amen.”', 'tbe-child' ) ),
		);
		$reading = self::reading( $id );
		return $about[ $id ] ?? ( $reading ? array( (string) $reading['title'], (string) $reading['what'] ) : array( $id, '' ) );
	}

	/**
	 * What data/manuscripts/readings.json says of a place where the copies have different words (0.10.69): the
	 * reading the table looks for, the translations, the later copies, the reasons and the sources. Null for a
	 * verse or a phrase that some copies have and others leave out, which about() describes.
	 */
	public static function reading( string $id ): ?array {
		static $all = null;
		if ( null === $all ) {
			$file = TBE_DIR . '/data/manuscripts/readings.json';
			$read = is_readable( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions
			$all  = is_array( $read ) ? (array) ( $read['readings'] ?? array() ) : array();
		}
		return $all[ $id ] ?? null;
	}

	/**
	 * The name and date of a manuscript, by its number. Others show the number alone.
	 *
	 * @return array{0:string,1:string}
	 */
	public static function witness( string $sig ): array {
		$known = array(
			'01'   => array( __( 'Codex Sinaiticus', 'tbe-child' ), __( '4th century', 'tbe-child' ) ),
			'02'   => array( __( 'Codex Alexandrinus', 'tbe-child' ), __( '5th century', 'tbe-child' ) ),
			'03'   => array( __( 'Codex Vaticanus', 'tbe-child' ), __( '4th century', 'tbe-child' ) ),
			'04'   => array( __( 'Codex Ephraemi Rescriptus', 'tbe-child' ), __( '5th century', 'tbe-child' ) ),
			'05'   => array( __( 'Codex Bezae', 'tbe-child' ), __( 'about 400', 'tbe-child' ) ),
			'029'  => array( __( 'Codex Borgianus', 'tbe-child' ), __( '5th century', 'tbe-child' ) ),
			'032'  => array( __( 'Codex Washingtonianus', 'tbe-child' ), __( 'about 400', 'tbe-child' ) ),
			'P45'  => array( __( 'Papyrus 45', 'tbe-child' ), __( '3rd century', 'tbe-child' ) ),
			'P46'  => array( __( 'Papyrus 46', 'tbe-child' ), __( 'about 200', 'tbe-child' ) ),
			'P66'  => array( __( 'Papyrus 66', 'tbe-child' ), __( 'about 200', 'tbe-child' ) ),
			'P69'  => array( __( 'Papyrus 69', 'tbe-child' ), __( '3rd century', 'tbe-child' ) ),
			'P75'  => array( __( 'Papyrus 75', 'tbe-child' ), __( '3rd century', 'tbe-child' ) ),
			'P5'   => array( __( 'Papyrus 5', 'tbe-child' ), __( '3rd century', 'tbe-child' ) ),
			'P64'  => array( __( 'Papyrus 64', 'tbe-child' ), __( 'about 200', 'tbe-child' ) ),
			'P71'  => array( __( 'Papyrus 71', 'tbe-child' ), __( '4th century', 'tbe-child' ) ),
			'P72'  => array( __( 'Papyrus 72', 'tbe-child' ), __( '3rd or 4th century', 'tbe-child' ) ),
			'P86'  => array( __( 'Papyrus 86', 'tbe-child' ), __( '4th century', 'tbe-child' ) ),
			'P106' => array( __( 'Papyrus 106', 'tbe-child' ), __( '3rd century', 'tbe-child' ) ),
			'P120' => array( __( 'Papyrus 120', 'tbe-child' ), __( '4th century', 'tbe-child' ) ),
			'P141' => array( __( 'Papyrus 141', 'tbe-child' ), __( '3rd century', 'tbe-child' ) ),
			'0171' => array( __( 'Manuscript 0171', 'tbe-child' ), __( 'about 300', 'tbe-child' ) ),
			'059'  => array( __( 'Manuscript 059', 'tbe-child' ), __( '4th or 5th century', 'tbe-child' ) ),
			'P4'   => array( __( 'Papyrus 4', 'tbe-child' ), __( 'about 200', 'tbe-child' ) ),
			'P133' => array( __( 'Papyrus 133', 'tbe-child' ), __( '3rd century', 'tbe-child' ) ),
			'0323' => array( __( 'Manuscript 0323', 'tbe-child' ), __( '4th or 5th century', 'tbe-child' ) ),
		);
		if ( isset( $known[ $sig ] ) ) {
			return $known[ $sig ];
		}
		$name = 'P' === $sig[0] ? sprintf( /* translators: %s: papyrus number */ __( 'Papyrus %s', 'tbe-child' ), substr( $sig, 1 ) ) : sprintf( /* translators: %s: manuscript number */ __( 'Manuscript %s', 'tbe-child' ), $sig );
		return array( $name, '' );
	}

	/**
	 * The photographs of one passage's manuscripts, from data/manuscripts/images.json: only those fetched (with a
	 * licence) whose file is in the theme.
	 */
	public static function images( string $id ): array {
		return array_values( array_filter( self::photographs(), static fn( $i ) => ( $i['passage'] ?? '' ) === $id ) );
	}

	/** The photographs of one manuscript, wherever they are shown; those chosen for its own page come first. */
	public static function images_of( string $ms ): array {
		$mine = array_values( array_filter( self::photographs(), static fn( $i ) => ( $i['ms'] ?? '' ) === $ms ) );
		usort( $mine, static fn( $a, $b ) => ( 'witness' === $b['passage'] ) <=> ( 'witness' === $a['passage'] ) );
		return $mine;
	}

	/** Every photograph that has its licence and whose file is in the theme. */
	private static function photographs(): array {
		static $all = null;
		if ( null === $all ) {
			$file = TBE_DIR . '/data/manuscripts/images.json';
			$read = is_readable( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions
			$all  = is_array( $read ) ? (array) ( $read['images'] ?? array() ) : array();
		}
		return array_values(
			array_filter(
				$all,
				static fn( $i ) => ! empty( $i['license'] ) && ! empty( $i['src'] ) && is_readable( TBE_DIR . '/' . $i['src'] )
			)
		);
	}

	/**
	 * The evidence two printed apparatuses give for a passage, from data/manuscripts/editions.json: 'ubs' (The
	 * Greek New Testament, United Bible Societies) and 'swanson' (Swanson, New Testament Greek Manuscripts:
	 * Matthew). Each has its page, the page image and the readings with their manuscripts.
	 *
	 * @return array{sources:array,ubs:?array,swanson:?array}
	 */
	public static function apparatus( string $id ): array {
		static $all = null;
		if ( null === $all ) {
			$file = TBE_DIR . '/data/manuscripts/editions.json';
			$read = is_readable( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions
			$all  = is_array( $read ) ? $read : array();
		}
		return array(
			'sources' => (array) ( $all['sources'] ?? array() ),
			'ubs'     => $all['ubs'][ $id ] ?? null,
			'swanson' => $all['swanson'][ $id ] ?? null,
		);
	}

	/** What a UBS letter rating says about the printed text. */
	public static function rating( string $letter ): string {
		$words = array(
			'A' => __( 'the editors are certain of their text', 'tbe-child' ),
			'B' => __( 'the editors are almost certain of their text', 'tbe-child' ),
			'C' => __( 'the editors found it hard to decide', 'tbe-child' ),
			'D' => __( 'the editors found it very hard to decide', 'tbe-child' ),
		);
		return $words[ $letter ] ?? '';
	}

	/** The printed editions, in the order shown. */
	public static function editions(): array {
		return array(
			'KJTR' => __( 'Textus Receptus (the Greek behind the King James Version)', 'tbe-child' ),
			'RP'   => __( 'Byzantine text (Robinson and Pierpont)', 'tbe-child' ),
			'WH'   => __( 'Westcott and Hort (1881)', 'tbe-child' ),
			'SR'   => __( 'Statistical Restoration (CNTR)', 'tbe-child' ),
		);
	}

	/** How many early manuscripts have the passage, lack it, have part of it. @return array{p:int,a:int,s:int,l:int} */
	public static function counts( array $p ): array {
		$c = array(
			'p' => 0,
			'a' => 0,
			's' => 0,
			'l' => 0,
		);
		foreach ( (array) $p['mss'] as $m ) {
			++$c[ $m['s'] ];
		}
		return $c;
	}

	/** Whether a variant's page exists: a passage's id, "hebrew/" and a comparison's, or '' for a variant without a page. */
	public static function has_page( string $id ): bool {
		return '' === $id || null !== self::passage( $id ) || ( str_starts_with( $id, 'hebrew/' ) && null !== TBE_Comparisons::get( substr( $id, 7 ) ) );
	}

	/** The word for a state; for a place where the copies have different words, the reading is named. */
	public static function state_label( string $state, string $reading = '' ): string {
		if ( '' !== $reading && in_array( $state, array( 'p', 'a' ), true ) ) {
			/* translators: %s: words of a verse, such as nor the Son */
			return 'p' === $state ? sprintf( __( 'Has “%s”', 'tbe-child' ), $reading ) : __( 'Does not have it', 'tbe-child' );
		}
		switch ( $state ) {
			case 'p':
				return __( 'Has it', 'tbe-child' );
			case 'a':
				return __( 'Does not have it', 'tbe-child' );
			case 's':
				return __( 'Has some of it', 'tbe-child' );
			default:
				return __( 'Page lost', 'tbe-child' );
		}
	}

	/** Manuscripts in a sensible order: the great codices by number, then the papyri, then the rest. */
	public static function order( array $mss ): array {
		uksort(
			$mss,
			static function ( $a, $b ) {
				$rank = static fn( $s ) => 'P' === $s[0] ? array( 1, (int) substr( $s, 1 ) ) : array( 0, (int) $s );
				return $rank( (string) $a ) <=> $rank( (string) $b );
			}
		);
		return $mss;
	}
}

/** The credit every manuscripts page carries, as the CNTR licence asks. */
function tbe_manuscripts_credit(): string {
	return '<p class="tbe-muted tbe-ms__credit">' . wp_kses_post(
		sprintf(
			/* translators: 1: link to CNTR, 2: link to the licence */
			__( 'Manuscript transcriptions by Alan Bunning and the %1$s, used under %2$s. The tables on this page are built from them and are shared under the same licence. English wording from the public-domain KJV, World English Bible and Berean Standard Bible.', 'tbe-child' ),
			'<a href="https://greekcntr.org/manuscripts/" rel="noopener">Center for New Testament Restoration</a>',
			'<a href="https://creativecommons.org/licenses/by-sa/4.0/" rel="noopener">CC BY-SA 4.0</a>'
		)
	) . '</p>';
}

/** The photographs of a passage's manuscripts, each with its caption and its Commons credit. */
function tbe_manuscripts_gallery( string $id ): string {
	return tbe_manuscripts_figures( TBE_Manuscripts::images( $id ) );
}

/** Photographs of manuscripts with their captions and credits. @param array<int,array> $images */
function tbe_manuscripts_figures( array $images ): string {
	if ( ! $images ) {
		return '';
	}
	$uri = defined( 'TBE_URI' ) ? TBE_URI : '';
	$out = '<h2 class="tbe-ornament">' . esc_html__( 'The pages themselves', 'tbe-child' ) . '</h2><div class="tbe-ms__gallery">';
	foreach ( $images as $i ) {
		[ $name ] = TBE_Manuscripts::witness( (string) $i['ms'] );
		$author   = trim( (string) ( $i['author'] ?? '' ) );
		$by       = ( '' !== $author && false === stripos( $author, 'unknown' ) ) ? $author . '. ' : '';
		$credit   = esc_html( $by ) . sprintf(
			/* translators: 1: licence, 2: link to the image's page at its source */
			__( '%1$s, from %2$s.', 'tbe-child' ),
			esc_html( (string) $i['license'] ),
			'<a href="' . esc_url( (string) $i['page'] ) . '" rel="noopener">' . esc_html( (string) ( $i['via'] ?? 'Wikimedia Commons' ) ) . '</a>'
		);
		$big  = $uri . '/' . $i['src'];
		$lbox = function_exists( 'tbe_lightbox_attrs' ) ? tbe_lightbox_attrs( 'manuscripts', trim( (string) $i['caption'] . ' ' . wp_strip_all_tags( $credit ) ) ) : '';
		$out .= '<figure class="tbe-ms__figure"><a href="' . esc_url( '' !== $lbox ? $big : (string) $i['page'] ) . '"' . ( '' !== $lbox ? $lbox : ' rel="noopener"' ) . '><img src="' . esc_url( $uri . '/' . $i['src'] ) . '" width="' . (int) $i['width'] . '" height="' . (int) $i['height'] . '" loading="lazy" decoding="async" alt="' . esc_attr( sprintf( /* translators: %s: manuscript name */ __( 'A page of %s', 'tbe-child' ), $name ) ) . '"></a>'
			. '<figcaption>' . esc_html( (string) $i['caption'] ) . ' <span class="tbe-muted">' . $credit . '</span></figcaption></figure>';
	}
	return $out . '</div>';
}

/** One printed apparatus's evidence: its readings, its page image and a link to the whole book. */
function tbe_manuscripts_book( array $entry, array $source, string $intro ): string {
	$uri = defined( 'TBE_URI' ) ? TBE_URI : '';
	$pdf = (string) ( $source['pdf'] ?? '' );
	$out = '<div class="tbe-ms__book"><p>' . $intro . '</p><dl class="tbe-ms__readings">';
	foreach ( (array) $entry['readings'] as $r ) {
		$out .= '<dt>' . esc_html( (string) $r[0] ) . '</dt><dd>' . esc_html( (string) $r[1] ) . '</dd>';
	}
	$out .= '</dl>';
	if ( ! empty( $entry['img'] ) && is_readable( TBE_DIR . '/' . $entry['img'] ) ) {
		$link = '' !== $pdf ? $pdf . '#page=' . (int) $entry['pdf'] : $uri . '/' . $entry['img'];
		$lbox = function_exists( 'tbe_lightbox_attrs' ) ? tbe_lightbox_attrs( 'scan-' . sanitize_key( (string) ( $source['title'] ?? 'page' ) ), sprintf( /* translators: 1: book title, 2: page number */ __( '%1$s, page %2$d', 'tbe-child' ), (string) ( $source['title'] ?? '' ), (int) $entry['page'] ) ) : '';
		$out .= '<details class="tbe-ms__scan"><summary>' . esc_html( sprintf( /* translators: %d: page number */ __( 'See the page (page %d)', 'tbe-child' ), (int) $entry['page'] ) ) . '</summary>'
			. '<a href="' . esc_url( '' !== $lbox ? $uri . '/' . $entry['img'] : $link ) . '"' . ( '' !== $lbox ? $lbox : ' rel="noopener"' ) . '><img src="' . esc_url( $uri . '/' . $entry['img'] ) . '" width="' . (int) $entry['w'] . '" height="' . (int) $entry['h'] . '" loading="lazy" decoding="async" alt="' . esc_attr( sprintf( /* translators: 1: book title, 2: page number */ __( '%1$s, page %2$d', 'tbe-child' ), (string) ( $source['title'] ?? '' ), (int) $entry['page'] ) ) . '"></a>'
			. ( '' !== $lbox && '' !== $pdf ? '<p class="tbe-ms__pdf"><a href="' . esc_url( $link ) . '" rel="noopener">' . esc_html__( 'Open the book at this page (PDF)', 'tbe-child' ) . '</a></p>' : '' )
			. '</details>';
	}
	return $out . '</div>';
}

/** The evidence from the printed apparatuses: later manuscripts as well as early ones. */
function tbe_manuscripts_apparatus( string $id ): string {
	$app = TBE_Manuscripts::apparatus( $id );
	if ( ! $app['ubs'] && ! $app['swanson'] ) {
		return '';
	}
	$out  = '<h2 class="tbe-ornament">' . esc_html__( 'Later manuscripts too', 'tbe-child' ) . '</h2>';
	$out .= '<p class="tbe-muted">' . esc_html__( 'The table above stops at about AD 400. The printed apparatuses below cite the later Greek manuscripts as well, by their standard numbers.', 'tbe-child' ) . '</p>';
	if ( $app['ubs'] ) {
		$src    = (array) ( $app['sources']['ubs'] ?? array() );
		$letter = (string) $app['ubs']['rating'];
		$intro  = sprintf(
			/* translators: 1: book title, 2: page number, 3: rating letter, 4: what the rating means */
			esc_html__( '%1$s (United Bible Societies), page %2$d. Rating %3$s: %4$s.', 'tbe-child' ),
			'<cite>' . esc_html( (string) ( $src['title'] ?? '' ) ) . '</cite>',
			(int) $app['ubs']['page'],
			'<strong>{' . esc_html( $letter ) . '}</strong>',
			esc_html( TBE_Manuscripts::rating( $letter ) )
		);
		$out .= tbe_manuscripts_book( $app['ubs'], $src, $intro );
	}
	if ( $app['swanson'] ) {
		$src   = (array) ( $app['sources']['swanson'] ?? array() );
		$intro = sprintf(
			/* translators: 1: author, 2: book title, 3: page number */
			esc_html__( '%1$s, %2$s, page %3$d.', 'tbe-child' ),
			esc_html( (string) ( $src['author'] ?? '' ) ),
			'<cite>' . esc_html( (string) ( $src['title'] ?? '' ) ) . '</cite>',
			(int) $app['swanson']['page']
		);
		$out .= tbe_manuscripts_book( $app['swanson'], $src, $intro );
	}
	$out .= '<details class="tbe-ms__key"><summary>' . esc_html__( 'How to read the manuscript numbers', 'tbe-child' ) . '</summary><ul>'
		. '<li>' . esc_html__( '𝔓 and a number: a papyrus. A capital letter, or a number starting with 0: a parchment manuscript in capitals. A plain number: a later manuscript in small letters. l and a number: a lectionary, a book of readings for church services.', 'tbe-child' ) . '</li>'
		. '<li>' . esc_html__( 'ℵ is Codex Sinaiticus, A Alexandrinus, B Vaticanus, C Ephraemi, D Bezae, W Washingtonianus.', 'tbe-child' ) . '</li>'
		. '<li>' . esc_html__( 'f1 and f13: two families of closely related later manuscripts. Byz: the Byzantine text, the reading of most later manuscripts. Lect: most lectionaries.', 'tbe-child' ) . '</li>'
		. '<li>' . esc_html__( 'After a manuscript: * the first scribe; c, 1, 2 a later corrector; mg in the margin; v.r. as a variant reading; vid apparently, where the page is damaged; txt in the text. A manuscript in brackets reads almost the same.', 'tbe-child' ) . '</li>'
		. '</ul></details>';
	return $out;
}

/** /manuscripts/: every passage, with how many early manuscripts have it. */
function tbe_view_manuscripts(): string {
	$out      = '<div class="tbe-reader tbe-ms">';
	$out     .= '<h1 class="tbe-title">' . esc_html__( 'Manuscripts', 'tbe-child' ) . '</h1>';
	$out     .= '<p class="tbe-center tbe-muted">' . esc_html__( 'Places where the Greek manuscripts of the New Testament disagree: mostly verses and words that the King James Version prints and the earliest surviving copies leave out, and a few readings that scribes changed. Each page sets the manuscripts side by side, in their own words, line by line.', 'tbe-child' ) . '</p>';
	$out     .= '<p class="tbe-center"><a class="tbe-btn" href="' . esc_url( home_url( '/manuscripts/hebrew/' ) ) . '">' . esc_html__( 'The Hebrew Bible: written one way, read another', 'tbe-child' ) . ' <span aria-hidden="true">→</span></a></p>';
	$passages = TBE_Manuscripts::passages();
	if ( ! $passages ) {
		return $out . '<p class="tbe-notice">' . esc_html__( 'The manuscript data has not been built yet.', 'tbe-child' ) . '</p></div>';
	}
	$out  .= tbe_picture( 'manuscripts' );
	$out  .= '<p class="tbe-center"><a class="tbe-btn" href="' . esc_url( TBE_Witnesses::url() ) . '">' . esc_html__( 'The manuscripts themselves', 'tbe-child' ) . '</a></p>';
	$words = array_filter( $passages, static fn( $p ) => null !== TBE_Manuscripts::reading( (string) $p['id'] ) );
	$out  .= '<h2 class="tbe-ornament" id="passages">' . esc_html__( 'Verses and phrases that some copies leave out', 'tbe-child' ) . '</h2>' . tbe_manuscripts_table( array_diff_key( $passages, $words ), __( 'Passages', 'tbe-child' ) );
	$out  .= '<h2 class="tbe-ornament" id="readings">' . esc_html__( 'Places where the copies have different words', 'tbe-child' ) . '</h2>'
		. '<p>' . esc_html__( 'Each row counts the early copies that have one reading, the one in quotation marks. The page gives the others, and the reasons for and against each.', 'tbe-child' ) . '</p>' . tbe_manuscripts_table( $words, __( 'Readings', 'tbe-child' ) );
	$out  .= '<p class="tbe-muted">' . esc_html__( 'Early manuscripts are the Greek copies made up to about AD 400 that survive at this place. A copy whose page is lost here is not counted either way.', 'tbe-child' ) . '</p>';
	$out  .= '<h2 class="tbe-ornament" id="hebrew">' . esc_html__( 'The Old Testament: four ancient texts', 'tbe-child' ) . '</h2>'
		. '<p>' . esc_html__( 'The Hebrew Bible has come down in the traditional Hebrew text, the Samaritan Pentateuch, the Greek translation and the Dead Sea Scrolls. These pages set them side by side where they differ.', 'tbe-child' ) . '</p>' . tbe_comparisons_list();
	return $out . tbe_manuscripts_credit() . '</div>';
}

/** A table of passages with how many early copies have the words. @param array<string,array> $passages */
function tbe_manuscripts_table( array $passages, string $label ): string {
	$rows = '';
	foreach ( $passages as $id => $p ) {
		[ $title ] = TBE_Manuscripts::about( (string) $id );
		$reading   = TBE_Manuscripts::reading( (string) $id );
		$c         = TBE_Manuscripts::counts( $p );
		$rows     .= '<tr><td><a href="' . esc_url( TBE_Manuscripts::url( (string) $id ) ) . '">' . esc_html( TBE_Manuscripts::label( $p ) ) . '</a><br><span class="tbe-muted">' . esc_html( $title ) . '</span></td>'
			. ( $reading ? '<td>“' . esc_html( (string) $reading['reading'] ) . '”</td>' : '' )
			. '<td>' . (int) ( $c['p'] + $c['s'] ) . '</td><td>' . (int) $c['a'] . '</td></tr>';
	}
	return '<div class="tbe-tablewrap" role="region" tabindex="0" aria-label="' . esc_attr( $label ) . '"><table class="tbe-table tbe-ms__index"><thead><tr><th scope="col">' . esc_html__( 'Passage', 'tbe-child' ) . '</th>'
		. ( isset( $reading ) ? '<th scope="col">' . esc_html__( 'Reading', 'tbe-child' ) . '</th>' : '' )
		. '<th scope="col">' . esc_html__( 'Early manuscripts that have it', 'tbe-child' ) . '</th><th scope="col">' . esc_html__( 'That do not', 'tbe-child' ) . '</th></tr></thead><tbody>' . $rows . '</tbody></table></div>';
}

/** Why the reading matters: the later copies, the reasons and the sources. '' for a passage without them. */
function tbe_manuscripts_reasons( string $id ): string {
	$reading = TBE_Manuscripts::reading( $id );
	if ( ! $reading ) {
		return '';
	}
	return '<h2 class="tbe-ornament" id="reasons">' . esc_html__( 'Which reading is older?', 'tbe-child' ) . '</h2>'
		. '<p><strong>' . esc_html__( 'Later copies and translations.', 'tbe-child' ) . '</strong> ' . esc_html( (string) $reading['later'] ) . '</p><p>' . esc_html( (string) $reading['why'] ) . '</p>'
		. '<h2 class="tbe-ornament" id="sources">' . esc_html__( 'Sources', 'tbe-child' ) . '</h2>' . tbe_hub_sources( (array) $reading['sources'] );
}

/**
 * The studies and notes that read the verses of a variant: what a reading bears on.
 *
 * @param int[] $ref First chapter and verse, last chapter and verse.
 */
function tbe_manuscripts_bearing( string $book, array $ref ): string {
	$p = TBE_Passage::make( $book, (int) $ref[0], (int) $ref[1], (int) $ref[2], (int) $ref[3] );
	if ( ! $p ) {
		return '';
	}
	$items = '';
	$links = tbe_passage_links( $p );
	foreach ( array( __( 'Studies', 'tbe-child' ), __( 'Commentary', 'tbe-child' ) ) as $group ) {
		foreach ( $links[ $group ] ?? array() as [ $url, $title, $where ] ) {
			$items .= '<li><a href="' . esc_url( $url ) . '">' . esc_html( $title ) . '</a> <span class="tbe-muted">' . esc_html( $where ) . '</span></li>';
		}
	}
	return '' === $items ? '' : '<h2 class="tbe-ornament" id="bearing">' . esc_html__( 'What it bears on', 'tbe-child' ) . '</h2><p>' . esc_html__( 'The studies and notes on this site that read these verses.', 'tbe-child' ) . '</p><ul class="tbe-hub__list">' . $items . '</ul>';
}

/** /manuscripts/{passage}/: the evidence, manuscript by manuscript. */
function tbe_view_manuscript_passage( array $p ): string {
	$id               = (string) $p['id'];
	[ $title, $what ] = TBE_Manuscripts::about( $id );
	[ $c1 ]           = array_map( 'intval', $p['ref'] );
	$c                = TBE_Manuscripts::counts( $p );
	$reading          = TBE_Manuscripts::reading( $id );
	$wording          = (string) ( $reading['reading'] ?? '' );

	$out  = '<div class="tbe-reader tbe-ms tbe-ms--passage">';
	$out .= '<nav class="tbe-breadcrumb" aria-label="' . esc_attr__( 'Breadcrumb', 'tbe-child' ) . '"><a href="' . esc_url( TBE_Manuscripts::url() ) . '">' . esc_html__( 'Manuscripts', 'tbe-child' ) . '</a></nav>';
	$out .= '<p class="tbe-eyebrow">' . esc_html( TBE_Manuscripts::label( $p ) ) . '</p>';
	$out .= '<h1 class="tbe-title">' . esc_html( $title ) . '</h1>';
	$out .= '<p class="tbe-center">' . esc_html( $what ) . '</p>';
	$out .= '<p class="tbe-center tbe-ms__summary"><strong>' . esc_html(
		sprintf(
			/* translators: 1: manuscripts that have it, 2: manuscripts that do not, 3: words of a verse */
			$reading ? __( 'Early manuscripts that survive here: %1$d with “%3$s”, %2$d without.', 'tbe-child' ) : __( 'Of the early manuscripts that survive here, %1$d have it and %2$d do not.', 'tbe-child' ),
			$c['p'] + $c['s'],
			$c['a'],
			$wording
		)
	) . '</strong></p>';
	$out .= '<p class="tbe-center"><a class="tbe-btn" href="' . esc_url( TBE_Bible::url( (string) $p['book'], $c1, (int) $p['ref'][1] ) ) . '">' . esc_html__( 'Read it in the Bible', 'tbe-child' ) . '</a></p>';

	// The wording in question, in English.
	$en = (array) ( $p['en'] ?? array() );
	if ( $en ) {
		$out .= '<h2 class="tbe-ornament">' . esc_html__( 'The words in question', 'tbe-child' ) . '</h2><div class="tbe-ms__en">';
		foreach ( $en as $key => $tr ) {
			$kjv = (string) ( $tr['KJV'] ?? '' );
			if ( '' === $kjv ) {
				continue;
			}
			$out .= '<p><span class="tbe-vn">' . esc_html( TBE_Manuscripts::key_label( (string) $key ) ) . '</span> ' . esc_html( $kjv ) . '</p>';
		}
		$long  = count( $en ) > 2;
		$notes = array(
			'luke-3-22' => __( 'King James Version, which here follows nearly every Greek manuscript. Codex Bezae, several Latin manuscripts and early writers from Justin onward read the words of Psalm 2:7 in its place: “You are my Son; today I have begotten you.”', 'tbe-child' ),
		);
		$out  .= '<p class="tbe-muted">' . esc_html( $notes[ $id ] ?? $reading['note'] ?? __( 'King James Version. Modern translations made from the early manuscripts print these words in brackets, move them to a footnote, or leave them out.', 'tbe-child' ) ) . '</p>';
		$out  .= ( $long ? '<details class="tbe-ms__more"><summary>' . esc_html__( 'Two modern translations', 'tbe-child' ) . '</summary>' : '' ) . '<ul class="tbe-ms__modern">';
		foreach ( array(
			'WEB' => __( 'World English Bible', 'tbe-child' ),
			'BSB' => __( 'Berean Standard Bible', 'tbe-child' ),
		) as $code => $name ) {
			$texts = array();
			foreach ( $en as $key => $tr ) {
				$texts[] = (string) ( $tr[ $code ] ?? '' );
			}
			$has  = array_filter( $texts, static fn( $t ) => '' !== $t );
			$out .= '<li><strong>' . esc_html( $name ) . ':</strong> ' . ( $has ? esc_html( implode( ' ', $has ) ) : '<em>' . esc_html__( 'not printed in the text', 'tbe-child' ) . '</em>' ) . '</li>';
		}
		$out .= '</ul>' . ( $long ? '</details>' : '' ) . '</div>';
	}

	$out .= tbe_manuscripts_gallery( $id );

	// The table.
	$out .= '<h2 class="tbe-ornament">' . esc_html__( 'The early manuscripts', 'tbe-child' ) . '</h2>';
	$out .= '<div class="tbe-tablewrap" role="region" tabindex="0" aria-label="' . esc_attr__( 'Early manuscripts', 'tbe-child' ) . '"><table class="tbe-table tbe-ms__table"><thead><tr><th scope="col">' . esc_html__( 'Manuscript', 'tbe-child' ) . '</th><th scope="col">' . esc_html__( 'Date', 'tbe-child' ) . '</th><th scope="col">' . esc_html__( 'This passage', 'tbe-child' ) . '</th></tr></thead><tbody>';
	foreach ( TBE_Manuscripts::order( (array) $p['mss'] ) as $sig => $m ) {
		[ $name, $date ] = TBE_Manuscripts::witness( (string) $sig );
		$note            = ! empty( $m['c'] ) ? ' <span class="tbe-muted">' . esc_html__( '(a later hand corrected it)', 'tbe-child' ) . '</span>' : '';
		$out            .= '<tr class="tbe-ms__row tbe-ms__row--' . esc_attr( (string) $m['s'] ) . '"><th scope="row"><a href="#ms-' . esc_attr( (string) $sig ) . '">' . esc_html( $name ) . '</a> <span class="tbe-muted">' . esc_html( (string) $sig ) . '</span></th><td>' . esc_html( $date ) . '</td><td><span class="tbe-ms__state">' . esc_html( TBE_Manuscripts::state_label( (string) $m['s'], $wording ) ) . '</span>' . $note . '</td></tr>';
	}
	$out .= '</tbody></table></div>';

	// The printed editions.
	$out .= '<h2 class="tbe-ornament">' . esc_html__( 'The printed Greek editions', 'tbe-child' ) . '</h2><ul class="tbe-ms__eds">';
	foreach ( TBE_Manuscripts::editions() as $code => $name ) {
		$state = (string) ( $p['eds'][ $code ] ?? '' );
		if ( '' === $state ) {
			continue;
		}
		$out .= '<li class="tbe-ms__ed tbe-ms__ed--' . esc_attr( $state ) . '"><strong>' . esc_html( $name ) . ':</strong> ' . esc_html( $reading ? sprintf( /* translators: %s: words of a verse */ 'p' === $state ? __( 'prints “%s”', 'tbe-child' ) : __( 'does not print “%s”', 'tbe-child' ), $wording ) : ( 'p' === $state ? __( 'prints it as part of the text', 'tbe-child' ) : __( 'does not print it as part of the text', 'tbe-child' ) ) ) . '</li>';
	}
	$out .= '</ul>' . ( $reading ? '' : '<p class="tbe-muted">' . esc_html__( 'Westcott and Hort print some of these passages in double brackets, as later additions; here that counts as not part of the text.', 'tbe-child' ) . '</p>' ) . tbe_manuscripts_reasons( $id );

	$out .= tbe_manuscripts_apparatus( $id );

	// Each manuscript's own words.
	$out .= '<h2 class="tbe-ornament">' . esc_html__( 'What each manuscript says', 'tbe-child' ) . '</h2>';
	$out .= '<p class="tbe-muted">' . esc_html__( 'The first scribe’s text, line by line as it stands on the page, in the capital-less Greek of the transcription. The verses either side are shown so you can see where the passage would go.', 'tbe-child' ) . '</p>';
	foreach ( TBE_Manuscripts::order( (array) $p['mss'] ) as $sig => $m ) {
		if ( empty( $m['t'] ) ) {
			continue;
		}
		[ $name, $date ] = TBE_Manuscripts::witness( (string) $sig );
		$out            .= '<details class="tbe-ms__text" id="ms-' . esc_attr( (string) $sig ) . '"><summary><strong>' . esc_html( $name ) . '</strong> <span class="tbe-muted">' . esc_html( trim( $sig . ( '' !== $date ? ', ' . $date : '' ) ) ) . '</span> · ' . esc_html( TBE_Manuscripts::state_label( (string) $m['s'], $wording ) ) . '</summary>';
		$about           = TBE_Witnesses::by_number( (string) $sig );
		$out            .= $about ? '<p class="tbe-ms__about"><a href="' . esc_url( TBE_Witnesses::url( (string) $about['id'] ) ) . '">' . esc_html( sprintf( /* translators: %s: manuscript */ __( 'About %s: its history, its date and where it is', 'tbe-child' ), $name ) ) . '</a></p>' : '';
		foreach ( (array) $m['t'] as $key => $lines ) {
			$inside = isset( $m['v'][ preg_replace( '/^[a-z0-9-]+ /', '', (string) $key ) ] ) && 0 === strpos( (string) $key, (string) $p['book'] . ' ' );
			$out   .= '<div class="tbe-ms__verse' . ( $inside ? ' tbe-ms__verse--in' : '' ) . '"><p class="tbe-ms__ref">' . esc_html( TBE_Manuscripts::key_label( (string) $key ) ) . '</p><p class="tbe-ms__greek" lang="grc">' . implode( '<br>', array_map( 'esc_html', (array) $lines ) ) . '</p></div>';
		}
		if ( 'a' === $m['s'] ) {
			$out .= '<p class="tbe-ms__gap">' . ( 'words' === $p['kind'] ? esc_html__( 'The verse is here, and it does not have the words in question.', 'tbe-child' ) : esc_html__( 'The passage is not in this manuscript: the text runs straight from the verse before it to the verse after.', 'tbe-child' ) ) . '</p>';
		}
		$out .= '</details>';
	}
	return $out . tbe_manuscripts_bearing( (string) $p['book'], $p['ref'] ) . tbe_manuscripts_credit() . '</div>';
}

/** Under a chapter's heading: a line for each manuscripts page about it. */
function tbe_manuscripts_chapter_note( string $slug, int $chapter ): string {
	$out = '';
	foreach ( TBE_Manuscripts::for_chapter( $slug, $chapter ) as $id => $p ) {
		$c       = TBE_Manuscripts::counts( $p );
		$reading = TBE_Manuscripts::reading( (string) $id );
		$out    .= '<li><a href="' . esc_url( TBE_Manuscripts::url( $id ) ) . '">' . esc_html( TBE_Manuscripts::label( $p ) ) . '</a>: ' . esc_html(
			sprintf(
				/* translators: 1: manuscripts that have it, 2: manuscripts that do not, 3: words of a verse */
				$reading ? __( '%1$d early manuscripts have “%3$s”, %2$d do not', 'tbe-child' ) : __( '%1$d early manuscripts have it, %2$d do not', 'tbe-child' ),
				$c['p'] + $c['s'],
				$c['a'],
				(string) ( $reading['reading'] ?? '' )
			)
		) . '</li>';
	}
	foreach ( TBE_Comparisons::for_chapter( $slug, $chapter ) as $id => $each ) {
		$out .= '<li><a href="' . esc_url( TBE_Comparisons::url( (string) $id ) ) . '">' . esc_html( TBE_Comparisons::label( $each ) ) . '</a>: ' . esc_html( (string) $each['title'] ) . '</li>';
	}
	return '' === $out ? '' : '<aside class="tbe-ms__note" aria-label="' . esc_attr__( 'Manuscripts', 'tbe-child' ) . '"><p><strong>' . esc_html__( 'The manuscripts differ here.', 'tbe-child' ) . '</strong></p><ul>' . $out . '</ul></aside>';
}

/* Hebrew: written and read (0.10.29) ------------------------------------------------------------------------ */

/** The places where the Hebrew text is written one way and read another, from data/manuscripts/hebrew.json. */
function tbe_hebrew_variants(): array {
	static $items = null;
	if ( null === $items ) {
		$file  = TBE_DIR . '/data/manuscripts/hebrew.json';
		$data  = is_readable( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions
		$items = is_array( $data ) ? (array) ( $data['items'] ?? array() ) : array();
	}
	return $items;
}

/** The page /manuscripts/hebrew/: every place, book by book, the differences of meaning first in each book. */
function tbe_view_manuscripts_hebrew(): string {
	$items   = tbe_hebrew_variants();
	$kinds   = array(
		'Q' => __( 'Written and read differ', 'tbe-child' ),
		'X' => __( 'A word only some copies have', 'tbe-child' ),
		'R' => __( 'Restored from other manuscripts', 'tbe-child' ),
		'E' => __( 'Another edition reads', 'tbe-child' ),
	);
	$count   = static fn( string $k ): int => count( array_filter( $items, static fn( $i ) => $k === $i['k'] ) );
	$meaning = count( array_filter( $items, static fn( $i ) => ! empty( $i['m'] ) ) );
	$he      = static fn( string $w ): string => '<bdi lang="he" dir="rtl" class="tbe-ms-he__he">' . esc_html( $w ) . '</bdi>';

	$out  = '<div class="tbe-reader tbe-ms tbe-ms-he">';
	$out .= '<nav class="tbe-breadcrumb" aria-label="' . esc_attr__( 'Breadcrumb', 'tbe-child' ) . '"><a href="' . esc_url( TBE_Manuscripts::url() ) . '">' . esc_html__( 'Manuscripts', 'tbe-child' ) . '</a></nav>';
	$out .= '<p class="tbe-eyebrow">' . esc_html__( 'The Hebrew Bible', 'tbe-child' ) . '</p>';
	$out .= '<h1 class="tbe-title">' . esc_html__( 'Written one way, read another', 'tbe-child' ) . '</h1>';
	$out .= '<p class="tbe-title-sub">' . esc_html(
		sprintf(
			/* translators: 1: total places, 2: written and read, 3: of meaning */
			__( 'The Hebrew text printed in Bibles, the Leningrad Codex of 1008, is not one text. In %2$s places its scribes wrote one word and marked another to be read aloud: the written form (ketiv) and the read form (qere). In others a word is missing and restored from other manuscripts, or only some copies have it. %1$s places in all; in %3$s the two forms say different things.', 'tbe-child' ),
			number_format_i18n( count( $items ) ),
			number_format_i18n( $count( 'Q' ) ),
			number_format_i18n( $meaning )
		)
	) . '</p>';

	$out .= '<h2 class="tbe-ornament" id="compared">' . esc_html__( 'Where the ancient texts differ', 'tbe-child' ) . '</h2>' . tbe_comparisons_list()
		. '<h2 class="tbe-ornament" id="places">' . esc_html__( 'Every place with two forms', 'tbe-child' ) . '</h2>';

	// Genesis 18:22 is the best known: one of the "corrections of the scribes".
	$out .= '<aside class="tbe-notice"><p><strong>' . esc_html__( 'Genesis 18:22.', 'tbe-child' ) . '</strong> ' . wp_kses_post(
		sprintf(
			/* translators: %s: link to the verse */
			__( 'The text reads “Abraham stood yet before the LORD”. Another Hebrew edition gives the earlier reading, that the LORD stood before Abraham: the rabbis counted this among the “corrections of the scribes” (tiqqune sopherim), made because a god standing before a man seemed unfitting. %s.', 'tbe-child' ),
			'<a href="' . esc_url( TBE_Interlinear::url( 'genesis', 18 ) . '#v22' ) . '">' . esc_html__( 'See it word by word', 'tbe-child' ) . '</a>'
		)
	) . '</p></aside>';

	$out .= '<ul class="tbe-ms-he__kinds">';
	foreach ( $kinds as $k => $label ) {
		$out .= '<li><strong>' . esc_html( $label ) . '</strong> ' . esc_html( number_format_i18n( $count( $k ) ) ) . '</li>';
	}
	$out .= '</ul>';

	$by_book = array();
	foreach ( $items as $item ) {
		$by_book[ $item['b'] ][] = $item;
	}
	foreach ( $by_book as $slug => $list ) {
		usort( $list, static fn( $a, $b ) => ( $b['m'] <=> $a['m'] ) ?: ( array( $a['c'], $a['v'] ) <=> array( $b['c'], $b['v'] ) ) );
		$book = TBE_Bible::book( (string) $slug );
		$m    = count( array_filter( $list, static fn( $i ) => ! empty( $i['m'] ) ) );
		$out .= '<details class="tbe-box tbe-ms-he__book" id="' . esc_attr( (string) $slug ) . '"><summary>' . esc_html( $book ? (string) $book['name'] : (string) $slug ) . ' <span class="tbe-muted">' . esc_html( sprintf( /* translators: 1: places, 2: of meaning */ __( '%1$d places, %2$d of meaning', 'tbe-child' ), count( $list ), $m ) ) . '</span></summary>';
		$out .= '<div class="tbe-tablewrap"><table class="tbe-table"><thead><tr><th scope="col">' . esc_html__( 'Verse', 'tbe-child' ) . '</th><th scope="col">' . esc_html__( 'Printed (read)', 'tbe-child' ) . '</th><th scope="col">' . esc_html__( 'The other form', 'tbe-child' ) . '</th><th scope="col">' . esc_html__( 'Kind', 'tbe-child' ) . '</th></tr></thead><tbody>';
		foreach ( $list as $i ) {
			$ref  = TBE_Bible::label( (string) $slug, (int) $i['c'], (int) $i['v'] );
			$out .= '<tr' . ( ! empty( $i['m'] ) ? ' class="is-meaning"' : '' ) . '><th scope="row"><a href="' . esc_url( TBE_Interlinear::url( (string) $slug, (int) $i['c'] ) . '#v' . (int) $i['v'] ) . '">' . esc_html( $ref ) . '</a></th>'
				. '<td>' . $he( (string) $i['he'] ) . ' <span class="tbe-muted">' . esc_html( (string) $i['g'] ) . '</span></td>'
				. '<td>' . ( '' !== (string) $i['ohe'] ? $he( (string) $i['ohe'] ) . ' <span class="tbe-muted">' . esc_html( (string) $i['og'] ) . '</span>' : '<span class="tbe-muted">' . esc_html__( 'not given', 'tbe-child' ) . '</span>' ) . '</td>'
				. '<td>' . esc_html( (string) ( $kinds[ $i['k'] ] ?? $i['k'] ) ) . '</td></tr>';
		}
		$out .= '</tbody></table></div></details>';
	}
	$out .= '<p class="tbe-copyright">' . esc_html__( 'From the Hebrew word-by-word data of STEPBible (TAHOT), based on work at Tyndale House Cambridge, CC BY 4.0, as used by this site’s interlinear.', 'tbe-child' ) . '</p>';
	return $out . '</div>';
}
