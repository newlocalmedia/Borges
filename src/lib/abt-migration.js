/**
 * Convert Academic Blogger's Toolkit citations into a Borges bibliography.
 *
 * Loaded as its own chunk, only for posts that hold the toolkit's
 * references (./abt-migration-detect.js). It shows one notice; when the
 * writer chooses Convert:
 *
 * - The references the post cites (all of them when the post cites none)
 *   become a Borges bibliography in the closest Borges style, formatted the
 *   way a paste of CSL-JSON is.
 * - Each in-text citation (`<span class="abt-citation" data-items>`, or the
 *   older `abt_cite` with `data-reflist`) becomes a Borges Cite link per
 *   cited work, with Borges's short form as its text.
 * - The toolkit's bibliography block is replaced by the Borges block, in
 *   place; without one, the Borges block is added at the end.
 *
 * The result is an ordinary unsaved edit: the writer reviews it and saves,
 * or undoes it. The toolkit's footnotes and static bibliographies stay as
 * they are, and its post meta is never changed.
 */

import { __, _n, sprintf } from '@wordpress/i18n';
import { createBlock } from '@wordpress/blocks';

import { createCitationId } from './citation-id';
import { MAX_CITATIONS_PER_BIBLIOGRAPHY } from './citation-limits';
import { getShortFormText } from './citation-short-form';
import {
	CITATION_LINK_CLASS,
	escapeHtmlText,
	mapHtmlInValue,
} from './citation-update';
import { validateAndSanitizeCsl } from './csl-sanitize';
import { formatBibliographyEntries } from './formatting/csl';
import { DEFAULT_CITATION_STYLE, getDefaultHeadingText } from './formatting';
import { normalizeDoiValueForLookup } from './parser-identifiers';
import { sortCitations } from './sorter';
import { ABT_FIELD } from './abt-migration-detect';

const EDITOR_STORE = 'core/editor';
const BLOCK_EDITOR_STORE = 'core/block-editor';
const NOTICES_STORE = 'core/notices';

const BIBLIOGRAPHY_BLOCK_NAME = 'bibliography-builder/bibliography';
const ABT_BIBLIOGRAPHY_BLOCK_NAME = 'abt/bibliography';

export const ABT_NOTICE_ID = 'bibliography-builder-abt-migration';

/**
 * The toolkit's citation styles (CSL style IDs) that Borges has, by
 * prefix, most specific first. Anything else gets Borges's default style.
 */
const STYLE_PREFIXES = [
	[ 'chicago-author-date', 'chicago-author-date' ],
	[ 'chicago-note', 'chicago-notes-bibliography' ],
	[ 'chicago-fullnote', 'chicago-notes-bibliography' ],
	[ 'apa', 'apa-7' ],
	[ 'american-psychological-association', 'apa-7' ],
	[ 'modern-language-association', 'mla-9' ],
	[ 'harvard', 'harvard' ],
	[ 'ieee', 'ieee' ],
	[ 'vancouver', 'vancouver' ],
	[ 'american-medical-association', 'ama-11' ],
	[ 'nature', 'nature' ],
	[ 'oscola', 'oscola' ],
	[ 'associacao-brasileira-de-normas-tecnicas', 'abnt' ],
];

/** Start tags of the toolkit's in-text citations, current and older. */
const CITATION_START_TAG =
	/<span\b[^>]*\bclass="[^"]*\b(?:abt-citation|abt_cite)\b[^"]*"[^>]*>/g;

/**
 * The Borges style closest to a toolkit style.
 *
 * @param {string} styleId The toolkit's CSL style ID.
 * @return {string} A Borges style key.
 */
export function getBorgesStyleKey( styleId ) {
	const id = typeof styleId === 'string' ? styleId : '';
	const match = STYLE_PREFIXES.find( ( [ prefix ] ) =>
		id.startsWith( prefix )
	);

	return match ? match[ 1 ] : DEFAULT_CITATION_STYLE;
}

/**
 * The reference IDs one citation start tag holds.
 *
 * @param {string} startTag The span's start tag.
 * @return {string[]} IDs, in the citation's order.
 */
export function getCitedIds( startTag ) {
	const template = document.createElement( 'template' );

	template.innerHTML = `${ startTag }</span>`;

	const span = /** @type {HTMLElement|null} */ (
		template.content.firstElementChild
	);

	try {
		const ids = JSON.parse(
			span?.dataset.items || span?.dataset.reflist || '[]'
		);

		return Array.isArray( ids ) ? ids.map( String ) : [];
	} catch {
		return [];
	}
}

/**
 * Where the span that starts at an index ends, counting nested spans.
 *
 * @param {string} html HTML.
 * @param {number} from Index just after the start tag.
 * @return {number} Index just after the matching `</span>`, or -1.
 */
function findSpanEnd( html, from ) {
	const tags = /<span\b[^>]*>|<\/span>/g;
	let depth = 1;
	let match;

	tags.lastIndex = from;

	while ( ( match = tags.exec( html ) ) ) {
		depth += match[ 0 ] === '</span>' ? -1 : 1;

		if ( depth === 0 ) {
			return tags.lastIndex;
		}
	}

	return -1;
}

/**
 * Replace the toolkit's citations in one HTML string.
 *
 * @param {string}                         html    HTML.
 * @param {(ids: string[]) => string|null} replace HTML for a citation's
 *                                                 references, or null to leave the citation as it is.
 * @return {string} HTML.
 */
export function replaceAbtCitations( html, replace ) {
	let output = '';
	let cursor = 0;
	let match;

	CITATION_START_TAG.lastIndex = 0;

	while ( ( match = CITATION_START_TAG.exec( html ) ) ) {
		const end = findSpanEnd( html, CITATION_START_TAG.lastIndex );
		const replacement =
			end === -1 ? null : replace( getCitedIds( match[ 0 ] ) );

		if ( replacement !== null ) {
			output += html.slice( cursor, match.index ) + replacement;
			cursor = end;
			CITATION_START_TAG.lastIndex = end;
		}
	}

	return output + html.slice( cursor );
}

/**
 * Every block in a tree, depth first, as a flat list.
 *
 * @param {Array} blocks Block tree.
 * @return {Array} Blocks.
 */
function flattenBlocks( blocks ) {
	return blocks.flatMap( ( block ) => [
		block,
		...flattenBlocks( block.innerBlocks || [] ),
	] );
}

/**
 * Whether a block is the toolkit's bibliography, registered or not.
 *
 * @param {Object} block Block.
 * @return {boolean} True for the toolkit's dynamic bibliography.
 */
function isAbtBibliography( block ) {
	return (
		block.name === ABT_BIBLIOGRAPHY_BLOCK_NAME ||
		block.attributes?.originalName === ABT_BIBLIOGRAPHY_BLOCK_NAME
	);
}

/**
 * The toolkit bibliography's heading, from its attributes or saved markup.
 *
 * @param {Object} block The toolkit's bibliography block.
 * @return {{text: string, level: number}|null} Heading, or null.
 */
function getAbtHeading( block ) {
	if ( typeof block.attributes?.heading === 'string' ) {
		return block.attributes.heading
			? {
					text: block.attributes.heading,
					level: Number( block.attributes.headingLevel ) || 3,
				}
			: null;
	}

	const template = document.createElement( 'template' );

	template.innerHTML = block.attributes?.originalContent || '';

	const heading = template.content.querySelector(
		'.abt-bibliography__heading'
	);

	return heading?.textContent
		? {
				text: heading.textContent,
				level: Number( heading.tagName.slice( 1 ) ) || 3,
			}
		: null;
}

/**
 * Collect the post's cited reference IDs, in first-cited order.
 *
 * @param {Array} blocks Block tree.
 * @return {string[]} IDs.
 */
export function collectCitedIds( blocks ) {
	const seen = new Set();

	for ( const block of flattenBlocks( blocks ) ) {
		mapHtmlInValue( block.attributes || {}, ( html ) => {
			replaceAbtCitations( html, ( ids ) => {
				ids.forEach( ( id ) => seen.add( id ) );

				return null;
			} );

			return html;
		} );
	}

	return [ ...seen ];
}

/**
 * Borges entries for the toolkit's references.
 *
 * @param {Array}    references The toolkit's CSL-JSON items.
 * @param {string[]} citedIds   Cited IDs; empty to take every reference.
 * @return {{entries: Array, idMap: Map<string, string>, skipped: number}}
 *     Entries (unformatted), the toolkit-to-Borges ID map, and how many
 *     cited references were left out (unreadable, or over the limit). A
 *     work cited under two IDs with one DOI becomes one entry.
 */
export function buildEntries( references, citedIds ) {
	const byId = new Map(
		references
			.filter( ( item ) => item && typeof item === 'object' )
			.map( ( item ) => [ String( item.id ), item ] )
	);
	const ids = citedIds.length
		? citedIds.filter( ( id ) => byId.has( id ) )
		: [ ...byId.keys() ];
	const entries = [];
	const idMap = new Map();
	const doiIds = new Map();
	let skipped = 0;

	for ( const id of ids ) {
		let csl;

		try {
			csl = validateAndSanitizeCsl( byId.get( id ) );
		} catch {
			skipped++;
			continue;
		}

		const doi =
			typeof csl.DOI === 'string'
				? normalizeDoiValueForLookup( csl.DOI )
				: '';

		// The same work cited under two IDs becomes one entry.
		if ( doi && doiIds.has( doi ) ) {
			idMap.set( id, doiIds.get( doi ) );
			continue;
		}

		if ( entries.length >= MAX_CITATIONS_PER_BIBLIOGRAPHY ) {
			skipped++;
			continue;
		}

		const entry = {
			id: createCitationId(),
			csl,
			formattedText: null,
			displayOverride: null,
			inputFormat: 'csl-json',
			parseWarnings: [],
		};

		entries.push( entry );
		idMap.set( id, entry.id );

		if ( doi ) {
			doiIds.set( doi, entry.id );
		}
	}

	return { entries, idMap, skipped };
}

/**
 * A Borges Cite link for one entry.
 *
 * @param {Object} entry Citation entry.
 * @param {string} text  Link text.
 * @return {string} HTML.
 */
function citeLink( entry, text ) {
	const id = escapeHtmlText( entry.id ).replace( /"/g, '&quot;' );

	return `<a class="${ CITATION_LINK_CLASS } h-cite" href="#ref-${ id }" data-bibliography-ref="${ id }">${ escapeHtmlText(
		text
	) }</a>`;
}

/** @typedef {(items: Array, styleKey: string) => Promise<string[]>} Formatter */

/**
 * Convert the post's blocks.
 *
 * @param {Array}     blocks   Block tree.
 * @param {Object}    abt      The REST field: `{ references, style }`.
 * @param {Formatter} [format] Formats CSL items.
 * @return {Promise<{blocks: Array, entries: number, citations: number,
 *     skipped: number}|null>} The new block tree and counts, or null when
 *     no reference could be converted.
 */
export async function convertAbtBlocks(
	blocks,
	abt,
	format = formatBibliographyEntries
) {
	const { entries, idMap, skipped } = buildEntries(
		Array.isArray( abt?.references ) ? abt.references : [],
		collectCitedIds( blocks )
	);

	if ( ! entries.length ) {
		return null;
	}

	const styleKey = getBorgesStyleKey( abt?.style );
	const formatted = await format(
		entries.map( ( entry ) => entry.csl ),
		styleKey
	);
	const citations = sortCitations(
		entries.map( ( entry, index ) => ( {
			...entry,
			formattedText: formatted[ index ] ?? null,
		} ) ),
		styleKey
	);
	const byId = new Map(
		citations.map( ( entry, index ) => [ entry.id, { entry, index } ] )
	);
	let citationCount = 0;

	const replace = ( ids ) => {
		const links = [ ...new Set( ids.map( ( id ) => idMap.get( id ) ) ) ]
			.filter( Boolean )
			.map( ( borgesId ) => {
				const { entry, index } = byId.get( borgesId );

				return citeLink(
					entry,
					getShortFormText( entry.csl, styleKey, {
						number: index + 1,
					} )
				);
			} );

		if ( ! links.length ) {
			return null;
		}

		citationCount++;

		return links.join( '; ' );
	};

	let heading = null;
	let placed = false;
	const bibliography = () =>
		createBlock( BIBLIOGRAPHY_BLOCK_NAME, {
			citationStyle: styleKey,
			headingText: heading?.text ?? getDefaultHeadingText( styleKey ),
			...( heading
				? { headingLevel: Math.min( 6, Math.max( 2, heading.level ) ) }
				: {} ),
			citations,
		} );

	const convert = ( list ) =>
		list.map( ( block ) => {
			if ( ! placed && isAbtBibliography( block ) ) {
				placed = true;
				heading = getAbtHeading( block );

				return bibliography();
			}

			const { value: attributes } = mapHtmlInValue(
				block.attributes || {},
				( html ) => replaceAbtCitations( html, replace )
			);
			const innerBlocks = convert( block.innerBlocks || [] );

			return { ...block, attributes, innerBlocks };
		} );

	const next = convert( blocks );

	return {
		blocks: placed ? next : [ ...next, bibliography() ],
		entries: citations.length,
		citations: citationCount,
		skipped,
	};
}

/**
 * Convert the post in the editor, and report the result.
 *
 * @param {Object} registry Registry with select and dispatch.
 */
export async function runAbtMigration( registry ) {
	const editor = registry.select( EDITOR_STORE );
	const notices = registry.dispatch( NOTICES_STORE );
	const result = await convertAbtBlocks(
		registry.select( BLOCK_EDITOR_STORE ).getBlocks(),
		editor.getEditedPostAttribute( ABT_FIELD )
	);

	notices.removeNotice( ABT_NOTICE_ID );

	if ( ! result ) {
		notices.createNotice(
			'warning',
			__(
				'None of this post’s Academic Blogger’s Toolkit references could be read, so nothing was converted.',
				'borges-bibliography-builder'
			),
			{ id: ABT_NOTICE_ID }
		);
		return;
	}

	registry.dispatch( EDITOR_STORE ).resetEditorBlocks( result.blocks );

	const message = [
		sprintf(
			/* translators: 1: number of sources, 2: number of in-text citations. */
			__(
				'Converted %1$s and %2$s to Borges. Review the post, then save it, or undo to go back.',
				'borges-bibliography-builder'
			),
			sprintf(
				/* translators: %d: number of sources. */
				_n(
					'%d source',
					'%d sources',
					result.entries,
					'borges-bibliography-builder'
				),
				result.entries
			),
			sprintf(
				/* translators: %d: number of in-text citations. */
				_n(
					'%d in-text citation',
					'%d in-text citations',
					result.citations,
					'borges-bibliography-builder'
				),
				result.citations
			)
		),
		result.skipped
			? sprintf(
					/* translators: %d: number of references left out. */
					_n(
						'%d reference was left out because it could not be read or went over the 200-source limit.',
						'%d references were left out because they could not be read or went over the 200-source limit.',
						result.skipped,
						'borges-bibliography-builder'
					),
					result.skipped
				)
			: '',
	]
		.filter( Boolean )
		.join( ' ' );

	notices.createNotice( 'success', message, { id: ABT_NOTICE_ID } );
}

/**
 * Show the offer to convert.
 *
 * @param {Object} registry Registry with select and dispatch.
 */
export function offerAbtMigration( registry ) {
	registry
		.dispatch( NOTICES_STORE )
		.createNotice(
			'info',
			__(
				'This post has citations from Academic Blogger’s Toolkit. Borges can turn them into a Borges bibliography with linked in-text citations. Nothing is saved until you save the post.',
				'borges-bibliography-builder'
			),
			{
				id: ABT_NOTICE_ID,
				isDismissible: true,
				actions: [
					{
						label: __(
							'Convert to Borges',
							'borges-bibliography-builder'
						),
						onClick: () => runAbtMigration( registry ),
					},
				],
			}
		);
}
