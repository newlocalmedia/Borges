/**
 * A one-time request for a WordPress.org review, after real use.
 *
 * When someone first publishes a post with a Borges bibliography that lists
 * at least one source, this counts it. On the third such post, the editor
 * shows one dismissible notice asking for a review, and never asks again. Nothing appears on the
 * front end, in other admin screens, or before real use.
 *
 * The count and the "asked" flag live in core's preferences store, which
 * WordPress keeps in the user's own `wp_persisted_preferences` meta, so
 * Borges saves no option or setting of its own (see
 * `.github/scripts/verify-metrics.sh`). Each user is asked at most once.
 *
 * Store names are strings, as in `src/formats/note-insert.js`: the editor,
 * preferences, and notices stores are always loaded in the post editor, and
 * the listener does nothing where one is missing.
 */

import { __ } from '@wordpress/i18n';

const EDITOR_STORE = 'core/editor';
const BLOCK_EDITOR_STORE = 'core/block-editor';
const PREFERENCES_STORE = 'core/preferences';
const NOTICES_STORE = 'core/notices';

const BLOCK_NAME = 'bibliography-builder/bibliography';

export const PREFERENCE_SCOPE = 'bibliography-builder';
export const PUBLISH_COUNT_KEY = 'reviewPromptPublishes';
export const ASKED_KEY = 'reviewPromptAsked';

/** Published posts with a bibliography before the one request. */
export const REVIEW_PROMPT_THRESHOLD = 3;

export const REVIEW_NOTICE_ID = 'bibliography-builder-review-prompt';
export const REVIEW_URL =
	'https://wordpress.org/support/plugin/borges-bibliography-builder/reviews/#new-post';

/** @typedef {(storeName: string) => Object|undefined} RegistrySelect */

/**
 * Whether the post in the editor holds a Borges bibliography with at least
 * one entry: real use, not an empty block.
 *
 * @param {RegistrySelect} select Registry select.
 * @return {boolean} True when a bibliography lists at least one source.
 */
function hasBibliography( select ) {
	const blockEditor = select( BLOCK_EDITOR_STORE );

	if ( typeof blockEditor?.getBlocksByName !== 'function' ) {
		return false;
	}

	return blockEditor
		.getBlocksByName( BLOCK_NAME )
		.some(
			( clientId ) =>
				blockEditor.getBlockAttributes( clientId )?.citations?.length >
				0
		);
}

/**
 * Count one published post, and ask for a review on the threshold.
 *
 * @param {RegistrySelect}        select   Registry select.
 * @param {RegistrySelect}        dispatch Registry dispatch.
 * @param {(url: string) => void} openUrl  Opens the review form.
 */
function countPublishedPost( select, dispatch, openUrl ) {
	const preferences = select( PREFERENCES_STORE );

	if (
		! preferences ||
		preferences.get( PREFERENCE_SCOPE, ASKED_KEY ) === true
	) {
		return;
	}

	const count =
		( Number( preferences.get( PREFERENCE_SCOPE, PUBLISH_COUNT_KEY ) ) ||
			0 ) + 1;
	const setPreference = dispatch( PREFERENCES_STORE ).set;

	setPreference( PREFERENCE_SCOPE, PUBLISH_COUNT_KEY, count );

	if ( count < REVIEW_PROMPT_THRESHOLD ) {
		return;
	}

	// Asked once, whatever the person does with the notice.
	setPreference( PREFERENCE_SCOPE, ASKED_KEY, true );
	dispatch( NOTICES_STORE )?.createNotice(
		'info',
		__(
			'You’ve published three posts with Borges bibliographies. If Borges saves you time, a short review on WordPress.org helps other writers find it.',
			'borges-bibliography-builder'
		),
		{
			id: REVIEW_NOTICE_ID,
			isDismissible: true,
			actions: [
				{
					label: __(
						'Leave a review',
						'borges-bibliography-builder'
					),
					onClick: () => openUrl( REVIEW_URL ),
				},
			],
		}
	);
}

/**
 * A data-store listener that notices a post's first publish.
 *
 * It tracks manual saves (not autosaves): when one finishes successfully,
 * the post was not published before it, is published now, and holds a
 * bibliography, the post counts once.
 *
 * @param {Object}                registry          Registry with select and dispatch.
 * @param {RegistrySelect}        registry.select   Registry select.
 * @param {RegistrySelect}        registry.dispatch Registry dispatch.
 * @param {(url: string) => void} [openUrl]         Opens a URL in a new tab.
 * @return {() => void} The listener.
 */
export function createReviewPromptListener(
	{ select, dispatch },
	openUrl = ( url ) => window.open( url, '_blank', 'noopener,noreferrer' )
) {
	let wasSaving = false;
	/** @type {string|null} */
	let statusBeforeSave = null;

	return () => {
		const editor = select( EDITOR_STORE );

		if ( typeof editor?.isSavingPost !== 'function' ) {
			return;
		}

		const isSaving = editor.isSavingPost() && ! editor.isAutosavingPost();
		const finished = wasSaving && ! isSaving;

		// Update the state before any dispatch below: a dispatch calls this
		// listener again at once, and must see the save as already handled.
		wasSaving = isSaving;

		if ( isSaving && ! finished && statusBeforeSave === null ) {
			statusBeforeSave = editor.getCurrentPostAttribute( 'status' );
		}

		if ( ! finished ) {
			return;
		}

		const wasPublished = statusBeforeSave === 'publish';

		statusBeforeSave = null;

		if (
			! wasPublished &&
			editor.didPostSaveRequestSucceed() &&
			editor.getCurrentPostAttribute( 'status' ) === 'publish' &&
			hasBibliography( select )
		) {
			countPublishedPost( select, dispatch, openUrl );
		}
	};
}
