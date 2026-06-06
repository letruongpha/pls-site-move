<?php
if ( ! defined( 'ABSPATH' ) ) {
	die( 'Kangaroos cannot jump here' );
}

class ImportClean {

	public static function execute( array $params ): array {
		// Always clean temp files, even on error
		if ( ! empty( $params['extract_dir'] ) && is_dir( $params['extract_dir'] ) ) {
			self::remove_dir( $params['extract_dir'] );
		}

		if ( ! empty( $params['archive_file'] ) && file_exists( $params['archive_file'] ) ) {
			@unlink( $params['archive_file'] );
		}

		if ( ! empty( $params['upload_id'] ) ) {
			delete_transient( 'pls_site_move_file_' . $params['upload_id'] );
		}

		// Remove the filesystem SSE token — import is finished either way.
		pls_site_move_delete_sse_token();

		if ( ! empty( $params['_error'] ) ) {
			return $params;
		}

		// ── Post-import WordPress cleanup ────────────────────────────────────

		global $wpdb;

		// 1. Delete cached rewrite rules — forces WordPress to regenerate permalinks
		//    on the next request. Without this, all post/page URLs return 404.
		$wpdb->delete( $wpdb->options, [ 'option_name' => 'rewrite_rules' ] );
		Logger::info( 'Rewrite rules cleared (will regenerate on next visit)', 'clean' );

		// 2. Delete only update-check transients (source-site version checks are irrelevant).
		//    DO NOT delete all transients — page builder CSS caches (Flatsome, Elementor,
		//    WPBakery, etc.) are stored as transients. Deleting them forces a CSS
		//    regeneration that may corrupt % characters in text content.
		$like_patterns = [
			'_transient_update_plugins',
			'_transient_update_themes',
			'_transient_update_core',
			'_site_transient_update_plugins',
			'_site_transient_update_themes',
			'_site_transient_update_core',
			'_transient_feed_%',
			'_transient_timeout_feed_%',
		];
		foreach ( $like_patterns as $pattern ) {
			if ( strpos( $pattern, '%' ) !== false ) {
				$wpdb->query( $wpdb->prepare(
					"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
					$pattern
				) );
			} else {
				$wpdb->delete( $wpdb->options, [ 'option_name' => $pattern ] );
			}
		}
		Logger::info( 'Update-check transients cleared', 'clean' );

		// 3. Flush runtime object cache (WP_Object_Cache / Redis / Memcached)
		wp_cache_flush();

		// ────────────────────────────────────────────────────────────────────

		Logger::done( 'clean' );

		History::log( 'import', [
			'status'     => 'success',
			'source_url' => $params['source_url'] ?? '',
		] );

		Status::done( [ 'message' => __( 'Import complete!', PLS_SITE_MOVE_TEXT_DOMAIN ) ] );

		return $params;
	}

	private static function remove_dir( $dir ) {
		pls_site_move_rrmdir( $dir );
	}
}
