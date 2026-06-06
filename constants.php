<?php
if ( ! defined( 'ABSPATH' ) ) {
	die( 'Kangaroos cannot jump here' );
}

// Version
define( 'PLS_SITE_MOVE_VERSION',     '1.0.4' );
define( 'PLS_SITE_MOVE_TEXT_DOMAIN', 'pls-site-move' );

// Paths
define( 'PLS_SITE_MOVE_LIB_PATH',        PLS_SITE_MOVE_PATH . '/lib' );
define( 'PLS_SITE_MOVE_CONTROLLER_PATH', PLS_SITE_MOVE_PATH . '/lib/Controller' );
define( 'PLS_SITE_MOVE_MODEL_PATH',      PLS_SITE_MOVE_PATH . '/lib/Model' );
define( 'PLS_SITE_MOVE_VIEW_PATH',       PLS_SITE_MOVE_PATH . '/lib/View' );
define( 'PLS_SITE_MOVE_STORAGE_PATH',    WP_CONTENT_DIR . '/pls-site-move-backups' );
define( 'PLS_SITE_MOVE_ASSETS_PATH',     PLS_SITE_MOVE_PATH . '/assets' );

// URLs
define( 'PLS_SITE_MOVE_ASSETS_URL',  PLS_SITE_MOVE_URL . '/assets' );
define( 'PLS_SITE_MOVE_STORAGE_URL', WP_CONTENT_URL . '/pls-site-move-backups' );

// Archive format
define( 'PLS_SITE_MOVE_ARCHIVE_EXT',      'plsres' );
define( 'PLS_SITE_MOVE_ARCHIVE_MANIFEST', 'manifest.json' );
define( 'PLS_SITE_MOVE_ARCHIVE_META',     'meta.json' );
define( 'PLS_SITE_MOVE_ARCHIVE_PROFILE',  'profile.json' );
define( 'PLS_SITE_MOVE_ARCHIVE_DATABASE', 'database.sql' );

// Re-flush the zip every N files so ZipArchive doesn't hold all entry
// metadata in memory at once (prevents OOM on sites with many files).
define( 'PLS_SITE_MOVE_ZIP_FLUSH_EVERY', 1000 );

// WP option keys
define( 'PLS_SITE_MOVE_OPTION_VERSION',  'pls_site_move_version' );
define( 'PLS_SITE_MOVE_OPTION_SECRET',   'pls_site_move_secret_key' );
define( 'PLS_SITE_MOVE_OPTION_PROFILES', 'pls_site_move_export_profiles' );
define( 'PLS_SITE_MOVE_OPTION_HISTORY',  'pls_site_move_history' );
define( 'PLS_SITE_MOVE_OPTION_SETTINGS', 'pls_site_move_settings' );

// Transient keys (prefix — append upload id)
define( 'PLS_SITE_MOVE_TRANSIENT_UPLOAD',  'pls_site_move_upload_' );
define( 'PLS_SITE_MOVE_TRANSIENT_STATUS',  'pls_site_move_status' );
define( 'PLS_SITE_MOVE_TRANSIENT_EXPORT',  'pls_site_move_export_' );

// Status now stored as a non-autoloaded option (consistent with raw-DB reader).
define( 'PLS_SITE_MOVE_OPTION_STATUS',     'pls_site_move_status_events' );
define( 'PLS_SITE_MOVE_OPTION_STATUS_SEQ', 'pls_site_move_status_seq' );

// REST namespace
define( 'PLS_SITE_MOVE_REST_NAMESPACE', 'pls-site-move/v1' );

// Admin slug
define( 'PLS_SITE_MOVE_ADMIN_SLUG', 'pls-site-move' );

// Capabilities
define( 'PLS_SITE_MOVE_CAP_EXPORT', 'export' );
define( 'PLS_SITE_MOVE_CAP_IMPORT', 'import' );

// Chunked upload headers
define( 'PLS_SITE_MOVE_HEADER_CHUNK_INDEX', 'X-Pls-Site-Move-Chunk-Index' );
define( 'PLS_SITE_MOVE_HEADER_CHUNK_TOTAL', 'X-Pls-Site-Move-Chunk-Total' );
define( 'PLS_SITE_MOVE_HEADER_UPLOAD_ID',   'X-Pls-Site-Move-Upload-Id' );

// Single-file warning threshold: 100 MB
define( 'PLS_SITE_MOVE_LARGE_FILE_THRESHOLD', 100 * 1024 * 1024 );

// Table bloat warning threshold: 500 MB
define( 'PLS_SITE_MOVE_LARGE_TABLE_THRESHOLD', 500 * 1024 * 1024 );

// Zip extraction limits (anti zip-slip / zip-bomb)
define( 'PLS_SITE_MOVE_MAX_EXTRACT_ENTRIES', 200000 );
define( 'PLS_SITE_MOVE_MAX_EXTRACT_SIZE',    20 * 1024 * 1024 * 1024 ); // 20 GB hard cap

// SSE token time-to-live (seconds)
define( 'PLS_SITE_MOVE_SSE_TOKEN_TTL', 300 ); // 5 minutes

// Executable file extensions blocked from uploads on import
define( 'PLS_SITE_MOVE_EXEC_EXTENSIONS', 'php,php3,php4,php5,php7,phtml,pht,phar,phps' );
