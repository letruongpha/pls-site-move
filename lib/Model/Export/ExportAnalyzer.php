<?php
if ( ! defined( 'ABSPATH' ) ) {
	die( 'Kangaroos cannot jump here' );
}

class ExportAnalyzer {

	public static function analyze() {
		global $wpdb;

		$report = [
			'sizes'    => [],
			'counts'   => [],
			'warnings' => [],
			'estimate' => [],
		];

		// Database size
		$db_size = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT SUM(data_length + index_length) FROM information_schema.TABLES WHERE table_schema = %s",
				DB_NAME
			)
		);
		$report['sizes']['database'] = $db_size;

		// Table breakdown for bloat detection
		$tables = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT table_name, data_length + index_length AS size, table_rows
				 FROM information_schema.TABLES
				 WHERE table_schema = %s ORDER BY size DESC",
				DB_NAME
			),
			ARRAY_A
		);

		foreach ( $tables as $table ) {
			if ( (int) $table['size'] > PLS_SITE_MOVE_LARGE_TABLE_THRESHOLD ) {
				$report['warnings'][] = [
					'type'    => 'large_table',
					'table'   => $table['table_name'],
					'size'    => (int) $table['size'],
					'size_fmt'=> pls_site_move_format_bytes( $table['size'] ),
					'message' => sprintf( 'Table %s is %s — consider excluding revisions/spam.', $table['table_name'], pls_site_move_format_bytes( $table['size'] ) ),
				];
			}
		}

		// Upload directory size
		$upload_dir   = wp_upload_dir();
		$media_size   = self::dir_size( $upload_dir['basedir'] );
		$report['sizes']['media'] = $media_size;

		// Plugins size
		$plugins_size = self::dir_size( WP_PLUGIN_DIR );
		$report['sizes']['plugins'] = $plugins_size;

		// Themes size
		$themes_size = self::dir_size( get_theme_root() );
		$report['sizes']['themes'] = $themes_size;

		// Counts
		$report['counts']['posts']   = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_status = 'publish'" );
		$report['counts']['media']   = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'attachment'" );
		$report['counts']['users']   = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->users}" );
		// Clear WP object cache so get_plugins() rescans disk on every analyze call
		wp_cache_delete( 'plugins', 'plugins' );
		$report['counts']['plugins'] = count( get_plugins() );
		$report['counts']['themes']  = count( wp_get_themes() );

		// Total & estimate (compressed ~60% of raw)
		$total_raw = $db_size + $media_size + $plugins_size + $themes_size;
		$report['sizes']['total_raw']      = $total_raw;
		$report['sizes']['total_raw_fmt']  = pls_site_move_format_bytes( $total_raw );
		$report['estimate']['archive_size']     = (int) ( $total_raw * 0.6 );
		$report['estimate']['archive_size_fmt'] = pls_site_move_format_bytes( $total_raw * 0.6 );

		// Format all sizes
		foreach ( $report['sizes'] as $k => $v ) {
			if ( ! str_ends_with( $k, '_fmt' ) ) {
				$report['sizes'][ $k . '_fmt' ] = pls_site_move_format_bytes( $v );
			}
		}

		return $report;
	}

	private static function dir_size( $path ) {
		if ( ! is_dir( $path ) ) {
			return 0;
		}
		$size = 0;
		try {
			$iter = new RecursiveIteratorIterator(
				new RecursiveDirectoryIterator( $path, RecursiveDirectoryIterator::SKIP_DOTS ),
				RecursiveIteratorIterator::LEAVES_ONLY
			);
			foreach ( $iter as $file ) {
				if ( $file->isFile() ) {
					$file_size = $file->getSize();
					$size     += $file_size;
					if ( $file_size > PLS_SITE_MOVE_LARGE_FILE_THRESHOLD ) {
						// Large file — caller's report['warnings'] would need this
						// For now just accumulate size
					}
				}
			}
		} catch ( Exception $e ) {
			// Skip directories we can't read
		}
		return $size;
	}
}
