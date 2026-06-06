<?php
if ( ! defined( 'ABSPATH' ) ) {
	die( 'Kangaroos cannot jump here' );
}

class ImportController {

	public static function start( $request ) {
		$files = $request->get_file_params();

		if ( empty( $files['file'] ) ) {
			return new WP_Error( 'no_file', __( 'No file uploaded.', PLS_SITE_MOVE_TEXT_DOMAIN ), [ 'status' => 400 ] );
		}

		$upload_id = sanitize_text_field( $request->get_header( 'x-pls-site-move-upload-id' ) ) ?: pls_site_move_unique_id();
		$chunk_idx = (int) $request->get_header( 'x-pls-site-move-chunk-index' );
		$chunk_tot = (int) $request->get_header( 'x-pls-site-move-chunk-total' );

		$result = Chunker::receive( $upload_id, $chunk_idx, $chunk_tot, $files['file'] );

		return rest_ensure_response( $result );
	}

	/**
	 * Phase 1 — fast init. Captures dest_url and SSE token to filesystem before any
	 * DB work happens, clears stale status events, returns immediately so the browser
	 * can open SSE before the pipeline starts.
	 */
	public static function run( $request ) {
		$params    = $request->get_json_params();
		$upload_id = sanitize_text_field( $params['upload_id'] ?? '' );

		pls_site_move_ensure_storage();

		// Capture dest_url NOW — DB import will overwrite wp_options with the source site URL.
		$dest_url = get_site_url();
		file_put_contents( PLS_SITE_MOVE_STORAGE_PATH . '/.import_dest_url', $dest_url );

		// SSE token written to filesystem with a timestamp — survives DB replacement
		// (nonce becomes invalid after) but expires after PLS_SITE_MOVE_SSE_TOKEN_TTL.
		$sse_token = pls_site_move_write_sse_token();

		Status::clear();

		return rest_ensure_response( [ 'sse_token' => $sse_token ] );
	}

	/**
	 * Phase 2 — runs the full import pipeline. SSE must be open before calling this.
	 * Reads dest_url from filesystem (captured in run() before DB import replaced it).
	 */
	public static function execute( $request ) {
		ignore_user_abort( true );
		@set_time_limit( 0 );

		$params    = $request->get_json_params();
		$upload_id = sanitize_text_field( $params['upload_id'] ?? '' );

		$upload_id_for_cleanup = sanitize_text_field( $params['upload_id'] ?? '' );
		register_shutdown_function( function () use ( $upload_id_for_cleanup ) {
			if ( ! $upload_id_for_cleanup ) { return; }
			$dir = PLS_SITE_MOVE_STORAGE_PATH . '/import_' . $upload_id_for_cleanup;
			if ( is_dir( $dir ) ) {
				pls_site_move_rrmdir( $dir );
			}
		} );

		$dest_url_file = PLS_SITE_MOVE_STORAGE_PATH . '/.import_dest_url';
		$dest_url      = file_exists( $dest_url_file ) ? trim( file_get_contents( $dest_url_file ) ) : get_site_url();

		apply_filters( 'pls_site_move_import', array_merge( $params, [
			'upload_id' => $upload_id,
			'dest_url'  => $dest_url,
		] ) );

		return rest_ensure_response( [ 'ok' => true ] );
	}
}
