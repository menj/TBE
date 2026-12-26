<?php
/**
 * The research API (0.10.78): the data behind the graph, the encyclopedia, the atlas, the genealogies and the
 * chronology as JSON, under /wp-json/tbe/v1/, with its handbook at /research-api/.
 *
 * It only reads: every route is GET, needs no key and gives nothing about people who use or write the site. Each
 * answer names its licence. It gives the text of a passage only in translations that are in the public domain, never
 * in the ESV, and none of the texts written for this site, only their titles and addresses. One address may ask
 * TBE_API_LIMIT times a minute (filter tbe_api_limit). The switch is on the General tab.
 *
 * tbe_api_routes() is the one list of routes: the registration, the handbook and the OpenAPI file are made from it.
 *
 * @package tbe-child
 */

defined( 'ABSPATH' ) || exit;

const TBE_API_LIMIT = 60;

/** How long an answer may be kept, in seconds. */
const TBE_API_KEEP = 3600;

function tbe_api_on(): bool {
	return (bool) tbe_setting( 'public_api' );
}

function tbe_api_docs_url(): string {
	return home_url( '/research-api/' );
}

/** What may be done with each kind of data: id => name, address and the credit it asks for. */
function tbe_api_licences(): array {
	return array(
		'names'  => array(
			'name'   => 'CC BY 4.0',
			'url'    => 'https://creativecommons.org/licenses/by/4.0/',
			'credit' => 'Names, verses and family links: STEP Bible (www.STEPBible.org), based on work at Tyndale House, Cambridge, CC BY 4.0, with changes by The Bible Exposed.',
		),
		'places' => array(
			'name'   => 'CC BY 4.0',
			'url'    => 'https://creativecommons.org/licenses/by/4.0/',
			'credit' => 'Places: Bible Geocoding data, OpenBible.info, CC BY 4.0, with changes by The Bible Exposed. Some positions: © OpenStreetMap contributors, ODbL.',
		),
		'text'   => array(
			'name'   => 'Public domain',
			'url'    => 'https://creativecommons.org/publicdomain/mark/1.0/',
			'credit' => 'The text of a passage is in the public domain.',
		),
		'links'  => array(
			'name'   => 'Free to use with a link',
			'url'    => tbe_api_docs_url() . '#licence',
			'credit' => 'Titles, dates and links: The Bible Exposed. Link to the page that you use. The texts of the pages are not part of the API and keep their copyright.',
		),
	);
}

/**
 * Every route: path, what it does, its fields, the licences of its answer, an example and the function that answers.
 * A field is [type, needed, what it is, extra rules].
 */
function tbe_api_routes(): array {
	$page   = array( 'integer', false, __( 'Which page of the list, from 1.', 'tbe-child' ), array( 'minimum' => 1, 'maximum' => 1000, 'default' => 1 ) ); // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound -- One short rule.
	$some   = array( 'integer', false, __( 'How many on a page, up to 100.', 'tbe-child' ), array( 'minimum' => 1, 'maximum' => 100, 'default' => 50 ) ); // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound -- One short rule.
	$name   = array( 'string', true, __( 'The id of a name, as in its address in the encyclopedia: "moses".', 'tbe-child' ), array( 'pattern' => '^[a-z][a-z0-9-]{0,119}$' ) );
	$book   = array( 'string', false, __( 'A book, as in its address: "1-samuel".', 'tbe-child' ), array( 'enum' => array_map( 'strval', array_keys( TBE_Bible::books() ) ) ) );
	$free   = array_keys( array_filter( TBE_Translations::all(), static fn( $t ) => $t['free'] ) );
	$search = array( 'string', true, __( 'What to look for.', 'tbe-child' ), array( 'minLength' => 2, 'maxLength' => 120 ) ); // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound -- One short rule.
	return array(
		'search'     => array(
			'path'     => '/search',
			'about'    => __( 'Find a name, a passage, a subject or a page.', 'tbe-child' ),
			'fields'   => array(
				'q'    => $search,
				'type' => array( 'string', false, __( 'Only this type of thing.', 'tbe-child' ), array( 'enum' => array_keys( TBE_Graph::types() ) ) ),
			),
			'licences' => array( 'names', 'links' ),
			'example'  => '/search?q=nicaea',
			'answer'   => static fn( $r ) => array( 'found' => array_map( 'tbe_api_node', TBE_Graph::find( (string) $r['q'], 50, (string) $r['type'] ) ) ),
		),
		'graph'      => array(
			'path'     => '/graph/{type}/{id}',
			'about'    => __( 'One thing and what it is joined to, in groups, each link with its reason.', 'tbe-child' ),
			'fields'   => array(
				'type' => array( 'string', true, __( 'The type of the thing.', 'tbe-child' ), array( 'enum' => array_keys( TBE_Graph::types() ) ) ),
				'id'   => array( 'string', true, __( 'Its id, as the search gives it.', 'tbe-child' ), array( 'pattern' => '^[a-z0-9-]{1,120}$' ) ),
			),
			'licences' => array( 'names', 'links' ),
			'example'  => '/graph/name/ruth',
			'answer'   => 'tbe_api_graph',
		),
		'passages'   => array(
			'path'     => '/passages/{ref}',
			'about'    => __( 'A passage: its names, the pages that read it, and its text in translations in the public domain.', 'tbe-child' ),
			'fields'   => array(
				'ref' => array( 'string', true, __( 'The passage as an id: "john-1-1", "john-1-1-18" or "psalms-23".', 'tbe-child' ), array( 'pattern' => '^[a-z0-9-]{3,60}$' ) ),
				't'   => array( 'array', false, __( 'Translations to give the text in, with commas between them. None is given unless you ask.', 'tbe-child' ), array( 'items' => array( 'type' => 'string', 'enum' => $free ), 'default' => array() ) ), // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound -- One short rule.
			),
			'licences' => array( 'names', 'text', 'links' ),
			'example'  => '/passages/ruth-4-17?t=kjv,web',
			'answer'   => 'tbe_api_passage',
		),
		'names'      => array(
			'path'     => '/names',
			'about'    => __( 'The names of the encyclopedia, in the order of the alphabet.', 'tbe-child' ),
			'fields'   => array(
				'kind'     => array( 'string', false, __( 'Only this kind of name.', 'tbe-child' ), array( 'enum' => array_keys( TBE_Encyclopedia::kinds() ) ) ),
				'page'     => $page,
				'per_page' => $some,
			),
			'licences' => array( 'names' ),
			'example'  => '/names?kind=woman&per_page=5',
			'answer'   => 'tbe_api_names',
		),
		'name'       => array(
			'path'     => '/names/{id}',
			'about'    => __( 'One name: every verse, its Hebrew and Greek, the family, and the site of a place.', 'tbe-child' ),
			'fields'   => array( 'id' => $name ),
			'licences' => array( 'names', 'places' ),
			'example'  => '/names/ruth',
			'answer'   => 'tbe_api_name',
		),
		'relations'  => array(
			'path'     => '/relations',
			'about'    => __( 'How two people are related, step by step.', 'tbe-child' ),
			'fields'   => array(
				'a' => $name,
				'b' => $name,
			),
			'licences' => array( 'names' ),
			'example'  => '/relations?a=ruth&b=david',
			'answer'   => 'tbe_api_relation',
		),
		'places'     => array(
			'path'     => '/places',
			'about'    => __( 'The places of the atlas with their positions, the most named first.', 'tbe-child' ),
			'fields'   => array(
				'book'     => $book,
				'page'     => $page,
				'per_page' => $some,
			),
			'licences' => array( 'places' ),
			'example'  => '/places?book=acts&per_page=5',
			'answer'   => 'tbe_api_places',
		),
		'chronology' => array(
			'path'     => '/chronology',
			'about'    => __( 'The ages of Genesis in three texts, the reigns of the kings, and the dated events.', 'tbe-child' ),
			'fields'   => array(),
			'licences' => array( 'links' ),
			'example'  => '/chronology',
			'answer'   => 'tbe_api_chronology',
		),
		'openapi'    => array(
			'path'     => '/openapi',
			'about'    => __( 'This handbook for machines, as OpenAPI 3.1.', 'tbe-child' ),
			'fields'   => array(),
			'licences' => array( 'links' ),
			'example'  => '/openapi',
			'answer'   => 'tbe_api_openapi',
		),
	);
}

/** A thing of the graph as the API gives it. */
function tbe_api_node( array $node ): array {
	return array(
		'type'  => $node['type'],
		'id'    => $node['id'],
		'title' => $node['title'],
		'about' => $node['about'],
		'url'   => $node['url'],
	) + ( isset( $node['why'] ) ? array( 'why' => $node['why'] ) : array() );
}

/** The answer when there is no such thing. */
function tbe_api_missing(): WP_Error {
	return new WP_Error( 'tbe_not_found', __( 'There is nothing with that id.', 'tbe-child' ), array( 'status' => 404 ) );
}

/** @return array|WP_Error */
function tbe_api_graph( $r ) {
	$node = tbe_graph_node( (string) $r['type'], (string) $r['id'] );
	if ( ! $node ) {
		return tbe_api_missing();
	}
	$groups = array();
	foreach ( TBE_Graph::links( $node['type'], $node['id'] ) as $id => [ $title, $items ] ) {
		$groups[] = array(
			'group' => $id,
			'title' => $title,
			'items' => array_map( 'tbe_api_node', $items ),
		);
	}
	return array(
		'thing' => tbe_api_node( $node ),
		'links' => $groups,
	);
}

/** @return array|WP_Error */
function tbe_api_passage( $r ) {
	$id = (string) $r['ref'];
	$p  = TBE_Graph::passage( $id );
	if ( ! $p ) {
		return tbe_api_missing();
	}
	$out  = tbe_api_graph(
		array(
			'type' => 'passage',
			'id'   => $id,
		)
	);
	$text = array();
	foreach ( array_unique( (array) $r['t'] ) as $t ) {
		if ( empty( TBE_Translations::all()[ $t ]['free'] ) ) {
			continue; // The rule of the field refuses it already: a text under copyright never leaves here.
		}
		$verses = array();
		foreach ( TBE_Translations::chapter( (string) $t, $p['book'], $p['chapter'] ) as $n => $words ) {
			if ( ! $p['vstart'] || ( $n >= $p['vstart'] && $n <= $p['vend'] ) ) {
				$verses[] = array(
					'verse' => (int) $n,
					'text'  => $words,
				);
			}
		}
		$text[] = array(
			'translation' => (string) $t,
			'name'        => TBE_Translations::all()[ $t ]['name'],
			'verses'      => $verses,
		);
	}
	return array(
		'passage' => array(
			'book'    => $p['book'],
			'chapter' => $p['chapter'],
			'from'    => $p['vstart'] ? $p['vstart'] : null,
			'to'      => $p['vend'] ? $p['vend'] : null,
		) + $out['thing'],
		'text'    => $text,
		'links'   => $out['links'],
	);
}

/** One page of a list. */
function tbe_api_page( array $rows, $r, callable $each ): array {
	$size = (int) $r['per_page'];
	return array(
		'total' => count( $rows ),
		'pages' => (int) ceil( count( $rows ) / $size ),
		'page'  => (int) $r['page'],
		'items' => array_map( $each, array_slice( array_values( $rows ), ( (int) $r['page'] - 1 ) * $size, $size ) ),
	);
}

/** A row of the encyclopedia's index. */
function tbe_api_row( array $row ): array {
	return array(
		'id'     => $row[0],
		'name'   => $row[1],
		'kind'   => $row[2],
		'verses' => $row[3],
		'first'  => str_replace( ' ', '-', $row[4] ),
		'also'   => $row[5],
		'url'    => TBE_Encyclopedia::url( $row[0] ),
	);
}

function tbe_api_names( $r ): array {
	$kind = (string) $r['kind'];
	return tbe_api_page( array_filter( TBE_Encyclopedia::index(), static fn( $row ) => '' === $kind || $row[2] === $kind ), $r, 'tbe_api_row' );
}

/** @return array|WP_Error */
function tbe_api_name( $r ) {
	$id    = (string) $r['id'];
	$row   = TBE_Encyclopedia::row( $id );
	$entry = $row ? TBE_Encyclopedia::entry( $id ) : null;
	if ( ! $entry ) {
		return tbe_api_missing();
	}
	$verses = array();
	foreach ( $entry['r'] as $book => $at ) {
		$verses[] = array(
			'book'   => (string) $book,
			'verses' => array_map( static fn( $v ) => str_replace( '.', ':', $v ), explode( ' ', (string) $at ) ),
		);
	}
	$out    = array( 'name' => tbe_api_row( $row ) ) + array(
		'original' => array_map(
			static fn( $f ) => array(
				'strong' => $f[0],
				'word'   => $f[1],
			),
			(array) ( $entry['f'] ?? array() )
		),
		'verses'   => $verses,
	);
	$person = TBE_Genealogy::person( $id );
	if ( $person ) {
		$out['family'] = array(
			'parents'  => $person['p'] ?? array(),
			'partners' => $person['s'] ?? array(),
			'siblings' => $person['b'] ?? array(),
			'children' => $person['c'] ?? array(),
		);
	}
	$place = 'place' === $row[2] ? TBE_Atlas::of_entry( $id, (string) $row[1] ) : null;
	if ( $place ) {
		$out['site'] = tbe_api_place( $place );
	}
	return $out;
}

/** @return array|WP_Error */
function tbe_api_relation( $r ) {
	$a = (string) $r['a'];
	$b = (string) $r['b'];
	if ( ! TBE_Genealogy::person( $a ) || ! TBE_Genealogy::person( $b ) || $a === $b ) {
		return tbe_api_missing();
	}
	$found = TBE_Genealogy::relation( $a, $b );
	$steps = array();
	foreach ( $found['path'] ?? array() as $i => $id ) {
		$steps[] = array(
			'id'   => $id,
			'name' => TBE_Genealogy::all()[ $id ]['n'],
			'as'   => $i ? tbe_kin_step( $found['path'][ $i - 1 ], $id ) : null,
		);
	}
	return array(
		'related'  => (bool) $found,
		'sentence' => $found ? tbe_kin_sentence( $a, $b, $found ) : null,
		'shared'   => $found && '' !== $found['shared'] ? $found['shared'] : null,
		'steps'    => $steps,
	);
}

/** A place of the atlas. */
function tbe_api_place( array $place ): array {
	return array(
		'id'        => $place['id'],
		'name'      => $place['n'],
		'today'     => '' !== $place['m'] ? $place['m'] : null,
		'longitude' => $place['at'][0],
		'latitude'  => $place['at'][1],
		'agreement' => $place['c'],
		'type'      => $place['t'],
		'verses'    => $place['v'],
		'also'      => $place['o'] ?? array(),
		'entry'     => $place['e'] ?? null,
	);
}

function tbe_api_places( $r ): array {
	$places = array();
	foreach ( TBE_Atlas::find( '', '', (string) $r['book'] ) as $id => $place ) {
		$places[] = array( 'id' => (string) $id ) + $place;
	}
	return tbe_api_page( $places, $r, 'tbe_api_place' );
}

function tbe_api_chronology(): array {
	$data  = TBE_Chronology::data();
	$ages  = array();
	$texts = array_keys( TBE_Chronology::texts() );
	foreach ( $data['before']['names'] as $i => $name ) {
		$row = array( 'name' => $name );
		foreach ( $texts as $text ) {
			$row[ $text ] = array(
				'father_at' => $data['before'][ $text ][ $i ][0],
				'dies_at'   => $data['before'][ $text ][ $i ][1],
			);
		}
		$ages[] = $row;
	}
	$after = array();
	foreach ( $data['after']['names'] as $i => $name ) {
		$row = array( 'name' => $name );
		foreach ( $texts as $text ) {
			$row[ $text ] = $data['after'][ $text ][ $i ];
		}
		$after[] = $row;
	}
	$units = array(
		'y' => 'years',
		'm' => 'months',
		'd' => 'days',
	);
	$king  = static fn( $k ) => array(
		'name'      => $k['name'],
		'entry'     => $k['e'],
		'reign'     => $k['reign'][0],
		'unit'      => $units[ $k['reign'][1] ],
		'verse'     => $k['ref'],
		'bc_thiele' => $k['dates'],
	);
	return array(
		'texts'          => TBE_Chronology::texts(),
		'before_flood'   => $ages,
		'adam_to_flood'  => $data['flood'],
		'after_flood'    => $after,
		'flood_to_abram' => $data['abram'],
		'kings'          => array_map( static fn( $list ) => array_map( $king, $list ), $data['kings'] ),
		'events'         => array_map(
			static fn( $e ) => array(
				'id'         => $e['id'],
				'date'       => $e['date'],
				'title'      => $e['title'],
				'confidence' => $e['confidence'],
				'passages'   => $e['passages'],
				'url'        => TBE_Chronology::url( $e['id'] ),
			),
			TBE_Chronology::events()
		),
	);
}

/** The schema of one field, as WordPress and OpenAPI both read it. */
function tbe_api_schema( array $field ): array {
	return array( 'type' => $field[0] ) + $field[3];
}

/** The OpenAPI file. */
function tbe_api_openapi(): array {
	$paths = array();
	foreach ( tbe_api_routes() as $id => $route ) {
		$fields = array();
		foreach ( $route['fields'] as $name => $field ) {
			$inside   = str_contains( $route['path'], '{' . $name . '}' );
			$fields[] = array(
				'name'        => $name,
				'in'          => $inside ? 'path' : 'query',
				'required'    => $inside || $field[1],
				'description' => $field[2],
				'schema'      => tbe_api_schema( $field ),
			) + ( 'array' === $field[0] ? array(
				'style'   => 'form',
				'explode' => false,
			) : array() );
		}
		$paths[ $route['path'] ] = array(
			'get' => array(
				'operationId' => $id,
				'summary'     => $route['about'],
				'parameters'  => $fields,
				'responses'   => array(
					'200' => array( 'description' => __( 'The answer, with "licence" beside it.', 'tbe-child' ) ),
					'400' => array( 'description' => __( 'A field is missing or wrong.', 'tbe-child' ) ),
					'404' => array( 'description' => __( 'There is nothing with that id.', 'tbe-child' ) ),
					'429' => array( 'description' => __( 'Too many requests in this minute.', 'tbe-child' ) ),
				),
			),
		);
	}
	return array(
		'openapi' => '3.1.0',
		'info'    => array(
			'title'          => get_bloginfo( 'name' ) . ' API',
			'version'        => '1',
			'description'    => __( 'Names, places, families, dates and links from the study tools of this site. Read only.', 'tbe-child' ),
			'termsOfService' => tbe_api_docs_url() . '#licence',
		),
		'servers' => array( array( 'url' => untrailingslashit( rest_url( 'tbe/v1' ) ) ) ),
		'paths'   => $paths,
	);
}

/** Answer one route: count the request, work out the answer, and give it with its licence. */
function tbe_api_answer( array $route, $request ) {
	/**
	 * How many requests one address may send to the API in a minute. 0 lifts the limit.
	 *
	 * @param int $limit
	 */
	$limit = (int) apply_filters( 'tbe_api_limit', TBE_API_LIMIT );
	$left  = tbe_rate_left( 'api', $limit );
	$heads = $limit > 0 ? array(
		'X-RateLimit-Limit'     => (string) $limit,
		'X-RateLimit-Remaining' => (string) max( 0, $left ),
	) : array();
	if ( $left < 0 ) {
		return new WP_REST_Response(
			array(
				'code'    => 'tbe_too_many',
				'message' => __( 'Too many requests in this minute. Wait and try again.', 'tbe-child' ),
				'data'    => array( 'status' => 429 ),
			),
			429,
			$heads + array(
				'Retry-After'   => (string) ( 60 - time() % 60 ),
				'Cache-Control' => 'no-store',
			)
		);
	}
	$data = call_user_func( $route['answer'], $request );
	if ( is_wp_error( $data ) ) {
		return new WP_REST_Response(
			array(
				'code'    => $data->get_error_code(),
				'message' => $data->get_error_message(),
				'data'    => $data->get_error_data(),
			),
			(int) ( $data->get_error_data()['status'] ?? 500 ),
			$heads + array( 'Cache-Control' => 'no-store' )
		);
	}
	if ( ! isset( $data['openapi'] ) ) {
		$data = array(
			'data'    => $data,
			'licence' => array_values( array_intersect_key( tbe_api_licences(), array_flip( $route['licences'] ) ) ),
		);
	}
	$tag    = '"' . substr( hash( 'sha256', TBE_VERSION . wp_json_encode( $data ) ), 0, 24 ) . '"';
	$heads += array(
		'ETag'          => $tag,
		'Cache-Control' => 'public, max-age=' . TBE_API_KEEP,
	);
	return str_contains( (string) $request->get_header( 'if_none_match' ), $tag ) ? new WP_REST_Response( null, 304, $heads ) : new WP_REST_Response( $data, 200, $heads );
}

add_action(
	'rest_api_init',
	static function () {
		if ( ! tbe_api_on() ) {
			return;
		}
		foreach ( tbe_api_routes() as $route ) {
			$args = array();
			foreach ( $route['fields'] as $name => $field ) {
				$args[ $name ] = tbe_api_schema( $field ) + array(
					'required'    => $field[1],
					'description' => $field[2],
				);
			}
			register_rest_route(
				'tbe/v1',
				(string) preg_replace( '/\{([a-z]+)\}/', '(?P<$1>[a-z0-9-]+)', $route['path'] ),
				array(
					'methods'             => 'GET',
					'permission_callback' => '__return_true', // Public on purpose: it only reads what the pages show.
					'args'                => $args,
					'callback'            => static fn( WP_REST_Request $request ) => tbe_api_answer( $route, $request ),
				)
			);
		}
	}
);

/** /research-api/: the handbook. */
function tbe_view_api(): string {
	$base = untrailingslashit( rest_url( 'tbe/v1' ) );
	$out  = '<div class="tbe-reader tbe-study tbe-api"><h1 class="tbe-title">' . esc_html__( 'Research API', 'tbe-child' ) . '</h1><p class="tbe-center tbe-muted">' . esc_html__( 'The data behind the study tools, as JSON', 'tbe-child' ) . '</p>'
		. '<p>' . esc_html__( 'Use it to look up names, places, families, dates and the links between passages and studies in a program of your own. It is free, it needs no key, and it only reads.', 'tbe-child' ) . '</p>'
		. '<h2 class="tbe-ornament" id="start">' . esc_html__( 'How to ask', 'tbe-child' ) . '</h2><p>' . esc_html__( 'Every address starts with this:', 'tbe-child' ) . '</p><pre tabindex="0" role="region" aria-label="' . esc_attr__( 'The start of every address', 'tbe-child' ) . '"><code class="language-bash">' . esc_html( $base ) . '</code></pre>'
		. '<p>' . esc_html__( 'For example, this asks how Ruth and David are related:', 'tbe-child' ) . '</p><pre tabindex="0" role="region" aria-label="' . esc_attr__( 'An example request', 'tbe-child' ) . '"><code class="language-bash">curl "' . esc_html( $base . '/relations?a=ruth&b=david' ) . '"</code></pre>'
		. '<p>' . esc_html__( 'An answer has two parts: "data" holds what you asked for, and "licence" says how you may use it. The OpenAPI file has the answer by itself.', 'tbe-child' ) . '</p>'
		. '<h2 class="tbe-ornament" id="routes">' . esc_html__( 'What you can ask', 'tbe-child' ) . '</h2>';
	foreach ( tbe_api_routes() as $id => $route ) {
		$fields = '';
		foreach ( $route['fields'] as $name => $field ) {
			$enum    = $field[3]['enum'] ?? $field[3]['items']['enum'] ?? array();
			$fields .= '<li><code>' . esc_html( $name ) . '</code>' . ( $field[1] ? ' <span class="tbe-muted">' . esc_html__( '(needed)', 'tbe-child' ) . '</span>' : '' ) . ' ' . esc_html( $field[2] ) . ( $enum && count( $enum ) <= 30 ? ' <span class="tbe-muted">' . esc_html( implode( ', ', $enum ) ) . '</span>' : '' ) . '</li>';
		}
		$out .= '<h3 class="tbe-api__path" id="' . esc_attr( $id ) . '"><code>GET ' . esc_html( $route['path'] ) . '</code></h3><p>' . esc_html( $route['about'] ) . '</p>' . ( '' !== $fields ? '<ul class="tbe-api__params">' . $fields . '</ul>' : '' )
			. '<p>' . esc_html__( 'Example:', 'tbe-child' ) . ' <a href="' . esc_url( $base . $route['example'] ) . '" rel="nofollow"><code>' . esc_html( $route['example'] ) . '</code></a></p>';
	}
	$rows = '';
	foreach ( tbe_api_licences() as $licence ) {
		$rows .= '<li><a href="' . esc_url( $licence['url'] ) . '">' . esc_html( $licence['name'] ) . '</a>. ' . esc_html( $licence['credit'] ) . '</li>';
	}
	$limit = (int) apply_filters( 'tbe_api_limit', TBE_API_LIMIT );
	return $out . '<h2 class="tbe-ornament" id="licence">' . esc_html__( 'Licence', 'tbe-child' ) . '</h2><p>' . esc_html__( 'The data comes from several places, so each answer names its own terms. They are these:', 'tbe-child' ) . '</p><ul class="tbe-study__list">' . $rows . '</ul>'
		. '<p>' . esc_html__( 'The English Standard Version is under copyright and is not in the API. The studies, notes and descriptions on this site are not in it either: you get their titles and addresses.', 'tbe-child' ) . '</p>'
		. '<h2 class="tbe-ornament" id="limits">' . esc_html__( 'Limits and errors', 'tbe-child' ) . '</h2><p>'
		. ( $limit > 0 ? esc_html(
			/* translators: %s: number of requests */
			sprintf( __( 'One address may send %s requests a minute. The header X-RateLimit-Remaining says how many are left. Over the limit the answer is 429, and Retry-After says how many seconds to wait.', 'tbe-child' ), number_format_i18n( $limit ) )
		) . ' ' : '' ) . esc_html__( 'Keep the answers: they change only when the site does. Send the ETag of an answer back in If-None-Match, and an answer that has not changed comes back as an empty 304.', 'tbe-child' ) . '</p>'
		. '<p>' . esc_html__( 'A wrong field gives 400 and an unknown id 404, each with a "code" and a "message".', 'tbe-child' ) . '</p>'
		. '<h2 class="tbe-ornament" id="safety">' . esc_html__( 'Privacy and changes', 'tbe-child' ) . '</h2><p>' . esc_html__( 'To count requests the API uses a scrambled form of your address, and drops the count after two minutes. The API gives nothing about readers or writers.', 'tbe-child' ) . '</p><p>' . esc_html__( 'New fields may be added to version 1 at any time. A change that would break a program gets a new version number.', 'tbe-child' ) . '</p></div>';
}
