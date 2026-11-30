-- Schéma initial de Reclamnot (PostgreSQL 15+).
-- Appliquer une seule fois sur une base vide.

BEGIN;

CREATE TYPE institution_kind AS ENUM ('public', 'private');
CREATE TYPE account_status AS ENUM ('invited', 'active', 'suspended');
CREATE TYPE institution_role AS ENUM ('institution_admin', 'secretariat', 'teacher', 'student');
CREATE TYPE claim_status AS ENUM (
  'submitted',
  'under_review',
  'waiting_for_student',
  'waiting_for_staff',
  'decided',
  'closed',
  'rejected'
);

CREATE TABLE institutions (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  name text NOT NULL,
  slug text NOT NULL UNIQUE,
  kind institution_kind NOT NULL,
  contact_email text,
  is_active boolean NOT NULL DEFAULT true,
  created_at timestamptz NOT NULL DEFAULT now(),
  CONSTRAINT institutions_slug_format CHECK (slug ~ '^[a-z0-9]+(-[a-z0-9]+)*$')
);

CREATE TABLE users (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  email text NOT NULL UNIQUE,
  full_name text NOT NULL,
  password_hash text NOT NULL,
  status account_status NOT NULL DEFAULT 'invited',
  created_at timestamptz NOT NULL DEFAULT now(),
  updated_at timestamptz NOT NULL DEFAULT now(),
  CONSTRAINT users_email_lowercase CHECK (email = lower(email))
);

-- Les administrateurs de la plateforme n'appartiennent pas à un établissement.
CREATE TABLE platform_admins (
  user_id uuid PRIMARY KEY REFERENCES users(id) ON DELETE RESTRICT,
  created_at timestamptz NOT NULL DEFAULT now()
);

CREATE TABLE institution_memberships (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  institution_id uuid NOT NULL REFERENCES institutions(id) ON DELETE RESTRICT,
  user_id uuid NOT NULL REFERENCES users(id) ON DELETE RESTRICT,
  role institution_role NOT NULL,
  status account_status NOT NULL DEFAULT 'invited',
  created_at timestamptz NOT NULL DEFAULT now(),
  UNIQUE (institution_id, user_id),
  UNIQUE (id, institution_id)
);

CREATE TABLE academic_years (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  institution_id uuid NOT NULL REFERENCES institutions(id) ON DELETE RESTRICT,
  label text NOT NULL,
  starts_on date,
  ends_on date,
  is_current boolean NOT NULL DEFAULT false,
  created_at timestamptz NOT NULL DEFAULT now(),
  UNIQUE (institution_id, label),
  UNIQUE (id, institution_id),
  CONSTRAINT academic_year_dates CHECK (ends_on > starts_on)
);

CREATE UNIQUE INDEX academic_year_one_current_per_institution
  ON academic_years (institution_id) WHERE is_current;

CREATE TABLE programs (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  institution_id uuid NOT NULL REFERENCES institutions(id) ON DELETE RESTRICT,
  code text NOT NULL,
  name text NOT NULL,
  duration_years smallint NOT NULL DEFAULT 3 CHECK (duration_years IN (3, 5, 7)),
  is_active boolean NOT NULL DEFAULT true,
  created_at timestamptz NOT NULL DEFAULT now(),
  UNIQUE (institution_id, code),
  UNIQUE (id, institution_id)
);

CREATE TABLE program_years (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  institution_id uuid NOT NULL,
  program_id uuid NOT NULL,
  academic_year_id uuid NOT NULL,
  year_level text NOT NULL,
  created_at timestamptz NOT NULL DEFAULT now(),
  FOREIGN KEY (program_id, institution_id)
    REFERENCES programs(id, institution_id) ON DELETE RESTRICT,
  FOREIGN KEY (academic_year_id, institution_id)
    REFERENCES academic_years(id, institution_id) ON DELETE RESTRICT,
  UNIQUE (program_id, academic_year_id, year_level),
  UNIQUE (id, institution_id)
);

CREATE TABLE subjects (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  institution_id uuid NOT NULL REFERENCES institutions(id) ON DELETE RESTRICT,
  code text NOT NULL,
  name text NOT NULL,
  is_active boolean NOT NULL DEFAULT true,
  created_at timestamptz NOT NULL DEFAULT now(),
  UNIQUE (institution_id, code),
  UNIQUE (id, institution_id)
);

-- Relie les matières aux filières, niveaux, années et semestres concernés.
CREATE TABLE program_curriculum (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  institution_id uuid NOT NULL,
  program_year_id uuid NOT NULL,
  subject_id uuid NOT NULL,
  semester smallint NOT NULL,
  credits numeric(5,2),
  is_required boolean NOT NULL DEFAULT true,
  created_at timestamptz NOT NULL DEFAULT now(),
  FOREIGN KEY (program_year_id, institution_id)
    REFERENCES program_years(id, institution_id) ON DELETE RESTRICT,
  FOREIGN KEY (subject_id, institution_id)
    REFERENCES subjects(id, institution_id) ON DELETE RESTRICT,
  UNIQUE (program_year_id, subject_id, semester),
  UNIQUE (id, institution_id),
  CONSTRAINT program_curriculum_semester CHECK (semester BETWEEN 1 AND 4),
  CONSTRAINT program_curriculum_credits CHECK (credits IS NULL OR credits > 0)
);

CREATE TABLE registration_invitations (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  institution_id uuid NOT NULL REFERENCES institutions(id) ON DELETE RESTRICT,
  invited_email text NOT NULL,
  role institution_role NOT NULL CHECK (role IN ('institution_admin', 'secretariat', 'teacher')),
  program_id uuid,
  program_curriculum_id uuid,
  code_hash char(64) NOT NULL UNIQUE,
  expires_at timestamptz NOT NULL,
  used_at timestamptz,
  created_by_membership_id uuid,
  created_at timestamptz NOT NULL DEFAULT now(),
  FOREIGN KEY (created_by_membership_id, institution_id)
    REFERENCES institution_memberships(id, institution_id) ON DELETE RESTRICT,
  FOREIGN KEY (program_id, institution_id)
    REFERENCES programs(id, institution_id) ON DELETE RESTRICT,
  FOREIGN KEY (program_curriculum_id, institution_id)
    REFERENCES program_curriculum(id, institution_id) ON DELETE RESTRICT,
  UNIQUE (id, institution_id)
);

CREATE TABLE registration_invitation_courses (
  invitation_id uuid NOT NULL,
  institution_id uuid NOT NULL,
  created_at timestamptz NOT NULL DEFAULT now(),
  program_curriculum_id uuid NOT NULL,
  PRIMARY KEY (invitation_id, program_curriculum_id),
  FOREIGN KEY (invitation_id, institution_id)
    REFERENCES registration_invitations(id, institution_id) ON DELETE CASCADE,
  FOREIGN KEY (program_curriculum_id, institution_id)
    REFERENCES program_curriculum(id, institution_id) ON DELETE RESTRICT
);

CREATE TABLE student_profiles (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  institution_id uuid NOT NULL,
  membership_id uuid NOT NULL,
  program_year_id uuid NOT NULL,
  student_number text NOT NULL,
  created_at timestamptz NOT NULL DEFAULT now(),
  FOREIGN KEY (membership_id, institution_id)
    REFERENCES institution_memberships(id, institution_id) ON DELETE RESTRICT,
  FOREIGN KEY (program_year_id, institution_id)
    REFERENCES program_years(id, institution_id) ON DELETE RESTRICT,
  UNIQUE (institution_id, student_number),
  UNIQUE (id, institution_id),
  UNIQUE (id, membership_id, institution_id)
);

CREATE TABLE course_assignments (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  institution_id uuid NOT NULL,
  membership_id uuid NOT NULL,
  program_curriculum_id uuid NOT NULL,
  created_at timestamptz NOT NULL DEFAULT now(),
  FOREIGN KEY (membership_id, institution_id)
    REFERENCES institution_memberships(id, institution_id) ON DELETE RESTRICT,
  FOREIGN KEY (program_curriculum_id, institution_id)
    REFERENCES program_curriculum(id, institution_id) ON DELETE RESTRICT,
  UNIQUE (membership_id, program_curriculum_id)
);

CREATE TABLE assessments (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  institution_id uuid NOT NULL,
  program_curriculum_id uuid NOT NULL,
  name text NOT NULL,
  assessment_type text NOT NULL,
  held_on date,
  published_at timestamptz,
  created_at timestamptz NOT NULL DEFAULT now(),
  FOREIGN KEY (program_curriculum_id, institution_id)
    REFERENCES program_curriculum(id, institution_id) ON DELETE RESTRICT,
  UNIQUE (id, institution_id, program_curriculum_id)
);

CREATE TABLE student_results (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  institution_id uuid NOT NULL,
  student_profile_id uuid NOT NULL,
  program_curriculum_id uuid NOT NULL,
  assessment_id uuid NOT NULL,
  grade_value numeric(7,3) NOT NULL,
  grade_max numeric(7,3) NOT NULL DEFAULT 20,
  published_at timestamptz,
  created_at timestamptz NOT NULL DEFAULT now(),
  FOREIGN KEY (student_profile_id, institution_id)
    REFERENCES student_profiles(id, institution_id) ON DELETE RESTRICT,
  FOREIGN KEY (program_curriculum_id, institution_id)
    REFERENCES program_curriculum(id, institution_id) ON DELETE RESTRICT,
  FOREIGN KEY (assessment_id, institution_id, program_curriculum_id)
    REFERENCES assessments(id, institution_id, program_curriculum_id) ON DELETE RESTRICT,
  UNIQUE (student_profile_id, assessment_id),
  UNIQUE (id, student_profile_id, institution_id),
  CONSTRAINT student_results_grade_range CHECK (
    grade_max > 0 AND grade_value >= 0 AND grade_value <= grade_max
  )
);

CREATE TABLE claims (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  institution_id uuid NOT NULL,
  student_profile_id uuid NOT NULL,
  student_result_id uuid,
  claim_type text NOT NULL DEFAULT 'exam' CHECK (claim_type IN ('exam', 'assignment', 'bulletin')),
  program_curriculum_id uuid,
  assigned_to_membership_id uuid,
  status claim_status NOT NULL DEFAULT 'submitted',
  subject text NOT NULL,
  reason text NOT NULL,
  payment_amount integer NOT NULL DEFAULT 0,
  payment_status text NOT NULL DEFAULT 'not_required' CHECK (payment_status IN ('not_required', 'simulated')),
  payment_reference text,
  submitted_at timestamptz NOT NULL DEFAULT now(),
  due_at timestamptz,
  decided_at timestamptz,
  decision text,
  created_at timestamptz NOT NULL DEFAULT now(),
  updated_at timestamptz NOT NULL DEFAULT now(),
  FOREIGN KEY (student_profile_id, institution_id)
    REFERENCES student_profiles(id, institution_id) ON DELETE RESTRICT,
  FOREIGN KEY (student_result_id, student_profile_id, institution_id)
    REFERENCES student_results(id, student_profile_id, institution_id) ON DELETE RESTRICT,
  FOREIGN KEY (program_curriculum_id, institution_id)
    REFERENCES program_curriculum(id, institution_id) ON DELETE RESTRICT,
  FOREIGN KEY (assigned_to_membership_id, institution_id)
    REFERENCES institution_memberships(id, institution_id) ON DELETE RESTRICT,
  UNIQUE (id, institution_id),
  CONSTRAINT claims_decision_consistency CHECK (
    (decided_at IS NULL AND decision IS NULL) OR
    (decided_at IS NOT NULL AND decision IS NOT NULL)
  )
);

CREATE TABLE claim_status_history (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  institution_id uuid NOT NULL,
  claim_id uuid NOT NULL,
  changed_by_membership_id uuid,
  previous_status claim_status,
  new_status claim_status NOT NULL,
  note text,
  created_at timestamptz NOT NULL DEFAULT now(),
  FOREIGN KEY (claim_id, institution_id)
    REFERENCES claims(id, institution_id) ON DELETE RESTRICT,
  FOREIGN KEY (changed_by_membership_id, institution_id)
    REFERENCES institution_memberships(id, institution_id) ON DELETE RESTRICT
);

CREATE TABLE claim_comments (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  institution_id uuid NOT NULL,
  claim_id uuid NOT NULL,
  author_membership_id uuid NOT NULL,
  body text NOT NULL,
  visible_to_student boolean NOT NULL DEFAULT true,
  created_at timestamptz NOT NULL DEFAULT now(),
  FOREIGN KEY (claim_id, institution_id)
    REFERENCES claims(id, institution_id) ON DELETE RESTRICT,
  FOREIGN KEY (author_membership_id, institution_id)
    REFERENCES institution_memberships(id, institution_id) ON DELETE RESTRICT,
  CONSTRAINT claim_comments_body_not_empty CHECK (length(trim(body)) > 0)
);

-- Les fichiers restent dans un stockage privé ; seule leur clé est enregistrée ici.
CREATE TABLE claim_attachments (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  institution_id uuid NOT NULL,
  claim_id uuid NOT NULL,
  uploaded_by_membership_id uuid NOT NULL,
  storage_key text NOT NULL UNIQUE,
  file_name text NOT NULL,
  mime_type text NOT NULL,
  file_size_bytes bigint NOT NULL,
  created_at timestamptz NOT NULL DEFAULT now(),
  FOREIGN KEY (claim_id, institution_id)
    REFERENCES claims(id, institution_id) ON DELETE RESTRICT,
  FOREIGN KEY (uploaded_by_membership_id, institution_id)
    REFERENCES institution_memberships(id, institution_id) ON DELETE RESTRICT,
  CONSTRAINT claim_attachments_size CHECK (file_size_bytes > 0)
);

CREATE INDEX institution_memberships_user_idx ON institution_memberships(user_id);
CREATE INDEX program_years_institution_idx ON program_years(institution_id);
CREATE INDEX program_curriculum_year_idx ON program_curriculum(program_year_id);
CREATE INDEX student_profiles_membership_idx ON student_profiles(membership_id);
CREATE INDEX course_assignments_membership_idx ON course_assignments(membership_id);
CREATE INDEX student_results_profile_idx ON student_results(student_profile_id);
CREATE INDEX claims_institution_status_idx ON claims(institution_id, status, submitted_at DESC);
CREATE INDEX claims_assignee_idx ON claims(assigned_to_membership_id, status);
CREATE INDEX claim_status_history_claim_idx ON claim_status_history(claim_id, created_at);
CREATE INDEX claim_comments_claim_idx ON claim_comments(claim_id, created_at);
CREATE INDEX claim_attachments_claim_idx ON claim_attachments(claim_id);

COMMIT;
