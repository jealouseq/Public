<?php
/**
 * Runs when the plugin is deleted in Plugins → Delete: removes only the plugin's own settings and marks.
 * The four legal pages and the two menus stay (they are ordinary content and belong to the site owner).
 * Options and counters written by the theme (direktolog_rewrite_v, direktolog_content_saved, direktolog_build_md5,
 * login and form counters) are left alone: the theme stays active and uses them (a running login lockout is not reset).
 * In a network of sites the cleanup runs on every site: each site keeps its own settings.
 */
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

function direktolog_core_uninstall_site() {
    delete_option( 'direktolog_core_settings' );
    delete_option( 'direktolog_core_legal_v' );
    delete_option( 'direktolog_setup_v' );
    delete_option( 'direktolog_setup_full' );
    delete_option( 'direktolog_consent_page_v' );
    delete_option( 'direktolog_setup_lock' );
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
