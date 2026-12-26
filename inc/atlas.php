<?php
/**
 * The Biblical atlas (0.10.77): the places of the Bible at /atlas/, and seven journeys at /atlas/{journey}/.
 *
 * Data: data/atlas/places.json and maps.json, built by tools/build_atlas.py, which gives the format, and
 * journeys.json, written by hand. The maps are drawn here as SVG, so a page needs no script and calls no other
 * site; assets/js/atlas.js adds the zoom and the card of a place. The list under a map says the same in words.
 *
 * @package tbe-child
 */

defined( 'ABSPATH' ) || exit;

/** How many places one page of the list holds. */
const TBE_ATLAS_PAGE = 100;

final class TBE_Atlas {

	public static function url( string $journey = '' ): string {
		return home_url( '/atlas/' . ( '' !== $journey ? $journey . '/' : '' ) );
	}

	private static function read( string $name ): array {
		static $cache = array();
		if ( ! isset( $cache[ $name ] ) ) {
			$file           = TBE_DIR . '/data/atlas/' . $name . '.json';
			$data           = is_readable( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions
			$cache[ $name ] = is_array( $data ) ? $data : array();
		}
		return $cache[ $name ];
	}

	/** @return array<string,array> Every place by id. */
	public static function places(): array {
		return self::read( 'places' );
	}

	/** @return array<string,array> The drawings by id: box, size and paths. */
	public static function drawings(): array {
		return self::read( 'maps' );
	}

	/** @return array<string,array> The journeys by id. */
	public static function journeys(): array {
		static $all = null;
		$all        = $all ?? array_column( (array) ( self::read( 'journeys' )['journeys'] ?? array() ), null, 'id' );
		return $all;
	}

	public static function journey( string $id ): ?array {
		return self::journeys()[ $id ] ?? null;
	}

	/** @return array<string,string> The names of the maps. */
	public static function maps(): array {
		return array(
			'holy-land'     => __( 'The land of Israel', 'tbe-child' ),
			'near-east'     => __( 'Egypt to Persia', 'tbe-child' ),
			'mediterranean' => __( 'The world of Paul', 'tbe-child' ),
		);
	}

	/** Where a place falls on a map, or null when it is off its edge. @return array{0:float,1:float}|null */
	public static function point( array $drawing, array $at ): ?array {
		[ $w, $s, $e, $n ] = $drawing['box'];
		if ( $at[0] < $w || $at[0] > $e || $at[1] < $s || $at[1] > $n ) {
			return null;
		}
		return array( round( ( $at[0] - $w ) / ( $e - $w ) * $drawing['w'], 1 ), round( ( $n - $at[1] ) / ( $n - $s ) * $drawing['h'], 1 ) );
	}

	/** The closest map that holds every one of these places. @param array[] $places */
	public static function map_for( array $places ): string {
		foreach ( self::drawings() as $id => $drawing ) {
			if ( ! array_filter( $places, static fn( $p ) => null === self::point( $drawing, $p['at'] ) ) ) {
				return (string) $id;
			}
		}
		return '';
	}

	/** How sure the site is: "sure" from 80, "likely" from 50, "open" under that. */
	public static function sure( array $place ): string {
		return $place['c'] >= 80 ? 'sure' : ( $place['c'] >= 50 ? 'likely' : 'open' );
	}

	/** @return array<string,string> What the three mean. */
	public static function certainty(): array {
		return array(
			'sure'   => __( 'Widely agreed', 'tbe-child' ),
			'likely' => __( 'Likely', 'tbe-child' ),
			'open'   => __( 'Uncertain', 'tbe-child' ),
		);
	}

	/** The place that an entry of the encyclopedia of the same name is about, or null. */
	public static function of_entry( string $slug, string $name ): ?array {
		$best = null;
		foreach ( self::places() as $id => $place ) {
			if ( ( $place['e'] ?? '' ) === $slug && $place['n'] === $name && ( null === $best || $place['v'] > $best['v'] ) ) {
				$best = array( 'id' => (string) $id ) + $place;
			}
		}
		return $best;
	}

	/** The places on a map that a search asks for, the most named first. @return array<string,array> */
	public static function find( string $map, string $words = '', string $book = '', string $sure = '' ): array {
		$drawing = self::drawings()[ $map ] ?? null;
		$terms   = tbe_search_terms( $words );
		$found   = array();
		foreach ( self::places() as $id => $place ) {
			if ( ( $drawing && null === self::point( $drawing, $place['at'] ) ) || ( '' !== $book && ! isset( $place['b'][ $book ] ) ) || ( '' !== $sure && self::sure( $place ) !== $sure ) ) {
				continue;
			}
			if ( $terms && ! tbe_evidence_matches( $terms, implode( ' ', array_merge( array( $place['n'], $place['m'] ), $place['o'] ?? array() ) ) ) ) {
				continue;
			}
			$found[ $id ] = $place;
		}
		uasort( $found, static fn( $a, $b ) => array( $b['b'][ $book ] ?? $b['v'], $a['n'] ) <=> array( $a['b'][ $book ] ?? $a['v'], $b['n'] ) );
		return $found;
	}
}

/**
 * Which names a map has room for, in four steps: 1 for the names that fit even in the large letters of a phone, 2 for
 * those that a wide screen adds, 3 and 4 for those that a closer look makes room for. The most named place is asked
 * first, and a name never lies over another.
 *
 * @param array<string,array{0:float,1:float,2:string}> $spots Points with their names, the first first.
 * @param float                                          $size  Height of the letters at zoom 1, in map units.
 * @return array<string,int> The step of each name that is ever shown.
 */
function tbe_atlas_labels( array $spots, float $size ): array {
	$level = array();
	foreach ( array( 0.5, 1, 2, 4 ) as $step => $zoom ) {
		$taken = array();
		$box   = static function ( array $spot ) use ( $size, $zoom ): array {
			$h = $size / $zoom;
			// The whole map is shown with wide margins about each name (0.11.0); a closer look packs them tighter.
			$air = $zoom <= 1 ? $h * 0.9 : 0;
			return array( $spot[0] - $air, $spot[1] - $h * 0.7 - $air, $spot[0] + $h * ( 1.1 + 0.56 * mb_strlen( $spot[2] ) ) + $air, $spot[1] + $h * 0.7 + $air );
		};
		foreach ( array_keys( $level ) as $id ) {
			$taken[] = $box( $spots[ $id ] );
		}
		foreach ( $spots as $id => $spot ) {
			if ( isset( $level[ $id ] ) ) {
				continue;
			}
			$mine = $box( $spot );
			foreach ( $taken as $b ) {
				if ( $mine[0] < $b[2] && $mine[2] > $b[0] && $mine[1] < $b[3] && $mine[3] > $b[1] ) {
					continue 2;
				}
			}
			$level[ $id ] = $step + 1;
			$taken[]      = $mine;
		}
	}
	return $level;
}

/** The verses of a place in one book or in all, in words. */
function tbe_atlas_count( array $place, string $book = '' ): string {
	$n = (int) ( '' !== $book ? $place['b'][ $book ] : $place['v'] );
	/* translators: %s: number of verses */
	return sprintf( _n( '%s verse', '%s verses', $n, 'tbe-child' ), number_format_i18n( $n ) );
}

/** A verse as a link. */
function tbe_atlas_verse( string $ref ): string {
	$p = TBE_Bible::parse_reference( $ref );
	return $p ? '<a href="' . esc_url( TBE_Bible::url( $p['book'], $p['chapter'], $p['vstart'] ? $p['vstart'] : null ) ) . '">' . esc_html( TBE_Bible::label( $p['book'], $p['chapter'], $p['vstart'], $p['vend'] ) ) . '</a>' : '';
}

/** The first verse that names a place, as a link. */
function tbe_atlas_first( array $place ): string {
	[ $book, $chapter, $verse ] = explode( ' ', (string) $place['f'] );
	return '<a href="' . esc_url( TBE_Bible::url( $book, (int) $chapter, (int) $verse ) ) . '">' . esc_html( TBE_Bible::label( $book, (int) $chapter, (int) $verse ) ) . '</a>';
}

/**
 * A map as SVG. It is one picture to a screen reader, with its label; the list on the page gives the places in words.
 *
 * @param string              $map    Id of the drawing.
 * @param array<string,array> $places The places to mark, the most important first.
 * @param string              $label  What the picture shows.
 * @param string[]            $route  Ids of the stops of a journey, in order.
 */
function tbe_atlas_svg( string $map, array $places, string $label, array $route = array() ): string {
	$drawing = TBE_Atlas::drawings()[ $map ] ?? null;
	if ( ! $drawing ) {
		return '';
	}
	$spots = array();
	foreach ( $places as $id => $place ) {
		$point = TBE_Atlas::point( $drawing, $place['at'] );
		if ( $point ) {
			$spots[ $id ] = array( $point[0], $point[1], (string) $place['n'] );
		}
	}
	$size   = 15.0;
	$levels = tbe_atlas_labels( $spots, $size );
	$dots   = '';
	$names  = '';
	foreach ( array_reverse( $spots, true ) as $id => $spot ) {
		$place = $places[ $id ];
		$dots .= '<circle class="tbe-atlas__dot tbe-atlas__dot--' . TBE_Atlas::sure( $place ) . '" cx="' . $spot[0] . '" cy="' . $spot[1] . '" data-id="' . esc_attr( (string) $id ) . '"/>';
		if ( isset( $levels[ $id ] ) ) {
			$names .= '<text class="tbe-atlas__name tbe-atlas__name--' . $levels[ $id ] . '" x="' . $spot[0] . '" y="' . $spot[1] . '">' . esc_html( $spot[2] ) . '</text>';
		}
	}
	$line = '';
	if ( $route ) {
		$points = array();
		foreach ( $route as $id ) {
			$points[] = $spots[ $id ][0] . ',' . $spots[ $id ][1];
		}
		$line = '<polyline class="tbe-atlas__route" points="' . implode( ' ', $points ) . '"/>';
	}
	return '<svg class="tbe-atlas__map" viewBox="0 0 ' . (int) $drawing['w'] . ' ' . (int) $drawing['h'] . '" role="img" aria-label="' . esc_attr( $label ) . '" data-w="' . (int) $drawing['w'] . '" data-h="' . (int) $drawing['h'] . '">'
		. '<path class="tbe-atlas__land" d="' . esc_attr( $drawing['land'] ) . '"/><path class="tbe-atlas__river" d="' . esc_attr( $drawing['rivers'] ) . '"/><path class="tbe-atlas__water" d="' . esc_attr( $drawing['water'] ) . '"/>'
		. $line . '<g>' . $dots . '</g><g>' . $names . '</g></svg>';
}

/** The key under a map. */
function tbe_atlas_key(): string {
	$out = '';
	foreach ( TBE_Atlas::certainty() as $id => $name ) {
		$out .= '<li><svg viewBox="0 0 16 16" width="12" height="12" aria-hidden="true"><circle class="tbe-atlas__dot tbe-atlas__dot--' . $id . '" cx="8" cy="8"/></svg> ' . esc_html( $name ) . '</li>';
	}
	return '<ul class="tbe-atlas__key" aria-label="' . esc_attr__( 'How sure the site is', 'tbe-child' ) . '">' . $out . '</ul>';
}

/** The frame that holds a map, with the buttons that the script shows and the card of a chosen place. */
function tbe_atlas_frame( string $svg, array $places ): string {
	$cards = array();
	foreach ( $places as $id => $place ) {
		$cards[ $id ] = array( $place['n'], $place['m'] === $place['n'] ? '' : $place['m'], TBE_Atlas::certainty()[ TBE_Atlas::sure( $place ) ], tbe_atlas_count( $place ), isset( $place['e'] ) ? TBE_Encyclopedia::url( $place['e'] ) : '' );
	}
	$buttons = '';
	foreach ( array(
		'in'   => array( '+', __( 'Zoom in', 'tbe-child' ) ),
		'out'  => array( '−', __( 'Zoom out', 'tbe-child' ) ),
		'back' => array( '⤢', __( 'Show the whole map', 'tbe-child' ) ),
	) as $act => $button ) {
		$buttons .= '<button type="button" class="tbe-atlas__zoom" data-act="' . $act . '" aria-label="' . esc_attr( $button[1] ) . '"><span aria-hidden="true">' . $button[0] . '</span></button>';
	}
	return '<div class="tbe-atlas__frame" data-tbe-atlas><div class="tbe-atlas__window" tabindex="-1">' . $svg . '</div><div class="tbe-atlas__tools" hidden>' . $buttons . '</div>'
		. '<div class="tbe-atlas__card" role="status" data-link="' . esc_attr__( 'In the encyclopedia', 'tbe-child' ) . '" hidden></div>'
		. '<script type="application/json" class="tbe-atlas__places">' . wp_json_encode( $cards, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script></div>' . tbe_atlas_key();
}

/** Who made the data. */
function tbe_atlas_credit(): string {
	return '<p class="tbe-atlas__credit tbe-muted">' . wp_kses_post(
		sprintf(
			/* translators: 1: link to the data on places, 2: link to the licence, 3: link to Natural Earth */
			__( 'The sites and the agreement on them are from the %1$s by OpenBible.info, %2$s, with changes: only the best supported site is drawn. Coasts and rivers are from %3$s, in the public domain, and are those of today.', 'tbe-child' ),
			'<a href="https://www.openbible.info/geo/" rel="noopener">Bible Geocoding data</a>',
			'<a href="https://creativecommons.org/licenses/by/4.0/" rel="noopener">CC BY 4.0</a>',
			'<a href="https://www.naturalearthdata.com/" rel="noopener">Natural Earth</a>'
		)
	) . '</p>';
}

/** A row of the list of places. */
function tbe_atlas_row( array $place, string $book ): string {
	$name  = isset( $place['e'] ) ? '<a href="' . esc_url( TBE_Encyclopedia::url( $place['e'] ) ) . '">' . esc_html( $place['n'] ) . '</a>' : esc_html( $place['n'] );
	$other = empty( $place['o'] ) ? '' : ' <span class="tbe-muted">' . esc_html( sprintf( /* translators: %s: names of sites */ __( 'Also proposed: %s', 'tbe-child' ), implode( ', ', $place['o'] ) ) ) . '</span>';
	return '<tr><th scope="row">' . $name . '</th><td>' . ( '' !== $place['m'] ? esc_html( $place['m'] ) : '<span class="tbe-muted">' . esc_html__( 'No modern name given', 'tbe-child' ) . '</span>' ) . $other . '</td><td>' . esc_html( TBE_Atlas::certainty()[ TBE_Atlas::sure( $place ) ] ) . '</td><td>' . esc_html( tbe_atlas_count( $place, $book ) ) . '</td><td>' . tbe_atlas_first( $place ) . '</td></tr>';
}

/** The cards of the journeys. */
function tbe_atlas_journeys( string $but = '' ): string {
	$out = '';
	foreach ( TBE_Atlas::journeys() as $id => $journey ) {
		if ( $id !== $but ) {
			$out .= '<li><a class="tbe-hub__card" href="' . esc_url( TBE_Atlas::url( (string) $id ) ) . '"><span class="tbe-hub__cardtitle">' . esc_html( $journey['title'] ) . '</span><span class="tbe-hub__cardtext">' . esc_html( $journey['summary'] ) . '</span></a></li>';
		}
	}
	return '<ul class="tbe-hub__cards">' . $out . '</ul>';
}

/** /atlas/ */
function tbe_view_atlas( array $get ): string {
	$maps  = TBE_Atlas::maps();
	$map   = tbe_filter_choice( $get, 'map', array_keys( $maps ) );
	$words = tbe_filter_value( $get, 'q' );
	$book  = tbe_filter_choice( $get, 'book', array_keys( TBE_Bible::books() ) );
	$sure  = tbe_filter_choice( $get, 'sure', array_keys( TBE_Atlas::certainty() ) );
	$map   = '' !== $map ? $map : 'holy-land';
	$found = TBE_Atlas::find( $map, $words, $book, $sure );
	$total = count( $found );
	$pages = max( 1, (int) ceil( $total / TBE_ATLAS_PAGE ) );
	$page  = min( $pages, max( 1, (int) tbe_filter_value( $get, 'pg' ) ) );
	$args  = array_filter(
		array(
			'map'  => 'holy-land' === $map ? '' : $map,
			'q'    => $words,
			'book' => $book,
			'sure' => $sure,
		),
		'strlen'
	);
	$tabs  = '';
	foreach ( $maps as $id => $name ) {
		$to    = array( 'map' => 'holy-land' === $id ? false : $id ) + array_diff_key( $args, array( 'map' => 1 ) );
		$tabs .= '<li><a href="' . esc_url( add_query_arg( array_map( static fn( $v ) => is_string( $v ) ? rawurlencode( $v ) : $v, $to ), TBE_Atlas::url() ) ) . '"' . ( $id === $map ? ' aria-current="page"' : '' ) . '>' . esc_html( $name ) . '</a></li>';
	}
	$rows = '';
	foreach ( array_slice( $found, ( $page - 1 ) * TBE_ATLAS_PAGE, TBE_ATLAS_PAGE, true ) as $place ) {
		$rows .= tbe_atlas_row( $place, $book );
	}
	/* translators: 1: number of places, 2: name of the map */
	$status = sprintf( _n( '%1$s place on the map “%2$s”', '%1$s places on the map “%2$s”', $total, 'tbe-child' ), number_format_i18n( $total ), $maps[ $map ] );
	return '<div class="tbe-reader tbe-study tbe-atlas"><h1 class="tbe-title">' . esc_html__( 'Biblical Atlas', 'tbe-child' ) . '</h1><p class="tbe-center tbe-muted">' . esc_html__( 'Where the places of the Bible were, and how sure we can be', 'tbe-child' ) . '</p>'
		. '<p>' . esc_html__( 'Many places in the Bible are lost. Some kept their names, some have been found by digging, and some can only be guessed at from the verses around them. Each dot here is the site that most modern books and atlases support, and its colour shows how far they agree.', 'tbe-child' ) . '</p>'
		. '<nav aria-label="' . esc_attr__( 'Maps', 'tbe-child' ) . '"><ul class="tbe-atlas__tabs">' . $tabs . '</ul></nav>'
		. tbe_filter_form(
			__( 'Places on the map', 'tbe-child' ),
			TBE_Atlas::url(),
			( 'holy-land' !== $map ? '<input type="hidden" name="map" value="' . esc_attr( $map ) . '">' : '' )
				. tbe_filter_search( 'tbe-at-q', __( 'Name, ancient or modern', 'tbe-child' ), $words )
				. tbe_filter_select( 'tbe-at-book', 'book', __( 'Book', 'tbe-child' ), tbe_book_options( __( 'All books', 'tbe-child' ) ), $book )
				. tbe_filter_select( 'tbe-at-sure', 'sure', __( 'Site', 'tbe-child' ), array( '' => __( 'Any', 'tbe-child' ) ) + TBE_Atlas::certainty(), $sure ),
			__( 'Show places', 'tbe-child' )
		)
		. '<div id="results"><p class="tbe-muted" role="status">' . esc_html( $status ) . ( $words . $book . $sure ? ' <a href="' . esc_url( TBE_Atlas::url() ) . '">' . esc_html__( 'Show all', 'tbe-child' ) . '</a>' : '' ) . '</p>'
		. ( $total ? tbe_atlas_frame( tbe_atlas_svg( $map, $found, $status . '. ' . __( 'The list below names them.', 'tbe-child' ) ), $found ) : '' )
		. ( $total ? '<h2 class="tbe-ornament">' . esc_html__( 'The places', 'tbe-child' ) . '</h2><div class="tbe-tablewrap tbe-atlas__list" tabindex="0" role="region" aria-label="' . esc_attr__( 'The places', 'tbe-child' ) . '"><table class="tbe-table tbe-hub__table"><thead><tr><th scope="col">' . esc_html__( 'Place', 'tbe-child' ) . '</th><th scope="col">' . esc_html__( 'Today', 'tbe-child' ) . '</th><th scope="col">' . esc_html__( 'Site', 'tbe-child' ) . '</th><th scope="col">' . esc_html__( 'Named in', 'tbe-child' ) . '</th><th scope="col">' . esc_html__( 'First verse', 'tbe-child' ) . '</th></tr></thead><tbody>' . $rows . '</tbody></table></div>' . tbe_pager( TBE_Atlas::url(), $args, $page, $pages ) : '' )
		. '</div><h2 class="tbe-ornament" id="journeys">' . esc_html__( 'Journeys', 'tbe-child' ) . '</h2>' . tbe_atlas_journeys()
		. '<h2 class="tbe-ornament">' . esc_html__( 'How sure is a site?', 'tbe-child' ) . '</h2><p>' . esc_html__( '“Widely agreed” means that at least four in five of the modern works counted put the place there, weighed for their date. “Likely” means at least half. Under that a site is marked uncertain. Agreement is not proof: a name on a modern map may itself come from the Bible.', 'tbe-child' ) . '</p>' . tbe_atlas_credit() . '</div>';
}

/** /atlas/{journey}/ */
function tbe_view_atlas_journey( array $journey ): string {
	$all    = TBE_Atlas::places();
	$stops  = '';
	$places = array();
	foreach ( $journey['stops'] as [ $id, $ref, $what ] ) {
		$place         = $all[ $id ];
		$places[ $id ] = $place;
		$name          = isset( $place['e'] ) ? '<a href="' . esc_url( TBE_Encyclopedia::url( $place['e'] ) ) . '">' . esc_html( $place['n'] ) . '</a>' : esc_html( $place['n'] );
		$stops        .= '<li><strong>' . $name . '</strong> <span class="tbe-atlas__what">' . esc_html( $what ) . '</span> ' . tbe_atlas_verse( $ref ) . ( 'sure' === TBE_Atlas::sure( $place ) ? '' : ' <span class="tbe-muted">' . esc_html( 'likely' === TBE_Atlas::sure( $place ) ? __( 'Site likely', 'tbe-child' ) : __( 'Site uncertain', 'tbe-child' ) ) . '</span>' ) . '</li>';
	}
	$map = TBE_Atlas::map_for( $places );
	/* translators: 1: title of the journey, 2: number of stops */
	$label = sprintf( __( 'Map of %1$s, with %2$s stops. The list below names them in order.', 'tbe-child' ), $journey['title'], number_format_i18n( count( $journey['stops'] ) ) );
	return '<div class="tbe-reader tbe-study tbe-atlas"><p class="tbe-eyebrow tbe-center"><a href="' . esc_url( TBE_Atlas::url() ) . '">' . esc_html__( 'Biblical Atlas', 'tbe-child' ) . '</a></p><h1 class="tbe-title">' . esc_html( $journey['title'] ) . '</h1>'
		. '<p class="tbe-study__lead">' . esc_html( $journey['summary'] ) . '</p>'
		. tbe_atlas_frame( tbe_atlas_svg( $map, $places, $label, array_column( $journey['stops'], 0 ) ), $places )
		. '<h2 class="tbe-ornament">' . esc_html__( 'The stops', 'tbe-child' ) . '</h2><ol class="tbe-atlas__stops">' . $stops . '</ol>'
		. '<p>' . esc_html( $journey['note'] ?? __( 'The line joins the stops that the text names, in its order. The road between them is not known.', 'tbe-child' ) ) . '</p>'
		. '<h2 class="tbe-ornament">' . esc_html__( 'Other journeys', 'tbe-child' ) . '</h2>' . tbe_atlas_journeys( (string) $journey['id'] ) . tbe_atlas_credit() . '</div>';
}

/** The small map on a place's page in the encyclopedia, or ''. */
function tbe_atlas_small( array $entry ): string {
	$place = 'place' === $entry['k'] ? TBE_Atlas::of_entry( (string) $entry['slug'], (string) $entry['n'] ) : null;
	$map   = $place ? TBE_Atlas::map_for( array( $place ) ) : '';
	if ( '' === $map ) {
		return '';
	}
	$sure = TBE_Atlas::certainty()[ TBE_Atlas::sure( $place ) ];
	$text = '' !== $place['m'] ? sprintf( /* translators: 1: modern name of the site, 2: how sure it is */ __( 'Today: %1$s. %2$s.', 'tbe-child' ), $place['m'], $sure ) : $sure . '.';
	return '<figure class="tbe-atlas tbe-atlas__small">' . tbe_atlas_svg( $map, array( $place['id'] => $place ), sprintf( /* translators: 1: place, 2: name of the map */ __( 'Where %1$s was, on the map “%2$s”', 'tbe-child' ), $place['n'], TBE_Atlas::maps()[ $map ] ) )
		. '<figcaption>' . esc_html( $text ) . ' <a href="' . esc_url( add_query_arg( array_filter( array( 'map' => 'holy-land' === $map ? '' : $map, 'q' => rawurlencode( $place['n'] ) ), 'strlen' ), TBE_Atlas::url() ) ) . '">' . esc_html__( 'In the atlas', 'tbe-child' ) . '</a></figcaption></figure>'; // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound -- One short address.
}
