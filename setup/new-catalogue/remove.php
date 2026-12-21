<?php
/**
 * Removes the whole new-catalogue batch (products, variations, their images, and the
 * "New catalogue" category tree). The original 193 products are not touched.
 * Run: wp eval-file setup/new-catalogue/remove.php
 */
$ids = get_posts( array( 'post_type' => 'product', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids', 'meta_key' => '_jp_batch', 'meta_value' => 'new-catalogue' ) );
$np  = 0;
$na  = 0;
foreach ( $ids as $id ) {
	$p = wc_get_product( $id );
	if ( ! $p ) {
		continue;
	}
	$imgs = array_merge( array( $p->get_image_id() ), $p->get_gallery_image_ids() );
	foreach ( array_filter( $imgs ) as $a ) {
		if ( (int) wp_get_post_parent_id( $a ) === (int) $id ) {
			wp_delete_attachment( $a, true );
			$na++;
		}
	}
	$p->delete( true );
	$np++;
}
// Any image from the batch that is left over (for example from an interrupted run).
foreach ( get_posts( array( 'post_type' => 'attachment', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids', 'meta_key' => '_jp_batch', 'meta_value' => 'new-catalogue' ) ) as $a ) {
	wp_delete_attachment( $a, true );
	$na++;
}
$root = term_exists( 'New catalogue', 'product_cat', 0 );
if ( $root ) {
	$t = get_term_children( (int) $root['term_id'], 'product_cat' );
	$t[] = (int) $root['term_id'];
	foreach ( array_reverse( $t ) as $id ) {
		wp_delete_term( $id, 'product_cat' );
	}
}
wc_delete_product_transients();
WP_CLI::success( "Removed $np products and $na images." );
