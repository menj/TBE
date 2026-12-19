<?php
/**
 * A private login address. With a word set under Appearance, TBE, Login screen (login_slug), the login form
 * answers at that address (for example /enter/), and /wp-login.php, /wp-register.php and, for a visitor who is
 * not logged in, /wp-admin/ answer with the site's 404 page. Nothing redirects to the new address, so it is not
 * given away. Links the site makes to the login form (the lost-password e-mail, log-out, the admin bar) use it.
 *
 * Empty does nothing. It also does nothing on a multisite network, while another plugin already moves the login
 * address, and when TBE_LOGIN_ADDRESS_OFF is true in wp-config.php: the way back in if the word is forgotten.
 * The command line, cron, AJAX, the REST API, admin-post.php and the password form of a protected post pass.
 *
 * A theme loads after plugins_loaded and setup_theme, so the request is read as this file loads, which is still
 * ahead of init and wp_loaded.
 *
 * @package tbe-child
 */

defined( 'ABSPATH' ) || exit;

/** Words that cannot be the address: what WordPress reads from a URL, and its own login names. */
function tbe_login_slug_forbidden(): array {
	$wp = new WP();
	return array_merge( $wp->public_query_vars, $wp->private_query_vars, array( 'wp-login', 'wp-admin', 'wp-register', 'wp-signup', 'wp-activate', 'admin', 'dashboard', 'login', 'login.php', 'feed', 'sitemap', 'search' ) );
}

/** A usable address from typed text, or ''. A word a page or post already uses is refused. */
function tbe_login_slug_clean( string $text ): string {
	$slug = sanitize_title( trim( $text, " \t\n\r\0\x0B/" ) );
	if ( '' === $slug || strlen( $slug ) < 4 || in_array( $slug, tbe_login_slug_forbidden(), true ) ) {
		return '';
	}
	if ( get_page_by_path( $slug, OBJECT, array( 'post', 'page', 'tbe_commentary' ) ) ) {
		return '';
	}
	return $slug;
}

/** Whether another plugin already moves the login address. */
function tbe_login_address_taken(): bool {
	return (bool) apply_filters( 'tbe_login_address_taken', defined( 'WPS_HIDE_LOGIN_BASENAME' ) );
}

/** The active address, or '' when the feature is off or must keep out of the way. */
function tbe_login_slug(): string {
	if ( is_multisite() || tbe_login_address_taken() || ( defined( 'TBE_LOGIN_ADDRESS_OFF' ) && TBE_LOGIN_ADDRESS_OFF ) ) {
		return '';
	}
	return sanitize_title( (string) tbe_setting( 'login_slug' ) );
}

/** The login address as a URL. */
function tbe_login_address_url( ?string $scheme = null ): string {
	$slug      = tbe_login_slug();
	$home      = home_url( '/', $scheme );
	$structure = (string) get_option( 'permalink_structure' );
	if ( '' !== $structure ) {
		return str_ends_with( $structure, '/' ) ? trailingslashit( $home . $slug ) : untrailingslashit( $home . $slug );
	}
	return $home . '?' . $slug;
}

/** Requests that pass untouched. */
function tbe_login_address_exempt(): bool {
	return ( defined( 'WP_CLI' ) && WP_CLI ) || wp_doing_cron() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ! isset( $_SERVER['REQUEST_URI'] );
}

/** The site's 404 page, then stop. */
function tbe_login_address_not_found(): never {
	global $pagenow;
	$pagenow = 'index.php'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- The request is shown as an ordinary page.
	if ( ! defined( 'WP_USE_THEMES' ) ) {
		define( 'WP_USE_THEMES', true );
	}
	$_SERVER['REQUEST_URI'] = '/' . str_repeat( '-/', 10 );
	wp();
	status_header( 404 );
	nocache_headers();
	require_once ABSPATH . WPINC . '/template-loader.php';
	exit;
}

/** Read the request as the theme loads. */
function tbe_login_address_boot(): void {
	global $pagenow;
	$slug = tbe_login_slug();
	if ( '' === $slug || tbe_login_address_exempt() ) {
		return;
	}
	$raw     = rawurldecode( (string) wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Compared, never printed.
	$request = wp_parse_url( $raw );
	$path    = isset( $request['path'] ) ? untrailingslashit( (string) $request['path'] ) : '';

	$old = str_contains( $raw, 'wp-login.php' ) || site_url( 'wp-login', 'relative' ) === $path
		|| str_contains( $raw, 'wp-register.php' ) || site_url( 'wp-register', 'relative' ) === $path;
	if ( $old && ! is_admin() ) {
		$GLOBALS['tbe_login_hidden'] = true;
		$pagenow                     = 'index.php'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Shown as a missing page.
		$_SERVER['REQUEST_URI']      = '/' . str_repeat( '-/', 10 );
		return;
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only the presence of the word is read.
	if ( home_url( $slug, 'relative' ) === $path || ( ! get_option( 'permalink_structure' ) && isset( $_GET[ $slug ] ) && '' === $_GET[ $slug ] ) ) {
		$_SERVER['SCRIPT_NAME'] = $slug;
		$pagenow                = 'wp-login.php'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- The new address serves the login form.
	}
}
tbe_login_address_boot();

add_action(
	'wp_loaded',
	static function (): void {
		global $pagenow;
		if ( '' === tbe_login_slug() || tbe_login_address_exempt() ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification -- The password form of a protected post posts to wp-login.php and must keep working.
		if ( isset( $_REQUEST['action'], $_POST['post_password'] ) && 'postpass' === sanitize_key( wp_unslash( $_REQUEST['action'] ) ) ) {
			return;
		}
		if ( ! empty( $GLOBALS['tbe_login_hidden'] ) ) {
			tbe_login_address_not_found();
		}
		$path = (string) ( wp_parse_url( rawurldecode( (string) wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ) ), PHP_URL_PATH ) ?? '' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Compared only.
		if ( is_admin() && ! is_user_logged_in() && 'admin-post.php' !== $pagenow && '/wp-admin/options.php' !== $path ) {
			tbe_login_address_not_found();
		}
		if ( 'wp-login.php' === $pagenow ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only whether an action is named.
			if ( is_user_logged_in() && ! isset( $_REQUEST['action'] ) ) {
				wp_safe_redirect( admin_url() );
				exit;
			}
			global $error, $interim_login, $action, $user_login;
			require_once ABSPATH . 'wp-login.php';
			exit;
		}
	}
);

/** A link to wp-login.php becomes a link to the new address. */
function tbe_login_address_filter( string $url, ?string $scheme = null ): string {
	if ( '' === tbe_login_slug() || ! str_contains( $url, 'wp-login.php' ) || str_contains( $url, 'wp-login.php?action=postpass' ) ) {
		return $url;
	}
	$scheme = is_ssl() ? 'https' : $scheme;
	$parts  = explode( '?', $url, 2 );
	if ( isset( $parts[1] ) ) {
		parse_str( $parts[1], $args );
		if ( isset( $args['login'] ) ) {
			$args['login'] = rawurlencode( (string) $args['login'] );
		}
		return add_query_arg( $args, tbe_login_address_url( $scheme ) );
	}
	return tbe_login_address_url( $scheme );
}
add_filter( 'site_url', static fn( $url, $path, $scheme ) => tbe_login_address_filter( (string) $url, $scheme ), 10, 3 );
add_filter( 'network_site_url', static fn( $url, $path, $scheme ) => tbe_login_address_filter( (string) $url, $scheme ), 10, 3 );
add_filter( 'wp_redirect', static fn( $location ) => is_string( $location ) ? tbe_login_address_filter( $location ) : $location );

/** The field on the Login screen tab, with the address it gives. */
function tbe_render_login_address_field( array $s ): void {
	tbe_field_text( 'login_slug', __( 'Private login address', 'tbe-child' ), $s['login_slug'], __( 'Optional. One word of at least four letters, for example a word only you know. The login form then answers at that address only, and /wp-login.php and /wp-admin/ show the 404 page to anyone not logged in. Leave empty to keep the usual address.', 'tbe-child' ) );
	if ( '' !== tbe_login_slug() ) {
		echo '<p class="description"><strong>' . esc_html__( 'Your login address:', 'tbe-child' ) . '</strong> <code>' . esc_html( tbe_login_address_url() ) . '</code> ' . esc_html__( 'Bookmark it. If it is lost, add define( \'TBE_LOGIN_ADDRESS_OFF\', true ); to wp-config.php to restore the usual address.', 'tbe-child' ) . '</p>';
	} elseif ( tbe_login_address_taken() ) {
		echo '<p class="description">' . esc_html__( 'An active plugin moves the login address at the moment. Deactivate it to use this field; the word it used is filled in here the first time.', 'tbe-child' ) . '</p>';
	}
}

/** The first time, take over the word an earlier login-address plugin stored, once that plugin is inactive. */
add_action(
	'admin_init',
	static function (): void {
		if ( get_option( 'tbe_login_slug_imported' ) || tbe_login_address_taken() || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$old = (string) get_option( 'whl_page', '' );
		if ( '' !== $old && '' === (string) tbe_setting( 'login_slug' ) && '' !== tbe_login_slug_clean( $old ) ) {
			// The settings are saved one tab at a time, so the Login screen tab is submitted as it stands, with the word added.
			update_option(
				'tbe_settings',
				array(
					'_tab'          => 'login',
					'login_slug'    => $old,
					'login_design'  => tbe_setting( 'login_design' ),
					'login_logo'    => tbe_setting( 'login_logo' ),
					'login_message' => tbe_setting( 'login_message' ),
				)
			);
		}
		update_option( 'tbe_login_slug_imported', 1, false );
	}
);
