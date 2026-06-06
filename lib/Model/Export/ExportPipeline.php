<?php
if ( ! defined( 'ABSPATH' ) ) {
	die( 'Kangaroos cannot jump here' );
}

class ExportPipeline {

	const STAGE_INIT     = 10;
	const STAGE_CONFIG   = 20;
	const STAGE_DATABASE = 30;
	const STAGE_CONTENT  = 40;
	const STAGE_MEDIA    = 50;
	const STAGE_ARCHIVE  = 60;
	const STAGE_CRC      = 70;
	const STAGE_CLEAN    = 90;

	public static function register() {
		add_filter( 'pls_site_move_export', [ 'ExportInit',       'execute' ], self::STAGE_INIT );
		add_filter( 'pls_site_move_export', [ 'ExportConfig',     'execute' ], self::STAGE_CONFIG );
		add_filter( 'pls_site_move_export', [ 'ExportDatabase',   'execute' ], self::STAGE_DATABASE );
		add_filter( 'pls_site_move_export', [ 'ExportContent',    'execute' ], self::STAGE_CONTENT );
		add_filter( 'pls_site_move_export', [ 'ExportMedia',      'execute' ], self::STAGE_MEDIA );
		add_filter( 'pls_site_move_export', [ 'ExportArchive',    'execute' ], self::STAGE_ARCHIVE );
		add_filter( 'pls_site_move_export', [ 'ExportArchiveCrc', 'execute' ], self::STAGE_CRC );
		add_filter( 'pls_site_move_export', [ 'ExportClean',      'execute' ], self::STAGE_CLEAN );
	}
}
