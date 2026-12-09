/**
 * CSL-JSON round trips: import → store → export → import is lossless.
 *
 * Borges stores every citation as CSL-JSON, downloads it as CSL-JSON, and
 * reads CSL-JSON pastes, so a writer can take a bibliography out and bring it
 * back. Nothing pinned that until now, and a sanitizer change could drop a
 * field silently (docs/planning/interoperability-assessment.md, item 3).
 *
 * For every real reference-manager export in the corpus
 * (`src/lib/__fixtures__/reference-manager-exports/`), this suite checks:
 *
 * 1. Export and re-import give back exactly the records Borges stored, field
 *    for field and in order.
 * 2. A CSL-JSON export from a reference manager is stored as written, but for
 *    the rewrites Borges makes on purpose (listed in SPEC.md, "CSL-JSON round
 *    trips"); the corpus files exercise only one of them, string date parts.
 * 3. The stored records match `tests/fixtures/csl-round-trip/stored.json`,
 *    which `tests/phpunit/CslRoundTripTest.php` runs through the PHP
 *    sanitizer, so a record the editor stores survives the REST routes,
 *    abilities, and WP-CLI unchanged too.
 *
 * After a parser or sanitizer change that alters stored records on purpose,
 * rewrite the fixture and review its diff:
 *
 *     BORGES_WRITE_ROUND_TRIP_FIXTURE=1 npm test -- src/lib/csl-json-round-trip.test.js
 */
import fs from 'fs';
import path from 'path';

import { parsePastedInput } from './parser';
import { buildCslJsonExportContent } from './export';
import { validateAndSanitizeCsl } from './csl-sanitize';

jest.mock( '@wordpress/api-fetch', () => jest.fn() );

const CORPUS_DIR = path.join(
	__dirname,
	'__fixtures__',
	'reference-manager-exports'
);
const FIXTURE_PATH = path.join(
	__dirname,
	'..',
	'..',
	'tests',
	'fixtures',
	'csl-round-trip',
	'stored.json'
);
const WRITE_MODE = Boolean( process.env.BORGES_WRITE_ROUND_TRIP_FIXTURE );

const manifest = JSON.parse(
	fs.readFileSync( path.join( CORPUS_DIR, 'manifest.json' ), 'utf8' )
);

// Files that hold citations; the EndNote XML report holds none.
const files = manifest.files.filter( ( file ) => file.expect.entries > 0 );

// Pastes here are files on disk; DOIs must never be looked up online.
const offlineFetch = () =>
	Promise.reject( new Error( 'No network in the round-trip test' ) );

/**
 * Paste text into the parser and return the CSL-JSON it would store.
 *
 * @param {string} text Pasted text.
 * @return {Promise<Object[]>} Stored CSL-JSON records, in order.
 */
async function importText( text ) {
	const result = await parsePastedInput( text, undefined, {
		fetchFn: offlineFetch,
	} );

	expect( result.errors ).toEqual( [] );

	return result.entries.map( ( entry ) => entry.csl );
}

/**
 * The CSL-JSON download for records, as the block's export builds it.
 *
 * @param {Object[]} records CSL-JSON records.
 * @return {string} Download content.
 */
function exportRecords( records ) {
	return buildCslJsonExportContent(
		records.map( ( csl, index ) => ( { id: `c${ index }`, csl } ) ),
		'chicago-notes-bibliography'
	);
}

/**
 * Date parts as numbers, the one rewrite the corpus CSL-JSON files need:
 * Zotero and Better BibTeX write years as strings ("2020").
 *
 * @param {Object} record CSL-JSON record as a reference manager wrote it.
 * @return {Object} The record with numeric date parts.
 */
function withNumericDateParts( record ) {
	const copy = JSON.parse( JSON.stringify( record ) );

	for ( const field of [ 'issued', 'accessed' ] ) {
		if ( Array.isArray( copy[ field ]?.[ 'date-parts' ] ) ) {
			copy[ field ][ 'date-parts' ] = copy[ field ][ 'date-parts' ].map(
				( parts ) => parts.map( Number )
			);
		}
	}

	return copy;
}

const stored = {};

beforeAll( async () => {
	for ( const { path: file } of files ) {
		stored[ file ] = await importText(
			fs.readFileSync( path.join( CORPUS_DIR, file ), 'utf8' )
		);
	}
} );

describe( 'CSL-JSON round trip over the reference-manager corpus', () => {
	it.each( files.map( ( file ) => file.path ) )(
		'%s: export and re-import give back the stored records',
		async ( file ) => {
			const exported = JSON.parse( exportRecords( stored[ file ] ) );
			const reimported = await importText(
				exportRecords( stored[ file ] )
			);

			expect( exported ).toHaveLength( stored[ file ].length );
			expect( reimported ).toEqual( exported );
			// The export is the stored records, reordered by the style's sort.
			expect( [ ...exported ].sort( byJson ) ).toEqual(
				[ ...stored[ file ] ].sort( byJson )
			);
		}
	);

	it.each(
		files
			.filter( ( file ) => file.expect.inputFormat === 'csl-json' )
			.map( ( file ) => file.path )
	)( '%s: a reference manager’s CSL-JSON is stored as written', ( file ) => {
		const written = JSON.parse(
			fs.readFileSync( path.join( CORPUS_DIR, file ), 'utf8' )
		);

		expect( stored[ file ] ).toEqual( written.map( withNumericDateParts ) );
	} );

	it( 'stores what tests/fixtures/csl-round-trip/stored.json holds', () => {
		const current = files.map( ( { path: file } ) => ( {
			file,
			records: stored[ file ],
		} ) );
		const content = `${ JSON.stringify( current, null, '\t' ) }\n`;

		if ( WRITE_MODE ) {
			fs.mkdirSync( path.dirname( FIXTURE_PATH ), { recursive: true } );
			fs.writeFileSync( FIXTURE_PATH, content );
		}

		expect( fs.readFileSync( FIXTURE_PATH, 'utf8' ) ).toBe( content );
	} );
} );

describe( 'rewrites Borges makes on purpose (SPEC.md, “CSL-JSON round trips”)', () => {
	it( 'stores each rewrite, and keeps it through a second import', () => {
		const written = {
			type: 'article-journal',
			title: '<b>Deep</b> learning',
			author: [ { family: 'LeCun', given: 'Yann' } ],
			issued: { 'date-parts': [ [ '2015', '5' ] ] },
			journalAbbreviation: 'Nature',
			annote: 'On <em>Nature</em>.\r\n\r\n\r\nSecond paragraph.  ',
			'original-date': { 'date-parts': [ [ 1990 ] ] },
			translator: [ { family: 'Doe', given: 'Jane' } ],
		};
		const once = validateAndSanitizeCsl( written );

		expect( once ).toEqual( {
			type: 'article-journal',
			// Markup is stripped from string fields.
			title: 'Deep learning',
			author: [ { family: 'LeCun', given: 'Yann' } ],
			// Date parts become numbers.
			issued: { 'date-parts': [ [ 2015, 5 ] ] },
			// Zotero's journalAbbreviation becomes container-title-short.
			'container-title-short': 'Nature',
			// Annotations keep <i> only, with Unix line endings and one
			// blank line between paragraphs.
			annote: 'On <i>Nature</i>.\n\nSecond paragraph.',
			// Fields Borges does not use pass through.
			'original-date': { 'date-parts': [ [ 1990 ] ] },
			translator: [ { family: 'Doe', given: 'Jane' } ],
		} );
		expect( validateAndSanitizeCsl( once ) ).toEqual( once );
	} );

	it( 'keeps the first of several journal abbreviations, and drops an empty annotation', () => {
		expect(
			validateAndSanitizeCsl( {
				type: 'article-journal',
				title: 'Deep learning',
				'container-title-short': [ 'Nature', 'Nat.' ],
				annote: '  <p> </p> ',
			} )
		).toEqual( {
			type: 'article-journal',
			title: 'Deep learning',
			'container-title-short': 'Nature',
		} );
	} );
} );

/**
 * Order records by their JSON, to compare two lists as sets.
 *
 * @param {Object} a Record.
 * @param {Object} b Record.
 * @return {number} Sort order.
 */
function byJson( a, b ) {
	const left = JSON.stringify( a );
	const right = JSON.stringify( b );

	return left < right ? -1 : Number( left > right );
}
