<?php
if (!defined('ABSPATH')) {
    exit;
}

class GlucoMeals_Claude_AI {
    
    private $api_url = 'https://api.anthropic.com/v1/messages';
    private $api_key;
    private $model = 'claude-sonnet-4-20250514';
    
    public function __construct() {
        $this->api_key = get_option('glucomeals_claude_api_key');
    }
    
    /**
     * Generate weekly meal plan
     */
    public function generate_weekly_meal_plan($profile_data) {
        if (empty($this->api_key)) {
            throw new Exception('Claude API key not configured');
        }
        
        $prompt = $this->build_weekly_meal_plan_prompt($profile_data);
        
        $response = wp_remote_post($this->api_url, array(
            'headers' => array(
                'Content-Type' => 'application/json',
                'x-api-key' => $this->api_key,
                'anthropic-version' => '2023-06-01'
            ),
            'body' => json_encode(array(
                'model' => $this->model,
                'max_tokens' => 4000,
                'temperature' => 0.7,
                'messages' => array(
                    array(
                        'role' => 'user',
                        'content' => $prompt
                    )
                )
            )),
            'timeout' => 60
        ));
        
        if (is_wp_error($response)) {
            throw new Exception('AI API request failed: ' . $response->get_error_message());
        }
        
        $status_code = wp_remote_retrieve_response_code($response);
        if ($status_code !== 200) {
            throw new Exception('AI API returned error: ' . $status_code);
        }
        
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);
        
        if (empty($data['content'][0]['text'])) {
            throw new Exception('Invalid AI response format');
        }
        
        return $this->parse_meal_plan_response($data['content'][0]['text']);
    }
    
    /**
     * Build comprehensive weekly meal plan prompt
     */
    private function build_weekly_meal_plan_prompt($profile) {
        $restrictions_text = !empty($profile['restrictions']) 
            ? implode(', ', $profile['restrictions']) 
            : 'None';
        
        $cuisines_text = !empty($profile['cuisines']) 
            ? implode(', ', $profile['cuisines']) 
            : 'All cuisines';
        
        $json_example = <<<'JSON'
{
  "weekly_summary": {
    "total_cost": 95.50,
    "avg_daily_carbs": "85g",
    "avg_daily_fiber": "28g",
    "avg_daily_protein": "75g",
    "avg_daily_calories": 1450,
    "stability_score": 92
  },
  "days": [
    {
      "day": "Monday",
      "date": "2025-10-06",
      "daily_totals": {
        "carbs": "85g",
        "protein": "75g",
        "fiber": "28g",
        "calories": 1450,
        "cost": 13.50
      },
      "meals": [
        {
          "meal_type": "breakfast",
          "name": "Greek Yogurt Power Bowl",
          "time": "7:30 AM",
          "ingredients": [
            "Greek yogurt (1 cup)",
            "Blueberries (1/2 cup)",
            "Almonds (1 oz)",
            "Chia seeds (1 tbsp)"
          ],
          "nutrition": {
            "carbs": "25g",
            "protein": "20g",
            "fiber": "8g",
            "calories": 280
          },
          "glucose_impact": "+35 mg/dL",
          "cost": 3.50,
          "prep_time": "5 minutes",
          "instructions": "Mix yogurt with berries, top with nuts and chia seeds"
        }
      ]
    }
  ],
  "shopping_list": {
    "total_cost": 95.50,
    "by_category": [
      {
        "category": "Proteins & Dairy",
        "items": [
          {
            "name": "Greek Yogurt (32 oz)",
            "quantity": "1",
            "cost": 5.99,
            "store": "Walmart",
            "alternate_stores": [
              {"store": "Target", "cost": 6.49}
            ]
          }
        ]
      }
    ]
  },
  "meal_prep_schedule": [
    {
      "time": "9:00 AM",
      "duration": 45,
      "task": "Cook Proteins",
      "details": "Grill 4 lbs chicken breast, bake 6 salmon portions"
    }
  ],
  "ai_insights": [
    "Your meal plan maintains consistent carb distribution to minimize glucose spikes",
    "High fiber content will support your A1C improvement goal",
    "Shopping at Costco for proteins will save you $12 this week"
  ]
}
JSON;

        $prompt = <<<EOD
You are an expert diabetes nutritionist and meal planning specialist. Create a complete 7-day weekly meal plan for a patient with the following profile:

**Patient Profile:**
- Diabetes Type: {$profile['diabetes_type']}
- Current A1C: {$profile['a1c']}%
- Target Glucose Range: {$profile['target_range']} mg/dL
- Weekly Food Budget: {$profile['budget']}
- Location: {$profile['location']} (for local pricing)
- Dietary Restrictions: {$restrictions_text}
- Cuisine Preferences: {$cuisines_text}
- Daily Calorie Target: {$profile['calories']}

**Requirements for the Weekly Meal Plan:**

1. **Structure:** Provide exactly 7 days (Monday-Sunday), with 3 meals per day (21 total meals)
2. **Nutrition Focus:**
   - Keep daily carbs consistent (80-90g per day)
   - High fiber (25-30g per day)
   - Lean protein with each meal
   - Healthy fats (omega-3 focus)

3. **Glucose Control:**
   - Estimate glucose impact for each meal (+20 to +50 mg/dL range)
   - Balance carbs throughout the day
   - Avoid high-glycemic index foods

4. **Budget Optimization:**
   - Stay within specified weekly budget
   - Suggest ingredient overlap (buy once, use multiple times)
   - Indicate which stores have best prices in {$profile['location']}

5. **Shopping List:**
   - Consolidated weekly shopping list
   - Organized by category (proteins, vegetables, grains, etc.)
   - Include estimated costs per item
   - Suggest which store to buy each item from

6. **Meal Prep:**
   - Include Sunday meal prep instructions
   - Batch cooking suggestions
   - Storage tips

**Output Format (CRITICAL - Must be valid JSON):**

Return ONLY a JSON object with this exact structure:

$json_example
EOD;

        return $prompt;
    }
    
    /**
     * Parse meal plan AI response (override this method for your needs)
     */
    private function parse_meal_plan_response($response_text) {
        $decoded = json_decode($response_text, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception('Failed to parse AI response JSON: ' . json_last_error_msg());
        }
        return $decoded;
    }
}
