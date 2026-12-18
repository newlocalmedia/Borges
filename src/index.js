import { registerBlockType } from '@wordpress/blocks';
import { dispatch, select, subscribe } from '@wordpress/data';
import './editor.scss';
import './style.scss';
import Edit from './edit';
import save from './save';
import { deprecated } from './deprecated';
import { registerCitationFormat } from './formats/citation';
import { createAbtMigrationListener } from './lib/abt-migration-detect';
import { createReviewPromptListener } from './lib/review-prompt';
import metadata from '../block.json';
import {
	DEFAULT_CITATION_STYLE,
	getDefaultHeadingText,
} from './lib/formatting';

registerBlockType( metadata.name, {
	edit: Edit,
	deprecated,
	save,
	variations: [
		{
			name: 'default',
			isDefault: true,
			attributes: {
				citationStyle: DEFAULT_CITATION_STYLE,
				headingText: getDefaultHeadingText( DEFAULT_CITATION_STYLE ),
			},
		},
	],
} );

registerCitationFormat();

// Offer to convert Academic Blogger's Toolkit citations on posts that have
// them; see src/lib/abt-migration-detect.js.
subscribe( createAbtMigrationListener( { select, dispatch } ) );

// One request for a WordPress.org review, after a third published post
// with a bibliography; see src/lib/review-prompt.js.
subscribe( createReviewPromptListener( { select, dispatch } ) );
