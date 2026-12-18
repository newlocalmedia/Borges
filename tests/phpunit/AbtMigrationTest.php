<?php

use PHPUnit\Framework\TestCase;

/**
 * The read-only REST field that hands Academic Blogger's Toolkit references
 * to the editor (includes/abt-migration.php).
 */
final class AbtMigrationTest extends TestCase {
	public static function setUpBeforeClass(): void {
		// The shared bootstrap has no post meta; this file's tests set it.
		if ( ! function_exists( 'get_post_meta' ) ) {
			function get_post_meta( $post_id, $key = '', $single = false ) {
				return $GLOBALS['bibliography_builder_test_abt_meta'][ $post_id ][ $key ] ?? '';
			}
		}
	}

	protected function setUp(): void {
		$GLOBALS['bibliography_builder_test_abt_meta']     = array();
		$GLOBALS['bibliography_builder_test_current_user_id'] = 1;
		$GLOBALS['bibliography_builder_test_user_caps']       = array( 1 => array( 'edit_post' => array( 5 => true ) ) );
	}

	private function meta( string $key, $value ): void {
		$GLOBALS['bibliography_builder_test_abt_meta'][5][ $key ] = wp_json_encode( $value );
	}

	public function test_it_reads_the_current_format(): void {
		$this->meta(
			'_abt_state',
			array(
				'references' => array( array( 'id' => 'a', 'title' => 'One' ) ),
				'style'      => array( 'kind' => 'predefined', 'value' => 'apa', 'label' => 'APA' ),
			)
		);

		$this->assertSame(
			array(
				'references' => array( array( 'id' => 'a', 'title' => 'One' ) ),
				'style'      => 'apa',
			),
			bibliography_builder_rest_abt_field( array( 'id' => 5 ) )
		);
	}

	public function test_it_reads_the_legacy_format_and_keeps_ids(): void {
		$this->meta(
			'_abt-reflist-state',
			array(
				'CSL'   => array( 'x1' => array( 'title' => 'Old' ) ),
				'cache' => array( 'style' => 'ieee' ),
			)
		);

		$this->assertSame(
			array(
				'references' => array( array( 'id' => 'x1', 'title' => 'Old' ) ),
				'style'      => 'ieee',
			),
			bibliography_builder_get_abt_references( 5 )
		);
	}

	public function test_it_is_null_without_data_or_without_edit_rights(): void {
		$this->assertNull( bibliography_builder_rest_abt_field( array( 'id' => 5 ) ) );

		$this->meta( '_abt_state', array( 'references' => array(), 'style' => 'apa' ) );
		$this->assertNull( bibliography_builder_get_abt_references( 5 ) );

		$this->meta( '_abt_state', array( 'references' => array( array( 'id' => 'a' ) ) ) );
		$GLOBALS['bibliography_builder_test_user_caps'] = array();
		$this->assertNull( bibliography_builder_rest_abt_field( array( 'id' => 5 ) ) );
	}
}
