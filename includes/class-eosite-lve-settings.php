<?php
/**
 * Settings management, API key masking, thumbnail cache purge, and JSON export/import.
 *
 * @package Eosite_Lve
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Eosite_Lve_Settings {

	/**
	 * Option name.
	 *
	 * @var string
	 */
	const OPTION_KEY = EOSITE_LVE_OPTION;

	/**
	 * Cached settings per request.
	 *
	 * @var array<string, mixed>|null
	 */
	private static $cache = null;

	/**
	 * Register hooks.
	 */
	public static function init() {
		add_action( 'admin_init', array( __CLASS__, 'register_setting' ) );
		add_action( 'admin_post_eosite_lve_export_settings', array( __CLASS__, 'handle_export' ) );
		add_action( 'admin_post_eosite_lve_import_settings', array( __CLASS__, 'handle_import' ) );
		add_action( 'admin_post_eosite_lve_purge_thumbs', array( __CLASS__, 'handle_purge_thumbs' ) );
		add_action( 'update_option_' . self::OPTION_KEY, array( __CLASS__, 'on_option_updated' ), 10, 2 );
	}

	/**
	 * Default plugin settings.
	 *
	 * @return array<string, mixed>
	 */
	public static function defaults(): array {
		return array(
			'post_types'          => array( 'post', 'page' ),
			'placement'           => 'after_content',
			'auto_facade_blocks'  => 1,
			'auto_facade_vimeo'   => 1,
			'local_thumb_cache'   => 1,
			'enable_schema'       => 1,
			'seek_to_action'      => 1,
			'enable_sitemap'      => 1,
			'enable_tracking'     => 1,
			'privacy_enhanced'    => 1,
			'hero_lcp_priority'   => 0,
			'play_button_style'   => 'classic',
			'player_mute'         => 0,
			'player_loop'         => 0,
			'player_captions'     => 0,
			'player_rel'          => 1,
			'gdpr_notice_enabled' => 0,
			'gdpr_notice_text'    => 'Clicking play loads an external video player.',
			'youtube_api_key'     => '',
			'accent_color'        => '#2563eb',
			'wide_label'          => 'Full Video Guide',
			'short_label'         => 'Quick Short',
			'chapters_heading'    => 'Key Moments',
			'max_thumbnail_res'   => 'maxresdefault',
		);
	}

	/**
	 * Retrieve merged settings array.
	 *
	 * @param bool $force_refresh Ignore in-memory cache.
	 * @return array<string, mixed>
	 */
	public static function get_all( bool $force_refresh = false ): array {
		if ( null === self::$cache || $force_refresh ) {
			$stored = get_option( self::OPTION_KEY, array() );
			if ( ! is_array( $stored ) ) {
				$stored = array();
			}
			self::$cache = wp_parse_args( $stored, self::defaults() );
		}
		return self::$cache;
	}

	/**
	 * Retrieve a single setting value.
	 *
	 * @param string $key     Setting key.
	 * @param mixed  $default Fallback value.
	 * @return mixed
	 */
	public static function get( string $key, $default = null ) {
		$all = self::get_all();
		if ( array_key_exists( $key, $all ) ) {
			return $all[ $key ];
		}
		return $default;
	}

	/**
	 * Return enabled public post types.
	 *
	 * @return array<int, string>
	 */
	public static function get_post_types(): array {
		$raw = self::get( 'post_types', array( 'post', 'page' ) );
		if ( ! is_array( $raw ) ) {
			$raw = array( 'post', 'page' );
		}
		$clean = array_values( array_filter( array_map( 'sanitize_key', $raw ) ) );
		return ! empty( $clean ) ? $clean : array( 'post', 'page' );
	}

	/**
	 * Return available public post types for Settings UI.
	 *
	 * @return array<string, WP_Post_Type>
	 */
	public static function get_selectable_post_types(): array {
		$types = get_post_types( array( 'public' => true ), 'objects' );
		unset( $types['attachment'] );
		return is_array( $types ) ? $types : array();
	}

	/**
	 * Return masked API key value suitable for rendering inside a password input.
	 *
	 * @return string
	 */
	public static function get_masked_api_key(): string {
		$key = (string) self::get( 'youtube_api_key', '' );
		return '' !== $key ? EOSITE_LVE_MASK : '';
	}

	/**
	 * Determine whether a non-empty YouTube Data API v3 key is configured.
	 *
	 * @return bool
	 */
	public static function has_api_key(): bool {
		return '' !== trim( (string) self::get( 'youtube_api_key', '' ) );
	}

	/**
	 * Register option with WordPress Settings API.
	 */
	public static function register_setting() {
		register_setting(
			'eosite_lve_settings_group',
			self::OPTION_KEY,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'default'           => self::defaults(),
			)
		);
	}

	/**
	 * Sanitize incoming settings array while preserving masked secrets.
	 *
	 * @param mixed $input Raw option input.
	 * @return array<string, mixed>
	 */
	public static function sanitize( $input ): array {
		$defaults = self::defaults();
		$existing = self::get_all( true );
		$input    = is_array( $input ) ? $input : array();

		$post_types = array();
		if ( ! empty( $input['post_types'] ) && is_array( $input['post_types'] ) ) {
			$selectable = array_keys( self::get_selectable_post_types() );
			foreach ( $input['post_types'] as $pt ) {
				$pt = sanitize_key( (string) $pt );
				if ( '' !== $pt && ( empty( $selectable ) || in_array( $pt, $selectable, true ) ) ) {
					$post_types[] = $pt;
				}
			}
		}
		if ( empty( $post_types ) ) {
			$post_types = array( 'post', 'page' );
		}

		$placement = isset( $input['placement'] ) ? sanitize_key( (string) $input['placement'] ) : $defaults['placement'];
		if ( ! in_array( $placement, array( 'after_content', 'before_content', 'manual' ), true ) ) {
			$placement = 'after_content';
		}

		$res = isset( $input['max_thumbnail_res'] ) ? sanitize_key( (string) $input['max_thumbnail_res'] ) : $defaults['max_thumbnail_res'];
		if ( ! in_array( $res, array( 'hqdefault', 'sddefault', 'maxresdefault' ), true ) ) {
			$res = 'maxresdefault';
		}

		$play_style = isset( $input['play_button_style'] ) ? sanitize_key( (string) $input['play_button_style'] ) : $defaults['play_button_style'];
		if ( ! in_array( $play_style, array( 'classic', 'glass', 'pill', 'minimal' ), true ) ) {
			$play_style = 'classic';
		}

		$accent = isset( $input['accent_color'] ) ? sanitize_hex_color( (string) $input['accent_color'] ) : $defaults['accent_color'];
		if ( ! $accent ) {
			$accent = $defaults['accent_color'];
		}

		$submitted_key = isset( $input['youtube_api_key'] ) ? trim( (string) $input['youtube_api_key'] ) : '';
		if ( EOSITE_LVE_MASK === $submitted_key ) {
			$api_key = (string) ( $existing['youtube_api_key'] ?? '' );
		} elseif ( ! empty( $input['clear_youtube_api_key'] ) ) {
			$api_key = '';
		} else {
			$api_key = preg_replace( '/[^A-Za-z0-9_\-]/', '', $submitted_key );
			$api_key = is_string( $api_key ) ? $api_key : '';
		}

		$clean = array(
			'post_types'          => array_values( array_unique( $post_types ) ),
			'placement'           => $placement,
			'auto_facade_blocks'  => empty( $input['auto_facade_blocks'] ) ? 0 : 1,
			'auto_facade_vimeo'   => empty( $input['auto_facade_vimeo'] ) ? 0 : 1,
			'local_thumb_cache'   => empty( $input['local_thumb_cache'] ) ? 0 : 1,
			'enable_schema'       => empty( $input['enable_schema'] ) ? 0 : 1,
			'seek_to_action'      => empty( $input['seek_to_action'] ) ? 0 : 1,
			'enable_sitemap'      => empty( $input['enable_sitemap'] ) ? 0 : 1,
			'enable_tracking'     => empty( $input['enable_tracking'] ) ? 0 : 1,
			'privacy_enhanced'    => empty( $input['privacy_enhanced'] ) ? 0 : 1,
			'hero_lcp_priority'   => empty( $input['hero_lcp_priority'] ) ? 0 : 1,
			'play_button_style'   => $play_style,
			'player_mute'         => empty( $input['player_mute'] ) ? 0 : 1,
			'player_loop'         => empty( $input['player_loop'] ) ? 0 : 1,
			'player_captions'     => empty( $input['player_captions'] ) ? 0 : 1,
			'player_rel'          => empty( $input['player_rel'] ) ? 0 : 1,
			'gdpr_notice_enabled' => empty( $input['gdpr_notice_enabled'] ) ? 0 : 1,
			'gdpr_notice_text'    => isset( $input['gdpr_notice_text'] ) ? sanitize_text_field( (string) $input['gdpr_notice_text'] ) : $defaults['gdpr_notice_text'],
			'youtube_api_key'     => $api_key,
			'accent_color'        => $accent,
			'wide_label'          => isset( $input['wide_label'] ) ? sanitize_text_field( (string) $input['wide_label'] ) : $defaults['wide_label'],
			'short_label'         => isset( $input['short_label'] ) ? sanitize_text_field( (string) $input['short_label'] ) : $defaults['short_label'],
			'chapters_heading'    => isset( $input['chapters_heading'] ) ? sanitize_text_field( (string) $input['chapters_heading'] ) : $defaults['chapters_heading'],
			'max_thumbnail_res'   => $res,
		);

		self::$cache = $clean;
		return $clean;
	}

	/**
	 * Flush inventory cache and rewrite rules if sitemap flag changed.
	 *
	 * @param mixed $old_value Previous value.
	 * @param mixed $new_value Updated value.
	 */
	public static function on_option_updated( $old_value, $new_value ) {
		self::$cache = null;
		delete_transient( EOSITE_LVE_CACHE_KEY );

		$old_sitemap = is_array( $old_value ) && ! empty( $old_value['enable_sitemap'] );
		$new_sitemap = is_array( $new_value ) && ! empty( $new_value['enable_sitemap'] );
		if ( $old_sitemap !== $new_sitemap ) {
			flush_rewrite_rules();
		}
	}

	/**
	 * Purge locally cached thumbnails from Settings UI.
	 */
	public static function handle_purge_thumbs() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to purge cached thumbnails.', 'eosite-video-facade' ) );
		}
		check_admin_referer( 'eosite_lve_purge_thumbs' );
		Eosite_Lve_Thumbs::purge_all();
		wp_safe_redirect( admin_url( 'options-general.php?page=eosite-video-facade&tab=settings&eosite_lve_notice=thumbs_purged' ) );
		exit;
	}

	/**
	 * Export non-secret settings as JSON download.
	 */
	public static function handle_export() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to export settings.', 'eosite-video-facade' ) );
		}
		check_admin_referer( 'eosite_lve_export_settings' );

		$settings = self::get_all( true );
		unset( $settings['youtube_api_key'] );

		$payload = array(
			'plugin'      => 'eosite-video-facade',
			'version'     => EOSITE_LVE_VERSION,
			'exported_at' => gmdate( 'c' ),
			'settings'    => $settings,
		);

		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="eosite-video-facade-settings.json"' );
		echo wp_json_encode( $payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );
		exit;
	}

	/**
	 * Import settings from uploaded JSON file.
	 */
	public static function handle_import() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to import settings.', 'eosite-video-facade' ) );
		}
		check_admin_referer( 'eosite_lve_import_settings' );

		$redirect_base = admin_url( 'options-general.php?page=eosite-video-facade&tab=import-export' );

		if ( empty( $_FILES['eosite_lve_settings_file']['tmp_name'] ) || ! is_uploaded_file( $_FILES['eosite_lve_settings_file']['tmp_name'] ) ) {
			wp_safe_redirect( add_query_arg( 'eosite_lve_notice', 'import_missing', $redirect_base ) );
			exit;
		}

		$file_size = isset( $_FILES['eosite_lve_settings_file']['size'] ) ? (int) $_FILES['eosite_lve_settings_file']['size'] : 0;
		if ( $file_size <= 0 || $file_size > 262144 ) {
			wp_safe_redirect( add_query_arg( 'eosite_lve_notice', 'import_invalid', $redirect_base ) );
			exit;
		}

		$tmp_path = sanitize_text_field( (string) $_FILES['eosite_lve_settings_file']['tmp_name'] );
		$raw      = '';
		if ( class_exists( 'SplFileObject' ) ) {
			$file = new SplFileObject( $tmp_path, 'r' );
			while ( ! $file->eof() ) {
				$raw .= $file->fgets();
			}
		}

		$decoded = json_decode( $raw, true );
		if ( ! is_array( $decoded ) || ! isset( $decoded['settings'] ) || ! is_array( $decoded['settings'] ) ) {
			wp_safe_redirect( add_query_arg( 'eosite_lve_notice', 'import_invalid', $redirect_base ) );
			exit;
		}

		$incoming = $decoded['settings'];
		unset( $incoming['youtube_api_key'] );
		$incoming['youtube_api_key'] = EOSITE_LVE_MASK;

		update_option( self::OPTION_KEY, self::sanitize( $incoming ), false );

		wp_safe_redirect( add_query_arg( 'eosite_lve_notice', 'import_ok', $redirect_base ) );
		exit;
	}
}
