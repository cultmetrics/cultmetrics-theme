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
 * Normalize a theme.json preset list.
 *
 * WP_Theme_JSON_Data::get_data() returns presets keyed by origin
 * ( e.g. array( 'theme' => array( ... ) ) ) while theme.json files hold
 * flat lists. Always work on the flat list.
 *
 * @param mixed $preset Preset value from theme.json data.
 * @return array Flat list of preset entries.
 */
function flatten_theme_json_preset( $preset ) {
	if ( ! is_array( $preset ) ) {
		return array();
	}

	if ( isset( $preset['theme'] ) && is_array( $preset['theme'] ) ) {
		return array_values( $preset['theme'] );
	}

	return array_values( array_filter( $preset, 'is_array' ) );
}

/**
 * Merge preset lists by slug. Later lists override earlier entries with the
 * same slug; entries without a slug are dropped.
 *
 * @param array ...$lists Flat preset lists, lowest priority first.
 * @return array Merged flat preset list.
 */
function merge_theme_json_presets_by_slug( array ...$lists ) {
	$merged = array();

	foreach ( $lists as $list ) {
		foreach ( $list as $entry ) {
			if ( ! is_array( $entry ) ) {
				continue;
			}

			$slug = isset( $entry['slug'] ) && is_string( $entry['slug'] ) ? trim( $entry['slug'] ) : '';
			if ( '' === $slug ) {
				continue;
			}

			$merged[ $slug ] = $entry;
		}
	}

	return array_values( $merged );
}

/**
 * Filter theme.json data to include dynamically detected fonts.
 *
 * @param \WP_Theme_JSON_Data $theme_json_data Theme JSON data object.
 * @return \WP_Theme_JSON_Data Modified theme JSON data.
 */
function filter_theme_json_data( $theme_json_data ) {
	// Scan for fonts in the parent theme assets directory.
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

	$font_families = array_values( group_fonts_by_family( $unique_fonts ) );

	if ( empty( $font_families ) ) {
		$current = $theme_json_data->get_data();

		$GLOBALS['cultmetrics_theme_json_fonts'] = flatten_theme_json_preset( $current['settings']['typography']['fontFamilies'] ?? array() );

		return $theme_json_data;
	}

	$GLOBALS['cultmetrics_theme_json_fonts'] = $font_families;

	// update_with() merges a theme.json-shaped array and keeps presets keyed
	// by origin, which a plain `new WP_Theme_JSON_Data( get_data() )` breaks.
	return $theme_json_data->update_with(
		array(
			'version'  => 3,
			'settings' => array(
				'typography' => array(
					'fontFamilies' => $font_families,
				),
			),
		)
	);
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
 * Make a child theme.json additive for fonts and colors.
 *
 * Core hands `wp_theme_json_data_theme` the child theme.json only and merges
 * the parent underneath afterwards. Presets of the same origin replace each
 * other in that merge, so a child palette or font list would wipe the
 * parent's. Rebuild the child's presets as parent + child (child wins on an
 * equal slug) so a child only has to declare what it adds or changes.
 * Styles need no help: core deep-merges child styles over the parent's.
 *
 * @param \WP_Theme_JSON_Data $theme_json_data Theme JSON data object.
 * @return \WP_Theme_JSON_Data Theme JSON data with parent presets merged in.
 */
function merge_child_theme_json_data( $theme_json_data ) {
	if ( ! is_child_theme() ) {
		return $theme_json_data;
	}

	$child_path  = get_stylesheet_directory() . '/theme.json';
	$parent_path = get_template_directory() . '/theme.json';

	if ( ! file_exists( $child_path ) ) {
		return $theme_json_data;
	}

	$child_json = json_decode( (string) file_get_contents( $child_path ), true );
	if ( ! is_array( $child_json ) ) {
		return $theme_json_data;
	}

	$parent_json = file_exists( $parent_path ) ? json_decode( (string) file_get_contents( $parent_path ), true ) : array();
	if ( ! is_array( $parent_json ) ) {
		$parent_json = array();
	}

	$current = $theme_json_data->get_data();

	$fonts = merge_theme_json_presets_by_slug(
		flatten_theme_json_preset( $parent_json['settings']['typography']['fontFamilies'] ?? array() ),
		flatten_theme_json_preset( $current['settings']['typography']['fontFamilies'] ?? array() ),
		flatten_theme_json_preset( $child_json['settings']['typography']['fontFamilies'] ?? array() )
	);

	$palette = merge_theme_json_presets_by_slug(
		flatten_theme_json_preset( $parent_json['settings']['color']['palette'] ?? array() ),
		flatten_theme_json_preset( $current['settings']['color']['palette'] ?? array() )
	);

	$settings = array();
	$logs     = array();

	if ( ! empty( $fonts ) ) {
		$settings['typography'] = array( 'fontFamilies' => $fonts );
		$logs[]                 = sprintf( 'Font families: %s.', implode( ',', array_column( $fonts, 'slug' ) ) );
	}

	if ( ! empty( $palette ) ) {
		$settings['color'] = array( 'palette' => $palette );
		$logs[]            = sprintf( 'Palette: %s.', implode( ',', array_column( $palette, 'slug' ) ) );
	}

	$GLOBALS['cultmetrics_theme_json_fonts'] = $fonts;

	if ( empty( $settings ) ) {
		return $theme_json_data;
	}

	$updated = $theme_json_data->update_with(
		array(
			'version'  => 3,
			'settings' => $settings,
		)
	);

	debug_child_theme_json_merge( $logs, $updated->get_data() );

	return $updated;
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
			flatten_theme_json_preset( $theme_json['settings']['typography']['fontFamilies'] ?? array() )
		),
		'palette_slugs'     => array_map(
			static function ( $entry ) {
				return isset( $entry['slug'] ) ? (string) $entry['slug'] : '';
			},
			flatten_theme_json_preset( $theme_json['settings']['color']['palette'] ?? array() )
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
