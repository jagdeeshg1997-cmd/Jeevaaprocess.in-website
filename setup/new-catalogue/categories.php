<?php
/**
 * Puts every new-catalogue product into its category from products-jp.csv
 * ("New catalogue > Sub > Leaf"), creating the terms if needed, and takes it
 * out of Uncategorized. Safe to rerun.
 * Run: wp eval-file setup/new-catalogue/categories.php
 */
$fh  = fopen( __DIR__ . '/products-jp.csv', 'r' );
$hdr = fgetcsv( $fh );
$col = array_flip( $hdr );
$n   = 0;
$miss = 0;
while ( ( $row = fgetcsv( $fh ) ) !== false ) {
	if ( 'variation' === $row[ $col['Type'] ] ) {
		continue;
	}
	$pid = wc_get_product_id_by_sku( $row[ $col['SKU'] ] );
	if ( ! $pid ) {
		$miss++;
		continue;
	}
	$parent = 0;
	foreach ( array_map( 'trim', explode( '>', $row[ $col['Categories'] ] ) ) as $name ) {
		$t = term_exists( $name, 'product_cat', $parent );
		if ( ! $t ) {
			$t = wp_insert_term( $name, 'product_cat', array( 'parent' => $parent ) );
		}
		$parent = (int) $t['term_id'];
	}
	wp_set_object_terms( $pid, array( $parent ), 'product_cat', false );
	$n++;
}
wc_delete_product_transients();
$root = term_exists( 'New catalogue', 'product_cat', 0 );
WP_CLI::success( "Categorised $n products, $miss SKUs not found. New catalogue term id: " . ( $root ? $root['term_id'] : 'none' ) );
