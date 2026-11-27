<?php
/**
 * Plugin Name:       Penny Farthing Companion
 * Plugin URI:        https://wpkaizen.life/themes/penny-farthing/#companion
 * Description:       Switch, preview and undo the four Penny Farthing moods (Golden Hour, For Her, For Him, Pride) with one click: from the Dashboard, the theme welcome page or the toolbar. Plus a Victorian admin color scheme. No scripts on the front end, no tracking.
 * Version:           1.0.0
 * Requires at least: 6.6
 * Requires PHP:      7.4
 * Author:            Sean Durnin
 * Author URI:        https://wpkaizen.life/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       penny-farthing-companion
 * Domain Path:       /languages
 *
 * @package Penny_Farthing_Companion
 */

defined( 'ABSPATH' ) || exit;

define( 'PENNFACO_VERSION', '1.0.0' );

/**
 * How long "Undo" stays available after a mood change.
 */
define( 'PENNFACO_UNDO_TTL', HOUR_IN_SECONDS );

/* -------------------------------------------------------------------------
 * Moods
 * ---------------------------------------------------------------------- */

/**
 * The four moods, keyed by the value of settings.custom.variant.
 *
 * @return array[]
 */
function pennfaco_moods() {
	return array(
		'master'  => array(
			'label' => __( 'Golden Hour', 'penny-farthing-companion' ),
			'note'  => __( 'Warm brass and parchment. The original mood.', 'penny-farthing-companion' ),
		),
		'for-her' => array(
			'label' => __( 'For Her', 'penny-farthing-companion' ),
			'note'  => __( 'Rose, blush and soft gold.', 'penny-farthing-companion' ),
		),
		'for-him' => array(
			'label' => __( 'For Him', 'penny-farthing-companion' ),
			'note'  => __( 'Ink blue, leather and old brass.', 'penny-farthing-companion' ),
		),
		'pride'   => array(
			'label' => __( 'Pride', 'penny-farthing-companion' ),
			'note'  => __( 'Velvet violet and peacock teal.', 'penny-farthing-companion' ),
		),
	);
}

/**
 * The mood slugs, without translations (safe to use before "init").
 *
 * @return string[]
 */
function pennfaco_mood_slugs() {
	return array( 'master', 'for-her', 'for-him', 'pride' );
}

/**
 * Label of a mood.
 *
 * @param string $slug Mood slug.
 * @return string
 */
function pennfaco_mood_label( $slug ) {
	$moods = pennfaco_moods();

	return isset( $moods[ $slug ] ) ? $moods[ $slug ]['label'] : $slug;
}

/**
 * Is Penny Farthing (or a child of it) the active theme?
 *
 * @return bool
 */
function pennfaco_theme_is_active() {
	return 'penny-farthing' === get_template();
}

/**
 * May the current user change moods?
 *
 * @return bool
 */
function pennfaco_user_can() {
	return pennfaco_theme_is_active() && current_user_can( 'edit_theme_options' );
}

/**
 * Slug of the active mood (the saved one, or the one being previewed).
 *
 * @return string
 */
function pennfaco_current_mood() {
	$variant = wp_get_global_settings( array( 'custom', 'variant' ) );

	return array_key_exists( (string) $variant, pennfaco_moods() ) ? $variant : 'master';
}

/**
 * Slug of the saved mood, ignoring any preview.
 *
 * @return string
 */
function pennfaco_saved_mood() {
	$post_id = WP_Theme_JSON_Resolver::get_user_global_styles_post_id();
	$config  = $post_id ? json_decode( (string) get_post_field( 'post_content', $post_id ), true ) : array();
	$variant = isset( $config['settings']['custom']['variant'] ) ? $config['settings']['custom']['variant'] : 'master';

	return array_key_exists( (string) $variant, pennfaco_moods() ) ? $variant : 'master';
}

/**
 * Theme data (settings + styles) for a mood.
 *
 * Golden Hour is the theme.json itself, so it returns empty arrays.
 * The other moods are read from the theme's styles/*.json files.
 *
 * @param string $slug Mood slug.
 * @return array|null Array with 'settings' and 'styles', or null if not found.
 */
function pennfaco_mood_data( $slug ) {
	if ( 'master' === $slug ) {
		return array(
			'settings' => array(),
			'styles'   => array(),
		);
	}

	foreach ( WP_Theme_JSON_Resolver::get_style_variations() as $variation ) {
		if ( isset( $variation['settings']['custom']['variant'] ) && $slug === $variation['settings']['custom']['variant'] ) {
			return array(
				'settings' => isset( $variation['settings'] ) ? $variation['settings'] : array(),
				'styles'   => isset( $variation['styles'] ) ? $variation['styles'] : array(),
			);
		}
	}

	// Fallback: read the variation file directly.
	$file = get_theme_file_path( "styles/{$slug}.json" );
	if ( is_readable( $file ) ) {
		$json = json_decode( (string) file_get_contents( $file ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local theme file.
		if ( isset( $json['settings']['custom']['variant'] ) && $slug === $json['settings']['custom']['variant'] ) {
			return array(
				'settings' => isset( $json['settings'] ) ? $json['settings'] : array(),
				'styles'   => isset( $json['styles'] ) ? $json['styles'] : array(),
			);
		}
	}

	return null;
}

/**
 * User global styles config (as saved by the Site Editor) for a mood.
 *
 * @param string $slug Mood slug.
 * @return array|null
 */
function pennfaco_mood_config( $slug ) {
	$data = pennfaco_mood_data( $slug );

	if ( null === $data ) {
		return null;
	}

	$config = array(
		'version'                     => WP_Theme_JSON::LATEST_SCHEMA,
		'isGlobalStylesUserThemeJSON' => true,
	);

	if ( $data['settings'] ) {
		$config['settings'] = $data['settings'];
	}
	if ( $data['styles'] ) {
		$config['styles'] = $data['styles'];
	}

	return $config;
}

/**
 * Colors of a mood palette, for the swatches in the widget.
 *
 * @param string $slug Mood slug.
 * @return string[] Hex colors.
 */
function pennfaco_mood_swatches( $slug ) {
	if ( 'master' === $slug ) {
		$palette = WP_Theme_JSON_Resolver::get_theme_data()->get_settings();
		$palette = isset( $palette['color']['palette']['theme'] ) ? $palette['color']['palette']['theme'] : array();
	} else {
		$data    = pennfaco_mood_data( $slug );
		$palette = isset( $data['settings']['color']['palette'] ) ? $data['settings']['color']['palette'] : array();

		// WordPress may hand the variation palette over grouped by origin.
		if ( isset( $palette['theme'] ) && is_array( $palette['theme'] ) ) {
			$palette = $palette['theme'];
		}
	}

	$colors = pennfaco_palette_colors( $palette );

	// Fallback: read the palette straight from the theme's styles/<slug>.json file.
	if ( ! $colors && 'master' !== $slug ) {
		$file = get_theme_file_path( "styles/{$slug}.json" );
		if ( is_readable( $file ) ) {
			$json   = json_decode( (string) file_get_contents( $file ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local theme file.
			$colors = pennfaco_palette_colors( isset( $json['settings']['color']['palette'] ) ? $json['settings']['color']['palette'] : array() );
		}
	}

	return $colors;
}

/**
 * Hex colors from a theme.json palette.
 *
 * @param mixed $palette Palette entries.
 * @return string[]
 */
function pennfaco_palette_colors( $palette ) {
	$colors = array();
	foreach ( (array) $palette as $entry ) {
		if ( is_array( $entry ) && isset( $entry['color'] ) && sanitize_hex_color( $entry['color'] ) ) {
			$colors[] = $entry['color'];
		}
	}

	return $colors;
}

/* -------------------------------------------------------------------------
 * Apply and undo
 * ---------------------------------------------------------------------- */

/**
 * Write a raw config into the user global styles post.
 *
 * @param string $content JSON content.
 * @return bool
 */
function pennfaco_write_user_styles( $content ) {
	$post_id = WP_Theme_JSON_Resolver::get_user_global_styles_post_id();

	if ( ! $post_id ) {
		return false;
	}

	$result = wp_update_post(
		array(
			'ID'           => $post_id,
			'post_content' => wp_slash( $content ),
		),
		true
	);

	if ( function_exists( 'wp_clean_theme_json_cache' ) ) {
		wp_clean_theme_json_cache();
	}

	return ! is_wp_error( $result );
}

/**
 * Apply a mood: the same thing the Site Editor does when a style is picked.
 * A copy of the previous styles is kept for one hour, so the change can be undone.
 *
 * @param string $slug Mood slug.
 * @return bool
 */
function pennfaco_apply_mood( $slug ) {
	$config  = pennfaco_mood_config( $slug );
	$post_id = WP_Theme_JSON_Resolver::get_user_global_styles_post_id();

	if ( null === $config || ! $post_id ) {
		return false;
	}

	set_transient(
		'pennfaco_undo',
		array(
			'content' => (string) get_post_field( 'post_content', $post_id ),
			'from'    => pennfaco_saved_mood(),
			'to'      => $slug,
		),
		PENNFACO_UNDO_TTL
	);

	return pennfaco_write_user_styles( wp_json_encode( $config ) );
}

/**
 * Undo the last mood change.
 *
 * @return string|false Slug of the mood restored, or false.
 */
function pennfaco_undo_mood() {
	$undo = get_transient( 'pennfaco_undo' );

	if ( ! is_array( $undo ) || ! isset( $undo['content'] ) ) {
		return false;
	}

	delete_transient( 'pennfaco_undo' );

	return pennfaco_write_user_styles( $undo['content'] ) ? $undo['from'] : false;
}

/**
 * Where to go after a click: back to the page it came from, if it is on this site.
 *
 * @return string
 */
function pennfaco_return_url() {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Nonce checked by the caller.
	$back   = isset( $_REQUEST['pennfaco_back'] ) ? sanitize_key( wp_unslash( $_REQUEST['pennfaco_back'] ) ) : '';
	$return = isset( $_REQUEST['pennfaco_return'] ) ? esc_url_raw( wp_unslash( $_REQUEST['pennfaco_return'] ) ) : '';
	// phpcs:enable

	if ( 'welcome' === $back ) {
		return admin_url( 'themes.php?page=penny-farthing-welcome' );
	}

	if ( $return ) {
		return remove_query_arg( array( 'pennfaco_preview', 'pennfaco-mood' ), wp_validate_redirect( $return, admin_url( 'index.php' ) ) );
	}

	return admin_url( 'index.php' );
}

/**
 * Redirect after a change. The state (for the notice) is added only on admin pages:
 * on the site the address stays clean.
 *
 * @param string $state applied, undone or error.
 */
function pennfaco_redirect_back( $state ) {
	$target = pennfaco_return_url();

	if ( 0 === strpos( $target, admin_url() ) ) {
		$target = add_query_arg( 'pennfaco-mood', $state, $target );
	}

	wp_safe_redirect( $target );
	exit;
}

/**
 * Handle a click on "Apply".
 */
function pennfaco_handle_apply() {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		wp_die( esc_html__( 'Sorry, you are not allowed to change the mood.', 'penny-farthing-companion' ), 403 );
	}

	check_admin_referer( 'pennfaco_apply_mood' );

	$slug  = isset( $_REQUEST['pennfaco_mood'] ) ? sanitize_key( wp_unslash( $_REQUEST['pennfaco_mood'] ) ) : '';
	$state = ( pennfaco_theme_is_active() && array_key_exists( $slug, pennfaco_moods() ) && pennfaco_apply_mood( $slug ) ) ? 'applied' : 'error';

	pennfaco_redirect_back( $state );
}
add_action( 'admin_post_pennfaco_apply_mood', 'pennfaco_handle_apply' );

/**
 * Handle a click on "Undo".
 */
function pennfaco_handle_undo() {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		wp_die( esc_html__( 'Sorry, you are not allowed to change the mood.', 'penny-farthing-companion' ), 403 );
	}

	check_admin_referer( 'pennfaco_undo_mood' );

	$state = ( false !== pennfaco_undo_mood() ) ? 'undone' : 'error';

	pennfaco_redirect_back( $state );
}
add_action( 'admin_post_pennfaco_undo_mood', 'pennfaco_handle_undo' );

/**
 * URL that applies a mood.
 *
 * @param string $slug   Mood slug.
 * @param array  $return Extra query args telling where to go back.
 * @return string
 */
function pennfaco_apply_url( $slug, $return = array() ) {
	return wp_nonce_url(
		add_query_arg(
			array_merge(
				array(
					'action'   => 'pennfaco_apply_mood',
					'pennfaco_mood' => $slug,
				),
				$return
			),
			admin_url( 'admin-post.php' )
		),
		'pennfaco_apply_mood'
	);
}

/**
 * URL that undoes the last change.
 *
 * @param array $return Extra query args telling where to go back.
 * @return string
 */
function pennfaco_undo_url( $return = array() ) {
	return wp_nonce_url(
		add_query_arg( array_merge( array( 'action' => 'pennfaco_undo_mood' ), $return ), admin_url( 'admin-post.php' ) ),
		'pennfaco_undo_mood'
	);
}

/**
 * URL that shows the site in a mood, without saving anything.
 *
 * @param string $slug Mood slug.
 * @param string $url  Page to preview (default: home).
 * @return string
 */
function pennfaco_preview_url( $slug, $url = '' ) {
	return add_query_arg( 'pennfaco_preview', $slug, $url ? $url : home_url( '/' ) );
}

/**
 * "Speed Perfect": make the four previews on Appearance → Penny Farthing
 * clickable. The theme asks for the URL through this filter.
 *
 * @param string $url  Current URL (empty).
 * @param string $slug Mood slug.
 * @return string
 */
function pennfaco_mood_switch_url( $url, $slug ) {
	if ( ! current_user_can( 'edit_theme_options' ) || ! array_key_exists( $slug, pennfaco_moods() ) ) {
		return $url;
	}

	return pennfaco_apply_url( $slug, array( 'pennfaco_back' => 'welcome' ) );
}
add_filter( 'penny_farthing_mood_switch_url', 'pennfaco_mood_switch_url', 10, 2 );

/* -------------------------------------------------------------------------
 * Preview: the site in another mood, only for the admin, nothing saved
 * ---------------------------------------------------------------------- */

/**
 * Mood being previewed on this request, or an empty string.
 *
 * @return string
 */
function pennfaco_preview_mood() {
	static $mood = null;

	if ( null !== $mood ) {
		return $mood;
	}

	$mood = '';

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only preview, nothing is saved.
	$slug = isset( $_GET['pennfaco_preview'] ) ? sanitize_key( wp_unslash( $_GET['pennfaco_preview'] ) ) : '';

	if ( $slug && ! is_admin() && in_array( $slug, pennfaco_mood_slugs(), true ) && pennfaco_user_can() ) {
		$mood = $slug;
	}

	return $mood;
}

/**
 * Swap the user styles for the previewed mood.
 *
 * @param WP_Theme_JSON_Data $theme_json User theme.json data.
 * @return WP_Theme_JSON_Data
 */
function pennfaco_preview_user_styles( $theme_json ) {
	$slug = pennfaco_preview_mood();

	if ( ! $slug ) {
		return $theme_json;
	}

	$config = pennfaco_mood_config( $slug );

	return $config ? new WP_Theme_JSON_Data( $config, 'custom' ) : $theme_json;
}
add_filter( 'wp_theme_json_data_user', 'pennfaco_preview_user_styles' );

/**
 * Keep the preview while browsing: internal links carry the preview along.
 * Only for the admin who asked for it, and only on the front end.
 *
 * @param string $url Link.
 * @return string
 */
function pennfaco_preview_keep_in_links( $url ) {
	$slug = pennfaco_preview_mood();

	return ( $slug && 0 === strpos( $url, home_url() ) ) ? add_query_arg( 'pennfaco_preview', $slug, $url ) : $url;
}
foreach ( array( 'post_link', 'page_link', 'post_type_link', 'term_link' ) as $pennfaco_filter ) {
	add_filter( $pennfaco_filter, 'pennfaco_preview_keep_in_links' );
}
unset( $pennfaco_filter );

/* -------------------------------------------------------------------------
 * Toolbar: switch, preview and undo while looking at the site
 * ---------------------------------------------------------------------- */

/**
 * URL of the page being viewed.
 *
 * @return string
 */
function pennfaco_current_page_url() {
	$host = isset( $_SERVER['HTTP_HOST'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ) : '';
	$uri  = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';
	$url  = $host ? esc_url_raw( set_url_scheme( 'http://' . $host . $uri ) ) : home_url( '/' );

	return remove_query_arg( array( 'pennfaco_preview', 'pennfaco-mood' ), $url );
}

/**
 * Add the "Mood" menu to the toolbar.
 *
 * @param WP_Admin_Bar $bar Toolbar.
 */
function pennfaco_admin_bar( $bar ) {
	if ( ! pennfaco_user_can() ) {
		return;
	}

	$preview = pennfaco_preview_mood();
	$saved   = pennfaco_saved_mood();
	$page    = is_admin() ? admin_url( 'index.php' ) : pennfaco_current_page_url();
	$return  = is_admin() ? array() : array( 'pennfaco_return' => rawurlencode( $page ) );

	$title = $preview
		/* translators: %s: mood name. */
		? sprintf( __( 'Previewing: %s', 'penny-farthing-companion' ), pennfaco_mood_label( $preview ) )
		/* translators: %s: mood name. */
		: sprintf( __( 'Mood: %s', 'penny-farthing-companion' ), pennfaco_mood_label( $saved ) );

	$bar->add_node(
		array(
			'id'    => 'pennfaco-mood',
			'title' => '<span class="ab-icon dashicons dashicons-admin-appearance" aria-hidden="true"></span><span class="ab-label">' . esc_html( $title ) . '</span>',
			'href'  => admin_url( 'index.php#pennfaco_moods' ),
			'meta'  => array( 'class' => $preview ? 'pennfaco-is-preview' : '' ),
		)
	);

	if ( $preview ) {
		$bar->add_node(
			array(
				'parent' => 'pennfaco-mood',
				'id'     => 'pennfaco-mood-apply-preview',
				/* translators: %s: mood name. */
				'title'  => esc_html( sprintf( __( 'Apply %s', 'penny-farthing-companion' ), pennfaco_mood_label( $preview ) ) ),
				'href'   => pennfaco_apply_url( $preview, $return ),
			)
		);
		$bar->add_node(
			array(
				'parent' => 'pennfaco-mood',
				'id'     => 'pennfaco-mood-exit-preview',
				'title'  => esc_html__( 'Exit preview', 'penny-farthing-companion' ),
				'href'   => $page,
			)
		);
	}

	// Apply with one click.
	$bar->add_group(
		array(
			'parent' => 'pennfaco-mood',
			'id'     => 'pennfaco-mood-apply',
		)
	);

	foreach ( pennfaco_moods() as $slug => $mood ) {
		if ( $slug === $preview ) {
			continue; // Already offered above as "Apply …".
		}
		$is_saved = ( $slug === $saved );
		$bar->add_node(
			array(
				'parent' => 'pennfaco-mood-apply',
				'id'     => 'pennfaco-mood-' . $slug,
				'title'  => ( $is_saved ? '&#10003; ' : '' ) . esc_html( $mood['label'] ),
				'href'   => $is_saved ? false : pennfaco_apply_url( $slug, $return ),
			)
		);
	}

	// Preview without saving.
	$bar->add_group(
		array(
			'parent' => 'pennfaco-mood',
			'id'     => 'pennfaco-mood-preview',
			'meta'   => array( 'class' => 'ab-sub-secondary' ),
		)
	);

	foreach ( pennfaco_moods() as $slug => $mood ) {
		if ( $slug === $saved || $slug === $preview ) {
			continue;
		}
		$bar->add_node(
			array(
				'parent' => 'pennfaco-mood-preview',
				'id'     => 'pennfaco-mood-preview-' . $slug,
				/* translators: %s: mood name. */
				'title'  => esc_html( sprintf( __( 'Preview %s', 'penny-farthing-companion' ), $mood['label'] ) ),
				'href'   => pennfaco_preview_url( $slug, is_admin() ? '' : $page ),
			)
		);
	}

	// Undo, while available.
	$undo = get_transient( 'pennfaco_undo' );
	if ( is_array( $undo ) && isset( $undo['from'] ) ) {
		$bar->add_node(
			array(
				'parent' => 'pennfaco-mood-preview',
				'id'     => 'pennfaco-mood-undo',
				/* translators: %s: mood name. */
				'title'  => esc_html( sprintf( __( '↶ Undo (back to %s)', 'penny-farthing-companion' ), pennfaco_mood_label( $undo['from'] ) ) ),
				'href'   => pennfaco_undo_url( $return ),
			)
		);
	}
}
add_action( 'admin_bar_menu', 'pennfaco_admin_bar', 80 );

/**
 * A touch of brass on the toolbar menu while previewing.
 */
function pennfaco_admin_bar_style() {
	if ( ! pennfaco_user_can() || ! is_admin_bar_showing() ) {
		return;
	}

	wp_add_inline_style(
		'admin-bar',
		'#wpadminbar #wp-admin-bar-pennfaco-mood .ab-icon:before{content:"\f100";top:2px}
		#wpadminbar #wp-admin-bar-pennfaco-mood.pennfaco-is-preview>.ab-item{background:#A97A2C;color:#fff}
		#wpadminbar #wp-admin-bar-pennfaco-mood.pennfaco-is-preview>.ab-item .ab-icon:before{color:#fff}'
	);
}
add_action( 'wp_enqueue_scripts', 'pennfaco_admin_bar_style' );
add_action( 'admin_enqueue_scripts', 'pennfaco_admin_bar_style' );

/* -------------------------------------------------------------------------
 * Notices with "Undo"
 * ---------------------------------------------------------------------- */

/**
 * Show the result of a change, with "Undo", on the Dashboard and the welcome page.
 */
function pennfaco_admin_notices() {
	$screen = get_current_screen();

	if ( ! $screen || ! in_array( $screen->id, array( 'dashboard', 'appearance_page_penny-farthing-welcome' ), true ) || ! pennfaco_user_can() ) {
		return;
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only notice after redirect.
	$state = isset( $_GET['pennfaco-mood'] ) ? sanitize_key( wp_unslash( $_GET['pennfaco-mood'] ) ) : '';

	if ( ! $state ) {
		return;
	}

	$return = ( 'dashboard' === $screen->id ) ? array() : array( 'pennfaco_back' => 'welcome' );

	if ( 'applied' === $state ) {
		$undo = get_transient( 'pennfaco_undo' );
		printf(
			'<div class="notice notice-success is-dismissible inline pennfaco-admin-notice"><p>%1$s <a href="%2$s">%3$s</a>%4$s</p></div>',
			/* translators: %s: mood name. */
			esc_html( sprintf( __( '%s is now the mood of your site.', 'penny-farthing-companion' ), pennfaco_mood_label( pennfaco_saved_mood() ) ) ),
			esc_url( home_url( '/' ) ),
			esc_html__( 'View the site →', 'penny-farthing-companion' ),
			is_array( $undo ) ? ' · <a href="' . esc_url( pennfaco_undo_url( $return ) ) . '">' . esc_html__( '↶ Undo', 'penny-farthing-companion' ) . '</a>' : ''
		);
	} elseif ( 'undone' === $state ) {
		printf(
			'<div class="notice notice-info is-dismissible inline pennfaco-admin-notice"><p>%s</p></div>',
			/* translators: %s: mood name. */
			esc_html( sprintf( __( 'Undone: your site is back to %s, with your own style changes.', 'penny-farthing-companion' ), pennfaco_mood_label( pennfaco_saved_mood() ) ) )
		);
	} else {
		echo '<div class="notice notice-error is-dismissible inline pennfaco-admin-notice"><p>' . esc_html__( 'The mood could not be changed. Please try again.', 'penny-farthing-companion' ) . '</p></div>';
	}
}
add_action( 'admin_notices', 'pennfaco_admin_notices' );

/* -------------------------------------------------------------------------
 * Dashboard widget
 * ---------------------------------------------------------------------- */

/**
 * Register the Dashboard widget.
 */
function pennfaco_dashboard_setup() {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}

	wp_add_dashboard_widget(
		'pennfaco_moods',
		__( 'Penny Farthing · Moods', 'penny-farthing-companion' ),
		'pennfaco_render_widget'
	);
}
add_action( 'wp_dashboard_setup', 'pennfaco_dashboard_setup' );

/**
 * Widget content.
 */
function pennfaco_render_widget() {
	if ( ! pennfaco_theme_is_active() ) {
		echo '<p>' . esc_html__( 'Activate the Penny Farthing theme to choose its moods here.', 'penny-farthing-companion' ) . '</p>';
		return;
	}

	$current = pennfaco_saved_mood();

	echo '<p class="pennfaco-intro">' . esc_html__( 'One world, four moods. Pick one: colors and the home scene change together.', 'penny-farthing-companion' ) . '</p>';
	echo '<ul class="pennfaco-moods">';

	foreach ( pennfaco_moods() as $slug => $mood ) {
		$is_current = ( $slug === $current );
		$image      = get_theme_file_uri( "assets/images/hero-{$slug}-1200.webp" );

		echo '<li class="pennfaco-mood' . ( $is_current ? ' is-current' : '' ) . '">';
		printf( '<img src="%1$s" alt="" loading="lazy" width="1200" height="750">', esc_url( $image ) );
		echo '<div class="pennfaco-mood__body">';
		echo '<h3>' . esc_html( $mood['label'] );
		if ( $is_current ) {
			echo ' <span class="pennfaco-check" role="img" aria-label="' . esc_attr__( 'Active mood', 'penny-farthing-companion' ) . '">&#10003;</span>';
		}
		echo '</h3>';
		echo '<p>' . esc_html( $mood['note'] ) . '</p>';

		echo '<span class="pennfaco-swatches" aria-hidden="true">';
		foreach ( pennfaco_mood_swatches( $slug ) as $color ) {
			printf( '<span style="background:%s"></span>', esc_attr( $color ) );
		}
		echo '</span>';

		if ( $is_current ) {
			echo '<span class="pennfaco-current">' . esc_html__( 'Active', 'penny-farthing-companion' ) . '</span>';
		} else {
			printf(
				'<a class="button" href="%1$s">%2$s</a>',
				esc_url( pennfaco_apply_url( $slug ) ),
				/* translators: %s: mood name. */
				esc_html( sprintf( __( 'Apply %s', 'penny-farthing-companion' ), $mood['label'] ) )
			);
			printf(
				'<a class="pennfaco-preview" href="%1$s" target="_blank" rel="noopener">%2$s<span class="screen-reader-text"> %3$s</span></a>',
				esc_url( pennfaco_preview_url( $slug ) ),
				esc_html__( 'Preview ↗', 'penny-farthing-companion' ),
				esc_html__( '(opens in a new tab)', 'penny-farthing-companion' )
			);
		}

		echo '</div></li>';
	}

	echo '</ul>';
	echo '<p class="pennfaco-foot">' . esc_html__( 'Applying a mood replaces any custom changes made in Appearance → Editor → Styles. Changed your mind? "Undo" brings them back for one hour.', 'penny-farthing-companion' ) . '</p>';
}

/**
 * Widget styles, only on the Dashboard.
 *
 * @param string $hook Current admin page.
 */
function pennfaco_admin_styles( $hook ) {
	if ( 'index.php' !== $hook ) {
		return;
	}

	wp_register_style( 'pennfaco-dashboard', false, array(), PENNFACO_VERSION );
	wp_enqueue_style( 'pennfaco-dashboard' );
	wp_add_inline_style(
		'pennfaco-dashboard',
		'#pennfaco_moods .inside{margin:0;padding:12px}
		.pennfaco-intro,.pennfaco-foot{margin:0 0 12px;color:#5E5047}
		.pennfaco-foot{margin:12px 0 0;font-size:12px}
		.pennfaco-moods{display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:12px;margin:0}
		.pennfaco-mood{margin:0;background:#FBF6EA;border:1px solid rgba(169,122,44,.45);border-radius:10px;overflow:hidden;display:flex;flex-direction:column}
		.pennfaco-mood.is-current{border:2px solid #A97A2C;box-shadow:0 0 0 3px rgba(169,122,44,.18)}
		.pennfaco-mood img{display:block;width:100%;height:auto;aspect-ratio:16/10;object-fit:cover}
		.pennfaco-mood__body{padding:10px 12px 12px;display:flex;flex-direction:column;gap:6px;flex:1}
		.pennfaco-mood h3{margin:0;font-size:14px;color:#2E2622}
		.pennfaco-mood p{margin:0;font-size:12px;color:#5E5047;flex:1}
		.pennfaco-check{display:inline-grid;place-items:center;width:18px;height:18px;margin-left:4px;border-radius:50%;background:#3F8F4A;color:#fff;font-size:11px;vertical-align:1px}
		.pennfaco-swatches{display:flex;gap:3px}
		.pennfaco-swatches span{width:14px;height:14px;border-radius:50%;border:1px solid rgba(46,38,34,.2)}
		.pennfaco-mood .button{width:100%;justify-content:center;text-align:center}
		.pennfaco-preview{display:block;text-align:center;font-size:12px;text-decoration:none}
		.pennfaco-current{display:block;text-align:center;font-size:12px;font-weight:600;letter-spacing:.08em;text-transform:uppercase;color:#A97A2C;padding:4px 0}'
	);
}
add_action( 'admin_enqueue_scripts', 'pennfaco_admin_styles' );

/* -------------------------------------------------------------------------
 * Plugins screen: a "Moods" link next to "Deactivate"
 * ---------------------------------------------------------------------- */

/**
 * Add the "Moods" action link.
 *
 * @param string[] $links Action links.
 * @return string[]
 */
function pennfaco_action_links( $links ) {
	$url = pennfaco_theme_is_active() ? admin_url( 'themes.php?page=penny-farthing-welcome' ) : admin_url( 'index.php#pennfaco_moods' );

	array_unshift( $links, '<a href="' . esc_url( admin_url( 'options-general.php#pennfaco_login_harmony' ) ) . '">' . esc_html__( 'Login', 'penny-farthing-companion' ) . '</a>' );
	array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Moods', 'penny-farthing-companion' ) . '</a>' );

	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'pennfaco_action_links' );

/* -------------------------------------------------------------------------
 * Victorian admin color scheme (Users → Profile → Admin Color Scheme)
 * ---------------------------------------------------------------------- */

/**
 * Register the "Penny Farthing" admin color scheme.
 */
function pennfaco_admin_color_scheme() {
	wp_admin_css_color(
		'penny-farthing',
		__( 'Penny Farthing', 'penny-farthing-companion' ),
		add_query_arg( 'v', PENNFACO_VERSION, plugins_url( 'assets/admin-colors.css', __FILE__ ) ),
		array( '#2E2622', '#6E2233', '#A97A2C', '#F7EEDB' ),
		array(
			'base'    => '#D9C08A',
			'focus'   => '#E2C27A',
			'current' => '#ffffff',
		)
	);
}
add_action( 'admin_init', 'pennfaco_admin_color_scheme' );

/* -------------------------------------------------------------------------
 * Login in harmony with the theme (optional, off by default)
 * ---------------------------------------------------------------------- */

/**
 * Whether the login page should wear the active mood.
 *
 * @return bool
 */
function pennfaco_login_harmony_enabled() {
	return pennfaco_theme_is_active() && (bool) get_option( 'pennfaco_login_harmony', false );
}

/**
 * Register the setting in Settings → General.
 */
function pennfaco_register_login_setting() {
	register_setting(
		'general',
		'pennfaco_login_harmony',
		array(
			'type'              => 'boolean',
			'default'           => false,
			'sanitize_callback' => 'rest_sanitize_boolean',
			'show_in_rest'      => false,
		)
	);

	add_settings_field(
		'pennfaco_login_harmony',
		__( 'Login page', 'penny-farthing-companion' ),
		'pennfaco_render_login_setting',
		'general',
		'default'
	);
}
add_action( 'admin_init', 'pennfaco_register_login_setting' );

/**
 * Render the checkbox.
 */
function pennfaco_render_login_setting() {
	?>
	<label for="pennfaco_login_harmony">
		<input type="checkbox" id="pennfaco_login_harmony" name="pennfaco_login_harmony" value="1" <?php checked( (bool) get_option( 'pennfaco_login_harmony', false ) ); ?> <?php disabled( ! pennfaco_theme_is_active() ); ?> />
		<?php esc_html_e( 'Dress the login page in the active Penny Farthing mood', 'penny-farthing-companion' ); ?>
	</label>
	<p class="description">
		<?php
		if ( pennfaco_theme_is_active() ) {
			esc_html_e( 'Colors, fonts and cover of the mood you chose, on a parchment card. Off by default.', 'penny-farthing-companion' );
		} else {
			esc_html_e( 'Available when Penny Farthing is the active theme.', 'penny-farthing-companion' );
		}
		?>
	</p>
	<?php
}

/**
 * Logo link: the site, not WordPress.org.
 *
 * @param string $url Default URL.
 * @return string
 */
function pennfaco_login_headerurl( $url ) {
	return pennfaco_login_harmony_enabled() ? home_url( '/' ) : $url;
}
add_filter( 'login_headerurl', 'pennfaco_login_headerurl' );

/**
 * Logo text: the site name.
 *
 * @param string $text Default text.
 * @return string
 */
function pennfaco_login_headertext( $text ) {
	return pennfaco_login_harmony_enabled() ? get_bloginfo( 'name', 'display' ) : $text;
}
add_filter( 'login_headertext', 'pennfaco_login_headertext' );

/**
 * Cover image of the saved mood (theme file), or an empty string.
 *
 * @param string $size 1200 or 2400.
 * @return string
 */
function pennfaco_login_cover_url( $size ) {
	$file = 'assets/images/hero-' . pennfaco_saved_mood() . '-' . $size . '.webp';

	return file_exists( get_theme_file_path( $file ) ) ? get_theme_file_uri( $file ) : '';
}

/**
 * Print the theme fonts, the mood colors and the login style.
 * Everything comes from the active theme: no external requests.
 */
function pennfaco_login_style() {
	if ( ! pennfaco_login_harmony_enabled() ) {
		return;
	}

	if ( function_exists( 'wp_print_font_faces' ) ) {
		wp_print_font_faces();
	}

	$variables = wp_get_global_stylesheet( array( 'variables' ) );
	$cover     = pennfaco_login_cover_url( '2400' );
	$cover_s   = pennfaco_login_cover_url( '1200' );
	$c         = 'var(--wp--preset--color--%s)';
	$base      = sprintf( $c, 'base' );
	$base2     = sprintf( $c, 'base-2' );
	$contrast  = sprintf( $c, 'contrast' );
	$accent    = sprintf( $c, 'accent' );
	$accent2   = sprintf( $c, 'accent-2' );

	$css  = $variables;
	$css .= "
	body.login{background:{$base} " . ( $cover ? "url('" . esc_url_raw( $cover ) . "') center/cover no-repeat fixed" : '' ) . ";color:{$contrast};font-family:var(--wp--preset--font-family--body),Georgia,serif;}
	body.login::before{content:'';position:fixed;inset:0;background:linear-gradient(180deg,color-mix(in srgb,{$base} 25%,transparent),color-mix(in srgb,{$contrast} 45%,transparent));pointer-events:none;}
	#login{position:relative;z-index:1;width:min(380px,92vw);margin:7vh auto 4vh;padding:2.4rem 1.8rem 1.6rem;background:color-mix(in srgb,{$base} 92%,#fff);border:3px double {$accent2};border-radius:16px;box-shadow:0 18px 50px rgb(46 38 34 / .35);box-sizing:border-box;}
	#login::before{content:'\\2766';position:absolute;top:0;left:50%;transform:translate(-50%,-55%);padding:0 .7rem;background:color-mix(in srgb,{$base} 92%,#fff);color:{$accent2};font-size:1.6rem;line-height:1;border-radius:50%;}
	.login h1 a{background:none!important;width:auto;height:auto;margin:0 auto .4rem;text-indent:0;overflow:visible;font-family:var(--wp--preset--font-family--heading),Georgia,serif;font-size:2rem;font-weight:600;line-height:1.15;color:{$contrast};text-align:center;}
	.login h1 a:hover,.login h1 a:focus{color:{$accent};}
	.login form{display:flow-root;margin-top:1rem;padding:0;background:transparent;border:0;box-shadow:none;}
	.login label{font-family:var(--wp--preset--font-family--ui),sans-serif;font-size:.8rem;letter-spacing:.12em;text-transform:uppercase;color:{$contrast};}
	.login form .input,.login input[type=text],.login input[type=password],.login input[type=email]{background:{$base};border:1px solid color-mix(in srgb,{$accent2} 55%,transparent);border-radius:8px;color:{$contrast};font-family:var(--wp--preset--font-family--body),Georgia,serif;box-shadow:none;}
	.login form .input:focus,.login input:focus{border-color:{$accent};box-shadow:0 0 0 2px color-mix(in srgb,{$accent} 35%,transparent);outline:2px solid transparent;}
	.login .button.wp-hide-pw .dashicons{color:{$accent};}
	.login input[type=checkbox]{border-color:{$accent2};}
	.login input[type=checkbox]:checked::before{filter:none;}
	.wp-core-ui .button-primary{background:{$accent};border-color:{$accent};color:{$base};border-radius:999px;padding:0 1.4rem;font-family:var(--wp--preset--font-family--ui),sans-serif;letter-spacing:.06em;text-shadow:none;box-shadow:none;}
	.wp-core-ui .button-primary:hover,.wp-core-ui .button-primary:focus{background:color-mix(in srgb,{$accent} 85%,#000);border-color:color-mix(in srgb,{$accent} 85%,#000);color:{$base};}
	.wp-core-ui .button-primary:focus{box-shadow:0 0 0 2px {$base},0 0 0 4px {$accent};}
	.login #nav,.login #backtoblog{margin:1rem 0 0;padding:0;text-align:center;font-family:var(--wp--preset--font-family--ui),sans-serif;font-size:.85rem;}
	.login #nav a,.login #backtoblog a,.login .privacy-policy-page-link a{color:{$accent};text-decoration:underline;text-underline-offset:3px;}
	.login #nav a:hover,.login #backtoblog a:hover{color:{$contrast};}
	.login .message,.login .notice,.login .success,.login #login_error{margin:1rem 0 0;background:{$base};border-left:4px solid {$accent2};box-shadow:none;color:{$contrast};}
	.login #login_error{border-left-color:{$accent};}
	.login .privacy-policy-page-link{position:relative;z-index:1;}
	.login .language-switcher{position:relative;z-index:1;}
	body.login .language-switcher #language-switcher,.login .language-switcher form{display:inline-flex;flex-wrap:wrap;align-items:center;justify-content:center;gap:.5rem;margin:0 auto;padding:.7rem 1rem;background:color-mix(in srgb,{$base} 92%,#fff);border:1px solid {$accent2};border-radius:14px;box-shadow:0 8px 24px rgb(46 38 34 / .25);}
	body.login #language-switcher label,.login .language-switcher label{display:inline-flex;align-items:center;gap:.3rem;margin:0;color:{$contrast};}
	.login .language-switcher label .dashicons{color:{$accent2};}
	body.login #language-switcher select,.login .language-switcher select{background-color:{$base};border:1px solid color-mix(in srgb,{$accent2} 55%,transparent);border-radius:8px;color:{$contrast};}
	.login .language-switcher select:focus{border-color:{$accent};box-shadow:0 0 0 2px color-mix(in srgb,{$accent} 35%,transparent);}
	.wp-core-ui .language-switcher .button{background:transparent;border:1px solid {$accent};border-radius:999px;color:{$accent};font-family:var(--wp--preset--font-family--ui),sans-serif;}
	.wp-core-ui .language-switcher .button:hover,.wp-core-ui .language-switcher .button:focus{background:{$accent};color:{$base};}
	@media (max-width:782px){body.login{" . ( $cover_s ? "background-image:url('" . esc_url_raw( $cover_s ) . "');" : '' ) . "background-attachment:scroll;}}
	@media (prefers-reduced-motion:reduce){body.login{background-attachment:scroll;}}
	";

	wp_register_style( 'pennfaco-login-harmony', false, array(), PENNFACO_VERSION );
	wp_enqueue_style( 'pennfaco-login-harmony' );
	wp_add_inline_style( 'pennfaco-login-harmony', wp_strip_all_tags( $css ) );
}
add_action( 'login_enqueue_scripts', 'pennfaco_login_style' );

/* -------------------------------------------------------------------------
 * WP-CLI: wp penny-farthing mood list|get|set|undo
 * ---------------------------------------------------------------------- */

if ( defined( 'WP_CLI' ) && WP_CLI ) {

	/**
	 * Switch Penny Farthing moods from the command line.
	 */
	class PENNFACO_CLI {

		/**
		 * Resolve a mood from its slug or name (golden-hour, for-her, "For Him"…).
		 *
		 * @param string $value Input.
		 * @return string Slug or empty string.
		 */
		private function resolve( $value ) {
			$value = sanitize_title( $value );
			if ( 'golden-hour' === $value ) {
				return 'master';
			}

			return array_key_exists( $value, pennfaco_moods() ) ? $value : '';
		}

		/**
		 * Make sure the theme is active.
		 */
		private function require_theme() {
			if ( ! pennfaco_theme_is_active() ) {
				WP_CLI::error( 'Penny Farthing is not the active theme.' );
			}
		}

		/**
		 * Lists the moods.
		 *
		 * ## EXAMPLES
		 *
		 *     wp penny-farthing mood list
		 *
		 * @subcommand list
		 */
		public function list_moods() {
			$this->require_theme();
			$saved = pennfaco_saved_mood();
			$rows  = array();
			foreach ( pennfaco_moods() as $slug => $mood ) {
				$rows[] = array(
					'slug'   => 'master' === $slug ? 'golden-hour' : $slug,
					'name'   => $mood['label'],
					'active' => $slug === $saved ? 'yes' : '',
				);
			}
			WP_CLI\Utils\format_items( 'table', $rows, array( 'slug', 'name', 'active' ) );
		}

		/**
		 * Shows the active mood.
		 *
		 * ## EXAMPLES
		 *
		 *     wp penny-farthing mood get
		 */
		public function get() {
			$this->require_theme();
			WP_CLI::line( pennfaco_mood_label( pennfaco_saved_mood() ) );
		}

		/**
		 * Applies a mood.
		 *
		 * ## OPTIONS
		 *
		 * <mood>
		 * : golden-hour, for-her, for-him or pride.
		 *
		 * ## EXAMPLES
		 *
		 *     wp penny-farthing mood set pride
		 *
		 * @param array $args Positional arguments.
		 */
		public function set( $args ) {
			$this->require_theme();
			$slug = $this->resolve( $args[0] );
			if ( ! $slug ) {
				WP_CLI::error( 'Unknown mood. Use golden-hour, for-her, for-him or pride.' );
			}
			if ( pennfaco_apply_mood( $slug ) ) {
				WP_CLI::success( sprintf( '%s is now the mood of your site. Undo with: wp penny-farthing mood undo', pennfaco_mood_label( $slug ) ) );
			} else {
				WP_CLI::error( 'The mood could not be changed.' );
			}
		}

		/**
		 * Undoes the last mood change (available for one hour).
		 *
		 * ## EXAMPLES
		 *
		 *     wp penny-farthing mood undo
		 */
		public function undo() {
			$this->require_theme();
			$from = pennfaco_undo_mood();
			if ( false === $from ) {
				WP_CLI::error( 'Nothing to undo.' );
			}
			WP_CLI::success( sprintf( 'Back to %s.', pennfaco_mood_label( $from ) ) );
		}
	}

	WP_CLI::add_command( 'penny-farthing mood', 'PENNFACO_CLI' );
}
