=== EOSITE Lite Video Embed & SEO ===
Contributors: abdullahalshoyeb
Tags: youtube, lite embed, video seo, video sitemap, core web vitals
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Zero-bloat YouTube lite facade, dual 16:9 and 9:16 video cards, Key Moments Clip JSON-LD, XML video sitemap, and Gutenberg Video Card block.

== Description ==

**EOSITE Lite Video Embed & SEO** replaces heavy YouTube iframe embeds with a zero-bloat click-to-load lite facade and ships complete Video SEO tooling — built for fast Core Web Vitals and rich Google Search video indexing.

= Key Features =

* **Zero-Bloat Click-to-Load Facade** — Loads a static thumbnail and accessible play button on initial paint. Zero YouTube player JavaScript is downloaded until a visitor clicks Play.
* **Privacy-Enhanced Mode** — Uses `youtube-nocookie.com` by default so visitors are not tracked before interacting with the video.
* **Dual 16:9 & 9:16 Video Cards** — Pair a full Wide YouTube guide with a companion vertical Short in a responsive grid on any post, page, or public custom post type.
* **Auto-Facade for Gutenberg Embeds** — Automatically upgrades standard WordPress `core/embed` YouTube blocks to lite facades without editing old posts.
* **Interactive Key Moments Chapter Pills** — Define timestamps once (`00:00 Intro`) to render clickable jump-to-timestamp pills and Google Key Moments `Clip` JSON-LD.
* **VideoObject JSON-LD Schema** — Outputs valid `VideoObject` structured data (including `duration`, `uploadDate`, `thumbnailUrl`, `contentUrl`, `embedUrl`, and `hasPart` clips).
* **Dynamic `/video-sitemap.xml`** — Automatically generates a standards-compliant Google Video Sitemap ready for Search Console submission.
* **Native Gutenberg Block & Shortcode** — Insert videos anywhere with the **EOSITE Video Card** block or `[eosite_video]` shortcode, plus configurable automatic placement (`After Content`, `Before Content`, or `Manual Only`).
* **oEmbed + Optional YouTube Data API v3** — Works out of the box with zero API key using YouTube oEmbed. Add an optional API v3 key (masked server-side, never exposed to frontend JS) to fetch duration and publish dates.
* **JSON Settings Export/Import** — Migrate non-secret configuration cleanly between staging and production (API keys are automatically excluded from exports).
* **Site Health, WP-CLI & WordPress 6.9+ Abilities API** — Includes a Site Health status check, Debug Info panel, `wp eosite-lve` CLI commands, and 4 permission-checked Abilities under `eosite-video-seo`.
* **Developer Hooks** — Customize schema via `eosite_lve_video_schemas` and inject markup below cards via `eosite_lve_after_video_card`.

== External services ==

This plugin connects to YouTube services only in the following documented situations:

1. **YouTube Thumbnails (`https://i.ytimg.com`)**
   * Loaded by the visitor's browser when a video facade card is displayed to render the static video preview image.
   * No cookies or tracking scripts are loaded for thumbnails.

2. **YouTube Privacy-Enhanced Embed Player (`https://www.youtube-nocookie.com` or `https://www.youtube.com`)**
   * Loaded **only after** a visitor explicitly clicks a video facade play button or chapter jump pill.
   * Subject to Google's Privacy Policy: https://policies.google.com/privacy and YouTube Terms of Service: https://www.youtube.com/t/terms.

3. **YouTube oEmbed Endpoint (`https://www.youtube.com/oembed`)**
   * Used only on-demand in the WordPress admin editor when an editor clicks **Fetch Metadata** and no YouTube Data API v3 key is configured.
   * Sends only the video URL to retrieve title, author name, and thumbnail URL.

4. **YouTube Data API v3 (`https://www.googleapis.com/youtube/v3/videos`) — Optional**
   * Used **only** if a site administrator manually enters a YouTube Data API v3 key and clicks **Fetch Metadata** in the post editor.
   * Sends the video ID and administrator-provided API key server-side to fetch duration and publication date.

== Installation ==

1. Upload the `eosite-lite-video-embed` folder to `/wp-content/plugins/` or install the ZIP via **Plugins → Add New → Upload Plugin**.
2. Activate the plugin through the **Plugins** menu in WordPress.
3. Visit **Settings → Lite Video Embed & SEO** to select post types, placement, and optional settings.
4. Edit any post or page, enter a Wide and/or Short YouTube URL in the meta box, add optional Key Moments chapters, and save.
5. Submit `https://your-site.com/video-sitemap.xml` in Google Search Console.

== Frequently Asked Questions ==

= Do I need a YouTube API key? =
No. Facade cards, chapter jump pills, VideoObject JSON-LD, `/video-sitemap.xml`, and oEmbed metadata fetching all work with zero API key.

= Will this slow down my Largest Contentful Paint (LCP)? =
No. Standard YouTube iframes download ~1 MB of JavaScript on page load. EOSITE Lite Video Embed & SEO renders a lightweight image facade until the user clicks Play.

= Can I disable automatic placement on posts? =
Yes. Set **Card Placement** to **Manual Only** in Settings and place videos using the **EOSITE Video Card** Gutenberg block or `[eosite_video]` shortcode.

= Is my YouTube API key exposed to visitors? =
Never. It is stored server-side only, masked inside the password field in Settings, excluded from JSON exports, and never localized to frontend JavaScript.

== Screenshots ==

1. Overview & Inventory dashboard with KPIs and indexed posts table.
2. Settings panel with post types, placement, privacy mode, and masked API key input.
3. Frontend dual 16:9 Wide + 9:16 Short lite facade showcase with interactive Key Moments chapter pills.
4. Post editor meta box with one-click metadata fetch and chapter editor.
5. Sitemap, VideoObject JSON-LD schema, and developer hooks reference.

== Changelog ==

= 1.0.0 =
* Initial public release: zero-bloat YouTube lite facade, dual 16:9 & 9:16 cards, Gutenberg core/embed auto-facade, native EOSITE Video Card block, VideoObject + Key Moments Clip JSON-LD, dynamic /video-sitemap.xml, local REST play/chapter tracking, JSON settings export/import, Site Health, WP-CLI, and WordPress 6.9+ Abilities API.

== Upgrade Notice ==

= 1.0.0 =
Initial release of EOSITE Lite Video Embed & SEO.
