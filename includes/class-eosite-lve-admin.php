<?php
/**
 * Admin settings screen, editor meta box, AJAX metadata fetcher, and dashboard widget.
 *
 * @package Eosite_Lve
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Eosite_Lve_Admin {

	/**
	 * Register admin hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'register_menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_action( 'add_meta_boxes', array( __CLASS__, 'register_meta_boxes' ) );
		add_action( 'save_post', array( __CLASS__, 'save_meta_box' ) );
		add_action( 'wp_ajax_eosite_lve_fetch_meta', array( __CLASS__, 'ajax_fetch_metadata' ) );
		add_action( 'wp_dashboard_setup', array( __CLASS__, 'register_dashboard_widget' ) );
		add_action( 'admin_post_eosite_lve_flush_cache', array( __CLASS__, 'handle_flush_cache' ) );
	}

	/**
	 * Add Settings -> Lite Video Embed & SEO page.
	 */
	public static function register_menu() {
		add_options_page(
			__( 'EOSITE Lite Video Embed & SEO', 'eosite-lite-video-embed' ),
			__( 'Lite Video Embed & SEO', 'eosite-lite-video-embed' ),
			'manage_options',
			'eosite-lite-video-embed',
			array( __CLASS__, 'render_page' )
		);
	}

	/**
	 * Enqueue admin stylesheet & script only on plugin settings and post edit screens.
	 *
	 * @param string $hook Current admin screen hook.
	 */
	public static function enqueue_assets( string $hook ) {
		$allowed = array( 'settings_page_eosite-lite-video-embed', 'post.php', 'post-new.php' );
		if ( ! in_array( $hook, $allowed, true ) ) {
			return;
		}
		wp_enqueue_style( 'eosite-lve-admin', EOSITE_LVE_URL . 'assets/admin.css', array(), EOSITE_LVE_VERSION );
		wp_enqueue_script( 'eosite-lve-admin', EOSITE_LVE_URL . 'assets/admin.js', array(), EOSITE_LVE_VERSION, true );
		wp_localize_script(
			'eosite-lve-admin',
			'eositeLveAdmin',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'eosite_lve_fetch_meta' ),
				'strings' => array(
					'fetching' => __( 'Fetching metadata...', 'eosite-lite-video-embed' ),
					'success'  => __( 'Metadata loaded.', 'eosite-lite-video-embed' ),
					'error'    => __( 'Could not fetch metadata. Check URL.', 'eosite-lite-video-embed' ),
					'emptyUrl' => __( 'Enter a YouTube Wide URL first.', 'eosite-lite-video-embed' ),
				),
			)
		);
	}

	/**
	 * Register editor meta box on enabled post types.
	 */
	public static function register_meta_boxes() {
		foreach ( Eosite_Lve_Settings::get_post_types() as $pt ) {
			add_meta_box(
				'eosite_lve_video_meta',
				__( 'EOSITE Lite Video Embed & SEO', 'eosite-lite-video-embed' ),
				array( __CLASS__, 'render_meta_box' ),
				$pt,
				'normal',
				'default'
			);
		}
	}

	/**
	 * Render post editor meta box.
	 *
	 * @param WP_Post $post Current post.
	 */
	public static function render_meta_box( WP_Post $post ) {
		wp_nonce_field( 'eosite_lve_save_meta', 'eosite_lve_meta_nonce' );
		$wide        = (string) get_post_meta( $post->ID, EOSITE_LVE_META_WIDE, true );
		$short       = (string) get_post_meta( $post->ID, EOSITE_LVE_META_SHORT, true );
		$chapters    = (string) get_post_meta( $post->ID, EOSITE_LVE_META_CHAPTERS, true );
		$duration    = (string) get_post_meta( $post->ID, EOSITE_LVE_META_DURATION, true );
		$upload_date = (string) get_post_meta( $post->ID, EOSITE_LVE_META_UPLOAD_DATE, true );
		$plays       = absint( get_post_meta( $post->ID, EOSITE_LVE_META_PLAYS, true ) );
		$jumps       = absint( get_post_meta( $post->ID, EOSITE_LVE_META_CHAPTER_JUMPS, true ) );
		?>
		<div class="eosite-lve-metabox">
			<div class="eosite-lve-field-row">
				<label for="eosite_lve_wide"><?php esc_html_e( 'Wide Video URL / ID (16:9)', 'eosite-lite-video-embed' ); ?></label>
				<div class="eosite-lve-inline">
					<input type="text" id="eosite_lve_wide" name="eosite_lve_wide" value="<?php echo esc_attr( $wide ); ?>" class="large-text" placeholder="https://www.youtube.com/watch?v=..." />
					<button type="button" class="button" id="eosite-lve-fetch-btn"><?php esc_html_e( 'Fetch Metadata', 'eosite-lite-video-embed' ); ?></button>
				</div>
				<span id="eosite-lve-fetch-status" class="description" aria-live="polite"></span>
			</div>
			<div class="eosite-lve-field-row">
				<label for="eosite_lve_short"><?php esc_html_e( 'Short Video URL / ID (9:16)', 'eosite-lite-video-embed' ); ?></label>
				<input type="text" id="eosite_lve_short" name="eosite_lve_short" value="<?php echo esc_attr( $short ); ?>" class="large-text" placeholder="https://www.youtube.com/shorts/..." />
			</div>
			<div class="eosite-lve-field-grid">
				<div class="eosite-lve-field-row">
					<label for="eosite_lve_duration"><?php esc_html_e( 'Duration (MM:SS or PT#M#S)', 'eosite-lite-video-embed' ); ?></label>
					<input type="text" id="eosite_lve_duration" name="eosite_lve_duration" value="<?php echo esc_attr( $duration ); ?>" class="regular-text" placeholder="PT6M30S" />
				</div>
				<div class="eosite-lve-field-row">
					<label for="eosite_lve_upload_date"><?php esc_html_e( 'Upload Date (YYYY-MM-DD)', 'eosite-lite-video-embed' ); ?></label>
					<input type="text" id="eosite_lve_upload_date" name="eosite_lve_upload_date" value="<?php echo esc_attr( $upload_date ); ?>" class="regular-text" placeholder="2026-12-24" />
				</div>
			</div>
			<div class="eosite-lve-field-row">
				<label for="eosite_lve_chapters"><?php esc_html_e( 'Key Moments / Chapters (one per line: MM:SS Label)', 'eosite-lite-video-embed' ); ?></label>
				<textarea id="eosite_lve_chapters" name="eosite_lve_chapters" rows="4" class="large-text" placeholder="00:00 Overview&#10;01:15 Architecture Walkthrough&#10;03:40 Live Benchmark"></textarea>
			</div>
			<p class="description">
				<?php
				printf(
					/* translators: 1: play count, 2: chapter jump count */
					esc_html__( 'Telemetry: %1$d plays, %2$d chapter jumps. Shortcode: [eosite_video] or use the EOSITE Video Card Gutenberg block.', 'eosite-lite-video-embed' ),
					$plays,
					$jumps
				);
				?>
			</p>
			<?php if ( '' !== $chapters ) : ?>
				<script type="text/plain" id="eosite-lve-chapters-seed" data-chapters="<?php echo esc_attr( $chapters ); ?>"></script>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Persist editor meta box fields.
	 *
	 * @param int $post_id Post ID.
	 */
	public static function save_meta_box( int $post_id ) {
		if ( ! isset( $_POST['eosite_lve_meta_nonce'] ) ) {
			return;
		}
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['eosite_lve_meta_nonce'] ) ), 'eosite_lve_save_meta' ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$fields = array(
			'eosite_lve_wide'        => EOSITE_LVE_META_WIDE,
			'eosite_lve_short'       => EOSITE_LVE_META_SHORT,
			'eosite_lve_duration'    => EOSITE_LVE_META_DURATION,
			'eosite_lve_upload_date' => EOSITE_LVE_META_UPLOAD_DATE,
		);
		foreach ( $fields as $post_key => $meta_key ) {
			if ( isset( $_POST[ $post_key ] ) ) {
				$val = sanitize_text_field( wp_unslash( $_POST[ $post_key ] ) );
				if ( EOSITE_LVE_META_DURATION === $meta_key ) {
					$val = Eosite_Lve_Inventory::normalize_iso_duration( $val );
				}
				update_post_meta( $post_id, $meta_key, $val );
			}
		}
		if ( isset( $_POST['eosite_lve_chapters'] ) ) {
			update_post_meta( $post_id, EOSITE_LVE_META_CHAPTERS, sanitize_textarea_field( wp_unslash( $_POST['eosite_lve_chapters'] ) ) );
		}
		Eosite_Lve_Inventory::flush_cache();
	}

	/**
	 * AJAX handler for Fetch Metadata button in the post editor.
	 */
	public static function ajax_fetch_metadata() {
		check_ajax_referer( 'eosite_lve_fetch_meta', 'nonce' );
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'eosite-lite-video-embed' ) ), 403 );
		}

		$url = isset( $_POST['url'] ) ? sanitize_text_field( wp_unslash( $_POST['url'] ) ) : '';
		$res = Eosite_Lve_Inventory::fetch_youtube_metadata( $url );
		if ( is_wp_error( $res ) ) {
			wp_send_json_error( array( 'message' => $res->get_error_message() ), 400 );
		}
		wp_send_json_success( $res );
	}

	/**
	 * Register compact Dashboard widget.
	 */
	public static function register_dashboard_widget() {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return;
		}
		wp_add_dashboard_widget(
			'eosite_lve_dashboard_widget',
			__( 'EOSITE Video SEO Summary', 'eosite-lite-video-embed' ),
			array( __CLASS__, 'render_dashboard_widget' )
		);
	}

	/**
	 * Render Dashboard widget.
	 */
	public static function render_dashboard_widget() {
		$inv = Eosite_Lve_Inventory::collect_all( false );
		?>
		<div class="eosite-lve-dash-grid" style="display:grid;grid-template-columns:repeat(3,1fr);gap:8px;text-align:center;font-variant-numeric:tabular-nums;">
			<div style="padding:10px;border:1px solid #dcdcde;border-radius:6px;">
				<strong style="font-size:20px;display:block;"><?php echo absint( $inv['total_posts'] ); ?></strong>
				<span style="color:#646970;font-size:12px;"><?php esc_html_e( 'Posts', 'eosite-lite-video-embed' ); ?></span>
			</div>
			<div style="padding:10px;border:1px solid #dcdcde;border-radius:6px;">
				<strong style="font-size:20px;display:block;"><?php echo absint( $inv['total_chapters'] ); ?></strong>
				<span style="color:#646970;font-size:12px;"><?php esc_html_e( 'Chapters', 'eosite-lite-video-embed' ); ?></span>
			</div>
			<div style="padding:10px;border:1px solid #dcdcde;border-radius:6px;">
				<strong style="font-size:20px;display:block;"><?php echo absint( $inv['total_plays'] ); ?></strong>
				<span style="color:#646970;font-size:12px;"><?php esc_html_e( 'Plays', 'eosite-lite-video-embed' ); ?></span>
			</div>
		</div>
		<p style="margin-bottom:0;">
			<a href="<?php echo esc_url( admin_url( 'options-general.php?page=eosite-lite-video-embed' ) ); ?>"><?php esc_html_e( 'Manage videos & sitemap →', 'eosite-lite-video-embed' ); ?></a>
		</p>
		<?php
	}

	/**
	 * Handle manual cache flush form POST.
	 */
	public static function handle_flush_cache() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Unauthorized.', 'eosite-lite-video-embed' ) );
		}
		check_admin_referer( 'eosite_lve_flush_cache' );
		Eosite_Lve_Inventory::flush_cache();
		wp_safe_redirect( admin_url( 'options-general.php?page=eosite-lite-video-embed&eosite_lve_notice=cache_flushed' ) );
		exit;
	}

	/**
	 * Render Settings admin page with accessible ARIA tabs.
	 */
	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$active_tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'overview';
		if ( ! in_array( $active_tab, array( 'overview', 'settings', 'schema', 'import-export' ), true ) ) {
			$active_tab = 'overview';
		}

		$settings   = Eosite_Lve_Settings::get_all();
		$inventory  = Eosite_Lve_Inventory::collect_all( false );
		$notice_key = isset( $_GET['eosite_lve_notice'] ) ? sanitize_key( wp_unslash( $_GET['eosite_lve_notice'] ) ) : '';
		?>
		<div class="wrap eosite-lve-wrap">
			<header class="eosite-lve-header">
				<div>
					<h1><?php esc_html_e( 'EOSITE Lite Video Embed & SEO', 'eosite-lite-video-embed' ); ?> <span class="eosite-lve-version">v<?php echo esc_html( EOSITE_LVE_VERSION ); ?></span></h1>
					<p class="eosite-lve-subtitle"><?php esc_html_e( 'Zero-bloat YouTube lite facade, dual 16:9 & 9:16 cards, Key Moments Clip JSON-LD, and XML video sitemap.', 'eosite-lite-video-embed' ); ?></p>
				</div>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="eosite_lve_flush_cache" />
					<?php wp_nonce_field( 'eosite_lve_flush_cache' ); ?>
					<button type="submit" class="button button-secondary"><?php esc_html_e( 'Refresh Inventory Cache', 'eosite-lite-video-embed' ); ?></button>
				</form>
			</header>

			<?php if ( 'cache_flushed' === $notice_key ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Video inventory cache flushed.', 'eosite-lite-video-embed' ); ?></p></div>
			<?php elseif ( 'import_ok' === $notice_key ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Settings imported successfully (existing API key preserved).', 'eosite-lite-video-embed' ); ?></p></div>
			<?php elseif ( 'import_invalid' === $notice_key || 'import_missing' === $notice_key ) : ?>
				<div class="notice notice-error is-dismissible"><p><?php esc_html_e( 'Please upload a valid EOSITE Lite Video Embed settings JSON file.', 'eosite-lite-video-embed' ); ?></p></div>
			<?php endif; ?>

			<div class="eosite-lve-tabs" role="tablist" aria-label="<?php esc_attr_e( 'Plugin sections', 'eosite-lite-video-embed' ); ?>">
				<?php
				$tabs = array(
					'overview'      => __( 'Overview & Inventory', 'eosite-lite-video-embed' ),
					'settings'      => __( 'Settings', 'eosite-lite-video-embed' ),
					'schema'        => __( 'Sitemap & Schema', 'eosite-lite-video-embed' ),
					'import-export' => __( 'Import / Export', 'eosite-lite-video-embed' ),
				);
				foreach ( $tabs as $slug => $label ) :
					$selected = ( $active_tab === $slug );
					?>
					<button
						type="button"
						role="tab"
						id="tab-<?php echo esc_attr( $slug ); ?>"
						aria-controls="panel-<?php echo esc_attr( $slug ); ?>"
						aria-selected="<?php echo $selected ? 'true' : 'false'; ?>"
						tabindex="<?php echo $selected ? '0' : '-1'; ?>"
						class="eosite-lve-tab<?php echo $selected ? ' is-active' : ''; ?>"
						data-tab="<?php echo esc_attr( $slug ); ?>"
					><?php echo esc_html( $label ); ?></button>
				<?php endforeach; ?>
			</div>

			<section id="panel-overview" role="tabpanel" aria-labelledby="tab-overview" class="eosite-lve-panel<?php echo 'overview' === $active_tab ? '' : ' is-hidden'; ?>">
				<div class="eosite-lve-kpi-grid">
					<div class="eosite-lve-kpi"><span><?php esc_html_e( 'Indexed Posts', 'eosite-lite-video-embed' ); ?></span><strong><?php echo absint( $inventory['total_posts'] ); ?></strong></div>
					<div class="eosite-lve-kpi"><span><?php esc_html_e( 'Wide (16:9)', 'eosite-lite-video-embed' ); ?></span><strong><?php echo absint( $inventory['total_wide'] ); ?></strong></div>
					<div class="eosite-lve-kpi"><span><?php esc_html_e( 'Shorts (9:16)', 'eosite-lite-video-embed' ); ?></span><strong><?php echo absint( $inventory['total_short'] ); ?></strong></div>
					<div class="eosite-lve-kpi"><span><?php esc_html_e( 'Key Moments', 'eosite-lite-video-embed' ); ?></span><strong><?php echo absint( $inventory['total_chapters'] ); ?></strong></div>
					<div class="eosite-lve-kpi"><span><?php esc_html_e( 'Facade Plays', 'eosite-lite-video-embed' ); ?></span><strong><?php echo absint( $inventory['total_plays'] ); ?></strong></div>
					<div class="eosite-lve-kpi"><span><?php esc_html_e( 'Chapter Jumps', 'eosite-lite-video-embed' ); ?></span><strong><?php echo absint( $inventory['total_jumps'] ); ?></strong></div>
				</div>

				<table class="widefat striped eosite-lve-table">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Post / Page', 'eosite-lite-video-embed' ); ?></th>
							<th><?php esc_html_e( 'Type', 'eosite-lite-video-embed' ); ?></th>
							<th><?php esc_html_e( 'Wide ID', 'eosite-lite-video-embed' ); ?></th>
							<th><?php esc_html_e( 'Short ID', 'eosite-lite-video-embed' ); ?></th>
							<th><?php esc_html_e( 'Chapters', 'eosite-lite-video-embed' ); ?></th>
							<th><?php esc_html_e( 'Plays / Jumps', 'eosite-lite-video-embed' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php if ( empty( $inventory['items'] ) ) : ?>
							<tr><td colspan="6"><?php esc_html_e( 'No posts have EOSITE video metadata yet. Edit any post or page to add a Wide or Short YouTube URL.', 'eosite-lite-video-embed' ); ?></td></tr>
						<?php else : ?>
							<?php foreach ( $inventory['items'] as $row ) : ?>
								<tr>
									<td><a href="<?php echo esc_url( (string) ( $row['edit_link'] ?? $row['permalink'] ) ); ?>"><strong><?php echo esc_html( (string) $row['title'] ); ?></strong></a></td>
									<td><code><?php echo esc_html( (string) $row['post_type'] ); ?></code></td>
									<td><?php echo ! empty( $row['wide']['id'] ) ? '<code>' . esc_html( (string) $row['wide']['id'] ) . '</code>' : '&mdash;'; ?></td>
									<td><?php echo ! empty( $row['short']['id'] ) ? '<code>' . esc_html( (string) $row['short']['id'] ) . '</code>' : '&mdash;'; ?></td>
									<td><?php echo absint( count( (array) $row['chapters'] ) ); ?></td>
									<td class="eosite-lve-num"><?php echo absint( $row['plays'] ); ?> / <?php echo absint( $row['chapter_jumps'] ); ?></td>
								</tr>
							<?php endforeach; ?>
						<?php endif; ?>
					</tbody>
				</table>
			</section>

			<section id="panel-settings" role="tabpanel" aria-labelledby="tab-settings" class="eosite-lve-panel<?php echo 'settings' === $active_tab ? '' : ' is-hidden'; ?>">
				<form method="post" action="options.php" class="eosite-lve-form">
					<?php settings_fields( 'eosite_lve_settings_group' ); ?>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><?php esc_html_e( 'Enabled Post Types', 'eosite-lite-video-embed' ); ?></th>
							<td>
								<?php foreach ( Eosite_Lve_Settings::get_selectable_post_types() as $pt_slug => $pt_obj ) : ?>
									<label style="display:inline-block;margin-right:16px;margin-bottom:6px;">
										<input type="checkbox" name="<?php echo esc_attr( EOSITE_LVE_OPTION ); ?>[post_types][]" value="<?php echo esc_attr( $pt_slug ); ?>" <?php checked( in_array( $pt_slug, (array) $settings['post_types'], true ) ); ?> />
										<?php echo esc_html( $pt_obj->labels->singular_name ); ?> <code>(<?php echo esc_html( $pt_slug ); ?>)</code>
									</label>
								<?php endforeach; ?>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="eosite-lve-placement"><?php esc_html_e( 'Card Placement', 'eosite-lite-video-embed' ); ?></label></th>
							<td>
								<select id="eosite-lve-placement" name="<?php echo esc_attr( EOSITE_LVE_OPTION ); ?>[placement]">
									<option value="after_content" <?php selected( $settings['placement'], 'after_content' ); ?>><?php esc_html_e( 'After Content (automatic)', 'eosite-lite-video-embed' ); ?></option>
									<option value="before_content" <?php selected( $settings['placement'], 'before_content' ); ?>><?php esc_html_e( 'Before Content (automatic)', 'eosite-lite-video-embed' ); ?></option>
									<option value="manual" <?php selected( $settings['placement'], 'manual' ); ?>><?php esc_html_e( 'Manual Only (Shortcode / Gutenberg Block)', 'eosite-lite-video-embed' ); ?></option>
								</select>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Performance & SEO Modules', 'eosite-lite-video-embed' ); ?></th>
							<td>
								<label class="eosite-lve-check"><input type="checkbox" name="<?php echo esc_attr( EOSITE_LVE_OPTION ); ?>[auto_facade_blocks]" value="1" <?php checked( ! empty( $settings['auto_facade_blocks'] ) ); ?> /> <?php esc_html_e( 'Auto-convert Gutenberg core/embed YouTube blocks into lite facades', 'eosite-lite-video-embed' ); ?></label>
								<label class="eosite-lve-check"><input type="checkbox" name="<?php echo esc_attr( EOSITE_LVE_OPTION ); ?>[privacy_enhanced]" value="1" <?php checked( ! empty( $settings['privacy_enhanced'] ) ); ?> /> <?php esc_html_e( 'Use privacy-enhanced youtube-nocookie.com domain', 'eosite-lite-video-embed' ); ?></label>
								<label class="eosite-lve-check"><input type="checkbox" name="<?php echo esc_attr( EOSITE_LVE_OPTION ); ?>[enable_schema]" value="1" <?php checked( ! empty( $settings['enable_schema'] ) ); ?> /> <?php esc_html_e( 'Output VideoObject & Key Moments Clip JSON-LD schema', 'eosite-lite-video-embed' ); ?></label>
								<label class="eosite-lve-check"><input type="checkbox" name="<?php echo esc_attr( EOSITE_LVE_OPTION ); ?>[enable_sitemap]" value="1" <?php checked( ! empty( $settings['enable_sitemap'] ) ); ?> /> <?php esc_html_e( 'Serve dynamic /video-sitemap.xml', 'eosite-lite-video-embed' ); ?></label>
								<label class="eosite-lve-check"><input type="checkbox" name="<?php echo esc_attr( EOSITE_LVE_OPTION ); ?>[enable_tracking]" value="1" <?php checked( ! empty( $settings['enable_tracking'] ) ); ?> /> <?php esc_html_e( 'Track local play & chapter-jump counts via REST API', 'eosite-lite-video-embed' ); ?></label>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="eosite-lve-api-key"><?php esc_html_e( 'YouTube Data API v3 Key (Optional)', 'eosite-lite-video-embed' ); ?></label></th>
							<td>
								<input type="password" id="eosite-lve-api-key" name="<?php echo esc_attr( EOSITE_LVE_OPTION ); ?>[youtube_api_key]" value="<?php echo esc_attr( Eosite_Lve_Settings::get_masked_api_key() ); ?>" class="regular-text" autocomplete="new-password" />
								<?php if ( Eosite_Lve_Settings::has_api_key() ) : ?>
									<label style="margin-left:10px;"><input type="checkbox" name="<?php echo esc_attr( EOSITE_LVE_OPTION ); ?>[clear_youtube_api_key]" value="1" /> <?php esc_html_e( 'Clear saved key', 'eosite-lite-video-embed' ); ?></label>
								<?php endif; ?>
								<p class="description"><?php esc_html_e( 'Optional. Enables duration & upload date fetch in the editor. Stored server-side only (never exposed to frontend JS). Leave blank to use free YouTube oEmbed fallback.', 'eosite-lite-video-embed' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="eosite-lve-accent"><?php esc_html_e( 'Accent Color & Labels', 'eosite-lite-video-embed' ); ?></label></th>
							<td>
								<input type="color" id="eosite-lve-accent" name="<?php echo esc_attr( EOSITE_LVE_OPTION ); ?>[accent_color]" value="<?php echo esc_attr( (string) $settings['accent_color'] ); ?>" />
								<input type="text" name="<?php echo esc_attr( EOSITE_LVE_OPTION ); ?>[wide_label]" value="<?php echo esc_attr( (string) $settings['wide_label'] ); ?>" placeholder="Full Video Guide" class="regular-text" style="margin-left:8px;width:160px;" />
								<input type="text" name="<?php echo esc_attr( EOSITE_LVE_OPTION ); ?>[short_label]" value="<?php echo esc_attr( (string) $settings['short_label'] ); ?>" placeholder="Quick Short" class="regular-text" style="margin-left:8px;width:140px;" />
								<input type="text" name="<?php echo esc_attr( EOSITE_LVE_OPTION ); ?>[chapters_heading]" value="<?php echo esc_attr( (string) $settings['chapters_heading'] ); ?>" placeholder="Key Moments" class="regular-text" style="margin-left:8px;width:140px;" />
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="eosite-lve-thumb-res"><?php esc_html_e( 'Thumbnail Resolution', 'eosite-lite-video-embed' ); ?></label></th>
							<td>
								<select id="eosite-lve-thumb-res" name="<?php echo esc_attr( EOSITE_LVE_OPTION ); ?>[max_thumbnail_res]">
									<option value="hqdefault" <?php selected( $settings['max_thumbnail_res'], 'hqdefault' ); ?>>hqdefault (480×360 — safest)</option>
									<option value="sddefault" <?php selected( $settings['max_thumbnail_res'], 'sddefault' ); ?>>sddefault (640×480)</option>
									<option value="maxresdefault" <?php selected( $settings['max_thumbnail_res'], 'maxresdefault' ); ?>>maxresdefault (1280×720)</option>
								</select>
							</td>
						</tr>
					</table>
					<?php submit_button(); ?>
				</form>
			</section>

			<section id="panel-schema" role="tabpanel" aria-labelledby="tab-schema" class="eosite-lve-panel<?php echo 'schema' === $active_tab ? '' : ' is-hidden'; ?>">
				<div class="eosite-lve-card">
					<h2><?php esc_html_e( 'Dynamic Video Sitemap XML', 'eosite-lite-video-embed' ); ?></h2>
					<p>
						<?php esc_html_e( 'Submit this endpoint directly inside Google Search Console under Sitemaps:', 'eosite-lite-video-embed' ); ?>
						<br />
						<a href="<?php echo esc_url( home_url( '/video-sitemap.xml' ) ); ?>" target="_blank" rel="noopener noreferrer"><code><?php echo esc_html( home_url( '/video-sitemap.xml' ) ); ?></code></a>
					</p>
					<h3><?php esc_html_e( 'Developer Hooks', 'eosite-lite-video-embed' ); ?></h3>
					<ul class="eosite-lve-list">
						<li><code>apply_filters( 'eosite_lve_video_schemas', $schemas, $post_id )</code> — <?php esc_html_e( 'Customize VideoObject JSON-LD output per post.', 'eosite-lite-video-embed' ); ?></li>
						<li><code>do_action( 'eosite_lve_after_video_card', $post_id )</code> — <?php esc_html_e( 'Inject custom markup below rendered video cards.', 'eosite-lite-video-embed' ); ?></li>
						<li><code>[eosite_video id="VIDEO_ID" slot="wide|short"]</code> — <?php esc_html_e( 'Shortcode for manual placement anywhere.', 'eosite-lite-video-embed' ); ?></li>
					</ul>
					<h3><?php esc_html_e( 'WP-CLI & Abilities API', 'eosite-lite-video-embed' ); ?></h3>
					<ul class="eosite-lve-list">
						<li><code>wp eosite-lve status</code> / <code>wp eosite-lve flush</code> / <code>wp eosite-lve scan</code></li>
						<li><?php esc_html_e( 'WordPress 6.9+ Abilities registered under category', 'eosite-lite-video-embed' ); ?> <code>eosite-video-seo</code>.</li>
					</ul>
				</div>
			</section>

			<section id="panel-import-export" role="tabpanel" aria-labelledby="tab-import-export" class="eosite-lve-panel<?php echo 'import-export' === $active_tab ? '' : ' is-hidden'; ?>">
				<div class="eosite-lve-card-grid">
					<div class="eosite-lve-card">
						<h2><?php esc_html_e( 'Export Settings JSON', 'eosite-lite-video-embed' ); ?></h2>
						<p><?php esc_html_e( 'Exports all non-secret configuration options (your YouTube API key is automatically excluded).', 'eosite-lite-video-embed' ); ?></p>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<input type="hidden" name="action" value="eosite_lve_export_settings" />
							<?php wp_nonce_field( 'eosite_lve_export_settings' ); ?>
							<button type="submit" class="button button-primary"><?php esc_html_e( 'Download Settings JSON', 'eosite-lite-video-embed' ); ?></button>
						</form>
					</div>
					<div class="eosite-lve-card">
						<h2><?php esc_html_e( 'Import Settings JSON', 'eosite-lite-video-embed' ); ?></h2>
						<p><?php esc_html_e( 'Upload a previously exported JSON file. Existing YouTube API keys remain intact.', 'eosite-lite-video-embed' ); ?></p>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data">
							<input type="hidden" name="action" value="eosite_lve_import_settings" />
							<?php wp_nonce_field( 'eosite_lve_import_settings' ); ?>
							<input type="file" name="eosite_lve_settings_file" accept=".json,application/json" required />
							<p><button type="submit" class="button button-secondary"><?php esc_html_e( 'Import Settings', 'eosite-lite-video-embed' ); ?></button></p>
						</form>
					</div>
				</div>
			</section>
		</div>
		<?php
	}
}
