=== EOSITE Video Facade – Fast Embeds & Video SEO ===
Contributors: abdullahalshoyeb
Tags: youtube, video facade, video seo, video sitemap, core web vitals
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Zero-bloat YouTube & Vimeo facades, GDPR local thumbnail cache, custom posters, Key Moments & SeekToAction JSON-LD, and XML video sitemap.

== Description ==

**EOSITE Video Facade – Fast Embeds & Video SEO** replaces heavy YouTube and Vimeo iframes with instant, click-to-load facades — saving **~1 MB of third-party JavaScript per video** on initial paint — while shipping complete, free Video SEO tooling (`VideoObject`, Key Moments `Clip`, `SeekToAction`, and `/video-sitemap.xml`) with zero subscriptions or paywalls.

= Why Choose EOSITE Video Facade? =

* **~1 MB Less JS & Better Core Web Vitals (LCP / INP / TBT):** Zero YouTube or Vimeo player scripts load until a visitor clicks Play.
* **GDPR-Ready Local Thumbnail Caching:** Automatically caches video thumbnails inside `wp-content/uploads/eosite-video-facade/thumbs/` with smart YouTube resolution fallback (`maxresdefault` → `sddefault` → `hqdefault`) so zero requests hit Google or Vimeo before click and videos never show grey 404 placeholders.
* **Replaces Paid Video SEO Add-ons:** Includes `VideoObject` JSON-LD, Google Key Moments `Clip` schema, `SeekToAction` `potentialAction`, and a dynamic `/video-sitemap.xml` — completely free.
* **YouTube + Vimeo Support:** Works seamlessly with standard YouTube videos, YouTube Shorts (9:16), live streams, `youtu.be` links, and Vimeo (`dnt=1` privacy mode).

= Complete Feature Suite =

* **Zero-Bloat Click-to-Load Facades** — Accessible button facade for both YouTube (`youtube-nocookie.com`) and Vimeo (`dnt=1`).
* **Hover & Focus Preconnect** — Injects `<link rel="preconnect">` on `pointerenter`/`focusin` so playback starts instantaneously on click with zero initial-paint overhead.
* **Local Thumbnail Cache & One-Click Purge** — Stores valid thumbnails locally in `wp-content/uploads/` with automatic fallback from `maxresdefault.jpg` → `sddefault.jpg` → `hqdefault.jpg`. Includes a Settings purge button and `wp eosite-lve purge_thumbs` CLI command.
* **Custom Poster Image Override** — Upload or paste any custom WebP/AVIF/JPG poster image per post, shortcode (`poster="..."`), or Gutenberg block.
* **Hero LCP Priority Option** — Optional eager loading + `fetchpriority="high"` on the first facade card per page for above-the-fold videos.
* **Dual 16:9 & 9:16 Video Cards** — Pair a full Wide video guide with a companion vertical YouTube Short in a responsive grid.
* **Auto-Facade for Gutenberg Embeds** — Automatically converts existing `core/embed` YouTube and Vimeo blocks into fast facades without editing old posts (toggleable independently).
* **4 Play Button Styles + Custom Accent Color** — Choose Classic Rounded, Minimal Frosted Glass Circle, Accent Play Pill, or Clean Outline Ring.
* **Player Controls & GDPR Consent Notice** — Configure `rel=0` (same-channel related videos), auto-mute, loop, closed captions (`cc_load_policy=1`), and an optional 1-line consent notice bar before loading external players.
* **Interactive Key Moments Chapter Pills** — Define timestamps once (`00:00 Intro`) to render clickable jump-to-timestamp pills and Google Key Moments `Clip` JSON-LD.
* **VideoObject + SeekToAction JSON-LD** — Full structured data including `duration`, `uploadDate`, `thumbnailUrl`, `contentUrl`, `embedUrl`, `hasPart` clips, and `potentialAction` (`SeekToAction`).
* **Dynamic `/video-sitemap.xml`** — Ready to submit directly in Google Search Console.
* **Native Gutenberg Block & Shortcode** — Insert anywhere with the **EOSITE Video Card** block or `[eosite_video url="" poster="" slot="wide|short|both"]`.
* **oEmbed + Optional YouTube Data API v3** — Zero API key required for YouTube or Vimeo oEmbed. Optional masked API v3 key fetches YouTube duration and upload dates server-side (never exposed to frontend JS).
* **JSON Settings Export/Import** — Migrate non-secret config cleanly between staging and production.
* **Site Health, WP-CLI & WordPress 6.9+ Abilities API** — Full operational tooling for developers and agencies.
* **Developer Hooks** — `eosite_lve_video_schemas` filter and `eosite_lve_after_video_card` action.

== External services ==

This plugin connects to external video services only in the following documented situations:

1. **YouTube Thumbnails (`https://i.ytimg.com`)**
   * When **Local Thumbnail Caching** is enabled (default), your WordPress server downloads the thumbnail once and serves it locally to visitors so visitors' browsers make zero requests to Google before clicking Play.
   * When Local Thumbnail Caching is disabled, the visitor's browser loads the static thumbnail from `i.ytimg.com`.

2. **YouTube Privacy-Enhanced Embed Player (`https://www.youtube-nocookie.com` or `https://www.youtube.com`)**
   * Loaded **only after** a visitor explicitly clicks a facade play button or chapter jump pill.
   * Subject to Google's Privacy Policy: https://policies.google.com/privacy and YouTube Terms of Service: https://www.youtube.com/t/terms.

3. **Vimeo oEmbed & Player (`https://vimeo.com/api/oembed.json` and `https://player.vimeo.com`)**
   * `vimeo.com/api/oembed.json` is queried server-side when fetching Vimeo metadata or caching a Vimeo thumbnail locally.
   * `player.vimeo.com` (with `dnt=1`) is loaded **only after** a visitor explicitly clicks a Vimeo facade play button.
   * Subject to Vimeo's Privacy Policy: https://vimeo.com/privacy.

4. **YouTube oEmbed Endpoint (`https://www.youtube.com/oembed`)**
   * Used only on-demand in the WordPress admin editor when clicking **Fetch Metadata** without an API v3 key.

5. **YouTube Data API v3 (`https://www.googleapis.com/youtube/v3/videos`) — Optional**
   * Used **only** if a site administrator manually enters a YouTube Data API v3 key and clicks **Fetch Metadata** in the post editor.

== Installation ==

1. Upload the `eosite-video-facade` folder to `/wp-content/plugins/` or install the ZIP via **Plugins → Add New → Upload Plugin**.
2. Activate the plugin through the **Plugins** menu in WordPress.
3. Visit **Settings → Video Facade & SEO** to configure placement, local thumbnail caching, play button style, player behavior, and optional GDPR notice.
4. Edit any post or page, enter a Wide (YouTube or Vimeo) and/or Short URL plus optional custom poster and Key Moments chapters, and save.
5. Submit `https://your-site.com/video-sitemap.xml` in Google Search Console.

== Frequently Asked Questions ==

= Do I need a YouTube or Vimeo API key? =
No. Facades, local thumbnail caching, custom posters, Key Moments chapters, `VideoObject` + `SeekToAction` JSON-LD, `/video-sitemap.xml`, and oEmbed metadata fetching for both YouTube and Vimeo all work with zero API key.

= Does this replace Yoast Video SEO or Rank Math Video Sitemap? =
For YouTube and Vimeo embeds, yes. EOSITE Video Facade generates standards-compliant `VideoObject` JSON-LD, Key Moments `Clip` schema, `SeekToAction`, and `/video-sitemap.xml` completely free with no annual subscription.

= Is EOSITE Video Facade GDPR friendly? =
Yes. With **Local Thumbnail Caching** enabled (default), thumbnails are served from your own `wp-content/uploads/` directory, YouTube defaults to `youtube-nocookie.com`, Vimeo defaults to `dnt=1`, zero external player scripts load until click, and you can enable the optional 1-line consent notice bar.

= Will it improve my PageSpeed Insights and Core Web Vitals (LCP/INP)? =
Yes. Standard YouTube and Vimeo iframes download roughly 800 KB–1 MB of JavaScript before interaction. Replacing them with a static cached facade dramatically reduces main-thread blocking time and speeds up LCP. You can also toggle **Hero LCP Priority** for above-the-fold videos.

= Does it support YouTube Shorts (9:16 vertical videos)? =
Yes. Add a Shorts URL in the **Short Video URL / ID (9:16)** field to display it alongside a 16:9 guide in a responsive dual card layout, or use it standalone.

= What happens if a YouTube video has no maxresdefault.jpg thumbnail? =
The local thumbnail cache automatically checks `maxresdefault.jpg` → `sddefault.jpg` → `hqdefault.jpg` and validates file size and content-type so videos never show a broken 404 grey placeholder.

= Can I use my own custom WebP or AVIF thumbnail image? =
Yes. Paste a custom poster URL into the post editor meta box, the `poster="..."` shortcode attribute, or the Gutenberg **EOSITE Video Card** block settings.

= Is my YouTube API key exposed to visitors? =
Never. It is stored server-side only, masked inside the password field in Settings, excluded from JSON exports, and never localized to frontend JavaScript.

== Screenshots ==

1. Overview & Inventory dashboard with KPIs and indexed posts table.
2. Settings panel with local thumbnail caching, Vimeo/YouTube auto-facade, play button styles, player options, GDPR notice, and masked API key input.
3. Frontend dual 16:9 Wide + 9:16 Short facade showcase with interactive Key Moments chapter pills.
4. Post editor meta box with YouTube/Vimeo metadata fetch, custom poster override, and chapter editor.
5. Sitemap, VideoObject & SeekToAction JSON-LD schema, WP-CLI, and developer hooks reference.

== Changelog ==

= 1.1.0 =
* Renamed plugin from EOSITE Lite Video Embed to **EOSITE Video Facade – Fast Embeds & Video SEO** (`eosite-video-facade`) for clearer brand positioning and zero trademark ambiguity.
* Added GDPR-ready **local thumbnail caching** in `wp-content/uploads/eosite-video-facade/thumbs/` with automatic `maxresdefault` → `sddefault` → `hqdefault` fallback and one-click purge (`wp eosite-lve purge_thumbs`).
* Added **Vimeo facade support** (`vimeo.com` / `player.vimeo.com` with `dnt=1`), Vimeo oEmbed metadata fetching, Gutenberg Vimeo block auto-facade, and Vimeo VideoObject/sitemap output.
* Added **custom poster image override** (post meta, shortcode `poster` attribute, and Gutenberg block attribute).
* Added **hover/focus `<link rel="preconnect">`** warming for instant playback start on click.
* Added **4 play button styles** (Classic, Frosted Glass Circle, Accent Play Pill, Clean Outline Ring), **player controls** (`rel=0`, mute, loop, closed captions), **optional GDPR consent notice bar**, and **Hero LCP `fetchpriority="high"` toggle**.
* Added Google **`SeekToAction` (`potentialAction`)** to Wide `VideoObject` JSON-LD schema.
* Expanded `readme.txt` SEO documentation, External Services disclosures, and FAQs.

= 1.0.0 =
* Initial release: YouTube facade, dual 16:9 & 9:16 cards, Gutenberg core/embed auto-facade, native EOSITE Video Card block, VideoObject + Key Moments Clip JSON-LD, dynamic /video-sitemap.xml, local REST play/chapter tracking, JSON settings export/import, Site Health, WP-CLI, and WordPress 6.9+ Abilities API.

== Upgrade Notice ==

= 1.1.0 =
Major upgrade: renames plugin to EOSITE Video Facade, adds GDPR local thumbnail caching with fallback, Vimeo support, custom posters, hover preconnect, 4 play button styles, player options, and SeekToAction schema.
