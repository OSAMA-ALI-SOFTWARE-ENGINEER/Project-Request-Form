<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class project_request_hooks {

    /**
     * Hook system for Project Request Plugin
     * Allows developers to extend functionality
     */

    /**
     * Before request submission
     * 
     * @param array $data Request data
     * @return array Modified request data
     */
    public static function before_request_submission( $data ) {
        return apply_filters( 'prp_before_request_submission', $data );
    }

    /**
     * After request submission
     * 
     * @param int $request_id The ID of the created request
     * @param array $data Request data
     */
    public static function after_request_submission( $request_id, $data ) {
        do_action( 'prp_after_request_submission', $request_id, $data );
    }

    /**
     * Before email sending
     * 
     * @param string $type Email type (confirmation, status_update, admin_notification)
     * @param array $data Request data
     * @param string $recipient_email Recipient email
     * @return bool Whether to send email
     */
    public static function before_email_send( $type, $data, $recipient_email ) {
        return apply_filters( 'prp_before_email_send', true, $type, $data, $recipient_email );
    }

    /**
     * Customize email content
     * 
     * @param array $email_data Email data (subject, body, headers)
     * @param string $type Email type
     * @param array $request_data Request data
     * @return array Modified email data
     */
    public static function customize_email_content( $email_data, $type, $request_data ) {
        return apply_filters( 'prp_email_content', $email_data, $type, $request_data );
    }

    /**
     * Customize form fields
     * 
     * @param array $fields Form fields
     * @return array Modified form fields
     */
    public static function customize_form_fields( $fields ) {
        return apply_filters( 'prp_form_fields', $fields );
    }

    /**
     * Customize admin table columns
     * 
     * @param array $columns Table columns
     * @return array Modified columns
     */
    public static function customize_admin_columns( $columns ) {
        return apply_filters( 'prp_admin_columns', $columns );
    }

    /**
     * Customize admin table row data
     * 
     * @param string $content Cell content
     * @param string $column_name Column name
     * @param array $row_data Row data
     * @return string Modified cell content
     */
    public static function customize_admin_cell_content( $content, $column_name, $row_data ) {
        return apply_filters( 'prp_admin_cell_content', $content, $column_name, $row_data );
    }

    /**
     * Before request deletion
     * 
     * @param int $request_id Request ID
     * @return bool Whether to allow deletion
     */
    public static function before_request_deletion( $request_id ) {
        return apply_filters( 'prp_before_request_deletion', true, $request_id );
    }

    /**
     * After request deletion
     * 
     * @param int $request_id Request ID
     */
    public static function after_request_deletion( $request_id ) {
        do_action( 'prp_after_request_deletion', $request_id );
    }

    /**
     * Before request update
     * 
     * @param int $request_id Request ID
     * @param array $data New request data
     * @return array Modified request data
     */
    public static function before_request_update( $request_id, $data ) {
        return apply_filters( 'prp_before_request_update', $data, $request_id );
    }

    /**
     * After request update
     * 
     * @param int $request_id Request ID
     * @param array $data Updated request data
     */
    public static function after_request_update( $request_id, $data ) {
        do_action( 'prp_after_request_update', $request_id, $data );
    }

    /**
     * Customize dashboard statistics
     * 
     * @param array $stats Dashboard statistics
     * @return array Modified statistics
     */
    public static function customize_dashboard_stats( $stats ) {
        return apply_filters( 'prp_dashboard_stats', $stats );
    }

    /**
     * Customize file validation
     * 
     * @param bool $is_valid Whether file is valid
     * @param array $file File data
     * @return bool Modified validation result
     */
    public static function customize_file_validation( $is_valid, $file ) {
        return apply_filters( 'prp_file_validation', $is_valid, $file );
    }

    /**
     * Customize CSV export data
     * 
     * @param array $rows Export rows
     * @param array $filters Applied filters
     * @return array Modified export rows
     */
    public static function customize_csv_export( $rows, $filters ) {
        return apply_filters( 'prp_csv_export', $rows, $filters );
    }

    /**
     * Add custom admin menu items
     */
    public static function add_custom_admin_menus() {
        do_action( 'prp_add_admin_menus' );
    }

    /**
     * Customize form validation
     * 
     * @param array $errors Validation errors
     * @param array $data Form data
     * @return array Modified validation errors
     */
    public static function customize_form_validation( $errors, $data ) {
        return apply_filters( 'prp_form_validation', $errors, $data );
    }

    /**
     * Customize status options
     * 
     * @param array $statuses Available statuses
     * @return array Modified statuses
     */
    public static function customize_status_options( $statuses ) {
        return apply_filters( 'prp_status_options', $statuses );
    }

    /**
     * Customize priority options
     * 
     * @param array $priorities Available priorities
     * @return array Modified priorities
     */
    public static function customize_priority_options( $priorities ) {
        return apply_filters( 'prp_priority_options', $priorities );
    }

    /**
     * Get available hooks documentation
     * 
     * @return array Available hooks
     */
    public static function get_available_hooks() {
        return [
            'prp_before_request_submission' => [
                'description' => 'Filter request data before submission',
                'parameters' => ['$data'],
                'return' => 'array',
                'example' => 'add_filter("prp_before_request_submission", "my_custom_filter", 10, 1);'
            ],
            'prp_after_request_submission' => [
                'description' => 'Action after request is submitted',
                'parameters' => ['$request_id', '$data'],
                'return' => 'void',
                'example' => 'add_action("prp_after_request_submission", "my_custom_action", 10, 2);'
            ],
            'prp_before_email_send' => [
                'description' => 'Filter whether to send email',
                'parameters' => ['$send', '$type', '$data', '$recipient_email'],
                'return' => 'bool',
                'example' => 'add_filter("prp_before_email_send", "my_email_filter", 10, 4);'
            ],
            'prp_email_content' => [
                'description' => 'Filter email content',
                'parameters' => ['$email_data', '$type', '$request_data'],
                'return' => 'array',
                'example' => 'add_filter("prp_email_content", "my_email_content_filter", 10, 3);'
            ],
            'prp_form_fields' => [
                'description' => 'Filter form fields',
                'parameters' => ['$fields'],
                'return' => 'array',
                'example' => 'add_filter("prp_form_fields", "my_form_fields_filter", 10, 1);'
            ],
            'prp_admin_columns' => [
                'description' => 'Filter admin table columns',
                'parameters' => ['$columns'],
                'return' => 'array',
                'example' => 'add_filter("prp_admin_columns", "my_columns_filter", 10, 1);'
            ],
            'prp_admin_cell_content' => [
                'description' => 'Filter admin table cell content',
                'parameters' => ['$content', '$column_name', '$row_data'],
                'return' => 'string',
                'example' => 'add_filter("prp_admin_cell_content", "my_cell_content_filter", 10, 3);'
            ],
            'prp_before_request_deletion' => [
                'description' => 'Filter whether to allow request deletion',
                'parameters' => ['$allow', '$request_id'],
                'return' => 'bool',
                'example' => 'add_filter("prp_before_request_deletion", "my_deletion_filter", 10, 2);'
            ],
            'prp_after_request_deletion' => [
                'description' => 'Action after request is deleted',
                'parameters' => ['$request_id'],
                'return' => 'void',
                'example' => 'add_action("prp_after_request_deletion", "my_deletion_action", 10, 1);'
            ],
            'prp_before_request_update' => [
                'description' => 'Filter request data before update',
                'parameters' => ['$data', '$request_id'],
                'return' => 'array',
                'example' => 'add_filter("prp_before_request_update", "my_update_filter", 10, 2);'
            ],
            'prp_after_request_update' => [
                'description' => 'Action after request is updated',
                'parameters' => ['$request_id', '$data'],
                'return' => 'void',
                'example' => 'add_action("prp_after_request_update", "my_update_action", 10, 2);'
            ],
            'prp_dashboard_stats' => [
                'description' => 'Filter dashboard statistics',
                'parameters' => ['$stats'],
                'return' => 'array',
                'example' => 'add_filter("prp_dashboard_stats", "my_stats_filter", 10, 1);'
            ],
            'prp_file_validation' => [
                'description' => 'Filter file validation',
                'parameters' => ['$is_valid', '$file'],
                'return' => 'bool',
                'example' => 'add_filter("prp_file_validation", "my_file_validation_filter", 10, 2);'
            ],
            'prp_csv_export' => [
                'description' => 'Filter CSV export data',
                'parameters' => ['$rows', '$filters'],
                'return' => 'array',
                'example' => 'add_filter("prp_csv_export", "my_csv_filter", 10, 2);'
            ],
            'prp_add_admin_menus' => [
                'description' => 'Action to add custom admin menus',
                'parameters' => [],
                'return' => 'void',
                'example' => 'add_action("prp_add_admin_menus", "my_admin_menus_action", 10);'
            ],
            'prp_form_validation' => [
                'description' => 'Filter form validation errors',
                'parameters' => ['$errors', '$data'],
                'return' => 'array',
                'example' => 'add_filter("prp_form_validation", "my_validation_filter", 10, 2);'
            ],
            'prp_status_options' => [
                'description' => 'Filter available status options',
                'parameters' => ['$statuses'],
                'return' => 'array',
                'example' => 'add_filter("prp_status_options", "my_status_options_filter", 10, 1);'
            ],
            'prp_priority_options' => [
                'description' => 'Filter available priority options',
                'parameters' => ['$priorities'],
                'return' => 'array',
                'example' => 'add_filter("prp_priority_options", "my_priority_options_filter", 10, 1);'
            ]
        ];
    }
}
