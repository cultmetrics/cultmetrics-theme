<?php
/**
 * Title: Primary Category
 * Slug: cultmetrics/primary-category
 * Categories: posts
 * Block Types: custom/primary-category
 * Inserter: false
 *
 * @package cultmetrics
 */

$cultmetrics_category = get_the_category();

if ( $cultmetrics_category ) {
	// Initialize variables.
	$cultmetrics_category_display = '';
	$cultmetrics_category_link    = '';

	// Get primary category if available.
	if ( class_exists( 'WPSEO_Primary_Term' ) ) {
		$cultmetrics_primary_term = new WPSEO_Primary_Term( 'category', get_the_id() );
		$cultmetrics_primary_term = $cultmetrics_primary_term->get_primary_term();
		$cultmetrics_term         = get_term( $cultmetrics_primary_term );

		// Check if primary term exists.
		if ( ! is_wp_error( $cultmetrics_term ) ) {
			$cultmetrics_category_display = $cultmetrics_term->name;
			$cultmetrics_category_link    = get_category_link( $cultmetrics_term->term_id );
		}
	}

	// If primary term not found, use the first category.
	if ( empty( $cultmetrics_category_display ) && isset( $category[0] ) ) {
		$cultmetrics_category_display = $category[0]->name;
		$cultmetrics_category_link    = get_category_link( $category[0]->term_id );
	}

	// Display category if available.
	if ( ! empty( $cultmetrics_category_display ) ) {
		?>
		<h2 class="wp-block-heading has-large-font-size" style="padding-top: var(--wp--preset--spacing--20); padding-bottom: var(--wp--preset--spacing--20);">
			More <a href="<?php echo esc_url( $cultmetrics_category_link ); ?>"><?php echo esc_html( $cultmetrics_category_display ); ?></a>
		</h2>
		<?php
	}
}
