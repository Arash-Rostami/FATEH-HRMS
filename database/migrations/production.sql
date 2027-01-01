-- Feed lottery, poll secret and the forms tables (run once in phpMyAdmin; safe to run again).
-- Select the application database first and take a backup before running.
SET NAMES utf8mb4;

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
SET @q = IF(EXISTS(SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'form_submissions' AND INDEX_NAME = 'form_submissions_form_id_user_id_status_submitted_at_index'), 'DO 0', 'ALTER TABLE `form_submissions` ADD KEY `form_submissions_form_id_user_id_status_submitted_at_index` (`form_id`, `user_id`, `status`, `submitted_at`)');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;

-- mark as run so `php artisan migrate` skips them
SET @b = (SELECT COALESCE(MAX(batch), 0) + 1 FROM `migrations`);
INSERT INTO `migrations` (`migration`, `batch`) SELECT '2026_12_28_000001_add_lottery_to_feeds_table', @b FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_28_000001_add_lottery_to_feeds_table');
INSERT INTO `migrations` (`migration`, `batch`) SELECT '2026_12_30_000001_add_poll_secret_to_feeds_table', @b FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_30_000001_add_poll_secret_to_feeds_table');
INSERT INTO `migrations` (`migration`, `batch`) SELECT '2026_12_30_000001_create_forms_and_form_submissions_tables', @b FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_30_000001_create_forms_and_form_submissions_tables');
INSERT INTO `migrations` (`migration`, `batch`) SELECT '2027_01_02_000000_add_form_submissions_viewer_index', @b FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2027_01_02_000000_add_form_submissions_viewer_index');
