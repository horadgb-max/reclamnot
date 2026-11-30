-- Les dates de début et de fin ne sont plus demandées à la création d'une année.
-- À exécuter une seule fois sur MariaDB 10.4+.
ALTER TABLE academic_years
  MODIFY COLUMN starts_on DATE NULL,
  MODIFY COLUMN ends_on DATE NULL;
