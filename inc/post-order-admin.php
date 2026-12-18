<?php
/**
 * Post order, the admin side (0.10.48): a Reorder screen under each post type set up in Appearance, TBE, Post
 * order, the handlers that save and reset an order, and that tab. Loaded by inc/post-order.php on admin screens.
 *
 * @package tbe-child
 */

defined( 'ABSPATH' ) || exit;

/** Who may reorder a post type: Editors and Administrators by default (filter `tbe_post_order_capability`). */
function tbe_order_capability( string $type ): string {
	return (string) apply_filters( 'tbe_post_order_capability', 'manage_categories', $type );
}

/** The admin page slug of a post type's Reorder screen. */
function tbe_order_page_slug( string $type ): string {
	return 'tbe-order-' . $type;
}

/** The address of a post type's Reorder screen, on a term when one is given. */
function tbe_order_screen_url( string $type, int $term_id = 0 ): string {
	$base = 'post' === $type ? admin_url( 'edit.php' ) : add_query_arg( 'post_type', $type, admin_url( 'edit.php' ) );
	$args = array( 'page' => tbe_order_page_slug( $type ) );
	if ( $term_id ) {
		$args['term'] = $term_id;
	}
	return add_query_arg( $args, $base );
}

/** The post types and taxonomies the Post order tab offers: those with an admin screen, Media left out. */
function tbe_order_choices(): array {
	$out = array();
	foreach ( get_post_types( array( 'show_ui' => true ), 'objects' ) as $type ) {
		if ( 'attachment' === $type->name || 'wp_block' === $type->name || str_starts_with( $type->name, 'wp_' ) ) {
			continue;
		}
		$taxes = array();
		foreach ( get_object_taxonomies( $type->name, 'objects' ) as $tax ) {
			if ( $tax->show_ui && 'post_format' !== $tax->name ) {
				$taxes[ $tax->name ] = $tax->labels->name;
			}
		}
		if ( $taxes ) {
			$out[ $type->name ] = array(
				'label' => $type->labels->name,
				'taxes' => $taxes,
			);
		}
	}
	return $out;
}

/**
 * The `post_order` setting from the form: post type => taxonomies, kept to real pairs.
 *
 * @param mixed $input The posted value.
 * @return array<string,string[]>
 */
function tbe_order_sanitize_types( $input ): array {
	$out     = array();
	$choices = tbe_order_choices();
	foreach ( (array) $input as $type => $taxes ) {
		$type = sanitize_key( (string) $type );
		if ( ! isset( $choices[ $type ] ) || ! is_array( $taxes ) ) {
			continue;
		}
		$taxes = array_values( array_intersect( array_keys( $choices[ $type ]['taxes'] ), array_map( 'sanitize_key', $taxes ) ) );
		if ( $taxes ) {
			$out[ $type ] = $taxes;
		}
	}
	return $out;
}

/** The Post order tab of Appearance, TBE. */
function tbe_render_order_tab( array $s ): void {
	echo '<p class="description">' . esc_html__( 'Set the order of the posts in a category, tag or section by hand. Tick the post types and taxonomies to order here; each ticked post type then has a Reorder screen in its menu, where you choose a term, drag its posts into order and switch the order on for the site.', 'tbe-child' ) . '</p>';
	if ( tbe_order_plugin_active() ) {
		echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'The ReOrder Posts within Categories plugin is active, so it does the ordering and the theme stays out of the way. Deactivate the plugin to use the theme\'s: your orders and these choices carry over.', 'tbe-child' ) . '</p></div>';
	}
	$saved = (array) ( $s['post_order'] ?? array() );
	foreach ( tbe_order_choices() as $type => $choice ) {
		?>
		<fieldset class="tbe-field">
			<legend><?php echo esc_html( $choice['label'] ); ?></legend>
			<div>
				<?php foreach ( $choice['taxes'] as $tax => $label ) : ?>
					<label class="tbe-check"><input type="checkbox" name="tbe_settings[post_order][<?php echo esc_attr( $type ); ?>][]" value="<?php echo esc_attr( $tax ); ?>" <?php checked( in_array( $tax, (array) ( $saved[ $type ] ?? array() ), true ) ); ?>> <?php echo esc_html( $label ); ?></label>
				<?php endforeach; ?>
				<?php if ( isset( tbe_order_types()[ $type ] ) && tbe_order_on() ) : ?>
					<p class="description"><a href="<?php echo esc_url( tbe_order_screen_url( $type ) ); ?>"><?php echo esc_html( sprintf( /* translators: %s: post type name */ __( 'Reorder %s', 'tbe-child' ), $choice['label'] ) ); ?></a></p>
				<?php endif; ?>
			</div>
		</fieldset>
		<?php
	}
	tbe_field_check( 'order_new_first', __( 'Put a newly published post first in the order of each of its terms (otherwise it goes last)', 'tbe-child' ), $s['order_new_first'] ?? 0 );
}

/* The Reorder screens ------------------------------------------------------------------------------------- */

add_action(
	'admin_menu',
	static function () {
		if ( ! tbe_order_on() ) {
			return;
		}
		foreach ( array_keys( tbe_order_types() ) as $type ) {
			$parent = 'post' === $type ? 'edit.php' : 'edit.php?post_type=' . $type;
			$hook   = add_submenu_page( $parent, __( 'Reorder', 'tbe-child' ), __( 'Reorder', 'tbe-child' ), tbe_order_capability( $type ), tbe_order_page_slug( $type ), 'tbe_order_render_screen' );
			if ( $hook ) {
				add_action(
					'admin_print_styles-' . $hook,
					static function () {
						tbe_enqueue_theme_style( 'tbe-admin', 'assets/css/admin.css', array() );
						tbe_enqueue_theme_style( 'tbe-post-order', 'assets/css/post-order.css', array( 'tbe-admin' ) );
					}
				);
				add_action(
					'admin_print_scripts-' . $hook,
					static function () {
						tbe_enqueue_theme_script( 'tbe-post-order', 'assets/js/post-order.js', array(), array( 'in_footer' => true ) );
						wp_localize_script(
							'tbe-post-order',
							'tbePostOrder',
							array(
								/* translators: 1: post title, 2: position */
								'moved'   => __( '%1$s moved to position %2$d.', 'tbe-child' ),
								/* translators: 1: number of posts, 2: position */
								'movedN'  => __( '%1$d posts moved, the first to position %2$d.', 'tbe-child' ),
								'none'    => __( 'Select one or more posts first.', 'tbe-child' ),
								/* translators: %1$d: number of selected posts */
								'picked'  => __( '%1$d selected', 'tbe-child' ),
								'confirm' => __( 'Replace the order of this term? Your hand-set order is lost.', 'tbe-child' ),
								'leave'   => __( 'The new order is not saved yet.', 'tbe-child' ),
							)
						);
					}
				);
			}
		}
	}
);

/** The post type of the Reorder screen being shown, from its page slug. */
function tbe_order_current_type(): string {
	$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification -- reading which screen is open.
	$type = str_starts_with( $page, 'tbe-order-' ) ? substr( $page, strlen( 'tbe-order-' ) ) : '';
	return isset( tbe_order_types()[ $type ] ) ? $type : '';
}

/**
 * The taxonomy of a term, when the term exists and its taxonomy is set up for the post type.
 */
function tbe_order_term_taxonomy( string $type, int $term_id ): string {
	$term = $term_id ? get_term( $term_id ) : null;
	if ( ! ( $term instanceof WP_Term ) || ! in_array( $term->taxonomy, tbe_order_types()[ $type ] ?? array(), true ) ) {
		return '';
	}
	return $term->taxonomy;
}

/**
 * How many posts of the type each term of a taxonomy holds, in a ranked status, counting only the term's own.
 *
 * @return array<int,int>
 */
function tbe_order_term_counts( string $type, string $taxonomy ): array {
	global $wpdb;
	$statuses = tbe_order_statuses();
	// WordPress's term counts mix post types and statuses, so the term's own posts of the type are counted here.
	$rows = $wpdb->get_results( $wpdb->prepare( "SELECT tt.term_id, COUNT( DISTINCT p.ID ) AS n FROM {$wpdb->term_relationships} AS tr INNER JOIN {$wpdb->term_taxonomy} AS tt ON tt.term_taxonomy_id = tr.term_taxonomy_id INNER JOIN {$wpdb->posts} AS p ON p.ID = tr.object_id WHERE tt.taxonomy = %s AND p.post_type = %s AND p.post_status IN ( " . implode( ', ', array_fill( 0, count( $statuses ), '%s' ) ) . ' ) GROUP BY tt.term_id', $taxonomy, $type, ...$statuses ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- no API counts one type's posts per term; one %s per spread status.
	$out  = array();
	foreach ( (array) $rows as $row ) {
		$out[ (int) $row->term_id ] = (int) $row->n;
	}
	return $out;
}

/**
 * The options of the term menu for one taxonomy, children under their parents. A term with fewer than two
 * posts cannot be ordered and is shown greyed out.
 */
function tbe_order_term_options( string $type, string $taxonomy, int $selected ): string {
	$terms = get_terms(
		array(
			'taxonomy'   => $taxonomy,
			'hide_empty' => false,
		)
	);
	if ( is_wp_error( $terms ) || ! $terms ) {
		return '';
	}
	$counts   = tbe_order_term_counts( $type, $taxonomy );
	$children = array();
	foreach ( $terms as $term ) {
		$children[ (int) $term->parent ][] = $term;
	}
	$html = '';
	$walk = static function ( int $parent, int $depth ) use ( &$walk, &$html, $children, $counts, $selected ): void {
		foreach ( $children[ $parent ] ?? array() as $term ) {
			$n     = $counts[ (int) $term->term_id ] ?? 0;
			$html .= sprintf(
				'<option value="%1$d"%2$s%3$s>%4$s%5$s (%6$d)</option>',
				(int) $term->term_id,
				selected( $selected, (int) $term->term_id, false ),
				$n < 2 ? ' disabled' : '',
				str_repeat( '&nbsp;&nbsp;&nbsp;', $depth ),
				esc_html( $term->name ),
				$n
			);
			$walk( (int) $term->term_id, $depth + 1 );
		}
	};
	$walk( 0, 0 );
	return $html;
}

/** The Reorder screen. */
function tbe_order_render_screen(): void {
	$type = tbe_order_current_type();
	if ( '' === $type || ! current_user_can( tbe_order_capability( $type ) ) ) {
		wp_die( esc_html__( 'You do not have permission to do that.', 'tbe-child' ), 403 );
	}
	$object   = get_post_type_object( $type );
	$term_id  = isset( $_GET['term'] ) ? absint( $_GET['term'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification -- choosing which term to show.
	$taxonomy = tbe_order_term_taxonomy( $type, $term_id );
	$term_id  = '' !== $taxonomy ? $term_id : 0;
	$notice   = isset( $_GET['tbe_order'] ) ? sanitize_key( wp_unslash( $_GET['tbe_order'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification -- the result of the save, for the notice.
	?>
	<div class="wrap tbe-admin tbe-order">
		<div class="tbe-admin__head">
			<span class="dashicons dashicons-sort tbe-admin__icon" aria-hidden="true"></span>
			<div class="tbe-admin__titles">
				<h1><?php echo esc_html( sprintf( /* translators: %s: post type name */ __( 'Reorder %s', 'tbe-child' ), $object->labels->name ) ); ?></h1>
				<p class="tbe-admin__desc"><?php esc_html_e( 'Choose a term, put its posts in the order you want and save. The order shows on the term\'s page once it is switched on.', 'tbe-child' ); ?></p>
			</div>
		</div>

		<?php if ( 'saved' === $notice ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Order saved.', 'tbe-child' ); ?></p></div>
		<?php elseif ( 'reset' === $notice ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Order reset.', 'tbe-child' ); ?></p></div>
		<?php elseif ( 'failed' === $notice ) : ?>
			<div class="notice notice-error is-dismissible"><p><?php esc_html_e( 'The order could not be saved. Please try again.', 'tbe-child' ); ?></p></div>
		<?php endif; ?>

		<form method="get" action="<?php echo esc_url( admin_url( 'edit.php' ) ); ?>" class="tbe-card tbe-order__pick">
			<?php if ( 'post' !== $type ) : ?>
				<input type="hidden" name="post_type" value="<?php echo esc_attr( $type ); ?>">
			<?php endif; ?>
			<input type="hidden" name="page" value="<?php echo esc_attr( tbe_order_page_slug( $type ) ); ?>">
			<label for="tbe-order-term"><?php esc_html_e( 'Term', 'tbe-child' ); ?></label>
			<select id="tbe-order-term" name="term">
				<option value=""><?php esc_html_e( 'Choose a term', 'tbe-child' ); ?></option>
				<?php foreach ( tbe_order_types()[ $type ] as $tax ) : ?>
					<optgroup label="<?php echo esc_attr( get_taxonomy( $tax )->labels->name ); ?>">
						<?php echo tbe_order_term_options( $type, $tax, $term_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where built. ?>
					</optgroup>
				<?php endforeach; ?>
			</select>
			<?php submit_button( __( 'Show', 'tbe-child' ), 'secondary', '', false ); ?>
			<p class="description"><?php esc_html_e( 'The number is how many posts the term holds. A term with fewer than two cannot be ordered.', 'tbe-child' ); ?></p>
		</form>

		<?php
		if ( $term_id ) {
			tbe_order_render_list( $type, $taxonomy, $term_id );
		}
		?>
	</div>
	<?php
}

/** The cards of one term, with the switches, the tools and the save and reset buttons. */
function tbe_order_render_list( string $type, string $taxonomy, int $term_id ): void {
	$ids    = tbe_order_screen_ids( $type, $taxonomy, $term_id );
	$state  = tbe_order_term_state( $type, $term_id ) ?? array(
		'order'    => 0,
		'override' => 0,
	);
	$term   = get_term( $term_id );
	$nonce  = 'tbe_post_order_' . $type . '_' . $term_id;
	$posts  = $ids ? get_posts(
		array(
			'post_type'        => $type,
			'post_status'      => tbe_order_statuses(),
			'post__in'         => $ids,
			'orderby'          => 'post__in',
			'posts_per_page'   => -1,
			'no_found_rows'    => true,
			'suppress_filters' => true,
		)
	) : array();
	$hidden = array(
		'post_type' => $type,
		'term'      => $term_id,
	);
	?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="tbe-card tbe-order__form" data-tbe-order>
		<input type="hidden" name="action" value="tbe_post_order_save">
		<?php foreach ( $hidden as $name => $value ) : ?>
			<input type="hidden" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( (string) $value ); ?>">
		<?php endforeach; ?>
		<?php wp_nonce_field( $nonce ); ?>

		<h2><?php echo esc_html( sprintf( /* translators: 1: term name, 2: number of posts */ _n( '%1$s: %2$d post', '%1$s: %2$d posts', count( $posts ), 'tbe-child' ), $term->name, count( $posts ) ) ); ?></h2>
		<?php
		tbe_order_switch( 'order_on', __( 'Use this order on the site', 'tbe-child' ), (bool) $state['order'], __( 'Off, the term\'s page keeps its usual order (newest first), so you can prepare the order before you show it.', 'tbe-child' ) );
		tbe_order_switch( 'override', __( 'Also where a list asks for its own order', 'tbe-child' ), (bool) $state['override'], __( 'A Query Loop block or a widget that sorts by date or title then shows this order too.', 'tbe-child' ) );
		?>

		<?php if ( count( $posts ) < 2 ) : ?>
			<p><?php esc_html_e( 'This term has fewer than two posts, so there is nothing to order.', 'tbe-child' ); ?></p>
		<?php else : ?>
			<div class="tbe-order__tools" data-tbe-order-tools hidden>
				<span class="tbe-order__count" data-tbe-order-count aria-live="polite"></span>
				<button type="button" class="button" data-tbe-order-move="top"><?php esc_html_e( 'Move selected to the top', 'tbe-child' ); ?></button>
				<button type="button" class="button" data-tbe-order-move="bottom"><?php esc_html_e( 'Move selected to the bottom', 'tbe-child' ); ?></button>
				<label class="tbe-order__to">
					<?php esc_html_e( 'Move selected to position', 'tbe-child' ); ?>
					<input type="number" min="1" max="<?php echo esc_attr( (string) count( $posts ) ); ?>" class="small-text" data-tbe-order-to>
				</label>
				<button type="button" class="button" data-tbe-order-move="to"><?php esc_html_e( 'Move', 'tbe-child' ); ?></button>
			</div>
			<p class="description"><?php esc_html_e( 'Drag a card, use its arrows, or type a position number. Tick several cards to move them together.', 'tbe-child' ); ?></p>
			<ol class="tbe-order__list" data-tbe-order-list>
				<?php foreach ( $posts as $i => $post ) : ?>
					<?php
					$thumb  = get_the_post_thumbnail_url( $post, 'thumbnail' );
					$status = get_post_status_object( $post->post_status );
					$title  = get_the_title( $post );
					$title  = '' !== $title ? $title : __( '(no title)', 'tbe-child' );
					?>
					<li class="tbe-order__card" draggable="true" data-id="<?php echo esc_attr( (string) $post->ID ); ?>">
						<input type="hidden" name="order[]" value="<?php echo esc_attr( (string) $post->ID ); ?>">
						<label class="tbe-order__select">
							<input type="checkbox" data-tbe-order-pick>
							<span class="screen-reader-text"><?php echo esc_html( sprintf( /* translators: %s: post title */ __( 'Select %s', 'tbe-child' ), $title ) ); ?></span>
						</label>
						<span class="tbe-order__thumb"<?php echo $thumb ? ' style="background-image:url(' . esc_url( $thumb ) . ')"' : ''; ?> aria-hidden="true"></span>
						<span class="tbe-order__body">
							<a class="tbe-order__title" href="<?php echo esc_url( (string) get_edit_post_link( $post ) ); ?>" data-tbe-order-title><?php echo esc_html( $title ); ?></a>
							<?php if ( 'publish' !== $post->post_status && $status ) : ?>
								<span class="tbe-order__status"><?php echo esc_html( $status->label ); ?></span>
							<?php endif; ?>
						</span>
						<span class="tbe-order__controls">
							<label class="tbe-order__pos">
								<span class="screen-reader-text"><?php echo esc_html( sprintf( /* translators: %s: post title */ __( 'Position of %s', 'tbe-child' ), $title ) ); ?></span>
								<input type="number" min="1" name="pos[<?php echo esc_attr( (string) $post->ID ); ?>]" value="<?php echo esc_attr( (string) ( $i + 1 ) ); ?>" class="small-text" data-tbe-order-pos>
							</label>
							<button type="button" class="button-link tbe-order__arrow" data-tbe-order-step="-1" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: post title */ __( 'Move %s up', 'tbe-child' ), $title ) ); ?>"><span class="dashicons dashicons-arrow-up-alt2" aria-hidden="true"></span></button>
							<button type="button" class="button-link tbe-order__arrow" data-tbe-order-step="1" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: post title */ __( 'Move %s down', 'tbe-child' ), $title ) ); ?>"><span class="dashicons dashicons-arrow-down-alt2" aria-hidden="true"></span></button>
						</span>
					</li>
				<?php endforeach; ?>
			</ol>
			<p class="screen-reader-text" aria-live="polite" data-tbe-order-live></p>
		<?php endif; ?>
		<div class="tbe-order__actions">
			<?php submit_button( __( 'Save order', 'tbe-child' ), 'primary', 'submit', false ); ?>
		</div>
	</form>

	<?php if ( count( $posts ) >= 2 ) : ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="tbe-card tbe-order__reset" data-tbe-order-reset>
			<input type="hidden" name="action" value="tbe_post_order_reset">
			<?php foreach ( $hidden as $name => $value ) : ?>
				<input type="hidden" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( (string) $value ); ?>">
			<?php endforeach; ?>
			<?php wp_nonce_field( $nonce ); ?>
			<h2><?php esc_html_e( 'Start again', 'tbe-child' ); ?></h2>
			<p class="description"><?php esc_html_e( 'Replace this term\'s order with one of these. The switches above stay as they are.', 'tbe-child' ); ?></p>
			<button type="submit" class="button" name="by" value="date"><?php esc_html_e( 'Newest first', 'tbe-child' ); ?></button>
			<button type="submit" class="button" name="by" value="title"><?php esc_html_e( 'By title, A to Z', 'tbe-child' ); ?></button>
		</form>
	<?php endif; ?>
	<?php
}

/** A switch on the Reorder screen, in the style of the settings tabs. */
function tbe_order_switch( string $name, string $label, bool $on, string $help ): void {
	printf(
		'<div class="tbe-field tbe-field--toggle"><label class="tbe-toggle"><input type="checkbox" role="switch" name="%1$s" value="1" %3$s><span class="tbe-toggle__track" aria-hidden="true"></span><span class="tbe-toggle__text">%2$s</span></label><p class="description">%4$s</p></div>',
		esc_attr( $name ),
		esc_html( $label ),
		checked( $on, true, false ),
		esc_html( $help )
	);
}

/* Saving and resetting ------------------------------------------------------------------------------------ */

/**
 * The post type, taxonomy and term a save or reset names, once the user may reorder the type and the nonce for
 * that term is good. Anything else ends the request.
 *
 * @return array{0:string,1:string,2:int}
 */
function tbe_order_request(): array {
	$type = isset( $_POST['post_type'] ) ? sanitize_key( wp_unslash( $_POST['post_type'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification -- the nonce names the type and term, checked below.
	$term = isset( $_POST['term'] ) ? absint( $_POST['term'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification -- as above.
	if ( ! tbe_order_on() || ! isset( tbe_order_types()[ $type ] ) || ! current_user_can( tbe_order_capability( $type ) ) ) {
		wp_die( esc_html__( 'You do not have permission to do that.', 'tbe-child' ), 403 );
	}
	check_admin_referer( 'tbe_post_order_' . $type . '_' . $term );
	$taxonomy = tbe_order_term_taxonomy( $type, $term );
	if ( '' === $taxonomy ) {
		wp_die( esc_html__( 'That term cannot be ordered.', 'tbe-child' ), 400 );
	}
	return array( $type, $taxonomy, $term );
}

add_action(
	'admin_post_tbe_post_order_save',
	static function () {
		list( $type, $taxonomy, $term ) = tbe_order_request();
		// phpcs:disable WordPress.Security.NonceVerification -- checked in tbe_order_request().
		$ids       = array_map( 'absint', (array) wp_unslash( $_POST['order'] ?? array() ) );
		$positions = array();
		foreach ( (array) map_deep( wp_unslash( $_POST['pos'] ?? array() ), 'sanitize_text_field' ) as $id => $pos ) {
			$positions[ absint( $id ) ] = is_scalar( $pos ) ? (string) $pos : '';
		}
		$order_on = ! empty( $_POST['order_on'] );
		$override = ! empty( $_POST['override'] );
		// phpcs:enable
		$saved = $ids ? tbe_order_save( $type, $taxonomy, $term, tbe_order_by_positions( $ids, $positions ) ) : true;
		tbe_order_set_term_state( $type, $term, $order_on, $override );
		wp_safe_redirect( add_query_arg( 'tbe_order', $saved ? 'saved' : 'failed', tbe_order_screen_url( $type, $term ) ) );
		exit;
	}
);

add_action(
	'admin_post_tbe_post_order_reset',
	static function () {
		list( $type, $taxonomy, $term ) = tbe_order_request();
		$by                             = isset( $_POST['by'] ) && 'title' === sanitize_key( wp_unslash( $_POST['by'] ) ) ? 'title' : 'date'; // phpcs:ignore WordPress.Security.NonceVerification -- checked in tbe_order_request().
		$state                          = tbe_order_term_state( $type, $term );
		$done                           = tbe_order_write( $type, $term, tbe_order_posts_in_term( $type, $taxonomy, $term, $by ) );
		if ( ! $state ) {
			tbe_order_set_term_state( $type, $term, false, false );
		}
		wp_safe_redirect( add_query_arg( 'tbe_order', $done ? 'reset' : 'failed', tbe_order_screen_url( $type, $term ) ) );
		exit;
	}
);
