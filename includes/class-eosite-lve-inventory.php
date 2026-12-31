<?php
/**
 * Post-meta-only video inventory, URL/chapter parsing, oEmbed & optional YouTube API v3 metadata.
 *
 * @package Eosite_Lve
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Eosite_Lve_Inventory {

	/**
	 * Parse a YouTube URL/ID or Vimeo URL into normalized details.
	 *
	 * @param string $raw Raw URL or ID.
	 * @return array<string, string>|null
	 */
	public static function parse_video( string $raw ) {
		$raw = trim( $raw );
		if ( '' === $raw ) {
			return null;
		}

		// Vimeo support (vimeo.com/123456 or player.vimeo.com/video/123456).
		if ( preg_match( '#^https?://(?:www\.|player\.)?vimeo\.com/(?:video/|channels/[^/]+/|groups/[^/]+/videos/)?(\d{5,15})(?:[/?\#]|$)#i', $raw, $vm ) ) {
			$vid_id = $vm[1];
			$start  = 0;
			if ( preg_match( '/#t=([0-9hms]+)/i', $raw, $tm ) ) {
				$start = self::parse_start_seconds( $tm[1] );
			}
			return array(
				'provider'  => 'vimeo',
				'id'        => $vid_id,
				'watch_url' => 'https://vimeo.com/' . $vid_id,
				'embed_url' => 'https://player.vimeo.com/video/' . $vid_id . '?dnt=1',
				'thumb_url' => '',
				'thumb_hq'  => '',
				'start'     => (string) $start,
				'format'    => 'wide',
			);
		}

		$id    = '';
		$start = 0;

		if ( preg_match( '/^[A-Za-z0-9_-]{11}$/', $raw ) ) {
			$id = $raw;
		} else {
			$parts = wp_parse_url( $raw );
			if ( ! is_array( $parts ) ) {
				return null;
			}
			$host  = strtolower( (string) ( $parts['host'] ?? '' ) );
			$path  = trim( (string) ( $parts['path'] ?? '' ), '/' );
			$query = array();
			if ( ! empty( $parts['query'] ) ) {
				parse_str( (string) $parts['query'], $query );
			}

			if ( isset( $query['t'] ) ) {
				$start = self::parse_start_seconds( (string) $query['t'] );
			} elseif ( isset( $query['start'] ) ) {
				$start = max( 0, absint( $query['start'] ) );
			}

			if ( in_array( $host, array( 'youtu.be', 'www.youtu.be' ), true ) ) {
				$segments = explode( '/', $path );
				$id       = $segments[0] ?? '';
			} elseif ( false !== strpos( $host, 'youtube.com' ) || false !== strpos( $host, 'youtube-nocookie.com' ) ) {
				if ( isset( $query['v'] ) && is_string( $query['v'] ) ) {
					$id = $query['v'];
				} elseif ( preg_match( '#^(?:embed|shorts|live|v)/([A-Za-z0-9_-]{11})#', $path, $m ) ) {
					$id = $m[1];
				}
			}
		}

		if ( ! preg_match( '/^[A-Za-z0-9_-]{11}$/', $id ) ) {
			return null;
		}

		$privacy     = (bool) Eosite_Lve_Settings::get( 'privacy_enhanced', 1 );
		$embed_host  = $privacy ? 'https://www.youtube-nocookie.com' : 'https://www.youtube.com';
		$res         = (string) Eosite_Lve_Settings::get( 'max_thumbnail_res', 'maxresdefault' );
		$is_short    = ( false !== stripos( $raw, '/shorts/' ) );
		$watch_url   = $is_short ? 'https://www.youtube.com/shorts/' . $id : 'https://www.youtube.com/watch?v=' . $id;
		$embed_url   = $embed_host . '/embed/' . $id;
		$thumb_url   = 'https://i.ytimg.com/vi/' . $id . '/' . $res . '.jpg';
		$thumb_hq    = 'https://i.ytimg.com/vi/' . $id . '/hqdefault.jpg';

		return array(
			'provider'  => 'youtube',
			'id'        => $id,
			'watch_url' => $watch_url,
			'embed_url' => $embed_url,
			'thumb_url' => $thumb_url,
			'thumb_hq'  => $thumb_hq,
			'start'     => (string) $start,
			'format'    => $is_short ? 'short' : 'wide',
		);
	}

	/**
	 * Convert a YouTube timestamp string (e.g. 90, 1m30s, 1h2m3s) to seconds.
	 *
	 * @param string $raw Timestamp string.
	 * @return int
	 */
	public static function parse_start_seconds( string $raw ): int {
		$raw = strtolower( trim( $raw ) );
		if ( ctype_digit( $raw ) ) {
			return (int) $raw;
		}
		$seconds = 0;
		if ( preg_match( '/(\d+)h/', $raw, $m ) ) {
			$seconds += (int) $m[1] * 3600;
		}
		if ( preg_match( '/(\d+)m/', $raw, $m ) ) {
			$seconds += (int) $m[1] * 60;
		}
		if ( preg_match( '/(\d+)s/', $raw, $m ) ) {
			$seconds += (int) $m[1];
		}
		return $seconds;
	}

	/**
	 * Format integer seconds into MM:SS or HH:MM:SS.
	 *
	 * @param int $sec Seconds.
	 * @return string
	 */
	public static function format_timestamp( int $sec ): string {
		$sec = max( 0, $sec );
		$h   = (int) floor( $sec / 3600 );
		$m   = (int) floor( ( $sec % 3600 ) / 60 );
		$s   = $sec % 60;
		if ( $h > 0 ) {
			return sprintf( '%d:%02d:%02d', $h, $m, $s );
		}
		return sprintf( '%02d:%02d', $m, $s );
	}

	/**
	 * Parse multiline chapters text ("00:00 Intro") into sorted array.
	 *
	 * @param string $raw Raw chapters textarea content.
	 * @return array<int, array<string, mixed>>
	 */
	public static function parse_chapters_text( string $raw ): array {
		$lines = preg_split( '/\r\n|\r|\n/', trim( $raw ) );
		if ( ! is_array( $lines ) ) {
			return array();
		}

		$chapters = array();
		foreach ( $lines as $line ) {
			$line = trim( $line );
			if ( '' === $line ) {
				continue;
			}
			if ( preg_match( '/^(\d{1,2}:\d{2}(?::\d{2})?)\s*[-–—|:]?\s*(.+)$/', $line, $m ) ) {
				$parts   = array_map( 'intval', explode( ':', $m[1] ) );
				$seconds = 0;
				if ( 3 === count( $parts ) ) {
					$seconds = $parts[0] * 3600 + $parts[1] * 60 + $parts[2];
				} elseif ( 2 === count( $parts ) ) {
					$seconds = $parts[0] * 60 + $parts[1];
				}
				$label = trim( sanitize_text_field( $m[2] ) );
				if ( '' !== $label ) {
					$chapters[] = array(
						'start'     => $seconds,
						'timestamp' => self::format_timestamp( $seconds ),
						'name'      => $label,
					);
				}
			}
		}

		usort(
			$chapters,
			function ( $a, $b ) {
				return (int) $a['start'] <=> (int) $b['start'];
			}
		);

		return $chapters;
	}

	/**
	 * Convert parsed chapters array back to editable multiline text.
	 *
	 * @param array<int, array<string, mixed>> $chapters Chapters list.
	 * @return string
	 */
	public static function chapters_to_text( array $chapters ): string {
		$lines = array();
		foreach ( $chapters as $ch ) {
			$ts   = isset( $ch['timestamp'] ) ? (string) $ch['timestamp'] : self::format_timestamp( (int) ( $ch['start'] ?? 0 ) );
			$name = trim( (string) ( $ch['name'] ?? '' ) );
			if ( '' !== $name ) {
				$lines[] = $ts . ' ' . $name;
			}
		}
		return implode( "\n", $lines );
	}

	/**
	 * Return parsed chapters for a given post ID.
	 *
	 * @param int $post_id Post ID.
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_chapters( int $post_id ): array {
		$raw = (string) get_post_meta( $post_id, EOSITE_LVE_META_CHAPTERS, true );
		if ( '' === trim( $raw ) ) {
			return array();
		}
		return self::parse_chapters_text( $raw );
	}

	/**
	 * Return structured video data for a single post.
	 *
	 * @param int $post_id Post ID.
	 * @return array<string, mixed>
	 */
	public static function get_post_videos( int $post_id ): array {
		$wide_raw    = (string) get_post_meta( $post_id, EOSITE_LVE_META_WIDE, true );
		$short_raw   = (string) get_post_meta( $post_id, EOSITE_LVE_META_SHORT, true );
		$duration    = (string) get_post_meta( $post_id, EOSITE_LVE_META_DURATION, true );
		$upload_date = (string) get_post_meta( $post_id, EOSITE_LVE_META_UPLOAD_DATE, true );
		$poster      = defined( 'EOSITE_LVE_META_POSTER' ) ? (string) get_post_meta( $post_id, EOSITE_LVE_META_POSTER, true ) : '';
		$plays       = absint( get_post_meta( $post_id, EOSITE_LVE_META_PLAYS, true ) );
		$jumps       = absint( get_post_meta( $post_id, EOSITE_LVE_META_CHAPTER_JUMPS, true ) );

		$wide  = '' !== $wide_raw ? self::parse_video( $wide_raw ) : null;
		$short = '' !== $short_raw ? self::parse_video( $short_raw ) : null;
		if ( $short ) {
			$short['format'] = 'short';
		}

		$chapters = self::get_chapters( $post_id );

		return array(
			'post_id'       => $post_id,
			'wide'          => $wide,
			'short'         => $short,
			'poster'        => trim( $poster ),
			'chapters'      => $chapters,
			'duration'      => self::normalize_iso_duration( $duration ),
			'duration_sec'  => self::iso_duration_to_seconds( $duration ),
			'upload_date'   => $upload_date,
			'plays'         => $plays,
			'chapter_jumps' => $jumps,
		);
	}

	/**
	 * Convert ISO-8601 duration (PT4M15S) or integer seconds into seconds.
	 *
	 * @param string $iso ISO duration or seconds string.
	 * @return int
	 */
	public static function iso_duration_to_seconds( string $iso ): int {
		$iso = trim( $iso );
		if ( '' === $iso ) {
			return 0;
		}
		if ( ctype_digit( $iso ) ) {
			return (int) $iso;
		}
		if ( preg_match( '/^P(?:(\d+)D)?T?(?:(\d+)H)?(?:(\d+)M)?(?:(\d+)S)?$/i', $iso, $m ) ) {
			$d = (int) ( $m[1] ?? 0 );
			$h = (int) ( $m[2] ?? 0 );
			$i = (int) ( $m[3] ?? 0 );
			$s = (int) ( $m[4] ?? 0 );
			return $d * 86400 + $h * 3600 + $i * 60 + $s;
		}
		return 0;
	}

	/**
	 * Normalize a duration string (seconds, MM:SS, or ISO-8601) to ISO-8601 format.
	 *
	 * @param string $raw Raw duration.
	 * @return string
	 */
	public static function normalize_iso_duration( string $raw ): string {
		$raw = trim( $raw );
		if ( '' === $raw ) {
			return '';
		}
		if ( preg_match( '/^PT/i', $raw ) ) {
			return strtoupper( $raw );
		}
		$sec = 0;
		if ( ctype_digit( $raw ) ) {
			$sec = (int) $raw;
		} elseif ( preg_match( '/^(\d+):(\d{2})(?::(\d{2}))?$/', $raw, $m ) ) {
			if ( isset( $m[3] ) ) {
				$sec = (int) $m[1] * 3600 + (int) $m[2] * 60 + (int) $m[3];
			} else {
				$sec = (int) $m[1] * 60 + (int) $m[2];
			}
		}
		if ( $sec <= 0 ) {
			return '';
		}
		$h   = (int) floor( $sec / 3600 );
		$m   = (int) floor( ( $sec % 3600 ) / 60 );
		$s   = $sec % 60;
		$out = 'PT';
		if ( $h > 0 ) {
			$out .= $h . 'H';
		}
		if ( $m > 0 ) {
			$out .= $m . 'M';
		}
		if ( $s > 0 || 'PT' === $out ) {
			$out .= $s . 'S';
		}
		return $out;
	}

	/**
	 * Extract unique YouTube video IDs embedded inside post HTML content.
	 *
	 * @param string $content Post content.
	 * @return array<int, string>
	 */
	public static function extract_inline_youtube( string $content ): array {
		$ids = array();
		if ( preg_match_all( '#(?:youtube\.com/(?:watch\?v=|embed/|shorts/|live/)|youtube-nocookie\.com/embed/|youtu\.be/)([A-Za-z0-9_-]{11})#i', $content, $matches ) ) {
			$ids = array_values( array_unique( $matches[1] ) );
		}
		return $ids;
	}

	/**
	 * Fetch Vimeo metadata via public oEmbed API (zero API key required).
	 *
	 * @param string $video_url Vimeo URL.
	 * @return array<string, string>|WP_Error
	 */
	public static function fetch_vimeo_oembed( string $video_url ) {
		$parsed = self::parse_video( $video_url );
		if ( ! $parsed || 'vimeo' !== ( $parsed['provider'] ?? '' ) ) {
			return new WP_Error( 'invalid_url', __( 'Invalid Vimeo URL.', 'eosite-video-facade' ) );
		}

		$oembed_url = add_query_arg(
			array( 'url' => $parsed['watch_url'] ),
			'https://vimeo.com/api/oembed.json'
		);

		$response = wp_safe_remote_get(
			$oembed_url,
			array( 'timeout' => 8 )
		);
		if ( is_wp_error( $response ) ) {
			return $response;
		}
		if ( 200 !== wp_remote_retrieve_response_code( $response ) ) {
			return new WP_Error( 'vimeo_oembed_error', __( 'Vimeo oEmbed returned a non-200 status.', 'eosite-video-facade' ) );
		}

		$body = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		if ( ! is_array( $body ) ) {
			return new WP_Error( 'vimeo_oembed_parse', __( 'Could not parse Vimeo oEmbed response.', 'eosite-video-facade' ) );
		}

		$dur_sec  = isset( $body['duration'] ) ? absint( $body['duration'] ) : 0;
		$pub_raw  = (string) ( $body['upload_date'] ?? '' );
		$pub_date = '' !== $pub_raw ? substr( $pub_raw, 0, 10 ) : '';

		return array(
			'provider'      => 'vimeo',
			'id'            => $parsed['id'],
			'title'         => sanitize_text_field( (string) ( $body['title'] ?? '' ) ),
			'author_name'   => sanitize_text_field( (string) ( $body['author_name'] ?? '' ) ),
			'thumbnail_url' => esc_url_raw( (string) ( $body['thumbnail_url'] ?? '' ) ),
			'duration'      => $dur_sec > 0 ? self::normalize_iso_duration( (string) $dur_sec ) : '',
			'upload_date'   => $pub_date,
			'source'        => 'vimeo_oembed',
		);
	}

	/**
	 * Fetch YouTube title via oEmbed (works with zero API key).
	 *
	 * @param string $video_url YouTube URL or ID.
	 * @return array<string, string>|WP_Error
	 */
	public static function fetch_oembed_metadata( string $video_url ) {
		$parsed = self::parse_video( $video_url );
		if ( ! $parsed ) {
			return new WP_Error( 'invalid_url', __( 'Invalid YouTube or Vimeo URL.', 'eosite-video-facade' ) );
		}
		if ( 'vimeo' === ( $parsed['provider'] ?? '' ) ) {
			return self::fetch_vimeo_oembed( $parsed['watch_url'] );
		}

		$oembed_url = add_query_arg(
			array(
				'url'    => $parsed['watch_url'],
				'format' => 'json',
			),
			'https://www.youtube.com/oembed'
		);

		$response = wp_safe_remote_get(
			$oembed_url,
			array(
				'timeout' => 8,
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}
		if ( 200 !== wp_remote_retrieve_response_code( $response ) ) {
			return new WP_Error( 'oembed_http_error', __( 'YouTube oEmbed returned a non-200 status.', 'eosite-video-facade' ) );
		}

		$body = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		if ( ! is_array( $body ) ) {
			return new WP_Error( 'oembed_parse_error', __( 'Could not parse YouTube oEmbed response.', 'eosite-video-facade' ) );
		}

		return array(
			'id'            => $parsed['id'],
			'title'         => sanitize_text_field( (string) ( $body['title'] ?? '' ) ),
			'author_name'   => sanitize_text_field( (string) ( $body['author_name'] ?? '' ) ),
			'thumbnail_url' => esc_url_raw( (string) ( $body['thumbnail_url'] ?? $parsed['thumb_url'] ) ),
			'duration'      => '',
			'upload_date'   => '',
			'source'        => 'oembed',
		);
	}

	/**
	 * Fetch rich YouTube metadata (duration, publish date, title) using API v3 if key exists, else oEmbed.
	 *
	 * @param string $video_url YouTube URL or ID.
	 * @return array<string, string>|WP_Error
	 */
	public static function fetch_youtube_metadata( string $video_url ) {
		$parsed = self::parse_video( $video_url );
		if ( ! $parsed ) {
			return new WP_Error( 'invalid_url', __( 'Invalid YouTube or Vimeo URL.', 'eosite-video-facade' ) );
		}
		if ( 'vimeo' === ( $parsed['provider'] ?? '' ) ) {
			return self::fetch_vimeo_oembed( $parsed['watch_url'] );
		}

		$api_key = trim( (string) Eosite_Lve_Settings::get( 'youtube_api_key', '' ) );
		if ( '' === $api_key ) {
			return self::fetch_oembed_metadata( $parsed['watch_url'] );
		}

		$batch = self::fetch_youtube_api_batch( array( $parsed['id'] ), $api_key );
		if ( is_wp_error( $batch ) || empty( $batch[ $parsed['id'] ] ) ) {
			return self::fetch_oembed_metadata( $parsed['watch_url'] );
		}

		return $batch[ $parsed['id'] ];
	}

	/**
	 * Batch-fetch YouTube Data API v3 snippet & contentDetails (up to 50 IDs).
	 *
	 * @param array<int, string> $video_ids Video IDs.
	 * @param string             $api_key   YouTube Data API v3 key.
	 * @return array<string, array<string, string>>|WP_Error
	 */
	public static function fetch_youtube_api_batch( array $video_ids, string $api_key ) {
		$ids = array_slice( array_values( array_unique( array_filter( $video_ids ) ) ), 0, 50 );
		if ( empty( $ids ) || '' === $api_key ) {
			return array();
		}

		$endpoint = add_query_arg(
			array(
				'part' => 'snippet,contentDetails',
				'id'   => implode( ',', $ids ),
				'key'  => $api_key,
			),
			'https://www.googleapis.com/youtube/v3/videos'
		);

		$response = wp_safe_remote_get(
			$endpoint,
			array(
				'timeout' => 10,
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}
		if ( 200 !== wp_remote_retrieve_response_code( $response ) ) {
			return new WP_Error( 'yt_api_error', __( 'YouTube Data API request failed.', 'eosite-video-facade' ) );
		}

		$data = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		if ( ! is_array( $data ) || empty( $data['items'] ) || ! is_array( $data['items'] ) ) {
			return array();
		}

		$results = array();
		foreach ( $data['items'] as $item ) {
			$vid_id = isset( $item['id'] ) ? sanitize_text_field( (string) $item['id'] ) : '';
			if ( '' === $vid_id ) {
				continue;
			}
			$snippet = isset( $item['snippet'] ) && is_array( $item['snippet'] ) ? $item['snippet'] : array();
			$details = isset( $item['contentDetails'] ) && is_array( $item['contentDetails'] ) ? $item['contentDetails'] : array();

			$pub_raw  = (string) ( $snippet['publishedAt'] ?? '' );
			$pub_date = '' !== $pub_raw ? substr( $pub_raw, 0, 10 ) : '';

			$results[ $vid_id ] = array(
				'id'            => $vid_id,
				'title'         => sanitize_text_field( (string) ( $snippet['title'] ?? '' ) ),
				'author_name'   => sanitize_text_field( (string) ( $snippet['channelTitle'] ?? '' ) ),
				'thumbnail_url' => esc_url_raw( (string) ( $snippet['thumbnails']['high']['url'] ?? 'https://i.ytimg.com/vi/' . $vid_id . '/hqdefault.jpg' ) ),
				'duration'      => self::normalize_iso_duration( (string) ( $details['duration'] ?? '' ) ),
				'upload_date'   => $pub_date,
				'source'        => 'youtube_api_v3',
			);
		}

		return $results;
	}

	/**
	 * Collect site-wide post-meta video inventory (cached in transient).
	 *
	 * @param bool $force_refresh Bypass transient cache.
	 * @return array<string, mixed>
	 */
	public static function collect_all( bool $force_refresh = false ): array {
		if ( ! $force_refresh ) {
			$cached = get_transient( EOSITE_LVE_CACHE_KEY );
			if ( is_array( $cached ) ) {
				return $cached;
			}
		}

		$post_types = Eosite_Lve_Settings::get_post_types();
		$query      = new WP_Query(
			array(
				'post_type'      => $post_types,
				'post_status'    => 'publish',
				'posts_per_page' => 250,
				'no_found_rows'  => true,
				'meta_query'     => array(
					'relation' => 'OR',
					array(
						'key'     => EOSITE_LVE_META_WIDE,
						'value'   => '',
						'compare' => '!=',
					),
					array(
						'key'     => EOSITE_LVE_META_SHORT,
						'value'   => '',
						'compare' => '!=',
					),
				),
			)
		);

		$items          = array();
		$total_wide     = 0;
		$total_short    = 0;
		$total_chapters = 0;
		$total_plays    = 0;
		$total_jumps    = 0;

		foreach ( $query->posts as $post ) {
			$data = self::get_post_videos( (int) $post->ID );
			if ( ! $data['wide'] && ! $data['short'] ) {
				continue;
			}
			if ( $data['wide'] ) {
				$total_wide++;
			}
			if ( $data['short'] ) {
				$total_short++;
			}
			$total_chapters += count( $data['chapters'] );
			$total_plays    += (int) $data['plays'];
			$total_jumps    += (int) $data['chapter_jumps'];

			$items[] = array(
				'post_id'       => (int) $post->ID,
				'title'         => get_the_title( $post ),
				'post_type'     => $post->post_type,
				'permalink'     => get_permalink( $post ),
				'edit_link'     => get_edit_post_link( $post->ID, 'raw' ),
				'wide'          => $data['wide'],
				'short'         => $data['short'],
				'chapters'      => $data['chapters'],
				'duration'      => $data['duration'],
				'upload_date'   => $data['upload_date'],
				'plays'         => (int) $data['plays'],
				'chapter_jumps' => (int) $data['chapter_jumps'],
			);
		}

		$inventory = array(
			'generated_at'   => gmdate( 'c' ),
			'items'          => $items,
			'total_posts'    => count( $items ),
			'total_wide'     => $total_wide,
			'total_short'    => $total_short,
			'total_chapters' => $total_chapters,
			'total_plays'    => $total_plays,
			'total_jumps'    => $total_jumps,
		);

		set_transient( EOSITE_LVE_CACHE_KEY, $inventory, HOUR_IN_SECONDS );
		return $inventory;
	}

	/**
	 * Flush inventory transient cache.
	 */
	public static function flush_cache() {
		delete_transient( EOSITE_LVE_CACHE_KEY );
	}
}
