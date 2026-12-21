<?php
/**
 * Store settings for Jeevaa Process. Run: wp eval-file setup.php
 */
$o = array(
	'blogname'                          => 'Jeevaa Process',
	'blogdescription'                   => 'Printing, signage and branding in Hosur since 1975',
	'timezone_string'                   => 'Asia/Kolkata',
	'date_format'                       => 'j F Y',
	'woocommerce_currency'              => 'INR',
	'woocommerce_currency_pos'          => 'left',
	'woocommerce_price_thousand_sep'    => ',',
	'woocommerce_price_decimal_sep'     => '.',
	'woocommerce_price_num_decimals'    => '0',
	'woocommerce_default_country'       => 'IN:TN',
	'woocommerce_store_address'         => 'Friends Complex, near Gandhi Statue, Tank Street',
	'woocommerce_store_address_2'       => '',
	'woocommerce_store_city'            => 'Hosur',
	'woocommerce_store_postcode'        => '635109',
	'woocommerce_allowed_countries'     => 'specific',
	'woocommerce_specific_allowed_countries' => array( 'IN' ),
	'woocommerce_ship_to_countries'     => '',
	'woocommerce_calc_taxes'            => 'no',
	'woocommerce_enable_coupons'        => 'yes',
	'woocommerce_enable_guest_checkout' => 'yes',
	'woocommerce_enable_checkout_login_reminder' => 'yes',
	'woocommerce_enable_signup_and_login_from_checkout' => 'yes',
	'woocommerce_enable_myaccount_registration' => 'yes',
	'woocommerce_enable_reviews'        => 'no',
	'woocommerce_manage_stock'          => 'no',
	'woocommerce_weight_unit'           => 'kg',
	'woocommerce_dimension_unit'        => 'cm',
	'woocommerce_email_from_name'       => 'Jeevaa Process',
	'woocommerce_cart_redirect_after_add' => 'no',
	'woocommerce_enable_ajax_add_to_cart' => 'yes',
	'woocommerce_show_marketplace_suggestions' => 'no',
	'woocommerce_allow_tracking'        => 'no',
	'woocommerce_task_list_hidden'      => 'yes',
);
foreach ( $o as $k => $v ) {
	update_option( $k, $v );
}
$profile              = (array) get_option( 'woocommerce_onboarding_profile', array() );
$profile['completed'] = true;
update_option( 'woocommerce_onboarding_profile', $profile );

// Pages: classic cart and checkout so every payment plugin works.
WC_Install::create_pages();
foreach ( array( 'cart' => '[woocommerce_cart]', 'checkout' => '[woocommerce_checkout]', 'myaccount' => '[woocommerce_my_account]' ) as $key => $sc ) {
	$id = wc_get_page_id( $key );
	if ( $id > 0 ) {
		wp_update_post( array( 'ID' => $id, 'post_content' => '<!-- wp:shortcode -->' . $sc . '<!-- /wp:shortcode -->' ) );
	}
}

// Home page as the static front page.
$home = get_page_by_path( 'home' );
$hid  = $home ? $home->ID : wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Home', 'post_name' => 'home', 'post_content' => '' ) );
update_option( 'show_on_front', 'page' );
update_option( 'page_on_front', $hid );

// Remove sample content from the fresh install.
foreach ( array( get_page_by_path( 'hello-world', OBJECT, 'post' ), get_page_by_path( 'sample-page' ) ) as $sample ) {
	if ( $sample ) {
		wp_delete_post( $sample->ID, true );
	}
}

// Shipping: one zone for India.
$zone = null;
foreach ( WC_Shipping_Zones::get_zones() as $z ) {
	if ( 'India' === $z['zone_name'] ) {
		$zone = new WC_Shipping_Zone( $z['id'] );
	}
}
if ( ! $zone ) {
	$zone = new WC_Shipping_Zone();
	$zone->set_zone_name( 'India' );
	$zone->add_location( 'IN', 'country' );
	$zone->save();
	$flat = $zone->add_shipping_method( 'flat_rate' );
	update_option( 'woocommerce_flat_rate_' . $flat . '_settings', array( 'title' => 'Standard delivery', 'tax_status' => 'none', 'cost' => '99' ) );
	$free = $zone->add_shipping_method( 'free_shipping' );
	update_option( 'woocommerce_free_shipping_' . $free . '_settings', array( 'title' => 'Free delivery', 'requires' => 'min_amount', 'min_amount' => '500', 'ignore_discounts' => 'no' ) );
	$pick = $zone->add_shipping_method( 'local_pickup' );
	update_option( 'woocommerce_local_pickup_' . $pick . '_settings', array( 'title' => 'Pick up from our Hosur shop (free)', 'tax_status' => 'none', 'cost' => '' ) );
}

// Payments: Cash on Delivery on, bank transfer and cheque off.
update_option( 'woocommerce_cod_settings', array(
	'enabled'            => 'yes',
	'title'              => 'Cash on Delivery',
	'description'        => 'Pay in cash or by UPI when your order arrives.',
	'instructions'       => 'Please keep the exact amount ready. You can also pay by UPI at delivery.',
	'enable_for_methods' => array(),
	'enable_for_virtual' => 'yes',
) );
foreach ( array( 'bacs', 'cheque' ) as $g ) {
	$s            = (array) get_option( 'woocommerce_' . $g . '_settings', array() );
	$s['enabled'] = 'no';
	update_option( 'woocommerce_' . $g . '_settings', $s );
}
flush_rewrite_rules();
WP_CLI::success( 'Store settings applied.' );
