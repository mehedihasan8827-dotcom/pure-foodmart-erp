<?php
/**
 * Page frame for the store checkout and its thank you page.
 * Loaded by pfm-storefront.php only for the store checkout page, never for a CartFlows landing page.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$pfm_shop = wc_get_page_permalink( 'shop' );
$pfm_cfg  = pfm_sf_cfg();
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class( 'pfm-co' ); ?>>
<?php wp_body_open(); ?>
<header class="pfm-co-h">
	<a class="pfm-co-back" href="<?php echo esc_url( $pfm_shop ); ?>" aria-label="Back to the shop"><?php echo pfm_sf_icon( 'back' ); // phpcs:ignore ?></a>
	<a class="pfm-co-logo" href="<?php echo esc_url( home_url( '/' ) ); ?>"><img src="<?php echo esc_url( PFM_SF_URL . 'img/logo-176.webp' ); ?>" width="128" height="44" alt="Pure Food Mart"></a>
	<span class="pfm-co-sec"><?php echo pfm_sf_icon( 'lock' ); // phpcs:ignore ?><span>Secure</span></span>
</header>
<main class="pfm-co-m">
<?php
while ( have_posts() ) {
	the_post();
	the_content();
}
?>
</main>
<footer class="pfm-co-f">
	<p>Need help? Call <a href="tel:<?php echo esc_attr( $pfm_cfg['phone'] ); ?>"><?php echo esc_html( $pfm_cfg['phone_show'] ); ?></a>, every day 9 am &ndash; 10 pm.</p>
	<p>&copy; <?php echo esc_html( gmdate( 'Y' ) ); ?> Pure Food Mart</p>
</footer>
<?php wp_footer(); ?>
</body>
</html>
