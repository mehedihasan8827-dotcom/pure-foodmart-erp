<?php
/**
 * PFM Storefront: getting a newer version of this plugin without uploading a file.
 * An administrator opens Tools > PFM Storefront and presses "Install update". Nothing installs by itself.
 * The staging copy and the live site read separate lists, so a version reaches live only after staging.
 * The old version is kept, so "Go back to the previous version" undoes an update.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function pfm_sf_update_base() {
	return trailingslashit( (string) apply_filters( 'pfm_sf_update_base', 'https://raw.githubusercontent.com/mehedihasan8827-dotcom/pure-foodmart-erp/pfm-storefront-updates/' ) );
}

function pfm_sf_update_dir() {
	return WP_CONTENT_DIR . '/pfm-sf-backup';
}

/** What the update list offers this site: array( version, zip, sha256, notes ) or null. */
function pfm_sf_update_info( $force = false ) {
	$i = $force ? false : get_transient( 'pfm_sf_upd' );
	if ( ! is_array( $i ) ) {
		$r = wp_remote_get( pfm_sf_update_base() . ( pfm_sf_is_staging() ? 'staging' : 'live' ) . '.json?t=' . time(), array( 'timeout' => 20 ) );
		$i = ( ! is_wp_error( $r ) && 200 === (int) wp_remote_retrieve_response_code( $r ) ) ? json_decode( wp_remote_retrieve_body( $r ), true ) : null;
		if ( ! is_array( $i ) || empty( $i['version'] ) || empty( $i['zip'] ) || empty( $i['sha256'] ) || ! preg_match( '/^[A-Za-z0-9._-]+\.zip$/', (string) $i['zip'] ) ) {
			return null;
		}
		set_transient( 'pfm_sf_upd', $i, 30 * MINUTE_IN_SECONDS );
	}
	return $i;
}

function pfm_sf_update_rmdir( $dir ) {
	global $wp_filesystem;
	if ( $wp_filesystem && 0 === strpos( $dir, pfm_sf_update_dir() . '/' ) && $wp_filesystem->exists( $dir ) ) {
		$wp_filesystem->delete( $dir, true );
	}
}

/** Downloads, checks and switches to the offered version. Returns array( ok, message ). */
function pfm_sf_update_install() {
	$i = pfm_sf_update_info( true );
	if ( ! $i ) {
		return array( false, 'Could not read the update list.' );
	}
	if ( ! version_compare( $i['version'], PFM_SF_VER, '>' ) ) {
		return array( false, 'This site already has the newest version (' . PFM_SF_VER . ').' );
	}
	require_once ABSPATH . 'wp-admin/includes/file.php';
	if ( ! WP_Filesystem() ) {
		return array( false, 'The server did not allow file changes.' );
	}
	$tmp = download_url( pfm_sf_update_base() . 'dist/' . $i['zip'], 180 );
	if ( is_wp_error( $tmp ) ) {
		return array( false, 'Download failed: ' . $tmp->get_error_message() );
	}
	if ( ! hash_equals( strtolower( (string) $i['sha256'] ), (string) hash_file( 'sha256', $tmp ) ) ) {
		@unlink( $tmp ); // phpcs:ignore
		return array( false, 'The downloaded file did not match its fingerprint. Nothing was changed.' );
	}
	$base = pfm_sf_update_dir();
	$work = $base . '/work-' . time();
	if ( ! wp_mkdir_p( $work ) ) {
		@unlink( $tmp ); // phpcs:ignore
		return array( false, 'Could not make a work folder.' );
	}
	if ( ! file_exists( $base . '/index.php' ) ) {
		@file_put_contents( $base . '/index.php', "<?php\n// Silence.\n" ); // phpcs:ignore
	}
	$u = unzip_file( $tmp, $work );
	@unlink( $tmp ); // phpcs:ignore
	$new = $work . '/pfm-storefront';
	$ok  = ! is_wp_error( $u ) && file_exists( $new . '/pfm-storefront.php' ) && file_exists( $new . '/launch.php' ) && file_exists( $new . '/update.php' ) && file_exists( $new . '/data/storefront.json' );
	if ( $ok ) {
		$d  = get_file_data( $new . '/pfm-storefront.php', array( 'v' => 'Version' ) );
		$ok = isset( $d['v'] ) && $d['v'] === (string) $i['version'];
	}
	if ( ! $ok ) {
		pfm_sf_update_rmdir( $work );
		return array( false, 'The package was not complete. Nothing was changed.' );
	}
	$cur = untrailingslashit( PFM_SF_DIR );
	$old = $base . '/previous';
	pfm_sf_update_rmdir( $old );
	if ( ! @rename( $cur, $old ) ) { // phpcs:ignore
		pfm_sf_update_rmdir( $work );
		return array( false, 'Could not set the current version aside. Nothing was changed.' );
	}
	if ( ! @rename( $new, $cur ) ) { // phpcs:ignore
		@rename( $old, $cur ); // phpcs:ignore
		pfm_sf_update_rmdir( $work );
		return array( false, 'Could not put the new version in place. The current version was kept.' );
	}
	pfm_sf_update_rmdir( $work );
	update_option( 'pfm_sf_prev_ver', PFM_SF_VER, false );
	delete_transient( 'pfm_sf_upd' );
	if ( function_exists( 'opcache_reset' ) ) {
		@opcache_reset(); // phpcs:ignore
	}
	wp_clean_plugins_cache( true );
	do_action( 'litespeed_purge_all' );
	pfm_sf_launch_log( 'UPDATE', array( PFM_SF_VER . ' -> ' . $i['version'] ) );
	return array( true, 'Updated from ' . PFM_SF_VER . ' to ' . $i['version'] . '.' );
}

/** Puts the kept previous version back. Returns array( ok, message ). */
function pfm_sf_update_rollback() {
	require_once ABSPATH . 'wp-admin/includes/file.php';
	$base = pfm_sf_update_dir();
	$old  = $base . '/previous';
	$cur  = untrailingslashit( PFM_SF_DIR );
	if ( ! WP_Filesystem() || ! file_exists( $old . '/pfm-storefront.php' ) ) {
		return array( false, 'There is no previous version to go back to.' );
	}
	$side = $base . '/swap-' . time();
	if ( ! @rename( $cur, $side ) ) { // phpcs:ignore
		return array( false, 'Could not set the current version aside. Nothing was changed.' );
	}
	if ( ! @rename( $old, $cur ) ) { // phpcs:ignore
		@rename( $side, $cur ); // phpcs:ignore
		return array( false, 'Could not put the previous version back. The current version was kept.' );
	}
	@rename( $side, $old ); // phpcs:ignore
	delete_transient( 'pfm_sf_upd' );
	if ( function_exists( 'opcache_reset' ) ) {
		@opcache_reset(); // phpcs:ignore
	}
	wp_clean_plugins_cache( true );
	do_action( 'litespeed_purge_all' );
	pfm_sf_launch_log( 'UPDATE', array( 'went back from ' . PFM_SF_VER . ' to the previous version' ) );
	return array( true, 'The previous version is back.' );
}

/** The "Updates" part of Tools > PFM Storefront. */
function pfm_sf_update_panel() {
	$i   = pfm_sf_update_info( isset( $_GET['pfm_check'] ) ); // phpcs:ignore
	$new = $i && version_compare( $i['version'], PFM_SF_VER, '>' );
	$msg = get_transient( 'pfm_sf_upd_msg' );
	echo '<hr style="margin:26px 0"><h2>Updates</h2>';
	if ( $msg ) {
		delete_transient( 'pfm_sf_upd_msg' );
		echo '<div class="notice ' . ( ! empty( $msg[0] ) ? 'notice-success' : 'notice-error' ) . ' inline"><p>' . esc_html( (string) $msg[1] ) . '</p></div>';
	}
	echo '<p>Installed version: <strong>' . esc_html( PFM_SF_VER ) . '</strong>. ';
	if ( $new ) {
		echo 'Version <strong>' . esc_html( $i['version'] ) . '</strong> is ready' . ( ! empty( $i['notes'] ) ? ': ' . esc_html( (string) $i['notes'] ) : '.' );
	} else {
		echo $i ? 'This is the newest version for this site.' : 'The update list could not be read just now.';
	}
	echo '</p><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
	wp_nonce_field( 'pfm_sf_update' );
	echo '<input type="hidden" name="action" value="pfm_sf_update">';
	if ( $new ) {
		echo '<button class="button button-primary" name="do" value="install" onclick="return confirm(\'Install version ' . esc_js( $i['version'] ) . ' now?\')">Install update ' . esc_html( $i['version'] ) . '</button> ';
	}
	echo '<button class="button" name="do" value="check">Check for update</button> ';
	if ( file_exists( pfm_sf_update_dir() . '/previous/pfm-storefront.php' ) ) {
		echo '<button class="button" name="do" value="rollback" onclick="return confirm(\'Go back to the previous version of the plugin?\')">Go back to the previous version' . ( get_option( 'pfm_sf_prev_ver' ) ? ' (' . esc_html( (string) get_option( 'pfm_sf_prev_ver' ) ) . ')' : '' ) . '</button>';
	}
	echo '</form>';
}

add_action(
	'admin_post_pfm_sf_update',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Not allowed.' );
		}
		check_admin_referer( 'pfm_sf_update' );
		$do = isset( $_POST['do'] ) ? sanitize_key( wp_unslash( $_POST['do'] ) ) : '';
		if ( 'install' === $do ) {
			$res = pfm_sf_update_install();
		} elseif ( 'rollback' === $do ) {
			$res = pfm_sf_update_rollback();
		} else {
			$i   = pfm_sf_update_info( true );
			$res = array( (bool) $i, $i ? 'Checked. The list offers version ' . $i['version'] . '.' : 'Could not read the update list.' );
		}
		set_transient( 'pfm_sf_upd_msg', $res, 120 );
		wp_safe_redirect( admin_url( 'tools.php?page=pfm-storefront' ) );
		exit;
	}
);
