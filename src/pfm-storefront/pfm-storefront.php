<?php
/**
 * Plugin Name: PFM Storefront
 * Description: New Pure Food Mart storefront helpers: logo, cleaned product photos, order options on the product page and the store checkout design. Display only: it never changes products, prices, stock, orders, CartFlows landing pages or their checkout. This build works only on the staging copy.
 * Version: 2.5.1
 * Author: Pure Food Mart
 * Requires PHP: 7.4
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'PFM_SF_VER', '2.5.1' );
define( 'PFM_SF_IMG_REV', 'b' ); // change when the pictures change
define( 'PFM_SF_DIR', plugin_dir_path( __FILE__ ) );
define( 'PFM_SF_URL', plugin_dir_url( __FILE__ ) );

/** True on the staging copy of the site. */
function pfm_sf_is_staging() {
	return (bool) apply_filters( 'pfm_sf_is_staging', false !== strpos( home_url(), '/staging' ) );
}

/**
 * 'on' or 'off'. Until an administrator uses the switch (Tools > PFM Storefront), the staging copy is on
 * and every other site, the live site included, is off.
 */
function pfm_sf_state() {
	$s = get_option( 'pfm_sf_state' );
	if ( 'on' === $s || 'off' === $s ) {
		return $s;
	}
	return pfm_sf_is_staging() ? 'on' : 'off';
}

/** Safety switch. While the storefront is off, every function below returns at once and the site is untouched. */
function pfm_sf_on() {
	return 'on' === pfm_sf_state() && function_exists( 'WC' );
}

require_once PFM_SF_DIR . 'launch.php';
require_once PFM_SF_DIR . 'update.php';
require_once PFM_SF_DIR . 'banners.php';
register_deactivation_hook( __FILE__, 'pfm_sf_on_deactivate' );
if ( file_exists( PFM_SF_DIR . 'staging-sync.php' ) ) {
	require_once PFM_SF_DIR . 'staging-sync.php'; // staging only; it checks the address itself. Not shipped in the live package.
}

/** Settings. The defaults can be overridden from the draft page named "PFM CONFIG" (JSON). */
function pfm_sf_cfg() {
	static $c = null;
	if ( null !== $c ) {
		return $c;
	}
	$c = array(
		'phone'      => '+8801611249132',
		'phone_show' => '01611-249132',
		'wa'         => '8801611249132',
		'wa_text'    => 'আসসালামু আলাইকুম। আমি অর্ডার করতে চাই:',
		'css'        => '',
		// Storefront only (display rules; nothing is saved on the products):
		// products that must not appear in the new store's lists, search or banners
		'hide'       => array( 8636, 8638, 8639, 579, 676, 16493, 8295, 8296, 8297, 1411, 1131, 1111, 21, 5661, 16798, 16785, 3765, 5559, 5284, 5629, 5631 ), // 5629 and 5631 (powder gur) wait for a good photo
		// products hidden in the catalogue settings (they belong to a landing page) that the new store should still list
		'show'       => array( 91, 92, 5658, 5031, 5030, 16783, 16784 ),
		// hand-picked product rows: put another product in place of a hidden one
		'swap'       => array( 8638 => 92 ),
		// hand-picked product rows: replace a whole row (old list => new list)
		'idsets'     => array( '948,5629,5631,1069' => '91,92,948,1069' ),
		// extra product rows on the home page: placed just before the row whose heading is given in "before"
		'home_rows'  => array(
			array(
				'before' => 'Akher Gur',
				'title'  => 'Katimon Raw Mango',
				'sub'    => 'Green Katimon kacha aam in 3 kg, 5 kg and 6 kg packs.',
				'ids'    => '5658,5031,5030',
			),
		),
		// 2.4.0: order of the home page (display only). Sections are named by their Elementor ids in the bundled home template.
		'home_order' => array(
			'sections' => array( 'featured' => '20a849b', 'usp' => '8608951', 'khejur' => 'ac68e63', 'combo' => 'fdaa353', 'akher' => '6041f24', 'end' => '7edb53b' ),
			'featured' => '5658,92,7964,14766',
			'cats'     => array( 'Mango', 'Akher Gur', 'Khejur Gur', 'Gawa Ghee', 'Til Khaja' ),
			'mango'    => array( 'label' => 'Mango', 'img' => 'mango', 'ids' => array( 5658, 5031, 5030 ) ),
			'more'     => array( 'title' => 'Ghee & Til Khaja', 'sub' => 'Danadar gawa ghee, and til khaja made with akher gur.', 'ids' => '14766,16496,16783,16784' ),
		),
		// 2.4.1: order of the products on the shop and category pages (display only): mango, akher gur, khejur gur, ghee, til khaja, then the rest
		'shop_order' => array( 5658, 5031, 5030, 91, 92, 948, 1069, 7964, 7965, 7966, 577, 443, 445, 16507, 14766, 16496, 16783, 16784 ),
		// wording fixes inside the storefront templates (old text => new text)
		'retext'     => array( 'Try patali, ghee or combo.' => 'Try patali, ghee or danadar.', 'Search gur, ghee, combos' => 'Search gur, ghee, mango' ),
		// photos named inside the page templates (file stem in the media library => cleaned photo)
		'stems'      => array(
			'2025/12/20251207_102527'     => 'patali',
			'2025/12/IMG-20251207-WA0084' => 'danadar',
			'2026/02/20260207_132625'     => 'akher6',
			'2025/09/20260105_191038-1'   => 'combo3',
			'2025/09/20260105_190935-1'   => 'combo5',
			'2026/10/GHEE-PHOTO'          => 'ghee',
			'2026/12/11488'               => 'tilkhaja',
		),
		// short facts under the order buttons on the product page. Only what the business has itself stated.
		'facts'      => array(
			array(
				'ids'   => array( 91, 92, 948, 21, 16798 ),
				'lines' => array( 'Made from local Amrito sugarcane, the variety we have used for four years.', 'Naturally sweet, with its own aroma, colour and grainy (danadar) texture.', 'No artificial colour, preservative, hydrose, soda or white sugar.', 'Made under our own supervision in Chapainawabganj.' ),
			),
			array(
				'ids'   => array( 5629, 5631 ),
				'lines' => array( 'Akher (sugarcane) gur in powder form, also called juice powder.', 'No artificial colour, preservative, hydrose, soda or white sugar.', 'Made under our own supervision in Chapainawabganj.' ),
			),
			array(
				'ids'   => array( 1069 ),
				'lines' => array( 'Chocolate gur made from akher (sugarcane) gur.', 'No artificial colour, preservative, hydrose, soda or white sugar.', 'Made under our own supervision in Chapainawabganj.' ),
			),
			array(
				'ids'   => array( 7964, 7965, 7966, 16507, 577, 443, 445 ),
				'lines' => array( 'Khejur (date palm) gur, made under our own supervision.', 'No artificial colour, preservative, hydrose, soda or white sugar.' ),
			),
			array(
				'ids'   => array( 14766 ),
				'lines' => array( 'Traditional danadar gawa ghee from Sirajganj.', 'Packed in Pure Food Mart\'s own labelled jar.', 'No artificial colour or preservative.' ),
			),
			array(
				'ids'   => array( 16496, 16783, 16784 ),
				'lines' => array( 'Til (sesame) khaja made with akher gur.', 'Made under our own supervision.' ),
			),
			array(
				'ids'   => array( 5658, 5031, 5030 ),
				'lines' => array( 'Katimon is a year-round mango variety. These are picked raw from our own orchard in Chapainawabganj.', 'Sour-sweet and crunchy. About 5 to 6 mangoes make 1 kg.', 'Our own jhal masala comes free with every pack.' ),
			),
		),
		// leave out two style files the storefront does not use (visitors who are not signed in)
		'lean'       => true,
		// category links and tiles to leave out
		'hide_cats'  => array( 'combos' ),
		// product ID => cleaned photo
		'img'        => array(
			7964  => 'patali',
			577   => 'patali',
			7965  => 'danadar',
			443   => 'danadar',
			7966  => 'nolen',
			445   => 'nolen',
			16507 => 'chocokhejur',
			16496 => 'tilkhaja',
			14766 => 'ghee',
			1069  => 'chocoakher',
			948   => 'akher6',
			21    => 'akher',
			91    => 'akher',
			92    => 'akher',
			5658  => 'mango',
			5031  => 'mango',
			5030  => 'mango',
			16783 => 'tilkhaja',
			16784 => 'tilkhaja',
		),
		'alt'        => array(
			'patali'      => 'Patali gur (khejur) in a foil tray',
			'danadar'     => 'Danadar khejur gur jar',
			'nolen'       => 'Nolen (liquid) khejur gur jar',
			'chocokhejur' => 'Chocolate gur (khejur)',
			'tilkhaja'    => 'Til khaja made with akher gur',
			'ghee'        => 'Danadar gawa ghee jar, 500g',
			'chocoakher'  => 'Premium chocolate gur (akher)',
			'akher6'      => 'Special danadar akher gur with its box',
			'akher'       => 'Special danadar akher gur jar',
			'mango'       => 'Green Katimon raw mangoes on the tree',
		),
		// English names shown in the store mini-cart and store checkout (orders keep the saved product titles)
		'names'      => array(
			7964  => 'Jiran Patali Gur (Khejur) 1kg',
			7965  => 'Jiran Danadar Gur (Khejur) 1kg',
			7966  => 'Jiran Nolen Gur (Khejur) 1kg',
			577   => 'Regular Patali Gur (Khejur) 1kg',
			443   => 'Regular Danadar Gur (Khejur) 1kg',
			445   => 'Regular Nolen Gur (Khejur) 1kg',
			16507 => 'Chocolate Gur (Khejur) 500g',
			8296  => '3kg Jiran Khejur Gur Combo',
			8295  => '4kg Jiran Khejur Gur Combo',
			8297  => '4kg Regular Khejur Gur Combo',
			16493 => '3kg Khejur Gur Combo (4 Items)',
			579   => '3kg Patali Danadar Nolen Combo',
			676   => '4kg Patali Danadar Nolen Combo',
			21    => 'Special Danadar Gur (Akher) 2kg',
			91    => 'Special Danadar Gur (Akher) 3kg',
			92    => 'Special Danadar Gur (Akher) 4kg',
			948   => 'Special Danadar Gur (Akher) 6kg',
			1069  => 'Premium Chocolate Gur (Akher) 1kg',
			5629  => 'Powder Gur (Akher) 3kg',
			5631  => 'Powder Gur (Akher) 5kg',
			8639  => '2kg Akher Gur Special Combo',
			8638  => '3kg Akher Gur Special Combo',
			8636  => '5kg Akher Gur Special Combo',
			14766 => 'Danadar Gawa Ghee 500g',
			16496 => 'Til Khaja (Akher Gur) 500g',
			5658  => 'Katimon Raw Mango 3kg',
			5031  => 'Katimon Raw Mango 5kg',
			5030  => 'Katimon Raw Mango 6kg',
			16783 => 'Til Khaja (Akher Gur) 1kg',
			16784 => 'Til Khaja (Akher Gur) 2kg',
		),
	);
	$o = get_option( 'pfm_sf_cfg' );
	if ( is_array( $o ) ) {
		foreach ( $o as $k => $v ) {
			if ( ! array_key_exists( $k, $c ) ) {
				continue;
			}
			$c[ $k ] = ( is_array( $c[ $k ] ) && is_array( $v ) ) ? ( $v + $c[ $k ] ) : $v;
		}
	}
	// Settings saved on single products by the team (Products > edit a product > "PFM Storefront" box) win over the lists above.
	foreach ( pfm_sf_meta_rules() as $pid => $r ) {
		if ( '' !== $r['name'] ) {
			$c['names'][ $pid ] = $r['name'];
		}
		if ( 'show' === $r['vis'] ) {
			$c['hide'] = array_values( array_diff( array_map( 'intval', (array) $c['hide'] ), array( $pid ) ) );
			$c['show'] = array_values( array_unique( array_merge( array_map( 'intval', (array) $c['show'] ), array( $pid ) ) ) );
		} elseif ( 'hide' === $r['vis'] ) {
			$c['show'] = array_values( array_diff( array_map( 'intval', (array) $c['show'] ), array( $pid ) ) );
			$c['hide'] = array_values( array_unique( array_merge( array_map( 'intval', (array) $c['hide'] ), array( $pid ) ) ) );
		}
	}
	return $c;
}

/** Per-product store settings saved by the team: product ID => array( name, vis ). Cached for ten minutes. */
function pfm_sf_meta_rules() {
	global $wpdb;
	$out = get_transient( 'pfm_sf_meta_rules' );
	if ( is_array( $out ) ) {
		return $out;
	}
	$out  = array();
	$rows = $wpdb->get_results( "SELECT post_id, meta_key, meta_value FROM {$wpdb->postmeta} WHERE meta_key IN ('_pfm_sf_name','_pfm_sf_vis') AND meta_value <> ''" ); // phpcs:ignore
	foreach ( (array) $rows as $r ) {
		$id = (int) $r->post_id;
		if ( ! isset( $out[ $id ] ) ) {
			$out[ $id ] = array(
				'name' => '',
				'vis'  => '',
			);
		}
		if ( '_pfm_sf_name' === $r->meta_key ) {
			$out[ $id ]['name'] = sanitize_text_field( $r->meta_value );
		} elseif ( in_array( $r->meta_value, array( 'show', 'hide' ), true ) ) {
			$out[ $id ]['vis'] = $r->meta_value;
		}
	}
	set_transient( 'pfm_sf_meta_rules', $out, 10 * MINUTE_IN_SECONDS );
	return $out;
}

add_action(
	'add_meta_boxes_product',
	function () {
		add_meta_box( 'pfm-sf-box', 'PFM Storefront', 'pfm_sf_meta_box', 'product', 'side', 'high' );
	}
);

function pfm_sf_meta_box( $post ) {
	$name = (string) get_post_meta( $post->ID, '_pfm_sf_name', true );
	$vis  = (string) get_post_meta( $post->ID, '_pfm_sf_vis', true );
	wp_nonce_field( 'pfm_sf_box', 'pfm_sf_box_n' );
	echo '<p><label for="pfm_sf_name"><strong>Name in the new store (English)</strong></label><br><input type="text" id="pfm_sf_name" name="pfm_sf_name" value="' . esc_attr( $name ) . '" style="width:100%" placeholder="e.g. Jiran Patali Gur 1kg"></p>';
	echo '<p><label for="pfm_sf_vis"><strong>Show in the new store</strong></label><br><select id="pfm_sf_vis" name="pfm_sf_vis" style="width:100%">';
	foreach ( array( '' => 'Automatic', 'show' => 'Always show', 'hide' => 'Hide' ) as $k => $l ) {
		echo '<option value="' . esc_attr( $k ) . '"' . selected( $vis, $k, false ) . '>' . esc_html( $l ) . '</option>';
	}
	echo '</select></p><p class="description">Only the new English store uses these. The product title, price, stock, landing pages and orders are not changed. Leave the name empty to keep the current one.</p>';
}

add_action(
	'save_post_product',
	function ( $post_id ) {
		if ( ! isset( $_POST['pfm_sf_box_n'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['pfm_sf_box_n'] ) ), 'pfm_sf_box' ) || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$name = isset( $_POST['pfm_sf_name'] ) ? sanitize_text_field( wp_unslash( $_POST['pfm_sf_name'] ) ) : '';
		$vis  = isset( $_POST['pfm_sf_vis'] ) ? sanitize_key( wp_unslash( $_POST['pfm_sf_vis'] ) ) : '';
		if ( '' !== $name ) {
			update_post_meta( $post_id, '_pfm_sf_name', $name );
		} else {
			delete_post_meta( $post_id, '_pfm_sf_name' );
		}
		if ( in_array( $vis, array( 'show', 'hide' ), true ) ) {
			update_post_meta( $post_id, '_pfm_sf_vis', $vis );
		} else {
			delete_post_meta( $post_id, '_pfm_sf_vis' );
		}
		delete_transient( 'pfm_sf_meta_rules' );
		do_action( 'litespeed_purge_all' );
	}
);

/** True when the request carries any CartFlows marker (a landing page or its order form). */
function pfm_sf_has_wcf() {
	foreach ( array_keys( $_REQUEST ) as $k ) { // phpcs:ignore WordPress.Security.NonceVerification
		if ( false !== strpos( (string) $k, 'wcf' ) ) {
			return true;
		}
	}
	if ( isset( $_POST['post_data'] ) && false !== strpos( (string) wp_unslash( $_POST['post_data'] ), 'wcf' ) ) { // phpcs:ignore
		return true;
	}
	return false;
}

/**
 * Where are we? Returns:
 *  'store'    a new storefront page (home, shop, category, product, search)
 *  'checkout' the store checkout page (not a CartFlows landing page)
 *  'bg'       a background request (AJAX or Store API) sent from a storefront page
 *  ''         anything else: admin, CartFlows landing pages and their order forms, unknown origin
 * Only a positive match switches the storefront features on.
 */
function pfm_sf_ctx() {
	static $c = null;
	if ( null !== $c ) {
		return $c;
	}
	if ( ! pfm_sf_on() ) {
		$c = '';
		return $c;
	}
	$bg = wp_doing_ajax() || isset( $_GET['wc-ajax'] ) || ( defined( 'REST_REQUEST' ) && REST_REQUEST ); // phpcs:ignore
	if ( $bg ) {
		$r    = isset( $_SERVER['HTTP_REFERER'] ) ? (string) wp_unslash( $_SERVER['HTTP_REFERER'] ) : ''; // phpcs:ignore
		$home = preg_replace( '#^https?:#', '', home_url() );
		$rr   = preg_replace( '#^https?:#', '', $r );
		if ( '' === $r || 0 !== strpos( $rr, $home ) || false !== strpos( $r, '/step/' ) || false !== strpos( $r, '/wp-admin/' ) || pfm_sf_has_wcf() ) {
			$c = '';
			return $c;
		}
		$c = 'bg';
		return $c;
	}
	if ( is_admin() ) {
		$c = '';
		return $c;
	}
	if ( ! did_action( 'wp' ) ) {
		return ''; // too early to know, so do not remember the answer
	}
	if ( is_singular( 'cartflows_step' ) || pfm_sf_has_wcf() ) {
		$c = '';
	} elseif ( is_checkout() ) {
		$c = is_page( wc_get_page_id( 'checkout' ) ) ? 'checkout' : '';
		// thank you page of an order that came from a CartFlows landing page: leave it exactly as it is
		if ( 'checkout' === $c && is_order_received_page() ) {
			$oid   = absint( get_query_var( 'order-received' ) );
			$order = $oid ? wc_get_order( $oid ) : false;
			if ( ! $order || $order->get_meta( '_wcf_flow_id' ) || $order->get_meta( '_wcf_checkout_id' ) ) {
				$c = '';
			}
		}
	} elseif ( is_front_page() || is_shop() || is_product() || is_product_taxonomy() || is_cart() || is_search() ) {
		$c = 'store';
	} else {
		$c = '';
	}
	return $c;
}

/** True while the store checkout order summary is being printed (first load or its AJAX refresh). */
function pfm_sf_in_review() {
	$c = pfm_sf_ctx();
	if ( 'checkout' === $c ) {
		return true;
	}
	return 'bg' === $c && isset( $_GET['wc-ajax'] ) && 'update_order_review' === $_GET['wc-ajax']; // phpcs:ignore
}

/* ---------------------------------------------------------------------------
 * 1. Cleaned product photos
 * ------------------------------------------------------------------------- */

/** Creates or refreshes one media item for a file that is already in uploads/pfm-sf. Returns its ID or 0. */
function pfm_sf_media( $existing, $path, $rel, $title, $meta, $alt ) {
	$id = ( $existing && 'attachment' === get_post_type( $existing ) ) ? (int) $existing : 0;
	if ( $id ) {
		update_attached_file( $id, $path );
	} else {
		$id = wp_insert_attachment(
			array(
				'post_mime_type' => 'image/webp',
				'post_title'     => $title,
				'post_status'    => 'inherit',
			),
			$path,
			0,
			true
		);
		if ( is_wp_error( $id ) || ! $id ) {
			return 0;
		}
	}
	$meta['file']       = $rel;
	$meta['filesize']   = (int) filesize( $path );
	$meta['image_meta'] = array();
	wp_update_attachment_metadata( $id, $meta );
	if ( '' !== $alt ) {
		update_post_meta( $id, '_wp_attachment_image_alt', sanitize_text_field( $alt ) );
	}
	return (int) $id;
}

/**
 * Copies the photos into uploads/pfm-sf and registers one media item per photo. No image processing on the server.
 * File names carry the picture revision, so a new set of pictures gets new addresses and no browser shows an old copy.
 */
function pfm_sf_install() {
	if ( ! pfm_sf_on() ) {
		return;
	}
	$up = wp_upload_dir();
	if ( ! empty( $up['error'] ) ) {
		return;
	}
	$dir = trailingslashit( $up['basedir'] ) . 'pfm-sf';
	if ( ! wp_mkdir_p( $dir ) ) {
		return;
	}
	update_option( 'pfm_sf_ver', PFM_SF_VER, true ); // set first, so two visitors at the same moment cannot both start this
	$att = get_option( 'pfm_sf_att', array() );
	if ( ! is_array( $att ) ) {
		$att = array();
	}
	$cfg  = pfm_sf_cfg();
	$reg  = wp_get_registered_image_subsizes();
	$have = array( 100, 150, 300, 700, 800 );
	foreach ( array_unique( array_filter( array_values( $cfg['img'] ) ) ) as $n ) {
		$n    = sanitize_key( $n );
		$stem = 'pfm-' . $n . '-' . PFM_SF_IMG_REV;
		$alt  = ! empty( $cfg['alt'][ $n ] ) ? (string) $cfg['alt'][ $n ] : '';

		// white background photo, in ready-made sizes
		$ok = true;
		foreach ( array_merge( $have, array( 1200 ) ) as $s ) {
			$from = PFM_SF_DIR . 'img/' . $n . '-' . $s . '.webp';
			if ( ! file_exists( $from ) || ! @copy( $from, $dir . '/' . $stem . '-' . $s . '.webp' ) ) { // phpcs:ignore
				$ok = false;
				break;
			}
		}
		$from = PFM_SF_DIR . 'img/' . $n . '-450.webp';
		if ( $ok && file_exists( $from ) ) {
			@copy( $from, $dir . '/' . $stem . '-450.webp' ); // phpcs:ignore
		}
		if ( $ok ) {
			$meta = array(
				'width'  => 1200,
				'height' => 1200,
				'sizes'  => array(),
			);
			foreach ( $reg as $name => $r ) {
				$w    = (int) $r['width'];
				$h    = (int) $r['height'];
				$side = ( $h > 0 ) ? min( $w, $h ) : $w; // the photos are square
				if ( $w > 0 && in_array( $side, $have, true ) ) {
					$f                      = $stem . '-' . $side . '.webp';
					$meta['sizes'][ $name ] = array(
						'file'      => $f,
						'width'     => $side,
						'height'    => $side,
						'mime-type' => 'image/webp',
						'filesize'  => (int) filesize( $dir . '/' . $f ),
					);
				}
			}
			$id = pfm_sf_media( isset( $att[ $n ] ) ? $att[ $n ] : 0, $dir . '/' . $stem . '-1200.webp', 'pfm-sf/' . $stem . '-1200.webp', 'PFM storefront photo: ' . $n, $meta, $alt );
			if ( $id ) {
				$att[ $n ] = $id;
			}
		}

		// the same product on a styled table, shown as the second gallery picture
		$from = PFM_SF_DIR . 'img/' . $n . '-scene.webp';
		$to   = $dir . '/' . $stem . '-scene.webp';
		if ( file_exists( $from ) && @copy( $from, $to ) ) { // phpcs:ignore
			$size = function_exists( 'wp_getimagesize' ) ? wp_getimagesize( $to ) : false;
			$meta = array(
				'width'  => $size ? (int) $size[0] : 1000,
				'height' => $size ? (int) $size[1] : 1000,
				'sizes'  => array(),
			);
			$k    = $n . '__scene';
			$id   = pfm_sf_media( isset( $att[ $k ] ) ? $att[ $k ] : 0, $to, 'pfm-sf/' . $stem . '-scene.webp', 'PFM storefront scene: ' . $n, $meta, '' !== $alt ? $alt . ' on a wooden table' : '' );
			if ( $id ) {
				$att[ $k ] = $id;
			}
		}
	}
	// photos that are no longer in the list above: remove the media item this plugin made for them
	$valid = array_map( 'sanitize_key', array_unique( array_filter( array_values( $cfg['img'] ) ) ) );
	foreach ( $att as $k => $id ) {
		if ( ! in_array( preg_replace( '/__scene$/', '', (string) $k ), $valid, true ) ) {
			$f = (string) get_post_meta( (int) $id, '_wp_attached_file', true );
			if ( 'attachment' === get_post_type( (int) $id ) && 0 === strpos( $f, 'pfm-sf/pfm-' ) ) {
				wp_delete_attachment( (int) $id, true );
			}
			unset( $att[ $k ] );
		}
	}
	update_option( 'pfm_sf_att', $att, false );
	do_action( 'litespeed_purge_all' ); // so cached storefront pages pick up the photos
}
register_activation_hook( __FILE__, 'pfm_sf_install' );

/** After the plugin file is replaced with a newer one, refresh the pictures on the next page view of any kind. */
add_action(
	'init',
	function () {
		if ( pfm_sf_on() && get_option( 'pfm_sf_ver' ) !== PFM_SF_VER ) {
			pfm_sf_install();
		}
	},
	20
);

/** The media ID of the cleaned photo for a product, or 0. */
function pfm_sf_att_for( $pid ) {
	$cfg = pfm_sf_cfg();
	if ( empty( $cfg['img'][ $pid ] ) ) {
		return 0;
	}
	$att = get_option( 'pfm_sf_att' );
	$n   = sanitize_key( $cfg['img'][ $pid ] );
	return ( is_array( $att ) && ! empty( $att[ $n ] ) ) ? (int) $att[ $n ] : 0;
}

/** Show the cleaned photo on storefront pages only. The image saved on the product is not changed. */
add_filter(
	'woocommerce_product_get_image_id',
	function ( $id, $product ) {
		if ( ! pfm_sf_ctx() || ! is_object( $product ) ) {
			return $id;
		}
		$new = pfm_sf_att_for( $product->get_id() );
		return $new ? $new : $id;
	},
	20,
	2
);

/** Product page only: add the lifestyle scene as the second picture. Nothing is saved on the product. */
add_filter(
	'woocommerce_product_get_gallery_image_ids',
	function ( $ids, $product ) {
		if ( 'store' !== pfm_sf_ctx() || ! is_product() || ! is_object( $product ) || (int) get_queried_object_id() !== (int) $product->get_id() ) {
			return $ids;
		}
		$cfg = pfm_sf_cfg();
		$pid = $product->get_id();
		$att = get_option( 'pfm_sf_att' );
		if ( empty( $cfg['img'][ $pid ] ) || ! is_array( $att ) ) {
			return $ids;
		}
		$n = sanitize_key( $cfg['img'][ $pid ] );
		if ( empty( $att[ $n ] ) ) {
			return $ids; // the store photo is not installed, so leave the product's own pictures
		}
		// A product with a store photo shows only store photos: its older gallery pictures are left out here (they stay on the product).
		return empty( $att[ $n . '__scene' ] ) ? array() : array( (int) $att[ $n . '__scene' ] );
	},
	20,
	2
);

/** Old photo address => cleaned photo address, for pictures placed by hand on the home page (banners, category circles). */
function pfm_sf_url_swaps() {
	static $out = null;
	if ( null !== $out ) {
		return $out;
	}
	$out = array();
	$cfg = pfm_sf_cfg();
	$att = get_option( 'pfm_sf_att' );
	$up  = wp_upload_dir();
	if ( ! empty( $up['error'] ) ) {
		return $out;
	}
	$att = is_array( $att ) ? $att : array();
	foreach ( (array) $cfg['stems'] as $base => $n ) {
		$n            = sanitize_key( $n );
		$out[ $base ] = array(
			! empty( $att[ $n ] ) ? trailingslashit( $up['baseurl'] ) . 'pfm-sf/pfm-' . $n . '-' . PFM_SF_IMG_REV : '',
			file_exists( PFM_SF_DIR . 'img/' . $n . '-hero.webp' ) ? PFM_SF_URL . 'img/' . $n . '-hero.webp?v=' . PFM_SF_VER : '',
		);
	}
	foreach ( $cfg['img'] as $pid => $n ) {
		$n = sanitize_key( $n );
		if ( empty( $att[ $n ] ) ) {
			continue;
		}
		$old = (int) get_post_meta( $pid, '_thumbnail_id', true );
		$f   = $old ? (string) get_post_meta( $old, '_wp_attached_file', true ) : '';
		if ( '' === $f ) {
			continue;
		}
		$base = preg_replace( '/(-scaled)?\.[a-z0-9]+$/i', '', $f );
		if ( ! isset( $out[ $base ] ) ) {
			$out[ $base ] = array(
				trailingslashit( $up['baseurl'] ) . 'pfm-sf/pfm-' . $n . '-' . PFM_SF_IMG_REV,
				file_exists( PFM_SF_DIR . 'img/' . $n . '-hero.webp' ) ? PFM_SF_URL . 'img/' . $n . '-hero.webp?v=' . PFM_SF_VER : '',
			);
		}
	}
	return $out;
}

add_filter(
	'elementor/frontend/the_content',
	function ( $html ) {
		if ( 'store' !== pfm_sf_ctx() || ! is_string( $html ) ) {
			return $html;
		}
		$cfg = pfm_sf_cfg();
		if ( ! empty( $cfg['retext'] ) && is_array( $cfg['retext'] ) ) {
			$html = strtr( $html, $cfg['retext'] );
		}
		$html = pfm_sf_cat_links_order( $html, $cfg );
		if ( ! is_front_page() ) {
			return $html;
		}
		foreach ( (array) $cfg['home_rows'] as $row ) {
			if ( empty( $row['before'] ) || empty( $row['ids'] ) || empty( $row['title'] ) ) {
				continue;
			}
			$mark = '<div class="pfm-sh"><h2>' . $row['before'] . '</h2>';
			$pos  = strpos( $html, $mark );
			if ( false === $pos || false !== strpos( $html, 'pfm-row-' . md5( $row['ids'] ) ) ) {
				continue;
			}
			$block  = '<div class="pfm-row-x pfm-row-' . md5( $row['ids'] ) . '"><div class="pfm-sh"><h2>' . esc_html( $row['title'] ) . '</h2></div>';
			$block .= ! empty( $row['sub'] ) ? '<p class="pfm-ss">' . esc_html( $row['sub'] ) . '</p>' : '';
			$block .= '<div class="pfm-grid">' . do_shortcode( '[products ids="' . esc_attr( preg_replace( '/[^0-9,]/', '', $row['ids'] ) ) . '" columns="4"]' ) . '</div></div>';
			$html   = substr( $html, 0, $pos ) . $block . substr( $html, $pos );
		}
		foreach ( (array) $cfg['hide_cats'] as $slug ) {
			$slug = preg_quote( sanitize_title( $slug ), '#' );
			$html = preg_replace( '#<a class="pfm-slide"[^>]*href="[^"]*/product-category/' . $slug . '/?"[^>]*>.*?</a>#s', '', $html );
			$html = preg_replace( '#<a href="[^"]*/product-category/' . $slug . '/?"><i>.*?</a>#s', '', $html );
		}
		$up = wp_upload_dir();
		foreach ( pfm_sf_url_swaps() as $base => $new ) {
			$pat  = '#' . preg_quote( trailingslashit( $up['baseurl'] ) . $base, '#' ) . '(?:-scaled)?(?:-(\d+)x\d+)?\.(?:webp|jpe?g|png)#i';
			$html = preg_replace_callback(
				$pat,
				function ( $m ) use ( $new ) {
					$w = isset( $m[1] ) ? (int) $m[1] : 0;
					if ( $w > 0 && $w <= 300 && '' !== $new[0] ) {
						return $new[0] . '-300.webp'; // small circles and cards: the white photo
					}
					if ( '' !== $new[1] ) {
						return $new[1]; // banners: the studio image when there is one
					}
					return ( '' !== $new[0] ) ? $new[0] . '-800.webp' : $m[0];
				},
				$html
			);
		}
		return pfm_sf_home_order( $html, $cfg );
	},
	20
);

/** 2.5.0: pages outside the shop (terms, privacy, not found...) share the same menus and footer, so their links follow the same order. Never on a landing page. */
add_filter(
	'elementor/frontend/the_content',
	function ( $html ) {
		if ( ! is_string( $html ) || ! pfm_sf_on() || is_admin() || ! did_action( 'wp' ) || '' !== pfm_sf_ctx() || is_singular( 'cartflows_step' ) || pfm_sf_has_wcf() ) {
			return $html;
		}
		if ( false === strpos( $html, 'pfm-dnav' ) && false === strpos( $html, 'pfm-dr-' ) && false === strpos( $html, 'pfm-cols' ) ) {
			return $html; // not our header or footer
		}
		return pfm_sf_cat_links_order( $html, pfm_sf_cfg() );
	},
	21
);

/** 2.4.2: is any pack of the mango in stock? (asked once per page) */
function pfm_sf_mango_on( $cfg ) {
	static $on = null;
	if ( null === $on ) {
		$on = false;
		if ( ! empty( $cfg['home_order']['mango']['ids'] ) && function_exists( 'wc_get_product' ) ) {
			foreach ( (array) $cfg['home_order']['mango']['ids'] as $id ) {
				$p = wc_get_product( (int) $id );
				if ( $p && $p->is_in_stock() ) {
					$on = true;
					break;
				}
			}
		}
	}
	return $on;
}

/**
 * 2.4.2: the category links in the top menu, the side menu, the shop page buttons and the footer
 * follow the same order as the home page: Mango, Akher Gur, Khejur Gur, then the rest. Display only.
 */
function pfm_sf_cat_links_order( $html, $cfg ) {
	// 2.5.0: parcel tracking is not set up yet, so its link is left out of the menus and the footer
	if ( false !== strpos( $html, '/track/' ) ) {
		$new = preg_replace( array( '#<li>\\s*<a\\b[^>]*href="[^"]*/track/?"[^>]*>[^<]*</a>\\s*</li>#', '#<a\\b[^>]*href="[^"]*/track/?"[^>]*>[^<]*</a>#' ), '', $html );
		if ( is_string( $new ) ) {
			$html = $new;
		}
	}
	if ( empty( $cfg['home_order']['mango'] ) || false === strpos( $html, '/product-category/khejur-gur' ) ) {
		return $html;
	}
	$m     = $cfg['home_order']['mango'];
	$up    = wp_upload_dir();
	$file  = 'pfm-sf/pfm-' . sanitize_key( $m['img'] ) . '-' . PFM_SF_IMG_REV . '-150.webp';
	$mango = ( pfm_sf_mango_on( $cfg ) && file_exists( trailingslashit( $up['basedir'] ) . $file ) );
	$make  = function ( $akher ) use ( $m, $up, $file, $mango ) {
		if ( ! $mango ) {
			return '';
		}
		$a = preg_replace( '#href="[^"]*"#', 'href="' . esc_url( home_url( '/?s=mango&post_type=product' ) ) . '"', $akher, 1 );
		$a = preg_replace( '#src="[^"]*"#', 'src="' . esc_url( trailingslashit( $up['baseurl'] ) . $file ) . '"', (string) $a );
		return str_replace( 'Akher Gur', esc_html( $m['label'] ), (string) $a );
	};
	$k   = '<a\\b[^>]*href="[^"]*/product-category/khejur-gur/?"[^>]*>(?:(?!</a>).)*</a>';
	$a   = '<a\\b[^>]*href="[^"]*/product-category/[^"]*"[^>]*>(?:(?!</a>).)*Akher Gur\\s*</a>';
	$new = preg_replace_callback(
		'#(<li>\\s*' . $k . '\\s*</li>)(\\s*)(<li>\\s*' . $a . '\\s*</li>)#s',
		function ( $x ) use ( $make ) {
			return $make( $x[3] ) . $x[3] . $x[2] . $x[1];
		},
		$html
	);
	if ( is_string( $new ) ) {
		$html = $new;
	}
	$new = preg_replace_callback(
		'#(' . $k . ')(\\s*)(' . $a . ')#s',
		function ( $x ) use ( $make ) {
			return $make( $x[3] ) . $x[3] . $x[2] . $x[1];
		},
		$html
	);
	return is_string( $new ) ? $new : $html;
}

/**
 * 2.4.0: puts the home page in the order mango, akher gur, khejur gur, ghee and the rest.
 * Works on the finished page only; nothing is saved. If the page is not built as expected, it is returned unchanged.
 */
function pfm_sf_home_order( $html, $cfg ) {
	if ( empty( $cfg['home_order'] ) || ! is_array( $cfg['home_order'] ) ) {
		return $html;
	}
	$o   = $cfg['home_order'];
	$out = $html;

	// 1. the round category links
	if ( ! empty( $o['cats'] ) && preg_match( '#(<nav class="pfm-cats"[^>]*>)(.*?)(</nav>)#s', $out, $m, PREG_OFFSET_CAPTURE ) ) {
		$links = array();
		if ( preg_match_all( '#<a href="[^"]*"><i>.*?</i><b>(.*?)</b></a>#s', $m[2][0], $mm, PREG_SET_ORDER ) ) {
			foreach ( $mm as $a ) {
				$links[ trim( wp_strip_all_tags( $a[1] ) ) ] = $a[0];
			}
		}
		if ( ! empty( $o['mango'] ) && $links && function_exists( 'wc_get_product' ) ) {
			$stock = false;
			foreach ( (array) $o['mango']['ids'] as $id ) {
				$p = wc_get_product( (int) $id );
				if ( $p && $p->is_in_stock() ) {
					$stock = true;
					break;
				}
			}
			$up   = wp_upload_dir();
			$file = 'pfm-sf/pfm-' . sanitize_key( $o['mango']['img'] ) . '-' . PFM_SF_IMG_REV . '-300.webp';
			if ( $stock && file_exists( trailingslashit( $up['basedir'] ) . $file ) ) {
				$links[ $o['mango']['label'] ] = '<a href="' . esc_url( home_url( '/?s=mango&post_type=product' ) ) . '"><i><img src="' . esc_url( trailingslashit( $up['baseurl'] ) . $file ) . '" alt="" width="150" height="150" loading="lazy"></i><b>' . esc_html( $o['mango']['label'] ) . '</b></a>';
			}
		}
		if ( $links ) {
			$nav = '';
			foreach ( (array) $o['cats'] as $label ) {
				if ( isset( $links[ $label ] ) ) {
					$nav .= $links[ $label ];
					unset( $links[ $label ] );
				}
			}
			$nav .= implode( '', $links );
			$out  = substr( $out, 0, $m[2][1] ) . $nav . substr( $out, $m[2][1] + strlen( $m[2][0] ) );
		}
	}

	// 2. the product rows
	if ( empty( $o['sections'] ) ) {
		return $out;
	}
	$pos  = array();
	$last = -1;
	foreach ( $o['sections'] as $key => $id ) {
		$at = strpos( $out, '<div class="elementor-element elementor-element-' . $id . ' ' );
		if ( false === $at || $at <= $last ) {
			return $out; // not the page we know: leave the rows as they are
		}
		$pos[ $key ] = $at;
		$last        = $at;
	}
	$seg = array(
		'featured' => substr( $out, $pos['featured'], $pos['usp'] - $pos['featured'] ),
		'usp'      => substr( $out, $pos['usp'], $pos['khejur'] - $pos['usp'] ),
		'khejur'   => substr( $out, $pos['khejur'], $pos['combo'] - $pos['khejur'] ),
		'combo'    => substr( $out, $pos['combo'], $pos['akher'] - $pos['combo'] ),
		'akher'    => substr( $out, $pos['akher'], $pos['end'] - $pos['akher'] ),
	);
	if ( ! empty( $o['featured'] ) ) {
		$list = do_shortcode( '[products ids="' . esc_attr( preg_replace( '/[^0-9,]/', '', $o['featured'] ) ) . '" columns="2" orderby="post__in"]' );
		if ( false !== strpos( $list, '<li' ) ) {
			$new = preg_replace_callback(
				'#<div class="woocommerce columns-\d+\s*">\s*<ul class="products.*?</ul>\s*</div>#s',
				function () use ( $list ) {
					return $list;
				},
				$seg['featured'],
				1
			);
			if ( is_string( $new ) ) {
				$seg['featured'] = $new;
			}
		}
	}
	if ( ! empty( $o['more']['ids'] ) && ! empty( $o['more']['title'] ) ) {
		$list = do_shortcode( '[products ids="' . esc_attr( preg_replace( '/[^0-9,]/', '', $o['more']['ids'] ) ) . '" columns="4" orderby="post__in"]' );
		$k    = rtrim( $seg['khejur'] );
		$tail = substr( $seg['khejur'], strlen( $k ) );
		if ( false !== strpos( $list, '<li' ) && preg_match( '#</div>\s*</div>$#', $k ) ) {
			$cut   = strrpos( $k, '</div>', -7 ); // the closing tag of the inner box
			$block = '<div class="pfm-row-x pfm-row-more"><div class="pfm-sh"><h2>' . esc_html( $o['more']['title'] ) . '</h2></div>';
			$block .= ! empty( $o['more']['sub'] ) ? '<p class="pfm-ss">' . esc_html( $o['more']['sub'] ) . '</p>' : '';
			$block .= '<div class="pfm-grid">' . $list . '</div></div>';
			if ( false !== $cut ) {
				$seg['khejur'] = substr( $k, 0, $cut ) . $block . substr( $k, $cut ) . $tail;
			}
		}
	}
	return substr( $out, 0, $pos['featured'] ) . $seg['featured'] . $seg['usp'] . $seg['akher'] . $seg['khejur'] . $seg['combo'] . substr( $out, $pos['end'] );
}

/* ---------------------------------------------------------------------------
 * 1b. Which products the new store lists (display only)
 * ------------------------------------------------------------------------- */

/** IDs of products that carry a "hidden" mark in the catalogue settings. Cached for five minutes. */
function pfm_sf_rec_hidden( $name ) {
	static $c = array();
	if ( isset( $c[ $name ] ) ) {
		return $c[ $name ];
	}
	$key = 'pfm_sf_rh_' . md5( $name );
	$ids = get_transient( $key );
	if ( ! is_array( $ids ) ) {
		$GLOBALS['pfm_sf_busy'] = true;
		$ids                    = get_posts(
			array(
				'post_type'      => 'product',
				'post_status'    => 'publish',
				'fields'         => 'ids',
				'posts_per_page' => -1,
				'no_found_rows'  => true,
				'tax_query'      => array( // phpcs:ignore
					array(
						'taxonomy' => 'product_visibility',
						'field'    => 'name',
						'terms'    => array( $name ),
					),
				),
			)
		);
		$GLOBALS['pfm_sf_busy'] = false;
		set_transient( $key, $ids, 5 * MINUTE_IN_SECONDS );
	}
	$c[ $name ] = array_map( 'intval', (array) $ids );
	return $c[ $name ];
}

/**
 * Applies the store's own list rules to a product query.
 * Returns array( tax_query, post__in, post__not_in ).
 */
function pfm_sf_list_rules( $tax_query, $in, $not_in ) {
	$cfg   = pfm_sf_cfg();
	$hide  = array_map( 'intval', (array) $cfg['hide'] );
	$show  = array_map( 'intval', (array) $cfg['show'] );
	$not   = $hide;
	$terms = function_exists( 'wc_get_product_visibility_term_ids' ) ? wc_get_product_visibility_term_ids() : array();
	if ( $show && is_array( $tax_query ) ) {
		foreach ( $tax_query as $i => $cl ) {
			if ( ! is_array( $cl ) || empty( $cl['taxonomy'] ) || 'product_visibility' !== $cl['taxonomy'] || empty( $cl['operator'] ) || 'NOT IN' !== $cl['operator'] || empty( $cl['terms'] ) ) {
				continue;
			}
			$keep = array();
			foreach ( (array) $cl['terms'] as $t ) {
				$hit = '';
				foreach ( array( 'exclude-from-catalog', 'exclude-from-search' ) as $name ) {
					if ( (string) $t === $name || ( ! empty( $terms[ $name ] ) && is_numeric( $t ) && (int) $t === (int) $terms[ $name ] ) ) {
						$hit = $name;
					}
				}
				if ( '' === $hit ) {
					$keep[] = $t;
				} else {
					// same result as the original rule, except that the products in "show" stay in
					$not = array_merge( $not, array_diff( pfm_sf_rec_hidden( $hit ), $show ) );
				}
			}
			if ( $keep ) {
				$tax_query[ $i ]['terms'] = $keep;
			} else {
				unset( $tax_query[ $i ] );
			}
		}
	}
	$not    = array_values( array_unique( array_map( 'intval', $not ) ) );
	$in     = array_values( array_filter( array_map( 'intval', (array) $in ) ) );
	$not_in = array_values( array_filter( array_map( 'intval', (array) $not_in ) ) );
	if ( $in ) {
		$in = array_values( array_diff( $in, $not ) );
		if ( ! $in ) {
			$in = array( 0 );
		}
	} else {
		$not_in = array_values( array_unique( array_merge( $not_in, $not ) ) );
	}
	return array( $tax_query, $in, $not_in );
}

/** Shop, category and search pages, and background product lists asked for by storefront pages. */
add_action(
	'pre_get_posts',
	function ( $q ) {
		if ( ! empty( $GLOBALS['pfm_sf_busy'] ) || ! pfm_sf_on() || ( is_admin() && ! wp_doing_ajax() ) || ! ( $q instanceof WP_Query ) ) {
			return;
		}
		if ( $q->is_singular() || $q->get( 'p' ) || $q->get( 'name' ) || $q->get( 'product' ) ) {
			return;
		}
		$pt      = $q->get( 'post_type' );
		$is_prod = ( 'product' === $pt ) || ( is_array( $pt ) && array( 'product' ) === array_values( $pt ) );
		if ( $q->is_main_query() ) {
			if ( pfm_sf_has_wcf() || ! ( $q->is_post_type_archive( 'product' ) || $q->is_tax( array( 'product_cat', 'product_tag' ) ) || ( $q->is_search() && $is_prod ) ) ) {
				return;
			}
		} elseif ( ! $is_prod || ! pfm_sf_ctx() ) {
			return;
		}
		$r = pfm_sf_list_rules( $q->get( 'tax_query' ), $q->get( 'post__in' ), $q->get( 'post__not_in' ) );
		$q->set( 'tax_query', is_array( $r[0] ) ? $r[0] : array() );
		$q->set( 'post__in', $r[1] );
		$q->set( 'post__not_in', $r[2] );
		// 2.4.1: our own order on the shop and category pages, unless the visitor picked a sort order
		if ( $q->is_main_query() && ! $q->is_search() && empty( $_GET['orderby'] ) ) { // phpcs:ignore
			$q->set( 'pfm_sf_order', 1 );
		}
	},
	99
);

/** 2.4.1: the shop and category pages list products in the order set in 'shop_order'. Nothing is saved on the products. */
add_filter(
	'posts_clauses',
	function ( $c, $q ) {
		if ( ! ( $q instanceof WP_Query ) || ! $q->get( 'pfm_sf_order' ) || ! is_array( $c ) ) {
			return $c;
		}
		$cfg = pfm_sf_cfg();
		$ids = ! empty( $cfg['shop_order'] ) ? array_values( array_unique( array_filter( array_map( 'intval', (array) $cfg['shop_order'] ) ) ) ) : array();
		if ( ! $ids ) {
			return $c;
		}
		global $wpdb;
		$case = 'CASE ' . $wpdb->posts . '.ID';
		foreach ( $ids as $i => $id ) {
			$case .= ' WHEN ' . $id . ' THEN ' . ( $i + 1 );
		}
		$case        .= ' ELSE ' . ( count( $ids ) + 1 ) . ' END ASC';
		$c['orderby'] = $case . ( ! empty( $c['orderby'] ) ? ', ' . $c['orderby'] : '' );
		return $c;
	},
	99,
	2
);

/** Hand-picked product rows ([products ids="..."]) on storefront pages. */
add_filter(
	'woocommerce_shortcode_products_query',
	function ( $args ) {
		if ( ! pfm_sf_ctx() || ! is_array( $args ) ) {
			return $args;
		}
		$cfg = pfm_sf_cfg();
		if ( ! empty( $args['post__in'] ) ) {
			$ids = array_map( 'intval', (array) $args['post__in'] );
			$key = implode( ',', $ids );
			if ( ! empty( $cfg['idsets'][ $key ] ) ) {
				$ids = array_map( 'intval', explode( ',', (string) $cfg['idsets'][ $key ] ) );
			}
			foreach ( $ids as $i => $id ) {
				if ( ! empty( $cfg['swap'][ $id ] ) ) {
					$ids[ $i ] = (int) $cfg['swap'][ $id ];
				}
			}
			$args['post__in'] = array_values( array_unique( $ids ) );
		}
		$r                    = pfm_sf_list_rules( isset( $args['tax_query'] ) ? $args['tax_query'] : array(), isset( $args['post__in'] ) ? $args['post__in'] : array(), isset( $args['post__not_in'] ) ? $args['post__not_in'] : array() );
		$args['tax_query']    = is_array( $r[0] ) ? $r[0] : array(); // phpcs:ignore
		$args['post__in']     = $r[1];
		$args['post__not_in'] = $r[2];
		if ( ! $args['post__in'] ) {
			unset( $args['post__in'] );
		}
		return $args;
	},
	99
);

add_filter(
	'woocommerce_product_is_visible',
	function ( $visible, $id = 0 ) {
		if ( ! pfm_sf_ctx() ) {
			return $visible;
		}
		$cfg = pfm_sf_cfg();
		$id  = (int) $id;
		if ( in_array( $id, array_map( 'intval', (array) $cfg['hide'] ), true ) ) {
			return false;
		}
		if ( in_array( $id, array_map( 'intval', (array) $cfg['show'] ), true ) ) {
			return true;
		}
		return $visible;
	},
	99,
	2
);

/** English names on storefront pages (lists and the product page). The saved product title is not changed. */
add_filter(
	'the_title',
	function ( $title, $id = 0 ) {
		if ( ! $id || 'store' !== pfm_sf_ctx() ) {
			return $title;
		}
		$cfg = pfm_sf_cfg();
		return ! empty( $cfg['names'][ $id ] ) ? $cfg['names'][ $id ] : $title;
	},
	30,
	2
);
add_filter(
	'document_title_parts',
	function ( $parts ) {
		if ( 'store' === pfm_sf_ctx() && is_product() ) {
			$cfg = pfm_sf_cfg();
			$id  = get_queried_object_id();
			if ( ! empty( $cfg['names'][ $id ] ) ) {
				$parts['title'] = $cfg['names'][ $id ];
			}
		}
		return $parts;
	},
	30
);

/* ---------------------------------------------------------------------------
 * 2. Styles and scripts
 * ------------------------------------------------------------------------- */

add_action(
	'wp_enqueue_scripts',
	function () {
		if ( ! pfm_sf_on() || is_singular( 'cartflows_step' ) || pfm_sf_has_wcf() ) {
			return;
		}
		$c   = pfm_sf_ctx();
		$cfg = pfm_sf_cfg();
		$css = wp_strip_all_tags( (string) $cfg['css'] );
		if ( 'checkout' === $c ) {
			wp_enqueue_style( 'pfm-sf-fonts', 'https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap', array(), null ); // phpcs:ignore
			wp_enqueue_style( 'pfm-sf-co', PFM_SF_URL . 'assets/co.css', array(), (string) filemtime( PFM_SF_DIR . 'assets/co.css' ) );
			wp_enqueue_script( 'pfm-sf-co', PFM_SF_URL . 'assets/co.js', array( 'jquery' ), (string) filemtime( PFM_SF_DIR . 'assets/co.js' ), true );
			wp_localize_script(
				'pfm-sf-co',
				'PFM_CO',
				array(
					'u'    => WC_AJAX::get_endpoint( 'pfm_sf_qty' ),
					'n'    => wp_create_nonce( 'pfm_sf_qty' ),
					'shop' => wc_get_page_permalink( 'shop' ),
				)
			);
			if ( '' !== $css ) {
				wp_add_inline_style( 'pfm-sf-co', $css );
			}
			return;
		}
		if ( function_exists( 'is_checkout' ) && is_checkout() ) {
			return; // some other checkout: leave it alone
		}
		wp_enqueue_style( 'pfm-sf', PFM_SF_URL . 'assets/sf.css', array(), (string) filemtime( PFM_SF_DIR . 'assets/sf.css' ) );
		if ( 'store' === $c && ! empty( $cfg['lean'] ) && ! is_user_logged_in() ) {
			wp_dequeue_style( 'dashicons' );
			wp_dequeue_style( 'thickbox' );
			wp_dequeue_script( 'thickbox' );
		}
		if ( '' !== $css ) {
			wp_add_inline_style( 'pfm-sf', $css );
		}
	},
	99
);

/* ---------------------------------------------------------------------------
 * 3. Product page: WhatsApp order and call to order
 * ------------------------------------------------------------------------- */

function pfm_sf_money( $amount ) {
	return trim( str_replace( "\xc2\xa0", ' ', html_entity_decode( wp_strip_all_tags( wc_price( $amount ) ), ENT_QUOTES, 'UTF-8' ) ) );
}

function pfm_sf_wa_url( $lines ) {
	$cfg = pfm_sf_cfg();
	return 'https://wa.me/' . rawurlencode( preg_replace( '/\D/', '', (string) $cfg['wa'] ) ) . '?text=' . rawurlencode( trim( $cfg['wa_text'] . "\n" . implode( "\n", $lines ) ) );
}

function pfm_sf_icon( $k ) {
	$p = array(
		'wa'    => '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2Zm0 18.2a8.2 8.2 0 0 1-4.2-1.2l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1 1 12 20.2Zm4.5-6.1c-.2-.1-1.5-.7-1.7-.8s-.4-.1-.6.1-.6.8-.8 1-.3.2-.5.1a6.700 6.700 0 0 1-2-1.200 7.400 7.400 0 0 1-1.400-1.700c-.1-.200 0-.400.100-.500l.400-.400.200-.400a.500.500 0 0 0 0-.400l-.700-1.800c-.200-.500-.400-.400-.600-.400h-.500a.900.900 0 0 0-.700.300 2.800 2.800 0 0 0-.900 2.100 4.900 4.900 0 0 0 1 2.600 11.200 11.200 0 0 0 4.300 3.800c.600.300 1.100.400 1.400.500a3.400 3.400 0 0 0 1.600.1 2.600 2.600 0 0 0 1.700-1.200 2.100 2.100 0 0 0 .1-1.200c0-.100-.200-.200-.500-.300Z"/></svg>',
		'call'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 4h3.500l1.700 4.300-2.200 1.400a11 11 0 0 0 6.300 6.300l1.400-2.200L20 15.500V19a2 2 0 0 1-2 2A15 15 0 0 1 3 6a2 2 0 0 1 2-2Z"/></svg>',
		'back'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg>',
		'lock'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="10.500" width="14" height="10" rx="2.500"/><path d="M8 10.500V8a4 4 0 0 1 8 0v2.500"/></svg>',
		'check' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M8 12.300l2.700 2.700L16 9.500"/></svg>',
		'box'   => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3.500 7.500 12 3l8.500 4.500v9L12 21l-8.500-4.500v-9Z"/><path d="M3.500 7.500 12 12l8.500-4.500M12 12v9"/></svg>',
		'tick'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12.500l4.500 4.500L19 7.500"/></svg>',
		'truck' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.500 6.500h11v10h-11zM13.500 10h4l3 3v3.500h-7"/><circle cx="7" cy="17.500" r="1.800"/><circle cx="17" cy="17.500" r="1.800"/></svg>',
		'cash'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="6" width="18" height="12" rx="2"/><circle cx="12" cy="12" r="2.600"/><path d="M6.500 9.500v5M17.500 9.500v5"/></svg>',
		'swap'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 9a8 8 0 0 1 14-3l2 2M20 15a8 8 0 0 1-14 3l-2-2"/><path d="M20 4v4h-4M4 20v-4h4"/></svg>',
		'copy'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="9" width="11" height="11" rx="2"/><path d="M5 15V6a2 2 0 0 1 2-2h9"/></svg>',
		'pin'   => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21s7-6.200 7-11.500A7 7 0 0 0 5 9.500C5 14.800 12 21 12 21Z"/><circle cx="12" cy="9.500" r="2.500"/></svg>',
		'bag'   => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 8h14l-1 12H6L5 8Z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/></svg>',
	);
	return isset( $p[ $k ] ) ? $p[ $k ] : '';
}

add_action(
	'woocommerce_after_add_to_cart_form',
	function () {
		global $product;
		if ( 'store' !== pfm_sf_ctx() || ! is_product() || ! ( $product instanceof WC_Product ) ) {
			return;
		}
		$cfg = pfm_sf_cfg();
		$wa  = pfm_sf_wa_url( array( $product->get_name() . ' (' . pfm_sf_money( $product->get_price() ) . ')', get_permalink( $product->get_id() ) ) );
		echo '<div class="pfm-qo"><p class="pfm-qo-t"><span>Or order directly</span></p><div class="pfm-qo-r">';
		echo '<a class="pfm-qo-b pfm-qo-wa" href="' . esc_url( $wa ) . '" target="_blank" rel="noopener">' . pfm_sf_icon( 'wa' ) . '<span>WhatsApp order</span></a>'; // phpcs:ignore
		echo '<a class="pfm-qo-b pfm-qo-ca" href="tel:' . esc_attr( $cfg['phone'] ) . '">' . pfm_sf_icon( 'call' ) . '<span>Call to order</span></a>'; // phpcs:ignore
		echo '</div></div>';
		foreach ( (array) $cfg['facts'] as $f ) {
			if ( in_array( $product->get_id(), (array) $f['ids'], true ) && ! empty( $f['lines'] ) ) {
				echo '<div class="pfm-facts"><h2>About this product</h2><ul>';
				foreach ( $f['lines'] as $l ) {
					echo '<li>' . pfm_sf_icon( 'tick' ) . '<span>' . esc_html( $l ) . '</span></li>'; // phpcs:ignore
				}
				echo '</ul></div>';
				break;
			}
		}
	},
	20
);

/** Product cards: tell the browser how wide a card really is, and offer a 450 px step, so phones download a small file. */
add_filter(
	'wp_get_attachment_image_attributes',
	function ( $attr, $att, $size ) {
		static $mine = null, $seen = array();
		if ( 'woocommerce_thumbnail' !== $size || ! pfm_sf_on() || is_admin() || ! in_array( pfm_sf_ctx(), array( 'store', 'bg' ), true ) ) {
			return $attr;
		}
		$attr['sizes'] = '(max-width: 767px) 46vw, (max-width: 1100px) 24vw, 270px';
		if ( null === $mine ) {
			$mine = array_flip( array_map( 'intval', (array) get_option( 'pfm_sf_att', array() ) ) );
		}
		if ( isset( $mine[ (int) $att->ID ] ) && ! empty( $attr['srcset'] ) && ! empty( $attr['src'] ) && preg_match( '#^(.+/pfm-sf/(pfm-[a-z0-9]+-[a-z0-9]+))-\d+\.webp$#', $attr['src'], $m ) && false === strpos( $attr['srcset'], '-450.webp' ) ) {
			if ( ! isset( $seen[ $m[2] ] ) ) {
				$up            = wp_upload_dir();
				$seen[ $m[2] ] = file_exists( trailingslashit( $up['basedir'] ) . 'pfm-sf/' . $m[2] . '-450.webp' );
			}
			if ( $seen[ $m[2] ] ) {
				$attr['srcset'] .= ', ' . $m[1] . '-450.webp 450w';
			}
		}
		return $attr;
	},
	20,
	3
);

/** Store search also understands the English product names shown in the store ("mango", "patali", "ghee"). */
add_filter(
	'posts_search',
	function ( $search, $q ) {
		global $wpdb;
		if ( '' === trim( (string) $search ) || ! empty( $GLOBALS['pfm_sf_busy'] ) || is_admin() || ! pfm_sf_on() || ! $q->is_search() || ! $q->is_main_query() || pfm_sf_has_wcf() ) {
			return $search;
		}
		$words = array_filter( preg_split( '/\s+/', strtolower( trim( (string) $q->get( 's' ) ) ) ) );
		if ( ! $words ) {
			return $search;
		}
		$cfg = pfm_sf_cfg();
		$ids = array();
		foreach ( (array) $cfg['names'] as $id => $name ) {
			$name = strtolower( $name );
			$all  = true;
			foreach ( $words as $w ) {
				if ( false === strpos( $name, $w ) ) {
					$all = false;
					break;
				}
			}
			if ( $all ) {
				$ids[] = (int) $id;
			}
		}
		if ( ! $ids ) {
			return $search;
		}
		return " AND ( {$wpdb->posts}.ID IN (" . implode( ',', $ids ) . ') OR ' . preg_replace( '/^\s*AND\s*/', '', $search ) . ' ) ';
	},
	20,
	2
);

/* ---------------------------------------------------------------------------
 * 4. Store checkout (never the CartFlows landing page checkout)
 * ------------------------------------------------------------------------- */

/** A clean, distraction free page frame for the store checkout and its thank you page. */
add_filter(
	'template_include',
	function ( $t ) {
		return ( 'checkout' === pfm_sf_ctx() ) ? PFM_SF_DIR . 'checkout-template.php' : $t;
	},
	9999
);

/** "Buy now" opens /checkout/?add-to-cart=ID. Go on to the clean address so a page refresh cannot add the item twice. */
add_filter(
	'woocommerce_add_to_cart_redirect',
	function ( $url ) {
		if ( ! pfm_sf_on() || empty( $_GET['add-to-cart'] ) || wp_doing_ajax() || pfm_sf_has_wcf() ) { // phpcs:ignore
			return $url;
		}
		$co   = wc_get_checkout_url();
		$path = untrailingslashit( (string) wp_parse_url( $co, PHP_URL_PATH ) );
		$req  = isset( $_SERVER['REQUEST_URI'] ) ? untrailingslashit( (string) wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ), PHP_URL_PATH ) ) : ''; // phpcs:ignore
		return ( '' !== $path && $req === $path ) ? $co : $url;
	},
	99
);

/** Short English labels and helpful placeholders. Field keys, order and required rules are not touched. */
add_filter(
	'woocommerce_checkout_fields',
	function ( $f ) {
		if ( ! pfm_sf_in_review() && ! ( 'bg' === pfm_sf_ctx() && isset( $_GET['wc-ajax'] ) && 'checkout' === $_GET['wc-ajax'] ) ) { // phpcs:ignore
			return $f;
		}
		$t = array(
			'billing_first_name' => array( 'Full name', 'Your name' ),
			'billing_phone'      => array( 'Mobile number', '01XXXXXXXXX' ),
			'billing_address_1'  => array( 'Full address', 'House, road, area, thana, district' ),
		);
		foreach ( $t as $k => $v ) {
			if ( isset( $f['billing'][ $k ] ) ) {
				$f['billing'][ $k ]['label']       = $v[0];
				$f['billing'][ $k ]['placeholder'] = $v[1];
			}
		}
		if ( isset( $f['billing']['billing_phone'] ) ) {
			$f['billing']['billing_phone']['custom_attributes']['inputmode'] = 'numeric';
			// 2.5.0: name, mobile, address. Only the order on the page changes; the field and what is saved stay the same.
			if ( isset( $f['billing']['billing_first_name']['priority'], $f['billing']['billing_address_1']['priority'] ) ) {
				$a = (int) $f['billing']['billing_first_name']['priority'];
				$b = (int) $f['billing']['billing_address_1']['priority'];
				if ( $b - $a > 1 ) {
					$f['billing']['billing_phone']['priority'] = $a + max( 1, (int) floor( ( $b - $a ) / 2 ) );
				}
			}
		}
		return $f;
	},
	99999
);

/** WooCommerce rewrites the address and phone labels in the browser. Give that script the same wording and the same required rule as the form. */
add_filter(
	'woocommerce_get_script_data',
	function ( $params, $handle ) {
		if ( 'wc-address-i18n' !== $handle || 'checkout' !== pfm_sf_ctx() || empty( $params['locale'] ) ) {
			return $params;
		}
		$l = json_decode( $params['locale'], true );
		if ( ! is_array( $l ) ) {
			return $params;
		}
		$bf = WC()->checkout() ? WC()->checkout()->get_checkout_fields( 'billing' ) : array();
		$t  = array(
			'address_1' => 'billing_address_1',
			'phone'     => 'billing_phone',
		);
		foreach ( $l as $k => $v ) {
			foreach ( $t as $short => $key ) {
				if ( empty( $bf[ $key ] ) || ( 'default' !== $k && ! isset( $v[ $short ] ) ) ) {
					continue;
				}
				$l[ $k ][ $short ]['label']       = $bf[ $key ]['label'];
				$l[ $k ][ $short ]['placeholder'] = isset( $bf[ $key ]['placeholder'] ) ? $bf[ $key ]['placeholder'] : '';
				$l[ $k ][ $short ]['required']    = ! empty( $bf[ $key ]['required'] );
			}
		}
		$params['locale'] = wp_json_encode( $l );
		return $params;
	},
	99,
	2
);

/** Plain wording for an empty required field. */
add_filter(
	'woocommerce_checkout_required_field_notice',
	function ( $notice, $label = '', $key = '' ) {
		if ( 'bg' !== pfm_sf_ctx() ) {
			return $notice;
		}
		$t = array(
			'billing_first_name' => 'Please enter your name.',
			'billing_phone'      => 'Please enter your mobile number.',
			'billing_address_1'  => 'Please enter your full address.',
		);
		return isset( $t[ $key ] ) ? $t[ $key ] : $notice;
	},
	99,
	3
);

add_action(
	'woocommerce_before_checkout_form',
	function () {
		if ( 'checkout' !== pfm_sf_ctx() ) {
			return;
		}
		echo '<div class="pfm-co-top pfm-co-top2"><h1>Checkout</h1><span class="pfm-co-pill">' . pfm_sf_icon( 'cash' ) . 'Cash on delivery</span></div>'; // phpcs:ignore
	},
	1
);

add_action(
	'woocommerce_checkout_before_order_review_heading',
	function () {
		if ( 'checkout' === pfm_sf_ctx() ) {
			echo '<a class="pfm-co-more" href="' . esc_url( wc_get_page_permalink( 'shop' ) ) . '">Add more items</a>';
		}
	},
	1
);

/** 2.5.0: the total sits beside the confirm button, in the bar at the bottom of the screen. */
add_action(
	'woocommerce_review_order_before_submit',
	function () {
		if ( pfm_sf_in_review() && WC()->cart ) {
			echo '<div class="pfm-co-bt"><small>Total &middot; cash on delivery</small><b>' . esc_html( pfm_sf_money( WC()->cart->get_total( 'edit' ) ) ) . '</b></div>';
		}
	},
	1
);

add_action(
	'woocommerce_before_checkout_billing_form',
	function () {
		if ( 'checkout' === pfm_sf_ctx() ) {
			echo '<h3 class="pfm-co-hd">Delivery details</h3>';
		}
	},
	1
);

/** Order summary line: small photo and the English name. */
add_filter(
	'woocommerce_cart_item_name',
	function ( $name, $item = array(), $key = '' ) {
		$c = pfm_sf_ctx();
		if ( ! $c || empty( $item['product_id'] ) ) {
			return $name;
		}
		$cfg = pfm_sf_cfg();
		$pid = (int) $item['product_id'];
		$en  = ! empty( $cfg['names'][ $pid ] ) ? $cfg['names'][ $pid ] : '';
		if ( ! pfm_sf_in_review() ) {
			// mini-cart on storefront pages: keep its link, only show the English name
			return ( '' !== $en ) ? str_replace( wp_strip_all_tags( $name ), esc_html( $en ), $name ) : $name;
		}
		$img = ( isset( $item['data'] ) && is_object( $item['data'] ) ) ? $item['data']->get_image( 'thumbnail', array( 'class' => 'pfm-ci-img', 'loading' => 'lazy' ) ) : '';
		return '<span class="pfm-ci"><span class="pfm-ci-im">' . $img . '</span><span class="pfm-ci-n">' . esc_html( '' !== $en ? $en : wp_strip_all_tags( $name ) ) . '</span></span>';
	},
	99,
	3
);

/** Order summary line: quantity stepper instead of "x 1". */
add_filter(
	'woocommerce_checkout_cart_item_quantity',
	function ( $html, $item = array(), $key = '' ) {
		if ( ! pfm_sf_in_review() || '' === $key || empty( $item['quantity'] ) ) {
			return $html;
		}
		$q = (int) $item['quantity'];
		return '<span class="pfm-qw"><span class="pfm-q" data-k="' . esc_attr( $key ) . '" data-q="' . $q . '">'
			. '<button type="button" class="pfm-q-b pfm-q-m" aria-label="Decrease quantity">&minus;</button>'
			. '<b aria-live="polite">' . $q . '</b>'
			. '<button type="button" class="pfm-q-b pfm-q-p" aria-label="Increase quantity">+</button></span>'
			. '<button type="button" class="pfm-q-x">Remove</button></span>';
	},
	99,
	3
);

add_filter(
	'woocommerce_order_button_text',
	function ( $t ) {
		if ( ! pfm_sf_in_review() || ! WC()->cart ) {
			return $t;
		}
		return 'Confirm order';
	},
	99
);

add_filter(
	'woocommerce_shipping_package_name',
	function ( $n ) {
		return pfm_sf_in_review() ? 'Home delivery' : $n;
	},
	99
);

/** One delivery option only: show it in plain English. With several options the saved labels stay, so they can be told apart. */
add_filter(
	'woocommerce_cart_shipping_method_full_label',
	function ( $label, $method ) {
		if ( ! pfm_sf_in_review() || ! is_object( $method ) ) {
			return $label;
		}
		$packs = WC()->shipping() ? WC()->shipping()->get_packages() : array();
		if ( 1 !== count( $packs ) || empty( $packs[0]['rates'] ) || 1 !== count( $packs[0]['rates'] ) ) {
			return $label;
		}
		$cost = (float) $method->cost;
		return ( $cost > 0 ) ? wc_price( $cost ) : '<span class="pfm-free">Free</span>';
	},
	99,
	2
);

add_filter(
	'woocommerce_gateway_description',
	function ( $d, $id ) {
		return ( 'cod' === $id && pfm_sf_in_review() ) ? 'Open the parcel first. Pay only if you are happy.' : $d;
	},
	99,
	2
);

/** WhatsApp link that lists what is in the cart. */
function pfm_sf_wa_cart_url() {
	$cfg   = pfm_sf_cfg();
	$lines = array();
	if ( WC()->cart ) {
		foreach ( WC()->cart->get_cart() as $item ) {
			if ( isset( $item['data'] ) && is_object( $item['data'] ) ) {
				$lines[] = $item['data']->get_name() . ' x ' . (int) $item['quantity'];
			}
		}
		$lines[] = 'মোট: ' . pfm_sf_money( WC()->cart->get_total( 'edit' ) );
	}
	return pfm_sf_wa_url( $lines );
}

add_action(
	'woocommerce_after_checkout_form',
	function () {
		if ( 'checkout' !== pfm_sf_ctx() ) {
			return;
		}
		echo '<ul class="pfm-co-trust pfm-co-trust2">';
		echo '<li>' . pfm_sf_icon( 'box' ) . '<span>Check first,<br>then pay</span></li>'; // phpcs:ignore
		echo '<li>' . pfm_sf_icon( 'swap' ) . '<span>Not happy?<br>Return it free</span></li>'; // phpcs:ignore
		echo '<li>' . pfm_sf_icon( 'truck' ) . '<span>Dhaka 2&ndash;3 days,<br>others 3&ndash;4</span></li>'; // phpcs:ignore
		echo '</ul>';
	},
	20
);

/** Thank you page of a store order: our own layout. The usual WooCommerce actions still run inside it, so tracking keeps working. */
add_filter(
	'wc_get_template',
	function ( $template, $name = '' ) {
		return ( 'checkout/thankyou.php' === $name && 'checkout' === pfm_sf_ctx() ) ? PFM_SF_DIR . 'thankyou.php' : $template;
	},
	99,
	2
);

/** Quantity change from the store checkout page. Works on the visitor's own cart only. */
add_action(
	'wc_ajax_pfm_sf_qty',
	function () {
		if ( 'bg' !== pfm_sf_ctx() ) {
			wp_send_json_error( array( 'm' => 'not allowed here' ), 403 );
		}
		check_ajax_referer( 'pfm_sf_qty', 'n' );
		$key  = isset( $_POST['k'] ) ? sanitize_text_field( wp_unslash( $_POST['k'] ) ) : '';
		$qty  = isset( $_POST['q'] ) ? min( 50, absint( $_POST['q'] ) ) : 1;
		$cart = WC()->cart;
		$item = $cart ? $cart->get_cart_item( $key ) : array();
		if ( empty( $item ) || ! isset( $item['data'] ) || ! is_object( $item['data'] ) ) {
			wp_send_json_error( array( 'm' => 'This item is no longer in your order.' ) );
		}
		if ( $qty > 1 && $item['data']->is_sold_individually() ) {
			wp_send_json_error( array( 'm' => 'Only one of this item can be ordered at a time.' ) );
		}
		if ( $qty > 0 && ! $item['data']->has_enough_stock( $qty ) ) {
			wp_send_json_error( array( 'm' => 'Sorry, we do not have that many in stock.' ) );
		}
		$cart->set_quantity( $key, $qty, true );
		wp_send_json_success(
			array(
				'empty' => $cart->is_empty(),
				'wa'    => pfm_sf_wa_cart_url(),
			)
		);
	}
);

/* ---------------------------------------------------------------------------
 * 5. Admin: install check, optional settings from the "PFM CONFIG" draft page, status line
 * ------------------------------------------------------------------------- */

add_action(
	'admin_init',
	function () {
		if ( ! pfm_sf_on() || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		if ( get_option( 'pfm_sf_ver' ) !== PFM_SF_VER ) {
			pfm_sf_install();
		}
		$q = get_posts(
			array(
				'post_type'   => 'page',
				'post_status' => 'draft',
				'title'       => 'PFM CONFIG',
				'numberposts' => 1,
			)
		);
		if ( empty( $q ) ) {
			return;
		}
		$v = $q[0]->post_modified_gmt;
		if ( get_option( 'pfm_sf_cfg_v' ) === $v ) {
			return;
		}
		update_option( 'pfm_sf_cfg_v', $v, false );
		$j = json_decode( $q[0]->post_content, true );
		if ( is_array( $j ) ) {
			update_option( 'pfm_sf_cfg', $j, false );
			update_option( 'pfm_sf_ver', '', false ); // run the photo check again on the next admin page
			do_action( 'litespeed_purge_all' );
		}
	}
);

/* ---------------------------------------------------------------------------
 * 6. Fixes from the launch review (2.0.3)
 * ------------------------------------------------------------------------- */

/** "Added to cart" note: the English store name instead of the saved Bangla title. */
add_filter(
	'wc_add_to_cart_message_html',
	function ( $msg, $products = array() ) {
		$ref = isset( $_SERVER['HTTP_REFERER'] ) ? (string) wp_unslash( $_SERVER['HTTP_REFERER'] ) : ''; // phpcs:ignore
		if ( ! pfm_sf_on() || pfm_sf_has_wcf() || false !== strpos( $ref, '/step/' ) || ! is_array( $products ) ) {
			return $msg;
		}
		$cfg = pfm_sf_cfg();
		foreach ( array_keys( $products ) as $id ) {
			if ( empty( $cfg['names'][ $id ] ) ) {
				continue;
			}
			$raw = (string) get_post_field( 'post_title', $id );
			foreach ( array_unique( array_filter( array( get_the_title( $id ), wptexturize( $raw ), esc_html( $raw ), $raw ) ) ) as $t ) {
				$msg = str_replace( $t, esc_html( $cfg['names'][ $id ] ), $msg );
			}
		}
		return $msg;
	},
	20,
	2
);

/** Quantity box: its hidden label for screen readers uses the English store name. */
add_filter(
	'woocommerce_quantity_input_args',
	function ( $args, $product = null ) {
		if ( 'store' !== pfm_sf_ctx() || ! is_object( $product ) ) {
			return $args;
		}
		$cfg = pfm_sf_cfg();
		if ( ! empty( $cfg['names'][ $product->get_id() ] ) ) {
			$args['product_name'] = $cfg['names'][ $product->get_id() ];
		}
		return $args;
	},
	20,
	2
);

/** "Track your parcel" page: when no tracking tool is active, show a useful block instead of raw code. */
function pfm_sf_track_block() {
	$cfg = pfm_sf_cfg();
	$wa  = 'https://wa.me/' . rawurlencode( preg_replace( '/\D/', '', (string) $cfg['wa'] ) ) . '?text=' . rawurlencode( 'আসসালামু আলাইকুম। আমার পার্সেল কোথায় আছে জানতে চাই। অর্ডার নম্বর / মোবাইল নম্বর: ' );
	$h   = '<div class="pfm-track"><h2>Where is my parcel?</h2><p>Send us your order number, or the mobile number you ordered with, and we will tell you where your parcel is. We answer every day, 9 am to 10 pm.</p>';
	$h  .= '<div class="pfm-qo-r"><a class="pfm-qo-b pfm-qo-wa" href="' . esc_url( $wa ) . '" target="_blank" rel="noopener">' . pfm_sf_icon( 'wa' ) . '<span>Ask on WhatsApp</span></a>';
	$h  .= '<a class="pfm-qo-b pfm-qo-ca" href="tel:' . esc_attr( $cfg['phone'] ) . '">' . pfm_sf_icon( 'call' ) . '<span>Call ' . esc_html( $cfg['phone_show'] ) . '</span></a></div>';
	$h  .= '<p class="pfm-track-s">Delivery usually takes 2 to 3 days in Dhaka and 3 to 4 days in other districts.</p></div>';
	return $h;
}
add_action(
	'init',
	function () {
		if ( pfm_sf_on() && ! shortcode_exists( 'nishchit_tracking' ) ) {
			add_shortcode( 'nishchit_tracking', 'pfm_sf_track_block' );
		}
	},
	99
);

/** Search engines and link previews: description, share picture and a site icon on storefront pages. */
add_action(
	'wp_head',
	function () {
		if ( 'store' !== pfm_sf_ctx() ) {
			return;
		}
		$cfg   = pfm_sf_cfg();
		$title = wp_get_document_title();
		$url   = '';
		$img   = PFM_SF_URL . 'img/og-home.jpg';
		$type  = 'website';
		$desc  = 'Pure Food Mart: gur, ghee and seasonal raw mango made under our own care in Chapainawabganj, Bangladesh. Cash on delivery all over Bangladesh.';
		if ( is_front_page() ) {
			$url = home_url( '/' );
		} elseif ( is_product() ) {
			$id   = get_queried_object_id();
			$p    = wc_get_product( $id );
			$url  = get_permalink( $id );
			$type = 'product';
			if ( $p ) {
				$name = ! empty( $cfg['names'][ $id ] ) ? $cfg['names'][ $id ] : $p->get_name();
				$fact = '';
				foreach ( (array) $cfg['facts'] as $f ) {
					if ( in_array( $id, (array) $f['ids'], true ) && ! empty( $f['lines'][0] ) ) {
						$fact = ' ' . $f['lines'][0];
						break;
					}
				}
				$desc = $name . ', ' . pfm_sf_money( $p->get_price() ) . '.' . $fact . ' Cash on delivery all over Bangladesh, check before you pay.';
				if ( ! empty( $cfg['img'][ $id ] ) && file_exists( PFM_SF_DIR . 'img/' . sanitize_key( $cfg['img'][ $id ] ) . '-og.jpg' ) ) {
					$img = PFM_SF_URL . 'img/' . sanitize_key( $cfg['img'][ $id ] ) . '-og.jpg';
				}
			}
		} elseif ( is_product_taxonomy() ) {
			$t = get_queried_object();
			if ( $t && ! empty( $t->name ) ) {
				$u    = get_term_link( $t );
				$url  = is_wp_error( $u ) ? '' : $u;
				$desc = $t->name . ' from Pure Food Mart, made under our own care. Cash on delivery all over Bangladesh, check before you pay.';
			}
		} elseif ( is_shop() ) {
			$url  = wc_get_page_permalink( 'shop' );
			$desc = 'Shop khejur gur, akher gur, gawa ghee, til khaja and Katimon raw mango from Pure Food Mart. Cash on delivery, check before you pay.';
		} else {
			return; // search results and the like: nothing to add
		}
		echo "\n" . '<meta name="description" content="' . esc_attr( $desc ) . '">' . "\n";
		echo '<meta property="og:site_name" content="Pure Food Mart">' . "\n";
		echo '<meta property="og:type" content="' . esc_attr( $type ) . '">' . "\n";
		echo '<meta property="og:title" content="' . esc_attr( $title ) . '">' . "\n";
		echo '<meta property="og:description" content="' . esc_attr( $desc ) . '">' . "\n";
		if ( '' !== $url ) {
			echo '<meta property="og:url" content="' . esc_url( $url ) . '">' . "\n";
		}
		echo '<meta property="og:image" content="' . esc_url( $img ) . '">' . "\n";
		echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
		if ( ! has_site_icon() ) {
			echo '<link rel="icon" type="image/png" sizes="32x32" href="' . esc_url( PFM_SF_URL . 'img/icon-32.png' ) . '">' . "\n";
			echo '<link rel="icon" type="image/png" sizes="192x192" href="' . esc_url( PFM_SF_URL . 'img/icon-192.png' ) . '">' . "\n";
			echo '<link rel="apple-touch-icon" href="' . esc_url( PFM_SF_URL . 'img/icon-192.png' ) . '">' . "\n";
		}
	},
	5
);

/** Home page: one main heading for search engines and screen readers (not shown on screen). */
add_filter(
	'elementor/frontend/the_content',
	function ( $html ) {
		static $done = false;
		if ( $done || 'store' !== pfm_sf_ctx() || ! is_front_page() || ! is_string( $html ) || false === strpos( $html, 'pfm-hero' ) ) {
			return $html;
		}
		$done = true;
		return '<h1 class="pfm-vh">Pure Food Mart: pure gur, ghee and raw mango from Chapainawabganj</h1>' . $html;
	},
	25
);

/** After "Add to cart" on a product page, open the cart panel so the next step is in front of the buyer. */
add_action(
	'wp_footer',
	function () {
		if ( 'store' !== pfm_sf_ctx() || ! is_product() ) {
			return;
		}
		echo "<script>(function(){if(!document.querySelector('.woocommerce-message'))return;var t=document.querySelector('#elementor-menu-cart__toggle_button,.elementor-menu-cart__toggle_button');if(t){setTimeout(function(){t.click()},500)}})();</script>";
	},
	50
);

/** Two style files the storefront does not use: take them out just before the page is printed. */
function pfm_sf_lean() {
	$cfg = pfm_sf_cfg();
	if ( 'store' !== pfm_sf_ctx() || empty( $cfg['lean'] ) || is_user_logged_in() ) {
		return;
	}
	wp_dequeue_style( 'thickbox' );
	wp_dequeue_style( 'dashicons' );
	wp_dequeue_script( 'thickbox' );
}
add_action( 'wp_print_styles', 'pfm_sf_lean', 100 );
add_action( 'wp_print_scripts', 'pfm_sf_lean', 100 );
add_action( 'wp_print_footer_scripts', 'pfm_sf_lean', 1 );

