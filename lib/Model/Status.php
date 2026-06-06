<?php
if ( ! defined( 'ABSPATH' ) ) {
	die( 'Kangaroos cannot jump here' );
}

class Status {

	const MAX_EVENTS = 500; // keep memory bounded for very chatty pipelines

	public static function push( $type, array $data ) {
		// Monotonic id from a dedicated option — never resets mid-run.
		$seq = (int) get_option( PLS_SITE_MOVE_OPTION_STATUS_SEQ, 0 ) + 1;
		update_option( PLS_SITE_MOVE_OPTION_STATUS_SEQ, $seq, false );

		$events   = get_option( PLS_SITE_MOVE_OPTION_STATUS, [] );
		if ( ! is_array( $events ) ) {
			$events = [];
		}
		$events[] = [
			'id'   => $seq,
			'type' => $type,
			'data' => $data,
			'time' => microtime( true ),
		];
		// Cap to last MAX_EVENTS to bound size.
		if ( count( $events ) > self::MAX_EVENTS ) {
			$events = array_slice( $events, -self::MAX_EVENTS );
		}
		update_option( PLS_SITE_MOVE_OPTION_STATUS, $events, false );
	}

	public static function get_all() {
		global $wpdb;
		// Bypass ALL WordPress caching — a long-running SSE process keeps a stale
		// in-memory object cache from boot time. Read raw so each poll sees current DB.
		$dbh = $wpdb->dbh;
		if ( $dbh instanceof mysqli ) {
			$table  = $wpdb->options;
			$key    = mysqli_real_escape_string( $dbh, PLS_SITE_MOVE_OPTION_STATUS );
			$sql    = "SELECT option_value FROM `{$table}` WHERE option_name = '{$key}' LIMIT 1";
			$result = mysqli_query( $dbh, $sql );
			if ( ! $result ) {
				return [];
			}
			$row = mysqli_fetch_assoc( $result );
			mysqli_free_result( $result );
			if ( ! $row ) {
				return [];
			}
			$events = maybe_unserialize( $row['option_value'] );
			return is_array( $events ) ? $events : [];
		}

		$value = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT option_value FROM {$wpdb->options} WHERE option_name = %s LIMIT 1",
				PLS_SITE_MOVE_OPTION_STATUS
			)
		);
		$events = maybe_unserialize( $value );
		return is_array( $events ) ? $events : [];
	}

	public static function clear() {
		delete_option( PLS_SITE_MOVE_OPTION_STATUS );
		delete_option( PLS_SITE_MOVE_OPTION_STATUS_SEQ );
	}

	public static function progress( $stage, $percent, $message = '' ) {
		self::push( 'progress', [
			'stage'   => $stage,
			'percent' => (int) $percent,
			'message' => $message,
		] );
	}

	public static function done( array $data = [] ) {
		self::push( 'done', $data );
	}

	public static function error( $message, $code = 'error' ) {
		self::push( 'error', [
			'message' => $message,
			'code'    => $code,
		] );
	}
}
