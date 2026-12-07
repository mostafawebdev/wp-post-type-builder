<?php
/**
 * Plugin Name:       Typewright
 * Description:       Register custom post types and taxonomies from the admin, with an export to PHP for when the definitions should live in code.
 * Version:           1.0.0
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Author:            Mostafa Ahmed
 * Author URI:        https://mostafaweb.info
 * License:           MIT
 * Text Domain:       typewright
 */

defined( 'ABSPATH' ) || exit;

define( 'TYPEWRIGHT_VERSION', '1.0.0' );
define( 'TYPEWRIGHT_FILE', __FILE__ );
define( 'TYPEWRIGHT_DIR', plugin_dir_path( __FILE__ ) );

require_once TYPEWRIGHT_DIR . 'includes/class-typewright-definitions.php';
require_once TYPEWRIGHT_DIR . 'includes/class-typewright-labels.php';
require_once TYPEWRIGHT_DIR . 'includes/class-typewright-registrar.php';
require_once TYPEWRIGHT_DIR . 'includes/class-typewright-exporter.php';
require_once TYPEWRIGHT_DIR . 'includes/class-typewright-admin.php';

add_action( 'init', array( 'Typewright_Registrar', 'register' ), 5 );

if ( is_admin() ) {
	Typewright_Admin::boot();
}
