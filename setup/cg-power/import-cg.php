<?php
/**
 * Test import: CG Power products from products.csv into "CG Power" > <group> > <type>.
 * Run: wp eval-file setup/cg-power/import-cg.php
 * Every product and image gets meta _jp_batch = cg-power, so the batch can be removed cleanly
 * with: wp eval-file setup/cg-power/remove-cg.php
 */
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

$fh = fopen( __DIR__ . '/products.csv', 'r' );
$hd = fgetcsv( $fh );
$hd[0] = preg_replace( '/^\xEF\xBB\xBF/', '', $hd[0] );
$rows = array();
while ( ( $r = fgetcsv( $fh ) ) !== false ) {
	if ( count( $r ) === count( $hd ) ) {
		$rows[] = array_combine( $hd, $r );
	}
}
fclose( $fh );

function jp_cg_term( $name, $parent ) {
	$t = term_exists( $name, 'product_cat', $parent );
	if ( ! $t ) {
		$t = wp_insert_term( $name, 'product_cat', array( 'parent' => $parent ) );
	}
	return (int) $t['term_id'];
}
function jp_cg_list( $text ) {
	$items = array_filter( array_map( 'trim', preg_split( '/\r?\n|;\s*/', $text ) ) );
	if ( ! $items ) {
		return '';
	}
	$items = array_map( function ( $i ) { return esc_html( preg_replace( '/^\d+\.\s*/', '', $i ) ); }, $items );
	return '<ul><li>' . implode( '</li><li>', $items ) . '</li></ul>';
}

$root = jp_cg_term( 'CG Power', 0 );
$n    = 0;
foreach ( $rows as $i => $r ) {
	$sku = 'CG-' . sanitize_title( $r['SKU'] );
	if ( wc_get_product_id_by_sku( $sku ) ) {
		continue;
	}
	$parent = $root;
	foreach ( array_map( 'trim', explode( '>', $r['Category'] ) ) as $part ) {
		if ( '' !== $part ) {
			$parent = jp_cg_term( $part, $parent );
		}
	}
	$p = new WC_Product_Simple();
	$p->set_name( trim( $r['Name'] ) );
	$p->set_sku( $sku );
	$p->set_status( 'publish' );
	$p->set_category_ids( array( $parent ) );
	$p->set_short_description( jp_cg_list( $r['Short description'] ) );
	$desc = '<p>' . esc_html( trim( $r['Description'] ) ) . '</p>';
	if ( trim( $r['Specifications'] ) ) {
		$desc .= '<h3>Specifications</h3>' . jp_cg_list( $r['Specifications'] );
	}
	$p->set_description( $desc );
	$price = trim( $r['Regular price'] );
	if ( '' !== $price && is_numeric( $price ) ) {
		$p->set_regular_price( $price );
	}
	$p->set_reviews_allowed( false );
	$p->set_menu_order( 1000 + $i );
	$pid = $p->save();
	update_post_meta( $pid, '_jp_batch', 'cg-power' );

	$ids = array();
	foreach ( array_slice( array_filter( array_map( 'trim', explode( '|', $r['Image URLs'] ) ) ), 0, 4 ) as $k => $url ) {
		$aid = media_sideload_image( $url, $pid, $r['Name'], 'id' );
		if ( is_wp_error( $aid ) ) {
			WP_CLI::warning( $sku . ' image ' . $k . ': ' . $aid->get_error_message() );
			continue;
		}
		update_post_meta( $aid, '_jp_batch', 'cg-power' );
		update_post_meta( $aid, '_wp_attachment_image_alt', $r['Name'] );
		$ids[] = $aid;
	}
	if ( $ids ) {
		$p = wc_get_product( $pid );
		$p->set_image_id( array_shift( $ids ) );
		$p->set_gallery_image_ids( $ids );
		$p->save();
	}
	$n++;
	WP_CLI::log( sprintf( '[%d/%d] %s', $i + 1, count( $rows ), $r['Name'] ) );
}
delete_transient( 'jp_front_data' );
wc_delete_product_transients();
WP_CLI::success( "Imported $n CG Power products." );
