<?php
/**
 * Plugin Name: SEO Studio
 * Plugin URI: https://github.com/nurunnobejisan/seo-studio-wp
 * Description: llms.txt generator, JSON-LD schema, AI crawler control, Bangla slug fixer, and optional SEO Studio audit button.
 * Version: 0.1.0
 * Author: Nurunnobe Jisan
 * Author URI: https://github.com/nurunnobejisan
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: seo-studio-wp
 * Domain Path: /languages
 * Requires at least: 6.0
 * Requires PHP: 7.4
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'SEO_STUDIO_WP_VERSION', '0.1.0' );
define( 'SEO_STUDIO_WP_PATH', plugin_dir_path( __FILE__ ) );
define( 'SEO_STUDIO_WP_URL', plugin_dir_url( __FILE__ ) );

require_once SEO_STUDIO_WP_PATH . 'includes/class-llms-txt.php';
require_once SEO_STUDIO_WP_PATH . 'includes/class-schema.php';
require_once SEO_STUDIO_WP_PATH . 'includes/class-crawlers.php';
require_once SEO_STUDIO_WP_PATH . 'includes/class-bangla-slug.php';
require_once SEO_STUDIO_WP_PATH . 'includes/class-audit.php';
require_once SEO_STUDIO_WP_PATH . 'includes/class-admin.php';

register_activation_hook( __FILE__, array( 'SEO_Studio_WP_Admin', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'SEO_Studio_WP_Admin', 'deactivate' ) );

add_action( 'plugins_loaded', array( 'SEO_Studio_WP_Llms_Txt', 'init' ) );
add_action( 'plugins_loaded', array( 'SEO_Studio_WP_Schema', 'init' ) );
add_action( 'plugins_loaded', array( 'SEO_Studio_WP_Crawlers', 'init' ) );
add_action( 'plugins_loaded', array( 'SEO_Studio_WP_Bangla_Slug', 'init' ) );
add_action( 'plugins_loaded', array( 'SEO_Studio_WP_Audit', 'init' ) );
add_action( 'plugins_loaded', array( 'SEO_Studio_WP_Admin', 'init' ) );
