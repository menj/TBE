<?php
/**
 * How the Bible came to be (0.10.75): who wrote each book at /who-wrote-the-bible/, how the list of books was fixed
 * at /canon-of-scripture/, and the Jewish writings between the Testaments at /second-temple-judaism/.
 *
 * Data: data/history/{authors,canon,second-temple}.json, read by TBE_History (inc/history.php), whose page parts these
 * views use. tools/test_history.php checks them. The filters are GET fields (inc/filters.php).
 *
 * @package tbe-child
 */

defined( 'ABSPATH' ) || exit;

/** @return array<string,string> The parts of the Bible that the authorship pages are grouped by. */
function tbe_author_parts(): array {
	return array(
		'law'      => __( 'The Law', 'tbe-child' ),
		'history'  => __( 'The histories', 'tbe-child' ),
		'writings' => __( 'Poetry and wisdom', 'tbe-child' ),
		'prophets' => __( 'The Prophets', 'tbe-child' ),
		'gospels'  => __( 'The Gospels and Acts', 'tbe-child' ),
		'paul'     => __( 'Letters in the name of Paul', 'tbe-child' ),
		'letters'  => __( 'Other letters and Revelation', 'tbe-child' ),
	);
}

/** How the traditional author stands today: id => [name, what it means]. */
function tbe_author_states(): array {
	return array(
		'accepted'  => array( __( 'Named author accepted', 'tbe-child' ), __( 'Most scholars accept that the person named in the book wrote it, or stands behind it.', 'tbe-child' ) ),
		'part'      => array( __( 'Accepted in part', 'tbe-child' ), __( 'Some of the book is widely accepted as the work of a person it names, and other parts are by others.', 'tbe-child' ) ),
		'doubted'   => array( __( 'Traditional author doubted', 'tbe-child' ), __( 'A person is named by the book or by tradition, and many or most scholars doubt it.', 'tbe-child' ) ),
		'anonymous' => array( __( 'No author named', 'tbe-child' ), __( 'The book does not say who wrote it, and any name comes from later tradition.', 'tbe-child' ) ),
	);
}

/** @return array<string,string> The kinds of Second Temple writing. */
function tbe_temple_kinds(): array {
	return array(
		'apocalypse'  => __( 'Visions', 'tbe-child' ),
		'retelling'   => __( 'The Bible told again', 'tbe-child' ),
		'wisdom'      => __( 'Wisdom and psalms', 'tbe-child' ),
		'story'       => __( 'Stories', 'tbe-child' ),
		'history'     => __( 'Histories and thinkers', 'tbe-child' ),
		'community'   => __( 'Writings of the Qumran group', 'tbe-child' ),
		'documents'   => __( 'Papers', 'tbe-child' ),
		'translation' => __( 'Translation', 'tbe-child' ),
	);
}

/** The authorship entry that covers a book of the 66, or null. */
function tbe_author_of( string $book ): ?array {
	foreach ( TBE_History::all( 'authors' ) as $entry ) {
		if ( in_array( $book, $entry['books'], true ) ) {
			return $entry;
		}
	}
	return null;
}

/** On a book's page: a line that leads to who wrote it. */
function tbe_author_line( array $book ): string {
	$entry = tbe_author_of( (string) $book['slug'] );
	return $entry ? '<p class="tbe-author-line"><strong>' . esc_html__( 'Who wrote it?', 'tbe-child' ) . '</strong> ' . esc_html( (string) $entry['summary'] ) . ' <a href="' . esc_url( TBE_History::url( 'authors', (string) $entry['id'] ) ) . '">'
		/* translators: %s: name of a book or group of books */
		. esc_html( sprintf( __( 'The authorship of %s', 'tbe-child' ), (string) $entry['title'] ) ) . '</a></p>' : '';
}

/** /who-wrote-the-bible/ */
function tbe_view_authors( array $get ): string {
	$words  = tbe_filter_value( $get, 'q' );
	$part   = tbe_filter_choice( $get, 'part', array_keys( tbe_author_parts() ) );
	$status = tbe_filter_choice( $get, 'status', array_keys( tbe_author_states() ) );
	$url    = TBE_History::url( 'authors' );
	$any    = array( '' => __( 'Any', 'tbe-child' ) );
	$found  = TBE_History::filter(
		'authors',
		$words,
		array(
			'part'   => $part,
			'status' => $status,
		)
	);
	$body   = '';
	foreach ( tbe_author_parts() as $id => $name ) {
		$group = array_filter( $found, static fn( $e ) => $id === $e['part'] );
		$body .= $group ? '<h2 class="tbe-ornament" id="part-' . esc_attr( $id ) . '">' . esc_html( $name ) . '</h2>' . tbe_history_cards( 'authors', $group ) : '';
	}
	$key = '';
	foreach ( tbe_author_states() as [ $name, $what ] ) {
		$key .= '<dt>' . esc_html( $name ) . '</dt><dd>' . esc_html( $what ) . '</dd>';
	}
	return tbe_history_head(
		'authors',
		__( 'What each book says of its author, what tradition says, and what the evidence shows', 'tbe-child' ),
		array(
			__( 'Many books of the Bible do not say who wrote them. The names that we know them by were often given later, and in some cases the name in the book itself is doubted. These pages cover all sixty-six books.', 'tbe-child' ),
			__( 'Each page keeps apart what the book claims, what later tradition added, and what scholars have argued since. Where they disagree, both sides are given. To doubt an author is not to say that a book is worthless, and to accept one does not prove what it says.', 'tbe-child' ),
		)
	) . tbe_filter_form(
		__( 'Books', 'tbe-child' ),
		$url,
		tbe_filter_search( 'tbe-au-q', __( 'Words', 'tbe-child' ), $words )
			. tbe_filter_select( 'tbe-au-part', 'part', __( 'Part of the Bible', 'tbe-child' ), $any + tbe_author_parts(), $part )
			. tbe_filter_select( 'tbe-au-status', 'status', __( 'The author today', 'tbe-child' ), $any + array_map( static fn( $s ) => $s[0], tbe_author_states() ), $status ),
		__( 'Show books', 'tbe-child' )
	) . '<div id="results">' . ( '' !== $words . $part . $status ? tbe_history_status( count( $found ), $url ) : '' ) . $body . '</div>'
		. '<h2 class="tbe-ornament" id="labels">' . esc_html__( 'What the labels mean', 'tbe-child' ) . '</h2><dl class="tbe-evidence__key">' . $key . '</dl>' . tbe_history_related( 'authors', array( 'bibliology/inspiration', 'bibliology/canon' ) ) . '</div>';
}

/** /who-wrote-the-bible/{id}/ */
function tbe_view_author( array $a ): string {
	$books = array();
	foreach ( $a['books'] as $slug ) {
		$book    = TBE_Bible::book( (string) $slug );
		$books[] = $book ? '<a href="' . esc_url( TBE_Bible::url( (string) $slug ) ) . '">' . esc_html( (string) $book['name'] ) . '</a>' : '';
	}
	return tbe_history_page(
		'authors',
		$a,
		(string) $a['date'],
		tbe_history_facts(
			array(
				__( 'Books', 'tbe-child' )            => implode( ', ', array_filter( $books ) ),
				__( 'Date', 'tbe-child' )             => esc_html( (string) $a['date'] ),
				__( 'The author today', 'tbe-child' ) => esc_html( tbe_author_states()[ $a['status'] ][0] ),
			)
		),
		'<h2 class="tbe-ornament" id="says">' . esc_html__( 'What the book says', 'tbe-child' ) . '</h2>' . tbe_hub_paras( $a['says'] )
			. '<h2 class="tbe-ornament" id="tradition">' . esc_html__( 'What tradition says', 'tbe-child' ) . '</h2>' . tbe_hub_paras( $a['tradition'] ) . tbe_history_quote( $a )
			. '<h2 class="tbe-ornament" id="evidence">' . esc_html__( 'The evidence', 'tbe-child' ) . '</h2>' . tbe_history_points( $a['evidence'] )
			. '<h2 class="tbe-ornament" id="views">' . esc_html__( 'What scholars hold', 'tbe-child' ) . '</h2>' . tbe_hub_paras( $a['views'] )
	);
}

/**
 * A table of the lists against the books that they differ on.
 *
 * @param string               $field `ot` or `nt`.
 * @param array<string,string> $books Key in the data => name.
 */
function tbe_canon_table( string $field, array $books, string $label ): string {
	$words = array(
		'yes'      => __( 'Yes', 'tbe-child' ),
		'disputed' => __( 'In doubt', 'tbe-child' ),
		'reading'  => __( 'To read only', 'tbe-child' ),
		'no'       => __( 'No', 'tbe-child' ),
		'silent'   => __( 'Not named', 'tbe-child' ),
	);
	$lists = array_filter( TBE_History::all( 'canon' ), static fn( $l ) => isset( $l[ $field ] ) );
	$head  = '';
	foreach ( $books as $name ) {
		$head .= '<th scope="col">' . esc_html( $name ) . '</th>';
	}
	$rows = '';
	foreach ( $lists as $id => $list ) {
		$rows .= '<tr><th scope="row"><a href="#' . esc_attr( (string) $id ) . '">' . esc_html( (string) $list['short'] ) . '</a></th>';
		foreach ( array_keys( $books ) as $book ) {
			$value = (string) $list[ $field ][ $book ];
			$rows .= '<td>' . ( 'yes' === $value ? esc_html( $words[ $value ] ) : '<span class="tbe-muted">' . esc_html( $words[ $value ] ) . '</span>' ) . '</td>';
		}
		$rows .= '</tr>';
	}
	return '<div class="tbe-tablewrap" tabindex="0" role="region" aria-label="' . esc_attr( $label ) . '"><table class="tbe-table tbe-hub__table tbe-history__lists"><thead><tr><th scope="col">' . esc_html__( 'List', 'tbe-child' ) . '</th>' . $head . '</tr></thead><tbody>' . $rows . '</tbody></table></div>';
}

/** @return array<string,string> What a canon list is a list of. */
function tbe_canon_parts(): array {
	return array(
		'hebrew' => __( 'The Hebrew Bible', 'tbe-child' ),
		'new'    => __( 'The New Testament', 'tbe-child' ),
		'whole'  => __( 'Both Testaments', 'tbe-child' ),
	);
}

/** /canon-of-scripture/: the lists compared, and the story of them. */
function tbe_view_canon( array $get ): string {
	$words    = tbe_filter_value( $get, 'q' );
	$part     = tbe_filter_choice( $get, 'part', array_keys( tbe_canon_parts() ) );
	$url      = TBE_History::url( 'canon' );
	$filtered = '' !== $words . $part;
	$found    = TBE_History::filter( 'canon', $words, array( 'part' => $part ) );
	$tables   = '<h2 class="tbe-ornament" id="new-testament">' . esc_html__( 'The New Testament, list by list', 'tbe-child' ) . '</h2><p>' . esc_html__( 'The four Gospels, Acts and the letters of Paul are in every list here that is whole. The table shows the books that the lists differ on. “Not named” means that the list passes over a book without a word.', 'tbe-child' ) . '</p>'
		. tbe_canon_table(
			'nt',
			array(
				'hebrews'    => __( 'Hebrews', 'tbe-child' ),
				'james'      => __( 'James', 'tbe-child' ),
				'1-peter'    => __( '1 Peter', 'tbe-child' ),
				'2-peter'    => __( '2 Peter', 'tbe-child' ),
				'1-john'     => __( '1 John', 'tbe-child' ),
				'2-3-john'   => __( '2 and 3 John', 'tbe-child' ),
				'jude'       => __( 'Jude', 'tbe-child' ),
				'revelation' => __( 'Revelation', 'tbe-child' ),
				'hermas'     => __( 'Shepherd of Hermas', 'tbe-child' ),
			),
			__( 'The New Testament in the lists', 'tbe-child' )
		)
		. '<h2 class="tbe-ornament" id="old-testament">' . esc_html__( 'The Old Testament, list by list', 'tbe-child' ) . '</h2><p>' . esc_html__( 'All but Esther are missing from the Hebrew Bible of the Jews. Some lists count Baruch as part of Jeremiah.', 'tbe-child' ) . '</p>'
		. tbe_canon_table(
			'ot',
			array(
				'esther'    => __( 'Esther', 'tbe-child' ),
				'baruch'    => __( 'Baruch', 'tbe-child' ),
				'tobit'     => __( 'Tobit', 'tbe-child' ),
				'judith'    => __( 'Judith', 'tbe-child' ),
				'wisdom'    => __( 'Wisdom', 'tbe-child' ),
				'sirach'    => __( 'Sirach', 'tbe-child' ),
				'maccabees' => __( 'Maccabees', 'tbe-child' ),
			),
			__( 'The Old Testament in the lists', 'tbe-child' )
		);
	$entries  = '';
	foreach ( $found as $entry ) {
		$entries .= tbe_history_entry( $entry, tbe_canon_parts()[ $entry['part'] ] );
	}
	return tbe_history_head(
		'canon',
		__( 'How the list of the Bible’s books was made, in the words of the lists', 'tbe-child' ),
		array(
			__( 'A canon is a fixed list. No book of the Bible gives one. The lists were drawn up later by rabbis, bishops and councils, and they did not agree. The first to name exactly the twenty-seven books of the New Testament was written in 367.', 'tbe-child' ),
			__( 'Most Christians hold that the churches recognised books that already had authority. Others say that the churches gave it to them. The lists show when each book was in doubt, and for whom.', 'tbe-child' ),
		)
	) . ( $filtered ? '' : $tables ) . '<h2 class="tbe-ornament" id="story">' . esc_html__( 'The lists in order', 'tbe-child' ) . '</h2>' . tbe_filter_form(
		__( 'Lists', 'tbe-child' ),
		$url,
		tbe_filter_search( 'tbe-ca-q', __( 'Words', 'tbe-child' ), $words ) . tbe_filter_select( 'tbe-ca-part', 'part', __( 'Part of the Bible', 'tbe-child' ), array( '' => __( 'Any', 'tbe-child' ) ) + tbe_canon_parts(), $part ),
		__( 'Show lists', 'tbe-child' )
	) . '<div id="results">' . ( $filtered ? tbe_history_status( count( $found ), $url ) : '' ) . ( $found ? '<ol class="tbe-history__timeline">' . $entries . '</ol>' : '' ) . '</div>' . tbe_history_related( 'canon', array( 'bibliology/canon' ) ) . '</div>';
}

/** One Second Temple writing. */
function tbe_temple_entry( array $e ): string {
	$title = (string) $e['title'];
	$facts = array(
		__( 'Kind', 'tbe-child' )     => esc_html( tbe_temple_kinds()[ $e['kind'] ] ),
		__( 'Language', 'tbe-child' ) => esc_html( (string) $e['language'] ),
		__( 'Today', 'tbe-child' )    => esc_html( (string) ( $e['held'] ?? '' ) ),
	);
	return '<li class="tbe-history__entry" id="' . esc_attr( (string) $e['id'] ) . '"><p class="tbe-history__when">' . esc_html( (string) $e['date'] ) . '</p><h2>' . esc_html( $title ) . '</h2><p>' . esc_html( (string) $e['summary'] ) . '</p>' . tbe_history_facts( $facts )
		. tbe_hub_text( (string) $e['text'] ) . '<p><strong>' . esc_html__( 'Why it matters:', 'tbe-child' ) . '</strong> ' . esc_html( (string) $e['bearing'] ) . '</p>' . tbe_hub_refs( $e['passages'] )
		. ( isset( $e['read'] ) ? '<p class="tbe-history__source"><a href="' . esc_url( home_url( '/' . $e['read'] . '/' ) ) . '">' . esc_html__( 'Read it on this site', 'tbe-child' ) . '<span class="screen-reader-text">: ' . esc_html( $title ) . '</span></a></p>' : '' )
		. '<details class="tbe-history__source"><summary>' . esc_html__( 'Evidence and sources', 'tbe-child' ) . '<span class="screen-reader-text">: ' . esc_html( $title ) . '</span></summary><p>' . esc_html__( 'Evidence:', 'tbe-child' ) . ' ' . esc_html( tbe_hub_labels()['confidence'][ $e['confidence'] ] ?? '' ) . '</p>' . tbe_hub_sources( (array) $e['sources'] ) . '</details></li>';
}

/** /second-temple-judaism/ */
function tbe_view_second_temple( array $get ): string {
	$words    = tbe_filter_value( $get, 'q' );
	$kind     = tbe_filter_choice( $get, 'kind', array_keys( tbe_temple_kinds() ) );
	$url      = TBE_History::url( 'second-temple' );
	$filtered = '' !== $words . $kind;
	$found    = TBE_History::filter( 'second-temple', $words, array( 'kind' => $kind ) );
	return tbe_history_head(
		'second-temple',
		__( 'Jewish writings from Ezra to the generation after the temple fell', 'tbe-child' ),
		array(
			__( 'The years between the last book of the Old Testament and the first of the New are often called silent. They were not. These were among the busiest centuries of Jewish writing, and Daniel, which stands in the Bible, was written in the middle of them (George Athas, Bridging the Testaments, 2023; George W. E. Nickelsburg, Jewish Literature between the Bible and the Mishnah, 2005; John J. Collins, Daniel, 1993).', 'tbe-child' ),
			__( 'The second temple stood in Jerusalem from about 516 BC to AD 70. Many Jewish books from that time are not in the Hebrew Bible. Some became scripture for one church or another, and others were lost until the last two centuries.', 'tbe-child' ),
			__( 'Many of these books speak in the name of someone long dead, such as Enoch, Moses or Ezra. Some scholars hold that the name told readers what kind of book they had, as David stood for psalms and Solomon for wisdom (Hindy Najman, Seconding Sinai, 2003). Others hold that a false name was meant to be believed (Bart D. Ehrman, Forgery and Counterforgery, 2013).', 'tbe-child' ),
			__( 'Jesus and his first followers lived among these ideas. The writings show what Jews of the time said of the Messiah, angels, the life to come and the word of God, and how far they differed from each other. Many can be read in English in Outside the Bible, edited by Louis Feldman, James Kugel and Lawrence Schiffman (2013).', 'tbe-child' ),
		)
	) . tbe_filter_form(
		__( 'Writings', 'tbe-child' ),
		$url,
		tbe_filter_search( 'tbe-st-q', __( 'Words', 'tbe-child' ), $words ) . tbe_filter_select( 'tbe-st-kind', 'kind', __( 'Kind', 'tbe-child' ), array( '' => __( 'Any', 'tbe-child' ) ) + tbe_temple_kinds(), $kind ),
		__( 'Show writings', 'tbe-child' )
	) . '<div id="results">' . ( $filtered ? tbe_history_status( count( $found ), $url ) : '' ) . ( $found ? '<ol class="tbe-history__timeline">' . implode( '', array_map( 'tbe_temple_entry', $found ) ) . '</ol>' : '' ) . '</div>' . tbe_history_related( 'second-temple' ) . '</div>';
}
