<?php
if ( ! defined( 'ABSPATH' ) ) {
	die( 'Kangaroos cannot jump here' );
}

class SettingsController {

	public static function get( $request ) {
		global $wpdb;

		$upload_dir   = wp_upload_dir();
		$storage_path = PLS_SITE_MOVE_STORAGE_PATH;
		$free_space   = function_exists( 'disk_free_space' ) ? disk_free_space( ABSPATH ) : null;
		$total_space  = function_exists( 'disk_total_space' ) ? disk_total_space( ABSPATH ) : null;

		return rest_ensure_response( pls_site_move_get_settings() + [
			'storage_path' => $storage_path,
			'sysinfo'      => [
				'wp_version'     => get_bloginfo( 'version' ),
				'php_version'    => PHP_VERSION,
				'mysql_version'  => $wpdb->db_version(),
				'php_memory_limit'  => ini_get( 'memory_limit' ),
				'wp_memory_limit'   => WP_MEMORY_LIMIT,
				'max_execution_time' => ini_get( 'max_execution_time' ) . 's',
				'upload_max_filesize' => ini_get( 'upload_max_filesize' ),
				'post_max_size'      => ini_get( 'post_max_size' ),
				'max_input_vars'     => ini_get( 'max_input_vars' ),
				'server_software'    => $_SERVER['SERVER_SOFTWARE'] ?? '',
				'disk_free'          => $free_space  !== null ? self::format_bytes( $free_space )  : '–',
				'disk_total'         => $total_space !== null ? self::format_bytes( $total_space ) : '–',
				'uploads_path'       => $upload_dir['basedir'],
				'plugin_version'     => PLS_SITE_MOVE_VERSION,
				'rest_url'           => rest_url( PLS_SITE_MOVE_REST_NAMESPACE ),
			],
		] );
	}

	private static function format_bytes( $bytes ) {
		if ( $bytes >= 1073741824 ) return round( $bytes / 1073741824, 1 ) . ' GB';
		if ( $bytes >= 1048576    ) return round( $bytes / 1048576,    1 ) . ' MB';
		return round( $bytes / 1024, 0 ) . ' KB';
	}

	public static function update( $request ) {
		$params   = $request->get_json_params();
		$allowed  = [ 'backup_path', 'notification_email', 'max_backups', 'auto_backup_schedule' ];

		foreach ( $allowed as $key ) {
			if ( isset( $params[ $key ] ) ) {
				pls_site_move_update_settings( $key, sanitize_text_field( $params[ $key ] ) );
			}
		}

		return rest_ensure_response( [ 'saved' => true ] );
	}
}
