<?php
/**
 * Insert an in-text or footnote citation into a post's text (1.27.0).
 *
 * The write routes change bibliography blocks; in-text citations live in the
 * post's own paragraphs, as the "Cite" rich-text format saves them
 * (src/formats/citation.js). Until this route, an agent had to hand-write
 * that link markup. `POST …/bibliographies/{ref}/citations/{citation_id}/cite`
 * and the `borges/insert-citation` ability write it instead, exactly as the
 * editor would:
 *
 * - The place is named by text, not by offsets: `anchor` is a run of the
 *   post's text as a reader sees it (tags and entities do not count, and
 *   runs of whitespace match any whitespace), and the citation goes
 *   `after` it, `before` it, or `wrap`s it (the anchor's words become the
 *   link, as when the editor's Cite is used on selected text). An anchor
 *   that occurs more than once needs `occurrence`, so nothing is guessed.
 * - Only the text of blocks that hold running text is searched (paragraphs,
 *   headings, list items, and a few more; filter
 *   `bibliography_builder_citable_block_names`). Bibliography blocks, the
 *   Footnotes block, and classic content outside any block are skipped.
 * - `placement: "text"` inserts the style's short form (the link text
 *   Update citations recognises); numeric styles print the entry's place in
 *   the bibliography, which inserting a citation never changes.
 * - `placement: "footnote"` (Chicago Notes-Bibliography and OSCOLA) inserts a
 *   core footnote marker, a Footnotes block at the end of the post when
 *   there is none, and a note holding the citation in the form its position
 *   calls for: the full note the first time, then the short form, OSCOLA's
 *   "(n X)", or "Ibid." (the PHP port of the editor's note planning,
 *   includes/note-citations.php). Later markers are renumbered and the new
 *   note takes its place in the `footnotes` meta, as core's footnote sync
 *   would do.
 *
 * Like every write route it is a dry run unless `dry_run=false`, needs
 * `If-Match`, and saves content and notes in one wp_update_post().
 *
 * @package BibliographyBuilder
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Inline tags a citation steps out of when it is placed at their edge, so a
 * citation after "<em>Tools</em>" is not italic and one after a link is not
 * inside it.
 */
const BIBLIOGRAPHY_BUILDER_INSERT_INLINE_TAGS = 'a|abbr|b|cite|code|em|i|kbd|mark|q|s|small|span|strong|sub|sup|u';

/**
 * Longest anchor text accepted, in characters.
 */
const BIBLIOGRAPHY_BUILDER_INSERT_MAX_ANCHOR = 1000;

/**
 * The blocks whose own text a citation can be inserted into.
 *
 * @since 1.27.0
 *
 * @return string[] Block names.
 */
function bibliography_builder_citable_block_names() {
	$names = array(
		'core/paragraph',
		'core/heading',
		'core/list-item',
		'core/quote',
		'core/pullquote',
		'core/verse',
		'core/table',
		'core/details',
	);

	/**
	 * Filters the blocks the insert-citation route searches for its anchor
	 * text. Only a block's own HTML is searched, not its inner blocks.
	 *
	 * @since 1.27.0
	 *
	 * @param string[] $names Block names, with their namespace.
	 */
	$filtered = apply_filters( 'bibliography_builder_citable_block_names', $names );

	return is_array( $filtered ) ? array_values( array_filter( $filtered, 'is_string' ) ) : $names;
}

/**
 * The stretches of post content that are a citable block's own HTML.
 *
 * Block delimiters are read with the grammar the bibliography locator uses
 * (includes/block-locator.php). The HTML between two delimiters belongs to
 * the innermost open block; a block's inner blocks are their own regions.
 *
 * @since 1.27.0
 *
 * @param string $content Post content.
 * @return array<int, array{start: int, end: int, blockName: string}>|WP_Error
 *     Regions in document order, byte offsets, `end` exclusive.
 */
function bibliography_builder_insert_text_regions( $content ) {
	$allowed = array_flip( bibliography_builder_citable_block_names() );
	$stack   = array();
	$regions = array();
	$offset  = 0;

	$pattern = BIBLIOGRAPHY_BUILDER_BLOCK_DELIMITER_PATTERN;

	while ( 1 === preg_match( $pattern, $content, $match, PREG_OFFSET_CAPTURE, $offset ) ) {
		$start = $match[0][1];
		$owner = end( $stack );

		if ( false !== $owner && isset( $allowed[ $owner ] ) && $start > $offset ) {
			$regions[] = array(
				'start'     => $offset,
				'end'       => $start,
				'blockName' => $owner,
			);
		}

		$offset    = $start + strlen( $match[0][0] );
		$namespace = -1 !== $match['namespace'][1] ? $match['namespace'][0] : 'core/';
		$name      = $namespace . $match['name'][0];

		if ( isset( $match['closer'] ) && -1 !== $match['closer'][1] ) {
			if ( array_pop( $stack ) !== $name ) {
				return new WP_Error(
					'bibliography_builder_block_structure',
					__( 'The post content has an unmatched block delimiter.', 'borges-bibliography-builder' ),
					array( 'status' => 409 )
				);
			}
		} elseif ( ! isset( $match['void'] ) || -1 === $match['void'][1] ) {
			$stack[] = $name;
		}
	}

	if ( array() !== $stack ) {
		return new WP_Error(
			'bibliography_builder_block_structure',
			__( 'The post content has a block that is never closed.', 'borges-bibliography-builder' ),
			array( 'status' => 409 )
		);
	}

	return $regions;
}

/**
 * A region's text as a reader sees it, one entry per character, each with
 * the byte range of HTML it came from. Tags add no characters, entities
 * decode, and a run of whitespace is one space.
 *
 * @since 1.27.0
 *
 * @param string $content Post content.
 * @param int    $start   Region start.
 * @param int    $end     Region end.
 * @return list<array{char: string, start: int, end: int}>
 */
function bibliography_builder_insert_region_chars( $content, $start, $end ) {
	$html = substr( $content, $start, $end - $start );

	/**
	 * Characters so far.
	 *
	 * @var list<array{char: string, start: int, end: int}> $chars
	 */
	$chars = array();
	$parts = preg_split(
		'/(<(?:[^>"\']|"[^"]*"|\'[^\']*\')*>)/',
		$html,
		-1,
		PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_OFFSET_CAPTURE
	);

	foreach ( false === $parts ? array() : $parts as $part ) {
		list( $text, $at ) = $part;

		// A line break reads as whitespace, so an anchor can span it.
		if ( 1 === preg_match( '/^<br\b/i', $text ) ) {
			$from = $start + $at;
			$last = count( $chars ) - 1;

			if ( $last >= 0 && ' ' === $chars[ $last ]['char'] ) {
				$from = $chars[ $last ]['start'];
				array_pop( $chars );
			}

			$chars[] = array(
				'char'  => ' ',
				'start' => $from,
				'end'   => $start + $at + strlen( $text ),
			);
			continue;
		}

		if ( '' === $text || '<' === $text[0] ) {
			continue;
		}

		preg_match_all( '/&(?:#\d+|#x[0-9a-f]+|[a-z][a-z0-9]*);|./isu', $text, $tokens, PREG_OFFSET_CAPTURE );

		foreach ( $tokens[0] as $token ) {
			$from    = $start + $at + $token[1];
			$to      = $from + strlen( $token[0] );
			$decoded = '&' === $token[0][0] && strlen( $token[0] ) > 1
				? html_entity_decode( $token[0], ENT_QUOTES | ENT_HTML5, 'UTF-8' )
				: $token[0];

			$split = preg_split( '//u', $decoded, -1, PREG_SPLIT_NO_EMPTY );

			foreach ( false === $split ? array() : $split as $char ) {
				$space = 1 === preg_match( '/^[\s\x{00A0}]$/u', $char );
				$last  = count( $chars ) - 1;

				if ( $space && $last >= 0 && ' ' === $chars[ $last ]['char'] ) {
					$chars[ $last ] = array(
						'char'  => ' ',
						'start' => $chars[ $last ]['start'],
						'end'   => $to,
					);
					continue;
				}

				$chars[] = array(
					'char'  => $space ? ' ' : $char,
					'start' => $from,
					'end'   => $to,
				);
			}
		}
	}

	return $chars;
}

/**
 * Anchor text as it is matched: trimmed, whitespace runs as one space.
 *
 * @since 1.27.0
 *
 * @param mixed $anchor Anchor.
 * @return string
 */
function bibliography_builder_insert_normalize_anchor( $anchor ) {
	return is_string( $anchor ) ? trim( (string) preg_replace( '/[\s\x{00A0}]+/u', ' ', $anchor ) ) : '';
}

/**
 * Every place an anchor occurs in the post's citable text, in order.
 *
 * @since 1.27.0
 *
 * @param string $content Post content.
 * @param array  $regions bibliography_builder_insert_text_regions().
 * @param string $anchor  Normalized anchor.
 * @return array<int, array{region: int, chars: array, first: int, last: int}>
 */
function bibliography_builder_insert_find_anchor( $content, $regions, $anchor ) {
	$matches = array();
	$length  = mb_strlen( $anchor, 'UTF-8' );

	foreach ( $regions as $region_index => $region ) {
		$chars = bibliography_builder_insert_region_chars( $content, $region['start'], $region['end'] );
		$text  = implode( '', array_column( $chars, 'char' ) );
		$from  = 0;

		$at = mb_strpos( $text, $anchor, 0, 'UTF-8' );

		while ( false !== $at ) {
			$matches[] = array(
				'region' => $region_index,
				'chars'  => $chars,
				'first'  => $at,
				'last'   => $at + $length - 1,
			);
			$at        = mb_strpos( $text, $anchor, $at + 1, 'UTF-8' );
		}
	}

	return $matches;
}

/**
 * The elements open at a byte offset of a region, outermost first.
 *
 * @since 1.27.0
 *
 * @param string $content Post content.
 * @param int    $start   Region start.
 * @param int    $offset  Offset within the content.
 * @return string[] Lowercase tag names.
 */
function bibliography_builder_insert_open_elements( $content, $start, $offset ) {
	$void = array( 'area', 'base', 'br', 'col', 'embed', 'hr', 'img', 'input' );
	$void = array_merge( $void, array( 'link', 'meta', 'source', 'track', 'wbr' ) );
	$open = array();

	preg_match_all(
		'/<(\/?)([a-z][a-z0-9-]*)\b(?:[^>"\']|"[^"]*"|\'[^\']*\')*?(\/?)>/i',
		substr( $content, $start, $offset - $start ),
		$tags,
		PREG_SET_ORDER
	);

	foreach ( $tags as $tag ) {
		$name = strtolower( $tag[2] );

		if ( '/' === $tag[1] ) {
			$at = array_search( $name, array_reverse( $open, true ), true );

			if ( false !== $at ) {
				$open = array_slice( $open, 0, $at );
			}
		} elseif ( '/' !== $tag[3] && ! in_array( $name, $void, true ) ) {
			$open[] = $name;
		}
	}

	return $open;
}

/**
 * A citation link's opening tag, as the Cite format saves it.
 *
 * @since 1.27.0
 *
 * @param string $citation_id Citation ID.
 * @param string $locator     Normalized locator, or ''.
 * @return string
 */
function bibliography_builder_insert_link_open_tag( $citation_id, $locator ) {
	$attribute = static fn( string $value ): string => str_replace(
		'"',
		'&quot;',
		bibliography_builder_note_escape_html_text( $value )
	);
	// encodeURIComponent(), as getEntryHref() writes the fragment.
	$href = strtr(
		rawurlencode( $citation_id ),
		array(
			'%21' => '!',
			'%2A' => '*',
			'%27' => "'",
			'%28' => '(',
			'%29' => ')',
		)
	);

	return '<a class="' . BIBLIOGRAPHY_BUILDER_CITATION_LINK_CLASS . ' h-cite" href="#ref-' . $attribute( $href ) . '"'
		. ' data-bibliography-ref="' . $attribute( $citation_id ) . '"'
		. ( '' !== $locator ? ' data-locator="' . $attribute( $locator ) . '"' : '' )
		. '>';
}

/**
 * Give every footnote marker the number core gives it: its note's place in
 * marker order. `updateFootnotesFromMeta()` does the same in the editor.
 *
 * @since 1.27.0
 *
 * @param string        $content Post content, or part of it.
 * @param string[]|null $order   Footnote IDs in marker order; read from
 *                               `$content` when null.
 * @return string
 */
function bibliography_builder_insert_renumber_markers( $content, $order = null ) {
	$order = array_flip( null === $order ? bibliography_builder_footnote_order( $content ) : $order );

	return (string) preg_replace_callback(
		'/(<sup\b(?:[^>"\']|"[^"]*"|\'[^\']*\')*?\sdata-fn="([^"]*)"(?:[^>"\']|"[^"]*"|\'[^\']*\')*>\s*<a\b[^>]*>)'
			. '([^<]*)(<\/a>\s*<\/sup>)/i',
		static function ( $m ) use ( $order ) {
			$id = html_entity_decode( $m[2], ENT_QUOTES | ENT_HTML5, 'UTF-8' );

			return isset( $order[ $id ] ) ? $m[1] . ( (int) $order[ $id ] + 1 ) . $m[4] : $m[0];
		},
		$content
	);
}

/**
 * Whether the post's type keeps core footnotes.
 *
 * @since 1.27.0
 *
 * @param WP_Post|object $post Post.
 * @return bool
 */
function bibliography_builder_insert_post_takes_footnotes( $post ) {
	if ( ! function_exists( 'registered_meta_key_exists' ) ) {
		return true;
	}

	$type = isset( $post->post_type ) ? (string) $post->post_type : 'post';

	return registered_meta_key_exists( 'post', 'footnotes', $type )
		|| registered_meta_key_exists( 'post', 'footnotes' );
}

/**
 * A 400 error for the insert-citation route.
 *
 * @param string $code    Error code suffix.
 * @param string $message Message.
 * @param int    $status  HTTP status.
 * @return WP_Error
 */
function bibliography_builder_insert_error( $code, $message, $status = 400 ) {
	return new WP_Error( 'bibliography_builder_insert_' . $code, $message, array( 'status' => $status ) );
}

/**
 * Read and check the insert-citation body.
 *
 * @since 1.27.0
 *
 * @param WP_REST_Request $request   REST request.
 * @param string          $style_key The bibliography's style.
 * @return array{anchor: string, occurrence: int|null, position: string, placement: string, locator: string}|WP_Error
 */
function bibliography_builder_insert_citation_params( $request, $style_key ) {
	$params = $request->get_json_params();

	if ( empty( $params ) ) {
		$params = $request->get_body_params();
	}

	$anchor = bibliography_builder_insert_normalize_anchor( $params['anchor'] ?? null );

	if ( '' === $anchor || mb_strlen( $anchor, 'UTF-8' ) > BIBLIOGRAPHY_BUILDER_INSERT_MAX_ANCHOR ) {
		return bibliography_builder_insert_error(
			'invalid_anchor',
			sprintf(
				/* translators: %d: maximum length. */
				__(
					'Send "anchor": text of the post, as it reads, to place the citation at (1 to %d characters).',
					'borges-bibliography-builder'
				),
				BIBLIOGRAPHY_BUILDER_INSERT_MAX_ANCHOR
			)
		);
	}

	$occurrence = null;

	if ( isset( $params['occurrence'] ) ) {
		$occurrence = filter_var(
			$params['occurrence'],
			FILTER_VALIDATE_INT,
			array( 'options' => array( 'min_range' => 1 ) )
		);

		if ( false === $occurrence ) {
			return bibliography_builder_insert_error(
				'invalid_occurrence',
				__( '"occurrence" must be a whole number from 1.', 'borges-bibliography-builder' )
			);
		}
	}

	$position = isset( $params['position'] ) ? (string) $params['position'] : 'after';

	if ( ! in_array( $position, array( 'after', 'before', 'wrap' ), true ) ) {
		return bibliography_builder_insert_error(
			'invalid_position',
			__( '"position" must be "after", "before", or "wrap".', 'borges-bibliography-builder' )
		);
	}

	$notes     = bibliography_builder_is_note_style( $style_key );
	$placement = isset( $params['placement'] ) ? (string) $params['placement'] : ( $notes ? 'footnote' : 'text' );

	if ( ! in_array( $placement, array( 'text', 'footnote' ), true ) ) {
		return bibliography_builder_insert_error(
			'invalid_placement',
			__( '"placement" must be "text" or "footnote".', 'borges-bibliography-builder' )
		);
	}

	if ( 'footnote' === $placement && ! $notes ) {
		return bibliography_builder_insert_error(
			'footnote_needs_notes_style',
			__(
				'Footnote citations are for Chicago Notes-Bibliography and OSCOLA. Use "placement": "text".',
				'borges-bibliography-builder'
			)
		);
	}

	if ( 'footnote' === $placement && 'wrap' === $position ) {
		return bibliography_builder_insert_error(
			'footnote_wrap',
			__(
				'A footnote marker cannot wrap text. Use "position": "after" or "before".',
				'borges-bibliography-builder'
			)
		);
	}

	$locator = $params['locator'] ?? '';

	if ( ! is_string( $locator ) && ! is_int( $locator ) ) {
		return bibliography_builder_insert_error(
			'invalid_locator',
			__( '"locator" must be text, such as "12" or "chap. 3".', 'borges-bibliography-builder' )
		);
	}

	$locator = bibliography_builder_normalize_locator( (string) $locator );

	if ( mb_strlen( $locator, 'UTF-8' ) > 200 ) {
		return bibliography_builder_insert_error(
			'invalid_locator',
			__( '"locator" is too long.', 'borges-bibliography-builder' )
		);
	}

	return array(
		'anchor'     => $anchor,
		'occurrence' => $occurrence,
		'position'   => $position,
		'placement'  => $placement,
		'locator'    => $locator,
	);
}

/**
 * Where an anchor puts the citation: a byte offset, or a byte range for
 * `wrap`, in the post content.
 *
 * @since 1.27.0
 *
 * @param string $content Post content.
 * @param array  $params  bibliography_builder_insert_citation_params().
 * @return array{start: int, end: int, region: array}|WP_Error
 */
function bibliography_builder_insert_locate( $content, $params ) {
	$regions = bibliography_builder_insert_text_regions( $content );

	if ( is_wp_error( $regions ) ) {
		return $regions;
	}

	$matches = bibliography_builder_insert_find_anchor( $content, $regions, $params['anchor'] );

	if ( array() === $matches ) {
		return bibliography_builder_insert_error(
			'anchor_not_found',
			__(
				'The anchor is not in any paragraph, heading, or list item of the post. Copy it as it reads.',
				'borges-bibliography-builder'
			),
			404
		);
	}

	if ( null === $params['occurrence'] && count( $matches ) > 1 ) {
		return new WP_Error(
			'bibliography_builder_insert_anchor_ambiguous',
			sprintf(
				/* translators: %d: number of matches. */
				__(
					'The anchor occurs %d times in the post. Send a longer one, or "occurrence" (1 is the first).',
					'borges-bibliography-builder'
				),
				count( $matches )
			),
			array(
				'status'      => 409,
				'occurrences' => count( $matches ),
			)
		);
	}

	$match = $matches[ ( $params['occurrence'] ?? 1 ) - 1 ] ?? null;

	if ( null === $match ) {
		return bibliography_builder_insert_error(
			'anchor_not_found',
			sprintf(
				/* translators: %d: number of matches. */
				__( 'The anchor text occurs only %d times in the post.', 'borges-bibliography-builder' ),
				count( $matches )
			),
			404
		);
	}

	$chars  = $match['chars'];
	$region = $regions[ $match['region'] ];
	$inline = BIBLIOGRAPHY_BUILDER_INSERT_INLINE_TAGS;

	if ( 'wrap' === $params['position'] ) {
		$start = $chars[ $match['first'] ]['start'];
		$end   = $chars[ $match['last'] ]['end'];

		if ( false !== strpos( substr( $content, $start, $end - $start ), '<' ) ) {
			return bibliography_builder_insert_error(
				'wrap_markup',
				__(
					'Only plain text can be wrapped, and this anchor crosses formatting or a link. Use another anchor.',
					'borges-bibliography-builder'
				)
			);
		}
	} elseif ( 'after' === $params['position'] ) {
		$start = $chars[ $match['last'] ]['end'];

		// Step out of inline formatting that ends with the anchor.
		$closing = '/^<\/(?:' . $inline . ')\s*>/i';

		while ( preg_match( $closing, substr( $content, $start, $region['end'] - $start ), $close ) ) {
			$start += strlen( $close[0] );
		}

		$end = $start;
	} else {
		$start = $chars[ $match['first'] ]['start'];

		// Step out of inline formatting that starts with the anchor.
		$opening = '/<(?:' . $inline . ')\b(?:[^>"\']|"[^"]*"|\'[^\']*\')*>$/i';

		while ( preg_match( $opening, substr( $content, $region['start'], $start - $region['start'] ), $open ) ) {
			$start -= strlen( $open[0] );
		}

		$end = $start;
	}

	if ( in_array( 'a', bibliography_builder_insert_open_elements( $content, $region['start'], $start ), true ) ) {
		return bibliography_builder_insert_error(
			'inside_link',
			__(
				'That place is inside a link or a citation, and links cannot nest. Use an anchor outside it.',
				'borges-bibliography-builder'
			)
		);
	}

	return array(
		'start'  => $start,
		'end'    => $end,
		'region' => $region,
	);
}

/**
 * The new note's place in the stored `footnotes` list: before the first
 * stored note whose marker comes after its marker.
 *
 * @since 1.27.0
 *
 * @param array    $stored  Decoded meta (a list).
 * @param string[] $order   Footnote IDs in marker order.
 * @param string   $note_id The new note.
 * @return int
 */
function bibliography_builder_insert_note_slot( $stored, $order, $note_id ) {
	$ranks = array_flip( $order );
	$rank  = $ranks[ $note_id ];

	foreach ( $stored as $slot => $note ) {
		$id = is_array( $note ) && is_string( $note['id'] ?? null ) ? $note['id'] : null;

		if ( null !== $id && isset( $ranks[ $id ] ) && $ranks[ $id ] > $rank ) {
			return $slot;
		}
	}

	return count( $stored );
}

/**
 * POST …/bibliographies/{ref}/citations/{citation_id}/cite: insert a
 * citation of one entry into the post's text or a new footnote.
 *
 * Body: `anchor` (required), `occurrence`, `position` (`after`, `before`,
 * `wrap`), `placement` (`text`, `footnote`; notes styles default to
 * `footnote`), `locator`.
 *
 * @since 1.27.0
 *
 * @param WP_REST_Request $request REST request.
 * @return WP_REST_Response|WP_Error
 */
function bibliography_builder_rest_insert_citation( WP_REST_Request $request ) {
	$post    = get_post( absint( $request['post_id'] ) );
	$content = (string) $post->post_content;
	$etag    = bibliography_builder_post_etag( $post );
	$dry_run = null === $request['dry_run'] || false !== rest_sanitize_boolean( $request['dry_run'] );
	$ranges  = bibliography_builder_locate_bibliography_blocks( $content );

	if ( is_wp_error( $ranges ) ) {
		return $ranges;
	}

	$index = bibliography_builder_write_resolve_index( $ranges, $request['ref'] );

	if ( is_wp_error( $index ) ) {
		return $index;
	}

	$citation_id = (string) $request['citation_id'];
	$citable     = bibliography_builder_note_citable_bibliographies(
		bibliography_builder_note_bibliographies_in_content( $content )
	);
	$entry       = $citable[ $index ]['entries'][ $citation_id ] ?? null;

	if ( null === $entry ) {
		return new WP_Error(
			'bibliography_builder_citation_not_found',
			__( 'Citation not found in this bibliography.', 'borges-bibliography-builder' ),
			array( 'status' => 404 )
		);
	}

	$style_key = $entry['styleKey'];
	$params    = bibliography_builder_insert_citation_params( $request, $style_key );

	if ( is_wp_error( $params ) ) {
		return $params;
	}

	if ( 'footnote' === $params['placement'] && ! bibliography_builder_insert_post_takes_footnotes( $post ) ) {
		return bibliography_builder_insert_error(
			'footnotes_unsupported',
			__( 'This post type does not keep footnotes. Use "placement": "text".', 'borges-bibliography-builder' ),
			422
		);
	}

	$place = bibliography_builder_insert_locate( $content, $params );

	if ( is_wp_error( $place ) ) {
		return $place;
	}

	$region_html = substr( $content, $place['region']['start'], $place['region']['end'] - $place['region']['start'] );
	$open_tag    = bibliography_builder_insert_link_open_tag( $citation_id, $params['locator'] );
	$meta        = null;
	$order       = array();
	$note        = null;
	$counts      = null;
	$added_block = false;

	if ( 'text' === $params['placement'] ) {
		if ( 'wrap' === $params['position'] ) {
			$inner = substr( $content, $place['start'], $place['end'] - $place['start'] );
		} else {
			$inner = bibliography_builder_segments_to_html(
				bibliography_builder_short_form_segments(
					$entry['csl'],
					$style_key,
					array(
						'locator' => $params['locator'],
						'number'  => $entry['number'],
					)
				)
			);
		}

		// A space between the text and the citation, as a writer types it.
		$inserted = $open_tag . $inner . '</a>';
		$inserted = 'after' === $params['position'] ? ' ' . $inserted : $inserted;
		$inserted = 'before' === $params['position'] ? $inserted . ' ' : $inserted;
		$updated  = substr( $content, 0, $place['start'] ) . $inserted . substr( $content, $place['end'] );
	} else {
		$note_id  = wp_generate_uuid4();
		$inserted = '<sup data-fn="' . $note_id . '" class="fn">'
			. '<a href="#' . $note_id . '" id="' . $note_id . '-link">*</a></sup>';
		$updated  = substr( $content, 0, $place['start'] ) . $inserted . substr( $content, $place['end'] );

		if ( ! preg_match( '/<!--\s+wp:footnotes\s/', $updated ) ) {
			$updated    .= ( str_ends_with( $updated, "\n" ) ? "\n" : "\n\n" ) . '<!-- wp:footnotes /-->';
			$added_block = true;
		}

		$updated = bibliography_builder_insert_renumber_markers( $updated );
		$order   = bibliography_builder_footnote_order( $updated );

		// The note starts as the Chicago short form, which the note planning
		// recognises as Borges' own text and rewrites into the form its
		// position calls for: the full note, OSCOLA's "(n X)", or "Ibid.".
		$short       = bibliography_builder_short_form_segments(
			$entry['csl'],
			'chicago-notes-bibliography',
			array( 'locator' => $params['locator'] )
		);
		$placeholder = $open_tag . bibliography_builder_segments_to_html( $short ) . '</a>.';
		$raw         = bibliography_builder_get_footnotes_meta( $post->ID );
		$stored      = '' !== $raw ? json_decode( $raw, true ) : array();
		$stored      = is_array( $stored ) && array_is_list( $stored ) ? $stored : array();

		array_splice(
			$stored,
			bibliography_builder_insert_note_slot( $stored, $order, $note_id ),
			0,
			array(
				array(
					'content' => $placeholder,
					'id'      => $note_id,
				),
			)
		);

		/** This filter is documented in includes/write-routes.php */
		$update_all     = apply_filters( 'bibliography_builder_update_note_citations', true, $post->ID );
		$bibliographies = bibliography_builder_note_bibliographies_in_content( $updated );
		$footnotes      = bibliography_builder_parse_footnotes( (string) wp_json_encode( $stored ) ) ?? array();
		$plan           = null;

		// A new marker shifts every later note, so every bibliography's
		// notes are planned again ("(n X)" and "Ibid." of other
		// bibliographies can change), each over the notes the one before
		// left, as bibliography_builder_refresh_note_citations() does. With
		// the update filter off, only the new note is written.
		foreach ( array_keys( $bibliographies ) as $planned_index ) {
			if ( ! $update_all && $planned_index !== $index ) {
				continue;
			}

			$result = bibliography_builder_plan_note_citation_updates(
				array(
					'content'        => $updated,
					'bibliographies' => $bibliographies,
					'index'          => $planned_index,
					'footnotes'      => $footnotes,
				)
			);

			if ( $planned_index === $index ) {
				$plan = $result;
			}

			if ( null === $result['footnotes'] ) {
				continue;
			}

			if ( $update_all ) {
				$footnotes = $result['footnotes'];
				continue;
			}

			$new_content = array_column( $result['footnotes'], 'content', 'id' )[ $note_id ] ?? null;

			foreach ( $footnotes as $position => $footnote ) {
				if ( $footnote['id'] === $note_id && null !== $new_content ) {
					$footnotes[ $position ]['content'] = $new_content;
				}
			}
		}

		$planned = array_column( $footnotes, 'content', 'id' );

		foreach ( $stored as $slot => $stored_note ) {
			$id = is_array( $stored_note ) && is_string( $stored_note['id'] ?? null ) ? $stored_note['id'] : null;

			if ( null !== $id && isset( $planned[ $id ] ) ) {
				$stored[ $slot ]['content'] = $planned[ $id ];
			}
		}

		$meta = (string) wp_json_encode(
			$stored,
			JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_LINE_TERMINATORS
		);
		$note = array(
			'id'      => $note_id,
			'number'  => (int) array_search( $note_id, $order, true ) + 1,
			'content' => $planned[ $note_id ] ?? $placeholder,
		);

		if ( $update_all && null !== $plan && $plan['counts']['updated'] > 1 ) {
			$counts = $plan['counts'];
		}
	}

	$offset       = $place['region']['start'];
	$region_after = substr( $region_html, 0, $place['start'] - $offset ) . $inserted
		. substr( $region_html, $place['end'] - $offset );
	$region_after = 'footnote' === $params['placement']
		? bibliography_builder_insert_renumber_markers( $region_after, $order )
		: $region_after;
	$changes      = array(
		'inserted' => array(
			'citationId' => $citation_id,
			'placement'  => $params['placement'],
			'position'   => $params['position'],
			'locator'    => $params['locator'],
			'html'       => 'footnote' === $params['placement']
				? bibliography_builder_insert_renumber_markers( $inserted, $order )
				: trim( $inserted ),
			'blockName'  => $place['region']['blockName'],
			'before'     => $region_html,
			'after'      => $region_after,
		),
	);

	if ( null !== $note ) {
		$changes['note']                = $note;
		$changes['footnotesBlockAdded'] = $added_block;
	}

	if ( null !== $counts ) {
		$changes['noteCitations'] = $counts;
	}

	return bibliography_builder_write_respond(
		$request,
		$post,
		$etag,
		$dry_run,
		array(
			'postId'  => $post->ID,
			'dryRun'  => $dry_run,
			'changes' => $changes,
		),
		$updated,
		$meta
	);
}
