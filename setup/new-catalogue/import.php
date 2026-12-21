<?php
/**
 * Imports the new catalogue (products-jp.csv, built by build.py) as PRIVATE products
 * under "New catalogue > <category>". Uses WooCommerce's own CSV importer, in chunks.
 * Run: wp eval-file setup/new-catalogue/import.php
 * Safe to rerun: products whose SKU already exists are skipped.
 * Every product carries meta _jp_batch = new-catalogue (see publish.php / remove.php).
 * Images are not fetched here (one bad image URL would fail the whole product);
 * their URLs go to meta _jp_images and images.php adds them afterwards.
 */
include_once WC_ABSPATH . 'includes/import/class-wc-product-csv-importer.php';
include_once WC_ABSPATH . 'includes/admin/importers/class-wc-product-csv-importer-controller.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

// The importer only creates categories for a user who may manage them.
$admins = get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) );
wp_set_current_user( (int) $admins[0] );

$file = __DIR__ . '/products-jp.csv';
$map  = array(
	'Type' => 'type', 'SKU' => 'sku', 'Name' => 'name', 'Published' => 'published',
	'Is featured?' => 'featured', 'Visibility in catalog' => 'catalog_visibility',
	'Short description' => 'short_description', 'Description' => 'description',
	'Tax status' => 'tax_status', 'In stock?' => 'stock_status', 'Sold individually?' => 'sold_individually',
	'Regular price' => 'regular_price', 'Categories' => 'category_ids', 'Images' => 'images',
	'Parent' => 'parent_id', 'Position' => 'menu_order',
	'Meta: _jp_batch' => 'meta:_jp_batch', 'Meta: _jp_images' => 'meta:_jp_images', 'Meta: _jp_old_sku' => 'meta:_jp_old_sku',
);
for ( $i = 1; $i <= 11; $i++ ) {
	$map[ "Attribute $i name" ]     = "attributes:name$i";
	$map[ "Attribute $i value(s)" ] = "attributes:value$i";
	$map[ "Attribute $i visible" ]  = "attributes:visible$i";
	$map[ "Attribute $i global" ]   = "attributes:taxonomy$i";
	$map[ "Attribute $i default" ]  = "attributes:default$i";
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
