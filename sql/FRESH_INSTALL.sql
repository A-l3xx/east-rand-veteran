-- ============================================================
-- RG Trade and Projects - Construction Project Management System
-- (RG PMS)
-- Base schema (without sample logins)
-- MySQL 5.7+/8.0  |  utf8mb4  |  InnoDB
-- ============================================================

CREATE DATABASE IF NOT EXISTS rgpms
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE rgpms;

-- ------------------------------------------------------------
-- 1. ROLES
-- ------------------------------------------------------------
CREATE TABLE roles (
  id          TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
  name        VARCHAR(50)  NOT NULL UNIQUE,      -- admin | personnel | client
  description VARCHAR(255) NULL,
  PRIMARY KEY (id)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 2. USERS (system login accounts)
-- ------------------------------------------------------------
CREATE TABLE users (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  role_id       TINYINT UNSIGNED NOT NULL,
  full_name     VARCHAR(120) NOT NULL,
  email         VARCHAR(160) NOT NULL UNIQUE,
  phone         VARCHAR(30)  NULL,
  password_hash VARCHAR(255) NOT NULL,
  is_active     TINYINT(1)   NOT NULL DEFAULT 1,
  created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  CONSTRAINT fk_users_role FOREIGN KEY (role_id) REFERENCES roles(id)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 3. CLIENTS (company records; optionally linked to a login user)
-- ------------------------------------------------------------
CREATE TABLE clients (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id        INT UNSIGNED NULL,               -- login account for this client (nullable)
  company_name   VARCHAR(160) NOT NULL,
  contact_person VARCHAR(120) NOT NULL,
  phone          VARCHAR(30)  NULL,
  email          VARCHAR(160) NULL,
  address        VARCHAR(255) NULL,
  created_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  CONSTRAINT fk_clients_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 4. PROJECTS
--    status: not_yet_commenced | in_progress | delayed | completed
-- ------------------------------------------------------------
CREATE TABLE projects (
  id                    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  client_id             INT UNSIGNED NOT NULL,
  project_manager_id    INT UNSIGNED NULL,        -- users.id (admin role)
  name                  VARCHAR(160) NOT NULL,
  build_type            VARCHAR(120) NULL,        -- e.g. Residential, Commercial, Civil
  square_meters         DECIMAL(10,2) NULL,
  location              VARCHAR(255) NULL,
  start_date            DATE NULL,
  target_deadline       DATE NULL,
  actual_completion_date DATE NULL,
  status                ENUM('not_yet_commenced','in_progress','delayed','completed') NOT NULL DEFAULT 'not_yet_commenced',
  progress_percent      DECIMAL(5,2) NOT NULL DEFAULT 0,
  budget                DECIMAL(14,2) NOT NULL DEFAULT 0,
  description           TEXT NULL,
  created_at            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  CONSTRAINT fk_projects_client FOREIGN KEY (client_id) REFERENCES clients(id),
  CONSTRAINT fk_projects_pm FOREIGN KEY (project_manager_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 5. QUOTATIONS + QUOTATION LINE ITEMS
--    status: draft | sent | approved | re_evaluation
-- ------------------------------------------------------------
CREATE TABLE quotations (
  id                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
  project_id         INT UNSIGNED NOT NULL,
  quotation_number   VARCHAR(40)  NOT NULL UNIQUE,
  issue_date         DATE         NOT NULL,
  valid_until        DATE         NULL,
  notes              TEXT         NULL,
  vat_rate           DECIMAL(5,2) NOT NULL DEFAULT 15.00,
  status             ENUM('draft','sent','approved','re_evaluation') NOT NULL DEFAULT 'draft',
  client_response_at DATETIME     NULL,
  client_response_note TEXT       NULL,
  created_by         INT UNSIGNED NULL,
  created_at         DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  CONSTRAINT fk_quotations_project FOREIGN KEY (project_id) REFERENCES projects(id),
  CONSTRAINT fk_quotations_createdby FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE quotation_items (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  quotation_id INT UNSIGNED NOT NULL,
  description  VARCHAR(255) NOT NULL,
  quantity     DECIMAL(12,2) NOT NULL DEFAULT 1,
  unit         VARCHAR(30)  NULL,
  rate         DECIMAL(14,2) NOT NULL DEFAULT 0,
  amount       DECIMAL(14,2) NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  CONSTRAINT fk_qitems_quotation FOREIGN KEY (quotation_id) REFERENCES quotations(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 6. PERSONNEL (internal employees + subcontractors - records only)
-- ------------------------------------------------------------
CREATE TABLE personnel (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id    INT UNSIGNED NULL,                   -- login account for internal staff (nullable)
  name       VARCHAR(120) NOT NULL,
  type       ENUM('internal','subcontractor') NOT NULL DEFAULT 'internal',
  role       VARCHAR(120) NULL,                   -- e.g. Site Engineer, Labourer, Plumbing Subcontractor
  phone      VARCHAR(30)  NULL,
  email      VARCHAR(160) NULL,
  speciality VARCHAR(160) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  CONSTRAINT fk_personnel_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- personnel assigned to projects
CREATE TABLE project_personnel (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  project_id   INT UNSIGNED NOT NULL,
  personnel_id INT UNSIGNED NOT NULL,
  assigned_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_project_person (project_id, personnel_id),
  CONSTRAINT fk_pp_project FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
  CONSTRAINT fk_pp_person FOREIGN KEY (personnel_id) REFERENCES personnel(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 7. MATERIALS (company-wide stock) + MATERIAL REQUESTS
-- ------------------------------------------------------------
CREATE TABLE materials (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name           VARCHAR(160) NOT NULL,
  unit           VARCHAR(30)  NOT NULL DEFAULT 'unit',
  stock_quantity DECIMAL(12,2) NOT NULL DEFAULT 0,
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_material_name (name)
) ENGINE=InnoDB;

CREATE TABLE material_requests (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  project_id   INT UNSIGNED NOT NULL,
  requested_by INT UNSIGNED NULL,                -- users.id (personnel account)
  material_id  INT UNSIGNED NOT NULL,
  quantity     DECIMAL(12,2) NOT NULL,
  unit         VARCHAR(30)  NOT NULL DEFAULT 'unit',
  reason       TEXT NULL,
  status       ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  reviewed_by  INT UNSIGNED NULL,
  reviewed_at  DATETIME     NULL,
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  CONSTRAINT fk_mr_project FOREIGN KEY (project_id) REFERENCES projects(id),
  CONSTRAINT fk_mr_requestor FOREIGN KEY (requested_by) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_mr_material FOREIGN KEY (material_id) REFERENCES materials(id),
  CONSTRAINT fk_mr_reviewer FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- materials recorded against a project once a request is approved & procured
CREATE TABLE project_materials (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  project_id  INT UNSIGNED NOT NULL,
  material_id INT UNSIGNED NOT NULL,
  quantity    DECIMAL(12,2) NOT NULL,
  unit        VARCHAR(30)  NOT NULL DEFAULT 'unit',
  recorded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  CONSTRAINT fk_pm_project FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
  CONSTRAINT fk_pm_material FOREIGN KEY (material_id) REFERENCES materials(id)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 8. SITE REPORTS (daily / weekly)
-- ------------------------------------------------------------
CREATE TABLE site_reports (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  project_id     INT UNSIGNED NOT NULL,
  reported_by    INT UNSIGNED NULL,              -- users.id (personnel)
  report_date    DATE NOT NULL,
  period         ENUM('daily','weekly') NOT NULL DEFAULT 'daily',
  completed_work TEXT NULL,
  materials_used TEXT NULL,
  delays         TEXT NULL,
  site_notes     TEXT NULL,
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  CONSTRAINT fk_reports_project FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
  CONSTRAINT fk_reports_by FOREIGN KEY (reported_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 9. PROGRESS: construction stages + history (used by final summary)
-- ------------------------------------------------------------
CREATE TABLE project_stages (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  project_id      INT UNSIGNED NOT NULL,
  name            VARCHAR(120) NOT NULL,          -- Foundation, Structure, Roofing, Finishing...
  progress_percent DECIMAL(5,2) NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  CONSTRAINT fk_stages_project FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE progress_history (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  project_id INT UNSIGNED NOT NULL,
  stage_id   INT UNSIGNED NULL,
  reported_by INT UNSIGNED NULL,
  old_percent DECIMAL(5,2) NOT NULL DEFAULT 0,
  new_percent DECIMAL(5,2) NOT NULL DEFAULT 0,
  note       VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  CONSTRAINT fk_ph_project FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
  CONSTRAINT fk_ph_stage FOREIGN KEY (stage_id) REFERENCES project_stages(id) ON DELETE SET NULL,
  CONSTRAINT fk_ph_by FOREIGN KEY (reported_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 10. PROJECT PHOTOGRAPHS (approved before client visibility)
-- ------------------------------------------------------------
CREATE TABLE project_photos (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  project_id  INT UNSIGNED NOT NULL,
  uploaded_by INT UNSIGNED NOT NULL,             -- users.id
  file_path   VARCHAR(255) NOT NULL,
  caption     VARCHAR(255) NULL,
  status      ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  approved_by INT UNSIGNED NULL,
  approved_at DATETIME     NULL,
  uploaded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  CONSTRAINT fk_photos_project FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
  CONSTRAINT fk_photos_by FOREIGN KEY (uploaded_by) REFERENCES users(id),
  CONSTRAINT fk_photos_approvedby FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 11. PROJECT DOCUMENTS (scoped per project)
-- ------------------------------------------------------------
CREATE TABLE documents (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  project_id  INT UNSIGNED NOT NULL,
  name        VARCHAR(255) NOT NULL,
  category    ENUM('quotation','plan','invoice','permit','cost_report','programme','commercial_dashboard','meeting_minutes','activity_schedule','material_tracking','other') NOT NULL DEFAULT 'other',
  file_path   VARCHAR(255) NOT NULL,
  uploaded_by INT UNSIGNED NULL,
  uploaded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  CONSTRAINT fk_docs_project FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
  CONSTRAINT fk_docs_by FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 12. INVOICES
-- ------------------------------------------------------------
CREATE TABLE invoices (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  project_id     INT UNSIGNED NOT NULL,
  invoice_number VARCHAR(40) NOT NULL UNIQUE,
  issue_date     DATE NOT NULL,
  due_date       DATE NULL,
  description    VARCHAR(255) NULL,
  amount         DECIMAL(14,2) NOT NULL DEFAULT 0,
  status         ENUM('issued','paid') NOT NULL DEFAULT 'issued',
  created_by     INT UNSIGNED NULL,
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  CONSTRAINT fk_invoices_project FOREIGN KEY (project_id) REFERENCES projects(id),
  CONSTRAINT fk_invoices_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 13. NOTIFICATIONS
-- ------------------------------------------------------------
CREATE TABLE notifications (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id    INT UNSIGNED NOT NULL,
  title      VARCHAR(255) NOT NULL,
  message    TEXT NULL,
  link       VARCHAR(255) NULL,
  is_read    TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_notif_user (user_id, is_read),
  CONSTRAINT fk_notif_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;


-- ------------------------------------------------------------
-- 14. PROJECT CONTROL: MEETINGS, PROGRAMMES, COSTS, CASHFLOW,
--     ACTIVITY SCHEDULES, MATERIAL TRACKING AND ISSUES
-- ------------------------------------------------------------
CREATE TABLE project_meetings (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  project_id INT UNSIGNED NOT NULL,
  meeting_date DATETIME NOT NULL,
  meeting_type VARCHAR(80) NOT NULL DEFAULT 'Progress meeting',
  attendees TEXT NULL,
  agenda TEXT NULL,
  minutes TEXT NOT NULL,
  client_present TINYINT(1) NOT NULL DEFAULT 1,
  client_action_required TEXT NULL,
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  CONSTRAINT fk_meetings_project FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
  CONSTRAINT fk_meetings_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE project_programme (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  project_id INT UNSIGNED NOT NULL,
  activity VARCHAR(180) NOT NULL,
  baseline_start DATE NULL,
  baseline_finish DATE NULL,
  forecast_start DATE NULL,
  forecast_finish DATE NULL,
  actual_start DATE NULL,
  actual_finish DATE NULL,
  percent_complete DECIMAL(5,2) NOT NULL DEFAULT 0,
  status ENUM('not_started','in_progress','complete','delayed') NOT NULL DEFAULT 'not_started',
  notes TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  CONSTRAINT fk_programme_project FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE project_costs (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  project_id INT UNSIGNED NOT NULL,
  cost_date DATE NOT NULL,
  category VARCHAR(100) NOT NULL,
  description VARCHAR(255) NULL,
  supplier VARCHAR(160) NULL,
  reference_no VARCHAR(80) NULL,
  committed_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
  actual_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  CONSTRAINT fk_costs_project FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
  CONSTRAINT fk_costs_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE project_cashflow (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  project_id INT UNSIGNED NOT NULL,
  period_month DATE NOT NULL,
  planned_expenditure DECIMAL(14,2) NOT NULL DEFAULT 0,
  actual_expenditure DECIMAL(14,2) NOT NULL DEFAULT 0,
  notes TEXT NULL,
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_cashflow_project_month (project_id, period_month),
  CONSTRAINT fk_cashflow_project FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
  CONSTRAINT fk_cashflow_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE activity_schedules (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  project_id INT UNSIGNED NOT NULL,
  activity VARCHAR(180) NOT NULL,
  planned_date DATE NULL,
  actual_date DATE NULL,
  status ENUM('planned','in_progress','complete','delayed') NOT NULL DEFAULT 'planned',
  notes TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  CONSTRAINT fk_activity_project FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE material_tracking (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  project_id INT UNSIGNED NOT NULL,
  material_id INT UNSIGNED NOT NULL,
  required_qty DECIMAL(12,2) NOT NULL DEFAULT 0,
  ordered_qty DECIMAL(12,2) NOT NULL DEFAULT 0,
  delivered_qty DECIMAL(12,2) NOT NULL DEFAULT 0,
  used_qty DECIMAL(12,2) NOT NULL DEFAULT 0,
  shortage_qty DECIMAL(12,2) NOT NULL DEFAULT 0,
  expected_delivery DATE NULL,
  status ENUM('planned','ordered','part_delivered','delivered','shortage') NOT NULL DEFAULT 'planned',
  notes TEXT NULL,
  updated_by INT UNSIGNED NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  CONSTRAINT fk_mt_project FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
  CONSTRAINT fk_mt_material FOREIGN KEY (material_id) REFERENCES materials(id),
  CONSTRAINT fk_mt_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE project_issues (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  project_id INT UNSIGNED NOT NULL,
  reported_by INT UNSIGNED NULL,
  issue_type ENUM('delay','material_shortage','design','commercial','quality','safety','other') NOT NULL DEFAULT 'other',
  severity ENUM('low','medium','high','critical') NOT NULL DEFAULT 'medium',
  title VARCHAR(180) NOT NULL,
  description TEXT NULL,
  impact_programme_days INT NOT NULL DEFAULT 0,
  impact_cost DECIMAL(14,2) NOT NULL DEFAULT 0,
  status ENUM('open','under_review','escalated','mitigated','closed') NOT NULL DEFAULT 'open',
  mitigation TEXT NULL,
  escalated_to_client TINYINT(1) NOT NULL DEFAULT 0,
  client_decision TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  resolved_at DATETIME NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_issues_project FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
  CONSTRAINT fk_issues_by FOREIGN KEY (reported_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;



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


INSERT INTO roles (id,name,description) VALUES (1,'admin','Project administrator'), (2,'personnel','Project personnel'), (3,'client','Client');
