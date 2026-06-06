<?php
if ( ! defined( 'ABSPATH' ) ) {
	die( 'Kangaroos cannot jump here' );
}

class ImportValidate {

	public static function execute( array $params ): array {
		Status::progress( 'validate', 10, __( 'Validating archive…', PLS_SITE_MOVE_TEXT_DOMAIN ) );

		$archive = $params['archive_file'] ?? '';

		if ( ! $archive || ! file_exists( $archive ) ) {
			Logger::error( 'Archive file not found: ' . $archive, 'validate' );
			Status::error( __( 'Archive file not found.', PLS_SITE_MOVE_TEXT_DOMAIN ) );
			return $params;
		}

		// Normalize path separators (mixed \ and / can confuse ZipArchive on Windows)
		$archive = wp_normalize_path( $archive );

		$file_size = filesize( $archive );
		Logger::info( 'Archive: ' . basename( $archive ) . ' (' . pls_site_move_format_bytes( $file_size ) . ')', 'validate' );

		if ( $file_size === 0 ) {
			Logger::error( 'Archive is 0 bytes — chunks were not assembled correctly', 'validate' );
			Status::error( __( 'Archive file is empty (0 bytes). The upload failed — please try again.', PLS_SITE_MOVE_TEXT_DOMAIN ) );
			$params['_error'] = true;
			return $params;
		}

		// Log first 4 bytes (magic number) to help diagnose format issues
		$fp    = fopen( $archive, 'rb' );
		$magic = $fp ? bin2hex( fread( $fp, 4 ) ) : '????????';
		if ( $fp ) {
			fclose( $fp );
		}
		$magic_desc = self::describe_magic( $magic );
		Logger::info( "Magic bytes: {$magic} ({$magic_desc})", 'validate' );

		$zip    = new ZipArchive();
		$opened = $zip->open( $archive );

		if ( $opened !== true ) {
			$error_names = [
				1  => 'ER_MULTIDISK',
				4  => 'ER_SEEK',
				5  => 'ER_READ',
				7  => 'ER_CRC',
				9  => 'ER_NOENT (file not found)',
				11 => 'ER_OPEN (cannot open file)',
				17 => 'ER_EOF (premature end of file)',
				19 => 'ER_NOZIP (not a zip archive)',
				21 => 'ER_INCONS (zip inconsistent)',
			];
			$label = $error_names[ $opened ] ?? "code {$opened}";
			Logger::error( "ZipArchive::open() failed: {$label} — magic: {$magic} ({$magic_desc})", 'validate' );
			Status::error( sprintf(
				__( 'Invalid archive file: %s. File starts with: %s. Re-export the archive and try again.', PLS_SITE_MOVE_TEXT_DOMAIN ),
				$label,
				$magic_desc
			) );
			$params['_error'] = true;
			return $params;
		}

		if ( $zip->locateName( PLS_SITE_MOVE_ARCHIVE_DATABASE ) === false ) {
			$zip->close();
			Logger::error( 'Archive missing database.sql', 'validate' );
			Status::error( __( 'Archive is missing database.sql — may be corrupted or wrong format.', PLS_SITE_MOVE_TEXT_DOMAIN ) );
			$params['_error'] = true;
			return $params;
		}

		$entry_count = $zip->numFiles;
		$zip->close();

		Logger::info( "Archive valid: {$entry_count} entries", 'validate' );

		// Create a clean extraction directory
		pls_site_move_ensure_storage();
		$extract_dir = PLS_SITE_MOVE_STORAGE_PATH . '/import_' . ( $params['upload_id'] ?? uniqid() );
		wp_mkdir_p( $extract_dir );

		Logger::info( 'Extracting to: ' . basename( $extract_dir ), 'validate' );
		Status::progress( 'validate', 13, __( 'Extracting archive…', PLS_SITE_MOVE_TEXT_DOMAIN ) );

		$zip = new ZipArchive();
		if ( $zip->open( $archive ) !== true ) {
			Logger::error( 'Failed to reopen archive for extraction', 'validate' );
			Status::error( __( 'Failed to extract archive.', PLS_SITE_MOVE_TEXT_DOMAIN ) );
			$params['_error'] = true;
			return $params;
		}
		$extracted = self::safe_extract( $zip, $extract_dir );
		$zip->close();

		if ( ! $extracted ) {
			Status::error( __( 'Archive contains unsafe file paths and was rejected.', PLS_SITE_MOVE_TEXT_DOMAIN ) );
			$params['_error'] = true;
			self::remove_dir( $extract_dir );
			return $params;
		}

		$params['extract_dir']  = $extract_dir;
		$params['archive_file'] = $archive; // store normalized path

		Logger::info( 'Extraction complete', 'validate' );
		Status::progress( 'validate', 20, __( 'Archive extracted', PLS_SITE_MOVE_TEXT_DOMAIN ) );

		return $params;
	}

	private static function describe_magic( string $hex ): string {
		$map = [
			'504b0304' => 'ZIP archive (correct)',
			'504b0506' => 'ZIP archive empty (correct)',
			'504b0708' => 'ZIP archive (correct)',
			'1f8b0800' => 'GZIP — download was compressed, disable zlib.output_compression',
			'1f8b0808' => 'GZIP — download was compressed, disable zlib.output_compression',
			'425a6839' => 'BZIP2',
			'3c21444f' => 'HTML (<!DO) — server returned an HTML page instead of the file',
			'3c68746d' => 'HTML (<htm) — server returned an HTML page',
			'7b226572' => 'JSON error ({"er) — server returned a JSON error response',
			'7b22636f' => 'JSON error ({"co) — server returned a JSON error response',
		];

		$two = substr( $hex, 0, 4 );
		if ( isset( $map[ $hex ] ) ) {
			return $map[ $hex ];
		}
		if ( $two === '1f8b' ) {
			return 'GZIP — download was compressed, disable zlib.output_compression on export site';
		}
		if ( $two === '3c21' || $two === '3c68' || $two === '3c62' ) {
			return 'HTML — server returned an HTML error page instead of the archive file';
		}
		if ( $two === '7b22' || $two === '7b0a' ) {
			return 'JSON — server returned a JSON error response instead of the archive file';
		}
		return 'unknown format';
	}

	/**
	 * Extract a zip safely: reject path traversal, absolute paths, Windows drive
	 * paths, symlinks; cap total uncompressed size and entry count (anti zip-bomb).
	 *
	 * @return bool true if fully extracted, false if any entry was rejected.
	 */
	private static function safe_extract( ZipArchive $zip, string $extract_dir ): bool {
		$extract_dir  = wp_normalize_path( rtrim( $extract_dir, '/' ) );
		$entry_count  = $zip->numFiles;

		if ( $entry_count > PLS_SITE_MOVE_MAX_EXTRACT_ENTRIES ) {
			Logger::error( "Archive has too many entries: {$entry_count}", 'validate' );
			return false;
		}

		$total_size = 0;

		for ( $i = 0; $i < $entry_count; $i++ ) {
			$stat = $zip->statIndex( $i );
			if ( $stat === false ) {
				Logger::error( "Cannot read entry index {$i}", 'validate' );
				return false;
			}

			$name = $stat['name'];
			$norm = wp_normalize_path( $name );

			// Reject traversal, absolute, Windows drive, empty, and backslash escapes.
			if ( $norm === ''
				|| strpos( $norm, '../' ) !== false
				|| strpos( $norm, '..\\' ) !== false
				|| $norm[0] === '/'
				|| preg_match( '~^[A-Za-z]:~', $norm )
			) {
				Logger::error( "Rejected unsafe entry path: {$name}", 'validate' );
				return false;
			}

			// Reject symlinks (Unix mode S_IFLNK = 0xA000 in upper 16 bits of external attrs).
			$attr = $zip->getExternalAttributesIndex( $i, $opsys, $external );
			if ( $attr && $opsys === ZipArchive::OPSYS_UNIX ) {
				$unix_mode = ( $external >> 16 ) & 0xFFFF;
				if ( ( $unix_mode & 0xF000 ) === 0xA000 ) {
					Logger::error( "Rejected symlink entry: {$name}", 'validate' );
					return false;
				}
			}

			$total_size += (int) $stat['size'];
			if ( $total_size > PLS_SITE_MOVE_MAX_EXTRACT_SIZE ) {
				Logger::error( 'Archive uncompressed size exceeds cap (possible zip-bomb)', 'validate' );
				return false;
			}

			// Final containment check: resolved target must stay inside extract_dir.
			$target = $extract_dir . '/' . $norm;
			$target = wp_normalize_path( $target );
			if ( strpos( $target, $extract_dir . '/' ) !== 0 ) {
				Logger::error( "Entry escapes extract dir: {$name}", 'validate' );
				return false;
			}
		}

		// All entries vetted — safe to extract in one pass.
		return $zip->extractTo( $extract_dir ) === true;
	}

	private static function remove_dir( $dir ) {
		if ( ! is_dir( $dir ) ) {
			return;
		}
		$files = new RecursiveIteratorIterator(
			new RecursiveDirectoryIterator( $dir, RecursiveDirectoryIterator::SKIP_DOTS ),
			RecursiveIteratorIterator::CHILD_FIRST
		);
		foreach ( $files as $file ) {
			$file->isDir() ? @rmdir( $file->getRealPath() ) : @unlink( $file->getRealPath() );
		}
		@rmdir( $dir );
	}
}
