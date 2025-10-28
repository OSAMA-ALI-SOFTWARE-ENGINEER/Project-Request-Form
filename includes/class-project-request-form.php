<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class project_request_form {

    public function __construct() {
        add_shortcode( 'project_request_form', [ $this, 'render_form' ] );
        add_action( 'init', [ $this, 'handle_submission' ] ); // fallback non-AJAX
        add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_assets' ] );

        // AJAX handlers
        add_action( 'wp_ajax_prp_submit', [ $this, 'handle_ajax_submission' ] );
        add_action( 'wp_ajax_nopriv_prp_submit', [ $this, 'handle_ajax_submission' ] );
    }

    public function enqueue_assets() {
        wp_enqueue_style( 'project-request-form', PRP_URL . 'project-request-form.css', [], '1.3.0' );
       
        wp_enqueue_script( 'project-request-form-js', PRP_URL . 'assets/js/project-request-form.js', ['jquery'], '1.3.0', true );

        // Localize AJAX URL for the JS
        wp_localize_script( 'project-request-form-js', 'prpForm', [
            'ajax_url' => admin_url( 'admin-ajax.php' ),
        ] );

        // Add viewport meta tag only if shortcode present on page
        add_action( 'wp_head', function() {
            global $post;
            if ( ! $post ) return;
            if ( has_shortcode( $post->post_content ?? '', 'project_request_form' ) ) {
                echo '<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">';
            }
        });
    }

    public function render_form() {
        ob_start();

        // Server-side messages (fallback)
        if ( isset( $_GET['prp_success'] ) && $_GET['prp_success'] == '1' ) {
            echo '<div class="prp-message prp-success">Your project request has been submitted successfully!</div>';
        }
        if ( isset( $_GET['prp_error'] ) && $_GET['prp_error'] == '1' ) {
            echo '<div class="prp-message prp-error">There was an error submitting your request. Please try again.</div>';
        }
        ?>
        <form action="https://www.globalinfra.uk/intake" method="post" enctype="multipart/form-data" class="project-request-form" novalidate>
            <!-- Initial loader (1s before form shows) -->
            <div class="prp-loader" aria-hidden="true" style="display:none;">
                <svg width="48" height="48" viewBox="0 0 50 50" aria-hidden="true" style="color:var(--pr-button-bg);">
                    <circle cx="25" cy="25" r="20" fill="none" stroke="currentColor" stroke-width="4" stroke-linecap="round" stroke-dasharray="31.4 31.4">
                        <animateTransform attributeName="transform" type="rotate" from="0 25 25" to="360 25 25" dur="1s" repeatCount="indefinite"/>
                    </circle>
                </svg>
            </div>

            <!-- Message container for AJAX results -->
            <div class="prp-message-container" aria-live="polite"></div>

            <!-- Submission spinner (appears when user submits and stays for 2s) -->
            <div class="prp-submit-spinner" style="display:none;" aria-hidden="true">
                <div class="spinner" role="status" aria-hidden="true"></div>
                <p class="prp-submit-text">Submitting...</p>
            </div>

            <!-- Actual form fields -->
            <div class="prp-form-fields">
                <p>
                    <label for="prp_location">Project Location</label>
                    <input type="text" id="prp_location" name="prp_location" placeholder="Enter the location of your project" required>
                </p>
                <p>
                    <label for="prp_project_type">Project Description</label>
                    <textarea id="prp_project_type" name="prp_project_type" placeholder="Please explain clearly what you want to achieve with this project" required></textarea>
                </p>
                <p>
                    <label for="prp_email">Your Email Address</label>
                    <input type="email" id="prp_email" name="prp_email" placeholder="your.email@example.com" required>
                </p>
                <p>
                    <label for="prp_attachment">Upload File</label>
                    <input type="file" id="prp_attachment" name="prp_attachment" accept=".jpg,.jpeg,.png,.gif,.webp,.bmp,.tiff,.svg,.pdf,.doc,.docx,.txt,.rtf,.odt,.mp4,.avi,.mov,.wmv,.flv,.webm,.mkv,.3gp,.mp3,.wav,.ogg,.m4a">
                    <small>Supported formats: Images, Documents, Videos, Audio. Max size: 10MB (100MB for videos).</small>
                </p>

                <input type="hidden" name="action" value="prp_submit">
                <input type="hidden" name="prp_submit" value="1">

                <?php wp_nonce_field( 'prp_form', 'prp_nonce' ); ?>

                <button type="submit" class="prp-submit-btn">Submit Request</button>
            </div>
        </form>
        <?php

        return ob_get_clean();
    }

    /**
     * Non-AJAX fallback
     */
    public function handle_submission() {
        if ( isset( $_POST['prp_submit'] ) && ! defined( 'DOING_AJAX' ) ) {
            if ( ! isset( $_POST['prp_nonce'] ) || ! wp_verify_nonce( $_POST['prp_nonce'], 'prp_form' ) ) {
                wp_redirect( add_query_arg( 'prp_error', '1', wp_get_referer() ) );
                exit;
            }

            $result = $this->process_submission();

            if ( $result['success'] ) {
                wp_redirect( add_query_arg( 'prp_success', '1', wp_get_referer() ) );
                exit;
            } else {
                wp_redirect( add_query_arg( 'prp_error', '1', wp_get_referer() ) );
                exit;
            }
        }
    }

    /**
     * AJAX handler
     */
    public function handle_ajax_submission() {
        check_ajax_referer( 'prp_form', 'prp_nonce' );

        $result = $this->process_submission();

        if ( $result['success'] ) {
            wp_send_json_success( ['message' => $result['message'] ] );
        } else {
            wp_send_json_error( ['message' => $result['message'] ] );
        }
    }

    /**
     * Core processing for both flows
     */
    private function process_submission() {
        $location = isset( $_POST['prp_location'] ) ? sanitize_text_field( wp_unslash( $_POST['prp_location'] ) ) : '';
        $project_type = isset( $_POST['prp_project_type'] ) ? sanitize_textarea_field( wp_unslash( $_POST['prp_project_type'] ) ) : '';
        $email = isset( $_POST['prp_email'] ) ? sanitize_email( wp_unslash( $_POST['prp_email'] ) ) : '';

        if ( empty( $location ) || empty( $project_type ) || empty( $email ) ) {
            return [ 'success' => false, 'message' => 'Please fill all required fields.' ];
        }

        // File handling (optional)
        $upload = '';
        if ( ! empty( $_FILES['prp_attachment']['name'] ) ) {
            if ( ! class_exists( 'project_request_file_handler' ) ) {
                return [ 'success' => false, 'message' => 'File handler missing.' ];
            }
            $validation = project_request_file_handler::validate_file( $_FILES['prp_attachment'] );
            if ( is_wp_error( $validation ) ) {
                return [ 'success' => false, 'message' => $validation->get_error_message() ];
            }
            $upload = project_request_file_handler::handle_upload( $_FILES['prp_attachment'] );
            if ( empty( $upload ) ) {
                return [ 'success' => false, 'message' => 'File upload failed.' ];
            }
        }

        $data = [
            'location'     => $location,
            'project_type' => $project_type,
            'email'        => $email,
            'file'         => $upload,
        ];

        if ( class_exists( 'project_request_hooks' ) ) {
            $data = project_request_hooks::before_request_submission( $data );
        }

        if ( ! class_exists( 'project_request_db' ) ) {
            return [ 'success' => false, 'message' => 'Database handler missing.' ];
        }

        $id = project_request_db::insert_request( $data );
        if ( ! $id ) {
            return [ 'success' => false, 'message' => 'Failed to save request. Try again.' ];
        }

        if ( class_exists( 'project_request_email_templates' ) ) {
            $email_data = array_merge( $data, [ 'created_at' => current_time( 'mysql' ), 'id' => $id ] );
            project_request_email_templates::send_email( 'confirmation', $email_data );
            project_request_email_templates::send_email( 'admin_notification', $email_data, get_option( 'admin_email' ) );
        }

        if ( class_exists( 'project_request_hooks' ) ) {
            project_request_hooks::after_request_submission( $id, $data );
        }

        return [ 'success' => true, 'message' => 'Your project request has been submitted successfully!' ];
    }
}
