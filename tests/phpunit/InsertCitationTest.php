<?php
/**
 * Inserting in-text and footnote citations (includes/insert-citation.php):
 * the insert-citation route and the `borges/insert-citation` ability.
 *
 * @package BibliographyBuilder
 */

use PHPUnit\Framework\TestCase;

final class InsertCitationTest extends TestCase {

	const POST_ID = 71;
	const USER_ID = 9;

	protected function setUp(): void {
		bibliography_builder_test_reset_state();

		if ( ! bibliography_builder_can_render_save_markup() ) {
			$this->markTestSkipped( 'intl is required to render save markup.' );
		}
	}

	/**
	 * A CSL book.
	 *
	 * @param string $family Author family name.
	 * @param string $given  Given name.
	 * @param string $title  Title.
	 * @param int    $year   Year.
	 * @return array
	 */
	private static function book( $family, $given, $title, $year ) {
		return array(
			'type'      => 'book',
			'title'     => $title,
			'author'    => array(
				array(
					'family' => $family,
					'given'  => $given,
				),
			),
			'publisher' => 'Harper & Row',
			'issued'    => array( 'date-parts' => array( array( $year ) ) ),
		);
	}

	/**
	 * A serialized bibliography block.
	 *
	 * @param string $style Style key.
	 * @return string
	 */
	private static function bibliography( $style, $id = 'works' ) {
		$attrs = array(
			'bibliographyId' => $id,
			'citationStyle'  => $style,
			'citations'      => array(
				array(
					'id'            => 'works' === $id ? 'illich' : $id . '-illich',
					'csl'           => self::book( 'Illich', 'Ivan', 'Tools for Conviviality', 1973 ),
					'formattedText' => 'Illich, Ivan. Tools for Conviviality. Harper & Row, 1973.',
				),
				array(
					'id'            => 'works' === $id ? 'hart' : $id . '-hart',
					'csl'           => self::book( 'Hart', 'H. L. A.', 'The Concept of Law', 1961 ),
					'formattedText' => 'Hart, H. L. A. The Concept of Law. Harper & Row, 1961.',
				),
			),
		);
		$html  = bibliography_builder_render_save_markup( bibliography_builder_decode_save_attributes( wp_json_encode( $attrs ) ) );

		return bibliography_builder_serialize_bibliography_block( $attrs, $html );
	}

	/**
	 * Set up the post and a user who can edit it.
	 *
	 * @param string $body  Blocks before the bibliography.
	 * @param string $style Style key.
	 * @return string Content.
	 */
	private static function set_up_post( $body, $style = 'chicago-author-date' ) {
		$content = $body . self::bibliography( $style ) . "\n";

		bibliography_builder_test_set_post( self::POST_ID, 'publish', $content );
		bibliography_builder_test_set_current_user( self::USER_ID );
		bibliography_builder_test_grant_cap( self::USER_ID, 'edit_post', self::POST_ID );
		add_filter( 'bibliography_builder_enable_write_routes', '__return_true' );

		return $content;
	}

	private static function paragraph( $html ) {
		return "<!-- wp:paragraph -->\n<p>" . $html . "</p>\n<!-- /wp:paragraph -->\n\n";
	}

	/**
	 * Call the route.
	 *
	 * @param array  $body        JSON body.
	 * @param bool   $dry_run     Dry run.
	 * @param string $citation_id Citation ID.
	 * @return WP_REST_Response|WP_Error
	 */
	private static function insert( $body, $dry_run = false, $citation_id = 'illich' ) {
		$request = new WP_REST_Request( 'POST', '/bibliography/v1/posts/' . self::POST_ID . '/bibliographies/works/citations/' . $citation_id . '/cite' );
		$request->set_query_params(
			array(
				'post_id'     => self::POST_ID,
				'ref'         => 'works',
				'citation_id' => $citation_id,
				'dry_run'     => $dry_run,
			)
		);
		$request->set_header( 'Content-Type', 'application/json' );
		$request->set_body( wp_json_encode( $body ) );

		if ( ! $dry_run ) {
			$request->set_header( 'If-Match', bibliography_builder_post_etag( get_post( self::POST_ID ) ) );
		}

		return bibliography_builder_rest_insert_citation( $request );
	}

	private static function content() {
		return (string) get_post( self::POST_ID )->post_content;
	}

	private static function link( $id, $locator = '' ) {
		return '<a class="bibliography-builder-citation h-cite" href="#ref-' . $id . '" data-bibliography-ref="' . $id . '"'
			. ( '' !== $locator ? ' data-locator="' . $locator . '"' : '' ) . '>';
	}

	public function test_a_dry_run_shows_the_change_and_saves_nothing(): void {
		$content = self::set_up_post( self::paragraph( 'Tools should serve conviviality.' ) );

		$data = self::insert(
			array(
				'anchor'  => 'serve conviviality',
				'locator' => '12',
			),
			true
		)->get_data();

		$this->assertTrue( $data['dryRun'] );
		$this->assertSame( bibliography_builder_post_etag( get_post( self::POST_ID ) ), $data['etag'] );
		$this->assertSame( self::link( 'illich', '12' ) . '(Illich 1973, 12)</a>', $data['changes']['inserted']['html'] );
		$this->assertSame( "\n<p>Tools should serve conviviality.</p>\n", $data['changes']['inserted']['before'] );
		$this->assertSame( "\n<p>Tools should serve conviviality " . self::link( 'illich', '12' ) . "(Illich 1973, 12)</a>.</p>\n", $data['changes']['inserted']['after'] );
		$this->assertSame( 'core/paragraph', $data['changes']['inserted']['blockName'] );
		$this->assertSame( $content, self::content() );
	}

	public function test_a_save_writes_the_cite_link_after_the_anchor(): void {
		$content = self::set_up_post( self::paragraph( 'Tools should serve conviviality.' ) );

		$data = self::insert( array( 'anchor' => 'conviviality' ) )->get_data();

		$this->assertFalse( $data['dryRun'] );
		$this->assertSame(
			str_replace( 'conviviality.', 'conviviality ' . self::link( 'illich' ) . '(Illich 1973)</a>.', $content ),
			self::content()
		);
		$this->assertSame( bibliography_builder_post_etag( get_post( self::POST_ID ) ), $data['etag'] );
	}

	public function test_a_stale_etag_is_refused(): void {
		self::set_up_post( self::paragraph( 'Tools should serve conviviality.' ) );

		$request = new WP_REST_Request( 'POST', '/cite' );
		$request->set_query_params(
			array(
				'post_id'     => self::POST_ID,
				'ref'         => 'works',
				'citation_id' => 'illich',
				'dry_run'     => false,
			)
		);
		$request->set_body_params( array( 'anchor' => 'conviviality' ) );
		$request->set_header( 'If-Match', '"stale"' );

		$this->assertSame( 412, bibliography_builder_rest_insert_citation( $request )->get_error_data()['status'] );
	}

	public function test_before_and_wrap(): void {
		$content = self::set_up_post( self::paragraph( 'As Illich argues, tools shape us.' ) );

		self::insert(
			array(
				'anchor'   => 'As Illich argues',
				'position' => 'wrap',
			)
		);

		$this->assertStringContainsString( '<p>' . self::link( 'illich' ) . 'As Illich argues</a>, tools shape us.</p>', self::content() );

		bibliography_builder_test_set_post( self::POST_ID, 'publish', $content );
		self::insert(
			array(
				'anchor'   => 'tools shape us',
				'position' => 'before',
			),
			false,
			'hart'
		);

		$this->assertStringContainsString( 'As Illich argues, ' . self::link( 'hart' ) . '(Hart 1961)</a> tools shape us.', self::content() );
	}

	public function test_numeric_styles_print_the_entry_number(): void {
		self::set_up_post( self::paragraph( 'Rules are social facts.' ), 'ieee' );

		self::insert(
			array(
				'anchor'  => 'social facts',
				'locator' => '5',
			),
			false,
			'hart'
		);

		$content = self::content();
		$number  = strpos( $content, 'id="ref-hart"' ) < strpos( $content, 'id="ref-illich"' ) ? 1 : 2;

		$this->assertStringContainsString( 'social facts ' . self::link( 'hart', '5' ) . '[' . $number . ', p. 5]</a>.', $content );
	}

	public function test_the_citation_steps_out_of_formatting_but_never_nests_links(): void {
		self::set_up_post( self::paragraph( 'Read <em>Tools for Conviviality</em> and <a href="https://example.com">this page</a>.' ) );

		self::insert( array( 'anchor' => 'Tools for Conviviality' ) );

		$this->assertStringContainsString( '<em>Tools for Conviviality</em> ' . self::link( 'illich' ) . '(Illich 1973)</a> and', self::content() );

		$inside = self::insert(
			array(
				'anchor'   => 'this',
				'position' => 'after',
			)
		);

		$this->assertSame( 'bibliography_builder_insert_inside_link', $inside->get_error_code() );

		$crossing = self::insert(
			array(
				'anchor'   => 'Read Tools',
				'position' => 'wrap',
			)
		);

		$this->assertSame( 'bibliography_builder_insert_wrap_markup', $crossing->get_error_code() );
	}

	public function test_anchors_must_be_unique_or_picked_by_occurrence(): void {
		self::set_up_post( self::paragraph( 'Law is a system.' ) . self::paragraph( 'Law&nbsp;is   a game.' ) );

		$ambiguous = self::insert( array( 'anchor' => 'Law is' ) );

		$this->assertSame( 'bibliography_builder_insert_anchor_ambiguous', $ambiguous->get_error_code() );
		$this->assertSame( 2, $ambiguous->get_error_data()['occurrences'] );

		self::insert(
			array(
				'anchor'     => "Law is\na",
				'occurrence' => 2,
			),
			false,
			'hart'
		);

		$this->assertStringContainsString( '<p>Law is a system.</p>', self::content() );
		$this->assertStringContainsString( '<p>Law&nbsp;is   a ' . self::link( 'hart' ) . '(Hart 1961)</a> game.</p>', self::content() );

		$this->assertSame( 'bibliography_builder_insert_anchor_not_found', self::insert( array( 'anchor' => 'Law is', 'occurrence' => 3 ) )->get_error_code() );
	}

	public function test_a_line_break_reads_as_whitespace(): void {
		self::set_up_post( "<!-- wp:verse -->\n<pre class=\"wp-block-verse\">First line<br>second line.</pre>\n<!-- /wp:verse -->\n\n" );

		self::insert( array( 'anchor' => "First line\nsecond line" ) );

		$this->assertStringContainsString( 'First line<br>second line ' . self::link( 'illich' ) . '(Illich 1973)</a>.', self::content() );
	}

	public function test_only_running_text_is_searched(): void {
		self::set_up_post( "<!-- wp:code -->\n<pre class=\"wp-block-code\"><code>Tools for Conviviality</code></pre>\n<!-- /wp:code -->\n\n" );

		// The title is in the code block and in the bibliography, but neither counts.
		$this->assertSame( 'bibliography_builder_insert_anchor_not_found', self::insert( array( 'anchor' => 'Tools for Conviviality' ) )->get_error_code() );
	}

	public function test_bad_input_is_refused(): void {
		self::set_up_post( self::paragraph( 'Text.' ) );

		$this->assertSame( 'bibliography_builder_insert_invalid_anchor', self::insert( array( 'anchor' => '  ' ) )->get_error_code() );
		$this->assertSame( 'bibliography_builder_insert_invalid_position', self::insert( array( 'anchor' => 'Text', 'position' => 'inside' ) )->get_error_code() );
		$this->assertSame( 'bibliography_builder_insert_footnote_needs_notes_style', self::insert( array( 'anchor' => 'Text', 'placement' => 'footnote' ) )->get_error_code() );
		$this->assertSame( 'bibliography_builder_citation_not_found', self::insert( array( 'anchor' => 'Text' ), false, 'nobody' )->get_error_code() );
	}

	/**
	 * A Chicago notes post with one note citing Hart, or none.
	 *
	 * @param bool $with_note Whether the post already has a note.
	 * @return void
	 */
	private function set_up_notes_post( $with_note ) {
		if ( ! class_exists( '\\Seboettg\\CiteProc\\CiteProc' ) ) {
			$this->markTestSkipped( 'citeproc-php is required.' );
		}

		$marker = '<sup data-fn="fn-1" class="fn"><a href="#fn-1" id="fn-1-link">1</a></sup>';
		$body   = $with_note
			? self::paragraph( 'Rules first. Law is a union of rules.' . $marker ) . "<!-- wp:footnotes /-->\n\n"
			: self::paragraph( 'Rules first. Law is a union of rules.' );

		self::set_up_post( $body, 'chicago-notes-bibliography' );

		if ( $with_note ) {
			update_post_meta(
				self::POST_ID,
				'footnotes',
				wp_slash(
					wp_json_encode(
						array(
							array(
								'content' => self::link( 'hart', '135' ) . 'H. L. A. Hart, <em>The Concept of Law</em> (Harper &amp; Row, 1961), 135</a>.',
								'id'      => 'fn-1',
							),
						),
						JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
					)
				)
			);
		}
	}

	private static function notes() {
		return bibliography_builder_parse_footnotes( bibliography_builder_get_footnotes_meta( self::POST_ID ) );
	}

	public function test_a_footnote_citation_adds_the_marker_the_block_and_the_full_note(): void {
		$this->set_up_notes_post( false );

		$data  = self::insert(
			array(
				'anchor'  => 'Rules first.',
				'locator' => '12',
			)
		)->get_data();
		$notes = self::notes();
		$id    = $data['changes']['note']['id'];

		$this->assertSame( 'footnote', $data['changes']['inserted']['placement'] );
		$this->assertTrue( $data['changes']['footnotesBlockAdded'] );
		$this->assertSame( 1, $data['changes']['note']['number'] );
		$this->assertStringContainsString( 'Rules first.<sup data-fn="' . $id . '" class="fn"><a href="#' . $id . '" id="' . $id . '-link">1</a></sup> Law', self::content() );
		$this->assertStringEndsWith( "<!-- wp:footnotes /-->", self::content() );
		$this->assertCount( 1, $notes );
		$this->assertSame( $id, $notes[0]['id'] );
		$this->assertStringStartsWith( self::link( 'illich', '12' ) . 'Ivan Illich, <em>Tools for Conviviality</em>', $notes[0]['content'] );
		$this->assertStringEndsWith( '12</a>.', $notes[0]['content'] );
		$this->assertSame( $notes[0]['content'], $data['changes']['note']['content'] );

		$update = end( $GLOBALS['bibliography_builder_test_post_updates'] );
		$this->assertArrayHasKey( 'meta_input', $update, 'Content and notes are saved together.' );
	}

	public function test_an_earlier_note_renumbers_the_markers_and_shortens_the_next_note(): void {
		$this->set_up_notes_post( true );

		$data  = self::insert(
			array(
				'anchor'  => 'Rules first.',
				'locator' => '100',
			),
			false,
			'hart'
		)->get_data();
		$notes = self::notes();
		$id    = $data['changes']['note']['id'];

		// The new note comes first, in the text and in the meta.
		$this->assertStringContainsString( '<a href="#' . $id . '" id="' . $id . '-link">1</a>', self::content() );
		$this->assertStringContainsString( '<a href="#fn-1" id="fn-1-link">2</a>', self::content() );
		$this->assertFalse( $data['changes']['footnotesBlockAdded'] );
		$this->assertSame( array( $id, 'fn-1' ), array_column( $notes, 'id' ) );
		$this->assertStringStartsWith( self::link( 'hart', '100' ) . 'H. L. A. Hart, <em>The Concept of Law</em>', $notes[0]['content'] );

		// Hart's old full note is now the second citation, so it is short.
		$this->assertSame( self::link( 'hart', '135' ) . 'Hart, <em>The Concept of Law</em>, 135</a>.', $notes[1]['content'] );
		$this->assertSame( 2, $data['changes']['noteCitations']['updated'] );
	}

	public function test_the_note_filter_keeps_other_notes_as_they_are(): void {
		$this->set_up_notes_post( true );
		add_filter( 'bibliography_builder_update_note_citations', '__return_false' );

		self::insert( array( 'anchor' => 'Rules first.' ), false, 'hart' );
		$notes = self::notes();

		$this->assertStringStartsWith( self::link( 'hart' ) . 'H. L. A. Hart, <em>The Concept of Law</em>', $notes[0]['content'] );
		$this->assertStringContainsString( '(Harper &amp; Row, 1961), 135</a>.', $notes[1]['content'] );
	}

	public function test_a_notes_style_can_still_cite_in_the_text(): void {
		$this->set_up_notes_post( false );

		self::insert(
			array(
				'anchor'    => 'union of rules',
				'placement' => 'text',
			),
			false,
			'hart'
		);

		$this->assertStringContainsString( 'union of rules ' . self::link( 'hart' ) . 'Hart, <em>The Concept of Law</em></a>.', self::content() );
		$this->assertSame( '', bibliography_builder_get_footnotes_meta( self::POST_ID ) );
	}

	public function test_other_bibliographies_notes_are_replanned(): void {
		if ( ! class_exists( '\\Seboettg\\CiteProc\\CiteProc' ) ) {
			$this->markTestSkipped( 'citeproc-php is required.' );
		}

		$marker = static fn( $n ) => '<sup data-fn="fn-' . $n . '" class="fn"><a href="#fn-' . $n . '" id="fn-' . $n . '-link">' . $n . '</a></sup>';
		$body   = self::paragraph( 'Rules first. Law' . $marker( 1 ) . ' again' . $marker( 2 ) ) . "<!-- wp:footnotes /-->\n\n";
		$law    = self::bibliography( 'oscola', 'law' ) . "\n\n";

		self::set_up_post( $law . $body, 'chicago-notes-bibliography' );

		$link = static fn( $locator ) => self::link( 'law-hart', $locator );

		update_post_meta(
			self::POST_ID,
			'footnotes',
			wp_slash(
				wp_json_encode(
					array(
						array(
							'content' => $link( '135' ) . 'HLA Hart, <em>The Concept of Law</em> (Harper &amp; Row 1961) 135</a>.',
							'id'      => 'fn-1',
						),
						array(
							'content' => $link( '140' ) . 'Hart (n 1) 140</a>.',
							'id'      => 'fn-2',
						),
					),
					JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
				)
			)
		);

		$request = new WP_REST_Request( 'POST', '/cite' );
		$request->set_query_params(
			array(
				'post_id'     => self::POST_ID,
				'ref'         => 'works',
				'citation_id' => 'illich',
				'dry_run'     => false,
			)
		);
		$request->set_body_params( array( 'anchor' => 'Rules first.' ) );
		$request->set_header( 'If-Match', bibliography_builder_post_etag( get_post( self::POST_ID ) ) );
		bibliography_builder_rest_insert_citation( $request );

		$notes = array_column( self::notes(), 'content', 'id' );

		// The OSCOLA note moved from 1 to 2, so its back-reference follows.
		$this->assertSame( $link( '140' ) . 'Hart (n 2) 140</a>.', $notes['fn-2'] );
	}

	public function test_the_ability_runs_the_route(): void {
		self::set_up_post( self::paragraph( 'Tools should serve conviviality.' ) );
		bibliography_builder_register_write_abilities();

		$ability = $GLOBALS['bibliography_builder_test_abilities']['borges/insert-citation'];

		$this->assertSame( array( 'post_id', 'citation_id', 'anchor' ), $ability['input_schema']['required'] );
		$this->assertFalse( $ability['meta']['annotations']['destructive'] );

		$preview = bibliography_builder_ability_insert_citation(
			array(
				'post_id'         => self::POST_ID,
				'bibliography_id' => 'works',
				'citation_id'     => 'illich',
				'anchor'          => 'conviviality',
			)
		);

		$this->assertTrue( $preview['dryRun'] );

		bibliography_builder_ability_insert_citation(
			array(
				'post_id'         => self::POST_ID,
				'bibliography_id' => 'works',
				'citation_id'     => 'illich',
				'anchor'          => 'conviviality',
				'dry_run'         => false,
				'etag'            => $preview['etag'],
			)
		);

		$this->assertStringContainsString( 'conviviality ' . self::link( 'illich' ) . '(Illich 1973)</a>.', self::content() );
	}
}
