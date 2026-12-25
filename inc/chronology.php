<?php
/**
 * The chronology (0.10.77), at /chronology/: the ages of Genesis 5 and 11 in the Hebrew, Samaritan and Greek texts, the
 * reigns of the kings beside modern dates, and the events that a record outside the Bible helps to date.
 *
 * Data: data/chronology.json. The ages and reigns are those of the texts on this site; tools/test_research.php checks
 * them, and works out the sums again.
 *
 * @package tbe-child
 */

defined( 'ABSPATH' ) || exit;

final class TBE_Chronology {

	public static function url( string $event = '' ): string {
		return home_url( '/chronology/' . ( '' !== $event ? '#' . $event : '' ) );
	}

	/** The whole file. */
	public static function data(): array {
		static $data = null;
		if ( null === $data ) {
			$file = TBE_DIR . '/data/chronology.json';
			$read = is_readable( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions
			$data = is_array( $read ) ? $read : array();
		}
		return $data;
	}

	/** @return array<string,string> The three texts of Genesis. */
	public static function texts(): array {
		return array(
			'mt'  => __( 'Hebrew (Masoretic)', 'tbe-child' ),
			'sp'  => __( 'Samaritan', 'tbe-child' ),
			'lxx' => __( 'Greek (Septuagint)', 'tbe-child' ),
		);
	}

	/** @return array<string,string> The periods of the events. */
	public static function eras(): array {
		return array(
			'early'         => __( 'Before the kings', 'tbe-child' ),
			'kingdoms'      => __( 'The two kingdoms', 'tbe-child' ),
			'empires'       => __( 'Babylon, Persia and Greece', 'tbe-child' ),
			'new-testament' => __( 'Herod to the fall of the temple', 'tbe-child' ),
		);
	}

	/** The events that a search asks for, in order. @return array[] */
	public static function events( string $words = '', string $era = '', string $sure = '' ): array {
		$terms = tbe_search_terms( $words );
		return array_values(
			array_filter(
				(array) ( self::data()['events'] ?? array() ),
				static fn( $e ) => ( '' === $era || $e['era'] === $era ) && ( '' === $sure || $e['confidence'] === $sure )
					&& ( ! $terms || tbe_evidence_matches( $terms, implode( ' ', array_merge( array( $e['date'], $e['title'], $e['text'], $e['basis'] ), $e['passages'] ) ) ) )
			)
		);
	}
}

/** A table of the chronology inside its scrolling frame. */
function tbe_chron_frame( string $label, string $head, string $body, string $foot = '' ): string {
	return '<div class="tbe-tablewrap" tabindex="0" role="region" aria-label="' . esc_attr( $label ) . '"><table class="tbe-table tbe-chron__table"><thead><tr>' . $head . '</tr></thead><tbody>' . $body . '</tbody>' . ( '' !== $foot ? '<tfoot>' . $foot . '</tfoot>' : '' ) . '</table></div>';
}

/** One cell; it is marked when it differs from the Hebrew. */
function tbe_chron_cell( $value, $hebrew ): string {
	if ( null === $value ) {
		return '<td><span class="tbe-muted">' . esc_html__( 'Not named', 'tbe-child' ) . '</span></td>';
	}
	return '<td' . ( $value !== $hebrew ? ' class="is-other"' : '' ) . '>' . esc_html( (string) $value ) . '</td>';
}

/** The two tables of Genesis: Adam to Noah, and Shem to Abram. */
function tbe_chron_genesis(): string {
	$data   = TBE_Chronology::data();
	$texts  = TBE_Chronology::texts();
	$before = '';
	foreach ( $data['before']['names'] as $i => $name ) {
		$before .= '<tr><th scope="row">' . esc_html( $name ) . '</th>';
		foreach ( array_keys( $texts ) as $text ) {
			$before .= tbe_chron_cell( $data['before'][ $text ][ $i ][0], $data['before']['mt'][ $i ][0] ) . tbe_chron_cell( $data['before'][ $text ][ $i ][1], $data['before']['mt'][ $i ][1] );
		}
		$before .= '</tr>';
	}
	$after = '';
	foreach ( $data['after']['names'] as $i => $name ) {
		$after .= '<tr><th scope="row">' . esc_html( $name ) . '</th>';
		foreach ( array_keys( $texts ) as $text ) {
			$after .= tbe_chron_cell( $data['after'][ $text ][ $i ], $data['after']['mt'][ $i ] );
		}
		$after .= '</tr>';
	}
	$head  = '<th scope="col">' . esc_html__( 'Name', 'tbe-child' ) . '</th>';
	$heads = $head;
	$flood = '<tr><th scope="row">' . esc_html__( 'Adam to the flood', 'tbe-child' ) . '</th>';
	$abram = '<tr><th scope="row">' . esc_html__( 'Flood to the birth of Abram', 'tbe-child' ) . '</th>';
	foreach ( $texts as $id => $text ) {
		/* translators: %s: name of a text */
		$heads .= '<th scope="col">' . esc_html( sprintf( __( '%s: a father at', 'tbe-child' ), $text ) ) . '</th><th scope="col">' . esc_html__( 'Dies at', 'tbe-child' ) . '</th>';
		$head  .= '<th scope="col">' . esc_html( $text ) . '</th>';
		/* translators: %s: number of years */
		$flood .= '<td colspan="2">' . esc_html( sprintf( __( '%s years', 'tbe-child' ), number_format_i18n( $data['flood'][ $id ] ) ) ) . '</td>';
		$abram .= '<td>' . esc_html( sprintf( __( '%s years', 'tbe-child' ), number_format_i18n( $data['abram'][ $id ] ) ) ) . '</td>'; // phpcs:ignore WordPress.WP.I18n.MissingTranslatorsComment -- As above.
	}
	return '<h2 class="tbe-ornament" id="genesis">' . esc_html__( 'From Adam to Abraham, in three texts', 'tbe-child' ) . '</h2>'
		. '<p>' . esc_html__( 'Genesis 5 and 11 give the age of each man when his son was born. Added up, they date the flood and the call of Abraham from the first year of Adam. But the Hebrew, the Samaritan and the Greek texts have different numbers, and the sums differ by centuries. Numbers in colour are not those of the Hebrew.', 'tbe-child' ) . '</p>'
		. '<h3>' . esc_html__( 'Before the flood', 'tbe-child' ) . ' <span class="tbe-muted">' . tbe_atlas_verse( 'Genesis 5:3–32' ) . '</span></h3>'
		. tbe_chron_frame( __( 'Ages before the flood', 'tbe-child' ), $heads, $before, $flood . '</tr>' )
		. '<p>' . esc_html__( 'The ages seem to have been worked on with the flood in mind. In the Hebrew, Methuselah dies in the year of the flood. In the Samaritan, Jared, Methuselah and Lamech all die in that year. In this Greek text Methuselah outlives the flood by fourteen years, though he was not in the ark. Other Greek copies give him twenty more years before Lamech is born, which removes the problem.', 'tbe-child' ) . '</p>'
		. '<h3>' . esc_html__( 'After the flood', 'tbe-child' ) . ' <span class="tbe-muted">' . tbe_atlas_verse( 'Genesis 11:10–26' ) . '</span></h3><p>' . esc_html__( 'The age of each man when his son was born. Shem has his son two years after the flood.', 'tbe-child' ) . '</p>'
		. tbe_chron_frame( __( 'Ages after the flood', 'tbe-child' ), $head, $after, $abram . '</tr>' )
		. '<p>' . esc_html__( 'The Samaritan and the Greek mostly add a hundred years to each father. The Greek also has a Cainan whom the Hebrew does not know, and Luke has him too. Scholars do not agree on which numbers are the oldest. No finding outside the Bible supports any of the three as a date for the first people.', 'tbe-child' ) . '</p>'
		. tbe_chron_links( array( 'cainan-in-luke', 'abraham-leaves-haran', 'four-hundred-and-thirty-years', 'from-the-exodus-to-the-temple' ) ) . tbe_hub_sources( $data['sources']['genesis'] );
}

/** Links to difficulties. @param string[] $ids */
function tbe_chron_links( array $ids ): string {
	$out = '';
	foreach ( $ids as $id ) {
		$d    = TBE_Difficulties::get( $id );
		$out .= $d ? '<li><a href="' . esc_url( TBE_Difficulties::url( $id ) ) . '">' . esc_html( (string) $d['title'] ) . '</a></li>' : '';
	}
	return '' === $out ? '' : '<ul class="tbe-study__list">' . $out . '</ul>';
}

/** The kings of one kingdom. */
function tbe_chron_kings( array $kings, string $label ): string {
	$rows = '';
	foreach ( $kings as $king ) {
		$n     = (int) $king['reign'][0];
		$reign = array(
			/* translators: %s: number */
			'y' => _n( '%s year', '%s years', $n, 'tbe-child' ),
			/* translators: %s: number */
			'm' => _n( '%s month', '%s months', $n, 'tbe-child' ),
			/* translators: %s: number */
			'd' => _n( '%s day', '%s days', $n, 'tbe-child' ),
		)[ $king['reign'][1] ];
		$name  = TBE_Encyclopedia::row( (string) $king['e'] ) ? '<a href="' . esc_url( TBE_Encyclopedia::url( (string) $king['e'] ) ) . '">' . esc_html( $king['name'] ) . '</a>' : esc_html( $king['name'] );
		$rows .= '<tr><th scope="row">' . $name . '</th><td>' . esc_html( sprintf( $reign, number_format_i18n( $n ) ) ) . '</td><td>' . tbe_atlas_verse( $king['ref'] ) . '</td><td>' . esc_html( $king['dates'] ) . '</td></tr>';
	}
	return '<h3>' . esc_html( $label ) . '</h3>' . tbe_chron_frame( $label, '<th scope="col">' . esc_html__( 'King', 'tbe-child' ) . '</th><th scope="col">' . esc_html__( 'Reign in Kings', 'tbe-child' ) . '</th><th scope="col">' . esc_html__( 'Verse', 'tbe-child' ) . '</th><th scope="col">' . esc_html__( 'BC, by Thiele', 'tbe-child' ) . '</th>', $rows );
}

/** One event of the timeline. */
function tbe_chron_event( array $e ): string {
	$labels = tbe_hub_labels()['confidence'];
	return '<li class="tbe-history__entry" id="' . esc_attr( (string) $e['id'] ) . '"><p class="tbe-history__when">' . esc_html( (string) $e['date'] ) . ' · ' . esc_html( (string) ( $labels[ $e['confidence'] ] ?? '' ) ) . '</p><h3>' . esc_html( (string) $e['title'] ) . '</h3><p>' . esc_html( (string) $e['text'] ) . '</p>'
		. '<p><strong>' . esc_html__( 'How we know:', 'tbe-child' ) . '</strong> ' . esc_html( (string) $e['basis'] ) . '</p>' . tbe_hub_refs( $e['passages'] ) . tbe_chron_links( (array) ( $e['see'] ?? array() ) )
		. '<details class="tbe-history__source"><summary>' . esc_html__( 'Sources', 'tbe-child' ) . '<span class="screen-reader-text">: ' . esc_html( (string) $e['title'] ) . '</span></summary>' . tbe_hub_sources( (array) $e['sources'] ) . '</details></li>';
}

/** /chronology/ */
function tbe_view_chronology( array $get ): string {
	$words    = tbe_filter_value( $get, 'q' );
	$era      = tbe_filter_choice( $get, 'era', array_keys( TBE_Chronology::eras() ) );
	$labels   = tbe_hub_labels()['confidence'];
	$sure     = tbe_filter_choice( $get, 'evidence', array_keys( $labels ) );
	$filtered = '' !== $words . $era . $sure;
	$found    = TBE_Chronology::events( $words, $era, $sure );
	$kings    = TBE_Chronology::data()['kings'] ?? array();
	$parts    = $filtered ? '' : tbe_chron_genesis() . '<h2 class="tbe-ornament" id="kings">' . esc_html__( 'The kings of Judah and Israel', 'tbe-child' ) . '</h2>'
		. '<p>' . esc_html__( 'Kings gives the length of each reign and ties it to the year of the king next door. The two do not add up. From the split to the revolt of Jehu, who killed both kings on one day, the reigns of Judah come to 95 years and those of Israel to 98. From Jehu to the fall of Samaria, Israel has about 144 years and Judah about 165, while the Assyrian records leave room for some 120.', 'tbe-child' ) . '</p>'
		. '<p>' . esc_html__( 'The last column is the scheme of Edwin Thiele. He explains the difference by sons who ruled beside their fathers and by two ways of counting a first year. Many use his dates. Others say that some of the shared reigns are guesses, and that a few numbers in Kings were wrong or miscopied. Dates before 853 BC can be a few years out.', 'tbe-child' ) . '</p>'
		. tbe_chron_kings( (array) ( $kings['judah'] ?? array() ), __( 'Judah', 'tbe-child' ) ) . tbe_chron_kings( (array) ( $kings['israel'] ?? array() ), __( 'Israel', 'tbe-child' ) )
		. tbe_chron_links( array( 'ahaziahs-age', 'jehoiachins-age', 'baasha-after-his-death' ) ) . tbe_hub_sources( TBE_Chronology::data()['sources']['kings'] );
	$list     = '';
	foreach ( $found as $event ) {
		$list .= tbe_chron_event( $event );
	}
	return '<div class="tbe-reader tbe-study tbe-history tbe-chron"><h1 class="tbe-title">' . esc_html__( 'Bible Chronology', 'tbe-child' ) . '</h1><p class="tbe-center tbe-muted">' . esc_html__( 'What the Bible’s own numbers say, and what other records can date', 'tbe-child' ) . '</p>'
		. '<p>' . esc_html__( 'The Bible counts years by lives and reigns, and never by an era such as BC or AD. To turn its numbers into dates we need an event that is dated elsewhere. The Assyrians kept a list with a name for every year, and noted an eclipse of the sun that astronomers place on 15 June 763 BC. That list fixes the kings of Assyria, and through them the kings of Israel.', 'tbe-child' ) . '</p>'
		. '<ul class="tbe-atlas__tabs"><li><a href="' . esc_url( ( $filtered ? TBE_Chronology::url() : '' ) . '#genesis' ) . '">' . esc_html__( 'Adam to Abraham', 'tbe-child' ) . '</a></li><li><a href="' . esc_url( ( $filtered ? TBE_Chronology::url() : '' ) . '#kings' ) . '">' . esc_html__( 'The kings', 'tbe-child' ) . '</a></li><li><a href="#events">' . esc_html__( 'Dated events', 'tbe-child' ) . '</a></li></ul>'
		. $parts . '<h2 class="tbe-ornament" id="events">' . esc_html__( 'Events with a date', 'tbe-child' ) . '</h2>'
		. tbe_filter_form(
			__( 'Events', 'tbe-child' ),
			TBE_Chronology::url(),
			tbe_filter_search( 'tbe-ch-q', __( 'Words', 'tbe-child' ), $words ) . tbe_filter_select( 'tbe-ch-era', 'era', __( 'Period', 'tbe-child' ), array( '' => __( 'Any', 'tbe-child' ) ) + TBE_Chronology::eras(), $era )
				. tbe_filter_select( 'tbe-ch-ev', 'evidence', __( 'Evidence', 'tbe-child' ), array( '' => __( 'Any', 'tbe-child' ) ) + $labels, $sure ),
			__( 'Show events', 'tbe-child' )
		) . '<div id="results">' . ( $filtered ? tbe_history_status( count( $found ), TBE_Chronology::url() ) : '' ) . ( $list ? '<ol class="tbe-history__timeline">' . $list . '</ol>' : '' ) . '</div></div>';
}
