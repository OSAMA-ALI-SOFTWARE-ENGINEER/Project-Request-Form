<?php
if (! defined('ABSPATH')) exit;

class project_request_admin
{

    public function __construct()
    {
        add_action('admin_menu', [$this, 'menu']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_admin_scripts']);
        add_action('wp_dashboard_setup', [$this, 'add_dashboard_widget']);
        // Intercept export triggers early to avoid header warnings
        add_action('admin_init', [$this, 'maybe_handle_export_redirect']);
        // Dedicated CSV export endpoint to avoid "headers already sent"
        add_action('admin_post_prp_export_csv', [$this, 'handle_export_csv_request']);
    }

    public function enqueue_admin_scripts($hook)
    {
        if ($hook === 'toplevel_page_project-requests' || $hook === 'project-requests_page_project-request-email-composer') {
            wp_add_inline_style('wp-admin', '
                /* WordPress Admin Standard Styles */
                .project-requests-container {
                    background: #fff;
                    border: 1px solid #c3c4c7;
                    border-radius: 4px;
                    box-shadow: 0 1px 1px rgba(0,0,0,.04);
                    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen-Sans, Ubuntu, Cantarell, "Helvetica Neue", sans-serif;
                }
                
                /* Header Section - WordPress Standard */
                .project-requests-header {
                    background: #fff;
                    border-bottom: 1px solid #c3c4c7;
                    padding: 20px;
                    margin: -20px -20px 20px -20px;
                }
                
                .project-requests-header h1 {
                    color: #1d2327;
                    margin: 0;
                    font-size: 23px;
                    font-weight: 400;
                    line-height: 1.3;
                }
                
                .project-requests-header .subtitle {
                    color: #646970;
                    margin-top: 8px;
                    font-size: 14px;
                    line-height: 1.4;
                }
                
                /* Action Buttons - WordPress Standard */
                .project-requests-actions { 
                    margin-bottom: 20px; 
                    padding: 16px;
                    background: #f6f7f7;
                    border: 1px solid #c3c4c7;
                    border-radius: 4px;
                }
                
                .project-requests-actions .button { 
                    margin-right: 8px; 
                    margin-bottom: 8px;
                    border-radius: 3px;
                    font-size: 13px;
                    line-height: 2.15384615;
                    padding: 0 12px;
                    border: 1px solid #c3c4c7;
                    background: #f6f7f7;
                    color: #2c3338;
                    text-decoration: none;
                    transition: none;
                }
                
                .project-requests-actions .button:hover {
                    background: #f0f0f1;
                    border-color: #8c8f94;
                    color: #1d2327;
                }
                
                .project-requests-actions .button-primary {
                    background: #2271b1;
                    border-color: #2271b1;
                    color: #fff;
                }
                
                .project-requests-actions .button-primary:hover {
                    background: #135e96;
                    border-color: #135e96;
                    color: #fff;
                }
                
                .project-requests-actions select {
                    min-width: 200px;
                    padding: 8px 12px;
                    border: 1px solid #c3c4c7;
                    border-radius: 3px;
                    background: #fff;
                    margin-right: 8px;
                    font-size: 13px;
                }
                
                .project-requests-actions select:focus {
                    border-color: #2271b1;
                    box-shadow: 0 0 0 1px #2271b1;
                    outline: none;
                }
                
                /* Combined Controls Row - Single Row Layout */
                .project-requests-controls-row {
                    display: flex;
                    align-items: center;
                    gap: 15px;
                    margin: 20px 0;
                    padding: 12px 16px;
                    background: #f6f7f7;
                    border: 1px solid #c3c4c7;
                    border-radius: 4px;
                    flex-wrap: nowrap;
                    overflow-x: auto;
                    min-height: 50px;
                    scrollbar-width: thin;
                    scrollbar-color: #c3c4c7 #f6f7f7;
                }
                
                .project-requests-controls-row::-webkit-scrollbar {
                    height: 6px;
                }
                
                .project-requests-controls-row::-webkit-scrollbar-track {
                    background: #f6f7f7;
                    border-radius: 3px;
                }
                
                .project-requests-controls-row::-webkit-scrollbar-thumb {
                    background: #c3c4c7;
                    border-radius: 3px;
                }
                
                .project-requests-controls-row::-webkit-scrollbar-thumb:hover {
                    background: #8c8f94;
                }
                
                .bulk-actions-form,
                .filters-form,
                .search-form {
                    display: flex;
                    align-items: center;
                    gap: 8px;
                    flex-shrink: 0;
                }
                
                .bulk-actions-section,
                .filters-section,
                .search-section {
                    display: flex;
                    align-items: center;
                    gap: 6px;
                }
                
                .bulk-actions-section select,
                .filters-section select {
                    min-width: 120px;
                    max-width: 140px;
                    padding: 6px 8px;
                    border: 1px solid #c3c4c7;
                    border-radius: 3px;
                    background: #fff;
                    font-size: 13px;
                    height: 32px;
                }
                
                .search-section .search-input {
                    min-width: 180px;
                    max-width: 220px;
                    padding: 6px 8px;
                    border: 1px solid #c3c4c7;
                    border-radius: 3px;
                    background: #fff;
                    font-size: 13px;
                    height: 32px;
                }
                
                .bulk-actions-section select:focus,
                .filters-section select:focus,
                .search-section .search-input:focus {
                    border-color: #2271b1;
                    box-shadow: 0 0 0 1px #2271b1;
                    outline: none;
                }
                
                .bulk-actions-form .button,
                .filters-form .button,
                .search-form .button {
                    height: 32px;
                    padding: 0 10px;
                    font-size: 13px;
                    line-height: 1.4;
                    border-radius: 3px;
                    white-space: nowrap;
                    flex-shrink: 0;
                }
                
                /* Responsive Design for All Devices */
                @media (max-width: 1400px) {
                    .bulk-actions-section select,
                    .filters-section select {
                        min-width: 100px;
                        max-width: 120px;
                    }
                    .search-section .search-input {
                        min-width: 150px;
                        max-width: 180px;
                    }
                }
                
                @media (max-width: 1200px) {
                    .project-requests-controls-row {
                        flex-wrap: wrap;
                        gap: 10px;
                        padding: 10px;
                    }
                    .bulk-actions-section select,
                    .filters-section select {
                        min-width: 90px;
                        max-width: 110px;
                    }
                    .search-section .search-input {
                        min-width: 120px;
                        max-width: 150px;
                    }
                }
                
                @media (max-width: 992px) {
                    .project-requests-controls-row {
                        flex-direction: column;
                        align-items: stretch;
                        gap: 8px;
                    }
                    .bulk-actions-form,
                    .filters-form,
                    .search-form {
                        justify-content: flex-start;
                        width: 100%;
                    }
                    .bulk-actions-section,
                    .filters-section,
                    .search-section {
                        width: 100%;
                        justify-content: flex-start;
                    }
                    .bulk-actions-section select,
                    .filters-section select,
                    .search-section .search-input {
                        flex: 1;
                        max-width: none;
                        min-width: auto;
                    }
                }
                
                @media (max-width: 768px) {
                    .project-requests-controls-row {
                        padding: 8px;
                        margin: 15px 0;
                    }
                    .bulk-actions-section,
                    .filters-section,
                    .search-section {
                        flex-direction: column;
                        gap: 5px;
                        align-items: stretch;
                    }
                    .bulk-actions-form .button,
                    .filters-form .button,
                    .search-form .button {
                        width: 100%;
                    }
                }
                
                @media (max-width: 480px) {
                    .project-requests-controls-row {
                        margin: 10px 0;
                        padding: 6px;
                    }
                    .bulk-actions-section select,
                    .filters-section select,
                    .search-section .search-input {
                        font-size: 12px;
                        padding: 5px 6px;
                        height: 30px;
                    }
                    .bulk-actions-form .button,
                    .filters-form .button,
                    .search-form .button {
                        height: 30px;
                        font-size: 12px;
                        padding: 0 8px;
                    }
                }
                
                /* Legacy styles - keeping for backward compatibility */
                
                .project-requests-search-form:first-of-type {
                    margin-bottom: 15px;
                }
                
                .project-requests-search-form label {
                    font-weight: 600;
                    color: #1d2327;
                    margin-bottom: 4px;
                    display: block;
                    font-size: 14px;
                }
                
                .project-requests-search-form input[type="search"],
                .project-requests-search-form input[type="date"],
                .project-requests-search-form select { 
                    margin-right: 8px; 
                    margin-bottom: 8px;
                    border-radius: 3px;
                    border: 1px solid #8c8f94;
                    padding: 6px 8px;
                    font-size: 14px;
                    line-height: 1.4;
                    background: #fff;
                    color: #2c3338;
                }
                
                .project-requests-search-form input[type="search"]:focus,
                .project-requests-search-form input[type="date"]:focus,
                .project-requests-search-form select:focus {
                    border-color: #2271b1;
                    box-shadow: 0 0 0 1px #2271b1;
                    outline: 2px solid transparent;
                }
                
                .project-requests-search-form input[type="submit"] { 
                    margin-right: 8px; 
                    border-radius: 3px;
                    background: #2271b1;
                    border: 1px solid #2271b1;
                    color: #fff;
                    padding: 6px 12px;
                    font-size: 13px;
                    line-height: 2.15384615;
                }
                
                .project-requests-search-form input[type="submit"]:hover {
                    background: #135e96;
                    border-color: #135e96;
                }
                
                /* Table Styling - WordPress Standard */
                .project-requests-table {
                    border: 1px solid #c3c4c7;
                    border-radius: 4px;
                    background: #fff;
                }
                
                .project-requests-table th {
                    background: #f6f7f7;
                    font-weight: 600;
                    color: #1d2327;
                    border-bottom: 1px solid #c3c4c7;
                    padding: 12px;
                    font-size: 14px;
                    text-align: left;
                }
                
                .project-requests-table td {
                    padding: 12px;
                    border-bottom: 1px solid #f0f0f1;
                    font-size: 14px;
                    color: #2c3338;
                    vertical-align: middle;
                }
                
                .project-requests-table tr:hover {
                    background: #f6f7f7;
                }
                
                .project-requests-table .button-small { 
                    margin-right: 4px; 
                    border-radius: 3px;
                    font-size: 12px;
                    line-height: 1.8;
                    padding: 2px 8px;
                    border: 1px solid #c3c4c7;
                    background: #f6f7f7;
                    color: #2c3338;
                    text-decoration: none;
                }
                
                .project-requests-table .button-small:hover {
                    background: #f0f0f1;
                    border-color: #8c8f94;
                    color: #1d2327;
                }
                
                /* Status Badges - WordPress Standard */
                .status-badge {
                    display: inline-block;
                    padding: 4px 8px;
                    border-radius: 3px;
                    font-size: 12px;
                    font-weight: 600;
                    text-transform: uppercase;
                    color: #fff;
                    line-height: 1;
                }
                
                .status-new { 
                    background: #2271b1;
                }
                .status-in-progress { 
                    background: #dba617;
                }
                .status-completed { 
                    background: #00a32a;
                }
                .status-cancelled { 
                    background: #d63638;
                }
                
                /* Priority Badges - WordPress Standard */
                .priority-badge {
                    display: inline-block;
                    padding: 4px 8px;
                    border-radius: 3px;
                    font-size: 12px;
                    font-weight: 600;
                    text-transform: uppercase;
                    color: #fff;
                    line-height: 1;
                }
                
                .priority-low { 
                    background: #8c8f94;
                }
                .priority-medium { 
                    background: #dba617;
                }
                .priority-high { 
                    background: #d63638;
                }
                .priority-urgent { 
                    background: #d63638;
                    border: 2px solid #ff6b6b;
                }
                
                /* Pagination - WordPress Standard */
                .project-requests-pagination {
                    margin: 20px 0;
                    display: flex;
                    justify-content: space-between;
                    align-items: center;
                    flex-wrap: wrap;
                    gap: 12px;
                    padding: 16px;
                    background: #f6f7f7;
                    border: 1px solid #c3c4c7;
                    border-radius: 4px;
                }
                
                .pagination-info {
                    color: #646970;
                    font-size: 14px;
                }
                
                .pagination-links {
                    display: flex;
                    gap: 4px;
                    align-items: center;
                }
                
                .pagination-links .button {
                    border-radius: 3px;
                    font-size: 13px;
                    line-height: 2.15384615;
                    padding: 0 8px;
                    border: 1px solid #c3c4c7;
                    background: #f6f7f7;
                    color: #2c3338;
                    text-decoration: none;
                }
                
                .pagination-links .button:hover {
                    background: #f0f0f1;
                    border-color: #8c8f94;
                    color: #1d2327;
                }
                
                .pagination-links .button-primary {
                    background: #2271b1;
                    border-color: #2271b1;
                    color: #fff;
                }
                
                .pagination-links .button-primary:hover {
                    background: #135e96;
                    border-color: #135e96;
                    color: #fff;
                }
                
                .pagination-dots {
                    padding: 0 8px;
                    color: #646970;
                    font-size: 13px;
                }
                
                /* Form Table - WordPress Standard */
                .project-requests-form-table { 
                    border: 1px solid #c3c4c7;
                    border-radius: 4px;
                    background: #fff;
                }
                
                .project-requests-form-table th { 
                    width: 150px; 
                    background: #f6f7f7;
                    font-weight: 600;
                    color: #1d2327;
                    padding: 12px;
                    border-bottom: 1px solid #c3c4c7;
                    font-size: 14px;
                }
                
                .project-requests-form-table td {
                    padding: 12px;
                    border-bottom: 1px solid #f0f0f1;
                }
                
                .project-requests-form-table input,
                .project-requests-form-table select,
                .project-requests-form-table textarea { 
                    width: 100%; 
                    max-width: 500px; 
                    border-radius: 3px;
                    border: 1px solid #8c8f94;
                    padding: 6px 8px;
                    font-size: 14px;
                    line-height: 1.4;
                    background: #fff;
                    color: #2c3338;
                }
                
                .project-requests-form-table input:focus,
                .project-requests-form-table select:focus,
                .project-requests-form-table textarea:focus {
                    border-color: #2271b1;
                    box-shadow: 0 0 0 1px #2271b1;
                    outline: 2px solid transparent;
                }
                
                /* Email Form - WordPress Standard */
                .email-send-form {
                    background: #f6f7f7;
                    border: 1px solid #c3c4c7;
                    border-radius: 4px;
                    padding: 16px;
                    margin: 20px 0;
                }
                
                .email-send-form h3 {
                    color: #1d2327;
                    margin-top: 0;
                    border-bottom: 1px solid #c3c4c7;
                    padding-bottom: 12px;
                    font-size: 18px;
                    font-weight: 600;
                }
                
                .email-send-form .button-primary {
                    background: #2271b1;
                    border: 1px solid #2271b1;
                    color: #fff;
                    border-radius: 3px;
                    padding: 6px 12px;
                    font-size: 13px;
                    line-height: 2.15384615;
                }
                
                .email-send-form .button-primary:hover {
                    background: #135e96;
                    border-color: #135e96;
                    color: #fff;
                }
                
                /* Mobile Responsiveness */
                @media (max-width: 768px) {
                    .project-requests-header {
                        margin: -20px -10px 20px -10px;
                        padding: 15px;
                    }
                    
                    .project-requests-header h1 {
                        font-size: 24px;
                    }
                    
                    .project-requests-search-form {
                        display: flex;
                        flex-direction: column;
                        gap: 10px;
                        padding: 15px;
                    }
                    
                    .project-requests-search-form input,
                    .project-requests-search-form select {
                        width: 100%;
                        margin-right: 0;
                    }
                    
                    .project-requests-table {
                        font-size: 12px;
                    }
                    
                    .project-requests-table th,
                    .project-requests-table td {
                        padding: 8px 5px;
                    }
                    
                    .project-requests-pagination {
                        flex-direction: column;
                        align-items: stretch;
                        padding: 10px;
                    }
                    
                    .pagination-links {
                        justify-content: center;
                        flex-wrap: wrap;
                    }
                    
                    .project-requests-actions {
                        padding: 10px;
                    }
                    
                    .project-requests-actions .button {
                        width: 100%;
                        margin-right: 0;
                        margin-bottom: 10px;
                    }
                }
                
                /* Loading States */
                .loading {
                    opacity: 0.6;
                    pointer-events: none;
                }
                
                /* Success/Error Messages */
                .notice {
                    border-radius: 6px;
                    border-left-width: 4px;
                    color:black;
                }
                
                /* Custom Scrollbar */
                .project-requests-table::-webkit-scrollbar {
                    height: 8px;
                }
                
                .project-requests-table::-webkit-scrollbar-track {
                    background: #f1f1f1;
                    border-radius: 4px;
                }
                
                .project-requests-table::-webkit-scrollbar-thumb {
                    background: #c1c1c1;
                    border-radius: 4px;
                }
                
                .project-requests-table::-webkit-scrollbar-thumb:hover {
                    background: #a8a8a8;
                }
                
                /* Email Composer Styles */
                .email-composer-container {
                    background: #fff;
                    border: 1px solid #c3c4c7;
                    border-radius: 4px;
                    box-shadow: 0 1px 1px rgba(0,0,0,.04);
                    padding: 20px;
                    margin: 20px 0;
                }
                
                .email-composer-form {
                    max-width: 800px;
                }
                
                .email-composer-form .form-field {
                    margin-bottom: 20px;
                }
                
                .email-composer-form label {
                    display: block;
                    font-weight: 600;
                    color: #1d2327;
                    margin-bottom: 5px;
                    font-size: 14px;
                }
                
                .email-composer-form input[type="email"],
                .email-composer-form input[type="text"] {
                    width: 100%;
                    max-width: 500px;
                    border-radius: 3px;
                    border: 1px solid #8c8f94;
                    padding: 6px 8px;
                    font-size: 14px;
                    line-height: 1.4;
                    background: #fff;
                    color: #2c3338;
                }
                
                .email-composer-form input:focus {
                    border-color: #2271b1;
                    box-shadow: 0 0 0 1px #2271b1;
                    outline: 2px solid transparent;
                }
                
                .email-composer-form .wp-editor-container {
                    border: 1px solid #8c8f94;
                    border-radius: 3px;
                }
                
                .email-composer-form .button-primary {
                    background: #2271b1;
                    border: 1px solid #2271b1;
                    color: #fff;
                    border-radius: 3px;
                    padding: 6px 12px;
                    font-size: 13px;
                    line-height: 2.15384615;
                    margin-right: 8px;
                }
                
                .email-composer-form .button-primary:hover {
                    background: #135e96;
                    border-color: #135e96;
                    color: #fff;
                }
                
                .email-composer-form .button-secondary {
                    background: #f6f7f7;
                    border: 1px solid #c3c4c7;
                    color: #2c3338;
                    border-radius: 3px;
                    padding: 6px 12px;
                    font-size: 13px;
                    line-height: 2.15384615;
                    margin-right: 8px;
                }
                
                .email-composer-form .button-secondary:hover {
                    background: #f0f0f1;
                    border-color: #8c8f94;
                    color: #1d2327;
                }
                
                .email-templates-section {
                    background: #f6f7f7;
                    border: 1px solid #c3c4c7;
                    border-radius: 4px;
                    padding: 16px;
                    margin: 20px 0;
                }
                
                .email-templates-section h3 {
                    margin-top: 0;
                    color: #1d2327;
                    font-size: 16px;
                    font-weight: 600;
                }
                
                .template-buttons {
                    display: flex;
                    gap: 8px;
                    flex-wrap: wrap;
                    margin-top: 10px;
                }
                
                .template-buttons .button {
                    background: #f6f7f7;
                    border: 1px solid #c3c4c7;
                    color: #2c3338;
                    border-radius: 3px;
                    padding: 4px 8px;
                    font-size: 12px;
                    line-height: 1.8;
                }
                
                .template-buttons .button:hover {
                    background: #f0f0f1;
                    border-color: #8c8f94;
                    color: #1d2327;
                }
                
                .email-preview {
                    background: #f9f9f9;
                    border: 1px solid #ddd;
                    border-radius: 3px;
                    padding: 15px;
                    margin-top: 15px;
                    font-family: Arial, sans-serif;
                    font-size: 14px;
                    line-height: 1.5;
                }
                
                .email-preview h4 {
                    margin-top: 0;
                    color: #1d2327;
                }
                
                .email-stats {
                    background: #f6f7f7;
                    border: 1px solid #c3c4c7;
                    border-radius: 4px;
                    padding: 12px;
                    margin: 15px 0;
                    font-size: 13px;
                    color: #646970;
                }
                
                /* Email Template Management Styles */
                .template-section {
                    background: #fff;
                    border: 1px solid #c3c4c7;
                    border-radius: 4px;
                    padding: 16px;
                    margin: 15px 0;
                }
                
                .template-section h4 {
                    margin-top: 0;
                    color: #1d2327;
                    font-size: 16px;
                    font-weight: 600;
                    border-bottom: 1px solid #c3c4c7;
                    padding-bottom: 8px;
                }
                
                .email-variables {
                    background: #f6f7f7;
                    border: 1px solid #c3c4c7;
                    border-radius: 4px;
                    padding: 16px;
                    margin: 15px 0;
                }
                
                .email-variables h4 {
                    margin-top: 0;
                    color: #1d2327;
                    font-size: 14px;
                    font-weight: 600;
                }
                
                .shortcode-grid {
                    display: grid;
                    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
                    gap: 8px;
                    margin-top: 10px;
                }
                
                .shortcode-item {
                    background: #fff;
                    border: 1px solid #c3c4c7;
                    border-radius: 3px;
                    padding: 8px;
                    font-size: 12px;
                }
                
                .shortcode-item code {
                    background: #f0f0f1;
                    padding: 2px 4px;
                    border-radius: 3px;
                    font-family: monospace;
                    color: #d63638;
                    font-weight: 600;
                }
            ');
        }

        // Enqueue WordPress editor scripts for email composer
        if ($hook === 'project-requests_page_project-request-email-composer') {
            wp_enqueue_script('editor');
            wp_enqueue_script('quicktags');
            wp_enqueue_style('editor-buttons');
        }
    }

    public function menu()
    {
        add_menu_page(
            'Project Requests',
            'Project Requests',
            'manage_options',
            'project-requests',
            [$this, 'list_requests'],
            'dashicons-feedback',
            25
        );

        // Add Email Composer submenu
        add_submenu_page(
            'project-requests',
            'Email Composer',
            'Email Composer',
            'manage_options',
            'project-request-email-composer',
            [$this, 'render_email_composer']
        );
    }

    private function label_for($col)
    {
        $map = [
            'id'            => 'ID',
            'location'      => 'Location',
            'project_type'  => 'Description',
            'email'         => 'Email',
            'file'          => 'File',
            'attachment'    => 'Attachment',
            'created_at'    => 'Date Submitted',
            'created'       => 'Date Submitted',
            'status'        => 'Status',
            'priority'      => 'Priority',
            'internal_notes' => 'Notes',
            'assigned_to'   => 'Assigned To',
            'updated_at'    => 'Last Updated',
        ];
        return $map[$col] ?? ucwords(str_replace('_', ' ', $col));
    }

    private function get_file_type_label($extension)
    {
        $file_types = [
            // Images
            'jpg' => '📷 Image',
            'jpeg' => '📷 Image',
            'png' => '📷 Image',
            'gif' => '📷 Image',
            'webp' => '📷 Image',
            'bmp' => '📷 Image',
            'tiff' => '📷 Image',
            'svg' => '📷 Vector',
            // Documents
            'pdf' => '📄 PDF',
            'doc' => '📄 Word',
            'docx' => '📄 Word',
            'txt' => '📄 Text',
            'rtf' => '📄 RTF',
            'odt' => '📄 ODT',
            // Videos
            'mp4' => '🎥 Video',
            'avi' => '🎥 Video',
            'mov' => '🎥 Video',
            'wmv' => '🎥 Video',
            'flv' => '🎥 Video',
            'webm' => '🎥 Video',
            'mkv' => '🎥 Video',
            '3gp' => '🎥 Video',
            // Audio
            'mp3' => '🎵 Audio',
            'wav' => '🎵 Audio',
            'ogg' => '🎵 Audio',
            'm4a' => '🎵 Audio'
        ];

        return $file_types[$extension] ?? '📁 File';
    }

    private function export_csv($table, $filters = [], $ids = [])
    {
        global $wpdb;

        $where = "WHERE 1=1";
        $params = [];

        // Filters
        if (! empty($filters['search'])) {
            $like = '%' . $wpdb->esc_like($filters['search']) . '%';
            $where .= " AND (email LIKE %s OR location LIKE %s OR project_type LIKE %s)";
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }
        if (! empty($filters['status'])) {
            $where .= " AND status = %s";
            $params[] = $filters['status'];
        }
        if (! empty($filters['priority'])) {
            $where .= " AND priority = %s";
            $params[] = $filters['priority'];
        }

        if (! empty($ids)) {
            $placeholders = implode(',', array_fill(0, count($ids), '%d'));
            $where .= " AND id IN ($placeholders)";
            $params = array_merge($params, $ids);
        }

        $query = "SELECT * FROM $table $where ORDER BY id DESC";
        if (! empty($params)) {
            $rows = $wpdb->get_results($wpdb->prepare($query, $params), ARRAY_A);
        } else {
            $rows = $wpdb->get_results($query, ARRAY_A);
        }

        if (empty($rows)) {
            wp_die('No requests to export.');
        }

        // Clear any existing output buffers (ensure clean headers)
        while (ob_get_level()) { ob_end_clean(); }

        // Send no-cache headers via WP helper
        if (function_exists('nocache_headers')) { nocache_headers(); }

        // Set headers for CSV download
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=project-requests-' . date('Y-m-d-H-i-s') . '.csv');
        header('Cache-Control: no-cache, must-revalidate');
        header('Expires: Sat, 26 Jul 2097 05:00:00 GMT');

        // Create output stream
        $output = fopen('php://output', 'w');

        // Add BOM for UTF-8
        fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));

        // Add headers with proper labels (excluding ID and file columns)
        $headers = [];
        foreach (array_keys($rows[0]) as $col) {
            if (! in_array($col, ['id', 'file', 'attachment', 'upload', 'attachment_url', 'file_url'])) {
                $headers[] = $this->label_for($col);
            }
        }
        fputcsv($output, $headers);

        // Add data rows
        foreach ($rows as $r) {
            $formatted_row = [];
            foreach ($r as $key => $value) {
                // Skip ID and file columns from CSV export
                if (in_array($key, ['id', 'file', 'attachment', 'upload', 'attachment_url', 'file_url'])) {
                    continue;
                }

                if ($key === 'created_at' || $key === 'updated_at') {
                    $formatted_row[] = ! empty($value) ? date('Y-m-d H:i:s', strtotime((string)$value)) : '';
                } elseif ($key === 'internal_notes') {
                    // Clean up notes for CSV
                    $val_str = is_scalar($value) ? (string)$value : '';
                    $formatted_row[] = str_replace(["\r\n", "\n", "\r"], ' ', $val_str);
                } else {
                    $formatted_row[] = is_scalar($value) ? (string)$value : '';
                }
            }
            fputcsv($output, $formatted_row);
        }

        fclose($output);
        exit;
    }

    // Handle admin-post CSV export early (before any admin UI output)
    public function handle_export_csv_request()
    {
        if (! current_user_can('manage_options')) { wp_die('Unauthorized', 403); }

        check_admin_referer('prp_export_csv');

        global $wpdb;
        $table = $wpdb->prefix . 'project_requests';

        $filters = [
            'search' => isset($_GET['s']) ? sanitize_text_field(wp_unslash($_GET['s'])) : '',
            'status' => isset($_GET['status']) ? sanitize_text_field(wp_unslash($_GET['status'])) : '',
            'priority' => isset($_GET['priority']) ? sanitize_text_field(wp_unslash($_GET['priority'])) : ''
        ];

        $ids = [];
        if (! empty($_GET['ids']) && is_array($_GET['ids'])) {
            $ids = array_map('intval', $_GET['ids']);
        }

        $this->export_csv($table, $filters, $ids);
    }

    // Redirect export actions early in the request lifecycle to avoid late header output
    public function maybe_handle_export_redirect()
    {
        if (! is_admin()) { return; }
        if (! current_user_can('manage_options')) { return; }

        // Bulk export via POST from list page
        if (isset($_POST['apply_bulk_action']) && ! empty($_POST['bulk_action']) && isset($_GET['page']) && $_GET['page'] === 'project-requests') {
            $bulk_action = $_POST['bulk_action'];
            if (($bulk_action === 'export_selected' && ! empty($_POST['request_ids'])) || $bulk_action === 'export_all') {
                if (! wp_verify_nonce($_POST['_wpnonce'], 'bulk_delete_requests')) { return; }

                $filters = [
                    'search' => isset($_GET['s']) ? sanitize_text_field(wp_unslash($_GET['s'])) : '',
                    'status' => isset($_GET['status']) ? sanitize_text_field(wp_unslash($_GET['status'])) : '',
                    'priority' => isset($_GET['priority']) ? sanitize_text_field(wp_unslash($_GET['priority'])) : ''
                ];

                $args = [
                    'action' => 'prp_export_csv',
                    '_wpnonce' => wp_create_nonce('prp_export_csv'),
                    'status' => $filters['status'],
                    'priority' => $filters['priority'],
                    's' => $filters['search']
                ];
                // Column selection removed; export all default columns
                if ($bulk_action === 'export_selected') {
                    $ids = array_map('intval', (array) $_POST['request_ids']);
                    foreach ($ids as $one_id) { $args['ids'][] = $one_id; }
                }

                wp_redirect(add_query_arg($args, admin_url('admin-post.php')));
                exit;
            }
        }

        // Legacy GET export
        if (! empty($_GET['export_csv']) && isset($_GET['page']) && $_GET['page'] === 'project-requests') {
            $filters = [
                'search' => isset($_GET['s']) ? sanitize_text_field(wp_unslash($_GET['s'])) : '',
                'status' => isset($_GET['status']) ? sanitize_text_field(wp_unslash($_GET['status'])) : '',
                'priority' => isset($_GET['priority']) ? sanitize_text_field(wp_unslash($_GET['priority'])) : ''
            ];

            $args = [
                'action' => 'prp_export_csv',
                '_wpnonce' => wp_create_nonce('prp_export_csv'),
                'status' => $filters['status'],
                'priority' => $filters['priority'],
                's' => $filters['search']
            ];
            wp_redirect(add_query_arg($args, admin_url('admin-post.php')));
            exit;
        }
    }

    public function list_requests()
    {
        global $wpdb;
        $table = $wpdb->prefix . 'project_requests';

        $found = $wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s", $wpdb->esc_like($table)));
        if ($found !== $table) {
            echo '<div class="notice notice-error"><p><strong>Project Request table not found:</strong> ' . esc_html($table) . '</p></div>';
            return;
        }

        // Collect filters and pagination
        $filters = [
            'search' => $_GET['s'] ?? '',
            'status' => $_GET['status'] ?? '',
            'priority' => $_GET['priority'] ?? ''
        ];

        $per_page = 20;
        $current_page = max(1, intval($_GET['paged'] ?? 1));
        $offset = ($current_page - 1) * $per_page;

        // Handle actions
        $this->handle_actions();

        // Handle bulk actions
        if (isset($_POST['apply_bulk_action']) && ! empty($_POST['bulk_action'])) {
            if (wp_verify_nonce($_POST['_wpnonce'], 'bulk_delete_requests')) {
                $bulk_action = $_POST['bulk_action'];

                if ($bulk_action === 'export_selected' && ! empty($_POST['request_ids'])) {
                    $ids = array_map('intval', $_POST['request_ids']);
                    // Redirect to admin-post endpoint to avoid prior output before headers
                    $args = [
                        'action' => 'prp_export_csv',
                        '_wpnonce' => wp_create_nonce('prp_export_csv'),
                        'status' => $filters['status'],
                        'priority' => $filters['priority'],
                        's' => $filters['search']
                    ];
                    foreach ($ids as $one_id) { $args['ids'][] = $one_id; }
                    wp_redirect(add_query_arg($args, admin_url('admin-post.php')));
                    exit;
                } elseif ($bulk_action === 'export_all') {
                    $args = [
                        'action' => 'prp_export_csv',
                        '_wpnonce' => wp_create_nonce('prp_export_csv'),
                        'status' => $filters['status'],
                        'priority' => $filters['priority'],
                        's' => $filters['search']
                    ];
                    wp_redirect(add_query_arg($args, admin_url('admin-post.php')));
                    exit;
                } elseif ($bulk_action === 'bulk_delete' && ! empty($_POST['request_ids'])) {
                    $ids = array_map('intval', $_POST['request_ids']);
                    $deleted = project_request_db::delete_requests($ids);
                    if ($deleted) {
                        echo '<div class="notice notice-success"><p>' . count($ids) . ' request(s) deleted successfully.</p></div>';
                    } else {
                        echo '<div class="notice notice-error"><p>Failed to delete selected requests.</p></div>';
                    }
                }
            } else {
                echo '<div class="notice notice-error"><p>Security check failed. Please try again.</p></div>';
            }
        }

        // Handle legacy CSV export (redirect to new endpoint)
        if (! empty($_GET['export_csv'])) {
            $args = [
                'action' => 'prp_export_csv',
                '_wpnonce' => wp_create_nonce('prp_export_csv'),
                'status' => $filters['status'],
                'priority' => $filters['priority'],
                's' => $filters['search']
            ];
            wp_redirect(add_query_arg($args, admin_url('admin-post.php')));
            exit;
        }

        // Build query with filters
        $where = "WHERE 1=1";
        $params = [];

        if (! empty($filters['search'])) {
            $like = '%' . $wpdb->esc_like($filters['search']) . '%';
            $where .= " AND (email LIKE %s OR location LIKE %s OR project_type LIKE %s)";
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }
        if (! empty($filters['status'])) {
            $where .= " AND status = %s";
            $params[] = $filters['status'];
        }
        if (! empty($filters['priority'])) {
            $where .= " AND priority = %s";
            $params[] = $filters['priority'];
        }

        // Get total count for pagination
        $count_query = "SELECT COUNT(*) FROM $table $where";
        if (! empty($params)) {
            $total_items = $wpdb->get_var($wpdb->prepare($count_query, $params));
        } else {
            $total_items = $wpdb->get_var($count_query);
        }

        $total_pages = ceil($total_items / $per_page);

        // Get paginated results
        $query = "SELECT * FROM $table $where ORDER BY id DESC LIMIT %d OFFSET %d";
        $params[] = $per_page;
        $params[] = $offset;

        $rows = $wpdb->get_results($wpdb->prepare($query, $params), ARRAY_A);

        $columns = ! empty($rows) ? array_keys($rows[0]) : [];
        if (empty($columns)) {
            $cols = $wpdb->get_results("DESCRIBE $table", ARRAY_A);
            foreach ($cols as $c) {
                $columns[] = $c['Field'];
            }
        }

        echo '<div class="wrap">';
        echo '<div class="project-requests-header">';
        echo '<h1>Project Requests</h1>';
        echo '<div class="subtitle">Manage and track all project requests from your clients</div>';
        echo '</div>';

        // Latest submission
        if (! empty($rows)) {
            $latest = $rows[0];
            echo '<div class="notice notice-info"><p><strong>Latest Submission:</strong> ';
            echo esc_html($latest['location'] ?? '') . ' — ';
            echo esc_html($latest['email'] ?? '') . ' — ';
            echo esc_html($latest['created_at'] ?? $latest['created'] ?? '');
            echo '</p></div>';
        }

        // ✅ Combined Controls Section - All in one row
        echo '<div class="project-requests-controls-row">';

        // Bulk Actions (First)
        echo '<form method="post" class="bulk-actions-form">';
        wp_nonce_field('bulk_delete_requests', '_wpnonce');
        echo '<div class="bulk-actions-section">
                <select name="bulk_action" id="bulk_action_select">
                    <option value="">Bulk Actions</option>
                    <option value="export_selected">Export Selected</option>
                    <option value="export_all">Export All</option>
                    <option value="bulk_delete">Delete Selected</option>
                </select>
                
                <input type="submit" name="apply_bulk_action" class="button button-secondary" value="Apply" onclick="return confirmBulkAction()">
              </div>';
        echo '</form>';

        // Filters (Second)
        echo '<form method="get" action="" class="filters-form">
                <input type="hidden" name="page" value="project-requests">
                <div class="filters-section">
                    <select name="status" id="status_filter">
                        <option value="">All Status</option>
                        <option value="new"' . selected($filters['status'], 'new', false) . '>New</option>
                        <option value="in-progress"' . selected($filters['status'], 'in-progress', false) . '>In Progress</option>
                        <option value="completed"' . selected($filters['status'], 'completed', false) . '>Completed</option>
                        <option value="cancelled"' . selected($filters['status'], 'cancelled', false) . '>Cancelled</option>
                    </select>
                    
                    <select name="priority" id="priority_filter">
                        <option value="">All Priority</option>
                        <option value="low"' . selected($filters['priority'], 'low', false) . '>Low</option>
                        <option value="medium"' . selected($filters['priority'], 'medium', false) . '>Medium</option>
                        <option value="high"' . selected($filters['priority'], 'high', false) . '>High</option>
                        <option value="urgent"' . selected($filters['priority'], 'urgent', false) . '>Urgent</option>
                    </select>
                    
                    <input type="submit" class="button button-secondary" value="Filter">
                </div>
              </form>';

        // Search Bar (Third)
        echo '<form method="get" action="" class="search-form">
                <input type="hidden" name="page" value="project-requests">
                <div class="search-section">
                    <input type="text" id="search_input" name="s" value="' . esc_attr($filters['search']) . '" placeholder="Search..." class="search-input">
                    <input type="submit" class="button button-secondary" value="Search">
                </div>
              </form>';

        echo '</div>'; // End controls row

        echo '<table class="widefat striped project-requests-table"><thead><tr>';
        echo '<th><input type="checkbox" id="select-all"></th>';
        foreach ($columns as $col) {
            // Hide ID, file/attachment columns from the table
            if (! in_array($col, ['id', 'file', 'attachment', 'upload', 'attachment_url', 'file_url'])) {
                echo '<th>' . esc_html($this->label_for($col)) . '</th>';
            }
        }
        echo '<th>Action</th></tr></thead><tbody>';

        // Calculate visible columns count
        $visible_columns = array_filter($columns, function ($col) {
            return ! in_array($col, ['id', 'file', 'attachment', 'upload', 'attachment_url', 'file_url']);
        });
        $visible_columns_count = count($visible_columns);

        if (empty($rows)) {
            echo '<tr><td colspan="' . ($visible_columns_count + 2) . '">No requests found.</td></tr>';
        } else {
            foreach ($rows as $row) {
                $id = intval($row['id']);
                echo '<tr>';
                echo '<td><input type="checkbox" name="request_ids[]" value="' . $id . '"></td>';
                foreach ($columns as $col) {
                    // Skip ID, file/attachment columns
                    if (in_array($col, ['id', 'file', 'attachment', 'upload', 'attachment_url', 'file_url'])) {
                        continue;
                    }

                    $val = $row[$col] ?? '';
                    if ($col === 'status') {
                        $status_class = 'status-' . $val;
                        echo '<td><span class="status-badge ' . esc_attr($status_class) . '">' . esc_html(ucfirst(str_replace('-', ' ', $val))) . '</span></td>';
                    } elseif ($col === 'priority') {
                        $priority_class = 'priority-' . $val;
                        echo '<td><span class="priority-badge ' . esc_attr($priority_class) . '">' . esc_html(ucfirst($val)) . '</span></td>';
                    } elseif ($col === 'internal_notes') {
                        $notes = ! empty($val) ? esc_html($val) : '—';
                        $display_notes = strlen($notes) > 50 ? substr($notes, 0, 50) . '...' : $notes;
                        echo '<td title="' . esc_attr($notes) . '">' . $display_notes . '</td>';
                    } else {
                        echo '<td>' . nl2br(esc_html($val)) . '</td>';
                    }
                }

                // Action buttons
                echo '<td>';
                $view_link = admin_url('admin.php?page=project-requests&view=' . $id);
                $edit_link = admin_url('admin.php?page=project-requests&edit=' . $id);
                $delete_link = wp_nonce_url(admin_url('admin.php?page=project-requests&action=delete&id=' . $id), 'delete_request_' . $id);
                $email_link = wp_nonce_url(admin_url('admin.php?page=project-requests&action=send_email&id=' . $id), 'send_email_' . $id);

                echo '<a class="button button-small" href="' . esc_url($view_link) . '">View</a> ';
                echo '<a class="button button-small" href="' . esc_url($edit_link) . '">Edit</a> ';
                echo '<a class="button button-small" href="' . esc_url($email_link) . '" onclick="return confirm(\'Send email to ' . esc_js($row['email']) . '?\')">Send Email</a> ';
                echo '<a class="button button-small" href="' . esc_url($delete_link) . '" onclick="return confirm(\'Are you sure you want to delete this request?\')">Delete</a>';
                echo '</td>';
                echo '</tr>';
            }
        }

        echo '</tbody></table>';
        echo '</form>'; // Close bulk actions form

        // Pagination
        if ($total_pages > 1) {
            echo '<div class="project-requests-pagination">';
            echo '<div class="pagination-info">';
            echo 'Showing ' . ($offset + 1) . ' to ' . min($offset + $per_page, $total_items) . ' of ' . $total_items . ' entries';
            echo '</div>';

            $pagination_args = array_merge($_GET, ['page' => 'project-requests']);
            unset($pagination_args['paged']);

            echo '<div class="pagination-links">';

            // Previous page
            if ($current_page > 1) {
                $prev_args = $pagination_args;
                $prev_args['paged'] = $current_page - 1;
                echo '<a href="' . esc_url(add_query_arg($prev_args, admin_url('admin.php'))) . '" class="button">&laquo; Previous</a> ';
            }

            // Page numbers
            $start_page = max(1, $current_page - 2);
            $end_page = min($total_pages, $current_page + 2);

            if ($start_page > 1) {
                $first_args = $pagination_args;
                $first_args['paged'] = 1;
                echo '<a href="' . esc_url(add_query_arg($first_args, admin_url('admin.php'))) . '" class="button">1</a>';
                if ($start_page > 2) {
                    echo '<span class="pagination-dots">...</span>';
                }
            }

            for ($i = $start_page; $i <= $end_page; $i++) {
                if ($i == $current_page) {
                    echo '<span class="button button-primary">' . $i . '</span>';
                } else {
                    $page_args = $pagination_args;
                    $page_args['paged'] = $i;
                    echo '<a href="' . esc_url(add_query_arg($page_args, admin_url('admin.php'))) . '" class="button">' . $i . '</a>';
                }
                if ($i < $end_page) echo ' ';
            }

            if ($end_page < $total_pages) {
                if ($end_page < $total_pages - 1) {
                    echo '<span class="pagination-dots">...</span>';
                }
                $last_args = $pagination_args;
                $last_args['paged'] = $total_pages;
                echo '<a href="' . esc_url(add_query_arg($last_args, admin_url('admin.php'))) . '" class="button">' . $total_pages . '</a>';
            }

            // Next page
            if ($current_page < $total_pages) {
                $next_args = $pagination_args;
                $next_args['paged'] = $current_page + 1;
                echo ' <a href="' . esc_url(add_query_arg($next_args, admin_url('admin.php'))) . '" class="button">Next &raquo;</a>';
            }

            echo '</div>';
            echo '</div>';
        }

        // Edit view
        if (isset($_GET['edit']) && intval($_GET['edit'])) {
            $id = intval($_GET['edit']);
            $request = project_request_db::get_request($id);
            if ($request) {
                $this->render_edit_form($request);
                return;
            } else {
                echo '<div class="notice notice-warning"><p>Request not found.</p></div>';
            }
        }

        // Detail view
        if (isset($_GET['view']) && intval($_GET['view'])) {
            $id = intval($_GET['view']);
            $request = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id = %d", $id), ARRAY_A);
            echo '<hr/>';
            if ($request) {
                echo '<h2>Request Details</h2><table class="form-table">';
                foreach ($request as $key => $val) {
                    echo '<tr><th>' . esc_html($this->label_for($key)) . '</th><td>';
                    if (in_array($key, ['file', 'attachment', 'upload', 'attachment_url', 'file_url']) && ! empty($val)) {
                        $file_extension = strtolower(pathinfo($val, PATHINFO_EXTENSION));
                        $file_type = $this->get_file_type_label($file_extension);
                        echo '<a href="' . esc_url($val) . '" target="_blank" title="' . esc_attr($file_type) . '">' . esc_html($file_type) . ' - Download / View</a>';
                    } else {
                        echo nl2br(esc_html($val));
                    }
                    echo '</td></tr>';
                }
                echo '</table>';

                // Email sending form
                echo '<div class="email-send-form" style="margin: 20px 0; padding: 20px; background: #f9f9f9; border: 1px solid #ddd; border-radius: 5px;">';
                echo '<h3>Send Email to ' . esc_html($request['email']) . '</h3>';
                echo '<form method="post" action="">';
                wp_nonce_field('send_custom_email_' . $id, '_wpnonce');
                echo '<input type="hidden" name="request_id" value="' . esc_attr($id) . '">';
                echo '<input type="hidden" name="recipient_email" value="' . esc_attr($request['email']) . '">';

                echo '<table class="form-table">';
                echo '<tr><th><label for="email_subject">Subject</label></th>';
                echo '<td><input type="text" id="email_subject" name="email_subject" value="Project Update - ' . esc_attr($request['location']) . '" class="regular-text" required></td></tr>';

                echo '<tr><th><label for="email_body">Message</label></th>';
                echo '<td><textarea id="email_body" name="email_body" rows="8" cols="60" required>Dear Customer,

We wanted to update you on the status of your project request for ' . esc_textarea($request['location']) . '.

Current Status: ' . esc_textarea($request['status'] ?? 'new') . '
Priority: ' . esc_textarea($request['priority'] ?? 'medium') . '

We will continue to keep you informed of any updates regarding your project.

If you have any questions, please contact us.

Best regards,
' . get_bloginfo('name') . ' Team</textarea></td></tr>';
                echo '</table>';

                echo '<p class="submit">';
                echo '<input type="submit" name="send_custom_email" class="button-primary" value="Send Email">';
                echo '</p>';
                echo '</form>';
                echo '</div>';

                echo '<p>';
                echo '<a href="' . esc_url(admin_url('admin.php?page=project-requests&edit=' . $id)) . '" class="button">Edit Request</a> ';
                echo '<a href="' . esc_url(admin_url('admin.php?page=project-requests')) . '" class="button">← Back to List</a>';
                echo '</p>';
            } else {
                echo '<div class="notice notice-warning"><p>Request not found.</p></div>';
            }
        }

        echo '<script>
        // Bulk action confirmation function
        function confirmBulkAction() {
            var bulkAction = document.getElementById("bulk_action_select").value;
            var checkedBoxes = document.querySelectorAll("input[name=\'request_ids[]\']:checked");
            
            if (!bulkAction) {
                alert("Please select a bulk action.");
                return false;
            }
            
            if ((bulkAction === "export_selected" || bulkAction === "bulk_delete") && checkedBoxes.length === 0) {
                alert("Please select at least one request.");
                return false;
            }
            
            if (bulkAction === "bulk_delete") {
                return confirm("Are you sure you want to delete " + checkedBoxes.length + " selected request(s)? This action cannot be undone.");
            }
            
            if (bulkAction === "export_selected") {
                return confirm("Export " + checkedBoxes.length + " selected request(s) to CSV?");
            }
            
            if (bulkAction === "export_all") {
                return confirm("Export all requests to CSV?");
            }
            
            return true;
        }
        
        document.addEventListener("DOMContentLoaded", function() {
            // Select all functionality
            var selectAllCheckbox = document.getElementById("select-all");
            if (selectAllCheckbox) {
                selectAllCheckbox.addEventListener("click", function(e) {
                    var checkboxes = document.querySelectorAll("input[name=\'request_ids[]\']");
                    for (var i=0; i<checkboxes.length; i++) {
                        checkboxes[i].checked = e.target.checked;
                    }
                });
            }
            
            // Add loading states to export buttons
            var exportButtons = document.querySelectorAll("a[href*=\'export_csv\'], input[name=\'export_selected\']");
            exportButtons.forEach(function(button) {
                button.addEventListener("click", function() {
                    this.classList.add("loading");
                    if (this.tagName === "A") {
                        this.innerHTML = "Exporting...";
                    } else {
                        this.value = "Exporting...";
                    }
                });
            });
            
            // Add loading states to delete buttons
            var deleteButtons = document.querySelectorAll("a[href*=\'action=delete\'], input[name=\'bulk_delete\']");
            deleteButtons.forEach(function(button) {
                button.addEventListener("click", function() {
                    this.classList.add("loading");
                });
            });
            
            // Add loading states to email buttons
            var emailButtons = document.querySelectorAll("a[href*=\'action=send_email\'], input[name=\'send_custom_email\']");
            emailButtons.forEach(function(button) {
                button.addEventListener("click", function() {
                    this.classList.add("loading");
                    if (this.tagName === "A") {
                        this.innerHTML = "Sending...";
                    } else {
                        this.value = "Sending...";
                    }
                });
            });
            
            // Smooth scroll to top when pagination is clicked
            var paginationLinks = document.querySelectorAll(".pagination-links a");
            paginationLinks.forEach(function(link) {
                link.addEventListener("click", function() {
                    window.scrollTo({ top: 0, behavior: "smooth" });
                });
            });
            
            // Add hover effects to table rows
            var tableRows = document.querySelectorAll(".project-requests-table tbody tr");
            tableRows.forEach(function(row) {
                row.addEventListener("mouseenter", function() {
                    this.style.transform = "translateX(2px)";
                    this.style.transition = "transform 0.2s ease";
                });
                row.addEventListener("mouseleave", function() {
                    this.style.transform = "translateX(0)";
                });
            });
        });
        </script>';

        echo '</div>';
    }

    private function handle_actions()
    {
        // Handle send email action
        if (isset($_GET['action']) && $_GET['action'] === 'send_email' && isset($_GET['id'])) {
            $id = intval($_GET['id']);
            if (wp_verify_nonce($_GET['_wpnonce'], 'send_email_' . $id)) {
                $request = project_request_db::get_request($id);
                if ($request) {
                    // Send status update email to the user
                    $email_data = [
                        'location' => $request->location,
                        'project_type' => $request->project_type,
                        'email' => $request->email,
                        'status' => $request->status ?? 'new',
                        'priority' => $request->priority ?? 'medium',
                        'created_at' => $request->created_at
                    ];

                    $mail_sent = project_request_email_templates::send_email('status_update', $email_data, $request->email);
                    if ($mail_sent) {
                        echo '<div class="notice notice-success"><p>Email sent successfully to ' . esc_html($request->email) . '</p></div>';
                    } else {
                        echo '<div class="notice notice-error"><p>Failed to send email to ' . esc_html($request->email) . '</p></div>';
                    }
                } else {
                    echo '<div class="notice notice-error"><p>Request not found.</p></div>';
                }
            }
        }

        // Handle delete actions
        if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
            $id = intval($_GET['id']);
            if (wp_verify_nonce($_GET['_wpnonce'], 'delete_request_' . $id)) {
                $deleted = project_request_db::delete_request($id);
                if ($deleted) {
                    echo '<div class="notice notice-success"><p>Request deleted successfully.</p></div>';
                } else {
                    echo '<div class="notice notice-error"><p>Failed to delete request.</p></div>';
                }
            }
        }


        // Handle custom email sending
        if (isset($_POST['send_custom_email']) && isset($_POST['request_id'])) {
            if (wp_verify_nonce($_POST['_wpnonce'], 'send_custom_email_' . $_POST['request_id'])) {
                $id = intval($_POST['request_id']);
                $recipient_email = sanitize_email($_POST['recipient_email']);
                $subject = sanitize_text_field($_POST['email_subject']);
                $body = wp_kses_post($_POST['email_body']);

                $headers = ['Content-Type: text/html; charset=UTF-8'];
                $mail_sent = wp_mail($recipient_email, $subject, $body, $headers);

                if ($mail_sent) {
                    echo '<div class="notice notice-success"><p>Custom email sent successfully to ' . esc_html($recipient_email) . '</p></div>';
                } else {
                    echo '<div class="notice notice-error"><p>Failed to send custom email to ' . esc_html($recipient_email) . '</p></div>';
                }
            }
        }

        // Handle edit action
        if (isset($_POST['edit_request']) && isset($_POST['request_id'])) {
            if (wp_verify_nonce($_POST['_wpnonce'], 'edit_request_' . $_POST['request_id'])) {
                $id = intval($_POST['request_id']);
                $data = [
                    'location' => sanitize_text_field($_POST['location']),
                    'project_type' => sanitize_textarea_field($_POST['project_type']),
                    'email' => sanitize_email($_POST['email']),
                    'file' => sanitize_url($_POST['file']),
                    'status' => sanitize_text_field($_POST['status']),
                    'priority' => sanitize_text_field($_POST['priority']),
                    'internal_notes' => sanitize_textarea_field($_POST['internal_notes'])
                ];
                $updated = project_request_db::update_request($id, $data);
                if ($updated !== false) {
                    echo '<div class="notice notice-success"><p>Request updated successfully.</p></div>';
                } else {
                    echo '<div class="notice notice-error"><p>Failed to update request.</p></div>';
                }
            }
        }
    }

    private function render_edit_form($request)
    {
        echo '<div class="wrap">';
        echo '<h1>Edit Request</h1>';
        echo '<form method="post" action="">';
        wp_nonce_field('edit_request_' . $request->id, '_wpnonce');
        echo '<input type="hidden" name="request_id" value="' . esc_attr($request->id) . '">';

        echo '<table class="form-table project-requests-form-table">';
        echo '<tr><th><label for="location">Project Location</label></th>';
        echo '<td><input type="text" id="location" name="location" value="' . esc_attr($request->location) . '" class="regular-text" required></td></tr>';

        echo '<tr><th><label for="project_type">Project Description</label></th>';
        echo '<td><textarea id="project_type" name="project_type" rows="5" cols="50" required>' . esc_textarea($request->project_type) . '</textarea></td></tr>';

        echo '<tr><th><label for="email">Email</label></th>';
        echo '<td><input type="email" id="email" name="email" value="' . esc_attr($request->email) . '" class="regular-text" required></td></tr>';

        echo '<tr><th><label for="file">File URL</label></th>';
        echo '<td><input type="url" id="file" name="file" value="' . esc_attr($request->file) . '" class="regular-text">';
        if (! empty($request->file)) {
            echo '<br><a href="' . esc_url($request->file) . '" target="_blank">View File</a>';
        }
        echo '</td></tr>';

        echo '<tr><th><label for="status">Status</label></th>';
        echo '<td><select id="status" name="status" class="regular-text">';
        echo '<option value="new"' . selected($request->status, 'new', false) . '>New</option>';
        echo '<option value="in-progress"' . selected($request->status, 'in-progress', false) . '>In Progress</option>';
        echo '<option value="completed"' . selected($request->status, 'completed', false) . '>Completed</option>';
        echo '<option value="cancelled"' . selected($request->status, 'cancelled', false) . '>Cancelled</option>';
        echo '</select></td></tr>';

        echo '<tr><th><label for="priority">Priority</label></th>';
        echo '<td><select id="priority" name="priority" class="regular-text">';
        echo '<option value="low"' . selected($request->priority, 'low', false) . '>Low</option>';
        echo '<option value="medium"' . selected($request->priority, 'medium', false) . '>Medium</option>';
        echo '<option value="high"' . selected($request->priority, 'high', false) . '>High</option>';
        echo '<option value="urgent"' . selected($request->priority, 'urgent', false) . '>Urgent</option>';
        echo '</select></td></tr>';

        echo '<tr><th><label for="internal_notes">Internal Notes</label></th>';
        echo '<td><textarea id="internal_notes" name="internal_notes" rows="4" cols="50">' . esc_textarea($request->internal_notes) . '</textarea></td></tr>';

        echo '</table>';

        echo '<p class="submit">';
        echo '<input type="submit" name="edit_request" class="button-primary" value="Update Request">';
        echo ' <a href="' . esc_url(admin_url('admin.php?page=project-requests')) . '" class="button">Cancel</a>';
        echo '</p>';

        echo '</form>';
        echo '</div>';
    }

    public function add_dashboard_widget()
    {
        if (current_user_can('manage_options')) {
            wp_add_dashboard_widget(
                'project_requests_stats',
                'Project Requests Statistics',
                [$this, 'dashboard_widget_content']
            );
        }
    }

    public function dashboard_widget_content()
    {
        // Get cached statistics
        $stats = project_request_cache::get_cached_stats();

        // Get cached recent requests
        $recent_requests = project_request_cache::get_cached_recent_requests(5);

        echo '<div class="project-requests-dashboard">';
        echo '<div class="stats-grid">';

        // Statistics cards
        echo '<div class="stat-card total">';
        echo '<h3>' . esc_html($stats['total_requests']) . '</h3>';
        echo '<p>Total Requests</p>';
        echo '</div>';

        echo '<div class="stat-card new">';
        echo '<h3>' . esc_html($stats['new_requests']) . '</h3>';
        echo '<p>New Requests</p>';
        echo '</div>';

        echo '<div class="stat-card progress">';
        echo '<h3>' . esc_html($stats['in_progress']) . '</h3>';
        echo '<p>In Progress</p>';
        echo '</div>';

        echo '<div class="stat-card completed">';
        echo '<h3>' . esc_html($stats['completed']) . '</h3>';
        echo '<p>Completed</p>';
        echo '</div>';

        echo '<div class="stat-card urgent">';
        echo '<h3>' . esc_html($stats['urgent']) . '</h3>';
        echo '<p>Urgent Priority</p>';
        echo '</div>';

        echo '<div class="stat-card monthly">';
        echo '<h3>' . esc_html($stats['this_month']) . '</h3>';
        echo '<p>This Month</p>';
        echo '</div>';

        echo '</div>';

        // Recent requests
        if (! empty($recent_requests)) {
            echo '<h4>Recent Requests</h4>';
            echo '<ul class="recent-requests">';
            foreach ($recent_requests as $request) {
                $status_class = 'status-' . ($request->status ?? 'new');
                $priority_class = 'priority-' . ($request->priority ?? 'medium');
                echo '<li>';
                echo '<span class="status-badge ' . esc_attr($status_class) . '">' . esc_html(ucfirst(str_replace('-', ' ', $request->status ?? 'new'))) . '</span> ';
                echo '<span class="priority-badge ' . esc_attr($priority_class) . '">' . esc_html(ucfirst($request->priority ?? 'medium')) . '</span> ';
                echo '<strong>' . esc_html($request->location) . '</strong> - ';
                echo esc_html($request->email);
                echo '<br><small>' . esc_html($request->created_at) . '</small>';
                echo '</li>';
            }
            echo '</ul>';
        }

        echo '<p><a href="' . esc_url(admin_url('admin.php?page=project-requests')) . '" class="button button-primary">View All Requests</a></p>';
        echo '</div>';

        // Add dashboard widget styles
        echo '<style>
            .project-requests-dashboard .stats-grid {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
                gap: 10px;
                margin-bottom: 20px;
            }
            .stat-card {
                background: #fff;
                border: 1px solid #ccd0d4;
                border-radius: 4px;
                padding: 15px;
                text-align: center;
                box-shadow: 0 1px 1px rgba(0,0,0,.04);
            }
            .stat-card h3 {
                margin: 0 0 5px;
                font-size: 24px;
                font-weight: bold;
            }
            .stat-card p {
                margin: 0;
                color: #666;
                font-size: 12px;
                text-transform: uppercase;
            }
            .stat-card.total h3 { color: #0073aa; }
            .stat-card.new h3 { color: #ff9500; }
            .stat-card.progress h3 { color: #007cba; }
            .stat-card.completed h3 { color: #46b450; }
            .stat-card.urgent h3 { color: #dc3232; }
            .stat-card.monthly h3 { color: #826eb4; }
            .recent-requests {
                list-style: none;
                padding: 0;
                margin: 10px 0;
            }
            .recent-requests li {
                padding: 8px 0;
                border-bottom: 1px solid #eee;
            }
            .recent-requests li:last-child {
                border-bottom: none;
            }
            .recent-requests small {
                color: #666;
            }
        </style>';
    }


    public function render_email_composer()
    {
        // Handle form submission
        if (isset($_POST['send_custom_email']) && wp_verify_nonce($_POST['_wpnonce'], 'send_custom_email')) {
            $this->handle_custom_email_sending();
        }

        // Handle email template saving
        if (isset($_POST['save_email_templates']) && wp_verify_nonce($_POST['_wpnonce'], 'save_email_templates')) {
            $this->handle_email_template_saving();
        }

        echo '<div class="wrap">';
        echo '<h1>Email Composer & Templates</h1>';
        echo '<p>Send custom emails and manage email templates with shortcode support.</p>';

        // Email statistics
        // $this->render_email_stats();

        // Email template management section
        // $this->render_email_template_management();

        // Quick templates section
        $this->render_email_templates_section();

        // Email composer form
        $this->render_email_composer_form();

        echo '</div>';
    }

    // private function render_email_stats() {
    //     global $wpdb;

    //     // Get email statistics
    //     $total_emails = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}project_request_emails");
    //     $today_emails = $wpdb->get_var($wpdb->prepare(
    //         "SELECT COUNT(*) FROM {$wpdb->prefix}project_request_emails WHERE DATE(created_at) = %s",
    //         current_time('Y-m-d')
    //     ));
    //     $this_month = $wpdb->get_var($wpdb->prepare(
    //         "SELECT COUNT(*) FROM {$wpdb->prefix}project_request_emails WHERE MONTH(created_at) = %s AND YEAR(created_at) = %s",
    //         current_time('n'),
    //         current_time('Y')
    //     ));

    //     echo '<div class="email-stats">';
    //     echo '<strong>Email Statistics:</strong> ';
    //     echo 'Total: ' . intval($total_emails) . ' | ';
    //     echo 'Today: ' . intval($today_emails) . ' | ';
    //     echo 'This Month: ' . intval($this_month);
    //     echo '</div>';
    // }

    // private function render_email_template_management() {
    //     $templates = get_option( 'project_request_email_templates', $this->get_default_email_templates() );

    //     echo '<div class="email-templates-section">';
    //     echo '<h3>Email Template Management</h3>';
    //     echo '<p>Manage your email templates with shortcode support. Use these templates for automated emails.</p>';

    //     echo '<form method="post" action="" id="email-templates-form">';
    //     wp_nonce_field('save_email_templates', '_wpnonce');

    //     // Confirmation Email Template
    //     echo '<div class="template-section">';
    //     echo '<h4>Confirmation Email (Sent to User)</h4>';
    //     echo '<div class="form-field">';
    //     echo '<label for="confirmation_subject">Subject</label>';
    //     echo '<input type="text" id="confirmation_subject" name="confirmation_subject" value="' . esc_attr( $templates['confirmation_subject'] ) . '" class="large-text" />';
    //     echo '</div>';
    //     echo '<div class="form-field">';
    //     echo '<label for="confirmation_body">Body</label>';
    //     wp_editor( $templates['confirmation_body'], 'confirmation_body', array(
    //         'textarea_name' => 'confirmation_body',
    //         'media_buttons' => false,
    //         'textarea_rows' => 8,
    //         'teeny' => true,
    //         'tinymce' => array(
    //             'toolbar1' => 'formatselect,bold,italic,|,bullist,numlist,|,link,unlink',
    //             'toolbar2' => '',
    //             'toolbar3' => ''
    //         )
    //     ));
    //     echo '</div>';
    //     echo '</div>';

    //     // Status Update Email Template
    //     echo '<div class="template-section">';
    //     echo '<h4>Status Update Email (Sent to User)</h4>';
    //     echo '<div class="form-field">';
    //     echo '<label for="status_update_subject">Subject</label>';
    //     echo '<input type="text" id="status_update_subject" name="status_update_subject" value="' . esc_attr( $templates['status_update_subject'] ) . '" class="large-text" />';
    //     echo '</div>';
    //     echo '<div class="form-field">';
    //     echo '<label for="status_update_body">Body</label>';
    //     wp_editor( $templates['status_update_body'], 'status_update_body', array(
    //         'textarea_name' => 'status_update_body',
    //         'media_buttons' => false,
    //         'textarea_rows' => 8,
    //         'teeny' => true,
    //         'tinymce' => array(
    //             'toolbar1' => 'formatselect,bold,italic,|,bullist,numlist,|,link,unlink',
    //             'toolbar2' => '',
    //             'toolbar3' => ''
    //         )
    //     ));
    //     echo '</div>';
    //     echo '</div>';

    //     // Admin Notification Email Template
    //     echo '<div class="template-section">';
    //     echo '<h4>Admin Notification Email</h4>';
    //     echo '<div class="form-field">';
    //     echo '<label for="admin_notification_subject">Subject</label>';
    //     echo '<input type="text" id="admin_notification_subject" name="admin_notification_subject" value="' . esc_attr( $templates['admin_notification_subject'] ) . '" class="large-text" />';
    //     echo '</div>';
    //     echo '<div class="form-field">';
    //     echo '<label for="admin_notification_body">Body</label>';
    //     wp_editor( $templates['admin_notification_body'], 'admin_notification_body', array(
    //         'textarea_name' => 'admin_notification_body',
    //         'media_buttons' => false,
    //         'textarea_rows' => 8,
    //         'teeny' => true,
    //         'tinymce' => array(
    //             'toolbar1' => 'formatselect,bold,italic,|,bullist,numlist,|,link,unlink',
    //             'toolbar2' => '',
    //             'toolbar3' => ''
    //         )
    //     ));
    //     echo '</div>';
    //     echo '</div>';

    //     // Available Variables
    //     echo '<div class="email-variables">';
    //     echo '<h4>Available Shortcodes</h4>';
    //     echo '<p>You can use these shortcodes in your email templates:</p>';
    //     echo '<div class="shortcode-grid">';
    //     echo '<div class="shortcode-item"><code>{location}</code> - Project location</div>';
    //     echo '<div class="shortcode-item"><code>{project_type}</code> - Project description</div>';
    //     echo '<div class="shortcode-item"><code>{email}</code> - User email</div>';
    //     echo '<div class="shortcode-item"><code>{status}</code> - Current status</div>';
    //     echo '<div class="shortcode-item"><code>{priority}</code> - Priority level</div>';
    //     echo '<div class="shortcode-item"><code>{date}</code> - Submission date</div>';
    //     echo '<div class="shortcode-item"><code>{site_name}</code> - Site name</div>';
    //     echo '<div class="shortcode-item"><code>{admin_email}</code> - Admin email</div>';
    //     echo '</div>';
    //     echo '</div>';

    //     echo '<div class="form-field">';
    //     echo '<input type="submit" name="save_email_templates" class="button-primary" value="Save Templates">';
    //     echo '<button type="button" class="button-secondary" onclick="resetTemplates()">Reset to Defaults</button>';
    //     echo '</div>';

    //     echo '</form>';
    //     echo '</div>';
    // }

    private function render_email_templates_section()
    {
        echo '<div class="email-templates-section">';
        echo '<h3>Quick Templates</h3>';
        echo '<p>Click a template to load it into the composer:</p>';

        echo '<div class="template-buttons">';
        echo '<button type="button" class="button" onclick="loadTemplate(\'welcome\')">Welcome Email</button>';
        echo '<button type="button" class="button" onclick="loadTemplate(\'project_update\')">Project Update</button>';
        echo '<button type="button" class="button" onclick="loadTemplate(\'completion\')">Project Completion</button>';
        echo '<button type="button" class="button" onclick="loadTemplate(\'follow_up\')">Follow Up</button>';
        echo '<button type="button" class="button" onclick="loadTemplate(\'custom\')">Custom Template</button>';
        echo '</div>';
        echo '</div>';
    }

    private function render_email_composer_form()
    {
        echo '<div class="email-composer-container">';
        echo '<form method="post" class="email-composer-form" id="email-composer-form">';
        wp_nonce_field('send_custom_email', '_wpnonce');

        // Recipient field
        echo '<div class="form-field">';
        echo '<label for="recipient_email">Recipient Email *</label>';
        echo '<input type="email" id="recipient_email" name="recipient_email" required placeholder="client@example.com">';
        echo '</div>';

        // CC field
        echo '<div class="form-field">';
        echo '<label for="cc_email">CC (optional)</label>';
        echo '<input type="email" id="cc_email" name="cc_email" placeholder="manager@example.com">';
        echo '</div>';

        // BCC field
        echo '<div class="form-field">';
        echo '<label for="bcc_email">BCC (optional)</label>';
        echo '<input type="email" id="bcc_email" name="bcc_email" placeholder="admin@example.com">';
        echo '</div>';

        // Subject field
        echo '<div class="form-field">';
        echo '<label for="email_subject">Subject *</label>';
        echo '<input type="text" id="email_subject" name="email_subject" required placeholder="Project Update - [Project Name]">';
        echo '</div>';

        // Rich text editor
        echo '<div class="form-field">';
        echo '<label for="email_content">Message *</label>';

        $content = '';
        $editor_id = 'email_content';
        $settings = array(
            'textarea_name' => 'email_content',
            'media_buttons' => false,
            'textarea_rows' => 15,
            'teeny' => false,
            'tinymce' => array(
                'toolbar1' => 'formatselect,bold,italic,underline,strikethrough,|,bullist,numlist,blockquote,|,link,unlink,|,undo,redo',
                'toolbar2' => '',
                'toolbar3' => '',
                'content_css' => 'body { font-family: Arial, sans-serif; font-size: 14px; line-height: 1.6; }'
            ),
            'quicktags' => array(
                'buttons' => 'strong,em,ul,ol,li,link,close'
            )
        );

        wp_editor($content, $editor_id, $settings);
        echo '</div>';

        // Email preview
        echo '<div class="form-field">';
        echo '<label>Preview</label>';
        echo '<div class="email-preview" id="email-preview">';
        echo '<h4>Email Preview</h4>';
        echo '<p>Your email content will appear here...</p>';
        echo '</div>';
        echo '</div>';

        // Action buttons
        echo '<div class="form-field">';
        echo '<input type="submit" name="send_custom_email" class="button-primary" value="Send Email">';
        echo '<button type="button" class="button-secondary" onclick="previewEmail()">Preview Email</button>';
        echo '<button type="button" class="button-secondary" onclick="saveDraft()">Save Draft</button>';
        echo '<button type="button" class="button-secondary" onclick="clearForm()">Clear Form</button>';
        echo '</div>';

        echo '</form>';
        echo '</div>';

        // JavaScript for email composer functionality
        $this->render_email_composer_scripts();
    }

    private function render_email_composer_scripts()
    {
        echo '<script>
        // Email templates
        const emailTemplates = {
            welcome: {
                subject: "Welcome to Our Project Services",
                content: `<p>Dear [Client Name],</p>
                
                <p>Thank you for choosing our project services! We are excited to work with you on your upcoming project.</p>
                
                <p>Here\'s what you can expect from us:</p>
                <ul>
                    <li>Professional project management</li>
                    <li>Regular updates and communication</li>
                    <li>High-quality deliverables</li>
                    <li>Timely completion</li>
                </ul>
                
                <p>We will be in touch soon with the next steps. If you have any questions, please don\'t hesitate to contact us.</p>
                
                <p>Best regards,<br>
                [Your Name]<br>
                [Company Name]</p>`
            },
            project_update: {
                subject: "Project Update - [Project Name]",
                content: `<p>Dear [Client Name],</p>
                
                <p>I hope this email finds you well. I wanted to provide you with an update on your project.</p>
                
                <h3>Current Status</h3>
                <p>[Project Status Update]</p>
                
                <h3>Completed This Week</h3>
                <ul>
                    <li>[Completed Task 1]</li>
                    <li>[Completed Task 2]</li>
                </ul>
                
                <h3>Next Steps</h3>
                <ul>
                    <li>[Upcoming Task 1]</li>
                    <li>[Upcoming Task 2]</li>
                </ul>
                
                <p>Expected completion date: [Date]</p>
                
                <p>Please let me know if you have any questions or concerns.</p>
                
                <p>Best regards,<br>
                [Your Name]</p>`
            },
            completion: {
                subject: "Project Completion - [Project Name]",
                content: `<p>Dear [Client Name],</p>
                
                <p>Great news! Your project has been completed successfully.</p>
                
                <h3>Project Summary</h3>
                <p>[Project Summary]</p>
                
                <h3>Deliverables</h3>
                <ul>
                    <li>[Deliverable 1]</li>
                    <li>[Deliverable 2]</li>
                </ul>
                
                <p>All files and documentation have been delivered as agreed. Please review everything and let us know if you need any modifications.</p>
                
                <p>Thank you for choosing our services. We look forward to working with you again in the future!</p>
                
                <p>Best regards,<br>
                [Your Name]<br>
                [Company Name]</p>`
            },
            follow_up: {
                subject: "Follow-up on Your Project",
                content: `<p>Dear [Client Name],</p>
                
                <p>I hope you are satisfied with the completed project. I wanted to follow up to ensure everything meets your expectations.</p>
                
                <p>Please let me know:</p>
                <ul>
                    <li>Are you happy with the final deliverables?</li>
                    <li>Is there anything you would like us to adjust or improve?</li>
                    <li>Would you be interested in additional services?</li>
                </ul>
                
                <p>Your feedback is important to us and helps us improve our services.</p>
                
                <p>Thank you for your business!</p>
                
                <p>Best regards,<br>
                [Your Name]</p>`
            },
            custom: {
                subject: "",
                content: `<p>Dear [Client Name],</p>
                
                <p>[Your custom message here]</p>
                
                <p>Best regards,<br>
                [Your Name]</p>`
            }
        };
        
        function loadTemplate(templateName) {
            const template = emailTemplates[templateName];
            if (template) {
                document.getElementById("email_subject").value = template.subject;
                if (typeof tinymce !== "undefined" && tinymce.get("email_content")) {
                    tinymce.get("email_content").setContent(template.content);
                } else {
                    document.getElementById("email_content").value = template.content;
                }
                updatePreview();
            }
        }
        
        function updatePreview() {
            const subject = document.getElementById("email_subject").value;
            const content = typeof tinymce !== "undefined" && tinymce.get("email_content") 
                ? tinymce.get("email_content").getContent() 
                : document.getElementById("email_content").value;
            
            const preview = document.getElementById("email-preview");
            preview.innerHTML = `
                <h4>${subject || "No Subject"}</h4>
                <div>${content || "No content"}</div>
            `;
        }
        
        function previewEmail() {
            updatePreview();
            alert("Email preview updated!");
        }
        
        function saveDraft() {
            const formData = {
                subject: document.getElementById("email_subject").value,
                content: typeof tinymce !== "undefined" && tinymce.get("email_content") 
                    ? tinymce.get("email_content").getContent() 
                    : document.getElementById("email_content").value,
                recipient: document.getElementById("recipient_email").value
            };
            
            localStorage.setItem("email_draft", JSON.stringify(formData));
            alert("Draft saved successfully!");
        }
        
        function loadDraft() {
            const draft = localStorage.getItem("email_draft");
            if (draft) {
                const data = JSON.parse(draft);
                document.getElementById("email_subject").value = data.subject || "";
                document.getElementById("recipient_email").value = data.recipient || "";
                if (typeof tinymce !== "undefined" && tinymce.get("email_content")) {
                    tinymce.get("email_content").setContent(data.content || "");
                } else {
                    document.getElementById("email_content").value = data.content || "";
                }
                updatePreview();
            }
        }
        
        function clearForm() {
            if (confirm("Are you sure you want to clear the form?")) {
                document.getElementById("email-composer-form").reset();
                if (typeof tinymce !== "undefined" && tinymce.get("email_content")) {
                    tinymce.get("email_content").setContent("");
                }
                updatePreview();
            }
        }
        
        function resetTemplates() {
            if (confirm("Are you sure you want to reset all email templates to defaults? This will overwrite your current templates.")) {
                // Default templates
                const defaultTemplates = {
                    confirmation_subject: "Your Project Request Received - {site_name}",
                    confirmation_body: "Dear Customer,\n\nThank you for submitting your project request for {location}.\n\nProject Details:\n- Location: {location}\n- Description: {project_type}\n- Priority: {priority}\n- Submitted: {date}\n\nWe have received your request and will review it shortly. Our team will contact you within 24-48 hours to discuss your project requirements.\n\nIf you have any questions, please don\'t hesitate to contact us.\n\nBest regards,\n{site_name} Team",
                    status_update_subject: "Project Request Update - {site_name}",
                    status_update_body: "Dear Customer,\n\nWe wanted to update you on the status of your project request for {location}.\n\nCurrent Status: {status}\nPriority: {priority}\n\nWe will continue to keep you informed of any updates regarding your project.\n\nIf you have any questions, please contact us.\n\nBest regards,\n{site_name} Team",
                    admin_notification_subject: "New Project Request - {location}",
                    admin_notification_body: "A new project request has been submitted:\n\nLocation: {location}\nDescription: {project_type}\nEmail: {email}\nPriority: {priority}\nDate: {date}\n\nPlease review this request in your admin dashboard."
                };
                
                // Reset form fields
                document.getElementById("confirmation_subject").value = defaultTemplates.confirmation_subject;
                document.getElementById("status_update_subject").value = defaultTemplates.status_update_subject;
                document.getElementById("admin_notification_subject").value = defaultTemplates.admin_notification_subject;
                
                // Reset TinyMCE editors
                if (typeof tinymce !== "undefined") {
                    if (tinymce.get("confirmation_body")) {
                        tinymce.get("confirmation_body").setContent(defaultTemplates.confirmation_body);
                    }
                    if (tinymce.get("status_update_body")) {
                        tinymce.get("status_update_body").setContent(defaultTemplates.status_update_body);
                    }
                    if (tinymce.get("admin_notification_body")) {
                        tinymce.get("admin_notification_body").setContent(defaultTemplates.admin_notification_body);
                    }
                }
                
                alert("Templates reset to defaults. Click \'Save Templates\' to apply changes.");
            }
        }
        
        // Auto-update preview when content changes
        document.addEventListener("DOMContentLoaded", function() {
            // Load draft if available
            loadDraft();
            
            // Update preview when subject changes
            document.getElementById("email_subject").addEventListener("input", updatePreview);
            
            // Update preview when content changes (for both TinyMCE and textarea)
            if (typeof tinymce !== "undefined") {
                tinymce.on("AddEditor", function(e) {
                    if (e.editor.id === "email_content") {
                        e.editor.on("input change", updatePreview);
                    }
                });
            }
            
            document.getElementById("email_content").addEventListener("input", updatePreview);
            
            // Initial preview update
            updatePreview();
        });
        </script>';
    }

    private function handle_custom_email_sending()
    {
        $recipient_email = sanitize_email($_POST['recipient_email']);
        $cc_email = sanitize_email($_POST['cc_email']);
        $bcc_email = sanitize_email($_POST['bcc_email']);
        $subject = sanitize_text_field($_POST['email_subject']);
        $content = wp_kses_post($_POST['email_content']);

        if (empty($recipient_email) || empty($subject) || empty($content)) {
            echo '<div class="notice notice-error"><p>Please fill in all required fields.</p></div>';
            return;
        }

        // Prepare email headers
        $headers = array('Content-Type: text/html; charset=UTF-8');

        if (!empty($cc_email)) {
            $headers[] = 'Cc: ' . $cc_email;
        }

        if (!empty($bcc_email)) {
            $headers[] = 'Bcc: ' . $bcc_email;
        }

        // Send email
        $mail_sent = wp_mail($recipient_email, $subject, $content, $headers);

        if ($mail_sent) {
            // Log email to database
            $this->log_email_sent($recipient_email, $subject, $content, $cc_email, $bcc_email);

            echo '<div class="notice notice-success"><p>Email sent successfully to ' . esc_html($recipient_email) . '</p></div>';

            // Clear draft
            echo '<script>localStorage.removeItem("email_draft");</script>';
        } else {
            echo '<div class="notice notice-error"><p>Failed to send email. Please check your WordPress email configuration.</p></div>';
        }
    }

    private function log_email_sent($recipient, $subject, $content, $cc = '', $bcc = '')
    {
        global $wpdb;

        $table_name = $wpdb->prefix . 'project_request_emails';

        $wpdb->insert(
            $table_name,
            array(
                'recipient_email' => $recipient,
                'cc_email' => $cc,
                'bcc_email' => $bcc,
                'subject' => $subject,
                'content' => $content,
                'sent_by' => get_current_user_id(),
                'created_at' => current_time('mysql')
            ),
            array('%s', '%s', '%s', '%s', '%s', '%d', '%s')
        );
    }

    private function handle_email_template_saving()
    {
        $templates = [
            'confirmation_subject' => sanitize_text_field($_POST['confirmation_subject']),
            'confirmation_body' => wp_kses_post($_POST['confirmation_body']),
            'status_update_subject' => sanitize_text_field($_POST['status_update_subject']),
            'status_update_body' => wp_kses_post($_POST['status_update_body']),
            'admin_notification_subject' => sanitize_text_field($_POST['admin_notification_subject']),
            'admin_notification_body' => wp_kses_post($_POST['admin_notification_body']),
        ];

        update_option('project_request_email_templates', $templates);
        project_request_cache::clear_email_templates_cache();
        echo '<div class="notice notice-success"><p>Email templates saved successfully!</p></div>';
    }

    private function get_default_email_templates()
    {
        return [
            'confirmation_subject' => 'Your Project Request Received - {site_name}',
            'confirmation_body' => 'Dear Customer,

            Thank you for submitting your project request for {location}.

Project Details:
- Location: {location}
- Description: {project_type}
- Priority: {priority}
- Submitted: {date}

We have received your request and will review it shortly. Our team will contact you within 24-48 hours to discuss your project requirements.

If you have any questions, please don\'t hesitate to contact us.

Best regards,
{site_name} Team',

            'status_update_subject' => 'Project Request Update - {site_name}',
            'status_update_body' => 'Dear Customer,

We wanted to update you on the status of your project request for {location}.

Current Status: {status}
Priority: {priority}

We will continue to keep you informed of any updates regarding your project.

If you have any questions, please contact us.

Best regards,
{site_name} Team',

            'admin_notification_subject' => 'New Project Request - {location}',
            'admin_notification_body' => 'A new project request has been submitted:

Location: {location}
Description: {project_type}
Email: {email}
Priority: {priority}
Date: {date}

Please review this request in your admin dashboard.'
        ];
    }
}
