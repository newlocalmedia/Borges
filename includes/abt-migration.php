<?php
/**
 * Give the editor a post's Academic Blogger's Toolkit references.
 *
 * Academic Blogger's Toolkit (no longer maintained) keeps each post's
 * references as CSL-JSON in post meta: `_abt_state` (`{ references, style }`)
 * since its 5.0 block editor release, and `_abt-reflist-state`
 * (`{ CSL: { id: item }, cache: { style } }`) before that. Borges's editor
 * converts those references into a Borges bibliography and its in-text
 * citations into Cite links (src/lib/abt-migration.js), so it needs to read
 * them, also after the toolkit is deactivated.
 *
 * This adds one read-only REST field, `bibliography_builder_abt`, in the
 * `edit` context only: the references as a list, and the toolkit's style ID.
 * It is null for every post without toolkit data. It has no update callback,
 * so a save never writes it, and the toolkit's meta stays as it is after a
 * conversion. Registering the meta keys themselves would make the editor send
 * them back on every save that edits meta, so this does not.
 *
 * @package BibliographyBuilder
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The REST field that carries the toolkit's references.
 */
const BIBLIOGRAPHY_BUILDER_ABT_FIELD = 'bibliography_builder_abt';

/**
 * A post's toolkit references and style, from either meta format.
 *
 * @param int $post_id Post ID.
 * @return array{references: array, style: string}|null Null without toolkit
 *     references.
 */
function bibliography_builder_get_abt_references( $post_id ) {
	$state = json_decode( (string) get_post_meta( $post_id, '_abt_state', true ), true );

	if ( is_array( $state ) && ! empty( $state['references'] ) && is_array( $state['references'] ) ) {
		$style = $state['style'] ?? '';

		return array(
			'references' => array_values( $state['references'] ),
			'style'      => (string) ( is_array( $style ) ? ( $style['value'] ?? '' ) : $style ),
		);
	}

	$legacy = json_decode( (string) get_post_meta( $post_id, '_abt-reflist-state', true ), true );

	if ( is_array( $legacy ) && ! empty( $legacy['CSL'] ) && is_array( $legacy['CSL'] ) ) {
		$references = array();

		foreach ( $legacy['CSL'] as $id => $item ) {
			if ( is_array( $item ) ) {
				// The legacy map is keyed by ID; keep it on the item.
				$references[] = array_merge( array( 'id' => (string) $id ), $item );
			}
		}

		$style = $legacy['cache']['style'] ?? '';

		return array() === $references ? null : array(
			'references' => $references,
			'style'      => is_string( $style ) ? $style : '',
		);
	}

	return null;
}

/**
 * REST callback for the field.
 *
 * @param mixed $post Prepared post data from the posts controller.
 * @return array|null
 */
function bibliography_builder_rest_abt_field( $post ) {
	$post_id = is_array( $post ) && isset( $post['id'] ) ? (int) $post['id'] : 0;

	if ( $post_id <= 0 || ! current_user_can( 'edit_post', $post_id ) ) {
		return null;
	}

	return bibliography_builder_get_abt_references( $post_id );
}

/**
 * Register the field on post types the block editor can open.
 *
 * Hooked to `rest_api_init`.
 *
 * @return void
 */
function bibliography_builder_register_abt_field() {
	foreach ( get_post_types( array( 'show_in_rest' => true ), 'names' ) as $post_type ) {
		if ( ! post_type_supports( $post_type, 'editor' ) ) {
			continue;
		}

		register_rest_field(
			$post_type,
			BIBLIOGRAPHY_BUILDER_ABT_FIELD,
			array(
				'get_callback' => 'bibliography_builder_rest_abt_field',
				'schema'       => array(
					'description' => __(
						"Academic Blogger's Toolkit references, for conversion to Borges.",
						'borges-bibliography-builder'
					),
					'type'        => array( 'object', 'null' ),
					'context'     => array( 'edit' ),
					'readonly'    => true,
				),
			)
		);
	}
}

add_action( 'rest_api_init', 'bibliography_builder_register_abt_field' );
