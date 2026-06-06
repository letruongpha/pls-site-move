<?php
if ( ! defined( 'ABSPATH' ) ) {
	die( 'Kangaroos cannot jump here' );
}

class ExportContent {

	public static function execute( array $params ): array {
		if ( ! empty( $params['_error'] ) ) { return $params; }

		$config = $params['config'] ?? [];
		$dest   = $params['export_dir'];

		$sources = [];

		if ( ! empty( $config['include_plugins'] ) && is_dir( WP_PLUGIN_DIR ) ) {
			$sources[] = [
				'src'      => WP_PLUGIN_DIR,
				'dst'      => $dest . '/wp-content/plugins',
				'label'    => 'plugins',
				// Exclude the migration plugin from its own export
				'excludes' => [ dirname( PLS_SITE_MOVE_PLUGIN_BASENAME ) ],
			];
		}

		if ( ! empty( $config['include_themes'] ) && is_dir( get_theme_root() ) ) {
			$sources[] = [
				'src'      => get_theme_root(),
				'dst'      => $dest . '/wp-content/themes',
				'label'    => 'themes',
				'excludes' => [],
			];
		}

		if ( ! empty( $config['include_muplugins'] ) && defined( 'WPMU_PLUGIN_DIR' ) && is_dir( WPMU_PLUGIN_DIR ) ) {
			$sources[] = [
				'src'      => WPMU_PLUGIN_DIR,
				'dst'      => $dest . '/wp-content/mu-plugins',
				'label'    => 'mu-plugins',
				'excludes' => [],
			];
		}

		$total   = count( $sources );
		$current = 0;

		foreach ( $sources as $s ) {
			$current++;
			$pct = 42 + (int) ( ( $current / max( $total, 1 ) ) * 8 );
			Logger::info( "Copying {$s['label']} from {$s['src']}", 'content' );
			Status::progress( 'content', $pct, sprintf( __( 'Copying %s…', PLS_SITE_MOVE_TEXT_DOMAIN ), $s['label'] ) );
			self::copy_dir( $s['src'], $s['dst'], $s['excludes'] );
			Logger::info( "{$s['label']} copied", 'content' );
		}

		Status::progress( 'content', 50, __( 'Content files ready', PLS_SITE_MOVE_TEXT_DOMAIN ) );

		return $params;
	}

	private static function copy_dir( $src, $dst, array $excludes = [] ) {
		try {
			$iter = new RecursiveIteratorIterator(
				new RecursiveDirectoryIterator( $src, RecursiveDirectoryIterator::SKIP_DOTS ),
				RecursiveIteratorIterator::LEAVES_ONLY
			);

			foreach ( $iter as $file ) {
				if ( ! $file->isFile() ) {
					continue;
				}

				$sub = $iter->getSubPathname();

				// Check top-level exclusions (e.g. skip pls-site-move/ inside plugins/)
				$top = strtok( str_replace( '\\', '/', $sub ), '/' );
				if ( in_array( $top, $excludes, true ) ) {
					continue;
				}

				$target = $dst . DIRECTORY_SEPARATOR . $sub;
				wp_mkdir_p( dirname( $target ) );
				copy( $file->getRealPath(), $target );
			}
		} catch ( Exception $e ) {
			// Skip unreadable directories silently
		}
	}
}
