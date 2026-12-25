<?php
/**
 * The page of a verse or passage (0.10.67): /bible/john/3/16/. Everything the site has on those verses in one place:
 * the translations, the Hebrew or Greek word by word, the other texts, the notes and studies that read them, how to
 * cite them, and a picture to share. The address form is in inc/passages.php. Search engines are pointed to the
 * chapter, whose text it repeats. Styles: assets/css/passage.css; script: assets/js/passage.js.
 *
 * @package tbe-child
 */

defined( 'ABSPATH' ) || exit;

/** Passages up to this many verses show their words; a longer one links to the interlinear. */
const TBE_PASSAGE_WORDS = 5;

/** A verse card holds this many characters at most. */
const TBE_CARD_LENGTH = 420;

/** The Hebrew or Greek of a short passage, word by word, and a link to the chapter's interlinear. */
function tbe_passage_words( array $p ): string {
	$hebrew = 'OT' === TBE_Bible::book( $p['book'] )['testament'];
	$out    = '';
	if ( TBE_Passage::size( $p ) <= TBE_PASSAGE_WORDS ) {
		$counts = array( 'variant' => 0 );
		for ( $c = $p['c1']; $c <= $p['c2']; $c++ ) {
			$data          = TBE_Interlinear::chapter( $p['book'], $c );
			[ $from, $to ] = TBE_Passage::span( $p, $c );
			for ( $v = $from; $data && $v <= $to; $v++ ) {
				$line = '';
				foreach ( (array) ( $data['v'][ (string) $v ] ?? array() ) as $word ) {
					$line .= tbe_render_il_word( $word, $hebrew, $counts );
				}
				if ( '' !== $line ) {
					$out .= '<div class="tbe-il__verse"><p class="tbe-il__ref">' . $c . ':' . $v . '</p><div class="tbe-il__words" dir="' . ( $hebrew ? 'rtl' : 'ltr' ) . '">' . $line . '</div></div>';
				}
			}
		}
		if ( '' !== $out ) {
			$out = '<div class="tbe-il tbe-il--' . ( $hebrew ? 'he' : 'gr' ) . ' tbe-il--hide-lemma tbe-il--hide-morph">' . $out . '</div>';
		}
	}
	$links = '';
	for ( $c = $p['c1']; $c <= $p['c2']; $c++ ) {
		if ( TBE_Interlinear::available( $p['book'], $c ) ) {
			$links .= '<a href="' . esc_url( TBE_Interlinear::url( $p['book'], $c ) . '#v' . TBE_Passage::span( $p, $c )[0] ) . '">' . esc_html( TBE_Bible::label( $p['book'], $c ) ) . '</a>';
		}
	}
	return $out . ( '' === $links ? '' : '<div class="tbe-chips"><span>' . esc_html( $hebrew ? __( 'Hebrew interlinear', 'tbe-child' ) : __( 'Greek interlinear', 'tbe-child' ) ) . '</span> ' . $links . '</div>' );
}

/**
 * What the site has on the verses of a passage, as groups of links.
 *
 * @return array<string,array<int,array{0:string,1:string,2:string}>> Address, title and detail, by heading.
 */
function tbe_passage_links( array $p ): array {
	$slug  = $p['book'];
	$texts = array();
	$notes = array();
	$study = array();
	$over  = static fn( int $c1, int $v1, int $c2, int $v2 ): bool => TBE_Passage::overlap(
		$p,
		array(
			'book' => $slug,
			'c1'   => $c1,
			'v1'   => $v1,
			'c2'   => $c2,
			'v2'   => $v2,
		)
	);

	for ( $c = $p['c1']; $c <= $p['c2']; $c++ ) {
		[ $from, $to ] = TBE_Passage::span( $p, $c );
		foreach ( tbe_commentary_for_chapter( $slug, $c ) as $entry ) {
			$vs = (int) get_post_meta( $entry->ID, 'tbe_vstart', true );
			$ve = max( $vs, (int) get_post_meta( $entry->ID, 'tbe_vend', true ) );
			if ( $vs && $vs <= $to && $ve >= $from ) {
				$notes[] = array( (string) get_permalink( $entry ), get_the_title( $entry ), TBE_Bible::label( $slug, $c, $vs, $ve ) );
			}
		}
		$lxx = TBE_Septuagint::for_esv( $slug, $c );
		if ( $lxx ) {
			$texts[] = array( TBE_Septuagint::url( $lxx[0], $lxx[1] ), TBE_Septuagint::label( $lxx[0], $lxx[1] ), __( 'Greek, with Brenton’s English', 'tbe-child' ) );
		}
		if ( tbe_sp_column( $slug, $c ) ) {
			/* translators: %s: passage, such as Genesis 1 */
			$texts[] = array( TBE_Bible::url( $slug, $c, $from ), sprintf( __( 'Samaritan Pentateuch, %s', 'tbe-child' ), TBE_Bible::label( $slug, $c ) ), __( 'choose Samaritan above the text', 'tbe-child' ) );
		}
	}
	foreach ( TBE_Manuscripts::passages() as $id => $m ) {
		if ( $m['book'] === $slug && $over( (int) $m['ref'][0], (int) $m['ref'][1], (int) $m['ref'][2], (int) $m['ref'][3] ) ) {
			$texts[] = array( TBE_Manuscripts::url( (string) $id ), TBE_Manuscripts::label( $m ), __( 'where the Greek manuscripts differ', 'tbe-child' ) );
		}
	}
	foreach ( TBE_Comparisons::all() as $id => $each ) {
		if ( TBE_Passage::touches( $p, array( (string) $each['ref'] ) ) ) {
			$texts[] = array( TBE_Comparisons::url( (string) $id ), TBE_Comparisons::label( $each ), __( 'where the ancient texts differ', 'tbe-child' ) );
		}
	}
	$places = array();
	foreach ( tbe_hebrew_variants() as $item ) {
		if ( $item['b'] === $slug && $over( (int) $item['c'], (int) $item['v'], (int) $item['c'], (int) $item['v'] ) ) {
			$places[ $item['c'] . ':' . $item['v'] ] = true;
		}
	}
	if ( $places ) {
		$texts[] = array( home_url( '/manuscripts/hebrew/' ), __( 'Hebrew: written one way, read another', 'tbe-child' ), implode( ', ', array_keys( $places ) ) );
	}
	$seen = array();
	foreach ( TBE_Gospels::passages() as $id => $g ) {
		foreach ( (array) ( $g['refs'][ $slug ]['ranges'] ?? array() ) as $r ) {
			$key = TBE_Gospels::key( $g );
			if ( ! isset( $seen[ $key ] ) && $over( (int) $r[0], (int) $r[1], (int) $r[2], (int) $r[3] ) ) {
				$seen[ $key ] = true;
				$texts[]      = array( TBE_Gospels::url( (string) $id ), (string) $g['title'], __( 'in the Gospel parallels', 'tbe-child' ) );
			}
		}
	}

	foreach ( array_keys( TBE_Hubs::parents() ) as $hub ) {
		foreach ( TBE_Hubs::topics( (string) $hub ) as $id => $topic ) {
			if ( TBE_Passage::touches( $p, array_merge( (array) $topic['passages'], (array) $topic['see'] ) ) ) {
				$study[] = array( TBE_Hubs::url( (string) $hub, (string) $id ), (string) $topic['title'], (string) TBE_Hubs::parent( (string) $hub )['name'] );
			}
		}
	}
	foreach ( TBE_Theology::sections() as $id => $section ) {
		foreach ( $section['questions'] as $question ) {
			if ( TBE_Passage::touches( $p, array_merge( (array) $question['passages'], (array) $question['see'] ) ) ) {
				$study[] = array( TBE_Theology::url( (string) $id, (string) $question['id'] ), (string) $question['question'], (string) $section['name'] );
			}
		}
	}
	foreach ( TBE_Evidence::all() as $id => $proposition ) {
		if ( TBE_Passage::touches( $p, TBE_Evidence::refs( $proposition ) ) ) {
			$study[] = array( TBE_Evidence::url( (string) $id ), (string) $proposition['statement'], __( 'Evidence', 'tbe-child' ) );
		}
	}
	foreach ( TBE_Difficulties::all() as $id => $difficulty ) {
		if ( TBE_Passage::touches( $p, TBE_Difficulties::refs( $difficulty ) ) ) {
			$study[] = array( TBE_Difficulties::url( (string) $id ), (string) $difficulty['title'], __( 'Difficulties', 'tbe-child' ) );
		}
	}
	foreach ( TBE_Prophecies::all() as $id => $prophecy ) {
		if ( TBE_Passage::touches( $p, TBE_Prophecies::refs( $prophecy ) ) ) {
			$study[] = array( TBE_Prophecies::url( (string) $id ), (string) $prophecy['title'], __( 'Prophecies', 'tbe-child' ) );
		}
	}
	foreach ( TBE_History::PAGES as $list ) {
		foreach ( TBE_History::all( $list ) as $id => $entry ) {
			if ( TBE_Passage::touches( $p, $entry['passages'] ) ) {
				$study[] = array( TBE_History::url( $list, (string) $id ), (string) $entry['title'], TBE_History::names()[ $list ] );
			}
		}
	}
	foreach ( TBE_Lost::all() as $id => $lost ) {
		if ( TBE_Passage::touches( $p, $lost['refs'] ) ) {
			$study[] = array( TBE_Lost::url( (string) $id ), (string) $lost['title'], __( 'Lost books', 'tbe-child' ) );
		}
	}
	foreach ( TBE_Gospel_Tools::narratives() as $id => $narrative ) {
		if ( TBE_Passage::touches( $p, TBE_Gospel_Tools::refs( $narrative ) ) ) {
			$study[] = array( TBE_Gospels::url( (string) $id ), (string) $narrative['title'], __( 'Gospel parallels', 'tbe-child' ) );
		}
	}
	$names = array();
	for ( $c = $p['c1']; $c <= $p['c2']; $c++ ) {
		[ $from, $to ] = TBE_Passage::span( $p, $c );
		for ( $v = $from; $v <= $to; $v++ ) {
			foreach ( TBE_Encyclopedia::in_verse( $slug, $c, $v ) as $row ) {
				$names[ $row[0] ] = array( TBE_Encyclopedia::url( (string) $row[0] ), (string) $row[1], mb_strtolower( TBE_Encyclopedia::kinds()[ $row[2] ] ) );
			}
		}
	}
	return array_filter(
		array(
			__( 'Other texts', 'tbe-child' )       => $texts,
			__( 'Commentary', 'tbe-child' )        => $notes,
			__( 'Studies', 'tbe-child' )           => $study,
			__( 'People and places', 'tbe-child' ) => array_slice( array_values( $names ), 0, 40 ),
		)
	);
}

/** The verse card: a picture drawn in the browser. Only for translations in the public domain, and short passages. */
function tbe_passage_card( array $p ): string {
	$options = '';
	foreach ( TBE_Translations::all() as $id => $t ) {
		$text = $t['free'] ? implode( ' ', TBE_Passage::text( $p, $id ) ) : '';
		if ( '' !== $text && mb_strlen( $text ) <= TBE_CARD_LENGTH ) {
			$options .= '<option value="' . esc_attr( $id ) . '" data-text="' . esc_attr( $text ) . '" data-name="' . esc_attr( $t['name'] ) . '">' . esc_html( $t['name'] ) . '</option>';
		}
	}
	if ( '' === $options ) {
		return '';
	}
	$ref  = TBE_Passage::label( $p );
	$file = $p['book'] . '-' . $p['c1'] . '-' . TBE_Passage::range( $p );
	return '<section class="tbe-card" data-tbe-card data-ref="' . esc_attr( $ref ) . '" data-file="' . esc_attr( $file ) . '" data-site="' . esc_attr( (string) preg_replace( '#^https?://|/$#', '', home_url( '/' ) ) ) . '" hidden>'
		. '<h2 class="tbe-ornament" id="card">' . esc_html__( 'A picture to share', 'tbe-child' ) . '</h2>'
		. '<div class="tbe-card__fields"><p><label for="tbe-card-t">' . esc_html__( 'Translation', 'tbe-child' ) . '</label><select id="tbe-card-t" data-tbe-card-t>' . $options . '</select></p>'
		. '<p><label for="tbe-card-c">' . esc_html__( 'Colours', 'tbe-child' ) . '</label><select id="tbe-card-c" data-tbe-card-c><option value="paper">' . esc_html__( 'Paper', 'tbe-child' ) . '</option><option value="accent">' . esc_html__( 'Accent', 'tbe-child' ) . '</option><option value="ink">' . esc_html__( 'Ink', 'tbe-child' ) . '</option></select></p>'
		. '<p><button type="button" class="tbe-btn tbe-btn--solid" data-tbe-card-save>' . esc_html__( 'Download the picture', 'tbe-child' ) . '</button></p></div>'
		/* translators: %s: passage */
		. '<canvas width="1080" height="1080" role="img" aria-label="' . esc_attr( sprintf( __( 'A card with the words of %s', 'tbe-child' ), $ref ) ) . '"></canvas>'
		. '<p class="tbe-muted">' . esc_html__( 'Cards are offered in the translations that are in the public domain.', 'tbe-child' ) . '</p></section>';
}

/** /bible/{book}/{chapter}/{verses}/. @param array<string,mixed> $get */
function tbe_view_passage( array $p, array $get ): string {
	$book    = TBE_Bible::book( $p['book'] );
	$offered = TBE_Translations::having( $p['book'] );
	$shown   = TBE_Translations::shown( $p['book'] );
	$chosen  = array_values( array_intersect( TBE_Translations::asked( $get, $shown ), $offered ) );
	$chosen  = $chosen ? $chosen : $shown;
	$label   = TBE_Passage::label( $p );
	$query   = $chosen === $shown ? '' : '?t=' . implode( ',', $chosen );
	$single  = 1 === TBE_Passage::size( $p );

	$out  = '<div class="tbe-reader tbe-hub tbe-passage">' . tbe_breadcrumb( $book, $p['c1'] );
	$out .= '<p class="tbe-eyebrow">' . esc_html( $single ? __( 'Verse', 'tbe-child' ) : __( 'Passage', 'tbe-child' ) ) . '</p><h1 class="tbe-title">' . esc_html( $label ) . '</h1>';

	$out .= '<nav class="tbe-pager" aria-label="' . esc_attr__( 'Verse navigation', 'tbe-child' ) . '">';
	foreach ( array(
		-1 => 'prev',
		1  => 'next',
	) as $by => $rel ) {
		$to   = TBE_Passage::step( $p, $by );
		$text = $to ? esc_html( TBE_Passage::label( $to ) ) : '';
		$out .= $to ? '<a class="tbe-pager__' . $rel . '" rel="' . $rel . ' nofollow" href="' . esc_url( TBE_Passage::url( $to ) . $query ) . '">' . ( $by < 0 ? '<span aria-hidden="true">←</span> ' . $text : $text . ' <span aria-hidden="true">→</span>' ) . '</a>' : '<span></span>';
		$out .= $by < 0 ? '<a href="' . esc_url( TBE_Bible::url( $p['book'], $p['c1'], $p['v1'] ) ) . '">' . esc_html__( 'Read it in the chapter', 'tbe-child' ) . '</a>' : '';
	}
	$out .= '</nav>';

	$out .= '<h2 class="tbe-ornament" id="translations">' . esc_html__( 'Translations', 'tbe-child' ) . '</h2>';
	$out .= tbe_passage_rows( $p, $chosen );
	if ( TBE_Passage::size( $p ) >= TBE_Passage::LIMIT ) {
		/* translators: %d: number of verses */
		$out .= '<p class="tbe-notice">' . esc_html( sprintf( __( 'A page shows %d verses at most.', 'tbe-child' ), TBE_Passage::LIMIT ) ) . '</p>';
	}
	$out .= '<form class="tbe-passage__form" method="get" action="' . esc_url( TBE_Passage::url( $p ) ) . '">' . TBE_Translations::choices( $offered, $chosen )
		. '<p class="tbe-passage__buttons"><button type="submit" class="tbe-btn">' . esc_html__( 'Show these', 'tbe-child' ) . '</button> '
		. '<a class="tbe-btn" href="' . esc_url( tbe_compare_url( str_replace( '–', '-', $label ) . ';', $chosen ) ) . '">' . esc_html__( 'Compare with another passage', 'tbe-child' ) . '</a> ' . tbe_passage_print_button() . '</p></form>';

	$words = tbe_passage_words( $p );
	if ( '' !== $words ) {
		$out .= '<h2 class="tbe-ornament" id="words">' . esc_html( 'OT' === $book['testament'] ? __( 'The Hebrew', 'tbe-child' ) : __( 'The Greek', 'tbe-child' ) ) . '</h2>' . $words;
	}

	$i = 0;
	foreach ( tbe_passage_links( $p ) as $heading => $links ) {
		$items = '';
		foreach ( $links as [ $url, $title, $detail ] ) {
			$items .= '<li><a href="' . esc_url( $url ) . '">' . esc_html( $title ) . '</a> <span class="tbe-muted">' . esc_html( $detail ) . '</span></li>';
		}
		$out .= '<h2 class="tbe-ornament" id="on-' . ( ++$i ) . '">' . esc_html( $heading ) . '</h2><ul class="tbe-hub__list">' . $items . '</ul>';
	}

	if ( $p['c1'] === $p['c2'] ) {
		$out .= tbe_graph_link( 'passage', TBE_Graph::passage_id( $p['book'], $p['c1'], $p['v1'], $p['v2'] ), $label );
	}
	$out .= tbe_passage_card( $p );
	$out .= '<h2 class="tbe-ornament" id="cite">' . esc_html__( 'Cite this passage', 'tbe-child' ) . '</h2>' . tbe_passage_cite( $p, $chosen );
	return $out . tbe_copyright_html() . '</div>';
}

/** On a chapter page: its translations side by side, and a field to open one of its verses. */
function tbe_passage_chapter_form( string $slug, int $chapter ): string {
	$p = TBE_Passage::parse( TBE_Bible::label( $slug, $chapter ) );
	if ( ! $p ) {
		return '';
	}
	return '<form class="tbe-passage__open" method="get" action="' . esc_url( home_url( '/' ) ) . '"><input type="hidden" name="tbe_ref" value="' . esc_attr( TBE_Bible::label( $slug, $chapter ) ) . '">'
		. '<a href="' . esc_url( TBE_Passage::url( $p ) ) . '">' . esc_html__( 'Compare translations', 'tbe-child' ) . '</a>'
		. '<label for="tbe-open-verse">' . esc_html__( 'or study a verse', 'tbe-child' ) . '</label><input type="text" id="tbe-open-verse" name="tbe_verse" inputmode="numeric" size="5" maxlength="7" required pattern="[0-9]+(-[0-9]+)?" placeholder="1-3">'
		. '<button type="submit" class="tbe-btn">' . esc_html__( 'Open', 'tbe-child' ) . '</button></form>';
}
