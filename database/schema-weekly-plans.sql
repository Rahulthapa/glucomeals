CREATE TABLE IF NOT EXISTS `{$wpdb->prefix}glucomeals_weekly_plans` (
    `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` bigint(20) UNSIGNED NOT NULL DEFAULT 0,
    `plan_week_start` date NOT NULL,
    `profile_data` longtext NOT NULL,
    `weekly_plan_data` longtext NOT NULL,
    `shopping_list_data` longtext NOT NULL,
    `total_weekly_cost` decimal(10,2) DEFAULT NULL,
    `avg_daily_carbs` varchar(20) DEFAULT NULL,
    `glucose_stability_score` int(3) DEFAULT NULL,
    `subscription_tier` varchar(20) DEFAULT 'free',
    `status` varchar(20) DEFAULT 'active',
    `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
    `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `user_id` (`user_id`),
    KEY `plan_week_start` (`plan_week_start`),
    KEY `created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- User preferences table
CREATE TABLE IF NOT EXISTS `{$wpdb->prefix}glucomeals_user_preferences` (
    `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` bigint(20) UNSIGNED NOT NULL,
    `diabetes_type` varchar(50) DEFAULT NULL,
    `a1c_level` decimal(3,1) DEFAULT NULL,
    `target_glucose_range` varchar(50) DEFAULT NULL,
    `dietary_restrictions` longtext DEFAULT NULL,
    `cuisine_preferences` longtext DEFAULT NULL,
    `weekly_budget` varchar(50) DEFAULT NULL,
    `location` varchar(255) DEFAULT NULL,
    `calorie_target` varchar(50) DEFAULT NULL,
    `last_updated` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- User subscriptions table
CREATE TABLE IF NOT EXISTS `{$wpdb->prefix}glucomeals_subscriptions` (
    `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` bigint(20) UNSIGNED NOT NULL,
    `stripe_customer_id` varchar(100) DEFAULT NULL,
    `stripe_subscription_id` varchar(100) DEFAULT NULL,
    `plan_type` varchar(20) DEFAULT 'free',
    `status` varchar(20) DEFAULT 'active',
    `current_period_start` datetime DEFAULT NULL,
    `current_period_end` datetime DEFAULT NULL,
    `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
    `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `user_id` (`user_id`),
    KEY `stripe_customer_id` (`stripe_customer_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Analytics events table
CREATE TABLE IF NOT EXISTS `{$wpdb->prefix}glucomeals_analytics` (
    `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` bigint(20) UNSIGNED DEFAULT NULL,
    `event_type` varchar(50) NOT NULL,
    `event_data` longtext DEFAULT NULL,
    `session_id` varchar(100) DEFAULT NULL,
    `ip_address` varchar(45) DEFAULT NULL,
    `user_agent` varchar(255) DEFAULT NULL,
    `timestamp` datetime DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `user_id` (`user_id`),
    KEY `event_type` (`event_type`),
    KEY `timestamp` (`timestamp`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;