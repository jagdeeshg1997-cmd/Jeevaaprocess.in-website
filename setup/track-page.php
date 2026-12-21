<?php
$p = get_page_by_path( 'track-order' );
$a = array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Track Your Order', 'post_name' => 'track-order', 'post_content' => "<!-- wp:paragraph --><p>Enter your order number and the email or phone number you used at checkout to see your order status, courier and tracking number.</p><!-- /wp:paragraph -->\n<!-- wp:shortcode -->[jp_track_order]<!-- /wp:shortcode -->" );
if ( $p ) { $a['ID'] = $p->ID; wp_update_post( $a ); } else { wp_insert_post( $a ); }
WP_CLI::success( 'Track page ready.' );
foreach ( WC_Shipping_Zones::get_zones() as $z ) {
	foreach ( $z['shipping_methods'] as $m ) {
		if ( 'local_pickup' === $m->id ) {
			$k = 'woocommerce_local_pickup_' . $m->instance_id . '_settings';
			$s = (array) get_option( $k, array() );
			$s['title'] = 'Store pickup (free)';
			update_option( $k, $s );
			WP_CLI::log( 'pickup renamed' );
		}
	}
}
