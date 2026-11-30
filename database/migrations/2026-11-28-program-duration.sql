-- Ajouter la durée de licence sur les bases Reclamnot déjà existantes.
-- À exécuter une seule fois sur MariaDB 10.4+.
ALTER TABLE programs
  ADD COLUMN duration_years TINYINT UNSIGNED NOT NULL DEFAULT 3 AFTER name,
  ADD CONSTRAINT chk_program_duration CHECK (duration_years IN (3, 5, 7));
