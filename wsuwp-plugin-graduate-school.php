<?php
/**
 * Plugin Name: WSUWP Graduate School Plugin
 * Plugin URI: https://github.com/wsuwebteam/wsuwp-plugin-graduate-school
 * Description: Graduate program factsheets, application guidance, and searchable degree listings for the WSU Graduate School.
 * Version: 1.5.3
 * Requires PHP: 7.3
 * Author: WSU Graduate School
 * Author URI: https://gradschool.wsu.edu/
 * Text Domain: wsuwp-plugin-graduate-school
 */



// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

define( 'WSUWPPLUGINGRADUATEVERSION', '1.5.3' );

add_action( 'after_setup_theme', 'wsuwp_plugin_graduate_init' );

function wsuwp_plugin_graduate_init() {

		// Initiate plugin
		require_once __DIR__ . '/includes/plugin.php';

}


require_once dirname( __FILE__ ) . '/legacy/class-wsuwp-graduate-school-theme.php';
require_once dirname( __FILE__ ) . '/legacy/class-wsuwp-graduate-degree-programs.php';

add_action( 'after_setup_theme', 'WSUWP_Graduate_School_Theme' );
/**
 * Starts the main class controlling the theme.
 *
 * @since 0.5.0
 *
 * @return \WSUWP_Graduate_School_Theme
 */
function WSUWP_Graduate_School_Theme() {
	return WSUWP_Graduate_School_Theme::get_instance();
}

add_action( 'after_setup_theme', 'WSUWP_Graduate_Degree_Programs' );
/**
 * Starts the Graduate School degree programs functionality.
 *
 * @since 0.4.0
 *
 * @return \WSUWP_Graduate_Degree_Programs
 */
function WSUWP_Graduate_Degree_Programs() {
	return WSUWP_Graduate_Degree_Programs::get_instance();
}

/**
 * Retrieves the instance of the graduate degree program name taxonomy.
 *
 * @since 0.4.0
 *
 * @return WSUWP_Graduate_Degree_Program_Name_Taxonomy
 */
function WSUWP_Graduate_Degree_Program_Name_Taxonomy() {
	return WSUWP_Graduate_Degree_Program_Name_Taxonomy::get_instance();
}

/**
 * Retrieves the instance of the graduate degree degree type taxonomy.
 *
 * @since 0.4.0
 *
 * @return WSUWP_Graduate_Degree_Degree_Type_Taxonomy
 */
function WSUWP_Graduate_Degree_Degree_Type_Taxonomy() {
	return WSUWP_Graduate_Degree_Degree_Type_Taxonomy::get_instance();
}
