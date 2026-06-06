<?php
if ( ! defined( 'ABSPATH' ) ) {
	die( 'Kangaroos cannot jump here' );
}

class ExportArchive {

	public static function execute( array $params ): array {
		if ( ! empty( $params['_error'] ) ) { return $params; }

		Status::progress( 'archive', 70, __( 'Compressing archive…', PLS_SITE_MOVE_TEXT_DOMAIN ) );

		$export_dir  = $params['export_dir'];
		$slug        = $params['archive_slug'] ?? $params['export_id'];
		$archive     = PLS_SITE_MOVE_STORAGE_PATH . '/' . $slug . '.' . PLS_SITE_MOVE_ARCHIVE_EXT;
		$manifest    = [];

		Logger::info( 'Creating archive: ' . basename( $archive ), 'archive' );

		$zip = new ZipArchive();
		if ( $zip->open( $archive, ZipArchive::CREATE | ZipArchive::OVERWRITE ) !== true ) {
			Logger::error( 'Failed to create archive: ' . $archive, 'archive' );
			Status::error( __( 'Failed to create archive.', PLS_SITE_MOVE_TEXT_DOMAIN ) );
			$params['_error'] = true;
			return $params;
		}

		$files = new RecursiveIteratorIterator(
			new RecursiveDirectoryIterator( $export_dir, RecursiveDirectoryIterator::SKIP_DOTS ),
			RecursiveIteratorIterator::LEAVES_ONLY
		);

		$added = 0;
		foreach ( $files as $file ) {
			if ( ! $file->isFile() ) {
				continue;
			}
			$real_path    = $file->getRealPath();
			$relative     = str_replace( '\\', '/', substr( $real_path, strlen( $export_dir ) + 1 ) );
			$zip->addFile( $real_path, $relative );
			$manifest[ $relative ] = hash_file( 'crc32b', $real_path );
			$added++;

			// Periodically flush: close and reopen so ZipArchive releases the
			// in-memory entry list. addFile only stores a reference until close().
			if ( $added % PLS_SITE_MOVE_ZIP_FLUSH_EVERY === 0 ) {
				$zip->close();
				if ( $zip->open( $archive ) !== true ) {
					Logger::error( 'Failed to reopen archive during batch flush', 'archive' );
					Status::error( __( 'Failed to create archive.', PLS_SITE_MOVE_TEXT_DOMAIN ) );
					$params['_error'] = true;
					return $params;
				}
				Logger::debug( "Archive flush at {$added} files", 'archive' );
			}
		}

		// Write manifest
		$manifest_json = wp_json_encode( $manifest );

		// Sign the manifest with the site secret so the destination can verify
		// the archive came from a trusted (same-secret) origin.
		$sig = hash_hmac( 'sha256', $manifest_json, pls_site_move_get_secret() );

		// Inject manifest_sig into the already-written meta.json on disk, then
		// re-add it so the archived copy carries the signature.
		$meta_path = $export_dir . '/' . PLS_SITE_MOVE_ARCHIVE_META;
		if ( file_exists( $meta_path ) ) {
			$meta = json_decode( (string) file_get_contents( $meta_path ), true );
			if ( is_array( $meta ) ) {
				$meta['manifest_sig'] = $sig;
				file_put_contents( $meta_path, wp_json_encode( $meta ) );
				// Replace the meta.json entry already added to the zip.
				$zip->deleteName( PLS_SITE_MOVE_ARCHIVE_META );
				$zip->addFromString( PLS_SITE_MOVE_ARCHIVE_META, wp_json_encode( $meta ) );
			}
		}

		$zip->addFromString( PLS_SITE_MOVE_ARCHIVE_MANIFEST, $manifest_json );

		$file_count = count( $manifest );
		$zip->close();

		$params['archive_file']  = $archive;
		$params['archive_size']  = filesize( $archive );
		$params['manifest']      = $manifest;

		Logger::info( "Archive ready: {$file_count} files, " . pls_site_move_format_bytes( $params['archive_size'] ), 'archive' );
		Status::progress( 'archive', 85, __( 'Archive ready', PLS_SITE_MOVE_TEXT_DOMAIN ) );

		return $params;
	}
}
