<?php
if ( ! defined( 'ABSPATH' ) ) {
	die( 'Kangaroos cannot jump here' );
}

class ExportController {

	public static function analyze( $request ) {
		$report = ExportAnalyzer::analyze();
		return rest_ensure_response( $report );
	}

	public static function get_replacements( $request ) {
		$replacements = [
			[ 'search' => get_site_url(), 'replace' => '' ],
		];
		return rest_ensure_response( $replacements );
	}

	public static function list_profiles( $request ) {
		$profiles = ExportProfile::all();
		return rest_ensure_response( $profiles );
	}

	public static function save_profile( $request ) {
		$params  = $request->get_json_params();
		$profile = ExportProfile::save( $params );
		return rest_ensure_response( $profile );
	}

	public static function delete_profile( $request ) {
		$id = $request->get_param( 'id' );
		ExportProfile::delete( $id );
		return rest_ensure_response( [ 'deleted' => true ] );
	}

	/**
	 * Phase 1 — returns immediately with an export_id and clears any stale status events.
	 * The browser opens SSE right after, then calls /export/run to start the pipeline.
	 */
	public static function start( $request ) {
		Status::clear();
		$export_id = pls_site_move_unique_id();
		return rest_ensure_response( [ 'export_id' => $export_id ] );
	}

	/**
	 * Phase 2 — runs the full pipeline. Called after SSE is open so progress streams live.
	 */
	public static function run( $request ) {
		ignore_user_abort( true );
		@set_time_limit( 0 );

		$params    = $request->get_json_params();
		$export_id = sanitize_text_field( $params['export_id'] ?? pls_site_move_unique_id() );

		// Safety net: if the pipeline dies mid-run (timeout/fatal), remove the temp
		// export dir so it doesn't accumulate. ExportClean handles the success path.
		// export_dir == STORAGE_PATH/{export_id} (see ExportInit::execute).
		register_shutdown_function( function () use ( $export_id ) {
			$dir = pls_site_move_storage_path( $export_id );
			if ( $export_id !== '' && is_dir( $dir ) ) {
				pls_site_move_rrmdir( $dir );
			}
		} );

		$result = apply_filters( 'pls_site_move_export', $params );

		return rest_ensure_response( [ 'export_id' => $export_id ] );
	}

	public static function download( $request ) {
		$export_id = sanitize_text_field( $request->get_param( 'export_id' ) );
		$file      = wp_normalize_path( pls_site_move_storage_path( $export_id . '.' . PLS_SITE_MOVE_ARCHIVE_EXT ) );

		if ( ! file_exists( $file ) ) {
			return new WP_Error( 'not_found', __( 'Export file not found.', PLS_SITE_MOVE_TEXT_DOMAIN ), [ 'status' => 404 ] );
		}

		// Disable zlib output compression — it wraps the binary file in gzip,
		// corrupting the download so ZipArchive later says ER_NOZIP.
		@ini_set( 'zlib.output_compression', 'Off' );

		// Flush every active output buffer WordPress or PHP may have opened.
		// Without this, binary data can get garbled by ob callbacks (e.g. mb_output_handler).
		while ( ob_get_level() ) {
			ob_end_clean();
		}

		header( 'Content-Type: application/octet-stream' );
		header( 'Content-Disposition: attachment; filename="' . basename( $file ) . '"' );
		header( 'Content-Length: ' . filesize( $file ) );
		header( 'Cache-Control: no-cache, must-revalidate' );
		header( 'Pragma: no-cache' );
		header( 'Expires: 0' );

		// Stream in 1 MB chunks — avoids loading the whole archive into PHP memory.
		$fp = fopen( $file, 'rb' );
		while ( ! feof( $fp ) ) {
			// phpcs:ignore WordPress.Security.EscapeOutput
			echo fread( $fp, 1048576 );
			flush();
		}
		fclose( $fp );
		exit;
	}
}
