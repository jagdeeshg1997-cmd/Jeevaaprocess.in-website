<?php
/**
 * Extra REST routes for the ERP's "Online store" section (erp.jeevaaprocess.in).
 *
 * The namespace starts with "wc-", so WooCommerce's own REST API key authentication applies:
 * the ERP signs in with the same Consumer key and secret it uses for /wc/v3, and WooCommerce
 * rejects write calls from read-only keys. No WordPress login or cookies are involved.
 *
 *   POST /wp-json/wc-jeevaa/v1/media   multipart "file" (an image)  -> { id, src }
 *        Adds a product photo to the media library, so the ERP can attach it by id.
 */
defined( 'ABSPATH' ) || exit;

add_action( 'rest_api_init', function () {
	register_rest_route(
		'wc-jeevaa/v1',
		'/media',
		array(
			'methods'             => 'POST',
			'callback'            => 'jp_erp_upload_media',
			'permission_callback' => function () {
				return current_user_can( 'upload_files' ) && current_user_can( 'edit_products' );
			},
		)
	);
} );

function jp_erp_upload_media( WP_REST_Request $request ) {
	$files = $request->get_file_params();
	if ( empty( $files['file'] ) || ! empty( $files['file']['error'] ) ) {
		return new WP_Error( 'jp_no_file', 'No photo was received.', array( 'status' => 400 ) );
	}
	$file = $files['file'];
	if ( $file['size'] > 10 * MB_IN_BYTES ) {
		return new WP_Error( 'jp_too_big', 'The photo is larger than 10 MB.', array( 'status' => 400 ) );
	}
	$check = wp_check_filetype_and_ext( $file['tmp_name'], $file['name'], array(
		'jpg|jpeg|jpe' => 'image/jpeg',
		'png'          => 'image/png',
		'webp'         => 'image/webp',
		'gif'          => 'image/gif',
	) );
	if ( empty( $check['type'] ) ) {
		return new WP_Error( 'jp_not_image', 'Please upload a JPG, PNG, WebP or GIF photo.', array( 'status' => 400 ) );
	}
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$_FILES['jp_file'] = $file;
	$id = media_handle_upload( 'jp_file', 0, array(), array( 'test_form' => false ) );
	if ( is_wp_error( $id ) ) {
		return new WP_Error( 'jp_upload_failed', $id->get_error_message(), array( 'status' => 500 ) );
	}
	return rest_ensure_response( array(
		'id'  => $id,
		'src' => wp_get_attachment_url( $id ),
	) );
}
