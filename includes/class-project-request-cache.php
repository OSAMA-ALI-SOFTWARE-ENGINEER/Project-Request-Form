<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class project_request_cache {

    private static $cache_group = 'project_requests';
    private static $cache_expiration = 3600; // 1 hour

    public static function get( $key ) {
        return wp_cache_get( $key, self::$cache_group );
    }

    public static function set( $key, $data, $expiration = null ) {
        if ( $expiration === null ) {
            $expiration = self::$cache_expiration;
        }
        return wp_cache_set( $key, $data, self::$cache_group, $expiration );
    }

    public static function delete( $key ) {
        return wp_cache_delete( $key, self::$cache_group );
    }

    public static function flush() {
        return wp_cache_flush_group( self::$cache_group );
    }

    // Cache statistics
    public static function get_cached_stats() {
        $stats_key = 'dashboard_stats';
        $stats = self::get( $stats_key );
        
        if ( $stats === false ) {
            global $wpdb;
            $table = $wpdb->prefix . 'project_requests';
            
            $stats = [
                'total_requests' => $wpdb->get_var( "SELECT COUNT(*) FROM $table" ),
                'new_requests' => $wpdb->get_var( "SELECT COUNT(*) FROM $table WHERE status = 'new'" ),
                'in_progress' => $wpdb->get_var( "SELECT COUNT(*) FROM $table WHERE status = 'in-progress'" ),
                'completed' => $wpdb->get_var( "SELECT COUNT(*) FROM $table WHERE status = 'completed'" ),
                'urgent' => $wpdb->get_var( "SELECT COUNT(*) FROM $table WHERE priority = 'urgent'" ),
                'this_month' => $wpdb->get_var( "SELECT COUNT(*) FROM $table WHERE MONTH(created_at) = MONTH(CURRENT_DATE()) AND YEAR(created_at) = YEAR(CURRENT_DATE())" ),
                'cached_at' => current_time( 'timestamp' )
            ];
            
            self::set( $stats_key, $stats, 1800 ); // Cache for 30 minutes
        }
        
        return $stats;
    }

    // Cache recent requests
    public static function get_cached_recent_requests( $limit = 5 ) {
        $cache_key = 'recent_requests_' . $limit;
        $requests = self::get( $cache_key );
        
        if ( $requests === false ) {
            global $wpdb;
            $table = $wpdb->prefix . 'project_requests';
            
            $requests = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $table ORDER BY created_at DESC LIMIT %d", $limit ) );
            
            self::set( $cache_key, $requests, 900 ); // Cache for 15 minutes
        }
        
        return $requests;
    }

    // Cache filtered requests
    public static function get_cached_requests( $filters = [] ) {
        $cache_key = 'filtered_requests_' . md5( serialize( $filters ) );
        $requests = self::get( $cache_key );
        
        if ( $requests === false ) {
            global $wpdb;
            $table = $wpdb->prefix . 'project_requests';
            
            $where = "WHERE 1=1";
            $params = [];
            
            if ( ! empty( $filters['search'] ) ) {
                $like = '%' . $wpdb->esc_like( $filters['search'] ) . '%';
                $where .= " AND (email LIKE %s OR location LIKE %s OR project_type LIKE %s)";
                $params[] = $like; 
                $params[] = $like; 
                $params[] = $like;
            }
            if ( ! empty( $filters['from'] ) ) {
                $where .= " AND created_at >= %s";
                $params[] = $filters['from'] . " 00:00:00";
            }
            if ( ! empty( $filters['to'] ) ) {
                $where .= " AND created_at <= %s";
                $params[] = $filters['to'] . " 23:59:59";
            }
            if ( ! empty( $filters['status'] ) ) {
                $where .= " AND status = %s";
                $params[] = $filters['status'];
            }
            if ( ! empty( $filters['priority'] ) ) {
                $where .= " AND priority = %s";
                $params[] = $filters['priority'];
            }
            
            $query = "SELECT * FROM $table $where ORDER BY id DESC LIMIT 100";
            if ( ! empty( $params ) ) {
                $requests = $wpdb->get_results( $wpdb->prepare( $query, $params ), ARRAY_A );
            } else {
                $requests = $wpdb->get_results( $query, ARRAY_A );
            }
            
            self::set( $cache_key, $requests, 600 ); // Cache for 10 minutes
        }
        
        return $requests;
    }

    // Clear cache when data changes
    public static function clear_requests_cache() {
        self::delete( 'dashboard_stats' );
        self::delete( 'recent_requests_5' );
        
        // Clear filtered requests cache (approximate - could be improved with cache tags)
        wp_cache_flush_group( self::$cache_group );
    }

    // Cache email templates
    public static function get_cached_email_templates() {
        $cache_key = 'email_templates';
        $templates = self::get( $cache_key );
        
        if ( $templates === false ) {
            $templates = get_option( 'project_request_email_templates' );
            self::set( $cache_key, $templates, 3600 ); // Cache for 1 hour
        }
        
        return $templates;
    }

    public static function clear_email_templates_cache() {
        self::delete( 'email_templates' );
    }
}
