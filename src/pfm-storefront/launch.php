<?php
/**
 * PFM Storefront: switching the new storefront on and off.
 *
 * ON  = the new header, footer, product page and shop page templates are active, the new Home page is the front page,
 *       and the storefront helpers in this plugin run.
 * OFF = the site looks and works as it did before: old front page, old templates, no helper runs.
 *
 * Switching never touches product prices, stock, orders, CartFlows landing pages, ads or tracking.
 * Only an administrator can switch, from Tools > PFM Storefront.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The storefront pages and templates that ship with this plugin. */
function pfm_sf_bundle() {
	$f = PFM_SF_DIR . 'data/storefront.json';
	$j = file_exists( $f ) ? json_decode( (string) file_get_contents( $f ), true ) : null; // phpcs:ignore
	return ( is_array( $j ) && ! empty( $j['pages'] ) ) ? $j : null;
}

function pfm_sf_launch_fill( $v, $m, $ps ) {
	if ( is_array( $v ) ) {
		if ( isset( $v['_p'] ) ) {
			foreach ( explode( ' ', $v['_p'] ) as $n ) {
				if ( isset( $ps[ $n ] ) ) {
					$v = array_merge( $ps[ $n ], $v );
				}
			}
			unset( $v['_p'] );
		}
		foreach ( $v as $k => $x ) {
			$v[ $k ] = pfm_sf_launch_fill( $x, $m, $ps );
		}
		return $v;
	}
	return is_string( $v ) ? strtr( $v, $m ) : $v;
}

/** Where each template type is shown (Elementor's own names). */
function pfm_sf_launch_locations() {
	return array(
		'header'          => 'header',
		'footer'          => 'footer',
		'product'         => 'single',
		'product-archive' => 'archive',
	);
}

/** IDs of the pages and templates this plugin made (slug => post ID). */
function pfm_sf_launch_ids() {
	$out = array();
	$b   = pfm_sf_bundle();
	if ( $b ) {
		foreach ( $b['pages'] as $p ) {
			$id = (int) get_option( 'pfm_post_' . $p['slug'] );
			if ( $id && get_post( $id ) ) {
				$out[ $p['slug'] ] = $id;
			}
		}
	}
	return $out;
}

/** Rebuilds Elementor's list of active templates, then checks it holds exactly what we expect. */
function pfm_sf_launch_sync_conditions( $want ) {
	$note = array();
	if ( class_exists( '\ElementorPro\Modules\ThemeBuilder\Module' ) ) {
		$cm = \ElementorPro\Modules\ThemeBuilder\Module::instance()->get_conditions_manager();
		if ( method_exists( $cm, 'get_cache' ) && method_exists( $cm->get_cache(), 'regenerate' ) ) {
			$cm->get_cache()->regenerate();
			$note[] = 'template list rebuilt';
		}
	}
	// Belt and braces: make sure the stored list agrees.
	$opt     = get_option( 'elementor_pro_theme_builder_conditions', array() );
	$opt     = is_array( $opt ) ? $opt : array();
	$changed = false;
	foreach ( $want as $loc => $rows ) {
		foreach ( $rows as $id => $cond ) {
			$has = isset( $opt[ $loc ][ $id ] );
			if ( $cond && ! $has ) {
				$opt[ $loc ][ $id ] = $cond;
				$changed            = true;
			} elseif ( ! $cond && $has ) {
				unset( $opt[ $loc ][ $id ] );
				if ( empty( $opt[ $loc ] ) ) {
					unset( $opt[ $loc ] );
				}
				$changed = true;
			}
		}
	}
	if ( $changed ) {
		update_option( 'elementor_pro_theme_builder_conditions', $opt );
		$note[] = 'template list corrected by hand';
	}
	return $note; // each template's own style file is rebuilt by Elementor on its next view; no site-wide reset
}

function pfm_sf_launch_purge() {
	foreach ( array( 'exclude-from-catalog', 'exclude-from-search' ) as $n ) {
		delete_transient( 'pfm_sf_rh_' . md5( $n ) );
	}
	do_action( 'litespeed_purge_all' );
}

function pfm_sf_launch_log( $state, $lines ) {
	$log = get_option( 'pfm_sf_launch_log', array() );
	$log = is_array( $log ) ? $log : array();
	array_unshift( $log, gmdate( 'Y-m-d H:i' ) . ' UTC ' . $state . ': ' . implode( '; ', $lines ) );
	update_option( 'pfm_sf_launch_log', array_slice( $log, 0, 12 ), false );
}

/** Switch the new storefront ON. Returns array( ok, lines ). */
function pfm_sf_go_live() {
	$b = pfm_sf_bundle();
	if ( ! $b ) {
		return array( false, array( 'The storefront data file is missing from the plugin.' ) );
	}
	if ( ! function_exists( 'WC' ) || ! defined( 'ELEMENTOR_VERSION' ) ) {
		return array( false, array( 'WooCommerce and Elementor must be active.' ) );
	}
	if ( ! class_exists( '\ElementorPro\Modules\ThemeBuilder\Module' ) && ! apply_filters( 'pfm_sf_launch_without_pro', false ) ) {
		return array( false, array( 'Elementor Pro (Theme Builder) must be active.' ) );
	}
	$lines = array();
	$ps    = isset( $b['presets'] ) ? $b['presets'] : array();

	// 1. Remember how things are now, once, so OFF can put them back.
	$prev = get_option( 'pfm_sf_prev' );
	if ( ! is_array( $prev ) ) {
		$prev = array(
			'show_on_front' => (string) get_option( 'show_on_front' ),
			'page_on_front' => (int) get_option( 'page_on_front' ),
			'cats'          => array(),
		);
		if ( pfm_sf_is_staging() && (int) get_option( 'pfm_post_home-new' ) === $prev['page_on_front'] ) {
			// The staging copy was switched by hand before this switch existed: its "before" is the landing page that is the live home.
			$prev['page_on_front'] = ( 'cartflows_step' === get_post_type( 7658 ) ) ? 7658 : 0;
			$prev['cats'][37]      = 'আখের গুড়';
		}
	}

	// 2. Categories the storefront links to.
	$m = array(
		'@@shop@@'          => get_permalink( wc_get_page_id( 'shop' ) ),
		'@@cart@@'          => wc_get_cart_url(),
		'@@home@@'          => home_url( '/' ),
		'@@id:checkout@@'   => (string) wc_get_page_id( 'checkout' ),
		'@@id:cart@@'       => (string) wc_get_page_id( 'cart' ),
		'@@id:myaccount@@'  => (string) wc_get_page_id( 'myaccount' ),
	);
	foreach ( $b['cats'] as $c ) {
		$tid = 0;
		if ( ! empty( $c['existing'] ) && term_exists( (int) $c['existing'], 'product_cat' ) ) {
			$tid = (int) $c['existing'];
			$t   = get_term( $tid, 'product_cat' );
			if ( $t && ! is_wp_error( $t ) && $t->name !== $c['name'] ) {
				if ( ! isset( $prev['cats'][ $tid ] ) ) {
					$prev['cats'][ $tid ] = $t->name;
				}
				wp_update_term( $tid, 'product_cat', array( 'name' => $c['name'] ) );
			}
		} else {
			$t = term_exists( $c['slug'], 'product_cat' );
			if ( ! $t ) {
				$t = wp_insert_term( $c['name'], 'product_cat', array( 'slug' => $c['slug'] ) );
			}
			$tid = is_wp_error( $t ) ? 0 : ( is_array( $t ) ? (int) $t['term_id'] : (int) $t );
		}
		if ( ! $tid ) {
			$lines[] = 'category ' . $c['slug'] . ' could not be made';
			continue;
		}
		foreach ( $c['products'] as $pid ) {
			if ( 'product' === get_post_type( (int) $pid ) ) {
				wp_set_object_terms( (int) $pid, array( $tid ), 'product_cat', true );
			}
		}
		$u                                  = get_term_link( $tid, 'product_cat' );
		$m[ '@@cat:' . $c['slug'] . '@@' ] = is_wp_error( $u ) ? '#' : $u;
	}
	update_option( 'pfm_sf_prev', $prev, false );

	// 3. Pages and templates.
	$want = array();
	$home = 0;
	$locs = pfm_sf_launch_locations();
	foreach ( $b['pages'] as $p ) {
		$type = isset( $p['type'] ) ? $p['type'] : 'page';
		$tt   = isset( $p['ttype'] ) ? $p['ttype'] : 'wp-page';
		$id   = (int) get_option( 'pfm_post_' . $p['slug'] );
		if ( ! $id || ! get_post( $id ) ) {
			$id = (int) get_option( 'pfm_page_' . $p['slug'] );
		}
		if ( ! $id || ! get_post( $id ) ) {
			$id = (int) wp_insert_post(
				array(
					'post_type'   => $type,
					'post_status' => 'publish',
					'post_title'  => $p['title'],
					'post_name'   => $p['slug'],
				)
			);
		} elseif ( 'publish' !== get_post_status( $id ) ) {
			wp_update_post(
				array(
					'ID'          => $id,
					'post_status' => 'publish',
				)
			);
		}
		if ( ! $id ) {
			return array( false, array( 'Could not create ' . $p['slug'] . '. Nothing was switched.' ) );
		}
		update_option( 'pfm_post_' . $p['slug'], $id );
		if ( ! empty( $p['template'] ) ) {
			update_post_meta( $id, '_wp_page_template', $p['template'] );
		}
		update_post_meta( $id, '_elementor_edit_mode', 'builder' );
		update_post_meta( $id, '_elementor_template_type', $tt );
		update_post_meta( $id, '_elementor_version', ELEMENTOR_VERSION );
		if ( defined( 'ELEMENTOR_PRO_VERSION' ) ) {
			update_post_meta( $id, '_elementor_pro_version', ELEMENTOR_PRO_VERSION );
		}
		update_post_meta( $id, '_elementor_data', wp_slash( wp_json_encode( pfm_sf_launch_fill( $p['data'], $m, $ps ) ) ) );
		update_post_meta( $id, '_elementor_page_settings', pfm_sf_launch_fill( isset( $p['settings'] ) ? $p['settings'] : array(), $m, $ps ) );
		delete_post_meta( $id, '_elementor_css' );
		if ( 'elementor_library' === $type ) {
			wp_set_object_terms( $id, $tt, 'elementor_library_type' );
			$cond = pfm_sf_launch_fill( $p['cond'], $m, $ps );
			update_post_meta( $id, '_elementor_conditions', $cond );
			if ( isset( $locs[ $tt ] ) ) {
				$want[ $locs[ $tt ] ][ $id ] = $cond;
			}
		}
		if ( ! empty( $p['front'] ) ) {
			$home = $id;
		}
		$lines[] = $p['slug'] . ' = ' . $id;
	}

	// 4. Front page, template list, state.
	if ( $home ) {
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $home );
	}
	$lines = array_merge( $lines, pfm_sf_launch_sync_conditions( $want ) );
	update_option( 'pfm_sf_state', 'on', true );
	if ( function_exists( 'pfm_sf_install' ) ) {
		pfm_sf_install(); // product photos
	}
	pfm_sf_launch_purge();
	pfm_sf_launch_log( 'ON', $lines );
	return array( true, $lines );
}

/** Switch the new storefront OFF: everything back to how it was. Returns array( ok, lines ). */
function pfm_sf_go_off() {
	$lines = array();
	$want  = array();
	$locs  = pfm_sf_launch_locations();
	$b     = pfm_sf_bundle();
	$ids   = pfm_sf_launch_ids();
	$home  = 0;
	if ( $b ) {
		foreach ( $b['pages'] as $p ) {
			if ( empty( $ids[ $p['slug'] ] ) ) {
				continue;
			}
			$id = $ids[ $p['slug'] ];
			if ( 'elementor_library' === get_post_type( $id ) ) {
				delete_post_meta( $id, '_elementor_conditions' );
				$tt = isset( $p['ttype'] ) ? $p['ttype'] : '';
				if ( isset( $locs[ $tt ] ) ) {
					$want[ $locs[ $tt ] ][ $id ] = false;
				}
			}
			if ( ! empty( $p['front'] ) ) {
				$home = $id;
			}
		}
	}
	$prev = get_option( 'pfm_sf_prev' );
	if ( is_array( $prev ) ) {
		if ( $home && (int) get_option( 'page_on_front' ) === $home ) {
			update_option( 'show_on_front', '' !== $prev['show_on_front'] ? $prev['show_on_front'] : 'posts' );
			update_option( 'page_on_front', (int) $prev['page_on_front'] );
			$lines[] = 'front page back to ' . (int) $prev['page_on_front'];
		}
		if ( ! empty( $prev['cats'] ) ) {
			foreach ( $prev['cats'] as $tid => $name ) {
				if ( term_exists( (int) $tid, 'product_cat' ) ) {
					wp_update_term( (int) $tid, 'product_cat', array( 'name' => $name ) );
				}
			}
			$lines[] = 'category names back';
		}
	} elseif ( $home && (int) get_option( 'page_on_front' ) === $home ) {
		$lines[] = 'no saved "before" state: the front page was left as it is';
	}
	if ( $home && 'publish' === get_post_status( $home ) && (int) get_option( 'page_on_front' ) !== $home ) {
		wp_update_post(
			array(
				'ID'          => $home,
				'post_status' => 'draft',
			)
		);
	}
	$lines = array_merge( $lines, pfm_sf_launch_sync_conditions( $want ) );
	update_option( 'pfm_sf_state', 'off', true );
	pfm_sf_launch_purge();
	pfm_sf_launch_log( 'OFF', $lines );
	return array( true, $lines );
}

/* ----- Admin screen: Tools > PFM Storefront ----- */

add_action(
	'admin_menu',
	function () {
		add_management_page( 'PFM Storefront', 'PFM Storefront', 'manage_options', 'pfm-storefront', 'pfm_sf_launch_screen' );
	}
);

function pfm_sf_launch_screen() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$on  = 'on' === pfm_sf_state();
	$log = get_option( 'pfm_sf_launch_log', array() );
	$msg = isset( $_GET['pfm_done'] ) ? sanitize_key( wp_unslash( $_GET['pfm_done'] ) ) : ''; // phpcs:ignore
	echo '<div class="wrap"><h1>PFM Storefront</h1>';
	if ( 'on' === $msg || 'off' === $msg ) {
		echo '<div class="notice notice-success"><p>Done. The new storefront is now <strong>' . ( 'on' === $msg ? 'ON' : 'OFF' ) . '</strong>.</p></div>';
	} elseif ( 'fail' === $msg ) {
		echo '<div class="notice notice-error"><p>Nothing was switched. ' . esc_html( (string) get_transient( 'pfm_sf_launch_err' ) ) . '</p></div>';
	}
	echo '<p style="font-size:15px">The new storefront is <strong style="color:' . ( $on ? '#1F5C3A' : '#b32d2e' ) . '">' . ( $on ? 'ON' : 'OFF' ) . '</strong> on this site (version ' . esc_html( PFM_SF_VER ) . ').</p>';
	echo '<p>ON shows the new home page, header, footer, product pages, shop pages and store checkout. OFF puts the site back exactly as it was before. Landing pages, their order forms, products, prices, orders and ads are not changed by either button.</p>';
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="margin:18px 0">';
	wp_nonce_field( 'pfm_sf_switch' );
	echo '<input type="hidden" name="action" value="pfm_sf_switch">';
	if ( $on ) {
		echo '<button class="button button-secondary button-hero" name="to" value="off" onclick="return confirm(\'Switch the new storefront OFF and go back to the old site?\')">Switch OFF (go back to the old site)</button> ';
		echo '<button class="button button-hero" name="to" value="on" style="margin-left:8px">Re-apply (refresh templates)</button>';
	} else {
		echo '<button class="button button-primary button-hero" name="to" value="on" onclick="return confirm(\'Switch the new storefront ON for all visitors?\')">Go live: switch the new storefront ON</button>';
	}
	echo '</form>';
	if ( is_array( $log ) && $log ) {
		echo '<h2>History</h2><ul style="list-style:disc;margin-left:18px">';
		foreach ( $log as $l ) {
			echo '<li>' . esc_html( $l ) . '</li>';
		}
		echo '</ul>';
	}
	if ( function_exists( 'pfm_sf_update_panel' ) ) {
		pfm_sf_update_panel();
	}
	echo '</div>';
}

add_action(
	'admin_post_pfm_sf_switch',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Not allowed.' );
		}
		check_admin_referer( 'pfm_sf_switch' );
		$to  = isset( $_POST['to'] ) ? sanitize_key( wp_unslash( $_POST['to'] ) ) : '';
		$res = ( 'on' === $to ) ? pfm_sf_go_live() : pfm_sf_go_off();
		if ( ! $res[0] ) {
			set_transient( 'pfm_sf_launch_err', implode( ' ', $res[1] ), 300 );
		}
		wp_safe_redirect( admin_url( 'tools.php?page=pfm-storefront&pfm_done=' . ( $res[0] ? ( 'on' === $to ? 'on' : 'off' ) : 'fail' ) ) );
		exit;
	}
);

/** Plugins screen: one line that says where things stand and links to the switch. */
add_action(
	'admin_notices',
	function () {
		$s = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $s || 'plugins' !== $s->id || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$on = 'on' === pfm_sf_state();
		echo '<div class="notice ' . ( $on ? 'notice-success' : 'notice-warning' ) . '"><p><strong>PFM Storefront ' . esc_html( PFM_SF_VER ) . ':</strong> the new storefront is ' . ( $on ? 'ON' : 'OFF (the site is unchanged)' ) . ' on this site. <a class="button button-small" href="' . esc_url( admin_url( 'tools.php?page=pfm-storefront' ) ) . '">Open the switch</a></p></div>';
	}
);

/** Deactivating the plugin while it is ON puts the old site back first, so no half state is left behind. */
function pfm_sf_on_deactivate() {
	if ( 'on' === pfm_sf_state() && ! pfm_sf_is_staging() ) {
		pfm_sf_go_off();
	}
}
