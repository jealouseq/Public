<?php
/**
 * Runs when the plugin is deleted in Plugins → Delete: removes the plugin's settings and its small counters.
 * The four legal pages and the two menus stay (they are ordinary content and belong to the site owner).
 * In a network of sites the cleanup runs on every site: each site keeps its own settings and counters.
 */
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

function direktolog_core_uninstall_site() {
    global $wpdb;
    delete_option( 'direktolog_core_settings' );
    delete_option( 'direktolog_core_legal_v' );
    delete_option( 'direktolog_rewrite_v' );
    delete_option( 'direktolog_setup_v' );
    delete_option( 'direktolog_setup_full' );
    delete_option( 'direktolog_consent_page_v' );
    delete_option( 'direktolog_content_saved' ); /* время сохранения настроек для lastmod карты сайта (пишет тема) */

    /* Spam counters of the support and iPhone forms (global and per visitor) and of the login form, including their timeout rows. */
    delete_transient( 'direktolog_sp_all' );
    delete_transient( 'direktolog_ios_all' );
    foreach ( array( '_transient_direktolog_sp_', '_transient_timeout_direktolog_sp_', '_transient_direktolog_ios_', '_transient_timeout_direktolog_ios_', '_transient_direktolog_login_', '_transient_timeout_direktolog_login_', '_transient_direktolog_lostpw_', '_transient_timeout_direktolog_lostpw_' ) as $prefix ) {
        $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s", $wpdb->esc_like( $prefix ) . '%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
    }
}

if ( is_multisite() && function_exists( 'get_sites' ) ) {
    foreach ( get_sites( array( 'fields' => 'ids', 'number' => 0 ) ) as $direktolog_blog ) {
        switch_to_blog( (int) $direktolog_blog );
        direktolog_core_uninstall_site();
        restore_current_blog();
    }
} else {
    direktolog_core_uninstall_site();
}
