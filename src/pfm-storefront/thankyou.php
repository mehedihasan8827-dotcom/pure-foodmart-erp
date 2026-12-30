<?php
/**
 * Thank you page for a store order (never used for a CartFlows landing page order).
 * Variables: $order (WC_Order or false), passed in by WooCommerce.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
if ( ! isset( $order ) || ! ( $order instanceof WC_Order ) || $order->has_status( 'failed' ) ) {
	include WC()->plugin_path() . '/templates/checkout/thankyou.php';
	return;
}
$pfm_cfg  = pfm_sf_cfg();
$pfm_name = trim( (string) $order->get_billing_first_name() );
$pfm_ship = (float) $order->get_shipping_total();
$pfm_cur  = array( 'currency' => $order->get_currency() );
$pfm_trk  = get_page_by_path( 'track' );
?>
<div class="woocommerce-order pfm-ty">
	<?php do_action( 'woocommerce_before_thankyou', $order->get_id() ); ?>

	<div class="pfm-ty-hero">
		<span class="pfm-ty-ic"><?php echo pfm_sf_icon( 'tick' ); // phpcs:ignore ?></span>
		<h1>Thank you<?php echo '' !== $pfm_name ? ', ' . esc_html( $pfm_name ) : ''; ?></h1>
		<p>We have received your order.</p>
		<p class="pfm-ty-no">Order <b>#<?php echo esc_html( $order->get_order_number() ); ?></b> &middot; <?php echo esc_html( wc_format_datetime( $order->get_date_created() ) ); ?></p>
	</div>

	<div class="pfm-ty-pay">
		<span>To pay on delivery</span>
		<strong><?php echo wp_kses_post( $order->get_formatted_order_total() ); ?></strong>
		<small>Cash on delivery. Open the parcel in front of the delivery man, then pay.</small>
	</div>

	<ol class="pfm-ty-steps">
		<li class="on"><i></i><span><b>Order received</b>We have your order.</span></li>
		<li><i></i><span><b>Packed and sent</b>We pack it and hand it to the courier.</span></li>
		<li><i></i><span><b>At your door</b>Dhaka 2&ndash;3 days, other districts 3&ndash;4 days. Please keep your phone on.</span></li>
	</ol>

	<h2 class="pfm-ty-hd">Your order</h2>
	<div class="pfm-ty-card">
		<?php
		foreach ( $order->get_items() as $pfm_item ) {
			$pfm_pid = (int) $pfm_item->get_product_id();
			$pfm_p   = $pfm_item->get_product();
			$pfm_en  = ! empty( $pfm_cfg['names'][ $pfm_pid ] ) ? $pfm_cfg['names'][ $pfm_pid ] : $pfm_item->get_name();
			echo '<div class="pfm-ty-it"><span class="pfm-ci-im">' . ( $pfm_p ? $pfm_p->get_image( 'thumbnail' ) : '' ) . '</span>'; // phpcs:ignore
			echo '<span class="pfm-ty-nm">' . esc_html( $pfm_en ) . '<small>Qty ' . (int) $pfm_item->get_quantity() . '</small></span>';
			echo '<span class="pfm-ty-pr">' . wp_kses_post( $order->get_formatted_line_subtotal( $pfm_item ) ) . '</span></div>';
		}
		?>
		<div class="pfm-ty-row"><span>Subtotal</span><b><?php echo wp_kses_post( $order->get_subtotal_to_display() ); ?></b></div>
		<?php if ( (float) $order->get_total_discount() > 0 ) : ?>
		<div class="pfm-ty-row"><span>Discount</span><b>&minus;<?php echo wp_kses_post( wc_price( $order->get_total_discount(), $pfm_cur ) ); ?></b></div>
		<?php endif; ?>
		<div class="pfm-ty-row"><span>Delivery</span><b><?php echo $pfm_ship > 0 ? wp_kses_post( wc_price( $pfm_ship, $pfm_cur ) ) : 'Free'; ?></b></div>
		<div class="pfm-ty-row pfm-ty-tot"><span>Total</span><b><?php echo wp_kses_post( $order->get_formatted_order_total() ); ?></b></div>
	</div>

	<h2 class="pfm-ty-hd">Delivery to</h2>
	<div class="pfm-ty-card pfm-ty-ad">
		<b><?php echo esc_html( $pfm_name ); ?></b>
		<span><?php echo esc_html( $order->get_billing_address_1() ); ?></span>
		<span><?php echo esc_html( $order->get_billing_phone() ); ?></span>
	</div>

	<div class="pfm-ty-act">
		<a class="pfm-co-btn pfm-co-solid" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>">Continue shopping</a>
		<?php if ( $pfm_trk ) : ?>
		<a class="pfm-co-btn" href="<?php echo esc_url( get_permalink( $pfm_trk ) ); ?>"><?php echo pfm_sf_icon( 'truck' ); // phpcs:ignore ?><span>Track your parcel</span></a>
		<?php endif; ?>
	</div>
	<p class="pfm-ty-help">Need to change something? Call <a href="tel:<?php echo esc_attr( $pfm_cfg['phone'] ); ?>"><?php echo esc_html( $pfm_cfg['phone_show'] ); ?></a> or message us on <a href="<?php echo esc_url( pfm_sf_wa_url( array( 'Order #' . $order->get_order_number() ) ) ); ?>" target="_blank" rel="noopener">WhatsApp</a>.</p>

	<div class="pfm-ty-gw" hidden><?php do_action( 'woocommerce_thankyou_' . $order->get_payment_method(), $order->get_id() ); ?></div>
	<div class="pfm-ty-extra">
		<?php
		remove_action( 'woocommerce_thankyou', 'woocommerce_order_details_table', 10 ); // the order is already shown above
		do_action( 'woocommerce_thankyou', $order->get_id() );
		?>
	</div>
</div>
