<?php
if ( ! defined( 'ABSPATH' ) ) {
	die( 'Kangaroos cannot jump here' );
}

class ImportOptions {

	public static function execute( array $params ): array {
		if ( ! empty( $params['_error'] ) ) {
			return $params;
		}

		Status::progress( 'options', 72, __( 'Updating site options…', PLS_SITE_MOVE_TEXT_DOMAIN ) );

		$dest_url   = rtrim( $params['dest_url'] ?? '', '/' );
		$source_url = rtrim( $params['source_url'] ?? '', '/' );

		if ( ! $dest_url ) {
			return $params;
		}

		Logger::info( "Destination URL: {$dest_url}", 'options' );

		global $wpdb;

		// Fix siteurl and home — DB import overwrote them with source values
		$wpdb->update( $wpdb->options, [ 'option_value' => $dest_url ], [ 'option_name' => 'siteurl' ] );
		$wpdb->update( $wpdb->options, [ 'option_value' => $dest_url ], [ 'option_name' => 'home' ] );
		Logger::info( 'siteurl and home updated', 'options' );

		// Clear upload_path — source site may have stored an absolute filesystem path
		// (e.g. C:\laragon\www\hikoshi\wp-content\uploads). Emptying it makes WordPress
		// fall back to the standard wp-content/uploads location on the destination.
		$upload_path = $wpdb->get_var( "SELECT option_value FROM {$wpdb->options} WHERE option_name = 'upload_path'" );
		if ( $upload_path && ( strpos( $upload_path, ':' ) !== false || strpos( $upload_path, $source_url ) !== false ) ) {
			$wpdb->update( $wpdb->options, [ 'option_value' => '' ], [ 'option_name' => 'upload_path' ] );
			Logger::info( 'Cleared absolute upload_path from source site', 'options' );
		}

		// Remove cron jobs that carry source-site URLs or absolute paths
		// so they get re-registered fresh on the destination.
		$wpdb->delete( $wpdb->options, [ 'option_name' => 'cron' ] );

		wp_cache_flush();

		Status::progress( 'options', 78, __( 'Site options updated', PLS_SITE_MOVE_TEXT_DOMAIN ) );

		return $params;
	}
}
