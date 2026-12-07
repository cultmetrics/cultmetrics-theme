<?php
/**
 * Functions to enqueue scripts in the block editor and frontend.
 *
 * @package cultmetrics
 */

namespace WebDevStudios\cultmetrics;

/**
 * Enqueues the filters.js script in the block editor.
 *
 * @return void
 */
function enqueue_editor_filters_script() {
	wp_enqueue_script(
		'editor_filters_script',
		get_template_directory_uri() . '/assets/js/filters.js',
		array( 'wp-blocks', 'wp-dom-ready', 'wp-edit-post' ),
		wp_get_theme()->get( 'Version' ),
		true
	);
}
add_action( 'enqueue_block_editor_assets', __NAMESPACE__ . '\enqueue_editor_filters_script' );
