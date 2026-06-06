<?php
if ( ! defined( 'ABSPATH' ) ) {
	die( 'Kangaroos cannot jump here' );
}

class BackupsController {

	public static function index( $request ) {
		$backups = Backup::all();
		return rest_ensure_response( $backups );
	}

	public static function delete( $request ) {
		$id = sanitize_text_field( $request->get_param( 'id' ) );
		Backup::delete( $id );
		return rest_ensure_response( [ 'deleted' => true ] );
	}
}
