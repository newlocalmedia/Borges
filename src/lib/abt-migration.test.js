import {
	buildEntries,
	collectCitedIds,
	convertAbtBlocks,
	getBorgesStyleKey,
	replaceAbtCitations,
} from './abt-migration';
import {
	createAbtMigrationListener,
	hasAbtMarkup,
} from './abt-migration-detect';

jest.mock( '@wordpress/blocks', () => ( {
	createBlock: ( name, attributes ) => ( {
		name,
		attributes,
		innerBlocks: [],
	} ),
} ) );

const ILLICH = {
	id: 'abt-1',
	type: 'book',
	title: 'Tools for Conviviality',
	author: [ { family: 'Illich', given: 'Ivan' } ],
	issued: { 'date-parts': [ [ 1973 ] ] },
	publisher: 'Harper & Row',
};
const KNUTH = {
	id: 'abt-2',
	type: 'article-journal',
	title: 'Literate Programming',
	author: [ { family: 'Knuth', given: 'Donald E.' } ],
	issued: { 'date-parts': [ [ 1984 ] ] },
	'container-title': 'The Computer Journal',
	DOI: '10.1093/comjnl/27.2.97',
};
const UNCITED = {
	id: 'abt-3',
	type: 'book',
	title: 'Uncited',
	author: [ { family: 'Nobody', given: 'A.' } ],
	issued: { 'date-parts': [ [ 2000 ] ] },
};

const span = ( ids, text = '(Old text)' ) =>
	`<span class="abt-citation" id="c-${ ids.join(
		'-'
	) }" data-items="${ JSON.stringify( ids ).replace(
		/"/g,
		'&quot;'
	) }" contenteditable="false">${ text }</span>`;

const paragraph = ( content ) => ( {
	name: 'core/paragraph',
	attributes: { content },
	innerBlocks: [],
} );

const fakeFormat = async ( items ) =>
	items.map( ( csl ) => `<i>${ csl.title }</i>` );

describe( 'getBorgesStyleKey', () => {
	it( 'maps the toolkit styles Borges has, and falls back to the default', () => {
		expect( getBorgesStyleKey( 'apa' ) ).toBe( 'apa-7' );
		expect( getBorgesStyleKey( 'apa-6th-edition' ) ).toBe( 'apa-7' );
		expect( getBorgesStyleKey( 'chicago-author-date' ) ).toBe(
			'chicago-author-date'
		);
		expect( getBorgesStyleKey( 'chicago-note-bibliography' ) ).toBe(
			'chicago-notes-bibliography'
		);
		expect(
			getBorgesStyleKey( 'modern-language-association-8th-edition' )
		).toBe( 'mla-9' );
		expect( getBorgesStyleKey( 'ieee' ) ).toBe( 'ieee' );
		expect( getBorgesStyleKey( 'american-medical-association' ) ).toBe(
			'ama-11'
		);
		expect( getBorgesStyleKey( 'nature' ) ).toBe( 'nature' );
		expect( getBorgesStyleKey( 'bluebook-law-review' ) ).toBe(
			'chicago-notes-bibliography'
		);
		expect( getBorgesStyleKey( undefined ) ).toBe(
			'chicago-notes-bibliography'
		);
	} );
} );

describe( 'replaceAbtCitations', () => {
	it( 'reads current and older citations, with nested spans', () => {
		const html = `A ${ span( [ 'abt-1' ], '<span>(Illich)</span>' ) } and <span class="abt_cite" data-reflist="[&quot;abt-2&quot;]">[2]</span>.`;
		const seen = [];

		const out = replaceAbtCitations( html, ( ids ) => {
			seen.push( ids );
			return `[${ ids.join( ',' ) }]`;
		} );

		expect( seen ).toEqual( [ [ 'abt-1' ], [ 'abt-2' ] ] );
		expect( out ).toBe( 'A [abt-1] and [abt-2].' );
	} );

	it( 'leaves a citation alone when told to', () => {
		const html = `x ${ span( [ 'abt-1' ] ) } y`;

		expect( replaceAbtCitations( html, () => null ) ).toBe( html );
	} );
} );

describe( 'buildEntries', () => {
	it( 'takes cited references in order and merges a repeated DOI', () => {
		const twin = { ...KNUTH, id: 'abt-9' };
		const { entries, idMap, skipped } = buildEntries(
			[ ILLICH, KNUTH, UNCITED, twin ],
			[ 'abt-2', 'abt-1', 'abt-9' ]
		);

		expect( entries.map( ( entry ) => entry.csl.title ) ).toEqual( [
			'Literate Programming',
			'Tools for Conviviality',
		] );
		expect( idMap.get( 'abt-9' ) ).toBe( idMap.get( 'abt-2' ) );
		expect( skipped ).toBe( 0 );
	} );

	it( 'takes every reference when nothing is cited', () => {
		expect( buildEntries( [ ILLICH, UNCITED ], [] ).entries ).toHaveLength(
			2
		);
	} );
} );

describe( 'convertAbtBlocks', () => {
	it( 'replaces citations and the toolkit bibliography in place', async () => {
		const blocks = [
			paragraph(
				`As ${ span( [ 'abt-1' ] ) } argues, see also ${ span( [
					'abt-1',
					'abt-2',
				] ) }.`
			),
			{
				name: 'core/missing',
				attributes: {
					originalName: 'abt/bibliography',
					originalContent:
						'<section class="abt-bibliography"><h2 class="abt-bibliography__heading">Works Cited</h2><ol></ol></section>',
				},
				innerBlocks: [],
			},
			{
				name: 'core/group',
				attributes: {},
				innerBlocks: [ paragraph( 'No citations here.' ) ],
			},
		];

		expect( collectCitedIds( blocks ) ).toEqual( [ 'abt-1', 'abt-2' ] );

		const result = await convertAbtBlocks(
			blocks,
			{ references: [ ILLICH, KNUTH, UNCITED ], style: 'apa' },
			fakeFormat
		);

		expect( result ).toMatchObject( {
			entries: 2,
			citations: 2,
			skipped: 0,
		} );

		const [ text, bibliography, group ] = result.blocks;
		const ids = bibliography.attributes.citations.map(
			( entry ) => entry.id
		);

		expect( bibliography.name ).toBe( 'bibliography-builder/bibliography' );
		expect( bibliography.attributes ).toMatchObject( {
			citationStyle: 'apa-7',
			headingText: 'Works Cited',
			headingLevel: 2,
		} );
		expect(
			bibliography.attributes.citations.map(
				( entry ) => entry.formattedText
			)
		).toEqual( [
			'<i>Tools for Conviviality</i>',
			'<i>Literate Programming</i>',
		] );
		expect( text.attributes.content ).toBe(
			`As <a class="bibliography-builder-citation h-cite" href="#ref-${ ids[ 0 ] }" data-bibliography-ref="${ ids[ 0 ] }">(Illich 1973)</a> argues, see also ` +
				`<a class="bibliography-builder-citation h-cite" href="#ref-${ ids[ 0 ] }" data-bibliography-ref="${ ids[ 0 ] }">(Illich 1973)</a>; ` +
				`<a class="bibliography-builder-citation h-cite" href="#ref-${ ids[ 1 ] }" data-bibliography-ref="${ ids[ 1 ] }">(Knuth 1984)</a>.`
		);
		expect( group ).toEqual( blocks[ 2 ] );
		expect( group.innerBlocks[ 0 ].attributes.content ).toBe(
			'No citations here.'
		);
	} );

	it( 'numbers numeric styles and adds the block at the end without one', async () => {
		const result = await convertAbtBlocks(
			[ paragraph( `See ${ span( [ 'abt-2' ] ) }.` ) ],
			{ references: [ KNUTH ], style: 'ieee' },
			fakeFormat
		);

		expect( result.blocks ).toHaveLength( 2 );
		expect( result.blocks[ 0 ].attributes.content ).toMatch(
			/>\[1\]<\/a>\.$/
		);
		expect( result.blocks[ 1 ].attributes ).toMatchObject( {
			citationStyle: 'ieee',
		} );
	} );

	it( 'converts nothing without readable references', async () => {
		expect(
			await convertAbtBlocks(
				[ paragraph( span( [ 'abt-1' ] ) ) ],
				{ references: [ { id: 'abt-1' } ], style: 'apa' },
				fakeFormat
			)
		).toBeNull();
	} );
} );

describe( 'createAbtMigrationListener', () => {
	const registryFor = ( field, content ) => ( {
		select: () => ( {
			getCurrentPostId: () => 7,
			getEditedPostAttribute: () => field,
			getEditedPostContent: () => content,
		} ),
		dispatch: () => ( {} ),
	} );

	it( 'offers once, only for posts with references and toolkit markup', () => {
		const offer = jest.fn();
		const listener = createAbtMigrationListener(
			registryFor(
				{ references: [ ILLICH ], style: 'apa' },
				`<!-- wp:paragraph --><p>${ span( [ 'abt-1' ] ) }</p>`
			),
			offer
		);

		listener();
		listener();
		expect( offer ).toHaveBeenCalledTimes( 1 );

		const none = jest.fn();
		createAbtMigrationListener( registryFor( null, 'x' ), none )();
		createAbtMigrationListener(
			registryFor( { references: [ ILLICH ] }, '<p>Converted.</p>' ),
			none
		)();
		expect( none ).not.toHaveBeenCalled();
	} );

	it( 'recognizes the toolkit markup', () => {
		expect( hasAbtMarkup( '<!-- wp:abt/bibliography -->' ) ).toBe( true );
		expect( hasAbtMarkup( '<span class="abt_cite">' ) ).toBe( true );
		expect( hasAbtMarkup( '<p>abt-citation as plain text</p>' ) ).toBe(
			false
		);
	} );
} );
