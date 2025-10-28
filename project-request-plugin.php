<?php 
/* 
 Plugin Name: Project Request 
 Description: Allows users to submit project requests via a frontend form. Stores in DB, sends email, and provides admin dashboard.
 Version: 1.0.1
 Requires at least: 5.8
 Requires PHP: 7.0 
 Author: OSAMA-ALI
 Author URI: https://www.linkedin.com/in/osama-alibs/
 License: GPL2 
 */ 

 if ( 
    ! defined( 'ABSPATH' ) 
    ) 
 exit; 

//  Define constants 
 define( 'PRP_PATH', plugin_dir_path( __FILE__ ) ); 
 define( 'PRP_URL', plugin_dir_url( __FILE__ ) ); 

//  Includes 
 require_once PRP_PATH . 'includes/class-project-request-db.php'; 
 require_once PRP_PATH . 'includes/class-project-request-form.php'; 
 require_once PRP_PATH . 'includes/class-project-request-admin.php'; 
 require_once PRP_PATH . 'includes/class-project-request-email-templates.php'; 
 require_once PRP_PATH . 'includes/class-project-request-file-handler.php'; 
 require_once PRP_PATH . 'includes/class-project-request-cache.php'; 
 require_once PRP_PATH . 'includes/class-project-request-hooks.php'; 
//  require_once PRP_PATH . 'includes/class-project-request-smtp.php';
 require_once PRP_PATH . 'includes/class-project-request-uninstall.php'; 

 // Activation hook 
 register_activation_hook( __FILE__, ['project_request_db', 'create_table'] ); 

// require_once PRP_PATH . 'includes/class-project-request-smtp.php';
// if ( class_exists('project_request_smtp') ) {
//     new project_request_smtp();
// }
 
 // Init 
 function prp_init() { 

    // Update database structure on every load (safe to run multiple times) 
    project_request_db::update_table_structure(); 
    new project_request_form();
    new project_request_admin(); } 

    add_action( 'plugins_loaded', 'prp_init' ); 

    class Project_Request_Manager {

        public function __construct() {
            // Admin menu
            // add_action( 'admin_menu', [ $this, 'add_admin_menu' ] );
    
            // Handle uninstall/deactivate popups
            add_action( 'admin_footer-plugins.php', [ $this, 'confirm_deactivation_popup' ] );
            add_action( 'admin_footer-plugins.php', [ $this, 'confirm_uninstall_popup' ] );
    
            // Register uninstall hook
            register_uninstall_hook( __FILE__, [ 'Project_Request_Manager', 'on_uninstall' ] );
        }


    /**
     * Popup for deactivation confirmation
     */
    public function confirm_deactivation_popup() {
        ?>
        <script type="text/javascript">
            jQuery(document).ready(function($) {
                $('tr[data-slug="project-request-manager"] .deactivate a').on('click', function(e) {
                    e.preventDefault();
                    if (confirm("⚠️ Are you sure you want to deactivate Project Request Manager?")) {
                        window.location.href = $(this).attr('href');
                    }
                });
            });
        </script>
        <?php
    }

    /**
     * Popup for uninstall confirmation
     */
    public function confirm_uninstall_popup() {
        ?>
        <script type="text/javascript">
            jQuery(document).ready(function($) {
                $('tr[data-slug="project-request-manager"] .delete a').on('click', function(e) {
                    e.preventDefault();
                    if (confirm("🗑️ Are you sure you want to completely uninstall Project Request Manager? All data will be removed!")) {
                        window.location.href = $(this).attr('href');
                    }
                });
            });
        </script>
        <?php
    }

    /**
     * Run when plugin is uninstalled
     */
    public static function on_uninstall() {
        global $wpdb;
        $table = $wpdb->prefix . 'project_requests';
        $wpdb->query( "DROP TABLE IF EXISTS $table" );
    }
}

// Initialize plugin
new Project_Request_Manager();
    // Deactivation hook
register_deactivation_hook( __FILE__, ['project_request_uninstall', 'on_deactivate'] );

// Uninstall hook
register_uninstall_hook( __FILE__, ['project_request_uninstall', 'uninstall'] );




// Enqueue popup assets and HTML
add_action('wp_footer', 'prp_render_popup');
add_action('wp_enqueue_scripts', 'prp_enqueue_popup_assets');

function prp_enqueue_popup_assets() {
    // jQuery already included in WP, just enqueue our custom script + style
    wp_enqueue_style('prp-popup-style', PRP_URL . 'assets/css/prp-popup.css', [], '1.0');
    wp_enqueue_script('prp-popup-script', PRP_URL . 'assets/js/prp-popup.js', ['jquery'], '1.0', true);
}

// Render popup container in footer (only if enabled)
// add_action( 'wp_footer', 'prp_render_popup' );
function prp_render_popup() {
    if ( ! get_option( 'prp_enable_popup', 1 ) ) return;
    ?>
    <div id="prp-popup" class="prp-popup-overlay" aria-hidden="true" style="display:none;">
        <div class="prp-popup-content" role="dialog" aria-modal="true" aria-labelledby="prp-popup-title">
            <!-- Close button (required for the close + hard refresh behavior) -->
            <button type="button" class="prp-popup-close" aria-label="Close">&times;</button>

            <div id="prp-popup-inner">
                <?php echo do_shortcode( '[project_request_form]' ); ?>
            </div>
        </div>
    </div>
    <?php
}

