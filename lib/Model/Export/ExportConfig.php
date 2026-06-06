<?php
if ( ! defined( 'ABSPATH' ) ) {
	die( 'Kangaroos cannot jump here' );
}

class ExportConfig {

	public static function execute( array $params ): array {
		if ( ! empty( $params['_error'] ) ) { return $params; }

		// Merge defaults with user config
		$params['config'] = array_merge( self::defaults(), $params['config'] ?? [] );

		// Generate human-readable archive slug: site-date-time-type-suffix.
		// Honor a caller-supplied slug (e.g. the pre-import rollback snapshot uses a
		// fixed "pre-import-*" name so cleanup_old() can exclude it from the cap).
		if ( empty( $params['archive_slug'] ) ) {
			$params['archive_slug'] = self::make_slug( $params['config'] );
		}

		// Write profile.json to export dir
		$profile_file = $params['export_dir'] . '/' . PLS_SITE_MOVE_ARCHIVE_PROFILE;
		file_put_contents( $profile_file, wp_json_encode( $params['config'] ) );

		// Write meta.json
		global $wpdb;
		$meta = [
			'php_version'  => PHP_VERSION,
			'wp_version'   => get_bloginfo( 'version' ),
			'mysql_version'=> self::mysql_version(),
			'site_url'     => get_site_url(),
			'export_time'  => current_time( 'c' ),
			'plugin_version' => PLS_SITE_MOVE_VERSION,
			'table_prefix' => $wpdb->prefix,
		];
		$meta_file = $params['export_dir'] . '/' . PLS_SITE_MOVE_ARCHIVE_META;
		file_put_contents( $meta_file, wp_json_encode( $meta ) );

		$flags = [];
		foreach ( [ 'include_database', 'include_media', 'include_plugins', 'include_themes', 'include_muplugins' ] as $k ) {
			if ( ! empty( $params['config'][ $k ] ) ) {
				$flags[] = str_replace( 'include_', '', $k );
			}
		}
		Logger::info( 'Including: ' . implode( ', ', $flags ), 'config' );
		if ( ! empty( $params['config']['exclude_revisions'] ) ) {
			Logger::info( 'Excluding post revisions', 'config' );
		}

		Status::progress( 'config', 10, __( 'Configuration ready', PLS_SITE_MOVE_TEXT_DOMAIN ) );

		return $params;
	}

	private static function defaults() {
		return [
			'include_database'  => true,
			'include_media'     => true,
			'include_plugins'   => true,
			'include_themes'    => true,
			'include_muplugins' => true,
			// Export everything by default — no data left behind
			'exclude_spam'      => false,
			'exclude_revisions' => false,
			'replacements'      => [],
		];
	}

	private static function make_slug( array $config ): string {
		$host = wp_parse_url( get_site_url(), PHP_URL_HOST );
		$site = strtolower( preg_replace( '/[^a-zA-Z0-9]+/', '-', $host ) );
		$site = trim( $site, '-' );

		$has_db    = ! empty( $config['include_database'] );
		$has_media = ! empty( $config['include_media'] );
		if ( $has_db && $has_media ) {
			$type = 'fullbackup';
		} elseif ( $has_db ) {
			$type = 'sql';
		} elseif ( $has_media ) {
			$type = 'media';
		} else {
			$type = 'files';
		}

		$date   = wp_date( 'Ymd-His' );
		$suffix = strtolower( substr( base_convert( bin2hex( random_bytes( 9 ) ), 16, 36 ), 0, 12 ) );

		return "{$site}-{$date}-{$type}-{$suffix}";
	}

	private static function mysql_version() {
		global $wpdb;
		return $wpdb->get_var( 'SELECT VERSION()' );
	}
}
