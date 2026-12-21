<?php
/**
 * One-time product import for Jeevaa Process. Run: wp eval-file import.php
 * Idempotent: products are matched on meta _jp_source_id.
 */
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/image.php';
$items = json_decode( file_get_contents( __DIR__ . '/products-import.json' ), true );
$cats  = array();
$done  = 0;
$order = 0;
foreach ( $items as $it ) {
	$order++;
	$existing = get_posts( array( 'post_type' => 'product', 'post_status' => 'any', 'meta_key' => '_jp_source_id', 'meta_value' => (string) $it['id'], 'fields' => 'ids', 'numberposts' => 1 ) );
	if ( $existing && get_post_thumbnail_id( $existing[0] ) ) {
		continue;
	}
	if ( $existing ) {
		$old = wc_get_product( $existing[0] );
		if ( $old ) {
			$old->delete( true );
		}
	}
	if ( ! isset( $cats[ $it['cat'] ] ) ) {
		$t = term_exists( $it['cat'], 'product_cat' );
		if ( ! $t ) {
			$t = wp_insert_term( $it['cat'], 'product_cat' );
		}
		$cats[ $it['cat'] ] = (int) $t['term_id'];
	}
	$variants = $it['variants'];
	$p        = $variants ? new WC_Product_Variable() : new WC_Product_Simple();
	$p->set_name( $it['name'] );
	$p->set_status( 'publish' );
	$p->set_catalog_visibility( 'visible' );
	$p->set_description( $it['desc'] );
	$p->set_short_description( $it['short'] ? '<p>' . esc_html( $it['short'] ) . '</p>' : '' );
	$p->set_category_ids( array( $cats[ $it['cat'] ] ) );
	$p->set_sku( 'JP-' . $it['id'] );
	$p->set_menu_order( $order );
	$p->set_stock_status( 'instock' );
	$p->set_reviews_allowed( false );
	if ( ! $variants ) {
		$reg = max( (float) $it['mrp'], (float) $it['price'] );
		$p->set_regular_price( (string) $reg );
		if ( (float) $it['price'] < $reg ) {
			$p->set_sale_price( (string) $it['price'] );
		}
	} else {
		$attr = new WC_Product_Attribute();
		$attr->set_name( 'Size' );
		$attr->set_options( array_map( function ( $v ) { return $v['n']; }, $variants ) );
		$attr->set_visible( true );
		$attr->set_variation( true );
		$p->set_attributes( array( $attr ) );
		$p->set_default_attributes( array( 'size' => $variants[0]['n'] ) );
	}
	$pid = $p->save();
	update_post_meta( $pid, '_jp_source_id', (string) $it['id'] );
	if ( $variants ) {
		$m = 0;
		foreach ( $variants as $v ) {
			$var = new WC_Product_Variation();
			$var->set_parent_id( $pid );
			$var->set_attributes( array( 'size' => $v['n'] ) );
			$reg = max( (float) $v['mrp'], (float) $v['price'] );
			$var->set_regular_price( (string) $reg );
			if ( (float) $v['price'] < $reg ) {
				$var->set_sale_price( (string) $v['price'] );
			}
			$var->set_menu_order( $m++ );
			$var->set_stock_status( 'instock' );
			$var->save();
		}
		WC_Product_Variable::sync( $pid );
	}
	$ids = array();
	foreach ( $it['images'] as $k => $url ) {
		$aid = media_sideload_image( $url, $pid, $it['name'], 'id' );
		if ( is_wp_error( $aid ) ) {
			WP_CLI::warning( $it['id'] . ' image ' . $k . ': ' . $aid->get_error_message() );
			continue;
		}
		update_post_meta( $aid, '_wp_attachment_image_alt', $it['name'] . ( $k ? ' – view ' . ( $k + 1 ) : '' ) );
		$ids[] = $aid;
	}
	$p = wc_get_product( $pid );
	if ( $ids ) {
		$p->set_image_id( array_shift( $ids ) );
		$p->set_gallery_image_ids( $ids );
		$p->save();
	}
	$done++;
	WP_CLI::log( sprintf( '[%d/%d] %s (%s)', $order, count( $items ), $it['name'], $variants ? count( $variants ) . ' sizes' : 'simple' ) );
}
delete_transient( 'jp_front_data' );
wc_delete_product_transients();
WP_CLI::success( "Imported $done products." );
