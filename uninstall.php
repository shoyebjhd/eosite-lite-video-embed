<?php
/**
 * Uninstall cleanup for EOSITE Video Facade – Fast Embeds & Video SEO.
 *
 * @package Eosite_Lve
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'eosite_lve_settings' );
delete_transient( 'eosite_lve_inventory_v1' );

$eosite_lve_meta_keys = array(
	'_eosite_lve_wide',
	'_eosite_lve_short',
	'_eosite_lve_chapters',
	'_eosite_lve_duration',
	'_eosite_lve_upload_date',
	'_eosite_lve_custom_poster',
	'_eosite_lve_plays',
	'_eosite_lve_chapter_jumps',
);

foreach ( $eosite_lve_meta_keys as $eosite_lve_key ) {
	delete_post_meta_by_key( $eosite_lve_key );
}

flush_rewrite_rules();
