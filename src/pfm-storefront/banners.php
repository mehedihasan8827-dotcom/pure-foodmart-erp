<?php
/**
 * PFM Storefront: the three home banners (khejur gur, akher gur, raw mango).
 * No prices are shown on the banners (Mehedi's decision, 30 Dec 2026).
 * A banner whose product is not in stock is left out.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function pfm_sf_bn_num( $n ) {
	return strtr( number_format_i18n( (float) $n ), array( '0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯' ) );
}

/** Lowest price among the given products that are in stock, or 0. */
function pfm_sf_bn_price( $ids ) {
	$best = 0;
	foreach ( (array) $ids as $id ) {
		$p = wc_get_product( $id );
		if ( $p && $p->is_in_stock() && (float) $p->get_price() > 0 && ( 0 === $best || (float) $p->get_price() < $best ) ) {
			$best = (float) $p->get_price();
		}
	}
	return $best;
}

function pfm_sf_bn_term_url( $slug_or_id ) {
	$t = is_int( $slug_or_id ) ? get_term( $slug_or_id, 'product_cat' ) : get_term_by( 'slug', $slug_or_id, 'product_cat' );
	$u = ( $t && ! is_wp_error( $t ) ) ? get_term_link( $t ) : '';
	return ( $u && ! is_wp_error( $u ) ) ? $u : wc_get_page_permalink( 'shop' );
}

function pfm_sf_banners_html() {
	$u     = PFM_SF_URL . 'img/';
	$arrow = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>';
	$tick  = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12.5l4.500 4.500L19 7.500"/></svg>';
	$foot  = '<span class="pfm-bn-ft">' . $tick . 'ক্যাশ অন ডেলিভারি · আগে দেখুন, পরে টাকা দিন</span>';
	$out   = '';
	$first = true;
	$prod  = function ( $file, $w, $vars, $cls = '' ) use ( $u ) {
		return '<img class="pfm-bn-p ' . esc_attr( $cls ) . '" src="' . esc_url( $u . $file ) . '" alt="" width="' . (int) $w . '" height="600" loading="lazy" style="' . esc_attr( $vars ) . '">';
	};
	$bg    = function ( $file, $w, $h, $cls = '' ) use ( $u, &$first ) {
		$a     = $first ? 'fetchpriority="high"' : 'loading="lazy"';
		$first = false;
		return '<img class="pfm-bn-bg ' . esc_attr( $cls ) . '" src="' . esc_url( $u . $file ) . '" alt="" width="' . (int) $w . '" height="' . (int) $h . '" ' . $a . '>';
	};

	// 1. Khejur gur
	$k = pfm_sf_bn_price( array( 7964, 7965, 7966, 577, 443, 445 ) );
	if ( $k > 0 ) {
		$out .= '<a class="pfm-slide pfm-bn pfm-bn-sc pfm-bn-1" style="--ac:#8A3B12" href="' . esc_url( pfm_sf_bn_term_url( 'khejur-gur' ) ) . '">' . $bg( 'bn-bg-khejur.webp', 1280, 720 );
		$out .= '<span class="pfm-bn-t"><span class="pfm-bn-k">শীতের খেজুর গুড়</span><span class="pfm-bn-h">জিরান রসের<br><b>খাঁটি খেজুর গুড়</b></span><span class="pfm-bn-s">পাটালি, দানাদার ও নলেন</span><span class="pfm-bn-c">খেজুর গুড় দেখুন ' . $arrow . '</span></span>';
		$out .= $prod( 'bn-nolen.webp', 362, '--hm:0px;--rm:0px;--bm:0px;--hd:250px;--rd:400px;--bd:70px', 'pfm-bn-hm' ) . $prod( 'bn-danadar.webp', 353, '--hm:41%;--rm:27%;--bm:15%;--hd:250px;--rd:268px;--bd:78px' ) . $prod( 'bn-patali.webp', 520, '--hm:32%;--rm:3%;--bm:11%;--hd:190px;--rd:150px;--bd:44px' );
		$out .= $foot . '</a>';
	}

	// 2. Akher gur (4 kg pack: free delivery)
	$a = pfm_sf_bn_price( array( 92 ) );
	if ( $a > 0 ) {
		$out .= '<a class="pfm-slide pfm-bn pfm-bn-sc pfm-bn-2" style="--ac:#B4530B" href="' . esc_url( pfm_sf_bn_term_url( 37 ) ) . '">' . $bg( 'bn-bg-cane.webp', 1280, 720, 'pfm-bn-bg-r' );
		$out .= '<span class="pfm-bn-t"><span class="pfm-bn-k">নতুন মৌসুমের আখের গুড়</span><span class="pfm-bn-h">অমৃত আখের<br><b>দানাদার গুড়</b></span><span class="pfm-bn-s">হাইড্রোজ, রং ও চিনি ছাড়া</span><span class="pfm-bn-c">আখের গুড় দেখুন ' . $arrow . '</span></span>';
		$out .= $prod( 'bn-akher.webp', 360, '--hm:39%;--rm:25%;--bm:17%;--hd:250px;--rd:420px;--bd:78px' ) . $prod( 'bn-akher.webp', 360, '--hm:47%;--rm:4%;--bm:11%;--hd:296px;--rd:300px;--bd:44px' );
		$out .= $foot . '</a>';
	}

	// 3. Katimon raw mango
	$m = pfm_sf_bn_price( array( 5658 ) );
	if ( $m > 0 ) {
		$out .= '<a class="pfm-slide pfm-bn pfm-bn-3" style="--ac:#2F6B1E" href="' . esc_url( home_url( '/?s=mango&post_type=product' ) ) . '">' . $bg( 'mango-1200.webp', 1200, 1200, 'pfm-bn-bg-m' );
		$out .= '<span class="pfm-bn-card"><span class="pfm-bn-k">শীতের কাঁচা আম</span><span class="pfm-bn-h">কাঁচা কাটিমন,<br><b>গাছ থেকে সরাসরি</b></span><span class="pfm-bn-s">ফ্রি ডেলিভারি · সাথে ঝাল মসলা ফ্রি</span><span class="pfm-bn-c">আম অর্ডার করুন ' . $arrow . '</span></span>';
		$out .= $foot . '</a>';
	}
	return $out;
}

/** Home page: put the new banners in place of the old ones. If none can be built, the old ones stay. */
add_filter(
	'elementor/frontend/the_content',
	function ( $html ) {
		if ( 'store' !== pfm_sf_ctx() || ! is_front_page() || ! is_string( $html ) || false === strpos( $html, 'pfm-hero-t' ) ) {
			return $html;
		}
		$new = pfm_sf_banners_html();
		if ( '' === $new ) {
			return $html;
		}
		$res = preg_replace_callback(
			'#(<div class="pfm-hero-t">).*?(</div>\s*<div class="pfm-dots">)#s',
			function ( $m ) use ( $new ) {
				return $m[1] . $new . $m[2];
			},
			$html,
			1
		);
		return is_string( $res ) ? $res : $html;
	},
	15
);

add_action(
	'wp_enqueue_scripts',
	function () {
		if ( pfm_sf_on() && ! is_admin() && is_front_page() ) {
			wp_enqueue_style( 'pfm-sf-bn-fonts', 'https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@700;800&family=Hind+Siliguri:wght@600;700&display=swap', array(), null ); // phpcs:ignore
		}
	},
	98
);
