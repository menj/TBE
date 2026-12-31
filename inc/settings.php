<?php
/**
 * Theme settings: tabbed admin screen (Appearance → TBE).
 *
 * @package tbe-child
 */

defined( 'ABSPATH' ) || exit;

/** Colour roles editable by the site owner. */
function tbe_color_roles(): array {
	return array(
		'paper'   => __( 'Page background', 'tbe-child' ),
		'surface' => __( 'Panels and cards', 'tbe-child' ),
		'ink'     => __( 'Text', 'tbe-child' ),
		'muted'   => __( 'Secondary text', 'tbe-child' ),
		'accent'  => __( 'Accent (links, buttons)', 'tbe-child' ),
		'rubric'  => __( 'Verse numbers and rubrics', 'tbe-child' ),
		'gold'    => __( 'Ornament', 'tbe-child' ),
		'line'    => __( 'Borders', 'tbe-child' ),
	);
}

/** Built-in colour schemes. */
function tbe_schemes(): array {
	return array(
		'manuscript' => array(
			'label'  => __( 'Manuscript — cream, burgundy and gold', 'tbe-child' ),
			'colors' => array(
				'paper'   => '#f6f1e3',
				'surface' => '#fbf8ee',
				'ink'     => '#1f1a14',
				'muted'   => '#66594a',
				'accent'  => '#6a1b24',
				'rubric'  => '#96331f',
				'gold'    => '#a67c2e',
				'line'    => '#d5c9a8',
			),
		),
		'emerald'    => array(
			'label'  => __( 'Emerald — cream and green', 'tbe-child' ),
			'colors' => array(
				'paper'   => '#f4eedc',
				'surface' => '#fbf7ea',
				'ink'     => '#231d14',
				'muted'   => '#6b604f',
				'accent'  => '#17604e',
				'rubric'  => '#8c2f23',
				'gold'    => '#a67c2e',
				'line'    => '#d9cdb0',
			),
		),
		'vellum'     => array(
			'label'  => __( 'Vellum — parchment and teal', 'tbe-child' ),
			'colors' => array(
				'paper'   => '#efe6cf',
				'surface' => '#f8f1dc',
				'ink'     => '#2a2118',
				'muted'   => '#6e6250',
				'accent'  => '#1d5a63',
				'rubric'  => '#8a3b2a',
				'gold'    => '#9c7a2b',
				'line'    => '#d3c6a6',
			),
		),
	);
}

function tbe_defaults(): array {
	return array(
		// General.
		'tagline'           => __( 'Textual criticism, critical commentary and reflection on the Bible.', 'tbe-child' ),
		'schema'            => 1,
		'pack_sync'         => 1,
		'error_pages'       => 1,
		// Appearance.
		'scheme'            => 'manuscript',
		'colors'            => array(),
		// Reader and commentary.
		'font_scale'        => 100,
		'verse_numbers'     => 1,
		'layout'            => 'verse',
		'boxes_open'        => 1,
		'glossary_tooltips' => 1,
		'ref_cards'         => 1,
		'label_textual'     => __( 'Textual Criticism', 'tbe-child' ),
		'label_critical'    => __( 'Critical Commentary', 'tbe-child' ),
		'label_islamic'     => __( 'Islamic Perspective (Tafsir)', 'tbe-child' ),
		'label_reflection'  => __( 'Reflection (Tadabbur)', 'tbe-child' ),
		// Commentary pages (0.10.8).
		'toc'               => 1,
		'toc_style'         => 'inline',
		'answer_box'        => 1,
		'next_step'         => 1,
		'mid_next'          => 0,
		'related_count'     => 3,
		'ask_url'           => '',
		'ctx_out'           => 1,
		'ctx_out_max'       => 3,
		'ctx_own_max'       => 4,
		'ctx_extra'         => '',
		// Pictures over the titles and on the tiles (0.10.76).
		'featured_pictures' => 1,
		// The research API (0.10.78).
		'public_api'        => 1,
		// The reader's notebook (0.12.0).
		'notebook'          => 1,
		// Reading bar.
		'progress'          => 1,
		'progress_types'    => array( 'post', 'page', 'tbe_commentary', 'bible' ),
		'progress_position' => 'top',
		'progress_height'   => 3,
		'progress_color'    => '',
		'progress_track'    => '',
		// Profile links.
		'social_profiles'   => array(),
		// Post order (0.10.48): post type => taxonomies whose terms can order it.
		'post_order'        => array(),
		'order_new_first'   => 0,
		// Live editing (0.10.61).
		'live_notes'        => 1,
		'article_box'       => 1,
		'live_shortcuts'    => 1,
		// Text setting (inc/text-setting.php).
		'justify'           => 1,
		'justify_hyphens'   => 1,
		'justify_narrow'    => 0,
		'justify_exclude'   => '',
		'text_widows'       => 0,
		'text_dashes'       => 0,
		// Inline notes (inc/inline-notes.php).
		'notes_inline'      => 1,
		'notes_combine'     => 1,
		'notes_tips'        => 1,
		'notes_style'       => 'decimal',
		// Link previews (inc/link-previews.php).
		'link_previews'     => 1,
		// Login screen.
		'login_slug'        => '',
		'login_design'      => 1,
		'login_logo'        => '',
		'login_message'     => '',
		// ESV and licence.
		'esv_live_fallback' => 1,
		'copyright'         => 'Scripture quotations are from the ESV® Bible (The Holy Bible, English Standard Version®), © 2001 by Crossway, a publishing ministry of Good News Publishers. Used by permission. All rights reserved. The ESV text may not be quoted in any publication made available to the public by a Creative Commons license. The ESV may not be translated into any other language.',
	);
}

/** All settings merged with defaults. */
function tbe_settings(): array {
	static $cache = null;
	if ( null === $cache ) {
		$saved = get_option( 'tbe_settings', array() );
		$cache = wp_parse_args( is_array( $saved ) ? $saved : array(), tbe_defaults() );
	}
	return $cache;
}

function tbe_setting( string $key ) {
	$all = tbe_settings();
	return $all[ $key ] ?? null;
}

/** The active colour set: preset, or the owner's custom colours layered over the default. */
function tbe_active_colors(): array {
	$schemes = tbe_schemes();
	$scheme  = (string) tbe_setting( 'scheme' );
	if ( isset( $schemes[ $scheme ] ) ) {
		return $schemes[ $scheme ]['colors'];
	}
	$custom = (array) tbe_setting( 'colors' );
	return array_merge( $schemes['manuscript']['colors'], array_filter( $custom ) );
}

/** CSS custom properties for the active scheme (the only dynamic CSS the theme emits). */
function tbe_scheme_css(): string {
	$css = ':root{';
	foreach ( tbe_active_colors() as $role => $hex ) {
		$css .= '--tbe-' . $role . ':' . $hex . ';';
	}
	$scale = max( 80, min( 140, (int) tbe_setting( 'font_scale' ) ) );
	$css  .= '--tbe-scale:' . ( $scale / 100 ) . ';}';
	return $css;
}

/* -------------------------------------------------------------------------
 * Admin screen
 * ---------------------------------------------------------------------- */

add_action(
	'admin_menu',
	static function () {
		add_theme_page(
			__( 'TBE', 'tbe-child' ),
			__( 'TBE', 'tbe-child' ),
			'manage_options',
			'tbe-settings',
			'tbe_render_settings_page'
		);
	}
);

add_action(
	'admin_init',
	static function () {
		register_setting(
			'tbe_settings_group',
			'tbe_settings',
			array(
				'type'              => 'array',
				'sanitize_callback' => 'tbe_sanitize_settings',
				'default'           => array(),
			)
		);
	}
);

add_action(
	'admin_enqueue_scripts',
	static function ( $hook ) {
		if ( 'appearance_page_tbe-settings' !== $hook ) {
			return;
		}
		tbe_enqueue_theme_style( 'tbe-admin', 'assets/css/admin.css', array() );
		tbe_enqueue_theme_script( 'tbe-admin', 'assets/js/admin.js', array(), array( 'in_footer' => true ) );
		wp_localize_script( 'tbe-admin', 'tbeAdmin', array( 'schemes' => tbe_schemes() ) );
	}
);

function tbe_settings_tabs(): array {
	return array(
		'general'    => __( 'General', 'tbe-child' ),
		'appearance' => __( 'Appearance', 'tbe-child' ),
		'reader'     => __( 'Reader and commentary', 'tbe-child' ),
		'article'    => __( 'Commentary pages', 'tbe-child' ),
		'citations'  => __( 'Citations', 'tbe-child' ),
		'closing'    => __( 'Closing marks', 'tbe-child' ),
		'text'       => __( 'Text', 'tbe-child' ),
		'notes'      => __( 'Notes', 'tbe-child' ),
		'previews'   => __( 'Link previews', 'tbe-child' ),
		'reading'    => __( 'Reading bar', 'tbe-child' ),
		'live'       => __( 'Live editing', 'tbe-child' ),
		'social'     => __( 'Profile links', 'tbe-child' ),
		'order'      => __( 'Post order', 'tbe-child' ),
		'esv'        => __( 'ESV and licence', 'tbe-child' ),
		'login'      => __( 'Login screen', 'tbe-child' ),
		'starter'    => __( 'Starter commentary', 'tbe-child' ),
		'errors'     => __( 'Error pages', 'tbe-child' ),
		'updates'    => __( 'Updates', 'tbe-child' ),
	);
}

/**
 * Only the submitted tab is changed; everything else is preserved.
 *
 * @param mixed $input Raw submitted value.
 */
function tbe_sanitize_settings( $input ): array {
	$input = is_array( $input ) ? wp_unslash( $input ) : array();
	$new   = get_option( 'tbe_settings', array() );
	$new   = is_array( $new ) ? $new : array();
	$tab   = sanitize_key( $input['_tab'] ?? '' );
	$flag  = static function ( string $key ) use ( $input ): int {
		return empty( $input[ $key ] ) ? 0 : 1;
	};

	switch ( $tab ) {
		case 'general':
			$new['tagline']     = sanitize_text_field( $input['tagline'] ?? '' );
			$new['schema']      = $flag( 'schema' );
			$new['pack_sync']   = $flag( 'pack_sync' );
			$new['public_api']  = $flag( 'public_api' );
			$new['notebook']    = $flag( 'notebook' );
			$new['error_pages'] = $flag( 'error_pages' );
			break;

		case 'appearance':
			$scheme        = sanitize_key( $input['scheme'] ?? 'manuscript' );
			$new['scheme'] = ( 'custom' === $scheme || isset( tbe_schemes()[ $scheme ] ) ) ? $scheme : 'manuscript';
			$colors        = array();
			foreach ( array_keys( tbe_color_roles() ) as $role ) {
				$hex = sanitize_hex_color( $input['colors'][ $role ] ?? '' );
				if ( $hex ) {
					$colors[ $role ] = $hex;
				}
			}
			$new['colors'] = $colors;

			$new['featured_pictures'] = $flag( 'featured_pictures' );
			break;

		case 'reader':
			$new['font_scale']        = max( 80, min( 140, (int) ( $input['font_scale'] ?? 100 ) ) );
			$new['verse_numbers']     = $flag( 'verse_numbers' );
			$new['layout']            = 'flow' === ( $input['layout'] ?? '' ) ? 'flow' : 'verse';
			$new['boxes_open']        = $flag( 'boxes_open' );
			$new['glossary_tooltips'] = $flag( 'glossary_tooltips' );
			$new['ref_cards']         = $flag( 'ref_cards' );
			foreach ( array( 'label_textual', 'label_critical', 'label_islamic', 'label_reflection' ) as $key ) {
				$label       = sanitize_text_field( $input[ $key ] ?? '' );
				$new[ $key ] = '' !== $label ? $label : tbe_defaults()[ $key ];
			}
			break;

		case 'article':
			$new['toc']           = $flag( 'toc' );
			$new['toc_style']     = 'sticky' === ( $input['toc_style'] ?? '' ) ? 'sticky' : 'inline';
			$new['answer_box']    = $flag( 'answer_box' );
			$new['next_step']     = $flag( 'next_step' );
			$new['mid_next']      = $flag( 'mid_next' );
			$new['related_count'] = max( 0, min( 6, (int) ( $input['related_count'] ?? 3 ) ) );
			$new['ask_url']       = esc_url_raw( trim( (string) ( $input['ask_url'] ?? '' ) ), array( 'https', 'http' ) );
			$new['ctx_out']       = $flag( 'ctx_out' );
			$new['ctx_out_max']   = max( 0, min( 10, (int) ( $input['ctx_out_max'] ?? 3 ) ) );
			$new['ctx_own_max']   = max( 0, min( 15, (int) ( $input['ctx_own_max'] ?? 4 ) ) );
			$new['ctx_extra']     = tbe_sanitize_ctx_lines( (string) ( $input['ctx_extra'] ?? '' ) );
			break;

		case 'live':
			$new['live_notes']     = $flag( 'live_notes' );
			$new['article_box']    = $flag( 'article_box' );
			$new['live_shortcuts'] = $flag( 'live_shortcuts' );
			break;

		case 'reading':
			$new['progress']          = $flag( 'progress' );
			$new['progress_types']    = array_values( array_intersect( array_keys( tbe_progress_type_choices() ), array_map( 'sanitize_key', (array) ( $input['progress_types'] ?? array() ) ) ) );
			$new['progress_position'] = 'bottom' === ( $input['progress_position'] ?? '' ) ? 'bottom' : 'top';
			$new['progress_height']   = max( 1, min( 12, (int) ( $input['progress_height'] ?? 3 ) ) );
			// An empty colour follows the scheme; the "use the scheme" box clears the picker's value.
			foreach ( array( 'progress_color', 'progress_track' ) as $key ) {
				$new[ $key ] = empty( $input[ $key . '_scheme' ] ) ? (string) sanitize_hex_color( (string) ( $input[ $key ] ?? '' ) ) : '';
			}
			break;

		case 'social':
			$profiles = array();
			foreach ( array_keys( tbe_social_networks() ) as $net ) {
				$url = esc_url_raw( trim( (string) ( $input['social_profiles'][ $net ] ?? '' ) ), array( 'https', 'http' ) );
				if ( '' !== $url ) {
					$profiles[ $net ] = $url;
				}
			}
			$new['social_profiles'] = $profiles;
			break;

		case 'order':
			$new['post_order']      = function_exists( 'tbe_order_sanitize_types' ) ? tbe_order_sanitize_types( $input['post_order'] ?? array() ) : array();
			$new['order_new_first'] = $flag( 'order_new_first' );
			break;

		case 'text':
			$new['justify']         = $flag( 'justify' );
			$new['justify_hyphens'] = $flag( 'justify_hyphens' );
			$new['justify_narrow']  = $flag( 'justify_narrow' );
			$new['justify_exclude'] = tbe_text_clean_selectors( (string) ( $input['justify_exclude'] ?? '' ) );
			$new['text_widows']     = $flag( 'text_widows' );
			$new['text_dashes']     = $flag( 'text_dashes' );
			break;

		case 'notes':
			$new['notes_inline']  = $flag( 'notes_inline' );
			$new['notes_combine'] = $flag( 'notes_combine' );
			$new['notes_tips']    = $flag( 'notes_tips' );
			$new['notes_style']   = array_key_exists( (string) ( $input['notes_style'] ?? '' ), tbe_notes_styles() ) ? (string) $input['notes_style'] : 'decimal';
			break;

		case 'previews':
			$new['link_previews'] = $flag( 'link_previews' );
			break;

		case 'login':
			$new['login_slug']    = tbe_login_slug_clean( (string) ( $input['login_slug'] ?? '' ) );
			$new['login_design']  = $flag( 'login_design' );
			$new['login_logo']    = esc_url_raw( trim( (string) ( $input['login_logo'] ?? '' ) ), array( 'https', 'http' ) );
			$new['login_message'] = sanitize_text_field( $input['login_message'] ?? '' );
			break;

		case 'esv':
			$new['esv_live_fallback'] = $flag( 'esv_live_fallback' );
			$new['copyright']         = wp_kses_post( $input['copyright'] ?? '' );
			break;
	}

	return $new;
}

function tbe_render_settings_page(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$tabs = tbe_settings_tabs();
	$tab  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'general'; // phpcs:ignore WordPress.Security.NonceVerification
	$tab  = isset( $tabs[ $tab ] ) ? $tab : 'general';
	$s    = tbe_settings();
	?>
	<div class="wrap tbe-admin">
		<div class="tbe-admin__head">
			<span class="dashicons dashicons-book-alt tbe-admin__icon" aria-hidden="true"></span>
			<div class="tbe-admin__titles">
				<h1><?php esc_html_e( 'TBE settings', 'tbe-child' ); ?></h1>
				<p class="tbe-admin__desc"><?php esc_html_e( 'How the Bible reader, the commentary pages and the site look and behave.', 'tbe-child' ); ?></p>
			</div>
			<span class="tbe-admin__badge"><?php echo esc_html( sprintf( /* translators: %s: theme version */ __( 'Version %s', 'tbe-child' ), TBE_VERSION ) ); ?></span>
		</div>

		<nav class="tbe-tabs" aria-label="<?php esc_attr_e( 'Settings sections', 'tbe-child' ); ?>">
			<?php foreach ( $tabs as $slug => $label ) : ?>
				<a class="tbe-tab<?php echo $slug === $tab ? ' is-active' : ''; ?>"
					href="
					<?php
					echo esc_url(
						add_query_arg(
							array(
								'page' => 'tbe-settings',
								'tab'  => $slug,
							),
							admin_url( 'themes.php' )
						)
					);
					?>
							"
					<?php echo $slug === $tab ? 'aria-current="page"' : ''; ?>><span class="dashicons <?php echo esc_attr( tbe_settings_tab_icon( $slug ) ); ?>" aria-hidden="true"></span><?php echo esc_html( $label ); ?></a>
			<?php endforeach; ?>
		</nav>

		<?php settings_errors(); ?>

		<?php if ( 'starter' === $tab ) : ?>
			<div class="tbe-panel tbe-card"><?php tbe_render_starter_tab(); ?></div>
		<?php elseif ( in_array( $tab, array( 'closing', 'citations' ), true ) ) : ?>
			<div class="tbe-panel tbe-card"><?php tbe_publishing_tab( $tab ); ?></div>
		<?php elseif ( 'errors' === $tab ) : ?>
			<div class="tbe-panel tbe-card"><?php tbe_render_errors_tab(); ?></div>
		<?php elseif ( 'updates' === $tab ) : ?>
			<div class="tbe-panel tbe-card"><?php tbe_render_updates_tab(); ?></div>
		<?php else : ?>
		<form method="post" action="options.php" class="tbe-panel tbe-card">
			<?php settings_fields( 'tbe_settings_group' ); ?>
			<input type="hidden" name="tbe_settings[_tab]" value="<?php echo esc_attr( $tab ); ?>">

			<?php
			switch ( $tab ) {
				case 'general':
					tbe_field_text( 'tagline', __( 'Tagline', 'tbe-child' ), $s['tagline'], __( 'Shown on the home page hero.', 'tbe-child' ) );
					tbe_field_check( 'schema', __( 'Output schema.org structured data (JSON-LD) for search engines', 'tbe-child' ), $s['schema'] );
					tbe_field_check( 'error_pages', __( 'Install the themed maintenance, database-error and fatal-error pages into wp-content (see the Error pages tab)', 'tbe-child' ), $s['error_pages'] );
					tbe_field_check( 'public_api', __( 'Offer the research API: names, places, families, dates and links as JSON, for anyone to read, without a key (see /research-api/)', 'tbe-child' ), $s['public_api'] );
					tbe_field_check( 'notebook', __( 'Offer readers a notebook: a Save button on pages, notes, collections and places in the reading plans, kept in the reader’s own browser and never sent to the site (see /notebook/)', 'tbe-child' ), $s['notebook'] );
					tbe_field_check( 'pack_sync', __( 'Keep imported starter commentary in step with the theme: an entry you have not edited takes the new text, one the theme no longer includes goes to the Trash, and an entry you edited is never overwritten or trashed (it is listed for you to decide)', 'tbe-child' ), $s['pack_sync'] );
					break;

				case 'appearance':
					tbe_render_appearance_tab( $s );
					echo '<h2>' . esc_html__( 'Pictures', 'tbe-child' ) . '</h2>';
					tbe_field_check( 'featured_pictures', __( 'Show a picture over the title of each section, study and book, and on the tiles of the home page', 'tbe-child' ), $s['featured_pictures'] );
					echo '<p class="description">' . esc_html__( 'A commentary entry with its own featured image shows that image. The same picture is sent when a page is shared.', 'tbe-child' ) . '</p>';
					break;

				case 'reader':
					tbe_field_number( 'font_scale', __( 'Reading size (%)', 'tbe-child' ), $s['font_scale'], 80, 140, __( '100 is the default. Visitors can adjust size themselves.', 'tbe-child' ) );
					tbe_field_check( 'verse_numbers', __( 'Show verse numbers', 'tbe-child' ), $s['verse_numbers'] );
					tbe_field_choice(
						'layout',
						__( 'Default text layout', 'tbe-child' ),
						(string) $s['layout'],
						array(
							'verse' => array( __( 'Verse by verse', 'tbe-child' ), __( 'With notes under each verse', 'tbe-child' ) ),
							'flow'  => array( __( 'Continuous', 'tbe-child' ), __( 'Paragraphs of running text', 'tbe-child' ) ),
						)
					);
					tbe_field_check( 'boxes_open', __( 'Show commentary boxes open by default', 'tbe-child' ), $s['boxes_open'] );
					tbe_field_check( 'glossary_tooltips', __( 'Underline glossary terms in commentary and show a tooltip', 'tbe-child' ), $s['glossary_tooltips'] );
					tbe_field_check( 'ref_cards', __( 'Turn scripture references in commentary into links with a verse preview', 'tbe-child' ), $s['ref_cards'] );
					echo '<h2>' . esc_html__( 'Commentary section names', 'tbe-child' ) . '</h2>';
					tbe_field_text( 'label_textual', __( 'Textual criticism', 'tbe-child' ), $s['label_textual'] );
					tbe_field_text( 'label_critical', __( 'Critical commentary', 'tbe-child' ), $s['label_critical'] );
					tbe_field_text( 'label_islamic', __( 'Islamic perspective', 'tbe-child' ), $s['label_islamic'] );
					tbe_field_text( 'label_reflection', __( 'Reflection', 'tbe-child' ), $s['label_reflection'], __( 'The Christian parallel to tadabbur has no exact name; "Reflection" or "Meditation" both work.', 'tbe-child' ) );
					break;

				case 'article':
					tbe_render_article_tab( $s );
					break;

				case 'text':
					tbe_render_text_tab( $s );
					break;

				case 'notes':
					tbe_render_notes_tab( $s );
					break;

				case 'previews':
					tbe_field_check( 'link_previews', __( 'Show a short preview of the Wikipedia article when a reader hovers over or taps a Wikipedia link', 'tbe-child' ), $s['link_previews'] );
					echo '<p class="description">' . esc_html__( 'Applies to links to any language edition of Wikipedia in posts, pages and commentary. The preview is fetched from Wikipedia when it is opened, and shows Wikipedia\'s text with its credit. To give a word a preview without a link, wrap it in a span with data-wp-title="Article title" (and data-wp-lang="en" for another language).', 'tbe-child' ) . '</p>';
					break;

				case 'reading':
					tbe_render_reading_tab( $s );
					break;

				case 'live':
					echo '<p class="description">' . esc_html__( 'Tools that appear on the site itself for anyone signed in who can write posts. Visitors never see them or load their scripts.', 'tbe-child' ) . '</p>';
					tbe_field_check( 'live_notes', __( 'Notes on Bible chapters: select verses to keep a private note or start a commentary entry, and edit commentary in place', 'tbe-child' ), $s['live_notes'] );
					tbe_field_check( 'article_box', __( 'A "New article" form on the home page', 'tbe-child' ), $s['article_box'] );
					tbe_field_check( 'live_shortcuts', __( 'Keyboard shortcuts for both (press ? on the page for the list)', 'tbe-child' ), $s['live_shortcuts'] );
					break;

				case 'social':
					tbe_render_social_tab( $s );
					break;

				case 'order':
					tbe_render_order_tab( $s );
					break;

				case 'esv':
					tbe_render_esv_tab( $s );
					break;

				case 'login':
					tbe_render_login_address_field( $s );
					tbe_field_check( 'login_design', __( 'Dress the login screen in the site design: the broken-cross mark, the name in Angel and the active colour scheme', 'tbe-child' ), $s['login_design'] );
					echo '<p class="description">' . esc_html__( 'Covers the log-in, lost-password, reset and registration screens and the box shown when a session expires. A plugin that styles the login screen, such as LoginPress, takes over while it is active. The design follows the private login address, when one is set above.', 'tbe-child' ) . '</p>';
					tbe_field_text( 'login_logo', __( 'Logo URL', 'tbe-child' ), $s['login_logo'], __( 'Optional. A square image shown at 72 pixels in place of the mark.', 'tbe-child' ) );
					tbe_field_text( 'login_message', __( 'Line above the form', 'tbe-child' ), $s['login_message'], __( 'Optional plain text on the log-in screen only, for example who may sign in.', 'tbe-child' ) );
					break;
			}
			submit_button();
			?>
		</form>
		<?php endif; ?>
		<div class="tbe-admin__foot">
			<span><?php echo esc_html( sprintf( /* translators: %s: theme version */ __( 'TBE %s', 'tbe-child' ), TBE_VERSION ) ); ?></span>
			<a href="<?php echo esc_url( home_url( '/sources/' ) ); ?>"><?php esc_html_e( 'Sources and credits', 'tbe-child' ); ?></a>
		</div>
	</div>
	<?php
}

/** Dashicon for a settings tab. */
function tbe_settings_tab_icon( string $slug ): string {
	$icons = array(
		'general'    => 'dashicons-admin-generic',
		'appearance' => 'dashicons-art',
		'reader'     => 'dashicons-book',
		'article'    => 'dashicons-media-document',
		'citations'  => 'dashicons-editor-quote',
		'closing'    => 'dashicons-editor-paragraph',
		'text'       => 'dashicons-editor-justify',
		'notes'      => 'dashicons-editor-ol',
		'previews'   => 'dashicons-visibility',
		'reading'    => 'dashicons-chart-bar',
		'social'     => 'dashicons-share',
		'order'      => 'dashicons-sort',
		'esv'        => 'dashicons-text-page',
		'login'      => 'dashicons-admin-users',
		'starter'    => 'dashicons-download',
		'errors'     => 'dashicons-warning',
		'updates'    => 'dashicons-update',
	);
	return $icons[ $slug ] ?? 'dashicons-admin-generic';
}

function tbe_render_appearance_tab( array $s ): void {
	$schemes = tbe_schemes();
	$current = (string) $s['scheme'];
	$active  = tbe_active_colors();
	?>
	<fieldset class="tbe-schemes">
		<legend class="screen-reader-text"><?php esc_html_e( 'Colour scheme', 'tbe-child' ); ?></legend>
		<?php
		foreach ( $schemes + array(
			'custom' => array(
				'label'  => __( 'Custom', 'tbe-child' ),
				'colors' => $active,
			),
		) as $slug => $scheme ) :
			?>
			<label class="tbe-scheme">
				<input type="radio" name="tbe_settings[scheme]" value="<?php echo esc_attr( $slug ); ?>" <?php checked( $current, $slug ); ?>>
				<span class="tbe-scheme__name"><?php echo esc_html( $scheme['label'] ); ?></span>
				<span class="tbe-scheme__swatches" data-scheme="<?php echo esc_attr( $slug ); ?>">
												<?php foreach ( array( 'paper', 'surface', 'ink', 'accent', 'rubric', 'gold' ) as $role ) : ?>
						<i data-role="<?php echo esc_attr( $role ); ?>" style="background:<?php echo esc_attr( $scheme['colors'][ $role ] ); ?>"></i>
					<?php endforeach; ?>
				</span>
			</label>
		<?php endforeach; ?>
	</fieldset>

	<div class="tbe-custom" data-visible-when="custom">
		<h2><?php esc_html_e( 'Custom colours', 'tbe-child' ); ?></h2>
		<p class="description"><?php esc_html_e( 'Used when "Custom" is selected. Every role can be changed independently.', 'tbe-child' ); ?></p>
		<div class="tbe-grid">
			<?php foreach ( tbe_color_roles() as $role => $label ) : ?>
				<label class="tbe-color">
					<span><?php echo esc_html( $label ); ?></span>
					<input type="color" name="tbe_settings[colors][<?php echo esc_attr( $role ); ?>]" data-role="<?php echo esc_attr( $role ); ?>" value="<?php echo esc_attr( $active[ $role ] ); ?>">
				</label>
			<?php endforeach; ?>
		</div>
	</div>
	<?php
}

/**
 * The "phrase | address" lines of the contextual links, one a line: plain text for the phrase, a path or a web
 * address for the target. Lines without both parts are dropped.
 */
function tbe_sanitize_ctx_lines( string $text ): string {
	$out = array();
	foreach ( preg_split( '/\r\n|\r|\n/', $text ) as $line ) {
		$parts = array_map( 'trim', explode( '|', (string) $line, 2 ) );
		if ( count( $parts ) < 2 || '' === $parts[0] || '' === $parts[1] ) {
			continue;
		}
		$phrase = sanitize_text_field( $parts[0] );
		$target = '/' === $parts[1][0] && '/' !== ( $parts[1][1] ?? '' ) ? '/' . ltrim( sanitize_text_field( $parts[1] ), '/' ) : esc_url_raw( $parts[1], array( 'https', 'http' ) );
		// A full address must be on a host the link map names; tbe_ctx_parse_line() reads it the same way.
		if ( '' !== $phrase && '' !== $target && null !== tbe_ctx_parse_line( $phrase . ' | ' . $target, tbe_ctx_hosts( tbe_ctx_map() ) ) ) {
			$out[] = $phrase . ' | ' . $target;
		}
	}
	return implode( "\n", $out );
}

function tbe_render_article_tab( array $s ): void {
	echo '<p class="description">' . esc_html__( 'The pieces around a single commentary entry. The excerpt shows under the title, the dates and reading time under that. The notes and sources block and the related entries need no switch: each shows when the entry has something to put in it.', 'tbe-child' ) . '</p>';
	tbe_field_check( 'toc', __( 'Show the contents when an entry, page, post or glossary term has three or more sections (level-two and level-three headings)', 'tbe-child' ), $s['toc'] );
	tbe_field_choice(
		'toc_style',
		__( 'Contents style', 'tbe-child' ),
		(string) $s['toc_style'],
		array(
			'inline' => array( __( 'In the page', 'tbe-child' ), __( 'Above the text', 'tbe-child' ) ),
			'sticky' => array( __( 'Sticky bar', 'tbe-child' ), __( 'Stays at the top of the window and opens on a tap', 'tbe-child' ) ),
		)
	);
	tbe_field_check( 'answer_box', __( 'Show the "In short" box with the entry\'s key points', 'tbe-child' ), $s['answer_box'] );
	tbe_field_check( 'next_step', __( 'Show the next step at the end: read the passage, and the next entry on the book', 'tbe-child' ), $s['next_step'] );
	tbe_field_check( 'mid_next', __( 'Also show a one-line next step before the third section', 'tbe-child' ), $s['mid_next'] );
	tbe_field_number( 'related_count', __( 'Related entries on the same book', 'tbe-child' ), $s['related_count'], 0, 6, __( 'From 0 to 6. 0 hides them.', 'tbe-child' ) );
	tbe_field_text( 'ask_url', __( 'Ask a question page', 'tbe-child' ), $s['ask_url'], __( 'Optional. The address of a page where readers can send a question. Empty hides the link.', 'tbe-child' ) );
	echo '<h2>' . esc_html__( 'Contextual links', 'tbe-child' ) . '</h2>';
	echo '<p class="description">' . esc_html__( 'The first mention of a known phrase in an entry links to the page that treats it. Each target is linked once, at most once a paragraph, and never inside scripture, headings, tables or links.', 'tbe-child' ) . '</p>';
	tbe_field_check( 'ctx_out', __( 'Link phrases from the shared link map to pages on bestofislam.org, injil.help, apostleofdoom.org, abrahamic-religions.com, compelling-evidence.com, murtadd.org and lailatulqadar.guide', 'tbe-child' ), $s['ctx_out'] );
	tbe_field_number( 'ctx_out_max', __( 'Links to those pages on one entry', 'tbe-child' ), $s['ctx_out_max'], 0, 10, __( 'From 0 to 10.', 'tbe-child' ) );
	tbe_field_number( 'ctx_own_max', __( 'Links to this site on one entry', 'tbe-child' ), $s['ctx_own_max'], 0, 15, __( 'From 0 to 15. They come from the lines below.', 'tbe-child' ) );
	?>
	<div class="tbe-field">
		<label for="tbe-ctx-extra"><?php esc_html_e( 'More phrases', 'tbe-child' ); ?></label>
		<textarea id="tbe-ctx-extra" name="tbe_settings[ctx_extra]" rows="6" class="large-text code" placeholder="Johannine comma | /commentary/johannine-comma/"><?php echo esc_textarea( (string) $s['ctx_extra'] ); ?></textarea>
		<p class="description"><?php esc_html_e( 'One a line: phrase | address. A path such as /glossary/septuagint/ is a page on this site; a full address must be on one of the sites above. These come before the shared map, so a phrase here wins.', 'tbe-child' ); ?></p>
	</div>
	<?php
}

function tbe_render_reading_tab( array $s ): void {
	echo '<p class="description">' . esc_html__( 'A thin bar at the edge of the window fills as the reader scrolls. It never shows on the home page, and screen readers skip it: the scroll bar already says how far down the page you are.', 'tbe-child' ) . '</p>';
	tbe_field_check( 'progress', __( 'Show the reading progress bar', 'tbe-child' ), $s['progress'] );
	?>
	<fieldset class="tbe-field">
		<legend><?php esc_html_e( 'Show it on', 'tbe-child' ); ?></legend>
		<?php foreach ( tbe_progress_type_choices() as $type => $label ) : ?>
			<label class="tbe-check"><input type="checkbox" name="tbe_settings[progress_types][]" value="<?php echo esc_attr( $type ); ?>" <?php checked( in_array( $type, (array) $s['progress_types'], true ) ); ?>> <?php echo esc_html( $label ); ?></label>
		<?php endforeach; ?>
	</fieldset>
	<?php
	tbe_field_choice(
		'progress_position',
		__( 'Position', 'tbe-child' ),
		(string) $s['progress_position'],
		array(
			'top'    => array( __( 'Top', 'tbe-child' ), __( 'Top of the window, under the admin bar', 'tbe-child' ) ),
			'bottom' => array( __( 'Bottom', 'tbe-child' ), __( 'Bottom of the window', 'tbe-child' ) ),
		)
	);
	tbe_field_number( 'progress_height', __( 'Height (pixels)', 'tbe-child' ), $s['progress_height'], 1, 12, __( 'From 1 to 12. The default is 3.', 'tbe-child' ) );
	$active = tbe_active_colors();
	?>
	<h2><?php esc_html_e( 'Colours', 'tbe-child' ); ?></h2>
	<div class="tbe-grid">
		<?php
		foreach ( array(
			'progress_color' => array( __( 'Bar', 'tbe-child' ), $active['accent'] ),
			'progress_track' => array( __( 'Track behind the bar', 'tbe-child' ), $active['line'] ),
		) as $key => $c ) :
			?>
			<div class="tbe-color tbe-color--optional">
				<label for="tbe-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $c[0] ); ?></label>
				<input type="color" id="tbe-<?php echo esc_attr( $key ); ?>" name="tbe_settings[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( '' !== $s[ $key ] ? $s[ $key ] : $c[1] ); ?>">
				<label class="tbe-check"><input type="checkbox" name="tbe_settings[<?php echo esc_attr( $key ); ?>_scheme]" value="1" <?php checked( '' === $s[ $key ] ); ?>> <?php echo esc_html( 'progress_color' === $key ? __( 'Use the scheme accent', 'tbe-child' ) : __( 'No track', 'tbe-child' ) ); ?></label>
			</div>
		<?php endforeach; ?>
	</div>
	<?php
}

function tbe_render_social_tab( array $s ): void {
	echo '<p class="description">' . esc_html__( 'The site’s own profiles, shown as icons in the footer. Paste the full address of each one you want shown and leave the rest empty. The tbe/social block and the [tbe_social] shortcode show the same row anywhere else.', 'tbe-child' ) . '</p>';
	echo '<div class="tbe-grid tbe-profiles">';
	foreach ( tbe_social_networks() as $key => $name ) {
		printf(
			'<div class="tbe-field"><label for="tbe-profile-%1$s"><span class="tbe-profile-icon">%4$s</span>%2$s</label><input type="url" id="tbe-profile-%1$s" name="tbe_settings[social_profiles][%1$s]" value="%3$s" class="regular-text" placeholder="https://"></div>',
			esc_attr( $key ),
			esc_html( $name ),
			esc_attr( (string) ( $s['social_profiles'][ $key ] ?? '' ) ),
			tbe_social_svg( $key ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- a bundled SVG.
		);
	}
	echo '</div>';
}

function tbe_render_esv_tab( array $s ): void {
	$token = TBE_ESV_API::token_source();
	$have  = TBE_Bible::local_chapter_count();
	$total = TBE_Bible::total_chapters();
	?>
	<table class="tbe-status">
		<tr>
			<th><?php esc_html_e( 'API token', 'tbe-child' ); ?></th>
			<td><?php echo $token ? esc_html( sprintf( /* translators: %s: where the token comes from */ __( 'Found (%s)', 'tbe-child' ), $token ) ) : esc_html__( 'Not set. Define TBE_ESV_API_TOKEN in wp-config.php.', 'tbe-child' ); ?></td>
		</tr>
		<tr>
			<th><?php esc_html_e( 'Local ESV text', 'tbe-child' ); ?></th>
			<td><?php echo esc_html( sprintf( /* translators: 1: chapters present, 2: total */ __( '%1$d of %2$d chapters', 'tbe-child' ), $have, $total ) ); ?></td>
		</tr>
	</table>
	<?php
	tbe_field_check( 'esv_live_fallback', __( 'Fetch a chapter live from the ESV API if it is missing locally', 'tbe-child' ), $s['esv_live_fallback'] );
	?>
	<div class="tbe-field">
		<label for="tbe-copyright"><?php esc_html_e( 'Copyright notice shown with Scripture', 'tbe-child' ); ?></label>
		<textarea id="tbe-copyright" name="tbe_settings[copyright]" rows="6" class="large-text"><?php echo esc_textarea( $s['copyright'] ); ?></textarea>
		<p class="description"><?php esc_html_e( 'Use the exact wording required by your Crossway licence.', 'tbe-child' ); ?></p>
	</div>
	<?php
}

/* Field helpers ----------------------------------------------------------- */

/**
 * A choice between styles, shown as a grid of selectable cards. It posts the same name and values as the
 * select it replaces.
 *
 * @param array<string,array{0:string,1:string}> $choices Value => array( label, short description ).
 */
function tbe_field_choice( string $key, string $label, string $value, array $choices ): void {
	echo '<fieldset class="tbe-field tbe-choice"><legend>' . esc_html( $label ) . '</legend><div class="tbe-choice__grid">';
	foreach ( $choices as $val => $text ) {
		printf(
			'<label class="tbe-choice__card"><input type="radio" name="tbe_settings[%1$s]" value="%2$s" %3$s><span class="tbe-choice__name">%4$s</span><span class="tbe-choice__desc">%5$s</span></label>',
			esc_attr( $key ),
			esc_attr( (string) $val ),
			checked( $value, (string) $val, false ),
			esc_html( $text[0] ),
			esc_html( $text[1] )
		);
	}
	echo '</div></fieldset>';
}


function tbe_field_text( string $key, string $label, $value, string $help = '', string $class = '' ): void {
	printf(
		'<div class="tbe-field"><label for="tbe-%1$s">%2$s</label><input type="text" id="tbe-%1$s" name="tbe_settings[%1$s]" value="%3$s" class="regular-text %5$s">%4$s</div>',
		esc_attr( $key ),
		esc_html( $label ),
		esc_attr( (string) $value ),
		$help ? '<p class="description">' . esc_html( $help ) . '</p>' : '',
		esc_attr( $class )
	);
}

function tbe_field_number( string $key, string $label, $value, int $min, int $max, string $help = '' ): void {
	printf(
		'<div class="tbe-field"><label for="tbe-%1$s">%2$s</label><div class="tbe-range"><input type="range" id="tbe-%1$s" name="tbe_settings[%1$s]" value="%3$d" min="%4$d" max="%5$d" step="1" data-tbe-range="tbe-%1$s-value"><output id="tbe-%1$s-value" for="tbe-%1$s" class="tbe-range__value">%3$d</output></div>%6$s</div>',
		esc_attr( $key ),
		esc_html( $label ),
		(int) $value,
		(int) $min,
		(int) $max,
		$help ? '<p class="description">' . esc_html( $help ) . '</p>' : ''
	);
}

function tbe_field_check( string $key, string $label, $value ): void {
	printf(
		'<div class="tbe-field tbe-field--toggle"><label class="tbe-toggle"><input type="checkbox" role="switch" name="tbe_settings[%1$s]" value="1" %3$s><span class="tbe-toggle__track" aria-hidden="true"></span><span class="tbe-toggle__text">%2$s</span></label></div>',
		esc_attr( $key ),
		esc_html( $label ),
		checked( ! empty( $value ), true, false )
	);
}
