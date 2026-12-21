<?php
/**
 * Publishes the reviewed new-catalogue products (draft or private -> publish).
 * Run: wp eval-file setup/new-catalogue/publish.php            (everything)
 *      wp eval-file setup/new-catalogue/publish.php "Pens"     (one subcategory, by name)
 */
$only = isset( $args[0] ) ? $args[0] : '';
$q    = array( 'post_type' => 'product', 'post_status' => array( 'private', 'draft' ), 'numberposts' => -1, 'fields' => 'ids', 'meta_key' => '_jp_batch', 'meta_value' => 'new-catalogue' );
if ( $only ) {
	$q['tax_query'] = array( array( 'taxonomy' => 'product_cat', 'field' => 'name', 'terms' => $only ) );
}
$n = 0;
foreach ( get_posts( $q ) as $id ) {
	$p = wc_get_product( $id );
	$p->set_status( 'publish' );
	$p->save();
	$n++;
}
delete_transient( 'jp_front_data' );
wc_delete_product_transients();
WP_CLI::success( "Published $n products." );
