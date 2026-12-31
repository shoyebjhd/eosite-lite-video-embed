<?php
/**
 * Standalone verification test suite for EOSITE Video Facade – Fast Embeds & Video SEO (v1.1.0).
 * Runs cleanly under plain CLI PHP (7.4 - 8.3) with minimal WordPress stubs.
 */

define( 'ABSPATH', __DIR__ . '/' );
define( 'HOUR_IN_SECONDS', 3600 );
define( 'EOSITE_LVE_VERSION', '1.1.0' );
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
define( 'EOSITE_LVE_URL', 'https://example.com/wp-content/plugins/eosite-video-facade/' );

$GLOBALS['mock_options'] = array();
$GLOBALS['mock_meta']    = array();
$GLOBALS['mock_trans']   = array();

function add_action( $h, $c, $p = 10, $a = 1 ) {}
function add_filter( $h, $c, $p = 10, $a = 1 ) {}
function add_shortcode( $t, $c ) {}
function apply_filters( $h, $v ) { return $v; }
function do_action( $h ) {}
function __( $s, $d = '' ) { return $s; }
function esc_attr( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES, 'UTF-8' ); }
function esc_html( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES, 'UTF-8' ); }
function esc_url( $s ) { return (string) $s; }
function esc_url_raw( $s ) { return (string) $s; }
function absint( $n ) { return abs( (int) $n ); }
function sanitize_key( $k ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $k ) ); }
function sanitize_text_field( $s ) { return trim( strip_tags( (string) $s ) ); }
function sanitize_textarea_field( $s ) { return trim( strip_tags( (string) $s ) ); }
function sanitize_hex_color( $c ) { return preg_match( '/^#[0-9a-fA-F]{6}$/', (string) $c ) ? $c : ''; }
function wp_strip_all_tags( $s ) { return strip_tags( (string) $s ); }
function wp_parse_url( $u ) { return parse_url( $u ); } // phpcs:ignore
function wp_parse_args( $a, $d ) { return array_merge( $d, is_array( $a ) ? $a : array() ); }
function get_option( $k, $d = false ) { return $GLOBALS['mock_options'][ $k ] ?? $d; }
function update_option( $k, $v, $a = false ) { $GLOBALS['mock_options'][ $k ] = $v; return true; }
function get_transient( $k ) { return $GLOBALS['mock_trans'][ $k ] ?? false; }
function set_transient( $k, $v, $t = 0 ) { $GLOBALS['mock_trans'][ $k ] = $v; return true; }
function delete_transient( $k ) { unset( $GLOBALS['mock_trans'][ $k ] ); return true; }
function get_post_meta( $id, $k, $single = true ) { return $GLOBALS['mock_meta'][ $id ][ $k ] ?? ''; }
function get_the_title( $id ) { return 'Sample Speed Guide'; }
function get_the_excerpt( $id ) { return 'Fast YouTube and Vimeo facade guide for WordPress.'; }
function get_the_date( $f, $id ) { return '2026-12-24T12:00:00+00:00'; }
function get_post( $id ) { return (object) array( 'ID' => $id, 'post_content' => 'Guide content' ); }
function get_post_types( $args = array(), $output = 'names' ) {
	return array(
		'post' => (object) array( 'labels' => (object) array( 'singular_name' => 'Post' ) ),
		'page' => (object) array( 'labels' => (object) array( 'singular_name' => 'Page' ) ),
	);
}
function wp_register_style() {}
function wp_register_script() {}
function wp_enqueue_style() {}
function wp_enqueue_script() {}
function wp_add_inline_style() {}
function wp_localize_script() {}
function rest_url( $p = '' ) { return 'https://example.com/wp-json/' . ltrim( $p, '/' ); }
function wp_json_encode( $d, $o = 0 ) { return json_encode( $d, $o ); }

$root = dirname( __DIR__ );
require_once $root . '/includes/class-eosite-lve-settings.php';
require_once $root . '/includes/class-eosite-lve-thumbs.php';
require_once $root . '/includes/class-eosite-lve-inventory.php';
require_once $root . '/includes/class-eosite-lve-tracker.php';
require_once $root . '/includes/class-eosite-lve-schema-sitemap.php';
require_once $root . '/includes/class-eosite-lve-frontend.php';

$pass = 0;
$fail = 0;

function check( bool $cond, string $label ) {
	global $pass, $fail;
	if ( $cond ) {
		$pass++;
		echo "PASS: {$label}\n";
	} else {
		$fail++;
		echo "FAIL: {$label}\n";
	}
}

// 1. YouTube & Vimeo URL parser tests.
$v1 = Eosite_Lve_Inventory::parse_video( 'https://www.youtube.com/watch?v=dQw4w9WgXcQ&t=1m30s' );
check( $v1 && 'youtube' === $v1['provider'] && 'dQw4w9WgXcQ' === $v1['id'] && '90' === $v1['start'] && 'wide' === $v1['format'], 'Parse YouTube watch URL with timestamp' );

$v2 = Eosite_Lve_Inventory::parse_video( 'https://youtu.be/abcDEF12345?t=45' );
check( $v2 && 'abcDEF12345' === $v2['id'] && '45' === $v2['start'], 'Parse youtu.be short URL' );

$v3 = Eosite_Lve_Inventory::parse_video( 'https://www.youtube.com/shorts/xyz789_-ABC' );
check( $v3 && 'xyz789_-ABC' === $v3['id'] && 'short' === $v3['format'], 'Parse YouTube Shorts URL' );

$v4 = Eosite_Lve_Inventory::parse_video( 'dQw4w9WgXcQ' );
check( $v4 && false !== strpos( $v4['embed_url'], 'youtube-nocookie.com' ), 'Parse raw ID uses privacy-enhanced host' );

$v5 = Eosite_Lve_Inventory::parse_video( 'https://vimeo.com/123456789#t=1m15s' );
check( $v5 && 'vimeo' === $v5['provider'] && '123456789' === $v5['id'] && '75' === $v5['start'] && false !== strpos( $v5['embed_url'], 'dnt=1' ), 'Parse Vimeo URL with DNT & timestamp' );

$v6 = Eosite_Lve_Inventory::parse_video( 'https://example.com/not-a-video' );
check( null === $v6, 'Reject unsupported URL' );

// 2. Thumbnail fallback candidate order test.
$cands = Eosite_Lve_Thumbs::get_remote_candidates( $v1 );
check( 3 === count( $cands ) && false !== strpos( $cands[0], 'maxresdefault' ) && false !== strpos( $cands[2], 'hqdefault' ), 'YouTube thumbnail fallback order maxres -> sd -> hq' );

$custom = Eosite_Lve_Thumbs::resolve_thumb_url( $v1, 'https://example.com/custom-poster.webp' );
check( 'https://example.com/custom-poster.webp' === $custom, 'Custom poster overrides remote/cache thumbnail' );

// 3. Chapters parser tests.
$chapters = Eosite_Lve_Inventory::parse_chapters_text( "02:10 Benchmarks\n00:00 Intro\n01:05:30 Deep Dive" );
check( 3 === count( $chapters ) && 0 === $chapters[0]['start'] && 130 === $chapters[1]['start'] && 3930 === $chapters[2]['start'], 'Parse & sort chapters with MM:SS and HH:MM:SS' );

// 4. ISO duration conversion tests.
check( 'PT4M15S' === Eosite_Lve_Inventory::normalize_iso_duration( '04:15' ), 'Normalize MM:SS to ISO-8601' );
check( 255 === Eosite_Lve_Inventory::iso_duration_to_seconds( 'PT4M15S' ), 'Convert ISO-8601 to seconds' );

// 5. Settings masking, secret preservation & new v1.1.0 options.
$saved = Eosite_Lve_Settings::sanitize(
	array(
		'youtube_api_key'     => 'AIzaSyFakeTestKey123',
		'placement'           => 'before_content',
		'play_button_style'   => 'glass',
		'local_thumb_cache'   => 1,
		'gdpr_notice_enabled' => 1,
		'gdpr_notice_text'    => 'External video loads on click.',
		'hero_lcp_priority'   => 1,
		'seek_to_action'      => 1,
		'player_mute'         => 1,
		'player_captions'     => 1,
		'player_rel'          => 1,
	)
);
update_option( EOSITE_LVE_OPTION, $saved );
check( 'AIzaSyFakeTestKey123' === $saved['youtube_api_key'], 'Sanitize valid API key' );
check( '***MASKED***' === Eosite_Lve_Settings::get_masked_api_key(), 'Mask saved API key for UI' );
check( 'glass' === $saved['play_button_style'] && 1 === $saved['gdpr_notice_enabled'] && 1 === $saved['hero_lcp_priority'], 'Sanitize v1.1.0 play button, GDPR & LCP options' );

$resaved = Eosite_Lve_Settings::sanitize( array( 'youtube_api_key' => '***MASKED***', 'placement' => 'manual', 'play_button_style' => 'invalid_style' ) );
check( 'AIzaSyFakeTestKey123' === $resaved['youtube_api_key'] && 'manual' === $resaved['placement'] && 'classic' === $resaved['play_button_style'], 'Preserve key on ***MASKED*** and fallback invalid button style' );

$cleared = Eosite_Lve_Settings::sanitize( array( 'youtube_api_key' => '', 'clear_youtube_api_key' => 1 ) );
check( '' === $cleared['youtube_api_key'], 'Clear saved API key when clear checkbox set' );

// 6. Restore v1.1.0 flags for schema & frontend tests.
update_option( EOSITE_LVE_OPTION, $saved );
Eosite_Lve_Settings::get_all( true );

// 7. VideoObject JSON-LD + Key Moments Clip + SeekToAction + custom poster test.
$GLOBALS['mock_meta'][42] = array(
	EOSITE_LVE_META_WIDE        => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
	EOSITE_LVE_META_SHORT       => 'https://www.youtube.com/shorts/xyz789_-ABC',
	EOSITE_LVE_META_POSTER      => 'https://example.com/custom-hero.webp',
	EOSITE_LVE_META_CHAPTERS    => "00:00 Intro\n01:30 Setup\n03:00 Results",
	EOSITE_LVE_META_DURATION    => 'PT5M00S',
	EOSITE_LVE_META_UPLOAD_DATE => '2026-12-20',
);
$schemas = Eosite_Lve_Schema_Sitemap::get_schemas_for_post( 42 );
check( 2 === count( $schemas ), 'Generate dual VideoObject schemas (Wide + Short)' );
check( 'VideoObject' === $schemas[0]['@type'] && 3 === count( $schemas[0]['hasPart'] ) && 'Clip' === $schemas[0]['hasPart'][0]['@type'], 'Include Key Moments Clip parts in Wide VideoObject' );
check( isset( $schemas[0]['potentialAction']['@type'] ) && 'SeekToAction' === $schemas[0]['potentialAction']['@type'], 'Include SeekToAction potentialAction in Wide VideoObject' );
check( 'https://example.com/custom-hero.webp' === $schemas[0]['thumbnailUrl'][0], 'Use custom poster as primary schema thumbnailUrl' );
check( 90 === $schemas[0]['hasPart'][0]['endOffset'], 'Compute contiguous Clip endOffset' );

// 8. Frontend facade HTML tests (zero iframe, GDPR notice, glass button, fetchpriority="high", custom poster).
$html = Eosite_Lve_Frontend::showcase_html( 42, 'both' );
check( false !== strpos( $html, 'eosite-lve-showcase--dual' ) && false === strpos( $html, '<iframe' ), 'Dual showcase renders zero iframes on initial paint' );
check( false !== strpos( $html, 'eosite-lve-chapter-pill' ), 'Showcase includes interactive chapter pills' );
check( false !== strpos( $html, 'eosite-lve-play--glass' ), 'Render glass play button style' );
check( false !== strpos( $html, 'External video loads on click.' ), 'Render GDPR consent notice bar' );
check( false !== strpos( $html, 'fetchpriority="high"' ), 'Apply fetchpriority="high" to first LCP facade card' );
check( false !== strpos( $html, 'custom-hero.webp' ), 'Render custom poster image on facade card' );
check( false !== strpos( $html, 'data-provider="youtube"' ), 'Include data-provider for hover preconnect' );

echo "\nSummary: {$pass} passed, {$fail} failed\n";
exit( $fail > 0 ? 1 : 0 );
