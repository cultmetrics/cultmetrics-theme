<?php
/**
 * Title: Default footer
 * Slug: cultmetrics/footer
 * Categories: footers
 * Block Types: core/template-part/footer
 *
 * @package cultmetrics
 */

// Determine whether to display site logo or site title.
$wds_site_info = has_custom_logo() ? '<!-- wp:site-logo {"width":200} /-->' : '<!-- wp:site-title {"textColor":"white"} /--><!-- wp:site-tagline /-->';

// Generate the copyright information.
$wds_copyright_info = esc_html__( 'Copyright &copy; ', 'cultmetrics' ) . esc_attr( gmdate( 'Y' ) );
?>

<!-- wp:group {"tagName":"footer","metadata":{"name":"Footer"},"style":{"spacing":{"padding":{"top":"var:preset|spacing|30","bottom":"var:preset|spacing|30"}}},"className":"alignfull","layout":{"type":"constrained"}} -->
<footer class="wp-block-group alignfull" style="padding-top:var(--wp--preset--spacing--30);padding-bottom:var(--wp--preset--spacing--30)">

	<!-- wp:columns {"style":{"spacing":{"padding":{"top":"var:preset|spacing|30","bottom":"var:preset|spacing|30"},"blockGap":{"top":"0"}}}} -->
	<div class="wp-block-columns alignwide" style="padding-top:var(--wp--preset--spacing--30);padding-bottom:var(--wp--preset--spacing--30)">

		<!-- wp:column {"width":"66.66%"} -->
		<div class="wp-block-column alignwide " style="flex-basis:66.66%">

			<?php echo wp_kses_post( $wds_site_info ); ?>

			<!-- wp:paragraph {"style":{"elements":{"link":{"color":{"text":"#f78766"}}}},"textColor":"white"} -->
			<p class="has-white-color has-text-color has-link-color"><?php echo wp_kses_post( $wds_copyright_info ); ?></p>
			<!-- /wp:paragraph -->

		</div>
		<!-- /wp:column -->

		<!-- wp:column {"width":"33.33%"} -->
		<div class="wp-block-column" style="flex-basis:33.33%">
		</div>
		<!-- /wp:column -->

	</div>
	<!-- /wp:columns -->

</footer>
<!-- /wp:group -->
