-- Prise en charge des réclamations d'examen, de devoir et de bulletin.
-- Le paiement est une simulation locale, sans prestataire ni débit réel.
ALTER TABLE claims
  MODIFY student_result_id CHAR(36) NULL,
  ADD COLUMN claim_type ENUM('exam', 'assignment', 'bulletin') NOT NULL DEFAULT 'exam' AFTER student_result_id,
  ADD COLUMN program_curriculum_id CHAR(36) NULL AFTER claim_type,
  ADD COLUMN payment_amount INT UNSIGNED NOT NULL DEFAULT 0 AFTER reason,
  ADD COLUMN payment_status ENUM('not_required', 'simulated') NOT NULL DEFAULT 'not_required' AFTER payment_amount,
  ADD COLUMN payment_reference VARCHAR(80) NULL AFTER payment_status,
  ADD KEY idx_claims_curriculum (program_curriculum_id),
  ADD CONSTRAINT fk_claim_curriculum
    FOREIGN KEY (program_curriculum_id, institution_id)
    REFERENCES program_curriculum(id, institution_id) ON DELETE RESTRICT;
