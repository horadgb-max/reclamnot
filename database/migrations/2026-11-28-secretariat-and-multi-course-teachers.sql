-- Le secrétariat remplace les responsables de filière et couvre tout l’établissement.
ALTER TABLE institution_memberships
  MODIFY role ENUM('institution_admin', 'program_manager', 'secretariat', 'teacher', 'student') NOT NULL;
UPDATE institution_memberships SET role = 'secretariat' WHERE role = 'program_manager';
ALTER TABLE institution_memberships
  MODIFY role ENUM('institution_admin', 'secretariat', 'teacher', 'student') NOT NULL;

ALTER TABLE registration_invitations
  MODIFY role ENUM('institution_admin', 'program_manager', 'secretariat', 'teacher') NOT NULL;
UPDATE registration_invitations SET role = 'secretariat' WHERE role = 'program_manager';
ALTER TABLE registration_invitations
  MODIFY role ENUM('institution_admin', 'secretariat', 'teacher') NOT NULL;
ALTER TABLE registration_invitations
  ADD UNIQUE KEY uq_invitation_id_institution (id, institution_id);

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

INSERT IGNORE INTO registration_invitation_courses (invitation_id, institution_id, program_curriculum_id)
SELECT id, institution_id, program_curriculum_id
FROM registration_invitations
WHERE role = 'teacher' AND program_curriculum_id IS NOT NULL;
