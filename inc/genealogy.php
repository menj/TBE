<?php
/**
 * The genealogies (0.10.77): /genealogy/ finds a person and says how two people are related, and sets the two family
 * lines of Jesus side by side; /genealogy/{person}/ draws one family, back to its first name and on to its last.
 *
 * Data: data/family.json, built by tools/build_family.py from the encyclopedia, and data/genealogies.json, the names of
 * Matthew 1 and Luke 3 with their verses.
 *
 * @package tbe-child
 */

defined( 'ABSPATH' ) || exit;

/** A family smaller than this has a page, but search engines are not asked to list it. */
const TBE_GENEALOGY_MIN = 12;

/** How many people a tree draws before it links to the rest. */
const TBE_GENEALOGY_TREE = 150;

final class TBE_Genealogy {

	public static function url( string $person = '' ): string {
		return home_url( '/genealogy/' . ( '' !== $person ? $person . '/' : '' ) );
	}

	private static function read( string $name ): array {
		static $cache = array();
		if ( ! isset( $cache[ $name ] ) ) {
			$file           = TBE_DIR . '/data/' . $name . '.json';
			$data           = is_readable( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions
			$cache[ $name ] = is_array( $data ) ? $data : array();
		}
		return $cache[ $name ];
	}

	/** @return array<string,array> Everyone with a family, by id. */
	public static function all(): array {
		return self::read( 'family' );
	}

	public static function person( string $id ): ?array {
		$person = self::all()[ $id ] ?? null;
		return $person ? array( 'id' => $id ) + $person : null;
	}

	/** @return array{matthew:array[],luke:array[]} The two lines of Jesus: name and verse. */
	public static function lines(): array {
		return self::read( 'genealogies' );
	}

	/** Everyone above a person: id => how many generations up. The person is 0. @return array<string,int> */
	public static function above( string $id ): array {
		return self::spread( $id, 'p' );
	}

	/** Everyone below a person: id => how many generations down. @return array<string,int> */
	public static function below( string $id ): array {
		return self::spread( $id, 'c' );
	}

	/** @return array<string,int> */
	private static function spread( string $id, string $key ): array {
		$seen = array( $id => 0 );
		$next = array( $id );
		while ( $next ) {
			$at = array_shift( $next );
			foreach ( (array) ( self::all()[ $at ][ $key ] ?? array() ) as $to ) {
				if ( ! isset( $seen[ $to ] ) ) {
					$seen[ $to ] = $seen[ $at ] + 1;
					$next[]      = $to;
				}
			}
		}
		return $seen;
	}

	/** The line back from a person through the fathers, the first name first. @return string[] */
	public static function line( string $id ): array {
		$line = array( $id );
		while ( true ) {
			$parents = (array) ( self::all()[ $line[0] ]['p'] ?? array() );
			usort( $parents, static fn( $a, $b ) => ( 'w' === self::all()[ $a ]['k'] ) <=> ( 'w' === self::all()[ $b ]['k'] ) );
			if ( ! $parents || in_array( $parents[0], $line, true ) ) {
				return $line;
			}
			array_unshift( $line, $parents[0] );
		}
	}

	/** Whether a family is large enough for search engines. */
	public static function listed( string $id ): bool {
		return count( self::above( $id ) ) + count( self::below( $id ) ) >= TBE_GENEALOGY_MIN && TBE_Encyclopedia::listed( (array) TBE_Encyclopedia::row( $id ) );
	}

	/** The people who have a name, the most named first; "~id" stands for one person. @return string[] */
	public static function named( string $name ): array {
		if ( '~' === ( $name[0] ?? '' ) ) {
			return isset( self::all()[ substr( $name, 1 ) ] ) ? array( substr( $name, 1 ) ) : array();
		}
		$slug = TBE_Encyclopedia::slug( $name );
		$ids  = '' === $slug ? array() : array_values( array_filter( array_column( TBE_Encyclopedia::sharing( $slug ), 0 ), static fn( $id ) => isset( self::all()[ $id ] ) ) );
		usort( $ids, static fn( $a, $b ) => self::all()[ $b ]['v'] <=> self::all()[ $a ]['v'] );
		return $ids;
	}

	/**
	 * How two people are related: by blood through the closest ancestor that both have, or else by the shortest way
	 * through marriages.
	 *
	 * @return array{up:int,down:int,shared:string,path:string[]}|null Null when no link is known. "shared" is '' for a
	 *         link through marriage.
	 */
	public static function relation( string $a, string $b ): ?array {
		$above = array( self::above( $a ), self::above( $b ) );
		$best  = null;
		foreach ( $above[0] as $id => $up ) {
			if ( isset( $above[1][ $id ] ) && ( null === $best || $up + $above[1][ $id ] < $best[1] + $best[2] ) ) {
				$best = array( (string) $id, $up, $above[1][ $id ] );
			}
		}
		if ( $best ) {
			return array(
				'up'     => $best[1],
				'down'   => $best[2],
				'shared' => $best[0],
				'path'   => array_merge( self::climb( $a, $best[0], $above[0] ), array_slice( array_reverse( self::climb( $b, $best[0], $above[1] ) ), 1 ) ),
			);
		}
		$from = array( $a => '' );
		$next = array( $a );
		while ( $next && ! isset( $from[ $b ] ) ) {
			$at = array_shift( $next );
			foreach ( array( 'p', 'c', 's', 'b' ) as $key ) {
				foreach ( (array) ( self::all()[ $at ][ $key ] ?? array() ) as $to ) {
					if ( ! isset( $from[ $to ] ) && isset( self::all()[ $to ] ) ) {
						$from[ $to ] = $at;
						$next[]      = $to;
					}
				}
			}
		}
		if ( ! isset( $from[ $b ] ) ) {
			return null;
		}
		$path = array( $b );
		while ( '' !== $from[ $path[0] ] ) {
			array_unshift( $path, $from[ $path[0] ] );
		}
		return array(
			'up'     => 0,
			'down'   => 0,
			'shared' => '',
			'path'   => $path,
		);
	}

	/** The way up from a person to an ancestor. @return string[] */
	private static function climb( string $id, string $to, array $above ): array {
		// Work back down from the ancestor: each step is a child who is one generation closer.
		$path = array( $to );
		while ( $path[0] !== $id ) {
			foreach ( (array) ( self::all()[ $path[0] ]['c'] ?? array() ) as $child ) {
				if ( isset( $above[ $child ] ) && $above[ $child ] === $above[ $path[0] ] - 1 ) {
					array_unshift( $path, (string) $child );
					continue 2;
				}
			}
			break;
		}
		return $path;
	}
}

/** A person as a link to their family. */
function tbe_kin_link( string $id ): string {
	return '<a href="' . esc_url( TBE_Genealogy::url( $id ) ) . '">' . esc_html( (string) ( TBE_Genealogy::all()[ $id ]['n'] ?? $id ) ) . '</a>';
}

/** What the next person on a way is to the one before: "father", "wife" and so on. */
function tbe_kin_step( string $from, string $to ): string {
	$one   = TBE_Genealogy::all()[ $from ];
	$woman = 'w' === TBE_Genealogy::all()[ $to ]['k'];
	if ( in_array( $to, $one['p'] ?? array(), true ) ) {
		return $woman ? __( 'mother', 'tbe-child' ) : __( 'father', 'tbe-child' );
	}
	if ( in_array( $to, $one['c'] ?? array(), true ) ) {
		return $woman ? __( 'daughter', 'tbe-child' ) : __( 'son', 'tbe-child' );
	}
	if ( in_array( $to, $one['s'] ?? array(), true ) ) {
		return $woman ? __( 'wife', 'tbe-child' ) : __( 'husband', 'tbe-child' );
	}
	return $woman ? __( 'sister', 'tbe-child' ) : __( 'brother', 'tbe-child' );
}

/** How the second of two people is related to the first, in a sentence. */
function tbe_kin_sentence( string $a, string $b, array $found ): string {
	$all   = TBE_Genealogy::all();
	$one   = (string) $all[ $a ]['n'];
	$two   = (string) $all[ $b ]['n'];
	$woman = 'w' === $all[ $b ]['k'];
	$up    = $found['up'];
	$down  = $found['down'];
	if ( '' === $found['shared'] ) {
		$steps = count( $found['path'] ) - 1;
		if ( 1 === $steps ) {
			/* translators: 1: a person, 2: what they are, such as wife, 3: the other person */
			return sprintf( __( '%1$s is the %2$s of %3$s.', 'tbe-child' ), $two, tbe_kin_step( $a, $b ), $one );
		}
		/* translators: 1: a person, 2: the other person, 3: number of steps */
		return sprintf( __( '%1$s and %2$s are linked through marriage, in %3$s steps.', 'tbe-child' ), $one, $two, number_format_i18n( $steps ) );
	}
	$both  = count( array_intersect( $all[ $a ]['p'] ?? array(), $all[ $b ]['p'] ?? array() ) ) > 1;
	$words = array(
		'1.0' => array( __( 'father', 'tbe-child' ), __( 'mother', 'tbe-child' ) ),
		'2.0' => array( __( 'grandfather', 'tbe-child' ), __( 'grandmother', 'tbe-child' ) ),
		'3.0' => array( __( 'great-grandfather', 'tbe-child' ), __( 'great-grandmother', 'tbe-child' ) ),
		'0.1' => array( __( 'son', 'tbe-child' ), __( 'daughter', 'tbe-child' ) ),
		'0.2' => array( __( 'grandson', 'tbe-child' ), __( 'granddaughter', 'tbe-child' ) ),
		'0.3' => array( __( 'great-grandson', 'tbe-child' ), __( 'great-granddaughter', 'tbe-child' ) ),
		'1.1' => $both ? array( __( 'brother', 'tbe-child' ), __( 'sister', 'tbe-child' ) ) : array( __( 'brother or half-brother', 'tbe-child' ), __( 'sister or half-sister', 'tbe-child' ) ),
		'2.1' => array( __( 'uncle', 'tbe-child' ), __( 'aunt', 'tbe-child' ) ),
		'1.2' => array( __( 'nephew', 'tbe-child' ), __( 'niece', 'tbe-child' ) ),
		'2.2' => array( __( 'first cousin', 'tbe-child' ), __( 'first cousin', 'tbe-child' ) ),
	);
	$word  = $words[ $up . '.' . $down ][ $woman ? 1 : 0 ] ?? '';
	if ( in_array( $b, $all[ $a ]['s'] ?? array(), true ) ) {
		$mate = $woman ? __( 'wife', 'tbe-child' ) : __( 'husband', 'tbe-child' );
		/* translators: 1: a person, 2: wife or husband, 3: the other person, 4: a second link, such as sister, or ancestor of both */
		return '' !== $word ? sprintf( __( '%1$s is the %2$s of %3$s, and also the %4$s.', 'tbe-child' ), $two, $mate, $one, $word ) : sprintf( __( '%1$s is the %2$s of %3$s, and both descend from %4$s.', 'tbe-child' ), $two, $mate, $one, (string) $all[ $found['shared'] ]['n'] );
	}
	if ( '' !== $word ) {
		return sprintf( __( '%1$s is the %2$s of %3$s.', 'tbe-child' ), $two, $word, $one ); // phpcs:ignore WordPress.WP.I18n.MissingTranslatorsComment -- As above.
	}
	if ( 0 === $down ) {
		/* translators: 1: descendant, 2: ancestor, 3: number of generations */
		return sprintf( __( '%1$s descends from %2$s, who comes %3$s generations before.', 'tbe-child' ), $one, $two, number_format_i18n( $up ) );
	}
	if ( 0 === $up ) {
		return sprintf( __( '%1$s descends from %2$s, who comes %3$s generations before.', 'tbe-child' ), $two, $one, number_format_i18n( $down ) ); // phpcs:ignore WordPress.WP.I18n.MissingTranslatorsComment -- As above.
	}
	/* translators: 1: person, 2: other person, 3: ancestor of both, 4: and 5: numbers of generations */
	return sprintf( __( '%1$s and %2$s both descend from %3$s. Counted from %3$s, %1$s is in generation %4$s and %2$s in generation %5$s.', 'tbe-child' ), $one, $two, (string) $all[ $found['shared'] ]['n'], number_format_i18n( $up ), number_format_i18n( $down ) );
}

/** A choice of person for one field of the search: the id taken, and a line that offers the others of that name. */
function tbe_kin_choice( string $asked, string $field, array $args ): array {
	$ids = TBE_Genealogy::named( $asked );
	if ( ! $ids ) {
		/* translators: %s: name that was asked for */
		return array( '', '' === $asked ? '' : '<p>' . esc_html( sprintf( __( 'No one called “%s” has a family on record here.', 'tbe-child' ), ltrim( $asked, '~' ) ) ) . '</p>' );
	}
	$links = array();
	foreach ( array_slice( $ids, 1, 12 ) as $id ) {
		$links[] = '<a href="' . esc_url( add_query_arg( array_map( 'rawurlencode', array( $field => '~' . $id ) + $args ), TBE_Genealogy::url() ) . '#results' ) . '">' . esc_html( TBE_Genealogy::all()[ $id ]['n'] . ', ' . tbe_encyclopedia_first( (array) TBE_Encyclopedia::row( $id ) ) ) . '</a>';
	}
	/* translators: 1: name, 2: links to others of the name */
	return array( $ids[0], $links ? '<p class="tbe-muted">' . sprintf( esc_html__( 'Another %1$s? %2$s', 'tbe-child' ), esc_html( (string) TBE_Genealogy::all()[ $ids[0] ]['n'] ), implode( ' · ', $links ) ) . '</p>' : '' );
}

/** The answer to "how are they related?". */
function tbe_kin_answer( string $one, string $two ): string {
	[ $a, $first ]  = tbe_kin_choice( $one, 'a', array( 'b' => $two ) );
	[ $b, $second ] = tbe_kin_choice( $two, 'b', array( 'a' => $one ) );
	if ( '' === $a || '' === $b ) {
		return $first . $second;
	}
	if ( $a === $b ) {
		return '<p>' . esc_html__( 'That is one person twice. Choose another name.', 'tbe-child' ) . '</p>' . $first . $second;
	}
	$found = TBE_Genealogy::relation( $a, $b );
	if ( ! $found ) {
		return '<p class="tbe-kin__answer">' . esc_html__( 'The Bible gives no link between these two families.', 'tbe-child' ) . '</p>' . $first . $second;
	}
	$way = '<li>' . tbe_kin_link( $found['path'][0] ) . '</li>';
	for ( $i = 1, $n = count( $found['path'] ); $i < $n; $i++ ) {
		$way .= '<li>' . esc_html( tbe_kin_step( $found['path'][ $i - 1 ], $found['path'][ $i ] ) ) . ' ' . tbe_kin_link( $found['path'][ $i ] ) . '</li>';
	}
	return '<p class="tbe-kin__answer">' . esc_html( tbe_kin_sentence( $a, $b, $found ) ) . '</p><details' . ( count( $found['path'] ) <= 14 ? ' open' : '' ) . '><summary>' . esc_html__( 'The way between them, step by step', 'tbe-child' ) . '</summary><ol class="tbe-kin__path">' . $way . '</ol></details>' . $first . $second;
}

/** The two family lines of Jesus, in three parts. */
function tbe_kin_lines(): string {
	$lines = TBE_Genealogy::lines();
	$parts = array(
		array( 'Abraham', 'David', __( 'From Abraham to David', 'tbe-child' ), __( 'The two agree, but Luke has Arni and Admin where Matthew has Ram, and Sala where Matthew has Salmon.', 'tbe-child' ) ),
		array( 'David', 'Shealtiel', __( 'From David to Shealtiel', 'tbe-child' ), __( 'Matthew goes through Solomon and the kings. Luke goes through Nathan, another son of David, and gives no king after David.', 'tbe-child' ) ),
		array( 'Shealtiel', 'Jesus', __( 'From Shealtiel to Jesus', 'tbe-child' ), __( 'The lines meet at Shealtiel and Zerubbabel and part again until Joseph. They give Joseph two different fathers.', 'tbe-child' ) ),
	);
	$out   = '';
	foreach ( $parts as [ $from, $to, $title, $text ] ) {
		$cut = array();
		foreach ( array( 'matthew', 'luke' ) as $gospel ) {
			$names          = array_column( $lines[ $gospel ], 0 );
			$start          = (int) array_search( $from, $names, true );
			$cut[ $gospel ] = array_slice( $lines[ $gospel ], $start, (int) array_search( $to, $names, true ) - $start + 1 );
		}
		$shared = array_flip( array_intersect( array_column( $cut['matthew'], 0 ), array_column( $cut['luke'], 0 ) ) );
		if ( 'David' === $from ) {
			// Later men who only share a name with someone in the other list.
			$shared = array_flip( array( 'David', 'Shealtiel' ) );
		} elseif ( 'Shealtiel' === $from ) {
			$shared = array_flip( array( 'Shealtiel', 'Zerubbabel', 'Joseph', 'Jesus' ) );
		}
		$rows = '';
		$most = max( count( $cut['matthew'] ), count( $cut['luke'] ) );
		$last = array(
			'matthew' => count( $cut['matthew'] ),
			'luke'    => count( $cut['luke'] ),
		);
		for ( $i = 0; $i < $most; $i++ ) {
			$rows .= '<tr>';
			foreach ( array( 'matthew', 'luke' ) as $gospel ) {
				$name = $cut[ $gospel ][ $i ] ?? null;
				// Luke has another Joseph further up: only the last one is the husband of Mary.
				$same  = $name && isset( $shared[ $name[0] ] ) && ( 'Joseph' !== $name[0] || $i === $last[ $gospel ] - 2 );
				$rows .= $name ? '<td' . ( $same ? ' class="is-shared"' : '' ) . '>' . esc_html( $name[0] ) . ' <span class="tbe-muted">' . tbe_atlas_verse( $name[1] ) . '</span>' . ( $same ? '<span class="screen-reader-text"> ' . esc_html__( '(in both)', 'tbe-child' ) . '</span>' : '' ) . '</td>' : '<td></td>';
			}
			$rows .= '</tr>';
		}
		/* translators: 1: and 2: number of names */
		$count = sprintf( __( '%1$s names in Matthew, %2$s in Luke.', 'tbe-child' ), number_format_i18n( $last['matthew'] ), number_format_i18n( $last['luke'] ) );
		$out  .= '<h3>' . esc_html( $title ) . '</h3><p>' . esc_html( $text . ' ' . $count ) . '</p><details class="tbe-kin__part"><summary>' . esc_html__( 'Show the names', 'tbe-child' ) . '<span class="screen-reader-text">: ' . esc_html( $title ) . '</span></summary><div class="tbe-tablewrap" tabindex="0" role="region" aria-label="' . esc_attr( $title ) . '"><table class="tbe-table tbe-kin__lists"><thead><tr><th scope="col">' . esc_html__( 'Matthew 1', 'tbe-child' ) . '</th><th scope="col">' . esc_html__( 'Luke 3', 'tbe-child' ) . '</th></tr></thead><tbody>' . $rows . '</tbody></table></div></details>';
	}
	$links = '';
	foreach ( array( 'two-genealogies-of-jesus', 'fourteen-generations', 'jeconiahs-line', 'zerubbabels-father', 'cainan-in-luke' ) as $id ) {
		$d      = TBE_Difficulties::get( $id );
		$links .= $d ? '<li><a href="' . esc_url( TBE_Difficulties::url( $id ) ) . '">' . esc_html( (string) $d['title'] ) . '</a></li>' : '';
	}
	return '<h2 class="tbe-ornament" id="jesus">' . esc_html__( 'The two family lines of Jesus', 'tbe-child' ) . '</h2><p>' . esc_html__( 'Matthew counts down from Abraham, and Luke counts up to Adam. Names in colour are taken to be the same person in both.', 'tbe-child' ) . '</p>' . $out . '<p>' . esc_html__( 'Read more:', 'tbe-child' ) . '</p><ul class="tbe-study__list">' . $links . '</ul>';
}

/** /genealogy/ */
function tbe_view_genealogy( array $get ): string {
	$one   = tbe_filter_value( $get, 'a' );
	$two   = tbe_filter_value( $get, 'b' );
	$name  = static fn( string $asked ): string => '~' === ( $asked[0] ?? '' ) ? (string) ( TBE_Genealogy::all()[ substr( $asked, 1 ) ]['n'] ?? '' ) : $asked;
	$chips = '';
	foreach ( array( 'adam-genesis-2-19', 'noah-genesis-5-29', 'abraham', 'israel', 'levi-genesis-29-34', 'moses', 'ruth', 'saul', 'david', 'zerubbabel-1-chronicles-3-19', 'herod-matthew-2-1' ) as $id ) {
		$chips .= isset( TBE_Genealogy::all()[ $id ] ) ? '<li>' . tbe_kin_link( $id ) . '</li>' : '';
	}
	$pairs = '';
	foreach ( array( array( 'moses', 'david' ), array( 'ruth', 'solomon' ), array( 'miriam-exodus-15-20', 'david' ), array( 'saul', 'david' ), array( 'lot', 'isaac' ) ) as [ $a, $b ] ) {
		$pairs .= '<li><a href="' . esc_url( add_query_arg( array( 'a' => '~' . $a, 'b' => '~' . $b ), TBE_Genealogy::url() ) . '#results' ) . '">' . esc_html( sprintf( /* translators: 1: and 2: names */ __( '%1$s and %2$s', 'tbe-child' ), TBE_Genealogy::all()[ $a ]['n'], TBE_Genealogy::all()[ $b ]['n'] ) ) . '</a></li>'; // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound -- One short address.
	}
	$answer = '';
	if ( '' !== $one && '' !== $two ) {
		$answer = tbe_kin_answer( $one, $two );
	} elseif ( '' !== $one . $two ) {
		$ids   = TBE_Genealogy::named( '' !== $one ? $one : $two );
		$items = '';
		foreach ( $ids as $id ) {
			$items .= '<li>' . tbe_kin_link( $id ) . ' <span class="tbe-muted">' . esc_html( tbe_encyclopedia_about( (array) TBE_Encyclopedia::row( $id ) ) ) . '</span></li>';
		}
		$answer = $items ? '<p>' . esc_html__( 'Choose a person to see their family:', 'tbe-child' ) . '</p><ul class="tbe-study__list">' . $items . '</ul>' : tbe_kin_choice( '' !== $one ? $one : $two, 'a', array() )[1];
	}
	return '<div class="tbe-reader tbe-study tbe-kin"><h1 class="tbe-title">' . esc_html__( 'Genealogy Explorer', 'tbe-child' ) . '</h1><p class="tbe-center tbe-muted">' . esc_html(
		/* translators: %s: number of people */
		sprintf( __( 'The families of the Bible: %s people, and how they are related', 'tbe-child' ), number_format_i18n( count( TBE_Genealogy::all() ) ) )
	) . '</p><p>' . esc_html__( 'Give one name to see a family, or two to see how they are related.', 'tbe-child' ) . '</p>'
		. tbe_filter_form( __( 'People', 'tbe-child' ), TBE_Genealogy::url(), tbe_filter_search( 'tbe-kin-a', __( 'Name', 'tbe-child' ), $name( $one ), 'a' ) . tbe_filter_search( 'tbe-kin-b', __( 'And (if you like)', 'tbe-child' ), $name( $two ), 'b' ), __( 'Show', 'tbe-child' ) )
		. '<div id="results"' . ( '' !== $answer ? ' role="status"' : '' ) . '>' . $answer . '</div>'
		. '<section><h2 class="tbe-study__sub">' . esc_html__( 'Families to start with', 'tbe-child' ) . '</h2><ul class="tbe-study__chips">' . $chips . '</ul></section><section><h2 class="tbe-study__sub">' . esc_html__( 'How are they related?', 'tbe-child' ) . '</h2><ul class="tbe-study__chips">' . $pairs . '</ul></section>'
		. tbe_kin_lines()
		. '<h2 class="tbe-ornament">' . esc_html__( 'How to read a genealogy', 'tbe-child' ) . '</h2><p>' . esc_html__( 'In the Bible “son” can mean a grandson or a later descendant, and “father” can mean the founder of a town. Lists skip people: Matthew leaves out three kings whom Kings names. A count of generations here is a count of the names that are given, not of years.', 'tbe-child' ) . '</p><p>' . esc_html__( 'Where two passages give a person different parents, the families follow one of them, and the page on the difficulty sets out both.', 'tbe-child' ) . '</p>' . tbe_encyclopedia_credit() . '</div>';
}

/** The descendants of a person as nested lists, to a depth, and as long as there is room. */
function tbe_kin_tree( string $id, int $depth, int &$room ): string {
	$out = '';
	foreach ( (array) ( TBE_Genealogy::all()[ $id ]['c'] ?? array() ) as $child ) {
		if ( $room < 1 ) {
			$out .= '<li class="tbe-muted">' . esc_html__( 'and more', 'tbe-child' ) . '</li>';
			break;
		}
		--$room;
		$more = count( TBE_Genealogy::below( $child ) ) - 1;
		$out .= '<li>' . tbe_kin_link( $child );
		if ( $more && $depth > 1 ) {
			$out .= tbe_kin_tree( $child, $depth - 1, $room );
		} elseif ( $more ) {
			/* translators: %s: number of people */
			$out .= ' <span class="tbe-muted">' . esc_html( sprintf( _n( '%s descendant', '%s descendants', $more, 'tbe-child' ), number_format_i18n( $more ) ) ) . '</span>';
		}
		$out .= '</li>';
	}
	return '' === $out ? '' : '<ul>' . $out . '</ul>';
}

/** One sentence that says how large a family is. */
function tbe_kin_summary( array $person ): string {
	$id    = (string) $person['id'];
	$back  = count( TBE_Genealogy::line( $id ) ) - 1;
	$below = count( TBE_Genealogy::below( $id ) ) - 1;
	$first = TBE_Genealogy::all()[ TBE_Genealogy::line( $id )[0] ]['n'];
	$text  = $back
		/* translators: 1: number of generations, 2: name of the first ancestor */
		? sprintf( _n( 'The line goes back %1$s generation, to %2$s.', 'The line goes back %1$s generations, to %2$s.', $back, 'tbe-child' ), number_format_i18n( $back ), $first )
		: __( 'The Bible names no parent.', 'tbe-child' );
	return $text . ' ' . ( $below
		/* translators: %s: number of descendants */
		? sprintf( _n( '%s descendant is named.', '%s descendants are named.', $below, 'tbe-child' ), number_format_i18n( $below ) )
		: __( 'No children are named.', 'tbe-child' ) );
}

/** A note under a line that has the Cainan whom only the Greek of Genesis and Luke name. @param string[] $line */
function tbe_kin_cainan( array $line ): string {
	$at = (int) array_search( 'arpachshad', $line, true );
	if ( ! $at || 'Cainan' !== ( TBE_Genealogy::all()[ $line[ $at + 1 ] ?? '' ]['n'] ?? '' ) ) {
		return '';
	}
	/* translators: %s: link to a page on this difficulty */
	return '<p class="tbe-muted">' . sprintf( esc_html__( 'Cainan, after Arpachshad, is in Luke 3:36 and the Greek of Genesis, but not in the Hebrew: %s.', 'tbe-child' ), '<a href="' . esc_url( TBE_Difficulties::url( 'cainan-in-luke' ) ) . '">' . esc_html__( 'the second Cainan', 'tbe-child' ) . '</a>' ) . '</p>';
}

/** /genealogy/{person}/ */
function tbe_view_genealogy_person( array $person ): string {
	$id    = (string) $person['id'];
	$name  = (string) $person['n'];
	$text  = TBE_Encyclopedia::description( $id );
	$facts = '';
	foreach ( array(
		'p' => __( 'Child of', 'tbe-child' ),
		'b' => __( 'Brothers and sisters', 'tbe-child' ),
		's' => __( 'Husband or wife', 'tbe-child' ),
		'c' => __( 'Children', 'tbe-child' ),
	) as $key => $label ) {
		$links  = array_map( 'tbe_kin_link', array_values( array_filter( (array) ( $person[ $key ] ?? array() ), static fn( $o ) => isset( TBE_Genealogy::all()[ $o ] ) ) ) );
		$facts .= $links ? '<div><dt>' . esc_html( $label ) . '</dt><dd>' . implode( ', ', $links ) . '</dd></div>' : '';
	}
	$line = TBE_Genealogy::line( $id );
	$back = '';
	foreach ( $line as $one ) {
		$back .= '<li>' . ( $one === $id ? '<strong>' . esc_html( $name ) . '</strong>' : tbe_kin_link( $one ) ) . '</li>';
	}
	$room = TBE_GENEALOGY_TREE;
	$tree = tbe_kin_tree( $id, 4, $room );
	return '<div class="tbe-reader tbe-study tbe-kin"><p class="tbe-eyebrow tbe-center"><a href="' . esc_url( TBE_Genealogy::url() ) . '">' . esc_html__( 'Genealogy Explorer', 'tbe-child' ) . '</a></p><h1 class="tbe-title">'
		/* translators: %s: name of a person or people */
		. esc_html( sprintf( __( 'The family of %s', 'tbe-child' ), $name ) ) . '</h1><p class="tbe-center tbe-muted">' . esc_html( tbe_encyclopedia_about( (array) TBE_Encyclopedia::row( $id ) ) ) . '</p>'
		. ( '' !== $text ? tbe_linkify_references( '<p class="tbe-study__lead">' . esc_html( $text ) . '</p>' ) : '' ) . '<p>' . esc_html( tbe_kin_summary( $person ) ) . '</p>'
		. ( $facts ? '<dl class="tbe-study__about">' . $facts . '</dl>' : '' )
		. ( count( $line ) > 1 ? '<h2 class="tbe-ornament">' . esc_html__( 'The line back', 'tbe-child' ) . '</h2><ol class="tbe-kin__line">' . $back . '</ol>' . tbe_kin_cainan( $line ) : '' )
		/* translators: %s: name */
		. ( '' !== $tree ? '<h2 class="tbe-ornament">' . esc_html( sprintf( __( 'Descendants of %s', 'tbe-child' ), $name ) ) . '</h2><div class="tbe-kin__tree">' . $tree . '</div>' : '' )
		/* translators: %s: name */
		. '<p><a href="' . esc_url( TBE_Encyclopedia::url( $id ) ) . '">' . esc_html( sprintf( __( 'Every verse that names %s', 'tbe-child' ), $name ) ) . '</a> · <a href="' . esc_url( add_query_arg( 'a', '~' . $id, TBE_Genealogy::url() ) ) . '">' . esc_html__( 'Find a link to someone else', 'tbe-child' ) . '</a></p>' . tbe_encyclopedia_credit() . '</div>';
}
