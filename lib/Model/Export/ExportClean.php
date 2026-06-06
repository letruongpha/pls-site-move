<?php
if ( ! defined( 'ABSPATH' ) ) {
	die( 'Kangaroos cannot jump here' );
}

class ExportClean {

	public static function execute( array $params ): array {
		// Remove temp export directory
		if ( ! empty( $params['export_dir'] ) && is_dir( $params['export_dir'] ) ) {
			self::remove_dir( $params['export_dir'] );
		}

		Logger::done( 'clean' );

		$failed = ! empty( $params['_error'] ) || empty( $params['archive_size'] );

		// Log to history with the real outcome.
		History::log( 'export', [
			'status'       => $failed ? 'failed' : 'success',
			'archive_file' => basename( $params['archive_file'] ?? '' ),
			'archive_size' => $params['archive_size'] ?? 0,
			'archive_crc'  => $params['archive_crc32'] ?? '',
			'duration'     => round( microtime( true ) - ( $params['started_at'] ?? microtime( true ) ), 2 ),
		] );

		$suppress = apply_filters( 'pls_site_move_suppress_status_done', false );

		if ( $failed && ! $suppress ) {
			Status::error( __( 'Export failed — see log for details.', PLS_SITE_MOVE_TEXT_DOMAIN ) );
		} elseif ( ! $suppress ) {
			Status::done( [
				'archive'      => basename( $params['archive_file'] ?? '' ),
				'size'         => $params['archive_size'] ?? 0,
				'size_fmt'     => pls_site_move_format_bytes( $params['archive_size'] ?? 0 ),
				'crc32'        => $params['archive_crc32'] ?? '',
				'export_id'    => $params['archive_slug'] ?? $params['export_id'] ?? '',
			] );
		}

		return $params;
	}

	private static function remove_dir( $dir ) {
		pls_site_move_rrmdir( $dir );
	}
}
