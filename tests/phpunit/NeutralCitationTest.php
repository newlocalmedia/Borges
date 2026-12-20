<?php
/**
 * A case whose neutral citation opens with its year ("2026 ABCA 409") does
 * not get the year a second time in the notes styles.
 *
 * @package BibliographyBuilder
 */

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class NeutralCitationTest extends TestCase {

	const STURGEON = 'Sturgeon Lake Cree Nation v Alberta (Minister of Indigenous Relations)';

	protected function setUp(): void {
		if ( ! class_exists( '\\Seboettg\\CiteProc\\CiteProc' ) || ! class_exists( 'DOMDocument' ) ) {
			$this->markTestSkipped( 'citeproc-php and DOM are required.' );
		}
	}

	private static function legal_case( $fields = array() ) {
		return array_merge(
			array(
				'type'      => 'legal_case',
				'title'     => self::STURGEON,
				'authority' => 'Court of Appeal of Alberta',
				'number'    => '2026 ABCA 409',
				'issued'    => array( 'date-parts' => array( array( 2026, 12, 14 ) ) ),
			),
			$fields
		);
	}

	private static function render( $item, $style, $layout = 'bibliography', $locator = '' ) {
		$formatted = bibliography_builder_format_csl_items( array( $item ), $style, $layout, array( $locator ) );
		self::assertIsArray( $formatted );

		return $formatted[0];
	}

	public function test_chicago_bibliography_gives_the_year_once() {
		$this->assertSame(
			self::STURGEON . '. 2026 ABCA 409.',
			self::render( self::legal_case(), 'chicago-notes-bibliography' )
		);
	}

	public function test_chicago_note_gives_the_year_once() {
		$this->assertSame(
			self::STURGEON . ', 2026 ABCA 409',
			self::render( self::legal_case(), 'chicago-notes-bibliography', 'citation' )
		);
		$this->assertSame(
			self::STURGEON . ', 2026 ABCA 409, para. 12',
			self::render( self::legal_case(), 'chicago-notes-bibliography', 'citation', 'para. 12' )
		);
	}

	public function test_oscola_gives_the_year_once() {
		$this->assertSame(
			self::STURGEON . ' 2026 ABCA 409',
			self::render( self::legal_case(), 'oscola' )
		);
		$this->assertSame(
			self::STURGEON . ' 2026 ABCA 409 [12]',
			self::render( self::legal_case(), 'oscola', 'citation', '[12]' )
		);
	}

	/**
	 * Other places and forms the repeated year takes.
	 */
	public static function repeatedYearProvider() {
		return array(
			'bracketed year'          => array( array( 'number' => '[2026] UKSC 12' ), '[2026] UKSC 12' ),
			'in the container title'  => array(
				array(
					'container-title' => '2026 ABCA',
					'number'          => '409',
				),
				'2026 ABCA 409',
			),
			'string year in the date' => array(
				array( 'issued' => array( 'date-parts' => array( array( '2026' ) ) ) ),
				'2026 ABCA 409',
			),
		);
	}

	#[DataProvider( 'repeatedYearProvider' )]
	public function test_other_forms_of_the_repeated_year( $fields, $expected ) {
		$this->assertSame(
			self::STURGEON . '. ' . $expected . '.',
			self::render( self::legal_case( $fields ), 'chicago-notes-bibliography' )
		);
	}

	/**
	 * Citations whose year is not already given keep it.
	 */
	public static function keptYearProvider() {
		return array(
			'reporter'                  => array(
				array(
					'container-title' => 'U.S.',
					'number'          => '410',
				),
				'U.S. 410 (2026)',
			),
			'volume-first reporter'     => array( array( 'number' => '410 U.S. 113' ), '410 U.S. 113 (2026)' ),
			'another year'              => array( array( 'number' => '2025 ABCA 409' ), '2025 ABCA 409 (2026)' ),
			'docket number'             => array( array( 'number' => '2026-0412' ), '2026-0412 (2026)' ),
			'year alone'                => array( array( 'number' => '2026' ), '2026 (2026)' ),
			'integer number'            => array( array( 'number' => 12 ), '12 (2026)' ),
			'longer number, same start' => array( array( 'number' => '20261 ABCA 4' ), '20261 ABCA 4 (2026)' ),
			'year later in the number'  => array( array( 'number' => 'ABCA 2026 409' ), 'ABCA 2026 409 (2026)' ),
		);
	}

	#[DataProvider( 'keptYearProvider' )]
	public function test_a_year_not_already_given_is_kept( $fields, $expected ) {
		$this->assertSame(
			self::STURGEON . '. ' . $expected . '.',
			self::render( self::legal_case( $fields ), 'chicago-notes-bibliography' )
		);
		$this->assertSame(
			self::STURGEON . ', ' . $expected,
			self::render( self::legal_case( $fields ), 'chicago-notes-bibliography', 'citation' )
		);
	}

	public function test_an_undated_case_and_another_type_are_unchanged() {
		$undated = self::legal_case();
		unset( $undated['issued'] );

		$this->assertSame(
			self::STURGEON . '. 2026 ABCA 409 (n.d.).',
			self::render( $undated, 'chicago-notes-bibliography' )
		);
		$this->assertSame(
			bibliography_builder_prepare_csl_for_formatter( array( 'type' => 'report' ) + self::legal_case() ),
			array( 'type' => 'report' ) + self::legal_case()
		);
	}

	public function test_a_mark_in_the_stored_csl_is_ignored() {
		$this->assertSame(
			self::STURGEON . '. 410 U.S. 113 (2026).',
			self::render(
				self::legal_case(
					array(
						'number'            => '410 U.S. 113',
						'borges-cited-year' => '1',
					)
				),
				'chicago-notes-bibliography'
			)
		);
	}

	/**
	 * The author-date styles put the year in its own place, where a reader
	 * looks for it from the in-text citation, so they keep it.
	 */
	public function test_author_date_styles_keep_their_year() {
		$this->assertSame(
			self::STURGEON . '. 2026. 2026 ABCA 409.',
			self::render( self::legal_case(), 'chicago-author-date' )
		);
	}

	/**
	 * The save-parity case holds what the formatter renders, so the markup
	 * the JS save() and its PHP port agree on is this text.
	 */
	public function test_the_save_parity_case_holds_the_formatted_text() {
		$cases = json_decode( file_get_contents( dirname( __DIR__ ) . '/fixtures/save-parity/cases.json' ), true )['cases'];
		$case  = array_column( $cases, null, 'name' )['chicago-neutral-citation'];

		foreach ( $case['attributes']['citations'] as $citation ) {
			$this->assertSame(
				$citation['formattedText'],
				self::render( $citation['csl'], $case['attributes']['citationStyle'] )
			);
		}
	}
}
