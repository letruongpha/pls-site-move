<?php
if ( ! defined( 'ABSPATH' ) ) {
	die( 'Kangaroos cannot jump here' );
}

class ImportUrls {

	public static function execute( array $params ): array {
		if ( ! empty( $params['_error'] ) ) {
			return $params;
		}

		$source_url = rtrim( $params['source_url'] ?? '', '/' );
		$dest_url   = rtrim( $params['dest_url'] ?? '', '/' );

		if ( ! $source_url || $source_url === $dest_url ) {
			Status::progress( 'urls', 92, __( 'No URL replacement needed', PLS_SITE_MOVE_TEXT_DOMAIN ) );
			return $params;
		}

		Logger::info( "Replacing: {$source_url} → {$dest_url}", 'urls' );
		Status::progress( 'urls', 82, __( 'Replacing URLs…', PLS_SITE_MOVE_TEXT_DOMAIN ) );

		global $wpdb;

		$replacer = new UrlReplacer();
		$replacer->add_pair( $source_url, $dest_url );

		// Also swap http↔https variant so http://old.com → https://new.com works
		$source_http  = str_replace( 'https://', 'http://', $source_url );
		$source_https = str_replace( 'http://', 'https://', $source_url );
		if ( $source_http !== $source_url ) {
			$replacer->add_pair( $source_http, $dest_url );
			Logger::info( "Also replacing http variant: {$source_http}", 'urls' );
		} elseif ( $source_https !== $source_url ) {
			$replacer->add_pair( $source_https, $dest_url );
			Logger::info( "Also replacing https variant: {$source_https}", 'urls' );
		}

		$tables        = $wpdb->get_results( 'SHOW TABLES', ARRAY_N );
		$total         = count( $tables );
		$i             = 0;
		$updated_total = 0;

		foreach ( $tables as $row ) {
			$table = $row[0];
			$i++;
			$pct = 82 + (int) ( ( $i / max( $total, 1 ) ) * 10 );
			Status::progress( 'urls', $pct, sprintf( __( 'Updating %s…', PLS_SITE_MOVE_TEXT_DOMAIN ), $table ) );
			$updated = self::replace_in_table( $table, $replacer );
			if ( $updated > 0 ) {
				Logger::debug( "  {$table}: {$updated} rows updated", 'urls' );
				$updated_total += $updated;
			}
		}

		Logger::info( "URL replacement done: {$updated_total} rows updated across {$total} tables", 'urls' );
		wp_cache_flush();

		Status::progress( 'urls', 93, __( 'URLs replaced', PLS_SITE_MOVE_TEXT_DOMAIN ) );

		return $params;
	}

	private static function replace_in_table( $table, UrlReplacer $replacer ): int {
		global $wpdb;

		$columns = $wpdb->get_results( "DESCRIBE `{$table}`", ARRAY_A );
		if ( ! $columns ) {
			return 0;
		}

		$text_cols   = [];
		$primary_key = null;

		foreach ( $columns as $col ) {
			$type = strtolower( $col['Type'] );
			if ( strpos( $type, 'text' ) !== false || strpos( $type, 'varchar' ) !== false || strpos( $type, 'char' ) !== false ) {
				$text_cols[] = $col['Field'];
			}
			if ( $col['Key'] === 'PRI' && $primary_key === null ) {
				$primary_key = $col['Field'];
			}
		}

		if ( empty( $text_cols ) || ! $primary_key ) {
			return 0;
		}

		$offset  = 0;
		$batch   = 200;
		$updated = 0;

		do {
			$rows = $wpdb->get_results(
				$wpdb->prepare( "SELECT * FROM `{$table}` LIMIT %d OFFSET %d", $batch, $offset ),
				ARRAY_A
			);

			if ( ! $rows ) {
				break;
			}

			foreach ( $rows as $row ) {
				$changes = [];
				foreach ( $text_cols as $col ) {
					if ( ! isset( $row[ $col ] ) || $row[ $col ] === null ) {
						continue;
					}
					$new_val = $replacer->replace( $row[ $col ] );
					if ( $new_val !== $row[ $col ] ) {
						$changes[ $col ] = $new_val;
					}
				}
				if ( $changes ) {
					$wpdb->update( $table, $changes, [ $primary_key => $row[ $primary_key ] ] );
					$updated++;
				}
			}

			$offset += $batch;
		} while ( count( $rows ) === $batch );

		return $updated;
	}
}
