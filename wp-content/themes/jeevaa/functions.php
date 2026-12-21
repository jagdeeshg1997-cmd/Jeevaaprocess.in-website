<?php
/**
 * Jeevaa Process theme functions.
 */
defined( 'ABSPATH' ) || exit;

define( 'JP_VER', '1.0.9' );
define( 'JP_WA', '917010850889' );
define( 'JP_MIN_ORDER', 499 );

require_once __DIR__ . '/inc/erp-api.php';

add_action( 'after_setup_theme', function () {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support( 'woocommerce', array(
		'thumbnail_image_width' => 520,
		'single_image_width'    => 900,
		'product_grid'          => array( 'default_columns' => 4, 'default_rows' => 6 ),
	) );
	add_theme_support( 'wc-product-gallery-zoom' );
	add_theme_support( 'wc-product-gallery-lightbox' );
	add_theme_support( 'wc-product-gallery-slider' );
} );

/* ---------- Assets ---------- */
add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style( 'jp-fonts', 'https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap', array(), null );
	wp_enqueue_style( 'jp-style', get_stylesheet_uri(), array(), JP_VER );
	wp_enqueue_script( 'jp-site', get_template_directory_uri() . '/assets/site.js', array(), JP_VER, true );
	wp_add_inline_script( 'jp-site', 'window.JP=' . wp_json_encode( jp_front_data() ) . ';', 'before' );
}, 20 );

add_filter( 'wp_resource_hints', function ( $urls, $type ) {
	if ( 'preconnect' === $type ) {
		$urls[] = 'https://fonts.googleapis.com';
		$urls[] = array( 'href' => 'https://fonts.gstatic.com', 'crossorigin' );
	}
	return $urls;
}, 10, 2 );

add_action( 'wp_head', function () {
	echo '<link rel="icon" href="' . esc_url( get_template_directory_uri() . '/assets/img/logo.png' ) . '">' . "\n";
	echo '<meta name="theme-color" content="#2b0a26">' . "\n";
	if ( is_front_page() ) {
		echo '<meta name="description" content="Jeevaa Process, Hosur: printing, industrial safety signage, labels, ID cards and branding since 1975. Shop 193 products online.">' . "\n";
	}
}, 1 );

/**
 * Data for the home page catalogue (cached; cleared when products change).
 */
function jp_front_data() {
	$data = array( 'img' => get_template_directory_uri() . '/assets/img/', 'products' => array(), 'cats' => array() );
	if ( ! is_front_page() || ! function_exists( 'wc_get_products' ) ) {
		return $data;
	}
	$cached = get_transient( 'jp_front_data' );
	if ( is_array( $cached ) ) {
		return array_merge( $data, $cached );
	}
	$out   = array( 'products' => array(), 'cats' => array() );
	$terms = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => true ) );
	if ( ! is_wp_error( $terms ) ) {
		foreach ( $terms as $t ) {
			if ( 'uncategorized' !== $t->slug ) {
				$out['cats'][ html_entity_decode( $t->name ) ] = get_term_link( $t );
			}
		}
	}
	$products = wc_get_products( array( 'status' => 'publish', 'limit' => -1, 'orderby' => 'menu_order', 'order' => 'ASC' ) );
	foreach ( $products as $p ) {
		$cat  = '';
		$cids = $p->get_category_ids();
		if ( $cids ) {
			$term = get_term( $cids[0], 'product_cat' );
			$cat  = $term && ! is_wp_error( $term ) ? html_entity_decode( $term->name ) : '';
		}
		$price = $p->is_type( 'variable' ) ? $p->get_variation_price( 'min', true ) : $p->get_price();
		$img   = $p->get_image_id() ? wp_get_attachment_image_url( $p->get_image_id(), 'woocommerce_thumbnail' ) : wc_placeholder_img_src();
		$out['products'][] = array(
			'id' => $p->get_id(),
			'n'  => html_entity_decode( $p->get_name() ),
			'c'  => $cat,
			'f'  => (float) $price,
			'i'  => $img,
			'u'  => $p->get_permalink(),
			'sm' => wp_trim_words( wp_strip_all_tags( $p->get_short_description() ), 18, '…' ),
		);
	}
	set_transient( 'jp_front_data', $out, DAY_IN_SECONDS );
	return array_merge( $data, $out );
}
function jp_flush_front_data() {
	delete_transient( 'jp_front_data' );
}
add_action( 'save_post_product', 'jp_flush_front_data' );
add_action( 'woocommerce_update_product', 'jp_flush_front_data' );
add_action( 'edited_product_cat', 'jp_flush_front_data' );
add_action( 'woocommerce_product_set_stock_status', 'jp_flush_front_data' );

/** Footer product-line links. */
function jp_footer_cats() {
	$terms = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => true, 'orderby' => 'count', 'order' => 'DESC', 'number' => 6 ) );
	if ( is_wp_error( $terms ) ) {
		return;
	}
	foreach ( $terms as $t ) {
		if ( 'uncategorized' === $t->slug ) {
			continue;
		}
		printf( '<li><a href="%s">%s</a></li>', esc_url( get_term_link( $t ) ), esc_html( $t->name ) );
	}
	if ( function_exists( 'wc_get_page_permalink' ) ) {
		printf( '<li><a href="%s">All products</a></li>', esc_url( wc_get_page_permalink( 'shop' ) ) );
	}
}

/** Category chips on shop and category pages. */
function jp_cat_chips() {
	$terms = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => true, 'orderby' => 'count', 'order' => 'DESC' ) );
	if ( is_wp_error( $terms ) || ! $terms ) {
		return;
	}
	$current = is_product_category() ? get_queried_object_id() : 0;
	echo '<ul class="jp-cats" aria-label="Product lines">';
	printf( '<li><a href="%s"%s>All</a></li>', esc_url( wc_get_page_permalink( 'shop' ) ), is_shop() ? ' aria-current="page"' : '' );
	foreach ( $terms as $t ) {
		if ( 'uncategorized' === $t->slug ) {
			continue;
		}
		printf( '<li><a href="%s"%s>%s</a></li>', esc_url( get_term_link( $t ) ), $current === $t->term_id ? ' aria-current="page"' : '', esc_html( $t->name ) );
	}
	echo '</ul>';
}

/* ---------- WooCommerce layout ---------- */
remove_action( 'woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10 );
remove_action( 'woocommerce_after_main_content', 'woocommerce_output_content_wrapper_end', 10 );
remove_action( 'woocommerce_sidebar', 'woocommerce_get_sidebar', 10 );
add_filter( 'loop_shop_per_page', function () {
	return 24;
} );
add_filter( 'woocommerce_output_related_products_args', function ( $args ) {
	$args['posts_per_page'] = 4;
	$args['columns']        = 4;
	return $args;
} );
add_action( 'woocommerce_archive_description', 'jp_cat_chips', 5 );

/* Help box under the add-to-cart button. */
add_action( 'woocommerce_single_product_summary', function () {
	global $product;
	$msg = rawurlencode( 'Hi Jeevaa Process, I have a question about: ' . $product->get_name() . ' ' . get_permalink( $product->get_id() ) );
	echo '<div class="jp-help">Need a custom size, bulk quantity or design help? <a href="https://wa.me/' . esc_attr( JP_WA ) . '?text=' . esc_attr( $msg ) . '" target="_blank" rel="noopener">Ask us on WhatsApp</a> or call +91 70108 50889.</div>';
}, 35 );

/* After the order, ask customers to send their artwork. */
add_action( 'woocommerce_thankyou', function ( $order_id ) {
	$order = wc_get_order( $order_id );
	if ( ! $order ) {
		return;
	}
	$msg = rawurlencode( 'Hi Jeevaa Process, here is the artwork for order #' . $order->get_order_number() );
	echo '<div class="jp-help">Please send your logo or artwork for this order on <a href="https://wa.me/' . esc_attr( JP_WA ) . '?text=' . esc_attr( $msg ) . '" target="_blank" rel="noopener">WhatsApp</a> or to jeevaprocess@gmail.com, quoting order #' . esc_html( $order->get_order_number() ) . '.</div>';
}, 5 );

/* Minimum order value. */
function jp_min_order_check() {
	if ( ! WC()->cart || WC()->cart->is_empty() ) {
		return;
	}
	$total = (float) WC()->cart->get_subtotal() + (float) WC()->cart->get_subtotal_tax();
	if ( $total < JP_MIN_ORDER ) {
		wc_add_notice(
			sprintf( 'The minimum order is %1$s. Your cart is %2$s, so please add a little more to check out.', wc_price( JP_MIN_ORDER ), wc_price( $total ) ),
			'error'
		);
	}
}
add_action( 'woocommerce_check_cart_items', 'jp_min_order_check' );

/* When free shipping applies, hide the paid flat rate. */
add_filter( 'woocommerce_package_rates', function ( $rates ) {
	$free = array();
	foreach ( $rates as $id => $rate ) {
		if ( 'free_shipping' === $rate->method_id ) {
			$free[ $id ] = $rate;
		}
	}
	if ( ! $free ) {
		return $rates;
	}
	foreach ( $rates as $id => $rate ) {
		if ( 'local_pickup' === $rate->method_id ) {
			$free[ $id ] = $rate;
		}
	}
	return $free;
}, 100 );

/* Keep the header cart count fresh after AJAX add-to-cart. */
add_filter( 'woocommerce_add_to_cart_fragments', function ( $fragments ) {
	$n = WC()->cart ? WC()->cart->get_cart_contents_count() : 0;
	$fragments['a.cartlink em'] = '<em>' . (int) $n . '</em>';
	return $fragments;
} );

/* Indian phone number required at checkout. */
add_filter( 'woocommerce_billing_fields', function ( $fields ) {
	if ( isset( $fields['billing_phone'] ) ) {
		$fields['billing_phone']['required'] = true;
	}
	return $fields;
} );

/* Trust list under the cart and checkout buttons. */
function jp_trust_list() {
	$ic = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>';
	echo '<ul class="jp-trust">';
	echo '<li>' . $ic . '<span><b>Trusted since 1975</b> by factories, offices and institutions across South India</span></li>';
	echo '<li>' . $ic . '<span><b>Pay your way:</b> UPI or Cash on Delivery</span></li>';
	echo '<li>' . $ic . '<span><b>Free delivery</b> on orders over ₹500, or free store pickup in Hosur</span></li>';
	echo '<li>' . $ic . '<span><b>Artwork help on WhatsApp:</b> +91 70108 50889</span></li>';
	echo '</ul>';
}
add_action( 'woocommerce_after_cart_totals', 'jp_trust_list' );
add_action( 'woocommerce_review_order_after_payment', 'jp_trust_list' );

/** Footer customer-care links. */
function jp_help_links() {
	$links = array(
		'track-order'          => 'Track your order',
		'contact'              => 'Contact us',
		'shipping-policy'      => 'Shipping and delivery',
		'refund-policy'        => 'Returns and refunds',
		'cancellation-policy'  => 'Cancellation',
		'terms-and-conditions' => 'Terms and conditions',
		'privacy-policy'       => 'Privacy policy',
	);
	if ( function_exists( 'wc_get_page_permalink' ) ) {
		printf( '<li><a href="%s">My account and orders</a></li>', esc_url( wc_get_page_permalink( 'myaccount' ) ) );
	}
	foreach ( $links as $slug => $label ) {
		$page = get_page_by_path( $slug );
		if ( $page && 'publish' === $page->post_status ) {
			printf( '<li><a href="%s">%s</a></li>', esc_url( get_permalink( $page ) ), esc_html( $label ) );
		}
	}
}

/* =========================================================
 * Courier choice and order tracking.
 * Order meta keys (readable and writable through the WooCommerce
 * REST API, /wp-json/wc/v3/orders/<id>, in meta_data):
 *   jp_courier_pref  courier the customer asked for at checkout
 *   jp_courier       courier actually used
 *   jp_tracking_no   courier reference / AWB number
 *   jp_tracking_url  optional link to the courier's tracking page
 * ========================================================= */
function jp_couriers() {
	return apply_filters( 'jp_couriers', array(
		''             => 'No preference (we choose the fastest)',
		'DTDC'         => 'DTDC',
		'Professional' => 'The Professional Couriers',
		'ST Courier'   => 'ST Courier',
		'Delhivery'    => 'Delhivery',
		'Blue Dart'    => 'Blue Dart',
		'India Post'   => 'India Post (Speed Post)',
	) );
}

/* Checkout field, after the order notes. */
add_filter( 'woocommerce_checkout_fields', function ( $fields ) {
	$fields['order']['jp_courier'] = array(
		'type'     => 'select',
		'label'    => 'Preferred courier',
		'options'  => jp_couriers(),
		'required' => false,
		'class'    => array( 'form-row-wide' ),
		'priority' => 5,
		'description' => 'Not needed for store pickup. We use your choice wherever it serves your PIN code.',
	);
	return $fields;
} );
add_action( 'woocommerce_checkout_create_order', function ( $order, $data ) {
	$c = isset( $data['jp_courier'] ) ? sanitize_text_field( $data['jp_courier'] ) : '';
	if ( array_key_exists( $c, jp_couriers() ) ) {
		$order->update_meta_data( 'jp_courier_pref', $c ? $c : 'No preference' );
	}
}, 10, 2 );

/* Admin: tracking box on the order screen (works with HPOS and classic orders). */
add_action( 'add_meta_boxes', function () {
	$screen = function_exists( 'wc_get_page_screen_id' ) ? wc_get_page_screen_id( 'shop-order' ) : 'shop_order';
	add_meta_box( 'jp_tracking', 'Courier and tracking', 'jp_tracking_box', $screen, 'side', 'high' );
} );
function jp_tracking_box( $post_or_order ) {
	$order = $post_or_order instanceof WC_Order ? $post_or_order : wc_get_order( $post_or_order->ID );
	if ( ! $order ) {
		return;
	}
	wp_nonce_field( 'jp_tracking', 'jp_tracking_nonce' );
	$pref = $order->get_meta( 'jp_courier_pref' );
	echo '<p><strong>Customer preference:</strong> ' . esc_html( $pref ? $pref : '—' ) . '</p>';
	echo '<p><label>Courier used<br><input type="text" name="jp_courier" list="jp_courier_list" style="width:100%" value="' . esc_attr( $order->get_meta( 'jp_courier' ) ) . '"></label></p>';
	echo '<datalist id="jp_courier_list">';
	foreach ( array_filter( array_keys( jp_couriers() ) ) as $c ) {
		echo '<option value="' . esc_attr( $c ) . '">';
	}
	echo '</datalist>';
	echo '<p><label>Tracking / reference number<br><input type="text" name="jp_tracking_no" style="width:100%" value="' . esc_attr( $order->get_meta( 'jp_tracking_no' ) ) . '"></label></p>';
	echo '<p><label>Tracking link (optional)<br><input type="url" name="jp_tracking_url" style="width:100%" value="' . esc_attr( $order->get_meta( 'jp_tracking_url' ) ) . '"></label></p>';
	echo '<p class="description">The customer sees this in My account, on the Track order page and in the order emails.</p>';
}
add_action( 'woocommerce_process_shop_order_meta', function ( $order_id ) {
	if ( empty( $_POST['jp_tracking_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['jp_tracking_nonce'] ), 'jp_tracking' ) ) {
		return;
	}
	$order = wc_get_order( $order_id );
	if ( ! $order ) {
		return;
	}
	$order->update_meta_data( 'jp_courier', sanitize_text_field( wp_unslash( $_POST['jp_courier'] ?? '' ) ) );
	$order->update_meta_data( 'jp_tracking_no', sanitize_text_field( wp_unslash( $_POST['jp_tracking_no'] ?? '' ) ) );
	$order->update_meta_data( 'jp_tracking_url', esc_url_raw( wp_unslash( $_POST['jp_tracking_url'] ?? '' ) ) );
	$order->save();
}, 50 );

/* Customer-facing tracking block. */
function jp_tracking_html( $order ) {
	$no      = $order->get_meta( 'jp_tracking_no' );
	$courier = $order->get_meta( 'jp_courier' );
	$url     = $order->get_meta( 'jp_tracking_url' );
	$pref    = $order->get_meta( 'jp_courier_pref' );
	$out     = '<section class="jp-track"><h2>Delivery and tracking</h2><dl>';
	$out    .= '<dt>Order status</dt><dd><span class="jp-status">' . esc_html( wc_get_order_status_name( $order->get_status() ) ) . '</span></dd>';
	if ( $no ) {
		$out .= '<dt>Courier</dt><dd>' . esc_html( $courier ? $courier : '—' ) . '</dd>';
		$out .= '<dt>Tracking number</dt><dd>' . esc_html( $no ) . '</dd>';
	} elseif ( $order->has_shipping_method( 'local_pickup' ) ) {
		$out .= '<dt>Delivery</dt><dd>Pick up from our Hosur shop. We will message you when it is ready.</dd>';
	} else {
		$out .= '<dt>Courier</dt><dd>' . esc_html( $pref && 'No preference' !== $pref ? $pref . ' (requested)' : 'Assigned when your order ships' ) . '</dd>';
		$out .= '<dt>Tracking number</dt><dd>Shared here and on WhatsApp once dispatched</dd>';
	}
	$out .= '</dl>';
	if ( $no && $url ) {
		$out .= '<a class="button" href="' . esc_url( $url ) . '" target="_blank" rel="noopener">Track on courier website</a>';
	}
	return $out . '</section>';
}
add_action( 'woocommerce_order_details_before_order_table', function ( $order ) {
	echo jp_tracking_html( $order ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.
} );
add_action( 'woocommerce_email_order_meta', function ( $order, $sent_to_admin, $plain_text ) {
	$no   = $order->get_meta( 'jp_tracking_no' );
	$pref = $order->get_meta( 'jp_courier_pref' );
	if ( $plain_text ) {
		if ( $no ) {
			echo "\nCourier: " . $order->get_meta( 'jp_courier' ) . "\nTracking number: " . $no . "\n";
		} elseif ( $pref ) {
			echo "\nPreferred courier: " . $pref . "\n";
		}
		return;
	}
	if ( $no ) {
		echo '<h2>Tracking</h2><p>Courier: <strong>' . esc_html( $order->get_meta( 'jp_courier' ) ) . '</strong><br>Tracking number: <strong>' . esc_html( $no ) . '</strong>';
		if ( $order->get_meta( 'jp_tracking_url' ) ) {
			echo '<br><a href="' . esc_url( $order->get_meta( 'jp_tracking_url' ) ) . '">Track your parcel</a>';
		}
		echo '</p>';
	} elseif ( $pref ) {
		echo '<p>Preferred courier: <strong>' . esc_html( $pref ) . '</strong></p>';
	}
}, 20, 3 );

/* Track order page: [jp_track_order] lets guests look up an order with order number + email or phone. */
add_shortcode( 'jp_track_order', function () {
	$out = '';
	if ( isset( $_POST['jp_track_nonce'] ) && wp_verify_nonce( sanitize_key( $_POST['jp_track_nonce'] ), 'jp_track' ) ) {
		$num   = absint( wp_unslash( $_POST['jp_order'] ?? 0 ) );
		$who   = strtolower( trim( sanitize_text_field( wp_unslash( $_POST['jp_who'] ?? '' ) ) ) );
		$order = $num ? wc_get_order( $num ) : false;
		$ok    = false;
		if ( $order && $who ) {
			$digits = preg_replace( '/\D/', '', $who );
			$phone  = preg_replace( '/\D/', '', (string) $order->get_billing_phone() );
			$ok     = strtolower( $order->get_billing_email() ) === $who || ( strlen( $digits ) >= 10 && substr( $phone, -10 ) === substr( $digits, -10 ) );
		}
		if ( $ok ) {
			$out .= '<p>Order <strong>#' . esc_html( $order->get_order_number() ) . '</strong>, placed on ' . esc_html( wc_format_datetime( $order->get_date_created() ) ) . '.</p>' . jp_tracking_html( $order );
		} else {
			$out .= '<div class="woocommerce-error" role="alert">We could not find an order with those details. Check the order number and the email or phone number used at checkout, or message us on WhatsApp at +91 70108 50889.</div>';
		}
	}
	$out .= '<form method="post" class="jp-trackform">' . wp_nonce_field( 'jp_track', 'jp_track_nonce', true, false );
	$out .= '<label>Order number<input type="text" name="jp_order" inputmode="numeric" required></label>';
	$out .= '<label>Email or phone used at checkout<input type="text" name="jp_who" autocomplete="email" required></label>';
	$out .= '<button class="btn pri" type="submit">Track order</button></form>';
	return $out;
} );
