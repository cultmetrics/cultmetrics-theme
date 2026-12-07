<?php
/**
 * Cultmetrics Theme Options admin page.
 *
 * Adds a settings page under Tools with options for speculative loading behavior.
 *
 * @package CULTMETRICS
 */

namespace WebDevStudios\cultmetrics;

/**
 * Registers the Cultmetrics settings page under Tools.
 */
function register_settings_page() {
	add_submenu_page(
		'tools.php',
		__( 'Theme Settings', 'cultmetrics' ),
		__( 'Theme Settings', 'cultmetrics' ),
		'manage_options',
		'cultmetrics-settings',
		__NAMESPACE__ . '\render_settings_page'
	);
}
add_action( 'admin_menu', __NAMESPACE__ . '\register_settings_page' );

/**
 * Add Navigation admin list under Appearance.
 */
function register_navigation_admin_page() {
	add_theme_page(
		__( 'Navigation Menus', 'cultmetrics' ),
		__( 'Navigation Menus', 'cultmetrics' ),
		'edit_theme_options',
		'edit.php?post_type=wp_navigation'
	);
}
add_action( 'admin_menu', __NAMESPACE__ . '\register_navigation_admin_page' );

/**
 * Renders the settings page UI.
 */
function render_settings_page() {
	$exclude_option = 'exclude_sensitive_pages';
	$global_option  = 'maybe_disable_speculative_loading';
	$debug_option   = 'maybe_log_speculative_debug';

	$exclude_value = get_option( $exclude_option, true );
	$global_value  = get_option( $global_option, false );
	$debug_value   = get_option( $debug_option, false );

	// Save on POST.
	if ( isset( $_POST['settings_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['settings_nonce'] ) ), 'save_settings' ) ) {
		$exclude_value = isset( $_POST[ $exclude_option ] );
		$global_value  = isset( $_POST[ $global_option ] );
		$debug_value   = isset( $_POST[ $debug_option ] );

		update_option( $exclude_option, $exclude_value );
		update_option( $global_option, $global_value );
		update_option( $debug_option, $debug_value );

		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Settings saved.', 'cultmetrics' ) . '</p></div>';
	}

	// Handle flush pattern registry request.
	if ( isset( $_POST['cultmetrics_flush_patterns'] ) && check_admin_referer( 'cultmetrics_flush_patterns_action' ) ) {
		cultmetrics_flush_pattern_registry();
		// Clear object cache.
		if ( function_exists( 'wp_cache_flush' ) ) {
			wp_cache_flush();
		}
		// Delete all transients.
		global $wpdb;
		$wpdb->query( "DELETE FROM $wpdb->options WHERE option_name LIKE '_transient_%'" );
		echo '<div class="notice notice-success is-dismissible"><p>Block pattern registry, Object cache and transients flushed.</p>';
		echo '<p style="margin-top:1em;"><strong>Note:</strong> Due to WordPress caching, <u>new pattern categories and patterns may only appear after switching to another theme and back, or waiting for the cache to expire</u>. This is a WordPress limitation and does not affect production sites where patterns/categories are set before launch.</p></div>';
		// Inject JS to notify the block editor.
		echo "<script>if (window.localStorage) { localStorage.setItem('cultmetrics_patterns_flushed', Date.now()); }</script>";
	}

	// Determine current status summary.
	$loading_status = $global_value
		? __( 'Speculative Loading is currently <strong>disabled globally</strong>.', 'cultmetrics' )
		: ( $exclude_value
			? __( 'Speculative Loading is <strong>enabled</strong>, but <strong>sensitive pages are excluded</strong>.', 'cultmetrics' )
			: __( 'Speculative Loading is <strong>fully enabled</strong>.', 'cultmetrics' )
		);
	?>

	<div class="wrap">
		<h1><?php esc_html_e( 'Theme Settings', 'cultmetrics' ); ?></h1>
		<h2><?php esc_html_e( 'Control optional features for this block theme.', 'cultmetrics' ); ?></h2>

		<div class="notice notice-info" style="margin-top: 20px;">
			<p><?php echo wp_kses_post( $loading_status ); ?></p>
		</div>

		<div class="options-container" style="display: inline-flex; gap: 20px; width: 100%;">

			<div class="card">
				<h2 class="title"><?php esc_html_e( 'Performance Options', 'cultmetrics' ); ?></h2>

				<form method="post" style="margin-top: 2em;">
					<?php wp_nonce_field( 'save_settings', 'settings_nonce' ); ?>

					<label style="display: flex; align-items: center; gap: 12px;">
						<input type="checkbox" name="<?php echo esc_attr( $global_option ); ?>" <?php checked( $global_value ); ?> />
						<h3><?php esc_html_e( 'Disable Speculative Loading for the Entire Site', 'cultmetrics' ); ?></h3>
					</label>
					<p class="description">
						<?php esc_html_e( 'No pages will be prefetched or prerendered.', 'cultmetrics' ); ?>
					</p>

					<label style="display: flex; align-items: center; gap: 12px; margin-top: 16px;">
						<input type="checkbox" name="<?php echo esc_attr( $exclude_option ); ?>" <?php checked( $exclude_value ); ?> />
						<h3><?php esc_html_e( 'Exclude sensitive pages only (e.g., Cart, Checkout)', 'cultmetrics' ); ?></h3>
					</label>
					<p class="description">
						<?php esc_html_e( 'Recommended for e-commerce and membership sites.', 'cultmetrics' ); ?>
					</p>

					<label style="display: flex; align-items: center; gap: 12px; margin-top: 16px;">
						<input type="checkbox" name="<?php echo esc_attr( $debug_option ); ?>" <?php checked( $debug_value ); ?> />
						<h3><?php esc_html_e( 'Enable debug logging for speculative loading in console', 'cultmetrics' ); ?></h3>
					</label>
					<p class="description">
						<?php esc_html_e( 'Logs whether a page was prerendered, is prerendering, or was loaded normally.', 'cultmetrics' ); ?>
					</p>

					<?php submit_button( __( 'Save Settings', 'cultmetrics' ) ); ?>
				</form>
			</div>

			<div class="card">
				<h2 class="title"><?php esc_html_e( 'Development Tools', 'cultmetrics' ); ?></h2>

				<form method="post">
					<?php wp_nonce_field( 'cultmetrics_flush_patterns_action' ); ?>
					<p>
						<input type="submit" name="cultmetrics_flush_patterns" class="button button-primary" value="<?php esc_attr_e( 'Flush object cache and transients', 'cultmetrics' ); ?>">
					</p>
				</form>
			</div>
		</div>
	</div>
	<?php
}

// Add flush pattern registry function if not present.
if ( ! function_exists( 'cultmetrics_flush_pattern_registry' ) ) {

	/**
	 * Flush pattern registry.
	 */
	function cultmetrics_flush_pattern_registry() {
		// Unregister all custom patterns (adjust 'cultmetrics/' to your theme slug).
		$patterns = \WP_Block_Patterns_Registry::get_instance()->get_all_registered();
		foreach ( $patterns as $pattern ) {
			if ( strpos( $pattern['name'], 'cultmetrics/' ) === 0 ) {
				unregister_block_pattern( $pattern['name'] );
			}
		}
		// Re-register categories and patterns.
		if ( function_exists( 'cultmetrics_register_dynamic_block_pattern_categories' ) ) {
			cultmetrics_register_dynamic_block_pattern_categories();
		}
	}
}
