<?php
/**
 * CSL-JSON round trips through the PHP sanitizer.
 *
 * `tests/fixtures/csl-round-trip/stored.json` holds the CSL-JSON the editor
 * stores for every file in the reference-manager corpus; Jest
 * (`src/lib/csl-json-round-trip.test.js`) keeps it current and checks the
 * editor's own export and re-import. Here every stored record goes through
 * `bibliography_builder_validate_and_sanitize_csl_item()`, which the write
 * routes, abilities, and WP-CLI apply to the CSL-JSON they receive, and must
 * come back unchanged: same fields, same values, same key order. So a
 * bibliography exported from the editor and written back through the REST
 * API, or read back from it, loses nothing.
 *
 * @package BibliographyBuilder
 */

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CslRoundTripTest extends TestCase {

	/**
	 * Every stored record, keyed by its file and position.
	 *
	 * @return array<string, array{0: array}>
	 */
	public static function stored_records() {
		$path  = dirname( __DIR__ ) . '/fixtures/csl-round-trip/stored.json';
		$files = json_decode( (string) file_get_contents( $path ), true );
		$cases = array();

		foreach ( $files as $file ) {
			foreach ( $file['records'] as $index => $record ) {
				$cases[ $file['file'] . ' #' . $index ] = array( $record );
			}
		}

		return $cases;
	}

	public function test_fixture_covers_the_corpus() {
		$this->assertGreaterThanOrEqual( 180, count( self::stored_records() ) );
	}

	/**
	 * @param array $record Stored CSL-JSON record.
	 */
	#[DataProvider( 'stored_records' )]
	public function test_php_sanitizer_keeps_a_stored_record_unchanged( $record ) {
		$sanitized = bibliography_builder_validate_and_sanitize_csl_item( $record );

		$this->assertIsArray( $sanitized );
		$this->assertSame(
			wp_json_encode( $record, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ),
			wp_json_encode( $sanitized, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES )
		);
	}
}
