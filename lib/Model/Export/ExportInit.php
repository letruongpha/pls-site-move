<?php
if ( ! defined( 'ABSPATH' ) ) {
	die( 'Kangaroos cannot jump here' );
}

class ExportInit {

	public static function execute( array $params ): array {
		pls_site_move_ensure_storage();

		$params['export_id']  = $params['export_id'] ?? pls_site_move_unique_id();
		$params['export_dir'] = pls_site_move_storage_path( $params['export_id'] );
		$params['started_at'] = microtime( true );

		wp_mkdir_p( $params['export_dir'] );

		Logger::init( 'export', $params['export_id'] );
		Logger::info( 'Export directory: ' . $params['export_dir'], 'init' );

		Status::progress( 'init', 5, __( 'Preparing export…', PLS_SITE_MOVE_TEXT_DOMAIN ) );

		return $params;
	}
}
