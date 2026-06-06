<?php
if ( ! defined( 'ABSPATH' ) ) {
	die( 'Kangaroos cannot jump here' );
}

class Backup {

	public static function all() {
		$files   = glob( PLS_SITE_MOVE_STORAGE_PATH . '/*.' . PLS_SITE_MOVE_ARCHIVE_EXT ) ?: [];
		$backups = [];

		foreach ( $files as $file ) {
			$meta_file = $file . '.meta.json';
			$meta      = file_exists( $meta_file ) ? json_decode( file_get_contents( $meta_file ), true ) : [];
			$backups[] = array_merge( [
				'id'       => pathinfo( $file, PATHINFO_FILENAME ),
				'filename' => basename( $file ),
				'size'     => filesize( $file ),
				'size_fmt' => pls_site_move_format_bytes( filesize( $file ) ),
				'created'  => date( 'c', filemtime( $file ) ),
			], $meta );
		}

		usort( $backups, fn( $a, $b ) => strcmp( $b['created'], $a['created'] ) );
		return $backups;
	}

	public static function delete( $id ) {
		$id   = preg_replace( '/[^a-zA-Z0-9_-]/', '', $id );
		$file = PLS_SITE_MOVE_STORAGE_PATH . '/' . $id . '.' . PLS_SITE_MOVE_ARCHIVE_EXT;

		if ( file_exists( $file ) ) {
			unlink( $file );
		}

		$meta = $file . '.meta.json';
		if ( file_exists( $meta ) ) {
			unlink( $meta );
		}
	}

	public static function save_meta( $id, array $meta ) {
		$id   = preg_replace( '/[^a-zA-Z0-9_-]/', '', $id );
		$path = PLS_SITE_MOVE_STORAGE_PATH . '/' . $id . '.' . PLS_SITE_MOVE_ARCHIVE_EXT . '.meta.json';
		file_put_contents( $path, wp_json_encode( $meta ) );
	}

	/**
	 * Delete oldest backups beyond the configured max_backups limit.
	 * Pre-import rollback snapshots (prefixed "pre-import-") are excluded from the cap.
	 */
	public static function cleanup_old() {
		$max = (int) pls_site_move_get_settings( 'max_backups', 10 );
		if ( $max <= 0 ) {
			return; // 0 or negative = unlimited
		}

		$files = glob( PLS_SITE_MOVE_STORAGE_PATH . '/*.' . PLS_SITE_MOVE_ARCHIVE_EXT ) ?: [];

		// Exclude rollback snapshots from the user-facing cap.
		$files = array_values( array_filter( $files, function ( $f ) {
			return strpos( basename( $f ), 'pre-import-' ) !== 0;
		} ) );

		if ( count( $files ) <= $max ) {
			return;
		}

		// Sort by mtime ascending (oldest first).
		usort( $files, function ( $a, $b ) {
			return filemtime( $a ) <=> filemtime( $b );
		} );

		$to_delete = array_slice( $files, 0, count( $files ) - $max );
		foreach ( $to_delete as $file ) {
			$id = pathinfo( $file, PATHINFO_FILENAME );
			self::delete( $id );
			Logger::info( 'Auto-deleted old backup: ' . basename( $file ), 'cleanup' );
		}
	}

	/**
	 * Remove orphaned temp dirs older than 24h.
	 * Temp dirs are: import_<uuid> (extract) and <uuid> (export, bare UUID — see
	 * ExportInit). The "logs" dir is preserved. Only directories are touched;
	 * .plsres archives and .meta.json files are left alone.
	 */
	public static function cleanup_orphans() {
		$dirs = glob( PLS_SITE_MOVE_STORAGE_PATH . '/*', GLOB_ONLYDIR ) ?: [];
		$cutoff = time() - DAY_IN_SECONDS;
		foreach ( $dirs as $dir ) {
			$base = basename( $dir );
			// Never touch the logs directory.
			if ( $base === 'logs' ) {
				continue;
			}
			// Only import_* temp dirs and bare-UUID export temp dirs qualify.
			$is_import = strpos( $base, 'import_' ) === 0;
			$is_export_uuid = (bool) preg_match( '/^[a-f0-9]{8}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{12}$/i', $base );
			if ( ! $is_import && ! $is_export_uuid ) {
				continue;
			}
			if ( filemtime( $dir ) < $cutoff ) {
				pls_site_move_rrmdir( $dir );
				Logger::info( 'Cleaned orphan temp dir: ' . $base, 'cleanup' );
			}
		}
	}
}
