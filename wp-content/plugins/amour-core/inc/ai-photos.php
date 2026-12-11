<?php
/**
 * Pictures made with AI (decision 11.12, HANDOFF section 19). Each photo in the media library has a "Made with AI"
 * box; the theme marks such a picture on the site (EU AI Act, article 50: the label is on the picture itself and
 * seen at first view). The photos of the package listed in data/ai-photos.json have the box on until someone
 * saves it, so the mark also shows on a copy whose database was imported before this decision.
 *
 * @package Amour
 */

defined( 'ABSPATH' ) || exit;

/**
 * File names of the package photos made with AI.
 *
 * @return array<int, string>
 */
function amour_ai_photo_files() {
	static $files = null;
	if ( null === $files ) {
		$data  = json_decode( (string) file_get_contents( AMOUR_CORE_DIR . '/data/ai-photos.json' ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local plugin file.
		$files = array_keys( (array) ( $data['files'] ?? array() ) );
	}
	return $files;
}

/**
 * Is this photo made with AI? The box in the media library decides; until it is saved, the list of the package.
 *
 * @param int $id Attachment id.
 * @return bool
 */
function amour_is_ai_photo( $id ) {
	$saved = get_post_meta( (int) $id, 'amour_ai_photo', true );
	if ( '' !== $saved ) {
		return (bool) $saved;
	}
	return in_array( (string) get_post_meta( (int) $id, '_amour_source', true ), amour_ai_photo_files(), true );
}

/**
 * The "Made with AI" box on every photo of the media library.
 */
function amour_register_ai_photo_field() {
	if ( ! function_exists( 'acf_add_local_field_group' ) ) {
		return;
	}
	acf_add_local_field_group(
		array(
			'key'      => 'group_amour_ai_photo',
			'title'    => __( 'Made with AI', 'amour' ),
			'location' => array(
				array(
					array(
						'param'    => 'attachment',
						'operator' => '==',
						'value'    => 'all',
					),
				),
			),
			'fields'   => array(
				array(
					'key'          => 'field_amour_ai_photo',
					'name'         => 'amour_ai_photo',
					'label'        => __( 'Made with AI', 'amour' ),
					'type'         => 'true_false',
					'ui'           => 1,
					'instructions' => __( 'On: the description of the picture ends with "AI-modified photo" for screen readers (EU AI Act, article 50); nothing is shown on the picture. Turn it on for every picture made or changed with AI, and off for our own photos.', 'amour' ),
				),
			),
		)
	);
}
add_action( 'acf/init', 'amour_register_ai_photo_field' );

/**
 * Until the box is saved, it shows what the site does: on for the package photos made with AI.
 *
 * @param mixed      $value   Saved value, null if none.
 * @param int|string $post_id Attachment id.
 * @return mixed
 */
function amour_ai_photo_default( $value, $post_id ) {
	if ( null === $value || '' === $value ) {
		return amour_is_ai_photo( (int) $post_id ) ? 1 : 0;
	}
	return $value;
}
add_filter( 'acf/load_value/key=field_amour_ai_photo', 'amour_ai_photo_default', 10, 2 );
