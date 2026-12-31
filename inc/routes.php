<?php
/**
 * Pretty URLs for the reader: /bible/, /bible/john/, /bible/john/3/, and the manuscripts: /manuscripts/,
 * /manuscripts/mark-16-9-20/, the Septuagint: /septuagint/, /septuagint/psalms/, /septuagint/psalms/22/, and the Gospel
 * parallels: /parallels/, /parallels/254-the-rich-young-man/
 *
 * @package tbe-child
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'init',
	static function () {
		add_rewrite_rule( '^bible/?$', 'index.php?tbe_view=books', 'top' );
		add_rewrite_rule( '^bible/search/?$', 'index.php?tbe_view=search', 'top' );
		add_rewrite_rule( '^lexicon/?$', 'index.php?tbe_view=lexicon', 'top' );
		add_rewrite_rule( '^lexicon/greek/frequency/?$', 'index.php?tbe_view=lexicon-frequency', 'top' );
		add_rewrite_rule( '^lexicon/(greek|hebrew)/([a-z]+)/?$', 'index.php?tbe_view=lexicon-letter&tbe_lang=$matches[1]&tbe_ms=$matches[2]', 'top' );
		add_rewrite_rule( '^lexicon/([gh][0-9]{1,4})/?$', 'index.php?tbe_view=lexicon-entry&tbe_ms=$matches[1]', 'top' );
		add_rewrite_rule( '^manuscripts/?$', 'index.php?tbe_view=manuscripts', 'top' );
		add_rewrite_rule( '^manuscripts/hebrew/?$', 'index.php?tbe_view=manuscripts-hebrew', 'top' );
		add_rewrite_rule( '^manuscripts/witnesses/?$', 'index.php?tbe_view=witnesses', 'top' );
		add_rewrite_rule( '^manuscripts/witnesses/([a-z0-9-]+)/?$', 'index.php?tbe_view=witness&tbe_ms=$matches[1]', 'top' );
		add_rewrite_rule( '^manuscripts/hebrew/([a-z0-9-]+)/?$', 'index.php?tbe_view=comparison&tbe_ms=$matches[1]', 'top' );
		add_rewrite_rule( '^difficulties/?$', 'index.php?tbe_view=difficulties', 'top' );
		add_rewrite_rule( '^difficulties/([a-z0-9-]+)/?$', 'index.php?tbe_view=difficulty&tbe_ms=$matches[1]', 'top' );
		add_rewrite_rule( '^prophecies/?$', 'index.php?tbe_view=prophecies', 'top' );
		add_rewrite_rule( '^lost-books/?$', 'index.php?tbe_view=lost-books', 'top' );
		add_rewrite_rule( '^councils/?$', 'index.php?tbe_view=councils', 'top' );
		add_rewrite_rule( '^councils/([a-z0-9-]+)/?$', 'index.php?tbe_view=council&tbe_ms=$matches[1]', 'top' );
		add_rewrite_rule( '^patristic-library/?$', 'index.php?tbe_view=fathers', 'top' );
		add_rewrite_rule( '^patristic-library/([a-z0-9-]+)/?$', 'index.php?tbe_view=father&tbe_ms=$matches[1]', 'top' );
		add_rewrite_rule( '^who-wrote-the-bible/?$', 'index.php?tbe_view=authors', 'top' );
		add_rewrite_rule( '^who-wrote-the-bible/([a-z0-9-]+)/?$', 'index.php?tbe_view=author&tbe_ms=$matches[1]', 'top' );
		add_rewrite_rule( '^canon-of-scripture/?$', 'index.php?tbe_view=canon', 'top' );
		add_rewrite_rule( '^second-temple-judaism/?$', 'index.php?tbe_view=second-temple', 'top' );
		add_rewrite_rule( '^creeds/?$', 'index.php?tbe_view=creeds', 'top' );
		add_rewrite_rule( '^early-christian-movements/?$', 'index.php?tbe_view=movements', 'top' );
		add_rewrite_rule( '^early-christian-movements/([a-z0-9-]+)/?$', 'index.php?tbe_view=movement&tbe_ms=$matches[1]', 'top' );
		add_rewrite_rule( '^history-of-doctrine/?$', 'index.php?tbe_view=doctrine', 'top' );
		add_rewrite_rule( '^prophecies/([a-z0-9-]+)/?$', 'index.php?tbe_view=prophecy&tbe_ms=$matches[1]', 'top' );
		add_rewrite_rule( '^manuscripts/([a-z0-9-]+)/?$', 'index.php?tbe_view=manuscript&tbe_ms=$matches[1]', 'top' );
		add_rewrite_rule( '^parallels/?$', 'index.php?tbe_view=gospels', 'top' );
		add_rewrite_rule( '^parallels/([a-z0-9-]+)/?$', 'index.php?tbe_view=gospel&tbe_ms=$matches[1]', 'top' );
		// The Words of Jesus and its pages (0.10.64).
		add_rewrite_rule( '^words-of-jesus/?$', 'index.php?tbe_view=words', 'top' );
		add_rewrite_rule( '^words-of-jesus/([a-z-]+)/?$', 'index.php?tbe_view=words-page&tbe_ms=$matches[1]', 'top' );
		// The evidence database, its propositions, and the questions index (0.10.65).
		add_rewrite_rule( '^evidence/?$', 'index.php?tbe_view=evidence', 'top' );
		add_rewrite_rule( '^evidence/([a-z0-9-]+)/?$', 'index.php?tbe_view=evidence-page&tbe_ms=$matches[1]', 'top' );
		add_rewrite_rule( '^questions/?$', 'index.php?tbe_view=questions', 'top' );
		add_rewrite_rule( '^sources/?$', 'index.php?tbe_view=credits', 'top' );
		add_rewrite_rule( '^which-bible/?$', 'index.php?tbe_view=which-bible', 'top' );
		// The subject hubs, and the other spelling of the second one (0.10.62).
		add_rewrite_rule( '^(peccatism|saviourism|worship)/?$', 'index.php?tbe_view=hub&tbe_ms=$matches[1]', 'top' );
		add_rewrite_rule( '^(peccatism|saviourism|worship|biblical-ethics|prophetology|theology-proper)/([a-z0-9-]+)/?$', 'index.php?tbe_view=hub-topic&tbe_book=$matches[1]&tbe_ms=$matches[2]', 'top' );
		// Theological Studies: the landing page and its ten one-page subjects (0.10.63).
		add_rewrite_rule( '^theological-studies/?$', 'index.php?tbe_view=theology', 'top' );
		add_rewrite_rule( '^(theology-proper|christology|pneumatology|biblical-anthropology|biblical-ethics|biblical-law|ecclesiology|bibliology|prophetology|eschatology)/?$', 'index.php?tbe_view=theology-section&tbe_ms=$matches[1]', 'top' );
		add_rewrite_rule( '^saviorism(?:/([a-z0-9-]+))?/?$', 'index.php?tbe_view=saviorism&tbe_ms=$matches[1]', 'top' );
		// The concordance, word frequency and the encyclopedia: its letters, its entries and the names several share (0.10.68).
		add_rewrite_rule( '^concordance/?$', 'index.php?tbe_view=concordance', 'top' );
		add_rewrite_rule( '^word-frequency/?$', 'index.php?tbe_view=word-frequency', 'top' );
		// The knowledge graph and the handbook of the research API (0.10.78).
		add_rewrite_rule( '^graph/?$', 'index.php?tbe_view=graph', 'top' );
		add_rewrite_rule( '^graph/([a-z-]+)/([a-z0-9-]+)/?$', 'index.php?tbe_view=graph-node&tbe_lang=$matches[1]&tbe_ms=$matches[2]', 'top' );
		add_rewrite_rule( '^research-api/?$', 'index.php?tbe_view=api', 'top' );
		// The reading plans and the reader's notebook (0.12.0).
		add_rewrite_rule( '^reading-plans/?$', 'index.php?tbe_view=plans', 'top' );
		add_rewrite_rule( '^reading-plans/([a-z-]+)/?$', 'index.php?tbe_view=plan&tbe_ms=$matches[1]', 'top' );
		add_rewrite_rule( '^notebook/?$', 'index.php?tbe_view=notebook', 'top' );
		add_rewrite_rule( '^notebook/shared/?$', 'index.php?tbe_view=notebook-shared', 'top' );
		// The atlas and its journeys, the genealogies and the chronology (0.10.77).
		add_rewrite_rule( '^atlas/?$', 'index.php?tbe_view=atlas', 'top' );
		add_rewrite_rule( '^atlas/([a-z0-9-]+)/?$', 'index.php?tbe_view=atlas-journey&tbe_ms=$matches[1]', 'top' );
		add_rewrite_rule( '^genealogy/?$', 'index.php?tbe_view=genealogy', 'top' );
		add_rewrite_rule( '^genealogy/([a-z0-9-]+)/?$', 'index.php?tbe_view=genealogy-person&tbe_ms=$matches[1]', 'top' );
		add_rewrite_rule( '^chronology/?$', 'index.php?tbe_view=chronology', 'top' );
		add_rewrite_rule( '^encyclopedia/?$', 'index.php?tbe_view=encyclopedia', 'top' );
		add_rewrite_rule( '^encyclopedia/([a-z0-9-]+)/?$', 'index.php?tbe_view=encyclopedia-entry&tbe_ms=$matches[1]', 'top' );
		add_rewrite_rule( '^sitemap/?$', 'index.php?tbe_view=sitemap', 'top' );
		add_rewrite_rule( '^credits/?$', 'index.php?tbe_view=credits-old', 'top' );
		add_rewrite_rule( '^septuagint/?$', 'index.php?tbe_view=lxx', 'top' );
		add_rewrite_rule( '^septuagint/([a-z0-9-]+)/?$', 'index.php?tbe_view=lxx-book&tbe_book=$matches[1]', 'top' );
		add_rewrite_rule( '^septuagint/([a-z0-9-]+)/([0-9]+)/?$', 'index.php?tbe_view=lxx-chapter&tbe_book=$matches[1]&tbe_chapter=$matches[2]', 'top' );
		add_rewrite_rule( '^bible/index/?$', 'index.php?tbe_view=index', 'top' );
		add_rewrite_rule( '^bible/interlinear/?$', 'index.php?tbe_view=interlinear-index', 'top' );
		add_rewrite_rule( '^bible/([a-z0-9-]+)/?$', 'index.php?tbe_view=book&tbe_book=$matches[1]', 'top' );
		add_rewrite_rule( '^bible/([a-z0-9-]+)/([0-9]+)/interlinear/?$', 'index.php?tbe_view=interlinear&tbe_book=$matches[1]&tbe_chapter=$matches[2]', 'top' );
		// One verse or passage, and the comparison (0.10.67): 16, 16-18 or, across chapters, 40-2.12.
		add_rewrite_rule( '^bible/([a-z0-9-]+)/([0-9]+)/([0-9]+(?:-(?:[0-9]+\.)?[0-9]+)?)/?$', 'index.php?tbe_view=passage&tbe_book=$matches[1]&tbe_chapter=$matches[2]&tbe_ms=$matches[3]', 'top' );
		add_rewrite_rule( '^compare/?$', 'index.php?tbe_view=compare', 'top' );
		add_rewrite_rule( '^bible/([a-z0-9-]+)/([0-9]+)/?$', 'index.php?tbe_view=chapter&tbe_book=$matches[1]&tbe_chapter=$matches[2]', 'top' );
	}
);

add_filter(
	'query_vars',
	static function ( array $vars ): array {
		return array_merge( $vars, array( 'tbe_view', 'tbe_book', 'tbe_chapter', 'tbe_ms', 'tbe_lang', 'q' ) );
	}
);

/** Which reader view is requested, validated against the real book list. */
function tbe_request(): ?array {
	static $request = false;
	if ( false !== $request ) {
		return $request;
	}
	$view = (string) get_query_var( 'tbe_view' );
	if ( '' === $view ) {
		return $request = null;
	}
	if ( 'books' === $view || 'index' === $view || 'interlinear-index' === $view || 'credits' === $view || 'which-bible' === $view || 'manuscripts' === $view || 'manuscripts-hebrew' === $view || 'witnesses' === $view || 'lexicon' === $view || 'lexicon-frequency' === $view || 'sitemap' === $view || 'gospels' === $view || 'words' === $view || 'evidence' === $view || 'difficulties' === $view || 'prophecies' === $view || 'lost-books' === $view || 'councils' === $view || 'creeds' === $view || 'movements' === $view || 'doctrine' === $view || 'fathers' === $view || 'authors' === $view || 'canon' === $view || 'second-temple' === $view || 'questions' === $view || 'compare' === $view || 'concordance' === $view || 'word-frequency' === $view || 'encyclopedia' === $view || 'atlas' === $view || 'genealogy' === $view || 'chronology' === $view || 'graph' === $view || 'plans' === $view || ( 'api' === $view && tbe_api_on() ) || ( in_array( $view, array( 'notebook', 'notebook-shared' ), true ) && tbe_notebook_on() ) ) {
		return $request = array( 'view' => $view );
	}
	if ( in_array( $view, array( 'api', 'notebook', 'notebook-shared' ), true ) ) {
		return $request = array( 'view' => 'missing' ); // The API or the notebook is switched off.
	}
	if ( 'plan' === $view ) {
		$plan           = TBE_Plans::get( sanitize_key( (string) get_query_var( 'tbe_ms' ) ) );
		return $request = $plan ? array(
			'view' => 'plan',
			'plan' => $plan,
		) : array( 'view' => 'missing' );
	}
	if ( 'graph-node' === $view ) {
		$node           = tbe_graph_node( sanitize_key( (string) get_query_var( 'tbe_lang' ) ), sanitize_key( (string) get_query_var( 'tbe_ms' ) ) );
		return $request = $node ? array(
			'view' => 'graph-node',
			'node' => $node,
		) : array( 'view' => 'missing' );
	}
	if ( 'atlas-journey' === $view || 'genealogy-person' === $view ) {
		$id             = sanitize_key( (string) get_query_var( 'tbe_ms' ) );
		$key            = 'atlas-journey' === $view ? 'journey' : 'person';
		$found          = 'journey' === $key ? TBE_Atlas::journey( $id ) : TBE_Genealogy::person( $id );
		return $request = $found ? array(
			'view' => $view,
			$key   => $found,
		) : array( 'view' => 'missing' );
	}
	if ( 'encyclopedia-entry' === $view ) {
		$slug = sanitize_key( (string) get_query_var( 'tbe_ms' ) );
		if ( 1 === strlen( $slug ) && ctype_alpha( $slug ) ) {
			return $request = array(
				'view'   => 'encyclopedia-letter',
				'letter' => $slug,
			);
		}
		$entry = TBE_Encyclopedia::entry( $slug );
		if ( $entry ) {
			return $request = array(
				'view'  => 'encyclopedia-entry',
				'entry' => $entry,
			);
		}
		$rows           = TBE_Encyclopedia::sharing( $slug );
		return $request = $rows ? array(
			'view' => 'encyclopedia-name',
			'name' => tbe_encyclopedia_shared_name( $slug, $rows ),
			'rows' => $rows,
		) : array( 'view' => 'missing' );
	}
	if ( 'lexicon-entry' === $view ) {
		$entry          = TBE_Lexicon::entry( (string) get_query_var( 'tbe_ms' ) );
		return $request = $entry ? array(
			'view'  => 'lexicon-entry',
			'entry' => $entry,
		) : array( 'view' => 'missing' );
	}
	if ( 'lexicon-letter' === $view ) {
		$lang           = 'hebrew' === get_query_var( 'tbe_lang' ) ? 'hebrew' : 'greek';
		$slug           = sanitize_key( (string) get_query_var( 'tbe_ms' ) );
		return $request = isset( TBE_Lexicon::letters( $lang )[ $slug ] ) ? array(
			'view'   => 'lexicon-letter',
			'lang'   => $lang,
			'letter' => $slug,
		) : array( 'view' => 'missing' );
	}
	if ( 'manuscript' === $view ) {
		$passage        = TBE_Manuscripts::passage( sanitize_key( (string) get_query_var( 'tbe_ms' ) ) );
		return $request = $passage ? array(
			'view'    => 'manuscript',
			'passage' => $passage,
		) : array( 'view' => 'missing' );
	}
	if ( 'hub' === $view ) {
		$hub            = TBE_Hubs::hub( sanitize_key( (string) get_query_var( 'tbe_ms' ) ) );
		return $request = $hub ? array(
			'view' => 'hub',
			'hub'  => $hub,
		) : array( 'view' => 'missing' );
	}
	if ( 'theology' === $view ) {
		$landing        = TBE_Theology::landing();
		return $request = $landing ? array(
			'view'    => 'theology',
			'landing' => $landing,
		) : array( 'view' => 'missing' );
	}
	if ( 'theology-section' === $view ) {
		$section        = TBE_Theology::section( sanitize_key( (string) get_query_var( 'tbe_ms' ) ) );
		return $request = $section ? array(
			'view'    => 'theology-section',
			'section' => $section,
		) : array( 'view' => 'missing' );
	}
	if ( 'hub-topic' === $view ) {
		$hub            = TBE_Hubs::parent( sanitize_key( (string) get_query_var( 'tbe_book' ) ) );
		$topic          = $hub ? TBE_Hubs::topic( (string) $hub['id'], sanitize_key( (string) get_query_var( 'tbe_ms' ) ) ) : null;
		return $request = $topic ? array(
			'view'  => 'hub-topic',
			'hub'   => $hub,
			'topic' => $topic,
		) : array( 'view' => 'missing' );
	}
	if ( 'evidence-page' === $view ) {
		$proposition    = TBE_Evidence::get( sanitize_key( (string) get_query_var( 'tbe_ms' ) ) );
		return $request = $proposition ? array(
			'view'        => 'evidence-page',
			'proposition' => $proposition,
		) : array( 'view' => 'missing' );
	}
	if ( 'difficulty' === $view ) {
		$difficulty     = TBE_Difficulties::get( sanitize_key( (string) get_query_var( 'tbe_ms' ) ) );
		return $request = $difficulty ? array(
			'view'       => 'difficulty',
			'difficulty' => $difficulty,
		) : array( 'view' => 'missing' );
	}
	if ( isset( TBE_History::PAGES[ $view ] ) ) {
		$entry          = TBE_History::get( TBE_History::PAGES[ $view ], sanitize_key( (string) get_query_var( 'tbe_ms' ) ) );
		return $request = $entry ? array(
			'view' => $view,
			$view  => $entry,
		) : array( 'view' => 'missing' );
	}
	if ( 'prophecy' === $view ) {
		$prophecy       = TBE_Prophecies::get( sanitize_key( (string) get_query_var( 'tbe_ms' ) ) );
		return $request = $prophecy ? array(
			'view'     => 'prophecy',
			'prophecy' => $prophecy,
		) : array( 'view' => 'missing' );
	}
	if ( 'witness' === $view ) {
		$witness        = TBE_Witnesses::get( sanitize_key( (string) get_query_var( 'tbe_ms' ) ) );
		return $request = $witness ? array(
			'view'    => 'witness',
			'witness' => $witness,
		) : array( 'view' => 'missing' );
	}
	if ( 'comparison' === $view ) {
		$comparison     = TBE_Comparisons::get( sanitize_key( (string) get_query_var( 'tbe_ms' ) ) );
		return $request = $comparison ? array(
			'view'       => 'comparison',
			'comparison' => $comparison,
		) : array( 'view' => 'missing' );
	}
	if ( 'words-page' === $view ) {
		$page           = sanitize_key( (string) get_query_var( 'tbe_ms' ) );
		return $request = TBE_Words::units( $page ) ? array(
			'view' => 'words-page',
			'page' => $page,
		) : array( 'view' => 'missing' );
	}
	if ( 'gospel' === $view ) {
		$narrative = TBE_Gospel_Tools::narrative( sanitize_key( (string) get_query_var( 'tbe_ms' ) ) );
		if ( $narrative ) {
			return $request = array(
				'view'      => 'narrative',
				'narrative' => $narrative,
			);
		}
		$passage        = TBE_Gospels::passage( sanitize_key( (string) get_query_var( 'tbe_ms' ) ) );
		return $request = $passage ? array(
			'view'    => 'gospel',
			'passage' => $passage,
		) : array( 'view' => 'missing' );
	}
	if ( 'lxx' === $view ) {
		return $request = array( 'view' => 'lxx' );
	}
	if ( 'lxx-book' === $view || 'lxx-chapter' === $view ) {
		$lxx = TBE_Septuagint::book( sanitize_key( (string) get_query_var( 'tbe_book' ) ) );
		if ( ! $lxx ) {
			return $request = array( 'view' => 'missing' );
		}
		if ( 'lxx-book' === $view ) {
			return $request = array(
				'view' => 'lxx-book',
				'book' => $lxx,
			);
		}
		$chapter        = (int) get_query_var( 'tbe_chapter' );
		return $request = $chapter >= 1 && $chapter <= (int) $lxx['chapters'] ? array(
			'view'    => 'lxx-chapter',
			'book'    => $lxx,
			'chapter' => $chapter,
		) : array( 'view' => 'missing' );
	}
	if ( 'search' === $view ) {
		return $request = array(
			'view' => 'search',
			'q'    => trim( sanitize_text_field( wp_unslash( (string) get_query_var( 'q' ) ) ) ),
			'page' => isset( $_GET['pg'] ) ? max( 1, absint( $_GET['pg'] ) ) : 1, // phpcs:ignore WordPress.Security.NonceVerification
		) + tbe_search_asked( $_GET ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only choices, each checked there.
	}
	$slug = sanitize_key( (string) get_query_var( 'tbe_book' ) );
	$book = TBE_Bible::book( $slug );
	if ( ! $book ) {
		// A further book, such as 1 Meqabyan, answers at the same addresses (0.10.26). It has no interlinear.
		$further = TBE_Further::book( $slug );
		if ( ! $further || 'interlinear' === $view || 'passage' === $view ) {
			return $request = array( 'view' => 'missing' );
		}
		if ( 'book' === $view ) {
			return $request = array(
				'view' => 'further-book',
				'book' => $further,
			);
		}
		$chapter        = (int) get_query_var( 'tbe_chapter' );
		return $request = $chapter >= 1 && $chapter <= $further['count'] ? array(
			'view'    => 'further-chapter',
			'book'    => $further,
			'chapter' => $chapter,
		) : array( 'view' => 'missing' );
	}
	if ( 'book' === $view ) {
		return $request = array(
			'view' => 'book',
			'book' => $book,
		);
	}
	$chapter = (int) get_query_var( 'tbe_chapter' );
	if ( $chapter < 1 || $chapter > $book['chapters'] ) {
		return $request = array( 'view' => 'missing' );
	}
	if ( 'passage' === $view ) {
		$passage        = TBE_Passage::from_address( $slug, $chapter, (string) get_query_var( 'tbe_ms' ) );
		return $request = $passage ? array(
			'view'    => 'passage',
			'book'    => $book,
			'chapter' => $chapter,
			'passage' => $passage,
		) : array( 'view' => 'missing' );
	}
	return $request = array(
		'view'    => 'interlinear' === $view ? 'interlinear' : 'chapter',
		'book'    => $book,
		'chapter' => $chapter,
	);
}

/** The "go to passage or search" box: a reference jumps to the reader, anything else searches. */
/** The lexicon's look-up box: /lexicon/?n=G3056 goes to /lexicon/g3056/. */
add_action(
	'template_redirect',
	static function () {
		if ( 'lexicon' !== (string) get_query_var( 'tbe_view' ) || empty( $_GET['n'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		$num = TBE_Lexicon::normalise( (string) preg_replace( '/\s+/', '', sanitize_text_field( wp_unslash( $_GET['n'] ) ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( '' !== $num ) {
			wp_safe_redirect( TBE_Lexicon::url( $num ), 302 );
			exit;
		}
	},
	0
);

/**
 * The old /credits/ address answers 301 to /sources/ (0.10.17). With Rank Math's Redirections module active the
 * redirect is kept there, where the owner sees it, counts its hits and can change it (0.10.32): the theme adds it
 * once, and does not add it again if the owner deletes or edits it. Rank Math answers first; the redirect below
 * stays for a site without it.
 */
function tbe_register_rank_math_redirects(): void {
	if ( TBE_VERSION === get_option( 'tbe_rm_redirects' )
		|| ! defined( 'RANK_MATH_VERSION' )
		|| ! class_exists( 'RankMath\Helper' )
		|| ! \RankMath\Helper::is_module_active( 'redirections' )
		|| ! class_exists( 'RankMath\Redirections\Redirection' )
		|| ! class_exists( 'RankMath\Redirections\DB' ) ) {
		return;
	}
	try {
		if ( empty( \RankMath\Redirections\DB::match_redirections_source( 'credits' ) ) && ! get_option( 'tbe_rm_redirects' ) ) {
			\RankMath\Redirections\Redirection::from(
				array(
					'url_to'      => home_url( '/sources/' ),
					'sources'     => array(
						array(
							'pattern'    => 'credits',
							'comparison' => 'exact',
						),
					),
					'header_code' => '301',
				)
			)->save();
		}
		update_option( 'tbe_rm_redirects', TBE_VERSION, false );
	} catch ( \Throwable $e ) {
		error_log( 'TBE: could not add the Rank Math redirect: ' . $e->getMessage() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
	}
}
add_action( 'init', 'tbe_register_rank_math_redirects', 30 );

/** The old /credits/ address answers 301 to /sources/ (0.10.17); Rank Math answers first when it holds the redirect. */
add_action(
	'template_redirect',
	static function () {
		if ( 'credits-old' === (string) get_query_var( 'tbe_view' ) ) {
			wp_safe_redirect( home_url( '/sources/' ), 301 );
			exit;
		}
	},
	0
);

/** /saviorism/ and the pages under it answer 301 to the same address under /saviourism/ (0.10.62). */
add_action(
	'template_redirect',
	static function () {
		if ( 'saviorism' === (string) get_query_var( 'tbe_view' ) ) {
			$topic = sanitize_key( (string) get_query_var( 'tbe_ms' ) );
			wp_safe_redirect( TBE_Hubs::url( 'saviourism', TBE_Hubs::topic( 'saviourism', $topic ) ? $topic : '' ), 301 );
			exit;
		}
	},
	0
);

add_action(
	'template_redirect',
	static function () {
		if ( empty( $_GET['tbe_ref'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		$input  = sanitize_text_field( wp_unslash( $_GET['tbe_ref'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		$verses = isset( $_GET['tbe_verse'] ) && is_string( $_GET['tbe_verse'] ) ? preg_replace( '/[^0-9-]/', '', str_replace( '–', '-', sanitize_text_field( wp_unslash( $_GET['tbe_verse'] ) ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$parsed = TBE_Bible::parse_reference( $input );
		// A verse asked for on a chapter page, or a passage across chapters, opens on its own page (0.10.67).
		$passage = '' !== $verses && $parsed ? TBE_Passage::parse( TBE_Bible::label( $parsed['book'], $parsed['chapter'] ) . ':' . $verses ) : ( $parsed ? null : TBE_Passage::parse( $input ) );
		if ( $passage ) {
			wp_safe_redirect( TBE_Passage::url( $passage ), 302 );
		} elseif ( $parsed ) {
			wp_safe_redirect( TBE_Bible::url( $parsed['book'], $parsed['chapter'], $parsed['vstart'] ?: null ), 302 );
		} else {
			wp_safe_redirect( add_query_arg( 'q', $input, home_url( '/bible/search/' ) ), 302 );
		}
		exit;
	},
	1
);

/** Make WordPress treat reader URLs as a normal 200 page that uses our template. */
add_action(
	'template_redirect',
	static function () {
		$request = tbe_request();
		if ( ! $request ) {
			return;
		}
		global $wp_query;
		if ( 'missing' === $request['view'] ) {
			$wp_query->set_404();
			status_header( 404 );
			return;
		}
		$wp_query->is_404  = false;
		$wp_query->is_page = false;
		$wp_query->is_home = true;
		status_header( 200 );
	},
	5
);

foreach ( array( 'home', 'frontpage', '404' ) as $tbe_type ) {
	add_filter(
		$tbe_type . '_template_hierarchy',
		static function ( array $templates ): array {
			return tbe_request() ? array_merge( array( 'tbe-reader' ), $templates ) : $templates;
		}
	);
}
unset( $tbe_type );

add_filter(
	'document_title_parts',
	static function ( array $parts ): array {
		$request = tbe_request();
		if ( ! $request ) {
			return $parts;
		}
		switch ( $request['view'] ) {
			case 'books':
				$parts['title'] = __( 'The Books of the Bible', 'tbe-child' );
				break;
			case 'search':
				$parts['title'] = '' !== $request['q'] ? sprintf( /* translators: %s: search words */ __( 'Search: %s', 'tbe-child' ), $request['q'] ) : __( 'Search', 'tbe-child' );
				break;
			case 'index':
				$parts['title'] = __( 'Commentary by passage', 'tbe-child' );
				break;
			case 'credits':
				$parts['title'] = __( 'Sources', 'tbe-child' );
				break;
			case 'interlinear-index':
				$parts['title'] = __( 'Interlinear', 'tbe-child' );
				break;
			case 'manuscripts-hebrew':
				$parts['title'] = __( 'Hebrew: written one way, read another', 'tbe-child' );
				break;
			case 'which-bible':
				$parts['title'] = __( 'Which Bible?', 'tbe-child' );
				break;
			case 'sitemap':
				$parts['title'] = __( 'Site map', 'tbe-child' );
				break;
			case 'manuscripts':
				$parts['title'] = __( 'Manuscripts', 'tbe-child' );
				break;
			case 'hub':
				/* translators: 1: hub name, 2: its academic name */
				$parts['title'] = sprintf( __( '%1$s (%2$s)', 'tbe-child' ), (string) $request['hub']['name'], (string) $request['hub']['academic'] );
				break;
			case 'theology':
				$parts['title'] = (string) $request['landing']['name'];
				break;
			case 'theology-section':
				$parts['title'] = (string) $request['section']['name'];
				break;
			case 'hub-topic':
				$parts['title'] = tbe_seo_clip( (string) $request['topic']['title'], 38 );
				break;
			case 'gospels':
				$parts['title'] = __( 'Gospel parallels', 'tbe-child' );
				break;
			case 'evidence':
				$parts['title'] = __( 'Evidence database', 'tbe-child' );
				break;
			case 'evidence-page':
				$parts['title'] = (string) $request['proposition']['title'];
				break;
			case 'difficulties':
				$parts['title'] = __( 'Biblical difficulties', 'tbe-child' );
				break;
			case 'difficulty':
				$parts['title'] = (string) $request['difficulty']['title'];
				break;
			case 'prophecies':
				$parts['title'] = __( 'Messianic prophecies', 'tbe-child' );
				break;
			case 'councils':
				$parts['title'] = __( 'Church councils and what they decided', 'tbe-child' );
				break;
			case 'creeds':
				$parts['title'] = __( 'Historic Christian creeds compared', 'tbe-child' );
				break;
			case 'movements':
				$parts['title'] = __( 'Early Christian movements', 'tbe-child' );
				break;
			case 'doctrine':
				$parts['title'] = __( 'History of Christian doctrine: a timeline', 'tbe-child' );
				break;
			case 'fathers':
				$parts['title'] = __( 'Patristic Library: the early Christian writers', 'tbe-child' );
				break;
			case 'authors':
				$parts['title'] = __( 'Who wrote the Bible? The authorship of every book', 'tbe-child' );
				break;
			case 'canon':
				$parts['title'] = __( 'The canon of scripture: how the list was made', 'tbe-child' );
				break;
			case 'second-temple':
				$parts['title'] = __( 'Second Temple Judaism: the writings', 'tbe-child' );
				break;
			case 'author':
				/* translators: %s: name of a book or group of books */
				$parts['title'] = sprintf( __( 'Who wrote %s?', 'tbe-child' ), (string) $request['author']['title'] );
				break;
			case 'council':
			case 'movement':
			case 'father':
				$parts['title'] = (string) $request[ $request['view'] ]['title'];
				break;
			case 'lost-books':
				$parts['title'] = __( 'Lost books of the Bible', 'tbe-child' );
				break;
			case 'prophecy':
				$parts['title'] = (string) $request['prophecy']['title'];
				break;
			case 'witnesses':
				$parts['title'] = __( 'The manuscripts themselves', 'tbe-child' );
				break;
			case 'witness':
				$parts['title'] = (string) $request['witness']['name'];
				break;
			case 'narrative':
				$parts['title'] = (string) $request['narrative']['title'];
				break;
			case 'comparison':
				/* translators: 1: verse, 2: what the texts differ about */
				$parts['title'] = tbe_seo_clip( sprintf( __( '%1$s: %2$s', 'tbe-child' ), TBE_Comparisons::label( $request['comparison'] ), (string) $request['comparison']['title'] ), 60 );
				break;
			case 'concordance':
				$parts['title'] = __( 'Concordance', 'tbe-child' );
				break;
			case 'word-frequency':
				$parts['title'] = __( 'Word frequency', 'tbe-child' );
				break;
			case 'graph':
				$parts['title'] = __( 'Knowledge Graph: how the Bible is joined up', 'tbe-child' );
				break;
			case 'graph-node':
				/* translators: %s: name, passage or page */
				$parts['title'] = sprintf( __( '%s in the knowledge graph', 'tbe-child' ), (string) $request['node']['title'] );
				break;
			case 'plans':
				$parts['title'] = __( 'Bible Reading Plans by Subject', 'tbe-child' );
				break;
			case 'plan':
				/* translators: %s: name of a plan */
				$parts['title'] = sprintf( __( '%s: a reading plan', 'tbe-child' ), (string) $request['plan']['title'] );
				break;
			case 'notebook':
				$parts['title'] = __( 'My notebook', 'tbe-child' );
				break;
			case 'notebook-shared':
				$parts['title'] = __( 'A shared list', 'tbe-child' );
				break;
			case 'api':
				$parts['title'] = __( 'Research API: Bible names, places and links as JSON', 'tbe-child' );
				break;
			case 'atlas':
				$parts['title'] = __( 'Biblical Atlas: where the places of the Bible were', 'tbe-child' );
				break;
			case 'atlas-journey':
				/* translators: %s: title of a journey */
				$parts['title'] = sprintf( __( '%s: map and stops', 'tbe-child' ), (string) $request['journey']['title'] );
				break;
			case 'genealogy':
				$parts['title'] = __( 'Genealogy Explorer: the families of the Bible', 'tbe-child' );
				break;
			case 'genealogy-person':
				/* translators: 1: name, 2: first verse that names the person */
				$parts['title'] = sprintf( __( 'The family of %1$s (%2$s)', 'tbe-child' ), (string) $request['person']['n'], tbe_encyclopedia_first( (array) TBE_Encyclopedia::row( (string) $request['person']['id'] ) ) );
				break;
			case 'chronology':
				$parts['title'] = __( 'Bible Chronology: ages, reigns and dated events', 'tbe-child' );
				break;
			case 'encyclopedia':
				$parts['title'] = __( 'Biblical Encyclopedia', 'tbe-child' );
				break;
			case 'encyclopedia-letter':
				/* translators: %s: letter */
				$parts['title'] = sprintf( __( 'Biblical Encyclopedia: %s', 'tbe-child' ), strtoupper( (string) $request['letter'] ) );
				break;
			case 'encyclopedia-name':
				/* translators: %s: name that several people or places share */
				$parts['title'] = sprintf( __( '%s: everyone of that name', 'tbe-child' ), (string) $request['name'] );
				break;
			case 'encyclopedia-entry':
				/* translators: 1: name, 2: kind, such as man or place, 3: first verse */
				$parts['title'] = sprintf( __( '%1$s in the Bible (%2$s, %3$s)', 'tbe-child' ), (string) $request['entry']['n'], mb_strtolower( TBE_Encyclopedia::kinds()[ $request['entry']['k'] ] ), tbe_encyclopedia_first( TBE_Encyclopedia::row( $request['entry']['slug'] ) ) );
				break;
			case 'compare':
				$parts['title'] = __( 'Compare passages', 'tbe-child' );
				break;
			case 'passage':
				/* translators: %s: passage, such as John 3:16 */
				$parts['title'] = sprintf( __( '%s: translations and notes', 'tbe-child' ), TBE_Passage::label( $request['passage'] ) );
				break;
			case 'questions':
				$parts['title'] = __( 'Questions index', 'tbe-child' );
				break;
			case 'words':
				$parts['title'] = __( 'The Words of Jesus', 'tbe-child' );
				break;
			case 'words-page':
				/* translators: %s: book */
				$parts['title'] = sprintf( __( 'Words of Jesus: %s', 'tbe-child' ), TBE_Words::name( (string) $request['page'] ) );
				break;
			case 'gospel':
				// The site name follows, so the passage keeps 38 characters (0.10.49).
				$parts['title'] = tbe_seo_clip( (string) $request['passage']['title'], 38 );
				break;
			case 'lexicon':
				$parts['title'] = __( 'Lexicon', 'tbe-child' );
				break;
			case 'lexicon-frequency':
				$parts['title'] = __( 'Greek words by frequency', 'tbe-child' );
				break;
			case 'lexicon-letter':
				$parts['title'] = sprintf( /* translators: 1: letter, 2: Greek or Hebrew */ __( '%1$s: %2$s lexicon', 'tbe-child' ), TBE_Lexicon::letters( $request['lang'] )[ $request['letter'] ], 'hebrew' === $request['lang'] ? __( 'Hebrew', 'tbe-child' ) : __( 'Greek', 'tbe-child' ) );
				break;
			case 'lexicon-entry':
				$parts['title'] = sprintf( /* translators: 1: word, 2: gloss, 3: Strong's number */ __( '%1$s, %2$s (%3$s)', 'tbe-child' ), (string) $request['entry']['s'][0]['w'], (string) $request['entry']['s'][0]['g'], (string) $request['entry']['num'] );
				break;
			case 'manuscript':
				$parts['title'] = sprintf( /* translators: %s: passage such as Mark 16:9–20 */ __( 'Manuscripts: %s', 'tbe-child' ), TBE_Manuscripts::label( $request['passage'] ) );
				break;
			case 'book':
			case 'further-book':
				$parts['title'] = $request['book']['name'];
				break;
			case 'lxx':
				$parts['title'] = __( 'The Septuagint', 'tbe-child' );
				break;
			case 'lxx-book':
				$parts['title'] = TBE_Septuagint::label( (string) $request['book']['slug'] );
				break;
			case 'lxx-chapter':
				$parts['title'] = TBE_Septuagint::label( (string) $request['book']['slug'], (int) $request['chapter'] );
				break;
			case 'further-chapter':
				$parts['title'] = TBE_Further::label( (string) $request['book']['slug'], (int) $request['chapter'] );
				break;
			case 'chapter':
				$parts['title'] = TBE_Bible::label( $request['book']['slug'], $request['chapter'] );
				break;
			case 'interlinear':
				$parts['title'] = sprintf( /* translators: %s: passage such as Genesis 1 */ __( 'Interlinear: %s', 'tbe-child' ), TBE_Bible::label( $request['book']['slug'], $request['chapter'] ) );
				break;
			default:
				$parts['title'] = __( 'Passage not found', 'tbe-child' );
		}
		return $parts;
	}
);

add_filter(
	'body_class',
	static function ( array $classes ): array {
		$request = tbe_request();
		if ( $request ) {
			$classes[] = 'tbe-reader-page';
			$classes[] = 'tbe-view-' . $request['view'];
		}
		return $classes;
	}
);
