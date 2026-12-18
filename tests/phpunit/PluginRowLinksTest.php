<?php

use PHPUnit\Framework\TestCase;

/**
 * The help and review links on the Plugins screen (includes/plugin-row-links.php).
 */
final class PluginRowLinksTest extends TestCase {
	public static function setUpBeforeClass(): void {
		// Minimal stand-ins for the core helpers the filter calls; the shared
		// bootstrap has no admin helpers.
		if ( ! function_exists( 'plugin_basename' ) ) {
			function plugin_basename( $file ) {
				return basename( dirname( $file ) ) . '/' . basename( $file );
			}
		}
		if ( ! function_exists( 'esc_url' ) ) {
			function esc_url( $url ) {
				return htmlspecialchars( (string) $url, ENT_QUOTES );
			}
		}
		if ( ! function_exists( 'esc_html__' ) ) {
			function esc_html__( $text ) {
				return htmlspecialchars( (string) $text, ENT_QUOTES );
			}
		}
	}

	private static function own_file(): string {
		return plugin_basename( dirname( __DIR__, 2 ) . '/bibliography-builder.php' );
	}

	public function test_it_adds_help_and_review_links_to_its_own_row(): void {
		$links = bibliography_builder_plugin_row_meta( array( 'Version 1.25.0' ), self::own_file() );

		$this->assertSame(
			array(
				'Version 1.25.0',
				'<a href="https://wordpress.org/support/plugin/borges-bibliography-builder/">Get help</a>',
				'<a href="https://wordpress.org/support/plugin/borges-bibliography-builder/reviews/#new-post">Leave a review</a>',
			),
			$links
		);
	}

	public function test_other_rows_and_odd_values_are_left_alone(): void {
		$this->assertSame( array( 'Version 2.0' ), bibliography_builder_plugin_row_meta( array( 'Version 2.0' ), 'akismet/akismet.php' ) );
		$this->assertSame( 'not links', bibliography_builder_plugin_row_meta( 'not links', self::own_file() ) );
	}
}
