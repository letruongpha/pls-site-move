<?php
if ( ! defined( 'ABSPATH' ) ) {
	die( 'Kangaroos cannot jump here' );
}

class ImportDatabase {

	public static function execute( array $params ): array {
		if ( ! empty( $params['_error'] ) ) {
			return $params;
		}

		Status::progress( 'database', 25, __( 'Importing database…', PLS_SITE_MOVE_TEXT_DOMAIN ) );

		$extract_dir = $params['extract_dir'] ?? '';
		$sql_file    = $extract_dir . '/' . PLS_SITE_MOVE_ARCHIVE_DATABASE;

		if ( ! file_exists( $sql_file ) ) {
			Logger::error( 'database.sql not found in: ' . $extract_dir, 'database' );
			Status::error( __( 'Database file not found in archive.', PLS_SITE_MOVE_TEXT_DOMAIN ) );
			$params['_error'] = true;
			return $params;
		}

		$source_prefix = '';
		$meta_file = $extract_dir . '/' . PLS_SITE_MOVE_ARCHIVE_META;
		if ( file_exists( $meta_file ) ) {
			$meta = json_decode( file_get_contents( $meta_file ), true );
			$params['source_url'] = rtrim( $meta['site_url'] ?? '', '/' );
			$source_prefix = (string) ( $meta['table_prefix'] ?? '' );
			Logger::info( 'Source site : ' . $params['source_url'], 'database' );
			Logger::info( 'Source WP   : ' . ( $meta['wp_version'] ?? '?' ) . '   PHP: ' . ( $meta['php_version'] ?? '?' ), 'database' );
			if ( $source_prefix ) {
				Logger::info( 'Source prefix: ' . $source_prefix, 'database' );
			}
		}

		$sql_size = filesize( $sql_file );
		Logger::info( 'Executing database.sql (' . pls_site_move_format_bytes( $sql_size ) . ')', 'database' );

		$stats = self::execute_sql_file( $sql_file );

		Logger::info( "Executed {$stats['ok']} queries — {$stats['errors']} errors", 'database' );

		if ( $stats['errors'] > 0 ) {
			Logger::warn( 'Some queries failed — check errors above', 'database' );
		}

		global $wpdb;
		$dest_prefix = $wpdb->prefix;

		// Fallback: detect source prefix from dump if meta didn't carry it.
		if ( $source_prefix === '' ) {
			$source_prefix = self::detect_prefix_from_dump( $sql_file );
		}

		if ( $source_prefix !== '' && $source_prefix !== $dest_prefix ) {
			Logger::info( "Rewriting table prefix: {$source_prefix} → {$dest_prefix}", 'database' );
			self::rename_prefix( $source_prefix, $dest_prefix );
		}

		Status::progress( 'database', 50, __( 'Database imported', PLS_SITE_MOVE_TEXT_DOMAIN ) );

		return $params;
	}

	/**
	 * Execute SQL dump using the raw mysqli connection — bypasses WordPress's
	 * apply_filters('query') hook which plugins (WooCommerce, Flatsome, etc.)
	 * may modify, corrupting % characters and other content.
	 *
	 * @return array{ok:int, errors:int}
	 */
	private static function execute_sql_file( string $sql_file ): array {
		global $wpdb;

		$dbh = $wpdb->dbh;

		// WordPress always uses mysqli in PHP 7+ / WP 6+
		if ( ! ( $dbh instanceof mysqli ) ) {
			// Fallback: unlikely, but use $wpdb->query() if raw handle unavailable
			return self::execute_with_wpdb( $sql_file );
		}

		// Set connection charset explicitly — same as mysqldump import
		mysqli_set_charset( $dbh, 'utf8mb4' );
		mysqli_query( $dbh, 'SET NAMES utf8mb4' );
		mysqli_query( $dbh, 'SET FOREIGN_KEY_CHECKS=0' );
		mysqli_query( $dbh, 'SET SQL_MODE="NO_AUTO_VALUE_ON_ZERO"' );
		mysqli_query( $dbh, 'SET time_zone="+00:00"' );

		$handle = fopen( $sql_file, 'rb' );
		if ( ! $handle ) {
			return [ 'ok' => 0, 'errors' => 1 ];
		}

		$query  = '';
		$ok     = 0;
		$errors = 0;

		while ( ( $line = fgets( $handle ) ) !== false ) {
			$line    = str_replace( "\r", '', $line ); // normalise Windows \r\n
			$trimmed = ltrim( $line );

			if ( $trimmed === '' || $trimmed === "\n" || $trimmed[0] === '-' || $trimmed[0] === '#' ) {
				continue;
			}

			$query .= $line;

			if ( substr( rtrim( $line ), -1 ) === ';' ) {
				$q = rtrim( trim( $query ), ';' );

				if ( $q !== '' ) {
					// Direct mysqli — no WordPress query filter, no % mangling
					$result = mysqli_query( $dbh, $q );
					if ( $result === false ) {
						$errors++;
						$err     = mysqli_error( $dbh );
						$preview = substr( $q, 0, 300 );
						Logger::error( "Query failed: {$err} | SQL: {$preview}", 'database' );
					} else {
						$ok++;
					}
				}

				$query = '';
			}
		}

		fclose( $handle );

		mysqli_query( $dbh, 'SET FOREIGN_KEY_CHECKS=1' );

		return [ 'ok' => $ok, 'errors' => $errors ];
	}

	/**
	 * Best-effort detection of the source table prefix from a CREATE TABLE line,
	 * by finding the WordPress core "options" table (…options).
	 */
	private static function detect_prefix_from_dump( string $sql_file ): string {
		$handle = fopen( $sql_file, 'rb' );
		if ( ! $handle ) {
			return '';
		}
		$prefix = '';
		while ( ( $line = fgets( $handle ) ) !== false ) {
			if ( preg_match( '/CREATE TABLE [`"]?([A-Za-z0-9_]+?)options[`"]?\s*\(/i', $line, $m ) ) {
				$prefix = $m[1];
				break;
			}
		}
		fclose( $handle );
		return $prefix;
	}

	/**
	 * Rename every table starting with $from prefix to use $to prefix.
	 */
	private static function rename_prefix( string $from, string $to ) {
		global $wpdb;
		$dbh   = $wpdb->dbh;
		$like  = $wpdb->esc_like( $from ) . '%';
		$tables = $wpdb->get_col( $wpdb->prepare( 'SHOW TABLES LIKE %s', $like ) );

		foreach ( $tables as $old_name ) {
			// Only rewrite the leading prefix, once.
			if ( strpos( $old_name, $from ) !== 0 ) {
				continue;
			}
			$new_name = $to . substr( $old_name, strlen( $from ) );
			if ( $new_name === $old_name ) {
				continue;
			}
			// Drop a pre-existing destination table so RENAME doesn't fail.
			if ( $dbh instanceof mysqli ) {
				mysqli_query( $dbh, "DROP TABLE IF EXISTS `{$new_name}`" );
				$ok = mysqli_query( $dbh, "RENAME TABLE `{$old_name}` TO `{$new_name}`" );
			} else {
				$wpdb->query( "DROP TABLE IF EXISTS `{$new_name}`" );
				$ok = $wpdb->query( "RENAME TABLE `{$old_name}` TO `{$new_name}`" );
			}
			if ( $ok === false ) {
				Logger::error( "Failed to rename {$old_name} → {$new_name}", 'database' );
			} else {
				Logger::debug( "Renamed {$old_name} → {$new_name}", 'database' );
			}
		}
	}

	/** Fallback when raw mysqli handle is unavailable. */
	private static function execute_with_wpdb( string $sql_file ): array {
		global $wpdb;

		$prev = $wpdb->suppress_errors( true );
		$wpdb->query( 'SET NAMES utf8mb4' );
		$wpdb->query( 'SET FOREIGN_KEY_CHECKS=0' );

		$handle = fopen( $sql_file, 'rb' );
		if ( ! $handle ) {
			$wpdb->suppress_errors( $prev );
			return [ 'ok' => 0, 'errors' => 1 ];
		}

		$query  = '';
		$ok     = 0;
		$errors = 0;

		while ( ( $line = fgets( $handle ) ) !== false ) {
			$line    = str_replace( "\r", '', $line );
			$trimmed = ltrim( $line );

			if ( $trimmed === '' || $trimmed === "\n" || $trimmed[0] === '-' || $trimmed[0] === '#' ) {
				continue;
			}

			$query .= $line;

			if ( substr( rtrim( $line ), -1 ) === ';' ) {
				$q = rtrim( trim( $query ), ';' );
				if ( $q !== '' ) {
					if ( false === $wpdb->query( $q ) ) {
						$errors++;
						Logger::error( 'Query failed: ' . $wpdb->last_error . ' | SQL: ' . substr( $q, 0, 300 ), 'database' );
					} else {
						$ok++;
					}
				}
				$query = '';
			}
		}

		fclose( $handle );
		$wpdb->query( 'SET FOREIGN_KEY_CHECKS=1' );
		$wpdb->suppress_errors( $prev );

		return [ 'ok' => $ok, 'errors' => $errors ];
	}
}
