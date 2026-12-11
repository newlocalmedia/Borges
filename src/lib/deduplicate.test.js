import {
	findDuplicateCitation,
	partitionDuplicateCitations,
} from './deduplicate';

function createCitation( {
	id,
	title,
	family,
	year,
	doi,
	type = 'article-journal',
} ) {
	return {
		id,
		csl: {
			type,
			title,
			...( doi
				? {
						DOI: doi,
					}
				: {} ),
			author: family
				? [
						{
							family,
						},
					]
				: [],
			issued: year
				? {
						'date-parts': [ [ year ] ],
					}
				: undefined,
		},
	};
}

describe( 'findDuplicateCitation', () => {
	it( 'matches citations with the same DOI', () => {
		const existing = [
			createCitation( {
				id: 'existing',
				title: 'Learning Blocks',
				doi: '10.1234/example-doi',
			} ),
		];
		const incoming = createCitation( {
			id: 'incoming',
			title: 'Learning Blocks Revised Metadata',
			doi: 'https://doi.org/10.1234/example-doi',
		} );

		expect( findDuplicateCitation( incoming, existing ) ).toEqual(
			existing[ 0 ]
		);
	} );

	it( 'matches citations with the same DOI when one uses a plain doi.org prefix', () => {
		const existing = [
			createCitation( {
				id: 'existing',
				title: 'Learning Blocks',
				doi: '10.1234/example-doi',
			} ),
		];
		const incoming = createCitation( {
			id: 'incoming',
			title: 'Learning Blocks Revised Metadata',
			doi: 'doi.org/10.1234/example-doi',
		} );

		expect( findDuplicateCitation( incoming, existing ) ).toEqual(
			existing[ 0 ]
		);
	} );

	it( 'matches citations with the same normalized title and year', () => {
		const existing = [
			createCitation( {
				id: 'existing',
				title: 'The Channels of Student Activism',
				year: 2022,
			} ),
		];
		const incoming = createCitation( {
			id: 'incoming',
			title: 'The Channels of Student Activism.',
			year: 2022,
		} );

		expect( findDuplicateCitation( incoming, existing ) ).toEqual(
			existing[ 0 ]
		);
	} );

	it( 'matches the same title and year when one record lacks an author', () => {
		const existing = [
			createCitation( {
				id: 'existing',
				title: 'The Channels of Student Activism',
				family: 'Lee',
				year: 2022,
			} ),
		];
		const incoming = createCitation( {
			id: 'incoming',
			title: 'The Channels of Student Activism',
			year: 2022,
		} );

		expect( findDuplicateCitation( incoming, existing ) ).toEqual(
			existing[ 0 ]
		);
	} );

	it( 'never matches different DOIs, even with the same title, author, and year', () => {
		const existing = [
			createCitation( {
				id: 'existing',
				title: 'Learning Blocks',
				family: 'Lee',
				year: 2022,
				doi: '10.1234/part-one',
			} ),
		];
		const incoming = createCitation( {
			id: 'incoming',
			title: 'Learning Blocks',
			family: 'Lee',
			year: 2022,
			doi: '10.1234/part-two',
		} );

		expect( findDuplicateCitation( incoming, existing ) ).toBeNull();
	} );

	it( 'does not match the same title and year by different first authors', () => {
		const existing = [
			createCitation( {
				id: 'existing',
				title: 'Same Title',
				family: 'Lee',
				year: 2001,
			} ),
		];
		const incoming = createCitation( {
			id: 'incoming',
			title: 'Same Title',
			family: 'Kim',
			year: 2001,
		} );

		expect( findDuplicateCitation( incoming, existing ) ).toBeNull();
	} );

	it( 'does not match the same title and first author in different years', () => {
		const existing = [
			createCitation( {
				id: 'first-edition',
				title: 'Learning Blocks',
				family: 'Lee',
				year: 2001,
			} ),
		];
		const incoming = createCitation( {
			id: 'second-edition',
			title: 'Learning Blocks',
			family: 'Lee',
			year: 2011,
		} );

		expect( findDuplicateCitation( incoming, existing ) ).toBeNull();
	} );

	it( 'matches the same title and first author when one year is missing', () => {
		const existing = [
			createCitation( {
				id: 'existing',
				title: 'Learning Blocks',
				family: 'Lee',
				year: 2001,
			} ),
		];
		const incoming = createCitation( {
			id: 'incoming',
			title: 'Learning Blocks',
			family: 'Lee',
		} );

		expect( findDuplicateCitation( incoming, existing ) ).toEqual(
			existing[ 0 ]
		);
	} );

	it( 'matches the same title and first author', () => {
		const existing = [
			createCitation( {
				id: 'existing',
				title: 'Responses API',
				family: 'OpenAI',
				type: 'webpage',
			} ),
		];
		const incoming = createCitation( {
			id: 'incoming',
			title: 'Responses API',
			family: 'OpenAI',
			type: 'webpage',
		} );

		expect( findDuplicateCitation( incoming, existing ) ).toEqual(
			existing[ 0 ]
		);
	} );
} );

// Two health pages with one title, as pasted on a real page: the old rule
// matched them on title and year and silently dropped NINDS.
describe( 'pages from different sources with one title', () => {
	const ninds = () => ( {
		id: 'ninds',
		csl: {
			type: 'webpage',
			title: 'Restless Legs Syndrome',
			author: [
				{
					literal:
						'National Institute of Neurological Disorders and Stroke',
				},
			],
			URL: 'https://www.ninds.nih.gov/health-information/disorders/restless-legs-syndrome',
			issued: { 'date-parts': [ [ 2024 ] ] },
		},
	} );
	const medlinePlus = () => ( {
		id: 'medlineplus',
		csl: {
			type: 'webpage',
			title: 'Restless legs syndrome',
			'container-title': 'MedlinePlus',
			publisher: 'National Library of Medicine',
			URL: 'https://medlineplus.gov/restlesslegs.html',
			issued: { 'date-parts': [ [ 2024 ] ] },
		},
	} );

	it( 'keeps NINDS and MedlinePlus as two sources', () => {
		expect(
			partitionDuplicateCitations( [ ninds(), medlinePlus() ], [] )
				.duplicateEntries
		).toEqual( [] );
		expect(
			findDuplicateCitation( ninds(), [ medlinePlus() ] )
		).toBeNull();
	} );

	it( 'keeps them apart by URL alone', () => {
		const first = ninds();
		delete first.csl.author;

		expect( findDuplicateCitation( first, [ medlinePlus() ] ) ).toBeNull();
	} );

	it( 'keeps them apart by first author alone', () => {
		const first = ninds();
		const second = medlinePlus();
		delete first.csl.URL;
		delete second.csl.URL;
		second.csl.author = [ { literal: 'MedlinePlus' } ];

		expect( findDuplicateCitation( first, [ second ] ) ).toBeNull();
	} );

	it( 'keeps them apart by publisher when neither has an author', () => {
		const first = ninds();
		const second = medlinePlus();
		delete first.csl.URL;
		delete second.csl.URL;
		delete first.csl.author;
		first.csl.publisher = 'National Institutes of Health';

		expect( findDuplicateCitation( first, [ second ] ) ).toBeNull();
	} );

	it( 'still matches one page under another spelling of its URL', () => {
		const first = ninds();
		const second = ninds();
		second.id = 'again';
		second.csl.URL =
			'http://ninds.nih.gov/health-information/disorders/restless-legs-syndrome/#causes';

		expect( findDuplicateCitation( second, [ first ] ) ).toBe( first );
	} );

	it( 'ignores a doi.org link when comparing URLs', () => {
		const first = createCitation( {
			id: 'first',
			title: 'Learning Blocks',
			year: 2022,
		} );
		const second = createCitation( {
			id: 'second',
			title: 'Learning Blocks',
			year: 2022,
		} );
		first.csl.URL = 'https://doi.org/10.1234/example-doi';
		second.csl.URL = 'https://journal.example/learning-blocks';

		expect( findDuplicateCitation( second, [ first ] ) ).toBe( first );
	} );
} );

describe( 'partitionDuplicateCitations', () => {
	it( 'skips duplicates already present in the block', () => {
		const existing = [
			createCitation( {
				id: 'existing',
				title: 'Learning Blocks',
				doi: '10.1234/example-doi',
			} ),
		];
		const incoming = [
			createCitation( {
				id: 'incoming',
				title: 'Learning Blocks',
				doi: '10.1234/example-doi',
			} ),
		];

		expect( partitionDuplicateCitations( incoming, existing ) ).toEqual( {
			uniqueEntries: [],
			duplicateEntries: [ incoming[ 0 ] ],
		} );
	} );

	it( 'skips duplicates within the same paste batch', () => {
		const incoming = [
			createCitation( {
				id: 'incoming-a',
				title: 'Learning Blocks',
				doi: '10.1234/example-doi',
			} ),
			createCitation( {
				id: 'incoming-b',
				title: 'Learning Blocks',
				doi: '10.1234/example-doi',
			} ),
		];

		expect( partitionDuplicateCitations( incoming, [] ) ).toEqual( {
			uniqueEntries: [ incoming[ 0 ] ],
			duplicateEntries: [ incoming[ 1 ] ],
		} );
	} );
} );
