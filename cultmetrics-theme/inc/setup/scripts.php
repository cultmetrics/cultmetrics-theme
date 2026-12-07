<?php
/**
 * Enqueue scripts and styles.
 *
 * @package cultmetrics
 */

namespace Cultmetrics;

/**
 * Enqueue scripts and styles.
 *
 * @author Cultmetrics
 */
function scripts() {
	$asset_file_path = get_template_directory() . '/assets/js/index.asset.php';
	$asset_version   = wp_get_theme()->get( 'Version' );
	$style_path      = get_template_directory() . '/assets/css/style.css';
	$script_path     = get_template_directory() . '/assets/js/index.js';

	if ( is_readable( $asset_file_path ) ) {
		$asset_file = include $asset_file_path;
	} else {
		$asset_file = array(
			'version'      => '0.1.0',
			'dependencies' => array( 'wp-polyfill' ),
		);
	}

	// Register styles & scripts.
	$style_version  = is_readable( $style_path ) ? filemtime( $style_path ) : $asset_version;
	$script_version = is_readable( $script_path ) ? filemtime( $script_path ) : $asset_version;
	wp_enqueue_style( 'cultmetrics-styles', get_template_directory_uri() . '/assets/css/style.css', array(), $style_version );
	wp_enqueue_script( 'cultmetrics-scripts', get_template_directory_uri() . '/assets/js/index.js', $asset_file['dependencies'], $script_version, true );


	if ( is_child_theme() ) {
		wp_enqueue_script(
			'theme-debug',
			get_template_directory_uri() . '/assets/js/theme-debug.js',
			[],
			null,
			true
		);
	}
}
add_action( 'wp_enqueue_scripts', __NAMESPACE__ . '\scripts' );
