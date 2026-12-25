<?php
/**
 * Historical Christianity (0.10.73): the councils at /councils/, the creeds at /creeds/, the early Christian movements
 * at /early-christian-movements/ and a timeline of doctrine at /history-of-doctrine/. Since 0.10.74 also the early
 * Christian writers of the Patristic Library, at /patristic-library/. Since 0.10.75 the class also reads the lists of
 * inc/bible-history.php: who wrote each book, the lists of the Bible's books, and the Second Temple writings.
 *
 * Data: data/history/{councils,creeds,movements,timeline,fathers,authors,canon,second-temple}.json; the sources are those of data/hubs/sources.json.
 * tools/test_history.php checks the lists, the links, the quotations of scripture and the prose rules. The filters
 * are GET fields (inc/filters.php); a filtered list has the canonical address of the page.
 *
 * @package tbe-child
 */

defined( 'ABSPATH' ) || exit;

final class TBE_History {

	/** The lists: file and key => address. */
	private const LISTS = array(
		'councils'      => array( 'councils', '/councils/' ),
		'creeds'        => array( 'creeds', '/creeds/' ),
		'movements'     => array( 'movements', '/early-christian-movements/' ),
		'timeline'      => array( 'entries', '/history-of-doctrine/' ),
		'fathers'       => array( 'writers', '/patristic-library/' ),
		'authors'       => array( 'entries', '/who-wrote-the-bible/' ),
		'canon'         => array( 'lists', '/canon-of-scripture/' ),
		'second-temple' => array( 'writings', '/second-temple-judaism/' ),
	);

	/** The view of one entry => its list, for the lists whose entries have pages of their own. */
	public const PAGES = array(
		'council'  => 'councils',
		'movement' => 'movements',
		'father'   => 'fathers',
		'author'   => 'authors',
	);

	/** @return array<string,array> Every entry of a list by id, in the order of the file. */
	public static function all( string $name ): array {
		static $all = array();
		if ( ! isset( $all[ $name ] ) ) {
			$file = isset( self::LISTS[ $name ] ) ? TBE_DIR . '/data/history/' . $name . '.json' : '';
			$read = '' !== $file && is_readable( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions

			$all[ $name ] = is_array( $read ) ? array_column( (array) ( $read[ self::LISTS[ $name ][0] ] ?? array() ), null, 'id' ) : array();
		}
		return $all[ $name ];
	}

	public static function get( string $name, string $id ): ?array {
		return self::all( $name )[ $id ] ?? null;
	}

	/** The address of a list, or of an entry: a page for a council or movement, a place on the page for the others. */
	public static function url( string $name, string $id = '' ): string {
		$own = in_array( $name, self::PAGES, true );
		return home_url( self::LISTS[ $name ][1] . ( '' === $id ? '' : ( $own ? $id . '/' : '#' . $id ) ) );
	}

	/** @return array<string,string> The names of the lists. */
	public static function names(): array {
		return array(
			'timeline'      => __( 'History of Christian doctrine', 'tbe-child' ),
			'councils'      => __( 'Councils of the Church', 'tbe-child' ),
			'creeds'        => __( 'The creeds compared', 'tbe-child' ),
			'movements'     => __( 'Early Christian movements', 'tbe-child' ),
			'fathers'       => __( 'Patristic Library', 'tbe-child' ),
			'authors'       => __( 'Who wrote the Bible?', 'tbe-child' ),
			'canon'         => __( 'The canon of scripture', 'tbe-child' ),
			'second-temple' => __( 'Second Temple Judaism', 'tbe-child' ),
		);
	}

	/** The kinds of council: id => [name, what it means]. */
	public static function kinds(): array {
		return array(
			'first'      => array( __( 'Apostolic', 'tbe-child' ), __( 'The meeting told of in Acts 15. It is not counted among the councils.', 'tbe-child' ) ),
			'ecumenical' => array( __( 'Ecumenical', 'tbe-child' ), __( 'One of the seven that the Catholic and Orthodox churches both count as speaking for the whole Church.', 'tbe-child' ) ),
			'western'    => array( __( 'Western', 'tbe-child' ), __( 'Counted as ecumenical by the Catholic Church alone.', 'tbe-child' ) ),
			'regional'   => array( __( 'Regional', 'tbe-child' ), __( 'A council of one part of the Church, with effects beyond it.', 'tbe-child' ) ),
			'disputed'   => array( __( 'Rejected or disputed', 'tbe-child' ), __( 'Claimed as general in its day, and later set aside or counted by one side only.', 'tbe-child' ) ),
		);
	}

	/** @return array<string,string> The churches that a council can be accepted by. */
	public static function churches(): array {
		return array(
			'catholic'   => __( 'Catholic', 'tbe-child' ),
			'orthodox'   => __( 'Orthodox', 'tbe-child' ),
			'oriental'   => __( 'Oriental Orthodox', 'tbe-child' ),
			'east'       => __( 'Church of the East', 'tbe-child' ),
			'protestant' => __( 'Most Protestant churches', 'tbe-child' ),
		);
	}

	/** @return array<string,string> The periods of the writers. */
	public static function periods(): array {
		return array(
			'apostolic' => __( 'After the apostles, to about 150', 'tbe-child' ),
			'second'    => __( 'The second century', 'tbe-child' ),
			'third'     => __( 'The third century', 'tbe-child' ),
			'fourth'    => __( 'The age of Nicaea', 'tbe-child' ),
			'later'     => __( 'From Augustine to John of Damascus', 'tbe-child' ),
		);
	}

	/** @return array<string,string> The languages the writers wrote in. */
	public static function languages(): array {
		return array(
			'greek'  => __( 'Greek', 'tbe-child' ),
			'latin'  => __( 'Latin', 'tbe-child' ),
			'syriac' => __( 'Syriac', 'tbe-child' ),
		);
	}

	/** @return array<string,string> The subjects of the timeline. */
	public static function strands(): array {
		return array(
			'god'    => __( 'God and the Trinity', 'tbe-child' ),
			'christ' => __( 'Who Jesus is', 'tbe-child' ),
			'spirit' => __( 'The Holy Spirit', 'tbe-child' ),
			'bible'  => __( 'The books of the Bible', 'tbe-child' ),
			'church' => __( 'Church and salvation', 'tbe-child' ),
		);
	}

	/** Every word of an entry that a search looks through. */
	public static function text( array $entry ): string {
		$words = array();
		array_walk_recursive(
			$entry,
			static function ( $value, $key ) use ( &$words ): void {
				if ( is_string( $value ) && ! in_array( $key, array( 'id', 'sources', 'related', 'review', 'updated', 'link', 'url', 'books', 'part', 'status', 'read' ), true ) ) {
					$words[] = $value;
				}
			}
		);
		return wp_strip_all_tags( implode( ' ', $words ) );
	}

	/** The entries of a list that have the words and the value in the field, which may be a list. */
	public static function filter( string $name, string $words, array $fields ): array {
		$terms = tbe_search_terms( $words );
		return array_filter(
			self::all( $name ),
			static function ( array $entry ) use ( $terms, $fields ): bool {
				foreach ( $fields as $field => $value ) {
					if ( '' !== $value && ! in_array( $value, (array) $entry[ $field ], true ) ) {
						return false;
					}
				}
				return tbe_evidence_matches( $terms, self::text( $entry ) );
			}
		);
	}
}

/** The heading of a list page. */
function tbe_history_head( string $name, string $sub, array $paras ): string {
	return '<div class="tbe-reader tbe-hub tbe-evidence tbe-history"><h1 class="tbe-title">' . esc_html( TBE_History::names()[ $name ] ) . '</h1><p class="tbe-title-sub">' . esc_html( $sub ) . '</p>'
		. implode( '', array_map( static fn( $p ) => '<p>' . esc_html( $p ) . '</p>', $paras ) );
}

/** Links to the other history pages. @param string[] $more Paths of studies. */
function tbe_history_related( string $name, array $more = array() ): string {
	$items = '';
	foreach ( TBE_History::names() as $id => $title ) {
		$items .= $id === $name ? '' : '<li><a href="' . esc_url( TBE_History::url( $id ) ) . '">' . esc_html( $title ) . '</a></li>';
	}
	return '<h2 class="tbe-ornament" id="related">' . esc_html__( 'Related pages', 'tbe-child' ) . '</h2><ul class="tbe-hub__list">' . $items . tbe_hub_related_items( $more ) . '</ul>';
}

/** A quotation with the source it is taken from. '' when there is none. */
function tbe_history_quote( array $entry ): string {
	if ( empty( $entry['quote'] ) ) {
		return '';
	}
	$source = TBE_Hubs::source( (string) $entry['quote']['source'] );
	$name   = $source ? esc_html( $source['author'] . ', ' . $source['title'] ) : '';
	return '<figure class="tbe-history__quote"><blockquote><p>' . esc_html( (string) $entry['quote']['text'] ) . '</p></blockquote><figcaption>'
		. ( $source && isset( $source['url'] ) ? '<a href="' . esc_url( (string) $source['url'] ) . '" rel="external noopener">' . $name . '</a>' : $name ) . '</figcaption></figure>';
}

/** A box with what a page judges, and how good the evidence is. */
function tbe_history_assessment( array $assessment ): string {
	return '<h2 class="tbe-ornament" id="assessment">' . esc_html__( 'Our assessment', 'tbe-child' ) . '</h2><div class="tbe-hub__assessment">' . tbe_hub_text( (string) $assessment['text'] )
		. '<p class="tbe-hub__weight"><span>' . esc_html__( 'Evidence:', 'tbe-child' ) . ' <strong>' . esc_html( tbe_hub_labels()['confidence'][ $assessment['confidence'] ] ?? '' ) . '</strong></span></p></div>';
}

/** Facts in two columns. @param array<string,string> $facts Name => HTML. */
function tbe_history_facts( array $facts ): string {
	$out = '';
	foreach ( array_filter( $facts, 'strlen' ) as $name => $value ) {
		$out .= '<div><dt>' . esc_html( (string) $name ) . '</dt><dd>' . $value . '</dd></div>';
	}
	return '<dl class="tbe-history__facts">' . $out . '</dl>';
}

/** Plain statements as a list. @param string[] $items */
function tbe_history_points( array $items ): string {
	return '<ul class="tbe-hub__list">' . implode( '', array_map( static fn( $i ) => tbe_hub_text( (string) $i, 'li' ), $items ) ) . '</ul>';
}

/** The cards of a list. @param array<string,array> $entries */
function tbe_history_cards( string $name, array $entries ): string {
	$out = '<ul class="tbe-hub__cards">';
	foreach ( $entries as $id => $entry ) {
		$kind = '';
		if ( 'councils' === $name ) {
			$kind = ' · ' . TBE_History::kinds()[ $entry['kind'] ][0];
		} elseif ( 'authors' === $name ) {
			$kind = ' · ' . tbe_author_states()[ $entry['status'] ][0];
		}
		$out .= '<li><a class="tbe-hub__card" href="' . esc_url( TBE_History::url( $name, (string) $id ) ) . '"><span class="tbe-history__when">' . esc_html( $entry['date'] . $kind ) . '</span><span class="tbe-hub__cardtitle">' . esc_html( (string) $entry['title'] ) . '</span><span class="tbe-hub__cardtext">' . esc_html( (string) $entry['summary'] ) . '</span></a></li>';
	}
	return $out . '</ul>';
}

/** How many entries a filter found, with a way back to all of them. */
function tbe_history_status( int $found, string $url ): string {
	/* translators: %d: number of entries */
	return tbe_evidence_status( $found ? sprintf( _n( '%d entry', '%d entries', $found, 'tbe-child' ), $found ) : __( 'Nothing matches. Try fewer words or another filter', 'tbe-child' ), $url );
}

/** /councils/: the filters, the councils, and who counts which. */
function tbe_view_councils( array $get ): string {
	$words    = tbe_filter_value( $get, 'q' );
	$kind     = tbe_filter_choice( $get, 'kind', array_keys( TBE_History::kinds() ) );
	$church   = tbe_filter_choice( $get, 'church', array_keys( TBE_History::churches() ) );
	$url      = TBE_History::url( 'councils' );
	$any      = array( '' => __( 'Any', 'tbe-child' ) );
	$filtered = '' !== $words . $kind . $church;
	$found    = TBE_History::filter(
		'councils',
		$words,
		array(
			'kind'     => $kind,
			'accepted' => $church,
		)
	);
	$out      = tbe_history_head(
		'councils',
		__( 'What each decided, who called it, and which churches accept it', 'tbe-child' ),
		array(
			__( 'A council is a meeting of bishops. Those called ecumenical claimed to speak for the whole Church, and the first seven were all called by an emperor or an empress. Their decisions became the rule of faith for millions, and some of them divided Christians for good.', 'tbe-child' ),
			__( 'The list includes councils that were later set aside. They show that the outcome was not always clear to those who were there.', 'tbe-child' ),
		)
	) . tbe_filter_form(
		__( 'Councils', 'tbe-child' ),
		$url,
		tbe_filter_search( 'tbe-co-q', __( 'Words', 'tbe-child' ), $words )
			. tbe_filter_select( 'tbe-co-kind', 'kind', __( 'Kind', 'tbe-child' ), $any + array_map( static fn( $k ) => $k[0], TBE_History::kinds() ), $kind )
			. tbe_filter_select( 'tbe-co-church', 'church', __( 'Accepted by', 'tbe-child' ), $any + TBE_History::churches(), $church ),
		__( 'Show councils', 'tbe-child' )
	);
	$out     .= '<h2 class="tbe-ornament" id="results">' . ( $filtered ? esc_html__( 'Councils found', 'tbe-child' ) : esc_html__( 'The councils in order', 'tbe-child' ) ) . '</h2>'
		. ( $filtered ? tbe_history_status( count( $found ), $url ) : '' ) . tbe_history_cards( 'councils', $found );

	$head = '';
	foreach ( TBE_History::churches() as $name ) {
		$head .= '<th scope="col">' . esc_html( $name ) . '</th>';
	}
	$rows = '';
	foreach ( TBE_History::all( 'councils' ) as $id => $council ) {
		$rows .= '<tr><th scope="row"><a href="' . esc_url( TBE_History::url( 'councils', (string) $id ) ) . '">' . esc_html( (string) $council['title'] ) . '</a></th>';
		foreach ( array_keys( TBE_History::churches() ) as $each ) {
			$rows .= '<td>' . ( in_array( $each, $council['accepted'], true ) ? esc_html__( 'Yes', 'tbe-child' ) : '<span class="tbe-muted">' . esc_html__( 'No', 'tbe-child' ) . '</span>' ) . '</td>';
		}
		$rows .= '</tr>';
	}
	$key = '';
	foreach ( TBE_History::kinds() as [ $name, $what ] ) {
		$key .= '<dt>' . esc_html( $name ) . '</dt><dd>' . esc_html( $what ) . '</dd>';
	}
	return $out . '<h2 class="tbe-ornament" id="accepted">' . esc_html__( 'Which churches accept them', 'tbe-child' ) . '</h2><p>' . esc_html__( 'Yes means that the church holds to what the council taught. Protestant churches accept a council only as far as they find it in agreement with scripture, and they differ among themselves.', 'tbe-child' ) . '</p>'
		. '<div class="tbe-tablewrap" tabindex="0" role="region" aria-label="' . esc_attr__( 'Comparison table', 'tbe-child' ) . '"><table class="tbe-table tbe-hub__table"><thead><tr><th scope="col">' . esc_html__( 'Council', 'tbe-child' ) . '</th>' . $head . '</tr></thead><tbody>' . $rows . '</tbody></table></div>'
		. '<h2 class="tbe-ornament" id="kinds">' . esc_html__( 'The kinds of council', 'tbe-child' ) . '</h2><dl class="tbe-evidence__key">' . $key . '</dl>'
		. tbe_history_related( 'councils' ) . '</div>';
}

/** A page of one council or movement: the parts both have, round the sections of its own. */
function tbe_history_page( string $name, array $entry, string $sub, string $facts, string $body ): string {
	if ( $entry['passages'] ) {
		$body .= '<h2 class="tbe-ornament" id="passages">' . ( in_array( $name, array( 'fathers', 'authors' ), true ) ? esc_html__( 'Passages to read beside this', 'tbe-child' ) : esc_html__( 'Passages in the debate', 'tbe-child' ) ) . '</h2><ul class="tbe-history__passages">' . implode( '', array_map( static fn( $ref ) => '<li>' . tbe_hub_passage( (string) $ref ) . '</li>', $entry['passages'] ) ) . '</ul>';
	}
	$body .= tbe_history_assessment( $entry['assessment'] ) . '<h2 class="tbe-ornament" id="related">' . esc_html__( 'Related pages', 'tbe-child' ) . '</h2><ul class="tbe-hub__list">';
	foreach ( $entry['related'] as $id ) {
		$other = TBE_History::get( $name, (string) $id );
		$body .= $other ? '<li><a href="' . esc_url( TBE_History::url( $name, (string) $id ) ) . '">' . esc_html( (string) $other['title'] ) . '</a> <span class="tbe-muted">' . esc_html( (string) $other['date'] ) . '</span></li>' : '';
	}
	$list  = 'authors' === $name ? 'canon' : 'timeline';
	$body .= '<li><a href="' . esc_url( TBE_History::url( $list ) ) . '">' . esc_html( TBE_History::names()[ $list ] ) . '</a></li></ul>'
		. '<h2 class="tbe-ornament" id="sources">' . esc_html__( 'Sources', 'tbe-child' ) . '</h2>' . tbe_hub_sources( (array) $entry['sources'] );
	$pages = array();
	foreach ( TBE_History::all( $name ) as $id => $each ) {
		$pages[ (string) $id ] = array( TBE_History::url( $name, (string) $id ), (string) $each['title'] );
	}
	$label = TBE_History::names()[ $name ];
	return '<div class="tbe-reader tbe-hub tbe-hub--study tbe-evidence tbe-history"><p class="tbe-eyebrow tbe-center"><a href="' . esc_url( TBE_History::url( $name ) ) . '">' . esc_html( $label ) . '</a></p>'
		. '<h1 class="tbe-title">' . esc_html( (string) $entry['title'] ) . '</h1><p class="tbe-title-sub">' . esc_html( $sub ) . '</p><p class="tbe-history__lead">' . esc_html( (string) $entry['summary'] ) . '</p>' . $facts
		. tbe_hub_contents( $body ) . $body . tbe_hub_pager( $pages, (string) $entry['id'], $label ) . tbe_hub_citation( (string) $entry['title'], TBE_History::url( $name, (string) $entry['id'] ), (string) $entry['updated'] ) . '</div>';
}

/** /councils/{id}/ */
function tbe_view_council( array $c ): string {
	$accepted = array_values( array_intersect_key( TBE_History::churches(), array_flip( $c['accepted'] ) ) );
	$creeds   = '';
	foreach ( TBE_History::all( 'creeds' ) as $id => $creed ) {
		$creeds .= $creed['council'] === $c['id'] ? '<li><a href="' . esc_url( TBE_History::url( 'creeds', (string) $id ) ) . '">' . esc_html( (string) $creed['title'] ) . '</a></li>' : '';
	}
	return tbe_history_page(
		'councils',
		$c,
		(string) $c['question'],
		tbe_history_facts(
			array(
				__( 'Date', 'tbe-child' )          => esc_html( (string) $c['date'] ),
				__( 'Place', 'tbe-child' )         => esc_html( (string) $c['place'] ),
				__( 'Called by', 'tbe-child' )     => esc_html( (string) $c['called_by'] ),
				__( 'Those present', 'tbe-child' ) => esc_html( (string) $c['present'] ),
				__( 'Kind', 'tbe-child' )          => esc_html( TBE_History::kinds()[ $c['kind'] ][0] ),
				__( 'Accepted by', 'tbe-child' )   => esc_html( $accepted ? implode( ', ', $accepted ) : __( 'No church today', 'tbe-child' ) ),
			)
		),
		'<h2 class="tbe-ornament" id="background">' . esc_html__( 'The background', 'tbe-child' ) . '</h2>' . tbe_hub_paras( $c['context'] )
			. '<h2 class="tbe-ornament" id="decided">' . esc_html__( 'What it decided', 'tbe-child' ) . '</h2>' . tbe_history_points( $c['decided'] ) . tbe_history_quote( $c )
			. ( '' !== $creeds ? '<h2 class="tbe-ornament" id="creeds">' . esc_html__( 'The creeds', 'tbe-child' ) . '</h2><ul class="tbe-hub__list">' . $creeds . '</ul>' : '' )
			. '<h2 class="tbe-ornament" id="after">' . esc_html__( 'What came of it', 'tbe-child' ) . '</h2>' . tbe_hub_paras( $c['after'] )
	);
}

/** /early-christian-movements/ */
function tbe_view_movements( array $get ): string {
	$words = tbe_filter_value( $get, 'q' );
	$url   = TBE_History::url( 'movements' );
	$found = TBE_History::filter( 'movements', $words, array() );
	return tbe_history_head(
		'movements',
		__( 'Who they were, what they taught, and how we know', 'tbe-child' ),
		array(
			__( 'In the first centuries people who all called themselves followers of Jesus disagreed about who he was, which God had sent him and which books to read. This page describes fifteen groups.', 'tbe-child' ),
			__( 'Most of them are known chiefly from those who wrote against them. Each page says what our evidence is, because an opponent is not always a fair witness.', 'tbe-child' ),
		)
	) . tbe_filter_form( __( 'Movements', 'tbe-child' ), $url, tbe_filter_search( 'tbe-mo-q', __( 'Words', 'tbe-child' ), $words ), __( 'Show movements', 'tbe-child' ) )
		. '<h2 class="tbe-ornament" id="results">' . ( '' !== $words ? esc_html__( 'Movements found', 'tbe-child' ) : esc_html__( 'The movements', 'tbe-child' ) ) . '</h2>' . ( '' !== $words ? tbe_history_status( count( $found ), $url ) : '' )
		. tbe_history_cards( 'movements', $found ) . tbe_history_related( 'movements', array( 'theology-proper/jesus-and-the-shema' ) ) . '</div>';
}

/** /early-christian-movements/{id}/ */
function tbe_view_movement( array $m ): string {
	return tbe_history_page(
		'movements',
		$m,
		(string) $m['date'],
		tbe_history_facts(
			array(
				__( 'Place', 'tbe-child' )  => esc_html( (string) $m['place'] ),
				__( 'People', 'tbe-child' ) => esc_html( implode( ', ', $m['people'] ) ),
			)
		),
		'<h2 class="tbe-ornament" id="taught">' . esc_html__( 'What they taught', 'tbe-child' ) . '</h2>' . tbe_history_points( $m['taught'] ) . tbe_history_quote( $m )
			. '<h2 class="tbe-ornament" id="known">' . esc_html__( 'How we know', 'tbe-child' ) . '</h2>' . tbe_hub_paras( $m['known'] )
			. '<h2 class="tbe-ornament" id="after">' . esc_html__( 'What became of them', 'tbe-child' ) . '</h2>' . tbe_hub_paras( $m['later'] )
	);
}

/** /patristic-library/: the filters, and the writers in their periods. */
function tbe_view_fathers( array $get ): string {
	$words    = tbe_filter_value( $get, 'q' );
	$period   = tbe_filter_choice( $get, 'period', array_keys( TBE_History::periods() ) );
	$language = tbe_filter_choice( $get, 'language', array_keys( TBE_History::languages() ) );
	$url      = TBE_History::url( 'fathers' );
	$any      = array( '' => __( 'Any', 'tbe-child' ) );
	$found    = TBE_History::filter(
		'fathers',
		$words,
		array(
			'period'   => $period,
			'language' => $language,
		)
	);
	$body     = '';
	foreach ( TBE_History::periods() as $id => $name ) {
		$part  = array_filter( $found, static fn( $w ) => $id === $w['period'] );
		$body .= $part ? '<h2 class="tbe-ornament" id="period-' . esc_attr( $id ) . '">' . esc_html( $name ) . '</h2>' . tbe_history_cards( 'fathers', $part ) : '';
	}
	return tbe_history_head(
		'fathers',
		__( 'The early Christian writers, what they believed, and where to read them', 'tbe-child' ),
		array(
			__( 'The writers of the first centuries are often called the Fathers of the Church. They are the best witnesses to what Christians believed after the apostles, and to the text and the books of the Bible in their time.', 'tbe-child' ),
			__( 'They did not agree about everything, and some of what the earliest of them wrote would later have been called heresy. Each page quotes the writer and links to free English texts of the main works. The translations are old ones, and scholars now use newer editions.', 'tbe-child' ),
		)
	) . tbe_filter_form(
		__( 'Writers', 'tbe-child' ),
		$url,
		tbe_filter_search( 'tbe-fa-q', __( 'Words', 'tbe-child' ), $words )
			. tbe_filter_select( 'tbe-fa-period', 'period', __( 'Period', 'tbe-child' ), $any + TBE_History::periods(), $period )
			. tbe_filter_select( 'tbe-fa-language', 'language', __( 'Language', 'tbe-child' ), $any + TBE_History::languages(), $language ),
		__( 'Show writers', 'tbe-child' )
	) . '<div id="results">' . ( '' !== $words . $period . $language ? tbe_history_status( count( $found ), $url ) : '' ) . $body . '</div>' . tbe_history_related( 'fathers' ) . '</div>';
}

/** /patristic-library/{id}/ */
function tbe_view_father( array $w ): string {
	$works = '';
	foreach ( $w['works'] as $work ) {
		$title  = esc_html( (string) $work['title'] );
		$works .= '<li>' . ( isset( $work['url'] ) ? '<a href="' . esc_url( (string) $work['url'] ) . '" rel="external noopener">' . $title . '</a>' : '<strong>' . $title . '</strong>' ) . '<br>' . esc_html( (string) $work['about'] ) . '</li>';
	}
	return tbe_history_page(
		'fathers',
		$w,
		(string) $w['date'],
		tbe_history_facts(
			array(
				__( 'Place', 'tbe-child' )    => esc_html( (string) $w['place'] ),
				__( 'Language', 'tbe-child' ) => esc_html( TBE_History::languages()[ $w['language'] ] ),
			)
		),
		'<h2 class="tbe-ornament" id="life">' . esc_html__( 'Life', 'tbe-child' ) . '</h2>' . tbe_hub_paras( $w['life'] )
			. '<h2 class="tbe-ornament" id="belief">' . esc_html__( 'On God and Christ', 'tbe-child' ) . '</h2>' . tbe_hub_paras( $w['belief'] ) . tbe_history_quote( $w )
			. '<h2 class="tbe-ornament" id="scripture">' . esc_html__( 'On scripture', 'tbe-child' ) . '</h2>' . tbe_hub_paras( $w['scripture'] )
			. '<h2 class="tbe-ornament" id="works">' . esc_html__( 'Works to read', 'tbe-child' ) . '</h2><p>' . esc_html__( 'The links lead to older English translations at New Advent, a Catholic site.', 'tbe-child' ) . '</p><ul class="tbe-hub__list">' . $works . '</ul>'
	);
}

/** /creeds/: the texts, and the table that sets them side by side. */
function tbe_view_creeds(): string {
	$rows = array(
		'father'   => __( 'The Father', 'tbe-child' ),
		'son'      => __( 'The Son', 'tbe-child' ),
		'begotten' => __( 'The Son and the Father', 'tbe-child' ),
		'spirit'   => __( 'The Holy Spirit', 'tbe-child' ),
		'mary'     => __( 'His birth', 'tbe-child' ),
		'death'    => __( 'His death', 'tbe-child' ),
		'after'    => __( 'The end', 'tbe-child' ),
	);
	$all  = TBE_History::all( 'creeds' );
	$head = '';
	$body = '';
	foreach ( $all as $id => $creed ) {
		$head .= '<th scope="col"><a href="#' . esc_attr( (string) $id ) . '">' . esc_html( (string) $creed['title'] ) . '</a><br><span class="tbe-muted">' . esc_html( (string) $creed['date'] ) . '</span></th>';
	}
	foreach ( $rows as $key => $name ) {
		$body .= '<tr><th scope="row">' . esc_html( $name ) . '</th>' . implode( '', array_map( static fn( $c ) => '<td>' . esc_html( (string) $c['compare'][ $key ] ) . '</td>', $all ) ) . '</tr>';
	}
	$out = '<h2 class="tbe-ornament" id="compared">' . esc_html__( 'Side by side', 'tbe-child' ) . '</h2><div class="tbe-tablewrap" tabindex="0" role="region" aria-label="' . esc_attr__( 'Comparison table', 'tbe-child' ) . '"><table class="tbe-table tbe-hub__table tbe-history__creeds"><thead><tr><th scope="col">' . esc_html__( 'Subject', 'tbe-child' ) . '</th>' . $head . '</tr></thead><tbody>' . $body . '</tbody></table></div>';
	foreach ( $all as $id => $creed ) {
		$source  = TBE_Hubs::source( (string) $creed['text_source'] );
		$council = '' !== $creed['council'] ? TBE_History::get( 'councils', (string) $creed['council'] ) : null;
		$out    .= '<section class="tbe-history__creed" aria-labelledby="' . esc_attr( (string) $id ) . '"><h2 class="tbe-ornament" id="' . esc_attr( (string) $id ) . '">' . esc_html( (string) $creed['title'] ) . '</h2>'
			. '<p class="tbe-history__when">' . esc_html( $creed['date'] . ' · ' . $creed['where'] ) . '</p>' . tbe_hub_text( (string) $creed['summary'] )
			. '<blockquote class="tbe-history__text">' . implode( '', array_map( static fn( $p ) => '<p>' . esc_html( (string) $p ) . '</p>', $creed['text'] ) ) . '</blockquote>'
			. ( $source ? '<p class="tbe-history__source">' . esc_html__( 'Text:', 'tbe-child' ) . ' ' . tbe_hub_source( (string) $creed['text_source'] ) . '</p>' : '' )
			. tbe_hub_paras( $creed['notes'] ) . '<p><strong>' . esc_html__( 'In use:', 'tbe-child' ) . '</strong> ' . esc_html( (string) $creed['used'] ) . '</p>'
			. ( $council ? '<p><a href="' . esc_url( TBE_History::url( 'councils', (string) $council['id'] ) ) . '">' . esc_html( (string) $council['title'] ) . '</a></p>' : '' ) . '</section>';
	}
	$sources = array_values( array_unique( array_merge( ...array_column( $all, 'sources' ) ) ) );
	return tbe_history_head(
		'creeds',
		__( 'Six texts, from the baptism creed of Rome to the Athanasian Creed', 'tbe-child' ),
		array(
			__( 'A creed is a short statement of belief, first made to be said at baptism. Later ones were written to shut out a view that the writers thought false. Read in order, they show which questions had been settled by then and which had not yet been asked.', 'tbe-child' ),
			__( 'The texts are older English translations that anyone may copy.', 'tbe-child' ),
		)
	) . tbe_hub_contents( $out ) . $out . '<h2 class="tbe-ornament" id="sources">' . esc_html__( 'Sources', 'tbe-child' ) . '</h2>' . tbe_hub_sources( $sources ) . tbe_history_related( 'creeds', array( 'theology-proper/jesus-and-the-shema' ) ) . '</div>';
}

/** One entry of the timeline or of the lists of books. @param string $label What it is about. */
function tbe_history_entry( array $e, string $label ): string {
	$more = '';
	if ( isset( $e['link'] ) ) {
		$more = '<p class="tbe-history__source"><a href="' . esc_url( home_url( '/' . $e['link'] . '/' ) ) . '">' . esc_html__( 'Read more on this site', 'tbe-child' ) . '<span class="screen-reader-text">: ' . esc_html( (string) $e['title'] ) . '</span></a></p>';
	}
	return '<li class="tbe-history__entry" id="' . esc_attr( (string) $e['id'] ) . '"><p class="tbe-history__when">' . esc_html( $e['date'] . ' · ' . $label ) . '</p><h3>' . esc_html( (string) $e['title'] ) . '</h3>'
		. '<p>' . esc_html( (string) $e['summary'] ) . '</p>' . tbe_history_quote( $e ) . tbe_hub_text( (string) $e['text'] ) . tbe_hub_refs( (array) ( $e['passages'] ?? array() ) ) . $more
		. '<details class="tbe-history__source"><summary>' . esc_html__( 'Evidence and sources', 'tbe-child' ) . '<span class="screen-reader-text">: ' . esc_html( (string) $e['title'] ) . '</span></summary><p>' . esc_html__( 'Evidence:', 'tbe-child' ) . ' ' . esc_html( tbe_hub_labels()['confidence'][ $e['confidence'] ] ?? '' ) . '</p>' . tbe_hub_sources( (array) $e['sources'] ) . '</details></li>';
}

/** /history-of-doctrine/: the timeline, in its periods. */
function tbe_view_doctrine( array $get ): string {
	$words    = tbe_filter_value( $get, 'q' );
	$strand   = tbe_filter_choice( $get, 'strand', array_keys( TBE_History::strands() ) );
	$url      = TBE_History::url( 'timeline' );
	$filtered = '' !== $words . $strand;
	$found    = TBE_History::filter( 'timeline', $words, array( 'strand' => $strand ) );
	$periods  = array(
		'before-nicaea' => array( 0, 324, __( 'Before Nicaea', 'tbe-child' ) ),
		'councils'      => array( 325, 787, __( 'The age of the councils', 'tbe-child' ) ),
		'after'         => array( 788, 3000, __( 'After the seven councils', 'tbe-child' ) ),
	);
	$body     = '';
	foreach ( $periods as $id => [ $from, $to, $name ] ) {
		$part = array_filter( $found, static fn( $e ) => $e['year'] >= $from && $e['year'] <= $to );
		if ( $part ) {
			$body .= '<h2 class="tbe-ornament" id="' . esc_attr( $id ) . '">' . esc_html( $name ) . '</h2><ol class="tbe-history__timeline">' . implode( '', array_map( static fn( $e ) => tbe_history_entry( $e, TBE_History::strands()[ $e['strand'] ] ), $part ) ) . '</ol>';
		}
	}
	return tbe_history_head(
		'timeline',
		__( 'How belief about God, Jesus and salvation was put into words, from Paul to 1870', 'tbe-child' ),
		array(
			__( 'The doctrine that God is one being in three persons was stated in that form in the fourth century. Christians before then honoured Father, Son and Spirit, and explained them in several ways that later councils would not have allowed. The words of the writers are quoted so that you can see each step.', 'tbe-child' ),
			__( 'Most Christians hold that the later words state more exactly what was believed from the start. Others, inside and outside the churches, see a change in the belief itself. The sources show the change in the words, and readers must judge the rest.', 'tbe-child' ),
		)
	) . tbe_filter_form(
		__( 'Timeline', 'tbe-child' ),
		$url,
		tbe_filter_search( 'tbe-ti-q', __( 'Words', 'tbe-child' ), $words ) . tbe_filter_select( 'tbe-ti-strand', 'strand', __( 'Subject', 'tbe-child' ), array( '' => __( 'Any', 'tbe-child' ) ) + TBE_History::strands(), $strand ),
		__( 'Show entries', 'tbe-child' )
	) . '<div id="results">' . ( $filtered ? tbe_history_status( count( $found ), $url ) : '' ) . $body . '</div>' . tbe_history_related( 'timeline', array( 'theology-proper/jesus-and-the-shema', 'theology-proper/unity-compared', 'peccatism/original-sin' ) ) . '</div>';
}

/** The councils, creeds, movements and timeline in the search page's studies. @param string[] $terms */
function tbe_history_search_items( array $terms ): string {
	$items = '';
	foreach ( $terms ? TBE_History::names() : array() as $name => $label ) {
		foreach ( TBE_History::all( $name ) as $id => $entry ) {
			if ( tbe_evidence_matches( $terms, TBE_History::text( $entry ) ) ) {
				$items .= '<li><a class="tbe-hit__ref" href="' . esc_url( TBE_History::url( $name, (string) $id ) ) . '">' . esc_html( (string) $entry['title'] ) . '</a> <span class="tbe-muted">' . esc_html( $label ) . '</span><br><span class="tbe-hit__text">' . tbe_highlight( (string) $entry['summary'], $terms ) . '</span></li>';
			}
		}
	}
	return $items;
}
