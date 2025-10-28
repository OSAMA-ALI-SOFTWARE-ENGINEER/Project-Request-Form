<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * PRP SMTP + Mailgun handler
 *
 * - Keeps your previous SMTP logic
 * - Adds a Mailer option (smtp || mailgun)
 * - If Mailgun selected: short-circuit wp_mail() with pre_wp_mail and send via Mailgun HTTP API
 *
 * Notes:
 * - For attachments we use cURL (server must have php-curl). If no attachments, we use wp_remote_post.
 * - Secret constants in wp-config.php override DB settings (recommended).
 */

class project_request_smtp {

    public function __construct() {
        // Admin UI
        add_action( 'admin_menu', [ $this, 'add_settings_page' ] );
        add_action( 'admin_init', [ $this, 'register_settings' ] );
        add_action( 'admin_enqueue_scripts', [ $this, 'admin_enqueue_scripts' ] );

        // PHPMailer SMTP config (only used when Mailer == 'smtp')
        add_action( 'phpmailer_init', [ $this, 'configure_phpmailer' ] );

        // Short-circuit wp_mail for Mailgun (pre_wp_mail introduced in WP 5.7+). Returning non-null short-circuits.
        add_filter( 'pre_wp_mail', [ $this, 'maybe_send_via_mailgun' ], 10, 2 );

        // AJAX test handler (already present in prior version)
        add_action( 'wp_ajax_prp_smtp_test', [ $this, 'ajax_test_email' ] );
    }

    /* ---------------------------
     * Settings page + fields
     * --------------------------- */

    public function add_settings_page() {
        add_options_page(
            'PRP Email / SMTP',
            'PRP Email / SMTP',
            'manage_options',
            'prp-smtp',
            [ $this, 'render_settings_page' ]
        );
    }

    public function register_settings() {
        register_setting( 'prp_smtp_group', 'prp_smtp', [ $this, 'sanitize_options' ] );

        add_settings_section( 'prp_smtp_section', 'Mailer Settings', function(){ echo '<p>Choose your mailer and configure credentials.</p>'; }, 'prp-smtp' );

        add_settings_field( 'prp_mailer', 'Mailer', [ $this, 'field_mailer' ], 'prp-smtp', 'prp_smtp_section' );

        // SMTP fields
        add_settings_field( 'prp_smtp_host', 'SMTP Host', [ $this, 'field_host' ], 'prp-smtp', 'prp_smtp_section' );
        add_settings_field( 'prp_smtp_port', 'SMTP Port', [ $this, 'field_port' ], 'prp-smtp', 'prp_smtp_section' );
        add_settings_field( 'prp_smtp_encryption', 'SMTP Encryption', [ $this, 'field_encryption' ], 'prp-smtp', 'prp_smtp_section' );
        add_settings_field( 'prp_smtp_username', 'SMTP Username', [ $this, 'field_username' ], 'prp-smtp', 'prp_smtp_section' );
        add_settings_field( 'prp_smtp_password', 'SMTP Password', [ $this, 'field_password' ], 'prp-smtp', 'prp_smtp_section' );

        // Mailgun fields
        add_settings_field( 'prp_mailgun_domain', 'Mailgun Domain', [ $this, 'field_mailgun_domain' ], 'prp-smtp', 'prp_smtp_section' );
        add_settings_field( 'prp_mailgun_api', 'Mailgun API Key', [ $this, 'field_mailgun_api' ], 'prp-smtp', 'prp_smtp_section' );
        add_settings_field( 'prp_mailgun_region', 'Mailgun Region', [ $this, 'field_mailgun_region' ], 'prp-smtp', 'prp_smtp_section' );

        // From / verify
        add_settings_field( 'prp_smtp_from_email', 'From Email', [ $this, 'field_from_email' ], 'prp-smtp', 'prp_smtp_section' );
        add_settings_field( 'prp_smtp_from_name', 'From Name', [ $this, 'field_from_name' ], 'prp-smtp', 'prp_smtp_section' );
        add_settings_field( 'prp_smtp_verify_ssl', 'Verify SSL/TLS', [ $this, 'field_verify_ssl' ], 'prp-smtp', 'prp_smtp_section' );

        // Test
        add_settings_field( 'prp_smtp_test', 'Send Test Email', [ $this, 'field_test_email' ], 'prp-smtp', 'prp_smtp_section' );
    }

    /* ---------------------------
     * Field callbacks
     * --------------------------- */

    private function get_options() {
        return get_option( 'prp_smtp', [] );
    }

    public function field_mailer() {
        $opts = $this->get_options();
        $val = $opts['mailer'] ?? 'smtp';
        ?>
        <select name="prp_smtp[mailer]">
            <option value="smtp" <?php selected( $val, 'smtp' ); ?>>SMTP</option>
            <option value="mailgun" <?php selected( $val, 'mailgun' ); ?>>Mailgun (HTTP API)</option>
        </select>
        <p class="description">Choose which transport to use for sending emails.</p>
        <?php
    }

    public function field_host() {
        $opts = $this->get_options();
        $val = esc_attr( $opts['host'] ?? 'smtp-auth.mailprotect.be' );
        echo '<input type="text" name="prp_smtp[host]" value="' . $val . '" class="regular-text">';
    }

    public function field_port() {
        $opts = $this->get_options();
        $val = esc_attr( $opts['port'] ?? '587' );
        echo '<input type="number" name="prp_smtp[port]" value="' . $val . '" class="small-text">';
    }

    public function field_encryption() {
        $opts = $this->get_options();
        $val = $opts['encryption'] ?? 'tls';
        echo '<select name="prp_smtp[encryption]">';
        echo '<option value="" ' . selected( $val, '', false ) . '>None</option>';
        echo '<option value="ssl" ' . selected( $val, 'ssl', false ) . '>SSL (465)</option>';
        echo '<option value="tls" ' . selected( $val, 'tls', false ) . '>TLS (587)</option>';
        echo '</select>';
    }

    public function field_username() {
        $opts = $this->get_options();
        $val = esc_attr( $opts['username'] ?? '' );
        echo '<input type="text" name="prp_smtp[username]" value="' . $val . '" class="regular-text">';
    }

    public function field_password() {
        $opts = $this->get_options();
        $val = esc_attr( $opts['password'] ?? '' );
        echo '<input type="password" name="prp_smtp[password]" value="' . $val . '" class="regular-text">';
        echo '<p class="description">Consider using constants in <code>wp-config.php</code> for secrets.</p>';
    }

    public function field_mailgun_domain() {
        $opts = $this->get_options();
        $val = esc_attr( $opts['mailgun_domain'] ?? '' );
        echo '<input type="text" name="prp_smtp[mailgun_domain]" value="' . $val . '" class="regular-text" placeholder="mg.example.com">';
    }

    public function field_mailgun_api() {
        $opts = $this->get_options();
        $val = esc_attr( $opts['mailgun_api'] ?? '' );
        echo '<input type="text" name="prp_smtp[mailgun_api]" value="' . $val . '" class="regular-text" placeholder="key-xxxxxxxxxxxxxxxx">';
    }

    public function field_mailgun_region() {
        $opts = $this->get_options();
        $val = esc_attr( $opts['mailgun_region'] ?? '' );
        echo '<select name="prp_smtp[mailgun_region]">';
        echo '<option value="" ' . selected( $val, '', false ) . '>US (api.mailgun.net)</option>';
        echo '<option value="eu" ' . selected( $val, 'eu', false ) . '>EU (api.eu.mailgun.net)</option>';
        echo '</select>';
    }

    public function field_from_email() {
        $opts = $this->get_options();
        $val = esc_attr( $opts['from_email'] ?? get_option( 'admin_email' ) );
        echo '<input type="email" name="prp_smtp[from_email]" value="' . $val . '" class="regular-text">';
    }

    public function field_from_name() {
        $opts = $this->get_options();
        $val = esc_attr( $opts['from_name'] ?? get_bloginfo( 'name' ) );
        echo '<input type="text" name="prp_smtp[from_name]" value="' . $val . '" class="regular-text">';
    }

    public function field_verify_ssl() {
        $opts = $this->get_options();
        $val = isset( $opts['verify_ssl'] ) ? (int) $opts['verify_ssl'] : 1;
        echo '<input type="checkbox" name="prp_smtp[verify_ssl]" value="1" ' . checked( 1, $val, false ) . '> Verify SSL/TLS (recommended)';
    }

    public function field_test_email() {
        ?>
        <input type="email" id="prp_test_email" class="regular-text" placeholder="you@domain.com" />
        <button class="button" id="prp-send-test">Send Test Email</button>
        <span id="prp-test-result" style="margin-left:8px;"></span>
        <p class="description">Save settings before testing. Test uses <code>wp_mail()</code> and will use the selected mailer.</p>
        <?php
    }

    /* ---------------------------
     * Sanitize options
     * --------------------------- */
    public function sanitize_options( $input ) {
        $out = [];
        $out['mailer'] = in_array( $input['mailer'] ?? 'smtp', ['smtp','mailgun'], true ) ? $input['mailer'] : 'smtp';
        $out['host'] = sanitize_text_field( $input['host'] ?? '' );
        $out['port'] = intval( $input['port'] ?? 587 );
        $allowed = ['', 'ssl', 'tls'];
        $out['encryption'] = in_array( $input['encryption'] ?? '', $allowed, true ) ? $input['encryption'] : '';
        $out['username'] = sanitize_text_field( $input['username'] ?? '' );
        $out['password'] = isset( $input['password'] ) ? wp_unslash( $input['password'] ) : '';
        $out['mailgun_domain'] = sanitize_text_field( $input['mailgun_domain'] ?? '' );
        $out['mailgun_api'] = sanitize_text_field( $input['mailgun_api'] ?? '' );
        $out['mailgun_region'] = in_array( $input['mailgun_region'] ?? '', ['', 'eu'], true ) ? $input['mailgun_region'] : '';
        $out['from_email'] = sanitize_email( $input['from_email'] ?? get_option( 'admin_email' ) );
        $out['from_name'] = sanitize_text_field( $input['from_name'] ?? get_bloginfo( 'name' ) );
        $out['verify_ssl'] = isset( $input['verify_ssl'] ) ? 1 : 0;
        return $out;
    }

    /* ---------------------------
     * Render settings page
     * --------------------------- */
    public function render_settings_page() {
        if ( ! current_user_can( 'manage_options' ) ) wp_die( __( 'Unauthorized', 'prp' ) );
        ?>
        <div class="wrap">
            <h1>PRP Email / SMTP</h1>
            <form method="post" action="options.php">
                <?php
                settings_fields( 'prp_smtp_group' );
                do_settings_sections( 'prp-smtp' );
                submit_button( 'Save Settings' );
                ?>
            </form>

            <hr />

            <h2>Optional: define constants in <code>wp-config.php</code> (override DB)</h2>
            <pre>
define('PRP_SMTP_MAILER','mailgun'); // 'smtp' or 'mailgun'
define('PRP_SMTP_HOST','smtp-auth.mailprotect.be');
define('PRP_SMTP_PORT',587);
define('PRP_SMTP_ENCRYPTION','tls'); // 'ssl'|'tls'|''
define('PRP_SMTP_USER','info@globalinfra.uk');
define('PRP_SMTP_PASS','your_password_here');

define('PRP_MAILGUN_DOMAIN','mg.example.com');
define('PRP_MAILGUN_API','key-xxxxxxxxxxxxxxxx');
define('PRP_MAILGUN_REGION','us'); // 'eu' or 'us' (blank or 'us' -> api.mailgun.net)
            </pre>
        </div>
        <?php
    }

    /* ---------------------------
     * Admin scripts for Test button
     * --------------------------- */
    public function admin_enqueue_scripts( $hook ) {
        if ( $hook !== 'settings_page_prp-smtp' ) return;

        wp_enqueue_script( 'prp-smtp-admin', PRP_URL . 'assets/js/prp-smtp-admin.js', [ 'jquery' ], '1.0', true );
        wp_localize_script( 'prp-smtp-admin', 'prpSmtpAjax', [
            'ajax_url' => admin_url( 'admin-ajax.php' ),
            'nonce'    => wp_create_nonce( 'prp_smtp_test_nonce' ),
        ] );
    }

    /* ---------------------------
     * Get a setting (constants override DB)
     * --------------------------- */
    private function get_setting( $key, $default = '' ) {
        $const_map = [
            'mailer' => 'PRP_SMTP_MAILER',
            'host'   => 'PRP_SMTP_HOST',
            'port'   => 'PRP_SMTP_PORT',
            'encryption' => 'PRP_SMTP_ENCRYPTION',
            'username'   => 'PRP_SMTP_USER',
            'password'   => 'PRP_SMTP_PASS',
            'from_email' => 'PRP_SMTP_FROM_EMAIL',
            'from_name'  => 'PRP_SMTP_FROM_NAME',
            'verify_ssl' => 'PRP_SMTP_VERIFY_SSL',
            'mailgun_domain' => 'PRP_MAILGUN_DOMAIN',
            'mailgun_api'    => 'PRP_MAILGUN_API',
            'mailgun_region' => 'PRP_MAILGUN_REGION',
        ];

        if ( isset( $const_map[ $key ] ) && defined( $const_map[ $key ] ) ) {
            return constant( $const_map[ $key ] );
        }

        $opts = $this->get_options();
        return $opts[ $key ] ?? $default;
    }

    /* ---------------------------
     * Configure PHPMailer (SMTP) - only when mailer == smtp
     * --------------------------- */
    public function configure_phpmailer( $phpmailer ) {
        $mailer = $this->get_setting( 'mailer', 'smtp' );
        if ( $mailer !== 'smtp' ) {
            // Not using SMTP — do nothing here.
            return;
        }

        $host = $this->get_setting( 'host', '' );
        if ( empty( $host ) ) return; // nothing to do

        $port = intval( $this->get_setting( 'port', 587 ) );
        $user = $this->get_setting( 'username', '' );
        $pass = $this->get_setting( 'password', '' );
        $enc  = $this->get_setting( 'encryption', '' );
        $from_email = $this->get_setting( 'from_email', get_option( 'admin_email' ) );
        $from_name  = $this->get_setting( 'from_name', get_bloginfo( 'name' ) );
        $verify_ssl = (int) $this->get_setting( 'verify_ssl', 1 );

        $phpmailer->isSMTP();
        $phpmailer->Host = $host;
        $phpmailer->Port = $port;
        $phpmailer->SMTPAuth = ! empty( $user );
        if ( ! empty( $user ) ) $phpmailer->Username = $user;
        if ( ! empty( $pass ) ) $phpmailer->Password = $pass;

        if ( in_array( $enc, ['ssl','tls'], true ) ) {
            $phpmailer->SMTPSecure = $enc;
        } else {
            $phpmailer->SMTPSecure = '';
        }

        if ( ! empty( $from_email ) ) {
            $phpmailer->From = $from_email;
            $phpmailer->FromName = $from_name;
        }

        if ( ! $verify_ssl ) {
            $phpmailer->SMTPOptions = [
                'ssl' => [
                    'verify_peer'       => false,
                    'verify_peer_name'  => false,
                    'allow_self_signed' => true,
                ],
            ];
        }

        $phpmailer->Mailer = 'smtp';
    }

    /* ---------------------------
     * Pre-wp_mail filter: send via Mailgun when selected
     * - signature: pre_wp_mail( $pre, $atts )
     * - $atts is the associative array used by wp_mail()
     * Returns: null (to let WP proceed) or boolean (true/false) to short-circuit wp_mail
     * --------------------------- */
    public function maybe_send_via_mailgun( $pre, $atts ) {
        $mailer = $this->get_setting( 'mailer', 'smtp' );
        if ( $mailer !== 'mailgun' ) {
            return $pre; // not handling; let WP continue
        }

        // $atts expected keys: to, subject, message, headers, attachments
        $to = $atts['to'] ?? '';
        $subject = $atts['subject'] ?? '';
        $message = $atts['message'] ?? '';
        $headers = $atts['headers'] ?? [];
        $attachments = $atts['attachments'] ?? [];

        // Normalize to array
        if ( is_string( $to ) ) {
            $to_arr = array_map( 'trim', explode( ',', $to ) );
        } elseif ( is_array( $to ) ) {
            $to_arr = $to;
        } else {
            $to_arr = [];
        }

        // prepare from (prefer header 'From' if present)
        $from = $this->get_setting( 'from_email', get_option( 'admin_email' ) );
        $from_name = $this->get_setting( 'from_name', get_bloginfo( 'name' ) );

        // parse headers array/string for From override
        if ( ! empty( $headers ) ) {
            if ( is_array( $headers ) ) {
                foreach ( $headers as $h ) {
                    if ( stripos( $h, 'From:' ) === 0 ) {
                        $hval = trim( substr( $h, 5 ) );
                        // Example: "Name <email@example.com>"
                        if ( preg_match( '/(.*)<(.*)>/', $hval, $m ) ) {
                            $from_name = trim( $m[1] );
                            $from = trim( trim( $m[2] ), '<>' );
                        } else {
                            $from = trim( $hval );
                        }
                    }
                }
            } else {
                // string header, split by line
                $parts = preg_split( "/\r\n|\n|\r/", $headers );
                foreach( $parts as $h ) {
                    if ( stripos( $h, 'From:' ) === 0 ) {
                        $hval = trim( substr( $h, 5 ) );
                        if ( preg_match( '/(.*)<(.*)>/', $hval, $m ) ) {
                            $from_name = trim( $m[1] );
                            $from = trim( trim( $m[2] ), '<>' );
                        } else {
                            $from = trim( $hval );
                        }
                    }
                }
            }
        }

        // Mailgun settings
        $domain = $this->get_setting( 'mailgun_domain', '' );
        $api_key = $this->get_setting( 'mailgun_api', '' );
        $region = $this->get_setting( 'mailgun_region', '' ); // '' or 'eu'

        if ( empty( $domain ) || empty( $api_key ) ) {
            // misconfigured → return false so wp_mail reports failure
            return false;
        }

        // build params for Mailgun API
        $endpoint = ( $region === 'eu' ) ? "https://api.eu.mailgun.net/v3/{$domain}/messages" : "https://api.mailgun.net/v3/{$domain}/messages";

        // Prepare recipients as comma-separated string
        $to_header = implode( ',', array_map( 'trim', $to_arr ) );

        // Prepare payload (simple fields)
        $post_fields = [
            'from' => sprintf( '%s <%s>', $from_name, $from ),
            'to'   => $to_header,
            'subject' => $subject,
            // send HTML if message looks like HTML (safe to send as html)
            'html' => $message,
        ];

        // If attachments empty -> use wp_remote_post (simpler)
        if ( empty( $attachments ) ) {
            $args = [
                'body' => $post_fields,
                'headers' => [
                    'Authorization' => 'Basic ' . base64_encode( 'api:' . $api_key ),
                ],
                'timeout' => 20,
                'sslverify' => (bool) $this->get_setting( 'verify_ssl', 1 ),
            ];

            $response = wp_remote_post( $endpoint, $args );

            if ( is_wp_error( $response ) ) {
                return false;
            }
            $code = wp_remote_retrieve_response_code( $response );
            return ( $code >= 200 && $code < 300 );
        }

        // If there are attachments: use cURL multipart upload (wp_remote_post lacks reliable multipart support)
        if ( ! function_exists( 'curl_init' ) ) {
            // cURL missing, cannot send attachments via Mailgun
            return false;
        }

        $curl = curl_init();

        // Build multipart fields
        $multipart = [];

        // text fields
        foreach ( $post_fields as $name => $value ) {
            $multipart[] = [
                'name' => $name,
                'contents' => $value,
            ];
        }

        // attachments: $attachments usually array of file paths (absolute). If it's array of WP attachment IDs or URLs, try to resolve.
        foreach ( (array) $attachments as $att ) {
            $file_path = $att;

            // if it's a WP attachment ID, convert to path
            if ( is_numeric( $att ) && intval( $att ) == $att ) {
                $file_path = get_attached_file( intval( $att ) );
            }

            // if it's a URL, try to find local path (not reliable). We only support local files
            if ( filter_var( $file_path, FILTER_VALIDATE_URL ) ) {
                // try to map URL to LOCAL path (best-effort)
                $upload_dir = wp_get_upload_dir();
                if ( strpos( $file_path, $upload_dir['baseurl'] ) !== false ) {
                    $file_path = str_replace( $upload_dir['baseurl'], $upload_dir['basedir'], $file_path );
                }
            }

            if ( is_file( $file_path ) ) {
                $multipart[] = [
                    'name' => 'attachment',
                    'contents' => fopen( $file_path, 'r' ),
                    'filename' => basename( $file_path ),
                ];
            }
        }

        // cURL multipart construction using boundary
        $boundary = wp_generate_password( 24, false, false );
        $delimiter = '-------------' . $boundary;
        $post_data = '';

        // Helper to add form field to payload
        foreach ( $multipart as $part ) {
            $post_data .= "--" . $delimiter . "\r\n";
            $post_data .= 'Content-Disposition: form-data; name="' . $part['name'] . '"';
            if ( isset( $part['filename'] ) ) {
                $post_data .= '; filename="' . $part['filename'] . '"';
                $post_data .= "\r\n";
                // try to detect mimetype
                $mime = mime_content_type( $part['contents'] ) ?: 'application/octet-stream';
                $post_data .= 'Content-Type: ' . $mime . "\r\n\r\n";
                // read file content
                if ( is_resource( $part['contents'] ) ) {
                    // rewind then read
                    $stream = $part['contents'];
                    stream_get_meta_data($stream);
                    $content = stream_get_contents( $stream );
                } else {
                    $content = $part['contents'];
                }
                $post_data .= $content . "\r\n";
            } else {
                $post_data .= "\r\n\r\n" . $part['contents'] . "\r\n";
            }
        }
        $post_data .= "--" . $delimiter . "--\r\n";

        // cURL headers
        $headers = [
            'Authorization: Basic ' . base64_encode( 'api:' . $api_key ),
            'Content-Type: multipart/form-data; boundary=' . $delimiter,
            'Content-Length: ' . strlen( $post_data ),
        ];

        curl_setopt_array( $curl, [
            CURLOPT_URL => $endpoint,
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POSTFIELDS => $post_data,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_TIMEOUT => 30,
        ] );

        // SSL verify on/off
        if ( ! $this->get_setting( 'verify_ssl', 1 ) ) {
            curl_setopt( $curl, CURLOPT_SSL_VERIFYPEER, false );
            curl_setopt( $curl, CURLOPT_SSL_VERIFYHOST, 0 );
        }

        $resp = curl_exec( $curl );
        $code = curl_getinfo( $curl, CURLINFO_HTTP_CODE );
        curl_close( $curl );

        return ( $code >= 200 && $code < 300 );
    }

    /* ---------------------------
     * AJAX: send test email (calls wp_mail so pre_wp_mail triggers)
     * --------------------------- */
    public function ajax_test_email() {
        check_ajax_referer( 'prp_smtp_test_nonce', 'security' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( 'Unauthorized' );
        }

        $to = isset( $_POST['test_email'] ) ? sanitize_email( wp_unslash( $_POST['test_email'] ) ) : '';
        if ( empty( $to ) || ! is_email( $to ) ) {
            wp_send_json_error( 'Invalid email address' );
        }

        $subject = sprintf( 'PRP SMTP / Mailer test (%s)', get_bloginfo( 'name' ) );
        $message = '<p>This is a test message from the Project Request Plugin SMTP/Mailgun settings.</p>';
        $headers = [ 'Content-Type: text/html; charset=UTF-8' ];

        $sent = wp_mail( $to, $subject, $message, $headers );

        if ( $sent ) {
            wp_send_json_success( 'Test email sent' );
        } else {
            wp_send_json_error( 'Sending failed. Check settings & server logs.' );
        }
    }
}
