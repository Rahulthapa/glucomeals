<?php
class GlucoMeals_Database_Handler {
    
    private $wpdb;
    private $plans_table;
    private $preferences_table;
    private $subscriptions_table;
    private $analytics_table;
    
    public function __construct() {
        global $wpdb;
        $this->wpdb = $wpdb;
        $this->plans_table = $wpdb->prefix . 'glucomeals_weekly_plans';
        $this->preferences_table = $wpdb->prefix . 'glucomeals_user_preferences';
        $this->subscriptions_table = $wpdb->prefix . 'glucomeals_subscriptions';
        $this->analytics_table = $wpdb->prefix . 'glucomeals_analytics';
    }
    
    /**
     * Create database tables
     */
    public function create_tables() {
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        
        $sql_file = GLUCOMEALS_PLUGIN_DIR . 'database/schema-weekly-plans.sql';
        $sql_content = file_get_contents($sql_file);
        
        // Replace table prefix placeholders
        $sql_content = str_replace('{$wpdb->prefix}', $this->wpdb->prefix, $sql_content);
        
        // Execute each CREATE TABLE statement
        $statements = explode(';', $sql_content);
        foreach ($statements as $statement) {
            if (trim($statement)) {
                dbDelta($statement);
            }
        }
    }
    
    /**
     * Save weekly meal plan
     */
    public function save_weekly_plan($user_id, $profile_data, $weekly_plan) {
        $result = $this->wpdb->insert(
            $this->plans_table,
            array(
                'user_id' => $user_id,
                'plan_week_start' => $this->get_week_start_date(),
                'profile_data' => json_encode($profile_data),
                'weekly_plan_data' => json_encode($weekly_plan),
                'shopping_list_data' => json_encode($weekly_plan['shopping_list']),
                'total_weekly_cost' => $weekly_plan['total_cost'],
                'avg_daily_carbs' => $weekly_plan['avg_daily_carbs'],
                'glucose_stability_score' => $weekly_plan['stability_score'],
                'subscription_tier' => $this->get_user_subscription_tier($user_id),
                'status' => 'active'
            ),
            array('%d', '%s', '%s', '%s', '%s', '%f', '%s', '%d', '%s', '%s')
        );
        
        if ($result) {
            return $this->wpdb->insert_id;
        }
        
        return false;
    }
    
    /**
     * Get weekly meal plan by ID
     */
    public function get_weekly_plan($plan_id) {
        $plan = $this->wpdb->get_row($this->wpdb->prepare(
            "SELECT * FROM {$this->plans_table} WHERE id = %d",
            $plan_id
        ), ARRAY_A);
        
        if ($plan) {
            $plan['profile_data'] = json_decode($plan['profile_data'], true);
            $plan['weekly_plan_data'] = json_decode($plan['weekly_plan_data'], true);
            $plan['shopping_list_data'] = json_decode($plan['shopping_list_data'], true);
        }
        
        return $plan;
    }
    
    /**
     * Get user's meal plans
     */
    public function get_user_plans($user_id, $limit = 10) {
        $plans = $this->wpdb->get_results($this->wpdb->prepare(
            "SELECT * FROM {$this->plans_table} 
             WHERE user_id = %d 
             ORDER BY created_at DESC 
             LIMIT %d",
            $user_id,
            $limit
        ), ARRAY_A);
        
        return $plans;
    }
    
    /**
     * Save or update user preferences
     */
    public function save_user_preferences($user_id, $preferences) {
        $existing = $this->wpdb->get_var($this->wpdb->prepare(
            "SELECT id FROM {$this->preferences_table} WHERE user_id = %d",
            $user_id
        ));
        
        $data = array(
            'user_id' => $user_id,
            'diabetes_type' => $preferences['diabetes_type'],
            'a1c_level' => $preferences['a1c'],
            'target_glucose_range' => $preferences['target_range'],
            'dietary_restrictions' => json_encode($preferences['restrictions']),
            'cuisine_preferences' => json_encode($preferences['cuisines']),
            'weekly_budget' => $preferences['budget'],
            'location' => $preferences['location'],
            'calorie_target' => $preferences['calories']
        );
        
        if ($existing) {
            return $this->wpdb->update(
                $this->preferences_table,
                $data,
                array('user_id' => $user_id),
                array('%d', '%s', '%f', '%s', '%s', '%s', '%s', '%s', '%s'),
                array('%d')
            );
        } else {
            return $this->wpdb->insert(
                $this->preferences_table,
                $data,
                array('%d', '%s', '%f', '%s', '%s', '%s', '%s', '%s', '%s')
            );
        }
    }
    
    /**
     * Track analytics event
     */
    public function track_event($event_type, $event_data, $user_id = null) {
        return $this->wpdb->insert(
            $this->analytics_table,
            array(
                'user_id' => $user_id,
                'event_type' => $event_type,
                'event_data' => json_encode($event_data),
                'session_id' => $this->get_session_id(),
                'ip_address' => $this->get_client_ip(),
                'user_agent' => $_SERVER['HTTP_USER_AGENT']
            ),
            array('%d', '%s', '%s', '%s', '%s', '%s')
        );
    }
    
    /**
     * Helper: Get week start date (Monday)
Retry
SV
Continue
Edit
php
   /**
     * Helper: Get week start date (Monday)
     */
    private function get_week_start_date() {
        $today = new DateTime();
        $day_of_week = $today->format('N'); // 1 (Monday) to 7 (Sunday)
        
        if ($day_of_week == 1) {
            return $today->format('Y-m-d');
        } else {
            $days_since_monday = $day_of_week - 1;
            $monday = $today->modify("-{$days_since_monday} days");
            return $monday->format('Y-m-d');
        }
    }
    
    /**
     * Helper: Get user subscription tier
     */
    private function get_user_subscription_tier($user_id) {
        if (!$user_id) {
            return 'free';
        }
        
        $subscription = $this->wpdb->get_var($this->wpdb->prepare(
            "SELECT plan_type FROM {$this->subscriptions_table} 
             WHERE user_id = %d AND status = 'active'",
            $user_id
        ));
        
        return $subscription ?: 'free';
    }
    
    /**
     * Helper: Get session ID
     */
    private function get_session_id() {
        if (!session_id()) {
            session_start();
        }
        return session_id();
    }
    
    /**
     * Helper: Get client IP address
     */
    private function get_client_ip() {
        $ip_keys = array('HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR');
        foreach ($ip_keys as $key) {
            if (isset($_SERVER[$key])) {
                return $_SERVER[$key];
            }
        }
        return '0.0.0.0';
    }
}
