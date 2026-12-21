<?php
/**
 * Imports the new catalogue (products.csv, WooCommerce export format) as PRIVATE products
 * under "New catalogue > <category>". Uses WooCommerce's own CSV importer, in chunks.
 * Run: wp eval-file setup/new-catalogue/import.php
 * Safe to rerun: products whose SKU already exists are skipped.
 * Every product carries meta _jp_batch = new-catalogue (see publish.php / remove.php).
 */
include_once WC_ABSPATH . 'includes/import/class-wc-product-csv-importer.php';
include_once WC_ABSPATH . 'includes/admin/importers/class-wc-product-csv-importer-controller.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

$file = __DIR__ . '/products.csv';
$map  = array(
	'Type' => 'type', 'SKU' => 'sku', 'Name' => 'name', 'Published' => 'published',
	'Is featured?' => 'featured', 'Visibility in catalog' => 'catalog_visibility',
	'Short description' => 'short_description', 'Description' => 'description',
	'Tax status' => 'tax_status', 'In stock?' => 'stock_status', 'Sold individually?' => 'sold_individually',
	'Regular price' => 'regular_price', 'Categories' => 'category_ids', 'Images' => 'images',
	'Parent' => 'parent_id', 'Position' => 'menu_order',
	'Meta: _source_url' => 'meta:_source_url', 'Meta: _source_product_id' => 'meta:_source_product_id',
	'Meta: _source_unit_price' => 'meta:_source_unit_price', 'Meta: _source_min_quantity' => 'meta:_source_min_quantity',
	'Meta: _source_max_quantity' => 'meta:_source_max_quantity', 'Meta: _jp_batch' => 'meta:_jp_batch',
);
for ( $i = 1; $i <= 11; $i++ ) {
	$map[ "Attribute $i name" ]     = "attributes:name$i";
	$map[ "Attribute $i value(s)" ] = "attributes:value$i";
	$map[ "Attribute $i visible" ]  = "attributes:visible$i";
	$map[ "Attribute $i global" ]   = "attributes:taxonomy$i";
}
// Keep it light: no thumbnails regeneration beyond WordPress defaults.
add_filter( 'woocommerce_product_csv_importer_check_import_file_path', '__return_false' );

$size = filesize( $file );
$pos  = 0;
$tot  = array( 'imported' => 0, 'failed' => 0, 'skipped' => 0, 'updated' => 0 );
$n    = 0;
while ( $pos < $size ) {
	$importer = new WC_Product_CSV_Importer( $file, array(
		'start_pos'       => $pos,
		'lines'           => 10,
		'mapping'         => $map,
		'parse'           => true,
		'update_existing' => false,
		'delimiter'       => ',',
		'prevent_timeouts'=> false,
	) );
	$res = $importer->import();
	foreach ( $tot as $k => $v ) {
		$tot[ $k ] += isset( $res[ $k ] ) ? count( $res[ $k ] ) : 0;
	}
	foreach ( (array) ( $res['failed'] ?? array() ) as $e ) {
		if ( is_wp_error( $e ) ) {
			WP_CLI::warning( $e->get_error_message() );
		}
	}
	$new = $importer->get_file_position();
	if ( $new <= $pos ) {
		break;
	}
	$pos = $new;
	$n  += 10;
	WP_CLI::log( sprintf( '[%d%%] rows ~%d imported %d failed %d skipped %d', round( 100 * $pos / $size ), $n, $tot['imported'], $tot['failed'], $tot['skipped'] ) );
}
wc_delete_product_transients();
WP_CLI::success( sprintf( 'Done. Imported %d, failed %d, skipped %d.', $tot['imported'], $tot['failed'], $tot['skipped'] ) );
