/**
 * Page locators, printed in each style's own form.
 *
 * A Cite link keeps its locator as the writer typed it, in `data-locator`
 * (src/formats/citation.js). Styles disagree on whether a page number takes a
 * label: APA 7, Harvard, ABNT, IEEE, and Vancouver write "p. 12" and
 * "pp. 12–14"; Chicago, MLA 9, and OSCOLA write the bare number. So the
 * stored value is read, not printed: a page locator, with or without a "p." or
 * "pp." in front, prints with the label only in the styles that flag
 * `pageLabel` in includes/styles.json. Anything else ("chap. 3", "§ 4",
 * "n. 7", "[47]") is not a page, and prints as typed in every style.
 *
 * Nothing is migrated: a citation saved with "p. 12" under APA keeps that
 * `data-locator`, prints "(Illich 12)" after a switch to MLA 9, and "p. 12"
 * again after a switch back. See issue #349.
 *
 * @since 1.24.1
 */

import { getStyleDefinition } from './formatting/style-registry';
import { stripInlineMarkup } from './formatting';

/**
 * A page label at the start of a locator: "p.", "pp.", "p", "pp", "pg.",
 * "pgs.", "page", or "pages", then at least one more character. A bare
 * "p" or "pp" needs a space after it, so "pp12" is not read as a label.
 */
const PAGE_LABEL = /^(?:pp?\.|pgs?\.|pages?\s|pp?\s)\s*(?=\S)/i;

/**
 * One page: digits with an optional letter, "f", or "ff" ("12", "12a",
 * "12f", "12ff"), or a well-formed roman numeral ("xiv", not "civil").
 */
const PAGE =
	'(?:\\d+(?:ff?|[a-z])?|(?=[ivxlcdm])m{0,4}(?:cm|cd|d?c{0,3})(?:xc|xl|l?x{0,3})(?:ix|iv|v?i{0,3}))';

/**
 * Pages: one page, or pages joined by a hyphen, a dash, a comma, an
 * ampersand, or "and".
 */
const PAGES = new RegExp(
	`^${ PAGE }(?:\\s*(?:[-‐‑‒–—,&]|\\band\\b)\\s*${ PAGE })*$`,
	'i'
);

/**
 * More than one page: a range, a list, or "ff" ("12ff" is "pp. 12ff").
 */
const PLURAL_PAGES = /[-‐‑‒–—,&]|\band\b|\dff$/i;

/**
 * @typedef {Object} ParsedLocator
 * @property {boolean} page  Whether the locator names pages.
 * @property {string}  value The pages without a label when `page` is true;
 *                           otherwise the locator as typed.
 */

/**
 * A locator as citations store it: plain text, spaces collapsed, trimmed.
 *
 * @param {unknown} value Locator as typed.
 * @return {string} Normalized locator, or an empty string.
 */
export function cleanLocator( value ) {
	if ( typeof value !== 'string' && typeof value !== 'number' ) {
		return '';
	}

	return stripInlineMarkup( String( value ) ).replace( /\s+/g, ' ' ).trim();
}

/**
 * Read a locator: is it a page or pages, and what is the bare value?
 *
 * A locator with a page label ("p. 12", "pp. 12–14", "page 3") is a page
 * whatever follows the label. A locator with no label is a page when it looks
 * like page numbers ("12", "12–14", "xiv", "12, 15"). Everything else is not.
 *
 * @param {unknown} value Locator as typed or stored.
 * @return {ParsedLocator} Parsed locator.
 */
export function parseLocator( value ) {
	const clean = cleanLocator( value );
	const labelled = clean.match( PAGE_LABEL );

	if ( labelled ) {
		return { page: true, value: clean.slice( labelled[ 0 ].length ) };
	}

	return { page: clean !== '' && PAGES.test( clean ), value: clean };
}

/**
 * Pages with a "p." or "pp." label.
 *
 * @param {string} pages Bare pages.
 * @return {string} Labelled pages.
 */
function withPageLabel( pages ) {
	return `${ PLURAL_PAGES.test( pages ) ? 'pp.' : 'p.' } ${ pages }`;
}

/**
 * Whether a style labels page locators ("p. 12" rather than "12").
 *
 * @param {string} styleKey Style key.
 * @return {boolean} True when it does.
 */
export function stylePrintsPageLabel( styleKey ) {
	return getStyleDefinition( styleKey ).pageLabel === true;
}

/**
 * A locator as a style prints it.
 *
 * @param {unknown} value    Locator as typed or stored.
 * @param {string}  styleKey Style key.
 * @return {string} Printed locator, or an empty string.
 */
export function formatLocator( value, styleKey ) {
	const parsed = parseLocator( value );

	if ( ! parsed.page ) {
		return parsed.value;
	}

	return stylePrintsPageLabel( styleKey )
		? withPageLabel( parsed.value )
		: parsed.value;
}

/**
 * Every form a locator has printed in: as typed (what every style printed
 * before 1.24.1), and, for pages, with and without the label. Used to tell a
 * citation the editor generated from one a writer reworded.
 *
 * @param {unknown} value Locator as stored.
 * @return {string[]} Distinct forms, the typed one first; `['']` for none.
 */
export function getLocatorVariants( value ) {
	const clean = cleanLocator( value );
	const parsed = parseLocator( clean );
	const variants = [ clean ];

	if ( parsed.page ) {
		variants.push( parsed.value, withPageLabel( parsed.value ) );
	}

	return [ ...new Set( variants ) ];
}
