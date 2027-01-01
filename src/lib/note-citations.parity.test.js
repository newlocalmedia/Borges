/**
 * Pins planNoteCitationUpdates() to tests/fixtures/note-citations/cases.json,
 * which tests/phpunit/NoteCitationsTest.php holds the PHP port
 * (includes/note-citations.php) to as well.
 *
 * Each case gives the post's paragraphs (with core's footnote markers), its
 * bibliography blocks, the `footnotes` meta, and the full notes the
 * formatter would return; `expected` is the plan. To rewrite `expected`
 * after a deliberate change, run this file with UPDATE_NOTE_FIXTURES=1 and
 * review the diff.
 */

import fs from 'node:fs';
import path from 'node:path';

import {
	cacheFullNotes,
	clearFullNoteCache,
	planNoteCitationUpdates,
} from './note-citations';

const FIXTURE = path.resolve(
	__dirname,
	'../../tests/fixtures/note-citations/cases.json'
);
const COUNT_KEYS = [
	'total',
	'updated',
	'unchanged',
	'reworded',
	'stale',
	'missing',
];

const cases = JSON.parse( fs.readFileSync( FIXTURE, 'utf8' ) );

/**
 * The block tree a case describes.
 *
 * @param {Object} testCase Fixture case.
 * @return {Array} Blocks.
 */
function toBlocks( testCase ) {
	return [
		...testCase.paragraphs.map( ( content, index ) => ( {
			clientId: `p${ index }`,
			name: 'core/paragraph',
			attributes: { content },
			innerBlocks: [],
		} ) ),
		...testCase.bibliographies.map( ( attributes, index ) => ( {
			clientId: `bib${ index }`,
			name: 'bibliography-builder/bibliography',
			attributes,
			innerBlocks: [],
		} ) ),
	];
}

/**
 * Plan a case.
 *
 * @param {Object} testCase Fixture case.
 * @return {{footnotes: Array|null, counts: Object}} Plan, counts limited to
 *     the keys both ports share.
 */
function plan( testCase ) {
	clearFullNoteCache();

	const csl = new Map(
		testCase.bibliographies.flatMap( ( bibliography ) =>
			bibliography.citations.map( ( citation ) => [
				citation.id,
				citation.csl,
			] )
		)
	);

	for ( const note of testCase.fullNotes ) {
		cacheFullNotes( note.style, [
			{
				csl: csl.get( note.ref ),
				locator: note.locator,
				text: note.text,
			},
		] );
	}

	const result = planNoteCitationUpdates( {
		blocks: toBlocks( testCase ),
		footnotes: testCase.footnotes,
		clientId: `bib${ testCase.index }`,
		includeReworded: testCase.includeReworded === true,
	} );

	return {
		footnotes: result.footnotes,
		counts: Object.fromEntries(
			COUNT_KEYS.map( ( key ) => [ key, result.counts[ key ] ] )
		),
	};
}

describe( 'note citation parity fixtures', () => {
	if ( process.env.UPDATE_NOTE_FIXTURES ) {
		it( 'rewrites expected', () => {
			const updated = cases.map( ( testCase ) => ( {
				...testCase,
				expected: plan( testCase ),
			} ) );

			fs.writeFileSync(
				FIXTURE,
				`${ JSON.stringify( updated, null, '\t' ) }\n`
			);

			expect( updated ).toHaveLength( cases.length );
		} );

		return;
	}

	it.each( cases.map( ( testCase ) => [ testCase.id, testCase ] ) )(
		'%s',
		( id, testCase ) => {
			expect( plan( testCase ) ).toEqual( testCase.expected );
		}
	);
} );
