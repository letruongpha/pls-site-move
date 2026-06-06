<?php
/**
 * Plugin Name: PLS Site Move
 * Plugin URI: https://phalesolution.com
 * Description: Di chuyển website WordPress hiện đại — xuất, nhập và đẩy/kéo trực tiếp giữa các website với tiến trình thời gian thực và phân tích trước khi xuất.
 * Author: Pha Le Solution
 * Author URI: https://phalesolution.com
 * Version: 1.0.4
 * Text Domain: pls-site-move
 * Domain Path: /languages
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * License: GPLv3
 */

if ( ! defined( 'ABSPATH' ) ) {
	die( 'Kangaroos cannot jump here' );
}

if ( isset( $_SERVER['HTTP_X_FORWARDED_PROTO'] ) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https' ) {
	$_SERVER['HTTPS'] = 'on';
}

define( 'PLS_SITE_MOVE_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );
define( 'PLS_SITE_MOVE_PATH', __DIR__ );
define( 'PLS_SITE_MOVE_URL', plugins_url( '', __FILE__ ) );

require_once PLS_SITE_MOVE_PATH . '/functions.php';
require_once PLS_SITE_MOVE_PATH . '/constants.php';
require_once PLS_SITE_MOVE_PATH . '/loader.php';

register_activation_hook( __FILE__, [ 'MainController', 'activate' ] );
register_deactivation_hook( __FILE__, [ 'MainController', 'deactivate' ] );

new MainController();
