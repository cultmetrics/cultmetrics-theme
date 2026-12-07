<?php
/**
 * Enqueue third‑party block override styles.
 *
 * These styles are built into assets/css/blocks using a naming convention where the file
 * name is the block name without its namespace. For example, for a block "cultmetrics/jctest",
 * the function will look for "jctest.css" in the assets/css/blocks folder.
 *
 * @package cultmetrics
 */

namespace WebDevStudios\cultmetrics;

/**
 * Enqueue third‑party block override styles.
 *
 * @return void
 */
function enqueue_third_party_block_overrides() {
	if ( ! is_singular() ) {
		return;
	}

	$debug_block_logging = defined( 'WP_DEBUG' ) && WP_DEBUG && defined( 'CULTMETRICS_DEBUG_BLOCK_STYLE_LOGS' ) && CULTMETRICS_DEBUG_BLOCK_STYLE_LOGS;

	global $post;
	if ( empty( $post->post_content ) ) {
		return;
	}

	$blocks      = parse_blocks( $post->post_content );
	$block_names = array();

	/**
	 * Block namespaces that ship their own styles and must not be treated as third party.
	 *
	 * Child themes or plugins add their namespace here, e.g.
	 * add_filter( 'cultmetrics_first_party_block_namespaces', fn( $ns ) => array_merge( $ns, array( 'acme' ) ) );
	 *
	 * @param string[] $namespaces Namespaces without the trailing slash.
	 */
	$first_party = (array) apply_filters( 'cultmetrics_first_party_block_namespaces', array( 'cultmetrics' ) );
	$first_party = array_map( fn( $ns ) => rtrim( (string) $ns, '/' ) . '/', $first_party );

	$extract_block_names = function ( $blocks, &$block_names ) use ( &$extract_block_names, $first_party ) {
		foreach ( $blocks as $block ) {
			if ( ! empty( $block['blockName'] ) ) {
				// Only process non-core blocks.
				if ( 0 !== strpos( $block['blockName'], 'core/' ) ) {
					$is_first_party = false;
					foreach ( $first_party as $prefix ) {
						if ( 0 === strpos( $block['blockName'], $prefix ) ) {
							$is_first_party = true;
							break;
						}
					}
					if ( ! $is_first_party ) {
						$block_names[] = $block['blockName'];
					}
				}
			}
			if ( ! empty( $block['innerBlocks'] ) ) {
				$extract_block_names( $block['innerBlocks'], $block_names );
			}
		}
	};

	$extract_block_names( $blocks, $block_names );
	$block_names = array_unique( $block_names );

	if ( $debug_block_logging ) {
		error_log( 'Third‑party blocks found: ' . print_r( $block_names, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log, WordPress.PHP.DevelopmentFunctions.error_log_print_r
	}

	foreach ( $block_names as $block_name ) {
		// Convert "namespace/blockname" into just "blockname".
		$parts      = explode( '/', $block_name );
		$file_name  = end( $parts );
		$style_file = get_theme_file_path( '/assets/css/blocks/' . $file_name . '.css' );
		if ( file_exists( $style_file ) ) {
			$handle = 'cultmetrics-' . $file_name . '-style';
			wp_enqueue_style(
				$handle,
				get_theme_file_uri( '/assets/css/blocks/' . $file_name . '.css' ),
				array(),
				filemtime( $style_file )
			);

			if ( $debug_block_logging ) {
				error_log( "Enqueued style for block {$block_name} as {$handle}" ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			}
		} elseif ( $debug_block_logging ) {
				error_log( "No style file found for block {$block_name}; looked for {$style_file}" ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log

		}
	}
}
add_action( 'wp_enqueue_scripts', __NAMESPACE__ . '\enqueue_third_party_block_overrides' );
