<?php
if ( ! defined( 'ABSPATH' ) ) {
	die( 'Kangaroos cannot jump here' );
}

class RestController {

	public function __construct() {
		add_action( 'rest_api_init', [ $this, 'register_routes' ] );
	}

	public function register_routes() {
		// Export
		register_rest_route( PLS_SITE_MOVE_REST_NAMESPACE, '/export/analyze', [
			'methods'             => 'GET',
			'callback'            => [ 'ExportController', 'analyze' ],
			'permission_callback' => [ $this, 'can_export' ],
		] );

		register_rest_route( PLS_SITE_MOVE_REST_NAMESPACE, '/export/replacements', [
			'methods'             => 'GET',
			'callback'            => [ 'ExportController', 'get_replacements' ],
			'permission_callback' => [ $this, 'can_export' ],
		] );

		register_rest_route( PLS_SITE_MOVE_REST_NAMESPACE, '/export/profiles', [
			[
				'methods'             => 'GET',
				'callback'            => [ 'ExportController', 'list_profiles' ],
				'permission_callback' => [ $this, 'can_export' ],
			],
			[
				'methods'             => 'POST',
				'callback'            => [ 'ExportController', 'save_profile' ],
				'permission_callback' => [ $this, 'can_export' ],
			],
		] );

		register_rest_route( PLS_SITE_MOVE_REST_NAMESPACE, '/export/profiles/(?P<id>[a-zA-Z0-9_-]+)', [
			'methods'             => 'DELETE',
			'callback'            => [ 'ExportController', 'delete_profile' ],
			'permission_callback' => [ $this, 'can_export' ],
		] );

		register_rest_route( PLS_SITE_MOVE_REST_NAMESPACE, '/export/start', [
			'methods'             => 'POST',
			'callback'            => [ 'ExportController', 'start' ],
			'permission_callback' => [ $this, 'can_export' ],
		] );

		register_rest_route( PLS_SITE_MOVE_REST_NAMESPACE, '/export/run', [
			'methods'             => 'POST',
			'callback'            => [ 'ExportController', 'run' ],
			'permission_callback' => [ $this, 'can_export' ],
		] );

		register_rest_route( PLS_SITE_MOVE_REST_NAMESPACE, '/export/download', [
			'methods'             => 'GET',
			'callback'            => [ 'ExportController', 'download' ],
			'permission_callback' => [ $this, 'can_export' ],
		] );

		// Import
		register_rest_route( PLS_SITE_MOVE_REST_NAMESPACE, '/import/start', [
			'methods'             => 'POST',
			'callback'            => [ 'ImportController', 'start' ],
			'permission_callback' => [ $this, 'can_import' ],
		] );

		register_rest_route( PLS_SITE_MOVE_REST_NAMESPACE, '/import/run', [
			'methods'             => 'POST',
			'callback'            => [ 'ImportController', 'run' ],
			'permission_callback' => [ $this, 'can_import' ],
		] );

		register_rest_route( PLS_SITE_MOVE_REST_NAMESPACE, '/import/execute', [
			'methods'             => 'POST',
			'callback'            => [ 'ImportController', 'execute' ],
			'permission_callback' => [ $this, 'can_import' ],
		] );

		// Backups
		register_rest_route( PLS_SITE_MOVE_REST_NAMESPACE, '/backups', [
			'methods'             => 'GET',
			'callback'            => [ 'BackupsController', 'index' ],
			'permission_callback' => [ $this, 'can_export' ],
		] );

		register_rest_route( PLS_SITE_MOVE_REST_NAMESPACE, '/backups/(?P<id>[a-zA-Z0-9_-]+)', [
			'methods'             => 'DELETE',
			'callback'            => [ 'BackupsController', 'delete' ],
			'permission_callback' => [ $this, 'can_export' ],
		] );

		// History
		register_rest_route( PLS_SITE_MOVE_REST_NAMESPACE, '/history', [
			[
				'methods'             => 'GET',
				'callback'            => [ 'HistoryController', 'index' ],
				'permission_callback' => [ $this, 'can_export' ],
			],
			[
				'methods'             => 'DELETE',
				'callback'            => [ 'HistoryController', 'clear' ],
				'permission_callback' => [ $this, 'can_export' ],
			],
		] );

		register_rest_route( PLS_SITE_MOVE_REST_NAMESPACE, '/history/(?P<id>[a-zA-Z0-9_-]+)', [
			'methods'             => 'DELETE',
			'callback'            => [ 'HistoryController', 'delete' ],
			'permission_callback' => [ $this, 'can_export' ],
		] );

		// Logs
		register_rest_route( PLS_SITE_MOVE_REST_NAMESPACE, '/logs', [
			'methods'             => 'GET',
			'callback'            => [ $this, 'get_log' ],
			'permission_callback' => [ $this, 'can_export' ],
		] );

		// Settings
		register_rest_route( PLS_SITE_MOVE_REST_NAMESPACE, '/settings', [
			[
				'methods'             => 'GET',
				'callback'            => [ 'SettingsController', 'get' ],
				'permission_callback' => [ $this, 'is_admin' ],
			],
			[
				'methods'             => 'POST',
				'callback'            => [ 'SettingsController', 'update' ],
				'permission_callback' => [ $this, 'is_admin' ],
			],
		] );
	}

	public function get_log( $request ) {
		$lines = (int) ( $request->get_param( 'lines' ) ?: 200 );
		$file  = Logger::get_file();

		if ( ! $file || ! file_exists( $file ) ) {
			return rest_ensure_response( [ 'lines' => [], 'file' => null ] );
		}

		$all    = file( $file, FILE_IGNORE_NEW_LINES );
		$result = array_slice( $all, -min( $lines, count( $all ) ) );

		// Download raw file if requested
		if ( $request->get_param( 'download' ) ) {
			header( 'Content-Type: text/plain; charset=UTF-8' );
			header( 'Content-Disposition: attachment; filename="' . basename( $file ) . '"' );
			readfile( $file );
			exit;
		}

		return rest_ensure_response( [ 'lines' => $result, 'file' => basename( $file ) ] );
	}

	public function can_export( $request ) {
		return current_user_can( 'manage_options' ) || current_user_can( PLS_SITE_MOVE_CAP_EXPORT );
	}

	public function can_import( $request ) {
		return current_user_can( 'manage_options' ) || current_user_can( PLS_SITE_MOVE_CAP_IMPORT );
	}

	public function is_admin( $request ) {
		return current_user_can( 'manage_options' );
	}
}
