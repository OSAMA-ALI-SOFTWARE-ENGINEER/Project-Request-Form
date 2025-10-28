<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class project_request_db {

    public static function create_table() {
        global $wpdb;
        $table = $wpdb->prefix . 'project_requests';

        $charset = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE $table (
            id BIGINT(20) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            location VARCHAR(200) NOT NULL,
            project_type TEXT NOT NULL,
            email VARCHAR(200) NOT NULL,
            file VARCHAR(255),
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        ) $charset;";

        require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );
        dbDelta( $sql );
        
        // Update existing table structure if needed
        self::update_table_structure();
        
        // Create email logs table
        self::create_email_table();
    }
    
    public static function update_table_structure() {
        global $wpdb;
        $table = $wpdb->prefix . 'project_requests';
        
        // Check if table exists
        $table_exists = $wpdb->get_var( $wpdb->prepare( "SHOW TABLES LIKE %s", $table ) );
        if ( ! $table_exists ) {
            return;
        }
        
        // Check current columns
        $columns = $wpdb->get_results( "DESCRIBE $table", ARRAY_A );
        $column_names = array_column( $columns, 'Field' );
        
        // Add missing columns
        if ( ! in_array( 'location', $column_names ) ) {
            $wpdb->query( "ALTER TABLE $table ADD COLUMN location VARCHAR(200) NOT NULL DEFAULT ''" );
        }
        if ( ! in_array( 'project_type', $column_names ) ) {
            $wpdb->query( "ALTER TABLE $table ADD COLUMN project_type TEXT NOT NULL" );
        }
        if ( ! in_array( 'file', $column_names ) ) {
            $wpdb->query( "ALTER TABLE $table ADD COLUMN file VARCHAR(255) DEFAULT NULL" );
        }
        
        // Add new columns for enhanced functionality
        if ( ! in_array( 'status', $column_names ) ) {
            $wpdb->query( "ALTER TABLE $table ADD COLUMN status ENUM('new', 'in-progress', 'completed', 'cancelled') DEFAULT 'new'" );
        }
        if ( ! in_array( 'priority', $column_names ) ) {
            $wpdb->query( "ALTER TABLE $table ADD COLUMN priority ENUM('low', 'medium', 'high', 'urgent') DEFAULT 'medium'" );
        }
        if ( ! in_array( 'internal_notes', $column_names ) ) {
            $wpdb->query( "ALTER TABLE $table ADD COLUMN internal_notes TEXT DEFAULT NULL" );
        }
        if ( ! in_array( 'assigned_to', $column_names ) ) {
            $wpdb->query( "ALTER TABLE $table ADD COLUMN assigned_to BIGINT(20) DEFAULT NULL" );
        }
        if ( ! in_array( 'updated_at', $column_names ) ) {
            $wpdb->query( "ALTER TABLE $table ADD COLUMN updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP" );
        }
        
        // Add indexes for better performance
        $indexes = $wpdb->get_results( "SHOW INDEX FROM $table", ARRAY_A );
        $index_names = array_column( $indexes, 'Key_name' );
        
        if ( ! in_array( 'idx_status', $index_names ) ) {
            $wpdb->query( "ALTER TABLE $table ADD INDEX idx_status (status)" );
        }
        if ( ! in_array( 'idx_priority', $index_names ) ) {
            $wpdb->query( "ALTER TABLE $table ADD INDEX idx_priority (priority)" );
        }
        if ( ! in_array( 'idx_created_at', $index_names ) ) {
            $wpdb->query( "ALTER TABLE $table ADD INDEX idx_created_at (created_at)" );
        }
        if ( ! in_array( 'idx_email', $index_names ) ) {
            $wpdb->query( "ALTER TABLE $table ADD INDEX idx_email (email)" );
        }
        
        // Remove old columns if they exist
        if ( in_array( 'name', $column_names ) ) {
            $wpdb->query( "ALTER TABLE $table DROP COLUMN name" );
        }
        if ( in_array( 'message', $column_names ) ) {
            $wpdb->query( "ALTER TABLE $table DROP COLUMN message" );
        }
    }

    public static function insert_request( $data ) {
        global $wpdb;
        $result = $wpdb->insert(
            $wpdb->prefix . 'project_requests',
            $data,
            [ '%s', '%s', '%s', '%s' ]
        );
        
        if ( $result ) {
            project_request_cache::clear_requests_cache();
        }
        
        return $wpdb->insert_id;
    }

    public static function get_requests() {
        global $wpdb;
        return $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}project_requests ORDER BY id DESC" );
    }

    public static function get_request( $id ) {
        global $wpdb;
        return $wpdb->get_row( $wpdb->prepare("SELECT * FROM {$wpdb->prefix}project_requests WHERE id = %d", $id) );
    }
    
    public static function delete_request( $id ) {
        global $wpdb;
        $result = $wpdb->delete(
            $wpdb->prefix . 'project_requests',
            ['id' => $id],
            ['%d']
        );
        
        if ( $result ) {
            project_request_cache::clear_requests_cache();
        }
        
        return $result;
    }
    
    public static function delete_requests( $ids ) {
        global $wpdb;
        if ( empty( $ids ) ) return false;
        
        $placeholders = implode(',', array_fill(0, count($ids), '%d'));
        $query = "DELETE FROM {$wpdb->prefix}project_requests WHERE id IN ($placeholders)";
        $result = $wpdb->query( $wpdb->prepare( $query, $ids ) );
        
        if ( $result ) {
            project_request_cache::clear_requests_cache();
        }
        
        return $result;
    }
    
    public static function update_request( $id, $data ) {
        global $wpdb;
        $result = $wpdb->update(
            $wpdb->prefix . 'project_requests',
            $data,
            ['id' => $id],
            ['%s', '%s', '%s', '%s'],
            ['%d']
        );
        
        if ( $result !== false ) {
            project_request_cache::clear_requests_cache();
        }
        
        return $result;
    }
    
    public static function create_email_table() {
        global $wpdb;
        $table = $wpdb->prefix . 'project_request_emails';

        $charset = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE $table (
            id BIGINT(20) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            recipient_email VARCHAR(200) NOT NULL,
            cc_email VARCHAR(200) DEFAULT NULL,
            bcc_email VARCHAR(200) DEFAULT NULL,
            subject VARCHAR(500) NOT NULL,
            content LONGTEXT NOT NULL,
            sent_by BIGINT(20) UNSIGNED NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_recipient (recipient_email),
            INDEX idx_sent_by (sent_by),
            INDEX idx_created_at (created_at)
        ) $charset;";

        require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );
        dbDelta( $sql );
    }
}
