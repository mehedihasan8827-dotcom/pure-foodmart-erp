<?php
/**
 * STAGING ONLY. Not part of any live build.
 * The staging copy was made on 21 December, when Katimon raw mango was out of stock and had older packs and prices.
 * This brings the three Katimon packs on the STAGING copy in line with the live site (name, price, stock),
 * read from the live site's public product list. It writes to the staging database only and never contacts the live admin.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'init',
	function () {
		if ( ! function_exists( 'pfm_sf_on' ) || ! pfm_sf_on() || '2' === get_option( 'pfm_sf_sync_v' ) || get_transient( 'pfm_sf_sync_wait' ) ) {
			return;
		}
		$home = untrailingslashit( home_url() );
		$live = preg_replace( '#/staging$#', '', $home );
		if ( $live === $home || false === strpos( $home, '/staging' ) ) {
			return; // not a staging address: do nothing
		}
		set_transient( 'pfm_sf_sync_wait', 1, 10 * MINUTE_IN_SECONDS ); // one try every ten minutes at most
		$ids = array( 5658, 5031, 5030 );
		$r   = wp_remote_get( $live . '/wp-json/wc/store/v1/products?include=' . implode( ',', $ids ) . '&_fields=id,name,prices,is_in_stock', array( 'timeout' => 20 ) );
		if ( is_wp_error( $r ) || 200 !== (int) wp_remote_retrieve_response_code( $r ) ) {
			update_option( 'pfm_sf_sync_log', 'could not read the live product list', false );
			return;
		}
		$rows = json_decode( wp_remote_retrieve_body( $r ), true );
		if ( ! is_array( $rows ) ) {
			return;
		}
		$log  = array();
		$base = wc_get_product( 5658 );
		foreach ( $rows as $d ) {
			$id = isset( $d['id'] ) ? (int) $d['id'] : 0;
			$p  = in_array( $id, $ids, true ) ? wc_get_product( $id ) : false;
			if ( ! $p || empty( $d['prices'] ) ) {
				continue;
			}
			$div  = pow( 10, isset( $d['prices']['currency_minor_unit'] ) ? (int) $d['prices']['currency_minor_unit'] : 0 );
			$reg  = (float) $d['prices']['regular_price'] / $div;
			$sale = (float) $d['prices']['sale_price'] / $div;
			$p->set_name( wp_strip_all_tags( html_entity_decode( (string) $d['name'], ENT_QUOTES, 'UTF-8' ) ) );
			$p->set_regular_price( (string) $reg );
			$p->set_sale_price( ( $sale > 0 && $sale < $reg ) ? (string) $sale : '' );
			$p->set_manage_stock( false );
			$p->set_stock_status( ! empty( $d['is_in_stock'] ) ? 'instock' : 'outofstock' );
			if ( $base && $base->get_image_id() && 5658 !== $id ) {
				$p->set_image_id( $base->get_image_id() );
			}
			$p->save();
			$log[] = $id . ' = ' . $reg . ( ! empty( $d['is_in_stock'] ) ? ' in stock' : ' out of stock' );
		}
		if ( count( $log ) === count( $ids ) ) {
			update_option( 'pfm_sf_sync_v', '2', true );
		}
		update_option( 'pfm_sf_sync_log', implode( ', ', $log ), false );
		delete_transient( 'pfm_sf_rh_' . md5( 'exclude-from-catalog' ) );
		delete_transient( 'pfm_sf_rh_' . md5( 'exclude-from-search' ) );
		do_action( 'litespeed_purge_all' );
	},
	40
);
