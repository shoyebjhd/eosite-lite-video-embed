<?php
/**
 * Local GDPR thumbnail cache with automatic YouTube resolution fallback & Vimeo oEmbed support.
 *
 * @package Eosite_Lve
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Eosite_Lve_Thumbs {

	/**
	 * Relative subdirectory inside wp-content/uploads/.
	 *
	 * @var string
	 */
	const SUBDIR = 'eosite-video-facade/thumbs';

	/**
	 * Minimum valid thumbnail byte size (guards against tiny 404/placeholder images).
	 *
	 * @var int
	 */
	const MIN_VALID_BYTES = 2048;

	/**
	 * Return local uploads base directory and URL for cached thumbnails.
	 *
	 * @return array{dir: string, url: string}|null
	 */
	public static function get_cache_paths() {
		if ( ! function_exists( 'wp_upload_dir' ) ) {
			return null;
		}
		$upload = wp_upload_dir();
		if ( ! empty( $upload['error'] ) || empty( $upload['basedir'] ) || empty( $upload['baseurl'] ) ) {
			return null;
		}
		return array(
			'dir' => trailingslashit( $upload['basedir'] ) . self::SUBDIR,
			'url' => trailingslashit( $upload['baseurl'] ) . self::SUBDIR,
		);
	}

	/**
	 * Initialize WP_Filesystem safely.
	 *
	 * @return WP_Filesystem_Base|null
	 */
	private static function get_filesystem() {
		if ( ! function_exists( 'WP_Filesystem' ) && defined( 'ABSPATH' ) ) {
			$file = ABSPATH . 'wp-admin/includes/file.php';
			if ( file_exists( $file ) ) {
				require_once $file;
			}
		}
		if ( function_exists( 'WP_Filesystem' ) ) {
			global $wp_filesystem;
			if ( ! $wp_filesystem ) {
				WP_Filesystem();
			}
			if ( $wp_filesystem ) {
				return $wp_filesystem;
			}
		}
		return null;
	}

	/**
	 * Ensure the thumbnail cache directory exists with an index.php guard.
	 *
	 * @param string $dir Absolute directory path.
	 * @return bool
	 */
	private static function ensure_dir( string $dir ): bool {
		if ( function_exists( 'wp_mkdir_p' ) && ! wp_mkdir_p( $dir ) ) {
			return false;
		}
		$index = trailingslashit( $dir ) . 'index.php';
		if ( ! file_exists( $index ) ) {
			$fs = self::get_filesystem();
			if ( $fs ) {
				$fs->put_contents( $index, "<?php\n// Silence is golden.\n", defined( 'FS_CHMOD_FILE' ) ? FS_CHMOD_FILE : 0644 );
			}
		}
		return is_dir( $dir );
	}

	/**
	 * Return candidate remote thumbnail URLs for a parsed video (highest quality first).
	 *
	 * @param array<string, string> $vid Parsed video data.
	 * @return array<int, string>
	 */
	public static function get_remote_candidates( array $vid ): array {
		$provider = (string) ( $vid['provider'] ?? 'youtube' );
		$id       = (string) ( $vid['id'] ?? '' );
		if ( '' === $id ) {
			return array();
		}

		if ( 'vimeo' === $provider ) {
			$urls = array();
			if ( ! empty( $vid['thumb_url'] ) ) {
				$urls[] = (string) $vid['thumb_url'];
			}
			return $urls;
		}

		$preferred = (string) Eosite_Lve_Settings::get( 'max_thumbnail_res', 'maxresdefault' );
		$order     = array( 'maxresdefault', 'sddefault', 'hqdefault' );
		if ( 'sddefault' === $preferred ) {
			$order = array( 'sddefault', 'hqdefault' );
		} elseif ( 'hqdefault' === $preferred ) {
			$order = array( 'hqdefault' );
		}

		$urls = array();
		foreach ( $order as $res ) {
			$urls[] = 'https://i.ytimg.com/vi/' . $id . '/' . $res . '.jpg';
		}
		return $urls;
	}

	/**
	 * Resolve the best thumbnail URL for a video (custom poster -> local cache -> remote fallback).
	 *
	 * @param array<string, string> $vid           Parsed video data.
	 * @param string                $custom_poster Optional custom poster URL override.
	 * @return string
	 */
	public static function resolve_thumb_url( array $vid, string $custom_poster = '' ): string {
		$custom_poster = trim( $custom_poster );
		if ( '' !== $custom_poster ) {
			return esc_url_raw( $custom_poster );
		}

		$provider = (string) ( $vid['provider'] ?? 'youtube' );
		$id       = sanitize_key( (string) ( $vid['id'] ?? '' ) );
		$fallback = (string) ( $vid['thumb_hq'] ?? ( $vid['thumb_url'] ?? '' ) );

		if ( '' === $id || ! Eosite_Lve_Settings::get( 'local_thumb_cache', 1 ) ) {
			return (string) ( $vid['thumb_url'] ?? $fallback );
		}

		$paths = self::get_cache_paths();
		if ( ! $paths ) {
			return (string) ( $vid['thumb_url'] ?? $fallback );
		}

		$filename  = $provider . '-' . $id . '.jpg';
		$local_abs = trailingslashit( $paths['dir'] ) . $filename;
		$local_url = trailingslashit( $paths['url'] ) . $filename;

		if ( file_exists( $local_abs ) && filesize( $local_abs ) >= self::MIN_VALID_BYTES ) {
			return $local_url;
		}

		// Rate-limit failed fetches for 6 hours to avoid blocking page loads on dead videos.
		$fail_key = 'eosite_lve_tf_' . md5( $provider . ':' . $id );
		if ( get_transient( $fail_key ) ) {
			return $fallback;
		}

		if ( ! function_exists( 'wp_safe_remote_get' ) || ! self::ensure_dir( $paths['dir'] ) ) {
			return (string) ( $vid['thumb_url'] ?? $fallback );
		}

		$candidates = self::get_remote_candidates( $vid );
		if ( 'vimeo' === $provider && empty( $candidates ) && ! empty( $vid['watch_url'] ) ) {
			$oembed = Eosite_Lve_Inventory::fetch_vimeo_oembed( (string) $vid['watch_url'] );
			if ( ! is_wp_error( $oembed ) && ! empty( $oembed['thumbnail_url'] ) ) {
				$candidates[] = (string) $oembed['thumbnail_url'];
			}
		}

		$fs = self::get_filesystem();
		if ( ! $fs ) {
			return (string) ( $vid['thumb_url'] ?? $fallback );
		}

		foreach ( $candidates as $remote_url ) {
			$res = wp_safe_remote_get(
				$remote_url,
				array(
					'timeout' => 6,
				)
			);
			if ( is_wp_error( $res ) ) {
				continue;
			}
			$code = (int) wp_remote_retrieve_response_code( $res );
			$body = (string) wp_remote_retrieve_body( $res );
			$ct   = strtolower( (string) wp_remote_retrieve_header( $res, 'content-type' ) );

			if ( 200 !== $code || strlen( $body ) < self::MIN_VALID_BYTES ) {
				continue;
			}
			if ( '' !== $ct && false === strpos( $ct, 'image/' ) ) {
				continue;
			}

			$chmod = defined( 'FS_CHMOD_FILE' ) ? FS_CHMOD_FILE : 0644;
			if ( $fs->put_contents( $local_abs, $body, $chmod ) ) {
				return $local_url;
			}
		}

		set_transient( $fail_key, 1, 6 * HOUR_IN_SECONDS );
		return $fallback;
	}

	/**
	 * Count cached thumbnail files and total byte size.
	 *
	 * @return array{count: int, bytes: int}
	 */
	public static function get_stats(): array {
		$paths = self::get_cache_paths();
		if ( ! $paths || ! is_dir( $paths['dir'] ) ) {
			return array(
				'count' => 0,
				'bytes' => 0,
			);
		}
		$files = glob( trailingslashit( $paths['dir'] ) . '*.jpg' );
		if ( ! is_array( $files ) ) {
			return array(
				'count' => 0,
				'bytes' => 0,
			);
		}
		$bytes = 0;
		foreach ( $files as $f ) {
			$sz = @filesize( $f );
			if ( false !== $sz ) {
				$bytes += (int) $sz;
			}
		}
		return array(
			'count' => count( $files ),
			'bytes' => $bytes,
		);
	}

	/**
	 * Delete all locally cached thumbnail files.
	 *
	 * @return int Number of deleted files.
	 */
	public static function purge_all(): int {
		$paths = self::get_cache_paths();
		if ( ! $paths || ! is_dir( $paths['dir'] ) ) {
			return 0;
		}
		$files = glob( trailingslashit( $paths['dir'] ) . '*.jpg' );
		if ( ! is_array( $files ) ) {
			return 0;
		}
		$deleted = 0;
		$fs      = self::get_filesystem();
		foreach ( $files as $f ) {
			if ( $fs ) {
				if ( $fs->delete( $f ) ) {
					$deleted++;
				}
			} elseif ( function_exists( 'wp_delete_file' ) ) {
				wp_delete_file( $f );
				$deleted++;
			}
		}
		return $deleted;
	}
}
