import {
	cleanLocator,
	formatLocator,
	getLocatorVariants,
	parseLocator,
	stylePrintsPageLabel,
} from './citation-locator';

describe( 'parseLocator', () => {
	it.each( [
		[ '12', '12' ],
		[ '12–14', '12–14' ],
		[ '12-14', '12-14' ],
		[ '12, 15', '12, 15' ],
		[ '12 and 15', '12 and 15' ],
		[ '12ff', '12ff' ],
		[ '12a', '12a' ],
		[ 'xiv', 'xiv' ],
		[ 'XIV–XX', 'XIV–XX' ],
		[ 'p. 12', '12' ],
		[ 'pp. 12–14', '12–14' ],
		[ 'p.12', '12' ],
		[ 'P. 12', '12' ],
		[ 'p 12', '12' ],
		[ 'pp 12-14', '12-14' ],
		[ 'pg. 12', '12' ],
		[ 'page 12', '12' ],
		[ 'pages 12–14', '12–14' ],
		[ 'p. 12 n. 3', '12 n. 3' ],
	] )( 'reads %p as the page(s) %p', ( typed, value ) => {
		expect( parseLocator( typed ) ).toEqual( { page: true, value } );
	} );

	it.each( [
		'chap. 3',
		'ch. 3',
		'§ 4',
		'sec. 2',
		'n. 7',
		'[47]',
		'art 8',
		's 3',
		'para 12',
		'civil',
		'12 n. 3',
		'pp12',
		'fig. 2',
	] )( 'keeps %p as typed, not a page', ( typed ) => {
		expect( parseLocator( typed ) ).toEqual( {
			page: false,
			value: typed,
		} );
	} );

	it( 'reads nothing from empty or non-string values', () => {
		expect( parseLocator( '' ) ).toEqual( { page: false, value: '' } );
		expect( parseLocator( '   ' ) ).toEqual( { page: false, value: '' } );
		expect( parseLocator( null ) ).toEqual( { page: false, value: '' } );
		expect( parseLocator( 12 ) ).toEqual( { page: true, value: '12' } );
	} );
} );

describe( 'cleanLocator', () => {
	it( 'collapses spaces, trims, and strips inline markup', () => {
		expect( cleanLocator( '  p.   12 ' ) ).toBe( 'p. 12' );
		expect( cleanLocator( '<i>12</i>' ) ).toBe( '12' );
		expect( cleanLocator( undefined ) ).toBe( '' );
	} );
} );

describe( 'stylePrintsPageLabel', () => {
	it( 'is on for APA 7, Harvard, ABNT, IEEE, and Vancouver only', () => {
		const on = [
			'chicago-notes-bibliography',
			'chicago-author-date',
			'apa-7',
			'mla-9',
			'harvard',
			'ieee',
			'vancouver',
			'oscola',
			'abnt',
		].filter( stylePrintsPageLabel );

		expect( on ).toEqual( [
			'apa-7',
			'harvard',
			'ieee',
			'vancouver',
			'abnt',
		] );
	} );
} );

describe( 'formatLocator', () => {
	it.each( [
		[ '12', 'apa-7', 'p. 12' ],
		[ 'p. 12', 'apa-7', 'p. 12' ],
		[ '12–14', 'apa-7', 'pp. 12–14' ],
		[ 'p. 12–14', 'harvard', 'pp. 12–14' ],
		[ '12ff', 'abnt', 'pp. 12ff' ],
		[ 'pp. 12', 'ieee', 'p. 12' ],
		[ 'xiv', 'vancouver', 'p. xiv' ],
		[ 'p. 12', 'mla-9', '12' ],
		[ 'pp. 12–14', 'chicago-author-date', '12–14' ],
		[ 'page 12', 'chicago-notes-bibliography', '12' ],
		[ 'p. 135', 'oscola', '135' ],
		[ '12', 'mla-9', '12' ],
	] )( 'prints page %p in %s as %p', ( typed, styleKey, printed ) => {
		expect( formatLocator( typed, styleKey ) ).toBe( printed );
	} );

	it( 'prints anything that is not a page as typed, in every style', () => {
		for ( const styleKey of [ 'apa-7', 'mla-9', 'ieee', 'oscola' ] ) {
			expect( formatLocator( 'chap. 3', styleKey ) ).toBe( 'chap. 3' );
			expect( formatLocator( '§ 4', styleKey ) ).toBe( '§ 4' );
		}
	} );

	it( 'prints nothing for no locator', () => {
		expect( formatLocator( '', 'apa-7' ) ).toBe( '' );
		expect( formatLocator( undefined, 'mla-9' ) ).toBe( '' );
	} );
} );

describe( 'getLocatorVariants', () => {
	it( 'gives the typed form, then bare and labelled pages', () => {
		expect( getLocatorVariants( 'p. 12' ) ).toEqual( [ 'p. 12', '12' ] );
		expect( getLocatorVariants( '12' ) ).toEqual( [ '12', 'p. 12' ] );
		expect( getLocatorVariants( 'pp. 12–14' ) ).toEqual( [
			'pp. 12–14',
			'12–14',
		] );
		expect( getLocatorVariants( 'page 3' ) ).toEqual( [
			'page 3',
			'3',
			'p. 3',
		] );
	} );

	it( 'gives only the typed form for other locators', () => {
		expect( getLocatorVariants( 'chap. 3' ) ).toEqual( [ 'chap. 3' ] );
		expect( getLocatorVariants( '' ) ).toEqual( [ '' ] );
	} );
} );
