-- Existing database upgrade: BACK UP DATABASE FIRST; run once on rgpms.
-- Creates missing workspace and review tables; does not delete existing business records.
-- Requires base application tables from the original schema.
USE rgpms;

-- upgrade_client_requests.sql
CREATE TABLE IF NOT EXISTS client_requests (id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, project_id INT UNSIGNED NOT NULL, client_user_id INT UNSIGNED NOT NULL, request_type ENUM('question','change_request','site_visit','other') NOT NULL DEFAULT 'question', subject VARCHAR(180) NOT NULL, message TEXT NOT NULL, admin_reply TEXT NULL, status ENUM('open','in_review','resolved') NOT NULL DEFAULT 'open', created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, INDEX idx_client_request_project (project_id), FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE, FOREIGN KEY (client_user_id) REFERENCES users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- upgrade_client_template_workspace.sql
-- Run once in phpMyAdmin on existing rgpms database; keep existing data.
CREATE TABLE IF NOT EXISTS client_design_templates (
 id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 owner_user_id INT UNSIGNED NOT NULL,
 source_company_template_id VARCHAR(90) NULL,
 title VARCHAR(150) NOT NULL,
 category VARCHAR(80) NOT NULL DEFAULT 'Residential',
 description TEXT NOT NULL,
 changes_requested TEXT NULL,
 location VARCHAR(160) NULL,
 budget VARCHAR(100) NULL,
 timeline VARCHAR(100) NULL,
 status ENUM('draft','submitted','reviewing','approved','declined') NOT NULL DEFAULT 'draft',
 admin_note TEXT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 INDEX idx_owner (owner_user_id), INDEX idx_status (status),
 CONSTRAINT fk_design_owner FOREIGN KEY(owner_user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS client_template_images (
 id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 template_id INT UNSIGNED NOT NULL,
 stored_name VARCHAR(90) NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_design_photo FOREIGN KEY(template_id) REFERENCES client_design_templates(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- upgrade_email_otp.sql
-- Run once against your EXISTING rgpms database (back it up first).
CREATE TABLE IF NOT EXISTS client_email_otps (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id INT UNSIGNED NOT NULL,
 code_hash VARCHAR(255) NOT NULL,
 expires_at DATETIME NOT NULL,
 attempt_count TINYINT UNSIGNED NOT NULL DEFAULT 0,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 last_sent_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_client_otp_user (user_id),
 CONSTRAINT fk_client_otp_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- upgrade_email_phone_otp.sql
-- Backup rgpms first. Apply AFTER upgrade_email_otp.sql if upgrading the prior email OTP release.
-- On an existing database with the email OTP table, only run this file.
CREATE TABLE IF NOT EXISTS client_phone_otps (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id INT UNSIGNED NOT NULL,
 code_hash VARCHAR(255) NOT NULL,
 expires_at DATETIME NOT NULL,
 attempt_count TINYINT UNSIGNED NOT NULL DEFAULT 0,
 last_sent_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_client_phone_otp_user(user_id),
 CONSTRAINT fk_client_phone_otp_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS client_verification_status (
 user_id INT UNSIGNED PRIMARY KEY,
 email_verified_at DATETIME NULL,
 phone_verified_at DATETIME NULL,
 CONSTRAINT fk_client_verification_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- Existing active clients are unaffected; this status record is required only for NEW registrations.


-- upgrade_project_manager_design_reviews.sql
-- Import into your existing rgpms database. Preserves users, projects and templates.
-- If client_design_templates does not exist, first import sql/upgrade_client_template_workspace.sql.
CREATE TABLE IF NOT EXISTS client_design_briefs (
 template_id INT UNSIGNED NOT NULL PRIMARY KEY,
 details_json LONGTEXT NOT NULL,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 CONSTRAINT fk_client_design_brief FOREIGN KEY(template_id) REFERENCES client_design_templates(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS client_design_reviews (
 template_id INT UNSIGNED NOT NULL PRIMARY KEY,
 reviewer_user_id INT UNSIGNED NULL,
 assigned_by INT UNSIGNED NULL,
 assigned_at DATETIME NULL,
 reviewed_at DATETIME NULL,
 CONSTRAINT fk_design_review_template FOREIGN KEY(template_id) REFERENCES client_design_templates(id) ON DELETE CASCADE,
 CONSTRAINT fk_design_review_reviewer FOREIGN KEY(reviewer_user_id) REFERENCES users(id) ON DELETE SET NULL,
 CONSTRAINT fk_design_review_assigner FOREIGN KEY(assigned_by) REFERENCES users(id) ON DELETE SET NULL,
 INDEX idx_design_reviewer (reviewer_user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- upgrade_design_feedback_notifications.sql
-- Run after the existing client design template and review upgrades. Back up rgpms first.
USE rgpms;
ALTER TABLE client_design_templates MODIFY COLUMN status ENUM('draft','submitted','reviewing','approved','declined','revision_requested') NOT NULL DEFAULT 'draft';
CREATE TABLE IF NOT EXISTS client_design_feedback_history (
 id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 template_id INT UNSIGNED NOT NULL,
 reviewer_user_id INT UNSIGNED NULL,
 decision ENUM('reviewing','approved','declined','revision_requested') NOT NULL,
 feedback TEXT NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_design_history (template_id,created_at),
 CONSTRAINT fk_feedback_template FOREIGN KEY (template_id) REFERENCES client_design_templates(id) ON DELETE CASCADE,
 CONSTRAINT fk_feedback_reviewer FOREIGN KEY (reviewer_user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
