<?php
/**
 * How to cite a passage of the Bible (0.10.67) in SBL, Chicago, MLA and APA style, with a copy button for each and
 * the reference as a BibTeX or RIS file. The files are links that carry their own text, so they need no script.
 * Articles have their own citation box (inc/citations.php).
 *
 * @package tbe-child
 */

defined( 'ABSPATH' ) || exit;

/**
 * The abbreviation of a book: SBL (SBL Handbook of Style), Chicago (its traditional list) or MLA. Two of a kind are
 * written once: [ all three ], or [ SBL, Chicago, MLA ].
 */
function tbe_cite_book( string $slug, string $style ): string {
	$books = array(
		'genesis'         => array( 'Gen', 'Gen.', 'Gen.' ),
		'exodus'          => array( 'Exod', 'Exod.', 'Exod.' ),
		'leviticus'       => array( 'Lev', 'Lev.', 'Lev.' ),
		'numbers'         => array( 'Num', 'Num.', 'Num.' ),
		'deuteronomy'     => array( 'Deut', 'Deut.', 'Deut.' ),
		'joshua'          => array( 'Josh', 'Josh.', 'Josh.' ),
		'judges'          => array( 'Judg', 'Judg.', 'Judg.' ),
		'ruth'            => array( 'Ruth' ),
		'1-samuel'        => array( '1 Sam', '1 Sam.', '1 Sam.' ),
		'2-samuel'        => array( '2 Sam', '2 Sam.', '2 Sam.' ),
		'1-kings'         => array( '1 Kgs', '1 Kings', '1 Kings' ),
		'2-kings'         => array( '2 Kgs', '2 Kings', '2 Kings' ),
		'1-chronicles'    => array( '1 Chr', '1 Chron.', '1 Chron.' ),
		'2-chronicles'    => array( '2 Chr', '2 Chron.', '2 Chron.' ),
		'ezra'            => array( 'Ezra' ),
		'nehemiah'        => array( 'Neh', 'Neh.', 'Neh.' ),
		'esther'          => array( 'Esth', 'Esther', 'Esth.' ),
		'job'             => array( 'Job' ),
		'psalms'          => array( 'Ps', 'Ps.', 'Ps.' ),
		'proverbs'        => array( 'Prov', 'Prov.', 'Prov.' ),
		'ecclesiastes'    => array( 'Eccl', 'Eccles.', 'Eccles.' ),
		'song-of-solomon' => array( 'Song', 'Song of Sol.', 'Song Sol.' ),
		'isaiah'          => array( 'Isa', 'Isa.', 'Isa.' ),
		'jeremiah'        => array( 'Jer', 'Jer.', 'Jer.' ),
		'lamentations'    => array( 'Lam', 'Lam.', 'Lam.' ),
		'ezekiel'         => array( 'Ezek', 'Ezek.', 'Ezek.' ),
		'daniel'          => array( 'Dan', 'Dan.', 'Dan.' ),
		'hosea'           => array( 'Hos', 'Hosea', 'Hos.' ),
		'joel'            => array( 'Joel' ),
		'amos'            => array( 'Amos' ),
		'obadiah'         => array( 'Obad', 'Obad.', 'Obad.' ),
		'jonah'           => array( 'Jonah', 'Jon.', 'Jon.' ),
		'micah'           => array( 'Mic', 'Mic.', 'Mic.' ),
		'nahum'           => array( 'Nah', 'Nah.', 'Nah.' ),
		'habakkuk'        => array( 'Hab', 'Hab.', 'Hab.' ),
		'zephaniah'       => array( 'Zeph', 'Zeph.', 'Zeph.' ),
		'haggai'          => array( 'Hag', 'Hag.', 'Hag.' ),
		'zechariah'       => array( 'Zech', 'Zech.', 'Zech.' ),
		'malachi'         => array( 'Mal', 'Mal.', 'Mal.' ),
		'matthew'         => array( 'Matt', 'Matt.', 'Matt.' ),
		'mark'            => array( 'Mark' ),
		'luke'            => array( 'Luke' ),
		'john'            => array( 'John' ),
		'acts'            => array( 'Acts' ),
		'romans'          => array( 'Rom', 'Rom.', 'Rom.' ),
		'1-corinthians'   => array( '1 Cor', '1 Cor.', '1 Cor.' ),
		'2-corinthians'   => array( '2 Cor', '2 Cor.', '2 Cor.' ),
		'galatians'       => array( 'Gal', 'Gal.', 'Gal.' ),
		'ephesians'       => array( 'Eph', 'Eph.', 'Eph.' ),
		'philippians'     => array( 'Phil', 'Phil.', 'Phil.' ),
		'colossians'      => array( 'Col', 'Col.', 'Col.' ),
		'1-thessalonians' => array( '1 Thess', '1 Thess.', '1 Thess.' ),
		'2-thessalonians' => array( '2 Thess', '2 Thess.', '2 Thess.' ),
		'1-timothy'       => array( '1 Tim', '1 Tim.', '1 Tim.' ),
		'2-timothy'       => array( '2 Tim', '2 Tim.', '2 Tim.' ),
		'titus'           => array( 'Titus' ),
		'philemon'        => array( 'Phlm', 'Philem.', 'Philem.' ),
		'hebrews'         => array( 'Heb', 'Heb.', 'Heb.' ),
		'james'           => array( 'Jas', 'James', 'Jas.' ),
		'1-peter'         => array( '1 Pet', '1 Pet.', '1 Pet.' ),
		'2-peter'         => array( '2 Pet', '2 Pet.', '2 Pet.' ),
		'1-john'          => array( '1 John' ),
		'2-john'          => array( '2 John' ),
		'3-john'          => array( '3 John' ),
		'jude'            => array( 'Jude' ),
		'revelation'      => array( 'Rev', 'Rev.', 'Rev.' ),
	);
	$names = $books[ $slug ] ?? array( (string) ( TBE_Bible::book( $slug )['name'] ?? $slug ) );
	return $names[ array( 'sbl' => 0, 'chicago' => 1, 'mla' => 2 )[ $style ] ?? 0 ] ?? $names[0]; // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing
}

/** "3:16", "3:16–18", "1:40–2:12", with the mark between chapter and verse a style uses. */
function tbe_cite_verses( array $p, string $colon = ':' ): string {
	$out = $p['c1'] . $colon . $p['v1'];
	if ( $p['c1'] !== $p['c2'] ) {
		return $out . '–' . $p['c2'] . $colon . $p['v2'];
	}
	return $out . ( $p['v2'] > $p['v1'] ? '–' . $p['v2'] : '' );
}

/**
 * The citations of a passage in one translation, as HTML with <em> only.
 *
 * @return array<int,array{0:string,1:string,2:string}> Style, where it goes, the citation.
 */
function tbe_passage_citations( array $p, string $translation ): array {
	$t    = TBE_Translations::all()[ $translation ];
	$name = esc_html( $t['name'] );
	$url  = esc_html( TBE_Passage::url( $p ) );
	$site = esc_html( (string) get_bloginfo( 'name' ) );
	$note = __( 'In the text or a note', 'tbe-child' );
	return array(
		array( 'SBL', $note, tbe_cite_book( $p['book'], 'sbl' ) . ' ' . tbe_cite_verses( $p ) . ' (' . $t['short'] . ')' ),
		array( 'Chicago', $note, tbe_cite_book( $p['book'], 'chicago' ) . ' ' . tbe_cite_verses( $p ) . ' (' . $t['short'] . ')' ),
		array( 'MLA', __( 'In the text', 'tbe-child' ), '(<em>' . $name . '</em>, ' . tbe_cite_book( $p['book'], 'mla' ) . ' ' . tbe_cite_verses( $p, '.' ) . ')' ),
		array( 'MLA', __( 'Works cited', 'tbe-child' ), '<em>' . $name . '</em>. ' . $t['year'] . '. <em>' . $site . '</em>, ' . preg_replace( '#^https?://#', '', $url ) . '.' ),
		array( 'APA', __( 'In the text', 'tbe-child' ), '(<em>' . $name . '</em>, ' . $t['year'] . ', ' . esc_html( TBE_Passage::label( $p ) ) . ')' ),
		array( 'APA', __( 'References', 'tbe-child' ), '<em>' . $name . '</em>. (' . $t['year'] . '). ' . $site . '. ' . $url ),
	);
}

/** The reference as a file: 'bib' or 'ris'. */
function tbe_passage_reference_file( array $p, string $translation, string $kind ): string {
	$t     = TBE_Translations::all()[ $translation ];
	$title = str_replace( '–', '-', TBE_Passage::label( $p ) ) . ', ' . $t['name'];
	$site  = html_entity_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	$url   = TBE_Passage::url( $p );
	if ( 'ris' === $kind ) {
		return implode( "\r\n", array( 'TY  - ELEC', 'TI  - ' . $title, 'T2  - ' . $site, 'PY  - ' . $t['year'], 'UR  - ' . $url, 'ER  - ', '' ) );
	}
	$key = $p['book'] . '-' . str_replace( '.', '-', $p['c1'] . '-' . TBE_Passage::range( $p ) ) . '-' . $translation;
	return "@misc{{$key},\n  title = {{$title}},\n  howpublished = {{$site}},\n  year = {{$t['year']}},\n  url = {{$url}}\n}\n";
}

/** The section "Cite this passage", one closed list for each translation shown. @param string[] $translations */
function tbe_passage_cite( array $p, array $translations ): string {
	$out = '';
	foreach ( $translations as $i => $id ) {
		if ( ! TBE_Passage::text( $p, $id ) ) {
			continue;
		}
		$rows = '';
		foreach ( tbe_passage_citations( $p, $id ) as $n => [ $style, $where, $text ] ) {
			$key   = 'cite-' . $id . '-' . $n;
			$rows .= '<div class="tbe-passage__cite"><dt>' . esc_html( $style ) . ' <span class="tbe-muted">' . esc_html( $where ) . '</span></dt><dd><span id="' . esc_attr( $key ) . '">' . wp_kses( $text, array( 'em' => array() ) ) . '</span>'
				/* translators: 1: citation style, 2: where the citation goes */
				. '<span class="tbe-passage__copy" hidden><button type="button" class="tbe-btn" data-tbe-copy="' . esc_attr( $key ) . '" data-done="' . esc_attr__( 'Copied', 'tbe-child' ) . '" data-failed="' . esc_attr__( 'Select and copy it by hand', 'tbe-child' ) . '" aria-label="' . esc_attr( sprintf( __( 'Copy: %1$s, %2$s', 'tbe-child' ), $style, $where ) ) . '">' . esc_html__( 'Copy', 'tbe-child' ) . '</button> <span role="status"></span></span></dd></div>';
		}
		$files = '';
		foreach ( array(
			'bib' => array( 'BibTeX', 'application/x-bibtex' ),
			'ris' => array( 'RIS', 'application/x-research-info-systems' ),
		) as $kind => [ $label, $mime ] ) {
			// esc_url() drops data: addresses, so this one is built from rawurlencode() and escaped as an attribute.
			$files .= '<a download="' . esc_attr( $p['book'] . '-' . $p['c1'] . '-' . TBE_Passage::range( $p ) . '-' . $id . '.' . $kind ) . '" href="' . esc_attr( 'data:' . $mime . ';charset=utf-8,' . rawurlencode( tbe_passage_reference_file( $p, $id, $kind ) ) ) . '">' . esc_html( $label ) . '</a>';
		}
		$out .= '<details class="tbe-notice"' . ( 0 === $i ? ' open' : '' ) . '><summary>' . esc_html( TBE_Translations::all()[ $id ]['name'] ) . '</summary><dl class="tbe-passage__cites">' . $rows . '</dl><p class="tbe-chips">' . $files . '</p></details>';
	}
	return $out;
}
