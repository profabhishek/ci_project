-- =====================================================================
-- A2A - Scholarship sections + clean course master (Dec 2026)
--
-- Run this whole file ONCE in phpMyAdmin / mysql on the A2A database
-- (local first, then production). It is safe to run again: every step
-- checks first and never deletes or overwrites data.
--
-- What it does
--   1. iccr_scholarship_sections  - the 3 registration forms (General,
--      Performing Arts & Languages, AYUSH) with an open/close switch each
--   2. iccr_student_details.scholarship_section - which form a student
--      registered through (old students stay NULL; the code works their
--      section out from what they applied for)
--   3. iccr_nomenclature: normalized_key / merged_into / created_* columns
--      used for duplicate detection and "merge duplicates"
--   4. iccr_course_requests - courses universities ask ICCR to add / map
--   5. Two indexes on iccr_university_mapping for the course and
--      university dropdowns on the Application Form
--
-- Works on MySQL 5.7+ and MariaDB 10.2+ (no ADD COLUMN IF NOT EXISTS).
-- The PHP code checks that these objects exist and falls back to the old
-- behaviour until this file has been run, so deploying code first is safe.
-- =====================================================================

-- ---------------------------------------------------------------------
-- 1. Sections (one row per registration form)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `iccr_scholarship_sections` (
  `code`              VARCHAR(20)  NOT NULL COMMENT 'general / arts / ayush (fixed, used in URLs)',
  `title`             VARCHAR(150) NOT NULL,
  `tagline`           VARCHAR(255) NOT NULL DEFAULT '',
  `description`       TEXT NULL,
  `is_open`           TINYINT(1)   NOT NULL DEFAULT 0 COMMENT '1 = registration form accepts new applicants',
  `closed_message`    VARCHAR(255) NOT NULL DEFAULT '' COMMENT 'Shown on the card while closed',
  `allowed_countries` VARCHAR(1000) NOT NULL DEFAULT '' COMMENT 'Comma separated iccr_countries ids; blank = every country',
  `sort_order`        INT NOT NULL DEFAULT 0,
  `updated_at`        DATETIME NULL DEFAULT NULL,
  `updated_by`        VARCHAR(150) NOT NULL DEFAULT '',
  PRIMARY KEY (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- Seed mirrors what the portal allows today:
--  * AYUSH and Performing Arts / Languages open for everyone
--  * General (non-AYUSH UG/PG/PhD) open, limited to Iran (46) and Israel (49)
--    exactly like the old Application Form rule. Clear "Allowed countries"
--    in Admin Panel > Scholarship sections to open it for every country.
INSERT IGNORE INTO `iccr_scholarship_sections` (`code`,`title`,`tagline`,`description`,`is_open`,`closed_message`,`allowed_countries`,`sort_order`) VALUES
('general', 'General Scholarship Scheme', 'Undergraduate · Postgraduate · PhD',
 'Degree programmes at Indian universities in Engineering, Science, Arts & Humanities, Commerce, Management, Agriculture, Pharmacy, Architecture, Education and more (all courses except AYUSH).',
 1, 'Registration for the General Scholarship Scheme is closed at present.', '46,49', 10),
('arts', 'Indian Performing Arts & Languages Scholarship', 'Diploma · Certificate',
 'Diploma and Certificate courses in Indian classical dance, music, fine arts, Hindi, Sanskrit and other Indian languages and culture.',
 1, 'Registration for the Performing Arts & Languages Scholarship is closed at present.', '', 20),
('ayush', 'AYUSH Scholarship Scheme', 'Undergraduate · Postgraduate · PhD in AYUSH',
 'Ayurveda, Yoga & Naturopathy, Unani, Siddha and Homoeopathy programmes at recognised AYUSH institutions in India.',
 1, 'Registration for the AYUSH Scholarship Scheme is closed at present.', '', 30);

-- ---------------------------------------------------------------------
-- Helper: run a statement only when a condition query returns 0
-- ---------------------------------------------------------------------
-- 2. iccr_student_details.scholarship_section
SET @x := (SELECT COUNT(*) FROM information_schema.columns
           WHERE table_schema = DATABASE() AND table_name = 'iccr_student_details' AND column_name = 'scholarship_section');
SET @s := IF(@x = 0, 'ALTER TABLE `iccr_student_details` ADD COLUMN `scholarship_section` VARCHAR(20) NULL DEFAULT NULL COMMENT ''general / arts / ayush (registration form used)''', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

-- 3. iccr_nomenclature extra columns
SET @x := (SELECT COUNT(*) FROM information_schema.columns
           WHERE table_schema = DATABASE() AND table_name = 'iccr_nomenclature' AND column_name = 'normalized_key');
SET @s := IF(@x = 0, 'ALTER TABLE `iccr_nomenclature` ADD COLUMN `normalized_key` VARCHAR(255) NULL DEFAULT NULL COMMENT ''Duplicate-check key, built by the app''', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @x := (SELECT COUNT(*) FROM information_schema.columns
           WHERE table_schema = DATABASE() AND table_name = 'iccr_nomenclature' AND column_name = 'merged_into');
SET @s := IF(@x = 0, 'ALTER TABLE `iccr_nomenclature` ADD COLUMN `merged_into` INT NULL DEFAULT NULL COMMENT ''Set when this name was merged into another course id''', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @x := (SELECT COUNT(*) FROM information_schema.columns
           WHERE table_schema = DATABASE() AND table_name = 'iccr_nomenclature' AND column_name = 'created_source');
SET @s := IF(@x = 0, 'ALTER TABLE `iccr_nomenclature` ADD COLUMN `created_source` VARCHAR(20) NULL DEFAULT NULL COMMENT ''admin / university-request''', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @x := (SELECT COUNT(*) FROM information_schema.columns
           WHERE table_schema = DATABASE() AND table_name = 'iccr_nomenclature' AND column_name = 'created_at');
SET @s := IF(@x = 0, 'ALTER TABLE `iccr_nomenclature` ADD COLUMN `created_at` DATETIME NULL DEFAULT NULL', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @x := (SELECT COUNT(*) FROM information_schema.statistics
           WHERE table_schema = DATABASE() AND table_name = 'iccr_nomenclature' AND index_name = 'idx_nomen_key');
SET @s := IF(@x = 0, 'ALTER TABLE `iccr_nomenclature` ADD INDEX `idx_nomen_key` (`normalized_key`)', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

-- ---------------------------------------------------------------------
-- 4. Course requests from universities
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `iccr_course_requests` (
  `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `university_id`   INT NOT NULL,
  `programme_id`    INT NOT NULL,
  `course_type`     INT NOT NULL,
  `nomenclature_id` INT NULL DEFAULT NULL COMMENT 'Existing course picked from the master list (NULL = new name proposed)',
  `proposed_title`  VARCHAR(255) NOT NULL DEFAULT '',
  `normalized_key`  VARCHAR(255) NOT NULL DEFAULT '',
  `status`          VARCHAR(10)  NOT NULL DEFAULT 'pending' COMMENT 'pending / approved / rejected',
  `admin_note`      VARCHAR(500) NOT NULL DEFAULT '',
  `mapping_id`      INT NULL DEFAULT NULL COMMENT 'iccr_university_mapping row created on approval',
  `requested_by`    INT NULL DEFAULT NULL,
  `reviewed_by`     VARCHAR(150) NOT NULL DEFAULT '',
  `created_at`      DATETIME NOT NULL,
  `reviewed_at`     DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_req_status` (`status`, `created_at`),
  KEY `idx_req_uni` (`university_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- ---------------------------------------------------------------------
-- 5. Indexes for the Application Form dropdowns (16k rows, quick)
-- ---------------------------------------------------------------------
SET @x := (SELECT COUNT(*) FROM information_schema.statistics
           WHERE table_schema = DATABASE() AND table_name = 'iccr_university_mapping' AND index_name = 'idx_map_prog_ct_nomen');
SET @s := IF(@x = 0, 'ALTER TABLE `iccr_university_mapping` ADD INDEX `idx_map_prog_ct_nomen` (`programme_id`, `course_type`, `nomenclature_id`)', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @x := (SELECT COUNT(*) FROM information_schema.statistics
           WHERE table_schema = DATABASE() AND table_name = 'iccr_university_mapping' AND index_name = 'idx_map_nomen_uni');
SET @s := IF(@x = 0, 'ALTER TABLE `iccr_university_mapping` ADD INDEX `idx_map_nomen_uni` (`nomenclature_id`, `university_id`)', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

-- Done. Open Admin Panel > Course master once: it fills normalized_key for
-- every course name and lists the duplicate groups it found.
