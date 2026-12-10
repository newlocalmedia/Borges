import { stripNocase } from './nocase';

function normalizeWhitespace( value ) {
	return ( value || '' ).trim().replace( /\s+/gu, ' ' );
}

function normalizeText( value ) {
	return normalizeWhitespace( value )
		.toLowerCase()
		.replace( /[^\p{L}\p{N}\s]/gu, '' );
}

function normalizeDoi( value ) {
	return normalizeWhitespace( value )
		.toLowerCase()
		.replace( /^(?:https?:\/\/)?(?:dx\.)?doi\.org\//u, '' )
		.replace( /[).,;:\s]+$/u, '' );
}

function getNormalizedDoi( citation ) {
	return citation?.csl?.DOI ? normalizeDoi( citation.csl.DOI ) : '';
}

function getNormalizedTitle( citation ) {
	return citation?.csl?.title
		? normalizeText( stripNocase( citation.csl.title ) )
		: '';
}

function getNormalizedFirstAuthor( citation ) {
	const firstAuthor = citation?.csl?.author?.[ 0 ];

	if ( ! firstAuthor ) {
		return '';
	}

	return normalizeText( firstAuthor.family || firstAuthor.literal || '' );
}

function getYear( citation ) {
	return citation?.csl?.issued?.[ 'date-parts' ]?.[ 0 ]?.[ 0 ] || null;
}

/**
 * Normalize a URL for comparison: no scheme, `www.`, fragment, or trailing
 * slash, and lowercase. A `doi.org` link returns an empty string, since it
 * names the work by its DOI and two records of one work often carry a DOI
 * link on one side and the publisher's page on the other.
 *
 * @param {string} value Raw URL.
 * @return {string} Normalized URL, or an empty string.
 *
 * @since 1.24.2
 */
function normalizeUrl( value ) {
	const url = normalizeWhitespace( value )
		.toLowerCase()
		.replace( /^[a-z][a-z0-9+.-]*:\/\//u, '' )
		.replace( /^www\./u, '' )
		.replace( /#.*$/u, '' )
		.replace( /\/+$/u, '' );

	return /^(?:dx\.)?doi\.org\//u.test( url ) ? '' : url;
}

function getNormalizedUrl( citation ) {
	return typeof citation?.csl?.URL === 'string'
		? normalizeUrl( citation.csl.URL )
		: '';
}

function getNormalizedPublisher( citation ) {
	return typeof citation?.csl?.publisher === 'string'
		? normalizeText( stripNocase( citation.csl.publisher ) )
		: '';
}

/**
 * Whether two values are both present and different.
 *
 * @param {string} first  First normalized value.
 * @param {string} second Second normalized value.
 * @return {boolean} True when both are set and they differ.
 */
function conflicts( first, second ) {
	return Boolean( first ) && Boolean( second ) && first !== second;
}

/**
 * Whether two citations with the same title disagree about who or where they
 * come from, so that they are different works whatever their years say.
 *
 * - Different URLs (other than `doi.org` links): two pages with one title,
 *   such as NINDS's and MedlinePlus's pages on the same condition.
 * - Different first authors (family name or organization).
 * - When either lacks an author, different publishers.
 *
 * A field missing on one side is not a disagreement, so a sparse record
 * still matches a fuller record of the same work.
 *
 * @param {Object} candidate Citation being checked.
 * @param {Object} existing  Citation already in the list.
 * @return {boolean} True when the two cannot be the same work.
 *
 * @since 1.24.2
 */
function sourcesDisagree( candidate, existing ) {
	if (
		conflicts( getNormalizedUrl( candidate ), getNormalizedUrl( existing ) )
	) {
		return true;
	}

	const candidateAuthor = getNormalizedFirstAuthor( candidate );
	const existingAuthor = getNormalizedFirstAuthor( existing );

	if ( candidateAuthor && existingAuthor ) {
		return candidateAuthor !== existingAuthor;
	}

	return conflicts(
		getNormalizedPublisher( candidate ),
		getNormalizedPublisher( existing )
	);
}

/**
 * Whether two citations are the same work.
 *
 * A DOI decides when both have one: the same DOI is a match and different
 * DOIs never are. Otherwise the titles must match (ignoring case and
 * punctuation) and the sources must not disagree (`sourcesDisagree()`). Then,
 * when both have a year, the years decide; otherwise the first authors must
 * match, or both records must lack both a year and an author.
 *
 * `includes/review.php` ports this as `bibliography_builder_get_duplicate_reason()`;
 * keep the two in step.
 *
 * @param {Object} candidate Citation being checked.
 * @param {Object} existing  Citation already in the list.
 * @return {boolean} True when the two are duplicates.
 */
function citationsMatch( candidate, existing ) {
	const candidateDoi = getNormalizedDoi( candidate );
	const existingDoi = getNormalizedDoi( existing );

	if ( candidateDoi && existingDoi ) {
		return candidateDoi === existingDoi;
	}

	const candidateTitle = getNormalizedTitle( candidate );
	const existingTitle = getNormalizedTitle( existing );

	if (
		! candidateTitle ||
		! existingTitle ||
		candidateTitle !== existingTitle
	) {
		return false;
	}

	if ( sourcesDisagree( candidate, existing ) ) {
		return false;
	}

	const candidateYear = getYear( candidate );
	const existingYear = getYear( existing );

	// Different years are different works (a new edition, a revised page),
	// even by the same author. A year missing on one side is no difference.
	if ( candidateYear && existingYear ) {
		return candidateYear === existingYear;
	}

	const candidateAuthor = getNormalizedFirstAuthor( candidate );
	const existingAuthor = getNormalizedFirstAuthor( existing );

	if (
		candidateAuthor &&
		existingAuthor &&
		candidateAuthor === existingAuthor
	) {
		return true;
	}

	return (
		! candidateYear &&
		! existingYear &&
		! candidateAuthor &&
		! existingAuthor
	);
}

/**
 * Find a duplicate citation in an existing list.
 *
 * @param {Object} candidate         Citation object to check.
 * @param {Array}  existingCitations List of existing citations.
 * @return {Object|null} The duplicate citation or null.
 *
 * @since 0.1.0
 */
export function findDuplicateCitation( candidate, existingCitations ) {
	return (
		existingCitations.find( ( existing ) =>
			citationsMatch( candidate, existing )
		) || null
	);
}

/**
 * Partition incoming entries into unique and duplicate lists.
 *
 * @param {Array} incomingEntries   New entries to check.
 * @param {Array} existingCitations Existing citations.
 * @return {{uniqueEntries: Array, duplicateEntries: Array}} Partitioned results.
 *
 * @since 0.1.0
 */
export function partitionDuplicateCitations(
	incomingEntries,
	existingCitations
) {
	const uniqueEntries = [];
	const duplicateEntries = [];
	const seenCitations = [ ...existingCitations ];

	for ( const entry of incomingEntries ) {
		if ( findDuplicateCitation( entry, seenCitations ) ) {
			duplicateEntries.push( entry );
			continue;
		}

		uniqueEntries.push( entry );
		seenCitations.push( entry );
	}

	return {
		uniqueEntries,
		duplicateEntries,
	};
}
