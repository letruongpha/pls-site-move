<?php
if ( ! defined( 'ABSPATH' ) ) {
	die( 'Kangaroos cannot jump here' );
}

class ImportUpload {

	public static function execute( array $params ): array {
		Status::progress( 'upload', 5, __( 'Preparing archive…', PLS_SITE_MOVE_TEXT_DOMAIN ) );

		$upload_id = $params['upload_id'] ?? '';
		$file_path = get_transient( 'pls_site_move_file_' . $upload_id );

		if ( ! $file_path || ! file_exists( $file_path ) ) {
			Status::error( __( 'Archive not found. The upload may have expired — please try again.', PLS_SITE_MOVE_TEXT_DOMAIN ) );
			return $params;
		}

		Logger::init( 'import', $upload_id );
		Logger::info( 'Archive: ' . basename( $file_path ) . ' (' . pls_site_move_format_bytes( filesize( $file_path ) ) . ')', 'upload' );

		$params['archive_file'] = $file_path;
		Status::progress( 'upload', 8, __( 'Archive located', PLS_SITE_MOVE_TEXT_DOMAIN ) );

		return $params;
	}
}
