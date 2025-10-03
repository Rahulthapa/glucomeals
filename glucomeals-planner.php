<?php
/**
 * Plugin Name: GlucoMeals Weekly Meal Planner
 * Plugin URI: https://glucomeals.com
 * Description: AI-powered weekly diabetes meal planning with shopping optimization
 * Version: 1.0.0
 * Author: GlucoMeals Team
 * Author URI: https://glucomeals.com
 * License: GPL v2 or later
 * Text Domain: glucomeals
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('GLUCOMEALS_VERSION', '1.0.0');
define('GLUCOMEALS_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('GLUCOMEALS_PLUGIN_URL', plugin_dir_url(__FILE__));
define('GLUCOMEALS_PLUGIN_BASENAME', plugin_basename(__FILE__));

/**
 * Main GlucoMeals Plugin Class
 */
class GlucoMeals_Planner {
    
    private static $instance = null;
    
    /**
     * Get singleton instance
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Constructor
     */
    private function __construct() {
        $this->load_dependencies();
        $this->define_admin_hooks();
        $this->define_public_hooks();
        $this->register_activation_hooks();
    }
    
    /**
     * Load required dependencies
     */
    private function load_dependencies() {
        require_once GLUCOMEALS_PLUGIN_DIR . 'includes/class-weekly-meal-planner.php';
        require_once GLUCOMEALS_PLUGIN_DIR . 'includes/class-claude-ai-integration.php';
        require_once GLUCOMEALS_PLUGIN_DIR . 'includes/class-database-handler.php';
        require_once GLUCOMEALS_PLUGIN_DIR . 'includes/class-stripe-payment.php';
        require_once GLUCOMEALS_PLUGIN_DIR . 'includes/class-shopping-optimizer.php';
        require_once GLUCOMEALS_PLUGIN_DIR . 'api/ajax-handlers.php';
    }
    
    /**
     * Register admin hooks
     */
    private function define_admin_hooks() {
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_init', array($this, 'register_settings'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
    }
    
    /**
     * Register public hooks
     */
    private function define_public_hooks() {
        add_action('wp_enqueue_scripts', array($this, 'enqueue_public_scripts'));
        add_shortcode('glucomeals_planner', array($this, 'render_planner_shortcode'));
        
        // AJAX handlers
        add_action('wp_ajax_generate_weekly_meal_plan', array($this, 'ajax_generate_weekly_plan'));
        add_action('wp_ajax_nopriv_generate_weekly_meal_plan', array($this, 'ajax_generate_weekly_plan'));
        add_action('wp_ajax_save_meal_plan', array($this, 'ajax_save_meal_plan'));
        add_action('wp_ajax_export_shopping_list', array($this, 'ajax_export_shopping_list'));
        
        // REST API
        add_action('rest_api_init', array($this, 'register_rest_routes'));
    }
    
    /**
     * Activation hooks
     */
    private function register_activation_hooks() {
        register_activation_hook(__FILE__, array($this, 'plugin_activation'));
        register_deactivation_hook(__FILE__, array($this, 'plugin_deactivation'));
    }
    
    /**
     * Plugin activation
     */
    public function plugin_activation() {
        global $wpdb;
        
        $db_handler = new GlucoMeals_Database_Handler();
        $db_handler->create_tables();
        
        // Set default options
        add_option('glucomeals_version', GLUCOMEALS_VERSION);
        add_option('glucomeals_claude_api_key', '');
        add_option('glucomeals_stripe_publishable_key', '');
        add_option('glucomeals_stripe_secret_key', '');
        
        // Flush rewrite rules
        flush_rewrite_rules();
    }
    
    /**
     * Plugin deactivation
     */
    public function plugin_deactivation() {
        flush_rewrite_rules();
    }
    
    /**
     * Enqueue public scripts and styles
     */
    public function enqueue_public_scripts() {
        // Only load on pages with the shortcode
        if (has_shortcode(get_post()->post_content, 'glucomeals_planner')) {
            
            // Alpine.js
            wp_enqueue_script(
                'alpine-js',
                'https://cdnjs.cloudflare.com/ajax/libs/alpinejs/3.13.0/cdn.min.js',
                array(),
                '3.13.0',
                true
            );
            
            // Tailwind CSS
            wp_enqueue_script(
                'tailwind-css',
                'https://cdn.tailwindcss.com',
                array(),
                '3.3.0',
                false
            );
            
            // Custom CSS
            wp_enqueue_style(
                'glucomeals-planner-css',
                GLUCOMEALS_PLUGIN_URL . 'assets/css/glucomeals-planner.css',
                array(),
                GLUCOMEALS_VERSION
            );
            
            // Custom JS
            wp_enqueue_script(
                'glucomeals-planner-js',
                GLUCOMEALS_PLUGIN_URL . 'assets/js/planner-app.js',
                array('jquery'),
                GLUCOMEALS_VERSION,
                true
            );
            
            // Localize script for AJAX
            wp_localize_script('glucomeals-planner-js', 'glucoMealsAjax', array(
                'ajaxUrl' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('glucomeals_nonce'),
                'stripePublicKey' => get_option('glucomeals_stripe_publishable_key'),
                'userId' => get_current_user_id(),
                'isLoggedIn' => is_user_logged_in()
            ));
        }
    }
    
    /**
     * Enqueue admin scripts
     */
    public function enqueue_admin_scripts($hook) {
        if ('toplevel_page_glucomeals-planner' !== $hook) {
            return;
        }
        
        wp_enqueue_style(
            'glucomeals-admin-css',
            GLUCOMEALS_PLUGIN_URL . 'assets/css/admin-styles.css',
            array(),
            GLUCOMEALS_VERSION
        );
    }
    
    /**
     * Add admin menu
     */
    public function add_admin_menu() {
        add_menu_page(
            'GlucoMeals Planner',
            'GlucoMeals',
            'manage_options',
            'glucomeals-planner',
            array($this, 'render_admin_page'),
            'dashicons-carrot',
            30
        );
        
        add_submenu_page(
            'glucomeals-planner',
            'Settings',
            'Settings',
            'manage_options',
            'glucomeals-settings',
            array($this, 'render_settings_page')
        );
        
        add_submenu_page(
            'glucomeals-planner',
            'Analytics',
            'Analytics',
            'manage_options',
            'glucomeals-analytics',
            array($this, 'render_analytics_page')
        );
    }
    
    /**
     * Register settings
     */
    public function register_settings() {
        register_setting('glucomeals_settings', 'glucomeals_claude_api_key');
        register_setting('glucomeals_settings', 'glucomeals_stripe_publishable_key');
        register_setting('glucomeals_settings', 'glucomeals_stripe_secret_key');
        register_setting('glucomeals_settings', 'glucomeals_default_location');
        register_setting('glucomeals_settings', 'glucomeals_grocery_api_key');
    }
    
    /**
     * Render planner shortcode
     */
    public function render_planner_shortcode($atts) {
        ob_start();
        include GLUCOMEALS_PLUGIN_DIR . 'templates/planner-widget.php';
        return ob_get_clean();
    }
    
    /**
     * AJAX handler for generating weekly meal plan
     */
    public function ajax_generate_weekly_plan() {
        check_ajax_referer('glucomeals_nonce', 'nonce');
        
        // Rate limiting
        $user_id = get_current_user_id();
        $transient_key = 'glucomeals_rate_limit_' . ($user_id ? $user_id : $_SERVER['REMOTE_ADDR']);
        $request_count = get_transient($transient_key);
        
        if ($request_count >= 5) {
            wp_send_json_error(array(
                'message' => 'Too many requests. Please wait a moment.'
            ), 429);
        }
        
        set_transient($transient_key, ($request_count + 1), 300); // 5 minutes
        
        // Get and sanitize profile data
        $profile_data = $this->sanitize_profile_data($_POST['profile']);
        
        // Check subscription status
        $has_premium = $this->check_user_subscription($user_id);
        
        if (!$has_premium && $this->get_user_plan_count($user_id) >= 1) {
            wp_send_json_error(array(
                'message' => 'Free plan limit reached. Upgrade to Premium for unlimited meal plans.',
                'upgrade_required' => true
            ));
        }
        
        try {
            // Generate weekly meal plan via Claude AI
            $ai_integration = new GlucoMeals_Claude_AI();
            $weekly_plan = $ai_integration->generate_weekly_meal_plan($profile_data);
            
            // Optimize shopping list by store
            $shopping_optimizer = new GlucoMeals_Shopping_Optimizer();
            $optimized_shopping = $shopping_optimizer->optimize_by_location(
                $weekly_plan['shopping_list'],
                $profile_data['location']
            );
            
            // Save to database
            $db_handler = new GlucoMeals_Database_Handler();
            $plan_id = $db_handler->save_weekly_plan($user_id, $profile_data, $weekly_plan);
            
            // Prepare response
            $response = array(
                'success' => true,
                'plan_id' => $plan_id,
                'weekly_plan' => $weekly_plan,
                'shopping_list' => $optimized_shopping,
                'prep_schedule' => $this->generate_prep_schedule($weekly_plan)
            );
            
            wp_send_json_success($response);
            
        } catch (Exception $e) {
            error_log('GlucoMeals Error: ' . $e->getMessage());
            wp_send_json_error(array(
                'message' => 'Error generating meal plan. Please try again.'
            ));
        }
    }
    
    /**
     * Sanitize profile data
     */
    private function sanitize_profile_data($profile) {
        return array(
            'diabetes_type' => sanitize_text_field($profile['diabetesType']),
            'a1c' => floatval($profile['a1c']),
            'target_range' => sanitize_text_field($profile['targetRange']),
            'budget' => sanitize_text_field($profile['budget']),
            'location' => sanitize_text_field($profile['location']),
            'cuisines' => array_map('sanitize_text_field', $profile['cuisines']),
            'restrictions' => array_map('sanitize_text_field', $profile['restrictions']),
            'calories' => sanitize_text_field($profile['calories'])
        );
    }
    
    /**
     * Check user subscription status
     */
    private function check_user_subscription($user_id) {
        if (!$user_id) {
            return false;
        }
        
        $subscription = get_user_meta($user_id, 'glucomeals_subscription_status', true);
        return in_array($subscription, array('premium', 'pro'));
    }
    
    /**
     * Get user's monthly plan count
     */
    private function get_user_plan_count($user_id) {
        global $wpdb;
        $table = $wpdb->prefix . 'glucomeals_weekly_plans';
        
        $count = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$table} 
             WHERE user_id = %d 
             AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)",
            $user_id
        ));
        
        return intval($count);
    }
    
    /**
     * Generate meal prep schedule
     */
    private function generate_prep_schedule($weekly_plan) {
        // Logic to create Sunday meal prep timeline
        return array(
            array(
                'time' => '9:00 AM',
                'duration' => 45,
                'task' => 'Cook Proteins',
                'details' => 'Grill chicken, bake salmon, portion for Mon-Wed'
            ),
            array(
                'time' => '9:45 AM',
                'duration' => 30,
                'task' => 'Prep Vegetables',
                'details' => 'Wash, chop, portion into daily containers'
            ),
            array(
                'time' => '10:15 AM',
                'duration' => 25,
                'task' => 'Cook Grains',
                'details' => 'Large batch quinoa and brown rice'
            ),
            array(
                'time' => '10:40 AM',
                'duration' => 20,
                'task' => 'Portion Snacks',
                'details' => 'Pre-portion nuts, berries, yogurt'
            )
        );
    }
    
    /**
     * Register REST API routes
     */
    public function register_rest_routes() {
        register_rest_route('glucomeals/v1', '/meal-plan/(?P<id>\d+)', array(
            'methods' => 'GET',
            'callback' => array($this, 'get_meal_plan_rest'),
            'permission_callback' => array($this, 'check_rest_permission')
        ));
    }
    
    /**
     * REST API permission check
     */
    public function check_rest_permission() {
        return current_user_can('read');
    }
    
    /**
     * Render admin page
     */
    public function render_admin_page() {
        include GLUCOMEALS_PLUGIN_DIR . 'templates/admin-dashboard.php';
    }
    
    /**
     * Render settings page
     */
    public function render_settings_page() {
        ?>
        <div class="wrap">
            <h1>GlucoMeals Settings</h1>
            <form method="post" action="options.php">
                <?php
                settings_fields('glucomeals_settings');
                do_settings_sections('glucomeals_settings');
                ?>
                <table class="form-table">
                    <tr>
                        <th scope="row">Claude API Key</th>
                        <td>
                            <input type="password" name="glucomeals_claude_api_key" 
                                   value="<?php echo esc_attr(get_option('glucomeals_claude_api_key')); ?>" 
                                   class="regular-text" />
                            <p class="description">Get your API key from <a href="https://console.anthropic.com" target="_blank">Anthropic Console</a></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">Stripe Publishable Key</th>
                        <td>
                            <input type="text" name="glucomeals_stripe_publishable_key" 
                                   value="<?php echo esc_attr(get_option('glucomeals_stripe_publishable_key')); ?>" 
                                   class="regular-text" />
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">Stripe Secret Key</th>
                        <td>
                            <input type="password" name="glucomeals_stripe_secret_key" 
                                   value="<?php echo esc_attr(get_option('glucomeals_stripe_secret_key')); ?>" 
                                   class="regular-text" />
                            <p class="description">Get your keys from <a href="https://dashboard.stripe.com/apikeys" target="_blank">Stripe Dashboard</a></p>
                        </td>
                    </tr>
                </table>
                <?php submit_button(); ?>
            </form>
        </div>
        <?php
    }
    
    /**
     * Render analytics page
     */
    public function render_analytics_page() {
        global $wpdb;
        $table = $wpdb->prefix . 'glucomeals_weekly_plans';
        
        $total_plans = $wpdb->get_var("SELECT COUNT(*) FROM {$table}");
        $active_users = $wpdb->get_var("SELECT COUNT(DISTINCT user_id) FROM {$table}");
        
        ?>
        <div class="wrap">
            <h1>GlucoMeals Analytics</h1>
            <div class="glucomeals-stats">
                <div class="stat-box">
                    <h3>Total Meal Plans Generated</h3>
                    <p class="stat-number"><?php echo number_format($total_plans); ?></p>
                </div>
                <div class="stat-box">
                    <h3>Active Users</h3>
                    <p class="stat-number"><?php echo number_format($active_users); ?></p>
                </div>
            </div>
        </div>
        <?php
    }
}

// Initialize plugin
function glucomeals_planner_init() {
    return GlucoMeals_Planner::get_instance();
}
add_action('plugins_loaded', 'glucomeals_planner_init');
