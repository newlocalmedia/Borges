import {
	ASKED_KEY,
	PREFERENCE_SCOPE,
	PUBLISH_COUNT_KEY,
	REVIEW_NOTICE_ID,
	REVIEW_URL,
	createReviewPromptListener,
} from './review-prompt';

/**
 * A fake registry with just what the listener reads: the editor's save
 * state, the block count, preferences, and notices.
 *
 * @param {Object} options              Starting state.
 * @param {number} [options.blockCount] Bibliography blocks in the post.
 * @param {Object} [options.prefs]      Stored preferences.
 */
function makeRegistry( { blockCount = 1, prefs = {} } = {} ) {
	const state = {
		saving: false,
		autosaving: false,
		succeeded: true,
		status: 'draft',
		blockCount,
		citations: [ { id: 'c1' } ],
		prefs: { ...prefs },
	};
	const createNotice = jest.fn();
	const stores = {
		'core/editor': {
			isSavingPost: () => state.saving,
			isAutosavingPost: () => state.autosaving,
			didPostSaveRequestSucceed: () => state.succeeded,
			getCurrentPostAttribute: ( name ) =>
				name === 'status' ? state.status : undefined,
		},
		'core/block-editor': {
			getBlocksByName: ( name ) =>
				name === 'bibliography-builder/bibliography'
					? Array.from(
							{ length: state.blockCount },
							( _, i ) => `bib-${ i }`
						)
					: [],
			getBlockAttributes: () => ( {
				citations: state.citations,
			} ),
		},
		'core/preferences': {
			get: ( scope, key ) => state.prefs[ `${ scope }/${ key }` ],
		},
	};
	const actions = {
		'core/preferences': {
			set: ( scope, key, value ) => {
				state.prefs[ `${ scope }/${ key }` ] = value;
			},
		},
		'core/notices': { createNotice },
	};

	return {
		state,
		createNotice,
		registry: {
			select: ( name ) => stores[ name ],
			dispatch: ( name ) => actions[ name ],
		},
	};
}

/**
 * Run one manual save through the listener.
 *
 * @param {() => void} listener  The listener.
 * @param {Object}     state     Fake registry state.
 * @param {string}     newStatus Post status after the save.
 */
function save( listener, state, newStatus ) {
	state.saving = true;
	listener();
	state.saving = false;
	state.status = newStatus;
	listener();
}

const key = ( name ) => `${ PREFERENCE_SCOPE }/${ name }`;

describe( 'review prompt', () => {
	it( 'asks once, on the third first-publish of a post with a bibliography', () => {
		const openUrl = jest.fn();
		const { registry, state, createNotice } = makeRegistry();
		const listener = createReviewPromptListener( registry, openUrl );

		for ( let post = 1; post <= 3; post++ ) {
			state.status = 'draft';
			save( listener, state, 'publish' );
			expect( createNotice ).toHaveBeenCalledTimes( post === 3 ? 1 : 0 );
		}

		expect( state.prefs[ key( ASKED_KEY ) ] ).toBe( true );
		const [ status, , options ] = createNotice.mock.calls[ 0 ];
		expect( status ).toBe( 'info' );
		expect( options ).toMatchObject( {
			id: REVIEW_NOTICE_ID,
			isDismissible: true,
		} );

		options.actions[ 0 ].onClick();
		expect( openUrl ).toHaveBeenCalledWith( REVIEW_URL );

		// A fourth post never asks again.
		state.status = 'draft';
		save( listener, state, 'publish' );
		expect( createNotice ).toHaveBeenCalledTimes( 1 );
	} );

	it( 'counts once when its own dispatches call it again at once', () => {
		const { registry, state, createNotice } = makeRegistry();
		let listener = () => {};
		const set = registry.dispatch( 'core/preferences' ).set;

		// The data registry calls every listener on each dispatch, so the
		// listener runs again inside its own preference and notice updates.
		registry.dispatch( 'core/preferences' ).set = ( ...args ) => {
			set( ...args );
			listener();
		};
		createNotice.mockImplementation( () => listener() );
		listener = createReviewPromptListener( registry );

		for ( let post = 1; post <= 3; post++ ) {
			state.status = 'draft';
			save( listener, state, 'publish' );
		}

		expect( state.prefs[ key( PUBLISH_COUNT_KEY ) ] ).toBe( 3 );
		expect( createNotice ).toHaveBeenCalledTimes( 1 );
	} );

	it( 'ignores updates to published posts, drafts, autosaves, and failed saves', () => {
		const { registry, state } = makeRegistry();
		const listener = createReviewPromptListener( registry );

		state.status = 'publish';
		save( listener, state, 'publish' );

		state.status = 'draft';
		save( listener, state, 'draft' );

		state.autosaving = true;
		save( listener, state, 'publish' );
		state.autosaving = false;

		state.status = 'draft';
		state.succeeded = false;
		save( listener, state, 'publish' );

		expect( state.prefs[ key( PUBLISH_COUNT_KEY ) ] ).toBeUndefined();
	} );

	it( 'counts only posts whose bibliography lists a source', () => {
		const { registry, state } = makeRegistry( { blockCount: 0 } );
		const listener = createReviewPromptListener( registry );

		save( listener, state, 'publish' );

		state.blockCount = 1;
		state.citations = [];
		state.status = 'draft';
		save( listener, state, 'publish' );

		expect( state.prefs[ key( PUBLISH_COUNT_KEY ) ] ).toBeUndefined();
	} );

	it( 'stays quiet once asked, and where the editor store is missing', () => {
		const asked = makeRegistry( {
			prefs: { [ key( ASKED_KEY ) ]: true },
		} );
		const listener = createReviewPromptListener( asked.registry );
		save( listener, asked.state, 'publish' );
		expect( asked.state.prefs[ key( PUBLISH_COUNT_KEY ) ] ).toBeUndefined();

		const noEditor = createReviewPromptListener( {
			select: () => undefined,
			dispatch: () => undefined,
		} );
		expect( () => noEditor() ).not.toThrow();
	} );
} );
