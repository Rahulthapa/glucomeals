<?php
/**
 * GlucoMeals Weekly Meal Planner Widget Template
 *
 * This template is loaded via the [glucomeals_planner] shortcode
 */
 
// Prevent direct access
if (!defined('ABSPATH')) {
	exit;
}
 
$current_user = wp_get_current_user();
$is_logged_in = is_user_logged_in();
$user_subscription = get_user_meta($current_user->ID, 'glucomeals_subscription_status', true);
$subscription_tier = $user_subscription ?: 'free';
?>
 
<div id="glucomeals-planner-widget" x-data="glucoMealsApp()" x-cloak>
	
	<!-- Header Section -->
	<div class="glucomeals-header">
    	<div class="glucomeals-gradient-banner">
        	<h1 class="glucomeals-main-title">GlucoMeals</h1>
        	<p class="glucomeals-subtitle">AI-Powered Weekly Meal Planning for Diabetes Control</p>
        	<p class="glucomeals-tagline">Get your personalized 7-day meal plan in 30 seconds. Shop once, eat smart all week, control your glucose.</p>
    	</div>
	</div>
 
	<!-- Progress Indicator -->
	<div class="glucomeals-progress-wrapper">
    	<div class="glucomeals-progress-steps">
        	<template x-for="(stepName, index) in ['Profile', 'Weekly Plan', 'Shopping']" :key="index">
            	<div class="glucomeals-progress-step-container">
                	<div
                        class="glucomeals-progress-circle"
                        :class="{
                            'active': currentStep === index + 1,
                            'completed': currentStep > index + 1,
                            'pending': currentStep < index + 1
                        }"
                        x-text="index + 1">
                	</div>
                	<span class="glucomeals-step-label" x-text="stepName"></span>
                	<div
                        x-show="index < 2"
                        class="glucomeals-progress-line"
                        :class="{'completed': currentStep > index + 1}">
                	</div>
            	</div>
        	</template>
    	</div>
	</div>
 
	<!-- Step 1: Profile Collection -->
	<div x-show="currentStep === 1" x-transition class="glucomeals-step glucomeals-step-1">
    	<div class="glucomeals-card">
        	<div class="glucomeals-card-header">
            	<h2>Create Your Weekly Meal Plan</h2>
            	<p>Tell us about your goals and we'll generate 7 days of perfect meals</p>
        	</div>
 
        	<div class="glucomeals-card-body">
            	<div class="glucomeals-form-grid">
                	<!-- Left Column -->
                	<div class="glucomeals-form-column">
                       
                        <!-- Diabetes Type -->
                        <div class="glucomeals-form-group">
                            <label class="glucomeals-label">
                            	<span class="glucomeals-icon">🩺</span>
                            	Diabetes Type
                            </label>
                            <select x-model="profile.diabetesType" class="glucomeals-select" required>
                            	<option value="">Select your diabetes type</option>
                            	<option value="type1">Type 1 Diabetes</option>
                            	<option value="type2">Type 2 Diabetes</option>
                            	<option value="prediabetes">Pre-diabetes</option>
                            	<option value="gestational">Gestational Diabetes</option>
                            </select>
                        </div>
 
                        <!-- A1C and Target Range -->
                        <div class="glucomeals-form-row">
                            <div class="glucomeals-form-group">
                            	<label class="glucomeals-label">
         	                       <span as class="glucomeals-icon">📊</span>
                                	Recent A1C (%)
                            	</label>
                            	<input
                                	type="number"
     	                           x-model="profile.a1c"
                                	step="0.1"
                                	placeholder="e.g., 7.2"
                                	class="glucomeals-input"
                            	>
                            </div>
                            <div class="glucomeals-form-group">
                            	<label class="glucomeals-label">
                                	<span class="glucomeals-icon">🎯</span>
              	                  Target Range
                            	</label>
                            	<select x-model="profile.targetRange" class="glucomeals-select">
                                	<option value="">Select</option>
                                	<option value="tight">80-130 mg/dL</option>
                                	<option value="standard">80-180 mg/dL</option>
                                	<option value="relaxed">100-200 mg/dL</option>
                            	</select>
                            </div>
                        </div>
 
                        <!-- Budget -->
                        <div class="glucomeals-form-group">
                            <label class="glucomeals-label">
         	                   <span class="glucomeals-icon">💰</span>
                            	Weekly Food Budget
                            </label>
                            <select x-model="profile.budget" class="glucomeals-select" required>
       	                     <option value="">Select budget range</option>
                            	<option value="50-75">$50-75 per week</option>
                            	<option value="75-100">$75-100 per week</option>
                                <option value="100-150">$100-150 per week</option>
                            	<option value="150-200">$150-200 per week</option>
                            	<option value="200+">$200+ per week</option>
                            </select>
                        </div>
 
                        <!-- Location -->
                        <div class="glucomeals-form-group">
                            <label class="glucomeals-label">
                            	<span class="glucomeals-icon">📍</span>
                            	Your Location
                            </label>
                            <input
                            	type="text"
                            	x-model="profile.location"
                                placeholder="e.g., Houston, TX"
                            	class="glucomeals-input"
                            	required
                            >
                            <small class="glucomeals-help-text">For local grocery pricing optimization</small>
                        </div>
                	</div>
 
                	<!-- Right Column -->
                	<div class="glucomeals-form-column">
                       
                        <!-- Cuisine Preferences -->
                        <div class="glucomeals-form-group">
                            <label class="glucomeals-label">
                            	<span class="glucomeals-icon">🍽️</span>
                            	Cuisine Preferences (select all you like)
                            </label>
                            <div class="glucomeals-checkbox-grid">
                            	<template x-for="cuisine in cuisineOptions" :key="cuisine">
                                	<label class="glucomeals-checkbox-item">
                                    	<input
                                        	type="checkbox"
                                        	:value="cuisine"
                                        	x-model="profile.cuisines"
                                        	class="glucomeals-checkbox"
                                    	>
                                    	<span x-text="cuisine"></span>
                                	</label>
                            	</template>
                            </div>
                        </div>
 
                        <!-- Dietary Restrictions -->
                        <div class="glucomeals-form-group">
                            <label class="glucomeals-label">
                            	<span class="glucomeals-icon">🚫</span>
                            	Dietary Restrictions
                            </label>
                            <div class="glucomeals-checkbox-grid">
                            	<template x-for="restriction in restrictionOptions" :key="restriction">
                                	<label class="glucomeals-checkbox-item">
                                    	<input
                                        	type="checkbox"
                                        	:value="restriction"
                                        	x-model="profile.restrictions"
                                        	class="glucomeals-checkbox"
                                    	>
                                    	<span x-text="restriction"></span>
                                	</label>
                            	</template>
                            </div>
                        </div>
 
                        <!-- Calorie Target -->
                        <div class="glucomeals-form-group">
                            <label class="glucomeals-label">
                            	<span class="glucomeals-icon">🔥</span>
                            	Daily Calorie Target
                            </label>
                            <select x-model="profile.calories" class="glucomeals-select">
                            	<option value="">Select calorie target</option>
                            	<option value="1200-1400">1200-1400 calories</option>
                            	<option value="1400-1600">1400-1600 calories</option>
                            	<option value="1600-1800">1600-1800 calories</option>
                            	<option value="1800-2000">1800-2000 calories</option>
                            	<option value="2000+">2000+ calories</option>
                            </select>
                        </div>
                	</div>
            	</div>
 
            	<!-- Submit Button -->
            	<div class="glucomeals-form-actions">
                	<button
                        @click="generateWeeklyPlan()"
                        :disabled="!canProceed || isGenerating"
                        class="glucomeals-btn glucomeals-btn-primary glucomeals-btn-large"
                        :class="{'glucomeals-btn-disabled': !canProceed || isGenerating}"
                	>
                        <span x-show="!isGenerating">🚀 Generate My 7-Day Meal Plan</span>
                        <span x-show="isGenerating">
                            <span class="glucomeals-spinner"></span>
                            Generating...
                        </span>
                	</button>
                	<p class="glucomeals-help-text" x-show="!isGenerating">Takes about 30 seconds</p>
            	</div>
        	</div>
    	</div>
 
    	<!-- Free Tier Notice -->
    	<?php if ($subscription_tier === 'free' && $is_logged_in): ?>
    	<div class="glucomeals-info-box glucomeals-info-warning">
        	<p><strong>Free Plan:</strong> You can generate 1 meal plan per month.
        	<a href="<?php echo home_url('/pricing'); ?>">Upgrade to Premium</a> for unlimited plans!</p>
    	</div>
    	<?php endif; ?>
 
    	<!-- Login Prompt for Non-Logged-In Users -->
    	<?php if (!$is_logged_in): ?>
    	<div class="glucomeals-info-box glucomeals-info-info">
        	<p><strong>Want to save your meal plans?</strong>
        	<a href="<?php echo wp_login_url(get_permalink()); ?>">Log in</a> or
        	<a href="<?php echo wp_registration_url(); ?>">Create a free account</a></p>
    	</div>
    	<?php endif; ?>
	</div>
 
	<!-- Step 2: Loading & Weekly Plan Display -->
	<div x-show="currentStep === 2" x-transition class="glucomeals-step glucomeals-step-2">
    	
    	<!-- Loading State -->
    	<div x-show="isLoading" class="glucomeals-loading-container">
        	<div class="glucomeals-loading-spinner"></div>
        	<h3 class="glucomeals-loading-title">AI is crafting your perfect week...</h3>
        	<div class="glucomeals-loading-steps">
            	<p class="glucomeals-loading-step" :class="{'active': loadingStep >= 1}">✓ Analyzing your glucose targets</p>
            	<p class="glucomeals-loading-step" :class="{'active': loadingStep >= 2}">✓ Optimizing 21 meals for the week</p>
            	<p class="glucomeals-loading-step" :class="{'active': loadingStep >= 3}">✓ Balancing nutrition and budget</p>
            	<p class="glucomeals-loading-step" :class="{'active': loadingStep >= 4}">✓ Finding local grocery deals</p>
        	</div>
    	</div>
 
    	<!-- Weekly Plan Display -->
    	<div x-show="!isLoading && weeklyPlan" class="glucomeals-weekly-plan">
        	
        	<!-- Weekly Summary Header -->
        	<div class="glucomeals-weekly-summary">
            	<h2>Your Weekly Meal Plan</h2>
            	<p>7 days of diabetes-friendly meals, optimized for your goals</p>
            	
            	<div class="glucomeals-metrics-grid">
                	<div class="glucomeals-metric-card">
                        <div class="glucomeals-metric-value" x-text="weeklyPlan?.weekly_summary?.avg_daily_carbs || '85g'"></div>
                        <div class="glucomeals-metric-label">Avg Daily Carbs</div>
                	</div>
                	<div class="glucomeals-metric-card">
                        <div class="glucomeals-metric-value" x-text="'$' + (weeklyPlan?.weekly_summary?.total_cost || '98')"></div>
                        <div class="glucomeals-metric-label">Weekly Cost</div>
                	</div>
                	<div class="glucomeals-metric-card">
                        <div class="glucomeals-metric-value" x-text="(weeklyPlan?.weekly_summary?.stability_score || '92') + '%'"></div>
                        <div class="glucomeals-metric-label">Glucose Stability</div>
                	</div>
                	<div class="glucomeals-metric-card">
                        <div class="glucomeals-metric-value" x-text="weeklyPlan?.weekly_summary?.avg_daily_fiber || '28g'"></div>
                        <div class="glucomeals-metric-label">Avg Daily Fiber</div>
                	</div>
            	</div>
        	</div>
 
        	<!-- Day Selector Tabs -->
        	<div class="glucomeals-day-selector">
            	<template x-for="(day, index) in dayNames" :key="index">
                	<button
                        @click="selectedDay = index"
                        class="glucomeals-day-tab"
                        :class="{'active': selectedDay === index}"
                	>
      	              <span class="glucomeals-day-name" x-text="day"></span>
                        <span class="glucomeals-day-number" x-text="'Day ' + (index + 1)"></span>
                	</button>
            	</template>
        	</div>
 
      	  <!-- Daily Meals -->
        	<div class="glucomeals-daily-meals">
            	<h3 class="glucomeals-daily-title" x-text="dayNames[selectedDay] + ' Meals'"></h3>
            	
            	<template x-if="weeklyPlan && weeklyPlan.days && weeklyPlan.days[selectedDay]">
                	<div>
                        <template x-for="meal in weeklyPlan.days[selectedDay].meals" :key="meal.name">
                            <div class="glucomeals-meal-card" :class="'meal-' + meal.meal_type">
                            	<div class="glucomeals-meal-header">
                                	<div>
                                    	<span class="glucomeals-meal-badge" x-text="meal.meal_type.toUpperCase()"></span>
                                    	<h4 class="glucomeals-meal-name" x-text="meal.name"></h4>
                                	</div>
                                	<div class="glucomeals-meal-cost">
                                    	<div class="glucomeals-cost-value" x-text="'$' + meal.cost"></div>
                                    	<div class="glucomeals-glucose-impact" x-text="'Impact: ' + meal.glucose_impact"></div>
                                	</div>
                                </div>
                            	
                            	<div class="glucomeals-meal-nutrition">
                                	<div class="glucomeals-nutrition-item">
                                    	<span class="glucomeals-nutrition-value" x-text="meal.nutrition.carbs"></span>
                                    	<span class="glucomeals-nutrition-label">Carbs</span>
                                	</div>
                                	<div class="glucomeals-nutrition-item">
                                    	<span class="glucomeals-nutrition-value" x-text="meal.nutrition.protein"></span>
                                    	<span class="glucomeals-nutrition-label">Protein</span>
                                	</div>
                                	<div class="glucomeals-nutrition-item">
                                    	<span class="glucomeals-nutrition-value" x-text="meal.nutrition.fiber"></span>
                                    	<span class="glucomeals-nutrition-label">Fiber</span>
                                	</div>
                                	<div class="glucomeals-nutrition-item">
                                    	<span class="glucomeals-nutrition-value" x-text="meal.nutrition.calories"></span>
                                    	<span class="glucomeals-nutrition-label">Calories</span>
                                	</div>
                                	<div class="glucomeals-nutrition-item">
                                    	<span class="glucomeals-nutrition-value" x-text="meal.time"></span>
                                    	<span class="glucomeals-nutrition-label">Suggested</span>
                                	</div>
                            	</div>
                            	
                            	<div class="glucomeals-meal-details">
                                	<p class="glucomeals-ingredients">
                	                    <strong>Ingredients:</strong>
                                    	<span x-text="meal.ingredients.join(', ')"></span>
                                	</p>
                            	</div>
                            	
                            	<button class="glucomeals-btn glucomeals-btn-secondary glucomeals-btn-small">
                                	📖 View Full Recipe
                            	</button>
                            </div>
                        </template>
                	</div>
            	</template>
        	</div>
 
        	<!-- AI Insights -->
        	<div class="glucomeals-insights-box">
            	<h3 class="glucomeals-insights-title">
                	<span class="glucomeals-icon">⚡</span>
                    Weekly Insights from AI
            	</h3>
            	<div class="glucomeals-insights-list">
                	<template x-if="weeklyPlan && weeklyPlan.ai_insights">
                        <template x-for="insight in weeklyPlan.ai_insights" :key="insight">
                            <div class="glucomeals-insight-item">
                            	<span class="glucomeals-insight-check">✓</span>
                            	<p x-text="insight"></p>
                            </div>
                        </template>
                	</template>
            	</div>
        	</div>
 
        	<!-- Action Buttons -->
        	<div class="glucomeals-actions-grid">
            	<button @click="currentStep = 3" class="glucomeals-btn glucomeals-btn-primary">
                	🛒 View Shopping List
            	</button>
            	<button @click="downloadPDF()" class="glucomeals-btn glucomeals-btn-secondary">
                	📥 Download PDF
            	</button>
            	<button @click="currentStep = 1" class="glucomeals-btn glucomeals-btn-secondary">
                	✏️ Modify Plan
            	</button>
        	</div>
    	</div>
	</div>
 
	<!-- Step 3: Shopping List -->
	<div x-show="currentStep === 3" x-transition class="glucomeals-step glucomeals-step-3">
    	<div class="glucomeals-card">
        	<div class="glucomeals-card-header">
            	<h2>Smart Shopping List</h2>
            	<p>Optimized for your location with price comparisons</p>
        	</div>
 
        	<div class="glucomeals-card-body">
            	<!-- Cost Summary -->
            	<div class="glucomeals-cost-summary">
                	<div class="glucomeals-cost-card glucomeals-cost-total">
                        <div class="glucomeals-cost-amount" x-text="'$' + (weeklyPlan?.shopping_list?.total_cost || '97.50')"></div>
                        <div class="glucomeals-cost-label">Total Weekly Cost</div>
                        <small>Best prices selected</small>
                	</div>
                	<div class="glucomeals-cost-card">
                        <div class="glucomeals-cost-amount" x-text="'$' + ((weeklyPlan?.shopping_list?.total_cost || 97.50) / 7).toFixed(2)"></div>
                        <div class="glucomeals-cost-label">Daily Average</div>
                        <small>Within your budget</small>
                	</div>
                	<div class="glucomeals-cost-card glucomeals-cost-savings">
                        <div class="glucomeals-cost-amount">$22</div>
                        <div class="glucomeals-cost-label">You Save</div>
                        <small>vs. regular prices</small>
                	</div>
            	</div>
 
            	<!-- Shopping by Category -->
            	<div class="glucomeals-shopping-categories">
                	<h3>📋 Complete Shopping List</h3>
                	
                	<template x-if="weeklyPlan && weeklyPlan.shopping_list">
                        <template x-for="category in weeklyPlan.shopping_list.by_category" :key="category.category">
                            <div class="glucomeals-shopping-category">
                            	<h4 x-text="category.category"></h4>
                            	<div class="glucomeals-shopping-items">
                                	<template x-for="item in category.items" :key="item.name">
                                    	<div class="glucomeals-shopping-item">
                                        	<div class="glucomeals-item-checkbox">
                                                <input type="checkbox" class="glucomeals-checkbox">
                                        	</div>
                                        	<div class="glucomeals-item-details">
                                                <span class="glucomeals-item-name" x-text="item.name"></span>
                                                <span class="glucomeals-item-store" x-text="item.store"></span>
   	                                     </div>
                                        	<div class="glucomeals-item-price" x-text="'$' + item.cost"></div>
                                    	</div>
                                	</template>
                            	</div>
                            </div>
                        </template>
                	</template>
            	</div>
 
            	<!-- Meal Prep Schedule -->
            	<div class="glucomeals-prep-schedule">
                	<h3>⏰ Sunday Meal Prep Schedule (2 hours)</h3>
                	<template x-if="weeklyPlan && weeklyPlan.meal_prep_schedule">
                        <template x-for="(task, index) in weeklyPlan.meal_prep_schedule" :key="index">
                            <div class="glucomeals-prep-task">
                            	<div class="glucomeals-prep-number" x-text="index + 1"></div>
                            	<div class="glucomeals-prep-content">
                                	<div class="glucomeals-prep-time">
                                    	<span x-text="task.time"></span> -
                                    	<span x-text="task.task"></span>
                                    	(<span x-text="task.duration"></span> min)
                                	</div>
                                	<p class="glucomeals-prep-details" x-text="task.details"></p>
                            	</div>
                            </div>
                        </template>
                	</template>
            	</div>
 
            	<!-- Medicare Info -->
            	<div class="glucomeals-medicare-box">
                	<h3>💰 Medicare & Insurance Coverage</h3>
                	<div class="glucomeals-medicare-grid">
                        <div>
                            <h4>Medicare Covers Your Diabetes Education</h4>
                            <ul>
                            	<li>✓ Up to 10 hours initial diabetes training</li>
                            	<li>✓ 2 hours annual follow-up sessions</li>
                            	<li>✓ Nutrition counseling with dietitian</li>
                            	<li>✓ Value: $500+ per year covered</li>
                            </ul>
                        </div>
                        <div>
                            <h4>How GlucoMeals Helps</h4>
                            <ul>
                           	 <li>✓ Track meal adherence for provider</li>
                            	<li>✓ Print weekly reports for appointments</li>
                            	<li>✓ Document glucose improvements</li>
                            	<li>✓ Qualify for reimbursement programs</li>
                            </ul>
                        </div>
                	</div>
                	<button class="glucomeals-btn glucomeals-btn-secondary">
                        Learn About Medicare Coverage →
                	</button>
            	</div>
 
            	<!-- Action Buttons -->
            	<div class="glucomeals-actions-grid">
                	<button @click="exportShoppingList('phone')" class="glucomeals-btn glucomeals-btn-primary">
                        📱 Send to Phone
                	</button>
                	<button @click="exportShoppingList('email')" class="glucomeals-btn glucomeals-btn-secondary">
                        ✉️ Email List
                	</button>
                	<button @click="window.print()" class="glucomeals-btn glucomeals-btn-secondary">
                        🖨️ Print List
                	</button>
            	</div>
        	</div>
  	  </div>
 
    	<!-- Final CTA -->
    	<div class="glucomeals-final-cta">
        	<h2>Ready to Transform Your Diabetes Management?</h2>
        	<p>Get unlimited weekly meal plans, glucose tracking, and expert support</p>
        	
        	<div class="glucomeals-pricing-grid">
            	<div class="glucomeals-pricing-card">
                	<div class="glucomeals-pricing-tier">Free</div>
                	<div class="glucomeals-pricing-price">$0</div>
                	<div class="glucomeals-pricing-period">1 meal plan/month</div>
                	<button class="glucomeals-btn glucomeals-btn-secondary" onclick="window.location.href='<?php echo wp_registration_url(); ?>'">
                        Start Free
                	</button>
            	</div>
            	<div class="glucomeals-pricing-card glucomeals-pricing-popular">
                	<div class="glucomeals-pricing-badge">MOST POPULAR</div>
                	<div class="glucomeals-pricing-tier">Premium</div>
                	<div class="glucomeals-pricing-price">$19.99</div>
                	<div class="glucomeals-pricing-period">per month</div>
                	<button class="glucomeals-btn glucomeals-btn-primary" @click="startCheckout('premium', 'monthly')">
                        Start Premium
                	</button>
            	</div>
            	<div class="glucomeals-pricing-card">
                	<div class="glucomeals-pricing-tier">Pro</div>
                	<div class="glucomeals-pricing-price">$39.99</div>
                	<div class="glucomeals-pricing-period">per month</div>
                	<button class="glucomeals-btn glucomeals-btn-secondary" @click="startCheckout('pro', 'monthly')">
                        Start Pro
                	</button>
            	</div>
        	</div>
 
        	<p class="glucomeals-guarantee">
            	First 100 users get lifetime 25% discount • Cancel anytime • 30-day money-back guarantee
        	</p>
    	</div>
	</div>
 
</div>
 
<!-- Hidden data for JavaScript -->
<script>
	window.glucoMealsData = {
    	ajaxUrl: '<?php echo admin_url('admin-ajax.php'); ?>',
    	nonce: '<?php echo wp_create_nonce('glucomeals_nonce'); ?>',
    	userId: <?php echo get_current_user_id(); ?>,
    	isLoggedIn: <?php echo $is_logged_in ? 'true' : 'false'; ?>,
    	subscriptionTier: '<?php echo esc_js($subscription_tier); ?>',
    	siteUrl: '<?php echo home_url(); ?>'
	};
</script>
