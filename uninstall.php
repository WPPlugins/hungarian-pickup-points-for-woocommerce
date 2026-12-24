<?php

// If uninstall not called from WordPress exit
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

//Check if we need to delete anything
$vp_woo_pont_settings = get_option( 'woocommerce_vp_pont_settings', null );
$vp_woo_pont_uninstall = get_option( 'vp_woo_pont_uninstall', '' );
if(is_array($vp_woo_pont_settings) && isset($vp_woo_pont_settings['uninstall']) && $vp_woo_pont_settings['uninstall'] == 'yes') {
	$vp_woo_pont_uninstall = 'yes';
}

if($vp_woo_pont_uninstall == 'yes') {

	// Delete admin notices
	delete_metadata( 'user', 0, 'vp_woo_pont_admin_notices', '', true );
	delete_option('vp_woo_pont_version_number');

	//Delete options
	$wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE 'vp\_woo\_pont\_%';");
	$wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE '\_vp\_woo\_pont\_%';");
	$wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE '\_vp\_woo\_pont\_pro\_%';");
	$wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE '\_transient\_vp\_woo\_pont\_%' OR option_name LIKE '\_transient\_timeout\_vp\_woo\_pont\_%';");
	delete_option('woocommerce_vp_pont_settings');

	//Delete scheduled actions
	if(function_exists('as_unschedule_all_actions')) {
		as_unschedule_all_actions('', array(), 'vp_woo_pont');
		as_unschedule_all_actions('', array(), 'vp-woo-pont');
	}

	//Delete the MPL shipments table
	$wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}vp_woo_pont_mpl_shipments");

	//Delete the downloaded pickup point lists and the generated labels
	$vp_woo_pont_upload_dir = wp_upload_dir( null, false );
	foreach (array('vp-woo-pont-db', 'vp-woo-pont-labels') as $vp_woo_pont_folder) {
		$vp_woo_pont_path = trailingslashit($vp_woo_pont_upload_dir['basedir']).$vp_woo_pont_folder;
		if(is_dir($vp_woo_pont_path)) {
			$vp_woo_pont_files = new RecursiveIteratorIterator(
				new RecursiveDirectoryIterator($vp_woo_pont_path, RecursiveDirectoryIterator::SKIP_DOTS),
				RecursiveIteratorIterator::CHILD_FIRST
			);
			foreach ($vp_woo_pont_files as $vp_woo_pont_file) {
				if($vp_woo_pont_file->isDir() && !$vp_woo_pont_file->isLink()) {
					@rmdir($vp_woo_pont_file->getPathname());
				} else {
					@unlink($vp_woo_pont_file->getPathname());
				}
			}
			@rmdir($vp_woo_pont_path);
		}
	}
}
