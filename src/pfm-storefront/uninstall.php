<?php
/** Removes what PFM Storefront added: its photo media items, its copied files and its own settings. Nothing else. */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}
$pfm_att = get_option( 'pfm_sf_att' );
if ( is_array( $pfm_att ) ) {
	foreach ( $pfm_att as $pfm_id ) {
		if ( 'attachment' === get_post_type( $pfm_id ) ) {
			wp_delete_attachment( (int) $pfm_id, true );
		}
	}
}
$pfm_up = wp_upload_dir();
if ( empty( $pfm_up['error'] ) ) {
	foreach ( (array) glob( trailingslashit( $pfm_up['basedir'] ) . 'pfm-sf/pfm-*.webp' ) as $pfm_f ) {
		if ( is_file( $pfm_f ) ) {
			@unlink( $pfm_f ); // phpcs:ignore
		}
	}
}
foreach ( array( 'pfm_sf_att', 'pfm_sf_ver', 'pfm_sf_cfg', 'pfm_sf_cfg_v', 'pfm_sf_state', 'pfm_sf_prev', 'pfm_sf_launch_log', 'pfm_sf_sync_v', 'pfm_sf_sync_log', 'pfm_sf_prev_ver' ) as $pfm_o ) {
	delete_option( $pfm_o );
}
