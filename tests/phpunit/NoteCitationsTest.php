<?php
/**
 * Note citations on the server (includes/note-citations.php): the PHP port of
 * the editor's note planning, held to the same fixtures as the JS
 * (tests/fixtures/note-citations/cases.json), and its use by the read model,
 * the validation report, the write routes, and the bulk routes.
 *
 * @package BibliographyBuilder
 */

use PHPUnit\Framework\TestCase;

final class NoteCitationsTest extends TestCase {

	const POST_ID = 61;
	const USER_ID = 9;

	protected function setUp(): void {
		bibliography_builder_test_reset_state();
	}

	/**
	 * Fixture cases as data-provider rows.
	 *
	 * @return array<string, array{0: array}>
	 */
	public static function parity_cases(): array {
		$cases = json_decode( (string) file_get_contents( dirname( __DIR__ ) . '/fixtures/note-citations/cases.json' ), true );
		$rows  = array();

		foreach ( $cases as $case ) {
			$rows[ $case['id'] ] = array( $case );
		}

		return $rows;
	}

	/**
	 * Post content for a fixture case.
	 *
	 * @param array $test_case Fixture case.
	 * @return string
	 */
	private static function case_content( $test_case ) {
		$content = '';

		foreach ( $test_case['paragraphs'] as $paragraph ) {
			$content .= "<!-- wp:paragraph -->\n<p>" . $paragraph . "</p>\n<!-- /wp:paragraph -->\n\n";
		}

		foreach ( $test_case['bibliographies'] as $attrs ) {
			$content .= '<!-- wp:bibliography-builder/bibliography ' . wp_json_encode( $attrs ) . " /-->\n\n";
		}

		return $content;
	}

	#[\PHPUnit\Framework\Attributes\DataProvider( 'parity_cases' )]
	public function test_the_plan_matches_the_editor( array $test_case ): void {
		$content = self::case_content( $test_case );
		$csl     = array();

		foreach ( $test_case['bibliographies'] as $bibliography ) {
			foreach ( $bibliography['citations'] as $citation ) {
				$csl[ $citation['id'] ] = $citation['csl'];
			}
		}

		$full_notes = array();

		foreach ( $test_case['fullNotes'] as $note ) {
			$full_notes[ bibliography_builder_full_note_key( $note['style'], $csl[ $note['ref'] ], $note['locator'] ) ] = $note['text'];
		}

		$plan = bibliography_builder_plan_note_citation_updates(
			array(
				'content'         => $content,
				'bibliographies'  => bibliography_builder_note_bibliographies_in_content( $content ),
				'index'           => $test_case['index'],
				'footnotes'       => $test_case['footnotes'],
				'includeReworded' => ! empty( $test_case['includeReworded'] ),
				'fullNotes'       => $full_notes,
			)
		);

		$this->assertSame( $test_case['expected']['footnotes'], $plan['footnotes'] );
		$this->assertSame(
			$test_case['expected']['counts'],
			array_intersect_key( $plan['counts'], $test_case['expected']['counts'] )
		);
	}

	public function test_positions_follow_the_editor(): void {
		$note = static fn( $id, $refs, $only = true ) => array(
			'id'            => $id,
			'citations'     => array_map( static fn( $ref ) => array( 'ref' => $ref ), $refs ),
			'onlyCitations' => $only,
		);
		$positions = bibliography_builder_note_positions(
			array(
				$note( 'a', array( 'hart' ) ),
				$note( 'b', array( 'hart' ) ),
				$note( 'c', array( 'hart', 'williams' ), false ),
				$note( 'd', array( 'williams' ) ),
				$note( 'e', array( 'williams' ) ),
			),
			static fn( $ref ) => 'hart' === $ref
		);

		$this->assertSame(
			array(
				array( 1, 'hart', 'first', 1 ),
				array( 2, 'hart', 'ibid', 1 ),
				array( 3, 'hart', 'ibid', 1 ),
				array( 3, 'williams', 'first', 3 ),
				// After a note with words of its own.
				array( 4, 'williams', 'subsequent', 3 ),
				// Williams's bibliography does not use ibid.
				array( 5, 'williams', 'subsequent', 3 ),
			),
			array_map(
				static fn( $p ) => array( $p['note'], $p['ref'], $p['position'], $p['firstNote'] ),
				$positions
			)
		);
	}

	public function test_locators_print_in_the_style_form(): void {
		$this->assertSame( 'p. 12', bibliography_builder_format_locator( '12', 'apa-7' ) );
		$this->assertSame( 'pp. 3–5', bibliography_builder_format_locator( 'pp. 3–5', 'apa-7' ) );
		$this->assertSame( '12', bibliography_builder_format_locator( 'p. 12', 'chicago-notes-bibliography' ) );
		$this->assertSame( 'chap. 3', bibliography_builder_format_locator( 'chap. 3', 'apa-7' ) );
		$this->assertSame( 'xiv', bibliography_builder_format_locator( 'xiv', 'mla-9' ) );
		$this->assertSame( 'p. xiv', bibliography_builder_format_locator( 'xiv', 'harvard' ) );
		$this->assertSame( 'Ibid.', bibliography_builder_ibid_text( '' ) );
		$this->assertSame( 'Ibid., 40', bibliography_builder_ibid_text( 'p. 40' ) );
	}

	public function test_footnote_order_and_links_are_read_like_the_editor(): void {
		$content = '<p>One<sup data-fn="b" class="fn"><a href="#b">1</a></sup> two<sup class="fn" data-fn=\'a\'>2</sup> again<sup data-fn="b">3</sup></p>';

		$this->assertSame( array( 'b', 'a' ), bibliography_builder_footnote_order( $content ) );
		$this->assertNull( bibliography_builder_parse_footnotes( null ) );
		$this->assertSame( array(), bibliography_builder_parse_footnotes( '' ) );
		$this->assertSame(
			array(
				array(
					'id'      => 'x',
					'content' => '',
				),
			),
			bibliography_builder_parse_footnotes( '[{"id":"x"},{"content":"no id"},3]' )
		);

		$links = bibliography_builder_find_citation_links(
			'See <a href="#other">other</a> <A DATA-LOCATOR="12 &amp; 14" class="h-cite bibliography-builder-citation" data-bibliography-ref="r1" title="a > b">Hart&nbsp;<em>Law</em></A>.'
		);

		$this->assertCount( 1, $links );
		$this->assertSame( 'r1', $links[0]['ref'] );
		$this->assertSame( '12 & 14', $links[0]['locator'] );
		$this->assertSame( 'Hart Law', $links[0]['text'] );
		$this->assertSame(
			'<a class="x" data-locator="5">',
			bibliography_builder_set_locator_on_tag( '<a class="x" data-locator="3">', '5' )
		);
		$this->assertSame(
			'<a class="x" data-locator="a &amp; &quot;b&quot;">',
			bibliography_builder_set_locator_on_tag( '<a class="x">', 'a & "b"' )
		);
	}

	/**
	 * A Chicago post whose two notes cite one book, set up for the routes.
	 *
	 * @return string The post content.
	 */
	private function set_up_notes_post() {
		if ( ! bibliography_builder_can_render_save_markup() || ! class_exists( '\\Seboettg\\CiteProc\\CiteProc' ) ) {
			$this->markTestSkipped( 'intl and citeproc-php are required.' );
		}

		$attrs = array(
			'bibliographyId' => 'notes',
			'citationStyle'  => 'chicago-notes-bibliography',
			'citations'      => array(
				array(
					'id'            => 'hart',
					'csl'           => array(
						'type'      => 'book',
						'title'     => 'The Concept of Law',
						'author'    => array(
							array(
								'family' => 'Hart',
								'given'  => 'H. L. A.',
							),
						),
						'publisher' => 'Clarendon Press',
						'issued'    => array( 'date-parts' => array( array( 1961 ) ) ),
					),
					'formattedText' => 'Hart, H. L. A. The Concept of Law. Clarendon Press, 1961.',
				),
			),
		);
		$html    = bibliography_builder_render_save_markup( bibliography_builder_decode_save_attributes( wp_json_encode( $attrs ) ) );
		$content = "<!-- wp:paragraph -->\n<p>One<sup data-fn=\"fn-1\" class=\"fn\"><a href=\"#fn-1\" id=\"fn-1-link\">1</a></sup> two<sup data-fn=\"fn-2\" class=\"fn\"><a href=\"#fn-2\" id=\"fn-2-link\">2</a></sup></p>\n<!-- /wp:paragraph -->\n\n"
			. bibliography_builder_serialize_bibliography_block( $attrs, $html ) . "\n";
		$link    = static fn( $locator ) => '<a class="bibliography-builder-citation h-cite" href="#ref-hart" data-bibliography-ref="hart" data-locator="' . $locator . '">';

		bibliography_builder_test_set_post( self::POST_ID, 'publish', $content );
		bibliography_builder_test_set_parsed_blocks( $content, ( new WP_Block_Parser() )->parse( $content ) );
		bibliography_builder_test_set_current_user( self::USER_ID );
		bibliography_builder_test_grant_cap( self::USER_ID, 'edit_post', self::POST_ID );
		bibliography_builder_test_grant_cap( self::USER_ID, 'edit_others_posts', 0 );
		add_filter( 'bibliography_builder_enable_write_routes', '__return_true' );

		update_post_meta(
			self::POST_ID,
			'footnotes',
			wp_slash(
				wp_json_encode(
				array(
					array(
						'content' => $link( '135' ) . 'Hart, <em>The Concept of Law</em>, 135</a>.',
						'id'      => 'fn-1',
					),
					array(
						'content' => 'As ' . $link( '140' ) . 'Hart, <em>The Concept of Law</em>, 140</a> says.',
						'id'      => 'fn-2',
					),
				),
				JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
				)
			)
		);

		return $content;
	}

	private static function reformat_request( $style, $dry_run ) {
		$request = new WP_REST_Request( 'POST', '/bibliography/v1/posts/' . self::POST_ID . '/bibliographies/notes/reformat' );
		$request->set_query_params(
			array(
				'post_id' => self::POST_ID,
				'ref'     => 'notes',
				'dry_run' => $dry_run,
			)
		);
		$request->set_body_params( array( 'style' => $style ) );

		if ( ! $dry_run ) {
			$request->set_header( 'If-Match', bibliography_builder_post_etag( get_post( self::POST_ID ) ) );
		}

		return $request;
	}

	private static function notes() {
		return array_column( bibliography_builder_parse_footnotes( bibliography_builder_get_footnotes_meta( self::POST_ID ) ), 'content', 'id' );
	}

	public function test_the_read_model_counts_note_citations_and_validate_reports_stale_ones(): void {
		$this->set_up_notes_post();

		$records = bibliography_builder_get_bibliographies_for_post( get_post( self::POST_ID ) );

		$this->assertSame( 2, $records[0]['noteCitationCount'] );
		$this->assertFalse( $records[0]['noteIbid'] );

		$report = bibliography_builder_get_validation_report( self::POST_ID, 0, 'index' );

		// Note 1 holds the short note where the full note belongs.
		$this->assertSame( 2, $report['noteCitations']['total'] );
		$this->assertSame( 1, $report['noteCitations']['stale'] );
		$this->assertTrue( $report['valid'] );
		$this->assertSame(
			array( 'note_citation_out_of_date' ),
			array_column( $report['entries'][0]['issues'], 'code' )
		);
		$this->assertStringContainsString( 'note 1', $report['entries'][0]['issues'][0]['message'] );
	}

	public function test_reformat_rewrites_generated_notes_in_the_same_save(): void {
		$this->set_up_notes_post();
		$before = self::notes();
		$etag   = bibliography_builder_post_etag( get_post( self::POST_ID ) );

		$preview = bibliography_builder_rest_reformat_bibliography( self::reformat_request( 'oscola', true ) )->get_data();

		$this->assertSame( 2, $preview['changes']['noteCitations']['updated'] );
		$this->assertSame( $before, self::notes(), 'A dry run writes nothing.' );

		$data  = bibliography_builder_rest_reformat_bibliography( self::reformat_request( 'oscola', false ) )->get_data();
		$notes = self::notes();

		$this->assertStringStartsWith( '<a class="bibliography-builder-citation h-cite" href="#ref-hart" data-bibliography-ref="hart" data-locator="135">HLA Hart, <em>The Concept of Law</em>', $notes['fn-1'] );
		$this->assertStringEndsWith( ' 135</a>.', $notes['fn-1'] );
		$this->assertSame( 'As <a class="bibliography-builder-citation h-cite" href="#ref-hart" data-bibliography-ref="hart" data-locator="140">Hart (n 1) 140</a> says.', $notes['fn-2'] );

		$update = end( $GLOBALS['bibliography_builder_test_post_updates'] );

		$this->assertArrayHasKey( 'meta_input', $update, 'Content and notes are saved together.' );
		$this->assertNotSame( $etag, $data['etag'] );
		$this->assertSame( bibliography_builder_post_etag( get_post( self::POST_ID ) ), $data['etag'] );

		// Back to Chicago: the OSCOLA notes count as generated, so they change back.
		bibliography_builder_rest_reformat_bibliography( self::reformat_request( 'chicago-notes-bibliography', false ) );
		$this->assertSame( $before['fn-2'], self::notes()['fn-2'] );
		$this->assertStringContainsString( 'H. L. A. Hart, <em>The Concept of Law</em>', self::notes()['fn-1'] );
	}

	public function test_the_etag_covers_footnotes_only_when_there_are_some(): void {
		bibliography_builder_test_set_post( self::POST_ID, 'publish', 'Body' );

		$this->assertSame( '"' . sha1( 'Body' ) . '"', bibliography_builder_post_etag( get_post( self::POST_ID ) ) );

		update_post_meta( self::POST_ID, 'footnotes', wp_slash( '[{"id":"a","content":"x"}]' ) );

		$this->assertNotSame( '"' . sha1( 'Body' ) . '"', bibliography_builder_post_etag( get_post( self::POST_ID ) ) );
	}

	public function test_a_filter_keeps_notes_as_they_are(): void {
		$this->set_up_notes_post();
		$before = self::notes();

		add_filter( 'bibliography_builder_update_note_citations', '__return_false' );

		$data = bibliography_builder_rest_reformat_bibliography( self::reformat_request( 'oscola', false ) )->get_data();

		$this->assertArrayNotHasKey( 'noteCitations', $data['changes'] );
		$this->assertSame( $before, self::notes() );
	}

	public function test_a_settings_change_to_ibid_rewrites_the_next_note(): void {
		$this->set_up_notes_post();

		// Make note 1 the full note first, so only ibid changes note 2.
		bibliography_builder_rest_reformat_bibliography( self::reformat_request( 'chicago-notes-bibliography', false ) );

		$notes = self::notes();
		$this->assertSame( 'As <a class="bibliography-builder-citation h-cite" href="#ref-hart" data-bibliography-ref="hart" data-locator="140">Hart, <em>The Concept of Law</em>, 140</a> says.', $notes['fn-2'] );

		$request = new WP_REST_Request( 'PATCH', '/bibliography/v1/posts/' . self::POST_ID . '/bibliographies/notes' );
		$request->set_query_params(
			array(
				'post_id' => self::POST_ID,
				'ref'     => 'notes',
				'dry_run' => false,
			)
		);
		$request->set_body_params( array( 'noteIbid' => true ) );
		$request->set_header( 'If-Match', bibliography_builder_post_etag( get_post( self::POST_ID ) ) );

		$data = bibliography_builder_rest_update_bibliography_settings( $request )->get_data();

		$this->assertSame( 1, $data['changes']['noteCitations']['updated'] );
		$this->assertSame( 'As <a class="bibliography-builder-citation h-cite" href="#ref-hart" data-bibliography-ref="hart" data-locator="140">Ibid., 140</a> says.', self::notes()['fn-2'] );
	}

	public function test_bulk_reformat_saves_notes_with_the_content(): void {
		$this->set_up_notes_post();

		$preview = bibliography_builder_bulk_reformat_post( self::POST_ID, 'oscola', true );

		$this->assertSame( 'preview', $preview['status'] );
		$this->assertSame( 2, $preview['bibliographies'][0]['changes']['noteCitations']['updated'] );

		$result = bibliography_builder_bulk_reformat_post( self::POST_ID, 'oscola', false, $preview['etag'] );

		$this->assertSame( 'changed', $result['status'] );
		$this->assertStringContainsString( 'Hart (n 1) 140', self::notes()['fn-2'] );
		$this->assertSame( bibliography_builder_post_etag( get_post( self::POST_ID ) ), $result['etag'] );
	}

	public function test_repoint_moves_only_mapped_citation_links(): void {
		$html = '<a href="#ref-a">plain</a> <a class="bibliography-builder-citation h-cite" href="#ref-b" data-bibliography-ref="b">B</a> <a class="bibliography-builder-citation h-cite" href="#ref-c" data-bibliography-ref="c">C</a>';

		$this->assertSame(
			'<a href="#ref-a">plain</a> <a class="bibliography-builder-citation h-cite" href="#ref-a" data-bibliography-ref="a">B</a> <a class="bibliography-builder-citation h-cite" href="#ref-c" data-bibliography-ref="c">C</a>',
			bibliography_builder_repoint_citation_links( $html, array( 'b' => 'a' ) )
		);
		$this->assertSame( $html, bibliography_builder_repoint_citation_links( $html, array() ) );
	}

	public function test_bulk_deduplicate_points_note_and_text_citations_at_the_kept_copy(): void {
		if ( ! bibliography_builder_can_render_save_markup() || ! class_exists( '\\Seboettg\\CiteProc\\CiteProc' ) ) {
			$this->markTestSkipped( 'intl and citeproc-php are required.' );
		}

		$hart  = array(
			'type'      => 'book',
			'title'     => 'The Concept of Law',
			'author'    => array(
				array(
					'family' => 'Hart',
					'given'  => 'H. L. A.',
				),
			),
			'publisher' => 'Clarendon Press',
			'issued'    => array( 'date-parts' => array( array( 1961 ) ) ),
		);
		$attrs = array(
			'bibliographyId' => 'notes',
			'citationStyle'  => 'chicago-notes-bibliography',
			'citations'      => array(
				array(
					'id'            => 'hart',
					'csl'           => $hart,
					'formattedText' => 'Hart, H. L. A. The Concept of Law. Clarendon Press, 1961.',
				),
				array(
					'id'            => 'hart-copy',
					'csl'           => $hart,
					'formattedText' => 'Hart, H. L. A. The Concept of Law. Clarendon Press, 1961.',
				),
			),
		);
		$link    = static fn( $ref, $locator ) => '<a class="bibliography-builder-citation h-cite" href="#ref-' . $ref . '" data-bibliography-ref="' . $ref . '" data-locator="' . $locator . '">';
		$html    = bibliography_builder_render_save_markup( bibliography_builder_decode_save_attributes( wp_json_encode( $attrs ) ) );
		$content = "<!-- wp:paragraph -->\n<p>One<sup data-fn=\"fn-1\" class=\"fn\"><a href=\"#fn-1\" id=\"fn-1-link\">1</a></sup> two<sup data-fn=\"fn-2\" class=\"fn\"><a href=\"#fn-2\" id=\"fn-2-link\">2</a></sup> " . $link( 'hart-copy', '9' ) . "(Hart 9)</a></p>\n<!-- /wp:paragraph -->\n\n"
			. bibliography_builder_serialize_bibliography_block( $attrs, $html ) . "\n";

		bibliography_builder_test_set_post( self::POST_ID, 'publish', $content );
		bibliography_builder_test_set_parsed_blocks( $content, ( new WP_Block_Parser() )->parse( $content ) );
		bibliography_builder_test_set_current_user( self::USER_ID );
		bibliography_builder_test_grant_cap( self::USER_ID, 'edit_post', self::POST_ID );
		bibliography_builder_test_grant_cap( self::USER_ID, 'edit_others_posts', 0 );
		add_filter( 'bibliography_builder_enable_write_routes', '__return_true' );
		update_post_meta(
			self::POST_ID,
			'footnotes',
			wp_slash(
				(string) wp_json_encode(
					array(
						array(
							'id'      => 'fn-1',
							'content' => $link( 'hart', '135' ) . 'Hart, <em>The Concept of Law</em>, 135</a>.',
						),
						array(
							'id'      => 'fn-2',
							'content' => 'As ' . $link( 'hart-copy', '140' ) . 'Hart, <em>The Concept of Law</em>, 140</a> says.',
						),
					),
					JSON_UNESCAPED_SLASHES
				)
			)
		);

		$preview = bibliography_builder_bulk_deduplicate_post( self::POST_ID, true );
		$result  = bibliography_builder_bulk_deduplicate_post( self::POST_ID, false, $preview['etag'] );

		$this->assertSame( 'changed', $result['status'] );
		$this->assertSame( 'hart', $result['bibliographies'][0]['changes']['removed'][0]['duplicateOf'] );
		$this->assertSame( 0, $result['bibliographies'][0]['changes']['noteCitations']['missing'] );
		$this->assertSame( 'As ' . $link( 'hart', '140' ) . 'Hart, <em>The Concept of Law</em>, 140</a> says.', self::notes()['fn-2'] );
		$this->assertStringStartsWith( $link( 'hart', '135' ) . 'H. L. A. Hart, <em>The Concept of Law</em>', self::notes()['fn-1'] );

		$saved = (string) get_post( self::POST_ID )->post_content;
		$this->assertStringContainsString( $link( 'hart', '9' ) . '(Hart 9)</a>', $saved );
		$this->assertStringNotContainsString( 'data-bibliography-ref="hart-copy"', $saved );
	}

	public function test_an_edit_updates_notes_written_from_the_old_fields(): void {
		$this->set_up_notes_post();

		// Both notes now hold generated text: the full note, then the short one.
		bibliography_builder_rest_reformat_bibliography( self::reformat_request( 'chicago-notes-bibliography', false ) );
		$this->assertStringContainsString( '>Hart, <em>The Concept of Law</em>, 140</a>', self::notes()['fn-2'] );

		$request = new WP_REST_Request( 'PATCH', '/bibliography/v1/posts/' . self::POST_ID . '/bibliographies/notes/citations/hart' );
		$request->set_query_params(
			array(
				'post_id'     => self::POST_ID,
				'ref'         => 'notes',
				'citation_id' => 'hart',
				'dry_run'     => false,
			)
		);
		$request->set_body(
			(string) wp_json_encode(
				array(
					'author' => array(
						array(
							'family' => 'Dworkin',
							'given'  => 'Ronald',
						),
					),
				)
			)
		);
		$request->set_header( 'If-Match', bibliography_builder_post_etag( get_post( self::POST_ID ) ) );

		$data = bibliography_builder_rest_update_citation( $request )->get_data();

		$this->assertSame( 0, $data['changes']['noteCitations']['reworded'] );
		$this->assertSame( 2, $data['changes']['noteCitations']['updated'] );
		$this->assertStringContainsString( '>Dworkin, <em>The Concept of Law</em>, 140</a>', self::notes()['fn-2'] );
	}

	public function test_bulk_deduplicate_repoints_all_digit_citation_ids(): void {
		if ( ! bibliography_builder_can_render_save_markup() || ! class_exists( '\\Seboettg\\CiteProc\\CiteProc' ) ) {
			$this->markTestSkipped( 'intl and citeproc-php are required.' );
		}

		$csl   = array(
			'type'   => 'book',
			'title'  => 'The Concept of Law',
			'author' => array(
				array(
					'family' => 'Hart',
					'given'  => 'H. L. A.',
				),
			),
			'issued' => array( 'date-parts' => array( array( 1961 ) ) ),
		);
		$attrs = array(
			'bibliographyId' => 'digits',
			'citationStyle'  => 'chicago-notes-bibliography',
			'citations'      => array(
				array(
					'id'            => '41',
					'csl'           => $csl,
					'formattedText' => 'Hart, H. L. A. The Concept of Law. 1961.',
				),
				array(
					'id'            => '42',
					'csl'           => $csl,
					'formattedText' => 'Hart, H. L. A. The Concept of Law. 1961.',
				),
			),
		);
		$link    = static fn( $ref ) => '<a class="bibliography-builder-citation h-cite" href="#ref-' . $ref . '" data-bibliography-ref="' . $ref . '">';
		$html    = bibliography_builder_render_save_markup( bibliography_builder_decode_save_attributes( wp_json_encode( $attrs ) ) );
		$content = "<!-- wp:paragraph -->\n<p>" . $link( '42' ) . '(Hart)</a> ' . $link( '0' ) . "(other)</a></p>\n<!-- /wp:paragraph -->\n\n"
			. bibliography_builder_serialize_bibliography_block( $attrs, $html ) . "\n";

		bibliography_builder_test_set_post( self::POST_ID, 'publish', $content );
		bibliography_builder_test_set_parsed_blocks( $content, ( new WP_Block_Parser() )->parse( $content ) );
		bibliography_builder_test_set_current_user( self::USER_ID );
		bibliography_builder_test_grant_cap( self::USER_ID, 'edit_post', self::POST_ID );
		add_filter( 'bibliography_builder_enable_write_routes', '__return_true' );

		$preview = bibliography_builder_bulk_deduplicate_post( self::POST_ID, true );
		bibliography_builder_bulk_deduplicate_post( self::POST_ID, false, $preview['etag'] );

		$saved = (string) get_post( self::POST_ID )->post_content;
		$this->assertStringContainsString( $link( '41' ) . '(Hart)</a>', $saved );
		$this->assertStringContainsString( $link( '0' ) . '(other)</a>', $saved );
	}
}
