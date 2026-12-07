<?php
/**
 * Swap template part slugs based on Polylang language.
 *
 * @package cultmetrics
 */

namespace Cultmetrics\Hooks;

/**
 * Check if a template part exists either as a file or a stored template part.
 *
 * @param string $slug Template part slug.
 * @return bool
 */
function template_part_exists( $slug ) {
	$theme   = wp_get_theme();
	$paths   = array(
		trailingslashit( $theme->get_stylesheet_directory() ) . "parts/{$slug}.html",
		trailingslashit( $theme->get_template_directory() ) . "parts/{$slug}.html",
	);
	$exists  = false;

	foreach ( $paths as $path ) {
		if ( file_exists( $path ) ) {
			$exists = true;
			break;
		}
	}

	if ( $exists ) {
		return true;
	}

	if ( function_exists( 'get_block_template' ) ) {
		$template = get_block_template( $theme->get_stylesheet() . '//' . $slug, 'wp_template_part' );
		if ( $template ) {
			return true;
		}
	}

	return false;
}

/**
 * Swap footer template part slug to a language-specific version when available.
 *
 * @param array $parsed_block Parsed block data.
 * @return array
 */
function swap_template_part_slug_for_language( $parsed_block ) {
	if ( empty( $parsed_block['blockName'] ) || 'core/template-part' !== $parsed_block['blockName'] ) {
		return $parsed_block;
	}

	if ( empty( $parsed_block['attrs']['slug'] ) ) {
		return $parsed_block;
	}

	if ( ! function_exists( 'pll_current_language' ) || ! function_exists( 'pll_default_language' ) ) {
		return $parsed_block;
	}

	$slug          = $parsed_block['attrs']['slug'];
	$current_lang  = pll_current_language( 'slug' );
	$default_lang  = pll_default_language( 'slug' );

	if ( ! $current_lang || ! $default_lang || $current_lang === $default_lang ) {
		return $parsed_block;
	}

	$candidate = "{$slug}-{$current_lang}";
	if ( template_part_exists( $candidate ) ) {
		$parsed_block['attrs']['slug'] = $candidate;
	}

	return $parsed_block;
}

add_filter( 'render_block_data', __NAMESPACE__ . '\swap_template_part_slug_for_language' );
