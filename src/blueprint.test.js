const fs = require( 'fs' );
const path = require( 'path' );

const rootDir = path.resolve( __dirname, '..' );
const blueprintFiles = [
	'playground/blueprint.json',
	'playground/blueprint-main.json',
	'.wordpress-org/blueprints/blueprint.json',
];

describe( 'Playground blueprints', () => {
	test.each( blueprintFiles )(
		'%s requests intl in both supported Playground forms',
		( relativePath ) => {
			const blueprint = JSON.parse(
				fs.readFileSync( path.join( rootDir, relativePath ), 'utf8' )
			);

			expect( blueprint.phpExtensionBundles ).toContain( 'kitchen-sink' );
			expect( blueprint.features ).toEqual(
				expect.objectContaining( {
					networking: true,
					intl: true,
				} )
			);
		}
	);

	// The released version installs from WordPress.org, which Playground
	// downloads without its CORS proxy (the proxy stalled this demo in
	// Chromium and Firefox from December 2026, #373). WordPress.org serves the
	// same build as the latest GitHub Release.
	test( 'GitHub demo blueprint installs the current release from WordPress.org', () => {
		const blueprint = JSON.parse(
			fs.readFileSync(
				path.join( rootDir, 'playground/blueprint.json' ),
				'utf8'
			)
		);

		const installStep = blueprint.steps.find(
			( step ) => step.step === 'installPlugin'
		);

		expect( installStep ).toEqual(
			expect.objectContaining( {
				pluginData: {
					resource: 'wordpress.org/plugins',
					slug: 'borges-bibliography-builder',
				},
			} )
		);
	} );

	// The main build is served from GitHub Pages, which sends CORS headers, so
	// these blueprints skip Playground's CORS proxy (it sometimes stalls). See
	// docs/playground-main-preview-hosting.md.
	test.each( [
		'playground/blueprint-main.json',
		'playground/blueprint-write-api.json',
	] )(
		'%s installs the main-preview ZIP from GitHub Pages without the CORS proxy',
		( relativePath ) => {
			const blueprint = JSON.parse(
				fs.readFileSync( path.join( rootDir, relativePath ), 'utf8' )
			);

			const installStep = blueprint.steps.find(
				( step ) => step.step === 'installPlugin'
			);

			expect( installStep ).toEqual(
				expect.objectContaining( {
					pluginData: {
						resource: 'url',
						url: 'https://newlocalmedia.github.io/Borges/main-preview/borges-bibliography-builder.zip',
					},
				} )
			);
		}
	);
} );
