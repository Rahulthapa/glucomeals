<?php
// Require Stripe PHP library (install via Composer or include manually)
// composer require stripe/stripe-php

use Stripe\Stripe;
use Stripe\Customer;
use Stripe\Checkout\Session;
use Stripe\Subscription;
use Stripe\Webhook;

class GlucoMeals_Stripe_Payment {
    
    private $stripe_secret_key;
    private $stripe_public_key;
    private $price_ids;
    
    public function __construct() {
        $this->stripe_secret_key = get_option('glucomeals_stripe_secret_key');
        $this->stripe_public_key = get_option('glucomeals_stripe_publishable_key');
        
        // Your Stripe Price IDs (create these in Stripe Dashboard)
        $this->price_ids = array(
            'premium_monthly' => 'price_premium_monthly_xxxxx', // Replace with actual Price ID
            'premium_annual' => 'price_premium_annual_xxxxx',
            'pro_monthly' => 'price_pro_monthly_xxxxx',
            'pro_annual' => 'price_pro_annual_xxxxx'
        );
        
        if ($this->stripe_secret_key) {
            Stripe::setApiKey($this->stripe_secret_key);
        }
    }
    
    /**
     * Create Stripe Checkout Session
     */
    public function create_checkout_session($user_id, $plan_type, $billing_period = 'monthly') {
        if (empty($this->stripe_secret_key)) {
            throw new Exception('Stripe not configured');
        }
        
        $user = get_userdata($user_id);
        if (!$user) {
            throw new Exception('Invalid user');
        }
        
        // Get or create Stripe customer
        $stripe_customer_id = $this->get_or_create_customer($user_id, $user->user_email);
        
        // Determine price ID
        $price_key = $plan_type . '_' . $billing_period;
        if (!isset($this->price_ids[$price_key])) {
            throw new Exception('Invalid plan type');
        }
        
        // Create checkout session
        $session = Session::create([
            'customer' => $stripe_customer_id,
            'payment_method_types' => ['card'],
            'line_items' => [[
                'price' => $this->price_ids[$price_key],
                'quantity' => 1,
            ]],
            'mode' => 'subscription',
            'success_url' => home_url('/meal-planner/?session_id={CHECKOUT_SESSION_ID}&success=true'),
            'cancel_url' => home_url('/pricing/?canceled=true'),
            'metadata' => [
                'user_id' => $user_id,
                'plan_type' => $plan_type,
                'billing_period' => $billing_period
            ],
            'subscription_data' => [
                'metadata' => [
                    'user_id' => $user_id,
                    'wordpress_site' => home_url()
                ]
            ]
        ]);
        
        return array(
            'session_id' => $session->id,
            'checkout_url' => $session->url
        );
    }
    
    /**
     * Get or create Stripe customer
     */
    private function get_or_create_customer($user_id, $email) {
        global $wpdb;
        
        // Check if customer already exists
        $customer_id = $wpdb->get_var($wpdb->prepare(
            "SELECT stripe_customer_id FROM {$wpdb->prefix}glucomeals_subscriptions WHERE user_id = %d",
            $user_id
        ));
        
        if ($customer_id) {
            return $customer_id;
        }
        
        // Create new customer
        $customer = Customer::create([
            'email' => $email,
            'metadata' => [
                'user_id' => $user_id,
                'wordpress_site' => home_url()
            ]
        ]);
        
        // Save customer ID
        $wpdb->insert(
            $wpdb->prefix . 'glucomeals_subscriptions',
            array(
                'user_id' => $user_id,
                'stripe_customer_id' => $customer->id,
                'status' => 'pending'
            ),
            array('%d', '%s', '%s')
        );
        
        return $customer->id;
    }
    
    /**
     * Handle Stripe webhooks
     */
    public function handle_webhook() {
        $payload = @file_get_contents('php://input');
        $sig_header = $_SERVER['HTTP_STRIPE_SIGNATURE'];
        $webhook_secret = get_option('glucomeals_stripe_webhook_secret');
        
        try {
            $event = Webhook::constructEvent($payload, $sig_header, $webhook_secret);
        } catch (\Exception $e) {
            http_response_code(400);
            exit();
        }
        
        // Handle different event types
        switch ($event->type) {
            case 'checkout.session.completed':
                $this->handle_checkout_completed($event->data->object);
                break;
                
            case 'customer.subscription.created':
            case 'customer.subscription.updated':
                $this->handle_subscription_updated($event->data->object);
                break;
                
            case 'customer.subscription.deleted':
                $this->handle_subscription_canceled($event->data->object);
                break;
                
            case 'invoice.payment_succeeded':
                $this->handle_payment_succeeded($event->data->object);
                break;
                
            case 'invoice.payment_failed':
                $this->handle_payment_failed($event->data->object);
                break;
        }
        
        http_response_code(200);
    }
    
    /**
     * Handle checkout completed
     */
    private function handle_checkout_completed($session) {
        global $wpdb;
        
        $user_id = $session->metadata->user_id;
        $subscription_id = $session->subscription;
        
        // Get subscription details
        $subscription = Subscription::retrieve($subscription_id);
        
        // Determine plan type
        $plan_type = $session->metadata->plan_type;
        
        // Update subscription record
        $wpdb->update(
            $wpdb->prefix . 'glucomeals_subscriptions',
            array(
                'stripe_subscription_id' => $subscription_id,
                'plan_type' => $plan_type,
                'status' => 'active',
                'current_period_start' => date('Y-m-d H:i:s', $subscription->current_period_start),
                'current_period_end' => date('Y-m-d H:i:s', $subscription->current_period_end)
            ),
            array('user_id' => $user_id),
            array('%s', '%s', '%s', '%s', '%s'),
            array('%d')
        );
        
        // Update user meta
        update_user_meta($user_id, 'glucomeals_subscription_status', $plan_type);
        update_user_meta($user_id, 'glucomeals_subscription_id', $subscription_id);
        
        // Send welcome email
        $this->send_welcome_email($user_id, $plan_type);
        
        // Track analytics
        $db_handler = new GlucoMeals_Database_Handler();
        $db_handler->track_event('subscription_started', array(
            'plan_type' => $plan_type,
            'subscription_id' => $subscription_id
        ), $user_id);
    }
    
    /**
     * Handle subscription updated
     */
    private function handle_subscription_updated($subscription) {
        global $wpdb;
        
        $user_id = $subscription->metadata->user_id;
        
        $status = $subscription->status;
        $plan_type = $this->get_plan_type_from_subscription($subscription);
        
        $wpdb->update(
            $wpdb->prefix . 'glucomeals_subscriptions',
            array(
                'plan_type' => $plan_type,
                'status' => $status,
                'current_period_start' => date('Y-m-d H:i:s', $subscription->current_period_start),
                'current_period_end' => date('Y-m-d H:i:s', $subscription->current_period_end)
            ),
            array('stripe_subscription_id' => $subscription->id),
            array('%s', '%s', '%s', '%s'),
            array('%s')
        );
        
        update_user_meta($user_id, 'glucomeals_subscription_status', $status);
    }
    
    /**
     * Handle subscription canceled
     */
    private function handle_subscription_canceled($subscription) {
        global $wpdb;
        
        $user_id = $subscription->metadata->user_id;
        
        $wpdb->update(
            $wpdb->prefix . 'glucomeals_subscriptions',
            array('status' => 'canceled'),
            array('stripe_subscription_id' => $subscription->id),
            array('%s'),
            array('%s')
        );
        
        update_user_meta($user_id, 'glucomeals_subscription_status', 'canceled');
        
        // Track analytics
        $db_handler = new GlucoMeals_Database_Handler();
        $db_handler->track_event('subscription_canceled', array(
            'subscription_id' => $subscription->id,
            'cancellation_reason' => $subscription->cancellation_details->reason ?? 'unknown'
        ), $user_id);
    }
    
    /**
     * Handle payment succeeded
     */
    private function handle_payment_succeeded($invoice) {
        // Log successful payment
        $db_handler = new GlucoMeals_Database_Handler();
        $db_handler->track_event('payment_succeeded', array(
            'invoice_id' => $invoice->id,
            'amount' => $invoice->amount_paid / 100,
            'currency' => $invoice->currency
        ), $invoice->customer);
    }
    
    /**
     * Handle payment failed
     */
    private function handle_payment_failed($invoice) {
        // Send payment failed email
        // Log failed payment
        $db_handler = new GlucoMeals_Database_Handler();
        $db_handler->track_event('payment_failed', array(
            'invoice_id' => $invoice->id,
            'amount' => $invoice->amount_due / 100
        ), $invoice->customer);
    }
    
    /**
     * Get plan type from subscription
     */
    private function get_plan_type_from_subscription($subscription) {
        $price_id = $subscription->items->data[0]->price->id;
        
        foreach ($this->price_ids as $key => $id) {
            if ($id === $price_id) {
                return explode('_', $key)[0]; // Returns 'premium' or 'pro'
            }
        }
        
        return 'free';
    }
    
    /**
     * Send welcome email
     */
    private function send_welcome_email($user_id, $plan_type) {
        $user = get_userdata($user_id);
        
        $subject = 'Welcome to GlucoMeals ' . ucfirst($plan_type) . '!';
        $message = "Hi {$user->display_name},\n\n";
        $message .= "Welcome to GlucoMeals {$plan_type}! Your subscription is now active.\n\n";
        $message .= "Get started: " . home_url('/meal-planner') . "\n\n";
        $message .= "Questions? Reply to this email anytime.\n\n";
        $message .= "The GlucoMeals Team";
        
        wp_mail($user->user_email, $subject, $message);
    }
    
    /**
     * Cancel subscription
     */
    public function cancel_subscription($user_id) {
        global $wpdb;
        
        $subscription_id = $wpdb->get_var($wpdb->prepare(
            "SELECT stripe_subscription_id FROM {$wpdb->prefix}glucomeals_subscriptions WHERE user_id = %d",
            $user_id
        ));
        
        if ($subscription_id) {
            $subscription = Subscription::retrieve($subscription_id);
            $subscription->cancel();
            
            return true;
        }
        
        return false;
    }
}
