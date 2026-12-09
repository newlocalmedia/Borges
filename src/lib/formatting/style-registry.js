import styleData from '../../../includes/styles.json';

// The style table lives in includes/styles.json, which the PHP formatter, the
// PHP save() port, and the write routes read too.
// A style's `groups` (OSCOLA's tables of cases, legislation, and treaties)
// are read by src/lib/bibliography-groups.js.

export const DEFAULT_CITATION_STYLE = styleData.defaultStyle;

export const STYLE_DEFINITIONS = Object.fromEntries(
	Object.entries( styleData.styles ).map( ( [ key, definition ] ) => [
		key,
		{ key, ...definition },
	] )
);

function emitStyleRegistryWarning( message ) {
	// eslint-disable-next-line no-console
	console?.warn?.( message );
}

/**
 * Get the style definition for a given style key.
 *
 * @param {string} [styleKey=DEFAULT_CITATION_STYLE] Style key.
 * @return {Object} Style definition object.
 *
 * @since 0.1.0
 */
export function getStyleDefinition( styleKey = DEFAULT_CITATION_STYLE ) {
	if ( styleKey && ! STYLE_DEFINITIONS[ styleKey ] ) {
		emitStyleRegistryWarning(
			`Unknown citation style "${ styleKey }". Falling back to ${ DEFAULT_CITATION_STYLE }.`
		);
	}

	return (
		STYLE_DEFINITIONS[ styleKey ] ||
		STYLE_DEFINITIONS[ DEFAULT_CITATION_STYLE ]
	);
}

/**
 * CSL types whose container title a style leaves roman, where Borges
 * otherwise italicizes it: OSCOLA sets journal names in roman type (OSCOLA 5,
 * §3.3), while newspapers, magazines, and the books chapters appear in stay
 * italic. From `romanContainerTitles` in includes/styles.json.
 *
 * @since 1.24.1
 *
 * @param {string} [styleKey=DEFAULT_CITATION_STYLE] Style key.
 * @return {string[]} CSL types; empty for most styles.
 */
export function getRomanContainerTypes( styleKey = DEFAULT_CITATION_STYLE ) {
	const types = getStyleDefinition( styleKey ).romanContainerTitles;

	return Array.isArray( types ) ? types : [];
}

/**
 * Get the list semantics (ol/ul) for a citation style.
 *
 * @param {string} [styleKey=DEFAULT_CITATION_STYLE] Style key.
 * @return {string} 'ol' or 'ul'.
 *
 * @since 0.1.0
 */
export function getListSemantics( styleKey = DEFAULT_CITATION_STYLE ) {
	return getStyleDefinition( styleKey ).listType;
}

/**
 * Get the heading placeholder text for a citation style.
 *
 * @param {string} [styleKey=DEFAULT_CITATION_STYLE] Style key.
 * @return {string} Heading placeholder text.
 *
 * @since 0.1.0
 */
export function getHeadingPlaceholder( styleKey = DEFAULT_CITATION_STYLE ) {
	return getStyleDefinition( styleKey ).headingPlaceholder || 'Bibliography';
}

export const getDefaultHeadingText = getHeadingPlaceholder;

/**
 * Get selectable styles for the inspector dropdown.
 *
 * @return {Array<{label: string, value: string}>} Selectable style options.
 *
 * @since 0.1.0
 */
export function getSelectableStyles() {
	return Object.values( STYLE_DEFINITIONS )
		.filter( ( definition ) => definition.enabled )
		.map( ( { key, label } ) => ( {
			label,
			value: key,
		} ) );
}
