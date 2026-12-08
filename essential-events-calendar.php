<?php
/*
	Plugin Name: Essential Events Calendar
	Plugin URI:  https://latetotheparty.nl/
	Description: A simple, clear events calendar: events with date, time, venue, organizer and recurrence. No tickets, no prices.
	Version:     0.9.1
	Author:      Gyurka Jansen
	Author URI:  https://gyurka.nl/
	Requires at least: 6.5
	Requires PHP: 7.4
	License:     GPLv3
	Text Domain: essential-events-calendar
	Domain Path: /languages
*/

defined( 'ABSPATH' ) || exit;

define( 'LTP_EEC_VERSION', '0.9.1' );
define( 'LTP_EEC_EVENT', 'eec_event' );
define( 'LTP_EEC_VENUE', 'eec_venue' );
define( 'LTP_EEC_ORGANIZER', 'eec_organizer' );
define( 'LTP_EEC_CATEGORY', 'eec_category' );
define( 'LTP_EEC_DB_VERSION', '2' );

require_once plugin_dir_path( __FILE__ ) . 'functions.php';
require_once plugin_dir_path( __FILE__ ) . 'admin.php';
require_once plugin_dir_path( __FILE__ ) . 'frontend.php';

/*
 * Uninstall: removes the table and settings; events, venues and organizers are kept
 */

function ltp_eec_uninstall() {
	global $wpdb;
	$wpdb->query( 'DROP TABLE IF EXISTS ' . $wpdb->prefix . 'eec_occurrences' ); // phpcs:ignore
	delete_option( 'ltp_eec_settings' );
	delete_option( 'ltp_eec_db_version' );
}

function ltp_eec_load_textdomain() {
	load_plugin_textdomain( 'essential-events-calendar', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
}

function ltp_eec_activate() {
	ltp_eec_install();
	ltp_eec_register_post_types();
	flush_rewrite_rules();
	if ( ! wp_next_scheduled( 'ltp_eec_daily' ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'ltp_eec_daily' );
	}
}

function ltp_eec_deactivate() {
	wp_clear_scheduled_hook( 'ltp_eec_daily' );
	flush_rewrite_rules();
}

/*
 * Hooks and filters
 */

register_activation_hook( __FILE__, 'ltp_eec_activate' );
register_deactivation_hook( __FILE__, 'ltp_eec_deactivate' );
register_uninstall_hook( __FILE__, 'ltp_eec_uninstall' );

add_action( 'init', 'ltp_eec_load_textdomain', 1 );
add_action( 'plugins_loaded', 'ltp_eec_maybe_install' );
add_action( 'init', 'ltp_eec_register_post_types' );
add_action( 'init', 'ltp_eec_after_settings', 99 );
add_action( 'ltp_eec_daily', 'ltp_eec_daily' );
add_action( 'before_delete_post', 'ltp_eec_delete_post' );
add_action( 'transition_post_status', 'ltp_eec_status_change', 10, 3 );

add_action( 'add_meta_boxes', 'ltp_eec_add_meta_boxes' );
add_action( 'save_post', 'ltp_eec_save_post', 10, 2 );
add_action( 'admin_footer', 'ltp_eec_admin_footer' );
add_action( 'admin_menu', 'ltp_eec_settings_menu' );
add_action( 'admin_init', 'ltp_eec_settings_register' );
add_filter( 'manage_' . LTP_EEC_EVENT . '_posts_columns', 'ltp_eec_columns' );
add_action( 'manage_' . LTP_EEC_EVENT . '_posts_custom_column', 'ltp_eec_column', 10, 2 );
add_filter( 'manage_edit-' . LTP_EEC_EVENT . '_sortable_columns', 'ltp_eec_sortable' );
add_action( 'pre_get_posts', 'ltp_eec_admin_order' );

add_action( 'wp_enqueue_scripts', 'ltp_eec_maybe_enqueue' );
add_shortcode( 'essential_events_calendar', 'ltp_eec_shortcode' );
add_filter( 'the_content', 'ltp_eec_single_content' );
