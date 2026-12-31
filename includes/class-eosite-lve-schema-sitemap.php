<?php
/**
 * VideoObject + Google Key Moments Clip JSON-LD and dynamic /video-sitemap.xml.
 *
 * @package Eosite_Lve
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Eosite_Lve_Schema_Sitemap {

	/**
	 * Register hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_rewrite_rules' ), 10 );
		add_filter( 'query_vars', array( __CLASS__, 'register_query_vars' ) );
		add_action( 'template_redirect', array( __CLASS__, 'maybe_serve_sitemap' ), 0 );
		add_action( 'wp_head', array( __CLASS__, 'output_singular_schema' ), 30 );
	}

	/**
	 * Register /video-sitemap.xml rewrite rule.
	 */
	public static function register_rewrite_rules() {
		add_rewrite_rule( '^video-sitemap\.xml$', 'index.php?eosite_lve_sitemap=1', 'top' );
	}

	/**
	 * Register query variable.
	 *
	 * @param array<int, string> $vars Existing vars.
	 * @return array<int, string>
	 */
	public static function register_query_vars( array $vars ): array {
		$vars[] = 'eosite_lve_sitemap';
		return $vars;
	}

	/**
	 * Build enriched VideoObject schema for a single post video slot.
	 *
	 * @param int                  $post_id     Post ID.
	 * @param array<string, mixed> $vid         Parsed video array.
	 * @param array<string, mixed> $post_videos Full post video data.
	 * @param string               $slot        'wide' or 'short'.
	 * @return array<string, mixed>
	 */
	public static function build_video_object( int $post_id, array $vid, array $post_videos, string $slot = 'wide' ): array {
		$title   = wp_strip_all_tags( get_the_title( $post_id ) );
		$excerpt = get_the_excerpt( $post_id );
		if ( '' === trim( $excerpt ) ) {
			$post    = get_post( $post_id );
			$excerpt = $post ? wp_trim_words( wp_strip_all_tags( strip_shortcodes( $post->post_content ) ), 30, '' ) : $title;
		}
		if ( '' === trim( $excerpt ) ) {
			$excerpt = $title;
		}

		$upload_date = (string) ( $post_videos['upload_date'] ?? '' );
		if ( '' === $upload_date ) {
			$upload_date = get_the_date( 'c', $post_id );
		} elseif ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $upload_date ) ) {
			$upload_date .= 'T00:00:00+00:00';
		}

		$poster = ( 'wide' === $slot && ! empty( $post_videos['poster'] ) ) ? (string) $post_videos['poster'] : '';
		$primary_thumb = Eosite_Lve_Thumbs::resolve_thumb_url( $vid, $poster );
		$thumbs = array_values(
			array_unique(
				array_filter(
					array(
						esc_url_raw( $primary_thumb ),
						esc_url_raw( (string) ( $vid['thumb_url'] ?? '' ) ),
						esc_url_raw( (string) ( $vid['thumb_hq'] ?? '' ) ),
					)
				)
			)
		);

		$schema = array(
			'@context'     => 'https://schema.org',
			'@type'        => 'VideoObject',
			'name'         => 'short' === $slot ? $title . ' (Short)' : $title,
			'description'  => wp_strip_all_tags( $excerpt ),
			'thumbnailUrl' => $thumbs,
			'uploadDate'   => $upload_date,
			'contentUrl'   => esc_url_raw( (string) $vid['watch_url'] ),
			'embedUrl'     => esc_url_raw( (string) $vid['embed_url'] ),
		);

		if ( 'wide' === $slot && Eosite_Lve_Settings::get( 'seek_to_action', 1 ) ) {
			$sep = ( false === strpos( (string) $vid['watch_url'], '?' ) ) ? '?' : '&';
			$schema['potentialAction'] = array(
				'@type'       => 'SeekToAction',
				'target'      => esc_url_raw( (string) $vid['watch_url'] ) . $sep . 't={seek_to_second_number}',
				'startOffset-input' => 'required name=seek_to_second_number',
			);
		}

		$duration = (string) ( $post_videos['duration'] ?? '' );
		if ( '' !== $duration && 'wide' === $slot ) {
			$schema['duration'] = $duration;
		}

		$chapters = isset( $post_videos['chapters'] ) && is_array( $post_videos['chapters'] ) ? $post_videos['chapters'] : array();
		if ( 'wide' === $slot && ! empty( $chapters ) ) {
			$clips    = array();
			$total_ch = count( $chapters );
			$dur_sec  = (int) ( $post_videos['duration_sec'] ?? 0 );

			for ( $i = 0; $i < $total_ch; $i++ ) {
				$start = (int) $chapters[ $i ]['start'];
				$end   = ( $i + 1 < $total_ch ) ? (int) $chapters[ $i + 1 ]['start'] : ( $dur_sec > $start ? $dur_sec : $start + 60 );
				if ( $end <= $start ) {
					$end = $start + 30;
				}
				$clips[] = array(
					'@type'       => 'Clip',
					'name'        => (string) $chapters[ $i ]['name'],
					'startOffset' => $start,
					'endOffset'   => $end,
					'url'         => esc_url_raw( $vid['watch_url'] . ( false === strpos( $vid['watch_url'], '?' ) ? '?' : '&' ) . 't=' . $start ),
				);
			}
			$schema['hasPart'] = $clips;
		}

		return $schema;
	}

	/**
	 * Build all VideoObject schemas for a post and apply generic filter.
	 *
	 * @param int $post_id Post ID.
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_schemas_for_post( int $post_id ): array {
		$post_videos = Eosite_Lve_Inventory::get_post_videos( $post_id );
		$schemas     = array();

		if ( $post_videos['wide'] ) {
			$schemas[] = self::build_video_object( $post_id, $post_videos['wide'], $post_videos, 'wide' );
		}
		if ( $post_videos['short'] ) {
			$schemas[] = self::build_video_object( $post_id, $post_videos['short'], $post_videos, 'short' );
		}

		/**
		 * Filter generated VideoObject JSON-LD schemas for a post.
		 *
		 * @param array<int, array<string, mixed>> $schemas VideoObject schema arrays.
		 * @param int                              $post_id Post ID.
		 */
		$filtered = apply_filters( 'eosite_lve_video_schemas', $schemas, $post_id );
		return is_array( $filtered ) ? $filtered : $schemas;
	}

	/**
	 * Output VideoObject JSON-LD inside wp_head on singular supported post types.
	 */
	public static function output_singular_schema() {
		if ( ! Eosite_Lve_Settings::get( 'enable_schema', 1 ) ) {
			return;
		}
		if ( ! is_singular( Eosite_Lve_Settings::get_post_types() ) ) {
			return;
		}

		$post_id = (int) get_queried_object_id();
		if ( $post_id <= 0 ) {
			return;
		}

		$schemas = self::get_schemas_for_post( $post_id );
		if ( empty( $schemas ) ) {
			return;
		}

		foreach ( $schemas as $schema ) {
			echo "\n" . '<script type="application/ld+json" class="eosite-lve-schema">' . wp_json_encode( $schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>' . "\n";
		}
	}

	/**
	 * Intercept /video-sitemap.xml requests and output valid XML.
	 */
	public static function maybe_serve_sitemap() {
		if ( ! get_query_var( 'eosite_lve_sitemap' ) ) {
			return;
		}
		if ( ! Eosite_Lve_Settings::get( 'enable_sitemap', 1 ) ) {
			status_header( 404 );
			exit;
		}

		$inventory = Eosite_Lve_Inventory::collect_all( false );
		header( 'Content-Type: application/xml; charset=utf-8' );
		header( 'X-Robots-Tag: noindex, follow', true );

		echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
		echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:video="http://www.google.com/schemas/sitemap-video/1.1">' . "\n";

		foreach ( $inventory['items'] as $item ) {
			$loc   = (string) ( $item['permalink'] ?? '' );
			$title = wp_strip_all_tags( (string) ( $item['title'] ?? '' ) );
			if ( '' === $loc ) {
				continue;
			}
			$videos = array();
			if ( ! empty( $item['wide'] ) ) {
				$videos[] = array( 'vid' => $item['wide'], 'slot' => 'wide' );
			}
			if ( ! empty( $item['short'] ) ) {
				$videos[] = array( 'vid' => $item['short'], 'slot' => 'short' );
			}
			if ( empty( $videos ) ) {
				continue;
			}

			echo "  <url>\n";
			echo '    <loc>' . esc_url( $loc ) . "</loc>\n";
			foreach ( $videos as $entry ) {
				$vid   = $entry['vid'];
				$vname = 'short' === $entry['slot'] ? $title . ' (Short)' : $title;
				$desc  = $vname;
				$pub   = (string) ( $item['upload_date'] ?? '' );
				$dur   = 'wide' === $entry['slot'] ? Eosite_Lve_Inventory::iso_duration_to_seconds( (string) ( $item['duration'] ?? '' ) ) : 0;

				echo "    <video:video>\n";
				$thumb_loc = Eosite_Lve_Thumbs::resolve_thumb_url( $vid, 'wide' === $entry['slot'] ? (string) ( $item['poster'] ?? '' ) : '' );
				if ( '' !== $thumb_loc ) {
					echo '      <video:thumbnail_loc>' . esc_url( $thumb_loc ) . "</video:thumbnail_loc>\n";
				}
				echo '      <video:title>' . esc_html( $vname ) . "</video:title>\n";
				echo '      <video:description>' . esc_html( $desc ) . "</video:description>\n";
				echo '      <video:player_loc>' . esc_url( (string) $vid['embed_url'] ) . "</video:player_loc>\n";
				if ( $dur > 0 ) {
					echo '      <video:duration>' . absint( $dur ) . "</video:duration>\n";
				}
				if ( '' !== $pub ) {
					echo '      <video:publication_date>' . esc_html( $pub ) . "</video:publication_date>\n";
				}
				echo "      <video:family_friendly>yes</video:family_friendly>\n";
				echo "    </video:video>\n";
			}
			echo "  </url>\n";
		}

		echo "</urlset>\n";
		exit;
	}
}
