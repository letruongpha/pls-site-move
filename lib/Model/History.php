<?php
if ( ! defined( 'ABSPATH' ) ) {
	die( 'Kangaroos cannot jump here' );
}

class History {

	const MAX_ENTRIES = 100;

	public static function log( $type, array $data ) {
		$entries   = get_option( PLS_SITE_MOVE_OPTION_HISTORY, [] );
		$entries[] = array_merge( [
			'id'        => pls_site_move_unique_id(),
			'type'      => $type, // export | import | migrate | backup
			'status'    => 'pending',
			'site_url'  => get_site_url(),
			'timestamp' => current_time( 'c' ),
		], $data );

		// Keep only the latest N entries
		if ( count( $entries ) > self::MAX_ENTRIES ) {
			$entries = array_slice( $entries, -self::MAX_ENTRIES );
		}

		update_option( PLS_SITE_MOVE_OPTION_HISTORY, $entries );
		return end( $entries );
	}

	public static function update( $id, array $data ) {
		$entries = get_option( PLS_SITE_MOVE_OPTION_HISTORY, [] );
		foreach ( $entries as &$entry ) {
			if ( $entry['id'] === $id ) {
				$entry = array_merge( $entry, $data );
				break;
			}
		}
		update_option( PLS_SITE_MOVE_OPTION_HISTORY, $entries );
	}

	public static function all() {
		$entries = get_option( PLS_SITE_MOVE_OPTION_HISTORY, [] );
		return array_reverse( $entries );
	}

	public static function delete( $id ) {
		$entries = get_option( PLS_SITE_MOVE_OPTION_HISTORY, [] );
		$entries = array_values( array_filter( $entries, fn( $e ) => $e['id'] !== $id ) );
		update_option( PLS_SITE_MOVE_OPTION_HISTORY, $entries );
	}

	public static function clear() {
		update_option( PLS_SITE_MOVE_OPTION_HISTORY, [] );
	}

	public static function paginate( $page = 1, $per_page = 20 ) {
		$all    = self::all();
		$total  = count( $all );
		$offset = ( $page - 1 ) * $per_page;
		return [
			'items'    => array_slice( $all, $offset, $per_page ),
			'total'    => $total,
			'page'     => $page,
			'per_page' => $per_page,
			'pages'    => (int) ceil( $total / $per_page ),
		];
	}
}
