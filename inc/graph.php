<?php
/**
 * The knowledge graph (0.10.78): how the people, places, passages, studies and events on this site are joined, at
 * /graph/, and around one of them at /graph/{type}/{id}/.
 *
 * Nothing is kept in a file of its own. The links are worked out from the data that the pages already use: the verses
 * that name someone (data/encyclopedia/), the family of a person (data/family.json), the passages that a page reads,
 * the pages it calls related and its sources. A new study is in the graph as soon as its data file has it. Notes and
 * posts written in WordPress are not in it. inc/api.php gives the same as JSON.
 *
 * @package tbe-child
 */

defined( 'ABSPATH' ) || exit;

/** The most links shown in one group. */
const TBE_GRAPH_GROUP = 12;

/** The verses of the Bible, for weighing how telling it is that a name stands in one. */
const TBE_GRAPH_VERSES = 31102;

final class TBE_Graph {

	public static function url( string $type = '', string $id = '' ): string {
		return home_url( '/graph/' . ( '' !== $type ? $type . '/' . $id . '/' : '' ) );
	}

	/** What a thing can be: type => [one, many]. */
	public static function types(): array {
		return array(
			'name'       => array( __( 'Name', 'tbe-child' ), __( 'People, places and other names', 'tbe-child' ) ),
			'passage'    => array( __( 'Passage', 'tbe-child' ), __( 'Passages', 'tbe-child' ) ),
			'subject'    => array( __( 'Subject', 'tbe-child' ), __( 'Subjects', 'tbe-child' ) ),
			'study'      => array( __( 'Study', 'tbe-child' ), __( 'Studies', 'tbe-child' ) ),
			'question'   => array( __( 'Question', 'tbe-child' ), __( 'Questions', 'tbe-child' ) ),
			'evidence'   => array( __( 'Proposition', 'tbe-child' ), __( 'Propositions of the evidence database', 'tbe-child' ) ),
			'difficulty' => array( __( 'Difficulty', 'tbe-child' ), __( 'Difficulties', 'tbe-child' ) ),
			'prophecy'   => array( __( 'Prophecy', 'tbe-child' ), __( 'Prophecies', 'tbe-child' ) ),
			'narrative'  => array( __( 'Gospel comparison', 'tbe-child' ), __( 'Gospel comparisons', 'tbe-child' ) ),
			'comparison' => array( __( 'Reading compared', 'tbe-child' ), __( 'Readings compared', 'tbe-child' ) ),
			'lost-book'  => array( __( 'Lost book', 'tbe-child' ), __( 'Lost books', 'tbe-child' ) ),
			'authorship' => array( __( 'Authorship', 'tbe-child' ), __( 'Pages on authorship', 'tbe-child' ) ),
			'canon'      => array( __( 'List of the canon', 'tbe-child' ), __( 'Lists of the canon', 'tbe-child' ) ),
			'writing'    => array( __( 'Jewish writing', 'tbe-child' ), __( 'Jewish writings between the Testaments', 'tbe-child' ) ),
			'council'    => array( __( 'Council', 'tbe-child' ), __( 'Councils', 'tbe-child' ) ),
			'movement'   => array( __( 'Movement', 'tbe-child' ), __( 'Early movements', 'tbe-child' ) ),
			'writer'     => array( __( 'Church writer', 'tbe-child' ), __( 'Church writers', 'tbe-child' ) ),
			'doctrine'   => array( __( 'Step in doctrine', 'tbe-child' ), __( 'Steps in the history of doctrine', 'tbe-child' ) ),
			'event'      => array( __( 'Dated event', 'tbe-child' ), __( 'Dated events', 'tbe-child' ) ),
			'journey'    => array( __( 'Journey', 'tbe-child' ), __( 'Journeys', 'tbe-child' ) ),
		);
	}

	/** The subjects by id: those of Theological Studies, and the hubs that stand by themselves. @return array<string,array> */
	public static function subjects(): array {
		return TBE_Theology::all() + TBE_Hubs::parents();
	}

	/**
	 * Every page that reads passages, by "type/id".
	 *
	 * @return array<string,array{type:string,id:string,title:string,url:string,refs:string[],related:string[],sources:string[]}>
	 */
	public static function works(): array {
		static $works = null;
		if ( null !== $works ) {
			return $works;
		}
		$works = array();
		$add   = static function ( string $type, string $id, string $title, string $url, array $refs, array $related = array(), array $sources = array() ) use ( &$works ): void {
			$works[ $type . '/' . $id ] = compact( 'type', 'id', 'title', 'url', 'refs', 'related', 'sources' );
		};
		$keys  = static fn( string $type, array $ids ): array => array_map( static fn( $id ) => $type . '/' . str_replace( array( '/', '#' ), '--', (string) $id ), $ids );
		foreach ( self::subjects() as $subject => $data ) {
			$subject = (string) $subject;
			foreach ( TBE_Theology::section( $subject )['questions'] ?? array() as $q ) {
				$add( 'question', $subject . '--' . $q['id'], (string) $q['question'], TBE_Theology::url( $subject, (string) $q['id'] ), array_merge( (array) $q['passages'], (array) $q['see'] ), array( 'subject/' . $subject ), (array) ( $q['sources'] ?? array() ) );
			}
			foreach ( TBE_Hubs::topics( $subject ) as $id => $topic ) {
				$add( 'study', $subject . '--' . $id, (string) $topic['title'], TBE_Hubs::url( $subject, (string) $id ), array_merge( (array) $topic['passages'], (array) $topic['see'] ), array_merge( array( 'subject/' . $subject ), $keys( 'study', (array) ( $topic['related'] ?? array() ) ) ), (array) ( $topic['sources'] ?? array() ) );
			}
		}
		foreach ( TBE_Evidence::all() as $id => $p ) {
			$asked = array();
			foreach ( (array) $p['questions'] as $q ) {
				$asked = array_merge( $asked, $keys( str_contains( (string) $q, '#' ) ? 'question' : 'study', array( $q ) ) );
			}
			$add( 'evidence', (string) $id, (string) $p['title'], TBE_Evidence::url( (string) $id ), TBE_Evidence::refs( $p ), array_merge( $keys( 'evidence', (array) $p['related'] ), $asked ), (array) $p['sources'] );
		}
		foreach ( TBE_Difficulties::all() as $id => $d ) {
			$add( 'difficulty', (string) $id, (string) $d['title'], TBE_Difficulties::url( (string) $id ), TBE_Difficulties::refs( $d ), $keys( 'difficulty', (array) $d['related'] ), (array) $d['sources'] );
		}
		foreach ( TBE_Prophecies::all() as $id => $p ) {
			$add( 'prophecy', (string) $id, (string) $p['title'], TBE_Prophecies::url( (string) $id ), TBE_Prophecies::refs( $p ), array_merge( $keys( 'prophecy', (array) $p['related'] ), $keys( 'study', (array) ( $p['studies'] ?? array() ) ) ), (array) $p['sources'] );
		}
		foreach ( TBE_Gospel_Tools::narratives() as $id => $n ) {
			$add( 'narrative', (string) $id, (string) $n['title'], TBE_Gospels::url( (string) $id ), TBE_Gospel_Tools::refs( $n ), array(), (array) $n['sources'] );
		}
		foreach ( TBE_Comparisons::all() as $id => $c ) {
			/* translators: %s: a verse */
			$add( 'comparison', (string) $id, sprintf( __( '%s in the ancient texts', 'tbe-child' ), TBE_Comparisons::label( $c ) ), TBE_Comparisons::url( (string) $id ), array( (string) $c['ref'] ), array(), (array) $c['sources'] );
		}
		foreach ( TBE_Lost::all() as $id => $b ) {
			$add( 'lost-book', (string) $id, (string) $b['title'], TBE_Lost::url( (string) $id ), (array) $b['refs'], array(), (array) $b['sources'] );
		}
		foreach ( array(
			'authors'       => 'authorship',
			'canon'         => 'canon',
			'second-temple' => 'writing',
			'councils'      => 'council',
			'movements'     => 'movement',
			'fathers'       => 'writer',
			'timeline'      => 'doctrine',
		) as $list => $type ) {
			foreach ( TBE_History::all( $list ) as $id => $e ) {
				$add( $type, (string) $id, (string) $e['title'], TBE_History::url( $list, (string) $id ), (array) ( $e['passages'] ?? array() ), $keys( $type, (array) ( $e['related'] ?? array() ) ), (array) $e['sources'] );
			}
		}
		foreach ( TBE_Chronology::events() as $e ) {
			$add( 'event', (string) $e['id'], (string) $e['title'] . ', ' . lcfirst( (string) $e['date'] ), TBE_Chronology::url( (string) $e['id'] ), (array) $e['passages'], $keys( 'difficulty', (array) ( $e['see'] ?? array() ) ), (array) $e['sources'] );
		}
		foreach ( TBE_Atlas::journeys() as $id => $j ) {
			$add( 'journey', (string) $id, (string) $j['title'], TBE_Atlas::url( (string) $id ), array_values( array_unique( array_column( $j['stops'], 1 ) ) ) );
		}
		return $works;
	}

	/** The verses of a page's passages: book => chapter => verse => how much they count. @return array<string,array<int,array<int,float>>> */
	public static function verses( array $refs ): array {
		$out = array();
		foreach ( $refs as $ref ) {
			$p = TBE_Bible::parse_reference( (string) $ref );
			if ( ! $p ) {
				continue;
			}
			$all = array_column( TBE_Bible::chapter( $p['book'], $p['chapter'] ) ?: array(), 'n' );
			// A whole chapter says less of each of its verses than one verse does.
			$at = $p['vstart'] ? array_intersect( $all, range( $p['vstart'], $p['vend'] ) ) : $all;
			foreach ( $at as $n ) {
				$out[ $p['book'] ][ $p['chapter'] ][ (int) $n ] = max( $out[ $p['book'] ][ $p['chapter'] ][ (int) $n ] ?? 0, 1 / count( $at ) );
			}
		}
		return $out;
	}

	/** The verses of every page, once. @return array<string,array> */
	private static function read(): array {
		static $read = null;
		if ( null === $read ) {
			$read = array_map( static fn( $w ) => self::verses( $w['refs'] ), self::works() );
		}
		return $read;
	}

	/** One thing, or null: key, type, id, title, about, url, and the verses it stands on. */
	public static function node( string $type, string $id ): ?array {
		$node = array(
			'key'  => $type . '/' . $id,
			'type' => $type,
			'id'   => $id,
		);
		if ( 'name' === $type ) {
			$row = TBE_Encyclopedia::row( $id );
			return $row ? $node + array(
				'title' => (string) $row[1],
				'about' => tbe_encyclopedia_about( $row ),
				'url'   => TBE_Encyclopedia::url( $id ),
			) : null;
		}
		if ( 'subject' === $type ) {
			$subject = self::subjects()[ $id ] ?? null;
			return $subject ? $node + array(
				'title' => (string) $subject['name'],
				'about' => self::types()['subject'][0],
				'url'   => TBE_Theology::url( $id ),
			) : null;
		}
		if ( 'passage' === $type ) {
			$p = self::passage( $id );
			return $p ? $node + array(
				'title' => TBE_Bible::label( $p['book'], $p['chapter'], $p['vstart'], $p['vend'] ),
				'about' => self::types()['passage'][0],
				'url'   => TBE_Bible::url( $p['book'], $p['chapter'], $p['vstart'] ? $p['vstart'] : null ),
			) : null;
		}
		$work = self::works()[ $type . '/' . $id ] ?? null;
		return $work ? $node + array(
			'title' => $work['title'],
			'about' => self::types()[ $type ][0],
			'url'   => $work['url'],
		) : null;
	}

	/** A passage from its id, "1-john-4-8", "john-1-1-18" or "psalms-22", or null. @return array{book:string,chapter:int,vstart:int,vend:int}|null */
	public static function passage( string $id ): ?array {
		if ( ! preg_match( '/^([1-3]-)?([a-z]+(?:-[a-z]+)*)-(\d{1,3})(?:-(\d{1,3})(?:-(\d{1,3}))?)?$/', $id, $m ) || ! TBE_Bible::book( $m[1] . $m[2] ) ) {
			return null;
		}
		$book  = $m[1] . $m[2];
		$from  = (int) ( $m[4] ?? 0 );
		$to    = (int) ( $m[5] ?? $from );
		$there = array_column( TBE_Bible::chapter( $book, (int) $m[3] ) ?: array(), 'n' );
		// Only the one way of writing a passage has a page: no leading zeros, no "1-1" for a single verse.
		if ( ! $there || self::passage_id( $book, (int) $m[3], $from, $to ) !== $id || ( $from && ( ! in_array( $from, $there, true ) || ! in_array( $to, $there, true ) || $to < $from ) ) ) {
			return null;
		}
		return array(
			'book'    => $book,
			'chapter' => (int) $m[3],
			'vstart'  => $from,
			'vend'    => $to,
		);
	}

	public static function passage_id( string $book, int $chapter, int $from = 0, int $to = 0 ): string {
		return $book . '-' . $chapter . ( $from ? '-' . $from . ( $to > $from ? '-' . $to : '' ) : '' );
	}

	/** The id of a reference, or ''. */
	public static function ref_id( string $ref ): string {
		$p = TBE_Bible::parse_reference( $ref );
		return $p ? self::passage_id( $p['book'], $p['chapter'], $p['vstart'], $p['vend'] ) : '';
	}

	/** The verses that name someone. @return array<string,array<int,array<int,float>>> */
	private static function named( string $id ): array {
		$out = array();
		foreach ( (array) ( TBE_Encyclopedia::entry( $id )['r'] ?? array() ) as $book => $at ) {
			foreach ( explode( ' ', (string) $at ) as $place ) {
				[ $c, $v ] = array_map( 'intval', explode( '.', $place ) );

				$out[ $book ][ $c ][ $v ] = 1.0;
			}
		}
		return $out;
	}

	/** How much of a page two sets of verses share, and in how many verses. @return array{0:float,1:int} */
	private static function shared( array $mine, array $theirs ): array {
		$sum = 0.0;
		$n   = 0;
		foreach ( $mine as $book => $chapters ) {
			foreach ( array_intersect_key( $chapters, $theirs[ $book ] ?? array() ) as $c => $verses ) {
				foreach ( array_intersect_key( $verses, $theirs[ $book ][ $c ] ) as $v => $weight ) {
					$sum += min( $weight, $theirs[ $book ][ $c ][ $v ] );
					++$n;
				}
			}
		}
		return array( $sum, $n );
	}

	/** The pages that read any of these verses, the closest first. @return array<int,array{0:string,1:int}> */
	private static function reading( array $verses, string $but = '' ): array {
		$found = array();
		foreach ( self::read() as $key => $theirs ) {
			[ $sum, $n ] = $key === $but ? array( 0.0, 0 ) : self::shared( $verses, $theirs );
			if ( $n ) {
				$found[] = array( $key, $n, $sum );
			}
		}
		usort( $found, static fn( $a, $b ) => array( $b[2], $a[0] ) <=> array( $a[2], $b[0] ) );
		return array_map( static fn( $f ) => array( $f[0], $f[1] ), $found );
	}

	/** The names in these verses, the most telling first: a name found everywhere tells little. @return array<int,array{0:string,1:int}> */
	private static function names( array $verses, string $but = '' ): array {
		$found = array();
		foreach ( $verses as $book => $chapters ) {
			foreach ( $chapters as $c => $list ) {
				foreach ( $list as $v => $weight ) {
					foreach ( TBE_Encyclopedia::in_verse( (string) $book, (int) $c, (int) $v ) as $row ) {
						if ( $row[0] !== $but ) {
							$found[ $row[0] ] = array( $row[0], ( $found[ $row[0] ][1] ?? 0 ) + 1, ( $found[ $row[0] ][2] ?? 0 ) + $weight * log( TBE_GRAPH_VERSES / max( 1, $row[3] ) ) );
						}
					}
				}
			}
		}
		usort( $found, static fn( $a, $b ) => array( $b[2], $a[0] ) <=> array( $a[2], $b[0] ) );
		return array_map( static fn( $f ) => array( $f[0], $f[1] ), $found );
	}

	/**
	 * What a thing is joined to, in groups: id => [title, items]. An item has key, type, id, title, url and why.
	 *
	 * @return array<string,array{0:string,1:array[]}>
	 */
	public static function links( string $type, string $id ): array {
		$node = self::node( $type, $id );
		if ( ! $node ) {
			return array();
		}
		$out  = array();
		$item = static function ( string $key, string $why ): ?array {
			[ $type, $id ] = explode( '/', $key, 2 );
			$node          = self::node( $type, $id );
			return $node ? $node + array( 'why' => $why ) : null;
		};
		$put  = static function ( string $group, string $title, array $items ) use ( &$out ): void {
			$items = array_slice( array_values( array_filter( $items ) ), 0, TBE_GRAPH_GROUP );
			if ( $items ) {
				$out[ $group ] = array( $title, $items );
			}
		};
		/* translators: %s: number of verses */
		$count = static fn( int $n ): string => sprintf( _n( '%s verse in common', '%s verses in common', $n, 'tbe-child' ), number_format_i18n( $n ) );
		/* translators: %s: number of verses */
		$times = static fn( int $n ): string => sprintf( _n( 'in %s verse', 'in %s verses', $n, 'tbe-child' ), number_format_i18n( $n ) );
		$works = self::works();
		$key   = $type . '/' . $id;

		if ( 'subject' === $type ) {
			$parts = array_filter( $works, static fn( $w ) => in_array( $key, $w['related'], true ) );
			foreach ( array( 'study', 'question' ) as $kind ) {
				$items = array_map( static fn( $w ) => $item( $w['type'] . '/' . $w['id'], self::types()[ $kind ][0] ), array_values( array_filter( $parts, static fn( $w ) => $w['type'] === $kind ) ) );
				if ( $items ) {
					$out[ $kind ] = array( self::types()[ $kind ][1], $items ); // All of them: the list is the subject's own.
				}
			}
			$verses = self::verses( array_merge( ...array_column( $parts, 'refs' ) ) );
			$put( 'names', __( 'Names in its passages', 'tbe-child' ), array_map( static fn( $f ) => $item( 'name/' . $f[0], $times( $f[1] ) ), array_slice( self::names( $verses ), 0, TBE_GRAPH_GROUP ) ) );
			return $out;
		}

		$verses = 'name' === $type ? self::named( $id ) : self::verses( 'passage' === $type ? array( $node['title'] ) : $works[ $key ]['refs'] );
		if ( 'name' === $type ) {
			$person = TBE_Genealogy::person( $id );
			$family = array();
			foreach ( $person ? array( 'p', 's', 'b', 'c' ) : array() as $way ) {
				foreach ( $person[ $way ] ?? array() as $other ) {
					$family[] = $item( 'name/' . $other, tbe_kin_step( $id, (string) $other ) );
				}
			}
			$put( 'family', __( 'Family', 'tbe-child' ), $family );
		} elseif ( 'passage' !== $type ) {
			$passages = array();
			foreach ( $works[ $key ]['refs'] as $ref ) {
				$pid = self::ref_id( (string) $ref );

				$passages[ $pid ] = '' === $pid ? null : $item( 'passage/' . $pid, __( 'read there', 'tbe-child' ) );
			}
			$put( 'passages', __( 'Passages it reads', 'tbe-child' ), $passages );
			$related = array();
			foreach ( $works as $other => $w ) {
				if ( in_array( $other, $works[ $key ]['related'], true ) || in_array( $key, $w['related'], true ) ) {
					$related[] = $item( (string) $other, self::types()[ $w['type'] ][0] );
				}
			}
			foreach ( $works[ $key ]['related'] as $other ) {
				if ( str_starts_with( $other, 'subject/' ) ) {
					array_unshift( $related, $item( $other, self::types()['subject'][0] ) );
				}
			}
			$put( 'related', __( 'Related pages', 'tbe-child' ), $related );
			if ( in_array( $type, array( 'council', 'canon', 'doctrine', 'event' ), true ) ) { // Lists in the order of time.
				$line = array_keys( array_filter( $works, static fn( $w ) => $w['type'] === $type ) );
				$at   = (int) array_search( $key, $line, true );
				$put( 'time', __( 'Next to it in time', 'tbe-child' ), array( $at ? $item( $line[ $at - 1 ], __( 'the one before', 'tbe-child' ) ) : null, isset( $line[ $at + 1 ] ) ? $item( $line[ $at + 1 ], __( 'the one after', 'tbe-child' ) ) : null ) );
			}
		}

		$near = array(
			'names'  => array(),
			'places' => array(),
		);
		foreach ( self::names( $verses, 'name' === $type ? $id : '' ) as [ $other, $n ] ) {
			$where = 'place' === TBE_Encyclopedia::row( $other )[2] ? 'places' : 'names';
			if ( count( $near[ $where ] ) < TBE_GRAPH_GROUP ) {
				$near[ $where ][] = $item( 'name/' . $other, $times( $n ) );
			}
		}
		$put( 'names', 'name' === $type ? __( 'Named in the same verses', 'tbe-child' ) : __( 'Names in the text', 'tbe-child' ), $near['names'] );
		$put( 'places', 'name' === $type ? __( 'Places in the same verses', 'tbe-child' ) : __( 'Places in the text', 'tbe-child' ), $near['places'] );

		$known  = array_column( $out['related'][1] ?? array(), 'key' );
		$pages  = array_values( array_filter( self::reading( $verses, $key ), static fn( $f ) => ! in_array( $f[0], $known, true ) ) );
		$beside = array();
		if ( 'passage' === $type ) {
			foreach ( $pages as [ $other ] ) {
				foreach ( $works[ $other ]['refs'] as $ref ) {
					$pid = self::ref_id( (string) $ref );
					if ( '' !== $pid && ! self::shared( $verses, self::verses( array( $ref ) ) )[1] ) {
						$beside[ $pid ] = ( $beside[ $pid ] ?? 0 ) + 1;
					}
				}
			}
			arsort( $beside );
			/* translators: %s: number of pages */
			$put( 'beside', __( 'Read beside it', 'tbe-child' ), array_map( static fn( $pid, $n ) => $item( 'passage/' . $pid, sprintf( _n( 'on %s page', 'on %s pages', $n, 'tbe-child' ), number_format_i18n( $n ) ) ), array_slice( array_keys( $beside ), 0, TBE_GRAPH_GROUP ), array_slice( array_values( $beside ), 0, TBE_GRAPH_GROUP ) ) );
		}
		$past = array( 'event', 'journey', 'council', 'movement', 'writer', 'doctrine', 'canon', 'writing', 'lost-book', 'authorship' );
		foreach ( array(
			'pages'  => 'passage' === $type ? __( 'Studies that read it', 'tbe-child' ) : __( 'Studies that read the same verses', 'tbe-child' ),
			'events' => 'passage' === $type ? __( 'History that turns on it', 'tbe-child' ) : __( 'History on the same verses', 'tbe-child' ),
		) as $group => $title ) {
			$some = array_values( array_filter( $pages, static fn( $f ) => in_array( $works[ $f[0] ]['type'], $past, true ) === ( 'events' === $group ) ) );
			$put( $group, $title, array_map( static fn( $f ) => $item( $f[0], self::types()[ $works[ $f[0] ]['type'] ][0] . ', ' . $count( $f[1] ) ), array_slice( $some, 0, TBE_GRAPH_GROUP ) ) );
		}
		if ( ! empty( $works[ $key ]['sources'] ) ) {
			$same = array();
			foreach ( $works as $other => $w ) {
				$n = $other === $key ? 0 : count( array_intersect( $w['sources'], $works[ $key ]['sources'] ) );
				if ( $n > 1 && ! in_array( $other, $known, true ) ) {
					$same[ $other ] = $n;
				}
			}
			arsort( $same );
			$same = array_slice( $same, 0, 6, true );
			/* translators: %s: number of sources */
			$put( 'sources', __( 'Draws on the same sources', 'tbe-child' ), array_map( static fn( $other, $n ) => $item( (string) $other, sprintf( __( '%s sources in common', 'tbe-child' ), number_format_i18n( $n ) ) ), array_keys( $same ), $same ) );
		}
		return $out;
	}

	/** What a search finds, the closest first. @return array[] Nodes. */
	public static function find( string $query, int $most = 30, string $type = '' ): array {
		$found = array();
		$p     = preg_match( '/\d/', $query ) ? TBE_Bible::parse_reference( $query ) : null;
		if ( $p && ( '' === $type || 'passage' === $type ) ) {
			$found[] = self::node( 'passage', self::passage_id( $p['book'], $p['chapter'], $p['vstart'], $p['vend'] ) );
		}
		$terms = tbe_search_terms( $query );
		if ( $terms && 'passage' !== $type ) {
			foreach ( '' === $type || 'name' === $type ? array_slice( TBE_Encyclopedia::search( $query ), 0, $most ) : array() as $row ) {
				$found[] = self::node( 'name', (string) $row[0] );
			}
			foreach ( self::subjects() as $id => $subject ) {
				if ( ( '' === $type || 'subject' === $type ) && tbe_evidence_matches( $terms, (string) $subject['name'] ) ) {
					$found[] = self::node( 'subject', (string) $id );
				}
			}
			foreach ( self::works() as $w ) {
				if ( ( '' === $type || $type === $w['type'] ) && tbe_evidence_matches( $terms, $w['title'] ) ) {
					$found[] = self::node( $w['type'], $w['id'] );
				}
			}
		}
		return array_slice( array_values( array_filter( $found ) ), 0, $most );
	}
}

/** The addresses of the graph, as the router reads them. */
function tbe_graph_node( string $type, string $id ): ?array {
	return isset( TBE_Graph::types()[ $type ] ) && preg_match( '/^[a-z0-9-]{1,120}$/', $id ) ? TBE_Graph::node( $type, $id ) : null;
}

/** A name cut to fit beside its dot. */
function tbe_graph_short( string $title, int $most = 36 ): string {
	return mb_strlen( $title ) > $most ? rtrim( mb_substr( $title, 0, $most - 1 ), ' ,.;:' ) . '…' : $title;
}

/**
 * The picture of the links: the thing in the middle, and its groups down the two sides. The lists under it say the
 * same, so it is hidden from a screen reader and left out of the tab order.
 */
function tbe_graph_svg( array $node, array $groups ): string {
	$sides = array( array(), array() );
	$size  = array( 0, 0 );
	foreach ( $groups as [ $title, $items ] ) {
		$items = array_slice( $items, 0, 6 );
		$side  = $size[0] <= $size[1] ? 0 : 1;

		$sides[ $side ][] = array( $title, $items );
		$size[ $side ]   += count( $items ) + 1.6;
	}
	$step   = 26;
	$height = (int) max( 220, max( $size ) * $step + 20 );
	$mid    = $height / 2;
	$lines  = '';
	$marks  = '';
	foreach ( $sides as $s => $list ) {
		$x   = 0 === $s ? 365 : 635;
		$out = 0 === $s ? -1 : 1;
		$y   = ( $height - $size[ $s ] * $step ) / 2 + $step * 0.9;
		foreach ( $list as [ $title, $items ] ) {
			$marks .= '<text class="tbe-graph__group" x="' . ( $x + 14 * $out ) . '" y="' . round( $y, 1 ) . '" text-anchor="' . ( 0 === $s ? 'end' : 'start' ) . '">' . esc_html( $title ) . '</text>';
			$y     += $step;
			foreach ( $items as $item ) {
				$at     = round( $y, 1 );
				$lines .= '<path class="tbe-graph__line" d="M500 ' . $mid . 'C' . ( 500 + 80 * $out ) . ' ' . $mid . ' ' . ( $x - 65 * $out ) . ' ' . $at . ' ' . $x . ' ' . $at . '"/>';
				$marks .= '<a href="' . esc_url( TBE_Graph::url( $item['type'], $item['id'] ) ) . '" tabindex="-1"><circle class="tbe-graph__dot tbe-graph__dot--' . esc_attr( in_array( $item['type'], array( 'name', 'passage' ), true ) ? $item['type'] : 'page' ) . '" cx="' . $x . '" cy="' . $at . '" r="5.5"/><text class="tbe-graph__label" x="' . ( $x + 14 * $out ) . '" y="' . $at . '" text-anchor="' . ( 0 === $s ? 'end' : 'start' ) . '">' . esc_html( tbe_graph_short( $item['title'] ) ) . '</text></a>';
				$y     += $step;
			}
			$y += $step * 0.6;
		}
	}
	$name  = tbe_graph_short( $node['title'], 20 );
	$width = max( 90, mb_strlen( $name ) * 9 + 32 );
	return '<svg class="tbe-graph__map" viewBox="40 0 920 ' . $height . '" aria-hidden="true">' . $lines . '<rect class="tbe-graph__centre" x="' . ( 500 - $width / 2 ) . '" y="' . ( $mid - 19 ) . '" width="' . $width . '" height="38" rx="19"/><text class="tbe-graph__name" x="500" y="' . $mid . '" text-anchor="middle">' . esc_html( $name ) . '</text>' . $marks . '</svg>';
}

/** A list of things, each with why it is there and a link to its own page. */
function tbe_graph_list( array $items ): string {
	$out = '';
	foreach ( $items as $item ) {
		$out .= '<li><a href="' . esc_url( TBE_Graph::url( $item['type'], $item['id'] ) ) . '">' . esc_html( $item['title'] ) . '</a> <span class="tbe-muted">' . esc_html( $item['why'] ?? $item['about'] ) . '</span></li>';
	}
	return '<ul class="tbe-study__list">' . $out . '</ul>';
}

/** The search box of the graph. */
function tbe_graph_form( string $query ): string {
	return tbe_filter_form( __( 'Search the graph', 'tbe-child' ), TBE_Graph::url(), tbe_filter_search( 'tbe-gr-q', __( 'A name, a passage or a subject', 'tbe-child' ), $query ), __( 'Find', 'tbe-child' ) );
}

/** /graph/ */
function tbe_view_graph( array $get ): string {
	$query  = tbe_filter_value( $get, 'q' );
	$answer = '';
	if ( '' !== $query ) {
		$found  = TBE_Graph::find( $query );
		$answer = $found ? '<p>' . esc_html__( 'Choose one to see what it is joined to:', 'tbe-child' ) . '</p>' . tbe_graph_list( $found ) : '<p>' . esc_html__( 'Nothing has that name. Try one word, or a passage such as John 1:1.', 'tbe-child' ) . '</p>';
	}
	$chips = '';
	foreach ( array( 'name/moses', 'name/mary-matthew-1-16', 'name/jerusalem', 'name/babylon', 'passage/isaiah-7-14', 'passage/john-1-1', 'passage/deuteronomy-6-4', 'council/nicaea-325', 'subject/christology', 'prophecy/offspring-of-the-woman' ) as $key ) {
		$node   = TBE_Graph::node( ...explode( '/', $key, 2 ) );
		$chips .= $node ? '<li><a href="' . esc_url( TBE_Graph::url( $node['type'], $node['id'] ) ) . '">' . esc_html( $node['title'] ) . '</a></li>' : '';
	}
	$types = TBE_Graph::types();
	$many  = array_count_values( array_column( TBE_Graph::works(), 'type' ) ) + array(
		'name'    => count( TBE_Encyclopedia::index() ),
		'subject' => count( TBE_Graph::subjects() ),
	);
	$rows  = '';
	foreach ( $types as $type => $name ) {
		$rows .= isset( $many[ $type ] ) ? '<div><dt>' . esc_html( $name[1] ) . '</dt><dd>' . esc_html( number_format_i18n( $many[ $type ] ) ) . '</dd></div>' : '';
	}
	return '<div class="tbe-reader tbe-study tbe-graph"><h1 class="tbe-title">' . esc_html__( 'Knowledge Graph', 'tbe-child' ) . '</h1><p class="tbe-center tbe-muted">' . esc_html__( 'How people, places, passages, ideas and events are joined', 'tbe-child' ) . '</p>'
		. '<p>' . esc_html__( 'Choose a name, a passage or a subject. The graph shows who stands beside it in the text, which studies read the same verses, and which councils, writers and events turn on them.', 'tbe-child' ) . '</p>'
		. tbe_graph_form( $query ) . '<div id="results"' . ( '' !== $answer ? ' role="status"' : '' ) . '>' . $answer . '</div>'
		. '<section><h2 class="tbe-study__sub">' . esc_html__( 'Places to start', 'tbe-child' ) . '</h2><ul class="tbe-study__chips">' . $chips . '</ul></section>'
		. '<h2 class="tbe-ornament">' . esc_html__( 'What is in it', 'tbe-child' ) . '</h2><dl class="tbe-study__about">' . $rows . '</dl>'
		. tbe_graph_method() . '</div>';
}

/** How the links are made, and where to get them as data. */
function tbe_graph_method(): string {
	$out = '<h2 class="tbe-ornament" id="method">' . esc_html__( 'How the links are made', 'tbe-child' ) . '</h2><p>' . esc_html__( 'Every link comes from something that can be looked up: two names in one verse, a family tie in the text, a passage that a page reads, or a source that two pages share. A link says that two things meet there. It does not say that one explains the other, or that a study is right.', 'tbe-child' ) . '</p><p>' . esc_html__( 'Names that stand in few verses count for more than names that stand in many, so that the common ones do not crowd out the rest.', 'tbe-child' ) . '</p>';
	if ( tbe_api_on() ) {
		$out .= '<p><a href="' . esc_url( tbe_api_docs_url() ) . '">' . esc_html__( 'Get the graph as data: the research API', 'tbe-child' ) . '</a></p>';
	}
	return $out . tbe_encyclopedia_credit();
}

/** /graph/{type}/{id}/ */
function tbe_view_graph_node( array $node ): string {
	$groups = TBE_Graph::links( $node['type'], $node['id'] );
	$lists  = '';
	foreach ( $groups as $id => [ $title, $items ] ) {
		$lists .= '<section class="tbe-graph__part"><h2 class="tbe-study__sub" id="' . esc_attr( $id ) . '">' . esc_html( $title ) . '</h2>' . tbe_graph_list( $items ) . '</section>';
	}
	return '<div class="tbe-reader tbe-study tbe-graph"><p class="tbe-eyebrow tbe-center"><a href="' . esc_url( TBE_Graph::url() ) . '">' . esc_html__( 'Knowledge Graph', 'tbe-child' ) . '</a></p><h1 class="tbe-title">' . esc_html( $node['title'] ) . '</h1>'
		. '<p class="tbe-center tbe-muted">' . esc_html( $node['about'] ) . '</p><p class="tbe-center"><a class="tbe-btn" href="' . esc_url( $node['url'] ) . '">' . esc_html__( 'Open its page', 'tbe-child' ) . '</a></p>'
		. ( $groups ? tbe_graph_svg( $node, $groups ) . '<div class="tbe-graph__parts">' . $lists . '</div>' : '<p>' . esc_html__( 'Nothing on this site is joined to it yet.', 'tbe-child' ) . '</p>' )
		. tbe_graph_form( '' ) . tbe_graph_method() . '</div>';
}

/** The link to the graph from the page of a name or a passage. */
function tbe_graph_link( string $type, string $id, string $title ): string {
	/* translators: %s: name or passage */
	return '<p class="tbe-graph__more"><a href="' . esc_url( TBE_Graph::url( $type, $id ) ) . '">' . esc_html( sprintf( __( 'What %s is joined to: the knowledge graph', 'tbe-child' ), $title ) ) . '</a></p>';
}
