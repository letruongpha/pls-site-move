<?php
if ( ! defined( 'ABSPATH' ) ) {
	die( 'Kangaroos cannot jump here' );
}

class ImportPipeline {

	const STAGE_UPLOAD   = 10;
	const STAGE_VALIDATE = 20;
	const STAGE_BACKUP   = 25;
	const STAGE_DATABASE = 30;
	const STAGE_CONTENT  = 40;
	const STAGE_OPTIONS  = 50;
	const STAGE_URLS     = 60;
	const STAGE_CLEAN    = 70;

	public static function register() {
		add_filter( 'pls_site_move_import', [ 'ImportUpload',   'execute' ], self::STAGE_UPLOAD );
		add_filter( 'pls_site_move_import', [ 'ImportValidate', 'execute' ], self::STAGE_VALIDATE );
		add_filter( 'pls_site_move_import', [ 'ImportBackup',   'execute' ], self::STAGE_BACKUP );
		add_filter( 'pls_site_move_import', [ 'ImportDatabase', 'execute' ], self::STAGE_DATABASE );
		add_filter( 'pls_site_move_import', [ 'ImportContent',  'execute' ], self::STAGE_CONTENT );
		add_filter( 'pls_site_move_import', [ 'ImportOptions',  'execute' ], self::STAGE_OPTIONS );
		add_filter( 'pls_site_move_import', [ 'ImportUrls',     'execute' ], self::STAGE_URLS );
		add_filter( 'pls_site_move_import', [ 'ImportClean',    'execute' ], self::STAGE_CLEAN );
	}
}
