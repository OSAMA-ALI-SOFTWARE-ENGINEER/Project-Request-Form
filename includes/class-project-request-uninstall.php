<?php
// if ( ! defined( 'ABSPATH' ) ) exit;

// class project_request_uninstall {

//     public static function redirect_uninstall() {
//         wp_safe_redirect( admin_url('options-general.php?page=project-request-uninstall') );
//         exit;
//     }
// }

if ( ! defined( 'ABSPATH' ) ) exit;

class project_request_uninstall {

    /**
     * Runs when plugin is deactivated
     * - Clears transients, scheduled tasks, temporary data.
     */
    public static function on_deactivate() {
        global $wpdb;

        // Clear plugin-specific transients
        $wpdb->query( "DELETE FROM $wpdb->options WHERE option_name LIKE '_transient_prp_%' OR option_name LIKE '_transient_timeout_prp_%'" );

        // Unschedule cron jobs if any
        $timestamp = wp_next_scheduled( 'prp_cron_event' );
        if ( $timestamp ) {
            wp_unschedule_event( $timestamp, 'prp_cron_event' );
        }

        // Save log for reference
        update_option( 'prp_last_deactivated', current_time( 'mysql' ) );
    }

    /**
     * Runs when plugin is uninstalled (via WP delete from Plugins page)
     * - Removes all plugin data, tables, and options.
     */
    public static function uninstall() {
        global $wpdb;

        // Drop custom table
        $table_name = $wpdb->prefix . 'project_requests';
        $wpdb->query( "DROP TABLE IF EXISTS $table_name" );

        // Delete plugin-specific options
        delete_option( 'prp_last_deactivated' );
        delete_option( 'prp_version' );

        // Clean plugin-related transients
        $wpdb->query( "DELETE FROM $wpdb->options WHERE option_name LIKE '_transient_prp_%' OR option_name LIKE '_transient_timeout_prp_%'" );

        // Remove custom post type data (if exists)
        $requests = get_posts([
            'post_type'   => 'project_request',
            'numberposts' => -1,
            'post_status' => 'any',
        ]);
        foreach ( $requests as $request ) {
            wp_delete_post( $request->ID, true ); // true = force delete
        }
    }
}
