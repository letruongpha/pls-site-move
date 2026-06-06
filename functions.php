<?php
if ( ! defined( 'ABSPATH' ) ) {
	die( 'Kangaroos cannot jump here' );
}

function pls_site_move_storage_path( $file = '' ) {
	$path = PLS_SITE_MOVE_STORAGE_PATH;
	if ( $file ) {
		$path .= '/' . ltrim( $file, '/' );
	}
	return $path;
}

function pls_site_move_get_secret() {
	$key = get_option( PLS_SITE_MOVE_OPTION_SECRET );
	if ( ! $key ) {
		$key = wp_generate_password( 32, false );
		update_option( PLS_SITE_MOVE_OPTION_SECRET, $key );
	}
	return $key;
}

function pls_site_move_format_bytes( $bytes, $precision = 1 ) {
	$units = [ 'B', 'KB', 'MB', 'GB', 'TB' ];
	$bytes = max( (int) $bytes, 0 );
	$pow   = $bytes > 0 ? floor( log( $bytes ) / log( 1024 ) ) : 0;
	$pow   = min( $pow, count( $units ) - 1 );
	$bytes /= pow( 1024, $pow );
	return round( $bytes, $precision ) . ' ' . $units[ $pow ];
}

function pls_site_move_ensure_storage() {
	$path = PLS_SITE_MOVE_STORAGE_PATH;
	if ( ! is_dir( $path ) ) {
		wp_mkdir_p( $path );
	}

	$htaccess = $path . '/.htaccess';
	$htaccess_content = "Options -Indexes\n"
		. "<IfModule mod_authz_core.c>\n"
		. "    Require all denied\n"
		. "</IfModule>\n"
		. "<IfModule !mod_authz_core.c>\n"
		. "    Deny from all\n"
		. "</IfModule>\n";
	if ( ! file_exists( $htaccess ) || trim( (string) @file_get_contents( $htaccess ) ) !== trim( $htaccess_content ) ) {
		file_put_contents( $htaccess, $htaccess_content );
	}

	// IIS protection (.htaccess is ignored by IIS/Nginx).
	$webconfig = $path . '/web.config';
	if ( ! file_exists( $webconfig ) ) {
		$webconfig_content = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n"
			. "<configuration>\n"
			. "  <system.webServer>\n"
			. "    <authorization>\n"
			. "      <deny users=\"*\" />\n"
			. "    </authorization>\n"
			. "  </system.webServer>\n"
			. "</configuration>\n";
		file_put_contents( $webconfig, $webconfig_content );
	}

	$index = $path . '/index.php';
	if ( ! file_exists( $index ) ) {
		file_put_contents( $index, "<?php\n// Silence is golden.\n" );
	}
}

function pls_site_move_unique_id() {
	return wp_generate_uuid4();
}

function pls_site_move_get_settings( $key = null, $default = null ) {
	$defaults = [
		'max_backups'             => 10,
		'skip_pre_import_backup'  => false,
	];
	$settings = array_merge( $defaults, get_option( PLS_SITE_MOVE_OPTION_SETTINGS, [] ) );
	if ( $key === null ) {
		return $settings;
	}
	return isset( $settings[ $key ] ) ? $settings[ $key ] : $default;
}

function pls_site_move_update_settings( $key, $value ) {
	$settings         = get_option( PLS_SITE_MOVE_OPTION_SETTINGS, [] );
	$settings[ $key ] = $value;
	update_option( PLS_SITE_MOVE_OPTION_SETTINGS, $settings );
}

function pls_site_move_sse_token_file() {
	return PLS_SITE_MOVE_STORAGE_PATH . '/.sse_token';
}

/**
 * Write an SSE token to disk in the format "<token>|<unix_timestamp>".
 * The timestamp lets validate() reject stale tokens.
 */
function pls_site_move_write_sse_token() {
	$token = bin2hex( random_bytes( 16 ) );
	file_put_contents( pls_site_move_sse_token_file(), $token . '|' . time() );
	return $token;
}

/**
 * Validate a presented SSE token against the on-disk token.
 * Returns true only if the token matches AND was issued within the TTL window.
 */
function pls_site_move_validate_sse_token( $presented ) {
	$presented = (string) $presented;
	if ( $presented === '' ) {
		return false;
	}
	$file = pls_site_move_sse_token_file();
	if ( ! file_exists( $file ) ) {
		return false;
	}
	$raw   = trim( (string) file_get_contents( $file ) );
	$parts = explode( '|', $raw, 2 );
	$stored_token = $parts[0];
	$issued_at    = isset( $parts[1] ) ? (int) $parts[1] : 0;

	// Old-format tokens (no timestamp) are treated as expired.
	if ( $issued_at === 0 ) {
		return false;
	}
	if ( ( time() - $issued_at ) > PLS_SITE_MOVE_SSE_TOKEN_TTL ) {
		return false;
	}
	return hash_equals( $stored_token, $presented );
}

function pls_site_move_delete_sse_token() {
	$file = pls_site_move_sse_token_file();
	if ( file_exists( $file ) ) {
		@unlink( $file );
	}
}

/**
 * True if $filename has an extension considered executable on a web server.
 */
function pls_site_move_is_executable_ext( $filename ) {
	$ext = strtolower( pathinfo( $filename, PATHINFO_EXTENSION ) );
	$blocked = explode( ',', PLS_SITE_MOVE_EXEC_EXTENSIONS );
	return in_array( $ext, $blocked, true );
}

/**
 * Recursively remove a directory. Silent on per-file failures (locked files etc.).
 */
function pls_site_move_rrmdir( $dir ) {
	if ( ! is_dir( $dir ) ) {
		return;
	}
	$files = new RecursiveIteratorIterator(
		new RecursiveDirectoryIterator( $dir, RecursiveDirectoryIterator::SKIP_DOTS ),
		RecursiveIteratorIterator::CHILD_FIRST
	);
	foreach ( $files as $file ) {
		$file->isDir() ? @rmdir( $file->getRealPath() ) : @unlink( $file->getRealPath() );
	}
	@rmdir( $dir );
}
