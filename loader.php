<?php
if ( ! defined( 'ABSPATH' ) ) {
	die( 'Kangaroos cannot jump here' );
}

// Controllers
require_once PLS_SITE_MOVE_CONTROLLER_PATH . '/MainController.php';
require_once PLS_SITE_MOVE_CONTROLLER_PATH . '/RestController.php';
require_once PLS_SITE_MOVE_CONTROLLER_PATH . '/SseController.php';
require_once PLS_SITE_MOVE_CONTROLLER_PATH . '/ExportController.php';
require_once PLS_SITE_MOVE_CONTROLLER_PATH . '/ImportController.php';
require_once PLS_SITE_MOVE_CONTROLLER_PATH . '/BackupsController.php';
require_once PLS_SITE_MOVE_CONTROLLER_PATH . '/HistoryController.php';
require_once PLS_SITE_MOVE_CONTROLLER_PATH . '/SettingsController.php';

// Models — shared
require_once PLS_SITE_MOVE_MODEL_PATH . '/Logger.php';
require_once PLS_SITE_MOVE_MODEL_PATH . '/Status.php';
require_once PLS_SITE_MOVE_MODEL_PATH . '/Chunker.php';
require_once PLS_SITE_MOVE_MODEL_PATH . '/UrlReplacer.php';
require_once PLS_SITE_MOVE_MODEL_PATH . '/History.php';
require_once PLS_SITE_MOVE_MODEL_PATH . '/Backup.php';

// Models — Export pipeline
require_once PLS_SITE_MOVE_MODEL_PATH . '/Export/ExportPipeline.php';
require_once PLS_SITE_MOVE_MODEL_PATH . '/Export/ExportAnalyzer.php';
require_once PLS_SITE_MOVE_MODEL_PATH . '/Export/ExportProfile.php';
require_once PLS_SITE_MOVE_MODEL_PATH . '/Export/ExportInit.php';
require_once PLS_SITE_MOVE_MODEL_PATH . '/Export/ExportConfig.php';
require_once PLS_SITE_MOVE_MODEL_PATH . '/Export/ExportDatabase.php';
require_once PLS_SITE_MOVE_MODEL_PATH . '/Export/ExportContent.php';
require_once PLS_SITE_MOVE_MODEL_PATH . '/Export/ExportMedia.php';
require_once PLS_SITE_MOVE_MODEL_PATH . '/Export/ExportArchive.php';
require_once PLS_SITE_MOVE_MODEL_PATH . '/Export/ExportArchiveCrc.php';
require_once PLS_SITE_MOVE_MODEL_PATH . '/Export/ExportClean.php';

// Models — Import pipeline
require_once PLS_SITE_MOVE_MODEL_PATH . '/Import/ImportPipeline.php';
require_once PLS_SITE_MOVE_MODEL_PATH . '/Import/ImportUpload.php';
require_once PLS_SITE_MOVE_MODEL_PATH . '/Import/ImportValidate.php';
require_once PLS_SITE_MOVE_MODEL_PATH . '/Import/ImportBackup.php';
require_once PLS_SITE_MOVE_MODEL_PATH . '/Import/ImportDatabase.php';
require_once PLS_SITE_MOVE_MODEL_PATH . '/Import/ImportContent.php';
require_once PLS_SITE_MOVE_MODEL_PATH . '/Import/ImportOptions.php';
require_once PLS_SITE_MOVE_MODEL_PATH . '/Import/ImportUrls.php';
require_once PLS_SITE_MOVE_MODEL_PATH . '/Import/ImportClean.php';

// Wire filter chains — must be called after all stage classes are loaded
ExportPipeline::register();
ImportPipeline::register();
