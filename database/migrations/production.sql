-- Production schema changes for database/migrations (run once in phpMyAdmin; safe to run again).
-- Select the application database first and take a backup before running.
SET NAMES utf8mb4;

-- 2026_11_16 channel reactions and pin
SET @q = IF(EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'channel_messages' AND COLUMN_NAME = 'reactions'), 'DO 0', 'ALTER TABLE `channel_messages` ADD COLUMN `reactions` JSON NULL AFTER `attachments`');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF(EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'channels' AND COLUMN_NAME = 'pinned_message_id'), 'DO 0', 'ALTER TABLE `channels` ADD COLUMN `pinned_message_id` BIGINT UNSIGNED NULL AFTER `owner_id`');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;

-- 2026_11_17 messages, launchpad, agent tokens
SET @q = IF(EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'messages' AND COLUMN_NAME = 'reactions'), 'DO 0', 'ALTER TABLE `messages` ADD COLUMN `reactions` JSON NULL AFTER `attachments`');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF(EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'messages' AND COLUMN_NAME = 'client_id'), 'DO 0', 'ALTER TABLE `messages` ADD COLUMN `client_id` VARCHAR(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NULL');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF(EXISTS(SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'messages' AND INDEX_NAME = 'messages_sender_client_unique'), 'DO 0', 'ALTER TABLE `messages` ADD UNIQUE KEY `messages_sender_client_unique` (`sender_id`, `client_id`)');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF(EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'channel_messages' AND COLUMN_NAME = 'client_id'), 'DO 0', 'ALTER TABLE `channel_messages` ADD COLUMN `client_id` VARCHAR(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NULL');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF(EXISTS(SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'channel_messages' AND INDEX_NAME = 'channel_messages_sender_client_unique'), 'DO 0', 'ALTER TABLE `channel_messages` ADD UNIQUE KEY `channel_messages_sender_client_unique` (`sender_id`, `client_id`)');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
CREATE TABLE IF NOT EXISTS `message_pins` (
  `user_low_id` bigint(20) unsigned NOT NULL,
  `user_high_id` bigint(20) unsigned NOT NULL,
  `message_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`user_low_id`,`user_high_id`),
  KEY `message_pins_message_id_foreign` (`message_id`),
  KEY `message_pins_user_high_id_foreign` (`user_high_id`),
  CONSTRAINT `message_pins_message_id_foreign` FOREIGN KEY (`message_id`) REFERENCES `messages` (`id`) ON DELETE CASCADE,
  CONSTRAINT `message_pins_user_high_id_foreign` FOREIGN KEY (`user_high_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `message_pins_user_low_id_foreign` FOREIGN KEY (`user_low_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET @q = IF(EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'channel_members' AND COLUMN_NAME = 'role'), 'DO 0', 'ALTER TABLE `channel_members` ADD COLUMN `role` VARCHAR(20) NOT NULL DEFAULT ''member'' AFTER `user_id`');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
CREATE TABLE IF NOT EXISTS `launchpads` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `department_id` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `kind` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'static',
  `title` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `folder` char(26) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `active` tinyint(1) NOT NULL DEFAULT '1',
  `audience` json DEFAULT NULL,
  `seen_by` json DEFAULT NULL,
  `accessible_from` date DEFAULT NULL,
  `accessible_to` date DEFAULT NULL,
  `expire_at` date DEFAULT NULL,
  `settings` json DEFAULT NULL,
  `source` text COLLATE utf8mb4_unicode_ci,
  `refresh_due_at` timestamp NULL DEFAULT NULL,
  `title_key` varchar(150) COLLATE utf8mb4_unicode_ci GENERATED ALWAYS AS (if(isnull(`deleted_at`),`title`,NULL)) VIRTUAL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `launchpads_department_title_unique` (`department_id`,`title_key`),
  KEY `launchpads_user_id_foreign` (`user_id`),
  KEY `launchpads_refresh_due_at_index` (`refresh_due_at`),
  CONSTRAINT `launchpads_department_id_foreign` FOREIGN KEY (`department_id`) REFERENCES `departments` (`code`) ON UPDATE CASCADE,
  CONSTRAINT `launchpads_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `mcp_send_receipts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `request_id` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
  `fp` char(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `message_id` bigint(20) unsigned DEFAULT NULL,
  `message_created_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `mcp_send_receipts_user_request_unique` (`user_id`,`request_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `personal_access_tokens` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tokenable_type` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tokenable_id` bigint(20) unsigned NOT NULL,
  `name` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `abilities` text COLLATE utf8mb4_unicode_ci,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `personal_access_tokens_token_unique` (`token`),
  KEY `personal_access_tokens_tokenable_type_tokenable_id_index` (`tokenable_type`,`tokenable_id`),
  KEY `personal_access_tokens_expires_at_index` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET @q = IF(EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'personal_access_tokens' AND COLUMN_NAME = 'id' AND EXTRA LIKE '%auto_increment%'), 'DO 0',
    IF(EXISTS(SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'personal_access_tokens' AND INDEX_NAME = 'PRIMARY'),
    'ALTER TABLE `personal_access_tokens` MODIFY `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT',
    'ALTER TABLE `personal_access_tokens` MODIFY `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY'));
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF(EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'personal_access_tokens' AND COLUMN_NAME = 'expires_at'), 'DO 0', 'ALTER TABLE `personal_access_tokens` ADD COLUMN `expires_at` TIMESTAMP NULL');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF(EXISTS(SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'personal_access_tokens' AND INDEX_NAME = 'personal_access_tokens_token_unique'), 'DO 0', 'ALTER TABLE `personal_access_tokens` ADD UNIQUE KEY `personal_access_tokens_token_unique` (`token`)');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF(EXISTS(SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'personal_access_tokens' AND INDEX_NAME = 'personal_access_tokens_tokenable_type_tokenable_id_index'), 'DO 0', 'ALTER TABLE `personal_access_tokens` ADD KEY `personal_access_tokens_tokenable_type_tokenable_id_index` (`tokenable_type`, `tokenable_id`)');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF(EXISTS(SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'personal_access_tokens' AND INDEX_NAME = 'personal_access_tokens_expires_at_index'), 'DO 0', 'ALTER TABLE `personal_access_tokens` ADD KEY `personal_access_tokens_expires_at_index` (`expires_at`)');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;

-- 2026_11_21 media and knowledge progress
CREATE TABLE IF NOT EXISTS `media` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `parent_id` bigint(20) unsigned DEFAULT NULL,
  `kind` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `topic` varchar(160) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `module` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` longtext COLLATE utf8mb4_unicode_ci,
  `cover_image` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `file_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `transcript_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `chapters_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `icon` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `duration_seconds` int(10) unsigned DEFAULT NULL,
  `position` smallint(5) unsigned NOT NULL DEFAULT '0',
  `active` tinyint(1) NOT NULL DEFAULT '1',
  `pinned` tinyint(1) NOT NULL DEFAULT '0',
  `department_id` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `departments` json DEFAULT NULL,
  `report_date` date DEFAULT NULL,
  `expires_at` date DEFAULT NULL,
  `report_ids` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `media_user_id_foreign` (`user_id`),
  KEY `media_parent_id_position_index` (`parent_id`,`position`),
  KEY `media_expires_at_index` (`expires_at`),
  KEY `media_pinned_created_at_index` (`pinned`,`created_at`),
  KEY `media_module_index` (`module`),
  CONSTRAINT `media_parent_id_foreign` FOREIGN KEY (`parent_id`) REFERENCES `media` (`id`),
  CONSTRAINT `media_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET @q = IF(EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'media' AND COLUMN_NAME = 'module'), 'DO 0', 'ALTER TABLE `media` ADD COLUMN `module` VARCHAR(40) NULL AFTER `topic`');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF(EXISTS(SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'media' AND INDEX_NAME = 'media_module_index'), 'DO 0', 'ALTER TABLE `media` ADD KEY `media_module_index` (`module`)');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
CREATE TABLE IF NOT EXISTS `knowledge_progress` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `media_id` bigint(20) unsigned NOT NULL,
  `position` int(10) unsigned NOT NULL DEFAULT '0',
  `last_position` int(10) unsigned NOT NULL DEFAULT '0',
  `completed_at` timestamp NULL DEFAULT NULL,
  `last_seen_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `knowledge_progress_user_id_media_id_unique` (`user_id`,`media_id`),
  KEY `knowledge_progress_media_id_foreign` (`media_id`),
  KEY `knowledge_progress_last_seen_at_index` (`last_seen_at`),
  CONSTRAINT `knowledge_progress_media_id_foreign` FOREIGN KEY (`media_id`) REFERENCES `media` (`id`) ON DELETE CASCADE,
  CONSTRAINT `knowledge_progress_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `media_notes` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `media_id` bigint(20) unsigned NOT NULL,
  `position` int(10) unsigned NOT NULL,
  `body` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `media_notes_media_id_foreign` (`media_id`),
  KEY `media_notes_user_id_media_id_index` (`user_id`,`media_id`),
  CONSTRAINT `media_notes_media_id_foreign` FOREIGN KEY (`media_id`) REFERENCES `media` (`id`) ON DELETE CASCADE,
  CONSTRAINT `media_notes_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2026_11_23 push subscriptions
CREATE TABLE IF NOT EXISTS `push_subscriptions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `endpoint_hash` char(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `endpoint` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `p256dh` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `auth` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `contact` tinyint(1) NOT NULL DEFAULT '0',
  `channel` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `push_subscriptions_endpoint_hash_unique` (`endpoint_hash`),
  KEY `push_subscriptions_user_id_foreign` (`user_id`),
  CONSTRAINT `push_subscriptions_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2026_12_28 and 2026_12_30 feed lottery and poll secret
SET @q = IF(EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'feeds' AND COLUMN_NAME = 'lottery'), 'DO 0', 'ALTER TABLE `feeds` ADD COLUMN `lottery` JSON NULL AFTER `poll_options`');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF(EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'feeds' AND COLUMN_NAME = 'poll_secret'), 'DO 0', 'ALTER TABLE `feeds` ADD COLUMN `poll_secret` JSON NULL AFTER `poll_options`');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;

-- 2026_12_30 forms
CREATE TABLE IF NOT EXISTS `forms` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `root_id` bigint(20) unsigned DEFAULT NULL,
  `version` int(10) unsigned DEFAULT NULL,
  `live_id` bigint(20) unsigned DEFAULT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `title` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `definition` json DEFAULT NULL,
  `audience` json DEFAULT NULL,
  `settings` json DEFAULT NULL,
  `is_template` tinyint(1) NOT NULL DEFAULT '0',
  `opens_at` datetime DEFAULT NULL,
  `closes_at` datetime DEFAULT NULL,
  `closed_at` datetime DEFAULT NULL,
  `history` json DEFAULT NULL,
  `awaiting` json DEFAULT NULL,
  `lock_version` int(10) unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `forms_root_id_version_unique` (`root_id`,`version`),
  UNIQUE KEY `forms_root_id_id_unique` (`root_id`,`id`),
  KEY `forms_user_id_foreign` (`user_id`),
  KEY `forms_live_id_foreign` (`live_id`),
  CONSTRAINT `forms_live_id_foreign` FOREIGN KEY (`live_id`) REFERENCES `forms` (`id`),
  CONSTRAINT `forms_root_id_foreign` FOREIGN KEY (`root_id`) REFERENCES `forms` (`id`),
  CONSTRAINT `forms_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `form_submissions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `form_id` bigint(20) unsigned NOT NULL,
  `revision_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `department_id` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(12) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slot_key` varchar(70) COLLATE utf8mb4_unicode_ci NOT NULL,
  `series_key` char(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `report_date` date DEFAULT NULL,
  `awaiting` json DEFAULT NULL,
  `answers` json DEFAULT NULL,
  `carry_state` json DEFAULT NULL,
  `history` json DEFAULT NULL,
  `lock_version` int(10) unsigned NOT NULL DEFAULT '0',
  `submitted_at` datetime DEFAULT NULL,
  `decided_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `form_submissions_form_id_slot_key_unique` (`form_id`,`slot_key`),
  KEY `form_submissions_form_id_revision_id_foreign` (`form_id`,`revision_id`),
  KEY `form_submissions_user_id_updated_at_index` (`user_id`,`updated_at`),
  KEY `form_submissions_status_submitted_at_index` (`status`,`submitted_at`),
  KEY `form_submissions_form_id_status_report_date_index` (`form_id`,`status`,`report_date`),
  KEY `form_submissions_form_id_series_key_report_date_index` (`form_id`,`series_key`,`report_date`),
  KEY `form_submissions_form_id_user_id_status_submitted_at_index` (`form_id`,`user_id`,`status`,`submitted_at`),
  CONSTRAINT `form_submissions_form_id_revision_id_foreign` FOREIGN KEY (`form_id`, `revision_id`) REFERENCES `forms` (`root_id`, `id`),
  CONSTRAINT `form_submissions_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET @q = IF(EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'forms' AND COLUMN_NAME = 'awaiting'), 'DO 0', 'ALTER TABLE `forms` ADD COLUMN `awaiting` JSON NULL AFTER `history`');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF(EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'form_submissions' AND COLUMN_NAME = 'carry_state'), 'DO 0', 'ALTER TABLE `form_submissions` ADD COLUMN `carry_state` JSON NULL AFTER `answers`');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;

-- 2027_01_02 forms viewer index
SET @q = IF(EXISTS(SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'form_submissions' AND INDEX_NAME = 'form_submissions_form_id_user_id_status_submitted_at_index'), 'DO 0', 'ALTER TABLE `form_submissions` ADD KEY `form_submissions_form_id_user_id_status_submitted_at_index` (`form_id`, `user_id`, `status`, `submitted_at`)');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;

-- mark as run so `php artisan migrate` skips them
SET @b = (SELECT COALESCE(MAX(batch), 0) + 1 FROM `migrations`);
INSERT INTO `migrations` (`migration`, `batch`) SELECT '2026_11_16_000001_add_reactions_and_pin_to_channel_tables', @b FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_11_16_000001_add_reactions_and_pin_to_channel_tables');
INSERT INTO `migrations` (`migration`, `batch`) SELECT '2026_11_17_000001_add_reactions_and_pin_to_messages', @b FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_11_17_000001_add_reactions_and_pin_to_messages');
INSERT INTO `migrations` (`migration`, `batch`) SELECT '2026_11_21_000001_create_media_and_knowledge_progress_tables', @b FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_11_21_000001_create_media_and_knowledge_progress_tables');
INSERT INTO `migrations` (`migration`, `batch`) SELECT '2026_11_23_000001_create_push_subscriptions_table', @b FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_11_23_000001_create_push_subscriptions_table');
INSERT INTO `migrations` (`migration`, `batch`) SELECT '2026_12_28_000001_add_lottery_to_feeds_table', @b FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_28_000001_add_lottery_to_feeds_table');
INSERT INTO `migrations` (`migration`, `batch`) SELECT '2026_12_30_000001_add_poll_secret_to_feeds_table', @b FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_30_000001_add_poll_secret_to_feeds_table');
INSERT INTO `migrations` (`migration`, `batch`) SELECT '2026_12_30_000001_create_forms_and_form_submissions_tables', @b FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_30_000001_create_forms_and_form_submissions_tables');
INSERT INTO `migrations` (`migration`, `batch`) SELECT '2027_01_02_000000_add_form_submissions_viewer_index', @b FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2027_01_02_000000_add_form_submissions_viewer_index');
