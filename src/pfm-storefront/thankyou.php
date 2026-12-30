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
?>
<div class="woocommerce-order pfm-ty pfm-ty2">
	<?php do_action( 'woocommerce_before_thankyou', $order->get_id() ); ?>

	<div class="pfm-ty-hero">
		<span class="pfm-ty-ic"><?php echo pfm_sf_icon( 'tick' ); // phpcs:ignore ?></span>
		<h1>Thank you<?php echo '' !== $pfm_name ? ', ' . esc_html( $pfm_name ) : ''; ?></h1>
		<p>Your order is placed. We have received it.</p>
		<div class="pfm-ty-ord">Order number <b>#<?php echo esc_html( $order->get_order_number() ); ?></b><button type="button" class="pfm-ty-cp" data-c="<?php echo esc_attr( $order->get_order_number() ); ?>"><?php echo pfm_sf_icon( 'copy' ); // phpcs:ignore ?><span>Copy</span></button></div>
	</div>

	<div class="pfm-ty-pay pfm-ty-pay2">
		<div><span>To pay on delivery</span><small>Open the parcel in front of the delivery man, then pay.</small></div>
		<strong><?php echo wp_kses_post( $order->get_formatted_order_total() ); ?></strong>
	</div>

	<h2 class="pfm-ty-hd">What happens next</h2>
	<div class="pfm-ty-card">
		<ol class="pfm-ty-steps2">
			<li class="on"><i><?php echo pfm_sf_icon( 'tick' ); // phpcs:ignore ?></i>Order<br>received</li>
			<li><i>2</i>Packed<br>and sent</li>
			<li><i>3</i>At your<br>door</li>
		</ol>
	</div>
	<div class="pfm-ty-card pfm-ty-info">
		<div><?php echo pfm_sf_icon( 'truck' ); // phpcs:ignore ?><span><b>Delivery time</b>Dhaka 2&ndash;3 days, other districts 3&ndash;4 days.</span></div>
		<?php if ( '' !== trim( (string) $order->get_billing_phone() ) ) : ?>
		<div><?php echo pfm_sf_icon( 'call' ); // phpcs:ignore ?><span><b>Keep your phone on</b>The delivery man will call <?php echo esc_html( $order->get_billing_phone() ); ?>.</span></div>
		<?php endif; ?>
		<div><?php echo pfm_sf_icon( 'pin' ); // phpcs:ignore ?><span><b>Delivery address</b><?php echo esc_html( trim( $pfm_name . ', ' . $order->get_billing_address_1(), ', ' ) ); ?></span></div>
	</div>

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
		<?php if ( count( $order->get_items() ) > 1 || $pfm_ship > 0 || (float) $order->get_total_discount() > 0 ) : ?>
		<div class="pfm-ty-row"><span>Subtotal</span><b><?php echo wp_kses_post( $order->get_subtotal_to_display() ); ?></b></div>
		<?php endif; ?>
		<?php if ( (float) $order->get_total_discount() > 0 ) : ?>
		<div class="pfm-ty-row"><span>Discount</span><b>&minus;<?php echo wp_kses_post( wc_price( $order->get_total_discount(), $pfm_cur ) ); ?></b></div>
		<?php endif; ?>
		<div class="pfm-ty-row"><span>Home delivery</span><b><?php echo $pfm_ship > 0 ? wp_kses_post( wc_price( $pfm_ship, $pfm_cur ) ) : '<span class="pfm-free">Free</span>'; ?></b></div>
		<div class="pfm-ty-row pfm-ty-tot"><span>Total</span><b><?php echo wp_kses_post( $order->get_formatted_order_total() ); ?></b></div>
	</div>

	<div class="pfm-ty-act pfm-ty-act2">
		<a class="pfm-co-btn pfm-co-solid" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>"><?php echo pfm_sf_icon( 'bag' ); // phpcs:ignore ?><span>Continue shopping</span></a>
		<a class="pfm-ty-wa" href="<?php echo esc_url( 'https://wa.me/' . rawurlencode( preg_replace( '/\D/', '', (string) $pfm_cfg['wa'] ) ) . '?text=' . rawurlencode( 'আসসালামু আলাইকুম। আমার অর্ডার #' . $order->get_order_number() . ' নিয়ে কথা বলতে চাই।' ) ); ?>" target="_blank" rel="noopener"><?php echo pfm_sf_icon( 'wa' ); // phpcs:ignore ?><span>Message us about this order on WhatsApp</span></a>
	</div>
	<p class="pfm-ty-help">Need to change something? Call <a href="tel:<?php echo esc_attr( $pfm_cfg['phone'] ); ?>"><?php echo esc_html( $pfm_cfg['phone_show'] ); ?></a>, every day 9 am &ndash; 10 pm.</p>

	<div class="pfm-ty-gw" hidden><?php do_action( 'woocommerce_thankyou_' . $order->get_payment_method(), $order->get_id() ); ?></div>
	<div class="pfm-ty-extra">
		<?php
		remove_action( 'woocommerce_thankyou', 'woocommerce_order_details_table', 10 ); // the order is already shown above
		do_action( 'woocommerce_thankyou', $order->get_id() );
		?>
	</div>
</div>
