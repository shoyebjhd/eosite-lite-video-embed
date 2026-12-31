<?php
/**
 * Site Health test, Debug Info, WP-CLI commands, and WordPress 6.9+ Abilities API.
 *
 * @package Eosite_Lve
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Eosite_Lve_Health {

	/**
	 * Register hooks.
	 */
	public static function init() {
		add_filter( 'site_status_tests', array( __CLASS__, 'register_site_health_test' ) );
		add_filter( 'debug_information', array( __CLASS__, 'register_debug_info' ) );
		add_action( 'wp_abilities_api_categories_init', array( __CLASS__, 'register_ability_category' ) );
		add_action( 'wp_abilities_api_init', array( __CLASS__, 'register_abilities' ) );

		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			WP_CLI::add_command( 'eosite-lve', 'Eosite_Lve_CLI_Command' );
		}
	}

	/**
	 * Register Site Health direct test.
	 *
	 * @param array<string, array<string, mixed>> $tests Existing tests.
	 * @return array<string, array<string, mixed>>
	 */
	public static function register_site_health_test( array $tests ): array {
		$tests['direct']['eosite_lve_status'] = array(
			'label' => __( 'EOSITE Video Facade – Fast Embeds & Video SEO', 'eosite-video-facade' ),
			'test'  => array( __CLASS__, 'run_site_health_test' ),
		);
		return $tests;
	}

	/**
	 * Execute Site Health status check.
	 *
	 * @return array<string, mixed>
	 */
	public static function run_site_health_test(): array {
		$inventory   = Eosite_Lve_Inventory::collect_all( false );
		$sitemap_on  = (bool) Eosite_Lve_Settings::get( 'enable_sitemap', 1 );
		$schema_on   = (bool) Eosite_Lve_Settings::get( 'enable_schema', 1 );
		$pretty_url  = '' !== (string) get_option( 'permalink_structure', '' );

		$status      = ( $sitemap_on && ! $pretty_url ) ? 'recommended' : 'good';
		$thumb_stats = Eosite_Lve_Thumbs::get_stats();
		$description = sprintf(
			/* translators: 1: post count, 2: wide count, 3: short count, 4: chapter count */
			__( 'Indexed %1$d posts with video cards (%2$d Wide, %3$d Short, %4$d Key Moment chapters). Cached thumbnails: %5$d. Schema: %6$s. Sitemap: %7$s.', 'eosite-video-facade' ),
			(int) $inventory['total_posts'],
			(int) $inventory['total_wide'],
			(int) $inventory['total_short'],
			(int) $inventory['total_chapters'],
			(int) $thumb_stats['count'],
			$schema_on ? __( 'enabled', 'eosite-video-facade' ) : __( 'disabled', 'eosite-video-facade' ),
			$sitemap_on ? __( 'enabled', 'eosite-video-facade' ) : __( 'disabled', 'eosite-video-facade' )
		);

		return array(
			'label'       => 'good' === $status
				? __( 'EOSITE Video Facade is configured cleanly', 'eosite-video-facade' )
				: __( 'Video Sitemap requires pretty permalinks', 'eosite-video-facade' ),
			'status'      => $status,
			'badge'       => array(
				'label' => __( 'Performance', 'eosite-video-facade' ),
				'color' => 'good' === $status ? 'blue' : 'orange',
			),
			'description' => '<p>' . esc_html( $description ) . '</p>',
			'actions'     => sprintf(
				'<a href="%s">%s</a>',
				esc_url( admin_url( 'options-general.php?page=eosite-video-facade' ) ),
				esc_html__( 'Open Video Facade settings', 'eosite-video-facade' )
			),
			'test'        => 'eosite_lve_status',
		);
	}

	/**
	 * Add Site Health Debug Info panel.
	 *
	 * @param array<string, mixed> $info Existing debug info.
	 * @return array<string, mixed>
	 */
	public static function register_debug_info( array $info ): array {
		$settings  = Eosite_Lve_Settings::get_all();
		$inventory = Eosite_Lve_Inventory::collect_all( false );

		$info['eosite-video-facade'] = array(
			'label'  => __( 'EOSITE Video Facade – Fast Embeds & Video SEO', 'eosite-video-facade' ),
			'fields' => array(
				'version'     => array( 'label' => 'Version', 'value' => EOSITE_LVE_VERSION ),
				'placement'   => array( 'label' => 'Card Placement', 'value' => (string) $settings['placement'] ),
				'post_types'  => array( 'label' => 'Enabled Post Types', 'value' => implode( ', ', (array) $settings['post_types'] ) ),
				'thumb_cache' => array( 'label' => 'Local Thumbnail Cache', 'value' => ! empty( $settings['local_thumb_cache'] ) ? 'enabled' : 'disabled' ),
				'api_key'     => array( 'label' => 'YouTube API v3 Key', 'value' => Eosite_Lve_Settings::has_api_key() ? 'configured (masked)' : 'not set (oEmbed fallback)' ),
				'posts'       => array( 'label' => 'Posts With Videos', 'value' => (string) $inventory['total_posts'] ),
				'chapters'    => array( 'label' => 'Total Key Moments', 'value' => (string) $inventory['total_chapters'] ),
				'sitemap'     => array( 'label' => 'Video Sitemap URL', 'value' => home_url( '/video-sitemap.xml' ) ),
			),
		);

		return $info;
	}

	/**
	 * Register WordPress 6.9+ Abilities API category.
	 */
	public static function register_ability_category() {
		if ( ! function_exists( 'wp_register_ability_category' ) ) {
			return;
		}
		wp_register_ability_category(
			'eosite-video-seo',
			array(
				'label'       => __( 'EOSITE Video SEO', 'eosite-video-facade' ),
				'description' => __( 'Inspect video cards, Key Moments chapters, and video sitemap status.', 'eosite-video-facade' ),
			)
		);
	}

	/**
	 * Register 4 permission-checked WordPress 6.9+ Abilities.
	 */
	public static function register_abilities() {
		if ( ! function_exists( 'wp_register_ability' ) ) {
			return;
		}

		wp_register_ability(
			'eosite-lve/get-inventory',
			array(
				'label'               => __( 'Get Video Inventory', 'eosite-video-facade' ),
				'description'         => __( 'Returns summary counts and indexed posts with Wide/Short video cards and Key Moments chapters.', 'eosite-video-facade' ),
				'category'            => 'eosite-video-seo',
				'permission_callback' => function () {
					return current_user_can( 'edit_posts' );
				},
				'execute_callback'    => function () {
					return Eosite_Lve_Inventory::collect_all( false );
				},
			)
		);

		wp_register_ability(
			'eosite-lve/get-post-videos',
			array(
				'label'               => __( 'Get Post Video Metadata', 'eosite-video-facade' ),
				'description'         => __( 'Returns Wide/Short YouTube URLs, chapters, duration, and generated VideoObject JSON-LD for a post.', 'eosite-video-facade' ),
				'category'            => 'eosite-video-seo',
				'input_schema'        => array(
					'type'       => 'object',
					'properties' => array(
						'post_id' => array( 'type' => 'integer' ),
					),
					'required'   => array( 'post_id' ),
				),
				'permission_callback' => function () {
					return current_user_can( 'edit_posts' );
				},
				'execute_callback'    => function ( $input ) {
					$post_id = isset( $input['post_id'] ) ? absint( $input['post_id'] ) : 0;
					return array(
						'videos'  => Eosite_Lve_Inventory::get_post_videos( $post_id ),
						'schemas' => Eosite_Lve_Schema_Sitemap::get_schemas_for_post( $post_id ),
					);
				},
			)
		);

		wp_register_ability(
			'eosite-lve/flush-cache',
			array(
				'label'               => __( 'Flush Video Inventory Cache', 'eosite-video-facade' ),
				'description'         => __( 'Clears the cached video inventory transient so /video-sitemap.xml rebuilds cleanly.', 'eosite-video-facade' ),
				'category'            => 'eosite-video-seo',
				'permission_callback' => function () {
					return current_user_can( 'manage_options' );
				},
				'execute_callback'    => function () {
					Eosite_Lve_Inventory::flush_cache();
					return array( 'flushed' => true );
				},
			)
		);

		wp_register_ability(
			'eosite-lve/get-sitemap-url',
			array(
				'label'               => __( 'Get Video Sitemap URL', 'eosite-video-facade' ),
				'description'         => __( 'Returns the active /video-sitemap.xml URL and whether sitemap generation is enabled.', 'eosite-video-facade' ),
				'category'            => 'eosite-video-seo',
				'permission_callback' => function () {
					return current_user_can( 'read' );
				},
				'execute_callback'    => function () {
					return array(
						'enabled' => (bool) Eosite_Lve_Settings::get( 'enable_sitemap', 1 ),
						'url'     => home_url( '/video-sitemap.xml' ),
					);
				},
			)
		);
	}
}

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	/**
	 * WP-CLI commands for EOSITE Lite Video Embed & SEO.
	 */
	class Eosite_Lve_CLI_Command {

		/**
		 * Print video inventory summary.
		 */
		public function status() {
			$inv = Eosite_Lve_Inventory::collect_all( false );
			WP_CLI::line( 'Posts with videos: ' . $inv['total_posts'] );
			WP_CLI::line( 'Wide (16:9):       ' . $inv['total_wide'] );
			WP_CLI::line( 'Short (9:16):      ' . $inv['total_short'] );
			WP_CLI::line( 'Key Moments:       ' . $inv['total_chapters'] );
			WP_CLI::line( 'Plays / Jumps:     ' . $inv['total_plays'] . ' / ' . $inv['total_jumps'] );
			WP_CLI::line( 'Sitemap URL:       ' . home_url( '/video-sitemap.xml' ) );
		}

		/**
		 * Flush cached video inventory transient.
		 */
		public function flush() {
			Eosite_Lve_Inventory::flush_cache();
			WP_CLI::success( 'Video inventory cache flushed.' );
		}

		/**
		 * Force-rebuild the video inventory cache.
		 */
		public function scan() {
			$inv = Eosite_Lve_Inventory::collect_all( true );
			WP_CLI::success( sprintf( 'Scanned %d posts with video cards (%d chapters).', $inv['total_posts'], $inv['total_chapters'] ) );
		}

		/**
		 * Purge locally cached thumbnails from wp-content/uploads/eosite-video-facade/thumbs/.
		 */
		public function purge_thumbs() {
			$count = Eosite_Lve_Thumbs::purge_all();
			WP_CLI::success( sprintf( 'Purged %d cached thumbnails.', $count ) );
		}
	}
}
