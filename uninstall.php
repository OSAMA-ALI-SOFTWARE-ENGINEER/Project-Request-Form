<?php
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) exit;

global $wpdb;
$table = $wpdb->prefix . 'project_requests';

// Backup before delete
$results = $wpdb->get_results("SELECT * FROM $table", ARRAY_A);

if ( $results ) {
    $upload_dir = wp_upload_dir();
    $backup = $upload_dir['basedir'] . '/project-requests-backup.json';
    file_put_contents( $backup, json_encode($results, JSON_PRETTY_PRINT) );
}

// Delete table
$wpdb->query("DROP TABLE IF EXISTS $table");
