-- Rattacher les invitations du personnel à une filière ou à une matière.
-- À exécuter une seule fois sur MariaDB 10.4+.
ALTER TABLE registration_invitations
  ADD COLUMN program_id CHAR(36) NULL AFTER role,
  ADD COLUMN program_curriculum_id CHAR(36) NULL AFTER program_id;

ALTER TABLE registration_invitations
  ADD CONSTRAINT fk_invitation_program
    FOREIGN KEY (program_id, institution_id) REFERENCES programs(id, institution_id) ON DELETE RESTRICT,
  ADD CONSTRAINT fk_invitation_curriculum
    FOREIGN KEY (program_curriculum_id, institution_id) REFERENCES program_curriculum(id, institution_id) ON DELETE RESTRICT;
