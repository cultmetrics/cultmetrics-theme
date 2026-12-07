<?php
/**
 * Dynamic theme.json generation with automatic font detection.
 *
 * @package cultmetrics
 */

namespace Cultmetrics;

use RecursiveIteratorIterator;
use RecursiveDirectoryIterator;

/**
 * Get all available font files from a directory.
 *
 * @param string $directory Directory to scan.
 * @return array Array of font files with their metadata.
 */
function scan_font_directory( $directory ) {
	$fonts     = array();
	$theme_dir = get_template_directory();
	$full_path = $theme_dir . '/' . $directory;

	if ( ! is_dir( $full_path ) ) {
		return $fonts;
	}

	$iterator = new RecursiveIteratorIterator(
		new RecursiveDirectoryIterator( $full_path, RecursiveDirectoryIterator::SKIP_DOTS )
	);

	foreach ( $iterator as $file ) {
		if ( $file->isFile() && in_array( $file->getExtension(), array( 'woff', 'woff2', 'ttf', 'otf' ), true ) ) {
			$relative_path = str_replace( $theme_dir . '/', '', $file->getPathname() );

					// Skip if the path contains duplicate directory names (like assets/fonts/assets/fonts).
					if ( preg_match( '/(assets\/fonts\/assets\/fonts|assets\/fonts\/assets\/fonts)/', $relative_path ) ) {
				continue;
			}

			$filename = $file->getBasename( '.' . $file->getExtension() );

			// Parse font metadata from filename.
			$font_metadata = parse_font_filename( $filename );

			// Create a unique key for this font variant.
			$variant_key = $font_metadata['family'] . '-' . $font_metadata['weight'] . '-' . $font_metadata['style'];

			// Only add if we haven't seen this variant before, or if this is from build/ and we've only seen it in assets/.
			if ( ! isset( $fonts[ $variant_key ] ) ||
				( strpos( $relative_path, 'build/' ) === 0 && strpos( $fonts[ $variant_key ]['path'], 'assets/' ) === 0 ) ) {
				$fonts[ $variant_key ] = array(
					'path'      => $relative_path,
					'filename'  => $filename,
					'extension' => $file->getExtension(),
					'family'    => $font_metadata['family'],
					'weight'    => $font_metadata['weight'],
					'style'     => $font_metadata['style'],
				);
			}
		}
	}

	return array_values( $fonts );
}

/**
 * Parse font metadata from filename.
 *
 * @param string $filename Font filename.
 * @return array Font metadata.
 */
function parse_font_filename( $filename ) {
	// Default values.
	$metadata = array(
		'family' => 'Unknown',
		'weight' => '400',
		'style'  => 'normal',
	);

	// Common font family patterns.
	$family_patterns = array(
		'inter'        => 'Inter',
		'oxygen'       => 'Oxygen',
		'roboto-mono'  => 'Roboto Mono',
		'roboto'       => 'Roboto',
		'open-sans'    => 'Open Sans',
		'lato'         => 'Lato',
		'poppins'      => 'Poppins',
		'montserrat'   => 'Montserrat',
		'raleway'      => 'Raleway',
		'playfair'     => 'Playfair Display',
		'source-sans'  => 'Source Sans Pro',
		'noto-sans'    => 'Noto Sans',
		'nunito'       => 'Nunito',
		'merriweather' => 'Merriweather',
		'ubuntu'       => 'Ubuntu',
		'oswald'       => 'Oswald',
	);

	// Common weight patterns with exact matches.
	$weight_patterns = array(
		'-100'       => '100',
		'-200'       => '200',
		'-300'       => '300',
		'-regular'   => '400',
		'-normal'    => '400',
		'-400'       => '400',
		'-500'       => '500',
		'-600'       => '600',
		'-700'       => '700',
		'-800'       => '800',
		'-900'       => '900',
		'thin'       => '100',
		'extralight' => '200',
		'light'      => '300',
		'regular'    => '400',
		'medium'     => '500',
		'semibold'   => '600',
		'bold'       => '700',
		'extrabold'  => '800',
		'black'      => '900',
	);

	// Common style patterns.
	$style_patterns = array(
		'italic'  => 'italic',
		'oblique' => 'oblique',
	);

	$lowercase_filename = strtolower( $filename );

	// Detect font family - use the longest matching pattern.
	$matched_family = '';
	$longest_match  = 0;
	foreach ( $family_patterns as $pattern => $family ) {
		if ( strpos( $lowercase_filename, $pattern ) !== false && strlen( $pattern ) > $longest_match ) {
			$matched_family = $family;
			$longest_match  = strlen( $pattern );
		}
	}
	if ( $matched_family ) {
		$metadata['family'] = $matched_family;
	}

	// If no family detected, try to extract from filename.
	if ( 'Unknown' === $metadata['family'] ) {
		$parts = preg_split( '/[-_\s]+/', $filename );
		if ( ! empty( $parts[0] ) ) {
			$metadata['family'] = ucwords( str_replace( '-', ' ', $parts[0] ) );
		}
	}

	// Detect font weight - use exact matches.
	foreach ( $weight_patterns as $pattern => $weight ) {
		if ( strpos( $lowercase_filename, $pattern ) !== false ) {
			$metadata['weight'] = $weight;
			break;
		}
	}

	// Detect font style.
	foreach ( $style_patterns as $pattern => $style ) {
		if ( strpos( $lowercase_filename, $pattern ) !== false ) {
			$metadata['style'] = $style;
			break;
		}
	}

	return $metadata;
}

/**
 * Group fonts by family.
 *
 * @param array $fonts Array of font files.
 * @return array Fonts grouped by family.
 */
function group_fonts_by_family( $fonts ) {
	$grouped = array();

	foreach ( $fonts as $font ) {
		$family = $font['family'];

		if ( ! isset( $grouped[ $family ] ) ) {
			$grouped[ $family ] = array(
				'name'       => $family,
				'slug'       => get_font_slug( $family ),
				'fontFamily' => $family . ', sans-serif',
				'fontFace'   => array(),
			);
		}

		$grouped[ $family ]['fontFace'][] = array(
			'fontFamily' => $family,
			'fontStyle'  => $font['style'],
			'fontWeight' => $font['weight'],
			'src'        => array( "file:./{$font['path']}" ),
		);
	}

	return $grouped;
}

/**
 * Map font family to standardized slug.
 *
 * @param string $family Font family name.
 * @return string Standardized slug.
 */
function get_font_slug( $family ) {
	$slug_mapping = array(
		'Oxygen'           => 'body',
		'Inter'            => 'headline',
		'Roboto Mono'      => 'mono',
		'Open Sans'        => 'body',
		'Lato'             => 'body',
		'Poppins'          => 'headline',
		'Montserrat'       => 'headline',
		'Raleway'          => 'headline',
		'Playfair Display' => 'headline',
		'Roboto'           => 'body',
	);

	return $slug_mapping[ $family ] ?? sanitize_title( $family );
}

/**
 * Filter theme.json data to include dynamically detected fonts.
 *
 * @param \WP_Theme_JSON_Data $theme_json_data Theme JSON data object.
 * @return \WP_Theme_JSON_Data Modified theme JSON data.
 */
function filter_theme_json_data( $theme_json_data ) {
	// Get the current theme.json content.
	$theme_json = $theme_json_data->get_data();

	// Scan for fonts in the theme assets directory.
	$all_fonts = scan_font_directory( 'assets/fonts' );

	// Remove duplicates (build fonts take precedence).
	$unique_fonts = array();
	$seen_paths   = array();

	foreach ( $all_fonts as $font ) {
		$key = $font['family'] . '-' . $font['weight'] . '-' . $font['style'];
		if ( ! isset( $seen_paths[ $key ] ) ) {
			$unique_fonts[]     = $font;
			$seen_paths[ $key ] = true;
		}
	}

	// Group fonts by family.
	$font_families = group_fonts_by_family( $unique_fonts );

	// Ensure typography settings exist.
	if ( ! isset( $theme_json['settings']['typography'] ) ) {
		$theme_json['settings']['typography'] = array();
	}

	// Update or add font families.
	if ( ! empty( $font_families ) ) {
		$theme_json['settings']['typography']['fontFamilies'] = array_values( $font_families );
	}

	$GLOBALS['cultmetrics_theme_json_fonts'] = $theme_json['settings']['typography']['fontFamilies'] ?? array();

	// Create new theme JSON data object with updated content.
	$updated_theme_json = new \WP_Theme_JSON_Data( $theme_json );

	return $updated_theme_json;
}

/**
 * Initialize dynamic theme.json functionality.
 */
function init_dynamic_theme_json() {
	// Hook into theme.json data filter.
	add_filter( 'wp_theme_json_data_theme', __NAMESPACE__ . '\filter_theme_json_data' );
	add_filter( 'wp_theme_json_data_theme', __NAMESPACE__ . '\merge_child_theme_json_data', 20 );

	// Add debug logging if WP_DEBUG is enabled and we're on the CULTMETRICS Settings page.
	if ( defined( 'WP_DEBUG' ) && WP_DEBUG && is_admin() ) {
		// Use 'in_admin_footer' instead of 'admin_notices' to show at bottom.
		add_action(
			'in_admin_footer',
			function () {
				$screen = get_current_screen();
				if ( $screen && 'tools_page_cultmetrics-settings' === $screen->id ) {
					debug_font_detection();
				}
			}
		);
	}
}
add_action( 'init', __NAMESPACE__ . '\init_dynamic_theme_json' );

/**
 * Merge data from a child theme.json into the generated theme.json.
 *
 * @param \WP_Theme_JSON_Data $theme_json_data Theme JSON data object.
 * @return \WP_Theme_JSON_Data Theme JSON data with child overrides merged.
 */
function merge_child_theme_json_data( $theme_json_data ) {
	$theme_json = $theme_json_data->get_data();
	$child_path = get_stylesheet_directory() . '/theme.json';
	$parent_path = get_template_directory() . '/theme.json';

	if ( ! is_child_theme() || ! file_exists( $child_path ) ) {
		return $theme_json_data;
	}

	$child_json = json_decode( file_get_contents( $child_path ), true );
	if ( ! is_array( $child_json ) ) {
		return $theme_json_data;
	}

	$logs = array();

	$parent_json = array();
	if ( file_exists( $parent_path ) ) {
		$parent_json = json_decode( file_get_contents( $parent_path ), true );
		if ( ! is_array( $parent_json ) ) {
			$parent_json = array();
		}
	}

	$parent_palette = $parent_json['settings']['color']['palette'] ?? array();
	if ( ! is_array( $parent_palette ) ) {
		$parent_palette = array();
	}

	if ( empty( $theme_json['settings']['color']['palette'] ) && ! empty( $parent_palette ) ) {
		$theme_json['settings'] = $theme_json['settings'] ?? array();
		$theme_json['settings']['color'] = $theme_json['settings']['color'] ?? array();
		$theme_json['settings']['color']['palette'] = array_values( $parent_palette );
		$logs[] = 'Restored parent color palette (child had none).';
	}

	/**
	 * Merge typography font families.
	 */
	$child_fonts = $child_json['settings']['typography']['fontFamilies'] ?? array();
	if ( is_array( $child_fonts ) && ! empty( $child_fonts ) ) {
		$theme_json['settings'] = $theme_json['settings'] ?? array();
		if ( ! is_array( $theme_json['settings'] ) ) {
			$theme_json['settings'] = array();
		}

		$theme_json['settings']['typography'] = $theme_json['settings']['typography'] ?? array();
		if ( ! is_array( $theme_json['settings']['typography'] ) ) {
			$theme_json['settings']['typography'] = array();
		}

		$existing_fonts = $theme_json['settings']['typography']['fontFamilies'] ?? array();
		if ( ! is_array( $existing_fonts ) ) {
			$existing_fonts = array();
		}

		$existing_slugs = array_filter(
			array_map(
				static function ( $entry ) {
					return isset( $entry['slug'] ) ? (string) $entry['slug'] : '';
				},
				$existing_fonts
			)
		);

		$added = 0;
		foreach ( $child_fonts as $font_family ) {
			$slug = $font_family['slug'] ?? '';
			if ( ! is_string( $slug ) ) {
				continue;
			}

			$slug = trim( $slug );
			if ( '' === $slug || in_array( $slug, $existing_slugs, true ) ) {
				continue;
			}

			$existing_fonts[] = $font_family;
			$existing_slugs[] = $slug;
			++$added;
		}

		if ( $added > 0 ) {
			$theme_json['settings']['typography']['fontFamilies'] = array_values( $existing_fonts );
			$logs[] = sprintf( 'Merged %d child font families (%s).', $added, implode( ',', $existing_slugs ) );
		}
	}

	/**
	 * Merge color palette entries.
	 */
	$child_palette = $child_json['settings']['color']['palette'] ?? array();
	if ( is_array( $child_palette ) && ! empty( $child_palette ) ) {
		$theme_json['settings']['color'] = $theme_json['settings']['color'] ?? array();
		if ( ! is_array( $theme_json['settings']['color'] ) ) {
			$theme_json['settings']['color'] = array();
		}

		$theme_json['settings']['color']['palette'] = $theme_json['settings']['color']['palette'] ?? array();
		if ( ! is_array( $theme_json['settings']['color']['palette'] ) ) {
			$theme_json['settings']['color']['palette'] = array();
		}

		$existing_palette = $theme_json['settings']['color']['palette'];
		$existing_palette_slugs = array_filter(
			array_map(
				static function ( $entry ) {
					return isset( $entry['slug'] ) ? (string) $entry['slug'] : '';
				},
				$existing_palette
			)
		);

		$added_palette = 0;
		foreach ( $child_palette as $color_entry ) {
			$slug = $color_entry['slug'] ?? '';
			if ( ! is_string( $slug ) ) {
				continue;
			}

			$slug = trim( $slug );
			if ( '' === $slug || in_array( $slug, $existing_palette_slugs, true ) ) {
				continue;
			}

			$existing_palette[] = $color_entry;
			$existing_palette_slugs[] = $slug;
			++$added_palette;
		}

		if ( $added_palette > 0 ) {
			$theme_json['settings']['color']['palette'] = array_values( $existing_palette );
			$logs[] = sprintf( 'Merged %d child palette entries (%s).', $added_palette, implode( ',', $existing_palette_slugs ) );
		}
	}

	$theme_json['settings']['color']['palette'] = array_values(
		array_filter(
			$theme_json['settings']['color']['palette'] ?? array(),
			static function ( $entry ) {
				$slug = $entry['slug'] ?? '';
				return is_string( $slug ) && '' !== trim( $slug );
			}
		)
	);

	/**
	 * Merge styles overrides.
	 */
	if ( ! empty( $child_json['styles'] ) && is_array( $child_json['styles'] ) ) {
		$prior_styles = $theme_json['styles'] ?? array();
		$theme_json['styles'] = array_replace_recursive( $prior_styles, $child_json['styles'] );
		$logs[]           = 'Merged child styles overrides.';
	}

	$theme_json['settings']['typography']['fontFamilies'] = array_values(
		array_filter(
			$theme_json['settings']['typography']['fontFamilies'] ?? array(),
			static function ( $entry ) {
				$slug = $entry['slug'] ?? '';
				return is_string( $slug ) && '' !== trim( $slug );
			}
		)
	);

	debug_child_theme_json_merge( $logs, $theme_json );

	$GLOBALS['cultmetrics_theme_json_fonts'] = $theme_json['settings']['typography']['fontFamilies'] ?? array();

	return new \WP_Theme_JSON_Data( $theme_json );
}

	/**
	 * Log merged child theme.json data when debugging.
	 *
 * @param string[] $messages Messages describing the merge actions.
 * @param array    $theme_json The merged theme.json payload.
 */
function debug_child_theme_json_merge( $messages, $theme_json ) {
	if ( ! defined( 'WP_DEBUG' ) || ! WP_DEBUG ) {
		return;
	}

	if ( ! defined( 'CULTMETRICS_DEBUG_THEME_JSON_MERGE' ) || ! CULTMETRICS_DEBUG_THEME_JSON_MERGE ) {
		return;
	}

	$payload = array(
		'styles_typography' => $theme_json['styles']['typography'] ?? null,
		'styles_heading'    => $theme_json['styles']['elements']['heading'] ?? null,
		'styles_paragraph'  => $theme_json['styles']['elements']['paragraph'] ?? null,
		'font_slugs'        => array_map(
			static function ( $entry ) {
				return isset( $entry['slug'] ) ? (string) $entry['slug'] : '';
			},
			$theme_json['settings']['typography']['fontFamilies'] ?? array()
		),
		'palette_slugs'     => array_map(
			static function ( $entry ) {
				return isset( $entry['slug'] ) ? (string) $entry['slug'] : '';
			},
			$theme_json['settings']['color']['palette'] ?? array()
		),
	);

	foreach ( $messages as $message ) {
		error_log( "[Child Theme Merge] {$message}" );
	}

	error_log( sprintf( '[Child Theme Merge] Payload: %s', wp_json_encode( $payload ) ) );
}

/**
 * Debug function to log detected fonts in development.
 */
function debug_font_detection() {
	if ( ! defined( 'WP_DEBUG' ) || ! WP_DEBUG || ! is_admin() ) {
		return;
	}

	$screen = get_current_screen();
	if ( ! $screen || 'tools_page_cultmetrics-settings' !== $screen->id ) {
		return;
	}

	$theme_json_fonts = $GLOBALS['cultmetrics_theme_json_fonts'] ?? null;
	$font_families    = array();
	$total_variants   = 0;
	$source_label     = '';

	if ( is_array( $theme_json_fonts ) && ! empty( $theme_json_fonts ) ) {
		$source_label = __( 'Merged theme.json (active theme + child overrides)', 'cultmetrics' );
		foreach ( $theme_json_fonts as $entry ) {
			if ( ! is_array( $entry ) ) {
				continue;
			}

			$label = $entry['name'] ?? $entry['fontFamily'] ?? $entry['slug'] ?? '';
			if ( ! is_string( $label ) || '' === trim( $label ) ) {
				$label = 'Unknown';
			}

			$font_families[ $label ] = $entry;

			if ( isset( $entry['fontFace'] ) && is_array( $entry['fontFace'] ) ) {
				$total_variants += count( $entry['fontFace'] );
			}
		}
	} else {
		$source_label = __( 'Parent theme assets scan (fallback)', 'cultmetrics' );
		$all_fonts     = scan_font_directory( 'assets/fonts' );
		$font_families = group_fonts_by_family( $all_fonts );
		foreach ( $font_families as $config ) {
			if ( isset( $config['fontFace'] ) && is_array( $config['fontFace'] ) ) {
				$total_variants += count( $config['fontFace'] );
			}
		}
	}

	?>
	<div class="notice notice-info is-dismissible" style="margin: 2em 0 1em;">
		<h3 style="margin-top: 1em;"><?php esc_html_e( 'Font Detection Debug', 'cultmetrics' ); ?></h3>
		<p>
			<strong><?php esc_html_e( 'Theme.json font families:', 'cultmetrics' ); ?></strong> <?php echo count( $font_families ); ?><br>
			<strong><?php esc_html_e( 'Font files referenced:', 'cultmetrics' ); ?></strong> <?php echo (int) $total_variants; ?>
		</p>
		<p>
			<strong><?php esc_html_e( 'Source:', 'cultmetrics' ); ?></strong> <?php echo esc_html( $source_label ); ?>
		</p>
		<?php if ( ! empty( $font_families ) ) : ?>
			<p><strong><?php esc_html_e( 'Font families detected:', 'cultmetrics' ); ?></strong></p>
			<ul style="margin-left: 1.5em; margin-bottom: 1em;">
			<?php foreach ( $font_families as $family => $config ) : ?>
				<li>
					<?php echo esc_html( $family ); ?>: <?php echo count( $config['fontFace'] ?? array() ); ?> <?php esc_html_e( 'variants', 'cultmetrics' ); ?>
					<?php if ( ! empty( $config['fontFace'] ) && is_array( $config['fontFace'] ) ) : ?>
						<ul style="margin-left: 1.5em;">
							<?php foreach ( $config['fontFace'] as $face ) : ?>
								<li><?php echo esc_html( "{$face['fontWeight']} {$face['fontStyle']}: {$face['src'][0]}" ); ?></li>
							<?php endforeach; ?>
						</ul>
					<?php else : ?>
						<em><?php esc_html_e( 'No fontFace entries found.', 'cultmetrics' ); ?></em>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
			</ul>
		<?php else : ?>
			<p><em><?php esc_html_e( 'No font families detected.', 'cultmetrics' ); ?></em></p>
		<?php endif; ?>
	</div>
	<?php
}
