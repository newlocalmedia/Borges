<?php
/**
 * Help and review links on the Plugins screen.
 *
 * Adds "Get help" (the WordPress.org support forum) and "Leave a review"
 * (the plugin's WordPress.org reviews) to Borges's row on the Plugins
 * screen, after the version and author links core prints. Nothing else
 * in the admin changes, and nothing is stored.
 *
 * @package BibliographyBuilder
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The plugin's WordPress.org support forum.
 */
const BIBLIOGRAPHY_BUILDER_SUPPORT_URL = 'https://wordpress.org/support/plugin/borges-bibliography-builder/';

/**
 * The form for a new review of the plugin on WordPress.org.
 */
const BIBLIOGRAPHY_BUILDER_REVIEW_URL = BIBLIOGRAPHY_BUILDER_SUPPORT_URL . 'reviews/#new-post';

/**
 * Add help and review links to Borges's row on the Plugins screen.
 *
 * Hooked to `plugin_row_meta`, which passes every plugin's row; only
 * Borges's own row changes.
 *
 * @param mixed $links Row meta links; filters can pass any value.
 * @param mixed $file  Plugin file, relative to the plugins directory.
 * @return mixed
 */
function bibliography_builder_plugin_row_meta( $links, $file ) {
	if ( ! is_array( $links )
		|| plugin_basename( dirname( __DIR__ ) . '/bibliography-builder.php' ) !== $file
	) {
		return $links;
	}

	$links[] = sprintf(
		'<a href="%s">%s</a>',
		esc_url( BIBLIOGRAPHY_BUILDER_SUPPORT_URL ),
		esc_html__( 'Get help', 'borges-bibliography-builder' )
	);
	$links[] = sprintf(
		'<a href="%s">%s</a>',
		esc_url( BIBLIOGRAPHY_BUILDER_REVIEW_URL ),
		esc_html__( 'Leave a review', 'borges-bibliography-builder' )
	);

	return $links;
}

add_filter( 'plugin_row_meta', 'bibliography_builder_plugin_row_meta', 10, 2 );
