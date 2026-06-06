<?php
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	die( 'Kangaroos cannot jump here' );
}

// Remove all plugin options
$options = [
	'pls_site_move_version',
	'pls_site_move_secret_key',
	'pls_site_move_export_profiles',
	'pls_site_move_history',
	'pls_site_move_settings',
];

foreach ( $options as $option ) {
	delete_option( $option );
}

// Remove storage directory
$storage_path = WP_CONTENT_DIR . '/pls-site-move-backups';
if ( is_dir( $storage_path ) ) {
	$files = new RecursiveIteratorIterator(
		new RecursiveDirectoryIterator( $storage_path, RecursiveDirectoryIterator::SKIP_DOTS ),
		RecursiveIteratorIterator::CHILD_FIRST
	);
	foreach ( $files as $file ) {
		$file->isDir() ? rmdir( $file->getRealPath() ) : unlink( $file->getRealPath() );
	}
	rmdir( $storage_path );
}

// Clear any scheduled crons
$cron_hooks = [ 'pls_site_move_auto_backup', 'pls_site_move_cleanup_storage' ];
foreach ( $cron_hooks as $hook ) {
	$timestamp = wp_next_scheduled( $hook );
	if ( $timestamp ) {
		wp_unschedule_event( $timestamp, $hook );
	}
}
