<?php
if ( ! defined( 'ABSPATH' ) ) {
	die( 'Kangaroos cannot jump here' );
}

class Logger {

	private static $file    = null;
	private static $context = '';
	private static $start   = 0;

	public static function init( string $type, string $id ): void {
		pls_site_move_ensure_storage();

		$dir = PLS_SITE_MOVE_STORAGE_PATH . '/logs';
		wp_mkdir_p( $dir );

		self::$context = $type . ':' . substr( $id, 0, 8 );
		self::$start   = microtime( true );
		self::$file    = $dir . '/' . $type . '_' . $id . '.log';

		// Persist path so /logs endpoint can find it
		set_transient( 'pls_site_move_current_log', self::$file, 2 * HOUR_IN_SECONDS );

		$header = implode( PHP_EOL, [
			str_repeat( '=', 72 ),
			'PLS Site Move — ' . strtoupper( $type ) . ' LOG',
			'ID      : ' . $id,
			'Started : ' . date( 'Y-m-d H:i:s' ),
			'Site    : ' . get_site_url(),
			'PHP     : ' . PHP_VERSION,
			str_repeat( '=', 72 ),
			'',
		] );

		file_put_contents( self::$file, $header );
	}

	public static function info( string $message, string $stage = '' ): void {
		self::write( 'INFO ', $message, $stage );
	}

	public static function warn( string $message, string $stage = '' ): void {
		self::write( 'WARN ', $message, $stage );
	}

	public static function error( string $message, string $stage = '' ): void {
		self::write( 'ERROR', $message, $stage );
	}

	public static function debug( string $message, string $stage = '' ): void {
		self::write( 'DEBUG', $message, $stage, false );
	}

	public static function done( string $stage = '' ): void {
		$elapsed = round( microtime( true ) - self::$start, 2 );
		self::write( 'INFO ', "Finished in {$elapsed}s", $stage );
		self::write( 'INFO ', str_repeat( '-', 60 ) );
	}

	public static function get_file(): ?string {
		if ( self::$file ) {
			return self::$file;
		}
		$path = get_transient( 'pls_site_move_current_log' );
		return $path ?: null;
	}

	// ── Private ─────────────────────────────────────────────────

	private static function write( string $level, string $message, string $stage = '', bool $push = true ): void {
		$mt = microtime( true );
		$ts = date( 'H:i:s', (int) $mt ) . '.' . sprintf( '%03d', (int) ( fmod( $mt, 1 ) * 1000 ) );

		$stage_pad = $stage ? str_pad( '[' . $stage . ']', 16 ) . ' ' : '                 ';
		$line      = "[{$ts}] [{$level}] {$stage_pad}{$message}" . PHP_EOL;

		if ( self::$file ) {
			file_put_contents( self::$file, $line, FILE_APPEND | LOCK_EX );
		}

		// Mirror to WordPress debug.log when WP_DEBUG_LOG is enabled
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG && defined( 'WP_DEBUG_LOG' ) && WP_DEBUG_LOG ) {
			$ctx = self::$context ? ' [' . self::$context . ']' : '';
			$stg = $stage ? ' [' . $stage . ']' : '';
			error_log( 'PLS_SITE_MOVE' . $ctx . $stg . ' [' . trim( $level ) . '] ' . $message );
		}

		if ( $push ) {
			Status::push( 'log', [
				'time'    => $ts,
				'level'   => strtolower( trim( $level ) ),
				'stage'   => $stage,
				'message' => $message,
			] );
		}
	}
}
