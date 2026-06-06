<?php
if ( ! defined( 'ABSPATH' ) ) {
	die( 'Kangaroos cannot jump here' );
}

class ImportBackup {

	public static function execute( array $params ): array {
		if ( ! empty( $params['_error'] ) ) {
			return $params;
		}

		// User can opt out (e.g. low disk).
		if ( pls_site_move_get_settings( 'skip_pre_import_backup', false ) ) {
			Logger::info( 'Pre-import backup skipped (setting)', 'backup' );
			return $params;
		}

		Status::progress( 'backup', 22, __( 'Creating safety backup before import…', PLS_SITE_MOVE_TEXT_DOMAIN ) );

		// Disk check — pre-import backup roughly needs as much as the current site size.
		$free = @disk_free_space( PLS_SITE_MOVE_STORAGE_PATH );
		if ( $free !== false && $free < 200 * 1024 * 1024 ) { // < 200MB free → skip with warning
			Logger::warn( 'Low disk space — skipping pre-import backup', 'backup' );
			return $params;
		}

		$slug = 'pre-import-' . wp_date( 'Ymd-His' );

		// Run a nested full export into storage using the export pipeline.
		$export_params = [
			'export_id'    => $slug,
			'archive_slug' => $slug,
			'config'       => [
				'include_database'  => true,
				'include_media'     => true,
				'include_plugins'   => true,
				'include_themes'    => true,
				'include_muplugins' => true,
			],
			'_nested'      => true, // marker so we know this is an internal run
		];

		// Suppress the export's own Status::done so it doesn't end the import SSE early.
		add_filter( 'pls_site_move_suppress_status_done', '__return_true' );
		$result = apply_filters( 'pls_site_move_export', $export_params );
		remove_filter( 'pls_site_move_suppress_status_done', '__return_true' );

		$archive = $result['archive_file'] ?? '';
		if ( $archive && file_exists( $archive ) ) {
			$params['rollback_archive'] = basename( $archive );
			Backup::save_meta( $slug, [
				'type'        => 'pre-import',
				'created_for' => $params['source_url'] ?? '',
				'created'     => wp_date( 'c' ),
			] );
			History::log( 'backup', [
				'status'       => 'success',
				'archive_file' => basename( $archive ),
				'note'         => 'Automatic pre-import rollback snapshot',
			] );
			Logger::info( 'Pre-import backup created: ' . basename( $archive ), 'backup' );
		} else {
			Logger::warn( 'Pre-import backup did not produce an archive — continuing without rollback point', 'backup' );
		}

		return $params;
	}
}
