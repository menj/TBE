<?php
/**
 * Two panels on Appearance, TBE. Each field has a label, default and validation rule.
 *
 * @package tbe-child
 */

defined( 'ABSPATH' ) || exit;

function tbe_publishing_fields( string $tab ): array {
	$types = array( 'post', 'tbe_commentary' );
	if ( 'closing' === $tab ) {
		return array(
			'enabled'            => array( __( 'Add a closing mark automatically', 'tbe-child' ), false, 'flag' ),
			'post_types'         => array( __( 'Content types', 'tbe-child' ), $types, 'types' ),
			'type'               => array(
				__( 'Mark', 'tbe-child' ),
				'symbol',
				array(
					'symbol' => __( 'Symbol', 'tbe-child' ),
					'image'  => __( 'Image', 'tbe-child' ),
				),
			),
			'symbol'             => array( __( 'Symbol or short text, up to 12 characters', 'tbe-child' ), '∎', 'symbol' ),
			'image_url'          => array( __( 'Image URL', 'tbe-child' ), '', 'url' ),
			'image_size_px'      => array( __( 'Image width and height in pixels', 'tbe-child' ), 16, 'number', 12, 32 ),
			'allow_svg'          => array( __( 'Allow an SVG image from a trusted source', 'tbe-child' ), false, 'flag' ),
			'placement_mode'     => array(
				__( 'Position', 'tbe-child' ),
				'last_paragraph',
				array(
					'last_paragraph'   => __( 'Inside the last paragraph', 'tbe-child' ),
					'before_footnotes' => __( 'Before footnotes', 'tbe-child' ),
					'after_footnotes'  => __( 'After footnotes', 'tbe-child' ),
					'append'           => __( 'After the body', 'tbe-child' ),
					'selector'         => __( 'Before a matching element', 'tbe-child' ),
				),
			),
			'placement_selector' => array( __( 'Element to match (.class or #id)', 'tbe-child' ), '', 'selector' ),
			'margin_top'         => array( __( 'Space above the mark (px, rem, em or %)', 'tbe-child' ), '0', 'length' ),
			'margin_left'        => array( __( 'Space before the mark (px, rem, em or %)', 'tbe-child' ), '0.25em', 'length' ),
			'use_css_variables'  => array( __( 'Use theme variables for spacing', 'tbe-child' ), true, 'flag' ),
			'min_word_count'     => array( __( 'Minimum word count', 'tbe-child' ), 0, 'number', 0, 50000 ),
			'exclude_post_ids'   => array( __( 'Exclude post IDs, separated by commas', 'tbe-child' ), array(), 'ids' ),
			'exclude_categories' => array( __( 'Exclude category IDs, separated by commas', 'tbe-child' ), array(), 'ids' ),
			'exclude_tags'       => array( __( 'Exclude tag IDs, separated by commas', 'tbe-child' ), array(), 'ids' ),
			'hide_on_mobile'     => array( __( 'Hide on narrow screens', 'tbe-child' ), false, 'flag' ),
			'disable_on_amp'     => array( __( 'Hide on AMP pages', 'tbe-child' ), true, 'flag' ),
			'schema_enabled'     => array( __( 'Include the mark in the page schema', 'tbe-child' ), false, 'flag' ),
			'schema_mode'        => array(
				__( 'Schema type', 'tbe-child' ),
				'WebPageElement',
				array(
					'WebPageElement' => 'WebPageElement',
					'CreativeWork'   => 'CreativeWork',
				),
			),
		);
	}
	return array(
		'auto_display'                  => array( __( 'Add a citation box automatically', 'tbe-child' ), false, 'flag' ),
		'post_types'                    => array( __( 'Content types', 'tbe-child' ), $types, 'types' ),
		'excluded_posts'                => array( __( 'Exclude post IDs, separated by commas', 'tbe-child' ), array(), 'ids' ),
		'display_position'              => array(
			__( 'Position', 'tbe-child' ),
			'bottom',
			array(
				'top'    => __( 'Before the text', 'tbe-child' ),
				'bottom' => __( 'After the text', 'tbe-child' ),
			),
		),
		'show_toggle'                   => array( __( 'Let readers expand and collapse the citation', 'tbe-child' ), true, 'flag' ),
		'format_display_mode'           => array(
			__( 'Format picker', 'tbe-child' ),
			'dropdown',
			array(
				'dropdown' => __( 'Dropdown', 'tbe-child' ),
				'tabs'     => __( 'Tabs', 'tbe-child' ),
				'buttons'  => __( 'Buttons', 'tbe-child' ),
			),
		),
		'box_style'                     => array(
			__( 'Box style', 'tbe-child' ),
			'classic',
			array(
				'classic'  => __( 'Classic', 'tbe-child' ),
				'academic' => __( 'Academic', 'tbe-child' ),
				'minimal'  => __( 'Minimal', 'tbe-child' ),
			),
		),
		'sharp_corners'                 => array( __( 'Use square corners', 'tbe-child' ), false, 'flag' ),
		'enabled_formats'               => array( __( 'Citation styles', 'tbe-child' ), array_keys( tbe_citation_labels() ), 'formats' ),
		'enabled_export_formats'        => array( __( 'Downloads', 'tbe-child' ), array_keys( tbe_citation_exports() ), 'exports' ),
		'et_al_threshold'               => array( __( 'Use et al. above this number of authors', 'tbe-child' ), 3, 'number', 1, 999 ),
		'show_google_scholar'           => array( __( 'Include Google Scholar metadata', 'tbe-child' ), true, 'flag' ),
		'show_jsonld'                   => array( __( 'Identify articles as scholarly articles in the theme schema', 'tbe-child' ), true, 'flag' ),
		'show_og_academic'              => array( __( 'Include article author and section in Open Graph', 'tbe-child' ), true, 'flag' ),
		'enable_analytics'              => array( __( 'Count citation views, copies and downloads', 'tbe-child' ), false, 'flag' ),
		'require_consent_for_analytics' => array( __( 'Require analytics consent before counting', 'tbe-child' ), true, 'flag' ),
		'analytics_cooldown_mode'       => array(
			__( 'Limit repeat counts', 'tbe-child' ),
			'session',
			array(
				'session' => __( 'By session', 'tbe-child' ),
				'ip_hash' => __( 'By hashed IP address', 'tbe-child' ),
				'none'    => __( 'Count all actions', 'tbe-child' ),
			),
		),
		'analytics_retention_days'      => array(
			__( 'Days to keep counts', 'tbe-child' ),
			'90',
			array(
				'30'  => '30',
				'90'  => '90',
				'180' => '180',
				'365' => '365',
				'0'   => __( 'Until cleared', 'tbe-child' ),
			),
		),
	);
}

function tbe_publishing_choices( string $type ): array {
	if ( 'formats' === $type ) {
		return tbe_citation_labels();
	}
	if ( 'exports' === $type ) {
		return tbe_citation_exports();
	}
	$choices = array();
	foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $name => $object ) {
		if ( 'attachment' !== $name ) {
			$choices[ $name ] = $object->labels->name;
		}
	}
	return $choices;
}

function tbe_publishing_clean( string $tab, array $input, bool $form = false ): array {
	$result = array();
	foreach ( tbe_publishing_fields( $tab ) as $key => $field ) {
		list( , $default, $type ) = $field;
		$value                    = $input[ $key ] ?? ( $form ? null : $default );
		$text                     = is_scalar( $value ) ? sanitize_text_field( (string) $value ) : '';
		if ( is_array( $type ) ) {
			$result[ $key ] = isset( $type[ $text ] ) ? $text : $default;
			continue;
		}
		switch ( $type ) {
			case 'flag':
				$value = in_array( $value, array( true, 1, '1', 'true', 'yes', 'on' ), true );
				break;
			case 'types':
			case 'formats':
			case 'exports':
				$keys  = array_map( 'sanitize_key', array_filter( (array) $value, 'is_string' ) );
				$value = array_values( array_unique( array_intersect( $keys, array_keys( tbe_publishing_choices( $type ) ) ) ) );
				if ( 'formats' === $type && ! $value ) {
					$value = array( 'apa' );
				}
				break;
			case 'ids':
				$value = wp_parse_id_list( is_array( $value ) ? $value : $text );
				$value = array_values( array_filter( $value ) );
				break;
			case 'number':
				$value = is_numeric( $text ) ? max( $field[3], min( $field[4], (int) $text ) ) : $default;
				break;
			case 'selector':
				$value = preg_match( '/^[.#][a-zA-Z0-9_-]{1,199}$/D', $text ) ? $text : '';
				break;
			case 'length':
				$value = preg_match( '/^(?:0|-?(?:[0-9]{1,3}(?:\.[0-9]+)?|\.[0-9]+)(?:px|rem|em|%))$/D', $text ) ? $text : $default;
				break;
			case 'symbol':
				$value = mb_substr( $text, 0, 12 ) ?: $default;
				break;
			case 'url':
				$value = esc_url_raw( $text, array( 'https', 'http' ) );
				break;
		}
		$result[ $key ] = $value;
	}
	return $result;
}

function tbe_publishing_options( string $tab ): array {
	$saved = get_option( 'tbe_' . $tab, false );
	return tbe_publishing_clean( $tab, is_array( $saved ) ? $saved : tbe_previous_publishing_options( $tab ) );
}

add_action(
	'admin_init',
	static function () {
		foreach ( array( 'closing', 'citations' ) as $tab ) {
			register_setting(
				'tbe_' . $tab,
				'tbe_' . $tab,
				array(
					'type'              => 'array',
					'sanitize_callback' => static fn( $value ) => tbe_publishing_clean( $tab, (array) $value, true ),
				)
			);
		}
	}
);

function tbe_publishing_tab( string $tab ): void {
	if ( tbe_publishing_external( $tab ) ) {
		echo '<p>' . esc_html__( 'An active plugin currently provides this feature. Deactivate it to use the theme controls. Keep it installed until you have checked the transfer.', 'tbe-child' ) . '</p>';
		return;
	}
	$options = tbe_publishing_options( $tab );
	$group   = 'tbe_' . $tab;
	if ( 'closing' === $tab ) {
		wp_enqueue_media();
	}
	tbe_enqueue_theme_script( 'tbe-publishing-settings', 'assets/js/publishing-settings.js', array(), array( 'in_footer' => true ) );
	echo '<form method="post" action="options.php" class="tbe-publishing-settings">';
	settings_fields( $group );
	echo '<h2>' . ( 'closing' === $tab ? esc_html__( 'Closing marks', 'tbe-child' ) : esc_html__( 'Citations', 'tbe-child' ) ) . '</h2>';
	echo '<p>' . ( 'closing' === $tab ? esc_html__( 'To place a mark yourself, insert the Closing mark block or [tbe_mark].', 'tbe-child' ) : esc_html__( 'Insert the Citation block or [cite] for manual placement. Use [cite mode="inline"] with [cite_bibliography] for linked references.', 'tbe-child' ) ) . '</p>';
	$sample = 'closing' === $tab ? __( 'The final sentence of the article.', 'tbe-child' ) : tbe_ld_author_node()['name'] . ' (' . wp_date( 'Y' ) . '). ' . get_bloginfo( 'name' ) . '. ' . home_url( '/' );
	echo '<div class="tbe-publishing-preview" data-title="' . esc_attr__( 'Cite this article', 'tbe-child' ) . '" data-sample="' . esc_attr( $sample ) . '" aria-live="polite"></div>';
	foreach ( tbe_publishing_fields( $tab ) as $key => $field ) {
		list( $label, , $type ) = $field;
		$value                  = $options[ $key ];
		$name                   = $group . '[' . $key . ']';
		$id                     = 'tbe-pub-' . $key;
		if ( 'flag' === $type ) {
			echo '<div class="tbe-field tbe-field--toggle"><label class="tbe-toggle"><input type="checkbox" role="switch" name="' . esc_attr( $name ) . '" value="1" ' . checked( $value, true, false ) . '><span class="tbe-toggle__track" aria-hidden="true"></span><span class="tbe-toggle__text">' . esc_html( $label ) . '</span></label></div>';
			continue;
		}
		if ( in_array( $type, array( 'types', 'formats', 'exports' ), true ) ) {
			echo '<fieldset class="tbe-field"><legend>' . esc_html( $label ) . '</legend><div class="tbe-publishing-choices">';
			foreach ( tbe_publishing_choices( $type ) as $slug => $title ) {
				echo '<label><input type="checkbox" name="' . esc_attr( $name ) . '[]" value="' . esc_attr( $slug ) . '" ' . checked( in_array( $slug, $value, true ), true, false ) . '> ' . esc_html( $title ) . '</label>';
			}
			echo '</div></fieldset>';
			continue;
		}
		echo '<div class="tbe-field"><label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label>';
		if ( is_array( $type ) ) {
			echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '">';
			foreach ( $type as $slug => $title ) {
				echo '<option value="' . esc_attr( $slug ) . '" ' . selected( $value, $slug, false ) . '>' . esc_html( $title ) . '</option>';
			}
			echo '</select>';
		} else {
			$kind = in_array( $type, array( 'url', 'number' ), true ) ? $type : 'text';
			echo '<input class="regular-text" type="' . esc_attr( $kind ) . '" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( is_array( $value ) ? implode( ', ', $value ) : $value ) . '"';
			if ( 'number' === $kind ) {
				printf( ' min="%d" max="%d"', (int) $field[3], (int) $field[4] );
			}
			echo '>';
			if ( 'url' === $kind ) {
				echo ' <button class="button" type="button" data-tbe-media>' . esc_html__( 'Choose image', 'tbe-child' ) . '</button>';
			}
		}
		echo '</div>';
	}
	submit_button();
	echo '</form>';
	if ( 'citations' === $tab ) {
		tbe_citation_stats_panel();
	}
}
