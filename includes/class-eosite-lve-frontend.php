<?php
/**
 * Frontend YouTube & Vimeo click-to-load facades, GDPR caching, custom posters, dual 16:9 / 9:16 cards, chapter pills, shortcode, block renderer, and content placement.
 *
 * @package Eosite_Lve
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Eosite_Lve_Frontend {

	/**
	 * Track whether frontend assets have been enqueued.
	 *
	 * @var bool
	 */
	private static $assets_enqueued = false;

	/**
	 * Track whether the first hero card has already received fetchpriority="high".
	 *
	 * @var bool
	 */
	private static $lcp_claimed = false;

	/**
	 * Register hooks.
	 */
	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ) );
		add_filter( 'the_content', array( __CLASS__, 'maybe_inject_content' ), 25 );
		add_filter( 'render_block', array( __CLASS__, 'filter_embed_blocks' ), 12, 2 );
		add_shortcode( 'eosite_video', array( __CLASS__, 'shortcode_video' ) );
	}

	/**
	 * Register frontend CSS & JS (enqueued on demand when a facade or card renders).
	 */
	public static function register_assets() {
		wp_register_style(
			'eosite-lve-frontend',
			EOSITE_LVE_URL . 'assets/frontend.css',
			array(),
			EOSITE_LVE_VERSION
		);
		wp_register_script(
			'eosite-lve-frontend',
			EOSITE_LVE_URL . 'assets/frontend.js',
			array(),
			EOSITE_LVE_VERSION,
			true
		);
	}

	/**
	 * Enqueue frontend assets once and pass minimal non-secret runtime config.
	 */
	public static function enqueue_assets() {
		if ( self::$assets_enqueued ) {
			return;
		}
		self::$assets_enqueued = true;

		wp_enqueue_style( 'eosite-lve-frontend' );
		$accent = sanitize_hex_color( (string) Eosite_Lve_Settings::get( 'accent_color', '#2563eb' ) );
		if ( $accent ) {
			wp_add_inline_style( 'eosite-lve-frontend', ':root{--eosite-lve-accent:' . $accent . ';}' );
		}

		wp_enqueue_script( 'eosite-lve-frontend' );
		wp_localize_script(
			'eosite-lve-frontend',
			'eositeLveConfig',
			array(
				'trackUrl'       => Eosite_Lve_Settings::get( 'enable_tracking', 1 ) ? esc_url_raw( rest_url( Eosite_Lve_Tracker::REST_NAMESPACE . '/track' ) ) : '',
				'privacyHost'    => Eosite_Lve_Settings::get( 'privacy_enhanced', 1 ) ? 'https://www.youtube-nocookie.com' : 'https://www.youtube.com',
				'mute'           => Eosite_Lve_Settings::get( 'player_mute', 0 ) ? 1 : 0,
				'loop'           => Eosite_Lve_Settings::get( 'player_loop', 0 ) ? 1 : 0,
				'captions'       => Eosite_Lve_Settings::get( 'player_captions', 0 ) ? 1 : 0,
				'rel'            => Eosite_Lve_Settings::get( 'player_rel', 1 ) ? 0 : 1,
				'playAriaPrefix' => __( 'Play video:', 'eosite-video-facade' ),
			)
		);
	}

	/**
	 * Render play button SVG/HTML according to selected button style.
	 *
	 * @param string $style Button style slug.
	 * @return string
	 */
	private static function render_play_button( string $style ): string {
		if ( 'pill' === $style ) {
			return '<span class="eosite-lve-play eosite-lve-play--pill" aria-hidden="true"><svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor" focusable="false"><path d="M8 5v14l11-7z"/></svg><span>' . esc_html__( 'Play', 'eosite-video-facade' ) . '</span></span>';
		}
		if ( 'glass' === $style ) {
			return '<span class="eosite-lve-play eosite-lve-play--glass" aria-hidden="true"><svg viewBox="0 0 24 24" width="28" height="28" fill="#fff" focusable="false"><path d="M8 5v14l11-7z"/></svg></span>';
		}
		if ( 'minimal' === $style ) {
			return '<span class="eosite-lve-play eosite-lve-play--minimal" aria-hidden="true"><svg viewBox="0 0 24 24" width="32" height="32" fill="none" stroke="#fff" stroke-width="2" focusable="false"><circle cx="12" cy="12" r="10"/><path d="M10 8l6 4-6 4V8z" fill="#fff" stroke="none"/></svg></span>';
		}
		return '<span class="eosite-lve-play eosite-lve-play--classic" aria-hidden="true"><svg viewBox="0 0 68 48" width="64" height="45" focusable="false"><path class="eosite-lve-play-bg" d="M66.52 7.74c-.78-2.93-2.49-5.41-5.42-6.19C55.79.13 34 0 34 0S12.21.13 6.9 1.55c-2.93.78-4.63 3.26-5.42 6.19C.06 13.05 0 24 0 24s.06 10.95 1.48 16.26c.78 2.93 2.49 5.41 5.42 6.19C12.21 47.87 34 48 34 48s21.79-.13 27.1-1.55c2.93-.78 4.64-3.26 5.42-6.19C67.94 34.95 68 24 68 24s-.06-10.95-1.48-16.26z"/><path d="M45 24 27 14v20" fill="#fff"/></svg></span>';
	}

	/**
	 * Render a single click-to-load YouTube or Vimeo facade card (zero iframe until clicked).
	 *
	 * @param array<string, string> $vid            Parsed video details.
	 * @param string                $slot           'wide' or 'short'.
	 * @param string                $fallback_title Accessible title.
	 * @param int                   $post_id        Post ID for optional telemetry.
	 * @param string                $custom_poster  Optional custom poster URL override.
	 * @return string
	 */
	public static function render_card( array $vid, string $slot = 'wide', string $fallback_title = '', int $post_id = 0, string $custom_poster = '' ): string {
		if ( empty( $vid['id'] ) ) {
			return '';
		}
		self::enqueue_assets();

		$provider    = (string) ( $vid['provider'] ?? 'youtube' );
		$slot        = ( 'short' === $slot ) ? 'short' : 'wide';
		$title       = '' !== trim( $fallback_title ) ? $fallback_title : __( 'Video guide', 'eosite-video-facade' );
		$badge_label = ( 'short' === $slot ) ? (string) Eosite_Lve_Settings::get( 'short_label', 'Quick Short' ) : (string) Eosite_Lve_Settings::get( 'wide_label', 'Full Video Guide' );
		$start       = isset( $vid['start'] ) ? absint( $vid['start'] ) : 0;
		$thumb_url   = Eosite_Lve_Thumbs::resolve_thumb_url( $vid, $custom_poster );
		$btn_style   = (string) Eosite_Lve_Settings::get( 'play_button_style', 'classic' );
		$gdpr_on     = (bool) Eosite_Lve_Settings::get( 'gdpr_notice_enabled', 0 );
		$gdpr_text   = (string) Eosite_Lve_Settings::get( 'gdpr_notice_text', 'Clicking play loads an external video player.' );

		$is_lcp = false;
		if ( Eosite_Lve_Settings::get( 'hero_lcp_priority', 0 ) && ! self::$lcp_claimed ) {
			$is_lcp            = true;
			self::$lcp_claimed = true;
		}
		$loading_attr = $is_lcp ? 'loading="eager" fetchpriority="high"' : 'loading="lazy"';

		$html  = '<div class="eosite-lve-card eosite-lve-card--' . esc_attr( $slot ) . '">';
		$html .= '<button type="button" class="eosite-lve-facade" data-provider="' . esc_attr( $provider ) . '" data-video-id="' . esc_attr( $vid['id'] ) . '" data-start="' . esc_attr( (string) $start ) . '" data-post-id="' . esc_attr( (string) $post_id ) . '" data-title="' . esc_attr( $title ) . '" aria-label="' . esc_attr( sprintf( __( 'Play %s', 'eosite-video-facade' ), $title ) ) . '">';
		if ( '' !== $thumb_url ) {
			$html .= '<img class="eosite-lve-thumb" src="' . esc_url( $thumb_url ) . '" alt="' . esc_attr( $title ) . '" ' . $loading_attr . ' decoding="async" />';
		}
		$html .= '<span class="eosite-lve-badge">' . esc_html( $badge_label ) . '</span>';
		$html .= self::render_play_button( $btn_style );
		if ( $gdpr_on && '' !== trim( $gdpr_text ) ) {
			$html .= '<span class="eosite-lve-gdpr-note">' . esc_html( $gdpr_text ) . '</span>';
		}
		$html .= '</button>';
		$html .= '</div>';

		return $html;
	}

	/**
	 * Render interactive Key Moments chapter jump pills.
	 *
	 * @param int                              $post_id  Post ID.
	 * @param array<string, string>            $vid      Wide video details.
	 * @param array<int, array<string, mixed>> $chapters Chapters list.
	 * @return string
	 */
	public static function render_chapters_bar( int $post_id, array $vid, array $chapters ): string {
		if ( empty( $chapters ) || empty( $vid['id'] ) ) {
			return '';
		}
		self::enqueue_assets();

		$provider = (string) ( $vid['provider'] ?? 'youtube' );
		$heading  = (string) Eosite_Lve_Settings::get( 'chapters_heading', 'Key Moments' );
		$html     = '<div class="eosite-lve-chapters" role="navigation" aria-label="' . esc_attr( $heading ) . '">';
		$html    .= '<span class="eosite-lve-chapters-title">' . esc_html( $heading ) . '</span>';
		$html    .= '<div class="eosite-lve-chapters-list">';
		foreach ( $chapters as $ch ) {
			$start = absint( $ch['start'] ?? 0 );
			$ts    = (string) ( $ch['timestamp'] ?? Eosite_Lve_Inventory::format_timestamp( $start ) );
			$label = (string) ( $ch['name'] ?? '' );
			if ( '' === $label ) {
				continue;
			}
			$html .= '<button type="button" class="eosite-lve-chapter-pill" data-provider="' . esc_attr( $provider ) . '" data-video-id="' . esc_attr( $vid['id'] ) . '" data-start="' . esc_attr( (string) $start ) . '" data-post-id="' . esc_attr( (string) $post_id ) . '">';
			$html .= '<span class="eosite-lve-chapter-ts">' . esc_html( $ts ) . '</span>';
			$html .= '<span class="eosite-lve-chapter-name">' . esc_html( $label ) . '</span>';
			$html .= '</button>';
		}
		$html .= '</div></div>';
		return $html;
	}

	/**
	 * Render dual video showcase (Wide 16:9 + optional Short 9:16 + chapter pills) for a post.
	 *
	 * @param int    $post_id Post ID.
	 * @param string $layout  'both', 'wide', or 'short'.
	 * @return string
	 */
	public static function showcase_html( int $post_id, string $layout = 'both' ): string {
		$data   = Eosite_Lve_Inventory::get_post_videos( $post_id );
		$wide   = ( 'short' !== $layout ) ? $data['wide'] : null;
		$short  = ( 'wide' !== $layout ) ? $data['short'] : null;
		$poster = (string) ( $data['poster'] ?? '' );

		if ( ! $wide && ! $short ) {
			return '';
		}

		$title    = wp_strip_all_tags( get_the_title( $post_id ) );
		$is_dual  = ( null !== $wide && null !== $short );
		$wrap_cls = $is_dual ? 'eosite-lve-showcase eosite-lve-showcase--dual' : 'eosite-lve-showcase eosite-lve-showcase--single';

		$html  = '<section class="' . esc_attr( $wrap_cls ) . '" data-eosite-lve-post="' . esc_attr( (string) $post_id ) . '">';
		$html .= '<div class="eosite-lve-grid">';
		if ( $wide ) {
			$html .= '<div class="eosite-lve-col eosite-lve-col--wide">';
			$html .= self::render_card( $wide, 'wide', $title, $post_id, $poster );
			if ( ! empty( $data['chapters'] ) ) {
				$html .= self::render_chapters_bar( $post_id, $wide, $data['chapters'] );
			}
			$html .= '</div>';
		}
		if ( $short ) {
			$html .= '<div class="eosite-lve-col eosite-lve-col--short">';
			$html .= self::render_card( $short, 'short', $title . ' (Short)', $post_id );
			$html .= '</div>';
		}
		$html .= '</div>';

		/**
		 * Fires inside the showcase wrapper after video cards are rendered.
		 *
		 * @param int $post_id Post ID.
		 */
		ob_start();
		do_action( 'eosite_lve_after_video_card', $post_id );
		$html .= (string) ob_get_clean();

		$html .= '</section>';
		return $html;
	}

	/**
	 * Append or prepend video showcase based on configured Placement setting.
	 *
	 * @param string $content Post content.
	 * @return string
	 */
	public static function maybe_inject_content( string $content ): string {
		if ( is_admin() || ! is_main_query() || ! in_the_loop() ) {
			return $content;
		}
		$placement = (string) Eosite_Lve_Settings::get( 'placement', 'after_content' );
		if ( 'manual' === $placement ) {
			return $content;
		}
		if ( ! is_singular( Eosite_Lve_Settings::get_post_types() ) ) {
			return $content;
		}
		if ( has_shortcode( $content, 'eosite_video' ) || has_block( 'eosite-lve/video-card', $content ) ) {
			return $content;
		}

		$post_id  = (int) get_the_ID();
		$showcase = self::showcase_html( $post_id, 'both' );
		if ( '' === $showcase ) {
			return $content;
		}

		return ( 'before_content' === $placement ) ? $showcase . $content : $content . $showcase;
	}

	/**
	 * Convert standard Gutenberg core/embed YouTube & Vimeo blocks into zero-bloat facades.
	 *
	 * @param string               $block_content Rendered block HTML.
	 * @param array<string, mixed> $block         Parsed block data.
	 * @return string
	 */
	public static function filter_embed_blocks( string $block_content, array $block ): string {
		if ( is_admin() ) {
			return $block_content;
		}
		if ( ( $block['blockName'] ?? '' ) !== 'core/embed' ) {
			return $block_content;
		}

		$attrs    = isset( $block['attrs'] ) && is_array( $block['attrs'] ) ? $block['attrs'] : array();
		$provider = strtolower( (string) ( $attrs['providerNameSlug'] ?? '' ) );
		$url      = (string) ( $attrs['url'] ?? '' );

		$is_yt    = ( 'youtube' === $provider || false !== stripos( $url, 'youtube.com' ) || false !== stripos( $url, 'youtu.be' ) );
		$is_vimeo = ( 'vimeo' === $provider || false !== stripos( $url, 'vimeo.com' ) );

		if ( $is_yt && ! Eosite_Lve_Settings::get( 'auto_facade_blocks', 1 ) ) {
			return $block_content;
		}
		if ( $is_vimeo && ! Eosite_Lve_Settings::get( 'auto_facade_vimeo', 1 ) ) {
			return $block_content;
		}
		if ( ! $is_yt && ! $is_vimeo ) {
			return $block_content;
		}

		$parsed = Eosite_Lve_Inventory::parse_video( $url );
		if ( ! $parsed ) {
			return $block_content;
		}

		$slot    = ( 'short' === $parsed['format'] ) ? 'short' : 'wide';
		$post_id = (int) get_the_ID();
		$title   = $post_id > 0 ? wp_strip_all_tags( get_the_title( $post_id ) ) : __( 'Embedded video', 'eosite-video-facade' );
		return self::render_card( $parsed, $slot, $title, $post_id );
	}

	/**
	 * Backwards-compatible alias for earlier calls.
	 *
	 * @param string               $block_content Rendered block HTML.
	 * @param array<string, mixed> $block         Parsed block data.
	 * @return string
	 */
	public static function filter_youtube_embed_block( string $block_content, array $block ): string {
		return self::filter_embed_blocks( $block_content, $block );
	}

	/**
	 * Shortcode handler: [eosite_video id="" url="" post_id="" slot="both" title="" poster=""].
	 *
	 * @param array<string, string>|string $atts Shortcode attributes.
	 * @return string
	 */
	public static function shortcode_video( $atts ): string {
		$atts = shortcode_atts(
			array(
				'id'      => '',
				'url'     => '',
				'post_id' => '',
				'slot'    => 'both',
				'title'   => '',
				'poster'  => '',
			),
			is_array( $atts ) ? $atts : array(),
			'eosite_video'
		);

		$raw_video = '' !== $atts['url'] ? $atts['url'] : $atts['id'];
		if ( '' !== trim( $raw_video ) ) {
			$parsed = Eosite_Lve_Inventory::parse_video( $raw_video );
			if ( ! $parsed ) {
				return '';
			}
			$slot = in_array( $atts['slot'], array( 'wide', 'short' ), true ) ? $atts['slot'] : $parsed['format'];
			return self::render_card( $parsed, $slot, sanitize_text_field( $atts['title'] ), (int) get_the_ID(), esc_url_raw( $atts['poster'] ) );
		}

		$post_id = '' !== $atts['post_id'] ? absint( $atts['post_id'] ) : (int) get_the_ID();
		if ( $post_id <= 0 ) {
			return '';
		}
		$layout = in_array( $atts['slot'], array( 'both', 'wide', 'short' ), true ) ? $atts['slot'] : 'both';
		return self::showcase_html( $post_id, $layout );
	}

	/**
	 * Server-side render callback for the eosite-lve/video-card Gutenberg block.
	 *
	 * @param array<string, mixed> $attributes Block attributes.
	 * @return string
	 */
	public static function render_block_video_card( array $attributes ): string {
		$video_url    = isset( $attributes['videoUrl'] ) ? trim( (string) $attributes['videoUrl'] ) : '';
		$slot         = isset( $attributes['slot'] ) ? sanitize_key( (string) $attributes['slot'] ) : 'both';
		$title        = isset( $attributes['title'] ) ? sanitize_text_field( (string) $attributes['title'] ) : '';
		$poster       = isset( $attributes['posterUrl'] ) ? esc_url_raw( (string) $attributes['posterUrl'] ) : '';
		$chapters_raw = isset( $attributes['chaptersText'] ) ? (string) $attributes['chaptersText'] : '';
		$post_id      = (int) get_the_ID();

		if ( '' !== $video_url ) {
			$parsed = Eosite_Lve_Inventory::parse_video( $video_url );
			if ( ! $parsed ) {
				return '';
			}
			$card_slot = in_array( $slot, array( 'wide', 'short' ), true ) ? $slot : $parsed['format'];
			$out       = '<section class="eosite-lve-showcase eosite-lve-showcase--single">';
			$out      .= self::render_card( $parsed, $card_slot, '' !== $title ? $title : wp_strip_all_tags( get_the_title( $post_id ) ), $post_id, $poster );
			if ( '' !== trim( $chapters_raw ) && 'wide' === $card_slot ) {
				$chapters = Eosite_Lve_Inventory::parse_chapters_text( $chapters_raw );
				$out     .= self::render_chapters_bar( $post_id, $parsed, $chapters );
			}
			$out .= '</section>';
			return $out;
		}

		$layout = in_array( $slot, array( 'both', 'wide', 'short' ), true ) ? $slot : 'both';
		return $post_id > 0 ? self::showcase_html( $post_id, $layout ) : '';
	}
}
