<?php
if ( ! defined( 'ABSPATH' ) ) {
	die( 'Kangaroos cannot jump here' );
}

class ExportArchiveCrc {

	public static function execute( array $params ): array {
		if ( ! empty( $params['_error'] ) ) { return $params; }

		if ( empty( $params['archive_file'] ) || ! file_exists( $params['archive_file'] ) ) {
			return $params;
		}

		$params['archive_crc32'] = hash_file( 'crc32b', $params['archive_file'] );

		Status::progress( 'crc', 90, __( 'Checksum computed', PLS_SITE_MOVE_TEXT_DOMAIN ) );

		return $params;
	}
}
