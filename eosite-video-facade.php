<?php
/**
 * Plugin Name:       EOSITE Video Facade – Fast Embeds & Video SEO
 * Plugin URI:        https://eosite.com/open-source/
 * Description:       Zero-bloat YouTube & Vimeo click-to-load facades, GDPR local thumbnail cache, custom poster overrides, hover preconnect, dual 16:9 & 9:16 cards, Key Moments Clip & SeekToAction JSON-LD, XML video sitemap, and Gutenberg Video Card block.
 * Version:           1.1.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            EOSITE (Abdullah Al Shoyeb)
 * Author URI:        https://eosite.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       eosite-video-facade
 * Domain Path:       /languages
 *
 * @package Eosite_Lve
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'EOSITE_LVE_VERSION', '1.1.0' );
define( 'EOSITE_LVE_FILE', __FILE__ );
define( 'EOSITE_LVE_DIR', plugin_dir_path( __FILE__ ) );
define( 'EOSITE_LVE_URL', plugin_dir_url( __FILE__ ) );
define( 'EOSITE_LVE_OPTION', 'eosite_lve_settings' );
define( 'EOSITE_LVE_META_WIDE', '_eosite_lve_wide' );
define( 'EOSITE_LVE_META_SHORT', '_eosite_lve_short' );
define( 'EOSITE_LVE_META_CHAPTERS', '_eosite_lve_chapters' );
define( 'EOSITE_LVE_META_DURATION', '_eosite_lve_duration' );
define( 'EOSITE_LVE_META_UPLOAD_DATE', '_eosite_lve_upload_date' );
define( 'EOSITE_LVE_META_POSTER', '_eosite_lve_custom_poster' );
define( 'EOSITE_LVE_META_PLAYS', '_eosite_lve_plays' );
define( 'EOSITE_LVE_META_CHAPTER_JUMPS', '_eosite_lve_chapter_jumps' );
define( 'EOSITE_LVE_CACHE_KEY', 'eosite_lve_inventory_v1' );
define( 'EOSITE_LVE_MASK', '***MASKED***' );

require_once EOSITE_LVE_DIR . 'includes/class-eosite-lve-settings.php';
require_once EOSITE_LVE_DIR . 'includes/class-eosite-lve-thumbs.php';
require_once EOSITE_LVE_DIR . 'includes/class-eosite-lve-inventory.php';
require_once EOSITE_LVE_DIR . 'includes/class-eosite-lve-tracker.php';
require_once EOSITE_LVE_DIR . 'includes/class-eosite-lve-schema-sitemap.php';
require_once EOSITE_LVE_DIR . 'includes/class-eosite-lve-frontend.php';
require_once EOSITE_LVE_DIR . 'includes/class-eosite-lve-health.php';
if ( is_admin() ) {
	require_once EOSITE_LVE_DIR . 'includes/class-eosite-lve-admin.php';
}

/**
 * Main plugin bootstrapper.
 */
function eosite_lve_boot() {
	Eosite_Lve_Settings::init();
	Eosite_Lve_Schema_Sitemap::init();
	Eosite_Lve_Tracker::init();
	Eosite_Lve_Frontend::init();
	Eosite_Lve_Health::init();

	if ( is_admin() ) {
		Eosite_Lve_Admin::init();
	}

	add_action( 'init', 'eosite_lve_register_meta', 15 );
	add_action( 'init', 'eosite_lve_register_block', 20 );
	add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'eosite_lve_plugin_action_links' );
}
add_action( 'plugins_loaded', 'eosite_lve_boot' );

/**
 * Register post meta for supported post types.
 */
function eosite_lve_register_meta() {
	$post_types  = Eosite_Lve_Settings::get_post_types();
	$string_keys = array(
		EOSITE_LVE_META_WIDE,
		EOSITE_LVE_META_SHORT,
		EOSITE_LVE_META_CHAPTERS,
		EOSITE_LVE_META_DURATION,
		EOSITE_LVE_META_UPLOAD_DATE,
		EOSITE_LVE_META_POSTER,
	);

	foreach ( $post_types as $post_type ) {
		foreach ( $string_keys as $key ) {
			register_post_meta(
				$post_type,
				$key,
				array(
					'type'              => 'string',
					'single'            => true,
					'default'           => '',
					'show_in_rest'      => true,
					'sanitize_callback' => EOSITE_LVE_META_CHAPTERS === $key ? 'sanitize_textarea_field' : ( EOSITE_LVE_META_POSTER === $key ? 'esc_url_raw' : 'sanitize_text_field' ),
					'auth_callback'     => function ( $allowed, $meta_key, $post_id ) {
						return current_user_can( 'edit_post', $post_id );
					},
				)
			);
		}
	}
}

/**
 * Register native Gutenberg "EOSITE Video Card" block.
 */
function eosite_lve_register_block() {
	if ( ! function_exists( 'register_block_type' ) ) {
		return;
	}

	$block_dir = EOSITE_LVE_DIR . 'blocks/video-card';
	if ( file_exists( $block_dir . '/block.json' ) ) {
		register_block_type(
			$block_dir,
			array(
				'render_callback' => array( 'Eosite_Lve_Frontend', 'render_block_video_card' ),
			)
		);
	}
}

/**
 * Add Settings link on the Plugins list screen.
 *
 * @param array<int, string> $links Existing action links.
 * @return array<int, string>
 */
function eosite_lve_plugin_action_links( array $links ): array {
	$url           = admin_url( 'options-general.php?page=eosite-video-facade' );
	$settings_link = '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'eosite-video-facade' ) . '</a>';
	array_unshift( $links, $settings_link );
	return $links;
}

/**
 * Activation callback: seed default options and flush rewrite rules for /video-sitemap.xml.
 */
function eosite_lve_activate() {
	if ( false === get_option( EOSITE_LVE_OPTION, false ) ) {
		add_option( EOSITE_LVE_OPTION, Eosite_Lve_Settings::defaults(), '', false );
	}
	Eosite_Lve_Schema_Sitemap::register_rewrite_rules();
	flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'eosite_lve_activate' );

/**
 * Deactivation callback: clear cached inventory and flush rewrite rules.
 */
function eosite_lve_deactivate() {
	delete_transient( EOSITE_LVE_CACHE_KEY );
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'eosite_lve_deactivate' );
