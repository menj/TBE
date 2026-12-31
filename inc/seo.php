<?php
/**
 * Search engine basics on every page (0.10.39), after Google's "Search Engine Optimization Starter Guide": a
 * unique, accurate title; a description meta tag that summarises the page; one canonical address for each
 * document; robots rules that keep internal search results and missing pages out of the index; and the Open
 * Graph and Twitter tags that show the same title, summary and address when a page is shared.
 *
 * With Rank Math (or Yoast SEO) active, the plugin is in charge, with two exceptions:
 * - The theme's own pages (the reader, the lexicon, the manuscripts and the rest of tbe_request()) are pages the
 *   plugin cannot know: WordPress sees them as the home page. There the theme's title, description, canonical,
 *   robots and sharing tags replace the plugin's.
 * - On every other page the plugin's value is kept, and the theme only fills a value the plugin left empty
 *   (a post with no description written in Rank Math gets the theme's summary of it).
 * Without such a plugin the theme writes the tags itself. Filter: tbe_seo_meta.
 *
 * @package tbe-child
 */

defined( 'ABSPATH' ) || exit;

/** Longest description the theme writes, in characters: Google shows about this much. */
const TBE_SEO_DESCRIPTION_LENGTH = 155;

/** The SEO plugin in charge: 'rank-math', 'yoast' or ''. */
function tbe_seo_plugin(): string {
	if ( defined( 'RANK_MATH_VERSION' ) ) {
		return 'rank-math';
	}
	return defined( 'WPSEO_VERSION' ) ? 'yoast' : '';
}

/** Plain text, one line, cut at a word boundary to $max characters with an ellipsis. */
function tbe_seo_clip( string $text, int $max = TBE_SEO_DESCRIPTION_LENGTH ): string {
	$text = html_entity_decode( wp_strip_all_tags( $text ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	$text = trim( (string) preg_replace( '/\s+/u', ' ', $text ) );
	if ( mb_strlen( $text ) <= $max ) {
		return $text;
	}
	$cut   = mb_substr( $text, 0, $max - 1 );
	$space = mb_strrpos( $cut, ' ' );
	if ( false !== $space && $space > $max * 0.6 ) {
		$cut = mb_substr( $cut, 0, $space );
	}
	return rtrim( $cut, " ,;:.-\u{2013}\u{2014}" ) . '…';
}

/** The text of the first verses of a list of verses (each with 't', or 'e' for an English line), clipped. */
function tbe_seo_verses_text( array $verses, int $max ): string {
	$text = '';
	foreach ( $verses as $verse ) {
		$line = is_array( $verse ) ? (string) ( $verse['t'] ?? ( $verse['e'] ?? '' ) ) : '';
		if ( '' === trim( wp_strip_all_tags( $line ) ) ) {
			continue;
		}
		$text .= ' ' . $line;
		if ( mb_strlen( $text ) > $max ) {
			break;
		}
	}
	return tbe_seo_clip( $text, $max );
}

/** "Label: text", the text clipped so the whole fits the description length. */
function tbe_seo_with_lead( string $lead, string $text ): string {
	$room = TBE_SEO_DESCRIPTION_LENGTH - mb_strlen( $lead ) - 2;
	$text = tbe_seo_clip( $text, max( 40, $room ) );
	return '' === $text ? $lead : $lead . ': ' . $text;
}

/** The title of a theme page (tbe_request()) without the site name. */
function tbe_seo_route_title(): string {
	$parts = apply_filters( 'document_title_parts', array( 'title' => '' ) );
	return (string) ( $parts['title'] ?? '' );
}

/** The description of a theme page (tbe_request()). */
function tbe_seo_route_description( array $request ): string {
	$name = static function ( $book ): string {
		return is_array( $book ) ? (string) ( $book['name'] ?? '' ) : '';
	};
	switch ( $request['view'] ) {
		case 'chapter':
			$label  = TBE_Bible::label( (string) $request['book']['slug'], (int) $request['chapter'] );
			$verses = (array) TBE_Bible::chapter( (string) $request['book']['slug'], (int) $request['chapter'] );
			return tbe_seo_with_lead( $label, tbe_seo_verses_text( $verses, 200 ) );
		case 'further-chapter':
			$chapter = (array) TBE_Further::chapter( (array) $request['book'], (int) $request['chapter'] );
			return tbe_seo_with_lead( TBE_Further::label( (string) $request['book']['slug'], (int) $request['chapter'] ), tbe_seo_verses_text( (array) ( $chapter['verses'] ?? array() ), 200 ) );
		case 'lxx-chapter':
			$verses = TBE_Septuagint::verses( (array) $request['book'], (int) $request['chapter'] );
			return tbe_seo_with_lead( TBE_Septuagint::label( (string) $request['book']['slug'], (int) $request['chapter'] ), tbe_seo_verses_text( $verses, 200 ) );
		case 'interlinear':
			$label = TBE_Bible::label( (string) $request['book']['slug'], (int) $request['chapter'] );
			$lang  = 'OT' === ( $request['book']['testament'] ?? '' ) ? __( 'Hebrew', 'tbe-child' ) : __( 'Greek', 'tbe-child' );
			/* translators: 1: passage such as Genesis 1, 2: Hebrew or Greek */
			return sprintf( __( '%1$s word by word: the %2$s text with transliteration, English glosses, grammar and Strong\'s numbers linked to the lexicon.', 'tbe-child' ), $label, $lang );
		case 'book':
			$count = (int) ( $request['book']['chapters'] ?? 0 );
			/* translators: 1: book name, 2: number of chapters */
			return sprintf( _n( 'Read %1$s, %2$d chapter, with commentary notes, cross-references, the Hebrew and Greek interlinear and manuscript evidence.', 'Read %1$s, all %2$d chapters, with commentary notes, cross-references, the Hebrew and Greek interlinear and manuscript evidence.', $count, 'tbe-child' ), $name( $request['book'] ), $count );
		case 'further-book':
			$book  = (array) $request['book'];
			$count = count( (array) ( $book['chapters'] ?? array() ) );
			/* translators: 1: book name, 2: number of chapters, 3: translation credit */
			return tbe_seo_clip( sprintf( __( '%1$s in %2$d chapters, a book outside the 66, with its source and translation: %3$s', 'tbe-child' ), $name( $book ), $count, wp_strip_all_tags( (string) ( $book['translation'] ?? '' ) ) ) );
		case 'lxx-book':
			/* translators: %s: book name */
			return sprintf( __( '%s in the Septuagint, the Greek Old Testament, chapter by chapter in Greek with Brenton\'s English translation.', 'tbe-child' ), TBE_Septuagint::label( (string) $request['book']['slug'] ) );
		case 'lexicon-entry':
			$entry = (array) $request['entry'];
			$sense = (array) ( $entry['s'][0] ?? array() );
			$lead  = sprintf( '%1$s (%2$s), %3$s', (string) ( $sense['w'] ?? '' ), (string) ( $entry['num'] ?? '' ), (string) ( $sense['g'] ?? '' ) );
			return tbe_seo_with_lead( $lead, TBE_Lexicon::definition( (string) ( $sense['d'] ?? ( $entry['d'] ?? '' ) ) ) );
		case 'lexicon-letter':
			$lang = 'hebrew' === ( $request['lang'] ?? '' ) ? __( 'Hebrew', 'tbe-child' ) : __( 'Greek', 'tbe-child' );
			/* translators: 1: Hebrew or Greek, 2: letter */
			return sprintf( __( 'Every %1$s word that begins with %2$s, with its Strong\'s number, meaning and the verses where it is used.', 'tbe-child' ), $lang, (string) ( TBE_Lexicon::letters( (string) $request['lang'] )[ $request['letter'] ] ?? '' ) );
		case 'hub':
			return (string) $request['hub']['description'];
		case 'theology':
			return (string) $request['landing']['description'];
		case 'theology-section':
			return (string) $request['section']['description'];
		case 'hub-topic':
			return (string) $request['topic']['summary'];
		case 'passage':
			/* translators: %s: passage, such as John 3:16 */
			return tbe_seo_clip( sprintf( __( '%s in several translations, with the words of the original, the manuscripts, the notes and studies that read it, and how to cite it.', 'tbe-child' ), TBE_Passage::label( $request['passage'] ) ) );
		case 'atlas-journey':
			return tbe_seo_clip( (string) $request['journey']['summary'] );
		case 'genealogy-person':
			/* translators: 1: name, 2: first verse that names the person, 3: a sentence on the size of the family */
			return tbe_seo_clip( sprintf( __( 'The family of %1$s (%2$s) in the Bible: parents, brothers and sisters, children and descendants. %3$s', 'tbe-child' ), (string) $request['person']['n'], tbe_encyclopedia_first( (array) TBE_Encyclopedia::row( (string) $request['person']['id'] ) ), tbe_kin_summary( $request['person'] ) ) );
		case 'encyclopedia-letter':
			/* translators: %s: letter */
			return sprintf( __( 'People, places, peoples and feasts of the Bible that begin with %s, with the studies, books and terms on this site.', 'tbe-child' ), strtoupper( (string) $request['letter'] ) );
		case 'encyclopedia-entry':
			$text = TBE_Encyclopedia::description( (string) $request['entry']['slug'] );
			return tbe_seo_clip( '' !== $text ? $text : $request['entry']['n'] . ': ' . tbe_encyclopedia_sentence( $request['entry'], TBE_Encyclopedia::row( (string) $request['entry']['slug'] ) ) . ' ' . __( 'Every verse, the Hebrew and Greek, and the family.', 'tbe-child' ) );
		case 'plan':
			return (string) $request['plan']['summary'];
		case 'difficulty':
			return (string) $request['difficulty']['summary'];
		case 'council':
		case 'movement':
		case 'father':
		case 'author':
			return (string) $request[ $request['view'] ]['summary'];
		case 'prophecy':
			return (string) $request['prophecy']['summary'];
		case 'narrative':
			return (string) $request['narrative']['summary'];
		case 'witness':
			/* translators: 1: manuscript, 2: date and place, 3: what it has */
			return tbe_seo_clip( sprintf( __( '%1$s: %2$s. %3$s.', 'tbe-child' ), $request['witness']['name'], $request['witness']['date'], $request['witness']['contents'] ), 155 );
		case 'comparison':
			return (string) $request['comparison']['summary'];
		case 'evidence-page':
			return (string) $request['proposition']['summary'];
		case 'words-page':
			/* translators: 1: book, 2: counts, such as 143 passages, 583 verses, 11,821 words */
			return tbe_seo_clip( sprintf( __( 'What Jesus says in %1$s, passage by passage, and to whom: %2$s, with notes where the speaker or the text is in question.', 'tbe-child' ), TBE_Words::name( (string) $request['page'] ), tbe_words_count( TBE_Words::units( (string) $request['page'] ) ) ) );
		case 'gospel':
			$p     = (array) $request['passage'];
			$where = array_map( static fn( $b ) => TBE_Gospels::label( $p, $b ), TBE_Gospels::books_of( $p ) );
			/* translators: 1: passage title, 2: references */
			return tbe_seo_clip( sprintf( __( '%1$s: %2$s side by side in the ESV, with the Greek words they share and where they differ.', 'tbe-child' ), (string) $p['title'], implode( ', ', $where ) ) );
		case 'manuscript':
			/* translators: %s: passage such as Mark 16:9-20 */
			return sprintf( __( 'What the manuscripts say about %s: the witnesses, their dates, page images and the variant readings side by side.', 'tbe-child' ), TBE_Manuscripts::label( (array) $request['passage'] ) );
	}
	$fixed = array(
		'books'              => __( 'All the books of the Bible in canon order, Old and New Testament, with the books outside the 66 that other churches read.', 'tbe-child' ),
		'index'              => __( 'Every commentary note on the site, listed by book, chapter and verse.', 'tbe-child' ),
		'credits'            => __( 'The texts, translations, data and images used on The Bible Exposed, with their licences and the people to thank for them.', 'tbe-child' ),
		'interlinear-index'  => __( 'Hebrew and Greek interlinear for every chapter of the Bible: each word with transliteration, gloss, grammar and Strong\'s number.', 'tbe-child' ),
		'manuscripts'        => __( 'Passages where the ancient manuscripts disagree, with the witnesses, their dates, page images and the readings compared.', 'tbe-child' ),
		'gospels'            => __( 'Matthew, Mark, Luke and John side by side, passage by passage: where they agree word for word, where a later Gospel changes an earlier one, and where they disagree.', 'tbe-child' ),
		'evidence'           => __( 'Propositions about the Bible, each with the passages that support it, qualify it or appear to conflict with it, the words, the variants and an assessment.', 'tbe-child' ),
		'witnesses'          => __( 'The New Testament papyri, the great codices and the Hebrew manuscripts behind this site: their dates, where they were found, and where they are now.', 'tbe-child' ),
		'difficulties'       => __( 'Places where two passages of the Bible do not seem to agree, with the proposed harmonies, the critical responses, the manuscripts and an assessment.', 'tbe-child' ),
		'prophecies'         => __( 'Old Testament passages read of the Messiah: each in its own setting, in the New Testament, and as Jewish, Christian, Muslim and critical readers see it.', 'tbe-child' ),
		'councils'           => __( 'Church councils from Jerusalem to the Second Vatican Council: what each decided, who called it, who was there and which churches accept it.', 'tbe-child' ),
		'creeds'             => __( 'The Apostles’ Creed, the Creed of Nicaea, the Nicene Creed, the Athanasian Creed and two older ones: their texts, and a table that sets them side by side.', 'tbe-child' ),
		'movements'          => __( 'Ebionites, Marcionites, Arians and twelve other early Christian groups: what each taught, what our evidence is, and what became of them.', 'tbe-child' ),
		'authors'            => __( 'Who wrote each of the 66 books of the Bible: what the book says of its author, what tradition says, what the evidence shows, and what scholars hold.', 'tbe-child' ),
		'canon'              => __( 'How the list of the Bible’s books was fixed: Josephus, the Muratorian list, Eusebius, Athanasius, Luther and Trent compared, book by book.', 'tbe-child' ),
		'second-temple'      => __( 'Jewish writings between the Testaments: 1 Enoch, Jubilees, the Dead Sea Scrolls, Philo, Josephus, 4 Ezra and more, and why they matter for the Bible.', 'tbe-child' ),
		'fathers'            => __( 'The Church Fathers from Clement of Rome to John of Damascus: 34 writers, what each believed about God, Christ and scripture, and links to their works.', 'tbe-child' ),
		'doctrine'           => __( 'A timeline of Christian doctrine from Paul to 1870: the Trinity, who Jesus is, the Bible and salvation, with the words of the writers.', 'tbe-child' ),
		'lost-books'         => __( 'Books that the Bible and the Qur’an name and that are lost or not identified, from Jashar to the letter to Laodicea: what is known, and what is proposed.', 'tbe-child' ),
		'compare'            => __( 'Put any passages of the Bible side by side, or read one passage in several English translations, verse by verse, and share the address.', 'tbe-child' ),
		'concordance'        => __( 'Every place a Hebrew or Greek word of the Bible is used: search by meaning, Strong\'s number or grammar, and see the word, its form and the verse.', 'tbe-child' ),
		'word-frequency'     => __( 'How often each Hebrew and Greek word is used in a testament, a book or a chapter of the Bible, and which words stand out there.', 'tbe-child' ),
		'graph'              => __( 'Choose a person, a place, a passage or a subject, and see the names, studies, councils and events that meet in the same verses.', 'tbe-child' ),
		'plans'              => __( 'Ten short reading plans, each on one question: the oneness of God, Abraham, the prophets, the Law, repentance, prayer, worship and who Jesus is.', 'tbe-child' ),
		'api'                => __( 'A free, read-only API for Bible names, places, families, dates and links as JSON: addresses, examples, licences and limits.', 'tbe-child' ),
		'atlas'              => __( 'Maps of the places the Bible names, with their modern names, how sure each site is, and seven journeys from Abraham to Paul.', 'tbe-child' ),
		'genealogy'          => __( 'The families of the Bible: search a person, see how two people are related, and compare the two family lines of Jesus name by name.', 'tbe-child' ),
		'chronology'         => __( 'The ages of Genesis in the Hebrew, Samaritan and Greek texts, the reigns of the kings, and the events that other records can date.', 'tbe-child' ),
		'encyclopedia'       => __( 'The people, places, peoples and feasts of the Bible from A to Z, with every verse that names them, their family and their names in Hebrew and Greek.', 'tbe-child' ),
		'questions'          => __( 'Every question the studies answer, on God, Christ, sin, salvation, ethics, scripture and the end, by subject, book and strength of evidence.', 'tbe-child' ),
		'words'              => __( 'Every passage in which Jesus speaks in the New Testament, by book and by audience, with his words set apart from the narrator and notes on open questions.', 'tbe-child' ),
		'manuscripts-hebrew' => __( 'Places where the Hebrew Bible is written one way and read another (ketiv and qere), with what each reading means.', 'tbe-child' ),
		'which-bible'        => __( 'Which Bible? How the canons of the Jewish, Protestant, Catholic, Orthodox and Ethiopian churches differ, book by book.', 'tbe-child' ),
		'lexicon'            => __( 'A Hebrew and Greek lexicon of the Bible: every Strong\'s number with its meaning, grammar and the verses where the word is used.', 'tbe-child' ),
		'lexicon-frequency'  => __( 'The Greek words of the New Testament by how often they occur, for learning the most common words first.', 'tbe-child' ),
		'sitemap'            => __( 'A map of The Bible Exposed by subject: every book of the Bible and beyond, the study tools, the commentary, the glossary and the pages.', 'tbe-child' ),
		'lxx'                => __( 'The Septuagint, the Greek Old Testament, in Greek with Brenton\'s English translation, book by book and chapter by chapter.', 'tbe-child' ),
	);
	return $fixed[ $request['view'] ] ?? '';
}

/** The canonical address of the current request: its path on the home URL, with no query, or '' for none. */
function tbe_seo_current_path_url(): string {
	global $wp;
	$path = trim( (string) ( $wp->request ?? '' ), '/' );
	return '' === $path ? home_url( '/' ) : home_url( user_trailingslashit( $path ) );
}

/** The summary of a post: its excerpt if written, otherwise the start of its text. */
function tbe_seo_post_description( WP_Post $post ): string {
	if ( '' !== trim( $post->post_excerpt ) ) {
		return tbe_seo_clip( $post->post_excerpt );
	}
	$content = excerpt_remove_blocks( strip_shortcodes( $post->post_content ) );
	return tbe_seo_clip( $content );
}

/**
 * Everything the theme would say about this page: title (full, with the site name), description, canonical,
 * robots additions, Open Graph type and image, and whether it is a theme page.
 *
 * @param bool $fresh Work it out again (tests); otherwise the first result of the request is kept.
 * @return array{title:string,description:string,canonical:string,noindex:bool,type:string,route:bool,published:string,modified:string}
 */
function tbe_seo_meta( bool $fresh = false ): array {
	static $meta = null;
	if ( null !== $meta && ! $fresh ) {
		return $meta;
	}
	$site    = get_bloginfo( 'name' );
	$meta    = array(
		'title'       => '',
		'description' => '',
		'canonical'   => '',
		'noindex'     => false,
		'type'        => 'website',
		'route'       => false,
		'published'   => '',
		'modified'    => '',
	);
	$request = function_exists( 'tbe_request' ) ? tbe_request() : null;
	if ( $request ) {
		$meta['route'] = true;
		$title         = tbe_seo_route_title();
		$meta['title'] = '' === $title ? $site : $title . ' | ' . $site;
		if ( in_array( $request['view'], array( 'search', 'missing', 'encyclopedia-name', 'graph-node', 'notebook', 'notebook-shared' ), true ) || is_404() || ( 'encyclopedia-entry' === $request['view'] && ! TBE_Encyclopedia::listed( TBE_Encyclopedia::row( (string) $request['entry']['slug'] ) ) ) || ( 'genealogy-person' === $request['view'] && ! TBE_Genealogy::listed( (string) $request['person']['id'] ) ) ) {
			$meta['noindex'] = true;
		} else {
			$meta['description'] = tbe_seo_route_description( $request );
			// A verse page repeats words of its chapter, so the chapter is the address to index (0.10.67).
			$meta['canonical'] = 'passage' === $request['view'] ? TBE_Bible::url( (string) $request['book']['slug'], (int) $request['chapter'] ) : tbe_seo_current_path_url();
			$meta['type']      = in_array( $request['view'], array( 'chapter', 'further-chapter', 'lxx-chapter', 'lexicon-entry', 'hub-topic', 'theology-section', 'encyclopedia-entry', 'atlas-journey', 'genealogy-person' ), true ) ? 'article' : 'website';
		}
	} elseif ( is_404() || is_search() ) {
		$meta['noindex'] = true;
	} elseif ( is_front_page() ) {
		$tagline             = function_exists( 'tbe_setting' ) ? (string) tbe_setting( 'tagline' ) : '';
		$meta['description'] = tbe_seo_clip( '' !== $tagline ? $tagline : (string) get_bloginfo( 'description' ) );
		$meta['canonical']   = home_url( '/' );
		$page                = (int) get_option( 'page_on_front' );
		if ( '' === $meta['description'] && $page && get_post( $page ) ) {
			$meta['description'] = tbe_seo_post_description( get_post( $page ) );
		}
	} elseif ( is_singular() ) {
		$post                = get_queried_object();
		$meta['description'] = $post instanceof WP_Post ? tbe_seo_post_description( $post ) : '';
		$meta['canonical']   = (string) wp_get_canonical_url();
		$meta['type']        = is_page() ? 'website' : 'article';
		if ( $post instanceof WP_Post && 'article' === $meta['type'] ) {
			$meta['published'] = (string) get_post_time( 'c', true, $post );
			$meta['modified']  = (string) get_post_modified_time( 'c', true, $post );
		}
	} elseif ( is_category() || is_tag() || is_tax() ) {
		$term = get_queried_object();
		if ( $term instanceof WP_Term ) {
			$text = trim( wp_strip_all_tags( term_description( $term ) ) );
			/* translators: %s: topic name */
			$meta['description'] = tbe_seo_clip( '' !== $text ? $text : sprintf( __( 'Commentary notes and articles on %s.', 'tbe-child' ), $term->name ) );
			$meta['canonical']   = (string) get_pagenum_link( max( 1, (int) get_query_var( 'paged' ) ) );
		}
	} elseif ( is_post_type_archive() ) {
		$type  = get_queried_object();
		$label = is_object( $type ) && isset( $type->label ) ? (string) $type->label : '';
		$text  = is_object( $type ) && ! empty( $type->description ) ? (string) $type->description : '';
		/* translators: %s: section name such as Commentary */
		$meta['description'] = tbe_seo_clip( '' !== $text ? $text : sprintf( __( '%s: every entry, newest first.', 'tbe-child' ), $label ) );
		$meta['canonical']   = (string) get_pagenum_link( max( 1, (int) get_query_var( 'paged' ) ) );
	} elseif ( is_home() ) {
		$page                = (int) get_option( 'page_for_posts' );
		$meta['description'] = $page && get_post( $page ) ? tbe_seo_post_description( get_post( $page ) ) : '';
		$meta['canonical']   = (string) get_pagenum_link( max( 1, (int) get_query_var( 'paged' ) ) );
	} elseif ( is_date() || is_author() ) {
		// Date and author lists repeat what the posts and sections show: keep them out of the index, follow links.
		$meta['noindex'] = true;
	}
	if ( (int) get_query_var( 'paged' ) > 1 && '' !== $meta['description'] ) {
		/* translators: %d: page number */
		$meta['description'] = tbe_seo_clip( sprintf( __( 'Page %d.', 'tbe-child' ), (int) get_query_var( 'paged' ) ) . ' ' . $meta['description'] );
	}
	$meta = (array) apply_filters( 'tbe_seo_meta', $meta );
	return $meta;
}

/* ---------------------------------------------------------------------------------------------------------
 * Titles: the theme's pages read "<page> | The Bible Exposed", like the rest of the site.
 * ------------------------------------------------------------------------------------------------------ */

add_filter(
	'document_title_parts',
	static function ( array $parts ): array {
		if ( function_exists( 'tbe_request' ) && tbe_request() && ! isset( $parts['site'] ) ) {
			$parts['site'] = get_bloginfo( 'name' );
			unset( $parts['tagline'] );
		}
		return $parts;
	},
	20
);
add_filter(
	'document_title_separator',
	static function ( string $sep ): string {
		return '' === tbe_seo_plugin() ? '|' : $sep;
	}
);

/* ---------------------------------------------------------------------------------------------------------
 * Robots: internal search results, missing pages and date or author lists are noindex, follow.
 * ------------------------------------------------------------------------------------------------------ */

add_filter(
	'wp_robots',
	static function ( array $robots ): array {
		if ( tbe_seo_meta()['noindex'] ) {
			$robots['noindex'] = true;
			$robots['follow']  = true;
			unset( $robots['index'] );
		}
		return $robots;
	},
	5
);

/* ---------------------------------------------------------------------------------------------------------
 * Without an SEO plugin: the theme writes the tags.
 * ------------------------------------------------------------------------------------------------------ */

/** The head tags: description, canonical, Open Graph and Twitter. Images come from inc/branding.php. */
function tbe_seo_head(): void {
	if ( '' !== tbe_seo_plugin() || is_feed() ) {
		return;
	}
	$meta  = tbe_seo_meta();
	$title = '' !== $meta['title'] ? $meta['title'] : wp_get_document_title();
	$out   = '';
	if ( '' !== $meta['description'] ) {
		$out .= '<meta name="description" content="' . esc_attr( $meta['description'] ) . '">' . "\n";
	}
	if ( '' !== $meta['canonical'] && ! $meta['noindex'] ) {
		$out .= '<link rel="canonical" href="' . esc_url( $meta['canonical'] ) . '">' . "\n";
	}
	$og = array(
		'og:type'                => $meta['type'],
		'og:site_name'           => get_bloginfo( 'name' ),
		'og:locale'              => str_replace( '-', '_', get_bloginfo( 'language' ) ),
		'og:title'               => $title,
		'og:description'         => $meta['description'],
		'og:url'                 => $meta['noindex'] ? '' : $meta['canonical'],
		'article:published_time' => $meta['published'],
		'article:modified_time'  => $meta['modified'],
	);
	foreach ( $og as $property => $value ) {
		if ( '' !== $value ) {
			$out .= '<meta property="' . esc_attr( $property ) . '" content="' . esc_attr( $value ) . '">' . "\n";
		}
	}
	$out .= '<meta name="twitter:title" content="' . esc_attr( $title ) . '">' . "\n";
	if ( '' !== $meta['description'] ) {
		$out .= '<meta name="twitter:description" content="' . esc_attr( $meta['description'] ) . '">' . "\n";
	}
	echo $out; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- every value escaped above.
}
add_action( 'wp_head', 'tbe_seo_head', 2 );

add_action(
	'wp',
	static function () {
		// The theme writes its own canonical for every page; WordPress's covers single posts only.
		if ( '' === tbe_seo_plugin() ) {
			remove_action( 'wp_head', 'rel_canonical' );
		}
	}
);

/* ---------------------------------------------------------------------------------------------------------
 * With Rank Math or Yoast SEO: the plugin decides, except on the theme's own pages and where it is empty.
 * ------------------------------------------------------------------------------------------------------ */

/**
 * A plugin's value for one field: the theme's on the theme's pages, the plugin's elsewhere unless it is empty.
 *
 * @param mixed  $value The plugin's value.
 * @param string $field title, description, canonical or url.
 * @return mixed
 */
function tbe_seo_defer( $value, string $field ) {
	$meta = tbe_seo_meta();
	$ours = match ( $field ) {
		'title'       => $meta['title'],
		'description' => $meta['description'],
		'canonical'   => $meta['noindex'] ? '' : $meta['canonical'],
		'url'         => $meta['noindex'] ? '' : $meta['canonical'],
		'type'        => $meta['type'],
		default       => '',
	};
	if ( $meta['route'] && ( '' !== $ours || 'canonical' === $field ) ) {
		return $ours;
	}
	return ( is_string( $value ) && '' !== trim( $value ) ) || ( ! is_string( $value ) && ! empty( $value ) ) ? $value : $ours;
}

foreach (
	array(
		'rank_math/frontend/title'                        => 'title',
		'rank_math/frontend/description'                  => 'description',
		'rank_math/frontend/canonical'                    => 'canonical',
		'rank_math/opengraph/facebook/og_title'           => 'title',
		'rank_math/opengraph/facebook/og_description'     => 'description',
		'rank_math/opengraph/facebook/og_url'             => 'url',
		'rank_math/opengraph/facebook/og_type'            => 'type',
		'rank_math/opengraph/twitter/twitter_title'       => 'title',
		'rank_math/opengraph/twitter/twitter_description' => 'description',
		'wpseo_title'                                     => 'title',
		'wpseo_metadesc'                                  => 'description',
		'wpseo_canonical'                                 => 'canonical',
		'wpseo_opengraph_title'                           => 'title',
		'wpseo_opengraph_desc'                            => 'description',
		'wpseo_opengraph_url'                             => 'url',
		'wpseo_opengraph_type'                            => 'type',
		'wpseo_twitter_title'                             => 'title',
		'wpseo_twitter_description'                       => 'description',
	) as $tbe_hook => $tbe_field
) {
	add_filter(
		$tbe_hook,
		static function ( $value ) use ( $tbe_field ) {
			return tbe_seo_defer( $value, $tbe_field );
		},
		20
	);
}
unset( $tbe_hook, $tbe_field );

add_filter(
	'rank_math/frontend/robots',
	static function ( $robots ) {
		$meta = tbe_seo_meta();
		if ( ! is_array( $robots ) ) {
			return $robots;
		}
		if ( $meta['noindex'] ) {
			$robots['index']  = 'noindex';
			$robots['follow'] = 'follow';
		} elseif ( $meta['route'] ) {
			// Rank Math takes the theme's pages for the home page and may apply its settings for that.
			$robots['index'] = 'index';
		}
		return $robots;
	},
	5
);
add_filter(
	'wpseo_robots',
	static function ( $robots ) {
		$meta = tbe_seo_meta();
		if ( $meta['noindex'] ) {
			return 'noindex, follow';
		}
		return $robots;
	},
	5
);

// On the theme's pages the plugin's structured data would describe the home page; the theme's own graph
// (inc/schema.php) describes them.
add_filter(
	'rank_math/json_ld',
	static function ( $data ) {
		return tbe_seo_meta()['route'] ? array() : $data;
	},
	99
);
add_filter(
	'wpseo_json_ld_output',
	static function ( $data ) {
		return tbe_seo_meta()['route'] ? false : $data;
	},
	99
);
