<?php
if ( ! defined( 'ABSPATH' ) ) {
	die( 'Kangaroos cannot jump here' );
}

class ExportProfile {

	public static function all() {
		$profiles = get_option( PLS_SITE_MOVE_OPTION_PROFILES, [] );

		// Add built-in profiles if none exist
		if ( empty( $profiles ) ) {
			return self::default_profiles();
		}

		return $profiles;
	}

	public static function save( array $data ) {
		$profiles = get_option( PLS_SITE_MOVE_OPTION_PROFILES, [] );

		$profile = [
			'id'      => $data['id'] ?? pls_site_move_unique_id(),
			'name'    => sanitize_text_field( $data['name'] ?? 'Untitled Profile' ),
			'config'  => $data['config'] ?? [],
			'created' => current_time( 'c' ),
		];

		// Update existing or append
		$found = false;
		foreach ( $profiles as &$p ) {
			if ( $p['id'] === $profile['id'] ) {
				$p     = $profile;
				$found = true;
				break;
			}
		}
		if ( ! $found ) {
			$profiles[] = $profile;
		}

		update_option( PLS_SITE_MOVE_OPTION_PROFILES, $profiles );
		return $profile;
	}

	public static function delete( $id ) {
		$profiles = get_option( PLS_SITE_MOVE_OPTION_PROFILES, [] );
		$profiles = array_values( array_filter( $profiles, fn( $p ) => $p['id'] !== $id ) );
		update_option( PLS_SITE_MOVE_OPTION_PROFILES, $profiles );
	}

	public static function get( $id ) {
		$profiles = get_option( PLS_SITE_MOVE_OPTION_PROFILES, [] );
		foreach ( $profiles as $profile ) {
			if ( $profile['id'] === $id ) {
				return $profile;
			}
		}
		return null;
	}

	private static function default_profiles() {
		return [
			[
				'id'       => 'full',
				'name'     => __( 'Full Backup', PLS_SITE_MOVE_TEXT_DOMAIN ),
				'builtin'  => true,
				'config'   => [ 'include_database' => true, 'include_media' => true, 'include_plugins' => true, 'include_themes' => true ],
			],
			[
				'id'       => 'db_only',
				'name'     => __( 'Database Only', PLS_SITE_MOVE_TEXT_DOMAIN ),
				'builtin'  => true,
				'config'   => [ 'include_database' => true, 'include_media' => false, 'include_plugins' => false, 'include_themes' => false ],
			],
			[
				'id'       => 'media_only',
				'name'     => __( 'Media Only', PLS_SITE_MOVE_TEXT_DOMAIN ),
				'builtin'  => true,
				'config'   => [ 'include_database' => false, 'include_media' => true, 'include_plugins' => false, 'include_themes' => false ],
			],
			[
				'id'       => 'lightweight',
				'name'     => __( 'Lightweight (no media)', PLS_SITE_MOVE_TEXT_DOMAIN ),
				'builtin'  => true,
				'config'   => [ 'include_database' => true, 'include_media' => false, 'include_plugins' => true, 'include_themes' => true ],
			],
		];
	}
}
