<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class project_request_email_templates {

    public function __construct() {
        add_action( 'admin_menu', [ $this, 'add_email_templates_menu' ] );
        add_action( 'admin_init', [ $this, 'save_email_templates' ] );
    }

    public function add_email_templates_menu() {
        add_submenu_page(
            'project-requests',
            'Email Templates',
            'Email Templates',
            'manage_options',
            'project-request-email-templates',
            [ $this, 'render_email_templates_page' ]
        );
    }

    public function save_email_templates() {
        if ( isset( $_POST['save_email_templates'] ) && wp_verify_nonce( $_POST['_wpnonce'], 'save_email_templates' ) ) {
            $templates = [
                'confirmation_subject' => sanitize_text_field( $_POST['confirmation_subject'] ),
                'confirmation_body' => wp_kses_post( $_POST['confirmation_body'] ),
                'status_update_subject' => sanitize_text_field( $_POST['status_update_subject'] ),
                'status_update_body' => wp_kses_post( $_POST['status_update_body'] ),
                'admin_notification_subject' => sanitize_text_field( $_POST['admin_notification_subject'] ),
                'admin_notification_body' => wp_kses_post( $_POST['admin_notification_body'] ),
            ];
            
            update_option( 'project_request_email_templates', $templates );
            project_request_cache::clear_email_templates_cache();
            echo '<div class="notice notice-success"><p>Email templates saved successfully!</p></div>';
        }
    }

    // public function render_email_templates_page() {
    //     $templates = get_option( 'project_request_email_templates', $this->get_default_templates() );
        
    //     echo '<div class="wrap">';
    //     echo '<h1>Email Templates</h1>';
    //     echo '<form method="post" action="">';
    //     wp_nonce_field( 'save_email_templates', '_wpnonce' );
        
    //     // Confirmation Email Template
    //     echo '<h2>Confirmation Email (Sent to User)</h2>';
    //     echo '<table class="form-table">';
    //     echo '<tr><th><label for="confirmation_subject">Subject</label></th>';
    //     echo '<td><input type="text" id="confirmation_subject" name="confirmation_subject" value="' . esc_attr( $templates['confirmation_subject'] ) . '" class="large-text" /></td></tr>';
    //     echo '<tr><th><label for="confirmation_body">Body</label></th>';
    //     echo '<td><textarea id="confirmation_body" name="confirmation_body" rows="10" cols="80">' . esc_textarea( $templates['confirmation_body'] ) . '</textarea></td></tr>';
    //     echo '</table>';
        
    //     // Status Update Email Template
    //     echo '<h2>Status Update Email (Sent to User)</h2>';
    //     echo '<table class="form-table">';
    //     echo '<tr><th><label for="status_update_subject">Subject</label></th>';
    //     echo '<td><input type="text" id="status_update_subject" name="status_update_subject" value="' . esc_attr( $templates['status_update_subject'] ) . '" class="large-text" /></td></tr>';
    //     echo '<tr><th><label for="status_update_body">Body</label></th>';
    //     echo '<td><textarea id="status_update_body" name="status_update_body" rows="10" cols="80">' . esc_textarea( $templates['status_update_body'] ) . '</textarea></td></tr>';
    //     echo '</table>';
        
    //     // Admin Notification Email Template
    //     echo '<h2>Admin Notification Email</h2>';
    //     echo '<table class="form-table">';
    //     echo '<tr><th><label for="admin_notification_subject">Subject</label></th>';
    //     echo '<td><input type="text" id="admin_notification_subject" name="admin_notification_subject" value="' . esc_attr( $templates['admin_notification_subject'] ) . '" class="large-text" /></td></tr>';
    //     echo '<tr><th><label for="admin_notification_body">Body</label></th>';
    //     echo '<td><textarea id="admin_notification_body" name="admin_notification_body" rows="10" cols="80">' . esc_textarea( $templates['admin_notification_body'] ) . '</textarea></td></tr>';
    //     echo '</table>';
        
    //     // Available Variables
    //     echo '<div class="email-variables">';
    //     echo '<h3>Available Variables</h3>';
    //     echo '<p>You can use these variables in your email templates:</p>';
    //     echo '<ul>';
    //     echo '<li><code>{location}</code> - Project location</li>';
    //     echo '<li><code>{project_type}</code> - Project description</li>';
    //     echo '<li><code>{email}</code> - User email</li>';
    //     echo '<li><code>{status}</code> - Current status</li>';
    //     echo '<li><code>{priority}</code> - Priority level</li>';
    //     echo '<li><code>{date}</code> - Submission date</li>';
    //     echo '<li><code>{site_name}</code> - Site name</li>';
    //     echo '<li><code>{admin_email}</code> - Admin email</li>';
    //     echo '</ul>';
    //     echo '</div>';
        
    //     submit_button( 'Save Templates', 'primary', 'save_email_templates' );
    //     echo '</form>';
    //     echo '</div>';
        
    //     // Add styles
    //     echo '<style>
    //         .email-variables {
    //             background: #f9f9f9;
    //             border: 1px solid #ddd;
    //             padding: 15px;
    //             margin: 20px 0;
    //             border-radius: 4px;
    //         }
    //         .email-variables code {
    //             background: #fff;
    //             padding: 2px 4px;
    //             border: 1px solid #ddd;
    //             border-radius: 3px;
    //             font-family: monospace;
    //         }
    //         .email-variables ul {
    //             margin: 10px 0;
    //             padding-left: 20px;
    //         }
    //         .email-variables li {
    //             margin: 5px 0;
    //         }
    //     </style>';
    // }

    public function get_default_templates() {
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

    public static function send_email( $type, $data, $recipient_email = null ) {
        // Check if email should be sent
        $should_send = project_request_hooks::before_email_send( $type, $data, $recipient_email );
        if ( ! $should_send ) {
            return false;
        }
        
        $templates = project_request_cache::get_cached_email_templates();
        if ( ! $templates ) {
            $templates = (new self())->get_default_templates();
        }
        
        // If no templates found, use defaults
        if ( empty( $templates ) ) {
            $templates = (new self())->get_default_templates();
        }
        
        $subject_key = $type . '_subject';
        $body_key = $type . '_body';
        
        if ( ! isset( $templates[$subject_key] ) || ! isset( $templates[$body_key] ) ) {
            error_log( 'Project Request Plugin: Email template not found for type: ' . $type );
            return false;
        }
        
        $subject = $templates[$subject_key];
        $body = $templates[$body_key];
        
        // Replace variables
        $replacements = [
            '{location}' => $data['location'] ?? '',
            '{project_type}' => $data['project_type'] ?? '',
            '{email}' => $data['email'] ?? '',
            '{status}' => ucfirst( str_replace( '-', ' ', $data['status'] ?? 'new' ) ),
            '{priority}' => ucfirst( $data['priority'] ?? 'medium' ),
            '{date}' => $data['created_at'] ?? date( 'Y-m-d H:i:s' ),
            '{site_name}' => get_bloginfo( 'name' ),
            '{admin_email}' => get_option( 'admin_email' ),
        ];
        
        $subject = str_replace( array_keys( $replacements ), array_values( $replacements ), $subject );
        $body = str_replace( array_keys( $replacements ), array_values( $replacements ), $body );
        
        $headers = ['Content-Type: text/html; charset=UTF-8'];
        
        // Allow customization of email content
        $email_data = [
            'subject' => $subject,
            'body' => $body,
            'headers' => $headers
        ];
        
        $email_data = project_request_hooks::customize_email_content( $email_data, $type, $data );
        
        $result = wp_mail( $recipient_email ?: $data['email'], $email_data['subject'], $email_data['body'], $email_data['headers'] );
        
        if ( ! $result ) {
            error_log( 'Project Request Plugin: Failed to send email to ' . ( $recipient_email ?: $data['email'] ) );
        }
        
        return $result;
    }
}
