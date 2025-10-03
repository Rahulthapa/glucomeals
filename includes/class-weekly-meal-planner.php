<?php
if (!defined('ABSPATH')) {
    exit;
}

class GlucoMeals_Weekly_Meal_Planner {

    /**
     * Generate weekly meal plan using Claude AI integration
     */
    public function generate_plan($profile_data) {
        $ai = new GlucoMeals_Claude_AI();
        $weekly_plan = $ai->generate_weekly_meal_plan($profile_data);
        return $weekly_plan;
    }
    
    /**
     * Process weekly plan further if needed (e.g., validation, enrichment)
     */
    public function process_plan($plan) {
        // For now, pass through as is. Add any post-processing here.
        return $plan;
    }

    /**
     * Retrieve saved plan by plan ID using Database Handler
     */
    public function get_plan_by_id($plan_id) {
        $db = new GlucoMeals_Database_Handler();
        return $db->get_weekly_plan($plan_id);
    }
}
