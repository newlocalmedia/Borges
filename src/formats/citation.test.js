import {
	create,
	registerFormatType,
	toHTMLString,
	unregisterFormatType,
} from '@wordpress/rich-text';

import { fireEvent, render, screen } from '@testing-library/react';

import {
	CITATION_FORMAT_NAME,
	CitationPicker,
	applyCitation,
	getCitationFormat,
	getCitationRange,
	registerCitationFormat,
	keepLocatorInView,
	removeCitation,
	scrollEntryIntoList,
} from './citation';

const ID = '3f1c2b7e-9a4d-4c1e-8f2a-5b6c7d8e9f01';
const LINK = `<a class="bibliography-builder-citation h-cite" href="#ref-${ ID }" data-bibliography-ref="${ ID }">`;

const entry = {
	id: ID,
	number: 2,
	styleKey: 'chicago-notes-bibliography',
	csl: {
		type: 'book',
		title: 'Tools for Conviviality: A Study',
		author: [ { family: 'Illich', given: 'Ivan' } ],
		issued: { 'date-parts': [ [ 1973 ] ] },
	},
};

const valueOf = ( html, start, end = start ) => ( {
	...create( { html } ),
	start,
	end,
} );

beforeAll( () => {
	// jsdom has no matchMedia; @wordpress/components asks for it.
	window.matchMedia =
		window.matchMedia ||
		( () => ( {
			matches: false,
			addListener: () => {},
			removeListener: () => {},
			addEventListener: () => {},
			removeEventListener: () => {},
		} ) );
	registerFormatType( 'core/italic', {
		title: 'Italic',
		tagName: 'em',
		className: null,
		edit: () => null,
	} );
	registerFormatType( 'core/link', {
		title: 'Link',
		tagName: 'a',
		className: null,
		attributes: { url: 'href' },
		edit: () => null,
	} );
	registerCitationFormat();
} );

afterAll( () => {
	unregisterFormatType( CITATION_FORMAT_NAME );
	unregisterFormatType( 'core/italic' );
	unregisterFormatType( 'core/link' );
} );

describe( 'applyCitation', () => {
	it( 'inserts the short form at a caret, with italics and the link', () => {
		const value = valueOf( 'As argued .', 10 );
		const next = applyCitation( value, entry, { locator: '12' } );

		expect( toHTMLString( { value: next } ) ).toBe(
			`As argued ${ LINK.replace(
				'">',
				'" data-locator="12">'
			) }Illich, <em>Tools for Conviviality</em>, 12</a>.`
		);
		expect( next.start ).toBe( next.end );
		expect( next.activeFormats ).toEqual( [] );
	} );

	it( 'wraps selected text and keeps it', () => {
		const value = valueOf( 'Illich says so.', 0, 6 );

		expect( toHTMLString( { value: applyCitation( value, entry ) } ) ).toBe(
			`${ LINK }Illich</a> says so.`
		);
	} );

	it( 'replaces an ordinary link over the cited text instead of nesting in it', () => {
		const value = valueOf(
			'<a href="https://example.com/">Illich says</a> so.',
			0,
			6
		);
		const html = toHTMLString( { value: applyCitation( value, entry ) } );

		expect( html ).toBe(
			`${ LINK }Illich</a><a href="https://example.com/"> says</a> so.`
		);
		expect( html ).not.toMatch( /<a[^>]*>[^<]*<a/ );
	} );

	it( 'replaces selected text when asked', () => {
		const value = valueOf( 'See this.', 4, 8 );

		expect(
			toHTMLString( {
				value: applyCitation( value, entry, { replaceText: true } ),
			} )
		).toBe( `See ${ LINK }Illich, <em>Tools for Conviviality</em></a>.` );
	} );

	it( 'gives a numeric style the entry number', () => {
		const value = valueOf( 'Shown ', 6 );

		expect(
			toHTMLString( {
				value: applyCitation(
					value,
					{ ...entry, styleKey: 'ieee' },
					{}
				),
			} )
		).toBe( `Shown ${ LINK }[2]</a>` );
	} );
} );

describe( 'getCitationRange and removeCitation', () => {
	const html = `Before ${ LINK }cited text</a> after.`;

	it( 'finds the whole citation from a caret inside or at either end', () => {
		expect( getCitationRange( valueOf( html, 10 ) ) ).toEqual( {
			start: 7,
			end: 17,
		} );
		expect( getCitationRange( valueOf( html, 7 ) ) ).toEqual( {
			start: 7,
			end: 17,
		} );
		expect( getCitationRange( valueOf( html, 17 ) ) ).toEqual( {
			start: 7,
			end: 17,
		} );
		expect( getCitationRange( valueOf( html, 2 ) ) ).toBeNull();
	} );

	it( 'reads the saved markup back as the citation format', () => {
		const value = valueOf( html, 10 );

		expect( value.formats[ 10 ][ 0 ] ).toMatchObject( {
			type: CITATION_FORMAT_NAME,
			attributes: { href: `#ref-${ ID }`, ref: ID },
		} );
		expect( toHTMLString( { value } ) ).toBe( html );
	} );

	it( 'updates an existing citation in place', () => {
		const value = valueOf( html, 10 );
		const next = applyCitation(
			value,
			{ ...entry, id: 'other' },
			{ range: getCitationRange( value ) }
		);

		expect( toHTMLString( { value: next } ) ).toContain(
			'href="#ref-other" data-bibliography-ref="other">cited text</a>'
		);
	} );

	it( 'removes the link and keeps the text', () => {
		expect(
			toHTMLString( { value: removeCitation( valueOf( html, 10 ) ) } )
		).toBe( 'Before cited text after.' );

		const outside = valueOf( html, 2 );

		expect( removeCitation( outside ) ).toBe( outside );
	} );
} );

describe( 'data-locator', () => {
	const withLocator = ( locator ) =>
		LINK.replace( '">', `" data-locator="${ locator }">` );

	it( 'is left out when there is no locator', () => {
		expect( getCitationFormat( ID ).attributes ).toEqual( {
			href: `#ref-${ ID }`,
			ref: ID,
		} );
		expect( getCitationFormat( ID, '  ' ).attributes ).not.toHaveProperty(
			'locator'
		);
	} );

	it( 'saves the locator as typed, spaces collapsed, and escaped', () => {
		const next = applyCitation( valueOf( 'See ', 4 ), entry, {
			locator: ' chap.  3 & "notes" ',
		} );

		expect( toHTMLString( { value: next } ) ).toBe(
			`See ${ withLocator(
				'chap. 3 &amp; &quot;notes&quot;'
			) }Illich, <em>Tools for Conviviality</em>, chap. 3 &amp; "notes"</a>`
		);
	} );

	it( 'reads back and saves again with the same attribute order', () => {
		const html = `A ${ withLocator(
			'22'
		) }Illich, <em>Tools for Conviviality</em>, 22</a> b.`;
		const value = valueOf( html, 4 );
		const format = value.formats[ 4 ].find(
			( candidate ) => candidate.type === CITATION_FORMAT_NAME
		);

		expect( format.attributes ).toEqual( {
			href: `#ref-${ ID }`,
			ref: ID,
			locator: '22',
		} );
		expect( toHTMLString( { value } ) ).toBe( html );
	} );

	it( 'keeps the locator when wrapping text without replacing it', () => {
		const next = applyCitation( valueOf( 'Illich says.', 0, 6 ), entry, {
			locator: '9',
		} );

		expect( toHTMLString( { value: next } ) ).toBe(
			`${ withLocator( '9' ) }Illich</a> says.`
		);
	} );
} );

describe( 'adjacent citations', () => {
	const OTHER = '9a8b7c6d-5e4f-4a3b-8c2d-1e0f9a8b7c6d';
	const link = ( id ) =>
		`<a class="bibliography-builder-citation h-cite" href="#ref-${ id }" data-bibliography-ref="${ id }">`;
	const html = `See ${ link( ID ) }[1]</a>${ link( OTHER ) }[2]</a>.`;
	const ieee = { ...entry, styleKey: 'ieee' };

	it( 'treats two citations side by side as two ranges', () => {
		expect( getCitationRange( valueOf( html, 5 ) ) ).toEqual( {
			start: 4,
			end: 7,
		} );
		expect( getCitationRange( valueOf( html, 8 ) ) ).toEqual( {
			start: 7,
			end: 10,
		} );
		// At the boundary, the active ref picks the citation.
		expect( getCitationRange( valueOf( html, 7 ), ID ) ).toEqual( {
			start: 4,
			end: 7,
		} );
		expect( getCitationRange( valueOf( html, 7 ), OTHER ) ).toEqual( {
			start: 7,
			end: 10,
		} );
	} );

	it( 'keeps two citations of one entry apart when their locators differ', () => {
		const at = ( locator ) =>
			link( ID ).replace( '">', `" data-locator="${ locator }">` );
		const pages = `See ${ at( '12' ) }[1, 12]</a>${ at( '20' ) }[1, 20]</a>.`;

		expect( getCitationRange( valueOf( pages, 6 ), ID ) ).toEqual( {
			start: 4,
			end: 11,
		} );
		expect( getCitationRange( valueOf( pages, 13 ), ID ) ).toEqual( {
			start: 11,
			end: 18,
		} );
		expect(
			toHTMLString( {
				value: removeCitation( valueOf( pages, 13 ), ID ),
			} )
		).toBe( `See ${ at( '12' ) }[1, 12]</a>[1, 20].` );
	} );

	it( 'replaces only the active citation', () => {
		const value = valueOf( html, 5 );
		const next = applyCitation(
			value,
			{ ...ieee, number: 3 },
			{ replaceText: true, range: getCitationRange( value, ID ) }
		);

		expect( toHTMLString( { value: next } ) ).toBe(
			`See ${ link( ID ) }[3]</a>${ link( OTHER ) }[2]</a>.`
		);
	} );

	it( 'retargets only the active citation when keeping the text', () => {
		const value = valueOf( html, 5 );
		const next = applyCitation(
			value,
			{ ...ieee, id: 'third' },
			{ range: getCitationRange( value, ID ) }
		);

		expect( toHTMLString( { value: next } ) ).toBe(
			`See ${ link( 'third' ) }[1]</a>${ link( OTHER ) }[2]</a>.`
		);
	} );

	it( 'removes only the active citation', () => {
		expect(
			toHTMLString( {
				value: removeCitation( valueOf( html, 8 ), OTHER ),
			} )
		).toBe( `See ${ link( ID ) }[1]</a>[2].` );
	} );

	it( 'keeps one citation whole when italics split its text', () => {
		const split = `See ${ link(
			ID
		) }Illich, <em>Tools</em>, 12</a> and more.`;

		// "Illich, Tools, 12" is 17 characters, from 4 to 21.
		expect( getCitationRange( valueOf( split, 6 ), ID ) ).toEqual( {
			start: 4,
			end: 21,
		} );
		expect( getCitationRange( valueOf( split, 21 ) ) ).toEqual( {
			start: 4,
			end: 21,
		} );
	} );
} );

describe( 'CitationPicker', () => {
	const bibliographies = [
		{
			clientId: 'b1',
			family: 'notes',
			label: 'Bibliography',
			entries: [ { ...entry, author: 'Illich', year: '1973' } ],
		},
	];

	it( 'prefills the locator of the citation it was opened on', () => {
		render(
			<CitationPicker
				bibliographies={ bibliographies }
				initialRef={ ID }
				initialLocator="chap. 3"
				hasText
				isActive
				onApply={ () => {} }
				onRemove={ () => {} }
			/>
		);

		expect(
			screen.getByLabelText( 'Page, chapter or section (optional)' )
		).toHaveProperty( 'value', 'chap. 3' );
		expect(
			screen.getByText(
				'Type pages alone (22 or 22–25): each style adds “p.” where it uses one. Anything else is added as typed, e.g. chap. 3, § 4.'
			)
		).toBeTruthy();
		expect(
			screen.getByText(
				/Inserts: Illich, Tools for Conviviality, chap\. 3/
			)
		).toBeTruthy();
	} );

	describe( 'opened on an existing citation', () => {
		// Illich comes last, below the fold of the results list.
		const longList = [
			{
				...bibliographies[ 0 ],
				entries: [
					...[
						'Arendt',
						'Barthes',
						'Benjamin',
						'Dewey',
						'Freire',
					].map( ( author, index ) => ( {
						...entry,
						id: `other-${ index }`,
						author,
						year: '1950',
						title: `Work ${ index }`,
					} ) ),
					{ ...entry, author: 'Illich', year: '1973' },
				],
			},
		];
		const rect = ( top, height ) => ( {
			top,
			bottom: top + height,
			height,
		} );
		let rectSpy;

		beforeEach( () => {
			// jsdom lays nothing out: the list shows 0–200px, and each entry
			// is 40px tall, in document order.
			rectSpy = jest
				.spyOn( window.HTMLElement.prototype, 'getBoundingClientRect' )
				.mockImplementation( function () {
					if (
						this.classList.contains(
							'bibliography-builder-citation-picker__results'
						)
					) {
						return rect( 0, 200 );
					}

					const buttons = Array.from(
						this.ownerDocument.querySelectorAll(
							'.bibliography-builder-citation-picker__entry'
						)
					);

					return rect( buttons.indexOf( this ) * 40, 40 );
				} );
		} );

		afterEach( () => rectSpy.mockRestore() );

		it( 'focuses the selected source and scrolls the list to it', () => {
			render(
				<CitationPicker
					bibliographies={ longList }
					initialRef={ ID }
					initialLocator="12"
					hasText
					isActive
					onApply={ () => {} }
					onRemove={ () => {} }
				/>
			);

			const selected = screen.getByRole( 'button', {
				name: /Illich 1973/,
			} );

			expect( selected.getAttribute( 'aria-pressed' ) ).toBe( 'true' );
			expect( document.activeElement ).toBe( selected );
			// Entry 6 sits at 200–240px; centred in a 200px list: 200 - 80.
			expect(
				selected.closest(
					'.bibliography-builder-citation-picker__results'
				).scrollTop
			).toBe( 120 );
		} );

		it( 'focuses the search box when the cited source is gone', () => {
			render(
				<CitationPicker
					bibliographies={ longList }
					initialRef="missing"
					hasText
					isActive
					onApply={ () => {} }
					onRemove={ () => {} }
				/>
			);

			expect( document.activeElement ).toBe(
				screen.getByLabelText( 'Search bibliography entries' )
			);
		} );

		it( 'leaves focus to the popover for a new citation', () => {
			render(
				<CitationPicker
					bibliographies={ longList }
					initialRef=""
					hasText={ false }
					isActive={ false }
					onApply={ () => {} }
					onRemove={ () => {} }
				/>
			);

			expect( document.activeElement ).toBe( document.body );
		} );
	} );

	it( 'starts empty for a new citation', () => {
		render(
			<CitationPicker
				bibliographies={ bibliographies }
				initialRef=""
				hasText={ false }
				isActive={ false }
				onApply={ () => {} }
				onRemove={ () => {} }
			/>
		);

		expect(
			screen.getByLabelText( 'Page, chapter or section (optional)' )
		).toHaveProperty( 'value', '' );
	} );

	it( 'offers a footnote in notes styles and adds one', () => {
		const onApply = jest.fn();
		const describe = jest.fn( () => ( { number: 2, text: null } ) );

		render(
			<CitationPicker
				bibliographies={ bibliographies }
				initialRef={ ID }
				hasText
				isActive={ false }
				onApply={ onApply }
				onRemove={ () => {} }
				notes={ { canFootnote: true, inNote: false, describe } }
			/>
		);

		expect( screen.getByLabelText( 'In a footnote' ) ).toHaveProperty(
			'checked',
			true
		);
		// The selected text stays; the citation goes in the note.
		expect(
			screen.queryByLabelText( 'Replace the text with a short citation' )
		).toBeNull();
		expect(
			screen.getByText(
				'Adds footnote 2 with the full citation, as this is the first note citing the work.'
			)
		).toBeTruthy();

		fireEvent.change(
			screen.getByLabelText( 'Page, chapter or section (optional)' ),
			{ target: { value: '12' } }
		);
		fireEvent.click( screen.getByText( 'Add footnote' ) );

		expect( onApply ).toHaveBeenCalledWith(
			expect.objectContaining( { id: ID } ),
			{ locator: '12', replaceText: false, placement: 'footnote' }
		);
	} );

	it( 'cites in the text when asked', () => {
		const onApply = jest.fn();

		render(
			<CitationPicker
				bibliographies={ bibliographies }
				initialRef={ ID }
				hasText={ false }
				isActive={ false }
				onApply={ onApply }
				onRemove={ () => {} }
				notes={ {
					canFootnote: true,
					describe: () => ( { number: 1, text: 'x' } ),
				} }
			/>
		);

		fireEvent.click( screen.getByLabelText( 'In the text' ) );

		expect(
			screen.getByText( 'Inserts: Illich, Tools for Conviviality' )
		).toBeTruthy();

		fireEvent.click( screen.getByText( 'Insert citation' ) );

		expect( onApply.mock.calls[ 0 ][ 1 ] ).toMatchObject( {
			placement: 'text',
		} );

		// The choice holds for the next citation in this session.
		render(
			<CitationPicker
				bibliographies={ bibliographies }
				initialRef={ ID }
				hasText={ false }
				isActive={ false }
				onApply={ () => {} }
				onRemove={ () => {} }
				notes={ { canFootnote: true } }
			/>
		);

		expect( screen.getAllByLabelText( 'In the text' )[ 1 ] ).toHaveProperty(
			'checked',
			true
		);
	} );

	it( 'shows the note form inside a note, with no footnote choice', () => {
		render(
			<CitationPicker
				bibliographies={ bibliographies }
				initialRef={ ID }
				hasText={ false }
				isActive={ false }
				onApply={ () => {} }
				onRemove={ () => {} }
				notes={ {
					canFootnote: true,
					inNote: true,
					describe: () => ( {
						number: 3,
						text: 'Illich, Tools for Conviviality',
					} ),
				} }
			/>
		);

		expect( screen.queryByLabelText( 'In a footnote' ) ).toBeNull();
		expect(
			screen.getByText( 'Inserts: Illich, Tools for Conviviality' )
		).toBeTruthy();
	} );

	it( 'offers no footnote for other styles', () => {
		render(
			<CitationPicker
				bibliographies={ [
					{
						...bibliographies[ 0 ],
						family: 'author-date',
						entries: [
							{
								...bibliographies[ 0 ].entries[ 0 ],
								styleKey: 'apa-7',
							},
						],
					},
				] }
				initialRef={ ID }
				hasText={ false }
				isActive={ false }
				onApply={ () => {} }
				onRemove={ () => {} }
				notes={ { canFootnote: true } }
			/>
		);

		expect( screen.queryByLabelText( 'In a footnote' ) ).toBeNull();
	} );
} );

describe( 'scrollEntryIntoList', () => {
	const at = ( top, height ) => ( {
		getBoundingClientRect: () => ( {
			top,
			bottom: top + height,
			height,
		} ),
	} );

	it( 'leaves the list alone when the entry shows', () => {
		const list = { ...at( 100, 200 ), scrollTop: 30 };

		scrollEntryIntoList( list, at( 150, 40 ) );

		expect( list.scrollTop ).toBe( 30 );
	} );

	it( 'centres an entry below the visible part', () => {
		const list = { ...at( 100, 200 ), scrollTop: 0 };

		scrollEntryIntoList( list, at( 400, 40 ) );

		expect( list.scrollTop ).toBe( 220 );
	} );

	it( 'centres an entry above the visible part', () => {
		const list = { ...at( 100, 200 ), scrollTop: 300 };

		scrollEntryIntoList( list, at( 20, 40 ) );

		expect( list.scrollTop ).toBe( 140 );
	} );
} );

describe( 'keepLocatorInView', () => {
	const makeForm = () => {
		const box = document.createElement( 'div' );
		box.innerHTML =
			'<form><div class="bibliography-builder-citation-picker__locator"><input></div></form>';
		document.body.appendChild( box );
		const form = box.querySelector( 'form' );
		const input = form.querySelector( 'input' );
		input.scrollIntoView = jest.fn();

		return { box, form, input };
	};

	afterEach( () => {
		document.body.innerHTML = '';
		delete window.ResizeObserver;
	} );

	it( 'scrolls the page field into view at once', () => {
		const { form, input } = makeForm();

		expect( keepLocatorInView( form ) ).toBeUndefined();
		expect( input.scrollIntoView ).toHaveBeenCalledWith( {
			block: 'nearest',
		} );
	} );

	it( 'does it again as the popover resizes, until the writer acts', () => {
		let onResize;
		const disconnect = jest.fn();
		window.ResizeObserver = jest.fn( ( callback ) => {
			onResize = callback;

			return { observe: jest.fn(), disconnect };
		} );
		const { box, form, input } = makeForm();

		const stop = keepLocatorInView( form );
		onResize();

		expect( input.scrollIntoView ).toHaveBeenCalledTimes( 2 );

		fireEvent.pointerDown( box );

		expect( disconnect ).toHaveBeenCalled();
		expect( typeof stop ).toBe( 'function' );
	} );

	it( 'does nothing without a page field', () => {
		expect( keepLocatorInView( null ) ).toBeUndefined();
	} );
} );
