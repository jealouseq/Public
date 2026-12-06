<?php
/**
 * Runs when the plugin is deleted in Plugins → Delete: removes only the plugin's own settings and marks.
 * The two menus stay (they are ordinary content and belong to the site owner). Published legal pages that still hold
 * the plugin's [direktolog_legal …] shortcode become drafts (not deleted): without the plugin they would show only a stub.
 * Pages the owner rewrote with their own text stay published. A new install of the plugin publishes the drafts again.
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

    /* Документы, где остался шорткод плагина, — в черновики, с пометкой: новая установка вернёт их на свои адреса */
    global $wpdb;
    $like = '%' . $wpdb->esc_like( '[direktolog_legal' ) . '%';
    $ids  = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'page' AND post_status = 'publish' AND post_content LIKE %s", $like ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
    foreach ( $ids as $id ) {
        if ( ! is_wp_error( wp_update_post( array( 'ID' => (int) $id, 'post_status' => 'draft' ), true ) ) ) {
            update_post_meta( (int) $id, '_direktolog_uninstalled', 1 );
        }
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
