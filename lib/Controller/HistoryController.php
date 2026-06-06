<?php
if ( ! defined( 'ABSPATH' ) ) {
	die( 'Kangaroos cannot jump here' );
}

class HistoryController {

	public static function index( $request ) {
		$page     = (int) ( $request->get_param( 'page' ) ?? 1 );
		$per_page = (int) ( $request->get_param( 'per_page' ) ?? 20 );
		$entries  = History::paginate( $page, $per_page );
		return rest_ensure_response( $entries );
	}

	public static function delete( $request ) {
		$id = sanitize_text_field( $request->get_param( 'id' ) );
		History::delete( $id );
		return rest_ensure_response( [ 'deleted' => true ] );
	}

	public static function clear( $request ) {
		History::clear();
		return rest_ensure_response( [ 'cleared' => true ] );
	}
}
