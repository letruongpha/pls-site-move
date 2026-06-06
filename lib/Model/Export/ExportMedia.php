<?php
if ( ! defined( 'ABSPATH' ) ) {
	die( 'Kangaroos cannot jump here' );
}

class ExportMedia {

	public static function execute( array $params ): array {
		if ( ! empty( $params['_error'] ) ) { return $params; }

		if ( empty( $params['config']['include_media'] ) ) {
			return $params;
		}

		$upload = wp_upload_dir();
		$src    = $upload['basedir'];
		$dst    = $params['export_dir'] . '/wp-content/uploads';

		if ( ! is_dir( $src ) ) {
			return $params;
		}

		Logger::info( "Copying uploads from {$src}", 'media' );
		Status::progress( 'media', 52, __( 'Copying media files…', PLS_SITE_MOVE_TEXT_DOMAIN ) );

		try {
			$iter = new RecursiveIteratorIterator(
				new RecursiveDirectoryIterator( $src, RecursiveDirectoryIterator::SKIP_DOTS ),
				RecursiveIteratorIterator::LEAVES_ONLY
			);

			foreach ( $iter as $file ) {
				if ( ! $file->isFile() ) {
					continue;
				}
				$target = $dst . DIRECTORY_SEPARATOR . $iter->getSubPathname();
				wp_mkdir_p( dirname( $target ) );
				copy( $file->getRealPath(), $target );
			}
		} catch ( Exception $e ) {
			// Skip unreadable files
		}

		Logger::info( 'Media files copied', 'media' );
		Status::progress( 'media', 65, __( 'Media files ready', PLS_SITE_MOVE_TEXT_DOMAIN ) );

		return $params;
	}
}
