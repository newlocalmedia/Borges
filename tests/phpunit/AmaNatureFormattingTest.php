<?php
/**
 * Rules of the AMA 11 and Nature styles that the golden corpus does not
 * reach: article numbers in place of pages, AMA's unhyphenated initials,
 * and sentence case for web page and preprint titles. The full reviewed
 * output is pinned by CslStyleGoldenTest.
 *
 * @package BibliographyBuilder
 */

use PHPUnit\Framework\TestCase;

final class AmaNatureFormattingTest extends TestCase {

	/**
	 * An online-only article with an article number (CrossRef's
	 * `article-number`, which the editor maps to CSL `number`) and no pages.
	 */
	private const ELOCATOR_ARTICLE = array(
		'id'                    => 'elocator',
		'type'                  => 'article-journal',
		'title'                 => 'Metadata Drift in Institutional Repositories',
		'author'                => array( array( 'family' => 'Green', 'given' => 'Samuel' ) ),
		'container-title'       => 'Nature Communications',
		'container-title-short' => 'Nat. Commun.',
		'volume'                => '12',
		'issue'                 => '4',
		'number'                => 'e12345',
		'issued'                => array( 'date-parts' => array( array( 2021 ) ) ),
	);

	protected function setUp(): void {
		if ( ! class_exists( '\\Seboettg\\CiteProc\\CiteProc' ) ) {
			$this->markTestSkipped( 'citeproc-php is not available.' );
		}
	}

	private static function format_one( array $item, $style_key ) {
		$formatted = bibliography_builder_format_csl_items( array( $item ), $style_key );

		return is_array( $formatted ) ? $formatted[0] : '';
	}

	public function test_an_article_number_stands_in_for_pages() {
		$this->assertStringContainsString( 'Nat Commun. 2021;12(4):e12345.', self::format_one( self::ELOCATOR_ARTICLE, 'ama-11' ) );
		$this->assertStringContainsString( 'Nat. Commun. 12, e12345 (2021).', self::format_one( self::ELOCATOR_ARTICLE, 'nature' ) );
	}

	public function test_pages_win_over_an_article_number() {
		$item         = self::ELOCATOR_ARTICLE;
		$item['page'] = '97-111';

		$this->assertStringContainsString( '2021;12(4):97-111.', self::format_one( $item, 'ama-11' ) );
		$this->assertStringNotContainsString( 'e12345', self::format_one( $item, 'ama-11' ) );
		$this->assertStringContainsString( '12, 97–111 (2021).', self::format_one( $item, 'nature' ) );
	}

	public function test_ama_joins_hyphenated_initials_only_in_the_author_list() {
		$item           = self::ELOCATOR_ARTICLE;
		$item['author'] = array(
			array( 'family' => 'Kim', 'given' => 'Ji-woo' ),
			array( 'family' => 'Dupont', 'given' => 'Jean-Pierre' ),
			array( 'family' => 'Lopez-Diaz', 'given' => 'Ana' ),
		);
		$item['title']  = 'T-Cell Responses in X-Y Chimeras';

		$text = self::format_one( $item, 'ama-11' );

		$this->assertStringStartsWith( 'Kim JW, Dupont JP, Lopez-Diaz A. ', $text );
		$this->assertStringContainsString( 'T-cell responses in X-Y chimeras.', $text );
		// Nature keeps the hyphen, with the periods of its initials.
		$this->assertStringStartsWith( 'Kim, J.-W., Dupont, J.-P. & Lopez-Diaz, A. ', self::format_one( $item, 'nature' ) );
	}

	public function test_web_page_and_preprint_titles_take_sentence_case() {
		$webpage = array(
			'id'              => 'page',
			'type'            => 'webpage',
			'title'           => 'Guide to Persistent Identifiers',
			'container-title' => 'Open Research Alliance',
			'URL'             => 'https://example.org/guides/pids',
			'issued'          => array( 'date-parts' => array( array( 2024, 1, 10 ) ) ),
		);
		$preprint = array(
			'id'        => 'preprint',
			'type'      => 'article',
			'title'     => 'Learning Citation Formats from Examples',
			'publisher' => 'arXiv',
			'DOI'       => '10.48550/arXiv.2401.01234',
			'issued'    => array( 'date-parts' => array( array( 2024 ) ) ),
		);

		foreach ( array( 'ama-11', 'nature' ) as $style_key ) {
			$this->assertStringContainsString( 'Guide to persistent identifiers.', self::format_one( $webpage, $style_key ), $style_key );
			$this->assertStringContainsString( 'Learning citation formats from examples.', self::format_one( $preprint, $style_key ), $style_key );
		}

		// IEEE's `parts` scope is unchanged: its preprint titles keep their case.
		$this->assertStringContainsString( 'Learning Citation Formats from Examples', self::format_one( $preprint, 'ieee' ) );
	}
}
