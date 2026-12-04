-- =====================================================================
-- A2A registration safeguards (Dec 2026)
--   * Email OTP before registration          -> iccr_reg_otp, iccr_reg_otp_log
--   * Repeat-applicant review queue          -> iccr_reg_dup_flags
--   * Passport-image hash / name fingerprint -> iccr_reg_fingerprints
--   * Indexes so the duplicate check stays fast on large tables
--
-- Only NEW tables are created; no existing row is changed, so no data
-- backup is needed. Run once, on local first, then on live.
-- Each statement is on one line so it can be pasted into Adminer.
-- =====================================================================

-- ---------- 1. New tables ----------
CREATE TABLE IF NOT EXISTS iccr_reg_otp (id INT UNSIGNED NOT NULL AUTO_INCREMENT, email VARCHAR(100) NOT NULL, otp_hash VARCHAR(255) NOT NULL, attempts TINYINT UNSIGNED NOT NULL DEFAULT 0, expires_at DATETIME NOT NULL, verified_at DATETIME NULL, last_sent_at DATETIME NOT NULL, ip VARCHAR(45) NOT NULL DEFAULT '', created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, PRIMARY KEY (id), UNIQUE KEY uq_reg_otp_email (email)) ENGINE=InnoDB DEFAULT CHARSET=utf8;

CREATE TABLE IF NOT EXISTS iccr_reg_otp_log (id INT UNSIGNED NOT NULL AUTO_INCREMENT, email VARCHAR(100) NOT NULL, ip VARCHAR(45) NOT NULL DEFAULT '', created_at DATETIME NOT NULL, PRIMARY KEY (id), KEY ix_otp_log_email (email, created_at), KEY ix_otp_log_ip (ip, created_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8;

CREATE TABLE IF NOT EXISTS iccr_reg_dup_flags (id INT UNSIGNED NOT NULL AUTO_INCREMENT, uid INT NOT NULL, email VARCHAR(100) NOT NULL DEFAULT '', full_name VARCHAR(150) NOT NULL DEFAULT '', level VARCHAR(10) NOT NULL DEFAULT 'medium', reasons TEXT NOT NULL, status TINYINT NOT NULL DEFAULT 0 COMMENT '0 pending, 1 genuine, 2 duplicate', admin_note VARCHAR(500) NOT NULL DEFAULT '', reviewed_by VARCHAR(150) NOT NULL DEFAULT '', reviewed_at DATETIME NULL, created_at DATETIME NOT NULL, PRIMARY KEY (id), KEY ix_dup_status (status, level), KEY ix_dup_uid (uid)) ENGINE=InnoDB DEFAULT CHARSET=utf8;

CREATE TABLE IF NOT EXISTS iccr_reg_fingerprints (uid INT NOT NULL, name_key VARCHAR(120) NOT NULL DEFAULT '', dob DATE NULL, country INT NOT NULL DEFAULT 0, passport_img_sha1 CHAR(40) NOT NULL DEFAULT '', created_at DATETIME NOT NULL, PRIMARY KEY (uid), KEY ix_fp_img (passport_img_sha1), KEY ix_fp_person (dob, country)) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- ---------- 2. Indexes on existing tables (speed only, no data change) ----------
-- First see which already exist (read-only):
--   SHOW INDEX FROM iccr_student_details;
--   SHOW INDEX FROM iccr_users;
--   SHOW INDEX FROM iccr_status_mapping;
-- Run these outside office hours; on a large table each can take a few minutes.
CREATE INDEX IF NOT EXISTS ix_sd_passport ON iccr_student_details (passport_no(20));
CREATE INDEX IF NOT EXISTS ix_sd_dob ON iccr_student_details (date_of_birth(12));
CREATE INDEX IF NOT EXISTS ix_u_unique_country ON iccr_users (unique_id(30), user_country);
CREATE INDEX IF NOT EXISTS ix_u_mobile ON iccr_users (mobile_no);
CREATE INDEX IF NOT EXISTS ix_sm_uid ON iccr_status_mapping (uid);

-- ---------- 3. Check (read-only) ----------
-- SELECT table_name FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name IN ('iccr_reg_otp','iccr_reg_otp_log','iccr_reg_dup_flags','iccr_reg_fingerprints');

-- ---------- 4. Rollback (only if the feature is removed) ----------
-- DROP TABLE iccr_reg_otp; DROP TABLE iccr_reg_otp_log; DROP TABLE iccr_reg_dup_flags; DROP TABLE iccr_reg_fingerprints;
-- DROP INDEX ix_sd_passport ON iccr_student_details; DROP INDEX ix_sd_dob ON iccr_student_details; DROP INDEX ix_u_unique_country ON iccr_users; DROP INDEX ix_u_mobile ON iccr_users; DROP INDEX ix_sm_uid ON iccr_status_mapping;
