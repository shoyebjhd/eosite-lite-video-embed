<?php
/**
 * Lightweight REST API telemetry endpoint for video plays and chapter jumps.
 *
 * @package Eosite_Lve
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Eosite_Lve_Tracker {

	/**
	 * REST namespace.
	 */
	const REST_NAMESPACE = 'eosite-lve/v1';

	/**
	 * Register REST route hook.
	 */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
	}

	/**
	 * Register POST /wp-json/eosite-lve/v1/track.
	 */
	public static function register_routes() {
		register_rest_route(
			self::REST_NAMESPACE,
			'/track',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'handle_track' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'post_id' => array(
						'required'          => true,
						'type'              => 'integer',
						'sanitize_callback' => 'absint',
					),
					'event'   => array(
						'required'          => true,
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_key',
					),
				),
			)
		);
	}

	/**
	 * Increment play or chapter-jump counter with basic per-visitor transient throttling.
	 *
	 * @param WP_REST_Request $request REST request.
	 * @return WP_REST_Response
	 */
	public static function handle_track( WP_REST_Request $request ): WP_REST_Response {
		if ( ! Eosite_Lve_Settings::get( 'enable_tracking', 1 ) ) {
			return new WP_REST_Response( array( 'tracked' => false, 'reason' => 'disabled' ), 200 );
		}

		$post_id = absint( $request->get_param( 'post_id' ) );
		$event   = sanitize_key( (string) $request->get_param( 'event' ) );

		if ( $post_id <= 0 || ! in_array( $event, array( 'play', 'chapter_jump' ), true ) ) {
			return new WP_REST_Response( array( 'tracked' => false, 'reason' => 'invalid_args' ), 400 );
		}

		$post = get_post( $post_id );
		if ( ! $post || 'publish' !== $post->post_status ) {
			return new WP_REST_Response( array( 'tracked' => false, 'reason' => 'not_found' ), 404 );
		}

		$remote = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$bucket = 'eosite_lve_rl_' . md5( $remote . '|' . $post_id . '|' . $event );
		if ( false !== get_transient( $bucket ) ) {
			return new WP_REST_Response( array( 'tracked' => false, 'reason' => 'throttled' ), 200 );
		}
		set_transient( $bucket, 1, 10 );

		$meta_key = ( 'chapter_jump' === $event ) ? EOSITE_LVE_META_CHAPTER_JUMPS : EOSITE_LVE_META_PLAYS;
		$current  = absint( get_post_meta( $post_id, $meta_key, true ) );
		update_post_meta( $post_id, $meta_key, $current + 1 );
		Eosite_Lve_Inventory::flush_cache();

		return new WP_REST_Response(
			array(
				'tracked' => true,
				'event'   => $event,
				'post_id' => $post_id,
				'count'   => $current + 1,
			),
			200
		);
	}
}
