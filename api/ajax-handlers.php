<?php
/**
 * Additional AJAX handlers for GlucoMeals
 */

/**
 * Export shopping list to email/phone
 */
add_action('wp_ajax_export_shopping_list', 'glucomeals_export_shopping_list');
function glucomeals_export_shopping_list() {
    check_ajax_referer('glucomeals_nonce', 'nonce');
    
    $plan_id = intval($_POST['plan_id']);
    $export_type = sanitize_text_field($_POST['export_type']); // 'email' or 'sms'
    
    $db_handler = new GlucoMeals_Database_Handler();
    $plan = $db_handler->get_weekly_plan($plan_id);
    
    if (!$plan) {
        wp_send_json_error(array('message' => 'Plan not found'));
    }
    
    if ($export_type === 'email') {
        $user = wp_get_current_user();
        $subject = 'Your GlucoMeals Shopping List';
        $message = glucomeals_format_shopping_list_email($plan['shopping_list_data']);
        
        wp_mail($user->user_email, $subject, $message);
        wp_send_json_success(array('message' => 'Shopping list sent to your email!'));
    }
    
    wp_send_json_success();
}

/**
 * Create Stripe checkout session
 */
add_action('wp_ajax_create_checkout_session', 'glucomeals_create_checkout_session');
function glucomeals_create_checkout_session() {
    check_ajax_referer('glucomeals_nonce', 'nonce');
    
    $user_id = get_current_user_id();
    if (!$user_id) {
        wp_send_json_error(array('message' => 'Please log in first'));
    }
    
    $plan_type = sanitize_text_field($_POST['plan_type']); // 'premium' or 'pro'
    $billing_period = sanitize_text_field($_POST['billing_period']); // 'monthly' or 'annual'
    
    try {
        $stripe_handler = new GlucoMeals_Stripe_Payment();
        $session = $stripe_handler->create_checkout_session($user_id, $plan_type, $billing_period);
        
        wp_send_json_success($session);
    } catch (Exception $e) {
        wp_send_json_error(array('message' => $e->getMessage()));
    }
}

/**
 * Format shopping list for email
 */
function glucomeals_format_shopping_list_email($shopping_data) {
    $html = "<h2>Your Weekly Shopping List</h2>";
    $html .= "<p><strong>Total Cost: $" . number_format($shopping_data['total_cost'], 2) . "</strong></p>";
    
    foreach ($shopping_data['by_category'] as $category) {
        $html .= "<h3>{$category['category']}</h3>";
        $html .= "<ul>";
        foreach ($category['items'] as $item) {
            $html .= "<li>{$item['name']} - \${$item['cost']} at {$item['store']}</li>";
        }
        $html .= "</ul>";
    }
    
    return $html;
}
