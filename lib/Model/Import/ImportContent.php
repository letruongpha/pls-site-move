<?php
if ( ! defined( 'ABSPATH' ) ) {
	die( 'Kangaroos cannot jump here' );
}

class ImportContent {

	public static function execute( array $params ): array {
		if ( ! empty( $params['_error'] ) ) {
			return $params;
		}

		Status::progress( 'content', 55, __( 'Restoring files…', PLS_SITE_MOVE_TEXT_DOMAIN ) );

		$extract_dir = $params['extract_dir'] ?? '';

		if ( ! $extract_dir || ! is_dir( $extract_dir ) ) {
			return $params;
		}

		// Verify archive trust via manifest HMAC signature.
		$untrusted = true;
		$meta_path     = $extract_dir . '/' . PLS_SITE_MOVE_ARCHIVE_META;
		$manifest_path = $extract_dir . '/' . PLS_SITE_MOVE_ARCHIVE_MANIFEST;
		if ( file_exists( $meta_path ) && file_exists( $manifest_path ) ) {
			$meta          = json_decode( (string) file_get_contents( $meta_path ), true );
			$manifest_json = (string) file_get_contents( $manifest_path );
			$expected_sig  = hash_hmac( 'sha256', $manifest_json, pls_site_move_get_secret() );
			if ( is_array( $meta ) && ! empty( $meta['manifest_sig'] )
				&& hash_equals( $expected_sig, (string) $meta['manifest_sig'] ) ) {
				$untrusted = false;
			}
		}
		if ( $untrusted ) {
			Logger::warn( 'Archive is not signed by this site — importing in untrusted mode (executable files in uploads will be skipped)', 'content' );
		}

		$upload = wp_upload_dir();

		$mappings = [
			'plugins'   => [ $extract_dir . '/wp-content/plugins',    WP_PLUGIN_DIR ],
			'themes'    => [ $extract_dir . '/wp-content/themes',     get_theme_root() ],
			'uploads'   => [ $extract_dir . '/wp-content/uploads',    $upload['basedir'] ],
		];

		if ( defined( 'WPMU_PLUGIN_DIR' ) ) {
			$mappings['mu-plugins'] = [ $extract_dir . '/wp-content/mu-plugins', WPMU_PLUGIN_DIR ];
		}

		foreach ( $mappings as $label => [ $src, $dst ] ) {
			if ( is_dir( $src ) ) {
				Logger::info( "Restoring {$label}: {$src} → {$dst}", 'content' );
				Status::progress( 'content', 58, sprintf( __( 'Restoring %s…', PLS_SITE_MOVE_TEXT_DOMAIN ), $label ) );
				// Uploads must never contain executable files. Always block them there.
				$block_exec = ( $label === 'uploads' );
				self::copy_dir( $src, $dst, $block_exec );
				Logger::info( "{$label} restored", 'content' );
			}
		}

		Status::progress( 'content', 70, __( 'Files restored', PLS_SITE_MOVE_TEXT_DOMAIN ) );

		return $params;
	}

	private static function copy_dir( $src, $dst, $block_exec = false ) {
		$dst_real = wp_normalize_path( rtrim( $dst, '/\\' ) );
		try {
			$iter = new RecursiveIteratorIterator(
				new RecursiveDirectoryIterator( $src, RecursiveDirectoryIterator::SKIP_DOTS ),
				RecursiveIteratorIterator::LEAVES_ONLY
			);
			foreach ( $iter as $file ) {
				if ( ! $file->isFile() ) {
					continue;
				}
				$subpath = $iter->getSubPathname();

				// Block executable files where they must never appear (uploads).
				if ( $block_exec && pls_site_move_is_executable_ext( $subpath ) ) {
					Logger::warn( "Skipped executable file in uploads: {$subpath}", 'content' );
					continue;
				}

				$target      = $dst . DIRECTORY_SEPARATOR . $subpath;
				$target_norm = wp_normalize_path( $target );

				// Containment guard — never write outside the destination root.
				if ( strpos( $target_norm, $dst_real . '/' ) !== 0 ) {
					Logger::warn( "Skipped file escaping destination: {$subpath}", 'content' );
					continue;
				}

				wp_mkdir_p( dirname( $target ) );
				if ( ! copy( $file->getRealPath(), $target ) ) {
					Logger::warn( "Failed to copy: {$subpath}", 'content' );
				}
			}
		} catch ( Exception $e ) {
			Logger::warn( 'copy_dir error: ' . $e->getMessage(), 'content' );
		}
	}
}
