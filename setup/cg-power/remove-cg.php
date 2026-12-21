<?php
/**
 * Removes the CG Power test batch: products, their images and the CG Power category tree.
 * Run: wp eval-file setup/cg-power/remove-cg.php
 */
$posts = get_posts( array( 'post_type' => array( 'product', 'attachment' ), 'post_status' => 'any', 'numberposts' => -1, 'meta_key' => '_jp_batch', 'meta_value' => 'cg-power', 'fields' => 'ids' ) );
$np = 0;
$na = 0;
foreach ( $posts as $id ) {
	if ( 'attachment' === get_post_type( $id ) ) {
		wp_delete_attachment( $id, true );
		$na++;
	} else {
		$p = wc_get_product( $id );
		if ( $p ) {
			$p->delete( true );
			$np++;
		}
	}
}
$root = term_exists( 'CG Power', 'product_cat', 0 );
if ( $root ) {
	$ids = get_term_children( (int) $root['term_id'], 'product_cat' );
	$ids[] = (int) $root['term_id'];
	foreach ( array_reverse( $ids ) as $t ) {
		wp_delete_term( $t, 'product_cat' );
	}
}
delete_transient( 'jp_front_data' );
wc_delete_product_transients();
WP_CLI::success( "Removed $np products and $na images, plus the CG Power categories." );
