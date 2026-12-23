-- ============================================================================
-- Pet Care & Adoption Network - Database Schema (Plain SQL)
-- Target: XAMPP MariaDB 10.4+ / MySQL 8.0+ (InnoDB, utf8mb4_unicode_ci)
-- Tables: 27
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `pet_care_network`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `pet_care_network`;

-- 1. users
CREATE TABLE IF NOT EXISTS `users` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(191) NOT NULL,
    `phone` VARCHAR(20) NOT NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `role` ENUM('owner', 'vet', 'shelter', 'manager') NOT NULL,
    `gender` VARCHAR(20) NULL,
    `address` VARCHAR(300) NULL,
    `city` VARCHAR(60) NULL,
    `photo` VARCHAR(255) NULL,
    `status` ENUM('pending', 'active', 'suspended', 'rejected') NOT NULL DEFAULT 'pending',
    `last_login_at` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `uq_users_email` (`email`),
    INDEX `idx_users_role_status` (`role`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. vet_profiles
CREATE TABLE IF NOT EXISTS `vet_profiles` (
    `user_id` INT UNSIGNED PRIMARY KEY,
    `clinic_name` VARCHAR(150) NOT NULL,
    `reg_number` VARCHAR(100) NOT NULL,
    `license_file` VARCHAR(255) NOT NULL,
    `services_offered` VARCHAR(255) NULL,
    `accepting_patients` TINYINT(1) NOT NULL DEFAULT 1,
    `bio` TEXT NULL,
    `verified_at` DATETIME NULL,
    CONSTRAINT `fk_vet_profiles_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. shelter_profiles
CREATE TABLE IF NOT EXISTS `shelter_profiles` (
    `user_id` INT UNSIGNED PRIMARY KEY,
    `org_name` VARCHAR(150) NOT NULL,
    `reg_number` VARCHAR(100) NOT NULL,
    `certificate_file` VARCHAR(255) NOT NULL,
    `bio` TEXT NULL,
    `verified_at` DATETIME NULL,
    CONSTRAINT `fk_shelter_profiles_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. remember_tokens
CREATE TABLE IF NOT EXISTS `remember_tokens` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED NOT NULL,
    `selector` VARCHAR(64) NOT NULL,
    `token_hash` CHAR(64) NOT NULL,
    `expires_at` DATETIME NOT NULL,
    UNIQUE KEY `uq_remember_tokens_selector` (`selector`),
    INDEX `idx_remember_tokens_user` (`user_id`),
    CONSTRAINT `fk_remember_tokens_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. login_attempts
CREATE TABLE IF NOT EXISTS `login_attempts` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `email` VARCHAR(191) NOT NULL,
    `ip` VARCHAR(45) NOT NULL,
    `attempted_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_login_attempts_lookup` (`email`, `ip`, `attempted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. pets
CREATE TABLE IF NOT EXISTS `pets` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `owner_id` INT UNSIGNED NOT NULL,
    `name` VARCHAR(80) NOT NULL,
    `species` ENUM('dog', 'cat', 'other') NOT NULL DEFAULT 'dog',
    `breed` VARCHAR(60) NOT NULL,
    `age` DECIMAL(4,1) NOT NULL DEFAULT 0.0,
    `weight` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    `gender` VARCHAR(20) NULL,
    `photo` VARCHAR(255) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_pets_owner` (`owner_id`),
    CONSTRAINT `fk_pets_owner`
        FOREIGN KEY (`owner_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. services
CREATE TABLE IF NOT EXISTS `services` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `vet_id` INT UNSIGNED NOT NULL,
    `name` VARCHAR(100) NOT NULL,
    `price` DECIMAL(10,2) NOT NULL,
    `duration_min` SMALLINT UNSIGNED NOT NULL DEFAULT 30,
    UNIQUE KEY `uq_services_vet_name` (`vet_id`, `name`),
    CONSTRAINT `fk_services_vet`
        FOREIGN KEY (`vet_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. vet_schedules
CREATE TABLE IF NOT EXISTS `vet_schedules` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `vet_id` INT UNSIGNED NOT NULL,
    `day_of_week` TINYINT UNSIGNED NOT NULL CHECK (`day_of_week` BETWEEN 0 AND 6),
    `start_time` TIME NOT NULL,
    `end_time` TIME NOT NULL,
    `slot_minutes` SMALLINT UNSIGNED NOT NULL DEFAULT 30,
    `effective_from` DATE NOT NULL,
    `effective_to` DATE NOT NULL,
    INDEX `idx_vet_schedules_lookup` (`vet_id`, `day_of_week`, `effective_from`, `effective_to`),
    CONSTRAINT `fk_vet_schedules_vet`
        FOREIGN KEY (`vet_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. vet_leaves
CREATE TABLE IF NOT EXISTS `vet_leaves` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `vet_id` INT UNSIGNED NOT NULL,
    `leave_date` DATE NOT NULL,
    `reason` VARCHAR(255) NULL,
    `is_emergency` TINYINT(1) NOT NULL DEFAULT 0,
    INDEX `idx_vet_leaves_lookup` (`vet_id`, `leave_date`),
    CONSTRAINT `fk_vet_leaves_vet`
        FOREIGN KEY (`vet_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. appointments
CREATE TABLE IF NOT EXISTS `appointments` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `owner_id` INT UNSIGNED NOT NULL,
    `vet_id` INT UNSIGNED NOT NULL,
    `pet_id` INT UNSIGNED NOT NULL,
    `service_id` INT UNSIGNED NULL,
    `appt_date` DATE NOT NULL,
    `start_time` TIME NOT NULL,
    `end_time` TIME NOT NULL,
    `reason` TEXT NULL,
    `status` ENUM('booked', 'completed', 'cancelled', 'no_show') NOT NULL DEFAULT 'booked',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `uq_appointments_vet_slot` (`vet_id`, `appt_date`, `start_time`),
    INDEX `idx_appointments_owner` (`owner_id`, `appt_date`),
    INDEX `idx_appointments_vet_date` (`vet_id`, `appt_date`, `status`),
    CONSTRAINT `fk_appointments_owner`
        FOREIGN KEY (`owner_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_appointments_vet`
        FOREIGN KEY (`vet_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_appointments_pet`
        FOREIGN KEY (`pet_id`) REFERENCES `pets` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_appointments_service`
        FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. medical_records
CREATE TABLE IF NOT EXISTS `medical_records` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `pet_id` INT UNSIGNED NOT NULL,
    `vet_id` INT UNSIGNED NULL,
    `appointment_id` INT UNSIGNED NULL,
    `record_type` ENUM('vaccination', 'treatment', 'checkup', 'surgery', 'prescription') NOT NULL,
    `title` VARCHAR(150) NOT NULL,
    `dosage` VARCHAR(150) NULL,
    `notes` TEXT NULL,
    `file` VARCHAR(255) NULL,
    `visit_date` DATE NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_medical_records_pet_date` (`pet_id`, `visit_date`),
    INDEX `idx_medical_records_vet` (`vet_id`),
    CONSTRAINT `fk_medical_records_pet`
        FOREIGN KEY (`pet_id`) REFERENCES `pets` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_medical_records_vet`
        FOREIGN KEY (`vet_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_medical_records_appt`
        FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 12. adoption_listings
CREATE TABLE IF NOT EXISTS `adoption_listings` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `posted_by` INT UNSIGNED NOT NULL,
    `source` ENUM('shelter', 'rehome') NOT NULL,
    `name` VARCHAR(80) NOT NULL,
    `species` ENUM('dog', 'cat', 'other') NOT NULL DEFAULT 'dog',
    `breed` VARCHAR(60) NOT NULL,
    `age` DECIMAL(4,1) NOT NULL DEFAULT 0.0,
    `gender` VARCHAR(20) NOT NULL,
    `health` VARCHAR(150) NOT NULL,
    `description` TEXT NULL,
    `rehome_reason` TEXT NULL,
    `photo` VARCHAR(255) NULL,
    `status` ENUM('pending', 'available', 'adopted', 'removed') NOT NULL DEFAULT 'available',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_listings_browse` (`status`, `species`, `source`),
    INDEX `idx_listings_poster` (`posted_by`),
    CONSTRAINT `fk_listings_poster`
        FOREIGN KEY (`posted_by`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 13. adoption_applications
CREATE TABLE IF NOT EXISTS `adoption_applications` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `listing_id` INT UNSIGNED NOT NULL,
    `applicant_id` INT UNSIGNED NOT NULL,
    `full_name` VARCHAR(100) NOT NULL,
    `phone` VARCHAR(20) NOT NULL,
    `address` VARCHAR(300) NOT NULL,
    `reason` TEXT NOT NULL,
    `status` ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    `reviewed_by` INT UNSIGNED NULL,
    `reviewed_at` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `uq_applications_listing_applicant` (`listing_id`, `applicant_id`),
    INDEX `idx_applications_applicant` (`applicant_id`),
    CONSTRAINT `fk_applications_listing`
        FOREIGN KEY (`listing_id`) REFERENCES `adoption_listings` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_applications_applicant`
        FOREIGN KEY (`applicant_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_applications_reviewer`
        FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 14. fosters
CREATE TABLE IF NOT EXISTS `fosters` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `listing_id` INT UNSIGNED NOT NULL,
    `shelter_id` INT UNSIGNED NOT NULL,
    `foster_name` VARCHAR(100) NOT NULL,
    `location` VARCHAR(200) NOT NULL,
    `start_date` DATE NOT NULL,
    `end_date` DATE NULL,
    `status` ENUM('active', 'ended') NOT NULL DEFAULT 'active',
    INDEX `idx_fosters_shelter` (`shelter_id`, `status`),
    CONSTRAINT `fk_fosters_listing`
        FOREIGN KEY (`listing_id`) REFERENCES `adoption_listings` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_fosters_shelter`
        FOREIGN KEY (`shelter_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 15. shelter_medical_logs
CREATE TABLE IF NOT EXISTS `shelter_medical_logs` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `listing_id` INT UNSIGNED NOT NULL,
    `shelter_id` INT UNSIGNED NOT NULL,
    `treatment` VARCHAR(150) NOT NULL,
    `vet_name` VARCHAR(100) NOT NULL,
    `log_date` DATE NOT NULL,
    `notes` TEXT NULL,
    INDEX `idx_shelter_med_shelter_date` (`shelter_id`, `log_date`),
    CONSTRAINT `fk_shelter_med_listing`
        FOREIGN KEY (`listing_id`) REFERENCES `adoption_listings` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_shelter_med_shelter`
        FOREIGN KEY (`shelter_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 16. lost_pets
CREATE TABLE IF NOT EXISTS `lost_pets` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `reporter_id` INT UNSIGNED NOT NULL,
    `pet_name` VARCHAR(80) NOT NULL,
    `species` ENUM('dog', 'cat', 'other') NOT NULL DEFAULT 'dog',
    `breed` VARCHAR(60) NOT NULL,
    `description` TEXT NOT NULL,
    `last_seen_location` VARCHAR(200) NOT NULL,
    `lost_date` DATE NOT NULL,
    `contact_phone` VARCHAR(20) NOT NULL,
    `photo` VARCHAR(255) NULL,
    `status` ENUM('lost', 'found', 'removed') NOT NULL DEFAULT 'lost',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_lost_pets_status` (`status`, `lost_date`),
    CONSTRAINT `fk_lost_pets_reporter`
        FOREIGN KEY (`reporter_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 17. reviews
CREATE TABLE IF NOT EXISTS `reviews` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `reviewer_id` INT UNSIGNED NOT NULL,
    `target_id` INT UNSIGNED NOT NULL,
    `rating` TINYINT UNSIGNED NOT NULL CHECK (`rating` BETWEEN 1 AND 5),
    `comment` TEXT NOT NULL,
    `status` ENUM('visible', 'flagged', 'removed') NOT NULL DEFAULT 'visible',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `uq_reviews_reviewer_target` (`reviewer_id`, `target_id`),
    INDEX `idx_reviews_target_status` (`target_id`, `status`),
    CONSTRAINT `fk_reviews_reviewer`
        FOREIGN KEY (`reviewer_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_reviews_target`
        FOREIGN KEY (`target_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 18. messages
CREATE TABLE IF NOT EXISTS `messages` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `sender_id` INT UNSIGNED NULL,
    `receiver_id` INT UNSIGNED NOT NULL,
    `subject` VARCHAR(150) NULL,
    `body` TEXT NOT NULL,
    `is_read` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_messages_receiver_read` (`receiver_id`, `is_read`, `created_at`),
    CONSTRAINT `fk_messages_sender`
        FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_messages_receiver`
        FOREIGN KEY (`receiver_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 19. donations
CREATE TABLE IF NOT EXISTS `donations` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `shelter_id` INT UNSIGNED NOT NULL,
    `donor_id` INT UNSIGNED NULL,
    `donor_name` VARCHAR(100) NULL,
    `donor_email` VARCHAR(191) NOT NULL,
    `is_anonymous` TINYINT(1) NOT NULL DEFAULT 0,
    `amount` DECIMAL(10,2) NOT NULL,
    `transaction_ref` VARCHAR(64) NOT NULL,
    `status` ENUM('pending', 'success', 'failed') NOT NULL DEFAULT 'success',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `uq_donations_tx_ref` (`transaction_ref`),
    INDEX `idx_donations_shelter_status` (`shelter_id`, `status`),
    CONSTRAINT `fk_donations_shelter`
        FOREIGN KEY (`shelter_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_donations_donor`
        FOREIGN KEY (`donor_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 20. shelter_expenses
CREATE TABLE IF NOT EXISTS `shelter_expenses` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `shelter_id` INT UNSIGNED NOT NULL,
    `title` VARCHAR(150) NOT NULL,
    `amount` DECIMAL(10,2) NOT NULL,
    `spent_on` DATE NOT NULL,
    INDEX `idx_shelter_expenses_shelter` (`shelter_id`, `spent_on`),
    CONSTRAINT `fk_shelter_expenses_shelter`
        FOREIGN KEY (`shelter_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 21. success_stories
CREATE TABLE IF NOT EXISTS `success_stories` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `shelter_id` INT UNSIGNED NOT NULL,
    `pet_name` VARCHAR(80) NOT NULL,
    `breed` VARCHAR(60) NOT NULL,
    `adopter_name` VARCHAR(100) NOT NULL,
    `adopted_on` DATE NOT NULL,
    `quote` TEXT NOT NULL,
    `photo` VARCHAR(255) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_success_stories_shelter` (`shelter_id`),
    CONSTRAINT `fk_success_stories_shelter`
        FOREIGN KEY (`shelter_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 22. alerts
CREATE TABLE IF NOT EXISTS `alerts` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `manager_id` INT UNSIGNED NULL,
    `type` ENUM('disease', 'weather', 'system', 'lost') NOT NULL,
    `urgency` ENUM('high', 'normal') NOT NULL DEFAULT 'normal',
    `message` TEXT NOT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `starts_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `expires_at` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_alerts_active_window` (`is_active`, `starts_at`, `expires_at`),
    CONSTRAINT `fk_alerts_manager`
        FOREIGN KEY (`manager_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 23. reports
CREATE TABLE IF NOT EXISTS `reports` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `reporter_id` INT UNSIGNED NOT NULL,
    `target_type` ENUM('user', 'review', 'listing', 'lost_pet', 'story') NOT NULL,
    `target_id` INT UNSIGNED NOT NULL,
    `reason` TEXT NOT NULL,
    `status` ENUM('open', 'actioned', 'dismissed') NOT NULL DEFAULT 'open',
    `resolved_by` INT UNSIGNED NULL,
    `resolved_at` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_reports_status_type` (`status`, `target_type`),
    CONSTRAINT `fk_reports_reporter`
        FOREIGN KEY (`reporter_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_reports_resolver`
        FOREIGN KEY (`resolved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 24. maintenance_windows
CREATE TABLE IF NOT EXISTS `maintenance_windows` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `title` VARCHAR(150) NOT NULL,
    `message` TEXT NOT NULL,
    `starts_at` DATETIME NOT NULL,
    `ends_at` DATETIME NOT NULL,
    `created_by` INT UNSIGNED NULL,
    INDEX `idx_maint_window_time` (`starts_at`, `ends_at`),
    CONSTRAINT `fk_maint_windows_creator`
        FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 25. settings
CREATE TABLE IF NOT EXISTS `settings` (
    `setting_key` VARCHAR(64) PRIMARY KEY,
    `setting_value` TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `settings` (`setting_key`, `setting_value`) VALUES
    ('maintenance_mode', '0'),
    ('maintenance_message', 'Pet Care & Adoption Network is undergoing scheduled maintenance. Please check back shortly.');

-- 26. activity_logs
CREATE TABLE IF NOT EXISTS `activity_logs` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED NULL,
    `action` VARCHAR(64) NOT NULL,
    `details` TEXT NULL,
    `ip` VARCHAR(45) NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_activity_logs_time` (`created_at`),
    INDEX `idx_activity_logs_user` (`user_id`),
    CONSTRAINT `fk_activity_logs_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 27. page_views
CREATE TABLE IF NOT EXISTS `page_views` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `route` VARCHAR(64) NOT NULL,
    `user_id` INT UNSIGNED NULL,
    `ip` VARCHAR(45) NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_page_views_route_time` (`route`, `created_at`),
    CONSTRAINT `fk_page_views_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
