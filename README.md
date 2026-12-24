# EOSITE Lite Video Embed & SEO

![EOSITE Lite Video Embed & SEO Banner](.wordpress-org/banner-1544x500.png)

Zero-bloat YouTube **lite facade**, dual **16:9 Wide + 9:16 Short** video cards, interactive **Key Moments** chapter pills, **`VideoObject` + `Clip` JSON-LD**, dynamic **`/video-sitemap.xml`**, and native **Gutenberg Video Card** block — engineered by [EOSITE](https://eosite.com) for Core Web Vitals.

- **Latest Release:** `v1.0.0` ([Download ZIP](https://github.com/shoyebjhd/eosite-lite-video-embed/releases/latest/download/eosite-lite-video-embed.zip))
- **Requirements:** WordPress `6.2+` (tested up to `7.2`), PHP `7.4+`
- **License:** GPL-2.0-or-later
- **Live Suite:** [eosite.com/open-source/](https://eosite.com/open-source/)

## Highlights

- **Zero iframe JS on initial paint** — Renders a crisp static thumbnail + accessible play button; swaps in `youtube-nocookie.com` iframe only on click.
- **Auto-Facade for Gutenberg `core/embed`** — Converts existing YouTube embed blocks automatically without rewriting posts.
- **Dual 16:9 & 9:16 Showcase + Key Moments** — Pair full tutorials with companion Shorts and clickable jump-to-timestamp chapter pills.
- **Complete Video SEO** — Outputs `VideoObject` JSON-LD with Google Key Moments `Clip` parts (`hasPart`) and serves a dynamic `/video-sitemap.xml`.
- **No API key required** — Uses free YouTube oEmbed fallback; optional YouTube Data API v3 key is masked server-side (`***MASKED***`), excluded from JSON exports, and never exposed to frontend JS.
- **Modern WordPress APIs** — Site Health test & Debug Info, WP-CLI (`wp eosite-lve`), and WordPress 6.9+ Abilities API (`eosite-video-seo`).

## Usage

- **Meta Box:** Edit any enabled post/page/CPT and enter Wide/Short YouTube URLs plus chapters (`00:00 Intro`).
- **Gutenberg Block:** Search for **EOSITE Video Card** (`eosite-lve/video-card`).
- **Shortcode:** `[eosite_video]` or `[eosite_video id="VIDEO_ID" slot="wide"]`.
- **Developer Hooks:**
  - `apply_filters( 'eosite_lve_video_schemas', $schemas, $post_id )`
  - `do_action( 'eosite_lve_after_video_card', $post_id )`

## License

GPL-2.0-or-later — Copyright (c) 2026 [EOSITE (Abdullah Al Shoyeb)](https://eosite.com).
