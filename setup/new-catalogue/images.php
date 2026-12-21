<?php
/**
 * Adds images to the new-catalogue products from the URLs kept in meta _jp_images.
 * Tolerant: an image that cannot be fetched is skipped and logged, never fatal.
 * Resumable: products already done (meta _jp_images_done) are skipped.
 * Attachments get the product name as title and alt text, and meta _jp_batch.
 * Run: wp eval-file setup/new-catalogue/images.php
 */
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

add_filter( 'http_request_host_is_external', '__return_true' );
add_filter( 'http_request_timeout', function () { return 40; } );

$ids = get_posts( array(
	'post_type'   => 'product', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids',
	'meta_query'  => array(
		array( 'key' => '_jp_batch', 'value' => 'new-catalogue' ),
		array( 'key' => '_jp_images_done', 'compare' => 'NOT EXISTS' ),
	),
	'orderby' => 'ID', 'order' => 'ASC',
) );
$total = count( $ids );
$ok = $bad = $done = 0;
foreach ( $ids as $pid ) {
	$product = wc_get_product( $pid );
	$urls    = array_filter( array_map( 'trim', explode( ',', (string) get_post_meta( $pid, '_jp_images', true ) ) ) );
	$att     = array();
	foreach ( array_values( $urls ) as $n => $url ) {
		$url = str_replace( '%2C', ',', $url );
		$tmp = download_url( $url, 40 );
		if ( is_wp_error( $tmp ) ) {
			$bad++;
			WP_CLI::log( "skip $pid: " . $tmp->get_error_message() );
			continue;
		}
		$info = @getimagesize( $tmp );
		$ext  = array( 'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif' );
		if ( ! $info || empty( $ext[ $info['mime'] ] ) ) {
			@unlink( $tmp );
			$bad++;
			WP_CLI::log( "skip $pid: not an image" );
			continue;
		}
		$file = array( 'name' => sanitize_title( $product->get_sku() ) . '-' . ( $n + 1 ) . '.' . $ext[ $info['mime'] ], 'tmp_name' => $tmp );
		$aid  = media_handle_sideload( $file, $pid, $product->get_name() );
		if ( is_wp_error( $aid ) ) {
			@unlink( $tmp );
			$bad++;
			WP_CLI::log( "skip $pid: " . $aid->get_error_message() );
			continue;
		}
		update_post_meta( $aid, '_wp_attachment_image_alt', $product->get_name() );
		update_post_meta( $aid, '_jp_batch', 'new-catalogue' );
		$att[] = $aid;
		$ok++;
	}
	$got = count( $att );
	if ( $att ) {
		$product->set_image_id( array_shift( $att ) );
		$product->set_gallery_image_ids( $att );
		$product->save();
	}
	update_post_meta( $pid, '_jp_images_done', $got ? (string) $got : 'none' );
	$done++;
	if ( 0 === $done % 10 ) {
		WP_CLI::log( sprintf( '[%d/%d] images added %d, skipped %d', $done, $total, $ok, $bad ) );
	}
}
WP_CLI::success( sprintf( 'Products %d, images added %d, skipped %d.', $done, $ok, $bad ) );
