<?php
/**
 * Cultmetrics Child Theme functions.
 *
 * Keep this file small. Business logic belongs in plugins; presentation
 * belongs in theme.json, templates/, parts/ and patterns/.
 *
 * @package cultmetrics-child
 */

defined( 'ABSPATH' ) || exit;

/**
 * Enqueue the child stylesheet after the parent theme styles.
 *
 * The parent theme enqueues its built CSS under the handle
 * "cultmetrics-styles", so we only add our own file on top of it.
 */
function cultmetrics_child_enqueue_styles() {
	$child_style = get_stylesheet_directory() . '/style.css';

	wp_enqueue_style(
		'cultmetrics-child-style',
		get_stylesheet_directory_uri() . '/style.css',
		array( 'cultmetrics-styles' ),
		file_exists( $child_style ) ? (string) filemtime( $child_style ) : wp_get_theme()->get( 'Version' )
	);
}
add_action( 'wp_enqueue_scripts', 'cultmetrics_child_enqueue_styles', 20 );

/**
 * Load the child stylesheet in the block editor too, so the editor matches
 * the front end. The parent already registers its own editor stylesheet.
 */
function cultmetrics_child_editor_styles() {
	add_editor_style( 'style.css' );
}
add_action( 'after_setup_theme', 'cultmetrics_child_editor_styles', 20 );

/**
 * Example: register a block pattern category for site-specific patterns.
 * Patterns dropped into patterns/ with "Categories: cultmetrics-child" will
 * show up under this heading in the inserter.
 */
function cultmetrics_child_pattern_category() {
	register_block_pattern_category(
		'cultmetrics-child',
		array( 'label' => __( 'Site patterns', 'cultmetrics-child' ) )
	);
}
add_action( 'init', 'cultmetrics_child_pattern_category' );
