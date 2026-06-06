<?php
if ( ! defined( 'ABSPATH' ) ) {
	die( 'Kangaroos cannot jump here' );
}

class MainController {

	// Sub-page slugs mapped to tab IDs
	const PAGES = [
		'pls-site-move'          => 'export',
		'pls-site-move-import'   => 'import',
'pls-site-move-backups'  => 'backups',
		'pls-site-move-history'  => 'history',
		'pls-site-move-settings' => 'settings',
	];

	public function __construct() {
		add_action( 'admin_menu',            [ $this, 'register_menu' ] );
		add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_assets' ] );
		add_action( 'plugins_loaded',        [ $this, 'load_textdomain' ] );
		add_action( 'pls_site_move_cleanup_storage', [ __CLASS__, 'run_cleanup' ] );
		add_filter( 'plugin_action_links_' . PLS_SITE_MOVE_PLUGIN_BASENAME, [ $this, 'plugin_action_links' ] );

		new RestController();
		new SseController();
	}

	public function plugin_action_links( $links ) {
		$action_links = [
			'<a href="' . admin_url( 'admin.php?page=' . PLS_SITE_MOVE_ADMIN_SLUG ) . '">' . __( 'Export', PLS_SITE_MOVE_TEXT_DOMAIN ) . '</a>',
			'<a href="' . admin_url( 'admin.php?page=' . PLS_SITE_MOVE_ADMIN_SLUG . '-settings' ) . '">' . __( 'Settings', PLS_SITE_MOVE_TEXT_DOMAIN ) . '</a>',
		];
		return array_merge( $action_links, $links );
	}

	public function register_menu() {
		// Main menu item
		add_menu_page(
			__( 'PLS Site Move', PLS_SITE_MOVE_TEXT_DOMAIN ),
			__( 'PLS Site Move', PLS_SITE_MOVE_TEXT_DOMAIN ),
			'manage_options',
			PLS_SITE_MOVE_ADMIN_SLUG,
			[ $this, 'render_page' ],
			$this->menu_icon_svg(),
			80
		);

		// Sub-pages — first item replaces the auto-generated duplicate
		$sub_pages = [
			[ 'export',   __( 'Export',   PLS_SITE_MOVE_TEXT_DOMAIN ), PLS_SITE_MOVE_ADMIN_SLUG ],
			[ 'import',   __( 'Import',   PLS_SITE_MOVE_TEXT_DOMAIN ), PLS_SITE_MOVE_ADMIN_SLUG . '-import' ],
[ 'backups',  __( 'Backups',  PLS_SITE_MOVE_TEXT_DOMAIN ), PLS_SITE_MOVE_ADMIN_SLUG . '-backups' ],
			[ 'history',  __( 'History',  PLS_SITE_MOVE_TEXT_DOMAIN ), PLS_SITE_MOVE_ADMIN_SLUG . '-history' ],
			[ 'settings', __( 'Settings', PLS_SITE_MOVE_TEXT_DOMAIN ), PLS_SITE_MOVE_ADMIN_SLUG . '-settings' ],
		];

		foreach ( $sub_pages as [ $tab, $label, $slug ] ) {
			add_submenu_page(
				PLS_SITE_MOVE_ADMIN_SLUG,
				$label . ' — PLS Site Move',
				$label,
				'manage_options',
				$slug,
				[ $this, 'render_page' ]
			);
		}
	}

	public function render_page() {
		require_once PLS_SITE_MOVE_VIEW_PATH . '/app.php';
	}

	public function enqueue_assets( $hook ) {
		// Matches all sub-pages: 'toplevel_page_pls-site-move',
		// 'site-move-pro_page_pls-site-move-import', etc.
		if ( strpos( $hook, 'pls-site-move' ) === false ) {
			return;
		}

		wp_enqueue_style(
			'pls-site-move-styles',
			PLS_SITE_MOVE_ASSETS_URL . '/css/pls-site-move.min.css',
			[],
			PLS_SITE_MOVE_VERSION
		);

		wp_enqueue_script(
			'pls-site-move-app',
			PLS_SITE_MOVE_ASSETS_URL . '/js/pls-site-move-app.js',
			[],
			PLS_SITE_MOVE_VERSION,
			true
		);

		wp_localize_script( 'pls-site-move-app', 'pls_site_move_data', $this->get_script_data() );
	}

	private function get_script_data() {
		$current_slug = sanitize_key( $_GET['page'] ?? PLS_SITE_MOVE_ADMIN_SLUG );
		$current_tab  = self::PAGES[ $current_slug ] ?? 'export';

		$page_urls = [];
		foreach ( self::PAGES as $slug => $tab ) {
			$page_urls[ $tab ] = admin_url( 'admin.php?page=' . $slug );
		}

		return [
			'nonce'       => wp_create_nonce( 'wp_rest' ),
			'rest_url'    => rest_url( PLS_SITE_MOVE_REST_NAMESPACE ),
			'site_url'    => get_site_url(),
			'admin_url'   => admin_url(),
			'plugin_url'  => PLS_SITE_MOVE_URL,
			'version'     => PLS_SITE_MOVE_VERSION,
			'current_tab' => $current_tab,
			'page_urls'   => $page_urls,
			'i18n'        => $this->get_i18n_strings(),
		];
	}

	private function get_i18n_strings() {
		return [
			// Navigation
			'export'          => __( 'Export',          PLS_SITE_MOVE_TEXT_DOMAIN ),
			'import'          => __( 'Import',          PLS_SITE_MOVE_TEXT_DOMAIN ),
'backups'         => __( 'Backups',         PLS_SITE_MOVE_TEXT_DOMAIN ),
			'history'         => __( 'History',         PLS_SITE_MOVE_TEXT_DOMAIN ),
			'settings'        => __( 'Settings',        PLS_SITE_MOVE_TEXT_DOMAIN ),

			// Common actions
			'analyze'         => __( 'Analyze Site',    PLS_SITE_MOVE_TEXT_DOMAIN ),
			'start_export'    => __( 'Start Export',    PLS_SITE_MOVE_TEXT_DOMAIN ),
			'start_import'    => __( 'Start Import',    PLS_SITE_MOVE_TEXT_DOMAIN ),
			'cancel'          => __( 'Cancel',          PLS_SITE_MOVE_TEXT_DOMAIN ),
			'confirm'         => __( 'Confirm',         PLS_SITE_MOVE_TEXT_DOMAIN ),
			'delete'          => __( 'Delete',          PLS_SITE_MOVE_TEXT_DOMAIN ),
			'download'        => __( 'Download',        PLS_SITE_MOVE_TEXT_DOMAIN ),
			'save'            => __( 'Save',            PLS_SITE_MOVE_TEXT_DOMAIN ),
			'done'            => __( 'Done',            PLS_SITE_MOVE_TEXT_DOMAIN ),
			'copy'            => __( 'Copy',            PLS_SITE_MOVE_TEXT_DOMAIN ),
			'rotate'          => __( 'Rotate',          PLS_SITE_MOVE_TEXT_DOMAIN ),
			'back'            => __( 'Back',            PLS_SITE_MOVE_TEXT_DOMAIN ),
			'connect'         => __( 'Connect',         PLS_SITE_MOVE_TEXT_DOMAIN ),
			'error'           => __( 'Error',           PLS_SITE_MOVE_TEXT_DOMAIN ),
			'success'         => __( 'Success',         PLS_SITE_MOVE_TEXT_DOMAIN ),
			'warning'         => __( 'Warning',         PLS_SITE_MOVE_TEXT_DOMAIN ),
			'loading'         => __( 'Loading…',        PLS_SITE_MOVE_TEXT_DOMAIN ),

			// Content counts
			'posts'           => __( 'Posts',           PLS_SITE_MOVE_TEXT_DOMAIN ),
			'media'           => __( 'Media',           PLS_SITE_MOVE_TEXT_DOMAIN ),
			'users'           => __( 'Users',           PLS_SITE_MOVE_TEXT_DOMAIN ),
			'plugins'         => __( 'Plugins',         PLS_SITE_MOVE_TEXT_DOMAIN ),
			'themes'          => __( 'Themes',          PLS_SITE_MOVE_TEXT_DOMAIN ),
			'database'        => __( 'Database',        PLS_SITE_MOVE_TEXT_DOMAIN ),

			// Export page
			'export_subtitle'        => __( 'Create a <strong>.plsres</strong> archive of your site', PLS_SITE_MOVE_TEXT_DOMAIN ),
			'step_analysis'          => __( 'Analysis',                       PLS_SITE_MOVE_TEXT_DOMAIN ),
			'step_configure'         => __( 'Configure',                      PLS_SITE_MOVE_TEXT_DOMAIN ),
			'analyzing'              => __( 'Analyzing your site…',           PLS_SITE_MOVE_TEXT_DOMAIN ),
			'site_overview'          => __( 'Site Overview',                  PLS_SITE_MOVE_TEXT_DOMAIN ),
			'estimated_size'         => __( 'Estimated archive size',         PLS_SITE_MOVE_TEXT_DOMAIN ),
			'full_backup'            => __( 'Full backup',                    PLS_SITE_MOVE_TEXT_DOMAIN ),
			'continue_configure'     => __( 'Continue to Configure',          PLS_SITE_MOVE_TEXT_DOMAIN ),
			'quick_profiles'         => __( 'Quick Profiles',                 PLS_SITE_MOVE_TEXT_DOMAIN ),
			'builtin'                => __( 'Built-in',                       PLS_SITE_MOVE_TEXT_DOMAIN ),
			'include'                => __( 'Include',                        PLS_SITE_MOVE_TEXT_DOMAIN ),
			'include_database'       => __( 'Database',                       PLS_SITE_MOVE_TEXT_DOMAIN ),
			'include_media'          => __( 'Media files',                    PLS_SITE_MOVE_TEXT_DOMAIN ),
			'include_plugins'        => __( 'Plugins',                        PLS_SITE_MOVE_TEXT_DOMAIN ),
			'include_themes'         => __( 'Themes',                         PLS_SITE_MOVE_TEXT_DOMAIN ),
			'include_muplugins'      => __( 'Must-use plugins',               PLS_SITE_MOVE_TEXT_DOMAIN ),
			'exclude_revisions'      => __( 'Exclude post revisions',         PLS_SITE_MOVE_TEXT_DOMAIN ),
			'exclude_revisions_hint' => __( 'Reduces DB size significantly',  PLS_SITE_MOVE_TEXT_DOMAIN ),
			'exclude_spam'           => __( 'Exclude spam comments',          PLS_SITE_MOVE_TEXT_DOMAIN ),
			'incremental'            => __( 'Incremental export',             PLS_SITE_MOVE_TEXT_DOMAIN ),
			'incremental_hint'       => __( 'Only export changes since last export', PLS_SITE_MOVE_TEXT_DOMAIN ),
			'url_replacements'       => __( 'URL Replacements',               PLS_SITE_MOVE_TEXT_DOMAIN ),
			'url_replacements_hint'  => __( 'Replace URLs in the database during export. Handles PHP serialized data safely.', PLS_SITE_MOVE_TEXT_DOMAIN ),
			'search_placeholder'     => __( 'Search (e.g. https://old-site.com)', PLS_SITE_MOVE_TEXT_DOMAIN ),
			'replace_with'           => __( 'Replace with',                   PLS_SITE_MOVE_TEXT_DOMAIN ),
			'add_replacement'        => __( '+ Add replacement',              PLS_SITE_MOVE_TEXT_DOMAIN ),
			'exporting'              => __( 'Exporting…',                     PLS_SITE_MOVE_TEXT_DOMAIN ),
			'working'                => __( 'Working…',                       PLS_SITE_MOVE_TEXT_DOMAIN ),
			'export_complete'        => __( 'Export Complete!',               PLS_SITE_MOVE_TEXT_DOMAIN ),
			'export_complete_toast'  => __( 'Export complete!',               PLS_SITE_MOVE_TEXT_DOMAIN ),
			'download_twpress'       => __( 'Download .plsres',              PLS_SITE_MOVE_TEXT_DOMAIN ),
			'new_export'             => __( 'New Export',                     PLS_SITE_MOVE_TEXT_DOMAIN ),

			// Import page
			'import_subtitle'        => __( 'Restore from a <strong>.plsres</strong> or <strong>.wpress</strong> archive', PLS_SITE_MOVE_TEXT_DOMAIN ),
			'drop_file_here'         => __( 'Drop your .plsres or .wpress file here', PLS_SITE_MOVE_TEXT_DOMAIN ),
			'click_to_browse'        => __( 'or click to browse — any size supported', PLS_SITE_MOVE_TEXT_DOMAIN ),
			'or_click_browse'        => __( 'or click to browse',             PLS_SITE_MOVE_TEXT_DOMAIN ),
			'upload_failed'          => __( 'Upload failed',                  PLS_SITE_MOVE_TEXT_DOMAIN ),
			'uploading'              => __( 'Uploading…',                     PLS_SITE_MOVE_TEXT_DOMAIN ),
			'chunks'                 => __( 'chunks',                         PLS_SITE_MOVE_TEXT_DOMAIN ),
			'import_warning'         => __( 'Importing will overwrite your current site database and files. Make a backup first.', PLS_SITE_MOVE_TEXT_DOMAIN ),
			'importing'              => __( 'Importing…',                     PLS_SITE_MOVE_TEXT_DOMAIN ),
			'do_not_close'           => __( 'Do not close this window',       PLS_SITE_MOVE_TEXT_DOMAIN ),
			'import_complete'        => __( 'Import Complete!',               PLS_SITE_MOVE_TEXT_DOMAIN ),
			'import_complete_toast'  => __( 'Import complete!',               PLS_SITE_MOVE_TEXT_DOMAIN ),
			'import_restored'        => __( 'Your site has been restored successfully.', PLS_SITE_MOVE_TEXT_DOMAIN ),
			'import_another'         => __( 'Import Another',                 PLS_SITE_MOVE_TEXT_DOMAIN ),

			// Backups page
			'backups_subtitle'       => __( 'Manage your .plsres archives',  PLS_SITE_MOVE_TEXT_DOMAIN ),
			'no_backups'             => __( 'No backups yet. Create one from the Export tab.', PLS_SITE_MOVE_TEXT_DOMAIN ),
			'delete_backup_confirm'  => __( 'Delete this backup?',            PLS_SITE_MOVE_TEXT_DOMAIN ),
			'backup_deleted'         => __( 'Backup deleted',                 PLS_SITE_MOVE_TEXT_DOMAIN ),

			// History page
			'history_subtitle'       => __( 'Audit log of all migrations and exports', PLS_SITE_MOVE_TEXT_DOMAIN ),
			'clear_all'              => __( 'Clear All',                      PLS_SITE_MOVE_TEXT_DOMAIN ),
			'no_history'             => __( 'No history yet.',                PLS_SITE_MOVE_TEXT_DOMAIN ),
			'delete_entry_confirm'   => __( 'Delete this history entry?',     PLS_SITE_MOVE_TEXT_DOMAIN ),
			'entry_deleted'          => __( 'Entry deleted',                  PLS_SITE_MOVE_TEXT_DOMAIN ),
			'clear_all_confirm'      => __( 'Delete all history entries?',    PLS_SITE_MOVE_TEXT_DOMAIN ),
			'history_cleared'        => __( 'History cleared',                PLS_SITE_MOVE_TEXT_DOMAIN ),
			'prev'                   => __( '← Prev',                        PLS_SITE_MOVE_TEXT_DOMAIN ),
			'next_page'              => __( 'Next →',                        PLS_SITE_MOVE_TEXT_DOMAIN ),
			'type_export'            => __( 'Export',                         PLS_SITE_MOVE_TEXT_DOMAIN ),
			'type_import'            => __( 'Import',                         PLS_SITE_MOVE_TEXT_DOMAIN ),
			'type_migrate'           => __( 'Migrate',                        PLS_SITE_MOVE_TEXT_DOMAIN ),
			'type_backup'            => __( 'Backup',                         PLS_SITE_MOVE_TEXT_DOMAIN ),

			// Settings page
			'settings_subtitle'      => __( 'Plugin configuration',           PLS_SITE_MOVE_TEXT_DOMAIN ),
'general'                => __( 'General',                        PLS_SITE_MOVE_TEXT_DOMAIN ),
			'notification_email_label' => __( 'Notification email',           PLS_SITE_MOVE_TEXT_DOMAIN ),
			'max_backups_label'      => __( 'Max backups to keep',            PLS_SITE_MOVE_TEXT_DOMAIN ),
			'max_backups_hint'       => __( 'Older backups are deleted automatically.', PLS_SITE_MOVE_TEXT_DOMAIN ),
			'save_settings'          => __( 'Save Settings',                  PLS_SITE_MOVE_TEXT_DOMAIN ),
			'settings_saved'         => __( 'Settings saved',                 PLS_SITE_MOVE_TEXT_DOMAIN ),
			'copy_success'           => __( 'Copied to clipboard',            PLS_SITE_MOVE_TEXT_DOMAIN ),
'system_info'            => __( 'System Info',                    PLS_SITE_MOVE_TEXT_DOMAIN ),
			'sysinfo_plugin_version' => __( 'Plugin version',                 PLS_SITE_MOVE_TEXT_DOMAIN ),
			'sysinfo_wordpress'      => __( 'WordPress',                      PLS_SITE_MOVE_TEXT_DOMAIN ),
			'sysinfo_php'            => __( 'PHP',                            PLS_SITE_MOVE_TEXT_DOMAIN ),
			'sysinfo_mysql'          => __( 'MySQL / MariaDB',                PLS_SITE_MOVE_TEXT_DOMAIN ),
			'sysinfo_server'         => __( 'Server',                         PLS_SITE_MOVE_TEXT_DOMAIN ),
			'sysinfo_php_memory'     => __( 'PHP memory limit',               PLS_SITE_MOVE_TEXT_DOMAIN ),
			'sysinfo_wp_memory'      => __( 'WP memory limit',                PLS_SITE_MOVE_TEXT_DOMAIN ),
			'sysinfo_max_exec'       => __( 'Max execution time',             PLS_SITE_MOVE_TEXT_DOMAIN ),
			'sysinfo_upload_max'     => __( 'upload_max_filesize',            PLS_SITE_MOVE_TEXT_DOMAIN ),
			'sysinfo_post_max'       => __( 'post_max_size',                  PLS_SITE_MOVE_TEXT_DOMAIN ),
			'sysinfo_max_input'      => __( 'max_input_vars',                 PLS_SITE_MOVE_TEXT_DOMAIN ),
			'sysinfo_disk'           => __( 'Disk free / total',              PLS_SITE_MOVE_TEXT_DOMAIN ),
			'sysinfo_uploads_path'   => __( 'Uploads path',                   PLS_SITE_MOVE_TEXT_DOMAIN ),
			'sysinfo_rest_url'       => __( 'REST API URL',                   PLS_SITE_MOVE_TEXT_DOMAIN ),

			// Log panel
			'activity_log'           => __( 'Activity Log',                   PLS_SITE_MOVE_TEXT_DOMAIN ),
			'waiting_log'            => __( 'Waiting for log entries…',       PLS_SITE_MOVE_TEXT_DOMAIN ),
			'download_log'           => __( 'Download full log',              PLS_SITE_MOVE_TEXT_DOMAIN ),

			// Page header
			'contact'                => __( 'Contact:',                       PLS_SITE_MOVE_TEXT_DOMAIN ),
			'by_toanweb'             => __( 'by Pha Le Solution - phalesolution.com',          PLS_SITE_MOVE_TEXT_DOMAIN ),
		];
	}

	public function load_textdomain() {
		load_plugin_textdomain(
			PLS_SITE_MOVE_TEXT_DOMAIN,
			false,
			dirname( PLS_SITE_MOVE_PLUGIN_BASENAME ) . '/languages'
		);
	}

	public static function activate() {
		pls_site_move_ensure_storage();
		update_option( PLS_SITE_MOVE_OPTION_VERSION, PLS_SITE_MOVE_VERSION );
		if ( ! get_option( PLS_SITE_MOVE_OPTION_SECRET ) ) {
			pls_site_move_get_secret();
		}
		if ( ! wp_next_scheduled( 'pls_site_move_cleanup_storage' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'pls_site_move_cleanup_storage' );
		}
	}

	public static function run_cleanup() {
		Backup::cleanup_old();
		Backup::cleanup_orphans();
	}

	public static function deactivate() {
		$cron_hooks = [ 'pls_site_move_auto_backup', 'pls_site_move_cleanup_storage' ];
		foreach ( $cron_hooks as $hook ) {
			$timestamp = wp_next_scheduled( $hook );
			if ( $timestamp ) {
				wp_unschedule_event( $timestamp, $hook );
			}
		}
	}

	private function menu_icon_svg() {
		$svg = '<svg id="Layer_1" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 155.74 155.74"><defs><style>.cls-1{fill:#ed2130;}.cls-1,.cls-2{fill-rule:evenodd;stroke-width:0px;}.cls-2{fill:#ba2025;}</style></defs><path class="cls-1" d="M115.03,117.59H36.28l-22.57-37.83,22.57-37.99h43.51l17.7,30.04h17.05l-17.86-30.04h18.18l22.24,37.51-4.87,8.44H44.07l9.25-15.91h26.3l-8.93-14.77h-25.65l-13.31,22.73,13.15,22.57h25.65l7.31-12.02h17.86l-7.14,12.03h35.23l-8.77,15.25Z"/><path class="cls-2" d="M45.05,57.03l-8.75-15.24h43.49l-9.09,15.24h-25.65Z"/><path class="cls-1" d="M13.87,79.76h17.91s13.26-22.73,13.26-22.73l-8.77-15.1-22.41,37.83Z"/><path class="cls-2" d="M13.87,79.76h17.86l13.15,22.57-8.61,15.26-22.41-37.83Z"/><path class="cls-2" d="M44.07,87.72l5.03-8.44h88l-4.87,8.44H44.07Z"/><path class="cls-1" d="M96.7,41.74l18.16.02,17.7,30.04h-18.02l-17.84-30.06Z"/></svg>';
		return 'data:image/svg+xml;base64,' . base64_encode( $svg );
	}
}
