<?php
/**
 * Note citations on the server: the PHP port of src/lib/note-citations.js,
 * src/lib/note-positions.js, the short forms in src/lib/citation-short-form.js,
 * and the generated-or-reworded test in src/lib/citation-update.js.
 *
 * A note citation is the "Cite" link (`<a class="bibliography-builder-citation"
 * data-bibliography-ref="{id}" data-locator="{pinpoint}">`) inside a core
 * footnote. Core keeps footnotes in the `footnotes` post meta, a JSON list of
 * `{ id, content }`, and numbers them by the order of their markers
 * (`<sup data-fn="{id}">`) in the post. Borges works each citation's position
 * out from that order (first, subsequent, or, with the block's `noteIbid`
 * setting, "Ibid.") and writes the form the position calls for: the full note
 * from the style's `citation` layout, the short form (OSCOLA's with "(n X)"),
 * or "Ibid.". Nothing about positions is stored.
 *
 * The editor's "Update citations" plans these changes in JS; the write routes,
 * bulk routes, abilities, and WP-CLI plan them here, with the same rules:
 * citations whose text Borges wrote are brought up to date, reworded ones are
 * left alone, and everything in a note but the citation links is kept byte
 * for byte. tests/fixtures/note-citations/cases.json pins the two ports to
 * each other (src/lib/note-citations.parity.test.js, NoteCitationsTest.php).
 *
 * In-text citations in the body of a post are not handled here: only notes.
 *
 * @package BibliographyBuilder
 * @since 1.27.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The class every citation link carries. `CITATION_LINK_CLASS` in
 * src/lib/citation-update.js.
 */
const BIBLIOGRAPHY_BUILDER_CITATION_LINK_CLASS = 'bibliography-builder-citation';

/**
 * Stands in for OSCOLA's first-note number when a short form is matched
 * whatever the number is. `NOTE_NUMBER_PLACEHOLDER` in note-citations.js.
 */
const BIBLIOGRAPHY_BUILDER_NOTE_NUMBER_PLACEHOLDER = 987654321;

/**
 * Stands in for a locator when a short form is split around it.
 * `LOCATOR_PLACEHOLDER` in citation-update.js.
 */
const BIBLIOGRAPHY_BUILDER_LOCATOR_PLACEHOLDER = 'BorgesLocatorPlaceholder';

/**
 * The notes styles: the styles with a full-note layout. `NOTE_STYLE_KEYS`.
 *
 * @return string[]
 */
function bibliography_builder_note_style_keys() {
	return array( 'chicago-notes-bibliography', 'oscola' );
}

/**
 * Whether a style cites in notes. `isNoteStyle()`.
 *
 * @param string $style_key Style key.
 * @return bool
 */
function bibliography_builder_is_note_style( $style_key ) {
	return in_array( $style_key, bibliography_builder_note_style_keys(), true );
}

/**
 * Whether a style may write "Ibid." in notes: Chicago Notes-Bibliography
 * only, since OSCOLA 5 dropped ibid (§1.2). `supportsNoteIbid()`.
 *
 * @param string $style_key Style key.
 * @return bool
 */
function bibliography_builder_supports_note_ibid( $style_key ) {
	return 'chicago-notes-bibliography' === $style_key;
}

/**
 * Text with whitespace collapsed and trimmed, as the JS ports do it.
 *
 * @param mixed $text Text.
 * @return string
 */
function bibliography_builder_note_normalize_text( $text ) {
	$text = is_scalar( $text ) ? (string) $text : '';

	return trim(
		(string) preg_replace( '/[' . BIBLIOGRAPHY_BUILDER_JS_WHITESPACE . ']+/u', ' ', $text ),
		" \t\n\r\0\x0B"
	);
}

/**
 * The text of an HTML fragment, as `textContent` reads it.
 *
 * @param string $html HTML.
 * @return string
 */
function bibliography_builder_note_html_text( $html ) {
	$text = (string) preg_replace( '/<[^>]*>/', '', $html );

	return html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
}

/**
 * Escape text for an HTML text node. `escapeHtmlText()`.
 *
 * @param string $text Plain text.
 * @return string
 */
function bibliography_builder_note_escape_html_text( $text ) {
	return str_replace( array( '&', '<', '>' ), array( '&amp;', '&lt;', '&gt;' ), $text );
}

/**
 * The footnotes in core's `footnotes` post meta. `parseFootnotes()`.
 *
 * @param mixed $raw The meta value.
 * @return array<int, array{id: string, content: string}>|null Footnotes, or
 *     null when the value is not a string.
 */
function bibliography_builder_parse_footnotes( $raw ) {
	if ( ! is_string( $raw ) ) {
		return null;
	}

	if ( '' === $raw ) {
		return array();
	}

	$decoded = json_decode( $raw, true );

	if ( ! is_array( $decoded ) || ! array_is_list( $decoded ) ) {
		return array();
	}

	$notes = array();

	foreach ( $decoded as $note ) {
		if ( ! is_array( $note ) || ! isset( $note['id'] ) || ! is_string( $note['id'] ) ) {
			continue;
		}

		$notes[] = array(
			'id'      => $note['id'],
			'content' => isset( $note['content'] ) && is_string( $note['content'] ) ? $note['content'] : '',
		);
	}

	return $notes;
}

/**
 * The post's footnote IDs in the order core numbers them: by their markers in
 * the post content, each ID once, at its first marker. `getFootnoteOrder()`.
 *
 * @param string $content Post content.
 * @return string[] IDs, note 1 first.
 */
function bibliography_builder_footnote_order( $content ) {
	if ( false === strpos( $content, 'data-fn' ) ) {
		return array();
	}

	preg_match_all( '/<sup\b(?:[^>"\']|"[^"]*"|\'[^\']*\')*>/i', $content, $matches );

	$ids = array();

	foreach ( $matches[0] as $tag ) {
		if ( preg_match( '/\sdata-fn\s*=\s*(?:"([^"]*)"|\'([^\']*)\')/i', $tag, $attribute ) ) {
			$id = '' !== $attribute[1] ? $attribute[1] : ( $attribute[2] ?? '' );
			$id = html_entity_decode( $id, ENT_QUOTES | ENT_HTML5, 'UTF-8' );

			if ( '' !== $id && ! in_array( $id, $ids, true ) ) {
				$ids[] = $id;
			}
		}
	}

	return $ids;
}

/**
 * The attributes of an opening tag, names lowercased, values decoded.
 *
 * @param string $tag Opening tag.
 * @return array<string, string>
 */
function bibliography_builder_note_tag_attributes( $tag ) {
	$inner = (string) preg_replace( '/^<[a-z][^\s\/>]*|\/?>$/i', '', $tag );

	preg_match_all(
		'/([^\s"\'>\/=]+)(?:\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s"\'=<>`]+)))?/',
		$inner,
		$matches,
		PREG_SET_ORDER
	);

	$attributes = array();

	foreach ( $matches as $match ) {
		$name = strtolower( $match[1] );

		if ( isset( $attributes[ $name ] ) ) {
			continue;
		}

		$value = '';

		foreach ( array( 2, 3, 4 ) as $group ) {
			if ( isset( $match[ $group ] ) && '' !== $match[ $group ] ) {
				$value = $match[ $group ];
				break;
			}
		}

		$attributes[ $name ] = html_entity_decode( $value, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	}

	return $attributes;
}

/**
 * The citation links in an HTML string, in order. `findCitationLinks()`.
 * Links cannot nest, so each one ends at the next `</a>`. Offsets are bytes.
 *
 * @param string $html HTML.
 * @return array<int, array{start: int, end: int, openTag: string, innerHtml: string,
 *     ref: string, locator: string|null, text: string}>
 */
function bibliography_builder_find_citation_links( $html ) {
	if ( false === strpos( $html, BIBLIOGRAPHY_BUILDER_CITATION_LINK_CLASS ) ) {
		return array();
	}

	$links  = array();
	$offset = 0;

	while ( preg_match( '/<a\b(?:[^>"\']|"[^"]*"|\'[^\']*\')*>/i', $html, $match, PREG_OFFSET_CAPTURE, $offset ) ) {
		$open_tag   = $match[0][0];
		$start      = $match[0][1];
		$offset     = $start + strlen( $open_tag );
		$attributes = bibliography_builder_note_tag_attributes( $open_tag );
		$classes    = preg_split( '/\s+/', $attributes['class'] ?? '', -1, PREG_SPLIT_NO_EMPTY );

		if ( ! in_array( BIBLIOGRAPHY_BUILDER_CITATION_LINK_CLASS, is_array( $classes ) ? $classes : array(), true ) ) {
			continue;
		}

		if ( ! preg_match( '/<\/a\s*>/i', $html, $close, PREG_OFFSET_CAPTURE, $offset ) ) {
			break;
		}

		$inner   = substr( $html, $offset, $close[0][1] - $offset );
		$end     = $close[0][1] + strlen( $close[0][0] );
		$links[] = array(
			'start'     => $start,
			'end'       => $end,
			'openTag'   => $open_tag,
			'innerHtml' => $inner,
			'ref'       => isset( $attributes['data-bibliography-ref'] ) ? $attributes['data-bibliography-ref'] : '',
			'locator'   => array_key_exists( 'data-locator', $attributes ) ? $attributes['data-locator'] : null,
			'text'      => bibliography_builder_note_normalize_text( bibliography_builder_note_html_text( $inner ) ),
		);
		$offset  = $end;
	}

	return $links;
}

/**
 * An opening tag with `data-locator` set. `setLocatorOnTag()`.
 *
 * @param string $open_tag Opening tag.
 * @param string $locator  Locator; empty leaves the tag as it is.
 * @return string
 */
function bibliography_builder_set_locator_on_tag( $open_tag, $locator ) {
	if ( '' === $locator ) {
		return $open_tag;
	}

	$escaped   = str_replace( '"', '&quot;', bibliography_builder_note_escape_html_text( $locator ) );
	$attribute = 'data-locator="' . $escaped . '"';
	$existing  = '/\sdata-locator\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s"\'=<>`]+)/i';

	if ( preg_match( $existing, $open_tag ) ) {
		return (string) preg_replace_callback(
			$existing,
			static fn(): string => ' ' . $attribute,
			$open_tag,
			1
		);
	}

	return (string) preg_replace_callback(
		'/\s*\/?>$/',
		static fn(): string => ' ' . $attribute . '>',
		$open_tag,
		1
	);
}

/**
 * A style's entry in includes/styles.json, the default style's for an
 * unknown key (`getStyleDefinition()`).
 *
 * @param mixed $style_key Style key.
 * @return array
 */
function bibliography_builder_note_style_data( $style_key ) {
	$styles = bibliography_builder_get_style_data()['styles'];
	$key    = is_string( $style_key ) && isset( $styles[ $style_key ] )
		? $style_key
		: bibliography_builder_default_style_key();

	$data = isset( $styles[ $key ] ) ? $styles[ $key ] : array();

	return array( 'key' => $key ) + $data;
}

/**
 * A field as trimmed plain text, without inline markup (`clean()` in
 * citation-short-form.js, `cleanLocator()` in citation-locator.js).
 *
 * @param mixed $value Field value.
 * @return string
 */
function bibliography_builder_short_form_clean( $value ) {
	if ( ! is_string( $value ) && ! is_int( $value ) && ! is_float( $value ) ) {
		return '';
	}

	return bibliography_builder_note_normalize_text(
		bibliography_builder_save_strip_inline_markup( (string) $value )
	);
}

/**
 * A locator as citations store it. `normalizeLocator()`.
 *
 * @param mixed $value Locator as typed.
 * @return string
 */
function bibliography_builder_normalize_locator( $value ) {
	return bibliography_builder_short_form_clean( $value );
}

/**
 * Whether a locator is pages, and its value without a page label.
 * `parseLocator()`.
 *
 * @param mixed $value Locator.
 * @return array{page: bool, value: string}
 */
function bibliography_builder_parse_locator( $value ) {
	$clean = bibliography_builder_normalize_locator( $value );

	if ( preg_match( '/^(?:pp?\.|pgs?\.|pages?\s|pp?\s)\s*(?=\S)/i', $clean, $label ) ) {
		return array(
			'page'  => true,
			'value' => substr( $clean, strlen( $label[0] ) ),
		);
	}

	$page  = '(?:\d+(?:ff?|[a-z])?|(?=[ivxlcdm])m{0,4}(?:cm|cd|d?c{0,3})(?:xc|xl|l?x{0,3})(?:ix|iv|v?i{0,3}))';
	$pages = '/^' . $page . '(?:\s*(?:[-‐‑‒–—,&]|\band\b)\s*' . $page . ')*$/iu';

	return array(
		'page'  => '' !== $clean && 1 === preg_match( $pages, $clean ),
		'value' => $clean,
	);
}

/**
 * Pages with "p." or "pp.". `withPageLabel()`.
 *
 * @param string $pages Pages.
 * @return string
 */
function bibliography_builder_with_page_label( $pages ) {
	return ( preg_match( '/[-‐‑‒–—,&]|\band\b|\dff$/iu', $pages ) ? 'pp.' : 'p.' ) . ' ' . $pages;
}

/**
 * A locator as a style prints it. `formatLocator()`.
 *
 * @param mixed  $value     Locator.
 * @param string $style_key Style key.
 * @return string
 */
function bibliography_builder_format_locator( $value, $style_key ) {
	$parsed = bibliography_builder_parse_locator( $value );

	if ( ! $parsed['page'] ) {
		return $parsed['value'];
	}

	$style = bibliography_builder_note_style_data( $style_key );

	return ! empty( $style['pageLabel'] ) && true === $style['pageLabel']
		? bibliography_builder_with_page_label( $parsed['value'] )
		: $parsed['value'];
}

/**
 * The ways a locator may have been printed: as typed, and for pages with and
 * without a label. `getLocatorVariants()`.
 *
 * @param mixed $value Locator.
 * @return string[]
 */
function bibliography_builder_locator_variants( $value ) {
	$clean    = bibliography_builder_normalize_locator( $value );
	$parsed   = bibliography_builder_parse_locator( $clean );
	$variants = array( $clean );

	if ( $parsed['page'] ) {
		$variants[] = $parsed['value'];
		$variants[] = bibliography_builder_with_page_label( $parsed['value'] );
	}

	return array_values( array_unique( $variants ) );
}

/**
 * One name as a short citation shows it. `getShortName()`.
 *
 * @param mixed $name CSL name.
 * @return string
 */
function bibliography_builder_short_name( $name ) {
	if ( ! is_array( $name ) ) {
		return '';
	}

	$family = bibliography_builder_short_form_clean( $name['family'] ?? null );

	if ( '' !== $family ) {
		$particle = bibliography_builder_short_form_clean( $name['non-dropping-particle'] ?? null );

		return '' !== $particle ? $particle . ' ' . $family : $family;
	}

	$literal = bibliography_builder_short_form_clean( $name['literal'] ?? null );

	return '' !== $literal ? $literal : bibliography_builder_short_form_clean( $name['given'] ?? null );
}

/**
 * The names a short citation leads with: authors, else editors.
 * `getShortNames()`.
 *
 * @param array $csl CSL-JSON item.
 * @return string[]
 */
function bibliography_builder_short_names( $csl ) {
	foreach ( array( 'author', 'editor' ) as $role ) {
		$names = isset( $csl[ $role ] ) && is_array( $csl[ $role ] ) && array_is_list( $csl[ $role ] )
			? array_values( array_filter( array_map( 'bibliography_builder_short_name', $csl[ $role ] ), 'strlen' ) )
			: array();

		if ( array() !== $names ) {
			return $names;
		}
	}

	return array();
}

/**
 * "A", "A and B", or "A et al.". `joinShortNames()`.
 *
 * @param string[] $names Names.
 * @return string
 */
function bibliography_builder_join_short_names( $names ) {
	switch ( count( $names ) ) {
		case 0:
			return '';
		case 1:
			return $names[0];
		case 2:
			return $names[0] . ' and ' . $names[1];
		default:
			return $names[0] . ' et al.';
	}
}

/**
 * The short title: `title-short`, else the title to its first colon.
 * `getShortTitle()`.
 *
 * @param array $csl CSL-JSON item.
 * @return string
 */
function bibliography_builder_short_title( $csl ) {
	$short = bibliography_builder_short_form_clean( $csl['title-short'] ?? null );

	if ( '' !== $short ) {
		return $short;
	}

	$title = bibliography_builder_short_form_clean( bibliography_builder_strip_nocase( $csl['title'] ?? null ) );
	$colon = strpos( $title, ':' );

	return false !== $colon && $colon > 0 ? trim( substr( $title, 0, $colon ) ) : $title;
}

/**
 * The year, else "n.d.". `getShortYear()`.
 *
 * @param array $csl CSL-JSON item.
 * @return string
 */
function bibliography_builder_short_year( $csl ) {
	$issued = isset( $csl['issued'] ) && is_array( $csl['issued'] ) ? $csl['issued'] : array();
	$year   = $issued['date-parts'][0][0] ?? null;

	if ( is_scalar( $year ) && ! is_bool( $year ) && '' !== trim( (string) $year ) ) {
		return trim( (string) $year );
	}

	$loose = $issued['literal'] ?? ( $issued['raw'] ?? '' );

	return is_scalar( $loose ) && preg_match( '/\b\d{4}\b/', (string) $loose, $match ) ? $match[0] : 'n.d.';
}

/**
 * Whether a CSL type's title is italic in a Chicago short note.
 * `ITALIC_TITLE_TYPES`.
 *
 * @param mixed $type CSL type.
 * @return bool
 */
function bibliography_builder_is_italic_title_type( $type ) {
	return in_array(
		$type,
		array(
			'book',
			'classic',
			'collection',
			'dataset',
			'graphic',
			'map',
			'motion_picture',
			'musical_score',
			'pamphlet',
			'periodical',
			'report',
			'software',
			'standard',
		),
		true
	);
}

/**
 * CSL types OSCOLA cites by a roman title. `OSCOLA_ROMAN_TITLE_TYPES`.
 *
 * @return string[]
 */
function bibliography_builder_oscola_roman_title_types() {
	return array( 'bill', 'legislation', 'regulation', 'treaty' );
}

/**
 * One segment.
 *
 * @param string $text   Text.
 * @param bool   $italic Italic.
 * @return array{text: string, italic: bool}
 */
function bibliography_builder_segment( $text, $italic = false ) {
	return array(
		'text'   => $text,
		'italic' => $italic,
	);
}

/**
 * The title as segments: italic for book-like types, else quoted.
 * `getTitleSegments()`.
 *
 * @param array  $csl      CSL-JSON item.
 * @param string $trailing Punctuation after the title, inside the quotes.
 * @return array<int, array{text: string, italic: bool}>
 */
function bibliography_builder_short_title_segments( $csl, $trailing = '' ) {
	$title = bibliography_builder_short_title( $csl );

	if ( '' === $title ) {
		return '' !== $trailing ? array( bibliography_builder_segment( $trailing ) ) : array();
	}

	if ( bibliography_builder_is_italic_title_type( $csl['type'] ?? null ) ) {
		$segments = array( bibliography_builder_segment( $title, true ) );

		if ( '' !== $trailing ) {
			$segments[] = bibliography_builder_segment( $trailing );
		}

		return $segments;
	}

	return array( bibliography_builder_segment( '“' . $title . $trailing . '”' ) );
}

/**
 * Join adjacent segments of the same kind and drop empty ones.
 * `mergeSegments()`.
 *
 * @param array<int, array{text: string, italic: bool}> $segments Segments.
 * @return array<int, array{text: string, italic: bool}>
 */
function bibliography_builder_merge_short_form_segments( $segments ) {
	/**
	 * Merged segments.
	 *
	 * @var array<int, array{text: string, italic: bool}> $merged
	 */
	$merged = array();

	foreach ( $segments as $segment ) {
		if ( '' === $segment['text'] ) {
			continue;
		}

		$last = count( $merged ) - 1;

		if ( $last >= 0 && $merged[ $last ]['italic'] === $segment['italic'] ) {
			$joined          = $merged[ $last ]['text'] . $segment['text'];
			$merged[ $last ] = bibliography_builder_segment( $joined, $segment['italic'] );
		} else {
			$merged[] = bibliography_builder_segment( $segment['text'], $segment['italic'] );
		}
	}

	return $merged;
}

/**
 * "A", "A and B", "A, B and C", or "A and others". `joinOscolaNames()`.
 *
 * @param string[] $names Names.
 * @return string
 */
function bibliography_builder_join_oscola_names( $names ) {
	if ( count( $names ) <= 2 ) {
		return implode( ' and ', $names );
	}

	if ( 3 === count( $names ) ) {
		return $names[0] . ', ' . $names[1] . ' and ' . $names[2];
	}

	return $names[0] . ' and others';
}

/**
 * An OSCOLA short citation. `getOscolaSegments()`.
 *
 * @param array  $csl        CSL-JSON item.
 * @param string $locator    Locator.
 * @param int    $first_note First note's number, or 0.
 * @return array<int, array{text: string, italic: bool}>
 */
function bibliography_builder_oscola_short_segments( $csl, $locator, $first_note ) {
	$type     = $csl['type'] ?? null;
	$roman    = in_array( $type, bibliography_builder_oscola_roman_title_types(), true );
	$by_title = 'legal_case' === $type || $roman;
	$names    = $by_title ? '' : bibliography_builder_join_oscola_names( bibliography_builder_short_names( $csl ) );
	$segments = array();

	if ( '' !== $names ) {
		$segments[] = bibliography_builder_segment( $names );
	} else {
		$title = bibliography_builder_short_title( $csl );

		if ( '' !== $title ) {
			if ( $roman ) {
				// A statute's short title with its year ("Human Rights Act 1998").
				$statute = in_array( $type, array( 'legislation', 'regulation' ), true );

				if ( $statute && ! preg_match( '/\b\d{4}\b/', $title ) ) {
					$year  = bibliography_builder_short_year( $csl );
					$title = 'n.d.' === $year ? $title : $title . ' ' . $year;
				}

				$segments[] = bibliography_builder_segment( $title );
			} elseif ( 'legal_case' === $type || bibliography_builder_is_italic_title_type( $type ) ) {
				$segments[] = bibliography_builder_segment( $title, true );
			} else {
				$segments[] = bibliography_builder_segment( '‘' . $title . '’' );
			}
		}
	}

	$pinpoint = (string) preg_replace( '/^pp?\.\s*(?=\S)/i', '', $locator );

	if ( $first_note > 0 && ! $roman ) {
		$segments[] = bibliography_builder_segment( ' (n ' . $first_note . ')' );
	}

	if ( '' !== $pinpoint ) {
		$separator  = $roman ? ', ' : ' ';
		$segments[] = bibliography_builder_segment( array() !== $segments ? $separator . $pinpoint : $pinpoint );
	}

	return $segments;
}

/**
 * A short in-text citation for one entry, as segments.
 * `getShortFormSegments()`.
 *
 * @param mixed  $csl       CSL-JSON item.
 * @param string $style_key The bibliography's style key.
 * @param array  $options   `locator`, `locatorAsTyped`, `number`, `firstNote`.
 * @return array<int, array{text: string, italic: bool}> Never empty.
 */
function bibliography_builder_short_form_segments( $csl, $style_key, $options = array() ) {
	$csl     = is_array( $csl ) ? $csl : array();
	$locator = ! empty( $options['locatorAsTyped'] )
		? bibliography_builder_short_form_clean( $options['locator'] ?? null )
		: bibliography_builder_format_locator( $options['locator'] ?? null, $style_key );
	$style   = bibliography_builder_note_style_data( $style_key );
	$family  = ! empty( $style['family'] ) ? (string) $style['family'] : 'notes';
	$kind    = ! empty( $style['shortForm'] ) ? (string) $style['shortForm'] : $family;

	if ( 'oscola' === $kind ) {
		$first    = isset( $options['firstNote'] ) && is_int( $options['firstNote'] ) && $options['firstNote'] > 0
			? $options['firstNote']
			: 0;
		$segments = bibliography_builder_oscola_short_segments( $csl, $locator, $first );
	} elseif ( 'numeric' === $kind ) {
		$number   = isset( $options['number'] ) && is_int( $options['number'] ) && $options['number'] > 0
			? (string) $options['number']
			: '?';
		$label    = '' !== $locator ? $number . ', ' . $locator : $number;
		$segments = array( bibliography_builder_segment( '[' . $label . ']' ) );
	} elseif ( 'author-date' === $kind ) {
		$with_year = 'mla-9' !== $style_key;
		$names     = bibliography_builder_join_short_names( bibliography_builder_short_names( $csl ) );
		$segments  = array( bibliography_builder_segment( '(' ) );
		$segments  = array_merge(
			$segments,
			'' !== $names
				? array( bibliography_builder_segment( $names ) )
				: bibliography_builder_short_title_segments( $csl )
		);

		if ( $with_year ) {
			$segments[] = bibliography_builder_segment( ' ' . bibliography_builder_short_year( $csl ) );
		}

		if ( '' !== $locator ) {
			$segments[] = bibliography_builder_segment( ( $with_year ? ', ' : ' ' ) . $locator );
		}

		$segments[] = bibliography_builder_segment( ')' );
	} else {
		$names     = bibliography_builder_join_short_names( bibliography_builder_short_names( $csl ) );
		$has_title = '' !== bibliography_builder_short_title( $csl );
		$segments  = array();

		if ( '' !== $names ) {
			$segments[] = bibliography_builder_segment( $has_title ? $names . ', ' : $names );
		}

		$segments = array_merge(
			$segments,
			bibliography_builder_short_title_segments( $csl, '' !== $locator ? ',' : '' )
		);

		if ( '' !== $locator ) {
			$segments[] = bibliography_builder_segment( ' ' . $locator );
		}
	}

	$merged = bibliography_builder_merge_short_form_segments( $segments );

	return array() !== $merged ? $merged : array( bibliography_builder_segment( '[?]' ) );
}

/**
 * Segments as plain text.
 *
 * @param array<int, array{text: string, italic: bool}> $segments Segments.
 * @return string
 */
function bibliography_builder_segments_text( $segments ) {
	return implode( '', array_column( $segments, 'text' ) );
}

/**
 * Segments as HTML: escaped text, italics as `<em>`. `segmentsToHtml()`.
 *
 * @param array<int, array{text: string, italic: bool}> $segments Segments.
 * @return string
 */
function bibliography_builder_segments_to_html( $segments ) {
	$html = '';

	foreach ( $segments as $segment ) {
		$text  = bibliography_builder_note_escape_html_text( $segment['text'] );
		$html .= $segment['italic'] ? '<em>' . $text . '</em>' : $text;
	}

	return $html;
}

/**
 * The texts the non-numeric families give an entry, locator as typed.
 * `getFamilyTexts()`.
 *
 * @param array  $csl     CSL-JSON item.
 * @param string $locator Locator as printed.
 * @return string[]
 */
function bibliography_builder_short_form_family_texts( $csl, $locator ) {
	return array_map(
		static fn( string $style_key ): string => bibliography_builder_note_normalize_text(
			bibliography_builder_segments_text(
				bibliography_builder_short_form_segments(
					$csl,
					$style_key,
					array(
						'locator'        => $locator,
						'locatorAsTyped' => true,
					)
				)
			)
		),
		array( 'chicago-notes-bibliography', 'chicago-author-date', 'mla-9' )
	);
}

/**
 * Whether text is a short form some family gives the entry.
 * `isGeneratedText()`.
 *
 * @param string $text      Normalized text.
 * @param array  $csl       CSL-JSON item.
 * @param string $locator   Locator.
 * @param string $style_key The bibliography's style key.
 * @return bool
 */
function bibliography_builder_is_generated_short_form( $text, $csl, $locator, $style_key = '' ) {
	$printed = bibliography_builder_locator_variants( $locator );

	foreach ( $printed as $variant ) {
		if ( in_array( $text, bibliography_builder_short_form_family_texts( $csl, $variant ), true ) ) {
			return true;
		}

		if ( preg_match( '/^\[(?:\d+|\?)(?:, (.+))?\]$/', $text, $match ) && ( $match[1] ?? '' ) === $variant ) {
			return true;
		}
	}

	if ( '' === $locator && 'oscola' !== $style_key ) {
		return false;
	}

	foreach ( $printed as $variant ) {
		$oscola = bibliography_builder_short_form_segments(
			$csl,
			'oscola',
			array(
				'locator'        => $variant,
				'locatorAsTyped' => true,
			)
		);

		if ( bibliography_builder_note_normalize_text( bibliography_builder_segments_text( $oscola ) ) === $text ) {
			return true;
		}
	}

	return false;
}

/**
 * Read the locator out of a citation with no `data-locator`.
 * `recoverLocator()`.
 *
 * @param string $text Normalized text.
 * @param array  $csl  CSL-JSON item.
 * @return string|null
 */
function bibliography_builder_recover_locator( $text, $csl ) {
	$placeholder = BIBLIOGRAPHY_BUILDER_LOCATOR_PLACEHOLDER;

	foreach ( bibliography_builder_short_form_family_texts( $csl, $placeholder ) as $sample ) {
		$at = strpos( $sample, $placeholder );

		if ( false === $at ) {
			continue;
		}

		$prefix = substr( $sample, 0, $at );
		$suffix = substr( $sample, $at + strlen( $placeholder ) );

		if (
			strlen( $text ) > strlen( $prefix ) + strlen( $suffix )
			&& str_starts_with( $text, $prefix )
			&& str_ends_with( $text, $suffix )
		) {
			$locator = bibliography_builder_normalize_locator(
				substr( $text, strlen( $prefix ), strlen( $text ) - strlen( $prefix ) - strlen( $suffix ) )
			);

			if ( '' !== $locator ) {
				return $locator;
			}
		}
	}

	if ( preg_match( '/^\[(?:\d+|\?), (.+)\]$/', $text, $match ) ) {
		$locator = bibliography_builder_normalize_locator( $match[1] );

		return '' !== $locator ? $locator : null;
	}

	return null;
}

/**
 * The locator of a citation link: `data-locator`, else recovered from a
 * generated text (`classifyCitation()`'s locator).
 *
 * @param array  $link      Citation link.
 * @param array  $csl       CSL-JSON item.
 * @param string $style_key The bibliography's style key.
 * @return string
 */
function bibliography_builder_citation_link_locator( $link, $csl, $style_key ) {
	if ( null !== $link['locator'] ) {
		return bibliography_builder_normalize_locator( $link['locator'] );
	}

	if ( bibliography_builder_is_generated_short_form( $link['text'], $csl, '', $style_key ) ) {
		return '';
	}

	$recovered = bibliography_builder_recover_locator( $link['text'], $csl );

	return null === $recovered ? '' : $recovered;
}

/**
 * "Ibid." or "Ibid., 40". `getIbidText()`.
 *
 * @param string $locator   Pinpoint.
 * @param string $style_key Style key.
 * @return string
 */
function bibliography_builder_ibid_text( $locator, $style_key = 'chicago-notes-bibliography' ) {
	$printed = bibliography_builder_format_locator( $locator, $style_key );

	return '' !== $printed ? 'Ibid., ' . $printed : 'Ibid.';
}

/**
 * Whether a note holds nothing but its citations, punctuation, and spaces.
 * `noteHoldsOnlyCitations()`.
 *
 * @param string $html  The note's HTML.
 * @param array  $links Its citation links.
 * @return bool
 */
function bibliography_builder_note_holds_only_citations( $html, $links ) {
	$rest   = '';
	$cursor = 0;

	foreach ( $links as $link ) {
		$rest  .= substr( $html, $cursor, $link['start'] - $cursor );
		$cursor = $link['end'];
	}

	$rest .= substr( $html, $cursor );
	$text  = (string) preg_replace( '/<[^>]*>/', ' ', $rest );
	$text  = (string) preg_replace( '/&(?:#\d+|#x[\da-f]+|[a-z][a-z\d]*);/i', ' ', $text );

	return ! preg_match( '/[\p{L}\p{N}]/u', $text );
}

/**
 * The citations in each note, in core's order. `getNotesForPositions()`.
 *
 * @param string[] $order     Footnote IDs in order.
 * @param array    $footnotes Footnotes.
 * @return array<int, array{id: string, citations: array, onlyCitations: bool}>
 */
function bibliography_builder_notes_for_positions( $order, $footnotes ) {
	$by_id = array();

	foreach ( $footnotes as $note ) {
		if ( ! isset( $by_id[ $note['id'] ] ) ) {
			$by_id[ $note['id'] ] = $note['content'];
		}
	}

	$notes = array();

	foreach ( $order as $id ) {
		$content = $by_id[ $id ] ?? '';
		$links   = bibliography_builder_find_citation_links( $content );
		$notes[] = array(
			'id'            => $id,
			'citations'     => array_map(
				static fn( array $link ): array => array(
					'ref'     => $link['ref'],
					'locator' => bibliography_builder_normalize_locator( $link['locator'] ?? '' ),
				),
				$links
			),
			'onlyCitations' => bibliography_builder_note_holds_only_citations( $content, $links ),
		);
	}

	return $notes;
}

/**
 * The position of every citation in a post's notes. `getNotePositions()`.
 *
 * @param array<int, array<string, mixed>> $notes Notes in core's order.
 * @param callable|bool                    $ibid  True, or a test of the entry ID, to use ibid.
 * @return array<int, array{noteId: string, note: int, index: int, ref: string,
 *     locator: string, position: string, firstNote: int}>
 */
function bibliography_builder_note_positions( $notes, $ibid = false ) {
	$allows    = is_callable( $ibid ) ? $ibid : static fn( string $ref ): bool => true === $ibid && '' !== $ref;
	$first     = array();
	$positions = array();
	$previous  = array();

	foreach ( array_values( $notes ) as $note_index => $note ) {
		$number    = $note_index + 1;
		$citations = array();

		foreach ( is_array( $note['citations'] ?? null ) ? $note['citations'] : array() as $citation ) {
			$ref = is_array( $citation ) && is_string( $citation['ref'] ?? null ) ? $citation['ref'] : '';

			if ( '' !== $ref ) {
				$citations[] = array(
					'ref'     => $ref,
					'locator' => is_string( $citation['locator'] ?? null ) ? $citation['locator'] : '',
				);
			}
		}

		foreach ( $citations as $index => $citation ) {
			$ref      = $citation['ref'];
			$position = 'subsequent';

			if ( ! isset( $first[ $ref ] ) ) {
				$first[ $ref ] = $number;
				$position      = 'first';
			} elseif (
				0 === $index
				&& array( $ref ) === $previous
				&& true === (bool) call_user_func( $allows, $ref )
			) {
				$position = 'ibid';
			}

			$positions[] = array(
				'noteId'    => isset( $note['id'] ) && is_string( $note['id'] ) ? $note['id'] : '',
				'note'      => $number,
				'index'     => $index,
				'ref'       => $ref,
				'locator'   => $citation['locator'],
				'position'  => $position,
				'firstNote' => $first[ $ref ],
			);
		}

		$previous = isset( $note['onlyCitations'] ) && false === $note['onlyCitations']
			? array()
			: array_values( array_unique( array_column( $citations, 'ref' ) ) );
	}

	return $positions;
}

/**
 * The citable entries of every bibliography in a post, by block index.
 * `collectCitableBibliographies()`, without sorting: only numeric styles
 * print the entry number, and they list entries as stored.
 *
 * @param array $bibliographies bibliography_builder_collect_blocks() records.
 * @return array<int, array{styleKey: string, ibid: bool, entries: array<string,
 *     array{id: string, number: int, csl: array, styleKey: string, ibid: bool}>}>
 */
function bibliography_builder_note_citable_bibliographies( $bibliographies ) {
	$result = array();

	foreach ( array_values( $bibliographies ) as $index => $bibliography ) {
		$style_key = bibliography_builder_note_style_data( $bibliography['citationStyle'] ?? '' )['key'];
		$ibid      = ! empty( $bibliography['noteIbid'] ) && bibliography_builder_supports_note_ibid( $style_key );
		$entries   = array();
		$number    = 0;

		foreach ( $bibliography['citations'] ?? array() as $citation ) {
			if ( ! is_array( $citation ) || ! isset( $citation['csl'] ) || ! is_array( $citation['csl'] ) ) {
				continue;
			}

			++$number;
			$id = $citation['id'] ?? null;

			if ( ! is_string( $id ) || ! preg_match( '/^\S{1,128}$/u', $id ) || isset( $entries[ $id ] ) ) {
				continue;
			}

			$entries[ $id ] = array(
				'id'       => $id,
				'number'   => $number,
				'csl'      => $citation['csl'],
				'styleKey' => $style_key,
				'ibid'     => $ibid,
			);
		}

		$result[ $index ] = array(
			'styleKey' => $style_key,
			'ibid'     => $ibid,
			'entries'  => $entries,
		);
	}

	return $result;
}

/**
 * The bibliography records of some post content, in block index order, read
 * with the write routes' locator rather than parse_blocks(), so content about
 * to be saved reads exactly as it will be stored.
 *
 * @param string $content Post content.
 * @return array bibliography_builder_collect_blocks() records; empty when the
 *     content cannot be read.
 */
function bibliography_builder_note_bibliographies_in_content( $content ) {
	$ranges = bibliography_builder_locate_bibliography_blocks( $content );

	if ( is_wp_error( $ranges ) ) {
		return array();
	}

	return bibliography_builder_collect_blocks(
		array_map(
			static fn( array $range ): array => array(
				'blockName' => 'bibliography-builder/bibliography',
				'attrs'     => bibliography_builder_write_to_arrays( $range['attrs'] ),
			),
			$ranges
		)
	);
}

/**
 * Render full notes with the formatter: each CSL item sanitized as the
 * `/format` route sanitizes it, then the style's `citation` layout.
 *
 * @param string $style_key Notes style key.
 * @param array  $items     CSL-JSON items.
 * @param array  $locators  Pinpoints, as stored.
 * @return array<int, string>|WP_Error Plain text by position; '' for an item
 *     that cannot be formatted.
 */
function bibliography_builder_render_full_notes( $style_key, $items, $locators ) {
	$sanitized = array();
	$positions = array();

	foreach ( array_values( $items ) as $index => $item ) {
		$clean = bibliography_builder_validate_and_sanitize_csl_item( $item );

		if ( ! is_wp_error( $clean ) ) {
			$sanitized[] = $clean;
			$positions[] = $index;
		}
	}

	$texts = array_fill( 0, count( $items ), '' );

	foreach ( array_chunk( array_keys( $sanitized ), BIBLIOGRAPHY_BUILDER_MAX_FORMAT_ITEMS ) as $chunk ) {
		$rendered = bibliography_builder_format_csl_items(
			array_map( static fn( int $key ) => $sanitized[ $key ], $chunk ),
			$style_key,
			'citation',
			array_map(
				static fn( int $key ): string => bibliography_builder_format_locator(
					$locators[ $positions[ $key ] ] ?? '',
					$style_key
				),
				$chunk
			)
		);

		if ( is_wp_error( $rendered ) ) {
			return $rendered;
		}

		foreach ( array_values( $rendered ) as $offset => $text ) {
			$texts[ $positions[ $chunk[ $offset ] ] ] = is_string( $text ) ? $text : '';
		}
	}

	return $texts;
}

/**
 * Full notes for the note citations of some entries, in both notes styles, so
 * a note written in one still counts as generated after a switch to the
 * other.
 *
 * @param array    $wanted   `{ csl, locator }` pairs.
 * @param callable $renderer `( style_key, items, locators )` to texts.
 * @return array<string, string> Key (bibliography_builder_full_note_key()) to
 *     plain text; keys for notes that could not be rendered are absent.
 */
function bibliography_builder_collect_full_notes( $wanted, $renderer ) {
	$notes = array();

	foreach ( bibliography_builder_note_style_keys() as $style_key ) {
		$items    = array();
		$locators = array();
		$keys     = array();

		foreach ( $wanted as $pair ) {
			$key = bibliography_builder_full_note_key( $style_key, $pair['csl'], $pair['locator'] );

			if ( ! isset( $keys[ $key ] ) ) {
				$keys[ $key ] = count( $items );
				$items[]      = $pair['csl'];
				$locators[]   = $pair['locator'];
			}
		}

		if ( array() === $items ) {
			continue;
		}

		$texts = call_user_func( $renderer, $style_key, $items, $locators );

		if ( ! is_array( $texts ) ) {
			continue;
		}

		foreach ( $keys as $key => $index ) {
			if ( isset( $texts[ $index ] ) && is_string( $texts[ $index ] ) && '' !== $texts[ $index ] ) {
				$notes[ $key ] = $texts[ $index ];
			}
		}
	}

	return $notes;
}

/**
 * A key for one full note.
 *
 * @param string $style_key Style key.
 * @param array  $csl       CSL-JSON item.
 * @param string $locator   Pinpoint.
 * @return string
 */
function bibliography_builder_full_note_key( $style_key, $csl, $locator ) {
	return $style_key . "\0" . $locator . "\0" . md5( (string) wp_json_encode( $csl ) );
}

/**
 * A full note as segments, titles italic as save() finds them.
 * `getFullNoteSegments()`.
 *
 * @param array  $csl       CSL-JSON item.
 * @param string $text      The full note.
 * @param string $style_key Notes style key.
 * @return array<int, array{text: string, italic: bool}>
 */
function bibliography_builder_full_note_segments( $csl, $text, $style_key ) {
	return bibliography_builder_save_display_segments(
		array(
			'csl'           => $csl,
			'formattedText' => $text,
		),
		in_array( $csl['type'] ?? null, bibliography_builder_oscola_roman_title_types(), true ),
		bibliography_builder_save_roman_container_types( $style_key )
	);
}

/**
 * Whether a note citation's text is one Borges writes. `isGeneratedNoteText()`.
 *
 * @param string $text       Normalized text.
 * @param array  $csl        CSL-JSON item.
 * @param string $locator    Pinpoint.
 * @param string $style_key  The bibliography's style key.
 * @param array  $full_notes bibliography_builder_collect_full_notes().
 * @return bool
 */
function bibliography_builder_is_generated_note_text( $text, $csl, $locator, $style_key, $full_notes ) {
	if ( bibliography_builder_is_generated_short_form( $text, $csl, $locator, $style_key ) ) {
		return true;
	}

	foreach ( bibliography_builder_locator_variants( $locator ) as $variant ) {
		$as_typed = '' !== $variant ? 'Ibid., ' . $variant : 'Ibid.';

		if ( $as_typed === $text || bibliography_builder_ibid_text( $variant ) === $text ) {
			return true;
		}
	}

	$sample = bibliography_builder_note_normalize_text(
		bibliography_builder_segments_text(
			bibliography_builder_short_form_segments(
				$csl,
				'oscola',
				array(
					'locator'   => $locator,
					'firstNote' => BIBLIOGRAPHY_BUILDER_NOTE_NUMBER_PLACEHOLDER,
				)
			)
		)
	);
	$parts  = explode( '(n ' . BIBLIOGRAPHY_BUILDER_NOTE_NUMBER_PLACEHOLDER . ')', $sample, 2 );

	if ( 2 === count( $parts ) ) {
		list( $before, $after ) = $parts;

		if (
			str_starts_with( $text, $before . '(n ' )
			&& str_ends_with( $text, $after )
			&& strlen( $text ) >= strlen( $before ) + 3 + strlen( $after )
			&& preg_match(
				'/^\d+\)$/',
				substr( $text, strlen( $before ) + 3, strlen( $text ) - strlen( $before ) - 3 - strlen( $after ) )
			)
		) {
			return true;
		}
	}

	foreach ( bibliography_builder_note_style_keys() as $note_style ) {
		$key = bibliography_builder_full_note_key( $note_style, $csl, $locator );

		$full = isset( $full_notes[ $key ] ) ? bibliography_builder_note_normalize_text( $full_notes[ $key ] ) : null;

		if ( $full === $text ) {
			return true;
		}
	}

	return false;
}

/**
 * The segments a note citation takes. `getNoteCitationSegments()`.
 *
 * @param array  $entry      Citable entry.
 * @param string $locator    Pinpoint.
 * @param array  $form       `position`, `firstNote`, `note`.
 * @param array  $full_notes bibliography_builder_collect_full_notes().
 * @return array<int, array{text: string, italic: bool}>|null Null when the full
 *     note is not available.
 */
function bibliography_builder_note_citation_segments( $entry, $locator, $form, $full_notes ) {
	$style_key = $entry['styleKey'];

	if ( 'ibid' === $form['position'] && bibliography_builder_supports_note_ibid( $style_key ) ) {
		return array( bibliography_builder_segment( bibliography_builder_ibid_text( $locator, $style_key ) ) );
	}

	if ( bibliography_builder_is_note_style( $style_key ) && 'first' === $form['position'] ) {
		$key = bibliography_builder_full_note_key( $style_key, $entry['csl'], $locator );

		return isset( $full_notes[ $key ] )
			? bibliography_builder_full_note_segments( $entry['csl'], $full_notes[ $key ], $style_key )
			: null;
	}

	return bibliography_builder_short_form_segments(
		$entry['csl'],
		$style_key,
		array(
			'locator'   => $locator,
			'number'    => $entry['number'],
			'firstNote' => bibliography_builder_is_note_style( $style_key )
				&& 'first' !== $form['position']
				&& ( $form['note'] ?? 0 ) !== $form['firstNote']
					? $form['firstNote']
					: 0,
		)
	);
}

/**
 * HTML in a canonical form, to tell a real change from escaping: every text
 * run decoded and escaped again, tags as they are.
 *
 * @param string $html HTML.
 * @return string
 */
function bibliography_builder_note_canonical_html( $html ) {
	$parts = preg_split( '/(<[^>]*>)/', $html, -1, PREG_SPLIT_DELIM_CAPTURE );
	$out   = '';

	foreach ( is_array( $parts ) ? $parts : array() as $part ) {
		$out .= '' !== $part && '<' === $part[0]
			? strtolower( $part )
			: bibliography_builder_note_escape_html_text(
				html_entity_decode( $part, ENT_QUOTES | ENT_HTML5, 'UTF-8' )
			);
	}

	return $out;
}

/**
 * Empty counts. `emptyCounts()`, plus `unavailable`: first citations whose
 * full note could not be rendered.
 *
 * @return array<string, int>
 */
function bibliography_builder_note_empty_counts() {
	return array(
		'total'       => 0,
		'updated'     => 0,
		'unchanged'   => 0,
		'reworded'    => 0,
		'stale'       => 0,
		'missing'     => 0,
		'unavailable' => 0,
	);
}

/**
 * Plan the updates to one bibliography's note citations.
 * `planNoteCitationUpdates()`.
 *
 * @param array $args {
 *     Arguments.
 *
 *     @type string   $content         Post content (for the note order).
 *     @type array    $bibliographies  bibliography_builder_collect_blocks() records.
 *     @type int      $index           The bibliography's block index.
 *     @type array    $footnotes       bibliography_builder_parse_footnotes().
 *     @type bool     $includeReworded Replace reworded citations too.
 *     @type callable $renderer        Full-note renderer; defaults to
 *                                     bibliography_builder_render_full_notes().
 *     @type array    $fullNotes       Full notes already rendered (tests).
 *     @type array    $previousCsl     Citation ID => CSL items it printed from
 *                                     before a write; text generated from
 *                                     them counts as generated too.
 * }
 * @return array{footnotes: array|null, counts: array<string, int>, citations: array} The new
 *     footnotes (null when none change), counts, and one record per note
 *     citation of this bibliography (`noteId`, `note`, `ref`, `status`).
 */
function bibliography_builder_plan_note_citation_updates( $args ) {
	$counts    = bibliography_builder_note_empty_counts();
	$footnotes = $args['footnotes'] ?? null;
	$citable   = bibliography_builder_note_citable_bibliographies( $args['bibliographies'] ?? array() );
	$index     = (int) ( $args['index'] ?? 0 );
	$previous  = isset( $args['previousCsl'] ) && is_array( $args['previousCsl'] ) ? $args['previousCsl'] : array();
	$empty     = array(
		'footnotes' => null,
		'counts'    => $counts,
		'citations' => array(),
	);

	if (
		! is_array( $footnotes )
		|| array() === $footnotes
		|| ! isset( $citable[ $index ] )
		|| array() === $citable[ $index ]['entries']
	) {
		return $empty;
	}

	$entries   = $citable[ $index ]['entries'];
	$known     = array();
	$ibid_refs = array();

	foreach ( $citable as $bibliography ) {
		foreach ( $bibliography['entries'] as $id => $entry ) {
			$known[ $id ] = true;

			if ( $entry['ibid'] ) {
				$ibid_refs[ $id ] = true;
			}
		}
	}

	$order   = bibliography_builder_footnote_order( (string) ( $args['content'] ?? '' ) );
	$numbers = array();

	// 1-based note numbers by footnote ID.
	foreach ( array_values( $order ) as $position => $id ) {
		$numbers[ $id ] = $position + 1;
	}

	$positions = array();

	foreach ( bibliography_builder_note_positions(
		bibliography_builder_notes_for_positions( $order, $footnotes ),
		static fn( string $ref ): bool => isset( $ibid_refs[ $ref ] )
	) as $position ) {
		$positions[ $position['noteId'] . "\0" . $position['index'] ] = $position;
	}

	// First pass: every link of this bibliography, with its locator, and the
	// full notes they need.
	$links  = array();
	$wanted = array();

	foreach ( $footnotes as $note_index => $note ) {
		foreach ( bibliography_builder_find_citation_links( $note['content'] ) as $link_index => $link ) {
			if ( ! isset( $entries[ $link['ref'] ] ) ) {
				continue;
			}

			$entry   = $entries[ $link['ref'] ];
			$earlier = $previous[ $link['ref'] ] ?? array();

			// Legacy links keep the locator only in their text, written from
			// the CSL they had then.
			$locator = bibliography_builder_citation_link_locator(
				$link,
				array() !== $earlier ? $earlier[0] : $entry['csl'],
				$entry['styleKey']
			);

			$links[ $note_index ][ $link_index ] = $locator;

			foreach ( array_merge( array( $entry['csl'] ), $earlier ) as $csl ) {
				$wanted[] = array(
					'csl'     => $csl,
					'locator' => $locator,
				);
			}
		}
	}

	$full_notes = isset( $args['fullNotes'] ) && is_array( $args['fullNotes'] )
		? $args['fullNotes']
		: bibliography_builder_collect_full_notes(
			$wanted,
			isset( $args['renderer'] ) && is_callable( $args['renderer'] )
				? $args['renderer']
				: 'bibliography_builder_render_full_notes'
		);

	$changed   = false;
	$next      = array();
	$citations = array();

	foreach ( $footnotes as $note_index => $note ) {
		$found = bibliography_builder_find_citation_links( $note['content'] );

		if ( array() === $found ) {
			$next[] = $note;
			continue;
		}

		$output = '';
		$cursor = 0;

		foreach ( $found as $link_index => $link ) {
			if ( ! isset( $entries[ $link['ref'] ] ) ) {
				if ( ! isset( $known[ $link['ref'] ] ) ) {
					++$counts['missing'];
				}

				continue;
			}

			++$counts['total'];

			$entry  = $entries[ $link['ref'] ];
			$record = array(
				'noteId' => $note['id'],
				'note'   => $numbers[ $note['id'] ] ?? null,
				'ref'    => $link['ref'],
			);

			if ( ! isset( $numbers[ $note['id'] ] ) ) {
				// A note with no marker in the post is not shown; leave it.
				++$counts['unchanged'];
				$citations[] = $record + array( 'status' => 'hidden' );
				continue;
			}

			$locator   = $links[ $note_index ][ $link_index ];
			$generated = false;

			foreach ( array_merge( array( $entry['csl'] ), $previous[ $link['ref'] ] ?? array() ) as $csl ) {
				if ( bibliography_builder_is_generated_note_text(
					$link['text'],
					$csl,
					$locator,
					$entry['styleKey'],
					$full_notes
				) ) {
					$generated = true;
					break;
				}
			}

			if ( ! $generated ) {
				++$counts['reworded'];

				if ( empty( $args['includeReworded'] ) ) {
					$citations[] = $record + array( 'status' => 'reworded' );
					continue;
				}
			}

			$number   = $numbers[ $note['id'] ];
			$position = $positions[ $note['id'] . "\0" . $link_index ] ?? array(
				'position'  => 'first',
				'firstNote' => $number,
				'note'      => $number,
			);
			$segments = bibliography_builder_note_citation_segments( $entry, $locator, $position, $full_notes );

			if ( null === $segments || array() === $segments ) {
				++$counts['unchanged'];
				++$counts['unavailable'];
				$citations[] = $record + array( 'status' => 'unavailable' );
				continue;
			}

			$open_tag  = bibliography_builder_set_locator_on_tag( $link['openTag'], $locator );
			$inner     = bibliography_builder_segments_to_html( $segments );
			$same_text = bibliography_builder_note_canonical_html( $inner )
				=== bibliography_builder_note_canonical_html( $link['innerHtml'] );

			if ( $same_text && $open_tag === $link['openTag'] ) {
				++$counts['unchanged'];
				$citations[] = $record + array( 'status' => $generated ? 'current' : 'reworded' );
				continue;
			}

			if ( $generated && ! $same_text ) {
				++$counts['stale'];
			}

			++$counts['updated'];
			$status      = $same_text ? 'current' : 'stale';
			$citations[] = $record + array( 'status' => $generated ? $status : 'reworded' );
			$output     .= substr( $note['content'], $cursor, $link['start'] - $cursor ) . $open_tag . $inner . '</a>';
			$cursor      = $link['end'];
		}

		if ( 0 === $cursor ) {
			$next[] = $note;
			continue;
		}

		$changed = true;
		$next[]  = array_merge( $note, array( 'content' => $output . substr( $note['content'], $cursor ) ) );
	}

	return array(
		'footnotes' => $changed ? $next : null,
		'counts'    => $counts,
		'citations' => $citations,
	);
}

/**
 * The post's `footnotes` meta, as stored.
 *
 * @param int $post_id Post ID.
 * @return string Meta value, or '' when there is none.
 */
function bibliography_builder_get_footnotes_meta( $post_id ) {
	$raw = get_post_meta( $post_id, 'footnotes', true );

	return is_string( $raw ) ? $raw : '';
}

/**
 * What each citation of a bibliography printed from before a write: citation
 * ID => the CSL items of the entries it had or absorbed, for those whose CSL
 * the write changed. Note text written from the old CSL is still Borges's
 * own, so the plan updates it instead of keeping it as reworded.
 *
 * @since 1.27.0
 *
 * @param array $before  Block attributes before the write (plain arrays).
 * @param array $after   Block attributes after it.
 * @param array $repoint Old citation ID => the ID that replaced it.
 * @return array<string, array<int, array>>
 */
function bibliography_builder_note_previous_csl( $before, $after, $repoint = array() ) {
	$now = array();

	foreach ( (array) ( $after['citations'] ?? array() ) as $citation ) {
		$id = bibliography_builder_get_citation_id( $citation );

		if ( null !== $id ) {
			$now[ $id ] = bibliography_builder_citation_csl( $citation );
		}
	}

	$previous = array();

	foreach ( (array) ( $before['citations'] ?? array() ) as $citation ) {
		$id = bibliography_builder_get_citation_id( $citation );

		if ( null === $id ) {
			continue;
		}

		$target = isset( $repoint[ $id ] ) ? (string) $repoint[ $id ] : $id;
		$csl    = bibliography_builder_citation_csl( $citation );

		if ( isset( $now[ $target ] ) && $now[ $target ] !== $csl ) {
			$previous[ $target ][] = $csl;
		}
	}

	return $previous;
}

/**
 * Point citation links at other entries: each link whose
 * `data-bibliography-ref` is a key of the map gets the mapped ID there and
 * in its `#ref-…` href. Bulk deduplicate uses it to move links from a
 * removed copy to the copy it keeps.
 *
 * @since 1.27.0
 *
 * @param string                $html HTML.
 * @param array<string, string> $map  Old citation ID => new citation ID.
 * @return string
 */
function bibliography_builder_repoint_citation_links( $html, $map ) {
	if ( array() === $map ) {
		return $html;
	}

	foreach ( array_reverse( bibliography_builder_find_citation_links( $html ) ) as $link ) {
		if ( ! isset( $map[ $link['ref'] ] ) ) {
			continue;
		}

		$escaped = bibliography_builder_note_escape_html_text( $map[ $link['ref'] ] );
		$id      = str_replace( '"', '&quot;', $escaped );
		$tag     = (string) preg_replace_callback(
			'/\sdata-bibliography-ref\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s"\'=<>`]+)/i',
			static fn(): string => ' data-bibliography-ref="' . $id . '"',
			$link['openTag'],
			1
		);
		$tag     = (string) preg_replace_callback(
			'/\shref\s*=\s*(?:"#ref-[^"]*"|\'#ref-[^\']*\'|#ref-[^\s"\'=<>`]+)/i',
			static fn(): string => ' href="#ref-' . $id . '"',
			$tag,
			1
		);
		$html    = substr_replace( $html, $tag, $link['start'], strlen( $link['openTag'] ) );
	}

	return $html;
}

/**
 * Bring the generated note citations of some bibliographies up to date, for
 * content that is about to be saved. Each bibliography is planned in turn
 * over the notes the one before it left.
 *
 * @param string $content  Post content as it will be saved.
 * @param string $raw      The post's `footnotes` meta.
 * @param int[]  $indices  Block indices of the bibliographies to update.
 * @param array  $options  `renderer`, `includeReworded`, `repoint`
 *                         (old citation ID => new), applied to every
 *                         note's links before planning, and `previousCsl`
 *                         (block index => bibliography_builder_note_previous_csl()).
 * @return array{meta: string|null, notes: array<int, array<string, int>>} The
 *     new meta value (null when no note changes) and counts by block index.
 */
function bibliography_builder_refresh_note_citations( $content, $raw, $indices, $options = array() ) {
	$footnotes = bibliography_builder_parse_footnotes( $raw );
	$result    = array(
		'meta'  => null,
		'notes' => array(),
	);

	if (
		! is_array( $footnotes )
		|| array() === $footnotes
		|| false === strpos( $raw, BIBLIOGRAPHY_BUILDER_CITATION_LINK_CLASS )
	) {
		return $result;
	}

	$bibliographies = bibliography_builder_note_bibliographies_in_content( $content );
	$changed        = false;
	$repoint        = isset( $options['repoint'] ) && is_array( $options['repoint'] ) ? $options['repoint'] : array();

	foreach ( $footnotes as $position => $note ) {
		$moved = bibliography_builder_repoint_citation_links( $note['content'], $repoint );

		if ( $moved !== $note['content'] ) {
			$footnotes[ $position ]['content'] = $moved;
			$changed                           = true;
		}
	}

	foreach ( array_unique( array_map( 'intval', $indices ) ) as $index ) {
		$plan = bibliography_builder_plan_note_citation_updates(
			array(
				'content'         => $content,
				'bibliographies'  => $bibliographies,
				'index'           => $index,
				'footnotes'       => $footnotes,
				'includeReworded' => ! empty( $options['includeReworded'] ),
				'renderer'        => $options['renderer'] ?? null,
				'previousCsl'     => $options['previousCsl'][ $index ] ?? array(),
			)
		);

		if ( $plan['counts']['total'] > 0 ) {
			$result['notes'][ $index ] = $plan['counts'];
		}

		if ( null !== $plan['footnotes'] ) {
			$footnotes = $plan['footnotes'];
			$changed   = true;
		}
	}

	if ( $changed ) {
		$decoded = json_decode( $raw, true );
		$by_id   = array();

		foreach ( $footnotes as $note ) {
			$by_id[ $note['id'] ] = $note['content'];
		}

		// Keep every stored note's other keys and order; change only content.
		foreach ( $decoded as $position => $note ) {
			if ( is_array( $note ) && is_string( $note['id'] ?? null ) && isset( $by_id[ $note['id'] ] ) ) {
				$decoded[ $position ]['content'] = $by_id[ $note['id'] ];
			}
		}

		$result['meta'] = (string) wp_json_encode(
			$decoded,
			JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_LINE_TERMINATORS
		);
	}

	return $result;
}

/**
 * Report a bibliography's note citations for the validation report and
 * `wp borges validate`: what an update would change, without changing it.
 *
 * @param WP_Post|object $post  Post.
 * @param int            $index The bibliography's block index.
 * @return array{counts: array<string, int>, citations: array}
 */
function bibliography_builder_note_citation_report( $post, $index ) {
	$content = (string) $post->post_content;
	$plan    = bibliography_builder_plan_note_citation_updates(
		array(
			'content'        => $content,
			'bibliographies' => bibliography_builder_note_bibliographies_in_content( $content ),
			'index'          => $index,
			'footnotes'      => bibliography_builder_parse_footnotes(
				bibliography_builder_get_footnotes_meta( $post->ID )
			),
		)
	);

	return array(
		'counts'    => $plan['counts'],
		'citations' => $plan['citations'],
	);
}

/**
 * How many note citations cite each bibliography of a post, by block index:
 * a cheap count for the read model, with no formatting.
 *
 * @param WP_Post|object $post           Post.
 * @param array          $bibliographies bibliography_builder_collect_blocks() records.
 * @return array<int, int>
 */
function bibliography_builder_count_note_citations( $post, $bibliographies ) {
	$counts = array_fill( 0, count( $bibliographies ), 0 );
	$raw    = bibliography_builder_get_footnotes_meta( $post->ID );

	if ( false === strpos( $raw, BIBLIOGRAPHY_BUILDER_CITATION_LINK_CLASS ) ) {
		return $counts;
	}

	$owners = array();

	foreach ( array_values( $bibliographies ) as $index => $bibliography ) {
		foreach ( $bibliography['citations'] as $citation ) {
			$id = is_array( $citation ) && is_string( $citation['id'] ?? null ) ? $citation['id'] : '';

			if ( '' !== $id && ! isset( $owners[ $id ] ) ) {
				$owners[ $id ] = $index;
			}
		}
	}

	$shown = array_flip( bibliography_builder_footnote_order( (string) $post->post_content ) );

	foreach ( bibliography_builder_parse_footnotes( $raw ) ?? array() as $note ) {
		if ( ! isset( $shown[ $note['id'] ] ) ) {
			continue;
		}

		foreach ( bibliography_builder_find_citation_links( $note['content'] ) as $link ) {
			if ( isset( $owners[ $link['ref'] ] ) ) {
				++$counts[ $owners[ $link['ref'] ] ];
			}
		}
	}

	return $counts;
}
