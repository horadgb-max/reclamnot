-- Base Reclamnot pour XAMPP / MariaDB 10.4+.
-- Le script est ré-exécutable : il crée la base et les tables manquantes.
-- Les identifiants UUID sont générés par l'application et transmis aux INSERT.

CREATE DATABASE IF NOT EXISTS reclamnot
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE reclamnot;

CREATE TABLE IF NOT EXISTS institutions (
  id CHAR(36) NOT NULL,
  name VARCHAR(180) NOT NULL,
  slug VARCHAR(120) NOT NULL,
  kind ENUM('public', 'private') NOT NULL,
  contact_email VARCHAR(254) NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_institutions_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS users (
  id CHAR(36) NOT NULL,
  email VARCHAR(254) NOT NULL,
  full_name VARCHAR(180) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  status ENUM('invited', 'active', 'suspended') NOT NULL DEFAULT 'invited',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Administration générale, hors des espaces universitaires.
CREATE TABLE IF NOT EXISTS platform_admins (
  user_id CHAR(36) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id),
  CONSTRAINT fk_platform_admins_user
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS institution_memberships (
  id CHAR(36) NOT NULL,
  institution_id CHAR(36) NOT NULL,
  user_id CHAR(36) NOT NULL,
  role ENUM('institution_admin', 'secretariat', 'teacher', 'student') NOT NULL,
  status ENUM('invited', 'active', 'suspended') NOT NULL DEFAULT 'invited',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_membership_institution_user (institution_id, user_id),
  UNIQUE KEY uq_membership_id_institution (id, institution_id),
  KEY idx_memberships_user (user_id),
  CONSTRAINT fk_membership_institution
    FOREIGN KEY (institution_id) REFERENCES institutions(id) ON DELETE RESTRICT,
  CONSTRAINT fk_membership_user
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS academic_years (
  id CHAR(36) NOT NULL,
  institution_id CHAR(36) NOT NULL,
  label VARCHAR(30) NOT NULL,
  starts_on DATE NULL,
  ends_on DATE NULL,
  is_current TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_academic_year_id_institution (id, institution_id),
  UNIQUE KEY uq_academic_year_label (institution_id, label),
  KEY idx_academic_years_institution (institution_id),
  CONSTRAINT fk_academic_year_institution
    FOREIGN KEY (institution_id) REFERENCES institutions(id) ON DELETE RESTRICT,
  CONSTRAINT chk_academic_year_dates CHECK (ends_on > starts_on)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS programs (
  id CHAR(36) NOT NULL,
  institution_id CHAR(36) NOT NULL,
  code VARCHAR(40) NOT NULL,
  name VARCHAR(180) NOT NULL,
  duration_years TINYINT UNSIGNED NOT NULL DEFAULT 3,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_program_id_institution (id, institution_id),
  UNIQUE KEY uq_program_code (institution_id, code),
  CONSTRAINT fk_program_institution
    FOREIGN KEY (institution_id) REFERENCES institutions(id) ON DELETE RESTRICT,
  CONSTRAINT chk_program_duration CHECK (duration_years IN (3, 5, 7))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS program_years (
  id CHAR(36) NOT NULL,
  institution_id CHAR(36) NOT NULL,
  program_id CHAR(36) NOT NULL,
  academic_year_id CHAR(36) NOT NULL,
  year_level VARCHAR(30) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_program_year_id_institution (id, institution_id),
  UNIQUE KEY uq_program_year_level (program_id, academic_year_id, year_level),
  KEY idx_program_years_institution (institution_id),
  CONSTRAINT fk_program_year_program
    FOREIGN KEY (program_id, institution_id)
    REFERENCES programs(id, institution_id) ON DELETE RESTRICT,
  CONSTRAINT fk_program_year_academic_year
    FOREIGN KEY (academic_year_id, institution_id)
    REFERENCES academic_years(id, institution_id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS subjects (
  id CHAR(36) NOT NULL,
  institution_id CHAR(36) NOT NULL,
  code VARCHAR(40) NOT NULL,
  name VARCHAR(180) NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_subject_id_institution (id, institution_id),
  UNIQUE KEY uq_subject_code (institution_id, code),
  CONSTRAINT fk_subject_institution
    FOREIGN KEY (institution_id) REFERENCES institutions(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Matières prévues pour une filière, un niveau, une année et un semestre.
CREATE TABLE IF NOT EXISTS program_curriculum (
  id CHAR(36) NOT NULL,
  institution_id CHAR(36) NOT NULL,
  program_year_id CHAR(36) NOT NULL,
  subject_id CHAR(36) NOT NULL,
  semester TINYINT UNSIGNED NOT NULL,
  credits DECIMAL(5,2) NULL,
  is_required TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_curriculum_id_institution (id, institution_id),
  UNIQUE KEY uq_curriculum_subject_semester (program_year_id, subject_id, semester),
  KEY idx_curriculum_program_year (program_year_id),
  CONSTRAINT fk_curriculum_program_year
    FOREIGN KEY (program_year_id, institution_id)
    REFERENCES program_years(id, institution_id) ON DELETE RESTRICT,
  CONSTRAINT fk_curriculum_subject
    FOREIGN KEY (subject_id, institution_id)
    REFERENCES subjects(id, institution_id) ON DELETE RESTRICT,
  CONSTRAINT chk_curriculum_semester CHECK (semester BETWEEN 1 AND 4),
  CONSTRAINT chk_curriculum_credits CHECK (credits IS NULL OR credits > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Les invitations du secrétariat couvrent l’établissement ; les professeurs peuvent avoir plusieurs matières.
CREATE TABLE IF NOT EXISTS registration_invitations (
  id CHAR(36) NOT NULL,
  institution_id CHAR(36) NOT NULL,
  invited_email VARCHAR(254) NOT NULL,
  role ENUM('institution_admin', 'secretariat', 'teacher') NOT NULL,
  program_id CHAR(36) NULL,
  program_curriculum_id CHAR(36) NULL,
  code_hash CHAR(64) NOT NULL,
  expires_at DATETIME NOT NULL,
  used_at DATETIME NULL,
  created_by_membership_id CHAR(36) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_invitation_id_institution (id, institution_id),
  UNIQUE KEY uq_registration_invitation_code_hash (code_hash),
  KEY idx_registration_invitation_email (institution_id, invited_email, used_at),
  CONSTRAINT fk_registration_invitation_institution
    FOREIGN KEY (institution_id) REFERENCES institutions(id) ON DELETE RESTRICT,
  CONSTRAINT fk_registration_invitation_creator
    FOREIGN KEY (created_by_membership_id, institution_id)
    REFERENCES institution_memberships(id, institution_id) ON DELETE RESTRICT,
  CONSTRAINT fk_invitation_program
    FOREIGN KEY (program_id, institution_id) REFERENCES programs(id, institution_id) ON DELETE RESTRICT,
  CONSTRAINT fk_invitation_curriculum
    FOREIGN KEY (program_curriculum_id, institution_id) REFERENCES program_curriculum(id, institution_id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS registration_invitation_courses (
  invitation_id CHAR(36) NOT NULL,
  institution_id CHAR(36) NOT NULL,
  program_curriculum_id CHAR(36) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (invitation_id, program_curriculum_id),
  KEY idx_invitation_courses_institution (institution_id),
  CONSTRAINT fk_invitation_course_invitation
    FOREIGN KEY (invitation_id, institution_id)
    REFERENCES registration_invitations(id, institution_id) ON DELETE CASCADE,
  CONSTRAINT fk_invitation_course_curriculum
    FOREIGN KEY (program_curriculum_id, institution_id)
    REFERENCES program_curriculum(id, institution_id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sessions partagées par les instances d’hébergement serverless.
CREATE TABLE IF NOT EXISTS user_sessions (
  session_id VARCHAR(128) NOT NULL,
  session_data MEDIUMBLOB NOT NULL,
  expires_at INT UNSIGNED NOT NULL,
  PRIMARY KEY (session_id),
  KEY idx_user_sessions_expiry (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS student_profiles (
  id CHAR(36) NOT NULL,
  institution_id CHAR(36) NOT NULL,
  membership_id CHAR(36) NOT NULL,
  program_year_id CHAR(36) NOT NULL,
  student_number VARCHAR(60) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_student_profile_id_institution (id, institution_id),
  UNIQUE KEY uq_student_profile_identity (id, membership_id, institution_id),
  UNIQUE KEY uq_student_number (institution_id, student_number),
  KEY idx_student_profiles_membership (membership_id),
  CONSTRAINT fk_student_membership
    FOREIGN KEY (membership_id, institution_id)
    REFERENCES institution_memberships(id, institution_id) ON DELETE RESTRICT,
  CONSTRAINT fk_student_program_year
    FOREIGN KEY (program_year_id, institution_id)
    REFERENCES program_years(id, institution_id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Les enseignants ne voient que les enseignements qui leur sont attribués.
CREATE TABLE IF NOT EXISTS course_assignments (
  id CHAR(36) NOT NULL,
  institution_id CHAR(36) NOT NULL,
  membership_id CHAR(36) NOT NULL,
  program_curriculum_id CHAR(36) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_course_assignment (membership_id, program_curriculum_id),
  KEY idx_course_assignments_membership (membership_id),
  CONSTRAINT fk_course_assignment_membership
    FOREIGN KEY (membership_id, institution_id)
    REFERENCES institution_memberships(id, institution_id) ON DELETE RESTRICT,
  CONSTRAINT fk_course_assignment_curriculum
    FOREIGN KEY (program_curriculum_id, institution_id)
    REFERENCES program_curriculum(id, institution_id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS assessments (
  id CHAR(36) NOT NULL,
  institution_id CHAR(36) NOT NULL,
  program_curriculum_id CHAR(36) NOT NULL,
  name VARCHAR(180) NOT NULL,
  assessment_type VARCHAR(60) NOT NULL,
  held_on DATE NULL,
  published_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_assessment_context (id, institution_id, program_curriculum_id),
  CONSTRAINT fk_assessment_curriculum
    FOREIGN KEY (program_curriculum_id, institution_id)
    REFERENCES program_curriculum(id, institution_id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS student_results (
  id CHAR(36) NOT NULL,
  institution_id CHAR(36) NOT NULL,
  student_profile_id CHAR(36) NOT NULL,
  program_curriculum_id CHAR(36) NOT NULL,
  assessment_id CHAR(36) NOT NULL,
  grade_value DECIMAL(7,3) NOT NULL,
  grade_max DECIMAL(7,3) NOT NULL DEFAULT 20.000,
  published_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_result_student_assessment (student_profile_id, assessment_id),
  UNIQUE KEY uq_result_identity (id, student_profile_id, institution_id),
  KEY idx_student_results_profile (student_profile_id),
  CONSTRAINT fk_result_student
    FOREIGN KEY (student_profile_id, institution_id)
    REFERENCES student_profiles(id, institution_id) ON DELETE RESTRICT,
  CONSTRAINT fk_result_curriculum
    FOREIGN KEY (program_curriculum_id, institution_id)
    REFERENCES program_curriculum(id, institution_id) ON DELETE RESTRICT,
  CONSTRAINT fk_result_assessment
    FOREIGN KEY (assessment_id, institution_id, program_curriculum_id)
    REFERENCES assessments(id, institution_id, program_curriculum_id) ON DELETE RESTRICT,
  CONSTRAINT chk_result_grade CHECK (grade_max > 0 AND grade_value >= 0 AND grade_value <= grade_max)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Paramètres de dépôt et délais propres à chaque année universitaire.
CREATE TABLE IF NOT EXISTS claim_policies (
  id CHAR(36) NOT NULL,
  institution_id CHAR(36) NOT NULL,
  academic_year_id CHAR(36) NOT NULL,
  claim_deadline_days INT UNSIGNED NOT NULL DEFAULT 14,
  target_response_days INT UNSIGNED NOT NULL DEFAULT 10,
  max_attachments TINYINT UNSIGNED NOT NULL DEFAULT 5,
  updated_by_membership_id CHAR(36) NULL,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_claim_policy_year (institution_id, academic_year_id),
  CONSTRAINT fk_claim_policy_year
    FOREIGN KEY (academic_year_id, institution_id)
    REFERENCES academic_years(id, institution_id) ON DELETE RESTRICT,
  CONSTRAINT fk_claim_policy_editor
    FOREIGN KEY (updated_by_membership_id, institution_id)
    REFERENCES institution_memberships(id, institution_id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS claims (
  id CHAR(36) NOT NULL,
  institution_id CHAR(36) NOT NULL,
  student_profile_id CHAR(36) NOT NULL,
  student_result_id CHAR(36) NULL,
  claim_type ENUM('exam', 'assignment', 'bulletin') NOT NULL DEFAULT 'exam',
  program_curriculum_id CHAR(36) NULL,
  assigned_to_membership_id CHAR(36) NULL,
  status ENUM('submitted', 'under_review', 'waiting_for_student', 'waiting_for_staff', 'decided', 'closed', 'rejected') NOT NULL DEFAULT 'submitted',
  subject VARCHAR(180) NOT NULL,
  reason TEXT NOT NULL,
  payment_amount INT UNSIGNED NOT NULL DEFAULT 0,
  payment_status ENUM('not_required', 'simulated') NOT NULL DEFAULT 'not_required',
  payment_reference VARCHAR(80) NULL,
  submitted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  due_at DATETIME NULL,
  decided_at DATETIME NULL,
  decision TEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_claim_id_institution (id, institution_id),
  KEY idx_claims_institution_status_date (institution_id, status, submitted_at),
  KEY idx_claims_assignee_status (assigned_to_membership_id, status),
  KEY idx_claims_curriculum (program_curriculum_id),
  CONSTRAINT fk_claim_student
    FOREIGN KEY (student_profile_id, institution_id)
    REFERENCES student_profiles(id, institution_id) ON DELETE RESTRICT,
  CONSTRAINT fk_claim_result
    FOREIGN KEY (student_result_id, student_profile_id, institution_id)
    REFERENCES student_results(id, student_profile_id, institution_id) ON DELETE RESTRICT,
  CONSTRAINT fk_claim_curriculum
    FOREIGN KEY (program_curriculum_id, institution_id)
    REFERENCES program_curriculum(id, institution_id) ON DELETE RESTRICT,
  CONSTRAINT fk_claim_assignee
    FOREIGN KEY (assigned_to_membership_id, institution_id)
    REFERENCES institution_memberships(id, institution_id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS claim_status_history (
  id CHAR(36) NOT NULL,
  institution_id CHAR(36) NOT NULL,
  claim_id CHAR(36) NOT NULL,
  changed_by_membership_id CHAR(36) NULL,
  previous_status ENUM('submitted', 'under_review', 'waiting_for_student', 'waiting_for_staff', 'decided', 'closed', 'rejected') NULL,
  new_status ENUM('submitted', 'under_review', 'waiting_for_student', 'waiting_for_staff', 'decided', 'closed', 'rejected') NOT NULL,
  note TEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_claim_history_date (claim_id, created_at),
  CONSTRAINT fk_claim_history_claim
    FOREIGN KEY (claim_id, institution_id)
    REFERENCES claims(id, institution_id) ON DELETE RESTRICT,
  CONSTRAINT fk_claim_history_actor
    FOREIGN KEY (changed_by_membership_id, institution_id)
    REFERENCES institution_memberships(id, institution_id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS claim_comments (
  id CHAR(36) NOT NULL,
  institution_id CHAR(36) NOT NULL,
  claim_id CHAR(36) NOT NULL,
  author_membership_id CHAR(36) NOT NULL,
  body TEXT NOT NULL,
  visible_to_student TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_claim_comments_date (claim_id, created_at),
  CONSTRAINT fk_claim_comment_claim
    FOREIGN KEY (claim_id, institution_id)
    REFERENCES claims(id, institution_id) ON DELETE RESTRICT,
  CONSTRAINT fk_claim_comment_author
    FOREIGN KEY (author_membership_id, institution_id)
    REFERENCES institution_memberships(id, institution_id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Les documents restent dans un stockage privé, pas dans la base SQL.
CREATE TABLE IF NOT EXISTS claim_attachments (
  id CHAR(36) NOT NULL,
  institution_id CHAR(36) NOT NULL,
  claim_id CHAR(36) NOT NULL,
  uploaded_by_membership_id CHAR(36) NOT NULL,
  storage_key VARCHAR(500) NOT NULL,
  file_name VARCHAR(255) NOT NULL,
  mime_type VARCHAR(120) NOT NULL,
  file_size_bytes BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_attachment_storage_key (storage_key),
  KEY idx_claim_attachments_claim (claim_id),
  CONSTRAINT fk_claim_attachment_claim
    FOREIGN KEY (claim_id, institution_id)
    REFERENCES claims(id, institution_id) ON DELETE RESTRICT,
  CONSTRAINT fk_claim_attachment_uploader
    FOREIGN KEY (uploaded_by_membership_id, institution_id)
    REFERENCES institution_memberships(id, institution_id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS notifications (
  id CHAR(36) NOT NULL,
  institution_id CHAR(36) NOT NULL,
  recipient_membership_id CHAR(36) NOT NULL,
  claim_id CHAR(36) NULL,
  title VARCHAR(180) NOT NULL,
  body VARCHAR(500) NOT NULL,
  read_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_notifications_recipient (recipient_membership_id, read_at, created_at),
  CONSTRAINT fk_notification_recipient
    FOREIGN KEY (recipient_membership_id, institution_id)
    REFERENCES institution_memberships(id, institution_id) ON DELETE RESTRICT,
  CONSTRAINT fk_notification_claim
    FOREIGN KEY (claim_id, institution_id)
    REFERENCES claims(id, institution_id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
