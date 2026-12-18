/**
 * Offer to convert Academic Blogger's Toolkit citations, where a post has
 * them.
 *
 * This small listener ships in the editor script. Once per post, it checks
 * the `bibliography_builder_abt` REST field (includes/abt-migration.php),
 * which is null for every post without the toolkit's references. Only when
 * the field holds references and the post still has toolkit markup does it
 * load the converter (./abt-migration.js) as a separate chunk, so other
 * sites never download it.
 */

export const ABT_FIELD = 'bibliography_builder_abt';

const EDITOR_STORE = 'core/editor';

/** Markup the toolkit leaves in post content: citations and its blocks. */
const ABT_MARKUP = /class="[^"]*\b(?:abt-citation|abt_cite)\b|<!-- wp:abt\//;

/** @typedef {(storeName: string) => Object|undefined} RegistrySelect */

/**
 * Whether post content still holds toolkit markup.
 *
 * @param {string} content Serialized post content.
 * @return {boolean} True when there is something to convert.
 */
export function hasAbtMarkup( content ) {
	return typeof content === 'string' && ABT_MARKUP.test( content );
}

/**
 * A data-store listener that offers the conversion once per post.
 *
 * @param {Object}                     registry          Registry with select and dispatch.
 * @param {RegistrySelect}             registry.select   Registry select.
 * @param {RegistrySelect}             registry.dispatch Registry dispatch.
 * @param {(registry: Object) => void} [offer]           Loads and shows the offer.
 * @return {() => void} The listener.
 */
export function createAbtMigrationListener(
	registry,
	offer = ( current ) =>
		import(
			/* webpackChunkName: "abt-migration" */ './abt-migration'
		).then( ( module ) => module.offerAbtMigration( current ) )
) {
	let checkedPostId = null;

	return () => {
		const editor = registry.select( EDITOR_STORE );

		if ( typeof editor?.getCurrentPostId !== 'function' ) {
			return;
		}

		const postId = editor.getCurrentPostId();
		const field = postId
			? editor.getEditedPostAttribute( ABT_FIELD )
			: undefined;

		// Undefined: the record is not loaded yet, or the field is not there.
		if ( ! postId || postId === checkedPostId || field === undefined ) {
			return;
		}

		checkedPostId = postId;

		if (
			field &&
			Array.isArray( field.references ) &&
			field.references.length &&
			hasAbtMarkup( editor.getEditedPostContent() )
		) {
			offer( registry );
		}
	};
}
