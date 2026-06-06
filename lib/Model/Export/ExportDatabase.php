<?php
if ( ! defined( 'ABSPATH' ) ) {
	die( 'Kangaroos cannot jump here' );
}

class ExportDatabase {

	// Rows per INSERT batch. Kept small so each statement stays under
	// MySQL's max_allowed_packet (commonly 1–4 MB on shared hosts).
	const BATCH_SIZE = 100;

	public static function execute( array $params ): array {
		if ( empty( $params['config']['include_database'] ) ) {
			return $params;
		}

		Status::progress( 'database', 20, __( 'Exporting database…', PLS_SITE_MOVE_TEXT_DOMAIN ) );

		global $wpdb;

		$sql_file = $params['export_dir'] . '/' . PLS_SITE_MOVE_ARCHIVE_DATABASE;

		// Binary mode: prevents Windows text mode converting \n → \r\n
		$handle = fopen( $sql_file, 'wb' );
		if ( ! $handle ) {
			Logger::error( 'Cannot open database.sql for writing: ' . $sql_file, 'database' );
			Status::error( __( 'Cannot write database file. Check storage directory permissions.', PLS_SITE_MOVE_TEXT_DOMAIN ) );
			$params['_error'] = true;
			return $params;
		}

		$dbh_main = $wpdb->dbh;
		$charset  = ( $dbh_main instanceof mysqli )
			? ( mysqli_character_set_name( $dbh_main ) ?: 'utf8mb4' )
			: 'utf8mb4';

		// Consistent snapshot so multi-table dump is point-in-time (InnoDB).
		if ( $dbh_main instanceof mysqli ) {
			@mysqli_query( $dbh_main, 'SET SESSION TRANSACTION ISOLATION LEVEL REPEATABLE READ' );
			@mysqli_query( $dbh_main, 'START TRANSACTION WITH CONSISTENT SNAPSHOT' );
		}

		// Header — charset declaration ensures correct encoding on import
		$header = implode( "\n", [
			'-- PLS Site Move DB Export',
			'-- Generated : ' . current_time( 'mysql' ),
			'-- Site      : ' . get_site_url(),
			'-- WP        : ' . get_bloginfo( 'version' ),
			'-- PHP        : ' . PHP_VERSION,
			'',
			'SET FOREIGN_KEY_CHECKS=0;',
			'SET SQL_MODE="NO_AUTO_VALUE_ON_ZERO";',
			'SET time_zone="+00:00";',
			'',
			'/*!40101 SET NAMES ' . $charset . ' */;',
			'/*!40101 SET CHARACTER SET ' . $charset . ' */;',
			'',
		] );
		fwrite( $handle, $header );

		$tables  = $wpdb->get_results( 'SHOW TABLES', ARRAY_N );
		$total   = count( $tables );
		$current = 0;

		Logger::info( "Exporting {$total} tables", 'database' );

		foreach ( $tables as $table ) {
			$table_name = $table[0];
			$current++;

			if ( ! empty( $params['config']['exclude_tables'] ) && in_array( $table_name, $params['config']['exclude_tables'], true ) ) {
				Logger::debug( "Skipped (excluded): {$table_name}", 'database' );
				continue;
			}

			$row_count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM `{$table_name}`" );
			Logger::debug( "Table {$table_name}: {$row_count} rows", 'database' );

			self::dump_table( $handle, $table_name, $wpdb, $params['config'] );

			$pct = 20 + (int) ( ( $current / $total ) * 20 );
			Status::progress( 'database', $pct, sprintf( __( 'Exporting table: %s (%d rows)', PLS_SITE_MOVE_TEXT_DOMAIN ), $table_name, $row_count ) );
		}

		fwrite( $handle, "\nSET FOREIGN_KEY_CHECKS=1;\n" );

		if ( $dbh_main instanceof mysqli ) {
			@mysqli_query( $dbh_main, 'COMMIT' );
		}

		fclose( $handle );

		$db_size = filesize( $sql_file );
		Logger::info( 'database.sql written: ' . pls_site_move_format_bytes( $db_size ), 'database' );

		$params['db_file'] = $sql_file;

		Status::progress( 'database', 40, __( 'Database exported', PLS_SITE_MOVE_TEXT_DOMAIN ) );

		return $params;
	}

	private static function dump_table( $handle, $table_name, $wpdb, array $config ) {
		// DDL
		$create = $wpdb->get_row( "SHOW CREATE TABLE `{$table_name}`", ARRAY_N );
		fwrite( $handle, "\n-- Table: {$table_name}\n" );
		fwrite( $handle, "DROP TABLE IF EXISTS `{$table_name}`;\n" );
		fwrite( $handle, $create[1] . ";\n\n" );

		$where = self::build_where( $table_name, $config, $wpdb );

		// Use raw mysqli to bypass WordPress apply_filters('query') — same reason
		// as ImportDatabase. Avoids any plugin modifying SELECT output for % etc.
		$dbh     = $wpdb->dbh;
		$use_raw = ( $dbh instanceof mysqli );
		$batch   = self::BATCH_SIZE;

		// Find a single-column primary key for seek pagination.
		$pk = self::single_pk( $table_name, $wpdb );

		$total_rows = 0;

		if ( $pk !== null ) {
			// Seek pagination: WHERE pk > last ORDER BY pk LIMIT n — avoids O(n^2) OFFSET.
			$last_pk = null;
			do {
				$sql = "SELECT * FROM `{$table_name}`";
				$clauses = [];
				if ( $where ) {
					$clauses[] = $where;
				}
				if ( $last_pk !== null ) {
					$esc_pk = $use_raw ? mysqli_real_escape_string( $dbh, $last_pk ) : $wpdb->_real_escape( $last_pk );
					$clauses[] = "`{$pk}` > '{$esc_pk}'";
				}
				if ( $clauses ) {
					$sql .= ' WHERE ' . implode( ' AND ', $clauses );
				}
				$sql .= " ORDER BY `{$pk}` ASC LIMIT {$batch}";

				$rows = self::fetch_rows( $sql, $dbh, $use_raw, $wpdb );
				if ( empty( $rows ) ) {
					break;
				}

				self::write_insert( $handle, $table_name, $rows, $dbh, $use_raw, $wpdb );

				$last_row = end( $rows );
				$last_pk  = $last_row[ $pk ];
				$total_rows += count( $rows );
			} while ( count( $rows ) === $batch );
		} else {
			// Fallback: OFFSET pagination for tables without a single-column PK.
			$offset = 0;
			do {
				$sql = "SELECT * FROM `{$table_name}`";
				if ( $where ) {
					$sql .= " WHERE {$where}";
				}
				$sql .= " LIMIT {$batch} OFFSET {$offset}";

				$rows = self::fetch_rows( $sql, $dbh, $use_raw, $wpdb );
				if ( empty( $rows ) ) {
					break;
				}
				self::write_insert( $handle, $table_name, $rows, $dbh, $use_raw, $wpdb );
				$total_rows += count( $rows );
				$offset     += $batch;
			} while ( count( $rows ) === $batch );
		}

		if ( $total_rows > 0 ) {
			fwrite( $handle, "\n" );
		}
	}

	/** Returns the column name of a single-column PRIMARY KEY, or null. */
	private static function single_pk( $table_name, $wpdb ) {
		$keys = $wpdb->get_results( "SHOW KEYS FROM `{$table_name}` WHERE Key_name = 'PRIMARY'", ARRAY_A );
		if ( count( $keys ) === 1 ) {
			return $keys[0]['Column_name'];
		}
		return null; // composite PK or none → caller uses OFFSET
	}

	/** Fetch rows as associative arrays via raw mysqli or wpdb fallback. */
	private static function fetch_rows( $sql, $dbh, $use_raw, $wpdb ) {
		if ( $use_raw ) {
			$res  = mysqli_query( $dbh, $sql );
			$rows = [];
			if ( $res ) {
				while ( $row = mysqli_fetch_assoc( $res ) ) {
					$rows[] = $row;
				}
				mysqli_free_result( $res );
			}
			return $rows;
		}
		return $wpdb->get_results( $sql, ARRAY_A ) ?: [];
	}

	/** Write one multi-row INSERT for the given rows. */
	private static function write_insert( $handle, $table_name, array $rows, $dbh, $use_raw, $wpdb ) {
		$cols = '`' . implode( '`, `', array_keys( $rows[0] ) ) . '`';
		fwrite( $handle, "INSERT INTO `{$table_name}` ({$cols}) VALUES\n" );

		$values = [];
		foreach ( $rows as $row ) {
			$escaped = array_map( function ( $v ) use ( $wpdb, $dbh, $use_raw ) {
				if ( $v === null ) {
					return 'NULL';
				}
				$esc = $use_raw
					? mysqli_real_escape_string( $dbh, $v )
					: $wpdb->_real_escape( $v );
				return "'" . $esc . "'";
			}, $row );
			$values[] = '(' . implode( ', ', $escaped ) . ')';
		}

		fwrite( $handle, implode( ",\n", $values ) . ";\n" );
	}

	private static function build_where( $table_name, array $config, $wpdb ) {
		$conditions = [];

		if ( $table_name === $wpdb->posts ) {
			if ( ! empty( $config['exclude_revisions'] ) ) {
				$conditions[] = "post_type != 'revision'";
			}
			if ( ! empty( $config['exclude_spam'] ) ) {
				$conditions[] = "post_status != 'spam'";
			}
		}

		if ( $table_name === $wpdb->comments && ! empty( $config['exclude_spam'] ) ) {
			$conditions[] = "comment_approved != 'spam'";
		}

		return implode( ' AND ', $conditions );
	}
}
